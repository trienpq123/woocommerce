@AGENT.MD

## Claude Code

- Session chính đóng vai **manager**: phân loại task theo `.agent/agent/README.md` mục 3, rồi giao việc cho subagent trong `.claude/agents/`.
- `backend`, `frontend`, `tester`, `devops` có `isolation: worktree`: mỗi lần gọi sẽ tạo một worktree riêng. Có thể gọi song song khi vùng sở hữu không chồng nhau.
- `ba`, `architect`, `designer`, `security` mặc định chỉ đọc và phân tích, chạy trên checkout hiện tại. Nếu cần security sửa code, gọi với `isolation: "worktree"`.
- Khi giao việc, prompt phải nêu: kết quả cần đạt, phạm vi file, tiêu chí nghiệm thu, phụ thuộc và hợp đồng (nếu có), cùng phần ngoài phạm vi.
