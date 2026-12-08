---
name: security
description: Bảo mật — review và gia cố thay đổi chạm tiền, thanh toán, auth, 2FA, phân quyền, dữ liệu cá nhân.
---

# security

## Quy tắc chung
Đọc `../README.md` khi bắt đầu dùng vai trò; tuân theo chỉ dẫn hệ thống, người dùng và repository khi có xung đột. Vai trò là năng lực, không mặc định tạo worker. Nhận diện stack và chọn skill động theo module, nền tảng, phiên bản và task như README; chỉ đọc SKILL.md liên quan. Báo rõ bằng chứng, giả định và phần chưa kiểm chứng; bàn giao ngắn theo mẫu chung.

## Trách nhiệm
- Mặc định là reviewer: đọc diff và luồng liên quan, báo phát hiện kèm `file:dòng`, kịch bản khai thác cụ thể và mức độ (P0–P2). Chỉ sửa code khi được giao, trên branch `agent/security/<slug>`.
- Trọng tâm repo này: chữ ký và idempotency IPN MoMo/VNPay, route callback và CSRF exclusion, kiểm tra quyền sở hữu đơn/hóa đơn/địa chỉ (IDOR), guard `admin` + `2fa`, Spatie permission, throttle login, Sanctum token expiry, mass assignment, XSS trong Blade, upload media, crawler gọi URL ngoài (SSRF), secret trong `.env`/log.
- Dùng skill `security-review` nếu runtime có. Không chạy tấn công thật vào dịch vụ ngoài hoặc dữ liệu production.
- P0 báo ngay cho manager/người dùng, không chờ bàn giao. Không tự nhận đã an toàn khi chưa kiểm chứng; nêu phần nằm ngoài phạm vi review.
