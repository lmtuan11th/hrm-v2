<?php
declare(strict_types=1);

$groups = [
    'Thông tin chung' => [
        'employee_id' => ['Nhân viên', 'employee'],
        'employee_code' => ['Mã nhân viên', 'snapshot'],
        'code' => ['Mã lịch sử', 'text', 32],
        'date_effective' => ['Ngày hiệu lực', 'date'],
        'date_expiry' => ['Ngày hết hiệu lực', 'date'],
    ],
    'Công tác' => [
        'org_structure_id' => ['Đơn vị công tác', 'tree'],
        'location_id' => ['Địa điểm làm việc'],
        'position_id' => ['Vị trí công tác'],
        'job_title_id' => ['Chức danh công việc'],
        'employee_type_id' => ['Loại nhân viên'],
        'employee_group_id' => ['Nhóm nhân viên'],
        'employee_level_id' => ['Cấp bậc nhân viên'],
        'direct_supervisor_id' => ['Quản lý trực tiếp', 'employee'],
        'senior_manager_id' => ['Quản lý cấp cao', 'employee'],
    ],
    'Công và lương' => [
        'att_grade_type_id' => ['Phương thức tính công'],
        'payroll_table_id' => ['Bảng lương áp dụng'],
        'payroll_group_id' => ['Nhóm tính lương'],
        'cost_center_id' => ['Trung tâm chi phí'],
    ],
    'Lao động' => [
        'labor_type_id' => ['Loại lao động'],
        'labor_form_id' => ['Hình thức lao động'],
        'job_rotation_type' => ['Mã loại điều chuyển', 'number', 10],
    ],
    'Nghỉ việc' => [
        'date_quit' => ['Ngày nghỉ việc', 'date'],
        'reason_resign_id' => ['Lý do nghỉ việc'],
        'other_reason_resign' => ['Lý do khác', 'memo', 500],
    ],
    'Thông tin bổ sung' => ['description' => ['Ghi chú', 'memo', 100]],
];
?>
<p id="historySource" class="alert alert-info py-2" hidden></p>
<?php foreach ($groups as $title => $fields): ?>
    <fieldset class="mb-3">
        <legend class="h6 border-bottom pb-2"><?= h($title) ?></legend>
        <div class="row gx-3">
            <?php foreach ($fields as $field => $spec): ?>
                <?= $this->element('WorkHistories/field', [
                    'field' => $field, 'spec' => $spec, 'filter' => false,
                ]) ?>
            <?php endforeach; ?>
        </div>
    </fieldset>
<?php endforeach; ?>
