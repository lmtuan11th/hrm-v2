(() => {
    'use strict';

    const page = '#pageDemoCategories';
    const searchForm = '#formSearchDemoCategories';
    const form = '#formDemoCategory';
    const modal = '#modalDemoCategory';
    const gridSelector = '#gridDemoCategories';
    const saveButton = `${modal} .btn-crud-save`;
    const pendingDeletes = new Set();
    let api;
    let permissions;
    let grid;
    let ui;
    let editingId = null;
    let originalEditData;
    let mode = 'view';
    let detailVersion = 0;
    let searchVersion = 0;

    $(function () {
        const config = JSON.parse($('#demoCategoriesConfig').text());
        api = config.api;
        permissions = config.permissions;
        initGrid();
        bindEvents();
        ui = CrudUI.bind(page, searchForm, () => grid.refreshLayout());
        search();
    });

    function initGrid() {
        const columns = [
            GridCommon.numberColumn(54),
            { text: 'Mã danh mục', datafield: 'code', width: 125, cellsrenderer: GridCommon.textCell },
            { text: 'Tên danh mục', datafield: 'name', width: 240, cellsrenderer: GridCommon.textCell },
            { text: 'Mô tả', datafield: 'description', width: 270, cellsrenderer: GridCommon.textCell },
            { text: 'Thứ tự', datafield: 'order_no', width: 80, cellsrenderer: GridCommon.textCell },
            {
                text: 'Trạng thái',
                datafield: 'is_active',
                width: 145,
                cellsrenderer(row, column, value) {
                    const label = Number(value) === 1 ? 'Hoạt động' : 'Ngừng sử dụng';
                    return GridCommon.textCell(row, column, label);
                }
            },
            { text: 'Ngày tạo', datafield: 'created', width: 115, cellsrenderer: CrudUI.dateCell },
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
            { name: 'name', type: 'string' },
            { name: 'description', type: 'string' },
            { name: 'order_no', type: 'number' },
            { name: 'is_active', type: 'number' },
            { name: 'created', type: 'string' }
        ];
        grid = GridCommon.create(gridSelector, {
            url: api.list,
            columns,
            datafields,
            options: {
                rowsheight: 48,
                columnsheight: 42,
                pagerheight: 48,
                pagesize: 10,
                pagesizeoptions: ['10', '20', '50', '100'],
                altrows: false,
                selectionmode: 'singlerow',
                enabletooltips: false,
                localization: {
                    pagerrangestring: ' của ',
                    pagershowrowsstring: 'Số dòng:',
                    emptydatastring: 'Không có danh mục mẫu phù hợp.',
                    loadtext: 'Đang tải dữ liệu...'
                }
            },
            layout: { minHeight: 320, bottomSpacing: 28 },
            errorMessage: 'Không thể tải danh sách danh mục mẫu.'
        });
    }

    async function search() {
        const version = ++searchVersion;
        ui.loading();
        const loaded = await grid.load(FormSearch.getData(searchForm));
        if (version !== searchVersion) return;

        if (loaded) {
            ui.summary($(gridSelector).jqxGrid('getrows').length);
        } else {
            ui.failed();
        }
        grid.refreshLayout();
    }

    function setMode(nextMode) {
        mode = nextMode;
        const readOnly = mode === 'view';
        $(form).find('input, textarea, select').prop('disabled', readOnly);
        $(saveButton).toggle(!readOnly);
        const titles = {
            add: 'Thêm mục mới',
            edit: 'Cập nhật mục',
            view: 'Chi tiết danh mục mẫu'
        };
        $(`${modal} .modal-title`).text(titles[mode]);
    }

    function openAdd() {
        if (!permissions.create || $(saveButton).prop('disabled')) return;

        detailVersion++;
        editingId = null;
        setMode('add');
        FormCommon.clear(form);
        FormCommon.setData(form, { order_no: 0, is_active: 1 });
        $(modal).modal('show');
    }

    async function openDetail(id, nextMode) {
        if (!permissions.view || !permissions[nextMode] || $(saveButton).prop('disabled')) return;

        const version = ++detailVersion;
        try {
            const { data: response } = await axios.get(`${api.view}/${id}`);
            if (version !== detailVersion) return;
            if (!response?.success) {
                showError(response?.message || 'Không thể tải thông tin danh mục mẫu.');
                return;
            }

            editingId = id;
            setMode(nextMode);
            FormCommon.clear(form);
            FormCommon.setData(form, response.data);
            if (nextMode === 'edit') originalEditData = FormCommon.getData(form);
            $(modal).modal('show');
        } catch (error) {
            if (version === detailVersion) {
                showError(error.response?.data?.message || 'Không thể tải thông tin danh mục mẫu.');
            }
        }
    }

    async function save() {
        const isAdd = mode === 'add';
        if (mode === 'view' || !permissions[isAdd ? 'create' : 'edit']) return;

        const data = FormCommon.getData(form);
        if (!data.code || !data.name) {
            showWarning('Vui lòng nhập mã và tên danh mục mẫu.');
            return;
        }
        const payload = isAdd ? data : Object.fromEntries(
            Object.entries(data).filter(([field, value]) => value !== originalEditData[field])
        );
        if (Object.keys(payload).length === 0) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }

        const id = editingId;
        const saved = await CrudCommon.withButton(saveButton, async () => {
            try {
                const { data: response } = isAdd
                    ? await axios.post(api.add, payload)
                    : await axios.put(`${api.edit}/${id}`, payload);
                if (!response?.success) {
                    showError(response?.message || 'Không thể lưu danh mục mẫu.');
                    return false;
                }

                showSuccess(response.message || 'Lưu thành công.');
                return true;
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể lưu danh mục mẫu.');
                return false;
            }
        });

        if (saved) {
            $(modal).modal('hide');
            await search();
        }
    }

    async function remove(id) {
        if (!permissions.delete || pendingDeletes.has(id)) return;

        pendingDeletes.add(id);
        try {
            if (!await CrudCommon.confirmDelete('Bạn có muốn xóa mềm danh mục mẫu này?')) return;
            const { data: response } = await axios.delete(`${api.delete}/${id}`);
            if (!response?.success) {
                showError(response?.message || 'Không thể xóa danh mục mẫu.');
                return;
            }

            showSuccess(response.message || 'Đã xóa danh mục mẫu.');
            await search();
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể xóa danh mục mẫu.');
        } finally {
            pendingDeletes.delete(id);
        }
    }

    function bindEvents() {
        FormSearch.bind(searchForm, search);
        $(page).on('click.demoCategories', '[data-crud-action="add"]', openAdd);
        $(form).on('submit.demoCategories', event => {
            event.preventDefault();
            save();
        });
        $(modal).on('hide.bs.modal', event => {
            if ($(saveButton).prop('disabled')) {
                event.preventDefault();
            } else {
                detailVersion++;
            }
        });
        $(gridSelector).on('click.demoCategories', '[data-crud-action][data-id]', function (event) {
            event.stopPropagation();
            const id = Number($(this).attr('data-id'));
            const action = $(this).attr('data-crud-action');
            if (!Number.isSafeInteger(id) || id <= 0) return;
            if (action === 'delete') remove(id);
            if (action === 'view' || action === 'edit') openDetail(id, action);
        });
    }
})();
