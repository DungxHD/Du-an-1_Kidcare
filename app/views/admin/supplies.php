<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display font-bold text-lg text-secondary">Quản Trị Vật Tư Y Tế Tiêu Hao</h2>
            <p class="text-xs text-slate-500 mt-0.5">Quản lý danh mục, đơn giá và tồn kho vật tư y tế tiêu hao.</p>
        </div>
        <button type="button" <?= ClinicService::permLockAttr('adm_services_add', 'Thêm vật tư mới') ?> onclick="openModal('modal-add-sup')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md">+ Thêm Vật Tư Mới</button>
    </div>

    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold">
                    <tr>
                        <th class="px-4 py-3">Mã &amp; Tên Vật Tư</th>
                        <th class="px-3.5 py-3">Nhóm</th>
                        <th class="px-3.5 py-3 whitespace-nowrap">Kho / ĐVT</th>
                        <th class="px-3.5 py-3 whitespace-nowrap">Đơn giá</th>
                        <th class="px-3.5 py-3 whitespace-nowrap">Trạng thái</th>
                        <th class="px-4 py-3 text-right">Thao tác</th>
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
                                <button type="button" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt vật tư') ?> onclick="kcEditSupply(<?= json_attr($sp) ?>)" class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold">Sửa</button>
                                <form method="POST" action="index.php?page=admin&action=supplies" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="catalog_action" value="toggle_supply"><input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
                                    <button type="submit" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt vật tư') ?> class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold"><?= $sp['active'] ? 'Tắt' : 'Bật' ?></button>
                                </form>
                                <form method="POST" action="index.php?page=admin&action=supplies" class="inline" onsubmit="return confirm('Xóa vật tư này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="catalog_action" value="delete_supply"><input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
                                    <button type="submit" <?= ClinicService::permLockAttr('adm_services_delete', 'Xóa vật tư') ?> class="px-2.5 py-1 rounded-xl border border-red-200 text-red-600 text-xs font-bold">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Supply Modals -->
<div id="modal-add-sup" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Vật Tư Tiêu Hao</h3><button type="button" data-modal-close="modal-add-sup" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=supplies" class="space-y-3 text-xs">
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
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Vật Tư</button>
        </form>
    </div>
</div>

<div id="modal-edit-sup" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Sửa Vật Tư Y Tế</h3><button type="button" data-modal-close="modal-edit-sup" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=supplies" class="space-y-3 text-xs">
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
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Lưu Cập Nhật</button>
        </form>
    </div>
</div>

<script>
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
