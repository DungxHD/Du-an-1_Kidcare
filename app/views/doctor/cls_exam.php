<?php
$as = $assignment ?? [];
$locked = !empty($isLocked);
$allergy = trim((string)($as['allergy'] ?? ''));
$hasAllergy = $allergy !== '' && !in_array(mb_strtolower($allergy, 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', 'không có'], true);
?>
<div class="space-y-5">
    <?php if (!empty($err)): ?>
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span>
                <?= match ($err) {
                    'cls_need_diagnosis' => 'Vui lòng nhập Chẩn đoán trước khi kết thúc khám CLS.',
                    'cls_already_done' => 'Phiếu CLS này đã được trả kết quả trước đó.',
                    'emr_locked' => 'Bệnh án của bé đã hoàn tất và khóa, không thể cập nhật thêm.',
                    default => 'Thao tác chưa thực hiện được, vui lòng thử lại.',
                } ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Header: quay lại + tiêu đề phiếu CLS -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i data-lucide="microscope" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
                <h2 class="font-display font-extrabold text-base text-secondary truncate">
                    Khám CLS: <?= htmlspecialchars($as['service_name'] ?? '') ?>
                </h2>
                <p class="text-[11px] text-slate-500">
                    Do <strong><?= htmlspecialchars($as['ordering_doctor'] ?? '') ?></strong> (<?= htmlspecialchars($as['ordering_room'] ?? '') ?>) chỉ định ·
                    Buồng thực hiện: <?= htmlspecialchars($as['room'] ?? '') ?>
                </p>
            </div>
        </div>
        <a href="index.php?page=doctor&action=dashboard&tab=cls"
           class="px-3.5 py-2 rounded-xl border border-dominant-border text-slate-600 hover:bg-dominant-bg text-xs font-bold transition flex items-center gap-1.5">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Về danh sách Khám CLS
        </a>
    </div>

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <!-- Thông tin bệnh nhi (chỉ đọc) -->
        <div class="lg:col-span-5 min-w-0 bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-secondary pb-2 border-b border-dominant-border">
                Thông tin bệnh nhi
            </h3>
            <div>
                <div class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($as['patient_name'] ?? '') ?></div>
                <div class="text-[11px] text-slate-500 mt-0.5">
                    <?= htmlspecialchars($as['patient_code'] ?? '') ?> · <?= htmlspecialchars($as['gender'] ?? '') ?> · <?= htmlspecialchars($as['age_text'] ?? '') ?>
                </div>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px]">
                <span class="px-2 py-0.5 rounded-lg bg-dominant-bg border border-dominant-border font-semibold text-slate-700">
                    <?= htmlspecialchars($as['weight'] ?? '0') ?> kg
                </span>
                <span class="px-2 py-0.5 rounded-lg bg-dominant-bg border border-dominant-border font-semibold text-slate-700">
                    <?= htmlspecialchars($as['temp'] ?? '0') ?> °C
                </span>
                <span class="px-2 py-0.5 rounded-lg bg-dominant-bg border border-dominant-border font-semibold text-slate-700">
                    PH: <?= htmlspecialchars($as['parent_name'] ?? '') ?>
                </span>
            </div>
            <?php if ($hasAllergy): ?>
                <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-800 font-bold flex items-start gap-1.5">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                    <span>Dị ứng: <?= htmlspecialchars($allergy) ?></span>
                </div>
            <?php endif; ?>
            <?php if (trim((string)($as['symptoms'] ?? '')) !== ''): ?>
                <div class="p-2.5 rounded-xl bg-dominant-bg/60 border border-dominant-border min-w-0">
                    <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Triệu chứng lâm sàng</div>
                    <div class="text-[11px] text-slate-700 mt-0.5 break-words"><?= htmlspecialchars($as['symptoms']) ?></div>
                </div>
            <?php endif; ?>
            <?php if (trim((string)($as['ordering_diagnosis'] ?? '')) !== ''): ?>
                <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 min-w-0">
                    <div class="text-[10px] font-bold text-sky-700 uppercase tracking-wide">Chẩn đoán sơ bộ của bác sĩ chỉ định</div>
                    <div class="text-[11px] text-slate-700 mt-0.5 break-words"><?= htmlspecialchars($as['ordering_diagnosis']) ?></div>
                </div>
            <?php endif; ?>
            <?php if (trim((string)($as['ordering_note'] ?? '')) !== ''): ?>
                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 min-w-0">
                    <div class="text-[10px] font-bold text-amber-800 uppercase tracking-wide">Ghi chú từ bác sĩ chỉ định</div>
                    <div class="text-[11px] text-slate-700 mt-0.5 break-words"><?= htmlspecialchars($as['ordering_note']) ?></div>
                </div>
            <?php endif; ?>
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900 leading-relaxed">
                Bạn chỉ thực hiện dịch vụ CLS này, không mở bệnh án riêng — toàn bộ tiền dịch vụ
                (<strong><?= formatMoney($as['service_price'] ?? 0) ?></strong>) vẫn thuộc về bác sĩ chỉ định.
            </div>
        </div>

        <!-- Form khám CLS: chỉ 2 ô Chẩn đoán & Ghi chú -->
        <div class="lg:col-span-7 min-w-0 bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-secondary pb-2 border-b border-dominant-border">
                Kết quả khám dịch vụ CLS
            </h3>

            <?php if ($locked): ?>
                <div class="space-y-3">
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 min-w-0">
                        <div class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide">Chẩn đoán đã gửi</div>
                        <div class="text-sm font-semibold text-slate-800 mt-1 break-words"><?= htmlspecialchars($as['result'] ?? '') ?></div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg/60 border border-dominant-border min-w-0">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Ghi chú bác sĩ</div>
                        <div class="text-xs text-slate-700 mt-1 break-words"><?= htmlspecialchars(trim((string)($as['cls_note'] ?? '')) ?: '— Không có ghi chú —') ?></div>
                    </div>
                    <div class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold flex items-center justify-center gap-1.5">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        Phiếu CLS đã kết thúc<?= trim((string)($as['updated_by'] ?? '')) !== '' ? ' — ' . htmlspecialchars($as['updated_by']) : '' ?>
                        — chỉ xem lại
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" action="index.php?page=doctor&action=finishClsExam" class="space-y-4"
                      onsubmit="return confirm('Xác nhận kết thúc khám CLS? Chẩn đoán và ghi chú sẽ được gửi ngay về bác sĩ chỉ định.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)($as['order_id'] ?? 0) ?>">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Chẩn đoán <span class="text-red-500">*</span>
                        </label>
                        <textarea name="diagnosis" rows="3" required autofocus
                                  placeholder="Kết quả / chẩn đoán sau khi thực hiện dịch vụ CLS cho bé..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"><?= htmlspecialchars($as['result'] ?? '') ?></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Ghi chú bác sĩ <span class="font-normal text-slate-400">(Tùy chọn)</span>
                        </label>
                        <textarea name="cls_note" rows="3"
                                  placeholder="Lưu ý chuyên môn, dặn dò thêm cho bác sĩ chỉ định..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"><?= htmlspecialchars($as['cls_note'] ?? '') ?></textarea>
                    </div>

                    <button type="submit"
                            <?= ClinicService::permLockAttr('doc_cls_execute', 'Hoàn tất kết quả CLS') ?>
                            class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition cursor-pointer flex items-center justify-center gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i> Kết thúc khám
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
