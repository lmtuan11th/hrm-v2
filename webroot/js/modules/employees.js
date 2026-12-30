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
        $(searchForm).find('[data-control="jqx-dropdown"]').each(function () {
            JqxCommon.initDropdown(this, [], {
                height: 34,
                placeHolder: allOptions.name
            });
            $(this).on('select.employees', event => {
                if (event.args?.item?.value === allOptions.id) {
                    queueMicrotask(() => JqxCommon.setDropdown(this, null));
                }
            });
        });
        $(searchForm).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this, { height: 34 });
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
            height: 34,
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

    function nameCell(row, column, value) {
        const name = String(value ?? '').trim();
        const parts = name.split(/\s+/);
        const initials = [parts[0], parts.length > 1 ? parts.at(-1) : '']
            .map(part => part.slice(0, 1)).join('').toLocaleUpperCase('vi');
        const cell = $('<div class="employee-name-cell">').attr('title', name);
        const avatar = $('<span class="employee-initials" aria-hidden="true">').text(initials);
        if (!initials) avatar.append('<i class="feather icon-user"></i>');
        cell.append(avatar, $('<span>').text(name || '—'));
        return cell[0].outerHTML;
    }

    function statusCell(row, column, value) {
        const status = String(value ?? '').trim();
        const badge = $('<span class="employee-profile-status">').attr('data-status', status).text(status || '—');
        return $('<div class="employee-status-cell">').append(badge)[0].outerHTML;
    }

    function initGrid() {
        const fields = [
            ['Mã NV', 'code', 88], ['Họ và tên', 'employee_name', 195, nameCell],
            ['Đơn vị', 'org_structure_name', 143], ['Địa điểm', 'location_name', 110],
            ['Vị trí', 'position_name', 106], ['Chức danh', 'job_title_name', 138],
            ['Ngày vào làm', 'date_employment', 106, CrudUI.dateCell], ['Trạng thái', 'status', 116, statusCell]
        ];
        const columns = fields.map(([text, datafield, minwidth, cellsrenderer = GridCommon.textCell]) => ({
            text, datafield, minwidth, cellsrenderer,
            width: ['employee_name', 'org_structure_name', 'job_title_name'].includes(datafield) ? 'auto' : minwidth
        }));
        columns.unshift({
            text: 'Thao tác',
            datafield: 'actions',
            width: 116,
            align: 'center',
            pinned: true,
            sortable: false,
            cellsrenderer(row) {
                const buttons = CrudUI.actionButtons($(gridSelector).jqxGrid('getrowdata', row)?.id, permissions);
                if (!buttons) return '';
                const actions = $(buttons);
                actions.find('[data-crud-action="view"]').attr({ title: 'Xem hồ sơ', 'aria-label': 'Xem hồ sơ' });
                return actions[0].outerHTML;
            }
        });

        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields: [
                { name: 'id', type: 'number' },
                ...fields.map(([, name]) => ({ name, type: 'string' }))
            ],
            layout: { minHeight: 300, bottomSpacing: 96 },
            options: {
                pageable: false,
                sortable: false,
                rowsheight: 40,
                columnsheight: 36,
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

    function readFilters() {
        const input = FormSearch.getData(searchForm);
        const values = Object.fromEntries(Object.entries(input).filter(([field, value]) =>
            field !== 'org_structure_ids' && value !== '' && value !== allOptions.id
        ));
        if (input.org_structure_ids?.length) values.org_structure_ids = input.org_structure_ids.join(',');
        return values;
    }

    function search() {
        filters = readFilters();
        return loadPage(1);
    }

    async function exportExcel() {
        try {
            const { data, headers } = await axios.get(api.export, {
                params: readFilters(), responseType: 'blob', timeout: 90000
            });
            if (!headers['content-type']?.includes('spreadsheetml')) {
                throw new Error('Không nhận được tệp Excel.');
            }
            const link = document.createElement('a');
            link.href = URL.createObjectURL(data);
            link.download = headers['content-disposition']?.match(/filename="?([\w-]+\.xlsx)/)?.[1]
                || 'DanhSachNhanVien.xlsx';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        } catch (error) {
            let data = error.response?.data;
            if (data instanceof Blob) {
                try {
                    data = JSON.parse(await data.text());
                } catch {
                    data = null;
                }
            }
            showError(data?.message || error.message || 'Không thể xuất Excel.');
        }
    }

    async function loadPage(targetPage) {
        const version = ++loadVersion;
        ui.loading();
        const loaded = await grid.load({ ...filters, page: targetPage, page_size: $('#employeePageSize').val() }, false);
        if (version === loadVersion && !loaded) ui.failed();
    }

    async function deleteEmployee(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;

        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa hồ sơ nhân viên này?')) return;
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
        $(page).on('click.employees', '[data-crud-action="export"]', function () {
            if (api.export) CrudCommon.withButton(this, exportExcel);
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
