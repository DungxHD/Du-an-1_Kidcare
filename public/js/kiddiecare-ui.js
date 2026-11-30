/**
 * KiddieCare UI Core Helpers (Toast, Modal Manager, Fetch API, Lucide refresh)
 */
(function (global) {
    'use strict';

    function refreshIcons() {
        if (global.lucide && typeof global.lucide.createIcons === 'function') {
            global.lucide.createIcons();
        }
    }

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
    function openModal(idOrTitle, htmlBody) {
        if (typeof htmlBody === 'string') {
            const gModal = document.getElementById('global-modal');
            const gTitle = document.getElementById('modal-title');
            const gBody = document.getElementById('modal-body');
            if (gModal && gTitle && gBody) {
                gTitle.textContent = idOrTitle;
                gBody.innerHTML = htmlBody;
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

    async function kcPost(url, data) {
        let body;
        if (data instanceof FormData) {
            body = data;
        } else {
            body = new URLSearchParams();
            if (data && typeof data === 'object') {
                Object.entries(data).forEach(([k, v]) => {
                    if (v !== undefined && v !== null) {
                        body.append(k, typeof v === 'object' ? JSON.stringify(v) : String(v));
                    }
                });
            }
        }
        const resp = await fetch(url, {
            method: 'POST',
            body,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const text = await resp.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error('Phản hồi máy chủ không hợp lệ: ' + text.slice(0, 120));
        }
        if (!resp.ok || json.error || json.success === false) {
            const err = new Error(json.message || json.error || 'Thao tác không thành công.');
            err.payload = json;
            err.status = resp.status;
            throw err;
        }
        return json;
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshIcons();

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

    global.showToast = showToast;
    global.openModal = openModal;
    global.closeModal = closeModal;
    global.kcModal = kcModal;
    global.kcPost = kcPost;
    global.refreshLucideIcons = refreshIcons;
    global.escapeHtml = escapeHtml;
})(window);
