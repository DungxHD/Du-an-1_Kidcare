<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<div class="space-y-6">
    <!-- Top Inventory Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Tổng danh mục thuốc</div>
            <div class="font-display font-extrabold text-2xl text-secondary mt-2"><?= (int)$summary['total_meds'] ?> loại</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-amber-200 shadow-sm">
            <div class="text-xs font-semibold text-amber-700">Lô cận hạn (≤ <?= (int)$summary['alert_days'] ?> ngày)</div>
            <div class="font-display font-extrabold text-2xl text-amber-600 mt-2"><?= (int)$summary['near_expiry_count'] ?> lô</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-red-200 shadow-sm">
            <div class="text-xs font-semibold text-red-700">Đã hết hạn / Thiếu định mức</div>
            <div class="font-display font-extrabold text-2xl text-red-600 mt-2"><?= (int)$summary['expired_count'] + (int)$summary['low_stock_count'] ?> cảnh báo</div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-col justify-between gap-2">
            <div>
                <div class="text-xs font-semibold text-slate-500">Giá trị tồn kho ước tính</div>
                <div class="font-display font-extrabold text-xl text-accent-teal mt-1 whitespace-nowrap"><?= formatMoney($summary['total_value']) ?></div>
            </div>
            <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_add', 'Thêm thuốc mới') ?> onclick="openModal('modal-add-med')" class="self-start px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold whitespace-nowrap cursor-pointer">+ Thêm thuốc mới</button>
        </div>
    </div>

    <!-- Active Alerts -->
    <?php if (!empty($summary['alerts'])): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-3xl p-5 space-y-2">
            <div class="font-bold text-sm text-amber-900 flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Cảnh Báo Thuốc Cận Hạn &amp; Tồn Thấp</div>
            <div class="flex flex-wrap gap-2 text-xs">
                <?php foreach ($summary['alerts'] as $al): ?>
                    <span class="px-3 py-1.5 rounded-2xl bg-white border border-amber-200 text-amber-900 font-medium">
                        <strong><?= htmlspecialchars($al['med_name']) ?></strong> (<?= htmlspecialchars($al['lot_no']) ?>): <?= htmlspecialchars($al['detail']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Medications & Multi-Lot Variants Container -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <!-- Header + Live Search + Page Size Selector (giống ảnh: Xem [10 ▾] mục) -->
        <div class="p-5 border-b border-dominant-border space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display font-bold text-base text-secondary">Danh Mục Thuốc &amp; Lô Nhập</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_add', 'Thêm thuốc mới') ?> onclick="openModal('modal-add-med')" class="px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer">+ Thêm thuốc mới</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <!-- Dropdown số lượng hiển thị: mặc định 10, chọn 15/25/50/100 -->
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <span>Xem</span>
                    <select id="med-page-size" onchange="kcChangeMedPageSize(this.value)" class="px-3 py-2 rounded-xl border border-dominant-border bg-white font-bold text-slate-800 focus:outline-none focus:border-secondary cursor-pointer">
                        <option value="10" selected>10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span>mục</span>
                </div>

                <!-- Live Search theo từng chữ cái người dùng nhập -->
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="relative flex-1 sm:w-80">
                        <input type="text" id="med-live-search" oninput="kcFilterMeds()" placeholder="Gõ chữ cái tên thuốc, mã thuốc, hoạt chất..." class="w-full pl-9 pr-3 py-2 rounded-xl border border-dominant-border text-xs sm:text-sm focus:outline-none focus:border-secondary">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>
                    <button type="button" onclick="kcFilterMeds()" class="px-4 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer shrink-0">Tìm kiếm</button>
                </div>
            </div>
        </div>

        <!-- Medications List -->
        <div class="divide-y divide-dominant-border" id="med-list-container">
            <?php foreach ($medications as $m):
                $mid = (int)$m['id'];
                $searchBlob = mb_strtolower(($m['code'] ?? '') . ' ' . ($m['name'] ?? '') . ' ' . ($m['active_ingredient'] ?? '') . ' ' . ($m['group'] ?? ''), 'UTF-8');
            ?>
                <div id="med-card-<?= $mid ?>" class="med-row p-5 space-y-3 hover:bg-dominant-bg/20 transition"
                     data-name="<?= htmlspecialchars(mb_strtolower($m['name'] ?? '', 'UTF-8')) ?>"
                     data-code="<?= htmlspecialchars(mb_strtolower($m['code'] ?? '', 'UTF-8')) ?>"
                     data-search="<?= htmlspecialchars($searchBlob) ?>">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($m['code']) ?></span>
                                <h3 id="med-name-<?= $mid ?>" class="font-bold text-base text-slate-900"><?= htmlspecialchars($m['name']) ?></h3>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold"><?= count($m['lots']) ?> lô nhập</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1">
                                <span>Hoạt chất: <strong id="med-active-<?= $mid ?>"><?= htmlspecialchars($m['active_ingredient']) ?></strong> · Nhóm: <span id="med-group-<?= $mid ?>"><?= htmlspecialchars($m['group']) ?></span> · Giá bán: <strong id="med-price-<?= $mid ?>" class="text-accent"><?= formatMoney($m['price_sell']) ?> / <?= htmlspecialchars($m['default_unit']) ?></strong></span>
                                <span id="med-sched-wrap-<?= $mid ?>" class="<?= !empty($m['scheduled_date_vn']) ? '' : 'hidden' ?> inline-flex items-center gap-1.5 text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 font-semibold">
                                        Từ <span class="med-sched-date"><?= htmlspecialchars((string)($m['scheduled_date_vn'] ?? '')) ?></span>: <strong class="med-sched-price"><?= !empty($m['scheduled_price']) ? formatMoney((float)$m['scheduled_price']) : '' ?></strong>
                                    </span>
                                    <button type="button" onclick="kcCancelMedSchedule(<?= $mid ?>)" class="text-rose-600 hover:underline font-bold cursor-pointer">Hủy</button>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-3 py-1 rounded-full font-bold <?= $m['status'] === 'available' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>">
                                Tổng tồn: <?= (int)$m['stock_qty'] ?> <span id="med-unit-badge-<?= $mid ?>"><?= htmlspecialchars($m['default_unit']) ?></span>
                            </span>
                            <button type="button" id="med-edit-btn-<?= $mid ?>" <?= ClinicService::permLockAttr('adm_pharmacy_edit', 'Sửa thông tin & giá bán thuốc') ?> onclick="kcOpenEditMed(<?= json_attr($m) ?>)" class="px-3 py-1.5 rounded-xl border border-dominant-border hover:bg-dominant-bg text-slate-700 font-bold transition cursor-pointer">Sửa thuốc / Giá</button>
                            <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_import', 'Nhập lô thuốc') ?> onclick="kcOpenImportForMed(<?= $mid ?>, '<?= htmlspecialchars($m['code'], ENT_QUOTES) ?>')" class="px-3 py-1.5 rounded-xl bg-secondary-light hover:bg-secondary text-secondary hover:text-white font-bold transition cursor-pointer">+ Nhập lô</button>
                        </div>
                    </div>

                    <!-- Biến thể lô cùng Mã thuốc: Chỉ hiển thị 1 thẻ thông tin lô đang chọn, click chip biến thể để chuyển -->
                    <?php if (empty($m['lots'])): ?>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dashed border-dominant-border text-xs text-slate-400">Chưa có lô nhập nào cho mã <?= htmlspecialchars($m['code']) ?>.</div>
                    <?php else:
                        $medId = (int)$m['id'];
                    ?>
                        <div class="space-y-2.5 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <label for="med-var-select-<?= $medId ?>" class="text-[11px] font-semibold text-slate-500">Chọn lô nhập:</label>
                                <select id="med-var-select-<?= $medId ?>"
                                        onchange="kcSelectLotVariant(<?= $medId ?>, Number(this.value))"
                                        class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-secondary cursor-pointer">
                                    <?php foreach ($m['lots'] as $lIdx => $l): ?>
                                        <option value="<?= $lIdx ?>" <?= $lIdx === 0 ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($l['lot_no']) ?> · HSD: <?= htmlspecialchars($l['expiry']) ?> · Tồn: <?= (int)$l['qty'] ?> <?= htmlspecialchars($m['default_unit']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php foreach ($m['lots'] as $lIdx => $l): ?>
                                <div class="med-var-panel-<?= $medId ?> <?= $lIdx === 0 ? '' : 'hidden' ?> p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                        <div class="font-bold text-slate-900">
                                            <span class="text-secondary"><?= htmlspecialchars($m['code']) ?></span>
                                            <span class="text-slate-400 mx-1">·</span>
                                            <span><?= htmlspecialchars($l['lot_no']) ?></span>
                                        </div>
                                        <div class="text-slate-600">HSD: <strong class="text-slate-900"><?= htmlspecialchars($l['expiry']) ?></strong></div>
                                        <div class="text-slate-600">Tồn lô này: <strong class="text-secondary"><?= (int)$l['qty'] ?> <?= htmlspecialchars($m['default_unit']) ?></strong></div>
                                    </div>
                                    <div class="flex gap-1.5 shrink-0">
                                        <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_edit', 'Sửa thuốc & lô') ?> onclick='kcOpenEditLot(<?= $medId ?>, <?= json_encode($l, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl bg-white border border-dominant-border hover:border-secondary font-semibold cursor-pointer">Sửa</button>
                                        <button type="button" <?= ClinicService::permLockAttr('adm_pharmacy_dispose', 'Xuất hủy / Xóa lô') ?> onclick="kcOpenDisposeLot(<?= $medId ?>, <?= (int)($l['id'] ?? 0) ?>, '<?= htmlspecialchars($l['lot_no'], ENT_QUOTES) ?>', <?= (int)$l['qty'] ?>)" class="px-3 py-1.5 rounded-xl bg-red-50 border border-red-200 text-red-600 hover:bg-red-100 font-bold cursor-pointer">Hủy</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="med-empty-state" class="hidden p-8 text-center text-xs text-slate-500">Không tìm thấy thuốc nào khớp với từ khóa tìm kiếm.</div>

        <!-- Pagination Bar -->
        <div class="px-5 py-4 border-t border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div id="med-page-info" class="text-slate-600 font-medium"></div>
            <div class="flex items-center gap-2">
                <button type="button" id="med-prev-btn" onclick="kcMedPage(-1)" class="kc-page-btn">← Trước</button>
                <span id="med-page-num" class="font-bold text-secondary px-2">1</span>
                <button type="button" id="med-next-btn" onclick="kcMedPage(1)" class="kc-page-btn">Sau →</button>
            </div>
        </div>
    </div>

    <!-- Disposal Audit Logs -->
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
        <h3 class="font-display font-bold text-base text-secondary">Nhật Ký Xuất Hủy Thuốc</h3>
        <?php if (empty($disposalLogs)): ?>
            <p class="text-xs text-slate-400">Chưa có phiếu xuất hủy nào.</p>
        <?php else: ?>
            <div class="space-y-2 text-xs">
                <?php foreach ($disposalLogs as $dl): ?>
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border flex justify-between items-center gap-2">
                        <div class="min-w-0 break-words"><strong><?= htmlspecialchars($dl['med_name']) ?></strong> (<?= htmlspecialchars($dl['lot_no']) ?>) — SL hủy: <strong class="text-red-600"><?= (int)$dl['qty'] ?></strong> · Lý do: <?= htmlspecialchars($dl['reason']) ?></div>
                        <span class="text-slate-400 shrink-0"><?= htmlspecialchars($dl['disposed_at']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Medication Modal (Nhập tự do bất kỳ thuốc mới nào, không bị giới hạn) -->
<div id="modal-add-med" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Thuốc Mới Vào Danh Mục</h3><button type="button" data-modal-close="modal-add-med" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="med_action" value="add_med">
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Tên thuốc / Biệt dược *</label><input type="text" name="name" required placeholder="VD: Hapacol 250mg, Cefixim..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Mã thuốc (để trống tự sinh)</label><input type="text" name="code" placeholder="VD: MED-099" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Hoạt chất chính *</label><input type="text" name="active_ingredient" required placeholder="VD: Paracetamol..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div>
                    <label class="font-bold block mb-1">Nhóm thuốc</label>
                    <input type="text" name="group" list="med-group-list" value="Nhi khoa" placeholder="Nhập nhóm thuốc bất kỳ..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                    <datalist id="med-group-list">
                        <option value="Hạ sốt - Giảm đau">
                        <option value="Kháng sinh Nhi">
                        <option value="Hô hấp - Long đờm">
                        <option value="Tiêu hóa - Men vi sinh">
                        <option value="Vitamin & Khoáng chất">
                        <option value="Chống dị ứng">
                    </datalist>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="font-bold block mb-1">Đơn vị tính</label>
                    <input type="text" name="default_unit" list="med-unit-list" value="Gói" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm">
                    <datalist id="med-unit-list"><option value="Gói"><option value="Chai"><option value="Viên"><option value="Ống"><option value="Hộp"><option value="Tuýp"></datalist>
                </div>
                <div>
                    <label class="font-bold block mb-1">Dạng bào chế</label>
                    <select name="dosage_form" class="w-full px-2.5 py-2.5 rounded-xl border border-dominant-border text-xs bg-white">
                        <option value="BOT_PHA_HON_DICH">Bột pha / Gói</option>
                        <option value="SIRO_NUOC">Siro / Dung dịch</option>
                        <option value="VIEN_NEN">Viên nén / Nang</option>
                        <option value="ONG_UONG">Ống uống / Xịt</option>
                    </select>
                </div>
                <div><label class="font-bold block mb-1">Giá bán (VNĐ) *</label><input type="number" name="price_sell" required value="15000" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="font-bold block mb-1">Ngày nhập lô đầu</label><input type="date" name="import_date" value="<?= date('Y-m-d') ?>" class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
                <div><label class="font-bold block mb-1">Hạn sử dụng</label><input type="date" name="expiry" value="<?= date('Y-m-d', strtotime('+365 days')) ?>" class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
                <div><label class="font-bold block mb-1">SL nhập đầu</label><input type="number" name="qty" value="50" min="0" class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Lưu Thuốc Mới Vào Kho</button>
        </form>
    </div>
</div>

<!-- Import Lot Modal (Chung Mã thuốc, chỉ khác ngày nhập & HSD) -->
<div id="modal-import-lot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Nhập Lô Thuốc Mới</h3><button type="button" data-modal-close="modal-import-lot" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="med_action" value="import_lot">
            <div>
                <label class="font-bold block mb-1">Chọn thuốc</label>
                <select name="med_id" id="imp-med-id" onchange="kcUpdateImpCode()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    <?php foreach ($medications as $m): ?>
                        <option value="<?= (int)$m['id'] ?>" data-code="<?= htmlspecialchars($m['code']) ?>">[<?= htmlspecialchars($m['code']) ?>] <?= htmlspecialchars($m['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="text-[11px] text-secondary font-semibold mt-1">Mã thuốc giữ nguyên: <strong id="imp-shared-code"></strong></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày nhập lô *</label><input type="date" name="import_date" required value="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Hạn sử dụng *</label><input type="date" name="expiry" required value="<?= date('Y-m-d', strtotime('+300 days')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Số lượng nhập *</label><input type="number" name="qty" min="1" required value="50" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số lô / Ghi chú (tùy chọn)</label><input type="text" name="lot_no" placeholder="Để trống = theo ngày nhập" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Xác Nhận Nhập Lô</button>
        </form>
    </div>
</div>

<!-- Edit Lot Modal -->
<div id="modal-edit-lot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Lô Thuốc</h3><button type="button" data-modal-close="modal-edit-lot" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="med_action" value="update_lot">
            <input type="hidden" name="med_id" id="el-med-id">
            <input type="hidden" name="lot_id" id="el-lot-id">
            <input type="hidden" name="old_lot_no" id="el-old-lot">
            <div><label class="font-bold block mb-1">Số lô / Ngày nhập</label><input type="text" name="lot_no" id="el-lot-no" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Hạn dùng</label><input type="date" name="expiry" id="el-expiry" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Số lượng tồn</label><input type="number" name="qty" id="el-qty" min="0" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu Thay Đổi</button>
        </form>
    </div>
</div>

<!-- Edit Medication & Scheduled Price Modal -->
<div id="modal-edit-med" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Sửa Thông Tin &amp; Giá Bán Thuốc <span id="em-code-lbl" class="text-sm font-semibold text-slate-400"></span></h3>
            <button type="button" data-modal-close="modal-edit-med" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="form-edit-med" method="POST" action="index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="med_action" value="update_med">
            <input type="hidden" name="id" id="em-id">
            <div><label class="font-bold block mb-1">Tên thuốc / Biệt dược *</label><input type="text" name="name" id="em-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Hoạt chất chính *</label><input type="text" name="active_ingredient" id="em-active" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Nhóm thuốc</label><input type="text" name="group" id="em-group" list="med-group-list" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="font-bold block mb-1">Đơn vị tính</label><input type="text" name="default_unit" id="em-unit" list="med-unit-list" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div>
                    <label class="font-bold block mb-1">Dạng bào chế</label>
                    <select name="dosage_form" id="em-form" class="w-full px-2.5 py-2.5 rounded-xl border border-dominant-border text-xs bg-white">
                        <option value="BOT_PHA_HON_DICH">Bột pha / Gói</option>
                        <option value="SIRO_NUOC">Siro / Dung dịch</option>
                        <option value="VIEN_NEN">Viên nén / Nang</option>
                        <option value="ONG_UONG">Ống uống / Xịt</option>
                    </select>
                </div>
                <div><label class="font-bold block mb-1">Giá bán mới (VNĐ) *</label><input type="number" name="price_sell" id="em-price" min="0" step="500" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm font-bold text-accent"></div>
            </div>
            <div><label class="font-bold block mb-1">Hướng dẫn sử dụng mặc định</label><input type="text" name="default_usage" id="em-usage" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <p class="text-[11px] text-amber-700 font-medium">Thông tin thuốc cập nhật ngay; nếu thay đổi <strong>Giá bán</strong>, mức giá mới sẽ tự động áp dụng từ <strong>00:00 ngày hôm sau</strong> (giữ nguyên giá hôm nay &amp; đơn/hóa đơn cũ).</p>
            <button type="submit" id="btn-save-edit-med" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Lưu Cập Nhật (Không Reload)</button>
        </form>
    </div>
</div>

<!-- Dispose Lot Modal -->
<div id="modal-dispose-lot" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-red-700">Xuất Hủy Lô Thuốc — <span id="dl-lot-lbl"></span></h3><button type="button" data-modal-close="modal-dispose-lot" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="med_action" value="dispose_lot">
            <input type="hidden" name="med_id" id="dl-med-id">
            <input type="hidden" name="lot_id" id="dl-lot-id">
            <input type="hidden" name="lot_no" id="dl-lot-no">
            <div><label class="font-bold block mb-1">Số lượng xuất hủy</label><input type="number" name="qty" id="dl-qty" min="1" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Lý do xuất hủy *</label><input type="text" name="reason" required value="Cận date / Hết hạn sử dụng" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-red-600 text-white font-bold text-sm cursor-pointer">Xác Nhận Xuất Hủy</button>
        </form>
    </div>
</div>

<script>
let kcMedPageSize = 10;
let kcMedCurPage = 1;

function kcNormVi(s) {
    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
}

function kcRenderMedList() {
    const qRaw = (document.getElementById('med-live-search')?.value || '').trim().toLowerCase();
    const qNorm = kcNormVi(qRaw);
    const allRows = Array.from(document.querySelectorAll('.med-row'));
    const matched = allRows.filter(r => {
        if (!qRaw) return true;
        const hay = r.dataset.search || '';
        return hay.includes(qRaw) || kcNormVi(hay).includes(qNorm);
    });

    const total = matched.length;
    const totalPages = Math.max(1, Math.ceil(total / kcMedPageSize));
    if (kcMedCurPage > totalPages) kcMedCurPage = totalPages;
    if (kcMedCurPage < 1) kcMedCurPage = 1;

    const start = (kcMedCurPage - 1) * kcMedPageSize;
    const end = start + kcMedPageSize;

    allRows.forEach(r => r.classList.add('hidden'));
    matched.slice(start, end).forEach(r => r.classList.remove('hidden'));

    document.getElementById('med-empty-state')?.classList.toggle('hidden', total > 0);
    const infoEl = document.getElementById('med-page-info');
    if (infoEl) {
        infoEl.textContent = total === 0
            ? 'Không có loại thuốc nào phù hợp.'
            : `Đang hiển thị ${start + 1} – ${Math.min(end, total)} trên tổng ${total} loại thuốc`;
    }
    const pageNumEl = document.getElementById('med-page-num');
    if (pageNumEl) pageNumEl.textContent = `${kcMedCurPage} / ${totalPages}`;
    const prevBtn = document.getElementById('med-prev-btn');
    const nextBtn = document.getElementById('med-next-btn');
    if (prevBtn) prevBtn.disabled = kcMedCurPage <= 1;
    if (nextBtn) nextBtn.disabled = kcMedCurPage >= totalPages;
}

function kcFilterMeds() {
    kcMedCurPage = 1;
    kcRenderMedList();
}

function kcChangeMedPageSize(val) {
    kcMedPageSize = parseInt(val, 10) || 10;
    kcMedCurPage = 1;
    kcRenderMedList();
}

function kcMedPage(delta) {
    kcMedCurPage += delta;
    kcRenderMedList();
}

function kcUpdateImpCode() {
    const sel = document.getElementById('imp-med-id');
    const opt = sel?.options[sel.selectedIndex];
    const lbl = document.getElementById('imp-shared-code');
    if (lbl && opt) lbl.textContent = opt.dataset.code || '';
}

function kcOpenImportModalDefault() {
    kcUpdateImpCode();
    openModal('modal-import-lot');
}

function kcOpenImportForMed(medId, code) {
    const sel = document.getElementById('imp-med-id');
    if (sel) sel.value = medId;
    const lbl = document.getElementById('imp-shared-code');
    if (lbl) lbl.textContent = code || '';
    openModal('modal-import-lot');
}

function kcOpenEditLot(medId, lot) {
    document.getElementById('el-med-id').value = medId;
    document.getElementById('el-lot-id').value = lot.id || 0;
    document.getElementById('el-old-lot').value = lot.lot_no;
    document.getElementById('el-lot-no').value = lot.lot_no;
    document.getElementById('el-expiry').value = lot.expiry;
    document.getElementById('el-qty').value = lot.qty;
    openModal('modal-edit-lot');
}

function kcOpenDisposeLot(medId, lotId, lotNo, qty) {
    document.getElementById('dl-lot-lbl').textContent = lotNo;
    document.getElementById('dl-med-id').value = medId;
    document.getElementById('dl-lot-id').value = lotId;
    document.getElementById('dl-lot-no').value = lotNo;
    document.getElementById('dl-qty').value = qty;
    openModal('modal-dispose-lot');
}

function kcSelectLotVariant(medId, idx) {
    document.querySelectorAll('.med-var-panel-' + medId).forEach((p, i) => {
        p.classList.toggle('hidden', i !== idx);
    });
}

const kcMedsStore = {};
function kcOpenEditMed(m) {
    const cur = kcMedsStore[Number(m.id)] || m;
    kcMedsStore[Number(cur.id)] = cur;
    document.getElementById('em-id').value = cur.id;
    document.getElementById('em-code-lbl').textContent = cur.code ? ('(' + cur.code + ')') : '';
    document.getElementById('em-name').value = cur.name || '';
    document.getElementById('em-active').value = cur.active_ingredient || '';
    document.getElementById('em-group').value = cur.group || 'Nhi khoa';
    document.getElementById('em-unit').value = cur.default_unit || 'Gói';
    document.getElementById('em-form').value = cur.dosage_form || 'BOT_PHA_HON_DICH';
    document.getElementById('em-price').value = cur.scheduled_price !== null && cur.scheduled_price !== undefined ? cur.scheduled_price : (cur.price_sell || 0);
    document.getElementById('em-usage').value = cur.default_usage || '';
    openModal('modal-edit-med');
}

function kcApplyMedDom(m) {
    if (!m || !m.id) return;
    const mid = Number(m.id);
    kcMedsStore[mid] = m;
    const card = document.getElementById('med-card-' + mid);
    const nameEl = document.getElementById('med-name-' + mid);
    const actEl = document.getElementById('med-active-' + mid);
    const grpEl = document.getElementById('med-group-' + mid);
    const priceEl = document.getElementById('med-price-' + mid);
    const unitBadge = document.getElementById('med-unit-badge-' + mid);
    const schedWrap = document.getElementById('med-sched-wrap-' + mid);
    if (nameEl) nameEl.textContent = m.name || '';
    if (actEl) actEl.textContent = m.active_ingredient || '';
    if (grpEl) grpEl.textContent = m.group || '';
    if (priceEl) priceEl.textContent = formatMoney(m.price_sell || 0) + ' / ' + (m.default_unit || 'Gói');
    if (unitBadge) unitBadge.textContent = m.default_unit || 'Gói';
    if (card) {
        card.dataset.name = String(m.name || '').toLowerCase();
        card.dataset.search = [m.code, m.name, m.active_ingredient, m.group].join(' ').toLowerCase();
    }
    if (schedWrap) {
        if (m.scheduled_date_vn && m.scheduled_price !== null && m.scheduled_price !== undefined) {
            schedWrap.querySelector('.med-sched-date').textContent = m.scheduled_date_vn;
            schedWrap.querySelector('.med-sched-price').textContent = formatMoney(m.scheduled_price);
            schedWrap.classList.remove('hidden');
        } else {
            schedWrap.classList.add('hidden');
        }
    }
    const editBtn = document.getElementById('med-edit-btn-' + mid);
    if (editBtn) {
        editBtn.onclick = () => kcOpenEditMed(kcMedsStore[mid]);
    }
}

async function kcCancelMedSchedule(mid) {
    try {
        const res = await kcPost('index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy&ajax=1', {
            med_action: 'cancel_scheduled_price',
            id: mid,
            ajax: '1'
        });
        if (res.medication) kcApplyMedDom(res.medication);
        showToast('Đã hủy lịch giá', res.message || 'Đã hủy lịch hẹn đổi giá bán thuốc.', 'info');
    } catch (err) {
        showToast('Lỗi', err.message || 'Không thể hủy lịch hẹn đổi giá.', 'error');
    }
}

document.getElementById('form-edit-med')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn-save-edit-med');
    const oldTxt = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Đang lưu...'; }
    try {
        const fd = new FormData(e.target);
        fd.set('ajax', '1');
        const res = await kcPost('index.php?page=<?= htmlspecialchars($currentPortal ?? 'admin') ?>&action=pharmacy&ajax=1', fd);
        if (res.medication) kcApplyMedDom(res.medication);
        closeModal('modal-edit-med');
        showToast('Thành công', res.message || 'Đã cập nhật thông tin thuốc.', 'success');
    } catch (err) {
        showToast('Lỗi', err.message || 'Không thể lưu cập nhật thuốc.', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = oldTxt; }
    }
});

document.addEventListener('DOMContentLoaded', () => {
    kcRenderMedList();
    kcUpdateImpCode();
});
</script>
