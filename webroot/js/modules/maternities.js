(() => {
    'use strict';

    $(function () {
        AttendanceInputs.init([
            ['code', 'Mã hồ sơ', 110], ...AttendanceInputs.employeeColumns,
            ['date_start', 'Bắt đầu nghỉ', 178], ['date_end', 'Kết thúc dự kiến', 178],
            ['date_end_real', 'Kết thúc thực tế', 178]
        ]);
    });
})();
