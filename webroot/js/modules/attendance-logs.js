(() => {
    'use strict';

    const page = '#pageAttendanceLogs';
    const search = '#searchLogs';
    const selector = '#gridAttendanceLogs';
    const form = '#logForm';
    const sync = '#logSyncForm';
    const origins = { manual: 'Nhập thủ công', machine: 'Máy chấm công', legacy: 'Chưa phân loại' };
    const types = { In: 'Vào', Out: 'Ra' };
    let api, ui, grid, editor, syncEmployee, filters, editing;
    let sort = {};
    let current = 1;
    let offset = 0;
    let version = 0;
    let busy = false;
    let opening = false;
    let resetting = false;

    $(async function () {
        api = JSON.parse($('#AttendanceLogsConfig').text());
        const employee = initFilters(search, '#LogSearch');
        document.querySelector(search).addEventListener('reset', event => {
            event.stopImmediatePropagation();
            resetting = true;
            employee.resetSearch();
            $('#LogSearch-org-search').val('').trigger('input');
        }, true);
        if (api.permissions.sync) syncEmployee = initFilters(sync, '#LogSync');
        editor = EmployeeLookup.init($(form).find('[data-employee-lookup]'), api.lookup, 'attendance-logs');
        JqxCommon.initDate('#Log-date');
        const choices = JSON.parse($('#Log-log_type').attr('data-choices'));
        JqxCommon.initDropdown('#Log-log_type', Object.entries(choices).map(([id, name]) => ({ id, name })), {
            placeHolder: 'Chọn loại'
        });
        grid = createGrid();
        FormSearch.bind(search, searchLogs);
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        $(page).on('click', '[data-log-page]', function () { load(current + Number(this.dataset.logPage)); });
        $(page).on('click', '[data-crud-action="add"]', () => open('add'));
        $(selector).on('click', '[data-crud-action][data-id]', function () {
            const { id, crudAction } = this.dataset;
            if (crudAction === 'delete') remove(this, id);
            else open(crudAction, id);
        });
        $(form).on('submit', save);
        $(sync).on('submit', download);
        $('[data-open-sync]').on('click', openSync);
        $('#logModal, #logSyncModal').on('hide.bs.modal', event => {
            if (busy) event.preventDefault();
        });
        FormCommon.setData(search, api.dates);
        searchLogs();
        try {
            const { data } = await axios.get(api.options);
            if (!data?.success) throw new Error(data?.message);
            const { org_structures: tree, locations, devices } = data.data;
            const options = [{ id: '', name: 'Tất cả' }, ...locations.map(row => ({
                id: row.id, name: $('<span>').text(row.name || row.code).html()
            }))];
            for (const prefix of api.permissions.sync ? ['#LogSearch', '#LogSync'] : ['#LogSearch']) {
                TreeDropdownMulti.setData(prefix + '-org', tree);
                $(prefix + '-location').jqxDropDownList({ source: options });
            }
            devices.forEach(device => $('#LogSync-machine').append(
                new Option(device.serial + ' · ' + device.name, device.serial)
            ));
            $('[data-open-sync]').prop('disabled', false);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải đơn vị và máy chấm công.');
        }
    });

    function initFilters(container, prefix) {
        $(container).find('[data-control="jqx-date"]').each(function () { JqxCommon.initDate(this); });
        JqxCommon.initDropdown(prefix + '-location', [], { placeHolder: 'Tất cả' });
        const org = prefix + '-org';
        TreeDropdownMulti.init(org, {
            treeSelector: org + '-tree', searchSelector: org + '-search', clearSelector: org + '-clear',
            checkAllSelector: org + '-check-all', statusSelector: org + '-status',
            expandSelector: org + '-expand', collapseSelector: org + '-collapse',
            treeHeight: 212, placeholder: 'Tất cả đơn vị'
        });
        return EmployeeLookup.init($(container).find('[data-employee-lookup]'), api.lookup, 'attendance-logs');
    }

    function createGrid() {
        const permissions = api.permissions;
        const number = GridCommon.numberColumn(66);
        const columns = [
            { text: 'Thao tác', datafield: 'actions', width: 139, pinned: true, sortable: false, cellsrenderer(row) {
                const record = $(selector).jqxGrid('getrowdata', row);
                return CrudUI.actionButtons(record?.id, {
                    view: true,
                    edit: permissions.edit && record?.origin === 'manual',
                    delete: permissions.delete && ['manual', 'machine'].includes(record?.origin)
                });
            } },
            { ...number, cellsrenderer: row => number.cellsrenderer(offset + row) },
            { text: 'Mã NV', datafield: 'employee_code', width: 108 },
            { text: 'Họ tên', datafield: 'employee_name', minwidth: 178 },
            { text: 'Mã chấm công', datafield: 'card_code', width: 130 },
            { text: 'Đơn vị', datafield: 'org_name', width: 170 },
            { text: 'Ngày và giờ', datafield: 'time_log', width: 176, cellsrenderer: (r, c, v) =>
                GridCommon.textCell(r, c, dateTime(v)) },
            { text: 'Loại', datafield: 'log_type', width: 78, cellsrenderer: (r, c, v) =>
                GridCommon.textCell(r, c, types[v] || v) },
            { text: 'Máy / serial', datafield: 'machine_no', width: 143 },
            { text: 'Nguồn', datafield: 'origin', width: 152, sortable: false, cellsrenderer: (r, c, v) =>
                GridCommon.textCell(r, c, origins[v]) },
            { text: 'ID người sửa', datafield: 'modified_by', width: 120 }
        ];
        return GridCommon.create(selector, {
            url: api.list,
            columns: columns.map(column => ({ cellsrenderer: GridCommon.textCell, ...column })),
            datafields: [{ name: 'id', type: 'number' }, ...columns.slice(2).map(c => ({ name: c.datafield, type: 'string' }))],
            options: { pageable: false, sortable: true, rowsheight: 42,
                localization: { emptydatastring: 'Không có nhật ký phù hợp.' } },
            layout: { minHeight: 240, bottomSpacing: 84 },
            onSort(column, direction) {
                const asc = ['asc', 'true', 'a', 'ascending'].includes(String(direction).toLowerCase());
                const next = direction == null ? {} : { sort_by: column, sort_dir: asc ? 'asc' : 'desc' };
                if (sort.sort_by === next.sort_by && sort.sort_dir === next.sort_dir) return;
                sort = next;
                load(1);
            },
            onLoaded(response) {
                current = response.page;
                offset = (current - 1) * response.page_size;
                $(selector).jqxGrid('refresh');
                const pages = Math.max(1, Math.ceil(response.total / response.page_size));
                $('[data-log-page-label]').text('Trang ' + current + '/' + pages);
                $('[data-log-page="-1"]').prop('disabled', current <= 1);
                $('[data-log-page="1"]').prop('disabled', current >= pages);
                ui.summary(response.total);
            }
        });
    }

    function dateTime(value) {
        return value ? value.slice(0, 10).split('-').reverse().join('/') + value.slice(10) : '';
    }

    function searchLogs() {
        if (resetting) {
            FormCommon.setData(search, api.dates);
            resetting = false;
        }
        const next = FormSearch.getData(search);
        if (next.date_from && next.date_to && next.date_from > next.date_to) {
            showWarning('Từ ngày phải nhỏ hơn hoặc bằng đến ngày.');
            return;
        }
        filters = next;
        load(1);
    }

    async function load(requested) {
        const request = ++version;
        ui.loading();
        $('[data-log-page]').prop('disabled', true);
        const ok = await grid.load({ ...filters, ...sort, page: requested });
        if (!ok && request === version) ui.failed();
    }

    function describe(selector, values) {
        const list = $(selector).empty();
        for (const [label, value] of Object.entries(values)) {
            $('<dt class="col-sm-5">').text(label).appendTo(list);
            $('<dd class="col-sm-7 text-break">').text(value ?? '—').appendTo(list);
        }
    }

    async function open(action, id) {
        if (opening || busy) return;
        opening = true;
        try {
            const response = id ? (await axios.get(api.view + '/' + id)).data : null;
            if (id && !response?.success) throw new Error(response?.message);
            const row = response?.data || {};
            const view = action === 'view';
            editing = id;
            $('#logModalTitle').text({ add: 'Thêm nhật ký', edit: 'Sửa nhật ký', view: 'Chi tiết nhật ký' }[action]);
            $('[data-manual-log], #logForm .btn-crud-save').prop('hidden', view);
            $('[data-log-detail]').prop('hidden', !view);
            if (view) {
                describe('[data-log-detail]', {
                    'Nhân viên': [row.employee_code, row.employee_name].filter(Boolean).join(' · '),
                    'Đơn vị hiện tại': row.org_name, 'Mã chấm công': row.card_code,
                    'Ngày giờ': dateTime(row.time_log), 'Loại': types[row.log_type] || row.log_type,
                    'Nguồn': origins[row.origin], 'Mã nhật ký': row.code,
                    'Máy / serial': row.machine_no, 'Địa điểm': row.location, 'Trạng thái': row.status_type,
                    'Lý do bổ sung': row.description, 'ID người tạo': row.created_by, 'Tạo lúc': dateTime(row.created),
                    'ID người sửa': row.modified_by, 'Sửa lúc': dateTime(row.modified)
                });
            } else {
                FormCommon.clear(form);
                editor.bind(row);
                if (id) FormCommon.setData(form, { ...row, date: row.time_log.slice(0, 10), time: row.time_log.slice(11) });
            }
            $('#logModal').modal('show');
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể mở nhật ký.');
        } finally {
            opening = false;
        }
    }

    async function save(event) {
        event.preventDefault();
        if (busy || $('[data-manual-log]').prop('hidden')) return;
        const { employee_id, date, time, log_type, description } = FormCommon.getData(form);
        if (!employee_id || !date || !time || !log_type) {
            showWarning('Chọn nhân viên, ngày giờ và loại chấm công.');
            return;
        }
        const time_log = date + ' ' + (time.length === 5 ? time + ':00' : time);
        await CrudCommon.withButton('#logForm .btn-crud-save', async () => {
            busy = true;
            try {
                const payload = { employee_id, time_log, log_type, description };
                const { data } = editing ? await axios.put(api.edit + '/' + editing, payload) : await axios.post(api.add, payload);
                if (!data?.success) throw new Error(data?.message);
                busy = false;
                $('#logModal').modal('hide');
                showSuccess(data.message);
                load(editing ? current : 1);
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể lưu nhật ký.');
            } finally {
                busy = false;
            }
        });
    }

    async function remove(button, id) {
        await CrudCommon.withButton(button, async () => {
            if (!await CrudCommon.confirmDelete('Xóa nhật ký này? Tải lại từ máy sẽ không khôi phục log đã xóa.')) return;
            try {
                const { data } = await axios.delete(api.delete + '/' + id);
                if (!data?.success) throw new Error(data?.message);
                showSuccess(data.message);
                load(current);
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể xóa nhật ký.');
            }
        });
    }

    function openSync() {
        FormCommon.clear(sync);
        syncEmployee.bind();
        $('#LogSync-org-search').val('').trigger('input');
        FormCommon.setData(sync, { ...api.dates, machine_no: '' });
        $('[data-sync-status], [data-sync-counts]').empty();
        $('#logSyncModal').modal('show');
    }

    async function download(event) {
        event.preventDefault();
        const payload = FormCommon.getData(sync);
        if (!payload.date_from || !payload.date_to || payload.date_from > payload.date_to) {
            showWarning('Chọn khoảng ngày hợp lệ.');
            return;
        }
        if (!payload.employee_id && $('#LogSync-employee-search').val().trim()) {
            showWarning('Chọn nhân viên từ danh sách hoặc xóa từ khóa tìm nhân viên.');
            return;
        }
        await CrudCommon.withButton('#logSyncForm [type="submit"]', async () => {
            busy = true;
            $('[data-sync-counts]').empty();
            $('[data-sync-status]').text('Đang tải log từ máy chấm công…');
            $('#logSyncForm [data-bs-dismiss]').prop('disabled', true);
            let response;
            try {
                response = (await axios.post(api.sync, payload)).data;
            } catch (error) {
                response = error.response?.data;
            } finally {
                busy = false;
                $('#logSyncForm [data-bs-dismiss]').prop('disabled', false);
            }
            $('[data-sync-status]').text(response?.message || 'Không nhận được kết quả. Kiểm tra danh sách trước khi thử lại.');
            const stats = response?.data;
            if (stats?.status) {
                describe('[data-sync-counts]', {
                    'Đã đọc': stats.read, 'Thêm mới': stats.inserted, 'Đã tồn tại': stats.existing,
                    'Không tìm thấy nhân viên': stats.unknown_employee, 'Trùng mã chưa xác định': stats.ambiguous_employee,
                    'Máy chưa xác định': stats.unknown_device, 'Không hợp lệ': stats.invalid,
                    'Ngoài bộ lọc': stats.filtered, 'Lô lỗi, chưa lưu': stats.failed, 'Thời gian (ms)': stats.elapsed_ms
                });
                if (response.success || stats.inserted) load(current);
            }
            $('#logSyncForm .modal-body').scrollTop($('#logSyncForm .modal-body')[0].scrollHeight);
        });
    }
})();
