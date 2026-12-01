<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'KiddieCare — Phòng Khám Chuyên Khoa Nhi Thông Minh') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1">
        <!-- Hero Section -->
        <section class="relative overflow-hidden bg-gradient-to-br from-dominant-bg via-white to-secondary-light border-b border-dominant-border">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20 grid lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-accent-light text-accent font-bold text-xs border border-orange-200">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                        <span>Phòng Khám Nhi Khoa Thông Minh 4.0 · Chuẩn Y Khoa</span>
                    </div>
                    <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-secondary leading-[1.15] tracking-tight">
                        Chăm Sóc Trọn Vẹn <span class="text-accent">Sức Khỏe Bé Yêu</span> Với Công Nghệ Y Tế Hiện Đại
                    </h1>
                    <p class="text-slate-600 text-base sm:text-lg leading-relaxed max-w-2xl">
                        Đặt lịch chọn bác sĩ trong 30 giây, không cần mã QR check-in rườm rà — chỉ đọc số điện thoại tại quầy. Kết nối liên thông từ Tiếp đón, Buồng khám, Cận lâm sàng PK202 đến Smart Dosing &amp; Quầy Dược FEFO.
                    </p>

                    <div class="flex flex-wrap gap-3">
                        <a href="#booking" class="px-6 py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-xl shadow-orange-500/25 transition flex items-center gap-2">
                            <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch khám ngay
                        </a>
                        <a href="index.php?page=auth&action=login" class="px-6 py-3.5 rounded-2xl bg-white hover:bg-secondary-light text-secondary font-bold text-sm border border-dominant-border shadow-sm transition flex items-center gap-2">
                            <i data-lucide="shield-check" class="w-4 h-4"></i> Đăng nhập Cổng Phụ huynh / Nội bộ
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-4 pt-4 max-w-lg">
                        <div class="bg-white/90 rounded-2xl p-3.5 border border-dominant-border shadow-sm">
                            <div class="font-display font-extrabold text-xl text-secondary"><?= (int)($stats['total_doctors'] ?? 4) ?>+ BS</div>
                            <div class="text-xs text-slate-500 mt-0.5">Chuyên khoa đầu ngành</div>
                        </div>
                        <div class="bg-white/90 rounded-2xl p-3.5 border border-dominant-border shadow-sm">
                            <div class="font-display font-extrabold text-xl text-accent"><?= (int)($settings['slot_minutes'] ?? 15) ?> phút</div>
                            <div class="text-xs text-slate-500 mt-0.5">Mỗi khung giờ hẹn</div>
                        </div>
                        <div class="bg-white/90 rounded-2xl p-3.5 border border-dominant-border shadow-sm">
                            <div class="font-display font-extrabold text-xl text-accent-teal">4.9/5 ★</div>
                            <div class="text-xs text-slate-500 mt-0.5">Phụ huynh hài lòng</div>
                        </div>
                    </div>
                </div>

                <!-- Interactive Pediatric Clinical Showcase Card -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-xl shadow-secondary/10 space-y-5">
                        <div class="flex items-center justify-between border-b border-dominant-border pb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-2xl bg-secondary text-white flex items-center justify-center font-bold">
                                    <i data-lucide="activity" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <div class="font-display font-bold text-slate-900">Hồ Sơ Y Bạ &amp; Smart Dosing</div>
                                    <div class="text-xs text-slate-500">Theo dõi tăng trưởng &amp; an toàn thuốc</div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">Hoạt động 24/7</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border">
                                <div class="text-slate-500">Phòng chờ hôm nay</div>
                                <div class="font-display font-extrabold text-2xl text-secondary mt-1"><?= (int)($stats['waiting_queue'] ?? 0) ?> bé</div>
                                <div class="text-emerald-600 font-medium mt-1">Ưu tiên Sốt cao &amp; Hẹn trước</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-accent-light/50 border border-orange-200">
                                <div class="text-slate-500">Đã khám hoàn tất</div>
                                <div class="font-display font-extrabold text-2xl text-accent mt-1"><?= (int)($stats['completed_today'] ?? 0) ?> ca</div>
                                <div class="text-orange-700 font-medium mt-1">Liên thông VietQR &amp; Dược</div>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-secondary-light/60 border border-secondary/15 space-y-2.5">
                            <div class="flex items-center justify-between text-xs font-bold text-secondary">
                                <span>QUY TRÌNH 4 BƯỚC KHÔNG CHỜ ĐỢI</span>
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs text-slate-700">
                                <div class="flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-secondary text-white text-[10px] font-bold flex items-center justify-center">1</span> Đặt lịch bằng SĐT</div>
                                <div class="flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-secondary text-white text-[10px] font-bold flex items-center justify-center">2</span> Cân đo nhận STT</div>
                                <div class="flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-secondary text-white text-[10px] font-bold flex items-center justify-center">3</span> Khám BS + CLS PK202</div>
                                <div class="flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center">4</span> VietQR &amp; Dược FEFO</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Partner & Insurance Strip -->
        <section id="about" class="bg-white border-b border-dominant-border py-5">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-4 text-xs sm:text-sm font-semibold text-slate-500">
                <div class="flex items-center gap-2 text-secondary"><i data-lucide="shield-plus" class="w-4 h-4"></i> Đối tác Bảo lãnh &amp; Thanh toán Y tế:</div>
                <span class="px-3.5 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border text-slate-700">Bảo Việt Care</span>
                <span class="px-3.5 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border text-slate-700">PVI Insurance</span>
                <span class="px-3.5 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border text-slate-700">Vắc-xin Tiêu chuẩn WHO</span>
                <span class="px-3.5 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border text-slate-700">VietQR MB Bank 0đ phí</span>
            </div>
        </section>

        <!-- Services & Transparent Fee Table -->
        <section id="services" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-accent">Dịch vụ &amp; Bảng giá niêm yết</span>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-secondary mt-1">Chuyên Khoa &amp; Cận Lâm Sàng Minh Bạch</h2>
                </div>
                <p class="text-sm text-slate-500 max-w-md">Bảng giá đồng bộ trực tiếp từ hệ thống quản trị phòng khám, không phát sinh chi phí ẩn.</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ($services as $srv): ?>
                    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm hover:shadow-md hover:border-secondary/40 transition flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                                <i data-lucide="stethoscope" class="w-5 h-5"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-semibold text-slate-600">
                                <?= htmlspecialchars($srv['category']) ?>
                            </span>
                        </div>
                        <div>
                            <h3 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($srv['name']) ?></h3>
                            <div class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-accent"></i>
                                <span>Thực hiện tại: <?= htmlspecialchars($srv['room']) ?></span>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-dominant-border flex items-center justify-between">
                            <span class="text-xs text-slate-400">Đơn giá niêm yết</span>
                            <span class="font-display font-extrabold text-lg text-accent"><?= formatMoney($srv['price']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Doctors Grid -->
        <section id="doctors" class="bg-white border-y border-dominant-border py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span class="text-xs font-bold uppercase tracking-wider text-accent">Đội ngũ chuyên gia</span>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-secondary mt-1">Bác Sĩ Chuyên Khoa Nhi Hàng Đầu</h2>
                    <p class="text-sm text-slate-500 mt-2">Trạng thái làm việc và phòng khám cập nhật theo thời gian thực.</p>
                </div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <?php foreach ($doctors as $doc):
                        $isAvail = ($doc['status'] ?? 'available') !== 'off';
                        $stBadge = ($doc['status'] === 'off')
                            ? 'bg-red-50 text-red-700 border-red-200'
                            : ($doc['status'] === 'busy' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                    ?>
                        <div class="bg-dominant-bg/50 rounded-3xl p-5 border border-dominant-border hover:border-secondary hover:bg-white transition flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between mb-4">
                                    <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-extrabold flex items-center justify-center text-base">
                                        <?= htmlspecialchars($doc['avatar']) ?>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $stBadge ?>">
                                        <?= $doc['status'] === 'off' ? 'Tạm nghỉ' : ($doc['status'] === 'busy' ? 'Đang khám' : 'Sẵn sàng') ?>
                                    </span>
                                </div>
                                <h3 class="font-display font-bold text-base text-slate-900 leading-snug"><?= htmlspecialchars($doc['name']) ?></h3>
                                <div class="text-xs font-semibold text-secondary mt-1"><?= htmlspecialchars($doc['specialty']) ?></div>
                                <div class="text-xs text-slate-500 mt-2 space-y-1">
                                    <div>Buồng mặc định: <strong><?= htmlspecialchars($doc['current_room']) ?></strong></div>
                                    <div>Đánh giá: <strong class="text-amber-600"><?= number_format((float)$doc['rating'], 1) ?> ★</strong> (<?= (int)$doc['reviews'] ?> lượt)</div>
                                </div>
                            </div>
                            <div class="pt-3 border-t border-dominant-border flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-accent"><?= formatMoney($doc['price']) ?></span>
                                <?php if ($isAvail): ?>
                                    <a href="#booking" onclick="kcSelectBookingDoctor(<?= (int)$doc['id'] ?>)" class="px-3.5 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold transition">
                                        Đặt lịch ngay
                                    </a>
                                <?php else: ?>
                                    <span class="text-[11px] font-semibold text-slate-400">Đang nghỉ ca</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Reviews Strip -->
        <section id="reviews" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="mb-8">
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Phản hồi thực tế đã kiểm duyệt</span>
                <h2 class="font-display font-extrabold text-2xl text-secondary mt-1">Phụ Huynh Nói Gì Về KiddieCare?</h2>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php if (empty($reviews)): ?>
                    <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có đánh giá công khai.</div>
                <?php else: foreach ($reviews as $rv): ?>
                    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($rv['parent_name']) ?></span>
                            <span class="text-amber-500 font-bold text-xs"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">"<?= htmlspecialchars($rv['comment']) ?>"</p>
                        <div class="text-[11px] text-slate-400 flex justify-between pt-2 border-t border-dominant-border">
                            <span>Bác sĩ: <?= htmlspecialchars($rv['doctor']) ?></span>
                            <span><?= htmlspecialchars($rv['date']) ?></span>
                        </div>
                        <?php if (!empty($rv['reply'])): ?>
                            <div class="p-3 rounded-2xl bg-secondary-light/60 text-xs text-secondary font-medium">
                                <strong>KiddieCare phản hồi:</strong> <?= htmlspecialchars($rv['reply']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </section>

        <!-- Quick Guest Booking Form (Writes Directly to SQL DB) -->
        <section id="booking" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="bg-white rounded-3xl border border-dominant-border shadow-xl overflow-hidden grid md:grid-cols-5">
                <div class="md:col-span-2 bg-secondary text-white p-7 flex flex-col justify-between">
                    <div class="space-y-4">
                        <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">Đặt lịch trực tuyến SQL Realtime</span>
                        <h2 class="font-display font-extrabold text-2xl leading-snug">Đặt Lịch Khám Cho Bé Ngay Hôm Nay</h2>
                        <p class="text-xs sm:text-sm text-sky-100 leading-relaxed">
                            Thông tin được lưu thẳng vào hệ thống Lễ tân &amp; Hàng đợi. Khi tới phòng khám ba mẹ chỉ cần đọc Số điện thoại để cân đo và nhận STT.
                        </p>
                    </div>
                    <div class="space-y-2.5 text-xs pt-6 border-t border-white/15">
                        <div class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4 text-accent"></i> Hotline: <?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?></div>
                        <div class="flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4 text-accent"></i> <?= htmlspecialchars($settings['address'] ?? '86 Hoa Lan, Phú Nhuận') ?></div>
                    </div>
                </div>

                <form id="kc-guest-booking-form" class="md:col-span-3 p-7 space-y-4">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên Phụ huynh *</label>
                            <input type="text" name="parent_name" required placeholder="VD: Chị Nguyễn Lan Anh" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại liên hệ *</label>
                            <input type="tel" name="phone" required placeholder="09xx xxx xxx" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên của Bé *</label>
                            <input type="text" name="child_name" required placeholder="VD: Bé Minh An" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ngày sinh</label>
                            <input type="date" name="child_dob" value="<?= date('Y-m-d', strtotime('-2 years')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Cân nặng (kg)</label>
                            <input type="number" step="0.5" name="child_weight" value="12" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Chọn Bác sĩ</label>
                            <select name="doctor_id" id="kc-booking-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white">
                                <?php foreach ($doctors as $d): if (($d['status'] ?? '') === 'off') continue; ?>
                                    <option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ngày khám</label>
                            <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến</label>
                            <select name="time" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white">
                                <?php foreach (['08:00','08:30','09:00','09:30','10:00','10:30','14:00','14:30','15:00','15:30','16:00'] as $t): ?>
                                    <option value="<?= $t ?>"><?= $t ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Triệu chứng ban đầu</label>
                            <input type="text" name="reason" placeholder="VD: Bé sốt nhẹ, ho khan về đêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú gửi Bác sĩ (tùy chọn)</label>
                            <input type="text" name="notes" placeholder="VD: Bé sợ uống gói, ưu tiên siro..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                    </div>

                    <div id="kc-guest-booking-result" class="hidden p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed"></div>

                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i> Xác nhận Đặt lịch khám
                    </button>
                </form>
            </div>
        </section>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    function kcSelectBookingDoctor(id) {
        const sel = document.getElementById('kc-booking-doctor');
        if (sel) sel.value = String(id);
    }
    document.getElementById('kc-guest-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const box = document.getElementById('kc-guest-booking-result');
        try {
            const res = await kcPost('index.php?page=home&action=guest_booking', new FormData(form));
            box.textContent = res.message;
            box.classList.remove('hidden');
            showToast('Đặt lịch thành công!', res.message, 'success');
            form.reset();
        } catch (err) {
            showToast('Không thể đặt lịch', err.message, 'error');
        }
    });
    </script>
</body>
</html>
