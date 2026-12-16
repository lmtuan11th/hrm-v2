(() => {
    'use strict';

    $(function () {
        AttendanceInputs.init([
            ['code', 'Mã hồ sơ', 110], ...AttendanceInputs.employeeColumns,
            ['date_start', 'Bắt đầu', 178], ['date_end', 'Kết thúc', 178],
            ['early_type', 'Hình thức áp dụng', 165], ['pregnancy_type', 'Mã loại chế độ', 145]
        ]);
    });
})();
