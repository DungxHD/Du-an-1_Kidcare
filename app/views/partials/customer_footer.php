<?php $settings = $settings ?? ClinicService::getSettings(); ?>
<footer class="bg-[#134E4A] text-teal-100 pt-14 pb-8 mt-16 border-t border-teal-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid md:grid-cols-4 gap-8 pb-10 border-b border-slate-800">
            <div class="md:col-span-2">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-accent rounded-2xl flex items-center justify-center text-white">
                        <i data-lucide="heart-pulse" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="font-display font-extrabold text-xl text-white">KidCare</div>
                        <div class="text-xs text-slate-400">Hệ thống Quản trị Phòng khám Chuyên khoa Nhi Thông minh</div>
                    </div>
                </div>
                <p class="text-sm text-slate-400 leading-relaxed max-w-md mb-4">
                    <?= htmlspecialchars($settings['clinic_name'] ?? 'Phòng Khám Chuyên Khoa Nhi KidCare') ?> — Đồng hành cùng ba mẹ theo dõi tăng trưởng chuẩn WHO, khám bệnh chuyên sâu, kê đơn an toàn và thanh toán minh bạch.
                </p>
                <div class="text-xs text-slate-400 space-y-1">
                    <div>Giấy phép HĐYT: <span class="text-slate-200 font-medium"><?= htmlspecialchars($settings['license_no'] ?? '08686/HCM-GPHĐ') ?></span></div>
                    <div>Địa chỉ: <span class="text-slate-200 font-medium"><?= htmlspecialchars($settings['address'] ?? '86 Hoa Lan, Phú Nhuận, TP.HCM') ?></span></div>
                </div>
            </div>

            <div>
                <h4 class="font-display font-bold text-white text-sm mb-4">Liên kết nhanh</h4>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="index.php?page=home&action=about" class="hover:text-white transition">Giới thiệu KidCare</a></li>
                    <li><a href="index.php?page=home&action=services" class="hover:text-white transition">Dịch vụ &amp; Bảng giá</a></li>
                    <li><a href="index.php?page=home&action=doctors" class="hover:text-white transition">Đội ngũ Bác sĩ Nhi</a></li>
                    <li><a href="index.php?page=home&action=contact" class="hover:text-white transition">Liên hệ hỗ trợ</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-display font-bold text-white text-sm mb-4">Liên hệ &amp; Giờ làm việc</h4>
                <ul class="space-y-2.5 text-sm">
                    <li class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4 text-accent"></i> <span><?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4 text-accent"></i> <span><?= htmlspecialchars($settings['email'] ?? 'cskh@KidCare.vn') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="clock" class="w-4 h-4 text-accent"></i> <span>Sáng: <?= htmlspecialchars($settings['morning_hours'] ?? '08:00 - 11:00') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="sun" class="w-4 h-4 text-accent"></i> <span>Chiều: <?= htmlspecialchars($settings['afternoon_hours'] ?? '14:00 - 17:00') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="moon" class="w-4 h-4 text-accent"></i> <span>Tối: <?= htmlspecialchars($settings['evening_hours'] ?? '18:00 - 20:00') ?></span></li>
                </ul>
            </div>
        </div>
        <div class="pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-500">
            <div>&copy; <?= date('Y') ?> KidCare Smart Pediatric Clinic. Nền tảng SQL PDO thực tế.</div>
            <div>Cổng thanh toán VietQR · Sổ tiêm chủng · Trợ lý Y tế AI</div>
        </div>
    </div>
</footer>
