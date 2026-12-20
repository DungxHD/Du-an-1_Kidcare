<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php $tab = $currentTab ?? 'clinic'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=admin&action=settings&tab=clinic" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'clinic' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Thông tin Phòng khám &amp; Lịch khám</a>
            <a href="index.php?page=admin&action=settings&tab=payment" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'payment' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Cấu hình VietQR</a>
            <a href="index.php?page=admin&action=settings&tab=notify" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'notify' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">SMS / Zalo ZNS</a>
        </div>
        <form method="POST" action="index.php?page=admin&action=settings" onsubmit="return confirm('Khôi phục cài đặt mặc định?')">
            <?= csrf_field() ?>
            <input type="hidden" name="settings_action" value="reset"><input type="hidden" name="return_tab" value="<?= htmlspecialchars($tab) ?>">
            <button type="submit" class="px-4 py-2 rounded-xl border border-dominant-border text-xs font-bold text-slate-600 hover:bg-slate-100">Khôi phục mặc định</button>
        </form>
    </div>

    <form method="POST" action="index.php?page=admin&action=settings" class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-5 max-w-3xl text-xs">
        <?= csrf_field() ?>
        <input type="hidden" name="settings_action" value="save">
        <input type="hidden" name="return_tab" value="<?= htmlspecialchars($tab) ?>">

        <?php if ($tab === 'clinic'): ?>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="font-bold block mb-1">Tên phòng khám</label><input type="text" name="clinic_name" value="<?= htmlspecialchars($settings['clinic_name'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giấy phép hoạt động</label><input type="text" name="license_no" value="<?= htmlspecialchars($settings['license_no'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Hotline CSKH</label><input type="text" name="phone" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" value="<?= htmlspecialchars($settings['email'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" value="<?= htmlspecialchars($settings['address'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid sm:grid-cols-3 gap-3 pt-3 border-t border-dominant-border">
                <div>
                    <label class="font-bold block mb-1">Khung giờ Ca sáng</label>
                    <input type="text" name="morning_hours" value="<?= htmlspecialchars($settings['morning_hours'] ?? '08:00 - 11:00') ?>" placeholder="08:00 - 11:00" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm font-semibold">
                </div>
                <div>
                    <label class="font-bold block mb-1">Khung giờ Ca chiều</label>
                    <input type="text" name="afternoon_hours" value="<?= htmlspecialchars($settings['afternoon_hours'] ?? '14:00 - 17:00') ?>" placeholder="14:00 - 17:00" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm font-semibold">
                </div>
                <div>
                    <label class="font-bold block mb-1">Khung giờ Ca tối</label>
                    <input type="text" name="evening_hours" value="<?= htmlspecialchars($settings['evening_hours'] ?? '18:00 - 20:00') ?>" placeholder="18:00 - 20:00" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm font-semibold">
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 pt-3 border-t border-dominant-border">
                <div><label class="font-bold block mb-1">Phí khám mặc định</label><input type="number" name="exam_fee" value="<?= htmlspecialchars($settings['exam_fee'] ?? '200000') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Thời lượng khung giờ (phút)</label><input type="number" name="slot_minutes" value="<?= htmlspecialchars($settings['slot_minutes'] ?? '60') ?>" min="15" max="120" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Tự vắng mặt sau (phút)</label><input type="number" name="no_show_grace_minutes" value="<?= htmlspecialchars($settings['no_show_grace_minutes'] ?? '30') ?>" min="5" max="120" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Cảnh báo cận hạn (ngày)</label><input type="number" name="fefo_alert_days" value="<?= htmlspecialchars($settings['fefo_alert_days'] ?? '60') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ngưỡng tồn kho thấp</label><input type="number" name="low_stock_threshold" value="<?= htmlspecialchars($settings['low_stock_threshold'] ?? '20') ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
            </div>
        <?php elseif ($tab === 'payment'): ?>
            <label class="flex items-center gap-2 font-bold text-sm text-secondary"><input type="checkbox" name="vietqr_enabled" value="1" <?= !empty($settings['vietqr_enabled']) ? 'checked' : '' ?> class="w-4 h-4 accent-secondary"> Kích hoạt Thanh toán VietQR tự động</label>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="font-bold block mb-1">Ngân hàng</label>
                    <select name="vietqr_bank_code" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                        <?php $curBankCode = strtoupper(trim((string)($settings['vietqr_bank_code'] ?? 'TPB'))); ?>
                        <?php foreach (ClinicService::vietqrBankList() as $bCode => $bLabel): ?>
                            <option value="<?= htmlspecialchars($bCode) ?>" <?= $curBankCode === $bCode ? 'selected' : '' ?>><?= htmlspecialchars($bLabel) ?> (<?= htmlspecialchars($bCode) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Chọn đúng ngân hàng để logo trên mã QR hiển thị chính xác — không gõ tay.</p>
                </div>
                <div><label class="font-bold block mb-1">Số tài khoản</label><input type="text" name="vietqr_account" value="<?= htmlspecialchars($settings['vietqr_account'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm font-bold"></div>
            </div>
            <div><label class="font-bold block mb-1">Chủ tài khoản</label><input type="text" name="vietqr_owner" value="<?= htmlspecialchars($settings['vietqr_owner'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>

            <div class="pt-4 mt-2 border-t border-dominant-border space-y-3">
                <div>
                    <div class="font-bold text-sm text-secondary">Tự động xác nhận đã nhận tiền (Webhook SePay)</div>
                    <p class="text-[11px] text-slate-500 mt-0.5">Khi bật, hệ thống tự phát hiện giao dịch chuyển khoản đúng số tiền &amp; đúng mã hóa đơn, đánh dấu hóa đơn "Đã thanh toán" ngay mà không cần thu ngân bấm xác nhận tay.</p>
                </div>
                <div>
                    <label class="font-bold block mb-1">URL Webhook (khai báo trong SePay &rarr; Công ty &rarr; Webhooks)</label>
                    <input type="text" readonly onclick="this.select()" value="<?= htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') . '/index.php?page=webhook&action=sepay') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-dominant-bg font-mono text-[11px]">
                </div>
                <div>
                    <label class="font-bold block mb-1">SePay Webhook API Token</label>
                    <input type="text" name="sepay_webhook_token" value="<?= htmlspecialchars($settings['sepay_webhook_token'] ?? '') ?>" placeholder="Dán Token tạo trong SePay khi cấu hình Webhook" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm font-mono">
                    <p class="text-[11px] text-slate-400 mt-1">Token này phải khớp với giá trị bạn cấu hình trong Header "Authorization: Apikey ..." của Webhook bên SePay.</p>
                </div>
            </div>
        <?php else: ?>
            <label class="flex items-center gap-2 font-bold text-sm text-secondary"><input type="checkbox" name="zns_enabled" value="1" <?= !empty($settings['zns_enabled']) ? 'checked' : '' ?> class="w-4 h-4 accent-secondary"> Bật tự động gửi nhắc hẹn Zalo ZNS &amp; SMS</label>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="font-bold block mb-1">Zalo OA ID</label><input type="text" name="zns_oa_id" value="<?= htmlspecialchars($settings['zns_oa_id'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SMS Brandname</label><input type="text" name="sms_brandname" value="<?= htmlspecialchars($settings['sms_brandname'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
        <?php endif; ?>

        <button type="submit" class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-md">Lưu Cấu Hình</button>
    </form>
</div>
