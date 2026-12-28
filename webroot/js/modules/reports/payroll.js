(() => {
    'use strict';

    const { api, report, month, states } = JSON.parse($('#payrollReportConfig').text());
    const form = $('#reportFilters');
    const status = $('#reportStatus');
    const grid = ReportGrid.create($('#reportGrid'), {
        onPage: page => load(page),
        onSort: (sort, direction) => load(1, { sort, direction })
    });
    let submitted;
    let sorting = {};
    let revision = 0;
    let resetting = false;
    let options;
    let exactUnit = null;

    function display(value, meta) {
        if (value == null) return '—';
        if (meta.type === 'Date') return ReportGrid.date(value);
        if (meta.type === 'Boolean') return value === '1' ? 'Có' : 'Không';
        if (meta.type === 'Number') {
            return String(value).replace(/^-?\d+/, digits => digits.replace(/\B(?=(\d{3})+(?!\d))/g, ','));
        }
        return value;
    }

    function draw(data) {
        const { columns, rows, totals } = data;
        const fields = Object.entries(columns).map(([key, meta]) => {
            const numeric = meta.type === 'Number';
            return ReportGrid.column(key, meta.label, {
                sortable: report !== 'payslips', cellsalign: numeric ? 'right' : 'left',
                render(row) {
                    const value = display(row[key], meta);
                    let action = null;
                    if (api.detail && row.group_id && ['org_structure_name', 'payroll_group_name', 'employee_name'].includes(key)) {
                        action = { 'data-drill': row.group_id, 'data-currency': row.currency_id ?? '' };
                    }
                    if (api.slip && key === 'availability') action = { 'data-slip': row.id };
                    return ReportGrid.cell(value, { action, align: numeric ? 'right' : 'left' });
                }
            });
        });
        // jqxGrid aggregates can fail for columns outside the visible horizontal range.
        grid.render(fields, rows, data, sorting);
        const summary = $('#reportTotals').empty();
        if (totals.length) {
            for (const total of totals) {
                const values = Object.keys(total).filter(key => columns[key] && key !== 'currency')
                    .map(key => columns[key].label + ' ' + display(total[key], columns[key]));
                $('<div class="fw-bold py-2">').text(['Tổng ' + total.currency, ...values].join(' · ')).appendTo(summary);
            }
        }
        const warnings = [...data.warnings];
        if (submitted.status !== 'Locked') warnings.unshift('Dữ liệu chưa khóa, chỉ dùng để đối soát.');
        $('#reportNotice').text(warnings.join(' ')).prop('hidden', !warnings.length);
        status.text(states[submitted.status] + ' · ' + data.total + ' dòng');
        $('#reportExport').prop('disabled', !data.total);
        $('#payrollReport [data-crud-count]').text(data.total);
    }

    async function load(page, order = sorting) {
        if (!submitted) return;
        const current = ++revision;
        sorting = order;
        status.text('Đang tải…');
        $('#reportExport').prop('disabled', true);
        grid.setEnabled(false);
        try {
            const { data } = await axios.get(api.data, { params: { ...submitted, ...sorting, page } });
            if (current !== revision) return;
            draw(data.data);
            grid.setEnabled(true);
        } catch (error) {
            if (current !== revision) return;
            status.text('Không tải được báo cáo.');
            showError(error.response?.data?.message || 'Không thể tải báo cáo.');
        }
    }

    async function exportReport() {
        const filters = { ...submitted, ...sorting };
        try {
            const { data, headers } = await axios.get(api.export, {
                params: filters, responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) throw new Error('Không nhận được tệp Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            link.download = headers['content-disposition']?.match(/filename="?([\w-]+\.xlsx)/)?.[1] || 'BaoCaoLuong.xlsx';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        } catch (error) {
            let data = error.response?.data;
            if (data instanceof Blob) {
                try { data = JSON.parse(await data.text()); } catch { data = null; }
            }
            showError(data?.message || error.message || 'Không thể xuất Excel.');
        }
    }

    function slipUrl(path, id) {
        const url = new URL(path.replace(/\/0$/, '/' + id), location.href);
        url.searchParams.set('from', submitted.from);
        return url;
    }

    async function showSlip(id) {
        const current = revision;
        try {
            const url = slipUrl(api.slip, id);
            url.searchParams.set('status', submitted.status);
            const { data } = await axios.get(url.href);
            if (current !== revision) return;
            const slip = data.data;
            const modal = $('#payslip');
            const body = modal.find('[data-slip-content]').empty();
            $('<h6>').text(slip.company + ' · ' + slip.month).appendTo(body);
            $('<p>').text([slip.employee_code, slip.employee_name, slip.org_structure_name, slip.position]
                .filter(Boolean).join(' · ')).appendTo(body);
            $('<p>').text(slip.status + (slip.preview ? ' · Chỉ xem trước' : ' · Bản nội bộ HR')).appendTo(body);
            for (const [tab, lines] of Object.entries(slip.groups)) {
                $('<h6 class="border-bottom pb-2 mt-3">').text('Nhóm ' + tab).appendTo(body);
                for (const item of lines) {
                    const row = $('<div class="d-flex justify-content-between gap-3 py-1">').appendTo(body);
                    row.toggleClass('fw-bold', item.bold);
                    $('<span>').text(item.name).appendTo(row);
                    $('<span>').text(display(item.value, item)).appendTo(row);
                }
            }
            if (api.print && !slip.preview) {
                const print = slipUrl(api.print, id);
                modal.find('[data-print]').attr('href', print.href).show();
                print.searchParams.set('download', '1');
                modal.find('[data-download]').attr('href', print.href).show();
            } else {
                modal.find('[data-print], [data-download]').removeAttr('href').hide();
            }
            modal.modal('show');
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xem phiếu lương.');
        }
    }

    $(async function () {
        AttendanceConfigurationFields.init(form);
        $('#report-from, #report-to').jqxDateTimeInput({ formatString: 'MM/yyyy' });
        TreeDropdownSingle.init('#reportOrg', {
            treeSelector: '#reportOrg-tree', searchSelector: '#reportOrg-search', clearSelector: '#reportOrg-clear',
            statusSelector: '#reportOrg-status', expandSelector: '#reportOrg-expand',
            collapseSelector: '#reportOrg-collapse', treeHeight: 210, placeholder: 'Chọn đơn vị'
        });
        const params = new URLSearchParams(location.search);
        const initial = Object.fromEntries(params);
        const reset = () => {
            JqxCommon.setDate('#report-from', month);
            if (report !== 'payslips') JqxCommon.setDate('#report-to', month);
            JqxCommon.setDropdown('#Report-status', 'Locked');
            if (report === 'summary') JqxCommon.setDropdown('#Report-group', 'unit');
        };
        try {
            const { data } = await axios.get(api.options);
            options = data.data;
            TreeDropdownSingle.setData('#reportOrg', options.org_structure_id);
            AttendanceConfigurationFields.options(form, options);
            reset();
            const picker = form.find('[data-employee-lookup]');
            if (picker.length) {
                const employee = EmployeeLookup.init(picker, () => {
                    const url = new URL(api.employees, location.href);
                    url.searchParams.set('from', JqxCommon.getDate('#report-from') || month);
                    return url.href;
                }, 'payroll-report');
                $('#report-from').on('valueChanged', () => employee.bind());
            }
            if (report === 'detail' && initial.from && initial.to) {
                FormCommon.setData(form, initial);
                exactUnit = initial.exact_unit || null;
            }
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải bộ lọc.');
            return;
        }
        form.on('reset', () => { resetting = true; });
        FormSearch.bind(form, () => {
            if (resetting) {
                reset();
                resetting = false;
            }
            submitted = FormSearch.getData(form);
            submitted.status ||= 'Locked';
            if (exactUnit) submitted.exact_unit = exactUnit;
            exactUnit = null;
            load(1, {});
        });
        $('#reportExport').on('click', function () {
            CrudCommon.withButton($(this), exportReport);
        });
        $('#reportGrid').on('click', '[data-slip]', function () {
            CrudCommon.withButton($(this), () => showSlip(this.dataset.slip));
        });
        $('#reportGrid').on('click', '[data-drill]', function () {
            const url = new URL(api.detail, location.href);
            const filters = { ...submitted };
            const key = { unit: 'exact_unit', employee: 'employee_id', group: 'payroll_group_id' }[filters.group || 'unit'];
            filters[key] = this.dataset.drill;
            if (this.dataset.currency) filters.currency_id = this.dataset.currency;
            delete filters.group;
            for (const [name, value] of Object.entries(filters)) {
                if (value) url.searchParams.set(name, value);
            }
            location.assign(url.href);
        });
        form.trigger('submit');
    });
})();
