<?php
$thong_ke = $thong_ke ?? ClinicService::getDashboardStats();
$cau_hinh_phong_kham = $cau_hinh_phong_kham ?? ClinicService::getSettings();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Giới thiệu — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1">
        <section class="bg-gradient-to-br from-secondary to-secondary-soft text-white py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/15 text-xs font-bold">
                        <i data-lucide="award" class="w-4 h-4 text-orange-300"></i>
                        <span>Phòng khám Chuyên khoa Nhi KidCare</span>
                    </span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-[1.35]">
                        Về Phòng Khám Chuyên Khoa Nhi KidCare
                    </h1>
                    <p class="text-sky-100 text-sm sm:text-base leading-relaxed max-w-2xl">
                        KidCare hướng đến trải nghiệm thăm khám nhi khoa nhẹ nhàng, rõ ràng và chuẩn y khoa — kết nối đội ngũ bác sĩ chuyên khoa với bệnh án điện tử và tra cứu hóa đơn minh bạch cho phụ huynh.
                    </p>
                </div>
                <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-orange-300"><?= (int)($thong_ke['total_doctors'] ?? 4) ?></div>
                        <div class="text-xs text-sky-100 mt-1">Bác sĩ Chuyên khoa Nhi</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-white">3 ca/ngày</div>
                        <div class="text-xs text-sky-100 mt-1">Sáng · Chiều · Tối linh hoạt</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-emerald-300">100%</div>
                        <div class="text-xs text-sky-100 mt-1">Bệnh án &amp; Đơn thuốc số hóa</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-orange-300">VietQR</div>
                        <div class="text-xs text-sky-100 mt-1">Thanh toán nhanh chóng, minh bạch</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm kc-smooth-card space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center">
                        <i data-lucide="heart-handshake" class="w-6 h-6"></i>
                    </div>
                    <h2 class="font-display font-bold text-lg text-secondary">Thăm Khám Thân Thiện Với Bé</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">Quy trình tiếp đón gọn nhẹ, phụ huynh đặt lịch trước theo khung giờ và chỉ cần đọc tên bé cùng số điện thoại tại quầy Lễ tân.</p>
                </div>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm kc-smooth-card space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-accent-light text-accent flex items-center justify-center">
                        <i data-lucide="file-text" class="w-6 h-6"></i>
                    </div>
                    <h2 class="font-display font-bold text-lg text-secondary">Bệnh Án &amp; Đơn Thuốc Rõ Ràng</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">Lưu trữ đầy đủ chỉ số sức khỏe lúc khám, kết quả xét nghiệm, đơn thuốc và lịch hẹn tái khám ngay trên tài khoản phụ huynh.</p>
                </div>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm kc-smooth-card space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-teal-50 text-accent-teal flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <h2 class="font-display font-bold text-lg text-secondary">Minh Bạch Chi Phí Viện Phí</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">Bảng giá khám và cận lâm sàng niêm yết công khai; hóa đơn tách bạch tiền khám, tiền dịch vụ và tiền thuốc kèm mã chuyển khoản VietQR.</p>
                </div>
            </div>

            <div class="bg-white rounded-3xl p-8 border border-dominant-border shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-accent">Đặt lịch trực tuyến</div>
                    <h3 class="font-display font-extrabold text-2xl text-secondary">Chủ động chọn ngày và khung giờ khám cho bé</h3>
                    <p class="text-sm text-slate-600">Xem đội ngũ bác sĩ chuyên khoa hoặc đặt lịch khám nhanh ngay hôm nay.</p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="index.php?page=home&action=bac_si" class="px-5 py-3 rounded-2xl border border-dominant-border hover:border-secondary text-secondary font-bold text-sm transition">Xem đội ngũ Bác sĩ</a>
                    <a href="index.php#booking" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg transition">Đặt lịch ngay</a>
                </div>
            </div>
        </section>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
