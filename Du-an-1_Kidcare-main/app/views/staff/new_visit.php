<?php
$doctors = $doctors ?? [];
$doctorWaitCounts = $doctorWaitCounts ?? [];
$todayIso = date('Y-m-d');
$panelTitle = 'Thêm Ca Khám Mới & Tạo Hồ Sơ';
$panelSubtitle = 'Tìm kiếm hồ sơ đã có hoặc đã từng khám để đưa nhanh vào hàng chờ, hoặc thu thập đầy đủ thông tin tạo hồ sơ mới chuyển sang trạng thái chờ khám.';
$afterIntakeRedirect = 'index.php?page=staff&action=reception';
?>
<div class="space-y-5">
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display font-bold text-lg sm:text-xl text-secondary flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-5 h-5 text-accent"></i> Thêm Ca Khám Mới Trong Ngày
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Tìm hồ sơ đã từng khám để đưa nhanh vào hàng chờ, hoặc thu thập thông tin tạo hồ sơ mới chuyển sang trạng thái chờ khám.</p>
        </div>
        <a href="index.php?page=staff&action=reception" class="px-4 py-2.5 rounded-2xl border border-dominant-border bg-dominant-bg hover:bg-secondary hover:text-white text-secondary font-bold text-xs sm:text-sm flex items-center gap-2 transition cursor-pointer">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Quay lại Quản lý Lịch khám</span>
        </a>
    </div>

    <?php require __DIR__ . '/_create_visit_panel.php'; ?>
</div>

<?php require __DIR__ . '/_intake_modals.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if ((document.getElementById('rec-search-input')?.value.trim() || '') !== '') {
        kcRunPatientSearch();
    }
});
</script>
