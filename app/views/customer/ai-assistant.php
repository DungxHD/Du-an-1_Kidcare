<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title>Trợ lý Nhi khoa KiddieBot AI — KiddieCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 grid lg:grid-cols-12 gap-6 items-start">
        <!-- Main Chat Area -->
        <section class="lg:col-span-8 bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden flex flex-col" style="height: 620px;">
            <div class="bg-secondary text-white px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-accent flex items-center justify-center"><i data-lucide="bot" class="w-5 h-5"></i></div>
                    <div>
                        <h1 class="font-display font-bold text-base">KiddieBot AI — Trợ Lý Sức Khỏe Nhi Khoa</h1>
                        <div class="text-xs text-sky-200">Hội thoại được lưu đồng bộ vào CSDL &amp; hỗ trợ Đặt lịch thông minh</div>
                    </div>
                </div>
                <button type="button" onclick="kcClearFullAi()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold transition">Xóa hội thoại</button>
            </div>

            <div id="full-ai-messages" class="flex-1 p-5 space-y-3 overflow-y-auto bg-dominant-bg/50">
                <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-700 leading-relaxed shadow-sm max-w-[85%]">
                    <div class="font-bold text-secondary mb-1">Chào ba mẹ <?= htmlspecialchars($parent['name'] ?? '') ?>!</div>
                    Em là Trợ lý AI của KiddieCare. Ba mẹ có thể hỏi về triệu chứng của bé, giờ khám, hoặc nhấn nút <strong>"Để AI đặt lịch giúp"</strong> để em hướng dẫn đặt lịch từng bước nhé.
                </div>
                <?php foreach ($chatHistory ?? [] as $h): ?>
                    <?php if (($h['role'] ?? '') === 'user'): ?>
                        <div class="flex justify-end"><div class="bg-secondary text-white rounded-2xl rounded-tr-none px-4 py-2.5 text-xs sm:text-sm max-w-[85%]"><?= nl2br(htmlspecialchars($h['message'])) ?></div></div>
                    <?php else: ?>
                        <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-700 leading-relaxed shadow-sm max-w-[85%]"><?= nl2br(htmlspecialchars($h['message'])) ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="px-4 py-2.5 border-t border-dominant-border bg-white flex flex-wrap gap-2">
                <button type="button" onclick="kcStartAiBooking()" class="px-3.5 py-1.5 rounded-full bg-accent text-white text-xs font-bold hover:bg-accent-hover transition flex items-center gap-1.5">
                    <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i> Để AI đặt lịch giúp
                </button>
                <button type="button" onclick="kcFullAiQuick('Bé bị sốt 38.8 độ thì chăm sóc tại nhà thế nào?')" class="px-3 py-1.5 rounded-full bg-secondary-light text-secondary text-xs font-semibold hover:bg-secondary hover:text-white transition">Bé sốt 38.8°C</button>
                <button type="button" onclick="kcFullAiQuick('Bé ho nhiều và khò khè khám ai?')" class="px-3 py-1.5 rounded-full bg-secondary-light text-secondary text-xs font-semibold hover:bg-secondary hover:text-white transition">Bé ho khò khè</button>
            </div>

            <form id="full-ai-form" class="p-4 border-t border-dominant-border bg-white flex gap-2.5">
                <input type="text" id="full-ai-input" placeholder="Nhập câu hỏi hoặc triệu chứng của bé..." required
                    class="flex-1 px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                <button type="submit" class="px-5 py-3 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition flex items-center gap-1.5">
                    <i data-lucide="send" class="w-4 h-4"></i> Gửi
                </button>
            </form>
        </section>

        <!-- Right Quick Safety Guide -->
        <aside class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <h2 class="font-display font-bold text-base text-secondary flex items-center gap-2"><i data-lucide="shield-alert" class="w-5 h-5 text-red-500"></i> Dấu Hiệu Cần Khám Ngay</h2>
                <ul class="text-xs text-slate-600 space-y-2 list-disc pl-4 leading-relaxed">
                    <li>Sốt cao ≥ 39°C không hạ hoặc kéo dài > 48 giờ.</li>
                    <li>Thở nhanh, khò khè, rút lõm lồng ngực, SpO2 &lt; 95%.</li>
                    <li>Trẻ li bì, bỏ bú/bỏ ăn, co giật hoặc phát ban xuất huyết.</li>
                    <li>Nôn ói liên tục, tiêu chảy mất nước nặng.</li>
                </ul>
                <a href="index.php?page=customer&action=booking" class="block text-center py-2.5 rounded-xl bg-accent text-white font-bold text-xs hover:bg-accent-hover transition">Đặt lịch khám ưu tiên</a>
            </div>
        </aside>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>

    <script>
    const aiBox = document.getElementById('full-ai-messages');
    aiBox.scrollTop = aiBox.scrollHeight;
    function kcAppendAiBubble(role, text) {
        const html = escapeHtml(text).replace(/\n/g, '<br>');
        if (role === 'user') {
            aiBox.insertAdjacentHTML('beforeend', `<div class="flex justify-end"><div class="bg-secondary text-white rounded-2xl rounded-tr-none px-4 py-2.5 text-xs sm:text-sm max-w-[85%]">${html}</div></div>`);
        } else {
            aiBox.insertAdjacentHTML('beforeend', `<div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-700 leading-relaxed shadow-sm max-w-[85%]">${html}</div>`);
        }
        aiBox.scrollTop = aiBox.scrollHeight;
    }
    async function kcStartAiBooking() {
        try {
            const res = await kcPost('index.php?page=customer&action=ai_booking_start', {});
            kcAppendAiBubble('bot', res.reply);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }
    function kcFullAiQuick(txt) {
        document.getElementById('full-ai-input').value = txt;
        document.getElementById('full-ai-form').dispatchEvent(new Event('submit', { cancelable: true }));
    }
    async function kcClearFullAi() {
        await kcPost('index.php?page=customer&action=ai_chat_clear', {});
        location.reload();
    }
    document.getElementById('full-ai-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('full-ai-input');
        const msg = inp.value.trim();
        if (!msg) return;
        inp.value = '';
        kcAppendAiBubble('user', msg);
        try {
            const res = await kcPost('index.php?page=customer&action=ai_chat', { message: msg });
            kcAppendAiBubble('bot', res.reply);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    </script>
</body>
</html>
