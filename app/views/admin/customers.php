<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<?php
$tab = ($currentTab ?? ($_GET['tab'] ?? 'accounts')) === 'profiles' ? 'profiles' : 'accounts';
$customers = $customers ?? [];
$patients = $patients ?? [];
?>
<div class="space-y-6">
    <!-- Top Tabs: Tài khoản & Hồ sơ -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="index.php?page=admin&action=customers&tab=accounts"
               class="px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition <?= $tab === 'accounts' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                Tài khoản (<?= count($customers) ?>)
            </a>
            <a href="index.php?page=admin&action=customers&tab=profiles"
               class="px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition <?= $tab === 'profiles' ? 'bg-secondary text-white shadow-sm' : 'bg-dominant-bg text-slate-600 hover:bg-secondary-light' ?>">
                Hồ sơ (<?= count($patients) ?>)
            </a>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($tab === 'accounts'): ?>
                <button type="button" <?= ClinicService::permLockAttr('adm_customers_account_add', 'Thêm tài khoản phụ huynh') ?> onclick="openModal('modal-add-cust')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md cursor-pointer">
                    + Thêm tài khoản
                </button>
            <?php else: ?>
                <button type="button" <?= ClinicService::permLockAttr('adm_customers_profile_manage', 'Quản lý hồ sơ bệnh nhi') ?> onclick="openModal('modal-add-child-profile')" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md cursor-pointer">
                    + Thêm hồ sơ bé
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($tab === 'accounts'): ?>
        <!-- TAB 1: TÀI KHOẢN KHÁCH HÀNG -->
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="p-5 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-base text-secondary">Danh Sách Tài Khoản Khách Hàng</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Hiển thị họ tên, số điện thoại, địa chỉ và trạng thái hoạt động (không hiển thị mật khẩu). Mỗi trang 10 tài khoản.</p>
                </div>
                <div class="relative w-full sm:w-80">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" id="cust-acc-search" oninput="kcFilterAccounts()" placeholder="Tìm theo họ tên, SĐT, địa chỉ, mã KH..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-dominant-border text-xs sm:text-sm focus:outline-none focus:border-secondary">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold border-b border-dominant-border">
                        <tr>
                            <th class="px-4 py-3 w-14">STT</th>
                            <th class="px-4 py-3">Mã KH</th>
                            <th class="px-4 py-3">Họ tên</th>
                            <th class="px-4 py-3">Số điện thoại</th>
                            <th class="px-4 py-3">Địa chỉ</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border" id="cust-acc-tbody">
                        <?php foreach ($customers as $idx => $cu):
                            $isAct = ($cu['status'] ?? 'active') === 'active';
                            $searchBlob = mb_strtolower(trim(($cu['code'] ?? '') . ' ' . ($cu['full_name'] ?? '') . ' ' . ($cu['phone'] ?? '') . ' ' . ($cu['address'] ?? '') . ' ' . ($cu['email'] ?? '')), 'UTF-8');
                            $safeAccount = [
                                'id' => (int)$cu['id'],
                                'code' => $cu['code'] ?? '',
                                'full_name' => $cu['full_name'] ?? '',
                                'phone' => $cu['phone'] ?? '',
                                'address' => $cu['address'] ?? '',
                                'email' => $cu['email'] ?? '',
                                'dob' => $cu['dob'] ?? '',
                                'gender' => $cu['gender'] ?? 'Nữ',
                                'status' => $cu['status'] ?? 'active',
                            ];
                        ?>
                            <tr class="cust-acc-row hover:bg-dominant-bg/40 transition" data-search="<?= htmlspecialchars($searchBlob) ?>">
                                <td class="cust-acc-stt px-4 py-3.5 font-bold text-slate-500"><?= $idx + 1 ?></td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($cu['code']) ?></span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($cu['full_name']) ?></div>
                                    <?php if (!empty($cu['email'])): ?>
                                        <div class="text-[11px] text-slate-400"><?= htmlspecialchars($cu['email']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-800 whitespace-nowrap"><?= htmlspecialchars($cu['phone']) ?></td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs"><?= htmlspecialchars(($cu['address'] ?? '') !== '' ? $cu['address'] : 'Chưa cập nhật địa chỉ') ?></td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border <?= $isAct ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                                        <?= $isAct ? 'Hoạt động' : 'Tạm khóa' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <button type="button" <?= ClinicService::permLockAttr('adm_customers_account_edit', 'Sửa & đổi mật khẩu tài khoản') ?> onclick='kcEditCust(<?= json_encode($safeAccount, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1.5 rounded-xl border border-dominant-border hover:bg-secondary-light text-xs font-semibold cursor-pointer">Sửa</button>
                                        <button type="button" <?= ClinicService::permLockAttr('adm_customers_account_edit', 'Sửa & đổi mật khẩu tài khoản') ?> onclick='kcOpenCustPasswordModal(<?= json_encode(["id" => (int)$cu["id"], "full_name" => $cu["full_name"], "phone" => $cu["phone"]], JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50/70 text-indigo-700 hover:bg-indigo-100 text-xs font-bold cursor-pointer">Đổi mật khẩu</button>
                                        <form method="POST" action="index.php?page=admin&action=customers&tab=accounts" class="inline">
                                            <input type="hidden" name="customer_action" value="toggle_status">
                                            <input type="hidden" name="return_tab" value="accounts">
                                            <input type="hidden" name="id" value="<?= (int)$cu['id'] ?>">
                                            <button type="submit" <?= ClinicService::permLockAttr('adm_customers_account_lock', 'Khóa / Mở tài khoản khách hàng') ?> class="px-2.5 py-1.5 rounded-xl border <?= $isAct ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' ?> text-xs font-bold cursor-pointer">
                                                <?= $isAct ? 'Khóa TK' : 'Mở TK' ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="cust-acc-empty" class="hidden">
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs">Không tìm thấy tài khoản nào phù hợp.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 bg-dominant-bg/60 border-t border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
                <div id="cust-acc-page-info" class="font-semibold">Hiển thị 0–0 / 0 tài khoản</div>
                <div id="cust-acc-page-controls" class="flex flex-wrap items-center gap-1.5"></div>
            </div>
        </div>

    <?php else: ?>
        <!-- TAB 2: HỒ SƠ BỆNH NHI -->
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="p-5 border-b border-dominant-border flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-base text-secondary">Danh Sách Hồ Sơ Bệnh Nhi</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Bấm trực tiếp vào từng hồ sơ bệnh nhi để mở cửa sổ chỉnh sửa thông tin chi tiết. Mỗi trang 10 hồ sơ.</p>
                </div>
                <div class="relative w-full sm:w-80">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" id="cust-prof-search" oninput="kcFilterProfiles()" placeholder="Tìm tên bé, mã ĐD, phụ huynh, SĐT..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-dominant-border text-xs sm:text-sm focus:outline-none focus:border-secondary">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-dominant-bg text-slate-500 uppercase text-[11px] font-bold border-b border-dominant-border">
                        <tr>
                            <th class="px-4 py-3 w-14">STT</th>
                            <th class="px-4 py-3">Bệnh nhi</th>
                            <th class="px-4 py-3">Chỉ số &amp; Lịch sử khám</th>
                            <th class="px-4 py-3">Phụ huynh &amp; Liên hệ</th>
                            <th class="px-4 py-3">Ghi chú hồ sơ / Dị ứng &amp; Bệnh nền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border" id="cust-prof-tbody">
                        <?php foreach ($patients as $idx => $p):
                            $searchBlob = mb_strtolower(trim(
                                ($p['name'] ?? '') . ' ' . ($p['national_id'] ?? '') . ' '
                                . ($p['guardian'] ?? '') . ' ' . ($p['phone'] ?? '') . ' ' . ($p['secondary_phone'] ?? '') . ' '
                                . ($p['address'] ?? '') . ' ' . ($p['ghi_chu_ho_so'] ?? '')
                            ), 'UTF-8');
                            $vitalsTxt = [];
                            if (!empty($p['weight'])) $vitalsTxt[] = $p['weight'] . ' kg';
                            if (!empty($p['height'])) $vitalsTxt[] = $p['height'] . ' cm';
                        ?>
                            <tr class="cust-prof-row hover:bg-dominant-bg/50 transition cursor-pointer"
                                title="Bấm để chỉnh sửa thông tin bệnh nhi"
                                data-search="<?= htmlspecialchars($searchBlob) ?>"
                                onclick='kcOpenEditChildProfile(<?= json_encode($p, JSON_UNESCAPED_UNICODE) ?>)'>
                                <td class="cust-prof-stt px-4 py-3.5 font-bold text-slate-500"><?= $idx + 1 ?></td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($p['name']) ?></div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        <?= htmlspecialchars($p['gender'] ?? 'Nam') ?> · Sinh <?= htmlspecialchars($p['dob'] ?: '—') ?> (<?= htmlspecialchars($p['age'] ?? '—') ?>)
                                    </div>
                                    <?php if (!empty($p['national_id'])): ?>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Mã ĐD/BHYT: <strong class="text-slate-600"><?= htmlspecialchars($p['national_id']) ?></strong></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-semibold text-slate-800"><?= !empty($vitalsTxt) ? htmlspecialchars(implode(' · ', $vitalsTxt)) : 'Chưa đo sinh hiệu' ?></div>
                                    <div class="text-slate-500 mt-0.5">Số lần khám: <strong><?= (int)($p['visit_count'] ?? 0) ?></strong> · Lần cuối: <?= htmlspecialchars($p['last_visit'] ?? '—') ?></div>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars($p['guardian'] ?? '—') ?> <span class="font-normal text-slate-500">(<?= htmlspecialchars($p['parent_relation'] ?? 'Cha/Mẹ') ?>)</span></div>
                                    <div class="text-slate-600 mt-0.5">
                                        SĐT: <strong><?= htmlspecialchars($p['phone'] ?? '—') ?></strong>
                                        <?= !empty($p['secondary_phone']) ? ' · Phụ: ' . htmlspecialchars($p['secondary_phone']) : '' ?>
                                    </div>
                                    <?php if (!empty($p['email']) || !empty($p['address'])): ?>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            <?= !empty($p['email']) ? htmlspecialchars($p['email']) : '' ?>
                                            <?= (!empty($p['email']) && !empty($p['address'])) ? ' · ' : '' ?>
                                            <?= !empty($p['address']) ? htmlspecialchars($p['address']) : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-xs max-w-xs">
                                    <?php if (!empty($p['co_ghi_chu_ho_so'])): ?>
                                        <span class="inline-block px-2.5 py-1 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-semibold break-words max-w-full">
                                            <?= htmlspecialchars($p['ghi_chu_ho_so']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-400">Không ghi nhận</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="cust-prof-empty" class="hidden">
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">Không tìm thấy hồ sơ bệnh nhi nào phù hợp.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 bg-dominant-bg/60 border-t border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
                <div id="cust-prof-page-info" class="font-semibold">Hiển thị 0–0 / 0 hồ sơ</div>
                <div id="cust-prof-page-controls" class="flex flex-wrap items-center gap-1.5"></div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Add Customer Account Modal -->
<div id="modal-add-cust" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Thêm Tài Khoản Khách Hàng</h3>
            <button type="button" data-modal-close="modal-add-cust" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=customers&tab=accounts" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="add_customer">
            <input type="hidden" name="return_tab" value="accounts">
            <div><label class="font-bold block mb-1">Họ tên *</label><input type="text" name="full_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div>
                <label class="font-bold block mb-1">Mật khẩu <span class="font-normal text-slate-400">(tối thiểu 6 ký tự — bỏ trống mặc định 123456)</span></label>
                <input type="password" name="password" minlength="6" placeholder="Để trống nếu dùng mặc định 123456" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nữ">Nữ</option><option value="Nam">Nam</option></select></div>
            </div>
            <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Tạo Tài Khoản</button>
        </form>
    </div>
</div>

<!-- Edit Customer Account Modal -->
<div id="modal-edit-cust" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Cập Nhật Tài Khoản Khách Hàng</h3>
            <button type="button" data-modal-close="modal-edit-cust" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=customers&tab=accounts" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="update_customer">
            <input type="hidden" name="return_tab" value="accounts">
            <input type="hidden" name="id" id="ec-id">
            <div><label class="font-bold block mb-1">Họ tên *</label><input type="text" name="full_name" id="ec-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" id="ec-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh</label><input type="date" name="dob" id="ec-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" id="ec-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nữ">Nữ</option><option value="Nam">Nam</option></select></div>
            </div>
            <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" id="ec-email" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" id="ec-addr" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Lưu Cập Nhật</button>
        </form>
    </div>
</div>

<!-- Change Customer Password Modal -->
<div id="modal-cust-password" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Đổi Mật Khẩu Tài Khoản</h3>
            <button type="button" data-modal-close="modal-cust-password" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div id="cp-acc-info" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border text-xs text-slate-700 font-semibold"></div>
        <form method="POST" action="index.php?page=admin&action=customers&tab=accounts" class="space-y-3 text-xs" onsubmit="return kcValidateCustPwForm()">
            <input type="hidden" name="customer_action" value="change_password">
            <input type="hidden" name="return_tab" value="accounts">
            <input type="hidden" name="id" id="cp-id">
            <div><label class="font-bold block mb-1">Mật khẩu mới * <span class="font-normal text-slate-400">(tối thiểu 6 ký tự)</span></label><input type="password" name="new_password" id="cp-new-pw" minlength="6" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Xác nhận mật khẩu mới *</label><input type="password" name="confirm_password" id="cp-confirm-pw" minlength="6" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div id="cp-pw-err" class="hidden text-rose-600 font-semibold"></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm cursor-pointer">Cập Nhật Mật Khẩu</button>
        </form>
    </div>
</div>

<!-- Add Child Profile Modal -->
<div id="modal-add-child-profile" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-secondary">Thêm Hồ Sơ Bệnh Nhi Mới</h3>
            <button type="button" data-modal-close="modal-add-child-profile" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=customers&tab=profiles" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="add_child">
            <input type="hidden" name="return_tab" value="profiles">
            <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" max="<?= date('Y-m-d') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Mã ĐD / BHYT</label><input type="text" name="national_id" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Quan hệ với bé</label><input type="text" name="parent_relation" value="Cha/Mẹ" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Người giám hộ *</label><input type="text" name="guardian" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SĐT chính *</label><input type="tel" name="phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">SĐT phụ</label><input type="tel" name="secondary_phone" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Ghi chú hồ sơ (Dị ứng / Bệnh nền / Lưu ý)</label><textarea name="ghi_chu_ho_so" rows="2" placeholder="VD: Dị ứng đạm sữa bò nhẹ..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
            <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Lưu Hồ Sơ Bé</button>
        </form>
    </div>
</div>

<!-- Edit Child Profile Modal -->
<div id="modal-edit-child-profile" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-display font-bold text-lg text-secondary">Chỉnh Sửa Hồ Sơ Bệnh Nhi</h3>
                <div id="ep-code-lbl" class="text-xs text-slate-400 font-semibold"></div>
            </div>
            <button type="button" data-modal-close="modal-edit-child-profile" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="index.php?page=admin&action=customers&tab=profiles" class="space-y-3 text-xs">
            <input type="hidden" name="customer_action" value="update_child">
            <input type="hidden" name="return_tab" value="profiles">
            <input type="hidden" name="child_id" id="ep-id">
            <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="name" id="ep-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" id="ep-dob" max="<?= date('Y-m-d') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" id="ep-gender" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Mã ĐD / BHYT</label><input type="text" name="national_id" id="ep-nid" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Quan hệ với bé</label><input type="text" name="parent_relation" id="ep-rel" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">Người giám hộ *</label><input type="text" name="guardian" id="ep-guardian" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">SĐT chính *</label><input type="tel" name="phone" id="ep-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-bold block mb-1">SĐT phụ</label><input type="tel" name="secondary_phone" id="ep-sec-phone" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Email</label><input type="email" name="email" id="ep-email" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            </div>
            <div><label class="font-bold block mb-1">Địa chỉ</label><input type="text" name="address" id="ep-addr" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
            <div><label class="font-bold block mb-1">Ghi chú hồ sơ (Dị ứng / Bệnh nền / Lưu ý)</label><textarea name="ghi_chu_ho_so" id="ep-notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
            <div class="p-2.5 rounded-xl bg-dominant-bg border border-dominant-border text-[11px] text-slate-500" id="ep-vitals-info"></div>
            <button type="submit" <?= ClinicService::permLockAttr('adm_customers_profile_manage', 'Quản lý hồ sơ bệnh nhi') ?> class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm cursor-pointer">Lưu Thay Đổi Hồ Sơ</button>
        </form>
        <form id="ep-delete-form" method="POST" action="index.php?page=admin&action=customers&tab=profiles" onsubmit="return confirm('Xác nhận xóa hồ sơ bệnh nhi này?');" class="hidden pt-2 border-t border-dominant-border">
            <input type="hidden" name="customer_action" value="delete_child">
            <input type="hidden" name="return_tab" value="profiles">
            <input type="hidden" name="customer_id" value="0">
            <input type="hidden" name="child_id" id="ep-del-id">
            <button type="submit" <?= ClinicService::permLockAttr('adm_customers_profile_manage', 'Quản lý hồ sơ bệnh nhi') ?> class="w-full py-2.5 rounded-2xl border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-xs cursor-pointer">Xóa hồ sơ bệnh nhi (chưa có lượt khám)</button>
        </form>
    </div>
</div>

<script>
const KC_CUST_PAGE_SIZE = 10;
let _accPage = 1;
let _profPage = 1;

function kcCustNorm(str) {
    return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
}

function kcRenderTablePager(opts) {
    const { rowClass, sttClass, searchInputId, emptyId, infoId, controlsId, page, setPageFnName } = opts;
    const rows = Array.from(document.querySelectorAll('.' + rowClass));
    if (!rows.length && !document.getElementById(emptyId)) return;
    const q = kcCustNorm(document.getElementById(searchInputId)?.value.trim() || '');
    const matched = rows.filter(r => q === '' || kcCustNorm(r.dataset.search || '').includes(q));
    const total = matched.length;
    const totalPages = Math.max(1, Math.ceil(total / KC_CUST_PAGE_SIZE));
    const curPage = Math.min(Math.max(1, page), totalPages);
    const startIdx = (curPage - 1) * KC_CUST_PAGE_SIZE;
    const endIdx = Math.min(startIdx + KC_CUST_PAGE_SIZE, total);

    rows.forEach(r => r.classList.add('hidden'));
    matched.forEach((r, i) => {
        if (i >= startIdx && i < endIdx) {
            r.classList.remove('hidden');
            const sttCell = r.querySelector('.' + sttClass);
            if (sttCell) sttCell.textContent = i + 1;
        }
    });

    const emptyRow = document.getElementById(emptyId);
    if (emptyRow) emptyRow.classList.toggle('hidden', total > 0);

    const infoEl = document.getElementById(infoId);
    if (infoEl) {
        const unit = rowClass === 'cust-acc-row' ? 'tài khoản' : 'hồ sơ';
        infoEl.textContent = total === 0
            ? `Hiển thị 0 / 0 ${unit}`
            : `Hiển thị ${startIdx + 1}–${endIdx} / ${total} ${unit} (Trang ${curPage}/${totalPages})`;
    }

    const ctrlEl = document.getElementById(controlsId);
    if (!ctrlEl) return;
    if (totalPages <= 1) {
        ctrlEl.innerHTML = '';
        return;
    }
    let html = `<button type="button" onclick="${setPageFnName}(${curPage - 1})" ${curPage <= 1 ? 'disabled' : ''} class="px-2.5 py-1 rounded-lg border border-dominant-border bg-white disabled:opacity-40 cursor-pointer">← Trước</button>`;
    for (let p = 1; p <= totalPages; p++) {
        const active = p === curPage;
        html += `<button type="button" onclick="${setPageFnName}(${p})" class="px-2.5 py-1 rounded-lg border text-xs font-bold cursor-pointer ${active ? 'bg-secondary text-white border-secondary' : 'border-dominant-border bg-white text-slate-600 hover:bg-secondary-light'}">${p}</button>`;
    }
    html += `<button type="button" onclick="${setPageFnName}(${curPage + 1})" ${curPage >= totalPages ? 'disabled' : ''} class="px-2.5 py-1 rounded-lg border border-dominant-border bg-white disabled:opacity-40 cursor-pointer">Sau →</button>`;
    ctrlEl.innerHTML = html;
}

function kcSetAccPage(p) {
    _accPage = Math.max(1, p);
    kcRenderAccounts();
}
function kcFilterAccounts() {
    _accPage = 1;
    kcRenderAccounts();
}
function kcRenderAccounts() {
    kcRenderTablePager({
        rowClass: 'cust-acc-row',
        sttClass: 'cust-acc-stt',
        searchInputId: 'cust-acc-search',
        emptyId: 'cust-acc-empty',
        infoId: 'cust-acc-page-info',
        controlsId: 'cust-acc-page-controls',
        page: _accPage,
        setPageFnName: 'kcSetAccPage',
    });
}

function kcSetProfPage(p) {
    _profPage = Math.max(1, p);
    kcRenderProfiles();
}
function kcFilterProfiles() {
    _profPage = 1;
    kcRenderProfiles();
}
function kcRenderProfiles() {
    kcRenderTablePager({
        rowClass: 'cust-prof-row',
        sttClass: 'cust-prof-stt',
        searchInputId: 'cust-prof-search',
        emptyId: 'cust-prof-empty',
        infoId: 'cust-prof-page-info',
        controlsId: 'cust-prof-page-controls',
        page: _profPage,
        setPageFnName: 'kcSetProfPage',
    });
}

function kcEditCust(c) {
    document.getElementById('ec-id').value = c.id || '';
    document.getElementById('ec-name').value = c.full_name || '';
    document.getElementById('ec-phone').value = c.phone || '';
    document.getElementById('ec-dob').value = c.dob || '';
    document.getElementById('ec-gender').value = c.gender === 'Nam' ? 'Nam' : 'Nữ';
    document.getElementById('ec-email').value = c.email || '';
    document.getElementById('ec-addr').value = c.address || '';
    openModal('modal-edit-cust');
}

function kcOpenCustPasswordModal(c) {
    document.getElementById('cp-id').value = c.id || '';
    document.getElementById('cp-acc-info').textContent = `Tài khoản: ${c.full_name || ''} · SĐT: ${c.phone || ''}`;
    document.getElementById('cp-new-pw').value = '';
    document.getElementById('cp-confirm-pw').value = '';
    const errEl = document.getElementById('cp-pw-err');
    if (errEl) { errEl.textContent = ''; errEl.classList.add('hidden'); }
    openModal('modal-cust-password');
}

function kcValidateCustPwForm() {
    const p1 = document.getElementById('cp-new-pw').value;
    const p2 = document.getElementById('cp-confirm-pw').value;
    const errEl = document.getElementById('cp-pw-err');
    if (p1.trim().length < 6) {
        errEl.textContent = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        errEl.classList.remove('hidden');
        return false;
    }
    if (p1 !== p2) {
        errEl.textContent = 'Xác nhận mật khẩu mới không khớp.';
        errEl.classList.remove('hidden');
        return false;
    }
    errEl.classList.add('hidden');
    return true;
}

function kcOpenEditChildProfile(p) {
    document.getElementById('ep-id').value = p.id || '';
    document.getElementById('ep-code-lbl').textContent = `Số lần khám: ${p.visit_count || 0}`;
    document.getElementById('ep-name').value = p.name || '';
    document.getElementById('ep-dob').value = p.dob_iso || '';
    document.getElementById('ep-gender').value = p.gender === 'Nữ' ? 'Nữ' : 'Nam';
    document.getElementById('ep-nid').value = p.national_id || '';
    document.getElementById('ep-rel').value = p.parent_relation || 'Cha/Mẹ';
    document.getElementById('ep-guardian').value = p.guardian || '';
    document.getElementById('ep-phone').value = p.phone || '';
    document.getElementById('ep-sec-phone').value = p.secondary_phone || '';
    document.getElementById('ep-email').value = p.email || '';
    document.getElementById('ep-addr').value = p.address || '';
    document.getElementById('ep-notes').value = p.ghi_chu_ho_so || '';
    const w = p.weight ? `${p.weight} kg` : 'Chưa đo';
    const h = p.height ? `${p.height} cm` : 'Chưa đo';
    document.getElementById('ep-vitals-info').textContent = `Chỉ số đo gần nhất (chỉ đọc): Cân nặng ${w} · Chiều cao ${h} · Lần khám cuối: ${p.last_visit || '—'}`;
    const delForm = document.getElementById('ep-delete-form');
    if (delForm) {
        const canDel = Number(p.visit_count || 0) === 0;
        delForm.classList.toggle('hidden', !canDel);
        document.getElementById('ep-del-id').value = p.id || '';
    }
    openModal('modal-edit-child-profile');
}

document.addEventListener('DOMContentLoaded', () => {
    kcRenderAccounts();
    kcRenderProfiles();
});
</script>
