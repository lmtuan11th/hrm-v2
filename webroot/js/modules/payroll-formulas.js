(() => {
    'use strict';

    const availability = {
        source: 'Có nguồn V2', sample: 'Dữ liệu mẫu', future: 'Phase sau', formula: 'Kết quả công thức',
        service: 'Cần chính sách và hồ sơ đã xác nhận'
    };
    const trial = $('#payrollTrial');
    let api;
    let form;
    let record;
    let viewOnly;
    let variables = [];
    let metadataVersion = 0;
    let revision = 0;

    function prepare(data) {
        if (String(data.is_all_payroll_group) === '1') data.payroll_group_id = null;
        if (String(data.is_get_back) !== '1') data.month_get_back = null;
    }

    function controls() {
        const enabled = field => String(JqxCommon.getDropdown(form.find('[data-field=' + field + ']'))) === '1';
        const shared = enabled('is_all_payroll_group');
        const prior = enabled('is_get_back');
        form.find('[data-field=payroll_group_id]').jqxDropDownList({ disabled: viewOnly || shared });
        form.find('[name=month_get_back]').prop('disabled', viewOnly || !prior);
        form.find('[data-prior-hint]').prop('hidden', !prior);
        const hidden = !enabled('payslip_is_visible');
        form.find('[data-field=payslip_is_bold]').jqxDropDownList({ disabled: viewOnly || hidden });
        form.find('[name=payslip_order_no], [name=payslip_tab_index]').prop('disabled', viewOnly || hidden);
    }

    function insert(expression) {
        if (viewOnly) return;
        const input = form.find('[name=formula]')[0];
        input.setRangeText(expression, input.selectionStart, input.selectionEnd, 'end');
        input.focus();
        $(input).trigger('input');
    }

    function showVariables() {
        const search = form.find('[data-search-variable]').val().trim().toLowerCase();
        const group = form.find('[data-variable-group]').val();
        const list = form.find('[data-variables]').empty();
        for (const item of variables) {
            if (group && item.group !== group) continue;
            if (![item.name, item.label].some(text => text.toLowerCase().includes(search))) continue;
            const row = $('<div class="border-bottom py-2">').appendTo(list);
            $('<button type="button" class="btn btn-link p-0">').text(item.name)
                .prop('disabled', viewOnly).on('click', () => insert('[' + item.name + ']')).appendTo(row);
            $('<span>').text(' · ' + item.label + ' · ' + item.type + ' · ' + (item.unit || '—')).appendTo(row);
            $('<div>').text(item.description).appendTo(row);
            $('<small class="text-muted">').text([
                item.source, 'Mẫu ' + (item.example ?? '—'), availability[item.availability]
            ].join(' · ')).appendTo(row);
        }
        if (!list.children().length) list.text('Không có phần tử phù hợp.');
    }

    async function guidance() {
        const version = ++metadataVersion;
        const draft = FormCommon.getData(form);
        prepare(draft);
        const params = { payroll_group_id: draft.payroll_group_id, index: form.find('[data-history-index]').val() };
        try {
            const { data } = await axios.get(api.getFormulaMetadata, { params });
            if (version !== metadataVersion) return;
            variables = data.data.variables.map(PayrollResultTerms.variable);
            const groups = form.find('[data-variable-group]');
            const selected = groups.val();
            groups.empty().append(new Option('Tất cả nhóm', ''));
            for (const name of new Set(variables.map(item => item.group))) groups.append(new Option(name, name));
            groups.val(selected || '');
            form.find('[data-warnings]').text(data.data.warnings.join(' '));
            showVariables();
            const functions = form.find('[data-functions]').empty();
            for (const [name, syntax, description, sample] of data.data.functions) {
                $('<div>').text(syntax + ' · ' + description + ' ' + sample).appendTo(functions);
            }
            const samples = form.find('[data-samples]').empty();
            for (const [label, expression] of Object.entries(data.data.samples)) {
                const row = $('<div class="mb-2">').appendTo(samples);
                $('<button type="button" class="btn btn-link p-0">').text(label).prop('disabled', viewOnly)
                    .on('click', () => insert(expression)).appendTo(row);
                $('<div>').text(expression).appendTo(row);
            }
        } catch (error) {
            if (version === metadataVersion) {
                form.find('[data-warnings]').text(error.response?.data?.message || 'Không thể tải phần tử.');
            }
        }
    }

    function reset(panel) {
        revision++;
        panel.find('[data-inspection], [data-values], [data-results]').empty();
        panel.find('[data-inputs]').prop('hidden', true);
    }

    function request(panel) {
        if (panel.is(trial)) {
            return { payroll_group_id: JqxCommon.getDropdown(trial.find('[data-field=payroll_group_id]')) };
        }
        const draft = viewOnly ? { ...record } : FormCommon.getData(form);
        prepare(draft);
        if (record.id) draft.id = record.id;
        return { draft };
    }

    function showInputs(panel, result) {
        const info = panel.find('[data-inspection]').empty();
        if (!result.steps.length) {
            info.text('Nhóm chưa có công thức.');
            return;
        }
        $('<strong>').text('Cú pháp hợp lệ').appendTo(info);
        for (const step of result.steps) {
            $('<div>').text(step.code + ' · ' + step.type + ' · Biến ' + (step.variables.join(', ') || '—')
                + ' · Phụ thuộc ' + (step.dependencies.join(', ') || '—')).appendTo(info);
        }
        const values = panel.find('[data-values]').empty();
        for (const item of result.inputs) {
            const label = $('<label class="col-12 col-md-6">').text(item.name + ' · ' + item.type).appendTo(values);
            const field = item.type === 'Boolean'
                ? $('<select class="form-select">').append(new Option('Chọn giá trị', ''), new Option('Đúng', 'true'),
                    new Option('Sai', 'false'))
                : $('<input class="crud-input">').attr('type', item.type === 'Date' ? 'date' : 'text');
            field.attr('data-input', item.name).attr('data-type', item.type).val(String(item.example ?? '')).appendTo(label);
            if (item.type === 'Number') field.attr('inputmode', 'decimal');
        }
        panel.find('[data-inputs]').prop('hidden', false);
    }

    function showResults(panel, steps) {
        const output = panel.find('[data-results]').empty();
        for (const step of steps) {
            const row = $('<div class="border-top py-2">').appendTo(output);
            $('<strong>').text(step.order_no + ' · ' + step.code + ' · ' + step.type).appendTo(row);
            $('<div>').text(step.formula).appendTo(row);
            $('<div>').text(Object.entries(step.inputs).map(([name, value]) => name + ' = ' + value).join(' · ')).appendTo(row);
            $('<div>').addClass(step.status === 'ok' ? 'text-success' : 'text-danger')
                .text(step.status === 'ok' ? 'Thành công · ' + step.result : step.error).appendTo(row);
        }
    }

    async function execute(panel, button, run) {
        await CrudCommon.withButton(button, async () => {
            if (!run) reset(panel);
            const version = ++revision;
            const payload = request(panel);
            const status = panel.find(run ? '[data-results]' : '[data-inspection]');
            status.text(run ? 'Đang tính thử…' : 'Đang kiểm tra…');
            if (run) {
                payload.values = Object.create(null);
                panel.find('[data-input]').each(function () {
                    const { input, type } = this.dataset;
                    payload.values[input] = type === 'Boolean' && this.value !== '' ? this.value === 'true' : this.value;
                });
            }
            try {
                const url = run ? (panel.is(trial) ? api.testSet : api.testFormula) : api.validateFormula;
                const { data } = await axios.post(url, payload);
                if (revision !== version) return;
                if (run) showResults(panel, data.data);
                else showInputs(panel, data.data);
            } catch (error) {
                if (version === revision) status.text(PayrollResultTerms.message(error.response?.data?.message) || 'Không thể kiểm tra công thức.');
            }
        });
    }

    const editor = {
        init(endpoints, container, page) {
            api = endpoints;
            form = container;
            if (trial.length) {
                AttendanceConfigurationFields.init(trial);
                page.on('click', '[data-payroll-test-set]', () => {
                    reset(trial);
                    trial.modal('show');
                });
                trial.on('change', '[data-field=payroll_group_id]', () => reset(trial));
            }
            form.add(trial).on('click', '[data-check], [data-trial], [data-execute]', function () {
                const panel = $(this).closest('#payrollTrial').length ? trial : form;
                execute(panel, $(this), this.hasAttribute('data-execute'));
            });
            form.on('input change', '[name], [data-att-option]', () => reset(form));
            form.on('change', '[data-field=is_get_back], [data-field=is_all_payroll_group], [data-field=payslip_is_visible]', controls);
            form.on('change', '[data-field=payroll_group_id], [data-field=is_all_payroll_group], [data-history-index]', () => {
                if (form.find('[data-help]').prop('open')) guidance();
            });
            form.find('[data-help]').on('toggle', function () {
                if (this.open) guidance();
            });
            form.on('input change', '[data-search-variable], [data-variable-group]', showVariables);
            form.add(trial).on('input change', '[data-input]', function () {
                revision++;
                $(this).closest('section').siblings('[data-results]').empty();
            });
        },
        options(catalogs) {
            if (trial.length) AttendanceConfigurationFields.options(trial, catalogs);
        },
        open(row, mode) {
            record = row;
            viewOnly = mode === 'view';
            reset(form);
            form.find('[data-help]').prop('open', false);
            controls();
        },
        prepare
    };

    $(function () {
        PayrollCatalogUI.init('PayrollFormulas', editor);
    });
})();
