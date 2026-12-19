(() => {
    'use strict';

    const page = '#pageDutyDailyAdjustments';
    const search = '#formSearchDutyDailyAdjustments';
    const form = '#formDutyDailyAdjustment';
    const gridSelector = '#gridDutyDailyAdjustments';
    const $modal = $('#modalDutyDailyAdjustment');
    const $save = $modal.find('.btn-crud-save');
    const fields = AttendanceConfigurationFields;
    let api;
    let permissions;
    let grid;
    let ui;
    let opening = false;
    let mode;
    let filters = {};
    let version = 0;
    let catalogRequest;
    let labels;
    let defaults;

    $(function () {
        ({ api, permissions, labels, defaults } = JSON.parse($('#DutyDailyAdjustmentsConfig').text()));
        fields.init(form);
        fields.init(search);
        EmployeeLookup.init($(search).find('[data-employee-lookup]'), api.employeeLookup, 'duty-daily-adjustments');
        catalogs().then(options => {
            fields.options(search, options);
        }).catch(error => {
            showError(error.response?.data?.message || error.message || 'Không thể tải bộ lọc.');
        });
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            },
                GridCommon.numberColumn(),
                { text: 'Nhân viên', datafield: 'employee_name', minwidth: 175, cellsrenderer: GridCommon.textCell },
                { text: 'Ngày điều chỉnh', datafield: 'work_date', minwidth: 136, cellsrenderer: dateCell },
                { text: 'Mã lịch trực', datafield: 'source_duty_ids', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Buổi trực', datafield: 'verified_mask', minwidth: 135, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'period') },
                { text: 'Mã quy tắc', datafield: 'duty_credit_rule_id', minwidth: 100, cellsrenderer: GridCommon.textCell },
                { text: 'Mã đăng ký ra trực', datafield: 'duty_rest_id', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Chính sách', datafield: 'policy_name', minwidth: 175, cellsrenderer: GridCommon.textCell },
                { text: 'Buổi thực làm', datafield: 'worked_mask', minwidth: 110, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'worked') },
                { text: 'Công gốc', datafield: 'base_paid_days', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Công mục tiêu', datafield: 'target_paid_days', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Chênh lệch công', datafield: 'adjustment_paid_days', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Thời điểm tính', datafield: 'calculated_at', minwidth: 180, cellsrenderer: dateCell },
            ],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'employee_name', type: 'string' },
                { name: 'work_date', type: 'string' },
                { name: 'source_duty_ids', type: 'string' },
                { name: 'verified_mask', type: 'string' },
                { name: 'duty_credit_rule_id', type: 'string' },
                { name: 'duty_rest_id', type: 'string' },
                { name: 'policy_name', type: 'string' },
                { name: 'worked_mask', type: 'string' },
                { name: 'base_paid_days', type: 'string' },
                { name: 'target_paid_days', type: 'string' },
                { name: 'adjustment_paid_days', type: 'string' },
                { name: 'calculated_at', type: 'string' },
            ],
            options: { rowsheight: 44, localization: { emptydatastring: 'Không có bản ghi phù hợp.' } },
            layout: { minHeight: 300, bottomSpacing: 30 }
        });
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        FormSearch.bind(search, () => {
            filters = FormSearch.getData(search);
            load();
        });
        bindEvents();
        load();
    });

    function dateCell(row, field, value) {
        const display = /^\d{4}-\d{2}-\d{2}/.test(value)
            ? value.slice(8, 10) + '/' + value.slice(5, 7) + '/' + value.slice(0, 4) + value.slice(10)
            : '';
        return GridCommon.textCell(row, field, display);
    }

    function labeledCell(row, field, value, kind) {
        const items = labels[kind];
        const display = Object.hasOwn(items, value) ? items[value] : '';
        return GridCommon.textCell(row, field, display);
    }

    async function load(keepPage = false) {
        const loading = ++version;
        const $grid = $(gridSelector);
        const current = $grid.jqxGrid('getpaginginformation').pagenum;
        ui.loading();
        const success = await grid.load(filters, !keepPage);
        if (loading !== version) return;
        if (success) {
            if (keepPage) {
                const last = Math.max(0, $grid.jqxGrid('getpaginginformation').pagescount - 1);
                $grid.jqxGrid('gotopage', Math.min(current, last));
            }
            ui.summary($grid.jqxGrid('getrows').length);
        } else {
            ui.failed();
        }
        grid.refreshLayout();
    }

    function catalogs() {
        catalogRequest ??= axios.get(api.options).then(({ data }) => {
            if (!data?.success) throw new Error(data?.message || 'Không thể tải danh mục.');
            return data.data;
        }).catch(error => {
            catalogRequest = null;
            throw error;
        });
        return catalogRequest;
    }

    async function open(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || $modal.hasClass('show')) return;
        opening = true;
        try {
            const options = await catalogs();
            let record = { ...defaults };
            if (id !== null) {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải bản ghi.');
                record = data.data;
            }
            mode = nextMode;
            fields.bind(form, options, record, mode === 'view');
            fields.errors(form);
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text((({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode]) + ' · Đối soát công trực');
            $modal.modal('show');
        } catch (error) {
            opening = false;
            showError(error.response?.data?.message || error.message || 'Không thể tải bản ghi.');
        }
    }

    function bindEvents() {
        $(gridSelector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'view') open(action, id);
        });
        $modal.on('shown.bs.modal', () => {
            opening = false;
            $save.prop('disabled', mode === 'view');
        });
        $modal.on('hide.bs.modal', event => {
            if ($save.attr('aria-busy') === 'true') event.preventDefault();
        });
        $(form).on('submit', event => event.preventDefault());
    }
})();
