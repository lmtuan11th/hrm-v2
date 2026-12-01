<?php
$apiUrls = array_map(
    fn(string $action): string => $this->Url->build(['controller' => 'Users', 'action' => $action]),
    [
        'list' => 'getUsers',
        'detail' => 'view',
        'add' => 'add',
        'edit' => 'edit',
        'changeStatus' => 'changeStatus',
        'resetPassword' => 'resetPassword',
        'roles' => 'getRoles',
    ]
);
?>
<?= $this->element('Users/search') ?>

<div class="card">
    <div class="card-block">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Danh sách tài khoản</h5>

            <?php if ($userPermissions['create']): ?>
                <button type="button" id="btnAddUser" class="btn btn-primary btn-sm float-right">
                    <i class="feather icon-plus"></i> Thêm tài khoản
                </button>
            <?php endif; ?>
        </div>
        <div id="gridUsers"></div>
    </div>
</div>

<?= $this->element('admin/crud_modal', [
    'modalId' => 'modalUser',
    'title' => 'Thông tin tài khoản',
    'formElement' => 'Users/form'
]) ?>

<div class="modal fade" id="modalResetUserPassword" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Đặt lại mật khẩu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <?= $this->element('Users/reset_password') ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="button" id="btnSaveResetPassword" class="btn btn-primary btn-sm">Lưu mật khẩu</button>
            </div>
        </div>
    </div>
</div>

<script>
    const USER_API_URLS = <?= json_encode($apiUrls, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const USER_PERMISSIONS = <?= json_encode($userPermissions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const USER_CURRENT_ID = <?= (int)$this->getRequest()->getAttribute('identity')->get('id') ?>;
</script>

<?= $this->Html->css('modules/users', ['block' => true]) ?>
<?= $this->Html->script('modules/users', ['block' => true]) ?>
