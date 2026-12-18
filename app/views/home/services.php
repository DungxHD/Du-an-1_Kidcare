<?php
$danh_sach_dich_vu = $danh_sach_dich_vu ?? [];
$cau_hinh_phong_kham = $cau_hinh_phong_kham ?? ClinicService::getSettings();
$cac_nhom_dich_vu = array_values(array_unique(array_map(static fn(array $dv): string => (string)($dv['category'] ?? 'Khác'), $danh_sach_dich_vu)));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Dịch vụ & Bảng giá — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Chuyên khoa &amp; Cận lâm sàng</span>
                <h1 class="font-display font-extrabold text-3xl text-secondary mt-1">Dịch Vụ Y Khoa &amp; Bảng Giá Niêm Yết</h1>
                <p class="text-sm text-slate-600 mt-1">Bảng giá khám và dịch vụ cận lâm sàng niêm yết rõ ràng, minh bạch.</p>
            </div>
            <a href="<?= (isLoggedIn() && getCurrentRole() === 'customer') ? 'index.php?page=customer&action=dat_lich' : 'index.php#booking' ?>" class="px-5 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-md transition inline-flex items-center gap-2 shrink-0">
                <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch khám ngay
            </a>
        </div>

        <div class="flex flex-wrap gap-2" id="srv-filter-bar">
            <button type="button" onclick="kcLocDichVu('tat_ca', this)" class="srv-tab px-4 py-2 rounded-xl text-xs font-bold bg-secondary text-white transition cursor-pointer">Tất cả (<?= count($danh_sach_dich_vu) ?>)</button>
            <?php foreach ($cac_nhom_dich_vu as $nhom): ?>
                <button type="button" onclick="kcLocDichVu('<?= htmlspecialchars($nhom, ENT_QUOTES) ?>', this)" class="srv-tab px-4 py-2 rounded-xl text-xs font-bold bg-white border border-dominant-border text-slate-600 hover:border-secondary hover:text-secondary transition cursor-pointer">
                    <?= htmlspecialchars($nhom) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5" id="srv-grid">
            <?php foreach ($danh_sach_dich_vu as $dich_vu): ?>
                <div class="srv-card kc-smooth-card bg-white rounded-3xl p-6 border border-dominant-border shadow-sm hover:shadow-md hover:border-secondary/40 flex flex-col justify-between gap-4" data-category="<?= htmlspecialchars($dich_vu['category'] ?? 'Khác') ?>">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                            <i data-lucide="stethoscope" class="w-5 h-5"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-semibold text-slate-600">
                            <?= htmlspecialchars($dich_vu['category'] ?? 'Khám Nhi') ?>
                        </span>
                    </div>
                    <div>
                        <h2 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($dich_vu['name']) ?></h2>
                        <div class="text-xs text-slate-500 mt-1.5 flex items-center gap-1.5">
                            <i data-lucide="door-open" class="w-3.5 h-3.5"></i>
                            Phòng thực hiện: <strong class="text-slate-700"><?= htmlspecialchars($dich_vu['room'] ?? 'PK101') ?></strong>
                        </div>
                        <?php if (!empty($dich_vu['description'])): ?>
                            <p class="text-xs text-slate-500 mt-2 leading-relaxed"><?= htmlspecialchars($dich_vu['description']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="pt-3 border-t border-dominant-border flex items-center justify-between">
                        <div>
                            <div class="text-[11px] text-slate-400">Chi phí niêm yết</div>
                            <div class="font-display font-extrabold text-lg text-accent"><?= formatMoney($dich_vu['price'] ?? 0) ?></div>
                        </div>
                        <a href="<?= (isLoggedIn() && getCurrentRole() === 'customer') ? 'index.php?page=customer&action=dat_lich' : 'index.php#booking' ?>" class="px-3.5 py-2 rounded-xl bg-secondary-light hover:bg-secondary text-secondary hover:text-white text-xs font-bold transition">Đặt lịch</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    function kcLocDichVu(nhom, nut) {
        document.querySelectorAll('.srv-tab').forEach(b => {
            b.className = 'srv-tab px-4 py-2 rounded-xl text-xs font-bold bg-white border border-dominant-border text-slate-600 hover:border-secondary hover:text-secondary transition cursor-pointer';
        });
        nut.className = 'srv-tab px-4 py-2 rounded-xl text-xs font-bold bg-secondary text-white transition cursor-pointer';
        document.querySelectorAll('.srv-card').forEach(card => {
            card.style.display = (nhom === 'tat_ca' || card.dataset.category === nhom) ? '' : 'none';
        });
    }
    </script>
</body>
</html>
