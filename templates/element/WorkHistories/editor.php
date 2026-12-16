<?php
declare(strict_types=1);

$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'modules/work-histories'], ['block' => true]);
$api = ['lookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup'])];
foreach (['getWorkHistories', 'view', 'getOptions', 'employeeCode', 'add', 'edit', 'delete', 'createNext'] as $action) {
    $api[$action] = $this->Url->build(['controller' => 'WorkHistories', 'action' => $action]);
}
?>
<?= $this->element('common/modal_form', [
    'modalId' => 'workHistoryModal',
    'formId' => 'workHistoryForm',
    'title' => 'Lịch sử công tác',
    'formElement' => 'WorkHistories/form',
]) ?>
<script id="workHistoryConfig" type="application/json">
<?= json_encode([
    'employeeId' => $employeeId ?? null,
    'permissions' => $historyPermissions,
    'api' => $api,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
