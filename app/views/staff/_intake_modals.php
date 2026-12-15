<?php
$doctors = $doctors ?? [];
$doctorWaitCounts = $doctorWaitCounts ?? [];
$todayIso = $todayIso ?? date('Y-m-d');
$afterIntakeRedirect = $afterIntakeRedirect ?? '';
$dynamicVitals = $dynamicVitals ?? [];
?>
<!-- Modal Hoàn thiện / Sửa / Thêm Hồ Sơ Bé (LT-08 — Không chứa Cân nặng/Chiều cao, 1 ô ghi_chu_ho_so duy nhất) -->
<div id="modal-lt08" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg text-secondary flex items-center gap-2">
                <i data-lucide="file-badge" class="w-5 h-5 text-accent"></i>
                <span id="lt08-title">Hồ Sơ Phụ Huynh &amp; Bé</span>
            </h2>
            <button type="button" data-modal-close="modal-lt08" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="lt08-form" class="space-y-3.5 text-xs">
            <input type="hidden" name="mode" id="lt08-mode" value="new">
            <input type="hidden" name="patient_id" id="lt08-patient-id" value="">
            <input type="hidden" name="appointment_db_id" id="lt08-appt-id" value="">
            <input type="hidden" name="relink_patient_id" id="lt08-relink-id" value="">

            <div class="p-3 rounded-2xl bg-sky-50/50 border border-sky-200 space-y-2.5">
                <div class="font-bold text-secondary">I · Thông tin Hồ sơ Bé</div>
                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div><label class="font-bold block mb-1">Họ tên Bé *</label><input type="text" name="child_name" id="lt08-child-name" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div>
                        <label class="font-bold block mb-1">Ngày sinh * <span id="lt08-age-preview" class="text-secondary font-normal"></span></label>
                        <input type="date" name="dob" id="lt08-dob" required max="<?= $todayIso ?>" oninput="kcPreviewAgeText(this.value, 'lt08-age-preview')" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm">
                    </div>
                    <div><label class="font-bold block mb-1">Giới tính *</label><select name="gender" id="lt08-gender" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"><option value="Nam">Nam</option><option value="Nữ">Nữ</option></select></div>
                    <div class="sm:col-span-3"><label class="font-bold block mb-1">Mã định danh / Giấy khai sinh bé (tùy chọn)</label><input type="text" name="national_id" id="lt08-nid" placeholder="Nếu có" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="sm:col-span-3"><label class="font-bold block mb-1">Lưu ý sức khỏe (Dị ứng, bệnh nền)</label><textarea name="ghi_chu_ho_so" id="lt08-fixed-notes" rows="2" placeholder="VD: Dị ứng Penicillin, bệnh nền..." class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></textarea></div>
                </div>
            </div>

            <div class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-2.5">
                <div class="font-bold text-secondary">II · Thông tin Phụ huynh</div>
                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div><label class="font-bold block mb-1">Họ tên Phụ huynh *</label><input type="text" name="parent_name" id="lt08-parent-name" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">SĐT chính *</label><input type="tel" name="phone" id="lt08-phone" required class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div><label class="font-bold block mb-1">Quan hệ với bé</label><select name="relation" id="lt08-relation" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"><option value="Cha/Mẹ">Cha/Mẹ</option><option value="Mẹ">Mẹ</option><option value="Ba/Bố">Ba/Bố</option><option value="Ông/Bà">Ông/Bà</option><option value="Người giám hộ">Người giám hộ</option></select></div>
                    <div><label class="font-bold block mb-1">Số CCCD PH</label><input type="text" name="parent_cccd" id="lt08-parent-cccd" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="sm:col-span-2"><label class="font-bold block mb-1">Email (tùy chọn)</label><input type="email" name="email" id="lt08-email" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                    <div class="sm:col-span-3"><label class="font-bold block mb-1">Địa chỉ nhà</label><input type="text" name="address" id="lt08-address" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-sm"></div>
                </div>
                <label id="lt08-create-acc-wrap" class="inline-flex items-center gap-2 pt-1 text-slate-700 font-semibold cursor-pointer">
                    <input type="checkbox" name="tao_tai_khoan_phu_huynh" id="lt08-create-acc" value="1" class="w-4 h-4 accent-secondary">
                    <span>Cấp kèm tài khoản Phụ huynh (mật khẩu mặc định 123456 nếu SĐT chưa có tài khoản)</span>
                </label>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit" id="lt08-submit-only" class="px-5 py-3 rounded-2xl border border-secondary text-secondary hover:bg-secondary-light font-bold text-xs cursor-pointer">Chỉ lưu hồ sơ</button>
                <button type="button" id="lt08-submit-step2" onclick="kcSubmitLt08ThenLt09()" class="flex-1 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer">Lưu Hồ Sơ &amp; Đo Chỉ Số Chờ Khám</button>
            </div>
        </form>
    </div>
</div>

<!-- Form LT-09: Đo chỉ số lượt khám (4 trường nền + chỉ số động theo Admin) & Đưa vào [CHỜ KHÁM] -->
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

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                <div class="grid sm:grid-cols-3 gap-2">
                    <div><span class="text-slate-500">Bệnh nhi:</span> <strong id="lt09-ro-name" class="text-slate-900"></strong></div>
                    <div><span class="text-slate-500">Ngày sinh / Giới:</span> <strong id="lt09-ro-dob" class="text-slate-900"></strong></div>
                    <div><span class="text-slate-500">Phụ huynh:</span> <strong id="lt09-ro-parent" class="text-slate-900"></strong></div>
                </div>
                <div id="lt09-ro-profile-note" class="hidden p-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold"></div>
                <div id="lt09-ro-prev-vitals" class="hidden text-[11px] text-slate-500"></div>
            </div>

            <!-- 3 chỉ số đo nền (tùy chọn) + các chỉ số mở rộng động cấu hình bởi Admin -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div><label class="font-bold block mb-1">Cân nặng hôm nay (kg)</label><input type="number" step="0.1" min="0.5" max="120" name="weight" id="lt09-weight" placeholder="Tùy chọn (VD: 14.2)" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">Chiều cao hôm nay (cm)</label><input type="number" step="0.5" min="30" max="200" name="height" id="lt09-height" placeholder="Tùy chọn (VD: 92)" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <div><label class="font-bold block mb-1">Thân nhiệt (°C)</label><input type="number" step="0.1" min="34" max="43" name="temp" id="lt09-temp" placeholder="Tùy chọn (VD: 37.5)" class="w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></div>
                <?php foreach ($dynamicVitals as $dv):
                    $maCs = (string)$dv['ma_chi_so'];
                    $tenCs = (string)$dv['ten_hien_thi'];
                    $donVi = (string)($dv['don_vi'] ?? '');
                    $kieu = (string)($dv['kieu_du_lieu'] ?? 'CHUOI');
                    $req = !empty($dv['bat_buoc']);
                    $inpType = ($kieu === 'SO_THUC' || $kieu === 'SO_NGUYEN') ? 'number' : 'text';
                    $stepAttr = $kieu === 'SO_THUC' ? 'step="0.1"' : ($kieu === 'SO_NGUYEN' ? 'step="1"' : '');
                    $minVal = $dv['gia_tri_toi_thieu'] ?? ($dv['gia_tri_min'] ?? null);
                    $maxVal = $dv['gia_tri_toi_da'] ?? ($dv['gia_tri_max'] ?? null);
                    $minAttr = ($inpType === 'number' && $minVal !== null && $minVal !== '') ? 'min="' . htmlspecialchars((string)$minVal) . '"' : '';
                    $maxAttr = ($inpType === 'number' && $maxVal !== null && $maxVal !== '') ? 'max="' . htmlspecialchars((string)$maxVal) . '"' : '';
                ?>
                    <div>
                        <label class="font-bold block mb-1"><?= htmlspecialchars($tenCs) ?><?= $donVi !== '' ? ' (' . htmlspecialchars($donVi) . ')' : '' ?><?= $req ? ' *' : '' ?></label>
                        <input type="<?= $inpType ?>" <?= $stepAttr ?> <?= $minAttr ?> <?= $maxAttr ?> name="chi_so_mo_rong[<?= htmlspecialchars($maCs) ?>]" data-dyn-vital="<?= htmlspecialchars($maCs) ?>" <?= $req ? 'required' : '' ?> placeholder="<?= $kieu === 'CHUOI' ? 'VD: 100/65' : 'Tùy chọn' ?>" class="lt09-dyn-vital w-full px-3 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                    </div>
                <?php endforeach; ?>
            </div>

            <div>
                <label class="font-bold block mb-1">Ghi chú</label>
                <input type="text" name="symptoms" id="lt09-symptoms" placeholder="Tùy chọn (VD: Bé sốt, ho khan, hoặc ghi chú thêm...)" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
            </div>

            <div>
                <label class="font-bold block mb-1 flex items-center justify-between">
                    <span>Chọn Bác sĩ phụ trách <span class="text-rose-600">*</span> <span class="text-slate-400 font-normal">(bắt buộc chọn ít nhất 1 bác sĩ; có thể chọn nhiều bác sĩ)</span></span>
                    <span id="lt09-doctor-count" class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold">Chưa chọn bác sĩ</span>
                </label>
                <div id="lt09-doctor-box" class="grid sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1 p-1 rounded-2xl transition">
                    <?php foreach ($doctors as $d):
                        $off = ($d['status'] ?? '') === 'off';
                        $wCnt = (int)($doctorWaitCounts[$d['name']] ?? 0);
                    ?>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dominant-border <?= $off ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'bg-white hover:border-accent cursor-pointer' ?>">
                            <input type="checkbox" name="doctors[]" value="<?= htmlspecialchars($d['name']) ?>" <?= $off ? 'disabled' : '' ?> onchange="kcUpdateLt09DocCount()" class="lt09-doc-pick w-4 h-4 accent-emerald-600">
                            <span class="min-w-0 truncate">
                                <span class="block font-bold text-slate-800 truncate"><?= htmlspecialchars($d['name']) ?></span>
                                <span class="block text-slate-500"><strong class="<?= $wCnt > 0 ? 'text-amber-700' : 'text-emerald-700' ?>">Chờ: <?= $wCnt ?> ca</strong><?= $off ? ' · Tạm nghỉ' : '' ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm transition cursor-pointer">
                Xác Nhận Tiếp Nhận &amp; Chuyển Vào Chờ Khám
            </button>
        </form>
    </div>
</div>

<!-- Form LT-07: Xử lý Lịch hẹn khác ngày -->
<div id="modal-lt07" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-amber-300">
        <h3 class="font-display font-bold text-lg text-amber-800">⚠️ Lịch Hẹn Khác Ngày</h3>
        <p id="lt07-msg" class="text-xs text-slate-700 leading-relaxed"></p>
        <div class="text-xs">
            <label class="font-bold block mb-1 text-slate-700">Ghi chú / Lý do xử lý (tùy chọn)</label>
            <input type="text" id="lt07-reason" placeholder="VD: Phụ huynh nhớ nhầm ngày, muốn khám luôn hôm nay..." class="w-full px-3 py-2 rounded-xl border border-dominant-border text-sm">
        </div>
        <div class="flex flex-col gap-2 text-xs">
            <button type="button" id="lt07-convert-today" class="w-full py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">1. Đổi lịch sang HÔM NAY &amp; Tiếp nhận ngay</button>
            <button type="button" id="lt07-keep-old" class="w-full py-2.5 rounded-xl border border-secondary text-secondary hover:bg-secondary-light font-bold cursor-pointer">2. Giữ nguyên lịch cũ (khách quay lại đúng ngày hẹn)</button>
            <a href="index.php?page=staff&action=appointments" class="w-full py-2.5 rounded-xl border border-dominant-border text-center font-bold text-slate-700 hover:bg-dominant-bg cursor-pointer">3. Mở Quản lý Lịch hẹn để dời ngày khác</a>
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
        const res = await kcPost('index.php?page=staff&action=mark_arrived', { id: ap.db_id, prepare_only: 1 });
        if (res.needs_lt08) {
            showToast('Tiếp nhận bệnh nhi', 'Vui lòng điền đủ thông tin hồ sơ bé trước khi chuyển vào Chờ khám.', 'info');
            kcOpenLt08Modal('edit', res.patient, res.appointment);
        } else {
            showToast('Tiếp nhận bệnh nhi', 'Vui lòng nhập đầy đủ chỉ số khám để chuyển vào Chờ khám.', 'info');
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

async function kcReopenCancelledTurn(queueId, apptId = 0) {
    try {
        const payload = apptId > 0 ? { id: apptId, queue_id: queueId } : { queue_id: queueId };
        const res = await kcPost('index.php?page=staff&action=walkin_no_show_recheck', payload);
        showToast('Đã khôi phục lượt tiếp nhận', res.message, 'info');
        if (res.needs_lt08) {
            kcOpenLt08Modal('edit', res.patient, res.appointment);
        } else {
            kcOpenLt09Modal(res.patient, res.appointment);
        }
    } catch (err) { showToast('Lỗi', err.message, 'error'); }
}

function kcPreviewAgeText(dobIso, targetId) {
    const el = document.getElementById(targetId);
    if (!el) return;
    if (!dobIso) { el.textContent = ''; return; }
    const birth = new Date(dobIso + 'T00:00:00');
    const now = new Date();
    if (isNaN(birth.getTime()) || birth > now) { el.textContent = ''; return; }
    const months = (now.getFullYear() - birth.getFullYear()) * 12 + (now.getMonth() - birth.getMonth());
    if (months < 24) {
        el.textContent = `(${Math.max(0, months)} tháng tuổi)`;
    } else {
        const yrs = Math.floor(months / 12);
        const rem = months % 12;
        el.textContent = rem > 0 ? `(${yrs} tuổi ${rem} tháng)` : `(${yrs} tuổi)`;
    }
}

function kcOpenLt08Modal(mode, pat, ap, opts = {}) {
    document.getElementById('lt08-mode').value = mode || 'new';
    document.getElementById('lt08-patient-id').value = pat ? (pat.id || '') : '';
    document.getElementById('lt08-appt-id').value = ap ? (ap.db_id || '') : '';
    document.getElementById('lt08-relink-id').value = '';
    document.getElementById('lt08-title').textContent = opts.title || (mode === 'new'
        ? 'Tạo Hồ Sơ Bệnh Nhi Mới'
        : (mode === 'add_child' ? 'Thêm Bé Cho Gia Đình' : 'Cập Nhật Hồ Sơ Bé'));

    const step2Btn = document.getElementById('lt08-submit-step2');
    const onlyBtn = document.getElementById('lt08-submit-only');
    if (step2Btn && onlyBtn) {
        if (opts.hideStep2) {
            step2Btn.classList.add('hidden');
            onlyBtn.textContent = 'Lưu thông tin bé';
            onlyBtn.className = 'w-full py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm cursor-pointer';
        } else {
            step2Btn.classList.remove('hidden');
            onlyBtn.textContent = 'Chỉ lưu hồ sơ';
            onlyBtn.className = 'px-5 py-3 rounded-2xl border border-secondary text-secondary hover:bg-secondary-light font-bold text-xs cursor-pointer';
        }
    }

    const lockGuardian = (mode === 'add_child');
    ['lt08-parent-name', 'lt08-phone'].forEach(id => {
        const inp = document.getElementById(id);
        if (inp) {
            inp.readOnly = lockGuardian;
            inp.classList.toggle('bg-slate-100', lockGuardian);
            inp.classList.toggle('bg-white', !lockGuardian);
        }
    });

    document.getElementById('lt08-parent-name').value = (pat && pat.guardian) || (ap && ap.parent_name) || '';
    document.getElementById('lt08-phone').value = (pat && pat.phone) || (ap && ap.phone) || '';
    document.getElementById('lt08-relation').value = (pat && pat.parent_relation) || 'Cha/Mẹ';
    document.getElementById('lt08-parent-cccd').value = (pat && pat.parent_cccd) || '';
    if (document.getElementById('lt08-email')) document.getElementById('lt08-email').value = (pat && pat.email) || '';
    document.getElementById('lt08-address').value = (pat && pat.address) || '';
    if (document.getElementById('lt08-create-acc')) document.getElementById('lt08-create-acc').checked = false;

    const isPlaceholder = !pat || pat.is_placeholder || (pat.name || '').includes('Chưa có thông tin bé');
    const fallbackName = (ap && ap.patient && !String(ap.patient).includes('Chưa có thông tin bé')) ? ap.patient : '';
    const fallbackDob = (ap && ap.dob) ? ap.dob : '';
    const fallbackGender = (ap && ap.gender) ? ap.gender : 'Nam';
    const fallbackNid = (ap && ap.national_id) ? ap.national_id : '';
    document.getElementById('lt08-child-name').value = (mode === 'add_child') ? '' : (isPlaceholder ? fallbackName : (pat.name || ''));
    const dobVal = (mode === 'add_child') ? '' : (isPlaceholder ? fallbackDob : (pat.dob_iso || ''));
    document.getElementById('lt08-dob').value = dobVal;
    kcPreviewAgeText(dobVal, 'lt08-age-preview');
    document.getElementById('lt08-gender').value = ((pat && !isPlaceholder ? pat.gender : fallbackGender) === 'Nữ') ? 'Nữ' : 'Nam';
    document.getElementById('lt08-nid').value = (mode === 'add_child') ? '' : (isPlaceholder ? fallbackNid : ((pat && pat.national_id) || ''));
    document.getElementById('lt08-fixed-notes').value = (mode === 'add_child' || isPlaceholder) ? '' : (pat.ghi_chu_ho_so || pat.fixed_notes || '');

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
    const box = document.getElementById('lt09-doctor-box');
    if (badge) {
        if (picked === 0) {
            badge.textContent = 'Chưa chọn bác sĩ';
            badge.className = 'px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold';
        } else {
            badge.textContent = picked + ' bác sĩ';
            badge.className = 'px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold';
        }
    }
    if (box && picked > 0) {
        box.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-50/40');
    }
}

function kcOpenLt09Modal(pat, ap, actionMode = '') {
    document.getElementById('lt09-patient-id').value = pat ? (pat.id || '') : '';
    document.getElementById('lt09-appt-id').value = ap ? (ap.db_id || '') : '';
    document.getElementById('lt09-action-mode').value = actionMode || '';
    document.getElementById('lt09-ro-name').textContent = (pat && pat.name) || (ap && ap.patient) || '';
    document.getElementById('lt09-ro-dob').textContent = ((pat && pat.dob) || '') + ' (' + ((pat && pat.gender) || '') + ')';
    document.getElementById('lt09-ro-parent').textContent = ((pat && pat.guardian) || (ap && ap.parent_name) || '') + ' · ' + ((pat && pat.phone) || (ap && ap.phone) || '');

    const profNoteEl = document.getElementById('lt09-ro-profile-note');
    const ghiChuHoSo = (pat && (pat.ghi_chu_ho_so || pat.fixed_notes)) || '';
    if (profNoteEl) {
        if (ghiChuHoSo) {
            profNoteEl.textContent = '⚠️ Lưu ý sức khỏe: ' + ghiChuHoSo;
            profNoteEl.classList.remove('hidden');
        } else {
            profNoteEl.classList.add('hidden');
        }
    }
    const prevVitalsEl = document.getElementById('lt09-ro-prev-vitals');
    if (prevVitalsEl) {
        if (pat && (pat.weight || pat.height)) {
            prevVitalsEl.textContent = `Tham khảo lần khám gần nhất: Cân nặng ${pat.weight || '—'} kg · Chiều cao ${pat.height || '—'} cm (vui lòng nhập chỉ số đo thực tế hôm nay).`;
            prevVitalsEl.classList.remove('hidden');
        } else {
            prevVitalsEl.classList.add('hidden');
        }
    }

    // Luôn xóa trắng sinh hiệu cũ (không điền sẵn 37.0 hay cân nặng lần trước tránh nhập nhầm!)
    document.getElementById('lt09-weight').value = '';
    document.getElementById('lt09-height').value = '';
    document.getElementById('lt09-temp').value = '';
    document.querySelectorAll('.lt09-dyn-vital').forEach(inp => { inp.value = ''; });
    if (document.getElementById('lt09-symptoms')) {
        document.getElementById('lt09-symptoms').value = (ap && (ap.reason || ap.customer_note)) || '';
    }

    document.getElementById('lt09-doctor-box')?.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-50/40');
    document.querySelectorAll('.lt09-doc-pick').forEach(cb => { cb.checked = false; });
    const rawPreDocs = [];
    if (ap) {
        if (Array.isArray(ap.doctors_list) && ap.doctors_list.length) {
            ap.doctors_list.forEach(d => { if (d) rawPreDocs.push(String(d).trim()); });
        }
        if (ap.doctor) {
            const docStr = String(ap.doctor).trim();
            if (docStr !== '') {
                rawPreDocs.push(docStr);
                docStr.split(',').forEach(s => { if (s.trim()) rawPreDocs.push(s.trim()); });
            }
        }
    }
    const preselectedDocs = rawPreDocs.filter(d => {
        const low = d.toLowerCase();
        return low !== '' && !low.includes('chưa gán') && !low.includes('tự sắp xếp') && !low.includes('khám thường');
    });
    if (preselectedDocs.length > 0) {
        document.querySelectorAll('.lt09-doc-pick').forEach(cb => {
            if (!cb.disabled && preselectedDocs.includes(cb.value)) cb.checked = true;
        });
    }
    kcUpdateLt09DocCount();
    openModal('modal-lt09');
}

document.getElementById('lt09-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const pickedCount = document.querySelectorAll('.lt09-doc-pick:checked').length;
    if (pickedCount === 0) {
        const docBox = document.getElementById('lt09-doctor-box');
        if (docBox) {
            docBox.classList.add('ring-2', 'ring-rose-500', 'bg-rose-50/40');
            docBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const firstAvailCb = docBox.querySelector('.lt09-doc-pick:not(:disabled)');
            if (firstAvailCb) firstAvailCb.focus();
        }
        kcUpdateLt09DocCount();
        showToast('Chưa chọn bác sĩ', 'Vui lòng chọn ít nhất 1 bác sĩ phụ trách trước khi xác nhận tiếp nhận.', 'error');
        return;
    }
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
    if (qEl) qEl.value = '';
    const box = document.getElementById('rec-search-results');
    if (box) box.innerHTML = '';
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
window._kcSearchPatMap = window._kcSearchPatMap || {};
window._kcSearchApptMap = window._kcSearchApptMap || {};

function kcOpenLt08FromSearch(mode, patId) {
    const p = window._kcSearchPatMap[String(patId)] || null;
    if (p) kcOpenLt08Modal(mode, p, null);
}
function kcOpenLt09FromSearch(patId) {
    const p = window._kcSearchPatMap[String(patId)] || null;
    if (p) kcOpenLt09Modal(p, null);
}
function kcMarkArrivedFromSearch(apptDbId) {
    const a = window._kcSearchApptMap[String(apptDbId)] || null;
    if (a) kcMarkArrivedAndContinue(a);
}
function kcOpenLt07FromSearch(apptDbId, patId) {
    const p = window._kcSearchPatMap[String(patId)] || null;
    const a = (p && p.other_day_appointment) || window._kcSearchApptMap[String(apptDbId)] || null;
    if (p && a) kcOpenLt07WrongDay(a, p);
}

async function kcRunPatientSearch(allowEmpty = false) {
    const q = (document.getElementById('rec-search-input')?.value || '').trim();
    const box = document.getElementById('rec-search-results');
    if (!box) return;
    if (!q && !allowEmpty) {
        box.innerHTML = '';
        return;
    }
    const seq = ++kcPatientSearchSeq;
    try {
        const url = 'index.php?page=staff&action=search_patient&q=' + encodeURIComponent(q) + (q === '' ? '&mode=recent' : '');
        const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const rawText = await resp.text();
        let res = null;
        try {
            res = JSON.parse(rawText);
        } catch (parseErr) {
            box.innerHTML = '<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">Lỗi phản hồi máy chủ khi tra cứu.</div>';
            return;
        }
        if (seq !== kcPatientSearchSeq) return;
        if (!resp.ok || !res || res.success === false) {
            box.innerHTML = `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">${escapeHtml((res && res.message) || 'Không thể tra cứu hồ sơ.')}</div>`;
            return;
        }

        const pats = res.patients || [];
        const appts = res.appointments || [];
        window._kcSearchPatMap = {};
        window._kcSearchApptMap = {};
        let html = '';

        appts.forEach(a => {
            if (!a.is_placeholder_child) return;
            window._kcSearchApptMap[String(a.db_id)] = a;
            html += `<div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="font-bold text-amber-900">Lịch đặt nhanh chưa có hồ sơ bé — PH: ${escapeHtml(a.parent_name)} (${escapeHtml(a.phone)})</div>
                    <div class="text-amber-800 mt-0.5">${escapeHtml(a.date)} · ${escapeHtml(a.time_range)} · ${escapeHtml(a.doctor)} · ${escapeHtml(a.workflow_status_label)}</div>
                </div>
                <button type="button" onclick="kcMarkArrivedFromSearch(${Number(a.db_id)})" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold cursor-pointer">Khách đến &amp; Nhập hồ sơ bé</button>
            </div>`;
        });

        pats.forEach(p => {
            const pid = Number(p.id);
            window._kcSearchPatMap[String(pid)] = p;
            if (p.pending_appointment && p.pending_appointment.db_id) {
                window._kcSearchApptMap[String(p.pending_appointment.db_id)] = p.pending_appointment;
            }
            if (p.other_day_appointment && p.other_day_appointment.db_id) {
                window._kcSearchApptMap[String(p.other_day_appointment.db_id)] = p.other_day_appointment;
            }
            const phoneShow = p.sdt_che_giua || p.masked_phone || p.phone || '';
            const ghiChuShow = p.ghi_chu_ho_so || p.fixed_notes || '';
            const visitCnt = parseInt(p.visit_count || (p.past_visits ? p.past_visits.length : 0), 10) || 0;
            const historyBadge = (p.has_history || visitCnt > 0)
                ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Đã từng khám${visitCnt > 0 ? ' (' + visitCnt + ' lần)' : ''}</span>`
                : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">Hồ sơ đã có</span>';
            const wrongDayBtn = p.other_day_appointment
                ? `<button type="button" onclick="kcOpenLt07FromSearch(${Number(p.other_day_appointment.db_id)}, ${pid})" class="px-3 py-1.5 rounded-xl border border-amber-300 bg-amber-50 text-amber-800 font-bold cursor-pointer">Có lịch ngày khác (${escapeHtml(p.other_day_appointment.date)})</button>`
                : '';
            const todayBtn = p.pending_appointment
                ? `<button type="button" onclick="kcMarkArrivedFromSearch(${Number(p.pending_appointment.db_id)})" class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">+ Tiếp nhận theo lịch hôm nay</button>`
                : `<button type="button" onclick="kcOpenLt09FromSearch(${pid})" class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">+ Thêm vào hàng chờ khám</button>`;
            html += `
            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-sm text-slate-900">${escapeHtml(p.name)}</span>
                        <span class="text-slate-500">(${escapeHtml(p.dob)} · ${escapeHtml(p.age || '')} · ${escapeHtml(p.gender)})</span>
                        ${historyBadge}
                    </div>
                    <div class="text-slate-600 mt-0.5">PH: <strong>${escapeHtml(p.guardian)}</strong> · SĐT: ${escapeHtml(phoneShow)}</div>
                    ${ghiChuShow ? `<div class="text-[11px] text-rose-700 font-semibold mt-0.5">Lưu ý hồ sơ: ${escapeHtml(ghiChuShow)}</div>` : ''}
                    ${p.pending_appointment ? `<div class="text-emerald-700 font-bold mt-1">Có lịch hôm nay: ${escapeHtml(p.pending_appointment.time_range)} · ${escapeHtml(p.pending_appointment.doctor)} (${escapeHtml(p.pending_appointment.workflow_status_label)})</div>` : ''}
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="kcOpenLt08FromSearch('edit', ${pid})" class="px-3 py-1.5 rounded-xl border border-secondary text-secondary hover:bg-secondary-light font-bold cursor-pointer">Sửa hồ sơ</button>
                    <button type="button" onclick="kcOpenLt08FromSearch('add_child', ${pid})" class="px-3 py-1.5 rounded-xl border border-dominant-border bg-white text-slate-700 hover:bg-slate-50 font-semibold cursor-pointer">+ Thêm bé</button>
                    ${wrongDayBtn}
                    ${todayBtn}
                </div>
            </div>`;
        });

        if (!html) {
            const safeQ = escapeHtml(q);
            html = `<div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900">
                <span>Không tìm thấy hồ sơ bé hoặc lịch hẹn khớp "${safeQ}".</span>
                <button type="button" id="kc-search-fill-empty-btn" class="px-3.5 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">+ Điền thông tin tạo hồ sơ bên dưới</button>
            </div>`;
        }
        box.innerHTML = html;
        document.getElementById('kc-search-fill-empty-btn')?.addEventListener('click', () => kcFillInlineProfileFromQuery(q, ''));
    } catch (err) {
        console.error(err);
        box.innerHTML = '<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">Không thể kết nối tìm kiếm hồ sơ.</div>';
    }
}

function kcOpenLt07WrongDay(appt, pat) {
    document.getElementById('lt07-msg').innerHTML = `Bé <strong>${escapeHtml(pat.name)}</strong> đang có lịch hẹn vào ngày <strong>${escapeHtml(appt.date)} (${escapeHtml(appt.time_range)})</strong> cùng ${escapeHtml(appt.doctor)}, không phải lịch của hôm nay. Chọn phương án xử lý phù hợp bên dưới:`;
    document.getElementById('lt07-reason').value = '';
    document.getElementById('lt07-convert-today').onclick = async () => {
        try {
            const reason = document.getElementById('lt07-reason').value.trim();
            const res = await kcPost('index.php?page=staff&action=handle_wrong_date', {
                id: appt.db_id,
                mode: 'doi_hom_nay',
                reason,
            });
            closeModal('modal-lt07');
            showToast('Đã đổi lịch về hôm nay', res.message, 'info');
            kcOpenLt09Modal(pat, res.appointment || appt, '');
        } catch (err) {
            showToast('Lỗi xử lý đi nhầm ngày', err.message, 'error');
        }
    };
    const keepBtn = document.getElementById('lt07-keep-old');
    if (keepBtn) {
        keepBtn.onclick = async () => {
            try {
                const reason = document.getElementById('lt07-reason').value.trim();
                const res = await kcPost('index.php?page=staff&action=handle_wrong_date', {
                    id: appt.db_id,
                    mode: 'giu_lich_cu',
                    reason,
                });
                closeModal('modal-lt07');
                showToast('Đã giữ nguyên lịch cũ', res.message, 'info');
            } catch (err) {
                showToast('Lỗi', err.message, 'error');
            }
        };
    }
    openModal('modal-lt07');
}

document.getElementById('rec-search-input')?.addEventListener('input', () => {
    clearTimeout(kcPatientSearchTimer);
    kcPatientSearchTimer = setTimeout(() => kcRunPatientSearch(false), 180);
});
document.getElementById('rec-search-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    clearTimeout(kcPatientSearchTimer);
    kcRunPatientSearch(true);
});
</script>
