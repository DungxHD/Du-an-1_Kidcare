<?php
$pid = (int)($patient['patient_id'] ?? 1);
$emrIdParam = !empty($patient['emr_id']) ? '&emr_id=' . (int)$patient['emr_id'] : '';
$selectedServices = array_map('intval', (array)($draft['services'] ?? []));
$serviceRooms = (array)($draft['service_rooms'] ?? []);
$clsItems = (array)($draft['cls_items'] ?? []);
$draftSupplies = (array)($draft['supplies'] ?? []);
$pendingAlerts = $_SESSION['doctor_cls_pending_names'][$pid] ?? [];
unset($_SESSION['doctor_cls_pending_names'][$pid]);
$docDefaultRoom = trim((string)($patient['room'] ?? 'PK101')) ?: 'PK101';
$step2Symptoms = $draft['clinical_symptoms'] ?? ($patient['clinical_symptoms'] ?? ($patient['reason'] ?? ''));
$step2Diagnosis = $draft['diagnosis'] ?? ($patient['diagnosis'] ?? '');
$step2DoctorNote = $draft['doctor_note'] ?? ($patient['doctor_note'] ?? '');
$curDoctorDisplay = trim((string)($currentDoctorName ?? ($patient['doctor'] ?? 'Bác sĩ khám')));
?>
<div class="space-y-6">
    <!-- Stepper + AI Scribe Toggle -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold">✓ 1. Hồ sơ &amp; Sinh hiệu</a>
            <span class="text-slate-300">→</span>
            <span class="px-4 py-2 rounded-xl bg-secondary text-white font-bold shadow-sm">2. Khám &amp; Chỉ định CLS</span>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=prescription&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-dominant-bg text-slate-600 font-semibold hover:bg-secondary-light">3. Kê đơn &amp; Kết thúc</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= $pid . $emrIdParam ?>" class="px-3.5 py-2 rounded-xl border border-dominant-border bg-white text-slate-600 hover:text-secondary text-xs font-bold">← Quay lại Bước 1</a>
            <a href="index.php?page=doctor&action=dashboard" class="px-3.5 py-2 rounded-xl border border-dominant-border bg-white text-slate-600 hover:text-secondary text-xs font-bold">Danh sách ca</a>
            <a href="index.php?page=doctor&action=clsQueue" class="px-3.5 py-2 rounded-xl border border-teal-200 bg-teal-50/70 text-accent-teal text-xs font-bold hover:bg-teal-100 flex items-center gap-1.5">
                <i data-lucide="microscope" class="w-4 h-4"></i> Phòng CLS (<?= count(ClinicService::getExternalClsQueue()) ?>)
            </a>
            <button type="button" id="btnAiScribeToggle" class="px-4 py-2 rounded-xl btn-outline-teal text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="mic" class="w-4 h-4"></i> AI Scribe
            </button>
            <a href="index.php?page=doctor&action=releaseRoom" class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs font-bold text-slate-600 hover:bg-slate-100">Giải phóng buồng</a>
        </div>
    </div>

    <!-- Smart 2-Stream Guidance Banner -->
    <div class="bg-sky-50 border border-sky-200 rounded-3xl p-4 text-xs text-sky-900 grid sm:grid-cols-2 gap-3">
        <div class="flex items-start gap-2">
            <span class="px-2 py-0.5 rounded-lg bg-secondary text-white font-bold shrink-0">Tại chỗ (<?= htmlspecialchars($docDefaultRoom) ?>)</span>
            <span>Dịch vụ làm ngay tại buồng khám chỉ cần tích chọn → hệ thống tự ghi nhận hoàn tất &amp; cộng chi phí khi sang Bước 3.</span>
        </div>
        <div class="flex items-start gap-2">
            <span class="px-2 py-0.5 rounded-lg bg-accent text-white font-bold shrink-0">Chuyển phòng (PK202)</span>
            <span>Bấm <strong>Chuyển phòng CLS</strong> để đẩy phiếu sang phòng chức năng. Chưa thể chốt ca nếu còn mục CLS đang chờ kết quả.</span>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="p-4 rounded-2xl text-xs sm:text-sm font-semibold <?= $msg === 'cls_pending' || $msg === 'cls_empty' ? 'bg-red-50 border border-red-200 text-red-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-800' ?>">
            <?= match ($msg) {
                'cls_ordered' => 'Đã phát lệnh chuyển phiếu Cận lâm sàng tới Hàng đợi Phòng chức năng (PK202).',
                'cls_local_saved' => 'Đã lưu dịch vụ thực hiện tại chỗ (tự tính phí cùng vật tư đi kèm).',
                'cls_saved' => 'Đã lưu kết quả Cận lâm sàng. Bác sĩ có thể chuyển sang Bước 3 để kê đơn!',
                'room_updated' => 'Phòng CLS đã trả kết quả về màn hình Bác sĩ.',
                'cls_item_cancelled' => 'Đã hủy mục dịch vụ CLS đang chờ.',
                'cls_empty' => 'Vui lòng chọn ít nhất 1 dịch vụ trước khi bấm Chuyển phòng CLS.',
                'cls_pending' => 'Chưa thể kết thúc ca vì vẫn còn dịch vụ chuyển phòng đang chờ kết quả: ' . htmlspecialchars(implode(', ', $pendingAlerts)),
                default => 'Đã cập nhật hồ sơ khám Bước 2.',
            } ?>
        </div>
    <?php endif; ?>

    <!-- AI Scribe Collapsible Panel -->
    <div id="aiScribePanel" class="d-none bg-white rounded-3xl p-6 border border-teal-200 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-bold text-accent-teal">
                <span id="aiLiveDot" class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                <span id="aiLiveStatusText">Sẵn sàng ghi âm / nhập nội dung khám</span>
                <span id="aiHeaderSummary" class="text-slate-500 font-normal"></span>
            </div>
            <div class="flex gap-2">
                <button type="button" id="btnAiApplyStep2" class="px-3.5 py-1.5 rounded-xl bg-accent-teal text-white text-xs font-bold cursor-pointer">Áp dụng vào Bước 2</button>
                <button type="button" id="btnAiClearTranscript" class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold cursor-pointer">Xóa nháp AI</button>
            </div>
        </div>
        <div id="aiScribeError" class="d-none p-3 rounded-xl bg-red-50 text-red-700 text-xs"></div>
        <div id="aiTranscriptBox" class="w-full min-h-[72px] max-h-36 overflow-y-auto px-4 py-3 rounded-xl border border-dominant-border bg-dominant-bg/40 text-xs text-slate-700 leading-relaxed"></div>
        <input type="text" id="aiQuickNoteInput" placeholder="Hoặc gõ nhanh ghi chú khám lâm sàng để AI gợi ý (VD: Bé sốt, viêm mũi họng cấp, test nhanh cúm, kê Hapacol 150)..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-xs focus:outline-none focus:border-accent-teal">
        <div class="grid sm:grid-cols-3 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-dominant-bg"><strong>Chẩn đoán gợi ý:</strong><div id="aiPrevDiag" class="mt-1 space-y-1"></div></div>
            <div class="p-3 rounded-2xl bg-dominant-bg"><strong>Dịch vụ gợi ý:</strong><div id="aiPrevServices" class="mt-1 space-y-1"></div></div>
            <div class="p-3 rounded-2xl bg-dominant-bg"><strong>Thuốc gợi ý:</strong><div id="aiPrevMeds" class="mt-1 space-y-1"></div></div>
        </div>
        <button type="button" id="btnAiApplyAndNext" class="d-none px-4 py-2 rounded-xl bg-secondary text-white text-xs font-bold">Áp dụng &amp; Sang Bước 3</button>
    </div>

    <!-- Form 3 Top Split: Left = Clinical Notes + Services | Right = Bundled Supplies + Action Buttons -->
    <form id="formExamStep2" method="POST" action="index.php?page=doctor&action=saveExamStep" class="space-y-6">
        <input type="hidden" name="patient_id" value="<?= $pid ?>">
        <input type="hidden" name="next_step" value="prescription">
        <input type="hidden" name="has_services_flag" value="1">
        <input type="hidden" name="has_supplies_flag" value="1">

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column (lg:col-span-7): Clinical Symptoms, Diagnosis, Note, Service Picker -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-5">
                <!-- Triệu chứng lâm sàng (*) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-secondary mb-1.5">
                        1. Triệu chứng lâm sàng <span class="text-red-500">*</span>
                    </label>
                    <textarea name="clinical_symptoms" id="exam-symptoms-input" rows="2" required
                              placeholder="Mô tả triệu chứng thực thể khám được (họng, phổi, tai mũi họng, tiêu hóa...)"
                              class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-xs font-medium focus:outline-none focus:border-secondary"><?= htmlspecialchars($step2Symptoms) ?></textarea>
                </div>

                <!-- Chẩn đoán (*) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-secondary mb-1.5">
                        2. Chẩn đoán (Chuỗi chẩn đoán / ICD-10) <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="diagnosis" id="exam-diagnosis-input" value="<?= htmlspecialchars($step2Diagnosis) ?>" required
                           placeholder="VD: J00 - Viêm mũi họng cấp / Theo dõi Cúm A..."
                           class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm font-semibold focus:outline-none focus:border-secondary">
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <?php foreach (['Viêm mũi họng cấp', 'Viêm tiểu phế quản', 'Sốt siêu vi', 'Viêm tai giữa cấp', 'Rối loạn tiêu hóa cấp'] as $chip): ?>
                            <button type="button" onclick="document.getElementById('exam-diagnosis-input').value='<?= $chip ?>'" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-semibold hover:bg-secondary hover:text-white transition cursor-pointer">+ <?= $chip ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Ghi chú khám (Tùy chọn) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Ghi chú khám <span class="text-slate-400 font-normal">(Tùy chọn — ghi chú chuyên môn)</span>
                    </label>
                    <input type="text" name="doctor_note" value="<?= htmlspecialchars($step2DoctorNote) ?>"
                           placeholder="Nhận định diễn biến hoặc dặn dò chuyển phòng..."
                           class="w-full px-4 py-2 rounded-xl border border-dominant-border text-xs focus:outline-none focus:border-secondary">
                </div>

                <!-- Chỉ định Dịch vụ Kỹ thuật & Cận lâm sàng -->
                <div class="pt-4 border-t border-dominant-border space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-secondary">
                            Dịch vụ / Chỉ định CLS <span class="text-slate-400 font-normal normal-case">(Tùy chọn — tìm không dấu)</span>
                        </label>
                        <input type="search" oninput="kcFilterCatalog(this.value, '.srv-item-row')" placeholder="Tìm không dấu VD: cum a, huyet do..." class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs w-52 focus:outline-none focus:border-secondary">
                    </div>
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        <?php foreach ($services as $s):
                            $sid = (int)$s['id'];
                            $checked = in_array($sid, $selectedServices, true);
                            $curRoom = $serviceRooms[$sid] ?? $s['room'] ?? 'Tại chỗ';
                            $bundled = $s['bundled_supplies'] ?? [];
                        ?>
                            <div class="srv-item-row p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-2 text-xs"
                                 data-name="<?= htmlspecialchars(mb_strtolower($s['name'] . ' ' . ($s['category'] ?? ''), 'UTF-8')) ?>">
                                <label class="flex items-start gap-2.5 cursor-pointer flex-1 min-w-[200px]">
                                    <input type="checkbox" name="services[]" value="<?= $sid ?>"
                                           <?= $checked ? 'checked' : '' ?>
                                           data-price="<?= (float)$s['price'] ?>"
                                           data-bundled='<?= htmlspecialchars(json_encode($bundled, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'
                                           onchange="kcOnServiceToggle(this)"
                                           class="srv-check mt-0.5 w-4 h-4 accent-secondary rounded">
                                    <div>
                                        <div class="font-bold text-slate-800"><?= htmlspecialchars($s['name']) ?></div>
                                        <div class="text-[11px] text-slate-500"><?= htmlspecialchars($s['category']) ?> · <strong class="text-accent"><?= formatMoney($s['price']) ?></strong></div>
                                        <?php if (!empty($bundled)): ?>
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($bundled as $b): ?>
                                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold <?= !empty($b['mandatory']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-secondary border border-sky-200' ?>">
                                                        <?= !empty($b['mandatory']) ? 'Bắt buộc kèm' : 'Gợi ý kèm' ?>: <?= htmlspecialchars($b['name']) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </label>
                                <select name="service_rooms[<?= $sid ?>]" class="px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white text-[11px] font-semibold">
                                    <option value="Tại chỗ (<?= htmlspecialchars($docDefaultRoom) ?>)" <?= str_contains($curRoom, 'Tại chỗ') ? 'selected' : '' ?>>Tại chỗ (<?= htmlspecialchars($docDefaultRoom) ?>)</option>
                                    <?php foreach ($rooms as $rm): ?>
                                        <option value="<?= htmlspecialchars($rm['name']) ?>" <?= ($curRoom === $rm['name'] || $curRoom === $rm['code']) ? 'selected' : '' ?>><?= htmlspecialchars($rm['code']) ?> — <?= htmlspecialchars($rm['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column (lg:col-span-5): 3. Vật tư Y tế Tiêu hao + Totals + Step 2 Actions -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dominant-border">
                    <label class="text-xs font-bold uppercase tracking-wider text-secondary">
                        3. Vật tư Y tế Tiêu hao (Gắn kèm Dịch vụ)
                    </label>
                    <span class="text-[10px] font-semibold text-slate-500">Tự khóa mục bắt buộc</span>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-1 gap-2.5 max-h-[390px] overflow-y-auto pr-1">
                    <?php foreach ($supplies as $sp):
                        $spId = (int)$sp['id'];
                        $spSel = isset($draftSupplies[$spId]);
                        $spQty = is_array($draftSupplies[$spId] ?? null) ? (int)$draftSupplies[$spId]['qty'] : (int)($draftSupplies[$spId] ?? 1);
                        $spStock = (int)($sp['stock'] ?? 0);
                    ?>
                        <div id="sup-row-<?= $spId ?>" class="sup-row p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-2 text-xs transition">
                            <label class="flex items-start gap-2 cursor-pointer min-w-0 flex-1">
                                <input type="checkbox" name="supplies[<?= $spId ?>][selected]" value="1"
                                       id="sup-chk-<?= $spId ?>"
                                       data-sup-id="<?= $spId ?>"
                                       data-price="<?= (float)$sp['price'] ?>"
                                       <?= $spSel ? 'checked' : '' ?>
                                       onchange="kcRecalcStep2Totals()"
                                       class="sup-chk mt-0.5 w-4 h-4 accent-secondary rounded">
                                <input type="hidden" id="sup-force-<?= $spId ?>" name="" value="1">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate" title="<?= htmlspecialchars($sp['name']) ?>"><?= htmlspecialchars($sp['name']) ?></div>
                                    <div class="text-[11px] <?= $spStock <= 0 ? 'text-rose-600 font-bold' : 'text-slate-500' ?>">
                                        <?= formatMoney($sp['price']) ?> · Kho: <strong><?= $spStock ?></strong><?= $spStock <= 0 ? ' (Hết tồn!)' : '' ?>
                                    </div>
                                    <span id="sup-badge-<?= $spId ?>" class="hidden inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold"></span>
                                </div>
                            </label>
                            <input type="number" id="sup-qty-<?= $spId ?>" name="supplies[<?= $spId ?>][qty]" min="1" value="<?= max(1, $spQty) ?>"
                                   onchange="kcRecalcStep2Totals()" oninput="kcRecalcStep2Totals()"
                                   class="w-14 px-2 py-1 rounded-lg border border-dominant-border text-center bg-white font-bold shrink-0">
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Live Cost Preview Strip -->
                <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1 text-xs">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Dịch vụ CLS/Thủ thuật: <strong id="step2-srv-sum" class="text-secondary">0 đ</strong></span>
                        <span>Vật tư đi kèm: <strong id="step2-sup-sum" class="text-accent-teal">0 đ</strong></span>
                    </div>
                    <div class="font-display font-extrabold text-sm text-accent text-right pt-1 border-t border-dominant-border/60">
                        Tổng cộng Bước 2: <span id="step2-total-sum">0 đ</span>
                    </div>
                </div>

                <!-- Step 2 Action Buttons -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                    <button type="submit" formaction="index.php?page=doctor&action=orderServices" formnovalidate
                            class="py-2.5 px-3 rounded-2xl border border-secondary text-secondary hover:bg-secondary-light font-bold text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i> Chuyển phòng CLS
                    </button>
                    <button type="button" onclick="kcOpenReferModal()"
                            class="py-2.5 px-3 rounded-2xl border border-indigo-200 bg-indigo-50/70 text-indigo-700 hover:bg-indigo-100 font-bold text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i data-lucide="user-plus" class="w-3.5 h-3.5"></i> Chuyển tiếp BS
                    </button>
                    <button type="submit"
                            class="sm:col-span-2 py-3.5 px-4 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-xs sm:text-sm shadow-lg shadow-orange-500/20 transition cursor-pointer flex items-center justify-center gap-2">
                        Sang Bước 3 <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Bottom Full-Width Card: Theo Dõi Kết Quả Cận Lâm Sàng (Moved below per layout requirement) -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dominant-border">
            <div class="flex items-center gap-2">
                <i data-lucide="microscope" class="w-5 h-5 text-accent"></i>
                <h3 class="font-display font-bold text-base text-secondary">Theo Dõi Kết Quả Cận Lâm Sàng</h3>
                <span class="px-2.5 py-0.5 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-bold text-slate-600"><?= count($clsItems) ?> mục</span>
            </div>
            <?php if (!empty($clsItems)): ?>
                <a href="index.php?page=doctor&action=clsQueue" class="px-3.5 py-1.5 rounded-xl bg-teal-50 border border-teal-200 text-accent-teal text-xs font-bold hover:bg-teal-100 transition flex items-center gap-1.5">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Mở Hàng đợi Phòng CLS (PK202)
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($clsItems)): ?>
            <p class="text-xs text-slate-400">Chưa có dịch vụ CLS nào được chỉ định hoặc lưu từ Bước 2.</p>
        <?php else: ?>
            <form method="POST" action="index.php?page=doctor&action=saveClsResult" class="space-y-4 text-xs">
                <input type="hidden" name="patient_id" value="<?= $pid ?>">
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php
                    $srvMap = [];
                    foreach ($services as $s) $srvMap[(int)$s['id']] = $s;
                    foreach ($clsItems as $sid => $item):
                        $sName = $srvMap[(int)$sid]['name'] ?? ('Dịch vụ #' . $sid);
                        $isDone = ($item['status'] ?? '') === 'done';
                    ?>
                        <div class="p-4 rounded-2xl border <?= $isDone ? 'bg-emerald-50/50 border-emerald-200' : 'bg-amber-50/50 border-amber-200' ?> space-y-2.5 flex flex-col justify-between">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($sName) ?></div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Buồng: <?= htmlspecialchars($item['room'] ?? 'PK202') ?></div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= $isDone ? 'Đã có KQ' : 'Chờ thực hiện' ?>
                                    </span>
                                    <?php if (!$isDone): ?>
                                        <a href="index.php?page=doctor&action=cancelClsItem&patient_id=<?= $pid ?>&srv_id=<?= (int)$sid ?>"
                                           class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-700 font-bold text-[10px] hover:bg-rose-200 transition">Hủy CLS</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <input type="text" name="cls_results[<?= (int)$sid ?>]" value="<?= htmlspecialchars($item['result'] ?? '') ?>" placeholder="Kết quả xét nghiệm / thủ thuật..." class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs">
                                <input type="text" name="cls_notes[<?= (int)$sid ?>]" value="<?= htmlspecialchars($item['note'] ?? '') ?>" placeholder="Ghi chú / tệp đính kèm (tùy chọn)..." class="w-full px-3 py-1.5 rounded-xl border border-dominant-border bg-white/80 text-[11px] text-slate-600">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold text-xs transition cursor-pointer">
                        Lưu Kết Quả CLS Vào Hồ Sơ
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Form 5 Modal: Chuyển tiếp Bác sĩ / Chuyên khoa khác -->
<div id="modal-refer-doctor" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 border border-dominant-border shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-dominant-border">
            <div>
                <h3 class="font-display font-extrabold text-base text-secondary flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-5 h-5 text-indigo-600"></i> Form 5: Chuyển Tiếp Bác Sĩ / Chuyên Khoa Khác
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Mở thêm bệnh án chung nhóm để bác sĩ mới khám tiếp và xem đầy đủ dịch vụ đã thực hiện.</p>
            </div>
            <button type="button" onclick="kcCloseReferModal()" class="w-8 h-8 rounded-xl bg-dominant-bg text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div id="refer-modal-alert" class="hidden p-3 rounded-2xl text-xs font-semibold"></div>

        <form id="formReferDoctor" onsubmit="return kcSubmitReferDoctor(event)" class="space-y-4 text-xs">
            <input type="hidden" name="patient_id" value="<?= $pid ?>">

            <div>
                <label class="font-bold block mb-1 text-slate-700">Bác sĩ hiện tại <span class="text-[10px] font-semibold text-slate-400">[Tự động · Khóa]</span></label>
                <input type="text" readonly value="<?= htmlspecialchars($curDoctorDisplay . ' (' . $docDefaultRoom . ')') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-600 font-bold cursor-not-allowed">
            </div>

            <div>
                <label class="font-bold block mb-1 text-slate-700">Bác sĩ nhận <span class="text-red-500">*</span> <span class="text-[11px] font-normal text-slate-500">(Chỉ hiển thị BS đang Sẵn sàng, chặn BS nghỉ ca)</span></label>
                <select id="refer-doctor-select" name="doctor" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border bg-white font-semibold text-xs">
                    <?php if (empty($availableDoctors)): ?>
                        <option value="">Hiện không còn Bác sĩ khác đang Sẵn sàng</option>
                    <?php else: ?>
                        <option value="">-- Chọn Bác sĩ / Chuyên khoa tiếp nhận --</option>
                        <?php foreach ($availableDoctors as $ad): ?>
                            <option value="<?= htmlspecialchars($ad['name']) ?>">
                                <?= htmlspecialchars($ad['name']) ?> — <?= htmlspecialchars($ad['specialty']) ?> (<?= htmlspecialchars($ad['current_room']) ?> · Sẵn sàng)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-bold text-slate-700">Lý do &amp; Tóm tắt đã khám <span class="text-red-500">*</span></label>
                    <button type="button" onclick="kcPrefillReferSummary()" class="text-[11px] font-bold text-secondary hover:underline cursor-pointer">+ Điền từ Bước 2</button>
                </div>
                <textarea id="refer-reason-input" name="reason" rows="3" required placeholder="Tóm tắt tình trạng bé, kết quả khám sơ bộ và lý do chuyển chuyên khoa..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-dominant-border">
                <button type="button" onclick="kcCloseReferModal()" class="px-4 py-2.5 rounded-xl border border-dominant-border text-slate-600 font-bold hover:bg-dominant-bg cursor-pointer">Hủy</button>
                <button type="submit" id="btnReferConfirm" <?= empty($availableDoctors) ? 'disabled' : '' ?>
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold transition cursor-pointer flex items-center gap-1.5">
                    <i data-lucide="check" class="w-4 h-4"></i> Xác nhận
                </button>
            </div>
        </form>
    </div>
</div>

<script src="public/js/fuzzy_search.js"></script>
<script src="public/js/ai_scribe.js"></script>
<script>
function kcNormVi(str) {
    return (str || '').toString().toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd').trim();
}

function kcFilterCatalog(q, sel) {
    const n = kcNormVi(q);
    document.querySelectorAll(sel).forEach(el => {
        const hay = kcNormVi(el.dataset.name || '');
        el.classList.toggle('hidden', n !== '' && !hay.includes(n));
    });
}

function kcSyncBundledSupplies(autoCheckSuggested = false) {
    const mandatoryReq = {};
    const suggestedReq = {};
    document.querySelectorAll('.srv-check:checked').forEach(chk => {
        let bundled = [];
        try { bundled = JSON.parse(chk.dataset.bundled || '[]'); } catch (e) { bundled = []; }
        bundled.forEach(b => {
            const spId = Number(b.supply_id);
            const qty = Math.max(1, Number(b.qty || 1));
            if (b.mandatory) {
                mandatoryReq[spId] = Math.max(mandatoryReq[spId] || 0, qty);
            } else {
                suggestedReq[spId] = Math.max(suggestedReq[spId] || 0, qty);
            }
        });
    });

    document.querySelectorAll('.sup-chk').forEach(spChk => {
        const spId = Number(spChk.dataset.supId);
        const row = document.getElementById('sup-row-' + spId);
        const qtyEl = document.getElementById('sup-qty-' + spId);
        const badge = document.getElementById('sup-badge-' + spId);
        const forceInput = document.getElementById('sup-force-' + spId);

        if (mandatoryReq[spId]) {
            spChk.checked = true;
            spChk.disabled = true;
            if (forceInput) forceInput.name = `supplies[${spId}][selected]`;
            if (qtyEl) {
                qtyEl.min = mandatoryReq[spId];
                if (Number(qtyEl.value || 0) < mandatoryReq[spId]) qtyEl.value = mandatoryReq[spId];
            }
            if (row) {
                row.classList.add('border-emerald-300', 'bg-emerald-50/50');
                row.classList.remove('border-sky-300', 'bg-sky-50/40');
            }
            if (badge) {
                badge.textContent = 'Bắt buộc theo dịch vụ';
                badge.className = 'inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700';
            }
        } else {
            spChk.disabled = false;
            if (forceInput) forceInput.name = '';
            if (qtyEl) qtyEl.min = 1;
            if (suggestedReq[spId]) {
                if (autoCheckSuggested && !spChk.dataset.userTouched) {
                    spChk.checked = true;
                }
                if (row) {
                    row.classList.add('border-sky-300', 'bg-sky-50/40');
                    row.classList.remove('border-emerald-300', 'bg-emerald-50/50');
                }
                if (badge) {
                    badge.textContent = 'Gợi ý kèm dịch vụ';
                    badge.className = 'inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-secondary';
                }
            } else {
                if (row) row.classList.remove('border-emerald-300', 'bg-emerald-50/50', 'border-sky-300', 'bg-sky-50/40');
                if (badge) badge.className = 'hidden';
            }
        }
    });
    kcRecalcStep2Totals();
}

function kcOnServiceToggle(srvChk) {
    if (srvChk && srvChk.checked) {
        let bundled = [];
        try { bundled = JSON.parse(srvChk.dataset.bundled || '[]'); } catch (e) { bundled = []; }
        bundled.forEach(b => {
            if (!b.mandatory) {
                const spChk = document.getElementById('sup-chk-' + Number(b.supply_id));
                if (spChk && !spChk.dataset.userTouched) {
                    spChk.checked = true;
                }
            }
        });
    }
    kcSyncBundledSupplies(false);
}

function kcRecalcStep2Totals() {
    let srvSum = 0;
    document.querySelectorAll('.srv-check:checked').forEach(c => {
        srvSum += Number(c.dataset.price || 0);
    });
    let supSum = 0;
    document.querySelectorAll('.sup-chk').forEach(c => {
        if (c.checked) {
            const qty = Math.max(1, Number(document.getElementById('sup-qty-' + c.dataset.supId)?.value || 1));
            supSum += Number(c.dataset.price || 0) * qty;
        }
    });
    document.getElementById('step2-srv-sum').textContent = formatMoney(srvSum);
    document.getElementById('step2-sup-sum').textContent = formatMoney(supSum);
    document.getElementById('step2-total-sum').textContent = formatMoney(srvSum + supSum);
}

function kcOpenReferModal() {
    const m = document.getElementById('modal-refer-doctor');
    const al = document.getElementById('refer-modal-alert');
    if (al) al.classList.add('hidden');
    if (m) m.classList.remove('hidden');
}

function kcCloseReferModal() {
    const m = document.getElementById('modal-refer-doctor');
    if (m) m.classList.add('hidden');
}

function kcPrefillReferSummary() {
    const sym = document.getElementById('exam-symptoms-input')?.value?.trim() || '';
    const diag = document.getElementById('exam-diagnosis-input')?.value?.trim() || '';
    const parts = [];
    if (sym) parts.push('Triệu chứng: ' + sym);
    if (diag) parts.push('Chẩn đoán sơ bộ: ' + diag);
    const box = document.getElementById('refer-reason-input');
    if (box && parts.length) {
        box.value = parts.join(' | ');
    }
}

async function kcSubmitReferDoctor(e) {
    e.preventDefault();
    const form = document.getElementById('formReferDoctor');
    const alertBox = document.getElementById('refer-modal-alert');
    const btn = document.getElementById('btnReferConfirm');
    const docSel = document.getElementById('refer-doctor-select');
    const reasonEl = document.getElementById('refer-reason-input');
    if (!docSel?.value || !reasonEl?.value.trim()) {
        if (alertBox) {
            alertBox.className = 'p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-700';
            alertBox.textContent = 'Vui lòng chọn Bác sĩ nhận và nhập lý do + tóm tắt đã khám.';
            alertBox.classList.remove('hidden');
        }
        return false;
    }

    if (btn) btn.disabled = true;
    try {
        const res = await fetch('index.php?page=doctor&action=referToDoctor', {
            method: 'POST',
            body: new FormData(form),
        });
        const data = await res.json();
        if (data.success) {
            if (alertBox) {
                alertBox.className = 'p-3 rounded-2xl text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-700';
                alertBox.textContent = data.message || 'Đã chuyển tiếp bác sĩ thành công.';
                alertBox.classList.remove('hidden');
            }
            if (typeof showToast === 'function') {
                showToast('Chuyển tiếp thành công', data.message || '', 'success');
            }
            setTimeout(() => kcCloseReferModal(), 900);
        } else {
            if (alertBox) {
                alertBox.className = 'p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-700';
                alertBox.textContent = data.message || 'Không thể chuyển tiếp bác sĩ.';
                alertBox.classList.remove('hidden');
            }
        }
    } catch (err) {
        if (alertBox) {
            alertBox.className = 'p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-700';
            alertBox.textContent = 'Lỗi kết nối máy chủ khi chuyển tiếp.';
            alertBox.classList.remove('hidden');
        }
    } finally {
        if (btn) btn.disabled = false;
    }
    return false;
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.sup-chk').forEach(c => {
        c.addEventListener('change', () => { c.dataset.userTouched = '1'; });
    });
    kcSyncBundledSupplies(false);

    const servicesData = <?= json_encode(array_values(array_map(fn($s) => ['id' => (int)$s['id'], 'name' => $s['name']], $services)), JSON_UNESCAPED_UNICODE) ?>;
    const medsData = <?= json_encode(array_values(array_map(fn($m) => ['id' => (int)$m['id'], 'name' => $m['name'], 'active_ingredient' => $m['active_ingredient'] ?? ''], $medications ?? [])), JSON_UNESCAPED_UNICODE) ?>;
    if (window.KidCareAiScribe) {
        KidCareAiScribe.init({
            step: 2,
            patientId: <?= $pid ?>,
            services: servicesData,
            medications: medsData,
            onApplyStep2: function (st) {
                if (st.diagnoses && st.diagnoses.length) {
                    const inp = document.getElementById('exam-diagnosis-input');
                    if (inp) inp.value = st.diagnoses.join('; ');
                }
                if (st.serviceIds && st.serviceIds.length) {
                    st.serviceIds.forEach(sid => {
                        const cb = document.querySelector('#formExamStep2 input[name="services[]"][value="' + sid + '"]');
                        if (cb) { cb.checked = true; kcOnServiceToggle(cb); }
                    });
                }
                showToast('AI Scribe', 'Đã áp dụng gợi ý chẩn đoán, dịch vụ & vật tư kèm vào Bước 2.', 'success');
            }
        });
        const quickNote = document.getElementById('aiQuickNoteInput');
        if (quickNote) {
            quickNote.addEventListener('input', function () {
                const st = KidCareAiScribe.getState();
                st.transcript = this.value;
                KidCareAiScribe.extractFromText(this.value);
                const prevDiag = document.getElementById('aiPrevDiag');
                const prevSrv = document.getElementById('aiPrevServices');
                const prevMed = document.getElementById('aiPrevMeds');
                if (prevDiag) prevDiag.innerHTML = st.diagnoses.map(d => '<span class="inline-block px-2 py-0.5 rounded bg-white border border-dominant-border mr-1">' + escapeHtml(d) + '</span>').join('') || '<span class="text-slate-400">Chưa có</span>';
                if (prevSrv) prevSrv.innerHTML = st.serviceIds.map(id => { const f = servicesData.find(x => x.id === Number(id)); return f ? '<span class="inline-block px-2 py-0.5 rounded bg-white border border-dominant-border mr-1">' + escapeHtml(f.name) + '</span>' : ''; }).join('') || '<span class="text-slate-400">Chưa có</span>';
                if (prevMed) prevMed.innerHTML = st.medIds.map(id => { const f = medsData.find(x => x.id === Number(id)); return f ? '<span class="inline-block px-2 py-0.5 rounded bg-white border border-dominant-border mr-1">' + escapeHtml(f.name) + '</span>' : ''; }).join('') || '<span class="text-slate-400">Chưa có</span>';
                document.getElementById('aiTranscriptBox').textContent = this.value || 'Đang chờ nhập nội dung...';
            });
        }
    }
});
</script>
