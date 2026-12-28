(() => {
    'use strict';

    const { api, month, analysis, analysisTypes } = JSON.parse($('#productConfig').text());
    const form = $('#productFilters');
    const modal = $('#productDetail');
    const grid = $('#productGrid');
    const save = modal.find('[data-save]');
    const bonusFields = { CurrencyId: 'Tiền tệ', KPIMonthFinalResult: 'Điểm KPI cá nhân' };
    const resultLabel = analysis ? 'kết quả phân tích' : 'bảng thưởng';
    const money = value => String(value).replace(/^-?\d+/, digits => digits.replace(/\B(?=(\d{3})+(?!\d))/g, ','));
    const columns = analysis ? [
        ['analysis_type', 'Cấp tổng hợp', 180], ['employee_code', 'Mã nhân viên', 130], ['employee_name', 'Họ tên', 175],
        ['amount2', 'Khối lượng công việc', 175], ['amount1', 'Tiền theo khối lượng', 175],
        ['paid_work_hours', 'Giờ hưởng lương', 150], ['efficiency', 'Hiệu suất', 120],
        ['efficiency_request', 'Định mức hiệu suất', 160],
        ...Array.from({ length: 6 }, (_, i) => ['efficiency_week' + (i + 1), 'Tuần ' + (i + 1), 110])
    ] : [
        ['employee_code', 'Mã nhân viên', 130], ['employee_name', 'Họ tên', 175],
        ['payroll_bonus_name', 'Khoản thưởng', 185], ['status', 'Hình thức', 160],
        ['payroll_month', 'Kỳ nhận', 130], ['amount1', 'Tổng thưởng', 160], ['currency_id', 'Tiền tệ', 110]
    ];
    const items = analysis ? [
        ['id', 'ID bản ghi', 100], ['work_date', 'Ngày làm việc', 155], ['product_code', 'Mã công việc', 140],
        ['revision_no', 'Phiên bản đơn giá', 160], ['quantity', 'Khối lượng công việc', 175],
        ['price', 'Đơn giá / đơn vị', 145], ['amount1', 'Tiền theo khối lượng', 175],
        ['formula_amount1', 'Công thức tính tiền', 230]
    ] : [
        ['code', 'Mã', 160], ['name', 'Tên phần tử', 180], ['formula', 'Công thức', 340], ['result', 'Kết quả', 170]
    ];
    let currencies = {};
    let page = 1;
    let submitted;
    let pending = false;
    let preview;
    let resetting = false;

    function column([datafield, text, width]) {
        return {
            datafield, text, width,
            cellsrenderer(row, key, value) {
                let label = value == null || value === '' ? '—' : value;
                if (key === 'analysis_type') label = analysisTypes[value] ?? label;
                if (key === 'currency_id') label = currencies[value] ?? label;

                if (key === 'amount1') label = money(label);
                return GridCommon.textCell(row, key, label);
            }
        };
    }

    function render(selector, fields, rows) {
        const widget = $(selector);
        const source = new $.jqx.dataAdapter({
            datatype: 'array', localdata: rows, datafields: fields.map(([name]) => ({ name, type: 'string' }))
        });
        if (widget.hasClass('jqx-grid')) {
            widget.jqxGrid({ source });
            widget.jqxGrid('gotopage', 0);
            return;
        }
        widget.jqxGrid({
            width: '100%', height: 260, source, theme: JqxCommon.theme, columns: fields.map(column),
            columnsresize: true, pageable: true, pagesize: 10, sortable: true
        });
    }

    async function open(filters, id = null) {
        if (pending) return;
        pending = true;
        try {
            const { data } = id ? await axios.get(api.detail + '/' + id, { params: filters })
                : await axios.post(api.preview, filters);
            const result = data.data;
            preview = id ? null : { ...filters, token: result.token };
            save.toggle(Boolean(preview));
            const warnings = (result.warnings || []).map(PayrollResultTerms.message);
            if (analysis && preview) {
                warnings.push('Khi lưu, hệ thống cập nhật kết quả của cả đơn vị trong tháng đã chọn.');
            }
            modal.find('[data-message]').text(warnings.join(' · '));
            const details = !analysis && id ? result.items.map(item => ({
                ...item,
                name: bonusFields[item.code] ?? item.name,
                result: item.code === 'CurrencyId' ? currencies[item.result] ?? item.result : item.result
            })) : result.items;
            modal.one('shown.bs.modal', () => {
                render('#productSummary', columns, result.summaries);
                render('#productItems', items, details);
            });
            modal.modal('show');
        } catch (error) {
            showError(PayrollResultTerms.message(error.response?.data?.message) || 'Không thể tải ' + resultLabel + '.');
        } finally {
            pending = false;
        }
    }

    $(async function () {
        AttendanceConfigurationFields.init(form);
        $('#productMonth, #productTransfer').jqxDateTimeInput({ formatString: 'MM/yyyy' });
        $('#productMode').on('change', function () {
            const transfer = JqxCommon.getDropdown(this) === 'Transfer';
            form.find('[data-transfer]').prop('hidden', !transfer);
            if (!transfer) JqxCommon.setDate('#productTransfer', null);
        });
        JqxCommon.setDate('#productMonth', month);
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), () => {
            const url = new URL(api.employeeLookup, location.href);
            url.searchParams.set('payroll_month', JqxCommon.getDate('#productMonth') || '');
            return url.href;
        }, 'product-calculation');
        $('#productMonth').on('valueChanged', () => employee.bind());
        TreeDropdownSingle.init('#productUnit', {
            treeSelector: '#productUnit-tree', searchSelector: '#productUnit-search', clearSelector: '#productUnit-clear',
            statusSelector: '#productUnit-status', expandSelector: '#productUnit-expand',
            collapseSelector: '#productUnit-collapse', treeHeight: 210, placeholder: 'Chọn đơn vị'
        });
        AttendanceConfigurationFields.options(form);
        const list = GridCommon.create('#productGrid', {
            url: api.getList, options: { pageable: false }, layout: { minHeight: 280, bottomSpacing: 85 },
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 90, pinned: true, sortable: false,
                cellsrenderer: row => CrudUI.actionButtons(grid.jqxGrid('getrowdata', row)?.id, { view: true })
            }, GridCommon.numberColumn(), ...columns.map(column)],
            datafields: [{ name: 'id', type: 'number' }, ...columns.map(([name]) => ({ name, type: 'string' }))],
            onLoaded(data) {
                page = data.page;
                const pages = Math.max(1, Math.ceil(data.total / data.page_size));
                $('[data-status]').text('Trang ' + page + '/' + pages);
                $('[data-page="-1"]').prop('disabled', page <= 1);
                $('[data-page="1"]').prop('disabled', page >= pages);
                ui.summary(data.total);
            }
        });
        const ui = CrudUI.bind('#productCalculation', form, () => list.refreshLayout());
        const load = target => list.load({ ...submitted, page: target });
        function filters() {
            const values = FormSearch.getData(form);
            if (!values.payroll_month || (analysis && !values.org_structure_id)) {
                showWarning(analysis ? 'Chọn tháng lương và đơn vị để phân tích.' : 'Chọn kỳ gốc của bảng thưởng.');
                return null;
            }
            return values;
        }
        form.on('reset', () => { resetting = true; });
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                JqxCommon.setDate('#productMonth', month);
            }
            const values = filters();
            if (!values) return;
            submitted = values;
            load(1);
        });
        $('[data-page]').on('click', function () { load(page + Number(this.dataset.page)); });
        grid.on('click', '[data-crud-action=view]', function () { open(submitted, this.dataset.id); });
        form.on('click', '[data-preview]', () => {
            const values = filters();
            if (!values) return;
            if (!analysis && (!values.employee_id || !values.mode || !values.currency_id
                || (values.mode === 'Transfer' && !values.transfer_month))) {
                showWarning('Chọn nhân viên, hình thức thưởng và tiền tệ. Nếu chuyển kỳ, chọn tháng nhận thưởng.');
                return;
            }
            open(values);
        });
        save.on('click', () => CrudCommon.withButton(save, async () => {
            if (!preview || !await CrudCommon.confirmAction('Lưu ' + resultLabel + ' đã xem trước?')) return;
            try {
                const { data } = await axios.post(api.calculate, preview);
                modal.modal('hide');
                submitted = { ...preview };
                delete submitted.token;
                preview = null;
                if (data.data.warnings?.length) showWarning(data.data.warnings.map(PayrollResultTerms.message).join(' · '));
                else showSuccess('Đã lưu ' + resultLabel + '.');
                await load(1);
            } catch (error) {
                showError(PayrollResultTerms.message(error.response?.data?.message)
                    || 'Không thể lưu ' + resultLabel + '. Vui lòng xem trước lại.');
            }
        }));
        try {
            const { data } = await axios.get(api.getOptions);
            TreeDropdownSingle.setData('#productUnit', data.data.org_structure_id);
            if (!analysis) {
                currencies = Object.fromEntries(data.data.currency_id.map(row => [row.id, row.code]));
                AttendanceConfigurationFields.options(form, data.data);
                form.trigger('submit');
            }
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải đơn vị.');
        }
    });
})();
