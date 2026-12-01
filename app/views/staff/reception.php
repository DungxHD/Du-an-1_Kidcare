<div class="space-y-6">
    <?php if (!empty($lockedDoctorAlerts)): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-amber-900 space-y-1">
                <div class="font-bold text-sm flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i> Cảnh báo Bác sĩ đang tạm nghỉ nhưng còn ca hẹn mở</div>
                <?php foreach ($lockedDoctorAlerts as $al): ?>
                    <div>• <strong><?= htmlspecialchars($al['doctor_name']) ?></strong> còn <?= (int)$al['appointment_count'] ?> lịch hẹn và <?= (int)$al['queue_count'] ?> số hàng đợi chưa điều phối.</div>
                <?php endforeach; ?>
            </div>
            <a href="index.php?page=staff&action=appointments" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold">Điều phối tại Lịch hẹn →</a>
        </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Phone / Name Search & Quick Check-in -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                    <i data-lucide="search" class="w-5 h-5 text-accent"></i> Tra Cứu Hồ Sơ Bằng SĐT / Tên Bé (Không dùng mã QR)
                </h2>
                <form id="rec-search-form" class="flex flex-wrap gap-2.5">
                    <input type="text" id="rec-search-input" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" placeholder="Nhập Số điện thoại (VD: 0987654001) hoặc Tên bé..." class="flex-1 min-w-[220px] px-4 py-3 rounded-xl border border-dominant-border text-sm focus:outline-none focus:border-secondary">
                    <button type="submit" class="px-5 py-3 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-sm font-bold transition">Tra cứu</button>
                </form>
                <div id="rec-search-results" class="space-y-3"></div>
            </div>

            <!-- Check-in & Assign Triage Form -->
            <form id="rec-checkin-form" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                    <i data-lucide="ticket" class="w-5 h-5 text-accent"></i> Phát Số Thứ Tự &amp; Check-in Vào Hàng Đợi
                </h2>
                <input type="hidden" name="patient_id" id="ci-patient-id">
                <input type="hidden" name="appointment_id" id="ci-appt-id">
                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient_name" id="ci-patient-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Số điện thoại *</label><input type="tel" name="phone" id="ci-phone" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Phụ huynh</label><input type="text" name="parent_name" id="ci-parent" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Cân nặng (kg) / Thân nhiệt (°C)</label><div class="grid grid-cols-2 gap-2"><input type="number" step="0.1" name="weight" placeholder="kg" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"><input type="number" step="0.1" name="temp" placeholder="37.5°C" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm"></div></div>
                    <div>
                        <label class="font-bold block mb-1">Bác sĩ phụ trách</label>
                        <select name="doctor" id="ci-doctor" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                            <option value="">Tự động theo lịch hẹn / Sẵn sàng</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?= htmlspecialchars($d['name']) ?>" <?= $d['status'] === 'off' ? 'disabled' : '' ?>><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['current_room']) ?>)<?= $d['status'] === 'off' ? ' [Nghỉ]' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Lý do ưu tiên Triage (nếu sốt cao / khẩn)</label>
                        <input type="text" name="priority_reason" placeholder="VD: Sốt cao ≥ 38.5°C" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="font-bold block mb-1">Triệu chứng lâm sàng ban đầu (hiển thị ngay cho Bác sĩ)</label>
                        <input type="text" name="symptoms" id="ci-symptoms" placeholder="VD: Bé sốt 38.6°C, ho khan về đêm, sổ mũi..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition">Phát Số Thứ Tự Ngay</button>
            </form>
        </div>

        <!-- Right: Register New Patient + Recent Checkins -->
        <div class="lg:col-span-5 space-y-6">
            <form id="rec-register-form" class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3.5 text-xs">
                <h2 class="font-display font-bold text-base text-secondary flex items-center gap-2"><i data-lucide="user-plus" class="w-4 h-4 text-accent"></i> Tạo Hồ Sơ Bệnh Nhi Mới</h2>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="patient_name" required class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" required class="w-full px-2.5 py-2 rounded-xl border border-dominant-border text-xs"></div>
                    <div><label class="font-bold block mb-1">Giới tính</label><select name="gender" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm bg-white"><option value="male">Nam</option><option value="female">Nữ</option></select></div>
                    <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" name="weight" value="12" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1 whitespace-nowrap">Phụ huynh *</label><input type="text" name="parent_name" required class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                    <div><label class="font-bold block mb-1 whitespace-nowrap">SĐT liên hệ *</label><input type="tel" name="phone" required class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                </div>
                <div><label class="font-bold block mb-1">Tiền sử dị ứng</label><input type="text" name="allergies" placeholder="Không ghi nhận / Penicillin..." class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Triệu chứng ban đầu</label><input type="text" name="reason" placeholder="Ho, sốt, sổ mũi..." class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm"></div>
                <button type="submit" class="w-full py-2.5 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-xs transition">Lưu Hồ Sơ Bệnh Nhi</button>
            </form>

            <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm space-y-3">
                <h2 class="font-display font-bold text-base text-secondary">Vừa Tiếp Nhận Gần Đây</h2>
                <?php if (empty($recentCheckins)): ?>
                    <p class="text-xs text-slate-400">Chưa có lượt tiếp nhận.</p>
                <?php else: foreach ($recentCheckins as $rc): ?>
                    <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-slate-900"><?= htmlspecialchars($rc['number']) ?> — <?= htmlspecialchars($rc['patient_name']) ?></div>
                            <div class="text-slate-500"><?= htmlspecialchars($rc['doctor']) ?> (<?= htmlspecialchars($rc['room']) ?>) · <?= htmlspecialchars($rc['time']) ?></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-white border border-dominant-border font-bold text-secondary"><?= htmlspecialchars($rc['status_text']) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('rec-search-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = document.getElementById('rec-search-input').value.trim();
    if (!q) return;
    const isPhone = /^[\d\s+]+$/.test(q);
    const param = isPhone ? ('phone=' + encodeURIComponent(q)) : ('name=' + encodeURIComponent(q));
    try {
        const resp = await fetch('index.php?page=staff&action=search_patient&' + param);
        const res = await resp.json();
        const box = document.getElementById('rec-search-results');
        const pats = res.patients || [];
        if (pats.length === 0) {
            box.innerHTML = '<div class="p-4 rounded-2xl bg-amber-50 text-xs text-amber-800">Không tìm thấy hồ sơ bé. Hãy tạo hồ sơ mới ở khung bên phải.</div>';
            return;
        }
        box.innerHTML = pats.map(p => `
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="font-bold text-sm text-slate-900">${escapeHtml(p.name)} <span class="text-secondary">(${escapeHtml(p.code)})</span></div>
                    <div class="text-slate-500 mt-0.5">PH: ${escapeHtml(p.guardian)} · SĐT: ${escapeHtml(p.phone)} · Dị ứng: <strong>${escapeHtml(p.allergy)}</strong></div>
                    ${p.pending_appointment ? `<div class="text-emerald-700 font-bold mt-1">Có lịch hẹn: ${escapeHtml(p.pending_appointment.id)} lúc ${escapeHtml(p.pending_appointment.time)} với ${escapeHtml(p.pending_appointment.doctor)}</div>` : ''}
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick='kcFillCheckin(${JSON.stringify(p)})' class="px-3 py-1.5 rounded-xl bg-accent text-white font-bold">Điền Check-in</button>
                    <button type="button" onclick="kcViewPatientProfile(${p.id})" class="px-3 py-1.5 rounded-xl border border-secondary text-secondary font-bold">Hồ sơ</button>
                </div>
            </div>
        `).join('');
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
function kcFillCheckin(p) {
    document.getElementById('ci-patient-id').value = p.id;
    document.getElementById('ci-patient-name').value = p.name;
    document.getElementById('ci-phone').value = p.phone;
    document.getElementById('ci-parent').value = p.guardian || '';
    const ciWeight = document.querySelector('#rec-checkin-form input[name="weight"]');
    if (ciWeight && p.weight) ciWeight.value = p.weight;
    document.getElementById('ci-appt-id').value = p.pending_appointment ? p.pending_appointment.id : '';
    const ciSym = document.getElementById('ci-symptoms');
    if (ciSym && p.pending_appointment && p.pending_appointment.reason) {
        ciSym.value = p.pending_appointment.reason;
    }
    if (p.pending_appointment && p.pending_appointment.doctor) {
        document.getElementById('ci-doctor').value = p.pending_appointment.doctor;
    }
    showToast('Đã điền form', 'Kiểm tra lại thông tin và nhấn Phát Số Thứ Tự.', 'info');
}
async function kcViewPatientProfile(id) {
    const resp = await fetch('index.php?page=staff&action=patient_profile&id=' + encodeURIComponent(id));
    const res = await resp.json();
    if (!res.success) return showToast('Lỗi', res.message, 'error');
    const p = res.patient;
    const visits = (res.visits || []).map(v => `<div class="p-2.5 rounded-xl bg-dominant-bg text-xs"><strong>${escapeHtml(v.date)}</strong> — ${escapeHtml(v.diagnosis)} (${escapeHtml(v.doctor)})</div>`).join('') || '<div class="text-xs text-slate-400">Chưa có lịch sử khám.</div>';
    openModal('Hồ sơ: ' + p.name, `<div class="space-y-4 text-xs">
        <div class="grid grid-cols-2 gap-3 p-4 rounded-2xl bg-dominant-bg">
            <div>Mã BN: <strong>${escapeHtml(p.code)}</strong></div>
            <div>Tuổi: <strong>${escapeHtml(p.age)}</strong></div>
            <div>Cân nặng: <strong>${escapeHtml(p.weight)} kg</strong></div>
            <div>Dị ứng: <strong class="text-red-600">${escapeHtml(p.allergy)}</strong></div>
        </div>
        <div><div class="font-bold mb-2">Lịch sử khám gần đây</div><div class="space-y-2">${visits}</div></div>
    </div>`);
}
document.getElementById('rec-checkin-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=checkin_patient', new FormData(e.target));
        showToast('Check-in thành công!', res.message, 'success');
        setTimeout(() => location.reload(), 700);
    } catch (err) { showToast('Lỗi check-in', err.message, 'error'); }
});
document.getElementById('rec-register-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=register_patient', new FormData(e.target));
        showToast('Tạo hồ sơ thành công!', res.message, 'success');
        kcFillCheckin(res.data);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
});
</script>
