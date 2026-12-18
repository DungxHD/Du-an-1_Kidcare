<?php
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$chi_so_sinh_hieu_dong = $chi_so_sinh_hieu_dong ?? [];
?>
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-lg text-secondary">Tạo Hồ Sơ Bệnh Nhi &amp; Tiếp Nhận Khám Trực Tiếp</h2>
            <p class="text-xs text-slate-500">Bước 1: Lưu hồ sơ cố định bé và phụ huynh. Bước 2: Đo chỉ số đầu vào và xếp vào hàng chờ khám.</p>
        </div>
        <a href="index.php?page=staff&action=tiep_nhan" class="px-4 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold">← Quay lại Tiếp nhận</a>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 items-start">
        <form id="form-tao-ho-so-moi" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4 text-xs">
            <?= csrf_field() ?>
            <h3 class="font-display font-bold text-base text-secondary">1. Thông Tin Hồ Sơ Bé &amp; Phụ Huynh</h3>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Họ tên bé *</label>
                    <input type="text" name="ho_ten_be" required placeholder="Nhập họ tên bé" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Ngày sinh bé *</label>
                    <input type="date" name="ngay_sinh_be" required max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Giới tính</label>
                    <select name="gioi_tinh_be" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border bg-white">
                        <option value="Nam">Nam</option>
                        <option value="Nữ">Nữ</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Giấy khai sinh / Định danh</label>
                    <input type="text" name="giay_khai_sinh" placeholder="Không bắt buộc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">Lưu ý dị ứng / Bệnh nền</label>
                <input type="text" name="ghi_chu_ho_so" placeholder="Dị ứng thuốc, thực phẩm, bệnh nền..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
            </div>

            <div class="pt-3 border-t border-dominant-border grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Họ tên phụ huynh *</label>
                    <input type="text" name="ho_ten_phu_huynh" required placeholder="Nhập họ tên phụ huynh" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Số điện thoại (10 số) *</label>
                    <input type="tel" name="so_dien_thoai" required pattern="0[0-9]{9}" placeholder="09xxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Quan hệ với bé</label>
                    <select name="moi_quan_he" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border bg-white">
                        <option value="Cha/Mẹ">Cha/Mẹ</option>
                        <option value="Mẹ">Mẹ</option>
                        <option value="Ba/Bố">Ba/Bố</option>
                        <option value="Ông/Bà">Ông/Bà</option>
                        <option value="Người giám hộ">Người giám hộ</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Số căn cước (12 số)</label>
                    <input type="text" name="so_cccd" maxlength="12" placeholder="Không bắt buộc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Email liên hệ</label>
                    <input type="email" name="email_lien_he" placeholder="Không bắt buộc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Địa chỉ</label>
                    <input type="text" name="dia_chi" placeholder="Địa chỉ cư trú" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
                </div>
            </div>

            <label class="flex items-center gap-2 p-3 rounded-xl bg-secondary-light/50 border border-dominant-border cursor-pointer">
                <input type="checkbox" name="tao_tai_khoan_phu_huynh" value="1">
                <span class="font-semibold text-secondary">Cấp kèm tài khoản đăng nhập cho phụ huynh (mật khẩu mặc định 123456)</span>
            </label>

            <button type="submit" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Lưu hồ sơ bệnh nhi') ?> class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold cursor-pointer">
                Lưu Hồ Sơ &amp; Chuyển Sang Đo Chỉ Số
            </button>
        </form>

        <form id="form-tiep-nhan-nhanh" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4 text-xs">
            <?= csrf_field() ?>
            <h3 class="font-display font-bold text-base text-accent">2. Đo Chỉ Số Đầu Vào &amp; Xếp Hàng Chờ</h3>
            <input type="hidden" name="ma_benh_nhi" id="tnn-ma-benh-nhi" value="0">
            <div id="tnn-thong-tin-be" class="p-3 rounded-xl bg-dominant-bg text-slate-600">
                Vui lòng lưu hồ sơ bé ở cột bên trái trước để tự động gắn mã bệnh nhi.
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold mb-1">Cân nặng (kg)</label>
                    <input type="number" step="0.1" name="can_nang" placeholder="VD: 15.2" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Chiều cao (cm)</label>
                    <input type="number" step="0.1" name="chieu_cao" placeholder="VD: 100" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border">
                </div>
                <div>
                    <label class="block font-bold mb-1">Thân nhiệt (°C)</label>
                    <input type="number" step="0.1" name="than_nhiet" placeholder="VD: 37.0" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border">
                </div>
            </div>
            <?php if (!empty($chi_so_sinh_hieu_dong)): ?>
                <div class="grid sm:grid-cols-2 gap-3">
                    <?php foreach ($chi_so_sinh_hieu_dong as $cs): ?>
                        <div>
                            <label class="block font-bold mb-1"><?= htmlspecialchars((string)$cs['ten_chi_so']) ?></label>
                            <input type="text" name="chi_so_mo_rong[<?= htmlspecialchars((string)$cs['ma_chi_so']) ?>]" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div>
                <label class="block font-bold mb-1">Triệu chứng ban đầu</label>
                <input type="text" name="trieu_chung" placeholder="Sốt, ho, đau họng..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border">
            </div>
            <div>
                <label class="block font-bold mb-1">Chọn bác sĩ phụ trách *</label>
                <div class="grid sm:grid-cols-2 gap-2">
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-dominant-border bg-dominant-bg/40 cursor-pointer">
                            <input type="checkbox" name="danh_sach_bac_si[]" value="<?= htmlspecialchars((string)$bs['name']) ?>">
                            <span><strong><?= htmlspecialchars((string)$bs['name']) ?></strong> · <?= htmlspecialchars((string)($bs['status_text'] ?? '')) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">Ghi chú tiếp nhận</label>
                <textarea name="ghi_chu_tiep_nhan" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <button type="submit" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Tiếp nhận vào hàng chờ') ?> class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">
                Hoàn Tất &amp; Đưa Vào Hàng Chờ Khám
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('form-tao-ho-so-moi')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=luu_ho_so_benh_nhi', new FormData(this));
        showToast('Đã lưu hồ sơ', res.thong_bao || res.message, 'success');
        if (res.benh_nhi && res.benh_nhi.id) {
            document.getElementById('tnn-ma-benh-nhi').value = res.benh_nhi.id;
            document.getElementById('tnn-thong-tin-be').innerHTML = '<strong class="text-emerald-700">Đã sẵn sàng tiếp nhận bé: ' + escapeHtml(res.benh_nhi.name) + '</strong> (Mã #' + res.benh_nhi.id + ')';
        }
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

document.getElementById('form-tiep-nhan-nhanh')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const maBe = parseInt(document.getElementById('tnn-ma-benh-nhi').value || '0', 10);
    if (!maBe) {
        showToast('Chưa có hồ sơ bé', 'Vui lòng lưu hồ sơ bệnh nhi ở Bước 1 trước.', 'warning');
        return;
    }
    try {
        const res = await kcPost('index.php?page=staff&action=tiep_nhan_va_do_chi_so', new FormData(this));
        showToast('Tiếp nhận thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => { window.location.href = 'index.php?page=staff&action=hang_cho'; }, 800);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
