/**
 * Phân quyền theo vai trò - CakePHP 5.4 / Axios / jQuery / Pcoded
 */

let permissionMode = 'role';
let permissionUserRoleAssigned = new Set();
let permissionUserOverrides = new Map();
let permissionRoleId = null;
let permissionRoleCode = '';
let permissionBusy = false;
let permissionData = [];
let permissionAssigned = new Set();

const permissionApi = {
    roles: PERMISSION_API_URLS.roles,
    detail: id => `${PERMISSION_API_URLS.detail}/${encodeURIComponent(id)}`,
    save: id => `${PERMISSION_API_URLS.save}/${encodeURIComponent(id)}`,
    users: PERMISSION_API_URLS.users,
    userDetail: id => `${PERMISSION_API_URLS.userDetail}/${encodeURIComponent(id)}`,
    userSave: id => `${PERMISSION_API_URLS.userSave}/${encodeURIComponent(id)}`
};

$(function () {
    initPermissionEvents();
    loadPermissionRoles();
});

function escapePermissionHtml(value) {
    return $('<div>').text(String(value ?? '')).html();
}

function setPermissionBusy(value) {
    permissionBusy = value;
    $('#btnSavePermissions').prop('disabled', value || permissionRoleId === null || !PERMISSION_CAN_ASSIGN);
    $('#btnCheckAllPermissions, #btnUncheckAllPermissions').prop('disabled', value || permissionRoleId === null || !PERMISSION_CAN_ASSIGN || permissionMode === 'user');
    $('#txtPermissionFilter').prop('disabled', value || permissionRoleId === null);
}

async function loadPermissionRoles() {
    if (permissionMode === 'user') {
        await loadPermissionUsers();
        return;
    }
    const keyword = String($('#txtPermissionRoleSearch').val() ?? '').trim();

    try {
        const res = await axios.get(permissionApi.roles, {
            params: { keyword }
        });

        if (!res.data.success) {
            showError(res.data.message || 'Không thể tải vai trò.');
            return;
        }

        const roles = res.data.data || [];
        let html = '';

        roles.forEach(role => {
            const active = Number(role.is_active) === 1;
            const selected = Number(role.id) === permissionRoleId;

            html += `
                <button type="button"
                    class="permission-role ${selected ? 'active' : ''}"
                    data-id="${Number(role.id)}"
                    ${permissionBusy ? 'disabled' : ''}>
                    <span class="permission-role-name">${escapePermissionHtml(role.name)}</span>
                    <span class="permission-role-code">${escapePermissionHtml(role.code)}</span>
                    <span class="permission-role-status ${active ? 'is-active' : ''}">
                        ${active ? 'Hoạt động' : 'Ngừng hoạt động'}
                    </span>
                </button>
            `;
        });

        $('#permissionRoles').html(html || '<div class="text-muted py-3 text-center">Không tìm thấy vai trò.</div>');
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể tải danh sách vai trò.');
    }
}

async function selectPermissionRole(id) {
    if (permissionMode === 'user') {
        await selectPermissionUser(id);
        return;
    }
    if (permissionBusy) {
        return;
    }

    setPermissionBusy(true);

    try {
        const res = await axios.get(permissionApi.detail(id));

        if (!res.data.success) {
            showError(res.data.message || 'Không thể tải quyền.');
            return;
        }

        const data = res.data.data;
        permissionRoleId = id;
        permissionRoleCode = String(data.role.code ?? '');
        permissionData = data.permissions || [];
        permissionAssigned = new Set((data.assigned || []).map(Number));

        $('#permissionRoleName').text(data.role.name);
        $('#txtPermissionFilter').val('');
        $('#permissionRoles .permission-role').removeClass('active');
        $(`#permissionRoles .permission-role[data-id="${id}"]`).addClass('active');

        renderPermissionGroups();
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể tải quyền của vai trò.');
    } finally {
        setPermissionBusy(false);
    }
}

function renderPermissionGroups() {
    if (permissionMode === 'user') {
        renderUserPermissionGroups();
        return;
    }
    const keyword = String($('#txtPermissionFilter').val() ?? '').trim().toLowerCase();
    const groups = {};

    permissionData.forEach(permission => {
        const moduleName = String(permission.module || 'Khác');
        const searchable = `${moduleName} ${permission.name} ${permission.code}`.toLowerCase();

        if (keyword && !searchable.includes(keyword)) {
            return;
        }

        if (!groups[moduleName]) {
            groups[moduleName] = [];
        }

        groups[moduleName].push(permission);
    });

    let html = '';

    Object.entries(groups).forEach(([moduleName, items]) => {
        const selectedCount = items.filter(item => permissionAssigned.has(Number(item.id))).length;
        const allChecked = items.length > 0 && selectedCount === items.length;
        const disabled = PERMISSION_CAN_ASSIGN ? '' : 'disabled';

        html += `
            <div class="permission-group">
                <div class="permission-group-header">
                    <label class="permission-module-label">
                        <input type="checkbox" class="permission-module-all" ${allChecked ? 'checked' : ''} ${disabled}>
                        <span>${escapePermissionHtml(moduleName)}</span>
                    </label>
                    <span class="permission-group-count">
                        <strong class="permission-selected-count">${selectedCount}</strong> / ${items.length} quyền
                    </span>
                </div>
                <div class="permission-items">
        `;

        items.forEach(permission => {
            const checked = permissionAssigned.has(Number(permission.id)) ? 'checked' : '';

            html += `
                <label class="permission-item">
                    <input type="checkbox" class="permission-item-check"
                        value="${Number(permission.id)}" ${checked} ${disabled}>
                    <span class="permission-item-text">
                        <span class="permission-item-name">${escapePermissionHtml(permission.name)}</span>
                        <small>${escapePermissionHtml(permission.code)}</small>
                    </span>
                </label>
            `;
        });

        html += '</div></div>';
    });

    $('#permissionGroups').html(html || '<div class="text-center text-muted py-5">Không có quyền phù hợp.</div>');
    $('#permissionGroups .permission-group').each(function () {
        updatePermissionGroup($(this));
    });
    updatePermissionSummary();
}

function updatePermissionGroup($group) {
    const $items = $group.find('.permission-item-check');
    const count = $items.filter(':checked').length;
    const total = $items.length;

    $group.find('.permission-selected-count').text(count);
    $group.find('.permission-module-all')
        .prop('checked', total > 0 && count === total)
        .prop('indeterminate', count > 0 && count < total);
}

function updatePermissionSummary() {
    $('#permissionSummary').text(`${permissionAssigned.size} / ${permissionData.length} quyền đã chọn`);
}

function syncVisiblePermissionSelection() {
    $('#permissionGroups .permission-item-check').each(function () {
        const id = Number(this.value);

        if (this.checked) {
            permissionAssigned.add(id);
        } else {
            permissionAssigned.delete(id);
        }
    });

    updatePermissionSummary();
}

async function saveRolePermissions() {
    if (permissionMode === 'user') {
        await saveUserPermissions();
        return;
    }
    if (permissionBusy || permissionRoleId === null || !PERMISSION_CAN_ASSIGN) {
        return;
    }

    const ids = Array.from(permissionAssigned).sort((a, b) => a - b);
    setPermissionBusy(true);

    try {
        const res = await axios.put(permissionApi.save(permissionRoleId), {
            permission_ids: ids
        });

        if (!res.data.success) {
            showError(res.data.message || 'Không thể lưu phân quyền.');
            return;
        }

        showSuccess(res.data.message || 'Lưu phân quyền thành công.');
        await selectPermissionRoleAfterSave(permissionRoleId);
    } catch (error) {
        showError(error.response?.data?.message || 'Có lỗi xảy ra khi lưu phân quyền.');
    } finally {
        setPermissionBusy(false);
    }
}

async function selectPermissionRoleAfterSave(id) {
    const res = await axios.get(permissionApi.detail(id));

    if (res.data.success) {
        permissionAssigned = new Set((res.data.data.assigned || []).map(Number));
        renderPermissionGroups();
    }
}

function initPermissionEvents() {
    $('.permission-mode').on('click', function () {
        const mode = String($(this).data('mode'));
        if (permissionBusy || mode === permissionMode) {
            return;
        }

        permissionMode = mode;
        permissionRoleId = null;
        permissionData = [];
        permissionAssigned = new Set();
        permissionUserRoleAssigned = new Set();
        permissionUserOverrides = new Map();
        $('#permissionRoleName').text('Chưa chọn ' + (mode === 'role' ? 'vai trò' : 'tài khoản'));
        $('#permissionSummary').text('Chọn đối tượng để xem quyền');
        $('#permissionGroups').html('');
        $('#txtPermissionRoleSearch, #txtPermissionFilter').val('');
        $('#permissionListTitle').text(mode === 'role' ? 'Danh sách vai trò' : 'Danh sách tài khoản');
        $('#permissionUserLegend').toggle(mode === 'user');
        $('#btnCheckAllPermissions, #btnUncheckAllPermissions').toggle(mode === 'role');
        $('.permission-mode').removeClass('active btn-primary').addClass('btn-outline-primary');
        $(this).addClass('active btn-primary').removeClass('btn-outline-primary');
        setPermissionBusy(false);
        loadPermissionRoles();
    });

    $('#btnSearchPermissionRoles').on('click', loadPermissionRoles);

    $('#btnResetPermissionRoles').on('click', function () {
        $('#txtPermissionRoleSearch').val('');
        loadPermissionRoles();
    });

    $('#txtPermissionRoleSearch').on('keydown', function (event) {
        if (event.key === 'Enter') {
            loadPermissionRoles();
        }
    });

    $('#permissionRoles').on('click', '.permission-role', function () {
        selectPermissionRole(Number($(this).data('id')));
    });

    $('#txtPermissionFilter').on('input', renderPermissionGroups);

    $('#permissionGroups').on('change', '.permission-module-all', function () {
        if (permissionMode === 'user') { return; }
        const $group = $(this).closest('.permission-group');
        $group.find('.permission-item-check').prop('checked', this.checked);
        syncVisiblePermissionSelection();
        updatePermissionGroup($group);
    });

    $('#permissionGroups').on('change', '.permission-item-check', function () {
        if (permissionMode === 'user') { return; }
        const $group = $(this).closest('.permission-group');
        syncVisiblePermissionSelection();
        updatePermissionGroup($group);
    });

    $('#btnCheckAllPermissions').on('click', function () {
        // Chọn tất cả quyền, kể cả quyền đang bị ẩn bởi bộ lọc.
        permissionData.forEach(item => permissionAssigned.add(Number(item.id)));
        renderPermissionGroups();
    });

    $('#btnUncheckAllPermissions').on('click', function () {
        permissionAssigned.clear();
        renderPermissionGroups();
    });

    $('#permissionGroups').on('change', '.permission-user-state', function () {
        const id = Number($(this).data('id'));
        const value = $(this).val();

        if (value === 'inherit') {
            permissionUserOverrides.delete(id);
        } else {
            permissionUserOverrides.set(id, value === 'allow');
        }

        renderUserPermissionGroups();
    });

    $('#btnSavePermissions').on('click', saveRolePermissions);
}


async function loadPermissionUsers() {
    const keyword = String($('#txtPermissionRoleSearch').val() ?? '').trim();

    try {
        const res = await axios.get(permissionApi.users, { params: { keyword } });
        const users = res.data.data || [];
        let html = '';

        users.forEach(user => {
            html += `<button type="button" class="permission-role ${Number(user.id) === permissionRoleId ? 'active' : ''}" data-id="${Number(user.id)}">
                <span class="permission-role-name">${escapePermissionHtml(user.username)}</span>
                <span class="permission-role-code">ID: ${Number(user.id)}</span>
            </button>`;
        });

        $('#permissionRoles').html(html || '<div class="text-muted p-3">Không tìm thấy tài khoản.</div>');
    } catch (error) {
        showError(error.response?.data?.message || 'Không tải được tài khoản.');
    }
}

async function selectPermissionUser(id) {
    if (permissionBusy) {
        return;
    }

    setPermissionBusy(true);

    try {
        const res = await axios.get(permissionApi.userDetail(id));
        const data = res.data.data;
        permissionRoleId = id;
        permissionData = data.permissions || [];
        permissionUserRoleAssigned = new Set((data.role_assigned || []).map(Number));
        permissionUserOverrides = new Map(
            Object.entries(data.overrides || {}).map(([key, value]) => [Number(key), Boolean(value)])
        );

        $('#permissionRoleName').text(data.user.username);
        $('#txtPermissionFilter').val('');
        $('#permissionRoles .permission-role').removeClass('active');
        $('#permissionRoles .permission-role[data-id="' + id + '"]').addClass('active');
        renderUserPermissionGroups();
    } catch (error) {
        showError(error.response?.data?.message || 'Không tải được quyền tài khoản.');
    } finally {
        setPermissionBusy(false);
    }
}

function renderUserPermissionGroups() {
    const keyword = String($('#txtPermissionFilter').val() ?? '').trim().toLowerCase();
    const groups = {};

    permissionData.forEach(permission => {
        const moduleName = String(permission.module || 'Khác');
        const searchable = `${moduleName} ${permission.name} ${permission.code}`.toLowerCase();

        if (keyword && !searchable.includes(keyword)) {
            return;
        }

        (groups[moduleName] ??= []).push(permission);
    });

    let html = '';
    let effective = 0;
    let overrides = 0;

    permissionData.forEach(permission => {
        const id = Number(permission.id);
        const own = permissionUserOverrides.has(id);
        if (own) {
            overrides++;
        }
        if (own ? permissionUserOverrides.get(id) : permissionUserRoleAssigned.has(id)) {
            effective++;
        }
    });

    Object.entries(groups).forEach(([moduleName, items]) => {
        html += `<div class="permission-group"><div class="permission-group-header"><strong>${escapePermissionHtml(moduleName)}</strong></div><div class="permission-items">`;

        items.forEach(permission => {
            const id = Number(permission.id);
            const own = permissionUserOverrides.has(id);
            const value = !own ? 'inherit' : (permissionUserOverrides.get(id) ? 'allow' : 'deny');
            const inherited = permissionUserRoleAssigned.has(id);
            const allowed = own ? permissionUserOverrides.get(id) : inherited;
            const disabled = PERMISSION_CAN_ASSIGN ? '' : 'disabled';

            html += `<div class="permission-user-item">
                <div class="permission-item-text">
                    <span class="permission-item-name">${escapePermissionHtml(permission.name)}</span>
                    <small>${escapePermissionHtml(permission.code)}</small>
                    <small class="${allowed ? 'text-success' : 'text-muted'}">Hiệu lực: ${allowed ? 'Được phép' : 'Không được phép'} · Role: ${inherited ? 'Có' : 'Không'}</small>
                </div>
                <select class="form-select form-control form-control-sm permission-user-state" data-id="${id}" ${disabled}>
                    <option value="inherit" ${value === 'inherit' ? 'selected' : ''}>Kế thừa</option>
                    <option value="allow" ${value === 'allow' ? 'selected' : ''}>Cho phép</option>
                    <option value="deny" ${value === 'deny' ? 'selected' : ''}>Từ chối</option>
                </select>
            </div>`;
        });

        html += '</div></div>';
    });

    $('#permissionGroups').html(html || '<div class="text-center text-muted p-4">Không có quyền phù hợp.</div>');
    $('#permissionSummary').text(`${effective} / ${permissionData.length} quyền hiệu lực · ${overrides} quyền riêng`);
}

async function saveUserPermissions() {
    if (permissionBusy || permissionRoleId === null || !PERMISSION_CAN_ASSIGN) {
        return;
    }

    const id = permissionRoleId;
    const overrides = Array.from(permissionUserOverrides.entries()).map(([permissionId, isAllowed]) => ({
        permission_id: permissionId,
        is_allowed: isAllowed ? 1 : 0
    }));

    setPermissionBusy(true);

    try {
        const res = await axios.put(permissionApi.userSave(id), { overrides });
        showSuccess(res.data.message || 'Đã lưu quyền riêng.');
        const detail = await axios.get(permissionApi.userDetail(id));
        permissionUserOverrides = new Map(
            Object.entries(detail.data.data.overrides || {}).map(([key, value]) => [Number(key), Boolean(value)])
        );
        renderUserPermissionGroups();
    } catch (error) {
        showError(error.response?.data?.message || 'Không thể lưu quyền riêng.');
    } finally {
        setPermissionBusy(false);
    }
}
