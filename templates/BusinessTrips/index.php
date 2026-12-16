<?php
declare(strict_types=1);

use App\Model\Table\BusinessTripsTable;

echo $this->element('AttendanceInputs/page', [
    'module' => 'BusinessTrips',
    'slug' => 'business-trips',
    'label' => 'công tác',
    'description' => 'Chỉ chuyến đã duyệt có đủ thời gian thực tế mới được tính công. '
        . 'Danh sách dùng thời gian dự kiến nếu chưa có thời gian thực tế.',
    'labels' => ['status' => [BusinessTripsTable::APPROVED => 'Đã duyệt']],
    'people' => BusinessTripsTable::PEOPLE,
]);
