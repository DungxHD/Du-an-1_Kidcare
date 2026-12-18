<?php
$cau_hinh_phong_kham = $cau_hinh_phong_kham ?? ClinicService::getSettings();
$thong_bao_tam = $thong_bao_tam ?? null;
$tab_yeu_cau = trim((string)($_GET['tab'] ?? ($thong_bao_tam['tab'] ?? 'dang_nhap')));
$ban_do_tab = [
    'login'         => 'dang_nhap',
    'register'      => 'dang_ky',
    'forgot'        => 'quen_mat_khau',
    'dang_nhap'     => 'dang_nhap',
    'dang_ky'       => 'dang_ky',
    'quen_mat_khau' => 'quen_mat_khau',
];
$tab_dang_mo = $ban_do_tab[$tab_yeu_cau] ?? 'dang_nhap';
$sdt_cu = (string)($thong_bao_tam['so_dien_thoai'] ?? ($_GET['sdt'] ?? $_GET['u'] ?? ''));
$du_lieu_cu = is_array($thong_bao_tam['du_lieu_cu'] ?? null) ? $thong_bao_tam['du_lieu_cu'] : [];
$loi_truong = is_array($thong_bao_tam['loi_theo_truong'] ?? null) ? $thong_bao_tam['loi_theo_truong'] : [];
$tong_dai = (string)($cau_hinh_phong_kham['phone'] ?? '1900 8668');
$lop_vien = static fn(string $truong, string $tab_muc_tieu): string => ($tab_dang_mo === $tab_muc_tieu && !empty($loi_truong[$truong]))
    ? 'border-red-400 bg-red-50/40 focus:border-red-500'
    : 'border-dominant-border focus:border-secondary';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Đăng nhập & Đăng ký — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-lg w-full mx-auto px-4 sm:px-6 py-10 lg:py-14">
        <?php if (is_array($thong_bao_tam) && !empty($thong_bao_tam['noi_dung'])): ?>
            <div class="mb-5 p-4 rounded-2xl border text-sm flex items-start gap-3 <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-red-50 border-red-200 text-red-800' ?>">
                <i data-lucide="<?= !empty($thong_bao_tam['thanh_cong']) ? 'check-circle-2' : 'alert-circle' ?>" class="w-5 h-5 shrink-0 mt-0.5"></i>
                <div class="leading-relaxed"><?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?></div>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-3xl border border-dominant-border shadow-xl overflow-hidden">
            <div class="flex border-b border-dominant-border bg-dominant-bg/60 text-xs sm:text-sm font-bold">
                <button type="button" onclick="kcChuyenTabXacThuc('dang_nhap')" id="tab-btn-dang_nhap"
                    class="flex-1 py-4 text-center transition cursor-pointer <?= $tab_dang_mo === 'dang_nhap' ? 'bg-white text-secondary border-b-2 border-secondary' : 'text-slate-500 hover:text-secondary' ?>">
                    Đăng nhập
                </button>
                <button type="button" onclick="kcChuyenTabXacThuc('dang_ky')" id="tab-btn-dang_ky"
                    class="flex-1 py-4 text-center transition cursor-pointer <?= $tab_dang_mo === 'dang_ky' ? 'bg-white text-secondary border-b-2 border-secondary' : 'text-slate-500 hover:text-secondary' ?>">
                    Đăng ký
                </button>
                <button type="button" onclick="kcChuyenTabXacThuc('quen_mat_khau')" id="tab-btn-quen_mat_khau"
                    class="flex-1 py-4 text-center transition cursor-pointer <?= $tab_dang_mo === 'quen_mat_khau' ? 'bg-white text-secondary border-b-2 border-secondary' : 'text-slate-500 hover:text-secondary' ?>">
                    Quên mật khẩu
                </button>
            </div>

            <form id="auth-form-dang_nhap" action="index.php?page=auth&action=dang_nhap" method="POST"
                class="p-6 sm:p-8 space-y-4 <?= $tab_dang_mo === 'dang_nhap' ? '' : 'hidden' ?>">
                <?= csrf_field() ?>
                <div>
                    <h1 class="font-display font-extrabold text-xl text-secondary">Đăng Nhập KidCare</h1>
                    <p class="text-xs text-slate-500 mt-1">Đăng nhập bằng số điện thoại và mật khẩu của bạn.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Số điện thoại *</label>
                    <input type="text" name="so_dien_thoai" required autocomplete="username"
                        value="<?= htmlspecialchars($sdt_cu) ?>"
                        placeholder="Nhập số điện thoại"
                        class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700">Mật khẩu *</label>
                        <button type="button" onclick="kcChuyenTabXacThuc('quen_mat_khau')" class="text-[11px] font-bold text-secondary hover:underline cursor-pointer">Quên mật khẩu?</button>
                    </div>
                    <input type="password" name="mat_khau" required autocomplete="current-password"
                        placeholder="Nhập mật khẩu của bạn"
                        class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                </div>
                <button type="submit" class="w-full py-3.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm shadow-lg shadow-secondary/20 transition flex items-center justify-center gap-2 cursor-pointer">
                    <i data-lucide="log-in" class="w-4 h-4"></i> Đăng nhập
                </button>
                <p class="text-center text-xs text-slate-500 pt-1">
                    Chưa có tài khoản phụ huynh?
                    <button type="button" onclick="kcChuyenTabXacThuc('dang_ky')" class="font-bold text-accent hover:underline cursor-pointer">Đăng ký ngay</button>
                </p>
            </form>

            <form id="auth-form-dang_ky" action="index.php?page=auth&action=dang_ky" method="POST"
                class="p-6 sm:p-8 space-y-4 <?= $tab_dang_mo === 'dang_ky' ? '' : 'hidden' ?>">
                <?= csrf_field() ?>
                <div>
                    <h2 class="font-display font-extrabold text-xl text-secondary">Đăng Ký Tài Khoản Phụ Huynh</h2>
                    <p class="text-xs text-slate-500 mt-1">Tạo tài khoản phụ huynh để đặt lịch khám và theo dõi hồ sơ cho bé.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ tên phụ huynh *</label>
                    <input type="text" name="ho_va_ten" required placeholder="Nhập họ và tên"
                        value="<?= $tab_dang_mo === 'dang_ky' ? htmlspecialchars((string)($du_lieu_cu['ho_va_ten'] ?? '')) : '' ?>"
                        class="w-full px-4 py-3 rounded-xl border text-sm focus:outline-none <?= $lop_vien('ho_va_ten', 'dang_ky') ?>">
                    <?php if ($tab_dang_mo === 'dang_ky' && !empty($loi_truong['ho_va_ten'])): ?>
                        <p class="text-[11px] text-red-600 mt-1"><?= htmlspecialchars((string)$loi_truong['ho_va_ten']) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Số điện thoại (10 số) *</label>
                    <input type="tel" name="so_dien_thoai" required pattern="0[0-9]{9}"
                        value="<?= $tab_dang_mo === 'dang_ky' ? htmlspecialchars($sdt_cu) : '' ?>"
                        placeholder="Nhập số điện thoại (10 số)"
                        class="w-full px-4 py-3 rounded-xl border text-sm focus:outline-none <?= $lop_vien('so_dien_thoai', 'dang_ky') ?>">
                    <?php if ($tab_dang_mo === 'dang_ky' && !empty($loi_truong['so_dien_thoai'])): ?>
                        <p class="text-[11px] text-red-600 mt-1"><?= htmlspecialchars((string)$loi_truong['so_dien_thoai']) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Mật khẩu (6–64 ký tự) *</label>
                    <input type="password" name="mat_khau" required minlength="6" autocomplete="new-password"
                        placeholder="Nhập mật khẩu"
                        class="w-full px-4 py-3 rounded-xl border text-sm focus:outline-none <?= $lop_vien('mat_khau', 'dang_ky') ?>">
                    <?php if ($tab_dang_mo === 'dang_ky' && !empty($loi_truong['mat_khau'])): ?>
                        <p class="text-[11px] text-red-600 mt-1"><?= htmlspecialchars((string)$loi_truong['mat_khau']) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nhập lại mật khẩu *</label>
                    <input type="password" name="nhap_lai_mat_khau" required minlength="6" autocomplete="new-password"
                        placeholder="Nhập lại mật khẩu"
                        class="w-full px-4 py-3 rounded-xl border text-sm focus:outline-none <?= $lop_vien('mat_khau', 'dang_ky') ?>">
                </div>
                <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Tạo tài khoản
                </button>
                <p class="text-center text-xs text-slate-500 pt-1">
                    Đã có tài khoản?
                    <button type="button" onclick="kcChuyenTabXacThuc('dang_nhap')" class="font-bold text-secondary hover:underline cursor-pointer">Quay lại Đăng nhập</button>
                </p>
            </form>

            <form id="auth-form-quen_mat_khau" action="index.php?page=auth&action=quen_mat_khau" method="POST"
                class="p-6 sm:p-8 space-y-4 <?= $tab_dang_mo === 'quen_mat_khau' ? '' : 'hidden' ?>">
                <?= csrf_field() ?>
                <div>
                    <h2 class="font-display font-extrabold text-xl text-secondary">Đặt Lại Mật Khẩu</h2>
                    <p class="text-xs text-slate-500 mt-1">Nhập thông tin cá nhân đã cập nhật trong hồ sơ để xác minh và đặt lại mật khẩu mới.</p>
                </div>
                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại *</label>
                        <input type="tel" name="so_dien_thoai" required pattern="0[0-9]{9}"
                            value="<?= $tab_dang_mo === 'quen_mat_khau' ? htmlspecialchars($sdt_cu) : '' ?>"
                            placeholder="09xxxxxxxx"
                            class="w-full px-3.5 py-2.5 rounded-xl border text-sm focus:outline-none <?= $lop_vien('so_dien_thoai', 'quen_mat_khau') ?>">
                        <?php if ($tab_dang_mo === 'quen_mat_khau' && !empty($loi_truong['so_dien_thoai'])): ?>
                            <p class="text-[11px] text-red-600 mt-1"><?= htmlspecialchars((string)$loi_truong['so_dien_thoai']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên phụ huynh *</label>
                        <input type="text" name="ho_va_ten" required placeholder="Đúng như trong hồ sơ"
                            value="<?= $tab_dang_mo === 'quen_mat_khau' ? htmlspecialchars((string)($du_lieu_cu['ho_va_ten'] ?? '')) : '' ?>"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ngày sinh *</label>
                        <input type="date" name="ngay_sinh" required max="<?= date('Y-m-d') ?>"
                            value="<?= $tab_dang_mo === 'quen_mat_khau' ? htmlspecialchars((string)($du_lieu_cu['ngay_sinh'] ?? '')) : '' ?>"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Số căn cước (12 số) *</label>
                        <input type="text" name="so_cccd" required pattern="[0-9]{12}" maxlength="12" placeholder="12 chữ số CCCD"
                            value="<?= $tab_dang_mo === 'quen_mat_khau' ? htmlspecialchars((string)($du_lieu_cu['so_cccd'] ?? '')) : '' ?>"
                            class="w-full px-3.5 py-2.5 rounded-xl border text-sm focus:outline-none <?= $lop_vien('so_cccd', 'quen_mat_khau') ?>">
                        <?php if ($tab_dang_mo === 'quen_mat_khau' && !empty($loi_truong['so_cccd'])): ?>
                            <p class="text-[11px] text-red-600 mt-1"><?= htmlspecialchars((string)$loi_truong['so_cccd']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3.5 pt-1 border-t border-dominant-border">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu mới (6–64 ký tự) *</label>
                        <input type="password" name="mat_khau_moi" required minlength="6" autocomplete="new-password"
                            placeholder="Nhập mật khẩu mới"
                            class="w-full px-3.5 py-2.5 rounded-xl border text-sm focus:outline-none <?= $lop_vien('mat_khau_moi', 'quen_mat_khau') ?>">
                        <?php if ($tab_dang_mo === 'quen_mat_khau' && !empty($loi_truong['mat_khau_moi'])): ?>
                            <p class="text-[11px] text-red-600 mt-1"><?= htmlspecialchars((string)$loi_truong['mat_khau_moi']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nhập lại mật khẩu mới *</label>
                        <input type="password" name="nhap_lai_mat_khau_moi" required minlength="6" autocomplete="new-password"
                            placeholder="Nhập lại mật khẩu mới"
                            class="w-full px-3.5 py-2.5 rounded-xl border text-sm focus:outline-none <?= $lop_vien('mat_khau_moi', 'quen_mat_khau') ?>">
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-teal-50 border border-teal-200 text-[11px] text-teal-900 leading-relaxed">
                    <strong>Lưu ý:</strong> Nếu tài khoản mới tạo chưa cập nhật Ngày sinh hoặc Số căn cước, vui lòng liên hệ trực tiếp quầy Lễ tân hoặc gọi tổng đài <strong><?= htmlspecialchars($tong_dai) ?></strong> để được hỗ trợ xác minh.
                </div>
                <button type="submit" class="w-full py-3.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                    <i data-lucide="key-round" class="w-4 h-4"></i> Xác minh &amp; Đặt lại mật khẩu
                </button>
            </form>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>

    <script>
    function kcChuyenTabXacThuc(tenTab) {
        ['dang_nhap', 'dang_ky', 'quen_mat_khau'].forEach((t) => {
            const dangChon = (t === tenTab);
            document.getElementById('auth-form-' + t)?.classList.toggle('hidden', !dangChon);
            const nut = document.getElementById('tab-btn-' + t);
            if (nut) {
                nut.className = dangChon
                    ? 'flex-1 py-4 text-center transition cursor-pointer bg-white text-secondary border-b-2 border-secondary'
                    : 'flex-1 py-4 text-center transition cursor-pointer text-slate-500 hover:text-secondary';
            }
        });
    }
    document.addEventListener('DOMContentLoaded', () => {
        const regForm = document.getElementById('auth-form-dang_ky');
        regForm?.addEventListener('submit', (e) => {
            const mk1 = regForm.querySelector('input[name="mat_khau"]')?.value || '';
            const mk2 = regForm.querySelector('input[name="nhap_lai_mat_khau"]')?.value || '';
            if (mk1.length < 6 || mk1.length > 64) {
                e.preventDefault();
                if (window.showToast) showToast('Độ dài mật khẩu không hợp lệ', 'Mật khẩu phải từ 6 đến 64 ký tự (hiện tại: ' + mk1.length + ' ký tự).', 'warning');
                return;
            }
            if (mk1 !== mk2) {
                e.preventDefault();
                if (window.showToast) showToast('Mật khẩu chưa khớp', 'Mật khẩu và Nhập lại mật khẩu phải giống nhau.', 'warning');
                return;
            }
            const btn = regForm.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.textContent = 'Đang tạo tài khoản...'; }
        });
        const forgotForm = document.getElementById('auth-form-quen_mat_khau');
        forgotForm?.addEventListener('submit', (e) => {
            const mk1 = forgotForm.querySelector('input[name="mat_khau_moi"]')?.value || '';
            const mk2 = forgotForm.querySelector('input[name="nhap_lai_mat_khau_moi"]')?.value || '';
            if (mk1.length < 6 || mk1.length > 64) {
                e.preventDefault();
                if (window.showToast) showToast('Độ dài mật khẩu không hợp lệ', 'Mật khẩu mới phải từ 6 đến 64 ký tự (hiện tại: ' + mk1.length + ' ký tự).', 'warning');
                return;
            }
            if (mk1 !== mk2) {
                e.preventDefault();
                if (window.showToast) showToast('Mật khẩu chưa khớp', 'Mật khẩu mới và Nhập lại mật khẩu mới phải giống nhau.', 'warning');
                return;
            }
            const btn = forgotForm.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.textContent = 'Đang xác minh...'; }
        });
        const loginForm = document.getElementById('auth-form-dang_nhap');
        loginForm?.addEventListener('submit', () => {
            const btn = loginForm.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.textContent = 'Đang đăng nhập...'; }
        });
    });
    </script>
</body>
</html>
