(() => {
    'use strict';

    const { api, month, states } = JSON.parse($('#contextConfig').text());
    const form = $('#contextSearch');
    const detail = $('#contextDetail');
    const excel = $('[data-export]');
    const show = value => value == null || value === '' ? 'Thiếu' : String(value);
    const money = value => show(value).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const inputStates = { ...states, available: 'Có dữ liệu', not_applicable: 'Không áp dụng' };
    let page = 1;
    let offset = 0;
    let submitted;
    let revision = 0;
    let variables = [];
    let variableGrid;
    let resetting = false;

    const columns = [
        ['employee_code', 'Mã nhân viên', 120], ['employee_name', 'Họ tên', 190],
        ['org_structure_name', 'Bộ phận theo kỳ', 180], ['payroll_group_name', 'Nhóm lương', 145],
        ['payroll_table_name', 'Mẫu bảng lương', 155], ['BasicSalaryNew', 'Lương cơ bản', 160, money],
        ['StdWorkDay', 'Công chuẩn', 110], ['RealWorkDay', 'Công thực tế', 110],
        ['PaidWorkDay', 'Công hưởng lương', 145], ['SalaryInsurance', 'Lương bảo hiểm', 155, money],
        ['status_label', 'Trạng thái dữ liệu', 160]
    ];

    function column([datafield, text, width, format = show]) {
        return {
            datafield, text, width,
            cellsrenderer(row, field, value) {
                const label = format(value);
                return $(GridCommon.textCell(row, field, label)).attr('title', label)[0].outerHTML;
            }
        };
    }

    function filterVariables() {
        const keyword = detail.find('[data-variable-search]').val().trim().toLowerCase();
        const required = detail.find('[data-required]').prop('checked');
        const rows = variables.filter(item => (!required || item.required)
            && [item.name, item.label].some(value => value.toLowerCase().includes(keyword)));
        const fields = [
            ['name', 'Mã phần tử', 205], ['label', 'Tên phần tử', 195], ['value', 'Giá trị thực tế', 150],
            ['type', 'Kiểu', 85], ['unit', 'Đơn vị', 105], ['source', 'Nguồn dữ liệu', 210],
            ['status', 'Trạng thái', 140, value => inputStates[value]], ['note', 'Ghi chú đối soát', 280]
        ];
        const source = new $.jqx.dataAdapter({
            datatype: 'array', localdata: rows, id: 'name',
            datafields: fields.map(([name]) => ({ name, type: 'string' }))
        });
        if (!variableGrid) {
            variableGrid = $('#contextVariables').jqxGrid({
                width: '100%', height: 340, theme: JqxCommon.theme, sortable: true, columnsresize: true,
                altrows: true, pageable: true, pagesize: 20, columns: fields.map(column), source,
                localization: { emptydatastring: 'Không có phần tử phù hợp.' }
            });
        } else {
            variableGrid.jqxGrid({ source });
            variableGrid.jqxGrid('gotopage', 0);
        }
    }

    function renderDetail(data) {
        const v = data.variables;
        const person = detail.find('[data-person]').empty();
        $('<strong>').text([data.employee_code, data.employee_name, data.date_from, data.date_to].join(' · ')).appendTo(person);
        $('<div>').text([states[data.status], 'Ngày vào làm ' + show(v.DateEmployment),
            'Ngày nghỉ việc ' + show(v.DateQuit)].join(' · ')).appendTo(person);
        const notices = detail.find('[data-notices]').empty();
        for (const message of [...data.errors, ...data.warnings]) {
            $('<div class="text-danger">').text(PayrollResultTerms.message(message)).appendTo(notices);
        }
        if (data.missing_variables.length) {
            $('<div class="text-danger">').text('Thiếu đầu vào bắt buộc — ' + data.missing_variables.join(', ')).appendTo(notices);
        }
        const periods = detail.find('[data-periods]').empty();
        function section(title, lines) {
            const group = $('<details class="mt-2 border-bottom pb-2">').appendTo(periods);
            $('<summary class="fw-bold">').text(title).appendTo(group);
            for (const line of lines.length ? lines : ['Chưa có dữ liệu']) $('<div>').text(line).appendTo(group);
        }
        const range = row => row.from + ' – ' + row.to;
        section('Lịch sử công tác', data.work_histories.map(row => [
            range(row), show(row.org_structure_name), show(row.payroll_group_name), show(row.payroll_table_name)
        ].join(' · ')));
        section('Lịch sử mức lương', [
            ...data.grade_periods.map(row => range(row) + ' · Phương thức ' + show(row.name)),
            ...data.salary_periods.map(row => [
                range(row), 'Mốc ' + show(row.index), money(row.amount), 'Hệ số ' + show(row.personal_rate),
                'Công phân bổ ' + show(row.paid_days)
            ].join(' · '))
        ]);
        section('Công chuẩn và công hưởng lương', [
            'Chuẩn ' + show(v.StdWorkDay) + ' · Thực tế ' + show(v.RealWorkDay) + ' · Hưởng lương ' + show(v.PaidWorkDay),
            ...(data.attendance?.formula_days ?? []).map(row => row.date + ' · Công theo công thức ' + row.result)
        ]);
        variables = Object.values(data.variable_sources).map(PayrollResultTerms.variable);
        for (const group of ['Nghỉ phép', 'Tăng ca']) {
            section(group, variables.filter(item => item.group === group && item.status === 'available')
                .map(item => item.label + ' · ' + item.value + ' ' + item.unit));
        }
        section('Trực và ra trực', [
            'Ngày trực ' + show(v.DutyDays) + ' · Ca trực ' + show(v.DutyCount) + ' · Điều chỉnh ' + show(v.DutyAdjustmentDays),
            ...data.duty.map(row => [row.date, row.kind, row.turns + ' ca', row.adjustment + ' công'].join(' · '))
        ]);
        section('Phụ cấp', [...data.allowance_periods.usual, ...data.allowance_periods.unusual].map(row =>
            [range(row), row.element, money(row.amount), row.currency_code, row.requires_rule ? 'Cần quy tắc riêng' : '']
                .filter(Boolean).join(' · ')));
        section('Lương bảo hiểm', data.insurance_periods.map(row =>
            range(row) + ' · ' + money(row.amount) + ' · Hệ số/tỷ lệ ' + show(row.rate)));
        detail.find('[data-variable-search]').val('');
        detail.find('[data-required]').prop('checked', false);
    }

    $(async function () {
        JqxCommon.initDate('#contextMonth', { formatString: 'MM/yyyy', height: 38 });
        JqxCommon.setDate('#contextMonth', month);
        AttendanceConfigurationFields.init(form.find('.crud-advanced'));
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), () => {
            const url = new URL(api.employeeLookup, location.href);
            url.searchParams.set('payroll_month', JqxCommon.getDate('#contextMonth') || '');
            return url.href;
        }, 'payroll-contexts');
        TreeDropdownSingle.init('#contextOrg', {
            treeSelector: '#contextOrg-tree', searchSelector: '#contextOrg-search', clearSelector: '#contextOrg-clear',
            statusSelector: '#contextOrg-status', expandSelector: '#contextOrg-expand',
            collapseSelector: '#contextOrg-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        $('#contextMonth').on('valueChanged', () => employee.bind());
        const actions = api.detail ? [{
            text: 'Chi tiết', datafield: 'actions', width: 80, pinned: true,
            cellsrenderer(row) {
                const item = $('#contextGrid').jqxGrid('getrowdata', row);
                return CrudUI.actionButtons(item?.employee_id, { view: true });
            }
        }] : [];
        const grid = GridCommon.create('#contextGrid', {
            url: api.getList,
            options: { sortable: false, pageable: false, rowsheight: 44 },
            layout: { minHeight: 280, bottomSpacing: 88 },
            columns: [...actions, {
                ...GridCommon.numberColumn(),
                cellsrenderer: row => GridCommon.textCell(row, 'stt', offset + row + 1)
            }, ...columns.map(column)],
            datafields: [{ name: 'employee_id', type: 'number' }, ...columns.map(([name]) => ({ name, type: 'string' }))],
            onLoaded(response) {
                page = response.page;
                offset = (page - 1) * response.page_size;
                const pages = Math.max(1, Math.ceil(response.total / response.page_size));
                $('[data-page]').text('Trang ' + page + '/' + pages);
                $('[data-step="-1"]').prop('disabled', page <= 1);
                $('[data-step="1"]').prop('disabled', page >= pages);
                excel.prop('disabled', !response.total);
                ui.summary(response.total);
            }
        });
        const ui = CrudUI.bind('#payrollContexts', form, () => grid.refreshLayout());
        async function load(target) {
            const current = ++revision;
            ui.loading();
            excel.add('[data-step]').prop('disabled', true);
            const ok = await grid.load({ ...submitted, page: target });
            if (current !== revision) return;
            if (!ok) {
                submitted = null;
                ui.failed();
            }
            grid.refreshLayout();
        }
        form.on('reset', () => { resetting = true; });
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                JqxCommon.setDate('#contextMonth', month);
            }
            const filters = FormSearch.getData(form);
            if (!filters.payroll_month) return showWarning('Vui lòng chọn tháng lương.');
            submitted = filters;
            load(1);
        });
        $('[data-step]').on('click', function () {
            if (submitted) load(page + Number(this.dataset.step));
        });
        $('#contextGrid').on('click', '[data-crud-action=view]', function () {
            if (!submitted || !api.detail) return;
            const current = revision;
            CrudCommon.withButton($(this), async () => {
                try {
                    const { data } = await axios.get(api.detail + '/' + this.dataset.id, {
                        params: { payroll_month: submitted.payroll_month }
                    });
                    if (revision !== current) return;
                    renderDetail(data.data);
                    detail.modal('show');
                } catch (error) {
                    showError(error.response?.data?.message || 'Không thể tải chi tiết.');
                }
            });
        });
        detail.on('shown.bs.modal', filterVariables);
        detail.on('input change', '[data-variable-search], [data-required]', filterVariables);
        excel.on('click', () => CrudCommon.withButton(excel, async () => {
            try {
                const response = await axios.get(api.export, { params: submitted, responseType: 'blob', timeout: 90000 });
                if (!response.headers['content-type']?.includes('spreadsheetml')) throw new Error('Tệp không hợp lệ.');
                const link = document.createElement('a');
                link.href = URL.createObjectURL(response.data);
                link.download = 'payroll-inputs-' + submitted.payroll_month + '.xlsx';
                link.click();
                setTimeout(() => URL.revokeObjectURL(link.href), 1000);
            } catch (error) {
                const body = error.response?.data;
                const data = body instanceof Blob ? await body.text().then(JSON.parse).catch(() => null) : body;
                showError(data?.message || 'Không thể xuất Excel.');
            }
        }));
        try {
            const { data } = await axios.get(api.getOptions);
            AttendanceConfigurationFields.options(form, data.data);
            TreeDropdownSingle.setData('#contextOrg', data.data.org_structure_id);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải danh mục.');
        }
        form.trigger('submit');
    });
})();
