<div class="space-y-6">
    <?php if (!empty($lowStock)): ?>
        <div class="bg-red-50 border border-red-200 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-red-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-octagon" class="w-4 h-4 text-red-600"></i> Cảnh báo Thuốc Sắp Hết / Hết Kho (<?= count($lowStock) ?> danh mục)</div>
                <div class="flex flex-wrap gap-2 mt-1">
                    <?php foreach ($lowStock as $lm): ?>
                        <span class="px-3 py-1 rounded-full bg-white border border-red-200 font-semibold"><?= htmlspecialchars($lm['name']) ?>: còn <strong><?= (int)$lm['stock'] ?> <?= htmlspecialchars($lm['unit']) ?></strong></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Dispensing Queue (Paid Orders Ready for FEFO Dispense) -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Đơn Thuốc Chờ Cấp Phát</h2>
                <p class="text-xs text-slate-500 mt-0.5">Ưu tiên xuất các lô thuốc có hạn sử dụng gần nhất.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-accent-tealLight text-accent-teal text-xs font-bold"><?= count($dispensingQueue) ?> đơn sẵn sàng</span>
        </div>

        <?php if (empty($dispensingQueue)): ?>
            <div class="p-8 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Hiện không còn đơn thuốc nào chờ cấp phát.</div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 gap-4">
                <?php foreach ($dispensingQueue as $ord): ?>
                    <div class="p-5 rounded-3xl bg-dominant-bg/50 border border-dominant-border space-y-3 flex flex-col justify-between">
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold"><?= htmlspecialchars($ord['code']) ?></span>
                                    <h3 class="font-bold text-base text-slate-900 mt-1"><?= htmlspecialchars($ord['patient_name']) ?></h3>
                                    <div class="text-xs text-slate-500"><?= htmlspecialchars($ord['phone']) ?> · <?= htmlspecialchars($ord['doctor']) ?></div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-orange-100 text-accent text-[11px] font-bold">Chờ phát</span>
                            </div>
                            <div class="space-y-1.5 pt-2 border-t border-dominant-border">
                                <?php foreach ($ord['items'] as $it): ?>
                                    <div class="p-2.5 rounded-xl bg-white border border-dominant-border text-xs flex justify-between items-center gap-2">
                                        <div>
                                            <div class="font-bold text-slate-800"><?= htmlspecialchars($it['name']) ?></div>
                                            <div class="text-[11px] text-slate-500">Số lô: <strong><?= htmlspecialchars($it['lot']) ?></strong> (HSD: <?= htmlspecialchars($it['expiry']) ?>) · <?= htmlspecialchars($it['dose_guide']) ?></div>
                                        </div>
                                        <span class="font-bold text-secondary whitespace-nowrap">x<?= (int)$it['qty'] ?> <?= htmlspecialchars($it['unit']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button type="button" <?= ClinicService::permLockAttr('stf_dispense_order', 'Xác nhận cấp phát thuốc') ?> onclick="kcDispenseOrder('<?= htmlspecialchars($ord['id']) ?>')" class="w-full py-2.5 rounded-2xl bg-accent-teal hover:bg-teal-700 text-white text-xs font-bold shadow-md transition">
                            Xác Nhận Cấp Phát Thuốc
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Live FEFO Inventory Quick Table -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <h2 class="font-display font-bold text-base text-secondary">Tồn Kho Dược Tại Quầy &amp; Cảnh Báo Nhập Kho</h2>
        <div class="overflow-x-auto rounded-2xl border border-dominant-border">
            <table class="w-full text-left text-xs">
                <thead class="bg-dominant-bg text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3">Thuốc &amp; Hoạt chất</th>
                        <th class="px-4 py-3">Lô hạn gần nhất</th>
                        <th class="px-4 py-3">Tổng tồn</th>
                        <th class="px-4 py-3">Trạng thái</th>
                        <th class="px-4 py-3 text-right">Thao tác Dược sĩ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($medications as $m): ?>
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($m['name']) ?></div>
                                <div class="text-slate-500"><?= htmlspecialchars($m['active_ingredient']) ?></div>
                            </td>
                            <td class="px-4 py-3 font-medium text-secondary"><?= htmlspecialchars($m['nearest_lot']) ?> (<?= htmlspecialchars($m['nearest_expiry']) ?>)</td>
                            <td class="px-4 py-3 font-bold text-slate-900"><?= (int)$m['stock_qty'] ?> <?= htmlspecialchars($m['unit']) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full font-bold <?= $m['status'] === 'available' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>">
                                    <?= $m['status'] === 'available' ? 'Đủ hàng' : 'Sắp hết / Hết' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button" <?= ClinicService::permLockAttr('stf_dispense_stock', 'Nhập bổ sung tồn kho thuốc') ?> onclick="kcQuickRestock(<?= (int)$m['id'] ?>)" class="px-2.5 py-1 rounded-xl bg-secondary text-white font-bold">+20 nhập nhanh</button>
                                <button type="button" <?= ClinicService::permLockAttr('stf_dispense_stock', 'Báo thiếu thuốc') ?> onclick="kcReportShortage(<?= (int)$m['id'] ?>)" class="px-2.5 py-1 rounded-xl border border-red-200 text-red-600 font-semibold">Báo thiếu thuốc</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function kcDispenseOrder(id) {
    try {
        const res = await kcPost('index.php?page=staff&action=dispense_order', { id });
        showToast('Cấp phát hoàn tất', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi cấp phát', err.message, 'error'); }
}
async function kcQuickRestock(id) {
    try {
        const res = await kcPost('index.php?page=staff&action=restock_medication', { id, qty: 20 });
        showToast('Nhập kho thành công', res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
async function kcReportShortage(id) {
    try {
        const res = await kcPost('index.php?page=staff&action=medication_shortage', { id });
        showToast('Đã gửi cảnh báo', res.message, 'info');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
