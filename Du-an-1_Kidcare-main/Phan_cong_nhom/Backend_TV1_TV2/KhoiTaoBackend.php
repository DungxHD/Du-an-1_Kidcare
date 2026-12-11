<?php
declare(strict_types=1);

/**
 * ============================================================================
 * TỆP NẠP CHUNG: KhoiTaoBackend.php
 * ============================================================================
 * Mục đích:
 *   Chỉ cần gọi 1 dòng `require_once __DIR__ . '/KhoiTaoBackend.php';` từ
 *   Controller hoặc giao diện do Thành viên "G" thiết kế là có thể sử dụng
 *   toàn bộ 3 lớp Backend sạch (BoKiemTraDuLieu, NghiepVuKhachHang, NghiepVuLeTan).
 * ============================================================================
 */

date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/BoKiemTraDuLieu.php';
require_once __DIR__ . '/NghiepVuKhachHang.php';
require_once __DIR__ . '/NghiepVuLeTan.php';
