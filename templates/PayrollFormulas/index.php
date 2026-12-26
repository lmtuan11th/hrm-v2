<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollFormulas',
    'scriptName' => 'payroll-formulas',
    'searchPlaceholder' => 'Tìm mã hoặc tên công thức…',
    'hasFilters' => true,
    'hasReferences' => true,
    'columns' => [
        ['order_no', 'Thứ tự tính', 100, 'number'],
        ['code', 'Mã công thức', 165, 'text'],
        ['formula_name', 'Tên công thức', 210, 'text'],
        ['payroll_group_id_label', 'Nhóm lương', 150, 'text'],
        ['is_all_payroll_group', 'Dùng chung', 110, 'boolean'],
        ['formula_type', 'Kiểu kết quả', 120, 'text'],
        ['formula', 'Công thức', 300, 'text'],
        ['is_save_payroll', 'Lưu kết quả', 110, 'boolean'],
        ['payslip_is_visible', 'Hiển thị phiếu lương', 165, 'boolean'],
    ],
]);
if ($canTest) : ?>
    <div class="modal fade crud-modal" id="payrollTrial" tabindex="-1" aria-labelledby="trialTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="trialTitle" class="modal-title">Chạy thử bộ công thức</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <?= $this->element('AttendanceConfiguration/field', [
                            'prefix' => 'PayrollTrial', 'field' => 'payroll_group_id',
                            'definition' => ['Nhóm lương', 'reference', 'payroll_group_id', true],
                        ]) ?>
                    </div>
                    <button type="button" class="crud-btn crud-btn-primary" data-check>Kiểm tra bộ công thức</button>
                    <?= $this->element('PayrollFormulas/trial') ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
