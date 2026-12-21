(() => {
    'use strict';

    const { api, defaults } = JSON.parse($('#ioConfig').text());
    const form = $('#ioSearch');
    const excel = $('#ioExcel');
    const status = $('#ioStatus');
    const result = $('#ioResult');
    const headings = result.find('th');
    const hours = new Intl.NumberFormat('vi-VN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const decimal = value => value == null ? '—' : hours.format(value);
    const date = value => value.split('-').reverse().join('/');
    const inputs = () => FormSearch.getData(form);
    let ui;
    let submitted;
    let report;
    let busy = false;
    let resetting = false;

    async function get(action, params) {
        const { data } = await axios.get(api[action], { params });
        if (!data?.success) throw new Error(data?.message || 'Không thể tải dữ liệu giờ vào/ra.');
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
        excel.prop('disabled', busy || !valid || !report?.summary.rows);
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
        const cards = $('#ioSummary').empty();
        for (const [label, value] of [
            ['Nhân viên', summary.employees], ['Dòng ngày công', summary.rows],
            ['Tổng số giờ', decimal(summary.work_hours)], ['Dòng hợp lệ', summary.valid],
            ['Dòng thiếu log', summary.missing], ['Dòng thủ công', summary.manual]
        ]) {
            cards.append($('<div>').text(label).append($('<strong>').text(value)));
        }
        $('#ioWarning').text(warnings.join(' ')).prop('hidden', !warnings.length);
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
                if (field === 'in_time' || field === 'out_time') timeCell(cell, value, row.work_date);
                if (field === 'work_hours' || field === 'shift_hours') cell.text(decimal(value)).addClass('io-number');
                if (field === 'shift_code') cell.attr('title', row.shift_name || '');
                if (field === 'leave_code') cell.attr('title', row.leave_name || '');
                if (field === 'status_label' && /^(missing_|review)/.test(row.attendance_status)) cell.addClass('io-issue');
                if (field === 'org_structure_name' && row.history_issue) {
                    cell.addClass('io-issue').attr('title', row.history_issue === 'gap'
                        ? 'Thiếu lịch sử công tác' : 'Lịch sử công tác chồng lấn');
                }
                tr.append(cell);
            });
            body.append(tr);
        }
        $('#ioPage').text('Trang ' + pagination.page + ' / ' + pagination.pages);
        result.find('.io-scroll').scrollTop(0);
        result.prop('hidden', !summary.rows);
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
        $('#inOut [data-crud-count]').text('—');
        ui.loading();
        result.prop('hidden', true);
        try {
            report = await get('getAttendanceInOut', { ...filters, page, sort, direction });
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
        const layout = $('#ioLayout').val();
        const { sort, direction } = report.filters;
        try {
            const { data, headers } = await axios.get(api.exportAttendanceInOut, {
                params: { ...submitted, sort, direction, layout, version: report.version },
                responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) throw new Error('Phản hồi không phải tệp Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            link.download = ['Gio_vao_ra', submitted.date_from, submitted.date_to, layout].join('_') + '.xlsx';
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
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), api.inOutEmployees, 'inOut');
        TreeDropdownMulti.init('#ioOrg', {
            treeSelector: '#ioOrg-tree', searchSelector: '#ioOrg-search', clearSelector: '#ioOrg-clear',
            checkAllSelector: '#ioOrg-check-all', statusSelector: '#ioOrg-status', expandSelector: '#ioOrg-expand',
            collapseSelector: '#ioOrg-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        TreeDropdownMulti.setData('#ioOrg', options.orgs);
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
            $('#ioOrg-search').val('').trigger('input');
        }, true);
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                FormCommon.setData(form, defaults);
                $('#ioLayout').val('vertical');
            }
            load(1);
        });
        ui = CrudUI.bind('#inOut', form);
        form.on('change input treechange', refresh);
        refresh();
    }

    $(async function () {
        try {
            initFilters(await get('getAttendanceInOutOptions'));
        } catch (error) {
            status.text('Không tải được bộ lọc. Hãy tải lại trang.');
            failure(error);
            return;
        }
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
