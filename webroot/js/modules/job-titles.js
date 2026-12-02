(() => {
    'use strict';

    const page = '#pageJobTitles';
    const searchForm = '#formSearchJobTitles';
    const form = '#formJobTitle';
    const modal = '#modalJobTitle';
    const gridSelector = '#gridJobTitles';
    const saveButton = modal + ' .btn-crud-save';
    const pendingDeletes = new Set();
    const optionFields = [
        'position_id',
        'employee_type_id',
        'employee_group_id',
        'employee_level_id',
        'labor_form_id',
        'labor_type_id',
        'payroll_table_id',
        'payroll_group_id',
        'cost_center_id',
        'att_grade_type_id',
    ];
    const filterFields = ['position_id', 'employee_type_id', 'employee_group_id'];
    const optionLists = new Map();
    let optionsRequest;
    const titles = {
        add: 'Thêm chức danh công việc',
        edit: 'Cập nhật chức danh công việc',
        view: 'Chi tiết chức danh công việc'
    };

    let api;
    let permissions;
    let grid;
    let ui;
    let mode = 'view';
    let editingId = null;
    let originalEditData;
    let appliedFilters = {};
    let detailVersion = 0;
    let searchVersion = 0;

    $(function () {
        const config = JSON.parse($('#job-titlesConfig').text());
        api = config.api;
        permissions = config.permissions;

        initOptions();
        initGrid();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        void getOptions().then(search);
    });

    function formOption(field) {
        return $('#JobTitle-' + field);
    }

    function initOptions() {
        const renderLabel = (index, label) => $('<span>').text(label).prop('outerHTML');
        const settings = { renderer: renderLabel, selectionRenderer: renderLabel };
        for (const field of optionFields) {
            JqxCommon.initDropdown(formOption(field), [], settings);
        }
        for (const field of filterFields) {
            JqxCommon.initDropdown($('#JobTitle-filter-' + field), [], { ...settings, placeHolder: 'Tất cả' });
        }
    }

    function getOptions() {
        optionsRequest ??= loadOptions();
        return optionsRequest;
    }

    async function loadOptions() {
        try {
            const { data: response } = await axios.get(api.options);
            if (!response?.success || !response.data) {
                showError(response?.message || 'Không thể tải danh mục liên kết.');
                optionsRequest = null;
                return false;
            }
            for (const field of optionFields) {
                const options = (response.data[field] ?? []).map(option => {
                    const name = option.name?.trim() || '#' + option.id;
                    const code = option.code?.trim();
                    return { ...option, name: code && code !== name ? code + ' - ' + name : name };
                });
                optionLists.set(field, options);
            }
            for (const field of filterFields) {
                $('#JobTitle-filter-' + field).jqxDropDownList({
                    source: [{ id: '', name: 'Tất cả' }, ...optionLists.get(field)]
                });
            }
            return true;
        } catch (error) {
            optionsRequest = null;
            showError(error.response?.data?.message || 'Không thể tải danh mục liên kết.');
            return false;
        }
    }

    function renderOption(row, field, value) {
        const option = optionLists.get(field)?.find(item => item.id === value);
        return GridCommon.textCell(row, field, option?.name ?? value);
    }

    function updateOptions(field, options, selectedId) {
        const source = [{ id: '', name: 'Không chọn' }, ...options];
        if (selectedId != null && !options.some(option => option.id === Number(selectedId))) {
            source.push({ id: selectedId, name: String(selectedId) + ' (liên kết cũ)' });
        }
        formOption(field).jqxDropDownList({ source });
    }

    function prepareForm(data = {}) {
        for (const field of optionFields) {
            updateOptions(field, optionLists.get(field), data[field]);
        }
        FormCommon.clear(form);
        FormCommon.setData(form, data);
    }

    function initGrid() {
        const columns = [
            GridCommon.numberColumn(54),
            { text: 'Mã', datafield: 'code', width: 120, cellsrenderer: GridCommon.textCell },
            { text: 'Tên chức danh công việc', datafield: 'job_title_name', minwidth: 190, cellsrenderer: GridCommon.textCell },
            { text: 'Vị trí công việc', datafield: 'position_id', width: 175,
                cellsrenderer: (row, column, value) => renderOption(row, column, value), sortable: false },
            { text: 'Loại nhân viên', datafield: 'employee_type_id', width: 175,
                cellsrenderer: (row, column, value) => renderOption(row, column, value), sortable: false },
            { text: 'Cấp bậc nhân viên', datafield: 'employee_level_id', width: 175,
                cellsrenderer: (row, column, value) => renderOption(row, column, value), sortable: false },
            { text: 'Ghi chú', datafield: 'description', minwidth: 180, cellsrenderer: GridCommon.textCell },
            {
                text: 'Thao tác',
                datafield: 'actions',
                width: 132,
                sortable: false,
                filterable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            }
        ];
        const datafields = [
            { name: 'id', type: 'number' },
            { name: 'code', type: 'string' },
            { name: 'job_title_name', type: 'string' },
            { name: 'position_id', type: 'number' },
            { name: 'employee_type_id', type: 'number' },
            { name: 'employee_level_id', type: 'number' },
            { name: 'description', type: 'string' }
        ];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields,
            options: {
                rowsheight: 48,
                columnsheight: 42,
                pagerheight: 48,
                pagesize: 20,
                pagesizeoptions: ['10', '20', '50', '100'],
                altrows: false,
                selectionmode: 'singlerow',
                enabletooltips: false,
                localization: {
                    pagerrangestring: ' của ',
                    pagershowrowsstring: 'Số dòng:',
                    emptydatastring: 'Không có chức danh công việc phù hợp.',
                    loadtext: 'Đang tải dữ liệu...'
                }
            },
            layout: { minHeight: 320, bottomSpacing: 28 },
            errorMessage: 'Không thể tải danh sách chức danh công việc.'
        });
    }

    function search() {
        appliedFilters = FormSearch.getData(searchForm);
        return loadList();
    }

    async function loadList(keepPage = false) {
        const $grid = $(gridSelector);
        const pageNumber = keepPage ? $grid.jqxGrid('getpaginginformation').pagenum : 0;
        const version = ++searchVersion;
        ui.loading();
        const loaded = await grid.load(appliedFilters, !keepPage);
        if (version !== searchVersion) return;

        if (loaded) {
            if (keepPage) {
                const { pagescount } = $grid.jqxGrid('getpaginginformation');
                const lastPage = Math.max(0, pagescount - 1);
                $grid.jqxGrid('gotopage', Math.min(pageNumber, lastPage));
            }
            ui.summary($grid.jqxGrid('getrows').length);
        } else {
            ui.failed();
        }
        grid.refreshLayout();
    }

    function setFieldErrors(errors = {}) {
        $(form).find('[data-field-error]').each(function () {
            const entry = errors?.[this.dataset.fieldError];
            const message = typeof entry === 'string' ? entry : Object.values(entry ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            $(this).siblings('input, textarea, select, [data-control]').attr('aria-invalid', message ? 'true' : null);
        });
    }

    function setMode(nextMode) {
        mode = nextMode;
        const readOnly = mode === 'view';
        $(form).find('input, textarea, select').not('[data-read-only]').prop('disabled', readOnly);
        for (const field of optionFields) {
            formOption(field).jqxDropDownList({ disabled: readOnly });
        }
        $(saveButton).toggle(!readOnly);
        $(modal).find('.modal-title').text(titles[mode]);
        setFieldErrors();
    }

    async function openAdd() {
        if (!permissions.create || $(saveButton).prop('disabled')) return;

        const version = ++detailVersion;
        const loaded = await getOptions();
        if (!loaded || version !== detailVersion) return;

        editingId = null;
        setMode('add');
        prepareForm();
        $(modal).modal('show');
    }

    async function openDetail(id, nextMode) {
        if (!permissions.view || !permissions[nextMode] || $(saveButton).prop('disabled')) return;

        const version = ++detailVersion;
        try {
            const loaded = await getOptions();
            if (!loaded || version !== detailVersion) return;

            const { data: response } = await axios.get(api.view + '/' + id);
            if (version !== detailVersion) return;
            if (!response?.success) {
                showError(response?.message || 'Không thể tải thông tin chức danh công việc.');
                return;
            }

            for (const field of ['is_assign_uniform']) {
                if (response.data[field] != null) {
                    response.data[field] = String(Number(response.data[field]));
                }
            }
            editingId = id;
            setMode(nextMode);
            prepareForm(response.data);
            if (nextMode === 'edit') {
                originalEditData = FormCommon.getData(form);
            }
            $(modal).modal('show');
        } catch (error) {
            if (version === detailVersion) {
                showError(error.response?.data?.message || 'Không thể tải thông tin chức danh công việc.');
            }
        }
    }

    async function save() {
        const isAdd = mode === 'add';
        if (mode === 'view' || !permissions[isAdd ? 'create' : 'edit']) return;

        const data = FormCommon.getData(form);
        const payload = isAdd ? data : Object.fromEntries(
            Object.entries(data).filter(([field, value]) => value !== originalEditData[field])
        );
        if (Object.keys(payload).length === 0) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        const id = editingId;
        const saved = await CrudCommon.withButton(saveButton, async () => {
            const $button = $(saveButton);
            const originalLabel = $button.html();
            $(form).attr('aria-busy', 'true');
            $button.text('Đang lưu…');
            setFieldErrors();
            try {
                const { data: response } = isAdd
                    ? await axios.post(api.add, payload)
                    : await axios.put(api.edit + '/' + id, payload);
                if (!response?.success) {
                    setFieldErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu chức danh công việc.');
                    return false;
                }

                showSuccess(response.message || 'Lưu chức danh công việc thành công.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setFieldErrors(response?.errors);
                showError(response?.message || 'Không thể lưu chức danh công việc.');
                return false;
            } finally {
                $button.html(originalLabel);
                $(form).removeAttr('aria-busy');
            }
        });

        if (saved) {
            $(modal).modal('hide');
            await loadList(true);
        }
    }

    async function remove(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;
        if (!window.confirm('Bạn có muốn xóa chức danh công việc này?')) return;

        pendingDeletes.add(id);
        try {
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) {
                showError(response?.message || 'Không thể xóa chức danh công việc.');
                return;
            }

            showSuccess(response.message || 'Đã xóa chức danh công việc.');
            await loadList(true);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xóa chức danh công việc.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        FormSearch.bind(searchForm, search);
        $(page).on('click.jobTitles', '[data-crud-action="add"]', openAdd);
        $(form).on('submit.jobTitles', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('shown.bs.modal', () => {
            if (mode !== 'view') $('#JobTitle-code').trigger('focus');
        });
        $(modal).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
            } else {
                detailVersion++;
            }
        });
        $(gridSelector).on('click.jobTitles', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;

            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openDetail(id, action);
        });
    }
})();
