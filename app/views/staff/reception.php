<?php
$queueList = $queueList ?? [];
$unconfirmedList = array_values(array_filter($queueList, fn($q) => ($q['status'] ?? '') === 'waiting' && empty($q['confirmed'])));
$activeQueueList = array_values(array_filter($queueList, fn($q) => !in_array($q['status'] ?? '', ['waiting'], true) || !empty($q['confirmed'])));
$waitingCount = count(array_filter($activeQueueList, fn($q) => ($q['status'] ?? '') === 'waiting'));
$waitingPayCount = count(array_filter($activeQueueList, fn($q) => ($q['status'] ?? '') !== 'cancelled' && (($q['status'] ?? '') === 'waiting_payment' || ($q['invoice_status'] ?? '') === 'pending')));
?>
<div class="space-y-6">
    <?php if (!empty($lockedDoctorAlerts)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-amber-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Cảnh báo Bác sĩ đang tạm nghỉ nhưng còn ca hẹn mở</div>
                <?php foreach ($lockedDoctorAlerts as $al): ?>
                    <div>• <strong><?= htmlspecialchars($al['doctor_name']) ?></strong> còn <?= (int)$al['appointment_count'] ?> lịch hẹn và <?= (int)$al['queue_count'] ?> số hàng đợi chưa điều phối.</div>
                <?php endforeach; ?>
            </div>
            <a href="index.php?page=staff&action=appointments" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold">Điều phối tại Lịch hẹn →</a>
        </div>
    <?php endif; ?>

    <!-- Thanh Tab tích hợp: Hàng đợi, Chờ xác nhận, Tiếp nhận & Tạo hồ sơ tách biệt -->
    <div class="bg-white rounded-3xl p-3 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="rec-tab-btn-queue" onclick="kcSwitchRecTab('queue')" class="rec-tab-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold bg-secondary text-white shadow-sm flex items-center gap-2 transition cursor-pointer">
                <i data-lucide="list-ordered" class="w-4 h-4"></i>
                <span>Hàng đợi &amp; Thu ngân (<?= count($activeQueueList) ?>)</span>
            </button>
            <button type="button" id="rec-tab-btn-unconfirmed" onclick="kcSwitchRecTab('unconfirmed')" class="rec-tab-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:bg-secondary-light hover:text-secondary flex items-center gap-2 transition cursor-pointer">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span>Chờ xác nhận (<?= count($unconfirmedList) ?>)</span>
            </button>
            <button type="button" id="rec-tab-btn-checkin" onclick="kcSwitchRecTab('checkin')" class="rec-tab-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:bg-secondary-light hover:text-secondary flex items-center gap-2 transition cursor-pointer">
                <i data-lucide="ticket" class="w-4 h-4"></i>
                <span>Tiếp nhận &amp; Phát số</span>
            </button>
            <button type="button" id="rec-tab-btn-register" onclick="kcSwitchRecTab('register')" class="rec-tab-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:bg-secondary-light hover:text-secondary flex items-center gap-2 transition cursor-pointer">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Tạo hồ sơ mới</span>
            </button>
        </div>
        <div class="flex items-center gap-2 text-xs px-2">
            <span class="px-3 py-1 rounded-full bg-secondary-light text-secondary font-bold">Chờ khám: <?= $waitingCount ?></span>
            <?php if ($waitingPayCount > 0): ?>
                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 font-bold">Chờ thanh toán: <?= $waitingPayCount ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- PANEL 1: HÀNG ĐỢI CHÍNH (ĐÃ XÁC NHẬN), ĐIỀU PHỐI & THU NGÂN -->
    <div id="rec-panel-queue" class="rec-panel space-y-5">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 flex-1">
                <input type="text" id="rec-q-search" oninput="kcFilterRecQueue()" placeholder="Tìm theo STT, tên bé, SĐT, bác sĩ..." class="w-full sm:w-72 px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                <select id="rec-q-status" onchange="kcFilterRecQueue()" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả trạng thái</option>
                    <option value="waiting">Chờ khám</option>
                    <option value="in-progress">Đang khám</option>
                    <option value="waiting_payment">Chờ thanh toán</option>
                    <option value="done">Đã hoàn tất</option>
                </select>
            </div>
            <button type="button" onclick="kcSwitchRecTab('checkin')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="ticket" class="w-4 h-4"></i> + Phát số mới
            </button>
        </div>

        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-dominant-bg text-slate-600 text-xs uppercase border-b border-dominant-border">
                        <tr>
                            <th class="px-4 py-3.5 text-left">STT</th>
                            <th class="px-4 py-3.5 text-left">Bệnh nhi &amp; SĐT</th>
                            <th class="px-4 py-3.5 text-left">Bác sĩ / Buồng</th>
                            <th class="px-4 py-3.5 text-left">Dự kiến khám</th>
                            <th class="px-4 py-3.5 text-left">Trạng thái</th>
                            <th class="px-4 py-3.5 text-right">Điều phối &amp; Thanh toán</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($activeQueueList)): ?>
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-xs">Chưa có lượt nào đã xác nhận trong hàng đợi.</td></tr>
                        <?php else: foreach ($activeQueueList as $q):
                            $st = $q['status'] ?? 'waiting';
                            $invSt = $q['invoice_status'] ?? '';
                            $stBadge = match ($st) {
                                'in-progress' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'waiting_payment' => 'bg-amber-100 text-amber-800 border-amber-300',
                                'done' => 'bg-slate-100 text-slate-600 border-slate-200',
                                'cancelled' => 'bg-red-50 text-red-600 border-red-200',
                                default => 'bg-secondary-light text-secondary border-dominant-border',
                            };
                            $searchStr = mb_strtolower(($q['display_stt'] ?? $q['number'] ?? '') . ' ' . ($q['patient_name'] ?? '') . ' ' . ($q['phone'] ?? '') . ' ' . ($q['doctor'] ?? ''), 'UTF-8');
                        ?>
                            <tr class="rec-queue-row hover:bg-dominant-bg/40 transition" data-search="<?= htmlspecialchars($searchStr) ?>" data-status="<?= htmlspecialchars($st) ?>">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-3 py-1 rounded-xl <?= !empty($q['priority']) ? 'bg-red-600' : 'bg-secondary' ?> text-white font-display font-bold text-xs"><?= htmlspecialchars($q['display_stt'] ?? $q['number']) ?></span>
                                    <?php if (!empty($q['priority'])): ?>
                                        <div class="text-[10px] font-bold text-red-600 mt-1">★ Ưu tiên</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($q['patient_name']) ?></div>
                                    <div class="text-xs text-slate-500"><?= htmlspecialchars($q['phone']) ?> · <?= htmlspecialchars($q['type'] ?? 'Tại quầy') ?></div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-800"><?= htmlspecialchars($q['doctor']) ?></div>
                                    <div class="text-xs text-secondary font-medium"><?= htmlspecialchars($q['room']) ?></div>
                                </td>
                                <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars($q['estimated_time'] ?? $q['time']) ?></div>
                                    <div class="text-slate-400"><?= htmlspecialchars($q['wait_time'] ?? '') ?></div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap <?= $stBadge ?>"><?= htmlspecialchars($q['status_text']) ?></span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <?php if ($st === 'waiting'): ?>
                                            <button type="button" onclick="kcRecQueueAction('queue_start', {number:'<?= htmlspecialchars($q['number']) ?>'})" class="px-3 py-1.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer">Mời vào</button>
                                            <button type="button" onclick='kcOpenRecSwap(<?= json_encode($q, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light cursor-pointer">Đổi BS</button>
                                            <button type="button" onclick="kcRecQueueAction('queue_priority', {number:'<?= htmlspecialchars($q['number']) ?>', flag:<?= !empty($q['priority']) ? '0' : '1' ?>})" class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-amber-50 cursor-pointer"><?= !empty($q['priority']) ? 'Bỏ ưu tiên' : 'Ưu tiên' ?></button>
                                            <button type="button" onclick="kcRecQueueAction('queue_cancel', {number:'<?= htmlspecialchars($q['number']) ?>'})" class="px-3 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold cursor-pointer">Hủy</button>
                                        <?php elseif ($st === 'in-progress'): ?>
                                            <button type="button" onclick='kcOpenRecSwap(<?= json_encode($q, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light cursor-pointer">Đổi BS</button>
                                        <?php endif; ?>

                                        <?php if ($st !== 'cancelled' && ($st === 'waiting_payment' || $invSt === 'pending')): ?>
                                            <button type="button" onclick='kcOpenPaymentPopup(<?= json_encode($q, JSON_UNESCAPED_UNICODE) ?>)' class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm cursor-pointer">Thanh toán</button>
                                        <?php elseif ($st !== 'cancelled' && $invSt === 'paid'): ?>
                                            <button type="button" onclick='kcOpenPaymentPopup(<?= json_encode($q, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-bold cursor-pointer">Đã thu / In</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PANEL 2: CHỜ XÁC NHẬN (XÁC NHẬN TRƯỚC KHI VÀO HÀNG ĐỢI) -->
    <div id="rec-panel-unconfirmed" class="rec-panel hidden bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">
            Danh Sách Chờ Xác Nhận Trước Khi Vào Hàng Đợi (<?= count($unconfirmedList) ?>)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-slate-600 text-xs uppercase border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">STT</th>
                        <th class="px-4 py-3 text-left">Bệnh nhi &amp; SĐT</th>
                        <th class="px-4 py-3 text-left">Bác sĩ / Buồng</th>
                        <th class="px-4 py-3 text-left">Giờ tiếp nhận</th>
                        <th class="px-4 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($unconfirmedList)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">Không có lượt nào đang chờ xác nhận.</td></tr>
                    <?php else: foreach ($unconfirmedList as $uq): ?>
                        <tr>
                            <td class="px-4 py-3"><span class="px-3 py-1 rounded-xl bg-amber-500 text-white font-bold text-xs"><?= htmlspecialchars($uq['display_stt'] ?? $uq['number']) ?></span></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($uq['patient_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($uq['phone']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-xs"><strong><?= htmlspecialchars($uq['doctor']) ?></strong> · <?= htmlspecialchars($uq['room']) ?></td>
                            <td class="px-4 py-3 text-xs"><?= htmlspecialchars($uq['time'] ?? '') ?></td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex gap-2">
                                    <button type="button" onclick="kcRecQueueAction('queue_confirm', {number:'<?= htmlspecialchars($uq['number']) ?>'})" class="px-3.5 py-1.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer">Xác nhận</button>
                                    <button type="button" onclick="kcRecQueueAction('queue_cancel', {number:'<?= htmlspecialchars($uq['number']) ?>'})" class="px-3.5 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold cursor-pointer">Hủy</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PANEL 3: TRA CỨU & PHÁT SỐ (TÁCH RIÊNG VỚI TẠO HỒ SƠ MỚI) -->
    <div id="rec-panel-checkin" class="rec-panel hidden grid lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                <i data-lucide="search" class="w-5 h-5 text-accent"></i> Tra Cứu Hồ Sơ Bằng SĐT / Tên Bé
            </h2>
            <form id="rec-search-form" class="flex flex-wrap gap-2.5">
                <input type="text" id="rec-search-input" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" placeholder="Nhập SĐT hoặc Tên bé..." class="flex-1 min-w-[180px] px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                <button type="submit" class="px-5 py-3 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-sm font-bold transition cursor-pointer">Tra cứu</button>
            </form>
            <div id="rec-search-results" class="space-y-3"></div>
        </div>

        <form id="rec-checkin-form" class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                <i data-lucide="ticket" class="w-5 h-5 text-accent"></i> Phát Số Thứ Tự &amp; Check-in
            </h2>
            <input type="hidden" name="patient_id" id="ci-patient-id">
            <input type="hidden" name="appointment_id" id="ci-appt-id">
            <div class="grid sm:grid-cols-2 gap-3 text-xs">
                <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient_name" id="ci-patient-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" id="ci-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Phụ huynh</label><input type="text" name="parent_name" id="ci-parent" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Cân nặng (kg) / Thân nhiệt (°C)</label><div class="grid grid-cols-2 gap-2"><input type="number" step="0.1" name="weight" placeholder="kg" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"><input type="number" step="0.1" name="temp" placeholder="37.5°C" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div></div>
                <div>
                    <label class="font-bold block mb-1">Bác sĩ phụ trách</label>
                    <select name="doctor" id="ci-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="">Tự động theo lịch hẹn / Sẵn sàng</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>" <?= $d['status'] === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)<?= $d['status'] === 'off' ? ' [Nghỉ]' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Lý do ưu tiên Triage</label>
                    <input type="text" name="priority_reason" placeholder="VD: Sốt cao ≥ 38.5°C" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-bold block mb-1">Triệu chứng lâm sàng ban đầu</label>
                    <input type="text" name="symptoms" id="ci-symptoms" placeholder="VD: Bé sốt 38.6°C, ho khan về đêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition cursor-pointer">Phát Số Thứ Tự Ngay</button>
        </form>
    </div>

    <!-- PANEL 4: TẠO HỒ SƠ BỆNH NHI MỚI (TÁCH RIÊNG HOÀN TOÀN) -->
    <div id="rec-panel-register" class="rec-panel hidden max-w-2xl">
        <form id="rec-register-form" class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-4 text-xs">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2"><i data-lucide="user-plus" class="w-5 h-5 text-accent"></i> Tạo Hồ Sơ Bệnh Nhi Mới</h2>
            <div class="grid sm:grid-cols-2 gap-3.5">
                <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="male">Nam</option><option value="female">Nữ</option></select></div>
                <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" name="weight" value="12" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Phụ huynh *</label><input type="text" name="parent_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SĐT liên hệ *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Tiền sử dị ứng</label><input type="text" name="allergies" placeholder="Không ghi nhận / Penicillin..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Triệu chứng ban đầu</label><input type="text" name="reason" placeholder="Ho, sốt, sổ mũi..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="px-6 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition cursor-pointer">Lưu Hồ Sơ Bệnh Nhi</button>
        </form>
    </div>
</div>

<!-- Modal Đổi Bác sĩ -->
<div id="modal-rec-swap" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Điều Chuyển Bác Sĩ — <span id="rec-swap-num"></span></h3>
            <button type="button" data-modal-close="modal-rec-swap" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="rec-swap-form" class="space-y-3 text-xs">
            <input type="hidden" name="number" id="rec-swap-number-input">
            <div>
                <label class="font-bold block mb-1">Chọn Bác sĩ mới</label>
                <select name="doctor" id="rec-swap-doctor-input" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>" <?= $d['status'] === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?> — <?= htmlspecialchars($d['current_room']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Xác nhận Điều chuyển</button>
        </form>
    </div>
</div>

<script>
function kcSwitchRecTab(tab) {
    document.querySelectorAll('.rec-panel').forEach(p => p.classList.add('hidden'));
    document.querySelectorAll('.rec-tab-btn').forEach(b => {
        b.className = 'rec-tab-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:bg-secondary-light hover:text-secondary flex items-center gap-2 transition cursor-pointer';
    });
    document.getElementById('rec-panel-' + tab)?.classList.remove('hidden');
    const activeBtn = document.getElementById('rec-tab-btn-' + tab);
    if (activeBtn) activeBtn.className = 'rec-tab-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold bg-secondary text-white shadow-sm flex items-center gap-2 transition cursor-pointer';
}

function kcFilterRecQueue() {
    const needle = (document.getElementById('rec-q-search')?.value || '').trim().toLowerCase();
    const st = document.getElementById('rec-q-status')?.value || '';
    document.querySelectorAll('.rec-queue-row').forEach(r => {
        const okText = needle === '' || r.dataset.search.includes(needle);
        const okSt = st === '' || r.dataset.status === st;
        r.classList.toggle('hidden', !(okText && okSt));
    });
}

async function kcRecQueueAction(act, payload) {
    try {
        const res = await kcPost('index.php?page=staff&action=' + act, payload);
        showToast('Thành công', res.message || 'Đã cập nhật hàng đợi.', 'success');
        setTimeout(() => location.reload(), 600);
    } catch (err) { showToast('Thông báo', err.message, 'warning'); }
}

function kcOpenRecSwap(q) {
    document.getElementById('rec-swap-num').textContent = q.display_stt || q.number;
    document.getElementById('rec-swap-number-input').value = q.number;
    document.getElementById('rec-swap-doctor-input').value = q.doctor;
    openModal('modal-rec-swap');
}
document.getElementById('rec-swap-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcRecQueueAction('queue_reassign_doctor', Object.fromEntries(new FormData(e.target)));
});

let kcLastInvoiceData = null;
async function kcOpenPaymentPopup(q) {
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_for_patient', { patient: q.patient_name, phone: q.phone, doctor: q.doctor });
        const inv = res.data;
        kcLastInvoiceData = { inv, q };
        const srvRows = (inv.services_detail || []).map((s, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-semibold text-slate-800">${escapeHtml(s.name)}</td>
                <td class="py-2 px-3 text-center">1</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(s.price)}</td>
            </tr>`).join('');
        const medRows = (inv.medications_detail || []).map((m, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-semibold text-slate-800">${escapeHtml(m.name)}</td>
                <td class="py-2 px-3 text-center">${escapeHtml(String(m.qty || 1))}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(m.total || m.price || 0)}</td>
            </tr>`).join('');

        openModal('Thu ngân Thanh toán — Phiếu ' + inv.id, `
            <div class="grid md:grid-cols-12 gap-4 text-xs">
                <div class="md:col-span-8 space-y-3">
                    <div class="border border-dominant-border rounded-2xl overflow-hidden">
                        <table class="w-full">
                            <thead class="bg-secondary text-white">
                                <tr><th class="py-2 px-3 text-left">#</th><th class="py-2 px-3 text-left">Hạng mục khám / CLS / Thuốc</th><th class="py-2 px-3 text-center">SL</th><th class="py-2 px-3 text-right">Thành tiền</th></tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-dominant-border bg-dominant-bg/40">
                                    <td class="py-2 px-3">•</td>
                                    <td class="py-2 px-3 font-bold text-secondary">Phí khám chuyên khoa (${escapeHtml(inv.doctor || q.doctor)})</td>
                                    <td class="py-2 px-3 text-center">1</td>
                                    <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(inv.exam_fee || 0)}</td>
                                </tr>
                                ${srvRows}
                                ${medRows}
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="kcPrintDoc('receipt')" class="px-4 py-2 rounded-xl border border-dominant-border bg-white hover:bg-secondary-light text-secondary font-bold cursor-pointer">🖨️ In phiếu thu tiền</button>
                        <button type="button" onclick="kcPrintDoc('invoice')" class="px-4 py-2 rounded-xl border border-dominant-border bg-white hover:bg-secondary-light text-secondary font-bold cursor-pointer">🧾 In hóa đơn</button>
                    </div>
                </div>
                <div class="md:col-span-4 bg-dominant-bg rounded-2xl p-4 border border-dominant-border space-y-3 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex justify-between"><span class="text-slate-500">Bệnh nhi:</span><strong class="text-slate-900">${escapeHtml(inv.patient)}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Mã phiếu:</span><strong>${escapeHtml(inv.id)}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Tiền khám:</span><strong>${formatMoney(inv.exam_fee || 0)}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">CLS &amp; Vật tư:</span><strong>${formatMoney(inv.service_fee || 0)}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Đơn thuốc:</span><strong>${formatMoney(inv.med_fee || 0)}</strong></div>
                        <div class="pt-2 border-t border-dominant-border flex justify-between items-center">
                            <span class="font-bold text-slate-700">Tổng thanh toán:</span>
                            <span class="font-display font-extrabold text-lg text-secondary tabular-nums">${formatMoney(inv.total || 0)}</span>
                        </div>
                    </div>
                    ${inv.status === 'pending' ? `
                        <div class="space-y-2 pt-2">
                            <button type="button" onclick="kcPayFromRec('${inv.id}','cash')" class="w-full py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">✔ Thanh toán Tiền mặt</button>
                            <button type="button" onclick="kcPayFromRec('${inv.id}','vietqr')" class="w-full py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold cursor-pointer">📱 Thanh toán VietQR</button>
                        </div>
                    ` : `<div class="p-2.5 rounded-xl bg-emerald-100 text-emerald-800 font-bold text-center">Đã thanh toán</div>`}
                </div>
            </div>
        `);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcPrintDoc(type) {
    if (!kcLastInvoiceData) return;
    const { inv, q } = kcLastInvoiceData;
    const w = window.open('', '_blank', 'width=720,height=650');
    if (!w) return;
    const title = type === 'receipt' ? 'PHIẾU THU TIỀN' : 'HÓA ĐƠN VIỆN PHÍ CHI TIẾT';
    w.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>${title}</title>
    <style>body{font-family:Arial,sans-serif;padding:24px;color:#0f172a;font-size:13px;}h2{color:#0D9488;margin-bottom:4px;}table{width:100%;border-collapse:collapse;margin:14px 0;}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left;}</style>
    </head><body>
    <h2>PHÒNG KHÁM CHUYÊN KHOA NHI KIDCARE</h2>
    <div><strong>${title}</strong> · Mã phiếu: ${inv.id}</div>
    <div>Bệnh nhi: <strong>${inv.patient}</strong> · Bác sĩ: ${inv.doctor || q.doctor}</div>
    <table><thead><tr><th>Khoản thu</th><th>Thành tiền</th></tr></thead><tbody>
    <tr><td>Phí khám chuyên khoa</td><td>${formatMoney(inv.exam_fee || 0)}</td></tr>
    <tr><td>Cận lâm sàng &amp; Vật tư</td><td>${formatMoney(inv.service_fee || 0)}</td></tr>
    <tr><td>Đơn thuốc</td><td>${formatMoney(inv.med_fee || 0)}</td></tr>
    <tr><th>TỔNG CỘNG</th><th>${formatMoney(inv.total || 0)}</th></tr>
    </tbody></table>
    <script>window.print();<\/script></body></html>`);
    w.document.close();
}

async function kcPayFromRec(id, method) {
    await kcRecQueueAction('invoice_pay', { id, method });
}

document.getElementById('rec-search-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = document.getElementById('rec-search-input').value.trim();
    if (!q) return;
    const isPhone = /^[\d\s+]+$/.test(q);
    const param = isPhone ? ('phone=' + encodeURIComponent(q)) : ('name=' + encodeURIComponent(q));
    try {
        const resp = await fetch('index.php?page=staff&action=search_patient&' + param);
        const res = await resp.json();
        const box = document.getElementById('rec-search-results');
        const pats = res.patients || [];
        if (pats.length === 0) {
            box.innerHTML = '<div class="p-4 rounded-2xl bg-amber-50 text-xs text-amber-800">Không tìm thấy hồ sơ bé. Hãy chuyển sang tab Tạo hồ sơ mới.</div>';
            return;
        }
        box.innerHTML = pats.map(p => `
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="font-bold text-sm text-slate-900">${escapeHtml(p.name)} <span class="text-secondary">(${escapeHtml(p.code)})</span></div>
                    <div class="text-slate-500 mt-0.5">PH: ${escapeHtml(p.guardian)} · SĐT: ${escapeHtml(p.phone)}</div>
                    ${p.pending_appointment ? `<div class="text-emerald-700 font-bold mt-1">Có lịch hẹn: ${escapeHtml(p.pending_appointment.id)} lúc ${escapeHtml(p.pending_appointment.time)}</div>` : ''}
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick='kcFillCheckin(${JSON.stringify(p)})' class="px-3 py-1.5 rounded-xl bg-accent text-white font-bold cursor-pointer">Điền Check-in</button>
                </div>
            </div>
        `).join('');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcFillCheckin(p) {
    document.getElementById('ci-patient-id').value = p.id;
    document.getElementById('ci-patient-name').value = p.name;
    document.getElementById('ci-phone').value = p.phone;
    document.getElementById('ci-parent').value = p.guardian || '';
    const ciWeight = document.querySelector('#rec-checkin-form input[name="weight"]');
    if (ciWeight && p.weight) ciWeight.value = p.weight;
    document.getElementById('ci-appt-id').value = p.pending_appointment ? p.pending_appointment.id : '';
    const ciSym = document.getElementById('ci-symptoms');
    if (ciSym && p.pending_appointment && p.pending_appointment.reason) {
        ciSym.value = p.pending_appointment.reason;
    }
    if (p.pending_appointment && p.pending_appointment.doctor) {
        document.getElementById('ci-doctor').value = p.pending_appointment.doctor;
    }
    kcSwitchRecTab('checkin');
    showToast('Đã điền form', 'Kiểm tra lại thông tin và nhấn Phát Số Thứ Tự.', 'info');
}

document.getElementById('rec-checkin-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=checkin_patient', new FormData(e.target));
        showToast('Check-in thành công!', res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi check-in', err.message, 'error'); }
});

document.getElementById('rec-register-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=register_patient', new FormData(e.target));
        showToast('Tạo hồ sơ thành công!', res.message, 'success');
        kcFillCheckin(res.data);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
