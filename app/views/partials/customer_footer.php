<?php $cau_hinh_chan_trang = $cau_hinh_phong_kham ?? $settings ?? ClinicService::getSettings(); ?>
<footer class="bg-[#134E4A] text-teal-100 pt-14 pb-8 mt-16 border-t border-teal-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid md:grid-cols-4 gap-8 pb-10 border-b border-slate-800">
            <div class="md:col-span-2">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10">
                        <img src="public/images/logo-mark.png" alt="KidCare" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <div class="font-display font-extrabold text-xl text-white">KidCare</div>
                        <div class="text-xs text-slate-400">Phòng khám Chuyên khoa Nhi KidCare</div>
                    </div>
                </div>
                <p class="text-sm text-slate-400 leading-relaxed max-w-md mb-4">
                    <?= htmlspecialchars($cau_hinh_chan_trang['clinic_name'] ?? 'Phòng Khám Chuyên Khoa Nhi KidCare') ?> — Khám chữa bệnh chuyên khoa Nhi minh bạch, lưu trữ bệnh án điện tử và tra cứu hóa đơn thuận tiện.
                </p>
                <div class="text-xs text-slate-400 space-y-1">
                    <div>Giấy phép HĐYT: <span class="text-slate-200 font-medium"><?= htmlspecialchars($cau_hinh_chan_trang['license_no'] ?? '08686/HCM-GPHĐ') ?></span></div>
                    <div>Địa chỉ: <span class="text-slate-200 font-medium"><?= htmlspecialchars($cau_hinh_chan_trang['address'] ?? 'Phan Đình Phùng, Thái Nguyên') ?></span></div>
                </div>
            </div>

            <div>
                <h4 class="font-display font-bold text-white text-sm mb-4">Liên kết nhanh</h4>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="index.php?page=home&action=gioi_thieu" class="hover:text-white transition">Giới thiệu KidCare</a></li>
                    <li><a href="index.php?page=home&action=dich_vu" class="hover:text-white transition">Dịch vụ &amp; Bảng giá</a></li>
                    <li><a href="index.php?page=home&action=bac_si" class="hover:text-white transition">Đội ngũ Bác sĩ Nhi</a></li>
                    <li><a href="index.php?page=home&action=lien_he" class="hover:text-white transition">Liên hệ &amp; Tổng đài</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-display font-bold text-white text-sm mb-4">Tổng đài &amp; Giờ làm việc</h4>
                <ul class="space-y-2.5 text-sm">
                    <li class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4 text-accent"></i> <span><?= htmlspecialchars($cau_hinh_chan_trang['phone'] ?? '1900 8668') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4 text-accent"></i> <span><?= htmlspecialchars($cau_hinh_chan_trang['email'] ?? 'cskh@kidcare.vn') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="clock" class="w-4 h-4 text-accent"></i> <span>Sáng: <?= htmlspecialchars($cau_hinh_chan_trang['morning_hours'] ?? '08:00 - 11:00') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="sun" class="w-4 h-4 text-accent"></i> <span>Chiều: <?= htmlspecialchars($cau_hinh_chan_trang['afternoon_hours'] ?? '14:00 - 17:00') ?></span></li>
                    <li class="flex items-center gap-2"><i data-lucide="moon" class="w-4 h-4 text-accent"></i> <span>Tối: <?= htmlspecialchars($cau_hinh_chan_trang['evening_hours'] ?? '18:00 - 20:00') ?></span></li>
                </ul>
            </div>
        </div>
        <div class="pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-500">
            <div>&copy; <?= date('Y') ?> Phòng khám Chuyên khoa Nhi KidCare.</div>
            <div>Hồ sơ bệnh nhi · Lịch sử khám &amp; Hóa đơn · Hỏi đáp trực tuyến</div>
        </div>
    </div>
</footer>
