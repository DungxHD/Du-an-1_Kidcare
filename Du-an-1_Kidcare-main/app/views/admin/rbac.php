<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$selId = (int)($selectedStaff['id'] ?? 0);
$selPerms = $selectedStaff['permissions'] ?? [];
$totalPermCount = 0;
foreach ($permGroups ?? [] as $pg) {
    $totalPermCount += count($pg['items'] ?? []);
}
$roleCounts = [];
foreach ($staffList ?? [] as $stItem) {
    $rc = strtoupper((string)($stItem['db_role_code'] ?? $stItem['role'] ?? ''));
    $roleCounts[$rc] = ($roleCounts[$rc] ?? 0) + 1;
}
?>
<div class="space-y-6">
    <!-- Header RBAC Toggle -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display font-bold text-lg text-secondary">Kiểm Soát Phân Quyền Hệ Thống (RBAC)</h2>
            <p class="text-xs text-slate-500 mt-1">Phân quyền trực tiếp theo từng tài khoản và theo 3 nhóm chức năng (Nhân viên · Bác sĩ · Admin). Mọi thay đổi được áp dụng tức thì và ghi vào nhật ký.</p>
        </div>
        <form method="POST" action="index.php?page=admin&action=rbac">
            <input type="hidden" name="rbac_action" value="toggle_enforce">
            <button type="submit" class="px-5 py-2.5 rounded-2xl text-xs font-bold text-white shadow-sm cursor-pointer <?= !empty($enforceRbac) ? 'bg-secondary hover:bg-secondary-dark' : 'bg-amber-600 hover:bg-amber-700' ?>">
                <?= !empty($enforceRbac) ? '✓ Đang BẬT kiểm tra RBAC (Nhấn để Tắt)' : '⚠ Đang TẮT kiểm tra RBAC (Nhấn để Bật)' ?>
            </button>
        </form>
    </div>

    <!-- Account List + Direct Permission Assignment -->
    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Danh sách tài khoản -->
        <div class="lg:col-span-5 bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-dominant-border space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display font-bold text-base text-secondary">Danh Sách Tài Khoản (<?= count($staffList ?? []) ?>)</h3>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input type="search" id="rbac-staff-search" oninput="kcFilterRbacAccounts()" placeholder="Tìm tên, username, vai trò..." class="flex-1 min-w-[160px] px-3.5 py-2 rounded-xl border border-dominant-border text-xs">
                    <select id="rbac-role-filter" onchange="kcFilterRbacAccounts()" class="px-3 py-2 rounded-xl border border-dominant-border text-xs bg-white">
                        <option value="">Tất cả nhóm</option>
                        <option value="staff">Nhân viên</option>
                        <option value="doctor">Bác sĩ</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="divide-y divide-dominant-border max-h-[540px] overflow-y-auto">
                <?php foreach ($staffList ?? [] as $st):
                    $stId = (int)($st['id'] ?? 0);
                    $isSel = ($stId === $selId);
                    $stRole = (string)($st['role'] ?? 'staff');
                    $activePermCnt = 0;
                    foreach ($st['permissions'] ?? [] as $pk => $pv) {
                        if ($pv && !str_starts_with($pk, 'cus_')) $activePermCnt++;
                    }
                    $roleBadgeCls = match ($stRole) {
                        'admin' => 'bg-purple-100 text-purple-800',
                        'doctor' => 'bg-teal-100 text-teal-800',
                        default => 'bg-sky-100 text-sky-800',
                    };
                    $roleLabel = match ($stRole) {
                        'admin' => 'Admin',
                        'doctor' => 'Bác sĩ',
                        default => 'Nhân viên',
                    };
                ?>
                    <div class="rbac-acct-row p-3.5 sm:p-4 flex items-center justify-between gap-3 transition <?= $isSel ? 'bg-secondary-light/60 border-l-4 border-secondary' : 'hover:bg-dominant-bg/50' ?>"
                         data-role="<?= htmlspecialchars($stRole) ?>"
                         data-search="<?= htmlspecialchars(mb_strtolower(($st['full_name'] ?? '') . ' ' . ($st['username'] ?? '') . ' ' . ($st['title'] ?? '') . ' ' . $roleLabel)) ?>">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($st['full_name'] ?? '') ?></div>
                            <div class="text-[11px] text-slate-500 truncate">@<?= htmlspecialchars($st['username'] ?? '') ?> · <?= htmlspecialchars($st['title'] ?? '') ?></div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $roleBadgeCls ?>"><?= $roleLabel ?></span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= $activePermCnt ?>/<?= $totalPermCount ?> quyền</span>
                            </div>
                        </div>
                        <a href="index.php?page=admin&action=rbac&staff_id=<?= $stId ?>"
                           class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 <?= $isSel ? 'bg-secondary text-white shadow-sm' : 'border border-dominant-border text-secondary hover:bg-secondary-light' ?>">
                            <?= $isSel ? 'Đang chọn' : 'Phân quyền' ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right: Ma trận Phân quyền Trực tiếp cho tài khoản đang chọn -->
        <div class="lg:col-span-7 bg-white rounded-3xl border border-dominant-border shadow-sm p-5 sm:p-6 space-y-5">
            <?php if (!$selectedStaff): ?>
                <div class="text-sm text-slate-500 text-center py-8">Chưa có tài khoản nhân sự nào để phân quyền.</div>
            <?php else: ?>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dominant-border">
                    <div>
                        <div class="text-[11px] uppercase tracking-wider font-bold text-slate-400">Đang phân quyền cho tài khoản</div>
                        <h3 class="font-display font-bold text-lg text-secondary mt-0.5">
                            <?= htmlspecialchars($selectedStaff['full_name'] ?? '') ?>
                            <span class="text-xs font-semibold text-slate-500">(@<?= htmlspecialchars($selectedStaff['username'] ?? '') ?>)</span>
                        </h3>
                    </div>
                    <label class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold cursor-pointer hover:bg-emerald-100 transition">
                        <input type="checkbox" id="rbac-master-all" onchange="kcToggleAllPerms(this.checked)" class="w-4 h-4 accent-emerald-600 cursor-pointer">
                        <span>Tích ALL tất cả các nhóm</span>
                    </label>
                </div>

                <form method="POST" action="index.php?page=admin&action=rbac" class="space-y-4">
                    <input type="hidden" name="rbac_action" value="save_staff_perms">
                    <input type="hidden" name="id" value="<?= (int)$selectedStaff['id'] ?>">

                    <?php foreach ($permGroups ?? [] as $grpKey => $grp):
                        $items = $grp['items'] ?? [];
                        $grpCls = match ($grpKey) {
                            'admin' => 'border-purple-200 bg-purple-50/40',
                            'doctor' => 'border-teal-200 bg-teal-50/40',
                            default => 'border-sky-200 bg-sky-50/40',
                        };
                        $hdrCls = match ($grpKey) {
                            'admin' => 'text-purple-900',
                            'doctor' => 'text-teal-900',
                            default => 'text-sky-900',
                        };
                    ?>
                        <div class="rounded-2xl border <?= $grpCls ?> p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-black/5">
                                <span class="font-display font-bold text-sm <?= $hdrCls ?>"><?= htmlspecialchars($grp['label']) ?></span>
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold <?= $hdrCls ?> cursor-pointer">
                                    <input type="checkbox" class="rbac-group-all w-4 h-4 accent-emerald-600 cursor-pointer" data-group="<?= htmlspecialchars($grpKey) ?>" onchange="kcToggleGroupPerms('<?= htmlspecialchars($grpKey) ?>', this.checked)">
                                    <span>Tích ALL nhóm này</span>
                                </label>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <?php foreach ($items as $pKey => $pMeta):
                                    $checked = !empty($selPerms[$pKey]);
                                ?>
                                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-white border border-dominant-border/80 hover:border-secondary cursor-pointer transition">
                                        <input type="checkbox" name="perms[<?= htmlspecialchars($pKey) ?>]" value="1"
                                               <?= $checked ? 'checked' : '' ?>
                                               data-group="<?= htmlspecialchars($grpKey) ?>"
                                               onchange="kcSyncGroupCheckboxes()"
                                               class="rbac-perm-cb mt-0.5 w-4 h-4 accent-emerald-600 cursor-pointer shrink-0">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-xs text-slate-900"><?= htmlspecialchars($pMeta['label']) ?></span>
                                            <span class="block text-[11px] text-slate-500 leading-snug mt-0.5"><?= htmlspecialchars($pMeta['desc']) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                        <span class="text-[11px] text-slate-500">Khi lưu, quyền mới sẽ có hiệu lực ngay cho tài khoản và được ghi vào Nhật ký.</span>
                        <button type="submit" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-500/20">
                            Lưu Phân Quyền &amp; Ghi Nhật Ký
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Danh sách Vai trò trong Database (vai_tro) -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">Danh Sách Vai Trò Trong Database (`vai_tro`)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left">Mã vai trò</th>
                        <th class="px-4 py-3 text-left">Tên vai trò</th>
                        <th class="px-4 py-3 text-left">Mô tả quyền hạn</th>
                        <th class="px-4 py-3 text-right">Số tài khoản</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($roles ?? [] as $r):
                        $code = strtoupper((string)($r['ten_ma_vai_tro'] ?? ''));
                        $accCnt = $roleCounts[$code] ?? 0;
                    ?>
                        <tr>
                            <td class="px-4 py-3 font-bold"><?= (int)($r['ma_vai_tro_id'] ?? 0) ?></td>
                            <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($code) ?></span></td>
                            <td class="px-4 py-3 font-bold text-slate-900"><?= htmlspecialchars($r['ten_hien_thi'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-slate-600"><?= htmlspecialchars($r['mo_ta_quyen_han'] ?? '') ?></td>
                            <td class="px-4 py-3 text-right font-bold text-secondary"><?= $accCnt ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Nhật ký thay đổi phân quyền -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">Nhật Ký Thay Đổi Phân Quyền (`nhat_ky_phan_quyen`)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">Thời gian</th>
                        <th class="px-4 py-3 text-left">Người thực hiện</th>
                        <th class="px-4 py-3 text-left">Đối tượng</th>
                        <th class="px-4 py-3 text-left">Hành động</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Chưa có nhật ký phân quyền nào.</td></tr>
                    <?php else: foreach ($logs as $lg): ?>
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap"><?= htmlspecialchars($lg['thoi_gian'] ?? '') ?></td>
                            <td class="px-4 py-3 font-bold text-slate-900 text-xs"><?= htmlspecialchars($lg['nguoi_thuc_hien'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-secondary font-semibold"><?= htmlspecialchars($lg['doi_tuong_nhan_su'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-slate-700"><?= htmlspecialchars($lg['hanh_dong'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function kcFilterRbacAccounts() {
    const q = (document.getElementById('rbac-staff-search')?.value || '').trim().toLowerCase();
    const role = document.getElementById('rbac-role-filter')?.value || '';
    document.querySelectorAll('.rbac-acct-row').forEach(r => {
        const okQ = q === '' || (r.dataset.search || '').includes(q);
        const okR = role === '' || r.dataset.role === role;
        r.classList.toggle('hidden', !(okQ && okR));
    });
}
function kcToggleGroupPerms(groupKey, checked) {
    document.querySelectorAll(`.rbac-perm-cb[data-group="${groupKey}"]`).forEach(cb => {
        cb.checked = checked;
    });
    kcSyncGroupCheckboxes();
}
function kcToggleAllPerms(checked) {
    document.querySelectorAll('.rbac-perm-cb').forEach(cb => {
        cb.checked = checked;
    });
    kcSyncGroupCheckboxes();
}
function kcSyncGroupCheckboxes() {
    let allChecked = true;
    let totalCount = 0;
    document.querySelectorAll('.rbac-group-all').forEach(grpCb => {
        const g = grpCb.dataset.group;
        const cbs = Array.from(document.querySelectorAll(`.rbac-perm-cb[data-group="${g}"]`));
        const grpAll = cbs.length > 0 && cbs.every(c => c.checked);
        grpCb.checked = grpAll;
        totalCount += cbs.length;
        if (!grpAll) allChecked = false;
    });
    const master = document.getElementById('rbac-master-all');
    if (master) master.checked = totalCount > 0 && allChecked;
}
document.addEventListener('DOMContentLoaded', kcSyncGroupCheckboxes);
</script>
