<?php
$pid = (int)($patient['patient_id'] ?? 1);
$emrIdParam = !empty($patient['emr_id']) ? '&emr_id=' . (int)$patient['emr_id'] : '';
$allergyText = trim((string)($patient['allergy'] ?? 'Không ghi nhận'));
$allergyLower = mb_strtolower($allergyText, 'UTF-8');
$hasAllergy = !in_array($allergyLower, ['không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', ''], true);
$conditionText = trim((string)($patient['condition'] ?? ($patientFull['condition'] ?? 'Không có')));
$nationalIdVal = trim((string)($patient['national_id'] ?? ($patientFull['national_id'] ?? '')));
$bloodTypeVal = trim((string)($patient['blood_type'] ?? ($patientFull['blood_type'] ?? 'O+')));
?>
<div class="space-y-6">
    <!-- 3-Step Clinical Stepper -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold shadow-sm">1. Hồ sơ &amp; Sinh hiệu</a>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-dominant-bg text-slate-600 font-semibold hover:bg-secondary-light">2. Khám &amp; Chỉ định CLS</a>
            <span class="text-slate-300">→</span>
            <a href="index.php?page=doctor&action=prescription&patient_id=<?= $pid . $emrIdParam ?>" class="px-4 py-2 rounded-xl bg-dominant-bg text-slate-600 font-semibold hover:bg-secondary-light">3. Kê đơn &amp; Kết thúc</a>
        </div>
        <div class="flex items-center gap-3">
            <a href="index.php?page=doctor&action=dashboard" class="text-xs font-bold text-slate-500 hover:text-secondary">← Danh sách ca khám</a>
        </div>
    </div>

    <?php if (($msg ?? '') === 'profile_saved'): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>Đã lưu cập nhật Sinh hiệu thực tế &amp; Ghi chú Bước 1!</span>
        </div>
    <?php endif; ?>

    <?php if ($hasAllergy): ?>
        <div class="bg-rose-50 border border-rose-300 rounded-3xl p-4 flex items-start gap-3 text-rose-900">
            <div class="w-9 h-9 rounded-2xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
            </div>
            <div>
                <div class="font-display font-bold text-sm">Cảnh báo Tiền sử Dị ứng [Khóa an toàn CDSS]</div>
                <div class="text-xs mt-0.5">Bệnh nhi có ghi nhận: <strong class="text-rose-700"><?= htmlspecialchars($allergyText) ?></strong>. Hệ thống tự động khóa chỉnh sửa trường này tại Bước 1 và cảnh báo ở Bước 3.</div>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Locked Identity/Safety Card + Step 1 Editable Vitals Form -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Hồ sơ, Dị ứng, Bệnh nền [Tự động], [Khóa] -->
            <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-dominant-border">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-extrabold text-lg flex items-center justify-center shrink-0">
                            <?= htmlspecialchars(ClinicService::makeInitials($patient['patient_name'] ?? 'BN')) ?>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display font-extrabold text-lg text-slate-900"><?= htmlspecialchars($patient['patient_name']) ?></h2>
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold whitespace-nowrap"><?= htmlspecialchars($patient['patient_code'] ?? ('#' . $pid)) ?></span>
                                <span class="px-2 py-0.5 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-bold text-slate-600">Nhóm máu: <?= htmlspecialchars($bloodTypeVal) ?></span>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                <?= htmlspecialchars($patient['gender']) ?> · <?= htmlspecialchars($patient['age_text']) ?> · PH: <strong><?= htmlspecialchars($patient['parent_name']) ?></strong> (<?= htmlspecialchars($patient['phone']) ?>)
                            </div>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold flex items-center gap-1 whitespace-nowrap">
                        <i data-lucide="lock" class="w-3 h-3"></i> Hồ sơ · Tự động · Khóa
                    </span>
                </div>

                <!-- Locked Safety Strip: Dị ứng & Bệnh nền [Khóa] -->
                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-2xl border <?= $hasAllergy ? 'bg-rose-50/80 border-rose-200 text-rose-900' : 'bg-slate-50 border-slate-200 text-slate-700' ?>">
                        <div class="font-bold flex items-center justify-between gap-1 mb-0.5">
                            <span>Tiền sử Dị ứng</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/80 border border-current/20">Khóa</span>
                        </div>
                        <div class="font-semibold"><?= htmlspecialchars($allergyText) ?></div>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-slate-700">
                        <div class="font-bold flex items-center justify-between gap-1 mb-0.5">
                            <span>Bệnh nền / Tiền sử y khoa</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-white border border-slate-200">Khóa</span>
                        </div>
                        <div class="font-semibold"><?= htmlspecialchars($conditionText) ?></div>
                    </div>
                </div>

                <!-- Reception & Parent Notes [Khóa tham chiếu] -->
                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-2xl bg-sky-50/70 border border-sky-200 space-y-1">
                        <div class="font-bold text-secondary flex items-center gap-1.5"><i data-lucide="message-square-heart" class="w-3.5 h-3.5"></i> Dặn dò từ Phụ huynh</div>
                        <div class="text-slate-700 leading-relaxed"><?= !empty($patient['customer_note']) ? htmlspecialchars($patient['customer_note']) : '<span class="text-slate-400 italic">Không có dặn dò riêng.</span>' ?></div>
                    </div>
                    <div class="p-3 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-1">
                        <div class="font-bold text-amber-900 flex items-center gap-1.5"><i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i> Triệu chứng ban đầu (Lễ tân)</div>
                        <div class="text-slate-800 font-medium"><?= htmlspecialchars($patient['clinical_symptoms'] ?? ($patient['reason'] ?? '')) ?></div>
                        <?php if (!empty($patient['staff_note'])): ?>
                            <div class="text-[11px] text-amber-800">Quầy tiếp nhận: <?= htmlspecialchars($patient['staff_note']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Form 2: Cập nhật Sinh hiệu thực tế & Ghi chú Bước 1 -->
            <form method="POST" action="index.php?page=doctor&action=savePatientProfile" class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4 text-xs">
                <input type="hidden" name="patient_id" value="<?= $pid ?>">
                <?php if (!empty($patient['emr_id'])): ?>
                    <input type="hidden" name="emr_id" value="<?= (int)$patient['emr_id'] ?>">
                <?php endif; ?>

                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-dominant-border">
                    <h3 class="font-display font-bold text-base text-secondary flex items-center gap-2">
                        <i data-lucide="activity" class="w-4 h-4 text-accent"></i> Cập Nhật Sinh Hiệu Thực Tế &amp; Ghi Chú Bước 1
                    </h3>
                    <span class="text-[11px] text-slate-400">Cân nặng dùng cho Smart Dosing ở Bước 3</span>
                </div>

                <!-- Required positive vitals + SpO2/Nhịp thở + Mã định danh -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Cân nặng (kg) <span class="text-red-500">*</span></label>
                        <input type="number" step="0.1" min="0.5" max="150" required name="weight" value="<?= htmlspecialchars($patient['weight']) ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs font-bold text-secondary">
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Chiều cao (cm) <span class="text-red-500">*</span></label>
                        <input type="number" step="0.5" min="30" max="220" required name="height" value="<?= htmlspecialchars($patient['height']) ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs font-bold text-secondary">
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Thân nhiệt (°C) <span class="text-red-500">*</span></label>
                        <input type="number" step="0.1" min="32" max="44" required name="temp" value="<?= htmlspecialchars($patient['temp']) ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs font-bold <?= (float)$patient['temp'] >= 38 ? 'text-red-600' : 'text-emerald-700' ?>">
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">SpO2 (%)</label>
                        <input type="number" min="50" max="100" name="spo2" value="<?= htmlspecialchars($patient['spo2'] ?? '98') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs font-bold">
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Nhịp thở (lần/phút)</label>
                        <input type="number" min="10" max="90" name="nhip_tho" value="<?= htmlspecialchars($patient['nhip_tho'] ?? '28') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs font-bold">
                    </div>
                    <div>
                        <label class="font-bold block mb-1 text-slate-700">Mã định danh <span class="text-slate-400 font-normal">(nếu có)</span></label>
                        <input type="text" name="national_id" value="<?= htmlspecialchars($nationalIdVal) ?>" placeholder="Số định danh cá nhân / BHYT" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-xs font-medium">
                    </div>
                </div>

                <div>
                    <label class="font-bold block mb-1 text-slate-700">Triệu chứng lâm sàng khi tiếp nhận</label>
                    <input type="text" name="clinical_symptoms" value="<?= htmlspecialchars($patient['clinical_symptoms'] ?? ($patient['reason'] ?? '')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs font-medium">
                </div>

                <div>
                    <label class="font-bold block mb-1 text-secondary">Ghi chú Bước 1 <span class="text-slate-400 font-normal">(Tùy chọn — diễn biến khi tiếp nhận vào phòng)</span></label>
                    <textarea name="doctor_note" rows="2" placeholder="Nhận định ban đầu khi bé vào phòng khám, thái độ hợp tác, dấu hiệu sinh tồn..." class="w-full px-3.5 py-2 rounded-xl border border-secondary/30 bg-dominant-bg/30 text-xs"><?= htmlspecialchars($patient['doctor_note'] ?? '') ?></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-dominant-border">
                    <button type="submit" name="next_step" value="patientInfo" class="px-5 py-2.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-xs shadow-sm transition cursor-pointer flex items-center gap-1.5">
                        <i data-lucide="save" class="w-4 h-4"></i> Lưu
                    </button>
                    <button type="submit" name="next_step" value="examinationRecord" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition cursor-pointer flex items-center gap-2">
                        Sang Bước 2 <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Prior Doctor Services in Group + Detailed Past Visits & Vaccination History [Khóa] -->
        <div class="lg:col-span-5 space-y-5">
            <?php if (!empty($groupPriorDoctors)): ?>
                <div class="bg-indigo-50/70 rounded-3xl p-5 border border-indigo-200 shadow-sm space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-display font-bold text-sm text-indigo-900 flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4 text-indigo-600"></i> Dịch vụ &amp; Chẩn đoán Bác sĩ trước trong nhóm
                        </h3>
                        <span class="px-2 py-0.5 rounded bg-white border border-indigo-200 text-[10px] font-bold text-indigo-700">Khóa</span>
                    </div>
                    <div class="space-y-2.5">
                        <?php foreach ($groupPriorDoctors as $gp): ?>
                            <div class="p-3 rounded-2xl bg-white border border-indigo-100 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <strong class="text-indigo-900"><?= htmlspecialchars($gp['doctor']) ?></strong>
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= htmlspecialchars($gp['room']) ?></span>
                                </div>
                                <?php if (!empty($gp['diagnosis'])): ?>
                                    <div class="text-slate-700"><strong>Chẩn đoán:</strong> <?= htmlspecialchars($gp['diagnosis']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($gp['doctor_note'])): ?>
                                    <div class="text-slate-600"><strong>Ghi chú/Lý do chuyển:</strong> <?= htmlspecialchars($gp['doctor_note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($gp['services'])): ?>
                                    <div class="flex flex-wrap gap-1 pt-1">
                                        <?php foreach ($gp['services'] as $gs): ?>
                                            <span class="px-2 py-0.5 rounded bg-dominant-bg border border-dominant-border text-[10px] font-semibold">
                                                <?= htmlspecialchars($gs['name']) ?><?= !empty($gs['result']) ? ': ' . htmlspecialchars($gs['result']) : '' ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-base text-secondary flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-accent"></i> Lịch Sử Khám Chi Tiết (<?= count($pastVisits) ?> đợt)
                    </h3>
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">Khóa</span>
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
