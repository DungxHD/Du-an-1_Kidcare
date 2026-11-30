<?php
$permMeta = ClinicService::getPermissionMeta((string)($permKey ?? ''));
$landing = $actor ? ClinicService::getLandingUrlForActor($actor) : 'index.php?page=auth&action=login';
?>
<div class="max-w-xl mx-auto my-12 bg-white rounded-3xl p-8 border border-red-200 shadow-lg text-center space-y-5">
    <div class="w-16 h-16 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center mx-auto">
        <i data-lucide="shield-x" class="w-8 h-8"></i>
    </div>
    <div>
        <span class="px-3 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold border border-red-200">HTTP 403 — Không có quyền truy cập</span>
        <h2 class="font-display font-extrabold text-2xl text-slate-900 mt-3">Chức năng chưa được cấp phép</h2>
        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
            Tài khoản hiện tại (<strong><?= htmlspecialchars($actor['full_name'] ?? 'Khách') ?></strong>) chưa được Admin cấp quyền:
            <strong class="text-red-700"><?= htmlspecialchars($permMeta['label']) ?></strong> (<code><?= htmlspecialchars($permKey ?? '') ?></code>).
        </p>
    </div>
    <div class="flex flex-wrap justify-center gap-3 pt-2">
        <a href="<?= htmlspecialchars($landing) ?>" class="px-5 py-2.5 rounded-xl bg-secondary text-white text-xs font-bold">Về trang được phép</a>
        <?php if (ClinicService::isImpersonating()): ?>
            <a href="index.php?page=admin&action=stopImpersonate" class="px-5 py-2.5 rounded-xl bg-amber-500 text-white text-xs font-bold">Quay về Admin</a>
        <?php endif; ?>
        <a href="index.php?page=auth&action=login" class="px-5 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-slate-700">Đổi tài khoản</a>
    </div>
</div>
