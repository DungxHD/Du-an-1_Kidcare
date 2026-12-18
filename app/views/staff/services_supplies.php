<?php
$tab = ($_GET['tab'] ?? 'services') === 'supplies' ? 'supplies' : 'services';
$danh_muc_dich_vu = $danh_muc_dich_vu ?? [];
$danh_sach_vat_tu = $danh_sach_vat_tu ?? [];
$vat_tu_sap_het = $vat_tu_sap_het ?? [];
$tu_khoa = $tu_khoa ?? '';
$chi_sap_het = !empty($chi_sap_het);
?>
<div class="space-y-6">
    <?php if (!empty($thong_bao_tam['noi_dung'])): ?>
        <div class="p-4 rounded-2xl border text-xs sm:text-sm font-semibold flex items-center gap-2 <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <i data-lucide="<?= !empty($thong_bao_tam['thanh_cong']) ? 'check-circle-2' : 'alert-circle' ?>" class="w-4 h-4 shrink-0"></i>
            <span><?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Danh mục Dịch vụ kỹ thuật</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-1"><?= count($danh_muc_dich_vu) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Danh mục Vật tư y tế</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-1"><?= count($danh_sach_vat_tu) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Vật tư sắp hết (&le; 25)</div>
            <div class="font-display font-extrabold text-2xl text-rose-600 mt-1"><?= count($vat_tu_sap_het) ?></div>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-5 pt-4 pb-3 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <a href="index.php?page=staff&action=dich_vu_vat_tu&tab=services"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $tab === 'services' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                    Dịch vụ Kỹ thuật (<?= count($danh_muc_dich_vu) ?>)
                </a>
                <a href="index.php?page=staff&action=dich_vu_vat_tu&tab=supplies"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $tab === 'supplies' && !$chi_sap_het ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                    Kho Vật tư Y tế (<?= count($danh_sach_vat_tu) ?>)
                </a>
                <a href="index.php?page=staff&action=dich_vu_vat_tu&tab=supplies&chi_sap_het=1"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $chi_sap_het ? 'bg-rose-600 text-white shadow-sm' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' ?>">
                    Vật tư sắp hết (<?= count($vat_tu_sap_het) ?>)
                </a>
            </div>
            <form method="GET" action="index.php" class="flex gap-2">
                <input type="hidden" name="page" value="staff">
                <input type="hidden" name="action" value="dich_vu_vat_tu">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <input type="search" name="tu_khoa" value="<?= htmlspecialchars((string)$tu_khoa) ?>" placeholder="Tìm dịch vụ / vật tư..." class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs w-56">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">Tìm</button>
            </form>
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
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($danh_muc_dich_vu)): ?>
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Không có dịch vụ phù hợp.</td></tr>
                        <?php else: foreach ($danh_muc_dich_vu as $idx => $dv): ?>
                            <tr class="hover:bg-dominant-bg/40">
                                <td class="px-5 py-3.5 font-semibold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="px-5 py-3.5 font-bold text-slate-900"><?= htmlspecialchars((string)($dv['name'] ?? '')) ?></td>
                                <td class="px-5 py-3.5 text-slate-600"><?= htmlspecialchars((string)($dv['category'] ?? '')) ?></td>
                                <td class="px-5 py-3.5 font-semibold text-secondary"><?= htmlspecialchars((string)($dv['room'] ?? '')) ?></td>
                                <td class="px-5 py-3.5 text-right font-bold text-accent tabular-nums"><?= formatMoney((float)($dv['price'] ?? 0)) ?></td>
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
                            <th class="px-5 py-3.5 text-center">Tồn kho hiện tại</th>
                            <th class="px-5 py-3.5 text-right">Nhập bổ sung</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($danh_sach_vat_tu)): ?>
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Không có vật tư y tế phù hợp.</td></tr>
                        <?php else: foreach ($danh_sach_vat_tu as $idx => $vt):
                            $ton = (int)($vt['stock'] ?? 0);
                            $sap_het = $ton <= 25;
                        ?>
                            <tr class="hover:bg-dominant-bg/40">
                                <td class="px-5 py-3.5 font-semibold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="px-5 py-3.5 font-bold text-slate-900"><?= htmlspecialchars((string)($vt['name'] ?? '')) ?></td>
                                <td class="px-5 py-3.5 text-slate-600"><?= htmlspecialchars((string)($vt['unit'] ?? '')) ?></td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $sap_het ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?>">
                                        <?= $ton ?> <?= htmlspecialchars((string)($vt['unit'] ?? '')) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <form onsubmit="kcNhapVatTu(event, this)" class="inline-flex items-center gap-1.5">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="ma_vat_tu" value="<?= (int)($vt['id'] ?? 0) ?>">
                                        <input type="number" name="so_luong_nhap" min="1" max="5000" value="20" class="w-16 px-2 py-1 rounded-lg border border-dominant-border text-xs text-center font-bold">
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
async function kcNhapVatTu(e, form) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=nhap_bo_sung_vat_tu', new FormData(form));
        showToast('Nhập kho thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
