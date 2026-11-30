/**
 * KidCare - Vietnamese Live Approximate & Fuzzy Search Engine
 * Hỗ trợ tìm kiếm tức thời (search-as-you-type) có dấu/không dấu, tách từ không cần đúng thứ tự,
 * chịu lỗi gõ sai chính tả (Damerau-Levenshtein), tìm theo viết tắt & xếp hạng độ khớp.
 */
(function (global) {
    'use strict';

    const VI_CHAR_MAP = {
        'à':'a','á':'a','ạ':'a','ả':'a','ã':'a','â':'a','ầ':'a','ấ':'a','ậ':'a','ẩ':'a','ẫ':'a','ă':'a','ằ':'a','ắ':'a','ặ':'a','ẳ':'a','ẵ':'a',
        'è':'e','é':'e','ẹ':'e','ẻ':'e','ẽ':'e','ê':'e','ề':'e','ế':'e','ệ':'e','ể':'e','ễ':'e',
        'ì':'i','í':'i','ị':'i','ỉ':'i','ĩ':'i',
        'ò':'o','ó':'o','ọ':'o','ỏ':'o','õ':'o','ô':'o','ồ':'o','ố':'o','ộ':'o','ổ':'o','ỗ':'o','ơ':'o','ờ':'o','ớ':'o','ợ':'o','ở':'o','ỡ':'o',
        'ù':'u','ú':'u','ụ':'u','ủ':'u','ũ':'u','ư':'u','ừ':'u','ứ':'u','ự':'u','ử':'u','ữ':'u',
        'ỳ':'y','ý':'y','ỵ':'y','ỷ':'y','ỹ':'y',
        'đ':'d'
    };

    function stripSingleChar(ch) {
        const lower = ch.toLowerCase();
        return VI_CHAR_MAP[lower] || lower;
    }

    function normalizeVi(str) {
        if (!str) return '';
        const nfc = String(str).normalize('NFC');
        let out = '';
        for (let i = 0; i < nfc.length; i++) {
            const code = nfc.charCodeAt(i);
            // Bỏ qua dấu tổ hợp nếu còn sót
            if (code >= 0x0300 && code <= 0x036F) continue;
            out += stripSingleChar(nfc[i]);
        }
        return out.replace(/\s+/g, ' ').trim();
    }

    function tokenize(str) {
        const norm = normalizeVi(str).replace(/[^a-z0-9]+/g, ' ').trim();
        return norm ? norm.split(/\s+/) : [];
    }

    function extractWordSpans(normStr) {
        const spans = [];
        const re = /[a-z0-9]+/g;
        let m;
        while ((m = re.exec(normStr)) !== null) {
            spans.push({ word: m[0], start: m.index, end: m.index + m[0].length });
        }
        return spans;
    }

    /**
     * Khoảng cách Damerau-Levenshtein (chịu lỗi thiếu chữ, thừa chữ, sai 1-2 ký tự, đảo 2 ký tự liền kề).
     */
    function damerauLevenshtein(a, b) {
        const alen = a.length;
        const blen = b.length;
        if (alen === 0) return blen;
        if (blen === 0) return alen;
        if (Math.abs(alen - blen) > 3) return 99;

        const d = Array.from({ length: alen + 1 }, () => new Array(blen + 1).fill(0));
        for (let i = 0; i <= alen; i++) d[i][0] = i;
        for (let j = 0; j <= blen; j++) d[0][j] = j;

        for (let i = 1; i <= alen; i++) {
            for (let j = 1; j <= blen; j++) {
                const cost = a[i - 1] === b[j - 1] ? 0 : 1;
                let best = Math.min(
                    d[i - 1][j] + 1,
                    d[i][j - 1] + 1,
                    d[i - 1][j - 1] + cost
                );
                if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) {
                    best = Math.min(best, d[i - 2][j - 2] + cost);
                }
                d[i][j] = best;
            }
        }
        return d[alen][blen];
    }

    function maxAllowedDist(tokenLen) {
        if (tokenLen <= 2) return 0;
        if (tokenLen <= 5) return 1;
        return 2;
    }

    function fuzzyWordScore(qt, words, isPrimary) {
        const limit = maxAllowedDist(qt.length);
        if (limit === 0) return 0;

        let bestScore = 0;
        for (let i = 0; i < words.length; i++) {
            const w = words[i];
            if (w.length < 2) continue;

            // So khớp toàn từ
            const distFull = damerauLevenshtein(qt, w);
            if (distFull <= limit) {
                const s = (isPrimary ? 72 : 52) - distFull * 14;
                if (s > bestScore) bestScore = s;
            }

            // So khớp tiền tố đang gõ dở có lỗi (vd: "paracetm" -> "paracetamol")
            if (qt.length >= 4 && w.length > qt.length) {
                const prefixSlice = w.slice(0, Math.min(w.length, qt.length + 1));
                const distPref = damerauLevenshtein(qt, prefixSlice);
                if (distPref <= 1) {
                    const s = (isPrimary ? 68 : 48) - distPref * 12;
                    if (s > bestScore) bestScore = s;
                }
            }
        }
        return bestScore;
    }

    function compactSubsequenceScore(compactQ, pWords, pNorm) {
        if (compactQ.length < 2) return 0;

        // 1. Khớp chữ cái đầu các từ (vd: "kds" -> "Khí dung Salbutamol")
        const initials = pWords.map(w => w[0]).join('');
        if (initials.includes(compactQ)) {
            return initials.startsWith(compactQ) ? 320 : 260;
        }

        // 2. Khớp chuỗi con theo thứ tự (yêu cầu >= 3 ký tự và nằm gọn)
        if (compactQ.length >= 3) {
            let qi = 0;
            let firstIdx = -1;
            let lastIdx = -1;
            for (let pi = 0; pi < pNorm.length && qi < compactQ.length; pi++) {
                if (pNorm[pi] === compactQ[qi]) {
                    if (firstIdx === -1) firstIdx = pi;
                    lastIdx = pi;
                    qi++;
                }
            }
            if (qi === compactQ.length) {
                const span = lastIdx - firstIdx + 1;
                if (span <= compactQ.length * 3 + 4) {
                    return Math.max(120, 240 - (span - compactQ.length) * 6);
                }
            }
        }
        return 0;
    }

    /**
     * Tính điểm tương đối cho một mục.
     * @param {string} query Từ khóa bác sĩ đang gõ
     * @param {string} primaryText Tên chính (tên dịch vụ, vật tư, thuốc, tên bé)
     * @param {string} secondaryText Trường phụ (hoạt chất, phòng, dạng bào chế, SĐT/người giám hộ)
     * @returns {{ score: number, isApproximate: boolean }}
     */
    function scoreItem(query, primaryText, secondaryText) {
        const rawQ = String(query || '').trim();
        if (!rawQ) return { score: 1, isApproximate: false };

        const qNorm = normalizeVi(rawQ);
        const pNorm = normalizeVi(primaryText || '');
        const sNorm = normalizeVi(secondaryText || '');
        if (!qNorm) return { score: 1, isApproximate: false };

        const pWords = tokenize(primaryText || '');
        const sWords = tokenize(secondaryText || '');
        const qTokens = tokenize(rawQ);

        // Tầng 1: Khớp trực tiếp liền mạch (ưu tiên cao nhất)
        if (pNorm.startsWith(qNorm)) {
            return { score: 1200 - Math.min(200, pNorm.length), isApproximate: false };
        }
        const pWordHit = pWords.some(w => w.startsWith(qNorm));
        if (pWordHit) {
            return { score: 1050 - Math.min(150, pNorm.length), isApproximate: false };
        }
        const pIdx = pNorm.indexOf(qNorm);
        if (pIdx !== -1) {
            return { score: 940 - Math.min(100, pIdx), isApproximate: false };
        }
        if (sNorm.includes(qNorm)) {
            return { score: 820, isApproximate: false };
        }

        // Tầng 2 & 3: Khớp theo từng từ rời (không cần đúng thứ tự) + chịu lỗi chính tả
        if (qTokens.length > 0) {
            let totalTokenScore = 0;
            let matchedCount = 0;
            let usedFuzzy = false;

            for (let i = 0; i < qTokens.length; i++) {
                const qt = qTokens[i];
                let tokenScore = 0;

                if (pWords.includes(qt)) {
                    tokenScore = 160;
                } else if (pWords.some(w => w.startsWith(qt))) {
                    tokenScore = 135;
                } else if (pNorm.includes(qt)) {
                    tokenScore = 110;
                } else if (sWords.includes(qt) || sWords.some(w => w.startsWith(qt))) {
                    tokenScore = 95;
                } else if (sNorm.includes(qt)) {
                    tokenScore = 80;
                } else {
                    const fPrimary = fuzzyWordScore(qt, pWords, true);
                    const fSecondary = fuzzyWordScore(qt, sWords, false);
                    const fBest = Math.max(fPrimary, fSecondary);
                    if (fBest > 0) {
                        tokenScore = fBest;
                        usedFuzzy = true;
                    }
                }

                if (tokenScore > 0) {
                    matchedCount++;
                    totalTokenScore += tokenScore;
                }
            }

            // Đủ toàn bộ từ khóa (hoặc >= 2/3 từ khóa khi gõ cụm dài >= 3 từ)
            const minRequired = qTokens.length >= 3 ? qTokens.length - 1 : qTokens.length;
            if (matchedCount >= minRequired && matchedCount > 0) {
                const completenessBonus = matchedCount === qTokens.length ? 220 : 0;
                return {
                    score: totalTokenScore + completenessBonus,
                    isApproximate: usedFuzzy || matchedCount < qTokens.length
                };
            }
        }

        // Tầng 4: Khớp viết tắt / chuỗi ký tự gọn (vd: "kds", "hp250")
        const compactQ = qNorm.replace(/[^a-z0-9]/g, '');
        const subScore = compactSubsequenceScore(compactQ, pWords, pNorm);
        if (subScore > 0) {
            return { score: subScore, isApproximate: true };
        }

        return { score: 0, isApproximate: false };
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * Tô sáng phần văn bản khớp với từ khóa (bảo toàn nguyên vẹn dấu tiếng Việt gốc).
     */
    function highlightHtml(originalText, query) {
        const text = String(originalText || '').normalize('NFC');
        const rawQ = String(query || '').trim();
        if (!text || !rawQ) return escapeHtml(text);

        let normChars = [];
        for (let i = 0; i < text.length; i++) {
            const code = text.charCodeAt(i);
            normChars.push((code >= 0x0300 && code <= 0x036F) ? '' : stripSingleChar(text[i]));
        }
        const normFull = normChars.join('');
        const qNorm = normalizeVi(rawQ);
        if (!qNorm) return escapeHtml(text);

        const intervals = [];

        // Thử tìm cụm liền mạch trước
        const exactIdx = normFull.indexOf(qNorm);
        if (exactIdx !== -1) {
            intervals.push([exactIdx, exactIdx + qNorm.length]);
        } else {
            const qTokens = tokenize(rawQ);
            const wordSpans = extractWordSpans(normFull);

            for (let i = 0; i < qTokens.length; i++) {
                const qt = qTokens[i];
                if (!qt) continue;
                let foundIdx = normFull.indexOf(qt);
                if (foundIdx !== -1) {
                    intervals.push([foundIdx, foundIdx + qt.length]);
                } else if (qt.length >= 3) {
                    // Tìm từ gần đúng nhất để tô sáng
                    let bestSpan = null;
                    let bestDist = 99;
                    const limit = maxAllowedDist(qt.length);
                    for (let j = 0; j < wordSpans.length; j++) {
                        const ws = wordSpans[j];
                        const d1 = damerauLevenshtein(qt, ws.word);
                        if (d1 <= limit && d1 < bestDist) {
                            bestDist = d1;
                            bestSpan = ws;
                        } else if (qt.length >= 4 && ws.word.length > qt.length) {
                            const d2 = damerauLevenshtein(qt, ws.word.slice(0, qt.length + 1));
                            if (d2 <= 1 && d2 < bestDist) {
                                bestDist = d2;
                                bestSpan = ws;
                            }
                        }
                    }
                    if (bestSpan) {
                        intervals.push([bestSpan.start, Math.min(bestSpan.end, bestSpan.start + qt.length + 1)]);
                    }
                }
            }
        }

        if (intervals.length === 0) return escapeHtml(text);

        // Gộp các khoảng trùng nhau
        intervals.sort((a, b) => a[0] - b[0]);
        const merged = [intervals[0].slice()];
        for (let i = 1; i < intervals.length; i++) {
            const prev = merged[merged.length - 1];
            const curr = intervals[i];
            if (curr[0] <= prev[1]) {
                prev[1] = Math.max(prev[1], curr[1]);
            } else {
                merged.push(curr.slice());
            }
        }

        let html = '';
        let cursor = 0;
        for (let i = 0; i < merged.length; i++) {
            const [start, end] = merged[i];
            if (start > cursor) {
                html += escapeHtml(text.slice(cursor, start));
            }
            html += '<mark class="doc-match-hl">' + escapeHtml(text.slice(start, end)) + '</mark>';
            cursor = end;
        }
        if (cursor < text.length) {
            html += escapeHtml(text.slice(cursor));
        }
        return html;
    }

    /**
     * Sắp xếp lại các phần tử DOM theo điểm khớp giảm dần (hoặc khôi phục thứ tự gốc).
     */
    function sortContainerItems(container, items, scoreMap) {
        if (!container || !items || items.length === 0) return;
        const arr = Array.from(items);
        arr.sort((a, b) => {
            const sa = scoreMap ? (scoreMap.get(a) || 0) : 0;
            const sb = scoreMap ? (scoreMap.get(b) || 0) : 0;
            if (sb !== sa) return sb - sa;
            const ia = parseInt(a.getAttribute('data-orig-index') || '0', 10);
            const ib = parseInt(b.getAttribute('data-orig-index') || '0', 10);
            return ia - ib;
        });
        arr.forEach(el => container.appendChild(el));
    }

    global.KidCareSearch = {
        normalizeVi: normalizeVi,
        tokenize: tokenize,
        scoreItem: scoreItem,
        highlightHtml: highlightHtml,
        sortContainerItems: sortContainerItems,
        escapeHtml: escapeHtml
    };

    /**
     * Trợ giúp bảng Admin: Tìm kiếm tức thời có dấu/không dấu + tô sáng + nút Xóa + Phân trang phía client.
     */
    global.KidCareTableTools = {
        init: function (opts) {
            const rows = Array.from(opts.rows || []);
            rows.forEach((r, idx) => {
                if (!r.hasAttribute('data-orig-index')) {
                    r.setAttribute('data-orig-index', String(idx));
                }
            });

            const tbody = opts.tbody || (rows[0] ? rows[0].parentElement : null);
            const searchInput = opts.searchInput || null;
            const clearBtn = opts.clearBtn || null;
            const emptyRow = opts.emptyRow || null;
            const emptyKeywordEl = opts.emptyKeywordEl || null;
            const nameSelector = opts.nameSelector || null;
            const matchFilter = typeof opts.matchFilter === 'function' ? opts.matchFilter : (() => true);
            const getPrimary = typeof opts.getPrimary === 'function'
                ? opts.getPrimary
                : (r => r.dataset.origName || r.dataset.search || r.textContent || '');
            const getSecondary = typeof opts.getSecondary === 'function'
                ? opts.getSecondary
                : (r => r.dataset.secondary || r.dataset.search || '');

            const pagCfg = opts.pagination || null;
            let pageSize = pagCfg ? (parseInt(pagCfg.pageSize, 10) || 10) : 0;
            let currentPage = 1;
            let didAutoFocusHighlight = false;

            function scoreRow(row, rawQ) {
                const pText = getPrimary(row);
                const sText = getSecondary(row);
                if (!rawQ) return { score: 1, isApproximate: false };
                if (global.KidCareSearch) {
                    return global.KidCareSearch.scoreItem(rawQ, pText, sText);
                }
                const qLow = rawQ.toLowerCase();
                const hit = (pText + ' ' + sText).toLowerCase().includes(qLow);
                return { score: hit ? 100 : 0, isApproximate: false };
            }

            function renderPagination(totalMatched) {
                if (!pagCfg || !pagCfg.container) return;
                const box = pagCfg.container;
                const itemLabel = pagCfg.itemLabel || 'mục';
                if (totalMatched === 0) {
                    box.innerHTML = '';
                    box.classList.add('d-none');
                    return;
                }
                box.classList.remove('d-none');

                const effectiveSize = pageSize > 0 ? pageSize : totalMatched;
                const totalPages = Math.max(1, Math.ceil(totalMatched / effectiveSize));
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                const startNum = (currentPage - 1) * effectiveSize + 1;
                const endNum = Math.min(totalMatched, currentPage * effectiveSize);
                const sizeOptions = pagCfg.pageSizeOptions || [10, 20, 50];

                let sizeHtml = '<select class="form-select form-select-sm doc-input kc-page-size" style="width:auto; min-width:86px; font-size:0.78rem; padding:4px 26px 4px 10px;">';
                sizeOptions.forEach(sz => {
                    sizeHtml += `<option value="${sz}" ${pageSize === sz ? 'selected' : ''}>${sz} / trang</option>`;
                });
                sizeHtml += `<option value="0" ${pageSize === 0 ? 'selected' : ''}>Tất cả</option></select>`;

                // Tính danh sách nút trang có rút gọn ...
                const pageNums = [];
                if (totalPages <= 7) {
                    for (let p = 1; p <= totalPages; p++) pageNums.push(p);
                } else {
                    pageNums.push(1);
                    if (currentPage > 3) pageNums.push('...');
                    const s = Math.max(2, currentPage - 1);
                    const e = Math.min(totalPages - 1, currentPage + 1);
                    for (let p = s; p <= e; p++) pageNums.push(p);
                    if (currentPage < totalPages - 2) pageNums.push('...');
                    pageNums.push(totalPages);
                }

                let navHtml = '';
                if (totalPages > 1) {
                    navHtml += `<div class="btn-group btn-group-sm" role="group">`;
                    navHtml += `<button type="button" class="btn btn-outline-secondary kc-page-btn" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>&laquo; Trước</button>`;
                    pageNums.forEach(p => {
                        if (p === '...') {
                            navHtml += `<button type="button" class="btn btn-outline-secondary disabled">...</button>`;
                        } else {
                            const activeCls = p === currentPage ? 'btn-teal text-white border-teal fw-semibold' : 'btn-outline-secondary';
                            navHtml += `<button type="button" class="btn ${activeCls} kc-page-btn" data-page="${p}">${p}</button>`;
                        }
                    });
                    navHtml += `<button type="button" class="btn btn-outline-secondary kc-page-btn" data-page="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>Sau &raquo;</button>`;
                    navHtml += `</div>`;
                }

                box.innerHTML = `
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                        <div class="d-flex align-items-center gap-2 text-secondary num-tabular" style="font-size:0.8125rem;">
                            <span>Hiển thị <strong class="text-dark">${startNum}–${endNum}</strong> / <strong class="text-dark">${totalMatched}</strong> ${escapeHtml(itemLabel)}</span>
                            ${sizeHtml}
                        </div>
                        <div>${navHtml}</div>
                    </div>`;

                const sizeSel = box.querySelector('.kc-page-size');
                if (sizeSel) {
                    sizeSel.addEventListener('change', function () {
                        pageSize = parseInt(this.value, 10) || 0;
                        currentPage = 1;
                        apply(false);
                    });
                }
                box.querySelectorAll('.kc-page-btn').forEach(btn => {
                    btn.addEventListener('click', function () {
                        if (this.disabled) return;
                        const nextP = parseInt(this.dataset.page, 10);
                        if (!isNaN(nextP)) {
                            currentPage = nextP;
                            apply(false);
                        }
                    });
                });
            }

            function apply(resetPage) {
                if (resetPage) currentPage = 1;
                const rawQ = searchInput ? searchInput.value.trim() : '';
                const hasQ = rawQ.length > 0;

                if (clearBtn) {
                    clearBtn.classList.toggle('d-none', !hasQ);
                }

                const matchedRows = [];
                const scoreMap = new Map();

                rows.forEach(row => {
                    const okFilter = matchFilter(row);
                    const res = hasQ ? scoreRow(row, rawQ) : { score: 1, isApproximate: false };
                    const okText = res.score > 0;

                    if (nameSelector) {
                        const nameEl = row.querySelector(nameSelector);
                        const origLabel = getPrimary(row);
                        if (nameEl) {
                            if (hasQ && okFilter && okText && global.KidCareSearch) {
                                nameEl.innerHTML = global.KidCareSearch.highlightHtml(origLabel, rawQ) +
                                    (res.isApproximate ? '<span class="doc-fuzzy-hint">Gần đúng</span>' : '');
                            } else {
                                nameEl.textContent = origLabel;
                            }
                        }
                    }

                    if (okFilter && okText) {
                        matchedRows.push(row);
                        scoreMap.set(row, hasQ ? res.score : 0);
                    } else {
                        scoreMap.set(row, -1);
                    }
                });

                if (tbody && global.KidCareSearch) {
                    global.KidCareSearch.sortContainerItems(tbody, rows, scoreMap);
                    if (emptyRow) tbody.appendChild(emptyRow);
                }

                if (hasQ) {
                    matchedRows.sort((a, b) => (scoreMap.get(b) || 0) - (scoreMap.get(a) || 0));
                }

                if (pagCfg && !didAutoFocusHighlight) {
                    didAutoFocusHighlight = true;
                    const hlSel = pagCfg.highlightSelector || '.adm-highlight-row';
                    const hlIdx = matchedRows.findIndex(r => r.matches(hlSel));
                    if (hlIdx !== -1 && pageSize > 0) {
                        currentPage = Math.floor(hlIdx / pageSize) + 1;
                    }
                }

                const effectiveSize = (pagCfg && pageSize > 0) ? pageSize : Math.max(1, matchedRows.length);
                const totalPages = pagCfg ? Math.max(1, Math.ceil(matchedRows.length / effectiveSize)) : 1;
                if (currentPage > totalPages) currentPage = totalPages;
                const startIdx = pagCfg ? (currentPage - 1) * effectiveSize : 0;
                const endIdx = pagCfg ? startIdx + effectiveSize : matchedRows.length;

                const visibleSet = new Set(matchedRows.slice(startIdx, endIdx));
                rows.forEach(row => {
                    row.style.display = visibleSet.has(row) ? '' : 'none';
                });

                if (emptyRow) {
                    if (matchedRows.length === 0) {
                        emptyRow.classList.remove('d-none');
                        if (emptyKeywordEl) {
                            emptyKeywordEl.textContent = hasQ ? ('phù hợp với "' + rawQ + '"') : 'nào';
                        }
                    } else {
                        emptyRow.classList.add('d-none');
                    }
                }

                renderPagination(matchedRows.length);
            }

            if (searchInput) {
                const triggerSearch = () => apply(true);
                searchInput.addEventListener('input', triggerSearch);
                searchInput.addEventListener('compositionend', triggerSearch);
                searchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.code === 'Enter') {
                        e.preventDefault();
                        e.stopPropagation();
                    } else if (e.key === 'Escape') {
                        searchInput.value = '';
                        apply(true);
                    }
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    if (searchInput) {
                        searchInput.value = '';
                        searchInput.focus();
                    }
                    apply(true);
                });
            }

            apply(false);

            return {
                apply: function (resetPage = true) { apply(resetPage); }
            };
        }
    };
})(window);
