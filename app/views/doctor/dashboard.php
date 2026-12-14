<div class="space-y-4">
    <?php if (!empty($msg)): ?>
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>
                <?= match ($msg) {
                    'finished' => 'Đã hoàn tất ca khám và chuyển hóa đơn, đơn thuốc sang quầy Thu ngân — Dược.',
                    'room_updated' => 'Đã cập nhật kết quả Cận lâm sàng về buồng khám.',
                    'room_released' => 'Đã giải phóng buồng khám — Bác sĩ sẵn sàng đón ca tiếp theo.',
                    'cancelled_turn' => 'Ca khám này đã bị hủy lượt tại quầy Tiếp nhận.',
                    'cls_exam_done' => 'Đã kết thúc khám CLS và trả Chẩn đoán + Ghi chú về bác sĩ chỉ định.',
                    'case_transferred' => 'Đã chuyển bệnh nhi sang bác sĩ khác. Tiền khám được tính cho bác sĩ tiếp nhận.',
                    'reset' => 'Đã khôi phục dữ liệu.',
                    default => 'Cập nhật trạng thái thành công.',
                } ?>
            </span>
        </div>
    <?php endif; ?>

    <?php if (!empty($err)): ?>
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span>
                <?= match ($err) {
                    'cls_assignment_missing' => 'Phiếu CLS không còn tồn tại hoặc không được giao cho bạn (bác sĩ chỉ định có thể đã hủy phiếu).',
                    'cls_already_done' => 'Phiếu CLS này đã được trả kết quả trước đó.',
                    'emr_locked' => 'Bệnh án của bé đã hoàn tất và khóa, không thể cập nhật thêm.',
                    'case_cancelled' => 'Ca khám này đã bị hủy lượt tại quầy Tiếp nhận.',
                    default => 'Thao tác chưa thực hiện được, vui lòng thử lại.',
                } ?>
            </span>
        </div>
    <?php endif; ?>

    <?php
        $querySuffix = (!empty($doctorFilter) ? '&doctor=' . urlencode($doctorFilter) : '')
            . (!empty($roomFilter) ? '&room=' . urlencode($roomFilter) : '')
            . (!empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '');
        $perPageVal = max(1, (int)($perPage ?? 8));
        $totalFilteredVal = (int)($totalFiltered ?? count($appointments));
        $totalPagesVal = max(1, (int)($totalPages ?? ceil($totalFilteredVal / $perPageVal)));
        $currentPageVal = max(1, min($totalPagesVal, (int)($currentPage ?? 1)));
        $displayAppointments = count($appointments) > $perPageVal
            ? array_slice($appointments, ($currentPageVal - 1) * $perPageVal, $perPageVal)
            : $appointments;
        $startItem = $totalFilteredVal > 0 ? (($currentPageVal - 1) * $perPageVal + 1) : 0;
        $endItem = $totalFilteredVal > 0 ? min($totalFilteredVal, $startItem + count($displayAppointments) - 1) : 0;
        $clsQueueCount = count(ClinicService::getExternalClsQueue());
    ?>

    <!-- Compact Top Bar + Tabs + Search/Filters -->
    <div class="bg-white rounded-3xl p-4 border border-dominant-border shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-dominant-border">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-secondary-light text-secondary flex items-center justify-center shrink-0">
                    <i data-lucide="stethoscope" class="w-4 h-4"></i>
                </div>
                <div>
                    <div class="text-xs font-bold text-slate-900 flex flex-wrap items-center gap-2">
                        <span><?= htmlspecialchars($currentDoctor['name'] ?? 'Bác sĩ trực') ?></span>
                        <?php if (!empty($currentDoctor['current_room'])): ?>
                            <span class="px-2 py-0.5 rounded-full bg-teal-50 text-accent-teal border border-teal-200 text-[10px] font-bold">
                                Buồng <?= htmlspecialchars($currentDoctor['current_room']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-[11px] text-slate-500">Danh sách ca khám trong ngày</div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="index.php?page=doctor&action=releaseRoom"
                   <?= ClinicService::permLockAttr('doc_queue', 'Giải phóng buồng khám') ?>
                   class="px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 text-emerald-700 text-xs font-bold hover:bg-emerald-100 transition flex items-center gap-1.5">
                    <i data-lucide="door-open" class="w-3.5 h-3.5"></i> Giải phóng buồng
                </a>
                <a href="index.php?page=doctor&action=clsQueue"
                   <?= ClinicService::permLockAttr('doc_cls_execute', 'Phòng CLS — Thực hiện & trả kết quả') ?>
                   class="px-3 py-1.5 rounded-xl border border-teal-200 bg-teal-50/70 text-accent-teal text-xs font-bold hover:bg-teal-100 transition flex items-center gap-1.5">
                    <i data-lucide="microscope" class="w-3.5 h-3.5"></i> Phòng CLS (<?= $clsQueueCount ?> chờ)
                </a>
            </div>
        </div>

        <!-- Hàng 2: Tabs trạng thái (1 dòng, cuộn ngang khi hẹp) -->
        <div class="flex items-center gap-1 overflow-x-auto pb-0.5 -mx-1 px-1">
            <?php
            $docTabs = [
                ['key' => 'waiting', 'label' => 'Chờ khám / Chờ CLS', 'count' => (int)$waitingCount, 'active' => 'bg-secondary text-white shadow-sm', 'hover' => 'hover:bg-secondary-light'],
                ['key' => 'completed', 'label' => 'Đã hoàn tất', 'count' => (int)$completedCount, 'active' => 'bg-emerald-600 text-white shadow-sm', 'hover' => 'hover:bg-emerald-50'],
                ['key' => 'cancelled', 'label' => 'Đã hủy lượt', 'count' => (int)($cancelledCount ?? 0), 'active' => 'bg-rose-600 text-white shadow-sm', 'hover' => 'hover:bg-rose-50'],
                ['key' => 'cls', 'label' => 'Khám CLS', 'count' => (int)($clsAssignmentCount ?? 0), 'active' => 'bg-indigo-600 text-white shadow-sm', 'hover' => 'hover:bg-indigo-50', 'title' => 'Dịch vụ CLS mà bác sĩ khác nhờ bạn trực tiếp khám cho bé'],
                ['key' => 'all', 'label' => 'Tất cả hôm nay', 'count' => (int)$totalCount, 'active' => 'bg-accent text-white shadow-sm', 'hover' => 'hover:bg-orange-50'],
            ];
            foreach ($docTabs as $t):
                $isOn = $currentTab === $t['key'];
            ?>
                <a href="index.php?page=doctor&action=dashboard&tab=<?= $t['key'] . $querySuffix ?>"
                   <?= !empty($t['title']) ? 'title="' . htmlspecialchars($t['title']) . '"' : '' ?>
                   class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap flex items-center gap-1.5 <?= $isOn ? $t['active'] : 'bg-dominant-bg text-slate-600 ' . $t['hover'] ?>">
                    <?= $t['label'] ?>
                    <span class="px-1.5 py-px rounded-md text-[10px] font-extrabold <?= $isOn ? 'bg-white/25' : 'bg-white text-slate-500 border border-dominant-border' ?>"><?= $t['count'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Hàng 3: Bộ lọc tìm kiếm -->
        <form method="GET" action="index.php" class="flex items-center gap-2 pt-2.5 border-t border-dominant-border">
            <input type="hidden" name="page" value="doctor">
            <input type="hidden" name="action" value="dashboard">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($currentTab) ?>">

            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($searchQuery ?? '') ?>"
                       placeholder="Tìm tên bé, phụ huynh, SĐT..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl border border-dominant-border text-xs font-medium bg-white focus:outline-none focus:border-secondary">
            </div>

            <select name="room" onchange="this.form.submit()" class="shrink-0 w-44 px-3 py-2 rounded-xl border border-dominant-border text-xs font-semibold bg-white focus:outline-none focus:border-secondary">
                <option value="">Tất cả Buồng</option>
                <?php foreach (($rooms ?? []) as $rm): ?>
                    <option value="<?= htmlspecialchars($rm['code']) ?>" <?= ($roomFilter ?? '') === $rm['code'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($rm['code']) ?> · <?= htmlspecialchars($rm['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="shrink-0 px-4 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold transition cursor-pointer">
                Lọc
            </button>
            <?php if (!empty($searchQuery) || !empty($roomFilter)): ?>
                <a href="index.php?page=doctor&action=dashboard&tab=<?= urlencode($currentTab) ?>"
                   class="shrink-0 px-3 py-2 rounded-xl border border-dominant-border text-xs font-semibold text-slate-600 hover:bg-dominant-bg transition">
                    Xóa lọc
                </a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($currentTab === 'cls'): ?>
        <!-- Danh sách dịch vụ CLS được bác sĩ khác nhờ khám -->
        <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-indigo-50/60 border-b border-indigo-100 flex flex-wrap items-center gap-2 text-xs">
                <i data-lucide="microscope" class="w-4 h-4 text-indigo-600"></i>
                <span class="font-bold text-indigo-800">Dịch vụ CLS bác sĩ khác nhờ bạn khám</span>
                <span class="text-indigo-700/70">Chỉ cần ghi Chẩn đoán &amp; Ghi chú rồi kết thúc — tiền dịch vụ vẫn tính cho bác sĩ chỉ định.</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-dominant-bg text-slate-600 text-[11px] uppercase border-b border-dominant-border">
                        <tr>
                            <th class="px-3.5 py-2.5 text-left">Bệnh nhi</th>
                            <th class="px-3.5 py-2.5 text-left">Dịch vụ CLS cần thực hiện</th>
                            <th class="px-3.5 py-2.5 text-left">Bác sĩ chỉ định</th>
                            <th class="px-3.5 py-2.5 text-left whitespace-nowrap">Trạng thái</th>
                            <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dominant-border">
                        <?php if (empty($clsAssignments)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Hiện không có dịch vụ CLS nào được bác sĩ khác nhờ bạn thực hiện.
                                </td>
                            </tr>
                        <?php else: foreach ($clsAssignments as $as):
                            $asDone = !empty($as['is_done']);
                            $asAllergy = trim((string)($as['allergy'] ?? ''));
                            $hasAsAllergy = $asAllergy !== '' && !in_array(mb_strtolower($asAllergy, 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', 'không có'], true);
                        ?>
                            <tr class="hover:bg-dominant-bg/40 transition">
                                <td class="px-3.5 py-2.5 align-top min-w-[170px] max-w-[200px]">
                                    <div class="font-bold text-slate-900 text-xs truncate" title="<?= htmlspecialchars($as['patient_name']) ?>"><?= htmlspecialchars($as['patient_name']) ?></div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        <?= htmlspecialchars($as['gender']) ?> · <?= htmlspecialchars($as['age_text']) ?> · <?= htmlspecialchars($as['weight']) ?> kg
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate" title="PH: <?= htmlspecialchars($as['parent_name']) ?>">PH: <?= htmlspecialchars($as['parent_name']) ?></div>
                                    <?php if ($hasAsAllergy): ?>
                                        <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold max-w-full">
                                            <i data-lucide="alert-triangle" class="w-3 h-3 shrink-0"></i> <span class="truncate" title="<?= htmlspecialchars($asAllergy) ?>">Dị ứng: <?= htmlspecialchars($asAllergy) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3.5 py-2.5 align-top max-w-[280px]">
                                    <div class="font-bold text-slate-800 truncate" title="<?= htmlspecialchars($as['service_name']) ?>"><?= htmlspecialchars($as['service_name']) ?></div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        <?= htmlspecialchars($as['service_category']) ?> · Buồng: <?= htmlspecialchars($as['room']) ?>
                                    </div>
                                    <?php if ($as['symptoms'] !== ''): ?>
                                        <div class="text-[11px] text-slate-600 mt-1 truncate" title="<?= htmlspecialchars($as['symptoms']) ?>">
                                            Triệu chứng: <?= htmlspecialchars($as['symptoms']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3.5 py-2.5 align-top whitespace-nowrap">
                                    <div class="font-semibold text-slate-800"><?= htmlspecialchars($as['ordering_doctor']) ?></div>
                                    <div class="text-[11px] text-slate-500"><?= htmlspecialchars($as['ordering_room']) ?></div>
                                </td>
                                <td class="px-3.5 py-2.5 align-top whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold border <?= $asDone ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-indigo-100 text-indigo-700 border-indigo-200' ?>">
                                        <?= $asDone ? 'Đã khám xong' : 'Chờ bạn khám' ?>
                                    </span>
                                </td>
                                <td class="px-3.5 py-2.5 align-top text-right whitespace-nowrap">
                                    <a href="index.php?page=doctor&action=clsExam&order_id=<?= (int)$as['order_id'] ?>"
                                       <?= ClinicService::permLockAttr('doc_cls_execute', 'Thực hiện khám CLS') ?>
                                       class="px-3 py-1.5 rounded-xl <?= $asDone ? 'bg-dominant-bg text-slate-600 border border-dominant-border hover:bg-slate-100' : 'bg-indigo-600 hover:bg-indigo-700 text-white' ?> text-[11px] font-bold transition inline-flex items-center gap-1">
                                        <i data-lucide="<?= $asDone ? 'file-text' : 'stethoscope' ?>" class="w-3 h-3"></i> <?= $asDone ? 'Xem lại' : 'Khám' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
    <!-- Compact Table List (8 ca / 1 trang) -->
    <div class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-dominant-bg text-slate-600 text-[11px] uppercase border-b border-dominant-border">
                    <tr>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">STT / Giờ</th>
                        <th class="px-3.5 py-2.5 text-left">Bệnh nhi &amp; Phụ huynh</th>
                        <th class="px-3.5 py-2.5 text-left">Sinh hiệu &amp; Triệu chứng</th>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">Trạng thái</th>
                        <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dominant-border">
                    <?php if (empty($displayAppointments)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Không có ca khám nào trong danh mục này.
                            </td>
                        </tr>
                    <?php else: foreach ($displayAppointments as $app):
                        $st = $app['status'] ?? 'waiting';
                        $isBusyElsewhere = !empty($app['busy_elsewhere']);
                        $isCancelled = ($st === 'cancelled_turn') || (array_key_exists('can_start', $app) && !$app['can_start']);
                        $hasAllergy = !in_array(mb_strtolower(trim((string)($app['allergy'] ?? '')), 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', ''], true);
                        $badgeCls = $isBusyElsewhere ? 'bg-slate-100 text-slate-500 border-slate-300' : match ($st) {
                            'waiting_results' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'ready_results' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            'in_progress' => 'bg-orange-100 text-accent border-orange-200',
                            'completed' => 'bg-slate-100 text-slate-600 border-slate-200',
                            'cancelled_turn' => 'bg-rose-100 text-rose-700 border-rose-200',
                            default => 'bg-sky-100 text-secondary border-sky-200',
                        };
                        $symText = trim((string)($app['clinical_symptoms'] ?? $app['reason'] ?? ''));
                    ?>
                        <tr class="transition <?= $isCancelled ? 'bg-rose-50/30 hover:bg-rose-50/50' : 'hover:bg-dominant-bg/40' ?>">
                            <!-- STT & Giờ -->
                            <td class="px-3.5 py-2.5 align-top whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-lg <?= $isCancelled ? 'bg-rose-500' : 'bg-secondary' ?> text-white font-display font-bold text-[11px]">
                                        #<?= htmlspecialchars($app['stt']) ?>
                                    </span>
                                    <?php if (!empty($app['time'])): ?>
                                        <span class="font-bold text-slate-700"><?= htmlspecialchars($app['time']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($app['visit_group'])): ?>
                                    <div class="mt-1 inline-block px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                        Nhóm BS · <?= htmlspecialchars($app['visit_group']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Bệnh nhi & Phụ huynh -->
                            <td class="px-3.5 py-2.5 align-top min-w-[180px] max-w-[220px]">
                                <div class="font-bold text-slate-900 text-xs flex flex-wrap items-center gap-1.5">
                                    <span class="truncate max-w-[140px]" title="<?= htmlspecialchars($app['patient_name']) ?>"><?= htmlspecialchars($app['patient_name']) ?></span>
                                    <span class="text-[11px] font-normal text-slate-500 shrink-0">(<?= htmlspecialchars($app['gender']) ?> · <?= htmlspecialchars($app['age_text']) ?>)</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 truncate" title="PH: <?= htmlspecialchars($app['parent_name'] ?? '') ?> · <?= htmlspecialchars($app['phone']) ?>">
                                    PH: <?= htmlspecialchars($app['parent_name'] ?? '') ?> · <?= htmlspecialchars($app['phone']) ?>
                                </div>
                                <?php if ($hasAllergy): ?>
                                    <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold max-w-full">
                                        <i data-lucide="alert-triangle" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate" title="<?= htmlspecialchars($app['allergy']) ?>">Dị ứng: <?= htmlspecialchars($app['allergy']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Sinh hiệu & Triệu chứng / Ghi chú / DV -->
                            <td class="px-3.5 py-2.5 align-top max-w-[300px]">
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span class="px-1.5 py-0.5 rounded bg-dominant-bg border border-dominant-border font-semibold text-slate-700 whitespace-nowrap">
                                        <?= htmlspecialchars($app['weight']) ?> kg · <?= htmlspecialchars($app['temp']) ?>°C
                                    </span>
                                    <span class="text-slate-800 font-medium truncate max-w-[210px]" title="<?= htmlspecialchars($symText) ?>">
                                        <?= htmlspecialchars($symText) ?>
                                    </span>
                                </div>
                                <?php if (!empty($app['customer_note']) || !empty($app['staff_note']) || !empty($app['doctor_note']) || !empty($app['ordered_services'])): ?>
                                    <div class="flex flex-wrap gap-1 mt-1 text-[10px]">
                                        <?php if (!empty($app['customer_note'])): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 truncate max-w-[140px]" title="<?= htmlspecialchars($app['customer_note']) ?>">
                                                PH: <?= htmlspecialchars($app['customer_note']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($app['staff_note'])): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 truncate max-w-[140px]" title="<?= htmlspecialchars($app['staff_note']) ?>">
                                                Quầy: <?= htmlspecialchars($app['staff_note']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($app['ordered_services'])): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-teal-50 text-accent-teal border border-teal-200 font-semibold">
                                                <?= count($app['ordered_services']) ?> DV/CLS
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Trạng thái -->
                            <td class="px-3.5 py-2.5 align-top whitespace-nowrap">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold border <?= $badgeCls ?>">
                                    <?= htmlspecialchars($app['status_text']) ?>
                                </span>
                            </td>

                            <!-- Thao tác -->
                            <td class="px-3.5 py-2.5 align-top text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <?php if ($isCancelled): ?>
                                        <button type="button" disabled
                                                title="Lượt khám này đã bị hủy tại quầy Tiếp nhận"
                                                class="px-2.5 py-1.5 rounded-xl bg-slate-200 text-slate-500 text-[11px] font-bold cursor-not-allowed inline-flex items-center gap-1">
                                            <i data-lucide="lock" class="w-3 h-3"></i> Đã khóa
                                        </button>
                                    <?php elseif ($isBusyElsewhere): ?>
                                        <button type="button" disabled
                                                title="Bệnh nhi đang được khám ở bác sĩ/phòng khác trong cùng nhóm, vui lòng chờ."
                                                class="px-2.5 py-1.5 rounded-xl bg-slate-200 text-slate-500 text-[11px] font-bold cursor-not-allowed inline-flex items-center gap-1">
                                            <i data-lucide="clock" class="w-3 h-3"></i> Đang khám nơi khác
                                        </button>
                                    <?php else:
                                        $startLabel = match ($st) {
                                            'completed' => 'Xem lại',
                                            'in_progress', 'ready_results', 'waiting_results' => 'Tiếp tục',
                                            default => 'Bắt đầu khám',
                                        };
                                        $startIcon = $st === 'completed' ? 'file-text' : 'play';
                                    ?>
                                        <a href="index.php?page=doctor&action=<?= htmlspecialchars($app['resume_action'] ?? 'patientInfo') ?>&patient_id=<?= (int)$app['patient_id'] ?>&emr_id=<?= (int)($app['emr_id'] ?? 0) ?>"
                                           <?= ClinicService::permLockAttr('doc_queue', 'Mở ca khám từ hàng chờ') ?>
                                           class="px-3 py-1.5 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-[11px] font-bold transition inline-flex items-center gap-1">
                                            <i data-lucide="<?= $startIcon ?>" class="w-3 h-3"></i> <?= $startLabel ?>
                                        </a>
                                        <?php if ($st === 'waiting_results'): ?>
                                            <a href="index.php?page=doctor&action=clsQueue"
                                               <?= ClinicService::permLockAttr('doc_cls_execute', 'Phòng CLS') ?>
                                               title="Mở Hàng đợi Phòng CLS"
                                               class="px-2 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="microscope" class="w-3 h-3"></i> CLS
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Phân trang 8 ca / 1 trang -->
        <div class="px-4 py-3 bg-dominant-bg/60 border-t border-dominant-border flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div class="font-semibold">
                Hiển thị <?= $startItem ?>–<?= $endItem ?> / <?= $totalFilteredVal ?> ca khám (Trang <?= $currentPageVal ?>/<?= $totalPagesVal ?> · <?= $perPageVal ?> ca/trang)
            </div>
            <?php if ($totalPagesVal > 1):
                $basePageUrl = 'index.php?page=doctor&action=dashboard&tab=' . urlencode($currentTab) . $querySuffix . '&p=';
            ?>
                <div class="flex flex-wrap items-center gap-1">
                    <?php if ($currentPageVal > 1): ?>
                        <a href="<?= $basePageUrl . ($currentPageVal - 1) ?>" class="px-2.5 py-1 rounded-lg bg-white border border-dominant-border hover:border-secondary font-bold transition">« Trước</a>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-400 border border-dominant-border font-bold cursor-not-allowed">« Trước</span>
                    <?php endif; ?>

                    <?php for ($pg = 1; $pg <= $totalPagesVal; $pg++): ?>
                        <a href="<?= $basePageUrl . $pg ?>"
                           class="w-7 h-7 rounded-lg flex items-center justify-center font-bold border transition <?= $pg === $currentPageVal ? 'bg-secondary text-white border-secondary shadow-sm' : 'bg-white text-slate-600 border-dominant-border hover:border-secondary' ?>">
                            <?= $pg ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($currentPageVal < $totalPagesVal): ?>
                        <a href="<?= $basePageUrl . ($currentPageVal + 1) ?>" class="px-2.5 py-1 rounded-lg bg-white border border-dominant-border hover:border-secondary font-bold transition">Sau »</a>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-400 border border-dominant-border font-bold cursor-not-allowed">Sau »</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
