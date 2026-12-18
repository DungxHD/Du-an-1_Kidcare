<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$currentActor = ClinicService::getCurrentStaff();
$currentActorId = (int)($currentActor['id'] ?? 0);
$staffRows = array_values($staffList ?? []);
$modules = array_values($permModules ?? []);
$totalAssignable = 0;
foreach ($modules as $mod) {
    $totalAssignable += count($mod['items'] ?? []);
}
$selId = (int)($selectedStaff['id'] ?? ($staffRows[0]['id'] ?? 0));
$roleCounts = [];
foreach ($staffRows as $stItem) {
    $rc = strtoupper((string)($stItem['db_role_code'] ?? $stItem['role'] ?? ''));
    $roleCounts[$rc] = ($roleCounts[$rc] ?? 0) + 1;
}
$selectedObj = null;
foreach ($staffRows as $sr) {
    if ((int)($sr['id'] ?? 0) === $selId) {
        $selectedObj = $sr;
        break;
    }
}
if (!$selectedObj && !empty($staffRows)) {
    $selectedObj = $staffRows[0];
    $selId = (int)$selectedObj['id'];
}
?>
<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display font-bold text-lg text-secondary">Phân Quyền Nhân Sự Chi Tiết</h2>
            <p class="text-xs text-slate-500 mt-1">
                Cấp quyền tới từng nút chức năng trong <?= count($modules) ?> nhóm nghiệp vụ (<?= $totalAssignable ?> quyền). Các mục <strong>Tổng quan Admin</strong>, <strong>Phân quyền nhân sự</strong> và <strong>Cấu hình phòng khám</strong> luôn độc quyền cho Quản trị viên.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
            <span>Chế độ khóa nút &amp; kiểm tra server đang bật</span>
        </div>
    </div>

    <!-- Split View: Accounts (Left) + Granular Matrix (Right) -->
    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Danh sách tài khoản -->
        <div class="lg:col-span-4 bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-dominant-border space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display font-bold text-base text-secondary">Tài Khoản Nhân Sự (<?= count($staffRows) ?>)</h3>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input type="search" id="rbac-staff-search" oninput="kcFilterRbacAccounts()" placeholder="Tìm tên, @tài khoản..." class="flex-1 min-w-[140px] px-3.5 py-2 rounded-xl border border-dominant-border text-xs">
                    <select id="rbac-role-filter" onchange="kcFilterRbacAccounts()" class="px-3 py-2 rounded-xl border border-dominant-border text-xs bg-white">
                        <option value="">Tất cả nhóm</option>
                        <option value="staff">Nhân viên</option>
                        <option value="doctor">Bác sĩ</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div id="rbac-account-list" class="divide-y divide-dominant-border max-h-[680px] overflow-y-auto">
                <?php foreach ($staffRows as $st):
                    $stId = (int)($st['id'] ?? 0);
                    $isSel = ($stId === $selId);
                    $isAdmAcc = ClinicService::isAdminAccount($st);
                    $isSelfAcc = ($stId === $currentActorId);
                    $canEditThis = !$isAdmAcc || $isSelfAcc;
                    $stRole = (string)($st['role'] ?? 'staff');
                    $activePermCnt = (int)($st['perm_summary']['active_count'] ?? 0);
                    $roleBadgeCls = match ($stRole) {
                        'admin' => 'bg-purple-100 text-purple-800',
                        'doctor' => 'bg-teal-100 text-teal-800',
                        default => 'bg-sky-100 text-sky-800',
                    };
                    $roleLabel = match ($stRole) {
                        'admin' => ($isSelfAcc ? 'Admin (Bạn)' : 'Admin khác'),
                        'doctor' => 'Bác sĩ',
                        default => 'Nhân viên',
                    };
                ?>
                    <div class="rbac-acct-row p-3.5 sm:p-4 flex items-center justify-between gap-3 cursor-pointer transition <?= $isSel ? 'bg-secondary-light/60 border-l-4 border-secondary' : 'hover:bg-dominant-bg/50' ?>"
                         id="rbac-acct-row-<?= $stId ?>"
                         onclick="kcSelectRbacAccount(<?= $stId ?>)"
                         data-staff-id="<?= $stId ?>"
                         data-role="<?= htmlspecialchars($stRole) ?>"
                         data-search="<?= htmlspecialchars(mb_strtolower(($st['full_name'] ?? '') . ' ' . ($st['phone'] ?? '') . ' ' . $roleLabel)) ?>">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($st['full_name'] ?? '') ?></div>
                            <div class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($st['phone'] ?? '') ?></div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $roleBadgeCls ?>"><?= $roleLabel ?></span>
                                <span id="rbac-acct-badge-<?= $stId ?>" class="px-2 py-0.5 rounded-full text-[10px] font-semibold <?= $canEditThis ? 'bg-slate-100 text-slate-700' : 'bg-amber-50 text-amber-700 border border-amber-200' ?>">
                                    <?= $activePermCnt ?>/<?= $totalAssignable ?> quyền<?= !$canEditThis ? ' · Khóa sửa' : '' ?>
                                </span>
                            </div>
                        </div>
                        <button type="button"
                                id="rbac-acct-btn-<?= $stId ?>"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 cursor-pointer <?= $isSel ? 'bg-secondary text-white shadow-sm' : 'border border-dominant-border text-secondary hover:bg-secondary-light' ?>">
                            <?= $isSel ? 'Đang chọn' : 'Chọn' ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right: Ma trận Phân quyền Chi Tiết -->
        <div class="lg:col-span-8 bg-white rounded-3xl border border-dominant-border shadow-sm p-5 sm:p-6 space-y-5">
            <?php if (!$selectedObj): ?>
                <div class="text-sm text-slate-500 text-center py-8">Chưa có tài khoản nhân sự nào để phân quyền.</div>
            <?php else: ?>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dominant-border">
                    <div>
                        <div class="text-[11px] uppercase tracking-wider font-bold text-slate-400">Đang phân quyền cho tài khoản</div>
                        <h3 class="font-display font-bold text-lg text-secondary mt-0.5 flex flex-wrap items-center gap-2">
                            <span id="rbac-sel-name"><?= htmlspecialchars($selectedObj['full_name'] ?? '') ?></span>
                            <span id="rbac-sel-phone" class="text-xs font-semibold text-slate-500">(<?= htmlspecialchars($selectedObj['phone'] ?? '') ?>)</span>
                            <span id="rbac-sel-count-badge" class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold">
                                <?= (int)($selectedObj['perm_summary']['active_count'] ?? 0) ?>/<?= $totalAssignable ?> quyền
                            </span>
                        </h3>
                    </div>
                    <label id="rbac-master-all-wrap" class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold cursor-pointer hover:bg-emerald-100 transition">
                        <input type="checkbox" id="rbac-master-all" onchange="kcToggleAllPerms(this.checked)" class="w-4 h-4 accent-emerald-600 cursor-pointer">
                        <span>Chọn tất cả quyền (<?= $totalAssignable ?>)</span>
                    </label>
                </div>

                <!-- Portal Filter Pills -->
                <?php
                $portalCounts = ['admin' => 0, 'staff' => 0, 'doctor' => 0];
                foreach ($modules as $m) {
                    $p = $m['portal'] ?? 'staff';
                    $portalCounts[$p] = ($portalCounts[$p] ?? 0) + 1;
                }
                ?>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-portal-tab="all" onclick="kcFilterRbacPortal('all')" class="rbac-portal-tab px-3.5 py-1.5 rounded-xl text-xs font-bold bg-secondary text-white cursor-pointer transition">Tất cả (<?= count($modules) ?> nhóm)</button>
                    <button type="button" data-portal-tab="admin" onclick="kcFilterRbacPortal('admin')" class="rbac-portal-tab px-3.5 py-1.5 rounded-xl text-xs font-bold bg-dominant-bg text-slate-600 hover:bg-purple-50 cursor-pointer transition">Quản trị Admin (<?= $portalCounts['admin'] ?>)</button>
                    <button type="button" data-portal-tab="staff" onclick="kcFilterRbacPortal('staff')" class="rbac-portal-tab px-3.5 py-1.5 rounded-xl text-xs font-bold bg-dominant-bg text-slate-600 hover:bg-sky-50 cursor-pointer transition">Nhân viên (<?= $portalCounts['staff'] ?>)</button>
                    <button type="button" data-portal-tab="doctor" onclick="kcFilterRbacPortal('doctor')" class="rbac-portal-tab px-3.5 py-1.5 rounded-xl text-xs font-bold bg-dominant-bg text-slate-600 hover:bg-teal-50 cursor-pointer transition">Bác sĩ (<?= $portalCounts['doctor'] ?>)</button>
                </div>

                <div id="rbac-otheradmin-notice" class="hidden p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold flex items-start gap-2.5">
                    <i data-lucide="shield-alert" class="w-4 h-4 shrink-0 mt-0.5 text-amber-700"></i>
                    <span>Đây là tài khoản <strong>Quản trị viên (Admin) khác</strong> — bạn không thể chỉnh sửa quyền của tài khoản Admin khác (chỉ sửa được quyền của chính mình hoặc nhân sự khác).</span>
                </div>
                <div id="rbac-selfadmin-notice" class="hidden p-4 rounded-2xl bg-purple-50 border border-purple-200 text-purple-900 text-xs font-semibold flex items-start gap-2.5">
                    <i data-lucide="user-check" class="w-4 h-4 shrink-0 mt-0.5 text-purple-700"></i>
                    <span>Đang chỉnh sửa quyền của <strong>chính bạn (Admin)</strong>. Các mục độc quyền Admin (<em>Tổng quan Admin</em>, <em>Phân quyền nhân sự</em>, <em>Cấu hình phòng khám</em>) luôn được giữ cố định.</span>
                </div>

                <form id="rbac-perm-form" onsubmit="return kcSaveRbacPermissionsAjax(event)" class="space-y-4">
                    <input type="hidden" name="rbac_action" value="save_staff_perms">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="rbac-sel-id" value="<?= $selId ?>">

                    <div id="rbac-module-list" class="space-y-3.5">
                        <?php
                        $selPerms = $selectedObj['permissions'] ?? [];
                        foreach ($modules as $mod):
                            $modId = $mod['id'];
                            $portal = $mod['portal'];
                            $items = $mod['items'] ?? [];
                            $grpCls = match ($portal) {
                                'admin' => 'border-purple-200 bg-purple-50/35',
                                'doctor' => 'border-teal-200 bg-teal-50/35',
                                default => 'border-sky-200 bg-sky-50/35',
                            };
                            $hdrCls = match ($portal) {
                                'admin' => 'text-purple-900',
                                'doctor' => 'text-teal-900',
                                default => 'text-sky-900',
                            };
                        ?>
                            <div class="rbac-module-card rounded-2xl border <?= $grpCls ?> p-4 space-y-3" data-portal="<?= htmlspecialchars($portal) ?>" data-module-id="<?= htmlspecialchars($modId) ?>">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-black/5">
                                    <div>
                                        <span class="font-display font-bold text-sm <?= $hdrCls ?>"><?= htmlspecialchars($mod['label']) ?></span>
                                        <span id="rbac-mod-count-<?= htmlspecialchars($modId) ?>" class="ml-2 px-2 py-0.5 rounded-full bg-white text-[10px] font-bold text-slate-600 border border-dominant-border">0/<?= count($items) ?></span>
                                        <div class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($mod['desc'] ?? '') ?></div>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white border border-dominant-border text-xs font-bold <?= $hdrCls ?> cursor-pointer hover:border-secondary transition">
                                        <input type="checkbox" class="rbac-group-all w-4 h-4 accent-emerald-600 cursor-pointer" data-group="<?= htmlspecialchars($modId) ?>" onchange="kcToggleGroupPerms('<?= htmlspecialchars($modId) ?>', this.checked)">
                                        <span>Chọn cả nhóm</span>
                                    </label>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <?php foreach ($items as $pKey => $pMeta):
                                        $checked = !empty($selPerms[$pKey]);
                                    ?>
                                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-white border border-dominant-border/80 hover:border-secondary cursor-pointer transition">
                                            <input type="checkbox" name="perms[<?= htmlspecialchars($pKey) ?>]" value="1"
                                                   <?= $checked ? 'checked' : '' ?>
                                                   data-perm-key="<?= htmlspecialchars($pKey) ?>"
                                                   data-group="<?= htmlspecialchars($modId) ?>"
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
                    </div>

                    <div class="pt-3 border-t border-dominant-border flex flex-wrap items-center justify-between gap-3 sticky bottom-0 bg-white/95 backdrop-blur py-3">
                        <span class="text-[11px] text-slate-500">Lưu bằng AJAX tại chỗ (không tải lại trang, giữ nguyên vị trí cuộn).</span>
                        <button type="submit" id="rbac-save-btn" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-500/20 cursor-pointer transition">
                            Lưu Phân Quyền &amp; Ghi Nhật Ký
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Danh sách Vai trò trong Database (vai_tro) -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">Danh Sách Vai Trò Hệ Thống</div>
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
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">Nhật Ký Thay Đổi Phân Quyền</div>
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
                <tbody id="rbac-log-tbody" class="divide-y divide-dominant-border">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Chưa có nhật ký phân quyền nào.</td></tr>
                    <?php else: foreach ($logs as $lg): ?>
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap"><?= htmlspecialchars($lg['time'] ?? '') ?></td>
                            <td class="px-4 py-3 font-bold text-slate-900 text-xs"><?= htmlspecialchars($lg['actor'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-secondary font-semibold"><?= htmlspecialchars($lg['target_name'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-slate-700"><?= htmlspecialchars($lg['summary'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const _rbacTotalAssignable = <?= (int)$totalAssignable ?>;
const _rbacCurrentActorId = <?= (int)$currentActorId ?>;
const _rbacStaffMap = {};
<?php foreach ($staffRows as $sr):
    $srId = (int)$sr['id'];
    $isAdmSr = ClinicService::isAdminAccount($sr);
    $isSelfSr = ($srId === $currentActorId);
?>
_rbacStaffMap[<?= $srId ?>] = <?= json_encode([
    'id' => $srId,
    'full_name' => $sr['full_name'] ?? '',
    'phone' => $sr['phone'] ?? '',
    'is_admin' => $isAdmSr,
    'is_self' => $isSelfSr,
    'can_edit_perms' => (!$isAdmSr || $isSelfSr),
    'permissions' => $sr['permissions'] ?? [],
    'active_count' => (int)($sr['perm_summary']['active_count'] ?? 0),
], JSON_UNESCAPED_UNICODE) ?>;
<?php endforeach; ?>

function kcEscapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function kcFilterRbacAccounts() {
    const q = (document.getElementById('rbac-staff-search')?.value || '').trim().toLowerCase();
    const role = document.getElementById('rbac-role-filter')?.value || '';
    document.querySelectorAll('.rbac-acct-row').forEach(r => {
        const okQ = q === '' || (r.dataset.search || '').includes(q);
        const okR = role === '' || r.dataset.role === role;
        r.classList.toggle('hidden', !(okQ && okR));
    });
}

function kcFilterRbacPortal(portal) {
    document.querySelectorAll('.rbac-portal-tab').forEach(btn => {
        const active = btn.dataset.portalTab === portal;
        btn.className = 'rbac-portal-tab px-3.5 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition ' +
            (active ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600 hover:bg-slate-100');
    });
    document.querySelectorAll('.rbac-module-card').forEach(card => {
        const show = portal === 'all' || card.dataset.portal === portal;
        card.classList.toggle('hidden', !show);
    });
}

function kcSelectRbacAccount(staffId) {
    const st = _rbacStaffMap[Number(staffId)];
    if (!st) return;

    document.getElementById('rbac-sel-id').value = st.id;
    document.getElementById('rbac-sel-name').textContent = st.full_name;
    document.getElementById('rbac-sel-phone').textContent = st.phone ? ('(' + st.phone + ')') : '';

    const otherAdminEl = document.getElementById('rbac-otheradmin-notice');
    const selfAdminEl = document.getElementById('rbac-selfadmin-notice');
    const saveBtn = document.getElementById('rbac-save-btn');
    const masterWrap = document.getElementById('rbac-master-all-wrap');
    const isLocked = !st.can_edit_perms;
    if (otherAdminEl) otherAdminEl.classList.toggle('hidden', !(st.is_admin && !st.is_self));
    if (selfAdminEl) selfAdminEl.classList.toggle('hidden', !(st.is_admin && st.is_self));
    if (saveBtn) {
        saveBtn.disabled = isLocked;
        saveBtn.classList.toggle('opacity-50', isLocked);
        saveBtn.classList.toggle('cursor-not-allowed', isLocked);
    }
    if (masterWrap) masterWrap.classList.toggle('pointer-events-none', isLocked);

    const perms = st.permissions || {};
    document.querySelectorAll('.rbac-perm-cb').forEach(cb => {
        const k = cb.dataset.permKey;
        cb.checked = Boolean(perms[k]);
        cb.disabled = isLocked;
    });
    document.querySelectorAll('.rbac-group-all').forEach(gb => {
        gb.disabled = isLocked;
    });
    const masterCb = document.getElementById('rbac-master-all');
    if (masterCb) masterCb.disabled = isLocked;

    document.querySelectorAll('.rbac-acct-row').forEach(row => {
        const rid = Number(row.dataset.staffId);
        const active = rid === Number(staffId);
        row.className = 'rbac-acct-row p-3.5 sm:p-4 flex items-center justify-between gap-3 cursor-pointer transition ' +
            (active ? 'bg-secondary-light/60 border-l-4 border-secondary' : 'hover:bg-dominant-bg/50');
        const btn = document.getElementById('rbac-acct-btn-' + rid);
        if (btn) {
            btn.textContent = active ? 'Đang chọn' : 'Chọn';
            btn.className = 'px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 cursor-pointer ' +
                (active ? 'bg-secondary text-white shadow-sm' : 'border border-dominant-border text-secondary hover:bg-secondary-light');
        }
    });

    kcSyncGroupCheckboxes();
}

function kcToggleGroupPerms(groupKey, checked) {
    document.querySelectorAll(`.rbac-perm-cb[data-group="${groupKey}"]`).forEach(cb => {
        if (!cb.disabled) cb.checked = checked;
    });
    kcSyncGroupCheckboxes();
}

function kcToggleAllPerms(checked) {
    document.querySelectorAll('.rbac-perm-cb').forEach(cb => {
        if (!cb.disabled) cb.checked = checked;
    });
    kcSyncGroupCheckboxes();
}

function kcSyncGroupCheckboxes() {
    let allChecked = true;
    let totalCount = 0;
    let checkedTotal = 0;
    document.querySelectorAll('.rbac-group-all').forEach(grpCb => {
        const g = grpCb.dataset.group;
        const cbs = Array.from(document.querySelectorAll(`.rbac-perm-cb[data-group="${g}"]`));
        const grpCheckedCnt = cbs.filter(c => c.checked).length;
        const grpAll = cbs.length > 0 && grpCheckedCnt === cbs.length;
        grpCb.checked = grpAll;
        grpCb.indeterminate = grpCheckedCnt > 0 && grpCheckedCnt < cbs.length;
        totalCount += cbs.length;
        checkedTotal += grpCheckedCnt;
        if (!grpAll) allChecked = false;
        const modBadge = document.getElementById('rbac-mod-count-' + g);
        if (modBadge) modBadge.textContent = grpCheckedCnt + '/' + cbs.length;
    });
    const master = document.getElementById('rbac-master-all');
    if (master) {
        master.checked = totalCount > 0 && allChecked;
        master.indeterminate = checkedTotal > 0 && checkedTotal < totalCount;
    }
    const selId = Number(document.getElementById('rbac-sel-id')?.value || 0);
    const st = _rbacStaffMap[selId];
    const selBadge = document.getElementById('rbac-sel-count-badge');
    if (selBadge && st) {
        selBadge.textContent = checkedTotal + '/' + _rbacTotalAssignable + ' quyền';
    }
}

async function kcSaveRbacPermissionsAjax(event) {
    if (event) event.preventDefault();
    const form = document.getElementById('rbac-perm-form');
    const saveBtn = document.getElementById('rbac-save-btn');
    const staffId = Number(document.getElementById('rbac-sel-id')?.value || 0);
    if (!form || !staffId) return false;

    const st = _rbacStaffMap[staffId];
    if (st && !st.can_edit_perms) {
        if (typeof showToast === 'function') showToast('Không thể sửa', 'Không thể thay đổi quyền của tài khoản Admin khác.', 'warning');
        return false;
    }

    const oldText = saveBtn ? saveBtn.textContent : '';
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Đang lưu phân quyền...';
    }

    try {
        const fd = new FormData(form);
        fd.append('ajax', '1');
        const res = await fetch('index.php?page=admin&action=rbac&ajax=1', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            if (typeof showToast === 'function') {
                showToast('Không thể lưu phân quyền', data.message || 'Đã xảy ra lỗi.', 'error');
            }
            return false;
        }

        if (data.staff) {
            const updated = data.staff;
            const cnt = Number(updated.perm_summary?.active_count || 0);
            const isAdmUp = (updated.role === 'admin') || Boolean(updated.is_super_admin);
            const isSelfUp = Number(updated.id) === _rbacCurrentActorId;
            _rbacStaffMap[staffId] = {
                id: Number(updated.id),
                full_name: updated.full_name || '',
                phone: updated.phone || '',
                is_admin: isAdmUp,
                is_self: isSelfUp,
                can_edit_perms: (!isAdmUp || isSelfUp),
                permissions: updated.permissions || {},
                active_count: cnt,
            };
            if (isSelfUp && window.KC_ACTOR_PERMS) {
                window.KC_ACTOR_PERMS = updated.permissions || {};
            }
            const leftBadge = document.getElementById('rbac-acct-badge-' + staffId);
            if (leftBadge) {
                leftBadge.textContent = cnt + '/' + _rbacTotalAssignable + ' quyền' + ((!isAdmUp || isSelfUp) ? '' : ' · Khóa sửa');
            }
            kcSyncGroupCheckboxes();
        }

        if (Array.isArray(data.logs)) {
            const tbody = document.getElementById('rbac-log-tbody');
            if (tbody) {
                tbody.innerHTML = data.logs.length
                    ? data.logs.map(lg => `
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">${kcEscapeHtml(lg.time)}</td>
                            <td class="px-4 py-3 font-bold text-slate-900 text-xs">${kcEscapeHtml(lg.actor)}</td>
                            <td class="px-4 py-3 text-xs text-secondary font-semibold">${kcEscapeHtml(lg.target_name)}</td>
                            <td class="px-4 py-3 text-xs text-slate-700">${kcEscapeHtml(lg.summary)}</td>
                        </tr>`).join('')
                    : '<tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Chưa có nhật ký phân quyền nào.</td></tr>';
            }
        }

        if (typeof showToast === 'function') {
            showToast('Đã lưu phân quyền', data.message || 'Quyền mới đã được áp dụng ngay cho tài khoản.', 'success');
        }
    } catch (err) {
        if (typeof showToast === 'function') {
            showToast('Lỗi kết nối', 'Không thể gửi yêu cầu lưu phân quyền.', 'error');
        }
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = oldText;
        }
    }
    return false;
}

document.addEventListener('DOMContentLoaded', () => {
    kcSelectRbacAccount(<?= (int)$selId ?>);
});
</script>
