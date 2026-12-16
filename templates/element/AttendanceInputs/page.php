<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
    'modules/attendance-configuration-fields',
    'modules/attendance-inputs',
    'modules/' . $slug,
], ['block' => true]);
$api = ['lookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup'])];
$actions = ['getList', 'view', 'getOptions', 'add', 'edit', 'delete'];
if ($module === 'BusinessTrips') {
    $actions[] = 'approve';
    $actions[] = 'addressOptions';
}
foreach ($actions as $action) {
    $api[$action] = $this->Url->build(['controller' => $module, 'action' => $action]);
}
?>
<div class="crud-page" id="page<?= h($module) ?>" data-entity-label="<?= h($label) ?>">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $description,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearch<?= h($module) ?>" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => $people ? 'Tìm mã, họ tên hoặc nội dung…' : 'Tìm mã, tên ngày lễ, ghi chú…',
                'filterId' => $module . 'Filters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => $module . 'Filters',
                'filterElement' => $module . '/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'grid' . $module]) ?>
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-end p-3">
            <select class="form-select form-select-sm w-auto" aria-label="Số dòng mỗi trang" data-page-size>
                <?php foreach ([20, 50, 100] as $size) : ?>
                    <option value="<?= $size ?>"><?= $size ?> dòng</option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="crud-btn crud-btn-outline" data-page-step="-1" disabled>Trước</button>
            <span role="status" data-page-number></span>
            <button type="button" class="crud-btn crud-btn-outline" data-page-step="1" disabled>Sau</button>
        </div>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modal' . $module,
        'formId' => 'form' . $module,
        'title' => $pageTitle,
        'formElement' => $module . '/form',
    ]) ?>
</div>
<script id="attendanceInputConfig" type="application/json">
<?= json_encode([
    'module' => $module,
    'context' => $slug,
    'permissions' => $crudPermissions,
    'api' => $api,
    'people' => $people,
    'periods' => $periodOptions,
    'labels' => $labels ?? [],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
