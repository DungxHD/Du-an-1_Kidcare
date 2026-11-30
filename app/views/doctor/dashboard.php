<div class="space-y-6">
    <?php if (!empty($msg)): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>
                <?= match ($msg) {
                    'finished' => 'Đã hoàn tất ca khám, lưu Sổ Y Bạ Điện Tử & đẩy Hóa đơn/Đơn thuốc sang Quầy Thu Ngân!',
                    'room_updated' => 'Đã cập nhật kết quả Cận lâm sàng về buồng khám.',
                    'room_released' => 'Đã giải phóng buồng khám — Bác sĩ sẵn sàng đón ca tiếp theo.',
                    'reset' => 'Đã khôi phục dữ liệu hệ thống SQL.',
                    default => 'Cập nhật trạng thái thành công.',
                } ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Stats Row + Filter -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=doctor&action=dashboard&tab=waiting<?= $doctorFilter ? '&doctor=' . urlencode($doctorFilter) : '' ?>"
               class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $currentTab === 'waiting' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                Chờ khám / Chờ CLS (<?= (int)$waitingCount ?>)
            </a>
            <a href="index.php?page=doctor&action=dashboard&tab=completed<?= $doctorFilter ? '&doctor=' . urlencode($doctorFilter) : '' ?>"
               class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $currentTab === 'completed' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-emerald-50' ?>">
                Đã hoàn tất (<?= (int)$completedCount ?>)
            </a>
            <a href="index.php?page=doctor&action=dashboard&tab=all<?= $doctorFilter ? '&doctor=' . urlencode($doctorFilter) : '' ?>"
               class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $currentTab === 'all' ? 'bg-accent text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-orange-50' ?>">
                Tất cả hôm nay (<?= (int)$totalCount ?>)
            </a>
        </div>

        <form method="GET" action="index.php" class="flex items-center gap-2">
            <input type="hidden" name="page" value="doctor">
            <input type="hidden" name="action" value="dashboard">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($currentTab) ?>">
            <select name="doctor" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs font-semibold bg-white">
                <option value="">Tất cả Bác sĩ</option>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= htmlspecialchars($d['name']) ?>" <?= $doctorFilter === $d['name'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Clinical Queue List -->
    <div class="grid md:grid-cols-2 gap-4">
        <?php if (empty($appointments)): ?>
            <div class="col-span-full bg-white rounded-3xl p-10 border border-dominant-border text-center text-sm text-slate-500">Không có ca khám nào trong danh mục này.</div>
        <?php else: foreach ($appointments as $app):
            $st = $app['status'] ?? 'waiting';
            $badgeCls = match ($st) {
                'waiting_results' => 'bg-amber-100 text-amber-800 border-amber-200',
                'ready_results' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                'in_progress' => 'bg-orange-100 text-accent border-orange-200',
                'completed' => 'bg-slate-100 text-slate-600 border-slate-200',
                default => 'bg-sky-100 text-secondary border-sky-200',
            };
        ?>
            <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm hover:border-secondary/50 transition flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="px-3 py-1.5 rounded-xl bg-secondary text-white font-display font-bold text-xs">STT <?= htmlspecialchars($app['stt']) ?></span>
                            <div>
                                <div class="font-display font-bold text-base text-slate-900 flex items-center gap-2">
                                    <?= htmlspecialchars($app['patient_name']) ?>
                                    <?php if (!empty($app['priority'])): ?><span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold">Ưu tiên</span><?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($app['gender']) ?> · <?= htmlspecialchars($app['age_text']) ?> · <?= htmlspecialchars($app['weight']) ?> kg · <?= htmlspecialchars($app['room']) ?></div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $badgeCls ?>"><?= htmlspecialchars($app['status_text']) ?></span>
                    </div>

                    <div class="p-3 rounded-2xl bg-dominant-bg text-xs space-y-1">
                        <div>Bác sĩ: <strong class="text-secondary"><?= htmlspecialchars($app['doctor']) ?></strong> · SĐT: <?= htmlspecialchars($app['phone']) ?></div>
                        <div>Lý do / Triệu chứng: <span class="text-slate-700 font-medium"><?= htmlspecialchars($app['reason']) ?></span></div>
                        <?php if (!in_array(mb_strtolower($app['allergy'], 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', ''], true)): ?>
                            <div class="text-red-600 font-bold flex items-center gap-1"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Dị ứng: <?= htmlspecialchars($app['allergy']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-2 border-t border-dominant-border">
                    <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= (int)$app['patient_id'] ?>" class="flex-1 text-center py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold transition">
                        Bước 1: Hồ sơ &amp; Khám
                    </a>
                    <a href="index.php?page=doctor&action=examinationRecord&patient_id=<?= (int)$app['patient_id'] ?>" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">
                        Bước 2: CLS
                    </a>
                    <?php if ($st === 'waiting_results'): ?>
                        <a href="index.php?page=doctor&action=simulateRoomAction&patient_id=<?= (int)$app['patient_id'] ?>&redirect=dashboard" class="px-3.5 py-2.5 rounded-xl bg-accent text-white text-xs font-bold">
                            Trả KQ Phòng XN
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
