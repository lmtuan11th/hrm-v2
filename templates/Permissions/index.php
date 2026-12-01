<?php
$apiUrls = array_map(
    fn(string $action): string => $this->Url->build(['controller' => 'Permissions', 'action' => $action]),
    [
        'roles' => 'getRoles',
        'detail' => 'getRolePermissions',
        'save' => 'assignRolePermissions',
        'users' => 'getUsers',
        'userDetail' => 'getUserPermissions',
        'userSave' => 'assignUserPermissions',
    ]
);
?>
<div class="btn-group mb-3" role="group" aria-label="Loại phân quyền">
    <button type="button" class="btn btn-primary btn-sm permission-mode active" data-mode="role">Theo vai trò</button>
    <button type="button" class="btn btn-outline-primary btn-sm permission-mode" data-mode="user">Theo tài khoản</button>
</div>
<?= $this->element('Permissions/search') ?>

<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="card permission-panel">
            <div class="card-block">
                <h5 class="mb-3"><span id="permissionListTitle">Danh sách vai trò</span></h5>
                <div id="permissionRoles" class="permission-role-list"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-8 mb-3">
        <div class="card permission-panel">
            <div class="card-block">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <div>
                        <h5 class="mb-1">Quyền truy cập: <span id="permissionRoleName">Chưa chọn vai trò</span></h5>
                        <small class="text-muted" id="permissionSummary">Chọn vai trò để xem quyền</small>
                    </div>
                    <?php if ($canAssign): ?>
                        <button type="button" class="btn btn-success btn-sm" id="btnSavePermissions" disabled>
                            <i class="feather icon-save"></i> Lưu phân quyền
                        </button>
                    <?php endif; ?>
                </div>

                <div class="row mb-3">
                    <div class="col-md-7 mb-2">
                        <input type="text" id="txtPermissionFilter" class="form-control form-control-sm" placeholder="Tìm theo tên hoặc mã quyền" disabled>
                    </div>
                    <div class="col-md-5 mb-2 text-md-right">
                        <?php if ($canAssign): ?>
                            <button type="button" id="btnCheckAllPermissions" class="btn btn-outline-success btn-sm" disabled>Chọn tất cả</button>
                            <button type="button" id="btnUncheckAllPermissions" class="btn btn-outline-secondary btn-sm" disabled>Bỏ chọn</button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="permissionUserLegend" class="alert alert-info py-2" style="display:none">Kế thừa = quyền từ vai trò; Cho phép = cấp riêng; Từ chối = chặn riêng. Quyền hiệu lực hiển thị ngay trên từng dòng.</div>
                <div id="permissionGroups" class="permission-groups">
                    <div class="text-center text-muted py-5">Vui lòng chọn vai trò bên trái.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$this->Html->css('modules/permissions', ['block' => true]);

$this->Html->scriptBlock(
    'const PERMISSION_API_URLS = ' . json_encode($apiUrls, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
    ['block' => true]
);

$this->Html->scriptBlock(
    'const PERMISSION_CAN_ASSIGN = ' . json_encode((bool)$canAssign) . ';',
    ['block' => true]
);

$this->Html->script('modules/permissions', ['block' => true]);
?>
