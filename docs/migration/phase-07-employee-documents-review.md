# Phase 7 — Employee Documents & Professional Records

Ngày 03/12/2026 (Asia/Bangkok). Người dùng xác nhận màn hình Employees tạm ổn sau Phase 6.10. Phase 7 khởi đầu từ working tree sạch tại `f7c9720` và dùng DDL tham chiếu của `hrm`.

**READY_FOR_MANUAL_ACCEPTANCE** cho cả bốn module. Quyền đã đối chiếu theo Policy V1 và snapshot. Catalog quyền runtime **NOT_TESTED**.

## Màn hình và nghiệp vụ đã xác minh

| Module / bảng | URL và UI | Quy tắc V1 được giữ | Kiểm thử nghiệp vụ |
| --- | --- | --- | --- |
| EmployeeQualifications / `employee_qualifications` | `/employee-qualifications`, grid và modal | Employee bắt buộc, Graduation tùy chọn, năm nguyên dương, chuyên ngành/cơ sở/xếp loại là văn bản. Nhiều bản ghi có thể dùng cùng mã. Ghi riêng hồ sơ chuyên môn. | SQLite PASS cho quan hệ, năm không hợp lệ, mã lặp, audit, `NULL` còn hiệu lực và xóa mềm. |
| EmployeeCertificates / `employee_certificates` | `/employee-certificates`, grid và modal | `date_issue/date_expired` là DATETIME nullable, đủ hai ngày thì hết hạn bằng hoặc sau ngày cấp. `is_practicing` nhận `0/1/NULL`. Chứng chỉ lịch sử vẫn đọc được qua quyền module. | SQLite PASS cho ngày sai, ngày nhuận, giờ, hết hạn bỏ trống, `0`, quyền và rollback khi thời hạn sai. |
| EmployeeBankAccounts / `employee_bank_accounts` | `/employee-bank-accounts`, grid che số tài khoản, modal chia hai nhóm | Hai nhóm ngân hàng trong một hồ sơ, chi nhánh văn bản, cờ tiền mặt/chuyển khoản độc lập. Số tài khoản là chuỗi, giữ `0` đầu. Endpoint chi tiết dùng `.view` theo V1. Số tài khoản từ bốn ký tự trở xuống được che hết ở grid. | SQLite PASS cho `0` đầu, kiểu JSON number, masking, `no-store`, quyền đọc chi tiết và rollback khi ngân hàng sai. |
| EmployeeDocumentRequests / `employee_document_requests` | `/employee-document-requests`, grid và modal | Theo dõi tình trạng giấy tờ theo Employee và loại yêu cầu. Mặc định `is_submit=0` khi tạo, lọc chưa nộp bao gồm `0/NULL`. Chuyển `0 ↔ 1` qua `.edit` và xóa mềm qua `.delete`. | SQLite PASS cho loại giấy tờ đã xóa, default, lọc `0/NULL`, chuyển đúng, từ chối trạng thái ngoài hợp đồng và xóa mềm. |

Modal phù hợp vì thao tác xác minh được là ghi một bản ghi. Hai nhóm ngân hàng nằm trong cùng bản ghi và cuộn trong modal có footer dùng chung. Grid, toolbar và modal theo Ethnics, cột thao tác ghim đầu, filter dùng Bootstrap responsive. FormSearch, FormCommon, JqxCommon, GridCommon, GridLayout, CrudCommon và CrudUI được tái sử dụng.

Bốn module dùng audit chuỗi, `is_deleted` nullable nhận `0/NULL`, và index mã thường. API kiểm HTTP method, allowlist, quan hệ hiệu lực và quyền theo action. Khóa hàng khi đọc để sửa/xóa trên MySQL bảo vệ cập nhật cùng hàng. Danh sách giữ join nhãn lịch sử. V1 cho phép Employee nghỉ việc nếu hàng hồ sơ còn hiệu lực, khóa liên kết Employee đã xóa hoặc không tồn tại khi ghi. Nguồn V1 áp dụng quyền module với phạm vi toàn danh mục, chưa xác minh hạn chế riêng theo đơn vị hoặc chủ hồ sơ. [Nghiệp vụ và source V1](../business/employee-documents.md)

## Employee Lookup và dependencies

- `/employees/lookup` giới hạn 30 kết quả, tìm theo mã hoặc họ tên và kiểm `.view` của module trong `context`. Trả projection `id/code/name/parent_id`, không truy xuất số tài khoản hoặc dữ liệu liên lạc. Bind lịch sử dùng ID/mã/tên từ bản ghi đã authorize. Mỗi lần tìm có số thứ tự để phản hồi cũ không đè kết quả hiện tại.
- Graduations dùng Table và danh mục đã có. Banks và DocumentRequests dùng OptionService và Table đích chỉ đọc. Chuyên ngành, cơ sở, xếp loại, chi nhánh và nơi cấp là field nguồn. Giữ bốn màn hình độc lập khỏi Employee Profile.
- Chưa xác minh nguồn lưu hoặc quyền file của bốn module. Mô hình nguồn chưa có queue phê duyệt, lịch cảnh báo chứng chỉ hay quy tắc tài khoản mặc định nhận lương. Các nội dung đó ghi backlog theo nghiệp vụ. [Dependencies](module-dependencies.md#cập-nhật-phase-7) · [Backlog](technical-backlog.md)

## Quyền và SQL

16 mã `.view/.create/.edit/.delete` của bốn prefix xuất hiện trong Policy V1 và snapshot. V2 kiểm chúng ở menu, nút, URL và endpoint lookup. Số mã còn thiếu trên catalog live chưa được xác minh. Patch tùy chọn điền duy nhất mã thiếu, giữ ID hiện tại và không gán role/user. Runtime yêu cầu duyệt môi trường trước khi áp dụng. [Mapping quyền](permission-mapping.md#phase-7--employee-documents--professional-records) · [Patch quyền Phase 7](../../data/phase_07_permissions.sql)

## Kết quả kiểm thử và giới hạn

- PHPUnit ngoại tuyến **PASS 175 tests, 1.714 assertions**. Sáu test mới dùng SQLite `:memory:` và dữ liệu mô phỏng. Suite gồm System Core, Ethnics, Master Data, OrgStructures, OptionService, Employees và Phase 7. Bootstrap dùng test config độc lập.
- Chrome headless ngoại tuyến **PASS** cho bốn màn hình. Ca chạy kiểm cột thao tác ghim đầu, filter, trang kế tiếp, lookup theo mã, hiển thị nhãn lịch sử, modal Add/Edit/View, lỗi 422 giữ modal, lưu thành công tải lại grid và clear DATETIME. Chạy thêm modal ngân hàng ở cửa sổ 500 px và fixture Common Tree Dropdown đã có. HTML lấy từ integration fixtures và API mô phỏng.
- PHP lint và kiểm tra cú pháp JS đạt. `git diff --check` đạt.
- Runtime `hrm`, catalog quyền thực tế, browser với dữ liệu thật, MySQL/MariaDB trên `hrm_v2_test` và cạnh tranh nhiều kết nối **NOT_TESTED**. Ca WorkHistories và Attendance cần luồng tương ứng. [Backlog](technical-backlog.md)

## Nghiệm thu thủ công

1. Mở bốn mục trong **Quản lý nhân sự**. So quyền role chỉ xem với role ghi. Cuộn ngang, tìm từ khóa, thử phân trang và Làm mới bộ lọc.
2. Tìm nhân viên theo mã và tên. Sửa một hồ sơ của nhân viên lịch sử để kiểm nhãn và ID. Thử ID nhân viên không tồn tại hoặc đã xóa trên datasource test.
3. Với bằng cấp, lưu nhiều hàng cùng mã khi nghiệp vụ cần. Với chứng chỉ, kiểm ngày nhuận, giờ, hết hạn NULL và lỗi ngày hết hạn trước ngày cấp.
4. Với ngân hàng, dùng số mô phỏng có `0` ở đầu, kiểm mask list và quyền đọc chi tiết, mở modal xem chỉ đọc.
5. Với giấy tờ, lọc chưa nộp, chuyển trạng thái và thử role thiếu `.edit`. Khi có lỗi, modal giữ dữ liệu nhập. Sau lưu thành công, grid tải lại.

## File mới và file chỉnh sửa

- File mới theo từng module `EmployeeQualifications`, `EmployeeCertificates`, `EmployeeBankAccounts`, `EmployeeDocumentRequests` gồm `src/Controller/<Module>Controller.php`, `src/Model/Table/<Module>Table.php`, `src/Model/Entity/<Entity>.php`, `src/Policy/<Module>TablePolicy.php`, `templates/<Module>/index.php`, `templates/element/<Module>/{form,filters}.php` và `webroot/js/modules/employee-{qualifications,certificates,bank-accounts,document-requests}.js`.
- File mới dùng chung `webroot/js/common/employee-lookup.js`, `templates/element/common/employee_lookup.php`, `src/Model/Table/{Banks,DocumentRequests}Table.php`, `tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php` và `data/phase_07_permissions.sql`.
- Tài liệu mới `docs/business/employee-documents.md`, `docs/development/hrm-business-crud-reference.md`, `docs/migration/{phase-07-employee-documents-review,phase-08-readiness-review,technical-backlog}.md`.
- File chỉnh sửa `AGENTS.md`, `config/{api,menu}.php`, `src/Controller/EmployeesController.php`, `src/Service/OptionService.php`, `docs/development/{hrm-ui-standard,option-service-plan}.md`, `docs/requirements/employee-{qualifications,certificates,bank-accounts,document-requests}.md` và `docs/migration/{migration-progress,module-inventory,module-dependencies,permission-mapping,phase-07-readiness-review,screen-inventory,screen-mapping}.md`.

[Điều kiện bắt đầu Phase 8](phase-08-readiness-review.md)
