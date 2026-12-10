<?php
$pid = (int)($patient['patient_id'] ?? 1);
$weightKg = max(3.0, (float)($patient['weight'] ?? 12.0));
$allergyStr = (string)($patient['allergy'] ?? 'Không ghi nhận');
$hasPenicillinAllergy = stripos($allergyStr, 'penicillin') !== false || stripos($allergyStr, 'amox') !== false;
$draftMeds = array_values((array)($draft['medications'] ?? []));
?>
<div class="space-y-6">
    <!-- Stepper -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= $pid ?>" class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold">✓ 1. Thông tin bé</a>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid ?>" class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold">✓ 2. Khám &amp; CLS</a>
            <span class="text-slate-300">→</span>
            <span class="px-4 py-2 rounded-xl bg-secondary text-white font-bold shadow-sm">3. Kê đơn Smart Dosing &amp; Hoàn tất</span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-secondary">
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid ?>" class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-slate-600 hover:text-secondary">← Quay lại Bước 2</a>
            <a href="index.php?page=doctor&action=dashboard" class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-slate-600 hover:text-secondary">Danh sách ca</a>
            <?php $pDisplay = preg_match('/^Bé\s+/iu', (string)$patient['patient_name']) ? $patient['patient_name'] : ('Bé ' . $patient['patient_name']); ?>
            <?= htmlspecialchars($pDisplay) ?> · <strong><?= $weightKg ?> kg</strong>
            <?php if ($hasPenicillinAllergy): ?>
                <span class="ml-2 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 border border-rose-200">Dị ứng Penicillin</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($pendingClsServices)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4 text-xs text-amber-900">
            <div>
                <div class="font-bold text-sm">Chốt chặn An toàn Lâm sàng: Vẫn còn dịch vụ CLS đang chờ kết quả!</div>
                <div>Vui lòng chờ hoặc cập nhật kết quả trước khi kết thúc ca: <strong><?= htmlspecialchars(implode(', ', array_column($pendingClsServices, 'name'))) ?></strong></div>
            </div>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid ?>" class="px-4 py-2 rounded-xl bg-amber-600 text-white font-bold">Quay lại Bước 2 →</a>
        </div>
    <?php endif; ?>

    <!-- Allergy CDSS Banner (Dynamic) -->
    <div id="cdss-allergy-banner" class="hidden bg-rose-50 border border-rose-300 rounded-3xl p-5 text-xs text-rose-900">
        <div class="font-bold text-sm flex items-center gap-2 text-rose-700"><i data-lucide="alert-triangle" class="w-4 h-4"></i> Cảnh báo Tương tác / Dị ứng Thuốc (CDSS)</div>
        <div id="cdss-allergy-msg" class="mt-1"></div>
    </div>

    <!-- AI Scribe Cross-Step Active Banner -->
    <div id="aiActiveBanner" class="d-none bg-teal-50 border border-teal-200 rounded-3xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2">
            <span id="aiBannerDot" class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
            <strong id="aiBannerStatusText" class="text-accent-teal">Gợi ý từ AI Scribe</strong>
            <span id="aiBannerSnippet" class="text-slate-600"></span>
        </div>
        <div class="flex gap-2">
            <button type="button" id="btnAiApplyStep3" class="px-3 py-1.5 rounded-xl bg-accent-teal text-white font-bold">Áp dụng thuốc AI gợi ý</button>
            <button type="button" id="btnAiStopFromStep" class="px-3 py-1.5 rounded-xl border border-teal-300 text-teal-800 font-semibold">Đóng gợi ý</button>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Smart Dosing Drug Picker + Templates -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Templates -->
            <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider text-secondary">Nạp Đơn Thuốc Mẫu (1 chạm)</div>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($templates as $tpl): ?>
                        <button type="button" onclick='kcApplyTemplate(<?= json_encode($tpl, JSON_UNESCAPED_UNICODE) ?>)'
                            class="px-3 py-2 rounded-xl bg-secondary-light text-secondary text-xs font-bold hover:bg-secondary hover:text-white transition text-left">
                            + <?= htmlspecialchars($tpl['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Drug Catalog Search -->
            <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-secondary">Kho Thuốc Smart Dosing (FEFO)</span>
                    <input type="search" oninput="kcFilterMeds(this.value)" placeholder="Tìm tên / hoạt chất..." class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs w-40">
                </div>
                <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                    <?php foreach ($medications as $m):
                        $doseMg = $m['dose_mg_per_kg'] > 0 ? round($m['dose_mg_per_kg'] * $weightKg) : 0;
                        $mlDose = ($doseMg > 0 && $m['concentration_mg_ml'] > 0) ? round($doseMg / $m['concentration_mg_ml'], 1) : 0;
                        $smartHint = $doseMg > 0
                            ? ($mlDose > 0 ? "Liều Smart Dosing: {$mlDose} ml/lần ({$doseMg}mg cho {$weightKg}kg)" : "Liều gợi ý: ~{$doseMg}mg/lần theo cân nặng {$weightKg}kg")
                            : $m['default_usage'];
                    ?>
                        <div class="med-pick-row p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-2 text-xs"
                             data-search="<?= htmlspecialchars(mb_strtolower($m['name'] . ' ' . $m['active_ingredient'] . ' ' . $m['group'])) ?>">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($m['name']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= htmlspecialchars($m['active_ingredient']) ?> · Tồn FEFO: <strong><?= (int)$m['stock_qty'] ?> <?= htmlspecialchars($m['default_unit']) ?></strong></div>
                                <div class="text-[11px] text-accent-teal font-semibold mt-0.5"><?= htmlspecialchars($smartHint) ?></div>
                            </div>
                            <button type="button" onclick='kcAddDrugRow(<?= json_encode([
                                "med_id" => $m["id"],
                                "name" => $m["name"],
                                "active_ingredient" => $m["active_ingredient"],
                                "unit" => $m["default_unit"],
                                "qty" => $m["dosage_form"] === "SIRO_NUOC" ? 1 : 6,
                                "usage" => $smartHint,
                                "note" => $m["default_usage"]
                            ], JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold shrink-0">+ Kê</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Prescription Form & Finalize -->
        <form id="formPrescriptionStep3" method="POST" action="index.php?page=doctor&action=finishExamination" class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-5">
            <?= csrf_field() ?>
            <input type="hidden" name="patient_id" value="<?= $pid ?>">
            <input type="hidden" name="emr_id" value="<?= (int)($patient['emr_id'] ?? 0) ?>">

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-secondary mb-1.5">Chẩn đoán cuối cùng</label>
                <input type="text" name="diagnosis" value="<?= htmlspecialchars($draft['diagnosis'] ?? ($patient['diagnosis'] ?? 'Viêm đường hô hấp trên')) ?>" required
                    class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm font-bold text-slate-900">
            </div>

            <!-- Selected Medications List -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold uppercase tracking-wider text-secondary">Danh Sách Thuốc Trong Đơn</label>
                    <span class="text-[11px] text-slate-500">Tự động liên thông sang Thu ngân &amp; Quầy Dược</span>
                </div>
                <div id="rx-rows" class="space-y-2.5"></div>
            </div>

            <!-- Follow-up & Doctor Advice -->
            <div class="grid sm:grid-cols-3 gap-4 pt-4 border-t border-dominant-border text-xs">
                <div>
                    <label class="font-bold block mb-1.5">Ngày hẹn tái khám (nếu có)</label>
                    <input type="date" name="follow_up_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div>
                    <label class="font-bold block mb-1.5">Ca tái khám dự kiến</label>
                    <select name="follow_up_period" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="morning">Ca Sáng (08:00 - 11:00)</option>
                        <option value="afternoon">Ca Chiều (14:00 - 17:00)</option>
                        <option value="evening">Ca Tối (18:00 - 20:00)</option>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1.5">Hoặc ghi chú hẹn tái khám</label>
                    <select name="follow_up" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <option value="Tái khám sau 3 ngày">Tái khám sau 3 ngày</option>
                        <option value="Tái khám sau 5 ngày">Tái khám sau 5 ngày</option>
                        <option value="Không hẹn tái khám">Không hẹn tái khám</option>
                    </select>
                </div>
            </div>
            <div class="text-xs">
                <label class="font-bold block mb-1.5">Lời dặn dò Phụ huynh</label>
                <textarea name="advice" id="rx-advice" rows="2" placeholder="VD: Bù đủ nước, theo dõi nhiệt độ 4h/lần..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"><?= htmlspecialchars($draft['advice'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="w-full py-4 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-xl shadow-orange-500/25 transition flex items-center justify-center gap-2">
                <i data-lucide="check-circle-2" class="w-5 h-5"></i> Kết Thúc Ca Khám &amp; Phát Đơn Thuốc / Hóa Đơn
            </button>
        </form>
    </div>
</div>

<script>
let rxIdx = 0;
const hasPenAllergy = <?= $hasPenicillinAllergy ? 'true' : 'false' ?>;
const allergyText = <?= json_encode($allergyStr, JSON_UNESCAPED_UNICODE) ?>;

function kcFilterMeds(q) {
    const n = (q || '').trim().toLowerCase();
    document.querySelectorAll('.med-pick-row').forEach(r => {
        r.classList.toggle('hidden', n !== '' && !(r.dataset.search || '').includes(n));
    });
}
function kcAddDrugRow(item) {
    const i = rxIdx++;
    const container = document.getElementById('rx-rows');
    container.insertAdjacentHTML('beforeend', `
        <div class="rx-row p-3.5 rounded-2xl border border-dominant-border bg-dominant-bg/50 space-y-2 text-xs">
            <input type="hidden" name="medications[${i}][med_id]" value="${item.med_id || 0}">
            <div class="flex items-center justify-between gap-2">
                <input type="text" name="medications[${i}][name]" value="${escapeHtml(item.name)}" required class="font-bold text-sm text-slate-900 bg-transparent border-b border-transparent focus:border-secondary focus:outline-none flex-1">
                <button type="button" onclick="this.closest('.rx-row').remove(); kcCheckAllergies()" class="text-red-600 font-bold hover:underline">Xóa</button>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="text-[10px] text-slate-500">Số lượng</label><input type="number" min="1" name="medications[${i}][qty]" value="${item.qty || 1}" class="w-full px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white font-bold"></div>
                <div><label class="text-[10px] text-slate-500">Đơn vị</label><input type="text" name="medications[${i}][unit]" value="${escapeHtml(item.unit || 'Gói')}" class="w-full px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white"></div>
                <div><label class="text-[10px] text-slate-500">Ghi chú</label><input type="text" name="medications[${i}][note]" value="${escapeHtml(item.note || '')}" class="w-full px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white"></div>
            </div>
            <div><label class="text-[10px] text-slate-500">Cách dùng / Liều Smart Dosing</label><input type="text" name="medications[${i}][usage]" value="${escapeHtml(item.usage || '')}" class="w-full px-2.5 py-1.5 rounded-xl border border-dominant-border bg-white"></div>
        </div>
    `);
    kcCheckAllergies();
}
function kcApplyTemplate(tpl) {
    (tpl.medications || []).forEach(m => kcAddDrugRow(m));
    if (tpl.advice) document.getElementById('rx-advice').value = tpl.advice;
    showToast('Đã nạp đơn mẫu', tpl.name, 'success');
}
function kcCheckAllergies() {
    const names = Array.from(document.querySelectorAll('#rx-rows input[name$="[name]"]')).map(i => i.value.toLowerCase());
    const hitPen = hasPenAllergy && names.some(n => n.includes('augmentin') || n.includes('amox'));
    const box = document.getElementById('cdss-allergy-banner');
    const msg = document.getElementById('cdss-allergy-msg');
    if (hitPen) {
        msg.textContent = `Bé có tiền sử (${allergyText}) và đơn hiện tại chứa thuốc nhóm Penicillin. Vui lòng cân nhắc đổi sang nhóm khác nếu không có chỉ định đặc biệt.`;
        box.classList.remove('hidden');
    } else {
        box.classList.add('hidden');
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const initMeds = <?= json_encode($draftMeds, JSON_UNESCAPED_UNICODE) ?>;
    initMeds.forEach(m => kcAddDrugRow(m));
    const medCatalog = <?= json_encode(array_values(array_map(fn($m) => ['id' => (int)$m['id'], 'name' => $m['name'], 'active_ingredient' => $m['active_ingredient'], 'unit' => $m['default_unit'], 'dosage_form' => $m['dosage_form'], 'default_usage' => $m['default_usage']], $medications)), JSON_UNESCAPED_UNICODE) ?>;
    if (window.KidCareAiScribe) {
        KidCareAiScribe.init({
            step: 3,
            patientId: <?= $pid ?>,
            services: [],
            medications: medCatalog,
            onApplyStep3: function (st) {
                if (st.diagnoses && st.diagnoses.length) {
                    const diagInp = document.querySelector('#formPrescriptionStep3 input[name="diagnosis"]');
                    if (diagInp) diagInp.value = st.diagnoses.join('; ');
                }
                if (st.medIds && st.medIds.length) {
                    st.medIds.forEach(mid => {
                        const m = medCatalog.find(x => x.id === Number(mid));
                        if (m) {
                            kcAddDrugRow({
                                med_id: m.id,
                                name: m.name,
                                active_ingredient: m.active_ingredient,
                                unit: m.unit,
                                qty: m.dosage_form === 'SIRO_NUOC' ? 1 : 6,
                                usage: m.default_usage,
                                note: ''
                            });
                        }
                    });
                }
                showToast('AI Scribe', 'Đã áp dụng thuốc AI gợi ý vào đơn.', 'success');
            }
        });
    }
});
</script>
<script src="public/js/ai_scribe.js"></script>
