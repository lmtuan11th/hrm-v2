(() => {
    'use strict';

    const page = '#pageContractTypes';
    const searchForm = '#formSearchContractTypes';
    const form = '#formContractType';
    const modal = '#modalContractType';
    const gridSelector = '#gridContractTypes';
    const saveButton = modal + ' .btn-crud-save';
    const printPicker = '#ContractType-print_template_key';
    const previewButton = '#previewContractTemplate';
    const pendingDeletes = new Set();
    const optionFields = [
        'next_contract_id',
    ];
    const optionLists = new Map();
    let optionsRequest;
    const titles = {
        add: 'Thêm loại hợp đồng',
        edit: 'Cập nhật loại hợp đồng',
        view: 'Chi tiết loại hợp đồng'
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
        const config = JSON.parse($('#contract-typesConfig').text());
        api = config.api;
        permissions = config.permissions;

        initOptions();
        const templates = Object.entries(config.printTemplates).map(([id, name]) => ({ id, name }));
        JqxCommon.initDropdown(printPicker, [{ id: '', name: 'Chưa cấu hình' }, ...templates], {
            autoDropDownHeight: true
        });
        $(printPicker).on('change', () => {
            $(previewButton).prop('disabled', !JqxCommon.getDropdown(printPicker));
        });
        $(previewButton).on('click', () => {
            const key = JqxCommon.getDropdown(printPicker);
            if (Object.hasOwn(config.printTemplates, key)) {
                window.open(api.preview.replace(/\/sample$/, '/' + key), '_blank', 'noopener');
            }
        });
        initGrid();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        void getOptions().then(search);
    });

    function formOption(field) {
        return $('#ContractType-' + field);
    }

    function initOptions() {
        for (const field of optionFields) {
            JqxCommon.initDropdown(formOption(field));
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
        JqxCommon.setDropdown(printPicker, data.print_template_key ?? '');
        $(previewButton).prop('disabled', !data.print_template_key);
    }

    function initGrid() {
        const columns = [
            GridCommon.numberColumn(54),
            { text: 'Mã', datafield: 'code', width: 120, cellsrenderer: GridCommon.textCell },
            { text: 'Tên loại hợp đồng', datafield: 'contract_type_name', minwidth: 190, cellsrenderer: GridCommon.textCell },
            { text: 'Mã phân loại hợp đồng', datafield: 'contract_type', width: 175,
                cellsrenderer: GridCommon.textCell },
            { text: 'Thời hạn (tháng)', datafield: 'duration_month', width: 175,
                sortable: false, cellsrenderer: GridCommon.textCell },
            { text: 'Loại hợp đồng kế tiếp', datafield: 'next_contract_id', width: 175,
                cellsrenderer: (row, column, value) => renderOption(row, column, value) },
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
            { name: 'contract_type_name', type: 'string' },
            { name: 'contract_type', type: 'string' },
            { name: 'duration_month', type: 'string' },
            { name: 'next_contract_id', type: 'number' },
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
                    emptydatastring: 'Không có loại hợp đồng phù hợp.',
                    loadtext: 'Đang tải dữ liệu...'
                }
            },
            layout: { minHeight: 320, bottomSpacing: 28 },
            errorMessage: 'Không thể tải danh sách loại hợp đồng.'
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
        $(printPicker).jqxDropDownList({ disabled: readOnly && $(printPicker).is('[data-field]') });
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
                showError(response?.message || 'Không thể tải thông tin loại hợp đồng.');
                return;
            }

            for (const field of ['is_social_ins', 'is_health_ins', 'is_un_employ_ins']) {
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
                showError(error.response?.data?.message || 'Không thể tải thông tin loại hợp đồng.');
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
                    showError(response?.message || 'Không thể lưu loại hợp đồng.');
                    return false;
                }

                showSuccess(response.message || 'Lưu loại hợp đồng thành công.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setFieldErrors(response?.errors);
                showError(response?.message || 'Không thể lưu loại hợp đồng.');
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

        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa loại hợp đồng này?')) return;
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) {
                showError(response?.message || 'Không thể xóa loại hợp đồng.');
                return;
            }

            showSuccess(response.message || 'Đã xóa loại hợp đồng.');
            await loadList(true);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xóa loại hợp đồng.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        FormSearch.bind(searchForm, search);
        $(page).on('click.contractTypes', '[data-crud-action="add"]', openAdd);
        $(form).on('submit.contractTypes', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('shown.bs.modal', () => {
            if (mode !== 'view') $('#ContractType-code').trigger('focus');
        });
        $(modal).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
            } else {
                detailVersion++;
            }
        });
        $(gridSelector).on('click.contractTypes', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;

            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openDetail(id, action);
        });
    }
})();
