<?php

namespace App\Services\Ai\Chat;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\Ai\Guard\PriceVerifier;
use App\Services\Ai\RagAnswerer;

/**
 * Chatbot tư vấn sản phẩm (A1). Một lượt hỏi, một lượt đáp (chưa nhớ hội thoại).
 *
 * Điểm khác với gọi thẳng RagAnswerer:
 *  - Thẻ sản phẩm (tên, link, giá) lấy từ DATABASE, không bao giờ lấy từ chữ AI viết ra.
 *  - Giá AI nhắc trong lời văn phải khớp giá thật; sai thì bỏ lời văn, chỉ giữ thẻ sản phẩm.
 */
class ProductChatService
{
    /** Khi không có sản phẩm nào đủ liên quan: không chỉ xin lỗi mà còn chỉ cách hỏi để tìm được. */
    public const NO_MATCH = 'Mình chưa tìm thấy sản phẩm khớp với yêu cầu này. Bạn thử nói rõ hơn nhu cầu nhé, ví dụ: "máy chụp đêm đẹp", "pin trâu dưới 5 triệu" hoặc "điện thoại chơi game". Bạn cũng có thể dùng ô tìm kiếm phía trên để xem toàn bộ sản phẩm.';

    public const PRICE_FALLBACK = 'Mình gợi ý các sản phẩm bên dưới. Bạn vui lòng xem giá và thông số chính xác ở từng sản phẩm nhé.';

    private const RULES = <<<'TXT'
Bạn đang tư vấn trong khung chat trên website. Chỉ nhắc đến sản phẩm có trong <context>, gọi đúng tên sản phẩm.
Chỉ nêu giá khi context ghi rõ giá đó, viết nguyên con số trong context. Không so sánh với sản phẩm không có trong context.
Trả lời tối đa khoảng 5 câu. Không dùng định dạng markdown, không chèn liên kết.
TXT;

    public function __construct(private RagAnswerer $rag, private PriceVerifier $prices, private SmallTalk $smallTalk) {}

    /**
     * @return array{text:string,products:list<array{id:int,title:string,url:string,price:float,original_price:?float,image:?string}>,reason:?string}
     */
    public function ask(string $message, string $actor): array
    {
        if (($reply = $this->smallTalk->reply($message)) !== null) { // câu xã giao: trả lời sẵn, không tốn embedding hay LLM
            return ['text' => $reply, 'products' => [], 'reason' => 'small_talk'];
        }

        $answer = $this->rag->answer('products', $message, [
            'actor' => $actor,
            'feature' => 'chat.products',
            'extra_system' => self::RULES,
        ]);

        if (! $answer->answered) {
            // Chỉ câu "không có dữ liệu" được viết lại cho hữu ích; từ chối bẻ khóa/lọc đầu ra giữ nguyên lời của hệ thống.
            $text = $answer->reason === 'no_context' ? self::NO_MATCH : $answer->text;

            return ['text' => $text, 'products' => [], 'reason' => $answer->reason];
        }

        $products = $this->cards(array_map(fn ($hit) => (int) $hit->sourceId, $answer->sources));
        $allowed = [];
        foreach ($products as $p) {
            $allowed[] = $p['price'];
            if ($p['original_price'] !== null) {
                $allowed[] = $p['original_price'];
            }
        }

        if ($products === []) { // nguồn tìm thấy nhưng đã bị ẩn/xóa: không có gì để tư vấn
            return ['text' => self::NO_MATCH, 'products' => [], 'reason' => 'no_context'];
        }

        if ($this->prices->unverified($answer->text, $allowed) !== []) {
            return ['text' => self::PRICE_FALLBACK, 'products' => $products, 'reason' => 'unverified_price'];
        }

        return ['text' => $answer->text, 'products' => $products, 'reason' => null];
    }

    /**
     * Dựng thẻ từ DB, giữ thứ tự liên quan, loại sản phẩm không còn bán.
     *
     * @param  list<int>  $ids
     * @return list<array{id:int,title:string,url:string,price:float,original_price:?float,image:?string}>
     */
    private function cards(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        $byId = Product::query()
            ->where('status', ProductStatus::PUBLISHED)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $cards = [];
        foreach ($ids as $id) {
            if (! $product = $byId->get($id)) {
                continue;
            }

            $price = (float) $product->price;
            $sale = (float) ($product->sale_price ?? 0);
            $onSale = $sale > 0 && $sale < $price;

            $cards[] = [
                'id' => $product->id,
                'title' => (string) $product->title,
                'url' => route('product.detail', $product->slug),
                'price' => $onSale ? $sale : $price,
                'original_price' => $onSale ? $price : null,
                'image' => $this->image($product),
            ];
        }

        return $cards;
    }

    private function image(Product $product): ?string
    {
        $url = $product->get_image_url();

        return $url !== '' && preg_match('~^(https?://|/(?!/))~', $url) === 1 ? $url : null; // chỉ nhận http(s) hoặc đường dẫn nội bộ
    }
}
