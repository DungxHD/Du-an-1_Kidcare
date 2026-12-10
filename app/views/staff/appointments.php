<?php
$appointments = $appointments ?? [];
$doctors = $doctors ?? [];
$specialties = $specialties ?? [];
$doctorWaitCounts = $doctorWaitCounts ?? [];
$shiftsConfig = $shiftsConfig ?? WorkflowStore::getShiftConfig();
$todayIso = date('Y-m-d');

// Theo đặc tả Trang 3 (LT-01): Tab Lịch hiệu lực chỉ chứa Đã đặt lịch / Chưa đến; Tab Lịch đã hủy chỉ chứa Đã hủy (được Hoàn tác)
$activeStatuses = ['da_dat_lich', 'chua_den'];
$cancelledStatuses = ['da_huy'];
$filteredApptsForPage = array_values(array_filter(
    $appointments,
    fn($a) => in_array($a['workflow_status'] ?? 'da_dat_lich', array_merge($activeStatuses, $cancelledStatuses), true)
));

$activeCount = count(array_filter($filteredApptsForPage, fn($a) => in_array($a['workflow_status'] ?? 'da_dat_lich', $activeStatuses, true)));
$cancelledCount = count(array_filter($filteredApptsForPage, fn($a) => ($a['workflow_status'] ?? '') === 'da_huy'));
?>
<div class="space-y-6">
    <?php if (!empty($lockedDoctorAlerts)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-amber-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Bác sĩ nghỉ đột xuất — Cần điều phối thay thế</div>
                <?php foreach ($lockedDoctorAlerts as $al): ?>
                    <div>• <strong><?= htmlspecialchars($al['doctor_name']) ?></strong>: <?= (int)$al['appointment_count'] ?> lịch hẹn cần chuyển bác sĩ.</div>
                <?php endforeach; ?>
            </div>
            <button type="button" onclick="kcOpenReassignModal()" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition cursor-pointer">Điều phối BS nghỉ ca</button>
        </div>
    <?php endif; ?>

    <!-- Toolbar (LT-1) -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 flex-1">
                <input type="search" id="appt-search" oninput="kcFilterAppts()" placeholder="Tìm tên bé, phụ huynh, SĐT, triệu chứng..."
                    class="px-4 py-2.5 rounded-xl border border-dominant-border text-sm w-64 focus:outline-none focus:border-secondary">
                <select id="appt-doc-filter" onchange="kcFilterAppts()" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả bác sĩ</option>
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>" <?= ($selectedDoctorFilter ?? '') === $d['name'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="appt-shift-filter" onchange="kcFilterAppts()" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả ca</option>
                    <option value="morning">Ca sáng (<?= htmlspecialchars($shiftsConfig['shifts']['morning']['range'] ?? '08:00 - 11:00') ?>)</option>
                    <option value="afternoon">Ca chiều (<?= htmlspecialchars($shiftsConfig['shifts']['afternoon']['range'] ?? '14:00 - 17:00') ?>)</option>
                    <option value="evening">Ca tối (<?= htmlspecialchars($shiftsConfig['shifts']['evening']['range'] ?? '18:00 - 20:00') ?>)</option>
                </select>
                <select id="appt-history-filter" onchange="kcFilterAppts()" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Lịch sử khám: Tất cả</option>
                    <option value="no_history">Chưa có lịch sử khám</option>
                    <option value="has_history">Đã có lịch sử khám</option>
                </select>
                <select id="appt-type-filter" onchange="kcFilterAppts()" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả loại lịch</option>
                    <option value="Đích danh BS">Đích danh BS</option>
                    <option value="Khám thường">Khám thường</option>
                    <option value="Tái khám">Tái khám</option>
                </select>
                <select id="appt-spec-filter" onchange="kcFilterAppts(true)" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả chuyên khoa</option>
                    <?php foreach ($specialties as $sp): ?>
                        <option value="<?= htmlspecialchars($sp['name']) ?>"><?= htmlspecialchars($sp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="appt-channel-filter" onchange="kcFilterAppts(true)" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả kênh đặt</option>
                    <option value="Website - Đặt nhanh">Website - Đặt nhanh</option>
                    <option value="Cổng Phụ huynh">Cổng Phụ huynh</option>
                    <option value="KidBot AI">KidBot AI</option>
                    <option value="Tại quầy">Tại quầy</option>
                    <option value="Điện thoại">Điện thoại</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="kcOpenReassignModal()" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">Chuyển ca BS nghỉ</button>
                <button type="button" onclick="kcOpenNewAppt()" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tạo Lịch Hẹn Mới
                </button>
            </div>
        </div>

        <!-- Quick Time Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-dominant-border/70 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-slate-500 font-semibold mr-1">Thời gian:</span>
                <button type="button" data-qdate="all" onclick="kcSetQuickDateMode('all')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-bold bg-secondary text-white shadow-sm cursor-pointer">Tất cả</button>
                <button type="button" data-qdate="today" onclick="kcSetQuickDateMode('today')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light cursor-pointer">Trong ngày (Hôm nay)</button>
                <button type="button" data-qdate="other_day" onclick="kcSetQuickDateMode('other_day')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light cursor-pointer">Đặt ngày khác (&gt; hôm nay)</button>
                <button type="button" data-qdate="next1" onclick="kcSetQuickDateMode('next1')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light cursor-pointer">+1 ngày</button>
                <button type="button" data-qdate="next3" onclick="kcSetQuickDateMode('next3')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-secondary-light cursor-pointer">+3 ngày</button>
                <button type="button" data-qdate="past" onclick="kcSetQuickDateMode('past')" class="kc-qdate-btn px-3 py-1.5 rounded-xl font-semibold border border-dominant-border text-slate-600 hover:bg-amber-50 hover:text-amber-800 cursor-pointer">Quá khứ</button>
            </div>
            <div class="flex items-center gap-2">
                <input type="date" id="appt-dt-from" onchange="kcSetQuickDateMode('custom'); kcFilterAppts()" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs">
                <span class="text-slate-400">đến</span>
                <input type="date" id="appt-dt-to" onchange="kcSetQuickDateMode('custom'); kcFilterAppts()" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs">
                <button type="button" onclick="kcClearDateRange()" class="px-2 py-1.5 rounded-xl text-xs text-slate-500 hover:bg-slate-100 cursor-pointer">Xóa</button>
            </div>
        </div>
    </div>

    <!-- 2 Tabs: Lịch hiệu lực vs Lịch đã hủy + Thanh Hủy hàng loạt chống spam -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="tab-btn-active" onclick="kcSwitchApptTab('active')"
                class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-all shadow-sm bg-secondary text-white flex items-center gap-2 cursor-pointer">
                <i data-lucide="calendar-check" class="w-4 h-4"></i>
                Lịch hiệu lực
                <span id="tab-count-active" class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[11px]"><?= $activeCount ?></span>
            </button>
            <button type="button" id="tab-btn-cancelled" onclick="kcSwitchApptTab('cancelled')"
                class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-all bg-white border border-dominant-border text-slate-600 hover:bg-rose-50 hover:text-rose-800 flex items-center gap-2 cursor-pointer">
                <i data-lucide="archive-x" class="w-4 h-4"></i>
                Lịch đã hủy (Có hoàn tác)
                <span id="tab-count-cancelled" class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px]"><?= $cancelledCount ?></span>
            </button>
        </div>
        <div id="bulk-action-bar" class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="kcSelectAllNoHistoryVisible()" class="px-3 py-2 rounded-xl border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 text-xs font-bold cursor-pointer">
                Chọn tất cả [Chưa có LS khám]
            </button>
            <button type="button" id="btn-bulk-clear" onclick="kcClearBulkSelection()" class="hidden px-3 py-2 rounded-xl border border-dominant-border bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer">
                Bỏ chọn
            </button>
            <button type="button" id="btn-bulk-cancel" onclick="kcBulkCancelSelected()" class="hidden px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                Hủy / Xóa hàng loạt (<span id="bulk-selected-count">0</span>)
            </button>
        </div>
    </div>

    <!-- Main Table (ẨN cột Mã hẹn & ẨN cột Trạng thái theo đặc tả LT-1!) -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                    <tr>
                        <th class="px-3 py-3.5 w-10"><input type="checkbox" id="appt-check-all" onchange="kcToggleCheckAll(this)" class="w-4 h-4 accent-secondary cursor-pointer"></th>
                        <th class="px-3 py-3.5 w-12">STT</th>
                        <th class="px-4 py-3.5">Phụ huynh &amp; Bé</th>
                        <th class="px-4 py-3.5">Loại lịch &amp; Kênh đặt</th>
                        <th class="px-4 py-3.5">Bác sĩ &amp; Ca khám</th>
                        <th class="px-4 py-3.5">Ngày &amp; Giờ</th>
                        <th class="px-4 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border" id="appt-table-body">
                    <?php if (empty($filteredApptsForPage)): ?>
                        <tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">Chưa có lịch hẹn nào.</td></tr>
                    <?php else: foreach ($filteredApptsForPage as $a):
                        $wfKey = $a['workflow_status'] ?? 'da_dat_lich';
                        $isCancelled = ($wfKey === 'da_huy');
                        $tabGroup = $isCancelled ? 'cancelled' : 'active';
                        $histGroup = $a['history_group'] ?? 'no_history';
                        $searchText = mb_strtolower(($a['patient'] ?? '') . ' ' . ($a['parent_name'] ?? '') . ' ' . ($a['phone'] ?? '') . ' ' . ($a['doctor'] ?? '') . ' ' . ($a['reason'] ?? '') . ' ' . ($a['customer_note'] ?? ''), 'UTF-8');
                    ?>
                        <tr class="appt-row hover:bg-dominant-bg/40 transition <?= !empty($a['customer_updated_at']) && !$isCancelled ? 'bg-amber-50/40' : '' ?>"
                            data-tab="<?= $tabGroup ?>"
                            data-wf="<?= htmlspecialchars($wfKey) ?>"
                            data-doc="<?= htmlspecialchars($a['doctor']) ?>"
                            data-spec="<?= htmlspecialchars($a['specialty'] ?? '') ?>"
                            data-shift="<?= htmlspecialchars($a['shift_key'] ?? 'morning') ?>"
                            data-history="<?= htmlspecialchars($histGroup) ?>"
                            data-type="<?= htmlspecialchars($a['appointment_type']) ?>"
                            data-channel="<?= htmlspecialchars($a['channel_label'] ?? $a['type']) ?>"
                            data-date-iso="<?= htmlspecialchars($a['date_iso']) ?>"
                            data-search="<?= htmlspecialchars($searchText) ?>">
                            <td class="px-3 py-3.5">
                                <?php if (!$isCancelled): ?>
                                    <input type="checkbox" value="<?= (int)$a['db_id'] ?>" data-history="<?= htmlspecialchars($histGroup) ?>" onchange="kcRefreshBulkCount()" class="appt-row-cb w-4 h-4 accent-rose-600 cursor-pointer">
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-3.5 font-display font-bold text-slate-700 appt-stt-cell">—</td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold <?= !empty($a['is_placeholder_child']) ? 'text-amber-700 italic' : 'text-slate-900' ?>"><?= htmlspecialchars($a['patient']) ?></span>
                                    <?php if ($histGroup === 'no_history'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Chưa có LS khám</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Đã từng khám</span>
                                    <?php endif; ?>
                                    <?php if (!empty($a['customer_updated_at']) && !$isCancelled): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-800 border border-orange-300">Khách vừa cập nhật</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-600 mt-0.5">PH: <strong><?= htmlspecialchars($a['parent_name'] ?: 'Phụ huynh') ?></strong> · <?= htmlspecialchars($a['phone']) ?></div>
                                <?php if (!empty($a['reason']) || !empty($a['customer_note'])): ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($a['reason'] ?: $a['customer_note']) ?></div>
                                <?php endif; ?>
                                <?php if ($isCancelled && !empty($a['cancel_reason'])): ?>
                                    <div class="text-[11px] text-rose-600 mt-0.5">Lý do: <?= htmlspecialchars($a['cancel_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <span class="inline-block px-2 py-0.5 rounded-full font-bold <?= $a['appointment_type'] === 'Tái khám' ? 'bg-orange-50 text-orange-800 border border-orange-200' : 'bg-secondary-light text-secondary' ?>"><?= htmlspecialchars($a['appointment_type']) ?></span>
                                <div class="text-slate-500 mt-1"><?= htmlspecialchars($a['channel_label'] ?? $a['type']) ?></div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($a['doctor']) ?></div>
                                <div class="text-slate-500 mt-0.5"><?= htmlspecialchars($a['shift_label'] ?? '') ?><?= !empty($a['room']) && $a['room'] !== 'Chờ điều phối' ? ' · ' . htmlspecialchars($a['room']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                <div class="font-bold text-secondary"><?= htmlspecialchars($a['time_range']) ?></div>
                                <div class="text-slate-500"><?= htmlspecialchars($a['date']) ?></div>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <?php if (!$isCancelled):
                                        $isIncompleteChild = !empty($a['is_placeholder_child'])
                                            || trim((string)($a['dob'] ?? '')) === ''
                                            || trim((string)($a['patient'] ?? '')) === 'Chưa có thông tin bé';
                                        $editBtnLabel = $isIncompleteChild ? 'Bổ sung thông tin' : 'Sửa';
                                        $editBtnClass = $isIncompleteChild
                                            ? 'px-3 py-1.5 rounded-xl border border-amber-500 bg-amber-50 text-amber-800 hover:bg-amber-600 hover:text-white text-xs font-bold cursor-pointer'
                                            : 'px-3 py-1.5 rounded-xl border border-secondary text-secondary hover:bg-secondary hover:text-white text-xs font-bold cursor-pointer';
                                    ?>
                                        <button type="button" onclick="kcOpenEditAppt(<?= json_attr($a) ?>)" class="<?= $editBtnClass ?>"><?= $editBtnLabel ?></button>
                                        <button type="button" onclick="kcOpenCancelApptModal([<?= json_attr($a) ?>])" class="px-3 py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold cursor-pointer">Hủy</button>
                                    <?php else: ?>
                                        <button type="button" onclick="kcOpenRestoreAppt(<?= json_attr($a) ?>)" class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm cursor-pointer">Hoàn tác / Đặt lại</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    <tr id="appt-empty-filter-row" class="hidden">
                        <td colspan="7" class="px-6 py-10 text-center text-slate-400 text-xs">Không tìm thấy lịch hẹn nào khớp bộ lọc hiện tại.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="appt-pagination-bar" class="px-5 py-3.5 bg-dominant-bg/60 border-t border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div id="appt-pagination-info" class="font-semibold">Hiển thị 0–0 / 0 lịch hẹn</div>
            <div id="appt-pagination-controls" class="flex flex-wrap items-center gap-1.5"></div>
        </div>
    </div>
</div>

<!-- Modal Tạo Lịch Hẹn Hộ -->
<div id="modal-new-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg text-secondary">Tạo Lịch Hẹn Hộ (Tại Quầy / Điện Thoại)</h2>
            <button type="button" data-modal-close="modal-new-appt" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="new-appt-form" class="space-y-3.5 text-xs">
            <input type="hidden" name="patient_id" id="na-patient-id" value="">

            <!-- Tìm kiếm nhanh khách đã có hồ sơ -->
            <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2">
                <label class="font-bold text-secondary block">Tìm khách đã từng đặt lịch / có hồ sơ (SĐT hoặc Tên bé):</label>
                <div class="flex gap-2">
                    <input type="search" id="na-cust-lookup" oninput="kcLookupCustomerForNewAppt()" placeholder="Gõ SĐT hoặc tên bé để tự điền..." class="flex-1 px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs">
                    <button type="button" onclick="kcResetNewApptCustomer(true)" class="px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs font-semibold hover:bg-slate-50 cursor-pointer">Khách mới</button>
                </div>
                <div id="na-cust-results" class="space-y-1.5 max-h-36 overflow-y-auto"></div>
            </div>

            <div class="grid sm:grid-cols-3 gap-3">
                <div><label class="font-bold block mb-1">Kênh tiếp nhận *</label><select name="type" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Tại quầy">Đặt trực tiếp tại quầy</option><option value="Điện thoại">Đặt qua Điện thoại</option></select></div>
                <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="na-parent" required placeholder="Anh/Chị..." class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SĐT liên hệ * (10 số)</label><input type="tel" name="phone" id="na-phone" required pattern="0[0-9]{9}" placeholder="09xxxxxxxx" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>

            <div class="grid sm:grid-cols-3 gap-3">
                <div><label class="font-bold block mb-1">Tên Bé (tùy chọn với đặt nhanh)</label><input type="text" name="patient" id="na-patient" placeholder="Để trống = Chưa có TT bé" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ngày sinh bé (nếu mới)</label><input type="date" name="dob" id="na-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Cân nặng tạm khai (chỉ lưu ghi chú)</label><input type="number" step="0.1" name="temp_weight_note" id="na-temp-weight" placeholder="VD: 14.5 kg" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <p class="text-[11px] text-secondary bg-slate-50 border border-dominant-border rounded-xl px-3 py-2">Đặt lịch chỉ ghi nhận phiếu hẹn, <b>không tự động tạo tài khoản hay hồ sơ bé</b>. Hồ sơ chính thức sẽ được bổ sung hoặc tạo mới tại mục <b>Tạo Hồ Sơ</b> khi tiếp nhận.</p>

            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Loại lịch hẹn *</label>
                    <select name="appointment_type" id="na-appt-type" onchange="kcOnNewApptTypeChanged()" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white font-semibold">
                        <option value="Đích danh BS">Đích danh Bác sĩ (1 hoặc >=2 BS nối tiếp)</option>
                        <option value="Khám thường">Khám thường (Tự sắp xếp)</option>
                        <option value="Tái khám">Tái khám theo hẹn cũ</option>
                    </select>
                </div>
                <div id="na-specialty-wrap" class="hidden">
                    <label class="font-bold block mb-1">Chuyên khoa (tùy chọn)</label>
                    <select name="specialty" id="na-specialty" onchange="kcSyncStaffSlots('na')" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="">-- Tự sắp xếp chuyên khoa --</option>
                        <?php foreach ($specialties as $sp): ?>
                            <option value="<?= htmlspecialchars($sp['name']) ?>"><?= htmlspecialchars($sp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="na-past-visits-wrap" class="hidden">
                    <label class="font-bold block mb-1 text-orange-800">Lần khám trước (tự gợi ý BS cũ)</label>
                    <select name="ma_luot_kham_truoc" id="na-past-visit" onchange="kcOnPickStaffPastVisit(this)" class="w-full px-3 py-2.5 rounded-xl border border-orange-300 bg-orange-50/40 text-xs font-semibold">
                        <option value="">-- Chọn đợt khám cũ --</option>
                    </select>
                </div>
            </div>

            <div id="na-doctors-wrap">
                <label class="font-bold block mb-1">Chọn Bác sĩ * (chọn &ge; 2 sẽ xếp nối tiếp trong 1 ca)</label>
                <div class="grid sm:grid-cols-2 gap-2 max-h-32 overflow-y-auto pr-1">
                    <?php foreach ($doctors as $d):
                        $off = ($d['status'] ?? '') === 'off';
                        $wCnt = (int)($doctorWaitCounts[$d['name']] ?? 0);
                    ?>
                        <label class="flex items-center gap-2 p-2 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-secondary cursor-pointer' ?>">
                            <input type="checkbox" name="doctor_ids[]" value="<?= (int)$d['id'] ?>" <?= $off ? 'disabled' : '' ?> onchange="kcSyncStaffSlots('na')" class="na-doc-cb w-4 h-4 accent-emerald-600">
                            <span class="min-w-0 truncate">
                                <strong><?= htmlspecialchars($d['name']) ?></strong> · <span class="text-slate-500"><?= htmlspecialchars($d['specialty']) ?></span>
                                <span class="block text-[10px] <?= $wCnt > 0 ? 'text-amber-700 font-semibold' : 'text-emerald-700' ?>">Đang chờ tại phòng: <?= $wCnt ?> ca</span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày hẹn *</label><input type="date" name="date" id="na-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncStaffSlots('na')" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Khung giờ dự kiến *</label><select name="time" id="na-time" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select></div>
            </div>
            <div id="na-shift-note" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs"></div>

            <div class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/50 space-y-2">
                <label class="inline-flex items-center gap-2 font-bold text-amber-900 cursor-pointer">
                    <input type="checkbox" name="force_override" value="1" id="na-override-cb" onchange="document.getElementById('na-override-reason-wrap').classList.toggle('hidden', !this.checked)" class="w-4 h-4 accent-amber-600">
                    <span>Ghi đè cảnh báo kín giờ (chỉ áp dụng khi ca chưa bắt đầu)</span>
                </label>
                <div id="na-override-reason-wrap" class="hidden">
                    <input type="text" name="override_reason" id="na-override-reason" placeholder="Nhập lý do ghi đè bắt buộc (VD: Khách quen xin khám gấp trong ca)..." class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white text-xs">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Triệu chứng / Lý do</label><input type="text" name="reason" id="na-reason" placeholder="VD: Ho, sốt, tái khám..." class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ghi chú thêm</label><input type="text" name="notes" id="na-notes" placeholder="Ghi chú đặc biệt..." class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>

            <div class="flex flex-wrap gap-2 pt-2">
                <button type="submit" data-mode="close" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Lưu lịch hẹn</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Chỉnh Sửa / Bổ Sung Thông Tin Lịch Hẹn -->
<div id="modal-edit-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 id="ea-modal-title" class="font-display font-bold text-lg text-secondary">Chỉnh Sửa Lịch Hẹn</h3>
            <button type="button" data-modal-close="modal-edit-appt" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="edit-appt-form" class="space-y-3 text-xs">
            <input type="hidden" name="id" id="ea-id">
            <div id="ea-locked-meta" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border grid sm:grid-cols-2 gap-1.5 text-[11px] text-slate-700"></div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="ea-parent" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SĐT liên hệ *</label><input type="tel" name="phone" id="ea-phone" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="font-bold block mb-1">Tên Bé</label>
                    <input type="text" name="patient" id="ea-patient" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div><label class="font-bold block mb-1">Ngày sinh bé</label><input type="date" name="dob" id="ea-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính bé</label><select name="gender" id="ea-gender" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
            </div>
            <div id="ea-placeholder-hint" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 font-medium">Lịch hẹn đang thiếu thông tin bé — nhập Tên bé, Ngày sinh &amp; Giới tính để bổ sung hồ sơ hoàn chỉnh ngay.</div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Loại lịch hẹn *</label>
                    <select name="appointment_type" id="ea-appt-type" onchange="kcOnEditApptTypeChanged()" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white font-semibold">
                        <option value="Đích danh BS">Đích danh BS</option>
                        <option value="Khám thường">Khám thường</option>
                        <option value="Tái khám">Tái khám</option>
                    </select>
                </div>
                <div id="ea-specialty-wrap" class="hidden">
                    <label class="font-bold block mb-1">Chuyên khoa (nếu Khám thường)</label>
                    <select name="specialty" id="ea-specialty" onchange="kcSyncEditApptSlots()" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="">-- Nhân viên tự sắp xếp --</option>
                        <?php foreach ($specialties as $sp): ?>
                            <option value="<?= htmlspecialchars($sp['name']) ?>"><?= htmlspecialchars($sp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="ea-doctor-wrap">
                    <label class="font-bold block mb-1">Bác sĩ phụ trách</label>
                    <select name="doctor" id="ea-doctor" onchange="kcSyncEditApptSlots()" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="any">-- Nhân viên tự sắp xếp --</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>" <?= ($d['status'] ?? '') === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?><?= ($d['status'] ?? '') === 'off' ? ' (Tạm nghỉ)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày khám *</label><input type="date" name="date" id="ea-date" required min="<?= date('Y-m-d') ?>" onchange="kcSyncEditApptSlots()" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Khung giờ dự kiến *</label><select name="time" id="ea-time" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select></div>
            </div>
            <div id="ea-shift-note" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs"></div>
            <div><label class="font-bold block mb-1">Triệu chứng / Lý do</label><input type="text" name="reason" id="ea-reason" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Ghi chú</label><input type="text" name="notes" id="ea-notes" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Lưu Cập Nhật Lịch Hẹn</button>
        </form>
    </div>
</div>

<!-- Modal Hoàn Tác / Đặt Lại từ Tab Lịch Đã Hủy -->
<div id="modal-restore-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Hoàn Tác / Đặt Lại Lịch Hẹn</h3>
            <button type="button" data-modal-close="modal-restore-appt" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="restore-appt-form" class="space-y-3 text-xs">
            <input type="hidden" name="id" id="rs-id">
            <input type="hidden" id="rs-doc-id" value="">
            <div id="rs-info" class="p-3 rounded-xl bg-dominant-bg border border-dominant-border text-slate-700 font-semibold"></div>
            <div><label class="font-bold block mb-1">Chọn Ngày khám (nếu giữ nguyên mà ca đã qua -> chọn ngày mới) *</label><input type="date" name="date" id="rs-date" min="<?= date('Y-m-d') ?>" onchange="kcSyncRestoreSlots()" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Khung giờ dự kiến còn mở *</label><select name="time" id="rs-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select></div>
            <div><label class="font-bold block mb-1">Ghi chú cập nhật</label><input type="text" name="notes" id="rs-notes" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Hoàn Tác Về Lịch Hiệu Lực</button>
        </form>
    </div>
</div>

<!-- Modal Hủy / Xóa Hàng Loạt Lịch Hẹn (Form LT-03) -->
<div id="modal-staff-cancel" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-rose-700" id="sc-title">Xác Nhận Hủy Lịch Hẹn</h3>
            <button type="button" data-modal-close="modal-staff-cancel" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="staff-cancel-form" class="space-y-3 text-xs">
            <div id="sc-summary-list" class="p-3 rounded-2xl bg-rose-50/50 border border-rose-200 max-h-40 overflow-y-auto space-y-1.5 text-slate-700"></div>
            <div>
                <label class="font-bold block mb-1">Lý do hủy *</label>
                <div class="flex flex-wrap gap-1.5 mb-2">
                    <?php foreach (['Lịch ảo / Spam / Không nghe máy', 'Khách đổi ý', 'Trùng lịch', 'BS nghỉ khách không đồng ý đổi', 'Sai thông tin'] as $rs): ?>
                        <button type="button" onclick="document.getElementById('sc-reason').value = this.textContent" class="px-2.5 py-1 rounded-lg bg-dominant-bg hover:bg-rose-50 border border-dominant-border text-[11px] font-semibold cursor-pointer"><?= htmlspecialchars($rs) ?></button>
                    <?php endforeach; ?>
                </div>
                <input type="text" name="reason" id="sc-reason" required placeholder="Chọn nhanh hoặc nhập lý do..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div><label class="font-bold block mb-1">Ghi chú thêm</label><input type="text" id="sc-extra" placeholder="Ghi chú nội bộ (tùy chọn)..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-sm"></div>
            <div class="flex gap-2">
                <button type="button" data-modal-close="modal-staff-cancel" class="flex-1 py-3 rounded-2xl border border-dominant-border font-bold text-slate-600 cursor-pointer">Quay lại</button>
                <button type="submit" class="flex-1 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm cursor-pointer">Xác nhận Hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Điều Phối BS Nghỉ Đột Xuất -->
<div id="modal-reassign-doc" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Điều Phối Lịch Khi Bác Sĩ Nghỉ Đột Xuất</h3>
            <button type="button" data-modal-close="modal-reassign-doc" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="reassign-doc-form" class="space-y-3.5 text-xs">
            <input type="hidden" name="scope" value="all_upcoming">
            <input type="hidden" name="absent_doctor_id" id="ra-absent-doc-id" value="">
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Bác sĩ đang nghỉ *</label>
                    <select name="absent_doctor" id="ra-absent-doc" required onchange="kcOnAbsentDocChanged()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>" data-doc-id="<?= (int)$d['id'] ?>" data-spec-id="<?= (int)($d['specialty_id'] ?? 0) ?>"><?= htmlspecialchars($d['name']) ?> · <?= htmlspecialchars($d['specialty']) ?> (<?= htmlspecialchars($d['status_text']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Hình thức xử lý *</label>
                    <select name="reassign_action" id="ra-action" onchange="kcOnReassignActionChanged()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white font-semibold">
                        <option value="reassign">Chuyển sang Bác sĩ thay thế (cùng chuyên khoa)</option>
                        <option value="reschedule">Dời sang ngày / khung giờ khác</option>
                        <option value="cancel">Hủy lịch (Khách không đồng ý đổi)</option>
                    </select>
                </div>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div><label class="font-bold block mb-1">Nghỉ từ ngày</label><input type="date" name="date_from" id="ra-date-from" value="<?= $todayIso ?>" onchange="kcRenderReassignAffected()" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs"></div>
                <div><label class="font-bold block mb-1">Đến ngày</label><input type="date" name="date_to" id="ra-date-to" onchange="kcRenderReassignAffected()" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs"></div>
                <div><label class="font-bold block mb-1">Lý do nghỉ</label><input type="text" name="absent_reason" placeholder="Công tác / Nghỉ đột xuất..." class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs"></div>
            </div>
            <div id="ra-replacement-wrap">
                <label class="font-bold block mb-1">Bác sĩ thay thế cùng chuyên khoa *</label>
                <select name="replacement_doctor" id="ra-rep-doc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): if (($d['status'] ?? '') === 'off') continue; ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>" data-doc-id="<?= (int)$d['id'] ?>" data-spec-id="<?= (int)($d['specialty_id'] ?? 0) ?>"><?= htmlspecialchars($d['name']) ?> · <?= htmlspecialchars($d['specialty']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="ra-resched-wrap" class="hidden grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Dời sang ngày mới *</label><input type="date" name="new_date" id="ra-new-date" min="<?= $todayIso ?>" value="<?= $todayIso ?>" onchange="kcSyncReassignSlots()" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Khung giờ dự kiến mới (theo 3 ca) *</label><select name="new_time" id="ra-new-time" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm bg-white"></select></div>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-secondary">Danh sách lịch bị ảnh hưởng (hiện rõ SĐT để gọi báo khách):</span>
                    <span id="ra-affected-count" class="text-[11px] font-bold text-amber-700"></span>
                </div>
                <div id="ra-affected-list" class="max-h-44 overflow-y-auto rounded-2xl border border-dominant-border bg-dominant-bg p-2.5 space-y-1.5"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-sm cursor-pointer">Thực hiện điều phối &amp; Đồng bộ lên Cổng Phụ huynh</button>
        </form>
    </div>
</div>

<script>
const _todayIso = '<?= $todayIso ?>';
const _staffAllAppts = <?= json_encode(array_values(array_map(fn($x) => [
    'db_id' => (int)$x['db_id'],
    'patient' => $x['patient'],
    'parent_name' => $x['parent_name'],
    'phone' => $x['phone'],
    'doctor' => $x['doctor'],
    'date' => $x['date'],
    'date_iso' => $x['date_iso'],
    'time_range' => $x['time_range'],
    'workflow_status' => $x['workflow_status'] ?? 'da_dat_lich',
], $appointments)), JSON_UNESCAPED_UNICODE) ?>;
let _apptTab = 'active';
let _quickDateMode = 'all';
let _apptPage = 1;
const _apptPageSize = 15;
let _staffApptSyncTick = <?= (int)($syncTick ?? 1) ?>;

function kcNormText(str) {
    return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
}

function _addDaysIso(baseIso, delta) {
    const d = new Date(baseIso + 'T00:00:00');
    d.setDate(d.getDate() + delta);
    return d.toISOString().slice(0, 10);
}

function kcSetQuickDateMode(mode) {
    _quickDateMode = mode;
    document.querySelectorAll('.kc-qdate-btn').forEach(b => {
        const active = b.dataset.qdate === mode;
        b.className = 'kc-qdate-btn px-3 py-1.5 rounded-xl font-bold cursor-pointer ' +
            (active ? 'bg-secondary text-white shadow-sm' : 'border border-dominant-border text-slate-600 hover:bg-secondary-light');
    });
    if (mode !== 'custom') {
        document.getElementById('appt-dt-from').value = '';
        document.getElementById('appt-dt-to').value = '';
    }
    kcFilterAppts();
}

function kcClearDateRange() {
    document.getElementById('appt-dt-from').value = '';
    document.getElementById('appt-dt-to').value = '';
    kcSetQuickDateMode('today');
}

function kcSwitchApptTab(tab) {
    _apptTab = tab;
    const isAct = tab === 'active';
    document.getElementById('tab-btn-active').className = 'px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center gap-2 ' +
        (isAct ? 'shadow-sm bg-secondary text-white' : 'bg-white border border-dominant-border text-slate-600 hover:bg-secondary-light');
    document.getElementById('tab-btn-cancelled').className = 'px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center gap-2 ' +
        (!isAct ? 'shadow-sm bg-rose-600 text-white' : 'bg-white border border-dominant-border text-slate-600 hover:bg-rose-50');
    document.getElementById('bulk-action-bar').classList.toggle('hidden', !isAct);
    kcFilterAppts();
}

function kcGoApptPage(page) {
    _apptPage = Math.max(1, page || 1);
    kcFilterAppts(false);
}

function kcFilterAppts(resetPage = true) {
    if (resetPage) _apptPage = 1;
    const q = kcNormText((document.getElementById('appt-search').value || '').trim());
    const doc = document.getElementById('appt-doc-filter').value;
    const spec = document.getElementById('appt-spec-filter')?.value || '';
    const shift = document.getElementById('appt-shift-filter').value;
    const hist = document.getElementById('appt-history-filter').value;
    const tp = document.getElementById('appt-type-filter').value;
    const ch = document.getElementById('appt-channel-filter').value;
    const dtFrom = document.getElementById('appt-dt-from').value;
    const dtTo = document.getElementById('appt-dt-to').value;

    const rows = document.querySelectorAll('.appt-row');
    let actCount = 0;
    let canCount = 0;
    const matchedCurrentTab = [];

    rows.forEach(r => {
        r.classList.add('hidden');
        const dIso = r.dataset.dateIso || '';
        let dateOk = true;
        if (_quickDateMode === 'today') dateOk = (dIso === _todayIso);
        else if (_quickDateMode === 'other_day') dateOk = (dIso > _todayIso);
        else if (_quickDateMode === 'next1') dateOk = (dIso >= _todayIso && dIso <= _addDaysIso(_todayIso, 1));
        else if (_quickDateMode === 'next3') dateOk = (dIso >= _todayIso && dIso <= _addDaysIso(_todayIso, 3));
        else if (_quickDateMode === 'past') dateOk = (dIso < _todayIso);
        else if (_quickDateMode === 'custom') {
            if (dtFrom && dIso < dtFrom) dateOk = false;
            if (dtTo && dIso > dtTo) dateOk = false;
        }

        const matchFilters = dateOk
            && (!q || kcNormText(r.dataset.search || '').includes(q))
            && (!doc || r.dataset.doc === doc)
            && (!spec || (r.dataset.spec || '') === spec)
            && (!shift || r.dataset.shift === shift)
            && (!hist || r.dataset.history === hist)
            && (!tp || r.dataset.type === tp)
            && (!ch || r.dataset.channel === ch);

        if (matchFilters) {
            if (r.dataset.tab === 'active') actCount++;
            else canCount++;
            if (r.dataset.tab === _apptTab) {
                matchedCurrentTab.push(r);
            }
        }
    });

    const total = matchedCurrentTab.length;
    const totalPages = Math.max(1, Math.ceil(total / _apptPageSize));
    if (_apptPage > totalPages) _apptPage = totalPages;
    const startIdx = (_apptPage - 1) * _apptPageSize;
    const endIdx = Math.min(total, startIdx + _apptPageSize);

    for (let i = startIdx; i < endIdx; i++) {
        const row = matchedCurrentTab[i];
        row.classList.remove('hidden');
        const sttCell = row.querySelector('.appt-stt-cell');
        if (sttCell) sttCell.textContent = i + 1;
    }

    document.getElementById('tab-count-active').textContent = actCount;
    document.getElementById('tab-count-cancelled').textContent = canCount;
    document.getElementById('appt-empty-filter-row').classList.toggle('hidden', total > 0);

    const infoEl = document.getElementById('appt-pagination-info');
    if (infoEl) {
        infoEl.textContent = total > 0
            ? `Hiển thị ${startIdx + 1}–${endIdx} / ${total} lịch hẹn (Trang ${_apptPage}/${totalPages})`
            : 'Hiển thị 0–0 / 0 lịch hẹn';
    }
    const ctrlEl = document.getElementById('appt-pagination-controls');
    if (ctrlEl) {
        if (total <= _apptPageSize) {
            ctrlEl.innerHTML = '';
        } else {
            let btns = `<button type="button" onclick="kcGoApptPage(${_apptPage - 1})" ${_apptPage <= 1 ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-dominant-border bg-white font-bold ${_apptPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-50 cursor-pointer'}">Trước</button>`;
            for (let p = 1; p <= totalPages; p++) {
                btns += `<button type="button" onclick="kcGoApptPage(${p})" class="px-2.5 py-1.5 rounded-lg border font-bold cursor-pointer ${p === _apptPage ? 'bg-secondary text-white border-secondary' : 'bg-white border-dominant-border text-slate-600 hover:bg-slate-50'}">${p}</button>`;
            }
            btns += `<button type="button" onclick="kcGoApptPage(${_apptPage + 1})" ${_apptPage >= totalPages ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-dominant-border bg-white font-bold ${_apptPage >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-50 cursor-pointer'}">Sau</button>`;
            ctrlEl.innerHTML = btns;
        }
    }
    kcRefreshBulkCount();
}

function kcToggleCheckAll(master) {
    document.querySelectorAll('.appt-row').forEach(r => {
        if (r.classList.contains('hidden')) return;
        const cb = r.querySelector('.appt-row-cb');
        if (cb) cb.checked = master.checked;
    });
    kcRefreshBulkCount();
}

function kcSelectAllNoHistoryVisible() {
    document.querySelectorAll('.appt-row').forEach(r => {
        if (r.classList.contains('hidden') || r.dataset.history !== 'no_history') return;
        const cb = r.querySelector('.appt-row-cb');
        if (cb) cb.checked = true;
    });
    kcRefreshBulkCount();
}

function kcClearBulkSelection() {
    const master = document.getElementById('appt-check-all');
    if (master) master.checked = false;
    document.querySelectorAll('.appt-row-cb').forEach(cb => { cb.checked = false; });
    kcRefreshBulkCount();
}

function kcRefreshBulkCount() {
    const cbs = Array.from(document.querySelectorAll('.appt-row:not(.hidden) .appt-row-cb:checked'));
    const btn = document.getElementById('btn-bulk-cancel');
    const clr = document.getElementById('btn-bulk-clear');
    const cnt = document.getElementById('bulk-selected-count');
    if (cnt) cnt.textContent = cbs.length;
    if (btn) btn.classList.toggle('hidden', cbs.length === 0);
    if (clr) clr.classList.toggle('hidden', cbs.length === 0);
}

let _pendingCancelItems = [];
function kcOpenCancelApptModal(items) {
    _pendingCancelItems = items || [];
    if (!_pendingCancelItems.length) return;
    document.getElementById('sc-title').textContent = _pendingCancelItems.length > 1
        ? `Hủy Hàng Loạt (${_pendingCancelItems.length} Lịch Hẹn)`
        : 'Xác Nhận Hủy Lịch Hẹn';
    document.getElementById('sc-reason').value = _pendingCancelItems.length > 1 ? 'Lịch ảo / Spam / Không nghe máy' : '';
    document.getElementById('sc-extra').value = '';
    document.getElementById('sc-summary-list').innerHTML = _pendingCancelItems.map((it, idx) => `
        <div class="flex flex-wrap justify-between gap-2 pb-1 border-b border-rose-200/60 last:border-0">
            <span><strong>${idx + 1}. ${escapeHtml(it.patient)}</strong> · PH: ${escapeHtml(it.parent_name || '')} (${escapeHtml(it.phone || '')})</span>
            <span class="text-slate-600">${escapeHtml(it.time_range || '')} · ${escapeHtml(it.date || '')} · ${escapeHtml(it.doctor || '')}</span>
        </div>`).join('');
    openModal('modal-staff-cancel');
}

function kcBulkCancelSelected() {
    const cbs = Array.from(document.querySelectorAll('.appt-row:not(.hidden) .appt-row-cb:checked'));
    if (!cbs.length) return;
    const ids = cbs.map(c => parseInt(c.value, 10));
    const items = _staffAllAppts.filter(a => ids.includes(a.db_id));
    kcOpenCancelApptModal(items.length ? items : ids.map(id => ({ db_id: id, patient: 'Lịch #' + id })));
}

document.getElementById('staff-cancel-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const baseReason = document.getElementById('sc-reason').value.trim();
    const extra = document.getElementById('sc-extra').value.trim();
    const fullReason = extra ? `${baseReason} — ${extra}` : baseReason;
    if (!baseReason || !_pendingCancelItems.length) return;
    try {
        if (_pendingCancelItems.length === 1) {
            const res = await kcPost('index.php?page=staff&action=cancel_appointment', { id: _pendingCancelItems[0].db_id, reason: fullReason });
            showToast('Đã hủy lịch hẹn', res.message, 'success');
        } else {
            const fd = new FormData();
            _pendingCancelItems.forEach(it => fd.append('ids[]', it.db_id));
            fd.append('reason', fullReason);
            const res = await kcPost('index.php?page=staff&action=bulk_cancel_appointments', fd);
            showToast('Đã xử lý hàng loạt', res.message, 'success');
        }
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

async function kcSyncStaffSlots(prefix, preferred = '') {
    const dEl = document.getElementById(prefix + '-date');
    const tEl = document.getElementById(prefix + '-time');
    const nEl = document.getElementById(prefix + '-shift-note');
    if (!dEl || !tEl || !window.KcBookingFlow) return;
    const tp = document.getElementById(prefix + '-appt-type')?.value || '';
    const docs = tp === 'Khám thường' ? [] : Array.from(document.querySelectorAll('.' + prefix + '-doc-cb:checked')).map(c => c.value);
    const sp = tp === 'Khám thường' ? (document.getElementById(prefix + '-specialty')?.value || '') : '';
    try {
        const sch = await KcBookingFlow.fetchSchedule({
            endpoint: 'index.php?page=staff&action=slots_schedule',
            date: dEl.value,
            doctors: docs,
            specialty: sp,
        });
        KcBookingFlow.syncSelectWithSchedule(tEl, sch, preferred, nEl);
    } catch (e) {}
}

function kcOnNewApptTypeChanged() {
    const tp = document.getElementById('na-appt-type')?.value || '';
    const isCommon = tp === 'Khám thường';
    document.getElementById('na-specialty-wrap').classList.toggle('hidden', !isCommon);
    document.getElementById('na-doctors-wrap').classList.toggle('hidden', isCommon);
    const pvWrap = document.getElementById('na-past-visits-wrap');
    if (pvWrap) {
        pvWrap.classList.toggle('hidden', tp !== 'Tái khám' || !document.getElementById('na-past-visit')?.options?.length || document.getElementById('na-past-visit').options.length <= 1);
    }
    kcSyncStaffSlots('na');
}

function kcOnPickStaffPastVisit(sel) {
    const opt = sel.selectedOptions && sel.selectedOptions[0];
    if (!opt) return;
    const docId = opt.getAttribute('data-doc-id') || '';
    if (docId) {
        document.querySelectorAll('.na-doc-cb').forEach(cb => {
            cb.checked = (!cb.disabled && cb.value === docId);
        });
    }
    kcSyncStaffSlots('na');
}

function kcResetNewApptCustomer(clearPhoneName = true) {
    document.getElementById('na-patient-id').value = '';
    document.getElementById('na-patient').value = '';
    document.getElementById('na-dob').value = '';
    document.getElementById('na-temp-weight').value = '';
    document.getElementById('na-reason').value = '';
    document.getElementById('na-notes').value = '';
    document.getElementById('na-cust-results').innerHTML = '';
    const pvSel = document.getElementById('na-past-visit');
    if (pvSel) pvSel.innerHTML = '<option value="">-- Chọn đợt khám cũ --</option>';
    document.getElementById('na-past-visits-wrap')?.classList.add('hidden');
    if (clearPhoneName) {
        document.getElementById('na-parent').value = '';
        document.getElementById('na-phone').value = '';
        document.getElementById('na-cust-lookup').value = '';
    }
}

let _naLookupTimer = null;
function kcLookupCustomerForNewAppt() {
    clearTimeout(_naLookupTimer);
    const q = (document.getElementById('na-cust-lookup').value || '').trim();
    const box = document.getElementById('na-cust-results');
    if (!q) { box.innerHTML = ''; return; }
    _naLookupTimer = setTimeout(async () => {
        try {
            const r = await fetch('index.php?page=staff&action=search_patient&q=' + encodeURIComponent(q));
            const j = await r.json();
            const pats = j.patients || [];
            if (!pats.length) {
                box.innerHTML = '<div class="text-slate-500">Không tìm thấy hồ sơ cũ — nhập trực tiếp ở bên dưới.</div>';
                return;
            }
            box.innerHTML = pats.map(p => `
                <div class="p-2 rounded-xl bg-white border border-dominant-border flex items-center justify-between gap-2">
                    <div>
                        <strong>${escapeHtml(p.name)}</strong> (${escapeHtml(p.age)}) · PH: ${escapeHtml(p.guardian)} (${escapeHtml(p.sdt_che_giua || p.phone)})
                    </div>
                    <button type="button" onclick='kcPickLookupPatient(${JSON.stringify(p).replace(/'/g, '&#39;')})' class="px-2.5 py-1 rounded-lg bg-secondary text-white font-bold cursor-pointer">Chọn bé này</button>
                </div>`).join('');
        } catch (e) {}
    }, 220);
}

function kcPickLookupPatient(p) {
    document.getElementById('na-patient-id').value = p.id || '';
    document.getElementById('na-parent').value = p.guardian || '';
    document.getElementById('na-phone').value = p.phone || '';
    document.getElementById('na-patient').value = p.name || '';
    document.getElementById('na-dob').value = p.dob_iso || '';
    const pvSel = document.getElementById('na-past-visit');
    if (pvSel) {
        pvSel.innerHTML = '<option value="">-- Chọn đợt khám cũ --</option>';
        (p.past_visits || []).forEach(v => {
            const opt = document.createElement('option');
            opt.value = v.id || '';
            opt.setAttribute('data-doc-id', v.doctor_id || '');
            opt.textContent = `${v.date} · ${v.doctor} (${v.diagnosis || 'Khám nhi'})`;
            pvSel.appendChild(opt);
        });
        kcOnNewApptTypeChanged();
    }
    showToast('Đã điền thông tin bé ' + p.name, 'Chỉ cần chọn ngày, giờ & lưu lịch hẹn.', 'info');
}

function kcOpenNewAppt() {
    kcResetNewApptCustomer(true);
    document.getElementById('na-date').value = _todayIso;
    if (document.getElementById('na-override-cb')) {
        document.getElementById('na-override-cb').checked = false;
        document.getElementById('na-override-reason-wrap')?.classList.add('hidden');
    }
    kcOnNewApptTypeChanged();
    openModal('modal-new-appt');
}

async function kcPostNewAppt(form, addAnother = false, confirmReplace = false) {
    const tEl = document.getElementById('na-time');
    if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
        const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason') || 'Bạn không thể đặt lịch khi ca đang bắt đầu.';
        showToast('Không thể đặt lịch ca đã bắt đầu', msg, 'warning');
        return;
    }
    const fd = new FormData(form);
    if (confirmReplace) fd.append('confirm_replace', '1');
    try {
        const res = await kcPost('index.php?page=staff&action=create_appointment', fd);
        if (res.conflict && res.existing) {
            const timeLbl = document.getElementById('na-time')?.selectedOptions[0]?.textContent || fd.get('time');
            KcBookingFlow.showConflictModal(res.existing, fd.get('date'), timeLbl, () => kcPostNewAppt(form, addAnother, true));
            return;
        }
        showToast('Đã tạo lịch hẹn!', res.message, 'success');
        if (addAnother) {
            // Giữ lại Phụ huynh & SĐT, xóa Tên bé / Ngày sinh / Triệu chứng để đặt cho bé tiếp theo cùng gia đình
            document.getElementById('na-patient-id').value = '';
            document.getElementById('na-patient').value = '';
            document.getElementById('na-dob').value = '';
            document.getElementById('na-reason').value = '';
            document.getElementById('na-notes').value = '';
            kcSyncStaffSlots('na');
        } else {
            setTimeout(() => location.reload(), 650);
        }
    } catch (err) { showToast('Không thể tạo lịch', err.message, 'error'); }
}

document.getElementById('new-appt-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    kcPostNewAppt(e.target, false, false);
});

function kcSubmitNewApptAndAddSibling() {
    const form = document.getElementById('new-appt-form');
    if (form.reportValidity()) {
        kcPostNewAppt(form, true, false);
    }
}

function kcOnEditApptTypeChanged() {
    const tp = document.getElementById('ea-appt-type')?.value || '';
    const isCommon = tp === 'Khám thường';
    document.getElementById('ea-specialty-wrap')?.classList.toggle('hidden', !isCommon);
    document.getElementById('ea-doctor-wrap')?.classList.toggle('hidden', isCommon);
    kcSyncEditApptSlots();
}

async function kcSyncEditApptSlots(preferred = '') {
    const id = document.getElementById('ea-id').value;
    const date = document.getElementById('ea-date').value;
    const tp = document.getElementById('ea-appt-type')?.value || '';
    const docVal = tp === 'Khám thường' ? '' : (document.getElementById('ea-doctor').value || '');
    const sp = tp === 'Khám thường' ? (document.getElementById('ea-specialty')?.value || '') : '';
    const tEl = document.getElementById('ea-time');
    const nEl = document.getElementById('ea-shift-note');
    try {
        const sch = await KcBookingFlow.fetchSchedule({
            endpoint: 'index.php?page=staff&action=slots_schedule',
            date,
            doctors: (docVal && docVal !== 'any') ? [docVal] : [],
            specialty: sp,
            excludeId: parseInt(id || '0', 10),
        });
        KcBookingFlow.syncSelectWithSchedule(tEl, sch, preferred, nEl);
    } catch (e) {}
}

function kcOpenEditAppt(a) {
    const isIncomplete = Boolean(a.is_placeholder_child) || !a.dob || a.patient === 'Chưa có thông tin bé';
    document.getElementById('ea-modal-title').textContent = isIncomplete ? 'Bổ Sung Thông Tin Bệnh Nhi & Lịch Hẹn' : 'Chỉnh Sửa Lịch Hẹn';
    document.getElementById('ea-id').value = a.db_id;
    document.getElementById('ea-locked-meta').innerHTML = `
        <div><strong>Kênh đặt [Khóa]:</strong> ${escapeHtml(a.channel_label || a.type || '')}</div>
        <div><strong>Lịch sử khám [Khóa]:</strong> ${a.history_group === 'has_history' ? 'Đã từng khám' : 'Chưa có LS khám'}</div>
        <div><strong>Lịch cũ [Khóa]:</strong> ${escapeHtml(a.time_range)} · ${escapeHtml(a.date)}</div>
        <div><strong>Thời điểm đặt [Khóa]:</strong> ${escapeHtml(a.created_at || '—')}</div>`;
    document.getElementById('ea-parent').value = a.parent_name || '';
    document.getElementById('ea-phone').value = a.phone || '';
    document.getElementById('ea-patient').value = a.is_placeholder_child ? '' : (a.patient || '');
    document.getElementById('ea-placeholder-hint')?.classList.toggle('hidden', !isIncomplete);
    document.getElementById('ea-dob').value = a.dob || '';
    if (document.getElementById('ea-gender')) {
        document.getElementById('ea-gender').value = a.gender === 'Nữ' ? 'Nữ' : 'Nam';
    }
    document.getElementById('ea-appt-type').value = a.appointment_type || 'Đích danh BS';
    if (document.getElementById('ea-specialty')) document.getElementById('ea-specialty').value = a.specialty || '';
    const docSel = document.getElementById('ea-doctor');
    const matchedOpt = Array.from(docSel.options).find(o => o.value === a.doctor);
    docSel.value = matchedOpt ? a.doctor : 'any';
    document.getElementById('ea-date').value = a.date_iso || _todayIso;
    document.getElementById('ea-reason').value = a.reason || '';
    document.getElementById('ea-notes').value = a.customer_note || '';
    const isCommon = (document.getElementById('ea-appt-type').value === 'Khám thường');
    document.getElementById('ea-specialty-wrap')?.classList.toggle('hidden', !isCommon);
    document.getElementById('ea-doctor-wrap')?.classList.toggle('hidden', isCommon);
    openModal('modal-edit-appt');
    kcSyncEditApptSlots(a.time || '');
}

document.getElementById('edit-appt-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const tEl = document.getElementById('ea-time');
    if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
        const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason') || 'Bạn không thể dời vào ca đã bắt đầu.';
        showToast('Không thể lưu vào ca đã bắt đầu', msg, 'warning');
        return;
    }
    try {
        const res = await kcPost('index.php?page=staff&action=update_appointment', new FormData(e.target));
        showToast('Đã cập nhật!', res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Không thể cập nhật', err.message, 'error'); }
});

function kcOpenReassignModal() {
    kcOnAbsentDocChanged();
    kcOnReassignActionChanged();
    openModal('modal-reassign-doc');
}

function kcOnAbsentDocChanged() {
    const absSel = document.getElementById('ra-absent-doc');
    const opt = absSel?.selectedOptions?.[0];
    const absId = opt?.getAttribute('data-doc-id') || '';
    const absSpec = opt?.getAttribute('data-spec-id') || '';
    const hiddenId = document.getElementById('ra-absent-doc-id');
    if (hiddenId) hiddenId.value = absId;

    // Lọc danh sách BS thay thế cùng chuyên khoa & khác BS đang nghỉ
    const repSel = document.getElementById('ra-rep-doc');
    if (repSel) {
        let firstEnabled = '';
        Array.from(repSel.options).forEach(o => {
            const sameDoc = o.getAttribute('data-doc-id') === absId;
            const diffSpec = absSpec && absSpec !== '0' && o.getAttribute('data-spec-id') && o.getAttribute('data-spec-id') !== absSpec;
            o.hidden = sameDoc || diffSpec;
            o.disabled = sameDoc || diffSpec;
            if (!o.disabled && !firstEnabled) firstEnabled = o.value;
        });
        if (firstEnabled) repSel.value = firstEnabled;
    }
    kcRenderReassignAffected();
}

async function kcSyncReassignSlots() {
    const dEl = document.getElementById('ra-new-date');
    const tEl = document.getElementById('ra-new-time');
    if (!dEl || !tEl || !window.KcBookingFlow) return;
    try {
        const sch = await KcBookingFlow.fetchSchedule({
            endpoint: 'index.php?page=staff&action=slots_schedule',
            date: dEl.value,
            doctors: [],
        });
        KcBookingFlow.syncSelectWithSchedule(tEl, sch, '');
    } catch (e) {}
}

function kcOnReassignActionChanged() {
    const act = document.getElementById('ra-action')?.value || 'reassign';
    document.getElementById('ra-replacement-wrap')?.classList.toggle('hidden', act !== 'reassign');
    document.getElementById('ra-resched-wrap')?.classList.toggle('hidden', act !== 'reschedule');
    if (act === 'reschedule') kcSyncReassignSlots();
}

function kcRenderReassignAffected() {
    const absDoc = document.getElementById('ra-absent-doc')?.value || '';
    const dFrom = document.getElementById('ra-date-from')?.value || '';
    const dTo = document.getElementById('ra-date-to')?.value || '';
    const box = document.getElementById('ra-affected-list');
    const cnt = document.getElementById('ra-affected-count');
    if (!box) return;
    const hits = _staffAllAppts.filter(a => {
        if (['da_huy', 'da_huy_luot', 'khach_vang_mat', 'da_thanh_toan'].includes(a.workflow_status)) return false;
        if (a.doctor !== absDoc) return false;
        if (dFrom && a.date_iso < dFrom) return false;
        if (dTo && a.date_iso > dTo) return false;
        return true;
    });
    if (cnt) cnt.textContent = hits.length + ' lịch ảnh hưởng';
    if (!hits.length) {
        box.innerHTML = '<div class="text-slate-400 text-center py-3">Không có lịch hẹn mở nào của bác sĩ này trong khoảng ngày chọn.</div>';
        return;
    }
    box.innerHTML = hits.map(a => `
        <label class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white border border-dominant-border cursor-pointer">
            <span class="flex items-center gap-2 min-w-0">
                <input type="checkbox" name="selected_ids[]" value="${a.db_id}" checked class="w-4 h-4 accent-amber-600 shrink-0">
                <span class="truncate"><strong>${escapeHtml(a.patient)}</strong> · PH: ${escapeHtml(a.parent_name || '')} · <strong class="text-secondary">${escapeHtml(a.phone)}</strong></span>
            </span>
            <span class="text-[11px] font-bold text-slate-600 shrink-0">${escapeHtml(a.time_range)} · ${escapeHtml(a.date)}</span>
        </label>`).join('');
}

async function kcSyncRestoreSlots(preferred = '') {
    const id = document.getElementById('rs-id').value;
    const date = document.getElementById('rs-date').value;
    const docId = document.getElementById('rs-doc-id').value;
    const tEl = document.getElementById('rs-time');
    try {
        const sch = await KcBookingFlow.fetchSchedule({
            endpoint: 'index.php?page=staff&action=slots_schedule',
            date,
            doctors: (docId && docId !== '0') ? [docId] : [],
            excludeId: parseInt(id || '0', 10),
        });
        KcBookingFlow.syncSelectWithSchedule(tEl, sch, preferred);
    } catch (e) {}
}

function kcOpenRestoreAppt(a) {
    document.getElementById('rs-id').value = a.db_id;
    document.getElementById('rs-doc-id').value = a.doctor_id || '';
    document.getElementById('rs-info').textContent = `${a.patient} · PH: ${a.parent_name} (${a.phone}) · BS: ${a.doctor}`;
    const minDate = a.date_iso >= _todayIso ? a.date_iso : _todayIso;
    document.getElementById('rs-date').value = minDate;
    document.getElementById('rs-notes').value = a.customer_note || '';
    openModal('modal-restore-appt');
    kcSyncRestoreSlots(a.time || '');
}

document.getElementById('restore-appt-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=restore_appointment', new FormData(e.target));
        showToast('Hoàn tác thành công!', res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Không thể hoàn tác', err.message, 'error'); }
});

document.getElementById('reassign-doc-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=reassign_doctor', new FormData(e.target));
        showToast('Điều phối thành công!', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

document.addEventListener('DOMContentLoaded', () => {
    kcFilterAppts();
});

// Đồng bộ 2 chiều real-time an toàn (hiện thanh thông báo nổi, không làm mất dữ liệu đang nhập)
if (window.KcSyncWatcher) {
    KcSyncWatcher.start({
        endpoint: 'index.php?page=staff&action=sync_tick',
        initialTick: _staffApptSyncTick,
        intervalMs: 6000,
        label: 'Danh sách Lịch hẹn vừa có cập nhật mới từ Cổng Phụ huynh / Quầy',
    });
}
</script>
