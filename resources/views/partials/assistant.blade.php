<div class="assistant" data-assistant>
    <button type="button" class="assistant-toggle" data-assistant-toggle aria-label="Mở trợ lý tư vấn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M21 12a8 8 0 0 1-8 8H7l-4 3v-6.5A8 8 0 0 1 3 12a8 8 0 0 1 8-8h2a8 8 0 0 1 8 8z"/>
            <path d="M8 11h.01M12 11h.01M16 11h.01"/>
        </svg>
    </button>

    <section class="assistant-panel" data-assistant-panel hidden>
        <header class="assistant-head">
            <div>
                <strong>Trợ lý TECH<span>ZONE</span></strong>
                <span>Tư vấn theo nhu cầu &amp; ngân sách</span>
            </div>
            <button type="button" class="assistant-close" data-assistant-close aria-label="Đóng">×</button>
        </header>

        <div class="assistant-messages" data-assistant-messages>
            <div class="assistant-msg assistant-msg-bot">
                Xin chào 👋 Mình có thể giúp bạn chọn laptop, MacBook, điện thoại theo nhu cầu và ngân sách.
            </div>
        </div>

        <div class="assistant-chips" data-assistant-chips>
            <button type="button" data-suggestion="Laptop gaming dưới 25 triệu">Gaming dưới 25 triệu</button>
            <button type="button" data-suggestion="Laptop văn phòng cho sinh viên">Laptop sinh viên</button>
            <button type="button" data-suggestion="MacBook Air giá bao nhiêu?">MacBook Air</button>
        </div>

        <form class="assistant-form" data-assistant-form>
            <input type="text" maxlength="500" placeholder="Hỏi về sản phẩm, ngân sách..." autocomplete="off" aria-label="Câu hỏi">
            <button type="submit" aria-label="Gửi">Gửi</button>
        </form>
    </section>
</div>
