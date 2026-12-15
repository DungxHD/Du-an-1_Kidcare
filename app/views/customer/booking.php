<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Đặt lịch khám') ?> — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Đặt Lịch Khám Cho Bé</h1>
            </div>
        </div>

        <?php $bookableCustDoctors = $doctors ?? []; ?>
        <form id="kc-cust-booking-form" class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-6">
            <input type="hidden" name="appointment_type" id="cust-book-type" value="Khám thường">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dominant-border">
                <div class="text-xs text-slate-600">Chọn đặt lịch mới hoặc xem lịch tái khám của bé.</div>
                <div class="inline-flex p-1 rounded-2xl bg-dominant-bg border border-dominant-border gap-1">
                    <button type="button" id="cust-mode-btn-new" onclick="kcSetCustBookingMode('new')" class="px-4 py-2 rounded-xl text-xs font-bold bg-secondary text-white shadow-sm cursor-pointer">Đặt lịch mới</button>
                    <button type="button" id="cust-mode-btn-reexam" onclick="kcSetCustBookingMode('reexam')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-secondary cursor-pointer">Lịch tái khám (<?= count($reexams ?? []) ?>)</button>
                </div>
            </div>

            <!-- Khung xem Lịch tái khám chỉ đọc (ẩn form đặt lịch khi bấm Lịch tái khám) -->
            <div id="cust-reexam-view" class="hidden p-4 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-bold text-orange-900">Lịch Tái Khám</div>
                    <button type="button" onclick="kcSetCustBookingMode('new')" class="px-3 py-1.5 rounded-xl bg-white border border-orange-200 text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">← Quay lại đặt lịch mới</button>
                </div>
                <?php if (empty($reexams)): ?>
                    <div class="p-5 rounded-xl bg-white border border-orange-200 text-center text-xs text-slate-500">Hiện chưa có lịch tái khám nào.</div>
                <?php else: ?>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <?php foreach ($reexams as $rx): ?>
                            <div class="p-4 rounded-2xl bg-white border border-orange-200 space-y-1.5 text-xs shadow-sm min-w-0">
                                <div class="font-bold text-sm text-slate-900 break-words"><?= htmlspecialchars($rx['child_name'] ?? '') ?></div>
                                <div class="text-secondary font-semibold break-words">Thời gian khám: <?= htmlspecialchars(($rx['date'] ?? '') . (!empty($rx['time_range']) ? (' · ' . $rx['time_range']) : '')) ?></div>
                                <div class="text-slate-700 break-words">Bác sĩ sẽ khám: <strong><?= htmlspecialchars($rx['doctor'] ?? '') ?></strong><?= !empty($rx['room']) ? ' · ' . htmlspecialchars($rx['room']) : '' ?></div>
                                <?php if (!empty($rx['diagnosis'])): ?>
                                    <div class="text-slate-500 break-words">Nội dung: <?= htmlspecialchars($rx['diagnosis']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div id="cust-book-form-fields" class="space-y-6">
            <!-- Step 1: Select Completed Child or Enter New Child Inline -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">1</span>
                        Chọn Bé đã khám xong hoặc Nhập thông tin bé mới
                    </label>
                    <span class="text-[11px] text-slate-500">Hồ sơ bé mới sẽ tự hiển thị sau khi bé khám xong</span>
                </div>
                <?php if (empty($children)): ?>
                    <input type="radio" name="child_id" value="new" checked class="hidden cust-child-radio">
                <?php else: ?>
                    <div id="cust-book-children-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-3">
                        <?php foreach ($children as $idx => $c): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="child_id" value="<?= (int)$c['id'] ?>" onchange="kcToggleCustNewChild()" class="peer sr-only cust-child-radio" <?= $idx === 0 ? 'checked' : '' ?>>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 peer-checked:border-accent peer-checked:bg-accent-light/40 peer-checked:ring-2 peer-checked:ring-accent/20 transition flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($c['avatar']) ?></span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($c['name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($c['gender'] ?? 'Nam') ?> · <?= htmlspecialchars($c['dob'] ?: $c['age']) ?><?= !empty($c['weight']) ? ' · ' . htmlspecialchars($c['weight']) . ' kg' : '' ?></div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="child_id" value="new" onchange="kcToggleCustNewChild()" class="peer sr-only cust-child-radio">
                            <div class="p-4 rounded-2xl border border-dashed border-secondary/50 bg-secondary-light/20 peer-checked:border-accent peer-checked:bg-accent-light/40 peer-checked:ring-2 peer-checked:ring-accent/20 transition flex items-center gap-3 h-full">
                                <span class="w-10 h-10 rounded-xl bg-accent text-white text-sm font-bold flex items-center justify-center shrink-0">+</span>
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-secondary truncate">Nhập bé mới</div>
                                    <div class="text-xs text-slate-500">Điền thông tin trực tiếp</div>
                                </div>
                            </div>
                        </label>
                    </div>
                <?php endif; ?>

                <div id="cust-new-child-wrap" class="<?= empty($children) ? '' : 'hidden' ?> p-4 rounded-2xl border border-secondary/30 bg-secondary-light/25 grid sm:grid-cols-2 gap-3 text-xs">
                    <div class="sm:col-span-2 font-bold text-secondary">Thông tin bé mới cần đặt lịch</div>
                    <div><label class="block font-bold text-slate-700 mb-1">Họ tên bé *</label><input type="text" name="new_child_name" id="cust-new-child-name" placeholder="VD: Bé Nguyễn Gia Bảo" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                    <div><label class="block font-bold text-slate-700 mb-1">Ngày sinh bé *</label><input type="date" name="new_child_dob" id="cust-new-child-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                    <div><label class="block font-bold text-slate-700 mb-1">Giới tính bé *</label><select name="new_child_gender" id="cust-new-child-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                    <div><label class="block font-bold text-slate-700 mb-1">Mã định danh <span class="font-normal text-slate-400">(Tùy chọn)</span></label><input type="text" name="new_child_national_id" id="cust-new-child-nid" placeholder="Không bắt buộc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                </div>
            </div>

            <!-- Step 2: Date & Slot Picker -->
            <div class="pt-4 border-t border-dominant-border space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">2</span>
                        Ngày Khám &amp; Khung Giờ Dự Kiến
                    </label>
                    <input type="date" name="booking_date" id="cust-book-date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcLoadBookingSlots()"
                        class="px-4 py-2.5 rounded-xl border border-dominant-border bg-white text-sm font-medium focus:outline-none focus:border-secondary">
                </div>
                <input type="hidden" name="slot_time" id="cust-book-slot">
                <div id="cust-slots-grid"></div>
            </div>

            <!-- Step 3: Select Doctor(s) -->
            <div class="pt-4 border-t border-dominant-border space-y-4">
                <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">3</span>
                    Bác Sĩ Phụ Trách
                </label>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Chọn bác sĩ (tùy chọn)</label>
                    <button type="button" id="cust-doctor-toggle-btn" onclick="kcToggleCustDoctorsPanel()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                        <span id="cust-doctor-btn-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                        <span class="flex items-center gap-1.5 shrink-0">
                            <span id="cust-book-doctor-count" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                        </span>
                    </button>
                    <p class="text-[11px] text-slate-400 mt-1">Chỉ hiển thị bác sĩ còn trống lịch đúng khung giờ bạn đã chọn ở trên; bác sĩ đã kín lịch sẽ bị mờ đi và không thể chọn.</p>
                </div>

                <div id="cust-doctors-wrap" class="hidden p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-secondary">Bác sĩ đang nhận lịch</span>
                        <button type="button" onclick="kcClearCustDoctors()" class="text-xs font-bold text-slate-500 hover:text-rose-600 cursor-pointer">Bỏ chọn</button>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-2.5">
                        <?php foreach ($bookableCustDoctors as $d): ?>
                            <label class="flex items-center gap-3 p-3 rounded-2xl border border-dominant-border bg-white hover:border-accent cursor-pointer transition">
                                <input type="checkbox" name="doctor_ids[]" value="<?= (int)$d['id'] ?>" data-doc-name="<?= htmlspecialchars($d['name']) ?>"
                                       onchange="kcOnDoctorPickChange()" class="cust-book-doctor-pick w-4 h-4 accent-emerald-600 cursor-pointer">
                                <span class="flex-1 min-w-0">
                                    <span class="block font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                    <span class="block text-xs text-slate-500">Phí khám: <?= formatMoney($d['price']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Step 4: Notes & Submit -->
            <div class="pt-4 border-t border-dominant-border">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú</label>
                <textarea name="notes" rows="2" placeholder="VD: Bé sốt 38.5°C, ho khan về đêm, mới uống hạ sốt lúc 7h..." class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="calendar-check-2" class="w-5 h-5"></i> Đặt Lịch Ngay
            </button>
            </div>
        </form>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    let _custLastSchedule = null;
    let _custBaseSchedule = null;
    let _custBookingMode = 'new';

    function kcPickedDoctorIds() {
        return Array.from(document.querySelectorAll('.cust-book-doctor-pick:checked')).map(cb => cb.value);
    }
    function kcRefreshCustBookingSummary() {
        const picked = Array.from(document.querySelectorAll('.cust-book-doctor-pick:checked'));
        const typeInp = document.getElementById('cust-book-type');
        const lbl = document.getElementById('cust-doctor-btn-label');
        const badge = document.getElementById('cust-book-doctor-count');
        if (typeInp) {
            typeInp.value = picked.length > 0 ? 'Đích danh BS' : 'Khám thường';
        }
        if (lbl) lbl.textContent = picked.length > 0 ? picked.map(cb => cb.dataset.docName || 'Bác sĩ').join(', ') : 'Chọn bác sĩ';
        if (badge) {
            if (picked.length > 0) {
                badge.textContent = `${picked.length} BS`;
                badge.className = 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold shrink-0';
            } else {
                badge.textContent = '';
                badge.className = 'hidden';
            }
        }
    }
    function kcToggleCustDoctorsPanel(forceOpen = null) {
        const wrap = document.getElementById('cust-doctors-wrap');
        if (!wrap) return;
        const show = (forceOpen !== null) ? Boolean(forceOpen) : wrap.classList.contains('hidden');
        wrap.classList.toggle('hidden', !show);
    }
    function kcClearCustDoctors() {
        document.querySelectorAll('.cust-book-doctor-pick').forEach(cb => { cb.checked = false; });
        kcOnDoctorPickChange();
    }
    function kcSetCustBookingMode(mode) {
        _custBookingMode = (mode === 'reexam') ? 'reexam' : 'new';
        const btnNew = document.getElementById('cust-mode-btn-new');
        const btnRe = document.getElementById('cust-mode-btn-reexam');
        if (btnNew) btnNew.className = 'px-4 py-2 rounded-xl text-xs font-bold cursor-pointer ' + (_custBookingMode === 'new' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        if (btnRe) btnRe.className = 'px-4 py-2 rounded-xl text-xs font-bold cursor-pointer ' + (_custBookingMode === 'reexam' ? 'bg-accent text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        document.getElementById('cust-book-form-fields')?.classList.toggle('hidden', _custBookingMode === 'reexam');
        document.getElementById('cust-reexam-view')?.classList.toggle('hidden', _custBookingMode !== 'reexam');
        kcRefreshCustBookingSummary();
        if (_custBookingMode === 'new') kcOnDoctorPickChange();
    }

    function kcToggleCustNewChild() {
        const checked = document.querySelector('.cust-child-radio:checked');
        const isNew = !checked || checked.value === 'new';
        const wrap = document.getElementById('cust-new-child-wrap');
        const nInp = document.getElementById('cust-new-child-name');
        const dInp = document.getElementById('cust-new-child-dob');
        if (wrap) wrap.classList.toggle('hidden', !isNew);
        if (nInp) { nInp.required = isNew; nInp.disabled = !isNew; }
        if (dInp) { dInp.required = isNew; dInp.disabled = !isNew; }
    }

    function kcOnDoctorPickChange() {
        kcRefreshCustBookingSummary();
        kcLoadBookingSlots();
    }

    async function kcLoadBookingSlots() {
        const ids = kcPickedDoctorIds();
        const date = document.getElementById('cust-book-date').value;
        const grid = document.getElementById('cust-slots-grid');
        if (!grid || !window.KcBookingFlow) return;
        grid.innerHTML = '<div class="text-xs text-slate-400 py-3">Đang tải lịch khám &amp; khung giờ trống...</div>';
        try {
            const sch = await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=slots_schedule',
                date,
                doctors: ids,
            });
            _custLastSchedule = sch;
            _custBaseSchedule = ids.length === 0 ? sch : await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=slots_schedule',
                date,
                doctors: [],
            });
            const slotEl = document.getElementById('cust-book-slot');
            // Giữ khung giờ hiện tại nếu vẫn hợp lệ, ngược lại tự chọn slot mở đầu tiên
            let current = slotEl.value;
            let stillValid = false;
            let firstOpen = '';
            (sch.shifts || []).forEach(sh => {
                (sh.slots || []).forEach(sl => {
                    if (!sl.disabled) {
                        if (!firstOpen) firstOpen = sl.time_start;
                        if (sl.time_start === current) stillValid = true;
                    }
                });
            });
            slotEl.value = stillValid ? current : firstOpen;
            KcBookingFlow.renderShiftGrid(grid, sch, {
                selectedTime: slotEl.value,
                doctorCount: ids.length,
                onSelectSlot: (timeStart) => {
                    slotEl.value = timeStart;
                    KcBookingFlow.renderShiftGrid(grid, sch, {
                        selectedTime: timeStart,
                        doctorCount: ids.length,
                        onSelectSlot: (t2) => {
                            slotEl.value = t2;
                            kcLoadBookingSlots();
                        },
                    });
                    kcApplyCustDoctorAvailability();
                },
            });
            kcApplyCustDoctorAvailability();
        } catch (err) {
            grid.innerHTML = `<div class="text-xs text-red-600 py-2">${escapeHtml(err.message)}</div>`;
        }
    }

    function kcApplyCustDoctorAvailability() {
        const slotEl = document.getElementById('cust-book-slot');
        const btn = document.getElementById('cust-doctor-toggle-btn');
        const timeVal = slotEl?.value || '';
        KcBookingFlow.setDoctorPickerEnabled(btn, !!timeVal);
        if (!timeVal) {
            KcBookingFlow.applyDoctorAvailability('.cust-book-doctor-pick', null, '');
            kcRefreshCustBookingSummary();
            return;
        }
        const unchecked = KcBookingFlow.applyDoctorAvailability('.cust-book-doctor-pick', _custBaseSchedule, timeVal);
        kcRefreshCustBookingSummary();
        if (unchecked) kcLoadBookingSlots();
    }

    async function kcSubmitCustBookingForm(form, confirmReplace = false) {
        const slotVal = document.getElementById('cust-book-slot').value;
        if (!slotVal) {
            const msg = (_custLastSchedule && _custLastSchedule.walkin_notice)
                ? _custLastSchedule.walkin_notice
                : 'Vui lòng chọn khung giờ thuộc ca đang mở.';
            showToast('Chưa có khung giờ hợp lệ', msg, 'warning');
            return;
        }
        const fd = new FormData(form);
        if (confirmReplace) fd.append('confirm_replace', '1');
        try {
            const res = await kcPost('index.php?page=customer&action=booking_submit', fd);
            if (res.conflict && res.existing) {
                const dateVn = fd.get('booking_date');
                KcBookingFlow.showConflictModal(res.existing, dateVn, slotVal, () => kcSubmitCustBookingForm(form, true));
                return;
            }
            const legs = res.appointments || [res.appointment];
            const first = legs[0];
            KcBookingFlow.showConfirmationModal({
                child_name: first.patient,
                child_dob: first.dob_vn || '',
                child_gender: first.gender || '',
                national_id: first.national_id || '',
                date: first.date,
                shift_label: first.shift_label,
                time_range: first.time_range,
                appointment_type: first.appointment_type,
                doctor_summary: legs.map(l => `${l.doctor} (${l.time_range})`).join(' → '),
                notes: first.customer_note,
                status_label: first.workflow_status_label || 'Đã đặt lịch',
            }, () => {
                location.href = 'index.php?page=customer&action=account&tab=appointments';
            });
        } catch (err) {
            showToast('Đặt lịch thất bại', err.message, 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        kcToggleCustNewChild();
        const preDoc = new URLSearchParams(location.search).get('doctor_id');
        if (preDoc) {
            const cb = document.querySelector(`.cust-book-doctor-pick[value="${preDoc}"]`);
            if (cb) {
                cb.checked = true;
                kcToggleCustDoctorsPanel(true);
            }
        }
        kcOnDoctorPickChange();
    });

    document.getElementById('kc-cust-booking-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        kcSubmitCustBookingForm(e.target, false);
    });
    </script>
</body>
</html>
