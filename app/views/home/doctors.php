<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Đội ngũ Bác sĩ — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Chuyên gia Nhi khoa KidCare</span>
                <h1 class="font-display font-extrabold text-3xl text-secondary mt-1">Đội Ngũ Bác Sĩ Đầu Ngành</h1>
                <p class="text-sm text-slate-600 mt-1">Giàu kinh nghiệm lâm sàng, tận tâm với từng bệnh nhi và ứng dụng phác đồ điều trị chuẩn WHO.</p>
            </div>
            <a href="index.php#booking" class="px-5 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-md transition inline-flex items-center gap-2 shrink-0">
                <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch chọn bác sĩ
            </a>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($doctors ?? [] as $doc):
                $isBusy = ($doc['status'] ?? 'available') !== 'available';
            ?>
                <div class="kc-smooth-card bg-white rounded-3xl p-6 border border-dominant-border shadow-sm hover:shadow-md flex flex-col justify-between gap-5">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <div class="w-14 h-14 rounded-2xl bg-secondary text-white font-display font-extrabold text-lg flex items-center justify-center shrink-0 shadow-md shadow-secondary/15">
                                    <?= htmlspecialchars($doc['avatar'] ?? 'BS') ?>
                                </div>
                                <div>
                                    <h2 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($doc['name']) ?></h2>
                                    <div class="text-xs font-semibold text-accent mt-0.5"><?= htmlspecialchars($doc['specialty'] ?? 'Nhi khoa Tổng quát') ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2 text-xs text-slate-600 bg-dominant-bg rounded-2xl p-4 border border-dominant-border">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Phòng khám trực:</span>
                                <strong class="text-secondary"><?= htmlspecialchars($doc['current_room'] ?? 'PK101') ?></strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Kinh nghiệm:</span>
                                <strong class="text-slate-800"><?= htmlspecialchars($doc['experience'] ?? '10+ năm lâm sàng') ?></strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Trạng thái:</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $isBusy ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                    <?= $isBusy ? 'Đang có ca khám' : 'Sẵn sàng tiếp nhận' ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="<?= isLoggedIn() && getCurrentRole() === 'customer' ? 'index.php?page=customer&action=booking' : 'index.php#booking' ?>" class="flex-1 py-2.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold text-center transition">
                            Đặt lịch với Bác sĩ
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
