<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Lịch Hẹn Của Tôi — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="index.php?page=customer&action=account&tab=appointments" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Cổng Phụ huynh
            </a>
            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full">Đồng bộ 2 chiều real-time với quầy Lễ tân</span>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Lịch Hẹn Khám Bệnh Của Bé</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Theo dõi trạng thái tiếp nhận real-time, thêm ghi chú hoặc dời/hủy trước giờ khám &ge; 60 phút.</p>
            </div>
            <a href="index.php?page=customer&action=booking" class="px-5 py-2.5 rounded-2xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md transition flex items-center gap-2">
                <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch mới
            </a>
        </div>

        <!-- Filter by child + Tabs -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-dominant-border pb-2">
            <div class="flex gap-2">
                <button type="button" onclick="kcApptTab('upcoming')" id="appt-tab-upcoming" class="px-5 py-3 text-sm font-bold text-secondary border-b-2 border-secondary">Đang theo dõi / Sắp tới (<?= count($upcomingAppts) ?>)</button>
                <button type="button" onclick="kcApptTab('past')" id="appt-tab-past" class="px-5 py-3 text-sm font-semibold text-slate-500 hover:text-secondary">Đã thanh toán (<?= count($pastAppts) ?>)</button>
                <button type="button" onclick="kcApptTab('cancelled')" id="appt-tab-cancelled" class="px-5 py-3 text-sm font-semibold text-slate-500 hover:text-secondary">Đã hủy / Vắng mặt (<?= count($cancelledAppts) ?>)</button>
            </div>
            <?php if (!empty($children)): ?>
                <form method="GET" action="index.php" class="flex items-center gap-2 text-xs">
                    <input type="hidden" name="page" value="customer">
                    <input type="hidden" name="action" value="home_appointments">
                    <label class="font-bold text-slate-600">Lọc theo bé:</label>
                    <select name="child_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white font-semibold">
                        <option value="0">Tất cả các bé</option>
                        <?php foreach ($children as $ch): ?>
                            <option value="<?= (int)$ch['id'] ?>" <?= (int)($childFilter ?? 0) === (int)$ch['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ch['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
        </div>

        <?php
        $lists = ['upcoming' => $upcomingAppts, 'past' => $pastAppts, 'cancelled' => $cancelledAppts];
        foreach ($lists as $key => $items): ?>
            <div id="appt-pane-<?= $key ?>" class="<?= $key === 'upcoming' ? '' : 'hidden' ?> grid md:grid-cols-2 gap-4">
                <?php if (empty($items)): ?>
                    <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Không có lịch hẹn trong mục này.</div>
                <?php else: foreach ($items as $a):
                    $wfKey = $a['workflow_status'] ?? 'da_dat_lich';
                    $wfLabel = $a['workflow_status_label'] ?? $a['status_text'];
                    $wfCls = $a['workflow_badge_class'] ?? 'bg-teal-50 text-teal-700 border-teal-200';
                    $canMod = !empty($a['can_customer_modify']);
                    $lockMsg = $a['modify_lock_reason'] ?? '';
                ?>
                    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-display font-bold text-base text-slate-900">
                                    <?= htmlspecialchars($a['patient']) ?>
                                    <?php if (!empty($a['dob_vn']) || !empty($a['gender'])): ?>
                                        <span class="text-xs font-normal text-slate-500">
                                            (<?= htmlspecialchars($a['gender'] ?? 'Nam') ?><?= !empty($a['dob_vn']) ? ' · Sinh ' . htmlspecialchars($a['dob_vn']) : '' ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($a['appointment_type']) ?> · <?= htmlspecialchars($a['channel_label'] ?? $a['type']) ?><?= !empty($a['room']) && $a['room'] !== 'Chờ điều phối' ? ' · ' . htmlspecialchars($a['room']) : '' ?><?= !empty($a['national_id']) ? ' · Mã ĐD: ' . htmlspecialchars($a['national_id']) : '' ?></div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold border <?= htmlspecialchars($wfCls) ?>">
                                <?= htmlspecialchars($wfLabel) ?>
                            </span>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg text-xs space-y-1">
                            <div>Bác sĩ: <strong class="text-slate-800"><?= htmlspecialchars($a['doctor']) ?></strong></div>
                            <div>Thời gian: <strong class="text-accent"><?= htmlspecialchars($a['time_range']) ?> ngày <?= htmlspecialchars($a['date']) ?></strong> (<?= htmlspecialchars($a['shift_label'] ?? '') ?>)</div>
                            <?php if (!empty($a['reason'])): ?>
                                <div>Triệu chứng: <?= htmlspecialchars($a['reason']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['customer_note'])): ?>
                                <div class="text-secondary font-medium">Ghi chú gửi Bác sĩ: <?= htmlspecialchars($a['customer_note']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['cancel_reason'])): ?>
                                <div class="text-red-600">Lý do: <?= htmlspecialchars($a['cancel_reason']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($key === 'upcoming'): ?>
                            <?php if ($canMod): ?>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <button type="button" onclick="kcOpenCustNote(<?= (int)$a['db_id'] ?>, <?= json_attr($a['customer_note'] ?? '') ?>)"
                                        class="px-3.5 py-2 rounded-xl border border-teal-200 bg-teal-50/50 text-accent-teal hover:bg-accent-teal hover:text-white text-xs font-bold transition">Thêm ghi chú</button>
                                    <button type="button" onclick="kcOpenReschedule(<?= json_attr($a) ?>)"
                                        class="flex-1 py-2 rounded-xl border border-secondary text-secondary hover:bg-secondary hover:text-white text-xs font-bold transition cursor-pointer">Đổi ngày / giờ</button>
                                    <button type="button" onclick="kcOpenCancelModal(<?= json_attr($a) ?>)"
                                        class="px-4 py-2 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold transition cursor-pointer">Hủy lịch</button>
                                </div>
                            <?php elseif ($lockMsg !== ''): ?>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 font-medium">
                                    🔒 <?= htmlspecialchars($lockMsg) ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        <?php endforeach; ?>
    </main>

    <!-- Reschedule Modal (Form KH-06) -->
    <div id="reschedule-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Đổi Ngày &amp; Khung Giờ Hẹn</h3>
                <button type="button" data-modal-close="reschedule-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="reschedule-form" class="space-y-3.5 text-xs">
                <input type="hidden" name="id" id="resched-id">
                <input type="hidden" id="resched-doc-id" value="">
                <div id="resched-summary" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1 text-slate-700"></div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ngày khám mới *</label>
                    <input type="date" name="date" id="resched-date" required min="<?= date('Y-m-d') ?>" onchange="kcLoadReschedSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến mới *</label>
                    <select name="time" id="resched-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select>
                </div>
                <div id="resched-note" class="hidden text-xs p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900"></div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú gửi Bác sĩ (tùy chọn)</label>
                    <textarea name="notes" id="resched-cust-note" rows="2" placeholder="VD: Bé mới uống thuốc hạ sốt lúc..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-sm"></textarea>
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="button" data-modal-close="reschedule-modal" class="px-4 py-3 rounded-2xl border border-dominant-border text-slate-600 font-bold text-xs cursor-pointer">Đóng</button>
                    <button type="submit" class="flex-1 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Cancel Modal (Form KH-07) -->
    <div id="cancel-appt-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-rose-700">Xác Nhận Hủy Lịch Hẹn</h3>
                <button type="button" data-modal-close="cancel-appt-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="cancel-appt-form" class="space-y-3.5 text-xs">
                <input type="hidden" name="id" id="ca-id">
                <div id="ca-summary" class="p-3 rounded-2xl bg-rose-50/60 border border-rose-200 space-y-1 text-slate-700"></div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Chọn nhanh lý do gợi ý:</label>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach (['Gia đình bận việc đột xuất', 'Bé đã đỡ bệnh', 'Muốn đặt sang ngày/bác sĩ khác', 'Đổi sang khám trực tiếp'] as $rs): ?>
                            <button type="button" onclick="document.getElementById('ca-reason').value = this.textContent" class="px-2.5 py-1 rounded-lg bg-dominant-bg hover:bg-rose-50 border border-dominant-border text-[11px] font-semibold text-slate-700 cursor-pointer"><?= htmlspecialchars($rs) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lý do hủy lịch *</label>
                    <textarea name="reason" id="ca-reason" rows="2" required placeholder="Nhập lý do cụ thể..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="button" data-modal-close="cancel-appt-modal" class="flex-1 py-3 rounded-2xl border border-dominant-border text-slate-600 font-bold text-xs cursor-pointer">Quay lại</button>
                    <button type="submit" class="flex-1 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer">Xác nhận hủy lịch</button>
                </div>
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
                    <label class="block font-bold text-slate-700 mb-1.5">Dặn dò bác sĩ / lễ tân trước giờ khám</label>
                    <textarea name="notes" id="cn-notes" rows="3" placeholder="VD: Bé hay nôn trớ thuốc bột, nhờ bác sĩ kê dạng siro..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent-teal text-white font-bold text-sm">Lưu Ghi Chú</button>
            </form>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    let _custHomeSyncTick = <?= (int)($syncTick ?? 1) ?>;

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
    async function kcLoadReschedSlots(preferred = '') {
        const id = document.getElementById('resched-id').value;
        const date = document.getElementById('resched-date').value;
        const docId = document.getElementById('resched-doc-id').value;
        const tEl = document.getElementById('resched-time');
        const nEl = document.getElementById('resched-note');
        if (!date || !tEl || !window.KcBookingFlow) return;
        try {
            const sch = await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=slots_schedule',
                date,
                doctors: docId && docId !== '0' ? [docId] : [],
                excludeId: parseInt(id || '0', 10),
            });
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, preferred, nEl);
        } catch (err) { console.error(err); }
    }
    function kcOpenReschedule(a) {
        document.getElementById('resched-id').value = a.db_id;
        document.getElementById('resched-date').value = a.date_iso;
        document.getElementById('resched-doc-id').value = a.doctor_id || '';
        document.getElementById('resched-cust-note').value = a.customer_note || '';
        document.getElementById('resched-summary').innerHTML = `
            <div><strong>Bệnh nhi:</strong> ${escapeHtml(a.patient)} · <span class="text-secondary font-semibold">${escapeHtml(a.appointment_type)}</span></div>
            <div><strong>Bác sĩ:</strong> ${escapeHtml(a.doctor)}</div>
            <div><strong>Lịch cũ [Khóa]:</strong> ${escapeHtml(a.time_range)} ngày ${escapeHtml(a.date)}</div>`;
        openModal('reschedule-modal');
        kcLoadReschedSlots(a.time);
    }
    document.getElementById('reschedule-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const tEl = document.getElementById('resched-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            const lockCode = tEl.selectedOptions[0]?.getAttribute('data-lock-code') || '';
            const isEnded = lockCode === 'CA_DA_KET_THUC';
            const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason')
                || (isEnded ? 'Ca khám này đã kết thúc. Vui lòng chọn các ca còn lại hoặc chọn ngày mới.' : 'Bạn không thể đặt lịch khi ca đang diễn ra. Vui lòng chọn các ca còn lại hoặc chọn ngày mới.');
            showToast(isEnded ? 'Ca khám đã kết thúc' : 'Không thể đổi vào ca đang diễn ra', msg, 'warning');
            return;
        }
        try {
            await kcPost('index.php?page=customer&action=reschedule_appointment', new FormData(e.target));
            showToast('Thành công', 'Đã đổi ngày/giờ khám cho bé.', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (err) {
            showToast('Không thể đổi lịch', err.message, 'error');
        }
    });
    function kcOpenCancelModal(a) {
        document.getElementById('ca-id').value = a.db_id;
        document.getElementById('ca-reason').value = '';
        document.getElementById('ca-summary').innerHTML = `
            <div><strong>Bé:</strong> ${escapeHtml(a.patient)} · <span class="font-semibold">${escapeHtml(a.appointment_type)}</span></div>
            <div><strong>Thời gian:</strong> ${escapeHtml(a.time_range)} ngày ${escapeHtml(a.date)}</div>
            <div><strong>Bác sĩ:</strong> ${escapeHtml(a.doctor)}</div>`;
        openModal('cancel-appt-modal');
    }
    document.getElementById('cancel-appt-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=cancel_appointment', new FormData(e.target));
            showToast('Đã hủy lịch hẹn', 'Trạng thái đã chuyển sang Đã hủy.', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (err) {
            showToast('Không thể hủy', err.message, 'error');
        }
    });

    // Đồng bộ 2 chiều real-time an toàn (hiện thanh thông báo nổi, không làm mất dữ liệu đang nhập)
    if (window.KcSyncWatcher) {
        KcSyncWatcher.start({
            endpoint: 'index.php?page=customer&action=sync_state',
            initialTick: _custHomeSyncTick,
            intervalMs: 6000,
            label: 'Lịch hẹn của bé vừa có cập nhật mới từ phòng khám',
        });
    }
    </script>
</body>
</html>
