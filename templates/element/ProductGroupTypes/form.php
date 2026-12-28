<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'product_group_type_name' => ['Tên loại nhóm sản phẩm', 'text', 50, true],
    'product_group_type' => ['Phân loại', 'text', 32],
    'formula_work_day' => ['Công thức công', 'textarea', 2000],
    'formula_amount' => ['Công thức tiền 1', 'textarea', 1000],
    'formula_amount2' => ['Công thức tiền 2', 'textarea', 1000],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductGroupTypes', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
<details>
    <summary>Biến và công thức phân bổ nhóm</summary>
    <p>Chọn Full để phân bổ hết quỹ hoặc Partial để theo dõi chênh lệch.</p>
    <p>PaidWorkDay là công hưởng lương đã lưu. PersonalRate là hệ số thành viên.
        FinalResult và Point là điểm KPI nhập theo nhóm.</p>
    <p>Ví dụ công quy đổi (trọng số) <code>PaidWorkDay * PersonalRate</code></p>
    <p>Ví dụ quỹ 1 <code>SalaryBudget * ConversedWorkHours / TotalConversedWorkHours</code></p>
    <p>Quỹ 2 dùng SalaryBudget2. AmountSalary là kết quả quỹ 1.
        ConversedWorkHours là trọng số cá nhân, TotalConversedWorkHours là tổng trọng số cả nhóm.</p>
</details>
