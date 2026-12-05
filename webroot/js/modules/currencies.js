(() => {
    'use strict';

    const page = '#pageCurrencies';
    const searchForm = '#formSearchCurrencies';
    const form = '#formCurrency';
    const gridSelector = '#gridCurrencies';
    const $modal = $('#modalCurrency');
    const $save = $modal.find('.btn-crud-save');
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
    let loading = 0;

    $(function () {
        ({ api, permissions } = JSON.parse($('#currenciesConfig').text()));
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            }, {
                text: 'Mã', datafield: 'code', width: 115, cellsrenderer: GridCommon.textCell
            }, {
                text: 'Tên tiền tệ', datafield: 'currency_name', minwidth: 170, cellsrenderer: GridCommon.textCell
            }, {
                text: 'Mặc định', datafield: 'is_default', width: 105,
                cellsrenderer(row, field, value) {
                    return GridCommon.textCell(row, field, value ? 'Có' : '');
                }
            }, {
                text: 'Ghi chú', datafield: 'description', minwidth: 150, cellsrenderer: GridCommon.textCell
            }],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'code', type: 'string' },
                { name: 'currency_name', type: 'string' },
                { name: 'is_default', type: 'bool' },
                { name: 'description', type: 'string' }
            ],
            options: { rowsheight: 44, localization: { emptydatastring: 'Không có tiền tệ phù hợp.' } },
            layout: { minHeight: 300, bottomSpacing: 30 }
        });
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        FormSearch.bind(searchForm, () => {
            filters = FormSearch.getData(searchForm);
            load();
        });
        bindEvents();
        load();
    });

    async function load(keepPage = false) {
        const version = ++loading;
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

    function setErrors(errors = {}) {
        $(form).find('[data-field-error]').each(function () {
            const entry = errors[this.dataset.fieldError];
            const message = typeof entry === 'string' ? entry : Object.values(entry ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            $(this).siblings('input, textarea').attr('aria-invalid', message ? 'true' : null);
        });
        $(form).find('[aria-invalid="true"]:visible').first().trigger('focus');
    }

    async function open(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || $modal.hasClass('show')) return;
        opening = true;
        try {
            let record = {};
            if (id !== null) {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải tiền tệ.');
                record = data.data;
            }
            mode = nextMode;
            editingId = id;
            $(form).find('input, textarea').not('[data-read-only]').prop('disabled', mode === 'view');
            FormCommon.clear(form);
            FormCommon.setData(form, record);
            original = FormCommon.getData(form);
            setErrors();
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text(({ add: 'Thêm tiền tệ', edit: 'Sửa tiền tệ', view: 'Chi tiết tiền tệ' })[mode]);
            $modal.modal('show');
        } catch (error) {
            opening = false;
            showError(error.response?.data?.message || error.message || 'Không thể tải tiền tệ.');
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
        setErrors();
        const saved = await CrudCommon.withButton($save, async () => {
            const label = $save.html();
            $save.text('Đang lưu…').attr('aria-busy', 'true');
            try {
                const { data: response } = await (adding ? axios.post(api.add, data) : axios.put(api.edit + '/' + editingId, data));
                if (!response?.success) {
                    setErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu tiền tệ.');
                    return false;
                }
                showSuccess(response.message || 'Đã lưu tiền tệ.');
                return true;
            } catch (error) {
                setErrors(error.response?.data?.errors);
                showError(error.response?.data?.message || 'Không thể lưu tiền tệ.');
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
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa tiền tệ này?')) return;
            const { data } = await axios.delete(api.delete + '/' + id);
            if (!data?.success) throw new Error(data?.message || 'Không thể xóa tiền tệ.');
            showSuccess(data.message || 'Đã xóa tiền tệ.');
            await load(true);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa tiền tệ.');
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
