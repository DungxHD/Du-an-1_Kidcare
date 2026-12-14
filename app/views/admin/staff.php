<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$tab = $currentTab ?? 'list';
if ($tab === 'permissions') $tab = 'list';
$roleFilterCur = $roleFilter ?? '';
$filteredStaff = array_values(array_filter($staffList, fn($s) => !ClinicService::isAdminAccount($s) && ($roleFilterCur === '' || $s['role'] === $roleFilterCur)));
?>
<div class="space-y-6">
    <?php if (!empty($affectedAppts) || !empty($affectedQueue)): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold">
            Lưu ý: Bác sĩ vừa tạm nghỉ vẫn còn <strong><?= (int)$affectedAppts ?></strong> lịch hẹn &amp; <strong><?= (int)$affectedQueue ?></strong> số hàng đợi. Hãy nhắc Quầy Lễ tân điều phối thay thế!
        </div>
    <?php endif; ?>

    <!-- Top Tabs & Filter -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=admin&action=staff&tab=list<?= $roleFilterCur ? '&role=' . urlencode($roleFilterCur) : '' ?>"
               class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'list' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Danh sách Nhân sự (<?= count($filteredStaff) ?>)</a>
            <a href="index.php?page=admin&action=staff&tab=shifts"
               class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'shifts' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Phân ca trực</a>
        </div>
        <button type="button" <?= ClinicService::permLockAttr('adm_staff_add', 'Thêm nhân viên mới') ?> onclick="openModal('modal-add-staff')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md flex items-center gap-1.5">
            <i data-lucide="user-plus" class="w-4 h-4"></i> Thêm Nhân sự Mới
        </button>
    </div>

    <?php if ($tab === 'list'): ?>
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-3.5 py-3">Nhân sự &amp; Tài khoản</th>
                            <th class="px-3.5 py-3">Vai trò &amp; Buồng</th>
                            <th class="px-3.5 py-3">Trạng thái</th>
                            <th class="px-3.5 py-3 text-right">Quản trị</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($filteredStaff as $st):
                            $isAct = ($st['status'] ?? 'active') === 'active';
                        ?>
                            <tr class="hover:bg-dominant-bg/40 transition">
                                <td class="px-3.5 py-3.5">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($st['full_name']) ?></div>
                                    <div class="text-xs text-slate-500">@<?= htmlspecialchars($st['username']) ?> · <?= htmlspecialchars($st['phone']) ?></div>
                                </td>
                                <td class="px-3.5 py-3.5 text-xs">
                                    <div class="font-semibold text-secondary"><?= htmlspecialchars($st['role_label']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars($st['default_room'] ?: '—') ?></div>
                                </td>
                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $isAct ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                                        <?= $isAct ? 'Hoạt động' : 'Nghỉ / Khóa' ?>
                                    </span>
                                </td>
                                <td class="px-3.5 py-3.5 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button type="button" <?= ClinicService::permLockAttr('adm_staff_edit', 'Sửa thông tin nhân viên') ?> onclick='kcOpenEditStaff(<?= json_encode($st, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold">Sửa</button>
                                        <?php if (empty($st['is_super_admin'])): ?>
                                            <form method="POST" action="index.php?page=admin&action=staff" class="inline">
                                                <input type="hidden" name="staff_action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                                <button type="submit" <?= ClinicService::permLockAttr('adm_staff_lock', 'Khóa / Mở khóa nhân viên') ?> class="px-2.5 py-1.5 rounded-xl border <?= $isAct ? 'border-amber-200 text-amber-700' : 'border-emerald-200 text-emerald-700' ?> text-xs font-bold">
                                                    <?= $isAct ? 'Khóa' : 'Mở' ?>
                                                </button>
                                            </form>
                                            <?php if (ClinicService::can('adm_impersonate')): ?>
                                                <a href="index.php?page=admin&action=impersonate&id=<?= (int)$st['id'] ?>" class="px-2.5 py-1.5 rounded-xl border border-purple-200 text-purple-700 text-xs font-bold">Vào quyền</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'shifts'): ?>
        <?php $doctorsOnly = array_values(array_filter($staffList, fn($s) => $s['role'] === 'doctor')); ?>
        <form method="POST" action="index.php?page=admin&action=staff" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-5">
            <input type="hidden" name="staff_action" value="save_shifts">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-secondary">Phân Ca Trực Tuần Theo Buồng Khám</h2>
                    <p class="text-xs text-slate-500">Chọn bác sĩ phụ trách ca Sáng (07:30-11:30) và ca Chiều (13:30-17:30) từ Thứ 2 đến Chủ nhật.</p>
                </div>
                <button type="submit" <?= ClinicService::permLockAttr('adm_shifts', 'Lưu phân ca trực') ?> class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md">Lưu Phân Ca Trực</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border border-dominant-border">
                    <thead class="bg-dominant-bg text-slate-600 font-bold">
                        <tr>
                            <th class="p-3 border border-dominant-border">Buồng Khám</th>
                            <?php foreach ([2=>'Thứ 2',3=>'Thứ 3',4=>'Thứ 4',5=>'Thứ 5',6=>'Thứ 6',7=>'Thứ 7',8=>'CN'] as $thu => $lbl): ?>
                                <th class="p-3 border border-dominant-border text-center min-w-[140px]"><?= $lbl ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shifts as $code => $sRow): ?>
                            <tr>
                                <td class="p-3 border border-dominant-border font-bold text-secondary whitespace-nowrap"><?= htmlspecialchars($code) ?><div class="text-[11px] font-normal text-slate-500"><?= htmlspecialchars($sRow['room_name']) ?></div></td>
                                <?php for ($thu = 2; $thu <= 8; $thu++):
                                    $curM = $sRow['days'][$thu]['morning'] ?? '';
                                    $curA = $sRow['days'][$thu]['afternoon'] ?? '';
                                ?>
                                    <td class="p-2 border border-dominant-border space-y-1.5">
                                        <select name="shifts[<?= htmlspecialchars($code) ?>][<?= $thu ?>][morning]" class="w-full px-2 py-1 rounded-lg border border-dominant-border bg-white text-[11px]">
                                            <option value="">Sáng: Trống</option>
                                            <?php foreach ($doctorsOnly as $doc): ?>
                                                <option value="<?= htmlspecialchars($doc['full_name']) ?>" <?= ClinicService::isSameDoctor($curM, $doc['full_name']) ? 'selected' : '' ?>>S: <?= htmlspecialchars($doc['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="shifts[<?= htmlspecialchars($code) ?>][<?= $thu ?>][afternoon]" class="w-full px-2 py-1 rounded-lg border border-dominant-border bg-white text-[11px]">
                                            <option value="">Chiều: Trống</option>
                                            <?php foreach ($doctorsOnly as $doc): ?>
                                                <option value="<?= htmlspecialchars($doc['full_name']) ?>" <?= ClinicService::isSameDoctor($curA, $doc['full_name']) ? 'selected' : '' ?>>C: <?= htmlspecialchars($doc['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- Add Staff Modal -->
<div id="modal-add-staff" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Thêm Tài Khoản Nhân Sự Mới</h3>
            <button type="button" data-modal-close="modal-add-staff" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=staff" class="space-y-3 text-xs">
            <input type="hidden" name="staff_action" value="add">
            <div><label class="font-bold block mb-1">Họ và Tên *</label><input type="text" name="full_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Tên đăng nhập *</label><input type="text" name="username" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div>
                <label class="font-bold block mb-1">Mật khẩu <span class="font-normal text-slate-400">(tối thiểu 6 ký tự — bỏ trống mặc định 123456)</span></label>
                <input type="password" name="password" minlength="6" placeholder="Để trống nếu dùng mặc định 123456" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Vai trò</label><select name="role" id="as-role" onchange="kcToggleStaffRoom('as')" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="doctor">Bác sĩ Nhi khoa</option><option value="staff">Nhân viên Lễ tân / Dược</option><option value="admin">Quản trị viên</option></select></div>
                <div id="as-room-wrap"><label class="font-bold block mb-1">Phòng trực</label><input type="text" name="default_room" id="as-room" value="PK101" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Chuyên khoa / Chức danh</label><input type="text" name="specialty" placeholder="Nhi Tổng Quát / Dược sĩ Quầy thuốc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm cursor-pointer">Tạo Tài Khoản</button>
        </form>
    </div>
</div>

<!-- Edit Staff Modal -->
<div id="modal-edit-staff" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Hồ Sơ Nhân Sự</h3>
            <button type="button" data-modal-close="modal-edit-staff" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=staff" class="space-y-3 text-xs">
            <input type="hidden" name="staff_action" value="update">
            <input type="hidden" name="id" id="es-id">
            <div><label class="font-bold block mb-1">Họ và Tên</label><input type="text" name="full_name" id="es-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Số điện thoại</label><input type="tel" name="phone" id="es-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Vai trò</label><select name="role" id="es-role" onchange="kcToggleStaffRoom('es')" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="doctor">Bác sĩ Nhi khoa</option><option value="staff">Nhân viên Lễ tân / Dược</option><option value="admin">Quản trị viên</option></select></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Mật khẩu mới <span class="font-normal text-slate-400">(tùy chọn)</span></label>
                    <input type="password" name="password" id="es-password" minlength="6" placeholder="Để trống nếu giữ nguyên" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                </div>
                <div id="es-room-wrap"><label class="font-bold block mb-1">Phòng mặc định</label><input type="text" name="default_room" id="es-room" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Chức danh / Chuyên khoa</label><input type="text" name="specialty" id="es-spec" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu Cập Nhật</button>
        </form>
    </div>
</div>

<script>
function kcToggleStaffRoom(prefix) {
    const roleEl = document.getElementById(prefix + '-role');
    const wrapEl = document.getElementById(prefix + '-room-wrap');
    const roomEl = document.getElementById(prefix + '-room');
    if (!roleEl || !wrapEl) return;
    const isDoctor = roleEl.value === 'doctor';
    wrapEl.classList.toggle('hidden', !isDoctor);
    if (roomEl) {
        roomEl.disabled = !isDoctor;
        if (!isDoctor) {
            roomEl.value = '';
        } else if (prefix === 'as' && roomEl.value.trim() === '') {
            roomEl.value = 'PK101';
        }
    }
}
function kcOpenEditStaff(st) {
    document.getElementById('es-id').value = st.id;
    document.getElementById('es-name').value = st.full_name;
    document.getElementById('es-phone').value = st.phone;
    document.getElementById('es-role').value = ['doctor', 'staff', 'admin'].includes(st.role) ? st.role : 'staff';
    document.getElementById('es-password').value = '';
    document.getElementById('es-room').value = st.default_room || '';
    document.getElementById('es-spec').value = st.specialty || '';
    kcToggleStaffRoom('es');
    openModal('modal-edit-staff');
}
document.addEventListener('DOMContentLoaded', () => {
    kcToggleStaffRoom('as');
});
</script>
