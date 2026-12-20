(() => {
    'use strict';

    const { api, month } = JSON.parse($('#tsConfig').text());
    const form = $('#tsSearch');
    const excel = $('#tsExcel');
    const range = $('#tsRange');
    const detail = $('#tsDetail');
    const labels = new Map();
    const rows = new Map();
    let dutyColumns = {};
    const format = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 6 });
    const number = value => value == null ? '—' : format.format(value);
    const hoursFormat = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 });
    const hours = value => value == null ? '—' : hoursFormat.format(value);
    const date = value => typeof value === 'string' && moment(value, 'YYYY-MM-DD', true).isValid()
        ? value.split('-').reverse().join('/') : '—';
    const element = (tag, text) => $('<' + tag + '>').text(text ?? '');
    const sign = {
        missing: '?', missing_log: '! log', outside: '·', future: '…', uncalculated: 'Chưa',
        unanalyzed: '—', duplicate: '!', unresolved: '?'
    };
    let currentLegend;
    let ui;
    let page;
    let submitted;
    let loading = false;
    let downloading = false;
    let opening = false;
    let resetting = false;

    async function get(action, params) {
        const { data } = await axios.get(api[action], { params });
        if (!data?.success) throw new Error(data?.message || 'Không thể tải báo cáo.');
        return data.data;
    }

    function failure(error) {
        showError(error.response?.data?.message || error.message || 'Không thể tải báo cáo.');
    }

    function inputs() {
        const data = FormSearch.getData(form);
        data.attendance_month = (data.attendance_month || '').slice(0, 7);
        return data;
    }

    function valid() {
        return page && page.period === range.val() && JSON.stringify(submitted) === JSON.stringify(inputs());
    }

    function changed() {
        const stale = page && !valid();
        excel.prop('disabled', loading || downloading || !page?.total || !!stale);
        if (stale) $('#tsStatus').text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
        else if (page && !loading) ui.summary(page.total);
    }

    function initFilters() {
        JqxCommon.initDate('#tsMonth', { formatString: 'MM/yyyy', height: 38 });
        JqxCommon.setDate('#tsMonth', month + '-01');
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), api.timesheetEmployees, 'timesheet');
        TreeDropdownMulti.init('#tsOrg', {
            treeSelector: '#tsOrg-tree', searchSelector: '#tsOrg-search', clearSelector: '#tsOrg-clear',
            checkAllSelector: '#tsOrg-check-all', statusSelector: '#tsOrg-status', expandSelector: '#tsOrg-expand',
            collapseSelector: '#tsOrg-collapse', treeHeight: 210, placeholder: 'Tất cả đơn vị'
        });
        const render = (index, label) => element('span', label).prop('outerHTML');
        form.find('[data-options]').each(function () {
            JqxCommon.initDropdown(this, [], {
                checkboxes: true, placeHolder: 'Tất cả', height: 38, renderer: render,
                selectionRenderer: (item, index, label) => render(index, label)
            });
        });
        form[0].addEventListener('reset', event => {
            event.stopImmediatePropagation();
            resetting = true;
            employee.resetSearch();
            $('#tsOrg-search').val('').trigger('input');
        }, true);
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                JqxCommon.setDate('#tsMonth', month + '-01');
            }
            load(1, '');
        });
        ui = CrudUI.bind('#timesheet', form);
        form.on('change input treechange checkChange', changed);
    }

    async function load(numberPage, period) {
        if (loading || downloading) return;
        if (period && submitted && JSON.stringify(submitted) !== JSON.stringify(inputs())) return showWarning('Vui lòng tìm kiếm lại.');
        const filters = inputs();
        if (!filters.attendance_month) return showWarning('Vui lòng chọn tháng công.');
        loading = true;
        page = null;
        if (currentLegend) renderLegend(currentLegend);
        submitted = filters;
        ui.loading();
        excel.prop('disabled', true);
        range.prop('disabled', true);
        $('#tsResult').prop('hidden', true);
        $('#tsHeading').empty();
        form.find('button').prop('disabled', true);
        try {
            const report = await get('getAttendanceTimesheet', { ...filters, period, page: numberPage });
            range.empty().append(new Option('Chọn một kỳ công', ''));
            report.periods.forEach(p => range.append(new Option(date(p.date_from) + ' – ' + date(p.date_to),
                p.date_from + '_' + p.date_to)));
            $('#tsPeriod').prop('hidden', report.periods.length < 2);
            if (report.choose_period) {
                $('#tsStatus').text('Có nhiều kỳ khác nhau. Chọn một kỳ công để tiếp tục.');
                return;
            }
            const { date_from: from, date_to: to } = report.period;
            range.val(from + '_' + to);
            page = { ...report.metadata, period: range.val() };
            $('#tsHeading').text('Kỳ công ' + date(from) + ' – ' + date(to));
            renderLegend(report.legend);
            draw(report);
            $('#tsResult').prop('hidden', false);
        } catch (error) {
            ui.failed();
            failure(error);
        } finally {
            loading = false;
            range.prop('disabled', false);
            form.find('button').prop('disabled', false);
            changed();
        }
    }

    function renderLegend(legend) {
        labels.clear();
        const tbody = $('#tsLegend tbody').empty();
        legend.forEach((item, i) => {
            labels.set(item.id, item);
            const tr = $('<tr>');
            [i + 1, item.category, item.code, item.label, ...[item.work_days, item.leave_days,
                item.holiday_days, item.holiday_work_days].map(number),
                date(item.date_effective), date(item.date_expiry)].forEach(value => tr.append(element('td', value)));
            tbody.append(tr);
        });
        $('#tsLegend input').trigger('input');
    }

    function dayNotes(cell) {
        const sources = {
            leave_days: 'Đơn nghỉ đã duyệt', attendance_items: 'Chi tiết công đã lưu',
            workdays: 'Phân tích ngày công', calendar: 'Lịch làm việc', duty_daily_adjustments: 'Điều chỉnh trực',
            duty: 'Trực đã xác nhận và chi tiết công đã lưu'
        };
        const lines = [];
        if (cell.total_overtime_hours > 0) lines.push('OT ' + hours(cell.total_overtime_hours) + ' giờ');
        if (cell.source) lines.push('Nguồn ký hiệu · ' + sources[cell.source]);
        const restNote = rest => ['Ra trực đã duyệt', date(rest.rest_date), rest.rest_type_label]
            .filter(Boolean).join(' · ');
        if (cell.duty?.turns?.length) {
            lines.push(cell.duty.direct_credit_saved
                ? 'Đã lưu kết quả công thực hiện trực' : 'Chưa có kết quả công thực hiện trực đã lưu');
        }
        for (const turn of cell.duty?.turns || []) {
            lines.push([date(turn.duty_date), turn.duty_type_code, turn.duty_type_name, turn.status_label, turn.policy_name].filter(Boolean).join(' · '));
            for (const interval of Object.values(turn.windows)) {
                lines.push('Theo chính sách · ' + interval.start + ' → ' + interval.end);
            }
            if (cell.duty.direct_credit_saved) {
                const required = turn.requires_attendance_log;
                lines.push('Yêu cầu chấm công · ' + (required == null ? 'Chưa xác định' : (required ? 'Có' : 'Không')));
                lines.push('Xác nhận · ' + turn.evidence_label);
            } else if (!turn.warning && turn.evidence) {
                lines.push(turn.evidence === 'approved_rest'
                    ? 'Xác nhận trực đêm bằng đơn ra trực đã duyệt' : 'Xác nhận bằng giờ vào, ra của ca');
            }
            if (turn.hours != null) lines.push('Giờ trực có log · ' + number(turn.hours));
            if (turn.rest) lines.push(restNote(turn.rest));
        }
        for (const rest of cell.duty?.rests || []) {
            lines.push([restNote(rest), rest.duty_date && 'Sau ngày ' + date(rest.duty_date),
                rest.duty_type_name, rest.policy_name].filter(Boolean).join(' · '));
        }
        if (cell.source === 'attendance_items' || cell.source === 'duty') {
            for (const type of cell.leave_types || []) {
                lines.push([type.code, type.name, number(type.hours) + ' giờ'].join(' · '));
            }
        }
        for (const request of cell.requests || []) {
            lines.push(['Đơn đã duyệt', request.code, request.name, request.duration_type_label,
                request.date_start + ' → ' + request.date_end].join(' · '));
        }
        return lines;
    }

    function draw(report) {
        const { dates, groups, columns, grand_total: totals } = report;
        dutyColumns = report.duty_columns;
        const kpis = $('#tsKpi').empty();
        for (const [label, value, display = number] of [
            ['Nhân viên', page.total], ['Đơn vị', page.units], ['Công thực tế', totals.real_work_days],
            ['Nghỉ phép', totals.leave_days], ['Tổng giờ tăng ca', totals.total_overtime_hours, hours],
            ['Tổng công', totals.total_work_days],
            ['Chưa tính', page.uncalculated], ['Có cảnh báo', page.warned]
        ]) {
            kpis.append($('<div>').append(element('small', label), element('strong', display(value))));
        }
        const first = $('<tr>');
        const second = $('<tr>');
        const pin = (cell, i) => cell.addClass('ts-pin ts-col-' + i);
        ['STT', 'MSNV', 'Họ và tên', 'Hợp đồng cuối kỳ'].forEach((text, i) =>
            first.append(pin(element('th', text).attr('rowspan', 2), i)));
        dates.forEach(d => {
            first.append(element('th', d.day).attr('title', d.date));
            second.append(element('th', d.weekday));
        });
        first.append(element('th', 'Số ngày công').attr('colspan', 5), element('th', 'Phép').attr('colspan', 3),
            element('th', columns.total_overtime_hours).attr('rowspan', 2).addClass('ts-measure'),
            element('th', columns.total_work_days).attr('rowspan', 2),
            element('th', 'Trực và ra trực').attr('colspan', 3));
        Object.entries(columns).forEach(([key, label]) => {
            if (!['total_overtime_hours', 'total_work_days'].includes(key)) {
                second.append(element('th', label).addClass('ts-measure'));
            }
        });
        $('.ts-table thead').empty().append(first, second);
        const body = $('.ts-table tbody').empty();
        const measures = (tr, summary) => Object.keys(columns).forEach(key =>
            tr.append(element('td', key === 'total_overtime_hours' ? hours(summary[key]) : number(summary[key]))
                .addClass('ts-value')));
        const summary = (label, data, style) => {
            const tr = $('<tr>').addClass(style);
            tr.append(element('th', label).attr('colspan', 4).addClass('ts-group'), $('<td>').attr('colspan', dates.length));
            measures(tr, data);
            body.append(tr);
        };
        rows.clear();
        for (const group of groups) {
            summary(group.org_structure_name + ' · ' + group.count + ' NV', group.summary, 'ts-subtotal');
            for (const row of group.rows) {
                const id = row.employee_id;
                rows.set(id, row);
                const tr = $('<tr>').attr('data-person', id);
                const name = element('button', (row.warnings.length ? '⚠ ' : '') + row.employee_name)
                    .attr({ type: 'button', title: row.warnings.join(' ') || 'Xem đối soát', 'data-summary': '' });
                tr.append(pin(element('td', row.number), 0), pin(element('td', row.employee_code), 1),
                    pin($('<td>').append(name), 2), pin(element('td', row.contract_status_label), 3));
                for (const d of dates) {
                    const cell = row.days[d.date];
                    const state = cell.resolution_status;
                    const version = labels.get(cell.symbol_version_id);
                    const label = [cell.display_label || version?.label || cell.reason, ...dayNotes(cell), ...(cell.warnings || [])]
                        .filter(Boolean).join('\n');
                    const text = cell.symbol || sign[state] || '?';
                    const td = $('<td>').addClass('ts-day ts-' + state);
                    if (version?.holiday_days || version?.holiday_work_days) td.addClass('ts-holiday');
                    if (cell.leave_types && state !== 'missing_log') td.addClass('ts-leave');
                    if (['duty', 'duty_daily_adjustments'].includes(cell.source)) {
                        td.addClass('ts-duty');
                    }
                    if (cell.warnings?.length) td.addClass('ts-review');
                    tr.append(td.append(element('button', text).attr({
                        type: 'button', title: d.date + ' · ' + label, 'data-date': d.date,
                        'aria-label': row.employee_name + ' ' + d.date + ' ' + label
                    })));
                }
                measures(tr, row.summary);
                body.append(tr);
            }
        }
        summary('TỔNG CỘNG', totals, 'ts-total');
        const pages = Math.max(1, Math.ceil(page.total / page.page_size));
        $('#tsPage').text('Trang ' + page.page + '/' + pages);
        $('[data-step="-1"]').prop('disabled', page.page <= 1);
        $('[data-step="1"]').prop('disabled', page.page >= pages);
        $('#tsStamp').text('Truy xuất lúc ' + new Date(page.retrieved_at).toLocaleString('vi-VN'));
        $('.ts-scroll').scrollTop(0);
    }

    function reconciliation(body, row) {
        body.append(element('h6', 'Đối soát trong kỳ'));
        const duty = Object.entries(dutyColumns).filter(([key]) => row.duty_summary[key] != null);
        if (duty.length) {
            const counts = new Map();
            for (const cell of Object.values(row.days)) {
                if (!cell.duty?.direct_credit_saved) continue;
                for (const turn of cell.duty.turns) {
                    const key = [turn.duty_type_code, turn.duty_type_name].filter(Boolean).join(' · ') || 'Chưa xác định';
                    counts.set(key, (counts.get(key) || 0) + 1);
                }
            }
            for (const [label, count] of counts) body.append(element('p', label + ' · ' + count + ' ca'));
            body.append(element('p', duty.map(([key, label]) => label + ' ' + number(row.duty_summary[key])).join(' · ')));
        }
        if (row.reference) {
            body.append(element('p', (row.reference_complete ? 'Theo ký hiệu' : 'Chỉ các ngày xác định') +
                ' · Công ' + number(row.reference.work_days) + ' · Phép ' + number(row.reference.leave_days) +
                ' · Nghỉ lễ ' + number(row.reference.holiday_days) + ' · Làm lễ ' + number(row.reference.holiday_work_days)));
        }
        body.append(element('p', 'Phép có thể sử dụng theo nguồn · ' + number(row.anl_day_available)));
        row.warnings.forEach(w => body.append(element('p', w).addClass('text-warning-emphasis')));
        row.differences.forEach(d => body.append(element('p', d.label + ' · Nguồn ' + number(d.source) +
            ' · Đối chiếu ' + number(d.reference) + ' · Chênh ' + number(d.delta))));
    }

    function overtimeDetail(body, overtime) {
        const group = slot => {
            const type = slot.type;
            const name = type ? [type.code, type.overtime_type_name, type.overtime_type].filter(Boolean).join(' · ')
                : slot.type_id ? 'Loại #' + slot.type_id : 'Thiếu loại';
            const rate = type?.overtime_rate == null ? '' : ' · Hệ số hiện tại ' + number(type.overtime_rate);
            body.append(element('p', 'Nhóm ' + slot.slot + ' · ' + name + ' · ' + hours(slot.hours) + ' giờ' + rate));
        };
        body.append('<hr>', element('h6', 'Tăng ca'));
        overtime.warnings.forEach(w => body.append(element('p', w).addClass('text-warning-emphasis')));
        for (const entry of overtime.registrations) {
            body.append(element('strong', 'Đơn #' + entry.id + ' · ' + (entry.status || 'Chưa có trạng thái')),
                element('p', 'Mốc ngày công trên đơn · ' + entry.work_date),
                element('p', (entry.in_time || '—') + ' → ' + (entry.out_time || '—') +
                    ' · Giờ đăng ký ' + hours(entry.registered_hours) + ' · Giờ duyệt ' + hours(entry.approved_hours)));
            entry.groups.forEach(group);
        }
        if (!overtime.registrations.length) body.append(element('p', 'Không có đơn đăng ký trong ngày.'));
        body.append(element('p', overtime.actual_hours == null ? 'Chưa có dữ liệu riêng về giờ tăng ca thực tế.'
            : 'Giờ thực tế ' + hours(overtime.actual_hours)));
        body.append(element('strong', overtime.total_overtime_hours == null ? 'Chưa có chi tiết tính công'
            : 'Giờ đã tính · ' + hours(overtime.total_overtime_hours)));
        overtime.counted.forEach(group);
    }

    async function inspect(button) {
        if (!valid()) return showWarning('Vui lòng tìm kiếm lại.');
        if (opening) return;
        opening = true;
        const row = rows.get(Number($(button).closest('tr').attr('data-person')));
        const day = button.dataset.date;
        const body = detail.find('.modal-body').empty();
        $('#tsDetailTitle').text([row.employee_code, row.employee_name, day && date(day)].filter(Boolean).join(' · '));
        try {
            if (day) {
                const data = await get('getAttendanceDayDetail', {
                    ...submitted, period: range.val(), employee_id: row.employee_id, date: day
                });
                body.append(element('h6', (data.cell.symbol || '—') + ' · ' + (data.cell.display_label || data.reference?.label || data.cell.reason || 'Chưa xác định')));
                dayNotes(data.cell).forEach(note => body.append(element('p', note)));
                (data.cell.warnings || []).filter(w => !data.overtime.warnings.includes(w))
                    .forEach(w => body.append(element('p', w).addClass('text-warning-emphasis')));
                if (data.reference) {
                    const r = data.reference;
                    body.append(element('p', 'Quy đổi ký hiệu · Công ' + number(r.work_days) + ' · Phép ' + number(r.leave_days) +
                        ' · Nghỉ lễ ' + number(r.holiday_days) + ' · Làm lễ ' + number(r.holiday_work_days)));
                }
                data.items.forEach(item => {
                    body.append(element('strong', 'Chi tiết bảng công · ' + (item.shift_name || 'Không có tên ca')),
                        element('p', (item.first_time_in || '—') + ' → ' + (item.last_time_out || '—') +
                            ' · Làm ' + number(item.work_hours) + ' giờ · Hưởng ' + number(item.work_paid_hours) +
                            ' giờ · Trễ ' + number(item.late_min) + ' phút · Sớm ' + number(item.early_min) + ' phút'));
                    for (let n = 1; !data.cell.leave_types && n <= 3; n++) {
                        const id = item['leave_type_id' + n];
                        if (id) body.append(element('p', (item.leaves?.[id]?.name || 'Loại nghỉ #' + id) +
                            ' · ' + number(item['leave_hours' + n]) + ' giờ'));
                    }
                });
                overtimeDetail(body, data.overtime);
                data.snapshots.forEach(s => body.append(element('p',
                    (s.employee_duty_id ? 'Trực đã lưu · Lịch #' + s.source_duty_ids : 'Ra trực đã lưu #' + s.duty_rest_id) +
                    ' · ' + (s.day_type_label || 'Chưa xác định loại ngày') +
                    ' · Chính sách #' + s.duty_policy_id + (s.duty_credit_rule_id ? ' · Quy tắc #' + s.duty_credit_rule_id : '') +
                    ' · Gốc ' + number(s.base_paid_days) +
                    ' · Điều chỉnh ' + number(s.adjustment_paid_days) +
                    (s.tracking_only ? ' · Chỉ ghi nhận ca' : ' · Mục tiêu ' + number(s.target_paid_days)) +
                    ' · Sau điều chỉnh ' + number(s.result_paid_days) +
                    (s.daily_total == null ? '' : ' · Tổng công ngày ' + number(s.daily_total)) +
                    (s.calculated_at ? ' · Tính lúc ' + s.calculated_at : ''))));
                data.workdays.forEach(w => body.append(element('p', 'Workdays tham khảo · ' + [w.status, w.data_type].filter(Boolean).join(' · '))));
                body.append('<hr>');
            }
            reconciliation(body, row);
            detail.modal('show');
        } catch (error) {
            failure(error);
        } finally {
            opening = false;
        }
    }

    async function download() {
        if (!valid()) return showWarning('Vui lòng tìm kiếm lại trước khi xuất.');
        downloading = true;
        $('#tsStatus').text('Đang tạo tệp Excel…');
        try {
            const { data, headers } = await axios.get(api.exportAttendanceTimesheet, {
                params: { ...submitted, period: range.val(), version: page.version }, responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) throw new Error('Phản hồi không phải tệp Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            link.download = 'Bang_cham_cong_' + submitted.attendance_month + '.xlsx';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        } catch (error) {
            if (error.response?.data instanceof Blob) {
                try { error.response.data = JSON.parse(await error.response.data.text()); } catch { /* HTTP fallback */ }
            }
            failure(error);
        } finally {
            downloading = false;
            changed();
        }
    }

    $(async function () {
        initFilters();
        $('#tsLegend input').on('input', function () {
            const q = this.value.trim().toLocaleLowerCase('vi');
            $('#tsLegend tbody tr').each(function () { this.hidden = !this.textContent.toLocaleLowerCase('vi').includes(q); });
        });
        $('#tsSymbols').on('click', () => $('#tsLegend').modal('show'));
        $('.ts-table').on('click', 'button', function () { inspect(this); });
        range.on('change', () => {
            changed();
            if (range.val()) load(1, range.val());
            else { page = null; if (currentLegend) renderLegend(currentLegend); $('#tsResult').prop('hidden', true); changed(); }
        });
        $('[data-step]').on('click', function () {
            if (page) load(page.page + Number(this.dataset.step), range.val());
        });
        excel.on('click', async () => {
            await CrudCommon.withButton(excel, download);
            changed();
        });
        try {
            const [options, legend] = await Promise.all([get('getAttendanceTimesheetOptions'), get('getAttendanceTimesheetLegend')]);
            TreeDropdownMulti.setData('#tsOrg', options.orgs);
            form.find('[data-options]').each(function () {
                $(this).jqxDropDownList({ source: options[this.dataset.options] });
            });
            currentLegend = legend;
            if (!page) renderLegend(legend);
        } catch (error) {
            failure(error);
        }
    });
})();
