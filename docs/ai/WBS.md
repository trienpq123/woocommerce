# WBS: Tính năng AI / RAG

Phạm vi: các ý tưởng A1–A14, B1–B12 và hạng mục nền C0–C7 trong danh sách đề xuất. Trạng thái: `todo` → `doing` → `review` → `done` | `dropped`.

Điểm ưu tiên (0–5) do chủ dự án chấm; cột này để trống cho tới khi có điểm. Công sức: S ≈ 1–3 ngày, M ≈ 1–2 tuần, L > 2 tuần (ước lượng thô, chưa tính dữ liệu thực).

## 0. Nguyên tắc

1. **Mọi tính năng đi qua nền chung** (mục 1). Không gọi API của nhà cung cấp trực tiếp từ controller hay service nghiệp vụ.
2. **AI không quyết định tiền.** Không tự đặt giá, giảm giá, tạo coupon hay đổi trạng thái đơn.
3. **Hạn chế gửi thông tin cá nhân ra ngoài.** `AiGateway` che email, số điện thoại, thẻ, CCCD (kể cả prompt hệ thống) bằng regex, nên **không bắt được mọi dạng**. Tính năng mới phải đi qua `AiGateway`/`Retriever`, không inject `LlmClient` trực tiếp, và không đưa dữ liệu nhạy cảm vào prompt ngay từ đầu.
4. **Tắt được trong một dòng**: `AI_ENABLED=false` chặn mọi lệnh gọi LLM.
5. **Mỗi tính năng có bộ câu hỏi mẫu** (C4) và test trước khi bật cho khách.
6. Tính năng chạm dữ liệu cá nhân hoặc database thật (A7, B6) phải qua phân quyền và được security review riêng.

## 1. Nền tảng (đợt 0): đã làm

Nhánh `feature/ai-foundation`. Cấu hình ở `config/ai.php`, mã ở `app/Services/Ai/`, hợp đồng ở `app/Contracts/Ai/`.

| ID | Hạng mục | Trạng thái | Nằm ở đâu |
|---|---|---|---|
| C0.1 | Config + công tắc tổng + biến môi trường | done | `config/ai.php`, `.env.example` |
| C0.2 | Hợp đồng: `LlmClient`, `Embedder`, `VectorStore`, `KnowledgeSource` | done | `app/Contracts/Ai/` |
| C0.3 | Driver LLM: `gemini`, `anthropic` (bản giả chỉ nằm trong `tests/Support/Ai`) | done | `app/Services/Ai/Llm/` |
| C0.4 | Driver embedding: `gemini`, `openai` (mọi API tương thích) | done | `app/Services/Ai/Embedding/` |
| C0.5 | Kho vector trong database (`ai_documents`), thay được bằng Qdrant/Meilisearch | done | `app/Services/Ai/Vector/` |
| C2 | `AiGateway`: bật/tắt, hạn mức gọi mỗi ngày, che PII, cắt đầu vào, nhật ký chi phí (`ai_usage_logs`, không lưu nội dung) | done | `app/Services/Ai/AiGateway.php` |
| C1 | `Indexer` (chỉ nhúng lại phần đổi, tự lập lại khi đổi mô hình), job đồng bộ khi sản phẩm đổi, lệnh `ai:index` | done | `Indexer.php`, `app/Jobs/Ai/` |
| C0.6 | `Retriever` (tìm kiếm ngữ nghĩa) và `RagAnswerer` (hỏi đáp theo tài liệu, chặn tiêm lệnh, không gọi LLM khi không có tài liệu liên quan) | done | `Retriever.php`, `RagAnswerer.php` |
| C0.7 | Nguồn tri thức mẫu: sản phẩm đã đăng bán | done | `Knowledge/ProductKnowledge.php` |
| C0.8 | Lệnh khám phá `ai:ask {collection} {câu hỏi} [--no-llm]` | done | `app/Console/Commands/` |
| C0.9 | Test: 30 test (kho vector, indexer, gateway, driver, RAG, lệnh) | done | `tests/Feature/Ai/` |

**Chưa kiểm chứng ở nền:** chưa gọi API Gemini/Anthropic/OpenAI thật trong test tự động (test dùng `Http::fake`; Gemini mới chỉ thử tay); chưa đo chất lượng tìm kiếm trên dữ liệu sản phẩm thật (test dùng embedding giả chỉ khớp từ khóa); kho vector trong database tính cosine bằng PHP nên chỉ phù hợp vài nghìn tài liệu.

### Việc còn lại của nền

| ID | Việc | Công sức | Ghi chú |
|---|---|---|---|
| C3 | Lớp bảo vệ nâng cao: giới hạn lượt hỏi theo người dùng/IP (`RateLimiter`), lọc đầu ra, chặn chủ đề ngoài phạm vi | M (**done**) | `app/Services/Ai/Guard/`. Tính năng hướng khách bắt buộc truyền `actor` cho `RagAnswerer`. Còn thiếu khi có endpoint: cấu hình trusted proxies, trả HTTP 429 |
| C4 | Bộ câu hỏi mẫu + lệnh `ai:eval` chấm tự động (đúng sản phẩm có nằm trong top-k không) | S (**done**) | `app/Services/Ai/Eval/`, `AiEvalCommand.php`, mẫu ở `docs/ai/eval/products.example.json`. Dùng: `cp docs/ai/eval/products.example.json resources/ai/eval/products.json` (sửa slug cho đúng shop) rồi `php artisan ai:eval products` |
| C5 | Trang admin xem chi phí và số lượt gọi theo tính năng | S | Dữ liệu đã có ở `ai_usage_logs` |
| C6 | Driver kho vector ngoài (Qdrant/Meilisearch) | M | Chỉ làm khi vượt vài nghìn tài liệu |
| C7 | Kiểm thử với embedding và LLM thật trên môi trường staging | S | Cần khóa API và chi phí |

## 2. Cách thêm một tính năng RAG mới (không sửa lõi)

1. Viết class `implements KnowledgeSource` (ví dụ `PolicyKnowledge`) trả về các `Document` (nội dung, metadata). Các chunk của cùng một bản ghi phải liền nhau.
2. Khai báo vào `config/ai.php` → `knowledge`: `'policies' => PolicyKnowledge::class`.
3. Chạy `php artisan ai:index policies`, thử bằng `php artisan ai:ask policies "đổi trả trong bao lâu?"`.
4. Trong controller/service: `app(RagAnswerer::class)->answer('policies', $câuHỏi, ['feature' => 'chat.policy', 'actor' => AiActor::fromRequest($request)])`. Dùng `Retriever` nếu chỉ cần tìm kiếm, không cần LLM.
5. Muốn tự đồng bộ khi dữ liệu đổi: dispatch `SyncKnowledgeSource('policies', $id)` trong observer của model đó (xem `ProductObserver`).
6. Viết test với `Tests\Support\Ai\FakeLlmClient` và `FakeEmbedder` (xem `tests/Feature/Ai/AiTestCase.php`).

**Đổi nhà cung cấp:** `AI_LLM_DRIVER`, `AI_EMBEDDING_DRIVER` trong `.env`; hoặc đăng ký driver mới bằng `AiManager::extend('llm', 'tên', fn ($config) => ...)`.

## 3. Các tính năng

Mỗi tính năng dùng nền ở mục 1. "Phụ thuộc" chỉ liệt kê phần ngoài nền.

### Đợt 1: hỏi đáp và tìm kiếm trên dữ liệu có sẵn (rủi ro thấp)

| ID | Việc | Công sức | Phụ thuộc | Nghiệm thu | Điểm | Trạng thái |
|---|---|---|---|---|---|---|
| A2 | Tìm kiếm ngữ nghĩa trên storefront | M | C4 | Câu hỏi tự nhiên trả đúng sản phẩm trong top 5 ở bộ câu hỏi mẫu; có chế độ tìm thường khi AI tắt (Đã làm: `Search/SemanticProductSearch.php`, nối vào `ProductCatalogService::search`. Bật bằng `AI_SEMANTIC_SEARCH=true`. Cần `AI_ENABLED=true` **và** `AI_SEMANTIC_SEARCH=true`, rồi `ai:index products` và `ai:eval products` đạt trước khi bật cho khách; chưa đo với embedding thật) | | review |
| A1 | Chatbot tư vấn sản phẩm | M | C3, C4 | Trả lời chỉ dựa trên sản phẩm có thật, có link; không có dữ liệu thì nói không biết (Đã làm: `Chat/ProductChatService`, `Guard/PriceVerifier`, `POST /ai/chat`, khung chat `partials/ai-chat.blade.php`. Bật bằng `AI_ENABLED=true` **và** `AI_CHATBOT=true`. Một lượt hỏi, một lượt đáp, chưa nhớ hội thoại; chưa thử với LLM thật) | | review |
| A4 | Hỏi đáp trên trang sản phẩm | S | A1 | Chỉ dùng thông số và review của sản phẩm đó | Cờ `AI_ENABLED` + `AI_PRODUCT_QA`; không dùng chỉ mục, đưa thẳng dữ liệu sản phẩm + review đã duyệt cho AI | review |
| A6 | Trợ lý chính sách (bảo hành, đổi trả, giao hàng, trả góp) | S | Nguồn `PolicyKnowledge`; **chủ shop cung cấp nội dung chính sách** | Trích đúng điều khoản, không tự bịa cam kết | | todo |
| A3 | So sánh 2–3 sản phẩm | S | — | Bảng thông số lấy từ DB, AI chỉ diễn giải | | todo |
| A12 | Hỏi đáp bài viết, tin công nghệ | S | Nguồn `ArticleKnowledge` | Dẫn link bài gốc | | todo |
| A10 | Quiz chọn máy theo ngân sách, nhu cầu | S | A1 | Kết quả là sản phẩm còn hàng trong tầm giá | | todo |

### Đợt 2: nội dung và vận hành cho admin (admin duyệt trước khi áp dụng)

| ID | Việc | Công sức | Nghiệm thu | Điểm | Trạng thái |
|---|---|---|---|---|---|
| B1 | Sinh mô tả, SEO title, meta từ thông số | S | Bản nháp hiện trong form, admin sửa và lưu; không tự ghi vào DB | | todo |
| B2 | Sinh bài viết, nội dung banner, email khuyến mãi | S | Như B1; qua bộ lọc HTML sẵn có | | todo |
| B4 | Kiểm duyệt review (spam, chửi bậy) | S | Chỉ gắn nhãn cho admin xem, không tự xóa | | todo |
| B5 | Phân tích cảm xúc review, báo cáo điểm yếu từng sản phẩm | S | Báo cáo trong admin | | todo |
| A5 | Tóm tắt review: ưu điểm, nhược điểm | S | Chỉ tóm tắt review đã duyệt; hiện ngày cập nhật | | todo |
| B11 | Dịch nội dung sản phẩm, bài viết | S | Bản dịch lưu riêng, admin duyệt | | todo |
| B12 | Tự đặt tên, alt text cho ảnh sản phẩm | S | Cần mô hình hiểu ảnh; admin duyệt | | todo |
| B3 | Làm sạch dữ liệu crawl: gán danh mục, thuộc tính, chuẩn hóa tên | M | Chạy trên bản nháp, có bước duyệt; kết hợp `app/Services/Crawler` | | todo |

### Đợt 3: gợi ý và chăm sóc khách

| ID | Việc | Công sức | Phụ thuộc | Điểm | Trạng thái |
|---|---|---|---|---|---|
| A8 | Gợi ý sản phẩm tương tự, mua kèm | M | Embedding sản phẩm (đã có) + lịch sử đơn | | todo |
| A9 | Trợ lý phụ kiện tương thích | M | **Cần bảng tương thích phụ kiện–máy** | | todo |
| B7 | Gợi ý soạn trả lời cho nhân viên CSKH | M | A6, quyền xem đơn của nhân viên | | todo |
| A14 | Nhắc giỏ hàng bỏ quên bằng nội dung cá nhân hóa | S | Queue; **chủ shop duyệt mẫu nội dung** | | todo |
| B10 | Theo dõi giá đối thủ qua crawler, cảnh báo giá lệch | M | Chỉ cảnh báo, không tự đổi giá | | todo |

### Đợt 4: rủi ro cao, làm sau cùng và cần security review

| ID | Việc | Công sức | Rủi ro chính | Điểm | Trạng thái |
|---|---|---|---|---|---|
| A7 | Tra cứu đơn qua chat | M | Lộ đơn người khác (IDOR). Bắt buộc đăng nhập, chỉ truy vấn đơn của chính người đó qua công cụ có kiểm tra quyền | | todo |
| B6 | Trợ lý admin hỏi số liệu bằng tiếng Việt | L | Chạy SQL do AI sinh. Chỉ dùng bộ truy vấn dựng sẵn, không cho AI viết SQL tự do | | todo |
| B8 | Phát hiện đơn đáng ngờ | M | Chặn nhầm khách thật. Chỉ gắn cờ cho người duyệt, không tự hủy | | todo |
| B9 | Dự báo tồn kho, gợi ý nhập hàng | L | Cần đủ dữ liệu lịch sử bán | | todo |
| A11 | Tìm bằng ảnh | L | Mô hình ảnh, chi phí cao | | todo |
| A13 | Gợi ý trade-in | M | Cần bảng giá thu cũ | | todo |

## 4. Thứ tự đề xuất

`Nền + C4 + C3 (đã xong)` → `A2` → `A1 (đang review)` → `A4 + A6` → `B1/B2/B4/B5` → đợt 3 → đợt 4.
Lý do: A2 dùng trực tiếp `Retriever` nên kiểm chứng sớm chất lượng embedding thật; A1/A4/A6 dùng `RagAnswerer`; đợt 2 nằm ở admin nên rủi ro với khách bằng 0.

## 5. Câu hỏi mở

- Dùng nhà cung cấp nào cho embedding (OpenAI, Voyage, dịch vụ tự host)? Quyết định ảnh hưởng chi phí và việc dữ liệu rời khỏi máy chủ.
- Ngân sách API mỗi tháng (đặt `AI_DAILY_CALLS`).
- Ai cung cấp và duy trì nội dung chính sách cho A6?
- Chatbot dành cho khách chưa đăng nhập, hay chỉ người đã đăng nhập?
