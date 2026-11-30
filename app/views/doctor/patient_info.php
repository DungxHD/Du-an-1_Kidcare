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
        <a href="index.php?page=doctor&action=dashboard" class="text-xs font-bold text-slate-500 hover:text-secondary">← Danh sách ca khám</a>
    </div>

    <?php
    $allergyLower = mb_strtolower($patient['allergy'] ?? '', 'UTF-8');
    $hasAllergy = !in_array($allergyLower, ['không ghi nhận', 'khong ghi nhan', ''], true);
    ?>
    <?php if ($hasAllergy): ?>
        <div class="bg-rose-50 border border-rose-300 rounded-3xl p-5 flex items-start gap-3.5 text-rose-900">
            <div class="w-10 h-10 rounded-2xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                <i data-lucide="shield-alert" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="font-display font-bold text-sm">Cảnh báo Tiền sử Dị ứng (CDSS An toàn Thuốc)</div>
                <div class="text-xs mt-1">Bệnh nhi có ghi nhận: <strong class="text-rose-700"><?= htmlspecialchars($patient['allergy']) ?></strong>. Hệ thống sẽ cảnh báo khi kê đơn hoạt chất liên quan ở Bước 3.</div>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Left Profile & Vitals -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dominant-border">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-secondary text-white font-display font-extrabold text-xl flex items-center justify-center">
                            <?= htmlspecialchars(ClinicService::makeInitials($patient['patient_name'] ?? 'BN')) ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-display font-extrabold text-xl text-slate-900"><?= htmlspecialchars($patient['patient_name']) ?></h2>
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($patient['patient_code'] ?? ('#' . $pid)) ?></span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1"><?= htmlspecialchars($patient['gender']) ?> · Tuổi: <strong><?= htmlspecialchars($patient['age_text']) ?></strong> · Phụ huynh: <strong><?= htmlspecialchars($patient['parent_name']) ?></strong> (<?= htmlspecialchars($patient['phone']) ?>)</div>
                        </div>
                    </div>
                </div>

                <!-- Vitals Recorded at Reception -->
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Chỉ số sinh tồn tiếp đón tại quầy</div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Cân nặng</div>
                            <div class="font-display font-extrabold text-lg text-secondary mt-0.5"><?= htmlspecialchars($patient['weight']) ?> kg</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Chiều cao</div>
                            <div class="font-display font-extrabold text-lg text-secondary mt-0.5"><?= htmlspecialchars($patient['height']) ?> cm</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Thân nhiệt</div>
                            <div class="font-display font-extrabold text-lg <?= (float)$patient['temp'] >= 38 ? 'text-red-600' : 'text-emerald-700' ?> mt-0.5"><?= htmlspecialchars($patient['temp']) ?>°C</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">SpO2 / Nhịp thở</div>
                            <div class="font-display font-extrabold text-lg text-emerald-700 mt-0.5"><?= htmlspecialchars($patient['spo2'] ?? '98') ?>% · <?= htmlspecialchars($patient['nhip_tho'] ?? '28') ?></div>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-secondary-light/50 border border-secondary/15 text-xs space-y-1.5">
                    <div><strong class="text-secondary">Triệu chứng khi đến khám:</strong> <?= htmlspecialchars($patient['reason'] ?? '') ?></div>
                    <div><strong class="text-secondary">Bệnh nền / Yếu tố nguy cơ:</strong> <?= htmlspecialchars($patient['condition'] ?? 'Không có') ?></div>
                </div>

                <div class="flex justify-end pt-2">
                    <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= $pid ?>" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center gap-2">
                        Tiếp tục Bước 2: Khám Lâm Sàng &amp; Chỉ Định CLS <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Right: Past Visits & Vaccination History -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h3 class="font-display font-bold text-base text-secondary">Lịch Sử Khám Trước Đây</h3>
                <?php if (empty($pastVisits)): ?>
                    <p class="text-xs text-slate-400">Lần khám đầu tiên của bé tại hệ thống.</p>
                <?php else: foreach ($pastVisits as $pv): ?>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-xs space-y-1">
                        <div class="flex justify-between font-bold text-slate-800">
                            <span><?= htmlspecialchars($pv['diagnosis']) ?></span>
                            <span class="text-secondary"><?= htmlspecialchars($pv['date']) ?></span>
                        </div>
                        <div class="text-slate-500">Bác sĩ: <?= htmlspecialchars($pv['doctor']) ?></div>
                        <div class="text-slate-700">Đơn thuốc: <?= htmlspecialchars($pv['prescription']) ?></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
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
