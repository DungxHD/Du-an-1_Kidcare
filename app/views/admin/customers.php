<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <input type="search" oninput="kcFilterCustomers(this.value)" placeholder="Tìm phụ huynh, SĐT hoặc tên bé..." class="px-4 py-2.5 rounded-xl border border-dominant-border text-sm w-72">
        <button type="button" onclick="openModal('modal-add-cust')" class="px-4 py-2.5 rounded-xl bg-accent text-white text-xs font-bold shadow-md">+ Thêm Phụ Huynh</button>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        <?php foreach ($customers as $cu):
            $isAct = ($cu['status'] ?? 'active') === 'active';
        ?>
            <div class="cust-card bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4" data-search="<?= htmlspecialchars(mb_strtolower($cu['full_name'] . ' ' . $cu['phone'] . ' ' . implode(' ', array_column($cu['children'], 'name')))) ?>">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($cu['code']) ?></span>
                            <h3 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($cu['full_name']) ?></h3>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            SĐT: <strong><?= htmlspecialchars($cu['phone']) ?></strong>
                            · <?= htmlspecialchars($cu['gender'] ?? 'Nữ') ?><?= !empty($cu['dob']) ? ' · Sinh ' . htmlspecialchars(ClinicService::toVnDate((string)$cu['dob'])) : '' ?>
                            <?= !empty($cu['email']) ? ' · ' . htmlspecialchars($cu['email']) : '' ?>
                        </div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($cu['address']) ?></div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $isAct ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>"><?= $isAct ? 'Hoạt động' : 'Tạm khóa' ?></span>
                </div>

                <!-- Children List -->
                <div class="space-y-2 pt-3 border-t border-dominant-border text-xs">
                    <div class="flex items-center justify-between font-bold text-slate-500">
                        <span>HỒ SƠ BỆNH NHI (<?= count($cu['children']) ?>)</span>
                        <button type="button" onclick="kcOpenAddChildAdmin(<?= (int)$cu['id'] ?>, '<?= htmlspecialchars($cu['full_name']) ?>')" class="text-accent hover:underline">+ Thêm bé</button>
                    </div>
                    <?php foreach ($cu['children'] as $ch): ?>
                        <div class="p-2.5 rounded-xl bg-dominant-bg border border-dominant-border flex justify-between items-center gap-2">
                            <div class="min-w-0 break-words">
                                <strong class="text-slate-900"><?= htmlspecialchars($ch['name']) ?></strong> (<?= htmlspecialchars($ch['gender'] ?? 'Nam') ?> · <?= htmlspecialchars($ch['dob'] ?: $ch['age']) ?> · <?= htmlspecialchars($ch['weight']) ?> kg)
                                <div class="text-[11px] text-slate-500 break-words">Dị ứng: <?= htmlspecialchars($ch['allergy']) ?></div>
                            </div>
                            <form method="POST" action="index.php?page=admin&action=customers" onsubmit="return confirm('Xóa hồ sơ bé này?')" class="shrink-0">
                                <input type="hidden" name="customer_action" value="delete_child"><input type="hidden" name="customer_id" value="<?= (int)$cu['id'] ?>"><input type="hidden" name="child_id" value="<?= (int)$ch['id'] ?>">
                                <button type="submit" class="text-red-600 font-bold hover:underline">Xóa</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-wrap gap-2 pt-2 border-t border-dominant-border text-xs">
                    <button type="button" onclick='kcEditCust(<?= json_encode($cu, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-dominant-border font-semibold">Sửa PH</button>
                    <form method="POST" action="index.php?page=admin&action=customers" class="inline">
                        <input type="hidden" name="customer_action" value="toggle_status"><input type="hidden" name="id" value="<?= (int)$cu['id'] ?>">
                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-amber-200 text-amber-700 font-bold"><?= $isAct ? 'Khóa TK' : 'Mở TK' ?></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Customer Modal -->
<div id="modal-add-cust" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Tài Khoản Phụ Huynh</h3><button type="button" data-modal-close="modal-add-cust" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=customers" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="add_customer">
            <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="full_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"><option value="Nữ">Nữ</option><option value="Nam">Nam</option></select></div>
            </div>
            <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Tạo Khách Hàng</button>
        </form>
    </div>
</div>

<!-- Edit Customer Modal -->
<div id="modal-edit-cust" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Phụ Huynh</h3><button type="button" data-modal-close="modal-edit-cust" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=customers" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="update_customer"><input type="hidden" name="id" id="ec-id">
            <div><label class="font-bold block mb-1">Họ tên</label><input type="text" name="full_name" id="ec-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">SĐT</label><input type="tel" name="phone" id="ec-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" id="ec-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" id="ec-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"><option value="Nữ">Nữ</option><option value="Nam">Nam</option></select></div>
            </div>
            <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" id="ec-email" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" id="ec-addr" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Lưu Cập Nhật</button>
        </form>
    </div>
</div>

<!-- Add Child to Customer Modal -->
<div id="modal-add-cust-child" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg text-secondary">Thêm Bé cho <span id="ac-parent-lbl"></span></h3><button type="button" data-modal-close="modal-add-cust-child" class="p-1"><i data-lucide="x" class="w-5 h-5"></i></button></div>
        <form method="POST" action="index.php?page=admin&action=customers" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="add_child"><input type="hidden" name="customer_id" id="ac-cust-id">
            <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" max="<?= date('Y-m-d') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" name="weight" value="12" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Mã số định danh</label><input type="text" name="national_id" placeholder="Tùy chọn..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Tiền sử dị ứng</label><input type="text" name="allergy" placeholder="Không ghi nhận" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu Hồ Sơ Bé</button>
        </form>
    </div>
</div>

<script>
function kcFilterCustomers(q) {
    const n = (q || '').trim().toLowerCase();
    document.querySelectorAll('.cust-card').forEach(el => el.classList.toggle('hidden', n !== '' && !el.dataset.search.includes(n)));
}
function kcEditCust(c) {
    document.getElementById('ec-id').value = c.id;
    document.getElementById('ec-name').value = c.full_name;
    document.getElementById('ec-phone').value = c.phone;
    document.getElementById('ec-dob').value = c.dob || '';
    document.getElementById('ec-gender').value = c.gender === 'Nam' ? 'Nam' : 'Nữ';
    document.getElementById('ec-email').value = c.email || '';
    document.getElementById('ec-addr').value = c.address || '';
    openModal('modal-edit-cust');
}
function kcOpenAddChildAdmin(cid, name) {
    document.getElementById('ac-cust-id').value = cid;
    document.getElementById('ac-parent-lbl').textContent = name;
    openModal('modal-add-cust-child');
}
</script>
