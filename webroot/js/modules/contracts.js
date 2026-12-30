(() => {
    'use strict';

    const clearOption = '__contract_clear_selection_for_nullable_fields__';
    const profileControlSize = { height: 34 };
    const pendingDeletes = new Set();
    const historicalLabels = {
        contract_type_id: 'contract_type_name',
        appendix_contract_type_id: 'app_contract_type_name',
        salary_rank_id: 'salary_rank_name',
        salary_rank_detail_id: 'salary_rank_detail_name',
        work_history_id: 'work_history_code'
    };
    const showApiError = (error, fallback) => showError(error.response?.data?.message || error.message || fallback);

    $(function () {
        const config = JSON.parse($('#contractsConfig').text());
        if (config.mode) {
            initProfile(config);
        } else {
            initList(config);
        }
    });

    async function getData(url, params) {
        const { data } = await axios.get(url, { params });
        if (!data?.success) throw new Error(data?.message || 'Không thể tải dữ liệu hợp đồng.');
        return data.data;
    }

    function initFields(container, size = {}) {
        const render = (index, label) => $('<span>').text(label).prop('outerHTML');
        $(container).find('[data-catalog], [data-currency-field]').each(function () {
            JqxCommon.initDropdown(this, [], {
                placeHolder: this.dataset.placeholder,
                renderer: render,
                selectionRenderer: (element, index, label) => render(index, label),
                ...size
            });
            $(this).on('select', event => {
                if (event.args?.item?.value === clearOption) {
                    queueMicrotask(() => JqxCommon.setDropdown(this, null));
                }
            });
        });
        $(container).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this, { showDeleteButton: true, ...size });
            $(this).find('input').attr({
                'aria-labelledby': this.id + '-label',
                'aria-describedby': this.getAttribute('aria-describedby')
            });
            $(this).find('.jqx-datetimeinput-delete-button').attr('title', 'Xóa ngày');
        });
    }

    function bindCatalog(widget, options, record = {}) {
        const { catalog, field, placeholder } = widget.dataset;
        const id = record[field];
        const rows = options.map(row => ({ id: row.id, name: row.name || row.code || '#' + row.id }));
        if (id != null && !rows.some(row => String(row.id) === String(id))) {
            const name = record[historicalLabels[field]] || '#' + id;
            rows.unshift({ id, name: name + ' (giá trị đã lưu)' });
        }
        $(widget).jqxDropDownList({
            source: [{ id: clearOption, name: catalog === 'statuses' ? placeholder : 'Bỏ chọn' }, ...rows]
        });
        JqxCommon.setDropdown(widget, id);
    }

    function bindCurrency(widget, catalog, record, readOnly) {
        const id = record.id == null ? catalog.default_id : record[widget.dataset.currencyField];
        const label = row => row.code || row.currency_name || '#' + row.id;
        const options = catalog.items.map(row => ({ id: row.id, name: label(row) }));
        let warning = '';
        if (id != null && !options.some(row => String(row.id) === String(id))) {
            const stored = record.stored_currencies?.find(row => String(row.id) === String(id));
            if (stored) {
                options.unshift({ id, name: label(stored) + ' (đã lưu)' });
            } else {
                options.unshift({ id, name: 'Chưa đối chiếu' });
                warning = 'Chưa đối chiếu mã tiền tệ của ID ' + id + '.';
            }
        }
        $(widget).jqxDropDownList({
            source: [{ id: clearOption, name: 'Bỏ chọn tiền tệ' }, ...options],
            disabled: readOnly || !catalog.available
        });
        JqxCommon.setDropdown(widget, id);
        const $warning = $(widget).closest('.crud-field').find('[data-currency-warning]');
        $warning.text(warning).prop('hidden', !warning);
        $(widget).off('.currencyWarning').on('change.currencyWarning', () => {
            $warning.prop('hidden', !warning || String(JqxCommon.getDropdown(widget)) !== String(id));
        });
    }

    function formatMoney(value) {
        if (typeof value !== 'string' || !/^-?(?:0|[1-9]\d*)(?:\.\d+)?$/.test(value)) return value;
        const [integer, decimal] = value.split('.');
        const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return decimal === undefined ? grouped : grouped + '.' + decimal;
    }

    function serializeMoney(value) {
        return /^-?[1-9]\d{0,2}(?:,\d{3})+(?:\.\d+)?$/.test(value) ? value.replaceAll(',', '') : value;
    }

    function moneyCell(row, field, value) {
        return GridCommon.textCell(row, field, formatMoney(value));
    }

    function statusCell(row, field, value) {
        return GridCommon.textCell(row, field, /^(?:-1|null|undefined)$/i.test(String(value ?? '').trim())
            ? 'Mã trạng thái lịch sử' : value);
    }

    function makeGrid(selector, apiUrl, permissions, fields, config, printLabel = 'In hợp đồng') {
        return GridCommon.create(selector, {
            url: apiUrl,
            datafields: [
                { name: 'id', type: 'number' },
                ...(permissions.print ? [{ name: 'can_print', type: 'bool' }] : []),
                ...fields.map(([name]) => ({ name, type: 'string' }))
            ],
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: permissions.print ? 170 : 132, pinned: true, sortable: false,
                cellsrenderer(row) {
                    const record = $(selector).jqxGrid('getrowdata', row);
                    const buttons = CrudUI.actionButtons(record?.id, permissions);
                    if (!permissions.print || !record?.can_print || !buttons) return buttons;
                    const print = '<button type="button" class="crud-icon-btn" data-crud-action="print" data-id="'
                        + Number(record.id) + '" title="' + printLabel + '" aria-label="' + printLabel + '">'
                        + '<i class="feather icon-printer" aria-hidden="true"></i></button>';
                    return buttons.replace('</div>', print + '</div>');
                }
            }, ...fields.map(([datafield, text, minwidth, cellsrenderer = GridCommon.textCell]) => ({
                datafield, text, minwidth, cellsrenderer
            }))],
            ...config
        });
    }

    function onGridAction(selector, callback) {
        $(selector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (Number.isSafeInteger(id) && id > 0) callback(this.dataset.crudAction, id);
        });
    }

    async function remove(url, noun, reload) {
        if (pendingDeletes.has(url)) return;
        pendingDeletes.add(url);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa ' + noun + ' này?')) return;
            const { data } = await axios.delete(url);
            if (!data?.success) throw new Error(data?.message || 'Không thể xóa ' + noun + '.');
            showSuccess(data.message || 'Đã xóa ' + noun + '.');
            await reload();
        } catch (error) {
            showApiError(error, 'Không thể xóa ' + noun + '.');
        } finally {
            pendingDeletes.delete(url);
        }
    }

    function initList({ api, permissions }) {
        const page = '#pageContracts';
        const form = '#formSearchContracts';
        const selector = '#gridContracts';
        let pageNumber = 1;
        let lastPage = 1;
        let loadVersion = 0;
        let filters = {};
        let sort = {};
        const employee = EmployeeLookup.init($(form).find('[data-employee-lookup]'), api.employeeLookup, 'contracts');
        document.querySelector(form).addEventListener('reset', event => {
            // jqxDateTimeInput's native reset otherwise replaces the cleared value with today.
            event.stopImmediatePropagation();
            employee.resetSearch();
        }, true);
        initFields(form);
        getData(api.options).then(options => {
            $(form).find('[data-catalog]').each(function () {
                bindCatalog(this, options[this.dataset.catalog]);
            });
        }).catch(error => showApiError(error, 'Không thể tải bộ lọc hợp đồng.'));

        const grid = makeGrid(selector, api.list, permissions, [
            ['contract_no', 'Số hợp đồng', 145],
            ['code', 'Mã hợp đồng', 120],
            ['employee_name', 'Nhân viên', 175],
            ['contract_type_name', 'Loại hợp đồng', 160],
            ['date_signed', 'Ngày ký', 108, CrudUI.dateCell],
            ['date_start', 'Ngày hiệu lực', 115, CrudUI.dateCell],
            ['date_end', 'Ngày kết thúc', 115, CrudUI.dateCell],
            ['salary_rank_name', 'Ngạch lương', 132],
            ['basic_salary', 'Lương cơ bản', 132, moneyCell],
            ['status', 'Trạng thái', 110, statusCell]
        ], {
            layout: { minHeight: 300, bottomSpacing: 65 },
            options: {
                pageable: false, sortable: true, rowsheight: 44,
                localization: { emptydatastring: 'Không có hợp đồng phù hợp.' }
            },
            onSort(column, direction) {
                const value = String(direction).toLowerCase();
                const next = direction == null ? {} : {
                    sort_by: column,
                    sort_direction: ['true', 'asc', 'a', 'ascending'].includes(value) ? 'asc' : 'desc'
                };
                if (next.sort_by === sort.sort_by && next.sort_direction === sort.sort_direction) return;
                sort = next;
                load(1);
            },
            onLoaded({ meta }) {
                pageNumber = meta.page;
                lastPage = Math.max(1, Math.ceil(meta.total / meta.page_size));
                $(page).find('[data-page-status]').text('Trang ' + pageNumber + '/' + lastPage);
                $(page).find('[data-page="previous"]').prop('disabled', pageNumber <= 1);
                $(page).find('[data-page="next"]').prop('disabled', pageNumber >= lastPage);
                ui.summary(meta.total);
            }
        });
        const ui = CrudUI.bind(page, form, () => grid.refreshLayout());

        async function load(target) {
            const version = ++loadVersion;
            ui.loading();
            const loaded = await grid.load({ ...filters, ...sort, page: target, page_size: $('#ContractsPageSize').val() }, false);
            if (!loaded && version === loadVersion) ui.failed();
        }

        FormSearch.bind(form, () => {
            filters = FormSearch.getData(form);
            load(1);
        });
        $(page).on('click', '[data-crud-action="add"]', () => window.location.assign(api.add));
        $(page).on('click', '[data-page]', function () {
            load(pageNumber + (this.dataset.page === 'next' ? 1 : -1));
        });
        $('#ContractsPageSize').on('change', () => load(1));
        onGridAction(selector, (action, id) => {
            if (action === 'delete' && permissions.delete) remove(api.delete + '/' + id, 'hợp đồng', () => load(pageNumber));
            if (action === 'print' && permissions.print) {
                window.open(api.print.replace(/\/0$/, '/' + id), '_blank', 'noopener');
            }
            if (action === 'view' && permissions.view) window.location.assign(api.details + '/' + id);
            if (action === 'edit' && permissions.edit) window.location.assign(api.edit + '/' + id);
        });
        load(1);
    }

    function createForm(form, api, context, params = {}) {
        const $form = $(form);
        let binding = false;
        let readOnly = false;
        let original = {};
        const lookups = $form.find('[data-employee-lookup]').get().map(element => ({
            field: $(element).find('[data-field]').attr('data-field'),
            widget: EmployeeLookup.init(element, api.employeeLookup, context)
        }));
        $form.find('[data-employee-lookup] [data-field]').jqxDropDownList(profileControlSize);
        initFields(form, profileControlSize);
        $form.find('[data-contract-money]').on('focusout', function () {
            this.value = formatMoney(this.value);
        });
        const dependencies = [
            ['salary_rank_id', 'salary_rank_detail_id'],
            ['employee_id', 'work_history_id']
        ].filter(([, child]) => $form.find('[data-field="' + child + '"]').length).map(([parent, child]) => {
            const $parent = $form.find('[data-field="' + parent + '"]');
            const widget = $form.find('[data-field="' + child + '"]')[0];
            let lastParent;
            let version = 0;

            async function update(record = {}) {
                const revision = ++version;
                const id = JqxCommon.getDropdown($parent);
                lastParent = String(id ?? '');
                bindCatalog(widget, [], record);
                $(widget).jqxDropDownList({ disabled: true });
                if (!id) return;
                try {
                    const list = await getData(api.options, { ...params, type: widget.dataset.catalog, parent_id: id });
                    if (revision !== version) return;
                    bindCatalog(widget, list, record);
                    $(widget).jqxDropDownList({ disabled: readOnly });
                } catch (error) {
                    if (revision !== version) return;
                    showApiError(error, 'Không thể tải danh mục phụ thuộc.');
                    lastParent = null;
                }
            }

            $parent.on('change unselect select', () => queueMicrotask(() => {
                const id = String(JqxCommon.getDropdown($parent) ?? '');
                if (!binding && !readOnly && id !== clearOption && id !== '__clear_employee__' && id !== lastParent) {
                    update();
                }
            }));

            return { child, update, reset: () => { version++; } };
        });

        function getFields() {
            const data = FormCommon.getData(form);
            for (const { child } of dependencies) {
                // A disabled child can still hold an unchanged historical selection.
                data[child] = JqxCommon.getDropdown($form.find('[data-field="' + child + '"]'));
            }
            return data;
        }

        function setErrors(errors = {}) {
            let $first = $();
            $form.find('[data-field-error]').each(function () {
                const field = this.dataset.fieldError;
                const error = errors[field];
                const message = typeof error === 'string' ? error : Object.values(error ?? {}).join(' ');
                const $controls = $(this).closest('.crud-field').find('[name], [data-field]').filter(function () {
                    return this.name === field || this.dataset.field === field;
                });
                $(this).text(message).prop('hidden', !message);
                $controls.attr('aria-invalid', message ? 'true' : null);
                if (message && !$first.length) $first = $controls.first();
            });
            const tab = $first.closest('[role="tabpanel"]').attr('aria-labelledby');
            if (tab) bootstrap.Tab.getOrCreateInstance(document.getElementById(tab)).show();
            $first.find('input, [tabindex]').addBack('input, textarea, [tabindex]').filter(':visible').first().trigger('focus');
        }

        return {
            async bind(record, options, disabled) {
                binding = true;
                readOnly = disabled;
                $form.find('input[name], textarea').prop('readonly', disabled);
                $form.find('[data-control="jqx-date"]').jqxDateTimeInput({ disabled, showDeleteButton: !disabled });
                FormCommon.clear(form);
                $form.find('[data-catalog]').each(function () {
                    if (options[this.dataset.catalog]) bindCatalog(this, options[this.dataset.catalog], record);
                    $(this).jqxDropDownList({ disabled });
                });
                lookups.forEach(({ field, widget }) => {
                    widget.bind(field === 'employee_signed_id'
                        ? { ...record, employee_code: record.signed_employee_code, employee_name: record.signed_employee_name }
                        : record);
                    widget.setDisabled(disabled);
                });
                FormCommon.setData(form, record);
                $form.find('[data-contract-money]').each(function () {
                    this.value = formatMoney(record[this.name] ?? '');
                });
                const catalog = options.currencies ?? { available: false, items: [], default_id: null };
                $form.find('[data-currency-field]').each(function () {
                    bindCurrency(this, catalog, record, disabled);
                });
                $form.find('[data-currency-unavailable]').prop('hidden', catalog.available);
                setErrors();
                await Promise.all(dependencies.map(({ update }) => update(record)));
                original = getFields();
                binding = false;
            },
            payload(adding) {
                const fields = getFields();
                if (!adding && Object.keys(fields).every(key => fields[key] === original[key])) {
                    showWarning('Không có thay đổi cần lưu.');
                    return null;
                }
                setErrors();
                const payload = {};
                for (const [key, value] of Object.entries(fields)) {
                    if (adding ? value != null && value !== '' : value !== original[key]) {
                        payload[key] = $form.find('[name="' + key + '"][data-contract-money]').length
                            ? serializeMoney(value) : value;
                    }
                }
                return payload;
            },
            setErrors,
            reset() {
                dependencies.forEach(({ reset }) => reset());
                FormCommon.clear(form);
            }
        };
    }

    async function save(url, adding, payload, button, setErrors) {
        return CrudCommon.withButton(button, async () => {
            const $button = $(button);
            const label = $button.html();
            $button.text('Đang lưu…').attr('aria-busy', 'true');
            try {
                const { data } = await (adding ? axios.post(url, payload) : axios.put(url, payload));
                if (!data?.success) {
                    setErrors(data?.errors);
                    showError(data?.message || 'Không thể lưu dữ liệu.');
                    return null;
                }
                showSuccess(data.message || 'Đã lưu dữ liệu.');
                return data.data;
            } catch (error) {
                setErrors(error.response?.data?.errors);
                showApiError(error, 'Không thể lưu dữ liệu.');
                return null;
            } finally {
                $button.html(label).removeAttr('aria-busy');
            }
        });
    }

    function displayValue(control) {
        const $control = $(control);
        if (control.dataset.control === 'jqx-dropdown') {
            const item = $control.jqxDropDownList('getSelectedItem');
            return item && item.value !== clearOption && item.value !== '__clear_employee__' ? item.label : '';
        }
        if (control.dataset.control === 'jqx-date') {
            return JqxCommon.getDate(control, 'DD/MM/YYYY') || '';
        }
        return control.value;
    }

    function renderDetails(form) {
        $(form).find('[name], [data-field]').each(function () {
            const value = displayValue(this);
            const $source = $(this).closest('[data-employee-lookup]');
            const $control = $source.length ? $source : $(this);
            $('<span class="contract-value">').text(value || '—')
                .toggleClass('contract-value-empty', !value)
                .insertAfter($control);
            $control.prop('hidden', true);
        });
    }

    function showSummary(record, readOnly) {
        const update = () => {
            const number = $('#Contract-contract_no').val() || $('#Contract-code').val();
            const status = $('#Contract-status').val();
            $('#contractSummaryNumber').text(number);
            $('#contractSummaryStatus').text(status).prop('hidden', !status);
            $('.contract-meta').prop('hidden', !number && !status);

            const employee = $('#Contract-employee_id').jqxDropDownList('getSelectedItem');
            const current = employee && String(employee.value) === String(record.employee_id);
            const name = current ? record.employee_name : displayValue($('#Contract-employee_id')[0]);
            $('#contractSummaryName').text(name || 'Nhân viên');
            $('#contractSummaryCode').text(current ? record.employee_code || '' : '');
            $('#contractSummaryType').text(displayValue($('#Contract-contract_type_id')[0]) || '—');
            $('#contractSummaryHistory').text(displayValue($('#Contract-work_history_id')[0]) || '—');
            $('#contractSummaryStart').text(displayValue($('#Contract-date_start')[0]) || '—');
            $('#contractSummaryEnd').text(displayValue($('#Contract-date_end')[0]) || '—');
        };
        update();
        if (!readOnly) {
            $('#Contract-contract_no, #Contract-code, #Contract-status').on('input', update);
            $('#Contract-employee_id, #Contract-contract_type_id, #Contract-work_history_id').on('change', update);
            $('#Contract-date_start, #Contract-date_end').on('valueChanged', update);
        }
        $('#pageContractProfile .employee-profile-summary').prop('hidden', false);
    }

    async function initProfile({ api, mode, id, appendixPermissions }) {
        const form = '#formContract';
        const button = '#saveContract';
        const $status = $('#contractProfileStatus');
        const contractForm = createForm(form, api, 'contracts');
        const adding = mode === 'add';
        try {
            const [record, options] = await Promise.all([adding ? {} : getData(api.view), getData(api.options)]);
            await contractForm.bind(record, options, mode === 'view');
            if (!adding) showSummary(record, mode === 'view');
            if (mode === 'view') renderDetails(form);
            $(form).prop('hidden', false);
            $status.prop('hidden', true);
            if (api.appendices) {
                $('#contractAppendicesTab').one('shown.bs.tab', () => initAppendices(api, id, appendixPermissions));
            }
        } catch (error) {
            $status.text(error.response?.data?.message || 'Không thể tải thông tin hợp đồng. Vui lòng tải lại trang.');
            return;
        }
        $(button).prop('disabled', false);
        $(form).on('submit', async event => {
            event.preventDefault();
            if (mode === 'view' || $(button).prop('disabled')) return;
            const payload = contractForm.payload(adding);
            if (payload === null) return;
            const saved = await save(api.save, adding, payload, button, contractForm.setErrors);
            if (!saved) return;
            $(button).prop('disabled', true);
            window.location.assign(api.edit + '/' + saved.id);
        });
    }

    function initAppendices(api, contractId, permissions) {
        const form = '#formAppendixContract';
        const selector = '#gridAppendices';
        const $modal = $('#modalAppendixContract');
        const $button = $modal.find('.btn-crud-save');
        const $print = $('<button type="button" class="crud-btn crud-btn-outline">')
            .append('<i class="feather icon-printer" aria-hidden="true"></i> In phụ lục');
        const print = id => window.open(api.appendixPrint.replace(/\/0$/, '/' + id), '_blank', 'noopener');
        if (permissions.print) {
            $modal.find('.modal-footer').prepend($print);
            $print.on('click', () => print(editingId));
        }
        const params = { context: 'appendix', contract_id: contractId };
        const appendixForm = createForm(form, api, 'appendix-contracts', params);
        const $summary = $('#contractAppendices [data-crud-summary]');
        let opening = false;
        let mode;
        let editingId;
        $(form).attr('novalidate', true);
        const grid = makeGrid(selector, api.appendices, permissions, [
            ['code', 'Mã phụ lục', 125],
            ['app_contract_type_name', 'Loại phụ lục', 160],
            ['date_effect', 'Ngày hiệu lực', 115, CrudUI.dateCell],
            ['date_end', 'Ngày kết thúc', 115, CrudUI.dateCell],
            ['basic_salary', 'Lương cơ bản', 132, moneyCell],
            ['description', 'Ghi chú', 140]
        ], {
            options: {
                pageable: true, pagesize: 10, autoheight: true, rowsheight: 38,
                localization: { emptydatastring: 'Chưa có phụ lục hợp đồng.' }
            },
            onLoaded({ data: rows }) {
                $summary.text(rows.length + ' phụ lục');
            }
        }, 'In phụ lục');

        async function load() {
            $summary.text('Đang tải phụ lục…');
            if (!await grid.load()) $summary.text('Không thể tải danh sách phụ lục.');
        }

        async function open(nextMode, id = null) {
            if (!permissions[nextMode === 'add' ? 'create' : nextMode] || opening || $modal.hasClass('show')) return;
            opening = true;
            try {
                const [record, options] = await Promise.all([
                    id === null ? {} : getData(api.appendices + '/' + id),
                    getData(api.options, params)
                ]);
                await appendixForm.bind(record, options, nextMode === 'view');
                editingId = id;
                mode = nextMode;
                $button.toggle(mode !== 'view').prop('disabled', true);
                $print.toggle(id !== null && !!$(selector).jqxGrid('getrowdatabyid', id)?.can_print);
                $modal.find('.modal-title').text(({ add: 'Thêm phụ lục', edit: 'Sửa phụ lục', view: 'Chi tiết phụ lục' })[mode]);
                $modal.modal('show');
            } catch (error) {
                opening = false;
                showApiError(error, 'Không thể tải phụ lục.');
            }
        }

        $modal.on('shown.bs.modal', () => {
            opening = false;
            $button.prop('disabled', mode === 'view');
        });
        $modal.on('hide.bs.modal', event => {
            if ($button.attr('aria-busy') === 'true') event.preventDefault();
        });
        $modal.on('hidden.bs.modal', () => appendixForm.reset());
        $('#addAppendixContract').on('click', () => open('add'));
        onGridAction(selector, (action, id) => {
            if (action === 'print' && permissions.print) print(id);
            if (action === 'delete' && permissions.delete) remove(api.appendices + '/' + id, 'phụ lục', load);
            if (action === 'view' || action === 'edit') open(action, id);
        });
        $(form).on('submit', async event => {
            event.preventDefault();
            if ($button.prop('disabled') || mode === 'view') return;
            const adding = mode === 'add';
            const payload = appendixForm.payload(adding);
            if (payload === null) return;
            const url = adding ? api.appendices : api.appendices + '/' + editingId;
            const saved = await save(url, adding, payload, $button, appendixForm.setErrors);
            if (saved) {
                $modal.modal('hide');
                await load();
            }
        });
        load();
    }
})();
