<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'KidCare — Phòng Khám Chuyên Khoa Nhi') ?></title>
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
                    <img src="public/images/hero-banner-3.png" alt="Đội ngũ bác sĩ KidCare" class="w-[33.3333%] h-full object-cover shrink-0 pointer-events-none" style="object-position: center 20%;" draggable="false">
                </div>

                <button type="button" onclick="kcHeroGo(-1)" aria-label="Ảnh trước" class="kc-hero-nav-btn absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/80 hover:bg-white text-secondary shadow-md flex items-center justify-center transition">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </button>
                <button type="button" onclick="kcHeroGo(1)" aria-label="Ảnh kế tiếp" class="kc-hero-nav-btn absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/80 hover:bg-white text-secondary shadow-md flex items-center justify-center transition">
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
                        $photo = $docPhotos[$i % count($docPhotos)];
                    ?>
                        <div class="bg-dominant-bg/50 rounded-3xl overflow-hidden border border-dominant-border hover:border-secondary hover:bg-white transition flex flex-col">
                            <img src="<?= $photo ?>" alt="<?= htmlspecialchars($doc['name']) ?>" class="w-full h-72 sm:h-80 object-cover object-top">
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

        <section id="services" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="mb-8">
                <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-secondary">Dịch vụ &amp; Bảng giá niêm yết</h2>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $svcPhotos = [
                    1 => 'public/images/services/svc1-kham-nhi.jpg',
                    2 => 'public/images/services/svc2-noi-soi-tmh.jpg',
                    3 => 'public/images/services/svc3-test-cum.jpg',
                    4 => 'public/images/services/svc4-test-rsv.jpg',
                    5 => 'public/images/services/svc5-xong-khi-dung.jpg',
                    6 => 'public/images/services/svc6-hut-rua-mui.jpg',
                ];
                $svcPhotoFallback = array_values($svcPhotos);
                ?>
                <?php foreach ($services as $i => $srv): ?>
                    <?php $photo = $svcPhotos[(int)$srv['id']] ?? $svcPhotoFallback[$i % count($svcPhotoFallback)]; ?>
                    <div class="bg-white rounded-3xl overflow-hidden border border-dominant-border shadow-sm hover:shadow-md hover:border-secondary/40 transition flex flex-col">
                        <img src="<?= $photo ?>" alt="<?= htmlspecialchars($srv['name']) ?>" class="w-full h-40 object-cover">
                        <div class="p-5 space-y-2">
                            <h3 class="font-display font-bold text-base text-slate-900"><?= htmlspecialchars($srv['name']) ?></h3>
                            <span class="block font-display font-extrabold text-lg text-accent"><?= formatMoney($srv['price']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Reviews Strip -->
        <section id="reviews" class="py-14 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-8">
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Đánh giá từ phụ huynh</span>
                <h2 class="font-display font-extrabold text-2xl text-secondary mt-1">Phụ Huynh Nói Gì Về KidCare?</h2>
            </div>

            <?php if (empty($reviews)): ?>
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có đánh giá công khai.</div>
                </div>
            <?php elseif (count($reviews) <= 3): ?>
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <?php foreach ($reviews as $rv): ?>
                            <div class="kc-review-card bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3 flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($rv['parent_name']) ?></span>
                                        <span class="text-amber-500 font-bold text-xs shrink-0"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                                    </div>
                                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed line-clamp-4">"<?= htmlspecialchars($rv['comment']) ?>"</p>
                                </div>
                                <div class="space-y-3">
                                    <div class="text-[11px] text-slate-400 flex justify-between gap-2 pt-2 border-t border-dominant-border">
                                        <span class="truncate">Bác sĩ: <?= htmlspecialchars($rv['doctor']) ?></span>
                                        <span class="shrink-0"><?= htmlspecialchars($rv['date']) ?></span>
                                    </div>
                                    <?php if (!empty($rv['reply'])): ?>
                                        <div class="p-3 rounded-2xl bg-secondary-light/60 text-xs text-secondary font-medium line-clamp-3">
                                            <strong>KidCare phản hồi:</strong> <?= htmlspecialchars($rv['reply']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else:
                $marqueeReviews = $reviews;
                while (count($marqueeReviews) < 6) {
                    $marqueeReviews = array_merge($marqueeReviews, $reviews);
                }
            ?>
                <div class="kc-reviews-mask">
                    <div class="kc-reviews-track" style="animation-duration: <?= max(35, count($marqueeReviews) * 5) ?>s;">
                        <?php foreach (array_merge($marqueeReviews, $marqueeReviews) as $rv): ?>
                            <div class="kc-review-card w-[300px] sm:w-[340px] shrink-0 bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3 flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($rv['parent_name']) ?></span>
                                        <span class="text-amber-500 font-bold text-xs shrink-0"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                                    </div>
                                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed line-clamp-4">"<?= htmlspecialchars($rv['comment']) ?>"</p>
                                </div>
                                <div class="space-y-3">
                                    <div class="text-[11px] text-slate-400 flex justify-between gap-2 pt-2 border-t border-dominant-border">
                                        <span class="truncate">Bác sĩ: <?= htmlspecialchars($rv['doctor']) ?></span>
                                        <span class="shrink-0"><?= htmlspecialchars($rv['date']) ?></span>
                                    </div>
                                    <?php if (!empty($rv['reply'])): ?>
                                        <div class="p-3 rounded-2xl bg-secondary-light/60 text-xs text-secondary font-medium line-clamp-3">
                                            <strong>KidCare phản hồi:</strong> <?= htmlspecialchars($rv['reply']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <style>
            .kc-reviews-mask {
                overflow: hidden;
                -webkit-mask-image: linear-gradient(to right, transparent, black 48px, black calc(100% - 48px), transparent);
                mask-image: linear-gradient(to right, transparent, black 48px, black calc(100% - 48px), transparent);
            }
            .kc-reviews-track {
                display: flex;
                align-items: stretch;
                gap: 1.25rem;
                width: max-content;
                padding: 0 1.25rem;
                animation-name: kc-reviews-scroll;
                animation-timing-function: linear;
                animation-iteration-count: infinite;
            }
            .kc-reviews-mask:hover .kc-reviews-track {
                animation-play-state: paused;
            }
            @keyframes kc-reviews-scroll {
                from { transform: translateX(0); }
                to { transform: translateX(-50%); }
            }
            @media (prefers-reduced-motion: reduce) {
                .kc-reviews-track { animation: none; }
            }
        </style>

        <!-- Quick Guest Booking Form -->
        <section id="booking" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="bg-white rounded-3xl border border-dominant-border shadow-xl grid md:grid-cols-5">
                <div class="md:col-span-2 bg-secondary">
                    <img src="public/images/booking-doctor-child.png" alt="Bác sĩ khám cho bé" class="w-full h-full min-h-[320px] object-cover rounded-t-3xl md:rounded-t-none md:rounded-l-3xl">
                </div>

                <?php $bookableHomeDoctors = $doctors ?? []; ?>
                    <form id="kc-guest-booking-form" class="md:col-span-3 p-7 sm:p-9 space-y-4">
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden">
                        <h2 class="font-display font-extrabold text-2xl leading-snug text-secondary">Đặt Lịch Khám Cho Bé Ngay Hôm Nay</h2>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên bé *</label>
                                <input type="text" name="patient" required placeholder="VD: Bé Nguyễn Minh Khôi" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Ngày sinh bé *</label>
                                <input type="date" name="dob" required max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Giới tính bé *</label>
                                <select name="gender" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white focus:outline-none focus:border-secondary">
                                    <option value="Nam">Nam</option>
                                    <option value="Nữ">Nữ</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mã số định danh <span class="font-normal text-slate-400">(Tùy chọn)</span></label>
                                <input type="text" name="national_id" placeholder="Mã định danh / Giấy khai sinh (nếu có)" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                        </div>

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

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Ngày khám *</label>
                                <input type="date" name="date" id="kc-guest-date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcSyncHomeGuestSlots()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ dự kiến *</label>
                                <select name="time" id="kc-guest-time" required onchange="kcRenderGuestSeq(); kcApplyGuestDoctorAvailability();" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary bg-white"></select>
                            </div>
                        </div>
                        <div id="kc-guest-shift-note" class="hidden text-xs p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 leading-relaxed"></div>
                        <div id="kc-guest-seq-preview" class="hidden text-xs p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900"></div>

                        <div class="relative" data-kc-doc-panel-wrap>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bác sĩ phụ trách <span class="font-normal text-slate-400">(Tùy chọn)</span></label>
                            <button type="button" id="kc-guest-doc-toggle-btn" onclick="kcToggleGuestDocPanel()" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                <span id="kc-guest-doc-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span id="kc-guest-doc-badge" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                                </span>
                            </button>
                            <p class="text-[11px] text-slate-400 mt-1">Chỉ hiển thị bác sĩ còn trống lịch đúng khung giờ bạn đã chọn ở trên; bác sĩ đã kín lịch sẽ bị mờ đi và không thể chọn.</p>

                            <div id="kc-guest-doctors-wrap" class="hidden absolute z-30 left-0 right-0 top-full mt-1 p-3 rounded-2xl border border-dominant-border bg-white shadow-2xl space-y-2">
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
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú</label>
                            <textarea name="notes" rows="2" placeholder="VD: Bé ho nhẹ, 3 tuổi, cần tư vấn hoặc dặn dò thêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary"></textarea>
                        </div>

                        <button type="submit" id="kc-guest-submit-btn" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i> Xác nhận đặt lịch
                        </button>
                    </form>
            </div>
        </section>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    let _kcHomeGuestSchedule = null;
    let _kcHomeGuestBaseSchedule = null;

    document.addEventListener('click', function(e) {
        document.querySelectorAll('[data-kc-doc-panel-wrap]').forEach(wrap => {
            if (!wrap.contains(e.target)) {
                wrap.querySelector('[id$="-doctors-wrap"]')?.classList.add('hidden');
            }
        });
    });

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
        try {
            const sch = await KcBookingFlow.fetchSchedule({ date: dEl.value, doctors: docs });
            _kcHomeGuestSchedule = sch;
            _kcHomeGuestBaseSchedule = docs.length === 0 ? sch : await KcBookingFlow.fetchSchedule({ date: dEl.value, doctors: [] });
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, '', noteEl);
            kcRenderGuestSeq();
            kcApplyGuestDoctorAvailability();
        } catch (err) {
            console.error(err);
        }
    }
    function kcApplyGuestDoctorAvailability() {
        const tEl = document.getElementById('kc-guest-time');
        const btn = document.getElementById('kc-guest-doc-toggle-btn');
        const timeVal = tEl?.value || '';
        const validTime = !!timeVal && !KcBookingFlow.isLockedOptionValue(timeVal);
        KcBookingFlow.setDoctorPickerEnabled(btn, validTime);
        if (!validTime) {
            KcBookingFlow.applyDoctorAvailability('.kc-guest-doc-cb', null, '');
            kcRefreshGuestDocSummary();
            return;
        }
        const unchecked = KcBookingFlow.applyDoctorAvailability('.kc-guest-doc-cb', _kcHomeGuestBaseSchedule, timeVal);
        kcRefreshGuestDocSummary();
        if (unchecked) kcSyncHomeGuestSlots();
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
    });
    (function () {
        const track = document.getElementById('kc-hero-track');
        if (!track) return;
        const slider = document.getElementById('kc-hero-slider');
        const dots = Array.from(document.querySelectorAll('.kc-hero-dot'));
        const slideCount = track.children.length;

        // Clone the first/last slide so the track can keep sliding in one direction
        // past the ends, then snap back invisibly — avoids the "reverse through all
        // slides" look when wrapping from the last slide back to the first.
        const firstClone = track.children[0].cloneNode(true);
        const lastClone = track.children[slideCount - 1].cloneNode(true);
        firstClone.setAttribute('aria-hidden', 'true');
        lastClone.setAttribute('aria-hidden', 'true');
        track.insertBefore(lastClone, track.firstChild);
        track.appendChild(firstClone);

        const totalSlides = track.children.length;
        Array.from(track.children).forEach((el) => { el.style.width = (100 / totalSlides) + '%'; });
        track.style.width = (totalSlides * 100) + '%';

        let position = 1; // index into track children; 1 maps to real slide 0
        let current = 0;  // logical slide index (0-based) used for the dots
        let autoTimer = null;
        let dragging = false;
        let dragStartX = 0;
        let dragDeltaX = 0;

        function render(withTransition = true) {
            const pct = 100 / totalSlides;
            track.style.transition = withTransition ? 'transform .6s cubic-bezier(.4,0,.2,1)' : 'none';
            track.style.transform = `translateX(${(-position * pct) + (dragDeltaX / slider.offsetWidth * pct)}%)`;
            dots.forEach((d, i) => d.classList.toggle('bg-white', i === current));
            dots.forEach((d, i) => d.classList.toggle('bg-white/60', i !== current));
        }

        function snapIfNeeded() {
            if (position === totalSlides - 1) {
                track.addEventListener('transitionend', function handler(e) {
                    if (e.target !== track) return;
                    track.removeEventListener('transitionend', handler);
                    position = 1;
                    render(false);
                });
            } else if (position === 0) {
                track.addEventListener('transitionend', function handler(e) {
                    if (e.target !== track) return;
                    track.removeEventListener('transitionend', handler);
                    position = slideCount;
                    render(false);
                });
            }
        }

        function goNext() {
            position += 1;
            current = (current + 1) % slideCount;
            render();
            snapIfNeeded();
        }

        function goPrev() {
            position -= 1;
            current = (current - 1 + slideCount) % slideCount;
            render();
            snapIfNeeded();
        }

        function goTo(index) {
            current = (index + slideCount) % slideCount;
            position = current + 1;
            render();
        }

        window.kcHeroGoTo = function (index) {
            goTo(index);
            restartAuto();
        };
        window.kcHeroGo = function (delta) {
            if (delta > 0) goNext(); else goPrev();
            restartAuto();
        };

        function startAuto() {
            autoTimer = setInterval(goNext, 3000);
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
            const delta = dragDeltaX;
            dragDeltaX = 0;
            if (delta < -threshold) goNext();
            else if (delta > threshold) goPrev();
            else render();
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

    document.getElementById('kc-guest-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const tEl = document.getElementById('kc-guest-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            const lockCode = tEl.selectedOptions[0]?.getAttribute('data-lock-code') || '';
            const isEnded = lockCode === 'CA_DA_KET_THUC';
            const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason')
                || (isEnded ? 'Ca khám này đã kết thúc. Vui lòng chọn các ca còn lại trong ngày hoặc chọn sang ngày mới.' : 'Bạn không thể đặt lịch khi ca đang diễn ra. Vui lòng chọn các ca còn lại hoặc chọn ngày mới.');
            showToast(isEnded ? 'Ca khám đã kết thúc' : 'Không thể đặt lịch ca đang diễn ra', msg, 'warning');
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
