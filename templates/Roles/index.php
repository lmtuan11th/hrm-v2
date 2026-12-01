<?php
$apiUrls = array_map(
    fn(string $action): string => $this->Url->build(['controller' => 'Roles', 'action' => $action]),
    [
        'list' => 'getRoles',
        'detail' => 'view',
        'add' => 'add',
        'edit' => 'edit',
        'delete' => 'delete',
        'permissions' => 'getPermissions',
        'assign' => 'assignPermissions',
    ]
);
?>
<?= $this->element('Roles/search') ?>

<div class="card">
    <div class="card-block">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Danh sách vai trò</h5>

            <?php if ($rolePermissions['create']): ?>
                <button type="button" id="btnAddRole" class="btn btn-success btn-sm">
                    <i class="feather icon-plus"></i> Thêm vai trò
                </button>
            <?php endif; ?>
        </div>

        <div id="gridRoles"></div>
    </div>
</div>

<?= $this->element('admin/crud_modal', [
    'modalId' => 'modalRole',
    'title' => 'Thông tin vai trò',
    'formElement' => 'Roles/form'
]) ?>

<div class="modal fade" id="modalRolePermissions" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Phân quyền vai trò: <span id="rolePermissionName"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true"></span>
                </button>
            </div>

            <div class="modal-body">
                <div id="rolePermissionGroups"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>

                <?php if ($rolePermissions['assign']): ?>
                    <button type="button" id="btnSaveRolePermissions" class="btn btn-primary btn-sm">
                        Lưu phân quyền
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$this->Html->css('modules/roles', ['block' => true]);

$this->Html->scriptBlock(
    'const ROLE_API_URLS = ' . json_encode($apiUrls, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
    ['block' => true]
);

$this->Html->scriptBlock(
    'const ROLE_PERMISSIONS = ' . json_encode($rolePermissions, JSON_UNESCAPED_UNICODE) . ';',
    ['block' => true]
);

$this->Html->script('modules/roles', ['block' => true]);
?>
