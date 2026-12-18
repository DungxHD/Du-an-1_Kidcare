<?php
$danh_sach_hang_cho = $danh_sach_hang_cho ?? [];
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$danh_sach_buong_kham = $danh_sach_buong_kham ?? [];
?>
<div class="space-y-6">
    <?php if (!empty($thong_bao_tam['noi_dung'])): ?>
        <div class="p-4 rounded-2xl border text-xs sm:text-sm font-semibold <?= !empty($thong_bao_tam['thanh_cong']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <?= htmlspecialchars((string)$thong_bao_tam['noi_dung']) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-lg text-secondary">Điều Phối Hàng Chờ Khám Trong Ngày</h2>
                <p class="text-xs text-slate-500">Gọi bệnh nhi vào phòng, chuyển buồng khám, đổi bác sĩ hoặc hủy lượt khám.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-xs">
                <button type="button" onclick="kcLocHangCho('tat_ca', this)" class="hc-filter px-3 py-1.5 rounded-xl bg-secondary text-white font-bold cursor-pointer">Tất cả (<?= count($danh_sach_hang_cho) ?>)</button>
                <button type="button" onclick="kcLocHangCho('waiting', this)" class="hc-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer">Chờ khám</button>
                <button type="button" onclick="kcLocHangCho('in-progress', this)" class="hc-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer">Đang khám</button>
                <button type="button" onclick="kcLocHangCho('done', this)" class="hc-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer">Hoàn tất</button>
                <button type="button" onclick="kcLocHangCho('cancelled', this)" class="hc-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer">Đã hủy</button>
            </div>
        </div>

        <?php if (empty($danh_sach_hang_cho)): ?>
            <div class="p-8 rounded-2xl bg-dominant-bg text-center text-xs text-slate-500">Hiện chưa có lượt khám nào trong ngày.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-dominant-bg text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Số thứ tự</th>
                            <th class="px-4 py-3">Bệnh nhi</th>
                            <th class="px-4 py-3">Bác sĩ &amp; Buồng</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác điều phối</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($danh_sach_hang_cho as $luot):
                            $tt = (string)($luot['status'] ?? 'waiting');
                        ?>
                            <tr class="hc-row hover:bg-dominant-bg/40" data-status="<?= htmlspecialchars($tt) ?>">
                                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full bg-secondary text-white font-bold"><?= htmlspecialchars((string)$luot['number']) ?></span></td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$luot['patient_name']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)$luot['phone']) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800"><?= htmlspecialchars((string)$luot['doctor']) ?></div>
                                    <div class="text-slate-500"><?= htmlspecialchars((string)($luot['room'] ?? '')) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full font-bold text-[11px] <?= $tt === 'in-progress' ? 'bg-amber-100 text-amber-800' : ($tt === 'cancelled' ? 'bg-red-50 text-red-700' : ($tt === 'waiting' ? 'bg-secondary-light text-secondary' : 'bg-emerald-50 text-emerald-700')) ?>">
                                        <?= htmlspecialchars((string)($luot['status_text'] ?? $tt)) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <?php if ($tt === 'waiting'): ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Gọi vào phòng khám') ?> onclick="kcDoiTrangThaiHc('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>', 'goi_vao_phong')" class="px-2.5 py-1.5 rounded-lg bg-secondary text-white font-bold cursor-pointer">Gọi khám</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Bắt đầu khám') ?> onclick="kcDoiTrangThaiHc('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>', 'bat_dau_kham')" class="px-2.5 py-1.5 rounded-lg bg-amber-500 text-white font-bold cursor-pointer">Bắt đầu</button>
                                        <?php elseif ($tt === 'in-progress'): ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_checkin', 'Hoàn tất lượt khám') ?> onclick="kcDoiTrangThaiHc('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>', 'hoan_tat')" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer">Hoàn tất</button>
                                        <?php endif; ?>
                                        <?php if ($tt === 'waiting' || $tt === 'in-progress'): ?>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Chuyển buồng khám') ?> onclick="kcMoChuyenBuong('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-dominant-bg border border-dominant-border text-slate-700 font-bold cursor-pointer">Đổi buồng</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Đổi bác sĩ') ?> onclick="kcMoDoiBs('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-secondary-light text-secondary font-bold cursor-pointer">Đổi bác sĩ</button>
                                            <button type="button" <?= ClinicService::permLockAttr('stf_reception_queue_ops', 'Hủy lượt khám') ?> onclick="kcMoHuyLuot('<?= htmlspecialchars((string)$luot['number'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-700 font-bold cursor-pointer">Hủy</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Hộp thoại Chuyển buồng -->
<div id="modal-chuyen-buong" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Chuyển Buồng Khám</h3>
        <form id="form-chuyen-buong" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="so_thu_tu" id="cb-so-thu-tu">
            <div>
                <label class="block font-bold mb-1">Chọn buồng khám mới *</label>
                <select name="buong_kham" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border bg-white">
                    <?php foreach ($danh_sach_buong_kham as $b): ?>
                        <option value="<?= htmlspecialchars((string)($b['code'] ?? $b['name'])) ?>"><?= htmlspecialchars((string)$b['name']) ?> (<?= htmlspecialchars((string)($b['doctor'] ?? '')) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-chuyen-buong')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Lưu chuyển buồng</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Đổi bác sĩ -->
<div id="modal-doi-bs" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-secondary">Đổi Bác Sĩ Phụ Trách</h3>
        <form id="form-doi-bs" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="so_thu_tu" id="q-dbs-stt">
            <div>
                <label class="block font-bold mb-1">Chọn bác sĩ mới *</label>
                <select name="bac_si_moi" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border bg-white">
                    <?php foreach ($danh_sach_bac_si as $bs): ?>
                        <option value="<?= htmlspecialchars((string)$bs['name']) ?>"><?= htmlspecialchars((string)$bs['name']) ?> (<?= htmlspecialchars((string)($bs['status_text'] ?? '')) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">Ghi chú chuyển ca</label>
                <input type="text" name="ghi_chu" class="w-full px-3 py-2 rounded-xl border border-dominant-border">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-doi-bs')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Xác nhận đổi</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại Hủy lượt -->
<div id="modal-huy-luot-q" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <h3 class="font-display font-bold text-lg text-red-700">Hủy Lượt Khám</h3>
        <form id="form-huy-luot-q" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="so_thu_tu" id="q-hl-stt">
            <div>
                <label class="block font-bold mb-1">Lý do hủy *</label>
                <textarea name="ly_do_huy" rows="2" required class="w-full px-3 py-2 rounded-xl border border-dominant-border"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-huy-luot-q')" class="px-4 py-2 rounded-xl border border-dominant-border font-bold cursor-pointer">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold cursor-pointer">Xác nhận hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
function kcLocHangCho(trangThai, nut) {
    document.querySelectorAll('.hc-filter').forEach((b) => {
        b.className = 'hc-filter px-3 py-1.5 rounded-xl bg-dominant-bg text-slate-700 font-bold cursor-pointer';
    });
    nut.className = 'hc-filter px-3 py-1.5 rounded-xl bg-secondary text-white font-bold cursor-pointer';
    document.querySelectorAll('.hc-row').forEach((tr) => {
        const tt = tr.dataset.status || '';
        const khop = (trangThai === 'tat_ca') || (tt === trangThai) || (trangThai === 'done' && (tt === 'done' || tt === 'waiting_payment' || tt === 'paid'));
        tr.classList.toggle('hidden', !khop);
    });
}

async function kcDoiTrangThaiHc(soThuTu, thaoTac) {
    try {
        const res = await kcPost('index.php?page=staff&action=doi_trang_thai_hang_cho', { so_thu_tu: soThuTu, thao_tac: thaoTac });
        showToast('Thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcMoChuyenBuong(stt) { document.getElementById('cb-so-thu-tu').value = stt; openModal('modal-chuyen-buong'); }
document.getElementById('form-chuyen-buong')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=chuyen_buong_kham', new FormData(this));
        showToast('Thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcMoDoiBs(stt) { document.getElementById('q-dbs-stt').value = stt; openModal('modal-doi-bs'); }
document.getElementById('form-doi-bs')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=doi_bac_si_hang_cho', new FormData(this));
        showToast('Thành công', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});

function kcMoHuyLuot(stt) { document.getElementById('q-hl-stt').value = stt; openModal('modal-huy-luot-q'); }
document.getElementById('form-huy-luot-q')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=huy_luot_kham', new FormData(this));
        showToast('Đã hủy lượt', res.thong_bao || res.message, 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
