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
$reqTab = $_GET['tab'] ?? 'login';
$activeTab = in_array($reqTab, ['login', 'register', 'forgot'], true) ? $reqTab : 'login';
$hotline = $settings['phone'] ?? '1900 8668';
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
        <?php if ($err !== ''): ?>
            <div class="mb-6 p-4 rounded-2xl <?= $err === 'phone_exists' ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-red-50 border border-red-200 text-red-800' ?> text-sm flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                <div>
                    <?php
                    if ($errMsg !== '') {
                        echo htmlspecialchars($errMsg);
                    } else {
                        echo match ($err) {
                            'login_required' => 'Vui lòng đăng nhập tài khoản phù hợp để tiếp tục truy cập khu vực này.',
                            'wrong_credentials' => 'Thông tin tài khoản hoặc mật khẩu chưa chính xác.',
                            'locked_temp' => 'Bạn đã nhập sai quá 5 lần liên tiếp. Vui lòng thử lại sau 5 phút.',
                            'inactive' => 'Tài khoản hiện đang bị tạm khóa. Vui lòng liên hệ Lễ tân hoặc Quản trị viên.',
                            'phone_exists' => 'Số điện thoại này đã có tài khoản Phụ huynh. Vui lòng đăng nhập ngay bên dưới.',
                            'invalid_phone' => 'Số điện thoại không hợp lệ. Vui lòng nhập đúng 10 số di động Việt Nam (VD: 0909123456).',
                            'csrf' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
                            default => 'Thao tác chưa thành công. Vui lòng kiểm tra lại thông tin.',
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

                <!-- Tab Login (Form KH-03) -->
                <form id="auth-form-login" action="index.php?page=auth&action=login" method="POST" class="p-6 sm:p-7 space-y-4 <?= $activeTab === 'login' ? '' : 'hidden' ?>">
                    <?= csrf_field() ?>
                    <div>
                        <h1 class="font-display font-extrabold text-xl text-secondary">Chào mừng trở lại KidCare</h1>
                        <p class="text-xs text-slate-500 mt-1">Đăng nhập bằng SĐT (hỗ trợ cả <code class="px-1 py-0.5 rounded bg-slate-100">09...</code> và <code class="px-1 py-0.5 rounded bg-slate-100">+84...</code>), Tên đăng nhập hoặc Email.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Số điện thoại / Tên đăng nhập / Email *</label>
                        <input type="text" id="kc-login-username" name="username" required autocomplete="username" value="<?= htmlspecialchars($errUser) ?>" placeholder="VD: 0987654001, admin, maihuong, lannguyen"
                            class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700">Mật khẩu *</label>
                            <button type="button" onclick="kcSwitchAuthTab('forgot')" class="text-[11px] font-bold text-secondary hover:underline">Quên mật khẩu?</button>
                        </div>
                        <input type="password" id="kc-login-password" name="password" required autocomplete="current-password" placeholder="Nhập mật khẩu của bạn"
                            class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm shadow-lg shadow-secondary/20 transition flex items-center justify-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i> Đăng nhập ngay
                    </button>
                    <p class="text-center text-xs text-slate-500">
                        Chưa có tài khoản Phụ huynh?
                        <button type="button" onclick="kcSwitchAuthTab('register')" class="font-bold text-secondary hover:underline">Đăng ký ngay</button>
                    </p>
                </form>

                <!-- Tab Register (Form KH-01) -->
                <form id="auth-form-register" action="index.php?page=auth&action=register" method="POST" class="p-6 sm:p-7 space-y-4 <?= $activeTab === 'register' ? '' : 'hidden' ?>">
                    <?= csrf_field() ?>
                    <div>
                        <h2 class="font-display font-extrabold text-xl text-secondary">Tạo Tài Khoản Phụ Huynh Mới</h2>
                        <p class="text-xs text-slate-500 mt-1">SĐT 10 số di động VN (tự chuẩn hóa +84 về 0). Mật khẩu 6–64 ký tự, mã hóa 1 chiều Bcrypt.</p>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên Phụ huynh *</label>
                            <input type="text" name="full_name" required placeholder="Chị Nguyễn Minh Tú" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại *</label>
                            <input type="tel" name="phone" required placeholder="09xxxxxxxx hoặc +849..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ngày sinh Phụ huynh</label>
                            <input type="date" name="dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Giới tính</label>
                            <select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                                <option value="Nữ">Nữ</option>
                                <option value="Nam">Nam</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email (Tùy chọn)</label>
                        <input type="email" name="email" placeholder="email@gmail.com" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu (6–64 ký tự) *</label>
                            <input type="password" name="password" required minlength="6" maxlength="64" autocomplete="new-password" placeholder="Nhập mật khẩu" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nhập lại mật khẩu *</label>
                            <input type="password" name="confirm_password" required minlength="6" maxlength="64" autocomplete="new-password" placeholder="Nhập lại mật khẩu" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2.5">
                        <div class="text-xs font-bold text-secondary">Thông tin bé ban đầu (Tùy chọn — có thể thêm sau)</div>
                        <div class="grid sm:grid-cols-3 gap-2.5">
                            <input type="text" name="child_name" placeholder="Họ tên bé" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs">
                            <input type="date" name="child_dob" max="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs">
                            <select name="child_gender" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs font-semibold">
                                <option value="Nam">Nam</option>
                                <option value="Nữ">Nữ</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-emerald-500/20 transition flex items-center justify-center gap-2">
                            <i data-lucide="user-plus" class="w-4 h-4"></i> Đăng ký
                        </button>
                        <button type="button" onclick="kcSwitchAuthTab('login')" class="px-4 py-3.5 rounded-2xl border border-dominant-border bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                            Chuyển sang Đăng nhập
                        </button>
                    </div>
                </form>

                <!-- Tab Forgot Password (An toàn — không cho đổi mật khẩu tự do không xác minh) -->
                <div id="auth-form-forgot" class="p-6 sm:p-7 space-y-4 <?= $activeTab === 'forgot' ? '' : 'hidden' ?>">
                    <div>
                        <h2 class="font-display font-extrabold text-xl text-secondary">Hỗ Trợ Cấp Lại Mật Khẩu</h2>
                        <p class="text-xs text-slate-500 mt-1">Để bảo mật hồ sơ bệnh án trẻ em, hệ thống yêu cầu xác minh danh tính trước khi đặt lại mật khẩu.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200 text-xs text-teal-900 space-y-2 leading-relaxed">
                        <div class="font-bold flex items-center gap-1.5"><i data-lucide="shield-check" class="w-4 h-4 text-secondary"></i> Quy trình cấp lại mật khẩu an toàn:</div>
                        <p>1. Gọi Hotline phòng khám <strong><?= htmlspecialchars($hotline) ?></strong> bằng đúng số điện thoại đã đăng ký.</p>
                        <p>2. Hoặc xuất trình SĐT đăng ký &amp; tên bé trực tiếp tại <strong>Quầy Lễ tân KidCare</strong>.</p>
                        <p>3. Nhân sự phòng khám xác minh thông tin và cấp lại mật khẩu tạm để bạn đăng nhập và tự đổi mật khẩu mới.</p>
                    </div>
                    <button type="button" onclick="kcSwitchAuthTab('login')" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition">
                        Quay lại Đăng nhập
                    </button>
                </div>
            </div>

            <!-- Right Reference Panel (CHỈ điền hỗ trợ test, KHÔNG đăng nhập tắt không mật khẩu) -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-7 border border-dominant-border shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-dominant-border">
                    <div>
                        <h2 class="font-display font-bold text-lg text-secondary">Danh sách Tài khoản Mẫu (Hỗ trợ kiểm thử)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Nhấn vào một thẻ để tự điền <strong>Username / SĐT</strong> vào khung Đăng nhập (mật khẩu mặc định tài khoản mẫu: <code class="px-1.5 py-0.5 rounded bg-slate-100 font-bold">123456</code>), sau đó nhập mật khẩu và bấm <strong>Đăng nhập ngay</strong>.</p>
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
                                $uIdent = (string)($st['username'] ?: $st['phone']);
                            ?>
                                <button type="button" onclick='kcFillLoginIdent(<?= json_attr($uIdent) ?>)'
                                   class="text-left p-3.5 rounded-2xl border transition flex items-center justify-between gap-3 <?= $isOff ? 'bg-slate-50 border-slate-200 opacity-60' : 'bg-dominant-bg/40 border-dominant-border hover:border-secondary hover:bg-white shadow-sm' ?>">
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
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Parent Accounts -->
                <div class="space-y-2.5 pt-2 border-t border-dominant-border">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <i data-lucide="baby" class="w-4 h-4 text-accent"></i>
                        <span>Tài khoản Phụ huynh mẫu</span>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <?php foreach ($customerAccounts ?? [] as $ca): ?>
                            <button type="button" onclick='kcFillLoginIdent(<?= json_attr((string)$ca['phone']) ?>)'
                               class="text-left p-3.5 rounded-2xl border border-orange-200 bg-orange-50/60 hover:bg-orange-50 hover:border-accent transition block">
                                <div class="font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($ca['full_name']) ?></div>
                                <div class="text-[11px] text-slate-600 mt-0.5"><?= htmlspecialchars($ca['phone']) ?></div>
                                <div class="text-[10px] font-bold text-accent mt-1"><?= count($ca['children'] ?? []) ?> bé liên kết</div>
                            </button>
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
    function kcFillLoginIdent(ident) {
        kcSwitchAuthTab('login');
        const uEl = document.getElementById('kc-login-username');
        const pEl = document.getElementById('kc-login-password');
        if (uEl) {
            uEl.value = ident;
        }
        if (pEl) {
            pEl.focus();
        }
    }
    </script>
</body>
</html>
