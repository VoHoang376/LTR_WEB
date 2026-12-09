/* ==========================================================================
   Giỏ hàng AJAX (fetch)
   - Mọi form .js-cart-form được gửi bằng fetch, không tải lại trang.
   - Nếu JavaScript lỗi/tắt, form vẫn POST bình thường (progressive enhancement).
   ========================================================================== */
(function () {
    'use strict';

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    /* ------------------------------------------------------------- toast */
    function clearExistingToasts(container) {
        container.querySelectorAll('.toast').forEach(function (existing) {
            if (window.bootstrap && window.bootstrap.Toast) {
                var oldInstance = window.bootstrap.Toast.getInstance(existing);
                if (oldInstance) {
                    oldInstance.dispose();
                }
            }
            existing.remove();
        });
        container.innerHTML = '';
    }

    function toast(message, type) {
        var container = document.getElementById('toast-container');
        if (!container) {
            window.alert(message);
            return;
        }

        // Xóa ngay thông báo cũ để không chồng thành chuỗi che màn hình.
        clearExistingToasts(container);

        var variant = type === 'danger' ? 'text-bg-danger'
            : (type === 'warning' ? 'text-bg-warning' : 'text-bg-success');

        var wrapper = document.createElement('div');
        wrapper.className = 'toast align-items-center border-0 ' + variant;
        wrapper.setAttribute('role', 'status');
        wrapper.setAttribute('aria-live', 'polite');
        wrapper.setAttribute('aria-atomic', 'true');

        var inner = document.createElement('div');
        inner.className = 'd-flex';

        var body = document.createElement('div');
        body.className = 'toast-body';
        body.textContent = message;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close btn-close-white me-2 m-auto';
        close.setAttribute('data-bs-dismiss', 'toast');
        close.setAttribute('aria-label', 'Đóng');

        inner.appendChild(body);
        inner.appendChild(close);
        wrapper.appendChild(inner);
        container.appendChild(wrapper);

        if (window.bootstrap && window.bootstrap.Toast) {
            var instance = new window.bootstrap.Toast(wrapper, { delay: 3500 });
            instance.show();
            wrapper.addEventListener('hidden.bs.toast', function () {
                wrapper.remove();
            });
        } else {
            window.setTimeout(function () {
                wrapper.remove();
            }, 3500);
        }
    }

    /* --------------------------------------------------- cập nhật giao diện */
    function updateBadges(count) {
        document.querySelectorAll('[data-cart-count]').forEach(function (element) {
            element.textContent = String(count);
            element.classList.toggle('is-empty', count === 0);
        });
    }

    function applyCartState(payload) {
        updateBadges(payload.count || 0);

        document.querySelectorAll('[data-cart-subtotal]').forEach(function (element) {
            element.textContent = payload.subtotal_text || '';
        });

        var items = payload.items || [];

        document.querySelectorAll('[data-cart-row]').forEach(function (row) {
            var id = row.getAttribute('data-cart-row');
            var found = items.some(function (item) {
                return String(item.product_id) === String(id);
            });

            if (!found) {
                row.remove();
                return;
            }

            items.forEach(function (item) {
                if (String(item.product_id) !== String(id)) {
                    return;
                }
                var lineTotal = row.querySelector('[data-line-total]');
                if (lineTotal) {
                    lineTotal.textContent = item.line_total_text;
                }
                var input = row.querySelector('input[name="quantity"]');
                if (input && document.activeElement !== input) {
                    input.value = item.quantity;
                }
            });
        });

        var emptyState = document.querySelector('[data-cart-empty]');
        var cartTable = document.querySelector('[data-cart-table]');
        if (payload.empty) {
            if (cartTable) {
                cartTable.classList.add('d-none');
            }
            if (emptyState) {
                emptyState.classList.remove('d-none');
            }
        }
    }

    /* --------------------------------------------------------- gửi request */
    async function sendForm(form, body) {
        if (!body) {
            body = new FormData(form);
        }
        if (csrfToken && !body.has('csrf_token')) {
            body.append('csrf_token', csrfToken);
        }

        var response = await fetch(form.getAttribute('action'), {
            method: 'POST',
            body: body,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        var payload;
        try {
            payload = await response.json();
        } catch (error) {
            payload = { ok: false, message: 'Máy chủ trả về dữ liệu không hợp lệ.' };
        }

        return { status: response.status, payload: payload };
    }

    function setBusy(form, busy) {
        form.querySelectorAll('button, input:not([type="hidden"])').forEach(function (element) {
            element.disabled = busy;
        });
        form.classList.toggle('is-busy', busy);
    }

    var buyNowDirectSubmit = false;
    document.addEventListener('click', function (event) {
        var buyNowSubmitBtn = event.target.closest('[data-buy-now-submit]');
        if (buyNowSubmitBtn) {
            buyNowDirectSubmit = true;
        }
    });

    /* --------------------------------------------------- submit bằng fetch */
    document.addEventListener('submit', async function (event) {
        var form = event.target.closest('.js-cart-form');
        if (!form) {
            return;
        }

        // Nút "Mua ngay" dùng chung ô số lượng trên trang Chi tiết SP: gửi POST trực tiếp sang Checkout.
        if (buyNowDirectSubmit || (event.submitter && event.submitter.hasAttribute('data-buy-now-submit'))) {
            buyNowDirectSubmit = false;
            return;
        }

        if (event.defaultPrevented) {
            return;
        }

        event.preventDefault();
        // Đọc FormData TRƯỚC khi disable nút/input để không làm mất dữ liệu input!
        var formData = new FormData(form);
        setBusy(form, true);

        try {
            var result = await sendForm(form, formData);
            var payload = result.payload || {};

            if (result.status === 401 && payload.require_login) {
                if (typeof window.showLoginRequiredModal === 'function') {
                    window.showLoginRequiredModal(payload.message);
                } else {
                    toast(payload.message || 'Vui lòng đăng nhập để đặt hàng.', 'warning');
                }
                return;
            }

            if (result.status === 419) {
                toast('Phiên làm việc đã hết hạn, vui lòng tải lại trang.', 'danger');
                window.setTimeout(function () {
                    window.location.reload();
                }, 1500);
                return;
            }

            if (payload.ok) {
                applyCartState(payload);
                if (payload.message) {
                    toast(payload.message, 'success');
                }
            } else {
                toast(payload.message || 'Không thể cập nhật giỏ hàng.', 'danger');
                if (typeof payload.count === 'number') {
                    updateBadges(payload.count);
                }
            }
        } catch (error) {
            toast('Không kết nối được máy chủ, vui lòng thử lại.', 'danger');
        } finally {
            setBusy(form, false);
        }
    });

    /* --------------------------------- tự cập nhật khi đổi ô số lượng (trang giỏ hàng) */
    document.addEventListener('change', function (event) {
        var input = event.target.closest('.js-cart-form input[name="quantity"]');
        if (!input) {
            return;
        }

        var form = input.closest('form');
        if (!form || !form.classList.contains('js-cart-auto')) {
            return;
        }

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    function setBuyNowLimitNotice(msg) {
        var box = document.getElementById('buyNowLimitNotice');
        if (!box) {
            return;
        }
        var span = box.querySelector('span');
        if (msg) {
            if (span) {
                span.textContent = msg;
            }
            box.classList.remove('d-none');
        } else {
            if (span) {
                span.textContent = '';
            }
            box.classList.add('d-none');
        }
    }

    function maxStockWarningMessage(input, max) {
        var stock = parseInt(input.getAttribute('data-max'), 10);
        if (!isNaN(stock) && max >= stock) {
            return 'Đã đạt số lượng tối đa còn trong kho (' + stock + ' sản phẩm).';
        }
        return 'Mỗi lần đặt tối đa ' + max + ' sản phẩm.';
    }

    /* ------------------------------------------------ nút tăng/giảm số lượng */
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-qty-step]');
        if (!button) {
            return;
        }

        var wrapper = button.closest('.qty-group');
        var input = wrapper ? wrapper.querySelector('input[name="quantity"]') : null;
        if (!input || input.disabled) {
            return;
        }

        event.preventDefault();
        var step = parseInt(button.getAttribute('data-qty-step'), 10) || 1;
        var min = parseInt(input.getAttribute('min'), 10) || 1;
        var max = parseInt(input.getAttribute('max'), 10) || 99;
        var current = parseInt(input.value, 10);
        if (isNaN(current)) {
            current = min;
        }
        var next = current + step;

        if (step > 0 && next > max) {
            var warnMsg = maxStockWarningMessage(input, max);
            toast(warnMsg, 'warning');
            if (input.id === 'buyNowQtyInput') {
                setBuyNowLimitNotice(warnMsg);
            }
            if (current !== max) {
                input.value = String(max);
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
            return;
        }

        if (step < 0 && next < min) {
            if (current !== min) {
                input.value = String(min);
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
            return;
        }

        if (input.id === 'buyNowQtyInput') {
            setBuyNowLimitNotice('');
        }
        input.value = String(next);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    /* ------------------------------------ thêm nhanh vào giỏ ở trang chi tiết */
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-add-to-cart]');
        if (!trigger) {
            return;
        }

        event.preventDefault();
        var form = document.getElementById('add-to-cart-form');
        if (form) {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    /* -------------------------- Modal chọn số lượng & Mua ngay trên thẻ SP */
    var buyNowUnitPrice = 0;

    function formatVnd(amount) {
        var n = Math.round(Number(amount) || 0);
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' đ';
    }

    function updateBuyNowSubtotal() {
        var qtyInput = document.getElementById('buyNowQtyInput');
        var subtotalEl = document.getElementById('buyNowSubtotal');
        if (!qtyInput || !subtotalEl) {
            return;
        }
        var min = parseInt(qtyInput.getAttribute('min'), 10) || 1;
        var max = parseInt(qtyInput.getAttribute('max'), 10) || 99;
        var qty = parseInt(qtyInput.value, 10);
        if (isNaN(qty) || qty < min) {
            qty = min;
        } else if (qty > max) {
            qty = max;
        }
        subtotalEl.textContent = formatVnd(buyNowUnitPrice * qty);
    }

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-buy-now]');
        if (!btn) {
            return;
        }

        event.preventDefault();
        var modalEl = document.getElementById('buyNowModal');
        if (!modalEl) {
            return;
        }

        var productId = btn.getAttribute('data-product-id') || '';
        var name = btn.getAttribute('data-product-name') || '';
        var price = parseFloat(btn.getAttribute('data-product-price') || '0') || 0;
        var priceText = btn.getAttribute('data-product-price-text') || formatVnd(price);
        var stock = parseInt(btn.getAttribute('data-product-stock') || '0', 10) || 0;
        var image = btn.getAttribute('data-product-image') || 'Public/img/no-image.svg';

        buyNowUnitPrice = price;

        var idInput = document.getElementById('buyNowProductId');
        var nameEl = document.getElementById('buyNowProductName');
        var priceEl = document.getElementById('buyNowUnitPrice');
        var stockEl = document.getElementById('buyNowStockText');
        var thumbEl = document.getElementById('buyNowThumb');
        var qtyInput = document.getElementById('buyNowQtyInput');
        var submitBtn = document.getElementById('buyNowConfirmBtn');

        if (idInput) idInput.value = productId;
        if (nameEl) nameEl.textContent = name;
        if (priceEl) priceEl.textContent = priceText;
        if (thumbEl) {
            thumbEl.src = image;
            thumbEl.alt = name;
        }

        var maxQty = Math.max(1, Math.min(99, stock));
        if (qtyInput) {
            qtyInput.value = '1';
            qtyInput.setAttribute('min', '1');
            qtyInput.setAttribute('max', String(maxQty));
            qtyInput.setAttribute('data-max', String(stock));
            qtyInput.setCustomValidity('');
            qtyInput.disabled = stock <= 0;
        }
        if (stockEl) {
            stockEl.textContent = stock > 0 ? ('Còn ' + stock + ' sản phẩm trong kho') : 'Sản phẩm tạm hết hàng';
        }
        if (submitBtn) {
            submitBtn.disabled = stock <= 0;
        }

        setBuyNowLimitNotice('');
        updateBuyNowSubtotal();

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });

    document.addEventListener('input', function (event) {
        if (event.target && event.target.id === 'buyNowQtyInput') {
            var qtyInput = event.target;
            var max = parseInt(qtyInput.getAttribute('max'), 10) || 99;
            var val = parseInt(qtyInput.value, 10);
            if (!isNaN(val) && val > max) {
                var warnMsg = maxStockWarningMessage(qtyInput, max);
                qtyInput.value = String(max);
                setBuyNowLimitNotice(warnMsg);
                toast(warnMsg, 'warning');
            } else {
                setBuyNowLimitNotice('');
            }
            updateBuyNowSubtotal();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target && event.target.id === 'buyNowQtyInput') {
            var qtyInput = event.target;
            var min = parseInt(qtyInput.getAttribute('min'), 10) || 1;
            var max = parseInt(qtyInput.getAttribute('max'), 10) || 99;
            var val = parseInt(qtyInput.value, 10);
            if (isNaN(val) || val < min) {
                qtyInput.value = String(min);
                setBuyNowLimitNotice('');
            } else if (val > max) {
                var warnMsg = maxStockWarningMessage(qtyInput, max);
                qtyInput.value = String(max);
                setBuyNowLimitNotice(warnMsg);
                toast(warnMsg, 'warning');
            }
            updateBuyNowSubtotal();
        }
    });
}());
