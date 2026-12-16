const AttendanceInputs = (() => {
    'use strict';

    const employeeColumns = [
        ['employee_code', 'Mã NV', 110], ['employee_name', 'Nhân viên', 180],
        ['org_structure_name', 'Đơn vị hiện tại', 170]
    ];

    function report(error) {
        showError(error.response?.data?.message || error.message || 'Không thể xử lý bản ghi.');
    }

    async function request(promise) {
        const { data } = await promise;
        if (!data?.success) throw new Error(data?.message || 'Không thể xử lý bản ghi.');
        return data;
    }

    function init(columns, setup) {
        const config = JSON.parse($('#attendanceInputConfig').text());
        const { module, api, context, permissions, people, periods, labels } = config;
        const page = $('#page' + module);
        const search = '#formSearch' + module;
        const form = '#form' + module;
        const selector = '#grid' + module;
        const modal = $('#modal' + module);
        const submit = modal.find('.btn-crud-save');
        const controls = AttendanceConfigurationFields;
        const checks = $(form).find('[data-control="jqx-checkbox"]');
        const lookups = new Map();
        const pending = new Set();
        let mode;
        let editing;
        let opening = false;
        let original;
        let criteria = {};
        let pageNumber = 1;
        let version = 0;
        let catalogs;
        const plugin = setup?.({ api, form, labels, request, report }) ?? {};

        controls.init(search);
        controls.init(form);
        checks.each(function () {
            JqxCommon.initCheckbox(this, { hasThreeStates: true, checked: null });
            $(this).on('change', () => {
                const value = $(this).jqxCheckBox('checked');
                $(this).siblings('[data-check-label]').text(value == null ? 'Chưa xác định' : value ? 'Có' : 'Không');
            });
        });
        const tree = '#attendanceUnit';
        if ($(tree).length) {
            TreeDropdownSingle.init(tree, {
                treeSelector: tree + '-tree', searchSelector: tree + '-search', clearSelector: tree + '-clear',
                statusSelector: tree + '-status', expandSelector: tree + '-expand', collapseSelector: tree + '-collapse',
                treeHeight: 210, placeholder: '-- Chọn đơn vị --'
            });
            $(tree).on('treechange', () => $(tree).trigger('change'));
        }
        $(form).find('[data-employee-lookup]').each(function () {
            const field = this.querySelector('[data-field]').dataset.field;
            lookups.set(field, EmployeeLookup.init(this, api.lookup, context));
        });
        const employee = $(search).find('[data-employee-lookup]');
        const lookup = employee.length ? EmployeeLookup.init(employee, api.lookup, context) : null;
        $(search)[0].addEventListener('reset', event => {
            event.stopImmediatePropagation();
            lookup?.resetSearch();
        }, true);

        function options() {
            catalogs ??= request(axios.get(api.getOptions)).then(({ data }) => {
                if (data.org_structures) TreeDropdownSingle.setData(tree, data.org_structures);
                controls.options(search, data);
                return data;
            }).catch(error => {
                catalogs = null;
                throw error;
            });
            return catalogs;
        }

        function display(field, value) {
            const choices = field === 'period' ? periods : labels[field];
            if (choices && Object.hasOwn(choices, value)) return choices[value];
            if (field === 'status' && !value) return 'Chưa duyệt';
            return value ?? '';
        }

        function render(row, field, value) {
            const date = /^(\d{4})-(\d{2})-(\d{2})( .*)?$/.exec(String(value));
            if (date && (field.startsWith('date_') || field === 'holiday_date')) {
                const time = field === 'holiday_date' && date[4] === ' 00:00:00' ? '' : date[4] || '';
                return GridCommon.textCell(row, field, date[3] + '/' + date[2] + '/' + date[1] + time);
            }
            return GridCommon.textCell(row, field, display(field, value));
        }

        columns = [...columns, ['period', 'Hiệu lực hôm nay', 154], ['description', 'Ghi chú', 180]];
        const grid = GridCommon.create(selector, {
            url: api.getList,
            columns: [{
                text: 'Thao tác', datafield: 'actions', width: permissions.approve ? 168 : 132, pinned: true,
                sortable: false,
                cellsrenderer(row) {
                    const record = $(selector).jqxGrid('getrowdata', row);
                    const access = plugin.access?.(record, permissions) ?? permissions;
                    const buttons = CrudUI.actionButtons(record?.id, access);
                    if (!buttons || !access.approve) return buttons;
                    return buttons.replace('</div>', '<button type="button" class="crud-icon-btn" title="Duyệt" ' +
                        'aria-label="Duyệt" data-crud-action="approve" data-id="' + Number(record.id) +
                        '"><i class="feather icon-check" aria-hidden="true"></i></button></div>');
                }
            }, GridCommon.numberColumn(), ...columns.map(([datafield, text, minwidth]) => ({
                datafield, text, minwidth, cellsrenderer: render
            }))],
            datafields: [{ name: 'id', type: 'number' }, ...columns.map(([name]) => ({ name, type: 'string' }))],
            options: { pageable: false, sortable: false, rowsheight: 44 },
            layout: { minHeight: 300, bottomSpacing: 90 },
            onLoaded({ meta }) {
                pageNumber = meta.page;
                const last = Math.max(1, Math.ceil(meta.total / meta.page_size));
                page.find('[data-page-number]').text('Trang ' + pageNumber + '/' + last);
                page.find('[data-page-step="-1"]').prop('disabled', pageNumber <= 1);
                page.find('[data-page-step="1"]').prop('disabled', pageNumber >= last);
                ui.summary(meta.total);
            }
        });
        FormSearch.bind(search, () => {
            criteria = FormSearch.getData(search);
            load(1);
        });
        const ui = CrudUI.bind(page, search, () => grid.refreshLayout());
        async function load(number) {
            const current = ++version;
            ui.loading();
            const loaded = await grid.load({ ...criteria, page: number, page_size: page.find('[data-page-size]').val() }, false);
            if (current !== version) return;
            if (!loaded) ui.failed();
            grid.refreshLayout();
        }

        function values() {
            const data = FormCommon.getData(form);
            // FormCommon maps a two-state checkbox to 0/1. Preserve the third legacy state.
            checks.each(function () {
                if ($(this).jqxCheckBox('checked') == null) data[this.dataset.field] = null;
            });
            return data;
        }

        async function open(action, id = null) {
            if (!permissions[action === 'add' ? 'create' : action] || opening || modal.hasClass('show')) return;
            opening = true;
            page.attr('aria-busy', 'true');
            try {
                const data = await options();
                const record = id === null ? {} : (await request(axios.get(api.view + '/' + id))).data;
                const disabled = action === 'view';
                mode = action;
                editing = id;
                const sources = await plugin.prepare?.(record, disabled);
                for (const [field, item] of lookups) {
                    const key = people[field];
                    item.bind({
                        [field]: record[field], employee_code: record[key + '_code'], employee_name: record[key + '_name']
                    });
                    item.setDisabled(disabled);
                }
                controls.bind(form, { ...data, ...sources }, record, disabled);
                checks.each(function () {
                    const value = record[this.dataset.field];
                    $(this).jqxCheckBox({ disabled, checked: value == null ? null : Boolean(Number(value)) }).trigger('change');
                });
                $(form).find('[data-stored]').each(function () {
                    this.value = display(this.dataset.stored, record[this.dataset.stored]);
                });
                plugin.bound?.();
                original = values();
                controls.errors(form);
                submit.toggle(!disabled).prop('disabled', true);
                modal.find('.modal-title').text(({ add: 'Thêm', edit: 'Sửa', view: 'Chi tiết' })[action] + ' ' + page.data('entity-label'));
                modal.modal('show');
            } catch (error) {
                opening = false;
                report(error);
            } finally {
                page.removeAttr('aria-busy');
            }
        }

        async function save() {
            const adding = mode === 'add';
            if (mode === 'view' || submit.prop('disabled') || !permissions[adding ? 'create' : 'edit']) return;
            const data = Object.fromEntries(Object.entries(values()).filter(([key, value]) =>
                adding ? value != null && value !== '' : value !== original[key]));
            if (!adding && !Object.keys(data).length) return showWarning('Không có thay đổi cần lưu.');
            controls.errors(form);
            const saved = await CrudCommon.withButton(submit, async () => {
                const caption = submit.html();
                submit.attr('aria-busy', 'true').text('Đang lưu…');
                try {
                    const result = await request(adding ? axios.post(api.add, data) : axios.put(api.edit + '/' + editing, data));
                    showSuccess(result.message || 'Đã lưu bản ghi.');
                    return true;
                } catch (error) {
                    controls.errors(form, error.response?.data?.errors);
                    report(error);
                    return false;
                } finally {
                    submit.removeAttr('aria-busy').html(caption);
                }
            });
            if (saved) {
                modal.modal('hide');
                await load(adding ? 1 : pageNumber);
            }
        }

        async function apply(action, id) {
            if (!permissions[action] || pending.has(id)) return;
            pending.add(id);
            try {
                const approve = action === 'approve';
                if (!await (approve ? CrudCommon.confirmAction('Duyệt chuyến công tác này để dùng khi phân tích công?')
                    : CrudCommon.confirmDelete())) return;
                const result = await request(approve ? axios.post(api.approve + '/' + id, {}) : axios.delete(api.delete + '/' + id));
                showSuccess(result.message);
                await load(pageNumber);
            } catch (error) {
                report(error);
            } finally {
                pending.delete(id);
            }
        }

        page.on('click', '[data-page-step]', function () { load(pageNumber + Number(this.dataset.pageStep)); });
        page.on('change', '[data-page-size]', () => load(1));
        page.on('click', '[data-crud-action="add"]', () => open('add'));
        $(selector).on('click', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;
            const action = this.dataset.crudAction;
            if (action === 'delete' || action === 'approve') apply(action, id);
            else open(action, id);
        });
        modal.on('shown.bs.modal', () => {
            opening = false;
            submit.prop('disabled', mode === 'view');
            modal.find('.modal-body').scrollTop(0);
        }).on('hide.bs.modal', event => {
            if (submit.attr('aria-busy')) event.preventDefault();
        });
        $(form).on('submit', event => {
            event.preventDefault();
            save();
        });
        options().catch(report);
        load(1);
    }

    return { init, employeeColumns };
})();
