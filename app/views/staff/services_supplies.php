<?php
/**
 * Trang 6 Nhân viên — Quản lý Dịch vụ & Vật tư Y tế (Theo Phần I.2)
 */
$tab = ($_GET['tab'] ?? 'services') === 'supplies' ? 'supplies' : 'services';
?>
<div class="space-y-6">
    <?php if (!empty($msg)): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span><?= htmlspecialchars(match ($msg) {
                'service_saved' => 'Đã lưu cập nhật Dịch vụ kỹ thuật thành công.',
                'supply_saved' => 'Đã cập nhật Vật tư y tế thành công.',
                'supply_restocked' => 'Đã nhập thêm tồn kho Vật tư y tế.',
                default => 'Thao tác hoàn tất.',
            }) ?></span>
        </div>
    <?php endif; ?>

    <!-- KPI Strip -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng Dịch vụ kỹ thuật</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-1"><?= count($services ?? []) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Dịch vụ đang mở áp dụng</div>
            <div class="font-display font-extrabold text-2xl text-emerald-700 mt-1"><?= count(array_filter($services ?? [], fn($s) => !empty($s['active']))) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng danh mục Vật tư y tế</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-1"><?= count($supplies ?? []) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Vật tư sắp hết (&le; 25)</div>
            <div class="font-display font-extrabold text-2xl text-rose-600 mt-1"><?= count(array_filter($supplies ?? [], fn($sp) => (int)($sp['stock'] ?? 0) <= 25)) ?></div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-5 pt-4 pb-3 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2">
                <a href="index.php?page=staff&action=services_supplies&tab=services"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $tab === 'services' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                    Danh mục Dịch vụ Kỹ thuật (<?= count($services ?? []) ?>)
                </a>
                <a href="index.php?page=staff&action=services_supplies&tab=supplies"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $tab === 'supplies' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                    Kho Vật tư Y tế tiêu hao (<?= count($supplies ?? []) ?>)
                </a>
            </div>
            <input type="search" id="stf-ss-search" oninput="kcFilterSsRows(this.value)" placeholder="Tìm nhanh tên dịch vụ / vật tư..."
                   class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs w-64 focus:outline-none focus:border-secondary">
        </div>

        <?php if ($tab === 'services'): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg/70 text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5">#</th>
                            <th class="px-5 py-3.5">Tên Dịch vụ Kỹ thuật</th>
                            <th class="px-5 py-3.5">Nhóm dịch vụ</th>
                            <th class="px-5 py-3.5">Phòng thực hiện</th>
                            <th class="px-5 py-3.5 text-right">Đơn giá niêm yết</th>
                            <th class="px-5 py-3.5 text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($services)): ?>
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Chưa có dịch vụ kỹ thuật nào.</td></tr>
                        <?php else: foreach ($services as $idx => $s): ?>
                            <tr class="ss-row hover:bg-dominant-bg/40" data-search="<?= htmlspecialchars(mb_strtolower(($s['name'] ?? '') . ' ' . ($s['category'] ?? '') . ' ' . ($s['room'] ?? ''), 'UTF-8')) ?>">
                                <td class="px-5 py-3.5 font-semibold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="px-5 py-3.5 font-bold text-slate-900"><?= htmlspecialchars($s['name'] ?? '') ?></td>
                                <td class="px-5 py-3.5 text-slate-600"><?= htmlspecialchars($s['category'] ?? '') ?></td>
                                <td class="px-5 py-3.5 font-semibold text-secondary"><?= htmlspecialchars($s['room'] ?? '') ?></td>
                                <td class="px-5 py-3.5 text-right font-bold text-accent tabular-nums"><?= formatMoney((float)($s['price'] ?? 0)) ?></td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?= !empty($s['active']) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' ?>">
                                        <?= !empty($s['active']) ? 'Đang áp dụng' : 'Tạm ngưng' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg/70 text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5">#</th>
                            <th class="px-5 py-3.5">Tên Vật tư Y tế</th>
                            <th class="px-5 py-3.5">Đơn vị</th>
                            <th class="px-5 py-3.5 text-right">Đơn giá</th>
                            <th class="px-5 py-3.5 text-center">Tồn kho hiện tại</th>
                            <th class="px-5 py-3.5 text-right">Nhập bổ sung</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($supplies)): ?>
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Chưa có vật tư y tế nào.</td></tr>
                        <?php else: foreach ($supplies as $idx => $sp):
                            $stock = (int)($sp['stock'] ?? 0);
                            $isLow = $stock <= 25;
                        ?>
                            <tr class="ss-row hover:bg-dominant-bg/40" data-search="<?= htmlspecialchars(mb_strtolower(($sp['name'] ?? '') . ' ' . ($sp['unit'] ?? ''), 'UTF-8')) ?>">
                                <td class="px-5 py-3.5 font-semibold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="px-5 py-3.5 font-bold text-slate-900"><?= htmlspecialchars($sp['name'] ?? '') ?></td>
                                <td class="px-5 py-3.5 text-slate-600"><?= htmlspecialchars($sp['unit'] ?? '') ?></td>
                                <td class="px-5 py-3.5 text-right font-bold text-accent tabular-nums"><?= formatMoney((float)($sp['price'] ?? 0)) ?></td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $isLow ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?>">
                                        <?= $stock ?> <?= htmlspecialchars($sp['unit'] ?? '') ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="index.php?page=staff&action=services_supplies&tab=supplies" class="inline-flex items-center gap-1.5">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="ss_action" value="restock_supply">
                                        <input type="hidden" name="supply_id" value="<?= (int)($sp['id'] ?? 0) ?>">
                                        <input type="number" name="add_qty" min="1" max="5000" value="20" class="w-16 px-2 py-1 rounded-lg border border-dominant-border text-xs text-center font-bold">
                                        <button type="submit" <?= ClinicService::permLockAttr('stf_services_supplies_restock', 'Nhập bổ sung vật tư y tế') ?> class="px-3 py-1.5 rounded-lg bg-secondary hover:bg-secondary-dark text-white font-bold text-[11px] cursor-pointer">+ Nhập</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
function kcFilterSsRows(q) {
    const n = (q || '').trim().toLowerCase();
    document.querySelectorAll('.ss-row').forEach((tr) => {
        tr.classList.toggle('hidden', n !== '' && !(tr.dataset.search || '').includes(n));
    });
}
</script>
