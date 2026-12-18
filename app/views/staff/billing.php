<?php
$isAdminView = !empty($isAdminInvoiceView);
$paidInvoices = $paidInvoices ?? array_values(array_filter($invoices ?? [], fn($i) => ($i['status'] ?? '') === 'paid'));
$totalPaidAmount = $totalPaidAmount ?? array_sum(array_map(fn($i) => max(0.0, (float)($i['total'] ?? 0) - (float)($i['refund_amount'] ?? 0)), $paidInvoices));
?>
<div class="space-y-6">
    <!-- Top Summary Cards -->
    <div class="grid sm:grid-cols-<?= $isAdminView ? '3' : '4' ?> gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Hóa đơn chờ thu</div>
            <div class="font-display font-extrabold text-2xl text-accent mt-1"><?= count($pendingInvoices) ?> đơn</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng tiền đang chờ thu</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-1"><?= formatMoney(InvoiceModel::totalPendingAmount()) ?></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng tiền đã thanh toán</div>
            <div class="font-display font-extrabold text-2xl text-emerald-700 mt-1"><?= formatMoney($totalPaidAmount) ?></div>
            <div class="text-[11px] text-slate-400 mt-0.5"><?= count($paidInvoices) ?> hóa đơn đã thu</div>
        </div>
        <?php if (!$isAdminView): ?>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-xs font-semibold text-slate-500">VietQR MB Bank</div>
                <div class="font-bold text-sm text-emerald-700 mt-1 truncate"><?= htmlspecialchars($settings['vietqr_account'] ?? '888866669999') ?></div>
            </div>
            <button type="button" <?= ClinicService::permLockAttr('stf_cashier_create', 'Tạo hóa đơn lẻ') ?> onclick="openModal('modal-new-invoice')" class="px-3.5 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold whitespace-nowrap shrink-0">+ Tạo HĐ lẻ</button>
        </div>
        <?php endif; ?>
    </div>

    <!-- Invoices Table -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="p-5 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-base text-secondary">Danh Sách Hóa Đơn Viện Phí</h2>
                <?php if ($isAdminView): ?>
                    <p class="text-[11px] text-slate-400 mt-0.5">Bấm trực tiếp vào dòng hóa đơn để xem chi tiết.</p>
                <?php endif; ?>
            </div>
            <div class="flex gap-2">
                <button type="button" data-inv-tab="" onclick="kcFilterInv('', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-bold bg-secondary text-white cursor-pointer">Tất cả (<?= count($invoices) ?>)</button>
                <button type="button" data-inv-tab="pending" onclick="kcFilterInv('pending', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-semibold bg-dominant-bg text-slate-600 cursor-pointer">Chờ thu (<?= count($pendingInvoices) ?>)</button>
                <button type="button" data-inv-tab="paid" onclick="kcFilterInv('paid', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-semibold bg-dominant-bg text-slate-600 cursor-pointer">Đã thu (<?= count($paidInvoices) ?>)</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                    <tr>
                        <th class="px-3.5 py-3">Mã HĐ</th>
                        <th class="px-3.5 py-3">Bệnh Nhi &amp; SĐT</th>
                        <th class="px-3.5 py-3">Chi tiết Phí</th>
                        <th class="px-3.5 py-3">Tổng Tiền</th>
                        <th class="px-3.5 py-3">Trạng thái</th>
                        <?php if (!$isAdminView): ?>
                            <th class="px-3.5 py-3 text-right">Thao tác Thu ngân</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($invoices as $inv):
                        $st = $inv['status'];
                        $medRefundRemain = max(0.0, (float)($inv['med_fee'] ?? 0) - (float)($inv['refund_amount'] ?? 0));
                        $badge = match ($st) {
                            'paid' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            'cancel_pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                            'refunded' => 'bg-purple-100 text-purple-700 border-purple-200',
                            default => 'bg-orange-100 text-accent border-orange-200',
                        };
                    ?>
                        <tr class="inv-row hover:bg-dominant-bg/40 transition cursor-pointer"
                            data-status="<?= htmlspecialchars($st) ?>"
                            onclick="if (!event.target.closest('button, a, input, select')) kcInspectInvoice(<?= json_attr($inv) ?>)">
                            <td class="px-3.5 py-3.5 font-bold text-secondary whitespace-nowrap">
                                <?= htmlspecialchars($inv['id']) ?>
                                <div class="text-[11px] font-normal text-slate-400"><?= htmlspecialchars($inv['date']) ?></div>
                            </td>
                            <td class="px-3.5 py-3.5">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($inv['patient']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($inv['phone']) ?></div>
                                <div class="text-[11px] text-slate-400"><?= htmlspecialchars($inv['doctor']) ?></div>
                            </td>
                            <td class="px-3.5 py-3.5 text-xs text-slate-600">
                                <div>Khám: <strong><?= formatMoney($inv['exam_fee']) ?></strong></div>
                                <div>CLS: <strong><?= formatMoney($inv['service_fee']) ?></strong> · Thuốc: <strong><?= formatMoney($inv['med_fee']) ?></strong></div>
                            </td>
                            <td class="px-3.5 py-3.5 font-display font-extrabold text-slate-900 whitespace-nowrap">
                                <?= formatMoney($inv['total']) ?>
                                <?php if ($inv['refund_amount'] > 0): ?>
                                    <div class="text-[10px] text-purple-600 font-bold">Hoàn thuốc: -<?= formatMoney($inv['refund_amount']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $badge ?>"><?= htmlspecialchars($inv['status_text']) ?></span>
                                <?php if (!empty($inv['refund_status_text'])): ?>
                                    <div class="text-[10px] text-amber-700 font-semibold mt-1"><?= htmlspecialchars($inv['refund_status_text']) ?></div>
                                <?php endif; ?>
                            </td>
                            <?php if (!$isAdminView): ?>
                            <td class="px-3.5 py-3.5 text-right">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                <button type="button" <?= $isAdminView ? '' : ClinicService::permLockAttr('stf_cashier_view', 'Xem hóa đơn') ?> onclick="kcInspectInvoice(<?= json_attr($inv) ?>)" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light">Chi tiết</button>
                                <?php if ($st === 'pending'): ?>
                                    <?php if (!empty($inv['medications'])): ?>
                                        <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Chọn thuốc thanh toán') ?> onclick="kcOpenMedSelectModal(<?= json_attr($inv) ?>)" class="px-2.5 py-1.5 rounded-xl border border-teal-200 bg-teal-50/70 text-accent-teal text-xs font-bold">Chọn thuốc</button>
                                    <?php endif; ?>
                                    <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Thu tiền VietQR') ?> onclick="kcPayInvoiceVietQR(<?= json_attr($inv) ?>)" class="px-2.5 py-1.5 rounded-xl bg-secondary text-white text-xs font-bold">VietQR</button>
                                    <button type="button" <?= ClinicService::permLockAttr('stf_cashier_pay', 'Thu tiền Tiền mặt') ?> onclick="kcPayInvoice('<?= htmlspecialchars($inv['id']) ?>','cash')" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Tiền mặt</button>
                                    <button type="button" <?= ClinicService::permLockAttr('stf_cashier_cancel_refund', 'Gửi yêu cầu hủy hóa đơn') ?> onclick="kcReqCancelInv('<?= htmlspecialchars($inv['id']) ?>')" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 text-xs font-semibold">Yêu cầu Hủy</button>
                                <?php elseif ($st === 'paid' && $inv['refund_status'] !== 'refund_pending' && $medRefundRemain > 0): ?>
                                    <button type="button" <?= ClinicService::permLockAttr('stf_cashier_cancel_refund', 'Gửi yêu cầu hoàn tiền thuốc') ?> onclick="kcOpenRefundModal(<?= json_attr($inv) ?>)" class="px-2.5 py-1.5 rounded-xl border border-purple-200 text-purple-700 text-xs font-bold">Hoàn tiền thuốc</button>
                                <?php endif; ?>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Invoice Modal -->
<div id="modal-new-invoice" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Tạo Hóa Đơn Mới</h3>
            <button type="button" data-modal-close="modal-new-invoice" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-new-invoice" class="space-y-3 text-xs">
            <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">SĐT Phụ huynh *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Tiền khám (VNĐ)</label><input type="number" name="exam_fee" value="<?= (int)($settings['exam_fee'] ?? 200000) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Tạo Hóa Đơn</button>
        </form>
    </div>
</div>

<!-- Select Prescribed Medications to Purchase Modal -->
<div id="modal-bill-meds" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Chọn Thuốc Theo Đơn — <span id="bm-inv-lbl"></span></h3>
            <button type="button" data-modal-close="modal-bill-meds" aria-label="Đóng" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <p class="text-xs text-slate-500">Chọn các thuốc phụ huynh mua tại Quầy Dược phòng khám:</p>
        <div id="bm-meds-list" class="space-y-2 max-h-72 overflow-y-auto text-xs"></div>
        <div class="flex items-center justify-between pt-2 border-t border-dominant-border text-xs">
            <span class="font-semibold text-slate-600">Tiền thuốc dự kiến tại quầy:</span>
            <strong id="bm-med-total" class="font-display text-base text-accent">0 đ</strong>
        </div>
        <button type="button" onclick="kcSaveBillMeds()" class="w-full py-3 rounded-2xl bg-accent-teal hover:bg-teal-700 text-white font-bold text-sm">Lưu lựa chọn thuốc</button>
    </div>
</div>

<!-- Request Refund Modal -->
<div id="modal-refund-req" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-purple-800">Gửi Yêu Cầu Hoàn Tiền — <span id="rf-inv-lbl"></span></h3>
            <button type="button" data-modal-close="modal-refund-req" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-refund-req" class="space-y-3 text-xs">
            <input type="hidden" name="id" id="rf-inv-id">
            <div>
                <label class="font-bold block mb-1">Số tiền đề nghị hoàn (VNĐ) — Chỉ hoàn tiền thuốc</label>
                <input type="number" name="amount" id="rf-inv-amount" min="1" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm font-bold">
                <div id="rf-med-hint" class="text-[11px] text-purple-700 font-semibold mt-1"></div>
            </div>
            <div><label class="font-bold block mb-1">Hình thức hoàn trả</label><select name="method" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="bank">Chuyển khoản ngân hàng</option><option value="cash">Tiền mặt tại quầy</option></select></div>
            <div><label class="font-bold block mb-1">Lý do hoàn tiền thuốc *</label><textarea name="reason" rows="2" required placeholder="VD: Gia đình trả lại thuốc nguyên hộp chưa bóc..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-purple-700 text-white font-bold text-sm">Gửi Admin Phê Duyệt</button>
        </form>
    </div>
</div>

<script>
function kcFilterInv(status, btn) {
    document.querySelectorAll('.inv-row').forEach(r => {
        r.classList.toggle('hidden', status !== '' && r.dataset.status !== status);
    });
    document.querySelectorAll('.inv-tab').forEach(t => {
        const isAct = t === btn || (btn == null && (t.dataset.invTab || '') === status);
        t.className = 'inv-tab px-3 py-1.5 rounded-xl text-xs cursor-pointer ' +
            (isAct ? 'font-bold bg-secondary text-white' : 'font-semibold bg-dominant-bg text-slate-600');
    });
}
async function kcPayInvoice(id, method) {
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_pay', { id, method });
        showToast('Thanh toán thành công', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
function kcPayInvoiceVietQR(inv) {
    kcVietQRPay(inv.id, inv.total, () => kcPayInvoice(inv.id, 'vietqr'));
}
async function kcReqCancelInv(id) {
    const reason = prompt('Nhập lý do đề nghị hủy hóa đơn (chờ Quản trị viên phê duyệt):', 'Khách hủy khám / Nhầm thông tin');
    if (reason === null) return;
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_request_cancel', { id, reason });
        showToast('Đã gửi yêu cầu', res.message, 'info');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
function kcOpenRefundModal(inv) {
    const medRemain = Math.max(0, Math.round((Number(inv.med_fee) || 0) - (Number(inv.refund_amount) || 0)));
    if (medRemain <= 0) {
        showToast('Không thể hoàn tiền', 'Hóa đơn này không có tiền thuốc khả dụng để hoàn trả (chỉ hoàn tiền thuốc).', 'warning');
        return;
    }
    document.getElementById('rf-inv-lbl').textContent = inv.id;
    document.getElementById('rf-inv-id').value = inv.id;
    const amtInp = document.getElementById('rf-inv-amount');
    amtInp.max = medRemain;
    amtInp.value = medRemain;
    const hint = document.getElementById('rf-med-hint');
    if (hint) {
        hint.textContent = 'Chỉ hoàn tiền thuốc (không hoàn phí khám & dịch vụ). Tối đa: ' + formatMoney(medRemain);
    }
    openModal('modal-refund-req');
}
document.getElementById('form-refund-req')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_refund', new FormData(e.target));
        showToast('Đã gửi Admin duyệt', res.message, 'info');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
document.getElementById('form-new-invoice')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_create', new FormData(e.target));
        showToast('Thành công', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
function kcInspectInvoice(inv) {
    const srvs = (inv.services || []).map(s => `<div class="flex justify-between py-1 border-b border-dominant-border"><span>${escapeHtml(s.name)} <span class="text-slate-400">(${escapeHtml(s.result || '')})</span></span><strong>${formatMoney(s.price)}</strong></div>`).join('') || '<div class="text-slate-400">Không có dịch vụ CLS</div>';
    const meds = (inv.medications || []).map(m => `<div class="flex justify-between py-1 border-b border-dominant-border ${m.selected === false ? 'opacity-50 line-through' : ''}"><span>${escapeHtml(m.name)} (x${m.qty || 1} ${escapeHtml(m.unit || '')})${m.selected === false ? ' [Mua ngoài]' : ''}</span><strong>${formatMoney(m.price)}</strong></div>`).join('') || '<div class="text-slate-400">Không kèm thuốc</div>';
    openModal('Chi tiết Hóa đơn ' + inv.id, `<div class="space-y-4 text-xs">
        <div class="p-4 rounded-2xl bg-dominant-bg flex justify-between items-center">
            <div><div class="font-bold text-sm">${escapeHtml(inv.patient)} (${escapeHtml(inv.phone)})</div><div>Bác sĩ: ${escapeHtml(inv.doctor)}</div></div>
            <div class="font-display font-extrabold text-xl text-accent">${formatMoney(inv.total)}</div>
        </div>
        <div><div class="font-bold text-secondary mb-1">1. Tiền khám</div><div class="flex justify-between"><span>Khám lâm sàng</span><strong>${formatMoney(inv.exam_fee)}</strong></div></div>
        <div><div class="font-bold text-secondary mb-1">2. Dịch vụ cận lâm sàng</div>${srvs}</div>
        <div><div class="font-bold text-secondary mb-1">3. Đơn thuốc Bác sĩ</div>${meds}</div>
    </div>`);
}
const KC_BILL_MED_CATALOG = <?= json_encode(array_values(array_map(fn($m) => [
    'id' => (int)($m['id'] ?? 0),
    'name' => (string)($m['name'] ?? ''),
    'stock' => (int)($m['stock'] ?? 0),
], $medications ?? [])), JSON_UNESCAPED_UNICODE) ?>;
function kcFindBillMedStock(m) {
    const mid = Number(m.med_id || 0);
    const hit = KC_BILL_MED_CATALOG.find(c => (mid > 0 && c.id === mid) || (m.name && c.name === m.name));
    return hit ? hit.stock : 999;
}
let kcBmActiveId = '';
let kcBmActiveMeds = [];
function kcOpenMedSelectModal(inv) {
    kcBmActiveId = inv.id;
    kcBmActiveMeds = JSON.parse(JSON.stringify(inv.medications || []));
    document.getElementById('bm-inv-lbl').textContent = inv.id;
    const list = document.getElementById('bm-meds-list');
    list.innerHTML = kcBmActiveMeds.map((m, idx) => {
        const st = kcFindBillMedStock(m);
        const outOfStock = st <= 0;
        if (outOfStock) m.selected = false;
        return `
        <label class="p-3 rounded-2xl border ${outOfStock ? 'border-rose-200 bg-rose-50/50 opacity-75 cursor-not-allowed' : 'border-dominant-border bg-dominant-bg/40 cursor-pointer'} flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <input type="checkbox" ${m.selected !== false ? 'checked' : ''} ${outOfStock ? 'disabled' : ''} onchange="kcToggleBmMed(${idx}, this.checked)" class="w-4 h-4 accent-accent-teal rounded ${outOfStock ? 'cursor-not-allowed' : 'cursor-pointer'}">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">${escapeHtml(m.name)} (x${m.qty || 1} ${escapeHtml(m.unit || '')}) ${outOfStock ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Thuốc đã hết</span>' : ''}</div>
                    <div class="text-[11px] text-slate-500">${escapeHtml(m.usage || 'Theo đơn bác sĩ')}</div>
                </div>
            </div>
            <strong class="text-secondary whitespace-nowrap">${formatMoney(m.price || 0)}</strong>
        </label>`;
    }).join('');
    kcRecalcBmTotal();
    openModal('modal-bill-meds');
}
function kcToggleBmMed(idx, chk) {
    const m = kcBmActiveMeds[idx];
    if (!m) return;
    if (chk && kcFindBillMedStock(m) <= 0) {
        showToast('Thuốc đã hết', 'Thuốc "' + m.name + '" đã hết tồn kho, không thể chọn.', 'error');
        return;
    }
    m.selected = !!chk;
    kcRecalcBmTotal();
}
function kcRecalcBmTotal() {
    const sum = kcBmActiveMeds.reduce((acc, m) => acc + (m.selected !== false ? Number(m.price || 0) : 0), 0);
    document.getElementById('bm-med-total').textContent = formatMoney(sum);
}
async function kcSaveBillMeds() {
    try {
        const res = await kcPost('index.php?page=staff&action=invoice_set_medications', {
            id: kcBmActiveId,
            medications: JSON.stringify(kcBmActiveMeds)
        });
        showToast('Đã lưu', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}
</script>
