<?php
if (empty($msg)) {
    return;
}
$msgMap = [
    'staff_added' => ['type' => 'success', 'text' => 'Đã thêm nhân sự mới và đồng bộ vào CSDL SQL.'],
    'staff_updated' => ['type' => 'success', 'text' => 'Đã cập nhật thông tin nhân sự thành công.'],
    'username_exists' => ['type' => 'error', 'text' => 'Tên đăng nhập hoặc Số điện thoại đã tồn tại trên hệ thống!'],
    'staff_invalid' => ['type' => 'error', 'text' => 'Vui lòng nhập đầy đủ Họ tên và Số điện thoại nhân sự.'],
    'perm_saved' => ['type' => 'success', 'text' => 'Đã lưu cấu hình Phân quyền động (RBAC 4 nhóm) vào SQL & ghi nhận nhật ký.'],
    'perm_conflict_dec06' => ['type' => 'error', 'text' => 'Vi phạm kiểm soát nội bộ DEC-06: Một tài khoản không thể đồng thời vừa Thu ngân vừa Duyệt hủy/hoàn hóa đơn!'],
    'status_activated' => ['type' => 'success', 'text' => 'Đã mở khóa / kích hoạt lại tài khoản nhân sự.'],
    'status_locked' => ['type' => 'warning', 'text' => 'Đã chuyển tài khoản sang trạng thái Nghỉ / Tạm khóa.'],
    'cannot_lock_super_admin' => ['type' => 'error', 'text' => 'Không thể khóa tài khoản Quản trị viên tối cao (admin).'],
    'shifts_saved' => ['type' => 'success', 'text' => 'Đã lưu Ma trận Ca trực tuần (Thứ 2 – Chủ nhật) vào SQL.'],
    'med_added' => ['type' => 'success', 'text' => 'Đã thêm danh mục thuốc mới vào Kho Dược FEFO.'],
    'med_updated' => ['type' => 'success', 'text' => 'Đã cập nhật thông tin danh mục thuốc.'],
    'lot_imported' => ['type' => 'success', 'text' => 'Đã nhập thêm lô thuốc mới theo dõi hạn sử dụng FEFO.'],
    'lot_updated' => ['type' => 'success', 'text' => 'Đã cập nhật thông tin số lô / hạn sử dụng / tồn kho.'],
    'lot_deleted' => ['type' => 'warning', 'text' => 'Đã xóa lô thuốc khỏi tồn kho khả dụng.'],
    'lot_disposed' => ['type' => 'success', 'text' => 'Đã xuất hủy lô thuốc và lưu vết vào Nhật ký kiểm kho.'],
    'lot_action_failed' => ['type' => 'error', 'text' => 'Thao tác lô thuốc không thành công.'],
    'dispose_failed' => ['type' => 'error', 'text' => 'Không tìm thấy lô thuốc hợp lệ để xuất hủy.'],
    'srv_added' => ['type' => 'success', 'text' => 'Đã thêm dịch vụ kỹ thuật / CLS mới.'],
    'srv_updated' => ['type' => 'success', 'text' => 'Đã cập nhật bảng giá dịch vụ.'],
    'srv_toggled' => ['type' => 'info', 'text' => 'Đã thay đổi trạng thái áp dụng của dịch vụ.'],
    'srv_deleted' => ['type' => 'warning', 'text' => 'Đã xóa hoặc ngừng áp dụng dịch vụ.'],
    'sup_added' => ['type' => 'success', 'text' => 'Đã thêm vật tư tiêu hao mới vào SQL.'],
    'sup_updated' => ['type' => 'success', 'text' => 'Đã cập nhật vật tư y tế tiêu hao.'],
    'sup_toggled' => ['type' => 'info', 'text' => 'Đã thay đổi trạng thái sử dụng vật tư.'],
    'sup_deleted' => ['type' => 'warning', 'text' => 'Đã xóa / ngừng sử dụng vật tư tiêu hao.'],
    'tpl_added' => ['type' => 'success', 'text' => 'Đã thêm đơn thuốc mẫu chuẩn phác đồ.'],
    'tpl_failed' => ['type' => 'error', 'text' => 'Vui lòng nhập tên phác đồ và chọn ít nhất 1 thuốc.'],
    'tpl_deleted' => ['type' => 'warning', 'text' => 'Đã xóa đơn thuốc mẫu.'],
    'settings_saved' => ['type' => 'success', 'text' => 'Đã lưu Cấu hình Hệ thống Phòng khám & VietQR/ZNS vào SQL.'],
    'settings_reset' => ['type' => 'info', 'text' => 'Đã khôi phục toàn bộ cấu hình về mặc định ban đầu.'],
    'review_updated' => ['type' => 'success', 'text' => 'Đã cập nhật trạng thái hiển thị đánh giá phụ huynh.'],
    'review_replied' => ['type' => 'success', 'text' => 'Đã gửi phản hồi chính thức tới phụ huynh.'],
    'complaint_updated' => ['type' => 'success', 'text' => 'Đã cập nhật tiến độ giải quyết khiếu nại & thông báo tới phụ huynh.'],
    'cancel_decided' => ['type' => 'success', 'text' => 'Đã xử lý phê duyệt yêu cầu hủy hóa đơn (DEC-06).'],
    'cancel_failed_dispensed' => ['type' => 'error', 'text' => 'Không thể duyệt hủy vì đơn thuốc của hóa đơn này đã cấp phát tại Quầy Dược!'],
    'refund_decided' => ['type' => 'success', 'text' => 'Đã xử lý phê duyệt yêu cầu hoàn tiền hóa đơn.'],
    'refund_already_decided' => ['type' => 'warning', 'text' => 'Yêu cầu hoàn tiền này đã được xử lý trước đó.'],
    'refund_failed' => ['type' => 'error', 'text' => 'Không thể thực hiện hoàn tiền (kiểm tra trạng thái hoặc số dư hoàn).'],
    'cust_added' => ['type' => 'success', 'text' => 'Đã tạo tài khoản Phụ huynh mới.'],
    'cust_updated' => ['type' => 'success', 'text' => 'Đã cập nhật thông tin Phụ huynh.'],
    'cust_toggled' => ['type' => 'info', 'text' => 'Đã thay đổi trạng thái hoạt động tài khoản Phụ huynh.'],
    'cust_deleted' => ['type' => 'warning', 'text' => 'Đã xóa hoặc khóa tài khoản Phụ huynh.'],
    'child_added' => ['type' => 'success', 'text' => 'Đã thêm hồ sơ Bệnh nhi mới liên kết với Phụ huynh.'],
    'child_updated' => ['type' => 'success', 'text' => 'Đã cập nhật hồ sơ Bệnh nhi.'],
    'child_deleted' => ['type' => 'warning', 'text' => 'Đã xóa hồ sơ Bệnh nhi.'],
    'reset' => ['type' => 'info', 'text' => 'Đã làm mới dữ liệu chuẩn CSDL SQL ban đầu.'],
    'impersonate_stopped' => ['type' => 'info', 'text' => 'Đã kết thúc chế độ giả lập quyền và quay lại tài khoản Admin.'],
];

$info = $msgMap[$msg] ?? ['type' => 'info', 'text' => 'Thao tác đã được ghi nhận (' . htmlspecialchars($msg) . ').'];
$cls = match ($info['type']) {
    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
    'error' => 'bg-red-50 border-red-200 text-red-800',
    'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
    default => 'bg-sky-50 border-sky-200 text-secondary',
};
$icon = match ($info['type']) {
    'success' => 'check-circle-2',
    'error' => 'alert-circle',
    'warning' => 'alert-triangle',
    default => 'info',
};
?>
<div class="mb-6 p-4 rounded-2xl border <?= $cls ?> text-xs sm:text-sm font-semibold flex items-center gap-2.5">
    <i data-lucide="<?= $icon ?>" class="w-4 h-4 shrink-0"></i>
    <span><?= $info['text'] ?></span>
</div>
