{{-- Hỏi đáp trên trang sản phẩm (A4). Chỉ được include khi AI_ENABLED và AI_PRODUCT_QA bật. Mọi chữ hiển thị đi qua x-text (đã escape). --}}
<section x-data="aiProductQa('{{ route('ai.product.ask', $product->slug) }}')" x-cloak class="ai-qa surface-card" aria-label="Hỏi đáp về sản phẩm">
  <h2 class="ai-qa__title">Hỏi nhanh về sản phẩm này</h2>
  <p class="ai-qa__note">Trợ lý AI trả lời dựa trên thông số và đánh giá của sản phẩm này, có thể nhầm. Vui lòng đối chiếu với thông tin trên trang.</p>

  <div class="ai-qa__chips">
    <template x-for="s in suggestions" :key="s">
      <button type="button" class="ai-qa__chip" @click="draft = s; send()" :disabled="loading" x-text="s"></button>
    </template>
  </div>

  <form @submit.prevent="send()" class="ai-qa__form">
    <input type="text" x-model="draft" aria-label="Câu hỏi về sản phẩm" maxlength="1000" placeholder="Ví dụ: pin dùng được bao lâu?" :disabled="loading" autocomplete="off">
    <button type="submit" :disabled="loading || draft.trim().length < 2">Hỏi</button>
  </form>

  <div class="ai-qa__answer" role="status" aria-live="polite">
    <p x-show="loading">Đang trả lời…</p>
    <p x-show="!loading && answer" x-text="answer"></p>
  </div>
</section>

<style>
  [x-cloak]{display:none!important}
  .ai-qa{padding:16px 20px;margin-top:16px}
  .ai-qa__title{font-size:18px;font-weight:700;margin:0 0 4px}
  .ai-qa__note{margin:0 0 10px;font-size:12px;color:#6b7280;line-height:1.4}
  .ai-qa__chips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
  .ai-qa__chip{background:#fff;border:1px solid #fca5a5;color:#b91c1c;border-radius:999px;padding:5px 10px;font-size:13px;cursor:pointer}
  .ai-qa__chip:hover{background:#fef2f2}
  .ai-qa__form{display:flex;gap:6px}
  .ai-qa__form input{flex:1;border:1px solid #d1d5db;border-radius:8px;padding:8px 10px;font-size:14px}
  .ai-qa__form button{background:#dc2626;color:#fff;border:0;border-radius:8px;padding:8px 16px;cursor:pointer}
  .ai-qa__form button:disabled,.ai-qa__chip:disabled{opacity:.5;cursor:not-allowed}
  .ai-qa__answer p{margin:10px 0 0;padding:10px 12px;background:#f3f4f6;border-radius:10px;font-size:14px;line-height:1.5;white-space:pre-wrap;text-align:left}
</style>

<script>
  document.addEventListener('alpine:init', () => {
    Alpine.data('aiProductQa', (endpoint) => ({
      loading: false, draft: '', answer: '',
      suggestions: ['Pin dùng được bao lâu?', 'Máy có những phiên bản nào?', 'Khách đánh giá máy thế nào?'],
      async send() {
        const text = this.draft.trim();
        if (text.length < 2 || this.loading) return;
        this.loading = true; this.answer = '';
        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                       'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ message: text }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok) this.answer = data.text;
          else this.answer = (data.errors && data.errors.message && data.errors.message[0]) || data.message || 'Có lỗi xảy ra, bạn thử lại sau nhé.';
        } catch (e) {
          this.answer = 'Không kết nối được, bạn thử lại sau nhé.';
        } finally { this.loading = false; }
      },
    }));
  });
</script>
