(() => {
    'use strict';

    const { api, defaults } = JSON.parse($('#leConfig').text());
    const form = $('#leSearch');
    const excel = $('#leExcel');
    const status = $('#leStatus');
    const result = $('#leResult');
    const headings = result.find('th');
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
        excel.prop('disabled', busy || !valid || !report?.pagination.total);
        form.find('[type="submit"], [data-action="reset-search"]').prop('disabled', busy);
        result.find('button').prop('disabled', busy || !valid);
        if (!report || busy) return;
        if (!valid) {
            status.text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
            return;
        }
        const { page, pages, total } = report.pagination;
        ui.summary(total);
        result.find('[data-step="-1"]').prop('disabled', page <= 1);
        result.find('[data-step="1"]').prop('disabled', page >= pages);
        status.text(total
            ? date(submitted.date_from) + ' – ' + date(submitted.date_to) + ' · ' + total + ' dòng ngày công'
            : 'Không có ngày công đã lưu phù hợp với bộ lọc.');
    }

    function timeCell(cell, value, day) {
        if (!value) return;
        const offset = moment(value.slice(0, 10)).diff(moment(day), 'days');
        const suffix = offset ? ' (' + (offset > 0 ? '+' : '') + offset + ')' : '';
        cell.text(value.slice(11, 16) + suffix).attr('title', date(value.slice(0, 10)) + ' ' + value.slice(11));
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
        headings.removeAttr('aria-sort').filter(function () {
            return this.dataset.column === filters.sort;
        }).attr('aria-sort', filters.direction === 'ASC' ? 'ascending' : 'descending');
        const body = result.find('tbody').empty();
        for (const row of rows) {
            const tr = $('<tr>');
            headings.each(function () {
                const field = this.dataset.column;
                const value = row[field];
                const cell = $('<td>').text(value ?? '—');
                if (field === 'work_date') cell.text(date(value));
                if (/^(in|out)_time(_root)?$/.test(field)) timeCell(cell, value, row.work_date);
                if (field === 'total_minutes' || /^(late|early)_min/.test(field)) {
                    cell.text(decimal(value)).addClass('le-number');
                    if (value > 0) cell.addClass('le-positive');
                }
                if (field === 'total_minutes' || field === 'classification_label') {
                    if (row.classification === 'over') cell.addClass('le-high');
                    if (row.classification === 'review') cell.addClass('le-issue');
                }
                if (field === 'shift_label') cell.attr('title', row.shift_name || '');
                if (field === 'leave_code') cell.attr('title', row.leave_name || '');
                if (field === 'org_structure_name' && row.history_issue) {
                    cell.addClass('le-issue').attr('title', row.history_issue === 'gap'
                        ? 'Thiếu lịch sử công tác' : 'Lịch sử công tác chồng lấn');
                }
                tr.append(cell);
            });
            body.append(tr);
        }
        $('#lePage').text('Trang ' + pagination.page + ' / ' + pagination.pages);
        result.find('.le-scroll').scrollTop(0);
        result.prop('hidden', !pagination.total);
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
            report = await get('getAttendanceLateEarly', { ...filters, page, sort, direction });
            draw();
        } catch (error) {
            report = null;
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
            result.toggleClass('le-expanded', this.checked);
        });
        result.on('click', '[data-sort]', function () {
            if (!current()) return;
            const key = this.dataset.sort;
            const reverse = report.filters.sort === key && report.filters.direction === 'ASC';
            load(1, key, reverse ? 'DESC' : 'ASC');
        });
        result.on('click', '[data-step]', function () {
            if (!current()) return;
            load(report.pagination.page + Number(this.dataset.step), report.filters.sort, report.filters.direction);
        });
        excel.on('click', async () => {
            await CrudCommon.withButton(excel, download);
            refresh();
        });
    });
})();
