<?php include VIEW_PATH . '/admin/_flash.php'; ?>
<div class="space-y-6">
    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display font-bold text-lg text-secondary">Kiểm Soát Phân Quyền Hệ Thống (RBAC)</h2>
            <p class="text-xs text-slate-500 mt-1">Bật hoặc tắt chế độ kiểm tra quyền nghiêm ngặt theo vai trò trên toàn hệ thống KidCare.</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="POST" action="index.php?page=admin&action=rbac">
                <input type="hidden" name="rbac_action" value="toggle_enforce">
                <button type="submit" class="px-5 py-2.5 rounded-2xl text-xs font-bold text-white shadow-sm cursor-pointer <?= !empty($enforceRbac) ? 'bg-secondary hover:bg-secondary-dark' : 'bg-amber-600 hover:bg-amber-700' ?>">
                    <?= !empty($enforceRbac) ? '✓ Đang BẬT kiểm tra RBAC (Nhấn để Tắt)' : '⚠ Đang TẮT kiểm tra RBAC (Nhấn để Bật)' ?>
                </button>
            </form>
            <a href="index.php?page=admin&action=staff&tab=list" class="px-4 py-2.5 rounded-2xl border border-dominant-border text-xs font-bold text-secondary hover:bg-secondary-light">Phân quyền từng nhân sự →</a>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">Danh Sách Vai Trò Trong Database (`vai_tro`)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left">Mã vai trò</th>
                        <th class="px-4 py-3 text-left">Tên vai trò</th>
                        <th class="px-4 py-3 text-left">Mô tả quyền hạn</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php foreach ($roles ?? [] as $r): ?>
                        <tr>
                            <td class="px-4 py-3 font-bold"><?= (int)($r['ma_vai_tro_id'] ?? 0) ?></td>
                            <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold"><?= htmlspecialchars($r['ma_dinh_danh_vai_tro'] ?? '') ?></span></td>
                            <td class="px-4 py-3 font-bold text-slate-900"><?= htmlspecialchars($r['ten_vai_tro'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-slate-600"><?= htmlspecialchars($r['mo_ta_vai_tro'] ?? 'Theo ma trận phân quyền chuẩn KidCare') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-dominant-border font-display font-bold text-base text-secondary">Nhật Ký Thay Đổi Phân Quyền (`nhat_ky_phan_quyen`)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-dominant-bg text-xs uppercase text-slate-600 border-b border-dominant-border">
                    <tr>
                        <th class="px-4 py-3 text-left">Thời gian</th>
                        <th class="px-4 py-3 text-left">Người thực hiện</th>
                        <th class="px-4 py-3 text-left">Đối tượng</th>
                        <th class="px-4 py-3 text-left">Hành động</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Chưa có nhật ký phân quyền nào.</td></tr>
                    <?php else: foreach ($logs as $lg): ?>
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap"><?= htmlspecialchars($lg['thoi_gian'] ?? '') ?></td>
                            <td class="px-4 py-3 font-bold text-slate-900 text-xs"><?= htmlspecialchars($lg['nguoi_thuc_hien'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-secondary font-semibold"><?= htmlspecialchars($lg['doi_tuong_nhan_su'] ?? '') ?></td>
                            <td class="px-4 py-3 text-xs text-slate-700"><?= htmlspecialchars($lg['hanh_dong'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
