(() => {
    'use strict';

    const page = '#pageDutyCreditRules';
    const search = '#formSearchDutyCreditRules';
    const form = '#formDutyCreditRule';
    const gridSelector = '#gridDutyCreditRules';
    const $modal = $('#modalDutyCreditRule');
    const $save = $modal.find('.btn-crud-save');
    const $creditKind = $modal.find('[data-field="credit_kind"]');
    const fields = AttendanceConfigurationFields;
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let grid;
    let ui;
    let opening = false;
    let mode;
    let editingId;
    let original = {};
    let filters = {};
    let version = 0;
    let catalogRequest;
    let labels;
    let defaults;

    $(function () {
        ({ api, permissions, labels, defaults } = JSON.parse($('#DutyCreditRulesConfig').text()));
        fields.init(form);
        fields.init(search);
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
                { text: 'Chính sách', datafield: 'policy_name', minwidth: 175, cellsrenderer: GridCommon.textCell },
                { text: 'Loại ngày trực', datafield: 'day_type', minwidth: 155, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'day_type') },
                { text: 'Buổi trực', datafield: 'duty_mask', minwidth: 145, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'period') },
                { text: 'Hiệu lực từ', datafield: 'date_effective', minwidth: 115, cellsrenderer: GridCommon.textCell },
                { text: 'Kiểu ra trực', datafield: 'rest_type', minwidth: 110, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'rest') },
                { text: 'Buổi thực làm', datafield: 'worked_mask', minwidth: 110, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'worked') },
                { text: 'Công mục tiêu', datafield: 'target_paid_days', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Diễn giải', datafield: 'description', minwidth: 175, cellsrenderer: GridCommon.textCell },
            ],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'policy_name', type: 'string' },
                { name: 'day_type', type: 'string' },
                { name: 'duty_mask', type: 'string' },
                { name: 'date_effective', type: 'string' },
                { name: 'rest_type', type: 'string' },
                { name: 'worked_mask', type: 'string' },
                { name: 'target_paid_days', type: 'string' },
                { name: 'description', type: 'string' },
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
            editingId = id;
            if ($creditKind.length) record.credit_kind = record.day_type ? 'Duty' : 'Rest';
            fields.bind(form, options, record, mode === 'view');
            if ($creditKind.length) {
                $creditKind.jqxDropDownList({ disabled: mode !== 'add' });
                showScope(record.credit_kind);
            }
            original = FormCommon.getData(form);
            fields.errors(form);
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text((({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode]) + ' · Quy tắc công trực và ra trực');
            $modal.modal('show');
        } catch (error) {
            opening = false;
            showError(error.response?.data?.message || error.message || 'Không thể tải bản ghi.');
        }
    }

    const directFields = ['day_type', 'duty_mask', 'date_effective'];
    const restFields = ['rest_type', 'worked_mask'];

    function showScope(kind) {
        const active = kind === 'Duty' ? directFields : restFields;
        $modal.find('[data-field]').each(function () {
            const field = this.dataset.field;
            if (directFields.includes(field) || restFields.includes(field)) {
                $(this).closest('.crud-field').toggle(active.includes(field));
            }
        });
    }

    async function save() {
        const adding = mode === 'add';
        if ($save.prop('disabled') || mode === 'view' || !permissions[adding ? 'create' : 'edit']) return;
        const current = FormCommon.getData(form);
        const kind = $creditKind.length ? JqxCommon.getDropdown($creditKind) : 'Rest';
        if (!Object.hasOwn(labels.credit_kind, kind)) {
            showWarning('Vui lòng chọn nhóm quy tắc.');
            return;
        }
        delete current.credit_kind;
        for (const field of (kind === 'Duty' ? restFields : directFields)) delete current[field];
        const required = kind === 'Duty' ? directFields : restFields;
        const missing = required.filter(field => current[field] == null || current[field] === '');
        if (missing.length) {
            fields.errors(form, Object.fromEntries(missing.map(field => [field, 'Vui lòng chọn giá trị.'])));
            return;
        }
        const data = adding ? current : Object.fromEntries(Object.entries(current).filter(([field, value]) => value !== original[field]));
        if (!Object.keys(data).length) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }
        fields.errors(form);
        const saved = await CrudCommon.withButton($save, async () => {
            const label = $save.html();
            $save.text('Đang lưu…').attr('aria-busy', 'true');
            try {
                const { data: response } = await (adding ? axios.post(api.add, data) : axios.put(api.edit + '/' + editingId, data));
                if (!response?.success) {
                    fields.errors(form, response?.errors);
                    showError(response?.message || 'Không thể lưu bản ghi.');
                    return false;
                }
                showSuccess(response.message || 'Đã lưu bản ghi.');
                return true;
            } catch (error) {
                fields.errors(form, error.response?.data?.errors);
                showError(error.response?.data?.message || 'Không thể lưu bản ghi.');
                return false;
            } finally {
                $save.html(label).removeAttr('aria-busy');
            }
        });
        if (saved) {
            $modal.modal('hide');
            await load(!adding);
        }
    }

    async function remove(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;
        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete()) return;
            const { data } = await axios.delete(api.delete + '/' + id);
            if (!data?.success) throw new Error(data?.message || 'Không thể xóa bản ghi.');
            showSuccess(data.message || 'Đã xóa bản ghi.');
            await load(true);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa bản ghi.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        $creditKind.on('select', event => {
            const kind = event.args?.item?.value;
            if (opening || mode !== 'add' || !Object.hasOwn(labels.credit_kind, kind)) return;
            const inactive = kind === 'Duty' ? restFields : directFields;
            FormCommon.setData(form, Object.fromEntries(inactive.map(field => [field, null])));
            fields.errors(form);
            showScope(kind);
        });
        $(page).on('click', '[data-crud-action="add"]', () => open('add'));
        $(gridSelector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'view' || action === 'edit') open(action, id);
            if (action === 'delete') remove(id);
        });
        $modal.on('shown.bs.modal', () => {
            opening = false;
            $save.prop('disabled', mode === 'view');
        });
        $modal.on('hide.bs.modal', event => {
            if ($save.attr('aria-busy') === 'true') event.preventDefault();
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
    }
})();
