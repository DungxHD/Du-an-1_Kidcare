<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Hồ sơ Bệnh nhi — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div>
            <a href="index.php?page=customer&action=account&tab=children" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại tài khoản
            </a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Hồ Sơ Bệnh Nhi</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Hồ sơ chỉ được xem (không thể thêm, sửa hoặc xóa). Hồ sơ bé sẽ tự động xuất hiện sau khi bé đến khám và khám xong.</p>
            </div>
            <span class="px-3.5 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-600 text-xs font-bold">Chế độ chỉ xem</span>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <?php if (empty($children)): ?>
                <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có hồ sơ bệnh nhi nào hoàn tất khám. Phụ huynh vui lòng nhập thông tin bé trực tiếp tại mục Đặt lịch.</div>
            <?php else: foreach ($children as $c): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <span class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-bold flex items-center justify-center"><?= htmlspecialchars($c['avatar']) ?></span>
                            <div>
                                <h2 class="font-display font-bold text-lg text-slate-900"><?= htmlspecialchars($c['name']) ?></h2>
                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($c['gender']) ?> · Sinh <?= htmlspecialchars($c['dob']) ?> (<?= htmlspecialchars($c['age']) ?>)</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold shrink-0">Đã hoàn tất khám</span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                            <div class="text-slate-500">Cân nặng gần nhất</div>
                            <div class="font-bold text-base text-secondary mt-0.5"><?= !empty($c['weight']) ? htmlspecialchars($c['weight']) . ' kg' : 'Chưa đo' ?></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                            <div class="text-slate-500">Chiều cao gần nhất</div>
                            <div class="font-bold text-base text-secondary mt-0.5"><?= !empty($c['height']) ? htmlspecialchars($c['height']) . ' cm' : 'Chưa đo' ?></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Lần khám hoàn tất</div>
                            <div class="font-bold text-base text-slate-800 mt-0.5"><?= (int)($c['visit_count'] ?? 0) ?> lần</div>
                            <?php if (!empty($c['last_vitals_date'])): ?><div class="text-[10px] text-slate-500"><?= htmlspecialchars($c['last_vitals_date']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-x-4 gap-y-1 text-xs bg-dominant-bg/50 p-3 rounded-xl border border-dominant-border">
                        <div><span class="text-slate-500">Mã định danh / KS:</span> <strong><?= htmlspecialchars(!empty($c['national_id']) ? $c['national_id'] : 'Chưa cập nhật') ?></strong></div>
                        <div><span class="text-slate-500">Người giám hộ:</span> <strong><?= htmlspecialchars($c['guardian'] ?? '') ?> (<?= htmlspecialchars($c['guardian_phone'] ?? '') ?>)</strong></div>
                    </div>

                    <?php $ghiChuHoSo = trim((string)($c['ghi_chu_ho_so'] ?? ($c['fixed_notes'] ?? ''))); ?>
                    <div class="p-3.5 rounded-2xl text-xs <?= $ghiChuHoSo === '' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800' ?>">
                        <strong>Lưu ý sức khỏe (Dị ứng, bệnh nền):</strong>
                        <span><?= $ghiChuHoSo !== '' ? htmlspecialchars($ghiChuHoSo) : 'Không ghi nhận lưu ý đặc biệt' ?></span>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
