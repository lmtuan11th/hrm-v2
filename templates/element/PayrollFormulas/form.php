<?php
declare(strict_types=1);

use App\Service\Payroll\PayrollFormulaEngine;

$types = array_combine(PayrollFormulaEngine::TYPES, PayrollFormulaEngine::TYPES);
$sections = [
    'Thông tin chung' => [
        'code' => ['Mã công thức', 'text', 32, true],
        'formula_name' => ['Tên công thức', 'text', 500, true],
        'order_no' => ['Thứ tự tính', 'integer', null, true],
        'is_all_payroll_group' => ['Dùng chung', 'boolean', null, true],
        'payroll_group_id' => ['Nhóm lương', 'reference', 'payroll_group_id'],
        'formula_type' => ['Kiểu kết quả', 'enum', $types, true],
        'description' => ['Ghi chú', 'textarea', 1000],
    ],
    'Nội dung công thức' => [
        'formula' => ['Biểu thức', 'textarea', 1000, true],
    ],
    'Lấy dữ liệu kỳ trước' => [
        'is_get_back' => ['Lấy kỳ trước', 'boolean', null],
        'month_get_back' => ['Số tháng lùi', 'integer', null],
    ],
    'Lưu kết quả và hiển thị' => [
        'is_save_payroll' => ['Lưu kết quả', 'boolean', null],
        'is_bonus' => ['Thành phần thưởng', 'boolean', null],
        'statistic_type' => ['Kiểu thống kê', 'text', 32],
        'payslip_is_visible' => ['Hiển thị phiếu lương', 'boolean', null],
        'payslip_is_bold' => ['In đậm', 'boolean', null],
        'payslip_order_no' => ['Thứ tự trên phiếu', 'integer', null],
        'payslip_tab_index' => ['Chỉ số tab', 'integer', null],
    ],
];
?>
<?php foreach ($sections as $title => $definitions) : ?>
    <section class="mb-3 border-bottom pb-2">
        <h6><?= h($title) ?></h6>
        <div class="row">
            <?php foreach ($definitions as $field => $definition) : ?>
                <?= $this->element('AttendanceConfiguration/field', [
                    'prefix' => 'PayrollFormulas', 'field' => $field, 'definition' => $definition,
                ]) ?>
            <?php endforeach; ?>
        </div>
        <?php if (isset($definitions['is_bonus'])) : ?>
            <p class="text-muted">Bảng thưởng dùng các phần tử có chọn Thành phần thưởng.
                Chọn Lưu kết quả cho đúng một tổng thưởng kiểu số. Trong lương tháng, dùng ProductBonus
                để nhận khoản thưởng đã lưu theo kỳ.</p>
        <?php endif; ?>
        <?php if (isset($definitions['formula'])) : ?>
            <p data-prior-hint hidden>Nhập một mã đã bật lưu kết quả, ví dụ [LUONG_CONG].</p>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="crud-btn crud-btn-primary" data-check>Kiểm tra công thức</button>
                <?php if ($canTest) : ?>
                    <button type="button" class="crud-btn crud-btn-outline" data-trial>Chạy thử</button>
                <?php endif; ?>
            </div>
            <?= $this->element('PayrollFormulas/trial') ?>
            <details class="mt-3" data-help>
                <summary>Phần tử, hàm và công thức mẫu</summary>
                <div class="row g-2 my-2">
                    <div class="col-12 col-md-5">
                        <input type="search" class="crud-input" placeholder="Tìm mã hoặc tên phần tử"
                               aria-label="Tìm mã hoặc tên phần tử" data-search-variable>
                    </div>
                    <div class="col-12 col-md-4">
                        <select class="form-select" aria-label="Nhóm phần tử" data-variable-group></select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="historyIndex">Mốc lương</label>
                        <input id="historyIndex" type="number" class="crud-input" min="1" max="2147483647"
                               value="1" data-history-index>
                    </div>
                </div>
                <p class="text-warning" data-warnings></p>
                <div class="overflow-auto" style="max-height: 300px" data-variables></div>
                <h6 class="mt-3">Hàm</h6>
                <div data-functions></div>
                <h6 class="mt-3">Ví dụ kỹ thuật</h6>
                <div data-samples></div>
            </details>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
