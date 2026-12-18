<?php
$phu_huynh = $phu_huynh ?? [];
$lich_su_tro_ly_ao = $lich_su_tro_ly_ao ?? [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Trợ lý Nhi khoa KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 grid lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-8 bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden flex flex-col" style="height: 620px;">
            <div class="bg-secondary text-white px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-accent flex items-center justify-center"><i data-lucide="bot" class="w-5 h-5"></i></div>
                    <div>
                        <h1 class="font-display font-bold text-base">Trợ Lý Sức Khỏe KidCare</h1>
                        <div class="text-xs text-sky-200">Hỏi đáp triệu chứng thường gặp và giờ làm việc</div>
                    </div>
                </div>
                <button type="button" onclick="kcXoaHoiThoaiAi()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold transition cursor-pointer">Xóa hội thoại</button>
            </div>

            <div id="full-ai-messages" class="flex-1 p-5 space-y-3 overflow-y-auto bg-dominant-bg/50">
                <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-700 leading-relaxed shadow-sm max-w-[85%]">
                    <div class="font-bold text-secondary mb-1">Chào phụ huynh <?= htmlspecialchars($phu_huynh['ho_va_ten'] ?? '') ?>!</div>
                    Ba mẹ có thể nhắn tin hỏi về triệu chứng của bé (sốt, ho, tiêu hóa) hoặc giờ mở cửa của phòng khám nhé.
                </div>
                <?php foreach ($lich_su_tro_ly_ao as $tin): ?>
                    <?php if (($tin['role'] ?? '') === 'user'): ?>
                        <div class="flex justify-end"><div class="bg-secondary text-white rounded-2xl rounded-tr-none px-4 py-2.5 text-xs sm:text-sm max-w-[85%]"><?= nl2br(htmlspecialchars($tin['message'])) ?></div></div>
                    <?php else: ?>
                        <div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-700 leading-relaxed shadow-sm max-w-[85%]"><?= nl2br(htmlspecialchars($tin['message'])) ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="px-4 py-2.5 border-t border-dominant-border bg-white flex flex-wrap gap-2">
                <button type="button" onclick="kcHoiNhanhAi('Bé bị sốt 38.8 độ thì chăm sóc tại nhà thế nào?')" class="px-3.5 py-1.5 rounded-full bg-secondary-light text-secondary text-xs font-semibold hover:bg-secondary hover:text-white transition cursor-pointer">Bé sốt 38.8°C</button>
                <button type="button" onclick="kcHoiNhanhAi('Bé ho nhiều và khò khè nên khám chuyên khoa nào?')" class="px-3.5 py-1.5 rounded-full bg-secondary-light text-secondary text-xs font-semibold hover:bg-secondary hover:text-white transition cursor-pointer">Bé ho khò khè</button>
                <button type="button" onclick="kcHoiNhanhAi('Giờ làm việc các ca trong ngày của phòng khám?')" class="px-3.5 py-1.5 rounded-full bg-secondary-light text-secondary text-xs font-semibold hover:bg-secondary hover:text-white transition cursor-pointer">Giờ làm việc</button>
            </div>

            <form id="full-ai-form" class="p-4 border-t border-dominant-border bg-white flex gap-2.5">
                <input type="text" id="full-ai-input" placeholder="Nhập câu hỏi hoặc triệu chứng của bé..." required
                    class="flex-1 px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                <button type="submit" class="px-5 py-3 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="send" class="w-4 h-4"></i> Gửi
                </button>
            </form>
        </section>

        <aside class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <h2 class="font-display font-bold text-base text-secondary flex items-center gap-2"><i data-lucide="shield-alert" class="w-5 h-5 text-red-500"></i> Dấu Hiệu Cần Khám Ngay</h2>
                <ul class="text-xs text-slate-600 space-y-2 list-disc pl-4 leading-relaxed">
                    <li>Sốt cao ≥ 39°C không hạ hoặc kéo dài trên 48 giờ.</li>
                    <li>Thở nhanh, khò khè, rút lõm lồng ngực, SpO2 &lt; 95%.</li>
                    <li>Trẻ li bì, bỏ bú/bỏ ăn, co giật hoặc phát ban xuất huyết.</li>
                    <li>Nôn ói liên tục, tiêu chảy mất nước nặng.</li>
                </ul>
                <a href="index.php?page=customer&action=dat_lich" class="block text-center py-2.5 rounded-xl bg-accent text-white font-bold text-xs hover:bg-accent-hover transition">Đặt lịch khám trực tuyến</a>
            </div>
        </aside>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>

    <script>
    const aiBox = document.getElementById('full-ai-messages');
    aiBox.scrollTop = aiBox.scrollHeight;
    function kcThemTinNhanAi(vaiTro, noiDung) {
        const html = escapeHtml(noiDung).replace(/\n/g, '<br>');
        if (vaiTro === 'user') {
            aiBox.insertAdjacentHTML('beforeend', `<div class="flex justify-end"><div class="bg-secondary text-white rounded-2xl rounded-tr-none px-4 py-2.5 text-xs sm:text-sm max-w-[85%]">${html}</div></div>`);
        } else {
            aiBox.insertAdjacentHTML('beforeend', `<div class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-700 leading-relaxed shadow-sm max-w-[85%]">${html}</div>`);
        }
        aiBox.scrollTop = aiBox.scrollHeight;
    }
    function kcHoiNhanhAi(cauHoi) {
        document.getElementById('full-ai-input').value = cauHoi;
        document.getElementById('full-ai-form').dispatchEvent(new Event('submit', { cancelable: true }));
    }
    async function kcXoaHoiThoaiAi() {
        try {
            await kcPost('index.php?page=customer&action=xoa_lich_su_tro_ly_ao', {});
            location.reload();
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }
    document.getElementById('full-ai-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        if (btn && btn.disabled) return;
        const inp = document.getElementById('full-ai-input');
        const noiDung = inp.value.trim();
        if (!noiDung) return;
        inp.value = '';
        kcThemTinNhanAi('user', noiDung);
        const typingId = 'full-ai-typing-' + Date.now();
        aiBox.insertAdjacentHTML('beforeend', `<div id="${typingId}" class="bg-white border border-dominant-border rounded-2xl rounded-tl-none p-4 text-xs sm:text-sm text-slate-400 italic shadow-sm max-w-[85%]">Đang trả lời...</div>`);
        aiBox.scrollTop = aiBox.scrollHeight;
        if (btn) btn.disabled = true;
        try {
            const res = await kcPost('index.php?page=customer&action=gui_tin_nhan_tro_ly_ao', { noi_dung: noiDung });
            document.getElementById(typingId)?.remove();
            kcThemTinNhanAi('bot', res.cau_tra_loi || res.reply || '');
        } catch (err) {
            document.getElementById(typingId)?.remove();
            showToast('Lỗi', err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    });
    </script>
</body>
</html>
