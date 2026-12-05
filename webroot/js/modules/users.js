(() => {
    'use strict';

    const api = {
        list: USER_API_URLS.list,
        detail: id => `${USER_API_URLS.detail}/${encodeURIComponent(id)}`,
        add: USER_API_URLS.add,
        edit: id => `${USER_API_URLS.edit}/${encodeURIComponent(id)}`,
        changeStatus: id => `${USER_API_URLS.changeStatus}/${encodeURIComponent(id)}`,
        resetPassword: id => `${USER_API_URLS.resetPassword}/${encodeURIComponent(id)}`,
        roles: USER_API_URLS.roles
    };

    const searchForm = '#formSearchUsers';
    const userForm = '#formUser';
    const userModal = '#modalUser';
    const resetModal = '#modalResetUserPassword';
    const permissions = USER_PERMISSIONS;
    const currentUserId = Number(USER_CURRENT_ID);

    let editingId = null;
    let resetPasswordId = null;
    let detailRequest = 0;
    let rolesRequest = null;
    let roles = [];
    let rolesReady = false;
    let grid;
    const pendingStatus = new Set();

    $(function () {
        JqxCommon.initDropdown('#filterUserRole', [], {
            height: 30,
            placeHolder: 'Tất cả vai trò'
        });

        JqxCommon.initDropdown('#formUserRoles', [], {
            height: 30,
            checkboxes: true,
            placeHolder: 'Chọn vai trò'
        });

        initGrid();
        bindEvents();
        loadRoles();
        searchUsers();
    });

    function initGrid() {
        const columns = [
            GridCommon.numberColumn(),
            { text: 'Tên đăng nhập', datafield: 'username', width: 150, cellsrenderer: GridCommon.textCell },
            { text: 'Họ tên', datafield: 'full_name', width: 190, cellsrenderer: GridCommon.textCell },
            { text: 'Email', datafield: 'email', width: 200, cellsrenderer: GridCommon.textCell },
            { text: 'Vai trò', datafield: 'roles', minwidth: 140, cellsrenderer: GridCommon.textCell },
            {
                text: 'Trạng thái',
                datafield: 'is_active',
                width: 120,
                cellsrenderer(row, column, value) {
                    const active = Number(value) === 1;
                    return `<div class="text-center mt-2"><span class="badge badge-${active ? 'success' : 'secondary'}">${active ? 'Hoạt động' : 'Đã khóa'}</span></div>`;
                }
            },
            { text: 'Đăng nhập gần nhất', datafield: 'last_login', width: 170, cellsrenderer: GridCommon.textCell },
            { text: 'Ngày tạo', datafield: 'created', width: 170, cellsrenderer: GridCommon.textCell }
        ];

        if (permissions.edit || permissions.change_status || permissions.reset_password) {
            columns.push({
                text: 'Thao tác',
                datafield: 'actions',
                width: 145,
                sortable: false,
                filterable: false,
                cellsrenderer: renderActions
            });
        }

        grid = GridCommon.create('#gridUsers', {
            url: api.list,
            columns,
            datafields: [
                { name: 'id', type: 'number' },
                { name: 'username', type: 'string' },
                { name: 'full_name', type: 'string' },
                { name: 'email', type: 'string' },
                { name: 'roles', type: 'string' },
                { name: 'is_active', type: 'number' },
                { name: 'last_login', type: 'string' },
                { name: 'created', type: 'string' }
            ],
            layout: { minHeight: 320, bottomSpacing: 24 },
            errorMessage: 'Không thể tải danh sách tài khoản.'
        });
    }

    function renderActions(row, column, value, defaultHtml, properties, rowData) {
        const record = rowData || $('#gridUsers').jqxGrid('getrowdata', row);
        const id = Number(record?.id);

        if (!Number.isSafeInteger(id) || id <= 0) return '';

        const self = id === currentUserId;
        const active = Number(record.is_active) === 1;
        const buttons = [];

        if (permissions.edit && !self) {
            buttons.push(`<button type="button" class="btn btn-info btn-mini btn-edit-user" data-id="${id}" title="Chỉnh sửa"><i class="feather icon-edit"></i></button>`);
        }

        if (permissions.reset_password) {
            buttons.push(`<button type="button" class="btn btn-warning btn-mini btn-reset-user" data-id="${id}" title="Đặt lại mật khẩu"><i class="icofont icofont-key"></i></button>`);
        }

        if (permissions.change_status && !self) {
            buttons.push(`<button type="button" class="btn btn-${active ? 'danger' : 'success'} btn-mini btn-status-user" data-id="${id}" data-active="${active ? 0 : 1}" title="${active ? 'Khóa tài khoản' : 'Mở khóa tài khoản'}"><i class="feather ${active ? 'icon-lock' : 'icon-unlock'}"></i></button>`);
        }

        return `<div class="text-center mt-1">${buttons.join(' ')}</div>`;
    }

    function searchUsers() {
        return grid.load(FormSearch.getData(searchForm));
    }

    // Chỉ tải một lần khi thành công; cho phép thử lại nếu API lỗi.
    function loadRoles() {
        if (rolesReady) return Promise.resolve(true);
        if (rolesRequest) return rolesRequest;

        rolesRequest = (async () => {
            try {
                const { data: response } = await axios.get(api.roles);

                if (!response?.success || !Array.isArray(response.data)) {
                    showError(response?.message || 'Không thể tải danh sách vai trò.');
                    return false;
                }

                roles = response.data.map(role => ({
                    ...role,
                    name: Number(role.is_active) === 0 ? `${role.name} (Ngừng hoạt động)` : role.name
                }));

                // Cả hai dropdown dùng cùng nguồn, nhưng lựa chọn độc lập.
                $('#filterUserRole').jqxDropDownList({ source: roles });
                $('#formUserRoles').jqxDropDownList({ source: roles });
                rolesReady = true;
                return true;
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể tải danh sách vai trò.');
                return false;
            } finally {
                rolesRequest = null;
            }
        })();

        return rolesRequest;
    }

    function showUserModal(id, data = {}) {
        editingId = id;
        FormCommon.clear(userForm);
        FormCommon.setData(userForm, data);

        const isAdd = id === null;
        $('#formUserUsername').prop('readonly', !isAdd);
        $('#divUserPassword').toggle(isAdd);
        $('#formUserPassword').prop('disabled', !isAdd);
        $(`${userModal} .modal-title`).text(isAdd ? 'Thêm tài khoản' : 'Cập nhật tài khoản');
        $(userModal).modal('show');
    }

    async function openAddUser() {
        if (!permissions.create || $(`${userModal} .btn-crud-save`).prop('disabled')) return;
        const request = ++detailRequest;

        if (await loadRoles() && request === detailRequest) {
            showUserModal(null);
        }
    }

    async function openEditUser(id) {
        if (!permissions.edit || id === currentUserId || $(`${userModal} .btn-crud-save`).prop('disabled')) return;
        const request = ++detailRequest;

        try {
            if (!await loadRoles() || request !== detailRequest) return;
            const { data: response } = await axios.get(api.detail(id));

            if (request !== detailRequest) return;

            if (!response?.success || !response.data) {
                showError(response?.message || 'Không thể tải thông tin tài khoản.');
                return;
            }

            // Không âm thầm bỏ vai trò mà API danh mục không còn trả về.
            const available = new Set(roles.map(role => String(role.id)));
            if ((response.data.role_ids || []).some(roleId => !available.has(String(roleId)))) {
                showError('Danh sách vai trò đã thay đổi. Vui lòng tải lại trang.');
                return;
            }

            showUserModal(id, response.data);
        } catch (error) {
            if (request === detailRequest) {
                showError(error.response?.data?.message || 'Không thể tải thông tin tài khoản.');
            }
        }
    }

    async function saveUser() {
        const isAdd = editingId === null;
        if (isAdd ? !permissions.create : !permissions.edit) return;

        const data = FormCommon.getData(userForm);

        if (!data.username || !data.full_name) {
            showWarning('Vui lòng nhập tên đăng nhập và họ tên.');
            return;
        }

        if (!data.role_ids.length) {
            showWarning('Vui lòng chọn ít nhất một vai trò.');
            return;
        }

        const activeRoles = new Set(roles.filter(role => Number(role.is_active) !== 0).map(role => String(role.id)));
        if (data.role_ids.some(id => !activeRoles.has(String(id)))) {
            showWarning('Vui lòng bỏ chọn các vai trò đã ngừng hoạt động.');
            return;
        }

        if (isAdd && (!data.password || Array.from(data.password).length < 12)) {
            showWarning('Mật khẩu phải có ít nhất 12 ký tự.');
            return;
        }

        if (!isAdd) delete data.password;
        const id = editingId;

        const saved = await CrudCommon.withButton(`${userModal} .btn-crud-save`, async () => {
            try {
                const { data: response } = isAdd
                    ? await axios.post(api.add, data)
                    : await axios.put(api.edit(id), data);

                if (!response?.success) {
                    showError(response?.message || 'Không thể lưu tài khoản.');
                    return;
                }

                showSuccess(response.message);
                return true;
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể lưu tài khoản.');
            }
        });

        if (saved) {
            $(userModal).modal('hide');
            searchUsers();
        }
    }

    async function changeUserStatus(id, isActive) {
        if (!permissions.change_status || id === currentUserId || pendingStatus.has(id)) return;

        const message = isActive ? 'Bạn muốn mở khóa tài khoản này?' : 'Bạn muốn khóa tài khoản này?';
        pendingStatus.add(id);

        try {
            if (!await CrudCommon.confirmAction(message)) return;
            const { data: response } = await axios.patch(api.changeStatus(id), { is_active: isActive });

            if (!response?.success) {
                showError(response?.message || 'Không thể cập nhật trạng thái tài khoản.');
                return;
            }

            showSuccess(response.message);
            await searchUsers();
        } catch (error) {
            showError(error.response?.data?.message || 'Không thể cập nhật trạng thái tài khoản.');
        } finally {
            pendingStatus.delete(id);
        }
    }

    function openResetUserPassword(id) {
        if (!permissions.reset_password || $('#btnSaveResetPassword').prop('disabled')) return;
        resetPasswordId = id;
        $('#formResetPassword, #formResetPasswordConfirm').val('');
        $(resetModal).modal('show');
    }

    async function saveResetUserPassword() {
        if (!permissions.reset_password || resetPasswordId === null) return;

        const password = $('#formResetPassword').val() ?? '';
        const confirmPassword = $('#formResetPasswordConfirm').val() ?? '';
        if (Array.from(password).length < 12 || password !== confirmPassword) {
            showWarning('Mật khẩu phải có ít nhất 12 ký tự và xác nhận phải trùng khớp.');
            return;
        }

        const id = resetPasswordId;
        const saved = await CrudCommon.withButton('#btnSaveResetPassword', async () => {
            try {
                const { data: response } = await axios.patch(api.resetPassword(id), {
                    password,
                    confirm_password: confirmPassword
                });

                if (!response?.success) {
                    showError(response?.message || 'Không thể đặt lại mật khẩu.');
                    return;
                }

                showSuccess(response.message);
                return true;
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể đặt lại mật khẩu.');
            }
        });

        if (saved) $(resetModal).modal('hide');
    }

    function bindEvents() {
        FormSearch.bind(searchForm, searchUsers);
        $('#btnAddUser').on('click.users', openAddUser);
        $(`${userModal} .btn-crud-save`).on('click.users', function (event) {
            event.preventDefault();
            saveUser();
        });
        $('#btnSaveResetPassword').on('click.users', function (event) {
            event.preventDefault();
            saveResetUserPassword();
        });
        $(userModal).on('submit.users', 'form', function (event) {
            event.preventDefault();
            saveUser();
        });
        $(resetModal).on('submit.users', 'form', function (event) {
            event.preventDefault();
            saveResetUserPassword();
        });

        // Không đóng modal trong khi đang lưu để tránh đổi đối tượng giữa chừng.
        $(userModal).on('hide.bs.modal', function (event) {
            if ($(`${userModal} .btn-crud-save`).prop('disabled')) event.preventDefault();
        });
        $(resetModal).on('hide.bs.modal', function (event) {
            if ($('#btnSaveResetPassword').prop('disabled')) event.preventDefault();
        });

        $('#gridUsers')
            .on('click.users', '.btn-edit-user', function () {
                openEditUser(Number($(this).attr('data-id')));
            })
            .on('click.users', '.btn-status-user', function () {
                changeUserStatus(Number($(this).attr('data-id')), Number($(this).attr('data-active')));
            })
            .on('click.users', '.btn-reset-user', function () {
                openResetUserPassword(Number($(this).attr('data-id')));
            });
    }
})();
