<?php
$danh_sach_hang_cho = $danh_sach_hang_cho ?? [];
$lich_hen_hom_nay = $lich_hen_hom_nay ?? [];
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$chi_so_sinh_hieu_dong = $chi_so_sinh_hieu_dong ?? [];
?>
<div class="space-y-6">
    <?php if (!empty($thong_bao_tam['noi_dung'])): ?>
        <div class="p-4 rounded-2xl border text-xs sm:text-sm font-semibold flex items-center gap-2 <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <i data-lucide="<?= !empty($thong_bao_tam['thanh_cong']) ? 'check-circle-2' : 'alert-circle' ?>" class="w-4 h-4 shrink-0"></i>
            <span><?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Tra Cứu Nhanh Hồ Sơ Bệnh Nhi &amp; Lịch Hẹn</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nhập tên bé không dấu hoặc số điện thoại phụ huynh để tìm hồ sơ và tiếp nhận.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="index.php?page=staff&action=tao_luot_kham" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold flex items-center gap-1.5">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Tạo hồ sơ &amp; Lượt mới
                </a>
                <a href="index.php?page=staff&action=hang_cho" class="px-4 py-2 rounded-xl bg-secondary-light text-secondary text-xs font-bold">Mở Hàng chờ</a>
            </div>
        </div>
        <form id="form-tra-cuu-nhanh" class="flex flex-wrap gap-2.5">
            <input type="text" name="tu_khoa" id="o-tu-khoa-tra-cuu" placeholder="Nhập tên bé hoặc số điện thoại (VD: 09...)" required
                class="flex-1 min-w-[240px] px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer flex items-center gap-1.5">
                <i data-lucide="search" class="w-4 h-4"></i> Tìm kiếm
            </button>
        </form>
        <div id="ket-qua-tra-cuu" class="hidden space-y-3 pt-2 border-t border-dominant-border"></div>
    </div>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-base text-secondary">Lịch Hẹn Trong Ngày (<?= count($lich_hen_hom_nay) ?>)</h2>
            <a href="index.php?page=staff&action=lich_hen" class="text-xs font-bold text-secondary hover:underline">Xem toàn bộ lịch hẹn →</a>
        </div>
        <?php if (empty($lich_hen_hom_nay)): ?>
            <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Hôm nay chưa có lịch hẹn trước nào.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Giờ hẹn</th>
                            <th class="px-4 py-3">Bệnh nhi &amp; Phụ huynh</th>
                            <th class="px-4 py-3">Bác sĩ</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($lich_hen_hom_nay as $lich): ?>
                            <tr class="hover:bg-dominant-bg/40">
                                <td class="px-4 py-3 font-bold text-secondary"><?= htmlspecialchars((string)($lich['time_range'] ?? $lich['time'] ?? '')) ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$lich['patient']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)($lich['parent_name'] ?? '')) ?> · <?= htmlspecialchars((string)$lich['phone']) ?></div>
                                </td>
                                <td class="px-4 py-3 font-semibold"><?= htmlspecialchars((string)$lich['doctor']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary font-bold text-[11px]">
                                        <?= htmlspecialchars((string)($lich['workflow_status_label'] ?? $lich['status'] ?? '')) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <?php if (in_array($lich['workflow_status'] ?? '', ['chua_den', 'da_dat_lich'])): ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Xác nhận khách đến') ?> onclick="kcXacNhanKhachDen('<?= htmlspecialchars((string)$lich['db_id'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-secondary text-white font-bold cursor-pointer">Đã đến</button>
                                        <?php endif; ?>
                                        <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Đo chỉ số và xếp hàng') ?> onclick='kcMoHopThoaiDoChiSo(<?= json_attr([
                                            'ma_benh_nhi' => (int)($lich['patient_id'] ?? 0),
                                            'ma_phieu_hen' => (int)($lich['db_id'] ?? 0),
                                            'ho_ten_be' => (string)($lich['patient'] ?? ''),
                                            'bac_si' => (string)($lich['doctor'] ?? ''),
                                        ]) ?>)' class="px-2.5 py-1.5 rounded-lg bg-accent text-white font-bold cursor-pointer">Đo chỉ số</button>
                                        <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Đánh dấu vắng mặt') ?> onclick="kcDanhDauVangMat('<?= htmlspecialchars((string)$lich['db_id'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-red-50 hover:text-red-700 font-bold cursor-pointer">Vắng mặt</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-base text-secondary">Danh Sách Lượt Khám Hôm Nay (<?= count($danh_sach_hang_cho) ?>)</h2>
            <a href="index.php?page=staff&action=hang_cho" class="text-xs font-bold text-secondary hover:underline">Điều phối chi tiết →</a>
        </div>
        <?php if (empty($danh_sach_hang_cho)): ?>
            <div class="p-6 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Chưa có bệnh nhi nào trong hàng chờ hôm nay.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3">STT</th>
                            <th class="px-4 py-3">Bệnh nhi</th>
                            <th class="px-4 py-3">Bác sĩ &amp; Buồng</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Điều phối nhanh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($danh_sach_hang_cho as $luot): ?>
                            <tr class="hover:bg-dominant-bg/40">
                                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full bg-secondary text-white font-bold"><?= htmlspecialchars((string)$luot['number']) ?></span></td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$luot['patient_name']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)$luot['phone']) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800"><?= htmlspecialchars((string)$luot['doctor']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)($luot['room'] ?? '')) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px]"><?= htmlspecialchars((string)($luot['status_text'] ?? $luot['status'])) ?></span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Đổi bác sĩ') ?> onclick="kcMoDoiBacSiHangCho('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-secondary-light text-secondary font-bold cursor-pointer">Đổi bác sĩ</button>
                                        <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Hủy lượt khám') ?> onclick="kcMoHuyLuotKham('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-700 font-bold cursor-pointer">Hủy lượt</button>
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

<!-- Hộp thoại Đo chỉ số đầu vào & Xếp hàng chờ -->
<div id="modal-do-chi-so" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-dominant-border pb-3">
            <h3 class="font-display font-bold text-lg text-secondary">Đo Chỉ Số Đầu Vào &amp; Xếp Hàng Chờ</h3>
            <button type="button" onclick="closeModal('modal-do-chi-so')" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-do-chi-so" class="space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_benh_nhi" id="dcs-ma-benh-nhi">
            <input type="hidden" name="ma_phieu_hen" id="dcs-ma-phieu-hen">
            <div class="p-3 rounded-xl bg-dominant-bg font-bold text-slate-800">Bệnh nhi: <span id="dcs-ten-be">—</span></div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold mb-1">Cân nặng (kg)</label>
                    <input type="number" step="0.1" name="can_nang" placeholder="VD: 14.5" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Chiều cao (cm)</label>
                    <input type="number" step="0.1" name="chieu_cao" placeholder="VD: 98" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Thân nhiệt (°C)</label>
                    <input type="number" step="0.1" name="than_nhiet" placeholder="VD: 37.2" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
            </div>
            <?php if (!empty($chi_so_sinh_hieu_dong)): ?>
                <div class="grid sm:grid-cols-2 gap-3">
                    <?php foreach ($chi_so_sinh_hieu_dong as $cs): ?>
                        <div>
                            <label class="block font-bold mb-1"><?= htmlspecialchars((string)$cs['ten_chi_so']) ?> <?= !empty($cs['don_vi']) ? '(' . htmlspecialchars((string)$cs['don_vi']) . ')' : '' ?></label>
                            <input type="text" name="chi_so_mo_rong[<?= htmlspecialchars((string)$cs['ma_chi_so']) ?>]" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div>
                <label class="block font-bold mb-1">Triệu chứng ban đầu</label>
                <input type="text" name="trieu_chung" placeholder="Ho, sốt, sổ mũi..." class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div>
                <label class="block font-bold mb-1">Chọn bác sĩ phụ trách *</label>
                <div class="grid sm:grid-cols-2 gap-2">
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-dominant-border bg-dominant-bg/40 cursor-pointer">
                            <input type="checkbox" name="danh_sach_bac_si[]" value="<?= htmlspecialchars((string)$bs['name']) ?>" class="dcs-bac-si-cb">
                            <span><strong><?= htmlspecialchars((string)$bs['name']) ?></strong> (<?= htmlspecialchars((string)($bs['status_text'] ?? '')) ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">Ghi chú tiếp nhận</label>
                <textarea name="ghi_chu_tiep_nhan" rows="2" class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-do-chi-so')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Hủy</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">Xác nhận vào Hàng chờ</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Đổi bác sĩ hàng chờ -->
<div id="modal-doi-bs-hc" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Đổi Bác Sĩ Trong Hàng Chờ</h3>
        <form id="form-doi-bs-hc" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="so_thu_tu" id="dbs-so-thu-tu">
            <div>
                <label class="block font-bold mb-1">Chọn bác sĩ mới *</label>
                <select name="bac_si_moi" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border bg-white">
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <option value="<?= htmlspecialchars((string)$bs['name']) ?>"><?= htmlspecialchars((string)$bs['name']) ?> (<?= htmlspecialchars((string)($bs['status_text'] ?? '')) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">Ghi chú chuyển ca</label>
                <input type="text" name="ghi_chu" placeholder="Lý do chuyển bác sĩ..." class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-doi-bs-hc')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Lưu đổi bác sĩ</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Hủy lượt khám -->
<div id="modal-huy-luot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-red-700">Hủy Lượt Khám Trong Ngày</h3>
        <form id="form-huy-luot" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="so_thu_tu" id="hl-so-thu-tu">
            <div>
                <label class="block font-bold mb-1">Lý do hủy lượt *</label>
                <textarea name="ly_do_huy" rows="2" required placeholder="Nhập lý do hủy..." class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-huy-luot')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold cursor-pointer">Xác nhận hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('form-tra-cuu-nhanh')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const tuKhoa = document.getElementById('o-tu-khoa-tra-cuu').value.trim();
    try {
        const res = await kcPost('index.php?page=staff&action=tra_cuu_ho_so', { tu_khoa: tuKhoa });
        const box = document.getElementById('ket-qua-tra-cuu');
        const dsBe = res.danh_sach_benh_nhi || [];
        const dsLich = res.danh_sach_lich_hen || [];
        let html = '';
        if (!dsBe.length && !dsLich.length) {
            html = '<div class="text-xs text-slate-500">Không tìm thấy hồ sơ bệnh nhi hoặc lịch hẹn phù hợp.</div>';
        } else {
            if (dsBe.length) {
                html += '<div class="text-xs font-bold text-secondary">Hồ sơ bệnh nhi (' + dsBe.length + ')</div><div class="grid md:grid-cols-2 gap-2.5">';
                dsBe.forEach((be) => {
                    const dataStr = JSON.stringify({ ma_benh_nhi: be.id, ma_phieu_hen: 0, ho_ten_be: be.name, bac_si: '' }).replace(/'/g, '&#39;');
                    html += `<div class="p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-2 text-xs">
                        <div><div class="font-bold text-slate-900">${escapeHtml(be.name)}</div><div class="text-slate-500">${escapeHtml(be.dob || '')} · PH: ${escapeHtml(be.guardian || '')} (${escapeHtml(be.phone || '')})</div></div>
                        <button type="button" onclick='kcMoHopThoaiDoChiSo(${dataStr})' class="px-3 py-1.5 rounded-xl bg-accent text-white font-bold shrink-0 cursor-pointer">Tiếp nhận</button>
                    </div>`;
                });
                html += '</div>';
            }
            if (dsLich.length) {
                html += '<div class="text-xs font-bold text-secondary pt-2">Lịch hẹn khớp (' + dsLich.length + ')</div><div class="space-y-2">';
                dsLich.forEach((l) => {
                    html += `<div class="p-3 rounded-2xl border border-dominant-border flex items-center justify-between gap-2 text-xs">
                        <div><strong>${escapeHtml(l.patient)}</strong> · ${escapeHtml(l.date)} ${escapeHtml(l.time_range || l.time || '')} · BS: ${escapeHtml(l.doctor)}</div>
                        <button type="button" onclick="kcXacNhanKhachDen('${escapeHtml(l.db_id)}')" class="px-3 py-1 rounded-lg bg-secondary text-white font-bold cursor-pointer">Đã đến</button>
                    </div>`;
                });
                html += '</div>';
            }
        }
        box.innerHTML = html;
        box.classList.remove('hidden');
    } catch (err) {
        showToast('Lỗi', err.message, 'error');
    }
});

async function kcXacNhanKhachDen(maLich) {
    try {
        const res = await kcPost('index.php?page=staff&action=xac_nhan_khach_den', { ma_lich_hen: maLich });
        showToast('Thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcDanhDauVangMat(maLich) {
    if (!confirm('Xác nhận đánh dấu khách vắng mặt?')) return;
    try {
        const res = await kcPost('index.php?page=staff&action=danh_dau_vang_mat', { ma_lich_hen: maLich });
        showToast('Đã cập nhật', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcMoHopThoaiDoChiSo(info) {
    document.getElementById('dcs-ma-benh-nhi').value = info.ma_benh_nhi || 0;
    document.getElementById('dcs-ma-phieu-hen').value = info.ma_phieu_hen || 0;
    document.getElementById('dcs-ten-be').textContent = info.ho_ten_be || '—';
    document.querySelectorAll('.dcs-bac-si-cb').forEach((cb) => {
        cb.checked = (info.bac_si && cb.value === info.bac_si);
    });
    openModal('modal-do-chi-so');
}

document.getElementById('form-do-chi-so')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=tiep_nhan_va_do_chi_so', new FormData(this));
        showToast('Tiếp nhận thành công', res.thong_bao || res.message, 'success');
        closeModal('modal-do-chi-so');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcMoDoiBacSiHangCho(soThuTu) {
    document.getElementById('dbs-so-thu-tu').value = soThuTu;
    openModal('modal-doi-bs-hc');
}
document.getElementById('form-doi-bs-hc')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=doi_bac_si_hang_cho', new FormData(this));
        showToast('Thành công', res.thong_bao || res.message, 'success');
        closeModal('modal-doi-bs-hc');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcMoHuyLuotKham(soThuTu) {
    document.getElementById('hl-so-thu-tu').value = soThuTu;
    openModal('modal-huy-luot');
}
document.getElementById('form-huy-luot')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=huy_luot_kham', new FormData(this));
        showToast('Đã hủy lượt', res.thong_bao || res.message, 'success');
        closeModal('modal-huy-luot');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
