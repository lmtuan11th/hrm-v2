(() => {
    'use strict';

    const page = '#pageAttendances';
    const search = '#formSearchAttendances';
    const gridSelector = '#gridAttendances';
    const searchOrg = '#attendanceFilterOrganization';
    const manual = '#formAttendance';
    const calculation = '#formAttendanceCalculation';
    const calculationOrg = '#calculateAttendanceOrganization';
    const calculationEmployee = '#calculateAttendanceEmployee';
    const dayTypes = { Workday: 'Ngày làm việc', Weekend: 'Ngày nghỉ', Holiday: 'Ngày lễ' };
    const selected = new Map();
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let grid;
    let ui;
    let filters = {};
    let currentPage = 0;
    let version = 0;
    let manualEmployee;
    let editingId = null;
    let openingRecord = false;
    let calculationPending = false;
    let previewReport = null;

    $(function () {
        api = JSON.parse($('#AttendancesConfig').text());
        permissions = api.permissions;
        initFilters();
        initGrid();
        initManual();
        initCalculation();
        FormSearch.bind(search, searchAttendances);
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        $(page).on('click', '[data-attendance-page]', function () {
            load(currentPage + Number(this.dataset.attendancePage));
        });
        $('#attendancePageSize, #attendanceOrder').on('change', () => load(0));
        $(gridSelector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'view' && permissions.view) openRecord('view', id, this);
            if (action === 'edit' && permissions.edit) openRecord('edit', id, this);
            if (action === 'delete' && permissions.delete) deleteAttendance(id, this);
        });
        searchAttendances();
        loadOrganizations();
    });

    function initFilters() {
        const searchEmployee = EmployeeLookup.init($(search).find('[data-employee-lookup]'), api.employeeLookup, 'attendances');
        const month = $('#attendanceFilterMonth');
        JqxCommon.initDate(month, { formatString: 'MM/yyyy' });
        month.find('input').attr('aria-labelledby', 'attendanceFilterMonth-label');
        JqxCommon.setDate(month, api.currentMonth + '-01');
        initTree(searchOrg);
        document.querySelector(search).addEventListener('reset', event => {
            // Keep the native reset and prevent jqxDateTimeInput from setting today's date afterwards.
            event.stopImmediatePropagation();
            searchEmployee.resetSearch();
            $(searchOrg + '-search').val('').trigger('input');
        }, true);
    }

    function initTree(selector) {
        TreeDropdownMulti.init(selector, {
            treeSelector: selector + '-tree',
            searchSelector: selector + '-search',
            clearSelector: selector + '-clear',
            checkAllSelector: selector + '-check-all',
            statusSelector: selector + '-status',
            expandSelector: selector + '-expand',
            collapseSelector: selector + '-collapse',
            treeHeight: 200,
            placeholder: 'Chọn đơn vị'
        });
    }

    async function loadOrganizations() {
        const controls = permissions.calculate ? [searchOrg, calculationOrg] : [searchOrg];
        controls.forEach(control => TreeDropdownMulti.setLoading(control, true));
        try {
            const { data } = await axios.get(api.options);
            if (!data?.success) throw new Error(data?.message || 'Không thể tải đơn vị.');
            controls.forEach(control => TreeDropdownMulti.setData(control, data.data.org_structures));
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể tải đơn vị.');
        } finally {
            controls.forEach(control => TreeDropdownMulti.setLoading(control, false));
        }
    }

    function initGrid() {
        const fields = [
            ['Mã bảng công', 'code', 120], ['Tháng', 'attendance_month', 94], ['Mã NV', 'employee_code', 96],
            ['Nhân viên', 'employee_name', 168], ['Đơn vị theo kỳ', 'org_structure_name', 180],
            ['Công chuẩn', 'std_work_day', 106], ['Công thực tế', 'real_work_day', 110],
            ['Công hưởng lương', 'paid_work_day', 150],
            ['Số ngày trực', 'duty_days', 110], ['Số ca trực', 'duty_turns', 100],
            ['Công điều chỉnh trực', 'duty_adjustment', 170], ['Nghỉ có lương (giờ)', 'paid_leave_hours', 150],
            ['Nghỉ không lương (giờ)', 'un_paid_leave_hours', 150], ['Trễ (giờ)', 'late_hours', 90],
            ['Sớm (giờ)', 'early_hours', 90], ['Lần trễ/sớm', 'late_early_count', 112],
            ['Ghi chú', 'description', 180]
        ];
        const columns = [{
            text: 'Thao tác',
            datafield: 'actions',
            width: permissions.edit || permissions.delete ? 128 : 84,
            pinned: true,
            cellsrenderer(row) {
                return CrudUI.actionButtons($(gridSelector).jqxGrid('getrowdata', row)?.id, permissions);
            }
        }, ...fields.map(([text, datafield, width]) => ({
            text, datafield, width,
            cellsrenderer: datafield === 'attendance_month'
                ? (row, field, value) => GridCommon.textCell(row, field, displayMonth(value))
                : GridCommon.textCell
        }))];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields: [{ name: 'id', type: 'number' }, ...fields.map(([, name]) => ({ name, type: 'string' }))],
            layout: { minHeight: 240, bottomSpacing: 92 },
            options: {
                pageable: false,
                sortable: false,
                rowsheight: 42,
                localization: { emptydatastring: 'Không có bảng công phù hợp.' }
            },
            onLoaded(response) {
                currentPage = response.pagenum;
                const pages = Math.max(1, Math.ceil(response.total / response.pagesize));
                $('[data-attendance-page-label]').text(`Trang ${currentPage + 1}/${pages}`);
                $('[data-attendance-page="-1"]').prop('disabled', currentPage <= 0);
                $('[data-attendance-page="1"]').prop('disabled', currentPage >= pages - 1);
                ui.summary(response.total);
            }
        });
    }

    function searchAttendances() {
        const { month_date, ...values } = FormSearch.getData(search);
        filters = { ...values, month: (month_date || '').slice(0, 7) };
        return load(0);
    }

    async function load(targetPage) {
        const request = ++version;
        ui.loading();
        $('[data-attendance-page]').prop('disabled', true);
        const [sortdatafield, sortorder] = $('#attendanceOrder').val().split(':');
        const loaded = await grid.load({
            ...filters, pagenum: targetPage, pagesize: $('#attendancePageSize').val(), sortdatafield, sortorder
        });
        if (!loaded && request === version) ui.failed();
    }

    function initManual() {
        if (!permissions.create && !permissions.edit) return;
        manualEmployee = EmployeeLookup.init($(manual).find('[data-employee-lookup]'), api.employeeLookup, 'attendances');
        $(page).on('click', '[data-crud-action="add"]', () => {
            if (permissions.create) openManual();
        });
        $(manual).on('submit', event => {
            event.preventDefault();
            saveManual();
        });
    }

    function openManual(record = {}) {
        editingId = record.id || null;
        FormCommon.reset(manual);
        FormCommon.setData(manual, {
            ...record,
            attendance_month: record.attendance_month?.slice(0, 7) || filters.month || api.currentMonth
        });
        manualEmployee.bind(record);
        $('#modalAttendanceTitle').text(editingId ? 'Sửa bảng công' : 'Thêm bảng công');
        $('#modalAttendance').modal('show');
    }

    async function saveManual() {
        const input = FormCommon.getData(manual);
        if (!input.employee_id || !input.attendance_month) {
            showWarning('Chọn nhân viên và tháng công.');
            return;
        }
        const id = editingId;
        try {
            await CrudCommon.withButton($(manual).find('.btn-crud-save'), async () => {
                const { data } = id ? await axios.put(api.edit + '/' + id, input) : await axios.post(api.add, input);
                if (!data?.success) throw new Error(data?.message || 'Không thể lưu bảng công.');
                $('#modalAttendance').modal('hide');
                showSuccess(data.message);
                await load(currentPage);
            });
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể lưu bảng công.');
        }
    }

    async function deleteAttendance(id, button) {
        if (button.disabled || pendingDeletes.has(id)) return;
        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Xóa mềm bảng công và các dòng chi tiết của kỳ này?')) return;
            await CrudCommon.withButton(button, async () => {
                const { data } = await axios.delete(api.delete + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể xóa bảng công.');
                showSuccess(data.message);
                await load(currentPage);
            });
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa bảng công.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    async function openRecord(action, id, button) {
        if (openingRecord) return;
        openingRecord = true;
        try {
            await CrudCommon.withButton(button, async () => {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải bảng công.');
                if (action === 'edit') openManual(data.data);
                else showDetail(data.data, data.items, data.names, data.duty);
            });
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể tải bảng công.');
        } finally {
            openingRecord = false;
        }
    }

    function displayMonth(value) {
        const match = /^(\d{4})-(\d{2})/.exec(value || '');
        return match ? `${match[2]}/${match[1]}` : '—';
    }

    function dateTime(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}:\d{2}:\d{2}))?$/.exec(value || '');
        return match ? `${match[3]}/${match[2]}/${match[1]}${match[4] ? ' ' + match[4] : ''}` : '—';
    }

    function showDuty(records) {
        const panel = $('[data-duty-results]').prop('hidden', !records.length);
        const body = panel.find('tbody').empty();
        const unknown = 'Chưa xác định';
        for (const record of records) {
            const row = $('<tr>');
            const turns = record.turns || [];
            const perTurn = (format, rest = '—') => {
                const cell = $('<td>');
                if (!turns.length) cell.text(rest);
                turns.forEach(turn => cell.append($('<div>').text(format(turn) || unknown)));
                return cell;
            };
            const value = text => $('<td>').text(text ?? unknown);
            row.append(value(record.work_date), value(record.day_type_label),
                perTurn(t => (t.duty_type_code ?? unknown) + ' · ' + (t.duty_type_name ?? unknown),
                    'Ra trực #' + record.duty_rest_id),
                perTurn(t => Object.values(t.windows).map(w => w.start + ' → ' + w.end).join(' · ')),
                value((turns[0]?.policy_name || record.policy_name || '') + ' #' + record.duty_policy_id),
                value(record.duty_credit_rule_id ?? (record.tracking_only ? 'Chưa có quy tắc' : unknown)),
                perTurn(t => t.requires_attendance_log == null ? unknown : (t.requires_attendance_log ? 'Có' : 'Không')),
                perTurn(t => t.status_label + ' · ' + t.evidence_label, 'Đã tính ra trực'),
                value(record.base_paid_days), value(record.adjustment_paid_days), value(record.result_paid_days),
                value(record.daily_total ?? '—'));
            body.append(row);
        }
    }

    function showDetail(header, items, names, duty = []) {
        showDuty(duty);
        const $summary = $('[data-attendance-summary]').empty();
        for (const [title, value] of [
            ['Nhân viên', [header.employee_code, header.employee_name].filter(Boolean).join(' · ')],
            ['Tháng công', displayMonth(header.attendance_month)], ['Đơn vị theo kỳ', header.org_structure_name],
            ['Công chuẩn', header.std_work_day], ['Công thực tế', header.real_work_day], ['Công hưởng lương', header.paid_work_day],
            ['Số ngày trực', header.duty_days], ['Số ca trực', header.duty_turns],
            ['Công điều chỉnh trực và ra trực', header.duty_adjustment],
            ['Nghỉ có lương (giờ)', header.paid_leave_hours], ['Nghỉ không lương (giờ)', header.un_paid_leave_hours],
            ['Trễ (giờ)', header.late_hours], ['Sớm (giờ)', header.early_hours], ['Lần trễ/sớm', header.late_early_count],
            ['Giờ đêm', header.night_shift_hours], ['Giờ ngày nghỉ', header.weekend_hours],
            ['Giờ đêm ngày nghỉ', header.weekend_night_hours], ['Giờ ngày lễ', header.holiday_hours],
            ['Giờ đêm ngày lễ', header.holiday_night_hours], ['Ghi chú', header.description]
        ]) {
            $summary.append($('<dt class="col-sm-2">').text(title), $('<dd class="col-sm-4">').text(value ?? '—'));
        }
        const $groups = $('[data-attendance-breakdown]').empty();
        for (const [kind, title, max] of [['leave', 'Giờ nghỉ theo loại', 6], ['overtime', 'Giờ tăng ca theo loại', 8]]) {
            const $entries = $('<ul class="list-unstyled">');
            for (let slot = 1; slot <= max; slot++) {
                const id = header[`${kind}_type_id${slot}`];
                if (!id) continue;
                const value = header[`${kind}_hours${slot}`];
                const label = names?.[kind]?.[id] || 'Loại đã lưu';
                $entries.append($('<li>').text(`${label} · ${value ?? '—'} giờ`));
            }
            if ($entries.children().length) $groups.append($('<div class="col-sm-6">').append($('<strong>').text(title), $entries));
        }
        const $rows = $('[data-attendance-detail]').empty();
        for (const item of items) {
            const $row = $('<tr>');
            [
                dateTime(item.attendance_date).split(' ')[0], item.shift_name, dayTypes[item.workday_type] ?? '—',
                dateTime(item.first_time_in), dateTime(item.last_time_out), item.work_hours, item.work_paid_hours,
                item.paid_work_day_formula_result, item.late_min_round, item.early_min_round,
                item.paid_leave_hours, item.un_paid_leave_hours
            ].forEach(value => $row.append($('<td>').text(value ?? '—')));
            $rows.append($row);
        }
        if (!items.length) {
            $rows.append($('<tr>').append($('<td colspan="12">').text('Chưa có chi tiết công.')));
        }
        $('#modalAttendanceDetail').modal('show');
    }

    function initCalculation() {
        if (!permissions.calculate) return;
        const $form = $(calculation);
        EmployeeLookup.init($form.find('[data-employee-lookup]'), api.employeeLookup, 'attendances');
        initTree(calculationOrg);
        $(calculationOrg).on('treechange', invalidatePreview);
        $(page).on('click', '[data-attendance-open-calculation]', () => {
            if (calculationPending) return;
            FormCommon.reset(calculation);
            FormCommon.setData(calculation, { month: filters.month || api.currentMonth });
            selected.clear();
            showSelected();
            updateScope();
            $('#modalAttendanceCalculation').modal('show');
        });
        $form.find('[name="scope"]').on('change', updateScope);
        $form.find('[name="month"]').on('change', invalidatePreview);
        $form.on('click', '[data-attendance-employee-add]', addEmployee);
        $form.on('click', '[data-attendance-employee-remove]', function () {
            selected.delete(Number(this.dataset.attendanceEmployeeRemove));
            showSelected();
            invalidatePreview();
        });
        $form.on('submit', event => {
            event.preventDefault();
            runCalculation(true, $form.find('[data-attendance-calculate="preview"]'));
        });
        $form.on('click', '[data-attendance-calculate="save"]', function () {
            runCalculation(false, this);
        });
    }

    function updateScope() {
        const scope = $(calculation).find('[name="scope"]').val();
        $(calculation).find('[data-attendance-scope]').each(function () {
            this.hidden = this.dataset.attendanceScope !== scope;
        });
        invalidatePreview();
    }

    function addEmployee() {
        const value = $(calculationEmployee).jqxDropDownList('getSelectedItem');
        const id = Number(value?.value);
        if (!Number.isSafeInteger(id) || id <= 0 || selected.has(id)) return;
        if (selected.size >= 100) {
            showWarning('Chọn tối đa 100 nhân viên mỗi lần.');
            return;
        }
        selected.set(id, value.label);
        JqxCommon.setDropdown(calculationEmployee, null);
        showSelected();
        invalidatePreview();
    }

    function showSelected() {
        const $list = $('[data-attendance-employees]').empty();
        for (const [id, label] of selected) {
            const $remove = $('<button type="button" class="crud-btn crud-btn-outline">')
                .attr('data-attendance-employee-remove', id)
                .text(label + ' ×');
            $list.append($('<li>').append($remove));
        }
    }

    function invalidatePreview() {
        previewReport = null;
        $('[data-attendance-calculate="save"]').prop('disabled', true);
        if (!calculationPending) {
            $('[data-attendance-calc-status], [data-attendance-calc-results]').empty();
        }
    }

    function calculationPayload() {
        const form = FormCommon.getData(calculation);
        const employeeIds = form.scope === 'selected' ? [...selected.keys()] : [];
        const orgIds = form.scope === 'organization' ? form.org_structure_ids || [] : [];
        if (!form.month || (form.scope === 'selected' && !employeeIds.length) || (form.scope === 'organization' && !orgIds.length)) {
            showWarning('Chọn tháng và phạm vi cần tính công.');
            return null;
        }

        return { month: form.month, scope: form.scope, employee_ids: employeeIds, org_structure_ids: orgIds };
    }

    async function runCalculation(preview, button) {
        if (calculationPending) return;
        const payload = calculationPayload();
        if (payload === null) return;
        const key = JSON.stringify(payload);
        if (!preview) {
            const reviewed = previewReport;
            if (reviewed?.key !== key || !reviewed.calculated) return;
            const scope = { selected: 'Nhân viên đã chọn', organization: 'Đơn vị hiện tại', all: 'Tất cả nhân viên trong kỳ' }[payload.scope];
            const message = `Tính và lưu công tháng ${displayMonth(payload.month)}? Phạm vi ${scope}, ${reviewed.requested} nhân viên theo kết quả xem trước. Kỳ đã có bảng công có thể bị thay thế nếu đủ điều kiện ghi.`;
            const confirmed = await CrudCommon.confirmAction(message, { icon: 'warning', focusCancel: true });
            if (!confirmed || calculationPending || previewReport !== reviewed || button.disabled || !button.closest('.modal.show')) return;
        }

        calculationPending = true;
        const $status = $('[data-attendance-calc-status]').text(preview ? 'Đang xem trước kết quả…' : 'Đang tính và lưu kết quả…');
        $('[data-attendance-calc-results]').empty();
        $('[data-attendance-calculate="save"]').prop('disabled', preview);
        try {
            await CrudCommon.withButton(button, async () => {
                const { data } = await axios.post(api.calculate, { ...payload, preview });
                if (!data?.success) throw new Error(data?.message || 'Không thể tính công.');
                const report = data.data;
                const $results = $('[data-attendance-calc-results]');
                const mode = preview ? 'Xem trước' : 'Kết quả ghi';
                $status.text(`${mode} tháng ${displayMonth(report.month)} · Đã tính ${report.calculated}/${report.requested} · Bỏ qua ${report.skipped}`);
                for (const detail of report.details) {
                    const employee = data.employees?.[detail.employee_id];
                    const person = employee ? [employee.code, employee.employee_name].filter(Boolean).join(' · ') : `Nhân viên #${detail.employee_id}`;
                    const $result = $('<li class="list-group-item">').text(`${person} · ${detail.message}`);
                    if (detail.status === 'success') {
                        $result.append($('<div>').text(
                            `Công chuẩn ${detail.std_work_day ?? '—'} · Công thực tế ${detail.real_work_day ?? '—'} · Công hưởng lương ${detail.paid_work_day ?? '—'}`
                        ));
                    }
                    const duty = detail.duty_summary;
                    if (duty?.approved_duties || duty?.approved_rests) {
                        $result.append($('<div>').text(
                            `Lịch đã duyệt ${duty.approved_duties} · Đã xác nhận trực ${duty.verified_duties} · Ra trực ${duty.approved_rests}`
                        ));
                        if (detail.duty_adjustments.length) {
                            $result.append($('<div>').text('Công điều chỉnh trực và ra trực · ' + detail.duty_adjustment_days));
                        }
                        (detail.duty_checks || []).forEach(check => $result.append($('<div>').text(check)));
                        duty.warnings.forEach(warning => $result.append($('<div class="text-warning-emphasis">').text(warning)));
                    }
                    $results.append($result);
                }
                previewReport = preview ? { key, requested: report.requested, calculated: report.calculated } : null;
                if (!preview && report.calculated > 0) {
                    if (report.skipped > 0) showWarning('Một số nhân viên chưa được lưu. Xem kết quả chi tiết.');
                    else showSuccess('Đã lưu kết quả bảng công.');
                    await load(currentPage);
                }
            });
        } catch (error) {
            previewReport = null;
            const message = error.response?.data?.message || error.message || 'Không thể tính công.';
            $status.text(message);
            showError(message);
        } finally {
            calculationPending = false;
            const current = FormCommon.getData(calculation);
            const stillSelected = current.month === payload.month && current.scope === payload.scope
                && JSON.stringify([...selected.keys()]) === JSON.stringify(payload.scope === 'selected' ? payload.employee_ids : [...selected.keys()])
                && (payload.scope !== 'organization' || JSON.stringify(current.org_structure_ids) === JSON.stringify(payload.org_structure_ids));
            $('[data-attendance-calculate="save"]').prop('disabled', !previewReport?.calculated || !stillSelected);
        }
    }
})();
