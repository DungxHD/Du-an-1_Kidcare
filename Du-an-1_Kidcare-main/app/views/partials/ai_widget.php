<?php
$isCustomerSession = isLoggedIn() && getCurrentRole() === 'customer';
$aiEndpoint = $isCustomerSession
    ? 'index.php?page=customer&action=ai_chat'
    : 'index.php?page=home&action=guest_ai_chat';
?>
<div id="ai-widget-container" class="fixed bottom-5 right-5 z-[55] no-print">
    <!-- Floating Trigger Button -->
    <button type="button" id="kc-ai-toggle" onclick="kcToggleAiWidget()"
        class="group flex items-center gap-2.5 px-4 py-3 rounded-full bg-secondary hover:bg-secondary-dark text-white shadow-2xl shadow-secondary/35 border border-white/20 transition-all hover:scale-105">
        <span class="relative w-7 h-7 rounded-full bg-accent flex items-center justify-center">
            <i data-lucide="bot" class="w-4 h-4 text-white"></i>
            <span class="pulse-dot absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
        </span>
        <span class="text-xs sm:text-sm font-bold tracking-tight">Hỏi KidBot AI</span>
    </button>

    <!-- Chat & Dose Calculator Panel -->
    <div id="kc-ai-panel" class="hidden absolute bottom-16 right-0 w-[340px] sm:w-[385px] bg-white rounded-3xl shadow-2xl border border-dominant-border overflow-hidden flex flex-col" style="max-height: 540px;">
        <div class="bg-gradient-to-r from-secondary to-secondary-soft text-white px-5 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-white/15 flex items-center justify-center">
                    <i data-lucide="sparkles" class="w-5 h-5 text-orange-300"></i>
                </div>
                <div>
                    <div class="font-display font-bold text-sm">KidBot AI Nhi khoa</div>
                    <div class="text-[11px] text-sky-100">Tư vấn triệu chứng &amp; Tính liều hạ sốt</div>
                </div>
            </div>
            <button type="button" onclick="kcToggleAiWidget()" class="p-1.5 rounded-xl hover:bg-white/15 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Tabs -->
        <div class="flex border-b border-dominant-border bg-dominant-bg text-xs font-semibold">
            <button type="button" onclick="kcSwitchAiTab('chat')" id="kc-ai-tab-chat" class="flex-1 py-2.5 text-secondary border-b-2 border-secondary bg-white">Hỏi đáp AI</button>
            <button type="button" onclick="kcSwitchAiTab('dose')" id="kc-ai-tab-dose" class="flex-1 py-2.5 text-slate-500 hover:text-secondary">Tính liều hạ sốt</button>
        </div>

        <!-- Tab 1: AI Chat -->
        <div id="kc-ai-body-chat" class="flex flex-col flex-1 min-h-0">
            <div id="kc-ai-messages" class="p-4 space-y-3 overflow-y-auto flex-1 bg-dominant-bg/50" style="max-height: 295px;">
                <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-3 text-xs text-slate-700 leading-relaxed shadow-sm">
                    <div class="font-bold text-secondary mb-1">KidBot AI xin chào!</div>
                    Ba mẹ cần tư vấn triệu chứng của bé (sốt, ho, tiêu hóa), giờ khám hoặc tính liều thuốc hạ sốt? Hãy nhắn tin ngay bên dưới nhé.
                </div>
            </div>
            <div class="px-3 py-2 flex flex-wrap gap-1.5 border-t border-dominant-border bg-white">
                <?php if ($isCustomerSession): ?>
                    <button type="button" onclick="kcStartAiBooking()" class="px-2.5 py-1 rounded-full bg-accent text-white text-[11px] font-bold hover:bg-accent-hover transition">🤖 Đặt lịch nhanh 6 bước</button>
                <?php endif; ?>
                <button type="button" onclick="kcQuickAi('Bé bị sốt 38.6 độ thì xử lý sao?')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-medium hover:bg-secondary hover:text-white transition">Bé sốt 38.6°C</button>
                <button type="button" onclick="kcQuickAi('Bé ho có đờm khám bác sĩ nào?')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-medium hover:bg-secondary hover:text-white transition">Bé ho khò khè</button>
                <button type="button" onclick="kcQuickAi('Giờ mở cửa của phòng khám?')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-medium hover:bg-secondary hover:text-white transition">Giờ khám</button>
            </div>
            <form id="kc-ai-form" class="p-3 border-t border-dominant-border bg-white flex gap-2">
                <input type="text" id="kc-ai-input" placeholder="Nhập câu hỏi cho KidBot..." class="flex-1 text-xs px-3.5 py-2.5 rounded-xl border border-dominant-border focus:outline-none focus:border-secondary">
                <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white transition flex items-center justify-center">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <!-- Tab 2: Pediatric Fever Dose Calculator -->
        <div id="kc-ai-body-dose" class="hidden p-4 space-y-3 text-xs bg-dominant-bg/40 overflow-y-auto">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Cân nặng hiện tại của bé (kg)</label>
                <input type="number" step="0.5" min="3" max="60" id="kc-dose-weight" value="12" oninput="kcCalcFeverDose()"
                    class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-white font-semibold focus:outline-none focus:border-secondary">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Hoạt chất thuốc hạ sốt</label>
                <select id="kc-dose-drug" onchange="kcCalcFeverDose()"
                    class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-white font-semibold focus:outline-none focus:border-secondary">
                    <option value="para">Paracetamol (Hapacol / Doliprane 24mg/ml) — 15mg/kg</option>
                    <option value="ibu">Ibuprofen Siro (100mg/5ml) — 10mg/kg</option>
                </select>
            </div>
            <div id="kc-dose-result" class="p-3.5 rounded-2xl bg-accent-tealLight border border-teal-200 text-teal-900 space-y-1"></div>
            <p class="text-[11px] text-slate-500 leading-relaxed">* Kết quả tham khảo theo phác đồ Nhi khoa chuẩn. Vui lòng đọc kỹ hướng dẫn bác sĩ và không tự ý vượt quá liều tối đa trong 24h.</p>
        </div>
    </div>
</div>

<script>
function kcToggleAiWidget() {
    const p = document.getElementById('kc-ai-panel');
    p.classList.toggle('hidden');
    if (window.refreshLucideIcons) window.refreshLucideIcons();
    if (!p.classList.contains('hidden')) kcCalcFeverDose();
}
function kcSwitchAiTab(tab) {
    const isChat = tab === 'chat';
    document.getElementById('kc-ai-body-chat').classList.toggle('hidden', !isChat);
    document.getElementById('kc-ai-body-dose').classList.toggle('hidden', isChat);
    document.getElementById('kc-ai-tab-chat').className = isChat ? 'flex-1 py-2.5 text-secondary border-b-2 border-secondary bg-white' : 'flex-1 py-2.5 text-slate-500 hover:text-secondary';
    document.getElementById('kc-ai-tab-dose').className = !isChat ? 'flex-1 py-2.5 text-secondary border-b-2 border-secondary bg-white' : 'flex-1 py-2.5 text-slate-500 hover:text-secondary';
}
function kcCalcFeverDose() {
    const w = Math.max(3, parseFloat(document.getElementById('kc-dose-weight')?.value || '12'));
    const d = document.getElementById('kc-dose-drug')?.value || 'para';
    const box = document.getElementById('kc-dose-result');
    if (!box) return;
    if (d === 'para') {
        const mgMin = Math.round(w * 10);
        const mgStd = Math.round(w * 15);
        const mlSiro = (mgStd / 24).toFixed(1);
        box.innerHTML = `<div class="font-bold text-sm">Liều chuẩn: ${mgMin} – ${mgStd} mg / lần</div>
            <div>• Quy đổi Siro 2.4% (24mg/ml): <strong>~${mlSiro} ml/lần</strong></div>
            <div>• Hoặc Hapacol 150mg: <strong>${(mgStd / 150).toFixed(1)} gói</strong></div>
            <div class="text-[11px] pt-1">Khoảng cách: mỗi 4–6 giờ khi sốt ≥ 38.5°C (tối đa 4–5 lần/ngày).</div>`;
    } else {
        const mg = Math.round(w * 10);
        const ml = (mg / 20).toFixed(1);
        box.innerHTML = `<div class="font-bold text-sm">Liều chuẩn Ibuprofen: ~${mg} mg / lần</div>
            <div>• Quy đổi Siro 100mg/5ml: <strong>${ml} ml/lần</strong></div>
            <div class="text-[11px] pt-1">Khoảng cách: mỗi 6–8 giờ, uống sau ăn; tránh dùng khi nghi sốt xuất huyết.</div>`;
    }
}
function kcQuickAi(text) {
    document.getElementById('kc-ai-input').value = text;
    document.getElementById('kc-ai-form').dispatchEvent(new Event('submit', { cancelable: true }));
}
async function kcStartAiBooking() {
    const msgs = document.getElementById('kc-ai-messages');
    if (!msgs) return;
    try {
        const res = await kcPost('index.php?page=customer&action=ai_booking_start', {});
        const replyHtml = escapeHtml(res.reply || '').replace(/\n/g, '<br>');
        msgs.insertAdjacentHTML('beforeend', `<div class="bg-white border border-accent/40 rounded-2xl rounded-tl-none p-3 text-xs text-slate-700 leading-relaxed shadow-sm">${replyHtml}</div>`);
    } catch (err) {
        msgs.insertAdjacentHTML('beforeend', `<div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-3 text-xs">${escapeHtml(err.message)}</div>`);
    }
    msgs.scrollTop = msgs.scrollHeight;
}
function kcAppendBotReply(msgs, res) {
    const replyHtml = escapeHtml(res.reply || '').replace(/\n/g, '<br>');
    let actionsHtml = '';
    if (Array.isArray(res.actions) && res.actions.length) {
        actionsHtml = '<div class="flex flex-wrap gap-1.5 mt-2 pt-2 border-t border-dominant-border">' + res.actions.map((act) => {
            if (act.trigger === 'ai_booking_start') {
                return `<button type="button" onclick="kcStartAiBooking()" class="px-2.5 py-1 rounded-full bg-accent text-white text-[11px] font-bold hover:bg-accent-hover transition">${escapeHtml(act.label || 'Để AI đặt lịch giúp')}</button>`;
            }
            if (act.url) {
                return `<a href="${escapeHtml(act.url)}" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-bold hover:bg-secondary hover:text-white transition">${escapeHtml(act.label || 'Mở')}</a>`;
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
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        msgs.insertAdjacentHTML('beforeend', `<div class="flex justify-end"><div class="bg-secondary text-white rounded-2xl rounded-tr-none px-3.5 py-2 text-xs max-w-[85%]">${escapeHtml(text)}</div></div>`);
        msgs.scrollTop = msgs.scrollHeight;
        try {
            const res = await kcPost('<?= $aiEndpoint ?>', { message: text });
            kcAppendBotReply(msgs, res);
        } catch (err) {
            msgs.insertAdjacentHTML('beforeend', `<div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-3 text-xs">${escapeHtml(err.message)}</div>`);
        }
        msgs.scrollTop = msgs.scrollHeight;
    });
});
</script>
