(() => {
    'use strict';

    const { api, defaults, maxDays, columns } = JSON.parse($('#mlConfig').text());
    const form = $('#mlSearch');
    const excel = $('#mlExcel');
    const status = $('#mlStatus');
    const result = $('#mlResult');
    const grid = ReportGrid.create($('#mlGrid'), {
        onPage: page => {
            if (current() && !busy) load(page);
        }
    });
    const profileFields = ['position_name', 'job_title_name', 'location_name'];
    const date = value => value.split('-').reverse().join('/');
    const inputs = () => FormSearch.getData(form);
    let ui;
    let submitted;
    let report;
    let busy = false;
    let resetting = false;

    async function get(action, params) {
        const { data } = await axios.get(api[action], { params });
        if (!data?.success) throw new Error(data?.message || 'Không thể tải dữ liệu thiếu chấm công.');
        return data.data;
    }

    function failure(error) {
        showError(error.response?.data?.message || error.message || 'Không thể tải báo cáo.');
    }

    function current() {
        return report && JSON.stringify(submitted) === JSON.stringify(inputs());
    }

    function refresh() {
        const valid = current();
        grid.setEnabled(!!valid && !busy);
        excel.prop('disabled', busy || !valid || !report?.pagination.total);
        form.find('[type="submit"], [data-action="reset-search"]').prop('disabled', busy);
        result.find('button').prop('disabled', busy || !valid);
        if (!report || busy) return;
        if (!valid) {
            status.text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
            return;
        }
        const { total } = report.pagination;
        ui.summary(total);
        status.text(total
            ? date(submitted.date_from) + ' – ' + date(submitted.date_to) + ' · ' + total + ' dòng ngày công'
            : 'Không có ca phù hợp với bộ lọc.');
    }

    function draw() {
        const { rows, summary, pagination, warnings } = report;
        const cards = $('#mlSummary').empty();
        for (const [label, value] of [
            ['Nhân viên thiếu', summary.employees], ['Ngày thiếu', summary.days],
            ['Tổng lượt thiếu', summary.missing_count], ['Ca thiếu vào', summary.missing_in],
            ['Ca thiếu ra', summary.missing_out], ['Ca thiếu cả hai', summary.missing_both],
            ['Ca cần đối soát', summary.review], ['Ca chưa phân tích', summary.not_analyzed]
        ]) {
            cards.append($('<div>').text(label).append($('<strong>').text(value)));
        }
        $('#mlBasis').text('Tất cả các trang · Kiểm tra lúc ' + stamp(report.as_of));
        $('#mlWarning').text(warnings.join(' ')).prop('hidden', !warnings.length);
        const gridColumns = Object.entries(columns).map(([field, label]) => {
            const numeric = field === 'missing_count';
            const clock = /^((in|out)_time(_root)?|shift_(start|end))$/.test(field);
            const align = numeric || field === 'number' ? 'right' : clock || field === 'work_date' ? 'center' : 'left';
            return ReportGrid.column(field, label, {
                cellsalign: align,
                hidden: profileFields.includes(field) && !$('#mlProfiles').prop('checked'),
                render(row) {
                    const value = row[field];
                    let display = value ?? '—';
                    let title = display;
                    let className = '';
                    let action;
                    if (field === 'work_date') display = ReportGrid.date(value);
                    if (clock) {
                        display = ReportGrid.time(value, row.work_date);
                        title = value ? ReportGrid.date(value) + ' ' + value.slice(11) : display;
                    }
                    if (field === 'shift_label') title = row.shift_name || '';
                    if (field === 'leave_code') title = row.leave_name || '';
                    if (field === 'status_label') className = 'ml-state ml-' + row.status;
                    if (field === 'employee_name' || field === 'status_label') {
                        display = value || 'Chi tiết';
                        action = { 'data-person': row.employee_id, 'data-day': row.work_date, 'data-shift': row.shift_id };
                    }
                    if (field === 'org_structure_name' && row.history_issue) {
                        className = 'ml-issue';
                        title = row.history_issue === 'gap' ? 'Thiếu lịch sử công tác' : 'Lịch sử công tác chồng lấn';
                    }
                    return ReportGrid.cell(display, { title, className, align, action });
                }
            });
        });
        result.prop('hidden', false);
        grid.render(gridColumns, rows, pagination);
    }

    function stamp(value) {
        return value ? date(value.slice(0, 10)) + ' ' + value.slice(11) : '—';
    }

    async function detail() {
        if (busy || !current()) return;
        const { person, day, shift } = this.dataset;
        busy = true;
        refresh();
        status.text('Đang tải chi tiết…');
        try {
            const { row, records, logs, window_from, window_to, required_from, required_to } =
                await get('getAttendanceMissingLogDetail', {
                    ...submitted, person, day, shift
                });
            if (!current()) return;
            const modal = $('#mlDetail');
            const body = modal.find('.modal-body').empty();
            const title = text => body.append($('<h6 class="mt-3">').text(text));
            const line = text => body.append($('<p class="mb-1">').text(text));
            const range = (from, to) => stamp(from) + ' – ' + stamp(to);
            modal.find('#mlTitle').text(row.employee_code + ' · ' + row.employee_name + ' · ' + date(row.work_date));
            body.append($('<div class="alert alert-info">').text(row.status_label + ' · ' + row.note));
            line((row.org_structure_name || 'Chưa rõ bộ phận') + ' · ' + (row.shift_name || row.shift_label || 'Chưa rõ ca'));
            line('Giờ ca theo danh mục · ' + range(row.shift_start, row.shift_end));
            if (required_from && required_to && (required_from !== row.shift_start || required_to !== row.shift_end)) {
                line('Phần ca cần kiểm tra · ' + range(required_from, required_to));
            }
            if (row.leave_code) line('Loại nghỉ · ' + row.leave_code);
            if (!records.length) line('Chưa có bản ghi ngày công.');
            for (const item of records) {
                title(item.source + ' · ' + (item.day_type || 'Chưa rõ loại ngày'));
                if (item.data_type) line('Kết quả phân tích đã lưu · ' + item.data_type);
                line('Vào / ra đã xử lý · ' + range(item.in_time, item.out_time));
                line('Vào / ra gốc lưu trong ngày công · ' + range(item.in_time_root, item.out_time_root));
                line('Số giờ làm đã lưu · ' + (item.work_hours ?? '—'));
            }
            title('Log máy trong khung giờ ca');
            if (!logs) {
                line('Không xác định được khung giờ tra log.');
            } else {
                line(range(window_from, window_to) + ' · Có thể bao gồm log của ca liền kề.');
                if (!logs.items.length) line('Không có log trong khoảng này.');
                for (const item of logs.items) line(stamp(item.time_log) + ' · ' + (item.log_type || '—'));
                if (logs.truncated) line('Chỉ hiển thị 100 log đầu tiên.');
            }
            modal.modal('show');
        } catch (error) {
            failure(error);
        } finally {
            busy = false;
            refresh();
        }
    }

    async function load(page) {
        if (busy) return;
        if (report && page > 1 && !current()) return showWarning('Vui lòng tìm kiếm lại.');
        const filters = inputs();
        if (!filters.date_from || !filters.date_to) return showWarning('Vui lòng chọn đủ khoảng ngày.');
        const days = moment(filters.date_to).diff(moment(filters.date_from), 'days');
        if (days < 0 || days >= maxDays) return showWarning('Kiểm tra thứ tự ngày và giới hạn ' + maxDays + ' ngày.');
        busy = true;
        submitted = filters;
        report = null;
        refresh();
        $('#missingLogs [data-crud-count]').text('—');
        ui.loading();
        result.prop('hidden', true);
        try {
            const response = await get('getAttendanceMissingLogs', { ...filters, page });
            if (JSON.stringify(filters) !== JSON.stringify(inputs())) {
                status.text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
                return;
            }
            report = response;
            draw();
        } catch (error) {
            report = null;
            result.prop('hidden', true);
            ui.failed();
            failure(error);
        } finally {
            busy = false;
            refresh();
        }
    }

    async function download() {
        if (!current() || busy) return;
        busy = true;
        refresh();
        status.text('Đang tạo tệp Excel…');
        try {
            const { data, headers } = await axios.get(api.exportAttendanceMissingLogs, {
                params: { ...submitted, version: report.version },
                responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) throw new Error('Phản hồi không phải tệp Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            link.download = ['Bao_cao_thieu_cham_cong', submitted.date_from, submitted.date_to]
                .join('_').replaceAll('-', '') + '.xlsx';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        } catch (error) {
            if (error.response?.data instanceof Blob) {
                try { error.response.data = JSON.parse(await error.response.data.text()); } catch { /* HTTP fallback */ }
            }
            failure(error);
        } finally {
            busy = false;
        }
    }

    function initFilters(options) {
        form.find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this, { height: 38 });
        });
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), api.missingLogsEmployees, 'missingLogs');
        TreeDropdownMulti.init('#mlOrg', {
            treeSelector: '#mlOrg-tree', searchSelector: '#mlOrg-search', clearSelector: '#mlOrg-clear',
            checkAllSelector: '#mlOrg-check-all', statusSelector: '#mlOrg-status', expandSelector: '#mlOrg-expand',
            collapseSelector: '#mlOrg-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        TreeDropdownMulti.setData('#mlOrg', options.orgs);
        const render = (index, label) => $('<span>').text(label).prop('outerHTML');
        form.find('[data-options]').each(function () {
            const choices = [{ id: '', name: 'Tất cả' }, ...options[this.dataset.options]];
            JqxCommon.initDropdown(this, choices, {
                height: 38, placeHolder: 'Tất cả', renderer: render,
                selectionRenderer: (item, index, label) => render(index, label)
            });
        });
        FormCommon.setData(form, defaults);
        form[0].addEventListener('reset', event => {
            event.stopImmediatePropagation();
            resetting = true;
            employee.resetSearch();
            $('#mlOrg-search').val('').trigger('input');
        }, true);
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                FormCommon.setData(form, defaults);
                $('#mlProfiles').prop('checked', false).trigger('change');
            }
            load(1);
        });
        ui = CrudUI.bind('#missingLogs', form);
        form.on('change input treechange', refresh);
        refresh();
    }

    $(async function () {
        try {
            initFilters(await get('getAttendanceMissingLogsOptions'));
        } catch (error) {
            status.text('Không tải được bộ lọc. Hãy tải lại trang.');
            failure(error);
            return;
        }
        $('#mlProfiles').on('change', function () {
            grid.showColumns(profileFields, this.checked);
        });
        result.on('click', '[data-person]', detail);
        excel.on('click', async () => {
            await CrudCommon.withButton(excel, download);
            refresh();
        });
    });
})();
