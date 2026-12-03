(() => {
    'use strict';

    const page = '#pageEmployees';
    const searchForm = '#formSearchEmployees';
    const orgPicker = '#employeeFilter-org';
    const gridSelector = '#gridEmployees';
    const allOptions = { id: '__all_employee_filter_options_placeholder__', name: '-- Tất cả --' };
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let grid;
    let ui;
    let pageNumber = 1;
    let pageSize = 20;
    let lastPage = 1;
    let loadVersion = 0;
    let filters = {};

    $(function () {
        ({ api, permissions } = JSON.parse($('#employeesConfig').text()));
        initFilters();
        initGrid();
        FormSearch.bind(searchForm, search);
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        bindActions();
        search();
        loadOptions();
    });

    function initFilters() {
        document.querySelector(searchForm).addEventListener('reset', event => {
            // Keep the native reset. The jqx date listener would set today after FormSearch clears it.
            event.stopImmediatePropagation();
            $(orgPicker + '-search').val('').trigger('input');
        }, true);
        const renderLabel = (index, label) => $('<span>').text(label).prop('outerHTML');
        $(searchForm).find('[data-control="jqx-dropdown"]').each(function () {
            JqxCommon.initDropdown(this, [], {
                placeHolder: allOptions.name, renderer: renderLabel, selectionRenderer: renderLabel
            });
            $(this).on('select.employees', event => {
                if (event.args?.item?.value === allOptions.id) {
                    queueMicrotask(() => JqxCommon.setDropdown(this, null));
                }
            });
        });
        $(searchForm).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this);
            $(this).find('input').attr('aria-labelledby', this.getAttribute('aria-labelledby'));
        });
        TreeDropdownMulti.init(orgPicker, {
            treeSelector: orgPicker + '-tree',
            searchSelector: orgPicker + '-search',
            clearSelector: orgPicker + '-clear',
            checkAllSelector: orgPicker + '-check-all',
            statusSelector: orgPicker + '-status',
            expandSelector: orgPicker + '-expand',
            collapseSelector: orgPicker + '-collapse',
            treeHeight: 212,
            placeholder: allOptions.name
        });
        $(orgPicker).on('treechange.employees', () => $(orgPicker).trigger('change'));
    }

    async function loadOptions() {
        TreeDropdownMulti.setLoading(orgPicker, true);
        try {
            const { data: response } = await axios.get(api.options, {
                params: { types: 'org_structures,locations,positions,job_titles,employee_types,employee_statuses' }
            });
            if (!response?.success) {
                throw new Error(response?.message || 'Không thể tải bộ lọc.');
            }

            const options = response.data;
            TreeDropdownMulti.setData(orgPicker, options.org_structures);
            const setSource = (target, rows) => {
                $(target).jqxDropDownList({ source: [allOptions, ...rows] });
                JqxCommon.setDropdown(target, null);
            };
            $(searchForm).find('[data-option-type]').not('#employeeFilter-job_title_id').each(function () {
                setSource(this, options[this.dataset.optionType]);
            });
            const updateTitles = () => {
                const position = Number(JqxCommon.getDropdown('#employeeFilter-position_id'));
                const rows = position ? options.job_titles.filter(option => option.parent_id === position) : options.job_titles;
                setSource('#employeeFilter-job_title_id', rows);
            };
            updateTitles();
            $('#employeeFilter-position_id').on('change.employees', updateTitles);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể tải bộ lọc.');
        } finally {
            TreeDropdownMulti.setLoading(orgPicker, false);
        }
    }

    function initGrid() {
        const fields = [
            ['Mã', 'code', 110], ['Họ và tên', 'employee_name', 190],
            ['Đơn vị', 'org_structure_name', 165], ['Địa điểm', 'location_name', 130],
            ['Vị trí', 'position_name', 140], ['Chức danh', 'job_title_name', 160],
            ['Ngày vào làm', 'date_employment', 125], ['Trạng thái', 'status', 115]
        ];
        const columns = fields.map(([text, datafield, minwidth]) => ({
            text, datafield, minwidth,
            cellsrenderer: datafield === 'date_employment' ? CrudUI.dateCell : GridCommon.textCell
        }));
        columns.unshift({
            text: 'Thao tác',
            datafield: 'actions',
            width: 132,
            pinned: true,
            sortable: false,
            cellsrenderer(row) {
                return CrudUI.actionButtons($(gridSelector).jqxGrid('getrowdata', row)?.id, permissions);
            }
        });

        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields: [
                { name: 'id', type: 'number' },
                ...fields.map(([, name]) => ({ name, type: 'string' }))
            ],
            layout: { minHeight: 300, bottomSpacing: 72 },
            options: {
                pageable: false,
                sortable: false,
                rowsheight: 46,
                selectionmode: 'singlerow',
                localization: { emptydatastring: 'Không có nhân viên phù hợp.' }
            },
            onLoaded({ meta }) {
                pageNumber = meta.page;
                pageSize = meta.page_size;
                lastPage = Math.max(1, Math.ceil(meta.total / pageSize));
                $('#employeePageStatus').text('Trang ' + pageNumber + '/' + lastPage);
                $('[data-employee-page="previous"]').prop('disabled', pageNumber <= 1);
                $('[data-employee-page="next"]').prop('disabled', pageNumber >= lastPage);
                ui.summary(meta.total);
            }
        });
    }

    function search() {
        const input = FormSearch.getData(searchForm);
        filters = Object.fromEntries(Object.entries(input).filter(([field, value]) =>
            field !== 'org_structure_ids' && value !== '' && value !== allOptions.id
        ));
        if (input.org_structure_ids?.length) filters.org_structure_ids = input.org_structure_ids.join(',');
        return loadPage(1);
    }

    async function loadPage(targetPage) {
        const version = ++loadVersion;
        ui.loading();
        const loaded = await grid.load({ ...filters, page: targetPage, page_size: $('#employeePageSize').val() }, false);
        if (version === loadVersion && !loaded) ui.failed();
    }

    async function deleteEmployee(id) {
        if (!permissions.delete || pendingDeletes.has(id) || !window.confirm('Bạn có muốn xóa hồ sơ nhân viên này?')) {
            return;
        }

        pendingDeletes.add(id);
        try {
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) {
                throw new Error(response?.message || 'Không thể xóa nhân viên.');
            }
            showSuccess(response.message || 'Đã xóa nhân viên.');
            await loadPage(pageNumber);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa nhân viên.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindActions() {
        $('#employeePageSize').on('change.employees', () => loadPage(1));
        $(page).on('click.employees', '[data-employee-page]', function () {
            const next = pageNumber + (this.dataset.employeePage === 'next' ? 1 : -1);
            if (next >= 1 && next <= lastPage) loadPage(next);
        });
        $(page).on('click.employees', '[data-crud-action="add"]', () => {
            if (permissions.create) window.location.assign(api.add);
        });
        $(gridSelector).on('click.employees', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'delete') deleteEmployee(id);
            if ((action === 'view' || action === 'edit') && permissions[action]) {
                window.location.assign(api[action] + '/' + id);
            }
        });
    }
})();
