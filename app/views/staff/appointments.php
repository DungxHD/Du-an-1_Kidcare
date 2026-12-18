<?php
$danh_sach_lich_hen = $danh_sach_lich_hen ?? [];
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$danh_sach_chuyen_khoa = $danh_sach_chuyen_khoa ?? [];
$tu_khoa = $tu_khoa ?? '';
$trang_thai = $trang_thai ?? '';
?>
<div class="space-y-6">
    <?php if (!empty($thong_bao_tam['noi_dung'])): ?>
        <div class="p-4 rounded-2xl border text-xs sm:text-sm font-semibold <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Quản Lý Lịch Hẹn Trước (<?= count($danh_sach_lich_hen) ?>)</h2>
                <p class="text-xs text-slate-500">Đặt lịch hẹn mới tại quầy, chỉnh sửa ngày giờ, đổi bác sĩ, hủy hoặc khôi phục lịch hẹn.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" <?= ClinicService::permLockAttr('stf_appointments_create', 'Tạo lịch hẹn mới') ?> onclick="openModal('modal-tao-lich-hen')" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer flex items-center gap-1.5">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i> Tạo lịch hẹn mới
                </button>
                <button type="button" <?= ClinicService::permLockAttr('stf_appointments_cancel', 'Hủy hàng loạt lịch hẹn') ?> onclick="kcHuyHangLoatLich()" class="px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                    Hủy các lịch đã chọn
                </button>
            </div>
        </div>

        <form method="GET" action="index.php" class="flex flex-wrap gap-2.5 text-xs">
            <input type="hidden" name="page" value="staff">
            <input type="hidden" name="action" value="lich_hen">
            <input type="search" name="tu_khoa" value="<?= htmlspecialchars((string)$tu_khoa) ?>" placeholder="Tìm tên bé, phụ huynh, SĐT, bác sĩ..." class="flex-1 min-w-[220px] px-3.5 py-2 rounded-xl border border-dominant-border">
            <select name="trang_thai" class="px-3.5 py-2 rounded-xl border border-dominant-border bg-white">
                <option value="tat_ca" <?= $trang_thai === '' || $trang_thai === 'tat_ca' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                <option value="da_dat_lich" <?= $trang_thai === 'da_dat_lich' ? 'selected' : '' ?>>Đã đặt lịch</option>
                <option value="chua_den" <?= $trang_thai === 'chua_den' ? 'selected' : '' ?>>Chưa đến</option>
                <option value="cho_kham" <?= $trang_thai === 'cho_kham' ? 'selected' : '' ?>>Chờ khám</option>
                <option value="da_huy" <?= $trang_thai === 'da_huy' ? 'selected' : '' ?>>Đã hủy</option>
                <option value="khach_vang_mat" <?= $trang_thai === 'khach_vang_mat' ? 'selected' : '' ?>>Vắng mặt</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Lọc</button>
        </form>

        <?php if (empty($danh_sach_lich_hen)): ?>
            <div class="p-8 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Không có lịch hẹn nào phù hợp điều kiện lọc.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-3 py-3 w-8"><input type="checkbox" onclick="document.querySelectorAll('.chon-lich-cb').forEach(c => c.checked = this.checked)"></th>
                            <th class="px-4 py-3">Ngày &amp; Giờ</th>
                            <th class="px-4 py-3">Bệnh nhi &amp; Phụ huynh</th>
                            <th class="px-4 py-3">Bác sĩ</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($danh_sach_lich_hen as $lich):
                            $tt = (string)($lich['workflow_status'] ?? 'da_dat_lich');
                            $la_da_huy = ($tt === 'da_huy' || ($lich['status'] ?? '') === 'cancelled');
                        ?>
                            <tr class="hover:bg-dominant-bg/40">
                                <td class="px-3 py-3">
                                    <?php if (!$la_da_huy): ?>
                                        <input type="checkbox" class="chon-lich-cb" value="<?= (int)($lich['db_id'] ?? 0) ?>">
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-secondary"><?= htmlspecialchars((string)($lich['date'] ?? '')) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)($lich['time_range'] ?? $lich['time'] ?? '')) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string)($lich['patient'] ?? '')) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)($lich['parent_name'] ?? '')) ?> · <?= htmlspecialchars((string)($lich['phone'] ?? '')) ?></div>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars((string)($lich['doctor'] ?? '')) ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $la_da_huy ? 'bg-red-50 text-red-700' : 'bg-secondary-light text-secondary' ?>">
                                        <?= htmlspecialchars((string)($lich['workflow_status_label'] ?? $tt)) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <?php if (!$la_da_huy): ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Tiếp nhận lịch hẹn') ?> onclick="kcTiepNhanLich('<?= htmlspecialchars((string)$lich['db_id'], ENT_QUOTES) ?>')" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer">Tiếp nhận</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_appointments_edit', 'Sửa lịch hẹn') ?> onclick='kcMoSuaLich(<?= json_attr([
                                                'ma_lich_hen' => (int)($lich['db_id'] ?? 0),
                                                'ngay_hen_kham' => (string)($lich['date_iso'] ?? ''),
                                                'khung_gio_hen' => substr((string)($lich['time'] ?? '08:00'), 0, 5),
                                                'bac_si' => (string)($lich['doctor'] ?? ''),
                                                'ghi_chu' => (string)($lich['notes'] ?? ''),
                                            ]) ?>)' class="px-2.5 py-1 rounded-lg bg-secondary-light text-secondary font-bold cursor-pointer">Sửa</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_appointments_edit', 'Đổi bác sĩ lịch hẹn') ?> onclick="kcMoDoiBsLich('<?= htmlspecialchars((string)$lich['db_id'], ENT_QUOTES) ?>')" class="px-2.5 py-1 rounded-lg bg-dominant-bg border border-dominant-border text-slate-700 font-bold cursor-pointer">Đổi BS</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_appointments_cancel', 'Hủy lịch hẹn') ?> onclick="kcMoHuyLich('<?= htmlspecialchars((string)$lich['db_id'], ENT_QUOTES) ?>')" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 font-bold cursor-pointer">Hủy</button>
                                        <?php else: ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_appointments_cancel', 'Khôi phục lịch hẹn') ?> onclick="kcMoKhoiPhucLich('<?= htmlspecialchars((string)$lich['db_id'], ENT_QUOTES) ?>')" class="px-2.5 py-1 rounded-lg bg-secondary text-white font-bold cursor-pointer">Khôi phục</button>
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

<!-- Hộp thoại Tạo lịch hẹn mới tại quầy -->
<div id="modal-tao-lich-hen" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-dominant-border pb-3">
            <h3 class="font-display font-bold text-lg text-secondary">Tạo Lịch Hẹn Khám Mới Tại Quầy</h3>
            <button type="button" onclick="closeModal('modal-tao-lich-hen')" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-tao-lich-hen" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Họ tên phụ huynh *</label>
                    <input type="text" name="ho_ten_phu_huynh" required class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Số điện thoại (10 số) *</label>
                    <input type="tel" name="so_dien_thoai" required pattern="0[0-9]{9}" placeholder="09xxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Họ tên bé *</label>
                    <input type="text" name="ho_ten_be" required class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Ngày sinh bé</label>
                    <input type="date" name="ngay_sinh_be" max="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Giới tính bé</label>
                    <select name="gioi_tinh_be" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white">
                        <option value="Nam">Nam</option>
                        <option value="Nữ">Nữ</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Chuyên khoa</label>
                    <select name="chuyen_khoa" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white">
                        <option value="">Tất cả chuyên khoa</option>
                        <?php foreach ($danh_sach_chuyen_khoa as $ck): ?>
                            <option value="<?= htmlspecialchars((string)($ck['name'] ?? $ck)) ?>"><?= htmlspecialchars((string)($ck['name'] ?? $ck)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Ngày hẹn khám *</label>
                    <input type="date" name="ngay_hen_kham" id="tlh-ngay" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" onchange="kcTaiKhungGioLich()" required class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Khung giờ hẹn *</label>
                    <select name="khung_gio_hen" id="tlh-khung-gio" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white">
                        <option value="08:00">08:00 - 08:30 (Ca sáng)</option>
                        <option value="08:30">08:30 - 09:00 (Ca sáng)</option>
                        <option value="09:00">09:00 - 09:30 (Ca sáng)</option>
                        <option value="14:00">14:00 - 14:30 (Ca chiều)</option>
                        <option value="14:30">14:30 - 15:00 (Ca chiều)</option>
                        <option value="18:00">18:00 - 18:30 (Ca tối)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">Chọn bác sĩ (có thể chọn nhiều hoặc để trống để tự sắp xếp)</label>
                <div class="grid sm:grid-cols-2 gap-2">
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <label class="flex items-center gap-2 p-2 rounded-xl border border-dominant-border bg-dominant-bg/40 cursor-pointer">
                            <input type="checkbox" name="danh_sach_bac_si[]" value="<?= htmlspecialchars((string)$bs['name']) ?>" onchange="kcTaiKhungGioLich()">
                            <span><?= htmlspecialchars((string)$bs['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">Ghi chú</label>
                <textarea name="ghi_chu" rows="2" class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-tao-lich-hen')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-accent text-white font-bold cursor-pointer">Lưu lịch hẹn</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Sửa & đổi giờ lịch hẹn -->
<div id="modal-sua-lich" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Chỉnh Sửa &amp; Đổi Ngày Giờ Lịch Hẹn</h3>
        <form id="form-sua-lich" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_lich_hen" id="sl-ma-lich">
            <div>
                <label class="block font-bold mb-1">Ngày hẹn mới *</label>
                <input type="date" name="ngay_hen_kham" id="sl-ngay" required class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div>
                <label class="block font-bold mb-1">Khung giờ mới (HH:MM) *</label>
                <input type="time" name="khung_gio_hen" id="sl-gio" required class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div>
                <label class="block font-bold mb-1">Bác sĩ</label>
                <select name="bac_si" id="sl-bac-si" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white">
                    <option value="any">Tự sắp xếp</option>
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <option value="<?= htmlspecialchars((string)$bs['name']) ?>"><?= htmlspecialchars((string)$bs['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">Ghi chú</label>
                <textarea name="ghi_chu" id="sl-ghi-chu" rows="2" class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-sua-lich')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Đổi bác sĩ cho lịch hẹn -->
<div id="modal-doi-bs-lich" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Đổi Bác Sĩ Cho Lịch Hẹn</h3>
        <form id="form-doi-bs-lich" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_lich_hen" id="dbsl-ma-lich">
            <div>
                <label class="block font-bold mb-1">Chọn bác sĩ mới *</label>
                <select name="bac_si_moi" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border bg-white">
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <option value="<?= htmlspecialchars((string)$bs['name']) ?>"><?= htmlspecialchars((string)$bs['name']) ?> (<?= htmlspecialchars((string)($bs['status_text'] ?? '')) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">Lý do đổi</label>
                <input type="text" name="ly_do" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-doi-bs-lich')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Xác nhận đổi</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Hủy lịch hẹn -->
<div id="modal-huy-lich" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-red-700">Hủy Lịch Hẹn</h3>
        <form id="form-huy-lich" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_lich_hen" id="hlh-ma-lich">
            <div>
                <label class="block font-bold mb-1">Lý do hủy lịch hẹn *</label>
                <textarea name="ly_do_huy" rows="2" required class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-huy-lich')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold cursor-pointer">Xác nhận hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Khôi phục lịch hẹn đã hủy -->
<div id="modal-khoi-phuc-lich" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Khôi Phục Lịch Hẹn Đã Hủy</h3>
        <form id="form-khoi-phuc-lich" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_lich_hen" id="kpl-ma-lich">
            <div>
                <label class="block font-bold mb-1">Ngày hẹn mới</label>
                <input type="date" name="ngay_hen_kham" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div>
                <label class="block font-bold mb-1">Khung giờ mới</label>
                <input type="time" name="khung_gio_hen" value="08:30" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-khoi-phuc-lich')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Khôi phục lịch</button>
            </div>
        </form>
    </div>
</div>

<script>
async function kcTaiKhungGioLich() {
    const ngay = document.getElementById('tlh-ngay')?.value || '';
    const dsBs = Array.from(document.querySelectorAll('#form-tao-lich-hen input[name="danh_sach_bac_si[]"]:checked')).map((c) => c.value);
    try {
        const url = 'index.php?page=staff&action=lay_khung_gio&ngay_kham=' + encodeURIComponent(ngay) + '&danh_sach_bac_si=' + encodeURIComponent(dsBs.join(','));
        const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const res = await resp.json();
        const sel = document.getElementById('tlh-khung-gio');
        if (!sel || !res.shifts) return;
        let opts = '';
        res.shifts.forEach((ca) => {
            if (ca.locked) return;
            (ca.slots || []).forEach((sl) => {
                if (sl.available) {
                    opts += `<option value="${escapeHtml(sl.time_start)}">${escapeHtml(sl.label || sl.time_start)} (${escapeHtml(ca.label || '')})</option>`;
                }
            });
        });
        if (opts) sel.innerHTML = opts;
    } catch (_e) {}
}

document.getElementById('form-tao-lich-hen')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=tao_lich_hen', new FormData(this));
        showToast('Thành công', res.thong_bao || res.message, 'success');
        closeModal('modal-tao-lich-hen');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

async function kcTiepNhanLich(maLich) {
    try {
        const res = await kcPost('index.php?page=staff&action=xac_nhan_khach_den', { ma_lich_hen: maLich });
        showToast('Đã tiếp nhận', res.thong_bao || res.message, 'success');
        setTimeout(() => { window.location.href = 'index.php?page=staff&action=tiep_nhan'; }, 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcMoSuaLich(info) {
    document.getElementById('sl-ma-lich').value = info.ma_lich_hen;
    document.getElementById('sl-ngay').value = info.ngay_hen_kham;
    document.getElementById('sl-gio').value = info.khung_gio_hen;
    document.getElementById('sl-bac-si').value = info.bac_si || 'any';
    document.getElementById('sl-ghi-chu').value = info.ghi_chu || '';
    openModal('modal-sua-lich');
}
document.getElementById('form-sua-lich')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=sua_lich_hen', new FormData(this));
        showToast('Thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcMoDoiBsLich(maLich) { document.getElementById('dbsl-ma-lich').value = maLich; openModal('modal-doi-bs-lich'); }
document.getElementById('form-doi-bs-lich')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=doi_bac_si_lich_hen', new FormData(this));
        showToast('Thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcMoHuyLich(maLich) { document.getElementById('hlh-ma-lich').value = maLich; openModal('modal-huy-lich'); }
document.getElementById('form-huy-lich')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=huy_lich_hen', new FormData(this));
        showToast('Đã hủy', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

async function kcHuyHangLoatLich() {
    const ids = Array.from(document.querySelectorAll('.chon-lich-cb:checked')).map((c) => c.value);
    if (!ids.length) { showToast('Chưa chọn lịch', 'Vui lòng tích chọn ít nhất 1 lịch hẹn cần hủy.', 'warning'); return; }
    const lyDo = prompt('Nhập lý do hủy hàng loạt:', 'Khách không liên lạc được');
    if (lyDo === null) return;
    try {
        const res = await kcPost('index.php?page=staff&action=huy_lich_hen', { danh_sach_ma_lich_hen: ids, ly_do_huy: lyDo });
        showToast('Đã hủy hàng loạt', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcMoKhoiPhucLich(maLich) { document.getElementById('kpl-ma-lich').value = maLich; openModal('modal-khoi-phuc-lich'); }
document.getElementById('form-khoi-phuc-lich')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=khoi_phuc_lich_hen', new FormData(this));
        showToast('Đã khôi phục', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
