<?php
$cau_hinh_phong_kham = $cau_hinh_phong_kham ?? ClinicService::getSettings();
$tong_dai = (string)($cau_hinh_phong_kham['phone'] ?? '1900 8668');
$tong_dai_lien_ket = preg_replace('/[^0-9\+]/', '', $tong_dai) ?: '19008668';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Liên hệ — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <div class="text-center space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider text-accent">Tổng đài hỗ trợ phụ huynh</span>
            <h1 class="font-display font-extrabold text-3xl text-secondary">Liên Hệ Phòng Khám KidCare</h1>
            <p class="text-sm text-slate-600 max-w-xl mx-auto">
                Để được hỗ trợ nhanh nhất về đặt lịch khám, tái khám hoặc xác minh tài khoản, phụ huynh vui lòng gọi trực tiếp tổng đài hoặc đến quầy Lễ tân phòng khám.
            </p>
        </div>

        <div class="bg-gradient-to-br from-secondary to-secondary-soft text-white rounded-3xl p-8 shadow-xl text-center space-y-4">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-white/15 flex items-center justify-center">
                <i data-lucide="phone-call" class="w-7 h-7 text-orange-300"></i>
            </div>
            <div class="text-xs font-bold uppercase tracking-widest text-sky-100">Số Tổng Đài Hỗ Trợ Trực Tiếp</div>
            <div class="font-display font-extrabold text-4xl sm:text-5xl tracking-tight text-white"><?= htmlspecialchars($tong_dai) ?></div>
            <div class="pt-2">
                <a href="tel:<?= htmlspecialchars($tong_dai_lien_ket) ?>" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg transition">
                    <i data-lucide="phone" class="w-4 h-4"></i> Gọi tổng đài ngay
                </a>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                        <i data-lucide="map-pin" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-400 uppercase">Địa chỉ phòng khám</div>
                        <div class="text-sm font-bold text-slate-900 mt-1"><?= htmlspecialchars($cau_hinh_phong_kham['address'] ?? 'Phan Đình Phùng, Thái Nguyên') ?></div>
                    </div>
                </div>
                <div class="flex items-start gap-3.5 pt-3 border-t border-dominant-border">
                    <div class="w-10 h-10 rounded-2xl bg-teal-50 text-accent-teal flex items-center justify-center shrink-0">
                        <i data-lucide="mail" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-400 uppercase">Email phòng khám</div>
                        <div class="text-sm font-bold text-slate-900 mt-1"><?= htmlspecialchars($cau_hinh_phong_kham['email'] ?? 'cskh@kidcare.vn') ?></div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-accent-light text-accent flex items-center justify-center shrink-0">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                    <div class="text-xs font-bold text-slate-400 uppercase">Giờ làm việc (3 ca mỗi ngày)</div>
                </div>
                <div class="space-y-2 text-sm text-slate-700 pt-1">
                    <div class="flex justify-between p-2.5 rounded-xl bg-dominant-bg"><span>Ca sáng</span><strong><?= htmlspecialchars($cau_hinh_phong_kham['morning_hours'] ?? '08:00 - 11:00') ?></strong></div>
                    <div class="flex justify-between p-2.5 rounded-xl bg-dominant-bg"><span>Ca chiều</span><strong><?= htmlspecialchars($cau_hinh_phong_kham['afternoon_hours'] ?? '14:00 - 17:00') ?></strong></div>
                    <div class="flex justify-between p-2.5 rounded-xl bg-dominant-bg"><span>Ca tối</span><strong><?= htmlspecialchars($cau_hinh_phong_kham['evening_hours'] ?? '18:00 - 20:00') ?></strong></div>
                </div>
            </div>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
