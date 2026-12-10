<div class="space-y-6">
    <?php if (!empty($err)): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="shield-alert" class="w-4 h-4 shrink-0"></i>
            <span>
                <?= match ($err) {
                    'case_cancelled' => 'Ca khám này đã bị Lễ tân Hủy lượt và khóa tự động — không thể mở hồ sơ thăm khám.',
                    default => 'Không thể truy cập ca khám yêu cầu.',
                } ?>
            </span>
        </div>
    <?php endif; ?>
    <?php if (!empty($msg)): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>
                <?= match ($msg) {
                    'finished' => 'Đã hoàn tất ca khám, lưu Sổ Y Bạ Điện Tử & đẩy Hóa đơn/Đơn thuốc khớp 100% sang Thu Ngân — Dược!',
                    'room_updated' => 'Đã cập nhật kết quả Cận lâm sàng về buồng khám.',
                    'room_released' => 'Đã giải phóng buồng khám — Bác sĩ sẵn sàng đón ca tiếp theo.',
                    'reset' => 'Đã khôi phục dữ liệu hệ thống SQL.',
                    default => 'Cập nhật trạng thái thành công.',
                } ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Stats Row + Filter + CLS Room Shortcut -->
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

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="index.php?page=doctor&action=clsQueue" class="px-3.5 py-2 rounded-xl border border-teal-200 bg-teal-50/70 text-accent-teal text-xs font-bold hover:bg-teal-100 transition flex items-center gap-1.5">
                <i data-lucide="microscope" class="w-4 h-4"></i> Phòng CLS (<?= count(ClinicService::getExternalClsQueue()) ?> chờ)
            </a>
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
    </div>

    <!-- Clinical Queue List (Priority sorted first) -->
    <div class="grid md:grid-cols-2 gap-4">
        <?php if (empty($appointments)): ?>
            <div class="col-span-full bg-white rounded-3xl p-10 border border-dominant-border text-center text-sm text-slate-500">Không có ca khám nào trong danh mục này.</div>
        <?php else: foreach ($appointments as $rowIdx => $app):
            $st = $app['status'] ?? 'waiting';
            $isPrio = !empty($app['priority']);
            $chiSoExtra = (array)($app['chi_so_mo_rong'] ?? []);
            $ghiChuHoSo = trim((string)($app['ghi_chu_ho_so'] ?? ''));
            $badgeCls = match ($st) {
                'waiting_results' => 'bg-amber-100 text-amber-800 border-amber-200',
                'ready_results' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                'in_progress' => 'bg-orange-100 text-accent border-orange-200',
                'completed' => 'bg-slate-100 text-slate-600 border-slate-200',
                default => 'bg-sky-100 text-secondary border-sky-200',
            };
        ?>
            <div class="bg-white rounded-3xl p-5 border shadow-sm hover:border-secondary/50 transition flex flex-col justify-between gap-4 <?= $isPrio ? 'border-red-300 ring-2 ring-red-100' : 'border-dominant-border' ?>">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="px-3 py-1.5 rounded-xl <?= $isPrio ? 'bg-red-600' : 'bg-secondary' ?> text-white font-display font-bold text-xs whitespace-nowrap">#<?= $rowIdx + 1 ?></span>
                            <div>
                                <div class="font-display font-bold text-base text-slate-900 flex flex-wrap items-center gap-2">
                                    <span><?= htmlspecialchars($app['patient_name']) ?></span>
                                    <?php if ($isPrio): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 border border-red-200 text-[10px] font-extrabold uppercase tracking-wide flex items-center gap-1">
                                            <i data-lucide="siren" class="w-3 h-3"></i> Ưu tiên<?= !empty($app['priority_reason']) ? ': ' . htmlspecialchars($app['priority_reason']) : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($app['gender']) ?> · <?= htmlspecialchars($app['age_text']) ?> · <?= htmlspecialchars($app['weight']) ?> kg · <?= htmlspecialchars($app['height']) ?> cm · <?= htmlspecialchars($app['temp']) ?>°C · <?= htmlspecialchars($app['room']) ?></div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap <?= $badgeCls ?>"><?= htmlspecialchars($app['status_text']) ?></span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-dominant-bg text-xs space-y-1.5">
                        <div>Bác sĩ: <strong class="text-secondary"><?= htmlspecialchars($app['doctor']) ?></strong> · SĐT: <?= htmlspecialchars($app['phone']) ?></div>
                        <div><strong class="text-slate-700">Triệu chứng lâm sàng:</strong> <span class="text-slate-800 font-medium"><?= htmlspecialchars($app['clinical_symptoms'] ?? $app['reason']) ?></span></div>
                        <?php if (!empty($chiSoExtra)): ?>
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <?php foreach ($chiSoExtra as $cs): if (!is_array($cs) || ($cs['gia_tri'] ?? '') === '') continue; ?>
                                    <span class="px-2 py-0.5 rounded-lg bg-white border border-dominant-border text-[11px] font-semibold text-slate-700">
                                        <?= htmlspecialchars((string)($cs['ten_hien_thi'] ?? '')) ?>: <strong class="text-secondary"><?= htmlspecialchars((string)$cs['gia_tri']) ?><?= !empty($cs['don_vi']) ? ' ' . htmlspecialchars((string)$cs['don_vi']) : '' ?></strong>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($ghiChuHoSo !== ''): ?>
                            <div class="text-rose-800 bg-rose-50/90 border border-rose-200 rounded-xl px-2.5 py-1.5 font-semibold flex items-start gap-1.5">
                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5 mt-0.5 shrink-0"></i>
                                <span><strong>Ghi chú hồ sơ bé:</strong> <?= htmlspecialchars($ghiChuHoSo) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($app['customer_note'])): ?>
                            <div class="text-sky-900 bg-sky-50/90 border border-sky-200 rounded-xl px-2.5 py-1.5">
                                <strong>Phụ huynh dặn dò:</strong> <?= htmlspecialchars($app['customer_note']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($app['staff_note'])): ?>
                            <div class="text-amber-900 bg-amber-50/90 border border-amber-200 rounded-xl px-2.5 py-1.5">
                                <strong>Ghi chú tiếp đón / Điều tiết:</strong> <?= htmlspecialchars($app['staff_note']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($app['doctor_note'])): ?>
                            <div class="text-teal-900 bg-teal-50/80 border border-teal-200 rounded-xl px-2.5 py-1.5">
                                <strong>Ghi chú bác sĩ:</strong> <?= htmlspecialchars($app['doctor_note']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($app['ordered_services'])): ?>
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[11px] font-bold text-slate-600">Dịch vụ đã dùng:</span>
                                <?php foreach ($app['ordered_services'] as $os): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-dominant-border text-[10px] font-bold text-secondary">
                                        <?= htmlspecialchars($os['name']) ?> (<?= htmlspecialchars($os['room']) ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!in_array(mb_strtolower($app['allergy'], 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', ''], true)): ?>
                            <div class="text-red-600 font-bold flex items-center gap-1"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Dị ứng: <?= htmlspecialchars($app['allergy']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-2 border-t border-dominant-border">
                    <a href="index.php?page=doctor&action=patientInfo&patient_id=<?= (int)$app['patient_id'] ?>&emr_id=<?= (int)($app['emr_id'] ?? 0) ?>" class="flex-1 text-center py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i data-lucide="play" class="w-3.5 h-3.5"></i> Bắt đầu khám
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