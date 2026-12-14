<?php
$queueList = $queueList ?? [];
$todayAppointments = $todayAppointments ?? [];
$noShowAppointments = $noShowAppointments ?? [];
$doctors = $doctors ?? [];
$doctorWaitCounts = $doctorWaitCounts ?? [];
$rooms = $rooms ?? [];
$specialties = $specialties ?? [];
$shiftsConfig = $shiftsConfig ?? WorkflowStore::getShiftConfig();
$todayIso = date('Y-m-d');

// Fallback hợp nhất nếu view được render trực tiếp ngoài StaffController::reception()
if (!isset($unifiedCases) || !isset($sectionCounts)) {
    $unifiedCases = [];
    $linkedApptIds = [];
    $seenApptIds = [];
    foreach ($queueList as $q) {
        $apptId = (int)($q['appointment_id'] ?? 0);
        if ($apptId > 0) $linkedApptIds[$apptId] = true;
        $wfKey = (string)($q['workflow_status'] ?? 'cho_kham');
        $shiftKey = WorkflowStore::detectShiftKey(substr((string)($q['time'] ?? '08:00'), 0, 5));
        $secs = ['all'];
        if ($wfKey === 'cho_kham') $secs[] = 'waiting';
        elseif ($wfKey === 'da_thanh_toan') $secs[] = 'paid';
        elseif ($wfKey === 'da_huy_luot') $secs[] = 'cancelled';
        $unifiedCases[] = [
            'uid' => 'q_' . (int)($q['id'] ?? 0),
            'source' => 'queue',
            'wf_key' => $wfKey,
            'shift_key' => $shiftKey,
            'sections' => $secs,
            'search_text' => mb_strtolower(trim(($q['patient_name'] ?? '') . ' ' . ($q['parent_name'] ?? '') . ' ' . ($q['phone'] ?? '') . ' ' . implode(' ', $q['doctors_list'] ?? [$q['doctor'] ?? '']) . ' ' . ($q['symptoms'] ?? '')), 'UTF-8'),
            'raw' => $q,
        ];
    }
    foreach ($todayAppointments as $ap) {
        $apId = (int)($ap['db_id'] ?? 0);
        if ($apId > 0 && isset($linkedApptIds[$apId])) continue;
        if ($apId > 0) $seenApptIds[$apId] = true;
        $wfKey = (string)($ap['workflow_status'] ?? 'chua_den');
        if ($wfKey === 'cho_kham' && empty($ap['vitals_completed'])) {
            $wfKey = 'chua_den';
        }
        $shiftKey = (string)($ap['shift_key'] ?? WorkflowStore::detectShiftKey((string)($ap['time'] ?? '08:00')));
        $secs = ['all'];
        if (in_array($wfKey, ['chua_den', 'da_dat_lich'], true)) $secs[] = 'not_arrived';
        elseif ($wfKey === 'da_thanh_toan') $secs[] = 'paid';
        elseif (in_array($wfKey, ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) $secs[] = 'cancelled';
        elseif (in_array($wfKey, ['cho_kham', 'dang_kham'], true)) $secs[] = 'waiting';
        $unifiedCases[] = [
            'uid' => 'a_' . $apId,
            'source' => 'appt',
            'wf_key' => $wfKey,
            'shift_key' => $shiftKey,
            'sections' => $secs,
            'search_text' => mb_strtolower(trim(($ap['patient'] ?? '') . ' ' . ($ap['parent_name'] ?? '') . ' ' . ($ap['phone'] ?? '') . ' ' . ($ap['doctor'] ?? '') . ' ' . ($ap['reason'] ?? '')), 'UTF-8'),
            'raw' => $ap,
        ];
    }
    foreach ($noShowAppointments as $ns) {
        $nsId = (int)($ns['db_id'] ?? 0);
        if ($nsId > 0 && (isset($linkedApptIds[$nsId]) || isset($seenApptIds[$nsId]))) continue;
        $shiftKey = (string)($ns['shift_key'] ?? WorkflowStore::detectShiftKey((string)($ns['time'] ?? '08:00')));
        $unifiedCases[] = [
            'uid' => 'ns_' . $nsId,
            'source' => 'appt',
            'wf_key' => 'khach_vang_mat',
            'shift_key' => $shiftKey,
            'sections' => ['all', 'cancelled'],
            'search_text' => mb_strtolower(trim(($ns['patient'] ?? '') . ' ' . ($ns['parent_name'] ?? '') . ' ' . ($ns['phone'] ?? '') . ' ' . ($ns['doctor'] ?? '') . ' ' . ($ns['cancel_reason'] ?? '')), 'UTF-8'),
            'raw' => $ns,
        ];
    }
    $sectionCounts = ['all' => 0, 'waiting' => 0, 'not_arrived' => 0, 'paid' => 0, 'cancelled' => 0];
    foreach ($unifiedCases as $uc) {
        foreach ($uc['sections'] as $sec) {
            if (isset($sectionCounts[$sec])) $sectionCounts[$sec]++;
        }
    }
}

$medCatalog = array_map(fn($m) => [
    'med_id' => (int)$m['id'],
    'name' => $m['name'],
    'unit' => $m['unit'],
    'price' => (float)$m['price_sell'],
    'stock' => (int)$m['stock_qty'],
    'group' => $m['group'],
], $medications ?? []);
?>
<div class="space-y-5">
    <?php
        $consultationActiveTab = $consultationActiveTab ?? 'reception';
        require __DIR__ . '/_consultation_tabs.php';
    ?>
    <?php if (!empty($lockedDoctorAlerts)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-amber-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Cảnh báo Bác sĩ đang tạm nghỉ nhưng còn ca hẹn mở</div>
                <?php foreach ($lockedDoctorAlerts as $al): ?>
                    <div>• <strong><?= htmlspecialchars($al['doctor_name']) ?></strong> còn <?= (int)$al['appointment_count'] ?> lịch hẹn và <?= (int)$al['queue_count'] ?> lượt khám chưa điều phối.</div>
                <?php endforeach; ?>
            </div>
            <a href="index.php?page=staff&action=appointments" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold">Mở danh sách Lịch hẹn →</a>
        </div>
    <?php endif; ?>

    <!-- DANH SÁCH KHÁM (5 mục chọn + Bộ lọc trạng thái khớp từng mục + Tìm kiếm + Phân trang) -->
    <div id="rec-panel-queue" class="rec-panel space-y-5">
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-md space-y-4">
            <!-- Hàng 1: 5 mục lọc (Tất cả, Chờ / Đang khám, Chưa đến, Thanh toán, Đã hủy) + Nút Thêm ca khám mới -->
            <div class="flex flex-wrap items-center justify-between gap-3.5">
                <div class="inline-flex flex-wrap rounded-2xl bg-dominant-bg p-1.5 border border-dominant-border gap-1.5">
                    <button type="button" id="rec-mode-btn-all" onclick="kcSetUnifiedSection('all')" class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-secondary text-white shadow-sm transition cursor-pointer">
                        Tất cả (<?= (int)($sectionCounts['all'] ?? 0) ?>)
                    </button>
                    <button type="button" id="rec-mode-btn-waiting" onclick="kcSetUnifiedSection('waiting')" class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-secondary transition cursor-pointer">
                        Chờ / Đang khám (<?= (int)($sectionCounts['waiting'] ?? 0) ?>)
                    </button>
                    <button type="button" id="rec-mode-btn-not_arrived" onclick="kcSetUnifiedSection('not_arrived')" class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-secondary transition cursor-pointer">
                        Chưa đến (<?= (int)($sectionCounts['not_arrived'] ?? 0) ?>)
                    </button>
                    <button type="button" id="rec-mode-btn-paid" onclick="kcSetUnifiedSection('paid')" class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-secondary transition cursor-pointer">
                        Thanh toán (<?= (int)($sectionCounts['paid'] ?? 0) ?>)
                    </button>
                    <button type="button" id="rec-mode-btn-cancelled" onclick="kcSetUnifiedSection('cancelled')" class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-secondary transition cursor-pointer">
                        Đã hủy (<?= (int)($sectionCounts['cancelled'] ?? 0) ?>)
                    </button>
                </div>

                <a href="index.php?page=staff&action=new_visit" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Tiếp nhận & đo sinh hiệu') ?> id="rec-btn-new-visit" class="px-5 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white text-sm sm:text-base font-bold shadow-md flex items-center gap-2 transition cursor-pointer shrink-0">
                    <i data-lucide="plus-circle" class="w-5 h-5"></i>
                    <span>Thêm ca khám mới</span>
                </a>
            </div>

            <!-- Hàng 2: Tìm kiếm không dấu + Lọc theo Bác sĩ / Phòng khám / Trạng thái khớp theo tab / Ca khám -->
            <div class="flex flex-wrap items-center gap-2.5">
                <input type="text" id="rec-q-search" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" oninput="kcApplyUnifiedFilters(true)" placeholder="Tìm kiếm tên bé, phụ huynh, SĐT, bác sĩ, triệu chứng..." class="flex-1 min-w-[220px] px-4 py-2.5 rounded-2xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">

                <select id="rec-doc-filter" onchange="kcApplyUnifiedFilters(true)" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-bold bg-white">
                    <option value="">Tất cả Bác sĩ</option>
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="rec-room-filter" onchange="kcApplyUnifiedFilters(true)" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-bold bg-white">
                    <option value="">Tất cả Phòng khám</option>
                    <?php foreach ($rooms as $rm): ?>
                        <option value="<?= htmlspecialchars($rm['code']) ?>"><?= htmlspecialchars($rm['code']) ?> — <?= htmlspecialchars($rm['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="rec-wf-filter" onchange="kcApplyUnifiedFilters(true)" class="hidden px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-bold bg-white">
                    <option value="">Tất cả</option>
                </select>

                <select id="rec-shift-filter" onchange="kcApplyUnifiedFilters(true)" class="px-3 py-2.5 rounded-xl border border-dominant-border text-xs font-bold bg-white">
                    <option value="">Tất cả ca</option>
                    <option value="morning">Ca sáng</option>
                    <option value="afternoon">Ca chiều</option>
                    <option value="evening">Ca tối</option>
                </select>
            </div>
        </div>

        <!-- Bảng Hợp Nhất Có Phân Trang (15 dòng / trang) -->
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-dominant-bg text-slate-600 text-xs uppercase border-b border-dominant-border">
                        <tr>
                            <th class="px-4 py-3.5 text-left w-12">STT</th>
                            <th class="px-4 py-3.5 text-left">Bệnh nhi &amp; Phụ huynh</th>
                            <th class="px-4 py-3.5 text-left">Bác sĩ &amp; Chi tiết</th>
                            <th class="px-4 py-3.5 text-left">Giờ hẹn / Dự kiến</th>
                            <th class="px-4 py-3.5 text-left">Trạng thái</th>
                            <th class="px-4 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="rec-unified-tbody" class="divide-y divide-dominant-border">
                        <?php foreach ($unifiedCases as $idx => $uc):
                            $wfKey = $uc['wf_key'];
                            $secsAttr = implode(',', $uc['sections']);
                            $shiftKey = $uc['shift_key'];
                            $searchText = $uc['search_text'];

                            if ($uc['source'] === 'queue'):
                                $q = $uc['raw'];
                                $st = $q['status'] ?? 'waiting';
                                $wfLabel = $q['workflow_status_label'] ?? $q['status_text'];
                                $invSt = $q['invoice_status'] ?? '';
                                $stBadge = match ($wfKey) {
                                    'dang_kham' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'cho_thanh_toan' => 'bg-amber-100 text-amber-800 border-amber-300',
                                    'da_thanh_toan' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                    'da_huy_luot' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                };
                        ?>
                                <tr class="rec-unified-row hover:bg-dominant-bg/40 transition cursor-pointer"
                                    title="Bấm để xem / sửa thông tin bé"
                                    onclick="kcOnRecRowClick(event, <?= json_attr(['patient_id' => (int)($q['patient_id'] ?? 0), 'appointment_id' => (int)($q['appointment_id'] ?? 0), 'is_queue' => true, 'patient_name' => $q['patient_name'] ?? '', 'parent_name' => $q['parent_name'] ?? '', 'phone' => $q['phone'] ?? '', 'dob' => $q['dob'] ?? '', 'gender' => $q['gender'] ?? 'Nam']) ?>)"
                                    data-sections="<?= htmlspecialchars($secsAttr) ?>"
                                    data-wf="<?= htmlspecialchars($wfKey) ?>"
                                    data-shift="<?= htmlspecialchars($shiftKey) ?>"
                                    data-doc="<?= htmlspecialchars((string)($q['doctor'] ?? '')) ?>"
                                    data-room="<?= htmlspecialchars((string)($q['room'] ?? '')) ?>"
                                    data-search="<?= htmlspecialchars($searchText) ?>">
                                    <td class="rec-stt-cell px-4 py-3.5 font-display font-bold text-secondary"><?= $idx + 1 ?></td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-slate-900"><?= htmlspecialchars($q['patient_name']) ?></div>
                                        <div class="text-xs text-slate-500 mt-0.5">PH: <?= htmlspecialchars($q['parent_name']) ?> · <?= htmlspecialchars($q['phone']) ?> · <?= htmlspecialchars($q['appointment_type'] ?? 'Khám thường') ?></div>
                                        <?php if (!empty($q['symptoms'])): ?>
                                            <div class="text-[11px] text-slate-500 mt-0.5">Triệu chứng: <?= htmlspecialchars($q['symptoms']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($wfKey === 'da_huy_luot' && !empty($q['cancel_reason'])): ?>
                                            <div class="text-[11px] text-rose-600 mt-0.5">Lý do: <?= htmlspecialchars($q['cancel_reason']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <div class="font-semibold text-slate-800"><?= htmlspecialchars(implode(', ', $q['doctors_list'] ?? [$q['doctor']])) ?></div>
                                        <div class="text-secondary font-medium"><?= htmlspecialchars($q['room']) ?></div>
                                        <?php if (!empty($q['visit_weight']) || !empty($q['visit_height']) || !empty($q['visit_temp'])): ?>
                                            <div class="text-[11px] text-slate-500 mt-0.5">
                                                <?= !empty($q['visit_weight']) ? htmlspecialchars($q['visit_weight']) . 'kg' : '' ?>
                                                <?= !empty($q['visit_height']) ? ' · ' . htmlspecialchars($q['visit_height']) . 'cm' : '' ?>
                                                <?= !empty($q['visit_temp']) ? ' · ' . htmlspecialchars($q['visit_temp']) . '°C' : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                        <div class="font-bold text-slate-800"><?= htmlspecialchars($q['estimated_time'] ?? $q['time']) ?></div>
                                        <div class="text-slate-400"><?= htmlspecialchars($q['wait_time'] ?? '') ?></div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap <?= $stBadge ?>"><?= htmlspecialchars($wfLabel) ?></span>
                                        <?php if ($wfKey === 'dang_kham' && !empty($q['group_progress']) && ($q['group_progress']['total_count'] ?? 0) >= 2):
                                            $gp = $q['group_progress'];
                                        ?>
                                            <div class="text-[11px] text-indigo-700 font-semibold mt-1">
                                                Đã xong <?= (int)$gp['done_count'] ?>/<?= (int)$gp['total_count'] ?> BS<?= !empty($gp['pending_doctors']) ? ' · Chờ ' . htmlspecialchars(implode(', ', $gp['pending_doctors'])) : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <?php if ($st === 'waiting'): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Điều phối lượt chờ') ?> onclick="kcOpenRecSwap(<?= json_attr($q) ?>)" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light cursor-pointer">Đổi BS</button>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Điều phối lượt chờ') ?> onclick="kcOpenCancelTurnModal(<?= json_attr($q) ?>)" class="px-2.5 py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">Hủy lượt</button>
                                            <?php elseif ($st === 'in-progress'): ?>
                                                <span class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-400 text-[11px] font-semibold border border-slate-200" title="Bác sĩ đang khám">🔒 Đang khám</span>
                                            <?php endif; ?>

                                            <?php if ($st !== 'cancelled' && ($wfKey === 'cho_thanh_toan' || $invSt === 'pending')): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Thu tiền thanh toán') ?> onclick="kcOpenPaymentPopup(<?= json_attr($q) ?>)" class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm cursor-pointer">Thanh toán</button>
                                            <?php elseif ($st !== 'cancelled' && ($wfKey === 'da_thanh_toan' || $invSt === 'paid')): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_cashier_view', 'Xem hóa đơn') ?> onclick="kcOpenPaymentPopup(<?= json_attr($q) ?>)" class="px-3.5 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition cursor-pointer">Xem hóa đơn</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php else:
                                $ap = $uc['raw'];
                                $apWfCls = $ap['workflow_badge_class'] ?? 'bg-sky-50 text-sky-700 border-sky-200';
                                $apWfLbl = $ap['workflow_status_label'] ?? 'Chưa đến';
                                $missLt08 = !empty($ap['is_placeholder_child']) || empty($ap['dob']);
                                $missLt09 = empty($ap['vitals_completed']);
                            ?>
                                <tr class="rec-unified-row hover:bg-dominant-bg/40 transition cursor-pointer"
                                    title="Bấm để xem / sửa thông tin bé"
                                    onclick="kcOnRecRowClick(event, <?= json_attr(['patient_id' => (int)($ap['patient_id'] ?? 0), 'appointment_id' => (int)($ap['db_id'] ?? 0), 'is_queue' => false, 'patient_name' => $ap['patient'] ?? '', 'parent_name' => $ap['parent_name'] ?? '', 'phone' => $ap['phone'] ?? '', 'dob' => $ap['dob'] ?? '', 'gender' => $ap['gender'] ?? 'Nam', 'national_id' => $ap['national_id'] ?? '', 'is_placeholder_child' => !empty($ap['is_placeholder_child'])]) ?>)"
                                    data-sections="<?= htmlspecialchars($secsAttr) ?>"
                                    data-wf="<?= htmlspecialchars($wfKey) ?>"
                                    data-shift="<?= htmlspecialchars($shiftKey) ?>"
                                    data-doc="<?= htmlspecialchars((string)($ap['doctor'] ?? '')) ?>"
                                    data-room="<?= htmlspecialchars((string)($ap['room'] ?? '')) ?>"
                                    data-search="<?= htmlspecialchars($searchText) ?>">
                                    <td class="rec-stt-cell px-4 py-3.5 font-display font-bold text-secondary"><?= $idx + 1 ?></td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold <?= ($ap['patient'] ?? '') === 'Chưa có thông tin bé' ? 'text-amber-700 italic' : 'text-slate-900' ?>"><?= htmlspecialchars($ap['patient']) ?></span>
                                            <?php if (!empty($ap['gender']) || !empty($ap['dob_vn'])): ?>
                                                <span class="text-[11px] text-slate-500">(<?= htmlspecialchars($ap['gender'] ?? 'Nam') ?><?= !empty($ap['dob_vn']) ? ' · Sinh ' . htmlspecialchars($ap['dob_vn']) : '' ?><?= !empty($ap['national_id']) ? ' · Mã ĐD: ' . htmlspecialchars($ap['national_id']) : '' ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">PH: <?= htmlspecialchars($ap['parent_name']) ?> · <?= htmlspecialchars($ap['phone']) ?> · <?= htmlspecialchars($ap['channel_label'] ?? $ap['type']) ?></div>
                                        <?php if (!empty($ap['reason'])): ?>
                                            <div class="text-[11px] text-slate-500 mt-0.5">Ghi chú: <?= htmlspecialchars($ap['reason']) ?></div>
                                        <?php endif; ?>
                                        <?php if (in_array($wfKey, ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true) && !empty($ap['cancel_reason'])): ?>
                                            <div class="text-[11px] text-rose-600 mt-0.5">Lý do: <?= htmlspecialchars($ap['cancel_reason']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <div class="font-semibold text-slate-800"><?= htmlspecialchars($ap['doctor']) ?></div>
                                        <div class="text-slate-500"><?= htmlspecialchars($ap['appointment_type']) ?></div>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                        <div class="font-bold text-secondary"><?= htmlspecialchars($ap['time_range']) ?></div>
                                        <div class="text-slate-400"><?= htmlspecialchars($ap['shift_label'] ?? '') ?></div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap <?= htmlspecialchars($apWfCls) ?>"><?= htmlspecialchars($apWfLbl) ?></span>
                                        <?php if ($wfKey === 'cho_kham' && ($missLt08 || $missLt09)): ?>
                                            <div class="text-[10px] text-amber-700 mt-0.5 font-semibold">
                                                <?= $missLt08 ? 'Cần bổ sung hồ sơ bé · ' : '' ?><?= $missLt09 ? 'Chưa đo sinh hiệu' : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <?php if ($wfKey === 'chua_den' || $wfKey === 'da_dat_lich'): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Tiếp nhận & đo sinh hiệu') ?> onclick="kcMarkArrivedAndContinue(<?= json_attr($ap) ?>)" class="px-3 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm cursor-pointer">Tiếp nhận</button>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Điều phối lượt chờ') ?> onclick="kcMarkNoShow(<?= (int)$ap['db_id'] ?>)" class="px-3 py-1.5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs font-semibold cursor-pointer">Vắng mặt</button>
                                            <?php elseif ($wfKey === 'cho_kham' && ($missLt08 || $missLt09)): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Tiếp nhận & đo sinh hiệu') ?> onclick="kcContinueIncompleteAppt(<?= json_attr($ap) ?>)" class="px-3 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm cursor-pointer">
                                                    <?= $missLt08 ? 'Bổ sung hồ sơ bé' : 'Đo chỉ số khám' ?>
                                                </button>
                                            <?php elseif ($wfKey === 'khach_vang_mat'): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Tiếp nhận lại') ?> onclick="kcReopenNoShow(<?= (int)$ap['db_id'] ?>)" class="px-3 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer">Tiếp nhận lại</button>
                                            <?php elseif ($wfKey === 'cho_thanh_toan' || ($ap['invoice_status'] ?? '') === 'pending'):
                                                $apPayPayload = ['patient_name' => $ap['patient'] ?? '', 'phone' => $ap['phone'] ?? '', 'doctor' => $ap['doctor'] ?? '', 'invoice_id' => $ap['invoice_id'] ?? '', 'emr_id' => (int)($ap['emr_id'] ?? 0)];
                                            ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Thu tiền thanh toán') ?> onclick="kcOpenPaymentPopup(<?= json_attr($apPayPayload) ?>)" class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm cursor-pointer">Thanh toán</button>
                                            <?php elseif ($wfKey === 'da_thanh_toan' || ($ap['invoice_status'] ?? '') === 'paid'):
                                                $apPayPayload = ['patient_name' => $ap['patient'] ?? '', 'phone' => $ap['phone'] ?? '', 'doctor' => $ap['doctor'] ?? '', 'invoice_id' => $ap['invoice_id'] ?? '', 'emr_id' => (int)($ap['emr_id'] ?? 0)];
                                            ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_cashier_view', 'Xem hóa đơn') ?> onclick="kcOpenPaymentPopup(<?= json_attr($apPayPayload) ?>)" class="px-3.5 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition cursor-pointer">Xem hóa đơn</button>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400 italic"><?= htmlspecialchars($apWfLbl) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; endforeach; ?>

                        <tr id="rec-unified-empty" class="hidden">
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-xs">Không có bản ghi nào phù hợp trong mục đang chọn.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="rec-pagination-bar" class="px-5 py-3.5 bg-dominant-bg/60 border-t border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
                <div id="rec-pagination-info" class="font-semibold">Hiển thị 0–0 / 0 bản ghi</div>
                <div id="rec-pagination-controls" class="flex flex-wrap items-center gap-1.5"></div>
            </div>
        </div>
</div>

<!-- Modal Đổi Bác sĩ / Phòng khám -->
<div id="modal-rec-swap" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Điều Chuyển Bác Sĩ / Buồng Khám <span id="rec-swap-num" class="hidden"></span></h3>
            <button type="button" data-modal-close="modal-rec-swap" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="rec-swap-form" class="space-y-3 text-xs">
            <input type="hidden" name="number" id="rec-swap-number-input">
            <input type="hidden" name="old_doctor" id="rec-swap-old-doc-input">
            <input type="hidden" name="scope" value="single">
            <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border text-slate-700">
                <div><strong>Bệnh nhi:</strong> <span id="rec-swap-patient-ro"></span></div>
                <div><strong>Bác sĩ hiện tại:</strong> <span id="rec-swap-doc-ro"></span></div>
            </div>
            <div>
                <label class="font-bold block mb-1">Tìm kiếm bác sĩ</label>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="rec-swap-doc-search" oninput="kcFilterSwapDoctors()" placeholder="Nhập tên bác sĩ, chuyên khoa, buồng..." class="w-full pl-9 pr-3 py-2 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                    </div>
                    <button type="button" onclick="kcFilterSwapDoctors()" class="px-3.5 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold text-xs cursor-pointer shrink-0">Tìm kiếm</button>
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1.5">Chọn 1 hoặc nhiều Bác sĩ mới đang trực *</label>
                <div id="rec-swap-doc-list" class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                    <?php foreach ($doctors as $d):
                        $off = ($d['status'] ?? '') === 'off';
                        $wCnt = (int)($doctorWaitCounts[$d['name']] ?? 0);
                        $docSearchRaw = trim(($d['name'] ?? '') . ' ' . ($d['current_room'] ?? '') . ' ' . ($d['specialty'] ?? ''));
                        $docSearchNorm = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($docSearchRaw);
                    ?>
                        <label data-doc-search="<?= htmlspecialchars($docSearchNorm . ' ' . mb_strtolower($docSearchRaw, 'UTF-8')) ?>" class="rec-swap-doc-item flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-secondary cursor-pointer' ?>">
                            <input type="checkbox" name="doctors[]" value="<?= htmlspecialchars($d['name']) ?>" <?= $off ? 'disabled' : '' ?> class="rec-swap-doc-cb w-4 h-4 accent-emerald-600">
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($d['current_room']) ?> · <?= htmlspecialchars($d['specialty']) ?> · <strong class="<?= $wCnt > 0 ? 'text-amber-700' : 'text-emerald-700' ?>">Chờ: <?= $wCnt ?> ca</strong><?= $off ? ' · Nghỉ ca' : '' ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                    <div id="rec-swap-doc-empty" class="hidden p-3 rounded-xl bg-dominant-bg text-center text-slate-500 text-xs">Không tìm thấy bác sĩ phù hợp.</div>
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1">Lý do chuyển bác sĩ *</label>
                <input type="text" name="reason" required value="Điều phối giảm tải / theo yêu cầu phụ huynh" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm bg-white">
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Xác nhận Điều chuyển</button>
        </form>
    </div>
</div>

<!-- Modal Hủy Lượt Khám -->
<div id="modal-cancel-turn" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-rose-200">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-rose-700">Xác Nhận Hủy Lượt Khám</h3>
            <button type="button" data-modal-close="modal-cancel-turn" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="cancel-turn-form" class="space-y-3 text-xs">
            <input type="hidden" name="number" id="ct-number">
            <div id="ct-summary" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1 text-slate-700"></div>
            <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold leading-relaxed">
                ⚠️ Lưu ý: Hủy lượt sẽ chuyển ca sang trạng thái <strong>Đã hủy lượt</strong> và bỏ khỏi danh sách chờ khám của Bác sĩ.
            </div>
            <div>
                <label class="font-bold block mb-1">Lý do hủy lượt *</label>
                <div class="flex flex-wrap gap-1.5 mb-2">
                    <?php foreach (['Khách vắng mặt không phản hồi', 'Khách tự bỏ về', 'Hẹn khám hôm khác', 'Đặt nhầm thông tin'] as $rs): ?>
                        <button type="button" onclick="document.getElementById('ct-reason').value = this.textContent" class="px-2.5 py-1 rounded-lg bg-dominant-bg hover:bg-rose-50 border border-dominant-border text-[11px] font-semibold cursor-pointer"><?= htmlspecialchars($rs) ?></button>
                    <?php endforeach; ?>
                </div>
                <input type="text" name="reason" id="ct-reason" required placeholder="Chọn hoặc nhập lý do..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div>
                <label class="font-bold block mb-1">Ghi chú thêm</label>
                <input type="text" id="ct-notes" placeholder="Ghi chú thêm (nếu có)..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="flex gap-2">
                <button type="button" data-modal-close="modal-cancel-turn" class="flex-1 py-3 rounded-2xl border border-dominant-border text-slate-600 font-bold cursor-pointer">Quay lại</button>
                <button type="submit" class="flex-1 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm cursor-pointer">Xác nhận Hủy lượt</button>
            </div>
        </form>
    </div>
</div>

<?php
$afterIntakeRedirect = '';
require __DIR__ . '/_intake_modals.php';
?>

<script>
let _staffRecSyncTick = <?= (int)($syncTick ?? 1) ?>;

const _recModes = ['all', 'waiting', 'not_arrived', 'paid', 'cancelled'];
const _recTabStatusOptions = {
    all: null,
    waiting: [
        { value: '', label: 'Tất cả' },
        { value: 'cho_kham', label: 'Chờ khám' },
        { value: 'dang_kham', label: 'Đang khám' },
    ],
    not_arrived: null,
    paid: [
        { value: '', label: 'Tất cả' },
        { value: 'cho_thanh_toan', label: 'Chờ thanh toán' },
        { value: 'da_thanh_toan', label: 'Đã thanh toán' },
    ],
    cancelled: [
        { value: '', label: 'Tất cả' },
        { value: 'da_huy_luot', label: 'Đã hủy lượt' },
        { value: 'khach_vang_mat', label: 'Khách vắng mặt' },
    ],
};
let _recSection = 'waiting';
let _recPage = 1;
const _recPageSize = 15;

function kcRecNorm(str) {
    return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
}

function kcSyncRecWfFilter(sec) {
    const sel = document.getElementById('rec-wf-filter');
    if (!sel) return;
    const opts = _recTabStatusOptions[sec] || null;
    if (!opts) {
        sel.value = '';
        sel.innerHTML = '<option value="">Tất cả</option>';
        sel.classList.add('hidden');
        return;
    }
    sel.innerHTML = opts.map(o => `<option value="${escapeHtml(o.value)}">${escapeHtml(o.label)}</option>`).join('');
    sel.value = '';
    sel.classList.remove('hidden');
}

function kcSetUnifiedSection(sec, syncUrl = true) {
    _recSection = _recModes.includes(sec) ? sec : 'waiting';
    if (syncUrl && window.history && typeof window.history.replaceState === 'function') {
        const u = new URL(window.location.href);
        u.searchParams.set('sec', _recSection);
        window.history.replaceState({}, '', u.toString());
    }
    _recModes.forEach(m => {
        const b = document.getElementById('rec-mode-btn-' + m);
        if (!b) return;
        b.className = (m === _recSection)
            ? 'px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-secondary text-white shadow-sm transition cursor-pointer'
            : 'px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-secondary transition cursor-pointer';
    });

    kcSyncRecWfFilter(_recSection);
    kcApplyUnifiedFilters(true);
}

function kcGoRecPage(page) {
    _recPage = Math.max(1, page || 1);
    kcApplyUnifiedFilters(false);
}

function kcApplyUnifiedFilters(resetPage = true) {
    if (resetPage) _recPage = 1;
    const q = kcRecNorm((document.getElementById('rec-q-search')?.value || '').trim());
    const shift = document.getElementById('rec-shift-filter')?.value || '';
    const doc = document.getElementById('rec-doc-filter')?.value || '';
    const room = document.getElementById('rec-room-filter')?.value || '';
    const wf = document.getElementById('rec-wf-filter')?.value || '';

    const rows = Array.from(document.querySelectorAll('.rec-unified-row'));
    const matched = [];

    rows.forEach(row => {
        row.classList.add('hidden');
        const secs = (row.dataset.sections || '').split(',');
        if (!secs.includes(_recSection)) return;
        const matchQ = !q || kcRecNorm(row.dataset.search || '').includes(q);
        if (!matchQ) return;
        if (shift && (row.dataset.shift || '') !== shift) return;
        if (doc && (row.dataset.doc || '') !== doc) return;
        if (room && (row.dataset.room || '') !== room) return;
        if (wf && (row.dataset.wf || '') !== wf) return;
        matched.push(row);
    });

    const total = matched.length;
    const totalPages = Math.max(1, Math.ceil(total / _recPageSize));
    if (_recPage > totalPages) _recPage = totalPages;
    const startIdx = (_recPage - 1) * _recPageSize;
    const endIdx = Math.min(total, startIdx + _recPageSize);

    for (let i = startIdx; i < endIdx; i++) {
        const row = matched[i];
        row.classList.remove('hidden');
        const sttCell = row.querySelector('.rec-stt-cell');
        if (sttCell) sttCell.textContent = i + 1;
    }

    document.getElementById('rec-unified-empty')?.classList.toggle('hidden', total > 0);
    const infoEl = document.getElementById('rec-pagination-info');
    if (infoEl) {
        infoEl.textContent = total > 0
            ? `Hiển thị ${startIdx + 1}–${endIdx} / ${total} bản ghi (Trang ${_recPage}/${totalPages})`
            : 'Hiển thị 0–0 / 0 bản ghi';
    }

    const ctrlEl = document.getElementById('rec-pagination-controls');
    if (ctrlEl) {
        if (total <= _recPageSize) {
            ctrlEl.innerHTML = '';
        } else {
            let btns = `<button type="button" onclick="kcGoRecPage(${_recPage - 1})" ${_recPage <= 1 ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-dominant-border bg-white font-bold ${_recPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-50 cursor-pointer'}">Trước</button>`;
            for (let p = 1; p <= totalPages; p++) {
                btns += `<button type="button" onclick="kcGoRecPage(${p})" class="px-2.5 py-1.5 rounded-lg border font-bold cursor-pointer ${p === _recPage ? 'bg-secondary text-white border-secondary' : 'bg-white border-dominant-border text-slate-600 hover:bg-slate-50'}">${p}</button>`;
            }
            btns += `<button type="button" onclick="kcGoRecPage(${_recPage + 1})" ${_recPage >= totalPages ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-dominant-border bg-white font-bold ${_recPage >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-50 cursor-pointer'}">Sau</button>`;
            ctrlEl.innerHTML = btns;
        }
    }
}

function kcFilterRecQueue() {
    kcApplyUnifiedFilters(true);
}

function kcOpenCancelTurnModal(q) {
    document.getElementById('ct-number').value = q.number;
    document.getElementById('ct-reason').value = '';
    document.getElementById('ct-notes').value = '';
    document.getElementById('ct-summary').innerHTML = `
        <div><strong>Bệnh nhi:</strong> ${escapeHtml(q.patient_name || '')} · SĐT: ${escapeHtml(q.phone || '')}</div>
        <div><strong>Bác sĩ:</strong> ${escapeHtml((q.doctors_list || [q.doctor]).join(', '))}</div>
        <div><strong>Thời gian chờ:</strong> ${escapeHtml(q.wait_time || '—')}</div>`;
    openModal('modal-cancel-turn');
}

document.getElementById('cancel-turn-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const num = document.getElementById('ct-number').value;
    const base = document.getElementById('ct-reason').value.trim();
    const note = document.getElementById('ct-notes').value.trim();
    if (!base) return;
    await kcRecQueueAction('queue_cancel', { number: num, reason: note ? `${base} — ${note}` : base });
});

function kcFilterSwapDoctors() {
    const qEl = document.getElementById('rec-swap-doc-search');
    const q = kcRecNorm((qEl?.value || '').trim());
    let visibleCount = 0;
    document.querySelectorAll('.rec-swap-doc-item').forEach(el => {
        const hay = kcRecNorm(el.dataset.docSearch || el.textContent || '');
        const match = !q || hay.includes(q);
        el.classList.toggle('hidden', !match);
        if (match) visibleCount++;
    });
    document.getElementById('rec-swap-doc-empty')?.classList.toggle('hidden', visibleCount > 0);
}

async function kcOnRecRowClick(event, rowMeta) {
    if (event && event.target && event.target.closest('button, a, input, select, textarea, label')) {
        return;
    }
    const pid = Number(rowMeta?.patient_id || 0);
    const apptId = Number(rowMeta?.appointment_id || 0);
    const isQueue = Boolean(rowMeta?.is_queue);
    let pat = null;
    if (pid > 0) {
        try {
            const resp = await fetch('index.php?page=staff&action=patient_profile&id=' + encodeURIComponent(pid), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const json = await resp.json();
            if (json && json.patient) {
                pat = json.patient;
            }
        } catch (err) {}
    }
    if (!pat) {
        pat = {
            id: pid || '',
            name: rowMeta?.patient_name || '',
            guardian: rowMeta?.parent_name || '',
            phone: rowMeta?.phone || '',
            dob_iso: /^\d{4}-\d{2}-\d{2}$/.test(String(rowMeta?.dob || '')) ? rowMeta.dob : '',
            gender: rowMeta?.gender || 'Nam',
            national_id: rowMeta?.national_id || '',
            is_placeholder: Boolean(rowMeta?.is_placeholder_child),
        };
    }
    const apObj = apptId > 0 ? {
        db_id: apptId,
        patient: rowMeta?.patient_name || '',
        parent_name: rowMeta?.parent_name || '',
        phone: rowMeta?.phone || '',
        dob: rowMeta?.dob || '',
        gender: rowMeta?.gender || 'Nam',
        national_id: rowMeta?.national_id || '',
    } : null;
    const hideStep2 = isQueue || (Boolean(pat.dob_iso) && !pat.is_placeholder);
    kcOpenLt08Modal('edit', pat, apObj, {
        title: 'Sửa Thông Tin Bệnh Nhi & Phụ Huynh',
        hideStep2,
    });
}

function kcOpenRecSwap(q) {
    document.getElementById('rec-swap-num').textContent = q.patient_name || '';
    document.getElementById('rec-swap-patient-ro').textContent = `${q.patient_name || ''} (${q.phone || ''})`;
    document.getElementById('rec-swap-doc-ro').textContent = (q.doctors_list || [q.doctor]).join(', ');
    document.getElementById('rec-swap-old-doc-input').value = q.doctor || '';
    document.getElementById('rec-swap-number-input').value = q.number;
    const sEl = document.getElementById('rec-swap-doc-search');
    if (sEl) sEl.value = '';
    kcFilterSwapDoctors();
    const activeDocs = Array.isArray(q.doctors_list) && q.doctors_list.length ? q.doctors_list : [q.doctor];
    document.querySelectorAll('.rec-swap-doc-cb').forEach(cb => {
        cb.checked = !cb.disabled && activeDocs.includes(cb.value);
    });
    openModal('modal-rec-swap');
}

document.getElementById('rec-swap-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const picked = document.querySelectorAll('.rec-swap-doc-cb:checked').length;
    if (!picked) {
        showToast('Chưa chọn bác sĩ', 'Vui lòng chọn ít nhất 1 bác sĩ.', 'warning');
        return;
    }
    await kcRecQueueAction('queue_reassign_doctor', new FormData(e.target));
});

/* ---------- THU NGÂN THANH TOÁN & IN PHIẾU ---------- */
const KC_MED_CATALOG = <?= json_encode($medCatalog, JSON_UNESCAPED_UNICODE) ?>;
let kcLastInvoiceData = null;
let kcPayState = null;

async function kcOpenPaymentPopup(q) {
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_for_patient', {
            patient: q.patient_name,
            phone: q.phone,
            doctor: q.doctor,
            invoice_id: q.invoice_id || '',
            emr_id: q.emr_id || ''
        });
        const inv = res.data;
        kcLastInvoiceData = { inv, q };
        const editable = inv.status === 'pending';
        kcPayState = {
            inv,
            editable,
            meds: (inv.medications || []).map(m => {
                const qty = Math.max(1, parseInt(m.qty, 10) || 1);
                return {
                    med_id: parseInt(m.med_id, 10) || 0,
                    name: m.name,
                    unit: m.unit || 'Gói',
                    unit_price: Math.round((Number(m.price) || 0) / qty),
                    qty,
                    selected: !!m.selected,
                    from_prescription: true,
                };
            }),
        };

        const srvRows = (inv.services || []).map((s, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-semibold text-slate-800">${escapeHtml(s.name)}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(s.price)}</td>
            </tr>`).join('');

        openModal('Thu ngân Thanh toán — Phiếu ' + inv.id, `
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 bg-dominant-bg rounded-2xl p-4 border border-dominant-border">
                    <div class="space-y-1">
                        <div class="font-display font-bold text-base text-slate-900">${escapeHtml(inv.patient)}</div>
                        <div class="text-slate-500">Mã phiếu: <strong class="text-slate-700">${escapeHtml(inv.id)}</strong> · Bác sĩ: <strong class="text-slate-700">${escapeHtml(inv.doctor || q.doctor)}</strong></div>
                    </div>
                    ${editable
                        ? '<span class="px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 font-bold border border-amber-300">Chờ thanh toán</span>'
                        : '<span class="px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 font-bold border border-emerald-300">Đã thanh toán</span>'}
                </div>

                <div class="grid lg:grid-cols-2 gap-4 items-start">
                    <section class="border border-dominant-border rounded-2xl overflow-hidden flex flex-col">
                        <header class="px-4 py-3 bg-secondary text-white flex items-center justify-between">
                            <span class="font-display font-bold text-sm">1 · Thanh toán phí khám</span>
                            <span class="font-bold tabular-nums" id="kc-pay-exam-total"></span>
                        </header>
                        <table class="w-full">
                            <thead class="bg-dominant-bg text-slate-500">
                                <tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Hạng mục khám &amp; CLS</th><th class="py-2 px-3 text-right">Thành tiền</th></tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-dominant-border bg-dominant-bg/40">
                                    <td class="py-2 px-3">•</td>
                                    <td class="py-2 px-3 font-bold text-secondary">Phí khám chuyên khoa</td>
                                    <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(inv.exam_fee || 0)}</td>
                                </tr>
                                ${srvRows}
                            </tbody>
                        </table>
                    </section>

                    <section class="border border-dominant-border rounded-2xl overflow-hidden flex flex-col">
                        <header class="px-4 py-3 bg-accent text-white flex items-center justify-between">
                            <span class="font-display font-bold text-sm">2 · Thanh toán thuốc</span>
                            <span class="font-bold tabular-nums" id="kc-pay-med-total"></span>
                        </header>
                        <div class="p-3 space-y-3">
                            ${editable ? `
                            <div class="relative">
                                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" id="kc-pay-med-search" oninput="kcPayRenderSearch()" placeholder="Tìm thuốc theo tên, hoạt chất, nhóm…"
                                       class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-dominant-border bg-white focus:border-accent outline-none">
                            </div>
                            <div id="kc-pay-med-search-results" class="max-h-44 overflow-y-auto space-y-1.5"></div>
                            <div class="border-t border-dominant-border pt-2 font-bold text-slate-500">Thuốc tính tiền</div>
                            ` : ''}
                            <div id="kc-pay-med-list" class="max-h-56 overflow-y-auto space-y-1.5"></div>
                        </div>
                    </section>
                </div>

                <div class="grid md:grid-cols-12 gap-4 items-start">
                    <div class="md:col-span-7 flex flex-wrap gap-2">
                        <button type="button" ${window.kcPermLockAttr('stf_cashier_pay', 'In phiếu thu tiền')} onclick="kcPrintDoc('receipt')" class="px-4 py-2 rounded-xl border border-dominant-border bg-white hover:bg-secondary-light text-secondary font-bold cursor-pointer">🖨️ In phiếu thu tiền</button>
                        <button type="button" ${window.kcPermLockAttr('stf_cashier_pay', 'In hóa đơn')} onclick="kcPrintDoc('invoice')" class="px-4 py-2 rounded-xl border border-dominant-border bg-white hover:bg-secondary-light text-secondary font-bold cursor-pointer">🧾 In hóa đơn</button>
                    </div>
                    <div class="md:col-span-5 bg-dominant-bg rounded-2xl p-4 border border-dominant-border space-y-2">
                        <div class="flex justify-between"><span class="text-slate-500">Mục 1 · Phí khám &amp; CLS:</span><strong class="tabular-nums" id="kc-pay-sum-exam"></strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Mục 2 · Tiền thuốc:</span><strong class="tabular-nums" id="kc-pay-sum-med"></strong></div>
                        <div class="pt-2 border-t border-dominant-border flex justify-between items-center">
                            <span class="font-bold text-slate-700">Tổng thanh toán:</span>
                            <span class="font-display font-extrabold text-lg text-secondary tabular-nums" id="kc-pay-sum-total"></span>
                        </div>
                        ${editable ? `
                        <div class="space-y-2 pt-2">
                            <button type="button" ${window.kcPermLockAttr('stf_cashier_pay', 'Thu tiền Tiền mặt')} onclick="kcPayFromRec('${inv.id}','cash')" class="w-full py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">✔ Thanh toán Tiền mặt</button>
                            <button type="button" ${window.kcPermLockAttr('stf_cashier_pay', 'Thu tiền VietQR')} onclick="kcPayFromRec('${inv.id}','vietqr')" class="w-full py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold cursor-pointer">📱 Thanh toán VietQR</button>
                        </div>` : `<div class="p-2.5 rounded-xl bg-emerald-100 text-emerald-800 font-bold text-center">Đã thanh toán</div>`}
                    </div>
                </div>
            </div>
        `, 'max-w-5xl');

        kcPayRenderSearch();
        kcPayRender();
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcPayExamSubtotal() {
    const inv = kcPayState.inv;
    return (Number(inv.exam_fee) || 0) + (Number(inv.service_fee) || 0);
}
function kcPayMedSubtotal() {
    return kcPayState.meds.reduce((sum, m) => sum + (m.selected ? m.unit_price * m.qty : 0), 0);
}
function kcPayFindMed(medId, name) {
    return kcPayState.meds.findIndex(m => (medId > 0 && m.med_id === medId) || (medId <= 0 && m.name === name));
}
function kcPayToggleCatalog(catalogIdx) {
    const c = KC_MED_CATALOG[catalogIdx];
    if (!c) return;
    const idx = kcPayFindMed(c.med_id, c.name);
    if (idx >= 0) kcPayToggleSelected(idx);
    else {
        kcPayState.meds.push({ med_id: c.med_id, name: c.name, unit: c.unit, unit_price: c.price, qty: 1, selected: true, from_prescription: false });
        kcPayRenderSearch();
        kcPayRender();
    }
}
function kcPayToggleSelected(idx) {
    const m = kcPayState.meds[idx];
    if (!m) return;
    m.selected = !m.selected;
    if (!m.selected && !m.from_prescription) kcPayState.meds.splice(idx, 1);
    kcPayRenderSearch();
    kcPayRender();
}
function kcPaySetQty(idx, value) {
    const m = kcPayState.meds[idx];
    if (!m) return;
    m.qty = Math.max(1, parseInt(value, 10) || 1);
    kcPayRender();
}
function kcPayRenderSearch() {
    const box = document.getElementById('kc-pay-med-search-results');
    if (!box) return;
    const needle = (document.getElementById('kc-pay-med-search')?.value || '').trim().toLowerCase();
    const matches = KC_MED_CATALOG
        .map((m, ci) => ({ m, ci }))
        .filter(({ m }) => needle === '' || (m.name + ' ' + (m.group || '')).toLowerCase().includes(needle))
        .slice(0, 30);

    if (matches.length === 0) {
        box.innerHTML = '<div class="p-3 rounded-xl bg-amber-50 text-amber-800">Không tìm thấy thuốc phù hợp.</div>';
        return;
    }
    box.innerHTML = matches.map(({ m, ci }) => {
        const idx = kcPayFindMed(m.med_id, m.name);
        const checked = idx >= 0 && kcPayState.meds[idx].selected;
        return `
        <label class="flex items-center gap-3 p-2.5 rounded-xl border ${checked ? 'border-accent bg-accent-light' : 'border-dominant-border bg-white'} cursor-pointer hover:border-accent transition">
            <input type="checkbox" ${checked ? 'checked' : ''} onchange="kcPayToggleCatalog(${ci})" class="w-4 h-4 accent-emerald-600 cursor-pointer">
            <span class="flex-1 min-w-0">
                <span class="block font-bold text-slate-800 truncate">${escapeHtml(m.name)}</span>
                <span class="block text-slate-500">${escapeHtml(m.group || '')} · Tồn: ${m.stock} ${escapeHtml(m.unit)}</span>
            </span>
            <strong class="tabular-nums text-accent shrink-0">${formatMoney(m.price)}</strong>
        </label>`;
    }).join('');
    refreshLucideIcons();
}
function kcPayRender() {
    const editable = kcPayState.editable;
    const list = document.getElementById('kc-pay-med-list');
    if (list) {
        const rows = kcPayState.meds.filter(m => editable || m.selected);
        list.innerHTML = rows.length === 0
            ? '<div class="p-3 rounded-xl bg-dominant-bg text-slate-500 text-center">Chưa chọn thuốc nào.</div>'
            : rows.map(m => {
                const idx = kcPayState.meds.indexOf(m);
                return `
                <div class="flex items-center gap-3 p-2.5 rounded-xl border ${m.selected ? 'border-accent bg-accent-light' : 'border-dominant-border bg-white opacity-60'}">
                    ${editable ? `<input type="checkbox" ${m.selected ? 'checked' : ''} onchange="kcPayToggleSelected(${idx})" class="w-4 h-4 accent-emerald-600 cursor-pointer">` : ''}
                    <span class="flex-1 min-w-0">
                        <span class="block font-bold text-slate-800 truncate">${escapeHtml(m.name)}</span>
                        <span class="block text-slate-500">${formatMoney(m.unit_price)} / ${escapeHtml(m.unit)}${m.from_prescription ? ' · Theo đơn BS' : ''}</span>
                    </span>
                    ${editable
                        ? `<input type="number" min="1" value="${m.qty}" onchange="kcPaySetQty(${idx}, this.value)" class="w-16 px-2 py-1.5 rounded-lg border border-dominant-border text-center tabular-nums">`
                        : `<span class="w-16 text-center tabular-nums">x${m.qty}</span>`}
                    <strong class="w-24 text-right tabular-nums shrink-0">${formatMoney(m.unit_price * m.qty)}</strong>
                </div>`;
            }).join('');
    }
    const examSub = kcPayExamSubtotal();
    const medSub = kcPayMedSubtotal();
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = formatMoney(val); };
    set('kc-pay-exam-total', examSub);
    set('kc-pay-med-total', medSub);
    set('kc-pay-sum-exam', examSub);
    set('kc-pay-sum-med', medSub);
    set('kc-pay-sum-total', examSub + medSub);
}
function kcPrintDoc(type) {
    if (!kcLastInvoiceData) return;
    const { inv, q } = kcLastInvoiceData;
    const medFee = kcPayState ? kcPayMedSubtotal() : (inv.med_fee || 0);
    const w = window.open('', '_blank', 'width=720,height=650');
    if (!w) return;
    const title = type === 'receipt' ? 'PHIẾU THU TIỀN' : 'HÓA ĐƠN VIỆN PHÍ CHI TIẾT';
    w.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>${title}</title>
    <style>body{font-family:Arial,sans-serif;padding:24px;color:#0f172a;font-size:13px;}h2{color:#0D9488;margin-bottom:4px;}table{width:100%;border-collapse:collapse;margin:14px 0;}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left;}</style>
    </head><body>
    <h2>PHÒNG KHÁM CHUYÊN KHOA NHI KIDCARE</h2>
    <div><strong>${escapeHtml(title)}</strong> · Mã phiếu: ${escapeHtml(inv.id)}</div>
    <div>Bệnh nhi: <strong>${escapeHtml(inv.patient)}</strong> · Bác sĩ: ${escapeHtml(inv.doctor || q.doctor)}</div>
    <table><thead><tr><th>Khoản thu</th><th>Thành tiền</th></tr></thead><tbody>
    <tr><td>Phí khám chuyên khoa</td><td>${formatMoney(inv.exam_fee || 0)}</td></tr>
    <tr><td>Dịch vụ cận lâm sàng</td><td>${formatMoney(inv.service_fee || 0)}</td></tr>
    <tr><td>Đơn thuốc</td><td>${formatMoney(medFee)}</td></tr>
    <tr><th>TỔNG CỘNG</th><th>${formatMoney((inv.exam_fee || 0) + (inv.service_fee || 0) + medFee)}</th></tr>
    </tbody></table>
    <script>window.print();<\/script></body></html>`);
    w.document.close();
}
async function kcPayFromRec(id, method) {
    if (kcPayState && kcPayState.editable) {
        const meds = kcPayState.meds.filter(m => m.selected).map(m => ({
            med_id: m.med_id,
            name: m.name,
            qty: m.qty,
            unit: m.unit,
            price: Math.round(m.unit_price * m.qty),
            selected: true,
        }));
        try {
            await kcPost('index.php?page=staff&action=invoice_set_medications', { id, medications: JSON.stringify(meds) });
        } catch (err) { showToast('Lỗi', err.message, 'error'); return; }
    }
    await kcRecQueueAction('invoice_pay', { id, method });
}

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('tab') === 'create') {
        const ph = params.get('phone') || '';
        window.location.href = 'index.php?page=staff&action=new_visit' + (ph ? '&phone=' + encodeURIComponent(ph) : '');
        return;
    }
    const secParam = params.get('sec');
    const initialSec = params.get('tab') === 'noshow'
        ? 'cancelled'
        : (_recModes.includes(secParam) ? secParam : 'waiting');
    kcSetUnifiedSection(initialSec, false);
});

// Đồng bộ 2 chiều real-time an toàn (hiện thanh thông báo nổi, không làm mất dữ liệu đang nhập)
if (window.KcSyncWatcher) {
    KcSyncWatcher.start({
        endpoint: 'index.php?page=staff&action=sync_tick',
        initialTick: _staffRecSyncTick,
        intervalMs: 6000,
        label: 'Danh sách khám vừa có cập nhật mới',
    });
}
</script>
