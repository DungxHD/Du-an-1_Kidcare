<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$period = $report['period'] ?? 'today';
$maxBucketVal = 1.0;
foreach ($report['daily_chart'] ?? [] as $b) {
    if ((float)$b['value'] > $maxBucketVal) $maxBucketVal = (float)$b['value'];
}
$ac = $report['action_counts'] ?? [];
?>
<div class="space-y-6">
    <!-- Period Filters & CSV Export -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <?php foreach (['today' => 'Hôm nay', 'week' => '7 ngày qua', 'month' => '30 ngày qua', 'all' => 'Toàn bộ SQL'] as $pKey => $pLbl): ?>
                <a href="index.php?page=admin&action=dashboard&period=<?= $pKey ?>"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $period === $pKey ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                    <?= $pLbl ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="page" value="admin">
            <input type="hidden" name="action" value="dashboard">
            <input type="hidden" name="period" value="custom">
            <input type="date" name="from" value="<?= htmlspecialchars($report['from_date']) ?>" class="px-3 py-1.5 rounded-xl border border-dominant-border">
            <span class="text-slate-400">→</span>
            <input type="date" name="to" value="<?= htmlspecialchars($report['to_date']) ?>" class="px-3 py-1.5 rounded-xl border border-dominant-border">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-dominant-bg border border-dominant-border font-bold text-secondary hover:bg-secondary-light">Lọc</button>
            <a href="index.php?page=admin&action=dashboard&period=<?= htmlspecialchars($period) ?>&from=<?= htmlspecialchars($report['from_date']) ?>&to=<?= htmlspecialchars($report['to_date']) ?>&export=csv"
               class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold flex items-center gap-1.5 shadow-sm">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> Xuất Excel CSV
            </a>
        </form>
    </div>

    <!-- 4 Top Revenue Source KPI Cards -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-secondary to-secondary-soft rounded-3xl p-5 text-white shadow-lg">
            <div class="text-xs text-sky-100 font-semibold">Tổng Doanh Thu Thực Thu (<?= htmlspecialchars($report['period_label']) ?>)</div>
            <div class="font-display font-extrabold text-xl xl:text-2xl mt-2 whitespace-nowrap"><?= formatMoney($report['total_revenue']) ?></div>
            <div class="text-[11px] text-sky-200 mt-1"><?= (int)$report['total_visits'] ?> hóa đơn đã thu · Chờ thu: <?= formatMoney($report['pending_revenue'] ?? 0) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Nguồn 1: Khám Lâm Sàng</div>
            <div class="font-display font-extrabold text-xl xl:text-2xl text-secondary mt-2 whitespace-nowrap"><?= formatMoney($report['exam_revenue']) ?></div>
            <div class="text-[11px] text-slate-400 mt-1"><?= (int)$report['exam_count'] ?> lượt khám hoàn tất</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Nguồn 2: Dịch vụ CLS &amp; Vật tư</div>
            <div class="font-display font-extrabold text-xl xl:text-2xl text-accent mt-2 whitespace-nowrap"><?= formatMoney($report['service_revenue']) ?></div>
            <div class="text-[11px] text-slate-500 mt-1">CLS: <?= formatMoney($report['service_only_revenue']) ?> · VT: <?= formatMoney($report['supply_revenue']) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Nguồn 3: Doanh Thu Thuốc FEFO</div>
            <div class="font-display font-extrabold text-xl xl:text-2xl text-accent-teal mt-2 whitespace-nowrap"><?= formatMoney($report['drug_revenue']) ?></div>
            <div class="text-[11px] text-slate-500 mt-1">Tồn kho cảnh báo: <?= (int)($report['med_summary']['near_expiry_count'] ?? 0) + (int)($report['med_summary']['low_stock_count'] ?? 0) ?> mục</div>
        </div>
    </div>

    <!-- Pending Governance Actions Strip -->
    <?php if ((int)($ac['total_pending'] ?? 0) > 0): ?>
        <div class="bg-orange-50 border border-orange-200 rounded-3xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-4 text-orange-900 font-semibold">
                <span class="font-bold text-accent flex items-center gap-1.5"><i data-lucide="bell-ring" class="w-4 h-4"></i> Việc cần Admin xử lý (<?= (int)$ac['total_pending'] ?>):</span>
                <span>Đánh giá chờ duyệt: <strong><?= (int)($ac['pending_reviews'] ?? 0) ?></strong></span>
                <span>Khiếu nại mở: <strong><?= (int)($ac['open_complaints'] ?? 0) ?></strong></span>
                <span>Duyệt hủy HĐ: <strong><?= (int)($ac['pending_cancels'] ?? 0) ?></strong></span>
                <span>Duyệt hoàn tiền: <strong><?= (int)($ac['pending_refunds'] ?? 0) ?></strong></span>
            </div>
            <a href="index.php?page=admin&action=feedback" class="px-4 py-2 rounded-xl bg-accent text-white font-bold">Mở Trung tâm Phê duyệt →</a>
        </div>
    <?php endif; ?>

    <!-- Chart + Channel Breakdown -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Biểu Đồ Doanh Thu Theo Ngày (SQL Realtime)</h2>
                <span class="text-xs text-slate-400">Đơn vị: VNĐ</span>
            </div>
            <div class="h-52 flex items-end gap-3 pt-4 border-b border-dominant-border pb-2 overflow-x-auto">
                <?php foreach ($report['daily_chart'] ?? [] as $b):
                    $pct = max(6, round(((float)$b['value'] / $maxBucketVal) * 100));
                ?>
                    <div class="flex-1 min-w-[56px] flex flex-col items-center gap-1.5 h-full justify-end">
                        <div class="text-[10px] font-bold text-secondary"><?= formatMoney($b['value']) ?></div>
                        <div class="w-full max-w-[44px] rounded-t-xl bg-gradient-to-t from-secondary to-accent transition-all" style="height: <?= $pct ?>%;"></div>
                        <div class="text-[11px] font-semibold text-slate-500"><?= htmlspecialchars($b['label']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lg:col-span-4 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <h2 class="font-display font-bold text-base text-secondary">Kênh Tiếp Đón &amp; Đặt Lịch</h2>
            <div class="space-y-3 text-xs">
                <div>
                    <div class="flex justify-between font-bold mb-1"><span>Đặt lịch Online / AI</span><span class="text-secondary"><?= (int)$report['online_count'] ?> (<?= (int)$report['online_pct'] ?>%)</span></div>
                    <div class="h-2.5 rounded-full bg-dominant-bg overflow-hidden"><div class="h-full bg-secondary rounded-full" style="width: <?= (int)$report['online_pct'] ?>%;"></div></div>
                </div>
                <div>
                    <div class="flex justify-between font-bold mb-1"><span>Trực tiếp tại Quầy</span><span class="text-accent-teal"><?= (int)$report['offline_count'] ?> (<?= (int)$report['offline_pct'] ?>%)</span></div>
                    <div class="h-2.5 rounded-full bg-dominant-bg overflow-hidden"><div class="h-full bg-accent-teal rounded-full" style="width: <?= (int)$report['offline_pct'] ?>%;"></div></div>
                </div>
                <div>
                    <div class="flex justify-between font-bold mb-1"><span>Lịch đã hủy</span><span class="text-red-600"><?= (int)$report['cancel_count'] ?> (<?= (float)$report['cancel_pct'] ?>%)</span></div>
                    <div class="h-2.5 rounded-full bg-dominant-bg overflow-hidden"><div class="h-full bg-red-500 rounded-full" style="width: <?= (float)$report['cancel_pct'] ?>%;"></div></div>
                </div>
            </div>
            <div class="pt-3 border-t border-dominant-border grid grid-cols-2 gap-2 text-xs">
                <div class="p-3 rounded-2xl bg-dominant-bg">VietQR: <strong class="block text-secondary mt-0.5"><?= formatMoney($report['staff_operations']['cashier_summary']['vietqr_total'] ?? 0) ?></strong></div>
                <div class="p-3 rounded-2xl bg-dominant-bg">Tiền mặt: <strong class="block text-emerald-700 mt-0.5"><?= formatMoney($report['staff_operations']['cashier_summary']['cash_total'] ?? 0) ?></strong></div>
            </div>
        </div>
    </div>

    <!-- Doctor Stats & Recent EMR Tables -->
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <h2 class="font-display font-bold text-base text-secondary">Hiệu Suất Doanh Thu Theo Bác Sĩ</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-500 uppercase font-bold">
                        <tr><th class="px-3 py-2.5">Bác sĩ</th><th class="px-3 py-2.5">Số ca</th><th class="px-3 py-2.5 text-right">Thực thu</th></tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($report['doctor_stats'])): ?>
                            <tr><td colspan="3" class="px-3 py-4 text-center text-slate-400">Chưa có doanh thu hoàn tất trong kỳ.</td></tr>
                        <?php else: foreach ($report['doctor_stats'] as $ds): ?>
                            <tr>
                                <td class="px-3 py-2.5 font-bold text-slate-900"><?= htmlspecialchars($ds['name']) ?> <span class="text-slate-400 font-normal">(<?= htmlspecialchars($ds['room']) ?>)</span></td>
                                <td class="px-3 py-2.5 font-semibold"><?= (int)$ds['cases'] ?></td>
                                <td class="px-3 py-2.5 text-right font-bold text-accent"><?= formatMoney($ds['total']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
            <h2 class="font-display font-bold text-base text-secondary">Bệnh Án Lâm Sàng Hoàn Tất Gần Đây</h2>
            <div class="space-y-2 max-h-64 overflow-y-auto">
                <?php foreach ($report['doctor_records'] ?? [] as $dr): ?>
                    <div class="p-3 rounded-2xl bg-dominant-bg/60 border border-dominant-border text-xs flex justify-between items-center gap-2">
                        <div>
                            <div class="font-bold text-slate-900"><?= htmlspecialchars($dr['patient_name']) ?> — <?= htmlspecialchars($dr['diagnosis']) ?></div>
                            <div class="text-slate-500"><?= htmlspecialchars($dr['doctor_name']) ?> · <?= htmlspecialchars($dr['finished_at']) ?></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-white border border-dominant-border font-bold text-secondary shrink-0"><?= count($dr['medications'] ?? []) ?> thuốc</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
