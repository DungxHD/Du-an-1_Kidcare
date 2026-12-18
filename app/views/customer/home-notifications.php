<?php
$danh_sach_thong_bao = $danh_sach_thong_bao ?? [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Thông báo & Nhắc hẹn — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-2">
                <a href="index.php?page=customer&action=tai_khoan&tab=dat_lich" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Cổng Phụ huynh
                </a>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Thông Báo &amp; Nhắc Hẹn</h1>
                <p class="text-xs sm:text-sm text-slate-500">Cập nhật lịch hẹn, kết quả khám, nhắc lịch tái khám và hóa đơn viện phí.</p>
            </div>
            <button type="button" onclick="kcDanhDauDocTatCa()" class="px-4 py-2 rounded-xl border border-dominant-border bg-white text-xs font-bold text-secondary hover:bg-secondary-light transition cursor-pointer">
                Đánh dấu tất cả đã đọc
            </button>
        </div>

        <div class="space-y-3">
            <?php if (empty($danh_sach_thong_bao)): ?>
                <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có thông báo nào.</div>
            <?php else: foreach ($danh_sach_thong_bao as $tb): ?>
                <div class="bg-white rounded-3xl p-5 border <?= empty($tb['da_doc']) ? 'border-secondary shadow-sm' : 'border-dominant-border opacity-80' ?> flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl <?= empty($tb['da_doc']) ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-500' ?> flex items-center justify-center shrink-0">
                            <i data-lucide="<?= htmlspecialchars($tb['bieu_tuong'] ?? 'bell') ?>" class="w-5 h-5"></i>
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($tb['tieu_de']) ?></span>
                                <?php if (empty($tb['da_doc'])): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold">Mới</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed"><?= htmlspecialchars($tb['noi_dung']) ?></p>
                            <div class="text-[11px] text-slate-400"><?= htmlspecialchars($tb['thoi_gian']) ?> · Kênh <?= htmlspecialchars($tb['kenh_gui']) ?></div>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2 shrink-0">
                        <?php if (!empty($tb['duong_dan'])): ?>
                            <a href="<?= htmlspecialchars($tb['duong_dan']) ?>" class="text-xs font-bold text-secondary hover:underline"><?= htmlspecialchars($tb['nhan_hanh_dong'] ?? 'Xem') ?></a>
                        <?php endif; ?>
                        <?php if (empty($tb['da_doc'])): ?>
                            <button type="button" onclick="kcDanhDauDocMot(<?= (int)$tb['ma_thong_bao'] ?>)" class="text-[11px] text-slate-500 hover:text-secondary cursor-pointer">Đánh dấu đã đọc</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    async function kcDanhDauDocMot(maThongBao) {
        try {
            await kcPost('index.php?page=customer&action=danh_dau_da_doc_thong_bao', { ma_thong_bao: maThongBao });
            location.reload();
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }
    async function kcDanhDauDocTatCa() {
        try {
            await kcPost('index.php?page=customer&action=danh_dau_da_doc_tat_ca_thong_bao', {});
            location.reload();
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }
    </script>
</body>
</html>
