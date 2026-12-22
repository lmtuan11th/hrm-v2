(() => {
    'use strict';

    const { api, defaults, maxDays, report: kind } = JSON.parse($('#arConfig').text());
    const form = $('#arSearch');
    const excel = $('#arExcel');
    const status = $('#arStatus');
    const result = $('#arResult');
    const decimal = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 6 });
    let tab;
    let page;
    const date = value => value.split('-').reverse().join('/');
    const inputs = () => FormSearch.getData(form);
    let ui;
    let submitted;
    let report;
    let busy = false;
    let resetting = false;

    async function get(action, params) {
        const { data } = await axios.get(api[action], { params });
        if (!data?.success) throw new Error(data?.message || 'Không thể tải dữ liệu báo cáo.');
        return data.data;
    }

    function failure(error) {
        showError(error.response?.data?.message || error.message || 'Không thể tải báo cáo.');
    }

    function current() {
        return report && JSON.stringify(submitted) === JSON.stringify(inputs());
    }

    function display(value) {
        if (value == null || value === '') return '—';
        if (typeof value === 'number') return decimal.format(value);
        if (typeof value === 'object') return JSON.stringify(value, null, 2);
        return /^\d{4}-\d\d-\d\d( \d\d:\d\d:\d\d)?$/.test(value)
            ? date(value.slice(0, 10)) + value.slice(10) : value;
    }

    function refresh() {
        const valid = current();
        const any = report && Object.values(report.sheets).some(s => s.total);
        excel.prop('disabled', busy || !valid || !any);
        form.find('[type="submit"], [data-action="reset-search"]').prop('disabled', busy);
        result.find('button').prop('disabled', busy || !valid);
        if (!report || busy) return;
        if (!valid) {
            status.text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
            return;
        }
        const { total } = report.sheets[tab];
        ui.summary(total);
        result.find('[data-step="-1"]').prop('disabled', page <= 1);
        result.find('[data-step="1"]').prop('disabled', page * report.page_size >= total);
        status.text(any ? date(report.from) + ' – ' + date(report.to) + ' · ' + total + ' dòng trong bảng này'
            : 'Không có dữ liệu phù hợp với bộ lọc.');
    }

    function draw() {
        const { sheets, summary, warnings } = report;
        const cards = $('#arSummary').empty();
        for (const [label, value] of Object.entries(summary)) {
            cards.append($('<div>').text(label).append($('<strong>').text(display(value))));
        }
        $('#arWarning').text(warnings.join(' ')).prop('hidden', !warnings.length);
        const tabs = $('#arTabs').empty();
        const grouped = sheets.types && (tab === 'types' || tab === 'employees');
        $('#arGrouping').prop('hidden', !grouped).find('button').each(function () {
            const active = this.dataset.tab === tab;
            $(this).toggleClass('crud-btn-primary', active).toggleClass('crud-btn-outline', !active)
                .attr('aria-pressed', active);
        });
        for (const [id, sheet] of Object.entries(sheets)) {
            if (id === 'types') continue;
            const summaryTab = sheets.types && id === 'employees';
            const active = summaryTab ? grouped : id === tab;
            const title = summaryTab ? 'Tổng hợp' : sheet.title + ' (' + sheet.total + ')';
            tabs.append($('<button type="button" class="nav-link">').attr('data-tab', id)
                .attr('aria-pressed', active).toggleClass('active', active).text(title));
        }
        const { columns, rows, totals, total } = sheets[tab];
        const head = $('<tr>');
        const foot = $('<tr>');
        const keys = Object.keys(columns);
        keys.forEach((key, index) => {
            head.append($('<th scope="col">').text(columns[key]));
            foot.append($('<td>').toggleClass('ar-number', index > 0).text(index ? (totals[key] == null ? '' : display(totals[key])) : 'Tổng cộng'));
        });
        result.find('thead').empty().append(head);
        result.find('tfoot').empty().append(foot).prop('hidden', !total);
        const body = result.find('tbody').empty();
        if (!rows.length) {
            body.append($('<tr>').append($('<td>').attr('colspan', keys.length).text('Không có dòng trong trang này.')));
        }
        rows.forEach((row, index) => {
            const tr = $('<tr>');
            if (row.key) tr.attr('data-index', index);
            keys.forEach(key => {
                const value = row[key];
                const cell = $('<td>').text(display(value)).toggleClass('ar-number', typeof value === 'number');
                if (key === 'employee_name' && row.key) {
                    cell.empty().append($('<button type="button">').text(value || 'Chi tiết'));
                }
                if (['state', 'status', 'verification'].includes(key)) {
                    const ok = ['Đã tính công', 'Đã duyệt', 'Đã xác nhận'].includes(value);
                    cell.empty().append($('<span class="ar-badge">').text(display(value))
                        .addClass(ok ? 'ar-ok' : 'ar-alert'));
                }
                if (key === 'delta' && value) cell.addClass('ar-alert');
                tr.append(cell);
            });
            body.append(tr);
        });
        $('#arPage').text('Trang ' + page + ' / ' + Math.max(1, Math.ceil(total / report.page_size)));
        result.find('.ar-scroll').scrollTop(0).scrollLeft(0);
        result.prop('hidden', !Object.values(sheets).some(s => s.total));
    }

    async function detail() {
        if (busy || !current()) return;
        const { key, person } = report.sheets[tab].rows[Number(this.dataset.index)];
        busy = true;
        refresh();
        status.text('Đang tải chi tiết…');
        try {
            const data = await get('detail', { ...submitted, person, key, tab });
            const body = $('#arDetail .modal-body').empty();
            const section = (title, fields) => {
                body.append($('<h6 class="mt-3">').text(title));
                for (const [label, value] of Object.entries(fields)) {
                    const line = $('<div class="mb-1">').append($('<strong>').text(label + ' · '));
                    line.append($((value && typeof value === 'object') ? '<pre>' : '<span>').text(display(value)));
                    body.append(line);
                }
            };
            const main = {};
            for (const [field, label] of Object.entries(data.columns)) {
                if (field !== 'number') main[label] = data.row[field];
            }
            section(report.sheets[tab].title, main);
            data.sources.forEach((source, i) => section('Nguồn ' + (i + 1), source));
            $('#arDetail').modal('show');
        } catch (error) {
            failure(error);
        } finally {
            busy = false;
            refresh();
        }
    }

    async function load(next, selected = 'detail') {
        if (busy) return;
        if (report && (next > 1 || selected !== 'detail') && !current()) return showWarning('Vui lòng tìm kiếm lại.');
        const filters = inputs();
        if (!filters.date_from || !filters.date_to) return showWarning('Vui lòng chọn đủ khoảng ngày.');
        const days = moment(filters.date_to).diff(moment(filters.date_from), 'days');
        if (days < 0 || days >= maxDays) return showWarning('Kiểm tra thứ tự ngày và giới hạn ' + maxDays + ' ngày.');
        busy = true;
        submitted = filters;
        report = null;
        refresh();
        $('#activityReport [data-crud-count]').text('—');
        ui.loading();
        result.prop('hidden', true);
        try {
            page = next;
            tab = selected;
            report = await get('data', { ...filters, page, tab });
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
        try {
            const { data, headers } = await axios.get(api.export, {
                params: { ...submitted, version: report.version },
                responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) throw new Error('Phản hồi không phải tệp Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            const file = { overtime: 'tang_ca', leaves: 'nghi_phep', duties: 'truc_va_ra_truc' }[kind];
            link.download = ['Bao_cao_' + file, submitted.date_from, submitted.date_to]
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
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), api.employees, 'activityReport');
        TreeDropdownMulti.init('#arOrg', {
            treeSelector: '#arOrg-tree', searchSelector: '#arOrg-search', clearSelector: '#arOrg-clear',
            checkAllSelector: '#arOrg-check-all', statusSelector: '#arOrg-status', expandSelector: '#arOrg-expand',
            collapseSelector: '#arOrg-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        TreeDropdownMulti.setData('#arOrg', options.orgs);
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
            $('#arOrg-search').val('').trigger('input');
        }, true);
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                FormCommon.setData(form, defaults);
            }
            load(1);
        });
        ui = CrudUI.bind('#activityReport', form);
        form.on('change input treechange', refresh);
        refresh();
    }

    $(async function () {
        try {
            initFilters(await get('options'));
        } catch (error) {
            status.text('Không tải được bộ lọc. Hãy tải lại trang.');
            failure(error);
            return;
        }
        result.on('click', '[data-tab]', function () {
            if (current()) load(1, this.dataset.tab);
        });
        result.on('click', '[data-index]', detail);
        result.on('click', '[data-step]', function () {
            if (!current()) return;
            load(page + Number(this.dataset.step), tab);
        });
        excel.on('click', async () => {
            await CrudCommon.withButton(excel, download);
            refresh();
        });
    });
})();
