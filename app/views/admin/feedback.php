<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php $tab = $currentTab ?? 'reviews'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap gap-2">
        <a href="index.php?page=admin&action=feedback&tab=reviews" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'reviews' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Đánh giá sao (<?= count($feedbacks) ?>)</a>
        <a href="index.php?page=admin&action=feedback&tab=complaints" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'complaints' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Khiếu nại bảo mật (<?= count($complaints) ?>)</a>
        <a href="index.php?page=admin&action=feedback&tab=cancel_requests" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'cancel_requests' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Duyệt Hủy HĐ (<?= count($cancelRequests) ?>)</a>
        <a href="index.php?page=admin&action=feedback&tab=refund_requests" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'refund_requests' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Duyệt Hoàn Tiền (<?= count($refundRequests ?? []) ?>)</a>
    </div>

    <?php if ($tab === 'reviews'): ?>
        <div class="space-y-4">
            <?php foreach ($feedbacks as $fb): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3 text-xs">
                    <div class="flex flex-wrap justify-between items-center gap-2">
                        <div class="min-w-0 break-words"><strong class="text-sm text-slate-900"><?= htmlspecialchars($fb['parent_name']) ?></strong> · Đánh giá: <strong class="text-secondary"><?= htmlspecialchars($fb['doctor_name']) ?></strong></div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-amber-500 font-bold"><?= str_repeat('★', (int)$fb['rating']) ?></span>
                            <span class="px-2.5 py-0.5 rounded-full font-bold <?= $fb['status'] === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($fb['status'] === 'hidden' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-800') ?>"><?= match ($fb['status']) { 'approved' => 'Đã duyệt', 'hidden' => 'Đã ẩn', default => 'Chờ duyệt' } ?></span>
                        </div>
                    </div>
                    <p class="text-slate-700 text-sm break-words"><?= htmlspecialchars($fb['content']) ?></p>
                    <form method="POST" action="index.php?page=admin&action=feedback" class="flex flex-wrap gap-2 pt-2">
                        <input type="hidden" name="feedback_action" value="reply_review"><input type="hidden" name="id" value="<?= (int)$fb['id'] ?>">
                        <select name="status" class="px-3 py-2 rounded-xl border border-dominant-border bg-white font-semibold">
                            <option value="approved" <?= $fb['status'] === 'approved' ? 'selected' : '' ?>>Công khai (Duyệt)</option>
                            <option value="pending" <?= $fb['status'] === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                            <option value="hidden" <?= $fb['status'] === 'hidden' ? 'selected' : '' ?>>Ẩn đánh giá</option>
                        </select>
                        <input type="text" name="reply" value="<?= htmlspecialchars($fb['reply']) ?>" placeholder="Nhập phản hồi chính thức của KidCare..." class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-dominant-border">
                        <button type="submit" <?= ClinicService::permLockAttr('adm_feedback_reply', 'Xử lý đánh giá & khiếu nại') ?> class="px-4 py-2 rounded-xl bg-secondary text-white font-bold">Lưu &amp; Phản hồi</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($tab === 'complaints'): ?>
        <div class="space-y-4">
            <?php if (empty($complaints)): ?>
                <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-400">Chưa có phiếu khiếu nại nào.</div>
            <?php else: foreach ($complaints as $cp): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3 text-xs">
                    <div class="flex justify-between font-bold text-sm gap-2">
                        <span class="text-accent min-w-0 break-words"><?= htmlspecialchars($cp['code']) ?> — <?= htmlspecialchars($cp['topic']) ?> (<?= htmlspecialchars($cp['parent_name']) ?> · <?= htmlspecialchars($cp['phone']) ?>)</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-dominant-bg text-secondary text-xs shrink-0"><?= match ($cp['status']) { 'resolved' => 'Đã giải quyết', 'processing' => 'Đang xác minh', default => 'Mới tiếp nhận' } ?></span>
                    </div>
                    <p class="text-slate-700 text-sm break-words"><?= htmlspecialchars($cp['content']) ?></p>
                    <form method="POST" action="index.php?page=admin&action=feedback" class="flex flex-wrap gap-2">
                        <input type="hidden" name="feedback_action" value="update_complaint"><input type="hidden" name="id" value="<?= (int)$cp['id'] ?>">
                        <select name="status" class="px-3 py-2 rounded-xl border border-dominant-border bg-white font-semibold">
                            <option value="new" <?= $cp['status'] === 'new' ? 'selected' : '' ?>>Mới tiếp nhận</option>
                            <option value="processing" <?= $cp['status'] === 'processing' ? 'selected' : '' ?>>Đang xác minh</option>
                            <option value="resolved" <?= $cp['status'] === 'resolved' ? 'selected' : '' ?>>Đã giải quyết</option>
                        </select>
                        <input type="text" name="resolution_note" value="<?= htmlspecialchars($cp['resolution_note']) ?>" placeholder="Ghi chú hướng giải quyết gửi phụ huynh..." class="flex-1 min-w-[220px] px-3.5 py-2 rounded-xl border border-dominant-border">
                        <button type="submit" <?= ClinicService::permLockAttr('adm_feedback_reply', 'Xử lý đánh giá & khiếu nại') ?> class="px-4 py-2 rounded-xl bg-accent text-white font-bold">Cập nhật &amp; Thông báo</button>
                    </form>
                </div>
            <?php endforeach; endif; ?>
        </div>

    <?php elseif ($tab === 'cancel_requests'): ?>
        <div class="space-y-4">
            <?php if (empty($cancelRequests)): ?>
                <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-400">Không có yêu cầu hủy hóa đơn nào.</div>
            <?php else: foreach ($cancelRequests as $cr): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3 text-xs">
                    <div class="flex justify-between items-center gap-2">
                        <div class="min-w-0 break-words"><strong class="text-sm text-secondary"><?= htmlspecialchars($cr['invoice_code']) ?></strong> — Bé <?= htmlspecialchars($cr['patient_name']) ?> · Giá trị: <strong class="text-accent"><?= formatMoney($cr['amount']) ?></strong></div>
                        <span class="px-2.5 py-0.5 rounded-full font-bold shrink-0 <?= $cr['status'] === 'pending' ? 'bg-amber-100 text-amber-800' : ($cr['status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') ?>"><?= match ($cr['status']) { 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', default => 'Chờ duyệt' } ?></span>
                    </div>
                    <div class="break-words">Lý do thu ngân đề nghị: <strong><?= htmlspecialchars($cr['reason']) ?></strong></div>
                    <?php if ($cr['status'] === 'pending'): ?>
                        <form method="POST" action="index.php?page=admin&action=feedback" class="flex flex-wrap gap-2">
                            <input type="hidden" name="feedback_action" value="decide_cancel"><input type="hidden" name="id" value="<?= (int)$cr['id'] ?>">
                            <input type="text" name="admin_note" placeholder="Ghi chú phê duyệt Admin..." class="flex-1 min-w-[200px] px-3 py-2 rounded-xl border border-dominant-border">
                            <button type="submit" name="decision" value="approved" <?= ClinicService::permLockAttr('adm_feedback_approve_cancel', 'Duyệt / Từ chối hủy hóa đơn') ?> class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Duyệt Hủy HĐ</button>
                            <button type="submit" name="decision" value="rejected" <?= ClinicService::permLockAttr('adm_feedback_approve_cancel', 'Duyệt / Từ chối hủy hóa đơn') ?> class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold">Từ chối</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; endif; ?>
        </div>

    <?php else: ?>
        <div class="space-y-4">
            <?php if (empty($refundRequests)): ?>
                <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-400">Không có yêu cầu hoàn tiền nào.</div>
            <?php else: foreach ($refundRequests as $rr): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3 text-xs">
                    <div class="flex justify-between items-center gap-2">
                        <div class="min-w-0 break-words"><strong class="text-sm text-purple-800"><?= htmlspecialchars($rr['invoice_code']) ?></strong> — Bé <?= htmlspecialchars($rr['patient_name']) ?> · Đề nghị hoàn: <strong class="text-accent"><?= formatMoney($rr['refund_amount']) ?></strong> (<?= htmlspecialchars($rr['refund_method']) ?>)</div>
                        <span class="px-2.5 py-0.5 rounded-full font-bold shrink-0 <?= $rr['status'] === 'pending' ? 'bg-amber-100 text-amber-800' : ($rr['status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') ?>"><?= match ($rr['status']) { 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', default => 'Chờ duyệt' } ?></span>
                    </div>
                    <div class="break-words">Lý do: <strong><?= htmlspecialchars($rr['reason']) ?></strong></div>
                    <?php if ($rr['status'] === 'pending'): ?>
                        <form method="POST" action="index.php?page=admin&action=feedback" class="flex flex-wrap gap-2">
                            <input type="hidden" name="feedback_action" value="decide_refund"><input type="hidden" name="id" value="<?= (int)$rr['id'] ?>">
                            <input type="text" name="admin_note" placeholder="Ghi chú duyệt hoàn tiền..." class="flex-1 min-w-[200px] px-3 py-2 rounded-xl border border-dominant-border">
                            <button type="submit" name="decision" value="approved" <?= ClinicService::permLockAttr('adm_feedback_approve_refund', 'Duyệt / Từ chối hoàn tiền thuốc') ?> class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Duyệt Hoàn Tiền</button>
                            <button type="submit" name="decision" value="rejected" <?= ClinicService::permLockAttr('adm_feedback_approve_refund', 'Duyệt / Từ chối hoàn tiền thuốc') ?> class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold">Từ chối</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; endif; ?>
        </div>
    <?php endif; ?>
</div>
