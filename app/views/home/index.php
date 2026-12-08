<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'KidCare — Phòng Khám Chuyên Khoa Nhi Thông Minh') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1">
        <!-- Hero Banner Slider -->
        <section class="relative overflow-hidden border-b border-dominant-border">
            <div id="kc-hero-slider" class="relative w-full aspect-[16/9] sm:aspect-[21/9] select-none overflow-hidden">
                <div id="kc-hero-track" class="absolute inset-0 flex h-full w-[300%] cursor-grab active:cursor-grabbing" style="transition: transform .6s cubic-bezier(.4,0,.2,1);">
                    <img src="public/images/hero-banner.png" alt="KidCare" class="w-[33.3333%] h-full object-cover shrink-0 pointer-events-none" draggable="false">
                    <img src="public/images/hero-banner-2.png" alt="KidCare" class="w-[33.3333%] h-full object-cover shrink-0 pointer-events-none" draggable="false">
                    <img src="public/images/hero-banner-3.webp" alt="Đội ngũ bác sĩ KidCare" class="w-[33.3333%] h-full object-cover shrink-0 pointer-events-none" draggable="false">
                </div>

                <button type="button" onclick="kcHeroGo(-1)" aria-label="Ảnh trước" class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/80 hover:bg-white text-secondary shadow-md flex items-center justify-center transition">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </button>
                <button type="button" onclick="kcHeroGo(1)" aria-label="Ảnh kế tiếp" class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/80 hover:bg-white text-secondary shadow-md flex items-center justify-center transition">
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>

                <div id="kc-hero-dots" class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-2">
                    <button type="button" onclick="kcHeroGoTo(0)" class="kc-hero-dot w-2.5 h-2.5 rounded-full bg-white/60 hover:bg-white transition"></button>
                    <button type="button" onclick="kcHeroGoTo(1)" class="kc-hero-dot w-2.5 h-2.5 rounded-full bg-white/60 hover:bg-white transition"></button>
                    <button type="button" onclick="kcHeroGoTo(2)" class="kc-hero-dot w-2.5 h-2.5 rounded-full bg-white/60 hover:bg-white transition"></button>
                </div>
            </div>
        </section>

        <!-- Services & Transparent Fee Table -->
        <section id="services" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="mb-8">
                <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-secondary">Dịch vụ &amp; Bảng giá niêm yết</h2>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ($services as $srv): ?>
                    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm hover:shadow-md hover:border-secondary/40 transition flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                                <i data-lucide="stethoscope" class="w-5 h-5"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-dominant-bg border border-dominant-border text-[11px] font-semibold text-slate-600">
                                <?= htmlspecialchars($srv['category']) ?>
                            </span>
                        </div>
                        <div>
                            <h3 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($srv['name']) ?></h3>
                            <div class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-accent"></i>
                                <span>Thực hiện tại: <?= htmlspecialchars($srv['room']) ?></span>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-dominant-border flex items-center justify-between">
                            <span class="text-xs text-slate-400">Đơn giá niêm yết</span>
                            <span class="font-display font-extrabold text-lg text-accent"><?= formatMoney($srv['price']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Doctors Grid -->
        <section id="doctors" class="bg-white border-y border-dominant-border py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-secondary tracking-tight">Đội Ngũ Chuyên Gia</h2>
                </div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <?php
                    $docPhotos = [
                        'public/images/doctors/doctor1.webp',
                        'public/images/doctors/doctor2.jpg',
                        'public/images/doctors/doctor3.avif',
                        'public/images/doctors/doctor4.jpg',
                    ];
                    foreach ($doctors as $i => $doc):
                        $stBadge = ($doc['status'] === 'off')
                            ? 'bg-red-50 text-red-700 border-red-200'
                            : ($doc['status'] === 'busy' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                        $photo = $docPhotos[$i % count($docPhotos)];
                    ?>
                        <div class="bg-dominant-bg/50 rounded-3xl overflow-hidden border border-dominant-border hover:border-secondary hover:bg-white transition flex flex-col">
                            <div class="relative">
                                <img src="<?= $photo ?>" alt="<?= htmlspecialchars($doc['name']) ?>" class="w-full h-72 sm:h-80 object-cover object-top">
                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[11px] font-bold border bg-white/95 <?= $stBadge ?>">
                                    <?= $doc['status'] === 'off' ? 'Tạm nghỉ' : ($doc['status'] === 'busy' ? 'Đang khám' : 'Sẵn sàng') ?>
                                </span>
                            </div>
                            <div class="p-5">
                                <h3 class="font-display font-bold text-base text-slate-900 leading-snug"><?= htmlspecialchars($doc['name']) ?></h3>
                                <div class="text-xs font-semibold text-secondary mt-1"><?= htmlspecialchars($doc['specialty']) ?></div>
                                <div class="text-xs text-slate-500 mt-2 space-y-1">
                                    <div>Buồng mặc định: <strong><?= htmlspecialchars($doc['current_room']) ?></strong></div>
                                    <div>Đánh giá: <strong class="text-amber-600"><?= number_format((float)$doc['rating'], 1) ?> ★</strong> (<?= (int)$doc['reviews'] ?> lượt)</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Reviews Strip -->
        <section id="reviews" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="mb-8">
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Phản hồi thực tế đã kiểm duyệt</span>
                <h2 class="font-display font-extrabold text-2xl text-secondary mt-1">Phụ Huynh Nói Gì Về KidCare?</h2>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php if (empty($reviews)): ?>
                    <div class="col-span-full bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có đánh giá công khai.</div>
                <?php else: foreach ($reviews as $rv): ?>
                    <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($rv['parent_name']) ?></span>
                            <span class="text-amber-500 font-bold text-xs"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">"<?= htmlspecialchars($rv['comment']) ?>"</p>
                        <div class="text-[11px] text-slate-400 flex justify-between pt-2 border-t border-dominant-border">
                            <span>Bác sĩ: <?= htmlspecialchars($rv['doctor']) ?></span>
                            <span><?= htmlspecialchars($rv['date']) ?></span>
                        </div>
                        <?php if (!empty($rv['reply'])): ?>
                            <div class="p-3 rounded-2xl bg-secondary-light/60 text-xs text-secondary font-medium">
                                <strong>KidCare phản hồi:</strong> <?= htmlspecialchars($rv['reply']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </section>

        <!-- Quick Guest Booking Form -->
        <section id="booking" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="bg-white rounded-3xl border border-dominant-border shadow-xl overflow-hidden grid md:grid-cols-5">
                <div class="md:col-span-2 bg-secondary text-white p-7 flex flex-col justify-between">
                    <div class="space-y-4">
                        <h2 class="font-display font-extrabold text-2xl leading-snug">Đặt Lịch Khám Cho Bé Ngay Hôm Nay</h2>
                        <p class="text-xs sm:text-sm text-sky-100 leading-relaxed">
                            Đến nơi chỉ cần đọc số điện thoại để nhận số thứ tự.
                        </p>
                    </div>
                    <div class="space-y-2.5 text-xs pt-6 border-t border-white/15">
                        <div class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4 text-accent"></i> Hotline: <?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?></div>
                        <div class="flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4 text-accent"></i> <?= htmlspecialchars($settings['address'] ?? '86 Hoa Lan, Phú Nhuận') ?></div>
                    </div>
                </div>

                <?php if (!empty($parent)): ?>
                    <form id="kc-home-customer-booking-form" class="md:col-span-3 p-7 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dominant-border">
                            <div class="text-xs">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Đã đăng nhập</span>
                                <strong class="text-slate-900 ml-1"><?= htmlspecialchars($parent['name'] ?? '') ?></strong>
                                <span class="text-slate-500">· <?= htmlspecialchars($parent['phone'] ?? '') ?></span>
                            </div>
                            <a href="index.php?page=customer&action=account&tab=children" class="text-[11px] font-bold text-secondary hover:underline">Quản lý hồ sơ bé →</a>
                        </div>

                        <?php if (empty($children)): ?>
                            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-2">
                                <div class="font-bold">Tài khoản chưa có hồ sơ Bé</div>
                                <p>Vui lòng thêm thông tin Bé trong Hồ sơ để đặt lịch khám chính thức nhanh chóng.</p>
                                <a href="index.php?page=customer&action=account&tab=children" class="inline-flex px-4 py-2 rounded-xl bg-secondary text-white font-bold text-xs">Thêm Hồ sơ Bé ngay →</a>
                            </div>
                        <?php else: ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Chọn Bé khám *</label>
                                <select name="child_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                                    <?php foreach ($children as $ch): ?>
                                        <option value="<?= (int)$ch['id'] ?>"><?= htmlspecialchars($ch['name']) ?> (<?= htmlspecialchars($ch['age']) ?> · <?= htmlspecialchars($ch['weight']) ?> kg)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Chọn Bác sĩ * <span class="text-slate-400 font-normal">(có thể chọn nhiều bác sĩ)</span></label>
                                <div class="grid sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                                    <?php foreach ($doctors as $d): $off = ($d['status'] ?? '') === 'off'; ?>
                                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-dominant-bg/40 hover:border-secondary cursor-pointer' ?> transition">
                                            <input type="checkbox" name="doctor_ids[]" value="<?= (int)$d['id'] ?>" <?= $off ? 'disabled' : '' ?> class="w-4 h-4 accent-emerald-600">
                                            <span class="min-w-0">
                                                <span class="block font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                                <span class="block text-[11px] text-slate-500 truncate"><?= htmlspecialchars($d['specialty']) ?> · <?= formatMoney($d['price'] ?? 0) ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Ngày khám *</label>
                                    <input type="date" name="booking_date" id="kc-guest-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncHomeGuestSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến *</label>
                                    <select name="slot_time" id="kc-guest-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white">
                                        <?php for ($h = 7; $h <= 20; $h++): if ($h === 12) continue; $tVal = sprintf('%02d:00', $h); $tLbl = sprintf('%02d:00 - %02d:00', $h, $h + 1); ?>
                                            <option value="<?= $tVal ?>"><?= $tLbl ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Lý do khám / Triệu chứng *</label>
                                    <input type="text" name="reason" required placeholder="VD: Ho, sốt nhẹ, khám định kỳ..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú thêm</label>
                                    <input type="text" name="notes" placeholder="VD: Bé uống siro, tránh thuốc đắng..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                                </div>
                            </div>
                            <div id="kc-home-cust-booking-result" class="hidden p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed"></div>
                            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2">
                                <i data-lucide="calendar-check-2" class="w-4 h-4"></i> Xác nhận Đặt lịch (Hồ sơ Bé)
                            </button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <form id="kc-guest-booking-form" class="md:col-span-3 p-7 space-y-4">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên Phụ huynh *</label>
                                <input type="text" name="parent_name" required placeholder="VD: Chị Nguyễn Lan Anh" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại *</label>
                                <input type="tel" name="phone" required placeholder="09xx xxx xxx" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Ngày khám *</label>
                                <input type="date" name="date" id="kc-guest-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncHomeGuestSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến *</label>
                                <select name="time" id="kc-guest-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white">
                                    <?php for ($h = 7; $h <= 20; $h++): if ($h === 12) continue; $tVal = sprintf('%02d:00', $h); $tLbl = sprintf('%02d:00 - %02d:00', $h, $h + 1); ?>
                                        <option value="<?= $tVal ?>"><?= $tLbl ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tùy chọn Bác sĩ</label>
                                <select name="doctor_id" id="kc-booking-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white">
                                    <option value="">-- Nhân viên tự sắp xếp bác sĩ --</option>
                                    <?php foreach ($doctors as $d): if (($d['status'] ?? '') === 'off') continue; ?>
                                        <option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['specialty']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú (tùy chọn)</label>
                                <input type="text" name="notes" placeholder="VD: Bé ho nhẹ, cần tư vấn..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                        </div>

                        <div id="kc-guest-booking-result" class="hidden p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed"></div>

                        <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i> Xác nhận Đặt lịch khám
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    function kcSyncHomeGuestSlots() {
        const dEl = document.getElementById('kc-guest-date');
        const tEl = document.getElementById('kc-guest-time');
        if (!dEl || !tEl) return;
        const now = new Date();
        const todayIso = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        const isToday = dEl.value === todayIso;
        const curH = now.getHours();
        let firstValid = null;
        Array.from(tEl.options).forEach(opt => {
            const h = parseInt((opt.value || '0').split(':')[0], 10);
            const past = isToday && h < curH;
            opt.disabled = past;
            opt.hidden = past;
            if (!past && firstValid === null) firstValid = opt.value;
        });
        if (tEl.selectedOptions[0]?.disabled && firstValid) tEl.value = firstValid;
    }
    document.addEventListener('DOMContentLoaded', kcSyncHomeGuestSlots);
    (function () {
        const track = document.getElementById('kc-hero-track');
        if (!track) return;
        const slider = document.getElementById('kc-hero-slider');
        const dots = Array.from(document.querySelectorAll('.kc-hero-dot'));
        const slideCount = track.children.length;
        let current = 0;
        let autoTimer = null;
        let dragging = false;
        let dragStartX = 0;
        let dragDeltaX = 0;

        function render(withTransition = true) {
            const pct = 100 / slideCount;
            track.style.transition = withTransition ? 'transform .6s cubic-bezier(.4,0,.2,1)' : 'none';
            track.style.transform = `translateX(${(-current * pct) + (dragDeltaX / slider.offsetWidth * pct)}%)`;
            dots.forEach((d, i) => d.classList.toggle('bg-white', i === current));
            dots.forEach((d, i) => d.classList.toggle('bg-white/60', i !== current));
        }

        function goTo(index) {
            current = (index + slideCount) % slideCount;
            render();
        }

        window.kcHeroGoTo = function (index) {
            goTo(index);
            restartAuto();
        };
        window.kcHeroGo = function (delta) {
            goTo(current + delta);
            restartAuto();
        };

        function startAuto() {
            autoTimer = setInterval(() => goTo(current + 1), 3000);
        }
        function restartAuto() {
            clearInterval(autoTimer);
            startAuto();
        }

        function dragStart(x) {
            dragging = true;
            dragStartX = x;
            dragDeltaX = 0;
            clearInterval(autoTimer);
        }
        function dragMove(x) {
            if (!dragging) return;
            dragDeltaX = x - dragStartX;
            render(false);
        }
        function dragEnd() {
            if (!dragging) return;
            dragging = false;
            const threshold = slider.offsetWidth * 0.12;
            if (dragDeltaX < -threshold) current = (current + 1) % slideCount;
            else if (dragDeltaX > threshold) current = (current - 1 + slideCount) % slideCount;
            dragDeltaX = 0;
            render();
            restartAuto();
        }

        track.addEventListener('pointerdown', (e) => dragStart(e.clientX));
        window.addEventListener('pointermove', (e) => dragMove(e.clientX));
        window.addEventListener('pointerup', dragEnd);
        track.addEventListener('touchstart', (e) => dragStart(e.touches[0].clientX), { passive: true });
        track.addEventListener('touchmove', (e) => dragMove(e.touches[0].clientX), { passive: true });
        track.addEventListener('touchend', dragEnd);

        slider.addEventListener('mouseenter', () => clearInterval(autoTimer));
        slider.addEventListener('mouseleave', restartAuto);

        render(false);
        startAuto();
    })();

    document.getElementById('kc-home-customer-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const picked = form.querySelectorAll('input[name="doctor_ids[]"]:checked');
        if (!picked.length) {
            showToast('Chưa chọn bác sĩ', 'Vui lòng chọn ít nhất một bác sĩ.', 'warning');
            return;
        }
        const box = document.getElementById('kc-home-cust-booking-result');
        try {
            const res = await kcPost('index.php?page=customer&action=booking_submit', new FormData(form));
            const count = (res.appointments || [res.appointment]).length;
            const msg = count > 1
                ? `Đã đặt ${count} lịch hẹn chính thức cho ${count} bác sĩ vào ngày ${res.appointment.date}.`
                : `Đặt lịch chính thức thành công! Mã: ${res.appointment.id} (${res.appointment.time_range || res.appointment.time} · ${res.appointment.date})`;
            box.textContent = msg;
            box.classList.remove('hidden');
            showToast('Đặt lịch thành công!', msg, 'success');
            form.reset();
            kcSyncHomeGuestSlots();
        } catch (err) {
            showToast('Không thể đặt lịch', err.message, 'error');
        }
    });

    document.getElementById('kc-guest-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const box = document.getElementById('kc-guest-booking-result');
        try {
            const res = await kcPost('index.php?page=home&action=guest_booking', new FormData(form));
            box.textContent = res.message;
            box.classList.remove('hidden');
            showToast('Đặt lịch thành công!', res.message, 'success');
            form.reset();
        } catch (err) {
            showToast('Không thể đặt lịch', err.message, 'error');
        }
    });
    </script>
</body>
</html>
