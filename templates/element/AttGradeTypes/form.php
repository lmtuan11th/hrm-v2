<fieldset>
    <legend class="h6 mb-3">Thông tin chung</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã phương thức', 'text', 32, true],
            'att_grade_name' => ['Tên phương thức', 'text', 100, true],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'AttGradeType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Chu kỳ và cách tính</legend>
    <div class="row">
        <?php foreach ([
            'w_from' => ['Bắt đầu kỳ công (ngày)', 'period', null],
            'w_end' => ['Kết thúc kỳ công (ngày)', 'period', null],
            'l_from' => ['Bắt đầu kỳ phép (ngày)', 'period', null],
            'l_end' => ['Kết thúc kỳ phép (ngày)', 'period', null],
            'ot_from' => ['Bắt đầu kỳ tăng ca (ngày)', 'period', null],
            'ot_end' => ['Kết thúc kỳ tăng ca (ngày)', 'period', null],
            'w_closed' => ['Ngày chốt công', 'integer', null],
            'w_deposit' => ['Ngày tạm tính công', 'integer', null],
            'method_count_type' => ['Cách tính công', 'enum', ['Addition' => 'Cộng công', 'Subtraction' => 'Trừ công']],
            'tracking_method_type' => ['Ghi nhận công', 'enum', ['InOut' => 'Có quẹt thẻ', 'NoInOut' => 'Không quẹt thẻ']],
            'min_work_day' => ['Công tối thiểu', 'decimal', 10],
            'is_overtime' => ['Áp dụng tăng ca', 'boolean', null],
            'std_work_day' => ['Biểu thức công chuẩn', 'textarea', 1000],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'AttGradeType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Phép năm</legend>
    <div class="row">
        <?php foreach ([
            'annual_leave_on_year' => ['Phép năm (ngày)', 'decimal', 10],
            'annual_seniority_year' => ['Mốc thâm niên (năm)', 'decimal', 10],
            'annual_seniority_type' => ['Mã quy tắc thâm niên', 'text', 32],
            'annual_advance_no' => ['Phép ứng trước (ngày)', 'decimal', 10],
            'is_annual_probation' => ['Tính phép trong thử việc', 'boolean', null],
            'annual_is_advance' => ['Cho phép ứng trước', 'boolean', null],
            'annual_leave_formula' => ['Công thức phép năm', 'textarea', 1000],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'AttGradeType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Ca mặc định theo thứ</legend>
    <div class="row">
        <?php foreach ([
            'shift_monday_id' => ['Thứ hai', 'reference', 'shifts'],
            'shift_tuesday_id' => ['Thứ ba', 'reference', 'shifts'],
            'shift_wednesday_id' => ['Thứ tư', 'reference', 'shifts'],
            'shift_thursday_id' => ['Thứ năm', 'reference', 'shifts'],
            'shift_friday_id' => ['Thứ sáu', 'reference', 'shifts'],
            'shift_saturday_id' => ['Thứ bảy', 'reference', 'shifts'],
            'shift_sunday_id' => ['Chủ nhật', 'reference', 'shifts'],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'AttGradeType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Ngoại lệ và công thức</legend>
    <div class="row">
        <?php foreach ([
            'miss_in_out_leave_id' => ['Loại phép khi thiếu IN/OUT', 'reference', 'leave_types'],
            'pregnant_leave_id' => ['Loại phép thai sản', 'reference', 'leave_types'],
            'business_leave_id' => ['Loại phép công tác', 'reference', 'leave_types'],
            'holiday_leave_id' => ['Loại phép ngày lễ', 'reference', 'leave_types'],
            'late_min_formular' => ['Công thức làm tròn trễ (phút)', 'textarea', 300],
            'early_min_formular' => ['Công thức làm tròn sớm (phút)', 'textarea', 300],
            'night_shift_formular' => ['Công thức phút ca đêm', 'textarea', 300],
            'paid_work_day_formula' => ['Công thức công hưởng lương theo ngày', 'textarea', 500],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'AttGradeType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
