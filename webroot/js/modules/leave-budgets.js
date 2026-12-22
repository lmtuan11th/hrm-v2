(() => {
    'use strict';

    const config = JSON.parse($('#lbConfig').text());
    const { api, columns, months, defaults } = config;
    const search = $('#lbSearch');
    const analysis = $('#lbAnalysisForm');
    const number = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 4 });
    const selected = new Map();
    let submitted, report, currentPage = 1, detailRow, preview;
    let busy = false, running = false, cancelled = false;
    let ui, analysisEmployee;

    const show = value => value == null || value === '' ? '—' : typeof value === 'number' ? number.format(value) : value;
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
        search.find('button').prop('disabled', busy);
        $('#lbOpenAnalysis').prop('disabled', busy || running);
        $('#lbExport').prop('disabled', busy || !valid || !report?.total);
        $('#lbRows button').prop('disabled', busy || !valid);
        $('[data-step="-1"]').prop('disabled', busy || !valid || currentPage <= 1);
        $('[data-step="1"]').prop('disabled', busy || !valid || currentPage * 50 >= (report?.total ?? 0));
        if (report && !valid) $('#lbStatus').text('Bộ lọc đã thay đổi. Vui lòng tìm kiếm lại.');
    }

    function cell(value) {
        return $('<td>').text(show(value)).toggleClass('lb-number', typeof value === 'number')
            .toggleClass('lb-negative', typeof value === 'number' && value < 0);
    }

    function drawMonths(body, rows) {
        body.empty();
        for (const row of rows) {
            const tr = $('<tr>');
            for (const key of Object.keys(months)) {
                const value = key === 'date' ? (row.date || row.month)?.slice(0, 7) : row[key];
                tr.append(cell(value));
            }
            body.append(tr);
        }
    }

    function drawList() {
        const body = $('#lbRows').empty();
        report.rows.forEach((row, index) => {
            const tr = $('<tr>');
            const action = $('<button type="button">').attr('data-row', index)
                .text(config.canEdit && config.writesEnabled ? 'Xem / sửa tồn' : 'Xem');
            tr.append($('<td>').append(action));
            for (const key of Object.keys(columns)) {
                const td = cell(row[key]);
                if (key === 'employee_name') {
                    td.empty().append($('<button type="button">').attr('data-row', index).text(row[key]));
                }
                tr.append(td);
            }
            body.append(tr);
        });
        if (!report.rows.length) {
            body.append($('<tr>').append($('<td>').attr('colspan', Object.keys(columns).length + 1)
                .text('Không có nhân viên phù hợp.')));
        }
        $('#lbPage').text('Trang ' + currentPage + ' / ' + Math.max(1, Math.ceil(report.total / report.page_size)));
        ui.summary(report.total);
        $('#lbStatus').text(report.total + ' nhân viên · Dự kiến cuối tháng ' + submitted.month + '/' + submitted.year);
    }

    async function load(page = 1) {
        if (busy) return;
        busy = true;
        report = null;
        submitted = FormSearch.getData(search);
        controls();
        ui.loading();
        $('#lbRows').empty();
        try {
            report = await request('getList', { ...submitted, page });
            currentPage = page;
            drawList();
        } catch (error) {
            ui.failed();
            fail(error);
        } finally {
            busy = false;
            controls();
        }
    }

    async function openDetail(event) {
        if (busy || !current()) return;
        const row = report.rows[Number($(event.currentTarget).attr('data-row'))];
        busy = true;
        controls();
        try {
            const data = await request('view', { ...submitted, employee_id: row.employee_id });
            detailRow = data.row;
            $('#lbDetailTitle').text(detailRow.employee_code + ' · ' + detailRow.employee_name + ' · ' + submitted.year);
            $('#lbDetailStatus').text(detailRow.state + ' · Dự kiến cuối tháng');
            drawMonths($('#lbMonthRows'), data.months);
            if ($('#lbCarry').length) {
                FormCommon.setData('#lbCarry', {
                    addin_last_year: detailRow.carry ?? 0, expire_last_year: detailRow.end, description: detailRow.description
                });
                $('#lbCarry :input').prop('disabled', !config.writesEnabled);
            }
            $('#lbDetail').modal('show');
        } catch (error) {
            fail(error);
        } finally {
            busy = false;
            controls();
        }
    }

    async function saveCarry(event) {
        event.preventDefault();
        if (!detailRow || busy || !config.writesEnabled || !current()) return;
        busy = true;
        controls();
        const form = $('#lbCarry');
        try {
            await CrudCommon.withButton(form.find('[type="submit"]'), async () => {
                await request('edit', {
                    ...FormCommon.getData(form), year: submitted.year, month: submitted.month,
                    employee_id: detailRow.employee_id, version: detailRow.version
                }, 'put');
                $('#lbDetail').modal('hide');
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
        $('#lbProgress').val(0);
    }

    function drawSelected() {
        const list = $('#lbSelected').empty();
        for (const [id, label] of selected) {
            list.append($('<button type="button" class="crud-btn crud-btn-outline">').attr('data-remove-person', id)
                .text(label + ' ×'));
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

    function showResult(row) {
        const details = $('<details>');
        const label = [row.employee_code, row.employee_name].filter(Boolean).join(' · ');
        const text = row.status === 'success' ? 'Quỹ năm ' + show(row.base_annual_entitlement) : row.message;
        details.append($('<summary>').text(label + ' · ' + text));
        if (row.months) {
            const table = $('<table class="lb-table">');
            const head = $('<tr>');
            Object.values(months).forEach(name => head.append($('<th>').text(name)));
            const body = $('<tbody>');
            table.append($('<thead>').append(head), body);
            drawMonths(body, row.months);
            details.append($('<div class="lb-scroll">').append(table));
        }
        $('#lbAnalysisResults').append(details);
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
        $('#lbProgress').val(0);
        $('#lbAnalysisStatus').text('Đang xác định phạm vi…');
        setRunning(true);
        let completed = 0;
        let skipped = 0;
        const successful = [];
        try {
            const people = previewOnly ? await request('resolveScope', params, 'post') : null;
            const ids = confirmedIds ?? Object.keys(people).map(Number);
            $('#lbProgress').attr('max', ids.length || 1);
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
                $('#lbProgress').val(completed);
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
            ui = CrudUI.bind('#leaveBudgets', search);
            FormSearch.bind(search, () => load(1));
            search.on('change input treechange', controls);
            $('#lbRows').on('click', '[data-row]', openDetail);
            $('[data-step]').on('click', function () { if (current()) load(currentPage + Number(this.dataset.step)); });
            $('#lbCarry').on('submit', saveCarry);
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
