<div class="space-y-6">
    <?php if (!empty($lockedDoctorAlerts)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-amber-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Bác sĩ nghỉ đột xuất — Cần điều phối thay thế</div>
                <?php foreach ($lockedDoctorAlerts as $al): ?>
                    <div>• <strong><?= htmlspecialchars($al['doctor_name']) ?></strong>: <?= (int)$al['appointment_count'] ?> lịch hẹn cần chuyển bác sĩ.</div>
                <?php endforeach; ?>
            </div>
            <button type="button" onclick="openModal('modal-reassign-doc')" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Điều phối hàng loạt</button>
        </div>
    <?php endif; ?>

    <!-- Toolbar -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-3">
            <input type="search" id="appt-search" oninput="kcFilterAppts()" placeholder="Tìm mã BOOK, tên bé, SĐT..." class="px-4 py-2.5 rounded-xl border border-dominant-border text-sm w-64">
            <select id="appt-doc-filter" onchange="kcFilterAppts()" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                <option value="">Tất cả bác sĩ</option>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= htmlspecialchars($d['name']) ?>" <?= ($selectedDoctorFilter ?? '') === $d['name'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2.5">
            <button type="button" onclick="openModal('modal-reassign-doc')" class="px-4 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">Chuyển ca BS nghỉ</button>
            <button type="button" onclick="openModal('modal-create-appt')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md flex items-center gap-1.5">
                <i data-lucide="plus" class="w-4 h-4"></i> Tạo Lịch Hẹn
            </button>
        </div>
    </div>

    <!-- Appointments Table -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                    <tr>
                        <th class="px-5 py-3.5">Mã Hẹn</th>
                        <th class="px-5 py-3.5">Bệnh Nhi &amp; SĐT</th>
                        <th class="px-5 py-3.5">Bác sĩ &amp; Buồng</th>
                        <th class="px-5 py-3.5">Ngày &amp; Giờ</th>
                        <th class="px-5 py-3.5">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($appointments as $a):
                        $stBadge = match ($a['status']) {
                            'checked_in' => 'bg-sky-100 text-secondary border-sky-200',
                            'in_progress' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'completed' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    ?>
                        <tr class="appt-row hover:bg-dominant-bg/40 transition"
                            data-search="<?= htmlspecialchars(mb_strtolower($a['id'] . ' ' . $a['patient'] . ' ' . $a['phone'])) ?>"
                            data-doctor="<?= htmlspecialchars($a['doctor']) ?>">
                            <td class="px-5 py-4 font-bold text-secondary whitespace-nowrap">
                                <?= htmlspecialchars($a['id']) ?>
                                <div class="text-[11px] text-slate-400 font-normal"><?= htmlspecialchars($a['type']) ?></div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($a['patient']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($a['phone']) ?> · <?= htmlspecialchars($a['reason']) ?></div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($a['doctor']) ?></div>
                                <div class="text-xs text-secondary"><?= htmlspecialchars($a['room']) ?></div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                <strong class="text-accent"><?= htmlspecialchars($a['time']) ?></strong>
                                <div class="text-slate-500"><?= htmlspecialchars($a['date']) ?></div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $stBadge ?>"><?= htmlspecialchars($a['status_text']) ?></span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                <?php if ($a['status'] === 'waiting'): ?>
                                    <button type="button" onclick="kcApptAct('appointment_checkin', {id:'<?= htmlspecialchars($a['id']) ?>'})" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Check-in</button>
                                <?php endif; ?>
                                <?php if (in_array($a['status'], ['waiting', 'checked_in'], true)): ?>
                                    <button type="button" onclick='kcOpenEditAppt(<?= json_encode($a, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light">Sửa / Phân BS</button>
                                    <button type="button" onclick="kcCancelApptStaff('<?= htmlspecialchars($a['id']) ?>')" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-semibold">Hủy</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Appointment Modal -->
<div id="modal-create-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Tạo Lịch Hẹn Tại Quầy</h3>
            <button type="button" data-modal-close="modal-create-appt" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-create-appt" class="space-y-3 text-xs">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SĐT Phụ huynh *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div>
                <label class="font-bold block mb-1">Bác sĩ *</label>
                <select name="doctor" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>" <?= $d['status'] === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày hẹn *</label><input type="date" name="date" required value="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giờ hẹn *</label><input type="time" name="time" required value="09:30" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Triệu chứng / Lý do</label><input type="text" name="reason" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="force_override" value="1"> Cho phép đặt vượt định mức slot nếu khẩn</label>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Lịch Hẹn</button>
        </form>
    </div>
</div>

<!-- Edit / Assign Doctor Modal -->
<div id="modal-edit-appt" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Lịch Hẹn — <span id="ea-id-lbl"></span></h3>
            <button type="button" data-modal-close="modal-edit-appt" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-edit-appt" class="space-y-3 text-xs">
            <input type="hidden" name="id" id="ea-id">
            <div>
                <label class="font-bold block mb-1">Bác sĩ phụ trách</label>
                <select name="doctor" id="ea-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày hẹn</label><input type="date" name="date" id="ea-date" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giờ hẹn</label><input type="time" name="time" id="ea-time" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Lý do khám</label><input type="text" name="reason" id="ea-reason" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="force_override" value="1"> Ghi đè cảnh báo trùng khung giờ</label>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Cập nhật Lịch hẹn</button>
        </form>
    </div>
</div>

<!-- Reassign Doctor Bulk Modal -->
<div id="modal-reassign-doc" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Điều Phối Thay Thế Bác Sĩ Nghỉ</h3>
            <button type="button" data-modal-close="modal-reassign-doc" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-reassign-doc" class="space-y-3 text-xs">
            <div><label class="font-bold block mb-1">Bác sĩ nghỉ ca</label>
                <select name="absent_doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): ?><option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="font-bold block mb-1">Bác sĩ tiếp nhận thay</label>
                <select name="replacement_doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): if ($d['status'] === 'off') continue; ?><option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="font-bold block mb-1">Phạm vi</label>
                <select name="scope" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <option value="all_upcoming">Tất cả lịch hẹn sắp tới &amp; hàng đợi</option>
                    <option value="today">Chỉ lịch hôm nay</option>
                </select>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Thực hiện Chuyển giao</button>
        </form>
    </div>
</div>

<script>
function kcFilterAppts() {
    const q = (document.getElementById('appt-search').value || '').trim().toLowerCase();
    const doc = document.getElementById('appt-doc-filter').value;
    document.querySelectorAll('.appt-row').forEach(r => {
        const okQ = q === '' || r.dataset.search.includes(q);
        const okD = doc === '' || r.dataset.doctor === doc;
        r.classList.toggle('hidden', !(okQ && okD));
    });
}
async function kcApptAct(act, payload) {
    try {
        const res = await kcPost('index.php?page=staff&action=' + act, payload);
        showToast('Thành công', res.message || 'Đã cập nhật lịch hẹn.', 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
function kcOpenEditAppt(a) {
    document.getElementById('ea-id-lbl').textContent = a.id;
    document.getElementById('ea-id').value = a.id;
    document.getElementById('ea-doctor').value = a.doctor;
    document.getElementById('ea-date').value = a.date_iso;
    document.getElementById('ea-time').value = a.time;
    document.getElementById('ea-reason').value = a.reason || '';
    openModal('modal-edit-appt');
}
async function kcCancelApptStaff(id) {
    const reason = prompt('Nhập lý do hủy lịch hẹn:', 'Phụ huynh báo hủy');
    if (reason === null) return;
    await kcApptAct('cancel_appointment', { id, reason });
}
document.getElementById('form-create-appt')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcApptAct('create_appointment', new FormData(e.target));
});
document.getElementById('form-edit-appt')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcApptAct('update_appointment', new FormData(e.target));
});
document.getElementById('form-reassign-doc')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcApptAct('reassign_doctor', new FormData(e.target));
});
</script>
