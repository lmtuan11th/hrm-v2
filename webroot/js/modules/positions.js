(() => {
    'use strict';

    const page = '#pagePositions';
    const searchForm = '#formSearchPositions';
    const form = '#formPosition';
    const modal = '#modalPosition';
    const gridSelector = '#gridPositions';
    const saveButton = modal + ' .btn-crud-save';
    const pendingDeletes = new Set();
    const optionFields = [
        'att_grade_type_id',
        'payroll_group_id',
        'salary_rank_id',
        'salary_rank_detail_id',
    ];
    const filterFields = ['att_grade_type_id'];
    const optionLists = new Map();
    let bindingOptions = false;
    let optionsRequest;
    const titles = {
        add: 'Thêm vị trí công việc',
        edit: 'Cập nhật vị trí công việc',
        view: 'Chi tiết vị trí công việc'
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
        const config = JSON.parse($('#positionsConfig').text());
        api = config.api;
        permissions = config.permissions;

        initOptions();
        initGrid();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        void getOptions().then(search);
    });

    function formOption(field) {
        return $('#Position-' + field);
    }

    function initOptions() {
        const renderLabel = (index, label) => $('<span>').text(label).prop('outerHTML');
        const settings = { renderer: renderLabel, selectionRenderer: renderLabel };
        for (const field of optionFields) {
            JqxCommon.initDropdown(formOption(field), [], settings);
        }
        for (const field of filterFields) {
            JqxCommon.initDropdown($('#Position-filter-' + field), [], { ...settings, placeHolder: 'Tất cả' });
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
                $('#Position-filter-' + field).jqxDropDownList({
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

    function updateSalaryDetails(rankId, detailId = null) {
        const details = optionLists.get('salary_rank_detail_id').filter(option => option.parent_id === Number(rankId));
        updateOptions('salary_rank_detail_id', details, detailId);
        JqxCommon.setDropdown(formOption('salary_rank_detail_id'), detailId);
    }

    function prepareForm(data = {}) {
        bindingOptions = true;
        for (const field of optionFields) {
            if (field === 'salary_rank_detail_id') continue;
            updateOptions(field, optionLists.get(field), data[field]);
        }
        updateSalaryDetails(data.salary_rank_id, data.salary_rank_detail_id);
        FormCommon.clear(form);
        FormCommon.setData(form, data);
        bindingOptions = false;
    }

    function initGrid() {
        const columns = [
            GridCommon.numberColumn(54),
            { text: 'Mã', datafield: 'code', width: 120, cellsrenderer: GridCommon.textCell },
            { text: 'Tên vị trí công việc', datafield: 'position_name', minwidth: 190, cellsrenderer: GridCommon.textCell },
            { text: 'Ngạch lương', datafield: 'salary_rank_id', width: 175,
                cellsrenderer: (row, column, value) => renderOption(row, column, value), sortable: false },
            { text: 'Bậc lương', datafield: 'salary_rank_detail_id', width: 175,
                cellsrenderer: (row, column, value) => renderOption(row, column, value), sortable: false },
            { text: 'Phương thức tính công', datafield: 'att_grade_type_id', width: 175,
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
            { name: 'position_name', type: 'string' },
            { name: 'salary_rank_id', type: 'number' },
            { name: 'salary_rank_detail_id', type: 'number' },
            { name: 'att_grade_type_id', type: 'number' },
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
                    emptydatastring: 'Không có vị trí công việc phù hợp.',
                    loadtext: 'Đang tải dữ liệu...'
                }
            },
            layout: { minHeight: 320, bottomSpacing: 28 },
            errorMessage: 'Không thể tải danh sách vị trí công việc.'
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
                showError(response?.message || 'Không thể tải thông tin vị trí công việc.');
                return;
            }

            for (const field of ['is_sign_nda']) {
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
                showError(error.response?.data?.message || 'Không thể tải thông tin vị trí công việc.');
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
                    showError(response?.message || 'Không thể lưu vị trí công việc.');
                    return false;
                }

                showSuccess(response.message || 'Lưu vị trí công việc thành công.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setFieldErrors(response?.errors);
                showError(response?.message || 'Không thể lưu vị trí công việc.');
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
        if (!window.confirm('Bạn có muốn xóa vị trí công việc này?')) return;

        pendingDeletes.add(id);
        try {
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) {
                showError(response?.message || 'Không thể xóa vị trí công việc.');
                return;
            }

            showSuccess(response.message || 'Đã xóa vị trí công việc.');
            await loadList(true);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xóa vị trí công việc.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        formOption('salary_rank_id').on('change', () => {
            if (!bindingOptions && mode !== 'view') {
                updateSalaryDetails(JqxCommon.getDropdown(formOption('salary_rank_id')));
            }
        });
        FormSearch.bind(searchForm, search);
        $(page).on('click.positions', '[data-crud-action="add"]', openAdd);
        $(form).on('submit.positions', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('shown.bs.modal', () => {
            if (mode !== 'view') $('#Position-code').trigger('focus');
        });
        $(modal).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
            } else {
                detailVersion++;
            }
        });
        $(gridSelector).on('click.positions', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;

            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openDetail(id, action);
        });
    }
})();
