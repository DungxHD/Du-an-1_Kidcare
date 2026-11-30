<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<div class="space-y-6">
    <!-- Top Inventory Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng danh mục thuốc</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-2"><?= (int)$summary['total_meds'] ?> loại</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-amber-200 shadow-sm">
            <div class="text-xs font-semibold text-amber-700">Lô cận hạn (≤ <?= (int)$summary['alert_days'] ?> ngày)</div>
            <div class="font-display font-extrabold text-2xl text-amber-600 mt-2"><?= (int)$summary['near_expiry_count'] ?> lô</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-red-200 shadow-sm">
            <div class="text-xs font-semibold text-red-700">Đã hết hạn / Thiếu định mức</div>
            <div class="font-display font-extrabold text-2xl text-red-600 mt-2"><?= (int)$summary['expired_count'] + (int)$summary['low_stock_count'] ?> cảnh báo</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-col justify-between gap-2">
            <div>
                <div class="text-xs font-semibold text-slate-500">Giá trị tồn kho ước tính</div>
                <div class="font-display font-extrabold text-xl text-accent-teal mt-1 whitespace-nowrap"><?= formatMoney($summary['total_value']) ?></div>
            </div>
            <button type="button" onclick="openModal('modal-add-med')" class="self-start px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold whitespace-nowrap">+ Thêm thuốc mới</button>
        </div>
    </div>

    <!-- Active Alerts -->
    <?php if (!empty($summary['alerts'])): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-3xl p-5 space-y-2">
            <div class="font-bold text-sm text-amber-900 flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Cảnh Báo Kho Dược FEFO Tự Động</div>
            <div class="flex flex-wrap gap-2 text-xs">
                <?php foreach ($summary['alerts'] as $al): ?>
                    <span class="px-3 py-1.5 rounded-2xl bg-white border border-amber-200 text-amber-900 font-medium">
                        <strong><?= htmlspecialchars($al['med_name']) ?></strong> (<?= htmlspecialchars($al['lot_no']) ?>): <?= htmlspecialchars($al['detail']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Medications & Multi-Lot FEFO Table -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="p-5 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display font-bold text-base text-secondary">Danh Mục Thuốc &amp; Quản Lý Đa Lô Hạn Dùng (FEFO)</h2>
            <button type="button" onclick="openModal('modal-import-lot')" class="px-4 py-2 rounded-xl bg-secondary text-white text-xs font-bold">+ Nhập Lô Mới</button>
        </div>
        <div class="divide-y divide-dominant-border">
            <?php foreach ($medications as $m): ?>
                <div class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($m['code']) ?></span>
                                <h3 class="font-bold text-base text-slate-900"><?= htmlspecialchars($m['name']) ?></h3>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                Hoạt chất: <strong><?= htmlspecialchars($m['active_ingredient']) ?></strong> · Nhóm: <?= htmlspecialchars($m['group']) ?> · Giá bán: <strong class="text-accent"><?= formatMoney($m['price_sell']) ?> / <?= htmlspecialchars($m['default_unit']) ?></strong>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-3 py-1 rounded-full font-bold <?= $m['status'] === 'available' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>">
                                Tồn: <?= (int)$m['stock_qty'] ?> <?= htmlspecialchars($m['default_unit']) ?>
                            </span>
                            <button type="button" onclick="kcOpenImportForMed(<?= (int)$m['id'] ?>)" class="px-3 py-1.5 rounded-xl bg-secondary-light text-secondary font-bold">+ Nhập lô</button>
                        </div>
                    </div>

                    <!-- Lots Table -->
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                        <?php foreach ($m['lots'] as $l): ?>
                            <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars($l['lot_no']) ?></div>
                                    <div class="text-slate-500">HSD: <strong><?= htmlspecialchars($l['expiry']) ?></strong> · Tồn: <strong><?= (int)$l['qty'] ?></strong></div>
                                </div>
                                <div class="flex gap-1">
                                    <button type="button" onclick='kcOpenEditLot(<?= (int)$m["id"] ?>, <?= json_encode($l, JSON_UNESCAPED_UNICODE) ?>)' class="px-2 py-1 rounded-lg bg-white border border-dominant-border font-semibold">Sửa</button>
                                    <button type="button" onclick="kcOpenDisposeLot(<?= (int)$m['id'] ?>, <?= (int)($l['id'] ?? 0) ?>, '<?= htmlspecialchars($l['lot_no']) ?>', <?= (int)$l['qty'] ?>)" class="px-2 py-1 rounded-lg bg-red-50 border border-red-200 text-red-600 font-bold">Hủy</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Disposal Audit Logs -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
        <h3 class="font-display font-bold text-base text-secondary">Nhật Ký Xuất Hủy Kho Dược (SQL Audit)</h3>
        <?php if (empty($disposalLogs)): ?>
            <p class="text-xs text-slate-400">Chưa có phiếu xuất hủy nào.</p>
        <?php else: ?>
            <div class="space-y-2 text-xs">
                <?php foreach ($disposalLogs as $dl): ?>
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border flex justify-between items-center gap-2">
                        <div><strong><?= htmlspecialchars($dl['med_name']) ?></strong> (Lô <?= htmlspecialchars($dl['lot_no']) ?>) — SL hủy: <strong class="text-red-600"><?= (int)$dl['qty'] ?></strong> · Lý do: <?= htmlspecialchars($dl['reason']) ?></div>
                        <span class="text-slate-400"><?= htmlspecialchars($dl['disposed_at']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Medication Modal -->
<div id="modal-add-med" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Danh Mục Thuốc Mới</h3><button type="button" data-modal-close="modal-add-med" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=pharmacy" class="space-y-3 text-xs">
            <input type="hidden" name="med_action" value="add_med">
            <div><label class="font-bold block mb-1">Tên biệt dược *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Hoạt chất chính *</label><input type="text" name="active_ingredient" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Đơn vị</label><input type="text" name="default_unit" value="Gói" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giá bán (VNĐ) *</label><input type="number" name="price_sell" required value="15000" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="font-bold block mb-1">Số lô đầu</label><input type="text" name="lot_no" value="LO-NEW" class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
                <div><label class="font-bold block mb-1">Hạn dùng</label><input type="date" name="expiry" value="<?= date('Y-m-d', strtotime('+365 days')) ?>" class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
                <div><label class="font-bold block mb-1">SL nhập</label><input type="number" name="qty" value="50" class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Vào Kho Dược</button>
        </form>
    </div>
</div>

<!-- Import Lot Modal -->
<div id="modal-import-lot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Nhập Lô Thuốc Mới</h3><button type="button" data-modal-close="modal-import-lot" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=pharmacy" class="space-y-3 text-xs">
            <input type="hidden" name="med_action" value="import_lot">
            <div><label class="font-bold block mb-1">Chọn thuốc</label>
                <select name="med_id" id="imp-med-id" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($medications as $m): ?><option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Số lô *</label><input type="text" name="lot_no" required value="LO-<?= date('ym') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Hạn dùng FEFO *</label><input type="date" name="expiry" required value="<?= date('Y-m-d', strtotime('+300 days')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Số lượng nhập *</label><input type="number" name="qty" min="1" required value="50" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Xác Nhận Nhập Lô</button>
        </form>
    </div>
</div>

<!-- Edit Lot Modal -->
<div id="modal-edit-lot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Lô Thuốc</h3><button type="button" data-modal-close="modal-edit-lot" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=pharmacy" class="space-y-3 text-xs">
            <input type="hidden" name="med_action" value="update_lot">
            <input type="hidden" name="med_id" id="el-med-id">
            <input type="hidden" name="lot_id" id="el-lot-id">
            <input type="hidden" name="old_lot_no" id="el-old-lot">
            <div><label class="font-bold block mb-1">Số lô</label><input type="text" name="lot_no" id="el-lot-no" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Hạn dùng</label><input type="date" name="expiry" id="el-expiry" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số lượng tồn</label><input type="number" name="qty" id="el-qty" min="0" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Lưu Thay Đổi Lô</button>
        </form>
    </div>
</div>

<!-- Dispose Lot Modal -->
<div id="modal-dispose-lot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-red-700">Xuất Hủy Lô Thuốc — <span id="dl-lot-lbl"></span></h3><button type="button" data-modal-close="modal-dispose-lot" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=pharmacy" class="space-y-3 text-xs">
            <input type="hidden" name="med_action" value="dispose_lot">
            <input type="hidden" name="med_id" id="dl-med-id">
            <input type="hidden" name="lot_id" id="dl-lot-id">
            <input type="hidden" name="lot_no" id="dl-lot-no">
            <div><label class="font-bold block mb-1">Số lượng xuất hủy</label><input type="number" name="qty" id="dl-qty" min="1" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Lý do xuất hủy *</label><input type="text" name="reason" required value="Cận date / Hết hạn sử dụng" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-red-600 text-white font-bold text-sm">Xác Nhận Xuất Hủy</button>
        </form>
    </div>
</div>

<script>
function kcOpenImportForMed(medId) {
    document.getElementById('imp-med-id').value = medId;
    openModal('modal-import-lot');
}
function kcOpenEditLot(medId, lot) {
    document.getElementById('el-med-id').value = medId;
    document.getElementById('el-lot-id').value = lot.id || 0;
    document.getElementById('el-old-lot').value = lot.lot_no;
    document.getElementById('el-lot-no').value = lot.lot_no;
    document.getElementById('el-expiry').value = lot.expiry;
    document.getElementById('el-qty').value = lot.qty;
    openModal('modal-edit-lot');
}
function kcOpenDisposeLot(medId, lotId, lotNo, qty) {
    document.getElementById('dl-lot-lbl').textContent = lotNo;
    document.getElementById('dl-med-id').value = medId;
    document.getElementById('dl-lot-id').value = lotId;
    document.getElementById('dl-lot-no').value = lotNo;
    document.getElementById('dl-qty').value = qty;
    openModal('modal-dispose-lot');
}
</script>
