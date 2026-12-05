(() => {
    'use strict';

    const page = '#pageOvertimes';
    const search = '#formSearchOvertimes';
    const form = '#formOvertime';
    const gridSelector = '#gridOvertimes';
    const $modal = $('#modalOvertime');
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
    const lookups = new Map();
    const people = {
        employee_id: 'employee', current_approve_by: 'current_approver', next_approve_by: 'next_approver'
    };

    $(function () {
        ({ api, permissions } = JSON.parse($('#OvertimesConfig').text()));
        fields.init(form);
        fields.init(search);
        EmployeeLookup.init($(search).find('[data-employee-lookup]'), api.employeeLookup, 'overtimes');
        $(form).find('[data-employee-lookup]').each(function () {
            const field = this.querySelector('[data-field]').dataset.field;
            lookups.set(field, EmployeeLookup.init(this, api.employeeLookup, 'overtimes'));
        });
        catalogs().then(options => fields.options(search, options)).catch(error => {
            showError(error.response?.data?.message || error.message || 'Không thể tải bộ lọc.');
        });
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            },
                GridCommon.numberColumn(),
                { text: 'Mã đơn', datafield: 'code', minwidth: 115, cellsrenderer: GridCommon.textCell },
                { text: 'Mã NV', datafield: 'employee_code', minwidth: 105, cellsrenderer: GridCommon.textCell },
                { text: 'Nhân viên', datafield: 'employee_name', minwidth: 170, cellsrenderer: GridCommon.textCell },
                { text: 'Ca làm việc', datafield: 'shift_name', minwidth: 160, cellsrenderer: GridCommon.textCell },
                { text: 'Ngày tăng ca', datafield: 'work_date', minwidth: 178, cellsrenderer: dateCell },
                { text: 'Giờ bắt đầu', datafield: 'in_time', minwidth: 178, cellsrenderer: dateCell },
                { text: 'Giờ kết thúc', datafield: 'out_time', minwidth: 178, cellsrenderer: dateCell },
                { text: 'Giờ đăng ký theo loại', datafield: 'overtime_details', minwidth: 235, cellsrenderer: detailsCell },
                { text: 'Giờ đã duyệt', datafield: 'approved_hours', minwidth: 122, cellsrenderer: GridCommon.textCell },
                { text: 'Trạng thái', datafield: 'status', minwidth: 115, cellsrenderer: statusCell },
                { text: 'Hình thức', datafield: 'duration_type', minwidth: 130, cellsrenderer: GridCommon.textCell },
                { text: 'Người đang duyệt', datafield: 'current_approver_name', minwidth: 160, cellsrenderer: GridCommon.textCell },
                { text: 'Người duyệt tiếp', datafield: 'next_approver_name', minwidth: 160, cellsrenderer: GridCommon.textCell },
                { text: 'Lý do', datafield: 'reason_ot', minwidth: 185, cellsrenderer: GridCommon.textCell },
                { text: 'Ngày tạo', datafield: 'created', minwidth: 175, cellsrenderer: dateCell },
            ],
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'code', type: 'string' },
                { name: 'employee_code', type: 'string' },
                { name: 'employee_name', type: 'string' },
                { name: 'shift_name', type: 'string' },
                { name: 'work_date', type: 'string' },
                { name: 'in_time', type: 'string' },
                { name: 'out_time', type: 'string' },
                { name: 'overtime_details', type: 'string' },
                { name: 'approved_hours', type: 'string' },
                { name: 'status', type: 'string' },
                { name: 'duration_type', type: 'string' },
                { name: 'current_approver_name', type: 'string' },
                { name: 'next_approver_name', type: 'string' },
                { name: 'reason_ot', type: 'string' },
                { name: 'created', type: 'string' },
                { name: 'register_hours1', type: 'string' },
                { name: 'overtime_type_1_name', type: 'string' },
                { name: 'overtime_type_1_code', type: 'string' },
                { name: 'register_hours2', type: 'string' },
                { name: 'overtime_type_2_name', type: 'string' },
                { name: 'overtime_type_2_code', type: 'string' },
                { name: 'register_hours3', type: 'string' },
                { name: 'overtime_type_3_name', type: 'string' },
                { name: 'overtime_type_3_code', type: 'string' },
                { name: 'register_hours4', type: 'string' },
                { name: 'overtime_type_4_name', type: 'string' },
                { name: 'overtime_type_4_code', type: 'string' },
            ],
            options: { rowsheight: 44, localization: { emptydatastring: 'Không có bản ghi phù hợp.' } },
            layout: { minHeight: 300, bottomSpacing: 30 }
        });
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        FormSearch.bind(search, () => {
            const { keyword, ...criteria } = FormSearch.getData(search);
            filters = { ...criteria, code: keyword };
            load();
        });
        bindEvents();
        load();
    });

    function dateCell(row, field, value) {
        const display = /^\d{4}-\d{2}-\d{2} /.test(value)
            ? value.slice(8, 10) + '/' + value.slice(5, 7) + '/' + value.slice(0, 4) + ' ' + value.slice(11)
            : '';
        return GridCommon.textCell(row, field, display);
    }


    function statusCell(row, field, value) {
        return GridCommon.textCell(row, field, value === 'Approved' ? 'Đã duyệt' : value === '-1' ? '' : value);
    }

    function detailsCell(row, field) {
        const record = $(gridSelector).jqxGrid('getrowdata', row);
        const entries = [];
        for (const slot of [1, 2, 3, 4]) {
            const hours = record?.['register_hours' + slot];
            if (hours == null || hours === '') continue;
            const name = record['overtime_type_' + slot + '_name'] || record['overtime_type_' + slot + '_code'];
            entries.push(hours + ' giờ' + (name ? ' – ' + name : ''));
        }
        return GridCommon.textCell(row, field, entries.join(' / '));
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
            let record = {};
            if (id !== null) {
                const { data } = await axios.get(api.view + '/' + id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải bản ghi.');
                record = data.data;
            }
            mode = nextMode;
            editingId = id;
            for (const [field, lookup] of lookups) {
                const key = people[field];
                lookup.bind({
                    [field]: record[field],
                    employee_name: record[key + '_name'],
                    employee_code: record[key + '_code']
                });
                lookup.setDisabled(mode === 'view');
            }
            fields.bind(form, options, record, mode === 'view');
            original = FormCommon.getData(form);
            fields.errors(form);
            $save.toggle(mode !== 'view').prop('disabled', true);
            $modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[mode] + ' tăng ca');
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

    function bindEvents() {
        $(page).on('click', '[data-crud-action="add"]', () => open('add'));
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
            if ($save.attr('aria-busy') === 'true') event.preventDefault();
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
    }
})();
