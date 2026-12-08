<?php
$activeTab = $_GET['tab'] ?? 'overview';
$validTabs = ['overview', 'booking', 'appointments', 'reexams', 'children', 'records', 'invoices', 'kidbot', 'feedback', 'info'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'overview';
}
$tabsConfig = [
    ['overview', 'Tổng quan', 'layout-grid'],
    ['booking', 'Đặt lịch', 'calendar-plus'],
    ['appointments', 'Lịch hẹn', 'calendar-check'],
    ['reexams', 'Lịch tái khám', 'refresh-cw'],
    ['children', 'Hồ sơ Bé', 'baby'],
    ['records', 'Sổ Y bạ', 'file-text'],
    ['invoices', 'Viện phí & Chi tiêu', 'credit-card'],
    ['kidbot', 'KidBot', 'bot'],
    ['feedback', 'Đánh giá', 'star'],
    ['info', 'Hồ sơ cá nhân', 'id-card'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Hồ sơ Khách hàng — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- 4 KPI Cards giống Ảnh 1 -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <button type="button" onclick="switchProfileTab('appointments')" class="text-left kc-smooth-card bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary shadow-sm cursor-pointer">
                <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center mb-3">
                    <i data-lucide="calendar-check" class="w-5 h-5"></i>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 tabular-nums"><?= count($upcomingAppts ?? []) ?></div>
                <div class="text-xs font-medium text-slate-500 mt-0.5">Lịch hẹn sắp tới</div>
            </button>

            <button type="button" onclick="switchProfileTab('reexams')" class="text-left kc-smooth-card bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary shadow-sm cursor-pointer">
                <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center mb-3">
                    <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 tabular-nums"><?= count($reexams ?? []) ?></div>
                <div class="text-xs font-medium text-slate-500 mt-0.5">Lịch tái khám</div>
            </button>

            <button type="button" onclick="switchProfileTab('invoices')" class="text-left kc-smooth-card bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary shadow-sm cursor-pointer">
                <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center mb-3">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 tabular-nums"><?= count($paidInvoices ?? []) ?></div>
                <div class="text-xs font-medium text-slate-500 mt-0.5">Hóa đơn đã thanh toán</div>
            </button>

            <button type="button" onclick="switchProfileTab('invoices')" class="text-left kc-smooth-card bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary shadow-sm cursor-pointer">
                <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center mb-3">
                    <i data-lucide="wallet" class="w-5 h-5"></i>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 tabular-nums"><?= formatMoney($totalSpent ?? 0) ?></div>
                <div class="text-xs font-medium text-slate-500 mt-0.5">Tổng chi tiêu</div>
            </button>
        </section>

        <!-- Single-Page Tabbed Workspace Container (Giống khung Ảnh 1 — click chuyển tab tại chỗ, không load lại trang) -->
        <section class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <!-- Thanh Tab Ngang -->
            <div class="px-4 sm:px-6 pt-4 pb-3 border-b border-dominant-border flex flex-wrap items-center gap-1.5 bg-white">
                <?php foreach ($tabsConfig as [$tKey, $tLabel, $tIcon]):
                    $isAct = ($activeTab === $tKey);
                ?>
                    <button type="button" id="tab-btn-<?= $tKey ?>" onclick="switchProfileTab('<?= $tKey ?>')"
                        class="prof-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition cursor-pointer <?= $isAct ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light hover:text-secondary' ?>">
                        <i data-lucide="<?= $tIcon ?>" class="w-3.5 h-3.5 shrink-0"></i>
                        <span><?= $tLabel ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Nội dung từng Tab -->
            <div class="p-6 sm:p-7">
                <!-- TAB 1: TỔNG QUAN -->
                <div id="prof-panel-overview" class="prof-panel <?= $activeTab === 'overview' ? '' : 'hidden' ?> space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-dominant-border">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-extrabold text-lg flex items-center justify-center">
                                <?= htmlspecialchars($parent['avatar'] ?? 'PH') ?>
                            </div>
                            <div>
                                <h1 class="font-display font-extrabold text-xl text-secondary"><?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?></h1>
                                <div class="text-xs text-slate-500">SĐT: <strong class="text-slate-800"><?= htmlspecialchars($parent['phone'] ?? '') ?></strong> · <?= count($children ?? []) ?> hồ sơ bé liên kết</div>
                            </div>
                        </div>
                        <button type="button" onclick="switchProfileTab('booking')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            + Đặt lịch khám mới
                        </button>
                    </div>

                    <div class="grid lg:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h2 class="font-display font-bold text-base text-secondary">Lịch hẹn gần nhất</h2>
                                <button type="button" onclick="switchProfileTab('appointments')" class="text-xs font-bold text-secondary hover:underline cursor-pointer">Xem tất cả</button>
                            </div>
                            <?php if (empty($appointments)): ?>
                                <div class="p-5 rounded-2xl bg-dominant-bg text-xs text-slate-500">Chưa có lịch hẹn nào.</div>
                            <?php else: ?>
                                <?php foreach (array_slice($appointments, 0, 3) as $a): ?>
                                    <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/50 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($a['patient']) ?> <span class="text-xs font-normal text-slate-500">(<?= htmlspecialchars($a['id']) ?>)</span></div>
                                            <div class="text-xs text-slate-600 mt-0.5"><?= htmlspecialchars($a['doctor']) ?> · <?= htmlspecialchars($a['time']) ?> ngày <?= htmlspecialchars($a['date']) ?></div>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-full bg-white border border-dominant-border text-[11px] font-bold text-secondary"><?= htmlspecialchars($a['status_text'] ?? $a['status']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h2 class="font-display font-bold text-base text-secondary">Hóa đơn đã thanh toán gần đây</h2>
                                <button type="button" onclick="switchProfileTab('invoices')" class="text-xs font-bold text-secondary hover:underline cursor-pointer">Chi tiết chi tiêu</button>
                            </div>
                            <?php if (empty($paidInvoices)): ?>
                                <div class="p-5 rounded-2xl bg-dominant-bg text-xs text-slate-500">Chưa có hóa đơn đã thanh toán.</div>
                            <?php else: ?>
                                <?php foreach (array_slice($paidInvoices, 0, 3) as $inv): ?>
                                    <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/50 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($inv['id']) ?> — <?= htmlspecialchars($inv['patient']) ?></div>
                                            <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($inv['date'] ?? '') ?></div>
                                        </div>
                                        <div class="font-display font-extrabold text-sm text-secondary tabular-nums"><?= formatMoney($inv['total'] ?? 0) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: ĐẶT LỊCH -->
                <div id="prof-panel-booking" class="prof-panel <?= $activeTab === 'booking' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Đặt Lịch Khám Mới</h2>
                            <p class="text-xs text-slate-500">Chọn bé, bác sĩ và ngày khám mong muốn.</p>
                        </div>
                    </div>
                    <form id="prof-booking-form" class="grid sm:grid-cols-2 gap-4 max-w-3xl">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Chọn Bé *</label>
                            <select name="child_id" required class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                <?php foreach ($children ?? [] as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['age']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Chọn Bác sĩ * <span class="text-slate-400 font-normal">(có thể tích chọn nhiều bác sĩ cùng lúc)</span></label>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <?php foreach ($doctors ?? [] as $doc): $off = ($doc['status'] ?? '') === 'off'; ?>
                                    <label class="flex items-center gap-3 p-3 rounded-2xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-dominant-bg/40 hover:border-secondary cursor-pointer' ?> transition">
                                        <input type="checkbox" name="doctor_ids[]" value="<?= (int)$doc['id'] ?>" <?= $off ? 'disabled' : '' ?> class="w-4 h-4 accent-emerald-600">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($doc['name']) ?></span>
                                            <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($doc['specialty']) ?> · <?= formatMoney($doc['price'] ?? 0) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ngày khám *</label>
                            <input type="date" name="booking_date" id="prof-book-date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" onchange="kcSyncAcctSlots()" required class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Khung giờ dự kiến *</label>
                            <select name="slot_time" id="prof-book-time" class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                <?php for ($h = 7; $h <= 20; $h++): if ($h === 12) continue; $tVal = sprintf('%02d:00', $h); $tLbl = sprintf('%02d:00 - %02d:00', $h, $h + 1); ?>
                                    <option value="<?= $tVal ?>"><?= $tLbl ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <script>
                        function kcSyncAcctSlots() {
                            const dEl = document.getElementById('prof-book-date');
                            const tEl = document.getElementById('prof-book-time');
                            if (!dEl || !tEl) return;
                            const now = new Date();
                            const todayIso = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
                            const isToday = dEl.value === todayIso;
                            const curH = now.getHours();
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
                        document.addEventListener('DOMContentLoaded', kcSyncAcctSlots);
                        </script>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Lý do khám / Triệu chứng *</label>
                            <input type="text" name="reason" required placeholder="VD: Ho, sốt nhẹ, khám định kỳ..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú thêm</label>
                            <input type="text" name="notes" placeholder="VD: Bé uống siro, tránh thuốc đắng..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition cursor-pointer">
                                Xác Nhận Đặt Lịch
                            </button>
                        </div>
                    </form>
                </div>

                <!-- TAB 3: LỊCH HẸN -->
                <div id="prof-panel-appointments" class="prof-panel <?= $activeTab === 'appointments' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-lg text-secondary">Danh Sách Lịch Hẹn (<?= count($appointments ?? []) ?>)</h2>
                        <button type="button" onclick="switchProfileTab('booking')" class="px-3.5 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">+ Đặt thêm lịch</button>
                    </div>
                    <?php if (empty($appointments)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có lịch hẹn nào.</div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($appointments as $a): ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($a['id']) ?></span>
                                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($a['patient']) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600 mt-1"><?= htmlspecialchars($a['doctor']) ?> · <?= htmlspecialchars($a['room']) ?> · <strong><?= htmlspecialchars($a['time']) ?> ngày <?= htmlspecialchars($a['date']) ?></strong></div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-3 py-1 rounded-full bg-white border border-dominant-border text-xs font-bold text-slate-700"><?= htmlspecialchars($a['status_text'] ?? $a['status']) ?></span>
                                        <?php if (!in_array($a['status'] ?? '', ['cancelled', 'completed'], true)): ?>
                                            <button type="button" onclick="profCancelAppt('<?= htmlspecialchars($a['id'], ENT_QUOTES) ?>')" class="px-3 py-1 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold cursor-pointer">Hủy</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 4: LỊCH TÁI KHÁM -->
                <div id="prof-panel-reexams" class="prof-panel <?= $activeTab === 'reexams' ? '' : 'hidden' ?> space-y-4">
                    <h2 class="font-display font-bold text-lg text-secondary">Lịch Tái Khám Từ Bác Sĩ (<?= count($reexams ?? []) ?>)</h2>
                    <?php if (empty($reexams)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Hiện chưa có lịch tái khám nào được bác sĩ chỉ định.</div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($reexams as $rx): ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/50 flex flex-wrap items-center justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold">Ngày tái khám: <?= htmlspecialchars($rx['date']) ?></span>
                                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($rx['child_name']) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600"><?= htmlspecialchars($rx['doctor']) ?> · <?= htmlspecialchars($rx['room']) ?> · Chẩn đoán: <strong><?= htmlspecialchars($rx['diagnosis']) ?></strong></div>
                                        <div class="text-xs text-slate-500">Lời dặn: <?= htmlspecialchars($rx['advice']) ?></div>
                                    </div>
                                    <button type="button" onclick="switchProfileTab('booking')" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition cursor-pointer">Đặt giờ tái khám</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 5: HỒ SƠ BÉ -->
                <div id="prof-panel-children" class="prof-panel <?= $activeTab === 'children' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-lg text-secondary">Hồ Sơ Các Bé (<?= count($children ?? []) ?>)</h2>
                        <a href="index.php?page=customer&action=children" class="text-xs font-bold text-secondary hover:underline">Quản lý &amp; Sổ tiêm chủng đầy đủ &rarr;</a>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <?php foreach ($children ?? [] as $c): ?>
                            <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-2xl bg-secondary text-white font-bold flex items-center justify-center text-sm"><?= htmlspecialchars($c['avatar'] ?? 'BE') ?></div>
                                    <div>
                                        <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($c['name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($c['age']) ?> · <?= htmlspecialchars($c['gender']) ?> · <?= htmlspecialchars($c['weight']) ?> kg</div>
                                    </div>
                                </div>
                                <div class="text-xs text-slate-600">Dị ứng: <strong class="<?= empty($c['allergies_list']) ? 'text-emerald-700' : 'text-red-600' ?>"><?= htmlspecialchars($c['allergy'] ?? 'Không') ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- TAB 6: SỔ Y BẠ -->
                <div id="prof-panel-records" class="prof-panel <?= $activeTab === 'records' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-lg text-secondary">Sổ Y Bạ Điện Tử (<?= count($medicalRecords ?? []) ?>)</h2>
                        <a href="index.php?page=customer&action=medical_records" class="text-xs font-bold text-secondary hover:underline">Xem chi tiết đơn thuốc &amp; CLS &rarr;</a>
                    </div>
                    <?php if (empty($medicalRecords)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có bệnh án nào được lưu.</div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($medicalRecords as $rec): ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($rec['child_name']) ?> — <?= htmlspecialchars($rec['diagnosis']) ?></div>
                                        <span class="text-xs font-bold text-secondary"><?= htmlspecialchars($rec['date']) ?></span>
                                    </div>
                                    <div class="text-xs text-slate-600"><?= htmlspecialchars($rec['doctor']) ?> (<?= htmlspecialchars($rec['room']) ?>) · Dặn dò: <?= htmlspecialchars($rec['advice']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 7: VIỆN PHÍ & TỔNG CHI TIÊU -->
                <div id="prof-panel-invoices" class="prof-panel <?= $activeTab === 'invoices' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-secondary-light/60 border border-dominant-border rounded-2xl p-4">
                        <div>
                            <div class="text-xs font-bold text-secondary-dark uppercase">Tổng chi tiêu đã thanh toán</div>
                            <div class="font-display font-extrabold text-2xl text-secondary mt-0.5 tabular-nums"><?= formatMoney($totalSpent ?? 0) ?></div>
                        </div>
                        <a href="index.php?page=customer&action=payments" class="px-4 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold transition">Mở cổng thanh toán VietQR</a>
                    </div>

                    <?php if (!empty($pendingInvoices)): ?>
                        <div class="space-y-2.5">
                            <h3 class="font-display font-bold text-sm text-amber-800">Hóa đơn chờ thanh toán (<?= count($pendingInvoices) ?>)</h3>
                            <?php foreach ($pendingInvoices as $inv): ?>
                                <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50/50 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($inv['id']) ?> — <?= htmlspecialchars($inv['patient']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($inv['date'] ?? '') ?></div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="font-display font-extrabold text-base text-amber-700 tabular-nums"><?= formatMoney($inv['total'] ?? 0) ?></span>
                                        <button type="button" onclick="profPayInvoice('<?= htmlspecialchars($inv['id'], ENT_QUOTES) ?>')" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer">Thanh toán ngay</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-2.5">
                        <h3 class="font-display font-bold text-sm text-secondary">Hóa đơn đã thanh toán (<?= count($paidInvoices ?? []) ?>)</h3>
                        <?php if (empty($paidInvoices)): ?>
                            <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có hóa đơn nào đã thanh toán.</div>
                        <?php else: ?>
                            <div class="space-y-2.5">
                                <?php foreach ($paidInvoices as $inv): ?>
                                    <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded-full bg-accent-light text-secondary-dark text-xs font-bold"><?= htmlspecialchars($inv['id']) ?></span>
                                                <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($inv['patient']) ?></span>
                                            </div>
                                            <div class="text-xs text-slate-500 mt-1">Ngày: <?= htmlspecialchars($inv['date'] ?? '') ?> · Hình thức: <strong><?= htmlspecialchars(strtoupper($inv['payment_method'] ?? 'VietQR')) ?></strong></div>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-display font-extrabold text-base text-secondary tabular-nums"><?= formatMoney($inv['total'] ?? 0) ?></div>
                                            <span class="text-[11px] font-bold text-accent-hover">Đã thanh toán</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 8: KIDBOT AI -->
                <div id="prof-panel-kidbot" class="prof-panel <?= $activeTab === 'kidbot' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Trợ Lý Y Khoa KidBot AI</h2>
                            <p class="text-xs text-slate-500">Hỏi đáp triệu chứng, chăm sóc bé và hướng dẫn đặt lịch trực tiếp ngay trong hồ sơ.</p>
                        </div>
                    </div>
                    <div id="prof-ai-box" class="h-72 overflow-y-auto p-4 rounded-2xl bg-dominant-bg border border-dominant-border space-y-3">
                        <?php if (empty($aiHistory)): ?>
                            <div class="p-3 rounded-2xl bg-white border border-dominant-border text-xs text-slate-700 max-w-lg">
                                Xin chào <?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?>! Tôi là <strong>KidBot AI</strong>. Ba mẹ cần tư vấn triệu chứng hoặc chọn bác sĩ cho bé không ạ?
                            </div>
                        <?php else: ?>
                            <?php foreach ($aiHistory as $msg): ?>
                                <div class="flex <?= ($msg['role'] ?? '') === 'user' ? 'justify-end' : 'justify-start' ?>">
                                    <div class="px-4 py-2.5 rounded-2xl text-xs max-w-lg <?= ($msg['role'] ?? '') === 'user' ? 'bg-secondary text-white' : 'bg-white border border-dominant-border text-slate-800' ?>">
                                        <?= nl2br(htmlspecialchars($msg['content'] ?? '')) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <form id="prof-ai-form" class="flex gap-2">
                        <input type="text" id="prof-ai-input" required placeholder="Nhập câu hỏi cho KidBot AI..." class="flex-1 px-4 py-3 rounded-2xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        <button type="submit" class="px-5 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Gửi</button>
                    </form>
                </div>

                <!-- TAB 9: ĐÁNH GIÁ -->
                <div id="prof-panel-feedback" class="prof-panel <?= $activeTab === 'feedback' ? '' : 'hidden' ?> space-y-5">
                    <h2 class="font-display font-bold text-lg text-secondary">Gửi Đánh Giá Dịch Vụ</h2>
                    <form id="prof-feedback-form" class="space-y-4 max-w-2xl">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Bác sĩ phục vụ</label>
                                <select name="doctor" class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                    <?php foreach ($doctors ?? [] as $doc): ?>
                                        <option value="<?= htmlspecialchars($doc['name']) ?>"><?= htmlspecialchars($doc['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Số sao hài lòng</label>
                                <select name="rating" class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                    <option value="5">5 Sao — Rất hài lòng</option>
                                    <option value="4">4 Sao — Hài lòng</option>
                                    <option value="3">3 Sao — Bình thường</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nhận xét của phụ huynh *</label>
                            <textarea name="comment" rows="3" required placeholder="Chia sẻ trải nghiệm khám của bé tại KidCare..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Gửi Đánh Giá</button>
                    </form>
                </div>

                <!-- TAB 10: HỒ SƠ CÁ NHÂN -->
                <div id="prof-panel-info" class="prof-panel <?= $activeTab === 'info' ? '' : 'hidden' ?>">
                    <h2 class="font-display font-bold text-lg text-secondary mb-4">Cập Nhật Thông Tin Tài Khoản</h2>
                    <form id="form-update-account" class="space-y-4 max-w-2xl">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ và Tên</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($parent['name'] ?? '') ?>" required class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Giới tính</label>
                                <select name="gender" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                                    <option value="Nữ" <?= ($parent['gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                    <option value="Nam" <?= ($parent['gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Email nhận kết quả &amp; hóa đơn</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($parent['email'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Địa chỉ liên hệ</label>
                            <input type="text" name="address" value="<?= htmlspecialchars($parent['address'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <button type="submit" class="px-6 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition cursor-pointer">
                            Lưu Cập Nhật Tài Khoản
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    function switchProfileTab(tabName) {
        document.querySelectorAll('.prof-panel').forEach(p => p.classList.add('hidden'));
        document.querySelectorAll('.prof-tab-btn').forEach(b => {
            b.className = 'prof-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition cursor-pointer text-slate-600 hover:bg-secondary-light hover:text-secondary';
        });
        const targetPanel = document.getElementById('prof-panel-' + tabName);
        if (targetPanel) targetPanel.classList.remove('hidden');
        const btn = document.getElementById('tab-btn-' + tabName);
        if (btn) btn.className = 'prof-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition cursor-pointer bg-secondary text-white shadow-sm';
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
    }

    document.getElementById('form-update-account')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=update_account', new FormData(e.target));
            showToast('Đã lưu!', 'Thông tin tài khoản phụ huynh đã được cập nhật vào SQL.', 'success');
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });

    document.getElementById('prof-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=booking_submit', new FormData(e.target));
            showToast('Đặt lịch thành công!', res.message || 'Đã tạo lịch hẹn mới.', 'success');
            setTimeout(() => { window.location.href = 'index.php?page=customer&action=account&tab=appointments'; }, 700);
        } catch (err) { showToast('Không thể đặt lịch', err.message, 'error'); }
    });

    async function profCancelAppt(id) {
        if (!confirm('Bạn chắc chắn muốn hủy lịch hẹn ' + id + '?')) return;
        try {
            const fd = new FormData();
            fd.append('id', id);
            await kcPost('index.php?page=customer&action=cancel_appointment', fd);
            showToast('Đã hủy lịch', 'Lịch hẹn đã được hủy.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }

    async function profPayInvoice(id) {
        try {
            const fd = new FormData();
            fd.append('id', id);
            fd.append('method', 'vietqr');
            await kcPost('index.php?page=customer&action=pay_invoice', fd);
            showToast('Thanh toán thành công!', 'Hóa đơn ' + id + ' đã được gạch nợ.', 'success');
            setTimeout(() => { window.location.href = 'index.php?page=customer&action=account&tab=invoices'; }, 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }

    document.getElementById('prof-ai-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('prof-ai-input');
        const msg = inp.value.trim();
        if (!msg) return;
        const box = document.getElementById('prof-ai-box');
        box.innerHTML += '<div class="flex justify-end"><div class="px-4 py-2.5 rounded-2xl text-xs max-w-lg bg-secondary text-white">' + msg.replace(/</g,'&lt;') + '</div></div>';
        inp.value = '';
        box.scrollTop = box.scrollHeight;
        try {
            const fd = new FormData();
            fd.append('message', msg);
            const res = await kcPost('index.php?page=customer&action=ai_chat', fd);
            const reply = (res.reply || 'KidBot đã tiếp nhận câu hỏi.').replace(/</g,'&lt;').replace(/\n/g,'<br>');
            box.innerHTML += '<div class="flex justify-start"><div class="px-4 py-2.5 rounded-2xl text-xs max-w-lg bg-white border border-dominant-border text-slate-800">' + reply + '</div></div>';
            box.scrollTop = box.scrollHeight;
        } catch (err) { showToast('Lỗi KidBot', err.message, 'error'); }
    });

    document.getElementById('prof-feedback-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=submit_feedback', new FormData(e.target));
            showToast('Cảm ơn bạn!', 'Đánh giá đã được gửi thành công.', 'success');
            e.target.reset();
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    </script>
</body>
</html>
