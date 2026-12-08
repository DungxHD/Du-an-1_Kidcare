<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Đặt lịch khám') ?> — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-accent">Đặt lịch trực tuyến 24/7</span>
                <h1 class="font-display font-extrabold text-2xl text-secondary mt-0.5">Đặt Lịch Khám Cho Bé</h1>
            </div>
            <a href="index.php?page=customer&action=home_appointments" class="px-4 py-2 rounded-xl border border-dominant-border bg-white text-xs font-bold text-secondary hover:bg-secondary-light transition">
                Xem lịch hẹn đã đặt
            </a>
        </div>

        <form id="kc-cust-booking-form" class="bg-white rounded-3xl p-6 sm:p-8 border border-dominant-border shadow-sm space-y-6">
            <!-- Step 1: Select Child -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">1</span>
                        Chọn Hồ Sơ Bệnh Nhi
                    </label>
                    <a href="index.php?page=customer&action=children" class="text-xs font-bold text-accent hover:underline">+ Thêm hồ sơ bé</a>
                </div>
                <?php if (empty($children)): ?>
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-800">Chưa có hồ sơ bé nào. Vui lòng thêm bé ở mục Hồ sơ Bệnh nhi trước khi đặt lịch.</div>
                <?php else: ?>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <?php foreach ($children as $idx => $c): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="child_id" value="<?= (int)$c['id'] ?>" class="peer sr-only" <?= $idx === 0 ? 'checked' : '' ?>>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 peer-checked:border-accent peer-checked:bg-accent-light/40 peer-checked:ring-2 peer-checked:ring-accent/20 transition flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($c['avatar']) ?></span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($c['name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($c['age']) ?> · <?= htmlspecialchars($c['weight']) ?> kg</div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Select Doctor(s) & Date -->
            <div class="pt-4 border-t border-dominant-border">
                <div class="flex items-center justify-between mb-2.5">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">2</span>
                        Chọn Bác Sĩ Khám <span class="text-slate-400 font-normal text-xs">— có thể chọn nhiều bác sĩ</span>
                    </label>
                    <span id="cust-book-doctor-count" class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold">0 bác sĩ</span>
                </div>
                <div class="grid sm:grid-cols-2 gap-2.5">
                    <?php foreach ($doctors as $d): $off = ($d['status'] ?? '') === 'off'; ?>
                        <label class="flex items-center gap-3 p-3 rounded-2xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-dominant-bg/40 hover:border-accent cursor-pointer' ?> transition">
                            <input type="checkbox" name="doctor_ids[]" value="<?= (int)$d['id'] ?>" <?= $off ? 'disabled' : '' ?>
                                   onchange="kcOnDoctorPickChange()" class="cust-book-doctor-pick w-4 h-4 accent-emerald-600 <?= $off ? '' : 'cursor-pointer' ?>">
                            <span class="flex-1 min-w-0">
                                <span class="block font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                <span class="block text-xs text-slate-500"><?= htmlspecialchars($d['specialty']) ?> · <?= formatMoney($d['price']) ?><?= $off ? ' · Tạm nghỉ' : '' ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-4 border-t border-dominant-border">
                <label class="font-display font-bold text-sm text-secondary flex items-center gap-2 mb-2.5">
                    <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">3</span>
                    Ngày Khám Dự Kiến
                </label>
                <input type="date" name="booking_date" id="cust-book-date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="kcLoadBookingSlots()"
                    class="w-full sm:w-72 px-4 py-3 rounded-xl border border-dominant-border bg-white text-sm font-medium focus:outline-none focus:border-secondary">
            </div>

            <!-- Step 4: Live Slot Picker (chỉ áp dụng khi chọn đúng 1 bác sĩ) -->
            <div class="pt-4 border-t border-dominant-border" id="cust-slot-section">
                <div class="flex items-center justify-between mb-3">
                    <label class="font-display font-bold text-sm text-secondary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-secondary text-white text-xs flex items-center justify-center">4</span>
                        Chọn Khung Giờ Trống (<span id="slot-room-label" class="text-accent">PK101</span>)
                    </label>
                    <span class="text-xs text-slate-500">Mỗi khung cách nhau 1 tiếng</span>
                </div>
                <input type="hidden" name="slot_time" id="cust-book-slot">
                <div id="cust-slots-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5"></div>
            </div>
            <div class="pt-4 border-t border-dominant-border hidden" id="cust-slot-auto-note">
                <div class="p-3.5 rounded-2xl bg-accent-light text-accent-teal text-xs font-semibold">
                    Đã chọn nhiều bác sĩ — hệ thống sẽ tự động xếp khung giờ trống sớm nhất cho từng bác sĩ trong ngày đã chọn.
                </div>
            </div>

            <!-- Step 4: Reason & Submit -->
            <div class="grid sm:grid-cols-2 gap-4 pt-4 border-t border-dominant-border">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Lý do khám / Triệu chứng</label>
                    <input type="text" name="reason" required placeholder="VD: Bé sốt 38.5°C, ho khan về đêm..." class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú thêm cho Bác sĩ</label>
                    <input type="text" name="notes" placeholder="VD: Bé mới uống hạ sốt lúc 7h..." class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2">
                <i data-lucide="calendar-check-2" class="w-5 h-5"></i> Xác Nhận Đặt Lịch Hẹn
            </button>
        </form>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>

    <script>
    function kcPickedDoctorIds() {
        return Array.from(document.querySelectorAll('.cust-book-doctor-pick:checked')).map(cb => cb.value);
    }

    function kcOnDoctorPickChange() {
        const ids = kcPickedDoctorIds();
        const badge = document.getElementById('cust-book-doctor-count');
        badge.textContent = ids.length + ' bác sĩ';
        badge.className = ids.length > 1
            ? 'px-2 py-0.5 rounded-full bg-accent-light text-accent-teal text-xs font-bold'
            : 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-xs font-bold';

        const slotSection = document.getElementById('cust-slot-section');
        const autoNote = document.getElementById('cust-slot-auto-note');
        if (ids.length === 1) {
            slotSection.classList.remove('hidden');
            autoNote.classList.add('hidden');
            kcLoadBookingSlots();
        } else {
            slotSection.classList.add('hidden');
            document.getElementById('cust-book-slot').value = '';
            if (ids.length > 1) autoNote.classList.remove('hidden');
            else autoNote.classList.add('hidden');
        }
    }

    async function kcLoadBookingSlots() {
        const ids = kcPickedDoctorIds();
        if (ids.length !== 1) return;
        const date = document.getElementById('cust-book-date').value;
        const grid = document.getElementById('cust-slots-grid');
        grid.innerHTML = '<div class="col-span-full text-xs text-slate-400 py-3">Đang tải khung giờ trống từ hệ thống...</div>';
        try {
            const resp = await fetch(`index.php?page=customer&action=booking_slots&doctor_id=${encodeURIComponent(ids[0])}&date=${encodeURIComponent(date)}`);
            const json = await resp.json();
            document.getElementById('slot-room-label').textContent = json.room || 'Phòng khám';
            const slots = json.slots || [];
            let picked = false;
            grid.innerHTML = slots.map(s => {
                const lbl = s.label || s.time;
                if (s.booked) {
                    return `<button type="button" disabled class="py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 text-xs line-through cursor-not-allowed">${lbl}</button>`;
                }
                const autoPick = !picked;
                if (autoPick) {
                    picked = true;
                    document.getElementById('cust-book-slot').value = s.time;
                }
                return `<button type="button" data-slot="${s.time}" onclick="kcPickSlot(this, '${s.time}')"
                    class="slot-btn py-2 rounded-xl border text-xs font-bold transition ${autoPick ? 'bg-secondary text-white border-secondary shadow-sm' : 'bg-white border-dominant-border text-slate-700 hover:border-secondary'}">${lbl}</button>`;
            }).join('');
        } catch (err) {
            grid.innerHTML = '<div class="col-span-full text-xs text-red-600">Không tải được khung giờ.</div>';
        }
    }
    function kcPickSlot(btn, time) {
        document.getElementById('cust-book-slot').value = time;
        document.querySelectorAll('.slot-btn').forEach(b => {
            b.className = 'slot-btn py-2 rounded-xl border text-xs font-bold transition bg-white border-dominant-border text-slate-700 hover:border-secondary';
        });
        btn.className = 'slot-btn py-2 rounded-xl border text-xs font-bold transition bg-secondary text-white border-secondary shadow-sm';
    }
    document.addEventListener('DOMContentLoaded', () => {
        const preDoc = new URLSearchParams(location.search).get('doctor_id');
        if (preDoc) {
            const cb = document.querySelector(`.cust-book-doctor-pick[value="${preDoc}"]`);
            if (cb) cb.checked = true;
        }
        kcOnDoctorPickChange();
    });
    document.getElementById('kc-cust-booking-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const ids = kcPickedDoctorIds();
        if (ids.length === 0) {
            showToast('Chưa chọn bác sĩ', 'Vui lòng chọn ít nhất một bác sĩ.', 'warning');
            return;
        }
        if (ids.length === 1 && !document.getElementById('cust-book-slot').value) {
            showToast('Chưa chọn giờ', 'Vui lòng chọn khung giờ trống.', 'warning');
            return;
        }
        try {
            const res = await kcPost('index.php?page=customer&action=booking_submit', new FormData(e.target));
            const count = (res.appointments || [res.appointment]).length;
            showToast('Đặt lịch thành công!', count > 1
                ? `Đã đặt ${count} lịch hẹn cho ${count} bác sĩ vào ngày ${res.appointment.date}.`
                : `Mã lịch hẹn: ${res.appointment.id} lúc ${res.appointment.time} ngày ${res.appointment.date}`, 'success');
            setTimeout(() => location.href = 'index.php?page=customer&action=home_appointments', 1100);
        } catch (err) {
            showToast('Đặt lịch thất bại', err.message, 'error');
        }
    });
    </script>
</body>
</html>
