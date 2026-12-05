(() => {
    'use strict';

    const page = '#pageDisciplines';
    const searchForm = '#formSearchDisciplines';
    const form = '#formDiscipline';
    const modal = '#modalDiscipline';
    const saveButton = modal + ' .btn-crud-save';
    const gridSelector = '#gridDisciplines';
    const attachment = '#Discipline-attachment';
    const clearOption = '__clear_catalog__';
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let employee;
    let signer;
    let grid;
    let ui;
    let optionsRequest;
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
        ({ api, permissions } = JSON.parse($('#DisciplineConfig').text()));
        const lookup = EmployeeLookup.init($(searchForm).find('[data-employee-lookup]'), api.employeeLookup, 'disciplines');
        employee = EmployeeLookup.init($('#Discipline-employee_id').closest('[data-employee-lookup]'), api.employeeLookup, 'disciplines');
        signer = EmployeeLookup.init($('#Discipline-employee_signed_id').closest('[data-employee-lookup]'), api.employeeLookup, 'disciplines');
        document.querySelector(searchForm).addEventListener('reset', event => {
            // jqxDateTimeInput's native reset listener would replace the cleared value with today.
            event.stopImmediatePropagation();
            lookup.resetSearch();
        }, true);
        initControls();
        getOptions().then(options => bindOptions(searchForm, options))
            .catch(error => showError(error.response?.data?.message || error.message || 'Không thể tải danh mục.'));
        initGrid();
        FormSearch.bind(searchForm, search);
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        bindEvents();
        search();
    });

    function initControls() {
        const render = (index, label) => $('<span>').text(label).prop('outerHTML');
        $(page).find('[data-catalog]').each(function () {
            JqxCommon.initDropdown(this, [], {
                placeHolder: this.dataset.placeholder,
                renderer: render,
                selectionRenderer: (element, index, label) => render(index, label)
            });
            $(this).on('select', event => {
                if (event.args?.item?.value === clearOption) {
                    queueMicrotask(() => JqxCommon.setDropdown(this, null));
                }
            });
        });
        $(page).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this, { showDeleteButton: true });
            $(this).find('input').attr({
                'aria-labelledby': this.id + '-label',
                'aria-describedby': this.getAttribute('aria-describedby')
            });
            $(this).find('.jqx-datetimeinput-delete-button').attr('title', 'Xóa ngày');
        });
    }

    function initGrid() {
        const fields = [
            ['code', 'Mã hồ sơ', 120],
            ['discipline_no', 'Số quyết định', 135],
            ['employee_name', 'Nhân viên', 175],
            ['type_name', 'Loại kỷ luật', 180],
            ['date_issued', 'Ngày quyết định', 125],
            ['discipline_value', 'Giá trị', 165],
        ];
        const columns = [{
            text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
            cellsrenderer(row) {
                return CrudUI.actionButtons($(gridSelector).jqxGrid('getrowdata', row)?.id, permissions);
            }
        }, ...fields.map(([datafield, text, minwidth]) => ({
            datafield, text, minwidth,
            cellsrenderer: datafield === 'date_issued' ? CrudUI.dateCell : GridCommon.textCell
        }))];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields: [
                { name: 'id', type: 'number' },
                ...fields.map(([name]) => ({ name, type: 'string' }))
            ],
            layout: { minHeight: 300, bottomSpacing: 65 },
            options: {
                pageable: false,
                sortable: true,
                rowsheight: 44,
                selectionmode: 'singlerow',
                localization: { emptydatastring: 'Không có hồ sơ phù hợp.' }
            },
            onSort(column, direction) {
                const value = String(direction).toLowerCase();
                const next = direction == null ? {} : {
                    sort_by: column,
                    sort_direction: ['true', 'asc', 'a', 'ascending'].includes(value) ? 'asc' : 'desc'
                };
                if (next.sort_by === sort.sort_by && next.sort_direction === sort.sort_direction) return;
                sort = next;
                loadPage(1);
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
            ...filters, ...sort, page: target, page_size: $('#DisciplinesPageSize').val()
        }, false);
        if (!loaded && version === loadVersion) ui.failed();
    }

    async function getData(url) {
        const { data } = await axios.get(url);
        if (!data?.success) throw new Error(data?.message || 'Không thể tải hồ sơ.');
        return data.data;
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
            const rows = options[this.dataset.catalog].map(row => ({
                id: row.id, name: row.name || row.code || `#${row.id}`
            }));
            const id = record[this.dataset.field];
            if (id && !rows.some(row => Number(row.id) === Number(id))) {
                const label = this.dataset.catalog === 'fault_types' ? record.fault_type_name : record.type_name;
                rows.unshift({ id, name: (label || `#${id}`) + ' (giá trị đã lưu)' });
            }
            $(this).jqxDropDownList({ source: [{ id: clearOption, name: this.dataset.placeholder }, ...rows] });
            JqxCommon.setDropdown(this, id);
        });
    }

    function setErrors(errors = {}) {
        $(form).find('[data-field-error]').each(function () {
            const error = errors[this.dataset.fieldError];
            const message = typeof error === 'string' ? error : Object.values(error ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            $(this).parent().find('input, textarea, [data-control]').attr('aria-invalid', message ? 'true' : null);
        });
        $(form).find('[data-field-error]:not([hidden])').first().parent()
            .find('input, textarea, [tabindex]').filter(':enabled, [tabindex]').first().trigger('focus');
    }

    async function openRecord(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || $(saveButton).prop('disabled')) return;
        const version = ++detailVersion;
        try {
            const [record, options] = await Promise.all([id === null ? {} : getData(api.view + '/' + id), getOptions()]);
            if (version !== detailVersion) return;

            mode = nextMode;
            editingId = id;
            const readOnly = mode === 'view';
            $(form).find('input[name], textarea').prop('disabled', readOnly);
            $(form).find('[data-catalog]').jqxDropDownList({ disabled: readOnly });
            $(form).find('[data-control="jqx-date"]').jqxDateTimeInput({ disabled: readOnly, showDeleteButton: !readOnly });
            employee.setDisabled(readOnly);
            signer.setDisabled(readOnly);
            FormCommon.clear(form);
            bindOptions(form, options, record);
            employee.bind(record);
            signer.bind({
                employee_signed_id: record.employee_signed_id,
                employee_code: record.signed_employee_code,
                employee_name: record.signed_employee_name
            });
            FormCommon.setData(form, record);
            original = FormCommon.getData(form);
            $(form).find('[data-attachment-input], [data-attachment-remove]').prop('hidden', readOnly);
            $(form).find('[data-attachment-current]').prop('hidden', !record.has_attachment);
            $(form).find('[data-attachment-download]').attr('href', record.has_attachment ? api.download + '/' + id : null);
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
        const file = $(attachment)[0].files[0];
        if (!adding && !Object.keys(payload).length && !file) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        setErrors();
        const saved = await CrudCommon.withButton(saveButton, async () => {
            const $button = $(saveButton);
            const label = $button.html();
            $button.text('Đang lưu…').attr('aria-busy', 'true');
            $(modal).find('[data-bs-dismiss="modal"]').prop('disabled', true);
            try {
                const url = adding ? api.add : api.edit + '/' + editingId;
                let request;
                if (file) {
                    const multipart = new FormData();
                    for (const [field, value] of Object.entries(payload)) multipart.set(field, value ?? '');
                    multipart.set('attachment', file);
                    request = axios.post(url, multipart);
                } else {
                    request = adding ? axios.post(url, payload) : axios.put(url, payload);
                }
                const { data: response } = await request;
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
            } finally {
                $button.html(label).removeAttr('aria-busy');
                $(modal).find('[data-bs-dismiss="modal"]').prop('disabled', false);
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
        $('#DisciplinesPageSize').on('change', () => loadPage(1));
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
            $(form).find('[data-attachment-download]').removeAttr('href');
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
    }
})();
