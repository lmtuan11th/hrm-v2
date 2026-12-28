<?php
declare(strict_types=1);

$resultsMenu = require CONFIG . 'payroll_results_menu.php';
$screen = $resultsMenu['children'][$module];
$pageTitle = $screen['title'];
$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/payroll-result-terms', 'modules/product-calculation',
], ['block' => true]);
$api = [];
foreach (['getList', 'getOptions', 'employeeLookup', 'detail'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
if ($canPreview) {
    $api['preview'] = $this->Url->build(['action' => 'preview']);
}
if ($canCalculate) {
    $api['calculate'] = $this->Url->build(['action' => 'calculate']);
}
$analysis = $module === 'ProductAnalyses';
$analysisTypes = [
    'Employee' => 'Theo lịch sử công tác',
    'EmployeeGroup' => 'Theo nhân viên',
    'Department' => 'Theo đơn vị',
];
?>
<div class="crud-page" id="productCalculation" data-entity-label="<?= h($screen['entityLabel']) ?>">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => [
            ['title' => 'Tiền lương', 'url' => null],
            ['title' => $resultsMenu['title'], 'url' => null],
        ],
    ]) ?>
    <div class="crud-card p-3">
        <form id="productFilters" autocomplete="off">
            <div class="row g-3">
                <div class="col-12 col-md-3 crud-field">
                    <label id="productMonth-label"><?= $analysis ? 'Tháng lương' : 'Kỳ gốc' ?></label>
                    <div id="productMonth" data-control="jqx-date" data-field="payroll_month"
                         aria-labelledby="productMonth-label"></div>
                </div>
                <div class="col-12 col-md-3 crud-field">
                    <label id="productUnit-label"><?= $analysis ? 'Đơn vị thực hiện *' : 'Đơn vị' ?></label>
                    <?= $this->element('Employees/organization_picker', [
                        'id' => 'productUnit', 'field' => 'org_structure_id', 'multiple' => false,
                    ]) ?>
                </div>
                <div class="col-12 col-md-3 crud-field">
                    <label id="productEmployee-label">Nhân viên</label>
                    <?= $this->element('common/employee_lookup', [
                        'id' => 'productEmployee', 'field' => 'employee_id', 'required' => false,
                    ]) ?>
                </div>
                <?php if ($analysis) : ?>
                    <?= $this->element('AttendanceConfiguration/field', [
                        'prefix' => 'ProductFilter', 'field' => 'analysis_type', 'filter' => true,
                        'definition' => ['Cấp tổng hợp', 'enum', $analysisTypes],
                    ]) ?>
                <?php elseif ($canPreview) : ?>
                    <div class="col-12 col-md-3 crud-field">
                        <label id="productMode-label">Hình thức thưởng</label>
                        <div id="productMode" data-field="mode" data-control="jqx-dropdown" data-att-option="enum"
                             data-choices='{"Monthly":"Trong lương tháng","Separate":"Tính riêng","Transfer":"Chuyển kỳ"}'
                             data-placeholder="Chọn hình thức" aria-labelledby="productMode-label"></div>
                    </div>
                    <div class="col-12 col-md-3 crud-field" data-transfer hidden>
                        <label id="productTransfer-label">Tháng nhận thưởng</label>
                        <div id="productTransfer" data-field="transfer_month" data-control="jqx-date"
                             aria-labelledby="productTransfer-label"></div>
                    </div>
                    <div class="col-12 col-md-3 crud-field">
                        <label id="productCurrency-label">Tiền tệ</label>
                        <div id="productCurrency" data-field="currency_id" data-control="jqx-dropdown"
                             data-att-option="reference" data-source="currency_id" data-placeholder="Chọn tiền tệ"
                             aria-labelledby="productCurrency-label"></div>
                    </div>
                    <div class="col-12 col-md-3 crud-field">
                        <label for="productKpi">Điểm KPI cá nhân</label>
                        <input class="crud-input" id="productKpi" name="kpi" type="text" inputmode="decimal"
                               placeholder="Nhập điểm nếu công thức yêu cầu" maxlength="21">
                    </div>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2 flex-wrap my-3">
                <button type="submit" class="crud-btn crud-btn-primary">Tìm kiếm</button>
                <button type="button" data-action="reset-search" class="crud-btn crud-btn-outline">Làm mới</button>
                <?php if ($canPreview) : ?>
                    <button type="button" data-preview class="crud-btn crud-btn-outline">
                        <?= $analysis ? 'Xem trước phân tích' : 'Xem trước thưởng' ?>
                    </button>
                <?php endif; ?>
            </div>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'productGrid']) ?>
        <nav class="d-flex justify-content-end align-items-center gap-2 mt-2" aria-label="Phân trang">
            <button type="button" data-page="-1" class="crud-btn crud-btn-outline" disabled>Trước</button>
            <span data-status role="status"></span>
            <button type="button" data-page="1" class="crud-btn crud-btn-outline" disabled>Sau</button>
        </nav>
    </div>
    <div class="modal fade crud-modal" id="productDetail" tabindex="-1" aria-labelledby="productTitle">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="productTitle" class="modal-title"><?= h($pageTitle) ?></h5>
                    <button class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <p data-message role="status"></p>
                    <div id="productSummary"></div>
                    <div class="mt-3" id="productItems"></div>
                </div>
                <div class="modal-footer">
                    <?php if ($canCalculate) : ?>
                        <button type="button" data-save class="crud-btn crud-btn-primary">
                            <?= $analysis ? 'Lưu kết quả phân tích' : 'Lưu bảng thưởng' ?>
                        </button>
                    <?php endif; ?>
                    <button type="button" data-bs-dismiss="modal" class="crud-btn crud-btn-outline">Đóng</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script id="productConfig" type="application/json">
<?= json_encode(compact('month', 'api', 'analysis', 'analysisTypes'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
</script>
