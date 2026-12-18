<?php
$danh_sach_hoa_don = $danh_sach_hoa_don ?? [];
$hoa_don_cho_thu = $hoa_don_cho_thu ?? [];
?>
<div class="space-y-6">
    <?php if (!empty($thong_bao_tam['noi_dung'])): ?>
        <div class="p-4 rounded-2xl border text-xs sm:text-sm font-semibold <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?>
        </div>
    <?php endif; ?>

    <div class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Hóa đơn chờ thu</div>
            <div class="font-display font-extrabold text-3xl text-accent mt-1"><?= count($hoa_don_cho_thu) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng số hóa đơn</div>
            <div class="font-display font-extrabold text-3xl text-secondary mt-1"><?= count($danh_sach_hoa_don) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Cơ cấu thu viện phí</div>
            <div class="text-xs text-slate-700 font-semibold mt-2">Tiền khám + Dịch vụ kỹ thuật + Thuốc mua tại quầy</div>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display font-bold text-lg text-secondary">Danh Sách Hóa Đơn Viện Phí</h2>
            <div class="flex gap-1.5 text-xs">
                <button type="button" onclick="kcLocHoaDon('tat_ca', this)" class="hd-filter px-3 py-1.5 rounded-xl bg-secondary text-white font-bold cursor-pointer">Tất cả</button>
                <button type="button" onclick="kcLocHoaDon('pending', this)" class="hd-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer">Chờ thu (<?= count($hoa_don_cho_thu) ?>)</button>
                <button type="button" onclick="kcLocHoaDon('paid', this)" class="hd-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer">Đã thanh toán</button>
            </div>
        </div>

        <?php if (empty($danh_sach_hoa_don)): ?>
            <div class="p-8 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Chưa có hóa đơn viện phí nào.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Mã HĐ</th>
                            <th class="px-4 py-3">Bệnh nhi &amp; Bác sĩ</th>
                            <th class="px-4 py-3 text-right">Tiền khám</th>
                            <th class="px-4 py-3 text-right">Dịch vụ</th>
                            <th class="px-4 py-3 text-right">Tiền thuốc</th>
                            <th class="px-4 py-3 text-right">Tổng tiền</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($danh_sach_hoa_don as $hd):
                            $tt = (string)($hd['status'] ?? 'pending');
                            $tien_thuoc = (float)($hd['med_fee'] ?? 0);
                            $con_hoan = max(0.0, $tien_thuoc - (float)($hd['refund_amount'] ?? 0));
                        ?>
                            <tr class="hd-row hover:bg-dominant-bg/40" data-status="<?= htmlspecialchars($tt) ?>">
                                <td class="px-4 py-3 font-bold text-secondary"><?= htmlspecialchars((string)$hd['id']) ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$hd['patient']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)$hd['phone']) ?> · <?= htmlspecialchars((string)$hd['doctor']) ?></div>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums"><?= formatMoney($hd['exam_fee'] ?? 0) ?></td>
                                <td class="px-4 py-3 text-right tabular-nums"><?= formatMoney($hd['service_fee'] ?? 0) ?></td>
                                <td class="px-4 py-3 text-right tabular-nums"><?= formatMoney($tien_thuoc) ?></td>
                                <td class="px-4 py-3 text-right font-display font-extrabold text-accent tabular-nums"><?= formatMoney($hd['total'] ?? 0) ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $tt === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($tt === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-purple-50 text-purple-700') ?>">
                                        <?= htmlspecialchars((string)($hd['status_text'] ?? $tt)) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <?php if ($tt === 'pending'): ?>
                                            <?php if (!empty($hd['medications'])): ?>
                                                <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Chọn thuốc mua tại quầy') ?> onclick='kcMoChonThuoc(<?= json_attr(['id' => $hd['id'], 'medications' => $hd['medications']]) ?>)' class="px-2.5 py-1.5 rounded-lg bg-secondary-light text-secondary font-bold cursor-pointer">Chọn thuốc</button>
                                            <?php endif; ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Thu tiền mặt') ?> onclick="kcThuTien('<?= htmlspecialchars((string)$hd['id'], ENT_QUOTES) ?>', 'tien_mat')" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer">Tiền mặt</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Thu chuyển khoản VietQR') ?> onclick="kcThuVietQR('<?= htmlspecialchars((string)$hd['id'], ENT_QUOTES) ?>', <?= (float)($hd['total'] ?? 0) ?>)" class="px-2.5 py-1.5 rounded-lg bg-accent text-white font-bold cursor-pointer">VietQR</button>
                                        <?php elseif ($tt === 'paid' && $con_hoan > 0 && ($hd['refund_status'] ?? '') !== 'refund_pending'): ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_cashier_cancel_refund', 'Yêu cầu hoàn tiền thuốc') ?> onclick="kcMoHoanTienThuoc('<?= htmlspecialchars((string)$hd['id'], ENT_QUOTES) ?>', <?= $con_hoan ?>)" class="px-2.5 py-1.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 font-bold cursor-pointer">Hoàn tiền thuốc</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Hộp thoại Chọn thuốc mua tại quầy -->
<div id="modal-chon-thuoc" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Chọn Thuốc Phụ Huynh Mua Tại Quầy</h3>
        <input type="hidden" id="ct-ma-hoa-don">
        <div id="ct-danh-sach" class="space-y-2 max-h-72 overflow-y-auto text-xs"></div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeModal('modal-chon-thuoc')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold text-xs cursor-pointer">Đóng</button>
            <button type="button" onclick="kcLuuChonThuoc()" class="px-5 py-2 rounded-xl bg-secondary text-white font-bold text-xs cursor-pointer">Cập nhật tiền thuốc</button>
        </div>
    </div>
</div>

<!-- Hộp thoại Gửi yêu cầu hoàn tiền thuốc -->
<div id="modal-hoan-tien" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-purple-800">Gửi Yêu Cầu Hoàn Tiền Thuốc</h3>
        <form id="form-hoan-tien" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_hoa_don" id="ht-ma-hoa-don">
            <div>
                <label class="block font-bold mb-1">Số tiền thuốc đề nghị hoàn (VNĐ) *</label>
                <input type="number" name="so_tien_hoan" id="ht-so-tien" min="1000" step="1000" required class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                <div class="text-[11px] text-slate-500 mt-1">Tối đa: <strong id="ht-toi-da">0 đ</strong> (chỉ hoàn tiền thuốc, chờ Quản trị viên duyệt).</div>
            </div>
            <div>
                <label class="block font-bold mb-1">Hình thức hoàn trả *</label>
                <select name="hinh_thuc_hoan" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white">
                    <option value="tien_mat">Tiền mặt</option>
                    <option value="chuyen_khoan">Chuyển khoản ngân hàng</option>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">Lý do hoàn tiền *</label>
                <textarea name="ly_do_hoan" rows="2" required placeholder="Nhập lý do hoàn tiền thuốc..." class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-hoan-tien')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-purple-700 text-white font-bold cursor-pointer">Gửi yêu cầu duyệt</button>
            </div>
        </form>
    </div>
</div>

<script>
let kcThuocHienTai = [];

function kcLocHoaDon(trangThai, nut) {
    document.querySelectorAll('.hd-filter').forEach((b) => {
        b.className = 'hd-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer';
    });
    nut.className = 'hd-filter px-3 py-1.5 rounded-xl bg-secondary text-white font-bold cursor-pointer';
    document.querySelectorAll('.hd-row').forEach((tr) => {
        tr.classList.toggle('hidden', trangThai !== 'tat_ca' && tr.dataset.status !== trangThai);
    });
}

function kcMoChonThuoc(info) {
    document.getElementById('ct-ma-hoa-don').value = info.id;
    kcThuocHienTai = Array.isArray(info.medications) ? info.medications : [];
    const box = document.getElementById('ct-danh-sach');
    box.innerHTML = kcThuocHienTai.map((m, idx) => {
        const checked = (m.buy !== false && m.selected !== false) ? 'checked' : '';
        return `<label class="flex items-center justify-between gap-2 p-3 rounded-xl border border-dominant-border bg-dominant-bg/40 cursor-pointer">
            <span class="flex items-center gap-2">
                <input type="checkbox" class="ct-item-cb" data-idx="${idx}" ${checked}>
                <span><strong>${escapeHtml(m.name || '')}</strong> (x${Number(m.qty || 1)} ${escapeHtml(m.unit || '')})</span>
            </span>
            <strong class="text-accent">${formatMoney((Number(m.price || 0)) * (Number(m.qty || 1)))}</strong>
        </label>`;
    }).join('');
    openModal('modal-chon-thuoc');
}

async function kcLuuChonThuoc() {
    const maHd = document.getElementById('ct-ma-hoa-don').value;
    const dsCapNhat = kcThuocHienTai.map((m, idx) => {
        const cb = document.querySelector(`.ct-item-cb[data-idx="${idx}"]`);
        const mua = cb ? cb.checked : true;
        return Object.assign({}, m, { buy: mua, selected: mua });
    });
    try {
        const res = await kcPost('index.php?page=staff&action=chon_thuoc_hoa_don', { ma_hoa_don: maHd, danh_sach_thuoc: JSON.stringify(dsCapNhat) });
        showToast('Đã cập nhật', res.thong_bao || res.message, 'success');
        closeModal('modal-chon-thuoc');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcThuTien(maHd, phuongThuc) {
    if (phuongThuc === 'tien_mat' && !confirm('Xác nhận đã thu đủ tiền mặt cho hóa đơn ' + maHd + '?')) return;
    try {
        const res = await kcPost('index.php?page=staff&action=thu_tien_hoa_don', { ma_hoa_don: maHd, phuong_thuc: phuongThuc });
        showToast('Thanh toán thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcThuVietQR(maHd, tongTien) {
    kcVietQRPay(maHd, tongTien, () => kcThuTien(maHd, 'chuyen_khoan'));
}

function kcMoHoanTienThuoc(maHd, toiDa) {
    document.getElementById('ht-ma-hoa-don').value = maHd;
    const inp = document.getElementById('ht-so-tien');
    inp.max = toiDa;
    inp.value = toiDa;
    document.getElementById('ht-toi-da').textContent = formatMoney(toiDa);
    openModal('modal-hoan-tien');
}

document.getElementById('form-hoan-tien')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=yeu_cau_hoan_tien_thuoc', new FormData(this));
        showToast('Đã gửi yêu cầu', res.thong_bao || res.message, 'success');
        closeModal('modal-hoan-tien');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
