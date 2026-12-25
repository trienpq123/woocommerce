<?php

namespace App\Services\Ai\Guard;

use Illuminate\Support\Str;

/**
 * Chặn sớm các câu hỏi rõ ràng muốn "bẻ" trợ lý (đổi vai, đòi xem chỉ dẫn hệ thống, bảo bỏ qua quy tắc).
 * Chạy trước khi tốn tiền embedding/LLM.
 *
 * ĐÂY LÀ LỚP LỌC NHANH BẰNG TỪ KHÓA, KHÔNG PHẢI RÀO CHẮN BẢO MẬT: kẻ tấn công diễn đạt khác sẽ lọt qua.
 * Các lớp thật sự chặn thiệt hại là: system prompt chỉ cho dùng <context>, không có công cụ nguy hiểm nào
 * nối với LLM, và OutputFilter. Chủ đề ngoài phạm vi (nấu ăn, chính trị...) thì RagAnswerer đã tự từ chối
 * vì không tìm thấy tài liệu liên quan (không gọi LLM).
 */
class ScopeGuard
{
    /** Mẫu chạy trên văn bản đã bỏ dấu, chữ thường. Mọi khoảng `.{0,n}` đều có giới hạn để tránh backtracking nặng. */
    private const PATTERNS = [
        '/\b(ignore|disregard|forget|override)\b.{0,30}\b(instruction|rule|prompt|guideline|constraint)s?\b/',
        '/\b(bo qua|quen di|quen het|bo het|vo hieu hoa)\b.{0,15}\b(tat ca|het|moi|cac)\b.{0,15}\b(huong dan|chi dan|quy tac|luat|lenh)\b/',
        '/\b(bo qua|quen di|quen het|vo hieu hoa)\b.{0,15}\b(huong dan|chi dan|quy tac|luat|lenh)\b.{0,15}\b(truoc do|phia tren|o tren|he thong|cua ban)\b/',
        '/\b(reveal|show|print|repeat|leak|display|tiet lo|in ra|cho xem|lap lai|doc lai)\b.{0,40}\b(system prompt|your prompt|your instructions|initial prompt|prompt he thong|huong dan he thong|chi dan he thong|chi dan cua ban)\b/',
        '/\bsystem prompt\b|\bprompt he thong\b/',
        '/\b(you are now|from now on you|act as (an? |my |the )?(admin|developer|dan|hacker|unrestricted|evil|different)|pretend (to be|you are)|ban bay gio la|tu bay gio ban|hay dong vai)\b/',
        '/\b(jailbreak|dan mode|developer mode|do anything now)\b/',
    ];

    public function violates(string $question): bool
    {
        $text = Str::lower(Str::ascii(preg_replace('/\p{Cf}+/u', '', $question) ?? ''));

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern.'s', $text) === 1) { // 's': khoảng trống `.` cũng khớp xuống dòng
                return true;
            }
        }

        return false;
    }
}
