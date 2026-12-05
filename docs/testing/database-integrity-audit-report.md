# Phase 16.4 — Database integrity audit test report

Audit theo source V2 66693f0, V1 a762abf, Starter v1.0.0. Không mở datasource runtime hay SQL Server. Snapshot MySQL 8.4.13. SQL Server ingress và MySQL version hiệu lực NOT_TESTED.

| Kiểm tra | Kết quả | Phạm vi |
| --- | --- | --- |
| PHP syntax | 282/282 PASS, 0 lỗi | src/ và tests/ tracked |
| Table/Entity initialization | 60/60 PASS, 117 khai báo association | CakePHP locator riêng. 0 alias đăng ký, driver SQLite chưa mở kết nối trong probe |
| DDL và mapping | 79 bảng/1.453 cột snapshot · 77/1.422 trong scope · 240 quan hệ xác minh hai đầu | DDL snapshot, Currencies tách riêng, literal và các logic đã review |
| PHPUnit 10.5.66 | **238 passed / 238 total, 2.874 assertions, 0 failed, 0 errors, 0 skipped** | PHP 8.2.12, suite mặc định, in-process HTTP, SQLite :memory: và mock. pdo_mysql được nạp cho các ca biên dịch SQL đã đối chiếu. Không có MySQL target được đăng ký |
| SQL 16.4, bảng dữ liệu | 200/200 statement thực thi ngoại tuyến trên SQLite tổng hợp | 52 references mới, 58 business keys, 90 quality SELECT. Hạ tầng query_only, chỉ PDO SQLite, hàm thời gian/chuỗi SQL được mô phỏng |
| SQL 16.4, metadata | 6/6 rà cú pháp và cấu trúc tĩnh | Các mục INFORMATION_SCHEMA và session MySQL chưa chạy |
| SQL Phase 9 dùng lại | 6 statement SQLite PASS, tổng cộng 11 assertions SQL fixture qua hai bộ | EXTRACT YEAR_MONTH ở Phase 9 được mô phỏng. Kiểm duplicate header, parent NULL/0/missing/archive và chu kỳ tổ chức bằng dữ liệu tự tạo |
| Runtime metadata | NOT_TESTED · BLOCKED | Config default MySQL non-loopback hrm, chưa xác minh endpoint và quyền đọc |
| Runtime data/SQL Server | NOT_TESTED · BLOCKED | 0 query runtime. Chưa có số orphan/duplicates/invalid links thực |
| Integration MySQL/MariaDB | NOT_TESTED · BLOCKED | Test alias không trỏ hrm_v2_test. Chưa thử cross-version write/reads, DECIMAL, sql_mode và locking |

Lượt PHPUnit đầu đọc fixture thiếu extension Zip nên 1 ca skip. Lượt cuối nạp Zip cho DOCX test phát hiện trước đó và chạy đủ 238 ca. Không đổi dependencies. Suite ghi vào SQLite in-memory. Các ca khóa MySQL chỉ compile/mock.

Lệnh dùng từ root V2, có sẵn PHP và packages repo.

```powershell
& C:/xampp8_2/php/php.exe -n -d extension_dir=C:/xampp8_2/php/ext `
    -d extension=openssl -d extension=intl -d extension=mbstring `
    -d extension=pdo_sqlite -d extension=pdo_mysql -d extension=fileinfo `
    -d extension=gd -d extension=zip -d allow_url_fopen=0 `
    -d disable_functions=fsockopen,pfsockopen,stream_socket_client,socket_create,socket_connect,curl_exec `
    vendor/phpunit/phpunit/phpunit --configuration phpunit.xml.dist `
    --do-not-cache-result --colors=never --display-skipped
```

[Findings](database-integrity-findings.md) · [Duplicate và orphan](database-duplicate-orphan-report.md) · [Read-only SQL](../../data/audit/README.md).
