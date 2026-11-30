<div class="space-y-6">
    <!-- Room Matrix -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Sơ Đồ Phân Công Buồng Khám &amp; Cận Lâm Sàng</h2>
                <p class="text-xs text-slate-500 mt-0.5">Phân công bác sĩ phụ trách từng buồng thực tế trên SQL DB.</p>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($rooms as $r): ?>
                <div class="p-5 rounded-3xl bg-dominant-bg/60 border border-dominant-border space-y-3 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold"><?= htmlspecialchars($r['code']) ?></span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $r['status'] === 'busy' ? 'bg-amber-100 text-amber-800' : ($r['status'] === 'paused' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700') ?>">
                                <?= htmlspecialchars($r['status_label']) ?>
                            </span>
                        </div>
                        <h3 class="font-display font-bold text-sm text-slate-900 mt-2.5"><?= htmlspecialchars($r['name']) ?></h3>
                        <div class="text-xs text-slate-500 mt-1">Chuyên khoa: <?= htmlspecialchars($r['specialty']) ?></div>
                        <div class="text-xs text-secondary font-bold mt-1"><?= htmlspecialchars($r['doctor']) ?></div>
                        <div class="text-xs text-slate-500 mt-1">Đang chờ tại buồng: <strong><?= (int)$r['waiting'] ?> bé</strong></div>
                    </div>
                    <div class="pt-3 border-t border-dominant-border flex gap-2">
                        <select onchange="kcAssignRoomDoctor(<?= (int)$r['id'] ?>, this.value)" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs font-semibold">
                            <option value="">Đổi bác sĩ trực buồng...</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?= htmlspecialchars($d['name']) ?>" <?= ClinicService::isSameDoctor($r['doctor'], $d['name']) ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Doctor Realtime Status Board -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <h2 class="font-display font-bold text-lg text-secondary">Bảng Trạng Thái Làm Việc Của Bác Sĩ</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($doctors as $d): ?>
                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-3 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-secondary text-white font-bold flex items-center justify-center"><?= htmlspecialchars($d['avatar']) ?></span>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></div>
                            <div class="text-slate-500"><?= htmlspecialchars($d['current_room']) ?> · <?= htmlspecialchars($d['specialty']) ?></div>
                        </div>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" onclick="kcSetDocStatus(<?= (int)$d['id'] ?>, 'available')" class="flex-1 py-1.5 rounded-xl font-bold border <?= $d['status'] === 'available' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-dominant-border' ?>">Sẵn sàng</button>
                        <button type="button" onclick="kcSetDocStatus(<?= (int)$d['id'] ?>, 'busy')" class="flex-1 py-1.5 rounded-xl font-bold border <?= $d['status'] === 'busy' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-dominant-border' ?>">Đang khám</button>
                        <button type="button" onclick="kcSetDocStatus(<?= (int)$d['id'] ?>, 'off')" class="flex-1 py-1.5 rounded-xl font-bold border <?= $d['status'] === 'off' ? 'bg-red-600 text-white border-red-600' : 'bg-white text-slate-600 border-dominant-border' ?>">Nghỉ ca</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
async function kcAssignRoomDoctor(roomId, doctorName) {
    if (!doctorName) return;
    try {
        const res = await kcPost('index.php?page=staff&action=assign_room', { room_id: roomId, doctor_name: doctorName });
        showToast('Phân công thành công', res.message, 'success');
        setTimeout(() => location.reload(), 600);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
async function kcSetDocStatus(doctorId, status) {
    try {
        const res = await kcPost('index.php?page=staff&action=set_doctor_status', { doctor_id: doctorId, status });
        showToast('Cập nhật thành công', res.message, 'success');
        setTimeout(() => location.reload(), 600);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
