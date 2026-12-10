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
                            Đến phòng khám chỉ cần đọc Tên bé (hoặc Tên phụ huynh) &amp; Số điện thoại tại quầy Lễ tân để được tiếp nhận.
                        </p>
                    </div>
                    <div class="space-y-2.5 text-xs pt-6 border-t border-white/15">
                        <div class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4 text-accent"></i> Hotline: <?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?></div>
                        <div class="flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4 text-accent"></i> <?= htmlspecialchars($settings['address'] ?? '86 Hoa Lan, Phú Nhuận') ?></div>
                    </div>
                </div>

                <?php $bookableHomeDoctors = $doctors ?? []; ?>
                <?php if (!empty($parent)): ?>
                    <form id="kc-home-customer-booking-form" class="md:col-span-3 p-6 sm:p-7 space-y-4">
                        <input type="hidden" name="appointment_type" id="kc-home-cust-type" value="Khám thường">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dominant-border">
                            <div class="text-xs">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Cổng Phụ huynh</span>
                                <strong class="text-slate-900 ml-1"><?= htmlspecialchars($parent['name'] ?? '') ?></strong>
                                <span class="text-slate-500">· <?= htmlspecialchars($parent['phone'] ?? '') ?></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="index.php?page=customer&action=account&tab=appointments" class="px-3 py-1.5 rounded-lg border border-dominant-border text-[11px] font-bold text-secondary hover:bg-secondary-light transition">
                                    Lịch hẹn (<?= count($upcomingAppts ?? []) ?>)
                                </a>
                                <?php if (!empty($reexams) || !empty($pastVisits)): ?>
                                    <div class="inline-flex p-1 rounded-xl bg-dominant-bg border border-dominant-border gap-1">
                                        <button type="button" id="kc-home-mode-new" onclick="kcSetHomeCustMode('new')" class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-secondary text-white shadow-sm cursor-pointer">Đặt lịch mới</button>
                                        <button type="button" id="kc-home-mode-reexam" onclick="kcSetHomeCustMode('reexam')" class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 hover:text-secondary cursor-pointer">Tái khám (<?= count($reexams ?: $pastVisits) ?>)</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (empty($children)): ?>
                            <div id="kc-home-child-empty-wrap">
                                <input type="hidden" name="child_id" id="kc-home-cust-child-hidden" value="0">
                                <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200 text-sky-900 text-xs flex flex-wrap items-center justify-between gap-2">
                                    <span>Tài khoản chưa có hồ sơ bé — bạn vẫn có thể đặt lịch ngay (ghi nhận <strong>Chưa có thông tin bé</strong> để Lễ tân bổ sung tại quầy).</span>
                                    <button type="button" onclick="openModal('kc-home-add-child-modal')" class="font-bold text-secondary underline cursor-pointer">+ Thêm hồ sơ bé ngay</button>
                                </div>
                            </div>
                            <div id="kc-home-child-select-wrap" class="hidden">
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-slate-700">Chọn Bé khám *</label>
                                    <button type="button" onclick="openModal('kc-home-add-child-modal')" class="text-[11px] font-bold text-accent hover:underline cursor-pointer">+ Thêm hồ sơ bé</button>
                                </div>
                                <select name="child_id" id="kc-home-cust-child" disabled onchange="kcPrefillHomeFollowup()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary"></select>
                            </div>
                        <?php else: ?>
                            <div id="kc-home-child-select-wrap">
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-slate-700">Chọn Bé khám *</label>
                                    <button type="button" onclick="openModal('kc-home-add-child-modal')" class="text-[11px] font-bold text-accent hover:underline cursor-pointer">+ Thêm hồ sơ bé</button>
                                </div>
                                <select name="child_id" id="kc-home-cust-child" required onchange="kcPrefillHomeFollowup()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                                    <?php foreach ($children as $ch): ?>
                                        <option value="<?= (int)$ch['id'] ?>" data-child-name="<?= htmlspecialchars($ch['name']) ?>"><?= htmlspecialchars($ch['name']) ?> (<?= htmlspecialchars($ch['age']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($reexams) || !empty($pastVisits)): ?>
                            <div id="kc-home-cust-reexam-wrap" class="hidden p-3.5 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-2.5">
                                <?php if (!empty($reexams)): ?>
                                    <div class="text-xs font-bold text-orange-900">Lịch tái khám được Bác sĩ / Nhân viên hẹn trước</div>
                                    <div class="grid sm:grid-cols-2 gap-2">
                                        <?php foreach ($reexams as $rx): ?>
                                            <div class="p-2.5 rounded-xl bg-white border border-orange-200 flex items-center justify-between gap-2 text-[11px]">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($rx['child_name']) ?> · <?= htmlspecialchars($rx['doctor']) ?></div>
                                                    <div class="text-orange-800">Hẹn: <?= htmlspecialchars($rx['date']) ?></div>
                                                </div>
                                                <button type="button" onclick="kcApplyHomeReexam(<?= json_attr($rx) ?>)" class="px-2.5 py-1 rounded-lg bg-accent text-white font-bold shrink-0 cursor-pointer">Chọn</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($pastVisits)): ?>
                                    <div>
                                        <label class="block text-[11px] font-bold text-orange-900 mb-1">Chọn lượt khám cũ cần tái khám (tự gợi ý Bác sĩ cũ)</label>
                                        <select name="ma_luot_kham_truoc" id="kc-home-cust-past-visit" onchange="kcOnPickHomePastVisit(this)" class="w-full px-3 py-2 rounded-xl border border-orange-200 bg-white text-xs">
                                            <option value="">— Chọn lượt khám trước (tùy chọn) —</option>
                                            <?php foreach ($pastVisits as $pv): ?>
                                                <option value="<?= (int)($pv['id'] ?? 0) ?>" data-doc-id="<?= (int)($pv['doctor_id'] ?? 0) ?>" data-child-id="<?= (int)($pv['patient_id'] ?? 0) ?>"><?= htmlspecialchars(($pv['date'] ?? '') . ' · ' . ($pv['child_name'] ?? '') . ' · ' . ($pv['doctor'] ?? '') . ' — ' . ($pv['diagnosis'] ?? '')) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Chuyên khoa (Tùy chọn)</label>
                                <select name="specialty" id="kc-home-cust-spec" onchange="kcSyncHomeCustSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                                    <option value="">Tất cả chuyên khoa Nhi</option>
                                    <?php foreach ($specialties ?? [] as $sp): $spName = is_array($sp) ? (string)($sp['name'] ?? '') : (string)$sp; ?>
                                        <option value="<?= htmlspecialchars($spName) ?>"><?= htmlspecialchars($spName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Bác sĩ (Bỏ trống = Khám thường)</label>
                                <button type="button" onclick="kcToggleHomeCustDocPanel()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                    <span id="kc-home-cust-doc-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <span id="kc-home-cust-doc-badge" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div id="kc-home-cust-doctors-wrap" class="hidden p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-secondary">Bác sĩ đang nhận lịch</span>
                                <button type="button" onclick="kcClearHomeCustDoctors()" class="text-[11px] font-bold text-slate-500 hover:text-rose-600 cursor-pointer">Bỏ chọn</button>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                                <?php foreach ($bookableHomeDoctors as $d): ?>
                                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border bg-white hover:border-secondary cursor-pointer transition">
                                        <input type="checkbox" name="doctor_ids[]" value="<?= (int)$d['id'] ?>" data-doc-name="<?= htmlspecialchars($d['name']) ?>" onchange="kcOnHomeCustDocsChanged()" class="kc-home-cust-doc w-4 h-4 accent-emerald-600">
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
                                <input type="date" name="booking_date" id="kc-home-cust-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncHomeCustSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến *</label>
                                <select name="slot_time" id="kc-home-cust-time" required onchange="kcRenderHomeCustSeq()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white"></select>
                            </div>
                        </div>
                        <div id="kc-home-cust-shift-note" class="hidden text-xs p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900"></div>
                        <div id="kc-home-cust-seq-preview" class="hidden text-xs p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900"></div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú</label>
                            <textarea name="notes" rows="2" placeholder="VD: Bé ho, sốt nhẹ, khám định kỳ, hoặc dặn dò thêm cho bác sĩ..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
                        </div>
                        <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="calendar-check-2" class="w-4 h-4"></i> Đặt Lịch Ngay
                        </button>
                    </form>
                <?php else: ?>
                    <form id="kc-guest-booking-form" class="md:col-span-3 p-6 sm:p-7 space-y-4">
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên Phụ huynh *</label>
                                <input type="text" name="parent_name" required placeholder="VD: Chị Nguyễn Lan Anh" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại * (10 số)</label>
                                <input type="tel" name="phone" required pattern="0[0-9]{9}" placeholder="09xxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Chuyên khoa (Tùy chọn)</label>
                                <select name="specialty" id="kc-guest-spec" onchange="kcSyncHomeGuestSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                                    <option value="">Tất cả chuyên khoa Nhi</option>
                                    <?php foreach ($specialties ?? [] as $sp): $spName = is_array($sp) ? (string)($sp['name'] ?? '') : (string)$sp; ?>
                                        <option value="<?= htmlspecialchars($spName) ?>"><?= htmlspecialchars($spName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Bác sĩ (Bỏ trống = Khám thường)</label>
                                <button type="button" onclick="kcToggleGuestDocPanel()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                    <span id="kc-guest-doc-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <span id="kc-guest-doc-badge" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div id="kc-guest-doctors-wrap" class="hidden p-3 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-secondary">Bác sĩ đang nhận lịch</span>
                                <button type="button" onclick="kcClearGuestDoctors()" class="text-[11px] font-bold text-slate-500 hover:text-rose-600 cursor-pointer">Bỏ chọn</button>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                                <?php foreach ($bookableHomeDoctors as $d): ?>
                                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border bg-white hover:border-secondary cursor-pointer transition">
                                        <input type="checkbox" name="doctor_ids[]" value="<?= (int)$d['id'] ?>" data-doc-name="<?= htmlspecialchars($d['name']) ?>" onchange="kcOnGuestDocsChanged()" class="kc-guest-doc-cb w-4 h-4 accent-emerald-600">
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
                                <input type="date" name="date" id="kc-guest-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncHomeGuestSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến *</label>
                                <select name="time" id="kc-guest-time" required onchange="kcRenderGuestSeq()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white"></select>
                            </div>
                        </div>
                        <div id="kc-guest-shift-note" class="hidden text-xs p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 leading-relaxed"></div>
                        <div id="kc-guest-seq-preview" class="hidden text-xs p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900"></div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú</label>
                            <textarea name="notes" rows="2" placeholder="VD: Bé ho nhẹ, 3 tuổi, cần tư vấn hoặc dặn dò thêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
                        </div>

                        <div class="p-3 rounded-xl bg-dominant-bg border border-dominant-border text-[11px] text-slate-600 leading-relaxed">
                            Đặt nhanh không cần tạo tài khoản. Đến phòng khám chỉ cần đọc <strong>Tên phụ huynh &amp; SĐT</strong> tại quầy Lễ tân trước 10 phút. Muốn đổi/hủy lịch vui lòng gọi hotline <?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?> nhờ Lễ tân hỗ trợ.
                        </div>

                        <button type="submit" id="kc-guest-submit-btn" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i> Xác nhận đặt lịch
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php if (!empty($parent)): ?>
        <!-- Quick Add Child Modal (Inline trong Form đặt lịch Trang chủ) -->
        <div id="kc-home-add-child-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-lg text-secondary">Thêm Hồ Sơ Bệnh Nhi Mới</h3>
                    <button type="button" data-modal-close="kc-home-add-child-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>
                <form id="kc-home-add-child-form" class="space-y-3 text-xs">
                    <div><label class="font-bold block mb-1">Họ tên bé *</label><input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                        <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Ghi chú hồ sơ bé (Dị ứng / Bệnh nền / Lưu ý đặc thù — tùy chọn)</label>
                        <textarea name="ghi_chu_ho_so" rows="2" placeholder="VD: Dị ứng Penicillin, bé hay nôn khi uống thuốc đắng..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                    </div>
                    <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-800">
                        Cân nặng và Chiều cao của bé sẽ được nhân viên y tế đo và cập nhật thực tế tại mỗi lần khám.
                    </div>
                    <button type="submit" class="w-full py-3 rounded-2xl bg-accent text-white font-bold text-sm cursor-pointer">Lưu hồ sơ bé &amp; Chọn đặt ngay</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    let _kcHomeCustSchedule = null;
    let _kcHomeGuestSchedule = null;
    let _kcHomeCustMode = 'new';

    function kcRefreshHomeCustSummary() {
        const picked = Array.from(document.querySelectorAll('.kc-home-cust-doc:checked'));
        const typeEl = document.getElementById('kc-home-cust-type');
        const lbl = document.getElementById('kc-home-cust-doc-label');
        const badge = document.getElementById('kc-home-cust-doc-badge');
        if (typeEl) {
            typeEl.value = (_kcHomeCustMode === 'reexam') ? 'Tái khám' : (picked.length > 0 ? 'Đích danh BS' : 'Khám thường');
        }
        if (lbl) lbl.textContent = picked.length > 0 ? picked.map(cb => cb.dataset.docName || 'Bác sĩ').join(', ') : 'Chọn bác sĩ';
        if (badge) {
            if (_kcHomeCustMode === 'reexam') {
                badge.textContent = picked.length > 0 ? `Tái khám · ${picked.length} BS` : 'Tái khám';
                badge.className = 'px-2 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[11px] font-bold shrink-0';
            } else if (picked.length > 0) {
                badge.textContent = `${picked.length} BS`;
                badge.className = 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold shrink-0';
            } else {
                badge.textContent = '';
                badge.className = 'hidden';
            }
        }
    }
    function kcToggleHomeCustDocPanel(forceOpen = null) {
        const box = document.getElementById('kc-home-cust-doctors-wrap');
        if (!box) return;
        const show = (forceOpen !== null) ? Boolean(forceOpen) : box.classList.contains('hidden');
        box.classList.toggle('hidden', !show);
    }
    function kcClearHomeCustDoctors() {
        document.querySelectorAll('.kc-home-cust-doc').forEach(cb => { cb.checked = false; });
        kcOnHomeCustDocsChanged();
    }
    function kcOnHomeCustDocsChanged() {
        kcRefreshHomeCustSummary();
        kcSyncHomeCustSlots();
    }
    function kcSetHomeCustMode(mode) {
        _kcHomeCustMode = (mode === 'reexam') ? 'reexam' : 'new';
        const btnNew = document.getElementById('kc-home-mode-new');
        const btnRe = document.getElementById('kc-home-mode-reexam');
        if (btnNew) btnNew.className = 'px-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer ' + (_kcHomeCustMode === 'new' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        if (btnRe) btnRe.className = 'px-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer ' + (_kcHomeCustMode === 'reexam' ? 'bg-accent text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        document.getElementById('kc-home-cust-reexam-wrap')?.classList.toggle('hidden', _kcHomeCustMode !== 'reexam');
        if (_kcHomeCustMode === 'reexam') kcPrefillHomeFollowup();
        kcRefreshHomeCustSummary();
        kcSyncHomeCustSlots();
    }
    function kcApplyHomeReexam(rx) {
        if (!rx) return;
        const cSel = document.getElementById('kc-home-cust-child');
        if (cSel && rx.patient_id) cSel.value = String(rx.patient_id);
        let matched = false;
        document.querySelectorAll('.kc-home-cust-doc').forEach(cb => {
            const hit = (rx.doctor_id && cb.value === String(rx.doctor_id)) || (rx.doctor && cb.dataset.docName === rx.doctor);
            cb.checked = hit;
            if (hit) matched = true;
        });
        if (matched) kcToggleHomeCustDocPanel(true);
        kcRefreshHomeCustSummary();
        kcSyncHomeCustSlots();
    }
    function kcOnPickHomePastVisit(sel) {
        const opt = sel.selectedOptions && sel.selectedOptions[0];
        if (!opt) return;
        const docId = opt.getAttribute('data-doc-id') || '';
        const childId = opt.getAttribute('data-child-id');
        if (childId && document.getElementById('kc-home-cust-child')) {
            document.getElementById('kc-home-cust-child').value = childId;
        }
        if (docId && docId !== '0') {
            document.querySelectorAll('.kc-home-cust-doc').forEach(cb => {
                cb.checked = (cb.value === docId);
            });
            kcToggleHomeCustDocPanel(true);
        }
        kcRefreshHomeCustSummary();
        kcSyncHomeCustSlots();
    }
    function kcPrefillHomeFollowup() {
        if (_kcHomeCustMode !== 'reexam') return;
        const cSel = document.getElementById('kc-home-cust-child');
        const cId = cSel?.value || '';
        const pvSel = document.getElementById('kc-home-cust-past-visit');
        if (!pvSel) return;
        const hit = Array.from(pvSel.options).find(o => o.getAttribute('data-child-id') === cId);
        if (hit && hit.value) {
            pvSel.value = hit.value;
            kcOnPickHomePastVisit(pvSel);
        }
    }
    async function kcSyncHomeCustSlots() {
        const dEl = document.getElementById('kc-home-cust-date');
        const tEl = document.getElementById('kc-home-cust-time');
        const noteEl = document.getElementById('kc-home-cust-shift-note');
        if (!dEl || !tEl || !window.KcBookingFlow) return;
        const docs = Array.from(document.querySelectorAll('.kc-home-cust-doc:checked')).map(cb => cb.value);
        const spec = document.getElementById('kc-home-cust-spec')?.value || '';
        try {
            const sch = await KcBookingFlow.fetchSchedule({ date: dEl.value, doctors: docs, specialty: spec });
            _kcHomeCustSchedule = sch;
            const chosen = KcBookingFlow.syncSelectWithSchedule(tEl, sch, '', noteEl);
            kcRenderHomeCustSeq(chosen);
        } catch (err) {
            console.error(err);
        }
    }
    function kcRenderHomeCustSeq() {
        const box = document.getElementById('kc-home-cust-seq-preview');
        const tEl = document.getElementById('kc-home-cust-time');
        const docs = Array.from(document.querySelectorAll('.kc-home-cust-doc:checked')).map(cb => cb.value);
        if (!box || !_kcHomeCustSchedule || docs.length < 2 || !tEl?.value) {
            box?.classList.add('hidden');
            return;
        }
        let plan = [];
        for (const sh of (_kcHomeCustSchedule.shifts || [])) {
            const sl = (sh.slots || []).find(s => s.time_start === tEl.value && !s.disabled);
            if (sl && Array.isArray(sl.sequential_plan)) { plan = sl.sequential_plan; break; }
        }
        if (plan.length >= 2) {
            box.innerHTML = '<strong>Lịch khám nối tiếp trong cùng ca:</strong> ' + plan.map((p, i) => `${i + 1}. ${escapeHtml(p.doctor_name)} (${escapeHtml(p.slot_label)})`).join(' → ');
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    function kcToggleGuestDocPanel() {
        document.getElementById('kc-guest-doctors-wrap')?.classList.toggle('hidden');
    }
    function kcClearGuestDoctors() {
        document.querySelectorAll('.kc-guest-doc-cb').forEach(cb => { cb.checked = false; });
        kcOnGuestDocsChanged();
    }
    function kcRefreshGuestDocSummary() {
        const picked = Array.from(document.querySelectorAll('.kc-guest-doc-cb:checked'));
        const lbl = document.getElementById('kc-guest-doc-label');
        const badge = document.getElementById('kc-guest-doc-badge');
        if (lbl) lbl.textContent = picked.length > 0 ? picked.map(cb => cb.dataset.docName || 'Bác sĩ').join(', ') : 'Chọn bác sĩ';
        if (badge) {
            if (picked.length > 0) {
                badge.textContent = `${picked.length} BS`;
                badge.className = 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold shrink-0';
            } else {
                badge.textContent = '';
                badge.className = 'hidden';
            }
        }
    }
    function kcOnGuestDocsChanged() {
        kcRefreshGuestDocSummary();
        kcSyncHomeGuestSlots();
    }
    async function kcSyncHomeGuestSlots() {
        const dEl = document.getElementById('kc-guest-date');
        const tEl = document.getElementById('kc-guest-time');
        const noteEl = document.getElementById('kc-guest-shift-note');
        if (!dEl || !tEl || !window.KcBookingFlow) return;
        const docs = Array.from(document.querySelectorAll('.kc-guest-doc-cb:checked')).map(cb => cb.value);
        const spec = document.getElementById('kc-guest-spec')?.value || '';
        try {
            const sch = await KcBookingFlow.fetchSchedule({ date: dEl.value, doctors: docs, specialty: spec });
            _kcHomeGuestSchedule = sch;
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, '', noteEl);
            kcRenderGuestSeq();
        } catch (err) {
            console.error(err);
        }
    }
    function kcRenderGuestSeq() {
        const box = document.getElementById('kc-guest-seq-preview');
        const tEl = document.getElementById('kc-guest-time');
        const docs = Array.from(document.querySelectorAll('.kc-guest-doc-cb:checked')).map(cb => cb.value);
        if (!box || !_kcHomeGuestSchedule || docs.length < 2 || !tEl?.value) {
            box?.classList.add('hidden');
            return;
        }
        let plan = [];
        for (const sh of (_kcHomeGuestSchedule.shifts || [])) {
            const sl = (sh.slots || []).find(s => s.time_start === tEl.value && !s.disabled);
            if (sl && Array.isArray(sl.sequential_plan)) { plan = sl.sequential_plan; break; }
        }
        if (plan.length >= 2) {
            box.innerHTML = '<strong>Lịch khám nối tiếp trong cùng ca:</strong> ' + plan.map((p, i) => `${i + 1}. ${escapeHtml(p.doctor_name)} (${escapeHtml(p.slot_label)})`).join(' → ');
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }
    document.addEventListener('DOMContentLoaded', () => {
        kcRefreshGuestDocSummary();
        kcSyncHomeGuestSlots();
        kcRefreshHomeCustSummary();
        kcSyncHomeCustSlots();
    });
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

    document.getElementById('kc-home-add-child-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await kcPost('index.php?page=customer&action=add_child', new FormData(e.target));
            const child = res.child;
            if (child && child.id) {
                const emptyWrap = document.getElementById('kc-home-child-empty-wrap');
                const hiddenEl = document.getElementById('kc-home-cust-child-hidden');
                if (emptyWrap) emptyWrap.classList.add('hidden');
                if (hiddenEl) hiddenEl.disabled = true;
                const selWrap = document.getElementById('kc-home-child-select-wrap');
                const sel = document.getElementById('kc-home-cust-child');
                if (selWrap && sel) {
                    selWrap.classList.remove('hidden');
                    sel.disabled = false;
                    sel.required = true;
                    const opt = document.createElement('option');
                    opt.value = child.id;
                    opt.setAttribute('data-child-name', child.name);
                    opt.textContent = `${child.name} (${child.age || ''})`;
                    opt.selected = true;
                    sel.appendChild(opt);
                }
            }
            closeModal('kc-home-add-child-modal');
            e.target.reset();
            showToast('Đã thêm hồ sơ bé!', 'Đã tự động chọn bé để đặt lịch.', 'success');
        } catch (err) { showToast('Không thể thêm bé', err.message, 'error'); }
    });

    async function kcSubmitHomeCustBooking(form, confirmReplace = false) {
        const fd = new FormData(form);
        if (confirmReplace) fd.append('confirm_replace', '1');
        const tEl = document.getElementById('kc-home-cust-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason') || 'Bạn không thể đặt lịch khi ca đang bắt đầu.';
            showToast('Không thể đặt lịch ca đã bắt đầu', msg, 'warning');
            return;
        }
        try {
            const res = await kcPost('index.php?page=customer&action=booking_submit', fd);
            if (res.conflict && res.existing) {
                const dateVn = fd.get('booking_date');
                const timeLbl = document.getElementById('kc-home-cust-time')?.selectedOptions[0]?.textContent || fd.get('slot_time');
                KcBookingFlow.showConflictModal(res.existing, dateVn, timeLbl, () => kcSubmitHomeCustBooking(form, true));
                return;
            }
            const legs = res.appointments || [res.appointment];
            const first = legs[0];
            KcBookingFlow.showConfirmationModal({
                child_name: first.patient,
                date: first.date,
                shift_label: first.shift_label,
                time_range: first.time_range,
                appointment_type: first.appointment_type,
                doctor_summary: legs.map(l => `${l.doctor} (${l.time_range})`).join(' → '),
                notes: first.customer_note,
                status_label: first.workflow_status_label || 'Đã đặt lịch',
            }, () => {
                form.reset();
                kcRefreshHomeCustSummary();
                kcSyncHomeCustSlots();
            });
        } catch (err) {
            showToast('Không thể đặt lịch', err.message, 'error');
        }
    }

    document.getElementById('kc-home-customer-booking-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        kcSubmitHomeCustBooking(e.target, false);
    });

    document.getElementById('kc-guest-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const tEl = document.getElementById('kc-guest-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason') || 'Bạn không thể đặt lịch khi ca đang bắt đầu.';
            showToast('Không thể đặt lịch ca đã bắt đầu', msg, 'warning');
            return;
        }
        try {
            const res = await kcPost('index.php?page=home&action=guest_booking', new FormData(form));
            if (res.confirmation) {
                KcBookingFlow.showConfirmationModal(res.confirmation, () => {
                    form.reset();
                    kcRefreshGuestDocSummary();
                    kcSyncHomeGuestSlots();
                });
            } else {
                showToast('Đặt lịch thành công!', res.message, 'success');
                form.reset();
            }
        } catch (err) {
            showToast('Không thể đặt lịch', err.message, 'error');
        }
    });
    </script>
</body>
</html>
