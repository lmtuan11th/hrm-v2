<?php
declare(strict_types=1);

$base = $employeeFilter ? ['employee_id' => ['Nhân viên', 'employee', null]] : [];
$filters = $base + $extra + [
    'date_from' => ['Từ ngày', 'date', null],
    'date_to' => ['Đến ngày', 'date', null],
    'period' => ['Hiệu lực hôm nay', 'enum', $periodOptions],
];
?>
<div class="row gx-3">
    <?php if ($employeeFilter) : ?>
        <div class="crud-field col-12 col-sm-6 col-lg-4">
            <label id="attendanceUnit-label">Đơn vị hiện tại</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'attendanceUnit',
                'field' => 'org_structure_id',
                'multiple' => false,
            ]) ?>
        </div>
    <?php endif; ?>
    <?php foreach ($filters as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'InputFilter',
            'field' => $field,
            'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
