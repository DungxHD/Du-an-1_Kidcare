<?php
$pid = (int)($patient['patient_id'] ?? 1);
$emrIdParam = !empty($patient['emr_id']) ? '&emr_id=' . (int)$patient['emr_id'] : '';
$rawWeightKg = (float)($patient['weight'] ?? 0);
$weightKg = $rawWeightKg > 0 ? max(3.0, $rawWeightKg) : 12.0;
$allergyStr = trim((string)($patient['allergy'] ?? 'Không ghi nhận'));
$allergyLower = mb_strtolower($allergyStr, 'UTF-8');
$hasAllergy = !in_array($allergyLower, ['không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', ''], true);
$draftMeds = array_values((array)($draft['medications'] ?? []));
$hasPendingCls = !empty($pendingClsServices);
$hasStep2Completed = trim((string)($draft['clinical_symptoms'] ?? ($patient['clinical_symptoms'] ?? ''))) !== ''
    && trim((string)($draft['diagnosis'] ?? ($patient['diagnosis'] ?? ''))) !== '';
$canFinishCase = !$hasPendingCls && $hasStep2Completed;
$draftFollowUpDate = (string)($draft['follow_up_date'] ?? '');
$draftFollowUpSlot = (string)($draft['follow_up_slot'] ?? '');
?>
<div class="space-y-5">
    <!-- Stepper & Locked Weight/Allergy Safety Context -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold">✓ 1. Hồ sơ &amp; Sinh hiệu</a>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold">✓ 2. Khám &amp; CLS</a>
            <span class="text-slate-300">→</span>
            <span class="px-4 py-2 rounded-xl bg-secondary text-white font-bold shadow-sm">3. Kê đơn &amp; Kết thúc</span>
        </div>
    </div>

    <?php if (($msg ?? '') === 'draft_saved'): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>Đã lưu nháp đơn thuốc, ngày hẹn tái khám và lời dặn bác sĩ.</span>
        </div>
    <?php endif; ?>

    <?php if (in_array($err ?? '', ['out_of_stock', 'insufficient_stock'], true)):
        $oosMedName = (string)($_SESSION['doctor_out_of_stock_med'][$pid] ?? '');
        unset($_SESSION['doctor_out_of_stock_med'][$pid]);
    ?>
        <div class="bg-rose-50 border border-rose-300 rounded-3xl p-4 sm:p-5 text-xs text-rose-900">
            <div class="font-bold text-sm flex items-center gap-1.5 text-rose-700">
                <i data-lucide="alert-octagon" class="w-4 h-4"></i> <?= ($err ?? '') === 'out_of_stock' ? 'Thuốc đã hết trong kho!' : 'Thuốc không đủ tồn kho!' ?>
            </div>
            <div class="mt-1"><strong><?= htmlspecialchars($oosMedName ?: 'Thuốc vừa chọn') ?></strong> — Không thể kê đơn thuốc đã hết hoặc vượt tồn kho. Vui lòng xóa thuốc này và chọn thuốc thay thế.</div>
        </div>
    <?php endif; ?>

    <?php if (($err ?? '') === 'incomplete_exam' || !$hasStep2Completed): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 text-xs text-amber-900">
            <div>
                <div class="font-bold text-sm flex items-center gap-1.5">
                    <i data-lucide="lock" class="w-4 h-4 text-amber-700"></i> Chưa hoàn tất thủ tục khám ở Bước 2
                </div>
                <div class="mt-0.5">Vui lòng nhập đầy đủ <strong>Triệu chứng lâm sàng</strong> và <strong>Chẩn đoán (ICD-10)</strong> tại Bước 2 trước khi kết thúc ca.</div>
            </div>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold transition">Quay lại Bước 2 →</a>
        </div>
    <?php endif; ?>

    <?php if ($hasPendingCls): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 text-xs text-amber-900">
            <div>
                <div class="font-bold text-sm flex items-center gap-1.5">
                    <i data-lucide="lock" class="w-4 h-4 text-amber-700"></i> Chưa thể kết thúc ca vì còn dịch vụ CLS đang chờ kết quả
                </div>
                <div class="mt-0.5">Mục đang chờ: <strong><?= htmlspecialchars(implode(', ', array_column($pendingClsServices, 'name'))) ?></strong>. Vui lòng chờ kết quả hoặc quay lại Bước 2 nếu đổi chỉ định.</div>
            </div>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold transition">Quay lại Bước 2 →</a>
        </div>
    <?php endif; ?>

    <!-- Live CDSS Alert Banner (Allergy + Duplicate Ingredient + Stock) -->
    <div id="cdss-allergy-banner" class="hidden bg-rose-50 border border-rose-300 rounded-3xl p-4 text-xs text-rose-900">
        <div class="font-bold text-sm flex items-center gap-2 text-rose-700">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i> Cảnh báo an toàn thuốc &amp; tồn kho
        </div>
        <ul id="cdss-allergy-msg" class="mt-1.5 space-y-1 list-disc pl-4"></ul>
    </div>

    <!-- AI Scribe Cross-Step Active Banner -->
    <div id="aiActiveBanner" class="d-none bg-teal-50 border border-teal-200 rounded-3xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2">
            <span id="aiBannerDot" class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
            <strong id="aiBannerStatusText" class="text-accent-teal">Gợi ý từ ghi âm khám</strong>
            <span id="aiBannerSnippet" class="text-slate-600"></span>
        </div>
        <div class="flex gap-2">
            <button type="button" id="btnAiApplyStep3" class="px-3 py-1.5 rounded-xl bg-accent-teal text-white font-bold cursor-pointer">Áp dụng thuốc gợi ý</button>
            <button type="button" id="btnAiStopFromStep" class="px-3 py-1.5 rounded-xl border border-teal-300 text-teal-800 font-semibold cursor-pointer">Đóng gợi ý</button>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Templates + Smart Dosing Drug Picker (FEFO) -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Tìm nhanh thuốc theo tên / hoạt chất / nhóm -->
            <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-secondary">Danh Mục Thuốc Kê Đơn</span>
                    <input type="search" oninput="kcFilterMeds(this.value)" placeholder="Tìm tên / hoạt chất / nhóm..." class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs w-48 focus:outline-none focus:border-secondary">
                </div>
                <div class="space-y-2 max-h-[420px] overflow-y-auto pr-1">
                    <?php foreach ($medications as $m):
                        $doseMg = $m['dose_mg_per_kg'] > 0 ? round($m['dose_mg_per_kg'] * $weightKg) : 0;
                        $mlDose = ($doseMg > 0 && $m['concentration_mg_ml'] > 0) ? round($doseMg / $m['concentration_mg_ml'], 1) : 0;
                        $smartHint = $doseMg > 0
                            ? ($mlDose > 0 ? "Gợi ý: {$mlDose} ml/lần ({$doseMg}mg cho {$weightKg}kg)" : "Gợi ý: ~{$doseMg}mg/lần ({$weightKg}kg)")
                            : $m['default_usage'];
                        $stockQty = (int)($m['stock_qty'] ?? 0);
                        $expiryStr = trim((string)($m['nearest_expiry'] ?? ''));
                        $isOos = $stockQty <= 0;
                    ?>
                        <div class="med-pick-row p-2.5 rounded-2xl border <?= $isOos ? 'border-rose-200 bg-rose-50/50 opacity-80' : 'border-dominant-border bg-dominant-bg/40' ?> flex items-center justify-between gap-2 text-xs"
                             <?= $isOos ? 'onclick="showToast(\'Thuốc đã hết\', \'Thuốc ' . htmlspecialchars($m['name'], ENT_QUOTES) . ' đã hết tồn kho, không thể chọn.\', \'error\')"' : '' ?>
                             data-search="<?= htmlspecialchars(mb_strtolower(($m['name'] ?? '') . ' ' . ($m['active_ingredient'] ?? '') . ' ' . ($m['group'] ?? ''), 'UTF-8')) ?>">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate flex items-center gap-1.5">
                                    <span class="truncate"><?= htmlspecialchars($m['name']) ?></span>
                                    <?php if ($isOos): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold shrink-0">Thuốc đã hết</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">
                                    <?= htmlspecialchars($m['active_ingredient']) ?>
                                    <?php if (!empty($m['group'])): ?> · <?= htmlspecialchars($m['group']) ?><?php endif; ?>
                                    · <span class="<?= $isOos ? 'text-rose-600 font-bold' : ($stockQty <= 10 ? 'text-amber-700 font-bold' : '') ?>">Tồn: <?= $stockQty ?> <?= htmlspecialchars($m['default_unit']) ?></span>
                                    <?php if ($expiryStr !== ''): ?> · HSD: <?= htmlspecialchars($expiryStr) ?><?php endif; ?>
                                </div>
                                <div class="text-[11px] text-accent-teal font-semibold mt-0.5 truncate"><?= htmlspecialchars($smartHint) ?></div>
                            </div>
                            <?php if ($isOos): ?>
                                <button type="button" disabled title="Thuốc đã hết"
                                        class="px-3 py-1.5 rounded-xl bg-slate-200 text-slate-500 font-bold shrink-0 cursor-not-allowed">Hết thuốc</button>
                            <?php else: ?>
                                <button type="button" onclick='kcAddDrugRow(<?= json_encode([
                                    "med_id" => (int)$m["id"],
                                    "name" => $m["name"],
                                    "active_ingredient" => $m["active_ingredient"] ?? "",
                                    "stock_qty" => $stockQty,
                                    "unit" => $m["default_unit"],
                                    "qty" => ($m["dosage_form"] ?? "") === "SIRO_NUOC" ? 1 : 6,
                                    "days" => 5,
                                    "usage" => $smartHint,
                                    "note" => $m["default_usage"] ?? ""
                                ], JSON_UNESCAPED_UNICODE) ?>)'
                                        class="px-3 py-1.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold shrink-0 cursor-pointer">+ Kê</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Form 6 Compact Prescription Form, Follow-up & Finish -->
        <form id="formPrescriptionStep3" method="POST" action="index.php?page=doctor&action=finishExamination" class="lg:col-span-7 bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="patient_id" value="<?= $pid ?>">
            <input type="hidden" name="emr_id" value="<?= (int)($patient['emr_id'] ?? 0) ?>">
            <input type="hidden" name="next_step" value="prescription">
            <input type="hidden" name="has_medications_flag" value="1">

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-secondary mb-1">Chẩn đoán cuối cùng <span class="text-red-500">*</span></label>
                <textarea name="diagnosis" required rows="1" placeholder="VD: J00 - Viêm mũi họng cấp"
                    class="kc-autogrow w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm font-bold text-slate-900 resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($draft['diagnosis'] ?? ($patient['diagnosis'] ?? '')) ?></textarea>
            </div>

            <!-- Compact Scrollable Selected Medications List -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-secondary">Danh Sách Thuốc Kê <span class="text-slate-400 font-normal normal-case">(Tùy chọn)</span></label>
                        <span id="rx-count-badge" class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold">0 thuốc</span>
                    </div>
                </div>
                <div id="rx-rows" class="space-y-1.5 max-h-[320px] overflow-y-auto pr-1"></div>
                <div id="rx-empty-hint" class="p-3 rounded-2xl border border-dashed border-dominant-border text-center text-[11px] text-slate-400">
                    Chưa chọn thuốc nào. Nhấn <strong>+ Kê</strong> ở danh mục bên trái hoặc chọn đơn mẫu để thêm vào đơn.
                </div>
            </div>

            <!-- Hẹn tái khám (Ngày >= hôm nay & Khung giờ trống) + Lời dặn dò BS -->
            <div class="grid sm:grid-cols-2 gap-3 pt-3 border-t border-dominant-border text-xs">
                <div>
                    <label class="font-bold block mb-1 text-slate-700">Ngày tái khám <span class="text-slate-400 font-normal">(Tùy chọn)</span></label>
                    <input type="date" name="follow_up_date" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($draftFollowUpDate) ?>"
                           class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs bg-white focus:outline-none focus:border-secondary">
                </div>
                <div>
                    <label class="font-bold block mb-1 text-slate-700">Khung giờ trống tái khám</label>
                    <select name="follow_up_slot" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs bg-white focus:outline-none focus:border-secondary">
                        <option value="Không hẹn tái khám" <?= ($draftFollowUpSlot === '' || $draftFollowUpSlot === 'Không hẹn tái khám') ? 'selected' : '' ?>>Không hẹn tái khám</option>
                        <?php foreach (($followUpSlots ?? []) as $slot): ?>
                            <option value="<?= htmlspecialchars($slot) ?>" <?= $draftFollowUpSlot === $slot ? 'selected' : '' ?>>
                                Khung giờ <?= htmlspecialchars($slot) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="text-xs">
                <label class="font-bold block mb-1 text-slate-700">Lời dặn dò bác sĩ gửi phụ huynh</label>
                <textarea name="advice" id="rx-advice" rows="2" placeholder="VD: Bù đủ nước, theo dõi nhiệt độ 4h/lần, đưa bé tái khám ngay nếu sốt cao liên tục hoặc khó thở..."
                          class="kc-autogrow w-full px-3.5 py-2 rounded-xl border border-dominant-border text-xs resize-none overflow-hidden focus:outline-none focus:border-secondary"><?= htmlspecialchars($draft['advice'] ?? '') ?></textarea>
            </div>

            <!-- Step 3 Bottom Actions: [Kết thúc ca & Chốt bệnh án] (Locked if pending CLS or incomplete Step 2, hidden if case already finished) -->
            <?php if (empty($isLocked)):
                $hasPrescribePerm = ClinicService::can('doc_prescribe');
                $finishPermAttr = ClinicService::permLockAttr('doc_prescribe', 'Bước 3 — Kê đơn & Kết thúc ca');
            ?>
                <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-dominant-border">
                    <button type="submit"
                            <?= $finishPermAttr ?>
                            <?= ($hasPrescribePerm && !$canFinishCase) ? 'disabled title="Vui lòng hoàn tất Bước 2 và chờ kết quả CLS trước khi kết thúc ca"' : '' ?>
                            class="flex-1 py-3.5 px-4 rounded-2xl font-bold text-xs sm:text-sm transition flex items-center justify-center gap-2 <?= (!$canFinishCase || !$hasPrescribePerm) ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-accent hover:bg-accent-hover text-white shadow-xl shadow-orange-500/25 cursor-pointer' ?>">
                        <i data-lucide="<?= (!$canFinishCase || !$hasPrescribePerm) ? 'lock' : 'check-circle-2' ?>" class="w-4 h-4"></i>
                        Kết thúc ca &amp; Chốt bệnh án<?= $hasPendingCls ? ' (Chờ KQ CLS)' : (!$hasStep2Completed ? ' (Chưa hoàn tất Bước 2)' : '') ?>
                    </button>
                </div>
            <?php else: ?>
                <div class="flex items-center gap-3 pt-2 border-t border-dominant-border">
                    <span class="px-4 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold flex items-center gap-1.5">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i> Ca khám đã hoàn tất — chỉ xem lại
                    </span>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
let rxIdx = 0;
const allergyText = <?= json_encode($allergyStr, JSON_UNESCAPED_UNICODE) ?>;
const hasAllergyFlag = <?= $hasAllergy ? 'true' : 'false' ?>;
const medCatalogData = <?= json_encode(array_values(array_map(fn($m) => [
    'id' => (int)$m['id'],
    'name' => $m['name'],
    'active_ingredient' => $m['active_ingredient'] ?? '',
    'stock_qty' => (int)($m['stock_qty'] ?? 0),
    'unit' => $m['default_unit'],
    'dosage_form' => $m['dosage_form'] ?? '',
    'default_usage' => $m['default_usage'] ?? '',
], $medications)), JSON_UNESCAPED_UNICODE) ?>;

function kcNormVi(str) {
    return (str || '').toString().toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd').trim();
}

function kcFilterMeds(q) {
    const n = kcNormVi(q);
    document.querySelectorAll('.med-pick-row').forEach(r => {
        const hay = kcNormVi(r.dataset.search || '');
        r.classList.toggle('hidden', n !== '' && !hay.includes(n));
    });
}

function kcFindCatalogMed(medId, name) {
    const idNum = Number(medId || 0);
    if (idNum > 0) {
        const byId = medCatalogData.find(m => m.id === idNum);
        if (byId) return byId;
    }
    const nm = kcNormVi(name);
    if (!nm) return null;
    return medCatalogData.find(m => kcNormVi(m.name) === nm || nm.includes(kcNormVi(m.name))) || null;
}

function kcAddDrugRow(item) {
    const cat = kcFindCatalogMed(item.med_id, item.name);
    const activeIng = item.active_ingredient || (cat ? cat.active_ingredient : '');
    const stockQty = cat ? Number(cat.stock_qty) : (typeof item.stock_qty === 'number' ? item.stock_qty : 999);
    if (cat && stockQty <= 0) {
        if (typeof showToast === 'function') {
            showToast('Thuốc đã hết', 'Thuốc "' + (item.name || cat.name) + '" đã hết tồn kho trong phòng khám, không thể chọn.', 'error');
        } else {
            alert('Thuốc đã hết: ' + (item.name || cat.name));
        }
        return;
    }
    const i = rxIdx++;
    const container = document.getElementById('rx-rows');
    const medId = Number(item.med_id || (cat ? cat.id : 0));
    const daysVal = Math.max(1, Number(item.days || 5));
    const nameLocked = medId > 0;

    container.insertAdjacentHTML('beforeend', `
        <div class="rx-row p-3 rounded-2xl border border-dominant-border bg-dominant-bg/50 space-y-2 text-[11px]"
             data-ingredient="${escapeHtml(activeIng)}" data-stock="${stockQty}">
            <input type="hidden" name="medications[${i}][med_id]" value="${medId}">
            <input type="hidden" name="medications[${i}][active_ingredient]" value="${escapeHtml(activeIng)}">

            <div class="flex items-center gap-2">
                <i data-lucide="${nameLocked ? 'lock' : 'pill'}" class="w-3.5 h-3.5 text-secondary shrink-0"></i>
                <input type="text" name="medications[${i}][name]" value="${escapeHtml(item.name || '')}" required
                       ${nameLocked ? 'readonly title="Tên thuốc lấy theo danh mục đã chọn — không chỉnh sửa được để đảm bảo đúng giá & tồn kho. Nếu muốn đổi thuốc, hãy Xóa dòng này rồi chọn lại từ danh mục bên trái."' : 'oninput="kcCheckAllergies()" placeholder="Tên thuốc *"'}
                       class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg border font-bold text-xs ${nameLocked ? 'border-dominant-border bg-slate-100 text-slate-700 cursor-not-allowed' : 'border-dominant-border bg-white text-slate-900 focus:outline-none focus:border-secondary'}">
                <button type="button" onclick="this.closest('.rx-row').remove(); kcCheckAllergies()"
                        class="shrink-0 px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-100 bg-rose-50 font-bold text-[11px] cursor-pointer">Xóa</button>
            </div>

            <div class="grid grid-cols-3 gap-1.5">
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wide mb-0.5">Số lượng</label>
                    <input type="number" min="1" name="medications[${i}][qty]" value="${Math.max(1, Number(item.qty || 1))}"
                           oninput="kcCheckAllergies()"
                           class="w-full px-2 py-1.5 rounded-lg border border-dominant-border bg-white font-bold text-center text-xs focus:outline-none focus:border-secondary">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wide mb-0.5">Đơn vị</label>
                    <input type="text" name="medications[${i}][unit]" value="${escapeHtml(item.unit || 'Gói')}"
                           placeholder="Gói/Viên..."
                           class="w-full px-2 py-1.5 rounded-lg border border-dominant-border bg-white text-center text-xs focus:outline-none focus:border-secondary">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wide mb-0.5">Số ngày uống</label>
                    <input type="number" min="1" max="60" name="medications[${i}][days]" value="${daysVal}"
                           class="w-full px-2 py-1.5 rounded-lg border border-dominant-border bg-white font-semibold text-center text-xs focus:outline-none focus:border-secondary">
                </div>
            </div>

            <div>
                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wide mb-0.5">Liều dùng &amp; cách uống <span class="text-red-500">*</span></label>
                <textarea name="medications[${i}][usage]" required rows="1"
                       placeholder="VD: Uống 1 gói/lần x 2 lần/ngày"
                       class="kc-autogrow w-full px-2.5 py-1.5 rounded-lg border border-dominant-border bg-white text-[11px] resize-none overflow-hidden focus:outline-none focus:border-secondary">${escapeHtml(item.usage || '')}</textarea>
            </div>
            <div>
                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wide mb-0.5">Ghi chú thêm <span class="normal-case font-normal text-slate-400">(tùy chọn)</span></label>
                <textarea name="medications[${i}][note]" rows="1"
                       placeholder="VD: Uống sau ăn, chỉ dùng khi sốt ≥ 38.5°C..."
                       class="kc-autogrow w-full px-2.5 py-1.5 rounded-lg border border-dominant-border bg-white text-[11px] text-slate-600 resize-none overflow-hidden focus:outline-none focus:border-secondary">${escapeHtml(item.note || '')}</textarea>
            </div>
        </div>
    `);
    if (typeof window.refreshLucideIcons === 'function') window.refreshLucideIcons();
    if (typeof window.kcInitAutoGrow === 'function') window.kcInitAutoGrow(container.lastElementChild);
    kcCheckAllergies();
}

function kcApplyTemplate(tpl) {
    (tpl.medications || []).forEach(m => kcAddDrugRow(m));
    if (tpl.advice) {
        const adviceEl = document.getElementById('rx-advice');
        adviceEl.value = tpl.advice;
        kcAutoGrow(adviceEl);
    }
    if (typeof showToast === 'function') showToast('Đã nạp đơn mẫu', tpl.name, 'success');
}

function kcCheckAllergies() {
    const rows = Array.from(document.querySelectorAll('#rx-rows .rx-row'));
    const countBadge = document.getElementById('rx-count-badge');
    const emptyHint = document.getElementById('rx-empty-hint');
    if (countBadge) countBadge.textContent = `${rows.length} thuốc`;
    if (emptyHint) emptyHint.classList.toggle('hidden', rows.length > 0);

    const warnings = [];
    const ingMap = {};
    const allergyNorm = kcNormVi(allergyText);
    const allergyTokens = allergyNorm.split(/[,;/\s]+/).filter(t => t.length >= 4);
    const penAllergic = hasAllergyFlag && (allergyNorm.includes('penicillin') || allergyNorm.includes('amox'));

    rows.forEach(row => {
        const drugName = row.querySelector('input[name$="[name]"]')?.value || '';
        const ing = row.dataset.ingredient || row.querySelector('input[name$="[active_ingredient]"]')?.value || '';
        const qty = Number(row.querySelector('input[name$="[qty]"]')?.value || 1);
        const stock = Number(row.dataset.stock || 999);
        const hay = kcNormVi(drugName + ' ' + ing);

        // 1. Kiểm tra dị ứng
        let allergyHit = false;
        if (penAllergic && (hay.includes('amox') || hay.includes('augmentin') || hay.includes('ampicil') || hay.includes('penicil'))) {
            allergyHit = true;
        } else if (hasAllergyFlag) {
            allergyHit = allergyTokens.some(tok => hay.includes(tok));
        }
        if (allergyHit) {
            warnings.push(`<strong>Cảnh báo dị ứng:</strong> Thuốc <em>${escapeHtml(drugName)}</em> có nguy cơ trùng tiền sử dị ứng (${escapeHtml(allergyText)}).`);
        }

        // 2. Gom nhóm kiểm tra trùng hoạt chất
        const cleanIng = kcNormVi(ing);
        if (cleanIng !== '' && cleanIng !== 'khac') {
            if (!ingMap[cleanIng]) ingMap[cleanIng] = { label: ing, drugs: [] };
            ingMap[cleanIng].drugs.push(drugName);
        }

        // 3. Kiểm tra tồn kho lô thuốc
        if (stock <= 0) {
            warnings.push(`<strong>Hết tồn kho tại quầy Dược:</strong> <em>${escapeHtml(drugName)}</em> hiện còn 0 — bác sĩ cân nhắc đổi thuốc tương đương hoặc ghi chú mua ngoài.`);
        } else if (qty > stock) {
            warnings.push(`<strong>Vượt tồn kho:</strong> <em>${escapeHtml(drugName)}</em> kê SL ${qty} nhưng kho chỉ còn ${stock}.`);
        }
    });

    Object.values(ingMap).forEach(entry => {
        if (entry.drugs.length > 1) {
            warnings.push(`<strong>Trùng hoạt chất (${escapeHtml(entry.label)}):</strong> ${entry.drugs.map(escapeHtml).join(' + ')}. Vui lòng rà soát liều tổng tránh quá liều.`);
        }
    });

    const box = document.getElementById('cdss-allergy-banner');
    const msg = document.getElementById('cdss-allergy-msg');
    if (warnings.length > 0) {
        msg.innerHTML = warnings.map(w => `<li>${w}</li>`).join('');
        box.classList.remove('hidden');
    } else {
        msg.innerHTML = '';
        box.classList.add('hidden');
    }
}

document.getElementById('formPrescriptionStep3')?.addEventListener('submit', function (e) {
    const rows = Array.from(document.querySelectorAll('#rx-rows .rx-row'));
    for (const r of rows) {
        const st = Number(r.dataset.stock ?? 999);
        const qty = Number(r.querySelector('input[name$="[qty]"]')?.value || 1);
        const nm = r.querySelector('input[name$="[name]"]')?.value || 'Thuốc';
        if (st <= 0) {
            e.preventDefault();
            showToast('Thuốc đã hết', `Thuốc "${nm}" đã hết trong kho, vui lòng xóa trước khi chốt bệnh án.`, 'error');
            return;
        }
        if (qty > st) {
            e.preventDefault();
            showToast('Vượt tồn kho', `Thuốc "${nm}" chỉ còn ${st} trong kho.`, 'error');
            return;
        }
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const initMeds = <?= json_encode($draftMeds, JSON_UNESCAPED_UNICODE) ?>;
    initMeds.forEach(m => {
        const cat = kcFindCatalogMed(m.med_id, m.name);
        if (cat && Number(cat.stock_qty) <= 0) {
            showToast('Thuốc đã hết', `Thuốc "${m.name}" trong đơn nháp hiện đã hết tồn kho — đã tự động bỏ qua.`, 'warning');
            return;
        }
        kcAddDrugRow(m);
    });
    kcCheckAllergies();

    if (window.KidCareAiScribe) {
        KidCareAiScribe.init({
            step: 3,
            patientId: <?= $pid ?>,
            services: [],
            medications: medCatalogData,
            onApplyStep3: function (st) {
                if (st.diagnoses && st.diagnoses.length) {
                    const diagInp = document.querySelector('#formPrescriptionStep3 [name="diagnosis"]');
                    if (diagInp) { diagInp.value = st.diagnoses.join('; '); kcAutoGrow(diagInp); }
                }
                if (st.medIds && st.medIds.length) {
                    st.medIds.forEach(mid => {
                        const m = medCatalogData.find(x => x.id === Number(mid));
                        if (m) {
                            kcAddDrugRow({
                                med_id: m.id,
                                name: m.name,
                                active_ingredient: m.active_ingredient,
                                stock_qty: m.stock_qty,
                                unit: m.unit,
                                qty: m.dosage_form === 'SIRO_NUOC' ? 1 : 6,
                                days: 5,
                                usage: m.default_usage,
                                note: ''
                            });
                        }
                    });
                }
                if (typeof showToast === 'function') showToast('Hỗ trợ kê đơn', 'Đã áp dụng thuốc gợi ý vào đơn.', 'success');
            }
        });
    }
});
</script>
<script src="public/js/ai_scribe.js"></script>
