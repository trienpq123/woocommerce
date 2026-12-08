@AGENT.MD

## Claude Code

- Session chính đóng vai **manager**: phân loại task theo `.agent/agent/README.md` mục 3, rồi giao việc cho subagent trong `.claude/agents/`.
- `backend`, `frontend`, `tester`, `devops` làm việc trong worktree cố định `/Users/admin/orca/workspaces/woocommerce/wt-<role>`. Có thể gọi song song khi vùng sở hữu không chồng nhau. Hai task cùng vai trò chạy song song thì tạo worktree tạm theo `.agent/agent/README.md` mục 4.
- **Không** truyền `isolation: "worktree"`: nó tạo worktree từ `main` (thiếu quy tắc agent) và không có `vendor` riêng.
- `ba`, `architect`, `designer`, `security` mặc định chỉ đọc và phân tích, chạy trên checkout hiện tại.
- Khi giao việc, prompt phải nêu: kết quả cần đạt, phạm vi file, tiêu chí nghiệm thu, phụ thuộc và hợp đồng (nếu có), cùng phần ngoài phạm vi.
- Tiết kiệm hạn mức: tuân theo mục "Tiết kiệm tài nguyên" trong `.agent/agent/README.md` mục 4 (tự làm việc nhỏ, tối đa 2 agent song song, không resume agent ngữ cảnh lớn).
