<?php
$la_phien_khach_hang = isLoggedIn() && getCurrentRole() === 'customer';
$duong_dan_ai = $la_phien_khach_hang
    ? 'index.php?page=customer&action=gui_tin_nhan_tro_ly_ao'
    : 'index.php?page=home&action=tro_chuyen_tro_ly_ao';
$duong_dan_xoa_ai = $la_phien_khach_hang
    ? 'index.php?page=customer&action=xoa_lich_su_tro_ly_ao'
    : 'index.php?page=home&action=xoa_lich_su_tro_ly_ao';
$khoa_phien_widget = $la_phien_khach_hang
    ? ('khach_' . getActiveCustomerPhone())
    : ('vang_lai_' . session_id());
$lich_su_widget = ClinicService::getAiChatHistory($khoa_phien_widget);
?>
<div id="ai-widget-container" class="fixed bottom-5 right-5 z-[55] no-print">
    <!-- Nút mở khung hỏi đáp Trợ lý ảo -->
    <button type="button" id="kc-ai-toggle" onclick="kcToggleAiWidget()"
        class="group flex items-center gap-2.5 px-4 py-3 rounded-full bg-secondary hover:bg-secondary-dark text-white shadow-2xl shadow-secondary/35 border border-white/20 transition-all hover:scale-105 cursor-pointer">
        <span class="relative w-7 h-7 rounded-full bg-accent flex items-center justify-center">
            <i data-lucide="bot" class="w-4 h-4 text-white"></i>
            <span class="pulse-dot absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
        </span>
        <span class="text-xs sm:text-sm font-bold tracking-tight">Trợ lý KidCare</span>
    </button>

    <div id="kc-ai-panel" class="hidden absolute bottom-16 right-0 w-[calc(100vw-2rem)] sm:w-[385px] bg-white rounded-3xl shadow-2xl border border-dominant-border overflow-hidden flex flex-col" style="max-height: 540px;">
        <div class="bg-gradient-to-r from-secondary to-secondary-soft text-white px-4 py-3.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-2xl bg-white/15 flex items-center justify-center shrink-0">
                    <i data-lucide="sparkles" class="w-5 h-5 text-orange-300"></i>
                </div>
                <div class="min-w-0">
                    <div class="font-display font-bold text-sm truncate">Trợ lý KidCare</div>
                    <div class="text-[11px] text-sky-100 truncate">Hỏi đáp triệu chứng &amp; Giờ làm việc</div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" id="kc-ai-clear-btn" onclick="kcClearAiWidgetHistory()" title="Xóa lịch sử trò chuyện"
                    class="px-2 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-[11px] font-semibold flex items-center gap-1 transition cursor-pointer">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Xóa</span>
                </button>
                <button type="button" onclick="kcToggleAiWidget()" title="Đóng khung chat" class="p-1.5 rounded-xl hover:bg-white/15 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <div id="kc-ai-body-chat" class="flex flex-col flex-1 min-h-0">
            <div id="kc-ai-messages" class="p-4 space-y-3 overflow-y-auto flex-1 bg-dominant-bg/50" style="max-height: 330px;">
                <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-3 text-xs text-slate-700 leading-relaxed shadow-sm">
                    <div class="font-bold text-secondary mb-1">KidCare xin chào!</div>
                    Ba mẹ cần hỏi đáp về triệu chứng của bé (sốt, ho, tiêu hóa) hoặc giờ làm việc của phòng khám? Hãy nhắn tin ngay bên dưới nhé.
                </div>
                <?php foreach ($lich_su_widget as $tin): ?>
                    <?php if (($tin['role'] ?? '') === 'user'): ?>
                        <div class="flex justify-end">
                            <div class="bg-secondary text-white rounded-2xl rounded-tr-none px-3.5 py-2 text-xs max-w-[85%]"><?= nl2br(htmlspecialchars((string)($tin['text'] ?? ''))) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-3 text-xs text-slate-700 leading-relaxed shadow-sm"><?= nl2br(htmlspecialchars((string)($tin['text'] ?? ''))) ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="px-3 py-2 flex flex-wrap gap-1.5 border-t border-dominant-border bg-white">
                <button type="button" onclick="kcQuickAi('Bé bị sốt 38.6 độ thì xử lý sao?')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-medium hover:bg-secondary hover:text-white transition cursor-pointer">Bé sốt 38.6°C</button>
                <button type="button" onclick="kcQuickAi('Bé ho có đờm khám chuyên khoa nào?')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-medium hover:bg-secondary hover:text-white transition cursor-pointer">Bé ho khò khè</button>
                <button type="button" onclick="kcQuickAi('Giờ mở cửa của phòng khám?')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-medium hover:bg-secondary hover:text-white transition cursor-pointer">Giờ làm việc</button>
            </div>
            <form id="kc-ai-form" class="p-3 border-t border-dominant-border bg-white flex gap-2">
                <input type="text" id="kc-ai-input" placeholder="Nhập câu hỏi hoặc triệu chứng của bé..." class="flex-1 text-xs px-3.5 py-2.5 rounded-xl border border-dominant-border focus:outline-none focus:border-secondary">
                <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white transition flex items-center justify-center cursor-pointer">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
const KC_AI_GREETING_HTML = `<div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-3 text-xs text-slate-700 leading-relaxed shadow-sm">
    <div class="font-bold text-secondary mb-1">KidCare xin chào!</div>
    Ba mẹ cần hỏi đáp về triệu chứng của bé (sốt, ho, tiêu hóa) hoặc giờ làm việc của phòng khám? Hãy nhắn tin ngay bên dưới nhé.
</div>`;

function kcToggleAiWidget() {
    const p = document.getElementById('kc-ai-panel');
    p.classList.toggle('hidden');
    if (window.refreshLucideIcons) window.refreshLucideIcons();
    if (!p.classList.contains('hidden')) {
        const msgs = document.getElementById('kc-ai-messages');
        if (msgs) msgs.scrollTop = msgs.scrollHeight;
    }
}
function kcQuickAi(text) {
    document.getElementById('kc-ai-input').value = text;
    document.getElementById('kc-ai-form').dispatchEvent(new Event('submit', { cancelable: true }));
}
async function kcClearAiWidgetHistory() {
    const btn = document.getElementById('kc-ai-clear-btn');
    if (btn && btn.disabled) return;
    if (btn) btn.disabled = true;
    try {
        await kcPost('<?= $duong_dan_xoa_ai ?>', {});
        const msgs = document.getElementById('kc-ai-messages');
        if (msgs) msgs.innerHTML = KC_AI_GREETING_HTML;
        if (window.showToast) showToast('Đã xóa hội thoại', 'Lịch sử trò chuyện với Trợ lý KidCare đã được làm mới.', 'success');
    } catch (err) {
        if (window.showToast) showToast('Lỗi', err.message, 'error');
    } finally {
        if (btn) btn.disabled = false;
    }
}
function kcAppendBotReply(msgs, res) {
    const noiDung = res.cau_tra_loi || res.reply || '';
    const replyHtml = escapeHtml(noiDung).replace(/\n/g, '<br>');
    let actionsHtml = '';
    const goiY = Array.isArray(res.hanh_dong_goi_y) ? res.hanh_dong_goi_y : [];
    if (goiY.length) {
        actionsHtml = '<div class="flex flex-wrap gap-1.5 mt-2 pt-2 border-t border-dominant-border">' + goiY.map((act) => {
            if (act.duong_dan) {
                return `<a href="${escapeHtml(act.duong_dan)}" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-bold hover:bg-secondary hover:text-white transition">${escapeHtml(act.nhan || 'Đặt lịch khám')}</a>`;
            }
            return '';
        }).join('') + '</div>';
    }
    msgs.insertAdjacentHTML('beforeend', `<div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-3 text-xs text-slate-700 leading-relaxed shadow-sm">${replyHtml}${actionsHtml}</div>`);
}
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('kc-ai-form');
    const msgs = document.getElementById('kc-ai-messages');
    const input = document.getElementById('kc-ai-input');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (btn && btn.disabled) return;
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        msgs.insertAdjacentHTML('beforeend', `<div class="flex justify-end"><div class="bg-secondary text-white rounded-2xl rounded-tr-none px-3.5 py-2 text-xs max-w-[85%]">${escapeHtml(text)}</div></div>`);
        const typingId = 'kc-ai-typing-' + Date.now();
        msgs.insertAdjacentHTML('beforeend', `<div id="${typingId}" class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-3 text-xs text-slate-400 italic shadow-sm">KidCare đang trả lời...</div>`);
        msgs.scrollTop = msgs.scrollHeight;
        if (btn) btn.disabled = true;
        try {
            const res = await kcPost('<?= $duong_dan_ai ?>', { noi_dung: text });
            document.getElementById(typingId)?.remove();
            kcAppendBotReply(msgs, res);
        } catch (err) {
            document.getElementById(typingId)?.remove();
            msgs.insertAdjacentHTML('beforeend', `<div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-3 text-xs">${escapeHtml(err.message)}</div>`);
        } finally {
            if (btn) btn.disabled = false;
        }
        msgs.scrollTop = msgs.scrollHeight;
    });
});
</script>
