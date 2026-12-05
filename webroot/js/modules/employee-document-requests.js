(() => {
    'use strict';

    const page = '#pageEmployeeDocumentRequests';
    const searchForm = '#formSearchEmployeeDocumentRequests';
    const form = '#formEmployeeDocumentRequest';
    const modal = '#modalEmployeeDocumentRequest';
    const saveButton = modal + ' .btn-crud-save';
    const gridSelector = '#gridEmployeeDocumentRequests';
    const clearOption = { id: '__clear_catalog__' };
    let optionsRequest;
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let employee;
    let grid;
    let ui;
    let pageNumber = 1;
    let lastPage = 1;
    let filters = {};
    let sort = {};
    let loadVersion = 0;
    let detailVersion = 0;
    let mode = 'view';
    let editingId = null;
    let original = {};

    $(function () {
        ({ api, permissions } = JSON.parse($('#EmployeeDocumentRequestConfig').text()));
        EmployeeLookup.init($(searchForm).find('[data-employee-lookup]'), api.employeeLookup, 'employee-document-requests');
        employee = EmployeeLookup.init($(form).find('[data-employee-lookup]'), api.employeeLookup, 'employee-document-requests');
        initCatalogs();
        getOptions().then(options => bindOptions(searchForm, options))
            .catch(error => showError(error.response?.data?.message || error.message || 'Không thể tải danh mục.'));
        initGrid();
        FormSearch.bind(searchForm, search);
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        bindEvents();
        search();
    });

    function initGrid() {
        const fields = [
            ['code', 'Mã hồ sơ', 105],
            ['employee_code', 'Mã nhân viên', 122],
            ['employee_name', 'Họ và tên', 175],
            ['paper_type_name', 'Loại giấy tờ', 200],
            ['is_submit', 'Tình trạng nộp', 135, 'submit'],
            ['description', 'Ghi chú', 190],
        ];
        const sortable = new Set(['code', 'employee_name', 'employee_code', 'paper_type_name', 'is_submit']);
        const columns = [{
            text: 'Thao tác',
            datafield: 'actions',
            width: 132,
            pinned: true,
            sortable: false,
            cellsrenderer(row) {
                return CrudUI.actionButtons($(gridSelector).jqxGrid('getrowdata', row)?.id, permissions);
            }
        }, ...fields.map(([datafield, text, minwidth, type]) => ({
            datafield, text, minwidth,
            sortable: sortable.has(datafield),
            cellsrenderer: (row, column, value) => {
                if (type === 'bool' || type === 'submit') {
                    const yes = value === true || value === 'true' || value === '1' || value === 1;
                    const no = value === false || value === 'false' || value === '0' || value === 0;
                    value = type === 'submit' ? (yes ? 'Đã nộp' : 'Chưa nộp') : (yes ? 'Có' : no ? 'Không' : '');
                }
                return GridCommon.textCell(row, column, value);
            }
        }))];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields: [
                { name: 'id', type: 'number' },
                ...fields.map(([name]) => ({ name, type: name === 'year' ? 'number' : 'string' }))
            ],
            layout: { minHeight: 300, bottomSpacing: 65 },
            options: {
                pageable: false,
                rowsheight: 44,
                selectionmode: 'singlerow',
                localization: { emptydatastring: 'Không có hồ sơ phù hợp.' }
            },
            onLoaded({ meta }) {
                pageNumber = meta.page;
                lastPage = Math.max(1, Math.ceil(meta.total / meta.page_size));
                $(page).find('[data-page-status]').text('Trang ' + pageNumber + '/' + lastPage);
                $(page).find('[data-page="previous"]').prop('disabled', pageNumber <= 1);
                $(page).find('[data-page="next"]').prop('disabled', pageNumber >= lastPage);
                ui.summary(meta.total);
            }
        });
    }

    function search() {
        filters = FormSearch.getData(searchForm);
        return loadPage(1);
    }

    async function loadPage(target) {
        const version = ++loadVersion;
        ui.loading();
        const loaded = await grid.load({
            ...filters, ...sort, page: target, page_size: $('#EmployeeDocumentRequestsPageSize').val()
        }, false);
        if (!loaded && version === loadVersion) ui.failed();
    }

    async function getData(url) {
        const { data } = await axios.get(url);
        if (!data?.success) throw new Error(data?.message || 'Không thể tải hồ sơ.');
        return data.data;
    }

    function initCatalogs() {
        const render = (index, label) => $('<span>').text(label).prop('outerHTML');
        $(page).find('[data-catalog]').each(function () {
            JqxCommon.initDropdown(this, [], {
                placeHolder: this.dataset.placeholder,
                renderer: render,
                selectionRenderer: (element, index, label) => render(index, label)
            });
            $(this).on('select', event => {
                if (event.args?.item?.value === clearOption.id) {
                    queueMicrotask(() => JqxCommon.setDropdown(this, null));
                }
            });
        });
    }

    function getOptions() {
        optionsRequest ??= getData(api.options).catch(error => {
            optionsRequest = null;
            throw error;
        });
        return optionsRequest;
    }

    function bindOptions(container, options, record = {}) {
        $(container).find('[data-catalog]').each(function () {
            const rows = options.map(row => ({
                id: row.id,
                name: [row.code, row.name].filter(Boolean).join(' — ') || `#${row.id}`
            }));
            const id = record[this.dataset.field];
            if (id && !rows.some(row => Number(row.id) === Number(id))) {
                const label = { document_request_id: 'paper_type_name' }[this.dataset.field];
                rows.unshift({ id, name: (record[label] || `#${id}`) + ' (giá trị đã lưu)' });
            }
            $(this).jqxDropDownList({ source: [{ ...clearOption, name: this.dataset.placeholder }, ...rows] });
            JqxCommon.setDropdown(this, id);
        });
    }

    function setErrors(errors = {}) {
        $(form).find('[data-field-error]').each(function () {
            const error = errors[this.dataset.fieldError];
            const message = typeof error === 'string' ? error : Object.values(error ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message)
                .prev().attr('aria-invalid', message ? 'true' : null);
        });
        const first = $(form).find('[data-field-error]:not([hidden])').first().parent();
        first.find('input, textarea, select, [tabindex]').filter(':enabled, [tabindex]').first().trigger('focus');
    }

    async function openRecord(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || $(saveButton).prop('disabled')) return;
        const version = ++detailVersion;
        try {
            const [record, options] = await Promise.all([
                id === null ? {} : getData(api.view + '/' + id),
                getOptions()
            ]);
            if (version !== detailVersion) return;

            mode = nextMode;
            editingId = id;
            const readOnly = mode === 'view';
            for (const field of ['is_submit']) {
                if (record[field] != null) record[field] = String(Number(record[field]));
            }
            if (mode === 'add') record.is_submit = '0';
            $(form).find('input[name], textarea, select').prop('disabled', readOnly);
            $(form).find('[data-catalog]').jqxDropDownList({ disabled: readOnly });
            employee.setDisabled(readOnly);
            FormCommon.clear(form);
            bindOptions(form, options, record);
            employee.bind(record);
            FormCommon.setData(form, record);
            original = FormCommon.getData(form);
            $(saveButton).toggle(!readOnly).prop('disabled', !readOnly);
            $(modal).find('.modal-title').text(({ add: 'Thêm hồ sơ', edit: 'Sửa hồ sơ', view: 'Chi tiết hồ sơ' })[mode]);
            setErrors();
            $(modal).modal('show');
        } catch (error) {
            if (version === detailVersion) {
                showError(error.response?.data?.message || error.message || 'Không thể tải hồ sơ.');
            }
        }
    }

    async function save() {
        const adding = mode === 'add';
        if (mode === 'view' || !permissions[adding ? 'create' : 'edit']) return;
        const payload = Object.fromEntries(Object.entries(FormCommon.getData(form))
            .filter(([key, value]) => adding ? value !== '' && value !== null : value !== original[key]));
        if (!adding && !Object.keys(payload).length) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        setErrors();
        const saved = await CrudCommon.withButton(saveButton, async () => {
            try {
                const { data: response } = adding
                    ? await axios.post(api.add, payload)
                    : await axios.put(api.edit + '/' + editingId, payload);
                if (!response?.success) {
                    setErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu hồ sơ.');
                    return false;
                }
                showSuccess(response.message || 'Đã lưu hồ sơ.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setErrors(response?.errors);
                showError(response?.message || 'Không thể lưu hồ sơ.');
                return false;
            }
        });
        if (saved) {
            $(modal).modal('hide');
            await loadPage(adding ? 1 : pageNumber);
        }
    }

    async function remove(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;
        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa hồ sơ này?')) return;
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) throw new Error(response?.message || 'Không thể xóa hồ sơ.');
            showSuccess(response.message || 'Đã xóa hồ sơ.');
            await loadPage(pageNumber);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa hồ sơ.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        $(page).on('click', '[data-crud-action="add"]', () => openRecord('add'));
        $(page).on('click', '[data-page]', function () {
            const target = pageNumber + (this.dataset.page === 'next' ? 1 : -1);
            if (target >= 1 && target <= lastPage) loadPage(target);
        });
        $('#EmployeeDocumentRequestsPageSize').on('change', () => loadPage(1));
        $(gridSelector).on('sort', event => {
            const info = event.args?.sortinformation;
            if (!info?.sortcolumn || !info.sortdirection) return;
            const next = { sortBy: info.sortcolumn, sortDirection: info.sortdirection.ascending ? 'ASC' : 'DESC' };
            if (next.sortBy === sort.sortBy && next.sortDirection === sort.sortDirection) return;
            sort = next;
            loadPage(1);
        });
        $(gridSelector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openRecord(action, id);
        });
        $(modal).on('shown.bs.modal', () => {
            $(saveButton).prop('disabled', false);
        }).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) event.preventDefault();
        }).on('hidden.bs.modal', () => {
            detailVersion++;
            mode = 'view';
            editingId = null;
            original = {};
            FormCommon.clear(form);
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
    }
})();
