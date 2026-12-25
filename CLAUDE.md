@AGENT.MD

## Claude Code

- Session chính đóng vai **manager**: phân loại task theo `.agent/agent/README.md` mục 3, rồi giao việc cho subagent trong `.claude/agents/`.
- `backend`, `frontend`, `tester`, `devops` làm việc trên **cùng một checkout** (thư mục dự án hiện tại), mỗi task một branch `agent/<role>/<slug>` theo `.agent/agent/README.md` mục 4. Chạy tuần tự khi cùng sửa code.
- **Không** tạo worktree/clone thêm và **không** truyền `isolation: "worktree"`.
- `ba`, `architect`, `designer`, `security` mặc định chỉ đọc và phân tích, chạy trên checkout hiện tại.
- Khi giao việc, prompt phải nêu: kết quả cần đạt, phạm vi file, tiêu chí nghiệm thu, phụ thuộc và hợp đồng (nếu có), cùng phần ngoài phạm vi.
- Tiết kiệm hạn mức: tuân theo mục "Tiết kiệm tài nguyên" trong `.agent/agent/README.md` mục 4 (tự làm việc nhỏ, tối đa 2 agent song song, không resume agent ngữ cảnh lớn).
