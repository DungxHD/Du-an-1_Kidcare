<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$prof = $adminProfile ?? [];
$backHref = $backUrl ?? 'index.php?page=admin&action=dashboard';
?>
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Top Bar with Back Button -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="<?= htmlspecialchars($backHref) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-white border border-dominant-border text-xs sm:text-sm font-bold text-secondary hover:bg-secondary-light transition shadow-sm">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Quay lại</span>
        </a>
        <div class="text-xs text-slate-500">Hồ sơ quản trị riêng tư — ẩn khỏi danh sách nhân viên vận hành</div>
    </div>

    <!-- Admin Profile Card -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-secondary to-secondary-dark p-6 sm:p-7 text-white flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-3xl bg-white/15 border border-white/25 flex items-center justify-center font-display font-extrabold text-xl shrink-0">
                    <?= htmlspecialchars($prof['avatar'] ?? 'AD') ?>
                </div>
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-bold text-sky-100 mb-1">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Quản trị viên Hệ thống
                    </div>
                    <h2 class="font-display font-bold text-xl sm:text-2xl text-white"><?= htmlspecialchars($prof['full_name'] ?? '') ?></h2>
                    <div class="text-xs text-sky-100 mt-0.5">@<?= htmlspecialchars($prof['username'] ?? '') ?> · <?= htmlspecialchars($prof['title'] ?? ($prof['role_label'] ?? '')) ?></div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="openModal('modal-admin-edit-info')" class="px-4 py-2.5 rounded-2xl bg-white text-secondary hover:bg-sky-50 font-bold text-xs sm:text-sm shadow-sm flex items-center gap-1.5 cursor-pointer transition">
                    <i data-lucide="pencil" class="w-4 h-4"></i> Chỉnh sửa thông tin
                </button>
                <button type="button" onclick="openModal('modal-admin-change-pw')" class="px-4 py-2.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-xs sm:text-sm shadow-sm flex items-center gap-1.5 cursor-pointer transition">
                    <i data-lucide="key-round" class="w-4 h-4"></i> Đổi mật khẩu
                </button>
            </div>
        </div>

        <div class="p-6 sm:p-7">
            <h3 class="font-display font-bold text-sm uppercase tracking-wider text-slate-400 mb-4">Thông Tin Tài Khoản Hiện Tại</h3>
            <div class="grid sm:grid-cols-2 gap-4 text-sm">
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Tên đăng nhập</div>
                    <div class="font-bold text-slate-900 mt-1">@<?= htmlspecialchars($prof['username'] ?? '') ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Vai trò hệ thống</div>
                    <div class="font-bold text-secondary mt-1"><?= htmlspecialchars($prof['role_label'] ?? 'Quản trị viên') ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Họ và tên</div>
                    <div class="font-bold text-slate-900 mt-1"><?= htmlspecialchars($prof['full_name'] ?? '') ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Số điện thoại</div>
                    <div class="font-bold text-slate-900 mt-1"><?= htmlspecialchars($prof['phone'] ?: '—') ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Email liên hệ</div>
                    <div class="font-bold text-slate-900 mt-1"><?= htmlspecialchars(($prof['email'] ?? '') !== '' ? $prof['email'] : 'Chưa cập nhật') ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Chức danh hiển thị</div>
                    <div class="font-bold text-slate-900 mt-1"><?= htmlspecialchars(($prof['title'] ?? '') !== '' ? $prof['title'] : 'Quản trị viên Hệ thống') ?></div>
                </div>
                <div class="sm:col-span-2 p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Địa chỉ</div>
                    <div class="font-bold text-slate-900 mt-1"><?= htmlspecialchars(($prof['address'] ?? '') !== '' ? $prof['address'] : 'Chưa cập nhật địa chỉ') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chỉnh sửa thông tin Admin -->
<div id="modal-admin-edit-info" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Chỉnh Sửa Thông Tin Admin</h3>
            <button type="button" data-modal-close="modal-admin-edit-info" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=profile" class="space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="profile_action" value="update_info">
            <div>
                <label class="font-bold block mb-1">Họ và tên <span class="text-red-500">*</span></label>
                <input type="text" name="full_name" required value="<?= htmlspecialchars($prof['full_name'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Số điện thoại <span class="text-red-500">*</span></label>
                    <input type="tel" name="phone" required value="<?= htmlspecialchars($prof['phone'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div>
                    <label class="font-bold block mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($prof['email'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1">Chức danh</label>
                <input type="text" name="specialty" value="<?= htmlspecialchars($prof['title'] ?? '') ?>" placeholder="VD: Quản trị viên Hệ thống" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div>
                <label class="font-bold block mb-1">Địa chỉ</label>
                <input type="text" name="address" value="<?= htmlspecialchars($prof['address'] ?? '') ?>" placeholder="Nhập địa chỉ liên hệ..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-modal-close="modal-admin-edit-info" class="px-4 py-2.5 rounded-xl border border-dominant-border font-bold text-slate-600 cursor-pointer">Hủy</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Lưu Thay Đổi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Đổi mật khẩu Admin -->
<div id="modal-admin-change-pw" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Đổi Mật Khẩu Admin</h3>
            <button type="button" data-modal-close="modal-admin-change-pw" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=profile" class="space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="profile_action" value="change_password">
            <div>
                <label class="font-bold block mb-1">Mật khẩu mới <span class="text-red-500">*</span> <span class="font-normal text-slate-400">(tối thiểu 6 ký tự)</span></label>
                <input type="password" name="new_password" required minlength="6" placeholder="Nhập mật khẩu mới..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div>
                <label class="font-bold block mb-1">Xác nhận mật khẩu mới <span class="text-red-500">*</span></label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="Nhập lại mật khẩu mới..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-modal-close="modal-admin-change-pw" class="px-4 py-2.5 rounded-xl border border-dominant-border font-bold text-slate-600 cursor-pointer">Hủy</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Cập Nhật Mật Khẩu</button>
            </div>
        </form>
    </div>
</div>
