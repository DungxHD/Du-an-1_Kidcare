<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kiddiecare_head.php'; ?>
    <title>Hồ sơ Bệnh nhi &amp; Sổ Tiêm chủng — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div>
            <a href="index.php?page=customer&action=account&tab=children" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Hồ sơ
            </a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Hồ Sơ Bệnh Nhi &amp; Sổ Tiêm Chủng</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Quản lý cân nặng, tiền sử dị ứng và các mũi vắc-xin của từng bé (đồng bộ trực tiếp với bác sĩ).</p>
            </div>
            <button type="button" onclick="openModal('modal-add-child')" class="px-5 py-2.5 rounded-2xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md transition flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Thêm hồ sơ bé
            </button>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <?php if (empty($children)): ?>
                <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có hồ sơ bé. Nhấn "Thêm hồ sơ bé" để tạo mới.</div>
            <?php else: foreach ($children as $c): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <span class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-bold flex items-center justify-center"><?= htmlspecialchars($c['avatar']) ?></span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="font-display font-bold text-lg text-slate-900"><?= htmlspecialchars($c['name']) ?></h2>
                                    <span class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold whitespace-nowrap shrink-0"><?= htmlspecialchars($c['code']) ?></span>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($c['gender']) ?> · Sinh <?= htmlspecialchars($c['dob']) ?> (<?= htmlspecialchars($c['age']) ?>)</div>
                            </div>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" onclick='kcEditChild(<?= json_encode($c, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold text-secondary hover:bg-secondary-light">Sửa</button>
                            <button type="button" onclick="kcDeleteChild(<?= (int)$c['id'] ?>)" class="px-3 py-1.5 rounded-xl border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Cân nặng</div>
                            <div class="font-bold text-base text-secondary mt-0.5"><?= htmlspecialchars($c['weight']) ?> kg</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Chiều cao</div>
                            <div class="font-bold text-base text-secondary mt-0.5"><?= htmlspecialchars($c['height']) ?> cm</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Nhóm máu</div>
                            <div class="font-bold text-base text-slate-800 mt-0.5"><?= htmlspecialchars($c['blood_type'] ?? 'O+') ?></div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl text-xs space-y-1 <?= empty($c['allergies_list']) ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800' ?>">
                        <div><strong>Tiền sử dị ứng:</strong> <?= htmlspecialchars($c['allergy']) ?></div>
                        <div><strong>Bệnh nền / Lưu ý:</strong> <?= htmlspecialchars($c['condition']) ?></div>
                    </div>

                    <!-- Vaccination Ledger -->
                    <div class="pt-3 border-t border-dominant-border space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Sổ Tiêm Chủng (<?= count($c['vaccines'] ?? []) ?> mũi)</div>
                            <button type="button" onclick="kcOpenAddVaccine(<?= (int)$c['id'] ?>, '<?= htmlspecialchars($c['name']) ?>')" class="text-xs font-bold text-accent hover:underline">+ Ghi mũi tiêm</button>
                        </div>
                        <?php if (empty($c['vaccines'])): ?>
                            <div class="text-xs text-slate-400 italic">Chưa ghi nhận mũi tiêm nào.</div>
                        <?php else: ?>
                            <div class="space-y-1.5">
                                <?php foreach ($c['vaccines'] as $v): ?>
                                    <div class="px-3 py-2 rounded-xl bg-dominant-bg/60 border border-dominant-border flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-semibold text-slate-800"><?= htmlspecialchars($v['name']) ?></span>
                                            <span class="text-slate-500"> · <?= htmlspecialchars($v['dose']) ?></span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= str_contains($v['status'], 'Sắp') ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' ?>">
                                            <?= htmlspecialchars($v['date']) ?> · <?= htmlspecialchars($v['status']) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </main>

    <!-- Add Child Modal -->
    <div id="modal-add-child" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Thêm Hồ Sơ Bệnh Nhi</h3>
                <button type="button" data-modal-close="modal-add-child" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="form-add-child" class="space-y-3 text-xs">
                <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" name="weight" value="12" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Chiều cao (cm)</label><input type="number" step="0.5" name="height" value="85" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                </div>
                <div><label class="font-bold block mb-1">Tiền sử dị ứng thuốc/thức ăn</label><input type="text" name="allergy" placeholder="VD: Không ghi nhận / Dị ứng Penicillin" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Bệnh nền</label><input type="text" name="condition" placeholder="VD: Không có / Hen phế quản nhẹ" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm mt-2">Lưu hồ sơ bé</button>
            </form>
        </div>
    </div>

    <!-- Edit Child Modal -->
    <div id="modal-edit-child" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Hồ Sơ Bé</h3>
                <button type="button" data-modal-close="modal-edit-child" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="form-edit-child" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="edit-child-id">
                <div><label class="font-bold block mb-1">Họ tên bé</label><input type="text" name="name" id="edit-child-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" name="weight" id="edit-child-weight" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Chiều cao (cm)</label><input type="number" step="0.5" name="height" id="edit-child-height" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                </div>
                <div><label class="font-bold block mb-1">Dị ứng</label><input type="text" name="allergy" id="edit-child-allergy" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Bệnh nền</label><input type="text" name="condition" id="edit-child-condition" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Cập nhật thông tin</button>
            </form>
        </div>
    </div>

    <!-- Add Vaccine Modal -->
    <div id="modal-add-vaccine" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Ghi Nhận Mũi Tiêm — <span id="vac-child-title"></span></h3>
                <button type="button" data-modal-close="modal-add-vaccine" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="form-add-vaccine" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="vac-child-id">
                <div><label class="font-bold block mb-1">Tên Vắc-xin *</label><input type="text" name="name" required placeholder="VD: 6 trong 1 Hexaxim / Phế cầu Synflorix" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Mũi số</label><input type="text" name="dose" placeholder="VD: Mũi 2" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Ngày tiêm *</label><input type="date" name="date" required value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm">Lưu mũi tiêm</button>
            </form>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    document.getElementById('form-add-child')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=add_child', new FormData(e.target));
            showToast('Thành công', 'Đã thêm hồ sơ bé vào hệ thống.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    function kcEditChild(c) {
        document.getElementById('edit-child-id').value = c.id;
        document.getElementById('edit-child-name').value = c.name;
        document.getElementById('edit-child-weight').value = c.weight;
        document.getElementById('edit-child-height').value = c.height;
        document.getElementById('edit-child-allergy').value = c.allergy;
        document.getElementById('edit-child-condition').value = c.condition;
        openModal('modal-edit-child');
    }
    document.getElementById('form-edit-child')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=update_child', new FormData(e.target));
            showToast('Thành công', 'Đã cập nhật thông tin bé.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    async function kcDeleteChild(id) {
        if (!confirm('Xác nhận xóa hồ sơ bệnh nhi này? (Chỉ xóa được khi chưa phát sinh bệnh án ràng buộc)')) return;
        try {
            const res = await kcPost('index.php?page=customer&action=delete_child', { id });
            if (res.success) {
                showToast('Đã xóa', 'Hồ sơ đã được xóa.', 'success');
                setTimeout(() => location.reload(), 600);
            } else {
                showToast('Không thể xóa', 'Bé đã có lịch sử khám bệnh trong SQL.', 'warning');
            }
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    }
    function kcOpenAddVaccine(id, name) {
        document.getElementById('vac-child-id').value = id;
        document.getElementById('vac-child-title').textContent = name;
        openModal('modal-add-vaccine');
    }
    document.getElementById('form-add-vaccine')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=add_vaccine', new FormData(e.target));
            showToast('Thành công', 'Đã cập nhật sổ tiêm chủng của bé.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    </script>
</body>
</html>
