<?php
$danh_sach_buong_kham = $danh_sach_buong_kham ?? [];
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div>
            <h2 class="font-display font-bold text-lg text-secondary">Sơ Đồ Phân Công Buồng Khám</h2>
            <p class="text-xs text-slate-500 mt-0.5">Chọn bác sĩ phụ trách trực tiếp cho từng buồng khám.</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($danh_sach_buong_kham as $buong): ?>
                <div class="p-5 rounded-3xl bg-dominant-bg/60 border border-dominant-border space-y-3 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold"><?= htmlspecialchars((string)($buong['code'] ?? $buong['name'])) ?></span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= ($buong['status'] ?? '') === 'busy' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' ?>">
                                <?= htmlspecialchars((string)($buong['status_label'] ?? 'Sẵn sàng')) ?>
                            </span>
                        </div>
                        <h3 class="font-display font-bold text-sm text-slate-900 mt-2.5"><?= htmlspecialchars((string)$buong['name']) ?></h3>
                        <div class="text-xs text-secondary font-bold mt-1"><?= htmlspecialchars((string)($buong['doctor'] ?? 'Chưa phân công')) ?></div>
                        <div class="text-xs text-slate-500 mt-1">Đang chờ tại buồng: <strong><?= (int)($buong['waiting'] ?? 0) ?> bé</strong></div>
                    </div>
                    <div class="pt-3 border-t border-dominant-border">
                        <select <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Phân công bác sĩ trực buồng') ?> onchange="kcPhanCongBuong(<?= (int)$buong['id'] ?>, this.value)" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs font-semibold">
                            <option value="">Đổi bác sĩ trực buồng...</option>
                            <?php foreach ($danh_sach_bac_si as $bs): ?>
                                <option value="<?= htmlspecialchars((string)$bs['name']) ?>" <?= ClinicService::isSameDoctor((string)($buong['doctor'] ?? ''), (string)$bs['name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$bs['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <h2 class="font-display font-bold text-lg text-secondary">Trạng Thái Làm Việc Của Bác Sĩ</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($danh_sach_bac_si as $bs): ?>
                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-3 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-secondary text-white font-bold flex items-center justify-center"><?= htmlspecialchars((string)($bs['avatar'] ?? 'BS')) ?></span>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars((string)$bs['name']) ?></div>
                            <div class="text-slate-500"><?= htmlspecialchars((string)($bs['specialty'] ?? 'Chuyên khoa Nhi')) ?></div>
                        </div>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" <?= ClinicService::permLockAttr('stf_appointments_edit', 'Đổi trạng thái bác sĩ') ?> onclick="kcDoiTrangThaiBacSi(<?= (int)$bs['id'] ?>, 'san_sang')" class="flex-1 py-1.5 rounded-xl font-bold border cursor-pointer <?= ($bs['status'] ?? '') === 'available' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-dominant-border' ?>">Sẵn sàng</button>
                        <button type="button" <?= ClinicService::permLockAttr('stf_appointments_edit', 'Đổi trạng thái bác sĩ') ?> onclick="kcDoiTrangThaiBacSi(<?= (int)$bs['id'] ?>, 'dang_kham')" class="flex-1 py-1.5 rounded-xl font-bold border cursor-pointer <?= ($bs['status'] ?? '') === 'busy' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-dominant-border' ?>">Đang khám</button>
                        <button type="button" <?= ClinicService::permLockAttr('stf_appointments_edit', 'Đổi trạng thái bác sĩ') ?> onclick="kcDoiTrangThaiBacSi(<?= (int)$bs['id'] ?>, 'nghi_ca')" class="flex-1 py-1.5 rounded-xl font-bold border cursor-pointer <?= ($bs['status'] ?? '') === 'off' ? 'bg-red-600 text-white border-red-600' : 'bg-white text-slate-600 border-dominant-border' ?>">Nghỉ ca</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
async function kcPhanCongBuong(maBuong, tenBacSi) {
    if (!tenBacSi) return;
    try {
        const res = await kcPost('index.php?page=staff&action=phan_cong_buong_kham', { ma_buong_kham: maBuong, ten_bac_si: tenBacSi });
        showToast('Phân công thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 600);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcDoiTrangThaiBacSi(maBacSi, trangThai) {
    let lyDo = '';
    if (trangThai === 'nghi_ca') {
        lyDo = prompt('Nhập lý do nghỉ ca (không bắt buộc):', '') || '';
    }
    try {
        const res = await kcPost('index.php?page=staff&action=doi_trang_thai_bac_si', { ma_bac_si: maBacSi, trang_thai: trangThai, ly_do_nghi: lyDo });
        showToast('Cập nhật thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 600);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
