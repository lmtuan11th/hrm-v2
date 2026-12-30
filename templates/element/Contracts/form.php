<?php
$groups = [
    'Thông tin hợp đồng' => [
        ['contract_no', 'Số hợp đồng', 'text', true, 100],
        ['contract_type_id', 'Loại hợp đồng', 'contract_types', true],
        ['code', 'Mã hợp đồng', 'text', false, 32],
    ],
    'Nhân viên và công việc' => [
        ['employee_id', 'Nhân viên', 'employee', true],
        ['work_history_id', 'Quá trình công tác', 'work_histories'],
    ],
    'Thời hạn và hiệu lực' => [
        ['date_start', 'Ngày hiệu lực', 'date', true],
        ['date_end', 'Ngày kết thúc', 'date'],
        ['status', 'Trạng thái', 'text', false, 32],
    ],
    'Thông tin ký kết' => [
        ['employee_signed_id', 'Người ký', 'employee'],
        ['date_signed', 'Ngày ký', 'date'],
    ],
    'Ghi chú và tài liệu' => [
        ['description', 'Ghi chú', 'textarea', false, 100],
        ['file_attached', 'Tệp đính kèm (tham chiếu)', 'text', false, 500],
    ],
];
?>
<div class="employee-tab-strip">
    <ul class="nav nav-tabs contract-tabs employee-profile-tabs" role="tablist" aria-label="Thông tin hợp đồng">
        <li class="nav-item" role="presentation">
            <button type="button" id="contractTermsTab" class="nav-link active" data-bs-toggle="tab"
                    data-bs-target="#contractTerms" role="tab" aria-controls="contractTerms" aria-selected="true">
                <i class="feather icon-file-text employee-tone-teal" aria-hidden="true"></i> Thông tin hợp đồng
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="contractSalaryTab" class="nav-link" data-bs-toggle="tab"
                    data-bs-target="#contractSalary" role="tab" aria-controls="contractSalary" aria-selected="false">
                <i class="feather icon-credit-card employee-tone-amber" aria-hidden="true"></i> Lương và phụ cấp
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="contractAppendicesTab" class="nav-link" data-bs-toggle="tab"
                    data-bs-target="#contractAppendices" role="tab" aria-controls="contractAppendices" aria-selected="false">
                <i class="feather icon-layers employee-tone-indigo" aria-hidden="true"></i> Phụ lục hợp đồng
            </button>
        </li>
    </ul>
</div>
<div class="tab-content">
    <section class="tab-pane show active" id="contractTerms" role="tabpanel" aria-labelledby="contractTermsTab">
        <?php foreach ($groups as $title => $fields): ?>
            <section class="employee-field-group">
                <h3><?= h($title) ?></h3>
                <div class="employee-fields<?= count($fields) === 2 ? ' contract-pair' : '' ?>">
                    <?php foreach ($fields as $definition): ?>
                        <?= $this->element('Contracts/field', ['prefix' => 'Contract', 'definition' => $definition]) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </section>
    <section class="tab-pane" id="contractSalary" role="tabpanel" aria-labelledby="contractSalaryTab">
        <?= $this->element('Contracts/salary', ['prefix' => 'Contract']) ?>
    </section>
    <section class="tab-pane" id="contractAppendices" role="tabpanel" aria-labelledby="contractAppendicesTab">
        <?php if ($detailPermissions): ?>
            <?php if ($detailPermissions['create']): ?>
                <div class="mb-3">
                    <button type="button" class="crud-btn crud-btn-primary" id="addAppendixContract">
                        <i class="feather icon-plus" aria-hidden="true"></i> Thêm phụ lục
                    </button>
                </div>
            <?php endif; ?>
            <?= $this->element('common/grid_container', ['gridId' => 'gridAppendices']) ?>
        <?php elseif ($formMode === 'add'): ?>
            <p class="text-muted mb-0">Lưu hợp đồng trước khi thêm phụ lục.</p>
        <?php else: ?>
            <p class="text-muted mb-0">Bạn chưa có quyền xem phụ lục của hợp đồng.</p>
        <?php endif; ?>
    </section>
</div>
