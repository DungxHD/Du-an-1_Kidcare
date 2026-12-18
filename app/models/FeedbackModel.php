<?php
/**
 * FeedbackModel - Phân hệ Đánh giá & Phản hồi đã được gỡ bỏ theo cấu hình hệ thống.
 * Giữ lại chữ ký phương thức trả giá trị mặc định an toàn để tránh lỗi gọi thừa.
 */
class FeedbackModel
{
    public static function all(): array
    {
        return [];
    }

    public static function publicReviews(): array
    {
        return [];
    }

    public static function byDoctor($doctor): array
    {
        return [];
    }

    public static function create(array $data): array
    {
        return ['error' => 'Tính năng Đánh giá & Phản hồi đã ngừng sử dụng trên hệ thống.'];
    }

    public static function averageRating(): float
    {
        return 5.0;
    }
}
