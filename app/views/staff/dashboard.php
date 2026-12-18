<?php
$ca_da_cham_dash = isset($todayAttendance['shifts']) && is_array($todayAttendance['shifts']) ? $todayAttendance['shifts'] : [];
$nhan_ca_dash = ['morning' => 'Ca sáng', 'afternoon' => 'Ca chiều', 'evening' => 'Ca tối'];
?>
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
            <a href="index.php?page=staff&action=thu_ngan" class="text-[11px] font-bold text-secondary hover:underline mt-1 inline-block">Mở Quầy Thu ngân →</a>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm col-span-2 lg:col-span-1">
            <div class="text-xs font-semibold text-slate-500">Cảnh báo tồn &amp; HSD thuốc</div>
            <div class="font-display font-extrabold text-3xl text-accent-teal mt-2"><?= count($lowStockMeds ?? []) ?></div>
            <?php if (ClinicService::hasAnyPermission(['adm_pharmacy', 'adm_pharmacy_view'])): ?>
                <a href="index.php?page=staff&action=quay_duoc" class="text-[11px] font-bold text-accent-teal hover:underline mt-1 inline-block">Mở Quầy Dược →</a>
            <?php else: ?>
                <div class="text-[11px] text-slate-400 mt-1">Theo dõi tồn kho FEFO</div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($statusBreakdown) || !empty($todayApptStats)): ?>
        <!-- Thống kê chi tiết hôm nay (Đủ 7 trạng thái vận hành & Lịch hẹn hôm nay) -->
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display font-bold text-sm text-secondary">Toàn Cảnh Vận Hành Hôm Nay (<?= date('d/m/Y') ?>)</h2>
                <div class="text-xs text-slate-600 flex flex-wrap gap-3">
                    <a href="index.php?page=staff&action=lich_hen&tab=active" class="hover:underline hover:text-secondary transition">Tổng lịch hẹn hôm nay: <strong class="text-secondary"><?= (int)($todayApptStats['tong_lich_hen_hom_nay'] ?? 0) ?></strong></a>
                    <a href="index.php?page=staff&action=lich_hen&tab=active" class="hover:underline hover:text-amber-800 transition">Chưa có LS khám: <strong class="text-amber-700"><?= (int)($todayApptStats['chua_co_lich_su'] ?? 0) ?></strong></a>
                    <a href="index.php?page=staff&action=lich_hen&tab=cancelled" class="hover:underline hover:text-rose-700 transition">Lịch đã hủy: <strong class="text-rose-600"><?= (int)($todayApptStats['da_huy'] ?? 0) ?></strong></a>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-center text-xs">
                <?php
                $sbMeta = [
                    ['chua_den', 'Chưa đến', 'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-100', 'index.php?page=staff&action=tiep_nhan&sec=not_arrived'],
                    ['cho_kham', 'Chờ khám', 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100', 'index.php?page=staff&action=tiep_nhan&sec=waiting&wf=cho_kham'],
                    ['dang_kham', 'Đang khám', 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100', 'index.php?page=staff&action=tiep_nhan&sec=waiting&wf=dang_kham'],
                    ['cho_thanh_toan', 'Chờ TT', 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100', 'index.php?page=staff&action=tiep_nhan&sec=paid&wf=cho_thanh_toan'],
                    ['da_thanh_toan', 'Đã TT', 'bg-emerald-100 text-emerald-800 border-emerald-300 hover:bg-emerald-200', 'index.php?page=staff&action=tiep_nhan&sec=paid&wf=da_thanh_toan'],
                    ['da_huy_luot', 'Hủy lượt', 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100', 'index.php?page=staff&action=tiep_nhan&sec=cancelled&wf=da_huy_luot'],
                    ['khach_vang_mat', 'Vắng mặt', 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200', 'index.php?page=staff&action=tiep_nhan&sec=cancelled&wf=khach_vang_mat'],
                ];
                foreach ($sbMeta as [$k, $lbl, $cls, $href]): ?>
                    <a href="<?= $href ?>" class="block p-2.5 rounded-2xl border transition hover:shadow-sm cursor-pointer <?= $cls ?>" title="Xem chi tiết <?= $lbl ?>">
                        <div class="text-[11px] font-semibold truncate"><?= $lbl ?></div>
                        <div class="font-display font-extrabold text-lg mt-0.5"><?= (int)($statusBreakdown[$k] ?? 0) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Trạng Thái Chấm Công & Ca Trực Hôm Nay (mở cửa sổ chấm công nổi) -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-sm text-secondary">Trạng Thái Chấm Công &amp; Ca Trực Hôm Nay</h2>
                <p class="text-xs text-slate-500">Theo dõi ca trực đã đăng ký trong ngày <?= date('d/m/Y') ?>.</p>
            </div>
            <button type="button" onclick="if (typeof kcMoCuaSoChamCong === 'function') kcMoCuaSoChamCong();"
                class="px-4 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer transition">
                <?= !empty($ca_da_cham_dash) ? 'Cập nhật ca làm' : 'Chấm công ngay' ?>
            </button>
        </div>
        <div class="p-3 rounded-2xl border text-xs flex flex-wrap items-center justify-between gap-2 <?= !empty($ca_da_cham_dash) ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?>">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold">Ca của bạn hôm nay:</span>
                <?php if (!empty($ca_da_cham_dash)): ?>
                    <?php foreach ($ca_da_cham_dash as $ma_ca): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-emerald-200 font-bold text-emerald-700"><?= htmlspecialchars($nhan_ca_dash[$ma_ca] ?? $ma_ca) ?></span>
                    <?php endforeach; ?>
                    <?php if (!empty($todayAttendance['note'])): ?>
                        <span class="text-slate-600">· <?= htmlspecialchars((string)$todayAttendance['note']) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="font-semibold">Bạn chưa chấm công ca làm việc hôm nay.</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($todayRoster)): ?>
                <span class="text-[11px] font-semibold text-slate-600">Nhân sự trực hôm nay: <strong><?= count($todayRoster) ?></strong></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Room Overview + Urgent Billing -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Trạng Thái Buồng Khám</h2>
                <div class="flex items-center gap-3">
                    <a href="index.php?page=staff&action=phan_cong_buong" class="text-xs font-bold text-secondary hover:underline">Phân công buồng</a>
                    <a href="index.php?page=staff&action=tiep_nhan" class="text-xs font-bold text-accent hover:underline">Danh sách khám →</a>
                </div>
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
                <a href="index.php?page=staff&action=thu_ngan" class="text-xs font-bold text-accent hover:underline">Thu tiền →</a>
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
                <a href="index.php?page=staff&action=lich_hen" class="text-xs font-bold text-accent hover:underline">Lịch hẹn →</a>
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
                        <a href="index.php?page=staff&action=tiep_nhan&phone=<?= urlencode($ap['phone']) ?>" class="px-2.5 py-1 rounded-xl bg-secondary text-white font-bold shrink-0">Tiếp nhận</a>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Cảnh Báo Thuốc &amp; Vật Tư</h2>
                <?php if (ClinicService::hasPermission('adm_pharmacy')): ?>
                    <a href="index.php?page=staff&action=quay_duoc" class="text-xs font-bold text-accent hover:underline">Quầy Dược →</a>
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
</div>
