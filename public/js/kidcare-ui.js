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
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + 'px';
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
            .replace(/"/g, '&quot;');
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
            const resp = await fetch('index.php?page=auth&action=csrf_token', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!resp.ok) return '';
            const json = await resp.json();
            const tok = (json && json.csrf_token) ? String(json.csrf_token) : '';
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
        if (json && (json.conflict === true || json.ma_ket_qua === 'TRUNG_LICH_BE')) {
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
                    if (!json || !json.success) return;
                    if (json.tick) currentTick = Number(json.tick);
                    if (json.changed) {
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

    global.showToast = showToast;
    global.openModal = openModal;
    global.closeModal = closeModal;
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
