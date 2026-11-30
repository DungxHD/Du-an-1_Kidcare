<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title>Tài khoản Phụ huynh — KiddieCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-3xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-6">
            <div class="flex items-center gap-4 pb-5 border-b border-dominant-border">
                <div class="w-14 h-14 rounded-2xl bg-secondary text-white font-display font-extrabold text-xl flex items-center justify-center">
                    <?= htmlspecialchars($parent['avatar'] ?? 'PH') ?>
                </div>
                <div>
                    <h1 class="font-display font-extrabold text-xl text-secondary"><?= htmlspecialchars($parent['name'] ?? '') ?></h1>
                    <div class="text-xs text-slate-500 mt-0.5">Số điện thoại tra cứu chính: <strong class="text-slate-800"><?= htmlspecialchars($parent['phone'] ?? '') ?></strong></div>
                </div>
            </div>

            <form id="form-update-account" class="space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ và Tên</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($parent['name'] ?? '') ?>" required class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Giới tính</label>
                        <select name="gender" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                            <option value="Nữ" <?= ($parent['gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                            <option value="Nam" <?= ($parent['gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Email nhận kết quả &amp; hóa đơn</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($parent['email'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Địa chỉ liên hệ</label>
                    <input type="text" name="address" value="<?= htmlspecialchars($parent['address'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                </div>
                <button type="submit" class="px-6 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition">
                    Lưu Cập Nhật Tài Khoản
                </button>
            </form>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    document.getElementById('form-update-account')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=update_account', new FormData(e.target));
            showToast('Đã lưu!', 'Thông tin tài khoản phụ huynh đã được cập nhật vào SQL.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    </script>
</body>
</html>
