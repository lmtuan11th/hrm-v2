(() => {
    'use strict';

    const page = '#pageOrgStructures';
    const searchForm = '#formSearchOrgStructures';
    const grid = '#gridOrgStructures';
    const modal = '#modalOrgStructure';
    const form = '#formOrgStructure';
    const parentPicker = '#OrgStructure-parent_id';
    const saveButton = modal + ' .btn-crud-save';
    const dropdowns = {
        manager_id: 'employees',
        senior_manager_id: 'employees',
        region_id: 'regions',
        province_id: 'provinces',
        district_id: 'districts',
        ward_id: 'wards',
        company_id: 'companies',
        location_id: 'locations'
    };
    const titles = {
        add: 'Thêm đơn vị tổ chức',
        edit: 'Chỉnh sửa đơn vị tổ chức',
        view: 'Chi tiết đơn vị tổ chức'
    };

    let api;
    let permissions;
    let ui;
    let selected = null;
    let appliedFilters = {};
    let originalData;
    let editingId;
    let mode = 'view';
    let detailVersion = 0;
    let reloadVersion = 0;
    let addressVersion = 0;
    let binding = false;
    let loadingAddress = false;
    const deleting = new Set();

    $(function () {
        ({ api, permissions } = JSON.parse($('#orgStructuresConfig').text()));
        initTreeGrid();
        initForm();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, refreshLayout);
        search();
    });

    function initTreeGrid() {
        const escape = (row, column, value) => TreeDropdown.escapeHtml(value);
        $(grid).jqxTreeGrid({
            theme: JqxCommon.theme,
            width: '100%',
            height: GridLayout.getGridHeight(grid),
            source: treeSource([]),
            editable: false,
            sortable: false,
            selectionMode: 'singleRow',
            altRows: false,
            localization: { emptyDataString: 'Không có đơn vị phù hợp.' },
            columns: [
                { text: 'Tên đơn vị tổ chức', dataField: 'org_structure_name', minWidth: 240, cellsRenderer: escape },
                { text: 'Mã', dataField: 'code', width: 130, cellsRenderer: escape },
                { text: 'Ngày bắt đầu', dataField: 'date_start', width: 162, cellsRenderer: escape },
                { text: 'Ngày kết thúc', dataField: 'date_end', width: 162, cellsRenderer: escape },
                {
                    text: 'Thao tác',
                    dataField: 'actions',
                    width: 136,
                    cellsRenderer: row => CrudUI.actionButtons(row, permissions)
                }
            ]
        });
    }

    function treeSource(rows) {
        return new $.jqx.dataAdapter({
            dataType: 'array',
            localData: rows,
            id: 'id',
            dataFields: [
                { name: 'id', type: 'number' },
                { name: 'parent_id', type: 'number' },
                { name: 'code', type: 'string' },
                { name: 'org_structure_name', type: 'string' },
                { name: 'date_start', type: 'string' },
                { name: 'date_end', type: 'string' }
            ],
            hierarchy: { keyDataField: { name: 'id' }, parentDataField: { name: 'parent_id' } }
        });
    }

    function refreshLayout() {
        $(grid).jqxTreeGrid({ height: GridLayout.getGridHeight(grid) });
    }

    function selectRow(row) {
        selected = row ?? null;
        $(page).find('[data-org-selection]').text(selected ? selected.org_structure_name : 'Chưa chọn đơn vị');
        $(page).find('[data-org-action="add-child"]').prop('disabled', selected === null);
    }

    function search() {
        appliedFilters = FormSearch.getData(searchForm);
        return loadTree();
    }

    async function loadTree() {
        const version = ++reloadVersion;
        ui.loading();
        $(grid).attr('aria-busy', 'true');

        try {
            const { data: response } = await axios.get(api.tree, { params: appliedFilters });
            if (version !== reloadVersion) return;
            if (!response?.success || !Array.isArray(response.data)) {
                throw new Error(response?.message || 'Không thể tải cây tổ chức.');
            }

            selectRow(null);
            $(grid).jqxTreeGrid('clearSelection');
            $(grid).jqxTreeGrid({ source: treeSource(response.data) });
            $(grid).jqxTreeGrid('expandAll');
            ui.summary(response.data.length);
            refreshLayout();
        } catch (error) {
            if (version !== reloadVersion) return;
            ui.failed();
            showError(error.response?.data?.message || error.message || 'Không thể tải cây tổ chức.');
        } finally {
            if (version === reloadVersion) {
                $(grid).removeAttr('aria-busy');
            }
        }
    }

    function fieldSelector(field) {
        return '#OrgStructure-' + field;
    }

    function initForm() {
        const label = (index, value) => $('<span>').text(value).prop('outerHTML');
        for (const field of Object.keys(dropdowns)) {
            JqxCommon.initDropdown(fieldSelector(field), [], { renderer: label, selectionRenderer: label });
        }
        TreeDropdownSingle.init(parentPicker, {
            treeSelector: '#OrgParentTree',
            searchSelector: '#OrgParentSearch',
            statusSelector: '#OrgParentStatus',
            clearSelector: '#OrgParentClear',
            expandSelector: '#OrgParentExpand',
            collapseSelector: '#OrgParentCollapse',
            placeholder: 'Đơn vị gốc',
            treeHeight: 212,
            dropDownHeight: 332
        });
    }

    function setFieldErrors(errors = {}) {
        $(form).find('[data-field-error]').each(function () {
            const entry = errors[this.dataset.fieldError];
            const message = typeof entry === 'string' ? entry : Object.values(entry ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            $(this).siblings('input, textarea, [data-control]').attr('aria-invalid', message ? 'true' : null);
        });
    }

    async function getData(url, params = {}) {
        const { data: response } = await axios.get(url, { params });
        if (!response?.success) {
            throw new Error(response?.message || 'Không thể tải thông tin đơn vị.');
        }
        return response.data;
    }

    function childOptions(type, parentId) {
        const id = Number(parentId);
        if (!Number.isInteger(id) || id <= 0 || id > 2147483647) {
            return Promise.resolve([]);
        }
        return getData(api.options, { type, parent_id: id });
    }

    function setOptions(field, options, savedId = null) {
        const rows = [{ id: '', name: 'Không chọn' }, ...options];
        if (Number(savedId) > 0 && !options.some(option => Number(option.id) === Number(savedId))) {
            rows.push({ id: savedId, name: 'ID ' + savedId + ' (liên kết cũ)' });
        }
        const selector = fieldSelector(field);
        $(selector).jqxDropDownList({ source: rows });
        JqxCommon.setDropdown(selector, savedId);
    }

    function parentOptions(rows, row, nextMode) {
        const excluded = new Set();
        if (nextMode === 'edit') {
            const children = new Map();
            for (const item of rows) {
                const childIds = children.get(item.parent_id) ?? [];
                childIds.push(item.id);
                children.set(item.parent_id, childIds);
            }
            const pending = [row.id];
            while (pending.length) {
                const id = pending.pop();
                if (excluded.has(id)) continue;
                excluded.add(id);
                pending.push(...(children.get(id) ?? []));
            }
        }

        const options = rows.filter(item => !excluded.has(item.id));
        const parentId = Number(row.parent_id);
        if (parentId > 0 && !options.some(item => item.id === parentId)) {
            options.push({
                id: parentId,
                parent_id: null,
                name: (row.parent_name || 'ID ' + parentId) + ' (liên kết cũ)',
                disabled: true
            });
        }
        return options;
    }

    async function openModal(nextMode, id = null, parentId = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || $(saveButton).prop('disabled')) return;

        const version = ++detailVersion;
        try {
            const [options, row] = await Promise.all([
                getData(api.options),
                id === null ? Promise.resolve({ parent_id: parentId }) : getData(api.view + '/' + id)
            ]);
            const [districts, wards] = await Promise.all([
                childOptions('districts', row.province_id),
                childOptions('wards', row.district_id)
            ]);
            if (version !== detailVersion) return;

            mode = nextMode;
            editingId = id;
            binding = true;
            try {
                TreeDropdownSingle.clear(parentPicker);
                TreeDropdownSingle.setData(parentPicker, parentOptions(options.org_structures, row, nextMode));
                FormCommon.clear(form);
                for (const [field, type] of Object.entries(dropdowns)) {
                    const rows = field === 'district_id' ? districts : field === 'ward_id' ? wards : options[type];
                    setOptions(field, rows, row[field]);
                    const noParent = (field === 'district_id' && !Number(row.province_id))
                        || (field === 'ward_id' && !Number(row.district_id));
                    $(fieldSelector(field)).jqxDropDownList({ disabled: mode === 'view' || noParent });
                }
                TreeDropdownSingle.setDisabled(parentPicker, mode === 'view');
                $(form).find('input[name], textarea').prop('disabled', mode === 'view');
                FormCommon.setData(form, row);
                originalData = mode === 'edit' ? readForm() : null;
            } finally {
                binding = false;
            }

            $(saveButton).toggle(mode !== 'view');
            $(modal).find('.modal-title').text(titles[mode]);
            setFieldErrors();
            $(modal).modal('show');
        } catch (error) {
            if (version === detailVersion) {
                showError(error.response?.data?.message || error.message || 'Không thể nạp danh mục tổ chức.');
            }
        }
    }

    async function changeAddress(field) {
        if (binding || mode === 'view') return;

        const version = ++addressVersion;
        const clears = field === 'province_id' ? ['district_id', 'ward_id'] : ['ward_id'];
        binding = true;
        try {
            for (const child of clears) {
                setOptions(child, []);
                $(fieldSelector(child)).jqxDropDownList({ disabled: true });
            }
        } finally {
            binding = false;
        }

        const parent = JqxCommon.getDropdown(fieldSelector(field));
        loadingAddress = !!Number(parent);
        if (!loadingAddress) return;

        const child = clears[0];
        try {
            const rows = await childOptions(dropdowns[child], parent);
            if (version !== addressVersion) return;

            binding = true;
            try {
                setOptions(child, rows);
                $(fieldSelector(child)).jqxDropDownList({ disabled: false });
            } finally {
                binding = false;
            }
        } catch (error) {
            if (version === addressVersion) {
                showError(error.response?.data?.message || error.message || 'Không thể tải danh mục địa chỉ.');
            }
        } finally {
            if (version === addressVersion) {
                loadingAddress = false;
            }
        }
    }

    function readForm() {
        const data = FormCommon.getData(form);
        data.district_id ??= JqxCommon.getDropdown(fieldSelector('district_id')) ?? '';
        data.ward_id ??= JqxCommon.getDropdown(fieldSelector('ward_id')) ?? '';
        return data;
    }

    async function save() {
        const isAdd = mode === 'add';
        if (loadingAddress || mode === 'view' || !permissions[isAdd ? 'create' : 'edit']) return;

        const data = readForm();
        const payload = isAdd ? data : Object.fromEntries(
            Object.entries(data).filter(([field, value]) => value !== originalData[field])
        );
        if (!Object.keys(payload).length) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        const saved = await CrudCommon.withButton(saveButton, async () => {
            const $button = $(saveButton);
            const originalLabel = $button.html();
            $button.text('Đang lưu…');
            $(form).attr('aria-busy', 'true');
            setFieldErrors();
            try {
                const { data: response } = isAdd
                    ? await axios.post(api.add, payload)
                    : await axios.put(api.edit + '/' + editingId, payload);
                if (!response?.success) {
                    setFieldErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu đơn vị tổ chức.');
                    return false;
                }
                showSuccess(response.message || 'Đã lưu đơn vị tổ chức.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setFieldErrors(response?.errors);
                showError(response?.message || 'Không thể lưu đơn vị tổ chức.');
                return false;
            } finally {
                $button.html(originalLabel);
                $(form).removeAttr('aria-busy');
            }
        });

        if (saved) {
            $(modal).modal('hide');
            await loadTree();
        }
    }

    async function remove(id) {
        if (!permissions.delete || deleting.has(id) || !window.confirm('Bạn có muốn xóa đơn vị này?')) return;
        deleting.add(id);
        try {
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) {
                throw new Error(response?.message || 'Không thể xóa đơn vị tổ chức.');
            }
            showSuccess(response.message || 'Đã xóa đơn vị tổ chức.');
            await loadTree();
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa đơn vị tổ chức.');
        } finally {
            deleting.delete(id);
        }
    }

    function bindEvents() {
        FormSearch.bind(searchForm, search);
        $(window).on('resize.orgStructures', refreshLayout);
        $(grid).on('rowSelect.orgStructures', event => selectRow(event.args.row))
            .on('rowUnselect.orgStructures', () => selectRow(null));
        $(page).on('click.orgStructures', '[data-crud-action="add"]', () => openModal('add'));
        $(page).on('click.orgStructures', '[data-org-action]', function () {
            const action = this.dataset.orgAction;
            if (action === 'expand') $(grid).jqxTreeGrid('expandAll');
            if (action === 'collapse') $(grid).jqxTreeGrid('collapseAll');
            if (action === 'add-child' && selected) openModal('add', null, selected.id);
        });

        $(grid).on('click.orgStructures', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;

            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openModal(action, id);
        });

        $('#OrgStructure-province_id').on('change.orgStructures', () => changeAddress('province_id'));
        $('#OrgStructure-district_id').on('change.orgStructures', () => changeAddress('district_id'));
        $(form).on('submit.orgStructures', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('shown.bs.modal', () => {
            TreeDropdownSingle.refresh(parentPicker);
            if (mode !== 'view') $('#OrgStructure-code').trigger('focus');
        }).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
                return;
            }
            detailVersion++;
            addressVersion++;
            loadingAddress = false;
        });
    }
})();
