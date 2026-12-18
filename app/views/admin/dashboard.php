<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$period = (string)($report['period'] ?? 'today');
$periodIsToday = !empty($report['period_is_today']);
$ac = $report['action_counts'] ?? [];
$pis = $report['period_invoice_summary'] ?? [
    'total_count' => 0, 'paid_count' => 0, 'paid_total' => 0,
    'vietqr_total' => 0, 'cash_total' => 0,
    'pending_count' => 0, 'pending_total' => 0,
    'refunded_count' => 0, 'refunded_total' => 0, 'cancelled_count' => 0,
];
$apptStats = $report['appointment_period_stats'] ?? [
    'is_today' => $periodIsToday, 'total' => 0,
    'waiting' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0,
];
$chart = $report['continuous_chart'] ?? ['buckets' => [], 'max_value' => 100000, 'avg_value' => 0, 'peak_label' => '—', 'peak_value' => 0, 'total_value' => 0, 'subtitle' => ''];
$chartBuckets = $chart['buckets'] ?? [];
$chartMax = max(1000.0, (float)($chart['max_value'] ?? 100000));
$topServices = $report['top_services_period'] ?? [];

$workingStaff = $extras['working_staff'] ?? [];
$workingDocCnt = (int)($extras['working_doctor_count'] ?? 0);
$workingOtherCnt = (int)($extras['working_other_staff_count'] ?? 0);
$medAlerts = $extras['med_alerts'] ?? [];
$lowSupplies = $extras['low_supplies'] ?? [];

$donutColors = ['#0D9488', '#10B981', '#14B8A6', '#0F766E', '#6EE7B7'];
$formatShortVnd = static function (float $val): string {
    if ($val <= 0) return '0đ';
    if ($val >= 1000000) {
        $m = $val / 1000000;
        return rtrim(rtrim(number_format($m, 2, '.', ''), '0'), '.') . 'tr';
    }
    if ($val >= 1000) {
        return number_format($val / 1000, 0, ',', '.') . 'k';
    }
    return number_format($val, 0, ',', '.') . 'đ';
};
$apptTotalSafe = max(1, (int)($apptStats['total'] ?? 0));
?>
<div class="space-y-5">
    <!-- Header trạng thái + Bộ lọc thời gian -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 text-lg font-display font-extrabold text-secondary-dark">
                <i data-lucide="activity" class="w-5 h-5 text-secondary"></i> Tổng quan phòng khám
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mt-0.5">
                <span class="w-2 h-2 rounded-full bg-accent animate-pulse"></span>
                <span>Hệ thống đang hoạt động · Kỳ đang xem: <strong class="text-secondary"><?= htmlspecialchars((string)($report['period_label'] ?? 'Hôm nay')) ?></strong></span>
            </div>
        </div>
        <a href="index.php?page=admin&action=dashboard&period=<?= htmlspecialchars($period) ?>&from=<?= htmlspecialchars((string)($report['from_date'] ?? '')) ?>&to=<?= htmlspecialchars((string)($report['to_date'] ?? '')) ?>&export=csv"
           class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
            <i data-lucide="download" class="w-3.5 h-3.5"></i> Xuất Excel CSV
        </a>
    </div>

    <!-- Thanh lọc kỳ -->
    <div class="bg-white rounded-3xl p-4 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-slate-500 font-semibold mr-1 flex items-center gap-1"><i data-lucide="filter" class="w-3.5 h-3.5"></i> Đang xem theo kỳ</span>
            <?php foreach (['today' => 'Hôm nay', 'week' => '7 ngày qua', 'month' => '30 ngày qua', 'all' => 'Tất cả'] as $pKey => $pLbl): ?>
                <a href="index.php?page=admin&action=dashboard&period=<?= $pKey ?>"
                   class="px-3.5 py-1.5 rounded-full font-bold transition <?= $period === $pKey ? 'bg-secondary text-white shadow-sm' : 'border border-dominant-border text-slate-600 hover:bg-secondary-light' ?>">
                    <?= $pLbl ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="admin">
            <input type="hidden" name="action" value="dashboard">
            <input type="hidden" name="period" value="custom">
            <input type="date" name="from" value="<?= htmlspecialchars((string)($report['from_date'] ?? '')) ?>" class="px-3 py-1.5 rounded-xl border border-dominant-border">
            <span class="text-slate-400">→</span>
            <input type="date" name="to" value="<?= htmlspecialchars((string)($report['to_date'] ?? '')) ?>" class="px-3 py-1.5 rounded-xl border border-dominant-border">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border font-bold text-secondary hover:bg-secondary-light cursor-pointer">Lọc</button>
        </form>
    </div>

    <!-- Hàng 1: 4 Thẻ KPI Chuẩn Mẫu 1 -->
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- KPI 1: Tổng Doanh Thu -->
        <div class="bg-white rounded-2xl p-5 border border-dominant-border shadow-sm flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                <i data-lucide="coins" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tổng doanh thu</div>
                <div class="font-display font-extrabold text-xl xl:text-2xl text-slate-900 tabular-nums mt-0.5"><?= formatMoney($report['total_revenue'] ?? 0) ?></div>
                <div class="text-[11px] text-slate-500 mt-1">
                    <?= (int)($pis['paid_count'] ?? 0) ?> HĐ đã thu · Chờ thu: <strong class="text-amber-700"><?= formatMoney($report['pending_revenue'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

        <!-- KPI 2: Số Bệnh Nhân Đã Khám -->
        <div class="bg-white rounded-2xl p-5 border border-dominant-border shadow-sm flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-accent-light text-accent flex items-center justify-center shrink-0">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Bệnh nhân đã khám</div>
                <div class="font-display font-extrabold text-xl xl:text-2xl text-slate-900 tabular-nums mt-0.5"><?= (int)($report['patients_examined_count'] ?? 0) ?> <span class="text-sm font-semibold text-slate-500">bệnh nhân</span></div>
                <div class="text-[11px] text-slate-500 mt-1"><?= (int)($report['examined_visits_count'] ?? 0) ?> ca hoàn tất lâm sàng</div>
            </div>
        </div>

        <!-- KPI 3 (Thế vào vị trí ảnh 1): Lượt Khám & Hủy (Hôm nay hiện chờ/đang/xong/hủy; Tuần/Tháng/Tất cả CHỈ hiện hoàn tất & đã hủy) -->
        <div class="bg-white rounded-2xl p-5 border border-dominant-border shadow-sm space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-secondary flex items-center gap-1.5">
                    <i data-lucide="calendar-check-2" class="w-3.5 h-3.5"></i>
                    <?= $periodIsToday ? 'Lịch khám hôm nay' : 'Lịch khám theo kỳ' ?>
                </div>
                <strong class="font-display text-base text-slate-900 tabular-nums"><?= (int)($apptStats['total'] ?? 0) ?> lịch</strong>
            </div>

            <?php if ($periodIsToday):
                $wPct = round(((int)$apptStats['waiting'] / $apptTotalSafe) * 100);
                $iPct = round(((int)$apptStats['in_progress'] / $apptTotalSafe) * 100);
                $dPct = round(((int)$apptStats['completed'] / $apptTotalSafe) * 100);
                $cPct = max(0, 100 - $wPct - $iPct - $dPct);
                if ((int)$apptStats['total'] === 0) { $wPct = $iPct = $dPct = $cPct = 0; }
            ?>
                <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700">• <?= (int)$apptStats['waiting'] ?> chờ khám</span>
                    <span class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary-dark">• <?= (int)$apptStats['in_progress'] ?> đang khám</span>
                    <span class="px-2 py-0.5 rounded-full bg-accent-light text-accent-hover">• <?= (int)$apptStats['completed'] ?> hoàn tất</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">• <?= (int)$apptStats['cancelled'] ?> đã hủy</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden flex">
                    <?php if ($wPct > 0): ?><div class="bg-amber-400" style="width: <?= $wPct ?>%"></div><?php endif; ?>
                    <?php if ($iPct > 0): ?><div class="bg-secondary-soft" style="width: <?= $iPct ?>%"></div><?php endif; ?>
                    <?php if ($dPct > 0): ?><div class="bg-accent" style="width: <?= $dPct ?>%"></div><?php endif; ?>
                    <?php if ($cPct > 0): ?><div class="bg-rose-400" style="width: <?= $cPct ?>%"></div><?php endif; ?>
                </div>
            <?php else:
                $dPct = round(((int)$apptStats['completed'] / $apptTotalSafe) * 100);
                $cPct = (int)$apptStats['total'] > 0 ? max(0, 100 - $dPct) : 0;
            ?>
                <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                    <span class="px-2.5 py-0.5 rounded-full bg-accent-light text-accent-hover">• <?= (int)$apptStats['completed'] ?> đã khám hoàn tất (<?= $dPct ?>%)</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-600">• <?= (int)$apptStats['cancelled'] ?> đã hủy (<?= $cPct ?>%)</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden flex">
                    <?php if ($dPct > 0): ?><div class="bg-accent" style="width: <?= $dPct ?>%"></div><?php endif; ?>
                    <?php if ($cPct > 0): ?><div class="bg-rose-400" style="width: <?= $cPct ?>%"></div><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- KPI 4: Thống Kê Hóa Đơn -->
        <div class="bg-white rounded-2xl p-5 border border-dominant-border shadow-sm space-y-2 text-xs">
            <div class="flex items-center justify-between">
                <div class="text-[11px] font-bold uppercase tracking-wider text-accent-teal flex items-center gap-1.5">
                    <i data-lucide="receipt" class="w-3.5 h-3.5"></i> Thống kê hóa đơn
                </div>
                <strong class="font-display text-base text-slate-900"><?= (int)($pis['total_count'] ?? 0) ?> HĐ</strong>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500">Đã thu (<?= (int)($pis['paid_count'] ?? 0) ?>):</span>
                <strong class="text-accent-hover tabular-nums"><?= formatMoney($pis['paid_total'] ?? 0) ?></strong>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500">Chờ thu (<?= (int)($pis['pending_count'] ?? 0) ?>):</span>
                <strong class="text-amber-700 tabular-nums"><?= formatMoney($pis['pending_total'] ?? 0) ?></strong>
            </div>
            <div class="pt-1 border-t border-dominant-border/60 flex justify-between text-[11px] text-slate-500">
                <span>VietQR: <strong class="text-secondary"><?= $formatShortVnd((float)($pis['vietqr_total'] ?? 0)) ?></strong></span>
                <span>Tiền mặt: <strong class="text-emerald-700"><?= $formatShortVnd((float)($pis['cash_total'] ?? 0)) ?></strong></span>
            </div>
        </div>
    </div>

    <!-- Hàng 2 — TRỌNG TÂM CHÍNH (Full-Width 12/12): Biểu Đồ Cột Doanh Thu Đa Cấp Zoom Lăn Chuột -->
    <div id="kc-chart-card" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-2xl bg-accent-light text-accent flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="font-display font-bold text-base sm:text-lg text-slate-900">Biểu Đồ Cột Thống Kê Doanh Thu</h2>
                    <p id="kc-chart-subtitle" class="text-xs text-slate-500 truncate"><?= htmlspecialchars((string)($chart['subtitle'] ?? 'Biến động doanh thu liên tục theo kỳ')) ?></p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="px-3 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Cao nhất</span>
                    <strong id="kc-chart-peak" class="text-secondary"><?= htmlspecialchars((string)($chart['peak_label'] ?? '—')) ?> (<?= $formatShortVnd((float)($chart['peak_value'] ?? 0)) ?>)</strong>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-dominant-bg border border-dominant-border">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Trung bình / mốc</span>
                    <strong id="kc-chart-avg" class="text-slate-800"><?= $formatShortVnd((float)($chart['avg_value'] ?? 0)) ?></strong>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-accent-light border border-dominant-border">
                    <span class="text-[10px] font-bold uppercase text-accent-teal block">Tổng thực thu</span>
                    <strong id="kc-chart-total" class="text-accent-hover"><?= formatMoney($chart['total_value'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

        <!-- Thanh Breadcrumb Zoom & Điều khiển Thu nhỏ -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 rounded-2xl bg-dominant-bg border border-dominant-border/80 text-xs">
            <div id="kc-chart-breadcrumb" class="flex flex-wrap items-center gap-1.5 font-semibold text-slate-600"></div>
            <div class="flex items-center gap-2">
                <span class="text-[11px] text-slate-500 hidden md:inline">💡 Trỏ vào cột &amp; lăn lên để phóng to · Lăn xuống để thu nhỏ</span>
                <button type="button" id="kc-chart-zoom-out-btn" onclick="kcChartZoomOut()" class="hidden px-2.5 py-1 rounded-xl bg-white border border-dominant-border text-secondary hover:bg-secondary hover:text-white font-bold transition cursor-pointer flex items-center gap-1">
                    <i data-lucide="zoom-out" class="w-3.5 h-3.5"></i> Thu nhỏ
                </button>
            </div>
        </div>

        <!-- Khung Biểu đồ Cột Liền Mạch & Interactive Wheel Zoom -->
        <div id="kc-chart-interactive-zone" class="relative pt-5 select-none">
            <!-- Tooltip nổi luôn rõ nét (fix lỗi nền trắng mờ) -->
            <div id="kc-chart-tooltip"
                 class="hidden pointer-events-none fixed z-[90] rounded-xl px-3 py-2 text-xs shadow-xl border border-teal-700/40"
                 style="background-color:#134E4A; color:#FFFFFF;">
            </div>

            <div class="flex gap-3 items-stretch">
                <!-- Trục Y trái (5 mốc) -->
                <div id="kc-chart-yaxis" class="w-14 sm:w-16 flex flex-col justify-between text-right text-[10px] font-semibold text-slate-400 pb-8 shrink-0 tabular-nums">
                    <span><?= $formatShortVnd($chartMax) ?></span>
                    <span><?= $formatShortVnd($chartMax * 0.75) ?></span>
                    <span><?= $formatShortVnd($chartMax * 0.50) ?></span>
                    <span><?= $formatShortVnd($chartMax * 0.25) ?></span>
                    <span>0đ</span>
                </div>

                <!-- Vùng cột & lưới ngang liên tục -->
                <div class="flex-1 relative min-w-0">
                    <div class="absolute inset-x-0 top-0 bottom-8 flex flex-col justify-between pointer-events-none">
                        <div class="border-t border-dashed border-dominant-border/70 w-full"></div>
                        <div class="border-t border-dashed border-dominant-border/70 w-full"></div>
                        <div class="border-t border-dashed border-dominant-border/70 w-full"></div>
                        <div class="border-t border-dashed border-dominant-border/70 w-full"></div>
                        <div class="border-t border-dominant-border w-full"></div>
                    </div>

                    <div id="kc-chart-bars-wrap" class="relative z-10 h-64 flex items-end gap-1 sm:gap-2">
                        <?php foreach ($chartBuckets as $bIdx => $b):
                            $val = (float)($b['value'] ?? 0);
                            $isBreak = !empty($b['is_break']);
                            $barPct = $val > 0 ? max(5, round(($val / $chartMax) * 100, 1)) : 0;
                            $isPeak = ($val > 0 && $val >= (float)($chart['peak_value'] ?? 0));
                        ?>
                            <div data-col-idx="<?= (int)$bIdx ?>" class="kc-chart-col flex-1 min-w-0 h-full flex flex-col items-center group relative cursor-pointer">
                                <div class="w-full flex-1 flex items-end justify-center pb-0.5 relative">
                                    <div class="w-full max-w-[46px] h-full rounded-t-xl flex items-end justify-center overflow-hidden transition <?= $isBreak ? 'bg-amber-50/75 border border-dashed border-amber-300/80' : 'bg-dominant-bg/80 border border-dominant-border/40 group-hover:border-secondary/60' ?>">
                                        <?php if ($val > 0): ?>
                                            <div class="w-full rounded-t-xl transition-all duration-300 <?= $isBreak ? 'bg-gradient-to-t from-amber-500 to-orange-400' : ($isPeak ? 'bg-gradient-to-t from-secondary to-accent shadow-md shadow-emerald-500/20' : 'bg-gradient-to-t from-secondary/85 to-secondary-soft group-hover:from-secondary group-hover:to-accent') ?>"
                                                 style="height: <?= $barPct ?>%;"></div>
                                        <?php else: ?>
                                            <div class="w-full h-[2px] <?= $isBreak ? 'bg-amber-200' : 'bg-dominant-border/70' ?>"></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($val > 0): ?>
                                        <span class="absolute -top-4 text-[10px] font-bold <?= $isBreak ? 'text-amber-700' : 'text-secondary' ?> whitespace-nowrap hidden sm:inline"><?= $formatShortVnd($val) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="h-8 flex items-center justify-center text-[10px] font-semibold <?= $isBreak ? 'text-amber-700 italic' : 'text-slate-500' ?> truncate w-full text-center px-0.5" title="<?= htmlspecialchars((string)($b['full_label'] ?? '')) ?>">
                                    <?= htmlspecialchars((string)($b['label'] ?? '')) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hàng 3: Nhân sự đi làm hôm nay (7) & Top 5 Dịch vụ phổ biến Donut (5) -->
    <div class="grid lg:grid-cols-12 gap-5">
        <!-- Nhân sự đi làm hôm nay: Bác sĩ & Nhân viên -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display font-bold text-base text-secondary">Nhân Sự Hôm Nay Đi Làm (<?= count($workingStaff) ?>)</h2>
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary font-bold"><?= $workingDocCnt ?> Bác sĩ · <?= $workingOtherCnt ?> Nhân viên</span>
                    <a href="index.php?page=admin&action=staff&tab=list" class="font-bold text-secondary hover:underline">Quản lý →</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2.5">Họ và tên</th>
                            <th class="px-3 py-2.5">Vai trò</th>
                            <th class="px-3 py-2.5 text-center">Ca hôm nay</th>
                            <th class="px-3 py-2.5 text-right">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($workingStaff)): ?>
                            <tr><td colspan="4" class="px-3 py-4 text-center text-slate-400">Chưa ghi nhận nhân sự đang hoạt động hôm nay.</td></tr>
                        <?php else: foreach ($workingStaff as $ws): ?>
                            <tr>
                                <td class="px-3 py-2.5 font-bold text-slate-900"><?= htmlspecialchars((string)$ws['name']) ?></td>
                                <td class="px-3 py-2.5 text-slate-600"><?= htmlspecialchars((string)$ws['role_label']) ?></td>
                                <td class="px-3 py-2.5 text-center font-semibold text-secondary">
                                    <?php if ($ws['role_type'] === 'doctor'): ?>
                                        <?= (int)$ws['done_today'] ?> / <?= (int)$ws['total_today'] ?> BN
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold <?= $ws['role_type'] === 'doctor' ? ($ws['is_busy'] ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') : 'bg-secondary-light text-secondary' ?>">
                                        <?= htmlspecialchars((string)$ws['status_text']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top 5 Dịch vụ sử dụng nhiều nhất (Donut % / đ) -->
        <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display font-bold text-base text-secondary">Top 5 Dịch Vụ Sử Dụng Nhiều Nhất</h2>
                <div class="inline-flex rounded-xl border border-dominant-border p-0.5 text-[11px] font-bold bg-dominant-bg">
                    <button type="button" onclick="kcDashSetSrvUnit('pct')" id="kc-srv-pct" class="px-2.5 py-0.5 rounded-lg bg-secondary text-white cursor-pointer">%</button>
                    <button type="button" onclick="kcDashSetSrvUnit('money')" id="kc-srv-money" class="px-2.5 py-0.5 rounded-lg text-slate-500 cursor-pointer">đ</button>
                </div>
            </div>

            <?php if (empty($topServices)): ?>
                <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Chưa phát sinh chỉ định dịch vụ trong kỳ đang chọn.</div>
            <?php else: ?>
                <div class="flex flex-col sm:flex-row items-center gap-5">
                    <div class="relative w-32 h-32 shrink-0">
                        <svg viewBox="0 0 36 36" class="w-32 h-32 -rotate-90">
                            <circle cx="18" cy="18" r="14" fill="none" stroke="#CCFBF1" stroke-width="4.5" />
                            <?php
                            $offset = 0.0;
                            foreach ($topServices as $idx => $ts):
                                $seg = max(1.0, (float)($ts['pct_cnt'] ?? 0));
                                $col = $donutColors[$idx % count($donutColors)];
                            ?>
                                <circle cx="18" cy="18" r="14" fill="none" stroke="<?= $col ?>" stroke-width="4.5"
                                        stroke-dasharray="<?= $seg ?> 100" stroke-dashoffset="-<?= $offset ?>" />
                            <?php
                                $offset += $seg;
                            endforeach;
                            ?>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <strong class="text-lg font-display font-extrabold text-slate-900"><?= count($topServices) ?></strong>
                            <span class="text-[9px] font-bold uppercase text-slate-400">Dịch vụ</span>
                        </div>
                    </div>

                    <div class="flex-1 w-full space-y-2 text-xs">
                        <?php foreach ($topServices as $idx => $ts):
                            $col = $donutColors[$idx % count($donutColors)];
                        ?>
                            <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-dominant-bg/60">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: <?= $col ?>;"></span>
                                    <span class="font-semibold text-slate-800 truncate" title="<?= htmlspecialchars((string)$ts['name']) ?>"><?= htmlspecialchars((string)$ts['name']) ?></span>
                                </div>
                                <strong class="kc-srv-val font-bold text-secondary shrink-0 tabular-nums"
                                        data-pct="<?= number_format((float)$ts['pct_cnt'], 1) ?>% (<?= (int)$ts['use_count'] ?>)"
                                        data-money="<?= formatMoney($ts['total_rev']) ?>">
                                    <?= number_format((float)$ts['pct_cnt'], 1) ?>% (<?= (int)$ts['use_count'] ?>)
                                </strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Hàng 4: Thuốc & Vật Tư Sắp Hết Hạn / Tồn Thấp -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-display font-bold text-base text-secondary">Thuốc &amp; Vật Tư Sắp Hết Hạn / Tồn Thấp</h2>
            <div class="flex gap-3 text-xs font-bold">
                <a href="index.php?page=admin&action=pharmacy" class="text-secondary hover:underline">Kho thuốc →</a>
                <a href="index.php?page=admin&action=supplies" class="text-accent-teal hover:underline">Kho vật tư →</a>
            </div>
        </div>
        <div class="grid md:grid-cols-2 gap-4 text-xs">
            <div class="space-y-2">
                <div class="font-bold text-slate-500 uppercase text-[11px]">Thuốc sắp hết hạn / tồn thấp</div>
                <?php if (empty($medAlerts)): ?>
                    <div class="p-3 rounded-2xl bg-emerald-50 text-emerald-700 font-semibold">Kho thuốc đang ở trạng thái an toàn.</div>
                <?php else: foreach (array_slice($medAlerts, 0, 5) as $ma): ?>
                    <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 flex justify-between items-center gap-2">
                        <span class="font-bold text-amber-900">💊 <?= htmlspecialchars((string)($ma['med_name'] ?? $ma['name'] ?? $ma['title'] ?? 'Thuốc cảnh báo')) ?><?= !empty($ma['lot_no']) ? ' (' . htmlspecialchars((string)$ma['lot_no']) . ')' : '' ?></span>
                        <span class="text-amber-700 font-semibold shrink-0"><?= htmlspecialchars((string)($ma['detail'] ?? $ma['message'] ?? 'Cận hạn / Tồn thấp')) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <div class="space-y-2">
                <div class="font-bold text-slate-500 uppercase text-[11px]">Vật tư y tế cần theo dõi tồn kho</div>
                <?php if (empty($lowSupplies)): ?>
                    <div class="p-3 rounded-2xl bg-emerald-50 text-emerald-700 font-semibold">Vật tư y tế đang đủ định mức tồn kho an toàn.</div>
                <?php else: foreach ($lowSupplies as $ls): ?>
                    <div class="p-3 rounded-2xl bg-orange-50 border border-orange-200 flex justify-between items-center gap-2">
                        <span class="font-bold text-orange-900">📦 <?= htmlspecialchars((string)$ls['name']) ?></span>
                        <span class="text-orange-700 font-semibold shrink-0">Còn <?= (int)$ls['stock'] ?> <?= htmlspecialchars((string)$ls['unit']) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const KC_DRILLDOWN = <?= json_encode($report['chart_drilldown'] ?? [], JSON_UNESCAPED_UNICODE) ?>;

function kcDashFmtShort(val) {
    val = Number(val || 0);
    if (val <= 0) return '0đ';
    if (val >= 1000000) {
        const m = (val / 1000000).toFixed(2).replace(/\.?0+$/, '');
        return m + 'tr';
    }
    if (val >= 1000) {
        return Math.round(val / 1000).toLocaleString('vi-VN') + 'k';
    }
    return Math.round(val).toLocaleString('vi-VN') + 'đ';
}

function kcDashFmtMoney(val) {
    return Math.round(Number(val || 0)).toLocaleString('vi-VN') + ' đ';
}

function kcDashEsc(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

const KcRevZoom = (() => {
    const stack = [];
    let currentView = null;
    let lastWheelAt = 0;

    function parseIsoDate(iso) {
        const [y, m, d] = iso.split('-').map(n => parseInt(n, 10));
        return new Date(y, m - 1, d);
    }

    function fmtIso(dt) {
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function fmtVnShort(dt) {
        return String(dt.getDate()).padStart(2, '0') + '/' + String(dt.getMonth() + 1).padStart(2, '0');
    }

    function fmtVnFull(dt) {
        return fmtVnShort(dt) + '/' + dt.getFullYear();
    }

    function buildMonthsView() {
        const rows = (KC_DRILLDOWN.months || []).map(m => ({
            key: m.key,
            label: m.label,
            short_label: m.short_label,
            full_label: m.full_label,
            value: Number(m.value || 0),
            count: Number(m.count || 0),
            is_break: false,
            drill_next: 'month_days',
        }));
        return {
            level: 'months',
            crumbLabel: 'Tất cả 12 tháng',
            subtitle: 'Doanh thu 12 tháng · Lăn chuột lên vào tháng bất kỳ để xem các ngày trong tháng',
            items: rows,
        };
    }

    function buildMonthDaysView(ymKey, fullLabel) {
        const [y, m] = ymKey.split('-').map(n => parseInt(n, 10));
        const totalDays = new Date(y, m, 0).getDate();
        const dayMap = KC_DRILLDOWN.day_map || {};
        const items = [];
        for (let d = 1; d <= totalDays; d++) {
            const dIso = `${ymKey}-${String(d).padStart(2, '0')}`;
            const dd = dayMap[dIso] || { value: 0, count: 0 };
            const showTick = (d === 1) || (d === totalDays) || (d % 5 === 0);
            const vnShort = String(d).padStart(2, '0') + '/' + String(m).padStart(2, '0');
            items.push({
                key: dIso,
                label: showTick ? vnShort : '',
                short_label: vnShort,
                full_label: `${vnShort}/${y}`,
                value: Number(dd.value || 0),
                count: Number(dd.count || 0),
                is_break: false,
                drill_next: 'day_shifts',
            });
        }
        return {
            level: 'month_days',
            crumbLabel: fullLabel || (`Tháng ${String(m).padStart(2, '0')}/${y}`),
            subtitle: `Chi tiết ${totalDays} ngày của ${fullLabel || ymKey} · Lăn lên vào ngày để xem các Ca`,
            items,
        };
    }

    function buildDaysRangeView(startIso, endIso, label) {
        const dayMap = KC_DRILLDOWN.day_map || {};
        const dtStart = parseIsoDate(startIso);
        const dtEnd = parseIsoDate(endIso);
        const days = [];
        for (let dt = new Date(dtStart); dt <= dtEnd; dt.setDate(dt.getDate() + 1)) {
            days.push(new Date(dt));
        }
        const diffDays = days.length;
        const items = days.map((dt, idx) => {
            const dIso = fmtIso(dt);
            const dd = dayMap[dIso] || { value: 0, count: 0 };
            const showTick = (diffDays <= 10) || (idx === 0) || (idx === diffDays - 1) || (idx % 5 === 0);
            return {
                key: dIso,
                label: showTick ? fmtVnShort(dt) : '',
                short_label: fmtVnShort(dt),
                full_label: fmtVnFull(dt),
                value: Number(dd.value || 0),
                count: Number(dd.count || 0),
                is_break: false,
                drill_next: 'day_shifts',
            };
        });
        return {
            level: 'days_range',
            crumbLabel: label || 'Các ngày trong kỳ',
            subtitle: `Doanh thu từng ngày (${fmtVnShort(dtStart)} – ${fmtVnShort(dtEnd)}) · Lăn lên vào ngày để xem các Ca`,
            items,
        };
    }

    function buildDayShiftsView(dIso, fullLabel) {
        const dayData = (KC_DRILLDOWN.day_map || {})[dIso] || { blocks: {} };
        const blocks = [...(KC_DRILLDOWN.shift_blocks || [])];
        if (dayData.blocks && dayData.blocks.early_hours && dayData.blocks.early_hours.count > 0 && KC_DRILLDOWN.early_block) {
            blocks.unshift(KC_DRILLDOWN.early_block);
        }
        if (dayData.blocks && dayData.blocks.after_hours && dayData.blocks.after_hours.count > 0 && KC_DRILLDOWN.after_block) {
            blocks.push(KC_DRILLDOWN.after_block);
        }
        const vnDate = fullLabel || fmtVnFull(parseIsoDate(dIso));
        const items = blocks.map(blk => {
            const bd = (dayData.blocks && dayData.blocks[blk.key]) ? dayData.blocks[blk.key] : { value: 0, count: 0 };
            return {
                key: blk.key,
                day_iso: dIso,
                block_def: blk,
                label: blk.label,
                short_label: blk.label,
                full_label: `${blk.full_label} · ${vnDate}`,
                value: Number(bd.value || 0),
                count: Number(bd.count || 0),
                is_break: !!blk.is_break,
                drill_next: 'shift_hours',
            };
        });
        return {
            level: 'day_shifts',
            crumbLabel: vnDate,
            subtitle: `Doanh thu theo Ca & Khoảng nghỉ (${vnDate}) · Lăn lên vào Ca để xem từng giờ`,
            items,
        };
    }

    function buildShiftHoursView(dIso, blkDef) {
        const dayData = (KC_DRILLDOWN.day_map || {})[dIso] || { blocks: {} };
        const blkData = (dayData.blocks && dayData.blocks[blkDef.key]) ? dayData.blocks[blkDef.key] : { slots: {} };
        const vnDate = fmtVnFull(parseIsoDate(dIso));
        const items = (blkDef.slots || []).map(sl => {
            const sd = (blkData.slots && blkData.slots[sl.key]) ? blkData.slots[sl.key] : { value: 0, count: 0 };
            return {
                key: sl.key,
                label: sl.label,
                short_label: sl.label,
                full_label: `${sl.full_label} · ${blkDef.full_label} · ${vnDate}`,
                value: Number(sd.value || 0),
                count: Number(sd.count || 0),
                is_break: !!blkDef.is_break,
                drill_next: null,
            };
        });
        return {
            level: 'shift_hours',
            crumbLabel: blkDef.label,
            subtitle: `Chi tiết từng giờ: ${blkDef.full_label} (${vnDate}) · Lăn xuống để quay lại Ca`,
            items,
        };
    }

    function render(view) {
        currentView = view;
        const items = view.items || [];
        let maxVal = 0;
        let totalVal = 0;
        let peakLabel = '—';
        for (const it of items) {
            totalVal += it.value;
            if (it.value > maxVal) {
                maxVal = it.value;
                peakLabel = it.full_label;
            }
        }
        const chartMax = maxVal > 0 ? maxVal : 100000;
        const avgVal = items.length ? (totalVal / items.length) : 0;

        const subEl = document.getElementById('kc-chart-subtitle');
        const peakEl = document.getElementById('kc-chart-peak');
        const avgEl = document.getElementById('kc-chart-avg');
        const totEl = document.getElementById('kc-chart-total');
        if (subEl) subEl.textContent = view.subtitle || '';
        if (peakEl) peakEl.textContent = maxVal > 0 ? `${peakLabel} (${kcDashFmtShort(maxVal)})` : 'Chưa có phát sinh (0đ)';
        if (avgEl) avgEl.textContent = kcDashFmtShort(avgVal);
        if (totEl) totEl.textContent = kcDashFmtMoney(totalVal);

        const yEl = document.getElementById('kc-chart-yaxis');
        if (yEl) {
            yEl.innerHTML = [1, 0.75, 0.5, 0.25, 0]
                .map(r => `<span>${r === 0 ? '0đ' : kcDashFmtShort(chartMax * r)}</span>`)
                .join('');
        }

        const bcEl = document.getElementById('kc-chart-breadcrumb');
        const zOutBtn = document.getElementById('kc-chart-zoom-out-btn');
        if (bcEl) {
            bcEl.innerHTML = stack.map((st, idx) => {
                const isLast = idx === stack.length - 1;
                const sep = idx > 0 ? '<span class="text-slate-400">›</span>' : '';
                if (isLast) {
                    return `${sep}<span class="px-2 py-0.5 rounded-lg bg-secondary text-white font-bold">${kcDashEsc(st.crumbLabel)}</span>`;
                }
                return `${sep}<button type="button" onclick="KcRevZoom.jumpTo(${idx})" class="px-2 py-0.5 rounded-lg hover:bg-white text-secondary font-bold cursor-pointer">${kcDashEsc(st.crumbLabel)}</button>`;
            }).join('');
        }
        if (zOutBtn) {
            zOutBtn.classList.toggle('hidden', stack.length <= 1);
        }

        const wrap = document.getElementById('kc-chart-bars-wrap');
        if (!wrap) return;
        const hideTopLabels = items.length > 16;
        wrap.innerHTML = items.map((it, idx) => {
            const pct = it.value > 0 ? Math.max(5, Math.round((it.value / chartMax) * 1000) / 10) : 0;
            const isPeak = it.value > 0 && it.value >= maxVal;
            const trackCls = it.is_break
                ? 'bg-amber-50/75 border border-dashed border-amber-300/80'
                : 'bg-dominant-bg/80 border border-dominant-border/40 group-hover:border-secondary/60';
            const barCls = it.is_break
                ? 'bg-gradient-to-t from-amber-500 to-orange-400'
                : (isPeak
                    ? 'bg-gradient-to-t from-secondary to-accent shadow-md shadow-emerald-500/20'
                    : 'bg-gradient-to-t from-secondary/85 to-secondary-soft group-hover:from-secondary group-hover:to-accent');
            const zeroBar = it.is_break ? 'bg-amber-200' : 'bg-dominant-border/70';
            const lblCls = it.is_break ? 'text-amber-700 italic' : 'text-slate-500';
            const topValHtml = (it.value > 0 && (!hideTopLabels || isPeak))
                ? `<span class="absolute -top-4 text-[10px] font-bold ${it.is_break ? 'text-amber-700' : 'text-secondary'} whitespace-nowrap hidden sm:inline">${kcDashFmtShort(it.value)}</span>`
                : '';
            const cursorCls = it.drill_next ? 'cursor-pointer' : 'cursor-default';
            return `
                <div data-col-idx="${idx}" class="kc-chart-col flex-1 min-w-0 h-full flex flex-col items-center group relative ${cursorCls}">
                    <div class="w-full flex-1 flex items-end justify-center pb-0.5 relative">
                        <div class="w-full max-w-[46px] h-full rounded-t-xl flex items-end justify-center overflow-hidden transition ${trackCls}">
                            ${it.value > 0
                                ? `<div class="w-full rounded-t-xl transition-all duration-300 ${barCls}" style="height: ${pct}%;"></div>`
                                : `<div class="w-full h-[2px] ${zeroBar}"></div>`}
                        </div>
                        ${topValHtml}
                    </div>
                    <div class="h-8 flex items-center justify-center text-[10px] font-semibold ${lblCls} truncate w-full text-center px-0.5">
                        ${kcDashEsc(it.label)}
                    </div>
                </div>`;
        }).join('');
    }

    function drillInto(colIdx) {
        if (!currentView || !currentView.items || !currentView.items[colIdx]) return false;
        const item = currentView.items[colIdx];
        if (!item.drill_next) return false;
        let nextView = null;
        if (item.drill_next === 'month_days') {
            nextView = buildMonthDaysView(item.key, item.full_label);
        } else if (item.drill_next === 'day_shifts') {
            nextView = buildDayShiftsView(item.key, item.full_label);
        } else if (item.drill_next === 'shift_hours') {
            nextView = buildShiftHoursView(item.day_iso, item.block_def);
        }
        if (!nextView) return false;
        stack.push(nextView);
        render(nextView);
        hideTooltip();
        return true;
    }

    function zoomOut() {
        if (stack.length <= 1) return false;
        stack.pop();
        render(stack[stack.length - 1]);
        hideTooltip();
        return true;
    }

    function jumpTo(idx) {
        if (idx < 0 || idx >= stack.length - 1) return;
        stack.length = idx + 1;
        render(stack[stack.length - 1]);
        hideTooltip();
    }

    function findColIdxByEvent(e) {
        const direct = e.target.closest?.('.kc-chart-col');
        if (direct && direct.hasAttribute('data-col-idx')) {
            return parseInt(direct.getAttribute('data-col-idx'), 10);
        }
        const cols = Array.from(document.querySelectorAll('#kc-chart-bars-wrap .kc-chart-col'));
        if (!cols.length) return -1;
        let bestIdx = 0;
        let bestDist = Infinity;
        cols.forEach((col, i) => {
            const rect = col.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const d = Math.abs(e.clientX - cx);
            if (d < bestDist) {
                bestDist = d;
                bestIdx = i;
            }
        });
        return bestIdx;
    }

    function showTooltipFor(e, colIdx) {
        const tip = document.getElementById('kc-chart-tooltip');
        if (!tip || !currentView || !currentView.items || !currentView.items[colIdx]) return;
        const item = currentView.items[colIdx];
        let hint = '';
        if (item.drill_next === 'month_days') hint = 'Lăn lên / Click: xem các ngày trong tháng';
        else if (item.drill_next === 'day_shifts') hint = 'Lăn lên / Click: xem các Ca của ngày';
        else if (item.drill_next === 'shift_hours') hint = 'Lăn lên / Click: xem từng giờ của Ca';
        else if (stack.length > 1) hint = 'Lăn xuống để thu nhỏ quay lại';

        tip.innerHTML = `
            <div class="font-bold text-white">${kcDashEsc(item.full_label || item.short_label)}</div>
            <div class="text-emerald-200 font-semibold mt-0.5">${kcDashFmtMoney(item.value)} · ${item.count} hóa đơn</div>
            ${hint ? `<div class="text-[10px] text-teal-200/90 mt-1 border-t border-white/15 pt-1">${kcDashEsc(hint)}</div>` : ''}
        `;
        tip.classList.remove('hidden');

        const tipW = tip.offsetWidth || 200;
        const tipH = tip.offsetHeight || 60;
        let left = e.clientX - tipW / 2;
        left = Math.max(10, Math.min(window.innerWidth - tipW - 10, left));
        let top = e.clientY - tipH - 16;
        if (top < 10) top = e.clientY + 18;
        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
    }

    function hideTooltip() {
        const tip = document.getElementById('kc-chart-tooltip');
        if (tip) tip.classList.add('hidden');
    }

    function init() {
        if (!KC_DRILLDOWN || !KC_DRILLDOWN.initial_level) return;
        let rootView = null;
        if (KC_DRILLDOWN.initial_level === 'day_shifts') {
            rootView = buildDayShiftsView(KC_DRILLDOWN.today_iso, '');
        } else if (KC_DRILLDOWN.initial_level === 'days_range') {
            rootView = buildDaysRangeView(KC_DRILLDOWN.range_start, KC_DRILLDOWN.range_end, KC_DRILLDOWN.period_label);
        } else {
            rootView = buildMonthsView();
        }
        stack.length = 0;
        stack.push(rootView);
        render(rootView);

        const zone = document.getElementById('kc-chart-interactive-zone');
        if (zone) {
            zone.addEventListener('mousemove', (e) => {
                const idx = findColIdxByEvent(e);
                if (idx >= 0) showTooltipFor(e, idx);
                else hideTooltip();
            });
            zone.addEventListener('mouseleave', hideTooltip);
            zone.addEventListener('click', (e) => {
                const idx = findColIdxByEvent(e);
                if (idx >= 0) drillInto(idx);
            });
            zone.addEventListener('wheel', (e) => {
                if (Math.abs(e.deltaY) < 4) return;
                const now = Date.now();
                const idx = findColIdxByEvent(e);
                if (e.deltaY < 0) {
                    const target = currentView?.items?.[idx];
                    if (target && target.drill_next) {
                        e.preventDefault();
                        if (now - lastWheelAt < 220) return;
                        lastWheelAt = now;
                        drillInto(idx);
                    }
                } else if (e.deltaY > 0) {
                    if (stack.length > 1) {
                        e.preventDefault();
                        if (now - lastWheelAt < 220) return;
                        lastWheelAt = now;
                        zoomOut();
                    }
                }
            }, { passive: false });
        }
    }

    return { init, zoomOut, jumpTo };
})();

function kcChartZoomOut() {
    KcRevZoom.zoomOut();
}

document.addEventListener('DOMContentLoaded', () => {
    KcRevZoom.init();
});

function kcDashSetSrvUnit(unit) {
    const pBtn = document.getElementById('kc-srv-pct');
    const mBtn = document.getElementById('kc-srv-money');
    if (pBtn && mBtn) {
        pBtn.className = unit === 'pct'
            ? 'px-2.5 py-0.5 rounded-lg bg-secondary text-white cursor-pointer'
            : 'px-2.5 py-0.5 rounded-lg text-slate-500 cursor-pointer';
        mBtn.className = unit === 'money'
            ? 'px-2.5 py-0.5 rounded-lg bg-secondary text-white cursor-pointer'
            : 'px-2.5 py-0.5 rounded-lg text-slate-500 cursor-pointer';
    }
    document.querySelectorAll('.kc-srv-val').forEach((el) => {
        const val = el.getAttribute('data-' + unit);
        if (val !== null) el.textContent = val;
    });
}
</script>
