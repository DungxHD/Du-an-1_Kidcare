<?php
$actor = ClinicService::getActiveActor();
$isImpersonating = ClinicService::isImpersonating();
$currentPage = $_GET['page'] ?? ($role ?? 'staff');
$currentAct = str_replace('-', '_', $_GET['action'] ?? ($currentView ?? 'dashboard'));
$settings = ClinicService::getSettings();
$pendingFeedbackBadge = ClinicService::getPendingFeedbackBadgeCount();
$medAlertsCount = count(ClinicService::getMedicationSummary()['alerts'] ?? []);
$pendingBillingCount = count(InvoiceModel::all(['status' => 'pending']));
$pendingQueueCount = count(QueueModel::all(['status' => 'waiting']));
$pendingDispensingCount = count(DispensingModel::all(['status' => 'pending']));
$roleFilterCur = $_GET['role'] ?? '';
$tabCur = $_GET['tab'] ?? '';

$actorRole = $actor['role'] ?? ($role ?? 'staff');
$ma_nhan_su_cham_cong = (int)($actor['id'] ?? ($_SESSION['auth_staff_id'] ?? 0));
$la_doi_tuong_cham_cong = !$isImpersonating && in_array($actorRole, ['staff', 'doctor'], true) && $ma_nhan_su_cham_cong > 0;
$cham_cong_hien_tai = $la_doi_tuong_cham_cong ? AttendanceModel::getForUser($ma_nhan_su_cham_cong) : null;
$chua_cham_cong_hom_nay = $la_doi_tuong_cham_cong && AttendanceModel::needsCheckInToday($ma_nhan_su_cham_cong, $actorRole);
$ca_da_cham_layout = isset($cham_cong_hien_tai['shifts']) && is_array($cham_cong_hien_tai['shifts']) ? $cham_cong_hien_tai['shifts'] : [];
$portalRoleLabel = match ($actorRole) {
    'admin' => 'Quản trị phòng khám',
    'doctor' => 'Bác sĩ khám bệnh',
    'customer' => 'Tài khoản phụ huynh',
    default => 'Nhân viên phòng khám',
};

$pidCur = (int)($_GET['patient_id'] ?? 1);
$adminGroups = [
    ['label' => 'Điều hành & Lịch khám', 'items' => [
        ['url' => 'index.php?page=admin&action=dashboard', 'portal' => 'admin', 'key' => 'dashboard', 'perm' => 'adm_dashboard', 'icon' => 'layout-dashboard', 'text' => 'Tổng quan'],
        ['url' => 'index.php?page=admin&action=schedules', 'portal' => 'admin', 'key' => 'schedules', 'perm' => 'adm_dashboard', 'icon' => 'calendar-days', 'text' => 'Quản lý Lịch khám'],
        ['url' => 'index.php?page=admin&action=invoices', 'portal' => 'admin', 'key' => 'invoices', 'perm' => 'adm_dashboard', 'icon' => 'receipt', 'text' => 'Quản lý Hóa đơn', 'badge' => $pendingBillingCount],
    ]],
    ['label' => 'Nhân sự & Bệnh nhi', 'items' => [
        ['url' => 'index.php?page=admin&action=staff&tab=list', 'portal' => 'admin', 'key' => 'staff_list', 'perm' => 'adm_staff', 'icon' => 'users', 'text' => 'Quản lý Nhân viên'],
        ['url' => 'index.php?page=admin&action=customers', 'portal' => 'admin', 'key' => 'customers', 'perm' => 'adm_customers', 'icon' => 'baby', 'text' => 'Quản lý Khách hàng'],
    ]],
    ['label' => 'Thuốc, Dịch vụ & Vật tư', 'items' => [
        ['url' => 'index.php?page=admin&action=pharmacy', 'portal' => 'admin', 'key' => 'pharmacy', 'perm' => 'adm_pharmacy', 'icon' => 'pill', 'text' => 'Quản lý Thuốc', 'badge' => $medAlertsCount],
        ['url' => 'index.php?page=admin&action=services', 'portal' => 'admin', 'key' => 'services', 'perm' => 'adm_services', 'icon' => 'flask-conical', 'text' => 'Quản lý Dịch vụ & Vật tư'],
        ['url' => 'index.php?page=admin&action=supplies', 'portal' => 'admin', 'key' => 'supplies', 'perm' => 'adm_supplies', 'icon' => 'package', 'text' => 'Kho Vật tư Y tế'],
    ]],
    ['label' => 'Hệ thống & Giám sát', 'items' => [
        ['url' => 'index.php?page=admin&action=feedback', 'portal' => 'admin', 'key' => 'feedback', 'perm' => 'adm_feedback', 'icon' => 'message-square-warning', 'text' => 'Phản hồi & Duyệt hủy', 'badge' => $pendingFeedbackBadge],
        ['url' => 'index.php?page=admin&action=rbac', 'portal' => 'admin', 'key' => 'rbac', 'perm' => 'adm_rbac', 'icon' => 'shield-check', 'text' => 'Phân quyền nhân sự'],
        ['url' => 'index.php?page=admin&action=settings', 'portal' => 'admin', 'key' => 'settings', 'perm' => 'adm_settings', 'icon' => 'settings', 'text' => 'Cấu hình phòng khám'],
    ]],
];
$doctorGroups = [
    ['label' => 'Khám bệnh nhi', 'items' => [
        ['url' => 'index.php?page=doctor&action=dashboard', 'portal' => 'doctor', 'key' => 'dashboard', 'perm' => ['doc_queue', 'doc_patient_info', 'doc_exam', 'doc_cls_execute', 'doc_prescribe'], 'icon' => 'clipboard-list', 'text' => 'Danh sách Ca khám', 'badge' => $pendingQueueCount],
        ['url' => 'index.php?page=doctor&action=patientInfo&patient_id=' . $pidCur, 'portal' => 'doctor', 'key' => 'exam', 'perm' => ['doc_patient_info', 'doc_exam', 'doc_prescribe'], 'icon' => 'stethoscope', 'text' => 'Khám'],
    ]],
];
$urlQuanLyLichKham = (!ClinicService::shouldEnforceRbac() || ClinicService::hasPermission('stf_reception') || ClinicService::hasPermission('stf_reception_checkin'))
    ? 'index.php?page=staff&action=tiep_nhan'
    : 'index.php?page=staff&action=lich_hen';
$staffGroups = [
    ['label' => 'Vận hành phòng khám', 'items' => [
        ['url' => 'index.php?page=staff&action=tong_quan', 'portal' => 'staff', 'key' => 'tong_quan', 'perm' => 'stf_dashboard', 'icon' => 'layout-dashboard', 'text' => 'Trang Tổng quan'],
        ['url' => $urlQuanLyLichKham, 'portal' => 'staff', 'key' => 'tiep_nhan', 'perm' => ['stf_reception', 'stf_reception_checkin', 'stf_appointments'], 'icon' => 'calendar-check-2', 'text' => 'Quản lý Lịch khám', 'badge' => $pendingQueueCount],
        ['url' => 'index.php?page=staff&action=thu_ngan', 'portal' => 'staff', 'key' => 'thu_ngan', 'perm' => 'stf_cashier', 'icon' => 'receipt', 'text' => 'Quầy Thu ngân', 'badge' => $pendingBillingCount],
        ['url' => 'index.php?page=staff&action=dich_vu_vat_tu', 'portal' => 'staff', 'key' => 'dich_vu_vat_tu', 'perm' => 'stf_services_supplies', 'exclude_if_perm' => ['adm_services', 'adm_supplies'], 'icon' => 'flask-conical', 'text' => 'Dịch vụ & Vật tư'],
        ['url' => 'index.php?page=staff&action=quay_duoc', 'portal' => 'staff', 'key' => 'quay_duoc', 'perm' => 'adm_pharmacy', 'exclude_if_perm' => ['adm_dashboard'], 'icon' => 'pill', 'text' => 'Quầy Dược (FEFO)', 'badge' => $pendingDispensingCount],
    ]],
];
$menuGroups = match ($actorRole) {
    'admin' => array_merge($adminGroups, $staffGroups, $doctorGroups),
    'doctor' => array_merge($doctorGroups, $staffGroups, $adminGroups),
    default => array_merge($staffGroups, $doctorGroups, $adminGroups),
};

$isMenuActive = function (array $item) use ($currentAct, $currentPage, $roleFilterCur, $tabCur, $role): bool {
    $k = $item['key'];
    $portal = $item['portal'] ?? ($role ?? 'staff');
    if ($portal === 'admin' && $k === 'pharmacy' && strtolower((string)$currentPage) === 'staff' && strtolower((string)$currentAct) === 'dispensing') {
        return ClinicService::hasPermission('adm_pharmacy');
    }
    if (strtolower((string)$currentPage) !== strtolower($portal)) {
        return false;
    }
    if ($portal === 'admin' && $currentAct === 'staff') {
        if ($tabCur === 'shifts') return $k === 'staff_shifts';
        if ($roleFilterCur === 'doctor') return $k === 'staff_doctor';
        return $k === 'staff_list';
    }
    if ($portal === 'staff' && in_array($currentAct, ['index', 'tong_quan', 'phan_cong_buong'], true) && $k === 'tong_quan') {
        return true;
    }
    if ($portal === 'staff' && in_array($currentAct, ['tiep_nhan', 'tao_luot_kham', 'hang_cho', 'lich_hen'], true) && $k === 'tiep_nhan') {
        return true;
    }
    if ($portal === 'doctor' && $k === 'exam') {
        return in_array(strtolower($currentAct), ['patientinfo', 'examinationrecord', 'prescription'], true);
    }
    if ($portal === 'doctor' && $k === 'dashboard' && in_array(strtolower($currentAct), ['clsexam', 'finishclsexam'], true)) {
        return true;
    }
    return strtolower($currentAct) === strtolower($k);
};

$innerViewPath = !empty($contentView)
    ? VIEW_PATH . '/' . $contentView . '.php'
    : VIEW_PATH . '/' . ($role ?? 'staff') . '/' . ($currentView ?? 'dashboard') . '.php';
$tieu_de_hien_thi = $tieu_de_trang ?? $pageTitle ?? 'KidCare Dashboard';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_hien_thi) ?> — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex">
    <!-- Sidebar Backdrop (Mobile) -->
    <div id="kc-sidebar-backdrop" onclick="toggleSidebar()" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 lg:hidden"></div>

    <!-- Left Navigation Sidebar (Fixed/Static 275px) -->
    <aside id="kc-sidebar" class="fixed top-0 left-0 z-50 w-[275px] h-screen bg-secondary text-white flex flex-col shrink-0 transition-transform duration-200 -translate-x-full lg:translate-x-0 shadow-2xl lg:shadow-none">
        <!-- Brand Logo -->
        <div class="p-5 border-b border-white/10 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-3">
                <div class="w-10 h-10">
                    <img src="public/images/logo-mark.png" alt="KidCare" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="font-display font-extrabold text-lg leading-none">KidCare</div>
                    <div class="text-[11px] text-teal-100 mt-1"><?= htmlspecialchars($portalRoleLabel) ?></div>
                </div>
            </a>
            <button type="button" onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-xl hover:bg-white/10">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Menu Groups -->
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5">
            <?php foreach ($menuGroups as $grp):
                $visibleItems = array_values(array_filter($grp['items'], function ($it) {
                    if (!empty($it['exclude_if_perm'])) {
                        $excl = is_array($it['exclude_if_perm']) ? $it['exclude_if_perm'] : [(string)$it['exclude_if_perm']];
                        if (ClinicService::hasAnyPermission($excl)) {
                            return false;
                        }
                    }
                    if (empty($it['perm'])) {
                        return true;
                    }
                    if (is_array($it['perm'])) {
                        foreach ($it['perm'] as $pKey) {
                            if (ClinicService::hasPermission((string)$pKey)) {
                                return true;
                            }
                        }
                        return false;
                    }
                    return ClinicService::hasPermission((string)$it['perm']);
                }));
                if (empty($visibleItems)) continue;
            ?>
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-teal-200/80"><?= htmlspecialchars($grp['label']) ?></div>
                    <div class="space-y-1">
                        <?php foreach ($visibleItems as $it):
                            $active = $isMenuActive($it);
                        ?>
                            <a href="<?= htmlspecialchars($it['url']) ?>"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition <?= $active ? 'bg-accent text-white font-semibold shadow-lg shadow-emerald-500/20' : 'text-teal-50 hover:bg-white/10 hover:text-white' ?>">
                                <span class="flex items-center gap-3 min-w-0">
                                    <i data-lucide="<?= $it['icon'] ?>" class="w-4 h-4 shrink-0"></i>
                                    <span class="truncate"><?= htmlspecialchars($it['text']) ?></span>
                                </span>
                                <?php if (!empty($it['badge'])): ?>
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full <?= $active ? 'bg-white text-accent' : 'bg-white/15 text-white' ?>"><?= (int)$it['badge'] ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="pt-3 border-t border-white/10 space-y-1">
                <a href="index.php" class="flex items-center gap-3 px-3.5 py-2 rounded-2xl text-xs font-medium text-sky-200 hover:bg-white/10 hover:text-white transition">
                    <i data-lucide="globe" class="w-4 h-4"></i> Trang chủ phòng khám
                </a>
            </div>
        </nav>

        <!-- Actor Footer Card -->
        <?php
            $isAdminProfileEntry = $actor && ClinicService::isAdminAccount($actor) && !$isImpersonating;
            $curFromUrl = (!empty($_GET) && (($currentAct ?? '') !== 'profile'))
                ? ('index.php?' . http_build_query($_GET))
                : 'index.php?page=admin&action=dashboard';
            $adminProfileHref = 'index.php?page=admin&action=profile&from=' . urlencode($curFromUrl);
        ?>
        <div class="p-4 border-t border-white/10 bg-secondary-dark/60">
            <div class="flex items-center gap-3">
                <?php if ($isAdminProfileEntry): ?>
                    <a href="<?= htmlspecialchars($adminProfileHref) ?>" title="Mở hồ sơ Admin" class="flex items-center gap-3 min-w-0 flex-1 rounded-2xl p-1 -m-1 hover:bg-white/10 transition cursor-pointer group">
                        <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center font-bold text-sm shrink-0 group-hover:border-white/40">
                            <?= htmlspecialchars($actor['avatar'] ?? 'KC') ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-white truncate flex items-center gap-1">
                                <span class="truncate"><?= htmlspecialchars($actor['full_name'] ?? 'Nhân sự KidCare') ?></span>
                            </div>
                            <div class="text-[11px] text-sky-200 truncate"><?= htmlspecialchars($actor['role_label'] ?? '') ?> · Xem hồ sơ</div>
                        </div>
                    </a>
                <?php else: ?>
                    <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center font-bold text-sm">
                        <?= htmlspecialchars($actor['avatar'] ?? 'KC') ?>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-white truncate"><?= htmlspecialchars($actor['full_name'] ?? 'Nhân sự KidCare') ?></div>
                        <div class="text-[11px] text-sky-200 truncate"><?= htmlspecialchars($actor['role_label'] ?? '') ?></div>
                    </div>
                <?php endif; ?>
                <a href="index.php?page=auth&action=dang_xuat" title="Đăng xuất" class="p-2 rounded-xl hover:bg-red-500/20 text-sky-200 hover:text-red-200 transition">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Right Workspace -->
    <div class="flex-1 flex flex-col min-w-0 lg:pl-[275px]">
        <?php if ($isImpersonating): ?>
            <div class="bg-amber-500 text-white px-4 py-2 text-xs font-semibold flex flex-wrap items-center justify-between gap-2 no-print">
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-alert" class="w-4 h-4"></i>
                    <span>Đang xem dưới tài khoản: <strong><?= htmlspecialchars($actor['full_name'] ?? '') ?></strong></span>
                </div>
                <a href="index.php?page=admin&action=stopImpersonate" class="px-3 py-1 rounded-xl bg-white text-amber-700 font-bold hover:bg-amber-50 transition">Quay về Admin</a>
            </div>
        <?php endif; ?>

        <!-- Top Workspace Header -->
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-dominant-border px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4 no-print">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl border border-dominant-border text-slate-600 hover:bg-secondary-light">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="font-display font-bold text-base sm:text-lg text-slate-900 truncate"><?= htmlspecialchars($tieu_de_hien_thi) ?></h1>
                    <div class="text-[11px] text-slate-500 hidden sm:block">Phòng khám Chuyên khoa Nhi KidCare</div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <?php if ($la_doi_tuong_cham_cong): ?>
                    <button type="button" id="nut-mo-cham-cong-header" onclick="kcMoCuaSoChamCong()"
                        class="px-3 py-1.5 rounded-xl border text-xs font-bold transition flex items-center gap-1.5 cursor-pointer <?= $chua_cham_cong_hom_nay ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                        <i data-lucide="clock" class="w-3.5 h-3.5 shrink-0"></i>
                        <span id="nhan-cham-cong-header"><?= $chua_cham_cong_hom_nay ? 'Chấm công ca làm' : 'Đã chấm công' ?></span>
                    </button>
                <?php endif; ?>
                <?php if ($isAdminProfileEntry): ?>
                    <a href="<?= htmlspecialchars($adminProfileHref) ?>" class="px-3 py-1.5 rounded-xl border border-secondary/30 bg-secondary-light/60 text-xs font-bold text-secondary hover:bg-secondary hover:text-white transition flex items-center gap-1.5">
                        <i data-lucide="user-cog" class="w-3.5 h-3.5"></i> Hồ sơ Admin
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <!-- Page Content Canvas -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
            <?php
            if (file_exists($innerViewPath)) {
                include $innerViewPath;
            } else {
                echo '<div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-slate-500">Không tìm thấy trang yêu cầu.</div>';
            }
            ?>
        </main>
    </div>

    <!-- Global Dynamic Modal -->
    <div id="global-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-dominant-border overflow-hidden">
            <div class="px-6 py-4 border-b border-dominant-border flex items-center justify-between bg-dominant-bg/60">
                <h3 id="modal-title" class="font-display font-bold text-base text-slate-900">Chi tiết</h3>
                <button type="button" onclick="closeModal('global-modal')" class="p-1.5 rounded-xl hover:bg-slate-200 text-slate-500 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div id="modal-body" class="p-6 overflow-y-auto flex-1"></div>
        </div>
    </div>

    <!-- Toast Stack Container -->
    <div id="toast-container" class="fixed top-5 right-5 z-[110] space-y-2.5 pointer-events-none max-w-sm w-full"></div>

    <!-- Modal Cảnh báo Không Đủ Quyền Hạn -->
    <div id="modal-perm-denied" class="kc-modal hidden fixed inset-0 z-[130] bg-slate-900/55 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-rose-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-rose-100 bg-rose-50/70 flex items-center justify-between">
                <div class="flex items-center gap-2.5 text-rose-700 font-display font-bold text-base">
                    <i data-lucide="lock" class="w-5 h-5 shrink-0"></i>
                    <span>Bạn không đủ quyền hạn</span>
                </div>
                <button type="button" onclick="closeModal('modal-perm-denied')" class="p-1.5 rounded-xl hover:bg-rose-100 text-rose-500 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="p-6 space-y-3 text-sm text-slate-700">
                <p>Tài khoản hiện tại chưa được cấp quyền thực hiện chức năng này.</p>
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                    Chức năng yêu cầu: <strong id="perm-denied-label" class="text-slate-900">—</strong>
                </div>
                <p class="text-xs text-slate-500">Vui lòng liên hệ Quản trị viên (Admin) để được cấp quyền trong mục <strong>Phân quyền nhân sự</strong>.</p>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-dominant-border flex justify-end">
                <button type="button" onclick="closeModal('modal-perm-denied')" class="px-5 py-2 rounded-xl bg-secondary text-white font-bold text-xs cursor-pointer hover:bg-secondary-dark transition">Đã hiểu</button>
            </div>
        </div>
    </div>

    <style>
        [data-kc-locked-perm] {
            opacity: 0.48 !important;
            cursor: not-allowed !important;
            filter: grayscale(0.35);
            position: relative;
        }
        [data-kc-locked-perm]:hover {
            opacity: 0.62 !important;
        }
    </style>
    <script>
        window.KC_ACTOR_PERMS = <?= json_encode($actor ? ClinicService::normalizeStaffPermissions($actor) : [], JSON_UNESCAPED_UNICODE) ?>;
        window.KC_VIETQR = <?= json_encode([
            'enabled' => !empty($settings['vietqr_enabled']),
            'bank' => strtoupper(trim((string)($settings['vietqr_bank_code'] ?? ''))) ?: 'MB',
            'bankLabel' => $settings['vietqr_bank'] ?? 'MB Bank (MB)',
            'account' => $settings['vietqr_account'] ?? '',
            'owner' => $settings['vietqr_owner'] ?? '',
            'template' => $settings['vietqr_template'] ?? 'compact2',
        ], JSON_UNESCAPED_UNICODE) ?>;
        window.kcHasPerm = function (key) {
            return Boolean(window.KC_ACTOR_PERMS && window.KC_ACTOR_PERMS[key]);
        };
        window.kcShowPermDenied = function (label) {
            const el = document.getElementById('perm-denied-label');
            if (el) el.textContent = label || 'Chức năng bị giới hạn';
            if (typeof openModal === 'function') {
                openModal('modal-perm-denied');
            } else {
                const m = document.getElementById('modal-perm-denied');
                if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
            }
        };
        window.kcPermLockAttr = function (permKey, label) {
            if (window.kcHasPerm(permKey)) return '';
            const safeLabel = String(label || permKey).replace(/"/g, '&quot;');
            return ` data-kc-locked-perm="${permKey}" data-kc-locked-label="${safeLabel}" title="Bạn không đủ quyền hạn: ${safeLabel}" `;
        };
        document.addEventListener('click', function (e) {
            const locked = e.target && e.target.closest ? e.target.closest('[data-kc-locked-perm]') : null;
            if (!locked) return;
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
            window.kcShowPermDenied(locked.getAttribute('data-kc-locked-label') || locked.getAttribute('data-kc-locked-perm'));
        }, true);
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || !form.closest) return;
            const locked = form.hasAttribute('data-kc-locked-perm') ? form : (e.submitter && e.submitter.closest ? e.submitter.closest('[data-kc-locked-perm]') : null);
            if (!locked) return;
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
            window.kcShowPermDenied(locked.getAttribute('data-kc-locked-label') || locked.getAttribute('data-kc-locked-perm'));
        }, true);
    </script>
    <?php if ($la_doi_tuong_cham_cong):
        $thu_vn_map = [
            'Mon' => 'Thứ Hai', 'Tue' => 'Thứ Ba', 'Wed' => 'Thứ Tư',
            'Thu' => 'Thứ Năm', 'Fri' => 'Thứ Sáu', 'Sat' => 'Thứ Bảy', 'Sun' => 'Chủ Nhật',
        ];
        $thu_hom_nay_vn = $thu_vn_map[date('D')] ?? '';
        $gio_ca_sang = (string)($settings['morning_hours'] ?? '08:00 - 11:00');
        $gio_ca_chieu = (string)($settings['afternoon_hours'] ?? '14:00 - 17:00');
        $gio_ca_toi = (string)($settings['evening_hours'] ?? '18:00 - 20:00');
        $ds_the_ca = [
            ['ma' => 'morning', 'ten' => 'Ca sáng', 'gio' => $gio_ca_sang, 'icon' => 'sunrise', 'mau_icon' => 'bg-amber-100 text-amber-600'],
            ['ma' => 'afternoon', 'ten' => 'Ca chiều', 'gio' => $gio_ca_chieu, 'icon' => 'sun', 'mau_icon' => 'bg-orange-100 text-orange-600'],
            ['ma' => 'evening', 'ten' => 'Ca tối', 'gio' => $gio_ca_toi, 'icon' => 'moon', 'mau_icon' => 'bg-indigo-100 text-indigo-600'],
        ];
    ?>
    <!-- Cửa sổ nổi Chấm công ca làm việc hôm nay (bắt buộc điền, chỉ cho phép ẩn tạm 5 phút) -->
    <div id="modal-cham-cong-bat-buoc" class="hidden fixed inset-0 z-[120] bg-slate-900/60 backdrop-blur-sm items-center justify-center p-4 no-print">
        <div class="bg-white rounded-3xl max-w-xl w-full border border-dominant-border shadow-2xl overflow-hidden animate-[fadeIn_.18s_ease-out]">
            <!-- Header thương hiệu -->
            <div class="bg-gradient-to-r from-secondary to-secondary-dark px-6 py-5 text-white flex items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar-check-2" class="w-5 h-5 text-white"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="font-display font-extrabold text-lg leading-tight">Chấm Công Ca Làm Việc</h2>
                            <?php if ($chua_cham_cong_hom_nay): ?>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-300 text-amber-950 text-[10px] font-extrabold uppercase tracking-wide">Bắt buộc</span>
                            <?php else: ?>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/25 border border-emerald-300/40 text-emerald-100 text-[10px] font-bold">Cập nhật ca</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-teal-100 mt-1">
                            <?= htmlspecialchars($thu_hom_nay_vn . ', ngày ' . date('d/m/Y')) ?> · Vui lòng chọn các ca trực của bạn hôm nay.
                        </p>
                    </div>
                </div>
                <?php if (!$chua_cham_cong_hom_nay): ?>
                    <button type="button" onclick="kcDongCuaSoChamCong()" class="p-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white cursor-pointer transition" aria-label="Đóng">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Thanh thông tin nhân sự & đồng hồ thực -->
            <div class="px-6 py-3 bg-dominant-bg/80 border-b border-dominant-border flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-secondary text-white font-bold flex items-center justify-center shrink-0 text-[11px]">
                        <?= htmlspecialchars($actor['avatar'] ?? 'NV') ?>
                    </span>
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($actor['full_name'] ?? 'Nhân sự phòng khám') ?></div>
                        <div class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($actor['role_label'] ?? $portalRoleLabel) ?></div>
                    </div>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white border border-dominant-border text-secondary font-bold tabular-nums">
                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                    <span id="cc-dong-ho-thuc"><?= date('H:i') ?></span>
                </div>
            </div>

            <form id="form-cham-cong-noi" class="p-6 space-y-5">
                <?= csrf_field() ?>

                <!-- Thanh chọn nhanh preset -->
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-700">Chọn ca làm việc trong ngày *</span>
                        <span id="cc-dem-ca-chon" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-secondary-light text-secondary">
                            Đã chọn: <?= count($ca_da_cham_layout) ?>/3 ca
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="text-slate-400 font-semibold mr-1">Chọn nhanh:</span>
                        <button type="button" onclick="kcChonNhanhCa('ca_ngay')" class="px-3 py-1.5 rounded-xl bg-secondary-light hover:bg-secondary text-secondary hover:text-white font-bold transition cursor-pointer flex items-center gap-1">
                            <i data-lucide="check-check" class="w-3.5 h-3.5"></i> Cả ngày (3 ca)
                        </button>
                        <button type="button" onclick="kcChonNhanhCa('hanh_chinh')" class="px-3 py-1.5 rounded-xl bg-dominant-bg hover:bg-secondary-light border border-dominant-border text-slate-700 hover:text-secondary font-semibold transition cursor-pointer">
                            Sáng + Chiều
                        </button>
                        <button type="button" onclick="kcChonNhanhCa('ca_hien_tai')" class="px-3 py-1.5 rounded-xl bg-dominant-bg hover:bg-secondary-light border border-dominant-border text-slate-700 hover:text-secondary font-semibold transition cursor-pointer">
                            Ca hiện tại
                        </button>
                        <button type="button" onclick="kcChonNhanhCa('bo_chon')" class="px-2.5 py-1.5 rounded-xl text-slate-500 hover:text-rose-600 hover:bg-rose-50 font-semibold transition cursor-pointer ml-auto">
                            Bỏ chọn
                        </button>
                    </div>

                    <!-- 3 thẻ chọn ca chi tiết -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <?php foreach ($ds_the_ca as $the):
                            $dang_tich = in_array($the['ma'], $ca_da_cham_layout, true);
                        ?>
                            <label class="relative block cursor-pointer group">
                                <input type="checkbox" name="ca_lam[]" value="<?= $the['ma'] ?>" onchange="kcCapNhatTrangThaiCa()"
                                    class="cc-ca-cb peer sr-only" <?= $dang_tich ? 'checked' : '' ?>>
                                <div class="p-3.5 rounded-2xl border-2 border-dominant-border bg-white group-hover:border-secondary/60 peer-checked:border-secondary peer-checked:bg-secondary-light/45 peer-checked:shadow-sm transition flex sm:flex-col items-center sm:items-start justify-between sm:justify-start gap-3 sm:gap-2.5">
                                    <div class="flex items-center justify-between w-full gap-2">
                                        <span class="w-9 h-9 rounded-xl <?= $the['mau_icon'] ?> flex items-center justify-center shrink-0">
                                            <i data-lucide="<?= $the['icon'] ?>" class="w-4 h-4"></i>
                                        </span>
                                        <span class="cc-check-dot w-5 h-5 rounded-full border-2 flex items-center justify-center transition <?= $dang_tich ? 'bg-secondary border-secondary text-white' : 'border-slate-300 bg-white text-transparent' ?>">
                                            <i data-lucide="check" class="w-3 h-3"></i>
                                        </span>
                                    </div>
                                    <div class="min-w-0 text-left w-full">
                                        <div class="font-display font-bold text-sm text-slate-900"><?= htmlspecialchars($the['ten']) ?></div>
                                        <div class="text-[11px] font-semibold text-slate-500 mt-0.5 tabular-nums"><?= htmlspecialchars($the['gio']) ?></div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Ghi chú + gợi ý nhanh -->
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="cc-o-ghi-chu" class="text-xs font-bold text-slate-700">Ghi chú ca làm <span class="font-normal text-slate-400">(không bắt buộc)</span></label>
                        <div class="flex flex-wrap gap-1">
                            <?php foreach (['Trực đúng giờ', 'Trực tăng cường', 'Đổi ca trực'] as $goi_y_gc): ?>
                                <button type="button" onclick="kcDienGhiChuChamCong('<?= htmlspecialchars($goi_y_gc, ENT_QUOTES) ?>')"
                                    class="px-2 py-0.5 rounded-lg bg-dominant-bg hover:bg-secondary-light border border-dominant-border text-[10px] font-semibold text-slate-600 hover:text-secondary transition cursor-pointer">
                                    <?= htmlspecialchars($goi_y_gc) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <input type="text" id="cc-o-ghi-chu" name="ghi_chu" value="<?= htmlspecialchars((string)($cham_cong_hien_tai['note'] ?? '')) ?>"
                        placeholder="Nhập ghi chú thêm nếu cần (VD: Hỗ trợ trực thay ca chiều...)"
                        class="w-full px-4 py-2.5 rounded-2xl border border-dominant-border text-xs sm:text-sm focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/15 transition">
                </div>

                <!-- Thanh nút thao tác -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-dominant-border">
                    <?php if ($chua_cham_cong_hom_nay): ?>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="kcAnTamChamCong5Phut()"
                                class="px-4 py-2.5 rounded-2xl border border-dominant-border bg-white hover:bg-slate-50 text-slate-600 text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5">
                                <i data-lucide="clock-4" class="w-3.5 h-3.5"></i>
                                <span>Ẩn tạm 5 phút</span>
                            </button>
                            <span class="hidden sm:inline text-[11px] text-slate-400">Tự nhắc lại sau 5 phút</span>
                        </div>
                    <?php else: ?>
                        <button type="button" onclick="kcDongCuaSoChamCong()"
                            class="px-4 py-2.5 rounded-2xl border border-dominant-border bg-white hover:bg-slate-50 text-slate-600 text-xs font-bold cursor-pointer transition">
                            Đóng
                        </button>
                    <?php endif; ?>
                    <button type="submit" id="cc-nut-luu"
                        class="px-6 py-2.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white text-xs sm:text-sm font-bold shadow-lg shadow-secondary/20 cursor-pointer transition inline-flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                        <span>Lưu chấm công</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        const CHUA_CHAM_CONG = <?= $chua_cham_cong_hom_nay ? 'true' : 'false' ?>;
        const KHOA_AN_TAM = 'kc_cham_cong_an_den_<?= $ma_nhan_su_cham_cong ?>_<?= date('Y-m-d') ?>';
        const THOI_GIAN_AN_MS = 5 * 60 * 1000;
        let boHenMoLai = null;
        let boDemNguoc = null;
        let boDongHoThuc = null;

        function capNhatDongHoThuc() {
            const el = document.getElementById('cc-dong-ho-thuc');
            if (!el) return;
            const d = new Date();
            el.textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        }

        window.kcCapNhatTrangThaiCa = function () {
            const dsCb = document.querySelectorAll('#form-cham-cong-noi .cc-ca-cb');
            let soDaChon = 0;
            dsCb.forEach((cb) => {
                const dot = cb.closest('label')?.querySelector('.cc-check-dot');
                if (cb.checked) {
                    soDaChon++;
                    if (dot) dot.className = 'cc-check-dot w-5 h-5 rounded-full border-2 flex items-center justify-center transition bg-secondary border-secondary text-white';
                } else {
                    if (dot) dot.className = 'cc-check-dot w-5 h-5 rounded-full border-2 flex items-center justify-center transition border-slate-300 bg-white text-transparent';
                }
            });
            const demEl = document.getElementById('cc-dem-ca-chon');
            if (demEl) {
                demEl.textContent = 'Đã chọn: ' + soDaChon + '/3 ca';
                demEl.className = soDaChon > 0
                    ? 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800'
                    : 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800';
            }
        };

        window.kcChonNhanhCa = function (cheDo) {
            const dsCb = document.querySelectorAll('#form-cham-cong-noi .cc-ca-cb');
            const gioHienTai = new Date().getHours();
            const caHienTai = gioHienTai < 12 ? 'morning' : (gioHienTai < 17 ? 'afternoon' : 'evening');
            dsCb.forEach((cb) => {
                if (cheDo === 'ca_ngay') {
                    cb.checked = true;
                } else if (cheDo === 'hanh_chinh') {
                    cb.checked = (cb.value === 'morning' || cb.value === 'afternoon');
                } else if (cheDo === 'ca_hien_tai') {
                    cb.checked = (cb.value === caHienTai);
                } else {
                    cb.checked = false;
                }
            });
            window.kcCapNhatTrangThaiCa();
        };

        window.kcDienGhiChuChamCong = function (noiDung) {
            const inp = document.getElementById('cc-o-ghi-chu');
            if (!inp) return;
            inp.value = noiDung;
            inp.focus();
        };

        function dinhDangPhutGiay(conLaiMs) {
            const tongGiay = Math.max(0, Math.ceil(conLaiMs / 1000));
            const phut = String(Math.floor(tongGiay / 60)).padStart(2, '0');
            const giay = String(tongGiay % 60).padStart(2, '0');
            return phut + ':' + giay;
        }

        function xoaCacBoDem() {
            if (boHenMoLai) { clearTimeout(boHenMoLai); boHenMoLai = null; }
            if (boDemNguoc) { clearInterval(boDemNguoc); boDemNguoc = null; }
        }

        function batDauDemNguocAnTam(mocMoLai) {
            xoaCacBoDem();
            const nhanEl = document.getElementById('nhan-cham-cong-header');
            const capNhatNhan = () => {
                const conLai = mocMoLai - Date.now();
                if (conLai <= 0) {
                    xoaCacBoDem();
                    if (nhanEl) nhanEl.textContent = 'Chấm công ca làm';
                    localStorage.removeItem(KHOA_AN_TAM);
                    kcMoCuaSoChamCong();
                    return;
                }
                if (nhanEl) nhanEl.textContent = 'Chấm công (' + dinhDangPhutGiay(conLai) + ')';
            };
            capNhatNhan();
            boDemNguoc = setInterval(capNhatNhan, 1000);
            boHenMoLai = setTimeout(() => {
                xoaCacBoDem();
                localStorage.removeItem(KHOA_AN_TAM);
                kcMoCuaSoChamCong();
            }, Math.max(500, mocMoLai - Date.now()));
        }

        window.kcMoCuaSoChamCong = function () {
            const modal = document.getElementById('modal-cham-cong-bat-buoc');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            capNhatDongHoThuc();
            window.kcCapNhatTrangThaiCa();
            if (!boDongHoThuc) {
                boDongHoThuc = setInterval(capNhatDongHoThuc, 15000);
            }
            if (window.refreshLucideIcons) window.refreshLucideIcons();
        };

        window.kcDongCuaSoChamCong = function () {
            if (CHUA_CHAM_CONG) return;
            const modal = document.getElementById('modal-cham-cong-bat-buoc');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        window.kcAnTamChamCong5Phut = function () {
            const modal = document.getElementById('modal-cham-cong-bat-buoc');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            const mocMoLai = Date.now() + THOI_GIAN_AN_MS;
            try { localStorage.setItem(KHOA_AN_TAM, String(mocMoLai)); } catch (_e) {}
            batDauDemNguocAnTam(mocMoLai);
            if (window.showToast) {
                showToast('Đã ẩn tạm 5 phút', 'Cửa sổ chấm công sẽ tự động hiện lại sau 5 phút nếu bạn chưa chấm công.', 'info');
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('form-cham-cong-noi');
            if (form) {
                window.kcCapNhatTrangThaiCa();
                form.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const daChonCa = form.querySelectorAll('input[name="ca_lam[]"]:checked').length;
                    if (daChonCa === 0) {
                        if (window.showToast) showToast('Thiếu ca làm', 'Vui lòng chọn ít nhất 1 ca làm việc hôm nay.', 'warning');
                        return;
                    }
                    const nutLuu = document.getElementById('cc-nut-luu');
                    const noiDungCu = nutLuu ? nutLuu.innerHTML : '';
                    if (nutLuu) { nutLuu.disabled = true; nutLuu.innerHTML = '<span>Đang lưu...</span>'; }
                    try {
                        const res = await kcPost('index.php?page=staff&action=luu_cham_cong', new FormData(form));
                        xoaCacBoDem();
                        try { localStorage.removeItem(KHOA_AN_TAM); } catch (_e) {}
                        if (window.showToast) showToast('Chấm công thành công', res.thong_bao || res.message, 'success');
                        setTimeout(() => location.reload(), 650);
                    } catch (err) {
                        if (nutLuu) { nutLuu.disabled = false; nutLuu.innerHTML = noiDungCu; }
                        if (window.showToast) showToast('Lỗi', err.message, 'error');
                    }
                });
            }

            if (CHUA_CHAM_CONG) {
                let mocMoLai = 0;
                try { mocMoLai = parseInt(localStorage.getItem(KHOA_AN_TAM) || '0', 10); } catch (_e) {}
                if (mocMoLai > Date.now()) {
                    batDauDemNguocAnTam(mocMoLai);
                } else {
                    try { localStorage.removeItem(KHOA_AN_TAM); } catch (_e) {}
                    kcMoCuaSoChamCong();
                }
            }
        });
    })();
    </script>
    <?php endif; ?>
</body>
</html>
