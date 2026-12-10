<?php $pid = (int)($patient['patient_id'] ?? 1); ?>
<div class="space-y-6">
    <!-- 3-Step Clinical Stepper -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= $pid ?>" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold shadow-sm">1. Thông tin &amp; Tiền sử</a>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid ?>" class="px-4 py-2 rounded-xl bg-dominant-bg text-slate-600 font-semibold hover:bg-secondary-light">2. Khám &amp; Chỉ định CLS</a>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=prescription&patient_id=<?= $pid ?>" class="px-4 py-2 rounded-xl bg-dominant-bg text-slate-600 font-semibold hover:bg-secondary-light">3. Kê đơn Smart Dosing</a>
        </div>
        <div class="flex items-center gap-3">
            <a href="index.php?page=doctor&action=dashboard" class="text-xs font-bold text-slate-500 hover:text-secondary">← Danh sách ca khám</a>
        </div>
    </div>

    <?php if (($msg ?? '') === 'profile_saved'): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>Đã lưu cập nhật Hồ sơ Bệnh nhi, Triệu chứng lâm sàng &amp; Ghi chú ca bệnh vào SQL!</span>
        </div>
    <?php endif; ?>

    <?php
    $allergyLower = mb_strtolower($patient['allergy'] ?? '', 'UTF-8');
    $hasAllergy = !in_array($allergyLower, ['không ghi nhận', 'khong ghi nhan', ''], true);
    ?>
    <?php if ($hasAllergy): ?>
        <div class="bg-rose-50 border border-rose-300 rounded-3xl p-4 flex items-start gap-3 text-rose-900">
            <div class="w-9 h-9 rounded-2xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
            </div>
            <div>
                <div class="font-display font-bold text-sm">Cảnh báo Tiền sử Dị ứng (CDSS An toàn Thuốc)</div>
                <div class="text-xs mt-0.5">Bệnh nhi có ghi nhận: <strong class="text-rose-700"><?= htmlspecialchars($patient['allergy']) ?></strong>. Hệ thống tự cảnh báo khi kê đơn hoạt chất liên quan ở Bước 3.</div>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Compact Header + Vitals + Clinical Notes + Doctor Edit Form -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Compact Patient Card & Small Vitals Strip -->
            <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-dominant-border">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-extrabold text-lg flex items-center justify-center shrink-0">
                            <?= htmlspecialchars(ClinicService::makeInitials($patient['patient_name'] ?? 'BN')) ?>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display font-extrabold text-lg text-slate-900"><?= htmlspecialchars($patient['patient_name']) ?></h2>
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold whitespace-nowrap"><?= htmlspecialchars($patient['patient_code'] ?? ('#' . $pid)) ?></span>
                                <span class="px-2 py-0.5 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-bold text-slate-600">Nhóm máu: <?= htmlspecialchars($patient['blood_type'] ?? ($patientFull['blood_type'] ?? 'O+')) ?></span>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($patient['gender']) ?> · <?= htmlspecialchars($patient['age_text']) ?> · PH: <strong><?= htmlspecialchars($patient['parent_name']) ?></strong> (<?= htmlspecialchars($patient['phone']) ?>)</div>
                        </div>
                    </div>
                </div>

                <!-- Compact Vitals Bar (Smaller Weight & Temp Footprint) -->
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-3 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border font-semibold text-slate-700">
                        Cân nặng: <strong class="text-secondary"><?= htmlspecialchars($patient['weight']) ?> kg</strong>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border font-semibold text-slate-700">
                        Chiều cao: <strong class="text-secondary"><?= htmlspecialchars($patient['height']) ?> cm</strong>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border font-semibold text-slate-700">
                        Thân nhiệt: <strong class="<?= (float)$patient['temp'] >= 38 ? 'text-red-600' : 'text-emerald-700' ?>"><?= htmlspecialchars($patient['temp']) ?>°C</strong>
                    </span>
                    <?php foreach ((array)($patient['chi_so_mo_rong'] ?? []) as $cs): if (!is_array($cs) || ($cs['gia_tri'] ?? '') === '') continue; ?>
                        <span class="px-3 py-1.5 rounded-xl bg-teal-50/70 border border-teal-200 font-semibold text-teal-900">
                            <?= htmlspecialchars((string)($cs['ten_hien_thi'] ?? '')) ?>: <strong><?= htmlspecialchars((string)$cs['gia_tri']) ?><?= !empty($cs['don_vi']) ? ' ' . htmlspecialchars((string)$cs['don_vi']) : '' ?></strong>
                        </span>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($patient['ghi_chu_ho_so'])): ?>
                    <div class="p-3 rounded-2xl bg-rose-50/80 border border-rose-200 text-xs text-rose-900">
                        <strong>Ghi chú hồ sơ bệnh nhi (Dị ứng / Bệnh nền / Đặc thù):</strong> <?= htmlspecialchars((string)$patient['ghi_chu_ho_so']) ?>
                    </div>
                <?php endif; ?>

                <!-- Separated Notes from Customer & Reception Staff -->
                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-200 space-y-1">
                        <div class="font-bold text-secondary flex items-center gap-1.5"><i data-lucide="message-square-heart" class="w-3.5 h-3.5"></i> Ghi chú Phụ huynh gửi Bác sĩ</div>
                        <div class="text-slate-700 leading-relaxed"><?= !empty($patient['customer_note']) ? htmlspecialchars($patient['customer_note']) : '<span class="text-slate-400 italic">Phụ huynh chưa thêm dặn dò riêng.</span>' ?></div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-1">
                        <div class="font-bold text-amber-900 flex items-center gap-1.5"><i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i> Triệu chứng &amp; Ghi chú Lễ tân</div>
                        <div class="text-slate-800 font-medium"><?= htmlspecialchars($patient['clinical_symptoms'] ?? ($patient['reason'] ?? '')) ?></div>
                        <?php if (!empty($patient['staff_note'])): ?>
                            <div class="text-[11px] text-amber-800">Triage/Quầy: <?= htmlspecialchars($patient['staff_note']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Doctor Editable Clinical Profile & Case Notes Form -->
            <form method="POST" action="index.php?page=doctor&action=savePatientProfile" class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="patient_id" value="<?= $pid ?>">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-dominant-border">
                    <h3 class="font-display font-bold text-base text-secondary flex items-center gap-2">
                        <i data-lucide="file-edit" class="w-4 h-4 text-accent"></i> Chỉnh Sửa Hồ Sơ Bệnh Nhi &amp; Ghi Chú Ca Bệnh
                    </h3>
                    <button type="button" onclick="kcShowFullChildModal()" class="px-3 py-1.5 rounded-xl bg-secondary-light hover:bg-secondary text-secondary hover:text-white text-xs font-bold transition cursor-pointer">
                        👁️ Xem chi tiết bệnh nhi
                    </button>
                </div>

                <!-- Compact Editable Vitals Row -->
                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                    <div>
                        <label class="font-bold block mb-0.5 text-[11px] text-slate-500">Cân nặng (kg)</label>
                        <input type="number" step="0.1" name="weight" value="<?= htmlspecialchars($patient['weight']) ?>" class="w-full px-2.5 py-1.5 rounded-lg border border-dominant-border text-xs font-bold">
                    </div>
                    <div>
                        <label class="font-bold block mb-0.5 text-[11px] text-slate-500">Chiều cao (cm)</label>
                        <input type="number" step="0.5" name="height" value="<?= htmlspecialchars($patient['height']) ?>" class="w-full px-2.5 py-1.5 rounded-lg border border-dominant-border text-xs font-bold">
                    </div>
                    <div>
                        <label class="font-bold block mb-0.5 text-[11px] text-slate-500">Thân nhiệt (°C)</label>
                        <input type="number" step="0.1" name="temp" value="<?= htmlspecialchars($patient['temp']) ?>" class="w-full px-2.5 py-1.5 rounded-lg border border-dominant-border text-xs font-bold">
                    </div>
                    <div>
                        <label class="font-bold block mb-0.5 text-[11px] text-slate-500">SpO2 (%)</label>
                        <input type="number" name="spo2" value="<?= htmlspecialchars($patient['spo2'] ?? '98') ?>" class="w-full px-2.5 py-1.5 rounded-lg border border-dominant-border text-xs font-bold">
                    </div>
                    <div>
                        <label class="font-bold block mb-0.5 text-[11px] text-slate-500">Nhóm máu</label>
                        <select name="blood_type" class="w-full px-2 py-1.5 rounded-lg border border-dominant-border bg-white text-xs font-bold">
                            <?php $btCur = $patient['blood_type'] ?? ($patientFull['blood_type'] ?? 'O+'); foreach (['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $bt): ?>
                                <option value="<?= $bt ?>" <?= $btCur === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Tiền sử Dị ứng (CDSS theo dõi)</label>
                        <input type="text" name="allergy" value="<?= htmlspecialchars($patient['allergy'] ?? 'Không ghi nhận') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Bệnh nền / Tiền sử y khoa</label>
                        <input type="text" name="condition" value="<?= htmlspecialchars($patient['condition'] ?? 'Không có') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                    </div>
                </div>

                <div>
                    <label class="font-bold block mb-1 text-slate-700">Triệu chứng lâm sàng hiện tại</label>
                    <input type="text" name="clinical_symptoms" value="<?= htmlspecialchars($patient['clinical_symptoms'] ?? ($patient['reason'] ?? '')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm font-medium">
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Ghi chú thêm của Phụ huynh / Khách hàng</label>
                        <textarea name="customer_note" rows="2" placeholder="Ghi nhận mong muốn/thói quen của gia đình..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-xs"><?= htmlspecialchars($patient['customer_note'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-secondary">Ghi chú ca bệnh của Bác sĩ (lưu hồ sơ)</label>
                        <textarea name="doctor_note" rows="2" placeholder="Nhận định thực thể, dấu hiệu cảnh báo, theo dõi..." class="w-full px-3.5 py-2 rounded-xl border border-secondary/30 bg-dominant-bg/30 text-xs"><?= htmlspecialchars($patient['doctor_note'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <button type="submit" name="next_step" value="patientInfo" class="px-5 py-2.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5">
                        <i data-lucide="save" class="w-4 h-4"></i> Lưu Chỉnh Sửa Hồ Sơ &amp; Ghi Chú
                    </button>
                    <button type="submit" name="next_step" value="examinationRecord" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center gap-2">
                        Lưu Bước 1 &amp; Sang Bước 2: Khám Lâm Sàng <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Detailed Past Visits & Vaccination History -->
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-base text-secondary flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-accent"></i> Lịch Sử Khám Chi Tiết (<?= count($pastVisits) ?> đợt)
                    </h3>
                </div>
                <?php if (empty($pastVisits)): ?>
                    <p class="text-xs text-slate-400">Lần khám đầu tiên của bé tại hệ thống.</p>
                <?php else: foreach ($pastVisits as $idx => $pv): ?>
                    <details class="group rounded-2xl bg-dominant-bg border border-dominant-border p-4 text-xs space-y-2" <?= $idx === 0 ? 'open' : '' ?>>
                        <summary class="cursor-pointer list-none flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($pv['diagnosis']) ?></div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    <strong class="text-secondary"><?= htmlspecialchars($pv['visit_datetime'] ?? $pv['date']) ?></strong> · <?= htmlspecialchars($pv['doctor']) ?> (<?= htmlspecialchars($pv['room'] ?? 'PK') ?>)
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-white border border-dominant-border text-[10px] font-bold text-secondary shrink-0">Xem chi tiết</span>
                        </summary>
                        <div class="pt-2.5 border-t border-dominant-border/80 space-y-2 text-[11px] text-slate-700">
                            <div class="flex flex-wrap gap-1.5">
                                <span class="px-2 py-0.5 rounded bg-white border border-dominant-border">Nặng: <strong><?= htmlspecialchars($pv['weight'] ?? '') ?> kg</strong></span>
                                <span class="px-2 py-0.5 rounded bg-white border border-dominant-border">Cao: <strong><?= htmlspecialchars($pv['height'] ?? '') ?> cm</strong></span>
                                <span class="px-2 py-0.5 rounded bg-white border border-dominant-border">Nhiệt: <strong><?= htmlspecialchars($pv['temp'] ?? '') ?>°C</strong></span>
                                <span class="px-2 py-0.5 rounded bg-white border border-dominant-border">SpO2: <strong><?= htmlspecialchars($pv['spo2'] ?? '98') ?>%</strong></span>
                            </div>
                            <?php if (!empty($pv['symptoms'])): ?>
                                <div><strong>Triệu chứng lúc khám:</strong> <?= htmlspecialchars($pv['symptoms']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($pv['customer_note'])): ?>
                                <div class="text-sky-800"><strong>Ghi chú phụ huynh:</strong> <?= htmlspecialchars($pv['customer_note']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($pv['doctor_note'])): ?>
                                <div class="text-teal-900 bg-teal-50 border border-teal-200 rounded-xl p-2"><strong>Ghi chú bác sĩ trước:</strong> <?= htmlspecialchars($pv['doctor_note']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($pv['services'])): ?>
                                <div>
                                    <strong>Dịch vụ / CLS đã làm:</strong>
                                    <ul class="mt-1 space-y-1 pl-3 list-disc">
                                        <?php foreach ($pv['services'] as $sv): ?>
                                            <li><strong><?= htmlspecialchars($sv['name']) ?></strong> (<?= htmlspecialchars($sv['room']) ?>): <?= htmlspecialchars($sv['result']) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <div>
                                <strong>Đơn thuốc đã kê:</strong>
                                <?php if (empty($pv['medications'])): ?>
                                    <span class="text-slate-400">Không kê thuốc</span>
                                <?php else: ?>
                                    <div class="mt-1 space-y-1">
                                        <?php foreach ($pv['medications'] as $med): ?>
                                            <div class="p-2 rounded-xl bg-white border border-dominant-border flex justify-between gap-2">
                                                <div>
                                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($med['name']) ?></div>
                                                    <div class="text-[10px] text-slate-500"><?= htmlspecialchars($med['usage']) ?><?= !empty($med['note']) ? ' · ' . htmlspecialchars($med['note']) : '' ?></div>
                                                </div>
                                                <span class="font-bold text-secondary whitespace-nowrap">x<?= (int)$med['qty'] ?> <?= htmlspecialchars($med['unit']) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($pv['advice'])): ?>
                                <div class="text-emerald-800"><strong>Lời dặn:</strong> <?= htmlspecialchars($pv['advice']) ?></div>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; endif; ?>
            </div>

            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-3">
                <h3 class="font-display font-bold text-base text-secondary">Sổ Tiêm Chủng Của Bé</h3>
                <?php $vacs = $patientFull['vaccines'] ?? []; if (empty($vacs)): ?>
                    <p class="text-xs text-slate-400">Chưa ghi nhận mũi tiêm.</p>
                <?php else: foreach ($vacs as $v): ?>
                    <div class="px-3.5 py-2.5 rounded-xl bg-dominant-bg border border-dominant-border text-xs flex justify-between items-center">
                        <span class="font-semibold"><?= htmlspecialchars($v['name']) ?> (<?= htmlspecialchars($v['dose']) ?>)</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]"><?= htmlspecialchars($v['date']) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function kcShowFullChildModal() {
    openModal('Thông tin Chi tiết Bệnh nhi', `
        <div class="grid grid-cols-2 gap-3 text-xs bg-dominant-bg p-4 rounded-2xl border border-dominant-border">
            <div><span class="text-slate-500">Họ tên Bé:</span><br><strong class="text-slate-900"><?= htmlspecialchars($patient['patient_name'] ?? '', ENT_QUOTES) ?></strong></div>
            <div><span class="text-slate-500">Mã BN:</span><br><strong class="text-secondary"><?= htmlspecialchars($patientFull['code'] ?? ('BN-' . $pid), ENT_QUOTES) ?></strong></div>
            <div><span class="text-slate-500">Tuổi / Giới tính:</span><br><strong><?= htmlspecialchars(($patient['age_text'] ?? '') . ' · ' . ($patient['gender'] ?? ''), ENT_QUOTES) ?></strong></div>
            <div><span class="text-slate-500">Nhóm máu:</span><br><strong><?= htmlspecialchars($patient['blood_type'] ?? 'O+', ENT_QUOTES) ?></strong></div>
            <div><span class="text-slate-500">Phụ huynh:</span><br><strong><?= htmlspecialchars($patient['parent_name'] ?? ($patientFull['guardian'] ?? ''), ENT_QUOTES) ?></strong></div>
            <div><span class="text-slate-500">SĐT liên hệ:</span><br><strong><?= htmlspecialchars($patient['phone'] ?? '', ENT_QUOTES) ?></strong></div>
            <div class="col-span-2"><span class="text-slate-500">Dị ứng:</span> <strong class="text-red-600"><?= htmlspecialchars($patient['allergy'] ?? 'Không ghi nhận', ENT_QUOTES) ?></strong></div>
            <div class="col-span-2"><span class="text-slate-500">Bệnh nền / Tiền sử:</span> <strong><?= htmlspecialchars($patient['condition'] ?? 'Không có', ENT_QUOTES) ?></strong></div>
        </div>
    `);
}
</script>