<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Hồ sơ Bệnh nhi — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div>
            <a href="index.php?page=customer&action=account&tab=children" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Cổng Phụ huynh
            </a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Hồ Sơ Bệnh Nhi</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Thông tin y tế cố định (tên, ngày sinh, giới tính, dị ứng, bệnh nền). Chỉ số cân nặng/chiều cao tự đồng bộ sau mỗi lần khám thực tế tại quầy.</p>
            </div>
            <button type="button" onclick="openModal('modal-add-child')" class="px-5 py-2.5 rounded-2xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md transition flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Thêm hồ sơ bé
            </button>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <?php if (empty($children)): ?>
                <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có hồ sơ bé. Nhấn "Thêm hồ sơ bé" để tạo mới (hoặc đặt lịch trước và bổ sung sau tại quầy).</div>
            <?php else: foreach ($children as $c): ?>
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <span class="w-12 h-12 rounded-2xl bg-secondary text-white font-display font-bold flex items-center justify-center"><?= htmlspecialchars($c['avatar']) ?></span>
                            <div>
                                <h2 class="font-display font-bold text-lg text-slate-900"><?= htmlspecialchars($c['name']) ?></h2>
                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($c['gender']) ?> · Sinh <?= htmlspecialchars($c['dob']) ?> (<?= htmlspecialchars($c['age']) ?>)</div>
                            </div>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" onclick='kcEditChild(<?= json_encode($c, JSON_UNESCAPED_UNICODE) ?>)' class="px-3 py-1.5 rounded-xl border border-dominant-border text-xs font-semibold text-secondary hover:bg-secondary-light">Sửa</button>
                            <button type="button" onclick="kcDeleteChild(<?= (int)$c['id'] ?>)" class="px-3 py-1.5 rounded-xl border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                            <div class="text-slate-500">Cân nặng</div>
                            <div class="font-bold text-base text-secondary mt-0.5"><?= !empty($c['weight']) ? htmlspecialchars($c['weight']) . ' kg' : 'Chưa cập nhật' ?></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                            <div class="text-slate-500">Chiều cao</div>
                            <div class="font-bold text-base text-secondary mt-0.5"><?= !empty($c['height']) ? htmlspecialchars($c['height']) . ' cm' : 'Chưa cập nhật' ?></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border">
                            <div class="text-slate-500">Lần khám hoàn tất</div>
                            <div class="font-bold text-base text-slate-800 mt-0.5"><?= (int)($c['visit_count'] ?? 0) ?> lần</div>
                            <?php if (!empty($c['last_vitals_date'])): ?><div class="text-[10px] text-slate-500"><?= htmlspecialchars($c['last_vitals_date']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-x-4 gap-y-1 text-xs bg-dominant-bg/50 p-3 rounded-xl border border-dominant-border">
                        <div><span class="text-slate-500">Mã HS:</span> <strong><?= htmlspecialchars($c['code'] ?? '') ?></strong></div>
                        <div><span class="text-slate-500">Nhóm máu:</span> <strong><?= htmlspecialchars(!empty($c['blood_type']) ? $c['blood_type'] : 'Chưa cập nhật') ?></strong></div>
                        <div><span class="text-slate-500">Mã định danh / KS:</span> <strong><?= htmlspecialchars(!empty($c['national_id']) ? $c['national_id'] : 'Chưa cập nhật') ?></strong></div>
                        <div><span class="text-slate-500">Người giám hộ:</span> <strong><?= htmlspecialchars($c['guardian'] ?? '') ?> (<?= htmlspecialchars($c['guardian_phone'] ?? '') ?>)</strong></div>
                    </div>

                    <div class="p-3.5 rounded-2xl text-xs space-y-1 <?= empty($c['allergies_list']) ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800' ?>">
                        <div><strong>Tiền sử dị ứng:</strong> <?= htmlspecialchars($c['allergy']) ?></div>
                        <div><strong>Bệnh nền / Lưu ý:</strong> <?= htmlspecialchars($c['condition']) ?></div>
                        <?php if (!empty($c['fixed_notes'])): ?>
                            <div><strong>Ghi chú y tế cố định:</strong> <?= htmlspecialchars($c['fixed_notes']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </main>

    <!-- Add Child Modal (KH-04 cố định, không cho nhập cân nặng/chiều cao) -->
    <div id="modal-add-child" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Thêm Hồ Sơ Bệnh Nhi</h3>
                <button type="button" data-modal-close="modal-add-child" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="form-add-child" class="space-y-3 text-xs">
                <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-secondary">Thông tin Người giám hộ (từ tài khoản)</span>
                        <a href="index.php?page=customer&action=account&tab=info" class="text-[11px] font-bold text-accent hover:underline">Cập nhật →</a>
                    </div>
                    <div class="text-slate-700"><strong><?= htmlspecialchars($parent['name'] ?? '') ?></strong> · <?= htmlspecialchars($parent['phone'] ?? '') ?><?= !empty($parent['relation']) ? ' (' . htmlspecialchars($parent['relation']) . ')' : '' ?></div>
                    <?php if (!empty($parent['email']) || !empty($parent['secondary_phone']) || !empty($parent['address']) || !empty($parent['cccd'])): ?>
                        <div class="text-[11px] text-slate-500">
                            <?= !empty($parent['secondary_phone']) ? 'SĐT phụ: ' . htmlspecialchars($parent['secondary_phone']) . ' · ' : '' ?>
                            <?= !empty($parent['cccd']) ? 'CCCD: ' . htmlspecialchars($parent['cccd']) . ' · ' : '' ?>
                            <?= !empty($parent['address']) ? htmlspecialchars($parent['address']) : '' ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" min="0.5" max="150" name="weight" placeholder="VD: 14.5" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Chiều cao (cm)</label><input type="number" step="0.5" min="30" max="220" name="height" placeholder="VD: 95" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                </div>
                <div><label class="font-bold block mb-1">Tiền sử dị ứng thuốc/thức ăn</label><input type="text" name="allergy" placeholder="VD: Không ghi nhận / Dị ứng Penicillin" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Bệnh nền</label><input type="text" name="condition" placeholder="VD: Không có / Hen phế quản nhẹ" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ghi chú y tế cố định</label><input type="text" name="fixed_notes" placeholder="VD: Nhóm máu, thói quen..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm mt-2">Lưu hồ sơ bé</button>
            </form>
        </div>
    </div>

    <!-- Edit Child Modal (Khóa Weight/Height chỉ đọc) -->
    <div id="modal-edit-child" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Hồ Sơ Cố Định Bé</h3>
                <button type="button" data-modal-close="modal-edit-child" class="p-1 rounded-xl hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="form-edit-child" class="space-y-3 text-xs">
                <input type="hidden" name="id" id="edit-child-id">
                <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-secondary">Người giám hộ [Khóa theo tài khoản]</span>
                        <a href="index.php?page=customer&action=account&tab=info" class="text-[11px] font-bold text-accent hover:underline">Sửa ở Hồ sơ cá nhân →</a>
                    </div>
                    <div class="text-slate-700"><strong><?= htmlspecialchars($parent['name'] ?? '') ?></strong> · <?= htmlspecialchars($parent['phone'] ?? '') ?><?= !empty($parent['relation']) ? ' (' . htmlspecialchars($parent['relation']) . ')' : '' ?></div>
                </div>
                <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" id="edit-child-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" id="edit-child-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" id="edit-child-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" min="0.5" max="150" name="weight" id="edit-child-weight" placeholder="VD: 14.5" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                    <div><label class="font-bold block mb-1">Chiều cao (cm)</label><input type="number" step="0.5" min="30" max="220" name="height" id="edit-child-height" placeholder="VD: 95" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                </div>
                <div><label class="font-bold block mb-1">Dị ứng</label><input type="text" name="allergy" id="edit-child-allergy" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Bệnh nền</label><input type="text" name="condition" id="edit-child-condition" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Ghi chú y tế cố định</label><input type="text" name="fixed_notes" id="edit-child-notes" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm">Cập nhật thông tin</button>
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
        document.getElementById('edit-child-dob').value = c.dob_iso || '';
        document.getElementById('edit-child-gender').value = c.gender === 'Nữ' ? 'Nữ' : 'Nam';
        document.getElementById('edit-child-weight').value = c.weight || '';
        document.getElementById('edit-child-height').value = c.height || '';
        document.getElementById('edit-child-allergy').value = c.allergy;
        document.getElementById('edit-child-condition').value = c.condition;
        document.getElementById('edit-child-notes').value = c.fixed_notes || '';
        openModal('modal-edit-child');
    }
    document.getElementById('form-edit-child')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await kcPost('index.php?page=customer&action=update_child', new FormData(e.target));
            showToast('Thành công', 'Đã cập nhật thông tin cố định của bé.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Lỗi', err.message, 'error'); }
    });
    async function kcDeleteChild(id) {
        if (!confirm('Xác nhận xóa hồ sơ bệnh nhi này? (Chỉ xóa được khi bé chưa từng khám và chưa có lịch hẹn mở)')) return;
        try {
            await kcPost('index.php?page=customer&action=delete_child', { id });
            showToast('Đã xóa', 'Hồ sơ bé đã được xóa.', 'success');
            setTimeout(() => location.reload(), 600);
        } catch (err) { showToast('Không thể xóa', err.message, 'error'); }
    }
    </script>
</body>
</html>
