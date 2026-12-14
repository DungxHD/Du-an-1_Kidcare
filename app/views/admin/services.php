<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php $tab = $currentTab ?? 'services'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=admin&action=services&tab=services" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'services' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Bảng giá Dịch vụ (<?= count($services) ?>)</a>
            <a href="index.php?page=admin&action=services&tab=templates" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'templates' ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-600' ?>">Đơn thuốc mẫu chuẩn (<?= count($templates) ?>)</a>
            <a href="index.php?page=admin&action=supplies" class="px-4 py-2 rounded-xl text-xs font-bold bg-dominant-bg text-accent hover:bg-orange-50">Vật tư y tế tiêu hao →</a>
        </div>
        <button type="button" <?= ClinicService::permLockAttr('adm_services_add', 'Thêm dịch vụ / đơn mẫu') ?> onclick="openModal('<?= $tab === 'templates' ? 'modal-add-tpl' : 'modal-add-srv' ?>')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md">
            + <?= $tab === 'templates' ? 'Thêm Phác Đồ Mẫu' : 'Thêm Dịch Vụ Mới' ?>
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
                        <?php foreach ($services as $s): ?>
                            <tr class="hover:bg-dominant-bg/40 transition">
                                <td class="px-5 py-4"><div class="font-bold text-slate-900"><?= htmlspecialchars($s['name']) ?></div><div class="text-xs text-slate-400"><?= htmlspecialchars($s['code']) ?></div></td>
                                <td class="px-5 py-4 text-xs font-semibold text-secondary"><?= htmlspecialchars($s['category']) ?></td>
                                <td class="px-5 py-4 text-xs"><?= htmlspecialchars($s['room']) ?></td>
                                <td class="px-5 py-4 font-bold text-accent"><?= formatMoney($s['price']) ?></td>
                                <td class="px-5 py-4"><span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $s['active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>"><?= $s['active'] ? 'Đang áp dụng' : 'Tạm ngưng' ?></span></td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                    <button type="button" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt dịch vụ') ?> onclick='kcEditService(<?= json_encode($s, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold">Sửa</button>
                                    <form method="POST" action="index.php?page=admin&action=services" class="inline">
                                        <input type="hidden" name="catalog_action" value="toggle_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_edit', 'Sửa & bật/tắt dịch vụ') ?> class="px-2.5 py-1 rounded-xl border border-dominant-border text-xs font-semibold"><?= $s['active'] ? 'Tắt' : 'Bật' ?></button>
                                    </form>
                                    <form method="POST" action="index.php?page=admin&action=services" class="inline" onsubmit="return confirm('Xóa dịch vụ này?')">
                                        <input type="hidden" name="catalog_action" value="delete_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_delete', 'Xóa dịch vụ / đơn mẫu') ?> class="px-2.5 py-1 rounded-xl border border-red-200 text-red-600 text-xs font-bold">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($templates as $tpl): ?>
                <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-col justify-between gap-4 min-w-0">
                    <div class="space-y-2.5 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-display font-bold text-base text-secondary min-w-0 break-words"><?= htmlspecialchars($tpl['name']) ?></h3>
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold shrink-0"><?= htmlspecialchars($tpl['disease_group']) ?></span>
                        </div>
                        <div class="space-y-1.5 text-xs">
                            <?php foreach ($tpl['medications'] as $tm): ?>
                                <div class="p-2.5 rounded-xl bg-dominant-bg border border-dominant-border flex justify-between gap-2">
                                    <span class="min-w-0 break-words"><strong><?= htmlspecialchars($tm['name']) ?></strong> — <?= htmlspecialchars($tm['usage']) ?></span>
                                    <span class="font-bold text-secondary shrink-0">x<?= (int)$tm['qty'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-xs text-slate-500 italic break-words">Lời dặn: <?= htmlspecialchars($tpl['advice']) ?></div>
                    </div>
                    <form method="POST" action="index.php?page=admin&action=services" onsubmit="return confirm('Xóa phác đồ mẫu này?')">
                        <input type="hidden" name="catalog_action" value="delete_template"><input type="hidden" name="id" value="<?= (int)$tpl['id'] ?>">
                        <button type="submit" <?= ClinicService::permLockAttr('adm_services_delete', 'Xóa dịch vụ / đơn mẫu') ?> class="w-full py-2 rounded-xl border border-red-200 text-red-600 text-xs font-bold hover:bg-red-50">Xóa đơn mẫu</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add / Edit Service Modals -->
<div id="modal-add-srv" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Dịch Vụ Mới</h3><button type="button" data-modal-close="modal-add-srv" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=services" class="space-y-3 text-xs">
            <input type="hidden" name="catalog_action" value="add_service">
            <div><label class="font-bold block mb-1">Tên dịch vụ *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Nhóm</label><select name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Cận lâm sàng">Cận lâm sàng</option><option value="Thủ thuật">Thủ thuật</option><option value="Khám lâm sàng">Khám lâm sàng</option></select></div>
                <div><label class="font-bold block mb-1">Phòng thực hiện</label><input type="text" name="room" value="PK202" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Đơn giá niêm yết (VNĐ) *</label><input type="number" name="price" required value="150000" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Dịch Vụ</button>
        </form>
    </div>
</div>

<div id="modal-edit-srv" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Sửa Bảng Giá Dịch Vụ</h3><button type="button" data-modal-close="modal-edit-srv" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=services" class="space-y-3 text-xs">
            <input type="hidden" name="catalog_action" value="update_service"><input type="hidden" name="id" id="esrv-id">
            <div><label class="font-bold block mb-1">Tên dịch vụ</label><input type="text" name="name" id="esrv-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Nhóm</label><input type="text" name="category" id="esrv-cat" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Phòng</label><input type="text" name="room" id="esrv-room" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Đơn giá (VNĐ)</label><input type="number" name="price" id="esrv-price" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Cập Nhật Giá</button>
        </form>
    </div>
</div>

<div id="modal-add-tpl" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Đơn Thuốc Mẫu</h3><button type="button" data-modal-close="modal-add-tpl" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=services" class="space-y-3 text-xs">
            <input type="hidden" name="catalog_action" value="add_template">
            <div><label class="font-bold block mb-1">Tên phác đồ *</label><input type="text" name="name" required placeholder="VD: Sốt phát ban siêu vi" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Nhóm bệnh</label><input type="text" name="disease_group" value="Nhi tổng quát" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Chọn thuốc 1</label>
                <div class="grid grid-cols-3 gap-2">
                    <select name="med_ids[]" class="col-span-2 px-3 py-2 rounded-xl border border-dominant-border bg-white"><?php foreach ($medications as $m): ?><option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option><?php endforeach; ?></select>
                    <input type="number" name="med_qtys[]" value="6" min="1" class="px-3 py-2 rounded-xl border border-dominant-border text-center">
                </div>
                <input type="hidden" name="med_usages[]" value="Uống theo cân nặng và hướng dẫn bác sĩ">
            </div>
            <div><label class="font-bold block mb-1">Lời dặn mẫu</label><textarea name="advice" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Đơn Thuốc Mẫu</button>
        </form>
    </div>
</div>

<script>
function kcEditService(s) {
    document.getElementById('esrv-id').value = s.id;
    document.getElementById('esrv-name').value = s.name;
    document.getElementById('esrv-cat').value = s.category;
    document.getElementById('esrv-room').value = s.room;
    document.getElementById('esrv-price').value = s.price;
    openModal('modal-edit-srv');
}
</script>
