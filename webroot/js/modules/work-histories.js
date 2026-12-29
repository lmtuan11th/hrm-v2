(() => {
    'use strict';

    const page = '#workHistoryPage';
    const search = '#workHistorySearch';
    const form = '#workHistoryForm';
    const gridId = '#workHistoryGrid';
    const modal = $('#workHistoryModal');
    const saveButton = modal.find('.btn-crud-save');
    const { api, permissions, employeeId } = JSON.parse($('#workHistoryConfig').text());
    const lookups = {};
    const deleting = new Set();
    const dates = ['date_effective', 'date_expiry', 'date_quit'];
    const none = '__history_none__';
    let grid;
    let ui;
    let pageNumber = 1;
    let filters = employeeId ? { employee_id: employeeId } : {};
    let sort = {};
    let revision = 0;
    let codeRevision = 0;
    let mode;
    let source;
    let initial;
    let catalogs;
    let opening = false;
    let saving = false;
    let binding = false;
    let initialized = false;

    $(function () {
        if (employeeId) {
            $('#employee-histories-tab').on('shown.bs.tab', () => {
                if (!grid) start();
                else load(1);
            });
        } else {
            start();
        }
    });

    async function get(url) {
        const { data } = await axios.get(url);
        if (!data?.success) throw new Error(data?.message || 'Không thể tải dữ liệu.');
        return data.data;
    }

    function report(error) {
        showError(error.response?.data?.message || error.message || 'Không thể xử lý lịch sử công tác.');
    }

    async function start() {
        if (!employeeId) {
            initControls(search);
            FormSearch.bind(search, () => {
                filters = Object.fromEntries(Object.entries(FormSearch.getData(search))
                    .filter(([, value]) => value !== '' && value != null && value !== none));
                load(1);
            });
        }
        grid = createGrid();
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        $(page).on('click', '[data-history-page]', function () {
            load(pageNumber + Number(this.dataset.historyPage));
        });
        $('#historyPageSize').on('change', () => load(1));
        $(page).on('click', '[data-crud-action="add"]', () => open('add'));
        $(gridId).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            const action = this.dataset.crudAction;
            if (!Number.isSafeInteger(id) || id <= 0) return;
            if (action === 'delete') remove(id);
            else open(action, id);
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
        modal.on('hide.bs.modal', event => {
            if (saving) event.preventDefault();
        });
        modal.on('shown.bs.modal', () => {
            TreeDropdownSingle.refresh('#wh-org_structure_id');
            modal.find('.modal-body').scrollTop(0);
        });
        load(1);
        if (!employeeId) {
            try {
                const options = await get(api.getOptions);
                bindReferences(search, options, {});
            } catch (error) {
                report(error);
            }
        }
    }

    function createGrid() {
        const fields = [
            ['code', 'Mã lịch sử', 125, true],
            ['employee_code', 'Mã nhân viên', 135, true],
            ['employee_name', 'Họ và tên', 190, true],
            ['org_structure_name', 'Đơn vị công tác', 200],
            ['location_name', 'Địa điểm', 160],
            ['job_title_name', 'Chức danh', 165],
            ['position_name', 'Vị trí', 160],
            ['att_grade_type_name', 'Phương thức tính công', 200],
            ['date_effective', 'Ngày hiệu lực', 145, true],
            ['date_expiry', 'Ngày hết hiệu lực', 160, true],
            ['date_quit', 'Ngày nghỉ việc', 145, true],
            ['status', 'Trạng thái', 145]
        ];
        const actions = {
            text: 'Thao tác', datafield: 'actions', pinned: true, sortable: false, width: 164,
            cellsrenderer(row) {
                const id = Number($(gridId).jqxGrid('getrowdata', row)?.id);
                const buttons = CrudUI.actionButtons(id, permissions);
                if (!buttons || !permissions.create) return buttons;
                const next = $('<button>', {
                    type: 'button', class: 'crud-icon-btn crud-icon-view',
                    'data-id': id, 'data-crud-action': 'createNext',
                    title: 'Tạo lịch sử tiếp theo', 'aria-label': 'Tạo lịch sử tiếp theo'
                }).append('<i class="feather icon-copy" aria-hidden="true"></i>');
                return $(buttons).append(next)[0].outerHTML;
            }
        };
        return GridCommon.create(gridId, {
            url: api.getWorkHistories,
            columns: [
                actions, GridCommon.numberColumn(),
                ...fields.map(([datafield, text, width, sortable = false]) => ({
                    datafield, text, width, sortable,
                    cellsrenderer: dates.includes(datafield) ? CrudUI.dateCell : GridCommon.textCell
                }))
            ],
            datafields: [{ name: 'id', type: 'number' }, ...fields.map(([name]) => ({ name, type: 'string' }))],
            layout: employeeId ? null : { minHeight: 300, bottomSpacing: 80 },
            options: {
                pageable: false, rowsheight: employeeId ? 40 : 46,
                localization: { emptydatastring: 'Chưa có lịch sử công tác phù hợp.' }
            },
            onSort(column, direction) {
                const next = direction == null ? {} : {
                    sort_by: column,
                    sort_direction: ['true', 'asc', 'a', 'ascending'].includes(String(direction).toLowerCase()) ? 'asc' : 'desc'
                };
                if (next.sort_by === sort.sort_by && next.sort_direction === sort.sort_direction) return;
                sort = next;
                load(1);
            },
            onLoaded({ meta }) {
                pageNumber = meta.page;
                const last = Math.max(1, Math.ceil(meta.total / meta.page_size));
                $('#historyPageNumber').text('Trang ' + pageNumber + '/' + last);
                $('[data-history-page="-1"]').prop('disabled', pageNumber <= 1);
                $('[data-history-page="1"]').prop('disabled', pageNumber >= last);
                ui.summary(meta.total);
            }
        });
    }

    async function load(number) {
        const request = ++revision;
        ui.loading();
        const loaded = await grid.load({ ...filters, ...sort, page: number, page_size: $('#historyPageSize').val() }, false);
        if (!loaded && request === revision) ui.failed();
    }

    function initControls(container) {
        const isFilter = container === search;
        const tree = isFilter ? '#wh-filter-org_structure_id' : '#wh-org_structure_id';
        TreeDropdownSingle.init(tree, {
            treeSelector: tree + '-tree', searchSelector: tree + '-search', clearSelector: tree + '-clear',
            statusSelector: tree + '-status', expandSelector: tree + '-expand', collapseSelector: tree + '-collapse',
            treeHeight: 210, placeholder: '-- Chọn đơn vị --'
        });
        $(tree).on('treechange.history', () => $(tree).trigger('change'));
        $(container).find('[data-employee-lookup]').each(function () {
            const lookup = EmployeeLookup.init(this, api.lookup, 'work-histories');
            if (!isFilter) lookups[$(this).find('[data-field]').attr('data-field')] = lookup;
        });
        $(container).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this, { showDeleteButton: true });
            $(this).find('input').attr('aria-labelledby', this.id + '-label');
        });
        const render = (index, label) => $('<span>').text(label).prop('outerHTML');
        $(container).find('[data-history-reference]').each(function () {
            JqxCommon.initDropdown(this, [], {
                placeHolder: this.dataset.placeholder, renderer: render,
                selectionRenderer: (element, index, label) => render(index, label)
            });
            $(this).on('select.history', event => {
                if (event.args?.item?.value === none) queueMicrotask(() => JqxCommon.setDropdown(this, null));
            });
        });
        if (isFilter) {
            // jqxDateTimeInput otherwise restores today after the native reset.
            $(container)[0].addEventListener('reset', event => {
                event.stopImmediatePropagation();
                $(tree + '-search').val('').trigger('input');
            }, true);
        } else {
            $('#wh-employee_id').on('change.history', updateEmployeeCode);
            $('#wh-position_id').on('change.history', () => {
                if (binding || mode === 'view') return;
                const position = Number(JqxCommon.getDropdown('#wh-position_id'));
                const titles = catalogs.job_title_id ?? [];
                setSource($('#wh-job_title_id')[0], titles.filter(item => !position || item.parent_id === position), {});
            });
        }
    }

    function historicalLabel(row, field) {
        const name = row[field.replace(/_id$/, '_name')];
        return (name || 'ID ' + row[field]) + (Number(row[field + '_deleted']) === 1 ? ' (đã xóa)' : '');
    }

    function setSource(element, options, row) {
        const field = element.dataset.field;
        const id = row[field];
        const rows = [{ id: none, name: 'Bỏ chọn' }, ...(options ?? [])];
        if (id != null && !rows.some(item => String(item.id) === String(id))) {
            rows.push({ id, name: historicalLabel(row, field), disabled: true });
        }
        $(element).jqxDropDownList({ source: rows, disabled: !options || (element.closest(form) && mode === 'view') });
        $(element).siblings('[data-history-note]').text(options ? '' : 'Danh mục chưa cấu hình').prop('hidden', !!options);
        JqxCommon.setDropdown(element, id);
    }

    function bindReferences(container, options, row) {
        const tree = container === search ? '#wh-filter-org_structure_id' : '#wh-org_structure_id';
        const units = [...(options.org_structure_id ?? [])];
        if (row.org_structure_id && !units.some(unit => Number(unit.id) === Number(row.org_structure_id))) {
            units.push({ id: row.org_structure_id, name: historicalLabel(row, 'org_structure_id'), disabled: true });
        }
        TreeDropdownSingle.setData(tree, units);
        TreeDropdownSingle.setDisabled(tree, !options.org_structure_id || (container === form && mode === 'view'));
        $(container).find('[data-history-reference]').each(function () {
            const field = this.dataset.field;
            let items = options[field];
            if (field === 'job_title_id' && row.position_id && items) {
                items = items.filter(item => Number(item.parent_id) === Number(row.position_id));
            }
            setSource(this, items, row);
        });
    }

    async function updateEmployeeCode() {
        if (binding || mode !== 'add') return;
        const request = ++codeRevision;
        const id = Number(JqxCommon.getDropdown('#wh-employee_id'));
        $('#wh-employee_code').val('');
        if (!id) return;
        try {
            const employee = await get(api.employeeCode + '/' + id);
            if (request === codeRevision) $('#wh-employee_code').val(employee.code ?? '');
        } catch (error) {
            if (request === codeRevision) report(error);
        }
    }

    async function open(action, id = null) {
        const right = ['add', 'createNext'].includes(action) ? 'create' : action;
        if (!permissions[right] || opening || modal.hasClass('show')) return;
        opening = true;
        binding = true;
        ++codeRevision;
        try {
            mode = action;
            if (!initialized) {
                initControls(form);
                initialized = true;
            }
            [catalogs, source] = await Promise.all([
                get(api.getOptions), id ? get(api.view + '/' + id) : Promise.resolve({})
            ]);
            if (id && employeeId && Number(source.employee_id) !== employeeId) {
                throw new Error('Lịch sử không thuộc nhân viên đang xem.');
            }
            const row = { ...source };
            const next = mode === 'createNext';
            const viewing = mode === 'view';
            if (next) {
                for (const key of ['id', 'code', ...dates, 'reason_resign_id', 'other_reason_resign', 'description']) {
                    delete row[key];
                }
            }
            if (next || (employeeId && mode === 'add')) {
                const employee = await get(api.employeeCode + '/' + (employeeId ?? source.employee_id));
                Object.assign(row, { employee_id: employee.id, employee_name: employee.employee_name, employee_code: employee.code });
            }
            FormCommon.clear(form);
            bindReferences(form, catalogs, row);
            for (const [field, lookup] of Object.entries(lookups)) {
                lookup.setDisabled(viewing || (field === 'employee_id' && (mode !== 'add' || !!employeeId)));
                lookup.bind({
                    [field]: row[field],
                    employee_code: field === 'employee_id' ? row.employee_code : null,
                    employee_name: historicalLabel(row, field)
                });
            }
            $(form).find('input[name],textarea[name]').prop('disabled', viewing);
            $(form).find('[data-control="jqx-date"]').jqxDateTimeInput({ disabled: viewing, showDeleteButton: !viewing });
            FormCommon.setData(form, row);
            $('#wh-employee_code').val(row.employee_code ?? '');
            const from = source.date_effective?.slice(0, 10) || 'chưa rõ';
            $('#historySource').prop('hidden', !next).text('Sao chép phân công từ ngày ' + from +
                '. Chọn ngày hiệu lực mới và kiểm tra lại các danh mục trước khi lưu.');
            initial = FormCommon.getData(form);
            const titles = {
                add: 'Thêm lịch sử công tác', edit: 'Chỉnh sửa lịch sử công tác',
                view: 'Chi tiết lịch sử công tác', createNext: 'Tạo lịch sử tiếp theo'
            };
            modal.find('.modal-title').text(titles[mode]);
            saveButton.prop('hidden', viewing).prop('disabled', viewing);
            modal.modal('show');
        } catch (error) {
            report(error);
        } finally {
            binding = false;
            opening = false;
        }
    }

    async function save() {
        if (mode === 'view' || saving || opening) return;
        const saved = await CrudCommon.withButton(saveButton, async () => {
            saving = true;
            try {
                const data = FormCommon.getData(form);
                if (mode === 'add' && employeeId) data.employee_id = employeeId;
                const payload = {};
                for (const [field, value] of Object.entries(data)) {
                    if (mode === 'edit' && initial[field] === value) continue;
                    payload[field] = value === '' || value === none ? null : value;
                    if (mode === 'edit' && dates.includes(field) && value && source[field]) {
                        payload[field] += source[field].slice(10);
                    }
                }
                if (mode === 'edit' && !Object.keys(payload).length) {
                    showWarning('Không có thay đổi cần lưu.');
                    return false;
                }
                if (mode !== 'edit' && !payload.date_effective) {
                    showWarning('Vui lòng chọn ngày hiệu lực.');
                    return false;
                }
                const close = mode === 'createNext' && !source.date_expiry && !source.date_quit;
                if (close && !permissions.edit) {
                    showWarning('Cần quyền sửa để đóng lịch sử đang mở.');
                    return false;
                }
                if (close && payload.date_effective <= source.date_effective?.slice(0, 10)) {
                    showWarning('Ngày hiệu lực mới phải sau ngày hiệu lực của lịch sử nguồn.');
                    return false;
                }
                if (mode !== 'add') {
                    const message = close
                        ? 'Đóng lịch sử nguồn vào cuối ngày ' + moment(payload.date_effective).subtract(1, 'day').format('DD/MM/YYYY') +
                            ' và tạo lịch sử mới? Cả hai thay đổi sẽ được lưu cùng nhau.'
                        : 'Xác nhận lưu thay đổi lịch sử công tác của nhân viên này?';
                    if (!await CrudCommon.confirmAction(message)) return false;
                }
                if (close) payload.close_previous = true;
                const url = api[mode] + (mode === 'add' ? '' : '/' + source.id);
                const response = mode === 'edit' ? await axios.put(url, payload) : await axios.post(url, payload);
                if (!response.data?.success) throw new Error(response.data?.message || 'Không thể lưu lịch sử.');
                showSuccess(response.data.message);
                return true;
            } catch (error) {
                report(error);
                return false;
            } finally {
                saving = false;
            }
        });
        if (saved) {
            modal.modal('hide');
            load(mode === 'edit' ? pageNumber : 1);
        }
    }

    async function remove(id) {
        if (!permissions.delete || deleting.has(id)) return;
        deleting.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Xóa mềm lịch sử này? Các khoảng hiệu lực khác sẽ giữ nguyên.')) return;
            const { data } = await axios.delete(api.delete + '/' + id);
            if (!data?.success) throw new Error(data?.message || 'Không thể xóa lịch sử công tác.');
            showSuccess(data.message);
            load(pageNumber);
        } catch (error) {
            report(error);
        } finally {
            deleting.delete(id);
        }
    }
})();
