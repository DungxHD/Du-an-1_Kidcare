/**
 * KidCare - Real-Microphone AI Voice Scribe (Web Speech API)
 * Chi su dung Micro that cua trinh duyet (khong kich ban mau).
 * Bat tai Man hinh 1, duy tri trang thai xuyen Man hinh 2 & 3 khi dang bat,
 * va tu dong tat khi ket thuc ca kham hoac doi benh nhi.
 */
(function (global) {
    'use strict';

    const STORAGE_KEY = 'kidcare_scribe_v1';

    const DIAGNOSIS_RULES = [
        { diag: 'Viêm phế quản co thắt do Cúm A', keys: ['viem phe quan co that do cum a', 'phe quan cum a'] },
        { diag: 'Viêm phế quản co thắt', keys: ['viem phe quan co that', 'viem phe quan', 'co that phe quan'] },
        { diag: 'Cúm A bội nhiễm đường hô hấp', keys: ['cum a boi nhiem', 'nhiem cum a', 'cum a'] },
        { diag: 'Viêm mũi họng cấp tính', keys: ['viem mui hong', 'viem hong cap', 'mui hong cap'] },
        { diag: 'Viêm tai giữa cấp mủ', keys: ['viem tai giua', 'tai giua co mu', 'tai giua'] },
        { diag: 'Rối loạn tiêu hóa / Tiêu chảy cấp', keys: ['roi loan tieu hoa', 'tieu chay cap', 'tieu chay', 'di ngoai long'] },
        { diag: 'Không phát hiện bệnh lý (Bình thường)', keys: ['khong phat hien benh ly', 'khong co benh', 'kham binh thuong'] }
    ];

    const SERVICE_SYNONYMS = [
        { match: ['noi soi', 'tai mui hong'], keys: ['noi soi tai mui hong', 'soi tai mui hong', 'noi soi'] },
        { match: ['cum'], keys: ['test nhanh cum', 'test cum', 'xet nghiem cum', 'nhiem cum', 'cum a', 'cum b', 'dich ty hau'] },
        { match: ['rsv', 'hop bao'], keys: ['test nhanh rsv', 'test rsv', 'hop bao ho hap', 'rsv'] },
        { match: ['khi dung', 'gian phe quan'], keys: ['khi dung salbutamol', 'khi dung', 'xong khi dung', 'pulmicort', 'ventolin'] },
        { match: ['hut', 'rua mui'], keys: ['hut dom', 'hut mui', 'ap luc am', 'rua mui xoang', 've sinh mui'] },
        { match: ['kham chuyen khoa', 'kham nhi'], keys: ['kham tong quat', 'kham lam sang', 'kham dinh ky'] },
        { match: ['strep'], keys: ['strep a', 'lien cau khuan'] },
        { match: ['cong thuc mau', 'crp'], keys: ['cong thuc mau', 'xet nghiem mau', 'dinh luong crp', 'chi so crp'] },
        { match: ['x-quang', 'x quang', 'sieu am'], keys: ['x quang', 'x-quang', 'chup phoi', 'sieu am bung'] }
    ];

    const MED_SYNONYMS = [
        { match: ['hapacol 150'], keys: ['hapacol 150', 'paracetamol 150'] },
        { match: ['hapacol 250'], keys: ['hapacol 250', 'paracetamol 250'] },
        { match: ['doliprane'], keys: ['doliprane', 'siro ha sot'] },
        { match: ['augmentin'], keys: ['augmentin', 'amox clav', 'amoxicillin'] },
        { match: ['enterogermina', 'bacillus'], keys: ['enterogermina', 'men vi sinh', 'bacillus'] },
        { match: ['fysoline', 'nacl'], keys: ['fysoline', 'nuoc muoi sinh ly', 'nho mui'] },
        { match: ['prospan', 'thuong xuan'], keys: ['prospan', 'siro ho', 'la thuong xuan'] },
        { match: ['ibuprofen'], keys: ['ibuprofen'] },
        { match: ['zithromax', 'azithromycin'], keys: ['zithromax', 'azithromycin'] },
        { match: ['ventolin', 'salbutamol'], keys: ['ventolin', 'salbutamol'] },
        { match: ['oresol'], keys: ['oresol'] },
        { match: ['smecta'], keys: ['smecta', 'diosmectite'] }
    ];

    let recognition = null;
    let isRecognizing = false;
    let manualStop = false;
    let currentConfig = null;
    let state = {
        patientId: 0,
        active: false,
        transcript: '',
        interim: '',
        diagnoses: [],
        serviceIds: [],
        medIds: [],
        autoApplyStep2: false,
        autoApplyStep3: false
    };

    function norm(str) {
        if (global.KidCareSearch && typeof global.KidCareSearch.normalizeVi === 'function') {
            return global.KidCareSearch.normalizeVi(str || '');
        }
        return String(str || '').toLowerCase().trim();
    }

    function escapeHtml(str) {
        if (global.KidCareSearch && typeof global.KidCareSearch.escapeHtml === 'function') {
            return global.KidCareSearch.escapeHtml(str || '');
        }
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function readStoredState(patientId) {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || Number(parsed.patientId) !== Number(patientId)) {
                return null;
            }
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function saveState() {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) {}
    }

    function clearAll() {
        manualStop = true;
        state = {
            patientId: currentConfig ? Number(currentConfig.patientId) : 0,
            active: false,
            transcript: '',
            interim: '',
            diagnoses: [],
            serviceIds: [],
            medIds: [],
            autoApplyStep2: false,
            autoApplyStep3: false
        };
        try {
            sessionStorage.removeItem(STORAGE_KEY);
        } catch (e) {}
        if (recognition && isRecognizing) {
            try { recognition.stop(); } catch (e) {}
        }
        renderAllUi();
    }

    function extractFromText(fullText) {
        const textNorm = norm(fullText);
        if (!textNorm) {
            state.diagnoses = [];
            state.serviceIds = [];
            state.medIds = [];
            return;
        }

        // 1. Chẩn đoán bệnh (chỉ tiếng Việt, không mã)
        const diags = [];
        DIAGNOSIS_RULES.forEach(rule => {
            if (rule.keys.some(k => textNorm.includes(k))) {
                if (!diags.includes(rule.diag)) {
                    diags.push(rule.diag);
                }
            }
        });
        // Nếu đã có bệnh cụ thể thì bỏ "Không phát hiện bệnh lý"
        const hasSickDiag = diags.some(d => d !== 'Không phát hiện bệnh lý (Bình thường)');
        state.diagnoses = hasSickDiag
            ? diags.filter(d => d !== 'Không phát hiện bệnh lý (Bình thường)')
            : diags;

        // 2. Dịch vụ kỹ thuật & Xét nghiệm (khớp theo tên ngữ nghĩa trên SQL catalog)
        const srvIds = [];
        const services = (currentConfig && Array.isArray(currentConfig.services)) ? currentConfig.services : [];
        services.forEach(srv => {
            const sid = Number(srv.id);
            const srvNorm = norm(srv.name || '');
            let synHit = false;
            SERVICE_SYNONYMS.forEach(rule => {
                if (rule.keys.some(k => textNorm.includes(k)) && rule.match.some(m => srvNorm.includes(m))) {
                    synHit = true;
                }
            });
            const hit = synHit || (srvNorm && textNorm.includes(srvNorm));
            if (hit && !srvIds.includes(sid)) {
                srvIds.push(sid);
            }
        });
        state.serviceIds = srvIds;

        // 3. Thuốc kê đơn (khớp theo tên biệt dược & hoạt chất trên SQL catalog)
        const mIds = [];
        const meds = (currentConfig && Array.isArray(currentConfig.medications)) ? currentConfig.medications : [];
        meds.forEach(med => {
            const mid = Number(med.id);
            const medNorm = norm((med.name || '') + ' ' + (med.active_ingredient || ''));
            let synHit = false;
            MED_SYNONYMS.forEach(rule => {
                if (rule.keys.some(k => textNorm.includes(k)) && rule.match.some(m => medNorm.includes(m))) {
                    synHit = true;
                }
            });
            const hit = synHit || (norm(med.name || '') && textNorm.includes(norm(med.name || '')));
            if (hit && !mIds.includes(mid)) {
                mIds.push(mid);
            }
        });
        state.medIds = mIds;
    }

    function showErrorBanner(msg) {
        const errEl = document.getElementById('aiScribeError');
        if (errEl) {
            if (msg) {
                errEl.textContent = msg;
                errEl.classList.remove('d-none');
            } else {
                errEl.textContent = '';
                errEl.classList.add('d-none');
            }
        }
        const bannerErr = document.getElementById('aiBannerStatusText');
        if (msg && bannerErr) {
            bannerErr.textContent = msg;
        }
    }

    function getServiceById(id) {
        const services = (currentConfig && Array.isArray(currentConfig.services)) ? currentConfig.services : [];
        return services.find(s => Number(s.id) === Number(id)) || null;
    }

    function getMedById(id) {
        const meds = (currentConfig && Array.isArray(currentConfig.medications)) ? currentConfig.medications : [];
        return meds.find(m => Number(m.id) === Number(id)) || null;
    }

    function renderStep1Ui() {
        const toggleBtn = document.getElementById('btnAiScribeToggle');
        const panel = document.getElementById('aiScribePanel');
        const statusDot = document.getElementById('aiLiveDot');
        const statusLabel = document.getElementById('aiLiveStatusText');
        const transcriptBox = document.getElementById('aiTranscriptBox');
        const diagListEl = document.getElementById('aiPrevDiag');
        const srvListEl = document.getElementById('aiPrevServices');
        const medListEl = document.getElementById('aiPrevMeds');
        const applyNextBtn = document.getElementById('btnAiApplyAndNext');
        const summaryCountEl = document.getElementById('aiHeaderSummary');

        if (!toggleBtn || !panel) return;

        const hasData = Boolean(state.transcript.trim() || state.interim.trim() || state.diagnoses.length || state.serviceIds.length || state.medIds.length);
        if (state.active || hasData) {
            panel.classList.remove('d-none');
        } else {
            panel.classList.add('d-none');
        }

        if (state.active) {
            toggleBtn.textContent = 'Tắt AI lắng nghe';
            toggleBtn.classList.remove('btn-outline-teal');
            toggleBtn.classList.add('btn-danger');
            if (statusDot) statusDot.classList.add('is-pulsing');
            if (statusLabel) statusLabel.textContent = 'AI đang lắng nghe qua Micro...';
        } else {
            toggleBtn.textContent = 'Bật AI lắng nghe';
            toggleBtn.classList.remove('btn-danger');
            toggleBtn.classList.add('btn-outline-teal');
            if (statusDot) statusDot.classList.remove('is-pulsing');
            if (statusLabel) statusLabel.textContent = hasData ? 'Đã tạm dừng (giữ nguyên gợi ý vừa nghe)' : 'Chưa bật Micro';
        }

        if (summaryCountEl) {
            if (state.active) {
                summaryCountEl.textContent = 'Đang bật — tự động đồng bộ sang Bước 2 & 3';
            } else if (hasData) {
                summaryCountEl.textContent = 'Đã ghi nhận ' + state.diagnoses.length + ' chẩn đoán, ' + state.serviceIds.length + ' dịch vụ, ' + state.medIds.length + ' thuốc';
            } else {
                summaryCountEl.textContent = 'Chỉ dùng Micro trực tiếp để hỗ trợ gợi ý Chẩn đoán, Dịch vụ và Thuốc';
            }
        }

        if (transcriptBox) {
            if (!state.transcript && !state.interim) {
                transcriptBox.innerHTML = '<span class="text-muted">Đang chờ giọng nói từ Micro (hội thoại Bác sĩ &amp; Người giám hộ)...</span>';
            } else {
                transcriptBox.innerHTML = escapeHtml(state.transcript) +
                    (state.interim ? ' <span class="text-muted">' + escapeHtml(state.interim) + '</span>' : '');
                transcriptBox.scrollTop = transcriptBox.scrollHeight;
            }
        }

        if (diagListEl) {
            diagListEl.innerHTML = state.diagnoses.length
                ? state.diagnoses.map(d =>
                    `<span class="doc-selected-tag">
                        <span>${escapeHtml(d)}</span>
                        <button type="button" class="doc-selected-tag-remove" data-ai-remove-diag="${escapeHtml(d)}" title="Bỏ gợi ý">&times;</button>
                    </span>`
                ).join('')
                : '<span class="text-muted" style="font-size:0.8rem;">Chưa nhận diện được chẩn đoán</span>';

            diagListEl.querySelectorAll('[data-ai-remove-diag]').forEach(btn => {
                btn.addEventListener('click', function () {
                    const val = this.getAttribute('data-ai-remove-diag');
                    state.diagnoses = state.diagnoses.filter(x => x !== val);
                    saveState();
                    renderAllUi();
                });
            });
        }

        if (srvListEl) {
            srvListEl.innerHTML = state.serviceIds.length
                ? state.serviceIds.map(sid => {
                    const srv = getServiceById(sid);
                    const label = srv ? srv.name : ('Dịch vụ #' + sid);
                    return `<span class="doc-selected-tag">
                        <span>${escapeHtml(label)}</span>
                        <button type="button" class="doc-selected-tag-remove" data-ai-remove-srv="${sid}" title="Bỏ gợi ý">&times;</button>
                    </span>`;
                }).join('')
                : '<span class="text-muted" style="font-size:0.8rem;">Chưa nhận diện được dịch vụ</span>';

            srvListEl.querySelectorAll('[data-ai-remove-srv]').forEach(btn => {
                btn.addEventListener('click', function () {
                    const sid = Number(this.getAttribute('data-ai-remove-srv'));
                    state.serviceIds = state.serviceIds.filter(x => x !== sid);
                    saveState();
                    renderAllUi();
                });
            });
        }

        if (medListEl) {
            medListEl.innerHTML = state.medIds.length
                ? state.medIds.map(mid => {
                    const med = getMedById(mid);
                    const label = med ? med.name : ('Thuốc #' + mid);
                    return `<span class="doc-selected-tag">
                        <span>${escapeHtml(label)}</span>
                        <button type="button" class="doc-selected-tag-remove" data-ai-remove-med="${mid}" title="Bỏ gợi ý">&times;</button>
                    </span>`;
                }).join('')
                : '<span class="text-muted" style="font-size:0.8rem;">Chưa nhận diện được thuốc</span>';

            medListEl.querySelectorAll('[data-ai-remove-med]').forEach(btn => {
                btn.addEventListener('click', function () {
                    const mid = Number(this.getAttribute('data-ai-remove-med'));
                    state.medIds = state.medIds.filter(x => x !== mid);
                    saveState();
                    renderAllUi();
                });
            });
        }

        if (applyNextBtn) {
            const totalSugg = state.diagnoses.length + state.serviceIds.length + state.medIds.length;
            applyNextBtn.disabled = totalSugg === 0;
        }
    }

    function renderActiveBannerStep23() {
        const banner = document.getElementById('aiActiveBanner');
        if (!banner) return;

        const step = currentConfig ? currentConfig.step : 2;
        const hasPendingForStep = (step === 2 && (state.diagnoses.length > 0 || state.serviceIds.length > 0))
            || (step === 3 && state.medIds.length > 0);

        if (!state.active && !hasPendingForStep) {
            banner.classList.add('d-none');
            return;
        }

        banner.classList.remove('d-none');
        const dotEl = document.getElementById('aiBannerDot');
        const statusEl = document.getElementById('aiBannerStatusText');
        const snippetEl = document.getElementById('aiBannerSnippet');
        const stopBtn = document.getElementById('btnAiStopFromStep');

        if (dotEl) {
            if (state.active) dotEl.classList.add('is-pulsing');
            else dotEl.classList.remove('is-pulsing');
        }
        if (statusEl) {
            statusEl.textContent = state.active
                ? 'AI đang lắng nghe cuộc khám'
                : 'Gợi ý từ AI lắng nghe (Bước 1)';
        }
        if (snippetEl) {
            const summaryParts = [];
            if (step === 2) {
                if (state.diagnoses.length) summaryParts.push(state.diagnoses.length + ' chẩn đoán');
                if (state.serviceIds.length) summaryParts.push(state.serviceIds.length + ' dịch vụ');
            } else if (step === 3) {
                if (state.medIds.length) summaryParts.push(state.medIds.length + ' thuốc');
            }
            const tailText = (state.transcript || state.interim || '').trim().slice(-70);
            snippetEl.textContent = summaryParts.length
                ? ('Gợi ý: ' + summaryParts.join(', ') + (tailText ? ' · "' + tailText + '"' : ''))
                : (tailText ? ('Đang nghe: "' + tailText + '"') : 'Đang nghe Micro...');
        }
        if (stopBtn) {
            stopBtn.textContent = state.active ? 'Tắt AI' : 'Đóng gợi ý';
        }
    }

    function renderAllUi() {
        renderStep1Ui();
        renderActiveBannerStep23();
    }

    function startRecognition() {
        const SpeechRec = global.SpeechRecognition || global.webkitSpeechRecognition;
        if (!SpeechRec) {
            state.active = false;
            saveState();
            renderAllUi();
            showErrorBanner('Trình duyệt hiện tại không hỗ trợ Micro trực tiếp (Web Speech API). Vui lòng sử dụng Chrome hoặc Edge.');
            return;
        }

        showErrorBanner('');
        manualStop = false;
        state.active = true;
        saveState();
        renderAllUi();

        if (!recognition) {
            recognition = new SpeechRec();
            recognition.lang = 'vi-VN';
            recognition.continuous = true;
            recognition.interimResults = true;

            recognition.onstart = function () {
                isRecognizing = true;
            };

            recognition.onresult = function (event) {
                let finalChunk = '';
                let interimChunk = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const res = event.results[i];
                    const txt = res[0] ? res[0].transcript : '';
                    if (res.isFinal) {
                        finalChunk += txt + ' ';
                    } else {
                        interimChunk += txt;
                    }
                }
                if (finalChunk.trim()) {
                    state.transcript = (state.transcript + ' ' + finalChunk).replace(/\s+/g, ' ').trim();
                }
                state.interim = interimChunk.trim();
                extractFromText(state.transcript + ' ' + state.interim);
                saveState();
                renderAllUi();
            };

            recognition.onerror = function (event) {
                isRecognizing = false;
                if (event.error === 'not-allowed' || event.error === 'service-not-allowed' || event.error === 'audio-capture') {
                    manualStop = true;
                    state.active = false;
                    saveState();
                    renderAllUi();
                    showErrorBanner('Không thể truy cập Micro. Vui lòng kiểm tra thiết bị và cấp quyền Micro cho trình duyệt.');
                } else if (event.error === 'network') {
                    manualStop = true;
                    state.active = false;
                    saveState();
                    renderAllUi();
                    showErrorBanner('Lỗi kết nối dịch vụ nhận dạng giọng nói (Web Speech API). Vui lòng kiểm tra kết nối mạng.');
                }
            };

            recognition.onend = function () {
                isRecognizing = false;
                if (state.active && !manualStop) {
                    try {
                        recognition.start();
                    } catch (e) {}
                }
            };
        }

        if (!isRecognizing) {
            try {
                recognition.start();
            } catch (e) {}
        }
    }

    function stopListening(hideBannerIfNoStepSuggestions = false) {
        manualStop = true;
        state.active = false;
        state.interim = '';
        if (hideBannerIfNoStepSuggestions) {
            state.autoApplyStep2 = false;
            state.autoApplyStep3 = false;
        }
        saveState();
        if (recognition && isRecognizing) {
            try { recognition.stop(); } catch (e) {}
        }
        renderAllUi();
    }

    function init(config) {
        currentConfig = config || {};
        const pid = Number(currentConfig.patientId || 0);

        if (currentConfig.clearOnLoad) {
            clearAll();
            return;
        }

        const stored = readStoredState(pid);
        if (stored) {
            state = { ...state, ...stored, patientId: pid };
        } else {
            // Đổi sang bệnh nhi khác hoặc mới mở ca -> reset sạch trạng thái cũ
            try { sessionStorage.removeItem(STORAGE_KEY); } catch (e) {}
            state.patientId = pid;
            state.active = false;
        }

        // Gắn sự kiện tại Màn hình 1
        const toggleBtn = document.getElementById('btnAiScribeToggle');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                if (state.active) {
                    stopListening(false);
                } else {
                    startRecognition();
                }
            });
        }

        const clearBtn = document.getElementById('btnAiClearTranscript');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                state.transcript = '';
                state.interim = '';
                state.diagnoses = [];
                state.serviceIds = [];
                state.medIds = [];
                saveState();
                renderAllUi();
            });
        }

        const applyNextBtn = document.getElementById('btnAiApplyAndNext');
        if (applyNextBtn) {
            applyNextBtn.addEventListener('click', function () {
                state.autoApplyStep2 = true;
                state.autoApplyStep3 = true;
                saveState();
                const nextUrl = this.getAttribute('data-next-url');
                if (nextUrl) {
                    global.location.href = nextUrl;
                }
            });
        }

        // Gắn sự kiện tại Màn hình 2 & 3
        const stopStepBtn = document.getElementById('btnAiStopFromStep');
        if (stopStepBtn) {
            stopStepBtn.addEventListener('click', function () {
                if (state.active) {
                    stopListening(false);
                } else {
                    clearAll();
                }
            });
        }

        const applyStep2Btn = document.getElementById('btnAiApplyStep2');
        if (applyStep2Btn && typeof currentConfig.onApplyStep2 === 'function') {
            applyStep2Btn.addEventListener('click', function () {
                currentConfig.onApplyStep2(state);
            });
        }

        const applyStep3Btn = document.getElementById('btnAiApplyStep3');
        if (applyStep3Btn && typeof currentConfig.onApplyStep3 === 'function') {
            applyStep3Btn.addEventListener('click', function () {
                currentConfig.onApplyStep3(state);
            });
        }

        // Tự động áp dụng nếu bác sĩ vừa bấm "Chuyển kết quả gợi ý sang Bước 2, 3" ở Màn hình 1
        if (currentConfig.step === 2 && state.autoApplyStep2 && typeof currentConfig.onApplyStep2 === 'function') {
            currentConfig.onApplyStep2(state);
            state.autoApplyStep2 = false;
            saveState();
        }
        if (currentConfig.step === 3 && state.autoApplyStep3 && typeof currentConfig.onApplyStep3 === 'function') {
            currentConfig.onApplyStep3(state);
            state.autoApplyStep3 = false;
            saveState();
        }

        // Tự tắt AI khi submit "Kết thúc ca" ở Màn hình 3
        const finishForm = document.getElementById('formPrescriptionStep3');
        if (finishForm) {
            finishForm.addEventListener('submit', function () {
                clearAll();
            });
        }

        renderAllUi();

        // Tự động tiếp tục lắng nghe xuyên trang nếu đang bật
        if (state.active) {
            startRecognition();
        }

        global.addEventListener('beforeunload', function () {
            if (recognition && isRecognizing) {
                manualStop = true;
                try { recognition.abort(); } catch (e) {}
            }
        });
    }

    global.KidCareAiScribe = {
        init: init,
        startListening: startRecognition,
        stopListening: stopListening,
        clearAll: clearAll,
        extractFromText: extractFromText,
        getState: function () { return state; }
    };
})(window);
