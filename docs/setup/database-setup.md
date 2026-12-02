# Tích hợp database hiện có của HRM V2

Phương án mặc định `EXISTING_DATABASE_REUSE` dùng database `hrm` của HRM V1. Giữ Core, Users–Employees, 72 bảng nghiệp vụ, danh mục, cấu hình và dữ liệu tại chỗ. [Quyết định kiến trúc](../migration/database-reuse-decision.md)

## Thứ tự áp dụng

1. Xác nhận XAMPP local, hostname TCP loopback, port, môi trường và tài khoản chỉ đọc cho `hrm`. Datasource hiệu lực V2 hiện chọn `hrm` nhưng hostname không phải loopback. Dừng kiểm tra tại điểm này cho tới khi xác nhận endpoint local và dùng cấu hình kết nối tương ứng do người vận hành cung cấp.
2. Đối chiếu cấu hình PHP, DSN và biến môi trường. Chạy [guard datasource](installation.md#kiểm-tra-kết-nối-ứng-dụng). Đích runtime phải là `hrm` trên server local đã chốt. Đối chiếu schema, tài khoản và mã quyền bằng SELECT/metadata theo [checklist reuse](../migration/database-reuse-checklist.md).
3. Giữ DB user chỉ đọc khi thử login bằng tài khoản hiện tại. Menu Demo yêu cầu có bảng, mã quyền và quyền hữu hiệu. Chỉ thử xem trang đã xác minh, không thử edit/reset/gán quyền trên `hrm`. [Tương thích Core](../migration/system-core-compatibility-review.md)
4. Chuẩn bị test datasource độc lập nếu cần thử ghi. Duyệt backup, restore, quyền ghi và một ứng dụng ghi cho từng luồng trước khi đưa V2 vào sử dụng chung. [Kế hoạch](../migration/migration-plan.md)

Trong Navicat, mở connection TCP loopback và chọn `hrm`, rồi mở Query để chạy kiểm tra chỉ đọc. Với CLI XAMPP, nhập account SELECT được cấp và dùng port đã xác nhận.

```powershell
$hrmReadAccount = Read-Host 'Tài khoản DB chỉ đọc'
& 'C:/xampp8_2/mysql/bin/mysql.exe' --no-defaults --protocol=TCP --host=127.0.0.1 --port=3306 --user=$hrmReadAccount --password --default-character-set=utf8mb4 --skip-reconnect --database=hrm
```

## Liên kết Users–Employees

Giữ `users.employee_id BIGINT UNSIGNED NULL` với unique `uq_users_employee`. `employees.id` là INT có dấu, và snapshot không có FK cho liên kết này. Core V2 có thể đọc account và cập nhật các field biệt lập đã cho phép mà không cần association Employees. Kiểm round-trip trên test DB. Gán/gỡ, phạm vi quản trị và xử lý hồ sơ nghỉ việc/xóa mềm cần phê duyệt. [Review chi tiết](../migration/system-core-compatibility-review.md#tài-khoản-và-liên-kết-nhân-viên)

## Backup và môi trường test

Trước mọi thay đổi được duyệt, xác nhận server và schema local bằng guard. Dùng tài khoản backup được cấp và lưu bản sao ở thư mục bảo vệ ngoài repo. Với InnoDB, có thể dùng XAMPP `mysqldump` ở chế độ `--single-transaction --quick` trong cửa sổ không có DDL. Ghi nhận engine thật, version, checksum, cách restore và phạm vi trigger/routine/event. Nếu có engine phi giao dịch, chọn cách snapshot phù hợp với người vận hành.

```powershell
$hrmBackupAccount = Read-Host 'Tài khoản backup local'
$hrmBackupPath = Read-Host 'Đường dẫn file backup được bảo vệ ngoài repo'
& 'C:/xampp8_2/mysql/bin/mysqldump.exe' --no-defaults --protocol=TCP --host=127.0.0.1 --port=3306 --user=$hrmBackupAccount --password --default-character-set=utf8mb4 --single-transaction --quick --skip-add-drop-table --triggers --routines --events --result-file=$hrmBackupPath hrm
if ($LASTEXITCODE -ne 0) { throw 'Backup chưa thành công' }
```

Kiểm quyền backup các loại object cần bảo toàn, checksum và thử restore chỉ trên instance/schema test độc lập đã xác nhận. Tách bản sao phục hồi khỏi fixture ứng dụng và dùng dữ liệu tổng hợp hoặc khử định danh được duyệt cho kiểm thử. Cấp `DATABASE_TEST_URL` trỏ `hrm_v2_test`, xác minh user test và tên schema trước khi chạy suite ghi. Không chạy scheduler/event trên bản sao đang thử. [Checklist](../migration/database-validation-checklist.md)

Phase 3.5 thấy cấu hình test hiệu lực chọn tên khác `hrm` và `hrm_v2_test`. Datasource này chưa được xác minh là môi trường test độc lập. Dùng bộ PHPUnit ngoại tuyến trong khi chờ cấp hoặc xác minh đích test. [Tổng kết Phase 3](../migration/phase-03-acceptance-summary.md)

## Tạo quản trị đầu tiên

Phương án reuse dùng tài khoản đang có. Nếu có ADMIN active có thể login, giữ nguyên account và grant. Kiểm các mã bảo vệ và quyền hữu hiệu qua truy vấn chỉ đọc. Admin mới và quy trình khôi phục tài khoản cần phê duyệt riêng. Helper `bin/create-starter-admin.php` thuộc fresh/test và không nằm trong luồng reuse.

## Fresh Database Installation

Phương án tùy chọn tương lai được giữ tại [hồ sơ bộ cài](../migration/phase-03-04-installation-review.md). Các file `hrm_v2_dev_*.sql`, `starter_system*.sql`, schema nghiệp vụ trích dump, Demo và seed quyền chuẩn bị trước đây dành cho schema fresh hoặc test được duyệt. `hrm.sql` có DROP TABLE và dùng để tham chiếu. Các verify cũ dùng tên fresh và số lượng seed; phép kiểm cho `hrm` nằm trong [checklist reuse](../migration/database-reuse-checklist.md).
