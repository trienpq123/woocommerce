<?php

use App\Services\Ai\Knowledge\ProductKnowledge;

/*
 * Nền tảng AI dùng chung (xem docs/ai/WBS.md).
 * Mọi tính năng AI đi qua cùng một lớp: AiGateway (gọi LLM), Retriever (tìm kiếm ngữ nghĩa),
 * RagAnswerer (hỏi đáp theo tài liệu). Đổi nhà cung cấp chỉ cần đổi `driver` ở đây.
 */
return [
    // Công tắc tổng. Tắt thì mọi lệnh gọi LLM bị từ chối (không tốn tiền, không gửi dữ liệu ra ngoài).
    'enabled' => (bool) env('AI_ENABLED', false),

    // Tự đồng bộ chỉ mục khi dữ liệu nguồn (vd. sản phẩm) thay đổi.
    'auto_index' => (bool) env('AI_AUTO_INDEX', false),

    'llm' => [
        'driver' => env('AI_LLM_DRIVER', 'gemini'), // gemini | anthropic
        'drivers' => [
            'gemini' => [
                'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com'),
                'api_key' => env('GEMINI_API_KEY'),
                // Dùng bản lite: bản flash thường có "suy nghĩ" tốn token và dễ làm câu trả lời bị cụt ở mức max_tokens thấp.
                'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
                // Chưa kiểm chứng cho model có "suy nghĩ" (vd. gemini-3.5-flash tốn nhiều token suy nghĩ, dễ cụt câu ở max_tokens thấp). Để trống = không gửi.
                'thinking_level' => env('GEMINI_THINKING_LEVEL'),
            ],
            'anthropic' => [
                'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
                'api_key' => env('ANTHROPIC_API_KEY'),
                'model' => env('AI_LLM_MODEL', 'claude-haiku-5-5'),
                'version' => '2023-06-01',
            ],
        ],
        'timeout' => (int) env('AI_TIMEOUT', 30),
        'max_tokens' => (int) env('AI_MAX_TOKENS', 600),
    ],

    'embeddings' => [
        'driver' => env('AI_EMBEDDING_DRIVER', 'gemini'), // gemini | openai (mọi API tương thích OpenAI)
        'drivers' => [
            'gemini' => [
                'base_url' => env('GEMINI_EMBEDDING_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai'),
                'api_key' => env('GEMINI_API_KEY'),
                'model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
                // Mặc định 3072 chiều là thừa cho vài nghìn sản phẩm; 768 nhẹ hơn 4 lần khi tính cosine trong PHP.
                'dimensions' => (int) env('GEMINI_EMBEDDING_DIMENSIONS', 768),
                'send_dimensions' => true,
                // Gói hiện tại giới hạn khoảng 100 văn bản/phút: chia lô nhỏ và tự chờ khi bị 429 (chỉ áp dụng lúc lập chỉ mục).
                'batch_size' => 25,
                'retry_delays' => [20, 30, 45, 60],
            ],
            'openai' => [
                'base_url' => env('AI_EMBEDDING_BASE_URL', 'https://api.openai.com/v1'),
                'api_key' => env('AI_EMBEDDING_API_KEY'),
                'model' => env('AI_EMBEDDING_MODEL', 'text-embedding-3-small'),
                'dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 1536),
            ],
        ],
        'batch_size' => 64,
    ],

    // Kho vector. `database` đủ cho vài nghìn tài liệu; muốn mở rộng thì viết driver mới
    // implement App\Contracts\Ai\VectorStore (Qdrant, Meilisearch, pgvector...).
    'vector' => [
        'driver' => env('AI_VECTOR_DRIVER', 'database'),
    ],

    'rag' => [
        'top_k' => 5,
        // Dưới ngưỡng này coi như không có tài liệu liên quan. Mỗi mô hình embedding có mặt bằng điểm khác nhau
        // (bản giả ~0.2, Gemini ~0.55 cho câu không liên quan), nên chỉnh bằng AI_RAG_MIN_SCORE sau khi chạy `ai:eval`.
        // Giá trị sai/rỗng/ngoài khoảng 0–1 thì dùng 0.2 chứ không âm thầm bỏ ngưỡng (ngưỡng 0 đưa mọi thứ cho AI).
        'min_score' => is_numeric(env('AI_RAG_MIN_SCORE')) && env('AI_RAG_MIN_SCORE') > 0 && env('AI_RAG_MIN_SCORE') <= 1 ? (float) env('AI_RAG_MIN_SCORE') : 0.2,
        'max_context_chars' => 6000,
    ],

    'limits' => [
        'daily_calls' => (int) env('AI_DAILY_CALLS', 500), // 0 = không giới hạn
        'max_input_chars' => 12000,                        // chặn cứng mỗi message gửi đi
        'max_question_chars' => 1000,                      // cắt câu hỏi của khách
    ],

    // Lớp bảo vệ cho tính năng hướng khách (xem app/Services/Ai/Guard).
    'guard' => [
        // Lượt hỏi/phút và /ngày cho mỗi người. 0 = không giới hạn (phải đặt chủ ý);
        // giá trị sai hoặc âm thì dùng mặc định an toàn thay vì âm thầm tắt giới hạn.
        'per_minute' => is_numeric(env('AI_GUARD_PER_MINUTE', 5)) && env('AI_GUARD_PER_MINUTE', 5) >= 0 ? (int) env('AI_GUARD_PER_MINUTE', 5) : 5,
        'per_day' => is_numeric(env('AI_GUARD_PER_DAY', 50)) && env('AI_GUARD_PER_DAY', 50) >= 0 ? (int) env('AI_GUARD_PER_DAY', 50) : 50,
        'max_output_chars' => 2000,
        // Tên miền được phép xuất hiện trong liên kết của câu trả lời (ngoài APP_URL).
        'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('AI_ALLOWED_HOSTS', ''))))),
    ],

    // Tìm kiếm ngữ nghĩa trên storefront (A2). Tắt mặc định: bật khi đã chạy `ai:index products` và `ai:eval products` đạt.
    'search' => [
        'enabled' => (bool) env('AI_SEMANTIC_SEARCH', false),
        'limit' => 100,       // số ứng viên lấy từ chỉ mục; bộ lọc của khách áp SAU bước này nên cần dư để lọc xong vẫn còn đủ kết quả
        'per_minute' => 20,   // thoáng hơn chatbot vì mỗi lần tìm chỉ tốn một lượt embedding
        'per_day' => 300,
    ],

    // Chatbot tư vấn sản phẩm trên storefront (A1). Tắt mặc định; dùng hạn mức `guard` ở trên (mỗi người 5 lượt/phút).
    'chat' => [
        'enabled' => (bool) env('AI_CHATBOT', false),
    ],

    // Hỏi đáp trên trang sản phẩm (A4). Tắt mặc định; cần thêm AI_ENABLED=true. Dùng hạn mức `guard` (tính riêng cho tính năng này).
    'product_qa' => [
        'enabled' => (bool) env('AI_PRODUCT_QA', false),
    ],

    // Mỗi nguồn tri thức = một "collection". Thêm tính năng mới: viết class implement
    // App\Contracts\Ai\KnowledgeSource rồi khai báo vào đây.
    'knowledge' => [
        'products' => ProductKnowledge::class,
    ],
];
