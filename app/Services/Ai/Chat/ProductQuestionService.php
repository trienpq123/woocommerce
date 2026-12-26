<?php

namespace App\Services\Ai\Chat;

use App\Models\Product;
use App\Services\Ai\Data\SearchHit;
use App\Services\Ai\Guard\PriceVerifier;
use App\Services\Ai\RagAnswerer;
use App\Services\Users\ProductService;

/**
 * Hỏi đáp ngay trên trang một sản phẩm (A4).
 *
 * Khác chatbot A1: KHÔNG tìm trong chỉ mục. Dữ liệu đưa cho AI chính là thông tin của đúng sản phẩm đang xem
 * (thông số, biến thể, mô tả) cùng các đánh giá đã duyệt của sản phẩm đó, nên AI không thể lẫn sang sản phẩm khác
 * và không tốn lượt embedding.
 */
class ProductQuestionService
{
    public const NO_INFO = 'Trang sản phẩm này chưa có thông tin để trả lời câu hỏi đó. Bạn có thể xem mục thông số, đánh giá bên dưới hoặc liên hệ cửa hàng để được hỗ trợ.';

    public const PRICE_FALLBACK = 'Bạn vui lòng xem giá và các phiên bản chính xác ngay trên trang sản phẩm nhé.';

    private const MAX_REVIEWS = 8;

    private const MAX_REVIEW_CHARS = 300;

    private const RULES = <<<'TXT'
Bạn đang trả lời câu hỏi của khách ngay trên trang MỘT sản phẩm. Chỉ dùng thông tin của sản phẩm đó trong <context>.
Không so sánh hay nhắc đến sản phẩm khác. Thông tin chưa có trong context thì nói rõ là trang này chưa có thông tin, không đoán.
Khối "Đánh giá của khách" là ý kiến cá nhân của người mua, không phải cam kết của cửa hàng: khi dùng hãy diễn đạt kiểu "một số khách nhận xét...".
Chỉ nêu giá khi context ghi rõ giá đó. Trả lời tối đa khoảng 5 câu, không dùng markdown, không chèn liên kết.
TXT;

    public function __construct(private RagAnswerer $rag, private PriceVerifier $prices, private SmallTalk $smallTalk, private ProductService $products) {}

    /** @return array{text:string,reason:?string} */
    public function ask(Product $product, string $message, string $actor): array
    {
        if (($reply = $this->smallTalk->reply($message)) !== null) {
            return ['text' => $reply, 'reason' => 'small_talk'];
        }

        $answer = $this->rag->answerFrom($this->hits($product), $message, [
            'actor' => $actor,
            'feature' => 'qa.product',
            'extra_system' => self::RULES,
        ]);

        if (! $answer->answered) {
            return ['text' => $answer->reason === 'no_context' ? self::NO_INFO : $answer->text, 'reason' => $answer->reason];
        }

        if ($this->prices->unverified($answer->text, $this->allowedPrices($product)) !== []) {
            return ['text' => self::PRICE_FALLBACK, 'reason' => 'unverified_price'];
        }

        return ['text' => $answer->text, 'reason' => null];
    }

    /** @return list<SearchHit> */
    private function hits(Product $product): array
    {
        $product->loadMissing(['category', 'productVariants.attributeValues.attribute', 'specs', 'attributeValues.attribute']);

        $hits = [new SearchHit((string) $product->id, 0, $this->productInfo($product), ['type' => 'product'], 1.0)];

        if (($reviews = $this->reviewsBlock($product)) !== null) {
            $hits[] = new SearchHit((string) $product->id, 1, $reviews, ['type' => 'reviews'], 1.0);
        }

        return $hits;
    }

    private function productInfo(Product $product): string
    {
        $lines = ['Sản phẩm: '.$product->title];

        if ($product->category) {
            $lines[] = 'Danh mục: '.$product->category->name;
        }

        [$current, $original] = $this->prices($product);
        $lines[] = 'Giá hiện tại: '.$this->money($current);
        if ($original !== null) {
            $lines[] = 'Giá gốc: '.$this->money($original);
        }
        $lines[] = 'Tình trạng: '.($product->isOutOfStock() ? 'hết hàng' : 'còn hàng');

        foreach ($product->productVariants as $variant) {
            $lines[] = 'Phiên bản '.($variant->name ?: 'mặc định').': '.$this->money($this->products->getEffectivePrice($product, $variant))
                .((int) $variant->stock > 0 ? ' (còn hàng)' : ' (hết hàng)');
        }

        $specs = $product->specs->map(fn ($s) => trim(($s->spec_label ?: $s->spec_key).': '.$s->spec_value))->filter()->implode("\n");
        if ($specs !== '') {
            $lines[] = "Thông số:\n".$specs;
        }

        $attributes = $product->attributeValues
            ->groupBy(fn ($v) => $v->attribute?->name ?? 'Khác')
            ->map(fn ($values, $name) => $name.': '.$values->pluck('name')->implode(', '))
            ->implode("\n");
        if ($attributes !== '') {
            $lines[] = "Thuộc tính:\n".$attributes;
        }

        $description = $this->plain((string) $product->description);
        if ($description !== '') {
            $lines[] = 'Mô tả: '.mb_substr($description, 0, 1500);
        }

        return implode("\n", $lines);
    }

    /** Chỉ lấy đánh giá đã duyệt; không đưa tên người đánh giá. Nội dung là dữ liệu không tin cậy nên được cắt ngắn và đánh dấu rõ. */
    private function reviewsBlock(Product $product): ?string
    {
        $reviews = $product->reviews()->latest('id')->limit(self::MAX_REVIEWS)->get(['rating', 'title', 'body']);
        if ($reviews->isEmpty()) {
            return null;
        }

        $all = $product->reviews();
        $lines = ['Đánh giá của khách (ý kiến cá nhân, đã duyệt). Trung bình '.number_format((float) $all->avg('rating'), 1, ',', '.').'/5 trên '.$all->count().' đánh giá.'];

        foreach ($reviews as $review) {
            $text = $this->plain(trim(($review->title ? $review->title.'. ' : '').$review->body));
            if ($text !== '') {
                $lines[] = '- '.(int) $review->rating.'/5: '.mb_substr($text, 0, self::MAX_REVIEW_CHARS);
            }
        }

        return implode("\n", $lines);
    }

    /** @return list<float> */
    private function allowedPrices(Product $product): array
    {
        [$current, $original] = $this->prices($product);
        $allowed = array_filter([$current, $original], fn ($v) => $v !== null);

        foreach ($product->productVariants as $variant) {
            $source = $variant->price !== null ? $variant : $product; // biến thể không có giá riêng thì kế thừa giá sản phẩm (như checkout)
            $allowed[] = $this->products->getEffectivePrice($product, $variant);
            if ((float) $source->sale_price > 0 && (float) $source->sale_price < (float) $source->price) {
                $allowed[] = (float) $source->price; // giá gốc khi đang giảm
            }
        }

        return array_values($allowed);
    }

    /** @return array{0:float,1:?float} [giá hiện tại, giá gốc nếu đang giảm] */
    private function prices(Product $product): array
    {
        $price = (float) $product->price;
        $sale = (float) ($product->sale_price ?? 0);

        return ($sale > 0 && $sale < $price) ? [$sale, $price] : [$price, null];
    }

    private function money(float $value): string
    {
        return number_format($value, 0, ',', '.').'đ';
    }

    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
