<?php
$activeTab = $_GET['tab'] ?? 'booking';
if ($activeTab === 'reexams') {
    $activeTab = 'booking';
}
$validTabs = ['booking', 'appointments', 'history', 'children', 'invoices', 'feedback', 'info'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'booking';
}
$tabsConfig = [
    ['booking', 'Đặt lịch', 'calendar-plus'],
    ['appointments', 'Lịch hẹn', 'calendar-check'],
    ['history', 'Lịch sử khám', 'clipboard-list'],
    ['children', 'Hồ sơ Bé', 'baby'],
    ['invoices', 'Hóa đơn', 'receipt'],
    ['feedback', 'Đánh giá', 'star'],
    ['info', 'Hồ sơ cá nhân', 'id-card'],
];
$bookableDoctors = $doctors ?? [];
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
        <!-- Single-Page Tabbed Workspace Container -->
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
                <!-- TAB 1: ĐẶT LỊCH (Đặt lịch mới & Xem Lịch tái khám) -->
                <div id="prof-panel-booking" class="prof-panel <?= $activeTab === 'booking' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Đặt Lịch Khám Cho Bé</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex p-1 rounded-2xl bg-dominant-bg border border-dominant-border gap-1">
                                <button type="button" id="prof-mode-btn-new" onclick="kcSetProfBookingMode('new')"
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-secondary text-white shadow-sm flex items-center gap-1.5">
                                    <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i> Đặt lịch mới
                                </button>
                                <button type="button" id="prof-mode-btn-reexam" onclick="kcSetProfBookingMode('reexam')"
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer text-slate-600 hover:text-secondary flex items-center gap-1.5">
                                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Lịch tái khám (<?= count($reexams ?? []) ?>)
                                </button>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($parent['is_locked'])): ?>
                        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold">
                            ⚠️ Tài khoản hiện đang tạm khóa quyền đặt lịch online<?= !empty($parent['lock_reason']) ? (': ' . htmlspecialchars($parent['lock_reason'])) : '. Vui lòng liên hệ quầy Lễ tân để được hỗ trợ.' ?>
                        </div>
                    <?php endif; ?>

                    <!-- Khung xem Lịch tái khám chỉ đọc (ẩn form đặt lịch khi kích hoạt) -->
                    <div id="prof-reexam-view" class="hidden max-w-4xl space-y-4">
                        <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm font-bold text-orange-900 flex items-center gap-1.5">
                                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Lịch Tái Khám
                                </div>
                                <button type="button" onclick="kcSetProfBookingMode('new')" class="px-3 py-1.5 rounded-xl bg-white border border-orange-200 text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">
                                    ← Quay lại đặt lịch mới
                                </button>
                            </div>
                            <?php if (empty($reexams)): ?>
                                <div class="p-5 rounded-xl bg-white border border-orange-200 text-center text-xs text-slate-500">
                                    Hiện chưa có lịch tái khám nào.
                                </div>
                            <?php else: ?>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <?php foreach ($reexams as $rx): ?>
                                        <div class="p-4 rounded-2xl bg-white border border-orange-200 space-y-1.5 text-xs shadow-sm min-w-0">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="font-bold text-sm text-slate-900 min-w-0 break-words"><?= htmlspecialchars($rx['child_name'] ?? '') ?></div>
                                                <span class="px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[10px] font-bold shrink-0"><?= htmlspecialchars($rx['status_label'] ?? 'Lịch tái khám') ?></span>
                                            </div>
                                            <div class="text-secondary font-semibold break-words">
                                                Thời gian khám: <?= htmlspecialchars(($rx['date'] ?? '') . (!empty($rx['time_range']) ? (' · ' . $rx['time_range']) : '') . (!empty($rx['shift_label']) ? (' (' . $rx['shift_label'] . ')') : '')) ?>
                                            </div>
                                            <div class="text-slate-700 break-words">
                                                Bác sĩ sẽ khám: <strong><?= htmlspecialchars($rx['doctor'] ?? '') ?></strong><?= !empty($rx['room']) ? ' · ' . htmlspecialchars($rx['room']) : '' ?>
                                            </div>
                                            <?php if (!empty($rx['diagnosis'])): ?>
                                                <div class="text-slate-500 break-words">Nội dung: <?= htmlspecialchars($rx['diagnosis']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($rx['advice'])): ?>
                                                <div class="text-slate-500 break-words">Dặn dò: <?= htmlspecialchars($rx['advice']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form id="prof-booking-form" class="grid sm:grid-cols-2 gap-4 max-w-4xl">
                        <input type="hidden" name="appointment_type" id="prof-book-type" value="Khám thường">

                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-700">Chọn Bé *</label>
                                <button type="button" onclick="profOpenAddChildModal(true)" class="text-[11px] font-bold text-accent hover:underline cursor-pointer">+ Thêm hồ sơ bé</button>
                            </div>
                            <?php if (empty($children)): ?>
                                <div id="prof-book-empty-child">
                                    <input type="hidden" name="child_id" id="prof-book-empty-child-inp" value="0">
                                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-900 flex flex-wrap items-center justify-between gap-2">
                                        <span>Chưa có hồ sơ bé — bạn vẫn có thể đặt lịch trước và bổ sung thông tin bé tại quầy Lễ tân.</span>
                                        <button type="button" onclick="profOpenAddChildModal(true)" class="font-bold text-secondary underline cursor-pointer">Thêm hồ sơ bé →</button>
                                    </div>
                                </div>
                                <select name="child_id" id="prof-book-child" disabled class="hidden w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select>
                            <?php else: ?>
                                <select name="child_id" id="prof-book-child" required class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                    <?php foreach ($children ?? [] as $c): ?>
                                        <option value="<?= (int)$c['id'] ?>" data-child-name="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['gender'] ?? 'Nam') ?> · <?= htmlspecialchars($c['dob'] ?: $c['age']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ngày khám *</label>
                            <input type="date" name="booking_date" id="prof-book-date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" onchange="kcSyncAcctSlots()" required class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Khung giờ dự kiến *</label>
                            <select name="slot_time" id="prof-book-time" onchange="kcRenderAcctSeq(); kcApplyAcctDoctorAvailability();" class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select>
                        </div>
                        <div class="sm:col-span-2 hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900" id="prof-book-shift-note"></div>
                        <div class="sm:col-span-2 hidden p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900" id="prof-book-seq-note"></div>

                        <!-- Chọn bác sĩ (ở dưới Ngày & Giờ giống đặt vãng lai, chỉ chọn được BS có lịch trong ngày/giờ đã chọn) -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Bác sĩ phụ trách (tùy chọn)</label>
                            <button type="button" id="prof-btn-toggle-doctors" onclick="kcToggleProfDoctorPanel()"
                                class="w-full px-4 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                <span id="prof-doctor-btn-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span id="prof-doctor-mode-badge" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                                </span>
                            </button>
                            <p class="text-[11px] text-slate-400 mt-1">Vui lòng chọn ngày khám &amp; khung giờ dự kiến ở trên trước; chỉ chọn được bác sĩ có ca trực và còn trống lịch trong ngày/giờ đó.</p>
                        </div>

                        <!-- Danh sách bác sĩ có thể đặt lịch (Ẩn hoàn toàn BS tạm nghỉ / ngoài lịch ngày đã chọn) -->
                        <div class="sm:col-span-2 hidden p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2.5" id="prof-book-doctors-wrap">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-secondary">Danh sách Bác sĩ đang mở nhận lịch trong khung giờ đã chọn</span>
                                <button type="button" onclick="kcClearProfDoctors()" class="text-[11px] font-bold text-slate-500 hover:text-rose-600 cursor-pointer">Bỏ chọn</button>
                            </div>
                            <?php if (empty($bookableDoctors)): ?>
                                <div class="p-3 rounded-xl bg-white border border-dominant-border text-xs text-slate-500">Hiện chưa có bác sĩ trống lịch trực tuyến, vui lòng để trống để Lễ tân tự sắp xếp.</div>
                            <?php else: ?>
                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <?php foreach ($bookableDoctors as $doc): ?>
                                        <label class="flex items-center gap-3 p-3 rounded-2xl border border-dominant-border bg-white hover:border-secondary cursor-pointer transition">
                                            <input type="checkbox" name="doctor_ids[]" value="<?= (int)$doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['name']) ?>" onchange="kcOnProfDoctorsChanged()" class="prof-book-doc w-4 h-4 accent-emerald-600">
                                            <span class="min-w-0">
                                                <span class="block font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($doc['name']) ?></span>
                                                <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($doc['specialty']) ?> · <?= formatMoney($doc['price'] ?? 0) ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú</label>
                            <textarea name="notes" rows="2" placeholder="VD: Bé sốt nhẹ, ho khan, khám định kỳ hoặc dặn dò thêm (bé uống siro, tránh thuốc đắng)..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit" <?= !empty($parent['is_locked']) ? 'disabled' : '' ?> class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-bold text-sm transition cursor-pointer">
                                Đặt Lịch Ngay
                            </button>
                        </div>
                    </form>

                    <!-- Mục Lịch hẹn ngay trong khu vực Đặt lịch -->
                    <div class="pt-5 border-t border-dominant-border max-w-4xl space-y-3" id="prof-booking-appts-preview">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-sm text-secondary flex items-center gap-1.5">
                                <i data-lucide="calendar-check" class="w-4 h-4"></i> Lịch Hẹn Sắp Tới (<?= count($upcomingAppts ?? []) ?>)
                            </h3>
                            <button type="button" onclick="switchProfileTab('appointments')" class="text-xs font-bold text-secondary hover:underline cursor-pointer">
                                Xem lịch hẹn đã đặt →
                            </button>
                        </div>
                        <?php if (empty($upcomingAppts)): ?>
                            <div class="p-4 rounded-2xl bg-dominant-bg text-xs text-slate-500">Chưa có lịch hẹn nào sắp tới.</div>
                        <?php else: ?>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <?php foreach (array_slice($upcomingAppts, 0, 4) as $ua): ?>
                                    <button type="button" onclick="switchProfileTab('appointments')" class="text-left p-3.5 rounded-2xl border border-dominant-border bg-dominant-bg/40 hover:border-secondary transition flex items-center justify-between gap-2 cursor-pointer">
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($ua['patient']) ?></div>
                                            <div class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($ua['time_range']) ?> · <?= htmlspecialchars($ua['date']) ?> · <?= htmlspecialchars($ua['doctor']) ?></div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold shrink-0 <?= htmlspecialchars($ua['workflow_badge_class'] ?? 'bg-white border-dominant-border text-secondary') ?>"><?= htmlspecialchars($ua['workflow_status_label'] ?? $ua['status_text']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 3: LỊCH HẸN -->
                <div id="prof-panel-appointments" class="prof-panel <?= $activeTab === 'appointments' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Danh Sách Lịch Hẹn (<?= count($appointments ?? []) ?>)</h2>
                            <p class="text-xs text-slate-500">Hỗ trợ thêm ghi chú, đổi ngày/giờ và hủy lịch trước giờ khám ít nhất 60 phút.</p>
                        </div>
                        <div class="flex gap-2">
                            <a href="index.php?page=customer&action=home_appointments" class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-dominant-bg">Mở chế độ chi tiết &amp; Đổi giờ</a>
                            <button type="button" onclick="switchProfileTab('booking')" class="px-3.5 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">+ Đặt thêm lịch</button>
                        </div>
                    </div>
                    <?php if (empty($appointments)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có lịch hẹn nào.</div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($appointments as $a):
                                $canMod = !empty($a['can_customer_modify']);
                                $wfCls = $a['workflow_badge_class'] ?? 'bg-white border-dominant-border text-slate-700';
                                $wfLbl = $a['workflow_status_label'] ?? $a['status_text'];
                            ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-3">
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-sm text-slate-900 break-words"><?= htmlspecialchars($a['patient']) ?></span>
                                            <?php if (!empty($a['dob_vn']) || !empty($a['gender'])): ?>
                                                <span class="text-[11px] text-slate-500">(<?= htmlspecialchars($a['gender'] ?? 'Nam') ?><?= !empty($a['dob_vn']) ? ' · Sinh ' . htmlspecialchars($a['dob_vn']) : '' ?>)</span>
                                            <?php endif; ?>
                                            <span class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[10px] font-bold"><?= htmlspecialchars($a['appointment_type']) ?></span>
                                            <span class="text-[11px] text-slate-500"><?= htmlspecialchars($a['channel_label'] ?? $a['type']) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600 break-words"><?= htmlspecialchars($a['doctor']) ?> · <strong><?= htmlspecialchars($a['time_range']) ?> ngày <?= htmlspecialchars($a['date']) ?></strong> (<?= htmlspecialchars($a['shift_label'] ?? '') ?>)</div>
                                        <?php if (!empty($a['customer_note'])): ?>
                                            <div class="text-[11px] text-secondary font-medium break-words">Ghi chú: <?= htmlspecialchars($a['customer_note']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-3 py-1 rounded-full border text-xs font-bold <?= htmlspecialchars($wfCls) ?>"><?= htmlspecialchars($wfLbl) ?></span>
                                        <?php if ($canMod): ?>
                                            <button type="button" onclick="profOpenNote(<?= (int)$a['db_id'] ?>, <?= json_attr($a['customer_note'] ?? '') ?>)" class="px-3 py-1.5 rounded-xl border border-teal-200 bg-teal-50 text-accent-teal hover:bg-accent-teal hover:text-white text-xs font-bold cursor-pointer">Ghi chú</button>
                                            <button type="button" onclick="profOpenResched(<?= json_attr($a) ?>)" class="px-3 py-1.5 rounded-xl border border-secondary text-secondary hover:bg-secondary hover:text-white text-xs font-bold cursor-pointer">Đổi lịch</button>
                                            <button type="button" onclick="profOpenCancelModal(<?= json_attr($a) ?>)" class="px-3 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold cursor-pointer">Hủy</button>
                                        <?php elseif (!empty($a['modify_lock_reason'])): ?>
                                            <span class="text-[11px] text-slate-500">🔒 <?= htmlspecialchars((string)$a['modify_lock_reason']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB: LỊCH SỬ KHÁM (Mỗi lượt khám 1 hàng, bấm Xem chi tiết để xổ ra đầy đủ thông tin) -->
                <div id="prof-panel-history" class="prof-panel <?= $activeTab === 'history' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Lịch Sử Khám (<?= count($pastVisits ?? []) ?>)</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Toàn bộ các lượt khám đã hoàn tất của các bé — bấm "Xem chi tiết" để xem đầy đủ chẩn đoán, dịch vụ &amp; đơn thuốc.</p>
                        </div>
                    </div>

                    <?php if (empty($pastVisits)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có lượt khám nào được ghi nhận.</div>
                    <?php else: ?>
                        <div class="space-y-2.5">
                            <?php foreach ($pastVisits as $rec): ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 hover:border-secondary transition flex flex-wrap items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="px-2.5 py-0.5 rounded-full bg-accent-light text-secondary-dark text-xs font-bold"><?= htmlspecialchars((string)($rec['id'] ?? '')) ?></span>
                                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars((string)($rec['child_name'] ?? '')) ?></span>
                                            <span class="text-xs text-slate-500">· Ngày khám: <?= htmlspecialchars((string)($rec['date'] ?? '')) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600 mt-1 break-words">
                                            BS: <strong><?= htmlspecialchars((string)($rec['doctor'] ?? '')) ?></strong> (<?= htmlspecialchars((string)($rec['specialty'] ?? '')) ?>)
                                            · Chẩn đoán: <strong class="text-secondary-dark"><?= htmlspecialchars((string)($rec['diagnosis'] ?? 'Chưa có kết luận')) ?></strong>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-1">
                                            <?= count($rec['tests'] ?? []) ?> dịch vụ/CLS đã dùng · <?= count($rec['medications'] ?? []) ?> loại thuốc đã kê
                                        </div>
                                    </div>
                                    <button type="button" onclick='kcOpenMedicalRecordDetail(<?= json_attr($rec) ?>)'
                                        class="px-3.5 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer shrink-0 flex items-center gap-1.5">
                                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Xem chi tiết
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 3: HỒ SƠ BÉ (Hiển thị đầy đủ toàn bộ thông tin bé & cho phép thêm/sửa/xóa tại chỗ, không còn Sổ tiêm chủng) -->
                <div id="prof-panel-children" class="prof-panel <?= $activeTab === 'children' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Hồ Sơ Các Bé (<?= count($children ?? []) ?>)</h2>
                            <p class="text-xs text-slate-500">Quản lý thông tin các bé. Chỉ số cân nặng và chiều cao được cập nhật sau mỗi lần khám tại phòng khám.</p>
                        </div>
                        <button type="button" onclick="profOpenAddChildModal(false)" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="plus" class="w-4 h-4"></i> Thêm hồ sơ bé mới
                        </button>
                    </div>
                    <?php if (empty($children)): ?>
                        <div class="p-8 rounded-2xl bg-dominant-bg border border-dominant-border text-center text-sm text-slate-500 space-y-3">
                            <div>Hiện chưa có hồ sơ bệnh nhi nào gắn với tài khoản của phụ huynh.</div>
                            <button type="button" onclick="profOpenAddChildModal(false)" class="px-4 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">+ Tạo hồ sơ bé đầu tiên</button>
                        </div>
                    <?php else: ?>
                        <div class="grid lg:grid-cols-2 gap-4">
                            <?php foreach ($children as $c): ?>
                                <div class="p-5 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-3.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-bold flex items-center justify-center text-sm shrink-0"><?= htmlspecialchars($c['avatar'] ?? 'BE') ?></div>
                                            <div class="min-w-0">
                                                <div class="font-display font-bold text-base text-slate-900 truncate"><?= htmlspecialchars($c['name']) ?></div>
                                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($c['age']) ?> · <?= htmlspecialchars($c['gender']) ?> · Sinh <?= htmlspecialchars($c['dob'] ?: '—') ?></div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button" onclick="profOpenEditChild(<?= json_attr($c) ?>)" class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">Sửa</button>
                                            <button type="button" onclick="profDeleteChild(<?= (int)$c['id'] ?>)" class="px-3 py-1.5 rounded-xl border border-rose-200 bg-white text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Xóa</button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                            <div class="text-[11px] text-slate-500">Cân nặng gần nhất</div>
                                            <div class="font-bold text-secondary mt-0.5"><?= !empty($c['weight']) ? htmlspecialchars($c['weight']) . ' kg' : 'Chưa đo' ?></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                            <div class="text-[11px] text-slate-500">Chiều cao gần nhất</div>
                                            <div class="font-bold text-secondary mt-0.5"><?= !empty($c['height']) ? htmlspecialchars($c['height']) . ' cm' : 'Chưa đo' ?></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                            <div class="text-[11px] text-slate-500">Lần khám hoàn tất</div>
                                            <div class="font-bold text-slate-800 mt-0.5"><?= (int)($c['visit_count'] ?? 0) ?> lần</div>
                                        </div>
                                    </div>

                                    <div class="grid sm:grid-cols-2 gap-x-4 gap-y-1.5 text-xs bg-white p-3.5 rounded-xl border border-dominant-border">
                                        <div><span class="text-slate-500">Giấy KS / Định danh:</span> <strong class="text-slate-800"><?= htmlspecialchars(!empty($c['national_id']) ? $c['national_id'] : 'Chưa cập nhật') ?></strong></div>
                                        <div><span class="text-slate-500">Lần khám gần nhất:</span> <strong class="text-slate-800"><?= htmlspecialchars($c['last_visit'] ?? '—') ?></strong></div>
                                    </div>

                                    <?php $ghiChuBe = trim((string)($c['ghi_chu_ho_so'] ?? ($c['fixed_notes'] ?? ''))); ?>
                                    <div class="p-3 rounded-xl text-xs <?= $ghiChuBe === '' ? 'bg-emerald-50 border border-emerald-200 text-emerald-900' : 'bg-rose-50 border border-rose-200 text-rose-900' ?>">
                                        <strong>Lưu ý sức khỏe (Dị ứng, bệnh nền):</strong>
                                        <span><?= $ghiChuBe !== '' ? htmlspecialchars($ghiChuBe) : 'Không ghi nhận lưu ý đặc biệt' ?></span>
                                    </div>

                                    <div class="text-[11px] text-slate-600 bg-white/80 p-3 rounded-xl border border-dominant-border space-y-1">
                                        <div><strong>Người giám hộ:</strong> <?= htmlspecialchars($c['guardian'] ?? '') ?> (<?= htmlspecialchars($c['parent_relation'] ?? 'Cha/Mẹ') ?>) · SĐT: <strong><?= htmlspecialchars($c['guardian_phone'] ?? '') ?></strong></div>
                                        <?php if (!empty($c['secondary_phone']) || !empty($c['parent_cccd']) || !empty($c['address'])): ?>
                                            <div class="text-slate-500">
                                                <?= !empty($c['secondary_phone']) ? 'SĐT phụ: ' . htmlspecialchars($c['secondary_phone']) . ' · ' : '' ?>
                                                <?= !empty($c['parent_cccd']) ? 'CCCD: ' . htmlspecialchars($c['parent_cccd']) . ' · ' : '' ?>
                                                <?= !empty($c['address']) ? 'Địa chỉ: ' . htmlspecialchars($c['address']) : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 4: HÓA ĐƠN (Lịch sử hóa đơn đã thanh toán + Xem chi tiết dịch vụ & đơn thuốc) -->
                <div id="prof-panel-invoices" class="prof-panel <?= $activeTab === 'invoices' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-secondary-light/60 border border-dominant-border rounded-2xl p-4">
                        <div>
                            <div class="text-xs font-bold text-secondary-dark uppercase">Tổng chi tiêu đã thanh toán</div>
                            <div class="font-display font-extrabold text-2xl text-secondary mt-0.5 tabular-nums"><?= formatMoney($totalSpent ?? 0) ?></div>
                        </div>
                        <div class="text-xs text-slate-600 font-semibold">
                            Nhấn vào từng hóa đơn bên dưới để xem chi tiết dịch vụ &amp; đơn thuốc
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <h3 class="font-display font-bold text-sm text-secondary">Lịch sử Hóa đơn đã thanh toán (<?= count($paidInvoices ?? []) ?>)</h3>
                        <?php if (empty($paidInvoices)): ?>
                            <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có hóa đơn nào đã thanh toán.</div>
                        <?php else: ?>
                            <div class="space-y-2.5">
                                <?php foreach ($paidInvoices as $inv): ?>
                                    <button type="button" onclick='kcOpenCustomerInvoiceDetail(<?= json_attr($inv) ?>)'
                                        class="w-full text-left p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 hover:bg-secondary-light/40 hover:border-secondary transition flex flex-wrap items-center justify-between gap-3 cursor-pointer">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-2.5 py-0.5 rounded-full bg-accent-light text-secondary-dark text-xs font-bold"><?= htmlspecialchars($inv['id']) ?></span>
                                                <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($inv['patient']) ?></span>
                                                <span class="text-xs text-slate-500">· BS: <?= htmlspecialchars($inv['doctor'] ?? '') ?></span>
                                            </div>
                                            <div class="text-xs text-slate-500 mt-1">
                                                Ngày TT: <?= htmlspecialchars($inv['paid_at'] ?: ($inv['date'] ?? '')) ?> · Hình thức: <strong><?= htmlspecialchars($inv['payment_method'] ?? 'VietQR') ?></strong>
                                                · <?= count($inv['services'] ?? []) ?> dịch vụ · <?= count($inv['medications'] ?? []) ?> thuốc
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-display font-extrabold text-base text-secondary tabular-nums"><?= formatMoney($inv['total'] ?? 0) ?></div>
                                            <span class="text-[11px] font-bold text-accent-hover inline-flex items-center gap-1">Xem chi tiết hóa đơn →</span>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 5: ĐÁNH GIÁ -->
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
                <div id="prof-panel-info" class="prof-panel <?= $activeTab === 'info' ? '' : 'hidden' ?> space-y-6">
                    <div>
                        <h2 class="font-display font-bold text-lg text-secondary mb-3">Cập Nhật Thông Tin Tài Khoản Phụ Huynh</h2>
                        <div class="mb-4 p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center gap-3 text-xs text-slate-700 max-w-2xl">
                            <span><strong>Họ tên:</strong> <?= htmlspecialchars($parent['name'] ?? '—') ?></span>
                            <span>· <strong>Ngày sinh:</strong> <?= htmlspecialchars(!empty($parent['dob']) ? ClinicService::toVnDate((string)$parent['dob']) : 'Chưa cập nhật') ?></span>
                            <span>· <strong>Giới tính:</strong> <?= htmlspecialchars($parent['gender'] ?? 'Nữ') ?></span>
                            <span>· <strong>SĐT:</strong> <?= htmlspecialchars($parent['phone'] ?? '—') ?></span>
                        </div>
                        <form id="form-update-account" class="space-y-4 max-w-2xl">
                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ và Tên *</label>
                                    <input type="text" name="name" value="<?= htmlspecialchars($parent['name'] ?? '') ?>" required class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Ngày sinh</label>
                                    <input type="date" name="dob" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($parent['dob'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Giới tính</label>
                                    <select name="gender" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                                        <option value="Nữ" <?= ($parent['gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                        <option value="Nam" <?= ($parent['gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Quan hệ với bé</label>
                                    <select name="relation" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                                        <?php foreach (['Cha/Mẹ', 'Mẹ', 'Ba/Bố', 'Ông/Bà', 'Người giám hộ'] as $rel): ?>
                                            <option value="<?= $rel ?>" <?= ($parent['relation'] ?? 'Cha/Mẹ') === $rel ? 'selected' : '' ?>><?= $rel ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">SĐT phụ liên hệ (10 số)</label>
                                    <input type="tel" name="secondary_phone" pattern="0[0-9]{9}" value="<?= htmlspecialchars($parent['secondary_phone'] ?? '') ?>" placeholder="09xxxxxxxx" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Số CCCD (12 số)</label>
                                    <input type="text" name="cccd" pattern="[0-9]{12}" value="<?= htmlspecialchars($parent['cccd'] ?? '') ?>" placeholder="079xxxxxxxxx" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Email nhận kết quả &amp; hóa đơn</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($parent['email'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Địa chỉ nhà</label>
                                    <input type="text" name="address" value="<?= htmlspecialchars($parent['address'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                            </div>
                            <button type="submit" class="px-6 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition cursor-pointer">
                                Lưu Cập Nhật Tài Khoản
                            </button>
                        </form>
                    </div>

                    <div class="pt-5 border-t border-dominant-border max-w-2xl">
                        <h3 class="font-display font-bold text-base text-secondary mb-3">Đổi Mật Khẩu Đăng Nhập</h3>
                        <form id="form-change-password" class="grid sm:grid-cols-2 gap-3 items-end">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu hiện tại *</label>
                                <input type="password" name="old_password" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu mới * (6–64 ký tự)</label>
                                <input type="password" name="new_password" required minlength="6" maxlength="64" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nhập lại mật khẩu mới *</label>
                                <input type="password" name="confirm_password" required minlength="6" maxlength="64" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <button type="submit" class="py-2.5 px-4 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold text-xs cursor-pointer">Đổi mật khẩu</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Modal Chi Tiết Hóa Đơn Đã Thanh Toán -->
    <div id="prof-invoice-detail-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-dominant-border pb-3">
                <div>
                    <h3 class="font-display font-bold text-lg text-secondary">Chi Tiết Hóa Đơn <span id="prof-inv-det-code"></span></h3>
                    <div class="text-xs text-slate-500 mt-0.5" id="prof-inv-det-meta"></div>
                </div>
                <button type="button" data-modal-close="prof-invoice-detail-modal" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div id="prof-inv-det-body" class="space-y-4 text-xs"></div>
        </div>
    </div>

    <!-- Modal Chi Tiết Lượt Khám (Lịch sử khám) -->
    <div id="prof-medrecord-detail-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-dominant-border pb-3">
                <div>
                    <h3 class="font-display font-bold text-lg text-secondary">Chi Tiết Lượt Khám <span id="prof-rec-det-code"></span></h3>
                    <div class="text-xs text-slate-500 mt-0.5" id="prof-rec-det-meta"></div>
                </div>
                <button type="button" data-modal-close="prof-medrecord-detail-modal" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div id="prof-rec-det-body" class="space-y-4 text-xs"></div>
        </div>
    </div>

    <!-- Modal Thêm Hồ Sơ Bé Inline (Dùng chung từ Tab Đặt lịch & Tab Hồ sơ Bé) -->
    <div id="prof-quick-child-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Thêm Hồ Sơ Bệnh Nhi Mới</h3>
                <button type="button" data-modal-close="prof-quick-child-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-quick-child-form" class="space-y-3 text-xs">
                <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                </div>
                <div><label class="font-bold block mb-1">Mã định danh / Giấy khai sinh (tùy chọn)</label><input type="text" name="national_id" placeholder="Tùy chọn" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Lưu ý sức khỏe (Dị ứng, bệnh nền — tùy chọn)</label><textarea name="ghi_chu_ho_so" rows="2" placeholder="VD: Dị ứng Penicillin, hen phế quản nhẹ, bé dễ nôn khi uống thuốc đắng..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-800">
                    Cân nặng và chiều cao sẽ được nhân viên y tế đo và cập nhật trong mỗi lần khám.
                </div>
                <button type="submit" id="prof-quick-child-submit-btn" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm cursor-pointer">Lưu hồ sơ bé</button>
            </form>
        </div>
    </div>

    <!-- Modal Chỉnh Sửa Hồ Sơ Bé Tại Chỗ (Tab Hồ sơ Bé) -->
    <div id="prof-edit-child-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Hồ Sơ Bệnh Nhi</h3>
                <button type="button" data-modal-close="prof-edit-child-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-edit-child-form" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="pec-id">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-[11px] text-slate-600">
                    <span>Chỉ số lần khám gần nhất:</span>
                    <strong id="pec-vitals-readonly" class="text-secondary">Chưa có dữ liệu đo</strong>
                </div>
                <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" id="pec-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" id="pec-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" id="pec-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                </div>
                <div><label class="font-bold block mb-1">Mã định danh / Giấy khai sinh (tùy chọn)</label><input type="text" name="national_id" id="pec-nid" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Lưu ý sức khỏe (Dị ứng, bệnh nền)</label><textarea name="ghi_chu_ho_so" id="pec-notes" rows="3" placeholder="VD: Dị ứng Penicillin, bệnh nền..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu cập nhật hồ sơ bé</button>
            </form>
        </div>
    </div>

    <!-- Modals nhanh trên Tab Lịch hẹn (Form KH-06 & KH-07) -->
    <div id="prof-resched-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Đổi Ngày &amp; Khung Giờ Hẹn</h3>
                <button type="button" data-modal-close="prof-resched-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-resched-form" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="pr-id">
                <input type="hidden" id="pr-doc-id" value="">
                <div id="pr-summary" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1 text-slate-700"></div>
                <div><label class="font-bold block mb-1">Ngày khám mới *</label><input type="date" name="date" id="pr-date" min="<?= date('Y-m-d') ?>" onchange="profLoadReschedSlots()" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Khung giờ dự kiến mới *</label><select name="time" id="pr-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select></div>
                <div id="pr-shift-note" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs"></div>
                <div><label class="font-bold block mb-1">Ghi chú gửi Bác sĩ (tùy chọn)</label><textarea name="notes" id="pr-notes" rows="2" placeholder="VD: Bé mới uống hạ sốt..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu thay đổi</button>
            </form>
        </div>
    </div>

    <div id="prof-cancel-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-rose-700">Hủy Lịch Hẹn</h3>
                <button type="button" data-modal-close="prof-cancel-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-cancel-form" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="pc-id">
                <div id="pc-summary" class="p-3 rounded-2xl bg-rose-50/60 border border-rose-200 space-y-1 text-slate-700"></div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Lý do gợi ý:</label>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach (['Gia đình bận việc đột xuất', 'Bé đã đỡ bệnh', 'Muốn đặt ngày/bác sĩ khác'] as $rs): ?>
                            <button type="button" onclick="document.getElementById('pc-reason').value = this.textContent" class="px-2.5 py-1 rounded-lg bg-dominant-bg hover:bg-rose-50 border border-dominant-border text-[11px] font-semibold cursor-pointer"><?= htmlspecialchars($rs) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div><label class="font-bold block mb-1">Lý do hủy *</label><textarea name="reason" id="pc-reason" rows="2" required placeholder="Nhập lý do hủy lịch..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <div class="flex gap-2">
                    <button type="button" data-modal-close="prof-cancel-modal" class="flex-1 py-3 rounded-2xl border border-dominant-border text-slate-600 font-bold text-xs cursor-pointer">Quay lại</button>
                    <button type="submit" class="flex-1 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer">Xác nhận hủy lịch</button>
                </div>
            </form>
        </div>
    </div>

    <div id="prof-note-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Ghi Chú Cho Bác Sĩ &amp; Lễ Tân</h3>
                <button type="button" data-modal-close="prof-note-modal" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-note-form" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="pn-id">
                <textarea name="notes" id="pn-notes" rows="3" placeholder="Dặn dò thêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent-teal text-white font-bold text-sm">Lưu ghi chú</button>
            </form>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    const _profPastDoctors = <?= json_encode($pastDoctorsByChild ?? [], JSON_UNESCAPED_UNICODE) ?>;
    let _profAcctSchedule = null;
    let _profAcctBaseSchedule = null;
    let _profBookingMode = 'new';
    let _profAddChildFromBooking = true;
    let _profSyncTick = <?= (int)($syncTick ?? 1) ?>;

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

    function kcRefreshProfBookingSummary() {
        const pickedCbs = Array.from(document.querySelectorAll('.prof-book-doc:checked'));
        const lbl = document.getElementById('prof-doctor-btn-label');
        const badge = document.getElementById('prof-doctor-mode-badge');
        const typeInp = document.getElementById('prof-book-type');
        if (typeInp) typeInp.value = pickedCbs.length > 0 ? 'Đích danh BS' : 'Khám thường';
        if (lbl) {
            lbl.textContent = pickedCbs.length > 0
                ? pickedCbs.map(cb => cb.dataset.docName || 'Bác sĩ').join(', ')
                : 'Chọn bác sĩ';
        }
        if (badge) {
            if (pickedCbs.length > 0) {
                badge.textContent = `${pickedCbs.length} BS`;
                badge.className = 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold shrink-0';
            } else {
                badge.textContent = '';
                badge.className = 'hidden';
            }
        }
    }

    function kcToggleProfDoctorPanel(forceOpen = null) {
        const panel = document.getElementById('prof-book-doctors-wrap');
        if (!panel) return;
        const shouldShow = (forceOpen !== null) ? Boolean(forceOpen) : panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !shouldShow);
    }

    function kcClearProfDoctors() {
        document.querySelectorAll('.prof-book-doc').forEach(cb => { cb.checked = false; });
        kcOnProfDoctorsChanged();
    }

    function kcOnProfDoctorsChanged() {
        kcRefreshProfBookingSummary();
        kcSyncAcctSlots();
    }

    function kcSetProfBookingMode(mode) {
        _profBookingMode = (mode === 'reexam') ? 'reexam' : 'new';
        const btnNew = document.getElementById('prof-mode-btn-new');
        const btnRe = document.getElementById('prof-mode-btn-reexam');
        if (btnNew) {
            btnNew.className = 'px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5 '
                + (_profBookingMode === 'new' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        }
        if (btnRe) {
            btnRe.className = 'px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5 '
                + (_profBookingMode === 'reexam' ? 'bg-accent text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        }
        document.getElementById('prof-booking-form')?.classList.toggle('hidden', _profBookingMode === 'reexam');
        document.getElementById('prof-reexam-view')?.classList.toggle('hidden', _profBookingMode !== 'reexam');
        kcRefreshProfBookingSummary();
        if (_profBookingMode === 'new') {
            kcSyncAcctSlots();
        }
    }

    async function kcSyncAcctSlots() {
        const dEl = document.getElementById('prof-book-date');
        const tEl = document.getElementById('prof-book-time');
        const noteEl = document.getElementById('prof-book-shift-note');
        if (!dEl || !tEl || !window.KcBookingFlow) return;
        const docs = Array.from(document.querySelectorAll('.prof-book-doc:checked')).map(cb => cb.value);
        try {
            const sch = await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=slots_schedule',
                date: dEl.value,
                doctors: docs,
            });
            _profAcctSchedule = sch;
            _profAcctBaseSchedule = docs.length === 0
                ? sch
                : await KcBookingFlow.fetchSchedule({
                    endpoint: 'index.php?page=customer&action=slots_schedule',
                    date: dEl.value,
                    doctors: [],
                });
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, '', noteEl);
            kcRenderAcctSeq();
            kcApplyAcctDoctorAvailability();
        } catch (err) { console.error(err); }
    }

    function kcApplyAcctDoctorAvailability() {
        const tEl = document.getElementById('prof-book-time');
        const btn = document.getElementById('prof-btn-toggle-doctors');
        const panel = document.getElementById('prof-book-doctors-wrap');
        const timeVal = tEl?.value || '';
        const validTime = !!timeVal && !KcBookingFlow.isLockedOptionValue(timeVal);
        KcBookingFlow.setDoctorPickerEnabled(btn, validTime);
        if (!validTime) {
            panel?.classList.add('hidden');
            KcBookingFlow.applyDoctorAvailability('.prof-book-doc', null, '');
            kcRefreshProfBookingSummary();
            return;
        }
        const unchecked = KcBookingFlow.applyDoctorAvailability('.prof-book-doc', _profAcctBaseSchedule, timeVal);
        kcRefreshProfBookingSummary();
        if (unchecked) kcSyncAcctSlots();
    }

    function kcRenderAcctSeq() {
        const box = document.getElementById('prof-book-seq-note');
        const tEl = document.getElementById('prof-book-time');
        const docs = Array.from(document.querySelectorAll('.prof-book-doc:checked')).map(cb => cb.value);
        if (!box || !_profAcctSchedule || docs.length < 2 || !tEl?.value) {
            box?.classList.add('hidden');
            return;
        }
        let plan = [];
        for (const sh of (_profAcctSchedule.shifts || [])) {
            const sl = (sh.slots || []).find(s => s.time_start === tEl.value && !s.disabled);
            if (sl && Array.isArray(sl.sequential_plan)) { plan = sl.sequential_plan; break; }
        }
        if (plan.length >= 2) {
            box.innerHTML = '<strong>Lịch khám nối tiếp trong cùng ca:</strong> ' + plan.map((p, i) => `${i + 1}. ${escapeHtml(p.doctor_name)} (${escapeHtml(p.slot_label)})`).join(' → ');
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    function profOpenAddChildModal(fromBooking = false) {
        _profAddChildFromBooking = Boolean(fromBooking);
        const btn = document.getElementById('prof-quick-child-submit-btn');
        if (btn) btn.textContent = fromBooking ? 'Lưu hồ sơ bé' : 'Lưu hồ sơ bé mới';
        openModal('prof-quick-child-modal');
    }

    function profOpenEditChild(c) {
        document.getElementById('pec-id').value = c.id || '';
        document.getElementById('pec-name').value = c.name || '';
        document.getElementById('pec-dob').value = c.dob_iso || '';
        document.getElementById('pec-gender').value = c.gender === 'Nữ' ? 'Nữ' : 'Nam';
        document.getElementById('pec-nid').value = c.national_id || '';
        document.getElementById('pec-notes').value = c.ghi_chu_ho_so || c.fixed_notes || '';
        const vitalsEl = document.getElementById('pec-vitals-readonly');
        if (vitalsEl) {
            const w = c.weight ? `${c.weight} kg` : 'Chưa đo';
            const h = c.height ? `${c.height} cm` : 'Chưa đo';
            vitalsEl.textContent = `${w} · ${h}`;
        }
        openModal('prof-edit-child-modal');
    }

    document.getElementById('prof-edit-child-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=update_child', new FormData(e.target));
            showToast('Thành công', 'Đã cập nhật hồ sơ bé.', 'success');
            setTimeout(() => { window.location.href = 'index.php?page=customer&action=account&tab=children'; }, 550);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });

    async function profDeleteChild(id) {
        if (!confirm('Xác nhận xóa hồ sơ bệnh nhi này? (Chỉ xóa được khi bé chưa từng khám và chưa có lịch hẹn mở)')) return;
        try {
            await kcPost('index.php?page=customer&action=delete_child', { id });
            showToast('Đã xóa', 'Hồ sơ bé đã được xóa.', 'success');
            setTimeout(() => { window.location.href = 'index.php?page=customer&action=account&tab=children'; }, 550);
        } catch (err) { showToast('Không thể xóa', err.message, 'error'); }
    }

    document.addEventListener('DOMContentLoaded', () => {
        kcRefreshProfBookingSummary();
        kcSyncAcctSlots();
    });

    document.getElementById('form-update-account')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=update_account', new FormData(e.target));
            showToast('Đã lưu!', 'Thông tin tài khoản phụ huynh đã được cập nhật.', 'success');
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });

    document.getElementById('form-change-password')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=change_password', new FormData(e.target));
            showToast('Thành công', res.message, 'success');
            e.target.reset();
        } catch (err) { showToast('Lỗi đổi mật khẩu', err.message, 'error'); }
    });

    document.getElementById('prof-quick-child-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=add_child', new FormData(e.target));
            const child = res.child;
            if (!_profAddChildFromBooking) {
                showToast('Đã thêm hồ sơ bé!', 'Đang cập nhật danh sách hồ sơ bé...', 'success');
                setTimeout(() => { window.location.href = 'index.php?page=customer&action=account&tab=children'; }, 550);
                return;
            }
            if (child && child.id) {
                const emptyBox = document.getElementById('prof-book-empty-child');
                const emptyInp = document.getElementById('prof-book-empty-child-inp');
                if (emptyBox) emptyBox.classList.add('hidden');
                if (emptyInp) emptyInp.disabled = true;
                const sel = document.getElementById('prof-book-child');
                if (sel) {
                    sel.classList.remove('hidden');
                    sel.disabled = false;
                    sel.required = true;
                    const opt = document.createElement('option');
                    opt.value = child.id;
                    opt.setAttribute('data-child-name', child.name);
                    opt.textContent = `${child.name} (${child.age || ''})`;
                    opt.selected = true;
                    sel.appendChild(opt);
                }
            }
            closeModal('prof-quick-child-modal');
            e.target.reset();
            showToast('Đã thêm hồ sơ bé!', 'Đã tự động chọn bé vừa thêm.', 'success');
        } catch (err) { showToast('Không thể thêm bé', err.message, 'error'); }
    });

    async function profSubmitBooking(form, confirmReplace = false) {
        const fd = new FormData(form);
        if (confirmReplace) fd.append('confirm_replace', '1');
        const tEl = document.getElementById('prof-book-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            const lockCode = tEl.selectedOptions[0]?.getAttribute('data-lock-code') || '';
            const isEnded = lockCode === 'CA_DA_KET_THUC';
            const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason')
                || (isEnded ? 'Ca khám này đã kết thúc. Vui lòng chọn các ca còn lại hoặc chọn ngày mới.' : 'Bạn không thể đặt lịch khi ca đang diễn ra. Vui lòng chọn các ca còn lại hoặc chọn ngày mới.');
            showToast(isEnded ? 'Ca khám đã kết thúc' : 'Không thể đặt lịch ca đang diễn ra', msg, 'warning');
            return;
        }
        try {
            const res = await kcPost('index.php?page=customer&action=booking_submit', fd);
            if (res.conflict && res.existing) {
                const dateVn = fd.get('booking_date');
                const timeLbl = document.getElementById('prof-book-time')?.selectedOptions[0]?.textContent || fd.get('slot_time');
                KcBookingFlow.showConflictModal(res.existing, dateVn, timeLbl, () => profSubmitBooking(form, true));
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
                window.location.href = 'index.php?page=customer&action=account&tab=appointments';
            });
        } catch (err) { showToast('Không thể đặt lịch', err.message, 'error'); }
    }

    document.getElementById('prof-booking-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        profSubmitBooking(e.target, false);
    });

    async function profLoadReschedSlots(preferred = '') {
        const id = document.getElementById('pr-id').value;
        const date = document.getElementById('pr-date').value;
        const docId = document.getElementById('pr-doc-id').value;
        const tEl = document.getElementById('pr-time');
        const nEl = document.getElementById('pr-shift-note');
        try {
            const sch = await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=slots_schedule',
                date,
                doctors: docId && docId !== '0' ? [docId] : [],
                excludeId: parseInt(id || '0', 10),
            });
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, preferred, nEl);
        } catch (e) {}
    }

    function profOpenResched(a) {
        document.getElementById('pr-id').value = a.db_id;
        document.getElementById('pr-date').value = a.date_iso;
        document.getElementById('pr-doc-id').value = a.doctor_id || '';
        document.getElementById('pr-notes').value = a.customer_note || '';
        document.getElementById('pr-summary').innerHTML = `
            <div><strong>Bệnh nhi:</strong> ${escapeHtml(a.patient)} · <span class="text-secondary font-semibold">${escapeHtml(a.appointment_type)}</span></div>
            <div><strong>Bác sĩ:</strong> ${escapeHtml(a.doctor)}</div>
            <div><strong>Lịch hiện tại:</strong> ${escapeHtml(a.time_range)} ngày ${escapeHtml(a.date)}</div>`;
        openModal('prof-resched-modal');
        profLoadReschedSlots(a.time);
    }

    document.getElementById('prof-resched-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const tEl = document.getElementById('pr-time');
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
            showToast('Thành công', 'Đã đổi ngày/giờ lịch khám.', 'success');
            setTimeout(() => location.reload(), 650);
        } catch (err) { showToast('Không thể đổi lịch', err.message, 'error'); }
    });

    function profOpenNote(id, currentNote) {
        document.getElementById('pn-id').value = id;
        document.getElementById('pn-notes').value = currentNote || '';
        openModal('prof-note-modal');
    }

    document.getElementById('prof-note-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=update_booking_note', new FormData(e.target));
            showToast('Đã lưu ghi chú', res.message, 'success');
            setTimeout(() => location.reload(), 650);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });

    function profOpenCancelModal(a) {
        document.getElementById('pc-id').value = a.db_id;
        document.getElementById('pc-reason').value = '';
        document.getElementById('pc-summary').innerHTML = `
            <div><strong>Bé:</strong> ${escapeHtml(a.patient)} · <span class="font-semibold">${escapeHtml(a.appointment_type)}</span></div>
            <div><strong>Thời gian:</strong> ${escapeHtml(a.time_range)} ngày ${escapeHtml(a.date)}</div>
            <div><strong>Bác sĩ:</strong> ${escapeHtml(a.doctor)}</div>`;
        openModal('prof-cancel-modal');
    }

    document.getElementById('prof-cancel-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=cancel_appointment', new FormData(e.target));
            showToast('Đã hủy lịch', 'Lịch hẹn đã chuyển sang Đã hủy.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });

    function kcOpenCustomerInvoiceDetail(inv) {
        if (!inv) return;
        document.getElementById('prof-inv-det-code').textContent = inv.id || '';
        document.getElementById('prof-inv-det-meta').textContent = `${inv.patient || ''} · Bác sĩ: ${inv.doctor || '—'} · Ngày TT: ${inv.paid_at || inv.date || ''}`;
        const services = Array.isArray(inv.services) ? inv.services : [];
        const meds = Array.isArray(inv.medications) ? inv.medications : [];
        const examPlusSrv = (Number(inv.exam_fee) || 0) + (Number(inv.service_fee) || 0);
        const srvRows = services.map((s, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 2}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(s.name || 'Dịch vụ')}${s.result ? `<span class="block text-[11px] text-slate-500">${escapeHtml(s.result)}</span>` : ''}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(s.price || 0)}</td>
            </tr>`).join('');
        const medRows = meds.length ? meds.map((m, idx) => {
            const qty = Math.max(1, parseInt(m.qty, 10) || 1);
            const linePrice = Number(m.price) || 0;
            const unitPrice = (Number(m.unit_price) > 0) ? Number(m.unit_price) : Math.round(linePrice / qty);
            return `<tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(m.name || '')}${m.selected === false ? ' <span class="text-[10px] text-amber-700 font-semibold">(Không mua tại quầy)</span>' : ''}</td>
                <td class="py-2 px-3 text-center tabular-nums">${qty} ${escapeHtml(m.unit || '')}</td>
                <td class="py-2 px-3 text-right tabular-nums">${formatMoney(unitPrice)}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(linePrice)}</td>
            </tr>`;
        }).join('') : '<tr><td colspan="5" class="py-3 px-3 text-center text-slate-400">Không kê đơn thuốc trong lượt khám này.</td></tr>';

        document.getElementById('prof-inv-det-body').innerHTML = `
            <div class="grid sm:grid-cols-2 gap-2.5 p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-slate-700">
                <div><strong>Bệnh nhi:</strong> ${escapeHtml(inv.patient || '')}</div>
                <div><strong>Bác sĩ:</strong> ${escapeHtml(inv.doctor || '—')}</div>
                <div><strong>Hình thức TT:</strong> ${escapeHtml(inv.payment_method || 'VietQR')}</div>
                <div><strong>Trạng thái:</strong> <span class="text-emerald-700 font-bold">${escapeHtml(inv.status_text || 'Đã thanh toán')}</span></div>
            </div>
            <div class="border border-dominant-border rounded-2xl overflow-hidden">
                <div class="px-4 py-2.5 bg-secondary text-white font-bold flex justify-between">
                    <span>1 · Tiền khám &amp; Dịch vụ đã sử dụng</span>
                    <span class="tabular-nums">${formatMoney(examPlusSrv)}</span>
                </div>
                <table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Hạng mục khám / Dịch vụ</th><th class="py-2 px-3 text-right">Thành tiền</th></tr></thead>
                <tbody>
                    <tr class="border-b border-dominant-border"><td class="py-2 px-3">1</td><td class="py-2 px-3 font-semibold text-secondary">Phí khám lâm sàng</td><td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(inv.exam_fee || 0)}</td></tr>
                    ${srvRows}
                </tbody></table>
            </div>
            <div class="border border-dominant-border rounded-2xl overflow-hidden">
                <div class="px-4 py-2.5 bg-accent text-white font-bold flex justify-between">
                    <span>2 · Đơn thuốc &amp; Giá thuốc</span>
                    <span class="tabular-nums">${formatMoney(inv.med_fee || 0)}</span>
                </div>
                <table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Tên thuốc</th><th class="py-2 px-3 text-center">SL</th><th class="py-2 px-3 text-right">Đơn giá</th><th class="py-2 px-3 text-right">Thành tiền</th></tr></thead>
                <tbody>${medRows}</tbody></table>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-emerald-900">Tổng hóa đơn đã thanh toán</span>
                <strong class="font-display text-lg text-emerald-800 tabular-nums">${formatMoney(inv.total || 0)}</strong>
            </div>
            ${Number(inv.refund_amount) > 0 ? `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">Đã hoàn trả: <strong>${formatMoney(inv.refund_amount)}</strong> — ${escapeHtml(inv.refund_status_text || '')}</div>` : ''}`;
        openModal('prof-invoice-detail-modal');
    }

    function kcOpenMedicalRecordDetail(rec) {
        if (!rec) return;
        document.getElementById('prof-rec-det-code').textContent = rec.id || '';
        document.getElementById('prof-rec-det-meta').textContent = `${rec.child_name || ''} · Ngày khám: ${rec.date || ''} · Buồng: ${rec.room || '—'}`;

        const vitals = rec.vitals || {};
        const tests = Array.isArray(rec.tests) ? rec.tests : [];
        const meds = Array.isArray(rec.medications) ? rec.medications : [];

        const testRows = tests.length ? tests.map((t, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(t.name || '')}</td>
                <td class="py-2 px-3">${escapeHtml(t.result || '')}</td>
                <td class="py-2 px-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${t.status === 'positive' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'}">
                        ${t.status === 'positive' ? 'Bất thường' : 'Bình thường'}
                    </span>
                </td>
            </tr>`).join('') : '<tr><td colspan="4" class="py-3 px-3 text-center text-slate-400">Không có dịch vụ / CLS nào trong lượt khám này.</td></tr>';

        const medRows = meds.length ? meds.map((m, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(m.name || '')}</td>
                <td class="py-2 px-3">${escapeHtml(m.dosage || '')}</td>
                <td class="py-2 px-3">${escapeHtml(m.usage || '')}</td>
                <td class="py-2 px-3 text-right tabular-nums">${escapeHtml(m.qty || '')}</td>
            </tr>`).join('') : '<tr><td colspan="5" class="py-3 px-3 text-center text-slate-400">Không kê đơn thuốc trong lượt khám này.</td></tr>';

        document.getElementById('prof-rec-det-body').innerHTML = `
            <div class="grid sm:grid-cols-2 gap-2.5 p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-slate-700">
                <div><strong>Bệnh nhi:</strong> ${escapeHtml(rec.child_name || '')}</div>
                <div><strong>Bác sĩ khám:</strong> ${escapeHtml(rec.doctor || '—')}</div>
                <div><strong>Chuyên khoa:</strong> ${escapeHtml(rec.specialty || '—')}</div>
                <div><strong>Buồng khám:</strong> ${escapeHtml(rec.room || '—')}</div>
            </div>

            <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200">
                <div class="font-bold text-secondary mb-1.5">Sinh hiệu lúc khám</div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                    <div class="bg-white rounded-xl p-2 border border-dominant-border"><div class="text-[10px] text-slate-500">Cân nặng</div><div class="font-bold text-slate-800">${Number(vitals.weight || 0).toLocaleString('vi-VN')} kg</div></div>
                    <div class="bg-white rounded-xl p-2 border border-dominant-border"><div class="text-[10px] text-slate-500">Chiều cao</div><div class="font-bold text-slate-800">${Number(vitals.height || 0).toLocaleString('vi-VN')} cm</div></div>
                    <div class="bg-white rounded-xl p-2 border border-dominant-border"><div class="text-[10px] text-slate-500">Thân nhiệt</div><div class="font-bold text-slate-800">${Number(vitals.temp || 0).toLocaleString('vi-VN')} °C</div></div>
                    <div class="bg-white rounded-xl p-2 border border-dominant-border"><div class="text-[10px] text-slate-500">SpO2</div><div class="font-bold text-slate-800">${Number(vitals.spo2 || 0)}%</div></div>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2">
                <div><strong class="text-secondary">Triệu chứng:</strong> ${escapeHtml(rec.symptoms || '—')}</div>
                <div><strong class="text-secondary">Chẩn đoán của Bác sĩ:</strong> <span class="font-bold text-slate-900">${escapeHtml(rec.diagnosis || 'Chưa có kết luận')}</span></div>
            </div>

            <div class="border border-dominant-border rounded-2xl overflow-hidden">
                <div class="px-4 py-2.5 bg-secondary text-white font-bold">Dịch vụ / Cận lâm sàng đã sử dụng</div>
                <table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Tên dịch vụ</th><th class="py-2 px-3 text-left">Kết quả</th><th class="py-2 px-3 text-left">Đánh giá</th></tr></thead>
                <tbody>${testRows}</tbody></table>
            </div>

            <div class="border border-dominant-border rounded-2xl overflow-hidden">
                <div class="px-4 py-2.5 bg-accent text-white font-bold">Đơn thuốc được kê</div>
                <table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Tên thuốc</th><th class="py-2 px-3 text-left">Liều dùng</th><th class="py-2 px-3 text-left">Cách dùng</th><th class="py-2 px-3 text-right">SL</th></tr></thead>
                <tbody>${medRows}</tbody></table>
            </div>

            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-1.5">
                <div><strong class="text-emerald-900">Lời dặn của Bác sĩ:</strong> ${escapeHtml(rec.advice || 'Không có lời dặn thêm.')}</div>
                <div><strong class="text-emerald-900">Hẹn tái khám:</strong> ${escapeHtml(rec.re_visit || 'Không hẹn tái khám')}</div>
            </div>`;
        openModal('prof-medrecord-detail-modal');
    }

    async function profPayInvoice(id) {
        try {
            const fd = new FormData();
            fd.append('id', id);
            fd.append('method', 'vietqr');
            await kcPost('index.php?page=customer&action=pay_invoice', fd);
            showToast('Thanh toán thành công!', 'Hóa đơn ' + id + ' đã được thanh toán.', 'success');
            setTimeout(() => { window.location.href = 'index.php?page=customer&action=account&tab=invoices'; }, 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }

    document.getElementById('prof-feedback-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=submit_feedback', new FormData(e.target));
            showToast('Cảm ơn bạn!', 'Đánh giá đã được gửi thành công.', 'success');
            e.target.reset();
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });

    // Đồng bộ 2 chiều real-time an toàn (hiện thanh thông báo nổi, không làm mất dữ liệu đang nhập)
    if (window.KcSyncWatcher) {
        KcSyncWatcher.start({
            endpoint: 'index.php?page=customer&action=sync_state',
            initialTick: _profSyncTick,
            intervalMs: 6000,
            label: 'Trạng thái lịch khám vừa được phòng khám cập nhật',
        });
    }
    </script>
</body>
</html>
