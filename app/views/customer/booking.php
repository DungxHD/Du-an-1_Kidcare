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
            <a href="index.php?page=customer&action=account&tab=appointments" class="px-4 py-2 rounded-xl border border-dominant-border bg-white text-xs font-bold text-secondary hover:bg-secondary-light transition flex items-center gap-1.5">
                <i data-lucide="calendar-check" class="w-4 h-4"></i> Lịch hẹn đã đặt (<?= count($upcomingAppts ?? []) ?>)
            </a>
        </div>

        <?php $bookableCustDoctors = $doctors ?? []; ?>
        <form id="kc-cust-booking-form" class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-6">
            <input type="hidden" name="appointment_type" id="cust-book-type" value="Khám thường">
            <?php if (!empty($reexams) || !empty($pastVisits)): ?>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dominant-border">
                    <div class="text-xs text-slate-600">Chọn đặt lịch mới hoặc đặt lịch tái khám theo hẹn của bác sĩ / lượt khám cũ.</div>
                    <div class="inline-flex p-1 rounded-2xl bg-dominant-bg border border-dominant-border gap-1">
                        <button type="button" id="cust-mode-btn-new" onclick="kcSetCustBookingMode('new')" class="px-4 py-2 rounded-xl text-xs font-bold bg-secondary text-white shadow-sm cursor-pointer">Đặt lịch mới</button>
                        <button type="button" id="cust-mode-btn-reexam" onclick="kcSetCustBookingMode('reexam')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-secondary cursor-pointer">Đặt lịch tái khám (<?= count($reexams ?: $pastVisits) ?>)</button>
                    </div>
                </div>
            <?php endif; ?>
            <!-- Step 1: Select Child (hoặc đặt trước chưa có hồ sơ bé) -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">1</span>
                        Chọn Hồ Sơ Bệnh Nhi
                    </label>
                    <button type="button" onclick="openModal('modal-cust-book-add-child')" class="text-xs font-bold text-accent hover:underline cursor-pointer">+ Thêm hồ sơ bé</button>
                </div>
                <?php if (empty($children)): ?>
                    <div id="cust-book-empty-child">
                        <input type="hidden" name="child_id" id="cust-book-empty-child-inp" value="0">
                        <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-xs text-sky-900 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <strong>Tài khoản chưa có hồ sơ bé:</strong> Hệ thống vẫn cho phép bạn đặt lịch ngay (lưu tạm <em>Chưa có thông tin bé</em> để Lễ tân bổ sung khi đến khám), hoặc bạn có thể thêm hồ sơ bé ngay tại đây.
                            </div>
                            <button type="button" onclick="openModal('modal-cust-book-add-child')" class="px-3.5 py-2 rounded-xl bg-secondary text-white font-bold shrink-0 cursor-pointer">Thêm Hồ sơ Bé</button>
                        </div>
                    </div>
                    <div id="cust-book-children-grid" class="hidden grid sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
                <?php else: ?>
                    <div id="cust-book-children-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <?php foreach ($children as $idx => $c): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="child_id" value="<?= (int)$c['id'] ?>" class="peer sr-only" <?= $idx === 0 ? 'checked' : '' ?> onchange="kcPrefillBookingPastDoctor()">
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 peer-checked:border-accent peer-checked:bg-accent-light/40 peer-checked:ring-2 peer-checked:ring-accent/20 transition flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($c['avatar']) ?></span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($c['name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($c['age']) ?><?= !empty($c['weight']) ? ' · Gần nhất ' . htmlspecialchars($c['weight']) . ' kg' : '' ?></div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Select Doctor(s) -->
            <div class="pt-4 border-t border-dominant-border space-y-4">
                <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">2</span>
                    Bác Sĩ Phụ Trách
                </label>

                <?php if (!empty($reexams) || !empty($pastVisits)): ?>
                    <div id="cust-reexam-wrap" class="hidden p-4 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-3">
                        <?php if (!empty($reexams)): ?>
                            <div class="text-xs font-bold text-orange-900">Lịch Tái Khám Được Bác Sĩ / Nhân Viên Hẹn Trước</div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <?php foreach ($reexams as $rx): ?>
                                    <div class="p-3 rounded-xl bg-white border border-orange-200 flex items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($rx['child_name']) ?> · <?= htmlspecialchars($rx['doctor']) ?></div>
                                            <div class="text-[11px] text-orange-800">Hẹn: <?= htmlspecialchars($rx['date']) ?></div>
                                        </div>
                                        <button type="button" onclick="kcApplyCustReexam(<?= json_attr($rx) ?>)" class="px-2.5 py-1 rounded-lg bg-accent text-white text-[11px] font-bold shrink-0 cursor-pointer">Chọn</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($pastVisits)): ?>
                            <div>
                                <label class="block text-xs font-bold text-orange-900 mb-1">Hoặc chọn lượt khám cũ cần tái khám (tự gợi ý Bác sĩ cũ)</label>
                                <select name="ma_luot_kham_truoc" id="cust-past-visit-select" onchange="kcOnPickCustPastVisit(this)" class="w-full px-3.5 py-2.5 rounded-xl border border-orange-200 bg-white text-xs">
                                    <option value="">— Chọn lượt khám trước (tùy chọn) —</option>
                                    <?php foreach ($pastVisits as $pv): ?>
                                        <option value="<?= (int)($pv['id'] ?? 0) ?>" data-doc-id="<?= (int)($pv['doctor_id'] ?? 0) ?>" data-child-id="<?= (int)($pv['patient_id'] ?? 0) ?>"><?= htmlspecialchars(($pv['date'] ?? '') . ' · ' . ($pv['child_name'] ?? '') . ' · ' . ($pv['doctor'] ?? '') . ' — ' . ($pv['diagnosis'] ?? '')) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Chuyên khoa mong muốn (Tùy chọn)</label>
                        <select name="specialty" id="cust-book-spec" onchange="kcLoadBookingSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border bg-white text-sm">
                            <option value="">Tất cả chuyên khoa Nhi</option>
                            <?php foreach ($specialties ?? [] as $sp): $spName = is_array($sp) ? (string)($sp['name'] ?? '') : (string)$sp; ?>
                                <option value="<?= htmlspecialchars($spName) ?>"><?= htmlspecialchars($spName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Chọn bác sĩ (Bỏ trống = Khám thường)</label>
                        <button type="button" onclick="kcToggleCustDoctorsPanel()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                            <span id="cust-doctor-btn-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                            <span class="flex items-center gap-1.5 shrink-0">
                                <span id="cust-book-doctor-count" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                            </span>
                        </button>
                    </div>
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
                                    <span class="block text-xs text-slate-500"><?= htmlspecialchars($d['specialty']) ?> · <?= formatMoney($d['price']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Step 3: Date & Slot Picker -->
            <div class="pt-4 border-t border-dominant-border space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">3</span>
                        Ngày Khám &amp; Khung Giờ Dự Kiến
                    </label>
                    <input type="date" name="booking_date" id="cust-book-date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcLoadBookingSlots()"
                        class="px-4 py-2.5 rounded-xl border border-dominant-border bg-white text-sm font-medium focus:outline-none focus:border-secondary">
                </div>
                <input type="hidden" name="slot_time" id="cust-book-slot">
                <div id="cust-slots-grid"></div>
            </div>

            <!-- Step 4: Notes & Submit -->
            <div class="pt-4 border-t border-dominant-border">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú</label>
                <textarea name="notes" rows="2" placeholder="VD: Bé sốt 38.5°C, ho khan về đêm, mới uống hạ sốt lúc 7h..." class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="calendar-check-2" class="w-5 h-5"></i> Đặt Lịch Ngay
            </button>
        </form>
    </main>

    <!-- Inline Add Child Modal (Form KH-04) -->
    <div id="modal-cust-book-add-child" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Thêm Hồ Sơ Bệnh Nhi</h3>
                <button type="button" data-modal-close="modal-cust-book-add-child" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="cust-book-add-child-form" class="space-y-3 text-xs">
                <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                </div>
                <div><label class="font-bold block mb-1">Ghi chú hồ sơ bé (Dị ứng / Bệnh nền / Đặc thù — tùy chọn)</label><textarea name="ghi_chu_ho_so" rows="2" placeholder="VD: Dị ứng Penicillin, bệnh nền..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-800">
                    Cân nặng &amp; Chiều cao sẽ được đo và cập nhật thực tế tại mỗi lượt khám.
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm cursor-pointer">Lưu hồ sơ &amp; Chọn bé</button>
            </form>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    let _custLastSchedule = null;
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
            typeInp.value = (_custBookingMode === 'reexam') ? 'Tái khám' : (picked.length > 0 ? 'Đích danh BS' : 'Khám thường');
        }
        if (lbl) lbl.textContent = picked.length > 0 ? picked.map(cb => cb.dataset.docName || 'Bác sĩ').join(', ') : 'Chọn bác sĩ';
        if (badge) {
            if (_custBookingMode === 'reexam') {
                badge.textContent = picked.length > 0 ? `Tái khám · ${picked.length} BS` : 'Tái khám';
                badge.className = 'px-2 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[11px] font-bold shrink-0';
            } else if (picked.length > 0) {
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
        document.getElementById('cust-reexam-wrap')?.classList.toggle('hidden', _custBookingMode !== 'reexam');
        if (_custBookingMode === 'reexam') kcPrefillBookingPastDoctor();
        kcOnDoctorPickChange();
    }
    function kcApplyCustReexam(rx) {
        if (!rx) return;
        if (rx.patient_id) {
            const childRadio = document.querySelector(`input[type="radio"][name="child_id"][value="${rx.patient_id}"]`);
            if (childRadio) childRadio.checked = true;
        }
        let matched = false;
        document.querySelectorAll('.cust-book-doctor-pick').forEach(cb => {
            const hit = (rx.doctor_id && cb.value === String(rx.doctor_id)) || (rx.doctor && cb.dataset.docName === rx.doctor);
            cb.checked = hit;
            if (hit) matched = true;
        });
        if (matched) kcToggleCustDoctorsPanel(true);
        kcOnDoctorPickChange();
    }
    function kcOnPickCustPastVisit(sel) {
        const opt = sel.selectedOptions && sel.selectedOptions[0];
        if (!opt) return;
        const docId = opt.getAttribute('data-doc-id') || '';
        const cId = opt.getAttribute('data-child-id');
        if (cId) {
            const childRadio = document.querySelector(`input[type="radio"][name="child_id"][value="${cId}"]`);
            if (childRadio) childRadio.checked = true;
        }
        if (docId && docId !== '0') {
            document.querySelectorAll('.cust-book-doctor-pick').forEach(cb => {
                cb.checked = (cb.value === docId);
            });
            kcToggleCustDoctorsPanel(true);
        }
        kcOnDoctorPickChange();
    }
    function kcPrefillBookingPastDoctor() {
        if (_custBookingMode !== 'reexam') return;
        const checkedChild = document.querySelector('input[type="radio"][name="child_id"]:checked')?.value || '';
        const pvSel = document.getElementById('cust-past-visit-select');
        if (!pvSel) return;
        const hit = Array.from(pvSel.options).find(o => o.getAttribute('data-child-id') === checkedChild);
        if (hit && hit.value) {
            pvSel.value = hit.value;
            kcOnPickCustPastVisit(pvSel);
        }
    }

    document.getElementById('cust-book-add-child-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=add_child', new FormData(e.target));
            const child = res.child;
            if (child && child.id) {
                const emptyBox = document.getElementById('cust-book-empty-child');
                const emptyInp = document.getElementById('cust-book-empty-child-inp');
                if (emptyBox) emptyBox.classList.add('hidden');
                if (emptyInp) emptyInp.disabled = true;
                const grid = document.getElementById('cust-book-children-grid');
                if (grid) {
                    grid.classList.remove('hidden');
                    const lbl = document.createElement('label');
                    lbl.className = 'cursor-pointer';
                    lbl.innerHTML = `<input type="radio" name="child_id" value="${child.id}" class="peer sr-only" checked onchange="kcPrefillBookingPastDoctor()">
                        <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 peer-checked:border-accent peer-checked:bg-accent-light/40 peer-checked:ring-2 peer-checked:ring-accent/20 transition flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0">${escapeHtml(child.avatar || 'BE')}</span>
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-slate-900 truncate">${escapeHtml(child.name)}</div>
                                <div class="text-xs text-slate-500">${escapeHtml(child.age || '')}</div>
                            </div>
                        </div>`;
                    grid.appendChild(lbl);
                }
            }
            closeModal('modal-cust-book-add-child');
            e.target.reset();
            showToast('Đã thêm hồ sơ bé!', 'Bé đã được chọn cho lịch hẹn.', 'success');
        } catch (err) { showToast('Không thể thêm bé', err.message, 'error'); }
    });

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
        const spec = document.getElementById('cust-book-spec')?.value || '';
        try {
            const sch = await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=slots_schedule',
                date,
                doctors: ids,
                specialty: spec,
            });
            _custLastSchedule = sch;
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
                },
            });
        } catch (err) {
            grid.innerHTML = `<div class="text-xs text-red-600 py-2">${escapeHtml(err.message)}</div>`;
        }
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
                date: first.date,
                shift_label: first.shift_label,
                time_range: first.time_range,
                appointment_type: first.appointment_type,
                doctor_summary: legs.map(l => `${l.doctor} (${l.time_range})`).join(' → '),
                notes: first.customer_note,
                status_label: first.workflow_status_label || 'Đã đặt lịch',
            }, () => {
                location.href = 'index.php?page=customer&action=home_appointments';
            });
        } catch (err) {
            showToast('Đặt lịch thất bại', err.message, 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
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
