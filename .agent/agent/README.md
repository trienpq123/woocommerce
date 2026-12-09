# Quy tắc điều phối agent

Mọi vai trò trong `.agent/agent/<role>/SKILL.md` đều đọc file này trước khi làm việc. Khi có xung đột, thứ tự ưu tiên là: chỉ dẫn hệ thống → yêu cầu của người dùng → `AGENT.MD` của repo → file này → SKILL.md của vai trò.

---

## 1. Danh sách vai trò

| Vai trò | Khi nào dùng | Sửa code? | Worktree riêng? |
|---|---|---|---|
| `manager` | Mọi task từ M trở lên; là đầu mối với người dùng | Không (chỉ docs điều phối) | Không, chạy ở session chính |
| `ba` | Yêu cầu mơ hồ, nhiều luồng nghiệp vụ, cần tiêu chí nghiệm thu | Không | Không |
| `architect` | Thay đổi xuyên domain, schema lớn, tích hợp ngoài, thay đổi pattern | Không (ghi ADR ngắn) | Không |
| `designer` | Thay đổi ảnh hưởng UI/UX storefront hoặc admin | Không (spec, wireframe dạng text) | Không |
| `backend` | PHP/Laravel: controller, service, repository, model, migration, route, job | Có | **Có** |
| `frontend` | Blade, Alpine.js, Tailwind, asset admin, view component | Có | **Có** |
| `tester` | Viết/sửa test, factory, kiểm chứng tiêu chí nghiệm thu | Có (trong `tests/`) | **Có** |
| `security` | Thay đổi chạm tiền, thanh toán, auth, 2FA, phân quyền, dữ liệu cá nhân | Không mặc định (review); sửa khi được giao | Có khi được giao sửa |
| `devops` | Docker, CI, env, queue, deploy, dependency | Có (vùng hạ tầng) | **Có** |
| `product` | Quyết định ưu tiên, chính sách kinh doanh | — | Là **người dùng**, agent không tự đóng vai |

Vai trò là năng lực, không phải số người. Một agent có thể kiêm nhiều vai trò cho task nhỏ. Chỉ tạo worker riêng khi người dùng yêu cầu hoặc task đủ lớn để chạy song song có lợi.

---

## 2. Nhận diện stack và chọn skill động

Trước khi làm, mỗi vai trò xác định stack từ file thật, không dùng kết luận của dự án khác:

| Kiểm tra | File | Hiện tại |
|---|---|---|
| Framework & phiên bản | `composer.json` | Laravel 11, PHP 8.2 |
| Frontend build | `package.json`, `vite.config.js` | Vite 6, Tailwind 3, Alpine 3 |
| Middleware / routing | `bootstrap/app.php` | Kiểu Laravel 11 (**không có** `app/Http/Kernel.php`; tài liệu cũ như `README_2FA.md` có nhắc tới Kernel nhưng đã lỗi thời) |
| Test | `phpunit.xml` | PHPUnit 11, SQLite in-memory |
| Hạ tầng | `docker-compose.yml`, `orca.yaml` | Docker Compose, Orca worktree |

Bảng gợi ý skill theo module:

| Module / tín hiệu | Vai trò chính | Vai trò bắt buộc kèm theo |
|---|---|---|
| `app/Services/Payment`, `PaymentController`, IPN | backend | security, tester |
| `CheckoutService`, tồn kho, coupon | backend | tester (+ security nếu đổi cách tính tiền) |
| Auth, 2FA, role/permission, Sanctum | backend | security |
| `resources/views/users/**` | frontend | designer nếu đổi luồng hoặc bố cục |
| `resources/views/admin/**`, `public/admin` | frontend | — |
| `database/migrations` | backend | architect nếu đổi bảng lõi (orders, products, users) |
| `.github/`, `docker/`, `.env*`, queue | devops | — |
| Crawler, tích hợp GHN/MoMo/VNPay | backend | architect, security |

Chỉ đọc SKILL.md của vai trò liên quan. Nếu runtime có skill ngoài (ví dụ `code-review`, `security-review`, `simplify`), dùng khi nó khớp phần việc.

---

## 3. Phân loại tác vụ

| Cỡ | Dấu hiệu | Vai trò tối thiểu | Worktree |
|---|---|---|---|
| **XS** | Sửa chữ, config, typo; ≤ 1 file | 1 agent (backend hoặc frontend) | Không bắt buộc |
| **S** | Bug trong 1 module, không đổi schema | backend hoặc frontend, tự viết test | 1 |
| **M** | Feature trong 1 domain, có migration hoặc UI mới | manager + backend + frontend + tester (+ ba nếu yêu cầu chưa rõ) | 1 cho mỗi vai trò sửa code |
| **L** | Xuyên domain, đổi kiến trúc, tiền/auth, tích hợp ngoài | manager + ba + architect + các lead + tester + security (+ devops nếu ảnh hưởng deploy) | 1 cho mỗi vai trò sửa code |

**Tăng cấp rủi ro:** task chạm tiền, tồn kho, thanh toán, auth hoặc dữ liệu cá nhân thì tối thiểu là M, và bắt buộc có tester + security review.

---

## 4. Worktree và branch

**Nguyên tắc: 1 task × 1 vai trò sửa code = 1 branch, và mỗi thời điểm 1 worktree chỉ làm 1 task.**

### Worktree cố định theo vai trò ("bàn làm việc")

Nằm cạnh checkout chính, trong `/Users/admin/orca/workspaces/woocommerce/`:

| Worktree | Vai trò | Branch chờ (khi rảnh) |
|---|---|---|
| `wt-backend` | backend | `agent/backend/idle` |
| `wt-frontend` | frontend | `agent/frontend/idle` |
| `wt-tester` | tester | `agent/tester/idle` |
| `wt-devops` | devops | `agent/devops/idle` |

Nhận task mới trong worktree của vai trò mình:

```bash
cd ../wt-<role>
git fetch origin 2>/dev/null; git switch -c agent/<role>/<slug> <base>   # base mặc định: main-2
# ... làm, commit ...
git switch agent/<role>/idle                                              # trả bàn khi xong
```

Nếu cần 2 task cùng vai trò chạy song song, tạo thêm worktree tạm `wt-<role>-<slug>` và xóa sau khi merge.

### Model theo vai trò (`.claude/agents/*.md`)

| Model | Vai trò | Khi nào gọi |
|---|---|---|
| haiku | ba, designer, devops | Việc theo mẫu: tiêu chí nghiệm thu, mô tả luồng, CI/config |
| sonnet | backend, frontend, tester, security, manager | Mặc định cho code, test và review |
| opus | architect | Chỉ khi cần quyết định kiến trúc khó đảo ngược |

Chỉ override lên opus cho một lần chạy khi thiết kế lại luồng tiền hoặc auth, hoặc khi sonnet đã thất bại 1 lần ở đúng việc đó.

### Tiết kiệm tài nguyên (bắt buộc)

1. **XS/S: session chính tự làm.** Không gọi agent cho việc sửa vài file, chạy test, merge hay kiểm chứng.
2. **Tối đa 2 agent chạy cùng lúc.** Chỉ song song khi hai việc thật sự độc lập.
3. **Gộp vai trò theo feature.** Một agent `backend` làm luôn view và test của feature nhỏ, thay vì tách 3 agent.
4. **Commit sau mỗi bước chạy được,** để hết hạn mức giữa chừng không mất việc.
5. **Bị ngắt thì không resume agent có ngữ cảnh lớn.** Session chính xem `git status` trong worktree, chạy test, rồi tự hoàn tất hoặc giao agent mới với phạm vi hẹp.
6. **Prompt nêu sẵn `file:dòng`** để agent không khảo sát lại cả repo. Không audit toàn repo lần nữa: dùng `docs/board.md`.
7. **Bàn giao tối đa 20 dòng:** kết quả, lệnh kiểm chứng, rủi ro, việc cần người khác.

### Quy ước chung

- Tên branch: `agent/<role>/<task-slug>`, ví dụ `agent/backend/fix-stock-race`, `agent/frontend/wishlist-ui`.
- Base: branch tích hợp người dùng chỉ định (hiện tại là `main-2`, nơi chứa bộ quy tắc agent). PR đích là `main`.
- Tạo worktree tạm (khi cần thêm):
  ```bash
  ROOT=/Users/admin/orca/workspaces/woocommerce
  git worktree add $ROOT/wt-<role>-<slug> -b agent/<role>/<slug> main-2
  cd $ROOT/wt-<role>-<slug> && cp -c -R $ROOT/vendor vendor && composer dump-autoload -q && cp $ROOT/.env .env
  ```
- **Không symlink `vendor/`.** Autoload của Composer giải symlink, nên worktree sẽ chạy code `app/` của checkout gốc thay vì code của chính nó, khiến test sai. Phải dùng bản clone APFS (`cp -c`, gần như không tốn dung lượng) rồi chạy `composer dump-autoload`. Kiểm tra bằng: `php -r 'require "vendor/autoload.php"; echo (new ReflectionClass(App\Models\Orders::class))->getFileName();'`. Kết quả phải là đường dẫn của worktree hiện tại.
- **Không dùng `isolation: worktree` của Claude Code** cho repo này. Nó tạo worktree từ `main` (chưa có bộ quy tắc agent) và không có `vendor`. Subagent làm việc trong worktree cố định `wt-<role>` theo đường dẫn tuyệt đối.
- **Không** dùng `git stash` trần (stash dùng chung giữa các worktree). Muốn cất tạm thì dùng WIP commit.
- Agent không tự merge vào `main`; chỉ commit trên branch của mình. Merge hoặc PR do manager hoặc người dùng quyết định.
- Khi bàn giao, worktree phải sạch: đã commit hết hoặc đã ghi rõ phần chưa commit.

---

## 5. Vùng sở hữu file (tránh hai agent sửa cùng chỗ)

| Vai trò | Sở hữu |
|---|---|
| backend | `app/**` (trừ `app/View/Components`), `routes/**`, `database/migrations`, `database/seeders`, `config/**`, `lang/**` |
| frontend | `resources/views/**`, `resources/js`, `resources/css`, `app/View/Components/**`, `public/users`, `public/admin`, `tailwind.config.js`, `vite.config.js` |
| tester | `tests/**`, `database/factories/**`, `phpunit.xml`, `.env.testing` |
| devops | `docker/**`, `docker-compose.yml`, `.github/**`, `orca.yaml`, `.worktreeinclude`, `.env.example` |
| ba / architect / designer / manager | `docs/**`, `tasks/**`, `.kiro/specs/**`, tài liệu `*.md` ở root |

**File nóng: mỗi thời điểm chỉ một agent được sửa, manager chỉ định người sửa.**
`routes/*.php`, `composer.json` + `composer.lock`, `package.json` + `package-lock.json`, `bootstrap/app.php`, `app/Providers/*ServiceProvider.php`, migration mới (tránh trùng timestamp).

Cần sửa file ngoài vùng của mình:
1. Thay đổi ≤ ~10 dòng và là blocker trực tiếp → được sửa, nhưng phải ghi rõ trong bàn giao.
2. Lớn hơn → dừng phần đó, ghi vào "Cần từ vai trò khác" trong bàn giao để manager giao lại.

---

## 6. Làm việc song song linh hoạt

1. **Hợp đồng trước, code sau.** Với feature có cả BE và FE, backend công bố trước: route name, method, payload request/response, tên biến truyền sang view. Ghi trong mô tả task hoặc `docs/contracts/<slug>.md`. Frontend làm theo hợp đồng này, dùng dữ liệu giả trong lúc backend chưa xong.
2. **Tester bắt đầu từ tiêu chí nghiệm thu**, không chờ code xong. Viết test trước (được phép đỏ), backend làm cho test xanh.
3. **Thứ tự tích hợp:** migration → backend → frontend → test e2e. Branch phía sau rebase lên branch phía trước khi branch đó đã sẵn sàng.
4. **Đường găng:** manager xác định việc nào đang chặn việc khác, và ưu tiên agent cho việc đó.
5. **Agent rảnh tự nhận việc** có trạng thái `todo` không phụ thuộc gì, trong vùng sở hữu của mình. Ghi tên vào bảng task trước khi làm để không bị trùng.
6. **Không chờ đợi im lặng:** bị chặn quá một bước thì báo `blocked` kèm lý do, và chuyển sang việc độc lập khác.

### Bảng task (khi có từ 2 agent trở lên)

Manager giữ bảng trong mô tả task, issue, hoặc `docs/board.md` trên branch tích hợp:

```markdown
| ID | Việc | Vai trò | Branch | Phụ thuộc | Trạng thái |
|----|------|---------|--------|-----------|------------|
| T1 | Khóa dòng khi trừ tồn kho | backend | agent/backend/stock-lock | — | doing |
| T2 | Test oversell đồng thời | tester | agent/tester/stock-lock | — | doing |
| T3 | Hiển thị lỗi hết hàng ở checkout | frontend | agent/frontend/stock-msg | T1 (hợp đồng) | todo |
```

Trạng thái: `todo` → `doing` → `review` → `done`, hoặc `blocked`.

---

## 7. Đề xuất mở rộng phạm vi

Phát hiện vấn đề ngoài phạm vi được giao thì **không tự làm**. Ghi vào mục "Đề xuất ngoài phạm vi" của bàn giao, gồm mô tả, bằng chứng (file:dòng) và mức độ (P0–P2). Ngoại lệ: blocker nhỏ theo mục 5.1. Nếu phát hiện lỗ hổng bảo mật P0, báo ngay cho manager hoặc người dùng, không chờ đến lúc bàn giao.

---

## 8. Mẫu bàn giao

```markdown
## Bàn giao: <task-id> <tên ngắn>
- Vai trò: <role> · Branch: agent/<role>/<slug> · Commit: <sha>
- Kết quả: <làm được gì, 1–3 dòng>
- File đã sửa: <danh sách, đánh dấu file ngoài vùng sở hữu>
- Kiểm chứng: <lệnh đã chạy + kết quả thật, ví dụ `php artisan test --filter=X` → 5 pass>
- Chưa kiểm chứng / giả định: <...>
- Rủi ro: <...>
- Cần từ vai trò khác: <...>
- Đề xuất ngoài phạm vi: <...>
```

Không được ghi "đã test" nếu chưa chạy test. Nếu không chạy được, nói rõ lý do.

---

## 9. Review bàn giao

Người review (manager, lead tương ứng, hoặc security/tester) chấm từng tiêu chí theo thang 1–5:

| Tiêu chí | Câu hỏi |
|---|---|
| Đúng phạm vi | Có làm đúng việc được giao, không thừa, không thiếu? |
| Đúng chức năng | Đáp ứng tiêu chí nghiệm thu chưa? |
| Kiểm chứng | Có test hoặc bằng chứng chạy thật không? |
| Chất lượng | Theo quy ước repo, Pint sạch, không trùng lặp? |
| Rủi ro | Đã xử lý transaction, idempotency, quyền, rollback chưa? |

- **Đạt:** không có tiêu chí nào < 3, và "Kiểm chứng" ≥ 4.
- **Không đạt:** trả về kèm danh sách cần sửa cụ thể.
- **Tối đa 2 vòng.** Sau 2 vòng vẫn không đạt thì manager gộp việc lại cho một agent phụ trách: agent đó tự sửa, tự kiểm chứng, và báo trạng thái thực tế (kể cả khi chưa xong). "Gộp việc" là gộp trách nhiệm, **không phải** git merge.

---

## 10. Đề xuất skill còn thiếu

Khi thiếu một skill hoặc vai trò mà có nó sẽ giúp ích đáng kể:

```markdown
## Đề xuất skill: <tên>
- Vấn đề: <việc gì đang làm kém hoặc lặp lại>
- Phạm vi: <làm gì / không làm gì>
- Nơi cài: Claude Code → `.claude/agents/<tên>.md` + `.agent/agent/<tên>/SKILL.md`; runtime khác → `.agent/agent/<tên>/SKILL.md`
- Ước lượng lợi ích: <...>
```

Không tự cài khi người dùng chưa đồng ý.

---

## 11. Quy tắc chung cho mọi vai trò

- Đọc code thật trước khi kết luận; dẫn chứng bằng `file:dòng`.
- Phân biệt rõ: sự thật đã kiểm chứng, giả định, và câu hỏi còn mở.
- Không commit secret (`.env`, key, token). Không đưa dữ liệu người dùng ra dịch vụ ngoài.
- Cần phê duyệt trước khi: deploy, xóa dữ liệu, chạy migration trên DB không phải local, force push, merge vào `main`.
- Viết tài liệu và bàn giao bằng tiếng Việt; tên code, branch và commit message bằng tiếng Anh.
