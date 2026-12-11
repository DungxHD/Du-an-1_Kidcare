<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Hóa đơn khám bệnh — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div>
            <a href="index.php?page=customer&action=account&tab=invoices" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Hồ sơ
            </a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Lịch Sử Hóa Đơn</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Bóc tách minh bạch Tiền khám + Dịch vụ đã dùng + Đơn thuốc &amp; Giá thuốc chi tiết.</p>
            </div>
            <div class="flex gap-3 text-xs">
                <div class="px-4 py-2.5 rounded-2xl bg-white border border-dominant-border shadow-sm">
                    <span class="text-slate-500">Chờ thanh toán:</span>
                    <strong class="text-accent text-sm ml-1"><?= count($pendingInvoices) ?> hóa đơn</strong>
                </div>
                <div class="px-4 py-2.5 rounded-2xl bg-emerald-50 border border-emerald-200">
                    <span class="text-emerald-700">Tổng đã thanh toán:</span>
                    <strong class="text-emerald-800 text-sm ml-1"><?= formatMoney($totalPaid) ?></strong>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <?php if (empty($invoices)): ?>
                <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có hóa đơn viện phí nào.</div>
            <?php else: foreach ($invoices as $inv):
                $isPend = $inv['status'] === 'pending';
                $isPaid = $inv['status'] === 'paid';
            ?>
                <div class="bg-white rounded-3xl p-6 border <?= $isPend ? 'border-orange-300 shadow-md' : 'border-dominant-border shadow-sm' ?> space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-dominant-border">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary text-white text-xs font-bold"><?= htmlspecialchars($inv['id']) ?></span>
                                <span class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($inv['patient']) ?></span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">Bác sĩ: <strong><?= htmlspecialchars($inv['doctor']) ?></strong> · <?= htmlspecialchars($inv['date']) ?></div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold border <?= $isPaid ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($isPend ? 'bg-orange-50 text-accent border-orange-200' : 'bg-slate-100 text-slate-600 border-slate-200') ?>">
                                <?= htmlspecialchars($inv['status_text']) ?>
                            </span>
                            <div class="font-display font-extrabold text-xl text-secondary mt-1"><?= formatMoney($inv['total']) ?></div>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">1. Tiền khám lâm sàng</div>
                            <div class="font-bold text-slate-900 mt-1"><?= formatMoney($inv['exam_fee']) ?></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">2. Dịch vụ CLS &amp; Vật tư (<?= count($inv['services']) ?>)</div>
                            <div class="font-bold text-slate-900 mt-1"><?= formatMoney($inv['service_fee']) ?></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">3. Đơn thuốc quầy Dược (<?= count($inv['medications']) ?>)</div>
                            <div class="font-bold text-slate-900 mt-1"><?= formatMoney($inv['med_fee']) ?></div>
                        </div>
                    </div>

                    <?php if ($isPend): ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <span class="text-xs text-slate-500">Sau khi thanh toán VietQR, đơn thuốc sẽ được kích hoạt ngay sang Quầy Dược.</span>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" onclick="kcOpenPaymentsDetailModal(<?= json_attr($inv) ?>)" class="px-4 py-2 rounded-2xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">Xem chi tiết</button>
                                <button type="button" onclick="kcOpenVietQRPay(<?= json_attr($inv) ?>)"
                                    class="px-5 py-2.5 rounded-2xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md transition flex items-center gap-2 cursor-pointer">
                                    <i data-lucide="qr-code" class="w-4 h-4"></i> Thanh toán VietQR Ngay
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <?php if ($inv['refund_amount'] > 0): ?>
                                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                    Đã hoàn trả: <strong><?= formatMoney($inv['refund_amount']) ?></strong> — <?= htmlspecialchars($inv['refund_status_text']) ?>
                                </div>
                            <?php else: ?>
                                <span class="text-xs text-slate-500">Nhấn để xem đầy đủ dịch vụ đã dùng &amp; đơn thuốc chi tiết.</span>
                            <?php endif; ?>
                            <button type="button" onclick="kcOpenPaymentsDetailModal(<?= json_attr($inv) ?>)" class="px-4 py-2 rounded-xl border border-dominant-border bg-dominant-bg hover:bg-secondary-light text-secondary text-xs font-bold transition cursor-pointer">
                                Xem chi tiết hóa đơn →
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </main>

    <!-- VietQR Modal -->
    <div id="modal-vietqr" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border text-center">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Thanh Toán VietQR — <span id="qr-inv-id"></span></h3>
                <button type="button" data-modal-close="modal-vietqr" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2">
                <img id="qr-img-preview" src="" alt="Mã VietQR Thanh toán" class="w-52 h-52 mx-auto rounded-2xl border border-dominant-border bg-white p-2 object-contain">
                <div class="font-display font-extrabold text-2xl text-accent" id="qr-inv-amount"></div>
                <div class="text-xs text-slate-600">
                    <div>Ngân hàng: <strong><?= htmlspecialchars($settings['vietqr_bank'] ?? 'MB Bank') ?></strong></div>
                    <div>Số TK: <strong class="text-secondary"><?= htmlspecialchars($settings['vietqr_account'] ?? '888866669999') ?></strong></div>
                    <div>Chủ TK: <strong><?= htmlspecialchars($settings['vietqr_owner'] ?? 'KidCare') ?></strong></div>
                </div>
            </div>
            <button type="button" id="qr-confirm-btn" class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-lg transition">
                Xác nhận Đã Chuyển Khoản VietQR
            </button>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <!-- Invoice Detail Modal -->
    <div id="modal-payment-inv-detail" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-dominant-border pb-3">
                <div>
                    <h3 class="font-display font-bold text-lg text-secondary">Chi Tiết Hóa Đơn <span id="pid-inv-code"></span></h3>
                    <div class="text-xs text-slate-500 mt-0.5" id="pid-inv-meta"></div>
                </div>
                <button type="button" data-modal-close="modal-payment-inv-detail" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div id="pid-inv-body" class="space-y-4 text-xs"></div>
        </div>
    </div>

    <script>
    function kcOpenPaymentsDetailModal(inv) {
        if (!inv) return;
        document.getElementById('pid-inv-code').textContent = inv.id || '';
        document.getElementById('pid-inv-meta').textContent = `${inv.patient || ''} · Bác sĩ: ${inv.doctor || '—'} · Ngày: ${inv.paid_at || inv.date || ''}`;
        const services = Array.isArray(inv.services) ? inv.services : [];
        const meds = Array.isArray(inv.medications) ? inv.medications : [];
        const srvRows = services.map((s, idx) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 2}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(s.name || 'Dịch vụ')}${s.result ? `<span class="block text-[11px] text-slate-500">${escapeHtml(s.result)}</span>` : ''}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(s.price || 0)}</td>
            </tr>`).join('');
        const medRows = meds.length ? meds.map((m, idx) => {
            const qty = Math.max(1, parseInt(m.qty, 10) || 1);
            const linePrice = Number(m.price) || 0;
            const unitPrice = (Number(m.unit_price) > 0) ? Number(m.unit_price) : Math.round(linePrice / qty);
            return `<tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${idx + 1}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(m.name || '')}${m.selected === false ? ' <span class="text-[10px] text-amber-700 font-semibold">(Không mua tại quầy)</span>' : ''}</td>
                <td class="py-2 px-3 text-center tabular-nums">${qty} ${escapeHtml(m.unit || '')}</td>
                <td class="py-2 px-3 text-right tabular-nums">${formatMoney(unitPrice)}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(linePrice)}</td>
            </tr>`;
        }).join('') : '<tr><td colspan="5" class="py-3 px-3 text-center text-slate-400">Không có đơn thuốc trong hóa đơn này.</td></tr>';

        document.getElementById('pid-inv-body').innerHTML = `
            <div class="border border-dominant-border rounded-2xl overflow-hidden">
                <div class="px-4 py-2.5 bg-secondary text-white font-bold">1. Phí khám &amp; Dịch vụ đã sử dụng</div>
                <table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Hạng mục</th><th class="py-2 px-3 text-right">Thành tiền</th></tr></thead>
                <tbody>
                    <tr class="border-b border-dominant-border"><td class="py-2 px-3">1</td><td class="py-2 px-3 font-semibold text-secondary">Phí khám lâm sàng</td><td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(inv.exam_fee || 0)}</td></tr>
                    ${srvRows}
                </tbody></table>
            </div>
            <div class="border border-dominant-border rounded-2xl overflow-hidden">
                <div class="px-4 py-2.5 bg-accent text-white font-bold">2. Đơn thuốc &amp; Giá thuốc</div>
                <table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Tên thuốc</th><th class="py-2 px-3 text-center">SL</th><th class="py-2 px-3 text-right">Đơn giá</th><th class="py-2 px-3 text-right">Thành tiền</th></tr></thead>
                <tbody>${medRows}</tbody></table>
            </div>
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex items-center justify-between">
                <span class="font-bold text-slate-700">Tổng thanh toán (${escapeHtml(inv.payment_method || '')})</span>
                <strong class="font-display text-lg text-secondary tabular-nums">${formatMoney(inv.total || 0)}</strong>
            </div>`;
        openModal('modal-payment-inv-detail');
    }

    let activePayId = '';
    function kcOpenVietQRPay(inv) {
        activePayId = inv.id;
        document.getElementById('qr-inv-id').textContent = inv.id;
        document.getElementById('qr-inv-amount').textContent = formatMoney(inv.total);
        const acc = '<?= preg_replace('/\D+/', '', $settings['vietqr_account'] ?? '888866669999') ?>';
        const amt = Math.round(Number(inv.total) || 0);
        document.getElementById('qr-img-preview').src = `https://img.vietqr.io/image/MB-${acc}-compact2.png?amount=${amt}&addInfo=${encodeURIComponent('KidCare ' + inv.id)}`;
        openModal('modal-vietqr');
    }
    document.getElementById('qr-confirm-btn')?.addEventListener('click', async () => {
        if (!activePayId) return;
        try {
            await kcPost('index.php?page=customer&action=pay_invoice', { id: activePayId, method: 'vietqr' });
            showToast('Thanh toán thành công!', 'Đơn thuốc đã được kích hoạt sang Quầy Dược.', 'success');
            setTimeout(() => location.reload(), 800);
        } catch (err) {
            showToast('Lỗi thanh toán', err.message, 'error');
        }
    });
    </script>
</body>
</html>
