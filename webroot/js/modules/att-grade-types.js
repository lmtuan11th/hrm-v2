(() => {
    'use strict';

    const page = '#pageAttGradeTypes';
    const search = '#formSearchAttGradeTypes';
    const form = '#formAttGradeType';
    const gridSelector = '#gridAttGradeTypes';
    const $modal = $('#modalAttGradeType');
    const $save = $modal.find('.btn-crud-save');
    const fields = AttendanceConfigurationFields;
    const pendingDeletes = new Set();
    let api;
    let formulaEditor;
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

    $(function () {
        const config = JSON.parse($('#AttGradeTypesConfig').text());
        ({ api, permissions } = config);
        formulaEditor = AttendanceFormulaEditor(form, api, config.dailyFormulaAvailable);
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
                { text: 'Mã', datafield: 'code', minwidth: 135, cellsrenderer: GridCommon.textCell },
                { text: 'Tên phương thức', datafield: 'att_grade_name', minwidth: 220, cellsrenderer: GridCommon.textCell },
                { text: 'Ghi nhận công', datafield: 'tracking_method_type', minwidth: 150,
                    cellsrenderer: (row, field, value) => GridCommon.textCell(row, field, ({"InOut":"Có quẹt thẻ","NoInOut":"Không quẹt thẻ"})[value] ?? (value ? 'Giá trị lịch sử' : ''))
                },
                { text: 'Cách tính công', datafield: 'method_count_type', minwidth: 130,
                    cellsrenderer: (row, field, value) => GridCommon.textCell(row, field, ({"Addition":"Cộng công","Subtraction":"Trừ công"})[value] ?? (value ? 'Giá trị lịch sử' : ''))
                },
                { text: 'Ghi chú', datafield: 'description', minwidth: 160, cellsrenderer: GridCommon.textCell },
            ],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'code', type: 'string' },
                { name: 'att_grade_name', type: 'string' },
                { name: 'tracking_method_type', type: 'string' },
                { name: 'method_count_type', type: 'string' },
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
            let record = {};
            if (id !== null) {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải bản ghi.');
                record = data.data;
            }
            mode = nextMode;
            editingId = id;
            fields.bind(form, options, record, mode === 'view');
            formulaEditor.reset();
            original = FormCommon.getData(form);
            fields.errors(form);
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode] + ' loại phương thức tính công');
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
        if (!formulaEditor.available) delete current.paid_work_day_formula;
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
        $modal.on('hidden.bs.modal', () => formulaEditor.reset());
        $(form).on('submit', event => {
            if ($(event.target).find('#attendanceFormulaEditor :focus').length) {
                event.preventDefault();
                return;
            }
            event.preventDefault();
            save();
        });
    }
})();
