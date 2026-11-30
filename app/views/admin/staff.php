<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$tab = $currentTab ?? 'list';
$roleFilterCur = $roleFilter ?? '';
$filteredStaff = array_values(array_filter($staffList, fn($s) => $roleFilterCur === '' || $s['role'] === $roleFilterCur));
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
            <a href="index.php?page=admin&action=staff&tab=permissions"
               class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'permissions' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Phân quyền Động (4 Nhóm)</a>
            <a href="index.php?page=admin&action=staff&tab=shifts"
               class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'shifts' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Ma trận Ca trực</a>
        </div>
        <button type="button" onclick="openModal('modal-add-staff')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md flex items-center gap-1.5">
            <i data-lucide="user-plus" class="w-4 h-4"></i> Thêm Nhân sự Mới
        </button>
    </div>

    <?php if ($tab === 'list'): ?>
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-3.5 py-3">Nhân sự &amp; Username</th>
                            <th class="px-3.5 py-3">Vai trò &amp; Buồng</th>
                            <th class="px-3.5 py-3">Quyền</th>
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
                                <td class="px-3.5 py-3.5 text-xs whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary font-bold"><?= (int)($st['perm_summary']['active_count'] ?? 0) ?>/<?= (int)($st['perm_summary']['total_count'] ?? 25) ?></span>
                                </td>
                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $isAct ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                                        <?= $isAct ? 'Hoạt động' : 'Nghỉ / Khóa' ?>
                                    </span>
                                </td>
                                <td class="px-3.5 py-3.5 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button type="button" onclick='kcOpenEditStaff(<?= json_encode($st, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold">Sửa</button>
                                        <button type="button" onclick='kcOpenPermModal(<?= json_encode($st, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1.5 rounded-xl bg-secondary text-white text-xs font-bold">Phân quyền</button>
                                        <?php if (empty($st['is_super_admin'])): ?>
                                            <form method="POST" action="index.php?page=admin&action=staff" class="inline">
                                                <input type="hidden" name="staff_action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl border <?= $isAct ? 'border-amber-200 text-amber-700' : 'border-emerald-200 text-emerald-700' ?> text-xs font-bold">
                                                    <?= $isAct ? 'Khóa' : 'Mở' ?>
                                                </button>
                                            </form>
                                            <a href="index.php?page=admin&action=impersonate&id=<?= (int)$st['id'] ?>" class="px-2.5 py-1.5 rounded-xl border border-purple-200 text-purple-700 text-xs font-bold">Vào quyền</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'permissions'): ?>
        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-secondary">Chọn Nhân Sự Để Cấp / Thu Hồi Quyền</h2>
                <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                    <strong>Nguyên tắc DEC-06:</strong> Hệ thống tự động chặn cấp đồng thời quyền <code>Thu ngân</code> và <code>Admin Duyệt hủy/hoàn</code> cho cùng một nhân viên.
                </div>
                <div class="space-y-2.5">
                    <?php foreach ($staffList as $st): ?>
                        <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($st['full_name']) ?></div>
                                <div class="text-slate-500">@<?= htmlspecialchars($st['username']) ?> · Đang bật <strong><?= (int)$st['perm_summary']['active_count'] ?></strong> chức năng</div>
                            </div>
                            <button type="button" onclick='kcOpenPermModal(<?= json_encode($st, JSON_UNESCAPED_UNICODE) ?>)' class="px-4 py-2 rounded-xl bg-secondary text-white font-bold">Chỉnh sửa quyền</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h3 class="font-display font-bold text-base text-secondary">Nhật Ký Thay Đổi Phân Quyền (SQL)</h3>
                <div class="space-y-2 max-h-96 overflow-y-auto text-xs">
                    <?php if (empty($permLogs)): ?>
                        <p class="text-slate-400">Chưa có log thay đổi phân quyền.</p>
                    <?php else: foreach ($permLogs as $pl): ?>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1">
                            <div class="font-bold text-slate-800"><?= htmlspecialchars($pl['target_name']) ?></div>
                            <div class="text-slate-600"><?= htmlspecialchars($pl['summary']) ?></div>
                            <div class="text-[10px] text-slate-400">Thực hiện: <?= htmlspecialchars($pl['actor']) ?> · <?= htmlspecialchars($pl['time']) ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'shifts'): ?>
        <?php $doctorsOnly = array_values(array_filter($staffList, fn($s) => $s['role'] === 'doctor')); ?>
        <form method="POST" action="index.php?page=admin&action=staff" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-5">
            <input type="hidden" name="staff_action" value="save_shifts">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-secondary">Ma Trận Ca Trực Tuần Theo Buồng Khám</h2>
                    <p class="text-xs text-slate-500">Chọn bác sĩ phụ trách ca Sáng (07:30-11:30) và ca Chiều (13:30-17:30) từ Thứ 2 đến Chủ nhật.</p>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md">Lưu Ma Trận Ca Trực</button>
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
                <div><label class="font-bold block mb-1">Username *</label><input type="text" name="username" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Vai trò</label><select name="role" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="doctor">Bác sĩ Nhi khoa</option><option value="staff">Nhân viên Lễ tân / Dược</option><option value="admin">Quản trị viên</option></select></div>
                <div><label class="font-bold block mb-1">Phòng trực</label><input type="text" name="default_room" value="PK101" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Chuyên khoa / Chức danh</label><input type="text" name="specialty" placeholder="Nhi Tổng Quát / Dược sĩ Quầy thuốc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Tạo Tài Khoản (Pass: 123456)</button>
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
                <div><label class="font-bold block mb-1">Phòng mặc định</label><input type="text" name="default_room" id="es-room" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Chức danh / Chuyên khoa</label><input type="text" name="specialty" id="es-spec" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Lưu Cập Nhật</button>
        </form>
    </div>
</div>

<!-- Dynamic Permissions Modal (4 Groups) -->
<div id="modal-perm-staff" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-dominant-border overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border flex items-center justify-between bg-dominant-bg">
            <h3 class="font-display font-bold text-base text-secondary">Phân Quyền Động: <span id="pm-name"></span></h3>
            <button type="button" data-modal-close="modal-perm-staff" aria-label="Đóng" class="p-1 rounded-xl hover:bg-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=staff" class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
            <input type="hidden" name="staff_action" value="permissions">
            <input type="hidden" name="return_tab" value="<?= htmlspecialchars($tab) ?>">
            <input type="hidden" name="id" id="pm-id">
            <?php foreach ($permCatalog as $gk => $grp): ?>
                <div class="p-4 rounded-2xl bg-dominant-bg/60 border border-dominant-border space-y-2.5">
                    <div class="font-bold text-sm text-secondary"><?= htmlspecialchars($grp['label']) ?></div>
                    <div class="grid sm:grid-cols-2 gap-2">
                        <?php foreach ($grp['items'] as $pk => $meta): ?>
                            <label class="flex items-start gap-2 p-2.5 rounded-xl bg-white border border-dominant-border cursor-pointer hover:border-secondary">
                                <input type="checkbox" name="perms[<?= htmlspecialchars($pk) ?>]" value="1" class="perm-chk mt-0.5 w-4 h-4 accent-secondary" data-perm="<?= htmlspecialchars($pk) ?>">
                                <div>
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($meta['label']) ?></div>
                                    <div class="text-[10px] text-slate-500"><?= htmlspecialchars($meta['desc']) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Phân Quyền Động Vào SQL</button>
        </form>
    </div>
</div>

<script>
function kcOpenEditStaff(st) {
    document.getElementById('es-id').value = st.id;
    document.getElementById('es-name').value = st.full_name;
    document.getElementById('es-phone').value = st.phone;
    document.getElementById('es-room').value = st.default_room || '';
    document.getElementById('es-spec').value = st.specialty || '';
    openModal('modal-edit-staff');
}
function kcOpenPermModal(st) {
    document.getElementById('pm-id').value = st.id;
    document.getElementById('pm-name').textContent = st.full_name + ' (@' + st.username + ')';
    const perms = st.permissions || {};
    document.querySelectorAll('.perm-chk').forEach(chk => {
        chk.checked = Boolean(perms[chk.dataset.perm]);
    });
    openModal('modal-perm-staff');
}
</script>
