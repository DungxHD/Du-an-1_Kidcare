<?php
$consultationActiveTab = $consultationActiveTab ?? 'reception';
$consultationTabCounts = $consultationTabCounts ?? [];
$canReceptionTab = !ClinicService::shouldEnforceRbac() || ClinicService::hasPermission('stf_reception');
$canApptTab = !ClinicService::shouldEnforceRbac() || ClinicService::hasPermission('stf_appointments');
?>
<div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
            <i data-lucide="calendar-check-2" class="w-5 h-5"></i>
        </div>
        <div>
            <h2 class="font-display font-bold text-base sm:text-lg text-secondary leading-tight">Quản lý Lịch khám</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">Điều phối hàng chờ tiếp nhận trong ngày và quản lý toàn bộ lịch hẹn trước</p>
        </div>
    </div>

    <div class="inline-flex flex-wrap items-center gap-1.5 p-1.5 rounded-2xl bg-dominant-bg border border-dominant-border">
        <?php if ($canReceptionTab): ?>
            <a href="index.php?page=staff&action=reception"
               id="kc-consult-tab-reception"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition <?= $consultationActiveTab === 'reception' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-white hover:text-secondary' ?>">
                <i data-lucide="list-ordered" class="w-4 h-4"></i>
                <span>Danh sách khám</span>
                <?php if (isset($consultationTabCounts['reception'])): ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $consultationActiveTab === 'reception' ? 'bg-white/20 text-white' : 'bg-white text-secondary border border-dominant-border' ?>"><?= (int)$consultationTabCounts['reception'] ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
        <?php if ($canApptTab): ?>
            <a href="index.php?page=staff&action=appointments"
               id="kc-consult-tab-appointments"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition <?= $consultationActiveTab === 'appointments' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-white hover:text-secondary' ?>">
                <i data-lucide="calendar-days" class="w-4 h-4"></i>
                <span>Lịch hẹn</span>
                <?php if (isset($consultationTabCounts['appointments'])): ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $consultationActiveTab === 'appointments' ? 'bg-white/20 text-white' : 'bg-white text-secondary border border-dominant-border' ?>"><?= (int)$consultationTabCounts['appointments'] ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
    </div>
</div>
