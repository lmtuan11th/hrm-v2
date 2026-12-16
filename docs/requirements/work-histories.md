# Lịch sử công tác

## Mục đích và phạm vi

Mỗi dòng ghi nhận phân công của một nhân viên trong một khoảng hiệu lực. Người dùng có thể tìm theo nhân viên, xem đơn vị và phương thức công tại thời điểm tra cứu, lập lịch sử mới hoặc điều chuyển. Mã nguồn dựa trên HRM V2 tại `4f24b8a`. Các hành vi khác nhau giữa hồ sơ hiện tại, phân ca, tính công và trực được đối chiếu trong [tài liệu nghiệp vụ](../business/work-history-management.md).

## Hướng dẫn sử dụng

1. Mở **Quản lý nhân sự → Lịch sử công tác** hoặc tab **Lịch sử công tác** của hồ sơ có sẵn. Tab tự giới hạn theo nhân viên đang xem. Tab **Quá trình công tác** vẫn chứa các trường của Employees.
2. Tìm bằng mã lịch sử, tên nhân viên, mã hiện tại hoặc mã tại thời điểm tạo. Bộ lọc nâng cao hỗ trợ nhân viên, đơn vị, địa điểm, vị trí, phương thức công, ngày tra cứu và trạng thái hiện nay. Hai điều kiện ngày và trạng thái được áp dụng đồng thời. Bấm **Làm mới** để xóa bộ lọc.
3. Chọn **Thêm mới**, tìm nhân viên và nhập ngày hiệu lực. Mã lịch sử do người dùng nhập nếu có. Kiểm tra các nhóm công tác, công và lương, lao động, nghỉ việc và ghi chú. Bấm **Lưu dữ liệu**.
4. Khi điều chuyển, chọn biểu tượng sao chép **Tạo lịch sử tiếp theo**. Kiểm tra lại danh mục, nhập ngày bắt đầu mới và các thay đổi. Hệ thống lấy lại mã nhân viên hiện tại, bỏ mã lịch sử, ngày, ghi chú, thông tin nghỉ việc và audit của nguồn.
5. Với nguồn đang mở, xác nhận ngày đóng trên hộp thoại. Ví dụ bắt đầu mới ngày 01/07/2026 sẽ đóng nguồn ngày 30/06/2026. Hủy xác nhận sẽ không gửi yêu cầu. Nếu nguồn đã có ngày hết hạn, người dùng có thể tạo kỳ sau có khoảng trống. Không tự gia hạn nguồn.
6. Dùng **Chỉnh sửa** để hiệu chỉnh thông tin sai. Dùng **Xóa** sau khi kiểm tra liên kết và xác nhận xóa mềm. Không có thao tác tự mở lại kỳ trước.

Danh sách phân trang và lọc tại server, mặc định 20 dòng, có thể chọn 50 hoặc 100. Mặc định sắp ngày hiệu lực và ID giảm dần. Có thể đổi thứ tự trên mã, tên và các cột ngày. Các nhãn trong danh sách được lấy bằng LEFT JOIN.

## Quyền và API

[WorkHistoriesTablePolicy](../../src/Policy/WorkHistoriesTablePolicy.php) kế thừa CrudTablePolicy. PermissionService ưu tiên tài khoản hoạt động và vai trò ADMIN, sau đó xét quyền riêng trước quyền vai trò. Không cấp quyền chung. Tại local ngày 16/12/2026 chưa có bốn mã. [SQL bổ sung mã thiếu](../../data/work_histories_permissions.sql) chỉ được áp dụng sau khi sao lưu và duyệt môi trường. Script giữ ID và phân quyền hiện có.

| Quyền | HTTP dưới `/work-histories` | Phạm vi |
| --- | --- | --- |
| `work_histories.view` | GET trang chính, `get-work-histories`, `view/{id}`, `get-options`, `employee-code/{id}` | Danh sách, chi tiết, các danh mục và mã nhân viên |
| `work_histories.create` | POST `add` | Lịch sử độc lập |
| `work_histories.create` và `.view` | POST `create-next/{id}` | Sao chép từ nguồn được phép xem. Cần thêm `.edit` khi gửi `close_previous=true` |
| `work_histories.edit` | PUT `edit/{id}` | Chỉ thay đổi trường đã gửi, không đổi nhân viên |
| `work_histories.delete` | DELETE `delete/{id}` | Xóa mềm và cập nhật audit |

Tra cứu nhân viên dùng `/employees/lookup?context=work-histories`, tối đa 30 kết quả và kiểm tra quyền xem lịch sử. Quyền Employees chỉ quyết định khả năng mở hồ sơ. Chưa có phạm vi phân quyền dòng theo đơn vị được xác minh cho Employees. Việc lọc tab theo nhân viên không phải cơ chế phân quyền dòng. Cần duyệt phạm vi dữ liệu trước khi cấp quyền thực tế.

## Dữ liệu và quan hệ

[DDL tham chiếu](../../data/hrm_v1_business_schema.sql#L1886) và metadata MySQL local khớp 31 cột. Khóa chính `id` INT UNSIGNED tự tăng. Bốn index hiện có trên `(employee_id,date_effective)`, `(org_structure_id,date_effective)`, `att_grade_type_id` và `is_deleted`. Không thay DDL, index hay FK. Ba ngày là DATETIME nullable. Cờ xóa mặc định 0. Các dòng cũ có cờ NULL vẫn được đọc.

- [WorkHistoriesTable](../../src/Model/Table/WorkHistoriesTable.php) khai báo Employees, DirectSupervisors, SeniorManagers cùng trỏ về Employees. Các quan hệ khác gồm EmployeeTypes, EmployeeLevels, EmployeeGroups, OrgStructures, Positions, JobTitles, AttGradeTypes, LaborForms, LaborTypes, ReasonResigns và hasMany Attendances.
- Locations, PayrollTables, PayrollGroups và CostCenters có bảng thật nhưng chưa có Table class riêng. Dùng OptionService với bảng đã kiểm tra. Nếu thiếu bảng, bỏ truy vấn, vô hiệu hóa lựa chọn và bảo toàn ID cũ khi sửa. Danh mục đã xóa mềm chỉ dùng để diễn giải dữ liệu đã lưu. Không sao chép ID đã xóa sang bản ghi mới.
- Nhân viên không được tự quản lý. Chức danh phải khớp vị trí khi chọn cả hai. `job_rotation_type` giữ mã số nguyên không âm do chưa có enum đã xác minh.
- `code` và `employee_code` tối đa 32 ký tự. Server lấy mã nhân viên khi tạo, giữ nguyên khi sửa. Ghi chú tối đa 100, lý do khác tối đa 500. `created_by` và `modified_by` lấy username đăng nhập, TimestampBehavior ghi thời điểm. Bỏ qua ID, cờ xóa và audit do client gửi.

## Hiệu lực và bảo vệ dữ liệu

[WorkHistoryService](../../src/Service/WorkHistoryService.php) áp dụng ngày lịch theo múi giờ ứng dụng. Ngày bắt đầu là bắt buộc khi tạo. Ngày hết hiệu lực tính cả ngày cuối, NULL là chưa giới hạn. Ngày nghỉ trong khoảng công tác, là ngày đầu tiên không còn làm việc theo `AttendanceLegacyWorkday::notEmployed`. Để kết thúc một khoảng đang mở có ngày nghỉ, cần xác định ngày hết hiệu lực. Việc chọn ngày mới trên giao diện giữ giờ cũ khi sửa DATETIME. Dòng cũ thiếu ngày bắt đầu hiển thị “Chưa xác định” và không được chọn làm căn cứ theo ngày.

- Một nhân viên có một phân công tại một thời điểm trong các luồng hiện có. Từ chối trùng ngày, chồng lấn hoặc hai kỳ mở, kể cả khi sửa. Trạng thái theo ngày hiện tại gồm chờ hiệu lực, hiện hành, hết hiệu lực và đã nghỉ việc. Đã đến ngày nghỉ thì ưu tiên trạng thái nghỉ.
- `getActiveHistory(employeeId, day)` trả một dòng hoặc NULL nếu có khoảng trống. Nhiều dòng phù hợp dẫn tới lỗi 409. `getEmployeeHistories(employeeId, from, to)` trả các dòng giao với kỳ theo thứ tự thời gian, giữ các mốc gốc để đối soát. Payroll tương lai phải chia khoảng theo thay đổi giữa kỳ, xử lý khoảng trống và mâu thuẫn trước khi tính. Không lấy thông tin hiện tại thay lịch sử.
- Mỗi lần ghi dùng một connection và begin/commit/rollback. Khóa dòng nhân viên trước khi đọc lại lịch sử bằng FOR UPDATE trên MySQL, kể cả nhân viên chưa có lịch sử. Chỉ đóng nguồn chưa hết hạn, chưa có ngày nghỉ và được xác nhận. Nếu phát sinh chồng lấn hoặc lưu thất bại, rollback cả hai thay đổi. Xung đột khóa trả 409. Cần đảm bảo các hệ thống cùng ghi sử dụng chung quy ước khóa.
- Chưa có khóa kỳ thống nhất. Chặn ghi nếu có Workdays, lịch trực từ mốc bị ảnh hưởng hoặc Attendances từ đầu tháng liên quan. Khi sửa dùng ngày bắt đầu sớm hơn giữa dữ liệu cũ và mới. Khi tạo tiếp dùng ngày bắt đầu mới. Kiểm tra không giới hạn bởi expiry vì phân ca và tính công có thể tiếp tục dùng lịch sử sau ngày đó. Xóa còn kiểm tra liên kết trực tiếp từ contracts, appendix_contracts và attendances. Đây là kiểm tra thận trọng, có thể chặn cả hiệu chỉnh ghi chú. Chưa có cơ chế mở khóa hồi tố.
- Không đồng bộ Employees, không tạo AttGrades, không tính lại công. Workday dùng đơn vị lịch sử tại đầu ngày để tìm ca khi cần. Attendance lấy ID lịch sử tại cuối kỳ. Cả hai tiếp tục chọn phương thức từ AttGrades và AttGradeTypes. Duty có xét ngày hết hiệu lực. Các khác biệt này giữ nguyên. Payroll và Phase 17 vẫn chờ yêu cầu.

## Kiểm thử và bàn giao

Ngày 16/12/2026, PHP 8.2.0, CakePHP 5.4.3, thay đổi trên nền `4f24b8a`.

- [IntegrationTestTrait và SQLite](../../tests/TestCase/Controller/WorkHistoriesTest.php) đạt 8 test, 103 assertions. Bao gồm CRUD, quyền riêng và ADMIN, phân trang, ngày biên, khoảng trống, chồng lấn, rollback, danh mục thiếu, liên kết cũ và dữ liệu công.
- Hai tiến trình PHP cùng tạo một khoảng trên SQLite tạm cho một lần lưu và một xung đột 409. Chưa thử cạnh tranh ghi InnoDB.
- Chrome headless dùng HTML đã render, jqxWidgets thật và HTTP mô phỏng từ fixture SQLite. Đã kiểm danh sách, tìm và reset, tab theo nhân viên, gán dropdown, xem, thêm, sửa một trường, tạo tiếp, xóa và chống gửi lặp. Chưa nghiệm thu trên session và vai trò thật.
- MySQL local chỉ SELECT và SHOW. Đã kiểm danh sách, lọc, chi tiết, 14 nhóm tùy chọn và quyền còn thiếu. Không chạy script quyền. Không thử ghi trên database dùng chung.
- PHPUnit mặc định gặp 18 lỗi AttendancesTest vì thiếu `data/reference/hrm.sql`. Dùng schema tạm từ DDL nghiệp vụ trong repo và metadata sáu bảng Core local, chuẩn hóa cú pháp timestamp cho SQLite, toàn bộ 262 test đạt với 3.150 assertions. Đã bỏ tệp tạm. Cần snapshot chuẩn để tái lập trên môi trường khác.

Checkpoint tiếp theo cần duyệt quyền và phạm vi nhân viên, đối soát lịch sử cũ, kiểm thử ghi InnoDB trên datasource độc lập, chốt quy trình hồi tố và xác nhận có cần đồng bộ Employees hay không. Không tự động bật ghi chung hoặc triển khai Payroll.

## Phụ lục đối chiếu validator V1

Bảng dưới đây ghi nhận source V1 tại thời điểm khảo sát. Điều kiện ghi của V2 được mô tả ở các mục trên.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L72, maxLength L73, allowEmptyString L74 |
| `employee_code` | scalar L77, maxLength L78, allowEmptyString L79 |
| `employee_id` | nonNegativeInteger L82, allowEmptyString L83 |
| `employee_type_id` | nonNegativeInteger L86, allowEmptyString L87 |
| `payroll_table_id` | nonNegativeInteger L90, allowEmptyString L91 |
| `payroll_group_id` | nonNegativeInteger L94, allowEmptyString L95 |
| `att_grade_type_id` | nonNegativeInteger L98, allowEmptyString L99 |
| `employee_level_id` | nonNegativeInteger L102, allowEmptyString L103 |
| `employee_group_id` | nonNegativeInteger L106, allowEmptyString L107 |
| `org_structure_id` | nonNegativeInteger L110, allowEmptyString L111 |
| `location_id` | nonNegativeInteger L114, allowEmptyString L115 |
| `job_title_id` | nonNegativeInteger L118, allowEmptyString L119 |
| `position_id` | nonNegativeInteger L122, allowEmptyString L123 |
| `direct_supervisor_id` | nonNegativeInteger L126, allowEmptyString L127 |
| `senior_manager_id` | nonNegativeInteger L130, allowEmptyString L131 |
| `labor_form_id` | nonNegativeInteger L134, allowEmptyString L135 |
| `labor_type_id` | nonNegativeInteger L138, allowEmptyString L139 |
| `cost_center_id` | nonNegativeInteger L142, allowEmptyString L143 |
| `job_rotation_type` | nonNegativeInteger L146, allowEmptyString L147 |
| `date_effective` | dateTime L150, allowEmptyDateTime L151 |
| `date_expiry` | dateTime L154, allowEmptyDateTime L155 |
| `date_quit` | dateTime L158, allowEmptyDateTime L159 |
| `reason_resign_id` | nonNegativeInteger L162, allowEmptyString L163 |
| `other_reason_resign` | scalar L166, maxLength L167, allowEmptyString L168 |
| `description` | scalar L171, maxLength L172, allowEmptyString L173 |
| `created_by` | scalar L176, maxLength L177, allowEmptyString L178 |
| `modified_by` | scalar L181, maxLength L182, allowEmptyString L183 |
| `is_deleted` | boolean L186, allowEmptyString L187 |

Nguồn [src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php).
