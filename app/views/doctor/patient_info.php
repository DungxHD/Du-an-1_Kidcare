<?php
$pid = (int)($patient['patient_id'] ?? 1);
$emrIdParam = !empty($patient['emr_id']) ? '&emr_id=' . (int)$patient['emr_id'] : '';
$allergyText = trim((string)($patient['allergy'] ?? 'Không ghi nhận'));
$allergyLower = mb_strtolower($allergyText, 'UTF-8');
$hasAllergy = !in_array($allergyLower, ['không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', ''], true);
$conditionText = trim((string)($patient['condition'] ?? ($patientFull['condition'] ?? 'Không có')));
$nationalIdVal = trim((string)($patient['national_id'] ?? ($patientFull['national_id'] ?? '')));
$bloodTypeVal = trim((string)($patient['blood_type'] ?? ($patientFull['blood_type'] ?? 'O+')));
$dobVal = trim((string)($patientFull['dob'] ?? ''));
$relationVal = trim((string)($patientFull['parent_relation'] ?? 'Cha/Mẹ'));
$emailVal = trim((string)($patientFull['email'] ?? ''));
$addressVal = trim((string)($patientFull['address'] ?? ''));
$visitCountVal = (int)($patientFull['visit_count'] ?? 0);
$lastVisitVal = trim((string)($patientFull['last_visit'] ?? '—'));
$pastVisits = $pastVisits ?? [];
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
            <span>Đã lưu sinh hiệu và ghi chú khám tổng quát.</span>
        </div>
    <?php endif; ?>

    <div class="space-y-5">
        <!-- Khám Tổng Quát [Chỉ xem — do lễ tân ghi nhận lúc tiếp nhận] -->
        <form id="step1Form" method="POST" action="index.php?page=doctor&action=savePatientProfile" class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm space-y-4 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="patient_id" value="<?= $pid ?>">
            <?php if (!empty($patient['emr_id'])): ?>
                <input type="hidden" name="emr_id" value="<?= (int)$patient['emr_id'] ?>">
            <?php endif; ?>

            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-dominant-border">
                <h3 class="font-display font-bold text-base text-secondary flex items-center gap-2">
                    <i data-lucide="activity" class="w-4 h-4 text-accent"></i> Khám Tổng Quát
                </h3>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-[11px] font-bold flex items-center gap-1.5">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i> Chỉ xem — do lễ tân ghi nhận khi tiếp nhận
                </span>
            </div>
            <?php if (!empty($patient['vitals_borrowed_from'])): ?>
                <div class="px-3.5 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-[11px] font-semibold flex items-center gap-1.5">
                    <i data-lucide="info" class="w-3.5 h-3.5 shrink-0"></i>
                    Đã lấy sinh hiệu và triệu chứng từ BS <?= htmlspecialchars($patient['vitals_borrowed_from']) ?>.
                </div>
            <?php endif; ?>

            <!-- Sinh hiệu & Nhịp thở + Mã định danh -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label class="font-bold block mb-1 text-slate-700">Cân nặng (kg)</label>
                    <input type="number" step="0.1" min="0.5" max="150" name="weight" value="<?= htmlspecialchars($patient['weight'] ?? '') ?>" placeholder="Chưa ghi nhận" readonly class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-50 text-xs font-bold text-secondary cursor-not-allowed">
                </div>
                <div>
                    <label class="font-bold block mb-1 text-slate-700">Chiều cao (cm)</label>
                    <input type="number" step="0.5" min="30" max="220" name="height" value="<?= htmlspecialchars($patient['height'] ?? '') ?>" placeholder="Chưa ghi nhận" readonly class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-50 text-xs font-bold text-secondary cursor-not-allowed">
                </div>
                <div>
                    <label class="font-bold block mb-1 text-slate-700">Thân nhiệt (°C)</label>
                    <input type="number" step="0.1" min="34" max="43" name="temp" value="<?= htmlspecialchars($patient['temp'] ?? '') ?>" placeholder="Chưa ghi nhận" readonly class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-50 text-xs font-bold cursor-not-allowed <?= (float)($patient['temp'] ?? 0) >= 38 ? 'text-red-600' : 'text-emerald-700' ?>">
                </div>
                <div>
                    <label class="font-bold block mb-1 text-slate-700">Nhịp thở (lần/phút)</label>
                    <input type="number" min="10" max="90" name="nhip_tho" value="<?= htmlspecialchars($patient['nhip_tho'] ?? '28') ?>" readonly class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-50 text-xs font-bold cursor-not-allowed">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-bold block mb-1 text-slate-700">Mã định danh <span class="text-slate-400 font-normal">(nếu có)</span></label>
                    <input type="text" name="national_id" value="<?= htmlspecialchars($nationalIdVal) ?>" placeholder="Chưa ghi nhận" readonly class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-slate-50 text-xs font-medium cursor-not-allowed">
                </div>
            </div>

            <div>
                <label class="font-bold block mb-1 text-slate-700">Ghi chú</label>
                <textarea name="clinical_symptoms" rows="2" placeholder="Chưa ghi nhận" readonly class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-slate-50 text-xs font-medium cursor-not-allowed"><?= htmlspecialchars($patient['clinical_symptoms'] ?? ($patient['reason'] ?? '')) ?></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-dominant-border">
                <?php if (empty($isLocked)): ?>
                    <button type="submit" name="next_step" value="examinationRecord" <?= ClinicService::permLockAttr('doc_patient_info', 'Bước 1 — Sang bước Khám & Chỉ định CLS') ?> class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition cursor-pointer flex items-center gap-2">
                        Khám <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                <?php else: ?>
                    <span class="px-4 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold flex items-center gap-1.5">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i> Ca khám đã hoàn tất — chỉ xem lại
                    </span>
                <?php endif; ?>
            </div>
        </form>

        <!-- Hồ sơ Bệnh nhi chi tiết [Tự động, Khóa] -->
        <details class="group bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm">
            <summary class="list-none cursor-pointer flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-extrabold text-lg flex items-center justify-center shrink-0">
                        <?= htmlspecialchars(ClinicService::makeInitials($patient['patient_name'] ?? 'BN')) ?>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display font-extrabold text-lg text-slate-900"><?= htmlspecialchars($patient['patient_name']) ?></h2>
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold whitespace-nowrap"><?= htmlspecialchars($patient['patient_code'] ?? ('#' . $pid)) ?></span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            <?= htmlspecialchars($patient['gender']) ?> · <?= htmlspecialchars($patient['age_text']) ?>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <?php if ($hasAllergy): ?>
                        <div class="px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 flex items-center gap-1.5 text-[11px] font-bold">
                            <i data-lucide="shield-alert" class="w-3.5 h-3.5 shrink-0 text-rose-600"></i>
                            Cảnh báo dị ứng: <?= htmlspecialchars($allergyText) ?>
                        </div>
                    <?php endif; ?>
                    <div class="w-8 h-8 rounded-xl bg-dominant-bg flex items-center justify-center shrink-0 text-slate-500">
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform group-open:rotate-180"></i>
                    </div>
                </div>
            </summary>

            <div class="space-y-5 pt-5 mt-4 border-t border-dominant-border">
            <!-- Thông tin hành chính -->
            <div>
                <h3 class="font-display font-bold text-xs text-slate-500 uppercase tracking-wide mb-2">Thông tin hành chính</h3>
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500">Ngày sinh</dt>
                        <dd class="font-semibold text-slate-900"><?= htmlspecialchars($dobVal ?: '—') ?></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500">Số lần khám trước / Lần gần nhất</dt>
                        <dd class="font-semibold text-slate-900"><?= (int)$visitCountVal ?> lần · <?= htmlspecialchars($lastVisitVal) ?></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500">Người giám hộ</dt>
                        <dd class="font-semibold text-slate-900"><?= htmlspecialchars($patient['parent_name']) ?> (<?= htmlspecialchars($relationVal) ?>)</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500">Điện thoại</dt>
                        <dd class="font-semibold text-slate-900"><?= htmlspecialchars($patient['phone']) ?></dd>
                    </div>
                </dl>
            </div>

            <!-- Thông tin lâm sàng [Khóa] -->
            <div>
                <h3 class="font-display font-bold text-xs text-slate-500 uppercase tracking-wide mb-2">Thông tin lâm sàng</h3>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500 shrink-0">Tiền sử dị ứng</dt>
                        <dd class="font-bold text-right min-w-0 break-words <?= $hasAllergy ? 'text-rose-700' : 'text-slate-900' ?>"><?= htmlspecialchars($allergyText) ?></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500 shrink-0">Bệnh nền / Tiền sử y khoa</dt>
                        <dd class="font-semibold text-slate-900 text-right min-w-0 break-words"><?= htmlspecialchars($conditionText) ?></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500 shrink-0">Dặn dò từ phụ huynh</dt>
                        <dd class="font-semibold text-slate-900 text-right min-w-0 break-words"><?= !empty($patient['customer_note']) ? htmlspecialchars($patient['customer_note']) : '—' ?></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 py-1.5 border-b border-dominant-border">
                        <dt class="text-slate-500 shrink-0">Triệu chứng ban đầu (Lễ tân)</dt>
                        <dd class="font-semibold text-slate-900 text-right min-w-0 break-words">
                            <?= htmlspecialchars($patient['clinical_symptoms'] ?? ($patient['reason'] ?? '')) ?>
                            <?php if (!empty($patient['staff_note'])): ?>
                                <div class="text-[11px] text-slate-500 font-normal break-words">Quầy tiếp nhận: <?= htmlspecialchars($patient['staff_note']) ?></div>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Lịch sử khám chi tiết [Khóa] -->
            <details class="group/history">
                <summary class="list-none cursor-pointer flex items-center justify-between gap-2">
                    <h3 class="font-display font-bold text-xs text-slate-500 uppercase tracking-wide">Lịch sử khám chi tiết (<?= count($pastVisits) ?> đợt)</h3>
                    <div class="w-7 h-7 rounded-lg bg-dominant-bg flex items-center justify-center shrink-0 text-slate-500">
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform group-open/history:rotate-180"></i>
                    </div>
                </summary>
                <div class="pt-2.5">
                <?php if (empty($pastVisits)): ?>
                    <p class="text-sm text-slate-400">Lần khám đầu tiên của bé tại hệ thống.</p>
                <?php else: ?>
                    <div class="space-y-2.5">
                    <?php foreach ($pastVisits as $idx => $pv): ?>
                        <details class="group rounded-2xl bg-dominant-bg border border-dominant-border p-4 text-xs space-y-2">
                            <summary class="cursor-pointer list-none flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 text-sm break-words"><?= htmlspecialchars($pv['diagnosis']) ?></div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 break-words">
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
                                </div>
                                <?php if (!empty($pv['symptoms'])): ?>
                                    <div class="break-words"><strong>Triệu chứng lúc khám:</strong> <?= htmlspecialchars($pv['symptoms']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($pv['customer_note'])): ?>
                                    <div class="break-words"><strong>Ghi chú phụ huynh:</strong> <?= htmlspecialchars($pv['customer_note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($pv['doctor_note'])): ?>
                                    <div class="bg-white border border-dominant-border rounded-xl p-2 break-words"><strong>Ghi chú bác sĩ trước:</strong> <?= htmlspecialchars($pv['doctor_note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($pv['services'])): ?>
                                    <div>
                                        <strong>Dịch vụ / CLS đã làm:</strong>
                                        <ul class="mt-1 space-y-1 pl-3 list-disc">
                                            <?php foreach ($pv['services'] as $sv): ?>
                                                <li class="break-words"><strong><?= htmlspecialchars($sv['name']) ?></strong> (<?= htmlspecialchars($sv['room']) ?>): <?= htmlspecialchars($sv['result']) ?></li>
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
                                                    <div class="min-w-0 break-words">
                                                        <div class="font-bold text-slate-900"><?= htmlspecialchars($med['name']) ?></div>
                                                        <div class="text-[10px] text-slate-500"><?= htmlspecialchars($med['usage']) ?><?= !empty($med['note']) ? ' · ' . htmlspecialchars($med['note']) : '' ?></div>
                                                    </div>
                                                    <span class="font-bold text-secondary whitespace-nowrap shrink-0">x<?= (int)$med['qty'] ?> <?= htmlspecialchars($med['unit']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($pv['advice'])): ?>
                                    <div class="break-words"><strong>Lời dặn:</strong> <?= htmlspecialchars($pv['advice']) ?></div>
                                <?php endif; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                </div>
            </details>
            </div>
        </details>

    </div>
</div>

