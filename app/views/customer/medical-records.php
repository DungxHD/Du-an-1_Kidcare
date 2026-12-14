<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Bệnh án Điện tử &amp; Đơn thuốc — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="no-print">
            <a href="index.php?page=customer&action=account&tab=records" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Hồ sơ
            </a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 no-print">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Sổ Y Bạ Điện Tử &amp; Đơn Thuốc</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Xem kết quả khám, cận lâm sàng và đơn thuốc theo từng đợt khám.</p>
            </div>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl border border-dominant-border bg-white text-xs font-bold text-secondary hover:bg-secondary-light flex items-center gap-1.5">
                <i data-lucide="printer" class="w-4 h-4"></i> In Sổ Y Bạ
            </button>
        </div>

        <?php if (empty($records)): ?>
            <div class="bg-white rounded-3xl p-10 border border-dominant-border text-center text-sm text-slate-500">Chưa có bệnh án hoàn tất nào.</div>
        <?php else: foreach ($records as $rec): ?>
            <article class="bg-white rounded-3xl p-6 sm:p-7 border border-dominant-border shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-dominant-border">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold shrink-0"><?= htmlspecialchars($rec['id']) ?></span>
                            <h2 class="font-display font-bold text-lg text-slate-900 break-words"><?= htmlspecialchars($rec['child_name']) ?></h2>
                        </div>
                        <div class="text-xs text-slate-500 mt-1 break-words">Ngày khám: <strong><?= htmlspecialchars($rec['date']) ?></strong> · Bác sĩ: <strong><?= htmlspecialchars($rec['doctor']) ?></strong> (<?= htmlspecialchars($rec['room']) ?>)</div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-accent text-xs font-bold shrink-0">
                        Tái khám: <?= htmlspecialchars($rec['re_visit']) ?>
                    </span>
                </div>

                <!-- Vitals -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">Cân nặng: <strong class="text-secondary"><?= $rec['vitals']['weight'] ?> kg</strong></div>
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">Chiều cao: <strong class="text-secondary"><?= $rec['vitals']['height'] ?> cm</strong></div>
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">Nhiệt độ: <strong class="<?= $rec['vitals']['temp'] >= 38 ? 'text-red-600' : 'text-emerald-700' ?>"><?= $rec['vitals']['temp'] ?>°C</strong></div>
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">SpO2: <strong class="text-emerald-700"><?= $rec['vitals']['spo2'] ?>%</strong></div>
                </div>

                <div class="p-4 rounded-2xl bg-secondary-light/40 border border-secondary/15 space-y-1 text-xs sm:text-sm break-words">
                    <div><strong class="text-secondary">Triệu chứng:</strong> <?= htmlspecialchars($rec['symptoms']) ?></div>
                    <div><strong class="text-secondary">Chẩn đoán lâm sàng:</strong> <span class="font-bold text-slate-900"><?= htmlspecialchars($rec['diagnosis']) ?></span></div>
                </div>

                <?php if (!empty($rec['tests'])): ?>
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Kết quả Cận Lâm Sàng &amp; Thủ Thuật</div>
                        <div class="space-y-2">
                            <?php foreach ($rec['tests'] as $t): ?>
                                <div class="p-3 rounded-2xl border border-dominant-border flex flex-wrap justify-between items-center gap-2 text-xs">
                                    <span class="font-semibold text-slate-800 min-w-0 break-words"><?= htmlspecialchars($t['name']) ?></span>
                                    <span class="px-2.5 py-0.5 rounded-full font-bold shrink-0 max-w-full break-words <?= $t['status'] === 'positive' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                        <?= htmlspecialchars($t['result']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($rec['medications'])): ?>
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Đơn Thuốc Đã Kê</div>
                        <div class="overflow-x-auto rounded-2xl border border-dominant-border">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-dominant-bg text-slate-500 uppercase">
                                    <tr><th class="px-4 py-2.5">Tên thuốc</th><th class="px-4 py-2.5">Liều chuẩn</th><th class="px-4 py-2.5">Cách dùng</th><th class="px-4 py-2.5 text-right">Số lượng</th></tr>
                                </thead>
                                <tbody class="divide-y divide-dominant-border">
                                    <?php foreach ($rec['medications'] as $m): ?>
                                        <tr>
                                            <td class="px-4 py-2.5 font-semibold text-slate-800 break-words"><?= htmlspecialchars($m['name']) ?></td>
                                            <td class="px-4 py-2.5 text-secondary font-medium break-words"><?= htmlspecialchars($m['dosage']) ?></td>
                                            <td class="px-4 py-2.5 text-slate-600 break-words"><?= htmlspecialchars($m['usage']) ?></td>
                                            <td class="px-4 py-2.5 text-right font-bold"><?= htmlspecialchars($m['qty']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 break-words">
                    <strong>Lời dặn bác sĩ:</strong> <?= htmlspecialchars($rec['advice']) ?>
                </div>
            </article>
        <?php endforeach; endif; ?>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
