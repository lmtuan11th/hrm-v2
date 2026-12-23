(() => {
    'use strict';

    const { api, defaults, columns, sorts } = JSON.parse($('#leConfig').text());
    const form = $('#leSearch');
    const excel = $('#leExcel');
    const status = $('#leStatus');
    const result = $('#leResult');
    const grid = ReportGrid.create($('#leGrid'), {
        onPage: page => {
            if (current() && !busy) load(page, report.filters.sort, report.filters.direction);
        },
        onSort: (sort, direction) => { if (current() && !busy) load(1, sort, direction); }
    });
    const profileFields = ['position_name', 'job_title_name', 'employee_type_name', 'employee_group_name', 'location_name'];
    const minutes = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 });
    const decimal = value => value == null ? '—' : minutes.format(value);
    const date = value => value.split('-').reverse().join('/');
    const inputs = () => FormSearch.getData(form);
    let ui;
    let submitted;
    let report;
    let busy = false;
    let resetting = false;

    async function get(action, params) {
        const { data } = await axios.get(api[action], { params });
        if (!data?.success) throw new Error(data?.message || 'Không thể tải dữ liệu đi trễ, về sớm.');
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
            : 'Không có ngày công đã lưu phù hợp với bộ lọc.');
    }

    function draw() {
        const { rows, summary, pagination, warnings, filters } = report;
        const cards = $('#leSummary').empty();
        for (const [label, value] of [
            ['NV có trễ/sớm', summary.employees], ['Ngày vi phạm', summary.days],
            ['Lượt đi trễ', summary.late_count], ['Lượt về sớm', summary.early_count],
            ['Phút đi trễ', decimal(summary.late_minutes)], ['Phút về sớm', decimal(summary.early_minutes)],
            ['Tổng phút', decimal(summary.total_minutes)], ['Dòng đối soát', summary.review]
        ]) {
            cards.append($('<div>').text(label).append($('<strong>').text(value)));
        }
        $('#leBasis').text('Căn cứ thống kê · ' + report.basis_label);
        $('#leWarning').text(warnings.join(' ')).prop('hidden', !warnings.length);
        const gridColumns = Object.entries(columns).map(([field, label]) => {
            const numeric = field === 'total_minutes' || /^(late|early)_min/.test(field);
            const clock = /^(in|out)_time(_root)?$/.test(field);
            const align = numeric || field === 'number' ? 'right' : clock || field === 'work_date' ? 'center' : 'left';
            return ReportGrid.column(field, label, {
                cellsalign: align,
                hidden: profileFields.includes(field) && !$('#leProfiles').prop('checked'),
                sortable: sorts.includes(field),
                render(row) {
                    const value = row[field];
                    let display = value ?? '—';
                    let title = display;
                    let className = '';
                    if (field === 'work_date') display = ReportGrid.date(value);
                    if (clock) {
                        display = ReportGrid.time(value, row.work_date);
                        title = value ? ReportGrid.date(value) + ' ' + value.slice(11) : display;
                    }
                    if (numeric) display = decimal(value);
                    if (field === 'shift_label') title = row.shift_name || '';
                    if (field === 'leave_code') title = row.leave_name || '';
                    if (numeric && value > 0) className = 'le-positive';
                    if (field === 'total_minutes' || field === 'classification_label') {
                        if (row.classification === 'over') className = 'le-high';
                        if (row.classification === 'review') className = 'le-issue';
                    }
                    if (field === 'org_structure_name' && row.history_issue) {
                        className = 'le-issue';
                        title = row.history_issue === 'gap' ? 'Thiếu lịch sử công tác' : 'Lịch sử công tác chồng lấn';
                    }
                    return ReportGrid.cell(display, { title, className, align });
                }
            });
        });
        result.prop('hidden', false);
        grid.render(gridColumns, rows, pagination, { sort: filters.sort, direction: filters.direction });
    }

    async function load(page, sort = 'employee_code', direction = 'ASC') {
        if (busy) return;
        if (report && page > 1 && !current()) return showWarning('Vui lòng tìm kiếm lại.');
        const filters = inputs();
        if (!filters.date_from || !filters.date_to) return showWarning('Vui lòng chọn đủ khoảng ngày.');
        const days = moment(filters.date_to).diff(moment(filters.date_from), 'days');
        if (days < 0 || days >= 31) return showWarning('Kiểm tra thứ tự ngày và giới hạn 31 ngày.');
        busy = true;
        submitted = filters;
        report = null;
        refresh();
        $('#lateEarly [data-crud-count]').text('—');
        ui.loading();
        result.prop('hidden', true);
        try {
            const response = await get('getAttendanceLateEarly', { ...filters, page, sort, direction });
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
        const { sort, direction } = report.filters;
        try {
            const { data, headers } = await axios.get(api.exportAttendanceLateEarly, {
                params: { ...submitted, sort, direction, version: report.version },
                responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) throw new Error('Phản hồi không phải tệp Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            link.download = ['Tre_som', submitted.date_from, submitted.date_to, submitted.minute_basis].join('_') + '.xlsx';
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
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), api.lateEarlyEmployees, 'lateEarly');
        TreeDropdownMulti.init('#leOrg', {
            treeSelector: '#leOrg-tree', searchSelector: '#leOrg-search', clearSelector: '#leOrg-clear',
            checkAllSelector: '#leOrg-check-all', statusSelector: '#leOrg-status', expandSelector: '#leOrg-expand',
            collapseSelector: '#leOrg-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        TreeDropdownMulti.setData('#leOrg', options.orgs);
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
            $('#leOrg-search').val('').trigger('input');
        }, true);
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                FormCommon.setData(form, defaults);
                $('#leProfiles').prop('checked', false).trigger('change');
            }
            load(1);
        });
        ui = CrudUI.bind('#lateEarly', form);
        form.on('change input treechange', refresh);
        refresh();
    }

    $(async function () {
        try {
            initFilters(await get('getAttendanceLateEarlyOptions'));
        } catch (error) {
            status.text('Không tải được bộ lọc. Hãy tải lại trang.');
            failure(error);
            return;
        }
        $('#leProfiles').on('change', function () {
            grid.showColumns(profileFields, this.checked);
        });
        excel.on('click', async () => {
            await CrudCommon.withButton(excel, download);
            refresh();
        });
    });
})();
