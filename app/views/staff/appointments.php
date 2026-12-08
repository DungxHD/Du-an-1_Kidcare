<div class="space-y-6">
    <?php if (!empty($lockedDoctorAlerts)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-amber-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Bác sĩ nghỉ đột xuất — Cần điều phối thay thế</div>
                <?php foreach ($lockedDoctorAlerts as $al): ?>
                    <div>• <strong><?= htmlspecialchars($al['doctor_name']) ?></strong>: <?= (int)$al['appointment_count'] ?> lịch hẹn cần chuyển bác sĩ.</div>
                <?php endforeach; ?>
            </div>
            <button type="button" onclick="openModal('modal-reassign-doc')" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Điều phối hàng loạt</button>
        </div>
    <?php endif; ?>

    <!-- Toolbar -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <input type="search" id="appt-search" oninput="kcFilterAppts()" placeholder="Tìm mã BOOK, tên bé, SĐT..." class="px-4 py-2.5 rounded-xl border border-dominant-border text-sm w-64">
                <select id="appt-doc-filter" onchange="kcFilterAppts()" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <option value="">Tất cả bác sĩ</option>
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>" <?= ($selectedDoctorFilter ?? '') === $d['name'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="appt-daterange-btn" onclick="kcToggleDateRange()" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light flex items-center gap-1.5">
                    <i data-lucide="calendar-range" class="w-4 h-4"></i> Tùy chọn ngày
                </button>
                <div id="appt-daterange-box" class="hidden flex flex-wrap items-center gap-2">
                    <input type="date" id="appt-dt-from" onchange="kcSetQuickDateMode('custom'); kcFilterAppts()" class="px-3 py-2 rounded-xl border border-dominant-border text-xs">
                    <span class="text-xs text-slate-400">đến</span>
                    <input type="date" id="appt-dt-to" onchange="kcSetQuickDateMode('custom'); kcFilterAppts()" class="px-3 py-2 rounded-xl border border-dominant-border text-xs">
                    <button type="button" onclick="kcClearDateRange()" class="px-2.5 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:bg-slate-100">Xóa</button>
                </div>
            </div>
            <div class="flex gap-2.5">
                <button type="button" onclick="openModal('modal-reassign-doc')" class="px-4 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">Chuyển ca BS nghỉ</button>
                <button type="button" onclick="kcOpenNewAppt()" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md flex items-center gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tạo Lịch Hẹn
                </button>
            </div>
        </div>
        <!-- Bộ lọc nhanh theo thời gian (Mặc định: Hôm nay) -->
        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-dominant-border/70 text-xs">
            <span class="text-slate-500 font-semibold mr-1">Lọc nhanh ngày hẹn:</span>
            <button type="button" data-qdate="today" onclick="kcSetQuickDateMode('today')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-bold bg-secondary text-white shadow-sm">Hôm nay</button>
            <button type="button" data-qdate="next1" onclick="kcSetQuickDateMode('next1')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light">+1 ngày tới</button>
            <button type="button" data-qdate="next2" onclick="kcSetQuickDateMode('next2')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light">+2 ngày tới</button>
            <button type="button" data-qdate="next3" onclick="kcSetQuickDateMode('next3')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light">+3 ngày tới</button>
            <button type="button" data-qdate="past" onclick="kcSetQuickDateMode('past')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-amber-50 hover:text-amber-800">Ngày quá khứ</button>
            <button type="button" data-qdate="all" onclick="kcSetQuickDateMode('all')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-slate-100">Tất cả</button>
        </div>
    </div>

    <?php
    $todayIso = date('Y-m-d');
    $guestCount = 0;
    $officialCount = 0;
    foreach ($appointments as $apItem) {
        if (($apItem['date_iso'] ?? '') !== $todayIso) continue;
        $isG = (($apItem['kenh_raw'] ?? '') === 'KHACH_VANG_LAI' || ($apItem['type'] ?? '') === 'Khách vãng lai')
            && in_array($apItem['status'] ?? '', ['pending', 'cancelled'], true);
        if ($isG) {
            $guestCount++;
        } else {
            $officialCount++;
        }
    }
    $hourSlots = [];
    for ($h = 7; $h <= 20; $h++) {
        if ($h === 12) continue;
        $hourSlots[] = [
            'val' => sprintf('%02d:00', $h),
            'lbl' => sprintf('%02d:00 - %02d:00', $h, $h + 1),
        ];
    }
    ?>
    <!-- 2-Tab Switcher: Chính thức vs Khách vãng lai -->
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="tab-btn-official" onclick="kcSwitchApptTab('official')"
            class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-all shadow-sm bg-secondary text-white flex items-center gap-2">
            <i data-lucide="calendar-check" class="w-4 h-4"></i>
            Lịch hẹn Chính thức (Khách có hồ sơ / Đã xác nhận)
            <span id="tab-count-official" class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[11px]"><?= $officialCount ?></span>
        </button>
        <button type="button" id="tab-btn-guest" onclick="kcSwitchApptTab('guest')"
            class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-all bg-white border border-dominant-border text-slate-600 hover:bg-amber-50 hover:text-amber-800 flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            Lịch hẹn Khách vãng lai (Chờ xác thực)
            <span id="tab-count-guest" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px]"><?= $guestCount ?></span>
        </button>
    </div>

    <!-- Appointments Table -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                    <tr>
                        <th class="px-5 py-3.5">Mã Hẹn</th>
                        <th class="px-5 py-3.5">Bệnh Nhi &amp; SĐT</th>
                        <th class="px-5 py-3.5">Bác sĩ &amp; Buồng</th>
                        <th class="px-5 py-3.5">Ngày &amp; Giờ</th>
                        <th class="px-5 py-3.5">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($appointments as $a):
                        $simpleStatus = $a['status'] === 'pending' ? 'pending' : ($a['status'] === 'cancelled' ? 'cancelled' : 'confirmed');
                        $stBadge = match ($simpleStatus) {
                            'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                            default => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                        };
                        $stLabel = match ($simpleStatus) {
                            'pending' => 'Chờ xác nhận',
                            'cancelled' => 'Đã hủy',
                            default => 'Xác nhận',
                        };
                        $isGuestRow = (($a['kenh_raw'] ?? '') === 'KHACH_VANG_LAI' || ($a['type'] ?? '') === 'Khách vãng lai')
                            && in_array($a['status'] ?? '', ['pending', 'cancelled'], true);
                        $apptGroup = $isGuestRow ? 'guest' : 'official';
                        $dtAttr = '';
                        if (!empty($a['created_at_raw'])) {
                            $ts = strtotime($a['created_at_raw']);
                            if ($ts) $dtAttr = date('Y-m-d\TH:i:s', $ts);
                        }
                        $aJson = htmlspecialchars(json_encode($a, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                    ?>
                        <tr class="appt-row hover:bg-dominant-bg/40 transition <?= ($apptGroup === 'guest' || ($a['date_iso'] ?? '') !== $todayIso) ? 'hidden' : '' ?>"
                            data-group="<?= $apptGroup ?>"
                            data-date-iso="<?= htmlspecialchars($a['date_iso'] ?? '') ?>"
                            data-search="<?= htmlspecialchars(mb_strtolower($a['id'] . ' ' . $a['patient'] . ' ' . ($a['parent_name'] ?? '') . ' ' . $a['phone'])) ?>"
                            data-doctor="<?= htmlspecialchars($a['doctor']) ?>"
                            data-datetime="<?= htmlspecialchars($dtAttr) ?>">
                            <td class="px-5 py-4 font-bold text-secondary whitespace-nowrap">
                                <?= htmlspecialchars($a['id']) ?>
                                <div class="text-[11px] text-slate-400 font-normal"><?= htmlspecialchars($a['type']) ?></div>
                                <?php if (!empty($a['appointment_type'])): ?>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold"><?= htmlspecialchars($a['appointment_type']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4">
                                <?php if ($isGuestRow): ?>
                                    <div class="font-bold text-amber-800">PH: <?= htmlspecialchars($a['parent_name'] ?: $a['patient']) ?></div>
                                    <div class="text-xs text-slate-600">SĐT: <strong><?= htmlspecialchars($a['phone']) ?></strong> · <span class="italic text-amber-700">Chưa có thông tin bé</span></div>
                                    <?php if (!empty($a['notes']) || !empty($a['reason'])): ?>
                                        <div class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($a['notes'] ?: $a['reason']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($a['patient']) ?></div>
                                    <div class="text-xs text-slate-500"><?= htmlspecialchars($a['phone']) ?><?= !empty($a['parent_name']) ? ' · PH: ' . htmlspecialchars($a['parent_name']) : '' ?> · <?= htmlspecialchars($a['reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($a['doctor']) ?></div>
                                <div class="text-xs text-secondary"><?= htmlspecialchars($a['room']) ?></div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                <strong class="text-accent"><?= htmlspecialchars($a['time_range'] ?? $a['time']) ?></strong>
                                <div class="text-slate-500"><?= htmlspecialchars($a['date']) ?></div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-full text-xs font-bold border <?= $stBadge ?>"><?= htmlspecialchars($stLabel) ?></span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                <?php if ($isGuestRow): ?>
                                    <?php if ($simpleStatus === 'pending'): ?>
                                        <button type="button" onclick="kcOpenConfirmGuestModal(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Xác nhận</button>
                                        <button type="button" onclick="kcOpenCancelModal(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50">Hủy</button>
                                    <?php endif; ?>
                                    <button type="button" onclick="kcRebookAppt(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-secondary/30 bg-secondary-light/40 text-secondary text-xs font-bold hover:bg-secondary-light">Đặt lại</button>
                                <?php else: ?>
                                    <?php if ($simpleStatus === 'pending'): ?>
                                        <button type="button" onclick="kcConfirmAppt('<?= htmlspecialchars($a['id']) ?>', '<?= htmlspecialchars($a['phone']) ?>')" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Xác nhận</button>
                                        <button type="button" onclick="kcOpenEditAppt(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light">Sửa</button>
                                        <button type="button" onclick="kcOpenCancelModal(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-semibold">Hủy</button>
                                    <?php elseif ($a['status'] === 'waiting'): ?>
                                        <a href="index.php?page=staff&action=reception&phone=<?= urlencode($a['phone']) ?>&tab=checkin" class="inline-block px-2.5 py-1.5 rounded-xl bg-secondary text-white text-xs font-bold">Tiếp nhận tại quầy</a>
                                        <button type="button" onclick="kcOpenEditAppt(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light">Sửa</button>
                                        <button type="button" onclick="kcOpenCancelModal(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-semibold">Hủy</button>
                                    <?php endif; ?>
                                    <button type="button" onclick="kcRebookAppt(<?= $aJson ?>)" class="px-2.5 py-1.5 rounded-xl border border-secondary/30 bg-secondary-light/40 text-secondary text-xs font-bold hover:bg-secondary-light">Đặt lại</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Appointment Modal -->
<div id="modal-create-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Tạo Lịch Hẹn Tại Quầy</h3>
            <button type="button" data-modal-close="modal-create-appt" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-create-appt" class="space-y-3 text-xs">
            <input type="hidden" name="patient_id" id="ca-patient-id" value="">
            <div class="p-3 rounded-2xl bg-secondary-light/40 border border-secondary/20 space-y-2">
                <label class="font-bold text-secondary block">Tìm khách hàng / Bệnh nhi đã có hồ sơ (chỉ cần chọn lại để đặt lịch mới)</label>
                <div class="relative">
                    <input type="search" id="ca-patient-search" oninput="kcSearchExistingPatient(this.value)" placeholder="Nhập SĐT hoặc tên bé đã từng khám / đặt lịch..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-xs bg-white">
                    <div id="ca-patient-results" class="hidden mt-1 max-h-40 overflow-y-auto bg-white border border-dominant-border rounded-xl shadow-lg divide-y divide-slate-100"></div>
                </div>
                <div id="ca-selected-badge" class="hidden items-center justify-between px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-semibold">
                    <span id="ca-selected-text"></span>
                    <button type="button" onclick="kcClearSelectedPatient()" class="text-red-600 hover:underline ml-2">Xóa chọn</button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="ca-parent-name" required placeholder="VD: Chị Nguyễn Lan Anh" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số điện thoại liên hệ *</label><input type="tel" name="phone" id="ca-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên của Bé *</label><input type="text" name="patient" id="ca-patient" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" id="ca-dob" value="<?= date('Y-m-d', strtotime('-2 years')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Loại lịch hẹn *</label>
                    <select name="appointment_type" id="ca-appt-type" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="Đặt thường">Đặt thường</option>
                        <option value="Đặt đích danh" selected>Đặt đích danh</option>
                        <option value="Tái khám">Tái khám</option>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Bác sĩ *</label>
                    <select name="doctor" id="ca-doctor" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>" <?= $d['status'] === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày hẹn *</label><input type="date" name="date" id="ca-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncStaffHourOptions('ca-date','ca-time')" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div>
                    <label class="font-bold block mb-1">Khung giờ hẹn *</label>
                    <select name="time" id="ca-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($hourSlots as $hs): ?>
                            <option value="<?= $hs['val'] ?>"><?= $hs['lbl'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Triệu chứng / Lý do</label><input type="text" name="reason" id="ca-reason" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ghi chú gửi Bác sĩ (tùy chọn)</label><input type="text" name="notes" id="ca-notes" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="force_override" value="1"> Cho phép đặt vượt định mức slot nếu khẩn</label>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Lịch Hẹn</button>
        </form>
    </div>
</div>

<!-- Edit Appointment Modal (giống form Thêm, không có Ghi đè cảnh báo) -->
<div id="modal-edit-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Sửa Lịch Hẹn &amp; Hồ Sơ — <span id="ea-id-lbl"></span></h3>
            <button type="button" data-modal-close="modal-edit-appt" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-edit-appt" class="space-y-3 text-xs">
            <input type="hidden" name="id" id="ea-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="ea-parent-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số điện thoại liên hệ *</label><input type="tel" name="phone" id="ea-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên của Bé *</label><input type="text" name="patient" id="ea-patient" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" id="ea-dob" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Loại lịch hẹn *</label>
                    <select name="appointment_type" id="ea-appt-type" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="Đặt thường">Đặt thường</option>
                        <option value="Đặt đích danh">Đặt đích danh</option>
                        <option value="Tái khám">Tái khám</option>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Bác sĩ phụ trách *</label>
                    <select name="doctor" id="ea-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày hẹn *</label><input type="date" name="date" id="ea-date" min="<?= date('Y-m-d') ?>" onchange="kcSyncStaffHourOptions('ea-date','ea-time')" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div>
                    <label class="font-bold block mb-1">Khung giờ hẹn *</label>
                    <select name="time" id="ea-time" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($hourSlots as $hs): ?>
                            <option value="<?= $hs['val'] ?>"><?= $hs['lbl'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Triệu chứng / Lý do</label><input type="text" name="reason" id="ea-reason" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ghi chú gửi Bác sĩ (tùy chọn)</label><input type="text" name="notes" id="ea-notes" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Lưu Cập Nhật Lịch Hẹn</button>
        </form>
    </div>
</div>

<!-- Confirm Guest Modal: Thu thập thông tin bé trước khi đẩy vào Chính thức / Tiếp nhận -->
<div id="modal-confirm-guest" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-emerald-700">Xác Nhận Khách Vãng Lai &amp; Nhập Thông Tin Bé — <span id="cg-id-lbl"></span></h3>
            <button type="button" data-modal-close="modal-confirm-guest" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-confirm-guest" class="space-y-3 text-xs">
            <input type="hidden" name="id" id="cg-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="cg-parent-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" id="cg-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-3 gap-3 p-3 rounded-2xl bg-emerald-50/60 border border-emerald-200">
                <div class="col-span-2"><label class="font-bold text-emerald-900 block mb-1">Họ tên của Bé *</label><input type="text" name="patient" id="cg-patient" required placeholder="Nhập đầy đủ họ tên bé..." class="w-full px-3.5 py-2 rounded-xl border border-emerald-300 text-sm bg-white"></div>
                <div>
                    <label class="font-bold text-emerald-900 block mb-1">Giới tính</label>
                    <select name="gender" id="cg-gender" class="w-full px-3 py-2 rounded-xl border border-emerald-300 text-sm bg-white">
                        <option value="NAM">Nam</option>
                        <option value="NU">Nữ</option>
                    </select>
                </div>
                <div class="col-span-2"><label class="font-bold text-emerald-900 block mb-1">Ngày sinh của Bé *</label><input type="date" name="dob" id="cg-dob" value="<?= date('Y-m-d', strtotime('-2 years')) ?>" class="w-full px-3.5 py-2 rounded-xl border border-emerald-300 text-sm bg-white"></div>
                <div><label class="font-bold text-emerald-900 block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" name="weight" id="cg-weight" value="12" class="w-full px-3.5 py-2 rounded-xl border border-emerald-300 text-sm bg-white"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Loại lịch hẹn</label>
                    <select name="appointment_type" id="cg-appt-type" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="Đặt thường">Đặt thường</option>
                        <option value="Đặt đích danh">Đặt đích danh</option>
                        <option value="Tái khám">Tái khám</option>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Bác sĩ *</label>
                    <select name="doctor" id="cg-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày khám *</label><input type="date" name="date" id="cg-date" min="<?= date('Y-m-d') ?>" onchange="kcSyncStaffHourOptions('cg-date','cg-time')" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div>
                    <label class="font-bold block mb-1">Khung giờ *</label>
                    <select name="time" id="cg-time" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($hourSlots as $hs): ?>
                            <option value="<?= $hs['val'] ?>"><?= $hs['lbl'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Triệu chứng / Lý do</label><input type="text" name="reason" id="cg-reason" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ghi chú</label><input type="text" name="notes" id="cg-notes" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <p class="text-[11px] text-slate-500 italic">• Nếu ngày khám là <strong>hôm nay</strong>: lịch sẽ được đẩy thẳng vào <strong>Tiếp nhận &amp; Hàng đợi</strong>. Nếu ngày khác: chuyển vào <strong>Lịch hẹn Chính thức</strong>.</p>
            <button type="submit" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">Xác nhận &amp; Lưu Hồ Sơ Bé</button>
        </form>
    </div>
</div>

<!-- Cancel Appointment Modal (với tùy chọn lý do & nút Backup Đặt lại ngay) -->
<div id="modal-cancel-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-red-600">Hủy Lịch Hẹn — <span id="cn-id-lbl"></span></h3>
            <button type="button" data-modal-close="modal-cancel-appt" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="space-y-3 text-xs">
            <div class="flex flex-wrap gap-1.5">
                <button type="button" onclick="document.getElementById('cn-reason').value='Phụ huynh báo hủy'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Phụ huynh báo hủy</button>
                <button type="button" onclick="document.getElementById('cn-reason').value='Khách đổi ngày giờ khám'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Khách đổi ngày giờ</button>
                <button type="button" onclick="document.getElementById('cn-reason').value='Không liên hệ được / Lịch ảo'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Không liên hệ được / Lịch ảo</button>
            </div>
            <div>
                <label class="font-bold block mb-1">Lý do hủy *</label>
                <input type="text" id="cn-reason" value="Phụ huynh báo hủy" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <button type="button" onclick="kcSubmitCancel(false)" class="py-2.5 rounded-2xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs">Xác nhận Hủy</button>
                <button type="button" onclick="kcSubmitCancel(true)" class="py-2.5 rounded-2xl bg-secondary hover:opacity-95 text-white font-bold text-xs">Hủy &amp; Đặt lại lịch ngay</button>
            </div>
        </div>
    </div>
</div>

<!-- Reassign Doctor Bulk Modal -->
<div id="modal-reassign-doc" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Điều Phối Thay Thế Bác Sĩ Nghỉ</h3>
            <button type="button" data-modal-close="modal-reassign-doc" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-reassign-doc" class="space-y-3 text-xs">
            <div><label class="font-bold block mb-1">Bác sĩ nghỉ ca</label>
                <select name="absent_doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): ?><option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="font-bold block mb-1">Bác sĩ tiếp nhận thay</label>
                <select name="replacement_doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): if ($d['status'] === 'off') continue; ?><option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="font-bold block mb-1">Phạm vi</label>
                <select name="scope" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <option value="all_upcoming">Tất cả lịch hẹn sắp tới &amp; hàng đợi</option>
                    <option value="today">Chỉ lịch hôm nay</option>
                </select>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Thực hiện Chuyển giao</button>
        </form>
    </div>
</div>

<script>
let kcCurrentApptTab = 'official';
function kcSwitchApptTab(tab) {
    kcCurrentApptTab = tab;
    const btnOff = document.getElementById('tab-btn-official');
    const btnGst = document.getElementById('tab-btn-guest');
    if (tab === 'official') {
        btnOff.className = 'px-4 py-2.5 rounded-2xl text-xs font-bold transition-all shadow-sm bg-secondary text-white flex items-center gap-2';
        btnGst.className = 'px-4 py-2.5 rounded-2xl text-xs font-bold transition-all bg-white border border-dominant-border text-slate-600 hover:bg-amber-50 hover:text-amber-800 flex items-center gap-2';
    } else {
        btnGst.className = 'px-4 py-2.5 rounded-2xl text-xs font-bold transition-all shadow-sm bg-amber-600 text-white flex items-center gap-2';
        btnOff.className = 'px-4 py-2.5 rounded-2xl text-xs font-bold transition-all bg-white border border-dominant-border text-slate-600 hover:bg-secondary-light flex items-center gap-2';
    }
    kcFilterAppts();
}
let kcQuickDateMode = 'today';
function kcIsoOffset(days) {
    const d = new Date();
    d.setDate(d.getDate() + days);
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
function kcSetQuickDateMode(mode) {
    kcQuickDateMode = mode;
    document.querySelectorAll('.kc-qdate-btn').forEach(btn => {
        const active = btn.dataset.qdate === mode;
        btn.className = active
            ? 'kc-qdate-btn px-3 py-1.5 rounded-xl font-bold bg-secondary text-white shadow-sm'
            : 'kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light';
    });
    if (mode !== 'custom') {
        const f = document.getElementById('appt-dt-from');
        const t = document.getElementById('appt-dt-to');
        if (f) f.value = '';
        if (t) t.value = '';
    }
    kcFilterAppts();
}
function kcToggleDateRange() {
    document.getElementById('appt-daterange-box').classList.toggle('hidden');
}
function kcClearDateRange() {
    document.getElementById('appt-dt-from').value = '';
    document.getElementById('appt-dt-to').value = '';
    kcSetQuickDateMode('today');
}
function kcMatchQuickDate(dateIso) {
    if (!dateIso) return true;
    const today = kcIsoOffset(0);
    if (kcQuickDateMode === 'today') return dateIso === today;
    if (kcQuickDateMode === 'next1') return dateIso >= today && dateIso <= kcIsoOffset(1);
    if (kcQuickDateMode === 'next2') return dateIso >= today && dateIso <= kcIsoOffset(2);
    if (kcQuickDateMode === 'next3') return dateIso >= today && dateIso <= kcIsoOffset(3);
    if (kcQuickDateMode === 'past') return dateIso < today;
    if (kcQuickDateMode === 'custom') {
        const fromVal = document.getElementById('appt-dt-from').value;
        const toVal = document.getElementById('appt-dt-to').value;
        if (fromVal && dateIso < fromVal) return false;
        if (toVal && dateIso > toVal) return false;
        return true;
    }
    return true;
}
function kcFilterAppts() {
    const q = (document.getElementById('appt-search').value || '').trim().toLowerCase();
    const doc = document.getElementById('appt-doc-filter').value;
    let offCount = 0;
    let gstCount = 0;
    document.querySelectorAll('.appt-row').forEach(r => {
        const grp = r.dataset.group || 'official';
        const okTab = grp === kcCurrentApptTab;
        const okQ = q === '' || r.dataset.search.includes(q);
        const okD = doc === '' || r.dataset.doctor === doc;
        const okDt = kcMatchQuickDate(r.dataset.dateIso || '');
        if (okQ && okD && okDt) {
            if (grp === 'guest') gstCount++;
            else offCount++;
        }
        r.classList.toggle('hidden', !(okTab && okQ && okD && okDt));
    });
    const offBadge = document.getElementById('tab-count-official');
    const gstBadge = document.getElementById('tab-count-guest');
    if (offBadge) offBadge.textContent = offCount;
    if (gstBadge) gstBadge.textContent = gstCount;
}
function kcSyncStaffHourOptions(dateId, timeId) {
    const dEl = document.getElementById(dateId);
    const tEl = document.getElementById(timeId);
    if (!dEl || !tEl) return;
    const todayIso = kcIsoOffset(0);
    if (dEl.value && dEl.value < todayIso) dEl.value = todayIso;
    const isToday = (dEl.value || todayIso) === todayIso;
    const curH = new Date().getHours();
    let firstValid = null;
    Array.from(tEl.options).forEach(opt => {
        const h = parseInt((opt.value || '0').split(':')[0], 10);
        const past = isToday && h < curH;
        opt.disabled = past;
        opt.hidden = past;
        if (!past && firstValid === null) firstValid = opt.value;
    });
    if (tEl.selectedOptions[0]?.disabled && firstValid) tEl.value = firstValid;
}
let kcSearchTimer = null;
function kcSearchExistingPatient(val) {
    clearTimeout(kcSearchTimer);
    const box = document.getElementById('ca-patient-results');
    const q = (val || '').trim();
    if (q.length < 2) { box.classList.add('hidden'); box.innerHTML = ''; return; }
    kcSearchTimer = setTimeout(async () => {
        try {
            const isPhone = /^[0-9\s+]{3,}$/.test(q);
            const param = isPhone ? ('phone=' + encodeURIComponent(q)) : ('name=' + encodeURIComponent(q));
            const res = await fetch('index.php?page=staff&action=search_patient&' + param);
            const data = await res.json();
            const list = data.patients || [];
            if (list.length === 0) {
                box.innerHTML = '<div class="px-3 py-2 text-slate-400">Không tìm thấy hồ sơ phù hợp.</div>';
            } else {
                box.innerHTML = list.map(p => {
                    const pJson = JSON.stringify(p).replace(/'/g, '&#39;');
                    return `<button type="button" onclick='kcPickExistingPatient(${pJson})' class="w-full text-left px-3 py-2 hover:bg-secondary-light/50 flex items-center justify-between gap-2">
                        <div><strong class="text-slate-800">${p.name}</strong> <span class="text-slate-500">(${p.code || ''})</span><div class="text-[11px] text-slate-500">PH: ${p.guardian || ''} · SĐT: ${p.phone || ''}</div></div>
                        <span class="text-[11px] font-bold text-secondary whitespace-nowrap">Chọn</span>
                    </button>`;
                }).join('');
            }
            box.classList.remove('hidden');
        } catch (_) {}
    }, 250);
}
function kcPickExistingPatient(p) {
    document.getElementById('ca-patient-id').value = p.id || '';
    document.getElementById('ca-parent-name').value = p.guardian || '';
    document.getElementById('ca-phone').value = p.phone || '';
    document.getElementById('ca-patient').value = p.name || '';
    if (p.dob && /^\d{4}-\d{2}-\d{2}/.test(p.dob)) document.getElementById('ca-dob').value = p.dob.slice(0, 10);
    document.getElementById('ca-patient-results').classList.add('hidden');
    const badge = document.getElementById('ca-selected-badge');
    document.getElementById('ca-selected-text').textContent = 'Đã chọn hồ sơ cũ: ' + (p.name || '') + ' (' + (p.phone || '') + ') — Chỉ cần chỉnh Ngày & Giờ hẹn';
    badge.classList.remove('hidden');
    badge.classList.add('flex');
    document.getElementById('ca-date').focus();
}
function kcClearSelectedPatient() {
    document.getElementById('ca-patient-id').value = '';
    document.getElementById('ca-selected-badge').classList.add('hidden');
    document.getElementById('ca-selected-badge').classList.remove('flex');
}
function kcOpenNewAppt() {
    document.getElementById('form-create-appt').reset();
    kcClearSelectedPatient();
    document.getElementById('ca-patient-search').value = '';
    document.getElementById('ca-patient-results').classList.add('hidden');
    kcSyncStaffHourOptions('ca-date', 'ca-time');
    openModal('modal-create-appt');
}
function kcNormalizeHourSlot(t) {
    const m = String(t || '').match(/^(\d{1,2})/);
    const h = m ? Math.max(7, Math.min(20, parseInt(m[1], 10))) : 8;
    return (h === 12 ? '13:00' : String(h).padStart(2, '0') + ':00');
}
function kcRebookAppt(a) {
    kcOpenNewAppt();
    document.getElementById('ca-patient-id').value = a.patient_id || '';
    document.getElementById('ca-parent-name').value = a.parent_name || ('Phụ huynh bé ' + (a.patient || ''));
    document.getElementById('ca-phone').value = a.phone || '';
    document.getElementById('ca-patient').value = a.patient || '';
    if (a.dob && /^\d{4}-\d{2}-\d{2}/.test(a.dob)) document.getElementById('ca-dob').value = a.dob.slice(0, 10);
    if (a.appointment_type) document.getElementById('ca-appt-type').value = a.appointment_type;
    if (a.doctor) document.getElementById('ca-doctor').value = a.doctor;
    if (a.reason) document.getElementById('ca-reason').value = a.reason;
    if (a.notes || a.customer_note) document.getElementById('ca-notes').value = a.notes || a.customer_note || '';
    const badge = document.getElementById('ca-selected-badge');
    document.getElementById('ca-selected-text').textContent = 'Đặt lại lịch cho: ' + (a.patient || a.parent_name || '') + ' (' + (a.phone || '') + ') — Chỉ cần chỉnh Ngày & Khung giờ';
    badge.classList.remove('hidden');
    badge.classList.add('flex');
    setTimeout(() => document.getElementById('ca-date').focus(), 100);
}
async function kcApptAct(act, payload) {
    try {
        const res = await kcPost('index.php?page=staff&action=' + act, payload);
        showToast('Thành công', res.message || 'Đã cập nhật lịch hẹn.', 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
async function kcConfirmAppt(id, phone) {
    try {
        await kcPost('index.php?page=staff&action=confirm_appointment', { id });
        showToast('Đã xác nhận', 'Đang chuyển sang Tiếp nhận & Hàng đợi...', 'success');
        setTimeout(() => {
            location.href = 'index.php?page=staff&action=reception&phone=' + encodeURIComponent(phone) + '&tab=checkin';
        }, 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
function kcOpenEditAppt(a) {
    document.getElementById('ea-id-lbl').textContent = a.id;
    document.getElementById('ea-id').value = a.id;
    document.getElementById('ea-parent-name').value = a.parent_name || '';
    document.getElementById('ea-phone').value = a.phone || '';
    document.getElementById('ea-patient').value = a.patient || '';
    document.getElementById('ea-dob').value = (a.dob && /^\d{4}-\d{2}-\d{2}/.test(a.dob)) ? a.dob.slice(0, 10) : '';
    document.getElementById('ea-appt-type').value = a.appointment_type || 'Đặt đích danh';
    document.getElementById('ea-doctor').value = a.doctor;
    document.getElementById('ea-date').value = a.date_iso;
    document.getElementById('ea-time').value = kcNormalizeHourSlot(a.time);
    kcSyncStaffHourOptions('ea-date', 'ea-time');
    document.getElementById('ea-reason').value = a.reason || '';
    document.getElementById('ea-notes').value = a.customer_note || a.notes || '';
    openModal('modal-edit-appt');
}
function kcOpenConfirmGuestModal(a) {
    document.getElementById('cg-id-lbl').textContent = a.id;
    document.getElementById('cg-id').value = a.id;
    document.getElementById('cg-parent-name').value = a.parent_name || '';
    document.getElementById('cg-phone').value = a.phone || '';
    document.getElementById('cg-patient').value = (a.patient && !String(a.patient).startsWith('Bé của ')) ? a.patient : '';
    if (a.dob && /^\d{4}-\d{2}-\d{2}/.test(a.dob)) document.getElementById('cg-dob').value = a.dob.slice(0, 10);
    document.getElementById('cg-gender').value = a.gender || 'NAM';
    document.getElementById('cg-weight').value = a.weight || '12';
    document.getElementById('cg-appt-type').value = a.appointment_type || 'Đặt thường';
    if (a.doctor) document.getElementById('cg-doctor').value = a.doctor;
    document.getElementById('cg-date').value = a.date_iso;
    document.getElementById('cg-time').value = kcNormalizeHourSlot(a.time);
    kcSyncStaffHourOptions('cg-date', 'cg-time');
    document.getElementById('cg-reason').value = a.reason || '';
    document.getElementById('cg-notes').value = a.customer_note || a.notes || '';
    openModal('modal-confirm-guest');
    setTimeout(() => document.getElementById('cg-patient').focus(), 100);
}
let kcCancelTargetAppt = null;
function kcOpenCancelModal(a) {
    kcCancelTargetAppt = a;
    document.getElementById('cn-id-lbl').textContent = a.id;
    document.getElementById('cn-reason').value = 'Phụ huynh báo hủy';
    openModal('modal-cancel-appt');
}
async function kcSubmitCancel(andRebook) {
    if (!kcCancelTargetAppt) return;
    const reason = document.getElementById('cn-reason').value.trim() || 'Phụ huynh báo hủy';
    try {
        await kcPost('index.php?page=staff&action=cancel_appointment', { id: kcCancelTargetAppt.id, reason });
        document.getElementById('modal-cancel-appt').classList.add('hidden');
        document.getElementById('modal-cancel-appt').classList.remove('flex');
        if (andRebook) {
            showToast('Đã hủy lịch cũ', 'Vui lòng chọn Ngày & Khung giờ mới để đặt lại.', 'success');
            kcRebookAppt(kcCancelTargetAppt);
        } else {
            showToast('Đã hủy', 'Đã hủy lịch hẹn ' + kcCancelTargetAppt.id, 'success');
            setTimeout(() => location.reload(), 650);
        }
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
document.getElementById('form-confirm-guest')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=confirm_guest_appointment', new FormData(e.target));
        showToast('Đã xác nhận', res.message || 'Đã xác nhận khách vãng lai.', 'success');
        setTimeout(() => {
            if (res.redirect) location.href = res.redirect;
            else location.reload();
        }, 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
document.getElementById('form-create-appt')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcApptAct('create_appointment', new FormData(e.target));
});
document.getElementById('form-edit-appt')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcApptAct('update_appointment', new FormData(e.target));
});
document.getElementById('form-reassign-doc')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcApptAct('reassign_doctor', new FormData(e.target));
});
</script>
