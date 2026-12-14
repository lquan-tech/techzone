document.querySelectorAll('[data-auto-submit]').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
});
document.querySelector('[data-differences]')?.addEventListener('change', event => {
    document.querySelectorAll('tr[data-same]').forEach(row => row.hidden = event.target.checked);
});

const photos = [...document.querySelectorAll('[data-photo]')];
if (photos.length) {
    const main = document.querySelector('.gallery-main img');
    let current = 0;
    let start;
    function selectPhoto(index) {
        current = (index + photos.length) % photos.length;
        main.src = photos[current].querySelector('img').src;
        photos.forEach((btn, i) => btn.setAttribute('aria-pressed', String(current === i)));
        photos[current].scrollIntoView({block: 'nearest', inline: 'nearest'});
    }
    photos.forEach((btn, i) => btn.addEventListener('click', () => selectPhoto(i)));
    main.addEventListener('touchstart', e => start = e.touches[0], {passive: true});
    main.addEventListener('touchend', e => {
        if (!start || e.touches.length) return;
        const dx = start.clientX - e.changedTouches[0].clientX;
        const dy = start.clientY - e.changedTouches[0].clientY;
        if (Math.abs(dx) > Math.max(40, Math.abs(dy))) selectPhoto(current + Math.sign(dx));
        start = null;
    });
}

const checkout = document.querySelector('[data-checkout]');
if (checkout) {
    const apply = checkout.querySelector('[data-quote]');
    const status = checkout.querySelector('[data-quote-status]');
    const code = checkout.elements.coupon_code;
    const submit = checkout.querySelector('button:not([data-quote])[type="submit"]');
    const money = amount => new Intl.NumberFormat('vi-VN').format(amount) + '₫';
    const initial = +checkout.dataset.initialTotal;
    if (status.textContent.trim() && code.value.trim()) submit.disabled = true;
    const showQuote = (total, discount) => {
        checkout.querySelector('[data-total]').textContent = money(total);
        checkout.querySelector('[data-discount]').textContent = '-' + money(discount);
        checkout.elements.quoted_total.value = total;
    };
    code.addEventListener('input', () => {
        showQuote(initial, 0);
        status.textContent = code.value ? 'Áp dụng để tính lại tổng tiền.' : '';
        submit.disabled = !!code.value.trim();
    });
    checkout.addEventListener('submit', async event => {
        if (event.submitter !== apply) return;
        event.preventDefault();
        const payload = new FormData();
        payload.set('_token', checkout.elements._token.value);
        payload.set('coupon_code', code.value);
        apply.disabled = submit.disabled = code.readOnly = true;
        let accepted = false;
        status.textContent = 'Đang kiểm tra…';
        try {
            const response = await fetch(apply.formAction, {
                method: 'POST', headers: {'Accept': 'application/json'}, body: payload
            });
            const data = await response.json();
            if (!response.ok) {
                status.textContent = data.errors?.coupon_code?.[0] || 'Vui lòng tải lại trang.';
            } else if (data.fingerprint !== checkout.elements.fingerprint.value) {
                status.textContent = 'Giỏ hàng đã thay đổi. Vui lòng tải lại trang.';
            } else {
                showQuote(data.total, data.discount);
                accepted = true;
                status.textContent = code.value ? 'Đã áp dụng mã.' : 'Đã bỏ mã.';
            }
        } catch {
            status.textContent = 'Chưa kiểm tra được mã. Vui lòng thử lại.';
        } finally {
            apply.disabled = code.readOnly = false;
            submit.disabled = !!code.value.trim() && !accepted;
        }
    });
}

const payment = document.querySelector('[data-payment-watch]');
if (payment) {
    const until = Number(payment.dataset.until) * 1000;
    const started = Date.now();
    const check = async () => {
        if (until && Date.now() >= until) {
            payment.textContent = 'Đã đến hạn giữ hàng. Vui lòng không chuyển khoản và tải lại trang để kiểm tra.';
        }
        if (!document.hidden) {
            try {
                const result = await fetch(location.href, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
                if (result.status === 403) return;
                if (result.ok && !(await result.json()).can_pay) {
                    location.reload();
                    return;
                }
            } catch { /* The next check will retry after a temporary connection failure. */ }
        }
        if (Date.now() - started < 31 * 60000) setTimeout(check, 15000);
    };
    setTimeout(check, 15000);
}
