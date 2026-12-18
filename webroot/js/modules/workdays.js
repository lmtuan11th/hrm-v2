(() => {
    'use strict';

    const page = '#pageWorkdays';
    const search = '#formSearchWorkdays';
    const gridSelector = '#gridWorkdays';
    const organization = '#Workday-organization';
    const labels = {
        Machine: 'Máy', Manual: 'Thủ công', Workday: 'Ngày làm việc', Weekend: 'Ngày nghỉ', Holiday: 'Ngày lễ',
        Valid: 'Hợp lệ', MissIn: 'Thiếu giờ vào', MissOut: 'Thiếu giờ ra', MissInOut: 'Thiếu giờ vào và ra',
        Extraordinary: 'Chấm công ngoài lịch'
    };
    let api;
    let grid;
    let ui;
    let filters;
    let currentPage = 1;
    let version = 0;
    let analysisPending = false;
    let detailPending = false;

    $(function () {
        api = JSON.parse($('#WorkdaysConfig').text());
        const employee = EmployeeLookup.init($(search).find('[data-employee-lookup]'), api.employeeLookup, 'workdays');
        document.querySelector(search).addEventListener('reset', event => {
            // jqxDateTimeInput's form listener would restore today after FormSearch clears the widgets.
            event.stopImmediatePropagation();
            employee.resetSearch();
            $(organization + '-search').val('').trigger('input');
        }, true);
        $(search).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this);
            $(this).find('input').attr('aria-labelledby', this.getAttribute('aria-labelledby'));
        });
        TreeDropdownMulti.init(organization, {
            treeSelector: organization + '-tree',
            searchSelector: organization + '-search',
            clearSelector: organization + '-clear',
            checkAllSelector: organization + '-check-all',
            statusSelector: organization + '-status',
            expandSelector: organization + '-expand',
            collapseSelector: organization + '-collapse',
            treeHeight: 212,
            placeholder: 'Tất cả đơn vị'
        });
        loadOrganizations();

        const columns = [
            { text: 'Thao tác', datafield: 'actions', width: 84, pinned: true, cellsrenderer(row) {
                return CrudUI.actionButtons($(gridSelector).jqxGrid('getrowdata', row)?.id, { view: true });
            } },
            { text: 'Ngày công', datafield: 'work_date', width: 110, cellsrenderer: CrudUI.dateCell },
            { text: 'Mã NV', datafield: 'employee_code', width: 95 },
            { text: 'Nhân viên', datafield: 'employee_name', minwidth: 180 },
            { text: 'Ca làm việc', datafield: 'shift_name', width: 150 },
            { text: 'Loại ngày', datafield: 'workday_type', width: 120, cellsrenderer: labelCell },
            { text: 'Giờ vào', datafield: 'in_time', width: 163, cellsrenderer: dateTimeCell },
            { text: 'Giờ ra', datafield: 'out_time', width: 163, cellsrenderer: dateTimeCell },
            { text: 'Giờ làm', datafield: 'work_hours', width: 90 },
            { text: 'Kết quả', datafield: 'data_type', width: 156, cellsrenderer: labelCell },
            { text: 'Nguồn', datafield: 'status', width: 103, cellsrenderer: labelCell }
        ];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns: columns.map(column => ({ cellsrenderer: GridCommon.textCell, ...column })),
            datafields: [
                { name: 'id', type: 'number' },
                ...columns.filter(column => column.datafield !== 'actions')
                    .map(column => ({ name: column.datafield, type: 'string' }))
            ],
            options: { pageable: false, sortable: false, rowsheight: 42,
                localization: { emptydatastring: 'Không có ngày công phù hợp.' } },
            layout: { minHeight: 240, bottomSpacing: 84 },
            onLoaded(response) {
                currentPage = response.page;
                const pages = Math.max(1, Math.ceil(response.total / response.page_size));
                $('[data-workday-page-label]').text(`Trang ${currentPage}/${pages}`);
                $('[data-workday-page="-1"]').prop('disabled', currentPage <= 1);
                $('[data-workday-page="1"]').prop('disabled', currentPage >= pages);
                ui.summary(response.total);
            }
        });
        FormSearch.bind(search, searchWorkdays);
        ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        $(page).on('click', '[data-workday-page]', function () {
            load(currentPage + Number(this.dataset.workdayPage));
        });
        $(search).on('click', '[data-workday-analysis]', function () {
            analyse(this);
        });
        $(gridSelector).on('click', '[data-crud-action="view"]', function () {
            openDetail(this);
        });
        searchWorkdays();
    });

    async function loadOrganizations() {
        TreeDropdownMulti.setLoading(organization, true);
        try {
            const { data } = await axios.get(api.options);
            if (!data?.success) throw new Error(data?.message || 'Không thể tải đơn vị.');
            TreeDropdownMulti.setData(organization, data.data.org_structures);
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể tải đơn vị.');
        } finally {
            TreeDropdownMulti.setLoading(organization, false);
        }
    }

    function searchWorkdays() {
        const next = FormSearch.getData(search);
        if (!next.month) {
            showWarning('Chọn tháng muốn xem.');
            return;
        }
        if (next.date_from && next.date_to && next.date_from > next.date_to) {
            showWarning('Ngày công từ phải nhỏ hơn hoặc bằng ngày công đến.');
            return;
        }
        filters = next;
        load(1);
    }

    async function load(requestedPage) {
        const request = ++version;
        ui.loading();
        $('[data-workday-page]').prop('disabled', true);
        const loaded = await grid.load({ ...filters, page: requestedPage });
        if (!loaded && request === version) ui.failed();
    }

    function dateTime(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2}:\d{2})$/.exec(value || '');
        return match ? `${match[3]}/${match[2]}/${match[1]} ${match[4]}` : '—';
    }

    function dateTimeCell(row, field, value) {
        return GridCommon.textCell(row, field, dateTime(value));
    }

    function label(value) {
        return Object.hasOwn(labels, value) ? labels[value] : '—';
    }

    function labelCell(row, field, value) {
        return GridCommon.textCell(row, field, label(value));
    }

    async function openDetail(button) {
        if (detailPending) return;
        detailPending = true;
        try {
            await CrudCommon.withButton(button, async () => {
                const { data } = await axios.get(api.view + '/' + button.dataset.id);
                if (!data?.success) throw new Error(data?.message || 'Không thể tải ngày công.');
                const record = data.data;
                const fields = {
                    'Nhân viên': [record.employee_code, record.employee_name].filter(Boolean).join(' · '),
                    'Ngày công': dateTime(record.work_date).split(' ')[0],
                    'Ca': record.shift_name,
                    'Loại ngày': label(record.workday_type),
                    'Nguồn': label(record.status),
                    'Kết quả': label(record.data_type),
                    'Giờ vào gốc': dateTime(record.in_time_root),
                    'Giờ ra gốc': dateTime(record.out_time_root),
                    'Giờ vào đã xử lý': dateTime(record.in_time),
                    'Giờ ra đã xử lý': dateTime(record.out_time),
                    'Phút đi trễ': record.late_min,
                    'Phút về sớm': record.early_min,
                    'Phút đi trễ sau làm tròn': record.late_min_round,
                    'Phút về sớm sau làm tròn': record.early_min_round,
                    'Giờ làm': record.work_hours,
                    'Giờ chế độ thai kỳ': record.pregnancy_hours,
                    'Giờ ngày nghỉ': record.weekend_hours,
                    'Giờ đêm ngày nghỉ': record.weekend_night_hours,
                    'Giờ ngày lễ': record.holiday_hours,
                    'Giờ đêm ngày lễ': record.holiday_night_hours,
                    'Loại nghỉ tự động': record.leave_name
                };
                const $detail = $('[data-workday-detail]').empty();
                Object.entries(fields).forEach(([title, value]) => {
                    $detail.append($('<dt class="col-sm-5">').text(title), $('<dd class="col-sm-7">').text(value ?? '—'));
                });
                $('#workdayDetail').modal('show');
            });
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể tải ngày công.');
        } finally {
            detailPending = false;
        }
    }

    async function analyse(button) {
        if (analysisPending) return;
        const selected = FormSearch.getData(search);
        const payload = {
            month: selected.month,
            employee_ids: selected.employee_id ? [selected.employee_id] : [],
            org_structure_ids: selected.org_structure_ids || [],
            preview: button.dataset.workdayAnalysis === 'preview'
        };
        if (!payload.month || (!payload.employee_ids.length && !payload.org_structure_ids.length)) {
            showWarning('Chọn tháng và nhân viên hoặc đơn vị cần phân tích.');
            return;
        }
        analysisPending = true;
        let other;
        try {
            if (!payload.preview && !await CrudCommon.confirmAction(
                'Thay kết quả từ máy trong tháng đã chọn? Các ngày công thủ công được giữ nguyên.',
                { icon: 'warning', focusCancel: true }
            )) return;

            other = $(search).find('[data-workday-analysis]').not(button).prop('disabled', true);
            await CrudCommon.withButton(button, async () => {
                const { data } = await axios.post(api.analyse, payload);
                if (!data?.success) throw new Error(data?.message || 'Không thể phân tích ngày công.');
                showSummary(data);
                if (!payload.preview) {
                    filters = selected;
                    await load(1);
                }
            });
        } catch (error) {
            showError(error.response?.data?.message || error.message || 'Không thể phân tích ngày công.');
        } finally {
            analysisPending = false;
            other?.prop('disabled', false);
        }
    }

    function showSummary(response) {
        const summary = response.data;
        const mode = summary.preview ? 'Xem trước' : 'Đã lưu';
        $('[data-workday-analysis-status]').text(
            `${mode} tháng ${summary.month} · Đã phân tích ${summary.calculated}/${summary.requested} · Bỏ qua ${summary.skipped}`
        );
        const $results = $('[data-workday-analysis-results]').empty();
        for (const detail of summary.details) {
            const employee = response.employees[detail.employee_id];
            const name = employee ? [employee.code, employee.employee_name].filter(Boolean).join(' · ') : '';
            const state = detail.status === 'success' ? 'Đã phân tích' : 'Bỏ qua';
            const $row = $('<li class="list-group-item">').text(`${name} · ${state} · ${detail.message}`);
            if (detail.duty_summary?.approved_duties || detail.duty_summary?.approved_rests) {
                const duty = detail.duty_summary;
                $row.append($('<div>').text(
                    `Lịch đã duyệt ${duty.approved_duties} · Lịch đêm ${duty.approved_night_duties} · Đã xác nhận trực ${duty.verified_duties} · Ra trực ${duty.approved_rests}`
                ));
                duty.warnings.forEach(warning => $row.append($('<div class="text-warning-emphasis">').text(warning)));
            }
            $results.append($row);
        }
        $('#workdayAnalysisSummary').modal('show');
    }
})();
