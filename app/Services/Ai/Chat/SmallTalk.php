<?php

namespace App\Services\Ai\Chat;

use Illuminate\Support\Str;

/**
 * Trả lời sẵn các câu xã giao rất ngắn (chào, cảm ơn, tạm biệt, "bạn làm được gì") mà không gọi AI.
 *
 * Lý do: những câu này không liên quan sản phẩm nên bước tìm kiếm sẽ không ra gì và bot sẽ trả lời cộc lốc.
 * Gọi LLM cho chúng thì tốn tiền vô ích và mở thêm bề mặt bị lạm dụng. Chỉ khớp NGUYÊN CÂU (sau khi bỏ dấu và dấu câu),
 * nên "hello có iphone không" vẫn đi vào luồng tư vấn bình thường.
 */
class SmallTalk
{
    public const GREETING = 'Chào bạn! Mình là trợ lý tư vấn của cửa hàng. Bạn đang tìm điện thoại như thế nào? Ví dụ: "máy chụp đêm đẹp", "pin trâu dưới 5 triệu", "điện thoại chơi game".';

    public const THANKS = 'Rất vui được giúp bạn! Cần tư vấn thêm sản phẩm nào cứ hỏi mình nhé.';

    public const BYE = 'Cảm ơn bạn đã ghé cửa hàng. Hẹn gặp lại bạn!';

    public const HELP = 'Mình có thể gợi ý điện thoại và phụ kiện theo nhu cầu của bạn (camera, pin, hiệu năng, tầm giá...). Bạn thử hỏi: "máy chụp đêm đẹp" hoặc "điện thoại pin trâu dưới 5 triệu" nhé.';

    /** @var array<string,list<string>> */
    private const INTENTS = [
        'greeting' => ['hello', 'hi', 'hey', 'alo', 'chao', 'xin chao', 'chao ban', 'chao shop', 'chao ad', 'hello shop', 'hi shop', 'shop oi', 'ad oi', 'ban oi', 'hello ban', 'hi ban'],
        'thanks' => ['cam on', 'cam on ban', 'cam on shop', 'thanks', 'thank you', 'thank', 'ok cam on', 'ok cam on ban', 'ok'],
        'bye' => ['tam biet', 'bye', 'goodbye', 'hen gap lai', 'bye bye'],
        'help' => ['ban lam duoc gi', 'ban giup duoc gi', 'ban la ai', 'ban co the giup gi', 'giup gi', 'huong dan', 'help', 'ban ban gi', 'shop ban gi', 'cua hang ban gi'],
    ];

    private const REPLIES = [
        'greeting' => self::GREETING,
        'thanks' => self::THANKS,
        'bye' => self::BYE,
        'help' => self::HELP,
    ];

    public function reply(string $message): ?string
    {
        $text = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($message))) ?? '');
        if ($text === '' || strlen($text) > 40) {
            return null;
        }

        foreach (self::INTENTS as $intent => $phrases) {
            if (in_array($text, $phrases, true)) {
                return self::REPLIES[$intent];
            }
        }

        return null;
    }
}
