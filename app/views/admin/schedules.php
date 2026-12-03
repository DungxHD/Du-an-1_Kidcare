<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$activeTab = $_GET['tab'] ?? 'appt';
if (!in_array($activeTab, ['appt', 'exam', 'reexam'], true)) $activeTab = 'appt';
$appointments = $appointments ?? [];
$queueList = $queueList ?? [];
$reexams = $reexams ?? [];
?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-4 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <button type="button" id="adm-sched-btn-appt" onclick="kcAdmSchedTab('appt')" class="adm-sched-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer <?= $activeTab === 'appt' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light' ?>">
                Lịch hẹn (<?= count($appointments) ?>)
            </button>
            <button type="button" id="adm-sched-btn-exam" onclick="kcAdmSchedTab('exam')" class="adm-sched-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer <?= $activeTab === 'exam' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light' ?>">
                Lịch khám hôm nay (<?= count($queueList) ?>)
            </button>
            <button type="button" id="adm-sched-btn-reexam" onclick="kcAdmSchedTab('reexam')" class="adm-sched-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer <?= $activeTab === 'reexam' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light' ?>">
                Danh sách tái khám (<?= count($reexams) ?>)
            </button>
        </div>
        <a href="index.php?page=admin&action=dashboard" class="px-3.5 py-2 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">← Quay lại Tổng quan</a>
    </div>

    <!-- TAB 1: LỊCH HẸN -->
    <div id="adm-sched-appt" class="adm-sched-panel bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden <?= $activeTab === 'appt' ? '' : 'hidden' ?>">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">Mã hẹn</th>
                        <th class="px-4 py-3 text-left">Bệnh nhi &amp; SĐT</th>
                        <th class="px-4 py-3 text-left">Bác sĩ / Buồng</th>
                        <th class="px-4 py-3 text-left">Ngày giờ</th>
                        <th class="px-4 py-3 text-left">Trạng thái</th>
                        <th class="px-4 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($appointments)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-xs">Chưa có lịch hẹn nào.</td></tr>
                    <?php else: foreach ($appointments as $a): ?>
                        <tr class="hover:bg-dominant-bg/40">
                            <td class="px-4 py-3 font-bold text-secondary"><?= htmlspecialchars($a['id']) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($a['patient']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($a['phone']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-xs"><strong><?= htmlspecialchars($a['doctor']) ?></strong> · <?= htmlspecialchars($a['room']) ?></td>
                            <td class="px-4 py-3 text-xs font-semibold"><?= htmlspecialchars($a['time']) ?> · <?= htmlspecialchars($a['date']) ?></td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($a['status_text'] ?? $a['status']) ?></span></td>
                            <td class="px-4 py-3 text-right">
                                <?php if (!in_array($a['status'] ?? '', ['cancelled', 'completed'], true)): ?>
                                    <form method="POST" action="index.php?page=admin&action=schedules" class="inline-flex gap-1.5">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($a['id']) ?>">
                                        <?php if (($a['status'] ?? '') !== 'confirmed'): ?>
                                            <button type="submit" name="schedule_action" value="confirm_appt" class="px-3 py-1.5 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">Xác nhận</button>
                                        <?php endif; ?>
                                        <button type="submit" name="schedule_action" value="cancel_appt" class="px-3 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-bold cursor-pointer">Hủy</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: LỊCH KHÁM HÔM NAY -->
    <div id="adm-sched-exam" class="adm-sched-panel bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden <?= $activeTab === 'exam' ? '' : 'hidden' ?>">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">STT</th>
                        <th class="px-4 py-3 text-left">Bệnh nhi &amp; SĐT</th>
                        <th class="px-4 py-3 text-left">Bác sĩ / Buồng</th>
                        <th class="px-4 py-3 text-left">Giờ tiếp nhận</th>
                        <th class="px-4 py-3 text-left">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($queueList)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">Chưa có ca khám hôm nay.</td></tr>
                    <?php else: foreach ($queueList as $q): ?>
                        <tr class="hover:bg-dominant-bg/40">
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-xl bg-secondary text-white font-bold text-xs"><?= htmlspecialchars($q['number']) ?></span></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($q['patient_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($q['phone']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-xs"><strong><?= htmlspecialchars($q['doctor']) ?></strong> · <?= htmlspecialchars($q['room']) ?></td>
                            <td class="px-4 py-3 text-xs"><?= htmlspecialchars($q['time'] ?? '') ?></td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($q['status_text']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3: DANH SÁCH TÁI KHÁM -->
    <div id="adm-sched-reexam" class="adm-sched-panel bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden <?= $activeTab === 'reexam' ? '' : 'hidden' ?>">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">Mã bệnh án</th>
                        <th class="px-4 py-3 text-left">Bệnh nhi &amp; SĐT</th>
                        <th class="px-4 py-3 text-left">Bác sĩ hẹn</th>
                        <th class="px-4 py-3 text-left">Chẩn đoán &amp; Dặn dò</th>
                        <th class="px-4 py-3 text-left">Ngày tái khám</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($reexams)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">Chưa có bệnh nhi nào có hẹn tái khám.</td></tr>
                    <?php else: foreach ($reexams as $rx): ?>
                        <tr class="hover:bg-dominant-bg/40">
                            <td class="px-4 py-3 font-bold text-secondary"><?= htmlspecialchars($rx['code']) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($rx['child_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($rx['phone']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold"><?= htmlspecialchars($rx['doctor_name']) ?></td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-bold text-slate-800"><?= htmlspecialchars($rx['diagnosis']) ?></div>
                                <div class="text-slate-500"><?= htmlspecialchars($rx['advice']) ?></div>
                            </td>
                            <td class="px-4 py-3"><span class="px-3 py-1 rounded-full bg-accent text-white text-xs font-bold"><?= date('d/m/Y', strtotime($rx['re_date'])) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function kcAdmSchedTab(tab) {
    document.querySelectorAll('.adm-sched-panel').forEach(p => p.classList.add('hidden'));
    document.querySelectorAll('.adm-sched-btn').forEach(b => {
        b.className = 'adm-sched-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer text-slate-600 hover:bg-secondary-light';
    });
    document.getElementById('adm-sched-' + tab)?.classList.remove('hidden');
    const btn = document.getElementById('adm-sched-btn-' + tab);
    if (btn) btn.className = 'adm-sched-btn px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer bg-secondary text-white shadow-sm';
}
</script>
