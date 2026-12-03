<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title>Lịch Hẹn Của Tôi — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div>
            <a href="index.php?page=customer&action=account&tab=appointments" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Hồ sơ
            </a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Lịch Hẹn Khám Bệnh Của Bé</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Theo dõi lịch sắp tới, dời khung giờ hoặc xem lại lịch sử khám hoàn tất.</p>
            </div>
            <a href="index.php?page=customer&action=booking" class="px-5 py-2.5 rounded-2xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md transition flex items-center gap-2">
                <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch mới
            </a>
        </div>

        <!-- Tabs -->
        <div class="flex gap-2 border-b border-dominant-border">
            <button type="button" onclick="kcApptTab('upcoming')" id="appt-tab-upcoming" class="px-5 py-3 text-sm font-bold text-secondary border-b-2 border-secondary">Sắp tới (<?= count($upcomingAppts) ?>)</button>
            <button type="button" onclick="kcApptTab('past')" id="appt-tab-past" class="px-5 py-3 text-sm font-semibold text-slate-500 hover:text-secondary">Đã khám (<?= count($pastAppts) ?>)</button>
            <button type="button" onclick="kcApptTab('cancelled')" id="appt-tab-cancelled" class="px-5 py-3 text-sm font-semibold text-slate-500 hover:text-secondary">Đã hủy (<?= count($cancelledAppts) ?>)</button>
        </div>

        <?php
        $lists = ['upcoming' => $upcomingAppts, 'past' => $pastAppts, 'cancelled' => $cancelledAppts];
        foreach ($lists as $key => $items): ?>
            <div id="appt-pane-<?= $key ?>" class="<?= $key === 'upcoming' ? '' : 'hidden' ?> grid md:grid-cols-2 gap-4">
                <?php if (empty($items)): ?>
                    <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Không có lịch hẹn trong mục này.</div>
                <?php else: foreach ($items as $a): ?>
                    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($a['id']) ?></span>
                                    <span class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($a['patient']) ?></span>
                                </div>
                                <div class="text-xs text-slate-500 mt-1"><?= htmlspecialchars($a['type']) ?> · <?= htmlspecialchars($a['room']) ?></div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold border <?= $a['status'] === 'cancelled' ? 'bg-red-50 text-red-700 border-red-200' : ($a['status'] === 'completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-secondary border-sky-200') ?>">
                                <?= htmlspecialchars($a['status_text']) ?>
                            </span>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg text-xs space-y-1">
                            <div>Bác sĩ: <strong class="text-slate-800"><?= htmlspecialchars($a['doctor']) ?></strong></div>
                            <div>Thời gian: <strong class="text-accent"><?= htmlspecialchars($a['time']) ?> ngày <?= htmlspecialchars($a['date']) ?></strong></div>
                            <?php if (!empty($a['reason'])): ?>
                                <div>Triệu chứng: <?= htmlspecialchars($a['reason']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['customer_note'])): ?>
                                <div class="text-secondary font-medium">Ghi chú gửi Bác sĩ: <?= htmlspecialchars($a['customer_note']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['cancel_reason'])): ?>
                                <div class="text-red-600">Lý do hủy: <?= htmlspecialchars($a['cancel_reason']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($key === 'upcoming' && in_array($a['status'], ['waiting', 'checked_in'], true)): ?>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" onclick='kcOpenCustNote(<?= json_encode($a["id"]) ?>, <?= json_encode($a["customer_note"] ?? "", JSON_UNESCAPED_UNICODE) ?>)'
                                    class="px-3.5 py-2 rounded-xl border border-teal-200 bg-teal-50/50 text-accent-teal hover:bg-accent-teal hover:text-white text-xs font-bold transition">Ghi chú BS</button>
                                <button type="button" onclick="kcOpenReschedule('<?= htmlspecialchars($a['id']) ?>', '<?= htmlspecialchars($a['date_iso']) ?>', '<?= htmlspecialchars($a['time']) ?>')"
                                    class="flex-1 py-2 rounded-xl border border-secondary text-secondary hover:bg-secondary hover:text-white text-xs font-bold transition">Dời giờ khám</button>
                                <button type="button" onclick="kcCancelAppt('<?= htmlspecialchars($a['id']) ?>')"
                                    class="px-4 py-2 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold transition">Hủy lịch</button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        <?php endforeach; ?>
    </main>

    <!-- Reschedule Modal -->
    <div id="reschedule-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Dời Lịch Hẹn</h3>
                <button type="button" data-modal-close="reschedule-modal" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="reschedule-form" class="space-y-4">
                <input type="hidden" name="id" id="resched-id">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ngày mới</label>
                    <input type="date" name="date" id="resched-date" required min="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ mới</label>
                    <select name="time" id="resched-time" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach (['08:00','08:30','09:00','09:30','10:00','10:30','14:00','14:30','15:00','15:30','16:00'] as $t): ?>
                            <option value="<?= $t ?>"><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Lưu thay đổi</button>
            </form>
        </div>
    </div>

    <!-- Customer Note for Doctor Modal -->
    <div id="cust-note-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Lời Nhắn / Ghi Chú Gửi Bác Sĩ</h3>
                <button type="button" data-modal-close="cust-note-modal" aria-label="Đóng" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="cust-note-form" class="space-y-4 text-xs">
                <input type="hidden" name="id" id="cn-appt-id">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Dặn dò bác sĩ trước giờ khám (triệu chứng thêm, thói quen uống thuốc...)</label>
                    <textarea name="notes" id="cn-notes" rows="3" placeholder="VD: Bé hay nôn trớ thuốc bột, nhờ bác sĩ kê dạng siro..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent-teal text-white font-bold text-sm">Lưu Ghi Chú Gửi Bác Sĩ</button>
            </form>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    function kcOpenCustNote(id, currentNote) {
        document.getElementById('cn-appt-id').value = id;
        document.getElementById('cn-notes').value = currentNote || '';
        openModal('cust-note-modal');
    }
    document.getElementById('cust-note-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=update_booking_note', new FormData(e.target));
            showToast('Đã lưu ghi chú', res.message, 'success');
            setTimeout(() => location.reload(), 650);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    function kcApptTab(t) {
        ['upcoming', 'past', 'cancelled'].forEach(k => {
            document.getElementById('appt-pane-' + k).classList.toggle('hidden', k !== t);
            document.getElementById('appt-tab-' + k).className = (k === t)
                ? 'px-5 py-3 text-sm font-bold text-secondary border-b-2 border-secondary'
                : 'px-5 py-3 text-sm font-semibold text-slate-500 hover:text-secondary';
        });
    }
    function kcOpenReschedule(id, dateIso, time) {
        document.getElementById('resched-id').value = id;
        document.getElementById('resched-date').value = dateIso;
        document.getElementById('resched-time').value = time;
        openModal('reschedule-modal');
    }
    document.getElementById('reschedule-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=reschedule_appointment', new FormData(e.target));
            showToast('Thành công', 'Đã dời lịch khám cho bé.', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (err) {
            showToast('Lỗi', err.message, 'error');
        }
    });
    async function kcCancelAppt(id) {
        const reason = prompt('Nhập lý do hủy lịch (nếu có):', 'Gia đình bận việc đột xuất');
        if (reason === null) return;
        try {
            await kcPost('index.php?page=customer&action=cancel_appointment', { id, reason });
            showToast('Đã hủy lịch hẹn', 'Lịch hẹn ' + id + ' đã được hủy.', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (err) {
            showToast('Không thể hủy', err.message, 'error');
        }
    }
    </script>
</body>
</html>
