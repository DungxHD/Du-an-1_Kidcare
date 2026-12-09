<?php
$doctors = $doctors ?? [];
$doctorWaitCounts = $doctorWaitCounts ?? [];
$todayIso = $todayIso ?? date('Y-m-d');
$afterIntakeRedirect = $afterIntakeRedirect ?? '';
?>
<!-- Modal Hoàn thiện / Sửa / Thêm Hồ Sơ Bé (LT-08) -->
<div id="modal-lt08" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                <i data-lucide="file-badge" class="w-5 h-5 text-accent"></i>
                <span id="lt08-title">Hồ Sơ Cố Định Phụ Huynh &amp; Bé</span>
            </h2>
            <button type="button" data-modal-close="modal-lt08" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="lt08-form" class="space-y-3.5 text-xs">
            <input type="hidden" name="mode" id="lt08-mode" value="new">
            <input type="hidden" name="patient_id" id="lt08-patient-id" value="">
            <input type="hidden" name="appointment_db_id" id="lt08-appt-id" value="">
            <input type="hidden" name="relink_patient_id" id="lt08-relink-id" value="">

            <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2.5">
                <div class="font-bold text-secondary">I · Thông tin Phụ huynh cố định</div>
                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="lt08-parent-name" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">SĐT chính *</label><input type="tel" name="phone" id="lt08-phone" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Quan hệ với bé</label><select name="relation" id="lt08-relation" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"><option value="Cha/Mẹ">Cha/Mẹ</option><option value="Mẹ">Mẹ</option><option value="Ba/Bố">Ba/Bố</option><option value="Ông/Bà">Ông/Bà</option><option value="Người giám hộ">Người giám hộ</option></select></div>
                    <div><label class="font-bold block mb-1">SĐT phụ</label><input type="tel" name="secondary_phone" id="lt08-sec-phone" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Số CCCD PH</label><input type="text" name="parent_cccd" id="lt08-parent-cccd" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Địa chỉ nhà</label><input type="text" name="address" id="lt08-address" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                </div>
            </div>

            <div class="p-3 rounded-2xl bg-sky-50/50 border border-sky-200 space-y-2.5">
                <div class="font-bold text-secondary">II · Thông tin Hồ sơ Bé</div>
                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="child_name" id="lt08-child-name" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Ngày sinh *</label><input type="date" name="dob" id="lt08-dob" required max="<?= $todayIso ?>" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" id="lt08-gender" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                    <div><label class="font-bold block mb-1">Cân nặng (kg)</label><input type="number" step="0.1" min="0.5" max="150" name="weight" id="lt08-weight" placeholder="VD: 14.2" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Chiều cao (cm)</label><input type="number" step="0.5" min="30" max="220" name="height" id="lt08-height" placeholder="VD: 92" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Mã định danh bé</label><input type="text" name="national_id" id="lt08-nid" placeholder="Nếu có" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="sm:col-span-3"><label class="font-bold block mb-1">Ghi chú y tế cố định</label><input type="text" name="fixed_notes" id="lt08-fixed-notes" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit" id="lt08-submit-only" class="px-5 py-3 rounded-2xl border border-secondary text-secondary hover:bg-secondary-light font-bold text-xs cursor-pointer">Chỉ lưu hồ sơ cố định</button>
                <button type="button" onclick="kcSubmitLt08ThenLt09()" class="flex-1 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Lưu Hồ Sơ &amp; Chuyển Sang Chờ Khám</button>
            </div>
        </form>
    </div>
</div>

<!-- Form đo chỉ số lượt khám & Đưa vào Danh sách khám [CHỜ KHÁM] -->
<div id="modal-lt09" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2"><i data-lucide="activity" class="w-5 h-5 text-accent"></i> Đo Chỉ Số Lượt Khám &amp; Xếp Chờ Khám</h2>
            <button type="button" data-modal-close="modal-lt09" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="lt09-form" class="space-y-3.5 text-xs">
            <input type="hidden" name="patient_id" id="lt09-patient-id">
            <input type="hidden" name="appointment_db_id" id="lt09-appt-id">
            <input type="hidden" name="action_mode" id="lt09-action-mode" value="">

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 grid sm:grid-cols-3 gap-2">
                <div><span class="text-slate-500">Bệnh nhi 🔒:</span> <strong id="lt09-ro-name" class="text-slate-900"></strong></div>
                <div><span class="text-slate-500">Ngày sinh / Giới:</span> <strong id="lt09-ro-dob" class="text-slate-900"></strong></div>
                <div><span class="text-slate-500">Phụ huynh 🔒:</span> <strong id="lt09-ro-parent" class="text-slate-900"></strong></div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div><label class="font-bold block mb-1">Cân nặng hôm nay (kg) *</label><input type="number" step="0.1" min="0.5" name="weight" id="lt09-weight" required placeholder="VD: 14.2" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">Chiều cao (cm)</label><input type="number" step="0.5" name="height" id="lt09-height" placeholder="VD: 92" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">Nhiệt độ (°C) *</label><input type="number" step="0.1" min="34" max="43" name="temp" id="lt09-temp" required placeholder="VD: 37.5" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">SpO2 (%)</label><input type="number" name="spo2" id="lt09-spo2" placeholder="VD: 98" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">Mạch (lần/phút)</label><input type="number" name="pulse" id="lt09-pulse" placeholder="VD: 105" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">Nhịp thở (lần/phút)</label><input type="number" name="resp" id="lt09-resp" placeholder="VD: 28" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div class="sm:col-span-2"><label class="font-bold block mb-1">Người đưa bé đi cùng hôm nay</label><input type="text" name="escort" id="lt09-escort" placeholder="Mẹ / Bố / Bà..." class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
            </div>

            <div>
                <label class="font-bold block mb-1">Triệu chứng / Lý do khám hôm nay *</label>
                <input type="text" name="symptoms" id="lt09-symptoms" required placeholder="VD: Bé sốt 38.6°C, ho khan về đêm..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
            </div>

            <div>
                <label class="font-bold block mb-1 flex items-center justify-between">
                    <span>Chọn Bác sĩ phụ trách * <span class="text-slate-400 font-normal">(có thể chọn >= 2 BS; bỏ trống = tự gán BS sẵn sàng)</span></span>
                    <span id="lt09-doctor-count" class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary font-bold">Tự động</span>
                </label>
                <div class="grid sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                    <?php foreach ($doctors as $d):
                        $off = ($d['status'] ?? '') === 'off';
                        $wCnt = (int)($doctorWaitCounts[$d['name']] ?? 0);
                    ?>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-accent cursor-pointer' ?>">
                            <input type="checkbox" name="doctors[]" value="<?= htmlspecialchars($d['name']) ?>" <?= $off ? 'disabled' : '' ?> onchange="kcUpdateLt09DocCount()" class="lt09-doc-pick w-4 h-4 accent-emerald-600">
                            <span class="min-w-0 truncate">
                                <span class="block font-bold text-slate-800 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                <span class="block text-slate-500"><?= htmlspecialchars($d['current_room']) ?> · <?= htmlspecialchars($d['specialty']) ?> · <strong class="<?= $wCnt > 0 ? 'text-amber-700' : 'text-emerald-700' ?>">Chờ: <?= $wCnt ?> ca</strong><?= $off ? ' · Tạm nghỉ' : '' ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="font-bold block mb-1">Ghi chú thêm gửi Bác sĩ</label>
                <input type="text" name="customer_note" id="lt09-notes" class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm bg-white">
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition cursor-pointer">
                Xác Nhận Tiếp Nhận &amp; Chuyển Vào Chờ Khám
            </button>
        </form>
    </div>
</div>

<!-- Xử lý Lịch hẹn khác ngày -->
<div id="modal-lt07" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-amber-300">
        <h3 class="font-display font-bold text-lg text-amber-800">⚠️ Lịch Hẹn Khác Ngày</h3>
        <p id="lt07-msg" class="text-xs text-slate-700 leading-relaxed"></p>
        <div class="flex flex-col gap-2 text-xs">
            <button type="button" id="lt07-convert-today" class="w-full py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">Đổi lịch sang HÔM NAY &amp; Tiếp nhận ngay</button>
            <a href="index.php?page=staff&action=appointments" class="w-full py-2.5 rounded-xl border border-dominant-border text-center font-bold text-secondary hover:bg-dominant-bg cursor-pointer">Mở Quản lý Lịch hẹn để đổi sang ngày khác</a>
            <button type="button" data-modal-close="modal-lt07" class="w-full py-2 rounded-xl text-slate-500 hover:bg-slate-100 cursor-pointer">Đóng</button>
        </div>
    </div>
</div>

<script>
const KC_AFTER_INTAKE_URL = <?= json_encode($afterIntakeRedirect, JSON_UNESCAPED_UNICODE) ?>;

async function kcRecQueueAction(action, payload) {
    try {
        const res = await kcPost('index.php?page=staff&action=' + action, payload);
        showToast('Thành công', res.message || 'Đã cập nhật.', 'success');
        setTimeout(() => location.reload(), 650);
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcMarkArrivedAndContinue(ap) {
    try {
        const res = await kcPost('index.php?page=staff&action=mark_arrived', { id: ap.db_id });
        showToast('Đã ghi nhận khách đến quầy', res.message, 'info');
        if (res.needs_lt08) {
            kcOpenLt08Modal('edit', res.patient, res.appointment);
        } else {
            kcOpenLt09Modal(res.patient, res.appointment);
        }
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcContinueIncompleteAppt(ap) {
    try {
        const resp = await fetch('index.php?page=staff&action=patient_profile&id=' + encodeURIComponent(ap.patient_id));
        const j = await resp.json();
        const pat = j.patient || { id: ap.patient_id, name: ap.patient, guardian: ap.parent_name, phone: ap.phone };
        if (ap.is_placeholder_child || !pat.dob_iso) {
            kcOpenLt08Modal('edit', pat, ap);
        } else {
            kcOpenLt09Modal(pat, ap);
        }
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

async function kcMarkNoShow(id) {
    if (!confirm('Chuyển lịch hẹn này sang mục Hủy lịch (Vắng mặt)?')) return;
    await kcRecQueueAction('mark_no_show', { id });
}

async function kcReopenNoShow(id) {
    try {
        const res = await kcPost('index.php?page=staff&action=walkin_no_show_recheck', { id });
        showToast('Đã khôi phục lượt tiếp nhận', res.message, 'info');
        if (res.needs_lt08) {
            kcOpenLt08Modal('edit', res.patient, res.appointment);
        } else {
            kcOpenLt09Modal(res.patient, res.appointment);
        }
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcOpenLt08Modal(mode, pat, ap) {
    document.getElementById('lt08-mode').value = mode || 'new';
    document.getElementById('lt08-patient-id').value = pat ? (pat.id || '') : '';
    document.getElementById('lt08-appt-id').value = ap ? (ap.db_id || '') : '';
    document.getElementById('lt08-relink-id').value = '';
    document.getElementById('lt08-title').textContent = mode === 'new'
        ? 'Tạo Hồ Sơ Bệnh Nhi Mới'
        : (mode === 'add_child' ? 'Thêm Bé Cho Gia Đình' : 'Hoàn Thiện / Sửa Hồ Sơ Cố Định');

    document.getElementById('lt08-parent-name').value = (pat && pat.guardian) || (ap && ap.parent_name) || '';
    document.getElementById('lt08-phone').value = (pat && pat.phone) || (ap && ap.phone) || '';
    document.getElementById('lt08-relation').value = (pat && pat.parent_relation) || 'Cha/Mẹ';
    document.getElementById('lt08-sec-phone').value = (pat && pat.secondary_phone) || '';
    document.getElementById('lt08-parent-cccd').value = (pat && pat.parent_cccd) || '';
    document.getElementById('lt08-address').value = (pat && pat.address) || '';

    const isPlaceholder = !pat || pat.is_placeholder || (pat.name || '').includes('Chưa có thông tin bé');
    document.getElementById('lt08-child-name').value = (mode === 'add_child' || isPlaceholder) ? '' : (pat.name || '');
    document.getElementById('lt08-dob').value = (mode === 'add_child' || isPlaceholder) ? '' : (pat.dob_iso || '');
    document.getElementById('lt08-gender').value = (pat && pat.gender === 'Nữ') ? 'Nữ' : 'Nam';
    const wEl = document.getElementById('lt08-weight');
    const hEl = document.getElementById('lt08-height');
    if (wEl) wEl.value = (mode === 'add_child' || isPlaceholder) ? '' : (pat?.weight || '');
    if (hEl) hEl.value = (mode === 'add_child' || isPlaceholder) ? '' : (pat?.height || '');
    document.getElementById('lt08-nid').value = (pat && pat.national_id) || '';
    document.getElementById('lt08-fixed-notes').value = (mode === 'add_child' || isPlaceholder) ? '' : (pat.fixed_notes || '');

    window._lt08CachedAppt = ap || null;
    openModal('modal-lt08');
}

async function kcSaveLt08(goLt09 = false) {
    const form = document.getElementById('lt08-form');
    if (!form.reportValidity()) return;
    try {
        const res = await kcPost('index.php?page=staff&action=save_fixed_profile', new FormData(form));
        showToast('Đã lưu hồ sơ!', res.message, 'success');
        closeModal('modal-lt08');
        if (goLt09 && res.patient) {
            kcOpenLt09Modal(res.patient, window._lt08CachedAppt || null);
        } else {
            setTimeout(() => location.reload(), 650);
        }
    } catch (err) { showToast('Lỗi lưu hồ sơ', err.message, 'error'); }
}

document.getElementById('lt08-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    kcSaveLt08(false);
});
function kcSubmitLt08ThenLt09() { kcSaveLt08(true); }

function kcUpdateLt09DocCount() {
    const picked = document.querySelectorAll('.lt09-doc-pick:checked').length;
    const badge = document.getElementById('lt09-doctor-count');
    if (badge) badge.textContent = picked === 0 ? 'Tự động' : (picked + ' bác sĩ');
}

function kcOpenLt09Modal(pat, ap, actionMode = '') {
    document.getElementById('lt09-patient-id').value = pat ? (pat.id || '') : '';
    document.getElementById('lt09-appt-id').value = ap ? (ap.db_id || '') : '';
    document.getElementById('lt09-action-mode').value = actionMode || '';
    document.getElementById('lt09-ro-name').textContent = (pat && pat.name) || (ap && ap.patient) || '';
    document.getElementById('lt09-ro-dob').textContent = ((pat && pat.dob) || '') + ' (' + ((pat && pat.gender) || '') + ')';
    document.getElementById('lt09-ro-parent').textContent = ((pat && pat.guardian) || (ap && ap.parent_name) || '') + ' · ' + ((pat && pat.phone) || (ap && ap.phone) || '');

    document.getElementById('lt09-weight').value = (pat && pat.weight) ? pat.weight : '';
    document.getElementById('lt09-height').value = (pat && pat.height) ? pat.height : '';
    document.getElementById('lt09-temp').value = '37.0';
    document.getElementById('lt09-spo2').value = '';
    document.getElementById('lt09-pulse').value = '';
    document.getElementById('lt09-resp').value = '';
    document.getElementById('lt09-escort').value = '';
    document.getElementById('lt09-symptoms').value = (ap && ap.reason) || '';
    document.getElementById('lt09-notes').value = (ap && ap.customer_note) || '';

    document.querySelectorAll('.lt09-doc-pick').forEach(cb => { cb.checked = false; });
    if (ap && ap.doctor) {
        document.querySelectorAll('.lt09-doc-pick').forEach(cb => {
            if (!cb.disabled && cb.value === ap.doctor) cb.checked = true;
        });
    }
    kcUpdateLt09DocCount();
    openModal('modal-lt09');
}

document.getElementById('lt09-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await kcPost('index.php?page=staff&action=complete_checkin_vitals', new FormData(e.target));
        showToast('Tiếp nhận hoàn tất!', res.message, 'success');
        setTimeout(() => {
            if (KC_AFTER_INTAKE_URL) {
                window.location.href = KC_AFTER_INTAKE_URL;
            } else {
                location.reload();
            }
        }, 650);
    } catch (err) {
        if (err.message && (err.message.includes('Hồ sơ bé') || err.message.includes('cố định'))) {
            closeModal('modal-lt09');
        }
        showToast('Không thể chuyển vào danh sách chờ khám', err.message, 'error');
    }
});

function kcFillInlineProfileFromQuery(q, dob) {
    if (typeof kcSwitchRecTab === 'function') {
        kcSwitchRecTab('create');
    }
    const cleaned = (q || '').trim();
    if (/^\d+$/.test(cleaned)) {
        const ph = document.getElementById('ip-phone');
        if (ph && !ph.value) ph.value = cleaned;
    } else if (cleaned) {
        const ch = document.getElementById('ip-child-name');
        if (ch && !ch.value) ch.value = cleaned;
    }
    if (dob) {
        const dEl = document.getElementById('ip-dob');
        if (dEl && !dEl.value) dEl.value = dob;
    }
    document.getElementById('ip-parent-name')?.focus();
}

function kcClearSearchFilters() {
    const qEl = document.getElementById('rec-search-input');
    const dEl = document.getElementById('rec-search-dob');
    if (qEl) qEl.value = '';
    if (dEl) dEl.value = '';
    const box = document.getElementById('rec-search-results');
    if (box) box.innerHTML = '';
    document.getElementById('rec-search-locked-banner')?.classList.add('hidden');
}

async function kcSaveInlineProfile(goLt09 = false) {
    const form = document.getElementById('ip-form');
    if (!form || !form.reportValidity()) return;
    try {
        const res = await kcPost('index.php?page=staff&action=save_fixed_profile', new FormData(form));
        showToast('Đã tạo hồ sơ!', res.message, 'success');
        if (goLt09 && res.patient) {
            kcOpenLt09Modal(res.patient, null);
        } else {
            setTimeout(() => location.reload(), 650);
        }
    } catch (err) {
        showToast('Lỗi tạo hồ sơ', err.message, 'error');
    }
}

document.getElementById('ip-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    kcSaveInlineProfile(false);
});

let kcPatientSearchTimer = null;
let kcPatientSearchSeq = 0;

async function kcRunPatientSearch() {
    const q = (document.getElementById('rec-search-input')?.value || '').trim();
    const dob = (document.getElementById('rec-search-dob')?.value || '').trim();
    const box = document.getElementById('rec-search-results');
    const lockBanner = document.getElementById('rec-search-locked-banner');
    if (!box) return;
    if (!q && !dob) {
        box.innerHTML = '';
        lockBanner?.classList.add('hidden');
        return;
    }
    const seq = ++kcPatientSearchSeq;
    try {
        let res = { patients: [], appointments: [] };
        if (q) {
            const isPhone = /^[\d\s+]+$/.test(q);
            const param = isPhone ? ('phone=' + encodeURIComponent(q)) : ('name=' + encodeURIComponent(q));
            const resp = await fetch('index.php?page=staff&action=search_patient&' + param);
            res = await resp.json();
        }
        let crossMatches = [];
        if (dob) {
            const cResp = await fetch(`index.php?page=staff&action=cross_search_patient&name=${encodeURIComponent(q)}&dob=${encodeURIComponent(dob)}`);
            const cJson = await cResp.json();
            crossMatches = cJson.matches || [];
        }
        if (seq !== kcPatientSearchSeq) return;

        if (lockBanner) {
            if (res.locked_warning) {
                lockBanner.textContent = '⚠️ CẢNH BÁO TÀI KHOẢN ĐANG BỊ KHÓA: ' + res.locked_warning.reason + ' (Nhân viên vẫn có thể tiếp nhận trực tiếp tại quầy nếu xác minh hợp lệ).';
                lockBanner.classList.remove('hidden');
            } else {
                lockBanner.classList.add('hidden');
            }
        }

        const patsMap = new Map();
        (res.patients || []).forEach(p => {
            if (!dob || (p.dob_iso || '') === dob) patsMap.set(Number(p.id), p);
        });
        crossMatches.forEach(m => {
            if (!patsMap.has(Number(m.id))) patsMap.set(Number(m.id), m);
        });
        const pats = Array.from(patsMap.values());
        const appts = res.appointments || [];
        let html = '';

        appts.forEach(a => {
            if (!a.is_placeholder_child) return;
            html += `<div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="font-bold text-amber-900">Lịch đặt nhanh chưa có hồ sơ bé — PH: ${escapeHtml(a.parent_name)} (${escapeHtml(a.phone)})</div>
                    <div class="text-amber-800 mt-0.5">${escapeHtml(a.date)} · ${escapeHtml(a.time_range)} · ${escapeHtml(a.doctor)} · ${escapeHtml(a.workflow_status_label)}</div>
                </div>
                <button type="button" onclick='kcMarkArrivedAndContinue(${JSON.stringify(a).replace(/'/g, '&#39;')})' class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold cursor-pointer">Khách đến &amp; Nhập hồ sơ bé</button>
            </div>`;
        });

        pats.forEach(p => {
            const pJson = JSON.stringify(p).replace(/'/g, '&#39;');
            const phoneShow = p.phone || p.masked_phone || '';
            const visitCnt = parseInt(p.visit_count || (p.past_visits ? p.past_visits.length : 0), 10) || 0;
            const historyBadge = (p.has_history || visitCnt > 0)
                ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Đã từng khám${visitCnt > 0 ? ' (' + visitCnt + ' lần)' : ''}</span>`
                : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">Hồ sơ đã có</span>';
            const wrongDayBtn = p.other_day_appointment
                ? `<button type="button" onclick='kcOpenLt07WrongDay(${JSON.stringify(p.other_day_appointment).replace(/'/g, '&#39;')}, ${pJson})' class="px-3 py-1.5 rounded-xl border border-amber-300 bg-amber-50 text-amber-800 font-bold cursor-pointer">Có lịch ngày khác (${escapeHtml(p.other_day_appointment.date)})</button>`
                : '';
            const todayBtn = p.pending_appointment
                ? `<button type="button" onclick='kcMarkArrivedAndContinue(${JSON.stringify(p.pending_appointment).replace(/'/g, '&#39;')})' class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">+ Tiếp nhận theo lịch hôm nay</button>`
                : `<button type="button" onclick='kcOpenLt09Modal(${pJson}, null)' class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">+ Thêm vào hàng chờ khám</button>`;
            html += `
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-sm text-slate-900">${escapeHtml(p.name)}</span>
                        <span class="text-slate-500">(${escapeHtml(p.dob)} · ${escapeHtml(p.age || '')} · ${escapeHtml(p.gender)})</span>
                        ${historyBadge}
                        ${p.locked_account ? '<span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-bold">TK bị khóa</span>' : ''}
                    </div>
                    <div class="text-slate-600 mt-0.5">PH: <strong>${escapeHtml(p.guardian)}</strong> · SĐT: ${escapeHtml(phoneShow)}</div>
                    ${p.pending_appointment ? `<div class="text-emerald-700 font-bold mt-1">Có lịch hôm nay: ${escapeHtml(p.pending_appointment.time_range)} · ${escapeHtml(p.pending_appointment.doctor)} (${escapeHtml(p.pending_appointment.workflow_status_label)})</div>` : ''}
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick='kcOpenLt08Modal("edit", ${pJson}, null)' class="px-3 py-1.5 rounded-xl border border-secondary text-secondary hover:bg-secondary-light font-bold cursor-pointer">Sửa hồ sơ</button>
                    <button type="button" onclick='kcOpenLt08Modal("add_child", ${pJson}, null)' class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-slate-700 hover:bg-slate-50 font-semibold cursor-pointer">+ Thêm bé</button>
                    ${wrongDayBtn}
                    ${todayBtn}
                </div>
            </div>`;
        });

        if (!html) {
            html = `<div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900">
                <span>Không tìm thấy hồ sơ bé hoặc lịch hẹn khớp "${escapeHtml(q || dob)}".</span>
                <button type="button" onclick='kcFillInlineProfileFromQuery(${JSON.stringify(q)}, ${JSON.stringify(dob)})' class="px-3.5 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">+ Điền thông tin tạo hồ sơ bên dưới</button>
            </div>`;
        }
        box.innerHTML = html;
    } catch (err) { console.error(err); }
}

function kcOpenLt07WrongDay(appt, pat) {
    document.getElementById('lt07-msg').innerHTML = `Bé <strong>${escapeHtml(pat.name)}</strong> đang có lịch hẹn vào ngày <strong>${escapeHtml(appt.date)} (${escapeHtml(appt.time_range)})</strong> cùng ${escapeHtml(appt.doctor)}, không phải lịch của hôm nay. Nếu gia đình muốn khám luôn hôm nay, bấm nút bên dưới để chuyển lịch về hôm nay &amp; nhập sinh hiệu khám.`;
    document.getElementById('lt07-convert-today').onclick = () => {
        closeModal('modal-lt07');
        kcOpenLt09Modal(pat, appt, 'convert_to_today');
    };
    openModal('modal-lt07');
}

document.getElementById('rec-search-input')?.addEventListener('input', () => {
    clearTimeout(kcPatientSearchTimer);
    kcPatientSearchTimer = setTimeout(kcRunPatientSearch, 180);
});
document.getElementById('rec-search-dob')?.addEventListener('change', () => {
    clearTimeout(kcPatientSearchTimer);
    kcRunPatientSearch();
});
document.getElementById('rec-search-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    clearTimeout(kcPatientSearchTimer);
    kcRunPatientSearch();
});
</script>
