(() => {
    'use strict';

    const config = document.getElementById('hrReportConfig');
    if (!config) return;
    const { api, defaults, report } = JSON.parse(config.textContent);
    const form = $('#reportFilters');
    const status = $('#reportStatus');
    let submitted;
    let sorting = {};
    let revision = 0;
    const grid = ReportGrid.create($('#reportGrid'), {
        onPage: page => load(page),
        onSort: (sort, direction) => load(1, { sort, direction })
    });

    let detailQuery;
    let detailRevision = 0;
    const detailGrid = api.detail ? ReportGrid.create($('#hrDetailGrid'), { onPage: page => loadDetail(page) }) : null;

    function column(field, meta) {
        return ReportGrid.column(field, meta.label, {
            sortable: field !== 'number',
            cellsalign: meta.type === 'Number' ? 'right' : 'left',
            render(row, value) {
                let action;
                if (field === 'employee_code' && api.profile) action = { 'data-profile': row.employee_id };
                if (field === 'contract_no' && api.contract) action = { 'data-contract': row.contract_id };
                if (row.drill && meta.type === 'Number' && field !== 'number' && value !== '—') {
                    action = { 'data-drill': row.drill, 'data-metric': field, 'data-label': meta.label };
                }
                const state = meta.type === 'Status';
                const tone = row.remaining === 0 ? 'today' : row.remaining < 0 ? 'past' : row.remaining <= 7 ? 'soon' : '';
                return ReportGrid.cell(meta.type === 'Date' ? ReportGrid.date(value) : value, {
                    action, className: state ? 'hr-badge ' + tone : '',
                    align: meta.type === 'Number' ? 'right' : 'left'
                });
            }
        });
    }

    function draw(data) {
        const columns = Object.entries(data.columns).map(([key, meta]) => column(key, meta));
        grid.render(columns, data.rows, data, sorting);
        status.text(data.total.toLocaleString('vi-VN') + ' dòng');
        $('#reportNotice').text(data.warnings.join(' ')).prop('hidden', !data.warnings.length);
        const kpis = $('#reportKpis').empty();
        Object.entries(data.kpis).forEach(([key, count]) => {
            $('<div class="hr-kpi">').append($('<i class="feather icon-users" aria-hidden="true">'),
                $('<span>').text(key), $('<strong>').text(count)).appendTo(kpis);
        });
        const summary = $('#reportTotals').empty();
        Object.entries(data.summary).forEach(([key, values]) => {
            const group = $('<div class="hr-summary">').append($('<strong>').text(key)).appendTo(summary);
            Object.entries(values).forEach(([label, count]) => {
                $('<span>').text(label + ' · ' + count).appendTo(group);
            });
        });
        if (data.totals.length) {
            const total = $('<div class="hr-summary hr-total">').append($('<strong>').text('Tổng cộng')).appendTo(summary);
            Object.entries(data.totals[0]).forEach(([field, value]) => {
                const meta = data.columns[field];
                if (meta?.type !== 'Number') return;
                const label = meta.label + ' · ' + (value ?? '—');
                $('<button type="button" class="report-cell-link">').text(label)
                    .attr({ 'data-drill': 'total', 'data-metric': field, 'data-label': meta.label })
                    .prop('disabled', value == null).appendTo(total);
            });
        }
        if (report === 'workforce-structure' && data.total) {
            const chart = $('#hrChart').prop('hidden', false);
            chart.jqxChart({
                title: 'Cơ cấu theo giới tính', description: '', showLegend: true,
                source: data.chart, colorScheme: 'scheme02',
                seriesGroups: [{ type: 'pie', series: [{
                    dataField: 'count', displayText: 'group_name', radius: 65, labelRadius: 75,
                    formatFunction: value => String(value)
                }] }]
            });
        } else {
            $('#hrChart').prop('hidden', true);
        }
        $('#reportExport').prop('disabled', false);
    }

    async function loadDetail(page) {
        const current = ++detailRevision;
        const target = $('#hrDetailStatus').text('Đang tải…');
        detailGrid.setEnabled(false);
        try {
            const { data } = await axios.get(api.detail, { params: { ...detailQuery, page } });
            if (current !== detailRevision) return;
            const result = data.data;
            detailGrid.render(Object.entries(result.columns).map(([field, meta]) => column(field, meta)),
                result.rows, result);
            target.text(result.total + ' dòng');
            detailGrid.setEnabled(true);
        } catch (error) {
            if (current === detailRevision) target.text(error.response?.data?.message || 'Không tải được chi tiết.');
        }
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
            link.download = headers['content-disposition']?.match(/filename="?([\w-]+\.xlsx)/)?.[1] || 'BaoCaoNhanSu.xlsx';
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

    $(async function () {
        AttendanceConfigurationFields.init(form);
        TreeDropdownSingle.init('#reportOrg', {
            treeSelector: '#reportOrg-tree', searchSelector: '#reportOrg-search', clearSelector: '#reportOrg-clear',
            statusSelector: '#reportOrg-status', expandSelector: '#reportOrg-expand',
            collapseSelector: '#reportOrg-collapse', treeHeight: 210, placeholder: 'Chọn đơn vị'
        });
        const reset = () => FormCommon.setData(form, defaults);
        try {
            const { data } = await axios.get(api.options);
            TreeDropdownSingle.setData('#reportOrg', data.data.org_structure_id);
            AttendanceConfigurationFields.options(form, data.data);
            const picker = form.find('[data-employee-lookup]');
            if (picker.length) EmployeeLookup.init(picker, api.employees, 'hr-report');
            reset();
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải bộ lọc.');
            return;
        }
        let resetting = false;
        form.on('reset', () => { resetting = true; });
        FormSearch.bind(form, () => {
            if (resetting) reset();
            resetting = false;
            submitted = FormSearch.getData(form);
            load(1, {});
        });
        $('#reportExport').on('click', function () {
            CrudCommon.withButton($(this), exportReport);
        });
        $('#hrReport').on('click', '[data-drill]', function () {
            const { drill, metric, label } = this.dataset;
            detailQuery = { ...submitted, drill, metric };
            $('#hrDetailTitle').text('Danh sách nhân viên · ' + label);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hrDetail')).show();
            loadDetail(1);
        });
        $('#hrReport').on('click', '[data-profile], [data-contract]', function () {
            const type = this.dataset.profile ? 'profile' : 'contract';
            const id = this.dataset[type];
            if (api[type] && /^\d+$/.test(id)) window.open(api[type].replace(/0$/, id), '_blank', 'noopener');
        });
        form.trigger('submit');
    });
})();
