(() => {
    'use strict';

    const page = '#pageLeaveTypes';
    const search = '#formSearchLeaveTypes';
    const form = '#formLeaveType';
    const gridSelector = '#gridLeaveTypes';
    const $modal = $('#modalLeaveType');
    const $save = $modal.find('.btn-crud-save');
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

    $(function () {
        ({ api, permissions } = JSON.parse($('#LeaveTypesConfig').text()));
        fields.init(form);
        fields.init(search);
        fields.options(search);
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            },
                { text: 'Mã', datafield: 'code', minwidth: 120, cellsrenderer: GridCommon.textCell },
                { text: 'Tên loại phép', datafield: 'name', minwidth: 200, cellsrenderer: GridCommon.textCell },
                { text: 'Mã nhóm nghỉ', datafield: 'leave_type', minwidth: 125, cellsrenderer: GridCommon.textCell },
                { text: 'Tỷ lệ công ty', datafield: 'company_rate', minwidth: 120, cellsrenderer: GridCommon.textCell },
                { text: 'Tỷ lệ bảo hiểm', datafield: 'insurance_rate', minwidth: 120, cellsrenderer: GridCommon.textCell },
                { text: 'Loại ngày lễ', datafield: 'remove_holiday', minwidth: 110,
                    cellsrenderer: (row, field, value) => GridCommon.textCell(row, field, String(value ?? '') === '' ? '' : (Number(value) === 1 ? 'Có' : 'Không'))
                },
                { text: 'Ghi chú', datafield: 'description', minwidth: 145, cellsrenderer: GridCommon.textCell },
            ],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'code', type: 'string' },
                { name: 'name', type: 'string' },
                { name: 'leave_type', type: 'string' },
                { name: 'company_rate', type: 'string' },
                { name: 'insurance_rate', type: 'string' },
                { name: 'remove_holiday', type: 'string' },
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

    async function open(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || $modal.hasClass('show')) return;
        opening = true;
        try {
            let record = { remove_holiday: 0, is_not_show_portal: 0 };
            if (id !== null) {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải bản ghi.');
                record = data.data;
            }
            mode = nextMode;
            editingId = id;
            fields.bind(form, {}, record, mode === 'view');
            original = FormCommon.getData(form);
            fields.errors(form);
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode] + ' loại nghỉ phép');
            $modal.modal('show');
        } catch (error) {
            opening = false;
            showError(error.response?.data?.message || error.message || 'Không thể tải bản ghi.');
        }
    }

    async function save() {
        const adding = mode === 'add';
        if ($save.prop('disabled') || mode === 'view' || !permissions[adding ? 'create' : 'edit']) return;
        const current = FormCommon.getData(form);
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
