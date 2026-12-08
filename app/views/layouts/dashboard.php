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
$roleFilterCur = $_GET['role'] ?? '';
$tabCur = $_GET['tab'] ?? '';

$portalRoleLabel = match ($role ?? 'staff') {
    'admin' => 'Cổng Quản Trị Admin',
    'doctor' => 'Cổng Bác Sĩ Lâm Sàng',
    'customer' => 'Cổng Phụ Huynh',
    default => 'Cổng Nhân Viên & Quầy Dược',
};

$pidCur = (int)($_GET['patient_id'] ?? 1);
$adminGroups = [
    ['label' => 'Điều hành & Lịch khám (Admin)', 'items' => [
        ['url' => 'index.php?page=admin&action=dashboard', 'portal' => 'admin', 'key' => 'dashboard', 'perm' => 'adm_dashboard', 'icon' => 'layout-dashboard', 'text' => 'Tổng quan'],
        ['url' => 'index.php?page=admin&action=schedules', 'portal' => 'admin', 'key' => 'schedules', 'perm' => 'adm_dashboard', 'icon' => 'calendar-days', 'text' => 'Quản lý Lịch khám'],
        ['url' => 'index.php?page=admin&action=invoices', 'portal' => 'admin', 'key' => 'invoices', 'perm' => 'adm_dashboard', 'icon' => 'receipt', 'text' => 'Quản lý Hóa đơn', 'badge' => $pendingBillingCount],
    ]],
    ['label' => 'Nhân sự & Bệnh nhi (Admin)', 'items' => [
        ['url' => 'index.php?page=admin&action=staff&tab=list', 'portal' => 'admin', 'key' => 'staff_list', 'perm' => 'adm_staff', 'icon' => 'users', 'text' => 'Quản lý Nhân viên'],
        ['url' => 'index.php?page=admin&action=customers', 'portal' => 'admin', 'key' => 'customers', 'perm' => 'adm_customers', 'icon' => 'baby', 'text' => 'Quản lý Bệnh nhi'],
    ]],
    ['label' => 'Thuốc, Dịch vụ & Vật tư (Admin)', 'items' => [
        ['url' => 'index.php?page=admin&action=pharmacy', 'portal' => 'admin', 'key' => 'pharmacy', 'perm' => 'adm_pharmacy', 'icon' => 'pill', 'text' => 'Quản lý Thuốc', 'badge' => $medAlertsCount],
        ['url' => 'index.php?page=admin&action=services', 'portal' => 'admin', 'key' => 'services', 'perm' => 'adm_services', 'icon' => 'flask-conical', 'text' => 'Quản lý Dịch vụ & Vật tư'],
        ['url' => 'index.php?page=admin&action=supplies', 'portal' => 'admin', 'key' => 'supplies', 'perm' => 'adm_supplies', 'icon' => 'package', 'text' => 'Kho Vật tư Y tế'],
    ]],
    ['label' => 'Hệ thống & Giám sát (Admin)', 'items' => [
        ['url' => 'index.php?page=admin&action=rbac', 'portal' => 'admin', 'key' => 'rbac', 'perm' => 'adm_settings', 'icon' => 'shield-check', 'text' => 'Phân quyền Hệ thống'],
        ['url' => 'index.php?page=admin&action=feedback', 'portal' => 'admin', 'key' => 'feedback', 'perm' => 'adm_feedback', 'icon' => 'message-square-warning', 'text' => 'Phản hồi & Duyệt hủy', 'badge' => $pendingFeedbackBadge],
        ['url' => 'index.php?page=admin&action=settings', 'portal' => 'admin', 'key' => 'settings', 'perm' => 'adm_settings', 'icon' => 'settings', 'text' => 'Cấu hình Hệ thống'],
    ]],
];
$doctorGroups = [
    ['label' => 'Phiên Khám Bệnh Nhi (Bác sĩ)', 'items' => [
        ['url' => 'index.php?page=doctor&action=dashboard', 'portal' => 'doctor', 'key' => 'dashboard', 'perm' => 'doc_queue', 'icon' => 'clipboard-list', 'text' => 'Danh sách Ca khám', 'badge' => $pendingQueueCount],
        ['url' => 'index.php?page=doctor&action=patientInfo&patient_id=' . $pidCur, 'portal' => 'doctor', 'key' => 'patientinfo', 'perm' => 'doc_patient_info', 'icon' => 'user-round', 'text' => 'Bước 1: Hồ sơ Bệnh nhi'],
        ['url' => 'index.php?page=doctor&action=examinationRecord&patient_id=' . $pidCur, 'portal' => 'doctor', 'key' => 'examinationrecord', 'perm' => 'doc_exam', 'icon' => 'activity', 'text' => 'Bước 2: Khám & Chỉ định CLS'],
        ['url' => 'index.php?page=doctor&action=prescription&patient_id=' . $pidCur, 'portal' => 'doctor', 'key' => 'prescription', 'perm' => 'doc_prescribe', 'icon' => 'file-pen-line', 'text' => 'Bước 3: Kê đơn Smart Dosing'],
        ['url' => 'index.php?page=doctor&action=clsQueue', 'portal' => 'doctor', 'key' => 'clsqueue', 'perm' => 'doc_exam', 'icon' => 'microscope', 'text' => 'Phòng CLS & Thủ thuật', 'badge' => count(ClinicService::getExternalClsQueue())],
    ]],
];
$staffGroups = [
    ['label' => 'Quầy Tiếp Đón & Điều Phối', 'items' => [
        ['url' => 'index.php?page=staff&action=dashboard', 'portal' => 'staff', 'key' => 'dashboard', 'perm' => 'stf_dashboard', 'icon' => 'layout-dashboard', 'text' => 'Dashboard Quầy'],
        ['url' => 'index.php?page=staff&action=reception', 'portal' => 'staff', 'key' => 'reception', 'perm' => 'stf_reception', 'icon' => 'user-plus', 'text' => 'Tiếp nhận & Hàng đợi', 'badge' => $pendingQueueCount],
        ['url' => 'index.php?page=staff&action=scheduling', 'portal' => 'staff', 'key' => 'scheduling', 'perm' => 'stf_scheduling', 'icon' => 'door-open', 'text' => 'Phân ca Buồng khám'],
        ['url' => 'index.php?page=staff&action=appointments', 'portal' => 'staff', 'key' => 'appointments', 'perm' => 'stf_appointments', 'icon' => 'calendar-days', 'text' => 'Quản lý Lịch hẹn'],
        ['url' => 'index.php?page=staff&action=billing', 'portal' => 'staff', 'key' => 'billing', 'perm' => 'stf_cashier', 'icon' => 'receipt', 'text' => 'Quản lý Hóa đơn', 'badge' => $pendingBillingCount],
    ]],
    ['label' => 'Kho Dược', 'items' => [
        ['url' => 'index.php?page=staff&action=pharmacy', 'portal' => 'staff', 'key' => 'pharmacy', 'perm' => 'stf_dispense', 'icon' => 'pill', 'text' => 'Quản lý Thuốc', 'badge' => $medAlertsCount],
        ['url' => 'index.php?page=staff&action=dispensing', 'portal' => 'staff', 'key' => 'dispensing', 'perm' => 'stf_dispense', 'icon' => 'pills', 'text' => 'Quầy Dược FEFO'],
    ]],
];
$menuGroups = match ($role ?? 'staff') {
    'admin' => array_merge($adminGroups, $staffGroups, $doctorGroups),
    'doctor' => array_merge($doctorGroups, $staffGroups, $adminGroups),
    default => array_merge($staffGroups, $doctorGroups, $adminGroups),
};

$isMenuActive = function (array $item) use ($currentAct, $currentPage, $roleFilterCur, $tabCur, $role): bool {
    $k = $item['key'];
    $portal = $item['portal'] ?? ($role ?? 'staff');
    if (strtolower((string)$currentPage) !== strtolower($portal)) {
        return false;
    }
    if ($portal === 'admin' && $currentAct === 'staff') {
        if ($tabCur === 'shifts') return $k === 'staff_shifts';
        if ($roleFilterCur === 'doctor') return $k === 'staff_doctor';
        return $k === 'staff_list';
    }
    return strtolower($currentAct) === strtolower($k);
};

$innerViewPath = !empty($contentView)
    ? VIEW_PATH . '/' . $contentView . '.php'
    : VIEW_PATH . '/' . ($role ?? 'staff') . '/' . ($currentView ?? 'dashboard') . '.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'KidCare Dashboard') ?> — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex">
    <!-- Sidebar Backdrop (Mobile) -->
    <div id="kc-sidebar-backdrop" onclick="toggleSidebar()" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 lg:hidden"></div>

    <!-- Left Navigation Sidebar (Fixed/Static 275px) -->
    <aside id="kc-sidebar" class="fixed top-0 left-0 z-50 w-[275px] h-screen bg-secondary text-white flex flex-col shrink-0 transition-transform duration-200 -translate-x-full lg:translate-x-0 shadow-2xl lg:shadow-none">
        <!-- Brand Logo -->
        <div class="p-5 border-b border-white/10 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-3">
                <div class="w-10 h-10 bg-accent rounded-2xl flex items-center justify-center text-white shadow-lg shadow-emerald-500/30">
                    <i data-lucide="heart-pulse" class="w-5 h-5"></i>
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
                $visibleItems = array_values(array_filter($grp['items'], fn($it) => empty($it['perm']) || ClinicService::hasPermission($it['perm'])));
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
                    <i data-lucide="globe" class="w-4 h-4"></i> Trang chủ Cộng đồng
                </a>
                <a href="index.php?page=auth&action=login" class="flex items-center gap-3 px-3.5 py-2 rounded-2xl text-xs font-medium text-sky-200 hover:bg-white/10 hover:text-white transition">
                    <i data-lucide="arrow-left-right" class="w-4 h-4"></i> Đổi Tài khoản / Vai trò
                </a>
            </div>
        </nav>

        <!-- Actor Footer Card -->
        <div class="p-4 border-t border-white/10 bg-secondary-dark/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center font-bold text-sm">
                    <?= htmlspecialchars($actor['avatar'] ?? 'KC') ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-white truncate"><?= htmlspecialchars($actor['full_name'] ?? 'Nhân sự KidCare') ?></div>
                    <div class="text-[11px] text-sky-200 truncate"><?= htmlspecialchars($actor['role_label'] ?? '') ?></div>
                </div>
                <a href="index.php?page=auth&action=logout" title="Đăng xuất" class="p-2 rounded-xl hover:bg-red-500/20 text-sky-200 hover:text-red-200 transition">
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
                    <span>Đang xem hệ thống dưới góc nhìn tài khoản: <strong><?= htmlspecialchars($actor['full_name'] ?? '') ?></strong> (Chế độ Kiểm tra phân quyền Admin)</span>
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
                    <h1 class="font-display font-bold text-base sm:text-lg text-slate-900 truncate"><?= htmlspecialchars($pageTitle ?? 'KidCare') ?></h1>
                    <div class="text-[11px] text-slate-500 hidden sm:block">Phòng khám Chuyên khoa Nhi KidCare · Dữ liệu SQL đồng bộ realtime</div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <div class="hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-secondary-light text-secondary text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>DB: <?= Database::isMysql() ? 'MySQL 8.0 PDO' : 'SQLite PDO Quan hệ' ?></span>
                </div>
                <a href="index.php?page=auth&action=login" class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold text-slate-700 hover:border-secondary hover:text-secondary transition hidden sm:flex items-center gap-1.5">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i> Chuyển tài khoản
                </a>
            </div>
        </header>

        <!-- Page Content Canvas -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
            <?php
            if (file_exists($innerViewPath)) {
                include $innerViewPath;
            } else {
                echo '<div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-slate-500">Không tìm thấy màn hình: ' . htmlspecialchars($innerViewPath) . '</div>';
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
</body>
</html>
