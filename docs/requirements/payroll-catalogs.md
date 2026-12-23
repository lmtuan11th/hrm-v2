# Payroll 01 — Danh mục lương

Nền `8158fd6` · đặc tả [Payroll catalogs](../prompts/prompt-phase-payroll-catalogs.md) · IMPLEMENTED / UAT_PENDING.

## Kiểm tra schema và phạm vi

23/12/2026, MySQL/MariaDB local `localhost:3306`, datasource hiệu lực `hrm`, chỉ SELECT metadata và thống kê. Đủ chín bảng theo DDL được cung cấp. Tái sử dụng payroll_tables, salary_ranks, salary_rank_details và currencies. PayrollTables dùng created_by/modified_by VARCHAR(32), SalaryRanks và SalaryRankDetails dùng user_create/user_update/date_create/date_update. Sáu bảng còn lại dùng created_by/modified_by INT UNSIGNED. Các cột tiền rank/detail và procedure đúng DECIMAL(20,4). Không chạy DDL hay ghi dữ liệu local. Chưa có 36 mã quyền mới trong danh mục.

Tham chiếu đã xác minh: payroll_tables từ employees, job_titles, work_histories; salary_ranks từ positions, contracts, appendix_contracts, salary_rank_details; salary_rank_details từ positions, contracts, appendix_contracts; products từ procedures; currencies từ products và procedures. Không tìm thấy đích D02_Export hay C07_Operation. Giữ nguyên export_id/operation_id trong dữ liệu lịch sử, chỉ đọc. Mã enum chưa có đặc tả đầy đủ được nhập chuỗi có giới hạn độ dài. Các danh mục dùng phạm vi toàn tổ chức theo quyền riêng.

## Checklist triển khai

| Thứ tự | Màn hình | Route | Tiến độ |
|---:|---|---|---|
| 1 | Bảng lương | /payroll-tables | Đã triển khai · HTTP/SQLite 1 bài, 40 xác nhận PASS · Chrome fixture PASS |
| 2 | Phương thức tính lương | /sal-grade-types | Đã triển khai · HTTP/SQLite 1 bài, 34 xác nhận PASS · Chrome fixture PASS |
| 3 | Ngạch lương | /salary-ranks | Đã triển khai · HTTP/SQLite 1 bài, 40 xác nhận PASS · Chrome fixture PASS |
| 4 | Chi tiết ngạch lương | /salary-rank-details | Đã triển khai · HTTP/SQLite 1 bài, 51 xác nhận PASS · Chrome fixture PASS |
| 5 | Phụ cấp thường xuyên | /usual-allowances | Đã triển khai · HTTP/SQLite 1 bài, 39 xác nhận PASS · Chrome fixture PASS |
| 6 | Phụ cấp không thường xuyên | /unusual-allowances | Đã triển khai · HTTP/SQLite 1 bài, 43 xác nhận PASS · Chrome fixture PASS |
| 7 | Loại nhóm sản phẩm | /product-group-types | Đã triển khai · HTTP/SQLite 1 bài, 39 xác nhận PASS · Chrome fixture PASS |
| 8 | Sản phẩm | /products | Đã triển khai · HTTP/SQLite 1 bài, 46 xác nhận PASS · Chrome fixture PASS |
| 9 | Đơn giá sản phẩm/công đoạn | /procedures | Đã triển khai · HTTP/SQLite 1 bài, 53 xác nhận PASS · Chrome fixture PASS |

Nghiệm thu ghi dữ liệu dùng SQLite cô lập. Nghiệm thu MySQL thực tế và áp dụng seed quyền chờ phê duyệt môi trường.

## Mốc 1 — Bảng lương

Tạo `PayrollTablesController`, `PayrollTablesTable`, `PayrollTable`, `PayrollTablesTablePolicy`, template và JS riêng; dùng `PayrollCatalogTable` (lưu danh mục lương, named lock riêng, quy tắc dữ liệu) và `PayrollCatalogUI` (GridCommon, CrudUI, FormCommon và các field jqx có sẵn). Đăng ký route, menu, API opt-in và bốn mã quyền trong `data/payroll_catalog_permissions.sql`. Kiểm tra xóa khi employees/job_titles/work_histories tham chiếu. Kiểm tra giữ export_id legacy khi sửa, audit username, mã trùng, phân trang, sort, form.

## Mapping field và quy tắc lưu

| Module | Bảng | Field nghiệp vụ ghi được |
|---|---|---|
| PayrollTables | `payroll_tables` | `code`, `payroll_table_name`, `description`. `export_id` chỉ đọc |
| SalGradeTypes | `sal_grade_types` | `code`, `sal_grade_type_name`, `description` |
| SalaryRanks | `salary_ranks` | `code`, `salary_rank_name`, `increase_year`, `description` |
| SalaryRankDetails | `salary_rank_details` | `code`, `salary_rank_id`, `salary_rank_detail_name`, `amount`, `amount2`, `amount_ins`, `rate_amount`, `rate_amount_ins`, `rank_type`, `description` |
| UsualAllowances | `usual_allowances` | `code`, `usual_allowance_name`, `allowance_type`, `method_payroll_type`, `formula_pit`, `formula`, `description` |
| UnusualAllowances | `unusual_allowances` | `code`, `unusual_allowance_name`, `allowance_type`, `is_add_to_hourly_rate`, `is_charge_pit`, `formula_pit`, `formula`, `description` |
| ProductGroupTypes | `product_group_types` | `code`, `product_group_type_name`, `product_group_type`, `formula_work_day`, `formula_amount`, `formula_amount2`, `description` |
| Products | `products` | `code`, `product_name`, `product_type`, `product_style`, `design_style`, `ranges`, `unit_price`, `currency_id`, `description` |
| Procedures | `procedures` | `code`, `product_id`, `unit_price`, `unit_price_currency_id`, `bonus_plan`, `formula_price`, `formula_amount1`, `date_effective`, `description`. `operation_id` chỉ đọc |

- Trường legacy audit dạng VARCHAR lưu username đã xác thực, với đúng tên cột của từng bảng. Sáu bảng audit INT UNSIGNED dùng ID người dùng từ AppController. Timestamp giữ ngày tạo và chỉ cập nhật ngày sửa theo convention. Bản ghi NULL/0 của cờ xóa legacy được đọc đầy đủ.
- Kiểm tra mã trùng trong các bản ghi còn hoạt động. Bảy danh mục dùng mã toàn danh mục. Chi tiết ngạch dùng `(salary_rank_id, code)`. Đơn giá/công đoạn dùng `(product_id, operation_id, date_effective, code)`, bao gồm phiên bản NULL. Hai phạm vi ghép được chọn theo yêu cầu phân biệt ngạch và thời điểm công đoạn, cần xác nhận trong UAT khi có dữ liệu legacy đầy đủ. Không bổ sung unique index hoặc thay đổi mã đang lưu. Thống kê local ghi nhận 0 nhóm mã trùng ở bảy bảng dùng mã toàn danh mục, một dòng ngạch, một dòng chi tiết và bảng procedures rỗng.
- Giữ DECIMAL(20,4) ở dạng chuỗi trong API, không chuyển amount/bonus_plan sang float. DOUBLE chu kỳ và tỷ lệ nhận số hữu hạn. `products.unit_price` nhận chuỗi tối đa 1.000 ký tự; quy tắc hiển thị số kiểu Contracts áp dụng cho cột DECIMAL, kèm tiền tệ nếu có liên kết. `date_effective` nhận `YYYY-MM-DD HH:mm:ss`, hiển thị theo `dd/MM/yyyy HH:mm:ss`.
- Bản ghi mới/chuyển liên kết phải dùng danh mục còn hoạt động. Khi xem hoặc sửa dữ liệu lịch sử, label của ID đã xóa vẫn hiển thị. Chặn xóa nếu còn bản ghi nghiệp vụ hoạt động tham chiếu; chặn chuyển ngạch của bậc đã được hợp đồng, phụ lục hoặc vị trí tham chiếu, kể cả lưu trữ. Bảo vệ xóa/cấp ID tiền tệ mở rộng cho products.currency_id và procedures.unit_price_currency_id theo quy tắc Currencies đang có.
- Ghi theo transaction và named lock riêng `hrm_v2_payroll_catalog_*` trên MySQL, dùng khóa dòng catalog khi sửa/xóa hoặc chọn tham chiếu mới. Các luồng Employees, WorkHistories và ContractInputService dùng khóa dòng đúng tham chiếu bảng lương/ngạch/bậc khi thay đổi liên kết; các điều kiện nghiệp vụ sẵn có được giữ nguyên. Positions và JobTitles đã có khóa dòng tham chiếu. Kiểm tra nguồn tham chiếu bằng SELECT trên connection ghi sau khi khóa đích; không giữ khóa quét các bảng công. Writer ngoài V2 và chạy đồng thời MySQL cần UAT riêng.

## Sử dụng và phân quyền

Menu **Lương → Danh mục** gồm Cấu hình lương (4 màn hình), Phụ cấp (2) và Lương sản phẩm (3). Thêm bảng lương và phương thức tính lương độc lập. Tạo ngạch rồi chọn ngạch khi tạo bậc/chi tiết. Nhập các mã phân loại và công thức phụ cấp đã được nghiệp vụ cung cấp. Tạo loại nhóm sản phẩm và sản phẩm độc lập, có thể chọn tiền tệ đang hoạt động. Tạo đơn giá sau khi có sản phẩm, chọn tiền tệ và thời điểm hiệu lực. Công thức được lưu như văn bản để dùng cho phase tính lương sau.

Mỗi route có GET index/get-list/view, POST add, PUT edit một phần và DELETE xóa mềm. SalaryRankDetails, Products và Procedures có GET get-options với quyền view của consumer. Paging 50 dòng, sắp xếp trên toàn tập kết quả theo whitelist, tìm theo mã và tên (mô tả với Procedures), filter đặc thù. Giữ menu và quyền theo prefix tên bảng. File [payroll_catalog_permissions.sql](../../data/payroll_catalog_permissions.sql) đăng ký 36 mã view/create/edit/delete idempotent; không gán role/user. Áp dụng theo database đã duyệt, sau đó cấp quyền cho vai trò được phép quản lý cấu hình lương.

## File bàn giao

Chín module theo mapping trên có `src/Controller/<Module>Controller.php`, `src/Model/Table/<Module>Table.php`, Entity tên số ít, `src/Policy/<Module>TablePolicy.php`, `templates/<Module>/index.php`, `templates/element/<Module>/form.php` và `filters.php` khi có lọc nâng cao, `webroot/js/modules/<route>.js`. Hai Table/Entity ngạch và chi tiết ngạch đã tồn tại được mở rộng. Các thành phần dùng chung của phạm vi Payroll gồm `src/Model/Table/PayrollCatalogTable.php`, `templates/element/PayrollCatalogs/page.php`, `webroot/js/modules/payroll-catalog.js`; sử dụng các helper và `AttendanceConfiguration/field` hiện có. Thay đổi liên kết hẹp tại `CurrenciesTable.php`, `EmployeesTable.php`, `ContractInputService.php`, `WorkHistoryService.php`. Đăng ký tại `config/api.php`, `config/routes.php`, `config/menu.php`. Test tại `tests/TestCase/Controller/PayrollCatalogsTest.php`.

## Trạng thái và giới hạn

Chưa xác định đầy đủ enum RankType, AllowanceType, MethodPayrollType, ProductGroupType. Giữ nhập mã chuỗi đúng độ dài schema, các trường phân loại sản phẩm giữ chuỗi. C07_Operation và D02_Export còn thiếu nguồn, lookup chưa triển khai. Không phát sinh DDL, không chạy seed quyền hoặc ghi dữ liệu thực tế. Phase này hoàn thành danh mục, các quy tắc tính lương tháng, thuế, bảo hiểm, phiếu lương, quy trình duyệt và lựa chọn phiên bản đơn giá khi tính lương chờ đặc tả nghiệp vụ.

## Kiểm chứng cuối phase

| Kiểm thử | Kết quả | Môi trường |
|---|---|---|
| PayrollCatalogsTest | 11 bài, 454 xác nhận PASS | HTTP integration, SQLite cô lập |
| Toàn bộ PHPUnit | 433 bài, 6.029 xác nhận PASS | PHP 8.2.0, PHPUnit 10.5.66, fixture độc lập |
| Smoke Workday và Attendance v2, bảng chấm công 100 nhân viên | PASS | Fixture |
| PHP lint / JS syntax | 70 tệp PHP / 10 tệp JS PASS | PHP CLI, Node tích hợp VS Code |
| PHPCS | Payroll mới và hai Table/Entity ngạch sạch lỗi/cảnh báo | Các file consumer/config hiện hữu còn chẩn đoán style trước đó, đối chiếu nền không tăng |
| jqxGrid và modal | 9/9 PASS lần lượt và hồi quy cuối | Chrome headless với template/CSS/JS thật, API mô phỏng |
| Responsive | Chi tiết ngạch lương, Đơn giá sản phẩm/công đoạn PASS ở viewport 390px | Fixture iframe file cùng nguồn |
| SELECT metadata và ORM read | 9/9 list, detail nếu có dữ liệu, lookup PASS | MySQL local `hrm`, chỉ đọc, đối tượng Schema/ORM thực tế |

Test xác minh phân quyền, index/API 403 và 401, mã trùng scope, bắt buộc và độ dài, nullable boolean/0, độ dài công thức, ngày giờ, DECIMAL chuỗi, danh mục tham chiếu đã xóa, ngạch/bậc, phiên bản theo thời điểm, audit/whitelist, xóa mềm và chặn xóa. Chrome xác nhận grid thật, phân trang server hai chiều, sort, lọc/reset, submit, modal thêm/xem/sửa/xóa nhiều lần, dữ liệu dài và escape. Không ghi nhận lỗi JavaScript ở các lượt cuối.

MySQL local kiểm tra đọc thực tế có 18 bảng lương, một ngạch, một chi tiết ngạch, 10 tiền tệ hoạt động. Sáu bảng mới rỗng. Các tham chiếu dương kiểm tra tới các đích trên có 0 orphan, không xuất tên hoặc giá trị nhân sự. Các kiểm thử ghi và xung đột đồng thời trên MySQL thật, phiên người dùng HR, cấp quyền và sign-off chính sách mã/enum còn chờ UAT. Cả chín màn hình đã hoàn thành source và ca kiểm tra cô lập; không còn màn hình cần scaffold ở Payroll 01.
