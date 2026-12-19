(() => {
    'use strict';

    const page = '#pageOvertimeTypes';
    const search = '#formSearchOvertimeTypes';
    const form = '#formOvertimeType';
    const gridSelector = '#gridOvertimeTypes';
    const $modal = $('#modalOvertimeType');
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
    let currentPage = 1;

    $(function () {
        ({ api, permissions } = JSON.parse($('#OvertimeTypesConfig').text()));
        fields.init(form);
        fields.init(search);
        fields.options(search);
        const columns = [
            ['code', 'Mã', 135], ['overtime_type_name', 'Tên loại tăng ca', 210],
            ['overtime_type_label', 'Phân loại tăng ca', 225], ['payment_type_label', 'Hình thức thanh toán', 195],
            ['overtime_rate', 'Hệ số tăng ca', 125], ['cash_rate', 'Hệ số tiền', 110],
            ['compensatory_rate', 'Hệ số nghỉ bù', 125], ['tax_rate', 'Tỷ lệ thuế', 108],
            ['description', 'Ghi chú', 180]
        ];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            },
                ...columns.map(([datafield, text, width]) => ({ datafield, text, width, cellsrenderer: GridCommon.textCell }))
            ],
            datafields: [{ name: 'id', type: 'number' }, ...columns.map(([name]) => ({ name, type: 'string' }))],
            options: { rowsheight: 44, pageable: false, sortable: false,
                localization: { emptydatastring: 'Không có loại tăng ca phù hợp.' } },
            layout: { minHeight: 260, bottomSpacing: 84 },
            onLoaded({ total, page, page_size: size }) {
                currentPage = page;
                const pages = Math.max(1, Math.ceil(total / size));
                $('[data-ot-status]').text('Trang ' + page + '/' + pages);
                $('[data-ot-page="-1"]').prop('disabled', page <= 1);
                $('[data-ot-page="1"]').prop('disabled', page >= pages);
                ui.summary(total);
            }
        });
        FormSearch.bind(search, () => {
            filters = FormSearch.getData(search);
            load();
        });
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        $(page).on('click', '[data-ot-page]', function () {
            load(currentPage + Number(this.dataset.otPage));
        });
        bindEvents();
        load();
    });

    async function load(target = 1) {
        const loading = ++version;
        ui.loading();
        $('[data-ot-page]').prop('disabled', true);
        const success = await grid.load({ ...filters, page: target });
        if (!success && loading === version) ui.failed();
        grid.refreshLayout();
    }

    async function open(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || $modal.hasClass('show')) return;
        opening = true;
        try {
            let record = {};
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
            $modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode] + ' loại tăng ca');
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
            await load(adding ? 1 : currentPage);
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
            await load(currentPage);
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
