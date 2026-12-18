<?php
$chi_so = $chi_so_tong_quan ?? [];
$thu_ngan = $tong_hop_thu_ngan ?? ['tien_mat' => 0, 'chuyen_khoan' => 0, 'tong_thu' => 0];
$hang_cho_ke_tiep = $hang_cho_ke_tiep ?? [];
$danh_sach_buong_kham = $danh_sach_buong_kham ?? [];
$hoa_don_can_thu_gap = $hoa_don_can_thu_gap ?? [];
$thuoc_sap_het = $thuoc_sap_het ?? [];
$vat_tu_sap_het = $vat_tu_sap_het ?? [];
$cham_cong_hom_nay = $cham_cong_hom_nay ?? null;
$ca_da_cham = isset($cham_cong_hom_nay['shifts']) && is_array($cham_cong_hom_nay['shifts']) ? $cham_cong_hom_nay['shifts'] : [];
?>
<div class="space-y-6">
    <?php if (!empty($thong_bao_tam['noi_dung'])): ?>
        <div class="p-4 rounded-2xl border text-xs sm:text-sm font-semibold flex items-center gap-2 <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <i data-lucide="<?= !empty($thong_bao_tam['thanh_cong']) ? 'check-circle-2' : 'alert-circle' ?>" class="w-4 h-4 shrink-0"></i>
            <span><?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <a href="index.php?page=staff&action=hang_cho" class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm hover:border-secondary transition">
            <div class="text-xs font-semibold text-slate-500">Chờ khám</div>
            <div class="font-display font-extrabold text-3xl text-secondary mt-1"><?= (int)($chi_so['so_cho_kham'] ?? 0) ?></div>
        </a>
        <a href="index.php?page=staff&action=hang_cho" class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm hover:border-secondary transition">
            <div class="text-xs font-semibold text-slate-500">Đang khám</div>
            <div class="font-display font-extrabold text-3xl text-amber-600 mt-1"><?= (int)($chi_so['so_dang_kham'] ?? 0) ?></div>
        </a>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Đã khám hôm nay</div>
            <div class="font-display font-extrabold text-3xl text-emerald-700 mt-1"><?= (int)($chi_so['so_da_kham_hom_nay'] ?? 0) ?></div>
        </div>
        <a href="index.php?page=staff&action=thu_ngan" class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm hover:border-accent transition">
            <div class="text-xs font-semibold text-slate-500">Hóa đơn chờ thu</div>
            <div class="font-display font-extrabold text-3xl text-accent mt-1"><?= (int)($chi_so['so_hoa_don_cho_thu'] ?? 0) ?></div>
        </a>
        <a href="index.php?page=staff&action=quay_duoc" class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm hover:border-secondary transition">
            <div class="text-xs font-semibold text-slate-500">Đơn chờ cấp phát</div>
            <div class="font-display font-extrabold text-3xl text-teal-700 mt-1"><?= (int)($chi_so['so_don_cho_cap_phat'] ?? 0) ?></div>
        </a>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Doanh Thu Hôm Nay</h2>
                <a href="index.php?page=staff&action=thu_ngan" class="text-xs font-bold text-accent hover:underline">Quầy thu ngân →</a>
            </div>
            <div class="space-y-2.5 text-xs">
                <div class="flex justify-between p-3 rounded-2xl bg-dominant-bg">
                    <span class="text-slate-600">Tiền mặt</span>
                    <strong class="text-slate-900"><?= formatMoney($thu_ngan['tien_mat'] ?? 0) ?></strong>
                </div>
                <div class="flex justify-between p-3 rounded-2xl bg-dominant-bg">
                    <span class="text-slate-600">Chuyển khoản (VietQR)</span>
                    <strong class="text-secondary"><?= formatMoney($thu_ngan['chuyen_khoan'] ?? 0) ?></strong>
                </div>
                <div class="flex justify-between p-3.5 rounded-2xl bg-secondary text-white">
                    <span class="font-semibold">Tổng thực thu</span>
                    <strong class="text-base"><?= formatMoney($thu_ngan['tong_thu'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display font-bold text-base text-secondary">Chấm Công Ca Làm Việc Hôm Nay</h2>
                    <p class="text-xs text-slate-500">Chọn các ca trực trong ngày và lưu chấm công.</p>
                </div>
                <?php if (!empty($ca_da_cham)): ?>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">Đã chấm công</span>
                <?php endif; ?>
            </div>
            <form id="form-cham-cong" class="space-y-3">
                <?= csrf_field() ?>
                <div class="flex flex-wrap gap-3 text-xs">
                    <label class="flex items-center gap-2 px-3.5 py-2 rounded-xl border border-dominant-border bg-dominant-bg/50 cursor-pointer">
                        <input type="checkbox" name="ca_lam[]" value="morning" <?= in_array('morning', $ca_da_cham) ? 'checked' : '' ?>>
                        <span class="font-semibold">Ca sáng</span>
                    </label>
                    <label class="flex items-center gap-2 px-3.5 py-2 rounded-xl border border-dominant-border bg-dominant-bg/50 cursor-pointer">
                        <input type="checkbox" name="ca_lam[]" value="afternoon" <?= in_array('afternoon', $ca_da_cham) ? 'checked' : '' ?>>
                        <span class="font-semibold">Ca chiều</span>
                    </label>
                    <label class="flex items-center gap-2 px-3.5 py-2 rounded-xl border border-dominant-border bg-dominant-bg/50 cursor-pointer">
                        <input type="checkbox" name="ca_lam[]" value="evening" <?= in_array('evening', $ca_da_cham) ? 'checked' : '' ?>>
                        <span class="font-semibold">Ca tối</span>
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input type="text" name="ghi_chu" value="<?= htmlspecialchars((string)($cham_cong_hom_nay['note'] ?? '')) ?>" placeholder="Ghi chú ca làm (không bắt buộc)..." class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-dominant-border text-xs">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer">Lưu chấm công</button>
                </div>
            </form>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Hàng Chờ Khám Kế Tiếp</h2>
                <a href="index.php?page=staff&action=hang_cho" class="text-xs font-bold text-secondary hover:underline">Điều phối hàng chờ →</a>
            </div>
            <?php if (empty($hang_cho_ke_tiep)): ?>
                <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Hiện chưa có bệnh nhi nào đang chờ khám.</div>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($hang_cho_ke_tiep as $luot): ?>
                        <div class="p-3.5 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <span class="px-2 py-0.5 rounded-full bg-secondary text-white font-bold"><?= htmlspecialchars((string)$luot['number']) ?></span>
                                <strong class="ml-1.5 text-slate-900"><?= htmlspecialchars((string)$luot['patient_name']) ?></strong>
                                <div class="text-slate-500 mt-1"><?= htmlspecialchars((string)$luot['doctor']) ?> · <?= htmlspecialchars((string)($luot['room'] ?? '')) ?></div>
                            </div>
                            <button type="button" onclick="kcXemTienDo('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>')" class="px-3 py-1.5 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary font-bold cursor-pointer shrink-0">Tiến độ</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Hóa Đơn Cần Thu Gấp</h2>
                <a href="index.php?page=staff&action=thu_ngan" class="text-xs font-bold text-accent hover:underline">Mở Quầy thu ngân →</a>
            </div>
            <?php if (empty($hoa_don_can_thu_gap)): ?>
                <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Không có hóa đơn chờ thu.</div>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($hoa_don_can_thu_gap as $hd): ?>
                        <div class="p-3.5 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$hd['id']) ?> · <?= htmlspecialchars((string)$hd['patient']) ?></div>
                                <div class="text-slate-500"><?= htmlspecialchars((string)$hd['phone']) ?> · <?= htmlspecialchars((string)$hd['doctor']) ?></div>
                            </div>
                            <div class="text-right">
                                <div class="font-display font-extrabold text-sm text-accent"><?= formatMoney($hd['total'] ?? 0) ?></div>
                                <a href="index.php?page=staff&action=thu_ngan" class="text-[11px] font-bold text-secondary hover:underline">Thu tiền</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-secondary">Trạng Thái Các Buồng Khám</h2>
                <a href="index.php?page=staff&action=phan_cong_buong" class="text-xs font-bold text-secondary hover:underline">Phân công buồng →</a>
            </div>
            <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
                <?php foreach ($danh_sach_buong_kham as $buong): ?>
                    <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-secondary"><?= htmlspecialchars((string)($buong['code'] ?? $buong['name'])) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= ($buong['status'] ?? '') === 'busy' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' ?>">
                                <?= htmlspecialchars((string)($buong['status_label'] ?? 'Sẵn sàng')) ?>
                            </span>
                        </div>
                        <div class="font-bold text-slate-900"><?= htmlspecialchars((string)($buong['doctor'] ?? 'Chưa phân công')) ?></div>
                        <div class="text-slate-500">Đang chờ: <?= (int)($buong['waiting'] ?? 0) ?> bé</div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
            <h2 class="font-display font-bold text-base text-rose-700">Cảnh Báo Kho Sắp Hết</h2>
            <div class="space-y-3 text-xs">
                <div>
                    <div class="font-bold text-slate-700 mb-1.5 flex justify-between">
                        <span>Thuốc sắp hết</span>
                        <a href="index.php?page=staff&action=quay_duoc" class="text-secondary hover:underline">Quầy dược</a>
                    </div>
                    <?php if (empty($thuoc_sap_het)): ?>
                        <div class="text-slate-400">Tồn kho thuốc ổn định.</div>
                    <?php else: foreach ($thuoc_sap_het as $th): ?>
                        <div class="flex justify-between py-1 border-b border-dominant-border/60">
                            <span class="truncate pr-2"><?= htmlspecialchars((string)$th['name']) ?></span>
                            <strong class="text-rose-600 shrink-0"><?= (int)$th['stock'] ?> <?= htmlspecialchars((string)$th['unit']) ?></strong>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
                <div class="pt-2">
                    <div class="font-bold text-slate-700 mb-1.5 flex justify-between">
                        <span>Vật tư sắp hết (&le; 25)</span>
                        <a href="index.php?page=staff&action=dich_vu_vat_tu&tab=supplies&chi_sap_het=1" class="text-secondary hover:underline">Kho vật tư</a>
                    </div>
                    <?php if (empty($vat_tu_sap_het)): ?>
                        <div class="text-slate-400">Tồn kho vật tư ổn định.</div>
                    <?php else: foreach ($vat_tu_sap_het as $vt): ?>
                        <div class="flex justify-between py-1 border-b border-dominant-border/60">
                            <span class="truncate pr-2"><?= htmlspecialchars((string)$vt['ten_vat_tu']) ?></span>
                            <strong class="text-rose-600 shrink-0"><?= (int)$vt['ton_kho'] ?> <?= htmlspecialchars((string)$vt['don_vi_tinh']) ?></strong>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('form-cham-cong')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=luu_cham_cong', new FormData(this));
        showToast('Chấm công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) {
        showToast('Lỗi', err.message, 'error');
    }
});

async function kcXemTienDo(soThuTu) {
    try {
        const resp = await fetch('index.php?page=staff&action=xem_tien_do&so_thu_tu=' + encodeURIComponent(soThuTu), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const res = await resp.json();
        if (!res.success) {
            showToast('Thông báo', res.thong_bao || res.message, 'warning');
            return;
        }
        const ds = res.danh_sach_bac_si || [];
        let html = '<div class="space-y-2 text-xs">';
        if (!ds.length) {
            html += '<div class="text-slate-500">Chưa có thông tin chi tiết lượt khám.</div>';
        } else {
            ds.forEach((bs) => {
                html += `<div class="p-3 rounded-xl border border-dominant-border flex justify-between items-center">
                    <div><div class="font-bold text-slate-900">${escapeHtml(bs.doctor || '')}</div><div class="text-slate-500">${escapeHtml(bs.diagnosis || 'Chưa có chẩn đoán')}</div></div>
                    <span class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary font-bold">${escapeHtml(bs.status_label || bs.status || '')}</span>
                </div>`;
            });
        }
        html += '</div>';
        openModal('Tiến Độ Lượt Khám ' + soThuTu, html, 'max-w-lg');
    } catch (err) {
        showToast('Lỗi', err.message, 'error');
    }
}
</script>
