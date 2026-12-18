<?php
$paidInvoices = $paidInvoices ?? array_values(array_filter($invoices ?? [], fn($i) => ($i['status'] ?? '') === 'paid'));
$refundPendingInvoices = $refundPendingInvoices ?? array_values(array_filter($invoices ?? [], fn($i) => ($i['refund_status'] ?? '') === 'refund_pending'));
$totalPaidAmount = $totalPaidAmount ?? array_sum(array_map(fn($i) => max(0.0, (float)($i['total'] ?? 0) - (float)($i['refund_amount'] ?? 0)), $paidInvoices));
include VIEW_PATH . '/admin/_flash.php';
?>
<div class="space-y-6">
    <!-- Top Summary Cards -->
    <div class="grid sm:grid-cols-3 gap-4">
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
    </div>

    <!-- Invoices Table -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="p-5 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-base text-secondary">Danh Sách Hóa Đơn Viện Phí</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Bấm trực tiếp vào dòng hóa đơn để xem chi tiết hoặc xác nhận hoàn tiền thuốc.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" data-inv-tab="" onclick="kcFilterInv('', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-bold bg-secondary text-white cursor-pointer">Tất cả (<?= count($invoices) ?>)</button>
                <button type="button" data-inv-tab="pending" onclick="kcFilterInv('pending', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-semibold bg-dominant-bg text-slate-600 cursor-pointer">Chờ thu (<?= count($pendingInvoices) ?>)</button>
                <button type="button" data-inv-tab="paid" onclick="kcFilterInv('paid', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-semibold bg-dominant-bg text-slate-600 cursor-pointer">Đã thu (<?= count($paidInvoices) ?>)</button>
                <button type="button" data-inv-tab="refund_pending" onclick="kcFilterInv('refund_pending', this)" class="inv-tab px-3 py-1.5 rounded-xl text-xs font-semibold <?= count($refundPendingInvoices) > 0 ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-dominant-bg text-slate-600' ?> cursor-pointer">Chờ duyệt hoàn (<?= count($refundPendingInvoices) ?>)</button>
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
                        <th class="px-3.5 py-3 text-right">Xác nhận hoàn tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($invoices as $inv):
                        $st = $inv['status'];
                        $isRefundPending = ($inv['refund_status'] ?? '') === 'refund_pending';
                        $rr = is_array($inv['refund_request'] ?? null) ? $inv['refund_request'] : [];
                        $badge = match (true) {
                            $isRefundPending => 'bg-amber-100 text-amber-800 border-amber-200',
                            $st === 'paid' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            $st === 'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                            $st === 'refunded' => 'bg-purple-100 text-purple-700 border-purple-200',
                            default => 'bg-orange-100 text-accent border-orange-200',
                        };
                    ?>
                        <tr class="inv-row hover:bg-dominant-bg/40 transition cursor-pointer <?= $isRefundPending ? 'bg-amber-50/35' : '' ?>"
                            data-status="<?= htmlspecialchars($st) ?>"
                            data-refund-pending="<?= $isRefundPending ? '1' : '0' ?>"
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
                                    <div class="text-[10px] <?= $isRefundPending ? 'text-amber-700' : 'text-purple-700' ?> font-semibold mt-1"><?= htmlspecialchars($inv['refund_status_text']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3.5 py-3.5 text-right">
                                <?php if ($isRefundPending): ?>
                                    <div class="inline-flex flex-col items-end gap-1.5">
                                        <div class="text-[11px] text-amber-900 font-semibold max-w-[260px] text-right">
                                            Đề nghị hoàn: <strong class="text-purple-700"><?= formatMoney((float)($rr['refund_amount'] ?? 0)) ?></strong> · <?= htmlspecialchars((string)($rr['refund_method'] ?? 'Tiền mặt')) ?>
                                            <?php if (!empty($rr['reason'])): ?>
                                                <div class="text-[10px] text-slate-500 font-normal truncate" title="<?= htmlspecialchars((string)$rr['reason']) ?>">Lý do: <?= htmlspecialchars((string)$rr['reason']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <button type="button" onclick="kcOpenAdminRefundDecide(<?= json_attr($inv) ?>, 'approved')" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">Duyệt hoàn tiền</button>
                                            <button type="button" onclick="kcOpenAdminRefundDecide(<?= json_attr($inv) ?>, 'rejected')" class="px-2.5 py-1.5 rounded-xl border border-red-200 bg-white hover:bg-red-50 text-red-600 text-xs font-bold cursor-pointer">Từ chối</button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <button type="button" onclick="kcInspectInvoice(<?= json_attr($inv) ?>)" class="px-2.5 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold hover:bg-secondary-light cursor-pointer">Chi tiết</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Admin Confirm Refund Modal -->
<div id="modal-admin-refund-decide" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 id="adm-rf-title" class="font-display font-bold text-lg text-secondary">Xác Nhận Hoàn Tiền Thuốc</h3>
            <button type="button" data-modal-close="modal-admin-refund-decide" aria-label="Đóng" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1.5 text-xs">
            <div class="flex justify-between gap-2"><span class="text-slate-500">Hóa đơn:</span><strong id="adm-rf-code" class="text-secondary"></strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Bệnh nhi:</span><strong id="adm-rf-patient" class="text-slate-900"></strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Tiền thuốc hóa đơn:</span><strong id="adm-rf-medfee"></strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Số tiền đề nghị hoàn:</span><strong id="adm-rf-amount" class="text-purple-700 font-extrabold"></strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Hình thức:</span><strong id="adm-rf-method"></strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Nhân viên gửi:</span><span id="adm-rf-by" class="font-semibold"></span></div>
            <div class="pt-1 border-t border-dominant-border text-slate-600"><strong>Lý do:</strong> <span id="adm-rf-reason"></span></div>
        </div>
        <form method="POST" action="index.php?page=admin&action=invoices" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="invoice_action" value="decide_refund">
            <input type="hidden" name="id" id="adm-rf-dbid">
            <input type="hidden" name="decision" id="adm-rf-decision" value="approved">
            <div>
                <label id="adm-rf-note-lbl" class="font-bold block mb-1">Ghi chú xác nhận của Quản trị viên</label>
                <textarea name="admin_note" id="adm-rf-note" rows="2" placeholder="Nhập ghi chú duyệt hoặc lý do từ chối..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
            </div>
            <div class="flex gap-2">
                <button type="button" data-modal-close="modal-admin-refund-decide" class="flex-1 py-2.5 rounded-2xl border border-dominant-border font-bold text-slate-600 cursor-pointer">Đóng</button>
                <button type="submit" id="adm-rf-submit" class="flex-1 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Xác nhận</button>
            </div>
        </form>
    </div>
</div>

<script>
function kcFilterInv(status, btn) {
    document.querySelectorAll('.inv-row').forEach(r => {
        const hide = status === 'refund_pending'
            ? (r.dataset.refundPending !== '1')
            : (status !== '' && r.dataset.status !== status);
        r.classList.toggle('hidden', hide);
    });
    document.querySelectorAll('.inv-tab').forEach(t => {
        const isAct = t === btn || (btn == null && (t.dataset.invTab || '') === status);
        const tabKey = t.dataset.invTab || '';
        t.className = 'inv-tab px-3 py-1.5 rounded-xl text-xs cursor-pointer ' +
            (isAct ? 'font-bold bg-secondary text-white' : (tabKey === 'refund_pending' && <?= count($refundPendingInvoices) ?> > 0 ? 'font-semibold bg-amber-100 text-amber-900 border border-amber-300' : 'font-semibold bg-dominant-bg text-slate-600'));
    });
}
function kcOpenAdminRefundDecide(inv, decision) {
    const rr = inv.refund_request || {};
    const isApprove = decision === 'approved';
    document.getElementById('adm-rf-dbid').value = inv.db_id || '';
    document.getElementById('adm-rf-decision').value = decision;
    document.getElementById('adm-rf-code').textContent = inv.id || '';
    document.getElementById('adm-rf-patient').textContent = (inv.patient || '') + (inv.phone ? ' (' + inv.phone + ')' : '');
    document.getElementById('adm-rf-medfee').textContent = formatMoney(inv.med_fee || 0);
    document.getElementById('adm-rf-amount').textContent = formatMoney(rr.refund_amount || 0);
    document.getElementById('adm-rf-method').textContent = rr.refund_method || 'Tiền mặt';
    document.getElementById('adm-rf-by').textContent = (rr.requested_by || 'Thu ngân') + (rr.requested_at ? ' · ' + rr.requested_at : '');
    document.getElementById('adm-rf-reason').textContent = rr.reason || inv.cancel_reason || 'Hoàn tiền thuốc';
    document.getElementById('adm-rf-title').textContent = isApprove ? 'Duyệt Hoàn Tiền Thuốc' : 'Từ Chối Yêu Cầu Hoàn Tiền';
    const noteEl = document.getElementById('adm-rf-note');
    const lblEl = document.getElementById('adm-rf-note-lbl');
    const btnEl = document.getElementById('adm-rf-submit');
    noteEl.value = '';
    noteEl.required = !isApprove;
    lblEl.textContent = isApprove ? 'Ghi chú xác nhận (Tùy chọn)' : 'Lý do từ chối hoàn tiền *';
    btnEl.textContent = isApprove ? 'Xác nhận Duyệt hoàn tiền' : 'Xác nhận Từ chối';
    btnEl.className = 'flex-1 py-2.5 rounded-2xl text-white font-bold cursor-pointer ' + (isApprove ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-red-600 hover:bg-red-700');
    openModal('modal-admin-refund-decide');
}
function kcInspectInvoice(inv) {
    const srvs = (inv.services || []).map(s => `<div class="flex justify-between py-1 border-b border-dominant-border"><span>${escapeHtml(s.name)} <span class="text-slate-400">(${escapeHtml(s.result || '')})</span></span><strong>${formatMoney(s.price)}</strong></div>`).join('') || '<div class="text-slate-400">Không có dịch vụ CLS</div>';
    const meds = (inv.medications || []).map(m => `<div class="flex justify-between py-1 border-b border-dominant-border ${m.selected === false ? 'opacity-50 line-through' : ''}"><span>${escapeHtml(m.name)} (x${m.qty || 1} ${escapeHtml(m.unit || '')})${m.selected === false ? ' [Mua ngoài]' : ''}</span><strong>${formatMoney(m.price)}</strong></div>`).join('') || '<div class="text-slate-400">Không kèm thuốc</div>';
    const rr = inv.refund_request || null;
    let refundHtml = '';
    if (inv.refund_status === 'refund_pending' && rr) {
        refundHtml = `<div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 space-y-1 text-amber-900">
            <div class="font-bold">Yêu cầu hoàn tiền thuốc đang chờ Admin xác nhận</div>
            <div>Số tiền đề nghị: <strong>${formatMoney(rr.refund_amount || 0)}</strong> · Hình thức: <strong>${escapeHtml(rr.refund_method || 'Tiền mặt')}</strong></div>
            <div>Người gửi: ${escapeHtml(rr.requested_by || 'Thu ngân')} · Lý do: ${escapeHtml(rr.reason || '')}</div>
        </div>`;
    } else if (Number(inv.refund_amount || 0) > 0) {
        refundHtml = `<div class="p-3 rounded-2xl bg-purple-50 border border-purple-200 text-purple-900">
            <strong>Đã hoàn tiền thuốc:</strong> -${formatMoney(inv.refund_amount || 0)} (${escapeHtml(inv.refund_status_text || 'Đã hoàn tiền')})
        </div>`;
    }
    openModal('Chi tiết Hóa đơn ' + inv.id, `<div class="space-y-4 text-xs">
        <div class="p-4 rounded-2xl bg-dominant-bg flex justify-between items-center">
            <div><div class="font-bold text-sm">${escapeHtml(inv.patient)} (${escapeHtml(inv.phone)})</div><div>Bác sĩ: ${escapeHtml(inv.doctor)}</div></div>
            <div class="font-display font-extrabold text-xl text-accent">${formatMoney(inv.total)}</div>
        </div>
        ${refundHtml}
        <div><div class="font-bold text-secondary mb-1">1. Tiền khám</div><div class="flex justify-between"><span>Khám lâm sàng</span><strong>${formatMoney(inv.exam_fee)}</strong></div></div>
        <div><div class="font-bold text-secondary mb-1">2. Dịch vụ cận lâm sàng</div>${srvs}</div>
        <div><div class="font-bold text-secondary mb-1">3. Đơn thuốc Bác sĩ</div>${meds}</div>
    </div>`);
}
</script>
