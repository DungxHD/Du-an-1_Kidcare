<?php
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$cau_hinh_phong_kham = $cau_hinh_phong_kham ?? ClinicService::getSettings();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Đội ngũ Bác sĩ — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Chuyên khoa Nhi KidCare</span>
                <h1 class="font-display font-extrabold text-3xl text-secondary mt-1">Đội Ngũ Bác Sĩ Chuyên Khoa</h1>
                <p class="text-sm text-slate-600 mt-1">Thông tin chuyên khoa, buồng khám và phí khám niêm yết của từng bác sĩ tại phòng khám.</p>
            </div>
            <a href="<?= (isLoggedIn() && getCurrentRole() === 'customer') ? 'index.php?page=customer&action=dat_lich' : 'index.php#booking' ?>" class="px-5 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-md transition inline-flex items-center gap-2 shrink-0">
                <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch chọn bác sĩ
            </a>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php
            $anh_bac_si = [
                'public/images/doctors/doctor1.webp',
                'public/images/doctors/doctor2.jpg',
                'public/images/doctors/doctor3.avif',
                'public/images/doctors/doctor4.jpg',
            ];
            foreach ($danh_sach_bac_si as $chi_so => $bac_si):
                $hinh_anh = $anh_bac_si[$chi_so % count($anh_bac_si)];
            ?>
                <div class="kc-smooth-card bg-white rounded-3xl overflow-hidden border border-dominant-border shadow-sm hover:shadow-md flex flex-col justify-between gap-5">
                    <div class="space-y-4">
                        <img src="<?= $hinh_anh ?>" alt="<?= htmlspecialchars($bac_si['name']) ?>" class="w-full h-72 sm:h-80 object-cover object-top">
                        <div class="px-6 space-y-1">
                            <h2 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($bac_si['name']) ?></h2>
                            <div class="text-xs font-semibold text-secondary"><?= htmlspecialchars($bac_si['specialty'] ?? 'Chuyên khoa Nhi') ?></div>
                        </div>

                        <div class="mx-6 space-y-2 text-xs text-slate-600 bg-dominant-bg rounded-2xl p-4 border border-dominant-border">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Buồng khám:</span>
                                <strong class="text-slate-800"><?= htmlspecialchars($bac_si['current_room'] ?? 'PK101') ?></strong>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Phí khám niêm yết:</span>
                                <strong class="text-accent"><?= formatMoney($bac_si['price'] ?? 200000) ?></strong>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Lịch trực:</span>
                                <strong class="text-slate-800 text-right"><?= htmlspecialchars($bac_si['work_days'] ?? 'Thứ 2 - Thứ 7') ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 px-6 pb-6">
                        <a href="<?= (isLoggedIn() && getCurrentRole() === 'customer') ? ('index.php?page=customer&action=dat_lich&ma_bac_si=' . (int)$bac_si['id']) : 'index.php#booking' ?>" class="flex-1 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold text-center transition">
                            Đặt lịch với Bác sĩ
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
