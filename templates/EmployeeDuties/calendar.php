<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script(['common/employee-lookup', 'modules/duty-calendar'], ['block' => true]);
?>
<div class="crud-page" id="pageDutyCalendar">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
        'canCreate' => false,
    ]) ?>
    <div class="crud-card p-3">
        <form id="formDutyCalendar" class="row align-items-end">
            <div class="col-12 col-sm-4 col-lg-3 crud-field">
                <label for="dutyCalendarMonth">Tháng</label>
                <input id="dutyCalendarMonth" name="month" class="crud-input" type="month" value="<?= h($month) ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-4 crud-field">
                <label id="dutyCalendarEmployee-label">Nhân viên</label>
                <?= $this->element('common/employee_lookup', ['id' => 'dutyCalendarEmployee', 'required' => false]) ?>
            </div>
            <div class="col-12 col-lg-auto crud-field d-flex gap-2">
                <button type="submit" class="crud-btn crud-btn-primary">Xem lịch</button>
                <a class="crud-btn crud-btn-outline" href="<?= h($this->Url->build(['action' => 'index'])) ?>">Danh sách</a>
            </div>
        </form>
        <p role="status" id="dutyCalendarStatus"></p>
        <div class="table-responsive">
            <table id="dutyCalendarTable" class="table table-bordered table-sm align-middle mb-0" hidden>
                <thead></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<script id="DutyCalendarConfig" type="application/json">
<?= json_encode([
    'dataUrl' => $this->Url->build(['action' => 'getCalendar']),
    'listUrl' => $this->Url->build(['action' => 'index']),
    'lookupUrl' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    'statuses' => \App\Service\DutyFields::LABELS['status'],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
