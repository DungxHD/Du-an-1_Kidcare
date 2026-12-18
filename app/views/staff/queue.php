<div class="space-y-6">
    <!-- Top Actions Bar -->
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <input type="search" id="queue-search" oninput="kcFilterQueue(this.value)" placeholder="Lọc theo SĐT, tên bé, STT, bác sĩ..." class="px-4 py-2.5 rounded-xl border border-dominant-border text-sm w-72 focus:outline-none focus:border-secondary">
            <select id="queue-status-filter" onchange="kcFilterQueue(document.getElementById('queue-search').value)" class="px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                <option value="">Tất cả trạng thái</option>
                <option value="waiting">Chờ khám</option>
                <option value="in-progress">Đang khám</option>
                <option value="waiting_payment">Chờ thanh toán</option>
                <option value="paid">Đã thanh toán</option>
                <option value="cancelled">Đã hủy</option>
            </select>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <button type="button" onclick="openModal('modal-quick-checkin')" class="px-4 py-2.5 rounded-xl border border-secondary text-secondary hover:bg-secondary-light text-xs font-bold transition flex items-center gap-1.5">
                <i data-lucide="user-plus" class="w-4 h-4"></i> Check-in nhanh
            </button>
            <button type="button" onclick="kcQueueAction('queue_call_next', {})" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md transition flex items-center gap-1.5">
                <i data-lucide="megaphone" class="w-4 h-4"></i> Gọi số tiếp theo
            </button>
        </div>
    </div>

    <!-- Queue Table -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                    <tr>
                        <th class="px-3.5 py-3">STT</th>
                        <th class="px-3.5 py-3">Bệnh nhi &amp; SĐT</th>
                        <th class="px-3.5 py-3">Bác sĩ &amp; Buồng</th>
                        <th class="px-3.5 py-3">Giờ dự kiến</th>
                        <th class="px-3.5 py-3">Trạng thái</th>
                        <th class="px-3.5 py-3">Hóa đơn</th>
                        <th class="px-3.5 py-3 text-right">Điều phối</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($queueList)): ?>
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">Hàng đợi hiện đang trống.</td></tr>
                    <?php else: foreach ($queueList as $q):
                        $invSt = $q['invoice_status'] ?? 'none';
                        $stBadge = match ($q['status']) {
                            'in-progress' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'waiting_payment' => 'bg-orange-100 text-accent border-orange-200',
                            'paid', 'done' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                            default => 'bg-sky-100 text-secondary border-sky-200',
                        };
                    ?>
                        <tr class="queue-row hover:bg-dominant-bg/40 transition"
                            data-search="<?= htmlspecialchars(mb_strtolower($q['number'] . ' ' . $q['patient_name'] . ' ' . $q['phone'] . ' ' . $q['doctor'])) ?>"
                            data-status="<?= htmlspecialchars($q['status']) ?>">
                            <td class="px-3.5 py-3.5 font-display font-extrabold text-secondary whitespace-nowrap">
                                <?= htmlspecialchars($q['number']) ?>
                            </td>
                            <td class="px-3.5 py-3.5">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($q['patient_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($q['phone']) ?> · <?= htmlspecialchars($q['type']) ?></div>
                            </td>
                            <td class="px-3.5 py-3.5">
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($q['doctor']) ?></div>
                                <div class="text-xs text-secondary font-medium"><?= htmlspecialchars($q['room']) ?></div>
                            </td>
                            <td class="px-3.5 py-3.5 text-xs whitespace-nowrap">
                                <div class="font-bold text-slate-800"><?= htmlspecialchars($q['estimated_time'] ?? $q['time']) ?></div>
                                <div class="text-slate-400">Check-in <?= htmlspecialchars($q['time']) ?></div>
                            </td>
                            <td class="px-3.5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap <?= $stBadge ?>"><?= htmlspecialchars($q['status_text']) ?></span>
                                <?php if ($q['status'] === 'waiting'): ?>
                                    <div class="text-[10px] mt-1 font-semibold <?= !empty($q['confirmed']) ? 'text-emerald-600' : 'text-amber-600' ?>">
                                        <?= !empty($q['confirmed']) ? '✓ Đã xác nhận' : '• Chưa xác nhận' ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3.5 py-3.5 text-xs whitespace-nowrap">
                                <?php if (!empty($q['invoice_id'])): ?>
                                    <span class="px-2.5 py-1 rounded-full font-bold <?= $invSt === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-accent' ?>">
                                        <?= htmlspecialchars($q['invoice_id']) ?> (<?= $invSt === 'paid' ? 'Đã thu' : 'Chờ thu' ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400">Chưa phát sinh</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3.5 py-3.5 text-right">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                <?php if ($q['status'] === 'waiting' && empty($q['confirmed'])): ?>
                                    <button type="button" onclick="kcQueueAction('queue_confirm', {number:'<?= htmlspecialchars($q['number']) ?>'})" class="px-2.5 py-1.5 rounded-xl bg-teal-600 text-white text-xs font-bold">Xác nhận</button>
                                <?php endif; ?>
                                <?php if ($q['status'] === 'in-progress'): ?>
                                    <button type="button" onclick="kcQueueAction('queue_complete', {number:'<?= htmlspecialchars($q['number']) ?>'})" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Hoàn tất</button>
                                <?php endif; ?>
                                <?php if (in_array($q['status'], ['waiting', 'in-progress'], true)): ?>
                                    <button type="button" onclick="kcOpenQueueSwap(<?= json_attr($q) ?>)" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light">Đổi BS</button>
                                    <button type="button" onclick="kcQueueAction('queue_cancel', {number:'<?= htmlspecialchars($q['number']) ?>'})" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-semibold">Vắng</button>
                                <?php endif; ?>
                                <?php if ($q['status'] !== 'cancelled'): ?>
                                    <button type="button" onclick="kcQueueBill(<?= json_attr($q) ?>)" class="px-2.5 py-1.5 rounded-xl bg-accent text-white text-xs font-bold">Thu ngân</button>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Quick Check-in Modal -->
<div id="modal-quick-checkin" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Tiếp Nhận &amp; Phát Số Nhanh</h3>
            <button type="button" data-modal-close="modal-quick-checkin" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="q-quick-checkin-form" class="space-y-3 text-xs">
            <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div>
                <label class="font-bold block mb-1">Bác sĩ khám</label>
                <select name="doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>" <?= $d['status'] === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label class="font-bold block mb-1">Triệu chứng lâm sàng ban đầu</label><input type="text" name="symptoms" placeholder="VD: Sốt 38.5°C, ho khan, bỏ bú..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Cấp Số Thứ Tự</button>
        </form>
    </div>
</div>

<!-- Swap Doctor/Room Modal -->
<div id="modal-queue-swap" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Điều Chuyển Bác Sĩ — <span id="swap-q-num"></span></h3>
            <button type="button" data-modal-close="modal-queue-swap" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="q-swap-form" class="space-y-3 text-xs">
            <input type="hidden" name="number" id="swap-number-input">
            <div>
                <label class="font-bold block mb-1.5">Chọn 1 hoặc nhiều Bác sĩ mới (Tự chuyển buồng &amp; ghép ca khám)</label>
                <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                    <?php foreach ($doctors as $d): $off = ($d['status'] ?? '') === 'off'; ?>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-secondary cursor-pointer' ?>">
                            <input type="checkbox" name="doctors[]" value="<?= htmlspecialchars($d['name']) ?>" <?= $off ? 'disabled' : '' ?> class="q-swap-doc-cb w-4 h-4 accent-emerald-600">
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($d['current_room']) ?> · <?= formatMoney($d['price'] ?? 0) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Xác nhận Điều chuyển</button>
        </form>
    </div>
</div>

<script>
function kcFilterQueue(q) {
    const needle = (q || '').trim().toLowerCase();
    const st = document.getElementById('queue-status-filter').value;
    document.querySelectorAll('.queue-row').forEach(r => {
        const okText = needle === '' || r.dataset.search.includes(needle);
        const okSt = st === '' || r.dataset.status === st;
        r.classList.toggle('hidden', !(okText && okSt));
    });
}
async function kcQueueAction(act, payload) {
    try {
        const res = await kcPost('index.php?page=staff&action=' + act, payload);
        showToast('Thành công', res.message || 'Đã cập nhật hàng đợi.', 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Thông báo', err.message, 'warning'); }
}
function kcOpenQueueSwap(q) {
    document.getElementById('swap-q-num').textContent = q.number;
    document.getElementById('swap-number-input').value = q.number;
    const curDocs = String(q.doctor || '').split(',').map(s => s.trim().toLowerCase());
    document.querySelectorAll('.q-swap-doc-cb').forEach(cb => {
        cb.checked = curDocs.some(cd => cd !== '' && (cb.value.toLowerCase().includes(cd) || cd.includes(cb.value.toLowerCase())));
    });
    openModal('modal-queue-swap');
}
document.getElementById('q-swap-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const picked = e.target.querySelectorAll('.q-swap-doc-cb:checked');
    if (!picked.length) {
        showToast('Chưa chọn bác sĩ', 'Vui lòng chọn ít nhất 1 bác sĩ.', 'warning');
        return;
    }
    await kcQueueAction('queue_reassign_doctor', new FormData(e.target));
});
document.getElementById('q-quick-checkin-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    await kcQueueAction('checkin_patient', Object.fromEntries(new FormData(e.target)));
});
async function kcQueueBill(q) {
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_for_patient', { patient: q.patient_name, phone: q.phone, doctor: q.doctor });
        const inv = res.data;
        window.kcQueueActiveInv = inv;
        openModal('Hóa đơn Thu ngân: ' + inv.id, `<div class="space-y-4 text-xs">
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex justify-between items-center">
                <div><div class="font-bold text-sm text-slate-900">${escapeHtml(inv.patient)}</div><div class="text-slate-500">${escapeHtml(inv.status_text)}</div></div>
                <div class="font-display font-extrabold text-xl text-accent">${formatMoney(inv.total)}</div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="p-2.5 rounded-xl bg-white border border-dominant-border">Tiền khám<br><strong>${formatMoney(inv.exam_fee)}</strong></div>
                <div class="p-2.5 rounded-xl bg-white border border-dominant-border">CLS &amp; VT<br><strong>${formatMoney(inv.service_fee)}</strong></div>
                <div class="p-2.5 rounded-xl bg-white border border-dominant-border">Thuốc<br><strong>${formatMoney(inv.med_fee)}</strong></div>
            </div>
            ${inv.status === 'pending' ? `<div class="flex gap-2.5">
                <button type="button" onclick="kcPayFromQueueVietQR()" class="flex-1 py-3 rounded-xl bg-secondary text-white font-bold">Thu bằng VietQR</button>
                <button type="button" onclick="kcPayFromQueue('${inv.id}','cash')" class="flex-1 py-3 rounded-xl bg-emerald-600 text-white font-bold">Thu Tiền mặt</button>
            </div>` : `<div class="text-center text-emerald-700 font-bold">Hóa đơn đã được ghi nhận: ${escapeHtml(inv.status_text)}</div>`}
        </div>`);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
async function kcPayFromQueue(id, method) {
    await kcQueueAction('invoice_pay', { id, method });
}
function kcPayFromQueueVietQR() {
    const inv = window.kcQueueActiveInv;
    if (!inv) return;
    kcVietQRPay(inv.id, inv.total, () => kcPayFromQueue(inv.id, 'vietqr'));
}
</script>
