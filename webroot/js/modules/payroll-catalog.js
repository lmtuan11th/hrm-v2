/** UI shared by the nine independent payroll catalog pages. */
const PayrollCatalogUI = (() => {
    'use strict';

    const fields = AttendanceConfigurationFields;

    function display(value, kind) {
        if (kind === 'boolean') {
            if (value === null || value === '' || value === undefined) return 'Chưa cấu hình';
            return String(value) === '1' || value === true || value === 'true' ? 'Có' : 'Không';
        }
        if (value === null || value === '' || value === undefined) return '—';
        if (kind === 'datetime') {
            const date = moment(value, 'YYYY-MM-DD HH:mm:ss', true);
            return date.isValid() ? date.format('DD/MM/YYYY HH:mm:ss') : value;
        }
        if (kind === 'decimal' && /^-?\d+(?:\.\d+)?$/.test(String(value))) {
            const [integer, decimal] = String(value).split('.');
            const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return decimal === undefined ? grouped : grouped + '.' + decimal;
        }
        return value;
    }

    function init(module) {
        const { api, permissions, columns, label } = JSON.parse($('#' + module + 'Config').text());
        const page = $('#page' + module);
        const search = $('#formSearch' + module);
        const form = $('#form' + module);
        const gridSelector = '#grid' + module;
        const modal = $('#modal' + module);
        const saveButton = modal.find('.btn-crud-save');
        const pendingDeletes = new Set();
        let catalogs = {};
        let filters = {};
        let currentPage = 1;
        let version = 0;
        let mode;
        let editingId;
        let original = {};
        let opening = false;
        let sort = 'id';
        let direction = 'DESC';

        fields.init(form);
        fields.init(search);
        const grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 130, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            }, ...columns.map(([datafield, text, width, kind]) => ({
                datafield, text, width, cellsalign: ['decimal', 'number'].includes(kind) ? 'right' : 'left',
                cellsrenderer(row, field, value) {
                    const rendered = display(value, kind);
                    return $(GridCommon.textCell(row, field, rendered))
                        .attr('title', rendered).css('text-align', ['decimal', 'number'].includes(kind) ? 'right' : 'left')[0].outerHTML;
                }
            }))],
            datafields: [{ name: 'id', type: 'number' }, ...columns.map(([name]) => ({ name, type: 'string' }))],
            options: {
                pageable: false, sortable: true, rowsheight: 44,
                localization: { emptydatastring: 'Không có bản ghi phù hợp.' }
            },
            layout: { minHeight: 260, bottomSpacing: 84 },
            onSort(field, order) {
                if (order == null) {
                    field = 'id';
                    order = false;
                }
                const next = order === true || /^(a|asc|ascending)$/i.test(order) ? 'ASC' : 'DESC';
                if (field === sort && next === direction) return;
                sort = field;
                direction = next;
                load(1);
            },
            onLoaded({ total, page: number, page_size: size }) {
                currentPage = number;
                const pages = Math.max(1, Math.ceil(total / size));
                page.find('[data-payroll-status]').text('Trang ' + number + '/' + pages);
                page.find('[data-payroll-page="-1"]').prop('disabled', number <= 1);
                page.find('[data-payroll-page="1"]').prop('disabled', number >= pages);
                ui.summary(total);
            }
        });
        const ui = CrudUI.bind(page, search, () => grid.refreshLayout());

        async function load(target = 1) {
            const loading = ++version;
            ui.loading();
            page.find('[data-payroll-page]').prop('disabled', true);
            const success = await grid.load({ ...filters, page: target, sort, direction });
            if (!success && loading === version) ui.failed();
            grid.refreshLayout();
        }

        async function getOptions() {
            if (!api.options) return {};
            const { data } = await axios.get(api.options);
            if (!data?.success) throw new Error(data?.message || 'Không thể tải danh mục liên kết.');
            return data.data;
        }

        async function open(nextMode, id = null) {
            if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || modal.hasClass('show')) return;
            opening = true;
            try {
                const [options, response] = await Promise.all([
                    getOptions(),
                    id === null ? Promise.resolve({ data: { success: true, data: {} } }) : axios.get(api.view + '/' + id)
                ]);
                if (!response.data?.success) throw new Error(response.data?.message || 'Không thể tải bản ghi.');
                const record = response.data.data;
                catalogs = options;
                mode = nextMode;
                editingId = id;
                fields.bind(form, catalogs, record, mode === 'view');
                form.find('[data-payroll-legacy]').each(function () {
                    $(this).text(record[this.dataset.payrollLegacy] ?? 'Chưa cấu hình');
                });
                original = FormCommon.getData(form);
                fields.errors(form);
                saveButton.toggle(mode !== 'view').prop('disabled', true);
                modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode] + ' ' + label);
                modal.modal('show');
            } catch (error) {
                opening = false;
                showError(error.response?.data?.message || error.message || 'Không thể tải bản ghi.');
            }
        }

        async function save() {
            const adding = mode === 'add';
            if (saveButton.prop('disabled') || mode === 'view' || !permissions[adding ? 'create' : 'edit']) return;
            const current = FormCommon.getData(form);
            const data = adding ? current : Object.fromEntries(Object.entries(current).filter(([field, value]) => value !== original[field]));
            if (!Object.keys(data).length) return showWarning('Không có thay đổi cần lưu.');
            fields.errors(form);
            const saved = await CrudCommon.withButton(saveButton, async () => {
                const oldLabel = saveButton.html();
                saveButton.text('Đang lưu…').attr('aria-busy', 'true');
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
                    showError(error.response?.data?.message || error.message || 'Không thể lưu bản ghi.');
                    return false;
                } finally {
                    saveButton.html(oldLabel).removeAttr('aria-busy');
                }
            });
            if (saved) {
                modal.modal('hide');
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

        FormSearch.bind(search, () => {
            filters = FormSearch.getData(search);
            load(1);
        });
        page.on('click', '[data-payroll-page]', function () {
            load(currentPage + Number(this.dataset.payrollPage));
        });
        page.on('click', '[data-crud-action="add"]', () => open('add'));
        $(gridSelector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'view' || action === 'edit') open(action, id);
            if (action === 'delete') remove(id);
        });
        modal.on('shown.bs.modal', () => {
            opening = false;
            saveButton.prop('disabled', mode === 'view');
        });
        modal.on('hide.bs.modal', event => {
            if (saveButton.attr('aria-busy') === 'true') event.preventDefault();
        });
        form.on('submit', event => {
            event.preventDefault();
            save();
        });
        (async () => {
            try {
                catalogs = await getOptions();
                fields.options(search, catalogs);
            } catch (error) {
                showError(error.response?.data?.message || error.message || 'Không thể tải danh mục liên kết.');
            }
            await load();
        })();
    }

    return { init };
})();
