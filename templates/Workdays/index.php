<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown', 'modules/workdays'], ['block' => true]);
?>
<div id="pageWorkdays" class="crud-page" data-entity-label="ngày công">
    <?= $this->element('common/page_header', ['title' => $pageTitle, 'breadcrumbs' => $breadcrumbs]) ?>
    <div class="crud-card">
        <form id="formSearchWorkdays" autocomplete="off">
            <?= $this->element('Workdays/filters', compact('currentMonth')) ?>
            <div class="crud-toolbar pt-0">
                <div class="crud-toolbar-left">
                    <button class="crud-btn crud-btn-outline" type="button" data-workday-analysis="preview">
                        Xem trước phân tích
                    </button>
                    <?php if ($writeEnabled): ?>
                        <button class="crud-btn crud-btn-outline" type="button" data-workday-analysis="write">
                            Chạy và lưu ngày công
                        </button>
                    <?php endif; ?>
                </div>
                <div class="crud-toolbar-right">
                    <button class="crud-btn crud-btn-primary" type="submit">Tìm kiếm</button>
                    <button class="crud-btn crud-btn-outline" type="button" data-action="reset-search">Làm mới</button>
                </div>
            </div>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridWorkdays']) ?>
        <nav class="d-flex flex-wrap justify-content-end align-items-center gap-2 px-3 pb-3"
             aria-label="Phân trang ngày công">
            <button class="crud-btn crud-btn-outline" type="button" data-workday-page="-1" disabled>Trước</button>
            <span data-workday-page-label role="status"></span>
            <button class="crud-btn crud-btn-outline" type="button" data-workday-page="1" disabled>Sau</button>
        </nav>
    </div>
    <div class="modal fade" id="workdayDetail" tabindex="-1" aria-labelledby="workdayDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="workdayDetailTitle">Chi tiết ngày công</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body"><dl class="row mb-0" data-workday-detail></dl></div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="workdayAnalysisSummary" tabindex="-1" aria-labelledby="workdayAnalysisTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="workdayAnalysisTitle">Kết quả phân tích ngày công</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <p data-workday-analysis-status></p>
                    <ul class="list-group list-group-flush" data-workday-analysis-results></ul>
                </div>
            </div>
        </div>
    </div>
</div>
<script id="WorkdaysConfig" type="application/json">
<?= json_encode([
    'list' => $this->Url->build(['action' => 'getList']),
    'view' => $this->Url->build(['action' => 'view']),
    'analyse' => $this->Url->build(['action' => 'analyse']),
    'options' => $this->Url->build(['action' => 'getOptions']),
    'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
