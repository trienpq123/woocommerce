# AGENT.MD: Quy tắc cho AI agent trong repo này

Áp dụng cho mọi agent (Claude Code, Codex, Kiro, Orca...). Đọc file này trước, sau đó đọc [`.agent/agent/README.md`](.agent/agent/README.md) và SKILL.md của vai trò mình.

## Bối cảnh nhanh
- Laravel 11 / PHP 8.2. Middleware và alias đăng ký trong `bootstrap/app.php` (không có `app/Http/Kernel.php`).
- Storefront: `app/Http/Controllers/Users`, `resources/views/users`. Admin: `app/Http/Controllers/Admin`, `resources/views/admin` (guard `admin` + `2fa`).
- Luồng: Controller → FormRequest → Service → Repository/Eloquent. Trạng thái dùng `app/Enums`.
- Tổng quan đầy đủ: [README.md](README.md). Danh sách nợ kỹ thuật hiện tại: mục "Trạng thái hiện tại" trong README.

## Lệnh
```bash
php artisan test [--filter=X]     # test (SQLite in-memory)
vendor/bin/pint --test <files>    # kiểm tra code style
php artisan route:list            # kiểm tra route sau khi sửa routes/
npm run build                     # kiểm tra asset frontend
```

## Bắt buộc
1. **Một checkout duy nhất, một task một branch** `agent/<role>/<slug>`. Chỉ sửa file trong vùng sở hữu (README agent, mục 5). File nóng (`routes/*`, `composer.*`, `package*.json`, `bootstrap/app.php`, ServiceProvider) chỉ sửa khi được manager giao.
2. Tiền, tồn kho, coupon, thanh toán: phải có transaction, khóa dòng khi cần, idempotent với IPN, và có test.
3. Không commit `.env` hay secret. Không dùng `git stash` trần. Không force push, không merge vào `main` nếu chưa được duyệt.
4. Báo cáo trung thực: chỉ ghi "đã test" khi đã chạy thật; nêu rõ giả định và phần chưa kiểm chứng.
5. Bàn giao theo mẫu (README agent, mục 8). Việc ngoài phạm vi thì ghi vào "Đề xuất ngoài phạm vi", không tự làm.
6. Tài liệu và bàn giao viết bằng tiếng Việt; code, branch và commit message viết bằng tiếng Anh.

## Vai trò
`manager` · `ba` · `architect` · `designer` · `backend` · `frontend` · `tester` · `security` · `devops`

Chi tiết từng vai trò nằm ở `.agent/agent/<role>/SKILL.md`. Với Claude Code, các vai trò này có sẵn dưới dạng subagent trong `.claude/agents/`.
