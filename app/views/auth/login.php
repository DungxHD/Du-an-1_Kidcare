<?php
$groupedAccounts = ['admin' => [], 'doctor' => [], 'staff' => []];
foreach ($staffAccounts ?? [] as $st) {
    $r = $st['role'] ?? 'staff';
    if (isset($groupedAccounts[$r])) {
        $groupedAccounts[$r][] = $st;
    }
}
$err = $_GET['err'] ?? '';
$errMsg = trim((string)($_GET['msg'] ?? ''));
$errUser = $_GET['u'] ?? ($_GET['name'] ?? '');
$resetOk = !empty($_GET['reset_ok']);
$reqTab = $_GET['tab'] ?? 'login';
$activeTab = in_array($reqTab, ['login', 'register', 'forgot'], true) ? $reqTab : 'login';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Đăng nhập &amp; Đăng ký — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
        <?php if ($resetOk): ?>
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3">
                <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>
                <div>Đã đặt lại mật khẩu thành công cho SĐT <strong><?= htmlspecialchars($errUser) ?></strong>. Bạn có thể đăng nhập ngay bên dưới.</div>
            </div>
        <?php endif; ?>

        <?php if ($err !== ''): ?>
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                <div>
                    <?php
                    if ($errMsg !== '') {
                        echo htmlspecialchars($errMsg);
                    } else {
                        echo match ($err) {
                            'not_found' => 'Không tìm thấy tài khoản <strong>' . htmlspecialchars($errUser) . '</strong> trong hệ thống.',
                            'wrong_password' => 'Mật khẩu chưa chính xác cho tài khoản <strong>' . htmlspecialchars($errUser) . '</strong>.',
                            'inactive' => 'Tài khoản <strong>' . htmlspecialchars($errUser) . '</strong> đang bị tạm khóa quyền truy cập. Vui lòng liên hệ Lễ tân.',
                            'phone_exists' => 'Số điện thoại này đã được đăng ký tài khoản phụ huynh.',
                            'invalid_phone' => 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0.',
                            'missing_fields' => 'Vui lòng nhập đầy đủ họ tên và số điện thoại.',
                            default => 'Đăng nhập hoặc đăng ký chưa thành công. Vui lòng thử lại.',
                        };
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-12 gap-8 items-start">
            <!-- Left Login/Register/Forgot Card -->
            <div class="lg:col-span-5 bg-white rounded-3xl border border-dominant-border shadow-xl overflow-hidden">
                <div class="flex border-b border-dominant-border bg-dominant-bg/60 text-xs sm:text-sm font-bold">
                    <button type="button" onclick="kcSwitchAuthTab('login')" id="tab-btn-login"
                        class="flex-1 py-4 text-center transition <?= $activeTab === 'login' ? 'bg-white text-secondary border-b-2 border-secondary' : 'text-slate-500 hover:text-secondary' ?>">
                        Đăng nhập
                    </button>
                    <button type="button" onclick="kcSwitchAuthTab('register')" id="tab-btn-register"
                        class="flex-1 py-4 text-center transition <?= $activeTab === 'register' ? 'bg-white text-secondary border-b-2 border-secondary' : 'text-slate-500 hover:text-secondary' ?>">
                        Đăng ký PH
                    </button>
                    <button type="button" onclick="kcSwitchAuthTab('forgot')" id="tab-btn-forgot"
                        class="flex-1 py-4 text-center transition <?= $activeTab === 'forgot' ? 'bg-white text-secondary border-b-2 border-secondary' : 'text-slate-500 hover:text-secondary' ?>">
                        Quên mật khẩu
                    </button>
                </div>

                <!-- Tab Login -->
                <form id="auth-form-login" action="index.php?page=auth&action=login" method="POST" class="p-6 sm:p-7 space-y-4 <?= $activeTab === 'login' ? '' : 'hidden' ?>">
                    <div>
                        <h1 class="font-display font-extrabold text-xl text-secondary">Chào mừng trở lại KidCare</h1>
                        <p class="text-xs text-slate-500 mt-1">Nhập Username nhân sự (VD: <code class="px-1.5 py-0.5 rounded bg-slate-100">admin</code>, <code class="px-1.5 py-0.5 rounded bg-slate-100">maihuong</code>) hoặc SĐT Phụ huynh (<code class="px-1.5 py-0.5 rounded bg-slate-100">0987654001</code>).</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tên đăng nhập / Số điện thoại / Email</label>
                        <input type="text" name="username" required value="<?= htmlspecialchars($errUser) ?>" placeholder="VD: admin, maihuong, lannguyen, 0987654001"
                            class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700">Mật khẩu <span class="text-slate-400 font-normal">(Mặc định: <code>123456</code>)</span></label>
                            <button type="button" onclick="kcSwitchAuthTab('forgot')" class="text-[11px] font-bold text-secondary hover:underline">Quên mật khẩu?</button>
                        </div>
                        <input type="password" name="password" value="123456" placeholder="Nhập mật khẩu"
                            class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm shadow-lg shadow-secondary/20 transition flex items-center justify-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i> Đăng nhập ngay
                    </button>
                </form>

                <!-- Tab Register -->
                <form id="auth-form-register" action="index.php?page=auth&action=register" method="POST" class="p-6 sm:p-7 space-y-4 <?= $activeTab === 'register' ? '' : 'hidden' ?>">
                    <div>
                        <h2 class="font-display font-extrabold text-xl text-secondary">Tạo Tài Khoản Phụ Huynh Mới</h2>
                        <p class="text-xs text-slate-500 mt-1">Lưu trực tiếp vào SQL. SĐT gồm đúng 10 chữ số bắt đầu bằng số 0.</p>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên Phụ huynh *</label>
                            <input type="text" name="full_name" required placeholder="Chị Nguyễn Minh Tú" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại *</label>
                            <input type="tel" name="phone" required pattern="0[0-9]{9}" placeholder="09xxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" placeholder="email@gmail.com" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu *</label>
                            <input type="password" name="password" required minlength="6" value="123456" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2.5">
                        <div class="text-xs font-bold text-secondary">Thông tin bé đầu tiên (không bắt buộc — có thể thêm sau)</div>
                        <div class="grid sm:grid-cols-3 gap-2.5">
                            <input type="text" name="child_name" placeholder="Tên bé (VD: Bé Sóc)" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs">
                            <input type="date" name="child_dob" max="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs">
                            <select name="child_gender" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs font-semibold">
                                <option value="Nam">Nam</option>
                                <option value="Nữ">Nữ</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2">
                        <i data-lucide="user-plus" class="w-4 h-4"></i> Đăng ký &amp; Vào Cổng Phụ huynh
                    </button>
                </form>

                <!-- Tab Forgot Password -->
                <form id="auth-form-forgot" action="index.php?page=auth&action=forgot_password" method="POST" class="p-6 sm:p-7 space-y-4 <?= $activeTab === 'forgot' ? '' : 'hidden' ?>">
                    <div>
                        <h2 class="font-display font-extrabold text-xl text-secondary">Cấp Lại Mật Khẩu Phụ Huynh</h2>
                        <p class="text-xs text-slate-500 mt-1">Nhập SĐT đã đăng ký tài khoản phụ huynh để đặt lại mật khẩu mới.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại đăng ký *</label>
                        <input type="tel" name="phone" required pattern="0[0-9]{9}" placeholder="09xxxxxxxx" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu mới (tối thiểu 6 ký tự) *</label>
                        <input type="password" name="new_password" required minlength="6" placeholder="Nhập mật khẩu mới" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2">
                        <i data-lucide="key-round" class="w-4 h-4"></i> Đặt lại Mật khẩu
                    </button>
                </form>
            </div>

            <!-- Right Live SQL Role Quick-Switch Panel -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-7 border border-dominant-border shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-dominant-border">
                    <div>
                        <h2 class="font-display font-bold text-lg text-secondary">Chọn Nhanh Tài Khoản Thực Tế (Đồng Bộ SQL &amp; RBAC)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Nhấn vào bất kỳ tài khoản nào để kiểm tra phân quyền động do Admin thiết lập.</p>
                    </div>
                </div>

                <?php
                $groupMeta = [
                    'admin' => ['label' => 'Quản trị viên (Admin)', 'badge' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => 'shield-check'],
                    'doctor' => ['label' => 'Đội ngũ Bác sĩ Lâm sàng', 'badge' => 'bg-teal-50 text-teal-700 border-teal-200', 'icon' => 'stethoscope'],
                    'staff' => ['label' => 'Nhân viên Quầy & Quầy Dược FEFO', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200', 'icon' => 'user-check'],
                ];
                foreach ($groupMeta as $rKey => $meta): ?>
                    <div class="space-y-2.5">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <i data-lucide="<?= $meta['icon'] ?>" class="w-4 h-4 text-secondary"></i>
                            <span><?= $meta['label'] ?></span>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <?php foreach ($groupedAccounts[$rKey] as $st):
                                $isOff = ($st['status'] ?? 'active') !== 'active';
                            ?>
                                <a href="index.php?page=auth&action=login&staff_id=<?= (int)$st['id'] ?>"
                                   class="p-3.5 rounded-2xl border transition flex items-center justify-between gap-3 <?= $isOff ? 'bg-slate-50 border-slate-200 opacity-60' : 'bg-dominant-bg/40 border-dominant-border hover:border-secondary hover:bg-white shadow-sm' ?>">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-9 h-9 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($st['avatar']) ?></span>
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($st['full_name']) ?></div>
                                            <div class="text-[11px] text-slate-500 truncate">@<?= htmlspecialchars($st['username']) ?> · <?= htmlspecialchars($st['default_room'] ?: $st['role_label']) ?></div>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 <?= $isOff ? 'bg-red-50 text-red-700 border-red-200' : $meta['badge'] ?>">
                                        <?= $isOff ? 'Đang khóa' : ($st['perm_summary']['active_count'] ?? 0) . ' quyền' ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Parent Accounts -->
                <div class="space-y-2.5 pt-2 border-t border-dominant-border">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <i data-lucide="baby" class="w-4 h-4 text-accent"></i>
                        <span>Tài khoản Phụ huynh &amp; Hồ sơ Bệnh nhi</span>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <?php foreach ($customerAccounts ?? [] as $ca): ?>
                            <a href="index.php?page=auth&action=login&staff_id=<?= (int)$ca['id'] ?>"
                               class="p-3.5 rounded-2xl border border-orange-200 bg-orange-50/60 hover:bg-orange-50 hover:border-accent transition block">
                                <div class="font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($ca['full_name']) ?></div>
                                <div class="text-[11px] text-slate-600 mt-0.5"><?= htmlspecialchars($ca['phone']) ?></div>
                                <div class="text-[10px] font-bold text-accent mt-1"><?= count($ca['children'] ?? []) ?> bé liên kết</div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>

    <script>
    function kcSwitchAuthTab(tab) {
        ['login', 'register', 'forgot'].forEach(t => {
            const active = (t === tab);
            document.getElementById('auth-form-' + t).classList.toggle('hidden', !active);
            document.getElementById('tab-btn-' + t).className = active
                ? 'flex-1 py-4 text-center transition bg-white text-secondary border-b-2 border-secondary'
                : 'flex-1 py-4 text-center transition text-slate-500 hover:text-secondary';
        });
    }
    </script>
</body>
</html>
