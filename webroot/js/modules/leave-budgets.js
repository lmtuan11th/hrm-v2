(() => {
    'use strict';

    const config = JSON.parse($('#lbConfig').text());
    const { api, columns, months, defaults } = config;
    const search = $('#lbSearch');
    const analysis = $('#lbAnalysisForm');
    const gridSelector = '#gridLeaveBudgets';
    const monthGridSelector = '#gridLeaveBudgetMonths';
    const detailModal = $('#lbDetail');
    const carryForm = $('#lbCarry');
    const canWriteCarry = config.canEdit && config.writesEnabled;
    const status = $('#leaveBudgets > .crud-card [data-crud-summary]');
    const numericFields = new Set([
        'budget', 'carry', 'used_last_year', 'remain_last_year', 'expired_last_year',
        'current_used', 'used', 'remain', 'add_in', 'used_in_month'
    ]);
    const balances = new Set(['remain', 'remain_last_year']);
    const number = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 4 });
    const selected = new Map();
    let submitted, report, currentPage = 1, detailRow, preview;
    let busy = false, running = false, cancelled = false;
    let grid, ui, analysisEmployee;
    let detailMonths = [], monthGridReady = false, focusCarry = false;

    const show = value => value == null || value === '' ? '—' : typeof value === 'number' ? number.format(value) : value;
    const amount = value => value == null || value === '' || !Number.isFinite(Number(value)) ? '—' : number.format(Number(value));
    const fail = error => showError(error.response?.data?.message || error.message || 'Không thể xử lý quỹ phép.');

    async function request(action, params, method = 'get') {
        const response = await axios({
            url: api[action], method, timeout: action === 'analyse' ? 120000 : 30000,
            ...(method === 'get' ? { params } : { data: params })
        });
        if (!response.data?.success) throw new Error(response.data?.message || 'Không thể xử lý yêu cầu.');
        return response.data.data;
    }

    function initTree(id, rows) {
        TreeDropdownMulti.init(id, {
            treeSelector: id + '-tree', searchSelector: id + '-search', clearSelector: id + '-clear',
            checkAllSelector: id + '-check-all', statusSelector: id + '-status', expandSelector: id + '-expand',
            collapseSelector: id + '-collapse', treeHeight: 210, placeholder: 'Tất cả bộ phận'
        });
        TreeDropdownMulti.setData(id, rows);
    }

    function current() {
        return report && JSON.stringify(submitted) === JSON.stringify(FormSearch.getData(search));
    }

    function controls() {
        const valid = current();
        const actionsEnabled = !busy && !!valid;
        search.find('[type="submit"], [data-action="reset-search"]').prop('disabled', busy);
        $('#lbOpenAnalysis').prop('disabled', busy || running);
        $('#lbExport').prop('disabled', busy || !valid || !report?.total);
        $(gridSelector).toggleClass('lb-actions-disabled', !actionsEnabled)
            .find('[data-crud-action]').prop('disabled', !actionsEnabled);
        $('[data-lb-page="-1"]').prop('disabled', busy || !valid || currentPage <= 1);
        $('[data-lb-page="1"]').prop('disabled', busy || !valid || currentPage * (report?.page_size || 50) >= (report?.total ?? 0));
        if (report && !valid) status.text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
    }

    function dateText(value, monthOnly = false, includeTime = false) {
        const match = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}(?::\d{2})?))?$/.exec(String(value || ''));
        if (!match) return '—';
        if (monthOnly) return match[2] + '/' + match[1];
        return match[3] + '/' + match[2] + '/' + match[1] + (includeTime && match[4] ? ' ' + match[4] : '');
    }

    function numericCell(row, field, value) {
        const cell = $(GridCommon.textCell(row, field, amount(value))).addClass('text-end');
        if (value != null && value !== '' && Number.isFinite(Number(value)) && balances.has(field)) {
            cell.toggleClass('lb-balance-negative', Number(value) < 0);
            cell.toggleClass('lb-balance-positive', Number(value) > 0);
        }
        return cell[0].outerHTML;
    }

    function columnsFor(labels, widths) {
        return Object.entries(labels).map(([datafield, text]) => {
            const numeric = numericFields.has(datafield);
            const column = {
                text, datafield, width: widths[datafield] || 136,
                cellsalign: numeric ? 'right' : 'left',
                align: numeric ? 'right' : 'left',
                cellsrenderer: numeric ? numericCell : (row, field, value) => GridCommon.textCell(row, field, show(value))
            };
            if (['date', 'end', 'calculated_at'].includes(datafield)) {
                column.cellsrenderer = (row, field, value) =>
                    GridCommon.textCell(row, field, dateText(value, field === 'date', field === 'calculated_at'));
            }
            return column;
        });
    }

    function initGrid() {
        const widths = {
            employee_code: 104, employee_name: 180, department: 180, budget: 148, carry: 124,
            end: 115, used_last_year: 130, remain_last_year: 130, expired_last_year: 120,
            current_used: 148, used: 120, remain: 110, state: 148, description: 220, calculated_at: 176
        };
        const fields = columnsFor(columns, widths);
        fields.find(column => column.datafield === 'employee_code').pinned = true;
        fields.find(column => column.datafield === 'employee_name').cellsrenderer = function (row, field, value) {
            const id = $(gridSelector).jqxGrid('getrowdata', row)?.id;
            if (!id) return GridCommon.textCell(row, field, show(value));
            const button = $('<button type="button" class="lb-person" data-crud-action="view">')
                .attr('data-id', id).attr('title', show(value)).text(show(value));
            return $(GridCommon.textCell(row, field, '')).append(button)[0].outerHTML;
        };
        grid = GridCommon.create(gridSelector, {
            url: api.getList,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: canWriteCarry ? 90 : 68, pinned: true,
                cellsrenderer(row) {
                    const id = $(gridSelector).jqxGrid('getrowdata', row)?.id;
                    return CrudUI.actionButtons(id, { view: true, edit: canWriteCarry });
                }
            }, ...fields],
            datafields: [{ name: 'id', type: 'number' },
                ...Object.keys(columns).map(name => ({ name, type: 'string' }))],
            layout: { minHeight: 240, bottomSpacing: 84 },
            options: {
                pageable: false, sortable: false, rowsheight: 42,
                localization: { emptydatastring: 'Không có nhân viên phù hợp.' }
            },
            onLoaded(response) {
                currentPage = response.page;
                report = { rows: response.data, total: response.total, page_size: response.page_size };
                $('#lbPage').text('Trang ' + currentPage + '/' + Math.max(1, Math.ceil(report.total / report.page_size)));
                ui.summary(report.total);
                status.text(report.total + ' nhân viên · Dự kiến cuối tháng ' + submitted.month + '/' + submitted.year);
            }
        });
    }

    async function load(page = 1) {
        if (busy) return;
        busy = true;
        report = null;
        submitted = FormSearch.getData(search);
        controls();
        ui.loading();
        $(gridSelector).jqxGrid('showloadelement');
        try {
            const loaded = await grid.load({ ...submitted, page, format: 'grid' });
            if (!loaded) {
                $(gridSelector).jqxGrid('clear');
                $('#lbPage').text('');
                ui.failed();
            }
        } finally {
            $(gridSelector).jqxGrid('hideloadelement');
            busy = false;
            controls();
        }
    }

    function renderDetail() {
        if (!detailRow) return;
        const source = new $.jqx.dataAdapter({
            datatype: 'array',
            localdata: detailMonths,
            datafields: Object.keys(months).map(name => ({ name, type: 'string' }))
        });
        const $monthGrid = $(monthGridSelector);
        if (!monthGridReady) {
            JqxCommon.initDate('#lbExpiry', { showDeleteButton: canWriteCarry, height: 36 });
            $('#lbExpiry').find('input').attr('aria-labelledby', 'lbExpiry-label');
            $monthGrid.jqxGrid({
                width: '100%', autoheight: true, theme: JqxCommon.theme,
                columnsresize: true, altrows: true, pageable: false, sortable: false, rowsheight: 40,
                columns: columnsFor(months, { date: 94, budget: 105, add_in: 116, used_in_month: 120,
                    used: 126, used_last_year: 132, remain_last_year: 132, expired_last_year: 126, remain: 106 }),
                localization: { emptydatastring: 'Chưa có kết quả theo tháng.' },
                source
            });
            monthGridReady = true;
        } else {
            $monthGrid.jqxGrid({ source });
            $monthGrid.jqxGrid('refresh');
        }
        FormCommon.setData(carryForm, {
            addin_last_year: detailRow.carry ?? (canWriteCarry ? 0 : null),
            expire_last_year: detailRow.end,
            description: detailRow.description
        });
        carryForm.find('input[name]').prop('disabled', !canWriteCarry);
        $('#lbExpiry').jqxDateTimeInput({ disabled: !canWriteCarry, showDeleteButton: canWriteCarry });
        if (focusCarry && canWriteCarry) $('#lbCarryAmount').trigger('focus');
    }

    async function openDetail(event) {
        if (busy || detailRow || !current()) return;
        const id = Number(event.currentTarget.dataset.id);
        if (!report.rows.some(row => Number(row.employee_id) === id)) return;
        busy = true;
        controls();
        try {
            const data = await request('view', { ...submitted, employee_id: id });
            detailRow = data.row;
            detailMonths = data.months;
            focusCarry = event.currentTarget.dataset.crudAction === 'edit';
            $('#lbDetailTitle').text(detailRow.employee_code + ' · ' + detailRow.employee_name + ' · ' + submitted.year);
            $('#lbDetailStatus').text(detailRow.state + ' · Dự kiến cuối tháng');
            detailModal.modal('show');
        } catch (error) {
            fail(error);
        } finally {
            busy = false;
            controls();
        }
    }

    async function saveCarry(event) {
        event.preventDefault();
        if (!detailRow || busy || !canWriteCarry || !current()) return;
        busy = true;
        controls();
        try {
            await CrudCommon.withButton(carryForm.find('[type="submit"]'), async () => {
                await request('edit', {
                    ...FormCommon.getData(carryForm), year: submitted.year, month: submitted.month,
                    employee_id: detailRow.employee_id, version: detailRow.version
                }, 'put');
                detailModal.modal('hide');
                showSuccess('Đã lưu phép tồn. Phân tích lại để cập nhật số dư.');
            });
        } catch (error) {
            fail(error);
        } finally {
            busy = false;
            controls();
        }
        await load(currentPage);
    }

    async function download() {
        if (busy || !current()) return;
        busy = true;
        controls();
        try {
            const response = await axios.get(api.export, { params: submitted, responseType: 'blob', timeout: 90000 });
            if (!response.headers['content-type']?.includes('spreadsheetml')) throw new Error('Phản hồi không phải Excel.');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(response.data);
            link.download = 'Quy_phep_nam_' + submitted.year + '_' + String(submitted.month).padStart(2, '0') + '.xlsx';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        } catch (error) {
            if (error.response?.data instanceof Blob) {
                try { error.response.data = JSON.parse(await error.response.data.text()); } catch { /* HTTP fallback */ }
            }
            fail(error);
        } finally {
            busy = false;
            controls();
        }
    }

    function invalidatePreview() {
        if (running) return;
        preview = null;
        $('#lbSaveAnalysis').prop('disabled', true);
        $('#lbAnalysisResults, #lbAnalysisStatus').empty();
        setProgress(0, 1);
    }

    function drawSelected() {
        const list = $('#lbSelected').empty();
        for (const [id, label] of selected) {
            list.append($('<li>').append($('<button type="button" class="crud-btn crud-btn-outline">')
                .attr('data-remove-person', id).text(label + ' ×')));
        }
        invalidatePreview();
    }

    function scopeChanged() {
        const scope = analysis.find('[name="scope"]').val();
        analysis.find('[data-lb-scope]').each(function () {
            this.hidden = this.dataset.lbScope !== scope;
        });
        invalidatePreview();
    }

    function payload() {
        const fields = FormCommon.getData(analysis);
        return {
            year: fields.year, month: fields.month, scope: fields.scope,
            employee_ids: fields.scope === 'selected' ? [...selected.keys()] : [],
            org_structure_ids: fields.scope === 'organization' ? fields.org_structure_ids || [] : []
        };
    }

    function setRunning(value) {
        running = value;
        analysis.find('input, select, button').prop('disabled', value);
        analysisEmployee.setDisabled(value);
        TreeDropdownMulti.setDisabled('#lbAnalyseOrg', value);
        $('#lbCancelBatch').prop('disabled', !value);
        $('#lbSaveAnalysis').prop('disabled', value || !preview?.successful.length);
        controls();
    }

    function setProgress(completed, total) {
        const max = Math.max(1, total);
        $('#lbProgress').attr({ 'aria-valuenow': completed, 'aria-valuemax': max })
            .find('.progress-bar').css('width', Math.min(100, completed * 100 / max) + '%');
    }

    function showResult(row) {
        const details = $('<details>');
        const label = [row.employee_code, row.employee_name].filter(Boolean).join(' · ');
        const success = row.status === 'success';
        const text = success ? 'Quỹ năm ' + show(row.base_annual_entitlement) : row.message;
        details.append($('<summary>').text(label + ' · ' + text).append(
            $('<span class="badge ms-2">').addClass(success ? 'bg-success' : 'bg-warning text-dark')
                .text(success ? 'Thành công' : 'Bỏ qua')
        ));
        if (row.months) {
            const table = $('<table class="table table-sm text-nowrap align-middle mb-0">');
            const head = $('<tr>');
            Object.values(months).forEach((name, index) => head.append($('<th scope="col">')
                .toggleClass('text-end', index > 0).text(name)));
            const body = $('<tbody>');
            for (const item of row.months) {
                const tr = $('<tr>');
                for (const field of Object.keys(months)) {
                    const value = field === 'date' ? dateText(item.date || item.month, true) : amount(item[field]);
                    const td = $('<td>').toggleClass('text-end', field !== 'date').text(value);
                    if (balances.has(field) && item[field] != null && item[field] !== '') {
                        td.toggleClass('lb-balance-negative', Number(item[field]) < 0);
                        td.toggleClass('lb-balance-positive', Number(item[field]) > 0);
                    }
                    tr.append(td);
                }
                body.append(tr);
            }
            table.append($('<thead>').append(head), body);
            details.append($('<div class="table-responsive mt-2">').append(table));
        }
        $('#lbAnalysisResults').append($('<li class="list-group-item px-0">').append(details));
    }

    async function run(previewOnly) {
        if (running) return;
        const params = payload();
        const key = JSON.stringify(params);
        if (!previewOnly) {
            if (!preview || preview.key !== key || !preview.successful.length) return;
            const reviewed = preview;
            const accept = await CrudCommon.confirmAction('Tính lại và lưu quỹ phép cho ' + reviewed.successful.length
                + ' nhân viên đã xem trước?', { icon: 'warning', focusCancel: true });
            if (!accept || running || preview !== reviewed || JSON.stringify(payload()) !== key) return;
        }
        const confirmedIds = previewOnly ? null : preview.successful;
        preview = null;
        cancelled = false;
        $('#lbAnalysisResults').empty();
        setProgress(0, 1);
        $('#lbAnalysisStatus').text('Đang xác định phạm vi…');
        setRunning(true);
        let completed = 0;
        let skipped = 0;
        const successful = [];
        try {
            const people = previewOnly ? await request('resolveScope', params, 'post') : null;
            const ids = confirmedIds ?? Object.keys(people).map(Number);
            setProgress(0, ids.length);
            for (let offset = 0; offset < ids.length && !cancelled; offset += 100) {
                const data = await request('analyse', {
                    year: params.year, month: params.month, scope: 'selected', preview: previewOnly,
                    employee_ids: ids.slice(offset, offset + 100), org_structure_ids: []
                }, 'post');
                completed += data.requested;
                skipped += data.skipped;
                for (const row of data.details) {
                    showResult(row);
                    if (row.status === 'success') successful.push(row.employee_id);
                }
                setProgress(completed, ids.length);
                $('#lbAnalysisStatus').text('Đã xử lý ' + completed + '/' + ids.length + ' · Thành công '
                    + successful.length + ' · Bỏ qua ' + skipped);
            }
            if (cancelled) $('#lbAnalysisStatus').append(document.createTextNode(' · Đã dừng.'));
            if (previewOnly && !cancelled) preview = { key, successful };
            if (!previewOnly && successful.length) showSuccess('Đã lưu ' + successful.length + ' quỹ phép.');
        } catch (error) {
            $('#lbAnalysisStatus').text('Đã nhận kết quả ' + completed + ' nhân viên trước khi gặp lỗi.'
                + (previewOnly ? '' : ' Kiểm tra lại dữ liệu đã lưu của lô cuối.'));
            fail(error);
        } finally {
            setRunning(false);
            if (!previewOnly) await load(currentPage);
        }
    }

    $(async function () {
        try {
            const options = await request('getOptions', {});
            EmployeeLookup.init(search.find('[data-employee-lookup]'), api.employees, 'leaveBudgets');
            initTree('#lbOrg', options.orgs);
            initGrid();
            FormSearch.bind(search, () => load(1));
            ui = CrudUI.bind('#leaveBudgets', search, () => grid.refreshLayout());
            search.on('change input treechange', controls);
            $(gridSelector).on('click', '[data-crud-action="view"], [data-crud-action="edit"]', openDetail);
            $('[data-lb-page]').on('click', function () {
                if (current()) load(currentPage + Number(this.dataset.lbPage));
            });
            detailModal.on('shown.bs.modal', renderDetail);
            detailModal.on('hidden.bs.modal', () => { detailRow = null; detailMonths = []; });
            carryForm.on('submit', saveCarry);
            $('#lbExport').on('click', download);
            if (analysis.length) {
                analysisEmployee = EmployeeLookup.init(analysis.find('[data-employee-lookup]'), api.employees, 'leaveBudgets');
                initTree('#lbAnalyseOrg', options.orgs);
                $('#lbOpenAnalysis').on('click', () => {
                    FormCommon.reset(analysis);
                    FormCommon.setData(analysis, submitted || defaults);
                    selected.clear();
                    if (submitted?.employee_id) {
                        const person = report?.rows.find(row => Number(row.employee_id) === Number(submitted.employee_id));
                        if (person) selected.set(Number(person.employee_id), person.employee_code + ' · ' + person.employee_name);
                    }
                    drawSelected();
                    scopeChanged();
                    $('#lbAnalysis').modal('show');
                });
                analysis.on('change', '[name="scope"]', scopeChanged);
                analysis.on('change input treechange', '[name="year"], [name="month"], #lbAnalyseOrg', invalidatePreview);
                $('#lbAddPerson').on('click', () => {
                    const item = $('#lbAnalyseEmployee').jqxDropDownList('getSelectedItem');
                    const id = Number(item?.value);
                    if (Number.isSafeInteger(id) && id > 0) selected.set(id, item.label);
                    drawSelected();
                    JqxCommon.setDropdown('#lbAnalyseEmployee', null);
                });
                $('#lbSelected').on('click', '[data-remove-person]', function () {
                    selected.delete(Number(this.dataset.removePerson));
                    drawSelected();
                });
                analysis.on('submit', event => { event.preventDefault(); run(true); });
                $('#lbSaveAnalysis').on('click', () => run(false));
                $('#lbCancelBatch').on('click', () => { cancelled = true; $('#lbCancelBatch').prop('disabled', true); });
                $('#lbAnalysis').on('hide.bs.modal', event => { if (running) event.preventDefault(); });
            }
            await load();
        } catch (error) {
            fail(error);
        }
    });
})();
