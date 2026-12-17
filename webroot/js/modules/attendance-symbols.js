(() => {
    'use strict';

    const page = '#pageAttendanceSymbols';
    const searchForm = '#formSearchAttendanceSymbols';
    const form = '#formAttendanceSymbol';
    const modal = '#modalAttendanceSymbol';
    const gridSelector = '#gridAttendanceSymbols';
    const saveButton = modal + ' .btn-crud-save';
    const pendingDeletes = new Set();
    const titles = {
        add: 'Thêm ký hiệu công',
        edit: 'Cập nhật ký hiệu công',
        view: 'Chi tiết ký hiệu công',
        next: 'Tạo phiên bản mới'
    };

    const states = { current: 'Hiện hành', future: 'Chờ hiệu lực', expired: 'Hết hiệu lực' };
    let revision;
    let api;
    let permissions;
    let grid;
    let ui;
    let mode = 'view';
    let editingId = null;
    let originalEditData;
    let appliedFilters = {};
    let detailVersion = 0;
    let searchVersion = 0;

    $(function () {
        const config = JSON.parse($('#attendanceSymbolsConfig').text());
        api = config.api;
        permissions = config.permissions;

        permissions.next = permissions.create && permissions.edit;
        JqxCommon.initDropdown('#filterSymbolStatus', Object.entries(states).map(([id, name]) => ({ id, name })),
            { placeHolder: 'Tất cả trạng thái' });
        $(page).find('[data-control="jqx-date"]').each(function () {
            const $picker = $(this);
            JqxCommon.initDate($picker);
            $picker.find('input').attr('aria-labelledby', $picker.attr('aria-labelledby'));
        });
        initGrid();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        search();
    });

    function initGrid() {
        const fields = [
            ['rule_key', 'Mã nghiệp vụ', 165], ['code', 'Ký hiệu', 95], ['label', 'Diễn giải', 245],
            ['category', 'Nhóm ký hiệu', 165], ['work_days', 'Công', 100], ['leave_days', 'Phép', 100],
            ['holiday_days', 'Nghỉ lễ', 100], ['holiday_work_days', 'Làm lễ', 100], ['sort_order', 'Thứ tự', 85],
            ['date_effective', 'Ngày hiệu lực', 125, CrudUI.dateCell],
            ['date_expiry', 'Ngày hết hiệu lực', 150, CrudUI.dateCell],
            ['status', 'Trạng thái', 130, (r, c, v) => GridCommon.textCell(r, c, states[v])],
            ['supported', 'Quy tắc tự động', 185, (r, c, v) => GridCommon.textCell(r, c, v ? 'Có quy tắc' : 'Chỉ là danh mục')]
        ];
        const columns = [
            {
                text: 'Thao tác', datafield: 'actions', width: 162, pinned: true,
                sortable: false, filterable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    if (!record?.id) return '';
                    const future = record.status === 'future';
                    const buttons = CrudUI.actionButtons(record.id, {
                        view: permissions.view, edit: permissions.edit && future, delete: permissions.delete && future
                    });
                    if (!permissions.next || record.date_expiry) return buttons;
                    const next = $('<button>', {
                        type: 'button', class: 'crud-icon-btn crud-icon-edit', title: titles.next,
                        'aria-label': titles.next, 'data-crud-action': 'next', 'data-id': record.id
                    }).append($('<i>', { class: 'feather icon-copy', 'aria-hidden': true }));
                    return $(buttons).append(next).prop('outerHTML');
                }
            },
            GridCommon.numberColumn(54),
            ...fields.map(([datafield, text, width, cellsrenderer = GridCommon.textCell]) =>
                ({ datafield, text, width, cellsrenderer }))
        ];
        const datafields = [
            { name: 'id', type: 'number' }, { name: 'revision', type: 'string' },
            ...fields.map(([name]) => ({ name, type: name === 'supported' ? 'bool' : 'string' }))
        ];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields,
            options: {
                rowsheight: 48,
                columnsheight: 42,
                pagerheight: 48,
                pagesize: 20,
                pagesizeoptions: ['10', '20', '50', '100'],
                altrows: false,
                selectionmode: 'singlerow',
                enabletooltips: false,
                localization: {
                    pagerrangestring: ' của ',
                    pagershowrowsstring: 'Số dòng:',
                    emptydatastring: 'Không có ký hiệu công phù hợp.',
                    loadtext: 'Đang tải dữ liệu...'
                }
            },
            layout: { minHeight: 320, bottomSpacing: 28 },
            errorMessage: 'Không thể tải danh sách ký hiệu công.'
        });
    }

    function search() {
        appliedFilters = FormSearch.getData(searchForm);
        return loadList();
    }

    async function loadList(keepPage = false) {
        const $grid = $(gridSelector);
        const pageNumber = keepPage ? $grid.jqxGrid('getpaginginformation').pagenum : 0;
        const version = ++searchVersion;
        ui.loading();
        const loaded = await grid.load(appliedFilters, !keepPage);
        if (version !== searchVersion) return;

        if (loaded) {
            if (keepPage) {
                const { pagescount } = $grid.jqxGrid('getpaginginformation');
                const lastPage = Math.max(0, pagescount - 1);
                $grid.jqxGrid('gotopage', Math.min(pageNumber, lastPage));
            }
            ui.summary($grid.jqxGrid('getrows').length);
        } else {
            ui.failed();
        }
        grid.refreshLayout();
    }

    function setFieldErrors(errors = {}) {
        $(form).find('[data-symbol-error]').each(function () {
            const entry = errors?.[this.dataset.symbolError];
            const message = typeof entry === 'string' ? entry : Object.values(entry ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            $(this).siblings('input, textarea').attr('aria-invalid', message ? 'true' : null);
        });
    }

    function setMode(nextMode) {
        mode = nextMode;
        const readOnly = mode === 'view';
        $(form).find('input[name], textarea').prop('disabled', readOnly);
        $('#symbol_rule_key').prop('disabled', mode !== 'add');
        $(form).find('[data-control="jqx-date"]').jqxDateTimeInput({ disabled: readOnly });
        $(saveButton).toggle(!readOnly);
        $(modal).find('.modal-title').text(titles[mode]);
        setFieldErrors();
    }

    function openAdd() {
        if (!permissions.create || $(saveButton).prop('disabled')) return;

        detailVersion++;
        editingId = null;
        setMode('add');
        FormCommon.clear(form);
        FormCommon.setData(form, { work_days: '0', leave_days: '0', holiday_days: '0', holiday_work_days: '0', sort_order: '0' });
        $('#symbolSupport').text('Mã nghiệp vụ mới chỉ dùng làm danh mục cho đến khi có quy tắc tự động.').prop('hidden', false);
        $(modal).modal('show');
    }

    async function openDetail(id, nextMode) {
        if (!permissions.view || !permissions[nextMode] || $(saveButton).prop('disabled')) return;

        const version = ++detailVersion;
        try {
            const { data: response } = await axios.get(api.view + '/' + id);
            if (version !== detailVersion) return;
            if (!response?.success) {
                showError(response?.message || 'Không thể tải thông tin ký hiệu công.');
                return;
            }

            editingId = id;
            const item = response.data;
            revision = item.revision;
            $('#symbolSupport').text('Chỉ là danh mục cấu hình, chưa có quy tắc tự động xác định.').prop('hidden', item.supported);
            setMode(nextMode);
            FormCommon.clear(form);
            FormCommon.setData(form, mode === 'next' ? { ...item, date_effective: null, date_expiry: null } : item);
            if (nextMode === 'edit') {
                originalEditData = FormCommon.getData(form);
            }
            $(modal).modal('show');
        } catch (error) {
            if (version === detailVersion) {
                showError(error.response?.data?.message || 'Không thể tải thông tin ký hiệu công.');
            }
        }
    }

    async function save() {
        const isAdd = mode === 'add';
        if (mode === 'view' || !permissions[isAdd ? 'create' : mode]) return;

        const data = FormCommon.getData(form);
        if (!data.date_effective) return showWarning('Vui lòng chọn ngày hiệu lực.');
        if (!isAdd) delete data.rule_key;
        const payload = mode !== 'edit' ? data : Object.fromEntries(
            Object.entries(data).filter(([field, value]) => value !== originalEditData[field])
        );
        if (Object.keys(payload).length === 0) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        const id = editingId;
        const saved = await CrudCommon.withButton(saveButton, async () => {
            if (mode === 'next' && !await CrudCommon.confirmAction(
                'Phiên bản trước sẽ kết thúc một ngày trước ngày hiệu lực mới. Bạn muốn tiếp tục?',
                { title: titles.next, confirmButtonText: 'Tạo phiên bản' }
            )) return false;
            if (!isAdd) payload.revision = revision;
            const $button = $(saveButton);
            const originalLabel = $button.html();
            $(form).attr('aria-busy', 'true');
            $button.text('Đang lưu…');
            setFieldErrors();
            try {
                const { data: response } = isAdd
                    ? await axios.post(api.add, payload)
                    : mode === 'next'
                        ? await axios.post(api.next + '/' + id, payload)
                        : await axios.put(api.edit + '/' + id, payload);
                if (!response?.success) {
                    setFieldErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu ký hiệu công.');
                    return false;
                }

                showSuccess(response.message || 'Lưu ký hiệu công thành công.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setFieldErrors(response?.errors);
                showError(response?.message || 'Không thể lưu ký hiệu công.');
                return false;
            } finally {
                $button.html(originalLabel);
                $(form).removeAttr('aria-busy');
            }
        });

        if (saved) {
            if (!$('#symbolCategories option').toArray().some(o => o.value === data.category)) {
                $('#symbolCategories').append(new Option(data.category, data.category));
            }
            $(modal).modal('hide');
            await loadList(true);
        }
    }

    async function remove(id, expected) {
        if (!permissions.delete || pendingDeletes.has(id)) return;

        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa ký hiệu công này?')) return;
            const { data: response } = await axios.delete(api.delete + '/' + id, { data: { revision: expected } });
            if (!response?.success) {
                showError(response?.message || 'Không thể xóa ký hiệu công.');
                return;
            }

            showSuccess(response.message || 'Đã xóa ký hiệu công.');
            await loadList(true);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xóa ký hiệu công.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        FormSearch.bind(searchForm, search);
        $(page).on('click.attendanceSymbols', '[data-crud-action="add"]', openAdd);
        $(form).on('submit.attendanceSymbols', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('shown.bs.modal', () => {
            if (mode !== 'view') $('#symbol_code').trigger('focus');
        });
        $(modal).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
            } else {
                detailVersion++;
            }
        });
        $(gridSelector).on('click.attendanceSymbols', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;

            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id, $(gridSelector).jqxGrid('getrowdatabyid', id)?.revision);
            if (['view', 'edit', 'next'].includes(action)) openDetail(id, action);
        });
    }
})();
