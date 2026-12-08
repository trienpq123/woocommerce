document.addEventListener('DOMContentLoaded', function () {
  // Pagination active state logic
  const paginationLinks = document.querySelectorAll('.pagination-link');
  paginationLinks.forEach(link => {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      paginationLinks.forEach(l => l.classList.remove('active', 'bg-red-500', 'text-white'));
      paginationLinks.forEach(l => l.classList.add('text-gray-700', 'border-gray-300', 'hover:bg-gray-100'));
      this.classList.add('active', 'bg-red-500', 'text-white');
      this.classList.remove('text-gray-700', 'border-gray-300', 'hover:bg-gray-100');
    });
  });

  const summarizeButton = document.getElementById('summarize-button');
  const articleFullContent = document.getElementById('article-full-content');
  const articleTitle = document.getElementById('article-title');
  const summaryModalOverlay = document.getElementById('summary-modal-overlay');
  const closeSummaryModalButton = document.getElementById('close-summary-modal');
  const summaryLoading = document.getElementById('summary-loading');
  const summaryText = document.getElementById('summary-text');

  summarizeButton.addEventListener('click', async function () {
    // Show modal and loading spinner
    summaryModalOverlay.classList.add('open');
    summaryLoading.classList.remove('hidden');
    summaryText.textContent = ''; // Clear previous summary

    const fullArticle = articleFullContent.innerText; // Get all text content from the article
    const title = articleTitle.innerText;

    const prompt = `Tóm tắt bài viết sau đây một cách ngắn gọn, súc tích và chỉ ra các ý chính. Hãy sử dụng ngôn ngữ tự nhiên, dễ hiểu và giữ nguyên các thuật ngữ chuyên ngành nếu cần. Bài viết có tiêu đề "${title}" và nội dung như sau:\n\n${fullArticle}`;

    try {
      let chatHistory = [];
      chatHistory.push({ role: "user", parts: [{ text: prompt }] });
      const payload = { contents: chatHistory };
      const apiKey = ""; // Leave as-is, Canvas will provide it
      const apiUrl = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=${apiKey}`;

      const response = await fetch(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });

      const result = await response.json();

      if (result.candidates && result.candidates.length > 0 &&
        result.candidates[0].content && result.candidates[0].content.parts &&
        result.candidates[0].content.parts.length > 0) {
        const text = result.candidates[0].content.parts[0].text;
        summaryText.textContent = text;
      } else {
        summaryText.textContent = "Không thể tạo tóm tắt. Vui lòng thử lại sau.";
        console.error("Gemini API response structure unexpected:", result);
      }
    } catch (error) {
      summaryText.textContent = "Đã xảy ra lỗi khi tạo tóm tắt. Vui lòng kiểm tra kết nối mạng và thử lại.";
      console.error("Error calling Gemini API:", error);
    } finally {
      summaryLoading.classList.add('hidden'); // Hide loading spinner
    }
  });

  // Close modal functionality
  closeSummaryModalButton.addEventListener('click', function () {
    summaryModalOverlay.classList.remove('open');
  });

  summaryModalOverlay.addEventListener('click', function (event) {
    if (event.target === summaryModalOverlay) {
      summaryModalOverlay.classList.remove('open');
    }
  });
});