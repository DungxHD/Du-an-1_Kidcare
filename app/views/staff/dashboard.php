<div class="space-y-6">
    <!-- Top Stats Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Đang chờ vào khám</div>
            <div class="font-display font-extrabold text-3xl text-secondary mt-2"><?= (int)$stats['waiting'] ?></div>
            <div class="text-[11px] text-slate-400 mt-1">Danh sách khám hôm nay</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Đang khám tại buồng</div>
            <div class="font-display font-extrabold text-3xl text-accent mt-2"><?= (int)$stats['in_progress'] ?></div>
            <div class="text-[11px] text-orange-600 mt-1">Đang thăm khám</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Đã khám xong</div>
            <div class="font-display font-extrabold text-3xl text-emerald-600 mt-2"><?= (int)$stats['completed_today'] ?></div>
            <div class="text-[11px] text-emerald-600 mt-1">Hoàn tất trong ngày</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Hóa đơn chờ thu</div>
            <div class="font-display font-extrabold text-3xl text-amber-600 mt-2"><?= (int)$stats['pending_billing'] ?></div>
            <a href="index.php?page=staff&action=billing" class="text-[11px] font-bold text-secondary hover:underline mt-1 inline-block">Mở Quầy Thu ngân →</a>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm col-span-2 lg:col-span-1">
            <div class="text-xs font-semibold text-slate-500">Đơn chờ cấp thuốc</div>
            <div class="font-display font-extrabold text-3xl text-accent-teal mt-2"><?= (int)$stats['pending_dispensing'] ?></div>
            <?php if (ClinicService::hasPermission('adm_pharmacy')): ?>
                <a href="index.php?page=admin&action=pharmacy#dispensing-queue" class="text-[11px] font-bold text-accent-teal hover:underline mt-1 inline-block">Mở Quản lý Thuốc →</a>
            <?php else: ?>
                <div class="text-[11px] text-slate-400 mt-1">Theo dõi đơn tại quầy Dược</div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($statusBreakdown) || !empty($todayApptStats)): ?>
        <!-- Thống kê chi tiết hôm nay (Đủ 8 trạng thái Danh sách khám & Lịch hẹn hôm nay) -->
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display font-bold text-sm text-secondary">Toàn Cảnh Vận Hành Hôm Nay (<?= date('d/m/Y') ?>)</h2>
                <div class="text-xs text-slate-600 flex flex-wrap gap-3">
                    <span>Tổng lịch hẹn hôm nay: <strong class="text-secondary"><?= (int)($todayApptStats['tong_lich_hen_hom_nay'] ?? 0) ?></strong></span>
                    <span>Chưa có LS khám: <strong class="text-amber-700"><?= (int)($todayApptStats['chua_co_lich_su'] ?? 0) ?></strong></span>
                    <span>Lịch đã hủy: <strong class="text-rose-600"><?= (int)($todayApptStats['da_huy'] ?? 0) ?></strong></span>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-center text-xs">
                <?php
                $sbMeta = [
                    ['chua_den', 'Chưa đến', 'bg-sky-50 text-sky-700 border-sky-200'],
                    ['cho_kham', 'Chờ khám', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    ['dang_kham', 'Đang khám', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                    ['cho_thanh_toan', 'Chờ TT', 'bg-amber-50 text-amber-800 border-amber-200'],
                    ['da_thanh_toan', 'Đã TT', 'bg-emerald-100 text-emerald-800 border-emerald-300'],
                    ['da_huy_luot', 'Hủy lượt', 'bg-rose-50 text-rose-700 border-rose-200'],
                    ['khach_vang_mat', 'Vắng mặt', 'bg-slate-100 text-slate-700 border-slate-300'],
                ];
                foreach ($sbMeta as [$k, $lbl, $cls]): ?>
                    <div class="p-2.5 rounded-2xl border <?= $cls ?>">
                        <div class="text-[11px] font-semibold truncate"><?= $lbl ?></div>
                        <div class="font-display font-extrabold text-lg mt-0.5"><?= (int)($statusBreakdown[$k] ?? 0) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Room Overview + Urgent Billing -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Trạng Thái Buồng Khám</h2>
                <a href="index.php?page=staff&action=reception" class="text-xs font-bold text-accent hover:underline">Danh sách khám →</a>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <?php foreach ($rooms as $r): ?>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg/60 border border-dominant-border flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($r['code']) ?> — <?= htmlspecialchars($r['name']) ?></div>
                            <div class="text-slate-500 mt-0.5 truncate"><?= htmlspecialchars($r['doctor']) ?> · Chờ: <strong><?= (int)$r['waiting'] ?> bé</strong></div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full font-bold shrink-0 <?= $r['status'] === 'busy' ? 'bg-amber-100 text-amber-800' : ($r['status'] === 'paused' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700') ?>">
                            <?= htmlspecialchars($r['status_label']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Hóa Đơn Chờ Thu Ngân</h2>
                <a href="index.php?page=staff&action=billing" class="text-xs font-bold text-accent hover:underline">Thu tiền →</a>
            </div>
            <div class="space-y-2.5">
                <?php if (empty($urgentBills)): ?>
                    <div class="p-4 rounded-2xl bg-dominant-bg text-center text-xs text-slate-400">Không có hóa đơn chờ thanh toán.</div>
                <?php else: foreach ($urgentBills as $b): ?>
                    <div class="p-3 rounded-2xl bg-orange-50/70 border border-orange-200 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-slate-900"><?= htmlspecialchars($b['id']) ?> — <?= htmlspecialchars($b['patient']) ?></div>
                            <div class="text-slate-500"><?= htmlspecialchars($b['phone']) ?></div>
                        </div>
                        <span class="font-display font-extrabold text-accent"><?= formatMoney($b['total']) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- Tổng quan Quầy: Doanh thu trong ca, Lịch hẹn hôm nay chưa Check-in & Cảnh báo Kho/Vật tư -->
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <h2 class="font-display font-bold text-base text-secondary">Doanh Thu Thu Ngân Trong Ca</h2>
            <div class="p-4 rounded-2xl bg-secondary-light/60 border border-dominant-border">
                <div class="text-xs text-slate-600 font-semibold">Tổng tiền đã thu</div>
                <div class="font-display font-extrabold text-2xl text-secondary mt-1 tabular-nums"><?= formatMoney($cashierSummary['total'] ?? 0) ?></div>
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                    <span class="text-slate-500">Tiền mặt</span>
                    <strong class="block text-sm text-emerald-700 mt-0.5 tabular-nums"><?= formatMoney($cashierSummary['cash'] ?? 0) ?></strong>
                </div>
                <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                    <span class="text-slate-500">VietQR</span>
                    <strong class="block text-sm text-secondary mt-0.5 tabular-nums"><?= formatMoney($cashierSummary['vietqr'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Lịch Hẹn Hôm Nay Chưa Tiếp Nhận</h2>
                <a href="index.php?page=staff&action=appointments" class="text-xs font-bold text-accent hover:underline">Lịch hẹn →</a>
            </div>
            <div class="space-y-2">
                <?php if (empty($pendingCheckinAppts)): ?>
                    <div class="text-xs text-slate-400 py-4 text-center">Không có lịch hẹn chờ tiếp nhận hôm nay.</div>
                <?php else: foreach ($pendingCheckinAppts as $ap): ?>
                    <div class="p-3 rounded-2xl bg-dominant-bg/60 border border-dominant-border flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold <?= !empty($ap['is_placeholder_child']) ? 'text-amber-700 italic' : 'text-slate-900' ?> truncate"><?= htmlspecialchars($ap['patient']) ?></div>
                            <div class="text-slate-500 truncate"><?= htmlspecialchars($ap['time_range'] ?? $ap['time']) ?> · <?= htmlspecialchars($ap['doctor']) ?></div>
                        </div>
                        <a href="index.php?page=staff&action=reception&phone=<?= urlencode($ap['phone']) ?>" class="px-2.5 py-1 rounded-xl bg-secondary text-white font-bold shrink-0">Tiếp nhận</a>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Cảnh Báo Thuốc &amp; Vật Tư</h2>
                <?php if (ClinicService::hasPermission('adm_pharmacy')): ?>
                    <a href="index.php?page=admin&action=pharmacy" class="text-xs font-bold text-accent hover:underline">Kho Dược →</a>
                <?php endif; ?>
            </div>
            <div class="space-y-2 text-xs">
                <?php if (empty($lowStockMeds) && empty($lowSupplies)): ?>
                    <div class="p-3 rounded-2xl bg-emerald-50 text-emerald-700 font-semibold">Thuốc và vật tư đều đủ tồn kho.</div>
                <?php else: ?>
                    <?php foreach ($lowStockMeds as $m): ?>
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 flex justify-between">
                            <span class="font-bold text-amber-900">💊 <?= htmlspecialchars($m['name']) ?></span>
                            <span class="font-semibold text-amber-700">Còn <?= (int)$m['stock'] ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($lowSupplies as $ls): ?>
                        <div class="p-2.5 rounded-xl bg-orange-50 border border-orange-200 flex justify-between">
                            <span class="font-bold text-orange-900">📦 <?= htmlspecialchars($ls['name']) ?></span>
                            <span class="font-semibold text-orange-700">Còn <?= (int)$ls['stock'] ?> <?= htmlspecialchars($ls['unit']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bottom Section: Danh sách khám sắp vào (đặt dưới cùng full-width) -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Danh Sách Khám Sắp Vào</h2>
                <p class="text-xs text-slate-500 mt-0.5">Sắp xếp theo giờ hẹn và thời điểm tiếp nhận.</p>
            </div>
            <div class="flex gap-2">
                <a href="index.php?page=staff&action=new_visit" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition flex items-center gap-1.5">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Tiếp nhận ca mới
                </a>
                <a href="index.php?page=staff&action=reception" class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">Chi tiết Danh sách khám</a>
            </div>
        </div>
        <?php if (empty($nextQueue)): ?>
            <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Không có bệnh nhi nào đang chờ trong danh sách khám.</div>
        <?php else: ?>
            <div class="space-y-2.5">
                <?php foreach ($nextQueue as $qIdx => $q): ?>
                    <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-secondary text-white font-display font-bold text-xs flex items-center justify-center shrink-0"><?= $qIdx + 1 ?></span>
                            <div>
                                <div class="font-bold text-sm text-slate-900 flex items-center gap-2">
                                    <?= htmlspecialchars($q['patient_name']) ?>
                                    <?php if (!empty($q['appointment_type'])): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-white border border-dominant-border text-[10px] font-semibold text-slate-600"><?= htmlspecialchars($q['appointment_type']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($q['doctor']) ?> · <?= htmlspecialchars($q['room']) ?> · PH: <?= htmlspecialchars($q['parent_name'] ?? '—') ?> (<?= htmlspecialchars($q['phone']) ?>)</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold text-slate-600"><?= htmlspecialchars($q['estimated_time'] ?? $q['time']) ?></span>
                            <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">Chờ khám</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
