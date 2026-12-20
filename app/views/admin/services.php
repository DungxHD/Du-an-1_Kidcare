<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php $tab = (($currentTab ?? 'services') === 'supplies') ? 'supplies' : 'services'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=admin&action=services&tab=services" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $tab === 'services' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">Bảng giá Dịch vụ (<?= count($services) ?>)</a>
            <a href="index.php?page=admin&action=services&tab=supplies" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $tab === 'supplies' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">Kho Vật tư Y tế (<?= count($supplies) ?>)</a>
        </div>
        <button type="button" <?= ClinicService::permLockAttr('adm_services_add', 'Thêm dịch vụ / vật tư mới') ?> onclick="openModal('<?= $tab === 'supplies' ? 'modal-add-sup' : 'modal-add-srv' ?>')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md cursor-pointer">
            + <?= $tab === 'supplies' ? 'Thêm Vật Tư Mới' : 'Thêm Dịch Vụ Mới' ?>
        </button>
    </div>

    <?php if ($tab === 'services'): ?>
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-5 py-3.5">Mã &amp; Tên Dịch Vụ</th>
                            <th class="px-5 py-3.5">Nhóm</th>
                            <th class="px-5 py-3.5">Phòng Thực Hiện</th>
                            <th class="px-5 py-3.5">Đơn Giá</th>
                            <th class="px-5 py-3.5">Trạng thái</th>
                            <th class="px-5 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($services as $s): $sid = (int)$s['id']; ?>
                            <tr id="srv-row-<?= $sid ?>" class="hover:bg-dominant-bg/40 transition">
                                <td class="px-5 py-4"><div id="srv-name-<?= $sid ?>" class="font-bold text-slate-900"><?= htmlspecialchars($s['name']) ?></div><div class="text-xs text-slate-400"><?= htmlspecialchars($s['code']) ?></div></td>
                                <td id="srv-cat-<?= $sid ?>" class="px-5 py-4 text-xs font-semibold text-secondary"><?= htmlspecialchars($s['category']) ?></td>
                                <td id="srv-room-<?= $sid ?>" class="px-5 py-4 text-xs"><?= htmlspecialchars($s['room']) ?></td>
                                <td class="px-5 py-4">
                                    <div id="srv-price-<?= $sid ?>" class="font-bold text-accent"><?= formatMoney($s['price']) ?></div>
                                    <div id="srv-sched-wrap-<?= $sid ?>" class="<?= !empty($s['scheduled_date_vn']) ? '' : 'hidden' ?> mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 font-semibold">
                                            Từ <span class="srv-sched-date"><?= htmlspecialchars((string)($s['scheduled_date_vn'] ?? '')) ?></span>: <strong class="srv-sched-price"><?= !empty($s['scheduled_price']) ? formatMoney((float)$s['scheduled_price']) : '' ?></strong>
                                        </span>
                                        <button type="button" onclick="kcCancelServiceSchedule(<?= $sid ?>)" class="text-rose-600 hover:underline font-bold cursor-pointer">Hủy</button>
                                    </div>
                                </td>
                                <td class="px-5 py-4"><span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $s['active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>"><?= $s['active'] ? 'Đang áp dụng' : 'Tạm ngưng' ?></span></td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                    <button type="button" id="srv-edit-btn-<?= $sid ?>" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt dịch vụ / vật tư') ?> onclick="kcEditService(<?= json_attr($s) ?>)" class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold cursor-pointer">Sửa</button>
                                    <form method="POST" action="index.php?page=admin&action=services" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="catalog_action" value="toggle_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt dịch vụ / vật tư') ?> class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold cursor-pointer"><?= $s['active'] ? 'Tắt' : 'Bật' ?></button>
                                    </form>
                                    <form method="POST" action="index.php?page=admin&action=services" class="inline" onsubmit="return confirm('Xóa dịch vụ này?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="catalog_action" value="delete_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_delete', 'Xóa dịch vụ / vật tư') ?> class="px-2.5 py-1 rounded-xl border border-red-200 text-red-600 text-xs font-bold cursor-pointer">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-4 py-3.5">Mã &amp; Tên Vật Tư</th>
                            <th class="px-3.5 py-3.5">Nhóm</th>
                            <th class="px-3.5 py-3.5 whitespace-nowrap">Kho / ĐVT</th>
                            <th class="px-3.5 py-3.5 whitespace-nowrap">Đơn giá tham khảo</th>
                            <th class="px-3.5 py-3.5 whitespace-nowrap">Trạng thái</th>
                            <th class="px-4 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php foreach ($supplies as $sp): ?>
                            <tr class="hover:bg-dominant-bg/40 transition">
                                <td class="px-4 py-3.5"><div class="font-bold text-slate-900"><?= htmlspecialchars($sp['name']) ?></div><div class="text-xs text-slate-400"><?= htmlspecialchars($sp['code']) ?></div></td>
                                <td class="px-3.5 py-3.5 text-xs font-semibold text-secondary whitespace-nowrap"><?= htmlspecialchars($sp['category']) ?></td>
                                <td class="px-3.5 py-3.5 text-xs whitespace-nowrap"><strong><?= (int)$sp['stock'] ?></strong> <?= htmlspecialchars($sp['unit']) ?></td>
                                <td class="px-3.5 py-3.5 font-bold text-accent whitespace-nowrap"><?= formatMoney($sp['price']) ?></td>
                                <td class="px-3.5 py-3.5 whitespace-nowrap"><span class="px-2.5 py-0.5 rounded-full text-xs font-bold whitespace-nowrap <?= $sp['active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>"><?= $sp['active'] ? 'Đang dùng' : 'Ngưng dùng' ?></span></td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <button type="button" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt dịch vụ / vật tư') ?> onclick="kcEditSupply(<?= json_attr($sp) ?>)" class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold cursor-pointer">Sửa</button>
                                    <form method="POST" action="index.php?page=admin&action=services&tab=supplies" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="catalog_action" value="toggle_supply"><input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt dịch vụ / vật tư') ?> class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold cursor-pointer"><?= $sp['active'] ? 'Tắt' : 'Bật' ?></button>
                                    </form>
                                    <form method="POST" action="index.php?page=admin&action=services&tab=supplies" class="inline" onsubmit="return confirm('Xóa vật tư này?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="catalog_action" value="delete_supply"><input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_delete', 'Xóa dịch vụ / vật tư') ?> class="px-2.5 py-1 rounded-xl border border-red-200 text-red-600 text-xs font-bold cursor-pointer">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Add / Edit Service Modals -->
<div id="modal-add-srv" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Dịch Vụ Mới</h3><button type="button" data-modal-close="modal-add-srv" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=services" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="catalog_action" value="add_service">
            <div><label class="font-bold block mb-1">Tên dịch vụ *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Nhóm</label><select name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Cận lâm sàng">Cận lâm sàng</option><option value="Thủ thuật">Thủ thuật</option><option value="Khám lâm sàng">Khám lâm sàng</option></select></div>
                <div><label class="font-bold block mb-1">Phòng thực hiện</label><input type="text" name="room" value="PK202" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Đơn giá niêm yết (VNĐ) *</label><input type="number" name="price" required value="150000" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm cursor-pointer">Lưu Dịch Vụ</button>
        </form>
    </div>
</div>

<div id="modal-edit-srv" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Sửa Bảng Giá Dịch Vụ</h3><button type="button" data-modal-close="modal-edit-srv" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form id="form-edit-srv" method="POST" action="index.php?page=admin&action=services" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="catalog_action" value="update_service"><input type="hidden" name="id" id="esrv-id">
            <div><label class="font-bold block mb-1">Tên dịch vụ</label><input type="text" name="name" id="esrv-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Nhóm</label><input type="text" name="category" id="esrv-cat" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Phòng</label><input type="text" name="room" id="esrv-room" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div>
                <label class="font-bold block mb-1">Đơn giá mới (VNĐ)</label>
                <input type="number" name="price" id="esrv-price" min="0" step="1000" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                <p class="text-[11px] text-amber-700 mt-1 font-medium">Thông tin tên/nhóm/phòng áp dụng ngay; nếu đổi đơn giá, giá mới sẽ tự động có hiệu lực từ <strong>00:00 ngày hôm sau</strong> (giữ nguyên giá hôm nay &amp; lịch sử khám cũ).</p>
            </div>
            <button type="submit" id="btn-save-edit-srv" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu Cập Nhật (Không Reload)</button>
        </form>
    </div>
</div>

<!-- Add / Edit Supply Modals -->
<div id="modal-add-sup" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Vật Tư Tiêu Hao</h3><button type="button" data-modal-close="modal-add-sup" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=services&tab=supplies" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="catalog_action" value="add_supply">
            <div><label class="font-bold block mb-1">Tên vật tư *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Nhóm</label><input type="text" name="category" value="Thủ thuật" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Đơn vị</label><input type="text" name="unit" value="Bộ" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Đơn giá (VNĐ)</label><input type="number" name="price" value="25000" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Tồn kho</label><input type="number" name="stock" value="100" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm cursor-pointer">Lưu Vật Tư</button>
        </form>
    </div>
</div>

<div id="modal-edit-sup" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Sửa Vật Tư Y Tế</h3><button type="button" data-modal-close="modal-edit-sup" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=services&tab=supplies" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="catalog_action" value="update_supply"><input type="hidden" name="id" id="esp-id">
            <div><label class="font-bold block mb-1">Tên vật tư</label><input type="text" name="name" id="esp-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Nhóm</label><input type="text" name="category" id="esp-cat" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Đơn vị</label><input type="text" name="unit" id="esp-unit" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Đơn giá</label><input type="number" name="price" id="esp-price" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Tồn kho</label><input type="number" name="stock" id="esp-stock" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu Cập Nhật</button>
        </form>
    </div>
</div>

<script>
const kcServicesStore = {};
function kcEditService(s) {
    const cur = kcServicesStore[Number(s.id)] || s;
    kcServicesStore[Number(cur.id)] = cur;
    document.getElementById('esrv-id').value = cur.id;
    document.getElementById('esrv-name').value = cur.name || '';
    document.getElementById('esrv-cat').value = cur.category || '';
    document.getElementById('esrv-room').value = cur.room || '';
    document.getElementById('esrv-price').value = cur.scheduled_price !== null && cur.scheduled_price !== undefined ? cur.scheduled_price : (cur.price || 0);
    openModal('modal-edit-srv');
}
function kcApplyServiceDom(s) {
    if (!s || !s.id) return;
    const sid = Number(s.id);
    kcServicesStore[sid] = s;
    const nameEl = document.getElementById('srv-name-' + sid);
    const catEl = document.getElementById('srv-cat-' + sid);
    const roomEl = document.getElementById('srv-room-' + sid);
    const priceEl = document.getElementById('srv-price-' + sid);
    const schedWrap = document.getElementById('srv-sched-wrap-' + sid);
    if (nameEl) nameEl.textContent = s.name || '';
    if (catEl) catEl.textContent = s.category || '';
    if (roomEl) roomEl.textContent = s.room || '';
    if (priceEl) priceEl.textContent = formatMoney(s.price || 0);
    if (schedWrap) {
        if (s.scheduled_date_vn && s.scheduled_price !== null && s.scheduled_price !== undefined) {
            schedWrap.querySelector('.srv-sched-date').textContent = s.scheduled_date_vn;
            schedWrap.querySelector('.srv-sched-price').textContent = formatMoney(s.scheduled_price);
            schedWrap.classList.remove('hidden');
        } else {
            schedWrap.classList.add('hidden');
        }
    }
    const editBtn = document.getElementById('srv-edit-btn-' + sid);
    if (editBtn) {
        editBtn.onclick = () => kcEditService(kcServicesStore[sid]);
    }
}
async function kcCancelServiceSchedule(sid) {
    try {
        const res = await kcPost('index.php?page=admin&action=services&ajax=1', {
            catalog_action: 'cancel_scheduled_price',
            id: sid,
            ajax: '1'
        });
        if (res.service) kcApplyServiceDom(res.service);
        showToast('Đã hủy lịch giá', res.message || 'Đã hủy lịch hẹn đổi giá.', 'info');
    } catch (err) {
        showToast('Lỗi', err.message || 'Không thể hủy lịch hẹn đổi giá.', 'error');
    }
}
document.getElementById('form-edit-srv')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn-save-edit-srv');
    const oldTxt = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Đang lưu...'; }
    try {
        const fd = new FormData(e.target);
        fd.set('ajax', '1');
        const res = await kcPost('index.php?page=admin&action=services&ajax=1', fd);
        if (res.service) kcApplyServiceDom(res.service);
        closeModal('modal-edit-srv');
        showToast('Thành công', res.message || 'Đã cập nhật dịch vụ.', 'success');
    } catch (err) {
        showToast('Lỗi', err.message || 'Không thể lưu cập nhật dịch vụ.', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = oldTxt; }
    }
});
function kcEditSupply(sp) {
    document.getElementById('esp-id').value = sp.id;
    document.getElementById('esp-name').value = sp.name;
    document.getElementById('esp-cat').value = sp.category;
    document.getElementById('esp-unit').value = sp.unit;
    document.getElementById('esp-price').value = sp.price;
    document.getElementById('esp-stock').value = sp.stock;
    openModal('modal-edit-sup');
}
</script>
