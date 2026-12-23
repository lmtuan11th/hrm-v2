# HRM V2 – PHASE PAYROLL 01: DANH MỤC LƯƠNG (9 CRUD RIÊNG)

## 1. Mục tiêu và phạm vi

Bắt đầu phân hệ Lương của HRM V2 (CakePHP 5, PHP 8.2, MySQL/MariaDB, jQuery, jQWidgets).

Giai đoạn này chỉ tạo/hoàn thiện 9 màn hình CRUD danh mục lương theo convention hiện tại của phân hệ Nhân sự và Chấm công. Mỗi danh mục là một màn hình, route, Controller, Table, Entity, template, JS và quyền riêng; không gộp tất cả vào một màn hình hoặc một tab.

Người dùng sẽ chạy SQL đã chuyển từ 9 file C07_* của SQL Server trước. Không chạy DDL lên database production từ Codex, không tự tạo lại/xóa dữ liệu. Tên file được cung cấp: HRM_V2_Payroll_Catalogs.sql.

Không xây dựng tính lương tháng, phiếu lương, bảng kết quả lương, khấu trừ thuế, đóng bảo hiểm, hạch toán, thuật toán lương sản phẩm hoặc các workflow duyệt lương trong phase này.

## 2. Bắt buộc đọc source trước

- AGENTS.md, docs/prompts/prompt-phase-hrm-v2.md và tài liệu convention thực tế của repository.
- data/hrm_v1_business_schema.sql, data/currencies.sql, data/phase_09_currency_integrity.sql, các SQL permission/migration liên quan.
- File HRM_V2_Payroll_Catalogs.sql do người dùng cung cấp (đặt tại data/reference/payroll/ hoặc vị trí thực tế được thông báo).
- Code danh mục đã triển khai ổn: Currencies, OvertimeTypes, LeaveTypes, EmployeeTypes, AttGradeTypes, DutyTypes; xác định đúng pattern Controller/Table/Entity/Policy/template/JS/JqxCommon hiện hành.
- Contracts, AppendixContracts, Employees, WorkHistories; review các field salary_rank_id, salary_rank_detail_id, payroll_table_id và bất kỳ reference/options API nào đang sử dụng các danh mục này.
- OptionService, các helper response/audit/soft delete, CRUD UI, JqxCommon, permission/menu/routes, CSRF, error handling, test fixtures.

Đọc schema thực tế bằng SHOW CREATE TABLE hoặc information_schema ở môi trường được phép. Không giả định DDL trong repo giống mọi database đang chạy.

Ba bảng payroll_tables, salary_ranks, salary_rank_details đã có trong data/hrm_v1_business_schema.sql. Nếu tồn tại, tái sử dụng, không tạo bảng song song, không ALTER/DROP chỉ để đổi tên audit. Nếu màn hình tương ứng đã có một phần, hoàn thiện màn hình đó; tránh trùng route/menu/permission/class.

## 3. Mapping 9 danh mục và menu

Tổ chức menu theo nhánh đang có của hệ thống (nếu đã có nhánh Lương/Danh mục, dùng lại):

Lương
- Danh mục
  - Cấu hình lương
    - Bảng lương
    - Phương thức tính lương
    - Ngạch lương
    - Chi tiết ngạch lương
  - Phụ cấp
    - Phụ cấp thường xuyên
    - Phụ cấp không thường xuyên
  - Lương sản phẩm
    - Loại nhóm sản phẩm
    - Sản phẩm
    - Đơn giá sản phẩm/công đoạn

Mỗi dòng là một menu lá và một màn hình độc lập. Có thể điều chỉnh level/menu theo hệ thống hiện hành nhưng không thay đổi các menu Nhân sự, Chấm công và báo cáo khác.

| Nguồn SQL Server | MySQL | CakePHP alias/controller | Route dự kiến |
|---|---|---|---|
| C07_PayrollTable | payroll_tables | PayrollTables | /payroll-tables |
| C07_SalGradeType | sal_grade_types | SalGradeTypes | /sal-grade-types |
| C07_SalaryRank | salary_ranks | SalaryRanks | /salary-ranks |
| C07_SalaryRankDetail | salary_rank_details | SalaryRankDetails | /salary-rank-details |
| C07_UsualAllowance | usual_allowances | UsualAllowances | /usual-allowances |
| C07_UnusualAllowance | unusual_allowances | UnusualAllowances | /unusual-allowances |
| C07_ProductGroupType | product_group_types | ProductGroupTypes | /product-group-types |
| C07_Product | products | Products | /products |
| C07_Procedure | procedures | Procedures | /procedures |

Route chính xác phải theo convention hiện hành. Nếu tên trùng chức năng khác thì báo cáo và giải quyết tương thích, không tự đổi tên bảng đã được thống nhất.

Các bảng được triển khai không bao gồm payroll_groups (đã có trong schema nhưng không thuộc 9 file đính kèm) hay currencies (dùng danh mục hiện hữu).

## 4. Chuẩn CRUD dùng chung

- Danh sách jqxGrid thật sự, theme HRM V2 hiện tại; không render HTML Table thay grid.
- Tái sử dụng JqxCommon, CRUD UI, component filter/search/modal/date picker/numeric input/notification theo module đang hoạt động ổn.
- Tìm kiếm theo mã, tên (hoặc mô tả khi không có tên), filter đặc thù, làm mới, phân trang server-side và sorting hợp lệ theo pattern hiện tại; không tải toàn bộ dữ liệu để phân trang ở client.
- Thêm mới, sửa, xem, xóa mềm; xác nhận xóa theo component hiện tại. Không hard delete và không cascade.
- Form modal đúng common CSS scope; input/select/button không hiển thị style mặc định browser. Kiểm tra grid/modal lifecycle, không bị Invalid Selector; không bind event trùng.
- Label tiếng Việt, tên field và JSON đúng DDL. Số tiền căn phải, định dạng hiển thị theo currency/locale, giữ precision lưu. Date/time định dạng UI đồng nhất và backend parse chặt chẽ.
- Null khác 0; nullable boolean hiển thị Chưa cấu hình nếu cần. Không tự động biến null thành 0 hoặc false với dữ liệu nguồn.
- Whitelist field được ghi; validation backend là bắt buộc, trim/kiểm soát độ dài; không cho client ghi audit hoặc cờ xóa trực tiếp ngoài action được phép.
- Mã và tên (đối với bảng có cột tên) bắt buộc trên form tạo mới/sửa theo convention danh mục; mã không tự sinh nếu dự án không có quy tắc. Giữ khả năng đọc dữ liệu legacy NULL, không âm thầm sửa dữ liệu cũ.
- Kiểm tra mã trùng theo convention hiện tại, xác định rõ phạm vi trùng (toàn danh mục, trong ngạch, hoặc theo phiên bản công đoạn). Không tự thêm unique key toàn cục cho salary_rank_details hoặc procedures vì có thể có nhiều bản ghi theo ngạch/ngày hiệu lực. Trước khi áp đặt quy tắc mới phải kiểm tra dữ liệu/nguồn và báo cáo. Chống race theo pattern repo; nếu cần named lock cho danh mục lương thì thiết kế phạm vi lương riêng, không vô tình khóa các engine chấm công không liên quan.
- Validate tham chiếu tồn tại và chưa xóa với bản ghi mới/thay đổi; dùng select/lookup từ DB, không nhập ID số thô khi có danh mục.
- Đọc bản ghi lịch sử đã tham chiếu danh mục bị ẩn/xóa theo convention, không làm mất tên hiển thị trên chứng từ cũ.
- Chặn xóa mềm danh mục đang được tham chiếu ở nghiệp vụ liên quan; thông báo rõ. Tra toàn bộ references trong source/schema, không chỉ các quan hệ liệt kê tại đây.
- Form công thức sử dụng textarea, giới hạn chiều dài đúng schema, lưu như chuỗi, escape an toàn. Không chạy eval(), SQL động hoặc JavaScript từ công thức. Chưa triển khai payroll formula engine; không tự nhập công thức/rate thuế/bảo hiểm giả.

## 5. Yêu cầu từng màn hình (danh sách, filter, form)

### 5.1. PayrollTables – Bảng lương

Đây là danh mục cấu hình bảng lương, không phải payroll run hoặc kết quả bảng lương nhân viên.

- Field: code, payroll_table_name (50), export_id, description.
- Grid: mã, tên bảng lương, thông tin cấu hình xuất nếu xác định được, mô tả, thao tác.
- Filter: mã/tên.
- Liên kết hiện có: work_histories.payroll_table_id và các nơi khác nếu tìm thấy.
- export_id từ D02_Export. Chưa có DDL nguồn cho D02_Export, không tự tạo bảng export hay gán sang một catalog không liên quan. Khi chưa có bảng đích xác nhận, không cho sửa/nhập export_id; bảo toàn giá trị cũ, khi thêm mới để NULL. Nếu đã có bảng đích chính xác trong repo, dùng lookup theo convention.
- Giữ schema payroll_tables đang có.

### 5.2. SalGradeTypes – Phương thức tính lương

- Field: code, sal_grade_type_name (50), description.
- Grid: mã, tên phương thức tính lương, mô tả, thao tác.
- Filter: mã/tên.
- Chỉ là danh mục; không gán vào att_grade_types hoặc tự tạo bảng sal_grades hay formula payroll.

### 5.3. SalaryRanks – Ngạch lương

- Field: code, salary_rank_name (100), increase_year, description.
- Grid: mã ngạch, tên ngạch, chu kỳ tăng lương (năm), mô tả, thao tác.
- Filter: mã/tên.
- increase_year có thể là số lẻ, giữ kiểu schema đã có; validation numeric/finite. Không tự đổi đơn vị năm sang tháng hay tự thực thi nâng lương.
- Chặn xóa khi có chi tiết ngạch hoặc hợp đồng/phụ lục tham chiếu theo quy tắc dự án. Không thay đổi dữ liệu hợp đồng.
- Tùy chọn nút chuyển tới màn hình Chi tiết ngạch lương kèm filter ngạch, nhưng vẫn là màn hình CRUD riêng.

### 5.4. SalaryRankDetails – Chi tiết ngạch lương

- Field: code, salary_rank_id, salary_rank_detail_name (100), amount, amount2, amount_ins, rate_amount, rate_amount_ins, rank_type, description.
- Grid: mã, ngạch lương, tên chi tiết/bậc, mức tiền 1, mức tiền 2, mức tiền bảo hiểm, hệ số/tỷ lệ tiền, hệ số/tỷ lệ bảo hiểm, loại bậc, mô tả, thao tác.
- Filter: ngạch lương, mã/tên, rank_type nếu có nguồn giá trị.
- salary_rank_id là select từ salary_ranks; yêu cầu chọn ngạch hợp lệ cho bản ghi mới. Không tạo ngạch bên trong bảng chi tiết bằng text tự do.
- amount, amount2, amount_ins DECIMAL(20,4); không ép sang float để tính tiền. rate_amount/rate_amount_ins giữ DOUBLE theo schema hiện có, không tự quy đổi %.
- RankType là VARCHAR(50); chỉ khai báo enum PHP 8.2 backed string và select nếu xác định được đầy đủ mã legacy. Nếu chưa có, dùng input/suggestions kiểm soát độ dài, không tự đoán danh sách giá trị.
- Giữ đúng liên kết với contracts.salary_rank_detail_id và appendix_contracts.salary_rank_detail_id. Kiểm tra lựa chọn chi tiết thuộc đúng ngạch nếu có liên kết cả hai; không tự refactor form hợp đồng ngoài phạm vi.
- Màn hình độc lập, không chỉ một grid con trong SalaryRanks.

### 5.5. UsualAllowances – Phụ cấp thường xuyên

- Field: code, usual_allowance_name (100), allowance_type (32), method_payroll_type (32), formula_pit (1000), formula (1000), description.
- Grid: mã, tên, loại phụ cấp, phương pháp tính lương, công thức PIT, công thức, mô tả, thao tác. Công thức dài có thể rút gọn có tooltip và xem đầy đủ trong form.
- Filter: mã/tên, allowance_type, method_payroll_type nếu có nguồn option.
- Tái sử dụng enum/select khi đã xác minh đầy đủ enum của hệ thống cũ. Chưa có thì lưu mã chuỗi, không tự gán quy tắc thuế hoặc tính lương.
- Chỉ cấu hình danh mục, không đăng ký phụ cấp cho từng nhân viên trong phase này.

### 5.6. UnusualAllowances – Phụ cấp không thường xuyên

- Field: code, unusual_allowance_name (100), allowance_type (32), is_add_to_hourly_rate, is_charge_pit, formula_pit (100), formula (1000), description.
- AllUnusualName của SQL Server được chuẩn hóa thành unusual_allowance_name.
- Grid: mã, tên, loại phụ cấp, cộng vào đơn giá giờ, cờ PIT, công thức PIT, công thức, mô tả, thao tác.
- Filter: mã/tên, loại phụ cấp và hai cờ nếu phù hợp.
- Hai cờ TINYINT(1) nullable: UI có Có/Không/Chưa cấu hình, tránh mặc định sai nghĩa; validate 0/1/NULL.
- Không suy diễn nghĩa tài chính của khoản phát sinh và không tính thuế.

### 5.7. ProductGroupTypes – Loại nhóm sản phẩm

- Field: code, product_group_type_name (50), formula_work_day (2000), formula_amount (1000), formula_amount2 (1000), product_group_type (32), description.
- Grid: mã, tên loại nhóm, phân loại, công thức công, công thức tiền 1, công thức tiền 2, mô tả, thao tác.
- Filter: mã/tên, phân loại khi có option.
- Giữ nguyên các công thức chuỗi.
- Không tự thêm product_group_type_id vào products vì SQL Server nguồn không có quan hệ này. Nếu tìm thấy quan hệ ở bảng khác, ghi nhận để triển khai phase sau.

### 5.8. Products – Sản phẩm

- Field: code, product_name, product_type, product_style, design_style, ranges, unit_price, currency_id, description.
- Các cột text phân loại có chiều dài 100 theo SQL, unit_price là VARCHAR(1000), không phải DECIMAL.
- Grid: mã, tên sản phẩm, loại, kiểu sản phẩm, kiểu thiết kế, ranges, đơn giá/cấu hình giá, tiền tệ, mô tả, thao tác.
- Filter: mã/tên, loại sản phẩm, tiền tệ nếu phù hợp.
- currency_id dùng danh mục currencies hiện có, không tạo currency table mới. Kiểm tra reference hợp lệ, không tự mượn ID mặc định nếu chưa cấu hình.
- unit_price giữ nguyên chuỗi như nguồn SQL Server, có thể là biểu thức/cấu hình; không force numeric, không parse/evaluate, không mất dữ liệu khi sửa.
- Chặn xóa sản phẩm còn được procedures hoặc bảng nghiệp vụ khác tham chiếu.

### 5.9. Procedures – Đơn giá sản phẩm/công đoạn

Đây là danh mục cấu hình đơn giá/công đoạn cho lương sản phẩm, không phải thủ tục SQL hay thông tin thủ thuật y khoa.

- Field: code, product_id, operation_id, unit_price, unit_price_currency_id, bonus_plan, formula_price, formula_amount1, date_effective, description.
- Mapping FormularPrice -> formula_price; FormularAmount1 -> formula_amount1. Không tự thêm procedure_name vì nguồn không có cột tên.
- Grid: mã, sản phẩm, công đoạn nếu có danh mục xác nhận, đơn giá, tiền tệ, giá trị định mức thưởng, công thức giá, công thức tiền, ngày hiệu lực, mô tả, thao tác.
- Filter: mã, sản phẩm, tiền tệ, ngày hiệu lực, công đoạn chỉ khi lookup có thật.
- product_id dùng lookup products. unit_price_currency_id dùng currencies. Khi tạo bản ghi mới yêu cầu chọn sản phẩm hợp lệ; giữ nullable DB để tương thích nguồn.
- operation_id nguồn tham chiếu C07_Operation, file DDL chưa được cung cấp. Không trỏ vào processes, vì processes là nhật ký tiến trình hệ thống. Nếu chưa xác định được catalog đích thực sự, để NULL khi tạo mới, ẩn/disable field và không ghi đè giá trị cũ khi edit. Không nhập ID tuỳ ý. Chờ nguồn C07_Operation để hoàn thiện lookup.
- unit_price, bonus_plan DECIMAL(20,4); bonus_plan chưa xác nhận đơn vị, không mặc định phần trăm hoặc tiền.
- date_effective là DATETIME theo nguồn. Cho phép nhiều phiên bản theo thời điểm nếu đúng nghiệp vụ; không tự suy diễn quy tắc lựa chọn đơn giá theo hiệu lực hay ngăn trùng mã trên toàn bảng khi có nhiều phiên bản. Kiểm tra dữ liệu, báo cáo quy tắc chưa xác định.
- Chỉ lưu công thức, chưa tính lương sản phẩm.

## 6. Tương thích schema và audit (đặc biệt quan trọng)

DDL có 9 CREATE TABLE IF NOT EXISTS, không ALTER hoặc DROP. Ba bảng có thể đã tồn tại:
- payroll_tables: audit created_by/modified_by VARCHAR(32), created/modified DATETIME theo data/hrm_v1_business_schema.sql.
- salary_ranks, salary_rank_details: audit user_create/user_update VARCHAR(32), date_create/date_update DATETIME theo schema tham chiếu.
- 6 bảng mới: created_by/modified_by INT UNSIGNED (ID người dùng), created/modified DATETIME, is_deleted NOT NULL DEFAULT 0.

Đối chiếu schema thật; nếu thực tế tên/kiểu khác, xử lý theo helper hiện tại có kiểm chứng. Không áp dụng TimestampBehavior hoặc applyAuditFields mù quáng làm ghi vào field không tồn tại. Với audit legacy phải map trường và giá trị đúng convention đã dùng, giữ người tạo/ngày tạo, chỉ cập nhật người sửa/thời điểm sửa. Không nhận audit từ client.

Các bảng gốc có thể dùng is_deleted NULL/0; xử lý active theo convention repo, không vô tình ẩn dữ liệu legacy. Không bulk UPDATE cờ xóa hay đổi type khi không được yêu cầu.

Không thêm physical foreign key. Tham chiếu logic bằng index, ORM association khi schema thật sự hỗ trợ, validation và kiểm tra record đang được sử dụng.

Kiểm tra SQL đã cung cấp đủ 9 bảng; nếu cần bổ sung migration/DDL thì tạo file riêng, nêu rõ lý do và chờ người dùng xác nhận trước khi chạy. Không nhập dữ liệu legacy SQL Server, không chuyển GUID sang số trực tiếp.

## 7. Phân quyền, menu và bảo mật

- Theo hệ thống Authentication/Authorization, PermissionService, policy/CrudTablePolicy hiện tại.
- Mỗi danh mục có permission riêng phục vụ index/view, add/create, edit, delete theo convention đang dùng; option lookup cũng phải kiểm tra quyền phù hợp với consumer.
- Không mở quyền lương mặc định cho toàn bộ người dùng có quyền nhân sự/chấm công.
- Thêm menu/route và SQL permission seed idempotent theo các file data/*_permissions.sql đã có; không tự gán quyền cho mọi role, không sửa permission hiện hữu không liên quan.
- Controller allowMethod đúng, GET chỉ đọc, write dùng POST/PATCH/DELETE theo pattern đang chạy. CSRF, validation, JSON envelope, lỗi duplicate/reference theo chuẩn.
- Không ghi giá trị tiền/công thức nhạy cảm vào log không cần thiết. Màn hình, API và lookup có phạm vi quyền phù hợp.

## 8. Thứ tự triển khai, một danh mục = một màn hình

Phase A: PayrollTables, SalGradeTypes, SalaryRanks.
Phase B: SalaryRankDetails, UsualAllowances, UnusualAllowances.
Phase C: ProductGroupTypes, Products, Procedures.

Hoàn thành từng màn hình trước khi sang màn hình tiếp theo; chạy test phù hợp và kiểm tra menu/route/JSON/grid/modal. Không tạo scaffold trùng nếu màn hình đã có. Có thể commit theo từng nhóm hoặc từng màn hình để dễ review.

Không cần xuất Excel mới cho danh mục nếu convention CRUD hiện tại không yêu cầu. Nếu CRUD chuẩn đã có export, chỉ tái sử dụng đúng quyền và pattern, không viết thêm subsystem.

## 9. Kiểm thử và acceptance criteria

- Đủ 9 màn hình độc lập; menu đặt đúng nhóm, không trùng.
- List sử dụng jqxGrid, search/filter/pagination/refresh đúng.
- Add/edit/view/soft delete hoạt động và không tạo bản ghi trùng theo các quy tắc đã xác nhận.
- Test required, maxlength, invalid decimal/boolean/date, Unicode tiếng Việt, chuỗi công thức, escape nội dung.
- Test null vs 0, precision DECIMAL, không truncate Product.UnitPrice.
- Test ngạch/bậc, sản phẩm/tiền tệ, từ chối ID không hợp lệ hoặc đã xóa.
- Test chặn xóa danh mục có dữ liệu tham chiếu; không mất dữ liệu lịch sử.
- Test audit đúng field/type ở 3 bảng legacy và 6 bảng mới.
- Test quyền index/view/write/delete và lookup; request trái quyền phải bị từ chối.
- Test mở/đóng modal nhiều lần, không lỗi JS, không Invalid Selector, không request trùng, đồng nhất CSS với HRM V2.
- Regression: Contracts, AppendixContracts, WorkHistories, Currencies, các phân hệ chấm công/phép vẫn chạy như trước.
- Không truy cập production để thử insert/delete; sử dụng test datasource hoặc fixture.
- Chạy PHP lint, test và kiểm tra tĩnh theo convention project. Nếu không có môi trường browser/DB phù hợp, báo cáo chính xác kiểm thử chưa chạy, không tuyên bố đã pass.

## 10. Kết quả bàn giao

Liệt kê:
1. 9 màn hình và route đã hoàn thành, thứ tự menu.
2. Mapping table/field, phần schema có sẵn được tái sử dụng.
3. File đã thêm/sửa và SQL permission cần chạy (nếu có).
4. Cách cấu hình các danh mục từ ngạch lương, bậc lương, phương thức lương đến phụ cấp, sản phẩm/công đoạn.
5. Kết quả test và những giới hạn còn tồn tại.
6. Danh sách enum legacy chưa đủ dữ liệu, C07_Operation và D02_Export còn thiếu; không đánh dấu lookup liên quan đã hoàn thành nếu chưa có nguồn.

Thực hiện trực tiếp trên source hiện tại. Không triển khai payroll calculation engine trong phase này.

Nếu bị giới hạn thời gian/usage, cập nhật checklist từng màn hình đã hoàn thành, file đã thay đổi, test đã chạy, phần còn lại và bước tiếp theo để có thể resume mà không viết lại phần đã xong.
