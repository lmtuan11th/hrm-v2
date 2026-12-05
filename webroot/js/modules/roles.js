/**
 * QUẢN LÝ VAI TRÒ
 * CakePHP 5.4 / Axios / jqxWidgets / JqxCommon
 */
let roleCurrentId = null;
let rolePermissionId = null;
let roleBusy = false;

const roleApi = {
    list: ROLE_API_URLS.list,
    detail: id => `${ROLE_API_URLS.detail}/${encodeURIComponent(id)}`,
    add: ROLE_API_URLS.add,
    edit: id => `${ROLE_API_URLS.edit}/${encodeURIComponent(id)}`,
    delete: id => `${ROLE_API_URLS.delete}/${encodeURIComponent(id)}`,
    permissions: id => `${ROLE_API_URLS.permissions}/${encodeURIComponent(id)}`,
    assign: id => `${ROLE_API_URLS.assign}/${encodeURIComponent(id)}`
};

const roleFields = {
    code: { selector: '#formRoleCode' },
    name: { selector: '#formRoleName' },
    description: { selector: '#formRoleDescription' },
    is_active: { selector: '#formRoleStatus', type: 'dropdown' }
};

$(function () {
    JqxCommon.initDropdown('#filterRoleStatus', [
        { name: 'Tất cả', id: '' },
        { name: 'Hoạt động', id: '1' },
        { name: 'Ngừng hoạt động', id: '0' }
    ], { selectedIndex: 0 });

    JqxCommon.initDropdown('#formRoleStatus', [
        { name: 'Hoạt động', id: '1' },
        { name: 'Ngừng hoạt động', id: '0' }
    ], { selectedIndex: 0 });

    initRolesGrid();
    initRoleEvents();
});

function getRoleFilters() {
    return {
        code: String($('#txtSearchRoleCode').val() || '').trim(),
        name: String($('#txtSearchRoleName').val() || '').trim(),
        is_active: JqxCommon.getDropdown('#filterRoleStatus') ?? ''
    };
}

function createRolesDataAdapter(filters = {}) {
    return new $.jqx.dataAdapter({
        datatype: 'json',
        url: roleApi.list,
        type: 'GET',
        data: filters,
        root: 'data',
        id: 'id',
        datafields: [
            { name: 'id', type: 'number' },
            { name: 'code', type: 'string' },
            { name: 'name', type: 'string' },
            { name: 'description', type: 'string' },
            { name: 'is_active', type: 'number' },
            { name: 'permission_count', type: 'number' },
            { name: 'created', type: 'string' },
            { name: 'modified', type: 'string' }
        ],
        loadError: function () {
            showError('Không thể tải danh sách vai trò.');
        }
    });
}

function initRolesGrid() {
    const columns = [
        {
            text: 'STT',
            width: 60,
            sortable: false,
            cellsalign: 'center',
            cellsrenderer: function (row) {
                const page = $('#gridRoles').jqxGrid('getpaginginformation');
                const offset = (page?.pagenum || 0) * (page?.pagesize || 20);
                return `<div class="text-center pt-2">${offset + row + 1}</div>`;
            }
        },
        { text: 'Mã vai trò', datafield: 'code', width: 145, cellsrenderer: GridCommon.textCell },
        { text: 'Tên vai trò', datafield: 'name', width: 190, cellsrenderer: GridCommon.textCell },
        { text: 'Mô tả', datafield: 'description', minwidth: 180, cellsrenderer: GridCommon.textCell },
        { text: 'Số quyền', datafield: 'permission_count', width: 90, cellsalign: 'center' },
        {
            text: 'Trạng thái',
            datafield: 'is_active',
            width: 125,
            cellsrenderer: function (row, column, value) {
                const label = Number(value) === 1 ? 'Hoạt động' : 'Ngừng hoạt động';
                return `<div class="text-center pt-2">${label}</div>`;
            }
        },
        { text: 'Ngày tạo', datafield: 'created', width: 160 }
    ];

    if (ROLE_PERMISSIONS.update || ROLE_PERMISSIONS.delete || ROLE_PERMISSIONS.permissions_view) {
        columns.push({
            text: 'Thao tác',
            datafield: 'id',
            width: 145,
            sortable: false,
            filterable: false,
            cellsrenderer: function (row, column, id) {
                const data = $('#gridRoles').jqxGrid('getrowdata', row);
                let html = '<div class="text-center pt-1">';

                if (ROLE_PERMISSIONS.permissions_view) {
                    html += `<button type="button" class="btn btn-info btn-sm btn-role-permissions" data-id="${Number(id)}" title="Phân quyền"><i class="feather icon-shield"></i></button> `;
                }

                if (ROLE_PERMISSIONS.update) {
                    html += `<button type="button" class="btn btn-primary btn-sm btn-role-edit" data-id="${Number(id)}" title="Sửa"><i class="feather icon-edit"></i></button> `;
                }

                if (ROLE_PERMISSIONS.delete && data?.code !== 'ADMIN') {
                    html += `<button type="button" class="btn btn-danger btn-sm btn-role-delete" data-id="${Number(id)}" title="Xóa"><i class="feather icon-trash-2"></i></button>`;
                }

                return html + '</div>';
            }
        });
    }

    $('#gridRoles').jqxGrid({
        theme: JqxCommon.theme,
        width: '100%',
        autoheight: true,
        source: createRolesDataAdapter(getRoleFilters()),
        pageable: true,
        pagesize: 20,
        pagesizeoptions: ['10', '20', '50', '100'],
        sortable: true,
        columnsresize: true,
        selectionmode: 'singlerow',
        columns: columns
    });
}

function searchRoles() {
    $('#gridRoles').jqxGrid({ source: createRolesDataAdapter(getRoleFilters()) });
}

function reloadRoles() {
    $('#gridRoles').jqxGrid('updatebounddata');
}

function clearRoleErrors() {
    $('#formRole .field-error').text('');
    $('#formRole .is-invalid').removeClass('is-invalid');
}

function clearRoleForm() {
    JqxCommon.resetForm(roleFields);
    JqxCommon.setDropdown('#formRoleStatus', '1');
    $('#formRoleCode').prop('readonly', false);
    clearRoleErrors();
}

function roleError(field, message) {
    const config = roleFields[field];
    $(`#formRole .field-error[data-field="${field}"]`).text(message);

    if (config && field !== 'is_active') {
        $(config.selector).addClass('is-invalid');
    }
}

function getRoleFormData() {
    const data = JqxCommon.getFormData(roleFields);
    data.code = String(data.code ?? '').trim().toUpperCase();
    data.name = String(data.name ?? '').trim();
    data.description = String(data.description ?? '').trim();
    data.is_active = data.is_active === null ? null : Number(data.is_active);
    return data;
}

function validateRoleForm(data) {
    clearRoleErrors();

    if (!/^[A-Z0-9_]{1,50}$/.test(data.code)) {
        roleError('code', 'Mã gồm chữ hoa, số hoặc dấu gạch dưới, tối đa 50 ký tự.');
        return false;
    }

    if (!data.name || data.name.length > 150) {
        roleError('name', 'Tên vai trò bắt buộc, tối đa 150 ký tự.');
        return false;
    }

    if (data.description.length > 500) {
        roleError('description', 'Mô tả tối đa 500 ký tự.');
        return false;
    }

    if (![0, 1].includes(data.is_active)) {
        roleError('is_active', 'Vui lòng chọn trạng thái.');
        return false;
    }

    return true;
}

function addRole() {
    if (roleBusy) {
        return;
    }

    roleCurrentId = null;
    clearRoleForm();
    $('#modalRoleTitle').text('Thêm vai trò');
    $('#modalRole').modal('show');
}

async function editRole(id) {
    if (roleBusy) {
        return;
    }

    roleBusy = true;

    try {
        const res = await axios.get(roleApi.detail(id));

        if (!res.data.success) {
            showError(res.data.message || 'Không thể tải vai trò.');
            return;
        }

        roleCurrentId = id;
        clearRoleForm();
        JqxCommon.setFormData(roleFields, res.data.data);
        $('#modalRoleTitle').text('Cập nhật vai trò');
        $('#modalRole').modal('show');
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể tải vai trò.');
    } finally {
        roleBusy = false;
    }
}

async function saveRole() {
    if (roleBusy) {
        return;
    }

    const data = getRoleFormData();

    if (!validateRoleForm(data)) {
        return;
    }

    roleBusy = true;
    const $button = $('#modalRole .btn-crud-save');
    $button.prop('disabled', true);

    try {
        const res = roleCurrentId === null
            ? await axios.post(roleApi.add, data)
            : await axios.put(roleApi.edit(roleCurrentId), data);

        if (!res.data.success) {
            showError(res.data.message || 'Không thể lưu vai trò.');
            return;
        }

        $('#modalRole').modal('hide');
        showSuccess(res.data.message || 'Lưu vai trò thành công.');
        reloadRoles();
    } catch (error) {
        const errors = error.response?.data?.errors || {};

        Object.entries(errors).forEach(([field, messages]) => {
            const message = typeof messages === 'string'
                ? messages
                : Object.values(messages || {}).join(', ');
            roleError(field, message);
        });

        showError(error.response?.data?.message || 'Không thể lưu vai trò.');
    } finally {
        roleBusy = false;
        $button.prop('disabled', false);
    }
}

async function deleteRole(id) {
    if (roleBusy) {
        return;
    }

    roleBusy = true;

    try {
        if (!await CrudCommon.confirmDelete('Bạn có chắc muốn xóa vai trò này?')) return;
        const res = await axios.delete(roleApi.delete(id));

        if (!res.data.success) {
            showError(res.data.message || 'Không thể xóa vai trò.');
            return;
        }

        showSuccess(res.data.message || 'Đã xóa vai trò.');
        reloadRoles();
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể xóa vai trò.');
    } finally {
        roleBusy = false;
    }
}

function escapeRoleHtml(value) {
    return $('<div>').text(String(value ?? '')).html();
}

async function openRolePermissions(id, name) {
    if (roleBusy) {
        return;
    }

    roleBusy = true;

    try {
        const res = await axios.get(roleApi.permissions(id));

        if (!res.data.success) {
            showError(res.data.message || 'Không thể tải quyền.');
            return;
        }

        const assigned = new Set((res.data.data.assigned || []).map(Number));
        const groups = {};

        (res.data.data.permissions || []).forEach(permission => {
            const moduleName = String(permission.module || 'Khác');
            if (!groups[moduleName]) {
                groups[moduleName] = [];
            }
            groups[moduleName].push(permission);
        });

        let html = '';

        Object.entries(groups).forEach(([moduleName, items]) => {
            const selectedCount = items.filter(item => {
                return assigned.has(Number(item.id));
            }).length;

            const totalCount = items.length;
            const allChecked = selectedCount === totalCount;
            const disabled = ROLE_PERMISSIONS.assign ? '' : 'disabled';

            html += `
                <div class="role-permission-group">
                    <div class="role-permission-heading">
                        <label class="role-module-label">
                            <input
                                type="checkbox"
                                class="role-module-all"
                                ${allChecked ? 'checked' : ''}
                                ${disabled}
                            >

                            <span class="role-module-name">
                                ${escapeRoleHtml(moduleName)}
                            </span>
                        </label>

                        <span class="role-permission-count">
                            <span class="role-selected-count">${selectedCount}</span>
                            / ${totalCount} quyền
                        </span>
                    </div>

                    <div class="role-permission-items">
            `;

            items.forEach(permission => {
                const checked = assigned.has(Number(permission.id)) ? 'checked' : '';

                html += `
                    <div class="role-permission-item-wrapper">
                        <label class="role-permission-label">
                            <input
                                type="checkbox"
                                class="role-permission-item"
                                value="${Number(permission.id)}"
                                ${checked}
                                ${disabled}
                            >

                            <span class="role-permission-info">
                                <span class="role-permission-name">
                                    ${escapeRoleHtml(permission.name)}
                                </span>

                                <small class="role-permission-code">
                                    ${escapeRoleHtml(permission.code)}
                                </small>
                            </span>
                        </label>
                    </div>
                `;
            });

            html += `
                    </div>
                </div>
            `;
        });

        rolePermissionId = id;
        $('#rolePermissionName').text(name);
        $('#rolePermissionGroups').html(html);
        $('#modalRolePermissions').modal('show');
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể tải quyền.');
    } finally {
        roleBusy = false;
    }
}

async function saveRolePermissions() {
    if (roleBusy || rolePermissionId === null || !ROLE_PERMISSIONS.assign) {
        return;
    }

    const permissionIds = $('#rolePermissionGroups .role-permission-item:checked')
        .map((index, element) => Number(element.value))
        .get();

    roleBusy = true;
    const $button = $('#btnSaveRolePermissions');
    $button.prop('disabled', true);

    try {
        const res = await axios.put(roleApi.assign(rolePermissionId), {
            permission_ids: permissionIds
        });

        if (!res.data.success) {
            showError(res.data.message || 'Không thể lưu phân quyền.');
            return;
        }

        $('#modalRolePermissions').modal('hide');
        showSuccess(res.data.message || 'Phân quyền thành công.');
        reloadRoles();
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể lưu phân quyền.');
    } finally {
        roleBusy = false;
        $button.prop('disabled', false);
    }
}

function initRoleEvents() {
    $('#btnSearchRole').on('click', searchRoles);
    $('#btnResetRole').on('click', function () {
        $('#txtSearchRoleCode, #txtSearchRoleName').val('');
        JqxCommon.setDropdown('#filterRoleStatus', '');
        searchRoles();
    });

    $('#txtSearchRoleCode, #txtSearchRoleName').on('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            searchRoles();
        }
    });

    $('#btnAddRole').on('click', addRole);
    $('#modalRole .btn-crud-save').on('click', saveRole);

    $('#gridRoles').on('click', '.btn-role-edit', function () {
        editRole(Number($(this).data('id')));
    });

    $('#gridRoles').on('click', '.btn-role-delete', function () {
        deleteRole(Number($(this).data('id')));
    });

    $('#gridRoles').on('click', '.btn-role-permissions', function () {
        const id = Number($(this).data('id'));
        const rows = $('#gridRoles').jqxGrid('getrows') || [];
        const row = rows.find(item => Number(item.id) === id);
        openRolePermissions(id, row?.name || '');
    });

    $('#btnSaveRolePermissions').on('click', saveRolePermissions);

    $('#rolePermissionGroups').on('change', '.role-module-all', function () {
        const $group = $(this).closest('.role-permission-group');

        $group.find('.role-permission-item')
            .prop('checked', this.checked);

        updateRolePermissionCount($group);
    });

    $('#rolePermissionGroups').on('change', '.role-permission-item', function () {
        const $group = $(this).closest('.role-permission-group');

        updateRolePermissionCount($group);
    });

    function updateRolePermissionCount($group) {
        const $items = $group.find('.role-permission-item');

        const total = $items.length;
        const selected = $items.filter(':checked').length;

        $group.find('.role-selected-count').text(selected);

        $group.find('.role-module-all')
            .prop('checked', total > 0 && selected === total)
            .prop('indeterminate', selected > 0 && selected < total);
    }

    $('#modalRole').on('hidden.bs.modal', function () {
        if (!roleBusy) {
            roleCurrentId = null;
            clearRoleForm();
        }
    });

    $('#modalRolePermissions').on('hidden.bs.modal', function () {
        rolePermissionId = null;
        $('#rolePermissionGroups').empty();
    });
}
