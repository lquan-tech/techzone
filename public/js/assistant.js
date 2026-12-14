(function () {
    const root = document.querySelector('[data-assistant]');
    if (!root) return;

    const toggle = root.querySelector('[data-assistant-toggle]');
    const panel = root.querySelector('[data-assistant-panel]');
    const close = root.querySelector('[data-assistant-close]');
    const messages = root.querySelector('[data-assistant-messages]');
    const form = root.querySelector('[data-assistant-form]');
    const input = form ? form.querySelector('input') : null;
    const chips = root.querySelector('[data-assistant-chips]');
    const csrf = document.querySelector('meta[name="csrf-token"]');

    let history = [];
    let sending = false;
    let advisorProducts;

    function scrollToBottom() {
        if (messages) messages.scrollTop = messages.scrollHeight;
    }

    function addMessage(text, role) {
        const bubble = document.createElement('div');
        bubble.className = 'assistant-msg ' + (role === 'user' ? 'assistant-msg-user' : 'assistant-msg-bot');
        bubble.textContent = text;
        messages.appendChild(bubble);
        scrollToBottom();
        return bubble;
    }

    function addProducts(products) {
        if (!Array.isArray(products) || products.length === 0) return;

        const wrap = document.createElement('div');
        wrap.className = 'assistant-products';

        products.forEach(function (product) {
            const link = document.createElement('a');
            link.className = 'assistant-product';
            link.href = product.url;

            if (product.thumbnail) {
                const img = document.createElement('img');
                img.src = product.thumbnail;
                img.alt = '';
                img.loading = 'lazy';
                link.appendChild(img);
            }

            const body = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = product.name;
            const price = document.createElement('span');
            price.textContent = product.price;
            body.appendChild(name);
            body.appendChild(price);
            link.appendChild(body);

            wrap.appendChild(link);
        });

        messages.appendChild(wrap);
        scrollToBottom();
    }

    function setSending(value) {
        sending = value;
        if (input) input.disabled = value;
        const button = form ? form.querySelector('button') : null;
        if (button) button.disabled = value;
    }

    async function send(text, products) {
        const message = String(text || '').trim();
        if (!message || sending) return;

        addMessage(message, 'user');
        if (input) input.value = '';
        setSending(true);

        const typing = addMessage('Đang tư vấn…', 'bot');
        typing.classList.add('assistant-msg-typing');

        try {
            const response = await fetch('/api/assistant/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf ? csrf.content : ''
                },
                body: JSON.stringify({
                    message: message,
                    products,
                    history: history.slice(-6).map(({role, content}) => ({
                        role, content: Array.from(content).slice(0, 600).join('')
                    }))
                })
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);

            const data = await response.json();
            typing.remove();

            const reply = data.reply || 'Xin lỗi, mình chưa có câu trả lời phù hợp.';
            addMessage(reply, 'bot');
            addProducts(data.products);

            history.push({ role: 'user', content: message });
            history.push({ role: 'assistant', content: reply });
            history = history.slice(-8);
        } catch (error) {
            typing.remove();
            addMessage('Xin lỗi, trợ lý đang bận. Bạn thử lại sau ít phút nhé.', 'bot');
        } finally {
            setSending(false);
            if (input) input.focus();
        }
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            const isOpen = !panel.hidden;
            panel.hidden = isOpen;
            toggle.classList.toggle('is-open', !isOpen);

            if (!isOpen) {
                if (input) input.focus();
                scrollToBottom();
            }
        });
    }

    if (close) {
        close.addEventListener('click', function () {
            panel.hidden = true;
            toggle.classList.remove('is-open');
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            send(input ? input.value : '', advisorProducts);
        });
    }

    if (chips) {
        chips.addEventListener('click', function (event) {
            const button = event.target.closest('[data-suggestion]');
            if (!button) return;
            advisorProducts = undefined;
            send(button.getAttribute('data-suggestion'));
        });
    }

    document.querySelectorAll('[data-ask-advisor]').forEach(button => {
        button.addEventListener('click', () => {
            panel.hidden = false;
            toggle.classList.add('is-open');
            advisorProducts = button.dataset.advisorProducts?.split(',');
            send(button.dataset.askAdvisor, advisorProducts);
        });
    });

    if (new URLSearchParams(window.location.search).get('assistant') === 'open') {
        panel.hidden = false;
        toggle.classList.add('is-open');
        scrollToBottom();
    }
})();
