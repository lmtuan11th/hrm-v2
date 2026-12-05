(() => {
    'use strict';

    const page = '#pageEducations';
    const searchForm = '#formSearchEducations';
    const form = '#formEducation';
    const modal = '#modalEducation';
    const gridSelector = '#gridEducations';
    const saveButton = modal + ' .btn-crud-save';
    const pendingDeletes = new Set();
    const optionNames = new Map();
    const titles = {
        add: 'Thêm trình độ học vấn',
        edit: 'Cập nhật trình độ học vấn',
        view: 'Chi tiết trình độ học vấn'
    };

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

    $(async function () {
        const config = JSON.parse($('#educationsConfig').text());
        api = config.api;
        permissions = config.permissions;

        initGrid();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        await loadOptions();
        search();
    });

    async function loadOptions() {
        try {
            const { data: response } = await axios.get(api.options);
            if (!response?.success || !Array.isArray(response.data)) {
                showError(response?.message || 'Không thể tải danh mục liên kết.');
                return;
            }

            const $selects = $('#Education-graduation_id, #Education-filter-graduation_id');
            for (const option of response.data) {
                const id = Number(option.id);
                if (!Number.isSafeInteger(id) || id <= 0) continue;

                const label = option.name ?? String(id);
                optionNames.set(id, label);
                $selects.each(function () {
                    $(this).append($('<option>').val(String(id)).text(label));
                });
            }
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể tải danh mục liên kết.');
        }
    }

    function initGrid() {
        const columns = [
            GridCommon.numberColumn(54),
            { text: 'Mã', datafield: 'code', width: 120, cellsrenderer: GridCommon.textCell },
            { text: 'Tên trình độ học vấn', datafield: 'education_name', minwidth: 190, cellsrenderer: GridCommon.textCell },
            { text: 'Trình độ tốt nghiệp', datafield: 'graduation_id', width: 180,
                cellsrenderer: (row, column, value) => GridCommon.textCell(row, column, optionNames.get(value) ?? value) },
            { text: 'Thứ tự', datafield: 'order_no', width: 155, cellsrenderer: GridCommon.textCell },
            { text: 'Ghi chú', datafield: 'description', minwidth: 180, cellsrenderer: GridCommon.textCell },
            {
                text: 'Thao tác',
                datafield: 'actions',
                width: 132,
                sortable: false,
                filterable: false,
                cellsrenderer(row) {
                    const record = $(gridSelector).jqxGrid('getrowdata', row);
                    return CrudUI.actionButtons(record?.id, permissions);
                }
            }
        ];
        const datafields = [
            { name: 'id', type: 'number' },
            { name: 'code', type: 'string' },
            { name: 'order_no', type: 'number' },
            { name: 'education_name', type: 'string' },
            { name: 'graduation_id', type: 'number' },
            { name: 'description', type: 'string' }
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
                    emptydatastring: 'Không có trình độ học vấn phù hợp.',
                    loadtext: 'Đang tải dữ liệu...'
                }
            },
            layout: { minHeight: 320, bottomSpacing: 28 },
            errorMessage: 'Không thể tải danh sách trình độ học vấn.'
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
        $(form).find('[data-field-error]').each(function () {
            const entry = errors?.[this.dataset.fieldError];
            const message = typeof entry === 'string' ? entry : Object.values(entry ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            $(this).siblings('input, textarea').attr('aria-invalid', message ? 'true' : null);
        });
    }

    function setMode(nextMode) {
        mode = nextMode;
        const readOnly = mode === 'view';
        $(form).find('input, textarea').prop('disabled', readOnly);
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
        $('#Education-graduation_id option[data-legacy-option]').remove();
        $(modal).modal('show');
    }

    async function openDetail(id, nextMode) {
        if (!permissions.view || !permissions[nextMode] || $(saveButton).prop('disabled')) return;

        const version = ++detailVersion;
        try {
            const { data: response } = await axios.get(api.view + '/' + id);
            if (version !== detailVersion) return;
            if (!response?.success) {
                showError(response?.message || 'Không thể tải thông tin trình độ học vấn.');
                return;
            }

            editingId = id;
            setMode(nextMode);
            FormCommon.clear(form);
            const $select = $('#Education-graduation_id');
            $select.find('option[data-legacy-option]').remove();
            const previousId = response.data.graduation_id;
            if (previousId != null && !optionNames.has(Number(previousId))) {
                $select.append($('<option>').val(String(previousId)).text(String(previousId) + ' (liên kết cũ)')
                    .attr('data-legacy-option', 'true'));
            }
            FormCommon.setData(form, response.data);
            if (nextMode === 'edit') {
                originalEditData = FormCommon.getData(form);
            }
            $(modal).modal('show');
        } catch (error) {
            if (version === detailVersion) {
                showError(error.response?.data?.message || 'Không thể tải thông tin trình độ học vấn.');
            }
        }
    }

    async function save() {
        const isAdd = mode === 'add';
        if (mode === 'view' || !permissions[isAdd ? 'create' : 'edit']) return;

        const data = FormCommon.getData(form);
        const payload = isAdd ? data : Object.fromEntries(
            Object.entries(data).filter(([field, value]) => value !== originalEditData[field])
        );
        if (Object.keys(payload).length === 0) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        const id = editingId;
        const saved = await CrudCommon.withButton(saveButton, async () => {
            const $button = $(saveButton);
            const originalLabel = $button.html();
            $(form).attr('aria-busy', 'true');
            $button.text('Đang lưu…');
            setFieldErrors();
            try {
                const { data: response } = isAdd
                    ? await axios.post(api.add, payload)
                    : await axios.put(api.edit + '/' + id, payload);
                if (!response?.success) {
                    setFieldErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu trình độ học vấn.');
                    return false;
                }

                showSuccess(response.message || 'Lưu trình độ học vấn thành công.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setFieldErrors(response?.errors);
                showError(response?.message || 'Không thể lưu trình độ học vấn.');
                return false;
            } finally {
                $button.html(originalLabel);
                $(form).removeAttr('aria-busy');
            }
        });

        if (saved) {
            $(modal).modal('hide');
            await loadList(true);
        }
    }

    async function remove(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;

        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa trình độ học vấn này?')) return;
            const { data: response } = await axios.delete(api.delete + '/' + id);
            if (!response?.success) {
                showError(response?.message || 'Không thể xóa trình độ học vấn.');
                return;
            }

            showSuccess(response.message || 'Đã xóa trình độ học vấn.');
            await loadList(true);
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xóa trình độ học vấn.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        FormSearch.bind(searchForm, search);
        $(page).on('click.educations', '[data-crud-action="add"]', openAdd);
        $(form).on('submit.educations', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('shown.bs.modal', () => {
            if (mode !== 'view') $('#Education-code').trigger('focus');
        });
        $(modal).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
            } else {
                detailVersion++;
            }
        });
        $(gridSelector).on('click.educations', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number(this.dataset.id);
            if (!Number.isSafeInteger(id) || id <= 0) return;

            const action = this.dataset.crudAction;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openDetail(id, action);
        });
    }
})();
