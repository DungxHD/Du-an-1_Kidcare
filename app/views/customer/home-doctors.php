<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title>Đội ngũ Bác sĩ — KiddieCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Đội Ngũ Bác Sĩ Chuyên Khoa Nhi</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Lọc theo tên hoặc chuyên khoa và đặt lịch trực tiếp chỉ với 1 chạm.</p>
            </div>
            <input type="search" oninput="kcFilterDocs(this.value)" placeholder="Tìm bác sĩ, chuyên khoa..." class="px-4 py-2.5 rounded-xl border border-dominant-border bg-white text-sm w-full sm:w-72 focus:outline-none focus:border-secondary">
        </div>

        <div id="kc-docs-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($doctors as $doc):
                $avail = ($doc['status'] ?? '') !== 'off';
            ?>
                <div class="kc-doc-card bg-white rounded-3xl p-6 border border-dominant-border shadow-sm flex flex-col justify-between gap-4" data-search="<?= htmlspecialchars(mb_strtolower($doc['name'] . ' ' . $doc['specialty'])) ?>">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-bold flex items-center justify-center"><?= htmlspecialchars($doc['avatar']) ?></span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $avail ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                                <?= htmlspecialchars($doc['status_text']) ?>
                            </span>
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-lg text-slate-900"><?= htmlspecialchars($doc['name']) ?></h2>
                            <div class="text-xs font-semibold text-secondary mt-0.5"><?= htmlspecialchars($doc['specialty']) ?></div>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed"><?= htmlspecialchars($doc['bio']) ?></p>
                        <div class="text-xs text-slate-500 space-y-1 pt-2 border-t border-dominant-border">
                            <div>Buồng trực: <strong class="text-slate-800"><?= htmlspecialchars($doc['current_room']) ?></strong></div>
                            <div>Lịch làm việc: <?= htmlspecialchars($doc['work_days']) ?></div>
                            <div>Đánh giá: <strong class="text-amber-600"><?= number_format((float)$doc['rating'], 1) ?> ★</strong> (<?= (int)$doc['reviews'] ?> đánh giá)</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-dominant-border">
                        <span class="font-display font-extrabold text-base text-accent"><?= formatMoney($doc['price']) ?></span>
                        <?php if ($avail): ?>
                            <a href="index.php?page=customer&action=booking&doctor_id=<?= (int)$doc['id'] ?>" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition">Đặt lịch ngay</a>
                        <?php else: ?>
                            <span class="text-xs text-slate-400 font-semibold">Đang nghỉ</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    function kcFilterDocs(q) {
        const needle = q.trim().toLowerCase();
        document.querySelectorAll('.kc-doc-card').forEach(el => {
            el.classList.toggle('hidden', needle !== '' && !el.dataset.search.includes(needle));
        });
    }
    </script>
</body>
</html>
