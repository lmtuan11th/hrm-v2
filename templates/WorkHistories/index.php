<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/tree-dropdown', ['block' => true]);
?>
<div class="crud-page" id="workHistoryPage" data-entity-label="lịch sử công tác">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => 'Tra cứu phân công theo thời điểm và quản lý các lần điều chuyển.',
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $historyPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="workHistorySearch" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm mã lịch sử, mã hoặc tên nhân viên…',
                'filterId' => 'workHistoryFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'workHistoryFilters',
                'filterElement' => 'WorkHistories/filters',
            ]) ?>
        </form>
        <?= $this->element('WorkHistories/list') ?>
    </div>
    <?= $this->element('WorkHistories/editor') ?>
</div>
