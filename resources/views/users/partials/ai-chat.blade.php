{{-- Khung chat tư vấn (A1). Chỉ được include khi AI_ENABLED và AI_CHATBOT bật. Mọi chữ hiển thị đi qua x-text (đã escape). --}}
<div x-data="aiChat('{{ route('ai.chat') }}')" x-cloak class="ai-chat">
  <button type="button" class="ai-chat__fab" @click="open = !open" :aria-expanded="open" :aria-label="open ? 'Đóng trợ lý tư vấn' : 'Mở trợ lý tư vấn'">
    <span x-show="!open">Tư vấn AI</span><span x-show="open">Đóng</span>
  </button>

  <section x-show="open" class="ai-chat__panel" role="dialog" aria-label="Trợ lý tư vấn sản phẩm">
    <header class="ai-chat__head">Trợ lý tư vấn</header>
    <p class="ai-chat__note">Trợ lý AI có thể nhầm. Vui lòng kiểm tra lại giá và thông số ở trang sản phẩm.</p>

    <div class="ai-chat__log" x-ref="log" role="log" aria-live="polite">
      <template x-for="(m, i) in messages" :key="i">
        <div :class="m.role === 'user' ? 'ai-chat__msg ai-chat__msg--user' : 'ai-chat__msg'">
          <p x-text="m.text"></p>
          <template x-for="p in (m.products || [])" :key="p.id">
            <a class="ai-chat__card" :href="p.url">
              <img x-show="p.image" :src="p.image" alt="" width="48" height="48" loading="lazy">
              <span><strong x-text="p.title"></strong><br>
                <span x-text="money(p.price)"></span>
                <s x-show="p.original_price" x-text="money(p.original_price)"></s></span>
            </a>
          </template>
        </div>
      </template>
      <p x-show="loading" class="ai-chat__msg">Đang trả lời…</p>
      <div class="ai-chat__chips" x-show="messages.length === 1 && !loading">
        <template x-for="s in suggestions" :key="s">
          <button type="button" class="ai-chat__chip" @click="draft = s; send()" x-text="s"></button>
        </template>
      </div>
    </div>

    <form @submit.prevent="send()" class="ai-chat__form">
      <input type="text" x-model="draft" aria-label="Câu hỏi tư vấn" maxlength="1000" placeholder="Ví dụ: máy nào chụp đêm đẹp?" :disabled="loading" autocomplete="off">
      <button type="submit" :disabled="loading || draft.trim().length < 2">Gửi</button>
    </form>
  </section>
</div>

<style>
  [x-cloak]{display:none!important}
  .ai-chat{position:fixed;right:16px;bottom:16px;z-index:60;font-family:inherit}
  .ai-chat__fab{background:#dc2626;color:#fff;border:0;border-radius:999px;padding:12px 18px;font-weight:700;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.2)}
  .ai-chat__panel{position:absolute;right:0;bottom:56px;width:min(360px,calc(100vw - 32px));max-height:70vh;display:flex;flex-direction:column;background:#fff;border-radius:16px;box-shadow:0 12px 36px rgba(0,0,0,.25);overflow:hidden}
  .ai-chat__head{background:#dc2626;color:#fff;padding:12px 16px;font-weight:700}
  .ai-chat__note{margin:0;padding:6px 16px;font-size:12px;color:#6b7280;background:#f9fafb}
  .ai-chat__log{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px;min-height:160px}
  .ai-chat__msg{background:#f3f4f6;border-radius:12px;padding:8px 12px;font-size:14px;line-height:1.45;max-width:92%;white-space:pre-wrap;text-align:left}
  .ai-chat p{margin:0;padding:0;line-height:1.45;text-align:left} /* chống CSS chung của site làm giãn bong bóng */
  .ai-chat__note{line-height:1.4}
  .ai-chat__msg--user{background:#fee2e2;align-self:flex-end}
  .ai-chat__chips{display:flex;flex-wrap:wrap;gap:6px}
  .ai-chat__chip{background:#fff;border:1px solid #fca5a5;color:#b91c1c;border-radius:999px;padding:5px 10px;font-size:13px;cursor:pointer}
  .ai-chat__chip:hover{background:#fef2f2}
  .ai-chat__card{display:flex;gap:8px;align-items:center;margin-top:8px;padding:6px;background:#fff;border-radius:8px;text-decoration:none;color:inherit;border:1px solid #e5e7eb;font-size:13px}
  .ai-chat__card img{object-fit:cover;border-radius:6px}
  .ai-chat__form{display:flex;gap:6px;padding:10px;border-top:1px solid #e5e7eb}
  .ai-chat__form input{flex:1;border:1px solid #d1d5db;border-radius:8px;padding:8px 10px;font-size:14px}
  .ai-chat__form button{background:#dc2626;color:#fff;border:0;border-radius:8px;padding:8px 14px;cursor:pointer}
  .ai-chat__form button:disabled{opacity:.5;cursor:not-allowed}
</style>

<script>
  document.addEventListener('alpine:init', () => {
    Alpine.data('aiChat', (endpoint) => ({
      open: false, loading: false, draft: '',
      suggestions: ['Máy chụp đêm đẹp', 'Điện thoại pin trâu', 'Điện thoại chơi game'],
      messages: [{ role: 'bot', text: 'Xin chào! Bạn đang tìm điện thoại như thế nào? Mình sẽ gợi ý sản phẩm phù hợp.' }],
      money(v) { return new Intl.NumberFormat('vi-VN').format(v) + 'đ'; },
      async send() {
        const text = this.draft.trim();
        if (text.length < 2 || this.loading) return;
        this.messages.push({ role: 'user', text });
        this.draft = ''; this.loading = true; this.scroll();
        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                       'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ message: text }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok) this.messages.push({ role: 'bot', text: data.text, products: data.products });
          else if (res.status === 429) this.messages.push({ role: 'bot', text: data.message || 'Bạn hỏi hơi nhanh, vui lòng thử lại sau ít phút.' });
          else this.messages.push({ role: 'bot', text: (data.errors && data.errors.message && data.errors.message[0]) || data.message || 'Có lỗi xảy ra, bạn thử lại sau nhé.' });
        } catch (e) {
          this.messages.push({ role: 'bot', text: 'Không kết nối được, bạn thử lại sau nhé.' });
        } finally { this.loading = false; this.scroll(); }
      },
      scroll() { this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; }); },
    }));
  });
</script>
