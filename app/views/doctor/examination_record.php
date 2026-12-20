<?php
$pid = (int)($patient['patient_id'] ?? 1);
$emrIdParam = !empty($patient['emr_id']) ? '&emr_id=' . (int)$patient['emr_id'] : '';
$selectedServices = array_map('intval', (array)($draft['services'] ?? []));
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
        <?php if (empty($isLocked)): ?>
            <div class="flex items-center gap-3">
                <span id="step2AutosaveStatus" class="text-[11px] font-semibold text-slate-400"></span>
                <button type="button" <?= ClinicService::permLockAttr('doc_exam', 'Chuyển bác sĩ khám') ?> onclick="kcOpenTransferModal()"
                    title="Chuyển hẳn bé sang bác sĩ khác phụ trách, tiền khám tính cho bác sĩ tiếp nhận"
                    class="px-4 py-2 rounded-xl border border-indigo-200 bg-indigo-50/70 text-indigo-700 hover:bg-indigo-100 font-bold text-xs transition cursor-pointer flex items-center gap-1.5">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i> Chuyển bác sĩ
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($msg) || !empty($err)): ?>
        <div class="p-4 rounded-2xl text-xs sm:text-sm font-semibold <?= (!empty($err) || $msg === 'cls_pending' || $msg === 'cls_empty') ? 'bg-red-50 border border-red-200 text-red-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-800' ?>">
            <?= match ($err ?: $msg) {
                'incomplete_exam' => 'Chưa thể kết thúc ca: Vui lòng nhập đầy đủ Triệu chứng lâm sàng và Chẩn đoán (ICD-10) tại Bước 2 và bấm Lưu trước khi kê đơn kết thúc.',
                'cls_ordered' => 'Đã chuyển phiếu chỉ định Cận lâm sàng đến Phòng chức năng.',
                'cls_local_saved' => 'Đã lưu dịch vụ thực hiện tại chỗ.',
                'cls_saved' => 'Đã lưu kết quả Cận lâm sàng.',
                'room_updated' => 'Phòng CLS đã trả kết quả về màn hình Bác sĩ.',
                'cls_item_cancelled' => 'Đã hủy mục dịch vụ CLS đang chờ.',
                'cls_empty' => 'Vui lòng chọn ít nhất 1 dịch vụ trước khi bấm Chuyển phòng CLS.',
                'cls_pending' => 'Chưa thể kết thúc ca vì vẫn còn dịch vụ CLS/thủ thuật chưa khám xong (chưa xác nhận người thực hiện hoặc chưa có kết quả): ' . htmlspecialchars(implode(', ', $pendingAlerts)),
                default => 'Đã cập nhật hồ sơ khám.',
            } ?>
        </div>
    <?php endif; ?>

    <!-- Form 3 Top Split: Left = Clinical Notes + Services | Right = Bundled Supplies + Action Buttons -->
    <form id="formExamStep2" method="POST" action="index.php?page=doctor&action=saveExamStep" class="space-y-6">
        <?= csrf_field() ?>
        <input type="hidden" name="patient_id" value="<?= $pid ?>">
        <input type="hidden" name="next_step" value="prescription">
        <input type="hidden" name="has_services_flag" value="1">
        <input type="hidden" name="has_supplies_flag" value="1">

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column (lg:col-span-7): Clinical Symptoms, Diagnosis, Note, Supplies -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-5">
                <!-- Triệu chứng lâm sàng (*) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-secondary mb-1.5">
                        1. Triệu chứng lâm sàng <span class="text-red-500">*</span>
                    </label>
                    <textarea name="clinical_symptoms" id="exam-symptoms-input" rows="2" required
                              placeholder="Mô tả triệu chứng thực thể khám được (họng, phổi, tai mũi họng, tiêu hóa...)"
                              class="kc-autogrow w-full px-4 py-2.5 rounded-xl border border-dominant-border text-xs font-medium resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($step2Symptoms) ?></textarea>
                </div>

                <!-- Chẩn đoán (*) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-secondary">
                            2. Chẩn đoán (ICD-10) <span class="text-red-500">*</span>
                        </label>
                        <button type="button" id="btnAiScribeToggle" class="px-3 py-1.5 rounded-xl btn-outline-teal text-[11px] font-bold flex items-center gap-1.5 cursor-pointer shrink-0">
                            <i data-lucide="mic" class="w-3.5 h-3.5"></i> Ghi âm hỗ trợ khám
                        </button>
                    </div>
                    <textarea name="diagnosis" id="exam-diagnosis-input" required rows="1"
                              placeholder="VD: J00 - Viêm mũi họng cấp / Theo dõi Cúm A..."
                              class="kc-autogrow w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm font-semibold resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($step2Diagnosis) ?></textarea>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <?php foreach (['Viêm mũi họng cấp', 'Viêm tiểu phế quản', 'Sốt siêu vi', 'Viêm tai giữa cấp', 'Rối loạn tiêu hóa cấp'] as $chip): ?>
                            <button type="button" onclick="kcAppendDiagnosisChip('<?= $chip ?>')" class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-[11px] font-semibold hover:bg-secondary hover:text-white transition cursor-pointer">+ <?= $chip ?></button>
                        <?php endforeach; ?>
                    </div>

                    <!-- AI Scribe Collapsible Panel -->
                    <div id="aiScribePanel" class="d-none mt-3 bg-dominant-bg/40 rounded-2xl p-4 border border-teal-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-accent-teal">
                                <span id="aiLiveDot" class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span id="aiLiveStatusText">Sẵn sàng ghi âm / nhập nội dung khám</span>
                                <span id="aiHeaderSummary" class="text-slate-500 font-normal"></span>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" id="btnAiApplyStep2" class="px-3.5 py-1.5 rounded-xl bg-accent-teal text-white text-xs font-bold cursor-pointer">Lưu</button>
                                <button type="button" id="btnAiClearTranscript" class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold cursor-pointer">Xóa nháp</button>
                            </div>
                        </div>
                        <div id="aiScribeError" class="d-none p-3 rounded-xl bg-red-50 text-red-700 text-xs"></div>
                        <div id="aiTranscriptBox" class="w-full min-h-[72px] max-h-36 overflow-y-auto px-4 py-3 rounded-xl border border-dominant-border bg-white text-xs text-slate-700 leading-relaxed"></div>
                        <input type="text" id="aiQuickNoteInput" placeholder="Hoặc nhập nhanh ghi chú khám để gợi ý chẩn đoán, dịch vụ và thuốc..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-xs focus:outline-none focus:border-accent-teal">
                        <div class="grid sm:grid-cols-3 gap-3 text-xs">
                            <div class="p-3 rounded-2xl bg-white"><strong>Chẩn đoán gợi ý:</strong><div id="aiPrevDiag" class="mt-1 space-y-1"></div></div>
                            <div class="p-3 rounded-2xl bg-white"><strong>Dịch vụ gợi ý:</strong><div id="aiPrevServices" class="mt-1 space-y-1"></div></div>
                            <div class="p-3 rounded-2xl bg-white"><strong>Thuốc gợi ý:</strong><div id="aiPrevMeds" class="mt-1 space-y-1"></div></div>
                        </div>
                        <button type="button" id="btnAiApplyAndNext" class="d-none px-4 py-2 rounded-xl bg-secondary text-white text-xs font-bold">Áp dụng &amp; Sang Bước 3</button>
                    </div>
                </div>

                <!-- Ghi chú khám (Tùy chọn) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Ghi chú khám <span class="text-slate-400 font-normal">(Tùy chọn — ghi chú chuyên môn)</span>
                    </label>
                    <textarea name="doctor_note" id="exam-doctor-note-input" rows="1"
                              placeholder="Nhận định diễn biến hoặc dặn dò chuyển phòng..."
                              class="kc-autogrow w-full px-4 py-2 rounded-xl border border-dominant-border text-xs resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($step2DoctorNote) ?></textarea>
                </div>

                <!-- Vật tư Y tế Tiêu hao -->
                <div class="pt-4 border-t border-dominant-border space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-secondary">
                            Vật tư Y tế Tiêu hao (Gắn kèm Dịch vụ)
                        </label>
                        <span class="text-[10px] font-semibold text-slate-500">Mục bắt buộc tự chọn theo dịch vụ</span>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-2.5 max-h-72 overflow-y-auto pr-1">
                        <?php foreach ($supplies as $sp):
                            $spId = (int)$sp['id'];
                            $spQty = is_array($draftSupplies[$spId] ?? null) ? (int)$draftSupplies[$spId]['qty'] : (int)($draftSupplies[$spId] ?? 0);
                            $spStock = (int)($sp['stock'] ?? 0);
                        ?>
                            <div id="sup-row-<?= $spId ?>" class="sup-row p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-2 text-xs transition">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-slate-800 truncate" title="<?= htmlspecialchars($sp['name']) ?>"><?= htmlspecialchars($sp['name']) ?></div>
                                    <div class="text-[11px] <?= $spStock <= 0 ? 'text-rose-600 font-bold' : 'text-slate-500' ?>">
                                        Miễn phí kèm dịch vụ · Kho: <strong><?= $spStock ?></strong><?= $spStock <= 0 ? ' (Hết tồn!)' : '' ?>
                                    </div>
                                    <span id="sup-badge-<?= $spId ?>" class="hidden inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold"></span>
                                </div>
                                <input type="number" id="sup-qty-<?= $spId ?>" name="supplies[<?= $spId ?>][qty]" min="0" value="<?= max(0, $spQty) ?>"
                                       data-sup-id="<?= $spId ?>" data-price="<?= (float)$sp['price'] ?>"
                                       onchange="kcOnSupplyQtyInput(<?= $spId ?>)" oninput="kcOnSupplyQtyInput(<?= $spId ?>)"
                                       class="sup-qty-input w-14 px-2 py-1 rounded-lg border border-dominant-border text-center bg-white font-bold shrink-0">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column (lg:col-span-5): Dịch vụ/Chỉ định CLS + Totals + Step 2 Actions -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dominant-border">
                    <label class="text-xs font-bold uppercase tracking-wider text-secondary">
                        Dịch vụ / Chỉ định CLS <span class="text-slate-400 font-normal normal-case">(Tùy chọn)</span>
                    </label>
                    <input type="search" oninput="kcFilterCatalog(this.value, '.srv-item-row')" placeholder="Tìm dịch vụ, xét nghiệm..." class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs w-40 focus:outline-none focus:border-secondary">
                </div>

                <div class="space-y-2 max-h-[390px] overflow-y-auto pr-1">
                    <?php foreach ($services as $s):
                        $sid = (int)$s['id'];
                        $checked = in_array($sid, $selectedServices, true);
                        $bundled = $s['bundled_supplies'] ?? [];
                    ?>
                        <div class="srv-item-row p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-2 text-xs"
                             data-name="<?= htmlspecialchars(mb_strtolower($s['name'] . ' ' . ($s['category'] ?? ''), 'UTF-8')) ?>">
                            <label class="flex items-start gap-2.5 cursor-pointer flex-1 min-w-[200px]">
                                <input type="checkbox" name="services[]" value="<?= $sid ?>"
                                       <?= $checked ? 'checked' : '' ?>
                                       data-price="<?= (float)$s['price'] ?>"
                                       data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>"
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
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Live Cost Preview Strip -->
                <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Dịch vụ CLS/Thủ thuật</span>
                        <strong id="step2-srv-sum" class="text-secondary">0 đ</strong>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Vật tư đi kèm</span>
                        <strong id="step2-sup-sum" class="text-accent-teal">0 đ (Miễn phí)</strong>
                    </div>
                    <div class="flex items-center justify-between font-display font-extrabold text-sm text-accent pt-1 border-t border-dominant-border/60">
                        <span>Tổng cộng Bước 2</span>
                        <span id="step2-total-sum">0 đ</span>
                    </div>
                </div>

                <!-- Step 2 Action Buttons -->
                <?php if (empty($isLocked)): ?>
                    <div class="pt-1">
                        <button type="submit"
                                <?= ClinicService::permLockAttr('doc_exam', 'Bước 2 — Lưu Khám & Chỉ định CLS') ?>
                                class="w-full py-3.5 px-4 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-xs sm:text-sm shadow-lg shadow-orange-500/20 transition cursor-pointer flex items-center justify-center gap-2">
                            Kê đơn <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="pt-1">
                        <span class="px-4 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold flex items-center justify-center gap-1.5">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i> Ca khám đã hoàn tất — chỉ xem lại
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Bottom Full-Width Card: Theo Dõi Kết Quả Cận Lâm Sàng (Moved below per layout requirement) -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dominant-border">
            <div class="flex items-center gap-2">
                <i data-lucide="microscope" class="w-5 h-5 text-accent"></i>
                <h3 class="font-display font-bold text-base text-secondary">Theo Dõi Kết Quả Cận Lâm Sàng</h3>
                <span id="cls-count-badge" class="px-2.5 py-0.5 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-bold text-slate-600"><?= count($clsItems) ?> mục</span>
            </div>
            <a id="cls-queue-link" href="index.php?page=doctor&action=clsQueue"
               class="px-3.5 py-1.5 rounded-xl bg-teal-50 border border-teal-200 text-accent-teal text-xs font-bold hover:bg-teal-100 transition flex items-center gap-1.5 <?= empty($clsItems) ? 'hidden' : '' ?>">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Mở danh sách Phòng CLS
            </a>
        </div>

        <p id="cls-empty-hint" class="text-xs text-slate-400 <?= empty($clsItems) ? '' : 'hidden' ?>">Chưa có dịch vụ CLS nào được chỉ định.</p>
        <form id="cls-tracking-form" method="POST" action="index.php?page=doctor&action=saveClsResult" class="space-y-4 text-xs <?= empty($clsItems) ? 'hidden' : '' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="patient_id" value="<?= $pid ?>">
                <div id="cls-tracking-grid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php
                    $srvMap = [];
                    foreach ($services as $s) $srvMap[(int)$s['id']] = $s;
                    foreach ($clsItems as $sid => $item):
                        $sName = $srvMap[(int)$sid]['name'] ?? ('Dịch vụ #' . $sid);
                        $itemStatus = (string)($item['status'] ?? '');
                        $isDone = $itemStatus === 'done';
                        $isInProgress = $itemStatus === 'in_progress';
                        $byDoctor = trim((string)($item['doctor'] ?? ''));
                        $cardCls = $isDone ? 'bg-emerald-50/50 border-emerald-200' : ($byDoctor !== '' ? 'bg-indigo-50/50 border-indigo-200' : ($isInProgress ? 'bg-sky-50/50 border-sky-200' : 'bg-amber-50/50 border-amber-200'));
                    ?>
                        <div id="cls-card-<?= (int)$sid ?>" class="p-4 rounded-2xl border <?= $cardCls ?> space-y-2.5 flex flex-col min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($sName) ?></div>
                                    <?php if ($byDoctor !== ''): ?>
                                        <div class="text-[10px] font-bold text-indigo-700 mt-0.5 flex items-center gap-1">
                                            <i data-lucide="user-check" class="w-3 h-3 shrink-0"></i>
                                            Nhờ: <?= htmlspecialchars($byDoctor) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isDone ? 'bg-emerald-100 text-emerald-700' : ($byDoctor !== '' ? 'bg-indigo-100 text-indigo-700' : ($isInProgress ? 'bg-sky-100 text-secondary' : 'bg-amber-100 text-amber-800')) ?>">
                                        <?= $isDone ? 'Đã khám' : ($byDoctor !== '' ? 'Đang chờ BS' : ($isInProgress ? 'Đang khám' : 'Chờ thực hiện')) ?>
                                    </span>
                                    <?php if (!$isDone): ?>
                                        <button type="button" onclick="kcCancelClsCard(<?= (int)$sid ?>)"
                                                class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-700 font-bold text-[10px] hover:bg-rose-200 transition cursor-pointer">Hủy</button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($byDoctor !== ''): ?>
                                <?php if ($isDone): ?>
                                    <div class="space-y-1.5">
                                        <div class="p-2.5 rounded-xl bg-white border border-emerald-200 min-w-0">
                                            <div class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide">Chẩn đoán của <?= htmlspecialchars($item['updated_by'] ?: $byDoctor) ?></div>
                                            <div class="text-xs text-slate-800 font-semibold mt-0.5 break-words"><?= htmlspecialchars($item['result'] ?? '') ?></div>
                                        </div>
                                        <?php if (trim((string)($item['note'] ?? '')) !== ''): ?>
                                            <div class="p-2.5 rounded-xl bg-white/80 border border-dominant-border min-w-0">
                                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Ghi chú bác sĩ</div>
                                                <div class="text-[11px] text-slate-700 mt-0.5 break-words"><?= htmlspecialchars($item['note']) ?></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="p-2.5 rounded-xl bg-white border border-indigo-200 text-[11px] text-indigo-800 font-semibold flex items-start gap-1.5">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                                        <span>Đang chờ <?= htmlspecialchars($byDoctor) ?> khám dịch vụ này cho bé. Kết quả sẽ tự động trả về đây.</span>
                                    </div>
                                    <?php if (empty($isLocked)): ?>
                                        <button type="button" <?= ClinicService::permLockAttr('doc_exam', 'Thu hồi chỉ định CLS') ?> onclick="kcAssignClsDoctor(<?= (int)$sid ?>, '')"
                                                class="w-full px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-[11px] font-bold text-slate-600 hover:bg-dominant-bg transition cursor-pointer">
                                            Thu hồi — tự thực hiện
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php elseif ($isDone): ?>
                                <div id="cls-view-<?= (int)$sid ?>" class="space-y-1.5">
                                    <div class="p-2.5 rounded-xl bg-white border border-emerald-200 min-w-0">
                                        <div class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide">Kết quả<?= !empty($item['updated_by']) ? ' · ' . htmlspecialchars($item['updated_by']) : '' ?></div>
                                        <div class="text-xs text-slate-800 font-semibold mt-0.5 break-words"><?= htmlspecialchars($item['result'] ?? '') ?></div>
                                    </div>
                                    <?php if (trim((string)($item['note'] ?? '')) !== ''): ?>
                                        <div class="p-2.5 rounded-xl bg-white/80 border border-dominant-border min-w-0">
                                            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Dặn dò</div>
                                            <div class="text-[11px] text-slate-700 mt-0.5 break-words"><?= htmlspecialchars($item['note']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (empty($isLocked)): ?>
                                        <button type="button" onclick="kcEditClsResult(<?= (int)$sid ?>)"
                                                class="w-full px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-[11px] font-bold text-slate-600 hover:bg-dominant-bg transition cursor-pointer flex items-center justify-center gap-1.5">
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Sửa
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <?php if (empty($isLocked)): ?>
                                    <div id="cls-edit-<?= (int)$sid ?>" class="space-y-1.5 hidden">
                                        <textarea id="cls-result-<?= (int)$sid ?>" name="cls_results[<?= (int)$sid ?>]" rows="1" placeholder="Kết quả..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($item['result'] ?? '') ?></textarea>
                                        <textarea id="cls-note-<?= (int)$sid ?>" name="cls_notes[<?= (int)$sid ?>]" rows="1" placeholder="Dặn dò (tùy chọn)..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($item['note'] ?? '') ?></textarea>
                                        <button type="button" <?= ClinicService::permLockAttr('doc_exam', 'Lưu kết quả CLS') ?> onclick="kcSaveClsCard(<?= (int)$sid ?>)"
                                                class="w-full px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Lưu
                                        </button>
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($isInProgress): ?>
                                <div class="space-y-1.5">
                                    <textarea id="cls-result-<?= (int)$sid ?>" name="cls_results[<?= (int)$sid ?>]" rows="1" placeholder="Kết quả..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($item['result'] ?? '') ?></textarea>
                                    <textarea id="cls-note-<?= (int)$sid ?>" name="cls_notes[<?= (int)$sid ?>]" rows="1" placeholder="Dặn dò (tùy chọn)..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($item['note'] ?? '') ?></textarea>
                                </div>
                                <?php if (empty($isLocked)): ?>
                                    <button type="button" <?= ClinicService::permLockAttr('doc_exam', 'Lưu kết quả CLS') ?> onclick="kcSaveClsCard(<?= (int)$sid ?>)"
                                            class="w-full px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i> Đã khám
                                    </button>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if (empty($isLocked) && !empty($availableDoctors)): ?>
                                    <div id="cls-performer-box-<?= (int)$sid ?>" class="pt-2 border-t border-dominant-border/70 space-y-1.5">
                                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Người thực hiện dịch vụ</div>
                                        <div class="flex items-center gap-1.5">
                                            <select id="cls-assign-sel-<?= (int)$sid ?>" onchange="kcTogglePerformerFields(<?= (int)$sid ?>)"
                                                    class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white text-[11px] font-semibold focus:outline-none focus:border-secondary">
                                                <option value="">Tôi tự thực hiện</option>
                                                <?php foreach ($availableDoctors as $ad): ?>
                                                    <option value="<?= htmlspecialchars($ad['name']) ?>"><?= htmlspecialchars($ad['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" <?= ClinicService::permLockAttr('doc_exam', 'Phân công bác sĩ thực hiện CLS') ?> onclick="kcConfirmClsPerformer(<?= (int)$sid ?>)"
                                                    class="shrink-0 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition cursor-pointer">
                                                Xác nhận
                                            </button>
                                        </div>
                                        <div id="cls-selfexec-<?= (int)$sid ?>" class="space-y-1.5">
                                            <textarea id="cls-result-<?= (int)$sid ?>" name="cls_results[<?= (int)$sid ?>]" rows="1" placeholder="Kết quả..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"></textarea>
                                            <textarea id="cls-note-<?= (int)$sid ?>" name="cls_notes[<?= (int)$sid ?>]" rows="1" placeholder="Dặn dò (tùy chọn)..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"></textarea>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="flex justify-end">
                    <button type="submit" <?= ClinicService::permLockAttr('doc_exam', 'Lưu kết quả CLS vào hồ sơ') ?> class="px-6 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold text-xs transition cursor-pointer">
                        Lưu Kết Quả CLS Vào Hồ Sơ
                    </button>
                </div>
        </form>
    </div>
</div>

<!-- Form 5 Modal: Chuyển hẳn bệnh nhi sang Bác sĩ khác -->
<div id="modal-refer-doctor" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 border border-dominant-border shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-dominant-border">
            <div>
                <h3 class="font-display font-extrabold text-base text-secondary flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-5 h-5 text-indigo-600"></i> Chuyển Bác Sĩ Phụ Trách
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Chuyển hẳn hồ sơ bé sang bác sĩ khác phụ trách. Tiền khám sẽ tính cho bác sĩ tiếp nhận.</p>
            </div>
            <button type="button" onclick="kcCloseTransferModal()" class="w-8 h-8 rounded-xl bg-dominant-bg text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div id="refer-modal-alert" class="hidden p-3 rounded-2xl text-xs font-semibold"></div>

        <form id="formReferDoctor" onsubmit="return kcSubmitTransferDoctor(event)" class="space-y-4 text-xs">
            <input type="hidden" name="patient_id" value="<?= $pid ?>">
            <input type="hidden" name="emr_id" value="<?= (int)($patient['emr_id'] ?? 0) ?>">

            <div>
                <label class="font-bold block mb-1 text-slate-700">Bác sĩ hiện tại</label>
                <input type="text" readonly value="<?= htmlspecialchars($curDoctorDisplay) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-600 font-bold cursor-not-allowed">
            </div>

            <div>
                <label class="font-bold block mb-1 text-slate-700">Bác sĩ tiếp nhận <span class="text-red-500">*</span> <span class="text-[11px] font-normal text-slate-500">(Chỉ hiển thị bác sĩ đang trực)</span></label>
                <select id="refer-doctor-select" name="doctor" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border bg-white font-semibold text-xs">
                    <?php if (empty($availableDoctors)): ?>
                        <option value="">Hiện không còn Bác sĩ khác đang Sẵn sàng</option>
                    <?php else: ?>
                        <option value="">-- Chọn Bác sĩ tiếp nhận --</option>
                        <?php foreach ($availableDoctors as $ad): ?>
                            <option value="<?= htmlspecialchars($ad['name']) ?>">
                                <?= htmlspecialchars($ad['name']) ?> (Sẵn sàng)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-bold text-slate-700">Lý do &amp; Tóm tắt đã khám <span class="text-red-500">*</span></label>
                    <button type="button" onclick="kcPrefillReferSummary()" class="text-[11px] font-bold text-secondary hover:underline cursor-pointer">+ Lấy từ nội dung khám</button>
                </div>
                <textarea id="refer-reason-input" name="reason" rows="3" required placeholder="Tóm tắt tình trạng bé, kết quả khám sơ bộ và lý do chuyển bác sĩ..." class="kc-autogrow w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs resize-none overflow-hidden"></textarea>
            </div>

            <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                Sau khi xác nhận, bé sẽ rời khỏi danh sách khám của bạn và xuất hiện trong danh sách của bác sĩ tiếp nhận.
                Tiền khám tính theo bác sĩ tiếp nhận, bạn không được tính tiền khám cho ca này.
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-dominant-border">
                <button type="button" onclick="kcCloseTransferModal()" class="px-4 py-2.5 rounded-xl border border-dominant-border text-slate-600 font-bold hover:bg-dominant-bg cursor-pointer">Hủy</button>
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
function kcAppendDiagnosisChip(text) {
    const el = document.getElementById('exam-diagnosis-input');
    if (!el) return;
    const current = el.value.trim();
    if (current === '') {
        el.value = text;
    } else {
        const parts = current.split(',').map(s => s.trim()).filter(Boolean);
        if (!parts.includes(text)) {
            el.value = current + ', ' + text;
        }
    }
    kcAutoGrow(el);
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.focus();
}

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

const kcSupplyManualQty = {};

function kcSupplyAutoReq() {
    const autoReq = {};
    const mandatoryMin = {};
    document.querySelectorAll('.srv-check:checked').forEach(chk => {
        let bundled = [];
        try { bundled = JSON.parse(chk.dataset.bundled || '[]'); } catch (e) { bundled = []; }
        bundled.forEach(b => {
            const spId = Number(b.supply_id);
            const qty = Math.max(1, Number(b.qty || 1));
            autoReq[spId] = (autoReq[spId] || 0) + qty;
            if (b.mandatory) {
                mandatoryMin[spId] = Math.max(mandatoryMin[spId] || 0, qty);
            }
        });
    });
    return { autoReq, mandatoryMin };
}

function kcSyncSupplyQuantities() {
    const { autoReq, mandatoryMin } = kcSupplyAutoReq();
    document.querySelectorAll('.sup-qty-input').forEach(qtyEl => {
        const spId = Number(qtyEl.dataset.supId);
        const row = document.getElementById('sup-row-' + spId);
        const badge = document.getElementById('sup-badge-' + spId);
        const auto = autoReq[spId] || 0;
        const mandatory = mandatoryMin[spId] || 0;

        if (!(spId in kcSupplyManualQty)) {
            kcSupplyManualQty[spId] = Math.max(0, Number(qtyEl.value || 0) - auto);
        }

        qtyEl.value = Math.max(kcSupplyManualQty[spId] + auto, mandatory);

        if (mandatory > 0) {
            if (row) {
                row.classList.add('border-emerald-300', 'bg-emerald-50/50');
                row.classList.remove('border-sky-300', 'bg-sky-50/40');
            }
            if (badge) {
                badge.textContent = 'Bắt buộc kèm dịch vụ';
                badge.className = 'inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700';
            }
        } else if (auto > 0) {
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
    });
    kcRecalcStep2Totals();
}

function kcOnSupplyQtyInput(spId) {
    const qtyEl = document.getElementById('sup-qty-' + spId);
    if (!qtyEl) return;
    const { autoReq, mandatoryMin } = kcSupplyAutoReq();
    const auto = autoReq[spId] || 0;
    const mandatory = mandatoryMin[spId] || 0;
    let typed = Math.max(0, Number(qtyEl.value || 0));
    if (typed < mandatory) typed = mandatory;
    kcSupplyManualQty[spId] = Math.max(0, typed - auto);
    kcSyncSupplyQuantities();
}

function kcOnServiceToggle(srvChk) {
    const sid = Number(srvChk.value);
    if (!srvChk.checked && document.getElementById('cls-card-' + sid)) {
        const srvName = srvChk.dataset.name || ('Dịch vụ #' + sid);
        if (!confirm('Xác nhận hủy chỉ định CLS "' + srvName + '"? Kết quả/chẩn đoán đã ghi (nếu có) cho mục này sẽ không còn được theo dõi.')) {
            srvChk.checked = true;
            return;
        }
        kcPerformClsRemoval(sid);
        return;
    }
    kcSyncSupplyQuantities();
    kcSyncClsTracking();
}

function kcRecalcStep2Totals() {
    let srvSum = 0;
    document.querySelectorAll('.srv-check:checked').forEach(c => {
        srvSum += Number(c.dataset.price || 0);
    });
    // Vật tư tiêu hao đi kèm không tính tiền và không đưa vào hóa đơn
    document.getElementById('step2-srv-sum').textContent = formatMoney(srvSum);
    document.getElementById('step2-sup-sum').textContent = '0 đ (Miễn phí)';
    document.getElementById('step2-total-sum').textContent = formatMoney(srvSum);
}

function kcSyncClsTracking() {
    const grid = document.getElementById('cls-tracking-grid');
    const emptyHint = document.getElementById('cls-empty-hint');
    const queueLink = document.getElementById('cls-queue-link');
    const countBadge = document.getElementById('cls-count-badge');
    const trackingForm = document.getElementById('cls-tracking-form');
    if (!grid) return;

    const checkedIds = new Set();
    document.querySelectorAll('.srv-check:checked').forEach(chk => checkedIds.add(Number(chk.value)));

    grid.querySelectorAll('[id^="cls-card-"]').forEach(card => {
        const sid = Number(card.id.replace('cls-card-', ''));
        if (!checkedIds.has(sid)) card.remove();
    });

    checkedIds.forEach(sid => {
        if (document.getElementById('cls-card-' + sid)) return;

        const srvChk = document.querySelector('.srv-check[value="' + sid + '"]');
        const sName = srvChk ? (srvChk.dataset.name || ('Dịch vụ #' + sid)) : ('Dịch vụ #' + sid);
        const docOptions = (window.kcAvailableDoctors || [])
            .map(d => `<option value="${escapeHtml(d.name)}">${escapeHtml(d.name)}${d.room ? ' (' + escapeHtml(d.room) + ')' : ''}</option>`)
            .join('');

        // Thẻ dịch vụ vừa tick: chọn người thực hiện ngay, bấm Xác nhận là lưu chỉ định luôn
        const card = document.createElement('div');
        card.id = 'cls-card-' + sid;
        card.className = 'p-4 rounded-2xl border bg-amber-50/50 border-amber-200 space-y-2.5 flex flex-col';
        card.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900">${escapeHtml(sName)}</div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Chưa lưu</span>
                    <button type="button" onclick="kcCancelClsCard(${sid})" class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-700 font-bold text-[10px] hover:bg-rose-200 transition cursor-pointer">Hủy</button>
                </div>
            </div>
            <div id="cls-performer-box-${sid}" class="space-y-1.5">
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Người thực hiện dịch vụ</div>
                <div class="flex items-center gap-1.5">
                    <select id="cls-assign-sel-${sid}" onchange="kcTogglePerformerFields(${sid})" class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white text-[11px] font-semibold focus:outline-none focus:border-secondary">
                        <option value="">Tôi tự thực hiện</option>
                        ${docOptions}
                    </select>
                    <button type="button" ${window.kcPermLockAttr('doc_exam', 'Phân công bác sĩ thực hiện CLS')} onclick="kcConfirmClsPerformer(${sid})" class="shrink-0 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition cursor-pointer">
                        Xác nhận
                    </button>
                </div>
                <div id="cls-selfexec-${sid}" class="space-y-1.5">
                    <textarea id="cls-result-${sid}" name="cls_results[${sid}]" rows="1" placeholder="Kết quả..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"></textarea>
                    <textarea id="cls-note-${sid}" name="cls_notes[${sid}]" rows="1" placeholder="Dặn dò (tùy chọn)..." class="kc-autogrow w-full min-h-[38px] px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs leading-snug resize-none overflow-hidden focus:outline-none focus:border-secondary"></textarea>
                </div>
            </div>
        `;
        grid.appendChild(card);
    });

    const total = grid.querySelectorAll('[id^="cls-card-"]').length;
    if (countBadge) countBadge.textContent = total + ' mục';
    if (emptyHint) emptyHint.classList.toggle('hidden', total > 0);
    if (queueLink) queueLink.classList.toggle('hidden', total === 0);
    if (trackingForm) trackingForm.classList.toggle('hidden', total === 0);
    if (total > 0 && window.kcInitAutoGrow) window.kcInitAutoGrow(grid);
}

function kcPerformClsRemoval(sid) {
    sid = Number(sid);
    const wasSaved = !!((window.kcClsItemsSaved || {})[sid]);
    const srvChk = document.querySelector('.srv-check[value="' + sid + '"]');
    if (srvChk) {
        srvChk.checked = false;
        kcSyncSupplyQuantities();
        kcSyncClsTracking();
    } else {
        const card = document.getElementById('cls-card-' + sid);
        if (card) card.remove();
        kcSyncClsTracking();
    }
    if (wasSaved) {
        window.location.href = 'index.php?page=doctor&action=cancelClsItem&patient_id=<?= $pid ?>&srv_id=' + sid + '<?= $emrIdParam ?>';
    }
}

function kcEditClsResult(sid) {
    sid = Number(sid);
    const view = document.getElementById('cls-view-' + sid);
    const edit = document.getElementById('cls-edit-' + sid);
    if (!edit) return;
    if (view) view.classList.add('hidden');
    edit.classList.remove('hidden');
    if (window.kcInitAutoGrow) window.kcInitAutoGrow(edit);
}

function kcTogglePerformerFields(sid) {
    sid = Number(sid);
    const sel = document.getElementById('cls-assign-sel-' + sid);
    const box = document.getElementById('cls-selfexec-' + sid);
    if (!box) return;
    box.classList.toggle('hidden', (sel?.value || '') !== '');
}

function kcConfirmClsPerformer(sid) {
    sid = Number(sid);
    const sel = document.getElementById('cls-assign-sel-' + sid);
    const doctor = sel?.value || '';
    // Chỉ định bác sĩ khác: giữ nguyên luồng cũ (xác nhận + gọi API + tải lại trang)
    if (doctor !== '') {
        kcAssignClsDoctor(sid);
        return;
    }
    // Tôi tự thực hiện: ô Kết quả & Dặn dò đã hiển thị sẵn, xác nhận là lưu luôn
    kcSaveClsCard(sid);
}

async function kcAssignClsDoctor(sid, forcedDoctor = null) {
    sid = Number(sid);
    const sel = document.getElementById('cls-assign-sel-' + sid);
    const doctor = forcedDoctor !== null ? forcedDoctor : (sel?.value || '');
    const confirmMsg = doctor !== ''
        ? 'Xác nhận chuyển dịch vụ này cho ' + doctor + '? Bác sĩ đó sẽ khám và trả kết quả về cho bạn.'
        : 'Xác nhận bạn tự thực hiện dịch vụ này?';
    if (!confirm(confirmMsg)) return;

    const fd = new FormData();
    fd.append('_csrf', '<?= csrf_token() ?>');
    fd.append('patient_id', '<?= $pid ?>');
    fd.append('emr_id', '<?= (int)($patient['emr_id'] ?? 0) ?>');
    fd.append('srv_id', String(sid));
    fd.append('doctor', doctor);
    // Gửi kèm mọi dịch vụ đang tick để không mất các dịch vụ chưa kịp lưu
    document.querySelectorAll('.srv-check:checked').forEach(chk => fd.append('services[]', chk.value));
    try {
        const res = await fetch('index.php?page=doctor&action=assignClsDoctor', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            if (typeof showToast === 'function') showToast('Cập nhật dịch vụ CLS', data.message || '', 'success');
            window.location.reload();
        } else {
            alert(data.message || 'Không chuyển được dịch vụ cho bác sĩ khác.');
        }
    } catch (err) {
        alert('Lỗi kết nối máy chủ khi chuyển dịch vụ.');
    }
}

async function kcSaveClsCard(sid) {
    sid = Number(sid);
    const resultEl = document.getElementById('cls-result-' + sid);
    const noteEl = document.getElementById('cls-note-' + sid);

    const fd = new FormData();
    fd.append('_csrf', '<?= csrf_token() ?>');
    fd.append('_ajax', '1');
    fd.append('patient_id', '<?= $pid ?>');
    fd.append('emr_id', '<?= (int)($patient['emr_id'] ?? 0) ?>');
    fd.append('cls_results[' + sid + ']', resultEl?.value || '');
    fd.append('cls_notes[' + sid + ']', noteEl?.value || '');
    try {
        const res = await fetch('index.php?page=doctor&action=saveClsResult', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            if (typeof showToast === 'function') showToast('Đã khám', data.message || '', 'success');
            window.location.reload();
        } else {
            alert(data.message || 'Không lưu được kết quả CLS.');
        }
    } catch (err) {
        alert('Lỗi kết nối máy chủ khi lưu kết quả CLS.');
    }
}

function kcCancelClsCard(sid) {
    sid = Number(sid);
    const card = document.getElementById('cls-card-' + sid);
    const srvName = card?.querySelector('.font-bold.text-slate-900')?.textContent?.trim() || ('Dịch vụ #' + sid);
    if (!confirm('Xác nhận hủy chỉ định CLS "' + srvName + '"? Kết quả/chẩn đoán đã ghi (nếu có) cho mục này sẽ không còn được theo dõi.')) {
        return;
    }
    kcPerformClsRemoval(sid);
}

function kcOpenTransferModal() {
    const m = document.getElementById('modal-refer-doctor');
    const al = document.getElementById('refer-modal-alert');
    if (al) al.classList.add('hidden');
    if (m) m.classList.remove('hidden');
    kcPrefillReferSummary();
}

function kcCloseTransferModal() {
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
        kcAutoGrow(box);
    }
}

async function kcSubmitTransferDoctor(e) {
    e.preventDefault();
    const form = document.getElementById('formReferDoctor');
    const alertBox = document.getElementById('refer-modal-alert');
    const btn = document.getElementById('btnReferConfirm');
    const docSel = document.getElementById('refer-doctor-select');
    const reasonEl = document.getElementById('refer-reason-input');
    if (!docSel?.value || !reasonEl?.value.trim()) {
        if (alertBox) {
            alertBox.className = 'p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-700';
            alertBox.textContent = 'Vui lòng chọn Bác sĩ tiếp nhận và nhập lý do + tóm tắt đã khám.';
            alertBox.classList.remove('hidden');
        }
        return false;
    }
    if (!confirm('Xác nhận chuyển bé sang ' + docSel.value + '? Bạn sẽ không còn phụ trách ca này và tiền khám tính cho bác sĩ tiếp nhận.')) {
        return false;
    }

    if (btn) btn.disabled = true;
    try {
        const res = await fetch('index.php?page=doctor&action=transferToDoctor', {
            method: 'POST',
            body: new FormData(form),
        });
        const data = await res.json();
        if (data.success) {
            if (alertBox) {
                alertBox.className = 'p-3 rounded-2xl text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-700';
                alertBox.textContent = data.message || 'Đã chuyển bác sĩ thành công.';
                alertBox.classList.remove('hidden');
            }
            if (typeof showToast === 'function') {
                showToast('Chuyển bác sĩ thành công', data.message || '', 'success');
            }
            setTimeout(() => {
                window.location.href = 'index.php?page=doctor&action=dashboard&msg=case_transferred';
            }, 900);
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

window.kcAvailableDoctors = <?= json_encode(array_map(fn($d) => [
    'name' => $d['name'],
    'room' => $d['current_room'] ?? '',
], array_values($availableDoctors ?? [])), JSON_UNESCAPED_UNICODE) ?>;

window.kcClsItemsSaved = <?= json_encode(array_map(fn($item) => [
    'result' => $item['result'] ?? '',
    'note' => $item['note'] ?? '',
    'status' => $item['status'] ?? '',
    'room' => $item['room'] ?? '',
    'doctor' => $item['doctor'] ?? '',
    'updated_by' => $item['updated_by'] ?? '',
], $clsItems), JSON_UNESCAPED_UNICODE) ?>;

// Tự lưu tiến trình Bước 2: bác sĩ rời trang giữa chừng vẫn giữ nguyên triệu chứng,
// chẩn đoán, ghi chú, dịch vụ CLS đã chọn và vật tư đã nhập.
(function () {
    var form = document.getElementById('formExamStep2');
    if (!form || <?= !empty($isLocked) ? 'true' : 'false' ?>) return;
    var statusEl = document.getElementById('step2AutosaveStatus');
    var timer = null;
    var dirty = false;

    function setStatus(text) {
        if (statusEl) statusEl.textContent = text;
    }
    function buildData() {
        var fd = new FormData(form);
        fd.set('_autosave', '1');
        fd.set('emr_id', '<?= (int)($patient['emr_id'] ?? 0) ?>');
        return fd;
    }
    function doAutosave() {
        if (!dirty || typeof window.kcPost !== 'function') return;
        setStatus('Đang lưu...');
        window.kcPost(form.getAttribute('action'), buildData()).then(function (res) {
            dirty = false;
            var t = (res && res.saved_at) ? res.saved_at : '';
            setStatus(t ? ('Đã tự động lưu lúc ' + t) : 'Đã tự động lưu');
        }).catch(function () {
            setStatus('Chưa lưu được, sẽ thử lại khi bạn nhập tiếp.');
        });
    }
    function markDirty() {
        dirty = true;
        setStatus('Có thay đổi chưa lưu...');
        clearTimeout(timer);
        timer = setTimeout(doAutosave, 900);
    }

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    window.addEventListener('pagehide', function () {
        if (dirty && navigator.sendBeacon) {
            navigator.sendBeacon(form.getAttribute('action'), buildData());
            dirty = false;
        }
    });
})();

document.addEventListener('DOMContentLoaded', function () {
    kcSyncSupplyQuantities();
    kcSyncClsTracking();
    kcInitAutoGrow();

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
                    if (inp) { inp.value = st.diagnoses.join('; '); kcAutoGrow(inp); }
                }
                if (st.serviceIds && st.serviceIds.length) {
                    st.serviceIds.forEach(sid => {
                        const cb = document.querySelector('#formExamStep2 input[name="services[]"][value="' + sid + '"]');
                        if (cb) { cb.checked = true; kcOnServiceToggle(cb); }
                    });
                }
                const transcript = (st.transcript || '').trim();
                if (transcript) {
                    const noteInp = document.getElementById('exam-doctor-note-input');
                    if (noteInp) {
                        noteInp.value = noteInp.value.trim() ? (noteInp.value.trim() + ' | ' + transcript) : transcript;
                        kcAutoGrow(noteInp);
                    }
                }
                showToast('Hỗ trợ ghi chép', 'Đã áp dụng gợi ý chẩn đoán, dịch vụ và ghi chú khám.', 'success');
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
