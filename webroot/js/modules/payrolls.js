(() => {
    'use strict';

    const { api, month, states, all } = JSON.parse($('#contextConfig').text());
    const form = $('#contextSearch');
    const list = $('#contextGrid');
    const modal = $('#payrollCalculation');
    const detail = $('#payrollDetail');
    const workflowModal = $('#payrollWorkflow');
    const selected = new Set();
    const before = { approve: 'Draft', revokeApproval: 'Approved', lock: 'Approved', unlock: 'Locked' };
    const syncLabel = value => ({
        current: 'Đã đối soát', stale: 'Nguồn đã đổi', frozen: 'Đã khóa',
        invalid: 'Cần kiểm tra', unverified: 'Thiếu đối soát'
    })[value] ?? '—';
    let workflowBatch;
    const show = value => value == null ? '—' : value === '' ? 'Chuỗi rỗng' : String(value);
    const status = value => Object.hasOwn(states, value) ? states[value] : show(value);
    const amount = value => show(value).replace(/^-?\d+/, digits => digits.replace(/\B(?=(\d{3})+(?!\d))/g, ','));
    const fields = [
        ['employee_code', 'Mã nhân viên', 120], ['employee_name', 'Họ tên', 180],
        ['org_structure_name', 'Đơn vị', 160], ['payroll_group_name', 'Nhóm lương', 145],
        ['payroll_month', 'Tháng lương', 115, value => show(value).slice(0, 7)], ['status', 'Trạng thái', 120, status],
        ['sync', 'Đối soát', 140, syncLabel]
    ];
    let submitted;
    let page = 1;
    let revision = 0;
    let resetting = false;
    let options;
    let batch;
    let pending = false;

    function column([datafield, text, width, format = show]) {
        return {
            datafield, text, width,
            cellsrenderer(row, field, value) {
                const label = format(value);
                return $(GridCommon.textCell(row, field, label)).attr('title', label)[0].outerHTML;
            }
        };
    }

    // Keep amounts as strings, including the four fractional digits beyond JS integer precision.
    function decimalOrder(value) {
        const match = /^(-?)(\d+)(?:\.(\d{1,4}))?$/.exec(value);
        if (!match) return '2' + show(value);
        const digits = match[2].padStart(16, '0') + (match[3] || '').padEnd(4, '0');
        return match[1] ? '0' + digits.replace(/\d/g, digit => 9 - digit) : '1' + digits;
    }

    function adapter(rows, names, numeric = []) {
        return new $.jqx.dataAdapter({
            datatype: 'array', localdata: rows, id: 'id',
            datafields: names.map(name => ({ name, type: 'string' })),
            sortcomparer(a, b) {
                const key = list.jqxGrid('getsortcolumn');
                if (numeric.includes(key)) return decimalOrder(a.sortkey).localeCompare(decimalOrder(b.sortkey));
                return show(a.sortkey).localeCompare(show(b.sortkey), 'vi');
            }
        });
    }

    function renderList(response) {
        const filter = form.find('[data-field=payroll_status]');
        const selectedStatus = JqxCommon.getDropdown(filter);
        const choices = Object.assign(Object.create(null), states);
        for (const value of response.statuses) {
            if (value && !Object.hasOwn(choices, value)) choices[value] = value;
        }
        if (selectedStatus) choices[selectedStatus] = status(selectedStatus);
        filter.attr('data-choices', JSON.stringify(choices));
        AttendanceConfigurationFields.options(filter.parent(), {}, { payroll_status: selectedStatus });
        JqxCommon.setDropdown(filter, selectedStatus);
        const columns = fields.map(column);
        columns[0].pinned = columns[1].pinned = true;
        const offset = (response.page - 1) * response.page_size;
        columns.unshift({
            ...GridCommon.numberColumn(), pinned: true,
            cellsrenderer: row => GridCommon.textCell(row, 'stt', offset + row + 1)
        });
        if (api.detail || api.audit || api.workflowPreview) {
            columns.unshift({
                text: 'Thao tác', datafield: 'actions', width: 125, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const id = Number(list.jqxGrid('getrowdata', row)?.id);
                    if (!Number.isSafeInteger(id) || id < 1) return '';
                    const buttons = $(CrudUI.actionButtons(id, { view: !!api.detail }));
                    if (api.workflowPreview) {
                        buttons.prepend($('<input type="checkbox" aria-label="Chọn bảng lương">')
                            .attr('data-select-payroll', id).prop('checked', selected.has(id)));
                    }
                    if (api.audit) {
                        buttons.append($('<button type="button" class="crud-icon-btn" title="Lịch sử thao tác">')
                            .attr({ 'aria-label': 'Lịch sử thao tác', 'data-audit': id })
                            .append($('<i class="feather icon-clock" aria-hidden="true">')));
                    }
                    return buttons[0].outerHTML;
                }
            });
        }
        const rows = response.data.map(row => ({ ...row, id: row.id ?? 'new-' + row.employee_id }));
        const numericFields = [];
        response.columns.forEach((meta, index) => {
            const key = 'element' + index;
            const numeric = meta.type === 'Number';
            const item = column([key, meta.name, 170, numeric ? amount : show]);
            item.text = $('<span>').text(meta.name).html();
            if (numeric) {
                item.cellsalign = 'right';
                numericFields.push(key);
            }
            columns.push(item);
            rows.forEach(row => { row[key] = row.values[meta.code] ?? null; });
        });
        const source = adapter(rows, ['id', ...columns.map(item => item.datafield)], numericFields);
        list.jqxGrid({ columns, source });
        if (api.workflowPreview) updateActions();
    }

    function renderGrid(selector, rows, captions, height) {
        const grid = $(selector);
        const source = adapter(rows, ['id', ...captions.map(([field]) => field)]);
        if (grid.hasClass('jqx-grid')) {
            grid.jqxGrid({ source });
            grid.jqxGrid('gotopage', 0);
            return;
        }
        grid.jqxGrid({
            width: '100%', height, theme: JqxCommon.theme, columns: captions.map(column),
            source, altrows: true, columnsresize: true, pageable: true, pagesize: 10, sortable: true
        });
    }

    function renderSteps(container, selector, row, stored) {
        const info = [row.employee_code, row.employee_name, row.org_structure_name, row.payroll_group_name,
            row.payroll_month.slice(0, 7), 'Lịch sử #' + show(row.work_history_id)];
        if (stored) info.push(status(row.status), row.modified || row.created);
        container.find('[data-person]').text(info.join(' · '));
        const notices = stored
            ? (row.snapshot ? [] : ['Bản ghi thiếu thông tin công thức lịch sử. Hiển thị kết quả đã lưu.'])
            : [...row.errors, ...row.warnings];
        if (stored) notices.push(...(row.warnings || []));
        for (const [key, source] of Object.entries(row.product_sources || {})) {
            if (key === 'kpi') notices.push('Điểm KPI nhập ' + source);
            else if (source.analysis_ids) notices.push('Phân tích kết quả công việc #' + source.analysis_ids.join(', '));
            else if (source.member_id) notices.push('Phân bổ lương thưởng nhóm #' + source.member_id);
            else if (source.origin) notices.push('Thưởng ' + source.code + ' kỳ ' + source.origin.slice(0, 7));
        }
        container.find('[data-notices]').text(notices.map(PayrollResultTerms.message).join(' · '));
        const steps = row.steps.map((step, index) => ({
            id: index + 1, category: step.group, code: step.code, name: step.name, type: step.type,
            formula: step.formula, error: step.error, result: step.type === 'Number' ? amount(step.result) : show(step.result),
            inputs: step.inputs ? Object.entries(step.inputs).map(([k, value]) => k + ' = ' + show(value)).join(' · ') : null
        }));
        const evidence = row.steps.find(step => step.evidence)?.evidence;
        const trace = container.find('[data-policy-trace]').empty().prop('hidden', !evidence);
        if (evidence) {
            const tax = evidence.policies.Tax;
            const text = 'Chính sách #' + tax.id + ' · ' + tax.reference + ' · ' + evidence.payment_date
                + ' · ' + evidence.method + ' · Làm tròn ' + evidence.precision + ' chữ số lẻ';
            $('<p>').text(text).appendTo(trace);
            for (const [kind, value] of Object.entries(evidence.insurance)) {
                const line = kind + ' · ' + (value.apply ? 'Căn cứ ' + amount(value.basis) : 'Không đóng')
                    + ' · Nhân viên ' + amount(value.employee) + ' · Doanh nghiệp ' + amount(value.employer);
                $('<div>').text(line).appendTo(trace);
            }
            for (const band of evidence.bands) {
                const line = amount(band.lower) + ' – ' + (band.upper === null ? 'Không giới hạn' : amount(band.upper))
                    + ' · ' + band.rate + '% · Thu nhập ' + amount(band.amount) + ' · Thuế ' + amount(band.tax);
                $('<div>').text(line).appendTo(trace);
            }
            for (const line of Object.values(evidence.deductions)) {
                $('<div>').text(line.code + ' · ' + line.kind + ' · ' + amount(line.amount)).appendTo(trace);
            }
        }
        const groups = steps.some(step => step.category) ? [['category', 'Nhóm', 180]] : [];
        renderGrid(selector, steps, [
            ...groups, ['code', 'Mã phần tử', 135], ['name', 'Tên phần tử', 180], ['type', 'Kiểu', 95],
            ['result', 'Kết quả', 165], ['formula', 'Công thức', 280], ['inputs', 'Đầu vào', 360],
            ['error', 'Lỗi', 250]
        ], 310);
    }

    function scopeLabel(filters) {
        const label = (key, id) => options[key]?.find(item => String(item.id) === String(id))?.name || id;
        const scope = [
            filters.payroll_month.slice(0, 7), all ? 'Toàn công ty' : 'Đơn vị được phân quyền',
            'Đơn vị ' + (label('org_structure_id', filters.org_structure_id) || 'tất cả'),
            'Nhóm ' + (label('payroll_group_id', filters.payroll_group_id) || 'tất cả'),
            'Nhân viên ' + (filters.employee_id ? '#' + filters.employee_id : 'tất cả'), filters.keyword,
            filters.payroll_status ? status(filters.payroll_status) : ''
        ];
        return scope.filter(Boolean).join(' · ');
    }

    function updateActions() {
        const rows = list.jqxGrid('getrows').filter(row => row.id && (!selected.size || selected.has(Number(row.id))));
        const filtered = submitted?.payroll_status;
        const buttons = $('[data-workflow]');
        buttons.each(function () {
            const required = before[this.dataset.workflow];
            const matches = selected.size ? rows.some(row => row.status === required)
                : filtered ? filtered === required : true;
            $(this).prop('disabled', !matches);
        });
        $('[data-workflow-menu]').prop('disabled', !submitted || !buttons.filter(':enabled').length);
        $('[data-selection]').text(selected.size ? 'Đã chọn ' + selected.size + ' bảng lương trên trang'
            : 'Áp dụng theo bộ lọc đã tìm kiếm khi chưa chọn dòng');
    }

    function showWorkflow(response, saved) {
        const rows = response.data.map(row => ({
            ...row,
            outcome: saved ? ({ ok: 'Thành công', skipped: 'Bỏ qua', error: 'Thất bại' })[row.status]
                : row.token ? 'Đủ điều kiện' : 'Không đủ điều kiện',
            reason: row.reason || '—'
        }));
        const progress = saved
            ? response.success_count + ' thành công · ' + response.skipped_count + ' bỏ qua · ' + response.error_count + ' thất bại'
            : response.eligible + ' đủ điều kiện · ' + response.ineligible + ' không đủ điều kiện';
        workflowModal.find('[data-progress]').text(response.total + ' bảng lương · ' + progress);
        const captions = [
            ['employee_code', 'Mã nhân viên', 125], ['employee_name', 'Họ tên', 180],
            ...(!saved ? [['status', 'Trạng thái', 110, status], ['sync', 'Đối soát', 145, syncLabel]] : []),
            ['outcome', 'Kết quả', 160], ['reason', 'Lý do', 360]
        ];
        renderGrid('#workflowGrid', rows, captions, 290);
        workflowModal.find('[data-confirm]').prop('disabled', saved || !response.eligible);
    }

    async function previewWorkflow(button) {
        const action = button.dataset.workflow;
        if (!submitted || !api[action] || !api.workflowPreview || !options) return;
        const filters = { ...submitted };
        const payroll_ids = Array.from(selected);
        const current = revision;
        try {
            const { data } = await axios.post(api.workflowPreview, { action, filters, payroll_ids });
            if (current !== revision) return;
            const required = ['unlock', 'revokeApproval'].includes(action);
            const title = $(button).text().trim();
            const scope = scopeLabel(filters) + (payroll_ids.length ? ' · Dòng đã chọn' : ' · Toàn bộ kết quả lọc');
            const tokens = Object.fromEntries(data.data.map(row => [row.id, row.token]));
            workflowBatch = { action, filters, tokens, required, title, scope, eligible: data.eligible };
            FormCommon.clear('#workflowForm');
            workflowModal.find('[data-reason]').prop('hidden', !required);
            workflowModal.find('[name=reason]').prop('required', required);
            workflowModal.find('[data-scope]').text(scope);
            workflowModal.find('[data-confirm]').prop('disabled', true).text(title);
            $('#workflowTitle').text(title);
            workflowModal.one('shown.bs.modal', () => showWorkflow(data, false));
            workflowModal.modal('show');
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể kiểm tra phạm vi thao tác.');
        }
    }

    async function saveWorkflow() {
        if (!workflowBatch || pending || !workflowBatch.eligible) return;
        const { action, filters, tokens, required, title, scope, eligible } = workflowBatch;
        const reason = String(FormCommon.getData('#workflowForm').reason ?? '').trim();
        if (required && !reason) return showWarning('Vui lòng nhập lý do.');
        pending = true;
        try {
            if (!await CrudCommon.confirmAction(scope + ' · ' + title + ' cho ' + eligible + ' bảng lương?')) return;
            workflowModal.find('[data-confirm]').prop('disabled', true);
            workflowModal.find('[data-progress]').text('Đang xử lý…');
            const { data } = await axios.post(api[action], { filters, tokens, reason });
            workflowBatch = null;
            showWorkflow(data, true);
            workflowModal.find('[data-reason]').prop('hidden', true);
            form.trigger('submit');
        } catch (error) {
            workflowModal.find('[data-progress]').text(error.response?.data?.message || 'Vui lòng tải lại và kiểm tra kết quả.');
            workflowBatch = null;
        } finally {
            pending = false;
        }
    }

    async function openAudit(id) {
        if (!submitted || !api.audit) return;
        const current = revision;
        const row = list.jqxGrid('getrows').find(item => String(item.id) === id);
        if (!row) return;
        try {
            const { data } = await axios.get(api.audit + '/' + id, { params: { payroll_month: submitted.payroll_month } });
            if (current !== revision) return;
            const audit = $('#payrollAudit');
            audit.find('[data-person]').text([row.employee_code, row.employee_name, row.payroll_month.slice(0, 7)].join(' · '));
            const labels = {
                Calculate: 'Tính lương', Recalculate: 'Tính lại', Approve: 'Duyệt lương',
                RevokeApproval: 'Hủy duyệt', Lock: 'Khóa lương', Unlock: 'Mở khóa'
            };
            const rows = data.data.map(event => ({
                ...event, actor: event.actor || '#' + event.created_by, action_type: labels[event.action_type] ?? event.action_type
            }));
            audit.one('shown.bs.modal', () => renderGrid('#auditGrid', rows, [
                ['created', 'Thời gian', 165], ['actor', 'Người thực hiện', 175], ['action_type', 'Thao tác', 130],
                ['old_status', 'Trước', 115, status], ['new_status', 'Sau', 115, status], ['reason', 'Lý do', 330]
            ], 310));
            audit.modal('show');
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải lịch sử thao tác.');
        }
    }

    function openBatch(action) {
        const filters = FormSearch.getData(form);
        if (!filters.payroll_month) return showWarning('Vui lòng chọn tháng lương.');
        if (action === 'recalculate' && filters.payroll_status !== 'stale') filters.payroll_status = 'Draft';
        batch = { filters, action, page: 1, rows: [], total: 0 };
        modal.find('[data-scope]').text(scopeLabel(filters));
        modal.find('[data-progress]').text('Mỗi lô tối đa 50 nhân viên. Chọn dòng để xem công thức và kết quả.');
        modal.find('[data-preview-detail]').prop('hidden', true);
        modal.find('[data-save], [data-next]').prop('disabled', true);
        modal.find('[data-next]').text('Lô tiếp theo');
        modal.find('[data-save]').toggle(Boolean(api[action]));
        $('#previewGrid').hide();
        $('#calculationTitle').text(action === 'recalculate' ? 'Tính lại bảng lương nháp' : 'Xem trước tính lương');
        modal.modal('show');
    }

    function displayBatch(response, saved) {
        const rows = batch.rows.map(row => ({
            ...row, id: row.employee_id,
            outcome: row.status === 'ok' ? (saved ? 'Đã lưu' : row.action === 'calculate' ? 'Tính mới' : 'Tính lại')
                : row.status === 'skipped' ? 'Bỏ qua' : 'Lỗi',
            note: [...row.errors, ...row.warnings].map(PayrollResultTerms.message).join(' · '),
            totals: Object.entries(row.totals).map(([code, value]) => code + ' = ' + value).join(' · ')
        }));
        $('#previewGrid').show();
        renderGrid('#previewGrid', rows, [
            ...fields.slice(0, 4), ['outcome', 'Kết quả', 100], ['totals', 'Tổng hợp', 275], ['note', 'Cảnh báo / lỗi', 360]
        ], 290);
        const end = Math.min(batch.page * response.page_size, batch.total);
        modal.find('[data-progress]').text('Lô ' + batch.page + ' · ' + end + '/' + batch.total
            + ' nhân viên · ' + response.success_count + ' thành công · ' + response.skipped_count
            + ' bỏ qua · ' + response.error_count + ' lỗi');
        modal.find('[data-next]').prop('disabled', end >= batch.total);
        modal.find('[data-preview-detail]').prop('hidden', true);
        modal.find('[data-save]').prop('disabled', saved || !rows.some(row => row.action === batch.action && row.token));
    }

    async function processBatch(next, saving) {
        if (pending) return;
        pending = true;
        const target = batch.page + (next && !batch.refresh ? 1 : 0);
        const tokens = Object.fromEntries(batch.rows.filter(row => row.action === batch.action && row.token)
            .map(row => [row.employee_id, row.token]));
        try {
            if (saving && !await CrudCommon.confirmAction('Lưu kết quả của ' + Object.keys(tokens).length
                + ' nhân viên trong lô này?')) return;
            modal.find('[data-preview], [data-next], [data-save]').prop('disabled', true);
            modal.find('[data-progress]').text(saving ? 'Đang lưu lô này…' : 'Đang tính lô này…');
            if (saving) {
                const { data } = await axios.post(api[batch.action], { payroll_month: batch.filters.payroll_month, tokens });
                const results = new Map(data.data.map(row => [row.employee_id, row]));
                batch.rows = batch.rows.filter(row => results.has(row.employee_id))
                    .map(row => ({ ...row, ...results.get(row.employee_id), token: null }));
                displayBatch(data, true);
                // A successful save removes employees from the "Chưa tính" filter.
                batch.refresh = ['new', 'stale'].includes(batch.filters.payroll_status) && data.success_count > 0;
                if (batch.refresh) modal.find('[data-next]').text('Cập nhật lô').prop('disabled', false);
                form.trigger('submit');
            } else {
                const { data } = await axios.post(api.preview, { ...batch.filters, page: target });
                batch.page = target;
                batch.refresh = false;
                modal.find('[data-next]').text('Lô tiếp theo');
                batch.total = data.total;
                batch.rows = data.data;
                displayBatch(data, false);
            }
        } catch (error) {
            modal.find('[data-progress]').text(error.response?.data?.message || 'Không thể xử lý. Vui lòng xem trước lại.');
            batch.rows = [];
            $('#previewGrid').hide();
            modal.find('[data-preview-detail]').prop('hidden', true);
        } finally {
            pending = false;
            modal.find('[data-preview]').prop('disabled', false);
        }
    }

    $(async function () {
        JqxCommon.initDate('#contextMonth', { formatString: 'MM/yyyy', height: 38 });
        JqxCommon.setDate('#contextMonth', month);
        AttendanceConfigurationFields.init(form.find('.crud-advanced'));
        const employee = EmployeeLookup.init(form.find('[data-employee-lookup]'), () => {
            const url = new URL(api.employeeLookup, location.href);
            url.searchParams.set('payroll_month', JqxCommon.getDate('#contextMonth') || '');
            return url.href;
        }, 'payrolls');
        TreeDropdownSingle.init('#contextOrg', {
            treeSelector: '#contextOrg-tree', searchSelector: '#contextOrg-search', clearSelector: '#contextOrg-clear',
            statusSelector: '#contextOrg-status', expandSelector: '#contextOrg-expand',
            collapseSelector: '#contextOrg-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        $('#contextMonth').on('valueChanged', () => employee.bind());
        const grid = GridCommon.create('#contextGrid', {
            url: api.getList, options: { pageable: false, rowsheight: 44 },
            layout: { minHeight: 280, bottomSpacing: 88 }, columns: fields.map(column),
            datafields: fields.map(([name]) => ({ name, type: 'string' })),
            onLoaded(response) {
                renderList(response);
                page = response.page;
                const pages = Math.max(1, Math.ceil(response.total / response.page_size));
                $('[data-page]').text('Trang ' + page + '/' + pages);
                $('[data-step="-1"]').prop('disabled', page <= 1);
                $('[data-step="1"]').prop('disabled', page >= pages);
                ui.summary(response.total);
            }
        });
        const ui = CrudUI.bind('#payrolls', form, () => grid.refreshLayout());
        async function load(target) {
            const current = ++revision;
            selected.clear();
            $('[data-workflow-menu]').prop('disabled', true);
            ui.loading();
            $('[data-step]').prop('disabled', true);
            const ok = await grid.load({ ...submitted, page: target });
            if (current !== revision) return;
            if (!ok) {
                submitted = null;
                ui.failed();
            }
            grid.refreshLayout();
        }
        form.on('reset', () => { resetting = true; });
        FormSearch.bind(form, () => {
            if (resetting) {
                resetting = false;
                JqxCommon.setDate('#contextMonth', month);
            }
            const filters = FormSearch.getData(form);
            if (!filters.payroll_month) return showWarning('Vui lòng chọn tháng lương.');
            submitted = filters;
            load(1);
        });
        $('[data-step]').on('click', function () {
            if (submitted) load(page + Number(this.dataset.step));
        });
        list.on('change', '[data-select-payroll]', function () {
            const id = Number(this.dataset.selectPayroll);
            if (this.checked) selected.add(id);
            else selected.delete(id);
            updateActions();
        });
        list.on('click', '[data-audit]', function () {
            CrudCommon.withButton($(this), () => openAudit(this.dataset.audit));
        });
        $('[data-workflow]').on('click', function () {
            CrudCommon.withButton($(this), () => previewWorkflow(this));
        });
        workflowModal.on('hide.bs.modal', event => {
            if (pending) event.preventDefault();
        });
        workflowModal.on('hidden.bs.modal', () => { workflowBatch = null; });
        $('#workflowForm').on('submit', event => {
            event.preventDefault();
            saveWorkflow();
        });
        list.on('click', '[data-crud-action=view]', function () {
            if (!submitted || !api.detail) return;
            const current = revision;
            CrudCommon.withButton($(this), async () => {
                try {
                    const { data } = await axios.get(api.detail + '/' + this.dataset.id, {
                        params: { payroll_month: submitted.payroll_month }
                    });
                    if (revision !== current) return;
                    detail.one('shown.bs.modal', () => renderSteps(detail, '#payrollSteps', data.data, true));
                    detail.modal('show');
                } catch (error) {
                    showError(error.response?.data?.message || 'Không thể tải chi tiết.');
                }
            });
        });
        form.on('click', '[data-calculate], [data-recalculate]', function () {
            if (options) openBatch(this.hasAttribute('data-recalculate') ? 'recalculate' : 'calculate');
        });
        modal.on('hide.bs.modal', event => {
            if (pending) event.preventDefault();
        });
        modal.on('hidden.bs.modal', () => { batch = null; });
        modal.on('click', '[data-preview], [data-next], [data-save]', function () {
            processBatch(this.hasAttribute('data-next'), this.hasAttribute('data-save'));
        });
        $('#previewGrid').on('rowclick', event => {
            const row = batch.rows.find(item => String(item.employee_id) === String(event.args.row.bounddata.id));
            if (!row) return;
            modal.find('[data-preview-detail]').prop('hidden', false);
            renderSteps(modal, '#previewSteps', row, false);
        });
        try {
            const { data } = await axios.get(api.getOptions);
            options = data.data;
            AttendanceConfigurationFields.options(form, options);
            TreeDropdownSingle.setData('#contextOrg', options.org_structure_id);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải danh mục.');
        }
        form.trigger('submit');
    });
})()
