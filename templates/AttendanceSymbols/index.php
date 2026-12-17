<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/attendance-symbols', ['block' => true]);
?>
<div id="pageAttendanceSymbols" class="crud-page" data-entity-label="ký hiệu công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $symbolPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('AttendanceSymbols/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridAttendanceSymbols']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalAttendanceSymbol',
        'formId' => 'formAttendanceSymbol',
        'title' => 'Thông tin ký hiệu công',
        'formElement' => 'AttendanceSymbols/form',
    ]) ?>
</div>
<script type="application/json" id="attendanceSymbolsConfig">
    <?= json_encode([
        'permissions' => $symbolPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'AttendanceSymbols', 'action' => 'getList']),
            'view' => $this->Url->build(['controller' => 'AttendanceSymbols', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'AttendanceSymbols', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'AttendanceSymbols', 'action' => 'edit']),
            'next' => $this->Url->build(['controller' => 'AttendanceSymbols', 'action' => 'createNextVersion']),
            'delete' => $this->Url->build(['controller' => 'AttendanceSymbols', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
