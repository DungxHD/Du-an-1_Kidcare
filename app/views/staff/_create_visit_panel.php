<?php
$todayIso = $todayIso ?? date('Y-m-d');
$panelTitle = $panelTitle ?? 'Tạo Hồ Sơ';
$panelSubtitle = $panelSubtitle ?? 'Tìm nhanh hồ sơ theo Tên bé hoặc Số điện thoại (chính/phụ) để tiếp nhận vào hàng chờ, hoặc thu thập thông tin cố định tạo hồ sơ mới.';
?>
<div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm space-y-4">
    <div>
        <h2 class="font-display font-bold text-base text-secondary flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4 text-accent"></i> <?= htmlspecialchars($panelTitle) ?>
        </h2>
        <p class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($panelSubtitle) ?></p>
    </div>

    <!-- Form LT-05: 1 thanh tìm kiếm hợp nhất (Tên bé không dấu hoặc SĐT chính/phụ) -->
    <form id="rec-search-form" class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
        <div class="md:col-span-9">
            <label class="text-[11px] font-bold text-slate-600 block mb-1">Tra cứu hồ sơ bệnh nhi / lịch hẹn (Nhập Tên bé hoặc Số điện thoại)</label>
            <input type="text" id="rec-search-input" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" placeholder="Gõ Tên bé (có/không dấu) hoặc Số điện thoại chính/phụ để lọc nhanh..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
        </div>
        <div class="md:col-span-3 flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs sm:text-sm font-bold transition cursor-pointer">Tra cứu</button>
            <button type="button" onclick="kcClearSearchFilters()" title="Xóa tìm kiếm" class="px-3 py-2.5 rounded-xl border border-dominant-border text-slate-500 hover:bg-slate-50 text-xs font-bold cursor-pointer">Xóa</button>
        </div>
    </form>
    <div id="rec-search-results" class="space-y-2.5"></div>

    <!-- Form LT-08: Thu thập thông tin cố định & Tạo Hồ Sơ Mới (không chứa Cân nặng / Chiều cao) -->
    <div id="inline-create-profile-panel" class="pt-3 border-t border-dominant-border">
        <form id="ip-form" class="space-y-3 text-xs">
            <input type="hidden" name="mode" value="new">
            <input type="hidden" name="relink_patient_id" id="ip-relink-id" value="">

            <div class="p-3.5 rounded-2xl bg-dominant-bg/70 border border-dominant-border space-y-2.5">
                <div class="font-bold text-secondary">I · Thông tin Phụ huynh cố định</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
                    <div class="lg:col-span-2"><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="ip-parent-name" required placeholder="VD: Nguyễn Thị Lan" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">SĐT chính *</label><input type="tel" name="phone" id="ip-phone" required placeholder="09xxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Quan hệ với bé</label><select name="relation" id="ip-relation" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"><option value="Cha/Mẹ">Cha/Mẹ</option><option value="Mẹ">Mẹ</option><option value="Ba/Bố">Ba/Bố</option><option value="Ông/Bà">Ông/Bà</option><option value="Người giám hộ">Người giám hộ</option></select></div>
                    <div><label class="font-bold block mb-1">SĐT phụ</label><input type="tel" name="secondary_phone" id="ip-sec-phone" placeholder="10 số (nếu có)" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Số CCCD PH</label><input type="text" name="parent_cccd" id="ip-parent-cccd" pattern="[0-9]{12}" placeholder="12 số" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="lg:col-span-2"><label class="font-bold block mb-1">Email (tùy chọn)</label><input type="email" name="email" id="ip-email" placeholder="email@example.com" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="sm:col-span-2 lg:col-span-4"><label class="font-bold block mb-1">Địa chỉ nhà</label><input type="text" name="address" id="ip-address" placeholder="Số nhà, đường, phường/xã, quận/huyện..." class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                </div>
                <label class="inline-flex items-center gap-2 pt-1 text-slate-700 font-semibold cursor-pointer">
                    <input type="checkbox" name="tao_tai_khoan_phu_huynh" value="1" class="w-4 h-4 accent-secondary">
                    <span>Cấp kèm tài khoản đăng nhập Cổng Phụ huynh (mật khẩu mặc định 123456 nếu SĐT chưa có tài khoản)</span>
                </label>
            </div>

            <div class="p-3.5 rounded-2xl bg-sky-50/50 border border-sky-200 space-y-2.5">
                <div class="font-bold text-secondary">II · Thông tin Hồ sơ Bé cố định (Cân nặng &amp; Chiều cao sẽ đo tại bước Sinh hiệu)</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
                    <div class="lg:col-span-2"><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="child_name" id="ip-child-name" required placeholder="VD: Bé Nguyễn Minh Khôi" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div>
                        <label class="font-bold block mb-1">Ngày sinh * <span id="ip-age-preview" class="text-secondary font-normal"></span></label>
                        <input type="date" name="dob" id="ip-dob" required max="<?= $todayIso ?>" oninput="kcPreviewAgeText(this.value, 'ip-age-preview')" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm">
                    </div>
                    <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" id="ip-gender" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                    <div class="lg:col-span-2"><label class="font-bold block mb-1">Mã định danh / Giấy KS (tùy chọn)</label><input type="text" name="national_id" id="ip-nid" placeholder="Nếu có" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="sm:col-span-2 lg:col-span-6"><label class="font-bold block mb-1">Ghi chú hồ sơ bé (Dị ứng / Bệnh nền / Lưu ý đặc thù)</label><textarea name="ghi_chu_ho_so" id="ip-fixed-notes" rows="2" placeholder="VD: Dị ứng Penicillin, hen phế quản nhẹ, bé sợ kim tiêm..." class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></textarea></div>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" onclick="document.getElementById('ip-form').reset(); document.getElementById('ip-relink-id').value=''; document.getElementById('ip-age-preview').textContent='';" class="px-4 py-2.5 rounded-xl border border-dominant-border text-slate-600 hover:bg-slate-50 font-bold text-xs cursor-pointer">Làm mới form</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl border border-secondary text-secondary hover:bg-secondary-light font-bold text-xs cursor-pointer">Chỉ lưu hồ sơ</button>
                <button type="button" onclick="kcSaveInlineProfile(true)" class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm cursor-pointer">Lưu Hồ Sơ &amp; Đo Chỉ Số Chờ Khám</button>
            </div>
        </form>
    </div>
</div>
