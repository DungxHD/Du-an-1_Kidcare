/**
 * KidCare Unified Booking & Real-Time Shift Engine (TV1 + TV2)
 * Hỗ trợ: 3 ca động + khóa ca khi bắt đầu, chọn 1..N bác sĩ nối tiếp,
 * popup xác nhận quy tắc 1 bé / 1 lịch mở, và phiếu xác nhận không hiển thị mã đặt lịch/QR.
 */
(function (window) {
    'use strict';

    const WORKFLOW_BADGE_MAP = {
        da_dat_lich: 'bg-teal-50 text-teal-700 border-teal-200',
        chua_den: 'bg-sky-50 text-sky-700 border-sky-200',
        cho_kham: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        dang_kham: 'bg-indigo-50 text-indigo-700 border-indigo-200',
        cho_thanh_toan: 'bg-amber-50 text-amber-700 border-amber-200',
        da_thanh_toan: 'bg-emerald-100 text-emerald-800 border-emerald-300',
        da_huy_luot: 'bg-rose-50 text-rose-700 border-rose-200',
        khach_vang_mat: 'bg-slate-100 text-slate-700 border-slate-300',
        da_huy: 'bg-rose-50 text-rose-600 border-rose-200',
    };

    function esc(v) {
        if (typeof window.escapeHtml === 'function') return window.escapeHtml(v);
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function fetchSchedule({ endpoint = 'index.php?page=home&action=lay_khung_gio', date = '', doctors = [], specialty = '', excludeId = 0 } = {}) {
        const params = new URLSearchParams();
        if (date) {
            params.set('ngay_kham', date);
            params.set('date', date);
        }
        if (Array.isArray(doctors) && doctors.length) {
            params.set('danh_sach_bac_si', doctors.join(','));
            params.set('doctors', doctors.join(','));
        }
        if (specialty) {
            params.set('chuyen_khoa', specialty);
            params.set('specialty', specialty);
        }
        if (excludeId) {
            params.set('ma_phieu_loai_tru', String(excludeId));
            params.set('exclude_id', String(excludeId));
        }
        const res = await fetch(`${endpoint}&${params.toString()}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json();
        if (!res.ok || (!json.success && !json.thanh_cong)) {
            throw new Error(json.error || json.message || json.thong_bao || 'Không thể tải lịch ca khám.');
        }
        return json;
    }

    function isLockedOptionValue(val) {
        return typeof val === 'string' && val.startsWith('__LOCKED__');
    }

    /**
     * Tìm slot (theo giờ bắt đầu) trong 1 schedule (kết quả fetchSchedule) để lấy free_doctors.
     */
    function findSlotInSchedule(schedule, timeStart) {
        if (!schedule || !Array.isArray(schedule.shifts) || !timeStart) return null;
        for (const sh of schedule.shifts) {
            const hit = (sh.slots || []).find(s => s.time_start === timeStart);
            if (hit) return hit;
        }
        return null;
    }

    /**
     * Đồng bộ trạng thái bác sĩ theo khung giờ đã chọn (đã bỏ cơ chế "Kín lịch", chỉ khóa BS đang tạm nghỉ trực).
     * Khi chưa có khung giờ hợp lệ (!timeStart) sẽ tự bỏ chọn các checkbox để tránh trạng thái khóa chết.
     */
    function applyDoctorAvailability(checkboxSelector, schedule, timeStart) {
        const checkboxes = document.querySelectorAll(checkboxSelector);
        if (!timeStart) {
            checkboxes.forEach(cb => {
                if (cb.checked) cb.checked = false;
            });
            return false;
        }
        const slotObj = findSlotInSchedule(schedule, timeStart);
        const freeIds = slotObj && Array.isArray(slotObj.free_doctors)
            ? new Set(slotObj.free_doctors.map(d => Number(d.id)))
            : null;
        let unchecked = false;
        checkboxes.forEach(cb => {
            if (cb.dataset.hardDisabled === '1') return;
            const label = cb.closest('label');
            const docId = Number(cb.value);
            const isAvailable = !freeIds || freeIds.has(docId);
            cb.disabled = !isAvailable;
            if (!isAvailable && cb.checked) {
                cb.checked = false;
                unchecked = true;
            }
            if (label) {
                label.classList.toggle('opacity-40', !isAvailable);
                label.classList.toggle('grayscale', !isAvailable);
                label.classList.toggle('cursor-not-allowed', !isAvailable);
                label.classList.toggle('cursor-pointer', isAvailable);
                let tag = label.querySelector('.kc-doc-busy-tag');
                if (!isAvailable) {
                    if (!tag) {
                        tag = document.createElement('span');
                        tag.className = 'kc-doc-busy-tag block text-[10px] font-bold text-slate-500 mt-0.5';
                        tag.textContent = 'Đang tạm nghỉ';
                        (label.querySelector('.min-w-0') || label).appendChild(tag);
                    }
                } else if (tag) {
                    tag.remove();
                }
            }
        });
        return unchecked;
    }

    /**
     * Bật/tắt nút mở bảng chọn bác sĩ tuỳ theo đã chọn được 1 khung giờ hợp lệ hay chưa.
     */
    function setDoctorPickerEnabled(buttonEl, enabled, hintWhenDisabled = 'Chọn ngày & giờ khám trước') {
        if (!buttonEl) return;
        buttonEl.disabled = !enabled;
        buttonEl.classList.toggle('opacity-50', !enabled);
        buttonEl.classList.toggle('cursor-not-allowed', !enabled);
        buttonEl.classList.toggle('cursor-pointer', enabled);
        const lbl = buttonEl.querySelector('span');
        if (lbl) {
            if (!lbl.dataset.origText) lbl.dataset.origText = lbl.textContent;
            if (enabled) {
                if (lbl.textContent === hintWhenDisabled) lbl.textContent = lbl.dataset.origText || 'Chọn bác sĩ';
            } else {
                lbl.textContent = hintWhenDisabled;
            }
        }
    }

    function showLockNoticeBanner(noteEl, msg) {
        if (!noteEl) return;
        const cleanMsg = String(msg || '').replace(/^\s*(⚠️\s*)?Lưu ý(\s*khi đặt lịch[^:]*)?:\s*/i, '').trim();
        noteEl.innerHTML = `<span class="font-bold">⚠️ Lưu ý:</span> ${esc(cleanMsg)}`;
        noteEl.classList.remove('hidden');
    }

    function bindSelectLockHandler(selectEl, noteEl = null) {
        if (!selectEl) return;
        if (noteEl) {
            noteEl.classList.add('hidden');
            selectEl._kcNoteEl = noteEl;
        }
    }

    function syncSelectWithSchedule(selectEl, schedule, preferredTime = '', noteEl = null) {
        if (!selectEl || !schedule || !Array.isArray(schedule.shifts)) return '';
        if (noteEl) noteEl.classList.add('hidden');
        const prev = preferredTime || selectEl.value || '';
        let firstAvail = '';
        let matchedPrevAvail = false;

        selectEl.innerHTML = '';
        schedule.shifts.forEach(sh => {
            const grp = document.createElement('optgroup');
            const isEnded = sh.lock_code === 'CA_DA_KET_THUC';
            const statusLabel = isEnded ? 'Ca đã kết thúc' : 'Ca đang diễn ra';
            grp.label = `${sh.label} (${sh.range})${sh.locked ? ' — ' + statusLabel : ''}`;

            if (sh.locked) {
                grp.disabled = true;
                const lockedSlots = Array.isArray(sh.slots) && sh.slots.length ? sh.slots : [];
                if (lockedSlots.length) {
                    lockedSlots.forEach(sl => {
                        const opt = document.createElement('option');
                        opt.value = '';
                        opt.textContent = `${sl.label} (${statusLabel})`;
                        opt.disabled = true;
                        opt.className = 'text-slate-400';
                        grp.appendChild(opt);
                    });
                } else {
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = `${sh.range} (${statusLabel})`;
                    opt.disabled = true;
                    opt.className = 'text-slate-400';
                    grp.appendChild(opt);
                }
            } else {
                (sh.slots || []).forEach(sl => {
                    const opt = document.createElement('option');
                    opt.value = sl.time_start;
                    opt.textContent = sl.label;
                    opt.disabled = !!sl.disabled;
                    if (sl.disabled) {
                        opt.className = 'text-slate-400';
                    } else {
                        if (!firstAvail) firstAvail = sl.time_start;
                        if (sl.time_start === prev) matchedPrevAvail = true;
                    }
                    grp.appendChild(opt);
                });
            }
            selectEl.appendChild(grp);
        });

        const chosen = matchedPrevAvail ? prev : firstAvail;
        if (chosen) {
            selectEl.value = chosen;
        } else {
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = 'Hết khung giờ mở trong ngày này — vui lòng chọn ngày khác';
            emptyOpt.disabled = true;
            emptyOpt.selected = true;
            selectEl.insertBefore(emptyOpt, selectEl.firstChild);
            selectEl.value = '';
        }
        selectEl.dataset.kcWalkinNotice = schedule.walkin_notice || '';
        selectEl.dataset.kcAllLocked = schedule.all_shifts_locked ? '1' : '0';
        bindSelectLockHandler(selectEl, noteEl);
        return chosen;
    }

    function renderShiftGrid(containerEl, schedule, { selectedTime = '', onSelectSlot = null, doctorCount = 0 } = {}) {
        if (!containerEl || !schedule) return;
        const shifts = schedule.shifts || [];
        let html = '<div class="space-y-3">';

        shifts.forEach(sh => {
            const locked = !!sh.locked;
            const isEnded = sh.lock_code === 'CA_DA_KET_THUC';
            const lockedBadgeText = isEnded ? 'Ca đã kết thúc' : 'Ca đang diễn ra';
            html += `<div class="p-3.5 rounded-2xl border transition ${locked ? 'bg-slate-50/80 border-slate-200 opacity-75' : 'bg-white border-dominant-border'}">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="text-xs font-extrabold ${locked ? 'text-slate-400' : 'text-slate-800'}">${esc(sh.label)} <span class="font-semibold ${locked ? 'text-slate-400' : 'text-slate-500'}">(${esc(sh.range)})</span></div>
                    ${locked
                        ? `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-slate-100 text-slate-500 border-slate-200">${lockedBadgeText}</span>`
                        : `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200">Đang mở đặt</span>`
                    }
                </div>`;
            html += '<div class="grid grid-cols-2 sm:grid-cols-3 gap-2">';
            (sh.slots || []).forEach(sl => {
                const isSel = !locked && !sl.disabled && sl.time_start === selectedTime;
                if (locked) {
                    html += `<button type="button" disabled title="${esc(sl.label)} — ${esc(lockedBadgeText)}"
                        class="px-2.5 py-2 rounded-xl border bg-slate-100 text-slate-400 border-slate-200 text-xs font-semibold text-center cursor-not-allowed line-through">
                        ${esc(sl.label)}
                    </button>`;
                } else {
                    const cls = sl.disabled
                        ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed line-through'
                        : (isSel
                            ? 'bg-secondary text-white border-secondary shadow-md ring-2 ring-secondary/20'
                            : 'bg-dominant-bg hover:bg-secondary/10 text-slate-700 border-dominant-border hover:border-secondary cursor-pointer');
                    html += `<button type="button" data-slot-btn="${esc(sl.time_start)}" ${sl.disabled ? 'disabled' : ''} title="${esc(sl.reason || sl.label)}"
                        class="px-2.5 py-2 rounded-xl border text-xs font-bold transition text-center ${cls}">
                        ${esc(sl.label)}
                    </button>`;
                }
            });
            html += '</div></div>';
        });
        html += '</div>';

        // Hiển thị preview lịch nối tiếp nếu chọn >=2 bác sĩ và đã chọn giờ bắt đầu
        if (doctorCount >= 2 && selectedTime) {
            let plan = null;
            for (const sh of shifts) {
                const found = (sh.slots || []).find(s => s.time_start === selectedTime && !s.disabled);
                if (found && Array.isArray(found.sequential_plan) && found.sequential_plan.length) {
                    plan = found.sequential_plan;
                    break;
                }
            }
            if (plan) {
                html += `<div class="mt-3 p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900">
                    <div class="font-bold mb-1.5">Lịch khám nối tiếp tự động trong cùng ca (${plan.length} bác sĩ):</div>
                    <div class="flex flex-wrap gap-1.5">`;
                plan.forEach((p, idx) => {
                    html += `<span class="px-2.5 py-1 rounded-lg bg-white border border-indigo-200 font-semibold">${idx + 1}. ${esc(p.doctor_name)} (${esc(p.slot_label)} · ${esc(p.room)})</span>`;
                });
                html += '</div></div>';
            }
        }

        containerEl.innerHTML = html;

        if (typeof onSelectSlot === 'function') {
            containerEl.querySelectorAll('button[data-slot-btn]:not([disabled])').forEach(btn => {
                btn.addEventListener('click', () => {
                    const t = btn.getAttribute('data-slot-btn');
                    let slotObj = null;
                    for (const sh of shifts) {
                        const hit = (sh.slots || []).find(s => s.time_start === t);
                        if (hit) { slotObj = hit; break; }
                    }
                    onSelectSlot(t, slotObj, schedule);
                });
            });
        }
    }

    function ensureSharedModals() {
        if (!document.getElementById('kc-shared-conflict-modal')) {
            const div = document.createElement('div');
            div.innerHTML = `
            <div id="kc-shared-conflict-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-dominant-border space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 font-bold text-lg">⚠️</div>
                        <div>
                            <h3 class="font-display font-extrabold text-lg text-slate-900">Bé hiện đã có lịch hẹn đang chờ</h3>
                            <p id="kc-conflict-msg" class="text-xs text-slate-600 mt-1 leading-relaxed"></p>
                        </div>
                    </div>
                    <div id="kc-conflict-details" class="p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border text-xs space-y-1.5"></div>
                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-2">
                        <button type="button" id="kc-conflict-keep-btn" class="px-4 py-2.5 rounded-xl border border-dominant-border text-xs font-bold text-slate-700 hover:bg-slate-50">Giữ nguyên lịch cũ</button>
                        <button type="button" id="kc-conflict-replace-btn" class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md">Đồng ý đổi sang lịch mới</button>
                    </div>
                </div>
            </div>
            <div id="kc-shared-confirm-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-emerald-200 space-y-4">
                    <div class="text-center space-y-1.5">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xl">✓</div>
                        <h3 class="font-display font-extrabold text-lg text-secondary">Đặt lịch thành công — Đã có hiệu lực ngay</h3>
                        <p class="text-xs text-slate-500">Không cần chờ xác nhận lại. Thông tin lịch hẹn của bạn:</p>
                    </div>
                    <div id="kc-confirm-summary-body" class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border text-xs space-y-2"></div>
                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-900 leading-relaxed">
                        <strong>Hướng dẫn khi đến phòng khám:</strong> Quý khách chỉ cần đến quầy Lễ tân trước giờ khám 10 phút và đọc <strong>Tên bé (hoặc Tên phụ huynh) &amp; Số điện thoại</strong> để hoàn tất tiếp nhận.
                    </div>
                    <button type="button" id="kc-confirm-close-btn" class="w-full py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm">Đã hiểu &amp; Đóng</button>
                </div>
            </div>`;
            document.body.appendChild(div);
        }
    }

    function showConflictModal(existing, newDateVn, newTimeLabel, onConfirmReplace) {
        ensureSharedModals();
        const modal = document.getElementById('kc-shared-conflict-modal');
        const msgEl = document.getElementById('kc-conflict-msg');
        const detEl = document.getElementById('kc-conflict-details');
        const keepBtn = document.getElementById('kc-conflict-keep-btn');
        const repBtn = document.getElementById('kc-conflict-replace-btn');

        const docs = Array.isArray(existing.doctors) && existing.doctors.length
            ? existing.doctors.join(', ')
            : 'Nhân viên tự sắp xếp';
        const existDate = existing.date || existing.date_vn || '';
        const existSlot = existing.slot_label || existing.time || '';
        const existType = existing.type || existing.loai_lich_hen || 'Khám thường';
        const isFollowUp = !!existing.is_follow_up || String(existType).toLowerCase().includes('tái khám');

        msgEl.innerHTML = `Bé <strong>${esc(existing.child_name || '')}</strong> hiện đã có lịch hẹn ngày <strong>${esc(existDate)}</strong>, khung giờ <strong>${esc(existSlot)}</strong>. Bạn có muốn chỉnh sửa / đổi lịch hiện tại sang ngày mới không?`;
        detEl.innerHTML = `
            <div class="flex justify-between gap-2"><span class="text-slate-500">Lịch hiện tại:</span><strong class="text-slate-900">${esc(existDate)} · ${esc(existSlot)}</strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Loại lịch:</span><strong class="${isFollowUp ? 'text-orange-700 font-extrabold' : 'text-slate-800'}">${esc(existType)}${isFollowUp ? ' (Hẹn tái khám của BS)' : ''}</strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Bác sĩ:</span><strong class="text-slate-900 text-right">${esc(docs)}</strong></div>
            <div class="pt-1.5 mt-1.5 border-t border-dashed border-slate-300 flex justify-between gap-2 text-emerald-700"><span>Đổi sang lịch mới:</span><strong>${esc(newDateVn)} · ${esc(newTimeLabel)}</strong></div>
        `;

        const close = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };
        keepBtn.onclick = close;
        repBtn.onclick = async () => {
            close();
            if (typeof onConfirmReplace === 'function') {
                await onConfirmReplace();
            }
        };
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function showConfirmationModal(summary, onClose = null) {
        ensureSharedModals();
        const modal = document.getElementById('kc-shared-confirm-modal');
        const body = document.getElementById('kc-confirm-summary-body');
        const closeBtn = document.getElementById('kc-confirm-close-btn');

        const childName = summary.ho_ten_be || summary.child_name || '';
        const childGender = summary.gioi_tinh_be || summary.child_gender || '';
        const childDob = summary.ngay_sinh_be || summary.child_dob || '';
        const nationalId = summary.so_dinh_danh_ca_nhan || summary.national_id || '';
        const parentName = summary.ho_ten_phu_huynh || summary.parent_name || '';
        const phone = summary.so_dien_thoai || summary.phone || '';
        const dateVal = summary.ngay_hen_kham || summary.date || '';
        const timeRange = summary.khung_gio_hien_thi || summary.time_range || '';
        const shiftLabel = summary.ten_ca_kham || summary.shift_label || '';
        const apptType = summary.hinh_thuc_kham || summary.appointment_type || '';
        const docSummary = summary.tom_tat_bac_si || summary.doctor_summary || '';
        const notesVal = summary.ghi_chu || summary.notes || '';
        const statusLabel = summary.nhan_trang_thai || summary.status_label || 'Đã đặt lịch';

        const childMetaParts = [];
        if (childGender) childMetaParts.push(childGender);
        if (childDob) childMetaParts.push('Sinh ' + childDob);
        const childMetaStr = childMetaParts.length ? ` (${childMetaParts.join(' · ')})` : '';
        body.innerHTML = `
            ${childName ? `<div class="flex justify-between gap-2"><span class="text-slate-500">Bệnh nhi:</span><strong class="text-slate-900 text-right">${esc(childName)}${esc(childMetaStr)}</strong></div>` : ''}
            ${nationalId ? `<div class="flex justify-between gap-2"><span class="text-slate-500">Mã định danh bé:</span><strong class="text-slate-800">${esc(nationalId)}</strong></div>` : ''}
            ${parentName ? `<div class="flex justify-between gap-2"><span class="text-slate-500">Phụ huynh:</span><strong class="text-slate-900">${esc(parentName)} (${esc(phone)})</strong></div>` : ''}
            <div class="flex justify-between gap-2"><span class="text-slate-500">Thời gian khám:</span><strong class="text-secondary">${esc(dateVal)} · ${esc(timeRange)}${shiftLabel ? ` (${esc(shiftLabel)})` : ''}</strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Hình thức:</span><strong class="text-slate-900">${esc(apptType)}</strong></div>
            <div class="flex justify-between gap-2"><span class="text-slate-500">Bác sĩ:</span><strong class="text-slate-900 text-right">${esc(docSummary)}</strong></div>
            ${notesVal ? `<div class="flex justify-between gap-2"><span class="text-slate-500">Ghi chú:</span><span class="text-slate-700 text-right">${esc(notesVal)}</span></div>` : ''}
            <div class="flex justify-between gap-2 pt-1.5 border-t border-slate-200"><span class="text-slate-500">Trạng thái:</span><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200">${esc(statusLabel)}</span></div>
            <div class="mt-2 p-2.5 rounded-xl bg-amber-50/80 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                <strong>Hướng dẫn đổi / hủy lịch:</strong> Phụ huynh có thể đổi ngày giờ hoặc hủy lịch miễn phí trước giờ khám ít nhất <strong>60 phút</strong> bằng cách đăng nhập/đăng ký <strong>Cổng Phụ huynh</strong> với đúng SĐT vừa đặt hoặc liên hệ tổng đài <strong>1900 8668</strong>.
            </div>
        `;
        closeBtn.onclick = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (typeof onClose === 'function') onClose();
        };
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function renderWorkflowBadge(wfKey, label) {
        const cls = WORKFLOW_BADGE_MAP[wfKey] || 'bg-slate-100 text-slate-700 border-slate-200';
        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${cls}">${esc(label)}</span>`;
    }

    window.KcBookingFlow = {
        fetchSchedule,
        isLockedOptionValue,
        bindSelectLockHandler,
        syncSelectWithSchedule,
        findSlotInSchedule,
        applyDoctorAvailability,
        setDoctorPickerEnabled,
        renderShiftGrid,
        showConflictModal,
        showConfirmationModal,
        renderWorkflowBadge,
    };
})(window);
