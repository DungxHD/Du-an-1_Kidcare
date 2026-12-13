<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Đánh giá &amp; Khiếu nại — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Đánh Giá Dịch Vụ &amp; Hòm Thư Khiếu Nại</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Góp ý của ba mẹ giúp KidCare hoàn thiện chất lượng khám chữa bệnh nhi khoa mỗi ngày.</p>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                Điểm hài lòng chung: <?= number_format((float)$averageRating, 1) ?> / 5.0 ★
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-6 items-start">
            <!-- Form 1: Star Review -->
            <form id="form-cust-feedback" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2"><i data-lucide="star" class="w-5 h-5 text-amber-500"></i> Gửi Đánh Giá Bác Sĩ &amp; Phòng Khám</h2>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Chọn Bác sĩ / Dịch vụ</label>
                    <select name="doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($doctors ?? [] as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                        <option value="Dịch vụ phòng khám">Chất lượng dịch vụ &amp; Lễ tân KidCare</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mức độ hài lòng (1 - 5 sao)</label>
                    <select name="rating" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white font-bold text-amber-600">
                        <option value="5">★★★★★ — Tuyệt vời (5 sao)</option>
                        <option value="4">★★★★☆ — Hài lòng (4 sao)</option>
                        <option value="3">★★★☆☆ — Bình thường (3 sao)</option>
                        <option value="2">★★☆☆☆ — Cần cải thiện (2 sao)</option>
                        <option value="1">★☆☆☆☆ — Chưa hài lòng (1 sao)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nhận xét chi tiết *</label>
                    <textarea name="comment" rows="3" required placeholder="Chia sẻ cảm nhận về bác sĩ, nhân viên hoặc quy trình khám..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition">Gửi Đánh Giá</button>
            </form>

            <!-- Form 2: Confidential Complaint -->
            <form id="form-cust-complaint" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-accent flex items-center gap-2"><i data-lucide="shield-alert" class="w-5 h-5"></i> Gửi Phản Ánh &amp; Khiếu Nại</h2>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Chủ đề phản ánh</label>
                    <select name="topic" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="Chênh lệch hóa đơn / Viện phí">Chênh lệch hóa đơn / Viện phí</option>
                        <option value="Thời gian chờ khám">Thời gian chờ khám</option>
                        <option value="Thái độ phục vụ">Thái độ phục vụ nhân viên</option>
                        <option value="Cấp phát thuốc Quầy Dược">Cấp phát thuốc Quầy Dược</option>
                        <option value="Lĩnh vực khác">Lĩnh vực khác</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Liên kết Hóa đơn (nếu có)</label>
                    <select name="invoice_ref" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="">— Không liên kết hóa đơn —</option>
                        <?php foreach ($invoices ?? [] as $inv): ?>
                            <option value="<?= htmlspecialchars($inv['id']) ?>"><?= htmlspecialchars($inv['id']) ?> — <?= htmlspecialchars($inv['patient']) ?> (<?= formatMoney($inv['total']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nội dung khiếu nại *</label>
                    <textarea name="content" rows="3" required placeholder="Mô tả sự việc để phòng khám tiếp nhận và phản hồi sớm nhất..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition">Gửi Khiếu Nại Bảo Mật</button>
            </form>
        </div>

        <!-- History -->
        <div class="grid md:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <h3 class="font-display font-bold text-base text-secondary">Đánh Giá Của Gia Đình</h3>
                <?php if (empty($myFeedbacks)): ?>
                    <p class="text-xs text-slate-400">Chưa có đánh giá nào.</p>
                <?php else: foreach ($myFeedbacks as $fb): ?>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-xs space-y-1.5">
                        <div class="flex justify-between font-bold">
                            <span><?= htmlspecialchars($fb['doctor']) ?></span>
                            <span class="text-amber-500"><?= str_repeat('★', (int)$fb['rating']) ?></span>
                        </div>
                        <div class="text-slate-700"><?= htmlspecialchars($fb['comment']) ?></div>
                        <?php if (!empty($fb['reply'])): ?>
                            <div class="p-2 rounded-xl bg-secondary-light text-secondary font-medium">Phòng khám phản hồi: <?= htmlspecialchars($fb['reply']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <h3 class="font-display font-bold text-base text-accent">Khiếu Nại Đã Gửi</h3>
                <?php if (empty($myComplaints)): ?>
                    <p class="text-xs text-slate-400">Chưa có khiếu nại nào.</p>
                <?php else: foreach ($myComplaints as $cp): ?>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-xs space-y-1.5">
                        <div class="flex justify-between font-bold">
                            <span><?= htmlspecialchars($cp['code']) ?> — <?= htmlspecialchars($cp['topic']) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] <?= $cp['status'] === 'resolved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= $cp['status'] === 'resolved' ? 'Đã xử lý' : 'Đang tiếp nhận' ?></span>
                        </div>
                        <div class="text-slate-700"><?= htmlspecialchars($cp['content']) ?></div>
                        <?php if (!empty($cp['resolution_note'])): ?>
                            <div class="p-2 rounded-xl bg-emerald-50 text-emerald-800 font-medium">Phản hồi xử lý: <?= htmlspecialchars($cp['resolution_note']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    document.getElementById('form-cust-feedback')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=submit_feedback', new FormData(e.target));
            showToast('Cảm ơn ba mẹ!', 'Đánh giá của bạn đã được ghi nhận.', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    document.getElementById('form-cust-complaint')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=submit_complaint', new FormData(e.target));
            showToast('Đã tiếp nhận!', 'Phản ánh của bạn đã được gửi đến phòng khám.', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    </script>
</body>
</html>
