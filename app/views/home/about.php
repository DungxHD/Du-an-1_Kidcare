<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Giới thiệu — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1">
        <section class="bg-gradient-to-br from-secondary to-secondary-soft text-white py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/15 text-xs font-bold">
                        <i data-lucide="award" class="w-4 h-4 text-orange-300"></i>
                        <span>Hệ thống Phòng khám Nhi khoa Thông minh 4.0</span>
                    </span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-[1.35]">
                        Về Phòng Khám Chuyên Khoa Nhi KidCare
                    </h1>
                    <p class="text-sky-100 text-sm sm:text-base leading-relaxed max-w-2xl">
                        KidCare được xây dựng với sứ mệnh mang lại trải nghiệm khám chữa bệnh nhẹ nhàng, minh bạch và chuẩn y khoa cho trẻ em Việt Nam — kết hợp đội ngũ Bác sĩ Nhi khoa đầu ngành cùng nền tảng công nghệ AI &amp; Sổ Y bạ điện tử.
                    </p>
                </div>
                <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-orange-300"><?= (int)($stats['total_doctors'] ?? 4) ?>+</div>
                        <div class="text-xs text-sky-100 mt-1">Bác sĩ Chuyên khoa I &amp; II</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-white">15 phút</div>
                        <div class="text-xs text-sky-100 mt-1">Thời gian chờ trung bình</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-emerald-300">100%</div>
                        <div class="text-xs text-sky-100 mt-1">Bệnh án &amp; Đơn thuốc số hóa</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-5 border border-white/20">
                        <div class="font-display font-extrabold text-3xl text-orange-300">4.9/5</div>
                        <div class="text-xs text-sky-100 mt-1">Điểm hài lòng từ phụ huynh</div>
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
                    <h2 class="font-display font-bold text-lg text-secondary">Tận Tâm &amp; Thân Thiện Với Bé</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">Không gian khám bệnh ấm áp, giảm lo âu cho trẻ nhỏ. Quy trình tiếp đón chỉ cần đọc SĐT, không xếp hàng dài chờ đợi.</p>
                </div>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm kc-smooth-card space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-accent-light text-accent flex items-center justify-center">
                        <i data-lucide="cpu" class="w-6 h-6"></i>
                    </div>
                    <h2 class="font-display font-bold text-lg text-secondary">Công Nghệ Smart Dosing &amp; AI</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">Tính liều thuốc tự động theo cân nặng thực tế của từng bé, cảnh báo dị ứng thuốc và hỗ trợ Trợ lý KidBot AI 24/7.</p>
                </div>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm kc-smooth-card space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-teal-50 text-accent-teal flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <h2 class="font-display font-bold text-lg text-secondary">Minh Bạch Chi Phí &amp; Dược FEFO</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">Bảng giá niêm yết rõ ràng, thanh toán VietQR 0đ phí và cấp phát thuốc chuẩn FEFO kiểm soát hạn dùng nghiêm ngặt.</p>
                </div>
            </div>

            <div class="bg-white rounded-3xl p-8 border border-dominant-border shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-accent">Sẵn sàng trải nghiệm</div>
                    <h3 class="font-display font-extrabold text-2xl text-secondary">Đặt lịch khám cho bé chỉ trong 30 giây</h3>
                    <p class="text-sm text-slate-600">Chọn bác sĩ, khung giờ phù hợp và theo dõi toàn bộ hồ sơ sức khỏe trực tuyến.</p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="index.php?page=home&action=doctors" class="px-5 py-3 rounded-2xl border border-dominant-border hover:border-secondary text-secondary font-bold text-sm transition">Xem đội ngũ Bác sĩ</a>
                    <a href="index.php#booking" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg transition">Đặt lịch ngay</a>
                </div>
            </div>
        </section>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
