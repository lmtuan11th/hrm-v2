<fieldset>
    <legend class="h6 mb-3">Thông tin và phạm vi áp dụng</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã chính sách', 'text', 32, true],
            'policy_name' => ['Tên chính sách', 'text', 100, true],
            'org_structure_id' => ['Đơn vị áp dụng', 'organization', 'org_structures'],
            'att_grade_type_id' => ['Phương thức công', 'reference', 'att_grade_types'],
            'date_effective' => ['Ngày bắt đầu áp dụng', 'date', null, true],
            'is_active' => ['Đang sử dụng', 'boolean', null],
        ] as $field => $definition): ?>
            <?php if ($definition[1] === 'organization'): ?>
                <?= $this->element('DutyPolicies/unit', ['id' => 'DutyPolicy-' . $field, 'filter' => false]) ?>
            <?php else: ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyPolicy', 'field' => $field, 'definition' => $definition,
            ]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-2 mt-2">
    <legend class="h6 mb-3 float-none w-auto pe-2">Khung giờ trực</legend>
    <div class="row">
        <?php foreach ([
            'morning_start' => ['Sáng bắt đầu', 'time', null],
            'morning_end' => ['Sáng kết thúc', 'time', null],
            'afternoon_start' => ['Chiều bắt đầu', 'time', null],
            'afternoon_end' => ['Chiều kết thúc', 'time', null],
            'night_start' => ['Đêm bắt đầu', 'time', null],
            'night_end' => ['Đêm kết thúc', 'time', null],
            'night_end_next_day' => ['Đêm kết thúc ngày hôm sau', 'boolean', null],
        ] as $field => $definition): ?>
            <?php if ($definition[1] === 'organization'): ?>
                <?= $this->element('DutyPolicies/unit', ['id' => 'DutyPolicy-' . $field, 'filter' => false]) ?>
            <?php else: ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyPolicy', 'field' => $field, 'definition' => $definition,
            ]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-2 mt-2">
    <legend class="h6 mb-3 float-none w-auto pe-2">Quy tắc xử lý</legend>
    <div class="row">
        <?php foreach ([
            'auto_suggest_rest' => ['Gợi ý ra trực sau khi duyệt trực đêm', 'boolean', null],
            'default_rest_type' => ['Ra trực mặc định', 'enum', \App\Service\DutyFields::LABELS['rest']],
            'overtime_handling' => ['Xử lý tăng ca', 'enum', \App\Service\DutyFields::LABELS['overtime'], true],
            'description' => ['Ghi chú', 'textarea', 500],
        ] as $field => $definition): ?>
            <?php if ($definition[1] === 'organization'): ?>
                <?= $this->element('DutyPolicies/unit', ['id' => 'DutyPolicy-' . $field, 'filter' => false]) ?>
            <?php else: ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyPolicy', 'field' => $field, 'definition' => $definition,
            ]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</fieldset>
