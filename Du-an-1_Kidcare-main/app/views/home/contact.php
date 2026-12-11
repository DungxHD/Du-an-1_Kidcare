<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Liên hệ — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-accent">Hỗ trợ phụ huynh 24/7</span>
            <h1 class="font-display font-extrabold text-3xl text-secondary mt-1">Liên Hệ Phòng Khám KidCare</h1>
            <p class="text-sm text-slate-600 mt-1">Mọi thắc mắc về đặt lịch, lịch tái khám hoặc tư vấn chuyên khoa xin vui lòng liên hệ trực tiếp với chúng tôi.</p>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                            <i data-lucide="map-pin" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase">Địa chỉ phòng khám</div>
                            <div class="text-sm font-bold text-slate-900 mt-0.5"><?= htmlspecialchars($settings['address'] ?? '86 Hoa Lan, Q. Phú Nhuận, TP.HCM') ?></div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-accent-light text-accent flex items-center justify-center shrink-0">
                            <i data-lucide="phone-call" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase">Hotline Nhi khoa 24/7</div>
                            <div class="text-base font-extrabold text-accent mt-0.5"><?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?></div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-teal-50 text-accent-teal flex items-center justify-center shrink-0">
                            <i data-lucide="mail" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase">Email hỗ trợ</div>
                            <div class="text-sm font-bold text-slate-900 mt-0.5"><?= htmlspecialchars($settings['email'] ?? 'cskh@kidcare.vn') ?></div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                            <i data-lucide="clock" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase">Giờ làm việc</div>
                            <div class="text-xs text-slate-700 mt-0.5">Ca sáng: <strong><?= htmlspecialchars($settings['morning_hours'] ?? '08:00 - 11:00') ?></strong></div>
                            <div class="text-xs text-slate-700">Ca chiều: <strong><?= htmlspecialchars($settings['afternoon_hours'] ?? '14:00 - 17:00') ?></strong></div>
                            <div class="text-xs text-slate-700">Ca tối: <strong><?= htmlspecialchars($settings['evening_hours'] ?? '18:00 - 20:00') ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7">
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm">
                    <h2 class="font-display font-bold text-xl text-secondary mb-4">Gửi Tin Nhắn Cho Bộ Phận CSKH</h2>
                    <form id="form-contact" class="space-y-4">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ tên phụ huynh *</label>
                                <input type="text" name="name" required placeholder="VD: Nguyễn Minh Anh" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Số điện thoại *</label>
                                <input type="tel" name="phone" required placeholder="09xx xxx xxx" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Chủ đề cần hỗ trợ</label>
                            <select name="subject" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                                <option value="Đặt lịch khám">Tư vấn đặt lịch khám</option>
                                <option value="Lịch tái khám">Hỏi thông tin tái khám</option>
                                <option value="Thanh toán & Bảo hiểm">Thanh toán &amp; Bảo lãnh viện phí</option>
                                <option value="Góp ý dịch vụ">Góp ý dịch vụ phòng khám</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nội dung chi tiết *</label>
                            <textarea name="message" rows="4" required placeholder="Nhập câu hỏi hoặc lời nhắn của phụ huynh..." class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
                        </div>
                        <button type="submit" class="px-6 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm shadow-md transition inline-flex items-center gap-2 cursor-pointer">
                            <i data-lucide="send" class="w-4 h-4"></i> Gửi Liên Hệ Ngay
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    document.getElementById('form-contact')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=home&action=contact_submit', new FormData(e.target));
            showToast('Đã gửi liên hệ!', res.message || 'CSKH KidCare sẽ phản hồi sớm nhất.', 'success');
            e.target.reset();
        } catch (err) {
            showToast('Không thể gửi', err.message, 'error');
        }
    });
    </script>
</body>
</html>
