<?php
$queueList = $queueList ?? [];
$unconfirmedList = array_values(array_filter($queueList, fn($q) => ($q['status'] ?? '') === 'waiting' && empty($q['confirmed'])));
$activeQueueList = array_values(array_filter($queueList, fn($q) => !in_array($q['status'] ?? '', ['waiting'], true) || !empty($q['confirmed'])));
$waitingCount = count(array_filter($activeQueueList, fn($q) => ($q['status'] ?? '') === 'waiting'));
$waitingPayCount = count(array_filter($activeQueueList, fn($q) => ($q['status'] ?? '') !== 'cancelled' && (($q['status'] ?? '') === 'waiting_payment' || ($q['invoice_status'] ?? '') === 'pending')));
$medCatalog = array_map(fn($m) => [
    'med_id' => (int)$m['id'],
    'name' => $m['name'],
    'unit' => $m['unit'],
    'price' => (float)$m['price_sell'],
    'stock' => (int)$m['stock_qty'],
    'group' => $m['group'],
], $medications ?? []);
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

    <!-- Thanh Tab tích hợp: Hàng đợi & Thu ngân vs Chờ xác nhận -->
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
        </div>
        <div class="flex items-center gap-2 text-xs px-2">
            <span class="px-3 py-1 rounded-full bg-secondary-light text-secondary font-bold">Chờ khám: <?= $waitingCount ?></span>
            <?php if ($waitingPayCount > 0): ?>
                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 font-bold">Chờ thanh toán: <?= $waitingPayCount ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- PANEL 1: THANH TRA CỨU Ở TRÊN + HÀNG ĐỢI & THU NGÂN BÊN DƯỚI -->
    <div id="rec-panel-queue" class="rec-panel space-y-5">
        <!-- Thanh Tra cứu Bệnh nhi (gõ tự động sổ danh sách, bấm Tiếp nhận / Xem lịch hẹn / Xem hồ sơ) -->
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display font-bold text-base text-secondary flex items-center gap-2">
                    <i data-lucide="search" class="w-4 h-4 text-accent"></i> Tra Cứu Hồ Sơ Bệnh Nhi Để Tiếp Nhận
                </h2>
                <button type="button" onclick="openModal('modal-rec-register')" class="px-3.5 py-2 rounded-xl border border-dashed border-secondary text-xs font-bold text-secondary hover:bg-secondary-light flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i> + Tạo hồ sơ bệnh nhi mới
                </button>
            </div>
            <form id="rec-search-form" class="flex flex-wrap gap-2.5">
                <input type="text" id="rec-search-input" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" placeholder="Gõ tên bé hoặc SĐT phụ huynh để tìm nhanh..." class="flex-1 min-w-[220px] px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs sm:text-sm font-bold transition cursor-pointer">Tra cứu</button>
            </form>
            <div id="rec-search-results" class="space-y-2.5"></div>
        </div>

        <!-- Thanh lọc Hàng đợi & Thu ngân -->
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 flex-1">
                <input type="text" id="rec-q-search" oninput="kcFilterRecQueue()" placeholder="Lọc trong hàng đợi theo STT, tên bé, SĐT, bác sĩ..." class="w-full sm:w-72 px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                <select id="rec-q-status" onchange="kcFilterRecQueue()" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                    <option value="">Tất cả trạng thái</option>
                    <option value="waiting">Chờ khám</option>
                    <option value="in-progress">Đang khám</option>
                    <option value="waiting_payment">Chờ thanh toán</option>
                    <option value="paid">Đã thanh toán</option>
                </select>
            </div>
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
                                'paid', 'done' => 'bg-slate-100 text-slate-600 border-slate-200',
                                'cancelled' => 'bg-red-50 text-red-600 border-red-200',
                                default => 'bg-secondary-light text-secondary border-dominant-border',
                            };
                            $searchStr = mb_strtolower(($q['display_stt'] ?? $q['number'] ?? '') . ' ' . ($q['patient_name'] ?? '') . ' ' . ($q['phone'] ?? '') . ' ' . ($q['doctor'] ?? ''), 'UTF-8');
                        ?>
                            <tr class="rec-queue-row hover:bg-dominant-bg/40 transition" data-search="<?= htmlspecialchars($searchStr) ?>" data-status="<?= htmlspecialchars($st) ?>">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-3 py-1 rounded-xl bg-secondary text-white font-display font-bold text-xs"><?= htmlspecialchars($q['display_stt'] ?? $q['number']) ?></span>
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
                                        <?php if ($st !== 'cancelled'): ?>
                                            <button type="button" onclick="kcOpenVisitProgress('<?= htmlspecialchars($q['number']) ?>')" class="px-3 py-1.5 rounded-xl border border-secondary/30 bg-secondary-light text-secondary text-xs font-bold hover:bg-secondary hover:text-white transition cursor-pointer">Xem trạng thái</button>
                                        <?php endif; ?>
                                        <?php if ($st === 'waiting'): ?>
                                            <button type="button" onclick='kcOpenRecSwap(<?= json_encode($q, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light cursor-pointer">Đổi BS</button>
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

<!-- Modal Tiếp Nhận (chỉ hiện khi bấm nút Tiếp nhận — khóa thông tin hồ sơ bé/phụ huynh/SĐT) -->
<div id="modal-rec-checkin" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                <i data-lucide="ticket" class="w-5 h-5 text-accent"></i> Tiếp Nhận Bệnh Nhi
            </h2>
            <button type="button" data-modal-close="modal-rec-checkin" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="rec-checkin-form" class="space-y-4">
            <input type="hidden" name="patient_id" id="ci-patient-id">
            <input type="hidden" name="appointment_id" id="ci-appt-id">
            <div class="grid sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="font-bold block mb-1">Họ tên Bé (Không chỉnh sửa)</label>
                    <input type="text" name="patient_name" id="ci-patient-name" readonly required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-slate-100 text-slate-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="font-bold block mb-1">Số điện thoại (Không chỉnh sửa)</label>
                    <input type="tel" name="phone" id="ci-phone" readonly required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-slate-100 text-slate-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="font-bold block mb-1">Phụ huynh (Không chỉnh sửa)</label>
                    <input type="text" name="parent_name" id="ci-parent" readonly class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-slate-100 text-slate-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="font-bold block mb-1">Thân nhiệt (°C) *</label>
                    <input type="number" step="0.1" name="temp" id="ci-temp" placeholder="37.5°C" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-bold block mb-1 flex items-center justify-between">
                        <span>Bác sĩ phụ trách <span class="text-slate-400 font-normal">— chọn 1 hoặc nhiều bác sĩ khám</span></span>
                        <span id="ci-doctor-count" class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary font-bold">Tự động</span>
                    </label>
                    <div class="grid sm:grid-cols-2 gap-2">
                        <?php foreach ($doctors as $d): $off = $d['status'] === 'off'; ?>
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-accent cursor-pointer' ?> transition">
                                <input type="checkbox" name="doctors[]" value="<?= htmlspecialchars($d['name']) ?>" <?= $off ? 'disabled' : '' ?>
                                       onchange="kcUpdateDoctorPick()" class="ci-doctor-pick w-4 h-4 accent-emerald-600 <?= $off ? '' : 'cursor-pointer' ?>">
                                <span class="flex-1 min-w-0">
                                    <span class="block font-bold text-slate-800 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                    <span class="block text-slate-500"><?= htmlspecialchars($d['current_room']) ?> · <?= formatMoney($d['price'] ?? 0) ?><?= $off ? ' · Tạm nghỉ' : '' ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-slate-400 mt-1.5">Không chọn bác sĩ nào = hệ thống tự phân theo lịch hẹn / bác sĩ đang sẵn sàng.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="font-bold block mb-1">Triệu chứng lâm sàng ban đầu</label>
                    <input type="text" name="symptoms" id="ci-symptoms" placeholder="VD: Bé sốt 38.6°C, ho khan về đêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                </div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition cursor-pointer">Xác Nhận Tiếp Nhận Ngay</button>
        </form>
    </div>
</div>

<!-- Modal Tạo Hồ Sơ Bệnh Nhi Mới -->
<div id="modal-rec-register" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2"><i data-lucide="user-plus" class="w-5 h-5 text-accent"></i> Tạo Hồ Sơ Bệnh Nhi Mới</h2>
            <button type="button" data-modal-close="modal-rec-register" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="rec-register-form" class="space-y-3.5 text-xs">
            <div class="grid sm:grid-cols-2 gap-3.5">
                <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="male">Nam</option><option value="female">Nữ</option></select></div>
                <div><label class="font-bold block mb-1">Phụ huynh *</label><input type="text" name="parent_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="sm:col-span-2"><label class="font-bold block mb-1">SĐT liên hệ *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Tiền sử dị ứng</label><input type="text" name="allergies" placeholder="Không ghi nhận / Penicillin..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Triệu chứng ban đầu</label><input type="text" name="reason" placeholder="Ho, sốt, sổ mũi..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition cursor-pointer">Lưu Hồ Sơ Bệnh Nhi</button>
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
                <label class="font-bold block mb-1.5">Chọn 1 hoặc nhiều Bác sĩ mới</label>
                <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                    <?php foreach ($doctors as $d): $off = ($d['status'] ?? '') === 'off'; ?>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-secondary cursor-pointer' ?>">
                            <input type="checkbox" name="doctors[]" value="<?= htmlspecialchars($d['name']) ?>" <?= $off ? 'disabled' : '' ?> class="rec-swap-doc-cb w-4 h-4 accent-emerald-600">
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($d['current_room']) ?> · <?= formatMoney($d['price'] ?? 0) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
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
    const curDocs = String(q.doctor || '').split(',').map(s => s.trim().toLowerCase());
    document.querySelectorAll('.rec-swap-doc-cb').forEach(cb => {
        cb.checked = curDocs.some(cd => cd !== '' && (cb.value.toLowerCase().includes(cd) || cd.includes(cb.value.toLowerCase())));
    });
    openModal('modal-rec-swap');
}
document.getElementById('rec-swap-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const picked = e.target.querySelectorAll('.rec-swap-doc-cb:checked');
    if (!picked.length) {
        showToast('Chưa chọn bác sĩ', 'Vui lòng chọn ít nhất 1 bác sĩ.', 'warning');
        return;
    }
    await kcRecQueueAction('queue_reassign_doctor', new FormData(e.target));
});

const KC_MED_CATALOG = <?= json_encode($medCatalog, JSON_UNESCAPED_UNICODE) ?>;
let kcLastInvoiceData = null;
let kcPayState = null;

async function kcOpenPaymentPopup(q) {
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_for_patient', { patient: q.patient_name, phone: q.phone, doctor: q.doctor });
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
                    <!-- MỤC 1: Thanh toán phí khám -->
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
                                ${(inv.supply_fee || 0) > 0 ? `
                                <tr class="border-b border-dominant-border">
                                    <td class="py-2 px-3">•</td>
                                    <td class="py-2 px-3 font-semibold text-slate-800">Vật tư tiêu hao</td>
                                    <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(inv.supply_fee)}</td>
                                </tr>` : ''}
                            </tbody>
                        </table>
                    </section>

                    <!-- MỤC 2: Thanh toán thuốc -->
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
                        <button type="button" onclick="kcPrintDoc('receipt')" class="px-4 py-2 rounded-xl border border-dominant-border bg-white hover:bg-secondary-light text-secondary font-bold cursor-pointer">🖨️ In phiếu thu tiền</button>
                        <button type="button" onclick="kcPrintDoc('invoice')" class="px-4 py-2 rounded-xl border border-dominant-border bg-white hover:bg-secondary-light text-secondary font-bold cursor-pointer">🧾 In hóa đơn</button>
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
                            <button type="button" onclick="kcPayFromRec('${inv.id}','cash')" class="w-full py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">✔ Thanh toán Tiền mặt</button>
                            <button type="button" onclick="kcPayFromRec('${inv.id}','vietqr')" class="w-full py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold cursor-pointer">📱 Thanh toán VietQR</button>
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
    <div><strong>${title}</strong> · Mã phiếu: ${inv.id}</div>
    <div>Bệnh nhi: <strong>${inv.patient}</strong> · Bác sĩ: ${inv.doctor || q.doctor}</div>
    <table><thead><tr><th>Khoản thu</th><th>Thành tiền</th></tr></thead><tbody>
    <tr><td>Phí khám chuyên khoa</td><td>${formatMoney(inv.exam_fee || 0)}</td></tr>
    <tr><td>Cận lâm sàng &amp; Vật tư</td><td>${formatMoney(inv.service_fee || 0)}</td></tr>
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

let kcPatientSearchTimer = null;
let kcPatientSearchSeq = 0;

async function kcRunPatientSearch() {
    const q = document.getElementById('rec-search-input').value.trim();
    const box = document.getElementById('rec-search-results');
    if (!q) {
        box.innerHTML = '';
        return;
    }
    const seq = ++kcPatientSearchSeq;
    const isPhone = /^[\d\s+]+$/.test(q);
    const param = isPhone ? ('phone=' + encodeURIComponent(q)) : ('name=' + encodeURIComponent(q));
    try {
        const resp = await fetch('index.php?page=staff&action=search_patient&' + param);
        const res = await resp.json();
        if (seq !== kcPatientSearchSeq) return; // một tìm kiếm mới hơn đã bắt đầu, bỏ kết quả cũ
        const pats = res.patients || [];
        if (pats.length === 0) {
            box.innerHTML = '<div class="p-4 rounded-2xl bg-amber-50 text-xs text-amber-800">Không tìm thấy hồ sơ bé. Bấm "Chưa có hồ sơ? Tạo hồ sơ bệnh nhi mới" bên dưới để tạo hồ sơ.</div>';
            return;
        }
        box.innerHTML = pats.map(p => {
            const pJson = JSON.stringify(p).replace(/'/g, '&#39;');
            const apptBtn = p.pending_appointment
                ? `<button type="button" onclick='event.stopPropagation(); kcOpenApptReadonlyModal(${pJson})' class="px-3 py-1.5 rounded-xl border border-secondary bg-white text-secondary hover:bg-secondary-light font-bold cursor-pointer">Xem lịch hẹn</button>`
                : '';
            return `
            <div onclick='kcViewPatientProfile(${p.id}, ${pJson})' class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs cursor-pointer hover:border-accent transition">
                <div>
                    <div class="font-bold text-sm text-slate-900">${escapeHtml(p.name)} <span class="text-secondary">(${escapeHtml(p.code)})</span></div>
                    <div class="text-slate-500 mt-0.5">PH: ${escapeHtml(p.guardian)} · SĐT: ${escapeHtml(p.phone)}</div>
                    ${p.pending_appointment ? `<div class="text-emerald-700 font-bold mt-1">Có lịch hẹn: ${escapeHtml(p.pending_appointment.id)} lúc ${escapeHtml(p.pending_appointment.time_range || p.pending_appointment.time)} (${escapeHtml(p.pending_appointment.date || '')})</div>` : ''}
                </div>
                <div class="flex flex-wrap gap-2">
                    ${apptBtn}
                    <button type="button" onclick='event.stopPropagation(); kcFillCheckin(${pJson})' class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">Tiếp nhận</button>
                </div>
            </div>`;
        }).join('');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

document.getElementById('rec-search-input')?.addEventListener('input', () => {
    clearTimeout(kcPatientSearchTimer);
    kcPatientSearchTimer = setTimeout(kcRunPatientSearch, 300);
});
document.getElementById('rec-search-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    clearTimeout(kcPatientSearchTimer);
    kcRunPatientSearch();
});

function kcToggleRegisterForm() {
    document.getElementById('rec-register-card')?.classList.toggle('hidden');
}

function kcOpenApptReadonlyModal(p) {
    const a = p.pending_appointment;
    if (!a) return;
    const pJson = JSON.stringify(p).replace(/'/g, '&#39;');
    openModal('Thông Tin Lịch Hẹn — ' + (a.id || ''), `
        <div class="space-y-4 text-xs">
            <div class="grid sm:grid-cols-2 gap-3 bg-dominant-bg p-4 rounded-2xl border border-dominant-border">
                <div><label class="font-bold text-slate-500 block mb-1">Mã lịch hẹn</label><input type="text" readonly value="${escapeHtml(a.id || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed font-bold"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Loại lịch hẹn</label><input type="text" readonly value="${escapeHtml(a.appointment_type || a.type || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Họ tên Bé</label><input type="text" readonly value="${escapeHtml(p.name || a.patient || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed font-bold"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Phụ huynh</label><input type="text" readonly value="${escapeHtml(p.guardian || a.parent_name || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Số điện thoại</label><input type="text" readonly value="${escapeHtml(p.phone || a.phone || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Bác sĩ &amp; Buồng</label><input type="text" readonly value="${escapeHtml((a.doctor || '') + (a.room ? ' (' + a.room + ')' : ''))}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Ngày hẹn</label><input type="text" readonly value="${escapeHtml(a.date || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
                <div><label class="font-bold text-slate-500 block mb-1">Khung giờ</label><input type="text" readonly value="${escapeHtml(a.time_range || a.time || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
                <div class="sm:col-span-2"><label class="font-bold text-slate-500 block mb-1">Triệu chứng / Lý do khám</label><input type="text" readonly value="${escapeHtml(a.reason || '')}" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed"></div>
            </div>
            <button type="button" onclick='closeModal(); kcFillCheckin(${pJson})' class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Tiếp nhận</button>
        </div>
    `, 'max-w-xl');
}

async function kcViewPatientProfile(id, patObj = null) {
    try {
        const resp = await fetch('index.php?page=staff&action=patient_profile&id=' + encodeURIComponent(id));
        const res = await resp.json();
        if (!res.success) throw new Error(res.message || 'Không tải được hồ sơ.');
        const p = res.patient;
        const visits = res.visits || [];
        const visitRows = visits.slice(0, 8).map(v => `
            <div class="flex items-center gap-3 p-2.5 rounded-xl border border-dominant-border bg-white">
                <span class="w-20 shrink-0 text-slate-500">${escapeHtml(v.date)}</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-bold text-slate-800 truncate">${escapeHtml(v.doctor)}</span>
                    <span class="block text-slate-500 truncate">${escapeHtml(v.diagnosis || v.symptoms || '')}</span>
                </span>
            </div>`).join('') || '<div class="p-3 rounded-xl bg-dominant-bg text-slate-400 text-center">Chưa có lượt khám nào.</div>';

        openModal('Hồ Sơ Bệnh Nhi — ' + p.name, `
            <div class="space-y-4 text-xs">
                <div class="bg-dominant-bg rounded-2xl p-4 border border-dominant-border grid sm:grid-cols-2 gap-x-4 gap-y-2">
                    <div><span class="text-slate-500">Mã hồ sơ:</span> <strong class="text-slate-800">${escapeHtml(p.code)}</strong></div>
                    <div><span class="text-slate-500">Giới tính / Tuổi:</span> <strong class="text-slate-800">${escapeHtml(p.gender)} · ${escapeHtml(p.age)}</strong></div>
                    <div><span class="text-slate-500">Ngày sinh:</span> <strong class="text-slate-800">${escapeHtml(p.dob)}</strong></div>
                    <div><span class="text-slate-500">Cân nặng / Chiều cao:</span> <strong class="text-slate-800">${escapeHtml(p.weight)} kg · ${escapeHtml(p.height)} cm</strong></div>
                    <div><span class="text-slate-500">Phụ huynh:</span> <strong class="text-slate-800">${escapeHtml(p.guardian)}</strong></div>
                    <div><span class="text-slate-500">SĐT:</span> <strong class="text-slate-800">${escapeHtml(p.phone)}</strong></div>
                    <div><span class="text-slate-500">Dị ứng:</span> <strong class="text-slate-800">${escapeHtml(p.allergy)}</strong></div>
                    <div><span class="text-slate-500">Bệnh nền:</span> <strong class="text-slate-800">${escapeHtml(p.condition)}</strong></div>
                </div>
                <div>
                    <div class="font-bold text-slate-700 mb-2">Lịch sử khám gần đây (${visits.length})</div>
                    <div class="space-y-2 max-h-72 overflow-y-auto">${visitRows}</div>
                </div>
                <div class="flex flex-wrap gap-2">
                    ${patObj && patObj.pending_appointment ? `<button type="button" onclick='closeModal(); kcOpenApptReadonlyModal(${JSON.stringify(patObj).replace(/'/g, '&#39;')})' class="flex-1 py-2.5 rounded-xl border border-secondary text-secondary hover:bg-secondary-light font-bold cursor-pointer">Xem lịch hẹn</button>` : ''}
                    <button type="button" onclick='closeModal(); kcFillCheckin(${JSON.stringify(patObj || p).replace(/'/g, '&#39;')})' class="flex-1 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">Tiếp nhận bé này</button>
                </div>
            </div>
        `, 'max-w-lg');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcOpenVisitProgress(number) {
    try {
        const resp = await fetch('index.php?page=staff&action=visit_progress&number=' + encodeURIComponent(number));
        const res = await resp.json();
        if (!res.success) throw new Error(res.message || 'Không đọc được trạng thái.');
        const d = res.data;
        const done = d.progress.filter(p => p.status === 'done').length;

        const rows = d.progress.map((p, i) => {
            const tone = p.status === 'done'
                ? 'border-emerald-200 bg-emerald-50'
                : (p.status === 'in-progress' ? 'border-amber-200 bg-amber-50' : 'border-dominant-border bg-white');
            const dot = p.status === 'done'
                ? '<span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center font-bold shrink-0">✓</span>'
                : `<span class="w-6 h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center font-bold shrink-0">${i + 1}</span>`;
            return `
            <div class="flex items-center gap-3 p-3 rounded-2xl border ${tone}">
                ${dot}
                <span class="flex-1 min-w-0">
                    <span class="block font-bold text-slate-800 truncate">${escapeHtml(p.doctor)}</span>
                    <span class="block text-slate-500">${escapeHtml(p.room || '')}${p.diagnosis ? ' · ' + escapeHtml(p.diagnosis) : ''}</span>
                </span>
                <span class="text-right shrink-0">
                    <span class="block font-bold ${p.status === 'done' ? 'text-emerald-700' : 'text-slate-600'}">${escapeHtml(p.status_text)}</span>
                    <span class="block text-slate-400 tabular-nums">${formatMoney(p.exam_fee)}</span>
                </span>
            </div>`;
        }).join('');

        openModal('Trạng thái khám — STT ' + d.display_stt, `
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 bg-dominant-bg rounded-2xl p-4 border border-dominant-border">
                    <div>
                        <div class="font-display font-bold text-base text-slate-900">${escapeHtml(d.patient_name)}</div>
                        <div class="text-slate-500">Số thứ tự <strong class="text-slate-700">${escapeHtml(d.display_stt)}</strong> · Đã khám ${done}/${d.progress.length} bác sĩ</div>
                    </div>
                    ${d.all_done
                        ? '<span class="px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 font-bold border border-emerald-300">Đã khám xong tất cả</span>'
                        : '<span class="px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 font-bold border border-amber-300">Đang khám</span>'}
                </div>
                <div class="space-y-2">${rows}</div>
                ${d.all_done
                    ? '<div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800">Đã gộp chi phí khám và đơn thuốc của tất cả bác sĩ vào một hóa đơn, có thể thu tiền.</div>'
                    : '<div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800">Hóa đơn chỉ được lập sau khi tất cả bác sĩ bấm kết thúc ca khám.</div>'}
            </div>
        `, 'max-w-xl');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcUpdateDoctorPick() {
    const picked = document.querySelectorAll('.ci-doctor-pick:checked').length;
    const badge = document.getElementById('ci-doctor-count');
    if (!badge) return;
    badge.textContent = picked === 0 ? 'Tự động' : (picked + ' bác sĩ');
    badge.className = picked > 1
        ? 'px-2 py-0.5 rounded-full bg-accent-light text-accent font-bold'
        : 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary font-bold';
}

function kcFillCheckin(p) {
    document.getElementById('ci-patient-id').value = p.id || '';
    document.getElementById('ci-patient-name').value = p.name || '';
    document.getElementById('ci-phone').value = p.phone || '';
    document.getElementById('ci-parent').value = p.guardian || '';
    document.getElementById('ci-appt-id').value = p.pending_appointment ? p.pending_appointment.id : '';
    const ciTemp = document.getElementById('ci-temp');
    if (ciTemp) ciTemp.value = '';
    const ciSym = document.getElementById('ci-symptoms');
    if (ciSym) {
        ciSym.value = (p.pending_appointment && p.pending_appointment.reason) ? p.pending_appointment.reason : '';
    }
    document.querySelectorAll('.ci-doctor-pick').forEach(cb => { cb.checked = false; });
    if (p.pending_appointment && p.pending_appointment.doctor) {
        const want = p.pending_appointment.doctor;
        document.querySelectorAll('.ci-doctor-pick').forEach(cb => {
            if (cb.value === want) cb.checked = true;
        });
    }
    kcUpdateDoctorPick();
    openModal('modal-rec-checkin');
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
        document.getElementById('modal-rec-register')?.classList.add('hidden');
        document.getElementById('modal-rec-register')?.classList.remove('flex');
        e.target.reset();
        kcFillCheckin(res.data);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(location.search);
    const phone = params.get('phone');
    if (phone) {
        document.getElementById('rec-search-input').value = phone;
        document.getElementById('rec-search-form')?.requestSubmit();
    }
});
</script>
