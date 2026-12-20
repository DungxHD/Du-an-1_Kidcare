/**
 * KidCare UI Core Helpers (Toast, Modal Manager, Fetch API, Lucide refresh)
 */
(function (global) {
    'use strict';

    function refreshIcons() {
        if (global.lucide && typeof global.lucide.createIcons === 'function') {
            global.lucide.createIcons();
        }
    }

    function kcAutoGrow(el) {
        if (!el) return;
        if (el.offsetParent === null) {
            el.style.height = '';
            return;
        }
        el.style.height = 'auto';
        if (el.scrollHeight > 0) {
            el.style.height = Math.max(el.scrollHeight, 38) + 'px';
        }
    }

    function kcInitAutoGrow(root) {
        (root || document).querySelectorAll('.kc-autogrow').forEach(el => {
            kcAutoGrow(el);
            if (!el.dataset.kcAutogrowBound) {
                el.dataset.kcAutogrowBound = '1';
                el.addEventListener('input', () => kcAutoGrow(el));
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => kcInitAutoGrow());

    function ensureToastContainer() {
        let el = document.getElementById('toast-container');
        if (!el) {
            el = document.createElement('div');
            el.id = 'toast-container';
            el.className = 'fixed top-5 right-5 z-[110] space-y-2.5 pointer-events-none max-w-sm w-full';
            document.body.appendChild(el);
        }
        return el;
    }

    function showToast(title, message, type) {
        if (!message && typeof title === 'string') {
            message = title;
            title = type === 'error' ? 'Có lỗi xảy ra' : (type === 'warning' ? 'Lưu ý' : 'Thông báo');
        }
        type = type || 'success';
        const palette = {
            success: 'bg-emerald-600 text-white border-emerald-500',
            error: 'bg-red-600 text-white border-red-500',
            warning: 'bg-amber-500 text-white border-amber-400',
            info: 'bg-secondary text-white border-secondary-soft',
        };
        const iconName = {
            success: 'check-circle-2',
            error: 'alert-circle',
            warning: 'alert-triangle',
            info: 'info',
        }[type] || 'info';

        const container = ensureToastContainer();
        const toast = document.createElement('div');
        toast.className = `pointer-events-auto flex items-start gap-3 px-4 py-3.5 rounded-2xl shadow-xl border ${palette[type] || palette.info} transition-all duration-300 translate-y-2 opacity-0`;
        toast.innerHTML = `
            <i data-lucide="${iconName}" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div class="flex-1 text-xs leading-relaxed">
                <div class="font-bold text-sm mb-0.5">${escapeHtml(title)}</div>
                <div class="opacity-95">${escapeHtml(message)}</div>
            </div>
            <button type="button" class="opacity-80 hover:opacity-100 shrink-0" aria-label="Đóng">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        `;
        toast.querySelector('button').addEventListener('click', () => removeToast(toast));
        container.appendChild(toast);
        refreshIcons();

        requestAnimationFrame(() => {
            toast.classList.remove('translate-y-2', 'opacity-0');
        });
        setTimeout(() => removeToast(toast), 4500);
    }

    function removeToast(toast) {
        if (!toast || !toast.parentNode) return;
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
        }, 250);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * Mở modal theo ID phần tử DOM có sẵn HOẶC mở #global-modal với (title, htmlBody)
     */
    const KC_MODAL_WIDTH_CLASSES = ['max-w-2xl', 'max-w-3xl', 'max-w-4xl', 'max-w-5xl', 'max-w-6xl', 'max-w-7xl'];
    function openModal(idOrTitle, htmlBody, widthClass) {
        if (typeof htmlBody === 'string') {
            const gModal = document.getElementById('global-modal');
            const gTitle = document.getElementById('modal-title');
            const gBody = document.getElementById('modal-body');
            if (gModal && gTitle && gBody) {
                gTitle.textContent = idOrTitle;
                gBody.innerHTML = htmlBody;
                const panel = gModal.querySelector(':scope > div');
                if (panel) {
                    panel.classList.remove(...KC_MODAL_WIDTH_CLASSES);
                    panel.classList.add(widthClass || 'max-w-2xl');
                }
                gModal.classList.remove('hidden');
                gModal.classList.add('flex');
                refreshIcons();
                return;
            }
        }
        const el = document.getElementById(idOrTitle);
        if (el) {
            el.classList.remove('hidden');
            el.classList.add('flex');
            refreshIcons();
        }
    }

    function closeModal(id) {
        const targetId = id || 'global-modal';
        const el = document.getElementById(targetId);
        if (el) {
            el.classList.add('hidden');
            el.classList.remove('flex');
        }
    }

    function kcModal(id) {
        return {
            show: () => openModal(id),
            hide: () => closeModal(id),
        };
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function setCsrfToken(token) {
        if (!token) return;
        let meta = document.querySelector('meta[name="csrf-token"]');
        if (!meta && document.head) {
            meta = document.createElement('meta');
            meta.setAttribute('name', 'csrf-token');
            document.head.appendChild(meta);
        }
        if (meta) meta.setAttribute('content', token);
        document.querySelectorAll('input[name="_csrf"], input[name="csrf_token"]').forEach((inp) => {
            inp.value = token;
        });
    }

    async function refreshCsrfToken() {
        try {
            const resp = await fetch('index.php?page=auth&action=lay_ma_csrf', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!resp.ok) return '';
            const json = await resp.json();
            const tok = (json && (json.ma_csrf || json.csrf_token)) ? String(json.ma_csrf || json.csrf_token) : '';
            if (tok) setCsrfToken(tok);
            return tok;
        } catch (_e) {
            return '';
        }
    }

    function ensureFormCsrf(form) {
        if (!form) return;
        const methodAttr = String(form.getAttribute('method') || form.method || '').toUpperCase();
        const isAjaxSubmit = Boolean(form.getAttribute('onsubmit'));
        if (methodAttr !== 'POST' && !isAjaxSubmit) return;
        const token = getCsrfToken();
        if (!token) return;
        let inp = form.querySelector('input[name="_csrf"], input[name="csrf_token"]');
        if (!inp) {
            inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = '_csrf';
            form.appendChild(inp);
        }
        inp.value = token;
    }

    // Tự động đính kèm X-CSRF-Token cho mọi lệnh fetch POST cùng origin (tương thích 100% với view dùng fetch thuần)
    if (typeof global.fetch === 'function' && !global.__kcCsrfFetchPatched) {
        const nativeFetch = global.fetch.bind(global);
        global.fetch = function (input, init) {
            const opts = init ? Object.assign({}, init) : {};
            const method = String(opts.method || (input && input.method) || 'GET').toUpperCase();
            if (method === 'POST' || method === 'PUT' || method === 'PATCH' || method === 'DELETE') {
                const rawUrl = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                let sameOrigin = true;
                try {
                    const parsed = new URL(rawUrl, global.location.href);
                    sameOrigin = parsed.origin === global.location.origin;
                } catch (_e) {
                    sameOrigin = true;
                }
                const csrfToken = getCsrfToken();
                if (sameOrigin && csrfToken) {
                    const headers = new Headers(opts.headers || {});
                    if (!headers.has('X-CSRF-Token')) {
                        headers.set('X-CSRF-Token', csrfToken);
                    }
                    opts.headers = headers;
                }
            }
            return nativeFetch(input, opts);
        };
        global.__kcCsrfFetchPatched = true;
    }

    async function kcPost(url, data, _retried) {
        const csrfToken = getCsrfToken();
        let body;
        if (data instanceof FormData) {
            body = data;
            if (csrfToken) {
                body.set('_csrf', csrfToken);
            }
        } else {
            body = new URLSearchParams();
            if (data && typeof data === 'object') {
                Object.entries(data).forEach(([k, v]) => {
                    if (v !== undefined && v !== null) {
                        body.append(k, typeof v === 'object' ? JSON.stringify(v) : String(v));
                    }
                });
            }
            if (csrfToken) {
                body.set('_csrf', csrfToken);
            }
        }
        const headers = { 'X-Requested-With': 'XMLHttpRequest' };
        if (csrfToken) headers['X-CSRF-Token'] = csrfToken;

        const resp = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            body,
            headers,
        });
        const text = await resp.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error('Phản hồi máy chủ không hợp lệ: ' + text.slice(0, 120));
        }
        // Tự động đồng bộ lại CSRF token 1 lần nếu token cũ bị lệch do mở nhiều tab hoặc BFCache
        if (!_retried && resp.status === 403 && json && json.ma_ket_qua === 'LOI_CSRF') {
            const freshToken = await refreshCsrfToken();
            if (freshToken) {
                return kcPost(url, data, true);
            }
        }
        // Quy ước 7: Không ném lỗi khi backend trả về popup xác nhận trùng lịch bé
        if (json && (json.conflict === true || json.trung_lich === true || json.ma_ket_qua === 'TRUNG_LICH_BE')) {
            return json;
        }
        if (!resp.ok || json.error || json.success === false) {
            const err = new Error(json.message || json.error || json.thong_bao || 'Thao tác không thành công.');
            err.payload = json;
            err.status = resp.status;
            throw err;
        }
        return json;
    }

    /**
     * Đồng bộ Real-time 2 chiều không phá hủy dữ liệu đang nhập (thay cho location.reload() cứng)
     */
    const KcSyncWatcher = {
        start({ endpoint, initialTick = 0, intervalMs = 6000, onData = null, label = 'Có cập nhật mới từ phòng khám' } = {}) {
            if (!endpoint) return null;
            let currentTick = Number(initialTick) || 0;
            let bannerEl = null;

            const isUserBusy = () => {
                const openModals = document.querySelectorAll('.kc-modal:not(.hidden), #global-modal:not(.hidden), [id$="-modal"]:not(.hidden), #kc-shared-conflict-modal:not(.hidden), #kc-shared-confirm-modal:not(.hidden)');
                if (openModals.length > 0) return true;
                const ae = document.activeElement;
                if (ae && ['INPUT', 'TEXTAREA', 'SELECT'].includes(ae.tagName)) return true;
                return false;
            };

            const showBanner = () => {
                if (!bannerEl) {
                    bannerEl = document.createElement('div');
                    bannerEl.id = 'kc-sync-update-banner';
                    bannerEl.className = 'fixed bottom-5 left-1/2 -translate-x-1/2 z-[105] flex items-center gap-3 px-4 py-3 rounded-2xl bg-secondary text-white shadow-2xl border border-white/20 text-xs font-semibold no-print';
                    bannerEl.innerHTML = `
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                        <span>${escapeHtml(label)}</span>
                        <button type="button" id="kc-sync-reload-now" class="px-3 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold transition">Tải lại ngay</button>
                        <button type="button" id="kc-sync-dismiss" class="text-white/75 hover:text-white px-1.5">✕</button>
                    `;
                    document.body.appendChild(bannerEl);
                    bannerEl.querySelector('#kc-sync-reload-now')?.addEventListener('click', () => {
                        window.location.reload();
                    });
                    bannerEl.querySelector('#kc-sync-dismiss')?.addEventListener('click', () => {
                        bannerEl.classList.add('hidden');
                    });
                }
                bannerEl.classList.remove('hidden');
            };

            const timer = setInterval(async () => {
                if (document.hidden) return;
                try {
                    const sep = endpoint.includes('?') ? '&' : '?';
                    const resp = await fetch(`${endpoint}${sep}since=${encodeURIComponent(currentTick)}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!resp.ok) return;
                    const json = await resp.json();
                    if (!json || (!json.success && !json.thanh_cong)) return;
                    const nextTick = json.moc_dong_bo ?? json.tick;
                    if (nextTick) currentTick = Number(nextTick);
                    const hasChanged = Boolean(json.co_thay_doi ?? json.changed);
                    if (hasChanged) {
                        if (typeof onData === 'function') {
                            const handled = onData(json, isUserBusy());
                            if (handled === true) return;
                        }
                        showBanner();
                    }
                } catch (_err) {
                    // Bỏ qua lỗi mạng thoáng qua
                }
            }, Math.max(4000, Number(intervalMs) || 6000));

            return {
                stop: () => clearInterval(timer),
                getTick: () => currentTick,
            };
        },
    };

    document.addEventListener('DOMContentLoaded', () => {
        refreshIcons();
        document.querySelectorAll('form').forEach(ensureFormCsrf);
        document.addEventListener('submit', (e) => {
            if (e.target && e.target.tagName === 'FORM') {
                ensureFormCsrf(e.target);
            }
        }, true);

        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-modal-open]');
            if (opener) {
                e.preventDefault();
                openModal(opener.getAttribute('data-modal-open'));
                return;
            }
            const closer = e.target.closest('[data-modal-close]');
            if (closer) {
                e.preventDefault();
                closeModal(closer.getAttribute('data-modal-close') || closer.closest('.kc-modal')?.id);
                return;
            }
            if (e.target.classList && e.target.classList.contains('kc-modal')) {
                closeModal(e.target.id);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.kc-modal:not(.hidden), #global-modal:not(.hidden)').forEach((m) => {
                    closeModal(m.id);
                });
            }
        });
    });

    global.addEventListener('pageshow', (e) => {
        if (e && e.persisted) {
            refreshCsrfToken();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refreshCsrfToken();
        }
    });

    /**
     * Mở modal hiển thị mã QR VietQR để thu tiền tại quầy, số tiền và nội dung
     * chuyển khoản (mã hóa đơn) khớp với khoản cần thu. Trong lúc modal mở, tự động
     * dò (poll) trạng thái hóa đơn — nếu Webhook SePay đã đối soát & đánh dấu "paid"
     * thì tự báo "Đã nhận được thanh toán" mà KHÔNG cần thu ngân bấm xác nhận.
     * Nút "Xác nhận" vẫn giữ lại làm phương án dự phòng khi chưa cấu hình Webhook.
     */
    function kcVietQRPay(invoiceId, amount, onConfirm, opts) {
        opts = opts || {};
        const cfg = global.KC_VIETQR || {};
        const amt = Math.max(0, Math.round(Number(amount) || 0));
        const acc = String(cfg.account || '').replace(/\D+/g, '');
        const bank = cfg.bank || 'MB';
        const template = cfg.template || 'compact2';
        const addInfo = opts.note || String(invoiceId);
        const qrUrl = `https://img.vietqr.io/image/${encodeURIComponent(bank)}-${acc}-${encodeURIComponent(template)}.png?amount=${amt}&addInfo=${encodeURIComponent(addInfo)}`;
        const statusUrl = opts.statusUrl || 'index.php?page=staff&action=trang_thai_hoa_don';
        const body = `
            <div class="text-center space-y-4">
                <img src="${qrUrl}" alt="Mã QR thanh toán" class="w-56 h-56 mx-auto rounded-2xl border border-dominant-border bg-white p-2 object-contain">
                <div class="font-display font-extrabold text-2xl text-accent">${formatMoney(amt)}</div>
                <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-xs text-left space-y-1.5">
                    <div class="flex justify-between gap-2"><span class="text-slate-500">Ngân hàng</span><strong>${escapeHtml(cfg.bankLabel || bank)}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-500">Số tài khoản</span><strong class="text-secondary">${escapeHtml(cfg.account || '')}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-500">Chủ tài khoản</span><strong>${escapeHtml(cfg.owner || '')}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-500">Nội dung CK</span><strong>${escapeHtml(addInfo)}</strong></div>
                </div>
                <div id="kc-vietqr-wait" class="flex items-center justify-center gap-2 text-xs font-semibold text-secondary">
                    <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                    Đang chờ hệ thống tự động nhận diện chuyển khoản...
                </div>
                <button type="button" id="kc-vietqr-confirm-btn" class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-lg transition cursor-pointer">Đã chuyển khoản — Xác nhận thủ công</button>
            </div>`;
        openModal('Thanh Toán VietQR — ' + invoiceId, body, 'max-w-md');

        let pollTimer = null;
        const stopPolling = () => {
            if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        };

        const btn = document.getElementById('kc-vietqr-confirm-btn');
        if (btn && typeof onConfirm === 'function') {
            btn.addEventListener('click', () => {
                stopPolling();
                btn.disabled = true;
                btn.textContent = 'Đang xử lý...';
                onConfirm();
            }, { once: true });
        }

        pollTimer = setInterval(async () => {
            const modal = document.getElementById('global-modal');
            if (!modal || modal.classList.contains('hidden')) {
                stopPolling();
                return;
            }
            try {
                const sep = statusUrl.includes('?') ? '&' : '?';
                const resp = await fetch(`${statusUrl}${sep}ma_hoa_don=${encodeURIComponent(invoiceId)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!resp.ok) return;
                const json = await resp.json();
                const trangThai = (json && json.trang_thai) || (json && json.data && (json.data.trang_thai || json.data.status)) || '';
                if (json && json.success && trangThai === 'paid') {
                    stopPolling();
                    if (btn) { btn.disabled = true; btn.textContent = 'Đã nhận thanh toán'; }
                    const waitEl = document.getElementById('kc-vietqr-wait');
                    if (waitEl) waitEl.innerHTML = '<span class="text-emerald-600 font-bold">✓ Đã tự động nhận diện giao dịch chuyển khoản!</span>';
                    showToast('Thanh toán thành công', 'Hệ thống đã tự động xác nhận đã nhận tiền cho hóa đơn ' + invoiceId + '.', 'success');
                    if (typeof opts.onAutoConfirmed === 'function') {
                        opts.onAutoConfirmed();
                    } else {
                        setTimeout(() => location.reload(), 1200);
                    }
                }
            } catch (_err) {
                // Bỏ qua lỗi mạng thoáng qua, lần poll kế tiếp sẽ thử lại
            }
        }, 3000);
    }

    global.showToast = showToast;
    global.openModal = openModal;
    global.closeModal = closeModal;
    global.kcVietQRPay = kcVietQRPay;
    global.kcModal = kcModal;
    global.kcPost = kcPost;
    global.KcSyncWatcher = KcSyncWatcher;
    global.getCsrfToken = getCsrfToken;
    global.refreshCsrfToken = refreshCsrfToken;
    global.refreshLucideIcons = refreshIcons;
    global.escapeHtml = escapeHtml;
    global.kcAutoGrow = kcAutoGrow;
    global.kcInitAutoGrow = kcInitAutoGrow;
})(window);
