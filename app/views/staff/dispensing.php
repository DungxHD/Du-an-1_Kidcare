<?php
$don_cho_cap_phat = $don_cho_cap_phat ?? [];
$don_da_cap_phat = $don_da_cap_phat ?? [];
$danh_sach_thuoc = $danh_sach_thuoc ?? [];
$thuoc_sap_het = $thuoc_sap_het ?? [];
?>
<div class="space-y-6">
    <?php if (!empty($thuoc_sap_het)): ?>
        <div class="bg-red-50 border border-red-200 rounded-3xl p-5 text-xs text-red-900 space-y-2">
            <div class="font-bold text-sm flex items-center gap-2">
                <i data-lucide="alert-octagon" class="w-4 h-4 text-red-600"></i>
                Cảnh báo thuốc sắp hết (<?= count($thuoc_sap_het) ?> danh mục)
            </div>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($thuoc_sap_het as $th): ?>
                    <span class="px-3 py-1 rounded-full bg-white border border-red-200 font-semibold">
                        <?= htmlspecialchars((string)$th['name']) ?>: còn <strong><?= (int)$th['stock'] ?> <?= htmlspecialchars((string)$th['unit']) ?></strong>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Đơn Thuốc Đã Thanh Toán — Chờ Cấp Phát</h2>
                <p class="text-xs text-slate-500 mt-0.5">Hệ thống tự ưu tiên trừ kho các lô thuốc có hạn sử dụng gần nhất (FEFO).</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-bold"><?= count($don_cho_cap_phat) ?> đơn sẵn sàng</span>
        </div>

        <?php if (empty($don_cho_cap_phat)): ?>
            <div class="p-8 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Hiện không còn đơn thuốc nào chờ cấp phát.</div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 gap-4">
                <?php foreach ($don_cho_cap_phat as $don): ?>
                    <div class="p-5 rounded-3xl bg-dominant-bg/50 border border-dominant-border space-y-3 flex flex-col justify-between">
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold"><?= htmlspecialchars((string)$don['code']) ?></span>
                                    <h3 class="font-bold text-base text-slate-900 mt-1"><?= htmlspecialchars((string)$don['patient_name']) ?></h3>
                                    <div class="text-xs text-slate-500"><?= htmlspecialchars((string)$don['phone']) ?> · <?= htmlspecialchars((string)$don['doctor']) ?></div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-orange-100 text-accent text-[11px] font-bold">Chờ phát</span>
                            </div>
                            <div class="space-y-1.5 pt-2 border-t border-dominant-border">
                                <?php foreach ($don['items'] as $muc): ?>
                                    <div class="p-2.5 rounded-xl bg-white border border-dominant-border text-xs flex justify-between items-center gap-2">
                                        <div>
                                            <div class="font-bold text-slate-800"><?= htmlspecialchars((string)$muc['name']) ?></div>
                                            <div class="text-[11px] text-slate-500">Lô: <strong><?= htmlspecialchars((string)$muc['lot']) ?></strong> (HSD: <?= htmlspecialchars((string)$muc['expiry']) ?>) · <?= htmlspecialchars((string)$muc['dose_guide']) ?></div>
                                        </div>
                                        <span class="font-bold text-secondary whitespace-nowrap">x<?= (int)$muc['qty'] ?> <?= htmlspecialchars((string)$muc['unit']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_dispense', 'Cấp phát đơn thuốc') ?> onclick="kcCapPhatDon('<?= htmlspecialchars((string)$don['id'], ENT_QUOTES) ?>')" class="w-full py-2.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold shadow-md transition cursor-pointer">
                            Xác Nhận Cấp Phát Thuốc
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <h2 class="font-display font-bold text-lg text-secondary">Tồn Kho Thuốc &amp; Nhập Nhanh Tại Quầy Dược</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-dominant-bg text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-3">Tên thuốc</th>
                        <th class="px-4 py-3">Đơn vị</th>
                        <th class="px-4 py-3 text-center">Tồn kho</th>
                        <th class="px-4 py-3 text-right">Nhập nhanh / Báo thiếu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($danh_sach_thuoc as $th):
                        $sap_het = (int)($th['stock'] ?? 0) <= (int)($th['min_stock'] ?? 20);
                    ?>
                        <tr class="hover:bg-dominant-bg/40">
                            <td class="px-4 py-3 font-bold text-slate-900"><?= htmlspecialchars((string)$th['name']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars((string)$th['unit']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[11px] <?= $sap_het ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                    <?= (int)$th['stock'] ?> <?= htmlspecialchars((string)$th['unit']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <form onsubmit="kcNhapNhanhThuoc(event, this)" class="inline-flex items-center gap-1.5">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="ma_thuoc" value="<?= htmlspecialchars((string)$th['id']) ?>">
                                        <input type="number" name="so_luong_nhap" min="1" max="5000" value="50" class="w-16 px-2 py-1 rounded-lg border border-dominant-border text-center font-bold">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_pharmacy_import', 'Nhập nhanh thuốc') ?> class="px-2.5 py-1.5 rounded-lg bg-secondary text-white font-bold cursor-pointer">+ Nhập</button>
                                    </form>
                                    <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_edit', 'Báo thiếu thuốc') ?> onclick="kcBaoThieuThuoc('<?= htmlspecialchars((string)$th['id'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-bold cursor-pointer">Báo thiếu</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function kcCapPhatDon(maDon) {
    if (!confirm('Xác nhận đã phát đủ thuốc cho đơn ' + maDon + '?')) return;
    try {
        const res = await kcPost('index.php?page=staff&action=cap_phat_thuoc', { ma_don_thuoc: maDon });
        showToast('Cấp phát thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcNhapNhanhThuoc(e, form) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=nhap_nhanh_thuoc', new FormData(form));
        showToast('Nhập kho thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcBaoThieuThuoc(maThuoc) {
    try {
        const res = await kcPost('index.php?page=staff&action=canh_bao_thieu_thuoc', { ma_thuoc: maThuoc });
        showToast('Đã gửi cảnh báo', res.thong_bao || res.message, 'success');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
