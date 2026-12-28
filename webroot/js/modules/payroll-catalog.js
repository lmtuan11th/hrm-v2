/** UI shared by payroll catalogs and employee salary histories. */
const PayrollCatalogUI = (() => {
    'use strict';

    const fields = AttendanceConfigurationFields;

    function display(value, kind) {
        if (kind === 'boolean') {
            if (value === null || value === '' || value === undefined) return 'Chưa cấu hình';
            return String(value) === '1' || value === true || value === 'true' ? 'Có' : 'Không';
        }
        if (value === null || value === '' || value === undefined) return '—';
        if (kind === 'day') {
            const date = moment(String(value).slice(0, 10), 'YYYY-MM-DD', true);
            return date.isValid() ? date.format('DD/MM/YYYY') : value;
        }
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

    function init(module, editor = null) {
        const { api, permissions, columns, label, resultScreen } = JSON.parse($('#' + module + 'Config').text());
        const displayMessage = resultScreen || module === 'PayrollFormulas' ? PayrollResultTerms.message : text => text;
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
        let sort = editor ? 'order_no' : 'id';
        let direction = editor ? 'ASC' : 'DESC';

        fields.init(form);
        fields.init(search);
        let employee;
        let tree;
        let offset = 0;
        const amounts = 'input[name="basic_salary"], input[name="insurance_salary"], input[name="amount"], input[name^="allowance_value"]';
        if (api.employeeLookup && form.find('[data-employee-lookup]').length) {
            EmployeeLookup.init(search.find('[data-employee-lookup]'), api.employeeLookup, module);
            employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), api.employeeLookup, module);
            tree = '#' + search.find('[data-control="tree-dropdown"]').attr('id');
            TreeDropdownSingle.init(tree, {
                treeSelector: tree + '-tree', searchSelector: tree + '-search', clearSelector: tree + '-clear',
                statusSelector: tree + '-status', expandSelector: tree + '-expand', collapseSelector: tree + '-collapse',
                treeHeight: 210, placeholder: '-- Chọn bộ phận --'
            });
            form.on('blur', amounts, function () {
                if (this.value) this.value = display(this.value.trim(), 'decimal');
            });
        }
        const grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: module === 'ProductGroups' ? 175 : 130,
                pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    const buttons = CrudUI.actionButtons(record?.id, permissions);
                    if (module !== 'ProductGroups' || !Number.isSafeInteger(Number(record?.id))) return buttons;
                    const member = $('<button>', {
                        class: 'crud-icon-btn', type: 'button', title: 'Thành viên và phân bổ',
                        'aria-label': 'Thành viên và phân bổ',
                        'data-members': Number(record.id)
                    }).append($('<i>', { class: 'feather icon-users' }));
                    return $(buttons).append(member)[0].outerHTML;
                }
            }, ...(employee || editor ? [{
                ...GridCommon.numberColumn(),
                cellsrenderer: row => GridCommon.textCell(row, 'stt', offset + row + 1)
            }] : []), ...columns.map(([datafield, text, width, kind]) => ({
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
                localization: { emptydatastring: resultScreen ? 'Không có ' + label + ' phù hợp.' : 'Không có bản ghi phù hợp.' }
            },
            layout: { minHeight: 260, bottomSpacing: 84 },
            onSort(field, order) {
                if (order == null) {
                    field = editor ? 'order_no' : 'id';
                    order = !!editor;
                }
                const next = order === true || /^(a|asc|ascending)$/i.test(order) ? 'ASC' : 'DESC';
                if (field === sort && next === direction) return;
                sort = field;
                direction = next;
                load(1);
            },
            onLoaded({ total, page: number, page_size: size }) {
                currentPage = number;
                offset = (number - 1) * size;
                const pages = Math.max(1, Math.ceil(total / size));
                page.find('[data-payroll-status]').text('Trang ' + number + '/' + pages);
                page.find('[data-payroll-page="-1"]').prop('disabled', number <= 1);
                page.find('[data-payroll-page="1"]').prop('disabled', number >= pages);
                ui.summary(total);
            }
        });
        const ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        editor?.init(api, form, page);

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
                if (employee || form.find('[data-payroll-confirmation], [data-product-record]').length) {
                    form.find('[data-control="jqx-date"]').each(function () {
                        const field = this.dataset.field;
                        if (record[field]) record[field] = record[field].slice(0, 10);
                    });
                }
                fields.bind(form, catalogs, record, mode === 'view');
                if (employee) {
                    employee.bind(record);
                    employee.setDisabled(mode !== 'add');
                    form.find('details').prop('open', false);
                    form.find(amounts).trigger('blur');
                }
                form.find('[data-payroll-legacy]').each(function () {
                    $(this).text(record[this.dataset.payrollLegacy] ?? 'Chưa cấu hình');
                });
                const confirm = form.find('[data-payroll-confirmation]');
                if (confirm.length) {
                    const locked = Boolean(record.confirmed_by || record.approved_by);
                    confirm.find('[data-confirm-record]').prop('hidden', !api.confirm || mode !== 'view' || locked)
                        .data('version', record.version);
                    confirm.find('[data-end-record]').prop('hidden', !api.confirm || mode !== 'view' || !locked
                        || Boolean(record.date_expiry)).data('version', record.version);
                    confirm.find('[data-confirm-status]').text(locked ? 'Đã xác nhận' : 'Bản nháp');
                    if (locked && mode === 'edit') mode = 'view';
                }
                editor?.open(record, mode, catalogs);
                original = FormCommon.getData(form);
                fields.errors(form);
                saveButton.toggle(mode !== 'view').prop('disabled', true);
                modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode] + ' ' + label);
                modal.modal('show');
            } catch (error) {
                opening = false;
                showError(displayMessage(error.response?.data?.message || error.message) || 'Không thể tải bản ghi.');
            }
        }

        async function save() {
            const adding = mode === 'add';
            if (saveButton.prop('disabled') || mode === 'view' || !permissions[adding ? 'create' : 'edit']) return;
            const current = FormCommon.getData(form);
            editor?.prepare(current);
            const data = adding ? current : Object.fromEntries(Object.entries(current).filter(([field, value]) => value !== original[field]));
            if (!Object.keys(data).length) return showWarning('Không có thay đổi cần lưu.');
            fields.errors(form);
            const saved = await CrudCommon.withButton(saveButton, async () => {
                const oldLabel = saveButton.html();
                saveButton.text('Đang lưu…').attr('aria-busy', 'true');
                try {
                    const send = body => adding ? axios.post(api.add, body) : axios.put(api.edit + '/' + editingId, body);
                    let result;
                    try {
                        result = await send(data);
                    } catch (error) {
                        const problem = error.response?.data;
                        if (problem?.error_code !== 'DUPLICATE_ALLOWANCE') throw error;
                        const confirmed = await CrudCommon.confirmAction(problem.message, {
                            title: 'Phụ cấp trùng', icon: 'warning', confirmButtonText: 'Lưu thêm', focusCancel: true
                        });
                        if (!confirmed) return false;
                        result = await send({ ...data, confirm_duplicate: true });
                    }
                    const response = result.data;
                    if (!response?.success) {
                        fields.errors(form, response?.errors);
                        showError(displayMessage(response?.message) || 'Không thể lưu bản ghi.');
                        return false;
                    }
                    showSuccess(resultScreen ? 'Đã lưu ' + label + '.' : response.message || 'Đã lưu bản ghi.');
                    return true;
                } catch (error) {
                    fields.errors(form, error.response?.data?.errors);
                    showError(displayMessage(error.response?.data?.message || error.message) || 'Không thể lưu bản ghi.');
                    return false;
                } finally {
                    form.find('details [data-field-error]:not([hidden])').closest('details').prop('open', true);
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
                showSuccess(resultScreen ? 'Đã xóa ' + label + '.' : data.message || 'Đã xóa bản ghi.');
                await load(currentPage);
            } catch (error) {
                showError(displayMessage(error.response?.data?.message || error.message) || 'Không thể xóa bản ghi.');
            } finally {
                pendingDeletes.delete(id);
            }
        }

        page.on('click', '[data-payroll-export]', function () {
            CrudCommon.withButton($(this), async () => {
                try {
                    const response = await axios.get(api.export, {
                        params: { ...filters, sort, direction }, responseType: 'blob', timeout: 90000
                    });
                    if (!response.headers['content-type']?.includes('spreadsheetml')) {
                        throw new Error('Không thể tải tệp Excel.');
                    }
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(response.data);
                    link.download = module + '.xlsx';
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
                } catch (error) {
                    const body = error.response?.data;
                    const message = body instanceof Blob
                        ? await body.text().then(JSON.parse).catch(() => null)
                        : body;
                    showError(message?.message || error.message || 'Không thể xuất Excel.');
                }
            });
        });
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
        form.on('click', '[data-confirm-record], [data-end-record]', function () {
            if (!api.confirm || mode !== 'view') return;
            const button = $(this);
            CrudCommon.withButton(button, async () => {
                const payload = { version: button.data('version') };
                if (button.is('[data-end-record]')) {
                    const result = await Swal.fire({
                        target: modal[0], titleText: 'Ngày hết hiệu lực', input: 'date', showCancelButton: true,
                        confirmButtonText: 'Kết thúc hiệu lực', cancelButtonText: 'Hủy'
                    });
                    if (!result.isConfirmed || !result.value) return;
                    payload.date_expiry = result.value;
                } else if (!await CrudCommon.confirmAction('Xác nhận bản ghi đã kiểm tra và đủ điều kiện áp dụng?')) {
                    return;
                }
                try {
                    const { data } = await axios.post(api.confirm + '/' + editingId, payload);
                    if (!data.success) return showError(data.message);
                    modal.modal('hide');
                    showSuccess(data.message);
                    await load(currentPage);
                } catch (error) {
                    showError(error.response?.data?.message || 'Không thể xác nhận bản ghi.');
                }
            });
        });
        form.on('submit', event => {
            event.preventDefault();
            save();
        });
        (async () => {
            try {
                catalogs = await getOptions();
                fields.options(search, catalogs);
                editor?.options(catalogs);
                if (tree) TreeDropdownSingle.setData(tree, catalogs.org_structure_id ?? []);
            } catch (error) {
                showError(error.response?.data?.message || error.message || 'Không thể tải danh mục liên kết.');
            }
            await load();
        })();
    }

    return { init };
})();
