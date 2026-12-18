<?php
$phu_huynh = $phu_huynh ?? [];
$danh_sach_be = $danh_sach_be ?? [];
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$lich_tai_kham = $lich_tai_kham ?? [];
$dang_bi_khoa = !empty($phu_huynh['dang_bi_khoa']);
$ly_do_khoa = (string)($phu_huynh['ly_do_khoa'] ?? '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Đặt lịch khám trực tuyến') ?> — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-display font-extrabold text-2xl text-secondary">Đặt Lịch Khám Cho Bé</h1>
            <a href="index.php?page=customer&action=tai_khoan&tab=lich_hen" class="px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                Xem lịch hẹn của tôi →
            </a>
        </div>

        <?php if ($dang_bi_khoa): ?>
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-xs sm:text-sm flex items-start gap-3">
                <i data-lucide="shield-alert" class="w-5 h-5 text-red-600 shrink-0 mt-0.5"></i>
                <div>
                    <div class="font-bold">Tài khoản phụ huynh hiện đang tạm khóa quyền đặt lịch trực tuyến</div>
                    <?php if ($ly_do_khoa !== ''): ?>
                        <div class="mt-0.5 text-red-800">Lý do: <?= htmlspecialchars($ly_do_khoa) ?></div>
                    <?php endif; ?>
                    <div class="mt-1 text-[11px] text-red-700">Vui lòng liên hệ quầy Lễ tân hoặc gọi tổng đài phòng khám để được hỗ trợ mở khóa.</div>
                </div>
            </div>
        <?php endif; ?>

        <form id="kc-cust-booking-form" class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-6">
            <input type="hidden" name="hinh_thuc_kham" id="cust-book-type" value="Khám thường">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dominant-border">
                <div class="text-xs text-slate-600">Chọn đặt lịch mới hoặc xem lịch tái khám do bác sĩ hẹn.</div>
                <div class="inline-flex p-1 rounded-2xl bg-dominant-bg border border-dominant-border gap-1">
                    <button type="button" id="cust-mode-btn-new" onclick="kcSetCustBookingMode('new')" class="px-4 py-2 rounded-xl text-xs font-bold bg-secondary text-white shadow-sm cursor-pointer">Đặt lịch mới</button>
                    <button type="button" id="cust-mode-btn-reexam" onclick="kcSetCustBookingMode('reexam')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-secondary cursor-pointer">Lịch tái khám (<?= count($lich_tai_kham) ?>)</button>
                </div>
            </div>

            <div id="cust-reexam-view" class="hidden p-4 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-bold text-orange-900">Lịch Tái Khám</div>
                    <button type="button" onclick="kcSetCustBookingMode('new')" class="px-3 py-1.5 rounded-xl bg-white border border-orange-200 text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">← Quay lại đặt lịch mới</button>
                </div>
                <?php if (empty($lich_tai_kham)): ?>
                    <div class="p-5 rounded-xl bg-white border border-orange-200 text-center text-xs text-slate-500">Hiện chưa có lịch tái khám nào.</div>
                <?php else: ?>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <?php foreach ($lich_tai_kham as $tk): ?>
                            <div class="p-4 rounded-2xl bg-white border border-orange-200 space-y-1.5 text-xs shadow-sm min-w-0">
                                <div class="font-bold text-sm text-slate-900 break-words"><?= htmlspecialchars((string)($tk['child_name'] ?? '')) ?></div>
                                <div class="text-secondary font-semibold break-words">Thời gian khám: <?= htmlspecialchars((string)($tk['date'] ?? '') . (!empty($tk['time_range']) ? (' · ' . $tk['time_range']) : '')) ?></div>
                                <div class="text-slate-700 break-words">Bác sĩ: <strong><?= htmlspecialchars((string)($tk['doctor'] ?? '')) ?></strong><?= !empty($tk['room']) ? ' · ' . htmlspecialchars((string)$tk['room']) : '' ?></div>
                                <?php if (!empty($tk['diagnosis'])): ?>
                                    <div class="text-slate-500 break-words">Nội dung: <?= htmlspecialchars((string)$tk['diagnosis']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div id="cust-book-form-fields" class="space-y-6">
                <div class="grid sm:grid-cols-2 gap-3.5 p-4 rounded-2xl bg-dominant-bg/70 border border-dominant-border">
                    <div class="sm:col-span-2 text-xs font-bold text-secondary flex items-center gap-1.5">
                        <i data-lucide="user-check" class="w-4 h-4"></i>
                        <span>Thông tin phụ huynh liên hệ (tự động từ tài khoản)</span>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Họ tên phụ huynh</label>
                        <input type="text" value="<?= htmlspecialchars((string)($phu_huynh['ho_va_ten'] ?? '')) ?>" readonly disabled
                            class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 text-sm font-semibold cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Số điện thoại liên hệ</label>
                        <input type="text" value="<?= htmlspecialchars((string)($phu_huynh['so_dien_thoai'] ?? '')) ?>" readonly disabled
                            class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 text-sm font-semibold cursor-not-allowed">
                    </div>
                </div>

                <!-- Bước 1: Chọn bé đã khám xong hoặc nhập bé mới -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">1</span>
                            Chọn Bé đã khám xong hoặc Nhập thông tin bé mới
                        </label>
                        <span class="text-[11px] text-slate-500">Hồ sơ bé mới sẽ tự hiển thị sau khi bé khám xong</span>
                    </div>
                    <?php if (empty($danh_sach_be)): ?>
                        <input type="radio" name="ma_benh_nhi" value="moi" checked class="hidden cust-child-radio">
                    <?php else: ?>
                        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-3">
                            <?php foreach ($danh_sach_be as $idx => $be): ?>
                                <label class="cursor-pointer">
                                    <input type="radio" name="ma_benh_nhi" value="<?= (int)$be['ma_benh_nhi'] ?>" onchange="kcToggleCustNewChild()" class="peer sr-only cust-child-radio" <?= $idx === 0 ? 'checked' : '' ?>>
                                    <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 peer-checked:border-accent peer-checked:bg-accent-light/40 peer-checked:ring-2 peer-checked:ring-accent/20 transition flex items-center gap-3">
                                        <span class="w-10 h-10 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($be['anh_dai_dien']) ?></span>
                                        <div class="min-w-0">
                                            <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($be['ho_ten_be']) ?></div>
                                            <div class="text-xs text-slate-500"><?= htmlspecialchars($be['gioi_tinh']) ?> · <?= htmlspecialchars($be['ngay_sinh'] ?: $be['tuoi_hien_thi']) ?></div>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="ma_benh_nhi" value="moi" onchange="kcToggleCustNewChild()" class="peer sr-only cust-child-radio">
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

                    <div id="cust-new-child-wrap" class="<?= empty($danh_sach_be) ? '' : 'hidden' ?> p-4 rounded-2xl border border-secondary/30 bg-secondary-light/25 grid sm:grid-cols-2 gap-3 text-xs">
                        <div class="sm:col-span-2 font-bold text-secondary">Thông tin bé mới cần đặt lịch</div>
                        <div><label class="block font-bold text-slate-700 mb-1">Họ tên bé *</label><input type="text" name="ho_ten_be_moi" id="cust-new-child-name" placeholder="VD: Bé Nguyễn Gia Bảo" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                        <div><label class="block font-bold text-slate-700 mb-1">Ngày sinh bé *</label><input type="date" name="ngay_sinh_be_moi" id="cust-new-child-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                        <div><label class="block font-bold text-slate-700 mb-1">Giới tính bé *</label><select name="gioi_tinh_be_moi" id="cust-new-child-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                        <div><label class="block font-bold text-slate-700 mb-1">Mã định danh <span class="font-normal text-slate-400">(Tùy chọn)</span></label><input type="text" name="ma_dinh_danh_be_moi" id="cust-new-child-nid" placeholder="Không bắt buộc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                        <div class="sm:col-span-2"><label class="block font-bold text-slate-700 mb-1">Lưu ý sức khỏe (nếu có)</label><input type="text" name="luu_y_suc_khoe_be_moi" placeholder="Dị ứng thuốc, bệnh nền..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                    </div>
                </div>

                <!-- Bước 2: Ngày khám & Khung giờ -->
                <div class="pt-4 border-t border-dominant-border space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">2</span>
                            Ngày Khám &amp; Khung Giờ Dự Kiến
                        </label>
                        <input type="date" name="ngay_hen_kham" id="cust-book-date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcLoadBookingSlots()"
                            class="px-4 py-2.5 rounded-xl border border-dominant-border bg-white text-sm font-medium focus:outline-none focus:border-secondary">
                    </div>
                    <input type="hidden" name="khung_gio_hen" id="cust-book-slot">
                    <div id="cust-slots-grid"></div>
                </div>

                <!-- Bước 3: Bác sĩ phụ trách -->
                <div class="pt-4 border-t border-dominant-border space-y-4">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">3</span>
                        Bác Sĩ Phụ Trách (Tùy chọn)
                    </label>
                    <button type="button" id="cust-doctor-toggle-btn" onclick="kcToggleCustDoctorsPanel()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                        <span id="cust-doctor-btn-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                        <span class="flex items-center gap-1.5 shrink-0">
                            <span id="cust-book-doctor-count" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                        </span>
                    </button>
                    <div id="cust-doctors-wrap" class="hidden p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-secondary">Bác sĩ đang nhận lịch</span>
                            <button type="button" onclick="kcClearCustDoctors()" class="text-xs font-bold text-slate-500 hover:text-rose-600 cursor-pointer">Bỏ chọn</button>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-2.5">
                            <?php foreach ($danh_sach_bac_si as $bs): ?>
                                <label class="flex items-center gap-3 p-3 rounded-2xl border border-dominant-border bg-white hover:border-accent cursor-pointer transition">
                                    <input type="checkbox" name="danh_sach_bac_si[]" value="<?= (int)$bs['id'] ?>" data-doc-name="<?= htmlspecialchars($bs['name']) ?>" data-doc-price="<?= (int)round((float)($bs['price'] ?? 200000)) ?>"
                                        onchange="kcOnDoctorPickChange()" class="cust-book-doctor-pick w-4 h-4 accent-emerald-600 cursor-pointer">
                                    <span class="flex-1 min-w-0">
                                        <span class="block font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($bs['name']) ?></span>
                                        <span class="block text-xs text-slate-500">Phí khám: <?= formatMoney($bs['price']) ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div id="cust-multi-doc-fee-note" class="hidden p-3 rounded-2xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 leading-relaxed"></div>
                </div>

                <!-- Bước 4: Ghi chú -->
                <div class="pt-4 border-t border-dominant-border">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú triệu chứng</label>
                    <textarea name="ghi_chu" rows="2" placeholder="VD: Bé sốt 38.5°C, ho khan về đêm..." class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
                </div>

                <button type="submit" id="cust-book-submit-btn" <?= $dang_bi_khoa ? 'disabled' : '' ?>
                    class="w-full py-3.5 rounded-2xl <?= $dang_bi_khoa ? 'bg-slate-300 text-slate-500 cursor-not-allowed' : 'bg-accent hover:bg-accent-hover text-white shadow-lg shadow-orange-500/20 cursor-pointer' ?> font-bold text-sm transition flex items-center justify-center gap-2">
                    <i data-lucide="calendar-check-2" class="w-5 h-5"></i> <?= $dang_bi_khoa ? 'Tài Khoản Đang Bị Tạm Khóa' : 'Đặt Lịch Ngay' ?>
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

    function kcPickedDoctorIds() { return Array.from(document.querySelectorAll('.cust-book-doctor-pick:checked')).map(cb => cb.value); }
    function kcRefreshCustBookingSummary() {
        const picked = Array.from(document.querySelectorAll('.cust-book-doctor-pick:checked'));
        const typeInp = document.getElementById('cust-book-type');
        const lbl = document.getElementById('cust-doctor-btn-label');
        const badge = document.getElementById('cust-book-doctor-count');
        if (typeInp) typeInp.value = picked.length > 0 ? 'Đích danh BS' : 'Khám thường';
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
        const feeNote = document.getElementById('cust-multi-doc-fee-note');
        if (feeNote) {
            if (picked.length >= 2) {
                const tongPhi = picked.reduce((s, cb) => s + (Number(cb.dataset.docPrice) || 0), 0);
                feeNote.innerHTML = `<strong>Lưu ý chọn nhiều bác sĩ (${picked.length} BS):</strong> Hệ thống sẽ tự xếp <strong>${picked.length} khung giờ khám nối tiếp</strong> trong cùng ca để bé không bị trùng giờ. Tổng phí khám dự kiến: <strong>${formatMoney(tongPhi)}</strong> (${picked.length} lượt khám bác sĩ).`;
                feeNote.classList.remove('hidden');
            } else {
                feeNote.classList.add('hidden');
            }
        }
    }
    function kcToggleCustDoctorsPanel(forceOpen = null) {
        const wrap = document.getElementById('cust-doctors-wrap');
        if (!wrap) return;
        wrap.classList.toggle('hidden', !(forceOpen !== null ? Boolean(forceOpen) : wrap.classList.contains('hidden')));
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
        if (_custBookingMode === 'new') kcOnDoctorPickChange();
    }
    function kcToggleCustNewChild() {
        const checked = document.querySelector('.cust-child-radio:checked');
        const isNew = !checked || checked.value === 'moi' || checked.value === 'new';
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
    function kcFindSlotLabel(schedule, timeStart) {
        if (!schedule || !timeStart) return timeStart || '';
        for (const sh of (schedule.shifts || [])) {
            const found = (sh.slots || []).find(sl => sl.time_start === timeStart);
            if (found && found.label) return found.label;
        }
        return timeStart;
    }
    function kcRenderBookingGridOnly() {
        const grid = document.getElementById('cust-slots-grid');
        const slotEl = document.getElementById('cust-book-slot');
        if (!grid || !_custLastSchedule || !window.KcBookingFlow) return;
        const ids = kcPickedDoctorIds();
        KcBookingFlow.renderShiftGrid(grid, _custLastSchedule, {
            selectedTime: slotEl.value,
            doctorCount: ids.length,
            onSelectSlot: (timeStart) => {
                if (slotEl.value === timeStart) return;
                slotEl.value = timeStart;
                kcRenderBookingGridOnly();
                kcApplyCustDoctorAvailability();
            },
        });
    }
    async function kcLoadBookingSlots() {
        const ids = kcPickedDoctorIds();
        const date = document.getElementById('cust-book-date').value;
        const grid = document.getElementById('cust-slots-grid');
        if (!grid || !window.KcBookingFlow) return;
        grid.innerHTML = '<div class="text-xs text-slate-400 py-3">Đang tải khung giờ trống...</div>';
        try {
            const sch = await KcBookingFlow.fetchSchedule({ endpoint: 'index.php?page=customer&action=lay_khung_gio', date, doctors: ids });
            _custLastSchedule = sch;
            _custBaseSchedule = ids.length === 0 ? sch : await KcBookingFlow.fetchSchedule({ endpoint: 'index.php?page=customer&action=lay_khung_gio', date, doctors: [] });
            const slotEl = document.getElementById('cust-book-slot');
            let current = slotEl.value, stillValid = false, firstOpen = '';
            (sch.shifts || []).forEach(sh => {
                (sh.slots || []).forEach(sl => {
                    if (!sl.disabled) {
                        if (!firstOpen) firstOpen = sl.time_start;
                        if (sl.time_start === current) stillValid = true;
                    }
                });
            });
            slotEl.value = stillValid ? current : firstOpen;
            kcRenderBookingGridOnly();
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
        if (unchecked) {
            showToast('Bác sĩ không trống khung giờ này', 'Bác sĩ bạn chọn trước đó hiện không có lịch trống ở khung giờ này nên hệ thống đã bỏ chọn tạm thời. Bạn có thể chọn khung giờ hoặc ngày khác.', 'warning');
            kcLoadBookingSlots();
        }
    }
    async function kcSubmitCustBookingForm(form, xacNhanDoi = false) {
        const btn = form.querySelector('button[type="submit"]');
        if (btn && btn.disabled && !xacNhanDoi) return;
        const slotVal = document.getElementById('cust-book-slot').value;
        if (!slotVal) {
            showToast('Chưa có khung giờ hợp lệ', (_custLastSchedule && _custLastSchedule.walkin_notice) || 'Vui lòng chọn khung giờ thuộc ca đang mở.', 'warning');
            return;
        }
        const fd = new FormData(form);
        if (xacNhanDoi) fd.append('xac_nhan_doi_lich', '1');
        const oldHtml = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = 'Đang xử lý đặt lịch...'; }
        try {
            const res = await kcPost('index.php?page=customer&action=gui_dat_lich', fd);
            if ((res.trung_lich || res.conflict) && (res.lich_hien_tai || res.existing)) {
                const slotRangeLbl = kcFindSlotLabel(_custLastSchedule, slotVal);
                KcBookingFlow.showConflictModal(res.lich_hien_tai || res.existing, fd.get('ngay_hen_kham'), slotRangeLbl, () => kcSubmitCustBookingForm(form, true));
                return;
            }
            const dsChan = res.danh_sach_lich_hen || (res.lich_hen ? [res.lich_hen] : []);
            const dau = dsChan[0] || {};
            KcBookingFlow.showConfirmationModal({
                ho_ten_be: dau.patient || '',
                ngay_sinh_be: dau.dob_vn || '',
                gioi_tinh_be: dau.gender || '',
                so_dinh_danh_ca_nhan: dau.national_id || '',
                ngay_hen_kham: dau.date || '',
                ten_ca_kham: dau.shift_label || '',
                khung_gio_hien_thi: dau.time_range || '',
                hinh_thuc_kham: dau.appointment_type || '',
                tom_tat_bac_si: dsChan.map(l => `${l.doctor || 'Bác sĩ sẽ sắp xếp'} (${l.time_range || ''})`).join(' → '),
                ghi_chu: dau.customer_note || '',
                nhan_trang_thai: dau.workflow_status_label || 'Đã đặt lịch',
            }, () => {
                location.href = 'index.php?page=customer&action=tai_khoan&tab=lich_hen';
            });
        } catch (err) {
            showToast('Đặt lịch thất bại', err.message, 'error');
        } finally {
            if (btn && !<?= $dang_bi_khoa ? 'true' : 'false' ?>) { btn.disabled = false; btn.innerHTML = oldHtml; }
        }
    }
    document.addEventListener('DOMContentLoaded', () => {
        kcToggleCustNewChild();
        const params = new URLSearchParams(location.search);
        const preDoc = params.get('ma_bac_si') || params.get('doctor_id');
        if (preDoc) {
            const cb = document.querySelector(`.cust-book-doctor-pick[value="${preDoc}"]`);
            if (cb) { cb.checked = true; kcToggleCustDoctorsPanel(true); }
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
