(() => {
    'use strict';

    const page = '#pageEmployeeDuties';
    const search = '#formSearchEmployeeDuties';
    const form = '#formEmployeeDuty';
    const gridSelector = '#gridEmployeeDuties';
    const $modal = $('#modalEmployeeDuty');
    const $save = $modal.find('.btn-crud-save');
    const fields = AttendanceConfigurationFields;
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let grid;
    let ui;
    let opening = false;
    let mode;
    let editingId;
    let original = {};
    let filters = {};
    let version = 0;
    let catalogRequest;
    let labels;
    let defaults;
    let transitions;
    let status;
    let changingStatus = false;
    let employee;

    $(function () {
        ({ api, permissions, labels, defaults, transitions } = JSON.parse($('#EmployeeDutiesConfig').text()));
        fields.init(form);
        fields.init(search);
        EmployeeLookup.init($(search).find('[data-employee-lookup]'), api.employeeLookup, 'employee-duties');
        employee = EmployeeLookup.init($(form).find('[data-employee-lookup]'), api.employeeLookup, 'employee-duties');
        catalogs().then(options => {
            fields.options(search, options);
        }).catch(error => {
            showError(error.response?.data?.message || error.message || 'Không thể tải bộ lọc.');
        });
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    const editable = record?.status === 'Draft' || record?.status === 'Rejected';
                    return CrudUI.actionButtons(record?.id, {
                        ...permissions, edit: permissions.edit && editable, delete: permissions.delete && editable
                    });
                }
            },
                GridCommon.numberColumn(),
                { text: 'Mã', datafield: 'code', minwidth: 110, cellsrenderer: GridCommon.textCell },
                { text: 'Nhân viên', datafield: 'employee_name', minwidth: 175, cellsrenderer: GridCommon.textCell },
                { text: 'Ngày trực', datafield: 'duty_date', minwidth: 136, cellsrenderer: dateCell },
                { text: 'Loại trực', datafield: 'duty_type_name', minwidth: 175, cellsrenderer: GridCommon.textCell },
                { text: 'Chính sách', datafield: 'policy_name', minwidth: 175, cellsrenderer: GridCommon.textCell },
                { text: 'Trạng thái', datafield: 'status', minwidth: 110, cellsrenderer: (row, field, value) => labeledCell(row, field, value, 'status') },
            ],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'code', type: 'string' },
                { name: 'employee_name', type: 'string' },
                { name: 'duty_date', type: 'string' },
                { name: 'duty_type_name', type: 'string' },
                { name: 'policy_name', type: 'string' },
                { name: 'status', type: 'string' },
            ],
            options: { rowsheight: 44, localization: { emptydatastring: 'Không có bản ghi phù hợp.' } },
            layout: { minHeight: 300, bottomSpacing: 30 }
        });
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        FormSearch.bind(search, () => {
            filters = FormSearch.getData(search);
            load();
        });
        bindEvents();
        load();
        const dutyId = Number(new URLSearchParams(window.location.search).get('duty_id'));
        if (Number.isSafeInteger(dutyId) && dutyId > 0) open('view', dutyId);
    });

    function dateCell(row, field, value) {
        const display = /^\d{4}-\d{2}-\d{2}/.test(value)
            ? value.slice(8, 10) + '/' + value.slice(5, 7) + '/' + value.slice(0, 4) + value.slice(10)
            : '';
        return GridCommon.textCell(row, field, display);
    }

    function dateCellText(value) {
        return value.slice(8, 10) + '/' + value.slice(5, 7) + '/' + value.slice(0, 4) + value.slice(10);
    }

    function labeledCell(row, field, value, kind) {
        const items = labels[kind];
        const display = Object.hasOwn(items, value) ? items[value] : '';
        return GridCommon.textCell(row, field, display);
    }

    async function load(keepPage = false) {
        const loading = ++version;
        const $grid = $(gridSelector);
        const current = $grid.jqxGrid('getpaginginformation').pagenum;
        ui.loading();
        const success = await grid.load(filters, !keepPage);
        if (loading !== version) return;
        if (success) {
            if (keepPage) {
                const last = Math.max(0, $grid.jqxGrid('getpaginginformation').pagescount - 1);
                $grid.jqxGrid('gotopage', Math.min(current, last));
            }
            ui.summary($grid.jqxGrid('getrows').length);
        } else {
            ui.failed();
        }
        grid.refreshLayout();
    }

    function catalogs() {
        catalogRequest ??= axios.get(api.options).then(({ data }) => {
            if (!data?.success) throw new Error(data?.message || 'Không thể tải danh mục.');
            return data.data;
        }).catch(error => {
            catalogRequest = null;
            throw error;
        });
        return catalogRequest;
    }

    async function open(nextMode, id = null) {
        if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || $modal.hasClass('show')) return;
        opening = true;
        try {
            const options = await catalogs();
            let record = { ...defaults };
            if (id !== null) {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải bản ghi.');
                record = data.data;
            }
            mode = nextMode;
            editingId = id;
            employee.bind(record);
            employee.setDisabled(mode === 'view');
            status = record.status;
            $modal.find('[data-duty-workflow]').prop('hidden', !status);
            const state = Object.hasOwn(labels.status, status) ? labels.status[status] : '';
            const approval = record.approved_at ? ' · Duyệt lúc ' + dateCellText(record.approved_at) : '';
            $modal.find('[data-duty-status]').text(state + approval);
            $modal.find('[data-duty-transition]').each(function () {
                const action = this.dataset.dutyTransition;
                this.hidden = mode !== 'view' || !permissions[action] || !transitions[action][0].includes(status);
            });
            fields.bind(form, options, record, mode === 'view');
            original = FormCommon.getData(form);
            fields.errors(form);
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text((({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode]) + ' · Phân công trực nhân viên');
            $modal.modal('show');
        } catch (error) {
            opening = false;
            showError(error.response?.data?.message || error.message || 'Không thể tải bản ghi.');
        }
    }

    async function save() {
        const adding = mode === 'add';
        if ($save.prop('disabled') || mode === 'view' || !permissions[adding ? 'create' : 'edit']) return;
        const current = FormCommon.getData(form);
        const data = adding ? current : Object.fromEntries(Object.entries(current).filter(([field, value]) => value !== original[field]));
        if (!Object.keys(data).length) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }
        fields.errors(form);
        const saved = await CrudCommon.withButton($save, async () => {
            const label = $save.html();
            $save.text('Đang lưu…').attr('aria-busy', 'true');
            try {
                const { data: response } = await (adding ? axios.post(api.add, data) : axios.put(api.edit + '/' + editingId, data));
                if (!response?.success) {
                    fields.errors(form, response?.errors);
                    showError(response?.message || 'Không thể lưu bản ghi.');
                    return false;
                }
                showSuccess(response.message || 'Đã lưu bản ghi.');
                return true;
            } catch (error) {
                fields.errors(form, error.response?.data?.errors);
                showError(error.response?.data?.message || 'Không thể lưu bản ghi.');
                return false;
            } finally {
                $save.html(label).removeAttr('aria-busy');
            }
        });
        if (saved) {
            $modal.modal('hide');
            await load(!adding);
        }
    }

    async function remove(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;
        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete()) return;
            const { data } = await axios.delete(api.delete + '/' + id);
            if (!data?.success) throw new Error(data?.message || 'Không thể xóa bản ghi.');
            showSuccess(data.message || 'Đã xóa bản ghi.');
            await load(true);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể xóa bản ghi.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    async function changeStatus(button) {
        const action = button.dataset.dutyTransition;
        if (changingStatus || mode !== 'view' || !permissions[action] || !transitions[action][0].includes(status)) return;
        changingStatus = true;
        try {
            const done = await CrudCommon.withButton($(button), async () => {
                const { data } = await axios.post(api[action] + '/' + editingId);
                if (!data?.success) throw new Error(data?.message || 'Không thể cập nhật trạng thái.');
                showSuccess(data.message || 'Đã cập nhật trạng thái.');
                return true;
            });
            if (done) {
                changingStatus = false;
                $modal.modal('hide');
                await load(true);
            }
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể cập nhật trạng thái.');
        } finally {
            changingStatus = false;
        }
    }

    function bindEvents() {
        $(page).on('click', '[data-crud-action="add"]', () => open('add'));
        $modal.on('click', '[data-duty-transition]', function () { changeStatus(this); });
        $(gridSelector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'view' || action === 'edit') open(action, id);
            if (action === 'delete') remove(id);
        });
        $modal.on('shown.bs.modal', () => {
            opening = false;
            $save.prop('disabled', mode === 'view');
        });
        $modal.on('hide.bs.modal', event => {
            if (changingStatus || $save.attr('aria-busy') === 'true') event.preventDefault();
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
    }
})();
