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

        if (minus) {
            minus.addEventListener('click', function () {
                input.value = Math.max(min, (parseInt(input.value, 10) || min) - 1);
            });
        }

        if (plus) {
            plus.addEventListener('click', function () {
                input.value = Math.min(Number(input.max || 999), (parseInt(input.value, 10) || min) + 1);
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
                    if (term !== input.value.trim() || document.activeElement !== input) return;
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

        input.addEventListener('input', () => {
            controller?.abort();
            dropdown.hidden = true;
            dropdown.replaceChildren();
            run();
        });
        input.addEventListener('focus', function () {
            if (dropdown.innerHTML !== '') dropdown.hidden = false;
        });
        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) dropdown.hidden = true;
        });
        form.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                input.focus();
                dropdown.hidden = true;
            }
            if (!dropdown.hidden && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
                event.preventDefault();
                const links = [input, ...dropdown.querySelectorAll('a')];
                const step = event.key === 'ArrowDown' ? 1 : -1;
                links[(links.indexOf(document.activeElement) + step + links.length) % links.length].focus();
            }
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
            toast.setAttribute('role', 'status');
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
        document.querySelectorAll('.cart-badge').forEach(function (node) {
            node.textContent = count;
        });
    }

    function initCartSwipe() {
        const cartItems = document.querySelectorAll('[data-cart-item]');
        if (!cartItems.length) return;

        let activeOpenItem = null;

        cartItems.forEach(function (item) {
            const row = item.querySelector('[data-swipe-content]');
            const swipeForm = item.querySelector('.cart-swipe-form');
            if (!row || !swipeForm) return;

            let startX = 0;
            let startY = 0;
            let currentX = 0;
            let currentY = 0;
            let isTouching = false;
            let isHorizontalSwipe = false;
            let initialOffset = 0;
            const REVEAL_WIDTH = 84;

            function getTranslateX() {
                const transform = row.style.transform;
                if (!transform || transform === 'none') return 0;
                const match = transform.match(/translateX\((-?\d+(?:\.\d+)?)px\)/);
                return match ? parseFloat(match[1]) : 0;
            }

            function setTranslateX(x, animated) {
                if (animated) {
                    row.style.transition = 'transform 0.28s cubic-bezier(0.16, 1, 0.3, 1)';
                } else {
                    row.style.transition = 'none';
                }
                row.style.transform = 'translateX(' + x + 'px)';
            }

            function closeItem(el) {
                if (!el) return;
                const content = el.querySelector('[data-swipe-content]');
                if (content) {
                    content.style.transition = 'transform 0.28s cubic-bezier(0.16, 1, 0.3, 1)';
                    content.style.transform = 'translateX(0px)';
                }
                const action = el.querySelector('[data-swipe-action]');
                if (action) action.classList.remove('ready-to-delete');
                el.classList.remove('is-swiping', 'is-open');
                if (activeOpenItem === el) activeOpenItem = null;
            }

            function triggerDelete() {
                setTranslateX(-item.offsetWidth, true);
                item.classList.add('is-deleting');
                setTimeout(function () {
                    swipeForm.submit();
                }, 280);
            }

            row.addEventListener('touchstart', function (e) {
                if (activeOpenItem && activeOpenItem !== item) {
                    closeItem(activeOpenItem);
                }

                const touch = e.touches[0];
                startX = touch.clientX;
                startY = touch.clientY;
                currentX = startX;
                currentY = startY;
                isTouching = true;
                isHorizontalSwipe = false;
                initialOffset = (activeOpenItem === item) ? -REVEAL_WIDTH : 0;
            }, { passive: true });

            row.addEventListener('touchmove', function (e) {
                if (!isTouching) return;
                const touch = e.touches[0];
                currentX = touch.clientX;
                currentY = touch.clientY;

                const deltaX = currentX - startX;
                const deltaY = currentY - startY;

                if (!isHorizontalSwipe) {
                    if (Math.abs(deltaX) > 8 && Math.abs(deltaX) > Math.abs(deltaY)) {
                        isHorizontalSwipe = true;
                        item.classList.add('is-swiping');
                    } else if (Math.abs(deltaY) > 8) {
                        isTouching = false;
                        return;
                    }
                }

                if (isHorizontalSwipe) {
                    if (e.cancelable) e.preventDefault();

                    let newOffset = initialOffset + deltaX;
                    if (newOffset > 10) newOffset = 10 * Math.log10(1 + newOffset / 10);
                    setTranslateX(newOffset, false);

                    const swipeAction = item.querySelector('[data-swipe-action]');
                    const fullDeleteThreshold = item.offsetWidth * 0.45;
                    if (swipeAction) {
                        if (newOffset < -fullDeleteThreshold) {
                            swipeAction.classList.add('ready-to-delete');
                        } else {
                            swipeAction.classList.remove('ready-to-delete');
                        }
                    }
                }
            }, { passive: false });

            row.addEventListener('touchend', function () {
                if (!isTouching || !isHorizontalSwipe) {
                    isTouching = false;
                    return;
                }
                isTouching = false;
                item.classList.remove('is-swiping');
                const currentOffset = getTranslateX();
                const fullDeleteThreshold = item.offsetWidth * 0.45;

                if (currentOffset < -fullDeleteThreshold) {
                    triggerDelete();
                } else if (currentOffset < -35) {
                    setTranslateX(-REVEAL_WIDTH, true);
                    item.classList.add('is-open');
                    activeOpenItem = item;
                } else {
                    setTranslateX(0, true);
                    item.classList.remove('is-open');
                    if (activeOpenItem === item) activeOpenItem = null;
                }
            });

            row.addEventListener('click', function (e) {
                if (activeOpenItem === item) {
                    if (!e.target.closest('button') && !e.target.closest('input')) {
                        e.preventDefault();
                        closeItem(item);
                    }
                }
            });

            let isMouseDown = false;
            row.addEventListener('mousedown', function (e) {
                if (e.target.closest('button') || e.target.closest('input') || e.target.closest('a')) return;
                if (activeOpenItem && activeOpenItem !== item) {
                    closeItem(activeOpenItem);
                }
                isMouseDown = true;
                startX = e.clientX;
                currentX = startX;
                initialOffset = (activeOpenItem === item) ? -REVEAL_WIDTH : 0;
                isHorizontalSwipe = false;
            });

            window.addEventListener('mousemove', function (e) {
                if (!isMouseDown) return;
                currentX = e.clientX;
                const deltaX = currentX - startX;
                if (Math.abs(deltaX) > 5) {
                    isHorizontalSwipe = true;
                    item.classList.add('is-swiping');
                }
                if (isHorizontalSwipe) {
                    let newOffset = initialOffset + deltaX;
                    if (newOffset > 10) newOffset = 10;
                    setTranslateX(newOffset, false);
                    const swipeAction = item.querySelector('[data-swipe-action]');
                    const fullDeleteThreshold = item.offsetWidth * 0.45;
                    if (swipeAction) {
                        if (newOffset < -fullDeleteThreshold) {
                            swipeAction.classList.add('ready-to-delete');
                        } else {
                            swipeAction.classList.remove('ready-to-delete');
                        }
                    }
                }
            });

            window.addEventListener('mouseup', function () {
                if (!isMouseDown) return;
                isMouseDown = false;
                if (!isHorizontalSwipe) return;
                item.classList.remove('is-swiping');
                const currentOffset = getTranslateX();
                const fullDeleteThreshold = item.offsetWidth * 0.45;

                if (currentOffset < -fullDeleteThreshold) {
                    triggerDelete();
                } else if (currentOffset < -35) {
                    setTranslateX(-REVEAL_WIDTH, true);
                    item.classList.add('is-open');
                    activeOpenItem = item;
                } else {
                    setTranslateX(0, true);
                    item.classList.remove('is-open');
                    if (activeOpenItem === item) activeOpenItem = null;
                }
            });
        });
    }

    initCartSwipe();

    function initConfigurationFilter() {
        const filterWrap = document.querySelector('[data-config-filter]');
        if (!filterWrap) return;

        const form = document.getElementById('cfgFilterNativeForm');
        if (!form) return;

        // 0. Toggle entire configuration filter (collapse / expand)
        const mainToggle = filterWrap.querySelector('[data-cfg-main-toggle]');
        const toggleBtnText = filterWrap.querySelector('.cfg-toggle-collapse-text');
        const toggleBtn = filterWrap.querySelector('.cfg-toggle-collapse-btn');

        function updateMainCollapseState(isCollapsed) {
            filterWrap.classList.toggle('is-collapsed', isCollapsed);
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            }
            if (toggleBtnText) {
                toggleBtnText.textContent = isCollapsed ? 'Mở rộng' : 'Thu gọn';
            }
            try {
                sessionStorage.setItem('cfg_filter_collapsed', isCollapsed ? '1' : '0');
            } catch (e) {}
        }

        if (mainToggle) {
            mainToggle.addEventListener('click', function (e) {
                if (e.target.closest('a')) return;
                const willCollapse = !filterWrap.classList.contains('is-collapsed');
                updateMainCollapseState(willCollapse);
            });

            let collapsed = matchMedia('(max-width: 768px)').matches;
            try { collapsed ||= sessionStorage.getItem('cfg_filter_collapsed') === '1'; } catch (e) {}
            updateMainCollapseState(collapsed);
        }

        // 1. Toggle collapse groups
        filterWrap.querySelectorAll('.cfg-group-header').forEach(function (header) {
            header.addEventListener('click', function () {
                const card = header.closest('.cfg-group-card');
                if (card) {
                    const collapsed = card.classList.toggle('is-collapsed');
                    header.setAttribute('aria-expanded', String(!collapsed));
                }
            });
        });

        // 2. Click Pill Buttons
        filterWrap.querySelectorAll('button.cfg-pill-btn[data-filter-key]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                if (!form.reportValidity()) return;
                const key = btn.getAttribute('data-filter-key');
                const val = btn.getAttribute('data-filter-value');
                const isSelected = btn.classList.contains('is-selected');

                if (isSelected) {
                    const existingInput = form.querySelector('input[name="' + key + '[]"][value="' + val + '"]');
                    if (existingInput) {
                        existingInput.remove();
                    }
                } else {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key + '[]';
                    input.value = val;
                    input.setAttribute('data-filter-field', key);
                    form.appendChild(input);
                }

                form.submit();
            });
        });

        // 3. Double Price Range Slider
        const sliderZone = filterWrap.querySelector('[data-price-slider]');
        if (sliderZone) {
            const rangeMin = sliderZone.querySelector('[data-range-min]');
            const rangeMax = sliderZone.querySelector('[data-range-max]');
            const displayMin = sliderZone.querySelector('[data-price-min-display]');
            const displayMax = sliderZone.querySelector('[data-price-max-display]');
            const highlight = sliderZone.querySelector('[data-slider-highlight]');
            const hiddenMin = document.getElementById('cfgHiddenPriceMin');
            const hiddenMax = document.getElementById('cfgHiddenPriceMax');
            const step = Number(rangeMax.step);
            const format = new Intl.NumberFormat('vi-VN');

            // Preserve exact typed prices; the thumbs only represent half-million increments.
            function updateSliderUI() {
                const low = Number(hiddenMin.value);
                const high = Number(hiddenMax.value);
                const end = Math.max(+rangeMax.max, (Math.ceil(Math.max(low, high) / step) + 1) * step);
                rangeMin.max = rangeMax.max = end;
                rangeMin.value = low;
                rangeMax.value = high || end;
                if (document.activeElement !== displayMin) displayMin.value = format.format(low);
                if (document.activeElement !== displayMax) displayMax.value = high ? format.format(high) : '';
                displayMax.setCustomValidity(high && high < low ? 'Giá tối đa phải bằng hoặc lớn hơn giá tối thiểu.' : '');
                rangeMin.setAttribute('aria-valuetext', format.format(low) + '₫');
                rangeMax.setAttribute('aria-valuetext', high ? format.format(high) + '₫' : 'Không giới hạn');
                highlight.style.left = low / end * 100 + '%';
                highlight.style.right = high ? 100 - high / end * 100 + '%' : '0%';
            }

            for (const [display, hidden] of [[displayMin, hiddenMin], [displayMax, hiddenMax]]) {
                display.addEventListener('focus', () => display.select());
                display.addEventListener('input', () => {
                    display.value = display.value.replace(/\D/g, '').slice(0, 10);
                    hidden.value = +display.value || '';
                    updateSliderUI();
                });
                display.addEventListener('blur', updateSliderUI);
            }
            rangeMin.addEventListener('input', () => {
                hiddenMin.value = Math.min(+rangeMin.value, +hiddenMax.value || +rangeMin.max - step, 9999999999) || '';
                updateSliderUI();
            });
            rangeMax.addEventListener('input', () => {
                hiddenMax.value = rangeMax.value === rangeMax.max ? '' : Math.min(9999999999, Math.max(+rangeMax.value, +hiddenMin.value, step));
                updateSliderUI();
            });
            updateSliderUI();
        }
    }

    initConfigurationFilter();

    // Product Variant Selector (Storage Options)
    function initProductVariants() {
        const container = document.querySelector('[data-product-variants]');
        if (!container) return;

        const buttons = container.querySelectorAll('[data-variant-btn]');
        const storageText = container.querySelector('[data-selected-storage-text]');
        const variantInput = document.querySelector('[data-variant-input]');
        const finalPriceEl = document.querySelector('[data-final-price-text]');
        const originalPriceEl = document.querySelector('[data-original-price-text]');
        const discountBadgeEl = document.querySelector('[data-discount-badge]');
        const stockEl = document.querySelector('[data-stock-text]');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                buttons.forEach(function (b) {
                    b.classList.remove('is-active');
                    b.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('is-active');
                btn.setAttribute('aria-pressed', 'true');

                const storage = btn.getAttribute('data-storage') || '';
                const finalFormatted = btn.getAttribute('data-formatted-final') || '';
                const origFormatted = btn.getAttribute('data-formatted-original') || '';
                const discount = parseInt(btn.getAttribute('data-discount') || '0', 10);
                const stock = parseInt(btn.getAttribute('data-stock') || '0', 10);

                if (storageText) storageText.textContent = storage;
                if (variantInput) variantInput.value = storage;
                const comparison = document.querySelector('[data-compare-variant]');
                if (comparison) comparison.value = storage;
                if (finalPriceEl) finalPriceEl.textContent = finalFormatted;

                if (originalPriceEl) {
                    if (discount > 0) {
                        originalPriceEl.textContent = origFormatted;
                        originalPriceEl.style.display = '';
                    } else {
                        originalPriceEl.style.display = 'none';
                    }
                }

                if (discountBadgeEl) {
                    if (discount > 0) {
                        discountBadgeEl.textContent = '-' + discount + '%';
                        discountBadgeEl.style.display = '';
                    } else {
                        discountBadgeEl.style.display = 'none';
                    }
                }

                if (stockEl) {
                    stockEl.textContent = stock > 0 ? ('Còn ' + stock + ' sản phẩm') : 'Tạm hết hàng';
                    stockEl.className = stock > 0 ? 'in' : 'out';
                }
                const buy = document.getElementById('product-buy');
                buy.querySelector('[data-sticky-variant]').textContent = storage;
                buy.querySelector('[data-sticky-price]').textContent = finalFormatted;
                const quantity = buy.elements.quantity;
                quantity.max = Math.min(999, stock);
                quantity.value = Math.max(1, Math.min(+quantity.max, +quantity.value || 1));
                buy.querySelectorAll('button[type="submit"]').forEach(b => b.disabled = !stock);
                const url = new URL(location.href);
                url.searchParams.set('variant', storage);
                history.replaceState(null, '', url);

                // Update specs table row for storage
                const specsRows = document.querySelectorAll('.specs-table tr');
                specsRows.forEach(function (row) {
                    const th = row.querySelector('th');
                    if (th?.textContent.trim() === 'Bộ nhớ') {
                        const td = row.querySelector('td');
                        if (td) td.textContent = storage;
                    }
                });
            });
        });
    }

    initProductVariants();

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form || !form.action) return;
        if (!/\/gio-hang\/them\//.test(form.action)) return;
        if (event.submitter?.name === 'buy_now') return;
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
            .then(async function (response) {
                const data = await response.json();
                if (!response.ok) {
                    showToast(data.errors?.cart?.[0] || data.message || 'Vui lòng kiểm tra giỏ hàng.');
                    return null;
                }
                return data;
            })
            .then(function (data) {
                if (!data) return;
                if (data.cart_count !== undefined) updateCartCount(data.cart_count);
                showToast(data.message || 'Đã thêm vào giỏ hàng.');
                const qty = form.querySelector('input[name="quantity"]');
                if (qty) qty.value = '1';
            })
            .catch(function () {
                showToast('Không thêm được vào giỏ. Vui lòng thử lại.');
            })
            .finally(function () {
                if (button) button.disabled = form.elements.quantity?.max === '0';
            });
    });
});
