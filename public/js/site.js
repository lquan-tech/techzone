document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('[data-menu-toggle]');
    const nav = document.querySelector('[data-mobile-nav]');

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            nav.classList.toggle('is-open');
        });
    }

    const filterToggle = document.querySelector('[data-filter-toggle]');
    const filterSidebar = document.querySelector('[data-filter-sidebar]');
    if (filterToggle && filterSidebar) {
        filterToggle.addEventListener('click', function () {
            const isOpen = filterSidebar.classList.toggle('is-open');
            filterToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    document.querySelectorAll('[data-user-menu-wrap]').forEach(function (wrap) {
        const btn = wrap.querySelector('[data-user-menu-btn]');
        if (!btn) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = wrap.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) {
                wrap.classList.remove('is-open');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.querySelectorAll('[data-qty]').forEach(function (group) {
        const input = group.querySelector('input');
        const minus = group.querySelector('[data-qty-minus]');
        const plus = group.querySelector('[data-qty-plus]');

        if (!input) return;

        const min = parseInt(input.getAttribute('min') || '1', 10);
        const max = parseInt(input.getAttribute('max') || '99', 10);

        if (minus) {
            minus.addEventListener('click', function () {
                input.value = Math.max(min, (parseInt(input.value, 10) || min) - 1);
            });
        }

        if (plus) {
            plus.addEventListener('click', function () {
                input.value = Math.min(max, (parseInt(input.value, 10) || min) + 1);
            });
        }
    });

    document.querySelectorAll('[data-star-picker]').forEach(function (pickerWrap) {
        const options = Array.from(pickerWrap.querySelectorAll('.star-option'));
        const caption = pickerWrap.querySelector('[data-star-caption]');

        if (options.length === 0) return;

        function getSelectedValue() {
            const checked = pickerWrap.querySelector('input[name="rating"]:checked');
            return checked ? parseInt(checked.value, 10) : 5;
        }

        function renderStars(activeVal, isHover) {
            let activeLabel = '';
            options.forEach(function (opt) {
                const val = parseInt(opt.getAttribute('data-star-value') || '0', 10);
                if (val === activeVal) {
                    activeLabel = opt.getAttribute('data-star-label') || '';
                }
                opt.classList.toggle('is-active', !isHover && val <= activeVal);
                opt.classList.toggle('is-hovered', isHover && val <= activeVal);
            });

            if (caption && activeVal > 0) {
                caption.textContent = activeVal + ' sao — ' + activeLabel;
            }
        }

        options.forEach(function (opt) {
            const val = parseInt(opt.getAttribute('data-star-value') || '5', 10);
            const input = opt.querySelector('input[name="rating"]');

            opt.addEventListener('mouseenter', function () {
                renderStars(val, true);
            });

            opt.addEventListener('click', function () {
                if (input) {
                    input.checked = true;
                }
                renderStars(val, false);
            });

            if (input) {
                input.addEventListener('change', function () {
                    renderStars(getSelectedValue(), false);
                });
            }
        });

        pickerWrap.addEventListener('mouseleave', function () {
            renderStars(getSelectedValue(), false);
        });
    });
});
/* ---------- AJAX: live search + add-to-cart ---------- */
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function debounce(fn, delay) {
        let timer;
        return function () {
            const args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(null, args); }, delay);
        };
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function setupSearch(input) {
        if (!input) return;
        const form = input.closest('.search-form');
        if (!form) return;

        let dropdown = form.querySelector('.search-suggestions');
        if (!dropdown) {
            dropdown = document.createElement('div');
            dropdown.className = 'search-suggestions';
            dropdown.hidden = true;
            form.appendChild(dropdown);
        }

        let controller = null;

        const run = debounce(function () {
            const term = input.value.trim();
            if (term.length < 2) {
                dropdown.hidden = true;
                dropdown.innerHTML = '';
                return;
            }
            if (controller) controller.abort();
            controller = new AbortController();

            fetch('/api/search/suggestions?q=' + encodeURIComponent(term), {
                headers: { 'Accept': 'application/json' },
                signal: controller.signal
            })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    const items = data.suggestions || [];
                    if (items.length === 0) {
                        dropdown.hidden = true;
                        dropdown.innerHTML = '';
                        return;
                    }
                    dropdown.innerHTML = items.map(function (item) {
                        const thumb = item.thumbnail
                            ? '<img src="' + escapeHtml(item.thumbnail) + '" alt="">'
                            : '';
                        return '<a class="search-suggestion" href="' + escapeHtml(item.url) + '">'
                            + thumb
                            + '<span class="search-suggestion-body">'
                            + '<strong>' + escapeHtml(item.name) + '</strong>'
                            + '<small>' + escapeHtml(item.price) + '</small>'
                            + '</span>'
                            + '</a>';
                    }).join('');
                    dropdown.hidden = false;
                })
                .catch(function () { /* ignore */ });
        }, 250);

        input.addEventListener('input', run);
        input.addEventListener('focus', function () {
            if (dropdown.innerHTML !== '') dropdown.hidden = false;
        });
        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) dropdown.hidden = true;
        });
        form.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') dropdown.hidden = true;
        });
    }

    setupSearch(document.getElementById('search_product'));
    setupSearch(document.getElementById('search_product_mobile'));

    let toastTimer;
    function showToast(message) {
        let toast = document.querySelector('.ajax-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'ajax-toast';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 2600);
    }

    function updateCartCount(count) {
        document.querySelectorAll('.header-cart strong').forEach(function (node) {
            node.textContent = count + ' sản phẩm';
        });
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form || !form.action) return;
        if (!/\/gio-hang\/them\//.test(form.action)) return;
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(form)
        })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (data) {
                if (data.cart_count !== undefined) updateCartCount(data.cart_count);
                showToast(data.message || 'Đã thêm vào giỏ hàng.');
                const qty = form.querySelector('input[name="quantity"]');
                if (qty) qty.value = '1';
            })
            .catch(function () {
                showToast('Không thêm được vào giỏ. Vui lòng thử lại.');
            })
            .finally(function () {
                if (button) button.disabled = false;
            });
    });
});
