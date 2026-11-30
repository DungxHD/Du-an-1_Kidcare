<div class="space-y-6">
    <!-- Top Stats Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Đang chờ tại sảnh</div>
            <div class="font-display font-extrabold text-3xl text-secondary mt-2"><?= (int)$stats['waiting'] ?></div>
            <div class="text-[11px] text-slate-400 mt-1">Hàng đợi hôm nay</div>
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
            <a href="index.php?page=staff&action=dispensing" class="text-[11px] font-bold text-accent-teal hover:underline mt-1 inline-block">Mở Quầy Dược →</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Next in Queue -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-lg text-secondary">Hàng Đợi Sắp Vào Khám</h2>
                <div class="flex gap-2">
                    <button type="button" onclick="kcStaffCallNext()" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition flex items-center gap-1.5">
                        <i data-lucide="megaphone" class="w-3.5 h-3.5"></i> Gọi số tiếp theo
                    </button>
                    <a href="index.php?page=staff&action=queue" class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">Chi tiết</a>
                </div>
            </div>
            <?php if (empty($nextQueue)): ?>
                <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Không có bệnh nhi nào đang chờ trong hàng đợi.</div>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($nextQueue as $q): ?>
                        <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1.5 rounded-xl bg-secondary text-white font-display font-bold text-xs"><?= htmlspecialchars($q['number']) ?></span>
                                <div>
                                    <div class="font-bold text-sm text-slate-900 flex items-center gap-2">
                                        <?= htmlspecialchars($q['patient_name']) ?>
                                        <?php if (!empty($q['priority'])): ?><span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold">Ưu tiên</span><?php endif; ?>
                                    </div>
                                    <div class="text-xs text-slate-500"><?= htmlspecialchars($q['doctor']) ?> · <?= htmlspecialchars($q['room']) ?> · SĐT: <?= htmlspecialchars($q['phone']) ?></div>
                                </div>
                            </div>
                            <button type="button" onclick="kcStaffStartQueue('<?= htmlspecialchars($q['number']) ?>')" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Mời vào khám</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Room Overview + Urgent Billing -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-base text-secondary">Trạng Thái Buồng Khám</h2>
                    <a href="index.php?page=staff&action=scheduling" class="text-xs font-bold text-accent hover:underline">Điều phối →</a>
                </div>
                <div class="space-y-2.5">
                    <?php foreach ($rooms as $r): ?>
                        <div class="p-3.5 rounded-2xl bg-dominant-bg/60 border border-dominant-border flex items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($r['code']) ?> — <?= htmlspecialchars($r['name']) ?></div>
                                <div class="text-slate-500 mt-0.5"><?= htmlspecialchars($r['doctor']) ?> · Chờ: <strong><?= (int)$r['waiting'] ?> bé</strong></div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full font-bold <?= $r['status'] === 'busy' ? 'bg-amber-100 text-amber-800' : ($r['status'] === 'paused' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700') ?>">
                                <?= htmlspecialchars($r['status_label']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-base text-secondary">Hóa Đơn Chờ Thu Ngân</h2>
                    <a href="index.php?page=staff&action=billing" class="text-xs font-bold text-accent hover:underline">Thu tiền →</a>
                </div>
                <?php if (empty($urgentBills)): ?>
                    <div class="text-xs text-slate-400">Không có hóa đơn chờ thanh toán.</div>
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
</div>

<script>
async function kcStaffCallNext() {
    try {
        const res = await kcPost('index.php?page=staff&action=queue_call_next', {});
        showToast('Đã gọi số', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Thông báo', err.message, 'warning'); }
}
async function kcStaffStartQueue(number) {
    try {
        const res = await kcPost('index.php?page=staff&action=queue_start', { number });
        showToast('Thành công', res.message, 'success');
        setTimeout(() => location.reload(), 600);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
