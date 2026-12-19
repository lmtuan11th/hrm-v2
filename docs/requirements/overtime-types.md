# Loại tăng ca

## Phạm vi đã triển khai

Trang `/overtime-types` thuộc Chấm công → Cấu hình chấm công. Danh sách dùng phân trang phía server 50 dòng, tìm mã hoặc tên, lọc theo nhóm và phương thức chi trả. Modal dùng chung cho xem, thêm và sửa. Xóa mềm sau khi kiểm tra tham chiếu.

- [Schema](../migration/database-schema-evidence.md#overtime_types) và [hướng dẫn từng cột, cấu hình, tính và đối soát](../architecture/overtime-calculation-guide.md).
- Quyền `overtime_types.view`, `overtime_types.create`, `overtime_types.edit`, `overtime_types.delete` độc lập với quyền đăng ký. [Danh mục quyền](../../data/overtime_types_permissions.sql) chờ áp dụng theo môi trường.
- [Table](../../src/Model/Table/OvertimeTypesTable.php) yêu cầu mã và tên khi tạo. PUT chỉ kiểm tra trường gửi lên, giữ nguyên dữ liệu cũ còn lại. Mã trùng trả 409 `DUPLICATE_CODE`. Lỗi validation trả 422. Tỷ lệ không âm, tối đa 6 chữ số nguyên và 4 chữ số thập phân.
- [Overtimes](../../src/Model/Table/OvertimesTable.php) tham chiếu bốn lần theo ID. Các kết quả dùng 4 nhóm ở chi tiết và 8 nhóm ở bảng tổng. Chặn xóa khi một trong các cột còn tham chiếu đang dùng.

## Nghiệm thu

Chạy riêng [kiểm thử patchEntity](../../tests/smoke/overtime-types-patch.php) trên SQLite trong bộ nhớ để kiểm tra lần tạo validator đầu tiên, trước khi nạp các enum qua giao diện. Trên Windows PHP 8.2.0 ZTS với Xdebug 3.5.3, đã tái hiện tiến trình dừng với mã `0xC0000409` khi gọi `cases()` trong luồng này. Hai enum OT dùng [ReflectionEnum](../../src/Enum/OvertimeEnumOptionsTrait.php) để đọc chính các case đã khai báo. Hai lệnh sau chỉ đặt cấu hình cho tiến trình kiểm thử. Cả hai phải in `OvertimeTypes patchEntity OK` và trả mã thoát 0.

```powershell
php -d xdebug.mode=off tests/smoke/overtime-types-patch.php
php -d xdebug.mode=debug -d xdebug.start_with_request=no tests/smoke/overtime-types-patch.php
```

[OvertimeTypesTest](../../tests/TestCase/Controller/OvertimeTypesTest.php) kiểm tra phân quyền, trang thứ hai, lọc 0, validation, mã trùng, PUT, tham chiếu và xóa mềm. [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) kiểm tra lựa chọn, cập nhật và loại lịch sử. Xem [kiểm thử báo cáo](../testing/attendance-timesheet-report.md). Cần kiểm tra trên MySQL được phép ghi với collation thực tế và các writer đồng thời.
