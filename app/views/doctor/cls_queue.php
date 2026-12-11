<div class="space-y-6">
    <?php if (($msg ?? '') === 'cls_completed'): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>Đã trả kết quả CLS/Thủ thuật về buồng khám chính &amp; gửi thông báo cho Bác sĩ chỉ định!</span>
        </div>
    <?php endif; ?>

    <!-- Top Room Filter -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="mb-2">
                <a href="index.php?page=doctor&action=dashboard" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border hover:border-secondary text-secondary text-xs font-bold transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Quay lại Danh sách ca khám
                </a>
            </div>
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                <i data-lucide="microscope" class="w-5 h-5 text-accent"></i> Form 4: Trả Kết Quả Phòng Cận Lâm Sàng (PK202)
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Khi Bác sĩ chỉ định dịch vụ chuyển sang buồng khác (VD: PK202), phiếu chờ hiển thị tại đây để nhập kết quả thực tế trả về.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=doctor&action=clsQueue" class="px-3.5 py-2 rounded-xl text-xs font-bold <?= empty($roomFilter) ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Tất cả phòng (<?= count($clsOrders) ?>)</a>
            <?php foreach ($rooms as $rm): if ($rm['code'] === 'PK101') continue; ?>
                <a href="index.php?page=doctor&action=clsQueue&room=<?= urlencode($rm['code']) ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold <?= ($roomFilter ?? '') === $rm['code'] ? 'bg-accent text-white' : 'bg-dominant-bg text-slate-600' ?>"><?= htmlspecialchars($rm['code']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($clsOrders)): ?>
        <div class="bg-white rounded-3xl p-10 border border-dominant-border text-center text-sm text-slate-500 space-y-2">
            <i data-lucide="check-check" class="w-10 h-10 text-emerald-500 mx-auto"></i>
            <div class="font-bold text-slate-700">Hiện không còn phiếu CLS chuyển phòng nào đang chờ xử lý!</div>
            <div class="text-xs text-slate-400">Các chỉ định tại buồng khám (Tại chỗ) sẽ tự hoàn tất ngay khi Bác sĩ lưu Bước 2.</div>
        </div>
    <?php else: ?>
        <div class="grid md:grid-cols-2 gap-4">
            <?php foreach ($clsOrders as $ord): ?>
                <div class="bg-white rounded-3xl p-6 border border-amber-200 shadow-sm space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-accent text-white text-xs font-bold"><?= htmlspecialchars($ord['target_room']) ?></span>
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($ord['patient_code']) ?></span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">Tự động · Khóa thông tin phiếu</span>
                            </div>
                            <h3 class="font-display font-bold text-base text-slate-900 mt-1.5"><?= htmlspecialchars($ord['patient_name']) ?> (<?= htmlspecialchars($ord['age']) ?> · <?= htmlspecialchars($ord['weight']) ?> kg)</h3>
                            <div class="text-xs text-slate-500">Chỉ định từ: <strong><?= htmlspecialchars($ord['ordering_doctor']) ?></strong> (<?= htmlspecialchars($ord['ordering_room']) ?>)</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Chờ thực hiện</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-dominant-bg text-xs space-y-1.5">
                        <div class="font-bold text-secondary text-sm"><?= htmlspecialchars($ord['service_name']) ?></div>
                        <?php if (!empty($ord['symptoms'])): ?>
                            <div>Triệu chứng: <?= htmlspecialchars($ord['symptoms']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($ord['bundled_supplies'])): ?>
                            <div class="pt-1 flex flex-wrap gap-1">
                                <?php foreach ($ord['bundled_supplies'] as $bs): ?>
                                    <span class="px-2 py-0.5 rounded bg-white border border-dominant-border text-[10px] font-semibold">
                                        VT kèm: <?= htmlspecialchars($bs['name']) ?> (x<?= (int)$bs['qty'] ?> <?= htmlspecialchars($bs['unit']) ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="index.php?page=doctor&action=completeClsOrder" class="space-y-3 text-xs">
                        <?= csrf_field() ?>
                        <input type="hidden" name="patient_id" value="<?= (int)$ord['patient_id'] ?>">
                        <input type="hidden" name="service_id" value="<?= (int)$ord['service_id'] ?>">
                        <div>
                            <label class="font-bold block mb-1 text-slate-700">Kết quả CLS <span class="text-red-500">*</span></label>
                            <input type="text" name="result" required placeholder="VD: Dương tính Cúm A (+) · Ct: 21.4 hoặc Niêm mạc họng xung huyết..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs">
                        </div>
                        <div>
                            <label class="font-bold block mb-1 text-slate-700">Ghi chú / Tệp đính kèm <span class="text-slate-400 font-normal">(Tùy chọn)</span></label>
                            <input type="text" name="cls_note" placeholder="VD: Mô tả hình ảnh siêu âm/X-quang, tên tệp ảnh XQ_01.jpg hoặc nhận xét kỹ thuật viên..." class="w-full px-3.5 py-2 rounded-xl border border-dominant-border text-xs">
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-accent-teal hover:bg-teal-700 text-white font-bold text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i> Trả kết quả
                            </button>
                            <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= (int)$ord['patient_id'] ?>" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-slate-600 font-semibold hover:bg-dominant-bg">Mở Ca Khám</a>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
