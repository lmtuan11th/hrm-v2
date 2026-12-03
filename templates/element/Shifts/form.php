<fieldset>
    <legend class="h6 mb-3">Thông tin ca</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã ca', 'text', 32, true],
            'shift_name' => ['Tên ca', 'text', 100, true],
            'statistic_code' => ['Mã thống kê', 'text', 32],
            'work_hours' => ['Giờ làm', 'decimal', 10],
            'paid_hours' => ['Giờ tính công', 'decimal', 10],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Shift', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Thời gian ca và cửa nhận log</legend>
    <div class="row">
        <?php foreach ([
            'time_start' => ['Bắt đầu ca', 'time', null, true],
            'time_end' => ['Kết thúc ca', 'time', null, true],
            'before_hours' => ['Nhận log trước ca (giờ)', 'decimal', 10],
            'after_hours' => ['Nhận log sau ca (giờ)', 'decimal', 10],
            'break_time_start' => ['Bắt đầu nghỉ giữa ca', 'time', null],
            'break_time_end' => ['Kết thúc nghỉ giữa ca', 'time', null],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Shift', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Ca đêm và thai kỳ</legend>
    <div class="row">
        <?php foreach ([
            'night_shift_start' => ['Bắt đầu khung đêm', 'time', null],
            'night_shift_end' => ['Kết thúc khung đêm', 'time', null],
            'is_night_shift' => ['Ca đêm', 'boolean', null],
            'first_half_as_full' => ['Quy đổi nửa đầu ca', 'boolean', null],
            'pregnancy_type' => ['Mã xử lý thai kỳ', 'text', 32],
            'pregnancy_priority' => ['Ưu tiên rule thai kỳ của ca', 'boolean', null],
            'color_shift' => ['Mã màu', 'text', 32],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Shift', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
