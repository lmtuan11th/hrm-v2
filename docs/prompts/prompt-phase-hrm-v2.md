# Phase 1 — HRM V2 Source & Business Analysis

## 1. Bối cảnh

HRM V2 được khởi tạo từ CakePHP Application Starter v1.0.0.

HRM cũ đã phát triển phần lớn nghiệp vụ nhân sự, hợp đồng, chấm công, nghỉ phép, tăng ca, trực và ra trực.

Mục tiêu là chuyển đổi toàn bộ nghiệp vụ hiện có sang kiến trúc Application Starter, sau đó phát triển phân hệ tiền lương.

Không xây dựng lại Core và không triển khai Shared Core Plugin.

## 2. Source

Source nghiệp vụ cũ:

C:/xampp8_2/htdocs/hrm

GitHub:

https://github.com/lmtuan11th/hrm

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Chỉ được chỉnh sửa source HRM V2.

## 3. Nguồn phân tích

Đọc đầy đủ các thành phần trong HRM cũ:

- config/menu.php
- config/routes.php
- config và các file cấu hình nghiệp vụ
- src/Controller
- src/Controller/Concern
- src/Model/Table
- src/Model/Entity
- src/Policy
- src/Service
- src/Command
- templates
- templates/element
- webroot/js
- webroot/css
- data
- resources
- tests
- Database schema hoặc migration nếu có

Không chỉ dựa vào menu để thống kê chức năng.

Phải kiểm tra cả các chức năng không có menu, màn hình con, popup, API, Command, Service và các bảng danh mục phụ thuộc.

## 4. Phạm vi module đã nhận diện sơ bộ

### System

- Dashboard
- Users
- Roles
- Permissions
- UserPermissions

### Master Data

- Ethnics
- Religions
- Graduations
- Educations
- LaborTypes
- LaborForms
- ReasonResigns
- EmployeeLevels
- EmployeeGroups
- EmployeeTypes
- JobTitles
- Positions
- Regions
- RewardTypes
- DisciplineTypes
- FaultTypes

### Organization

- OrgStructures
- Departments
- Locations
- Companies

### Employee Management

- Employees
- EmployeeDocumentRequests
- EmployeeQualifications
- EmployeeCertificates
- EmployeeBankAccounts
- WorkHistories
- Rewards
- Disciplines

### Contract Management

- Contracts
- AppendixContracts
- ContractTypes
- AppContractTypes
- SalaryRanks
- SalaryRankDetails

### Attendance Configuration

- Shifts
- AttGradeTypes
- AttGrades
- Holidays
- LeaveTypes
- Rosters
- OrgRosters

### Attendance Transactions

- AttendanceLogs
- Workdays
- Attendances
- AttendanceItems
- LeaveDays
- Overtimes

### Duty Management

- DutyTypes
- DutyPolicies
- DutyCreditRules
- EmployeeDuties
- DutyRests
- DutyDailyAdjustments
- EmployeeDuties calendar

Danh sách này chỉ là phạm vi nhận diện ban đầu.

Phải kiểm tra source thực tế để xác định module đã có màn hình, module chỉ có Table, module chỉ được tham chiếu hoặc module chưa hoàn thành.

## 5. Phân tích từng màn hình

Đối với mỗi màn hình, lập tài liệu Functional Specification gồm:

1. Tên màn hình và mục đích.
2. Controller và Action.
3. URL và HTTP Method.
4. Permission.
5. Bộ lọc tìm kiếm.
6. Các cột danh sách.
7. Các nút chức năng.
8. Form nhập liệu.
9. Các tab và popup.
10. Dropdown và danh mục phụ thuộc.
11. Các trường bắt buộc.
12. Giá trị mặc định.
13. Validation.
14. Quy tắc nghiệp vụ.
15. Trạng thái và chuyển trạng thái.
16. Quy tắc thêm, sửa, xóa.
17. Soft delete.
18. Database schema.
19. Table associations.
20. Service dependencies.
21. Transaction.
22. Các trường hợp lỗi.
23. Test Cases.
24. Tiêu chí nghiệm thu.
25. Danh sách file tham chiếu trong HRM cũ.

Mỗi quy tắc nghiệp vụ cần có nguồn tham chiếu: đường dẫn file, tên method và vị trí dòng code nếu xác định được.

Không tự suy đoán nghiệp vụ chưa được thể hiện trong source.

## 6. Phân tích chuyên sâu Employees

Đọc EmployeesController và toàn bộ các thành phần liên quan.

Đặc biệt:

- EmployeeInputService.
- EmployeeAddressValidator.
- OrgStructureHierarchyService.
- OptionService.
- Employees/form_page.
- Employees/form.
- employees.js.
- employees-profile.js.
- tree-dropdown.js.

Thống kê chính xác 8 tab trong hồ sơ nhân viên.

Mô tả đầy đủ field của từng tab, kiểu dữ liệu, danh mục phụ thuộc, validation và logic lưu.

Bảo toàn:

- Lọc nhân viên theo ID danh mục.
- Lọc nhiều đơn vị tổ chức.
- Bao gồm đơn vị cấp con khi chọn đơn vị cha.
- Quan hệ địa chỉ.
- Input filtering.
- Dropdown ID rỗng chuyển thành NULL.
- Soft delete nhân viên.
- Bảo vệ audit fields và system fields.

## 7. Phân tích chuyên sâu Contracts

Phân tích Contracts và AppendixContracts theo mô hình Master–Detail.

Đặc biệt:

- ContractInputService.
- SalaryRanks.
- SalaryRankDetails.
- OptionService.
- Permission riêng của AppendixContracts.
- Quan hệ hợp đồng và phụ lục.
- Các điều kiện không cho xóa hợp đồng.
- Transaction.
- Validation thời gian và dữ liệu hợp đồng.

Không thay đổi tên field hoặc quy tắc nghiệp vụ khi chưa xác nhận.

## 8. Phân tích chuyên sâu Attendance

Phải phân biệt hai giai đoạn nghiệp vụ:

### Giai đoạn 1 — Workday Analysis

AttendanceLogs → WorkdayAnalysisService → Workdays.

### Giai đoạn 2 — Attendance Calculation

Workdays → AttendanceCalculationService → Attendances và AttendanceItems.

Đọc toàn bộ:

- WorkdayAnalysisService.
- AttendanceCalculationService.
- AttendanceLegacyPeriod.
- AttendanceLegacyGrade.
- AttendanceLegacyRoster.
- AttendanceLegacyWorkday.
- AttendanceLegacyEngine.
- DutyAdjustmentService.
- Các Table, Entity, Command và tests liên quan.

Lập tài liệu chính xác:

- Đầu vào.
- Đầu ra.
- Công thức.
- Điều kiện.
- Các nhánh xử lý.
- Thứ tự xử lý.
- Cách chọn phương thức tính công.
- Cách chọn roster.
- Cách xử lý lịch sử công tác.
- Cách xử lý nghỉ phép.
- Cách xử lý tăng ca.
- Ngày nghỉ lễ.
- Ca qua ngày.
- Workday chỉnh sửa thủ công.
- Phương thức NoInOut.
- Preview.
- Batch processing.
- Transaction.
- Error handling.
- Các trường hợp bỏ qua nhân viên.

Phải bảo toàn thuật toán hiện tại.

Không refactor hoặc tối ưu thuật toán ở Phase này.

Tạo danh sách Regression Test Cases để đối chiếu kết quả HRM cũ và HRM V2.

## 9. Phân tích chuyên sâu Duty Management

Đọc các module:

- DutyTypes.
- DutyPolicies.
- DutyCreditRules.
- EmployeeDuties.
- DutyRests.
- DutyDailyAdjustments.
- DutyCatalogConfig.
- DutyCatalogService.
- DutyCatalogCrudTrait.
- DutyAdjustmentService.

Mô tả:

- Loại trực.
- Chính sách trực.
- Khoảng thời gian áp dụng.
- Period mask.
- Quy tắc quy đổi công trực.
- Lịch trực theo tháng.
- Quy trình đăng ký ra trực.
- Ngày ra trực.
- Trạng thái duyệt.
- Đối soát công trực.
- Validation trùng lịch.
- Row locking.
- Tích hợp Workday.
- Tích hợp Attendance.

Giữ nguyên và phân tích hai feature flags:

- HRM.dutyAnalysisEnabled
- HRM.dutyCreditEnabled

Không tự bật các cấu hình này trong HRM V2.

## 10. Phân tích database

Thống kê toàn bộ bảng thực tế.

Đối với mỗi bảng:

- Tên bảng.
- Primary key.
- Columns.
- Data types.
- Default values.
- Nullable.
- Unique indexes.
- Audit fields.
- Soft delete.
- Associations.
- Module sử dụng.
- Quan hệ với System Core.
- Phương án giữ nguyên hoặc chuyển đổi.

Kiểm tra đặc biệt sự khác biệt giữa các audit fields kiểu cũ và chuẩn Starter.

Không tự chuẩn hóa hoặc đổi tên cột khi chưa được duyệt.

Nếu thiếu schema thực tế, ghi rõ Missing Evidence và liệt kê thông tin cần bổ sung.

## 11. Phân loại chuyển đổi

Phân loại mỗi module thành:

A. Standard CRUD.

B. Tree / Hierarchical CRUD.

C. Business CRUD.

D. Full-page Profile.

E. Master–Detail.

F. Calendar.

G. Report.

H. Business Processing Engine.

I. Command / Integration.

Đề xuất phương án áp dụng các Common của Application Starter cho từng loại.

Không áp dụng skill cakephp-crud một cách máy móc cho các Business Engine.

## 12. Tài liệu đầu ra

Tạo:

- docs/migration/source-analysis.md
- docs/migration/module-inventory.md
- docs/migration/screen-inventory.md
- docs/migration/database-comparison.md
- docs/migration/module-dependencies.md
- docs/migration/permission-mapping.md
- docs/migration/migration-plan.md
- docs/migration/migration-progress.md

Tạo tài liệu business:

- docs/business/business-overview.md
- docs/business/organization-hierarchy.md
- docs/business/employee-profile.md
- docs/business/contract-management.md
- docs/business/leave-management.md
- docs/business/overtime-management.md
- docs/business/roster-management.md
- docs/business/duty-management.md
- docs/business/workday-analysis.md
- docs/business/attendance-calculation.md

Tạo Functional Specification riêng theo từng module trong docs/requirements.

## 13. Trạng thái xác minh

Đối với mỗi chức năng, sử dụng một trong các trạng thái:

- VERIFIED_FROM_SOURCE
- PARTIALLY_IMPLEMENTED
- NEEDS_DATABASE_SCHEMA
- NEEDS_BUSINESS_CONFIRMATION
- NOT_IMPLEMENTED
- NOT_TESTED

Không đánh dấu hoàn thành chỉ vì tồn tại Controller hoặc Table.

## 14. Giới hạn

Chỉ phân tích và tạo tài liệu.

Không chỉnh sửa HRM cũ.

Không chỉnh sửa Application Starter.

Không chỉnh sửa code nghiệp vụ HRM V2.

Không tạo Shared Core Plugin.

Không nâng cấp dependencies.

Không chạy SQL hoặc migration.

Không kết nối production.

Không khởi chạy đồng bộ dữ liệu.

Không commit hoặc push.

Không sao chép secrets hoặc dữ liệu cá nhân thật vào tài liệu.

## 15. Báo cáo cuối Phase

Báo cáo:

- Tổng số module.
- Tổng số màn hình.
- Tổng số Table.
- Tổng số Service.
- Tổng số Command.
- Số module theo từng loại chuyển đổi.
- Danh sách chức năng chưa hoàn thành.
- Các rủi ro lớn.
- Database schema còn thiếu.
- Nghiệp vụ cần xác nhận.
- Thứ tự triển khai đề xuất.
- Danh sách tài liệu đã tạo.

Dừng lại sau khi hoàn thành Phase 1 để review trước khi triển khai Phase 2.

# HRM V2 — Additional UI and Module Architecture Requirements

Bổ sung các yêu cầu sau vào phạm vi Phase 1 — HRM V2 Source & Business Analysis.

## 1. Nguyên tắc tham chiếu source

HRM V1 chỉ được sử dụng làm nguồn tham chiếu:

- Nghiệp vụ.
- Database schema.
- Business rules.
- Validation.
- Công thức tính toán.
- Service dependencies.
- Quy trình xử lý.
- Các chức năng hiện có.

Application Starter là nguồn tham chiếu chính về:

- Kiến trúc lập trình.
- Controller pattern.
- CRUD pattern.
- Authentication.
- Authorization.
- API Response.
- Frontend Common.
- Backend Common.
- Common Elements.
- Design System.
- Layout.
- Coding conventions.

Không sao chép nguyên cách tổ chức giao diện của HRM V1 sang HRM V2.

## 2. Independent Module Architecture

Mỗi module nghiệp vụ phải có màn hình quản lý độc lập.

Không gộp nhiều danh mục hoặc nhiều module độc lập vào một màn hình bằng Tab, Accordion hoặc cơ chế chuyển đổi nội dung chung như HRM V1.

Mỗi module phải có:

- Controller riêng.
- Table và Entity tương ứng với dữ liệu thực tế.
- Policy riêng.
- Routes riêng.
- Permissions riêng.
- Template riêng.
- JavaScript riêng theo quy chuẩn Starter.
- Menu item riêng nếu là chức năng quản lý độc lập.
- Requirements riêng.
- Test cases riêng.

Ví dụ:

- Ethnics: /ethnics
- Religions: /religions
- Educations: /educations
- JobTitles: /job-titles
- Positions: /positions
- Employees: /employees
- Contracts: /contracts
- Rewards: /rewards
- Disciplines: /disciplines

Kiểm tra URL thực tế theo routing conventions của dự án.

Các module phải tái sử dụng Common Libraries của Application Starter, không tạo Common trùng lặp.

Không tạo một CRUD tổng hợp để quản lý nhiều bảng danh mục khác nhau trong cùng một màn hình.

## 3. Standard Master Data CRUD

Tất cả màn hình danh mục đơn giản phải sử dụng Standard CRUD Pattern của Application Starter.

Tham chiếu:

- DemoCategories.
- Skill cakephp-crud.
- AGENTS.md.
- Common Elements.
- CrudCommon.
- CrudUI.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- JqxCommon.

Màn hình danh sách phải có các thành phần phù hợp:

- Page Header.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Pagination.
- Loading State.
- Empty State.
- Modal Form.
- Permission-based Actions.

Sử dụng các nút chức năng phù hợp:

- Tìm kiếm.
- Thêm mới.
- Chỉnh sửa.
- Xóa.
- Làm mới.
- Xuất Excel nếu nghiệp vụ thực tế yêu cầu.

Không tự phát triển chức năng ngoài phạm vi source hoặc requirements đã duyệt.

## 4. Modal Popup Pattern

Các màn hình danh mục phải thực hiện thêm mới và chỉnh sửa bằng Bootstrap Modal Popup theo chuẩn Application Starter.

Không tạo trang add/edit độc lập cho các danh mục CRUD đơn giản.

Sử dụng chung Form Element cho thêm mới và chỉnh sửa.

### Create

- Reset toàn bộ form.
- Khởi tạo giá trị mặc định.
- Khởi tạo dropdown và các control cần thiết.
- Hiển thị Modal.
- Kiểm tra validation.
- Gửi dữ liệu bằng Axios thông qua Common CRUD.

### Edit

- Kiểm tra bản ghi được chọn.
- Lấy dữ liệu từ server theo chuẩn Starter.
- Binding dữ liệu vào form.
- Hiển thị cùng Modal.
- Kiểm tra validation và cập nhật.

### Save Success

- Hiển thị thông báo thành công.
- Đóng Modal.
- Refresh jqxGrid.
- Giữ điều kiện tìm kiếm hiện tại nếu phù hợp.
- Reset trạng thái form.

### Save Failed

- Không đóng Modal.
- Không làm mất dữ liệu người dùng.
- Hiển thị thông báo lỗi.
- Hiển thị validation errors theo Common.
- Reset loading state của nút lưu.

### Delete

- Kiểm tra permission.
- Hiển thị hộp thoại xác nhận.
- Kiểm tra các điều kiện nghiệp vụ trước khi xóa.
- Áp dụng soft delete theo quy chuẩn và schema thực tế.
- Refresh Grid sau khi thành công.

Không tự tạo cơ chế Modal hoặc CRUD mới nếu Starter đã hỗ trợ.

## 5. UI Pattern Classification

Phân loại toàn bộ màn hình HRM V1 theo các nhóm sau:

### A. Standard CRUD

- Một trang danh sách riêng.
- Thêm và sửa bằng Modal Popup.
- Sử dụng skill cakephp-crud.

### B. Tree CRUD

- Một trang quản lý cấu trúc cây riêng.
- Thêm và sửa bằng Modal Popup nếu phù hợp.
- Bảo toàn quan hệ cha con.

### C. Business CRUD

- Một trang quản lý nghiệp vụ riêng.
- Ưu tiên Modal Popup cho form đơn giản.
- Bảo toàn validation, transaction và business rules.

### D. Full-page Profile

Áp dụng cho Employees và các hồ sơ phức tạp.

- Danh sách riêng.
- Trang thêm mới riêng.
- Trang chỉnh sửa riêng.
- Có thể sử dụng Tab để phân chia thông tin của cùng một đối tượng.

### E. Master–Detail

Áp dụng cho Contracts và các nghiệp vụ có dữ liệu cha con.

- Danh sách Master riêng.
- Form Master dạng Full-page nếu phức tạp.
- Detail sử dụng Grid.
- Thêm và sửa Detail bằng Popup nếu phù hợp.
- Bảo toàn quan hệ dữ liệu và transaction.

### F. Calendar

Áp dụng cho lịch trực, lịch làm việc và các nghiệp vụ cần giao diện lịch.

### G. Business Processing

Áp dụng cho Workdays, Attendances, đối soát công trực và Payroll.

Không áp dụng Standard CRUD một cách máy móc.

### H. Report

Mỗi báo cáo là một màn hình độc lập.

### I. Integration / Command

Không bắt buộc tạo màn hình nếu nghiệp vụ hiện tại chỉ là Service hoặc CLI Command.

## 6. Tab Usage Rules

Chỉ được sử dụng Tab để phân chia thông tin thuộc cùng một đối tượng nghiệp vụ.

Ví dụ được phép:

- Các tab thông tin trong hồ sơ Employees.
- Các tab chi tiết của một hợp đồng.
- Các thông tin cấu hình thuộc cùng một đối tượng.

Không được phép:

- Gộp nhiều bảng danh mục thành một màn hình nhiều tab.
- Gộp Employees, Contracts, Rewards và Disciplines vào cùng màn hình.
- Gộp LeaveDays, Overtimes và Attendances vào cùng màn hình quản lý.
- Sử dụng một Controller tổng hợp để thay thế các module nghiệp vụ độc lập.

## 7. Screen Inventory

Cập nhật docs/migration/screen-inventory.md.

Mỗi màn hình phải có các thông tin:

- Module.
- Tên màn hình.
- Menu group.
- Menu item.
- Controller.
- Actions.
- URL.
- Permission.
- UI pattern.
- Create mode: Modal hoặc Full-page.
- Edit mode: Modal hoặc Full-page.
- Các màn hình con.
- Các dependency.
- Source references.
- Trạng thái nghiệp vụ.
- Phương án chuyển đổi sang HRM V2.

Tạo mapping giữa màn hình HRM V1 và màn hình HRM V2.

Nếu HRM V1 đang gộp nhiều chức năng trong một màn hình, phải đề xuất tách thành các màn hình độc lập trong HRM V2.

## 8. Documentation Updates

Cập nhật:

- AGENTS.md.
- docs/requirements/hrm-v2.md.
- docs/migration/screen-inventory.md.
- docs/migration/module-inventory.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.

Tạo thêm:

- docs/development/hrm-ui-standard.md.
- docs/migration/screen-mapping.md.

Ghi nhận quy định mỗi module có màn hình riêng và danh mục CRUD sử dụng Modal Popup là yêu cầu bắt buộc của HRM V2.

## 9. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo Shared Core Plugin.
- Không tạo lại Common đã tồn tại.
- Không sao chép nguyên UI HRM V1.
- Không thay đổi nghiệp vụ khi chưa được xác nhận.
- Không tự tạo các màn hình ngoài phạm vi nghiệp vụ.
- Không triển khai code nghiệp vụ trong Phase 1.
- Không tự commit hoặc push.

Ở giai đoạn hiện tại chỉ cập nhật tài liệu phân tích, quy chuẩn và kế hoạch chuyển đổi.

Báo cáo danh sách màn hình cần tách riêng, danh sách module sử dụng Modal Popup và danh sách module cần Full-page Form.

# Phase 2 — HRM Foundation

## 1. Bối cảnh

Phase 1 — Source & Business Analysis đã hoàn thành.

HRM V2 được khởi tạo từ CakePHP Application Starter v1.0.0.

Đã thống nhất:

- Không triển khai Shared Core Plugin.
- Mỗi module nghiệp vụ có màn hình độc lập.
- Không gộp nhiều module vào một màn hình như HRM V1.
- Màn hình danh mục sử dụng Modal Popup để thêm và chỉnh sửa.
- Hồ sơ phức tạp sử dụng Full-page Form.
- Giữ nguyên nghiệp vụ và thuật toán của HRM V1.
- Sử dụng kiến trúc, Common Libraries và Design System của Application Starter.

## 2. Source

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Chỉ được chỉnh sửa source HRM V2.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development.
- docs/migration/source-analysis.md.
- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/database-comparison.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/business.
- Skill cakephp-crud.

Phải sử dụng kết quả phân tích thực tế của Phase 1, không tự suy đoán nghiệp vụ.

## 4. Mục tiêu Phase 2

Chuyển Application Starter thành nền tảng chính thức của HRM V2.

Chuẩn bị đầy đủ kiến trúc, cấu hình, nhận diện ứng dụng, menu, quy chuẩn và System Core.

Chưa chuyển đổi các module nghiệp vụ nhân sự hoặc chấm công.

## 5. Review Phase 1

Trước khi chỉnh sửa source:

- Kiểm tra tính đầy đủ của tài liệu Phase 1.
- Kiểm tra danh sách module và màn hình.
- Kiểm tra mapping HRM V1 sang HRM V2.
- Kiểm tra dependencies.
- Kiểm tra các nghiệp vụ chưa xác minh.
- Kiểm tra quy định mỗi màn hình độc lập.
- Kiểm tra quy định Modal Popup cho danh mục.

Nếu phát hiện vấn đề, ghi nhận trong migration-progress.md.

Không tự mở rộng phạm vi nghiệp vụ.

## 6. Application Branding

Chuẩn hóa nhận diện phần mềm:

- Application Name: Human Resource Management.
- Application Short Name: HRM.
- Application Version: 2.0.0-dev.
- Base Starter Version: v1.0.0.

Kiểm tra và cập nhật các thành phần phù hợp:

- Browser title.
- Login page.
- Header.
- Sidebar.
- Footer.
- Dashboard.
- Logo.
- Favicon.
- Application metadata.

Nếu chưa có logo chính thức, sử dụng nhận diện hiện tại hoặc placeholder đơn giản.

Không thay đổi Design System hoặc viết lại layout Starter.

Không sử dụng tên WMS hoặc Application Starter ở các vị trí hiển thị dành cho người dùng HRM, ngoại trừ tài liệu kỹ thuật.

## 7. System Core

Kiểm tra và bảo toàn System Core từ Starter:

- Authentication.
- Authorization.
- Users.
- Roles.
- Permissions.
- UserRoles.
- RolePermissions.
- UserPermissions.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- AppController.
- API Error Middleware.
- JSON Response.
- Exception Handling.
- Audit fields.
- Validation.
- Session.
- CSRF.

Không sao chép đè toàn bộ System Core của HRM V1.

Phân tích sự khác biệt giữa Users của Starter và HRM V1.

Đặc biệt kiểm tra quan hệ Users với Employees.

Nếu cần bổ sung employee_id hoặc thay đổi schema, phải ghi nhận phương án trong database-comparison.md và chuyển sang Phase 3.

Không tự chỉnh sửa database ở Phase 2.

## 8. Menu Architecture

Đọc config/menu.php của HRM V1 và screen-inventory.md.

Thiết kế menu HRM V2 theo nhóm nghiệp vụ phù hợp:

- Tổng quan.
- Quản lý nhân sự.
- Cơ cấu tổ chức.
- Quản lý chấm công.
- Quản lý trực.
- Quản lý tiền lương.
- Danh mục nhân sự.
- Danh mục chấm công.
- Quản trị hệ thống.

Mỗi module độc lập phải có menu item riêng nếu nghiệp vụ yêu cầu.

Không gộp nhiều danh mục thành một màn hình nhiều tab.

Menu phải tuân thủ Permission-based Access của Starter.

Không hiển thị menu dẫn tới Controller hoặc Action chưa tồn tại.

Không tạo Controller giả hoặc màn hình nghiệp vụ giả chỉ để hiển thị menu.

Có thể lập danh sách menu dự kiến trong tài liệu và kích hoạt dần khi module hoàn thành.

Tạo docs/development/hrm-menu-structure.md.

## 9. Dashboard

Chuẩn bị Dashboard HRM V2 với layout hiện tại của Starter.

Chỉ sử dụng dữ liệu thực tế nếu đã có nguồn dữ liệu hợp lệ.

Không tạo số liệu nhân viên, chấm công, nghỉ phép hoặc lương giả như dữ liệu thật.

Nếu các module nghiệp vụ chưa được chuyển đổi, hiển thị trang tổng quan cơ bản hoặc Empty State phù hợp.

Chưa phát triển Dashboard báo cáo nghiệp vụ ở Phase này.

## 10. Frontend Common

Kiểm tra khả năng tái sử dụng các thành phần của Starter:

- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- JqxCommon.
- CrudCommon.
- CrudUI.
- Axios configuration.
- Notification.
- Loading Button.
- Common Modal.
- Common Elements.
- Common CSS.
- Design System.

Không tạo các Common mới trùng chức năng.

Không sao chép nguyên các Common từ HRM V1 sang HRM V2.

Nếu HRM V1 có chức năng Common cần thiết mà Starter chưa hỗ trợ, ghi nhận vào tài liệu và đề xuất bổ sung khi triển khai module liên quan.

Giữ DemoCategories làm module tham chiếu trong giai đoạn chuyển đổi.

## 11. UI Architecture

Tuân thủ docs/development/hrm-ui-standard.md.

Mỗi danh mục sử dụng:

- Trang danh sách độc lập.
- Controller riêng.
- Policy riêng.
- Permission riêng.
- Template riêng.
- JavaScript riêng.
- Common Elements.
- jqxGrid.
- Modal Popup thêm và sửa.
- Shared Form Element.

Employees và các hồ sơ phức tạp sử dụng Full-page Form.

Contracts và các nghiệp vụ cha con sử dụng Master–Detail.

Tab chỉ dùng để phân chia thông tin thuộc cùng một đối tượng nghiệp vụ.

Không sử dụng Tab để gộp nhiều module quản lý độc lập.

## 12. OptionService

Phân tích OptionService hiện tại của Starter và HRM V1.

Xác định:

- Danh mục dùng chung.
- Dropdown thông thường.
- Dropdown có điều kiện.
- Dropdown phụ thuộc nhau.
- Tree dropdown.
- Danh mục địa chỉ.
- Danh mục nhân sự.
- Danh mục hợp đồng.
- Danh mục chấm công.

Đề xuất phương án mở rộng OptionService theo từng module.

Không chuyển nguyên toàn bộ OptionService từ HRM V1 nếu các Table phụ thuộc chưa tồn tại.

Không tạo API danh mục gọi đến Table chưa được chuyển đổi.

Tạo docs/development/option-service-plan.md.

## 13. Business Configuration

Phân tích các constants, enums và configuration của HRM V1.

Bao gồm các cấu hình thực tế liên quan đến:

- Giới tính.
- Trạng thái nhân viên.
- Loại nhân viên.
- Loại hợp đồng.
- Trạng thái hợp đồng.
- Trạng thái duyệt.
- Nghỉ phép.
- Tăng ca.
- Ca làm việc.
- Phương thức tính công.
- Trực và ra trực.
- Workday.
- Attendance.

Không tự thay đổi giá trị ID hoặc enum.

Không tự tạo giá trị nghiệp vụ mới.

Phân biệt cấu hình dùng chung và cấu hình thuộc riêng từng module.

Ghi nhận phương án chuyển đổi trong docs/development/business-configuration.md.

Đặc biệt giữ nguyên cơ chế feature flags:

- HRM.dutyAnalysisEnabled.
- HRM.dutyCreditEnabled.

Không tự bật các tính năng trực và quy đổi công trực.

## 14. Environment Configuration

Chuẩn bị môi trường development độc lập:

- Application Name: HRM.
- Database dự kiến: hrm_v2_dev.
- Session Cookie: HRM_V2_SESSION.
- Cache Prefix: hrm_v2_.
- Timezone: Asia/Ho_Chi_Minh.
- Development Port: 8081.

Kiểm tra các tên biến môi trường thực tế được Starter hỗ trợ.

Không tạo biến môi trường không được ứng dụng sử dụng.

Cập nhật file cấu hình mẫu và tài liệu setup nếu cần.

Không ghi đè file .env chứa cấu hình local hiện tại.

Không sao chép SECURITY_SALT hoặc thông tin kết nối database từ HRM V1.

Không tự kết nối production.

Chưa chạy migration hoặc khởi tạo database.

## 15. Development Standards

Cập nhật AGENTS.md để bổ sung quy chuẩn HRM V2.

Bảo toàn:

- Coding conventions.
- Controller standards.
- Table và Entity standards.
- Policy standards.
- API Response standards.
- JavaScript standards.
- Common UI standards.
- CRUD standards.
- Error handling.
- Security rules.
- Audit rules.

Giữ nguyên skill cakephp-crud.

Bổ sung quy định sử dụng source HRM V1 làm nguồn tham chiếu nghiệp vụ.

Không tạo thêm skill nếu chưa có nhu cầu thực tế.

## 16. Starter Version Tracking

Tạo hoặc cập nhật:

docs/development/starter-version.md

Ghi nhận:

- Base repository.
- Base version.
- Commit gốc nếu xác định được.
- Các thay đổi riêng của HRM.
- Các bản cập nhật Starter đã áp dụng.
- Quy trình đồng bộ các bản sửa Common.

Không tạo Shared Core Plugin hoặc Composer Package.

## 17. Testing

Kiểm tra các thành phần đã có:

- PHP syntax.
- Composer configuration.
- Autoload.
- Routes.
- Menu configuration.
- Authentication configuration.
- Authorization configuration.
- System Core.
- Common assets.
- DemoCategories.
- Test configuration.

Chạy các kiểm tra an toàn không làm thay đổi database.

Nếu chưa có database HRM V2, ghi nhận các runtime tests chưa thể thực hiện.

Không đánh dấu PASS cho chức năng chưa được kiểm thử thực tế.

Không chạy test suite có khả năng ghi hoặc xóa dữ liệu khi chưa xác nhận database test độc lập.

## 18. Documentation

Tạo hoặc cập nhật:

- README.md.
- AGENTS.md.
- docs/development/starter-version.md.
- docs/development/hrm-menu-structure.md.
- docs/development/hrm-ui-standard.md.
- docs/development/option-service-plan.md.
- docs/development/business-configuration.md.
- docs/setup/installation.md.
- docs/migration/migration-progress.md.
- docs/migration/database-comparison.md nếu phát hiện khác biệt mới.

Tạo thêm:

docs/migration/phase-02-foundation-review.md

Tài liệu review phải ghi rõ những nội dung đã hoàn thành, chưa hoàn thành và cần chuyển sang Phase 3.

## 19. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo Shared Core Plugin.
- Không nâng cấp framework hoặc dependencies.
- Không chuyển đổi toàn bộ module nghiệp vụ.
- Không tạo các Controller nghiệp vụ giả.
- Không viết lại Common đã tồn tại.
- Không thay đổi thuật toán tính công.
- Không tự chạy SQL hoặc migration.
- Không tự đồng bộ dữ liệu.
- Không kết nối production.
- Không commit hoặc push.
- Không đưa secrets hoặc dữ liệu nhân viên thật vào source.

## 20. Báo cáo cuối Phase

Báo cáo:

1. Danh sách công việc đã hoàn thành.
2. Danh sách file tạo mới.
3. Danh sách file chỉnh sửa.
4. Các thay đổi về Application Configuration.
5. Kết quả kiểm tra System Core.
6. Cấu trúc menu HRM.
7. Các khác biệt Users và Employees.
8. Các Common cần bổ sung trong tương lai.
9. Các schema cần xử lý ở Phase 3.
10. Kết quả kiểm thử thực tế.
11. Các nội dung chưa kiểm thử.
12. Các rủi ro hoặc nghiệp vụ cần xác nhận.
13. Đề xuất kế hoạch Phase 3.

Dừng lại sau khi hoàn thành Phase 2 để review.

Không tự chuyển sang Phase 3.

# Phase 3 — HRM Database Migration

## 1. Bối cảnh

Đã hoàn thành:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.

HRM V2 được xây dựng trên CakePHP Application Starter v1.0.0.

Giữ nguyên kiến trúc Starter độc lập.

Không triển khai Shared Core Plugin.

Mục tiêu Phase 3 là chuẩn bị database hoàn chỉnh cho HRM V2, bảo toàn toàn bộ nghiệp vụ HRM V1 và tương thích với System Core của Application Starter.

## 2. Source

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source HRM V1 tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database đích dự kiến:

hrm_v2_dev

Chỉ được chỉnh sửa file trong HRM V2.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/business-configuration.md.
- docs/development/option-service-plan.md.
- docs/development/starter-version.md.
- docs/migration/source-analysis.md.
- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/database-comparison.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-02-foundation-review.md.
- docs/business.
- Database setup documentation của Starter.

Kiểm tra tên và đường dẫn thực tế của các tài liệu.

Không giả định file tồn tại nếu chưa kiểm tra.

## 4. Nguồn Database Schema

Kiểm tra tất cả nguồn schema có sẵn:

- data/reference/hrm-v1-schema.sql.
- data/reference/hrm-v1-master-data.sql.
- SQL scripts của HRM V1.
- SQL scripts của Application Starter.
- Migrations nếu có.
- Schema dùng cho tests.
- Table classes.
- Entity classes.
- Associations.
- Queries trong Controllers và Services.
- Queries trong Commands.

Ưu tiên cấu trúc SQL thực tế đã export.

Không sử dụng Entity hoặc Table class làm căn cứ duy nhất để suy đoán datatype, default value, indexes hoặc nullable.

Nếu thiếu schema, ghi rõ NEEDS_DATABASE_SCHEMA và liệt kê bảng cần bổ sung.

## 5. Phase 3.1 — Database Schema Analysis

Thống kê toàn bộ bảng của HRM V1 và Starter.

Đối với từng bảng, ghi nhận:

- Tên bảng.
- Module sử dụng.
- Primary key.
- Composite primary key nếu có.
- Columns.
- Datatypes.
- Length.
- Precision và scale.
- Nullable.
- Default values.
- Auto increment.
- Unique indexes.
- Normal indexes.
- Audit fields.
- Soft delete.
- Logical relationships.
- Table associations.
- Services sử dụng.
- Controllers sử dụng.
- Commands sử dụng.

Phân loại bảng:

A. System Core.

B. Master Data.

C. Organization.

D. Employee Management.

E. Employee Documents.

F. Contract Management.

G. Employee Records.

H. Attendance Configuration.

I. Roster Management.

J. Leave and Overtime.

K. Duty Management.

L. Workday Analysis.

M. Attendance Calculation.

N. Integration and Logs.

O. Payroll Related.

P. Unused hoặc chưa xác định.

Không xóa bảng chỉ vì chưa có Controller hoặc menu.

Tạo database-table-inventory.md.

## 6. Phase 3.2 — Database Design & Mapping

So sánh schema HRM V1 với Starter.

Phân loại từng bảng:

- KEEP_STARTER.
- KEEP_HRM_V1.
- MERGE_REQUIRED.
- ALTER_REQUIRED.
- NEEDS_REVIEW.
- NEEDS_DATABASE_SCHEMA.
- NOT_IN_SCOPE.

Đối với từng thay đổi đề xuất, ghi rõ:

- Cấu trúc hiện tại.
- Cấu trúc đề xuất.
- Lý do thay đổi.
- Module bị ảnh hưởng.
- Controller bị ảnh hưởng.
- Table và Entity bị ảnh hưởng.
- Service bị ảnh hưởng.
- Rủi ro.
- Mapping dữ liệu.
- Phương án kiểm thử.

Ưu tiên giữ nguyên tên bảng và field nghiệp vụ của HRM V1.

Không đổi tên bảng, field, kiểu dữ liệu hoặc giá trị enum chỉ để làm đẹp cấu trúc.

Các thay đổi chưa được xác nhận phải đánh dấu NEEDS_APPROVAL.

Không áp dụng các thay đổi NEEDS_APPROVAL vào bộ SQL chính thức.

## 7. System Core Database

Các bảng System Core ưu tiên cấu trúc từ Application Starter:

- users.
- roles.
- permissions.
- user_roles.
- role_permissions.
- user_permissions.

Kiểm tra tên bảng và cấu trúc thực tế.

Không copy đè toàn bộ System Core từ HRM V1.

Đặc biệt kiểm tra quan hệ giữa Users và Employees:

- HRM V1 đang liên kết theo field nào.
- Có employee_id hay không.
- Kiểu dữ liệu liên kết.
- Quan hệ một-một hoặc một-nhiều.
- Nullability.
- Unique index nếu nghiệp vụ yêu cầu.
- Điều kiện nhân viên nghỉ việc.
- Điều kiện khóa tài khoản.
- Các Service và Policy bị ảnh hưởng.

Không tự suy đoán quan hệ Users và Employees.

Đề xuất schema phù hợp dựa trên source thực tế.

Giữ nguyên cơ chế RolePermissions và UserPermissions từ Starter.

Không đưa tài khoản người dùng thật, password hashes hoặc dữ liệu quyền nội bộ từ HRM V1 sang database development.

## 8. Master Data Database

Thống kê toàn bộ bảng danh mục thực tế.

Bao gồm nhưng không giới hạn:

- ethnics.
- religions.
- graduations.
- educations.
- labor_types.
- labor_forms.
- reason_resigns.
- employee_levels.
- employee_groups.
- employee_types.
- job_titles.
- positions.
- regions.
- reward_types.
- discipline_types.
- fault_types.
- countries.
- provinces.
- districts.
- wards.
- nationalities.
- contract_types.
- app_contract_types.
- leave_types.

Danh sách trên chỉ mang tính tham chiếu.

Kiểm tra tên bảng thực tế và các dependency.

Các danh mục độc lập phải có cấu trúc phù hợp với Standard CRUD Pattern của Starter.

Bảo toàn ID và code nghiệp vụ.

Kiểm tra unique indexes đối với code hoặc tổ hợp field thực sự phải duy nhất.

Không tự thêm các field sort_order, is_active, description hoặc note nếu nghiệp vụ và schema không yêu cầu.

Không tạo một bảng danh mục tổng hợp để thay thế các bảng danh mục riêng.

## 9. Organization Database

Phân tích:

- OrgStructures.
- Departments.
- Locations.
- Companies.
- Positions.
- JobTitles.
- WorkHistories.

Xác định bảng thực tế.

Bảo toàn cấu trúc cây tổ chức:

- Quan hệ cha con.
- Cấp tổ chức.
- Root node.
- Thứ tự hiển thị.
- Các field đường dẫn hoặc tree metadata nếu có.
- Quan hệ nhân viên với đơn vị.
- Lịch sử công tác.
- Quan hệ với lịch làm việc.
- Quan hệ với phương thức tính công.

Không chuyển mô hình cây sang cấu trúc mới khi chưa xác nhận ảnh hưởng nghiệp vụ.

## 10. Employee Database

Phân tích toàn bộ schema Employees và các bảng liên quan.

Bao gồm:

- Hồ sơ cá nhân.
- Thông tin liên hệ.
- Thông tin công việc.
- Địa chỉ thường trú.
- Địa chỉ hiện tại.
- Quốc tịch.
- Dân tộc.
- Tôn giáo.
- Trình độ.
- Hồ sơ nhân viên.
- Chứng chỉ.
- Trình độ chuyên môn.
- Tài khoản ngân hàng.
- Quá trình công tác.
- Khen thưởng.
- Kỷ luật.

Kiểm tra chính xác các field tương ứng với 8 tab hồ sơ nhân viên trong HRM V1.

Bảo toàn quan hệ địa chỉ hành chính cũ và mới.

Không xóa district_id hoặc các field địa chỉ cũ chỉ vì danh mục hành chính mới sử dụng hai cấp.

Kiểm tra các ràng buộc nghiệp vụ đã triển khai trong EmployeeInputService và EmployeeAddressValidator.

Không đưa dữ liệu nhân viên thật vào seed hoặc fixtures.

## 11. Contract Database

Phân tích:

- contracts.
- appendix_contracts.
- contract_types.
- app_contract_types.
- salary_ranks.
- salary_rank_details.
- Các bảng được tham chiếu thực tế.

Bảo toàn quan hệ Master–Detail giữa hợp đồng và phụ lục.

Kiểm tra:

- Employee ID.
- Contract ID.
- Contract Type.
- Ngày bắt đầu.
- Ngày kết thúc.
- Ngày ký.
- Thời hạn.
- Trạng thái.
- Mức lương.
- Thang bảng lương.
- Các field tiền tệ.
- Các field phụ lục.
- Điều kiện xóa hợp đồng.

Không thay đổi precision và scale của các field tiền lương nếu chưa đánh giá ảnh hưởng.

## 12. Attendance Configuration Database

Phân tích:

- shifts.
- att_grade_types.
- att_grades.
- rosters.
- org_rosters.
- holidays.
- leave_types.
- Các bảng cấu hình chấm công khác.

Kiểm tra:

- Ca làm việc.
- Ca qua ngày.
- Giờ vào.
- Giờ ra.
- Giờ nghỉ.
- Thời gian cho phép đi muộn.
- Thời gian cho phép về sớm.
- Phương thức tính công.
- NoInOut.
- Lịch làm việc.
- Thời gian hiệu lực.
- Lịch sử thay đổi.
- Quan hệ nhân viên và đơn vị.

Bảo toàn giá trị cấu hình và enum đang được sử dụng trong các Service tính công.

Không đơn giản hóa cấu trúc ca làm việc nếu chưa đánh giá thuật toán phụ thuộc.

## 13. Leave and Overtime Database

Phân tích:

- leave_days.
- leave_types.
- overtimes.
- Các bảng phê duyệt hoặc liên quan thực tế.

Bảo toàn:

- Employee ID.
- Approver ID.
- Leave Type.
- Trạng thái duyệt.
- Ngày bắt đầu.
- Ngày kết thúc.
- Số lượng ngày nghỉ.
- Số lượng giờ.
- Loại tăng ca.
- Ca làm việc.
- Các field được sử dụng trong WorkdayAnalysisService và AttendanceCalculationService.

Không tự thay đổi quy tắc trạng thái hoặc công thức tính.

## 14. Duty Management Database

Phân tích:

- duty_types.
- duty_policies.
- duty_credit_rules.
- employee_duties.
- duty_rests.
- duty_daily_adjustments.
- Các bảng phụ thuộc thực tế.

Bảo toàn:

- Loại trực.
- Chính sách trực.
- Thời gian hiệu lực.
- Period mask.
- Bitmask.
- Quy tắc quy đổi công trực.
- Trạng thái duyệt.
- Ngày trực.
- Ngày ra trực.
- Quan hệ trực và ra trực.
- Quan hệ với Workdays.
- Quan hệ với Attendance.

Kiểm tra indexes và các điều kiện liên quan đến row locking.

Không tự bật feature flags:

- HRM.dutyAnalysisEnabled.
- HRM.dutyCreditEnabled.

## 15. Workday and Attendance Database

Đây là nhóm bảng có mức độ rủi ro cao.

Phân tích:

- attendance_logs.
- workdays.
- attendances.
- attendance_items.
- Các bảng phụ thuộc thực tế.

Đọc và đối chiếu toàn bộ:

- WorkdayAnalysisService.
- AttendanceCalculationService.
- AttendanceLegacyPeriod.
- AttendanceLegacyGrade.
- AttendanceLegacyRoster.
- AttendanceLegacyWorkday.
- AttendanceLegacyEngine.
- DutyAdjustmentService.
- Commands đồng bộ dữ liệu chấm công.

Kiểm tra:

- Primary key.
- Composite keys nếu có.
- Employee ID.
- Mã máy chấm công.
- Ngày giờ log.
- Ngày công.
- Kỳ tính công.
- Ca làm việc.
- Các field kết quả phân tích.
- Các field kết quả tính công.
- Các field điều chỉnh thủ công.
- Các field trạng thái.
- Các indexes phục vụ truy vấn theo nhân viên và thời gian.
- Các field phục vụ đồng bộ SQL Server sang MySQL.

Không thay đổi schema theo hướng làm mất khả năng chạy thuật toán hiện tại.

Không chuyển đổi kiểu dữ liệu thời gian, precision hoặc đơn vị tính khi chưa kiểm chứng.

Không tự thêm unique index nếu chưa xác định quy tắc nghiệp vụ về bản ghi trùng.

## 16. Database Standards

Tuân thủ quy chuẩn thực tế của Application Starter:

- snake_case.
- Tên bảng số nhiều nếu phù hợp cấu trúc hiện tại.
- Primary key đúng kiểu dữ liệu.
- TINYINT(1) cho boolean khi phù hợp.
- DATE cho dữ liệu ngày.
- DATETIME cho dữ liệu ngày giờ.
- DECIMAL cho dữ liệu tiền tệ.
- utf8mb4.
- InnoDB.
- COMMENT cho các field nghiệp vụ cần thiết.
- Audit fields theo Starter.
- Soft delete theo nghiệp vụ.
- Không bổ sung foreign key constraint vật lý theo quy chuẩn hiện tại.

Không áp dụng máy móc cùng một cấu trúc audit cho mọi bảng.

Các association vẫn phải được khai báo đúng trong CakePHP và có index phù hợp.

Đề xuất các kiểm tra toàn vẹn dữ liệu để phát hiện orphan records.

Kiểm tra signed và unsigned của các cột ID liên kết.

Kiểm tra collation và charset tương thích với database server mục tiêu.

## 17. Audit Field Mapping

So sánh audit fields HRM V1 với Starter.

Kiểm tra:

- created_by.
- modified_by.
- created.
- modified.
- is_deleted.
- Các field audit tên khác trong HRM V1.

Xác định dữ liệu audit lưu username, user ID hay giá trị khác.

Không tự chuyển username thành ID hoặc ID thành username.

Lập mapping rõ ràng.

Bảo toàn audit fields nghiệp vụ riêng như người duyệt, ngày duyệt hoặc người điều chỉnh.

Không nhầm business audit với system audit.

## 18. Index and Data Integrity Review

Kiểm tra indexes hiện tại và đề xuất indexes cần thiết dựa trên:

- Điều kiện WHERE.
- JOIN.
- ORDER BY.
- Điều kiện lọc ngày.
- Điều kiện lọc employee_id.
- Điều kiện lọc organization ID.
- Soft delete.
- Code danh mục.
- Kỳ tính công.
- Dữ liệu máy chấm công.

Không tự thêm index cho tất cả columns.

Không tạo indexes trùng lặp hoặc dư thừa.

Không áp dụng unique constraint mới nếu chưa xác minh nghiệp vụ và dữ liệu hiện tại.

Chuẩn bị các SQL kiểm tra:

- Duplicate records.
- Orphan records.
- Invalid references.
- Invalid dates.
- Invalid enum values.
- Missing required fields.

Các SQL kiểm tra phải ở chế độ đọc, không xóa hoặc sửa dữ liệu.

## 19. Seed Data

Phân loại dữ liệu cần khởi tạo:

A. System seeds.

B. Master data seeds.

C. Business configuration seeds.

D. Demo data.

System seeds phải kế thừa cơ chế hiện có của Starter.

Giữ nguyên ID và code quan trọng.

Seed permission phải phù hợp permission-mapping.md.

Phân biệt permission của module đã triển khai và permission dự kiến.

Không kích hoạt menu cho module chưa triển khai.

Không đưa dữ liệu nhân viên thật, hợp đồng thật, chấm công thật hoặc thông tin tài khoản thật vào seed.

Không hardcode password quản trị.

Sử dụng CreateAdminCommand hoặc cơ chế chính thức của Starter để tạo Admin.

Demo data phải tách riêng và không tự import vào môi trường production.

Kiểm tra giấy phép và nguồn dữ liệu danh mục nếu cần phân phối.

## 20. Phase 3.3 — SQL Initialization Scripts

Kiểm tra cơ chế khởi tạo database hiện tại của Application Starter.

Ưu tiên tái sử dụng cơ chế này.

Không tự tạo thêm một hệ thống migration khác nếu Starter đã có quy trình phù hợp.

Tổ chức bộ SQL theo các nhóm:

- System schema.
- Master data schema.
- Organization schema.
- Employee schema.
- Employee document schema.
- Contract schema.
- Employee record schema.
- Attendance configuration schema.
- Roster schema.
- Leave and overtime schema.
- Duty schema.
- Workday schema.
- Attendance schema.
- Integration schema.
- System seeds.
- Master data seeds.
- Business configuration seeds.
- Optional demo data.
- Read-only verification queries.

Có thể chia file theo từng module hoặc nhóm nghiệp vụ, nhưng phải phù hợp quy chuẩn hiện có của dự án.

Tạo một entry point hoặc hướng dẫn thứ tự import rõ ràng.

Không sử dụng DROP DATABASE.

Không sử dụng DROP TABLE hoặc TRUNCATE trong bộ script khởi tạo mặc định.

Không sử dụng lệnh có thể ghi đè dữ liệu hiện tại một cách âm thầm.

Không chứa USE trỏ đến database HRM V1 hoặc production.

Bộ script mặc định chỉ phục vụ database mới, rỗng.

Không tích hợp script khởi tạo với tự động khởi chạy ứng dụng.

## 21. CakePHP Compatibility

Kiểm tra khả năng tương thích giữa schema đề xuất và CakePHP 5 hiện tại.

Kiểm tra:

- Table naming.
- Entity naming.
- Primary keys.
- Composite primary keys.
- Associations.
- Timestamp behavior.
- Validation.
- Application rules.
- Audit helper.
- Soft delete.
- Authentication identity.
- Authorization.

Không tạo hàng loạt Controller, Table, Entity hoặc Policy nghiệp vụ trong Phase này.

Việc chuyển đổi từng module sẽ thực hiện ở các Phase sau.

Nếu System Core hiện tại cần chỉnh sửa để tương thích schema mới, lập danh sách đề xuất riêng.

Không thay đổi System Core nếu chưa có nhu cầu thực tế.

## 22. Payroll Preparation

Thống kê các bảng tiền lương đã tồn tại trong HRM V1 hoặc được các module hiện tại tham chiếu.

Ví dụ:

- SalaryRanks.
- SalaryRankDetails.
- PayrollGroups.
- PayrollTables.

Kiểm tra tên và schema thực tế.

Bảo toàn những bảng đang được Contracts hoặc Employees sử dụng.

Chưa thiết kế toàn bộ nghiệp vụ tiền lương mới.

Không tự tạo công thức tính lương.

Các bảng Payroll chưa có nghiệp vụ xác nhận sẽ được phát triển ở Phase 17.

## 23. Database Documentation

Tạo hoặc cập nhật:

- docs/migration/database-table-inventory.md.
- docs/migration/database-comparison.md.
- docs/migration/database-schema-mapping.md.
- docs/migration/database-index-review.md.
- docs/migration/database-data-mapping.md.
- docs/migration/database-seed-plan.md.
- docs/migration/database-migration-guide.md.
- docs/migration/database-validation-checklist.md.
- docs/migration/phase-03-database-review.md.
- docs/migration/migration-progress.md.
- docs/setup/database-setup.md.

Tạo thêm docs/database/data-dictionary.md.

Data dictionary phải mô tả ý nghĩa của các bảng và field dựa trên bằng chứng thực tế.

Nếu tài liệu quá lớn, chia theo từng nhóm nghiệp vụ.

Mỗi bảng cần có source reference để truy vết.

## 24. Database Installation Guide

Chuẩn bị hướng dẫn cho người dùng:

1. Tạo database hrm_v2_dev.
2. Kiểm tra charset và collation.
3. Cấu hình môi trường local.
4. Import schema theo đúng thứ tự.
5. Import system seeds.
6. Import master data seeds.
7. Import business configuration seeds đã được duyệt.
8. Tạo tài khoản Admin.
9. Chạy SQL kiểm tra toàn vẹn dữ liệu.
10. Kiểm tra đăng nhập.
11. Kiểm tra Users, Roles và Permissions.
12. Kiểm tra DemoCategories nếu còn sử dụng.
13. Chuẩn bị Phase 4.

Kiểm tra chính xác tên biến môi trường và command có trong source.

Không tự chạy các lệnh này.

## 25. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo Shared Core Plugin.
- Không tự nâng cấp framework.
- Không tự kết nối production.
- Không tự chạy SQL.
- Không tự chạy migration.
- Không tự import dữ liệu.
- Không xóa dữ liệu.
- Không tự khởi chạy Command đồng bộ.
- Không thay đổi thuật toán tính công.
- Không chuyển đổi toàn bộ module nghiệp vụ.
- Không tự commit hoặc push.
- Không đưa secrets vào source.
- Không đưa dữ liệu cá nhân thật vào repository.
- Không đánh dấu PASS cho các kiểm thử chưa được thực hiện.

Chỉ chuẩn bị tài liệu, database schema, seed scripts và verification queries.

## 26. Báo cáo cuối Phase

Báo cáo đầy đủ:

1. Tổng số bảng Starter.
2. Tổng số bảng HRM V1 xác minh được.
3. Tổng số bảng HRM V2 dự kiến.
4. Số bảng KEEP_STARTER.
5. Số bảng KEEP_HRM_V1.
6. Số bảng MERGE_REQUIRED.
7. Số bảng ALTER_REQUIRED.
8. Số bảng NEEDS_REVIEW.
9. Số bảng thiếu schema.
10. Số bảng chưa xác định nghiệp vụ.
11. Các thay đổi schema cần phê duyệt.
12. Các indexes cần bổ sung.
13. Các rủi ro ảnh hưởng đến tính công.
14. Các khác biệt giữa Users và Employees.
15. Các file SQL đã tạo.
16. Các tài liệu đã tạo.
17. Thứ tự import.
18. Các kiểm tra đã thực hiện.
19. Các kiểm tra chưa thực hiện.
20. Công việc cần người dùng xác nhận.

Dừng lại sau khi hoàn thành Phase 3.1 đến 3.3.

Chờ review schema và SQL trước khi thực hiện Phase 3.4 — Database Installation.

Không tự chuyển sang Phase 4 — Master Data.

# Phase 3 — Database Schema Reference Update

Tôi vừa bổ sung file SQL thực tế của database HRM V1 vào source HRM V2.

Đường dẫn:

`C:/xampp8_2/htdocs/hrm-v2/data/reference/hrm.sql`

## 1. Yêu cầu

Tiếp tục Phase 3 đã thực hiện trước đó.

Không cần thực hiện lại toàn bộ Phase 3 từ đầu.

Sử dụng file data/reference/hrm.sql làm nguồn tham chiếu chính thức cho cấu trúc database HRM V1, kết hợp đối chiếu với source code HRM V1 và Application Starter.

## 2. Kiểm tra file SQL

Đọc và phân tích toàn bộ file hrm.sql.

Xác định:

- Tổng số bảng.
- Danh sách bảng.
- Cấu trúc columns.
- Primary keys.
- Composite primary keys.
- Data types.
- Default values.
- Nullable.
- Auto increment.
- Indexes.
- Unique indexes.
- Charset và collation.
- Audit fields.
- Soft delete.
- Các quan hệ dữ liệu.
- File có chứa dữ liệu INSERT hay chỉ chứa schema.

Nếu file có chứa dữ liệu thực tế, không sao chép dữ liệu cá nhân, tài khoản, mật khẩu hoặc dữ liệu nghiệp vụ nhạy cảm vào source HRM V2.

## 3. Đối chiếu với kết quả Phase 3 trước đó

Kiểm tra toàn bộ tài liệu và SQL scripts đã tạo trong Phase 3.

Xác định:

- Các bảng trước đây thiếu schema.
- Các bảng đã phân tích nhưng chưa chính xác.
- Các field còn thiếu.
- Các datatype chưa đúng.
- Các indexes còn thiếu.
- Các default values chưa đúng.
- Các bảng chưa được nhận diện.
- Các dependency chưa được xác định.
- Các schema đã được suy luận từ source nhưng chưa có bằng chứng SQL.

Cập nhật lại những nội dung chưa chính xác dựa trên file hrm.sql.

Không tạo thêm tài liệu trùng lặp nếu tài liệu tương ứng đã tồn tại.

## 4. Nguyên tắc xây dựng database HRM V2

- System Core ưu tiên sử dụng cấu trúc Application Starter.
- Các bảng nghiệp vụ ưu tiên giữ nguyên cấu trúc HRM V1.
- Bảo toàn tên bảng và field nghiệp vụ.
- Bảo toàn ID và giá trị enum.
- Bảo toàn primary keys và composite keys.
- Bảo toàn precision và scale.
- Không tự đổi kiểu dữ liệu khi chưa xác định ảnh hưởng.
- Không tự thêm foreign key constraints vật lý.
- Không thiết kế lại toàn bộ database.
- Không làm thay đổi thuật toán tính công.

Đặc biệt kiểm tra kỹ Users, Employees, Contracts, Workdays, Attendances, AttendanceItems, AttendanceLogs và các bảng nghiệp vụ trực.

## 5. Phân loại dữ liệu khởi tạo

Nếu hrm.sql chứa dữ liệu INSERT, phân loại thành:

- System Data.
- Master Data.
- Business Configuration.
- Employee Data.
- Transaction Data.
- Attendance Data.
- Sensitive Data.

Chỉ chuẩn bị seed cho dữ liệu danh mục và cấu hình đã xác định an toàn, có thể tái sử dụng.

Không chuyển dữ liệu nhân viên thật, tài khoản ngân hàng, giấy tờ cá nhân, hợp đồng, mật khẩu hoặc dữ liệu chấm công thật vào repository.

Không sao chép password hashes từ HRM V1.

## 6. Cập nhật SQL Scripts

Kiểm tra và cập nhật các SQL scripts đã tạo trong Phase 3.

Đảm bảo:

- Schema khớp với cấu trúc thực tế đã xác minh.
- Không thiếu bảng nghiệp vụ.
- Không thiếu các field cần thiết.
- Không thiếu dependency.
- Không tự thay đổi công thức nghiệp vụ.
- Không chứa DROP DATABASE hoặc thao tác phá hủy dữ liệu.
- Không chứa USE trỏ đến database HRM V1 hoặc production.
- Bộ SQL phục vụ khởi tạo database hrm_v2_dev mới và rỗng.

Các thay đổi schema chưa được xác nhận phải đánh dấu NEEDS_APPROVAL.

Không áp dụng các thay đổi NEEDS_APPROVAL vào SQL chính thức.

## 7. Bảo mật file tham chiếu

Kiểm tra .gitignore và đảm bảo thư mục sau không được commit:

/data/reference/

Không commit file hrm.sql.

Không sửa nội dung file SQL tham chiếu gốc.

Nếu file đã được Git theo dõi, báo cáo để xử lý riêng.

## 8. Cập nhật tài liệu

Cập nhật các tài liệu Phase 3 hiện có:

- docs/migration/database-table-inventory.md
- docs/migration/database-comparison.md
- docs/migration/database-schema-mapping.md
- docs/migration/database-index-review.md
- docs/migration/database-data-mapping.md
- docs/migration/database-seed-plan.md
- docs/migration/database-migration-guide.md
- docs/migration/database-validation-checklist.md
- docs/migration/phase-03-database-review.md
- docs/migration/migration-progress.md
- docs/database/data-dictionary.md
- docs/setup/database-setup.md

Cập nhật trạng thái NEEDS_DATABASE_SCHEMA đối với các bảng đã được xác minh từ hrm.sql.

## 9. Báo cáo kết quả

Báo cáo:

1. Tổng số bảng thực tế trong hrm.sql.
2. Tổng số bảng dự kiến của HRM V2.
3. Số bảng được xác minh bổ sung.
4. Số bảng còn thiếu schema.
5. Các khác biệt so với phân tích Phase 3 trước đó.
6. Các bảng và fields được điều chỉnh.
7. Các thay đổi cần người dùng phê duyệt.
8. Các dữ liệu danh mục có thể tái sử dụng.
9. Các file SQL đã cập nhật.
10. Danh sách tài liệu đã cập nhật.
11. Thứ tự import database HRM V2.
12. Các rủi ro còn tồn tại.

## 10. Giới hạn

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không chỉnh sửa file hrm.sql gốc.
- Không tự chạy SQL hoặc migration.
- Không tự import database.
- Không kết nối production.
- Không chỉnh sửa thuật toán nghiệp vụ.
- Không triển khai các màn hình CRUD.
- Không tự commit hoặc push.

Hoàn thiện Phase 3.1 đến Phase 3.3 dựa trên schema thực tế vừa bổ sung.

Dừng lại để review trước khi thực hiện Phase 3.4 — Database Installation.

# Phase 3.4 — Database Installation

## 1. Bối cảnh

Đã thực hiện:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3.1 — Database Schema Analysis.
- Phase 3.2 — Database Design & Mapping.
- Phase 3.3 — SQL Initialization Scripts.
- Database Schema Reference Update.

File SQL thực tế của HRM V1:

C:/xampp8_2/htdocs/hrm-v2/data/reference/hrm.sql

File này chỉ được sử dụng làm nguồn tham chiếu, không được import trực tiếp vào HRM V2.

## 2. Mục tiêu

Chuẩn bị cài đặt database HRM V2 hoàn chỉnh, độc lập và tương thích với Application Starter.

Database đích:

hrm_v2_dev

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Môi trường development:

- Windows.
- XAMPP.
- PHP 8.2.
- MySQL hoặc MariaDB.
- CakePHP theo composer.lock hiện tại.
- Development port 8081.

Chỉ được chỉnh sửa source HRM V2.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- docs/requirements/hrm-v2.md.
- docs/setup/database-setup.md.
- docs/setup/installation.md.
- docs/migration/database-comparison.md.
- docs/migration/database-table-inventory.md.
- docs/migration/database-schema-mapping.md.
- docs/migration/database-data-mapping.md.
- docs/migration/database-index-review.md.
- docs/migration/database-seed-plan.md.
- docs/migration/database-migration-guide.md.
- docs/migration/database-validation-checklist.md.
- docs/migration/phase-03-database-review.md.
- docs/migration/migration-progress.md.
- docs/database/data-dictionary.md.

Kiểm tra đường dẫn và tên file thực tế.

Không tạo lại tài liệu trùng lặp nếu đã có.

## 4. Pre-installation Review

Kiểm tra toàn bộ kết quả Phase 3.1 đến 3.3.

Xác định:

- Tổng số bảng trong schema HRM V1.
- Tổng số bảng trong schema HRM V2.
- Danh sách bảng System Core.
- Danh sách bảng nghiệp vụ.
- Danh sách bảng danh mục.
- Danh sách bảng seed.
- Danh sách bảng chưa xác minh.
- Danh sách thay đổi schema cần phê duyệt.
- Danh sách vấn đề có thể cản trở việc cài đặt.

Kiểm tra các trạng thái:

- NEEDS_APPROVAL.
- NEEDS_DATABASE_SCHEMA.
- NEEDS_REVIEW.
- BLOCKED.

Nếu còn vấn đề ảnh hưởng trực tiếp đến quá trình cài đặt, phải báo cáo rõ.

Không tự áp dụng các thay đổi chưa được phê duyệt.

Không đánh dấu database READY nếu còn vấn đề nghiêm trọng chưa được giải quyết.

## 5. SQL Script Review

Đọc toàn bộ bộ SQL chính thức được tạo trong Phase 3.

Kiểm tra:

- SQL syntax.
- Duplicate table definitions.
- Duplicate column definitions.
- Duplicate index definitions.
- Primary keys.
- Composite primary keys.
- Auto increment.
- Data types.
- Default values.
- Nullable.
- Charset.
- Collation.
- Storage engine.
- Table dependencies.
- Seed dependencies.

Kiểm tra tương thích với phiên bản MySQL hoặc MariaDB thực tế trên môi trường development.

Đặc biệt kiểm tra:

- Collation không được hỗ trợ.
- DATETIME defaults.
- DATE defaults.
- JSON datatype.
- DECIMAL precision.
- Signed và unsigned.
- Reserved keywords.
- Index length.
- Strict SQL mode.

Không tự thay đổi datatype hoặc cấu trúc nghiệp vụ chỉ để giải quyết lỗi tương thích khi chưa đánh giá ảnh hưởng.

## 6. SQL Safety Review

Kiểm tra toàn bộ các file SQL sẽ được import.

Không cho phép:

- DROP DATABASE.
- DROP TABLE trong bộ cài đặt mặc định.
- TRUNCATE TABLE.
- DELETE dữ liệu hiện tại.
- USE trỏ tới database HRM V1.
- USE trỏ tới database production.
- Thao tác ghi vào database khác.
- Hardcoded credentials.
- Password hashes của tài khoản thật.
- Dữ liệu nhân viên thật.
- Dữ liệu hợp đồng thật.
- Dữ liệu chấm công thật.
- Dữ liệu ngân hàng hoặc giấy tờ cá nhân.

Bộ cài đặt mặc định chỉ phục vụ database mới và rỗng.

Không sử dụng file data/reference/hrm.sql làm file cài đặt.

Kiểm tra file này đã được gitignore.

## 7. Database Installation Order

Xác định chính xác danh sách file SQL và thứ tự import.

Ưu tiên sử dụng cấu trúc SQL hiện có đã được tạo trong Phase 3.

Thứ tự tổng quát:

1. System Core Schema.
2. Master Data Schema.
3. Organization Schema.
4. Employee Schema.
5. Employee Document Schema.
6. Contract Schema.
7. Employee Records Schema.
8. Attendance Configuration Schema.
9. Roster Schema.
10. Leave and Overtime Schema.
11. Duty Schema.
12. Workday Schema.
13. Attendance Schema.
14. Integration Schema.
15. System Seeds.
16. Master Data Seeds.
17. Approved Business Configuration Seeds.

Điều chỉnh thứ tự theo dependency thực tế.

Không tự tạo thêm bộ SQL trùng lặp với bộ SQL đã có.

Nếu bộ cài đặt gồm nhiều file, có thể đề xuất một entry point hoặc script hỗ trợ import theo thứ tự.

Script hỗ trợ phải kiểm tra đúng database đích và dừng khi phát sinh lỗi.

Không tự thực thi script.

## 8. Database Creation

Chuẩn bị câu lệnh tạo database:

hrm_v2_dev

Kiểm tra charset và collation phù hợp với schema đã được review và database server thực tế.

Nếu database hrm_v2_dev đã tồn tại:

- Không xóa database.
- Không ghi đè dữ liệu.
- Không tự import chồng lên các bảng hiện tại.
- Báo cáo tình trạng database.
- Đề xuất phương án xử lý an toàn.

Chỉ cung cấp hướng dẫn để người dùng thực hiện.

## 9. System Core Seeds

Kiểm tra các seeds liên quan đến:

- Users.
- Roles.
- Permissions.
- UserRoles.
- RolePermissions.
- UserPermissions.
- System configuration.
- DemoCategories nếu còn được sử dụng.

Ưu tiên cơ chế khởi tạo System Core từ Application Starter.

Kiểm tra role ADMIN tồn tại và active theo quy chuẩn Starter.

Không hardcode mật khẩu Admin.

Không import tài khoản hoặc password hashes của HRM V1.

Kiểm tra permission codes không trùng lặp.

Không kích hoạt menu cho các module chưa triển khai.

## 10. Master Data Seeds

Kiểm tra dữ liệu seed danh mục đã được chuẩn bị ở Phase 3.

Bảo toàn ID và code của các danh mục có liên kết nghiệp vụ.

Chỉ sử dụng dữ liệu đã được xác minh an toàn.

Không tạo dữ liệu giả cho các danh mục nghiệp vụ nếu chưa được xác nhận.

Phân biệt:

- Mandatory master data.
- Optional master data.
- Business configuration.
- Demo data.

Demo data phải tách riêng, không nằm trong bộ cài đặt mặc định.

## 11. Business Configuration

Kiểm tra các seed cấu hình:

- Organization.
- Employee classification.
- Contract types.
- Attendance grade types.
- Shifts.
- Leave types.
- Duty types.
- Duty policies.
- Duty credit rules.

Chỉ import các cấu hình đã được duyệt.

Bảo toàn enum values.

Không tự kích hoạt:

- HRM.dutyAnalysisEnabled.
- HRM.dutyCreditEnabled.

Không tự khởi chạy các Commands đồng bộ dữ liệu máy chấm công.

## 12. Environment Configuration

Đọc cấu hình thực tế:

- config/app.php.
- config/app_local.php nếu có.
- config/bootstrap.php.
- File .env mẫu.
- File cấu hình database.
- Cấu hình session.
- Cấu hình cache.

Xác định chính xác các biến môi trường được ứng dụng sử dụng.

Chuẩn bị hướng dẫn cấu hình:

- Database host.
- Database port.
- Database name: hrm_v2_dev.
- Database username.
- Database password.
- SECURITY_SALT.
- Application URL.
- Session cookie.
- Cache prefix.
- Debug mode.

Sử dụng session cookie độc lập:

HRM_V2_SESSION

Sử dụng cache prefix độc lập nếu cơ chế hiện tại hỗ trợ.

Không tạo biến môi trường không được ứng dụng sử dụng.

Không ghi đè file .env hiện tại.

Không in giá trị password, credentials hoặc SECURITY_SALT thực tế trong báo cáo.

Không sao chép SECURITY_SALT từ Starter hoặc HRM V1.

## 13. Database Connection Verification

Chuẩn bị các lệnh hoặc phương án kiểm tra:

- PHP version.
- PDO MySQL extension.
- Composer platform requirements.
- Database connection.
- Database server version.
- Database name đang được sử dụng.
- Database charset.
- Database collation.

Phải xác minh ứng dụng kết nối đúng hrm_v2_dev trước khi thực hiện bất kỳ thao tác ghi dữ liệu nào.

Không tự kết nối database production.

Không tạo Command mới nếu đã có phương thức kiểm tra phù hợp.

## 14. Create Admin Account

Kiểm tra CreateAdminCommand hoặc cơ chế tạo Admin thực tế trong Starter.

Xác định command chính xác.

Kiểm tra:

- Role ADMIN tồn tại.
- Role ADMIN đang active.
- User validation.
- Password hashing.
- UserRoles association.
- Transaction.
- Account active status.
- Quan hệ Users và Employees nếu có.

Cung cấp lệnh tạo Admin phù hợp.

Không tự tạo mật khẩu mặc định.

Không tự chạy command.

## 15. Application Startup

Chuẩn bị hướng dẫn khởi chạy HRM V2.

Development URL:

http://localhost:8081

Kiểm tra:

- Composer dependencies.
- Autoload.
- Required PHP extensions.
- Writable directories.
- Application configuration.
- SECURITY_SALT.
- Database connection.
- Routes.
- Authentication.
- Authorization.
- Common assets.

Không tự nâng cấp dependencies.

Không tự khởi động Scheduler hoặc Integration Commands.

## 16. Installation Verification

Chuẩn bị các SQL read-only verification queries để kiểm tra:

- Database name.
- Tổng số bảng.
- Danh sách bảng.
- Các bảng System Core.
- Các bảng nghiệp vụ cần thiết.
- Tổng số seed records theo bảng.
- Role ADMIN.
- Permission codes.
- Duplicate codes.
- Duplicate relationships.
- Orphan records.
- Invalid enum values nếu xác định được.

Không xuất dữ liệu cá nhân hoặc password hashes trong kết quả kiểm tra.

Không tự sửa hoặc xóa các bản ghi lỗi.

## 17. Installation Documentation

Tạo hoặc cập nhật:

- docs/setup/database-setup.md.
- docs/setup/installation.md.
- docs/migration/database-migration-guide.md.
- docs/migration/database-validation-checklist.md.
- docs/migration/migration-progress.md.

Tạo thêm:

docs/migration/phase-03-04-installation-review.md

Tài liệu phải bao gồm:

- Database installation prerequisites.
- Database creation SQL.
- Chính xác danh sách file SQL cần import.
- Thứ tự import.
- Hướng dẫn import bằng Navicat.
- Hướng dẫn import bằng MySQL CLI nếu phù hợp.
- Hướng dẫn cấu hình .env.
- Hướng dẫn tạo SECURITY_SALT.
- Hướng dẫn tạo Admin.
- Hướng dẫn khởi chạy ứng dụng.
- Verification queries.
- Troubleshooting.
- Các vấn đề cần người dùng xác nhận.

## 18. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không sửa file hrm.sql tham chiếu.
- Không tự chạy SQL.
- Không tự tạo hoặc xóa database.
- Không tự import dữ liệu.
- Không tự chạy migration.
- Không tự tạo Admin.
- Không tự kết nối production.
- Không tự chạy Commands đồng bộ.
- Không thay đổi thuật toán tính công.
- Không chuyển đổi module nghiệp vụ.
- Không tạo Shared Core Plugin.
- Không nâng cấp framework.
- Không tự commit hoặc push.

Chỉ review, chuẩn bị script, hướng dẫn và tài liệu cài đặt.

## 19. Báo cáo cuối

Báo cáo:

1. Trạng thái database: READY hoặc BLOCKED.
2. Số bảng dự kiến được cài đặt.
3. Danh sách vấn đề còn tồn tại.
4. Các thay đổi schema cần phê duyệt.
5. Danh sách file SQL chính thức.
6. Thứ tự import chính xác.
7. Các seed cần import.
8. Các seed tùy chọn.
9. Biến môi trường cần cấu hình.
10. Lệnh tạo Admin.
11. Lệnh khởi chạy HRM V2.
12. Các SQL verification queries.
13. Danh sách file đã tạo hoặc chỉnh sửa.
14. Các bước người dùng cần thực hiện.

Đánh dấu trạng thái READY_FOR_INSTALLATION nếu tất cả điều kiện chuẩn bị đã đạt.

Chưa đánh dấu Phase 3.4 COMPLETED cho đến khi database được cài đặt thực tế.

Dừng lại để người dùng thực hiện cài đặt.

Không tự chuyển sang Phase 3.5 hoặc Phase 4.

# Phase 3 — Database Architecture Decision Update

## 1. Thay đổi quyết định kiến trúc database

Sau khi review lại database HRM V1, tôi đánh giá cấu trúc database hiện tại đã tương đối chuẩn và đáp ứng được các nghiệp vụ đã phát triển.

Tôi quyết định HRM V2 sẽ sử dụng lại database HRM V1 hiện tại.

Không tạo database hrm_v2_dev mới.

Không thực hiện chuyển đổi toàn bộ database sang schema mới.

Không import lại toàn bộ dữ liệu.

Database chính thức sử dụng cho HRM V2:

`hrm`

## 2. Source và môi trường

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database tham chiếu và sử dụng:

hrm

File schema tham chiếu:

data/reference/hrm.sql

Môi trường:

- Windows.
- XAMPP.
- PHP 8.2.
- MySQL/MariaDB.
- CakePHP theo composer.lock hiện tại.
- Development port 8081.

Chỉ được chỉnh sửa source HRM V2.

## 3. Mục tiêu

HRM V2 kế thừa:

- Kiến trúc Application Starter.
- Authentication.
- Authorization.
- Backend Common.
- Frontend Common.
- Common Elements.
- Design System.
- CRUD Pattern.
- Database HRM V1.
- Toàn bộ dữ liệu danh mục hiện có.
- Toàn bộ dữ liệu nghiệp vụ hiện có.
- Các cấu hình nhân sự, hợp đồng và chấm công hiện có.

Không xây dựng lại database HRM.

Không thiết kế lại schema nếu không có vấn đề thực tế.

## 4. Database Strategy

Áp dụng chiến lược:

EXISTING_DATABASE_REUSE

HRM V2 sử dụng database hrm đã tồn tại.

File hrm.sql chỉ là nguồn tham chiếu schema, không được import trực tiếp vì có các câu lệnh DROP TABLE.

Ưu tiên giữ nguyên:

- Tên bảng.
- Tên field.
- Primary keys.
- Composite primary keys.
- Data types.
- Default values.
- Nullable.
- Indexes.
- Unique indexes.
- Auto increment.
- Audit fields.
- Soft delete.
- ID danh mục.
- Business enum.
- Quan hệ dữ liệu.
- Dữ liệu hiện có.

Không tự đổi tên bảng hoặc field để phù hợp với Application Starter.

Không tự chuyển kiểu dữ liệu INT sang BIGINT.

Không tự đổi username thành user ID trong audit fields.

Không tự thêm foreign key constraint.

Không tự thêm unique index.

Chỉ đề xuất điều chỉnh schema khi có yêu cầu nghiệp vụ hoặc vấn đề tương thích thực sự cần xử lý.

Mọi thay đổi schema phải có báo cáo ảnh hưởng và được người dùng phê duyệt trước khi thực hiện.

## 5. Review kết quả Phase 3 trước đó

Sử dụng lại toàn bộ kết quả phân tích Phase 3.1 đến 3.3.

Không phân tích lại toàn bộ database từ đầu nếu không cần thiết.

Đọc:

- docs/migration/database-table-inventory.md.
- docs/migration/database-comparison.md.
- docs/migration/database-schema-mapping.md.
- docs/migration/database-index-review.md.
- docs/migration/database-data-mapping.md.
- docs/migration/database-seed-plan.md.
- docs/migration/phase-03-database-review.md.
- docs/migration/phase-03-04-installation-review.md.
- docs/database/data-dictionary.md.
- data/reference/hrm.sql.

Cập nhật lại các quyết định không còn phù hợp với chiến lược sử dụng database hiện tại.

Phân biệt:

- KEEP_EXISTING.
- CODE_ADAPTATION_REQUIRED.
- SCHEMA_CHANGE_PROPOSED.
- NEEDS_APPROVAL.
- NEEDS_RUNTIME_VERIFICATION.

## 6. System Core Compatibility

Đây là nội dung quan trọng nhất của giai đoạn hiện tại.

Đối chiếu 6 bảng System Core đang có trong database HRM V1 với code Application Starter:

- users.
- roles.
- permissions.
- user_roles.
- role_permissions.
- user_permissions.

Kiểm tra toàn bộ:

- UsersTable.
- User Entity.
- RolesTable.
- Role Entity.
- PermissionsTable.
- Permission Entity.
- UserRolesTable.
- RolePermissionsTable.
- UserPermissionsTable.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- Authentication configuration.
- Authorization configuration.
- UsersController.
- RolesController.
- PermissionsController.
- AppController.

Xác định code Starter có tương thích với database HRM V1 hay không.

Ưu tiên điều chỉnh Table, Entity, Controller, Service và Policy của HRM V2 để tương thích với schema hiện tại.

Không sao chép đè toàn bộ System Core HRM V1 vào HRM V2.

Giữ nguyên kiến trúc và quy chuẩn bảo mật của Starter.

Nếu phát hiện schema thực tế không đáp ứng yêu cầu bảo mật hoặc tính toàn vẹn dữ liệu, lập đề xuất thay đổi riêng.

Không tự áp dụng SQL ALTER TABLE.

## 7. Users và Employees

Database HRM V1 đã có liên kết Users với Employees.

Đọc schema và source thực tế để xác minh:

- users.employee_id.
- Kiểu dữ liệu.
- Nullable.
- Unique index.
- Quan hệ ORM.
- Quy trình gán tài khoản với nhân viên.
- Quyền được phép gán hoặc gỡ liên kết.
- Điều kiện khóa tài khoản.
- Trạng thái nhân viên.

Bảo toàn cột employee_id và dữ liệu liên kết hiện có.

Không loại bỏ employee_id chỉ vì Application Starter không có field này.

Kiểm tra sự khác biệt về kiểu dữ liệu giữa users.employee_id và employees.id.

Không tự đổi kiểu dữ liệu hoặc giá trị liên kết.

Nếu module Employees chưa được chuyển đổi sang HRM V2, đảm bảo System Core vẫn hoạt động mà không phá vỡ dữ liệu liên kết hiện có.

## 8. Authentication và tài khoản hiện tại

Ưu tiên sử dụng lại tài khoản người dùng hiện tại của database hrm.

Kiểm tra:

- Username.
- Password hashing algorithm.
- Password verification.
- Account status.
- Active roles.
- RolePermissions.
- UserPermissions.
- Authentication identity.
- Session.

Không tạo lại tài khoản Admin nếu tài khoản quản trị hiện tại có thể đăng nhập an toàn.

Không reset mật khẩu người dùng.

Không sao chép hoặc xuất password hashes vào tài liệu.

Không thay đổi thuật toán hash khi chưa đánh giá tương thích.

Không hardcode tài khoản hoặc mật khẩu.

Giữ SECURITY_SALT riêng cho HRM V2.

Kiểm tra source thực tế để xác định việc sử dụng salt khác có ảnh hưởng đến xác thực password hiện tại hay không.

## 9. Permission Mapping

Đối chiếu permission codes hiện tại của HRM V1 với permission codes mà Application Starter yêu cầu.

Lập danh sách:

- Permission đang tồn tại.
- Permission tương thích.
- Permission còn thiếu.
- Permission có khác biệt về ý nghĩa.
- Permission cần bổ sung.
- Permission không còn được sử dụng.

Bảo toàn ID permission hiện tại.

Bảo toàn quyền của các tài khoản và vai trò hiện tại.

Không xóa permission cũ.

Không tạo lại toàn bộ permissions.

Không import đè starter_system_seed.sql.

Không tự cấp quyền quản trị cho tài khoản hiện tại.

Nếu cần bổ sung mã quyền mới, chuẩn bị SQL patch riêng, an toàn và có thể chạy lặp mà không tạo trùng dữ liệu.

Các SQL patch phải được review và phê duyệt trước khi chạy.

## 10. Database Backup and Safety

Database hrm có thể chứa dữ liệu nghiệp vụ hiện có.

Phải bảo toàn toàn bộ dữ liệu.

Yêu cầu:

- Chuẩn bị hướng dẫn backup database trước khi thay đổi.
- Kiểm tra đúng database server local.
- Kiểm tra đúng database hrm.
- Không kết nối production.
- Không chạy DROP DATABASE.
- Không chạy DROP TABLE.
- Không chạy TRUNCATE.
- Không xóa dữ liệu.
- Không cập nhật hàng loạt dữ liệu.
- Không chạy ALTER TABLE khi chưa được duyệt.
- Không tự reset auto increment.
- Không import file hrm.sql tham chiếu.
- Không import starter_system.sql lên database đang có.
- Không import starter_system_seed.sql một cách trực tiếp.

Chỉ thực hiện các truy vấn SELECT, SHOW và kiểm tra metadata trong giai đoạn phân tích tương thích, nếu đã xác nhận đúng môi trường local.

Không in dữ liệu cá nhân hoặc thông tin xác thực vào báo cáo.

Nếu không xác minh được database đích, dừng kiểm tra.

## 11. Environment Configuration

Cập nhật định hướng cấu hình HRM V2:

- DB_DATABASE=hrm.
- APP_INSTANCE_KEY=hrm_v2_dev.
- APP_NAME=Human Resource Management.
- APP_SHORT_NAME=HRM.
- APP_VERSION=2.0.0-dev.
- APP_FULL_BASE_URL=http://localhost:8081.
- APP_DEFAULT_TIMEZONE=Asia/Ho_Chi_Minh.

Database sử dụng chung với HRM V1 nhưng session, CSRF, cache, application logs và application configuration phải độc lập.

Giữ:

- HRM_V2_SESSION.
- Cache prefix hrm_v2_.
- SECURITY_SALT riêng.
- Thư mục tmp và logs riêng.

Kiểm tra các biến môi trường thực tế mà source sử dụng.

Kiểm tra DATABASE_URL và app_local.php có ghi đè DB_DATABASE hay không.

Không ghi đè thông tin tài khoản và mật khẩu database đang có.

Không tự chỉnh sửa cấu hình HRM V1.

Cập nhật các đoạn kiểm tra datasource trước đây đang hardcode hrm_v2_dev để phù hợp với chiến lược database hrm.

Vẫn giữ kiểm tra an toàn về hostname, port, driver và database đích.

Không loại bỏ cơ chế xác minh datasource.

## 12. Database Installation Scripts

Các SQL scripts được tạo trước đó như:

- hrm_v2_dev_create.sql.
- starter_system.sql.
- starter_system_seed.sql.
- hrm_v1_business_schema.sql.
- demo_categories.sql.
- demo_categories_permissions.sql.
- ethnics_permissions.sql.

Không còn là bộ cài đặt mặc định dành cho database hrm hiện tại.

Giữ lại các file cần thiết phục vụ tham khảo hoặc Fresh Installation trong tương lai.

Cập nhật tài liệu để phân biệt:

A. Existing Database Reuse — phương án mặc định hiện tại.

B. Fresh Database Installation — phương án tùy chọn trong tương lai.

Không xóa các SQL scripts đã tạo nếu không cần thiết.

Các verification scripts phải được review để phù hợp với database hrm có dữ liệu thực tế.

Không giả định database rỗng.

Không yêu cầu số lượng role, permission hoặc user bằng số lượng seed mặc định.

## 13. DemoCategories

Giữ source DemoCategories làm module tham chiếu Standard CRUD.

Không bắt buộc tạo bảng demo_categories trong database hrm hiện tại.

Không hiển thị menu DemoCategories nếu bảng hoặc permission tương ứng chưa tồn tại.

Nếu cần kiểm thử DemoCategories có ghi dữ liệu, sử dụng database test riêng hoặc môi trường thử nghiệm đã được duyệt.

Không làm ảnh hưởng database HRM hiện tại.

## 14. Business Modules

Toàn bộ 72 bảng nghiệp vụ đã xác minh từ HRM V1 được giữ nguyên.

Khi chuyển đổi từng module:

- Đọc schema thực tế.
- Đọc nghiệp vụ HRM V1.
- Áp dụng kiến trúc Application Starter.
- Mỗi module là một màn hình độc lập.
- Danh mục thêm và sửa bằng Modal Popup.
- Tái sử dụng Common Libraries.
- Bảo toàn dữ liệu và business rules.

Không tự thiết kế lại schema theo từng module.

Nếu cần bổ sung field hoặc index, lập SQL patch riêng và báo cáo lý do.

Đặc biệt không thay đổi cấu trúc dữ liệu ảnh hưởng đến WorkdayAnalysisService và AttendanceCalculationService khi chưa có kiểm thử hồi quy.

## 15. Concurrent Application Safety

HRM V1 được giữ làm source tham chiếu trong quá trình phát triển HRM V2.

Không mặc định cho phép HRM V1 và HRM V2 đồng thời ghi dữ liệu.

Phải kiểm tra:

- Tính tương thích của dữ liệu khi hai source đọc chung database.
- Audit fields.
- Soft delete.
- Validation.
- Permission codes.
- Trạng thái nghiệp vụ.
- Transaction.
- Cơ chế khóa dữ liệu.
- Các Command và Scheduler.
- Đồng bộ dữ liệu máy chấm công.
- Tính công.
- Quy trình trực và ra trực.

Không tự chạy Scheduler từ HRM V2.

Không tự khởi chạy các Command đồng bộ.

Không tự bật feature flags tính công trực.

Các nghiệp vụ có thao tác ghi phải được kiểm thử trên database test độc lập hoặc bản sao đã được phê duyệt trước khi sử dụng trên database hrm đang có dữ liệu.

## 16. Database Test Strategy

Database runtime chính:

hrm

Database test:

hrm_v2_test hoặc datasource test độc lập được cấu hình phù hợp.

Không chạy PHPUnit có khả năng ghi hoặc xóa dữ liệu trên database hrm.

Không dùng dữ liệu nhân viên thật làm fixtures.

Kiểm tra cấu hình test hiện tại trước khi chạy.

Tách rõ:

- Offline unit tests.
- Read-only database compatibility tests.
- Integration tests.
- CRUD tests.
- Regression tests.

Các test có ghi dữ liệu chỉ được chạy trên database test được xác nhận độc lập.

## 17. Documentation Updates

Cập nhật:

- AGENTS.md.
- README.md.
- docs/requirements/hrm-v2.md.
- docs/setup/installation.md.
- docs/setup/database-setup.md.
- docs/migration/database-comparison.md.
- docs/migration/database-schema-mapping.md.
- docs/migration/database-data-mapping.md.
- docs/migration/database-seed-plan.md.
- docs/migration/database-migration-guide.md.
- docs/migration/database-validation-checklist.md.
- docs/migration/phase-03-database-review.md.
- docs/migration/phase-03-04-installation-review.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.

Tạo thêm:

- docs/migration/database-reuse-decision.md.
- docs/migration/system-core-compatibility-review.md.
- docs/migration/database-reuse-checklist.md.

Không tạo tài liệu trùng lặp nếu có thể cập nhật tài liệu hiện tại.

Ghi nhận rõ quyết định chính thức:

HRM V2 sử dụng lại database hrm của HRM V1.

## 18. Revised Phase 3.4

Đổi phạm vi Phase 3.4 từ Database Installation thành:

Phase 3.4 — Existing Database Integration

Các công việc:

1. Kiểm tra database hrm hiện tại.
2. Kiểm tra cấu hình kết nối HRM V2.
3. Đối chiếu System Core.
4. Phân tích khả năng tương thích tài khoản.
5. Phân tích permission mapping.
6. Đề xuất các điều chỉnh code cần thiết.
7. Đề xuất SQL patch nếu bắt buộc.
8. Chuẩn bị hướng dẫn đăng nhập bằng tài khoản hiện tại.
9. Chuẩn bị kiểm thử tương thích database.
10. Cập nhật tài liệu và tiến độ.

Không thực hiện lại quá trình cài đặt database mới.

## 19. Constraints

- Không tạo database hrm_v2_dev.
- Không tạo lại database hrm.
- Không import toàn bộ schema.
- Không import lại dữ liệu hiện tại.
- Không tạo lại System Core tables.
- Không import đè System Seeds.
- Không reset mật khẩu.
- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema khi chưa được duyệt.
- Không chạy migration.
- Không chạy Scheduler.
- Không chạy đồng bộ dữ liệu.
- Không tạo Shared Core Plugin.
- Không tự commit hoặc push.
- Không chuyển đổi module nghiệp vụ ngoài phạm vi Phase 3.

## 20. Báo cáo cuối Phase

Báo cáo đầy đủ:

1. Trạng thái kết nối database hrm.
2. Khả năng tương thích giữa Starter và database HRM V1.
3. Các khác biệt của 6 bảng System Core.
4. Các file code cần điều chỉnh.
5. Các permission còn thiếu.
6. Khả năng sử dụng tài khoản hiện tại.
7. Các thay đổi schema thực sự cần thiết nếu có.
8. Các thay đổi cần người dùng phê duyệt.
9. Phương án bảo toàn dữ liệu.
10. Phương án kiểm thử database độc lập.
11. Các tài liệu đã cập nhật.
12. Các rủi ro còn tồn tại.
13. Hướng dẫn người dùng cấu hình và khởi chạy HRM V2.
14. Kế hoạch Phase 3.5.

Chỉ thực hiện review tương thích, cập nhật tài liệu và đề xuất kế hoạch.

Không tự áp dụng các thay đổi System Core hoặc SQL chưa được phê duyệt.

Dừng lại để review trước khi chuyển sang Phase 3.5.

# Phase 3.5 — Database & System Core Compatibility Testing

## 1. Bối cảnh

Đã thực hiện:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3.1 — Database Schema Analysis.
- Phase 3.2 — Database Design & Mapping.
- Phase 3.3 — SQL Initialization Scripts.
- Phase 3.4 — Existing Database Integration.
- Phase 3 — Database Architecture Decision Update.

Quyết định chính thức:

HRM V2 sử dụng lại database hrm hiện tại của HRM V1.

Không tạo database runtime hrm_v2_dev mới.

Giữ nguyên database schema và dữ liệu nghiệp vụ HRM V1.

Application Starter là nguồn tham chiếu kiến trúc và quy chuẩn lập trình.

HRM V1 là nguồn tham chiếu database và nghiệp vụ.

## 2. Source

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source HRM V1:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test dự kiến:

hrm_v2_test

Chỉ được chỉnh sửa source HRM V2.

## 3. Tài liệu bắt buộc phải đọc

Đọc AGENTS.md và toàn bộ tài liệu liên quan đến Phase 3, đặc biệt:

- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/starter-version.md.
- docs/migration/database-reuse-decision.md.
- docs/migration/system-core-compatibility-review.md.
- docs/migration/database-reuse-checklist.md.
- docs/migration/database-comparison.md.
- docs/migration/database-schema-mapping.md.
- docs/migration/database-table-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/database-validation-checklist.md.
- docs/migration/phase-03-database-review.md.
- docs/migration/phase-03-04-installation-review.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/setup/installation.md.
- docs/setup/database-setup.md.
- data/reference/hrm.sql.

Kiểm tra tên và vị trí thực tế của các tài liệu.

Sử dụng kết quả review trước đó, không phân tích lại toàn bộ database nếu không cần thiết.

## 4. Mục tiêu Phase 3.5

Xác minh HRM V2 tương thích với database HRM V1 hiện tại.

Hoàn thiện các điều chỉnh code System Core cần thiết để HRM V2 có thể hoạt động theo schema hiện có.

Không thay đổi schema hoặc dữ liệu nghiệp vụ nếu chưa được người dùng phê duyệt.

Kết thúc Phase 3.5, HRM V2 cần sẵn sàng để chuyển đổi các màn hình Master Data.

## 5. Review kết quả Database Architecture Decision Update

Đọc báo cáo và các thay đổi đã thực hiện trong phiên trước.

Kiểm tra:

- git status.
- git diff.
- Các file mới.
- Các tài liệu đã cập nhật.
- Các thay đổi cấu hình.
- Các thay đổi System Core nếu có.
- Các vấn đề tương thích đã phát hiện.
- Các vấn đề NEEDS_APPROVAL.
- Các vấn đề BLOCKED.
- Các vấn đề NEEDS_RUNTIME_VERIFICATION.

Không tự áp dụng các thay đổi chưa được phê duyệt.

Phân loại các vấn đề:

- COMPATIBLE.
- CODE_FIX_REQUIRED.
- SCHEMA_CHANGE_REQUIRED.
- DATA_CHANGE_REQUIRED.
- NEEDS_APPROVAL.
- BLOCKED.
- NOT_TESTED.

## 6. Database Connection Verification

Kiểm tra cấu hình datasource hiệu lực của CakePHP.

Đọc:

- config/app.php.
- config/app_local.php.
- config/bootstrap.php.
- config/.env.example.
- Cấu hình môi trường local.
- DATABASE_URL nếu có.
- Cấu hình datasource test.

Xác minh:

- Driver MySQL/MariaDB.
- Database server local.
- Host.
- Port.
- Database name.
- Charset.
- Collation.
- Timezone kết nối.
- SQL mode.

Database đích phải là hrm.

Không kết nối nhầm HRM production hoặc database của ứng dụng khác.

Chỉ thực hiện truy vấn read-only trên database hrm trong Phase này.

Không hiển thị credentials, passwords hoặc SECURITY_SALT.

Nếu không thể xác minh đúng database local, báo BLOCKED và dừng các kiểm tra runtime liên quan.

## 7. System Core Compatibility

Kiểm tra sáu bảng:

- users.
- roles.
- permissions.
- user_roles.
- role_permissions.
- user_permissions.

Đối chiếu DDL HRM V1 với các thành phần hiện tại của HRM V2:

- Table classes.
- Entity classes.
- Associations.
- Primary keys.
- Composite primary keys.
- Validation.
- Application rules.
- Timestamp behavior.
- Audit fields.
- Query conditions.
- Authentication.
- Authorization.

Kiểm tra đặc biệt:

- INT và BIGINT UNSIGNED.
- Nullable.
- Default values.
- created và modified.
- created_by và modified_by nếu có.
- Composite keys.
- is_active.
- is_deleted.
- is_allowed.
- Unique indexes.
- Table associations.

Ưu tiên tương thích bằng code.

Không tự sửa cấu trúc bảng để ép database HRM V1 theo Starter.

## 8. System Core Code Adaptation

Đối với các vấn đề CODE_FIX_REQUIRED đã xác minh rõ:

Có thể thực hiện những điều chỉnh code cần thiết trong HRM V2 để tương thích với schema hiện tại, nếu không làm thay đổi quy tắc bảo mật hoặc nghiệp vụ.

Ví dụ:

- Điều chỉnh Entity field mapping.
- Điều chỉnh Table associations.
- Điều chỉnh Timestamp behavior theo field thực tế.
- Điều chỉnh select fields.
- Điều chỉnh validation phù hợp với schema.
- Điều chỉnh xử lý nullable.
- Điều chỉnh ORM query.
- Điều chỉnh logic đọc dữ liệu từ bảng nối.

Phải bảo toàn:

- Kiến trúc Application Starter.
- JSON Response.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- API Error Handling.
- Coding conventions.

Không copy đè toàn bộ System Core của HRM V1.

Không viết lại Common Libraries nếu không cần thiết.

Mọi thay đổi ảnh hưởng đến permission semantics, quyền quản trị, password hashing, quy trình xác thực, schema hoặc dữ liệu phải được báo cáo để người dùng phê duyệt trước.

## 9. Authentication Compatibility

Phân tích khả năng sử dụng tài khoản HRM V1 trong HRM V2.

Kiểm tra:

- Username field.
- Password field.
- Password hashing algorithm.
- Password verification.
- Account active status.
- Account deleted status nếu có.
- Login conditions.
- Authentication identity.
- Session.
- Logout.
- Unauthorized access.
- Authentication middleware.

Đọc User Entity của HRM V1 và HRM V2.

Xác minh password hash có tương thích hay không thông qua source và fixture giả lập phù hợp.

Không đọc hoặc xuất password hash thật vào tài liệu.

Không reset mật khẩu.

Không tự tạo tài khoản Admin.

Không tự đăng nhập bằng thông tin xác thực của người dùng.

Nếu quá trình đăng nhập có khả năng cập nhật last_login, password hash hoặc dữ liệu audit thì ghi rõ và chỉ kiểm thử sau khi được phép hoặc trên database test độc lập.

Chuẩn bị hướng dẫn để người dùng đăng nhập bằng tài khoản HRM V1 hiện tại.

## 10. Authorization Compatibility

Kiểm tra:

- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- Authorization middleware.
- Controller authorization.
- RolePermissions.
- UserPermissions.
- Active roles.
- Menu permission filtering.

Bảo toàn nguyên tắc quyền hiệu lực.

Phải kiểm thử các trường hợp:

1. Người dùng không có permission.
2. Người dùng nhận quyền từ Role.
3. Người dùng có nhiều Role.
4. Người dùng được cấp quyền trực tiếp.
5. Người dùng bị từ chối quyền trực tiếp.
6. Quyền ghi đè từ chối so với Role.
7. Role không hoạt động.
8. User không hoạt động.
9. Người dùng không được phép gọi API trực tiếp.
10. Người dùng có quyền truy cập menu nhưng không có quyền thực hiện thao tác tương ứng.

Đối chiếu quy tắc thực tế của HRM V1 và Starter.

Nếu có khác biệt về thứ tự ưu tiên quyền hoặc cơ chế ADMIN, báo cáo để người dùng xác nhận.

Không tự thay đổi quyền hiệu lực của người dùng hiện tại.

## 11. Permission Mapping

Đọc danh sách permission hiện có từ schema, source và database local nếu được phép kiểm tra read-only.

So sánh với mã quyền HRM V2 đang sử dụng.

Phân loại:

- EXISTING_COMPATIBLE.
- MISSING_PERMISSION.
- DIFFERENT_CODE.
- DIFFERENT_SEMANTICS.
- LEGACY_PERMISSION.
- NEEDS_REVIEW.

Không xóa permission cũ.

Không đổi ID permission.

Không cấp thêm quyền cho Role hoặc User.

Không import starter_system_seed.sql.

Nếu thiếu mã quyền bắt buộc, chuẩn bị SQL patch riêng.

SQL patch phải:

- Không tạo trùng permission code.
- Không thay đổi ID hiện có.
- Không tự cấp quyền quản trị.
- Có hướng dẫn kiểm tra trước và sau khi chạy.
- Có phạm vi ảnh hưởng rõ ràng.

Không tự thực thi SQL patch.

## 12. Users – Employees Compatibility

Bảo toàn users.employee_id hiện tại.

Kiểm tra:

- Association giữa Users và Employees.
- Nullable.
- Unique index.
- ID mapping.
- Dữ liệu liên kết hiện tại.
- User không liên kết Employee.
- Employee không có User.
- Employee đã nghỉ việc.
- Employee đã xóa mềm.
- User bị khóa.

Nếu module Employees chưa được chuyển đổi, không tạo một module giả hoặc thay đổi dữ liệu để làm cho Users hoạt động.

Phải đảm bảo việc chỉnh sửa các thông tin User thông thường không vô tình xóa hoặc thay đổi employee_id.

Nếu cần hoàn thiện chức năng gán tài khoản với nhân viên, đưa vào kế hoạch Phase Employee Management.

## 13. System Management Screens

Kiểm tra các màn hình:

- Dashboard.
- Users.
- Roles.
- Permissions.

Kiểm tra:

- Controller.
- Routes.
- Policy.
- Table.
- Entity.
- Templates.
- JavaScript.
- API Response.
- Grid.
- Dropdown.
- Modal.
- Search.
- Permission-based toolbar.

Đảm bảo sử dụng kiến trúc và Common Libraries của Starter.

Mỗi module là một màn hình độc lập.

Không gộp nhiều module vào một màn hình.

Không phát triển thêm nghiệp vụ ngoài phạm vi System Core.

## 14. DemoCategories

Giữ source DemoCategories làm mẫu tham chiếu.

Kiểm tra database hrm có bảng demo_categories hay không.

Nếu không có:

- Không tự tạo bảng.
- Không import demo_categories.sql.
- Không tự thêm permission.
- Không hiển thị menu dẫn đến chức năng không có schema.

Nếu cần kiểm thử Demo CRUD có ghi dữ liệu, chỉ sử dụng database test độc lập đã được người dùng cho phép.

DemoCategories không phải điều kiện bắt buộc để HRM V2 sử dụng database hrm.

## 15. Session, Cache và Application Isolation

Kiểm tra HRM V2 có cấu hình độc lập với HRM V1:

- APP_INSTANCE_KEY.
- Session cookie.
- CSRF cookie.
- Session storage.
- Cache prefix.
- Authentication session key.
- Application logs.
- SECURITY_SALT.
- tmp directory.

Giữ session HRM V2 độc lập.

Không làm mất session hoặc cache của HRM V1.

Kiểm tra việc đăng nhập và đăng xuất ở HRM V2 không ảnh hưởng đến phiên đăng nhập HRM V1.

Không xóa toàn bộ cache dùng chung nếu chưa xác minh namespace.

## 16. Read-only Database Integrity Checks

Chuẩn bị các truy vấn read-only để kiểm tra:

- Số lượng bảng hiện tại.
- Sáu bảng System Core.
- Duplicate username.
- Duplicate role code.
- Duplicate permission code.
- Duplicate user-role pairs.
- Duplicate role-permission pairs.
- Duplicate user-permission pairs.
- Orphan UserRoles.
- Orphan RolePermissions.
- Orphan UserPermissions.
- Invalid is_allowed values.
- Invalid active status.
- User–Employee orphan references.
- User–Employee duplicate references.

Chỉ thực hiện trên database local đã xác minh.

Chỉ báo cáo số lượng lỗi và metadata cần thiết.

Không xuất dữ liệu nhân viên hoặc thông tin xác thực.

Không tự sửa hoặc xóa các bản ghi không hợp lệ.

## 17. Testing Strategy

Chia kiểm thử thành:

A. Static checks.

B. Offline unit tests.

C. Read-only database compatibility tests.

D. Integration tests.

E. Manual runtime acceptance.

Kiểm tra:

- PHP syntax.
- Composer validation.
- Autoload.
- PHPUnit configuration.
- Database test datasource.
- Routes.
- Authentication configuration.
- Authorization configuration.
- PermissionService.
- Table associations.
- Entity mapping.
- Common assets.

Chạy lại bộ test ngoại tuyến hiện có.

Không chạy test có khả năng ghi hoặc xóa dữ liệu trên database hrm.

Nếu chưa có database test độc lập, chỉ chuẩn bị kế hoạch và test cases.

Không tự tạo hoặc import database test khi chưa được phép.

Không đánh dấu PASS cho những nội dung chưa thực hiện.

## 18. Application Runtime

Chuẩn bị hướng dẫn chạy HRM V2:

php bin/cake.php server --host 127.0.0.1 --port 8081

URL:

http://localhost:8081

Kiểm tra:

- Cấu hình kết nối database.
- Trang Login.
- Dashboard.
- Sidebar.
- Header.
- Users.
- Roles.
- Permissions.
- Common JavaScript.
- Common CSS.
- Ajax requests.
- Browser console errors.

Phân biệt những kiểm tra Codex đã thực hiện được và những kiểm tra người dùng cần thực hiện trực tiếp.

Không tự tạo dữ liệu thật để kiểm thử.

## 19. Scheduler and Integration Safety

Không tự khởi chạy:

- Attendance synchronization commands.
- Workday analysis.
- Attendance calculation.
- Duty adjustments.
- Scheduler.
- Các integration commands khác.

Giữ feature flags tính công trực ở trạng thái hiện tại đã được phê duyệt.

Không để HRM V2 đồng thời thực hiện tác vụ đồng bộ với HRM V1.

## 20. Documentation

Tạo hoặc cập nhật:

- docs/migration/system-core-compatibility-review.md.
- docs/migration/database-reuse-checklist.md.
- docs/migration/permission-mapping.md.
- docs/migration/database-validation-checklist.md.
- docs/migration/migration-progress.md.
- docs/setup/installation.md.
- docs/setup/database-setup.md.

Tạo thêm:

- docs/migration/phase-03-05-compatibility-review.md.
- docs/migration/phase-03-acceptance-summary.md.

Báo cáo từng kiểm tra với trạng thái:

- PASS.
- FAIL.
- BLOCKED.
- NOT_TESTED.
- NEEDS_APPROVAL.

Ghi rõ bằng chứng kiểm tra, file liên quan và lý do.

## 21. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo database runtime mới.
- Không import lại database.
- Không thay đổi schema database hrm.
- Không xóa hoặc cập nhật dữ liệu hiện tại.
- Không reset password.
- Không tự cấp thêm quyền.
- Không tự tạo tài khoản Admin.
- Không chạy migration.
- Không chạy Scheduler.
- Không chạy đồng bộ chấm công.
- Không nâng cấp framework.
- Không tạo Shared Core Plugin.
- Không chuyển đổi các module nghiệp vụ.
- Không tự commit hoặc push.

## 22. Báo cáo cuối Phase

Báo cáo:

1. Kết quả kết nối database hrm.
2. Kết quả tương thích sáu bảng System Core.
3. Các vấn đề phát hiện.
4. Các vấn đề code đã sửa.
5. Danh sách file thay đổi.
6. Các vấn đề schema cần phê duyệt.
7. Các permission còn thiếu.
8. Khả năng đăng nhập bằng tài khoản HRM V1.
9. Kết quả kiểm thử ngoại tuyến.
10. Kết quả kiểm tra database read-only.
11. Các kiểm thử chưa thực hiện.
12. Các thao tác người dùng cần thực hiện.
13. Các rủi ro còn tồn tại.
14. Trạng thái Phase 3.
15. Điều kiện để bắt đầu Phase 4.1 — Ethnics.

Nếu tất cả điều kiện kỹ thuật đã đạt nhưng còn chờ kiểm thử giao diện hoặc đăng nhập của người dùng, đánh dấu READY_FOR_MANUAL_ACCEPTANCE.

Chỉ đánh dấu Phase 3 COMPLETED khi các điều kiện nghiệm thu bắt buộc đã được xác minh.

Dừng lại sau Phase 3.5.

Không tự chuyển sang Phase 4.

# Phase 4.1 — Ethnics Reference CRUD Module

## 1. Bối cảnh

Đã thực hiện:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3 — Database Integration.
- Database Architecture Decision Update.
- System Core Compatibility.

Người dùng đã xác nhận HRM V2 đăng nhập thành công bằng database hrm hiện tại.

Bắt đầu chuyển đổi các module nghiệp vụ từ HRM V1 sang HRM V2.

Module đầu tiên là Ethnics — Danh mục dân tộc.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test dự kiến:

hrm_v2_test

Bảng nghiệp vụ:

ethnics

Chỉ được chỉnh sửa source HRM V2.

Không chỉnh sửa HRM V1 và Application Starter.

## 3. Mục tiêu

Xây dựng module Ethnics hoàn chỉnh theo chuẩn Application Starter.

Sử dụng Ethnics làm Reference CRUD Module chính thức của HRM V2.

Các danh mục sau này sẽ sử dụng Ethnics làm nguồn tham chiếu cho nghiệp vụ CRUD HRM, kết hợp với skill cakephp-crud.

Không triển khai các danh mục khác trong Phase 4.1.

## 4. Tài liệu và source bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/requirements/ethnics.md nếu đã tồn tại.
- docs/development/hrm-ui-standard.md.
- docs/development.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/module-inventory.md.
- docs/migration/database-reuse-decision.md.
- docs/migration/system-core-compatibility-review.md.
- docs/migration/database-schema-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-03-05-compatibility-review.md nếu đã tồn tại.
- data/reference/hrm.sql.

Đọc toàn bộ module DemoCategories của HRM V2.

Đọc toàn bộ module Ethnics của HRM V1:

- Controller.
- Table.
- Entity.
- Policy.
- Templates.
- Elements.
- JavaScript.
- Routes.
- Menu.
- Permission.
- Các Service liên quan.

Kiểm tra chính xác tên và vị trí file trước khi triển khai.

Sử dụng HRM V1 làm nguồn tham chiếu nghiệp vụ.

Sử dụng Application Starter làm nguồn tham chiếu kiến trúc, UI, Common Libraries và quy chuẩn lập trình.

## 5. Pre-implementation Review

Trước khi viết code:

- Kiểm tra git status.
- Kiểm tra các thay đổi còn tồn tại.
- Kiểm tra trạng thái Phase 3.
- Ghi nhận người dùng đã đăng nhập thành công.
- Kiểm tra các blocker System Core ảnh hưởng đến Ethnics.
- Kiểm tra schema thực tế của ethnics.
- Kiểm tra permission codes đã tồn tại.
- Kiểm tra khả năng tái sử dụng DemoCategories.
- Kiểm tra các Common hiện có.

Không ghi nhận toàn bộ Phase 3 PASS chỉ dựa trên việc đăng nhập thành công.

Nếu còn blocker nghiêm trọng về bảo mật hoặc tính tương thích ảnh hưởng trực tiếp đến Ethnics, báo cáo và dừng phần triển khai bị ảnh hưởng.

## 6. Database Rules

Sử dụng trực tiếp bảng ethnics đã có trong database hrm.

Không tạo bảng ethnics mới.

Không import lại schema.

Không import lại dữ liệu.

Không thay đổi primary key.

Không thay đổi kiểu dữ liệu.

Không thay đổi ID danh mục.

Không thay đổi audit fields.

Không tạo thêm index hoặc unique constraint nếu chưa được phê duyệt.

Đọc chính xác schema để xác định:

- Columns.
- Data types.
- Required fields.
- Nullable.
- Default values.
- Primary key.
- Unique indexes.
- Audit fields.
- Soft delete.

Không thêm field mới chỉ để giống DemoCategories.

Không sửa schema HRM V1 để ép tương thích với Starter.

Điều chỉnh code HRM V2 theo schema thực tế.

Nếu phát hiện thay đổi schema thực sự cần thiết, lập đề xuất riêng và không tự thực thi.

## 7. Independent Module Architecture

Ethnics phải là một module độc lập.

Không gộp vào màn hình quản lý danh mục tổng hợp.

Không sử dụng tab để quản lý nhiều danh mục khác nhau.

Module gồm các thành phần tương ứng:

- EthnicsController.
- EthnicsTable.
- Ethnic Entity.
- EthnicsTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu item.
- Permission.
- Requirements.
- Tests.

Tuân thủ naming conventions của CakePHP và Application Starter.

Không tạo BaseCrudController mới.

Không tạo generic CRUD engine mới.

Không tạo Shared Core Plugin.

Không sao chép các Common đã tồn tại.

## 8. Business Requirements

Màn hình: Danh mục dân tộc.

Chức năng:

- Hiển thị danh sách dân tộc.
- Tìm kiếm.
- Thêm mới.
- Chỉnh sửa.
- Xóa mềm.
- Làm mới danh sách.
- Phân trang.
- Sắp xếp theo quy tắc đã xác minh.
- Cung cấp dữ liệu danh mục cho module khác nếu cần.

Đọc HRM V1 để xác định:

- Bộ lọc thực tế.
- Danh sách columns.
- Các field nhập liệu.
- Các field bắt buộc.
- Giá trị mặc định.
- Quy tắc trùng mã.
- Quy tắc xóa.
- Quy tắc audit.
- Thứ tự hiển thị.

Không tự phát triển chức năng ngoài phạm vi.

Không tự thêm Export Excel nếu nghiệp vụ chưa yêu cầu.

## 9. Controller Implementation

Xây dựng EthnicsController theo pattern thực tế của DemoCategories.

Các action chức năng cần có:

- index.
- API lấy danh sách.
- API lấy chi tiết.
- Thêm mới.
- Cập nhật.
- Xóa.

Tên action phải tuân thủ quy chuẩn Starter, không tự tạo naming pattern khác.

Tái sử dụng các AppController helpers hiện có nếu phù hợp:

- setJsonResponse.
- currentUserId.
- currentUsername.
- getCrudPermissions.
- isValidIntegerId.
- getStringQueryFilters.
- normalizeTextFields.
- getFirstValidationError.
- findMysqlDuplicateKey.
- applyAuditFields.
- setEntityErrorResponse.

Kiểm tra tên method, signature và khả năng tương thích với schema ethnics trước khi sử dụng.

Không sao chép các helper vào EthnicsController.

Không đưa HTML rendering nghiệp vụ vào JSON API.

Kiểm tra HTTP Method.

Kiểm tra permission phía server.

Kiểm tra ID hợp lệ.

Không tin tưởng dữ liệu audit từ client.

## 10. Table Implementation

Xây dựng EthnicsTable theo schema thực tế.

Kiểm tra và cấu hình:

- Table name.
- Primary key.
- Display field.
- Timestamp behavior.
- validationDefault.
- buildRules.
- Unique code.
- Required fields.
- Field lengths.
- Numeric fields.
- Nullable fields.
- Soft delete.

Validation phải phù hợp datatype và độ dài cột trong database.

Không áp đặt validation làm mất khả năng chỉnh sửa dữ liệu hợp lệ hiện có.

Đối với unique code:

- Kiểm tra quy tắc thực tế của HRM V1.
- Bảo toàn unique index hiện tại.
- Kiểm tra trùng mã khi thêm mới.
- Kiểm tra trùng mã khi cập nhật.
- Kiểm tra mã của bản ghi đã xóa mềm.
- Xử lý duplicate key từ database khi có concurrent requests.

Không tự thay đổi quy tắc phân biệt hoa thường nếu chưa xác minh collation và nghiệp vụ.

## 11. Entity Implementation

Xây dựng Ethnic Entity.

Khai báo accessible fields rõ ràng.

Chỉ cho phép cập nhật các field nghiệp vụ hợp lệ.

Không cho client tự cập nhật:

- id.
- created_by.
- modified_by.
- created.
- modified.
- is_deleted.

Đối chiếu audit fields thực tế trước khi triển khai.

Audit fields phải được xử lý phía server.

Không mass assignment toàn bộ request data.

Không tự thay đổi các field không nằm trong form.

## 12. Authorization

Xây dựng EthnicsTablePolicy theo chuẩn CrudTablePolicy.

Permission prefix:

ethnics

Permission codes:

- ethnics.view
- ethnics.create
- ethnics.edit
- ethnics.delete

Kiểm tra các mã quyền này đã tồn tại trong database hrm hay chưa.

Nếu đã tồn tại, sử dụng lại.

Không tạo permission trùng lặp.

Không đổi ID permission.

Không tự cấp quyền mới cho User hoặc Role.

Nếu thiếu permission, chuẩn bị SQL patch riêng theo cơ chế hiện tại của Starter.

Có thể tham chiếu data/ethnics_permissions.sql nếu file tồn tại.

Phải review tính phù hợp trước khi đề xuất sử dụng.

Không tự chạy SQL patch.

Kiểm tra cả UI permission và server-side authorization.

Ẩn nút trên giao diện không thay thế cho kiểm tra quyền ở Controller/Policy.

## 13. API Response

Tuân thủ chính xác JSON Response Contract của Starter.

Kiểm tra cấu trúc thực tế:

- success.
- message.
- data.
- error_code.
- errors.

Không tạo response format mới.

Sử dụng HTTP status theo chuẩn Starter cho:

- Thành công.
- Validation failed.
- Invalid ID.
- Record not found.
- Permission denied.
- Duplicate code.
- System error.

Bảo toàn xử lý duplicate key 409 và validation 422 nếu đó là quy chuẩn hiện tại.

Không trả stack trace hoặc lỗi SQL nhạy cảm cho client.

## 14. Frontend Implementation

Xây dựng màn hình theo Design System hiện tại của Starter.

Tái sử dụng:

- Page Header.
- CRUD Toolbar.
- Search Panel.
- Grid Container.
- Modal Form.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- JqxCommon.
- CrudCommon.
- CrudUI.
- Axios.
- Notification.
- Common CSS.

Kiểm tra tên và API thực tế của từng Common trước khi sử dụng.

Không tự tạo thư viện JavaScript trùng chức năng.

Không copy nguyên JavaScript HRM V1 nếu đã có Common tương ứng.

Không tạo CSS riêng nếu Common CSS đáp ứng được.

## 15. List Screen

Tạo màn hình danh sách dân tộc độc lập.

Bao gồm:

- Page title.
- Breadcrumb theo chuẩn Starter.
- Thanh công cụ.
- Khu vực tìm kiếm.
- jqxGrid.
- Pagination.
- Loading state.
- Empty state.
- Selection state.
- Permission-based actions.

Các nút chức năng:

- Tìm kiếm.
- Thêm mới.
- Chỉnh sửa.
- Xóa.
- Làm mới.

Sử dụng paging pattern hiện tại của DemoCategories cho danh mục có số lượng bản ghi nhỏ.

Không tự tạo cơ chế phân trang riêng nếu Common đã hỗ trợ.

Chỉ lấy dữ liệu chưa xóa theo đúng soft-delete semantics của bảng ethnics.

## 16. Modal Popup

Thêm mới và chỉnh sửa bằng Bootstrap Modal Popup theo chuẩn Starter.

Không tạo trang add.php hoặc edit.php riêng cho Ethnics.

Sử dụng chung Form Element cho Create và Edit.

### Add

- Reset form.
- Khởi tạo default values theo schema.
- Xóa validation errors cũ.
- Hiển thị Popup.
- Focus control phù hợp.

### Edit

- Kiểm tra bản ghi được chọn.
- Lấy chi tiết từ API.
- Binding dữ liệu vào form.
- Hiển thị cùng Popup.
- Không tự thay đổi field ngoài form.

### Save

- Validate form.
- Chặn double submit.
- Hiển thị loading state.
- Gửi dữ liệu theo Common CRUD.
- Xử lý response theo chuẩn Starter.

### Save Success

- Hiển thị thông báo.
- Đóng Popup.
- Refresh Grid.
- Giữ điều kiện tìm kiếm và trạng thái phân trang nếu phù hợp.

### Save Failed

- Không đóng Popup.
- Không mất dữ liệu đã nhập.
- Hiển thị lỗi validation.
- Reset loading state.

Không sử dụng alert mặc định nếu Starter đã có Notification Common.

## 17. Delete

Sử dụng soft delete theo nghiệp vụ hiện tại.

Kiểm tra:

- Permission.
- ID.
- Bản ghi tồn tại.
- Trạng thái xóa.
- Các ràng buộc nghiệp vụ đã có.
- Quan hệ với Employees nếu có quy tắc liên quan.

Không hard delete.

Không tự xóa dữ liệu Employees hoặc các bản ghi liên quan.

Không tự thêm quy tắc chặn xóa nếu HRM V1 chưa xác định nghiệp vụ đó; ghi nhận để người dùng xác nhận nếu phát hiện rủi ro.

Sử dụng hộp thoại xác nhận Common.

Refresh Grid sau khi thành công.

## 18. Audit Fields

Đọc schema thực tế để xác định kiểu audit actor.

Sử dụng currentUserId hoặc currentUsername phù hợp với database HRM V1.

Không áp dụng máy móc audit mapping của DemoCategories.

Khi thêm mới:

- Gán audit fields phía server.
- Gán trạng thái chưa xóa theo schema.
- Sử dụng Timestamp behavior nếu phù hợp.

Khi chỉnh sửa:

- Giữ nguyên thông tin người tạo và ngày tạo.
- Cập nhật người sửa và ngày sửa.
- Không ghi đè audit fields từ client.

Khi xóa:

- Áp dụng soft delete.
- Cập nhật audit theo nghiệp vụ thực tế.

## 19. OptionService

Kiểm tra OptionService của HRM V1 và HRM V2.

Nếu module Employees hoặc các module tương lai cần dropdown Ethnics, chuẩn bị hoặc tái sử dụng method danh mục phù hợp theo kiến trúc hiện tại.

Chỉ trả dữ liệu cần thiết.

Loại bỏ bản ghi đã xóa theo nghiệp vụ.

Bảo toàn quy tắc sắp xếp danh mục.

Không tạo trùng method hoặc API.

Không mở rộng toàn bộ OptionService trong Phase này.

## 20. Menu và Routing

Thêm menu:

Danh mục nhân sự → Dân tộc.

URL dự kiến:

/ethnics

Kiểm tra routing conventions hiện tại.

Menu chỉ hiển thị khi người dùng có permission phù hợp.

Không ảnh hưởng các menu System Core.

Không kích hoạt các module danh mục chưa triển khai.

## 21. Testing

Kiểm tra tối thiểu:

- PHP syntax.
- JavaScript syntax nếu có công cụ phù hợp.
- Routes.
- Table configuration.
- Entity accessibility.
- Policy.
- Controller authorization.
- API contract.
- Validation.
- Duplicate code.
- Soft delete.
- Audit fields.

Chuẩn bị các test cases:

1. Hiển thị danh sách.
2. Tìm kiếm theo mã.
3. Tìm kiếm theo tên.
4. Thêm mới hợp lệ.
5. Thiếu field bắt buộc.
6. Vượt độ dài cột.
7. Trùng mã.
8. Trùng mã với bản ghi đã xóa mềm.
9. Chỉnh sửa không đổi mã.
10. Chỉnh sửa sang mã đã tồn tại.
11. ID không hợp lệ.
12. ID không tồn tại.
13. Xóa mềm thành công.
14. Không hiển thị bản ghi đã xóa.
15. Không có quyền xem.
16. Không có quyền thêm.
17. Không có quyền sửa.
18. Không có quyền xóa.
19. Client giả mạo audit fields.
20. Double submit.
21. Lỗi lưu giữ nguyên dữ liệu Popup.
22. Refresh Grid sau khi lưu.

Chạy bộ kiểm thử ngoại tuyến hiện có để kiểm tra hồi quy System Core.

Không chạy test có ghi dữ liệu trên database hrm.

Các integration tests chỉ chạy khi datasource test độc lập đã được cấu hình và xác minh.

Không tự tạo dữ liệu giả trên database hrm.

Ghi NOT_TESTED cho các kiểm thử chưa thể thực hiện.

## 22. Reference Module Documentation

Cập nhật docs/requirements/ethnics.md.

Tạo:

- docs/development/hrm-crud-reference.md.
- docs/migration/phase-04-01-ethnics-review.md.

Tài liệu Reference Module phải mô tả:

- Cấu trúc file.
- Controller pattern.
- Table pattern.
- Entity pattern.
- Policy pattern.
- Template pattern.
- JavaScript pattern.
- Modal lifecycle.
- API Response.
- Audit mapping.
- Validation.
- Error handling.
- Permission.
- Testing.

Phân biệt các quy tắc CRUD dùng chung và các nghiệp vụ riêng của Ethnics.

Không sao chép nội dung trùng lặp với skill cakephp-crud.

Tham chiếu skill và tài liệu Starter khi phù hợp.

Cập nhật docs/migration/migration-progress.md.

Chỉ bổ sung Ethnics làm Reference Module trong AGENTS.md hoặc skill sau khi xác định rõ pattern và được nghiệm thu.

## 23. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo database runtime mới.
- Không sửa schema database hrm.
- Không import lại dữ liệu.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự thêm dữ liệu nghiệp vụ vào database hrm.
- Không tự chạy Scheduler.
- Không thay đổi thuật toán tính công.
- Không tạo Shared Core Plugin.
- Không nâng cấp dependencies.
- Không refactor System Core ngoài phạm vi.
- Không chuyển đổi Religions hoặc các danh mục khác.
- Không tự commit hoặc push.

Chỉ triển khai hoàn chỉnh Ethnics trong Phase 4.1.

## 24. Báo cáo cuối Phase

Báo cáo:

1. Các nghiệp vụ Ethnics đã xác minh từ HRM V1.
2. Schema thực tế đã sử dụng.
3. Danh sách file tạo mới.
4. Danh sách file chỉnh sửa.
5. Các Common đã tái sử dụng.
6. Danh sách API và HTTP Method.
7. Permission codes hiện có hoặc còn thiếu.
8. SQL patch cần người dùng thực hiện nếu có.
9. Menu và URL.
10. Kết quả kiểm thử.
11. Các test NOT_TESTED.
12. Các vấn đề còn tồn tại.
13. Hướng dẫn người dùng kiểm thử giao diện.
14. Khả năng sử dụng Ethnics làm Reference Module.

Nếu hoàn thành code nhưng còn chờ người dùng kiểm thử giao diện, đánh dấu:

READY_FOR_MANUAL_ACCEPTANCE.

Chỉ đánh dấu Phase 4.1 COMPLETED sau khi người dùng nghiệm thu.

Dừng lại sau Phase 4.1.

Không tự chuyển sang Phase 4.2.

# Phase 4.2 — Master Data Management Batch 1

## 1. Bối cảnh

Đã hoàn thành Phase 0 đến Phase 3.

Phase 4.1 — Ethnics Reference CRUD Module đã được người dùng kiểm tra và xác nhận giao diện, cách tổ chức màn hình hoạt động ổn.

Sử dụng Ethnics hiện tại của HRM V2 làm Reference Module chính thức để triển khai các danh mục tiếp theo.

Không cần thiết kế lại CRUD Pattern hoặc Common Libraries.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa source HRM V2.

## 3. Tài liệu bắt buộc

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/migration/phase-04-01-ethnics-review.md.
- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/database-reuse-decision.md.
- data/reference/hrm.sql.

Đọc toàn bộ module Ethnics hiện tại của HRM V2, bao gồm Controller, Table, Entity, Policy, Template, Form Element và JavaScript.

Nếu tài liệu Reference Module chưa phản ánh code Ethnics sau nghiệm thu, cập nhật lại tài liệu cho phù hợp.

Không suy đoán cấu trúc source hoặc schema.

## 4. Phạm vi triển khai

Thực hiện hoàn chỉnh 9 module:

1. Religions — Tôn giáo.
2. Educations — Trình độ học vấn.
3. Graduations — Trình độ tốt nghiệp.
4. LaborTypes — Loại lao động.
5. LaborForms — Hình thức lao động.
6. ReasonResigns — Lý do nghỉ việc.
7. EmployeeLevels — Cấp bậc nhân viên.
8. EmployeeGroups — Nhóm nhân viên.
9. EmployeeTypes — Loại nhân viên.

Kiểm tra tên Controller, Table, Entity và schema thực tế từ HRM V1.

Đối với từng module, đọc đầy đủ source HRM V1 trước khi triển khai để xác định:

- Fields.
- Columns.
- Search filters.
- Validation.
- Default values.
- Unique rules.
- Sorting.
- Audit fields.
- Soft delete.
- Dependencies.
- Permission codes.
- Business rules.

Không áp dụng toàn bộ fields của Ethnics cho các danh mục khác một cách máy móc.

## 5. Quy chuẩn kiến trúc

Mỗi module phải độc lập và có:

- Controller.
- Table.
- Entity.
- TablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu item.
- Permission codes.
- Requirements.
- Tests.

Tuân thủ cấu trúc thư mục thực tế của Ethnics và Application Starter.

Không gộp nhiều danh mục vào cùng Controller, màn hình hoặc nhiều Tab.

Không tạo BaseCrudController mới.

Không tạo Generic CRUD Engine mới.

Không tạo Shared Core Plugin.

Không copy đè source HRM V1 sang HRM V2.

## 6. Quy chuẩn Controller

Sử dụng Controller Ethnics làm mẫu.

Bảo toàn:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Request filtering.
- JSON Response Contract.
- Entity error handling.
- Duplicate key handling.
- Audit mapping.
- Soft delete.
- Common AppController helpers.

Tái sử dụng helper hiện có.

Không viết lại helper trong từng Controller.

Đặt tên Actions thống nhất với Ethnics.

Không tự thay đổi API Response Contract.

Không tạo Service riêng cho CRUD đơn giản nếu không có nghiệp vụ cần tách Service.

## 7. Table và Entity

Đối với từng Table:

- Sử dụng đúng tên bảng hiện tại.
- Khai báo đúng Primary Key.
- Khai báo đúng Timestamp behavior.
- Khai báo associations nếu nghiệp vụ sử dụng.
- Validation phù hợp datatype và chiều dài cột.
- BuildRules phù hợp unique indexes hiện tại.
- Bảo toàn nullable và default values.
- Kiểm tra soft-delete semantics.

Đối với từng Entity:

- Khai báo accessible fields rõ ràng.
- Không cho client tự thay đổi audit fields.
- Không cho client tự cập nhật ID hoặc trạng thái xóa.
- Không mass assignment toàn bộ request data.

Các danh mục có khác biệt về schema phải được xử lý riêng, không thay đổi database để giống Ethnics.

## 8. UI Requirements

Mỗi danh mục là một màn hình danh sách độc lập.

Sử dụng cùng Design System và layout đã nghiệm thu của Ethnics.

Bao gồm các thành phần phù hợp:

- Page Header.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Pagination.
- Selection.
- Loading State.
- Empty State.
- Permission-based Actions.
- Modal Form.

Các nút chức năng:

- Tìm kiếm.
- Thêm mới.
- Chỉnh sửa.
- Xóa.
- Làm mới.

Tái sử dụng các Common hiện tại:

- CrudCommon.
- CrudUI.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- JqxCommon.
- Common Elements.
- Common CSS.
- Axios.
- Notification Common.

Không tự phát triển giao diện hoặc CSS mới nếu Ethnics và Common hiện tại đã đáp ứng.

Không tạo thêm chức năng ngoài nghiệp vụ HRM V1 hoặc requirements đã được xác nhận.

## 9. Modal Popup

Tất cả 9 module sử dụng Modal Popup cho thêm mới và chỉnh sửa.

Sử dụng chung một Form Element cho Create và Edit của từng module.

Không tạo trang add.php hoặc edit.php riêng.

Bảo toàn Modal lifecycle của Ethnics:

- Reset form khi thêm mới.
- Lấy chi tiết và binding khi chỉnh sửa.
- Clear validation errors.
- Validate dữ liệu.
- Chặn double submit.
- Loading button.
- Lưu thành công thì đóng Popup và refresh Grid.
- Lưu thất bại thì giữ Popup và dữ liệu đã nhập.
- Reset trạng thái loading sau khi hoàn thành.

Không tạo cơ chế Modal riêng cho từng module.

## 10. Database Rules

Sử dụng lại các bảng và dữ liệu hiện có trong database hrm.

Không tạo bảng mới.

Không import lại schema.

Không import dữ liệu.

Không sửa datatype.

Không đổi tên field.

Không thay đổi primary key.

Không thay đổi ID danh mục.

Không thay đổi audit fields.

Không thêm index hoặc foreign key.

Không tự thay đổi business enum.

Điều chỉnh code theo schema thực tế.

Nếu phát hiện thay đổi schema thực sự cần thiết, lập đề xuất NEEDS_APPROVAL riêng và tiếp tục các module không bị ảnh hưởng.

## 11. Permission

Mỗi module có Permission Prefix riêng.

Sử dụng các nhóm quyền view, create, edit, delete nếu phù hợp với nghiệp vụ và permission mapping đã xác minh.

Ví dụ:

- religions.view
- religions.create
- religions.edit
- religions.delete

Kiểm tra chính xác các mã quyền HRM V1 và HRM V2.

Ưu tiên sử dụng lại permission codes và ID hiện tại.

Không tự đổi permission code.

Không tạo trùng permission.

Không tự cấp quyền cho Role hoặc User.

Nếu thiếu permission, chuẩn bị một file SQL patch tổng hợp cho Phase 4.2 theo chuẩn dự án.

SQL patch chỉ đăng ký các mã còn thiếu và có thể chạy lặp an toàn.

Không tự thực thi SQL patch.

Kiểm tra permission phía Controller và Policy, không chỉ ẩn nút trên giao diện.

## 12. Menu

Tổ chức các module vào nhóm Danh mục nhân sự.

Mỗi danh mục có menu item riêng.

Tham chiếu docs/development/hrm-menu-structure.md và config/menu.php.

Không tạo nhóm menu trùng lặp.

Menu chỉ hiển thị theo quyền thực tế.

Không hiển thị menu dẫn đến module chưa hoàn thành.

## 13. OptionService

Rà soát nhu cầu sử dụng 9 danh mục trong các module Employees và các phân hệ tương lai.

Bổ sung các method lấy options phù hợp với cấu trúc OptionService hiện tại nếu có dependency thực tế.

Chỉ trả các fields cần thiết.

Bảo toàn ID, code, tên và thứ tự nghiệp vụ.

Loại bỏ dữ liệu đã xóa theo quy tắc thực tế của từng bảng.

Không tạo trùng API dropdown hoặc method.

Không chuyển toàn bộ OptionService từ HRM V1 sang HRM V2.

## 14. Testing

Kiểm tra từng module:

- PHP syntax.
- JavaScript syntax nếu có công cụ phù hợp.
- Controller routes.
- Table schema compatibility.
- Entity accessibility.
- Policy.
- API contract.
- Validation.
- Duplicate handling.
- Audit fields.
- Soft delete.
- Grid binding.
- Popup lifecycle.

Chạy lại toàn bộ bộ test ngoại tuyến hiện có sau khi hoàn thành mỗi nhóm module.

Các test có ghi dữ liệu chỉ được thực hiện trên database test độc lập đã xác minh.

Không tạo hoặc thay đổi dữ liệu thử nghiệm trong database hrm.

Nếu chưa có database test độc lập, chuẩn bị test cases và ghi NOT_TESTED cho các kiểm thử runtime tương ứng.

Không đánh dấu PASS cho các kiểm thử chưa chạy.

## 15. Documentation

Cập nhật hoặc tạo Functional Specification cho từng module trong docs/requirements.

Cập nhật:

- docs/development/hrm-crud-reference.md nếu cần.
- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.

Tạo:

docs/migration/phase-04-02-master-data-review.md

Ghi rõ:

- Module hoàn thành.
- Schema sử dụng.
- Business rules.
- Files đã tạo.
- APIs.
- Permission.
- Dependencies.
- Test results.
- Các vấn đề cần xác nhận.

Không tạo tài liệu trùng lặp không cần thiết.

## 16. Trình tự triển khai

Thực hiện lần lượt:

Nhóm 1:

- Religions.
- Educations.
- Graduations.

Nhóm 2:

- LaborTypes.
- LaborForms.
- ReasonResigns.

Nhóm 3:

- EmployeeLevels.
- EmployeeGroups.
- EmployeeTypes.

Sau mỗi nhóm, kiểm tra hồi quy Ethnics và System Core.

Nếu phát hiện lỗi dùng chung, xử lý nguyên nhân gốc trong phạm vi phù hợp, không nhân bản workaround sang tất cả module.

Không refactor Common nếu chưa xác định ảnh hưởng đến Ethnics và System Core.

## 17. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không sửa database schema.
- Không import dữ liệu.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không sửa dữ liệu nhân viên hiện tại.
- Không chạy Scheduler.
- Không thay đổi thuật toán tính công.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không tự commit hoặc push.
- Không triển khai module ngoài phạm vi Phase 4.2.

## 18. Báo cáo cuối Phase

Báo cáo bảng tổng hợp 9 module với các cột:

- Module.
- Database table.
- Controller.
- URL.
- Permission status.
- Schema compatibility.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

- Tổng số file tạo mới.
- Tổng số file chỉnh sửa.
- Các Common đã tái sử dụng.
- SQL patch cần thực hiện nếu có.
- Kết quả kiểm thử hồi quy.
- Các nội dung người dùng cần nghiệm thu.
- Các vấn đề cần phê duyệt.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE cho module đã hoàn thành code nhưng chưa nghiệm thu thực tế.

Chỉ đánh dấu COMPLETED khi module đã được nghiệm thu.

Dừng sau Phase 4.2.

Không tự chuyển sang Phase 4.3.

# Resume Phase 4.2 — Master Data Management Batch 1

Phiên làm việc trước bị gián đoạn do Codex Usage Limit trong quá trình thực hiện Phase 4.2.



Hãy tiếp tục công việc từ trạng thái source hiện tại.



Không thực hiện lại Phase 4.2 từ đầu.

## 1. Khôi phục tiến độ

Kiểm tra:

- git status.
- git diff.
- Các file mới đã tạo.
- Các file đã chỉnh sửa.
- docs/migration/migration-progress.md.
- Báo cáo Phase 4.2 nếu đã được tạo.
- Kết quả PHPUnit trước đó.

Phiên trước đã ghi nhận:

- 77 files edited.
- 7.291 dòng code bổ sung.
- Nhóm 1 đã qua PHPUnit cùng Ethnics và System Core.
- 109 tests và 600 assertions.
- Đang chuyển sang nhóm 2.
- LaborForms cần giữ lookup chức danh và độ chính xác của tỷ lệ thưởng.

Không mặc định các module đã hoàn thành chỉ vì file Controller tồn tại.

## 2. Kiểm tra tiến độ 9 module

- Religions.
- Educations.
- Graduations.
- LaborTypes.
- LaborForms.
- ReasonResigns.
- EmployeeLevels.
- EmployeeGroups.
- EmployeeTypes.

Đối với từng module, xác định:

- NOT_STARTED.
- IN_PROGRESS.
- IMPLEMENTED.
- TESTED.
- READY_FOR_MANUAL_ACCEPTANCE.
- BLOCKED.

Chỉ tiếp tục các phần còn thiếu hoặc chưa hoàn thành.



Không ghi đè các phần đã triển khai đúng.

## 3. Bảo toàn các quyết định nghiệp vụ đã xác minh

Phiên trước đã phát hiện:

- Cả 9 bảng sử dụng audit dạng chuỗi.
- is_deleted = NULL được xem là bản ghi còn hiệu lực.
- Các bảng có index thường cho mã.
- HRM V1 có quy tắc chặn xóa khi danh mục còn được tham chiếu.
- Cần giữ các lookup Trình độ tốt nghiệp và Chức danh công việc.
- LaborForms cần bảo toàn độ chính xác của tỷ lệ thưởng.

Tiếp tục bảo toàn các quy tắc trên.



Không áp dụng máy móc quy tắc unique code của Ethnics cho những bảng không có unique constraint.



Đối chiếu source HRM V1 và schema thực tế trước khi hoàn thiện từng module.

## 4. Quy chuẩn bắt buộc

- Sử dụng database hrm hiện tại.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Mỗi module là một màn hình độc lập.
- Thêm và chỉnh sửa bằng Modal Popup.
- Tham chiếu Ethnics đã nghiệm thu.
- Sử dụng skill cakephp-crud.
- Tái sử dụng Common Libraries.
- Bảo toàn nghiệp vụ HRM V1.
- Không tạo Common trùng lặp.
- Không sửa HRM V1.
- Không sửa Application Starter.

## 5. Hoàn thành Phase 4.2

Hoàn thiện toàn bộ phần còn thiếu của 9 module.



Kiểm tra:

- Controller.
- Table.
- Entity.
- Policy.
- Template.
- Form Element.
- JavaScript.
- API configuration.
- Routes.
- Menu.
- Permission.
- OptionService.
- Validation.
- Audit.
- Soft delete.
- Dependencies.

Chạy lại kiểm thử ngoại tuyến toàn bộ System Core, Ethnics và 9 module Phase 4.2.



Không chạy test ghi dữ liệu trên database hrm.

## 6. Documentation

Hoàn thiện:

- Functional Specification của từng module.
- docs/migration/phase-04-02-master-data-review\.md.
- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.

## 7. Báo cáo cuối Phase

Báo cáo đầy đủ:

- Trạng thái 9 module.
- Các phần đã hoàn thành từ phiên trước.
- Các phần vừa hoàn thiện.
- Danh sách file thay đổi.
- Các permission còn thiếu.
- Các SQL patch cần người dùng thực hiện.
- Kết quả PHPUnit cuối cùng.
- Các kiểm thử chưa thực hiện.
- Các vấn đề còn tồn tại.
- Hướng dẫn nghiệm thu giao diện.

Không tự commit hoặc push.



Dừng lại khi hoàn thành Phase 4.2.



Không tự chuyển sang Phase 4.3.

# Phase 4.3 — Master Data Management Batch 2

## 1. Bối cảnh

Đã hoàn thành:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3 — Existing Database Integration.
- Phase 4.1 — Ethnics Reference CRUD Module.
- Phase 4.2 — Master Data Management Batch 1.
- Resume Phase 4.2.

Tiếp tục Phase 4.3.

Không thực hiện lại các Phase trước.

Sử dụng Ethnics và các module đã hoàn thành trong Phase 4.2 làm nguồn tham chiếu triển khai.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ được chỉnh sửa source HRM V2.

HRM V1 là nguồn tham chiếu nghiệp vụ và database.

Application Starter là nguồn tham chiếu kiến trúc, giao diện và coding conventions.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/migration/phase-04-01-ethnics-review.md.
- docs/migration/phase-04-02-master-data-review.md.
- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/database-reuse-decision.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Đọc code Ethnics và các module Phase 4.2 có pattern tương tự.

Không đọc lại toàn bộ source HRM V1 nếu không cần thiết. Chỉ đọc các file liên quan đến module đang triển khai và dependencies.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Các file mới.
- Báo cáo Phase 4.2.
- Trạng thái từng module.
- Kết quả PHPUnit cuối cùng.
- Các vấn đề còn tồn tại.
- Common Libraries đã sử dụng.

Không ghi đè các thay đổi hiện tại.

Không mặc định các module đã được nghiệm thu runtime nếu chỉ có kết quả PHPUnit ngoại tuyến.

Nếu có blocker nghiêm trọng ảnh hưởng đến Phase 4.3, báo cáo trước khi triển khai phần bị ảnh hưởng.

## 5. Phạm vi triển khai

Triển khai hoàn chỉnh 8 module.

### Nhóm 1 — Organization Master Data

1. JobTitles — Chức danh công việc.
2. Positions — Vị trí công việc.
3. Regions — Vùng.

### Nhóm 2 — Employee Records Master Data

4. RewardTypes — Loại khen thưởng.
5. DisciplineTypes — Loại kỷ luật.
6. FaultTypes — Loại vi phạm.

### Nhóm 3 — Contract Master Data

7. ContractTypes — Loại hợp đồng.
8. AppContractTypes — Loại phụ lục hợp đồng.

Đối chiếu chính xác Controller, Table, Entity và schema thực tế trong HRM V1.

Nếu module chưa có màn hình đầy đủ trong HRM V1, sử dụng các bằng chứng từ DDL, Table, Entity, OptionService và module sử dụng để xác định requirements.

Không tự suy đoán nghiệp vụ chưa có bằng chứng.

## 6. Database Rules

Sử dụng trực tiếp database hrm hiện tại.

Không tạo database mới.

Không tạo lại bảng.

Không import lại schema hoặc dữ liệu.

Không đổi tên bảng hoặc field.

Không thay đổi datatype, default value, nullable, primary key hoặc business enum.

Không tự thêm index, unique constraint hoặc foreign key.

Đối với từng bảng, xác minh:

- Primary key.
- Required fields.
- Nullable fields.
- Default values.
- Field lengths.
- Precision và scale.
- Indexes.
- Unique indexes.
- Audit fields.
- Soft-delete semantics.
- Associations.

Không áp dụng máy móc cấu trúc Ethnics cho tất cả danh mục.

Nếu cần thay đổi schema, lập đề xuất NEEDS_APPROVAL riêng và không thực thi.

## 7. Bảo toàn các quy tắc từ Phase 4.2

Phase 4.2 đã xác định một số danh mục có:

- Audit actor dạng chuỗi.
- is_deleted nullable.
- is_deleted = NULL được xem là còn hiệu lực.
- Index thường trên code thay vì unique index.
- Quy tắc chặn xóa khi bản ghi còn được tham chiếu.
- Lookup phụ thuộc giữa các danh mục.
- Field số thập phân cần giữ nguyên precision và scale.

Đối với Phase 4.3, phải kiểm tra từng bảng để xác định các quy tắc trên có áp dụng hay không.

Không mặc định tất cả bảng Phase 4.3 giống nhau.

Đối với bảng dùng soft delete nullable, bảo toàn cả bản ghi is_deleted = 0 và is_deleted IS NULL nếu đó là nghiệp vụ thực tế.

Phân biệt unique constraint vật lý với validation hoặc business rule chống trùng mã.

Không tự áp dụng quy tắc unique toàn bảng của Ethnics cho các bảng không có cùng nghiệp vụ.

## 8. Independent Module Architecture

Mỗi module là một màn hình độc lập.

Mỗi module có các thành phần tương ứng:

- Controller.
- Table.
- Entity.
- TablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu item.
- Permission.
- Requirements.
- Tests.

Tuân thủ cấu trúc thư mục và conventions hiện tại.

Không gộp nhiều danh mục vào cùng Controller hoặc màn hình.

Không gộp các module bằng Tab.

Không tạo BaseCrudController mới.

Không tạo Generic CRUD Engine mới.

Không tạo Shared Core Plugin.

Không viết lại các Common Libraries đã tồn tại.

## 9. Controller, Table, Entity và Policy

Thực hiện theo module Ethnics và các module đã nghiệm thu ở Phase 4.2.

Bảo toàn:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Request filtering.
- JSON Response Contract.
- Validation errors.
- Duplicate handling.
- Audit mapping.
- Soft delete.
- Dependency checks.
- AppController helpers.

Sử dụng đúng Table associations theo schema thực tế.

Entity chỉ cho phép mass assignment các fields nghiệp vụ được xác định.

Audit fields, primary key và trạng thái xóa phải do server kiểm soát.

Không tạo Service riêng cho CRUD đơn giản nếu chưa thực sự cần thiết.

## 10. UI Requirements

Áp dụng giao diện đã nghiệm thu từ Ethnics và Phase 4.2.

Mỗi màn hình gồm:

- Page Header.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Pagination.
- Selection State.
- Loading State.
- Empty State.
- Permission-based Actions.
- Modal Form.

Các nút chức năng theo chuẩn hiện tại:

- Tìm kiếm.
- Thêm mới.
- Chỉnh sửa.
- Xóa.
- Làm mới.

Tái sử dụng:

- CrudCommon.
- CrudUI.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- JqxCommon.
- Common Elements.
- Common CSS.
- Axios.
- Notification Common.

Không tự tạo giao diện mới khác với các module đã nghiệm thu.

Không tạo CSS riêng nếu Common đã đáp ứng.

## 11. Modal Popup

Cả 8 module sử dụng Modal Popup cho thêm mới và chỉnh sửa.

Không tạo trang add hoặc edit riêng.

Sử dụng chung Form Element cho Create và Edit của từng module.

Giữ nguyên Modal lifecycle:

- Reset form.
- Clear validation errors.
- Khởi tạo dropdown.
- Binding dữ liệu.
- Validate.
- Chặn double submit.
- Loading button.
- Lưu thành công thì đóng Popup và refresh Grid.
- Lưu thất bại thì giữ Popup và dữ liệu đã nhập.

Đối với dropdown, sử dụng JqxCommon và OptionService hiện tại.

Không tạo hidden input hoặc cơ chế binding riêng nếu Common đã hỗ trợ trực tiếp.

## 12. JobTitles và Positions

Phân tích đầy đủ sự khác biệt giữa chức danh công việc và vị trí công việc.

Đối chiếu quan hệ thực tế với:

- Employees.
- OrgStructures.
- WorkHistories.
- Contracts.
- LaborForms.
- Các module khác đang tham chiếu.

Đặc biệt kiểm tra lookup JobTitles đã được sử dụng trong Phase 4.2.

Tái sử dụng lookup hiện có.

Không tạo API hoặc OptionService method trùng lặp.

Không gộp JobTitles và Positions thành một module.

Kiểm tra điều kiện chặn xóa khi còn dữ liệu tham chiếu.

## 13. Regions

Bảo toàn mã vùng, ID và các thuộc tính hiện có.

Kiểm tra quan hệ thực tế với:

- Employees.
- Companies.
- OrgStructures.
- Locations.
- Các bảng cấu hình khác.

Không tự tạo quy tắc phân vùng hoặc thay đổi ID đang sử dụng.

## 14. RewardTypes, DisciplineTypes và FaultTypes

Phân tích đầy đủ các fields nghiệp vụ từ HRM V1.

Đối chiếu các module:

- Rewards.
- Disciplines.
- Employees.

Kiểm tra:

- Loại khen thưởng.
- Loại kỷ luật.
- Loại vi phạm.
- Các giá trị cấu hình.
- Trạng thái.
- Quy tắc tham chiếu.
- Điều kiện chặn xóa.

Bảo toàn các thuộc tính có ảnh hưởng đến tiền thưởng, kỷ luật hoặc tiền lương nếu schema và nghiệp vụ có sử dụng.

Không phát triển Rewards hoặc Disciplines trong Phase này.

## 15. ContractTypes và AppContractTypes

Đọc đầy đủ các phần liên quan trong HRM V1:

- ContractsController.
- AppendixContracts.
- ContractsTable.
- AppendixContractsTable.
- ContractInputService.
- OptionService.
- Các form hợp đồng và phụ lục.

Xác định chính xác fields được sử dụng bởi hợp đồng và phụ lục.

Bảo toàn các thuộc tính liên quan đến:

- Loại hợp đồng.
- Loại phụ lục.
- Thời hạn.
- Hiệu lực.
- Trạng thái.
- Tiền lương và bảo hiểm nếu có.
- Business enum.

Không tự tạo công thức tính thời hạn hợp đồng.

Không chuyển đổi Contracts hoặc AppendixContracts trong Phase 4.3.

Kiểm tra việc xóa danh mục khi đang có hợp đồng hoặc phụ lục tham chiếu.

## 16. Permission

Mỗi module có permission riêng theo quy chuẩn hiện tại.

Kiểm tra permission codes của HRM V1 và HRM V2.

Ưu tiên sử dụng lại permission và ID đang tồn tại.

Không tự đổi tên hoặc xóa permission cũ.

Không tự cấp quyền cho User hoặc Role.

Nếu thiếu mã quyền, chuẩn bị một SQL patch tổng hợp cho Phase 4.3.

Patch phải:

- Chỉ bổ sung permission còn thiếu.
- Không tạo trùng code.
- Không đổi ID hiện tại.
- Không tự gán quyền.
- Có thể chạy lặp an toàn.
- Tương thích schema thực tế của database hrm.

Không tự thực thi SQL patch.

Kiểm tra quyền ở Controller và Policy.

Không chỉ kiểm tra quyền trên giao diện.

## 17. Menu

Bổ sung menu riêng cho từng module.

Tham chiếu:

- config/menu.php.
- docs/development/hrm-menu-structure.md.
- Screen mapping.
- Permission mapping.

Tổ chức theo nhóm nghiệp vụ đã thống nhất.

Không tạo nhóm menu trùng lặp.

Không hiển thị link đến Controller chưa triển khai.

Không thay đổi menu của các module đã hoạt động nếu không cần thiết.

## 18. OptionService

Hoàn thiện các dropdown options cần thiết phục vụ:

- Employees.
- OrgStructures.
- Contracts.
- AppendixContracts.
- Rewards.
- Disciplines.
- LaborForms.

Tái sử dụng lookup hiện có từ Phase 4.2.

Kiểm tra dependency thực tế trước khi bổ sung method mới.

Bảo toàn ID, code, tên, thứ tự và trạng thái hiệu lực.

Không trả dữ liệu đã xóa nếu nghiệp vụ yêu cầu loại bỏ.

Không sao chép toàn bộ OptionService từ HRM V1.

Không tạo API dropdown trùng lặp.

## 19. Trình tự thực hiện và checkpoint

Thực hiện theo ba nhóm.

### Checkpoint 1

- JobTitles.
- Positions.
- Regions.

Hoàn thiện code, tests và cập nhật tiến độ.

### Checkpoint 2

- RewardTypes.
- DisciplineTypes.
- FaultTypes.

Hoàn thiện code, tests và cập nhật tiến độ.

### Checkpoint 3

- ContractTypes.
- AppContractTypes.

Hoàn thiện code, tests và cập nhật tiến độ.

Sau mỗi checkpoint:

- Kiểm tra PHP syntax.
- Kiểm tra JavaScript syntax nếu có công cụ phù hợp.
- Chạy các test liên quan.
- Kiểm tra hồi quy Ethnics và Phase 4.2.
- Cập nhật migration-progress.md.
- Ghi nhận module đã triển khai và phần chưa hoàn thành.

Phải lưu checkpoint tiến độ trong tài liệu để có thể tiếp tục nếu phiên Codex bị gián đoạn bởi Usage Limit hoặc context limit.

Không đợi đến cuối Phase mới cập nhật toàn bộ tiến độ.

Không tự commit hoặc push.

## 20. Testing

Kiểm tra từng module:

- Controller.
- Table schema compatibility.
- Entity accessibility.
- Policy.
- Routes.
- API Response.
- Validation.
- Duplicate handling.
- Audit fields.
- Soft delete.
- Reference checks.
- OptionService.
- Grid binding.
- Modal lifecycle.

Bổ sung test cases theo nghiệp vụ riêng của từng module.

Đặc biệt kiểm tra:

- Bản ghi is_deleted = NULL nếu có.
- Audit actor dạng chuỗi nếu có.
- Trùng mã theo business rule thực tế.
- Xóa khi đang có dữ liệu tham chiếu.
- Dropdown phụ thuộc.
- Client giả mạo audit fields.
- Người dùng không có quyền gọi API.
- Precision và scale của các field số.

Chạy lại toàn bộ bộ PHPUnit ngoại tuyến khi hoàn thành Phase 4.3.

Không chạy test có ghi dữ liệu trên database hrm.

Chỉ chạy integration tests trên datasource test độc lập đã được xác minh.

Không tự tạo dữ liệu thử nghiệm trong database hrm.

Phân biệt PASS, FAIL, BLOCKED, NOT_TESTED và NEEDS_APPROVAL.

## 21. Master Data Completion Review

Sau khi hoàn thành 8 module, review toàn bộ Phase 4.

Phạm vi dự kiến:

- Phase 4.1: 1 module.
- Phase 4.2: 9 module.
- Phase 4.3: 8 module.

Tổng cộng 18 module.

Đối chiếu với toàn bộ module inventory, schema và dependencies của HRM V1.

Xác định các danh mục còn thiếu có thể ảnh hưởng đến Phase 5 hoặc Phase 6.

Kiểm tra:

- Countries.
- Nationalities.
- Banks.
- Provinces.
- Districts.
- Wards.
- Companies.
- Locations.
- Danh mục giấy tờ.
- Danh mục trình độ chuyên môn.
- Danh mục chứng chỉ.
- Các bảng danh mục khác đang được Employees hoặc OrgStructures sử dụng.

Đây là danh sách cần khảo sát, không phải phạm vi bắt buộc triển khai CRUD.

Phân loại:

- STANDARD_CRUD.
- HIERARCHICAL_MASTER_DATA.
- IMPORT_ONLY.
- READ_ONLY_REFERENCE.
- BUSINESS_CONFIGURATION.
- FUTURE_MODULE.
- NEEDS_REVIEW.

Đặc biệt kiểm tra dữ liệu địa chỉ hành chính cũ 3 cấp và mới 2 cấp.

Không tự thay đổi mapping địa chỉ.

Không phát triển thêm các màn hình ngoài 8 module đã xác định.

Nếu có dependency bắt buộc chưa hoàn thành, đề xuất Phase 4.4 — Additional Master Data.

## 22. Documentation

Tạo hoặc cập nhật Functional Specification cho từng module.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.

Tạo:

- docs/migration/phase-04-03-master-data-review.md.
- docs/migration/phase-04-master-data-summary.md.
- docs/migration/remaining-master-data.md.

Mỗi tài liệu phải phản ánh source thực tế.

Không tạo tài liệu trùng lặp không cần thiết.

## 23. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo database runtime mới.
- Không thay đổi schema database hrm.
- Không import lại dữ liệu.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không sửa dữ liệu nghiệp vụ hiện tại.
- Không tạo Common trùng lặp.
- Không refactor System Core ngoài phạm vi.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không chạy Scheduler.
- Không thay đổi thuật toán tính công.
- Không triển khai module ngoài Phase 4.3.
- Không tự commit hoặc push.

## 24. Báo cáo cuối Phase

Báo cáo bảng tổng hợp 8 module:

- Module.
- Database table.
- Controller.
- URL.
- Permission status.
- Schema compatibility.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

1. Tổng số file tạo mới.
2. Tổng số file chỉnh sửa.
3. Các Common được tái sử dụng.
4. Các nghiệp vụ đặc thù đã bảo toàn.
5. Các permission còn thiếu.
6. Các SQL patch cần người dùng thực hiện.
7. Kết quả PHPUnit cuối cùng.
8. Các kiểm thử chưa thực hiện.
9. Tổng hợp trạng thái 18 module Phase 4.
10. Các dependency còn thiếu.
11. Có cần Phase 4.4 hay không.
12. Điều kiện bắt đầu Phase 5.
13. Hướng dẫn người dùng nghiệm thu.

Nếu hoàn thành code nhưng chưa nghiệm thu runtime, đánh dấu READY_FOR_MANUAL_ACCEPTANCE.

Chỉ đánh dấu COMPLETED đối với nội dung đã được nghiệm thu.

Dừng lại sau Phase 4.3.

Không tự chuyển sang Phase 4.4 hoặc Phase 5.

# Phase 4.4 — Additional Master Data & Dependency Completion

## 1. Bối cảnh

Đã hoàn thành:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3 — Existing Database Integration.
- Phase 4.1 — Ethnics Reference CRUD Module.
- Phase 4.2 — Master Data Batch 1.
- Phase 4.3 — Master Data Batch 2.

Đã triển khai 18 module danh mục theo kế hoạch Phase 4.1 đến Phase 4.3.

Tiếp tục Phase 4.4 để hoàn thiện các danh mục và dependencies còn thiếu trước khi bắt đầu Organization Management và Employee Management.

Không thực hiện lại các Phase trước.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa source HRM V2.

Sử dụng lại database và dữ liệu hiện tại.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/option-service-plan.md.
- docs/migration/phase-04-02-master-data-review.md.
- docs/migration/phase-04-03-master-data-review.md.
- docs/migration/phase-04-master-data-summary.md.
- docs/migration/remaining-master-data.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Ưu tiên sử dụng kết quả remaining-master-data.md đã được tạo ở Phase 4.3.

Không đọc lại toàn bộ source HRM V1 nếu không cần thiết.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Trạng thái 18 module đã triển khai.
- Kết quả kiểm thử Phase 4.3.
- Danh sách dependency còn thiếu.
- Các vấn đề BLOCKED hoặc NEEDS_APPROVAL.
- Các Common hiện có.
- OptionService hiện có.

Không ghi đè hoặc refactor các module đã hoạt động ổn định nếu không có lỗi thực tế.

Không đánh dấu PASS cho các kiểm thử chưa thực hiện.

## 5. Phạm vi khảo sát

Kiểm tra các danh mục có thể còn thiếu:

- Countries.
- Nationalities.
- Banks.
- Provinces.
- Districts.
- Wards.
- Danh mục loại giấy tờ.
- Danh mục trình độ chuyên môn.
- Danh mục loại chứng chỉ.
- Các danh mục khác được Employees và OrgStructures sử dụng.

Danh sách này chỉ là định hướng.

Phải xác minh tên bảng, Controller, Entity, Table và nghiệp vụ thực tế từ HRM V1.

Không tự tạo bảng hoặc module chưa có yêu cầu nghiệp vụ.

## 6. Dependency Analysis

Đọc các thành phần liên quan trong HRM V1:

- EmployeesController.
- EmployeesTable.
- Employee Entity.
- EmployeeInputService.
- EmployeeAddressValidator.
- Employees form và form_page.
- employees.js.
- employees-profile.js.
- OrgStructuresController.
- OrgStructuresTable.
- OrgStructureHierarchyService.
- OptionService.
- Common API liên quan.
- Các module hồ sơ nhân viên.

Xác định chính xác các dropdown, lookup và associations cần thiết cho:

- Phase 5 — Organization Management.
- Phase 6 — Employee Management.
- Phase 7 — Employee Documents.
- Phase 8 — Contract Management.

Đối với mỗi dependency, ghi nhận:

- Module sử dụng.
- Table nguồn.
- Field liên kết.
- Field hiển thị.
- Conditions.
- Sorting.
- Soft-delete semantics.
- Parent dependency.
- API hoặc OptionService method.
- Trạng thái triển khai.

## 7. Phân loại danh mục

Phân loại từng bảng hoặc module còn thiếu thành:

A. STANDARD_CRUD.

B. HIERARCHICAL_MASTER_DATA.

C. IMPORT_ONLY.

D. READ_ONLY_REFERENCE.

E. BUSINESS_CONFIGURATION.

F. FUTURE_MODULE.

G. NEEDS_REVIEW.

Chỉ triển khai màn hình CRUD đối với danh mục thực sự cần quản lý.

Nếu HRM V1 chỉ sử dụng bảng làm nguồn lookup, không mặc định tạo thêm một màn hình CRUD mới.

Các module Companies, Locations và OrgStructures thuộc Phase 5.

Các module cấu hình chấm công thuộc Phase 10.

Các module trực thuộc Phase 13.

Không mở rộng phạm vi Phase 4.4 sang các phân hệ nghiệp vụ phức tạp.

## 8. Standard CRUD Implementation

Đối với danh mục được xác minh cần màn hình quản lý độc lập, triển khai theo Ethnics và các module Phase 4.2, Phase 4.3.

Mỗi module có:

- Controller riêng.
- Table riêng.
- Entity riêng.
- Policy riêng.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu item riêng.
- Permission riêng.
- Requirements.
- Tests.

Màn hình danh sách sử dụng jqxGrid.

Thêm mới và chỉnh sửa bằng Modal Popup.

Không gộp nhiều danh mục vào một màn hình hoặc nhiều Tab.

Không tạo BaseCrudController hoặc Generic CRUD Engine mới.

Tái sử dụng toàn bộ Common Libraries hiện có.

## 9. Database Compatibility

Sử dụng trực tiếp database hrm.

Giữ nguyên:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Default values.
- Nullable.
- Indexes.
- Unique indexes.
- Audit fields.
- Soft delete.
- ID danh mục.
- Business enum.
- Dữ liệu hiện tại.

Đối với từng bảng, kiểm tra:

- Audit actor dạng chuỗi hoặc ID.
- is_deleted = NULL có được xem là còn hiệu lực không.
- Unique constraint vật lý.
- Quy tắc chống trùng mã.
- Điều kiện chặn xóa khi đang được tham chiếu.
- Relationships.
- Validation.

Không áp dụng máy móc schema hoặc nghiệp vụ của Ethnics cho tất cả danh mục.

Không thay đổi schema database.

Nếu cần thay đổi, lập đề xuất NEEDS_APPROVAL riêng.

## 10. Address Master Data

Đây là nhóm nghiệp vụ cần phân tích riêng.

Đọc toàn bộ schema và source liên quan đến địa chỉ hành chính:

- Countries.
- Provinces.
- Districts.
- Wards.
- Các bảng mapping địa chỉ nếu tồn tại.
- EmployeeAddressValidator.
- OptionService.
- Common API.
- Form địa chỉ nhân viên.
- Các JavaScript xử lý dropdown địa chỉ.

Xác định chính xác cách HRM V1 đang lưu:

- Địa chỉ hành chính 3 cấp cũ.
- Địa chỉ hành chính 2 cấp mới.
- Mã địa giới.
- ID địa giới.
- Địa chỉ thường trú.
- Địa chỉ hiện tại.
- Quan hệ giữa địa chỉ cũ và mới.
- Cách ánh xạ khi người dùng chọn địa chỉ.

Bảo toàn toàn bộ dữ liệu và quan hệ địa chỉ lịch sử.

Không xóa Districts hoặc các field district_id.

Không tự chuyển đổi địa chỉ nhân viên hiện có.

Không tự tạo bảng mapping mới nếu schema hiện tại đã đáp ứng.

Không tự cập nhật danh mục hành chính từ nguồn bên ngoài.

## 11. Address Dropdown Dependencies

Chuẩn bị hoặc tái sử dụng các options cần thiết cho hồ sơ Employees.

Đối với địa chỉ cũ, bảo toàn luồng chọn phụ thuộc theo cấu trúc thực tế.

Đối với địa chỉ mới, bảo toàn luồng chọn phụ thuộc theo cấu trúc thực tế.

Kiểm tra:

- Load dropdown theo cấp cha.
- Reset dropdown cấp dưới khi thay đổi cấp cha.
- Binding dữ liệu khi chỉnh sửa hồ sơ.
- Xử lý giá trị null.
- Xử lý ID lịch sử.
- Hiển thị dữ liệu địa chỉ cũ đã lưu.
- Mapping địa chỉ cũ sang mới nếu nghiệp vụ hiện tại hỗ trợ.

Sử dụng OptionService và JqxCommon.

Không tạo API dropdown trùng lặp.

Không phát triển form Employees trong Phase này.

Chỉ chuẩn bị dependencies cần thiết cho Phase 6.

## 12. OptionService Completion

Rà soát OptionService của HRM V2 sau 18 module đã hoàn thành.

Đối chiếu các methods tương ứng trong HRM V1.

Bổ sung những methods hoặc API lookup còn thiếu phục vụ các Phase kế tiếp.

Kiểm tra:

- Options theo ID.
- Options theo code.
- Options theo tên.
- Options có dependency.
- Options theo trạng thái.
- Options có dữ liệu lịch sử.
- Options dạng cây.
- Quy tắc sắp xếp.

Chỉ trả dữ liệu cần thiết cho dropdown.

Không trả toàn bộ Entity hoặc dữ liệu nhạy cảm.

Không sao chép toàn bộ OptionService HRM V1 sang HRM V2.

Không tạo Common API tổng hợp mới nếu cấu trúc hiện tại đã đáp ứng.

## 13. Permission và Menu

Mỗi màn hình quản lý độc lập có permission riêng.

Ưu tiên sử dụng lại permission codes và ID hiện tại.

Không tự đổi hoặc xóa permission cũ.

Không tự cấp quyền cho User hoặc Role.

Nếu thiếu mã quyền, chuẩn bị SQL patch tổng hợp Phase 4.4.

Patch phải an toàn, chạy lặp không tạo trùng và không tự gán quyền.

Không tự thực thi SQL patch.

Chỉ bổ sung menu đối với module đã triển khai hoàn chỉnh.

Các danh mục chỉ dùng lookup không bắt buộc có menu.

## 14. Checkpoints

Chia Phase 4.4 thành các checkpoint.

### Checkpoint 1 — Dependency Review

- Đọc remaining-master-data.md.
- Xác định phạm vi thực tế.
- Phân loại các bảng còn thiếu.
- Lập danh sách màn hình cần triển khai.
- Cập nhật migration-progress.md.

### Checkpoint 2 — Standard Master Data

- Triển khai các danh mục CRUD thực sự cần thiết.
- Kiểm thử từng nhóm 2–3 module.
- Cập nhật tiến độ sau mỗi nhóm.

### Checkpoint 3 — Address Master Data

- Phân tích địa chỉ cũ và mới.
- Bảo toàn dữ liệu lịch sử.
- Hoàn thiện các lookup và API cần thiết.
- Chỉ triển khai màn hình quản lý nếu nghiệp vụ đã xác định.

### Checkpoint 4 — OptionService Completion

- Kiểm tra dependencies của Organization.
- Kiểm tra dependencies của Employees.
- Hoàn thiện các methods cần thiết.
- Không triển khai trước nghiệp vụ của các Phase sau.

### Checkpoint 5 — Master Data Final Review

- Kiểm tra hồi quy.
- Hoàn thiện tài liệu.
- Tổng kết Phase 4.
- Xác định readiness cho Phase 5.

Cập nhật checkpoint ngay sau khi hoàn thành từng nhóm.

Nếu bị gián đoạn bởi Usage Limit, có thể tiếp tục từ checkpoint gần nhất.

Không thực hiện lại toàn bộ Phase.

## 15. Testing

Kiểm tra:

- PHP syntax.
- JavaScript syntax.
- Controller.
- Table.
- Entity.
- Policy.
- Routes.
- API Response.
- Validation.
- Audit fields.
- Soft delete.
- Duplicate handling.
- Reference checks.
- Modal lifecycle.
- OptionService.
- Dropdown dependencies.

Bổ sung test cases cho địa chỉ hành chính:

1. Load danh mục cấp cha.
2. Load danh mục cấp con.
3. Thay đổi cấp cha.
4. Reset cấp con.
5. Binding địa chỉ cũ.
6. Binding địa chỉ mới.
7. ID không hợp lệ.
8. Giá trị null.
9. Dữ liệu lịch sử.
10. Mapping cũ và mới nếu có nghiệp vụ.

Chạy lại toàn bộ PHPUnit ngoại tuyến sau khi hoàn thành Phase.

Kiểm tra hồi quy System Core và 18 module đã triển khai.

Không chạy test ghi dữ liệu trên database hrm.

Chỉ sử dụng datasource test độc lập đã được xác minh.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

## 16. Documentation

Tạo hoặc cập nhật:

- docs/migration/remaining-master-data.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-04-master-data-summary.md.
- docs/development/option-service-plan.md.

Tạo thêm:

- docs/migration/phase-04-04-master-data-review.md.
- docs/migration/phase-05-readiness-review.md.
- docs/migration/phase-06-dependency-checklist.md.

Tạo tài liệu nghiệp vụ địa chỉ nếu chưa tồn tại:

docs/business/address-management.md.

Cập nhật Functional Specification của các module thực tế được triển khai.

Không tạo tài liệu trùng lặp không cần thiết.

## 17. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không tạo database runtime mới.
- Không thay đổi schema database hrm.
- Không import lại dữ liệu.
- Không chỉnh sửa địa chỉ nhân viên hiện tại.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự tạo dữ liệu danh mục giả.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không chạy Scheduler.
- Không triển khai Companies, Locations hoặc OrgStructures ngoài phạm vi.
- Không triển khai Employees.
- Không tự commit hoặc push.

## 18. Báo cáo cuối Phase

Báo cáo:

1. Danh sách toàn bộ danh mục đã khảo sát.
2. Danh sách module mới thực tế đã triển khai.
3. Danh sách danh mục chỉ sử dụng lookup.
4. Danh sách danh mục không cần màn hình quản lý.
5. Các module được chuyển sang Phase sau.
6. Các dependencies còn thiếu.
7. Kết quả phân tích địa chỉ hành chính.
8. Các OptionService methods và API đã bổ sung.
9. Các permission còn thiếu.
10. Các SQL patch cần người dùng thực hiện.
11. Danh sách file tạo mới và chỉnh sửa.
12. Kết quả PHPUnit cuối cùng.
13. Các kiểm thử chưa thực hiện.
14. Tổng số module Master Data đã triển khai.
15. Điều kiện bắt đầu Phase 5.
16. Các dependency cần chuẩn bị trước Phase 6.

Nếu không phát hiện danh mục CRUD bổ sung thực sự cần thiết, không tự tạo module mới.

Có thể hoàn thành Phase 4.4 bằng việc xác minh dependencies và bổ sung lookup cần thiết.

Chỉ đánh dấu COMPLETED khi có đầy đủ bằng chứng nghiệm thu.

Dừng lại sau Phase 4.4.

Không tự chuyển sang Phase 5.

# Phase 5 — Organization Management

## 1. Bối cảnh

Đã hoàn thành:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3 — Existing Database Integration.
- Phase 4.1 — Ethnics Reference Module.
- Phase 4.2 — Master Data Batch 1.
- Phase 4.3 — Master Data Batch 2.
- Phase 4.4 — Additional Master Data & Dependency Completion.

Tiếp tục Phase 5 — Organization Management.

Không thực hiện lại các Phase trước.

Sử dụng kết quả Phase 4.4 để xác định chính xác phạm vi triển khai.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ được chỉnh sửa source HRM V2.

HRM V1 là nguồn tham chiếu nghiệp vụ và database.

Application Starter là nguồn tham chiếu kiến trúc và giao diện.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/option-service-plan.md.
- docs/development/hrm-menu-structure.md.
- docs/migration/phase-04-04-master-data-review.md.
- docs/migration/phase-04-master-data-summary.md.
- docs/migration/phase-05-readiness-review.md.
- docs/migration/phase-06-dependency-checklist.md.
- docs/migration/remaining-master-data.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/business/organization-hierarchy.md nếu đã tồn tại.
- data/reference/hrm.sql.

Kiểm tra đường dẫn và nội dung thực tế.

Không phân tích lại toàn bộ source nếu kết quả Phase trước đã đủ bằng chứng.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 4.4.
- Trạng thái Phase 5 readiness.
- Các dependencies còn thiếu.
- Kết quả kiểm thử.
- OptionService hiện tại.
- Các vấn đề BLOCKED hoặc NEEDS_APPROVAL.

Kiểm tra file tạm tmp/phase044-payload.php nếu còn tồn tại.

Nếu đây là file kiểm thử tạm và không còn được sử dụng, xử lý theo quy chuẩn thư mục tmp.

Không commit file tạm.

Không ghi đè các thay đổi chưa được review.

## 5. Mục tiêu Phase 5

Hoàn thiện nền tảng quản lý cơ cấu tổ chức để phục vụ:

- Employees.
- WorkHistories.
- Contracts.
- OrgRosters.
- AttGrades.
- Attendances.
- EmployeeDuties.
- Các phân hệ có bộ lọc đơn vị tổ chức.

Bảo toàn nghiệp vụ HRM V1.

Xây dựng giao diện theo Application Starter.

## 6. Phạm vi triển khai

### Phase 5.1 — Companies

### Phase 5.2 — Locations

### Phase 5.3 — OrgStructures

### Phase 5.4 — OrgStructureHierarchyService

### Phase 5.5 — Organization Tree Dropdown

### Phase 5.6 — Organization Acceptance Testing

Companies và Locations chỉ triển khai màn hình CRUD nếu có yêu cầu nghiệp vụ được xác minh.

Nếu Phase 4.4 đã xác nhận các bảng này chỉ cần lookup, giữ phương án lookup và đánh dấu NOT_APPLICABLE đối với màn hình CRUD tương ứng.

Không tự phát triển thêm nghiệp vụ chưa được xác định.

OrgStructures là module bắt buộc của Phase 5.

## 7. Phân tích source HRM V1

Đọc các thành phần thực tế liên quan:

- OrgStructuresController.
- OrgStructuresTable.
- OrgStructure Entity.
- OrgStructuresTablePolicy.
- OrgStructureHierarchyService.
- OptionService.
- Common API.
- Templates OrgStructures.
- Form Elements.
- JavaScript OrgStructures.
- Tree dropdown JavaScript.
- Companies và Locations nếu có.
- EmployeesController.
- WorkHistories.
- OrgRosters.
- AttGrades.

Xác định:

- Cấu trúc cây.
- Primary key.
- Parent field.
- Root node semantics.
- Company relationship.
- Region relationship.
- Location relationship.
- Loại đơn vị.
- Cấp tổ chức.
- Thứ tự hiển thị.
- Trạng thái.
- Soft delete.
- Audit.
- Các quy tắc khi thêm, sửa, xóa.
- Cách lấy toàn bộ đơn vị cấp dưới.
- Quy tắc lọc nhân viên theo đơn vị.

Mỗi quy tắc nghiệp vụ phải có source reference.

Không tự giả định field parent_id hoặc tree metadata nếu chưa đọc schema.

## 8. Database Compatibility

Sử dụng trực tiếp database hrm hiện tại.

Không tạo lại bảng companies, locations hoặc org_structures.

Không import lại schema hoặc dữ liệu.

Giữ nguyên:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Nullable.
- Default values.
- Indexes.
- Unique rules.
- Audit fields.
- Soft-delete semantics.
- ID tổ chức.
- Quan hệ cha con.
- Dữ liệu lịch sử.

Không tự chuyển cấu trúc cây sang Nested Set, Closure Table hoặc Materialized Path nếu HRM V1 đang sử dụng mô hình khác.

Không tự thêm TreeBehavior của CakePHP khi schema hiện tại chưa phù hợp.

Không tự thêm lft, rght, level, path hoặc parent_id.

Không tự sửa các node tổ chức không hợp lệ trong database.

Nếu phát hiện vấn đề cần sửa schema hoặc dữ liệu, lập đề xuất NEEDS_APPROVAL riêng.

## 9. Phase 5.1 — Companies

Xác minh nghiệp vụ quản lý công ty.

Nếu có yêu cầu CRUD:

- Xây dựng màn hình riêng.
- Sử dụng Standard CRUD Pattern.
- Danh sách jqxGrid.
- Thêm và chỉnh sửa bằng Modal Popup.
- Controller, Table, Entity, Policy và JavaScript riêng.
- Tái sử dụng Ethnics và Common Libraries.
- Bảo toàn validation, audit, soft delete và unique rules.

Kiểm tra quan hệ Companies với OrgStructures, Employees và các bảng khác.

Không cho phép xóa hoặc thay đổi dữ liệu ảnh hưởng đến quan hệ nghiệp vụ nếu HRM V1 có quy tắc chặn tương ứng.

Nếu chỉ cần lookup:

- Tái sử dụng hoặc hoàn thiện OptionService.
- Không tạo Controller CRUD hoặc menu không cần thiết.

## 10. Phase 5.2 — Locations

Xác minh nghiệp vụ địa điểm làm việc.

Nếu cần màn hình quản lý, thực hiện Standard CRUD theo cùng quy chuẩn Companies.

Kiểm tra quan hệ thực tế với:

- Companies.
- Regions.
- OrgStructures.
- Employees.
- Attendance configuration.

Nếu có địa chỉ hành chính, sử dụng dependencies đã chuẩn bị trong Phase 4.4.

Không tự thay đổi mapping địa chỉ lịch sử.

Nếu chỉ cần lookup, không tạo màn hình CRUD mới.

## 11. Phase 5.3 — OrgStructures

Xây dựng màn hình quản lý cơ cấu tổ chức độc lập.

Không gộp Companies, Locations, JobTitles, Positions hoặc Employees vào cùng màn hình nhiều Tab.

Sử dụng TreeGrid hoặc Tree View phù hợp với thư viện frontend hiện có.

Ưu tiên jqxTreeGrid nếu đã có trong jqxWidgets và tương thích Design System của Starter.

Không bổ sung thư viện frontend mới nếu không cần thiết.

Màn hình dự kiến gồm:

- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- TreeGrid.
- Loading State.
- Empty State.
- Selection State.
- Modal Form.
- Permission-based Actions.

Các chức năng:

- Hiển thị cây tổ chức.
- Tìm kiếm theo mã hoặc tên.
- Thêm mới.
- Chỉnh sửa.
- Xóa theo nghiệp vụ hiện tại.
- Làm mới.
- Mở rộng cây.
- Thu gọn cây.
- Thêm đơn vị cấp con nếu phù hợp nghiệp vụ.

Các cột và fields phải dựa trên HRM V1.

Không tự thêm cột số lượng nhân viên hoặc các số liệu tổng hợp nếu chưa có yêu cầu.

Không phát triển drag-and-drop thay đổi cơ cấu tổ chức trong Phase này.

## 12. OrgStructures Modal Popup

Thêm mới và chỉnh sửa bằng Modal Popup.

Sử dụng chung Form Element.

Không tạo trang add/edit riêng nếu form có thể đáp ứng bằng Popup.

Đối với thao tác thêm cấp con:

- Lấy đơn vị cha đang chọn.
- Binding đơn vị cha vào form.
- Kiểm tra tính hợp lệ phía server.
- Không tin tưởng parent ID từ client.

Đối với thao tác chỉnh sửa:

- Lấy dữ liệu hiện tại từ API.
- Hiển thị đúng đơn vị cha.
- Không cho chọn chính node hiện tại làm cha.
- Không cho chọn node cấp dưới làm cha.
- Không làm mất các field không xuất hiện trên form.

Bảo toàn Modal lifecycle của Ethnics.

## 13. Hierarchy Business Rules

Kiểm tra và bảo toàn:

- Đơn vị gốc.
- Parent-child relationships.
- Company scope nếu có.
- Root values: NULL hoặc 0 theo schema thực tế.
- Trạng thái hiệu lực.
- Thứ tự node.
- Audit.
- Soft delete.

Phải có biện pháp ngăn:

- Node tự làm cha của chính nó.
- Quan hệ vòng lặp.
- Parent ID không tồn tại.
- Parent đã xóa nếu không hợp lệ theo nghiệp vụ.
- Chọn node cấp dưới làm node cha.
- Quan hệ vượt phạm vi công ty nếu nghiệp vụ không cho phép.

Không tự tạo quy tắc giới hạn số cấp tổ chức nếu HRM V1 không yêu cầu.

Đối với thay đổi đơn vị cha, đánh giá ảnh hưởng đến nhân viên, lịch làm việc và phương thức tính công.

Nếu quy tắc chuyển đơn vị chưa rõ, ghi NEEDS_BUSINESS_CONFIRMATION thay vì tự suy đoán.

## 14. Delete and Reference Checks

Bảo toàn chính xác quy tắc xóa của HRM V1.

Kiểm tra các quan hệ thực tế với:

- Đơn vị cấp con.
- Employees.
- WorkHistories.
- OrgRosters.
- AttGrades.
- Các bảng cấu hình khác.

Không xóa dây chuyền các đơn vị cấp con.

Không tự chuyển nhân viên sang đơn vị khác.

Không tự sửa lịch sử công tác.

Không hard delete nếu HRM V1 sử dụng soft delete.

Kiểm tra cả trường hợp is_deleted = NULL nếu bảng có quy tắc này.

Nếu HRM V1 chưa có cơ chế bảo vệ một quan hệ quan trọng, ghi nhận rủi ro và đề xuất để người dùng xác nhận.

## 15. Phase 5.4 — OrgStructureHierarchyService

Đọc toàn bộ OrgStructureHierarchyService của HRM V1.

Chuyển đổi Service theo kiến trúc HRM V2, bảo toàn semantics.

Xác định các methods thực tế phục vụ:

- Lấy cây tổ chức.
- Lấy node gốc.
- Lấy đơn vị cha.
- Lấy đơn vị cấp con trực tiếp.
- Lấy toàn bộ descendants.
- Lấy danh sách ancestors nếu nghiệp vụ cần.
- Kiểm tra circular relationship.
- Mở rộng bộ lọc đơn vị.
- Lấy options dạng cây.

Không tự đặt tên hoặc bổ sung method không cần thiết.

Nếu HRM V1 có API/method đã được module khác sử dụng, lập mapping rõ ràng để chuyển đổi các module sau.

Đảm bảo:

- Không lặp vô hạn khi dữ liệu có cycle.
- Không phát sinh N+1 queries không cần thiết.
- Không trả node đã xóa nếu nghiệp vụ loại bỏ.
- Không làm mất node lịch sử cần hiển thị.
- Không thay đổi thứ tự tổ chức ngoài nghiệp vụ.
- Không để lookup vượt phạm vi dữ liệu được phép truy cập.

Không tự thêm caching phức tạp.

Nếu dùng cache, phải sử dụng namespace HRM V2 và xử lý invalidation phù hợp sau khi thay đổi cây.

## 16. Phase 5.5 — Organization Tree Dropdown

Chuẩn bị dropdown tổ chức dùng chung cho các module sau:

- Employees.
- WorkHistories.
- Contracts nếu có.
- Attendances.
- AttGrades.
- OrgRosters.
- EmployeeDuties.
- Reports.

Đọc tree-dropdown.js và các Common hiện tại.

Ưu tiên tái sử dụng JqxCommon.

Nếu Common chưa hỗ trợ Tree Dropdown, chỉ bổ sung một thành phần tái sử dụng chung khi có nhu cầu thực tế.

Không tạo một Tree Dropdown riêng cho từng module.

Kiểm tra:

- Single selection.
- Multiple selection nếu HRM V1 hỗ trợ.
- Binding theo ID.
- Hiển thị tên node.
- Hierarchical indentation.
- Search.
- Expand và collapse.
- Reset.
- Loading.
- Empty state.
- Disabled state.
- Binding dữ liệu khi chỉnh sửa.
- Xử lý node lịch sử.

Sử dụng data-field binding theo quy chuẩn hiện tại.

Không sử dụng hidden input nếu Common có thể binding trực tiếp.

Phân biệt:

- Giá trị ID người dùng thực sự chọn.
- Danh sách ID descendants được mở rộng phía server để lọc dữ liệu.

Không tự thay đổi danh sách ID người dùng đã chọn khi mở rộng điều kiện lọc.

## 17. OptionService

Tái sử dụng OptionService đã hoàn thiện trong Phase 4.4.

Bổ sung hoặc hoàn thiện:

- Company options.
- Location options.
- Organization options.
- Organization tree options.
- Organization-dependent options.

Chỉ triển khai methods có dependency thực tế.

Không tạo method hoặc API trùng lặp.

Kiểm tra quyền truy cập dữ liệu của các API lookup.

Không trả các field nội bộ hoặc dữ liệu nhạy cảm không cần thiết.

## 18. Permission

Mỗi module quản lý độc lập phải có permission riêng.

Đối chiếu permission codes hiện tại của HRM V1 và HRM V2.

Đối với OrgStructures, dự kiến sử dụng nhóm quyền:

- org_structures.view.
- org_structures.create.
- org_structures.edit.
- org_structures.delete.

Xác minh chính xác permission prefix thực tế trước khi triển khai.

Không tự đổi tên hoặc ID permission đã tồn tại.

Kiểm tra quyền ở Controller và Policy.

Kiểm tra cả API tree và API lấy chi tiết.

Nếu thiếu mã quyền, chuẩn bị SQL patch riêng.

Không tự thực thi SQL patch hoặc cấp quyền cho User/Role.

## 19. Menu và Routing

Tổ chức menu theo tài liệu hrm-menu-structure.md.

Dự kiến nhóm:

Cơ cấu tổ chức

- Công ty nếu có màn hình.
- Địa điểm làm việc nếu có màn hình.
- Cơ cấu tổ chức.

Không tạo menu cho lookup-only modules.

Không di chuyển các menu JobTitles, Positions hoặc Regions đã triển khai nếu không có lý do nghiệp vụ.

Tuân thủ permission-based menu của Starter.

## 20. Checkpoint Implementation

Chia Phase 5 thành các checkpoint để có thể tiếp tục nếu Usage Limit làm gián đoạn.

### Checkpoint 1 — Readiness và scope

- Review Phase 4.4.
- Xác định Companies và Locations cần CRUD hay lookup.
- Xác minh schema.
- Cập nhật tiến độ.

### Checkpoint 2 — Organization Master Data

- Hoàn thành Companies và Locations theo phạm vi đã xác minh.
- Kiểm thử.
- Cập nhật tiến độ.

### Checkpoint 3 — Hierarchy Backend

- OrgStructuresTable.
- OrgStructure Entity.
- OrgStructuresController.
- OrgStructuresTablePolicy.
- OrgStructureHierarchyService.
- Business validation.
- Reference checks.
- Backend tests.

### Checkpoint 4 — Organization UI

- TreeGrid.
- CRUD Toolbar.
- Search.
- Modal Popup.
- Tree dropdown.
- Menu và routing.
- JavaScript.

### Checkpoint 5 — Shared Organization Dependencies

- OptionService.
- Organization tree options.
- Descendant filtering.
- Common Tree Dropdown.
- Chuẩn bị dependencies cho Employees.

### Checkpoint 6 — Acceptance Review

- Kiểm thử hồi quy.
- Hoàn thiện tài liệu.
- Báo cáo kết quả.
- Xác định readiness của Phase 6.

Cập nhật migration-progress.md sau mỗi checkpoint.

Không đợi đến cuối Phase mới cập nhật tiến độ.

Không tự commit hoặc push.

## 21. Testing

Bổ sung các test cases tương ứng với nghiệp vụ đã xác minh.

### Hierarchy

1. Lấy cây tổ chức nhiều cấp.
2. Lấy node gốc.
3. Lấy node con trực tiếp.
4. Lấy toàn bộ descendants.
5. Node không có con.
6. Node không tồn tại.
7. Root NULL hoặc 0 theo nghiệp vụ.
8. Node tự tham chiếu.
9. Circular relationship.
10. Node đã xóa.
11. Node có parent không tồn tại.
12. Phân tách phạm vi công ty nếu có.

### CRUD

13. Thêm đơn vị hợp lệ.
14. Thêm đơn vị cấp con.
15. Trùng mã theo business rules thực tế.
16. Chỉnh sửa thông tin đơn vị.
17. Chọn chính nó làm parent.
18. Chọn descendant làm parent.
19. Xóa đơn vị đang có node con.
20. Xóa đơn vị đang được tham chiếu.
21. Audit fields.
22. Soft delete.
23. Unauthorized API requests.

### Frontend

24. Expand và collapse cây.
25. Tìm kiếm.
26. Chọn node.
27. Mở Popup thêm mới.
28. Mở Popup chỉnh sửa.
29. Binding parent dropdown.
30. Refresh cây sau khi lưu.
31. Giữ dữ liệu Popup khi lỗi.

Chạy toàn bộ PHPUnit ngoại tuyến hiện có.

Kiểm tra hồi quy:

- System Core.
- Ethnics.
- Phase 4.2.
- Phase 4.3.
- ReferenceOptionServiceTest.
- OptionService.

Không chạy test ghi dữ liệu trên database hrm.

Chỉ chạy integration tests có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không tự tạo database test nếu chưa được phép.

Ghi PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL theo bằng chứng thực tế.

## 22. Documentation

Tạo hoặc cập nhật Functional Specification của các module thực tế triển khai.

Tạo hoặc cập nhật:

- docs/business/organization-hierarchy.md.
- docs/requirements/org-structures.md.
- docs/development/organization-tree-standard.md.
- docs/migration/phase-05-organization-review.md.
- docs/migration/phase-06-dependency-checklist.md.
- docs/migration/phase-06-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.

Chỉ tạo tài liệu Companies và Locations nếu có module tương ứng.

Không tạo tài liệu trùng lặp không cần thiết.

Tài liệu Organization Tree Standard phải mô tả cách các module sau tái sử dụng cây tổ chức và dropdown.

## 23. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo database runtime mới.
- Không thay đổi schema database hrm.
- Không import lại dữ liệu.
- Không tự sửa dữ liệu tổ chức hiện có.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự chuyển nhân viên giữa các đơn vị.
- Không tạo Common trùng lặp.
- Không tạo BaseCrudController mới.
- Không tạo Shared Core Plugin.
- Không nâng cấp dependencies.
- Không tự chạy Scheduler.
- Không thay đổi thuật toán tính công.
- Không triển khai Employees.
- Không triển khai WorkHistories.
- Không triển khai Contracts.
- Không tự commit hoặc push.

## 24. Báo cáo cuối Phase

Báo cáo:

1. Phạm vi triển khai thực tế.
2. Companies: CRUD hoặc lookup-only.
3. Locations: CRUD hoặc lookup-only.
4. Kết quả OrgStructures.
5. Các quy tắc cây tổ chức đã xác minh.
6. Các methods của OrgStructureHierarchyService.
7. Các options và API đã bổ sung.
8. Tree Dropdown implementation.
9. Danh sách file tạo mới.
10. Danh sách file chỉnh sửa.
11. Các permission còn thiếu.
12. SQL patch nếu cần.
13. Kết quả PHPUnit cuối cùng.
14. Các test chưa thực hiện.
15. Các vấn đề cần phê duyệt.
16. Các dependencies còn thiếu cho Employees.
17. Hướng dẫn người dùng nghiệm thu.
18. Readiness của Phase 6.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu hoàn thành code nhưng chưa nghiệm thu runtime.

Chỉ đánh dấu COMPLETED đối với các nội dung đã được nghiệm thu.

Dừng lại sau Phase 5.

Không tự chuyển sang Phase 6.

# Phase 6 — Employee Management

## 1. Bối cảnh

Đã hoàn thành Phase 0 đến Phase 5:

- Project Initialization.
- Source & Business Analysis.
- HRM Foundation.
- Existing Database Integration.
- Master Data Management.
- Additional Master Data.
- Organization Management.

Người dùng xác nhận Codex đã hoàn thành Phase 5.

Tiếp tục Phase 6 — Employee Management.

Không thực hiện lại các Phase trước.

Sử dụng đầy đủ các Common Libraries, OptionService, OrgStructureHierarchyService và Organization Tree Dropdown đã được xây dựng.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ được chỉnh sửa source HRM V2.

HRM V1 là nguồn tham chiếu nghiệp vụ và database.

Application Starter là nguồn tham chiếu kiến trúc và Design System.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/development/option-service-plan.md.
- docs/business/employee-profile.md.
- docs/business/address-management.md.
- docs/business/organization-hierarchy.md.
- docs/migration/phase-05-organization-review.md.
- docs/migration/phase-06-readiness-review.md.
- docs/migration/phase-06-dependency-checklist.md.
- docs/migration/database-reuse-decision.md.
- docs/migration/system-core-compatibility-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Không tạo lại tài liệu đã tồn tại.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 5.
- Trạng thái OrgStructures.
- Organization Hierarchy Service.
- Organization Tree Dropdown.
- OptionService.
- Address Master Data.
- Các danh mục đã hoàn thành.
- Các dependencies còn thiếu.
- Các vấn đề BLOCKED hoặc NEEDS_APPROVAL.
- Các test chưa thực hiện.

Nếu có blocker ảnh hưởng trực tiếp đến Employees, báo cáo rõ và xử lý theo phạm vi được phép.

Không tự đánh dấu Phase 5 PASS cho nội dung chưa được kiểm thử.

## 5. Phân tích source Employees HRM V1

Đọc đầy đủ các thành phần liên quan:

- EmployeesController.
- EmployeesTable.
- Employee Entity.
- EmployeesTablePolicy.
- EmployeeInputService.
- EmployeeAddressValidator.
- OrgStructureHierarchyService.
- OptionService.
- Common API.
- Employees templates.
- Employees/form_page.
- Employees/form.
- employees.js.
- employees-profile.js.
- tree-dropdown.js.
- Các CSS và Elements liên quan.

Kiểm tra thêm các module sử dụng Employees để xác định dependency thực tế.

Không copy nguyên source HRM V1 sang HRM V2.

## 6. Employee Field Inventory

Bảng employees đã được ghi nhận có 116 cột trong Phase 3.

Phải xác minh lại từ DDL thực tế.

Lập bảng mapping toàn bộ fields:

- Database column.
- Data type.
- Nullable.
- Default value.
- Field label.
- Form control.
- Tab hoặc section.
- Required.
- Validation.
- Option source.
- Editable hoặc read-only.
- System-managed field.
- Business rules.
- Source reference.

Xác định chính xác 8 tab hồ sơ nhân viên của HRM V1.

Phân biệt:

A. Field đang được sử dụng trên form.

B. Field được xử lý bởi hệ thống.

C. Field chỉ được sử dụng trong module khác.

D. Field lịch sử.

E. Field chưa xác định nghiệp vụ.

Không hiển thị toàn bộ 116 cột lên giao diện một cách máy móc.

Không loại bỏ các fields chưa được hiển thị.

Tạo hoặc cập nhật tài liệu employee-field-mapping.md.

## 7. Database Compatibility

Sử dụng trực tiếp bảng employees trong database hrm.

Không tạo lại bảng.

Không thay đổi:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Default values.
- Nullable.
- Indexes.
- Audit fields.
- Soft-delete semantics.
- Employee IDs.
- Business enums.
- Dữ liệu địa chỉ lịch sử.

Đặc biệt kiểm tra:

- user_create.
- user_update.
- Các timestamp audit thực tế.
- is_deleted nullable.
- Giá trị ID bằng 0 và NULL.
- Employee code.
- Employee status.
- Gender.
- Organization references.
- Address references.

Không áp dụng máy móc audit mapping của Ethnics hoặc DemoCategories.

Điều chỉnh code theo schema employees hiện tại.

Nếu cần thay đổi schema hoặc dữ liệu, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi.

## 8. Employee Backend Architecture

Xây dựng hoặc hoàn thiện:

- EmployeesController.
- EmployeesTable.
- Employee Entity.
- EmployeesTablePolicy.
- EmployeeInputService.
- EmployeeAddressValidator.

Tái sử dụng AppController helpers và các Common hiện tại.

Không tạo BaseCrudController mới.

Không tạo Generic Profile Engine.

Không tạo Shared Core Plugin.

Controller điều phối request và response.

Table chịu trách nhiệm ORM, validation và application rules phù hợp.

Service xử lý các nghiệp vụ phức tạp theo kiến trúc đã thống nhất.

Entity kiểm soát mass assignment.

Policy kiểm soát quyền.

Không nhân bản nghiệp vụ giữa Controller và Service.

## 9. EmployeesController

Xác định các action cần thiết theo nghiệp vụ thực tế và conventions HRM V2:

- index.
- API lấy danh sách.
- add.
- edit.
- API lấy chi tiết nếu cần.
- API lưu dữ liệu.
- Delete.
- Các lookup thực tế cần thiết.

Tên action phải tuân thủ chuẩn hiện tại.

Thực hiện:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Input filtering.
- Validation error handling.
- Duplicate handling theo business rules.
- Audit mapping.
- Transaction nếu nghiệp vụ cần.
- JSON Response Contract.

Không viết lại AppController helpers.

Không trả toàn bộ Employee Entity nếu API chỉ cần một số fields.

## 10. EmployeesTable và Entity

Khai báo chính xác:

- Table name.
- Primary key.
- Display field.
- Associations.
- Validation.
- BuildRules.
- Timestamp behavior nếu phù hợp.
- Soft-delete conditions.

Kiểm tra các association thực tế với:

- OrgStructures.
- Companies.
- Locations.
- Regions.
- JobTitles.
- Positions.
- Ethnics.
- Religions.
- Educations.
- Graduations.
- Nationalities.
- EmployeeGroups.
- EmployeeLevels.
- EmployeeTypes.
- LaborTypes.
- LaborForms.
- ReasonResigns.
- Address tables.

Danh sách trên chỉ là các dependency cần xác minh.

Không tạo association sai schema.

Chỉ cho phép mass assignment các field nghiệp vụ hợp lệ.

Không cho client tự sửa:

- Primary key.
- Audit fields.
- Soft-delete state.
- System-managed fields.
- Password hoặc thông tin xác thực nếu có.
- Các field không thuộc phạm vi được phép cập nhật.

Khi edit, phải giữ nguyên các field không xuất hiện trong form hoặc request.

Không ghi đè toàn bộ hồ sơ bằng giá trị NULL do thiếu field.

## 11. EmployeeInputService

Đọc EmployeeInputService của HRM V1.

Bảo toàn nghiệp vụ:

- Lọc dữ liệu đầu vào.
- Whitelist fields.
- Đối chiếu schema.
- Đối chiếu Entity accessibility.
- Chuẩn hóa chuỗi.
- Chuẩn hóa dropdown values.
- Xử lý giá trị null.
- Xử lý date và datetime.
- Xử lý numeric fields.
- Bảo vệ audit fields.
- Bảo vệ system fields.

Chỉ chuyển dropdown rỗng thành NULL nếu đúng schema và business rules thực tế.

Không tự chuyển tất cả giá trị 0 thành NULL.

Phân biệt rõ field không được gửi, field được gửi rỗng và field được gửi giá trị NULL.

Không làm mất dữ liệu lịch sử khi chỉnh sửa.

Không copy nguyên Service nếu có thể tái sử dụng Common hiện tại mà vẫn bảo toàn nghiệp vụ.

## 12. Employee List Screen

Xây dựng màn hình danh sách nhân viên độc lập.

Tham chiếu layout Ethnics và các màn hình HRM V2 đã nghiệm thu.

Sử dụng:

- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- GridLayout.
- GridCommon.
- FormSearch.
- JqxCommon.
- CrudCommon và CrudUI nếu phù hợp.

Danh sách columns phải dựa trên source HRM V1 và nhu cầu quản lý thực tế.

Ưu tiên hiển thị các thông tin nhận diện cần thiết như:

- Mã nhân viên.
- Họ và tên.
- Đơn vị.
- Chức danh hoặc vị trí.
- Trạng thái làm việc.
- Ngày vào làm nếu có nghiệp vụ.

Không hiển thị mặc định các thông tin nhạy cảm không cần thiết như CCCD, tài khoản ngân hàng hoặc dữ liệu lương.

Không tự tạo Dashboard KPI nếu chưa có yêu cầu.

Không tự bổ sung chức năng Export Excel nếu HRM V1 hoặc requirements chưa yêu cầu.

## 13. Employee Search and Filters

Bảo toàn các chức năng tìm kiếm và bộ lọc HRM V1:

- Mã nhân viên.
- Tên nhân viên.
- Số điện thoại.
- Trạng thái.
- Các danh mục bằng ID.
- Đơn vị tổ chức.
- Multiple organization selection nếu có.
- Bao gồm đơn vị cấp dưới khi chọn đơn vị cha.

Tái sử dụng OrgStructureHierarchyService từ Phase 5.

Tái sử dụng Organization Tree Dropdown.

Không tự viết lại thuật toán lấy descendants.

Phân biệt giá trị đơn vị người dùng chọn với danh sách ID được mở rộng phía server.

Bảo toàn giới hạn số lượng ID filter hiện tại nếu nghiệp vụ có quy định.

Kiểm tra input để tránh truy vấn quá lớn hoặc truy cập dữ liệu ngoài phạm vi được phép.

Đánh giá paging thực tế.

Ưu tiên server-side paging nếu số lượng nhân viên lớn và pattern hiện tại hỗ trợ.

Không tải toàn bộ hồ sơ nhân viên cùng toàn bộ 116 cột chỉ để hiển thị Grid.

Tránh N+1 queries.

## 14. Employee Full-page Form

Khác với các danh mục, Employees phải sử dụng Full-page Form.

Không sử dụng Modal Popup để thêm hoặc chỉnh sửa toàn bộ hồ sơ.

Tạo:

- Trang danh sách.
- Trang thêm mới.
- Trang chỉnh sửa.
- Shared Employee Profile Form Element.
- Các Form Sections hoặc Tab Elements.
- JavaScript xử lý nghiệp vụ hồ sơ.

Sử dụng chung layout và form giữa Add và Edit.

Không nhân bản toàn bộ HTML giữa hai trang.

Tham chiếu Design System của Application Starter.

Không sao chép nguyên giao diện cũ.

## 15. Employee Profile Layout

Thiết kế giao diện hiện đại, chuyên nghiệp, phù hợp phần mềm quản lý nhân sự.

Bố cục định hướng:

A. Page Header.

- Breadcrumb.
- Tên màn hình.
- Nút quay lại danh sách.
- Nút lưu dữ liệu.

B. Employee Summary Header.

- Ảnh đại diện nếu nghiệp vụ có.
- Mã nhân viên.
- Họ tên.
- Đơn vị.
- Chức danh.
- Trạng thái.

Chỉ sử dụng các field thực tế.

C. Profile Navigation.

- Các tab hoặc section thuộc cùng hồ sơ nhân viên.
- Nhóm thông tin hợp lý.
- Hiển thị rõ tab đang chọn.
- Hỗ trợ điều hướng đến tab có validation error.

D. Profile Content.

- Form controls đồng nhất.
- Labels rõ ràng.
- Required indicators.
- Nhóm field theo nghiệp vụ.
- Responsive layout.
- Validation messages.

E. Action Area.

- Lưu dữ liệu.
- Quay lại.
- Cảnh báo dữ liệu chưa lưu nếu phù hợp.

Không tạo form với quá nhiều field trên cùng một hàng.

Không sử dụng quá nhiều màu hoặc CSS riêng.

## 16. Profile Tabs

Đọc và lập mapping đầy đủ 8 tab hồ sơ HRM V1.

Có thể tổ chức lại thứ tự và nhóm thông tin để cải thiện UX nhưng không làm mất fields hoặc business rules.

Các nhóm thông tin có thể bao gồm:

- Thông tin cá nhân.
- Giấy tờ định danh thuộc hồ sơ chính.
- Liên hệ.
- Địa chỉ thường trú.
- Địa chỉ hiện tại.
- Thông tin công việc.
- Phân loại nhân viên.
- Trình độ và thông tin bổ sung.

Tên và số lượng tab cuối cùng phải dựa trên source thực tế.

Không tự áp dụng danh sách minh họa trên như đặc tả cố định.

Chỉ sử dụng tab cho thông tin thuộc cùng đối tượng Employee.

Không nhúng toàn bộ màn hình Contracts, Rewards, Disciplines, EmployeeDocuments, Attendance hoặc Payroll vào các tab Employees.

Các module nghiệp vụ độc lập phải được triển khai ở Phase riêng.

Nếu HRM V1 chứa các bảng nghiệp vụ con trong hồ sơ, lập mapping để tách sang màn hình độc lập mà không mất khả năng truy cập từ hồ sơ trong tương lai.

## 17. Personal Information

Bảo toàn các thông tin cá nhân thực tế.

Kiểm tra:

- Employee code.
- Full name.
- Gender.
- Date of birth.
- Ethnic.
- Religion.
- Nationality.
- Marital status nếu có.
- Identity information.
- Contact information.
- Education-related fields.

Sử dụng đúng enum và danh mục hiện tại.

Không tự tạo giá trị giới tính hoặc trạng thái mới.

Không tự thay đổi định dạng mã nhân viên.

Kiểm tra quy tắc sinh mã nếu HRM V1 có hỗ trợ.

Không bổ sung hệ thống upload avatar nếu nghiệp vụ chưa có.

Nếu có upload, phải kiểm tra MIME, kích thước, đường dẫn lưu và quyền truy cập.

## 18. Employment Information

Phân tích đầy đủ các fields liên quan đến công việc:

- Công ty.
- Đơn vị tổ chức.
- Vùng.
- Địa điểm làm việc.
- Chức danh.
- Vị trí.
- Loại nhân viên.
- Nhóm nhân viên.
- Cấp bậc.
- Loại lao động.
- Hình thức lao động.
- Ngày vào làm.
- Trạng thái.
- Ngày nghỉ việc.
- Lý do nghỉ việc.

Danh sách trên phải được đối chiếu schema và form thực tế.

Tái sử dụng các danh mục đã triển khai.

Không tự thay đổi lịch sử công tác khi cập nhật đơn vị nhân viên.

Nếu HRM V1 có nghiệp vụ ghi nhận WorkHistories khi thay đổi thông tin công việc, phải phân tích và bảo toàn tính nhất quán.

Không phát triển toàn bộ WorkHistories ngoài phạm vi Phase 6.

Nếu thay đổi công việc có dependency bắt buộc chưa được chuyển đổi, ghi BLOCKED hoặc NEEDS_BUSINESS_CONFIRMATION đối với thao tác đó.

## 19. Address Management

Tái sử dụng nghiệp vụ địa chỉ đã phân tích ở Phase 4.4.

Đọc EmployeeAddressValidator thực tế.

Bảo toàn:

- Địa chỉ thường trú.
- Địa chỉ hiện tại.
- Địa chỉ 3 cấp cũ.
- Địa chỉ 2 cấp mới.
- Country.
- Province.
- District.
- Ward.
- Các field mapping lịch sử.

Kiểm tra chính xác tên field và quan hệ thực tế.

Không xóa district_id.

Không tự chuyển đổi địa chỉ nhân viên cũ sang địa chỉ mới.

Không ghi đè địa chỉ lịch sử nếu người dùng không thay đổi thông tin địa chỉ.

Không tự suy đoán mapping.

## 20. Address Dropdown và Binding

Sử dụng OptionService và JqxCommon.

Thực hiện:

- Load options theo cấp cha.
- Reset cấp con khi thay đổi cấp cha.
- Binding dữ liệu Add.
- Binding dữ liệu Edit.
- Xử lý ID lịch sử.
- Xử lý NULL và 0 theo schema.
- Load options đúng thứ tự.
- Chờ lookup hoàn thành trước khi binding cấp con.
- Chặn response AJAX cũ ghi đè lựa chọn mới.

Không sử dụng setTimeout cố định chỉ để chờ dropdown load nếu có thể xử lý bằng Promise hoặc event phù hợp.

Không tạo hidden inputs trùng với data-field binding hiện tại.

Kiểm tra địa chỉ phía server, không chỉ dựa vào dropdown phía client.

## 21. Employee Status và Lifecycle

Xác minh toàn bộ enum trạng thái nhân viên từ HRM V1.

Bảo toàn giá trị ID.

Phân tích:

- Trạng thái mặc định.
- Đang làm việc.
- Thử việc.
- Nghỉ việc.
- Các trạng thái khác nếu có.
- Ngày hiệu lực.
- Ngày nghỉ việc.
- Lý do nghỉ việc.
- Điều kiện chuyển trạng thái.

Không tự tạo workflow mới.

Không tự khóa hoặc mở tài khoản User khi thay đổi trạng thái Employee nếu nghiệp vụ chưa quy định.

Không tự kết thúc hợp đồng hoặc sửa bảng công khi nhân viên nghỉ việc.

Các quy tắc chưa rõ phải ghi NEEDS_BUSINESS_CONFIRMATION.

## 22. Employee Delete

Bảo toàn quy tắc xóa của HRM V1.

Sử dụng soft delete nếu schema và nghiệp vụ đang áp dụng.

Kiểm tra:

- Permission.
- ID hợp lệ.
- Bản ghi tồn tại.
- Trạng thái hiện tại.
- Quan hệ với Users.
- Contracts.
- WorkHistories.
- Attendance.
- LeaveDays.
- Overtimes.
- Các dữ liệu liên quan.

Không hard delete.

Không xóa dây chuyền dữ liệu nhân viên.

Không tự xóa hợp đồng, tài khoản hoặc lịch sử chấm công.

Nếu HRM V1 chưa có quy tắc bảo vệ quan hệ quan trọng, lập đề xuất để người dùng xác nhận.

Không tự thay đổi quy tắc nghiệp vụ.

## 23. Users – Employees Integration

Bảo toàn users.employee_id trong database hrm hiện tại.

Đọc toàn bộ kết quả System Core Compatibility.

Xác minh:

- Quan hệ User và Employee.
- Nullable.
- Unique index.
- Dữ liệu liên kết hiện tại.
- Kiểu ID.
- Quyền được phép gán và gỡ liên kết.
- User chưa liên kết nhân viên.
- Employee chưa có tài khoản.
- Employee nghỉ việc.
- Employee đã xóa.
- User bị khóa.

Kiểm tra cả code UsersController, UsersTable, User Entity và Employee association.

Không tự tạo tài khoản khi thêm nhân viên.

Không tự reset mật khẩu.

Không tự cấp role hoặc permission.

Không tự gán tài khoản dựa trên tên hoặc email.

Không làm mất liên kết employee_id khi cập nhật User hoặc Employee.

Chỉ triển khai giao diện gán/gỡ liên kết nếu nghiệp vụ và quyền đã được xác minh đầy đủ.

Nếu chưa rõ quy trình, chỉ bảo toàn association và lập kế hoạch riêng.

Không thay đổi schema.

## 24. Permission and Data Access

Xác minh mã quyền Employees hiện tại.

Dự kiến:

- employees.view.
- employees.create.
- employees.edit.
- employees.delete.

Đối chiếu permission mapping thực tế trước khi sử dụng.

Kiểm tra quyền:

- Mở trang danh sách.
- Gọi API danh sách.
- Mở trang Add.
- Mở trang Edit.
- Lưu dữ liệu.
- Xóa.
- Lấy chi tiết.
- Truy cập các lookup.

Kiểm tra data scope nếu HRM V1 có giới hạn theo đơn vị hoặc vai trò.

Không tự coi permission view là quyền truy cập mọi hồ sơ nhạy cảm nếu V1 có quy tắc khác.

Không để client lấy dữ liệu ngoài phạm vi được phép.

Nếu thiếu permission, chuẩn bị SQL patch riêng.

Không tự thực thi hoặc tự cấp quyền.

## 25. Audit và Transaction

Sử dụng audit fields thực tế của employees.

Đối chiếu audit actor dạng username hoặc ID.

Không cho client tự cung cấp audit.

Khi cập nhật:

- Giữ nguyên thông tin tạo.
- Cập nhật thông tin sửa.
- Không ghi đè các fields ngoài phạm vi.
- Không mất dữ liệu lịch sử.

Sử dụng manual transaction theo convention hiện tại đối với các thao tác liên quan nhiều bảng.

Không bắt buộc transaction phức tạp cho thao tác một bảng nếu không có nhu cầu.

Rollback toàn bộ thao tác liên quan khi một bước thất bại.

## 26. Frontend JavaScript

Tổ chức JavaScript theo quy chuẩn HRM V2.

Tái sử dụng:

- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- JqxCommon.
- CrudCommon.
- CrudUI.
- Axios.
- Notification Common.
- Organization Tree Dropdown.
- Address Options.

Không sao chép lại toàn bộ employees.js cũ nếu Common đã xử lý được.

Có thể chia file theo trách nhiệm:

- Employee List.
- Employee Profile.
- Address management.
- Profile validation.

Chỉ tách file khi có lợi ích thực tế.

Kiểm tra tên file và conventions hiện tại.

Bảo toàn data-field binding.

Không tự tạo hệ thống form framework mới.

## 27. Checkpoint Implementation

Chia Phase 6 thành 9 checkpoint.

### Checkpoint 1 — Employee Analysis

- Đọc source V1.
- Xác minh 8 tab.
- Xác minh toàn bộ fields.
- Hoàn thiện field mapping.
- Xác định dependencies.
- Cập nhật tiến độ.

### Checkpoint 2 — Employee Backend

- Table.
- Entity.
- Policy.
- Controller.
- API contract.
- Validation cơ bản.
- Backend tests.

### Checkpoint 3 — Employee List

- Danh sách.
- jqxGrid.
- Bộ lọc.
- Tree Dropdown.
- Paging.
- Permission.
- Menu và routing.

### Checkpoint 4 — Employee Profile Layout

- Add page.
- Edit page.
- Shared Form Element.
- Summary Header.
- Tab và Section layout.
- Save và navigation.

### Checkpoint 5 — Employee Profile Fields

- Hoàn thiện toàn bộ field mapping đã xác minh.
- Personal information.
- Employment information.
- Các nhóm thông tin còn lại.
- Dropdown dependencies.
- Validation.

### Checkpoint 6 — Address Management

- EmployeeAddressValidator.
- Địa chỉ thường trú.
- Địa chỉ hiện tại.
- Địa chỉ cũ và mới.
- Binding và validation.
- Regression tests.

### Checkpoint 7 — Employee Business Services

- EmployeeInputService.
- Audit.
- Save rules.
- Soft delete.
- Employee status.
- Transaction.
- Business validation.

### Checkpoint 8 — Users and Employees

- Association.
- Bảo toàn employee_id.
- Kiểm tra User update.
- Quyền liên kết.
- Các chức năng gán/gỡ đã xác minh nếu có.

### Checkpoint 9 — Acceptance Review

- Kiểm thử hồi quy.
- Review UI.
- Review field mapping.
- Review quyền và dữ liệu.
- Hoàn thiện tài liệu.
- Chuẩn bị Phase 7.

Cập nhật migration-progress.md sau từng checkpoint.

Nếu bị gián đoạn bởi Usage Limit hoặc context limit, có thể tiếp tục từ checkpoint gần nhất.

Không làm lại các checkpoint đã hoàn thành.

## 28. Testing

Bổ sung các test cases:

### Employee List

- Hiển thị danh sách.
- Tìm theo mã.
- Tìm theo họ tên.
- Tìm theo số điện thoại.
- Lọc trạng thái.
- Lọc nhiều đơn vị.
- Bao gồm đơn vị cấp dưới.
- Paging.
- Không hiển thị dữ liệu đã xóa.

### Employee Create và Edit

- Thêm nhân viên hợp lệ.
- Thiếu field bắt buộc.
- Field vượt độ dài.
- ID danh mục không hợp lệ.
- Employee code trùng theo quy tắc thực tế.
- Dữ liệu ngày không hợp lệ.
- Cập nhật một phần hồ sơ.
- Giữ nguyên fields không được gửi.
- Bảo toàn dữ liệu lịch sử.
- Audit fields.
- Mass assignment protection.
- Transaction rollback nếu có.

### Address

- Load địa chỉ cấp cha.
- Load địa chỉ cấp con.
- Reset dropdown.
- Địa chỉ 3 cấp cũ.
- Địa chỉ 2 cấp mới.
- Binding địa chỉ khi Edit.
- Giá trị NULL.
- ID lịch sử.
- Parent-child mismatch.
- AJAX response đến sai thứ tự.

### Security

- Không có quyền xem.
- Không có quyền thêm.
- Không có quyền sửa.
- Không có quyền xóa.
- Truy cập API trực tiếp không có quyền.
- Truy cập Employee ID ngoài phạm vi nếu có data scope.
- Client giả mạo audit.
- Client giả mạo system fields.

### User Integration

- User không có Employee.
- Employee không có User.
- Bảo toàn liên kết hiện tại.
- Không tạo tài khoản ngoài ý muốn.
- Không thay đổi password hoặc role.
- Không tự gán quyền.

### Regression

- System Core.
- Ethnics.
- Các danh mục Phase 4.
- OptionService.
- OrgStructures.
- OrgStructureHierarchyService.
- Tree Dropdown.

Chạy lại toàn bộ PHPUnit ngoại tuyến hiện có.

Các test ghi dữ liệu chỉ chạy trên datasource test độc lập đã được xác minh.

Không chạy test ghi dữ liệu trên database hrm.

Không tự tạo dữ liệu nhân viên giả trong database runtime.

Ghi PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL theo bằng chứng.

## 29. Documentation

Tạo hoặc cập nhật:

- docs/requirements/employees.md.
- docs/business/employee-profile.md.
- docs/business/address-management.md.
- docs/development/employee-profile-standard.md.
- docs/migration/employee-field-mapping.md.
- docs/migration/employee-screen-mapping.md.
- docs/migration/phase-06-employee-review.md.
- docs/migration/phase-07-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.

Không tạo tài liệu trùng lặp.

Employee Profile Standard phải mô tả Full-page Form Pattern để các module phức tạp như Contracts có thể tham chiếu sau này.

## 30. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không tạo database runtime mới.
- Không thay đổi schema database hrm.
- Không import lại dữ liệu.
- Không tự cập nhật hồ sơ nhân viên thật.
- Không tự chuyển đổi địa chỉ.
- Không tự chạy SQL patch.
- Không tự tạo tài khoản.
- Không tự reset password.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không tạo Shared Core Plugin.
- Không nâng cấp dependencies.
- Không chạy Scheduler.
- Không thay đổi thuật toán tính công.
- Không triển khai Contracts.
- Không triển khai Rewards.
- Không triển khai Disciplines.
- Không triển khai Payroll.
- Không gộp các module nghiệp vụ độc lập vào Employees.
- Không tự commit hoặc push.

## 31. Báo cáo cuối Phase

Báo cáo:

1. Phạm vi Employees đã triển khai.
2. Tổng số fields database đã xác minh.
3. Số fields hiển thị trên form.
4. Số fields do hệ thống quản lý.
5. Mapping các tab HRM V1 sang HRM V2.
6. Danh sách field chưa xác định nghiệp vụ.
7. Danh sách màn hình.
8. Các API và HTTP Method.
9. Các Service đã triển khai.
10. Các OptionService methods được tái sử dụng.
11. Kết quả Organization Tree Dropdown.
12. Kết quả Address Management.
13. Kết quả Users–Employees.
14. Các permission còn thiếu.
15. SQL patch nếu cần.
16. Danh sách file tạo mới.
17. Danh sách file chỉnh sửa.
18. Kết quả PHPUnit cuối cùng.
19. Các test chưa thực hiện.
20. Các vấn đề NEEDS_APPROVAL.
21. Hướng dẫn người dùng nghiệm thu.
22. Điều kiện bắt đầu Phase 7.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu code đã hoàn thành nhưng chưa nghiệm thu runtime.

Chỉ đánh dấu COMPLETED đối với các nội dung đã được nghiệm thu.

Dừng lại sau Phase 6.

Không tự chuyển sang Phase 7.

# Phase 6.10 — Employee Management Refinement & Business Review

## 1. Bối cảnh

Codex đã hoàn thành Phase 6 — Employee Management.

Sau khi người dùng kiểm tra giao diện thực tế, có một số feedback cần chỉnh sửa và hoàn thiện trước khi nghiệm thu.

Tiếp tục chỉnh sửa module Employees hiện tại.

Không thực hiện lại Phase 6 từ đầu.

Không chuyển sang Phase 7.

## 2. Nguồn tham chiếu

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ và giao diện tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- Module Ethnics hiện tại.
- Module Employees HRM V2.
- Module Employees HRM V1.
- Module OrgStructures.
- OrgStructureHierarchyService.
- OrgStructureTree và Common Tree Dropdown.
- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- docs/development/hrm-ui-standard.md.
- docs/development/employee-profile-standard.md.
- docs/development/organization-tree-standard.md.
- docs/requirements/employees.md.
- docs/migration/employee-field-mapping.md.
- docs/migration/phase-06-employee-review.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế của các file.

Chỉ chỉnh sửa HRM V2.

## 3. Review source hiện tại

Trước khi chỉnh sửa:

- Kiểm tra git status và git diff.
- Kiểm tra các file Employees vừa triển khai.
- Kiểm tra kết quả Phase 6.
- Kiểm tra các vấn đề còn tồn tại.
- Kiểm tra các Common đã sử dụng.
- Xác định nguyên nhân gốc của các lỗi UI.

Không ghi đè các phần đã hoạt động đúng.

Không thay đổi database schema.

## 4. Employee List — Action Column

Feedback:

Cột thao tác trên danh sách nhân viên cần đưa ra phía trước, tương tự HRM V1.

Yêu cầu:

- Đưa cột Thao tác lên đầu danh sách.
- Nếu có STT, bố trí Thao tác trước hoặc theo đúng pattern HRM V1 đã xác minh.
- Giữ các chức năng sửa, xem chi tiết, xóa theo nghiệp vụ hiện tại.
- Sử dụng Action Renderer theo Common hiện có.
- Không viết lại renderer riêng nếu đã có Common.
- Kiểm tra permission của từng nút.
- Đảm bảo cột thao tác có chiều rộng phù hợp.
- Ưu tiên pinned column nếu jqxGrid hiện tại hỗ trợ.
- Khi cuộn ngang vẫn có thể thao tác với nhân viên.
- Không thêm chức năng ngoài phạm vi đã xác minh.

## 5. Employee List — Filter Layout

Feedback:

Bộ lọc nâng cao đang hiển thị từng control theo chiều dọc, chiếm quá nhiều chiều cao và không tận dụng chiều rộng màn hình.

Yêu cầu:

Tham chiếu trực tiếp layout Search Panel của màn hình Ethnics và các danh mục đã nghiệm thu.

Sử dụng Common FormSearch, Common Elements và responsive grid của Starter.

Bố trí các filter theo hàng ngang.

Desktop rộng:

- Ưu tiên 4 control trên một hàng.
- Control phức tạp như Organization Tree có thể chiếm 2 cột.

Desktop nhỏ hoặc tablet:

- 2 hoặc 3 control trên một hàng tùy chiều rộng.

Mobile:

- 1 control trên một hàng.

Không sử dụng width cố định gây tràn màn hình.

Các controls cần có width 100% trong grid column tương ứng.

Kiểm tra nguyên nhân hiện tại khiến các filter bị xếp thành một cột.

Đặc biệt kiểm tra:

- Common Search Panel.
- Bootstrap row và col.
- CSS Grid.
- Flex layout.
- CSS selectors.
- Width của jqxWidgets.
- Container wrappers.
- Breakpoints.

Không giải quyết bằng cách thêm hàng loạt inline CSS hoặc !important nếu nguyên nhân nằm ở cấu trúc layout.

Giữ nguyên toàn bộ filter nghiệp vụ hiện có.

Không xóa các bộ lọc chỉ để làm giao diện ngắn hơn.

Giữ cơ chế đóng/mở bộ lọc nâng cao.

Các nút Tìm kiếm và Làm mới phải bố trí đồng nhất với Ethnics.

## 6. Employee List — Filter Controls

Review toàn bộ controls trên màn hình danh sách.

Hiện tại có các vấn đề quan sát được:

- Trạng thái đang sử dụng textbox nhập mã.
- Một số dropdown hiển thị giá trị -1 thay vì tên hoặc placeholder.
- Organization Tree Dropdown chưa hoạt động đúng.

Yêu cầu:

- Trạng thái nhân viên phải sử dụng dropdown theo enum thực tế của HRM V1.
- Label hiển thị là Trạng thái, không yêu cầu người dùng nhập mã trạng thái.
- Dropdown không hiển thị giá trị kỹ thuật -1, NULL hoặc undefined.
- Hiển thị placeholder -- Tất cả -- đối với filter không có giá trị lựa chọn.
- Bảo toàn giá trị gửi xuống backend theo API contract hiện tại.
- Khi làm mới phải reset controls và filter state đúng nghiệp vụ.
- Tìm kiếm mới phải xử lý paging theo convention hiện tại.
- Không gửi giá trị filter không hợp lệ.
- Dropdown sử dụng JqxCommon và OptionService.

Không thay đổi backend filter semantics nếu không phát hiện lỗi thực tế.

## 7. Date and DateTime Controls

Feedback:

Các control ngày trên màn hình danh sách và màn hình chi tiết cần sử dụng thống nhất JqxCommon.initDate như module Ethnics.

Yêu cầu:

- Đọc implementation thực tế của JqxCommon.initDate.
- Đọc cách sử dụng tại Ethnics và các module đã hoàn thành.
- Thay thế các date controls chưa đồng nhất nếu Common đã hỗ trợ.
- Không tạo thêm date helper trùng lặp.
- Không thay đổi signature của Common nếu không thực sự cần thiết.

Kiểm tra toàn bộ các field ngày và ngày giờ:

- Ngày sinh.
- Ngày vào làm.
- Ngày nghỉ việc.
- Ngày cấp giấy tờ.
- Ngày hết hạn.
- Ngày hiệu lực công tác.
- Các field ngày khác trong Employees.
- Các date filters trên danh sách nếu có.

Phân biệt:

- DATE.
- DATETIME.
- Field cho phép NULL.
- Field có default thực tế.
- Field chỉ nhập ngày.
- Field cần nhập cả giờ.

Hiển thị ngày theo định dạng dd/MM/yyyy hoặc datetime format thống nhất của hệ thống.

Giá trị gửi xuống server phải phù hợp với API và schema.

Không làm mất phần thời gian của field DATETIME khi nghiệp vụ cần bảo toàn.

Không tự gán ngày hiện tại cho field rỗng.

Đặc biệt kiểm tra ngày sinh trên màn hình Add và Edit.

Không để giá trị mặc định của jqxDateTimeInput ghi đè NULL trong database.

Kiểm tra:

- Add mode.
- Edit mode.
- Reset.
- Binding.
- Clear value.
- Nullable value.
- Invalid date.
- Validation.
- Serialization.
- Save và reload.

## 8. Employee Profile — UI Refinement

Feedback:

Màn hình chi tiết nhân viên có nhiều thông tin, cần hoàn thiện giao diện chỉnh chu hơn.

Tham khảo trực tiếp giao diện Employees HRM V1, đồng thời giữ Design System của HRM V2.

Không sao chép nguyên CSS hoặc HTML HRM V1 nếu Common hiện tại đã có giải pháp tốt hơn.

Review toàn bộ 8 tab hiện tại:

1. Tổng quan.
2. Công việc & tổ chức.
3. Liên hệ & địa chỉ.
4. Giấy tờ & học vấn.
5. Chấm công & lương.
6. Bảo hiểm & sức khỏe.
7. Quá trình công tác.
8. Gia đình & hồ sơ khác.

Đối chiếu tên tab thực tế trước khi chỉnh sửa.

Yêu cầu:

- Bố cục gọn gàng.
- Tận dụng chiều rộng màn hình.
- Khoảng cách giữa các field đồng nhất.
- Label rõ ràng.
- Font size đồng nhất.
- Chiều cao controls đồng nhất.
- Form control width phù hợp.
- Required indicators.
- Validation messages.
- Header hồ sơ chuyên nghiệp.
- Thông tin nhận diện dễ quan sát.
- Thanh tab rõ ràng.
- Hạn chế khoảng trắng thừa.
- Không tạo quá nhiều card lồng nhau.
- Không sử dụng Modal để nhập toàn bộ hồ sơ.

Giữ Add và Edit dạng Full-page Form.

Sử dụng chung Form Element.

Không loại bỏ field đang sử dụng trong HRM V1 hoặc HRM V2.

Không thêm field chưa có nghiệp vụ.

## 9. Employee Profile — Localization and Controls

Review toàn bộ label, placeholder, dropdown và notification.

Không hiển thị các placeholder kỹ thuật như:

- Chọn gender.
- -1.
- undefined.
- null.
- Tên column database thay cho tên nghiệp vụ.

Việt hóa các controls theo đúng ngữ cảnh.

Ví dụ:

- Giới tính: -- Chọn giới tính --.
- Trạng thái: -- Chọn trạng thái --.
- Dân tộc: -- Chọn dân tộc --.
- Đơn vị: -- Chọn đơn vị --.

Đối chiếu loại control với HRM V1 và schema thực tế.

Các field enum hoặc danh mục phải sử dụng dropdown phù hợp thay vì textbox nhập ID, nếu nghiệp vụ đã có danh mục.

Kiểm tra tình trạng hôn nhân và các field tương tự dựa trên enum thực tế.

Không tự tạo enum mới.

Tái sử dụng JqxCommon và FormCommon.

Bảo toàn data-field binding.

Không tạo hidden input dư thừa.

## 10. OrgStructureTree — Root Cause Analysis

Feedback:

Control OrgStructureTree hiện tại chưa hoạt động đúng:

- Check All chưa chọn toàn bộ.
- Khi check phòng ban cha, các phòng ban cấp con chưa tự động được check.
- Layout popup và vùng scroll cần kiểm tra lại.

Đọc implementation hiện tại:

- OrgStructureTree.
- Common Tree Dropdown.
- JavaScript liên quan.
- OrgStructureHierarchyService.
- OptionService.
- Module OrgStructures.
- Employees list.
- Employees profile.
- HRM V1 tree dropdown.

Xác định nguyên nhân gốc trước khi sửa.

Kiểm tra API và configuration thực tế của jqxTree hoặc thư viện cây đang sử dụng.

Nếu thư viện hỗ trợ checkboxes và three-state checkbox, ưu tiên sử dụng cơ chế có sẵn.

Không viết một cơ chế cascading checkbox mới nếu thư viện hiện tại đã hỗ trợ đầy đủ.

Không tạo thêm một OrgStructureTree khác chỉ dành riêng cho Employees.

## 11. OrgStructureTree — Multiple Selection

Hoàn thiện hành vi Multiple Selection.

Yêu cầu:

- Check All chọn toàn bộ node hợp lệ trong phạm vi lựa chọn.
- Uncheck All bỏ chọn toàn bộ.
- Check node cha tự động check tất cả descendants.
- Uncheck node cha tự động uncheck tất cả descendants.
- Check một phần node con thì node cha có trạng thái Indeterminate.
- Check toàn bộ node con thì node cha chuyển Checked.
- Uncheck toàn bộ node con thì node cha chuyển Unchecked.
- Expand và Collapse không làm thay đổi lựa chọn.
- Search không làm mất lựa chọn hiện tại.
- Reset khôi phục đúng trạng thái mặc định.
- Binding danh sách ID đã chọn khi load lại filter.
- Không tạo duplicate IDs.
- Không phát sinh vòng lặp event.
- Không gọi API liên tục khi check từng descendants.
- Không trigger change event nhiều lần không cần thiết.

Kiểm tra dữ liệu trả về khi chọn node cha.

Phân biệt:

- IDs thực sự được chọn.
- IDs descendants được mở rộng để phục vụ filter.
- Indeterminate parent IDs.

Bảo toàn API contract hiện tại.

Không tự thay đổi điều kiện lọc server dẫn đến kết quả nhân viên sai.

Kiểm tra data scope và các node bị giới hạn quyền.

## 12. OrgStructureTree — Single Selection

Kiểm tra tất cả nơi đang sử dụng OrgStructureTree.

Phải phân biệt Single Selection và Multiple Selection.

Filter danh sách nhân viên sử dụng Multiple Selection theo nghiệp vụ hiện tại.

Các field đơn vị trong hồ sơ chỉ lưu một ID phải sử dụng Single Selection.

Single Selection:

- Chỉ được chọn một node.
- Không cascading checkbox.
- Không Check All.
- Không lưu mảng ID vào field scalar.
- Hiển thị đúng tên đơn vị.
- Binding đúng ID đã lưu.
- Reset đúng giá trị.

Không làm ảnh hưởng đến màn hình OrgStructures khi sửa Common Tree Dropdown.

## 13. OrgStructureTree — UI Refinement

Review giao diện popup.

Yêu cầu:

- Search input có chiều rộng phù hợp.
- Các nút Chọn tất cả, Bỏ chọn, Mở rộng và Thu gọn đồng nhất.
- Checkbox căn chỉnh đúng.
- Tree nodes hiển thị đầy đủ.
- Không bị che hoặc tràn ra ngoài popup.
- Có max-height phù hợp.
- Scroll nằm trong vùng tree.
- Không xuất hiện checkbox rời bên dưới vùng hiển thị.
- Dropdown width phù hợp với trigger.
- Không bị cắt do overflow của parent container.
- Kiểm tra z-index với các Modal hoặc container khác.
- Empty state và Loading state rõ ràng.

Không sửa CSS toàn cục làm ảnh hưởng đến các jqxWidgets khác.

Ưu tiên sửa Common Tree Dropdown tại đúng component.

## 14. WorkHistories — Business Analysis

Đây là phần nghiệp vụ quan trọng.

Bảng work_histories lưu lịch sử quá trình công tác của nhân viên, bao gồm luân chuyển phòng ban, vị trí, chức danh và các thông tin công tác theo từng thời kỳ thực tế.

Đọc đầy đủ source HRM V1 liên quan:

- WorkHistoriesTable.
- WorkHistory Entity.
- WorkHistoriesController nếu có.
- EmployeesController.
- EmployeeInputService.
- Employee profile tab Quá trình công tác.
- JavaScript xử lý WorkHistories.
- OptionService.
- OrgStructureHierarchyService.
- WorkdayAnalysisService.
- AttendanceCalculationService.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- Các Service khác đang đọc work_histories.

Đọc DDL thực tế của bảng work_histories.

Xác định:

- Primary key.
- Employee relationship.
- Organization relationship.
- Position relationship.
- Job title relationship.
- Effective date.
- End date nếu có.
- Các field công tác khác.
- Audit fields.
- Soft delete.
- Indexes.
- Business rules.
- Cách lấy bản ghi công tác theo thời điểm.

Không tự suy đoán tên field.

Không tự tạo schema mới.

Không thay đổi work_histories table.

## 15. WorkHistories — Employee Lifecycle

Xác minh quy trình thực tế trong HRM V1:

- Nhân viên mới được tạo WorkHistory như thế nào.
- Người dùng có phải tạo quá trình công tác thủ công không.
- Employees có tự động ghi WorkHistory khi thay đổi đơn vị không.
- Khi thay đổi vị trí thì xử lý như thế nào.
- Khi thay đổi chức danh thì xử lý như thế nào.
- Cách xác định ngày hiệu lực.
- Cách xác định bản ghi công tác hiện tại.
- Cách xử lý lịch sử quá khứ.
- Cách xử lý công tác có hiệu lực trong tương lai.
- Cách xử lý sửa hoặc xóa lịch sử công tác.
- Quan hệ giữa thông tin hiện tại trong Employees và WorkHistories.

Phải phân biệt cập nhật thông tin hồ sơ thông thường với thay đổi thông tin công tác.

Không tạo WorkHistory mới chỉ vì người dùng sửa tên, điện thoại, địa chỉ hoặc thông tin cá nhân.

Không tự đóng bản ghi công tác cũ khi chưa xác minh quy tắc ngày hiệu lực.

Không tự tạo bản ghi lịch sử mới dựa trên suy đoán.

Nếu nghiệp vụ đã được xác minh đầy đủ, hoàn thiện implementation theo HRM V1.

Nếu nghiệp vụ chưa rõ, tạo đề xuất NEEDS_BUSINESS_CONFIRMATION.

## 16. WorkHistories — Profile Integration

Review tab Quá trình công tác hiện tại trong Employee Profile.

Bảo toàn đầy đủ nghiệp vụ đã có trong HRM V1.

Nếu HRM V1 hỗ trợ quản lý quá trình công tác trực tiếp trong hồ sơ, hoàn thiện tab này.

Bố trí danh sách lịch sử theo thời gian.

Hiển thị các columns dựa trên schema và nghiệp vụ thực tế, ví dụ:

- Ngày hiệu lực.
- Đơn vị.
- Vị trí công việc.
- Chức danh.
- Các thông tin công tác liên quan.
- Thao tác.

Nếu nghiệp vụ hỗ trợ thêm, sửa và xóa WorkHistory trong hồ sơ:

- Có danh sách Grid riêng trong tab.
- Thêm và chỉnh sửa bằng Modal Popup nếu form phù hợp.
- Kiểm tra permission riêng nếu HRM V1 có.
- Kiểm tra Employee ID phía server.
- Không cho phép truy cập hoặc sửa lịch sử của nhân viên khác trái quyền.
- Không gửi toàn bộ hồ sơ nhân viên khi chỉ cập nhật một bản ghi WorkHistory.

Nếu cần một màn hình quản lý luân chuyển toàn bộ nhân viên, lập kế hoạch module độc lập.

Không gộp Contracts, Attendances hoặc các phân hệ khác vào tab Quá trình công tác.

## 17. WorkHistories — Transaction and Data Integrity

Đối với các thao tác đã xác minh cần cập nhật Employees và WorkHistories đồng thời:

- Sử dụng manual transaction theo coding conventions hiện tại.
- Đảm bảo tất cả thay đổi thành công hoặc rollback toàn bộ.
- Kiểm tra trạng thái dữ liệu trước khi cập nhật.
- Bảo toàn lịch sử hiện có.
- Không ghi đè các bản ghi lịch sử ngoài phạm vi.
- Không tạo lịch sử trùng do double submit.
- Kiểm tra concurrency nếu nghiệp vụ có nguy cơ cập nhật đồng thời.

Không hard delete lịch sử công tác nếu nghiệp vụ dùng soft delete.

Kiểm tra khoảng thời gian trùng nhau nếu mô hình V1 có ngày bắt đầu và ngày kết thúc.

Không tự áp dụng quy tắc cấm trùng hoặc điều chỉnh khoảng thời gian khi chưa xác định đúng semantics của HRM V1.

## 18. WorkHistories — Attendance Dependencies

Phân tích ảnh hưởng của work_histories đến:

- WorkdayAnalysisService.
- AttendanceCalculationService.
- OrgRosters.
- Rosters.
- AttGrades.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- Các nghiệp vụ trực.
- Payroll trong tương lai.

Xác định cách hệ thống chọn đơn vị, lịch làm việc và phương thức tính công theo thời gian.

Bảo toàn các field và dữ liệu đang được thuật toán tính công sử dụng.

Không lấy đơn vị hiện tại của Employees để thay thế lịch sử công tác nếu nghiệp vụ V1 sử dụng dữ liệu theo thời điểm.

Không chỉnh sửa thuật toán tính công trong Phase này.

Không chạy phân tích ngày công hoặc tính công trên database hrm.

Chuẩn bị regression test cases để sử dụng ở các Phase Attendance sau.

## 19. Employee Profile — Overall Quality Review

Do hồ sơ nhân viên có nhiều thông tin, thực hiện review toàn bộ giao diện sau khi xử lý các feedback trên.

Kiểm tra:

- Tất cả 8 tab.
- Form Add.
- Form Edit.
- Profile Header.
- Field mapping.
- Dropdown.
- Date controls.
- Checkbox.
- Numeric controls.
- Organization Tree.
- Address dependencies.
- Validation.
- Required fields.
- Save button.
- Loading state.
- Error handling.
- Tab navigation.
- Responsive layout.
- Browser console errors.

Kiểm tra việc chuyển tab không làm mất dữ liệu người dùng đã nhập.

Khi có lỗi validation tại tab khác, phải hỗ trợ điều hướng hoặc hiển thị thông báo rõ vị trí field lỗi.

Không để field không xuất hiện trên form bị cập nhật thành NULL.

Không thay đổi các dữ liệu lịch sử khi người dùng không chỉnh sửa chúng.

Ưu tiên chất lượng và tính nhất quán hơn việc hoàn thành nhanh.

## 20. Checkpoints

### Checkpoint 1 — Employee List Refinement

- Action Column.
- Filter layout.
- Filter controls.
- Status dropdown.
- Date filters.

### Checkpoint 2 — Employee Profile Refinement

- Review 8 tab.
- Layout.
- Date controls.
- Localization.
- Common Form.
- Validation.

### Checkpoint 3 — Organization Tree Fix

- Root cause.
- Check All.
- Cascading checkboxes.
- Indeterminate state.
- Single/Multiple modes.
- Popup UI.
- Regression tests.

### Checkpoint 4 — WorkHistories Business Review

- Đọc source HRM V1.
- Xác minh schema.
- Xác minh workflow.
- Kiểm tra ảnh hưởng Attendance.
- Hoàn thiện phần nghiệp vụ đã xác minh.
- Ghi nhận các điểm cần người dùng phê duyệt.

### Checkpoint 5 — Final Review

- Review giao diện.
- Regression tests.
- Documentation.
- Báo cáo kết quả.
- Chuẩn bị nghiệm thu.

Cập nhật migration-progress.md sau từng checkpoint.

Không thực hiện lại các checkpoint đã hoàn thành nếu phiên làm việc bị gián đoạn.

## 21. Testing

Bổ sung hoặc cập nhật tests cho:

- Employee List.
- Filter normalization.
- Status dropdown values.
- Date normalization.
- Nullable dates.
- Profile field mapping.
- EmployeeInputService.
- EmployeeAddressValidator.
- OrgStructureTree.
- Cascading selection.
- Check All.
- Uncheck All.
- Indeterminate state.
- Single selection.
- Multiple selection.
- Descendant filtering.
- WorkHistory relationships.
- Effective-date rules đã xác minh.
- Employee update without history changes.
- Transaction rollback nếu có.

Chạy toàn bộ PHPUnit ngoại tuyến.

Kiểm tra hồi quy:

- System Core.
- Ethnics.
- Các module Master Data.
- OrgStructures.
- OptionService.
- Employees.
- Các Common bị ảnh hưởng.

Không chạy test có ghi dữ liệu trên database hrm.

Các integration tests có ghi dữ liệu chỉ thực hiện trên datasource test độc lập đã xác minh.

Nếu chưa có công cụ kiểm thử browser, ghi rõ NOT_TESTED cho UI runtime tương ứng.

Không đánh dấu PASS dựa trên việc chỉ đọc source.

## 22. Documentation

Cập nhật:

- docs/requirements/employees.md.
- docs/business/employee-profile.md.
- docs/development/employee-profile-standard.md.
- docs/development/organization-tree-standard.md.
- docs/migration/employee-field-mapping.md.
- docs/migration/phase-06-employee-review.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-07-readiness-review.md.

Tạo hoặc cập nhật:

- docs/business/work-history-management.md.
- docs/requirements/work-histories.md.
- docs/migration/phase-06-10-employee-refinement-review.md.

Ghi rõ các quy tắc đã xác minh từ source HRM V1, đường dẫn file và tên method.

Phân biệt nghiệp vụ đã triển khai và nghiệp vụ cần xác nhận.

## 23. Constraints

- Không thực hiện lại Phase 6 từ đầu.
- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Không tự sửa hồ sơ nhân viên thật.
- Không tự tạo dữ liệu WorkHistories trong database hrm.
- Không tự thay đổi lịch sử công tác.
- Không tự chuyển nhân viên sang đơn vị khác.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không thay đổi thuật toán tính công.
- Không chạy Scheduler.
- Không chạy tính công.
- Không tự commit hoặc push.
- Không chuyển sang Phase 7.

## 24. Báo cáo cuối Phase

Báo cáo theo từng feedback:

1. Vấn đề ban đầu.
2. Nguyên nhân gốc.
3. Phương án đã xử lý.
4. File đã chỉnh sửa.
5. Common đã tái sử dụng.
6. Kết quả kiểm thử.
7. Trạng thái nghiệm thu.

Báo cáo riêng:

- Kết quả điều chỉnh Employee List.
- Kết quả điều chỉnh Employee Profile.
- Kết quả JqxCommon.initDate.
- Kết quả OrgStructureTree.
- Quy tắc Check All và cascading checkbox.
- Phân biệt Single Selection và Multiple Selection.
- Phân tích toàn bộ nghiệp vụ WorkHistories.
- Workflow công tác đã xác minh từ HRM V1.
- Ảnh hưởng đến Attendance.
- Các nghiệp vụ cần người dùng xác nhận.
- Kết quả PHPUnit cuối cùng.
- Các test chưa thực hiện.
- Các nội dung cần kiểm tra thủ công.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE sau khi hoàn thành các chỉnh sửa có thể xác minh.

Dừng lại để người dùng kiểm tra lại giao diện và nghiệp vụ Employees.

Không tự chuyển sang Phase 7.

# Phase 7 — Employee Documents & Professional Records

## 1. Bối cảnh

Đã triển khai Phase 0 đến Phase 6.10:

- Project Initialization.
- Source & Business Analysis.
- HRM Foundation.
- Existing Database Integration.
- Master Data Management.
- Organization Management.
- Employee Management.
- Employee Management Refinement.

Người dùng đã kiểm tra và xác nhận màn hình Employees tạm ổn sau Phase 6.10.

Tiếp tục Phase 7 — Employee Documents & Professional Records.

Không thực hiện lại các Phase trước.

Các feedback chưa xử lý nhưng không gây blocker cần được ghi nhận vào backlog để kiểm thử và hoàn thiện tại Phase 16.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ được chỉnh sửa source HRM V2.

HRM V1 là nguồn tham chiếu database và nghiệp vụ.

Application Starter và các module HRM V2 đã nghiệm thu là nguồn tham chiếu kiến trúc và giao diện.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/employee-profile-standard.md.
- docs/development/organization-tree-standard.md.
- docs/development/option-service-plan.md.
- docs/migration/phase-06-employee-review.md.
- docs/migration/phase-06-10-employee-refinement-review.md.
- docs/migration/phase-07-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.

Kiểm tra đường dẫn thực tế.

Ưu tiên sử dụng kết quả phân tích đã có.

Không đọc lại toàn bộ source HRM V1 nếu không cần thiết.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 6 và Phase 6.10.
- Trạng thái Employees.
- OptionService.
- Organization Tree Dropdown.
- JqxCommon.
- Các Common đã được hoàn thiện.
- Các vấn đề chưa nghiệm thu.
- Các dependencies của Phase 7.

Ghi nhận các lỗi không gây blocker vào backlog.

Không tự đóng các vấn đề bảo mật hoặc tính toàn vẹn dữ liệu chưa được xử lý.

Không ghi đè các thay đổi hiện có.

## 5. Phạm vi Phase 7

Xác minh và triển khai các module nghiệp vụ thực tế:

### Phase 7.1

EmployeeQualifications — Trình độ chuyên môn nhân viên.

### Phase 7.2

EmployeeCertificates — Chứng chỉ nhân viên.

### Phase 7.3

EmployeeBankAccounts — Tài khoản ngân hàng nhân viên.

### Phase 7.4

EmployeeDocumentRequests — Yêu cầu giấy tờ nhân viên.

### Phase 7.5

Hoàn thiện các danh mục, lookup và dependencies bắt buộc.

### Phase 7.6

Kiểm thử hồi quy và nghiệm thu.

Tên module trên là phạm vi nhận diện từ các Phase phân tích trước.

Phải kiểm tra Controller, Table, Entity và schema thực tế trước khi triển khai.

Nếu một module chỉ có Table hoặc dữ liệu tham chiếu nhưng chưa có nghiệp vụ quản lý, không tự tạo workflow mới.

Không triển khai module chưa có căn cứ nghiệp vụ.

## 6. Source Analysis

Đối với từng module, đọc đầy đủ source HRM V1 liên quan:

- Controller.
- Table.
- Entity.
- Policy.
- Service.
- Templates.
- Form Elements.
- JavaScript.
- Routes.
- Menu.
- Permission.
- OptionService.
- Database schema.
- Các thành phần trong Employee Profile đang sử dụng module.

Xác định:

- Mục đích nghiệp vụ.
- Các fields.
- Các columns.
- Các bộ lọc.
- Form controls.
- Required fields.
- Default values.
- Validation.
- Unique rules.
- Trạng thái.
- Các bước chuyển trạng thái.
- Quan hệ với Employees.
- Quan hệ danh mục.
- Audit fields.
- Soft delete.
- Reference checks.
- Transaction.
- Upload hoặc quản lý file đính kèm nếu có.

Mỗi quy tắc nghiệp vụ quan trọng cần có source reference.

Không suy đoán nghiệp vụ từ tên bảng.

## 7. Database Compatibility

Sử dụng lại toàn bộ database hrm hiện tại.

Không tạo lại database.

Không tạo lại bảng.

Không import schema hoặc dữ liệu.

Không thay đổi:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Default values.
- Nullable.
- Indexes.
- Unique indexes.
- Audit fields.
- Soft-delete semantics.
- Business enums.
- ID nhân viên.
- Quan hệ dữ liệu.

Điều chỉnh code HRM V2 theo schema thực tế.

Kiểm tra từng bảng có sử dụng audit actor dạng chuỗi hay ID.

Kiểm tra is_deleted = NULL có được xem là còn hiệu lực hay không.

Không áp dụng máy móc quy tắc của Ethnics cho tất cả module.

Nếu cần thay đổi schema, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 8. Independent Module Architecture

Mỗi nghiệp vụ phải có màn hình quản lý độc lập.

Các thành phần tương ứng:

- Controller riêng.
- Table riêng.
- Entity riêng.
- Policy riêng.
- Template riêng.
- Shared Form Element.
- JavaScript riêng.
- Menu riêng.
- Permission riêng.
- Requirements.
- Tests.

Không gộp nhiều module vào một Controller.

Không gộp nhiều module độc lập vào cùng một màn hình bằng Tab.

Không xây dựng Generic CRUD Engine mới.

Không tạo BaseCrudController mới.

Không tạo Shared Core Plugin.

Không nhân bản các Common hiện có.

## 9. UI Standards — Bắt buộc áp dụng feedback Phase 6.10

Tất cả màn hình triển khai mới phải tuân thủ:

### Action Column

- Cột Thao tác đặt đầu jqxGrid.
- Sử dụng Action Renderer hiện tại.
- Ưu tiên pinned column nếu phù hợp.
- Kiểm tra permission của từng thao tác.

### Filter Layout

- Bố trí filter ngang như Ethnics.
- Desktop rộng ưu tiên 3–4 controls trên một hàng.
- Responsive theo Bootstrap hoặc Common layout hiện tại.
- Controls width 100% trong column tương ứng.
- Không bố trí toàn bộ filter thành một cột dọc.
- Không để khoảng trắng lớn không cần thiết.

### DateTime

- Sử dụng JqxCommon.initDate theo implementation thực tế.
- Phân biệt DATE và DATETIME.
- Hiển thị dd/MM/yyyy đối với field ngày.
- Bảo toàn phần giờ nếu nghiệp vụ yêu cầu.
- Không tự gán ngày hiện tại cho field nullable.
- Binding và reset đúng giá trị.

### Dropdown

- Sử dụng JqxCommon và OptionService.
- Không hiển thị -1, null, undefined.
- Placeholder tiếng Việt.
- Không sử dụng textbox nhập ID nếu đã có danh mục.
- Bảo toàn data-field binding.
- Không tạo hidden input dư thừa.

### Organization Tree

- Sử dụng OrgStructureTree đã hoàn thiện tại Phase 6.10.
- Phân biệt Single và Multiple Selection.
- Filter multiple phải hỗ trợ Check All và cascading checkbox theo quy chuẩn đã xác minh.
- Không tạo thêm Tree Dropdown riêng.

Cập nhật các quy tắc trên vào tài liệu hrm-ui-standard.md và AGENTS.md nếu chưa được ghi nhận đầy đủ.

Không tạo Common mới trùng chức năng.

## 10. Employee Lookup

Đây là dependency dùng chung quan trọng của Phase 7 và các Phase tiếp theo.

Kiểm tra Employee Lookup, OptionService và các API hiện tại.

Nếu đã có control chọn nhân viên thì tái sử dụng.

Nếu chưa có, chỉ bổ sung một cơ chế lookup dùng chung phù hợp với kiến trúc Starter.

Yêu cầu:

- Tìm kiếm theo mã nhân viên.
- Tìm kiếm theo họ tên.
- Hiển thị mã và tên nhân viên.
- Có thể hiển thị đơn vị nếu cần.
- Binding bằng employee_id.
- Hỗ trợ nhân viên lịch sử theo nghiệp vụ.
- Hỗ trợ binding khi Edit.
- Kiểm tra nhân viên tồn tại phía server.
- Không tải toàn bộ thông tin nhạy cảm của Employees.
- Kiểm tra permission và data scope.
- Không tự tạo nhiều API lookup trùng lặp.

Đối với dữ liệu lớn, cân nhắc remote search theo pattern hiện có.

Không tự xây dựng framework chọn nhân viên mới.

## 11. Phase 7.1 — EmployeeQualifications

Phân tích nghiệp vụ trình độ chuyên môn của HRM V1.

Xác định chính xác các fields liên quan:

- Employee.
- Loại hoặc trình độ chuyên môn.
- Chuyên ngành.
- Cơ sở đào tạo.
- Thời gian đào tạo.
- Ngày tốt nghiệp.
- Xếp loại.
- Các field khác trong schema thực tế.

Danh sách trên chỉ là các nội dung cần xác minh, không mặc định phải có toàn bộ.

Kiểm tra quan hệ với:

- Employees.
- Educations.
- Graduations.
- Các danh mục chuyên môn thực tế.

Phân biệt:

- Trình độ học vấn chung lưu trong Employees.
- Các bản ghi trình độ chuyên môn thuộc EmployeeQualifications.

Không ghi đè thông tin Employees khi chỉnh sửa trình độ chuyên môn, trừ khi HRM V1 có nghiệp vụ đồng bộ đã xác minh.

Xây dựng màn hình danh sách độc lập.

Thêm và chỉnh sửa bằng Modal Popup nếu phù hợp.

Sử dụng Common CRUD theo Ethnics, kết hợp Employee Lookup.

Bảo toàn toàn bộ business rules của HRM V1.

## 12. Phase 7.2 — EmployeeCertificates

Phân tích nghiệp vụ quản lý chứng chỉ nhân viên.

Xác định các fields thực tế liên quan đến:

- Employee.
- Loại chứng chỉ.
- Tên chứng chỉ.
- Số chứng chỉ.
- Cơ quan cấp.
- Ngày cấp.
- Ngày hết hạn.
- Phạm vi chuyên môn nếu có.
- File đính kèm nếu có.
- Trạng thái.

Đặc biệt lưu ý đây là phần mềm quản lý nhân sự bệnh viện.

Các chứng chỉ chuyên môn hoặc giấy phép hành nghề có thể có ý nghĩa nghiệp vụ riêng.

Chỉ bảo toàn những quy tắc đã tồn tại hoặc đã được người dùng xác nhận.

Không tự tạo quy định pháp lý, thời hạn hành nghề hoặc công thức tính ngày hết hạn.

Kiểm tra:

- Chứng chỉ không có ngày hết hạn.
- Ngày cấp và ngày hết hạn.
- Chứng chỉ đã hết hạn.
- Trùng số chứng chỉ theo business rules thực tế.
- Nhân viên nghỉ việc.
- Chứng chỉ lịch sử.

Nếu HRM V1 có nghiệp vụ cảnh báo hết hạn, bảo toàn nghiệp vụ đó.

Nếu chưa có, ghi nhận là enhancement tương lai, không tự mở rộng phạm vi.

Không tự tạo Scheduler cảnh báo chứng chỉ.

Xây dựng màn hình quản lý độc lập.

Thêm và chỉnh sửa bằng Modal Popup nếu phù hợp.

## 13. Phase 7.3 — EmployeeBankAccounts

Phân tích nghiệp vụ tài khoản ngân hàng nhân viên.

Xác định các fields thực tế:

- Employee.
- Bank.
- Bank branch.
- Account number.
- Account holder.
- Trạng thái.
- Tài khoản mặc định nếu có.
- Các field liên quan đến nhận lương.

Kiểm tra quan hệ với module Payroll trong tương lai.

Bảo toàn số tài khoản dưới dạng dữ liệu phù hợp với schema hiện tại.

Không chuyển số tài khoản sang kiểu numeric khiến mất số 0 ở đầu.

Kiểm tra:

- Một nhân viên có thể có nhiều tài khoản hay không.
- Quy tắc trùng tài khoản.
- Quy tắc tài khoản mặc định.
- Tài khoản ngừng sử dụng.
- Quy tắc thay đổi tài khoản nhận lương.
- Audit.
- Soft delete.

Không tự đặt tài khoản đầu tiên làm tài khoản nhận lương mặc định nếu nghiệp vụ chưa quy định.

Không tự đồng bộ hoặc ghi đè các fields tài khoản trong Employees khi chưa xác minh.

### Data Security

Tài khoản ngân hàng là dữ liệu nhạy cảm.

Yêu cầu:

- Kiểm tra quyền truy cập phía server.
- Chỉ trả các fields cần thiết.
- Không đưa số tài khoản thật vào logs hoặc test fixtures.
- Không đưa dữ liệu ngân hàng thật vào documentation.
- Cân nhắc masking trên danh sách nếu phù hợp nghiệp vụ và quyền hiện tại.
- Không cung cấp API xuất toàn bộ tài khoản ngân hàng ngoài phạm vi được phép.

Xây dựng màn hình quản lý độc lập.

Thêm và chỉnh sửa bằng Modal Popup.

## 14. Phase 7.4 — EmployeeDocumentRequests

Đọc đầy đủ nghiệp vụ thực tế EmployeeDocumentRequests.

Không suy đoán chức năng từ tên module.

Xác định module đang quản lý:

- Yêu cầu cấp giấy tờ.
- Yêu cầu bổ sung hồ sơ.
- Hồ sơ nhân viên cần nộp.
- Hoặc nghiệp vụ khác được thể hiện trong HRM V1.

Phân tích chính xác:

- Đối tượng yêu cầu.
- Loại giấy tờ.
- Ngày yêu cầu.
- Nội dung yêu cầu.
- Người tạo.
- Người xử lý.
- Người duyệt.
- Trạng thái.
- Ngày hoàn thành.
- Ghi chú.
- File đính kèm nếu có.
- Các action nghiệp vụ.

Chỉ triển khai các fields và quy trình thực tế đã xác minh.

Nếu có workflow trạng thái:

- Bảo toàn enum hiện tại.
- Bảo toàn điều kiện chuyển trạng thái.
- Kiểm tra quyền thực hiện từng action.
- Kiểm tra trạng thái hiện tại phía server.
- Không cho client tự thay đổi trạng thái ngoài luồng.
- Sử dụng transaction nếu cần cập nhật nhiều bảng.

Không tự tạo workflow duyệt mới.

Không mặc định tất cả trạng thái đều có thể Edit hoặc Delete.

Xây dựng màn hình độc lập.

Sử dụng Modal Popup nếu form đơn giản.

Sử dụng Full-page nếu nghiệp vụ phức tạp hoặc có nhiều dữ liệu chi tiết.

Giải thích lựa chọn UI trong báo cáo cuối Phase.

## 15. File Upload và Attachment

Chỉ triển khai nếu HRM V1 đã có nghiệp vụ lưu file hoặc người dùng đã xác nhận.

Kiểm tra:

- Cấu trúc thư mục.
- Đường dẫn file.
- File metadata.
- Database field lưu file.
- Upload.
- Download.
- Preview.
- Replace.
- Delete.
- Quyền truy cập.

Bảo toàn khả năng đọc file đã lưu từ HRM V1.

Không tự di chuyển hoặc xóa các file hiện tại.

Không sử dụng tên file do client cung cấp trực tiếp làm đường dẫn lưu.

Kiểm tra:

- MIME type.
- File extension.
- File size.
- Path traversal.
- File name collision.
- File permissions.
- Quyền tải xuống.

Không cho phép thực thi file upload.

Không công khai các tài liệu cá nhân qua URL không được kiểm tra quyền.

Nếu cần thay đổi storage architecture, lập đề xuất riêng.

Không tự chuyển đổi file storage trong Phase này.

## 16. Employee Profile Integration

Review các tab hiện tại của Employees.

Xác định những thông tin liên quan đến:

- Trình độ chuyên môn.
- Chứng chỉ.
- Giấy tờ.
- Tài khoản ngân hàng.
- Quá trình công tác.

Bảo toàn các fields thuộc hồ sơ Employees.

Không tạo hai nguồn dữ liệu khác nhau cho cùng một thông tin nghiệp vụ.

Không tự đồng bộ giữa Employees và các bảng con nếu HRM V1 không có quy tắc tương ứng.

Có thể bổ sung:

- Thông tin tóm tắt.
- Số lượng hồ sơ nếu có nhu cầu thực tế.
- Liên kết nhanh đến màn hình quản lý độc lập.
- Link truyền employee_id làm filter.

Không nhúng toàn bộ các màn hình CRUD độc lập vào Employee Profile.

Không làm thay đổi layout Employees đã nghiệm thu ở Phase 6.10 nếu không cần thiết.

Không làm lại WorkHistories.

## 17. Controller, Table, Entity và Service

Sử dụng pattern đã nghiệm thu:

- Ethnics cho Standard CRUD.
- OrgStructures cho Tree controls.
- Employees cho nghiệp vụ liên kết nhân viên và Full-page Form.

Tái sử dụng AppController helpers.

Bảo toàn:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Request filtering.
- Entity accessibility.
- Validation.
- Duplicate handling.
- Audit.
- Soft delete.
- JSON Response Contract.
- Error handling.

Không tin tưởng employee_id, audit fields hoặc trạng thái do client gửi.

Kiểm tra ownership và data scope của bản ghi khi View, Edit hoặc Delete.

Không cho phép thay đổi một bản ghi của nhân viên khác trái quyền.

Chỉ tạo Service riêng khi có nghiệp vụ cần tách hoặc tái sử dụng.

Không nhân bản nghiệp vụ giữa Controller và Service.

## 18. Transaction và Data Integrity

Đối với các thao tác liên quan nhiều bảng:

- Sử dụng manual transaction theo coding conventions hiện tại.
- Kiểm tra kết quả từng thao tác.
- Rollback nếu bất kỳ bước nào thất bại.
- Không để dữ liệu cha con bị cập nhật một phần.
- Bảo toàn dữ liệu lịch sử.
- Kiểm tra double submit.
- Kiểm tra concurrency nếu nghiệp vụ yêu cầu.

Không tự xóa dữ liệu dây chuyền.

Không tự tạo dữ liệu nhân viên hoặc tài khoản hệ thống.

Không tự thay đổi kết quả chấm công hoặc tiền lương.

## 19. Phase 7.5 — Additional Dependencies

Kiểm tra các danh mục hoặc bảng tham chiếu cần thiết:

- Danh mục trình độ chuyên môn.
- Danh mục chuyên ngành.
- Danh mục loại chứng chỉ.
- Danh mục loại giấy tờ.
- Danh mục ngân hàng.
- Các danh mục khác được xác minh từ source.

Đối với từng dependency, phân loại:

- EXISTING.
- LOOKUP_REQUIRED.
- STANDARD_CRUD_REQUIRED.
- FUTURE_MODULE.
- NEEDS_BUSINESS_CONFIRMATION.

Chỉ bổ sung màn hình danh mục nếu có nhu cầu quản lý thực tế.

Mỗi danh mục có màn hình riêng.

Thêm và sửa bằng Modal Popup.

Không tạo CRUD cho tất cả bảng tham chiếu một cách máy móc.

Không tạo bảng mới nếu chưa được phê duyệt.

Hoàn thiện OptionService theo dependencies thực tế.

## 20. Permission

Đối chiếu toàn bộ permission codes của HRM V1 và HRM V2.

Mỗi module quản lý độc lập phải có permission riêng.

Các nhóm quyền dự kiến:

- view.
- create.
- edit.
- delete.

Nếu module có action nghiệp vụ riêng như approve, reject, complete hoặc download thì xác minh permission thực tế trước khi triển khai.

Không tự tạo mã quyền nghiệp vụ chưa được xác nhận.

Bảo toàn permission IDs và permission semantics hiện tại.

Không tự cấp quyền cho Role hoặc User.

Nếu thiếu permission, chuẩn bị SQL patch riêng cho Phase 7.

Patch phải:

- Chỉ bổ sung mã còn thiếu.
- Không tạo trùng.
- Không thay đổi IDs hiện tại.
- Không tự gán quyền.
- Có thể chạy lặp an toàn.

Không tự thực thi SQL patch.

## 21. Menu và Routing

Tổ chức menu theo tài liệu hrm-menu-structure.md.

Nhóm nghiệp vụ dự kiến:

Quản lý nhân sự

- Danh sách nhân viên.
- Trình độ chuyên môn.
- Chứng chỉ nhân viên.
- Tài khoản ngân hàng.
- Yêu cầu giấy tờ.

Mỗi module có menu item riêng nếu đã xác minh là chức năng quản lý độc lập.

Không tạo menu cho lookup-only modules.

Không tạo menu dẫn đến Controller chưa hoàn thành.

Không thay đổi các menu Phase trước nếu không cần thiết.

## 22. Checkpoint Implementation

Chia Phase 7 thành các checkpoint.

### Checkpoint 1 — Scope and Dependencies

- Review Phase 6.10.
- Đọc source HRM V1.
- Xác minh các module và schema.
- Hoàn thiện Employee Lookup nếu cần.
- Cập nhật tiến độ.

### Checkpoint 2 — EmployeeQualifications

- Backend.
- UI.
- Modal.
- Permission.
- Tests.
- Documentation.

### Checkpoint 3 — EmployeeCertificates

- Backend.
- UI.
- Modal.
- Date controls.
- Attachment nếu đã xác minh.
- Tests.
- Documentation.

### Checkpoint 4 — EmployeeBankAccounts

- Backend.
- UI.
- Modal.
- Data security.
- Tests.
- Documentation.

### Checkpoint 5 — EmployeeDocumentRequests

- Backend.
- Workflow thực tế.
- UI.
- Permission.
- Tests.
- Documentation.

### Checkpoint 6 — Additional Dependencies and Integration

- Hoàn thiện lookup.
- Các danh mục bắt buộc.
- Liên kết từ Employee Profile nếu phù hợp.
- Kiểm tra các module dùng chung.

### Checkpoint 7 — Final Acceptance Review

- Kiểm thử hồi quy.
- Review UI.
- Review security.
- Hoàn thiện tài liệu.
- Chuẩn bị Phase 8.

Cập nhật migration-progress.md ngay sau từng checkpoint.

Nếu bị gián đoạn bởi Usage Limit hoặc context limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại các phần đã hoàn thành.

Không tự commit hoặc push.

## 23. Testing

Kiểm tra từng module:

- PHP syntax.
- JavaScript syntax.
- Controller.
- Table.
- Entity.
- Policy.
- Routes.
- API Response.
- Validation.
- Audit.
- Soft delete.
- Reference checks.
- Employee Lookup.
- Date controls.
- Modal lifecycle.
- Permission.
- Transaction nếu có.

Bổ sung test cases đặc thù:

### Employee relationship

- Employee hợp lệ.
- Employee không tồn tại.
- Employee đã xóa.
- Employee nghỉ việc theo nghiệp vụ.
- Truy cập hồ sơ ngoài phạm vi quyền.

### Qualifications và Certificates

- Các fields bắt buộc.
- Ngày hợp lệ.
- Ngày nullable.
- Ngày hết hạn.
- Trùng dữ liệu theo business rules.
- Dữ liệu lịch sử.

### Bank Accounts

- Số tài khoản có số 0 ở đầu.
- Dữ liệu trùng theo nghiệp vụ.
- Tài khoản mặc định nếu có.
- Người dùng không có quyền.
- Không làm lộ dữ liệu nhạy cảm.

### Document Requests

- Trạng thái hợp lệ.
- Chuyển trạng thái hợp lệ.
- Chuyển trạng thái không hợp lệ.
- Quyền xử lý.
- Transaction rollback nếu có.

### Frontend

- Action Column nằm đầu Grid.
- Filter bố trí ngang.
- Dropdown hiển thị đúng.
- JqxCommon.initDate.
- Date null.
- Employee Lookup.
- Single/Multiple Organization Tree.
- Modal Add.
- Modal Edit.
- Lỗi lưu không đóng Popup.
- Refresh Grid sau khi lưu.

Chạy lại toàn bộ PHPUnit ngoại tuyến.

Kiểm tra hồi quy:

- System Core.
- Ethnics.
- Toàn bộ Master Data.
- OrgStructures.
- OptionService.
- Employees.
- WorkHistories nếu đã triển khai.
- Các Common bị ảnh hưởng.

Không chạy test ghi dữ liệu trên database hrm.

Các integration tests có ghi dữ liệu chỉ chạy trên datasource test độc lập đã xác minh.

Không sử dụng dữ liệu nhân viên thật làm fixtures.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

## 24. Documentation

Tạo hoặc cập nhật Functional Specification cho từng module được triển khai thực tế.

Dự kiến:

- docs/requirements/employee-qualifications.md.
- docs/requirements/employee-certificates.md.
- docs/requirements/employee-bank-accounts.md.
- docs/requirements/employee-document-requests.md.

Tạo hoặc cập nhật:

- docs/business/employee-documents.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-business-crud-reference.md.
- docs/migration/phase-07-employee-documents-review.md.
- docs/migration/phase-08-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.

Nếu chưa có backlog chung, tạo:

docs/migration/technical-backlog.md.

Ghi nhận các vấn đề chưa hoàn thiện từ Phase 6.10 và Phase 7, phân loại mức độ ảnh hưởng và thời điểm xử lý.

Không tạo tài liệu trùng lặp.

## 25. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không tạo database runtime mới.
- Không thay đổi schema database hrm.
- Không import lại dữ liệu.
- Không tự sửa hồ sơ nhân viên thật.
- Không tự sửa thông tin ngân hàng thật.
- Không tự thay đổi lịch sử công tác.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự tạo workflow nghiệp vụ mới.
- Không tạo Common trùng lặp.
- Không tạo Shared Core Plugin.
- Không nâng cấp dependencies.
- Không tự chạy Scheduler.
- Không tự chạy đồng bộ chấm công.
- Không thay đổi thuật toán tính công.
- Không triển khai Contracts.
- Không triển khai Rewards hoặc Disciplines.
- Không triển khai Payroll.
- Không tự commit hoặc push.

## 26. Báo cáo cuối Phase

Báo cáo từng module:

- Module.
- Database table.
- URL.
- UI pattern.
- Business rules.
- Permission status.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

1. Phạm vi thực tế đã triển khai.
2. Các module không cần triển khai và lý do.
3. Employee Lookup.
4. Các dependencies đã bổ sung.
5. Các nghiệp vụ đặc thù đã bảo toàn.
6. Các workflow đã xác minh.
7. Các vấn đề bảo mật đã xử lý.
8. Các Common được tái sử dụng.
9. Danh sách file mới.
10. Danh sách file chỉnh sửa.
11. Các permission còn thiếu.
12. SQL patch nếu cần.
13. Kết quả PHPUnit cuối cùng.
14. Các kiểm thử chưa thực hiện.
15. Các vấn đề cần phê duyệt.
16. Các backlog còn tồn tại.
17. Hướng dẫn người dùng nghiệm thu giao diện.
18. Điều kiện bắt đầu Phase 8 — Contract Management.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu hoàn thành code nhưng chưa kiểm thử runtime đầy đủ.

Chỉ đánh dấu COMPLETED đối với nội dung đã nghiệm thu.

Dừng lại sau Phase 7.

Không tự chuyển sang Phase 8.

# Phase 7.7 — Employee Rewards & Disciplines Management

## 1. Bối cảnh

Tiếp tục phát triển HRM V2 sau Phase 7 — Employee Documents & Professional Records.

Bổ sung hai module:

- Rewards — Quản lý khen thưởng nhân viên.
- Disciplines — Quản lý kỷ luật nhân viên.

Hai module có cấu trúc Business CRUD tương tự các module đã triển khai trong Phase 7.

Điều chỉnh kế hoạch: chuyển Rewards và Disciplines từ Phase 9 sang Phase 7.7 để hoàn thiện nhóm nghiệp vụ quản lý nhân sự trước Phase 8 — Contract Management.

Không triển khai lại hai module này ở Phase 9.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime: hrm.

Schema tham chiếu: data/reference/hrm.sql.

Chỉ chỉnh sửa source HRM V2.

Không thay đổi database schema.

Không import lại dữ liệu.

## 3. Tài liệu và source tham chiếu

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md nếu đã có.
- docs/migration/phase-07-employee-documents-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.

Đọc các module HRM V2:

- Ethnics.
- Employees.
- EmployeeQualifications.
- EmployeeCertificates.
- EmployeeBankAccounts.
- RewardTypes.
- DisciplineTypes.
- FaultTypes.
- OptionService.
- Employee Lookup.
- OrgStructureTree.
- JqxCommon.

Đối chiếu tên và đường dẫn thực tế.

Sử dụng các module Business CRUD đã hoàn thành trong Phase 7 làm reference chính.

Không thực hiện lại toàn bộ phân tích kiến trúc.

## 4. Phân tích nghiệp vụ HRM V1

Đọc toàn bộ source liên quan đến Rewards và Disciplines:

- Controllers.
- Tables.
- Entities.
- Policies.
- Services.
- Templates.
- Form Elements.
- JavaScript.
- Routes.
- Menu.
- Permissions.
- OptionService.
- DDL thực tế.

Xác định chính xác:

- Fields.
- Required fields.
- Default values.
- Grid columns.
- Search filters.
- Validation.
- Associations.
- Business enums.
- Audit fields.
- Soft-delete semantics.
- Duplicate rules.
- Reference checks.
- Workflow nếu có.

Bảo toàn toàn bộ nghiệp vụ đang hoạt động trong HRM V1.

Không tự suy đoán field hoặc workflow chưa được xác minh.

## 5. Module Rewards

Xây dựng màn hình Quản lý khen thưởng nhân viên độc lập.

Tạo hoặc hoàn thiện:

- RewardsController.
- RewardsTable.
- Reward Entity.
- RewardsTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu.
- Permission.
- Tests.

Sử dụng lại bảng rewards hiện tại sau khi xác minh tên bảng thực tế.

Kiểm tra các quan hệ:

- Employees.
- RewardTypes.
- Các bảng được tham chiếu khác.

Phân tích các thông tin nghiệp vụ thực tế:

- Nhân viên được khen thưởng.
- Loại khen thưởng.
- Hình thức khen thưởng.
- Nội dung hoặc lý do.
- Số quyết định.
- Ngày quyết định.
- Ngày hiệu lực.
- Số tiền thưởng nếu có.
- Người ra quyết định nếu có.
- Ghi chú.
- Trạng thái nếu có.

Danh sách trên chỉ dùng để đối chiếu, không tự thêm field chưa tồn tại.

Thực hiện đầy đủ nghiệp vụ thêm, sửa, xóa và tìm kiếm theo HRM V1.

Sử dụng Modal Popup cho Add và Edit.

Kiểm tra các field thưởng có được sử dụng bởi nghiệp vụ tiền lương hay không.

Bảo toàn precision, scale và đơn vị tiền tệ hiện tại.

Không tự tạo công thức tính thưởng.

Không tự cộng tiền thưởng vào bảng lương.

## 6. Module Disciplines

Xây dựng màn hình Quản lý kỷ luật nhân viên độc lập.

Tạo hoặc hoàn thiện:

- DisciplinesController.
- DisciplinesTable.
- Discipline Entity.
- DisciplinesTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu.
- Permission.
- Tests.

Sử dụng lại bảng disciplines hiện tại sau khi xác minh tên bảng thực tế.

Kiểm tra các quan hệ:

- Employees.
- DisciplineTypes.
- FaultTypes.
- Các bảng được tham chiếu khác.

Phân tích các thông tin nghiệp vụ thực tế:

- Nhân viên vi phạm.
- Loại vi phạm.
- Loại kỷ luật.
- Nội dung vi phạm.
- Ngày vi phạm.
- Số quyết định.
- Ngày quyết định.
- Ngày hiệu lực.
- Thời hạn kỷ luật nếu có.
- Số tiền hoặc tỷ lệ liên quan nếu schema có.
- Người ra quyết định nếu có.
- Ghi chú.
- Trạng thái.

Không tự bổ sung field ngoài schema.

Bảo toàn các quy tắc nghiệp vụ HRM V1.

Nếu có quan hệ phụ thuộc giữa FaultTypes và DisciplineTypes, phải sử dụng đúng logic hiện tại.

Không tự thiết lập mức xử lý kỷ luật.

Không tự tạo nghiệp vụ khấu trừ lương.

Không tự khóa tài khoản hoặc thay đổi trạng thái nhân viên khi tạo bản ghi kỷ luật.

Thêm và chỉnh sửa bằng Modal Popup.

## 7. UI Standards

Áp dụng đầy đủ quy chuẩn từ Phase 6.10 và Phase 7.

### Màn hình danh sách

- Mỗi module là một màn hình độc lập.
- Sử dụng jqxGrid.
- Cột Thao tác đặt đầu Grid.
- Sử dụng Common Action Renderer.
- Ưu tiên pinned column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Desktop ưu tiên 3–4 controls trên một hàng.
- Responsive theo Common layout.
- Không bố trí filter thành một cột dọc.
- Giữ toàn bộ các cột và filter nghiệp vụ đã xác minh.
- Phân trang theo pattern Business CRUD hiện tại.

### Modal Popup

- Sử dụng cùng pattern với các module Phase 7.
- Dùng chung Form Element cho Add và Edit.
- Reset form khi thêm mới.
- Binding dữ liệu khi chỉnh sửa.
- Clear validation errors.
- Chặn double submit.
- Loading button.
- Lưu thành công thì đóng Popup và refresh Grid.
- Lưu thất bại thì giữ Popup và dữ liệu.

### Controls

- Date và DateTime sử dụng JqxCommon.initDate theo cấu hình phù hợp.
- Dropdown sử dụng JqxCommon và OptionService.
- Chọn nhân viên sử dụng Employee Lookup hiện tại.
- Filter đơn vị sử dụng OrgStructureTree nếu nghiệp vụ yêu cầu.
- Placeholder tiếng Việt.
- Không hiển thị -1, undefined hoặc null.
- Không tự gán ngày hiện tại cho field nullable.
- Không tạo hidden input dư thừa.
- Bảo toàn data-field binding.

Không tạo Common mới nếu Phase 7 đã có implementation phù hợp.

## 8. Employee Lookup và OptionService

Tái sử dụng Employee Lookup đã triển khai trong Phase 7.

Không tạo một API tìm nhân viên riêng cho Rewards hoặc Disciplines.

Tái sử dụng các options:

- Employees.
- RewardTypes.
- DisciplineTypes.
- FaultTypes.
- OrgStructures.

Kiểm tra các methods hiện có trước khi bổ sung.

Bảo toàn ID, code, tên, sorting và soft-delete semantics.

Kiểm tra quyền truy cập và data scope.

Đối với bản ghi lịch sử của nhân viên nghỉ việc, phải bảo toàn khả năng hiển thị và binding dữ liệu theo nghiệp vụ thực tế.

Không làm mất giá trị danh mục lịch sử khi chỉnh sửa.

## 9. Database và Audit

Sử dụng trực tiếp database hrm.

Kiểm tra schema từng bảng:

- Primary key.
- Data types.
- Nullable.
- Default values.
- Indexes.
- Audit fields.
- Soft delete.
- Associations.

Bảo toàn audit actor dạng chuỗi hoặc ID theo schema thực tế.

Kiểm tra is_deleted = NULL nếu được xem là bản ghi còn hiệu lực.

Không tự bổ sung unique constraints.

Không tự thay đổi kiểu dữ liệu của field tiền.

Không thay đổi ID nhân viên hoặc ID danh mục.

Không cho client tự cập nhật audit fields.

Giữ nguyên created information khi chỉnh sửa.

Sử dụng manual transaction nếu thao tác liên quan nhiều bảng.

Không tạo lại bảng hoặc import schema.

## 10. Permissions

Đối chiếu permission codes hiện tại.

Dự kiến:

### Rewards

- rewards.view
- rewards.create
- rewards.edit
- rewards.delete

### Disciplines

- disciplines.view
- disciplines.create
- disciplines.edit
- disciplines.delete

Xác minh chính xác permission prefix thực tế trước khi sử dụng.

Nếu mã quyền đã tồn tại, tái sử dụng.

Không tạo trùng permission.

Không đổi ID permission.

Không tự cấp quyền cho User hoặc Role.

Nếu thiếu mã quyền, chuẩn bị SQL patch riêng theo quy chuẩn hiện tại.

Không tự thực thi SQL patch.

Kiểm tra quyền cả UI, Controller, Policy và API.

Không cho phép truy cập bản ghi nhân viên ngoài phạm vi dữ liệu được phép.

## 11. Employee Profile Integration

Rewards và Disciplines là hai màn hình nghiệp vụ độc lập.

Không nhúng toàn bộ màn hình quản lý vào Employee Profile.

Nếu HRM V1 có hiển thị lịch sử khen thưởng hoặc kỷ luật trong hồ sơ nhân viên:

- Bảo toàn khả năng xem thông tin tương ứng.
- Có thể sử dụng thông tin tóm tắt hoặc liên kết nhanh.
- Truyền employee_id để lọc tại màn hình độc lập.
- Kiểm tra permission khi truy cập.

Không tạo nguồn dữ liệu trùng lặp.

Không làm lại Employees hoặc WorkHistories.

## 12. Payroll Dependencies

Phân tích các field Rewards và Disciplines có thể được nghiệp vụ Payroll sử dụng trong tương lai.

Ghi nhận:

- Giá trị thưởng.
- Giá trị hoặc tỷ lệ liên quan đến kỷ luật nếu có.
- Ngày hiệu lực.
- Kỳ áp dụng.
- Trạng thái nghiệp vụ.
- Quan hệ với nhân viên.
- Các điều kiện đã xác minh từ source V1.

Chỉ ghi nhận dependency.

Không triển khai công thức tính lương.

Không tự áp dụng thưởng hoặc khấu trừ vào lương.

Không thay đổi thuật toán chấm công.

## 13. Menu và Routing

Bổ sung menu vào nhóm Quản lý nhân sự:

- Khen thưởng.
- Kỷ luật.

Mỗi module có menu item riêng.

URL dự kiến:

- /rewards
- /disciplines

Tuân thủ routing conventions hiện tại.

Không gộp hai module vào một màn hình nhiều Tab.

Không tạo lại các menu danh mục RewardTypes, DisciplineTypes và FaultTypes.

## 14. Checkpoints

### Checkpoint 1 — Analysis

- Đọc source HRM V1.
- Xác minh schema và nghiệp vụ.
- Kiểm tra dependencies.
- Cập nhật tiến độ.

### Checkpoint 2 — Rewards

- Backend.
- UI.
- Modal Popup.
- Employee Lookup.
- Permissions.
- Tests.

### Checkpoint 3 — Disciplines

- Backend.
- UI.
- Modal Popup.
- Employee Lookup.
- FaultTypes và DisciplineTypes.
- Permissions.
- Tests.

### Checkpoint 4 — Acceptance Review

- Review giao diện.
- Kiểm thử hồi quy.
- Hoàn thiện tài liệu.
- Cập nhật kế hoạch Phase 8 và Phase 9.

Cập nhật migration-progress.md sau từng checkpoint.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại các checkpoint đã hoàn thành.

## 15. Testing

Kiểm tra cả hai module:

- PHP syntax.
- JavaScript syntax.
- Controller.
- Table.
- Entity.
- Policy.
- API Response.
- Validation.
- Audit.
- Soft delete.
- Reference checks.
- Employee relationship.
- Dropdown.
- Date controls.
- Modal lifecycle.
- Permission.
- Transaction nếu có.

Bổ sung test cases:

- Employee ID hợp lệ và không hợp lệ.
- RewardType hợp lệ và không hợp lệ.
- DisciplineType hợp lệ và không hợp lệ.
- FaultType hợp lệ và không hợp lệ.
- Ngày nullable.
- Ngày không hợp lệ.
- Giá trị tiền theo precision thực tế nếu có.
- Binding dữ liệu lịch sử.
- Client giả mạo audit fields.
- Người dùng không có quyền.
- Edit hoặc Delete bản ghi ngoài phạm vi quyền.
- Không làm mất field khi cập nhật.

Chạy lại toàn bộ PHPUnit ngoại tuyến.

Kiểm tra hồi quy System Core, Master Data, OrgStructures, Employees và các module Phase 7.

Không chạy test ghi dữ liệu trên database hrm.

Chỉ chạy integration tests có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không đánh dấu PASS cho những kiểm thử chưa thực hiện.

## 16. Documentation

Tạo hoặc cập nhật:

- docs/requirements/rewards.md.
- docs/requirements/disciplines.md.
- docs/business/employee-rewards-disciplines.md.
- docs/migration/phase-07-07-rewards-disciplines-review.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-08-readiness-review.md.

Ghi nhận quyết định chuyển Rewards và Disciplines từ Phase 9 sang Phase 7.7.

Phase 9 chỉ review hoặc hoàn thiện những nghiệp vụ Employee Records thực sự còn thiếu, không triển khai lại hai module này.

## 17. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không import dữ liệu.
- Không tự tạo bản ghi khen thưởng hoặc kỷ luật thật.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không refactor các module Phase 7 nếu không phát hiện lỗi thực tế.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không phát triển Payroll.
- Không thay đổi thuật toán tính công.
- Không triển khai Contracts.
- Không tự commit hoặc push.

## 18. Báo cáo cuối Phase

Báo cáo:

1. Kết quả triển khai Rewards.
2. Kết quả triển khai Disciplines.
3. Các nghiệp vụ đã xác minh từ HRM V1.
4. Các Common được tái sử dụng.
5. Các API và URL.
6. Các permission còn thiếu.
7. SQL patch nếu cần.
8. Danh sách file tạo mới.
9. Danh sách file chỉnh sửa.
10. Kết quả PHPUnit.
11. Các test chưa thực hiện.
12. Các dependency liên quan đến Payroll.
13. Các vấn đề cần người dùng xác nhận.
14. Hướng dẫn kiểm thử giao diện.
15. Điều kiện bắt đầu Phase 8.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu đã hoàn thành code nhưng chưa nghiệm thu giao diện thực tế.

Dừng lại sau Phase 7.7.

Không tự chuyển sang Phase 8.

# Phase 8 — Contract Management

## 1. Bối cảnh

Đã triển khai Phase 0 đến Phase 7.7:

- Application Foundation.
- Existing Database Integration.
- Master Data Management.
- Organization Management.
- Employee Management.
- Employee Management Refinement.
- Employee Documents & Professional Records.
- Rewards & Disciplines.

Tiếp tục Phase 8 — Contract Management.

Không thực hiện lại các Phase trước.

Các module Rewards và Disciplines đã được chuyển từ Phase 9 sang Phase 7.7 và đã hoàn thành triển khai.

Mục tiêu Phase 8 là chuyển đổi đầy đủ nghiệp vụ quản lý hợp đồng, phụ lục hợp đồng và các cấu hình tiền lương liên quan từ HRM V1 sang HRM V2.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa source HRM V2.

HRM V1 là nguồn tham chiếu nghiệp vụ và database.

Application Starter và các module HRM V2 đã triển khai là nguồn tham chiếu kiến trúc, UI và coding conventions.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/employee-profile-standard.md.
- docs/development/organization-tree-standard.md.
- docs/development/option-service-plan.md.
- docs/business/work-history-management.md.
- docs/migration/phase-06-10-employee-refinement-review.md.
- docs/migration/phase-07-employee-documents-review.md.
- docs/migration/phase-07-07-rewards-disciplines-review.md.
- docs/migration/phase-08-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.

Đọc thêm các tài liệu nghiệp vụ hợp đồng đã được tạo trong Phase 1 nếu tồn tại.

Kiểm tra tên và đường dẫn thực tế.

Không tạo tài liệu trùng lặp.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 7 và Phase 7.7.
- Trạng thái Phase 8 readiness.
- Các dependencies còn thiếu.
- Các vấn đề BLOCKED hoặc NEEDS_APPROVAL.
- Các lỗi tồn đọng trong technical-backlog.md.
- Các Common đã triển khai.
- Employee Lookup.
- OrgStructureTree.
- JqxCommon.
- OptionService.

Không ghi đè các module đã hoạt động đúng.

Không tự refactor toàn bộ System Core.

Không mặc định các kiểm thử trước đó đã PASS nếu không có bằng chứng.

## 5. Phạm vi triển khai

### Phase 8.1 — Contract Analysis

### Phase 8.2 — SalaryRanks

### Phase 8.3 — SalaryRankDetails

### Phase 8.4 — Contract List

### Phase 8.5 — Contract Full-page Form

### Phase 8.6 — AppendixContracts

### Phase 8.7 — Contract Business Rules

### Phase 8.8 — Acceptance Testing

Các module chính cần xác minh:

- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.

Các module đã hoàn thành, ưu tiên tái sử dụng:

- Employees.
- ContractTypes.
- AppContractTypes.
- JobTitles.
- Positions.
- OrgStructures.
- Các danh mục liên quan.

Nếu SalaryRanks hoặc SalaryRankDetails chưa có nghiệp vụ quản lý độc lập trong HRM V1, xác định phạm vi phù hợp dựa trên source thực tế.

Không tự tạo workflow hoặc màn hình ngoài nghiệp vụ đã xác minh.

## 6. HRM V1 Source Analysis

Đọc toàn bộ source liên quan đến hợp đồng:

- ContractsController.
- ContractsTable.
- Contract Entity.
- ContractsTablePolicy.
- ContractInputService nếu tồn tại.
- AppendixContractsController nếu tồn tại.
- AppendixContractsTable.
- AppendixContract Entity.
- AppendixContractsTablePolicy nếu tồn tại.
- SalaryRanksController.
- SalaryRanksTable.
- SalaryRankDetailsController.
- SalaryRankDetailsTable.
- Các Entity và Policy tương ứng.
- OptionService.
- Common API.
- Templates Contracts.
- Form Elements.
- JavaScript hợp đồng.
- JavaScript phụ lục.
- Routes.
- Menu.
- Permissions.
- Các Service liên quan.

Kiểm tra các bảng và file thực tế trước khi triển khai.

Xác định chính xác:

- Quy trình tạo hợp đồng.
- Quy trình chỉnh sửa hợp đồng.
- Quy tắc sinh số hợp đồng.
- Quan hệ nhân viên và hợp đồng.
- Quy tắc ngày ký.
- Quy tắc ngày hiệu lực.
- Quy tắc thời hạn.
- Ngày hết hạn.
- Trạng thái hợp đồng.
- Quy trình tạo phụ lục.
- Quan hệ Master–Detail.
- Quy tắc tiền lương.
- Quy tắc thang bảng lương.
- Quy tắc xóa.
- Audit.
- Transaction.
- Các dependencies.

Mỗi quy tắc nghiệp vụ quan trọng phải có source reference.

Không suy đoán nghiệp vụ từ tên field hoặc tên bảng.

## 7. Database Compatibility

Sử dụng trực tiếp database hrm hiện tại.

Đối chiếu schema của:

- contracts.
- appendix_contracts.
- salary_ranks.
- salary_rank_details.
- contract_types.
- app_contract_types.
- employees.
- Các bảng phụ thuộc thực tế.

Giữ nguyên:

- Tên bảng.
- Tên field.
- Primary key.
- Composite keys nếu có.
- Data types.
- Length.
- Precision và scale.
- Nullable.
- Default values.
- Indexes.
- Audit fields.
- Soft-delete semantics.
- Employee IDs.
- Business enums.
- Quan hệ dữ liệu.

Không tạo lại bảng.

Không import lại dữ liệu.

Không tự bổ sung field.

Không tự đổi VARCHAR thành DECIMAL đối với các field tiền hiện tại.

Nếu phát hiện field tiền sử dụng VARCHAR, phải xác minh cách HRM V1 xử lý và chuẩn hóa dữ liệu trong code trước khi đề xuất thay đổi schema.

Không sử dụng float cho phép tính tiền cần độ chính xác cao.

Nếu thay đổi schema thực sự cần thiết, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 8. Contract Field Mapping

Lập mapping đầy đủ tất cả field của Contracts và AppendixContracts.

Đối với mỗi field, ghi nhận:

- Database column.
- Datatype.
- Nullable.
- Default value.
- Business meaning.
- Field label.
- Form control.
- Required.
- Validation.
- Option source.
- Editable.
- Read-only.
- System-managed.
- Source reference.

Phân loại:

- Thông tin hợp đồng.
- Thông tin nhân viên.
- Thông tin công việc.
- Thông tin tiền lương.
- Thông tin bảo hiểm nếu có.
- Thời hạn và hiệu lực.
- Thông tin phụ lục.
- Audit fields.
- Historical fields.

Không hiển thị toàn bộ columns một cách máy móc.

Không bỏ các field đang được nghiệp vụ HRM V1 sử dụng.

Tạo hoặc cập nhật:

docs/migration/contract-field-mapping.md.

## 9. Phase 8.2 — SalaryRanks

Phân tích nghiệp vụ thang bảng lương hiện tại của HRM V1.

Xác minh:

- Mã thang bảng lương.
- Tên thang bảng lương.
- Nhóm hoặc loại lương.
- Thời gian hiệu lực.
- Trạng thái.
- Quan hệ với SalaryRankDetails.
- Quan hệ với Contracts.
- Các field thực tế khác.

Nếu SalaryRanks là module danh mục độc lập:

- Xây dựng màn hình riêng.
- Sử dụng jqxGrid.
- Cột Thao tác đặt đầu Grid.
- Filter ngang.
- Thêm và chỉnh sửa bằng Modal Popup.
- Tái sử dụng Ethnics và Common CRUD.

Nếu HRM V1 quản lý SalaryRanks theo cấu trúc Master–Detail với SalaryRankDetails, bảo toàn cấu trúc nghiệp vụ phù hợp.

Không tự tạo công thức tính lương mới.

Không tự tạo các bậc lương hoặc giá trị lương giả trên database hrm.

## 10. Phase 8.3 — SalaryRankDetails

Phân tích chi tiết bậc lương.

Xác minh:

- SalaryRank ID.
- Bậc lương.
- Hệ số.
- Mức lương.
- Giá trị tiền.
- Phụ cấp nếu có.
- Ngày hiệu lực nếu có.
- Thứ tự.
- Trạng thái.
- Quan hệ với Contracts.
- Các field thực tế.

Bảo toàn precision và scale.

Kiểm tra quy tắc chọn bậc lương theo thang bảng lương.

Nếu có dropdown phụ thuộc:

- Chọn SalaryRank.
- Load SalaryRankDetails tương ứng.
- Reset bậc lương khi thay đổi thang bảng lương.
- Binding đúng khi Edit.
- Giữ được bậc lương lịch sử nếu bản ghi không còn hiệu lực.

Sử dụng JqxCommon và OptionService.

Không tự áp dụng mức lương của bậc lương vào hợp đồng nếu HRM V1 chưa có quy tắc đó.

Không tự cập nhật hợp đồng hiện tại khi người dùng chỉnh sửa thang bảng lương.

Kiểm tra các điều kiện chặn xóa khi còn hợp đồng hoặc dữ liệu khác tham chiếu.

## 11. Contract Backend Architecture

Tạo hoặc hoàn thiện:

- ContractsController.
- ContractsTable.
- Contract Entity.
- ContractsTablePolicy.
- ContractInputService nếu nghiệp vụ cần.
- Các Service xử lý nghiệp vụ hợp đồng nếu thực sự cần thiết.

Tái sử dụng AppController helpers.

Controller chịu trách nhiệm điều phối request và response.

Table chịu trách nhiệm ORM, validation và application rules.

Entity kiểm soát mass assignment.

Policy kiểm soát authorization.

Service chịu trách nhiệm các nghiệp vụ phức tạp và có thể tái sử dụng.

Không tạo BaseCrudController mới.

Không tạo Generic Business Engine.

Không tạo Shared Core Plugin.

Không viết lại Common Libraries hiện có.

Không tạo nhiều Service chỉ để chia nhỏ code nếu không có lợi ích thực tế.

## 12. ContractsController

Triển khai các action theo conventions HRM V2 và nghiệp vụ đã xác minh.

Bao gồm các chức năng tương ứng:

- Index.
- API danh sách.
- Add.
- Edit.
- API chi tiết nếu cần.
- API lưu.
- Delete.
- Các API nghiệp vụ đặc thù nếu HRM V1 có.

Bảo toàn:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Input filtering.
- Validation error handling.
- Duplicate handling.
- Audit mapping.
- JSON Response Contract.
- Transaction.
- Business error handling.

Không tự tạo response format mới.

Không sao chép toàn bộ Controller HRM V1 nếu Common hiện tại đã đáp ứng.

Không trả toàn bộ dữ liệu nhạy cảm nếu API chỉ cần một số fields.

## 13. ContractsTable và Entity

Khai báo chính xác:

- Table name.
- Primary key.
- Display field.
- Associations.
- Timestamp behavior nếu phù hợp.
- Validation.
- BuildRules.
- Soft-delete conditions.

Kiểm tra các quan hệ thực tế với:

- Employees.
- ContractTypes.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- OrgStructures.
- JobTitles.
- Positions.
- Các bảng liên quan khác.

Không tự tạo association không có căn cứ schema.

Entity phải khai báo accessible fields rõ ràng.

Không cho client tự cập nhật:

- Primary key.
- Audit fields.
- Soft-delete state.
- System-managed fields.
- Các trạng thái chỉ được thay đổi qua business action.

Khi Edit, phải giữ nguyên những fields không được gửi hoặc không được phép chỉnh sửa.

Không ghi đè dữ liệu hợp đồng thành NULL do thiếu field trong request.

## 14. Phase 8.4 — Contract List

Xây dựng màn hình danh sách hợp đồng độc lập.

Tham chiếu trực tiếp:

- Contracts HRM V1.
- Employees HRM V2.
- Các màn hình Business CRUD Phase 7.
- Ethnics.

Yêu cầu giao diện:

- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Pagination.
- Loading State.
- Empty State.
- Permission-based actions.

Cột Thao tác phải đặt đầu Grid.

Ưu tiên pinned column nếu phù hợp.

Sử dụng Common Action Renderer.

Bố trí filter ngang tương tự Ethnics.

Desktop rộng ưu tiên 3–4 controls trên một hàng.

Không bố trí toàn bộ filter thành một cột dọc.

Danh sách filters phải dựa trên HRM V1.

Kiểm tra các filters thực tế như:

- Nhân viên.
- Mã nhân viên.
- Họ tên.
- Đơn vị tổ chức.
- Số hợp đồng.
- Loại hợp đồng.
- Ngày ký.
- Ngày hiệu lực.
- Ngày hết hạn.
- Trạng thái.

Không tự thêm filter nếu nghiệp vụ không yêu cầu.

Không tự tạo thống kê KPI hợp đồng.

Không bổ sung Export Excel nếu chưa có yêu cầu nghiệp vụ hoặc chức năng tương ứng ở V1.

## 15. Employee Lookup và Organization Filter

Tái sử dụng Employee Lookup từ Phase 7.

Không tạo API tìm nhân viên riêng cho Contracts.

Tái sử dụng OrgStructureTree và OrgStructureHierarchyService.

Filter đơn vị tổ chức:

- Sử dụng Multiple Selection nếu nghiệp vụ yêu cầu.
- Check All.
- Cascading checkbox.
- Indeterminate.
- Mở rộng descendants phía server theo semantics hiện tại.
- Kiểm tra data scope.

Form hợp đồng:

- Chỉ chọn một nhân viên nếu mỗi hợp đồng thuộc một nhân viên.
- Chỉ chọn một đơn vị nếu field lưu một ID.
- Binding đúng dữ liệu lịch sử.

Không làm mất khả năng hiển thị hợp đồng của nhân viên nghỉ việc.

Không tự động thay đổi Employee ID khi chỉnh sửa hợp đồng.

## 16. Phase 8.5 — Contract Full-page Form

Hợp đồng sử dụng Full-page Form.

Không sử dụng Modal Popup cho toàn bộ hợp đồng.

Tạo hoặc hoàn thiện:

- Trang danh sách.
- Trang thêm mới.
- Trang chỉnh sửa.
- Shared Contract Form Element.
- Contract Header.
- Các Form Sections.
- JavaScript xử lý hợp đồng.

Tham khảo trực tiếp giao diện Contracts của HRM V1.

Kết hợp Full-page Form Pattern đã triển khai ở Employees V2.

Không sao chép nguyên toàn bộ HTML và CSS của HRM V1.

Giao diện cần:

- Gọn gàng.
- Tận dụng chiều rộng.
- Đồng nhất chiều cao controls.
- Nhóm field theo nghiệp vụ.
- Required indicators.
- Validation messages.
- Nút lưu rõ ràng.
- Nút quay lại.
- Loading state.
- Responsive layout.

Sử dụng chung Form Element giữa Add và Edit.

Không nhân bản toàn bộ HTML.

## 17. Contract Form Structure

Đọc chính xác cấu trúc form HRM V1.

Tổ chức các nhóm thông tin dựa trên nghiệp vụ thực tế.

Có thể bao gồm:

### Thông tin chung

- Nhân viên.
- Số hợp đồng.
- Loại hợp đồng.
- Ngày ký.
- Ngày bắt đầu.
- Ngày kết thúc.
- Thời hạn.
- Trạng thái.

### Thông tin công việc

- Đơn vị.
- Vị trí.
- Chức danh.
- Địa điểm làm việc.
- Các thông tin theo schema.

### Thông tin tiền lương

- Thang bảng lương.
- Bậc lương.
- Mức lương.
- Các khoản phụ cấp.
- Mức lương bảo hiểm nếu có.
- Các trường khác theo schema thực tế.

### Thông tin bổ sung

- Người ký.
- Nội dung.
- Ghi chú.
- File hợp đồng nếu nghiệp vụ đã có.

### Phụ lục hợp đồng

- Danh sách phụ lục.
- Các thao tác nghiệp vụ tương ứng.

Danh sách trên chỉ là định hướng.

Không tự bổ sung field chưa tồn tại.

Không loại bỏ field đang được HRM V1 sử dụng.

## 18. Date và DateTime Controls

Áp dụng toàn bộ feedback Phase 6.10.

Sử dụng JqxCommon.initDate theo implementation thực tế.

Kiểm tra:

- Ngày ký.
- Ngày bắt đầu.
- Ngày kết thúc.
- Ngày hiệu lực.
- Ngày hết hạn.
- Ngày hiệu lực phụ lục.
- Các date filters.

Phân biệt DATE và DATETIME.

Hiển thị dd/MM/yyyy cho field ngày.

Bảo toàn phần thời gian nếu nghiệp vụ sử dụng DATETIME.

Không tự gán ngày hiện tại cho field nullable.

Kiểm tra Add, Edit, Reset, Clear và Serialization.

Không tạo Date helper trùng lặp.

## 19. Numeric và Money Controls

Kiểm tra Common Numeric Input và các Money Format hiện có.

Bảo toàn kiểu dữ liệu của database.

Định dạng tiền trên giao diện có phân cách hàng nghìn.

Ví dụ:

15,000,000

Khi lưu, gửi giá trị số hoặc chuỗi số chuẩn theo API contract và datatype thực tế.

Không gửi chuỗi định dạng tiền có dấu phân cách nếu backend không hỗ trợ.

Không làm mất phần thập phân.

Không chuyển đổi đơn vị tiền tệ.

Không làm tròn tùy tiện.

Phân biệt:

- Mức lương.
- Hệ số.
- Tỷ lệ.
- Phụ cấp.
- Giá trị tiền.

Nếu Common hiện tại đã hỗ trợ, tái sử dụng.

Không tạo Money Library mới cho Contracts.

## 20. Contract Number và Contract Types

Xác minh quy tắc số hợp đồng trong HRM V1.

Kiểm tra:

- Nhập thủ công.
- Tự sinh số nếu có.
- Prefix.
- Số thứ tự.
- Quy tắc chống trùng.
- Phạm vi công ty hoặc năm nếu có.
- Khả năng chỉnh sửa số hợp đồng.

Không tự tạo quy tắc sinh số mới.

Tái sử dụng ContractTypes đã hoàn thành ở Phase 4.3.

Kiểm tra các thuộc tính loại hợp đồng ảnh hưởng đến:

- Thời hạn.
- Ngày kết thúc.
- Giá trị mặc định.
- Trạng thái.
- Các field bắt buộc.

Không hardcode quy tắc thời hạn nếu HRM V1 lấy từ danh mục.

Không tự thiết lập các quy định pháp lý mới trong Phase này.

## 21. Contract Status và Effective Dates

Phân tích toàn bộ trạng thái hợp đồng hiện tại.

Bảo toàn business enum.

Xác định trạng thái đang được:

- Lưu trực tiếp trong database.
- Tính từ ngày hiệu lực.
- Tính từ ngày hết hạn.
- Thay đổi thủ công.
- Xử lý qua business actions.

Không tự tạo workflow duyệt hợp đồng.

Không tự thay đổi trạng thái hợp đồng khi mở trang danh sách.

Không tự chạy Scheduler cập nhật hợp đồng hết hạn.

Không tự kết thúc hợp đồng cũ khi tạo hợp đồng mới nếu chưa xác minh quy tắc HRM V1.

Kiểm tra:

- Hợp đồng chưa có hiệu lực.
- Hợp đồng đang có hiệu lực.
- Hợp đồng hết hạn.
- Hợp đồng không xác định thời hạn nếu nghiệp vụ có.
- Hợp đồng đã kết thúc hoặc hủy nếu có.
- Các trạng thái khác của V1.

Kiểm tra quy tắc ngày bắt đầu và ngày kết thúc.

Không tự cấm hợp đồng trùng khoảng thời gian khi chưa xác định chính xác business rules.

Ghi NEEDS_BUSINESS_CONFIRMATION đối với nghiệp vụ chưa rõ.

## 22. Phase 8.6 — AppendixContracts

Phân tích đầy đủ nghiệp vụ phụ lục hợp đồng.

Xác định:

- Primary key.
- Contract ID.
- Employee relationship nếu có.
- Appendix type.
- Số phụ lục.
- Ngày ký.
- Ngày hiệu lực.
- Nội dung điều chỉnh.
- Thông tin tiền lương nếu có.
- Các field được điều chỉnh.
- Trạng thái.
- Audit fields.
- Soft delete.

Tái sử dụng AppContractTypes đã hoàn thành ở Phase 4.3.

Bảo toàn quan hệ Master–Detail giữa Contracts và AppendixContracts.

Nếu HRM V1 quản lý phụ lục trực tiếp trong chi tiết hợp đồng, giữ pattern này.

Có thể sử dụng Grid riêng trong phần phụ lục của Contract Full-page Form.

Thêm và chỉnh sửa bằng Modal Popup nếu số lượng fields phù hợp.

Nếu form phụ lục thực tế phức tạp, sử dụng Full-page Form và ghi rõ lý do.

Không tạo hai nguồn dữ liệu hoặc hai implementation khác nhau cho cùng nghiệp vụ phụ lục.

Nếu cần màn hình quản lý phụ lục tổng thể, chỉ triển khai khi có yêu cầu được xác minh từ HRM V1.

## 23. AppendixContracts Business Rules

Xác minh:

- Một hợp đồng có thể có bao nhiêu phụ lục.
- Một phụ lục có thể điều chỉnh những field nào.
- Ngày hiệu lực.
- Thời hạn nếu có.
- Quan hệ với thời hạn hợp đồng.
- Điều kiện thêm.
- Điều kiện sửa.
- Điều kiện xóa.
- Quy tắc xác định phụ lục đang có hiệu lực.
- Quan hệ giữa các phụ lục theo thời gian.
- Quy tắc cập nhật hợp đồng gốc nếu có.

Không tự ghi đè mức lương gốc của hợp đồng.

Không tự cập nhật tất cả hợp đồng hoặc phụ lục trước đó.

Không làm mất dữ liệu lịch sử.

Nếu HRM V1 lưu cả giá trị gốc và giá trị điều chỉnh, phải bảo toàn đầy đủ.

Nếu HRM V1 có quy tắc đồng bộ phụ lục vào hợp đồng, đọc và xác minh chính xác trước khi chuyển đổi.

Không tự tạo công thức xác định phụ lục hiệu lực khi nghiệp vụ chưa rõ.

## 24. Master–Detail Transaction

Đối với các thao tác cần lưu Contracts và AppendixContracts trong cùng một nghiệp vụ:

Sử dụng manual transaction theo coding conventions hiện tại.

Đảm bảo:

- Lưu Master thành công.
- Lưu Detail thành công.
- Commit khi toàn bộ thao tác hợp lệ.
- Rollback nếu bất kỳ bước nào thất bại.
- Không để phụ lục tham chiếu hợp đồng không tồn tại.
- Không ghi đè dữ liệu Detail ngoài phạm vi.
- Không tự xóa Detail không xuất hiện trong request nếu nghiệp vụ không yêu cầu.
- Kiểm tra duplicate submission.
- Kiểm tra concurrent updates nếu nghiệp vụ cần.

Nếu phụ lục được lưu độc lập sau khi hợp đồng đã tồn tại, sử dụng transaction đúng phạm vi thao tác thực tế.

Không bắt buộc lưu toàn bộ hợp đồng mỗi khi chỉnh sửa một phụ lục.

## 25. Contract Delete và Reference Checks

Đọc quy tắc xóa Contracts HRM V1.

Kiểm tra:

- Hợp đồng đang có phụ lục.
- Hợp đồng đã được tham chiếu.
- Hợp đồng có dữ liệu lương liên quan.
- Trạng thái hợp đồng.
- Quan hệ với Employees.
- Các bảng nghiệp vụ khác.

Bảo toàn các điều kiện chặn xóa hiện tại.

Không hard delete nếu nghiệp vụ dùng soft delete.

Không tự xóa dây chuyền phụ lục.

Không tự xóa hồ sơ nhân viên.

Không tự xóa hoặc thay đổi dữ liệu chấm công và tiền lương.

Nếu phát hiện quy tắc bảo vệ dữ liệu quan trọng còn thiếu, báo cáo để người dùng phê duyệt.

## 26. Employee Profile và WorkHistories Integration

Phân tích quan hệ giữa:

- Employees.
- Contracts.
- AppendixContracts.
- WorkHistories.

Xác định nguồn dữ liệu chính của:

- Đơn vị hiện tại.
- Vị trí hiện tại.
- Chức danh hiện tại.
- Mức lương hợp đồng.
- Thời điểm hiệu lực công việc.

Không tự đồng bộ dữ liệu Contracts sang Employees nếu HRM V1 chưa có quy tắc tương ứng.

Không tự tạo WorkHistory khi thêm hợp đồng hoặc phụ lục nếu nghiệp vụ chưa xác định.

Nếu HRM V1 có quy tắc ghi nhận lịch sử công tác khi ký hợp đồng, phải bảo toàn chính xác.

Có thể cung cấp liên kết từ Employee Profile đến danh sách hợp đồng của nhân viên.

Không nhúng toàn bộ module Contracts vào màn hình Employees.

Không làm lại WorkHistories đã triển khai ở Phase 6.10.

## 27. Payroll Dependencies

Phase 8 cần chuẩn bị tài liệu đầu vào cho Payroll Phase 17.

Phân tích các fields thực tế liên quan đến:

- Mức lương hợp đồng.
- Bậc lương.
- Hệ số lương.
- Thang bảng lương.
- Phụ cấp.
- Mức lương đóng bảo hiểm.
- Ngày hiệu lực.
- Thông tin điều chỉnh từ phụ lục.
- Hình thức lao động.
- Loại hợp đồng.
- Các thông tin khác được nghiệp vụ lương sử dụng.

Xác định nguồn dữ liệu theo từng thời điểm dựa trên HRM V1.

Ví dụ cần khảo sát:

- Hợp đồng gốc có hiệu lực.
- Phụ lục điều chỉnh có hiệu lực.
- Mức lương trước ngày điều chỉnh.
- Mức lương sau ngày điều chỉnh.
- Điều chỉnh giữa kỳ lương.
- Hợp đồng hết hạn.
- Nhân viên thay đổi vị trí.

Không tự xây dựng công thức tính lương.

Không tự triển khai chia lương theo ngày.

Không tự triển khai bảo hiểm hoặc thuế.

Không tự sửa thuật toán tính công.

Chỉ lập tài liệu dependencies và các test cases nghiệp vụ cần sử dụng trong Phase 17.

Tạo hoặc cập nhật:

docs/business/payroll-source-data.md.

## 28. OptionService

Tái sử dụng OptionService hiện tại.

Kiểm tra hoặc bổ sung các methods thực tế phục vụ:

- Employee options.
- Contract type options.
- Appendix contract type options.
- Salary rank options.
- Salary rank detail options.
- Organization options.
- Position options.
- Job title options.

Kiểm tra dropdown phụ thuộc giữa SalaryRanks và SalaryRankDetails.

Bảo toàn ID, code, tên, sorting và trạng thái hiệu lực.

Không tạo API lookup trùng lặp.

Không trả toàn bộ dữ liệu nhạy cảm của hợp đồng hoặc nhân viên.

Kiểm tra permission và data scope.

## 29. Permission

Đối chiếu permission codes hiện tại của HRM V1 và HRM V2.

Các nhóm quyền dự kiến:

### Contracts

- contracts.view
- contracts.create
- contracts.edit
- contracts.delete

### AppendixContracts

- appendix_contracts.view
- appendix_contracts.create
- appendix_contracts.edit
- appendix_contracts.delete

### SalaryRanks

- salary_ranks.view
- salary_ranks.create
- salary_ranks.edit
- salary_ranks.delete

### SalaryRankDetails

- salary_rank_details.view
- salary_rank_details.create
- salary_rank_details.edit
- salary_rank_details.delete

Danh sách trên là dự kiến.

Xác minh chính xác prefix và permission semantics trước khi triển khai.

Nếu phụ lục hoặc chi tiết bậc lương sử dụng quyền của Master theo nghiệp vụ hiện tại, không tự tạo hệ thống quyền mới.

Không tạo trùng permission.

Không đổi ID permission hiện có.

Không tự cấp quyền cho Role hoặc User.

Nếu thiếu quyền, chuẩn bị SQL patch riêng theo chuẩn hiện tại.

Không tự thực thi SQL patch.

Kiểm tra quyền trên UI, Controller, Policy và API.

Đặc biệt bảo vệ dữ liệu tiền lương và thông tin hợp đồng.

## 30. UI Standards

Áp dụng đầy đủ feedback Phase 6.10 và Phase 7.

- Cột Thao tác nằm đầu Grid.
- Filter bố trí ngang như Ethnics.
- Date sử dụng JqxCommon.initDate.
- Dropdown sử dụng JqxCommon.
- Employee Lookup dùng chung.
- OrgStructureTree dùng chung.
- Placeholder tiếng Việt.
- Không hiển thị -1, null hoặc undefined.
- Data-field binding.
- Không tạo hidden input dư thừa.
- Không tạo Common trùng lặp.
- Form danh mục đơn giản sử dụng Popup.
- Form hợp đồng sử dụng Full-page.
- Phụ lục sử dụng pattern phù hợp độ phức tạp.

Giữ nguyên Design System của HRM V2.

Không tự tạo giao diện khác biệt không cần thiết.

## 31. Menu và Routing

Tổ chức menu theo tài liệu hrm-menu-structure.md.

Dự kiến nhóm:

Hợp đồng

- Danh sách hợp đồng.
- Các danh mục và cấu hình hợp đồng nếu phù hợp.
- Thang bảng lương.
- Các màn hình độc lập khác đã xác minh.

Không tạo lại ContractTypes và AppContractTypes đã hoàn thành.

Không tạo menu AppendixContracts riêng nếu nghiệp vụ chỉ quản lý phụ lục trong hợp đồng.

Không tạo menu SalaryRankDetails riêng nếu chỉ là Detail thuộc SalaryRanks.

Không tạo menu dẫn đến module chưa hoàn thành.

Tuân thủ permission-based menu của Starter.

## 32. Checkpoint Implementation

Chia Phase 8 thành các checkpoint.

### Checkpoint 1 — Contract Analysis

- Đọc source HRM V1.
- Xác minh schema.
- Field mapping.
- Business rules.
- Dependencies.
- Cập nhật tiến độ.

### Checkpoint 2 — Salary Configuration

- SalaryRanks.
- SalaryRankDetails.
- Lookup.
- Dropdown dependencies.
- Tests.

### Checkpoint 3 — Contract Backend

- Controller.
- Table.
- Entity.
- Policy.
- Service nếu cần.
- Validation.
- API.
- Tests.

### Checkpoint 4 — Contract List

- Grid.
- Filters.
- Action Column.
- Employee Lookup.
- OrgStructureTree.
- Menu.
- Routing.

### Checkpoint 5 — Contract Full-page Form

- Add page.
- Edit page.
- Shared Form.
- Date controls.
- Money controls.
- Salary dropdown.
- Validation.
- Save workflow.

### Checkpoint 6 — AppendixContracts

- Backend.
- Master–Detail.
- Popup hoặc Full-page.
- Effective dates.
- Transaction.
- Tests.

### Checkpoint 7 — Business Rules and Integration

- Contract status.
- Effective dates.
- Employee relationship.
- WorkHistories dependencies.
- Payroll dependencies.
- Reference checks.

### Checkpoint 8 — Acceptance Review

- Kiểm thử hồi quy.
- Review bảo mật.
- Review toàn bộ giao diện.
- Hoàn thiện tài liệu.
- Chuẩn bị Phase 9 và Phase 10.

Cập nhật migration-progress.md ngay sau từng checkpoint.

Nếu gặp Usage Limit hoặc context limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại các checkpoint đã hoàn thành.

Không tự commit hoặc push.

## 33. Testing

Bổ sung test cases theo nghiệp vụ đã xác minh.

### Contract List

- Danh sách hợp đồng.
- Tìm theo nhân viên.
- Tìm theo số hợp đồng.
- Lọc loại hợp đồng.
- Lọc trạng thái.
- Lọc ngày.
- Lọc đơn vị tổ chức.
- Lọc đơn vị cấp dưới.
- Paging.
- Không hiển thị dữ liệu đã xóa.

### Contract Create và Edit

- Hợp đồng hợp lệ.
- Employee ID không hợp lệ.
- ContractType không hợp lệ.
- Thiếu field bắt buộc.
- Trùng số hợp đồng theo business rules.
- Ngày không hợp lệ.
- Ngày nullable.
- Hợp đồng không xác định thời hạn nếu có.
- Bảo toàn fields không được gửi.
- Audit.
- Mass assignment protection.

### Salary Configuration

- Chọn thang bảng lương.
- Load bậc lương phụ thuộc.
- Chọn bậc lương không thuộc thang bảng lương.
- Binding bậc lương lịch sử.
- Precision và scale.
- Không tự ghi đè mức lương hợp đồng.
- Chặn xóa khi được tham chiếu.

### AppendixContracts

- Thêm phụ lục hợp lệ.
- Contract ID không tồn tại.
- Loại phụ lục không hợp lệ.
- Ngày hiệu lực.
- Thay đổi dữ liệu theo đúng business rules.
- Bảo toàn hợp đồng gốc.
- Không tạo lịch sử trùng.
- Transaction rollback.
- Xóa theo đúng nghiệp vụ.
- Không làm mất các phụ lục khác.

### Security

- Không có quyền xem.
- Không có quyền tạo.
- Không có quyền sửa.
- Không có quyền xóa.
- Gọi API trực tiếp không có quyền.
- Truy cập hợp đồng ngoài data scope.
- Truy cập thông tin lương ngoài quyền.
- Client giả mạo audit.
- Client giả mạo trạng thái hệ thống.

### Frontend

- Action Column đầu Grid.
- Filter ngang.
- JqxCommon.initDate.
- Date null.
- Money formatting.
- Employee Lookup.
- Organization Tree.
- Add Full-page.
- Edit Full-page.
- Salary dependent dropdown.
- Phụ lục.
- Validation.
- Loading.
- Save error.
- Không mất dữ liệu khi chuyển section hoặc tab.

Chạy toàn bộ PHPUnit ngoại tuyến.

Kiểm tra hồi quy:

- System Core.
- Master Data.
- OrgStructures.
- Employees.
- WorkHistories.
- Employee Documents.
- Rewards.
- Disciplines.
- OptionService.
- Các Common bị ảnh hưởng.

Không chạy test ghi dữ liệu trên database hrm.

Chỉ chạy integration tests có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không sử dụng dữ liệu hợp đồng, tiền lương hoặc nhân viên thật trong fixtures.

Không đánh dấu PASS cho các kiểm thử chưa thực hiện.

## 34. Documentation

Tạo hoặc cập nhật:

- docs/requirements/contracts.md.
- docs/requirements/appendix-contracts.md.
- docs/requirements/salary-ranks.md nếu có module.
- docs/requirements/salary-rank-details.md nếu có nghiệp vụ tương ứng.
- docs/business/contract-management.md.
- docs/business/contract-effective-dates.md.
- docs/business/payroll-source-data.md.
- docs/development/contract-form-standard.md.
- docs/migration/contract-field-mapping.md.
- docs/migration/phase-08-contract-management-review.md.
- docs/migration/phase-09-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.

Mọi tài liệu phải dựa trên source và schema thực tế.

Không tạo tài liệu trùng lặp.

Ghi nhận các business rules đã xác minh, đường dẫn file và tên method.

## 35. Constraints

- Không chỉnh sửa HRM V1.
- Không chỉnh sửa Application Starter.
- Không tạo database runtime mới.
- Không thay đổi schema database hrm.
- Không import lại dữ liệu.
- Không tự tạo hợp đồng thật.
- Không tự tạo phụ lục thật.
- Không tự chỉnh sửa dữ liệu lương thật.
- Không tự cập nhật hồ sơ nhân viên thật.
- Không tự tạo WorkHistory.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không tự chạy Scheduler.
- Không chạy tính công.
- Không thay đổi thuật toán tính công.
- Không triển khai Payroll.
- Không triển khai lại Rewards và Disciplines.
- Không tự commit hoặc push.

## 36. Báo cáo cuối Phase

Báo cáo:

1. Phạm vi thực tế đã triển khai.
2. Các business rules hợp đồng đã xác minh.
3. Kết quả SalaryRanks.
4. Kết quả SalaryRankDetails.
5. Kết quả Contract List.
6. Kết quả Contract Full-page Form.
7. Kết quả AppendixContracts.
8. Quan hệ Master–Detail.
9. Transaction và Data Integrity.
10. Các quy tắc ngày hiệu lực.
11. Các trạng thái hợp đồng.
12. Quan hệ Employees và WorkHistories.
13. Các dependencies cho Payroll.
14. Các Common đã tái sử dụng.
15. Các API và URL.
16. Các permission còn thiếu.
17. SQL patch nếu cần.
18. Danh sách file tạo mới.
19. Danh sách file chỉnh sửa.
20. Kết quả PHPUnit.
21. Các kiểm thử chưa thực hiện.
22. Các vấn đề NEEDS_APPROVAL.
23. Các vấn đề NEEDS_BUSINESS_CONFIRMATION.
24. Hướng dẫn kiểm thử giao diện.
25. Điều kiện bắt đầu Phase 9 và Phase 10.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu code đã hoàn thành nhưng chưa nghiệm thu runtime đầy đủ.

Chỉ đánh dấu COMPLETED cho các nội dung đã được xác minh và nghiệm thu.

Dừng lại sau Phase 8.

Không tự chuyển sang Phase 9 hoặc Phase 10.

# Phase 8.9 — Contract Management Refinement & Currency Integration

## 1. Bối cảnh

Codex đã hoàn thành Phase 8 — Contract Management.

Kết quả hiện tại:

- Contracts có danh sách riêng và form thêm, sửa, xem toàn trang.
- AppendixContracts đã triển khai bảng và Popup trong hợp đồng gốc.
- SalaryRanks và SalaryRankDetails đã hỗ trợ lookup.
- Có 85 trường hợp đồng và phụ lục đã được mapping.
- PHPUnit ngoại tuyến: 184 tests và 1.938 assertions.
- Phase 8 đang ở trạng thái READY_FOR_MANUAL_ACCEPTANCE.

Sau khi người dùng kiểm tra giao diện thực tế, cần bổ sung Currency Integration và điều chỉnh giao diện hợp đồng.

Không thực hiện lại Phase 8 từ đầu.

Không chuyển sang Phase 9.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Chỉ chỉnh sửa HRM V2.

## 3. Nguồn tham chiếu

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- Module Ethnics.
- Module Employees sau Phase 6.10.
- Module Contracts hiện tại.
- Module AppendixContracts hiện tại.
- SalaryRanks và SalaryRankDetails.
- OptionService.
- JqxCommon.
- FormCommon.
- CrudCommon.
- CrudUI.
- Common CSS.
- docs/development/hrm-ui-standard.md.
- docs/development/employee-profile-standard.md.
- docs/development/contract-form-standard.md.
- docs/requirements/contracts.md.
- docs/migration/contract-field-mapping.md.
- docs/migration/phase-08-contract-management-review.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.
- File C03_Currency.sql do người dùng cung cấp.

Đối chiếu tên file và đường dẫn thực tế.

Không thực hiện lại phân tích các nghiệp vụ đã xác minh trong Phase 8 nếu không cần thiết.

## 4. Database — Currencies

Người dùng yêu cầu bổ sung bảng currencies dựa trên bảng SQL Server C03_Currency.

Mapping dự kiến:

- ID → id.
- Code → code.
- CurrencyName → currency_name.
- IsDefault → is_default.
- Description → description.
- UserCreate → created_by.
- UserUpdate → modified_by.
- DateCreate → created.
- DateUpdate → modified.
- IsDelete → is_deleted.

Quy chuẩn:

- INT AUTO_INCREMENT.
- VARCHAR theo độ dài schema nguồn.
- TINYINT(1).
- DATETIME.
- snake_case.
- COMMENT.
- utf8mb4.
- InnoDB.
- Không tạo foreign key.
- Index thường trên code nếu phù hợp quy chuẩn hiện tại.

Kiểm tra tên audit fields của các bảng danh mục HRM trước khi chốt DDL.

Nếu HRM hiện tại sử dụng user_create, user_update, date_create, date_update thì đồng nhất theo quy chuẩn thực tế.

Kiểm tra datatype của toàn bộ các field tham chiếu currency trong contracts và appendix_contracts để đảm bảo tương thích.

Chuẩn bị file SQL tạo bảng riêng, dự kiến:

data/currencies.sql

Người dùng đã xác nhận yêu cầu bổ sung bảng currencies, nhưng không tự thực thi SQL trên database runtime.

Không sửa schema contracts hoặc appendix_contracts nếu chưa được phê duyệt.

## 5. Currency Seed và Historical Mapping

Trước khi chuẩn bị seed:

- Kiểm tra toàn bộ field currency trong Contracts.
- Kiểm tra toàn bộ field currency trong AppendixContracts.
- Xác định datatype.
- Xác định các ID tiền tệ đang được sử dụng bằng truy vấn read-only nếu được phép.
- Kiểm tra khả năng mapping với C03_Currency gốc.

File C03_Currency.sql hiện tại chỉ chứa DDL, chưa có dữ liệu gốc.

Không tự suy đoán ID tiền tệ lịch sử.

Không mặc định currency_id = 1 là VND.

Chuẩn bị seed riêng cho VND, USD, EUR, THB, JPY, KRW, CNY, SGD, AUD và GBP nếu không xung đột dữ liệu hiện tại.

Seed phải có thể chạy lặp an toàn.

Nếu không xác minh được mapping lịch sử, báo NEEDS_APPROVAL.

Không cập nhật hoặc ghi đè currency IDs đã lưu trong hợp đồng.

## 6. Module Currencies

Triển khai module danh mục tiền tệ tương tự Ethnics.

Bao gồm:

- CurrenciesController.
- CurrenciesTable.
- Currency Entity.
- CurrenciesTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu.
- Permission.
- Tests.

Chức năng:

- Danh sách tiền tệ.
- Tìm kiếm theo mã và tên.
- Thêm mới bằng Popup.
- Chỉnh sửa bằng Popup.
- Xóa mềm.
- Thiết lập tiền tệ mặc định.
- Kiểm tra dữ liệu đang được tham chiếu.

Màn hình độc lập, không gộp vào Contracts.

Cột Thao tác đặt đầu jqxGrid.

Filter bố trí ngang tương tự Ethnics.

Sử dụng Common CRUD hiện tại.

Không tạo thư viện hoặc Common mới nếu đã có implementation phù hợp.

## 7. Default Currency Business Rules

Đề xuất chỉ cho phép tối đa một tiền tệ mặc định còn hiệu lực trong hệ thống.

Quy tắc này cần được xác minh từ nghiệp vụ HRM V1 hoặc ghi nhận là quy tắc mới cần người dùng xác nhận.

Nếu được áp dụng:

- Khi chọn một Currency làm mặc định, bỏ trạng thái mặc định của Currency cũ.
- Thực hiện bằng manual transaction.
- Xử lý concurrency phù hợp để không tạo nhiều Currency mặc định.
- Không cho phép xóa Currency mặc định khi chưa xử lý quy tắc thay thế.
- Không tự thay đổi tiền tệ trên các hợp đồng cũ.

Không tự chuyển đổi giá trị tiền.

Không phát triển tỷ giá ngoại tệ.

## 8. OptionService — Currency Lookup

Bổ sung hoặc hoàn thiện Currency Lookup theo chuẩn OptionService hiện tại.

Kiểm tra API configuration và Common API pattern.

Options cần cung cấp dữ liệu tối thiểu:

- id.
- code.
- currency_name.
- is_default nếu cần.

Loại bỏ bản ghi đã xóa theo soft-delete semantics thực tế.

Hỗ trợ binding tiền tệ lịch sử khi Edit.

Không tạo API lookup trùng lặp.

Không trả toàn bộ Entity nếu dropdown không cần.

## 9. Contracts — Currency Integration

Review toàn bộ 85 fields đã mapping trong Contracts và AppendixContracts.

Xác định chính xác các field tiền và currency ID tương ứng.

Đặc biệt kiểm tra:

- Lương cơ bản.
- Lương đóng bảo hiểm.
- Phụ cấp 1.
- Phụ cấp 2.
- Phụ cấp 3.
- Phụ cấp 4.
- Phụ cấp 5.
- Phụ cấp 6.
- Phụ cấp 7.
- Phụ cấp 8.
- Phụ cấp 9.

Hiện tại giao diện chỉ hiển thị Currency ID hoặc ghi chú mã tiền tệ ở chế độ đọc.

Sau khi bảng currencies có sẵn, thay thế bằng Currency Dropdown tại các field nghiệp vụ phù hợp.

Bố trí:

Amount Input + Currency Dropdown trên cùng một hàng.

Sử dụng JqxCommon và OptionService.

Hiển thị mã tiền tệ như VND, USD, EUR.

Giá trị lưu phải đúng ID và datatype thực tế.

Không lưu mã VND vào field integer.

Không tạo thêm field currency nếu schema đã có.

Không tự thay đổi tất cả currency fields thành một currency chung.

Nếu mỗi khoản tiền có currency ID riêng, phải bảo toàn từng ID tương ứng.

## 10. Currency Add và Edit

Add:

- Chọn tiền tệ mặc định nếu có quy tắc nghiệp vụ phù hợp.
- Không hardcode ID mặc định.
- Lấy Currency mặc định từ OptionService.
- Nếu chưa có Currency mặc định, hiển thị trạng thái chưa chọn.

Edit:

- Binding đúng currency ID đã lưu.
- Không tự ghi đè bằng Currency mặc định.
- Giữ nguyên Currency lịch sử.
- Nếu ID cũ không mapping được, hiển thị thông tin cảnh báo rõ ràng.
- Không tự chuyển Currency lịch sử sang VND.

View:

- Hiển thị mã hoặc tên tiền tệ.
- Không hiển thị ID kỹ thuật nếu đã có mapping.
- Bảo toàn chế độ chỉ đọc.

Nếu bảng currencies chưa tồn tại trên runtime, xử lý dependency rõ ràng, không để trang hợp đồng phát sinh lỗi SQL ngoài kiểm soát.

## 11. AppendixContracts — Currency Integration

Áp dụng Currency Dropdown tương tự Contracts tại các field tiền thực tế.

Bảo toàn nghiệp vụ đã triển khai ở Phase 8:

- Phụ lục không tự ghi đè điều khoản hợp đồng gốc.
- Permission riêng.
- Quan hệ Master–Detail.
- Ngày hiệu lực.
- Soft delete.
- Reference checks.
- Audit.
- Transaction.

Không thực hiện lại toàn bộ module AppendixContracts.

Không tự đồng bộ mức lương hoặc tiền tệ từ phụ lục sang hợp đồng gốc.

## 12. Contract UI — Root Cause Analysis

Feedback người dùng:

Giao diện hợp đồng hiện tại có các form controls, tabs và nội dung nằm sát mép Card, thiếu padding, chưa đẹp và chưa đồng nhất với Employees.

Kiểm tra:

- Full-page Form wrapper.
- card.
- card-body.
- tab-content.
- tab-pane.
- Bootstrap row và col.
- Common Form layout.
- Container padding.
- Negative margins.
- CSS overrides.
- Profile layout của Employees.

Xác định nguyên nhân gốc trước khi chỉnh sửa.

Không thêm hàng loạt CSS inline hoặc !important.

Ưu tiên tái sử dụng Common Layout và spacing utilities hiện tại.

## 13. Contract Full-page Form — Layout Refinement

Tham khảo giao diện Contracts HRM V1 và Employees HRM V2.

Giữ nguyên Design System của Starter.

Bố cục gồm:

A. Page Header:

- Breadcrumb.
- Tên màn hình.
- Mô tả ngắn nếu phù hợp.

B. Action Header:

- Quay lại danh sách.
- Lưu hợp đồng.
- Các action thực tế khác.

C. Contract Tabs.

D. Content Sections.

Yêu cầu:

- Nội dung không nằm sát mép.
- Padding Card phù hợp.
- Padding Tab Content khoảng 16–24px tùy Common hiện tại.
- Control có khoảng cách ngang và dọc đồng nhất.
- Label rõ ràng.
- Chiều cao input và dropdown đồng nhất.
- Responsive layout.
- Không xuất hiện khoảng trắng quá lớn.
- Không lồng quá nhiều Card.
- Nút lưu và quay lại căn chỉnh đẹp.
- Add, Edit và View có layout đồng nhất.

Không thay đổi nghiệp vụ chỉ để cải thiện giao diện.

## 14. Contract Tabs

Hiện tại màn hình thêm hợp đồng chỉ hiển thị hai tab:

- Thông tin hợp đồng.
- Lương và phụ cấp.

Kiểm tra cấu trúc tab thực tế của HRM V1 và implementation Phase 8.

Đề xuất thống nhất ba tab:

1. Thông tin hợp đồng.
2. Lương và phụ cấp.
3. Phụ lục hợp đồng.

Tab phụ lục cần được kiểm tra trên cả Add, Edit và View.

Nếu hiện tại chỉ hiển thị trong Edit thì xác định đây là hành vi chủ đích hay thiếu sót giao diện.

Định hướng:

- Add: hiển thị tab phụ lục ở trạng thái chưa có hợp đồng gốc, hướng dẫn lưu hợp đồng trước.
- Edit: hiển thị Grid và Popup quản lý phụ lục theo permission.
- View: hiển thị danh sách chỉ đọc theo permission.

Không cho phép lưu phụ lục khi hợp đồng gốc chưa có ID hợp lệ.

Không tạo thêm dữ liệu giả hoặc tự lưu hợp đồng chỉ để kích hoạt tab phụ lục.

Không tạo lại module AppendixContracts nếu đã hoạt động.

Kiểm tra khi chuyển tab không làm mất dữ liệu đã nhập.

## 15. Salary and Allowance Tab

Thiết kế lại tab Lương và phụ cấp thành ba section rõ ràng.

### Section 1 — Ngạch và bậc lương

- Ngạch lương.
- Bậc lương.
- Hệ số cá nhân.
- Các field thực tế liên quan.

Giữ lookup bậc lương phụ thuộc ngạch.

Không tự điền mức lương khi chọn bậc nếu nghiệp vụ V1 không hỗ trợ.

### Section 2 — Thông tin tiền lương

- Lương cơ bản.
- Lương đóng bảo hiểm.
- Các field tiền lương thực tế khác.

Sử dụng Amount Input kết hợp Currency Dropdown.

### Section 3 — Các khoản phụ cấp

- Phụ cấp 1 đến Phụ cấp 9.
- Giữ nguyên các field database.
- Bố trí responsive theo hàng ngang.
- Desktop rộng ưu tiên 3 hoặc 4 cụm control trên một hàng.
- Amount và Currency cùng một hàng trong mỗi cụm.
- Không hiển thị dòng Mã tiền tệ kỹ thuật bên dưới nếu đã có Currency Dropdown.

Không đổi tên nghiệp vụ các khoản phụ cấp nếu chưa có danh mục hoặc mapping xác thực.

Không tự tạo thêm loại phụ cấp.

## 16. Common Controls

Áp dụng toàn bộ quy chuẩn Phase 6.10 và Phase 7:

- Date sử dụng JqxCommon.initDate.
- Dropdown sử dụng JqxCommon.
- Employee Lookup dùng chung.
- OrgStructureTree dùng chung.
- Numeric Input theo Common hiện tại.
- Format tiền có phân cách hàng nghìn.
- Bảo toàn precision.
- Placeholder tiếng Việt.
- Không hiển thị -1, undefined hoặc null.
- data-field binding.
- Không tạo hidden input dư thừa.

Kiểm tra toàn bộ field ngày của Contracts và AppendixContracts.

Không tự gán ngày hiện tại cho field nullable.

Không thay đổi các field không được gửi khi Edit.

## 17. Permissions

Bổ sung nhóm quyền dự kiến:

- currencies.view.
- currencies.create.
- currencies.edit.
- currencies.delete.

Đối chiếu permission schema hiện tại.

Chuẩn bị SQL patch riêng, chạy lặp an toàn.

Không tự cấp quyền cho Role hoặc User.

Không tự thực thi SQL patch.

Bảo toàn permissions Contracts và AppendixContracts đã triển khai.

Kiểm tra authorization của Currency Lookup.

## 18. Menu

Bổ sung màn hình Danh mục tiền tệ vào nhóm danh mục phù hợp với cấu trúc menu hiện tại.

URL dự kiến:

/currencies

Không gộp màn hình Currencies vào Contracts.

Không tạo menu SalaryRanks hoặc SalaryRankDetails mới nếu Phase 8 đã xác nhận chỉ cần lookup.

Không thay đổi menu các module khác nếu không cần thiết.

## 19. Testing

Kiểm tra:

### Currencies

- CRUD.
- Validation.
- Duplicate code theo quy tắc thực tế.
- Audit.
- Soft delete.
- Reference checks.
- Permission.
- Default Currency.
- Transaction nếu áp dụng.

### Contract Currency

- Add với Currency mặc định.
- Edit giữ nguyên Currency đã lưu.
- Currency ID không hợp lệ.
- Currency lịch sử.
- Nullable Currency.
- Amount và Currency binding.
- Không thay đổi giá trị tiền.
- Không mất phần thập phân.
- Không ghi đè dữ liệu hợp đồng cũ.

### Contract UI

- Padding.
- Responsive layout.
- Control heights.
- Tab navigation.
- Add.
- Edit.
- View.
- Salary sections.
- Allowance sections.
- Appendix tab.
- Không mất dữ liệu khi chuyển tab.
- Validation errors.

### Regression

- System Core.
- Ethnics.
- Employees.
- Contracts.
- AppendixContracts.
- SalaryRanks lookup.
- SalaryRankDetails lookup.
- OptionService.
- Common controls.

Chạy lại toàn bộ PHPUnit ngoại tuyến.

Thực hiện browser tests nếu môi trường hiện tại hỗ trợ.

Các test ghi dữ liệu chỉ được thực hiện trên database test độc lập đã xác minh.

Không ghi dữ liệu thử nghiệm vào database hrm.

Không đánh dấu PASS cho các test chưa thực hiện.

## 20. Checkpoints

Checkpoint 1:

- Review source và Currency DDL.
- Historical mapping.
- Chuẩn bị SQL.

Checkpoint 2:

- Currencies CRUD.
- Permission.
- Menu.
- OptionService.

Checkpoint 3:

- Currency Integration trong Contracts.
- Currency Integration trong AppendixContracts.

Checkpoint 4:

- Contract layout refinement.
- Ba tab.
- Salary sections.
- Allowance sections.
- Common controls.

Checkpoint 5:

- Regression testing.
- Browser tests.
- Documentation.
- Báo cáo nghiệm thu.

Cập nhật migration-progress.md sau mỗi checkpoint.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 21. Documentation

Tạo hoặc cập nhật:

- docs/requirements/currencies.md.
- docs/requirements/contracts.md.
- docs/requirements/appendix-contracts.md.
- docs/business/contract-management.md.
- docs/development/contract-form-standard.md.
- docs/migration/contract-field-mapping.md.
- docs/migration/phase-08-09-contract-refinement-review.md.
- docs/migration/phase-08-contract-management-review.md.
- docs/migration/permission-mapping.md.
- docs/migration/module-inventory.md.
- docs/migration/migration-progress.md.

Ghi nhận việc bổ sung bảng currencies là thay đổi schema được người dùng yêu cầu.

Phân biệt SQL đã chuẩn bị và SQL đã thực thi.

## 22. Constraints

- Không thực hiện lại Phase 8.
- Không sửa HRM V1.
- Không sửa Application Starter.
- Không sửa schema bảng khác ngoài phạm vi đề xuất currencies.
- Không tự thực thi SQL.
- Không tự cập nhật Currency IDs lịch sử.
- Không tự đổi tiền tệ hợp đồng.
- Không tự quy đổi ngoại tệ.
- Không tự thay đổi mức lương.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không triển khai Payroll.
- Không thay đổi thuật toán tính công.
- Không tự commit hoặc push.
- Không chuyển sang Phase 9 hoặc Phase 10.

## 23. Báo cáo cuối Phase

Báo cáo:

1. DDL currencies đã chuẩn bị.
2. Mapping C03_Currency sang MySQL.
3. Kết quả kiểm tra historical currency IDs.
4. Currency seed và các vấn đề cần xác nhận.
5. Kết quả Currencies CRUD.
6. Currency Lookup.
7. Currency Integration trong Contracts.
8. Currency Integration trong AppendixContracts.
9. Nguyên nhân giao diện nằm sát mép.
10. Các điều chỉnh spacing và layout.
11. Cấu trúc ba tab.
12. Kết quả tab Lương và phụ cấp.
13. Kết quả tab Phụ lục.
14. Danh sách file thay đổi.
15. SQL cần người dùng thực hiện.
16. Permission còn thiếu.
17. Kết quả PHPUnit.
18. Kết quả browser tests.
19. Các test chưa thực hiện.
20. Hướng dẫn nghiệm thu.

Dừng lại sau Phase 8.9 để người dùng kiểm tra lại giao diện và nghiệp vụ.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE hoặc BLOCKED tương ứng với kết quả thực tế.

# Phase 8.9 — Contract Management Refinement & Currency Integration

## 1. Bối cảnh

Codex đã hoàn thành Phase 8 — Contract Management.

Kết quả hiện tại:

- Contracts có danh sách riêng và form thêm, sửa, xem toàn trang.
- AppendixContracts đã triển khai bảng và Popup trong hợp đồng gốc.
- SalaryRanks và SalaryRankDetails đã hỗ trợ lookup.
- Có 85 trường hợp đồng và phụ lục đã được mapping.
- PHPUnit ngoại tuyến: 184 tests và 1.938 assertions.
- Phase 8 đang ở trạng thái READY_FOR_MANUAL_ACCEPTANCE.

Sau khi người dùng kiểm tra giao diện thực tế, cần bổ sung Currency Integration và điều chỉnh giao diện hợp đồng.

Không thực hiện lại Phase 8 từ đầu.

Không chuyển sang Phase 9.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Chỉ chỉnh sửa HRM V2.

## 3. Nguồn tham chiếu

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- Module Ethnics.
- Module Employees sau Phase 6.10.
- Module Contracts hiện tại.
- Module AppendixContracts hiện tại.
- SalaryRanks và SalaryRankDetails.
- OptionService.
- JqxCommon.
- FormCommon.
- CrudCommon.
- CrudUI.
- Common CSS.
- docs/development/hrm-ui-standard.md.
- docs/development/employee-profile-standard.md.
- docs/development/contract-form-standard.md.
- docs/requirements/contracts.md.
- docs/migration/contract-field-mapping.md.
- docs/migration/phase-08-contract-management-review.md.
- docs/migration/migration-progress.md.
- data/reference/hrm.sql.
- File C03_Currency.sql do người dùng cung cấp.

Đối chiếu tên file và đường dẫn thực tế.

Không thực hiện lại phân tích các nghiệp vụ đã xác minh trong Phase 8 nếu không cần thiết.

## 4. Database — Currencies

Người dùng yêu cầu bổ sung bảng currencies dựa trên bảng SQL Server C03_Currency.

Mapping dự kiến:

- ID → id.
- Code → code.
- CurrencyName → currency_name.
- IsDefault → is_default.
- Description → description.
- UserCreate → created_by.
- UserUpdate → modified_by.
- DateCreate → created.
- DateUpdate → modified.
- IsDelete → is_deleted.

Quy chuẩn:

- INT AUTO_INCREMENT.
- VARCHAR theo độ dài schema nguồn.
- TINYINT(1).
- DATETIME.
- snake_case.
- COMMENT.
- utf8mb4.
- InnoDB.
- Không tạo foreign key.
- Index thường trên code nếu phù hợp quy chuẩn hiện tại.

Kiểm tra tên audit fields của các bảng danh mục HRM trước khi chốt DDL.

Nếu HRM hiện tại sử dụng user_create, user_update, date_create, date_update thì đồng nhất theo quy chuẩn thực tế.

Kiểm tra datatype của toàn bộ các field tham chiếu currency trong contracts và appendix_contracts để đảm bảo tương thích.

Chuẩn bị file SQL tạo bảng riêng, dự kiến:

data/currencies.sql

Người dùng đã xác nhận yêu cầu bổ sung bảng currencies, nhưng không tự thực thi SQL trên database runtime.

Không sửa schema contracts hoặc appendix_contracts nếu chưa được phê duyệt.

## 5. Currency Seed và Historical Mapping

Trước khi chuẩn bị seed:

- Kiểm tra toàn bộ field currency trong Contracts.
- Kiểm tra toàn bộ field currency trong AppendixContracts.
- Xác định datatype.
- Xác định các ID tiền tệ đang được sử dụng bằng truy vấn read-only nếu được phép.
- Kiểm tra khả năng mapping với C03_Currency gốc.

File C03_Currency.sql hiện tại chỉ chứa DDL, chưa có dữ liệu gốc.

Không tự suy đoán ID tiền tệ lịch sử.

Không mặc định currency_id = 1 là VND.

Chuẩn bị seed riêng cho VND, USD, EUR, THB, JPY, KRW, CNY, SGD, AUD và GBP nếu không xung đột dữ liệu hiện tại.

Seed phải có thể chạy lặp an toàn.

Nếu không xác minh được mapping lịch sử, báo NEEDS_APPROVAL.

Không cập nhật hoặc ghi đè currency IDs đã lưu trong hợp đồng.

## 6. Module Currencies

Triển khai module danh mục tiền tệ tương tự Ethnics.

Bao gồm:

- CurrenciesController.
- CurrenciesTable.
- Currency Entity.
- CurrenciesTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu.
- Permission.
- Tests.

Chức năng:

- Danh sách tiền tệ.
- Tìm kiếm theo mã và tên.
- Thêm mới bằng Popup.
- Chỉnh sửa bằng Popup.
- Xóa mềm.
- Thiết lập tiền tệ mặc định.
- Kiểm tra dữ liệu đang được tham chiếu.

Màn hình độc lập, không gộp vào Contracts.

Cột Thao tác đặt đầu jqxGrid.

Filter bố trí ngang tương tự Ethnics.

Sử dụng Common CRUD hiện tại.

Không tạo thư viện hoặc Common mới nếu đã có implementation phù hợp.

## 7. Default Currency Business Rules

Đề xuất chỉ cho phép tối đa một tiền tệ mặc định còn hiệu lực trong hệ thống.

Quy tắc này cần được xác minh từ nghiệp vụ HRM V1 hoặc ghi nhận là quy tắc mới cần người dùng xác nhận.

Nếu được áp dụng:

- Khi chọn một Currency làm mặc định, bỏ trạng thái mặc định của Currency cũ.
- Thực hiện bằng manual transaction.
- Xử lý concurrency phù hợp để không tạo nhiều Currency mặc định.
- Không cho phép xóa Currency mặc định khi chưa xử lý quy tắc thay thế.
- Không tự thay đổi tiền tệ trên các hợp đồng cũ.

Không tự chuyển đổi giá trị tiền.

Không phát triển tỷ giá ngoại tệ.

## 8. OptionService — Currency Lookup

Bổ sung hoặc hoàn thiện Currency Lookup theo chuẩn OptionService hiện tại.

Kiểm tra API configuration và Common API pattern.

Options cần cung cấp dữ liệu tối thiểu:

- id.
- code.
- currency_name.
- is_default nếu cần.

Loại bỏ bản ghi đã xóa theo soft-delete semantics thực tế.

Hỗ trợ binding tiền tệ lịch sử khi Edit.

Không tạo API lookup trùng lặp.

Không trả toàn bộ Entity nếu dropdown không cần.

## 9. Contracts — Currency Integration

Review toàn bộ 85 fields đã mapping trong Contracts và AppendixContracts.

Xác định chính xác các field tiền và currency ID tương ứng.

Đặc biệt kiểm tra:

- Lương cơ bản.
- Lương đóng bảo hiểm.
- Phụ cấp 1.
- Phụ cấp 2.
- Phụ cấp 3.
- Phụ cấp 4.
- Phụ cấp 5.
- Phụ cấp 6.
- Phụ cấp 7.
- Phụ cấp 8.
- Phụ cấp 9.

Hiện tại giao diện chỉ hiển thị Currency ID hoặc ghi chú mã tiền tệ ở chế độ đọc.

Sau khi bảng currencies có sẵn, thay thế bằng Currency Dropdown tại các field nghiệp vụ phù hợp.

Bố trí:

Amount Input + Currency Dropdown trên cùng một hàng.

Sử dụng JqxCommon và OptionService.

Hiển thị mã tiền tệ như VND, USD, EUR.

Giá trị lưu phải đúng ID và datatype thực tế.

Không lưu mã VND vào field integer.

Không tạo thêm field currency nếu schema đã có.

Không tự thay đổi tất cả currency fields thành một currency chung.

Nếu mỗi khoản tiền có currency ID riêng, phải bảo toàn từng ID tương ứng.

## 10. Currency Add và Edit

Add:

- Chọn tiền tệ mặc định nếu có quy tắc nghiệp vụ phù hợp.
- Không hardcode ID mặc định.
- Lấy Currency mặc định từ OptionService.
- Nếu chưa có Currency mặc định, hiển thị trạng thái chưa chọn.

Edit:

- Binding đúng currency ID đã lưu.
- Không tự ghi đè bằng Currency mặc định.
- Giữ nguyên Currency lịch sử.
- Nếu ID cũ không mapping được, hiển thị thông tin cảnh báo rõ ràng.
- Không tự chuyển Currency lịch sử sang VND.

View:

- Hiển thị mã hoặc tên tiền tệ.
- Không hiển thị ID kỹ thuật nếu đã có mapping.
- Bảo toàn chế độ chỉ đọc.

Nếu bảng currencies chưa tồn tại trên runtime, xử lý dependency rõ ràng, không để trang hợp đồng phát sinh lỗi SQL ngoài kiểm soát.

## 11. AppendixContracts — Currency Integration

Áp dụng Currency Dropdown tương tự Contracts tại các field tiền thực tế.

Bảo toàn nghiệp vụ đã triển khai ở Phase 8:

- Phụ lục không tự ghi đè điều khoản hợp đồng gốc.
- Permission riêng.
- Quan hệ Master–Detail.
- Ngày hiệu lực.
- Soft delete.
- Reference checks.
- Audit.
- Transaction.

Không thực hiện lại toàn bộ module AppendixContracts.

Không tự đồng bộ mức lương hoặc tiền tệ từ phụ lục sang hợp đồng gốc.

## 12. Contract UI — Root Cause Analysis

Feedback người dùng:

Giao diện hợp đồng hiện tại có các form controls, tabs và nội dung nằm sát mép Card, thiếu padding, chưa đẹp và chưa đồng nhất với Employees.

Kiểm tra:

- Full-page Form wrapper.
- card.
- card-body.
- tab-content.
- tab-pane.
- Bootstrap row và col.
- Common Form layout.
- Container padding.
- Negative margins.
- CSS overrides.
- Profile layout của Employees.

Xác định nguyên nhân gốc trước khi chỉnh sửa.

Không thêm hàng loạt CSS inline hoặc !important.

Ưu tiên tái sử dụng Common Layout và spacing utilities hiện tại.

## 13. Contract Full-page Form — Layout Refinement

Tham khảo giao diện Contracts HRM V1 và Employees HRM V2.

Giữ nguyên Design System của Starter.

Bố cục gồm:

A. Page Header:

- Breadcrumb.
- Tên màn hình.
- Mô tả ngắn nếu phù hợp.

B. Action Header:

- Quay lại danh sách.
- Lưu hợp đồng.
- Các action thực tế khác.

C. Contract Tabs.

D. Content Sections.

Yêu cầu:

- Nội dung không nằm sát mép.
- Padding Card phù hợp.
- Padding Tab Content khoảng 16–24px tùy Common hiện tại.
- Control có khoảng cách ngang và dọc đồng nhất.
- Label rõ ràng.
- Chiều cao input và dropdown đồng nhất.
- Responsive layout.
- Không xuất hiện khoảng trắng quá lớn.
- Không lồng quá nhiều Card.
- Nút lưu và quay lại căn chỉnh đẹp.
- Add, Edit và View có layout đồng nhất.

Không thay đổi nghiệp vụ chỉ để cải thiện giao diện.

## 14. Contract Tabs

Hiện tại màn hình thêm hợp đồng chỉ hiển thị hai tab:

- Thông tin hợp đồng.
- Lương và phụ cấp.

Kiểm tra cấu trúc tab thực tế của HRM V1 và implementation Phase 8.

Đề xuất thống nhất ba tab:

1. Thông tin hợp đồng.
2. Lương và phụ cấp.
3. Phụ lục hợp đồng.

Tab phụ lục cần được kiểm tra trên cả Add, Edit và View.

Nếu hiện tại chỉ hiển thị trong Edit thì xác định đây là hành vi chủ đích hay thiếu sót giao diện.

Định hướng:

- Add: hiển thị tab phụ lục ở trạng thái chưa có hợp đồng gốc, hướng dẫn lưu hợp đồng trước.
- Edit: hiển thị Grid và Popup quản lý phụ lục theo permission.
- View: hiển thị danh sách chỉ đọc theo permission.

Không cho phép lưu phụ lục khi hợp đồng gốc chưa có ID hợp lệ.

Không tạo thêm dữ liệu giả hoặc tự lưu hợp đồng chỉ để kích hoạt tab phụ lục.

Không tạo lại module AppendixContracts nếu đã hoạt động.

Kiểm tra khi chuyển tab không làm mất dữ liệu đã nhập.

## 15. Salary and Allowance Tab

Thiết kế lại tab Lương và phụ cấp thành ba section rõ ràng.

### Section 1 — Ngạch và bậc lương

- Ngạch lương.
- Bậc lương.
- Hệ số cá nhân.
- Các field thực tế liên quan.

Giữ lookup bậc lương phụ thuộc ngạch.

Không tự điền mức lương khi chọn bậc nếu nghiệp vụ V1 không hỗ trợ.

### Section 2 — Thông tin tiền lương

- Lương cơ bản.
- Lương đóng bảo hiểm.
- Các field tiền lương thực tế khác.

Sử dụng Amount Input kết hợp Currency Dropdown.

### Section 3 — Các khoản phụ cấp

- Phụ cấp 1 đến Phụ cấp 9.
- Giữ nguyên các field database.
- Bố trí responsive theo hàng ngang.
- Desktop rộng ưu tiên 3 hoặc 4 cụm control trên một hàng.
- Amount và Currency cùng một hàng trong mỗi cụm.
- Không hiển thị dòng Mã tiền tệ kỹ thuật bên dưới nếu đã có Currency Dropdown.

Không đổi tên nghiệp vụ các khoản phụ cấp nếu chưa có danh mục hoặc mapping xác thực.

Không tự tạo thêm loại phụ cấp.

## 16. Common Controls

Áp dụng toàn bộ quy chuẩn Phase 6.10 và Phase 7:

- Date sử dụng JqxCommon.initDate.
- Dropdown sử dụng JqxCommon.
- Employee Lookup dùng chung.
- OrgStructureTree dùng chung.
- Numeric Input theo Common hiện tại.
- Format tiền có phân cách hàng nghìn.
- Bảo toàn precision.
- Placeholder tiếng Việt.
- Không hiển thị -1, undefined hoặc null.
- data-field binding.
- Không tạo hidden input dư thừa.

Kiểm tra toàn bộ field ngày của Contracts và AppendixContracts.

Không tự gán ngày hiện tại cho field nullable.

Không thay đổi các field không được gửi khi Edit.

## 17. Permissions

Bổ sung nhóm quyền dự kiến:

- currencies.view.
- currencies.create.
- currencies.edit.
- currencies.delete.

Đối chiếu permission schema hiện tại.

Chuẩn bị SQL patch riêng, chạy lặp an toàn.

Không tự cấp quyền cho Role hoặc User.

Không tự thực thi SQL patch.

Bảo toàn permissions Contracts và AppendixContracts đã triển khai.

Kiểm tra authorization của Currency Lookup.

## 18. Menu

Bổ sung màn hình Danh mục tiền tệ vào nhóm danh mục phù hợp với cấu trúc menu hiện tại.

URL dự kiến:

/currencies

Không gộp màn hình Currencies vào Contracts.

Không tạo menu SalaryRanks hoặc SalaryRankDetails mới nếu Phase 8 đã xác nhận chỉ cần lookup.

Không thay đổi menu các module khác nếu không cần thiết.

## 19. Testing

Kiểm tra:

### Currencies

- CRUD.
- Validation.
- Duplicate code theo quy tắc thực tế.
- Audit.
- Soft delete.
- Reference checks.
- Permission.
- Default Currency.
- Transaction nếu áp dụng.

### Contract Currency

- Add với Currency mặc định.
- Edit giữ nguyên Currency đã lưu.
- Currency ID không hợp lệ.
- Currency lịch sử.
- Nullable Currency.
- Amount và Currency binding.
- Không thay đổi giá trị tiền.
- Không mất phần thập phân.
- Không ghi đè dữ liệu hợp đồng cũ.

### Contract UI

- Padding.
- Responsive layout.
- Control heights.
- Tab navigation.
- Add.
- Edit.
- View.
- Salary sections.
- Allowance sections.
- Appendix tab.
- Không mất dữ liệu khi chuyển tab.
- Validation errors.

### Regression

- System Core.
- Ethnics.
- Employees.
- Contracts.
- AppendixContracts.
- SalaryRanks lookup.
- SalaryRankDetails lookup.
- OptionService.
- Common controls.

Chạy lại toàn bộ PHPUnit ngoại tuyến.

Thực hiện browser tests nếu môi trường hiện tại hỗ trợ.

Các test ghi dữ liệu chỉ được thực hiện trên database test độc lập đã xác minh.

Không ghi dữ liệu thử nghiệm vào database hrm.

Không đánh dấu PASS cho các test chưa thực hiện.

## 20. Checkpoints

Checkpoint 1:

- Review source và Currency DDL.
- Historical mapping.
- Chuẩn bị SQL.

Checkpoint 2:

- Currencies CRUD.
- Permission.
- Menu.
- OptionService.

Checkpoint 3:

- Currency Integration trong Contracts.
- Currency Integration trong AppendixContracts.

Checkpoint 4:

- Contract layout refinement.
- Ba tab.
- Salary sections.
- Allowance sections.
- Common controls.

Checkpoint 5:

- Regression testing.
- Browser tests.
- Documentation.
- Báo cáo nghiệm thu.

Cập nhật migration-progress.md sau mỗi checkpoint.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 21. Documentation

Tạo hoặc cập nhật:

- docs/requirements/currencies.md.
- docs/requirements/contracts.md.
- docs/requirements/appendix-contracts.md.
- docs/business/contract-management.md.
- docs/development/contract-form-standard.md.
- docs/migration/contract-field-mapping.md.
- docs/migration/phase-08-09-contract-refinement-review.md.
- docs/migration/phase-08-contract-management-review.md.
- docs/migration/permission-mapping.md.
- docs/migration/module-inventory.md.
- docs/migration/migration-progress.md.

Ghi nhận việc bổ sung bảng currencies là thay đổi schema được người dùng yêu cầu.

Phân biệt SQL đã chuẩn bị và SQL đã thực thi.

## 22. Constraints

- Không thực hiện lại Phase 8.
- Không sửa HRM V1.
- Không sửa Application Starter.
- Không sửa schema bảng khác ngoài phạm vi đề xuất currencies.
- Không tự thực thi SQL.
- Không tự cập nhật Currency IDs lịch sử.
- Không tự đổi tiền tệ hợp đồng.
- Không tự quy đổi ngoại tệ.
- Không tự thay đổi mức lương.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không triển khai Payroll.
- Không thay đổi thuật toán tính công.
- Không tự commit hoặc push.
- Không chuyển sang Phase 9 hoặc Phase 10.

## 23. Báo cáo cuối Phase

Báo cáo:

1. DDL currencies đã chuẩn bị.
2. Mapping C03_Currency sang MySQL.
3. Kết quả kiểm tra historical currency IDs.
4. Currency seed và các vấn đề cần xác nhận.
5. Kết quả Currencies CRUD.
6. Currency Lookup.
7. Currency Integration trong Contracts.
8. Currency Integration trong AppendixContracts.
9. Nguyên nhân giao diện nằm sát mép.
10. Các điều chỉnh spacing và layout.
11. Cấu trúc ba tab.
12. Kết quả tab Lương và phụ cấp.
13. Kết quả tab Phụ lục.
14. Danh sách file thay đổi.
15. SQL cần người dùng thực hiện.
16. Permission còn thiếu.
17. Kết quả PHPUnit.
18. Kết quả browser tests.
19. Các test chưa thực hiện.
20. Hướng dẫn nghiệm thu.

Dừng lại sau Phase 8.9 để người dùng kiểm tra lại giao diện và nghiệp vụ.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE hoặc BLOCKED tương ứng với kết quả thực tế.

# Phase 9 — Employee Records Review & Attendance Readiness

## 1. Bối cảnh

Đã triển khai:

- Phase 0 — Project Initialization.
- Phase 1 — Source & Business Analysis.
- Phase 2 — HRM Foundation.
- Phase 3 — Existing Database Integration.
- Phase 4 — Master Data Management.
- Phase 5 — Organization Management.
- Phase 6 — Employee Management.
- Phase 6.10 — Employee Management Refinement.
- Phase 7 — Employee Documents.
- Phase 7.7 — Rewards & Disciplines.
- Phase 8 — Contract Management.
- Phase 8.9 — Contract Management Refinement & Currency Integration.

Người dùng xác nhận Phase 8.9 đã hoàn thành.

Tiếp tục Phase 9.

Rewards và Disciplines đã được triển khai sớm tại Phase 7.7 nên không thực hiện lại.

Mục tiêu Phase 9 là rà soát phân hệ quản lý nhân sự và chuẩn bị đầy đủ dependencies trước khi phát triển phân hệ chấm công.

Không thực hiện lại các Phase trước.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa HRM V2.

HRM V1 là nguồn tham chiếu nghiệp vụ và database.

Application Starter là nguồn tham chiếu kiến trúc và giao diện.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/employee-profile-standard.md.
- docs/development/contract-form-standard.md.
- docs/development/organization-tree-standard.md.
- docs/business/work-history-management.md.
- docs/business/organization-hierarchy.md.
- docs/business/payroll-source-data.md.
- docs/migration/phase-06-employee-review.md.
- docs/migration/phase-06-10-employee-refinement-review.md.
- docs/migration/phase-07-employee-documents-review.md.
- docs/migration/phase-07-07-rewards-disciplines-review.md.
- docs/migration/phase-08-contract-management-review.md.
- docs/migration/phase-08-09-contract-refinement-review.md.
- docs/migration/phase-09-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Ưu tiên sử dụng kết quả phân tích đã có.

Không đọc lại toàn bộ source nếu không cần thiết.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 8.9.
- Các checkpoint đã hoàn thành.
- Các vấn đề chưa nghiệm thu.
- Các vấn đề BLOCKED.
- Các vấn đề NEEDS_APPROVAL.
- Các vấn đề NEEDS_BUSINESS_CONFIRMATION.
- Technical backlog.
- Kết quả kiểm thử mới nhất.

Kiểm tra việc tích hợp currencies đã sẵn sàng trên runtime hay mới hoàn thành code và SQL patch.

Không mặc định database runtime đã được cập nhật chỉ dựa trên việc Phase 8.9 hoàn thành.

Không ghi đè các thay đổi hiện tại.

## 5. Employee Records Completion Review

Đối chiếu module inventory của HRM V1 với HRM V2.

Rà soát:

- Employees.
- WorkHistories.
- EmployeeQualifications.
- EmployeeCertificates.
- EmployeeBankAccounts.
- EmployeeDocumentRequests.
- Rewards.
- Disciplines.
- Contracts.
- AppendixContracts.
- Currencies.
- SalaryRanks.
- SalaryRankDetails.
- OrgStructures.
- Các danh mục đã triển khai.
- Các module nhân sự khác có trong HRM V1.

Phân loại:

- IMPLEMENTED.
- READY_FOR_MANUAL_ACCEPTANCE.
- PARTIALLY_IMPLEMENTED.
- LOOKUP_ONLY.
- NOT_STARTED.
- NOT_APPLICABLE.
- FUTURE_MODULE.
- BLOCKED.

Đối với module chưa triển khai, xác định:

- Có thực sự cần thiết không.
- Có ảnh hưởng đến Attendance không.
- Có ảnh hưởng đến Payroll không.
- Có thể đưa vào Phase sau không.
- Có cần người dùng xác nhận nghiệp vụ không.

Không tự phát triển lại module đã hoàn thành.

Không tạo thêm màn hình chỉ vì database có bảng tương ứng.

## 6. Rewards và Disciplines

Hai module đã được chuyển từ Phase 9 sang Phase 7.7.

Chỉ thực hiện:

- Review trạng thái triển khai.
- Review permission.
- Review dependencies.
- Review kết quả kiểm thử.
- Ghi nhận dữ liệu đầu vào Payroll nếu có.

Không tạo lại Controller, Table, Entity, Policy, Template hoặc JavaScript.

Không tự thay đổi nghiệp vụ thưởng và kỷ luật.

Không tự triển khai công thức tính lương.

## 7. WorkHistories — Attendance Dependency Review

Đây là nội dung quan trọng nhất của Phase 9.

Đọc lại source HRM V1 liên quan đến:

- WorkHistoriesTable.
- WorkHistory Entity.
- WorkHistoriesController nếu có.
- EmployeesController.
- EmployeeInputService.
- OrgStructureHierarchyService.
- WorkdayAnalysisService.
- AttendanceCalculationService.
- Các Service và Command thực tế đang sử dụng work_histories.

Đọc implementation WorkHistories của HRM V2 sau Phase 6.10.

Xác định:

- Quan hệ Employee và WorkHistory.
- Ngày hiệu lực công tác.
- Đơn vị tổ chức theo từng thời điểm.
- Vị trí công việc theo từng thời điểm.
- Chức danh theo từng thời điểm.
- Các field ảnh hưởng đến phương thức tính công.
- Cách xác định bản ghi công tác hiệu lực tại một ngày.
- Cách xử lý nhân viên chưa có WorkHistory.
- Cách xử lý lịch sử tương lai.
- Cách xử lý bản ghi đã xóa.
- Cách xử lý nhiều bản ghi cùng thời điểm nếu có.

Mỗi quy tắc phải có source reference.

Không tự tạo quy tắc effective date mới.

Không tự cập nhật dữ liệu work_histories.

Không chỉnh sửa thuật toán tính công.

## 8. Employee Lifecycle and Attendance

Xác minh các fields thực tế của Employees được phân hệ chấm công sử dụng.

Kiểm tra:

- Employee ID.
- Employee code.
- Mã chấm công.
- Đơn vị tổ chức.
- Ngày vào làm.
- Ngày nghỉ việc.
- Trạng thái nhân viên.
- Phương thức tính công.
- Ca làm việc.
- Lịch làm việc.
- Các thiết lập nghỉ phép.
- Các thiết lập tăng ca.
- Các thiết lập trực.
- Các field có ảnh hưởng đến chấm công hoặc tiền lương.

Danh sách trên là định hướng khảo sát.

Không mặc định tất cả field đều tồn tại.

Lập mapping:

- Database field.
- Business meaning.
- Source reference.
- Consumer module.
- HRM V2 compatibility.
- Missing dependency.
- Test requirement.

Xác định source of truth giữa Employees và WorkHistories.

Không sử dụng thông tin đơn vị hiện tại để thay thế dữ liệu lịch sử nếu thuật toán V1 sử dụng WorkHistories theo ngày hiệu lực.

## 9. Data Integrity Review

Chuẩn bị các truy vấn read-only để kiểm tra:

- Employees và OrgStructures.
- Employees và WorkHistories.
- Employees và Users.
- Employees và Contracts.
- Contracts và AppendixContracts.
- Contracts và SalaryRanks.
- Contracts và SalaryRankDetails.
- Currency IDs trong Contracts và AppendixContracts.
- Các danh mục được Employee Profile tham chiếu.
- Các field liên quan đến Attendance.

Kiểm tra:

- Orphan references.
- Invalid IDs.
- NULL và 0 semantics.
- Soft-deleted references.
- Duplicate references theo business rules thực tế.
- Historical references.
- Missing lookup records.

Chỉ thực hiện truy vấn trên database local đã xác minh.

Chỉ báo cáo số lượng và loại vấn đề.

Không xuất dữ liệu nhân viên, tiền lương, hợp đồng hoặc thông tin ngân hàng thật vào logs và tài liệu.

Không tự sửa hoặc xóa dữ liệu không hợp lệ.

## 10. UI Standards Review

Đảm bảo các feedback từ Phase 6.10 và Phase 8.9 đã được ghi nhận thành quy chuẩn chung.

Rà soát:

- Cột Thao tác đặt đầu jqxGrid.
- Filter bố trí theo hàng ngang như Ethnics.
- Responsive layout.
- Control width 100% trong column tương ứng.
- Padding của Card và Tab Content.
- Khoảng cách giữa các controls.
- Date sử dụng JqxCommon.initDate.
- Dropdown sử dụng JqxCommon.
- OrgStructureTree Single và Multiple Selection.
- Employee Lookup dùng chung.
- Numeric và Money Formatting.
- Placeholder tiếng Việt.
- Không hiển thị -1, null hoặc undefined.
- Data-field binding.
- Modal Popup cho danh mục và Business CRUD đơn giản.
- Full-page Form cho nghiệp vụ phức tạp.
- Mỗi nghiệp vụ độc lập có màn hình riêng.

Không refactor hàng loạt các màn hình đã hoạt động.

Chỉ ghi nhận vào technical backlog đối với các lỗi UI không gây blocker.

Các lỗi bảo mật hoặc lỗi có nguy cơ làm sai dữ liệu phải được phân loại riêng, không trì hoãn một cách máy móc.

Cập nhật hrm-ui-standard.md và AGENTS.md nếu các quy tắc trên chưa được ghi nhận.

## 11. Attendance Source Inventory

Phân tích các module chấm công của HRM V1.

Kiểm tra những module thực tế tương ứng:

- Shifts.
- AttGradeTypes.
- AttGrades.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- AttendanceLogs.
- Attendances.
- EmployeeDuties.
- Các nghiệp vụ trực và ra trực.
- Các danh mục ngày lễ.
- Các cấu hình chấm công khác.
- Các Service phân tích ngày công.
- Các Service tính công.
- Các Commands đồng bộ dữ liệu máy chấm công.

Danh sách trên chỉ là phạm vi nhận diện ban đầu.

Xác minh tên chính xác từ source và schema.

Đối với từng module, ghi nhận:

- Controller.
- Table.
- Entity.
- Policy.
- Service.
- Command.
- Template.
- JavaScript.
- Database table.
- Permission.
- Dependencies.
- Business complexity.
- Migration priority.
- UI pattern.
- Algorithm dependencies.

Không triển khai code Attendance trong Phase 9.

## 12. Attendance Configuration Readiness

Chuẩn bị phạm vi Phase 10.

Khảo sát:

### Shifts

- Cấu hình ca làm việc.
- Giờ vào ca.
- Giờ ra ca.
- Ca qua ngày.
- Thời gian nghỉ giữa ca.
- Các thiết lập liên quan.

### AttGradeTypes

- Danh mục loại phương thức tính công.
- Các thuộc tính ảnh hưởng đến Attendance.

### AttGrades

- Phương thức tính công.
- Quy tắc vào trễ.
- Quy tắc ra sớm.
- Quy tắc thời gian làm việc.
- Các thông số được thuật toán tính công sử dụng.

### Các danh mục khác

- Ngày lễ.
- Loại nghỉ phép.
- Loại tăng ca.
- Các cấu hình được xác minh từ HRM V1.

Không tự suy đoán tên field hoặc công thức.

Xác định chính xác module nào cần triển khai ở Phase 10 và module nào thuộc Phase 11, 12 hoặc 13.

## 13. Attendance Algorithm Preservation

Phân tích cấu trúc thuật toán đang hoạt động trong HRM V1.

Xác định:

- Entry points.
- Các Controller actions.
- Services.
- Commands.
- Input tables.
- Intermediate tables.
- Output tables.
- Business enums.
- Date and time handling.
- Transaction boundaries.
- Quy tắc tính công theo nhân viên.
- Quy tắc tính công theo đơn vị.
- Quy tắc lấy lịch làm việc.
- Quy tắc lấy phương thức tính công.
- Quy tắc áp dụng WorkHistories.
- Các dependency từ source C# nếu đã được chuyển đổi trước đây.

Chỉ lập tài liệu kiến trúc và dependencies.

Không viết lại thuật toán.

Không tối ưu hoặc thay đổi công thức trong Phase này.

Mục tiêu các Phase sau là chuyển đổi với kết quả tương đương HRM V1 trước khi thực hiện bất kỳ cải tiến nào.

## 14. Attendance Synchronization Safety

Kiểm tra các Commands và Service đồng bộ chấm công.

Xác định:

- Nguồn SQL Server.
- Database MySQL đích.
- Dữ liệu máy chấm công.
- Employee mapping.
- Quy tắc chống trùng.
- Incremental synchronization.
- Scheduler.
- Logging.
- Error handling.

Không hiển thị credentials hoặc thông tin kết nối nhạy cảm.

Không kết nối nguồn SQL Server production để thử nghiệm nếu chưa được phép.

Không tự chạy Commands đồng bộ.

Không tự kích hoạt Scheduler.

Không cho HRM V1 và HRM V2 đồng thời ghi dữ liệu đồng bộ vào cùng database nếu chưa đánh giá và phê duyệt.

Chỉ chuẩn bị tài liệu cho các Phase Attendance.

## 15. Testing Strategy

Chuẩn bị chiến lược kiểm thử chấm công cho Phase 10 đến Phase 16.

Các nhóm test cần khảo sát:

- Ca làm việc thông thường.
- Ca làm việc qua ngày.
- Ngày nghỉ.
- Ngày lễ.
- Đi trễ.
- Về sớm.
- Thiếu lượt chấm công.
- Nhiều lượt chấm công trong ngày.
- Nhân viên thay đổi đơn vị giữa kỳ.
- Nhân viên thay đổi ca.
- Nhân viên thay đổi phương thức tính công.
- Nghỉ phép.
- Tăng ca.
- Trực và ra trực.
- Ngày vào làm và ngày nghỉ việc.
- Tính công lại.
- Dữ liệu chấm công trùng.

Các expected results phải lấy từ nghiệp vụ HRM V1 đã xác minh.

Không tự tạo expected results dựa trên suy đoán.

Sử dụng synthetic fixtures.

Không sử dụng dữ liệu nhân viên thật trong test fixtures.

Chuẩn bị phương pháp đối soát HRM V1 và HRM V2 trong tương lai.

Không chạy tính công trên database hrm.

## 16. Checkpoints

Checkpoint 1 — Employee Records Review:

- Review các module Phase 0 đến Phase 8.9.
- Xác định nghiệp vụ nhân sự còn thiếu.
- Cập nhật module inventory.

Checkpoint 2 — WorkHistories and Data Dependencies:

- Review WorkHistories.
- Employee Lifecycle.
- Organization dependencies.
- Contract dependencies.
- Data integrity.

Checkpoint 3 — Attendance Inventory:

- Phân tích các module chấm công.
- Mapping database.
- Mapping dependencies.
- Phân chia Phase 10 đến Phase 15.

Checkpoint 4 — Attendance Testing Strategy:

- Xác định test cases.
- Xác định phương pháp đối soát V1 và V2.
- Xác định các rủi ro về thuật toán và dữ liệu.

Checkpoint 5 — Final Readiness:

- Tổng kết Employee Management.
- Cập nhật tài liệu.
- Xác định phạm vi chính xác Phase 10.
- Báo cáo các blocker còn tồn tại.

Cập nhật migration-progress.md sau mỗi checkpoint.

Không thực hiện lại checkpoint đã hoàn thành nếu phiên làm việc bị gián đoạn.

## 17. Documentation

Tạo hoặc cập nhật:

- docs/migration/phase-09-employee-records-review.md.
- docs/migration/phase-10-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/business/attendance-architecture.md.
- docs/business/attendance-calculation-dependencies.md.
- docs/testing/attendance-regression-plan.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/development/hrm-ui-standard.md.
- AGENTS.md nếu cần.

Không tạo tài liệu trùng lặp nếu đã có tài liệu tương đương.

Mỗi tài liệu phải phản ánh source và schema thực tế.

## 18. Regression Testing

Chạy các kiểm thử ngoại tuyến hiện có.

Kiểm tra hồi quy:

- System Core.
- Master Data.
- OrgStructures.
- Employees.
- WorkHistories.
- Employee Documents.
- Rewards.
- Disciplines.
- Contracts.
- AppendixContracts.
- Currencies.
- OptionService.
- Các Common liên quan.

Chỉ chạy test có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không chạy test ghi dữ liệu trên database hrm.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

Không đánh dấu PASS cho những nội dung chưa thực hiện.

## 19. Constraints

Phase 9 ưu tiên analysis, review và documentation.

- Không triển khai lại Rewards.
- Không triển khai lại Disciplines.
- Không thực hiện lại Phase 8.
- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi schema database.
- Không import lại dữ liệu.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự sửa dữ liệu nhân viên.
- Không tự sửa lịch sử công tác.
- Không refactor hàng loạt module đã hoàn thành.
- Không tạo Common trùng lặp.
- Không viết lại thuật toán tính công.
- Không chạy Scheduler.
- Không chạy đồng bộ chấm công.
- Không chạy tính công.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Nếu phát hiện lỗi code nghiêm trọng cần sửa, lập danh sách đề xuất và phạm vi ảnh hưởng trước khi thực hiện.

## 20. Báo cáo cuối Phase

Báo cáo:

1. Tổng số module nhân sự đã triển khai.
2. Các module còn thiếu.
3. Các module chỉ cần lookup.
4. Các module không cần triển khai.
5. Các blocker còn tồn tại.
6. Kết quả review WorkHistories.
7. Kết quả Employee Lifecycle Review.
8. Kết quả Data Integrity Review.
9. Các dependency bắt buộc cho Attendance.
10. Danh sách module Attendance thực tế.
11. Các thuật toán cần bảo toàn.
12. Các Commands và integration cần chuyển đổi.
13. Kế hoạch kiểm thử đối soát HRM V1 và HRM V2.
14. Kết quả PHPUnit.
15. Các kiểm thử chưa thực hiện.
16. Danh sách file thay đổi.
17. Phạm vi chính xác Phase 10.
18. Readiness status.

Nếu không có blocker nghiêm trọng, đánh dấu:

READY_FOR_PHASE_10.

Dừng lại sau Phase 9.

Không tự chuyển sang Phase 10.

# Phase 10 — Attendance Configuration

## 1. Bối cảnh

HRM V2 đã triển khai các Phase quản lý nhân sự, bao gồm:

- Application Foundation.
- Existing Database Integration.
- Master Data Management.
- Organization Management.
- Employee Management.
- WorkHistories.
- Employee Documents.
- Rewards và Disciplines.
- Contracts và AppendixContracts.
- Currency Integration.

Tiếp tục Phase 10 — Attendance Configuration.

Kiểm tra kết quả Phase 9 và trạng thái READY_FOR_PHASE_10 trước khi triển khai.

Không thực hiện lại các Phase trước.

Mục tiêu là chuyển đổi toàn bộ cấu hình chấm công cần thiết từ HRM V1 sang HRM V2, bảo toàn nghiệp vụ và chuẩn hóa kiến trúc, giao diện.

Nguyên tắc: Migration First, Optimization Later.

Chưa triển khai thuật toán tính công trong Phase này.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa source HRM V2.

Không chỉnh sửa HRM V1 và Application Starter.

## 3. Tài liệu bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/employee-profile-standard.md.
- docs/development/contract-form-standard.md.
- docs/development/organization-tree-standard.md.
- docs/migration/phase-09-employee-records-review.md.
- docs/migration/phase-10-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/business/attendance-architecture.md.
- docs/business/attendance-calculation-dependencies.md.
- docs/business/work-history-management.md.
- docs/testing/attendance-regression-plan.md.
- docs/migration/module-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Ưu tiên sử dụng kết quả phân tích Phase 9.

Không phân tích lại toàn bộ source nếu đã có tài liệu đầy đủ.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Phase 9 readiness.
- Các blocker còn tồn tại.
- Các dependency chưa hoàn thành.
- Kết quả PHPUnit mới nhất.
- Technical backlog.
- Các Common hiện có.
- OrgStructureTree.
- Employee Lookup.
- JqxCommon.
- OptionService.

Nếu Phase 9 chưa hoàn thành review, xác minh các dependency trực tiếp của Phase 10 trước khi tiếp tục.

Nếu có blocker nghiêm trọng về schema, bảo mật hoặc tính toàn vẹn dữ liệu, báo cáo và dừng phần triển khai bị ảnh hưởng.

Không ghi đè các thay đổi hiện tại.

## 5. Phạm vi triển khai

### Phase 10.1 — Attendance Configuration Analysis

### Phase 10.2 — AttGradeTypes

### Phase 10.3 — Shifts

### Phase 10.4 — AttGrades

### Phase 10.5 — Holidays

### Phase 10.6 — LeaveTypes

### Phase 10.7 — Additional Attendance Configuration

### Phase 10.8 — Acceptance Testing

Xác minh tên module và bảng thực tế từ HRM V1.

Các module chính bắt buộc khảo sát:

- AttGradeTypes.
- Shifts.
- AttGrades.
- LeaveTypes.

Holidays và các module bổ sung chỉ triển khai nếu có nghiệp vụ tương ứng.

Không tự tạo bảng hoặc workflow mới chỉ dựa trên tên module dự kiến.

Rosters và OrgRosters thuộc Phase 11.

LeaveDays và Overtimes thuộc Phase 12.

Duty Management thuộc Phase 13.

Workday Analysis thuộc Phase 14.

Attendance Calculation thuộc Phase 15.

Không triển khai trước các Phase này.

## 6. HRM V1 Source Analysis

Đọc source HRM V1 liên quan đến từng module:

- Controller.
- Table.
- Entity.
- Policy.
- Service.
- Templates.
- Form Elements.
- JavaScript.
- Routes.
- Menu.
- Permission.
- OptionService.
- Database DDL.

Đọc thêm các Service và Command tính công đang sử dụng dữ liệu cấu hình.

Xác định:

- Fields.
- Grid columns.
- Search filters.
- Form controls.
- Validation.
- Default values.
- Unique rules.
- Business enums.
- Audit fields.
- Soft delete.
- Reference checks.
- Associations.
- Algorithm dependencies.

Mỗi quy tắc nghiệp vụ quan trọng phải có source reference gồm đường dẫn file và tên method.

Không suy đoán ý nghĩa field từ tên database column.

## 7. Database Compatibility

Sử dụng trực tiếp database hrm hiện tại.

Giữ nguyên:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Nullable.
- Default values.
- Indexes.
- Precision và scale.
- Audit fields.
- Soft-delete semantics.
- Business enums.
- ID danh mục.
- Quan hệ dữ liệu.

Kiểm tra từng bảng có sử dụng audit actor dạng chuỗi hay ID.

Kiểm tra is_deleted = NULL có được xem là bản ghi còn hiệu lực không.

Không tự thêm unique constraint.

Không tự thêm foreign key.

Không đổi kiểu TIME, DATE hoặc DATETIME sang kiểu dữ liệu khác.

Nếu schema lưu thời gian bằng VARCHAR, số phút hoặc kiểu dữ liệu khác, bảo toàn semantics thực tế.

Không import lại database.

Nếu cần thay đổi schema, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 8. Attendance Configuration Field Mapping

Lập mapping đầy đủ fields của các module cấu hình chấm công.

Đối với mỗi field, ghi nhận:

- Database column.
- Data type.
- Nullable.
- Default value.
- Label.
- Business meaning.
- Form control.
- Required.
- Validation.
- Unit.
- Option source.
- Editable.
- System-managed.
- Algorithm consumer.
- Source reference.

Đặc biệt xác định các đơn vị:

- Phút.
- Giờ.
- Ngày.
- Công.
- Hệ số.
- Tỷ lệ.
- Boolean.
- Thời điểm trong ngày.
- Khoảng thời gian.

Không nhầm lẫn giá trị giờ với số phút.

Không tự chuyển đổi hệ số hoặc tỷ lệ phần trăm.

Không bỏ field đang được thuật toán V1 sử dụng.

Tạo tài liệu:

docs/migration/attendance-configuration-field-mapping.md.

## 9. Phase 10.2 — AttGradeTypes

Triển khai màn hình Loại phương thức tính công.

Tham chiếu trực tiếp module AttGradeTypes của HRM V1.

Tạo hoặc hoàn thiện:

- AttGradeTypesController.
- AttGradeTypesTable.
- AttGradeType Entity.
- AttGradeTypesTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Permission.
- Menu.
- Tests.

Sử dụng Standard CRUD Pattern từ Ethnics.

Yêu cầu:

- Màn hình danh sách độc lập.
- Cột Thao tác đặt đầu jqxGrid.
- Filter ngang.
- Thêm mới bằng Modal Popup.
- Chỉnh sửa bằng Modal Popup.
- Validation theo schema thực tế.
- Soft delete.
- Audit.
- Reference checks.

Xác định các thuộc tính AttGradeTypes được AttGrades và thuật toán tính công sử dụng.

Không coi tất cả fields là dữ liệu mô tả thông thường.

Không tự thay đổi ID hoặc enum.

Kiểm tra điều kiện chặn xóa khi còn AttGrades hoặc dữ liệu liên quan tham chiếu.

## 10. Phase 10.3 — Shifts

Triển khai màn hình Quản lý ca làm việc.

Tạo hoặc hoàn thiện:

- ShiftsController.
- ShiftsTable.
- Shift Entity.
- ShiftsTablePolicy.
- Templates.
- Form Elements.
- JavaScript.
- Permission.
- Menu.
- Tests.
- Service nếu thực sự cần thiết.

Đọc đầy đủ Shifts của HRM V1.

Xác định chính xác các fields liên quan đến:

- Mã ca.
- Tên ca.
- Giờ bắt đầu.
- Giờ kết thúc.
- Thời gian nghỉ.
- Thời lượng làm việc.
- Ca qua ngày.
- Khoảng nhận dữ liệu chấm công.
- Giờ tăng ca.
- Ngày công.
- Các thông số khác theo schema thực tế.

Danh sách trên chỉ là định hướng khảo sát.

Không tự thêm fields chưa tồn tại.

Bảo toàn toàn bộ cấu hình mà Workday Analysis và Attendance Calculation đang sử dụng.

### Giao diện

- Màn hình danh sách độc lập.
- jqxGrid.
- Cột Thao tác đầu Grid.
- Filter ngang như Ethnics.
- Thêm và sửa bằng Modal Popup nếu form phù hợp.
- Nếu form có nhiều nhóm cấu hình, sử dụng Full-page Form theo Employees hoặc Contracts.
- Giải thích lựa chọn trong báo cáo cuối Phase.

Không tạo giao diện quá nhiều card lồng nhau.

Không để nội dung nằm sát mép.

## 11. Shift Time Handling

Đây là phần nghiệp vụ quan trọng.

Phải xác minh cách HRM V1 lưu và xử lý thời gian ca làm việc.

Kiểm tra:

- Ca trong cùng một ngày.
- Ca qua ngày.
- Giờ bắt đầu bằng giờ kết thúc.
- Ca có thời gian nghỉ.
- Ca không có thời gian nghỉ.
- Thời gian nghỉ qua ngày nếu có.
- Giá trị thời gian NULL.
- Giá trị 00:00.
- Giá trị thời gian bằng 0.
- Giây và phút.
- Format lưu database.
- DateTime conversion.

Không mặc định giờ bắt đầu luôn nhỏ hơn giờ kết thúc.

Ví dụ ca 22:00 đến 06:00 phải được xử lý theo quy tắc ca qua ngày thực tế của V1.

Không tự coi hai mốc thời gian bằng nhau là ca 0 giờ hoặc 24 giờ nếu chưa xác minh.

Không tự thay đổi công thức tính thời lượng ca.

Nếu V1 có tính thời lượng ca từ các thông số cấu hình, bảo toàn chính xác công thức.

Nếu thời lượng được nhập thủ công, không tự ghi đè bằng công thức mới.

Bảo toàn timezone và cách xử lý ngày làm việc hiện tại.

## 12. Time Control Standards

Kiểm tra Common controls hiện tại.

Đối với field DATE, sử dụng JqxCommon.initDate.

Đối với field DATETIME, sử dụng JqxCommon với cấu hình phù hợp.

Đối với field chỉ nhập TIME:

- Kiểm tra JqxCommon có hỗ trợ Time Input hoặc jqxDateTimeInput chế độ giờ hay không.
- Ưu tiên tái sử dụng helper hiện có.
- Không sử dụng Date Picker thông thường cho trường giờ làm việc.
- Không làm phát sinh ngày hiện tại trong giá trị TIME.
- Hiển thị HH:mm hoặc HH:mm:ss tùy nghiệp vụ.
- Serialization phải đúng format backend và database.

Nếu Common chưa có Time Control phù hợp, chỉ bổ sung một helper dùng chung tối thiểu.

Không tạo DateTime library mới.

Kiểm tra Add, Edit, Reset, Clear và Nullable.

Bảo toàn phần giây nếu nghiệp vụ sử dụng.

## 13. Phase 10.4 — AttGrades

Triển khai màn hình Phương thức tính công.

Đây là module trọng tâm cùng Shifts.

Đọc toàn bộ AttGrades của HRM V1.

Tạo hoặc hoàn thiện:

- AttGradesController.
- AttGradesTable.
- AttGrade Entity.
- AttGradesTablePolicy.
- Templates.
- Form Elements.
- JavaScript.
- Permission.
- Menu.
- Tests.
- Service nếu có nghiệp vụ cần tách riêng.

Xác định chính xác quan hệ với:

- AttGradeTypes.
- Employees.
- WorkHistories.
- OrgStructures.
- Shifts.
- Rosters.
- OrgRosters.
- Các cấu hình chấm công khác.

Không tạo association nếu chưa xác minh schema.

Đối với tất cả fields trong AttGrades, xác định Service hoặc thuật toán sử dụng field đó.

Không chỉ chuyển đổi CRUD mà bỏ qua ý nghĩa cấu hình.

## 14. AttGrades Business Rules

Khảo sát các nhóm thông số thực tế:

### Thông tin chung

- Mã phương thức.
- Tên phương thức.
- Loại phương thức tính công.
- Trạng thái.

### Thời gian làm việc

- Thời gian làm việc chuẩn.
- Thời gian nghỉ.
- Thời gian tối thiểu.
- Các khoảng thời gian liên quan.

### Đi trễ và về sớm

- Dung sai.
- Các mốc giới hạn.
- Quy tắc xử lý.
- Các giá trị cấu hình liên quan.

### Công và tăng ca

- Hệ số.
- Quy tắc làm tròn.
- Số công.
- Các thông số thời gian.
- Các điều kiện liên quan đến tăng ca.

### Các quy định khác

- Ngày nghỉ.
- Ngày lễ.
- Thiếu lượt chấm công.
- Các cấu hình đặc thù thực tế.

Chỉ triển khai những fields và quy tắc tồn tại trong HRM V1.

Không tự xây dựng công thức mới.

Không tự bổ sung quy tắc đi trễ, về sớm hoặc tăng ca.

Không thay đổi giá trị mặc định chỉ vì thấy quy tắc hiện tại chưa tối ưu.

Nếu phát hiện điểm bất hợp lý, ghi technical backlog và yêu cầu xác nhận nghiệp vụ.

## 15. AttGrades Algorithm Dependencies

Đọc các thành phần thực tế của HRM V1 sử dụng AttGrades:

- CalculateAttendanceService hoặc Service tương ứng.
- WorkdayAnalysisService.
- AttendanceLegacyGrade.
- AttendanceLegacyRoster.
- AttendanceCalculationService nếu tồn tại.
- Các Commands tính công.
- Các Service liên quan.

Kiểm tra chính xác tên file và method.

Lập bảng dependency:

- AttGrade field.
- Consumer class.
- Consumer method.
- Đơn vị dữ liệu.
- Điều kiện sử dụng.
- Giá trị mặc định khi NULL.
- Ảnh hưởng đến kết quả tính công.

Không sửa thuật toán trong Phase này.

Mục tiêu là đảm bảo dữ liệu được tạo và chỉnh sửa từ màn hình AttGrades V2 vẫn tương thích với thuật toán V1.

## 16. AttGrades Form Layout

Nếu form đơn giản, sử dụng Modal Popup theo các module Business CRUD.

Nếu form có nhiều thông số cấu hình, ưu tiên Full-page Form.

Tham khảo giao diện HRM V1 kết hợp Design System HRM V2.

Có thể tổ chức thành các section:

- Thông tin chung.
- Quy định thời gian làm việc.
- Quy định đi trễ và về sớm.
- Quy định tính công.
- Quy định tăng ca.
- Các cấu hình khác.

Tên section và số lượng fields dựa trên nghiệp vụ thực tế.

Yêu cầu:

- Padding đầy đủ.
- Control không nằm sát mép.
- Label rõ ràng.
- Hiển thị đơn vị phút, giờ, công hoặc tỷ lệ nếu đã xác minh.
- Required indicators.
- Responsive layout.
- Chiều cao controls đồng nhất.
- Validation messages.
- Không lồng quá nhiều Card.
- Không tạo tab không cần thiết.

Bảo toàn dữ liệu khi chuyển tab hoặc section.

Sử dụng chung form giữa Add và Edit.

## 17. Phase 10.5 — Holidays

Xác minh module quản lý ngày lễ thực tế của HRM V1.

Kiểm tra bảng, tên Controller và nghiệp vụ.

Nếu tồn tại chức năng quản lý ngày lễ, triển khai màn hình độc lập theo Standard CRUD hoặc Business CRUD phù hợp.

Khảo sát:

- Tên ngày lễ.
- Ngày lễ.
- Khoảng thời gian.
- Năm áp dụng.
- Phạm vi áp dụng.
- Công ty hoặc đơn vị nếu có.
- Loại ngày nghỉ.
- Trạng thái.
- Hệ số hoặc quy định liên quan nếu có.

Không tự bổ sung quy tắc pháp lý hoặc ngày lễ mới.

Không tự tạo lịch ngày lễ cho các năm.

Không tự sửa kết quả tính công.

Kiểm tra cách thuật toán HRM V1 nhận diện ngày lễ.

Bảo toàn nghiệp vụ ngày lễ theo từng thời điểm.

Sử dụng JqxCommon.initDate.

Thêm và chỉnh sửa bằng Modal Popup nếu phù hợp.

Nếu HRM V1 không có module này hoặc thuộc phạm vi khác, ghi NOT_APPLICABLE hoặc FUTURE_MODULE.

## 18. Phase 10.6 — LeaveTypes

Triển khai màn hình Loại nghỉ phép.

Tham chiếu nghiệp vụ LeaveTypes của HRM V1.

Kiểm tra bảng leave_types và schema thực tế.

Tạo hoặc hoàn thiện:

- LeaveTypesController.
- LeaveTypesTable.
- LeaveType Entity.
- LeaveTypesTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript.
- Permission.
- Menu.
- Tests.

Sử dụng Standard CRUD Pattern.

Khảo sát các thuộc tính thực tế ảnh hưởng đến:

- Loại nghỉ phép.
- Nghỉ hưởng lương.
- Nghỉ không hưởng lương.
- Ký hiệu chấm công.
- Số công.
- Phép năm.
- Điều kiện áp dụng.
- Các thuộc tính nghiệp vụ khác.

Không tự thêm loại nghỉ phép hoặc thay đổi business enum.

Không tự xây dựng công thức tính phép năm.

Không tự khởi tạo số ngày phép cho nhân viên.

Không triển khai LeaveDays trong Phase 10.

Xác định rõ các fields LeaveTypes được sử dụng trong LeaveDays, Attendances và thuật toán tính công.

Kiểm tra điều kiện xóa khi còn dữ liệu tham chiếu.

## 19. Phase 10.7 — Additional Attendance Configuration

Dựa vào attendance-module-inventory.md và source HRM V1 để xác định cấu hình còn thiếu.

Khảo sát:

- Loại tăng ca.
- Ký hiệu chấm công.
- Loại ngày làm việc.
- Các cấu hình tham số tính công.
- Các danh mục được thuật toán V1 sử dụng.

Không mặc định tất cả nhóm trên đều có bảng hoặc màn hình riêng.

Nếu nghiệp vụ sử dụng enum cố định trong code, bảo toàn enum và cách sử dụng hiện tại.

Phân loại từng dependency:

- EXISTING.
- STANDARD_CRUD_REQUIRED.
- LOOKUP_ONLY.
- BUSINESS_CONFIGURATION.
- FUTURE_MODULE.
- NEEDS_BUSINESS_CONFIRMATION.

Chỉ triển khai những cấu hình thực sự cần trước Phase 11 và Phase 12.

Không mở rộng sang lịch làm việc hoặc nghiệp vụ đăng ký tăng ca.

## 20. Historical Data and Configuration Changes

Cấu hình chấm công có thể ảnh hưởng đến kết quả tính công trong quá khứ.

Kiểm tra cách HRM V1 xử lý khi thay đổi:

- Giờ vào ca.
- Giờ ra ca.
- Thời gian nghỉ.
- Phương thức tính công.
- Hệ số.
- Loại nghỉ phép.
- Ngày lễ.
- Các tham số liên quan.

Xác định:

- V1 sử dụng cấu hình hiện tại hay theo thời điểm hiệu lực.
- Có lưu lịch sử cấu hình hay không.
- Có khóa cấu hình đã được sử dụng hay không.
- Có cho phép sửa cấu hình trong kỳ đã tính công hay không.

Không tự tạo cơ chế versioning hoặc bảng lịch sử mới.

Không tự cập nhật WorkHistories, Rosters hoặc Attendances khi chỉnh sửa cấu hình.

Không tự chạy tính công lại.

Nếu phát hiện việc sửa cấu hình có thể ảnh hưởng kỳ công quá khứ, báo cáo rõ và đề xuất biện pháp xử lý để người dùng xác nhận.

## 21. Controller, Table, Entity và Policy

Tuân thủ kiến trúc HRM V2 hiện tại.

Tái sử dụng:

- AppController helpers.
- CrudTablePolicy.
- PermissionService.
- JSON Response Contract.
- Audit helpers.
- Validation helpers.

Bảo toàn:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Input filtering.
- Entity accessibility.
- Validation.
- Duplicate handling.
- Soft delete.
- Reference checks.
- Error handling.

Không cho client tự chỉnh sửa:

- Primary key.
- Audit fields.
- Soft-delete state.
- System-managed fields.

Không ghi đè fields không được gửi.

Sử dụng manual transaction khi thao tác liên quan nhiều bảng.

Không tạo Service riêng cho CRUD đơn giản nếu không cần thiết.

Không tạo BaseCrudController mới.

Không tạo Generic CRUD Engine.

Không tạo Shared Core Plugin.

## 22. UI Standards

Áp dụng toàn bộ quy chuẩn đã thống nhất trong Phase 6.10, Phase 7 và Phase 8.9.

- Mỗi nghiệp vụ có màn hình độc lập.
- Cột Thao tác đặt đầu jqxGrid.
- Pinned Action Column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Desktop rộng ưu tiên 3–4 controls mỗi hàng.
- Responsive layout.
- Controls width 100% trong grid column.
- Card và Tab Content có padding phù hợp.
- Date sử dụng JqxCommon.initDate.
- Time sử dụng Common Time Control phù hợp.
- Dropdown sử dụng JqxCommon.
- OptionService dùng chung.
- OrgStructureTree dùng chung nếu cần.
- Employee Lookup dùng chung nếu cần.
- Placeholder tiếng Việt.
- Không hiển thị -1, null hoặc undefined.
- Data-field binding.
- Không tạo hidden input dư thừa.
- Danh mục thêm/sửa bằng Popup.
- Form cấu hình phức tạp sử dụng Full-page nếu phù hợp.

Không sao chép nguyên CSS HRM V1.

Không tạo Common trùng lặp.

## 23. OptionService

Rà soát và hoàn thiện các options phục vụ Attendance:

- AttGradeTypes.
- AttGrades.
- Shifts.
- LeaveTypes.
- Holidays nếu cần.
- Các cấu hình bổ sung đã xác minh.

Bảo toàn:

- ID.
- Code.
- Tên.
- Thứ tự.
- Trạng thái hiệu lực.
- Soft-delete semantics.
- Các điều kiện phụ thuộc.

Kiểm tra các dropdown đã sử dụng trong Employees và WorkHistories.

Nếu trước đây Employees chỉ lưu hoặc hiển thị ID cấu hình chấm công do thiếu lookup, bổ sung lookup phù hợp mà không thiết kế lại toàn bộ Employee Profile.

Hỗ trợ hiển thị lựa chọn lịch sử khi Edit.

Không tạo API lookup trùng lặp.

Không để API lookup vượt phạm vi dữ liệu được phép truy cập.

## 24. Reference Checks

Kiểm tra điều kiện xóa từng cấu hình.

Đặc biệt kiểm tra:

- AttGradeTypes đang được AttGrades tham chiếu.
- Shifts đang được Rosters hoặc OrgRosters tham chiếu.
- AttGrades đang được Employees hoặc WorkHistories tham chiếu.
- LeaveTypes đang được LeaveDays tham chiếu.
- Các quan hệ khác theo schema thực tế.

Không xóa dây chuyền.

Không hard delete nếu nghiệp vụ V1 sử dụng soft delete.

Không tự thay thế cấu hình đang được tham chiếu bằng cấu hình mặc định.

Bảo toàn các quy tắc chặn xóa đã xác minh từ V1.

Nếu phát hiện nguy cơ mất dữ liệu lịch sử chưa được bảo vệ, ghi nhận và đề xuất hướng xử lý.

## 25. Permissions

Đối chiếu permission codes hiện tại của HRM V1 và HRM V2.

Các prefix dự kiến:

- att_grade_types.
- shifts.
- att_grades.
- holidays.
- leave_types.

Các action CRUD tương ứng:

- view.
- create.
- edit.
- delete.

Xác minh prefix thực tế trước khi triển khai.

Không tự đổi permission code hoặc ID hiện tại.

Không tạo permission trùng.

Không tự cấp quyền.

Nếu thiếu permission, chuẩn bị SQL patch tổng hợp riêng cho Phase 10.

Patch phải có thể chạy lặp an toàn và chỉ bổ sung mã còn thiếu.

Không tự thực thi SQL patch.

Kiểm tra quyền phía UI, Controller, Policy và API.

## 26. Menu và Routing

Tham chiếu cấu trúc menu HRM V1 và tài liệu menu HRM V2.

Tổ chức nhóm menu phù hợp, dự kiến:

Chấm công / Cấu hình

- Ca làm việc.
- Loại phương thức tính công.
- Phương thức tính công.
- Ngày lễ nếu có.
- Loại nghỉ phép.
- Các cấu hình đã xác minh.

Mỗi module là một menu item riêng.

Không gộp tất cả cấu hình vào cùng một màn hình nhiều Tab.

Không tạo menu cho lookup-only modules.

Không kích hoạt menu dẫn đến các module Phase 11–15 chưa được triển khai.

## 27. Checkpoint Implementation

### Checkpoint 1 — Configuration Analysis

- Review Phase 9.
- Xác minh schema.
- Xác minh module thực tế.
- Field mapping.
- Algorithm dependencies.

### Checkpoint 2 — AttGradeTypes

- Backend.
- UI.
- Popup.
- Permission.
- Tests.

### Checkpoint 3 — Shifts

- Backend.
- UI.
- Time controls.
- Ca qua ngày.
- Validation.
- Reference checks.
- Tests.

### Checkpoint 4 — AttGrades

- Backend.
- UI.
- Field mapping.
- Algorithm dependencies.
- Validation.
- Reference checks.
- Tests.

### Checkpoint 5 — Holidays và LeaveTypes

- Xác minh phạm vi.
- Backend.
- UI.
- Date controls.
- Permission.
- Tests.

### Checkpoint 6 — Additional Configuration

- Kiểm tra danh mục còn thiếu.
- Hoàn thiện OptionService.
- Hoàn thiện dependencies cho Employees, WorkHistories và Phase 11.

### Checkpoint 7 — Acceptance Review

- Kiểm thử hồi quy.
- Browser tests nếu hỗ trợ.
- Hoàn thiện tài liệu.
- Chuẩn bị Phase 11.

Cập nhật migration-progress.md ngay sau từng checkpoint.

Nếu gặp Usage Limit hoặc context limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại các checkpoint đã hoàn thành.

Không tự commit hoặc push.

## 28. Testing

Bổ sung test cases cho từng module.

### Standard CRUD

- Danh sách.
- Tìm kiếm.
- Thêm mới.
- Chỉnh sửa.
- Validation.
- Duplicate handling.
- Audit.
- Soft delete.
- Reference checks.
- Permission.

### Shifts

- Ca thông thường.
- Ca qua ngày.
- Giá trị 00:00.
- Nullable time.
- Invalid time.
- Thời gian nghỉ.
- Ca có giờ bắt đầu và kết thúc bằng nhau.
- Bảo toàn format giờ.
- Bảo toàn phần giây nếu có.
- Không mất dữ liệu khi Edit.

### AttGrades

- AttGradeType hợp lệ.
- AttGradeType không hợp lệ.
- Numeric fields.
- Decimal precision.
- Giá trị 0.
- Giá trị NULL.
- Đơn vị phút và giờ.
- Boolean mapping.
- Giá trị mặc định.
- Bảo toàn cấu hình khi Edit.
- Validation theo business rules đã xác minh.

### Holidays và LeaveTypes

- Ngày hợp lệ.
- Ngày nullable nếu schema cho phép.
- Phạm vi thời gian.
- Business enums.
- Dữ liệu lịch sử.
- Ký hiệu chấm công nếu có.
- Reference checks.

### Frontend

- Action Column đầu Grid.
- Filter ngang.
- Popup.
- Full-page Form nếu sử dụng.
- Padding.
- Common Date Control.
- Common Time Control.
- Dropdown.
- Binding khi Edit.
- Reset.
- Validation.
- Save error.
- Loading.
- Refresh Grid.

### Regression

- System Core.
- Master Data.
- OrgStructures.
- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- Currencies.
- OptionService.
- Các Common bị ảnh hưởng.

Chạy toàn bộ PHPUnit ngoại tuyến.

Các test ghi dữ liệu chỉ chạy trên datasource test độc lập đã xác minh.

Không chạy test ghi dữ liệu trên database hrm.

Không sử dụng dữ liệu nhân viên thật làm fixtures.

Không chạy thuật toán tính công trên runtime.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

## 29. Documentation

Tạo hoặc cập nhật:

- docs/requirements/att-grade-types.md.
- docs/requirements/shifts.md.
- docs/requirements/att-grades.md.
- docs/requirements/leave-types.md.
- docs/requirements/holidays.md nếu có module tương ứng.
- docs/business/attendance-configuration.md.
- docs/business/shift-time-handling.md.
- docs/business/att-grade-algorithm-dependencies.md.
- docs/migration/attendance-configuration-field-mapping.md.
- docs/migration/phase-10-attendance-configuration-review.md.
- docs/migration/phase-11-readiness-review.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/development/hrm-ui-standard.md nếu bổ sung Common Time Control.

Không tạo tài liệu trùng lặp.

Mỗi business rule quan trọng phải có source reference.

## 30. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Không tự sửa cấu hình chấm công thật.
- Không tự tạo ca làm việc thật.
- Không tự tạo phương thức tính công thật.
- Không tự tạo lịch ngày lễ.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không thay đổi WorkHistories thật.
- Không cập nhật Rosters hoặc OrgRosters.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server.
- Không chạy phân tích ngày công.
- Không chạy tính công.
- Không thay đổi thuật toán tính công.
- Không triển khai LeaveDays.
- Không triển khai Overtimes.
- Không triển khai Payroll.
- Không tạo Shared Core Plugin.
- Không nâng cấp dependencies.
- Không tự commit hoặc push.

Chỉ triển khai phạm vi Phase 10.

## 31. Báo cáo cuối Phase

Báo cáo từng module:

- Module.
- Database table.
- URL.
- UI pattern.
- Business rules.
- Schema compatibility.
- Permission status.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

1. Phạm vi thực tế đã triển khai.
2. Kết quả AttGradeTypes.
3. Kết quả Shifts.
4. Kết quả AttGrades.
5. Kết quả Holidays nếu có.
6. Kết quả LeaveTypes.
7. Các cấu hình bổ sung.
8. Mapping các fields ảnh hưởng đến thuật toán.
9. Quy tắc xử lý ca qua ngày.
10. Các Common được tái sử dụng.
11. Common Time Control nếu được bổ sung.
12. OptionService methods.
13. Các dependencies của Employees và WorkHistories.
14. Các permission còn thiếu.
15. SQL patch nếu cần.
16. Danh sách file tạo mới.
17. Danh sách file chỉnh sửa.
18. Kết quả PHPUnit.
19. Kết quả browser tests.
20. Các kiểm thử chưa thực hiện.
21. Các vấn đề cần phê duyệt.
22. Rủi ro khi thay đổi cấu hình đối với kỳ công quá khứ.
23. Hướng dẫn người dùng nghiệm thu.
24. Điều kiện bắt đầu Phase 11.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu hoàn thành code nhưng chưa nghiệm thu runtime đầy đủ.

Dừng lại sau Phase 10.

Không tự chuyển sang Phase 11.

# Phase 11 — Roster Management

## 1. Bối cảnh

HRM V2 đã triển khai Phase 0 đến Phase 10, bao gồm:

- Application Foundation.
- Existing Database Integration.
- Master Data Management.
- Organization Management.
- Employee Management.
- WorkHistories.
- Employee Documents.
- Rewards và Disciplines.
- Contract Management.
- Currency Integration.
- Attendance Configuration.

Người dùng xác nhận Codex đã hoàn thành Phase 10.

Tiếp tục Phase 11 — Roster Management.

Mục tiêu là chuyển đổi nghiệp vụ quản lý lịch làm việc và phân bổ lịch làm việc theo đơn vị từ HRM V1 sang HRM V2.

Không thực hiện lại các Phase trước.

Nguyên tắc: Migration First, Optimization Later.

Không thay đổi thuật toán tính công.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa source HRM V2.

Không chỉnh sửa HRM V1 và Application Starter.

## 3. Tài liệu và source bắt buộc phải đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/business/work-history-management.md.
- docs/business/organization-hierarchy.md.
- docs/business/attendance-configuration.md.
- docs/business/shift-time-handling.md.
- docs/business/att-grade-algorithm-dependencies.md.
- docs/business/attendance-architecture.md.
- docs/migration/phase-10-attendance-configuration-review.md.
- docs/migration/phase-11-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-configuration-field-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.
- data/reference/hrm.sql.

Kiểm tra đường dẫn thực tế.

Ưu tiên sử dụng kết quả phân tích đã có.

Không đọc lại toàn bộ source nếu không cần thiết.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Kết quả Phase 10.
- Trạng thái Phase 11 readiness.
- Các module AttGradeTypes.
- AttGrades.
- Shifts.
- LeaveTypes.
- Các cấu hình bổ sung đã triển khai.
- OptionService.
- JqxCommon.
- OrgStructureTree.
- OrgStructureHierarchyService.
- Employees.
- WorkHistories.
- Kết quả PHPUnit mới nhất.
- Các vấn đề BLOCKED hoặc NEEDS_APPROVAL.

Không mặc định các module Phase 10 đã được nghiệm thu runtime chỉ vì code hoàn thành.

Nếu có blocker ảnh hưởng trực tiếp đến Rosters hoặc OrgRosters, báo cáo và dừng phần bị ảnh hưởng.

Không ghi đè các thay đổi hiện có.

## 5. Phạm vi Phase 11

### Phase 11.1 — Roster Analysis

### Phase 11.2 — Rosters

### Phase 11.3 — Roster Configuration

### Phase 11.4 — OrgRosters

### Phase 11.5 — Roster Effective Dates

### Phase 11.6 — Employee Integration

### Phase 11.7 — Attendance Dependencies

### Phase 11.8 — Acceptance Testing

Hai module trọng tâm:

- Rosters.
- OrgRosters.

Các bảng hoặc module chi tiết lịch làm việc chỉ triển khai nếu tồn tại và có nghiệp vụ tương ứng trong HRM V1.

Không tự tạo thêm chức năng xếp ca tự động.

Không tự phát triển lịch làm việc theo tháng hoặc Calendar View nếu HRM V1 chưa có yêu cầu tương ứng.

## 6. HRM V1 Source Analysis

Đọc đầy đủ source liên quan:

- RostersController.
- RostersTable.
- Roster Entity.
- RostersTablePolicy.
- OrgRostersController.
- OrgRostersTable.
- OrgRoster Entity.
- OrgRostersTablePolicy.
- Các Service xử lý lịch làm việc.
- Các bảng chi tiết lịch làm việc nếu có.
- Rosters Templates.
- OrgRosters Templates.
- Form Elements.
- JavaScript.
- OptionService.
- Routes.
- Menu.
- Permissions.
- Database schema.

Đọc thêm các thành phần đang sử dụng Rosters và OrgRosters:

- EmployeesController.
- EmployeesTable.
- WorkHistories.
- OrgStructures.
- OrgStructureHierarchyService.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- WorkdayAnalysisService.
- CalculateAttendanceService.
- AttendanceCalculationService nếu tồn tại.
- Các Commands liên quan.

Kiểm tra chính xác tên file và class thực tế.

Không tự suy đoán nghiệp vụ từ tên bảng.

Mỗi quy tắc nghiệp vụ quan trọng phải có source reference gồm đường dẫn file và tên method.

## 7. Database Compatibility

Sử dụng trực tiếp database hrm.

Đối chiếu schema thực tế của:

- rosters.
- org_rosters.
- shifts.
- att_grades.
- att_grade_types.
- employees.
- work_histories.
- org_structures.
- Các bảng lịch làm việc liên quan.

Bảo toàn:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Nullable.
- Default values.
- Indexes.
- Precision và scale.
- Audit fields.
- Soft-delete semantics.
- Business enums.
- ID hiện có.
- Quan hệ dữ liệu.
- Dữ liệu lịch sử.

Không tạo lại database.

Không import lại dữ liệu.

Không tự thêm foreign key.

Không tự thêm unique constraint.

Không tự tạo bảng roster_details, employee_rosters hoặc bảng lịch sử mới nếu schema hiện tại chưa có.

Nếu phát hiện cần thay đổi schema, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 8. Roster Field Mapping

Lập mapping đầy đủ tất cả fields của Rosters, OrgRosters và các bảng chi tiết thực tế.

Đối với từng field, ghi nhận:

- Database column.
- Datatype.
- Nullable.
- Default value.
- Business meaning.
- UI label.
- Form control.
- Required.
- Validation.
- Unit.
- Association.
- Option source.
- Editable.
- System-managed.
- Algorithm consumer.
- Source reference.

Đặc biệt xác định các fields được thuật toán tính công sử dụng.

Không loại bỏ field chỉ vì field đó chưa được hiển thị trên giao diện V1.

Không tự bổ sung field chưa tồn tại.

Tạo tài liệu:

docs/migration/roster-field-mapping.md.

## 9. Phase 11.2 — Rosters

Triển khai màn hình quản lý lịch làm việc độc lập.

Tạo hoặc hoàn thiện:

- RostersController.
- RostersTable.
- Roster Entity.
- RostersTablePolicy.
- Templates.
- Shared Form Element.
- JavaScript.
- Permission.
- Menu.
- Tests.

Tham khảo Rosters HRM V1 và các module Phase 10.

Xác định chính xác nghiệp vụ quản lý lịch làm việc.

Khảo sát:

- Mã lịch.
- Tên lịch.
- Loại lịch.
- Mô tả.
- Chu kỳ làm việc.
- Các ca làm việc.
- Ngày nghỉ.
- Thời gian hiệu lực.
- Trạng thái.
- Các thông tin cấu hình khác.

Danh sách trên chỉ là định hướng khảo sát.

Chỉ triển khai các fields thực tế.

Bảo toàn validation, default values và business rules V1.

Không tự thiết kế lại cấu trúc lịch làm việc.

## 10. Rosters — List Screen

Sử dụng giao diện chuẩn HRM V2.

Yêu cầu:

- Màn hình độc lập.
- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Action Column đặt đầu Grid.
- Pinned Action Column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Pagination.
- Loading State.
- Empty State.
- Permission-based actions.

Các cột và bộ lọc phải đối chiếu HRM V1.

Không tự bổ sung KPI.

Không tạo các thống kê chưa có yêu cầu.

Không hiển thị dữ liệu kỹ thuật thay cho tên nghiệp vụ.

Không tự bổ sung Export Excel nếu V1 hoặc requirements chưa yêu cầu.

## 11. Phase 11.3 — Roster Configuration

Phân tích chính xác cách HRM V1 tổ chức lịch làm việc.

Xác định lịch được lưu theo:

- Ngày trong tuần.
- Chu kỳ làm việc.
- Ngày cụ thể.
- Khoảng thời gian.
- Danh sách ca.
- Cấu trúc Master–Detail.
- Hoặc mô hình khác trong source thực tế.

Không mặc định lịch làm việc luôn có bảy ngày trong tuần.

Không mặc định mỗi ngày chỉ có một ca.

Không mặc định Chủ nhật là ngày nghỉ.

Nếu V1 sử dụng lịch theo tuần, có thể bố trí giao diện trực quan theo các ngày trong tuần.

Nếu V1 sử dụng chu kỳ hoặc mô hình khác, bảo toàn mô hình đó.

Nếu cấu hình được lưu trong nhiều bảng, xác định rõ quan hệ Master–Detail.

Không chuyển đổi cấu trúc lưu trữ sang JSON hoặc bảng mới.

Thêm và sửa bằng Modal Popup nếu form đơn giản.

Nếu có nhiều cấu hình hoặc danh sách chi tiết, sử dụng Full-page Form theo chuẩn Employees hoặc Contracts.

Ghi rõ quyết định UI trong báo cáo.

## 12. Roster and Shift Relationships

Phân tích quan hệ Rosters với Shifts.

Kiểm tra:

- Shift ID.
- Một lịch có thể có bao nhiêu ca.
- Một ngày có thể có bao nhiêu ca.
- Cách xác định ngày nghỉ.
- Cách xử lý ngày không có ca.
- Thứ tự ca.
- Ca qua ngày.
- Ca lịch sử.
- Ca đã xóa.
- Giá trị NULL.
- Giá trị 0.
- Các business enums liên quan.

Tái sử dụng Shifts đã hoàn thành tại Phase 10.

Không tạo module Shift mới.

Không tự thay đổi thông số ca.

Không tự tính lại giờ làm việc khi lưu Roster nếu nghiệp vụ V1 không thực hiện.

Không tự coi Shift ID bằng 0 là ngày nghỉ khi chưa xác minh.

## 13. Phase 11.4 — OrgRosters

Triển khai màn hình quản lý lịch làm việc đơn vị độc lập.

Tạo hoặc hoàn thiện:

- OrgRostersController.
- OrgRostersTable.
- OrgRoster Entity.
- OrgRostersTablePolicy.
- Templates.
- Shared Form Element.
- JavaScript.
- Menu.
- Permission.
- Tests.

Đọc nghiệp vụ OrgRosters của HRM V1.

Xác định chính xác:

- Đơn vị tổ chức.
- Roster.
- Ngày bắt đầu áp dụng nếu có.
- Ngày kết thúc nếu có.
- Thời điểm hiệu lực.
- Trạng thái.
- Công ty hoặc vùng nếu có.
- Các thông tin cấu hình khác.

Kiểm tra schema và associations thực tế.

Không tự tạo các fields ngày hiệu lực nếu bảng hiện tại không có.

Không tự tạo quy trình duyệt lịch làm việc.

Không tự thêm workflow phân ca hàng loạt.

## 14. OrgRosters — UI

Mỗi module là một màn hình quản lý riêng.

Không gộp Rosters và OrgRosters vào một màn hình nhiều Tab.

Yêu cầu:

- Danh sách jqxGrid.
- Cột Thao tác đặt đầu Grid.
- Bộ lọc bố trí ngang.
- Sử dụng Common Action Renderer.
- Filter đơn vị bằng OrgStructureTree.
- Filter lịch làm việc bằng JqxCommon.
- Date filters sử dụng JqxCommon.initDate nếu có.
- Thêm và sửa bằng Modal Popup nếu số lượng fields phù hợp.

Form Add và Edit sử dụng chung Form Element.

Không tạo CSS riêng nếu Common hiện tại đã đáp ứng.

Không để nội dung nằm sát mép Card hoặc Modal.

Kiểm tra giao diện trên desktop và các kích thước màn hình nhỏ hơn.

## 15. OrgStructureTree Integration

Tái sử dụng OrgStructureTree đã hoàn thiện trong Phase 6.10.

Không tạo thêm một Tree Dropdown riêng cho OrgRosters.

### Filter danh sách

- Multiple Selection nếu nghiệp vụ V1 hỗ trợ.
- Check All.
- Uncheck All.
- Check node cha tự check các descendants.
- Indeterminate state.
- Không mất lựa chọn khi Expand, Collapse hoặc Search.
- Không tạo duplicate IDs.
- Mở rộng descendants phía server theo semantics hiện tại.
- Kiểm tra data scope.

### Form thêm và chỉnh sửa

Nếu mỗi bản ghi OrgRoster chỉ lưu một đơn vị:

- Sử dụng Single Selection.
- Không Check All.
- Không cascading checkbox.
- Không lưu mảng ID vào field scalar.

Nếu HRM V1 có chức năng phân bổ lịch cho nhiều đơn vị trong một thao tác, phải đọc và bảo toàn nghiệp vụ thực tế.

Không tự tạo bản ghi OrgRoster cho toàn bộ descendants chỉ vì người dùng chọn node cha.

Phân biệt việc lựa chọn đơn vị và việc kế thừa lịch làm việc.

## 16. Organization Roster Inheritance

Đây là nghiệp vụ quan trọng cần xác minh.

Đọc các Service và thuật toán HRM V1 đang sử dụng OrgRosters.

Xác định:

- Đơn vị con có kế thừa lịch của đơn vị cha hay không.
- Cách tìm lịch của đơn vị cha.
- Thứ tự duyệt ancestors.
- Đơn vị con có lịch riêng thì xử lý thế nào.
- Nếu nhiều cấp cha có lịch thì lấy cấp nào.
- Nếu đơn vị không có lịch thì fallback ra sao.
- Cách xử lý tổ chức đã xóa.
- Cách xử lý dữ liệu cây không hợp lệ.

Nếu HRM V1 không hỗ trợ kế thừa lịch, không tự bổ sung.

Tái sử dụng OrgStructureHierarchyService hiện tại nếu phù hợp.

Không viết lại thuật toán duyệt cây nếu Common Service đã đáp ứng.

Không phát sinh N+1 queries không cần thiết.

Không để quan hệ vòng lặp gây infinite loop.

## 17. Phase 11.5 — Effective Date Rules

Phân tích cách HRM V1 quản lý lịch làm việc theo thời gian.

Nếu có ngày hiệu lực, xác minh:

- Ngày bắt đầu.
- Ngày kết thúc.
- Inclusive hoặc exclusive boundaries.
- Lịch chưa có hiệu lực.
- Lịch đang có hiệu lực.
- Lịch hết hiệu lực.
- Lịch tương lai.
- Nhiều bản ghi cùng ngày.
- Các khoảng thời gian chồng lấn.
- Khoảng thời gian không có lịch.
- Quy tắc chọn bản ghi.
- Trạng thái NULL hoặc 0.

Không tự cấm các khoảng thời gian chồng lấn nếu nghiệp vụ V1 có quy tắc ưu tiên riêng.

Không tự đóng lịch cũ khi thêm lịch mới nếu V1 chưa có quy tắc tương ứng.

Không tự sửa ngày hiệu lực của các bản ghi lịch sử.

Không tạo cơ chế versioning mới.

Bảo toàn cách xác định bản ghi theo ngày tính công.

## 18. Phase 11.6 — Employees và WorkHistories

Phân tích mối quan hệ:

- Employees.
- WorkHistories.
- Rosters.
- OrgRosters.
- Shifts.
- AttGrades.

Xác định chính xác field nào lưu:

- Đơn vị hiện tại.
- Đơn vị theo thời điểm.
- Lịch làm việc riêng.
- Lịch làm việc theo đơn vị.
- Ca làm việc.
- Phương thức tính công.

Không mặc định tất cả các field trên đều tồn tại.

Xác định cách HRM V1 lấy lịch làm việc của một nhân viên tại ngày D.

Kiểm tra:

- Nhân viên mới.
- Nhân viên chưa có WorkHistory.
- Nhân viên chuyển đơn vị.
- Nhân viên có lịch làm việc riêng nếu V1 hỗ trợ.
- Nhân viên nghỉ việc.
- Nhân viên thay đổi ca.
- Nhân viên thay đổi phương thức tính công.
- Lịch công tác tương lai.
- Các dữ liệu lịch sử.

Không lấy đơn vị hiện tại trong Employees để thay thế WorkHistories nếu thuật toán V1 sử dụng lịch sử theo thời điểm.

Không tự đồng bộ hoặc ghi đè Employees khi cập nhật OrgRosters.

Không tự tạo WorkHistory.

## 19. Roster Resolution Rules

Lập tài liệu quy tắc xác định lịch làm việc từ HRM V1.

Đối với từng bước, xác định:

- Dữ liệu đầu vào.
- Query hoặc method sử dụng.
- Điều kiện lựa chọn.
- Thứ tự ưu tiên.
- Fallback.
- Kết quả trả về.
- Các trường hợp ngoại lệ.

Đặc biệt xác minh thứ tự ưu tiên giữa:

- Lịch riêng của nhân viên nếu có.
- Lịch lưu trong WorkHistories nếu có.
- Lịch đơn vị hiện tại.
- Lịch đơn vị theo thời điểm.
- Lịch kế thừa đơn vị cha nếu có.
- Lịch mặc định nếu có.

Không áp dụng thứ tự trên như quy tắc mặc định.

Phải lấy đúng thứ tự ưu tiên từ implementation HRM V1.

Nếu có quy tắc chưa rõ, ghi NEEDS_BUSINESS_CONFIRMATION.

Chỉ chuyển đổi Service lookup hoặc resolution cần thiết cho Phase 11.

Không chuyển đổi toàn bộ thuật toán tính công trong Phase này.

## 20. Historical Configuration Safety

Kiểm tra ảnh hưởng khi chỉnh sửa:

- Roster.
- Shift trong Roster.
- OrgRoster.
- Đơn vị được áp dụng lịch.
- Ngày hiệu lực.
- Trạng thái lịch làm việc.

Đánh giá tác động tới:

- WorkHistories.
- Attendances.
- LeaveDays.
- Overtimes.
- Kỳ công quá khứ.
- Dữ liệu lương trong tương lai.

Không tự chạy tính công lại.

Không tự cập nhật Attendances.

Không tự thay đổi dữ liệu đã chốt.

Nếu HRM V1 có nguy cơ sử dụng cấu hình hiện tại để tính lại kỳ công quá khứ, ghi nhận rõ rủi ro.

Không tự bổ sung quy tắc khóa kỳ công nếu chưa được phê duyệt.

## 21. Delete and Reference Checks

Xác minh quy tắc xóa Rosters và OrgRosters trong HRM V1.

Kiểm tra các quan hệ thực tế với:

- Shifts.
- OrgRosters.
- Employees.
- WorkHistories.
- Attendances.
- Các bảng lịch làm việc khác.

Bảo toàn điều kiện chặn xóa.

Không hard delete nếu nghiệp vụ sử dụng soft delete.

Không xóa dây chuyền dữ liệu.

Không tự thay thế Roster bị xóa bằng lịch mặc định.

Không tự xóa lịch sử công tác hoặc kết quả chấm công.

Kiểm tra is_deleted = NULL nếu được xem là bản ghi còn hiệu lực.

Đối với quy tắc bảo vệ dữ liệu chưa có trong V1, lập đề xuất riêng.

## 22. Controller, Table, Entity và Policy

Tuân thủ kiến trúc HRM V2.

Tái sử dụng:

- AppController helpers.
- CrudTablePolicy.
- PermissionService.
- JSON Response Contract.
- Audit helpers.
- Validation helpers.

Yêu cầu:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Input filtering.
- Entity accessibility.
- Validation.
- Duplicate handling.
- Reference checks.
- Audit.
- Soft delete.
- Error handling.

Không cho client tự cập nhật primary key, audit fields hoặc soft-delete state.

Không ghi đè các fields không có trong request.

Không tạo BaseCrudController mới.

Không tạo Generic CRUD Engine.

Không tạo Shared Core Plugin.

Chỉ tạo Service riêng khi có nghiệp vụ thực sự cần thiết.

## 23. Transaction

Nếu Rosters hoặc OrgRosters có cấu trúc Master–Detail hoặc thao tác ghi nhiều bảng, sử dụng manual transaction theo coding conventions hiện tại.

Đảm bảo:

- Tất cả thao tác hợp lệ.
- Commit khi toàn bộ nghiệp vụ thành công.
- Rollback khi bất kỳ bước nào thất bại.
- Không tồn tại dữ liệu chi tiết không có Master.
- Không ghi đè dữ liệu ngoài phạm vi.
- Không tự xóa Detail bị thiếu trong request nếu nghiệp vụ không yêu cầu.
- Chặn double submit.
- Kiểm tra concurrency nếu có nguy cơ phát sinh dữ liệu trùng.

Không tạo transaction phức tạp cho CRUD một bảng nếu không cần thiết.

## 24. OptionService

Tái sử dụng OptionService hiện tại.

Kiểm tra và hoàn thiện các options cần thiết:

- Rosters.
- Shifts.
- AttGrades.
- OrgStructures.
- Employees nếu cần.
- Các danh mục lịch làm việc thực tế.

Bảo toàn:

- ID.
- Code.
- Name.
- Display label.
- Sorting.
- Soft-delete semantics.
- Trạng thái hiệu lực.
- Quan hệ phụ thuộc.

Nếu cần lookup theo thời điểm, phải xác minh nghiệp vụ V1 trước khi triển khai.

Hỗ trợ binding các giá trị lịch sử trong Edit và View.

Không tạo API lookup trùng lặp.

Không trả toàn bộ Entity nếu dropdown chỉ cần ID và tên.

## 25. Common UI Standards

Áp dụng toàn bộ quy chuẩn đã thống nhất:

- Mỗi nghiệp vụ có màn hình độc lập.
- Cột Thao tác đặt đầu jqxGrid.
- Pinned Action Column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Desktop ưu tiên 3–4 controls trên một hàng.
- Responsive layout.
- Controls width 100%.
- Padding Card và Tab Content phù hợp.
- Date sử dụng JqxCommon.initDate.
- Time sử dụng Common Time Control từ Phase 10.
- Dropdown sử dụng JqxCommon.
- OptionService dùng chung.
- OrgStructureTree dùng chung.
- Employee Lookup dùng chung nếu cần.
- Placeholder tiếng Việt.
- Không hiển thị -1, null hoặc undefined.
- Data-field binding.
- Không tạo hidden input dư thừa.
- Modal Popup cho CRUD đơn giản.
- Full-page Form nếu cấu hình phức tạp.

Tham chiếu Ethnics, Employees, Contracts và các module Phase 10.

Không tạo Common mới trùng chức năng.

## 26. Permissions

Đối chiếu permission codes của HRM V1 và HRM V2.

Các prefix dự kiến:

### Rosters

- rosters.view
- rosters.create
- rosters.edit
- rosters.delete

### OrgRosters

- org_rosters.view
- org_rosters.create
- org_rosters.edit
- org_rosters.delete

Xác minh tên quyền thực tế trước khi triển khai.

Không tạo trùng permission.

Không đổi permission IDs hiện có.

Không tự cấp quyền cho Role hoặc User.

Nếu thiếu permission, chuẩn bị SQL patch riêng.

Patch phải có thể chạy lặp an toàn.

Không tự thực thi SQL patch.

Kiểm tra quyền tại UI, Controller, Policy và API.

Nếu có chức năng phân bổ lịch hàng loạt, kiểm tra quyền và data scope tương ứng theo nghiệp vụ thực tế.

## 27. Menu và Routing

Tổ chức menu theo cấu trúc HRM V2 hiện tại.

Dự kiến:

Chấm công

- Cấu hình ca làm việc.
- Phương thức tính công.
- Lịch làm việc.
- Lịch làm việc đơn vị.

Rosters và OrgRosters có menu item riêng.

URL dự kiến:

- /rosters
- /org-rosters

Tuân thủ routing conventions thực tế.

Không di chuyển các menu Phase 10 nếu không cần thiết.

Không tạo menu dẫn tới module chưa hoàn thành.

Không triển khai trước các màn hình Attendance Phase 12–15.

## 28. Phase 11.7 — Attendance Dependencies

Chuẩn bị dữ liệu và tài liệu phục vụ các Phase sau.

Đọc cách HRM V1 sử dụng lịch làm việc trong:

- Workday Analysis.
- Attendance Calculation.
- LeaveDays.
- Overtimes.
- Duty Management.
- Các báo cáo chấm công.

Xác định:

- Cách lấy lịch của nhân viên theo ngày.
- Cách lấy ca làm việc.
- Cách xác định ngày làm và ngày nghỉ.
- Cách xác định ca qua ngày.
- Cách xác định công chuẩn theo lịch.
- Cách sử dụng phương thức tính công.
- Ảnh hưởng của nghỉ phép và tăng ca.
- Cách xử lý luân chuyển đơn vị.

Chỉ lập mapping và chuyển đổi các dependency bắt buộc của Phase 11.

Không tự triển khai thuật toán phân tích ngày công.

Không tự triển khai thuật toán tính công.

Không chạy tính công trên database hrm.

## 29. Checkpoint Implementation

### Checkpoint 1 — Roster Analysis

- Review Phase 10.
- Xác minh schema.
- Xác minh workflow.
- Field mapping.
- Algorithm dependencies.
- Xác định UI pattern.

### Checkpoint 2 — Rosters Backend

- Controller.
- Table.
- Entity.
- Policy.
- Validation.
- Reference checks.
- Backend tests.

### Checkpoint 3 — Rosters UI and Configuration

- Grid.
- Filters.
- Popup hoặc Full-page.
- Shift Lookup.
- Roster configuration.
- Master–Detail nếu có.
- Menu và permissions.

### Checkpoint 4 — OrgRosters

- Backend.
- UI.
- OrgStructureTree.
- Roster Lookup.
- Date controls nếu có.
- Permissions.
- Tests.

### Checkpoint 5 — Roster Effective Date and Resolution

- Quy tắc hiệu lực.
- Quy tắc kế thừa đơn vị.
- Quy tắc ưu tiên lịch.
- Employee relationship.
- WorkHistories relationship.
- Historical compatibility.

### Checkpoint 6 — Shared Dependencies

- OptionService.
- Common controls.
- Attendance dependencies.
- Chuẩn bị Phase 12.

### Checkpoint 7 — Acceptance Review

- PHPUnit.
- Browser tests nếu hỗ trợ.
- Review data integrity.
- Documentation.
- Báo cáo nghiệm thu.

Cập nhật migration-progress.md ngay sau mỗi checkpoint.

Nếu gặp Usage Limit hoặc context limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại checkpoint đã hoàn thành.

Không tự commit hoặc push.

## 30. Testing

Bổ sung test cases dựa trên nghiệp vụ thực tế.

### Rosters CRUD

- Danh sách.
- Tìm kiếm.
- Thêm hợp lệ.
- Sửa hợp lệ.
- Thiếu field bắt buộc.
- Trùng mã theo business rules.
- Audit.
- Soft delete.
- Permission.
- Reference checks.

### Roster Configuration

- Shift hợp lệ.
- Shift không tồn tại.
- Ca đã xóa.
- Ngày làm việc.
- Ngày nghỉ.
- Ca thông thường.
- Ca qua ngày.
- Giá trị NULL.
- Giá trị 0.
- Nhiều ca nếu nghiệp vụ hỗ trợ.
- Bảo toàn lịch sử.
- Transaction rollback nếu có.

### OrgRosters

- Đơn vị hợp lệ.
- Đơn vị không tồn tại.
- Roster hợp lệ.
- Roster không tồn tại.
- Binding dữ liệu lịch sử.
- Ngày hiệu lực nếu có.
- Reference checks.
- Không có quyền truy cập.
- Data scope.

### Roster Resolution

- Nhân viên có lịch riêng nếu được hỗ trợ.
- Nhân viên sử dụng lịch đơn vị.
- Đơn vị con có lịch riêng.
- Đơn vị con chưa có lịch.
- Kế thừa lịch đơn vị cha nếu được hỗ trợ.
- Nhân viên luân chuyển phòng ban.
- Nhân viên thay đổi lịch giữa kỳ.
- Lịch có hiệu lực trong tương lai.
- Lịch hết hiệu lực.
- Không tìm thấy lịch.
- Nhiều bản ghi lịch cùng hiệu lực.

Expected results phải dựa trên HRM V1.

Không tự suy đoán kết quả nghiệp vụ.

### Frontend

- Action Column đầu Grid.
- Filter ngang.
- Dropdown.
- OrgStructureTree.
- Check All.
- Cascading checkbox.
- Single Selection.
- Multiple Selection.
- Date controls.
- Popup hoặc Full-page Form.
- Binding khi Edit.
- Reset.
- Validation.
- Loading.
- Save error.
- Refresh Grid.
- Không mất dữ liệu khi cập nhật.

### Regression

- System Core.
- Master Data.
- OrgStructures.
- Employees.
- WorkHistories.
- Contracts.
- Currencies.
- Shifts.
- AttGradeTypes.
- AttGrades.
- LeaveTypes.
- OptionService.
- Các Common bị ảnh hưởng.

Chạy toàn bộ PHPUnit ngoại tuyến.

Chỉ chạy integration tests có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không chạy test ghi dữ liệu trên database hrm.

Không sử dụng dữ liệu nhân viên thật làm fixtures.

Không chạy Scheduler.

Không chạy đồng bộ dữ liệu chấm công.

Không chạy phân tích hoặc tính công trên runtime.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

## 31. Documentation

Tạo hoặc cập nhật:

- docs/requirements/rosters.md.
- docs/requirements/org-rosters.md.
- docs/business/roster-management.md.
- docs/business/roster-resolution-rules.md.
- docs/business/roster-effective-dates.md.
- docs/migration/roster-field-mapping.md.
- docs/migration/phase-11-roster-management-review.md.
- docs/migration/phase-12-readiness-review.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.

Tài liệu Roster Resolution Rules phải ghi rõ source reference và thứ tự ưu tiên đã xác minh từ HRM V1.

Không tạo tài liệu trùng lặp.

Không đưa dữ liệu nhân viên thật hoặc credentials vào tài liệu.

## 32. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Không tự tạo lịch làm việc thật.
- Không tự phân bổ lịch cho đơn vị thật.
- Không tự thay đổi lịch sử công tác.
- Không tự chỉnh sửa hồ sơ nhân viên.
- Không tự tạo WorkHistory.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự tạo nghiệp vụ kế thừa lịch mới.
- Không tự tạo workflow phân ca.
- Không tự tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không thay đổi thuật toán tính công.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server.
- Không chạy phân tích ngày công.
- Không chạy tính công.
- Không triển khai LeaveDays.
- Không triển khai Overtimes.
- Không triển khai Duty Management.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ triển khai phạm vi Phase 11.

## 33. Báo cáo cuối Phase

Báo cáo từng module:

- Module.
- Database table.
- URL.
- UI pattern.
- Business rules.
- Schema compatibility.
- Permission status.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

1. Phạm vi thực tế đã triển khai.
2. Kết quả Rosters.
3. Kết quả Roster Configuration.
4. Kết quả OrgRosters.
5. Các quan hệ với Shifts.
6. Các quy tắc hiệu lực đã xác minh.
7. Các quy tắc kế thừa lịch nếu có.
8. Thứ tự ưu tiên xác định lịch làm việc.
9. Quan hệ Employees và WorkHistories.
10. Các dependencies cho Attendance.
11. Các Common được tái sử dụng.
12. OptionService methods đã bổ sung.
13. Các permission còn thiếu.
14. SQL patch nếu cần.
15. Danh sách file tạo mới.
16. Danh sách file chỉnh sửa.
17. Kết quả PHPUnit.
18. Kết quả browser tests.
19. Các kiểm thử chưa thực hiện.
20. Các vấn đề NEEDS_APPROVAL.
21. Các vấn đề NEEDS_BUSINESS_CONFIRMATION.
22. Rủi ro ảnh hưởng kỳ công quá khứ.
23. Hướng dẫn người dùng nghiệm thu.
24. Điều kiện bắt đầu Phase 12.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu hoàn thành code nhưng chưa nghiệm thu runtime đầy đủ.

Dừng lại sau Phase 11.

Không tự chuyển sang Phase 12.

# Phase 11.9 — OrgRosters UI Refinement & OrgStructureTree Modal Fix

## 1. Bối cảnh

Đã hoàn thành Phase 11 — Roster Management.

Sau khi kiểm tra giao diện thực tế, người dùng phát hiện lỗi tại màn hình:

OrgRosters — Thêm lịch làm việc đơn vị.

Control OrgStructureTree chọn đơn vị tổ chức bên trong Modal Popup đang bị lỗi vị trí hiển thị.

Dropdown Tree không xuất hiện ngay bên dưới control chọn đơn vị mà bị lệch xuống dưới và sang bên phải.

Dropdown có nguy cơ bị cắt bởi vùng scroll của Modal.

Không thực hiện lại Phase 11.

Chỉ sửa lỗi và hoàn thiện giao diện hiện tại.

## 2. Source tham chiếu

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- Module OrgRosters.
- Module OrgStructures.
- Module Employees.
- OrgStructureTree.
- Common Tree Dropdown.
- tree-dropdown.js nếu tồn tại.
- JqxCommon.
- CrudUI.
- Common Modal.
- Common CSS.
- docs/development/hrm-ui-standard.md.
- docs/development/organization-tree-standard.md.
- docs/migration/phase-11-roster-management-review.md.

Xác minh tên file và đường dẫn thực tế.

## 3. Root Cause Analysis

Kiểm tra nguyên nhân gốc khiến OrgStructureTree hiển thị sai vị trí trong Modal.

Kiểm tra:

- DOM structure.
- Dropdown parent container.
- appendTo hoặc popup container nếu thư viện hỗ trợ.
- CSS position.
- absolute positioning.
- fixed positioning.
- Relative positioning.
- offsetParent.
- getBoundingClientRect.
- Scroll offsets.
- Modal scroll position.
- Modal transform.
- z-index.
- overflow.
- Modal lifecycle.
- jqxWidgets initialization.
- Sự kiện shown.bs.modal và hidden.bs.modal.

Kiểm tra xem control có được khởi tạo trước khi Modal hiển thị hoàn toàn hay không.

Không mặc định nguyên nhân là z-index.

Phải xác định chính xác nguyên nhân trước khi sửa.

## 4. OrgStructureTree — Dropdown Position

Yêu cầu:

- Dropdown xuất hiện ngay bên dưới control Đơn vị tổ chức.
- Cạnh trái Dropdown căn theo cạnh trái của control.
- Chiều rộng Dropdown phù hợp với control và nội dung cây.
- Không bị lệch sang bên phải.
- Không bị lệch xuống dưới.
- Không bị cắt bởi modal-body.
- Không tràn ra ngoài viewport.
- Có thể mở lên phía trên nếu phía dưới không đủ không gian.
- Popup có max-height phù hợp.
- Vùng Tree có thanh cuộn riêng.
- Search input và các nút thao tác hiển thị đầy đủ.

Ưu tiên sử dụng cơ chế positioning có sẵn của thư viện đang sử dụng.

Nếu Common đang tự tính toán vị trí, phải sử dụng cùng một hệ tọa độ giữa trigger và popup.

Không sử dụng tọa độ top hoặc left hardcode.

Không dùng margin-top hoặc margin-left cố định để chữa lỗi vị trí.

Không tăng z-index tùy tiện nếu nguyên nhân thực tế là sai hệ tọa độ.

## 5. Modal Lifecycle

Kiểm tra quá trình hoạt động của OrgStructureTree bên trong Bootstrap Modal.

Đảm bảo:

- Control được khởi tạo hoặc refresh layout khi Modal đã hiển thị.
- Không khởi tạo trùng nhiều lần.
- Khi mở lại Modal, Dropdown hoạt động đúng.
- Khi đóng Modal, Dropdown được đóng và cleanup phù hợp.
- Không tồn tại popup dư thừa bên ngoài Modal.
- Không đăng ký event handlers trùng lặp.
- Khi Reset Form, giá trị và trạng thái Tree được reset đúng.
- Khi Edit, binding đúng đơn vị đã lưu.
- Khi resize window, Dropdown cập nhật vị trí hoặc tự đóng phù hợp.

Khi cuộn modal-body trong lúc Dropdown đang mở:

- Dropdown phải cập nhật theo vị trí trigger hoặc tự đóng an toàn.
- Không được giữ nguyên tại vị trí cũ.

Nếu popup được append ra ngoài Modal, kiểm tra Bootstrap focus management để Search Input và Tree vẫn sử dụng được bằng chuột và bàn phím.

Không vô hiệu hóa focus management của toàn bộ hệ thống chỉ để sửa lỗi này.

## 6. Common OrgStructureTree

Đây là control dùng chung.

Không tạo OrgStructureTree riêng cho OrgRosters.

Ưu tiên sửa tại Common nếu xác định nguyên nhân nằm trong Common.

Nếu lỗi chỉ do cách sử dụng OrgStructureTree của OrgRosters, sửa tại module OrgRosters và không thay đổi Common không cần thiết.

Common phải hoạt động được trong cả:

- Màn hình danh sách.
- Search Panel.
- Full-page Form.
- Modal Popup.
- Scrollable Modal.

Bảo toàn API và signature hiện tại nếu không cần thay đổi.

Không tạo thêm thư viện Tree Dropdown mới.

## 7. Single Selection và Multiple Selection

Bảo toàn đầy đủ nghiệp vụ đã hoàn thiện trong Phase 6.10.

### Single Selection

Áp dụng cho form OrgRosters nếu mỗi bản ghi chỉ lưu một đơn vị tổ chức.

- Chỉ chọn một đơn vị.
- Hiển thị tên đơn vị đã chọn.
- Binding đúng ID.
- Sau khi chọn, đóng Dropdown.
- Bỏ chọn hoạt động đúng.
- Không hiển thị checkbox nếu thiết kế Single Selection hiện tại không sử dụng checkbox.

### Multiple Selection

Bảo toàn:

- Check All.
- Uncheck All.
- Check cha tự động check con.
- Cascading checkbox.
- Indeterminate state.
- Search.
- Expand.
- Collapse.
- Reset.
- Không tạo duplicate IDs.

Không làm hỏng Multiple Selection trong quá trình sửa lỗi Single Selection trên Modal.

## 8. OrgRosters — Form Review

Review lại toàn bộ giao diện Modal Thêm và Sửa lịch làm việc đơn vị.

Kiểm tra:

- Padding modal-body.
- Khoảng cách giữa các controls.
- Chiều cao input và dropdown.
- Ngày giờ hiệu lực.
- Trạng thái.
- Ghi chú.
- Các tuần lễ cấu hình.
- Dropdown chọn ca làm việc.
- Modal footer.
- Thanh cuộn nội dung.

Đảm bảo các controls được bố trí theo hàng ngang, đồng nhất với các module trước.

Ngày giờ hiệu lực sử dụng Common DateTime Control phù hợp với datatype thực tế.

Không làm mất phần giờ của DATETIME.

Kiểm tra trường Trạng thái hiện tại.

Nếu HRM V1 sử dụng enum trạng thái cố định, phải sử dụng Dropdown hoặc Checkbox phù hợp thay vì textbox nhập mã kỹ thuật.

Không tự tạo enum trạng thái mới.

Không thay đổi cấu trúc tuần lễ hoặc quy tắc lưu lịch đã triển khai ở Phase 11.

## 9. Regression Testing

Kiểm thử các trường hợp:

1. Mở Modal thêm OrgRoster.
2. Mở OrgStructureTree.
3. Dropdown xuất hiện đúng vị trí.
4. Tìm kiếm đơn vị.
5. Mở rộng và thu gọn cây.
6. Chọn một đơn vị.
7. Binding đúng ID.
8. Bỏ chọn.
9. Cuộn Modal khi Dropdown đang mở.
10. Đóng Modal khi Dropdown đang mở.
11. Mở lại Modal nhiều lần.
12. Mở Modal chỉnh sửa OrgRoster.
13. Binding đúng đơn vị đã lưu.
14. Resize màn hình.
15. Kiểm tra Dropdown không bị cắt.
16. Kiểm tra browser console không có lỗi.
17. Kiểm tra OrgStructureTree trong Employees List.
18. Kiểm tra OrgStructureTree trong Employee Profile.
19. Kiểm tra OrgStructures.
20. Kiểm tra Multiple Selection và cascading checkbox.

Ưu tiên thực hiện browser tests thực tế nếu môi trường hỗ trợ.

Chỉ sử dụng API mock hoặc datasource test độc lập khi cần ghi dữ liệu.

Không đánh dấu PASS cho kiểm thử UI chỉ dựa trên việc đọc source.

## 10. Documentation

Cập nhật:

- docs/development/organization-tree-standard.md.
- docs/development/hrm-ui-standard.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.

Tạo:

docs/migration/phase-11-09-org-roster-ui-refinement.md.

Ghi nhận quy chuẩn sử dụng OrgStructureTree bên trong Modal Popup để các module Phase 12 trở đi có thể tái sử dụng.

## 11. Constraints

- Không thực hiện lại Phase 11.
- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không thay đổi nghiệp vụ Rosters và OrgRosters.
- Không sửa dữ liệu lịch làm việc thật.
- Không thay đổi thuật toán tính công.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không tự commit hoặc push.
- Không chuyển sang Phase 12.

## 12. Báo cáo kết quả

Báo cáo:

1. Nguyên nhân gốc của lỗi Dropdown.
2. File và method bị lỗi.
3. Phương án xử lý.
4. Các file đã chỉnh sửa.
5. Cách xử lý Dropdown trong Modal.
6. Kết quả kiểm thử Single Selection.
7. Kết quả kiểm thử Multiple Selection.
8. Kết quả kiểm thử khi cuộn Modal.
9. Kết quả browser tests.
10. Kết quả PHPUnit hồi quy.
11. Các vấn đề chưa được kiểm thử.

Dừng lại sau Phase 11.9 để người dùng nghiệm thu giao diện thực tế.

Không tự chuyển sang Phase 12.

# Phase 12 — Leave & Overtime Management

## 1. Bối cảnh

HRM V2 đã triển khai Phase 0 đến Phase 11.9, bao gồm:

- Application Foundation.
- Existing Database Integration.
- Master Data Management.
- Organization Management.
- Employee Management.
- WorkHistories.
- Employee Documents.
- Rewards và Disciplines.
- Contracts và AppendixContracts.
- Currency Integration.
- Attendance Configuration.
- Roster Management.
- OrgStructureTree Modal Fix.

Người dùng xác nhận Codex đã hoàn thành Phase 11.9.

Tiếp tục Phase 12 — Leave & Overtime Management.

Mục tiêu:

- Chuyển đổi đầy đủ nghiệp vụ LeaveDays từ HRM V1.
- Chuyển đổi đầy đủ nghiệp vụ Overtimes từ HRM V1.
- Bảo toàn database hiện tại.
- Áp dụng kiến trúc và giao diện HRM V2.
- Chuẩn bị dữ liệu đầu vào cho phân tích ngày công và tính công.

Không thực hiện lại các Phase trước.

Nguyên tắc: Migration First, Optimization Later.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Chỉ chỉnh sửa source HRM V2.

Không chỉnh sửa HRM V1 và Application Starter.

## 3. Tài liệu và source bắt buộc đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/business/work-history-management.md.
- docs/business/attendance-configuration.md.
- docs/business/shift-time-handling.md.
- docs/business/roster-management.md.
- docs/business/roster-resolution-rules.md.
- docs/business/attendance-calculation-dependencies.md.
- docs/migration/phase-10-attendance-configuration-review.md.
- docs/migration/phase-11-roster-management-review.md.
- docs/migration/phase-11-09-org-roster-ui-refinement.md.
- docs/migration/phase-12-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/migration/module-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Đọc thêm các tài liệu LeaveDays và Overtimes đã được phân tích ở Phase 1 hoặc Phase 9 nếu tồn tại.

Không phân tích lại toàn bộ source khi đã có tài liệu đầy đủ.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Kết quả Phase 11 và Phase 11.9.
- Phase 12 readiness.
- LeaveTypes.
- Shifts.
- AttGrades.
- Rosters.
- OrgRosters.
- Employees.
- WorkHistories.
- OrgStructureHierarchyService.
- OrgStructureTree.
- Employee Lookup.
- OptionService.
- JqxCommon.
- Common Date Control.
- Common Time Control.
- Common Modal.
- Kết quả PHPUnit mới nhất.
- Technical backlog.

Đặc biệt kiểm tra kết quả sửa OrgStructureTree trong Modal tại Phase 11.9.

Không sử dụng lại implementation cũ gây lệch Dropdown Tree.

Nếu có blocker ảnh hưởng trực tiếp đến LeaveDays hoặc Overtimes, ghi nhận và xử lý đúng phạm vi.

Không ghi đè các thay đổi hiện có.

## 5. Phạm vi triển khai

### Phase 12.1 — Business Analysis

### Phase 12.2 — LeaveDays

### Phase 12.3 — LeaveDays Business Rules

### Phase 12.4 — Overtimes

### Phase 12.5 — Overtime Business Rules

### Phase 12.6 — Approval Integration

### Phase 12.7 — Attendance Dependencies

### Phase 12.8 — Acceptance Testing

Hai module chính:

- LeaveDays.
- Overtimes.

LeaveTypes và các danh mục cấu hình đã triển khai ở Phase 10 thì tái sử dụng.

Không phát triển lại các module đã hoàn thành.

Không triển khai Duty Management, Workday Analysis hoặc Attendance Calculation trong Phase này.

## 6. HRM V1 Source Analysis

Đọc đầy đủ source liên quan:

- LeaveDaysController.
- LeaveDaysTable.
- LeaveDay Entity.
- LeaveDaysTablePolicy.
- LeaveTypesTable.
- OvertimesController.
- OvertimesTable.
- Overtime Entity.
- OvertimesTablePolicy.
- EmployeesTable.
- Approvers association nếu có.
- ShiftsTable.
- RostersTable.
- OrgRostersTable.
- OptionService.
- Templates.
- Form Elements.
- JavaScript.
- Routes.
- Menu.
- Permissions.
- Services.
- Commands.
- DDL thực tế.

Đọc thêm các thành phần tính công đang sử dụng LeaveDays và Overtimes trong HRM V1.

Xác định:

- Fields.
- Associations.
- Grid columns.
- Search filters.
- Business enums.
- Form controls.
- Default values.
- Required fields.
- Validation.
- Audit fields.
- Soft-delete semantics.
- Reference checks.
- Trạng thái.
- Người duyệt.
- Quy tắc thời gian.
- Quy tắc số lượng nghỉ và tăng ca.
- Algorithm dependencies.

Mỗi business rule quan trọng cần có source reference gồm đường dẫn file và tên method.

Không suy đoán nghiệp vụ chỉ dựa trên tên field.

## 7. Database Compatibility

Sử dụng trực tiếp database hrm hiện tại.

Đối chiếu schema:

- leave_days.
- leave_types.
- overtimes.
- employees.
- shifts.
- rosters.
- org_rosters.
- work_histories.
- att_grades.
- org_structures.
- Các bảng liên quan thực tế.

Bảo toàn:

- Tên bảng.
- Tên field.
- Primary key.
- Data types.
- Nullable.
- Default values.
- Indexes.
- Precision và scale.
- Business enums.
- Audit fields.
- Soft-delete semantics.
- Employee IDs.
- Quan hệ dữ liệu.
- Dữ liệu lịch sử.

Không tạo lại database.

Không import lại dữ liệu.

Không tự thêm foreign key.

Không tự thêm unique constraint.

Không thay đổi kiểu dữ liệu DATE, DATETIME, TIME hoặc DECIMAL.

Kiểm tra audit actor dạng username hoặc ID theo từng bảng.

Kiểm tra is_deleted = NULL có được xem là bản ghi còn hiệu lực hay không.

Nếu cần thay đổi schema, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 8. Field Mapping

Lập mapping đầy đủ cho LeaveDays và Overtimes.

Đối với mỗi field:

- Database column.
- Data type.
- Nullable.
- Default value.
- Business meaning.
- UI label.
- Form control.
- Required.
- Validation.
- Unit.
- Option source.
- Association.
- Editable.
- System-managed.
- Algorithm consumer.
- Source reference.

Đặc biệt xác định:

- Số ngày nghỉ.
- Số giờ nghỉ.
- Số phút nghỉ.
- Số công nghỉ.
- Số giờ tăng ca.
- Số phút tăng ca.
- Hệ số.
- Tỷ lệ.
- Ngày bắt đầu.
- Ngày kết thúc.
- Giờ bắt đầu.
- Giờ kết thúc.

Chỉ áp dụng các fields thực sự tồn tại.

Không nhầm số giờ với số phút.

Không làm mất phần thập phân.

Tạo tài liệu:

docs/migration/leave-overtime-field-mapping.md.

## 9. Phase 12.2 — LeaveDays

Triển khai màn hình Quản lý nghỉ phép nhân viên độc lập.

Tạo hoặc hoàn thiện:

- LeaveDaysController.
- LeaveDaysTable.
- LeaveDay Entity.
- LeaveDaysTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu.
- Permission.
- Tests.

Sử dụng pattern Business CRUD đã nghiệm thu tại Phase 7.

Tham khảo EmployeeQualifications, EmployeeCertificates, Rewards và Disciplines.

Kiểm tra các associations thực tế:

- Employees.
- LeaveTypes.
- Approvers.
- Các bảng khác được tham chiếu.

Bảo toàn nghiệp vụ join Employees, LeaveTypes và Approvers của HRM V1 nếu source xác nhận.

Không mặc định Approvers là Users hoặc Employees nếu chưa xác minh.

## 10. LeaveDays — List Screen

Xây dựng giao diện danh sách độc lập.

Yêu cầu:

- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Action Column đặt đầu Grid.
- Pinned Action Column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Pagination.
- Loading State.
- Empty State.
- Permission-based actions.

Các cột và filter dự kiến cần khảo sát:

- Mã nhân viên.
- Họ tên nhân viên.
- Đơn vị tổ chức.
- Loại nghỉ phép.
- Ngày bắt đầu.
- Ngày kết thúc.
- Số lượng nghỉ.
- Người duyệt.
- Lý do.
- Trạng thái.

Chỉ triển khai theo source HRM V1.

Kiểm tra cách lọc khoảng ngày của HRM V1.

Phân biệt lọc bản ghi có ngày bắt đầu nằm trong khoảng và lọc bản ghi có thời gian nghỉ giao với khoảng tìm kiếm.

Không tự thay đổi semantics truy vấn nếu chưa xác minh.

Không bổ sung Dashboard KPI hoặc Export Excel nếu chưa có nghiệp vụ tương ứng.

## 11. LeaveDays — Modal Form

Thêm và chỉnh sửa bằng Modal Popup.

Sử dụng chung Form Element.

Yêu cầu:

- Employee Lookup dùng chung.
- LeaveType Dropdown dùng chung.
- Người duyệt theo association thực tế.
- Date và DateTime sử dụng JqxCommon.
- Numeric Control phù hợp với đơn vị nghỉ.
- Ghi chú hoặc lý do nếu có.
- Validation.
- Required indicators.
- Responsive layout.
- Padding phù hợp.
- Các controls bố trí ngang.

Không để form nằm sát mép Modal.

Không bố trí tất cả fields thành một cột dọc khi desktop đủ rộng.

Không sử dụng hidden input dư thừa.

Bảo toàn data-field binding.

Sử dụng đúng Common Modal đã hoàn thiện.

## 12. Phase 12.3 — LeaveDays Business Rules

Đọc chính xác nghiệp vụ nghỉ phép của HRM V1.

Xác minh:

- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Nghỉ nhiều ngày.
- Nghỉ hưởng lương.
- Nghỉ không hưởng lương.
- Nghỉ phép năm.
- Các loại nghỉ khác.
- Ngày nghỉ hàng tuần.
- Ngày lễ.
- Ngày làm việc theo ca.
- Đơn vị số lượng nghỉ.
- Quy tắc làm tròn.
- Trường hợp trùng thời gian nghỉ.
- Cách xác định ngày hiệu lực nghỉ.

Không mặc định tất cả hình thức trên đều được hỗ trợ.

Kiểm tra số lượng nghỉ được:

- Nhập thủ công.
- Tự tính phía frontend.
- Tự tính phía backend.
- Tính bởi thuật toán Attendance.
- Hoặc kết hợp theo nghiệp vụ thực tế.

Không tự tính số ngày nghỉ bằng chênh lệch ngày nếu V1 sử dụng lịch làm việc.

Không tự loại bỏ thứ Bảy, Chủ nhật.

Không mặc định một ngày công bằng 8 giờ.

Không tự thay đổi hệ số nghỉ phép.

Không tự tính phép năm hoặc số dư phép.

Không tự trừ phép của nhân viên.

Nếu có nghiệp vụ quản lý số dư phép chưa được triển khai, ghi nhận dependency riêng.

## 13. LeaveDays — Historical Data

Kiểm tra ảnh hưởng của:

- Ngày vào làm.
- Ngày nghỉ việc.
- Nhân viên chuyển đơn vị.
- Thay đổi lịch làm việc.
- Thay đổi phương thức tính công.
- Ngày lễ.
- Ca qua ngày.

Nếu HRM V1 sử dụng WorkHistories theo ngày hiệu lực, bảo toàn đúng quy tắc.

Không dùng đơn vị hiện tại của Employees để thay thế dữ liệu lịch sử.

Không tự chỉnh sửa LeaveDays đã lưu.

Không tự chạy tính công lại khi thêm, sửa hoặc xóa nghỉ phép.

Xác định cách V1 xử lý dữ liệu nghỉ phép trong kỳ công đã tính.

Nếu chưa có cơ chế khóa kỳ công, ghi nhận rủi ro, không tự phát triển workflow mới.

## 14. Phase 12.4 — Overtimes

Triển khai màn hình Quản lý tăng ca nhân viên độc lập.

Tạo hoặc hoàn thiện:

- OvertimesController.
- OvertimesTable.
- Overtime Entity.
- OvertimesTablePolicy.
- Template index.
- Shared Form Element.
- JavaScript riêng.
- Menu.
- Permission.
- Tests.

Đọc đầy đủ nghiệp vụ Overtimes trong HRM V1.

Xác định:

- Employee ID.
- Ngày tăng ca.
- Thời gian bắt đầu.
- Thời gian kết thúc.
- Loại tăng ca.
- Shift ID.
- Số giờ hoặc số phút tăng ca.
- Hệ số nếu có.
- Người duyệt nếu có.
- Nội dung.
- Trạng thái.
- Các fields thực tế khác.

Không tạo thêm fields nếu schema chưa có.

Không tự thay đổi cách lưu thời gian tăng ca.

## 15. Overtime Types

Đặc biệt kiểm tra nghiệp vụ liên quan đến:

- OvertimeTypeID1234 trong source tham chiếu.
- ShiftID.
- Field tương ứng trong schema MySQL.
- Các enums đang được sử dụng trong thuật toán tính công.

Xác định chính xác từng giá trị của loại tăng ca.

Lập mapping:

- Legacy field.
- MySQL field.
- Enum value.
- Label.
- Business meaning.
- Algorithm consumer.
- Source reference.

Không tự giả định giá trị 1, 2, 3, 4 tương ứng với ngày thường, ngày nghỉ, ngày lễ hoặc ca đêm nếu chưa xác minh.

Nếu V1 sử dụng enum cố định, tiếp tục sử dụng enum hiện tại.

Nếu V1 sử dụng bảng danh mục, tái sử dụng bảng và OptionService tương ứng.

Không tự tạo bảng overtime_types nếu chưa có nghiệp vụ yêu cầu.

Không tự bổ sung hệ số tiền lương tăng ca.

## 16. Overtimes — List Screen

Sử dụng Business CRUD Pattern.

Yêu cầu:

- Màn hình độc lập.
- jqxGrid.
- Cột Thao tác đặt đầu Grid.
- Filter ngang.
- Employee Lookup.
- OrgStructureTree nếu V1 có filter đơn vị.
- Shift Dropdown.
- Overtime Type Dropdown.
- Date filters.
- Pagination.
- Permission-based actions.

Các cột và filters phải đối chiếu HRM V1.

Hiển thị thời gian theo format hệ thống.

Hiển thị đúng đơn vị giờ hoặc phút.

Không hiển thị mã enum kỹ thuật thay cho tên nghiệp vụ.

Không tự bổ sung thống kê tăng ca ngoài phạm vi.

## 17. Overtimes — Modal Form

Thêm và chỉnh sửa bằng Modal Popup.

Tham chiếu các module Phase 7 và Phase 11.9.

Yêu cầu:

- Form có padding đầy đủ.
- Controls bố trí ngang.
- Nhân viên sử dụng Employee Lookup.
- Loại tăng ca sử dụng enum hoặc lookup thực tế.
- Ca làm việc sử dụng OptionService.
- Date sử dụng JqxCommon.initDate.
- Time sử dụng Common Time Control Phase 10.
- DATETIME bảo toàn cả ngày và giờ.
- Numeric Control bảo toàn precision.
- Placeholder tiếng Việt.

Sử dụng chung Form Element giữa Add và Edit.

Không tạo Common riêng cho Overtimes nếu đã có implementation phù hợp.

## 18. Phase 12.5 — Overtime Time Handling

Phân tích chính xác nghiệp vụ thời gian tăng ca:

- Tăng ca trong cùng ngày.
- Tăng ca qua ngày.
- Tăng ca trước ca làm việc.
- Tăng ca sau ca làm việc.
- Tăng ca trong ngày nghỉ.
- Tăng ca trong ngày lễ.
- Tăng ca ban đêm.
- Thời gian nghỉ giữa khoảng tăng ca.
- Giá trị 00:00.
- Giá trị NULL.
- Giờ bắt đầu bằng giờ kết thúc.
- Khoảng thời gian trùng nhau.
- Các trường hợp đặc thù trong V1.

Chỉ áp dụng các quy tắc thực sự tồn tại.

Không mặc định giờ kết thúc luôn lớn hơn giờ bắt đầu.

Không tự coi giờ kết thúc nhỏ hơn giờ bắt đầu là lỗi nếu nghiệp vụ hỗ trợ tăng ca qua ngày.

Không tự xác định ngày ghi nhận tăng ca nếu chưa đọc thuật toán V1.

Phân biệt:

- Thời gian đăng ký tăng ca.
- Thời gian được duyệt.
- Thời gian chấm công thực tế.
- Thời gian tăng ca được thuật toán tính công công nhận.

Không tự coi các giá trị trên luôn bằng nhau.

Không tự xây dựng công thức tính số giờ tăng ca mới.

## 19. Shift và Roster Dependencies

Tái sử dụng:

- Shifts.
- Rosters.
- OrgRosters.
- WorkHistories.
- AttGrades.
- OrgStructureHierarchyService.

Xác định quan hệ thực tế giữa Overtimes và ShiftID.

Kiểm tra:

- Shift được chọn thủ công.
- Shift xác định theo nhân viên.
- Shift lấy từ lịch làm việc.
- Shift lịch sử.
- Shift không tồn tại.
- Shift ID bằng 0 hoặc NULL.
- Ca qua ngày.

Không tự chọn Shift mặc định.

Không tự ghi đè lịch làm việc khi thêm tăng ca.

Không tự sửa ca làm việc của nhân viên.

Không tự phân bổ lịch làm việc.

## 20. Phase 12.6 — Approval Integration

Phân tích nghiệp vụ người duyệt và trạng thái trong LeaveDays, Overtimes.

Xác định:

- Người tạo.
- Người duyệt.
- Ngày duyệt nếu có.
- Trạng thái.
- Người có quyền duyệt.
- Quyền chỉnh sửa.
- Quyền xóa.
- Điều kiện chuyển trạng thái.

Nếu HRM V1 chỉ lưu thông tin người duyệt như một field nghiệp vụ, không tự phát triển hệ thống phê duyệt nhiều cấp.

Nếu V1 có workflow duyệt thực tế, bảo toàn workflow và các điều kiện đã xác minh.

Không tự tạo:

- Quy trình duyệt nhiều cấp.
- Notification.
- Email approval.
- Workflow Manager.
- Trạng thái mới.
- Permission approve mới nếu chưa có căn cứ.

Không cho client tự thay đổi trạng thái ngoài luồng nếu V1 có quy tắc kiểm soát.

Phân biệt audit actor và người duyệt nghiệp vụ.

## 21. Employee Lookup

Tái sử dụng Employee Lookup từ Phase 7.

Không tạo API lookup riêng cho LeaveDays và Overtimes.

Yêu cầu:

- Tìm kiếm theo mã nhân viên.
- Tìm kiếm theo tên nhân viên.
- Binding đúng Employee ID.
- Hiển thị mã và tên.
- Hỗ trợ giá trị lịch sử.
- Kiểm tra quyền truy cập.
- Kiểm tra data scope nếu có.
- Validation phía server.

Không tải toàn bộ hồ sơ nhân viên hoặc dữ liệu nhạy cảm để phục vụ Dropdown.

Không tự loại bỏ dữ liệu nghỉ phép hoặc tăng ca lịch sử của nhân viên đã nghỉ việc.

## 22. OrgStructureTree Modal Integration

Áp dụng kết quả Phase 11.9.

Tái sử dụng Common OrgStructureTree hiện tại.

Không tạo Tree Dropdown riêng.

Đối với Filter:

- Multiple Selection nếu nghiệp vụ hỗ trợ.
- Check All.
- Uncheck All.
- Cascading checkbox.
- Indeterminate state.
- Descendant filtering.

Đối với Form:

- Single Selection nếu field chỉ lưu một đơn vị.
- Multiple Selection chỉ khi nghiệp vụ thực tế hỗ trợ.

Nếu sử dụng bên trong Modal:

- Dropdown xuất hiện đúng vị trí bên dưới trigger.
- Không lệch tọa độ.
- Không bị cắt bởi modal-body.
- Không bị lỗi khi cuộn Modal.
- Search hoạt động.
- Không đăng ký event handlers trùng lặp.
- Cleanup khi đóng Modal.
- Binding đúng khi Edit.
- Reset đúng khi Add.

Không làm hỏng kết quả sửa lỗi OrgRosters tại Phase 11.9.

## 23. Date và Time Standards

Áp dụng quy chuẩn HRM V2.

DATE:

- JqxCommon.initDate.
- Hiển thị dd/MM/yyyy.
- Giá trị rỗng được bảo toàn.

DATETIME:

- Common DateTime Control phù hợp.
- Bảo toàn ngày và giờ.
- Không làm mất phần giờ khi lưu.

TIME:

- Common Time Control Phase 10.
- Hiển thị HH:mm hoặc HH:mm:ss theo nghiệp vụ.
- Không lưu thêm ngày hiện tại vào field TIME.

Kiểm tra:

- Add.
- Edit.
- Reset.
- Clear.
- Binding.
- Serialization.
- Nullable values.
- Giá trị 00:00.
- Giá trị 0.
- Invalid values.
- Timezone.

Không tự gán ngày hiện tại cho field nullable.

Không tạo helper trùng lặp.

## 24. Controller, Table, Entity và Policy

Tuân thủ kiến trúc HRM V2.

Tái sử dụng:

- AppController helpers.
- CrudTablePolicy.
- PermissionService.
- JSON Response Contract.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- JqxCommon.
- Audit helpers.
- Validation helpers.

Yêu cầu:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Request filtering.
- Entity accessibility.
- Validation.
- Duplicate handling.
- Reference checks.
- Audit.
- Soft delete.
- Error handling.

Không cho client tự chỉnh sửa:

- Primary key.
- Audit fields.
- Soft-delete state.
- System-managed fields.

Khi Edit, bảo toàn fields không được gửi.

Không tạo BaseCrudController mới.

Không tạo Generic CRUD Engine.

Không tạo Shared Core Plugin.

Chỉ tạo Service riêng nếu nghiệp vụ thực sự cần thiết.

## 25. Transaction và Data Integrity

Sử dụng manual transaction nếu thao tác nghiệp vụ liên quan nhiều bảng.

Đảm bảo:

- Commit khi toàn bộ thao tác thành công.
- Rollback khi có lỗi.
- Không ghi dữ liệu ngoài phạm vi.
- Không làm mất lịch sử.
- Chặn double submit.
- Kiểm tra concurrent updates nếu cần.

Không tự xóa dây chuyền.

Không tự cập nhật Attendances.

Không tự cập nhật số dư phép.

Không tự cập nhật Payroll.

Không tự tạo WorkHistory.

Không tự thay đổi lịch làm việc.

Không chạy tính công khi lưu dữ liệu nghỉ phép hoặc tăng ca.

## 26. OptionService

Rà soát và tái sử dụng các options:

- Employees.
- Approvers nếu có.
- LeaveTypes.
- Shifts.
- Rosters nếu có dependency.
- OrgStructures.
- OvertimeTypes nếu tồn tại dưới dạng danh mục.

Bảo toàn:

- ID.
- Code.
- Name.
- Display label.
- Sorting.
- Soft-delete semantics.
- Dữ liệu lịch sử.

Không tạo API lookup trùng lặp.

Không trả toàn bộ Entity nếu Dropdown chỉ cần ID và tên.

Kiểm tra authorization của các API lookup.

## 27. Delete và Reference Checks

Xác minh điều kiện xóa LeaveDays và Overtimes từ HRM V1.

Kiểm tra:

- Trạng thái.
- Quyền truy cập.
- Quan hệ với dữ liệu tính công.
- Quan hệ với các bảng nghiệp vụ khác.
- Dữ liệu lịch sử.
- Audit.
- Soft delete.

Không hard delete nếu HRM V1 sử dụng soft delete.

Không tự xóa dữ liệu Attendances.

Không tự tính lại kết quả công.

Không tự cập nhật kỳ lương.

Nếu HRM V1 chưa có quy tắc bảo vệ kỳ công đã tính, ghi nhận rủi ro và lập đề xuất riêng.

## 28. Permissions

Đối chiếu permission codes hiện tại.

Dự kiến:

LeaveDays:

- leave_days.view
- leave_days.create
- leave_days.edit
- leave_days.delete

Overtimes:

- overtimes.view
- overtimes.create
- overtimes.edit
- overtimes.delete

Xác minh chính xác permission prefix thực tế.

Không tự tạo quyền approve nếu nghiệp vụ chưa có.

Kiểm tra quyền trên UI, Controller, Policy và API.

Không tạo trùng permission.

Không thay đổi permission IDs.

Không tự cấp quyền cho User hoặc Role.

Nếu thiếu mã quyền, chuẩn bị SQL patch riêng có thể chạy lặp an toàn.

Không tự thực thi SQL patch.

## 29. UI Standards

Áp dụng toàn bộ quy chuẩn đã thống nhất từ Phase 4 đến Phase 11.9.

- Mỗi nghiệp vụ có màn hình độc lập.
- Cột Thao tác đặt đầu jqxGrid.
- Pinned Action Column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Desktop ưu tiên 3–4 controls trên một hàng.
- Responsive layout.
- Controls width 100% trong column tương ứng.
- Padding Card và Modal đầy đủ.
- Chiều cao controls đồng nhất.
- Date và Time sử dụng JqxCommon.
- Dropdown sử dụng JqxCommon.
- Employee Lookup dùng chung.
- OrgStructureTree dùng chung.
- Placeholder tiếng Việt.
- Không hiển thị -1, null hoặc undefined.
- Data-field binding.
- Không tạo hidden input dư thừa.
- Add và Edit bằng Modal Popup.
- Khi lưu thất bại không đóng Popup.
- Khi lưu thành công đóng Popup và refresh Grid.

Tham chiếu Business CRUD của Phase 7.

Tham chiếu Common Modal và OrgStructureTree sau Phase 11.9.

## 30. Menu và Routing

Tổ chức menu theo cấu trúc HRM V2 hiện tại.

Dự kiến nhóm Chấm công:

- Ca làm việc.
- Phương thức tính công.
- Lịch làm việc.
- Lịch làm việc đơn vị.
- Nghỉ phép.
- Tăng ca.

LeaveDays và Overtimes có menu item riêng.

URL dự kiến:

- /leave-days
- /overtimes

Tuân thủ routing conventions hiện tại.

Không gộp hai module vào cùng màn hình nhiều Tab.

Không tạo menu dẫn đến module chưa hoàn thành.

Không thay đổi các menu đã nghiệm thu nếu không cần thiết.

## 31. Phase 12.7 — Attendance Dependencies

Đây là nội dung quan trọng trước Phase 14 và Phase 15.

Đọc các thuật toán HRM V1 đang sử dụng LeaveDays và Overtimes.

Xác định:

- Các input fields.
- Các query.
- Các điều kiện lọc.
- Trạng thái bản ghi được sử dụng.
- Thời gian hiệu lực.
- Cách xác định bản ghi nghỉ phép theo ngày.
- Cách xác định bản ghi tăng ca theo ngày.
- Cách xử lý nhiều bản ghi.
- Cách xử lý giao nhau về thời gian.
- Cách xử lý dữ liệu đã xóa.
- Cách sử dụng LeaveTypes.
- Cách sử dụng OvertimeType.
- Cách sử dụng ShiftID.
- Cách sử dụng WorkHistories.
- Đơn vị thời gian.
- Các giá trị mặc định.
- Các trường hợp fallback.

Đọc các Service thực tế như:

- WorkdayAnalysisService.
- CalculateAttendanceService.
- AttendanceCalculationService.
- Các Attendance Legacy Services.
- Các Commands liên quan.

Xác minh tên class và method thực tế.

Lập bảng mapping từ database fields đến consumer methods.

Chỉ chuẩn bị tài liệu và các dependencies bắt buộc.

Không triển khai toàn bộ thuật toán phân tích ngày công.

Không chuyển đổi hoặc thay đổi thuật toán tính công trong Phase này.

## 32. Checkpoint Implementation

### Checkpoint 1 — Analysis

- Review Phase 11.9.
- Xác minh schema.
- Xác minh nghiệp vụ LeaveDays.
- Xác minh nghiệp vụ Overtimes.
- Field mapping.
- Algorithm dependencies.

### Checkpoint 2 — LeaveDays Backend

- Controller.
- Table.
- Entity.
- Policy.
- Associations.
- Validation.
- Business rules.
- Tests.

### Checkpoint 3 — LeaveDays UI

- Grid.
- Filters.
- Modal.
- Employee Lookup.
- LeaveTypes.
- Approvers.
- Date controls.
- Menu và permission.
- Browser tests.

### Checkpoint 4 — Overtimes Backend

- Controller.
- Table.
- Entity.
- Policy.
- OvertimeType mapping.
- Shift relationships.
- Time handling.
- Validation.
- Tests.

### Checkpoint 5 — Overtimes UI

- Grid.
- Filters.
- Modal.
- Employee Lookup.
- Shift Dropdown.
- Overtime Type Dropdown.
- Date và Time controls.
- Menu và permission.
- Browser tests.

### Checkpoint 6 — Business Integration

- Approval semantics.
- Attendance dependencies.
- WorkHistories.
- Historical compatibility.
- Data integrity.
- OptionService.

### Checkpoint 7 — Acceptance Review

- PHPUnit regression.
- Browser tests.
- Documentation.
- Báo cáo nghiệm thu.
- Chuẩn bị Phase 13.

Cập nhật migration-progress.md ngay sau từng checkpoint.

Nếu gặp Usage Limit hoặc context limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại checkpoint đã hoàn thành.

Không tự commit hoặc push.

## 33. Testing

Bổ sung test cases theo nghiệp vụ thực tế.

### LeaveDays

- Thêm nghỉ phép hợp lệ.
- Chỉnh sửa nghỉ phép.
- Employee ID không hợp lệ.
- LeaveType không hợp lệ.
- Người duyệt không hợp lệ nếu có.
- Ngày không hợp lệ.
- Ngày nullable nếu được phép.
- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ nếu hỗ trợ.
- Nghỉ nhiều ngày.
- Nghỉ qua ngày lễ.
- Nghỉ qua ngày nghỉ.
- Precision của số lượng nghỉ.
- Khoảng ngày giao với bộ lọc.
- Dữ liệu nghỉ phép lịch sử.
- Trùng thời gian nếu V1 có validation.
- Audit.
- Soft delete.
- Reference checks.

### Overtimes

- Thêm tăng ca hợp lệ.
- Chỉnh sửa tăng ca.
- Employee ID không hợp lệ.
- OvertimeType không hợp lệ.
- ShiftID không hợp lệ.
- Tăng ca trong ngày.
- Tăng ca qua ngày.
- Giá trị 00:00.
- Giá trị NULL.
- Giờ bắt đầu bằng giờ kết thúc.
- Bảo toàn số giờ hoặc số phút.
- Bảo toàn precision.
- Dữ liệu tăng ca lịch sử.
- Audit.
- Soft delete.
- Reference checks.

### Security

- Không có quyền xem.
- Không có quyền thêm.
- Không có quyền sửa.
- Không có quyền xóa.
- Truy cập API trực tiếp không có quyền.
- Truy cập dữ liệu ngoài phạm vi nếu có data scope.
- Client giả mạo audit.
- Client giả mạo trạng thái.

### Frontend

- Action Column đầu Grid.
- Filter ngang.
- Modal Add.
- Modal Edit.
- Employee Lookup.
- LeaveType Dropdown.
- OvertimeType Dropdown.
- Shift Dropdown.
- Common Date Control.
- Common Time Control.
- OrgStructureTree.
- Dropdown đúng vị trí trong Modal.
- Cuộn Modal không gây lệch Dropdown.
- Binding khi Edit.
- Reset khi Add.
- Loading.
- Validation.
- Lưu lỗi không đóng Popup.
- Refresh Grid khi lưu thành công.
- Browser console không có lỗi.

### Regression

- System Core.
- Master Data.
- Employees.
- WorkHistories.
- OrgStructures.
- Employee Lookup.
- Contracts.
- Currencies.
- Shifts.
- AttGrades.
- AttGradeTypes.
- LeaveTypes.
- Rosters.
- OrgRosters.
- OrgStructureTree.
- OptionService.
- Các Common bị ảnh hưởng.

Expected results phải dựa trên nghiệp vụ HRM V1 đã xác minh.

Chạy toàn bộ PHPUnit ngoại tuyến.

Thực hiện browser tests nếu môi trường hỗ trợ.

Chỉ chạy integration tests có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không chạy test ghi dữ liệu trên database hrm.

Không sử dụng dữ liệu nhân viên thật trong fixtures.

Không chạy Scheduler.

Không chạy đồng bộ SQL Server.

Không chạy phân tích ngày công hoặc tính công trên runtime.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

## 34. Documentation

Tạo hoặc cập nhật:

- docs/requirements/leave-days.md.
- docs/requirements/overtimes.md.
- docs/business/leave-management.md.
- docs/business/overtime-management.md.
- docs/business/leave-overtime-attendance-dependencies.md.
- docs/migration/leave-overtime-field-mapping.md.
- docs/migration/phase-12-leave-overtime-review.md.
- docs/migration/phase-13-readiness-review.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.

Không tạo tài liệu trùng lặp.

Ghi rõ source reference của các business rules quan trọng.

Không đưa thông tin nhân viên thật hoặc credentials vào tài liệu.

## 35. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Không tự tạo dữ liệu nghỉ phép thật.
- Không tự tạo dữ liệu tăng ca thật.
- Không tự tạo workflow phê duyệt mới.
- Không tự tính số dư phép.
- Không tự trừ phép.
- Không tự tạo WorkHistory.
- Không tự cập nhật lịch làm việc.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không tự chạy Scheduler.
- Không chạy đồng bộ SQL Server.
- Không chạy phân tích ngày công.
- Không chạy tính công.
- Không thay đổi thuật toán tính công.
- Không triển khai Duty Management.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ triển khai phạm vi Phase 12.

## 36. Báo cáo cuối Phase

Báo cáo từng module:

- Module.
- Database table.
- URL.
- UI pattern.
- Business rules.
- Schema compatibility.
- Permission status.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

1. Kết quả LeaveDays.
2. Kết quả Overtimes.
3. Mapping toàn bộ fields.
4. Quy tắc số ngày và số giờ nghỉ.
5. Quy tắc thời gian tăng ca.
6. Mapping OvertimeTypeID1234.
7. Quan hệ ShiftID.
8. Người duyệt và trạng thái.
9. Các dependencies của Attendance.
10. Các Common được tái sử dụng.
11. Kết quả OrgStructureTree trong Modal.
12. Các OptionService methods.
13. Các permissions còn thiếu.
14. SQL patch nếu cần.
15. Danh sách file tạo mới.
16. Danh sách file chỉnh sửa.
17. Kết quả PHPUnit.
18. Kết quả browser tests.
19. Các kiểm thử chưa thực hiện.
20. Các vấn đề NEEDS_APPROVAL.
21. Các vấn đề NEEDS_BUSINESS_CONFIRMATION.
22. Các rủi ro ảnh hưởng kỳ công quá khứ.
23. Hướng dẫn người dùng nghiệm thu.
24. Điều kiện bắt đầu Phase 13.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu code hoàn thành nhưng chưa nghiệm thu runtime đầy đủ.

Dừng lại sau Phase 12.

Không tự chuyển sang Phase 13.

# Phase 13 — Duty Management

## 1. Bối cảnh

HRM V2 đã triển khai:

- Phase 0–3: Application Foundation & Existing Database Integration.
- Phase 4: Master Data Management.
- Phase 5: Organization Management.
- Phase 6 và 6.10: Employee Management.
- Phase 7 và 7.7: Employee Documents, Rewards & Disciplines.
- Phase 8 và 8.9: Contract Management & Currency Integration.
- Phase 9: Employee Records Review & Attendance Readiness.
- Phase 10: Attendance Configuration.
- Phase 11 và 11.9: Roster Management & OrgStructureTree Modal Fix.
- Phase 12: Leave & Overtime Management.

Người dùng xác nhận Codex đã hoàn thành Phase 12.

Tiếp tục Phase 13 — Duty Management.

Mục tiêu:

- Chuyển đổi nghiệp vụ trực và ra trực từ HRM V1 sang HRM V2.
- Bảo toàn database hiện tại.
- Áp dụng kiến trúc và giao diện HRM V2.
- Chuẩn bị dữ liệu đầu vào cho Workday Analysis và Attendance Calculation.

Không thực hiện lại các Phase trước.

Nguyên tắc: Migration First, Optimization Later.

## 2. Source và database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Kiểm tra đường dẫn thực tế trước khi sử dụng.

Chỉ chỉnh sửa HRM V2.

Không chỉnh sửa HRM V1 và Application Starter.

## 3. Tài liệu bắt buộc đọc

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/business/work-history-management.md.
- docs/business/attendance-configuration.md.
- docs/business/shift-time-handling.md.
- docs/business/roster-management.md.
- docs/business/roster-resolution-rules.md.
- docs/business/leave-management.md.
- docs/business/overtime-management.md.
- docs/business/leave-overtime-attendance-dependencies.md.
- docs/business/attendance-architecture.md.
- docs/business/attendance-calculation-dependencies.md.
- docs/migration/phase-11-09-org-roster-ui-refinement.md.
- docs/migration/phase-12-leave-overtime-review.md.
- docs/migration/phase-13-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/migration/module-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn tài liệu thực tế.

Ưu tiên kết quả phân tích đã thực hiện ở các Phase trước.

Không tạo tài liệu trùng lặp.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 12.
- Phase 13 readiness.
- Employees.
- WorkHistories.
- OrgStructures.
- Shifts.
- AttGrades.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Employee Lookup.
- OptionService.
- OrgStructureTree.
- JqxCommon.
- Common Date Control.
- Common Time Control.
- Common Modal.
- Kết quả PHPUnit mới nhất.
- Các blocker và technical backlog.

Không mặc định các module đã được nghiệm thu runtime chỉ vì hoàn thành code.

Không ghi đè các thay đổi hiện tại.

## 5. Phase 13.1 — Duty Business Analysis

Đọc toàn bộ source HRM V1 liên quan đến nghiệp vụ trực và ra trực.

Tìm kiếm trong:

- Controllers.
- Model Tables.
- Entities.
- Policies.
- Services.
- Commands.
- Templates.
- Form Elements.
- JavaScript.
- Routes.
- Menu.
- Permissions.
- OptionService.
- Database schema.
- Các Service phân tích và tính công.

Không mặc định tên module là EmployeeDuties, Duties hoặc PostDuties.

Xác định chính xác tên module, bảng và chức năng thực tế.

Phân loại nghiệp vụ:

- Danh mục loại trực nếu có.
- Cấu hình trực nếu có.
- Quản lý lịch trực nếu có.
- Quản lý trực nhân viên.
- Quản lý ra trực.
- Nghỉ sau trực.
- Các thông tin phụ cấp trực nếu có.
- Các nghiệp vụ khác được source xác nhận.

Xác định trực và ra trực được quản lý:

- Trong cùng một bảng.
- Trong các bảng riêng.
- Theo Master–Detail.
- Theo loại nghiệp vụ.
- Hoặc theo mô hình khác trong HRM V1.

Không suy đoán nghiệp vụ chỉ dựa trên tên database column.

Nếu HRM V1 không có màn hình quản lý trực độc lập nhưng thuật toán có xử lý dữ liệu trực, phải xác định đúng nguồn dữ liệu.

Không tự tạo module mới chỉ để phù hợp với tên Phase.

## 6. Database Compatibility

Sử dụng trực tiếp database hrm hiện tại.

Đối chiếu schema của tất cả bảng liên quan.

Bảo toàn:

- Tên bảng.
- Tên field.
- Primary key.
- Datatype.
- Nullable.
- Default value.
- Indexes.
- Precision và scale.
- Audit fields.
- Soft-delete semantics.
- Business enums.
- Employee IDs.
- Quan hệ dữ liệu.
- Dữ liệu lịch sử.

Kiểm tra audit actor dạng username hoặc ID theo từng bảng.

Kiểm tra is_deleted = NULL có được xem là dữ liệu còn hiệu lực không.

Không tạo lại database.

Không import lại dữ liệu.

Không tự tạo bảng duties, duty_types, duty_rosters hoặc post_duties nếu schema chưa có.

Không tự bổ sung foreign key hoặc unique constraint.

Nếu cần thay đổi schema, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 7. Duty Field Mapping

Lập mapping đầy đủ các field nghiệp vụ trực và ra trực.

Đối với từng field, ghi nhận:

- Database column.
- Datatype.
- Nullable.
- Default value.
- Business meaning.
- UI label.
- Form control.
- Required.
- Validation.
- Unit.
- Option source.
- Association.
- Editable.
- System-managed.
- Algorithm consumer.
- Source reference.

Đặc biệt xác minh:

- Employee ID.
- Organization ID.
- Duty type.
- Shift ID.
- Ngày trực.
- Thời điểm bắt đầu trực.
- Thời điểm kết thúc trực.
- Ngày ra trực.
- Thời gian nghỉ sau trực.
- Số giờ trực.
- Số công trực.
- Hệ số.
- Phụ cấp.
- Người duyệt.
- Trạng thái.

Danh sách trên chỉ là nội dung khảo sát.

Không mặc định toàn bộ field đều tồn tại.

Không nhầm giờ, phút, ngày và công.

Tạo tài liệu:

docs/migration/duty-field-mapping.md.

## 8. Phase 13.2 — Duty Configuration

Xác minh các danh mục và cấu hình trực thực tế trong HRM V1.

Kiểm tra:

- Loại trực.
- Ca trực.
- Hình thức trực.
- Các quy định ra trực.
- Các business enums.
- Các thông số được thuật toán sử dụng.

Phân loại:

- EXISTING.
- LOOKUP_ONLY.
- STANDARD_CRUD_REQUIRED.
- BUSINESS_CONFIGURATION.
- NOT_APPLICABLE.
- NEEDS_BUSINESS_CONFIRMATION.

Nếu nghiệp vụ sử dụng enum cố định, bảo toàn các giá trị hiện tại.

Nếu có bảng danh mục và màn hình quản lý, triển khai theo Standard CRUD Pattern của Ethnics.

Mỗi danh mục có màn hình độc lập.

Thêm và chỉnh sửa bằng Modal Popup.

Không tự tạo quy tắc hoặc cấu hình trực mới.

Không tự bổ sung loại trực.

Không tự thiết lập số giờ hoặc số công trực.

## 9. Phase 13.3 — Duty Management Backend

Triển khai các module quản lý trực thực tế đã xác minh.

Tạo hoặc hoàn thiện:

- Controller.
- Table.
- Entity.
- Policy.
- Service nếu thực sự cần thiết.
- Permission.
- Menu.
- Tests.

Tuân thủ cấu trúc HRM V2 hiện tại.

Tham chiếu LeaveDays và Overtimes ở Phase 12.

Tái sử dụng AppController helpers.

Bảo toàn:

- HTTP Method validation.
- Server-side authorization.
- ID validation.
- Input filtering.
- Entity accessibility.
- Associations.
- Validation.
- Duplicate handling.
- Audit.
- Soft delete.
- Reference checks.
- JSON Response Contract.

Không tự tạo response format mới.

Không cho client tự chỉnh sửa primary key, audit fields hoặc system-managed fields.

Không ghi đè các field không được gửi khi Edit.

Không tạo BaseCrudController mới.

Không tạo Generic CRUD Engine.

Không tạo Shared Core Plugin.

## 10. Duty Management — List Screen

Mỗi nghiệp vụ quản lý độc lập có màn hình riêng.

Sử dụng Business CRUD Pattern đã nghiệm thu.

Yêu cầu:

- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- jqxGrid.
- Cột Thao tác đặt đầu Grid.
- Pinned Action Column nếu phù hợp.
- Filter bố trí ngang như Ethnics.
- Pagination.
- Loading State.
- Empty State.
- Permission-based actions.

Khảo sát các bộ lọc:

- Nhân viên.
- Mã nhân viên.
- Họ tên.
- Đơn vị tổ chức.
- Ngày trực.
- Khoảng ngày.
- Loại trực.
- Ca làm việc.
- Trạng thái.

Chỉ triển khai các filter phù hợp với nghiệp vụ thực tế.

Hiển thị tên nghiệp vụ thay cho mã enum hoặc ID kỹ thuật.

Không tự bổ sung Dashboard KPI.

Không tự phát triển Calendar View hoặc chức năng xếp lịch trực tự động nếu HRM V1 chưa có yêu cầu tương ứng.

## 11. Duty Management — Modal Form

Đối với Business CRUD đơn giản:

- Thêm mới bằng Modal Popup.
- Chỉnh sửa bằng Modal Popup.
- Sử dụng chung Form Element.

Tham chiếu LeaveDays, Overtimes và OrgRosters.

Yêu cầu:

- Form có padding đầy đủ.
- Bố trí control theo hàng ngang.
- Employee Lookup dùng chung.
- OrgStructureTree dùng chung nếu có.
- Dropdown sử dụng JqxCommon.
- Date sử dụng JqxCommon.initDate.
- Time sử dụng Common Time Control từ Phase 10.
- DATETIME bảo toàn ngày và giờ.
- Numeric Control bảo toàn precision.
- Placeholder tiếng Việt.
- Required indicators.
- Validation messages.
- Loading button.
- Chặn double submit.

Không tạo hidden input dư thừa.

Bảo toàn data-field binding.

Khi lưu thành công:

- Đóng Popup.
- Refresh Grid.

Khi lưu thất bại:

- Giữ Popup.
- Giữ dữ liệu đã nhập.
- Hiển thị lỗi phù hợp.

Nếu module thực tế có cấu trúc phức tạp, sử dụng Full-page Form và ghi rõ lý do.

## 12. Phase 13.4 — Post-duty Management

Phân tích chính xác nghiệp vụ ra trực trong HRM V1.

Xác định ra trực có ý nghĩa:

- Kết thúc thời gian trực.
- Nghỉ sau trực.
- Ghi nhận công ra trực.
- Điều chỉnh lịch làm việc.
- Hoặc nghiệp vụ khác trong hệ thống hiện tại.

Không tự mặc định ra trực là nghỉ phép.

Không tự mặc định ra trực là nghỉ nguyên ngày.

Xác minh:

- Quan hệ với bản ghi trực.
- Employee ID.
- Ngày ra trực.
- Thời gian ra trực.
- Số lượng nghỉ nếu có.
- Số công nếu có.
- Loại nghỉ nếu có.
- Trạng thái.
- Người duyệt.
- Audit.
- Soft delete.

Nếu trực và ra trực được quản lý trong cùng một bản ghi, bảo toàn cấu trúc đó.

Nếu là hai nghiệp vụ độc lập trong HRM V1, triển khai hai màn hình riêng.

Nếu ra trực là dữ liệu con thuộc bản ghi trực, có thể quản lý theo Master–Detail.

Không nhân bản cùng một nghiệp vụ ở nhiều màn hình.

Không tự tạo bảng ra trực mới.

## 13. Duty và Post-duty Business Rules

Xác minh các trường hợp:

- Trực trong cùng một ngày.
- Trực qua ngày.
- Trực nhiều ngày nếu có.
- Trực ngày làm việc.
- Trực ngày nghỉ.
- Trực ngày lễ.
- Trực trước hoặc sau ca.
- Ra trực cùng ngày.
- Ra trực ngày hôm sau.
- Nghỉ sau trực.
- Trực trùng thời gian.
- Trực trùng với nghỉ phép.
- Trực trùng với tăng ca.
- Trực trùng với lịch làm việc.
- Nhiều bản ghi trực cùng ngày.

Mỗi quy tắc nghiệp vụ quan trọng phải có source reference gồm đường dẫn file và tên method.

Không tự tạo validation chặn trùng nếu V1 chưa quy định.

Không tự tạo số công trực.

Không tự sinh dữ liệu nghỉ phép khi ghi nhận ra trực nếu chưa có nghiệp vụ tương ứng.

Không tự sửa lịch làm việc của nhân viên.

Không tự tính phụ cấp trực.

## 14. Duty Time Handling

Kiểm tra chính xác cách HRM V1 lưu và xử lý thời gian.

Phân biệt:

- DATE.
- TIME.
- DATETIME.
- Số giờ.
- Số phút.
- Số công.
- Hệ số.

Kiểm tra:

- Thời gian bắt đầu và kết thúc.
- Trực qua 00:00.
- Giá trị 00:00.
- Giá trị NULL.
- Giá trị 0.
- Giờ bắt đầu bằng giờ kết thúc.
- Các khoảng thời gian nghỉ.
- Thời điểm ra trực.
- Timezone.
- Độ chính xác đến phút hoặc giây.

Không mặc định giờ kết thúc luôn lớn hơn giờ bắt đầu.

Không tự cộng thêm một ngày nếu chưa xác minh semantics của field.

Không tự coi khoảng thời gian trực là số giờ công được hưởng.

Không tự thay đổi công thức tính thời lượng hiện tại.

## 15. Employee Lookup

Tái sử dụng Employee Lookup đã triển khai.

Yêu cầu:

- Tìm kiếm theo mã nhân viên.
- Tìm kiếm theo họ tên.
- Hiển thị mã và tên.
- Binding đúng Employee ID.
- Hỗ trợ dữ liệu lịch sử.
- Kiểm tra permission.
- Kiểm tra data scope.
- Validation phía server.

Không tạo thêm API lookup riêng cho nghiệp vụ trực.

Không tải toàn bộ hồ sơ nhân viên hoặc thông tin nhạy cảm.

Không tự loại bỏ dữ liệu trực lịch sử của nhân viên đã nghỉ việc.

## 16. OrgStructureTree Integration

Áp dụng kết quả sửa Common OrgStructureTree tại Phase 11.9.

Không tạo Tree Dropdown riêng cho Duty Management.

Filter:

- Multiple Selection nếu nghiệp vụ yêu cầu.
- Check All.
- Uncheck All.
- Cascading checkbox.
- Indeterminate.
- Descendant filtering.

Form:

- Single Selection nếu field lưu một ID.
- Multiple Selection chỉ khi nghiệp vụ thực tế hỗ trợ.

Kiểm tra Dropdown bên trong Modal:

- Hiển thị đúng bên dưới trigger.
- Không lệch tọa độ.
- Không bị cắt bởi modal-body.
- Không lỗi khi cuộn Modal.
- Search hoạt động.
- Binding đúng khi Edit.
- Reset đúng khi Add.
- Cleanup khi đóng Modal.
- Không đăng ký event handlers trùng lặp.

Không làm hỏng kết quả sửa lỗi Phase 11.9.

## 17. Employees và WorkHistories Integration

Phân tích quan hệ giữa trực và:

- Employees.
- WorkHistories.
- OrgStructures.
- Shifts.
- Rosters.
- OrgRosters.
- AttGrades.

Xác định:

- Đơn vị hiện tại.
- Đơn vị theo ngày trực.
- Ca làm việc tại ngày trực.
- Lịch làm việc.
- Phương thức tính công.
- Ngày vào làm.
- Ngày nghỉ việc.
- Trạng thái nhân viên.

Không mặc định toàn bộ thông tin trên được lưu trực tiếp trong bảng trực.

Nếu HRM V1 sử dụng WorkHistories theo thời điểm, phải bảo toàn quy tắc đó.

Không sử dụng đơn vị hiện tại để thay thế lịch sử công tác.

Không tự cập nhật Employees khi thêm hoặc sửa dữ liệu trực.

Không tự tạo WorkHistory.

## 18. Duty, LeaveDays và Overtimes Integration

Đọc toàn bộ các quy tắc HRM V1 liên quan giữa:

- Trực.
- Ra trực.
- LeaveDays.
- Overtimes.
- Shifts.
- Rosters.
- AttendanceLogs.
- Attendances.

Xác minh:

- Trực có được tính như tăng ca hay không.
- Trực có hệ số riêng hay không.
- Ra trực có ảnh hưởng đến ngày công hay không.
- Ra trực có làm thay đổi công chuẩn hay không.
- Nghỉ sau trực có được lưu trong LeaveDays hay không.
- Trực trùng với Overtimes được xử lý như thế nào.
- Trực và nghỉ phép trong cùng ngày được xử lý như thế nào.
- Dữ liệu nào có mức ưu tiên cao hơn.
- Có phát sinh dữ liệu dẫn xuất hay không.

Không tự mặc định trực và tăng ca là cùng một nghiệp vụ.

Không cộng trùng các khoảng thời gian.

Không tự tạo công thức xử lý trùng thời gian.

Nếu V1 có quy tắc đặc thù, bảo toàn và lập tài liệu.

Nếu chưa xác minh được, ghi NEEDS_BUSINESS_CONFIRMATION.

## 19. Approval và Status

Kiểm tra nghiệp vụ người duyệt và trạng thái.

Xác định:

- Người tạo.
- Người duyệt.
- Ngày duyệt.
- Trạng thái.
- Điều kiện thêm.
- Điều kiện sửa.
- Điều kiện xóa.
- Điều kiện chuyển trạng thái.

Chỉ triển khai workflow đã xác minh từ HRM V1.

Nếu người duyệt chỉ là một field thông tin, không tự phát triển hệ thống phê duyệt.

Không tạo:

- Workflow nhiều cấp.
- Notification.
- Email approval.
- Trạng thái mới.
- Permission approve mới khi chưa có căn cứ.

Phân biệt audit actor và người duyệt nghiệp vụ.

## 20. OptionService

Tái sử dụng OptionService hiện tại.

Kiểm tra các options cần thiết:

- Employees.
- OrgStructures.
- Shifts.
- Rosters.
- AttGrades.
- Approvers nếu có.
- Duty Types nếu có.
- Các danh mục thực tế liên quan.

Bảo toàn ID, code, name, sorting và soft-delete semantics.

Hỗ trợ binding dữ liệu lịch sử.

Không tạo API lookup trùng lặp.

Không trả toàn bộ Entity nếu Dropdown chỉ cần ID và tên.

Kiểm tra authorization của API.

## 21. Transaction và Data Integrity

Nếu nghiệp vụ có thao tác ghi nhiều bảng, sử dụng manual transaction theo coding conventions hiện tại.

Đảm bảo:

- Commit khi toàn bộ thao tác thành công.
- Rollback nếu có lỗi.
- Không phát sinh dữ liệu con không có bản ghi cha.
- Không ghi đè dữ liệu ngoài phạm vi.
- Không tự xóa dữ liệu lịch sử.
- Chặn double submit.
- Kiểm tra concurrency nếu nghiệp vụ yêu cầu.

Không tự cập nhật Attendances.

Không tự cập nhật Payroll.

Không tự cập nhật LeaveDays hoặc Overtimes ngoài quy tắc đã xác minh.

Không tự chạy tính công sau khi lưu dữ liệu trực.

## 22. Delete và Historical Safety

Xác minh quy tắc xóa bản ghi trực và ra trực của HRM V1.

Kiểm tra:

- Quyền xóa.
- Trạng thái.
- Quan hệ bản ghi cha con.
- Dữ liệu lịch sử.
- Kết quả tính công.
- Kỳ lương.
- Các bảng đang tham chiếu.

Không hard delete nếu nghiệp vụ sử dụng soft delete.

Không tự xóa dây chuyền.

Không tự xóa kết quả tính công.

Không tự cập nhật kỳ công đã chốt.

Nếu V1 chưa có cơ chế khóa kỳ công, ghi nhận rủi ro và lập đề xuất.

Không tự phát triển nghiệp vụ khóa kỳ công trong Phase này.

## 23. Permissions

Đối chiếu permission codes thực tế của HRM V1 và HRM V2.

Mỗi module độc lập sử dụng permission prefix tương ứng.

Các action CRUD:

- view.
- create.
- edit.
- delete.

Nếu có action nghiệp vụ khác, xác minh trước khi bổ sung quyền.

Không tạo trùng permission.

Không thay đổi permission ID hiện tại.

Không tự cấp quyền cho Role hoặc User.

Nếu thiếu quyền, chuẩn bị SQL patch có thể chạy lặp an toàn.

Không tự thực thi SQL patch.

Kiểm tra authorization trên UI, Controller, Policy và API.

## 24. Menu và Routing

Tổ chức menu theo cấu trúc HRM V2 hiện tại.

Dự kiến nhóm Chấm công:

- Ca làm việc.
- Phương thức tính công.
- Lịch làm việc.
- Lịch làm việc đơn vị.
- Nghỉ phép.
- Tăng ca.
- Quản lý trực.
- Quản lý ra trực nếu là nghiệp vụ độc lập.

Tên menu và URL phải theo module thực tế.

Không tạo menu ra trực riêng nếu chỉ là một field trong bản ghi trực.

Không tạo menu cho lookup-only modules.

Không tạo menu dẫn tới chức năng chưa triển khai.

Không thay đổi các menu đã nghiệm thu nếu không cần thiết.

## 25. UI Standards

Áp dụng đầy đủ quy chuẩn từ Phase 4 đến Phase 12.

- Mỗi nghiệp vụ độc lập có màn hình riêng.
- Cột Thao tác đặt đầu Grid.
- Filter ngang như Ethnics.
- Desktop ưu tiên 3–4 controls mỗi hàng.
- Responsive layout.
- Controls width 100%.
- Padding Card và Modal đầy đủ.
- Control height đồng nhất.
- Date sử dụng JqxCommon.initDate.
- Time sử dụng Common Time Control.
- Dropdown sử dụng JqxCommon.
- Employee Lookup dùng chung.
- OrgStructureTree dùng chung.
- Placeholder tiếng Việt.
- Không hiển thị -1, null hoặc undefined.
- Data-field binding.
- Không tạo hidden input dư thừa.
- Modal Popup cho CRUD đơn giản.
- Full-page Form cho nghiệp vụ phức tạp.

Không tạo Common trùng lặp.

## 26. Phase 13.6 — Attendance Dependencies

Đây là nội dung quan trọng nhất trước khi chuyển sang Phase 14 và Phase 15.

Đọc các Service và Command HRM V1 đang sử dụng dữ liệu trực và ra trực.

Khảo sát:

- WorkdayAnalysisService.
- CalculateAttendanceService.
- AttendanceCalculationService nếu tồn tại.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- Các Attendance Legacy Services.
- Các Commands tính công.
- Các thành phần liên quan.

Xác minh tên class và method thực tế.

Xác định:

- Input tables.
- Input fields.
- Query conditions.
- Business enums.
- Trạng thái được tính công.
- Cách xác định ngày trực.
- Cách xác định ngày ra trực.
- Cách xử lý trực qua ngày.
- Số lượng trực được sử dụng.
- Quy tắc tính công trực.
- Quy tắc nghỉ sau trực.
- Quy tắc kết hợp với LeaveDays.
- Quy tắc kết hợp với Overtimes.
- Quy tắc kết hợp với AttendanceLogs.
- Quy tắc lựa chọn Shift và Roster.
- Quy tắc sử dụng WorkHistories.
- Giá trị mặc định.
- Fallback.
- Các trường hợp đặc biệt.

Lập bảng mapping từng field đến consumer class và consumer method.

Ghi rõ đường dẫn source V1.

Chỉ chuyển đổi những dependency cần thiết để module Phase 13 hoạt động.

Không chuyển đổi toàn bộ thuật toán tính công.

Không tối ưu công thức tính công.

Không chạy phân tích ngày công.

Không chạy tính công trên database hrm.

## 27. Payroll Dependencies

Phân tích dữ liệu trực và ra trực có được sử dụng trong Payroll hay không.

Khảo sát:

- Số công trực.
- Số giờ trực.
- Loại trực.
- Phụ cấp trực.
- Hệ số.
- Ngày hiệu lực.
- Kỳ áp dụng.
- Dữ liệu dẫn xuất.

Chỉ ghi nhận các dependency đã xác minh.

Không tự xây dựng công thức phụ cấp trực.

Không tự xây dựng bảng lương.

Không tự cập nhật mức lương nhân viên.

Cập nhật docs/business/payroll-source-data.md nếu phù hợp.

## 28. Checkpoint Implementation

### Checkpoint 1 — Duty Analysis

- Review Phase 12.
- Xác minh module trực và ra trực.
- Xác minh schema.
- Xác minh nghiệp vụ.
- Field mapping.
- Algorithm dependencies.

### Checkpoint 2 — Duty Configuration

- Các danh mục thực tế.
- Enum mapping.
- OptionService.
- Permission.
- Tests.

Chỉ thực hiện nếu có cấu hình cần triển khai.

### Checkpoint 3 — Duty Management

- Backend.
- Grid.
- Filters.
- Modal hoặc Full-page.
- Employee Lookup.
- Date và Time controls.
- Permission.
- Tests.

### Checkpoint 4 — Post-duty Management

- Xác minh cấu trúc nghiệp vụ.
- Triển khai chức năng ra trực thực tế.
- Quan hệ trực và ra trực.
- Validation.
- Transaction nếu có.
- Tests.

### Checkpoint 5 — Business Integration

- WorkHistories.
- Shifts.
- Rosters.
- LeaveDays.
- Overtimes.
- Attendance dependencies.
- Payroll dependencies.

### Checkpoint 6 — Acceptance Review

- PHPUnit regression.
- Browser tests.
- Review data integrity.
- Documentation.
- Báo cáo nghiệm thu.
- Chuẩn bị Phase 14.

Cập nhật migration-progress.md ngay sau mỗi checkpoint.

Nếu gặp Usage Limit hoặc context limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại checkpoint đã hoàn thành.

Không tự commit hoặc push.

## 29. Testing

Bổ sung test cases theo nghiệp vụ đã xác minh.

### Duty CRUD

- Thêm hợp lệ.
- Chỉnh sửa hợp lệ.
- Employee ID không hợp lệ.
- Loại trực không hợp lệ nếu có.
- Shift không hợp lệ nếu có.
- Thiếu field bắt buộc.
- Audit.
- Soft delete.
- Reference checks.
- Permission.

### Time Handling

- Trực trong ngày.
- Trực qua ngày.
- Thời điểm 00:00.
- Nullable values.
- Invalid time.
- Giờ bắt đầu bằng giờ kết thúc.
- Bảo toàn ngày giờ.
- Bảo toàn precision.
- Bảo toàn dữ liệu lịch sử.

### Post-duty

- Ra trực hợp lệ.
- Ra trực qua ngày.
- Quan hệ bản ghi trực nếu có.
- Dữ liệu nghỉ sau trực nếu có.
- Validation.
- Transaction rollback nếu có.
- Bảo toàn lịch sử.

### Business Dependencies

- Trực trùng lịch làm việc.
- Trực trùng tăng ca.
- Trực trùng nghỉ phép.
- Nhân viên chuyển đơn vị.
- Nhân viên thay đổi lịch làm việc.
- Trực trong ngày nghỉ.
- Trực trong ngày lễ.
- Nhân viên nghỉ việc.
- Dữ liệu trực lịch sử.

Chỉ kiểm thử các quy tắc có căn cứ từ HRM V1.

Không tự đặt expected results dựa trên suy đoán.

### Security

- Không có quyền xem.
- Không có quyền thêm.
- Không có quyền sửa.
- Không có quyền xóa.
- Gọi API trực tiếp không có quyền.
- Data scope.
- Client giả mạo audit.
- Client giả mạo trạng thái.

### Frontend

- Cột Thao tác đầu Grid.
- Filter ngang.
- Popup Add.
- Popup Edit.
- Employee Lookup.
- Dropdown.
- Date controls.
- Time controls.
- OrgStructureTree trong Modal.
- Cuộn Modal.
- Reset Form.
- Binding khi Edit.
- Validation.
- Loading.
- Save error.
- Refresh Grid.
- Browser console errors.

### Regression

- System Core.
- Master Data.
- Employees.
- WorkHistories.
- OrgStructures.
- Contracts.
- Currencies.
- Shifts.
- AttGrades.
- AttGradeTypes.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- OptionService.
- Employee Lookup.
- OrgStructureTree.
- Các Common bị ảnh hưởng.

Chạy toàn bộ PHPUnit ngoại tuyến.

Chạy browser tests nếu môi trường hỗ trợ.

Chỉ chạy integration tests có ghi dữ liệu trên datasource test độc lập đã xác minh.

Không sử dụng dữ liệu nhân viên thật trong fixtures.

Không ghi dữ liệu thử nghiệm vào database hrm.

Không chạy Scheduler.

Không chạy đồng bộ SQL Server.

Không chạy phân tích ngày công.

Không chạy tính công trên runtime.

Ghi rõ PASS, FAIL, BLOCKED, NOT_TESTED hoặc NEEDS_APPROVAL.

## 30. Documentation

Tạo hoặc cập nhật theo module thực tế:

- docs/requirements/duty-management.md.
- docs/requirements/post-duty-management.md nếu phù hợp.
- docs/business/duty-management.md.
- docs/business/duty-time-handling.md.
- docs/business/duty-attendance-dependencies.md.
- docs/migration/duty-field-mapping.md.
- docs/migration/phase-13-duty-management-review.md.
- docs/migration/phase-14-readiness-review.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.
- docs/business/payroll-source-data.md nếu có dependency.

Không tạo tài liệu trùng lặp.

Mỗi business rule quan trọng phải có source reference.

Không đưa dữ liệu nhân viên thật hoặc credentials vào tài liệu.

## 31. Phase 14 Readiness

Sau khi hoàn thành Phase 13, chuẩn bị phạm vi Phase 14 — Workday Analysis.

Xác định đầy đủ các nguồn dữ liệu đầu vào:

- Employees.
- WorkHistories.
- OrgStructures.
- Shifts.
- AttGradeTypes.
- AttGrades.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management nếu có.
- AttendanceLogs.
- Các cấu hình ngày lễ nếu có.
- Các bảng trung gian và kết quả thực tế.

Xác định:

- Dependency nào đã hoàn thành.
- Dependency nào chưa hoàn thành.
- Nguồn dữ liệu máy chấm công.
- Các Service cần chuyển đổi.
- Các Command cần chuyển đổi.
- Các trường hợp cần regression tests.
- Các blocker.

Không triển khai Phase 14.

Chỉ chuẩn bị tài liệu và điều kiện bắt đầu.

## 32. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Không tự tạo dữ liệu trực thật.
- Không tự tạo dữ liệu ra trực thật.
- Không tự cập nhật WorkHistories.
- Không tự chỉnh sửa hồ sơ nhân viên.
- Không tự thay đổi lịch làm việc.
- Không tự phát triển workflow mới.
- Không tự tạo phép hoặc tăng ca ngoài nghiệp vụ đã xác minh.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tạo Common trùng lặp.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không tự chạy Scheduler.
- Không chạy đồng bộ SQL Server.
- Không chạy phân tích ngày công.
- Không chạy tính công.
- Không thay đổi thuật toán tính công.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ triển khai phạm vi Phase 13 đã xác minh.

## 33. Báo cáo cuối Phase

Báo cáo từng module:

- Module.
- Database table.
- URL.
- UI pattern.
- Business rules.
- Schema compatibility.
- Permission status.
- Implementation status.
- Test status.
- Blockers.

Báo cáo thêm:

1. Phạm vi trực và ra trực thực tế trong HRM V1.
2. Các module đã triển khai.
3. Các module không cần triển khai.
4. Field mapping.
5. Quy tắc thời gian trực.
6. Quy tắc ra trực.
7. Quy tắc xử lý trực qua ngày.
8. Quan hệ với Employees và WorkHistories.
9. Quan hệ với Shifts và Rosters.
10. Quan hệ với LeaveDays.
11. Quan hệ với Overtimes.
12. Các quy tắc tránh tính công trùng.
13. Attendance dependencies.
14. Payroll dependencies.
15. Các Common đã tái sử dụng.
16. Các permission còn thiếu.
17. SQL patch nếu cần.
18. Danh sách file mới.
19. Danh sách file chỉnh sửa.
20. Kết quả PHPUnit.
21. Kết quả browser tests.
22. Các kiểm thử chưa thực hiện.
23. Các vấn đề NEEDS_APPROVAL.
24. Các vấn đề NEEDS_BUSINESS_CONFIRMATION.
25. Hướng dẫn nghiệm thu.
26. Điều kiện bắt đầu Phase 14.

Đánh dấu READY_FOR_MANUAL_ACCEPTANCE nếu code hoàn thành nhưng chưa nghiệm thu runtime đầy đủ.

Nếu không tìm thấy nghiệp vụ trực và ra trực độc lập trong HRM V1, báo cáo source reference và phạm vi dependency thực tế; không tự phát triển module giả định.

Dừng lại sau Phase 13.

Không tự chuyển sang Phase 14.

# Phase 14 — Workday Analysis & Attendance Data Integration

## 1. Project Context

HRM V2 đã triển khai:

- Phase 0–3: Application Foundation & Existing Database Integration.
- Phase 4: Master Data Management.
- Phase 5: Organization Management.
- Phase 6 và 6.10: Employee Management.
- Phase 7 và 7.7: Employee Documents, Rewards & Disciplines.
- Phase 8 và 8.9: Contract Management & Currency Integration.
- Phase 9: Employee Records Review & Attendance Readiness.
- Phase 10: Attendance Configuration.
- Phase 11 và 11.9: Roster Management & OrgStructureTree Modal Fix.
- Phase 12: Leave & Overtime Management.
- Phase 13: Duty Management.

Người dùng xác nhận Codex đã hoàn thành Phase 13.

Tiếp tục Phase 14 — Workday Analysis.

Đây là Phase có độ phức tạp cao, ảnh hưởng trực tiếp đến Attendance Calculation và Payroll.

Không thực hiện qua loa.

Không đơn giản hóa nghiệp vụ khi chưa hiểu đầy đủ thuật toán HRM V1.

Nguyên tắc:

Migration First — Business Parity First — Optimization Later.

## 2. Objectives

Mục tiêu:

1. Phân tích đầy đủ kiến trúc Workday Analysis trong HRM V1.
2. Chuyển đổi các thành phần dữ liệu chấm công gốc cần thiết.
3. Chuyển đổi Service và Command đồng bộ công nếu thuộc phạm vi thực tế.
4. Bảo toàn quy tắc xác định nhân viên theo từng thời điểm.
5. Bảo toàn WorkHistory Resolution.
6. Bảo toàn Roster Resolution.
7. Bảo toàn Shift Resolution.
8. Bảo toàn Attendance Grade Resolution.
9. Chuyển đổi Workday Analysis Service.
10. Tích hợp nghỉ phép, tăng ca, trực và ra trực theo nghiệp vụ V1.
11. Hoàn thiện màn hình phân tích ngày công.
12. Xây dựng bộ kiểm thử đối soát HRM V1 và HRM V2.
13. Chuẩn bị đầu vào đầy đủ cho Phase 15 — Attendance Calculation.

Không triển khai Payroll.

Không tự thay đổi công thức tính công.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu nghiệp vụ:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Nguồn chấm công:

SQL Server theo cấu hình thực tế của HRM V1.

Kiểm tra đường dẫn và datasource thực tế trước khi sử dụng.

Chỉ chỉnh sửa HRM V2.

HRM V1 là nguồn tham chiếu read-only.

Không chỉnh sửa Application Starter.

Không hiển thị credentials trong báo cáo, logs hoặc tài liệu.

## 4. Mandatory Reference Documents

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/business/work-history-management.md.
- docs/business/attendance-architecture.md.
- docs/business/attendance-configuration.md.
- docs/business/attendance-calculation-dependencies.md.
- docs/business/att-grade-algorithm-dependencies.md.
- docs/business/shift-time-handling.md.
- docs/business/roster-management.md.
- docs/business/roster-resolution-rules.md.
- docs/business/roster-effective-dates.md.
- docs/business/leave-management.md.
- docs/business/overtime-management.md.
- docs/business/leave-overtime-attendance-dependencies.md.
- docs/business/duty-attendance-dependencies.md.
- docs/migration/phase-09-employee-records-review.md.
- docs/migration/phase-10-attendance-configuration-review.md.
- docs/migration/phase-11-roster-management-review.md.
- docs/migration/phase-12-leave-overtime-review.md.
- docs/migration/phase-13-duty-management-review.md.
- docs/migration/phase-14-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/migration/module-inventory.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.
- data/reference/hrm.sql.

Đọc thêm tài liệu phân tích đã được tạo trong Phase 1 và các Phase sau.

Kiểm tra tên và đường dẫn thực tế.

Không tạo tài liệu trùng lặp.

## 5. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Báo cáo Phase 13.
- Phase 14 readiness.
- Các blocker.
- Technical backlog.
- Kết quả PHPUnit mới nhất.
- Trạng thái nghiệm thu các module đầu vào.

Review:

- Employees.
- WorkHistories.
- OrgStructures.
- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management.
- Holidays hoặc cấu hình ngày nghỉ thực tế.
- OptionService.
- OrgStructureHierarchyService.
- Employee Lookup.
- JqxCommon.
- OrgStructureTree.

Không ghi đè các thay đổi chưa commit.

Không mặc định module đã được nghiệm thu runtime chỉ vì code hoàn thành.

Nếu có lỗi nghiêm trọng ảnh hưởng tính toàn vẹn dữ liệu, phải xử lý blocker hoặc báo cáo rõ trước khi triển khai phần phụ thuộc.

## 6. Phase 14.1 — Full HRM V1 Architecture Analysis

Đọc toàn bộ source liên quan đến Workday Analysis trong HRM V1.

Khảo sát:

- Controllers.
- Tables.
- Entities.
- Policies.
- Services.
- Commands.
- Components.
- Behaviors.
- Helpers.
- Templates.
- JavaScript.
- Routes.
- Menu.
- Permissions.
- Datasource configuration.
- Scheduler documentation.
- SQL queries.
- Database schema.

Tìm các class và method thực tế tương ứng:

- WorkdayAnalysisController.
- WorkdayAnalysisService.
- AttendanceLogsController.
- AttendanceLogsTable.
- AttendanceLog Entity.
- AttendancesController.
- AttendancesTable.
- AttendanceCalculationService.
- CalculateAttendanceService.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- Các Service đồng bộ công.
- Các Command tải công.
- Các Service hỗ trợ xử lý thời gian.
- Các Service liên quan WorkHistories.

Tên trên là phạm vi khảo sát, không phải danh sách class bắt buộc tồn tại.

Phải xác minh tên thật từ source.

Đặc biệt kiểm tra:

- Thuật toán đã được port từ C# sang PHP.
- Các lớp tương thích dữ liệu legacy.
- Các methods xử lý nghiệp vụ đặc thù.
- Các constants và enums.
- Các nhánh điều kiện ít xuất hiện.
- Các trường hợp đặc biệt theo ca và phương thức tính công.

Không tự loại bỏ code vì cho rằng không cần thiết.

## 7. Execution Flow Analysis

Xây dựng call graph đầy đủ từ entry point đến kết quả phân tích.

Đối với từng request hoặc command, xác định:

1. Entry point.
2. Request parameters.
3. Validation.
4. Authorization.
5. Data scope.
6. Query nguồn dữ liệu.
7. Employee selection.
8. WorkHistory Resolution.
9. Organization Resolution.
10. Roster Resolution.
11. Shift Resolution.
12. Attendance Grade Resolution.
13. Attendance Log selection.
14. LeaveDay selection.
15. Overtime selection.
16. Duty selection.
17. Post-duty selection.
18. Intermediate computation.
19. Result mapping.
20. Response hoặc persistence.

Ghi rõ:

- Source file.
- Class.
- Method.
- Input.
- Output.
- Caller.
- Consumer.
- Side effects.
- Transaction.
- Error handling.

Phải phân biệt method read-only và method có ghi dữ liệu.

Không chuyển đổi một method ghi dữ liệu sang read-only hoặc ngược lại nếu chưa hiểu nghiệp vụ.

Tạo tài liệu:

docs/migration/workday-analysis-call-graph.md.

## 8. Workday Analysis vs Attendance Calculation Boundary

Xác định chính xác ranh giới thực tế giữa:

- Attendance Data Synchronization.
- Workday Analysis.
- Attendance Calculation.
- Attendances persistence.
- Reporting.

Kiểm tra WorkdayAnalysisService có trực tiếp sử dụng CalculateAttendanceService hay không.

Kiểm tra:

- Workday Analysis chỉ trả dữ liệu.
- Workday Analysis ghi dữ liệu trung gian.
- Workday Analysis thực hiện một phần tính công.
- Workday Analysis đọc kết quả đã tính.
- Workday Analysis gọi chung legacy engine.

Nếu V1 dùng chung một engine, phải bảo toàn integration boundary.

Không sao chép cùng thuật toán thành hai phiên bản.

Không tự phát triển engine tính công mới.

Nếu Phase 14 cần chuyển một dependency thuộc engine Phase 15, ghi rõ lý do và chỉ chuyển phần cần thiết.

Không kích hoạt chức năng tính công chính thức ngoài phạm vi được xác nhận.

## 9. Database Compatibility

Sử dụng trực tiếp database hrm.

Xác minh các bảng thực tế:

- employees.
- work_histories.
- org_structures.
- att_grade_types.
- att_grades.
- shifts.
- rosters.
- org_rosters.
- leave_types.
- leave_days.
- overtimes.
- attendance_logs.
- attendances.
- Các bảng trực và ra trực thực tế.
- Các bảng ngày lễ hoặc cấu hình ngày nghỉ.
- Các bảng trung gian.
- Các bảng hoặc cấu hình đồng bộ nếu có.

Bảo toàn:

- Table names.
- Column names.
- Primary keys.
- Composite keys.
- Data types.
- Precision.
- Scale.
- Nullable.
- Default values.
- Indexes.
- Audit semantics.
- Soft-delete semantics.
- Business enums.
- Existing IDs.
- Historical data.
- External identifiers.

Không tự thêm bảng.

Không tự thêm field.

Không đổi kiểu dữ liệu ngày giờ.

Không import lại database.

Không tự tạo index hoặc unique constraint.

Nếu cần thay đổi schema vì hiệu năng hoặc tính toàn vẹn dữ liệu, chuẩn bị đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 10. Workday Analysis Field Mapping

Lập mapping toàn bộ input fields của thuật toán.

Đối với mỗi field:

- Source database.
- Source table.
- Source column.
- Target table.
- Target column.
- Datatype.
- Business meaning.
- Unit.
- Nullable semantics.
- Zero semantics.
- Default value.
- Consumer class.
- Consumer method.
- Condition.
- Effect on analysis.
- Source reference.

Đặc biệt kiểm tra sự khác biệt giữa:

- NULL.
- 0.
- -1.
- Empty string.
- False.
- Missing field.
- 00:00:00.

Không sử dụng empty() một cách máy móc đối với các giá trị thời gian hoặc số 0.

Không chuyển đổi string, boolean và integer làm thay đổi điều kiện nghiệp vụ.

Tạo:

docs/migration/workday-analysis-field-mapping.md.

## 11. Phase 14.2 — AttendanceLogs Analysis

Phân tích dữ liệu chấm công gốc trong HRM V1.

Xác định chính xác:

- Primary key.
- Source record ID.
- Employee mapping.
- Mã chấm công.
- Card number nếu có.
- Device ID nếu có.
- Device name nếu có.
- Check time.
- Check type nếu có.
- Verification type nếu có.
- Source database.
- Import timestamp.
- Audit.
- Soft delete nếu có.
- Duplicate identity.

Không mặc định tất cả các fields trên tồn tại.

Kiểm tra định danh thật của bản ghi chấm công.

Không mặc định một bản ghi được xác định duy nhất bằng employee_id + check_time.

Bảo toàn khả năng nhận diện các lượt chấm công từ nhiều thiết bị theo nghiệp vụ thực tế.

## 12. AttendanceLogs Module

Nếu HRM V1 có màn hình xem dữ liệu chấm công gốc, chuyển đổi sang HRM V2.

Các thành phần dự kiến:

- AttendanceLogsController.
- AttendanceLogsTable.
- AttendanceLog Entity.
- AttendanceLogsTablePolicy.
- Template index.
- JavaScript.
- Permission.
- Menu.
- Tests.

Màn hình phải có danh sách độc lập.

Sử dụng jqxGrid và Common UI.

Các filters cần xác minh:

- Nhân viên.
- Mã chấm công.
- Đơn vị tổ chức.
- Từ ngày.
- Đến ngày.
- Thiết bị.
- Các trạng thái thực tế.

Cột dữ liệu phải bảo toàn ngày giờ, bao gồm giây nếu schema sử dụng.

Nếu V1 chỉ cho phép xem dữ liệu máy công, không tự thêm Create, Edit hoặc Delete.

Dữ liệu máy chấm công gốc phải được bảo vệ khỏi thay đổi ngoài nghiệp vụ.

Nếu V1 có chức năng điều chỉnh công thủ công, xác định chính xác nơi lưu và cơ chế audit.

Không tự chỉnh sửa raw logs để mô phỏng dữ liệu điều chỉnh.

## 13. Phase 14.3 — SQL Server Attendance Synchronization

Đọc toàn bộ implementation đồng bộ công hiện tại trong HRM V1.

Xác định:

- Datasource name.
- SQL Server source table.
- MySQL target table.
- Connection configuration.
- SQL query.
- Data mapping.
- Source identity.
- Employee mapping.
- Incremental cursor.
- Last synchronization time.
- Batch size.
- Duplicate handling.
- Transaction.
- Retry.
- Error handling.
- Logging.
- Command name.
- Command arguments.
- Exit code.
- Scheduler invocation.

Không đưa credentials thật vào source hoặc documentation.

Tái sử dụng cấu hình environment hiện tại.

Không tự nâng cấp database driver.

Không tự thay đổi cấu hình SQL Server.

Không tự kết nối production SQL Server nếu chưa được phép.

## 14. Incremental Synchronization

Bảo toàn cơ chế đồng bộ tăng dần đang hoạt động ở HRM V1.

Kiểm tra:

- Dựa vào source ID.
- Dựa vào timestamp.
- Dựa vào mốc đồng bộ.
- Dựa vào khoảng thời gian.
- Hoặc cơ chế khác.

Phải xác minh khả năng xử lý:

- Nhiều bản ghi cùng timestamp.
- Dữ liệu đến muộn.
- Dữ liệu chấm công quá khứ được đồng bộ bổ sung.
- Đồng bộ bị gián đoạn.
- Batch xử lý thành công một phần.
- Source records trùng.
- Chạy lại command.
- Mất kết nối giữa chừng.

Không tự thay đổi cursor hiện tại nếu chưa chứng minh tính tương đương.

Nếu phát hiện V1 có nguy cơ bỏ sót dữ liệu đến muộn hoặc bản ghi cùng timestamp, lập đề xuất cải tiến riêng.

Không trộn thay đổi thuật toán đồng bộ với migration nghiệp vụ khi chưa được xác nhận.

## 15. Synchronization Idempotency

Kiểm tra tiến trình đồng bộ có thể chạy lại an toàn.

Yêu cầu:

- Không tạo bản ghi trùng ngoài semantics của V1.
- Không đánh dấu cursor đã hoàn thành nếu dữ liệu chưa được ghi thành công.
- Không bỏ qua dữ liệu lỗi một cách im lặng.
- Không ghi đè raw log không thuộc phạm vi.
- Không cập nhật sai mapping nhân viên.
- Không tự tạo Employee khi chưa tìm thấy mã chấm công.

Nếu có nhiều bản ghi chưa mapping được:

- Ghi nhận số lượng.
- Ghi nhận loại lỗi.
- Bảo toàn dữ liệu nguồn theo nghiệp vụ thực tế.
- Không tự suy đoán Employee ID.

Không ghi thông tin cá nhân không cần thiết vào logs.

## 16. Synchronization Concurrency

Người dùng hiện sử dụng Windows Task Scheduler cho HRM V1.

HRM V1 và HRM V2 sử dụng chung database hrm.

Do đó:

- Không tự kích hoạt Scheduler HRM V2.
- Không để HRM V1 và HRM V2 cùng chạy đồng bộ thật.
- Không thay đổi Scheduler hiện tại.
- Không tự sửa Task Scheduler configuration.

Phân tích cơ chế chống chạy chồng hiện tại.

Kiểm tra:

- Command execution time.
- Multiple instances.
- Lock acquisition.
- Lock release.
- Error cleanup.
- Timeout.
- Overlapping schedules.

Nếu cần bổ sung cơ chế khóa tiến trình, đánh giá phương án tương thích môi trường Windows và deployment Linux.

Không giả định một file lock cục bộ có thể bảo vệ đồng thời các tiến trình chạy trên nhiều máy chủ.

Nếu đề xuất thay đổi cơ chế khóa, ghi rõ phạm vi và yêu cầu phê duyệt.

## 17. Synchronization Command

Chuyển đổi Command thực tế từ HRM V1 theo cấu trúc CakePHP 5 đang sử dụng.

Bảo toàn:

- Command name nếu phù hợp.
- Arguments.
- Options.
- Input validation.
- Exit codes.
- Logging.
- Error handling.
- Datasource mapping.
- Batch processing.

Kiểm tra khả năng chạy từ CLI.

Chuẩn bị hướng dẫn:

- Cách kiểm tra command.
- Cách chạy trên môi trường test.
- Cách cấu hình Windows Task Scheduler.
- Cách triển khai trên Linux nếu cần.
- Cách chuyển đổi từ HRM V1 sang HRM V2.
- Cách rollback.

Không chạy command đồng bộ thật.

Nếu bổ sung dry-run, phải đảm bảo không ghi dữ liệu, không cập nhật cursor và không phát sinh side effects.

Không coi dry-run là an toàn nếu code vẫn gọi Service có ghi dữ liệu.

## 18. Phase 14.4 — Employee Selection

Đọc chính xác cách HRM V1 xác định danh sách nhân viên cần phân tích.

Xác minh:

- Employee IDs được chọn.
- Employee status.
- Ngày vào làm.
- Ngày nghỉ việc.
- Soft delete.
- Organization filters.
- WorkHistory filters.
- Employee scope.
- Attendance code.
- Các điều kiện loại trừ.
- Các trường hợp nhân viên lịch sử.

Không chỉ lấy danh sách nhân viên đang làm việc tại thời điểm hiện tại.

Đối với phân tích kỳ quá khứ, nhân viên đã nghỉ việc vẫn có thể thuộc phạm vi phân tích theo quy tắc V1.

Không tự lọc bỏ nhân viên không có mã chấm công nếu nghiệp vụ V1 vẫn cần phân tích.

Không tự tạo thêm business status.

## 19. Employee Lifecycle Resolution

Xác định ngày nào của nhân viên nằm trong phạm vi nghiệp vụ phân tích.

Kiểm tra:

- Ngày trước khi vào làm.
- Ngày vào làm.
- Ngày trong quá trình làm việc.
- Ngày nghỉ việc.
- Ngày sau khi nghỉ việc.
- Ngày tạm nghỉ nếu có.
- Trạng thái lịch sử.

Phải xác minh inclusive và exclusive boundaries của HRM V1.

Không mặc định ngày nghỉ việc luôn được tính hoặc luôn bị loại.

Không tự bổ sung quy tắc thử việc.

Không tự tạo ngày công cho những ngày không thuộc phạm vi nghiệp vụ.

## 20. WorkHistory Resolution

Đây là dependency trọng yếu.

Đọc toàn bộ implementation HRM V1 liên quan đến work_histories.

Xác định chính xác:

- Employee ID.
- Effective date.
- Organization ID.
- Position ID.
- JobTitle ID.
- Roster ID nếu có.
- Shift ID nếu có.
- Attendance Grade ID nếu có.
- Các fields khác ảnh hưởng tính công.

Xác minh:

- Cách tìm bản ghi có hiệu lực tại ngày D.
- Cách xử lý nhiều bản ghi cùng ngày.
- Cách xử lý bản ghi tương lai.
- Cách xử lý bản ghi đã xóa.
- Cách xử lý khi không có WorkHistory.
- Cách xử lý field NULL trong WorkHistory.
- Fallback sang Employees nếu có.
- Thứ tự ưu tiên thực tế.

Không chỉ lấy WorkHistory mới nhất cho toàn bộ kỳ.

Không lấy phòng ban hiện tại của Employees thay thế lịch sử nếu thuật toán V1 không làm như vậy.

Không tự tạo WorkHistory.

Không tự sửa dữ liệu lịch sử.

Đối với phân tích nhiều ngày, phải xác định context đúng cho từng ngày hoặc từng khoảng hiệu lực.

## 21. Organization Resolution

Tái sử dụng OrgStructureHierarchyService và Common OrgStructureTree.

Xác minh cách HRM V1:

- Chọn đơn vị.
- Mở rộng descendants.
- Lấy ancestors.
- Xác định đơn vị theo ngày.
- Lọc dữ liệu lịch sử.
- Kiểm tra data scope.

Phân biệt:

- Đơn vị hiện tại của nhân viên.
- Đơn vị có hiệu lực tại ngày phân tích.
- Đơn vị sử dụng để tìm lịch làm việc.
- Đơn vị được phép truy cập theo phân quyền.

Không coi client gửi danh sách organization IDs là đủ để xác định quyền truy cập.

Validate và áp dụng data scope phía server.

Không phát sinh N+1 query khi duyệt cây.

Bảo vệ trường hợp hierarchy có cycle hoặc parent không tồn tại.

## 22. Attendance Grade Resolution

Phân tích cách thuật toán V1 lựa chọn AttGrades và AttGradeTypes.

Xác định:

- Cấu hình trực tiếp của Employees.
- Cấu hình trong WorkHistories.
- Cấu hình theo tổ chức nếu có.
- Cấu hình mặc định nếu có.
- Quy tắc ưu tiên.
- Effective date.
- Historical values.
- Missing references.
- Deleted configurations.

Bảo toàn toàn bộ business enums.

Đọc các classes legacy đang sử dụng AttGrade.

Không viết lại công thức xử lý đi trễ, về sớm hoặc số công.

Không tự gán một Attendance Grade mặc định khi không tìm được dữ liệu.

Ghi rõ trường hợp không xác định được phương thức tính công theo đúng hành vi V1.

## 23. Roster Resolution

Tái sử dụng kết quả phân tích Phase 11.

Đọc:

- Rosters.
- OrgRosters.
- WorkHistories.
- Employees.
- OrgStructures.
- AttendanceLegacyRoster hoặc class tương ứng.

Xác minh chính xác thứ tự ưu tiên giữa:

- Lịch cá nhân nếu có.
- Lịch trong WorkHistories nếu có.
- Lịch của đơn vị.
- Lịch của đơn vị cha.
- Lịch mặc định.
- Các quy tắc khác.

Không sử dụng thứ tự trên làm mặc định.

Lấy thứ tự chính thức từ source V1.

Kiểm tra:

- Lịch theo tuần.
- Chu kỳ nhiều tuần.
- Ngày bắt đầu chu kỳ.
- Cách xác định thứ trong tuần.
- Tuần 1, tuần 2 và các tuần tiếp theo nếu có.
- Ngày hiệu lực.
- Thay đổi lịch giữa kỳ.
- Lịch qua tháng.
- Lịch qua năm.
- Ngày nghỉ.

Đặc biệt kiểm tra cấu hình Tuần lễ trong Rosters và OrgRosters đã triển khai tại Phase 11.

Không mặc định lịch chỉ có một tuần.

Không tự dùng ISO week để xác định chu kỳ nếu V1 có quy tắc khác.

## 24. Shift Resolution

Xác định cách HRM V1 chọn ca làm việc tại ngày D.

Kiểm tra:

- Ca từ Roster.
- Ca từ OrgRoster.
- Ca trực tiếp của nhân viên nếu có.
- Ca được chỉ định riêng nếu có.
- Ca ngày nghỉ.
- Ca qua ngày.
- Nhiều ca trong ngày nếu được hỗ trợ.
- Shift ID = 0.
- Shift ID = NULL.
- Shift bị xóa.
- Shift lịch sử.
- Ngày lễ.

Bảo toàn thứ tự ưu tiên và fallback.

Không tự mặc định mỗi nhân viên chỉ có một ca mỗi ngày.

Không tự coi không có Shift là nghỉ phép hoặc nghỉ không lương.

Không tự sửa dữ liệu cấu hình ca.

## 25. Phase 14.5 — Workday Analysis Engine

Đọc đầy đủ WorkdayAnalysisService của HRM V1 hoặc thành phần tương ứng.

Không chỉ đọc tên methods.

Phải đọc toàn bộ:

- Public methods.
- Private methods.
- Protected methods.
- Helper methods.
- Constants.
- Data structures.
- Legacy classes.
- Conditional branches.
- Loops.
- Sorting.
- Grouping.
- Date/time transformations.
- SQL conditions.
- Exceptions.
- Default values.
- Fallback behavior.
- Output mapping.

Lập bảng method parity:

- V1 class.
- V1 method.
- V2 class.
- V2 method.
- Input contract.
- Output contract.
- Business responsibility.
- Migration status.
- Test coverage.
- Known differences.

Bảo toàn hành vi trước khi cải thiện cấu trúc.

Không bỏ nhánh điều kiện vì chưa có test case.

Không thay đổi thuật toán chỉ vì code V1 có thể viết ngắn hơn.

## 26. Migration Strategy

Ưu tiên chuyển đổi nguyên vẹn logic nghiệp vụ đang hoạt động.

Được phép điều chỉnh:

- Namespace.
- CakePHP 5 compatibility.
- Dependency injection nếu phù hợp.
- TableLocator integration.
- Repository access.
- Authorization integration.
- Response mapping.
- Coding style.
- Error propagation.
- Testability.

Không được tự thay đổi:

- Business conditions.
- Calculation order.
- Operator semantics.
- Sorting priority.
- Time boundaries.
- Rounding.
- Default values.
- Numeric units.
- Fallback rules.
- Enum values.
- Historical lookup.
- Kết quả nghiệp vụ.

Nếu phát hiện lỗi trong source V1:

- Ghi lại source reference.
- Mô tả trường hợp tái hiện.
- Xác định ảnh hưởng.
- Đánh dấu LEGACY_BEHAVIOR hoặc NEEDS_BUSINESS_CONFIRMATION.
- Không tự sửa lỗi nghiệp vụ làm thay đổi kết quả.
- Không giữ lỗi bảo mật hoặc lỗi phá hủy dữ liệu chỉ để đạt parity; phải báo cáo blocker và xin quyết định xử lý.

## 27. Service Architecture

Tái sử dụng cấu trúc Service hiện có của HRM V1 và HRM V2.

Có thể phân chia trách nhiệm nếu cần:

- Data loading.
- Employee context resolution.
- Roster resolution.
- Shift resolution.
- Attendance log selection.
- Business input aggregation.
- Result formatting.

Đây là các trách nhiệm logic, không bắt buộc tạo một class riêng cho mỗi trách nhiệm.

Không tạo quá nhiều Service không cần thiết.

Không tạo một engine mới song song với engine legacy.

Không tạo Generic Rule Engine.

Không tạo Shared Core Plugin.

Không refactor toàn bộ architecture Attendance trong Phase 14.

Tách các lớp tương thích legacy khỏi Controller nếu source hiện tại có cấu trúc tương ứng.

Controller không được chứa toàn bộ thuật toán xử lý ngày công.

## 28. Date and Time Handling

Đây là nhóm nghiệp vụ cần review đặc biệt.

Phải xác minh:

- Application timezone.
- Database timezone.
- SQL Server timestamp semantics.
- MySQL DATETIME semantics.
- PHP date/time objects.
- CakePHP date/time objects.
- Legacy date/time values.
- DATE.
- TIME.
- DATETIME.
- Giờ.
- Phút.
- Giây.
- Thời lượng.
- Ngày công.

Bảo toàn cách HRM V1 sử dụng Asia/Ho_Chi_Minh hoặc timezone thực tế đã cấu hình.

Không tự chuyển dữ liệu máy chấm công local time sang UTC.

Không tự cộng hoặc trừ timezone nếu source không yêu cầu.

Không làm mất phần giây nếu thuật toán sử dụng.

Không thực hiện phép tính thời gian bằng float nếu có nguy cơ thay đổi kết quả.

Không tự làm tròn thời gian.

Không mặc định tất cả khoảng ngày đều kết thúc lúc 23:59:59.

Xác minh inclusive/exclusive boundaries.

## 29. Attendance Log Query Window

Xác định chính xác khoảng thời gian cần lấy raw logs cho mỗi yêu cầu phân tích.

Không chỉ giới hạn trong ngày calendar nếu ca có thể qua ngày.

Kiểm tra:

- Ca bắt đầu ngày trước.
- Ca kết thúc ngày sau.
- Khoảng nhận công trước ca.
- Khoảng nhận công sau ca.
- Ca qua tháng.
- Ca qua năm.
- Nhiều ca liên tiếp.
- Khoảng chấm công giao giữa hai ca.
- Khoảng đệm theo cấu hình V1.

Ưu tiên sử dụng khoảng truy vấn có thể tận dụng index nếu vẫn giữ nguyên semantics.

Không tự sử dụng một khoảng mở rộng cố định cho mọi ca.

Không sửa SQL conditions làm mất bản ghi biên.

Kiểm tra thời điểm đúng bằng giới hạn bắt đầu và kết thúc.

## 30. Attendance Log Normalization

Bảo toàn cách HRM V1 xử lý dữ liệu chấm công đầu vào.

Xác minh:

- Sort order.
- Source ID.
- Employee grouping.
- Timestamp precision.
- Device mapping.
- Check type.
- Check direction.
- Duplicate raw logs.
- Invalid timestamps.
- Missing values.
- Unknown employees.

Phân biệt duplicate trong quá trình đồng bộ và duplicate trong thuật toán phân tích.

Không tự loại bỏ raw logs giống thời gian nếu chưa xác minh nghiệp vụ.

Không tự chỉnh sửa timestamp.

Không ghi đè dữ liệu nguồn.

Nếu V1 thực hiện normalization trong memory, bảo toàn semantics.

## 31. Check-in and Check-out Resolution

Đọc chính xác quy tắc xác định lượt vào và lượt ra.

Khảo sát:

- First valid log.
- Last valid log.
- Check-in window.
- Check-out window.
- Check type.
- Device type.
- Nhiều lượt chấm công.
- Lượt giữa ca.
- Khoảng thời gian tối thiểu giữa hai lượt.
- Lượt chấm công ngoài khung.
- Missing check-in.
- Missing check-out.
- No attendance logs.
- Multiple shifts.
- Overnight shifts.

Không thay thuật toán bằng MIN và MAX nếu V1 có logic phức tạp hơn.

Không tự suy đoán giờ vào hoặc giờ ra khi thiếu dữ liệu.

Không tự bổ sung lượt công giả.

Không dùng giờ vào ca làm lượt vào thực tế nếu nghiệp vụ không cho phép.

Không dùng giờ ra ca làm lượt ra thực tế nếu nghiệp vụ không cho phép.

Mỗi kết quả quan trọng cần có test case đối soát.

## 32. Overnight Shift Handling

Kiểm thử kỹ ca qua ngày.

Ví dụ cần khảo sát:

- Ca 22:00–06:00.
- Ca bắt đầu trước 00:00.
- Ca kết thúc sau 00:00.
- Ca kết thúc đúng 00:00.
- Ca bắt đầu đúng 00:00.
- Ca kéo dài sang tháng tiếp theo.
- Ca kéo dài sang năm tiếp theo.

Xác định:

- Ngày công chính thức.
- Shift date.
- Check-in date.
- Check-out date.
- Window boundaries.
- Quy tắc phân bổ raw logs.
- Trùng lặp giữa ca trước và ca sau.

Không tự cộng 24 giờ vào mọi thời điểm kết thúc nhỏ hơn thời điểm bắt đầu.

Chỉ áp dụng khi đúng semantics của V1.

## 33. Phase 14.6 — LeaveDays Integration

Tái sử dụng module LeaveDays Phase 12.

Đọc chính xác cách Workday Analysis hoặc Attendance Engine V1 sử dụng dữ liệu nghỉ phép.

Xác định:

- Employee ID.
- LeaveType.
- Khoảng ngày.
- Khoảng giờ.
- Số lượng nghỉ.
- Đơn vị nghỉ.
- Trạng thái.
- Người duyệt nếu ảnh hưởng.
- Các điều kiện lọc.
- Soft delete.
- Effective dates.

Kiểm tra:

- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Nghỉ nhiều ngày.
- Nghỉ qua ngày nghỉ.
- Nghỉ qua ngày lễ.
- Nhiều bản ghi nghỉ cùng ngày.
- Nghỉ phép trùng thời gian chấm công.
- Nghỉ phép trùng ca qua ngày.

Không tự tính số dư phép.

Không tự tạo hoặc trừ phép.

Không tự bổ sung số công nghỉ.

Không tự thay đổi leave_days.

Bảo toàn cách V1 chọn và phân bổ dữ liệu nghỉ vào từng ngày.

## 34. Overtimes Integration

Tái sử dụng Overtimes Phase 12.

Kiểm tra chính xác mapping:

- OvertimeTypeID1234 trong source legacy.
- Field MySQL tương ứng.
- ShiftID.
- Employee ID.
- Ngày tăng ca.
- Thời gian bắt đầu.
- Thời gian kết thúc.
- Trạng thái.
- Người duyệt nếu có.

Xác minh:

- Tăng ca trước ca.
- Tăng ca sau ca.
- Tăng ca ngày nghỉ.
- Tăng ca ngày lễ.
- Tăng ca qua ngày.
- Nhiều khoảng tăng ca.
- Tăng ca giao với giờ nghỉ.
- Tăng ca không có raw logs.
- Tăng ca có raw logs nhưng không có đăng ký.

Không mặc định thời gian đăng ký bằng thời gian được công nhận.

Không tự áp dụng hệ số tăng ca.

Không tự sửa overtimes.

Không tự tạo tăng ca từ raw logs.

Không tự thay đổi enum hoặc thứ tự ưu tiên.

## 35. Duty and Post-duty Integration

Đọc báo cáo Phase 13.

Xác định các bảng và fields trực, ra trực thực tế.

Kiểm tra:

- Ngày trực.
- Thời gian trực.
- Ngày ra trực.
- Thời gian ra trực.
- Nghỉ sau trực.
- Loại trực.
- Hệ số nếu có.
- Điều kiện áp dụng.
- Trạng thái.
- Quan hệ với ca làm việc.

Bảo toàn cách HRM V1 kết hợp trực với:

- Shifts.
- Rosters.
- LeaveDays.
- Overtimes.
- AttendanceLogs.
- Attendances.

Không tự coi trực là tăng ca.

Không tự coi ra trực là nghỉ phép.

Không tự cộng trùng khoảng thời gian.

Không tạo công thức tính công trực mới.

Nếu trực và ra trực được xử lý bằng field hoặc enum trong module khác, sử dụng đúng nguồn dữ liệu đã xác minh.

## 36. Holidays and Non-working Days

Xác định cách HRM V1 nhận diện:

- Ngày lễ.
- Ngày nghỉ hàng tuần.
- Ngày nghỉ theo Roster.
- Ngày nghỉ bù.
- Ngày làm việc đặc biệt.
- Ngày làm việc theo chu kỳ.

Không mặc định thứ Bảy hoặc Chủ nhật là ngày nghỉ.

Không tự thêm danh sách ngày lễ.

Không tự thêm quy định pháp lý vào thuật toán.

Không tự tạo hệ số ngày lễ.

Chỉ sử dụng cấu hình và nghiệp vụ thực tế đang tồn tại.

## 37. Conflict and Precedence Rules

Lập ma trận xử lý các tình huống chồng lấn.

Ví dụ:

- LeaveDays + AttendanceLogs.
- LeaveDays + Overtimes.
- LeaveDays + Duty.
- Overtimes + Duty.
- Duty + Post-duty.
- Shift + Overtime.
- Overnight Shift + Next-day Shift.
- Holiday + Roster.
- Non-working Day + AttendanceLogs.

Đối với từng trường hợp, ghi:

- Điều kiện.
- Dữ liệu được ưu tiên.
- Dữ liệu bị bỏ qua nếu có.
- Cách xử lý V1.
- Source reference.
- Expected result.
- Test case.

Không tự quyết định thứ tự ưu tiên.

Nếu source V1 không đủ căn cứ, đánh dấu NEEDS_BUSINESS_CONFIRMATION.

Không thay đổi logic để xử lý xung đột theo một quy tắc mới chưa được xác nhận.

## 38. Workday Analysis Output Contract

Xác minh toàn bộ output của HRM V1.

Lập mapping:

- Output key.
- Datatype.
- Nullable.
- Unit.
- Business meaning.
- Source method.
- Consumer.
- Format.

Phân biệt:

- Raw data.
- Resolved context.
- Intermediate result.
- Display data.
- Calculation result.
- Persisted result.

Không tự thay đổi kiểu dữ liệu output nghiệp vụ.

Không làm mất giá trị NULL hoặc 0.

Không đổi business result thành chuỗi đã format.

Chỉ format ngày, giờ, số lượng tại tầng presentation hoặc serializer phù hợp.

Giữ compatibility với các consumer Phase 15.

Không trả toàn bộ Entity nhạy cảm nếu API không cần.

## 39. Phase 14.7 — Workday Analysis Screen

Chuyển đổi màn hình phân tích ngày công theo nghiệp vụ HRM V1.

Màn hình độc lập.

Sử dụng Design System HRM V2.

Tham khảo:

- Employees.
- LeaveDays.
- Overtimes.
- Rosters.
- Các màn hình báo cáo hiện tại.

Yêu cầu:

- Page Header.
- Breadcrumb.
- Search Panel.
- Toolbar.
- jqxGrid.
- Loading state.
- Empty state.
- Error state.
- Pagination nếu phù hợp.
- Permission-based actions.

Cột thao tác hoặc xem chi tiết đặt đầu Grid.

Filter bố trí ngang như Ethnics.

Desktop ưu tiên 3–4 controls mỗi hàng.

Không để control nằm sát mép.

Không bố trí filter thành một cột dọc.

Không tạo Dashboard khác thay cho màn hình nghiệp vụ V1.

## 40. Workday Analysis Filters

Đối chiếu filters thực tế của HRM V1.

Khảo sát:

- Date from.
- Date to.
- Employee.
- Employee code.
- Employee name.
- Organization.
- Attendance Grade.
- Roster.
- Shift.
- Attendance status.
- Các điều kiện thực tế.

Sử dụng:

- JqxCommon.initDate.
- OrgStructureTree.
- Employee Lookup.
- OptionService.
- FormSearch.

Validate toàn bộ filters phía server.

Kiểm tra:

- Khoảng ngày không hợp lệ.
- Date from lớn hơn date to.
- Date range quá lớn.
- Employee IDs không hợp lệ.
- Organization IDs không hợp lệ.
- Data scope.

Không tự giới hạn một khoảng ngày cứng nếu V1 cần phân tích kỳ dài.

Nếu cần giới hạn vì hiệu năng, lập đề xuất cấu hình có căn cứ từ benchmark.

Không tự phân tích toàn bộ nhân viên và toàn bộ lịch sử khi thiếu filters nếu có nguy cơ gây tải lớn.

## 41. Grid Design

Các cột nghiệp vụ phải dựa trên source V1.

Khảo sát:

- Employee code.
- Employee name.
- Organization.
- Work date.
- Shift.
- Roster.
- Attendance Grade.
- Planned start time.
- Planned end time.
- Actual check-in.
- Actual check-out.
- Leave information.
- Overtime information.
- Duty information.
- Workday result.
- Analysis status.
- Các cột hiện có.

Không mặc định toàn bộ các cột trên phải xuất hiện.

Ưu tiên các cột quan trọng.

Sử dụng horizontal scroll hoặc column groups nếu cần.

Không để mọi cột quá rộng gây khó sử dụng.

Định dạng:

- Date: dd/MM/yyyy.
- Time: HH:mm hoặc HH:mm:ss theo nghiệp vụ.
- Decimal: bảo toàn precision.
- Missing values: hiển thị rõ ràng.
- Status: tiếng Việt.

Không hiển thị các mã kỹ thuật thay cho tên nghiệp vụ.

## 42. Workday Analysis Detail and Trace

Khảo sát khả năng xem chi tiết theo từng nhân viên và ngày.

Ưu tiên bảo toàn màn hình chi tiết hiện có của V1.

Có thể đề xuất Analysis Trace sử dụng kết quả và context đã được engine xác định:

- Employee.
- WorkHistory được chọn.
- Organization.
- OrgRoster được chọn.
- Roster được chọn.
- Shift được chọn.
- Attendance Grade.
- Raw logs được đọc.
- Check-in được chọn.
- Check-out được chọn.
- LeaveDays liên quan.
- Overtimes liên quan.
- Duty records liên quan.
- Các cảnh báo hoặc nguyên nhân đã xác minh.

Analysis Trace phải lấy từ chính pipeline nghiệp vụ.

Không tạo một thuật toán thứ hai để giải thích kết quả.

Không đưa dữ liệu debug nội bộ hoặc stack trace ra UI.

Không lưu thêm bảng trace nếu chưa được phê duyệt.

Không tự thêm workflow điều chỉnh công.

Nếu không đủ dữ liệu để giải thích chính xác, hiển thị trạng thái chưa xác định thay vì tạo lý do giả định.

Ghi nhận tính năng trace mới ngoài V1 như enhancement riêng cần xác nhận trước khi mở rộng phạm vi.

## 43. Phase 14.8 — Performance Analysis

Đây là màn hình có thể xử lý nhiều nhân viên và nhiều ngày.

Phải kiểm tra hiệu năng ngay từ giai đoạn thiết kế.

Ví dụ workload kiểm thử:

- 10 nhân viên x 1 ngày.
- 100 nhân viên x 7 ngày.
- 500 nhân viên x 31 ngày.
- Số lượng nhân viên thực tế của hệ thống nếu có môi trường test phù hợp.

Sử dụng dữ liệu giả lập hoặc bản sao đã được xử lý an toàn.

Đo:

- SQL query count.
- Total execution time.
- Data-loading time.
- Analysis time.
- Peak memory.
- Response size.
- Database execution plan.
- Concurrent request behavior nếu có điều kiện.

Không tự đặt kết quả benchmark giả.

Không đánh dấu PASS nếu chưa chạy kiểm thử.

## 44. Query Optimization Without Business Changes

Kiểm tra:

- N+1 queries.
- Query trong vòng lặp Employee.
- Query trong vòng lặp từng ngày.
- Lặp lại lookup Shifts.
- Lặp lại lookup AttGrades.
- Lặp lại OrgStructure traversal.
- Lặp lại WorkHistory retrieval.
- Lặp lại raw log retrieval.
- Query không cần thiết.
- Large IN clauses.
- Excessive ORM hydration.

Ưu tiên nếu phù hợp:

- Batch loading.
- Grouping by employee.
- Grouping by date.
- In-memory maps.
- Request-scoped caching.
- Select required columns.
- Reuse immutable configuration data.
- Chunk processing.

Không thay đổi thứ tự xử lý hoặc kết quả nghiệp vụ.

Mỗi tối ưu phải có regression test trước và sau.

Không cache sai dữ liệu theo ngày hiệu lực.

Không sử dụng cache chung làm lộ dữ liệu ngoài data scope.

Không tự sử dụng persistent cache cho cấu hình có thể thay đổi nếu chưa có cơ chế invalidation.

## 45. Large Result Handling

Phân biệt:

- Raw log pagination.
- Employee pagination.
- Workday result pagination.
- Monthly aggregation.

Không phân trang raw logs trước khi phân tích nếu điều đó làm mất lượt vào hoặc lượt ra cần thiết.

Không phân trang một phần dữ liệu trung gian rồi coi là toàn bộ kỳ.

Nếu xử lý theo Employee batches, phải đảm bảo context của từng nhân viên đầy đủ.

Nếu xử lý theo Date batches, phải bảo toàn các boundary của ca qua ngày và dữ liệu liên quan.

Không tự tạo Queue System hoặc background job framework.

Nếu runtime có nguy cơ timeout, sử dụng cơ chế hiện tại hoặc lập đề xuất CLI/batch phù hợp.

Không tự kích hoạt tiến trình dài trên runtime database.

## 46. Permissions and Data Security

Đối chiếu permission codes thực tế.

Xác minh quyền:

- Xem dữ liệu máy công.
- Xem phân tích ngày công.
- Thực hiện phân tích.
- Xem chi tiết.
- Đồng bộ dữ liệu nếu có action tương ứng.
- Export nếu V1 có.

Không tự tạo quyền CRUD cho màn hình chỉ đọc.

Không tạo quyền mới ngoài nghiệp vụ đã xác minh.

Kiểm tra authorization tại:

- UI.
- Controller.
- Policy.
- API.
- Data query scope.

Không cho người dùng xem dữ liệu nhân viên ngoài phạm vi được cấp quyền.

Không expose toàn bộ hồ sơ nhân viên.

Không đưa thông tin kết nối SQL Server vào response.

Không đưa dữ liệu chấm công thật vào public logs.

Nếu thiếu permission, chuẩn bị patch SQL chạy lặp an toàn.

Không tự thực thi SQL patch.

Không tự cấp quyền cho User hoặc Role.

## 47. Error Handling

Xác minh cách HRM V1 xử lý lỗi:

- Không tìm thấy nhân viên.
- Không có mã chấm công.
- Không tìm thấy WorkHistory.
- Không tìm thấy Attendance Grade.
- Không tìm thấy Roster.
- Không tìm thấy Shift.
- Dữ liệu cấu hình không hợp lệ.
- Dữ liệu máy công lỗi.
- Missing references.
- SQL Server connection errors.
- MySQL connection errors.
- Timeout.
- Invalid request.
- Unauthorized request.

Không silently bỏ qua lỗi có thể làm sai dữ liệu.

Không biến lỗi phân tích thành số công bằng 0 nếu nghiệp vụ không quy định.

Phân biệt:

- Không có dữ liệu.
- Không có lượt chấm công.
- Không xác định được lịch.
- Không xác định được ca.
- Không đủ cấu hình.
- Lỗi hệ thống.
- Lỗi quyền.

Sử dụng JSON Response Contract hiện tại.

Không tạo response format mới không cần thiết.

## 48. Data Persistence and Read-only Safety

Xác định các thao tác nào thực sự cần ghi dữ liệu trong Workday Analysis V1.

Nếu màn hình chỉ có chức năng phân tích và xem kết quả:

- Giữ read-only.
- Không tự cập nhật Attendances.
- Không tự cập nhật Employees.
- Không tự cập nhật WorkHistories.
- Không tự cập nhật raw logs.
- Không tự cập nhật LeaveDays hoặc Overtimes.

Nếu V1 có bước lưu dữ liệu phân tích trung gian:

- Xác định đúng bảng.
- Xác định transaction boundary.
- Xác định điều kiện cập nhật.
- Bảo toàn semantics.
- Kiểm tra duplicate.
- Kiểm tra rollback.
- Chỉ kiểm thử ghi dữ liệu trên database test độc lập.

Không tự biến thao tác tìm kiếm thành thao tác tính công chính thức.

## 49. Phase 14.9 — Regression Strategy

Mục tiêu không chỉ là PHPUnit PASS.

Mục tiêu quan trọng là chứng minh Workday Analysis HRM V2 cho kết quả tương đương HRM V1 với cùng dữ liệu đầu vào và cùng cấu hình.

Chuẩn bị phương pháp đối soát:

1. Chọn bộ dữ liệu test xác định.
2. Chuẩn hóa nguồn dữ liệu đầu vào.
3. Chạy implementation HRM V1 trong môi trường an toàn nếu có thể.
4. Lưu expected results.
5. Chạy HRM V2 với cùng dữ liệu.
6. So sánh context đã được resolve.
7. So sánh raw log selection.
8. So sánh intermediate results.
9. So sánh output fields.
10. Báo cáo differences.

Không tự tạo expected results từ chính code HRM V2 rồi dùng chúng để chứng minh V2 tương đương V1.

Không sửa expected results chỉ để test PASS.

Nếu không thể chạy V1 an toàn:

- Ghi rõ NOT_TESTED hoặc BLOCKED.
- Sử dụng characterization tests dựa trên source đã xác minh.
- Không tuyên bố đạt full parity.

## 50. Golden Dataset

Chuẩn bị bộ dữ liệu synthetic fixtures cho các tình huống nghiệp vụ.

Nhóm A — Employee Lifecycle:

- Nhân viên đang làm việc.
- Nhân viên mới vào làm.
- Nhân viên nghỉ việc giữa kỳ.
- Nhân viên chưa có WorkHistory.
- Nhân viên chuyển phòng ban giữa kỳ.
- Nhân viên thay đổi vị trí.
- Nhân viên thay đổi phương thức tính công.

Nhóm B — Roster và Shift:

- Lịch hành chính.
- Lịch theo chu kỳ nhiều tuần nếu có.
- Ngày nghỉ.
- Lịch thay đổi giữa kỳ.
- Lịch đơn vị.
- Lịch cá nhân nếu có.
- Kế thừa lịch đơn vị cha nếu có.
- Ca trong ngày.
- Ca qua ngày.
- Nhiều ca trong ngày nếu có.

Nhóm C — Attendance Logs:

- Đủ lượt công.
- Đi trễ.
- Về sớm.
- Thiếu lượt vào.
- Thiếu lượt ra.
- Không có lượt công.
- Nhiều lượt công.
- Lượt công trùng.
- Nhiều thiết bị.
- Lượt công ngoài khung.
- Lượt công đúng boundary.
- Lượt công đến muộn từ quá trình sync.

Nhóm D — LeaveDays:

- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Nghỉ nhiều ngày.
- Nghỉ qua ngày lễ.
- Nghỉ trùng lượt chấm công.

Nhóm E — Overtimes:

- Tăng ca trước ca.
- Tăng ca sau ca.
- Tăng ca qua ngày.
- Tăng ca ngày nghỉ.
- Tăng ca ngày lễ.
- Nhiều bản ghi tăng ca.
- Tăng ca không có raw logs.

Nhóm F — Duty and Post-duty:

- Trực trong ngày.
- Trực qua ngày.
- Ra trực.
- Trực trùng tăng ca.
- Trực trùng nghỉ phép.

Nhóm G — Boundaries:

- 00:00:00.
- 23:59:59.
- Cuối tháng.
- Đầu tháng.
- Cuối năm.
- Đầu năm.
- Effective date.
- NULL.
- 0.
- -1 nếu nghiệp vụ sử dụng.
- Khoảng thời gian đúng bằng boundary.

Nhóm H — Data Integrity:

- Missing Shift.
- Missing Roster.
- Missing Attendance Grade.
- Missing Employee mapping.
- Deleted references.
- Invalid hierarchy.
- Duplicate WorkHistory effective date.
- Historical references.

Chỉ áp dụng các tình huống thực sự thuộc nghiệp vụ V1.

Expected results phải có source reference hoặc baseline chạy từ V1.

## 51. Comparison Matrix

Tạo báo cáo đối soát theo cấu trúc:

- Test case ID.
- Description.
- Input dataset.
- Employee context V1.
- Employee context V2.
- WorkHistory V1.
- WorkHistory V2.
- Roster V1.
- Roster V2.
- Shift V1.
- Shift V2.
- Attendance Grade V1.
- Attendance Grade V2.
- Raw log selection V1.
- Raw log selection V2.
- Check-in V1.
- Check-in V2.
- Check-out V1.
- Check-out V2.
- Business inputs V1.
- Business inputs V2.
- Final analysis output V1.
- Final analysis output V2.
- Difference.
- Root cause.
- Status.

Không chỉ so sánh tổng số công cuối cùng.

Phải có khả năng xác định sai lệch xuất hiện ở bước nào trong pipeline.

Phân loại difference:

- MIGRATION_BUG.
- LEGACY_BEHAVIOR.
- DATA_DIFFERENCE.
- CONFIGURATION_DIFFERENCE.
- PRESENTATION_ONLY.
- NEEDS_BUSINESS_CONFIRMATION.
- NOT_TESTED.

Không bỏ qua difference ảnh hưởng nghiệp vụ.

## 52. Synchronization Testing

Kiểm thử Service và Command bằng fake datasource, mock hoặc database test phù hợp.

Test:

- Source connection failure.
- Empty source result.
- Valid source records.
- Duplicate source records.
- Duplicate target records.
- Unknown attendance code.
- Invalid timestamp.
- Multiple records with same timestamp.
- Late-arriving records.
- Batch failure.
- Retry.
- Cursor recovery.
- Duplicate command invocation.
- Command exit code.
- Logging.
- Dry-run safety nếu triển khai.

Không chạy đồng bộ thật trên database hrm.

Không chạy Scheduler.

Không kiểm thử bằng dữ liệu máy chấm công production khi chưa được phép.

## 53. Frontend Testing

Kiểm tra:

- Trang Workday Analysis mở thành công.
- Menu hiển thị đúng quyền.
- Filter ngang.
- JqxCommon.initDate.
- Date range validation.
- Employee Lookup.
- OrgStructureTree Multiple Selection.
- Check All.
- Cascading checkbox.
- Search.
- Grid loading.
- Empty result.
- Error response.
- Pagination.
- Horizontal scroll.
- Date/time format.
- Missing values.
- Historical employee display.
- Xem chi tiết nếu có.
- Không bị lệch dropdown trong Modal.
- Không có lỗi JavaScript Console.

Nếu UI có nút phân tích, kiểm tra không gửi request trùng khi click liên tục.

Không tự đánh dấu PASS nếu chỉ đọc source.

Thực hiện browser tests nếu môi trường hỗ trợ.

## 54. Full Regression

Chạy toàn bộ PHPUnit ngoại tuyến.

Kiểm tra hồi quy:

- System Core.
- Master Data.
- OrgStructures.
- Employees.
- WorkHistories.
- Contracts.
- Shifts.
- AttGradeTypes.
- AttGrades.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management.
- OptionService.
- Employee Lookup.
- OrgStructureTree.
- JqxCommon.
- Các Common bị ảnh hưởng.

Chỉ chạy test ghi dữ liệu trên datasource test độc lập đã xác minh.

Kiểm tra test bootstrap và datasource trước khi chạy.

Không cho test tự fallback sang database hrm khi thiếu cấu hình test.

Không sử dụng dữ liệu nhân viên thật làm fixtures.

Ghi rõ:

- PASS.
- FAIL.
- BLOCKED.
- NOT_TESTED.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

## 55. Checkpoint Implementation

Chia Phase 14 thành chín checkpoint có thể resume độc lập.

### Checkpoint 14.1 — Architecture and Business Analysis

- Review Phase 13.
- Đọc source V1.
- Call graph.
- Database mapping.
- Field mapping.
- Xác định boundary Phase 14 và Phase 15.
- Method parity inventory.
- Xác định risks.
- Xác định golden dataset.

Chỉ phân tích và documentation tại checkpoint này.

Nếu phát hiện boundary chưa rõ hoặc blocker nghiệp vụ nghiêm trọng, dừng phần bị ảnh hưởng và báo cáo.

### Checkpoint 14.2 — AttendanceLogs

- Schema compatibility.
- Table và Entity.
- Data access.
- Read-only list nếu V1 có.
- Filters.
- Permissions.
- Tests.

### Checkpoint 14.3 — Attendance Synchronization

- Service.
- Command.
- SQL Server mapping.
- Incremental sync.
- Duplicate handling.
- Logging.
- Safety checks.
- Mock hoặc test datasource.
- Scheduler migration documentation.

Không kích hoạt đồng bộ thật.

### Checkpoint 14.4 — Employee and Configuration Resolution

- Employee selection.
- Employee lifecycle.
- WorkHistory Resolution.
- Organization Resolution.
- Attendance Grade Resolution.
- Roster Resolution.
- Shift Resolution.
- Characterization tests.

### Checkpoint 14.5 — Workday Analysis Engine

- Chuyển đổi core analysis methods.
- Legacy compatibility.
- Raw log selection.
- Check-in và check-out.
- Ca qua ngày.
- Date/time boundaries.
- Output contract.
- Method parity tests.

### Checkpoint 14.6 — Business Data Integration

- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Conflict rules.
- Historical context.
- Regression tests.

### Checkpoint 14.7 — Workday Analysis UI

- List screen.
- Filters.
- Grid.
- Date controls.
- Employee Lookup.
- OrgStructureTree.
- Detail view theo nghiệp vụ thực tế.
- Permissions.
- Browser tests.

### Checkpoint 14.8 — Performance and Security

- Query review.
- N+1 review.
- Batch loading.
- Memory review.
- Response size.
- Data scope.
- Error handling.
- Regression trước và sau tối ưu.
- Benchmark thực tế nếu môi trường hỗ trợ.

Không thay đổi business results để cải thiện hiệu năng.

### Checkpoint 14.9 — Final Parity and Acceptance Review

- Golden dataset.
- V1/V2 comparison.
- Difference analysis.
- PHPUnit.
- Browser tests.
- MySQL integration tests nếu có.
- Performance report.
- Documentation.
- Phase 15 readiness.

## 56. Progress Tracking and Resume

Cập nhật progress ngay sau từng checkpoint.

Sử dụng:

docs/migration/migration-progress.md

Tạo thêm tài liệu checkpoint nếu chưa có tài liệu tương đương:

docs/migration/phase-14-checkpoints.md

Mỗi checkpoint ghi:

- Status.
- Scope.
- Files changed.
- Business rules verified.
- Source references.
- Tests executed.
- Test results.
- Remaining tasks.
- Blockers.
- Next checkpoint.

Các trạng thái:

- NOT_STARTED.
- IN_PROGRESS.
- IMPLEMENTED.
- READY_FOR_MANUAL_ACCEPTANCE.
- VERIFIED.
- BLOCKED.

Nếu gặp Usage Limit hoặc context limit:

- Resume từ checkpoint gần nhất.
- Đọc progress.
- Kiểm tra git diff.
- Không thực hiện lại phần đã hoàn thành.
- Không ghi đè các thay đổi hiện tại.

Checkpoint chỉ được xem là VERIFIED khi có bằng chứng kiểm thử phù hợp.

Không tự commit hoặc push.

## 57. Documentation

Tạo hoặc cập nhật theo cấu trúc thực tế:

- docs/requirements/workday-analysis.md.
- docs/requirements/attendance-logs.md nếu có màn hình.
- docs/business/attendance-data-integration.md.
- docs/business/workday-analysis.md.
- docs/business/workday-analysis-resolution-rules.md.
- docs/business/workday-analysis-time-handling.md.
- docs/business/workday-analysis-conflict-rules.md.
- docs/migration/workday-analysis-call-graph.md.
- docs/migration/workday-analysis-field-mapping.md.
- docs/migration/workday-analysis-method-parity.md.
- docs/migration/phase-14-checkpoints.md.
- docs/migration/phase-14-workday-analysis-review.md.
- docs/migration/phase-15-readiness-review.md.
- docs/testing/workday-analysis-test-cases.md.
- docs/testing/workday-analysis-parity-report.md.
- docs/testing/workday-analysis-performance-report.md.
- docs/setup/attendance-sync-scheduler.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.

Không tạo tài liệu trùng lặp.

Mỗi business rule quan trọng phải có source reference.

Không đưa credentials hoặc dữ liệu nhân viên thật vào tài liệu.

## 58. Phase 15 Readiness

Sau khi hoàn thành Phase 14, xác định các dependency đã sẵn sàng cho Phase 15.

Kiểm tra:

- AttendanceLogs.
- Employee selection.
- WorkHistories.
- Organization resolution.
- Attendance Grade resolution.
- Roster resolution.
- Shift resolution.
- Raw log selection.
- Overnight shift handling.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Workday Analysis output.
- Legacy classes.
- CalculateAttendanceService integration.
- Intermediate data.
- Attendances persistence dependencies.
- Test dataset.

Đặc biệt ghi nhận những phần CalculateAttendance đã được chuyển đổi như dependency nếu có.

Không thực hiện lại các phần đó ở Phase 15.

Không tự chuyển sang Phase 15.

Nếu còn blocker ảnh hưởng kết quả nghiệp vụ, báo cáo rõ.

Không đánh dấu READY_FOR_PHASE_15 khi chưa xử lý hoặc chưa có quyết định đối với blocker nghiêm trọng.

## 59. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thay đổi database schema.
- Không import lại dữ liệu.
- Không tự tạo index trên runtime.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự sửa dữ liệu nhân viên thật.
- Không tự sửa WorkHistories.
- Không tự thay đổi Rosters hoặc OrgRosters.
- Không tự sửa Shifts hoặc AttGrades.
- Không tự tạo raw attendance logs.
- Không tự sửa dữ liệu máy chấm công gốc.
- Không tự tạo LeaveDays.
- Không tự tạo Overtimes.
- Không tự tạo Duty hoặc Post-duty records.
- Không tự kích hoạt Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không chạy test ghi dữ liệu trên database hrm.
- Không tự tính công chính thức trên runtime.
- Không tự cập nhật Attendances ngoài phạm vi V1 đã xác minh.
- Không tự thay đổi thuật toán tính công.
- Không tự tạo Attendance Rule Engine mới.
- Không tự triển khai Payroll.
- Không tạo Shared Core Plugin.
- Không nâng cấp dependencies.
- Không tự commit hoặc push.

Nếu phát hiện cần thay đổi nghiệp vụ, schema hoặc kiến trúc ngoài phạm vi, lập đề xuất riêng và ghi NEEDS_APPROVAL.

## 60. Final Acceptance Report

Báo cáo cuối Phase phải đầy đủ.

### A. Architecture

1. Kiến trúc Workday Analysis V1.
2. Kiến trúc Workday Analysis V2.
3. Call graph.
4. Ranh giới với Phase 15.
5. Các legacy dependencies.
6. Method parity mapping.

### B. Attendance Data

7. AttendanceLogs mapping.
8. SQL Server integration.
9. Synchronization Service.
10. Synchronization Command.
11. Incremental synchronization.
12. Duplicate handling.
13. Retry và concurrency.
14. Scheduler migration plan.

### C. Business Resolution

15. Employee selection.
16. Employee Lifecycle.
17. WorkHistory Resolution.
18. Organization Resolution.
19. Attendance Grade Resolution.
20. Roster Resolution.
21. Shift Resolution.
22. Quy tắc ngày hiệu lực.
23. Quy tắc chu kỳ lịch làm việc.

### D. Analysis Engine

24. Raw log query window.
25. Check-in và check-out.
26. Multiple attendance logs.
27. Missing attendance logs.
28. Overnight shifts.
29. Time boundaries.
30. LeaveDays integration.
31. Overtimes integration.
32. Duty và Post-duty integration.
33. Holiday handling.
34. Conflict và precedence rules.
35. Output contract.

### E. UI

36. Danh sách màn hình.
37. URL và API.
38. Filters.
39. Grid.
40. Detail view nếu có.
41. Common controls.
42. Permissions.
43. Hướng dẫn nghiệm thu giao diện.

### F. Testing and Performance

44. Tổng số PHPUnit tests.
45. Tổng số assertions.
46. Số browser tests.
47. Số integration tests.
48. Số golden dataset cases.
49. Số cases thực tế đối soát được với V1.
50. Số cases khớp.
51. Số cases không khớp.
52. Danh sách differences.
53. Query count.
54. Execution time.
55. Peak memory.
56. Response size.
57. Các kiểm thử chưa thực hiện.

### G. Final Readiness

58. Danh sách file tạo mới.
59. Danh sách file chỉnh sửa.
60. SQL patch nếu cần.
61. Permissions còn thiếu.
62. Technical backlog.
63. Các vấn đề NEEDS_APPROVAL.
64. Các vấn đề NEEDS_BUSINESS_CONFIRMATION.
65. Các blocker.
66. Trạng thái Phase 14.
67. Điều kiện bắt đầu Phase 15.

Không tuyên bố kết quả tương đương V1 nếu chưa có kiểm thử đối soát thực tế.

Nếu đã hoàn thành code nhưng chưa nghiệm thu runtime, đánh dấu:

READY_FOR_MANUAL_ACCEPTANCE.

Nếu đã đủ điều kiện bắt đầu Phase 15, ghi riêng:

READY_FOR_PHASE_15.

Dừng lại sau Phase 14.

Không tự chuyển sang Phase 15.

# Phase 15 — Attendance Calculation

## 1. Project Context

HRM V2 đã triển khai:

- Phase 0–3: Application Foundation & Existing Database Integration.
- Phase 4: Master Data Management.
- Phase 5: Organization Management.
- Phase 6 và 6.10: Employee Management.
- Phase 7 và 7.7: Employee Documents, Rewards & Disciplines.
- Phase 8 và 8.9: Contract Management & Currency Integration.
- Phase 9: Employee Records Review & Attendance Readiness.
- Phase 10: Attendance Configuration.
- Phase 11 và 11.9: Roster Management & OrgStructureTree Modal Fix.
- Phase 12: Leave & Overtime Management.
- Phase 13: Duty Management.
- Phase 14: Workday Analysis & Attendance Data Integration.

Người dùng xác nhận Codex đã hoàn thành Phase 14.

Tiếp tục Phase 15 — Attendance Calculation.

Đây là Phase trọng tâm của phân hệ chấm công và là nền tảng của Payroll.

Thuật toán CalculateAttendance của HRM V1 trước đây đã được chuyển đổi từ C# sang PHP.

Phải đọc kỹ implementation hiện tại, bảo toàn toàn bộ nghiệp vụ và các lớp legacy compatibility.

Không thực hiện lại Phase 14.

Nguyên tắc bắt buộc:

Migration First.

Business Parity First.

Data Integrity First.

Optimization Later.

Không đơn giản hóa thuật toán khi chưa hiểu đầy đủ nghiệp vụ.

## 2. Objectives

Mục tiêu:

1. Phân tích đầy đủ kiến trúc tính công HRM V1.
2. Xác định các thành phần đã được chuyển đổi tại Phase 14.
3. Chuyển đổi CalculateAttendanceService và các dependency thực tế còn thiếu.
4. Bảo toàn toàn bộ công thức tính công.
5. Bảo toàn business enums, constants và quy tắc thời gian.
6. Tích hợp Workday Analysis đã triển khai.
7. Tính công theo nhân viên, đơn vị và khoảng thời gian theo nghiệp vụ V1.
8. Lưu kết quả công đúng cấu trúc database hiện tại.
9. Bảo toàn nghiệp vụ tính công lại.
10. Hoàn thiện Attendance Calculation Command.
11. Hoàn thiện màn hình Attendances.
12. Kiểm soát transaction, concurrency và duplicate.
13. Kiểm thử hiệu năng.
14. Đối soát kết quả HRM V1 và HRM V2.
15. Chuẩn bị dữ liệu cho Phase 17 — Payroll.

Không triển khai Payroll trong Phase này.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema tham chiếu:

data/reference/hrm.sql

Kiểm tra đường dẫn thực tế và datasource trước khi sử dụng.

Chỉ chỉnh sửa HRM V2.

HRM V1 là nguồn tham chiếu read-only.

Không chỉnh sửa Application Starter.

Không đưa credentials hoặc thông tin nhân viên thật vào tài liệu, fixtures hoặc logs.

## 4. Mandatory Reference Documents

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-business-crud-reference.md.
- docs/business/work-history-management.md.
- docs/business/attendance-architecture.md.
- docs/business/attendance-configuration.md.
- docs/business/attendance-calculation-dependencies.md.
- docs/business/att-grade-algorithm-dependencies.md.
- docs/business/shift-time-handling.md.
- docs/business/roster-management.md.
- docs/business/roster-resolution-rules.md.
- docs/business/leave-overtime-attendance-dependencies.md.
- docs/business/duty-attendance-dependencies.md.
- docs/business/workday-analysis.md.
- docs/business/workday-analysis-resolution-rules.md.
- docs/business/workday-analysis-time-handling.md.
- docs/business/workday-analysis-conflict-rules.md.
- docs/migration/workday-analysis-call-graph.md.
- docs/migration/workday-analysis-field-mapping.md.
- docs/migration/workday-analysis-method-parity.md.
- docs/migration/phase-14-checkpoints.md.
- docs/migration/phase-14-workday-analysis-review.md.
- docs/migration/phase-15-readiness-review.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-regression-plan.md.
- docs/testing/workday-analysis-test-cases.md.
- docs/testing/workday-analysis-parity-report.md.
- docs/testing/workday-analysis-performance-report.md.
- data/reference/hrm.sql.

Kiểm tra tên và đường dẫn thực tế.

Ưu tiên kết quả phân tích và code đã hoàn thành tại Phase 14.

Không tạo lại tài liệu hoặc Service đã có.

## 5. Pre-implementation Review

Kiểm tra:

- git status.
- git diff.
- Phase 14 checkpoints.
- Phase 14 acceptance report.
- Phase 15 readiness report.
- Kết quả PHPUnit mới nhất.
- Kết quả browser tests.
- Kết quả integration tests.
- Workday Analysis parity report.
- Performance report.
- Technical backlog.
- Blockers.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Xác định:

- Các method CalculateAttendance đã được chuyển đổi.
- Các legacy classes đã có trong V2.
- Các dependency chưa được chuyển đổi.
- Các nghiệp vụ chưa được đối soát.
- Các khác biệt giữa V1 và V2.

Không thực hiện lại những phần đã hoàn thành.

Không ghi đè thay đổi hiện tại.

Nếu Phase 14 chưa đạt full business parity, xác định chính xác những sai lệch ảnh hưởng tới Phase 15.

Không tiếp tục phần tính công bị ảnh hưởng bởi blocker nghiêm trọng.

## 6. Phase 15.1 — Attendance Calculation Architecture

Đọc toàn bộ source tính công HRM V1.

Khảo sát các thành phần thực tế:

- AttendancesController.
- AttendancesTable.
- Attendance Entity.
- AttendancesTablePolicy.
- CalculateAttendanceService.
- AttendanceCalculationService.
- WorkdayAnalysisService.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- Các Attendance Legacy Classes.
- Các Service xử lý Employee Context.
- Các Service xử lý WorkHistories.
- Các Service xử lý thời gian.
- Các Service tổng hợp kết quả.
- Các Commands tính công.
- Templates.
- JavaScript.
- Routes.
- Menu.
- Permissions.
- Database schema.

Tên class trên chỉ là phạm vi khảo sát.

Xác minh chính xác tên class, file và method thực tế.

Nếu source C# gốc còn có trong project reference hoặc được cung cấp, có thể sử dụng để đối chiếu.

Không tự yêu cầu viết lại thuật toán dựa trên C# nếu bản PHP V1 đã là implementation nghiệp vụ chính thức.

HRM V1 PHP là baseline migration trừ khi người dùng xác nhận khác.

## 7. Full Calculation Call Graph

Lập call graph từ tất cả entry points tính công.

Xác định:

- Controller action.
- API endpoint.
- CLI command.
- Request parameters.
- Authorization.
- Data scope.
- Employee selection.
- Date range.
- Data preparation.
- Workday Analysis.
- Calculation engine.
- Legacy methods.
- Business calculation order.
- Intermediate data.
- Result mapping.
- Persistence.
- Transaction.
- Logging.
- Response.

Đối với từng method:

- Source file.
- Class.
- Method.
- Caller.
- Input.
- Output.
- Dependencies.
- Side effects.
- Exceptions.
- Transaction boundary.

Phân biệt method read-only và method ghi dữ liệu.

Xác định chính xác toàn bộ bảng có thể bị ghi hoặc cập nhật trong quá trình tính công.

Tạo tài liệu:

docs/migration/attendance-calculation-call-graph.md.

## 8. Phase 14 Reuse

Đọc implementation Workday Analysis HRM V2.

Xác định các chức năng đã hoàn thành:

- Employee selection.
- Employee Lifecycle.
- WorkHistory Resolution.
- Organization Resolution.
- Attendance Grade Resolution.
- Roster Resolution.
- Shift Resolution.
- Attendance Log selection.
- Check-in và Check-out.
- Overnight Shift.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Output contract.
- Legacy compatibility.

Tái sử dụng trực tiếp các thành phần phù hợp.

Không sao chép toàn bộ WorkdayAnalysisService thành CalculateAttendanceService.

Không tạo hai pipeline xử lý cùng một nghiệp vụ với kết quả khác nhau.

Nếu CalculateAttendance trong V1 có logic riêng không sử dụng WorkdayAnalysis, phải bảo toàn đúng boundary thực tế.

Không ép thuật toán sử dụng WorkdayAnalysisService chỉ vì kiến trúc đề xuất.

## 9. Phase 15.2 — Legacy Algorithm Migration

Đọc đầy đủ từng method tính công của HRM V1.

Bao gồm:

- Public methods.
- Protected methods.
- Private methods.
- Static methods.
- Helper methods.
- Constants.
- Enums.
- Conditional branches.
- Loops.
- Comparisons.
- Sorting.
- Grouping.
- Date/time transformations.
- Mathematical calculations.
- Rounding.
- Default values.
- Null handling.
- Fallback.
- Exception handling.

Lập Method Parity Matrix:

- V1 file.
- V1 class.
- V1 method.
- V2 file.
- V2 class.
- V2 method.
- Business responsibility.
- Input contract.
- Output contract.
- Migration status.
- Test coverage.
- Known differences.

Mỗi method nghiệp vụ V1 phải được phân loại:

- REUSED_FROM_PHASE_14.
- MIGRATED.
- FRAMEWORK_ADAPTATION.
- NOT_APPLICABLE.
- NEEDS_BUSINESS_CONFIRMATION.
- BLOCKED.

Không bỏ sót method chỉ vì chưa tìm thấy caller trực tiếp.

Phải kiểm tra dynamic calls hoặc các dependency gián tiếp nếu tồn tại.

## 10. Algorithm Preservation Rules

Được phép thay đổi:

- Namespace.
- CakePHP 5 compatibility.
- TableLocator access.
- Dependency injection.
- Coding style.
- Framework date/time compatibility.
- Authorization integration.
- Response serialization.
- Testability.
- Infrastructure error handling.

Không tự thay đổi:

- Công thức tính công.
- Thứ tự phép tính.
- Thứ tự xử lý nghiệp vụ.
- Điều kiện so sánh.
- Greater-than và greater-than-or-equal semantics.
- Inclusive và exclusive boundaries.
- Default values.
- Business enums.
- Constants.
- Rounding.
- Precision.
- Unit.
- Fallback rules.
- Sorting priority.
- Historical lookup.
- Kết quả đầu ra.

Không refactor công thức toán học chỉ vì biểu thức có thể viết ngắn hơn.

Nếu phát hiện lỗi nghiệp vụ trong V1:

- Ghi source reference.
- Tạo test case tái hiện.
- Mô tả ảnh hưởng.
- Ghi LEGACY_BEHAVIOR hoặc NEEDS_BUSINESS_CONFIRMATION.
- Không tự thay đổi kết quả nghiệp vụ.

Nếu là lỗi bảo mật hoặc nguy cơ mất dữ liệu, phải xử lý như blocker thay vì sao chép nguyên trạng.

## 11. Database Compatibility

Sử dụng database hrm hiện tại.

Đối chiếu toàn bộ bảng được thuật toán tính công sử dụng.

Đặc biệt:

- attendances.
- attendance_logs.
- employees.
- work_histories.
- org_structures.
- att_grade_types.
- att_grades.
- shifts.
- rosters.
- org_rosters.
- leave_types.
- leave_days.
- overtimes.
- Các bảng trực và ra trực thực tế.
- Các bảng ngày lễ.
- Các bảng dữ liệu trung gian.
- Các bảng điều chỉnh công nếu có.

Bảo toàn:

- Tên bảng.
- Tên field.
- Primary key.
- Business key.
- Datatype.
- Precision.
- Scale.
- Nullable.
- Default values.
- Existing indexes.
- Audit fields.
- Soft-delete semantics.
- Business enums.
- Historical values.
- Existing relationships.

Không tự tạo bảng attendance_results mới.

Không tự tạo bảng tổng hợp công mới.

Không tự tạo bảng khóa kỳ công mới.

Không tự thêm foreign key.

Không tự thêm unique constraint.

Không tự thay đổi schema.

Nếu cần index hoặc constraint để đảm bảo hiệu năng và concurrency, lập đề xuất NEEDS_APPROVAL riêng.

Không tự thực thi SQL.

## 12. Attendance Result Field Mapping

Lập mapping đầy đủ tất cả fields của bảng attendances và các bảng kết quả liên quan.

Đối với mỗi field:

- Database table.
- Database column.
- Datatype.
- Precision.
- Scale.
- Nullable.
- Default value.
- Business meaning.
- Unit.
- Input source.
- Calculation method.
- Assignment point.
- Rounding rule.
- Persistence behavior.
- Consumer.
- Source reference.

Phân loại fields:

- INPUT.
- RESOLVED_CONTEXT.
- CALCULATED_RESULT.
- MANUAL_ADJUSTMENT.
- SYSTEM_MANAGED.
- AUDIT.
- LEGACY_COMPATIBILITY.

Không mặc định tất cả fields trong attendances đều do CalculateAttendance sinh ra.

Đặc biệt xác định những fields do người dùng chỉnh sửa thủ công hoặc được module khác cập nhật.

Không ghi đè những fields đó khi tính công lại nếu nghiệp vụ V1 không cho phép.

Tạo:

docs/migration/attendance-result-field-mapping.md.

## 13. Phase 15.3 — Attendance Data Preparation

Tái sử dụng dữ liệu đã phân tích tại Phase 14.

Kiểm tra đầy đủ:

- Employees.
- Employee lifecycle.
- WorkHistory hiệu lực.
- Organization context.
- Attendance Grade.
- Roster.
- OrgRoster.
- Shift.
- Attendance Logs.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Manual adjustment nếu có.

Đối với từng nhân viên và từng ngày:

- Phải xác định đúng dữ liệu đầu vào.
- Không sử dụng WorkHistory hiện tại cho toàn bộ kỳ nếu V1 không làm vậy.
- Không lấy lịch hiện tại thay thế lịch lịch sử.
- Không tự gán Shift mặc định.
- Không tự gán Attendance Grade mặc định.
- Không tạo lượt chấm công giả.
- Không biến missing configuration thành số công 0 nếu nghiệp vụ không quy định.

Bảo toàn các trường hợp đặc biệt được xác minh tại Phase 14.

## 14. Attendance Calculation Scope

Phân tích các phạm vi tính công thực tế của HRM V1.

Khảo sát:

- Một nhân viên.
- Nhiều nhân viên.
- Một đơn vị.
- Nhiều đơn vị.
- Đơn vị và các đơn vị con.
- Một ngày.
- Khoảng ngày.
- Kỳ công.
- Toàn bộ nhân viên.

Chỉ triển khai các phạm vi V1 hỗ trợ hoặc đã có requirements được xác nhận.

Xác định chính xác cách truyền parameters.

Không tự thay đổi semantics của Employee IDs và Organization IDs.

Kiểm tra quyền tính công và phạm vi nhân viên phía server.

Không tin tưởng client gửi danh sách IDs mà không kiểm tra authorization.

Phân biệt:

- Không chọn nhân viên.
- Danh sách nhân viên rỗng.
- Không chọn đơn vị.
- Chọn toàn bộ.

Không để request thiếu filter vô tình tính công toàn bộ nhân viên.

## 15. Employee Lifecycle Calculation

Xác minh cách V1 xử lý:

- Ngày trước khi vào làm.
- Ngày vào làm.
- Ngày làm việc bình thường.
- Ngày nghỉ việc.
- Ngày sau khi nghỉ việc.
- Nhân viên nghỉ việc giữa tháng.
- Nhân viên chưa có mã chấm công.
- Nhân viên chưa có WorkHistory.
- Nhân viên có WorkHistory tương lai.
- Nhân viên thay đổi đơn vị trong kỳ.
- Nhân viên thay đổi phương thức tính công.

Không mặc định mọi nhân viên đang inactive đều bị loại khỏi kỳ công quá khứ.

Không tự sinh công cho những ngày nằm ngoài thời gian làm việc hợp lệ.

Bảo toàn inclusive và exclusive boundaries.

## 16. Phase 15.4 — Core Attendance Calculation

Chuyển đổi đầy đủ thuật toán tính công chính thức.

Xác minh tất cả chỉ số mà V1 tính toán.

Khảo sát:

- Công chuẩn.
- Công thực tế.
- Công hưởng lương.
- Công không hưởng lương.
- Công ngày nghỉ.
- Công ngày lễ.
- Công phép.
- Thời gian làm việc.
- Thời gian làm việc được công nhận.
- Đi trễ.
- Về sớm.
- Thiếu lượt công.
- Công trực.
- Công ra trực.
- Giờ tăng ca.
- Các chỉ số đặc thù khác.

Không mặc định tất cả chỉ số trên đều tồn tại.

Đối với mỗi chỉ số, xác định:

- Công thức.
- Input fields.
- Business conditions.
- Calculation order.
- Unit.
- Precision.
- Rounding.
- Output field.
- Source method.
- Test cases.

Không tự xây dựng công thức mới.

## 17. Working Time Calculation

Xác minh cách V1 xác định thời gian làm việc.

Kiểm tra:

- Thời gian làm việc theo ca.
- Thời gian chấm công thực tế.
- Khoảng nhận công.
- Thời gian làm việc tối thiểu.
- Thời gian nghỉ giữa ca.
- Nghỉ nhiều khoảng nếu có.
- Ca qua ngày.
- Ca nhiều đoạn nếu có.
- Thời gian không được công nhận.
- Thời gian làm việc ngoài ca.
- Thời gian trước ca.
- Thời gian sau ca.

Không mặc định thời gian làm việc bằng check_out trừ check_in.

Không tự trừ thời gian nghỉ nếu thuật toán V1 có điều kiện riêng.

Không tự giới hạn số giờ làm việc bằng thời gian ca nếu V1 có quy tắc khác.

Bảo toàn toàn bộ logic thời gian.

## 18. Late Arrival and Early Departure

Đọc chính xác công thức xử lý đi trễ và về sớm.

Xác định:

- Giờ vào theo ca.
- Giờ ra theo ca.
- Giờ vào thực tế.
- Giờ ra thực tế.
- Dung sai.
- Thời gian miễn trừ.
- Điều kiện đi trễ.
- Điều kiện về sớm.
- Ngưỡng xử lý.
- Quy tắc làm tròn.
- Ảnh hưởng đến số công.
- Ảnh hưởng đến số phút.
- Các trường hợp ngoại lệ.

Đặc biệt kiểm thử giá trị:

- Đúng giờ.
- Trước ngưỡng một giây.
- Đúng ngưỡng.
- Sau ngưỡng một giây.
- Trước ngưỡng một phút.
- Sau ngưỡng một phút.

Không tự quy đổi số phút đi trễ thành số công bị trừ nếu V1 không có quy tắc đó.

Không đưa quy định phạt tiền vào thuật toán tính công.

## 19. Missing Attendance Handling

Kiểm tra các trường hợp:

- Thiếu lượt vào.
- Thiếu lượt ra.
- Không có lượt công.
- Chỉ có một lượt công.
- Nhiều lượt trùng.
- Lượt công ngoài khung.
- Ca qua ngày thiếu lượt ra.
- Có nghỉ phép nhưng thiếu lượt công.
- Có trực nhưng thiếu lượt công.
- Có tăng ca nhưng không có raw logs.
- Có dữ liệu điều chỉnh công.

Xác định chính xác V1:

- Trả NULL.
- Trả 0.
- Trả trạng thái đặc biệt.
- Sử dụng fallback.
- Sử dụng dữ liệu điều chỉnh.
- Hoặc xử lý theo phương thức tính công.

Không tự suy đoán giờ vào hoặc giờ ra.

Không tự biến mọi trường hợp thiếu công thành nghỉ không lương.

## 20. Shift and Roster Calculation

Tái sử dụng quy tắc Phase 11 và Phase 14.

Kiểm tra:

- Ca hành chính.
- Ca sáng.
- Ca chiều.
- Ca đêm.
- Ca qua ngày.
- Ngày nghỉ theo lịch.
- Lịch theo tuần.
- Lịch nhiều tuần.
- Ngày hiệu lực của OrgRoster.
- Thay đổi lịch giữa kỳ.
- Thay đổi đơn vị giữa kỳ.
- Lịch cá nhân nếu có.
- Lịch đơn vị cha nếu có.
- Nhiều ca trong ngày nếu hỗ trợ.

Không mặc định một ngày chỉ có một Shift.

Không mặc định một ngày làm việc bằng tám giờ.

Không mặc định một tháng có 26 công chuẩn.

Bảo toàn công thức xác định công chuẩn theo V1.

## 21. Precision and Rounding

Đây là yêu cầu quan trọng.

Xác minh:

- Các field DECIMAL.
- Số chữ số thập phân.
- PHP numeric types.
- Legacy C# numeric types nếu có reference.
- Integer division.
- Float conversion.
- Decimal conversion.
- Rounding mode.
- Rounding stage.
- Minute-to-hour conversion.
- Hour-to-workday conversion.

Phải xác định làm tròn ở bước nào trong thuật toán.

Không tự chuyển việc làm tròn từng ngày sang làm tròn cuối tháng.

Không tự chuyển việc làm tròn từng thành phần sang làm tròn tổng.

Không tự thêm round(..., 2) nếu V1 không sử dụng.

Không tự thay đổi cách lưu số công thập phân.

So sánh numeric results theo precision và scale thực tế.

Không dùng tolerance lớn để che giấu sai lệch nghiệp vụ.

## 22. Date and Time Compatibility

Tái sử dụng quy chuẩn Phase 14.

Kiểm tra:

- Asia/Ho_Chi_Minh hoặc timezone thực tế.
- SQL Server timestamp semantics.
- MySQL DATE.
- MySQL TIME.
- MySQL DATETIME.
- CakePHP DateTime.
- PHP DateTimeImmutable.
- Legacy date/time objects.
- Giây.
- Phút.
- Giờ.
- Ngày.

Đặc biệt kiểm tra việc chuyển đổi từ các kiểu dữ liệu C# cũ sang PHP nếu vẫn có lớp tương thích.

Không tự chuyển local time thành UTC.

Không tự cộng hoặc trừ timezone.

Không mất phần giây.

Không coi 00:00:00 là giá trị rỗng.

Không dùng empty() gây mất giá trị 0 hợp lệ.

## 23. Phase 15.5 — Leave Calculation

Đọc toàn bộ quy tắc tính công nghỉ phép trong HRM V1.

Xác minh:

- LeaveTypes.
- LeaveDays.
- Nghỉ hưởng lương.
- Nghỉ không hưởng lương.
- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Nghỉ nhiều ngày.
- Nghỉ vào ngày lễ.
- Nghỉ vào ngày nghỉ theo lịch.
- Nghỉ trùng thời gian chấm công.
- Nhiều LeaveDays cùng ngày.
- LeaveDays qua ngày nếu được hỗ trợ.

Xác định:

- Công nghỉ.
- Công hưởng lương.
- Công không lương.
- Thời gian nghỉ được công nhận.
- Ký hiệu công.
- Các trạng thái liên quan.

Không tự tính hoặc cập nhật số dư phép.

Không tự trừ phép năm.

Không tạo LeaveDay mới khi tính công.

Không sửa dữ liệu LeaveDays.

Bảo toàn đầy đủ các phép tính V1.

## 24. Overtime Calculation

Đọc thuật toán tăng ca của HRM V1.

Đặc biệt xác minh:

- OvertimeTypeID1234.
- Field MySQL tương ứng.
- ShiftID.
- Overtime registration.
- Approved overtime nếu có.
- Actual attendance.
- Recognized overtime.
- Thời gian nghỉ.
- Thời gian làm việc ngoài ca.

Kiểm tra:

- Tăng ca trước ca.
- Tăng ca sau ca.
- Tăng ca trong ngày nghỉ.
- Tăng ca ngày lễ.
- Tăng ca ban đêm.
- Tăng ca qua ngày.
- Nhiều khoảng tăng ca.
- Tăng ca giao nhau.
- Tăng ca trùng trực.
- Tăng ca có hoặc không có raw logs.

Bảo toàn:

- Enum mapping.
- Calculation order.
- Unit.
- Rounding.
- Output fields.
- Giới hạn thời gian nếu có.
- Hệ số nếu thuật toán V1 sử dụng.

Không tự áp dụng hệ số tiền lương tăng ca mới.

Không tự tính số tiền tăng ca.

Không tự tạo Overtime từ dữ liệu máy công.

## 25. Duty and Post-duty Calculation

Sử dụng kết quả phân tích Phase 13.

Xác minh toàn bộ nghiệp vụ:

- Trực.
- Ra trực.
- Nghỉ sau trực.
- Trực qua ngày.
- Trực ngày nghỉ.
- Trực ngày lễ.
- Công trực.
- Công ra trực.
- Hệ số trực nếu có.
- Dữ liệu trực trùng tăng ca.
- Dữ liệu trực trùng nghỉ phép.

Không mặc định trực là tăng ca.

Không mặc định ra trực là nghỉ phép.

Không cộng trùng thời gian.

Không tự xây dựng quy tắc phụ cấp trực.

Bảo toàn chính xác các field được thuật toán V1 sử dụng.

## 26. Holidays and Non-working Day Calculation

Đọc cách V1 xử lý:

- Ngày lễ.
- Ngày nghỉ theo lịch.
- Nghỉ bù.
- Ngày làm việc đặc biệt.
- Làm việc vào ngày nghỉ.
- Làm việc vào ngày lễ.
- Ca qua ngày lễ.
- Ngày lễ giao với nghỉ phép.
- Ngày lễ giao với tăng ca.

Không mặc định thứ Bảy hoặc Chủ nhật luôn là ngày nghỉ.

Không tự khởi tạo danh mục ngày lễ.

Không tự áp dụng công thức hoặc hệ số theo pháp luật ngoài nghiệp vụ đã xác minh.

## 27. Business Precedence Matrix

Lập ma trận thứ tự xử lý khi nhiều nguồn dữ liệu cùng xuất hiện.

Các tình huống khảo sát:

- AttendanceLogs + LeaveDays.
- AttendanceLogs + Overtimes.
- LeaveDays + Overtimes.
- LeaveDays + Duty.
- Duty + Overtimes.
- Duty + Post-duty.
- Holiday + Roster.
- Holiday + LeaveDays.
- Holiday + Overtimes.
- Overnight Shift + Next-day Shift.
- Manual adjustment + Calculated Result.

Đối với từng trường hợp:

- Conditions.
- Priority.
- Included values.
- Excluded values.
- Calculation method.
- Output field.
- V1 source reference.
- Expected result.
- Test case.

Không tự quyết định quy tắc ưu tiên.

Nếu chưa xác minh được, ghi NEEDS_BUSINESS_CONFIRMATION.

Không giải quyết sai lệch bằng cách cộng hoặc trừ công theo suy đoán.

## 28. Phase 15.6 — Attendance Result Persistence

Đọc đầy đủ cơ chế lưu kết quả tính công trong HRM V1.

Xác định:

- Bảng đích.
- Primary key.
- Business key.
- Create behavior.
- Update behavior.
- Delete behavior.
- Soft-delete behavior.
- Bulk insert.
- Bulk update.
- Transaction boundary.
- Audit fields.
- Calculation timestamp.
- Manual fields.
- Related tables.
- Return value.

Kiểm tra V1 sử dụng:

- Insert.
- Update.
- Upsert.
- Delete và insert lại.
- SaveMany.
- SQL batch.
- Hoặc mô hình khác.

Không tự thay đổi cơ chế persistence nếu chưa chứng minh tính tương đương.

Nếu V1 sử dụng delete và insert lại, đánh giá kỹ:

- Mất ID.
- Mất liên kết.
- Mất manual adjustment.
- Mất audit.
- Dữ liệu ghi dở.
- Ảnh hưởng Payroll.
- Phạm vi xóa.

Không sao chép thao tác xóa thiếu điều kiện hoặc có nguy cơ ảnh hưởng dữ liệu ngoài phạm vi.

## 29. Attendance Business Key

Xác định khóa nghiệp vụ của kết quả công.

Khảo sát:

- Employee ID.
- Work date.
- Shift ID.
- Attendance type.
- Organization.
- Các fields khác.

Không mặc định employee_id + work_date luôn là khóa duy nhất.

Kiểm tra trường hợp:

- Nhiều ca trong cùng ngày.
- Nhân viên thay đổi ca.
- Có bản ghi lịch sử.
- Có bản ghi đã xóa.
- Có dữ liệu điều chỉnh thủ công.

Lập quy tắc tìm bản ghi cần cập nhật khi tính công lại.

Không tự thêm unique constraint vào database.

Nếu schema hiện tại không đủ bảo vệ concurrent writes, lập đề xuất riêng và không kích hoạt ghi runtime trước khi xử lý an toàn.

## 30. Recalculation and Idempotency

Đây là nội dung bắt buộc.

Kiểm thử:

- Tính công lần đầu.
- Tính công lại với cùng input.
- Tính công lại sau khi thêm raw logs.
- Tính công lại sau khi thay đổi dữ liệu nghỉ phép.
- Tính công lại sau khi thay đổi tăng ca.
- Tính công một ngày.
- Tính công nhiều ngày.
- Tính công một nhân viên.
- Tính công một đơn vị.
- Tính công các phạm vi giao nhau.

Đảm bảo:

- Không tạo dữ liệu trùng ngoài semantics V1.
- Không làm mất dữ liệu ngoài phạm vi.
- Không tự xóa kết quả kỳ khác.
- Không làm mất manual adjustments nếu nghiệp vụ yêu cầu bảo toàn.
- Không tạo thêm WorkHistories.
- Không chỉnh sửa AttendanceLogs.
- Không tự tính công lại khi chỉ mở màn hình hoặc tìm kiếm.

Nếu cùng dữ liệu đầu vào và cấu hình, kết quả nghiệp vụ phải có tính tái lập, ngoại trừ metadata được phép thay đổi theo V1.

## 31. Manual Attendance Adjustment

Xác minh HRM V1 có nghiệp vụ:

- Điều chỉnh công thủ công.
- Điều chỉnh giờ vào.
- Điều chỉnh giờ ra.
- Điều chỉnh số công.
- Bổ sung lượt công.
- Xác nhận công.
- Khóa công.
- Chốt kỳ công.

Nếu tồn tại:

- Xác định đúng bảng.
- Xác định đúng fields.
- Xác định quyền.
- Xác định audit.
- Xác định cách CalculateAttendance xử lý các điều chỉnh.

Không ghi đè manual fields một cách vô điều kiện.

Không tự tạo workflow điều chỉnh công mới.

Không sửa raw attendance logs để mô phỏng công đã điều chỉnh.

Nếu chức năng này chưa nằm trong phạm vi migration đã thống nhất, ghi nhận dependency hoặc đề xuất riêng.

## 32. Attendance Historical Safety

Phân tích tác động của việc tính công quá khứ khi:

- Nhân viên thay đổi đơn vị.
- WorkHistory thay đổi.
- Shift được chỉnh sửa.
- Roster được chỉnh sửa.
- OrgRoster được chỉnh sửa.
- Attendance Grade được chỉnh sửa.
- LeaveType được chỉnh sửa.
- Dữ liệu nghỉ phép bổ sung.
- Tăng ca bổ sung.
- Raw logs đến muộn.

Xác định V1 có sử dụng cấu hình theo thời điểm hay chỉ sử dụng cấu hình hiện tại.

Không tự tạo versioning hoặc snapshot tables.

Nếu có nguy cơ tính lại kỳ quá khứ cho kết quả khác do thay đổi cấu hình, phải ghi nhận rõ trong tài liệu và acceptance report.

Không tự chạy tính công lại toàn bộ lịch sử.

## 33. Payroll Dependency Safety

Xác minh kết quả attendances có thể được module Payroll sử dụng.

Kiểm tra:

- Kết quả công đã chốt nếu có.
- Dữ liệu kỳ lương nếu có.
- Payroll references.
- Manual adjustments.
- Attendance period.
- Employee ID.
- Organization context.
- Payroll output fields.

Không tự cập nhật bảng lương.

Không tự tính tiền lương.

Không tự tính thuế.

Không tự tính bảo hiểm.

Không tự tính phụ cấp.

Không tự phát triển quy trình khóa kỳ công nếu chưa được yêu cầu.

Nếu V1 chưa có cơ chế bảo vệ dữ liệu công đã dùng tính lương, ghi nhận là rủi ro cần xử lý trước khi Payroll đi vào production.

## 34. Phase 15.7 — Attendance Calculation Command

Đọc Command tính công HRM V1.

Xác minh chính xác:

- Command class.
- Command name.
- Arguments.
- Options.
- Employee scope.
- Organization scope.
- Date range.
- Validation.
- Exit code.
- Console output.
- Error handling.
- Logging.
- Service integration.
- Transaction.
- Locking.

Chuyển đổi Command tương thích CakePHP 5.

Command và Controller phải sử dụng cùng calculation engine.

Không viết thuật toán riêng cho CLI.

Không viết thuật toán riêng cho Web.

Không tạo hai kết quả công khác nhau tùy entry point.

Bảo toàn CLI fallback đã có của HRM V1 nếu phù hợp.

## 35. Command Safety

Command phải validate đầy đủ input trước khi ghi dữ liệu.

Kiểm tra:

- Invalid date.
- Date range đảo ngược.
- Missing scope.
- Invalid employee.
- Invalid organization.
- Missing datasource.
- Runtime database.
- Test database.
- Duplicate execution.

Không mặc định thiếu arguments nghĩa là tính công toàn bộ nhân viên.

Không tự chạy Command thật trên database hrm.

Không tự tạo Scheduler tính công.

Không tự kích hoạt Windows Task Scheduler.

Không tự kích hoạt Cron.

Nếu bổ sung dry-run:

- Không insert.
- Không update.
- Không delete.
- Không cập nhật audit.
- Không cập nhật calculation status.
- Không tạo side effects.

Kiểm thử dry-run thật sự read-only bằng test và kiểm tra database state.

## 36. Phase 15.8 — Attendances Module

Chuyển đổi màn hình Attendances theo nghiệp vụ HRM V1.

Tạo hoặc hoàn thiện các thành phần thực tế:

- AttendancesController.
- AttendancesTable.
- Attendance Entity.
- AttendancesTablePolicy.
- CalculateAttendanceService.
- Các legacy dependencies.
- Templates.
- JavaScript.
- Menu.
- Permissions.
- Tests.

Không tự tạo CRUD Add/Edit/Delete cho kết quả công nếu V1 không hỗ trợ.

Kết quả công là dữ liệu nghiệp vụ được sinh ra bởi calculation engine.

Các thao tác trên kết quả công phải tuân thủ quyền và nghiệp vụ thực tế.

## 37. Attendances List Screen

Thiết kế màn hình độc lập.

Sử dụng Design System HRM V2.

Tham khảo:

- Ethnics.
- Employees.
- LeaveDays.
- Overtimes.
- Workday Analysis.

Yêu cầu:

- Page Header.
- Breadcrumb.
- Toolbar.
- Search Panel.
- jqxGrid.
- Filter ngang.
- Cột Thao tác ở đầu Grid nếu có.
- Pinned columns nếu phù hợp.
- Loading state.
- Empty state.
- Error state.
- Pagination.
- Horizontal scroll.
- Permission-based actions.

Bảo toàn các màn hình hiện có của V1:

- Bảng công chi tiết theo ngày nếu có.
- Bảng công tổng hợp theo kỳ nếu có.
- Bảng công dạng matrix nhân viên x ngày nếu có.
- Chi tiết công nếu có.
- Báo cáo hoặc Excel nếu có.

Không tự thay thế bảng công dạng matrix bằng danh sách phẳng nếu nghiệp vụ V1 cần matrix.

Không gộp các màn hình nghiệp vụ độc lập vào một màn hình nếu không phù hợp.

## 38. Attendance Filters

Xác minh filters thực tế của V1.

Khảo sát:

- Từ ngày.
- Đến ngày.
- Tháng.
- Năm.
- Kỳ công.
- Nhân viên.
- Mã nhân viên.
- Họ tên.
- Đơn vị tổ chức.
- Attendance Grade.
- Roster.
- Shift.
- Trạng thái công.

Tái sử dụng:

- FormSearch.
- JqxCommon.initDate.
- OrgStructureTree.
- Employee Lookup.
- OptionService.
- Common controls.

Áp dụng OrgStructureTree đã sửa tại Phase 11.9.

Bảo toàn:

- Check All.
- Uncheck All.
- Cascading checkbox.
- Descendant filtering.
- Multiple Selection.
- Single Selection khi phù hợp.

Không bố trí filter thành một cột dọc trên desktop.

Không hiển thị -1, null hoặc undefined trong controls.

Validate filters phía server.

## 39. Attendance Grid

Các cột phải đối chiếu HRM V1.

Khảo sát:

- Mã nhân viên.
- Họ tên.
- Đơn vị.
- Ngày công.
- Ca làm việc.
- Giờ vào.
- Giờ ra.
- Công chuẩn.
- Công thực tế.
- Công nghỉ phép.
- Công không lương.
- Công ngày lễ.
- Đi trễ.
- Về sớm.
- Giờ tăng ca.
- Công trực.
- Công ra trực.
- Các chỉ số khác.

Không tự tạo các chỉ số chưa có trong output contract.

Nếu V1 sử dụng bảng công dạng matrix:

- Bảo toàn cột theo ngày.
- Bảo toàn ký hiệu công.
- Bảo toàn tổng hợp.
- Hiển thị ngày và thứ rõ ràng.
- Cố định cột thông tin nhân viên nếu phù hợp.
- Hỗ trợ horizontal scroll.

Không làm mất thông tin nghiệp vụ chỉ để giảm số cột.

Format giá trị ở presentation layer.

Không làm tròn dữ liệu nghiệp vụ khi format UI.

## 40. Calculate Attendance Action

Hoàn thiện nút Tính công theo nghiệp vụ V1.

Xác minh:

- Action name.
- URL.
- HTTP method.
- Parameters.
- Required permission.
- Calculation scope.
- Date range.
- Result response.
- Error response.

Thao tác ghi dữ liệu phải sử dụng HTTP method phù hợp.

Không cho phép tính công bằng GET.

Nếu sử dụng Popup xác nhận, hiển thị:

- Khoảng ngày.
- Phạm vi nhân viên.
- Phạm vi đơn vị.
- Số lượng nhân viên dự kiến nếu xác định được chính xác.
- Cảnh báo tính công lại.

Không tự mở rộng phạm vi từ một nhân viên sang toàn bộ đơn vị.

Không tự chọn toàn bộ nhân viên mặc định.

Không ghi dữ liệu khi người dùng chỉ mở Popup.

## 41. Calculation UI State

Yêu cầu frontend:

- Disable nút khi đang gửi request.
- Loading state.
- Chặn double submit.
- Không gửi lại cùng request do click liên tục.
- Hiển thị phạm vi đang thực hiện.
- Hiển thị thông báo lỗi rõ ràng.
- Refresh Grid khi hoàn thành theo nghiệp vụ.
- Không hiển thị success khi request chưa hoàn thành.
- Không hiển thị 100% tiến độ giả lập.

Nếu V1 có progress reporting thực tế, bảo toàn cơ chế đó.

Nếu không có progress reporting, sử dụng loading state trung thực.

Không tự phát triển Queue Framework, WebSocket hoặc background job infrastructure.

Nếu tác vụ vượt timeout, ưu tiên đánh giá CLI fallback và lập đề xuất riêng.

## 42. Export Excel and Reports

Kiểm tra HRM V1 có chức năng xuất Excel bảng công hay không.

Nếu có:

- Bảo toàn các cột.
- Bảo toàn thứ tự ngày.
- Bảo toàn ký hiệu công.
- Bảo toàn các chỉ số tổng hợp.
- Bảo toàn format.
- Bảo toàn phạm vi filter.
- Kiểm tra quyền export.
- Sử dụng thư viện hiện tại.

Không tự xây dựng báo cáo mới ngoài phạm vi migration.

Không sử dụng dữ liệu đã phân trang trên frontend làm toàn bộ dữ liệu export.

Không tự tính lại công khi xuất Excel nếu nghiệp vụ chỉ đọc kết quả đã lưu.

Nếu không có chức năng tương ứng trong V1, ghi FUTURE_MODULE hoặc ENHANCEMENT_PROPOSAL.

## 43. Permissions and Authorization

Đối chiếu permission codes thực tế.

Khảo sát quyền:

- Xem bảng công.
- Xem chi tiết.
- Tính công.
- Tính công lại.
- Điều chỉnh công nếu có.
- Export nếu có.
- Chốt công nếu có.

Phân biệt permission xem và permission ghi kết quả công.

Không cho phép người dùng chỉ có quyền xem thực hiện calculation API.

Kiểm tra:

- UI.
- Controller.
- Policy.
- API.
- Data scope.
- Employee scope.
- Organization scope.

Không tự tạo permission codes trùng.

Không đổi permission IDs hiện có.

Không tự cấp quyền cho User hoặc Role.

Nếu thiếu quyền, chuẩn bị SQL patch idempotent.

Không tự thực thi SQL patch.

## 44. Phase 15.9 — Transaction Design

Phân tích transaction thực tế của V1.

Xác định đơn vị atomic:

- Theo nhân viên.
- Theo ngày.
- Theo nhóm nhân viên.
- Theo batch.
- Theo toàn bộ kỳ.
- Theo mô hình khác.

Không mặc định một transaction lớn là phương án tốt nhất.

Đánh giá:

- Lock duration.
- Số lượng bản ghi.
- Memory.
- Rollback cost.
- Deadlock.
- Timeout.
- Partial failure.
- Concurrent calculation.

Sử dụng manual transaction theo coding conventions HRM V2 nếu phù hợp.

Đảm bảo:

- Không commit dữ liệu không hợp lệ.
- Rollback khi lỗi trong phạm vi atomic đã xác định.
- Không báo toàn bộ thành công khi một phần bị lỗi.
- Không để dữ liệu mất hoặc ghi dở.
- Không tự ghi ngoài phạm vi tính công.

Nếu chia batch, phải báo cáo chính xác batch thành công và batch thất bại.

Không tuyên bố toàn bộ kỳ đã rollback nếu các batch trước đó đã commit.

## 45. Concurrency and Locking

HRM V1 và HRM V2 sử dụng chung database hrm.

Do đó phải đánh giá:

- Hai request tính công cùng phạm vi.
- Hai request tính công giao nhau.
- Controller và CLI chạy đồng thời.
- HRM V1 và HRM V2 ghi đồng thời.
- Đồng bộ AttendanceLogs trong lúc tính công.
- Cấu hình ca thay đổi trong lúc tính công.
- Deadlock.
- Retry.
- Stale results.

Không tự kích hoạt HRM V2 calculation trên runtime khi chưa có kế hoạch kiểm soát concurrent writes.

Không coi việc disable nút frontend là đủ để chống concurrent requests.

Nếu đề xuất application lock hoặc database lock:

- Xác định scope của lock.
- Kiểm tra nhiều PHP processes.
- Kiểm tra nhiều máy chủ.
- Kiểm tra lock release.
- Kiểm tra failure cleanup.
- Kiểm tra timeout.
- Kiểm tra overlapping scopes.

Không giả định file lock cục bộ có hiệu lực trên nhiều máy chủ.

Không tự thay đổi schema để tạo bảng lock.

Nếu cơ chế hiện tại không đủ an toàn, ghi BLOCKED cho việc kích hoạt production và lập phương án cần phê duyệt.

## 46. Input Consistency

Xác định tính nhất quán của dữ liệu đầu vào trong một lần tính công.

Kiểm tra:

- AttendanceLogs được đồng bộ trong lúc tính công.
- LeaveDays bị chỉnh sửa trong lúc tính công.
- Overtimes bị chỉnh sửa.
- WorkHistory bị chỉnh sửa.
- Shift hoặc Roster bị chỉnh sửa.
- Attendance Grade bị chỉnh sửa.

Bảo toàn semantics V1 nếu có.

Nếu cần snapshot input trong memory hoặc transaction isolation, phải đánh giá ảnh hưởng và chứng minh kết quả tương đương.

Không tự tạo bảng snapshot.

Không khóa toàn bộ database.

Không tự dừng Scheduler V1.

## 47. Performance Analysis

Đánh giá hiệu năng theo workload thực tế.

Các mức test đề xuất:

- 1 nhân viên x 1 ngày.
- 10 nhân viên x 7 ngày.
- 100 nhân viên x 31 ngày.
- 500 nhân viên x 31 ngày.
- Số lượng nhân viên thực tế nếu có môi trường test phù hợp.

Đo:

- Employee count.
- Day count.
- Work item count.
- SQL query count.
- Data-loading time.
- Calculation time.
- Persistence time.
- Total execution time.
- Peak memory.
- Database lock time nếu đo được.
- Records inserted.
- Records updated.
- Records skipped.
- Records failed.

Không tạo kết quả benchmark giả.

Không chạy benchmark ghi dữ liệu trên database hrm.

## 48. Performance Optimization

Review:

- N+1 queries.
- Query trong vòng lặp nhân viên.
- Query trong vòng lặp ngày.
- Lặp lại lookup WorkHistory.
- Lặp lại Shift lookup.
- Lặp lại Roster lookup.
- Lặp lại Attendance Grade lookup.
- Lặp lại raw log retrieval.
- Lặp lại LeaveDays retrieval.
- Lặp lại Overtimes retrieval.
- ORM hydration.
- Large IN clauses.
- Excessive save operations.
- Duplicate processing.

Có thể tối ưu:

- Batch loading.
- In-memory maps.
- Request-scoped cache.
- Configuration reuse.
- Chunk processing.
- Select required columns.
- Bulk persistence nếu phù hợp.
- Efficient query windows.

Mỗi tối ưu phải có regression test trước và sau.

Không thay đổi business conditions hoặc kết quả tính công để cải thiện tốc độ.

Không tự chuyển toàn bộ thuật toán sang SQL.

Không tự viết lại engine.

Không nâng cấp dependencies.

## 49. Error Handling and Calculation Report

Xác định cách V1 báo cáo kết quả tính công.

Đề xuất output phù hợp với JSON Response Contract hiện tại.

Nếu có thể xác định chính xác, báo cáo:

- Requested employees.
- Processed employees.
- Requested date range.
- Processed work items.
- Inserted records.
- Updated records.
- Skipped records.
- Failed records.
- Execution time.
- Error summary.

Không báo số lượng giả.

Không expose thông tin nhạy cảm.

Không trả stack trace cho người dùng cuối.

Phân biệt:

- Không có nhân viên.
- Không có dữ liệu công.
- Không có cấu hình ca.
- Không có phương thức tính công.
- Lỗi nghiệp vụ.
- Lỗi quyền.
- Lỗi database.
- Lỗi concurrency.
- Partial failure.

Không silently chuyển exception thành kết quả công 0.

## 50. Phase 15.10 — Golden Dataset and Parity Testing

Tái sử dụng Golden Dataset của Phase 14.

Bổ sung test cases tính công chính thức.

Baseline phải lấy từ:

- Kết quả chạy HRM V1 trên môi trường test an toàn.
- Fixtures đầu ra đã xác minh.
- Characterization tests có source reference.
- Các expected results đã được người dùng xác nhận.

Không tự lấy output HRM V2 làm expected result rồi dùng nó để chứng minh parity.

Hai phiên bản phải sử dụng cùng input snapshot và cấu hình.

Nếu không thể chạy V1 an toàn, ghi NOT_TESTED hoặc BLOCKED cho actual execution parity.

Không tuyên bố full parity nếu chỉ có characterization tests.

## 51. Attendance Calculation Test Cases

Nhóm A — Employee Lifecycle:

- Nhân viên mới.
- Nhân viên nghỉ việc.
- Nhân viên chuyển đơn vị.
- Nhân viên thay đổi WorkHistory.
- Nhân viên thay đổi Attendance Grade.
- Nhân viên chưa có mã công.

Nhóm B — Shift and Roster:

- Ca thông thường.
- Ca qua ngày.
- Ca qua tháng.
- Ca qua năm.
- Ngày nghỉ.
- Lịch nhiều tuần.
- Thay đổi ca giữa kỳ.
- Lịch đơn vị.
- Lịch cá nhân nếu có.
- Kế thừa lịch nếu có.

Nhóm C — Attendance Logs:

- Đủ lượt vào và ra.
- Thiếu lượt vào.
- Thiếu lượt ra.
- Không có lượt.
- Nhiều lượt.
- Lượt trùng.
- Lượt ngoài khung.
- Lượt đúng boundary.
- Dữ liệu đến muộn.

Nhóm D — Core Calculation:

- Đúng giờ.
- Đi trễ.
- Về sớm.
- Đi trễ và về sớm.
- Dung sai.
- Thời gian nghỉ giữa ca.
- Thời gian làm việc tối thiểu.
- Công chuẩn.
- Công thập phân.
- Rounding.
- Precision.

Nhóm E — Leave:

- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Nghỉ hưởng lương.
- Nghỉ không lương.
- Nghỉ nhiều ngày.
- Nghỉ giao với ngày lễ.
- Nghỉ giao với lượt công.

Nhóm F — Overtime:

- Tăng ca trước ca.
- Tăng ca sau ca.
- Tăng ca qua ngày.
- Tăng ca ngày nghỉ.
- Tăng ca ngày lễ.
- Tăng ca ban đêm.
- Tăng ca thiếu raw logs.
- Nhiều bản ghi tăng ca.

Nhóm G — Duty:

- Trực trong ngày.
- Trực qua ngày.
- Ra trực.
- Trực trùng tăng ca.
- Trực trùng nghỉ phép.

Nhóm H — Boundary:

- 00:00:00.
- 23:59:59.
- Đúng ngưỡng.
- Trước ngưỡng.
- Sau ngưỡng.
- Cuối tháng.
- Cuối năm.
- NULL.
- 0.
- -1 nếu có.
- Decimal precision.

Chỉ thực hiện các trường hợp thuộc nghiệp vụ thực tế.

Mỗi expected result phải có căn cứ.

## 52. Persistence Tests

Kiểm thử:

- Insert kết quả mới.
- Update kết quả đã tồn tại.
- Recalculate.
- Same-input repeat.
- Duplicate handling.
- Rollback.
- Database exception.
- Partial batch failure.
- Manual adjustment preservation.
- Audit fields.
- Historical fields.
- Scope isolation.
- Records ngoài kỳ không bị thay đổi.
- Records của nhân viên khác không bị thay đổi.

Kiểm tra database state trước và sau test.

Không chỉ kiểm tra response success.

Chỉ chạy trên datasource test độc lập đã xác minh.

## 53. Concurrency Tests

Kiểm thử nếu môi trường hỗ trợ:

- Hai request cùng nhân viên và ngày.
- Hai request giao khoảng ngày.
- Một request toàn đơn vị và một request theo nhân viên.
- Controller và CLI cùng scope.
- Lock timeout.
- Deadlock.
- Lock cleanup.
- Retry sau lỗi.
- Duplicate calculation.

Không đánh dấu PASS nếu chỉ mock mà chưa kiểm tra hành vi concurrent writes thực tế.

Phân biệt unit test và database integration test.

Không chạy các test concurrency trên database hrm.

## 54. V1 vs V2 Comparison Report

Đối soát từng kết quả theo business key thực tế.

So sánh:

- Employee ID.
- Work date.
- Shift ID nếu có.
- WorkHistory context.
- Organization.
- Attendance Grade.
- Roster.
- Raw log selection.
- Check-in.
- Check-out.
- Working time.
- Standard workday.
- Actual workday.
- Paid leave.
- Unpaid leave.
- Overtime.
- Duty.
- Post-duty.
- Late minutes.
- Early minutes.
- Các fields attendances thực tế.

Phải so sánh:

- Output trước persistence.
- Output sau persistence.
- Dữ liệu tổng hợp nếu có.

Không chỉ so sánh tổng số công tháng.

Không coi tổng tháng bằng nhau là đủ nếu công từng ngày khác nhau.

Phân loại difference:

- MIGRATION_BUG.
- LEGACY_BEHAVIOR.
- CONFIGURATION_DIFFERENCE.
- DATA_DIFFERENCE.
- PRECISION_DIFFERENCE.
- PRESENTATION_ONLY.
- NEEDS_BUSINESS_CONFIRMATION.
- NOT_TESTED.

Mọi khác biệt ảnh hưởng nghiệp vụ phải được xử lý hoặc được người dùng phê duyệt.

## 55. Full Regression Testing

Chạy toàn bộ PHPUnit ngoại tuyến.

Kiểm tra hồi quy:

- System Core.
- Master Data.
- Employees.
- WorkHistories.
- OrgStructures.
- Contracts.
- Currencies.
- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty Management.
- AttendanceLogs.
- Workday Analysis.
- CalculateAttendance.
- Attendance Commands.
- Attendances.
- OptionService.
- Common controls.

Kiểm tra test bootstrap trước khi chạy.

Không để test fallback sang database hrm.

Không sử dụng dữ liệu nhân viên thật trong fixtures.

Ghi rõ:

- PASS.
- FAIL.
- BLOCKED.
- NOT_TESTED.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Không đánh dấu PASS cho test chưa chạy.

## 56. Browser Testing

Kiểm tra:

- Mở trang Attendances.
- Permission-based menu.
- Filter ngang.
- Date controls.
- Employee Lookup.
- OrgStructureTree.
- Grid.
- Pagination.
- Horizontal scroll.
- Matrix view nếu có.
- Date and time format.
- Decimal formatting.
- Detail view nếu có.
- Popup tính công.
- Scope selection.
- Confirmation.
- Loading.
- Double submit protection.
- Error response.
- Partial failure response.
- Refresh Grid.
- Export nếu có.
- Browser console.

Sử dụng mock API hoặc test database độc lập khi cần kiểm thử action ghi dữ liệu.

Không chạy tính công thật trên database hrm.

## 57. Checkpoint Implementation

### Checkpoint 15.1 — Architecture Analysis

- Review Phase 14.
- Full call graph.
- Database mapping.
- Output mapping.
- Method parity.
- Xác định các legacy dependencies.
- Xác định calculation scope.
- Xác định persistence boundaries.

Chỉ thực hiện analysis và documentation tại checkpoint này.

### Checkpoint 15.2 — Legacy Algorithm Migration

- Chuyển đổi CalculateAttendanceService.
- Chuyển đổi legacy dependencies còn thiếu.
- Framework compatibility.
- Constants.
- Enums.
- Method parity tests.

Không đổi công thức.

### Checkpoint 15.3 — Data Preparation

- Employee context.
- WorkHistory.
- Attendance Grade.
- Roster.
- Shift.
- AttendanceLogs.
- Business data integration.
- Reuse Phase 14.

### Checkpoint 15.4 — Core Calculation

- Working time.
- Standard workday.
- Actual workday.
- Late arrival.
- Early departure.
- Missing attendance.
- Rounding.
- Precision.
- Overnight shift.
- Core calculation tests.

### Checkpoint 15.5 — Business Calculation

- Leave calculation.
- Overtime calculation.
- Duty.
- Post-duty.
- Holidays.
- Precedence.
- Conflict tests.

### Checkpoint 15.6 — Persistence

- Business key.
- Result mapping.
- Insert/update semantics.
- Recalculation.
- Idempotency.
- Transaction.
- Manual adjustments.
- Historical safety.
- Persistence tests.

### Checkpoint 15.7 — CLI Command

- Command migration.
- Shared calculation engine.
- Input validation.
- Scope.
- Exit codes.
- Logging.
- Command safety.
- Tests.

### Checkpoint 15.8 — Attendances UI

- List screen.
- Matrix view nếu có.
- Filters.
- Detail view nếu có.
- Calculate Attendance Action.
- Confirmation.
- Permissions.
- Export nếu có.
- Browser tests.

### Checkpoint 15.9 — Performance and Concurrency

- Query review.
- Benchmark.
- Transaction review.
- Batch processing.
- Locking.
- Idempotency review.
- Concurrent execution tests.
- Regression trước và sau tối ưu.

### Checkpoint 15.10 — Final Parity and Acceptance

- Golden Dataset.
- V1/V2 comparison.
- Persistence parity.
- PHPUnit.
- Integration tests.
- Browser tests.
- Performance report.
- Documentation.
- Phase 16 readiness.

Cập nhật tiến độ ngay sau mỗi checkpoint.

Không thực hiện lại checkpoint đã hoàn thành.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

Không tự commit hoặc push.

## 58. Progress Tracking

Cập nhật:

docs/migration/migration-progress.md.

Tạo hoặc cập nhật:

docs/migration/phase-15-checkpoints.md.

Mỗi checkpoint ghi:

- Status.
- Scope.
- Files changed.
- Source references.
- Business rules verified.
- Method parity.
- Tests executed.
- Test results.
- Remaining tasks.
- Blockers.
- Next checkpoint.

Trạng thái:

- NOT_STARTED.
- IN_PROGRESS.
- IMPLEMENTED.
- VERIFIED.
- READY_FOR_MANUAL_ACCEPTANCE.
- BLOCKED.

Chỉ đánh dấu VERIFIED nếu có bằng chứng kiểm thử phù hợp.

Không đánh dấu full business parity chỉ dựa trên số lượng PHPUnit assertions.

## 59. Documentation

Tạo hoặc cập nhật:

- docs/requirements/attendances.md.
- docs/requirements/attendance-calculation.md.
- docs/business/attendance-calculation.md.
- docs/business/attendance-calculation-rules.md.
- docs/business/attendance-rounding-rules.md.
- docs/business/attendance-result-persistence.md.
- docs/business/attendance-recalculation.md.
- docs/business/attendance-concurrency.md.
- docs/business/payroll-source-data.md.
- docs/migration/attendance-calculation-call-graph.md.
- docs/migration/attendance-calculation-method-parity.md.
- docs/migration/attendance-result-field-mapping.md.
- docs/migration/phase-15-checkpoints.md.
- docs/migration/phase-15-attendance-calculation-review.md.
- docs/migration/phase-16-readiness-review.md.
- docs/testing/attendance-calculation-test-cases.md.
- docs/testing/attendance-calculation-parity-report.md.
- docs/testing/attendance-calculation-performance-report.md.
- docs/testing/attendance-calculation-concurrency-report.md.
- docs/setup/attendance-calculation-command.md.

Cập nhật tài liệu migration và testing liên quan.

Không tạo tài liệu trùng lặp.

Mỗi business rule quan trọng phải có source reference.

Không đưa credentials hoặc dữ liệu nhân viên thật vào tài liệu.

## 60. Phase 16 Readiness

Sau khi hoàn thành Phase 15, xác định điều kiện bắt đầu Phase 16 — Full Regression Testing.

Kiểm tra:

- Tất cả modules nhân sự.
- Attendance Configuration.
- Roster Management.
- LeaveDays.
- Overtimes.
- Duty Management.
- AttendanceLogs.
- Attendance Sync.
- Workday Analysis.
- CalculateAttendance.
- Attendances.
- Attendance Commands.
- Attendance Persistence.
- Recalculation.
- Transaction.
- Idempotency.
- Concurrency.
- Permissions.
- Historical safety.
- Business parity.
- Performance.
- Documentation.

Phân biệt implementation complete và acceptance complete.

Không chuyển Phase 16 nếu có blocker chưa xử lý làm sai kết quả công hoặc gây mất dữ liệu.

Nếu các integration tests hoặc V1 parity chưa thể chạy, ghi rõ những điều kiện còn thiếu cho nghiệm thu.

## 61. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 14.
- Không thay đổi database schema.
- Không import lại database.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không tự sửa dữ liệu nhân viên thật.
- Không tự tạo WorkHistory.
- Không tự sửa lịch làm việc.
- Không tự sửa phương thức tính công.
- Không tự sửa raw attendance logs.
- Không tự tạo LeaveDays.
- Không tự tạo Overtimes.
- Không tự tạo Duty records.
- Không tự thay đổi thuật toán V1.
- Không tự thay đổi business enums.
- Không tự thay đổi precision hoặc rounding.
- Không tạo Rule Engine mới.
- Không tự tạo Queue System.
- Không tự tạo Shared Core Plugin.
- Không tự nâng cấp dependencies.
- Không tự chạy Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không chạy tính công thật trên database hrm.
- Không chạy tests ghi dữ liệu trên database hrm.
- Không tự cập nhật bảng lương.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ triển khai phạm vi Phase 15.

Mọi thay đổi nghiệp vụ hoặc schema ngoài phạm vi phải ghi NEEDS_APPROVAL.

## 62. Final Acceptance Report

Báo cáo cuối Phase gồm:

### A. Architecture

1. Kiến trúc tính công HRM V1.
2. Kiến trúc tính công HRM V2.
3. Call graph.
4. Các thành phần tái sử dụng từ Phase 14.
5. Các legacy classes đã chuyển đổi.
6. Method parity mapping.
7. Các method chưa chuyển đổi.

### B. Calculation

8. Employee scope.
9. Employee Lifecycle.
10. WorkHistory context.
11. Roster Resolution.
12. Shift Resolution.
13. Attendance Grade Resolution.
14. Working time.
15. Standard workday.
16. Actual workday.
17. Late arrival.
18. Early departure.
19. Missing attendance.
20. Overnight shift.
21. Leave calculation.
22. Overtime calculation.
23. Duty calculation.
24. Post-duty calculation.
25. Holiday calculation.
26. Precedence rules.
27. Precision và rounding.
28. Output field mapping.

### C. Persistence and Safety

29. Attendance business key.
30. Insert behavior.
31. Update behavior.
32. Recalculation behavior.
33. Manual adjustment preservation.
34. Historical safety.
35. Transaction boundary.
36. Idempotency.
37. Concurrency.
38. Locking.
39. Partial failure.
40. Rollback behavior.

### D. UI and Commands

41. Attendance Calculation Command.
42. Command arguments.
43. Command safety.
44. Attendances screen.
45. Matrix view nếu có.
46. Filters.
47. Calculate Attendance Action.
48. Detail view nếu có.
49. Export nếu có.
50. Permissions.
51. Hướng dẫn sử dụng.

### E. Testing

52. PHPUnit tests.
53. Assertions.
54. Integration tests.
55. Browser tests.
56. Golden Dataset cases.
57. Actual V1 comparison cases.
58. Cases matched.
59. Cases mismatched.
60. Persistence parity.
61. Concurrency tests.
62. Danh sách differences.
63. Các test chưa thực hiện.

### F. Performance

64. Workload.
65. SQL query count.
66. Data-loading time.
67. Calculation time.
68. Persistence time.
69. Total execution time.
70. Peak memory.
71. Records processed.
72. Performance differences V1/V2 nếu đo được.

### G. Final Readiness

73. Danh sách file tạo mới.
74. Danh sách file chỉnh sửa.
75. SQL patch nếu cần.
76. Permissions còn thiếu.
77. Technical backlog.
78. NEEDS_APPROVAL.
79. NEEDS_BUSINESS_CONFIRMATION.
80. Blockers.
81. Hướng dẫn nghiệm thu thủ công.
82. Trạng thái Phase 15.
83. Điều kiện bắt đầu Phase 16.

Không tự tuyên bố full business parity nếu chưa có bằng chứng đối soát thực tế.

Nếu code hoàn thành nhưng chưa nghiệm thu runtime, đánh dấu READY_FOR_MANUAL_ACCEPTANCE.

Nếu đã đủ điều kiện bắt đầu Phase 16, ghi riêng READY_FOR_PHASE_16.

Nếu có blocker ảnh hưởng tính đúng đắn hoặc an toàn dữ liệu, ghi BLOCKED.

Dừng lại sau Phase 15.

Không tự chuyển sang Phase 16 hoặc Phase 17.

# Phase 15.11 — Deep Algorithm Review & Attendance Integrity Audit

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.

Người dùng xác nhận Resume Phase 15 đã hoàn thành.

Tiếp tục Phase 15.11 — Deep Algorithm Review.

Đây là checkpoint rà soát chuyên sâu trước khi chuyển sang Phase 16 — Full Regression Testing.

Không thực hiện lại Phase 15.

Không phát triển thêm module mới.

Không viết lại thuật toán tính công.

Mục tiêu là kiểm chứng tính đúng đắn, tính tương đương nghiệp vụ, chất lượng code và an toàn dữ liệu của toàn bộ phân hệ Attendance.

Nguyên tắc:

- Business Parity First.
- Data Integrity First.
- Evidence-based Review.
- No Unnecessary Refactoring.
- No Production Data Mutation.

## 2. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

HRM V1 là nguồn tham chiếu read-only.

Chỉ được chỉnh sửa HRM V2 khi phát hiện lỗi migration đã được chứng minh.

Không thay đổi database runtime.

## 3. Review Existing Documentation

Đọc:

- AGENTS.md.
- Skill cakephp-crud nếu review liên quan đến Controller hoặc UI.
- docs/requirements/hrm-v2.md.
- docs/requirements/attendance-calculation.md.
- docs/requirements/attendances.md.
- docs/business/workday-analysis.md.
- docs/business/attendance-calculation.md.
- docs/business/attendance-calculation-rules.md.
- docs/business/attendance-rounding-rules.md.
- docs/business/attendance-result-persistence.md.
- docs/business/attendance-recalculation.md.
- docs/business/attendance-concurrency.md.
- docs/business/payroll-source-data.md.
- docs/migration/workday-analysis-method-parity.md.
- docs/migration/attendance-calculation-call-graph.md.
- docs/migration/attendance-calculation-method-parity.md.
- docs/migration/attendance-result-field-mapping.md.
- docs/migration/phase-14-workday-analysis-review.md.
- docs/migration/phase-15-checkpoints.md.
- docs/migration/phase-15-attendance-calculation-review.md.
- docs/migration/phase-16-readiness-review.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/attendance-calculation-test-cases.md.
- docs/testing/attendance-calculation-parity-report.md.
- docs/testing/attendance-calculation-performance-report.md.
- docs/testing/attendance-calculation-concurrency-report.md.

Xác minh tên và đường dẫn tài liệu thực tế.

Ưu tiên sử dụng kết quả đã có.

Không tạo tài liệu trùng lặp.

## 4. Pre-review Checkpoint

Kiểm tra:

- git status.
- git diff --stat.
- git diff.
- Các file mới chưa được Git tracking.
- Phase 15 implementation status.
- Kết quả Resume Phase 15.
- PHPUnit results.
- Browser test results.
- Integration test results.
- V1/V2 parity results.
- Các blocker.
- Các vấn đề NEEDS_APPROVAL.
- Các vấn đề NEEDS_BUSINESS_CONFIRMATION.

Không mặc định Phase 15 đã được nghiệm thu chỉ vì hoàn thành implementation.

Xác định những phần chưa có bằng chứng kiểm thử.

Không ghi đè thay đổi của người dùng.

## 5. Independent Code Review Strategy

Thực hiện review với tư duy độc lập, không mặc định implementation V2 đúng.

Đọc trực tiếp source code V1 và V2.

Không chỉ dựa trên báo cáo do các Phase trước tạo ra.

Với mỗi phát hiện, phải có:

- File path.
- Class.
- Method.
- Line reference nếu có.
- Business condition.
- Current behavior.
- Expected behavior.
- Evidence.
- Severity.
- Proposed action.

Phân loại:

- P0 — Critical.
- P1 — High.
- P2 — Medium.
- P3 — Low.

Đồng thời phân loại nguyên nhân:

- MIGRATION_BUG.
- LEGACY_BEHAVIOR.
- SECURITY_RISK.
- DATA_INTEGRITY_RISK.
- PERFORMANCE_RISK.
- TEST_COVERAGE_GAP.
- PRESENTATION_ONLY.
- NEEDS_BUSINESS_CONFIRMATION.

Không tạo findings giả để làm báo cáo dài hơn.

## 6. Full Legacy Algorithm Audit

Đọc toàn bộ implementation tính công HRM V1 và HRM V2.

Xác minh các class thực tế liên quan:

- CalculateAttendanceService.
- AttendanceCalculationService.
- WorkdayAnalysisService.
- AttendanceLegacyRoster.
- AttendanceLegacyGrade.
- Các Attendance Legacy Classes.
- Các Service hỗ trợ.
- Các Commands.
- AttendancesController.
- Workdays và các bảng liên quan.

Đối chiếu toàn bộ:

- Public methods.
- Private methods.
- Protected methods.
- Static methods.
- Constants.
- Enums.
- Conditional branches.
- Loops.
- Sorting.
- Grouping.
- Default values.
- Fallback rules.
- Calculation order.
- Exception handling.

Kiểm tra method bị bỏ sót hoặc chuyển đổi chưa đầy đủ.

Đặc biệt review các methods đã chuyển đổi từ C# sang PHP trong HRM V1.

Không thay đổi nghiệp vụ chỉ vì thấy code legacy dài hoặc phức tạp.

Cập nhật Method Parity Matrix.

## 7. Conditional Branch Audit

Kiểm tra các điều kiện có nguy cơ sai khi chuyển đổi:

- > và >=.
- < và <=.
- == và ===.
- != và !==.
- AND và OR.
- Thứ tự toán tử.
- Short-circuit evaluation.
- NULL.
- 0.
- -1.
- False.
- Empty string.
- Missing field.

Kiểm tra việc sử dụng:

- empty().
- isset().
- array_key_exists().
- Null coalescing.
- Integer casting.
- Float casting.
- Boolean casting.

Không làm mất giá trị 0 hợp lệ.

Không làm thay đổi các điều kiện nghiệp vụ do khác biệt kiểu dữ liệu PHP.

Đối với mỗi sai lệch, tạo test case tái hiện nếu khả thi.

## 8. Workdays Integration Audit

Codex đã phát hiện trong Phase 15 rằng HRM V1 tính bảng công từ Workdays đã lưu.

Phải xác minh lại phát hiện này trực tiếp từ source.

Kiểm tra:

- Bảng Workdays thực tế.
- Table và Entity tương ứng.
- Nguồn dữ liệu tạo Workdays.
- Quan hệ với Workday Analysis.
- Các fields Workdays được CalculateAttendance sử dụng.
- Cách truy vấn Workdays.
- Cách grouping.
- Cách sorting.
- Employee mapping.
- Work date.
- Shift mapping.
- Attendance Grade mapping.
- Các kết quả trung gian.
- Dữ liệu điều chỉnh nếu có.

Xác định chính xác luồng:

AttendanceLogs → Workday Analysis → Workdays → Attendance Calculation → Attendances.

Chỉ sử dụng sơ đồ trên nếu source xác nhận.

Kiểm tra HRM V2 có:

- Sử dụng đúng Workdays đã lưu.
- Đọc đầy đủ các fields cần thiết.
- Chọn đúng kỳ công.
- Chọn đúng nhân viên.
- Bảo toàn dữ liệu lịch sử.
- Không tự phân tích lại sai thời điểm.
- Không tự ghi đè Workdays khi tính bảng công.
- Không bỏ qua dữ liệu Workdays để tính trực tiếp từ raw logs nếu V1 không làm vậy.

Nếu V1 và V2 có khác biệt pipeline, xác định rõ nguyên nhân và tác động.

Không tự thiết kế pipeline mới.

## 9. Historical Employee Context Audit

Kiểm tra toàn bộ quy tắc liên quan:

- Employees.
- WorkHistories.
- OrgStructures.
- Ngày vào làm.
- Ngày nghỉ việc.
- Đơn vị theo thời điểm.
- Vị trí theo thời điểm.
- Attendance Grade.
- Roster.
- OrgRoster.
- Shift.

Đặc biệt kiểm tra trường hợp nhân viên:

- Luân chuyển phòng ban giữa kỳ.
- Thay đổi phương thức tính công.
- Thay đổi lịch làm việc.
- Nghỉ việc giữa tháng.
- Chưa có WorkHistory.
- Có nhiều WorkHistory cùng ngày hiệu lực.
- Có WorkHistory tương lai.

Không sử dụng thông tin hiện tại thay thế thông tin lịch sử nếu V1 không quy định.

## 10. Date and Time Audit

Review toàn bộ logic thời gian.

Kiểm tra:

- DATE.
- TIME.
- DATETIME.
- Timezone.
- Ngày công.
- Ngày chấm công.
- Ngày hiệu lực.
- Giờ.
- Phút.
- Giây.
- Khoảng thời gian.
- Time window boundaries.

Đặc biệt:

- Ca qua ngày.
- Ca qua tháng.
- Ca qua năm.
- Ca bắt đầu đúng 00:00.
- Ca kết thúc đúng 00:00.
- Lượt công đúng boundary.
- Thời gian NULL.
- Thời gian 0.
- Giờ bắt đầu bằng giờ kết thúc.

Đối chiếu cách V1 xác định ngày công và lượt công vào/ra.

Không tự chuyển đổi timezone.

Không làm mất phần giây nếu nghiệp vụ sử dụng.

Không tự cộng hoặc trừ ngày.

## 11. Calculation Formula Audit

Đối chiếu toàn bộ công thức nghiệp vụ thực tế:

- Công chuẩn.
- Công thực tế.
- Công hưởng lương.
- Công nghỉ phép.
- Công nghỉ không lương.
- Công ngày lễ.
- Công ngày nghỉ.
- Thời gian làm việc.
- Thời gian nghỉ.
- Đi trễ.
- Về sớm.
- Giờ tăng ca.
- Công trực.
- Công ra trực.
- Các chỉ số khác trong schema.

Chỉ review các chỉ số thực sự tồn tại.

Đối với mỗi công thức:

- V1 source.
- V2 source.
- Input.
- Calculation expression.
- Calculation order.
- Unit.
- Precision.
- Rounding.
- Output.
- Difference.
- Test evidence.

Không thay đổi công thức chưa được xác nhận.

Không tự áp dụng nghiệp vụ tiền lương.

## 12. Precision and Rounding Audit

Kiểm tra:

- DECIMAL precision.
- DECIMAL scale.
- Float.
- Integer division.
- Numeric casting.
- Rounding mode.
- Rounding stage.
- Minute-to-hour conversion.
- Hour-to-workday conversion.

Đặc biệt đối chiếu các trường hợp:

- 0.
- 0.25.
- 0.5.
- 0.75.
- Giá trị thập phân nhiều chữ số.
- Các giá trị sát ngưỡng làm tròn.

Không coi làm tròn từng ngày tương đương với làm tròn tổng tháng.

Không dùng tolerance quá lớn để che giấu sai lệch.

Không làm tròn nghiệp vụ tại presentation layer rồi sử dụng lại giá trị đã format để tính toán.

## 13. Leave, Overtime and Duty Audit

Review toàn bộ nghiệp vụ:

- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Non-working days.

Kiểm tra:

- OvertimeTypeID1234 mapping.
- ShiftID mapping.
- LeaveType mapping.
- Business enums.
- Trạng thái được tính công.
- Dữ liệu đã xóa.
- Người duyệt nếu ảnh hưởng.
- Khoảng ngày.
- Khoảng giờ.
- Số lượng.
- Đơn vị.
- Precedence rules.

Đặc biệt kiểm tra nghiệp vụ chồng lấn:

- Nghỉ phép và chấm công.
- Nghỉ phép và tăng ca.
- Trực và tăng ca.
- Trực và nghỉ phép.
- Ra trực và ngày làm việc.
- Ngày lễ và lịch làm việc.
- Ca qua ngày và ca ngày hôm sau.

Không tự cộng hoặc trừ các thành phần công ngoài công thức V1.

## 14. Attendance Persistence Audit

Review đầy đủ cơ chế lưu kết quả bảng công.

Xác định:

- Bảng được insert.
- Bảng được update.
- Bảng được delete.
- Business key.
- Primary key.
- Related records.
- Audit fields.
- System-managed fields.
- Manual adjustment fields.
- Transaction boundary.

Kiểm tra toàn bộ query ghi dữ liệu.

Đặc biệt tìm:

- deleteAll().
- updateAll().
- Bulk insert.
- saveMany().
- Raw SQL.
- Delete and insert.
- Upsert.

Xác minh các điều kiện WHERE đầy đủ.

Không để thao tác theo một nhân viên ảnh hưởng nhân viên khác.

Không để thao tác theo một kỳ ảnh hưởng kỳ khác.

Không thay đổi persistence chỉ để code ngắn hơn.

## 15. Recalculation and Record Identity Audit

Codex đã phát hiện luồng tính công lại V1 có thể thay thế ID bảng công cũ.

Xác minh chính xác implementation.

Kiểm tra:

- Bản ghi nào bị xóa.
- Bản ghi nào được tạo lại.
- ID cũ.
- ID mới.
- Dữ liệu tham chiếu đến ID cũ.
- Các fields bị mất.
- Audit history.
- Manual adjustments.
- Quan hệ Payroll nếu có.
- Khả năng rollback.

Đánh giá nguy cơ:

- Orphan records.
- Mất lịch sử.
- Mất dữ liệu chỉnh sửa.
- Sai liên kết.
- Tạo dữ liệu trùng.
- Ghi dở giữa quá trình tính lại.

Không tự thay đổi cơ chế thay thế ID nếu chưa có căn cứ và chưa được phê duyệt.

Không tự mở khóa ghi đè runtime.

## 16. Manual Adjustment Safety

Đây là hạng mục trọng yếu.

Phase 15 đã phát hiện schema thiếu dấu hiệu đáng tin cậy để nhận diện bảng công đã chỉnh sửa thủ công.

Review:

- Các fields manual adjustment.
- Controller điều chỉnh công nếu có.
- API điều chỉnh công.
- Audit metadata.
- Created và modified.
- Created_by và modified_by.
- Trạng thái bảng công.
- Các bảng liên quan.
- Cơ chế nhận diện dữ liệu tính tự động và dữ liệu sửa tay.

Không mặc định modified khác created nghĩa là đã sửa tay.

Không suy đoán manual adjustment từ username hoặc timestamp.

Nếu không thể nhận diện đáng tin cậy:

- Giữ cơ chế chặn ghi đè mặc định.
- Báo cáo rõ rủi ro.
- Lập đề xuất giải pháp riêng.
- Ghi NEEDS_BUSINESS_CONFIRMATION hoặc NEEDS_APPROVAL.

Đề xuất có thể xem xét:

- Cờ nhận diện điều chỉnh thủ công.
- Bảng lưu lịch sử điều chỉnh.
- Cơ chế snapshot trước khi tính lại.
- Khóa kỳ công.
- Chính sách xác nhận ghi đè.

Chỉ lập đề xuất.

Không tự triển khai schema mới hoặc workflow mới.

## 17. Transaction and Rollback Audit

Kiểm tra toàn bộ transaction boundary.

Xác định:

- begin.
- commit.
- rollback.
- Exception handling.
- Error propagation.
- Batch boundaries.
- Partial success.
- Partial failure.

Kiểm tra:

- Exception giữa quá trình ghi.
- Save trả về false.
- Delete thành công nhưng insert thất bại.
- Update thành công một phần.
- Database connection failure.
- Deadlock.
- Timeout.
- Lock release.

Không báo thành công nếu dữ liệu chưa commit.

Không bỏ qua lỗi save.

Không để bảng công cũ bị mất khi tạo bảng công mới thất bại.

Không tuyên bố rollback toàn bộ nếu các batch trước đã commit.

## 18. Concurrency Audit

Kiểm tra:

- Hai request cùng nhân viên và kỳ.
- Hai request giao khoảng ngày.
- Một request theo phòng ban và một request theo nhân viên.
- Controller và CLI chạy đồng thời.
- HRM V1 và HRM V2 sử dụng chung database.
- AttendanceLogs được đồng bộ trong lúc tính công.
- Workdays thay đổi trong lúc tính công.
- WorkHistory hoặc cấu hình thay đổi trong lúc tính công.

Review cơ chế lock hiện tại.

Xác định:

- Lock scope.
- Lock key.
- Lock timeout.
- Lock release.
- Cross-process safety.
- Cross-server safety.
- Failure cleanup.
- Overlapping scopes.

Không coi việc disable button frontend là cơ chế concurrency protection.

Không tự kích hoạt chức năng tính công trên runtime.

Nếu chưa có cơ chế bảo vệ đủ tin cậy, giữ trạng thái BLOCKED đối với chức năng ghi runtime.

## 19. Idempotency Audit

Kiểm thử tính công nhiều lần với cùng dữ liệu.

Kiểm tra:

- Số lượng bản ghi.
- Business keys.
- Kết quả công.
- Dữ liệu ngoài phạm vi.
- Manual fields.
- Related records.
- Audit semantics.

Cùng input và configuration phải tạo kết quả nghiệp vụ tương đương theo semantics đã xác minh.

Không yêu cầu ID hoặc audit timestamp giống nhau nếu V1 có chủ đích thay đổi những metadata này.

Tuy nhiên không bỏ qua nguy cơ mất liên kết hoặc thay thế dữ liệu ngoài phạm vi.

## 20. Security Audit

Kiểm tra:

- Attendance view permission.
- Calculate permission.
- Recalculate permission.
- Adjustment permission nếu có.
- Export permission nếu có.
- API authorization.
- Controller authorization.
- Policy.
- Employee data scope.
- Organization data scope.
- HTTP method.
- CSRF protection.
- Request validation.
- SQL injection risk.
- Mass assignment.
- Unauthorized access.
- Sensitive data exposure.

Đặc biệt kiểm tra:

- Request không có Employee IDs.
- Employee IDs rỗng.
- Organization IDs rỗng.
- ID không hợp lệ.
- ID ngoài data scope.
- Date range không hợp lệ.
- Direct API call.

Không để request thiếu filter vô tình tính công toàn bộ nhân viên.

Không để người dùng chỉ có quyền xem thực hiện ghi kết quả công.

## 21. Controller and CLI Consistency

Đối chiếu tính công qua Web và CLI.

Kiểm tra:

- Cùng calculation engine.
- Cùng input semantics.
- Cùng business rules.
- Cùng date boundaries.
- Cùng result mapping.
- Cùng persistence protection.
- Cùng transaction safety.
- Cùng concurrency protection.

Không cho CLI trở thành đường đi bỏ qua các cơ chế bảo vệ dữ liệu.

Không tạo thuật toán riêng cho CLI.

Kiểm tra exit codes và error reporting.

## 22. Test Quality Audit

Review toàn bộ test Phase 14 và Phase 15.

Không chỉ đếm số test hoặc assertions.

Kiểm tra từng test quan trọng:

- Test name.
- Input.
- Expected result.
- Source reference.
- Actual behavior tested.
- Coverage.
- Assertion quality.
- Mock behavior.
- Database verification.

Phát hiện:

- Test chỉ kiểm tra HTTP 200.
- Test chỉ kiểm tra success = true.
- Test tự tạo expected result từ V2.
- Test mock chính method đang cần kiểm chứng.
- Test không kiểm tra dữ liệu sau khi ghi.
- Test thiếu boundary cases.
- Test không kiểm tra dữ liệu ngoài phạm vi.
- Test chưa thực sự chạy.

Phân biệt:

- Unit tests.
- Characterization tests.
- Integration tests.
- Browser tests.
- Actual V1/V2 parity tests.

Không coi mock tests là bằng chứng full business parity.

## 23. Golden Dataset Review

Tái sử dụng Golden Dataset từ Phase 14 và Phase 15.

Kiểm tra các nhóm trường hợp:

- Nhân viên mới.
- Nhân viên nghỉ việc.
- Luân chuyển phòng ban.
- Thay đổi lịch làm việc.
- Thay đổi phương thức tính công.
- Đủ lượt công.
- Thiếu lượt vào.
- Thiếu lượt ra.
- Nhiều lượt công.
- Ca qua ngày.
- Đi trễ.
- Về sớm.
- Nghỉ phép nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Tăng ca trước ca.
- Tăng ca sau ca.
- Tăng ca qua ngày.
- Trực.
- Ra trực.
- Ngày lễ.
- Ngày nghỉ.
- Dữ liệu nghiệp vụ chồng lấn.
- Missing configuration.
- NULL và 0.
- Precision boundaries.
- Tính công lại.
- Concurrent execution.

Không tạo fixtures mới trùng lặp nếu dataset hiện tại đã đáp ứng.

Chỉ bổ sung test còn thiếu.

## 24. Independent Parity Verification

Thực hiện đối soát V1/V2 trên cùng dữ liệu test cô lập nếu môi trường hỗ trợ.

So sánh:

1. Input records.
2. Workdays records.
3. Employee context.
4. WorkHistory.
5. Attendance Grade.
6. Roster.
7. Shift.
8. Intermediate calculations.
9. Final calculation output.
10. Persisted results.
11. Monthly aggregation nếu có.

Đối soát từng employee, từng ngày và từng business key thực tế.

Không chỉ so sánh tổng số công tháng.

Không bỏ qua sai lệch bù trừ giữa các ngày.

Expected results phải lấy từ V1 hoặc nguồn nghiệp vụ độc lập đã xác minh.

Nếu không thể chạy V1 an toàn, ghi NOT_TESTED hoặc BLOCKED.

Không tuyên bố full parity khi chưa có bằng chứng.

## 25. Database Isolation Safety

Trước khi chạy bất kỳ test nào có khả năng ghi dữ liệu:

- Kiểm tra test bootstrap.
- Kiểm tra datasource.
- Kiểm tra database host.
- Kiểm tra database name.
- Kiểm tra database credentials scope.
- Kiểm tra các datasource phụ.
- Kiểm tra SQL Server connection.
- Kiểm tra fallback configuration.

Không cho test fallback sang database hrm.

Không chạy test có ghi dữ liệu nếu chưa xác minh được môi trường cô lập.

Không sử dụng dữ liệu nhân viên thật làm fixtures.

Nếu không có datasource test an toàn, chỉ chạy các test ngoại tuyến đã xác minh không có side effects và báo cáo phần integration test còn thiếu.

## 26. Performance Review

Review kết quả benchmark đã có của Phase 14 và Phase 15.

Kiểm tra:

- N+1 queries.
- Query trong vòng lặp.
- Batch loading.
- Memory usage.
- Large date ranges.
- Large employee scope.
- Workdays retrieval.
- Attendance persistence.
- Transaction duration.
- ORM hydration.
- Repeated configuration lookup.

Không tối ưu hóa chỉ dựa trên suy đoán.

Không chạy benchmark ghi dữ liệu trên runtime.

Không tự tạo index.

Không tự tăng memory_limit hoặc max_execution_time để che giấu vấn đề.

Nếu có performance issue, ghi rõ bằng chứng và phương án xử lý.

Không refactor diện rộng trong checkpoint review này.

## 27. Payroll Readiness Review

Kiểm tra dữ liệu Attendance sẽ được Payroll sử dụng trong tương lai.

Xác định các fields thực tế:

- Công chuẩn.
- Công hưởng lương.
- Công thực tế.
- Nghỉ hưởng lương.
- Nghỉ không lương.
- Giờ tăng ca.
- Công trực.
- Các chỉ số khác.

Review:

- Data completeness.
- Precision.
- Historical context.
- Employee mapping.
- Kỳ công.
- Manual adjustment safety.
- Recalculation safety.
- Payroll references.
- Kết quả đã xác nhận hoặc đã khóa nếu có.

Không triển khai Payroll.

Không tự xây dựng công thức lương.

Chỉ xác định những điều kiện cần thiết trước Phase 17.

## 28. Findings and Fix Policy

Sau khi review, phân loại từng finding.

### MIGRATION_BUG

Nếu chứng minh được V2 khác V1 do lỗi migration:

- Tạo regression test tái hiện.
- Sửa lỗi tối thiểu trong V2.
- Chạy lại test.
- Cập nhật tài liệu.
- Báo cáo before/after.

### LEGACY_BEHAVIOR

Nếu V1 đã có hành vi bất hợp lý:

- Ghi nhận.
- Không tự thay đổi nghiệp vụ.
- Đề xuất riêng nếu cần.

### SECURITY_RISK

Nếu có lỗi bảo mật rõ ràng:

- Đánh giá tác động.
- Sửa trong phạm vi an toàn nếu không cần thay đổi nghiệp vụ.
- Giữ blocker nếu chưa thể khắc phục.
- Bổ sung security test.

### DATA_INTEGRITY_RISK

Nếu có nguy cơ mất hoặc ghi đè dữ liệu:

- Giữ cơ chế bảo vệ.
- Không kích hoạt runtime.
- Lập đề xuất xử lý.
- Ghi NEEDS_APPROVAL nếu cần thay đổi schema hoặc chính sách nghiệp vụ.

### TEST_COVERAGE_GAP

Bổ sung test còn thiếu.

### PERFORMANCE_RISK

Chỉ thực hiện tối ưu nhỏ nếu có bằng chứng và test đảm bảo parity.

### NEEDS_BUSINESS_CONFIRMATION

Không tự quyết định.

Không tự thay đổi công thức, quy tắc làm tròn hoặc nghiệp vụ ghi đè bảng công.

## 29. Checkpoint Execution Strategy

Thực hiện tuần tự:

### Checkpoint A — Architecture and Algorithm Audit

- Review call graph.
- Method parity.
- Workdays integration.
- Business conditions.
- Legacy compatibility.

### Checkpoint B — Calculation Business Audit

- Core calculation.
- Date/time.
- Precision.
- Leave.
- Overtime.
- Duty.
- Historical context.

### Checkpoint C — Persistence and Safety Audit

- Business key.
- Recalculation.
- Manual adjustments.
- Transaction.
- Idempotency.
- Concurrency.

### Checkpoint D — Security and Performance Audit

- Permissions.
- Data scope.
- API safety.
- CLI safety.
- Performance.

### Checkpoint E — Test Quality and Parity

- Golden Dataset.
- Actual V1/V2 parity.
- Test gaps.
- Persistence verification.
- Regression.

### Checkpoint F — Final Review

- Findings.
- Fixes.
- Remaining blockers.
- Payroll readiness.
- Phase 16 readiness.

Cập nhật tiến độ sau mỗi checkpoint.

Không chạy nhiều subagent song song nếu không thực sự cần thiết.

Không lặp lại phần review đã hoàn thành.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 30. Final Regression

Sau khi xử lý các lỗi migration đã xác minh:

- Chạy PHPUnit ngoại tuyến phù hợp.
- Chạy các test tính công.
- Chạy các test Workdays.
- Chạy các test Workday Analysis.
- Chạy các test persistence.
- Chạy các test authorization.
- Chạy browser tests nếu có thay đổi UI.
- Chạy toàn bộ regression suite nếu môi trường an toàn.

Không chạy tính công thật trên database hrm.

Không chạy Scheduler.

Không chạy SQL Server synchronization thật.

Báo cáo số test và assertions thực tế.

Phân biệt PASS, FAIL, BLOCKED và NOT_TESTED.

## 31. Documentation

Tạo hoặc cập nhật:

- docs/migration/phase-15-11-deep-algorithm-review.md.
- docs/migration/phase-15-11-findings.md.
- docs/testing/attendance-algorithm-audit-report.md.
- docs/testing/attendance-parity-review.md.
- docs/business/attendance-recalculation-safety.md.

Cập nhật:

- docs/migration/attendance-calculation-method-parity.md.
- docs/migration/attendance-result-field-mapping.md.
- docs/migration/phase-15-checkpoints.md.
- docs/migration/phase-16-readiness-review.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/business/payroll-source-data.md.

Không tạo tài liệu trùng lặp.

Không ghi thông tin nhân viên thật hoặc credentials.

## 32. Constraints

- Không thực hiện lại Phase 15.
- Không sửa HRM V1.
- Không sửa Application Starter.
- Không viết lại CalculateAttendance.
- Không tự thay đổi công thức.
- Không tự thay đổi business enums.
- Không tự thay đổi precision hoặc rounding.
- Không thay đổi database schema.
- Không tự chạy SQL patch.
- Không tự cấp quyền.
- Không sửa Workdays thật.
- Không sửa Attendances thật.
- Không tự mở khóa chức năng ghi đè bảng công.
- Không tự tính công lại trên database hrm.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không chạy tests ghi dữ liệu trên runtime.
- Không phát triển Payroll.
- Không refactor diện rộng.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không tự commit hoặc push.

Chỉ sửa lỗi migration hoặc lỗi an toàn đã được chứng minh và nằm trong phạm vi cho phép.

## 33. Final Report

Báo cáo cuối Phase 15.11:

### A. Review Summary

- Số files đã review.
- Số methods V1 đã đối chiếu.
- Số methods V2 đã đối chiếu.
- Method parity coverage.
- Các dependencies đã xác minh.

### B. Findings

- P0 findings.
- P1 findings.
- P2 findings.
- P3 findings.
- Root causes.
- Evidence.
- Các lỗi đã sửa.
- Các vấn đề chưa sửa.
- Các vấn đề cần quyết định nghiệp vụ.

### C. Business Integrity

- Workdays integration.
- Calculation formula parity.
- Historical context.
- Date/time.
- Precision.
- Rounding.
- Leave.
- Overtime.
- Duty.
- Conflict rules.

### D. Persistence Safety

- Attendance business key.
- Recalculation behavior.
- Record ID replacement.
- Manual adjustment protection.
- Transaction.
- Rollback.
- Idempotency.
- Concurrency.
- Runtime write protection.

### E. Testing

- PHPUnit results.
- Assertions.
- Golden Dataset cases.
- Actual V1/V2 comparison cases.
- Matched cases.
- Mismatched cases.
- Integration test results.
- Browser test results.
- Các test chưa thực hiện.
- Các test coverage gaps.

### F. Readiness

- Payroll data readiness.
- Remaining risks.
- Technical backlog.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.
- Production write blockers.
- Phase 16 readiness.
- Hướng dẫn người dùng nghiệm thu.

Trạng thái cuối cùng:

READY_FOR_PHASE_16 nếu không còn blocker ngăn cản việc kiểm thử toàn hệ thống.

READY_FOR_MANUAL_ACCEPTANCE nếu cần người dùng nghiệm thu bổ sung.

BLOCKED nếu còn lỗi nghiêm trọng ảnh hưởng tính đúng đắn hoặc an toàn dữ liệu.

Phân biệt rõ readiness để bắt đầu Phase 16 và readiness để kích hoạt ghi dữ liệu production.

Không tự tuyên bố production ready.

Dừng lại sau Phase 15.11.

Không tự chuyển sang Phase 16 hoặc Phase 17.

# Phase 16.1 — Full Module Inventory Review & System Readiness

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Người dùng xác nhận Codex đã hoàn thành:

- Phase 14 — Workday Analysis.
- Phase 15 — Attendance Calculation.
- Phase 15.11 — Deep Algorithm Review.

Tiếp tục Phase 16 — Full Regression Testing & System Acceptance.

Phase 16 được chia thành:

- 16.1 — Full Module Inventory Review.
- 16.2 — Backend Regression Testing.
- 16.3 — Frontend & UI Regression.
- 16.4 — Database Integrity Audit.
- 16.5 — Permission & Security Audit.
- 16.6 — Attendance Business Acceptance.
- 16.7 — Performance Audit.
- 16.8 — User Acceptance Testing.
- 16.9 — Release Candidate.

Trong phiên này chỉ thực hiện Phase 16.1.

Không tự chuyển sang checkpoint tiếp theo.

## 2. Objectives

Mục tiêu Phase 16.1:

1. Kiểm kê toàn bộ chức năng HRM V1.
2. Kiểm kê toàn bộ chức năng HRM V2.
3. Đối chiếu phạm vi migration.
4. Phát hiện các module, màn hình, API, Service hoặc Command còn thiếu.
5. Xác định các chức năng đã triển khai nhưng chưa nghiệm thu.
6. Xác định các chức năng chưa có đủ bằng chứng kiểm thử.
7. Tổng hợp technical backlog.
8. Xác định các blocker còn tồn tại từ Phase 14, 15 và 15.11.
9. Xây dựng Master Regression Test Plan.
10. Chuẩn bị phạm vi kiểm thử cho Phase 16.2 đến 16.9.
11. Đánh giá sơ bộ mức độ sẵn sàng cho Payroll.

Phase này tập trung vào analysis, inventory, documentation và test planning.

Không phát triển thêm chức năng nghiệp vụ.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn thực tế.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ tạo hoặc cập nhật tài liệu trong HRM V2 ở Phase 16.1.

Không chỉnh sửa source code nghiệp vụ.

Không thực hiện thao tác ghi dữ liệu runtime.

## 4. Reference Documents

Đọc các tài liệu hiện có:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/technical-backlog.md.
- docs/migration/attendance-module-inventory.md.
- docs/migration/attendance-dependencies.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/phase-14-workday-analysis-review.md.
- docs/migration/phase-15-attendance-calculation-review.md.
- docs/migration/phase-15-11-deep-algorithm-review.md.
- docs/migration/phase-15-11-findings.md.
- docs/migration/phase-16-readiness-review.md.
- docs/testing/attendance-regression-plan.md.
- docs/testing/attendance-calculation-parity-report.md.
- docs/testing/attendance-algorithm-audit-report.md.
- docs/business/payroll-source-data.md.

Đọc thêm các báo cáo nghiệm thu Phase 0 đến Phase 15.11 nếu liên quan.

Xác minh tên file thực tế.

Không tự tạo tài liệu trùng lặp.

Ưu tiên cập nhật tài liệu hiện có nếu đã đáp ứng mục đích.

## 5. Pre-review Checkpoint

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file chưa được Git tracking.
- Kết quả Phase 15.11.
- Các lỗi P0, P1, P2, P3.
- Các blocker.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.
- Kết quả PHPUnit gần nhất.
- Kết quả browser tests.
- Kết quả integration tests.
- Kết quả actual V1/V2 parity tests.

Không mặc định các Phase trước đã được nghiệm thu runtime chỉ vì implementation hoàn thành.

Không ghi đè thay đổi chưa commit.

Nếu Phase 15.11 còn blocker, ghi nhận rõ ảnh hưởng tới các checkpoint Phase 16.

## 6. Full HRM V1 Inventory

Kiểm kê toàn bộ thành phần thực tế trong HRM V1:

- Controllers.
- Controller actions.
- Model Tables.
- Entities.
- Policies.
- Services.
- Commands.
- Components.
- Behaviors.
- Helpers.
- Templates.
- Form Elements.
- JavaScript.
- CSS.
- Routes.
- API configuration.
- Menu configuration.
- Permissions.
- Datasources.
- Scheduler integration.
- Database tables.
- Tests.

Không chỉ kiểm kê các module xuất hiện trên menu.

Kiểm tra cả:

- Controller không có menu.
- API nội bộ.
- AJAX actions.
- Lookup endpoints.
- Shared services.
- Background commands.
- Báo cáo.
- Import.
- Export.
- Các chức năng nghiệp vụ phụ thuộc.

Phân biệt:

- Module nghiệp vụ.
- Module hệ thống.
- Lookup-only module.
- Internal service.
- CLI command.
- Legacy compatibility component.
- Unused component nếu có bằng chứng.
- Future module.

Không tự kết luận một class không được sử dụng chỉ vì không tìm thấy route trực tiếp.

## 7. Full HRM V2 Inventory

Kiểm kê toàn bộ thành phần tương ứng trong HRM V2.

Đối với mỗi module ghi nhận:

- Module name.
- Business purpose.
- Controller.
- Table.
- Entity.
- Policy.
- Service.
- Command.
- Templates.
- JavaScript.
- URL.
- API endpoints.
- Database tables.
- Permission codes.
- Menu.
- Dependencies.
- Tests.
- Implementation status.
- Acceptance status.

Kiểm tra sự tồn tại thực tế của file và method.

Không chỉ sao chép danh sách module từ documentation.

## 8. V1/V2 Feature Mapping

Đối chiếu từng chức năng V1 và V2.

Đối với mỗi chức năng:

- V1 module.
- V1 file.
- V1 action hoặc method.
- V1 business behavior.
- V2 module.
- V2 file.
- V2 action hoặc method.
- V2 business behavior.
- Database compatibility.
- Permission compatibility.
- UI compatibility.
- Implementation status.
- Test evidence.
- Known differences.
- Blockers.
- Proposed action.

Phân loại implementation:

- IMPLEMENTED.
- PARTIALLY_IMPLEMENTED.
- NOT_IMPLEMENTED.
- REPLACED_BY_COMMON.
- LOOKUP_ONLY.
- NOT_APPLICABLE.
- DEFERRED.
- NEEDS_BUSINESS_CONFIRMATION.

Phân loại verification:

- VERIFIED.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- FAILED.
- BLOCKED.

Implementation status và verification status phải được quản lý riêng.

Không đánh dấu VERIFIED chỉ vì file đã tồn tại.

## 9. System Core Review

Rà soát:

- Authentication.
- Authorization.
- Login.
- Logout.
- Session.
- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions.
- PermissionService.
- AppController.
- BasePolicy.
- CrudTablePolicy.
- Menu permission.
- Common APIs.
- Error handling.
- JSON Response Contract.

Kiểm tra những chức năng hệ thống từ Application Starter có bị ảnh hưởng bởi quá trình migration không.

Không refactor System Core trong checkpoint này.

Ghi nhận các nội dung cần kiểm thử tại Phase 16.2 và 16.5.

## 10. Master Data Review

Kiểm kê toàn bộ danh mục đã chuyển đổi.

Đặc biệt:

- Ethnics.
- Religions.
- Educations.
- Regions.
- Departments nếu có.
- EmployeeTypes.
- EmployeeGroups.
- EmployeeLevels.
- Job Positions.
- Job Titles.
- LaborForms.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Address reference data.
- Các danh mục khác trong source thực tế.

Kiểm tra:

- CRUD.
- Search.
- Validation.
- Duplicate checks.
- Reference checks.
- Soft delete.
- Audit.
- Permissions.
- OptionService integration.
- Menu.
- Routes.
- Modal Popup.

Không mặc định danh sách trên đầy đủ.

Sử dụng source V1 làm căn cứ kiểm kê.

## 11. Organization and Employee Review

Rà soát:

- OrgStructures.
- Organization hierarchy.
- OrgStructureHierarchyService.
- OrgStructureTree.
- Employees.
- WorkHistories.
- Employee Lookup.
- Employee profile.
- Các tab hồ sơ.
- Employee documents.
- Qualifications.
- Certificates.
- Rewards.
- Disciplines.
- Các nghiệp vụ khác thực tế.

Đặc biệt kiểm tra:

- Số lượng tab và nhóm thông tin trong hồ sơ nhân viên.
- Field mapping.
- Các associations.
- Địa chỉ.
- Ảnh hồ sơ.
- Lịch sử công tác.
- Luân chuyển phòng ban.
- Thay đổi vị trí.
- Thay đổi chức danh.
- Thay đổi phương thức tính công.
- Dữ liệu lịch sử theo ngày hiệu lực.

Xác định các chức năng V1 còn thiếu ở V2.

Không tự bổ sung chức năng trong Phase 16.1.

## 12. Contract Management Review

Rà soát:

- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Các danh mục hợp đồng thực tế.

Kiểm tra mapping:

- Thông tin hợp đồng.
- Thời gian hiệu lực.
- Loại hợp đồng.
- Lương cơ bản.
- Lương đóng bảo hiểm.
- Phụ cấp.
- Tiền tệ.
- Phụ lục.
- Điều khoản lịch sử.

Kiểm tra tất cả field được sử dụng làm đầu vào cho Payroll.

Ghi nhận:

- Dữ liệu đã có.
- Dữ liệu chưa có.
- Field chưa được mapping.
- Business rules chưa xác minh.
- Các dependency cần bổ sung trước Phase 17.

Không xây dựng công thức lương.

## 13. Attendance Configuration Review

Rà soát:

- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- Các cấu hình ngày lễ.
- Các cấu hình chấm công thực tế khác.

Kiểm tra:

- Field mapping.
- Business enums.
- Date/time fields.
- Effective dates.
- Roster cycle.
- Shift mapping.
- Historical compatibility.
- OptionService.
- References.
- Permissions.
- Tests.

Không tự sửa cấu hình thật.

## 14. Leave, Overtime and Duty Review

Rà soát:

- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management.

Kiểm tra:

- Màn hình.
- API.
- Associations.
- Người duyệt.
- Loại nghỉ.
- Loại tăng ca.
- ShiftID.
- OvertimeTypeID1234 mapping.
- Thời gian.
- Số lượng.
- Trạng thái.
- Business rules.
- Attendance dependencies.

Chỉ sử dụng những cấu trúc đã xác minh từ HRM V1.

Không tự tạo nghiệp vụ còn thiếu trong checkpoint này.

## 15. Attendance Pipeline Review

Sử dụng các báo cáo Phase 14, Phase 15 và Phase 15.11.

Kiểm tra pipeline thực tế:

- Nguồn máy chấm công.
- SQL Server synchronization.
- Dữ liệu chấm công gốc.
- Workday Analysis.
- Workdays đã lưu.
- CalculateAttendance.
- Attendances.
- Reports.
- CLI Commands.

Đối chiếu source để xác minh luồng thực tế.

Đặc biệt kiểm tra:

- Workday Analysis đã được triển khai đầy đủ.
- CalculateAttendance sử dụng đúng Workdays.
- Không tồn tại hai calculation engines trùng lặp.
- Đã bảo toàn quy tắc thời gian.
- Đã bảo toàn nghiệp vụ V1.
- Có đầy đủ kết quả kiểm thử cần thiết.

Không thực hiện lại toàn bộ Deep Algorithm Review đã hoàn thành.

Tập trung vào trạng thái bàn giao và các coverage gaps.

## 16. Attendance Safety Blockers

Đọc toàn bộ findings Phase 15.11.

Đặc biệt review:

- Tính công lại thay thế ID bảng công.
- Manual adjustment detection.
- Runtime overwrite protection.
- Business key.
- Idempotency.
- Transaction.
- Rollback.
- Concurrency.
- Workdays consistency.
- Production write restrictions.

Xác định:

- Vấn đề đã được xử lý.
- Vấn đề chưa được xử lý.
- Vấn đề đang được bảo vệ bằng cơ chế chặn.
- Vấn đề cần phê duyệt.
- Vấn đề cần quyết định nghiệp vụ.
- Vấn đề ảnh hưởng Payroll.

Không tự mở khóa ghi đè.

Không tự thay đổi quyết định an toàn từ Phase 15.11.

Phân biệt:

- READY_FOR_REGRESSION.
- READY_FOR_PAYROLL_DEVELOPMENT.
- READY_FOR_PRODUCTION_WRITE.

Không coi ba trạng thái trên tương đương nhau.

## 17. Database Compatibility Inventory

Đối chiếu schema reference với:

- HRM V1 Tables.
- HRM V2 Tables.
- Entities.
- Associations.
- Validation.
- Query fields.
- Calculated fields.

Kiểm kê:

- Các bảng đang sử dụng.
- Các bảng chưa có module.
- Các bảng lookup-only.
- Các bảng legacy.
- Các bảng liên quan Payroll.
- Các field chưa được mapping.
- Các field không còn consumer.
- Các references chưa xác minh.

Review:

- Nullable.
- Default values.
- Datatypes.
- Decimal precision.
- Audit.
- Soft delete.
- Existing IDs.
- Business keys.
- Indexes.

Chỉ lập inventory và test plan.

Không sửa schema.

Không tự xóa bảng hoặc field được cho là không sử dụng.

Nếu cần kiểm tra schema runtime thực tế mà chưa có quyền truy cập an toàn, ghi NOT_VERIFIED.

## 18. Permission Inventory

Lập danh sách đầy đủ:

- Permission code.
- Module.
- Action.
- Controller.
- Policy.
- Route.
- API.
- UI button.
- Menu.
- Expected authorization behavior.
- Existing test.
- Missing test.

Kiểm tra:

- Menu có quyền nhưng Controller thiếu authorization.
- Controller có quyền nhưng API chưa được bảo vệ.
- UI button có thể gọi API trực tiếp.
- Permission codes bị trùng.
- Permission code không tồn tại.
- Policy không phù hợp.
- Data scope chưa được áp dụng nếu nghiệp vụ yêu cầu.

Không tự cấp quyền.

Không chạy SQL patch.

Chuẩn bị test matrix cho Phase 16.5.

## 19. Common Components Inventory

Review các thành phần dùng chung:

### PHP

- AppController helpers.
- PermissionService.
- OptionService.
- BasePolicy.
- CrudTablePolicy.
- OrgStructureHierarchyService.
- Các Common Services hiện có.

### JavaScript

- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- OrgStructureTree.
- Employee Lookup.
- Date Control.
- DateTime Control.
- Time Control.
- Common Modal.

### CSS and Templates

- Common page header.
- CRUD toolbar.
- Search panel.
- Grid container.
- Modal form.
- Full-page form.
- Common CSS.
- CRUD UI styles.

Xác định:

- Common đang được sử dụng.
- Common bị nhân bản.
- Module không tuân thủ conventions.
- Module sử dụng implementation cũ.
- Các lỗi UI có nguy cơ tái diễn.

Không thực hiện refactor diện rộng.

Ghi nhận cho Phase 16.2 và 16.3.

## 20. UI Standards Inventory

Kiểm kê từng màn hình HRM V2.

Xác định UI pattern:

- Standard CRUD.
- Business CRUD.
- Full-page Form.
- Master–Detail.
- Report.
- Read-only Grid.
- Matrix.
- Configuration Screen.

Review các yêu cầu đã thống nhất:

- Mỗi nghiệp vụ độc lập có màn hình riêng.
- Cột Thao tác đặt đầu jqxGrid.
- Bộ lọc bố trí ngang như Ethnics.
- Modal Popup cho CRUD đơn giản.
- Full-page Form cho hồ sơ nhân viên và hợp đồng phức tạp.
- JqxCommon.initDate.
- Common Time Control.
- Dropdown dùng chung.
- OrgStructureTree.
- Employee Lookup.
- Controls có width phù hợp.
- Padding Card và Modal.
- Placeholder tiếng Việt.
- Không hiển thị ID hoặc enum kỹ thuật thay cho tên nghiệp vụ.
- Loading state.
- Empty state.
- Validation messages.
- Chống double submit.
- Permission-based actions.

Kiểm kê các màn hình cần browser testing.

Không kết luận giao diện đã đạt nếu chưa kiểm thử trên trình duyệt.

## 21. Test Inventory

Kiểm kê toàn bộ test hiện có.

Phân loại:

- Unit tests.
- Model tests.
- Service tests.
- Controller tests.
- Authorization tests.
- Command tests.
- Characterization tests.
- Integration tests.
- Browser tests.
- Actual V1/V2 parity tests.
- Performance tests.
- Concurrency tests.
- Smoke tests.

Đối với từng test group:

- Test file.
- Module.
- Business behavior.
- Test type.
- Datasource requirement.
- Existing test evidence.
- Last known result.
- Coverage gaps.
- Required follow-up tests.

Không chỉ đếm số lượng PHPUnit tests.

Không coi mock tests là runtime integration tests.

Không coi source-based characterization là actual V1/V2 execution parity.

## 22. Master Regression Test Plan

Xây dựng kế hoạch kiểm thử tổng thể cho Phase 16.

Mỗi test case gồm:

- Test ID.
- Module.
- Feature.
- Test objective.
- Preconditions.
- Test input.
- Steps.
- Expected result.
- Actual result.
- Test type.
- Priority.
- Datasource.
- Status.
- Evidence.
- Related finding.

Các nhóm test:

### A. System Core

Authentication, Authorization, Users, Roles, Permissions, Session, Menu.

### B. Standard CRUD

Danh sách, tìm kiếm, thêm, sửa, xóa, validation, duplicate, reference checks, audit, permissions.

### C. Business CRUD

Employee records, contracts, leave, overtime, duty và các nghiệp vụ thực tế.

### D. Historical Data

WorkHistories, employee lifecycle, organization changes, effective dates, historical references.

### E. Attendance Configuration

Shifts, AttGrades, Rosters, OrgRosters, date/time và cấu hình lịch.

### F. Attendance Pipeline

Synchronization, raw logs, Workday Analysis, Workdays, CalculateAttendance, Attendances.

### G. Data Integrity

Persistence, transactions, rollback, idempotency, scope isolation, manual adjustments.

### H. Security

Authorization, permissions, API access, request validation, data exposure.

### I. Frontend

Responsive layout, filters, grids, modal lifecycle, shared controls, errors.

### J. Performance

Query count, memory, execution time, large datasets, concurrency.

Không tạo test cases trùng lặp nếu đã tồn tại.

Tham chiếu các test hiện có.

## 23. Technical Backlog Consolidation

Tổng hợp toàn bộ technical backlog từ Phase 0 đến Phase 15.11.

Phân loại:

- P0 — Critical.
- P1 — High.
- P2 — Medium.
- P3 — Low.

Đối với từng issue:

- Issue ID.
- Module.
- Description.
- Source reference.
- Evidence.
- Severity.
- Business impact.
- Data integrity impact.
- Security impact.
- Payroll impact.
- Current status.
- Proposed resolution.
- Target checkpoint.

Gộp các issue trùng lặp.

Không tự đóng issue chỉ vì đã có code liên quan.

Chỉ đánh dấu RESOLVED nếu có bằng chứng phù hợp.

Các vấn đề cần thay đổi nghiệp vụ hoặc schema phải ghi NEEDS_APPROVAL.

## 24. Release Gate Definition

Xây dựng tiêu chí nghiệm thu cho từng checkpoint Phase 16.

### Phase 16.2

Backend regression và business logic.

### Phase 16.3

UI/UX consistency và browser regression.

### Phase 16.4

Database compatibility và data integrity.

### Phase 16.5

Permissions và security.

### Phase 16.6

Attendance business parity và persistence safety.

### Phase 16.7

Performance và concurrency.

### Phase 16.8

User Acceptance Testing.

### Phase 16.9

Release Candidate readiness.

Xác định điều kiện PASS, FAIL, BLOCKED và NOT_TESTED cho từng checkpoint.

Không coi các blocker production là đã được giải quyết chỉ vì có thể tiếp tục kiểm thử offline.

## 25. Payroll Readiness Preliminary Review

Kiểm kê những nguồn dữ liệu đã có thể phục vụ Payroll:

- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Allowances.
- LeaveDays.
- Overtimes.
- Duty records.
- Workdays.
- Attendances.
- Các dữ liệu thực tế khác.

Xác định:

- Nguồn dữ liệu.
- Database table.
- Business meaning.
- Effective dates.
- Precision.
- Data completeness.
- Verification status.
- Known risks.
- Required decisions.

Không tự áp dụng công thức lương.

Không tự tạo bảng payroll.

Không tự triển khai module tiền lương.

Chỉ đánh giá mức độ sẵn sàng và dependency.

## 26. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-16-01-system-inventory-review.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/ui-regression-checklist.md.
- docs/testing/system-acceptance-criteria.md.
- docs/migration/phase-16-02-readiness-review.md.

Cập nhật:

- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/technical-backlog.md.
- docs/migration/migration-progress.md.
- docs/business/payroll-source-data.md.

Không tạo tài liệu mới nếu đã có tài liệu tương đương.

Ưu tiên cập nhật tài liệu hiện tại.

File docs/requirements/phase-16.md phải trở thành Master Requirements cho các checkpoint còn lại.

File docs/migration/phase-16-checkpoints.md phải lưu trạng thái tiến độ để có thể resume.

## 27. Execution Strategy

Thực hiện tuần tự:

### Checkpoint A — Recover Context

- Review Phase 15.11.
- Review git status.
- Review existing documents.
- Review known blockers.

### Checkpoint B — System Inventory

- V1 modules.
- V2 modules.
- Controllers.
- Tables.
- Services.
- Commands.
- Screens.
- APIs.

### Checkpoint C — Feature Mapping

- V1/V2 parity.
- Missing features.
- Partial implementations.
- Verification status.

### Checkpoint D — Risk and Test Inventory

- Database risks.
- Permissions.
- Common components.
- UI standards.
- Test coverage.
- Attendance blockers.

### Checkpoint E — Regression Planning

- Master Regression Test Plan.
- Priorities.
- Acceptance criteria.
- Checkpoint scope.
- Payroll readiness.

### Checkpoint F — Final Report

- Inventory results.
- Backlog.
- Blockers.
- Documentation.
- Phase 16.2 readiness.

Cập nhật tiến độ sau mỗi checkpoint.

Hạn chế tạo nhiều subagent song song.

Không đọc lại toàn bộ source nhiều lần nếu đã có inventory đáng tin cậy.

Nếu bị Usage Limit, tiếp tục từ checkpoint gần nhất.

## 28. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 15.11.
- Không viết lại thuật toán.
- Không sửa source code nghiệp vụ tại Phase 16.1.
- Không thay đổi database schema.
- Không import lại database.
- Không chạy SQL patch.
- Không tự cấp quyền.
- Không chỉnh sửa dữ liệu nhân viên thật.
- Không chỉnh sửa Workdays.
- Không chỉnh sửa Attendances.
- Không tự mở khóa ghi đè bảng công.
- Không chạy tính công thật.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không chạy test có nguy cơ ghi database runtime.
- Không triển khai Payroll.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không tự commit hoặc push.

Chỉ thực hiện analysis, inventory, documentation và regression planning.

## 29. Final Report

Báo cáo kết quả:

### A. System Inventory

- Tổng số modules V1.
- Tổng số modules V2.
- Tổng số màn hình.
- Tổng số Controllers.
- Tổng số API endpoints.
- Tổng số Services.
- Tổng số Commands.
- Tổng số database tables đã mapping.

### B. Feature Parity

- IMPLEMENTED.
- PARTIALLY_IMPLEMENTED.
- NOT_IMPLEMENTED.
- REPLACED_BY_COMMON.
- NOT_APPLICABLE.
- DEFERRED.
- NEEDS_BUSINESS_CONFIRMATION.

Liệt kê từng chức năng còn thiếu hoặc chưa hoàn chỉnh.

### C. Verification

- VERIFIED.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- FAILED.
- BLOCKED.

Phân biệt trạng thái implementation và verification.

### D. System Risks

- P0.
- P1.
- P2.
- P3.
- Database risks.
- Security risks.
- Attendance risks.
- Payroll dependencies.

### E. Regression Planning

- Phạm vi Phase 16.2.
- Phạm vi Phase 16.3.
- Phạm vi Phase 16.4.
- Phạm vi Phase 16.5.
- Phạm vi Phase 16.6.
- Phạm vi Phase 16.7.
- Phạm vi Phase 16.8.
- Phạm vi Phase 16.9.

### F. Final Readiness

- Danh sách tài liệu đã tạo.
- Danh sách tài liệu đã cập nhật.
- Các vấn đề cần người dùng xác nhận.
- Các blocker.
- Payroll preliminary readiness.
- Điều kiện bắt đầu Phase 16.2.

Nếu đã hoàn thành inventory và regression planning, đánh dấu READY_FOR_PHASE_16_2.

Nếu có blocker ngăn cản backend regression, ghi BLOCKED.

Không tự đánh dấu toàn bộ HRM V2 đã nghiệm thu.

Không tự tuyên bố production ready.

Dừng lại sau Phase 16.1.

Không tự thực hiện Phase 16.2.

# Phase 16.2 — Backend Regression Testing & Business Logic Verification

## 1. Project Context

HRM V2 đã hoàn thành implementation từ Phase 0 đến Phase 15.11.

Người dùng xác nhận Phase 16.1 — Full Module Inventory Review đã hoàn thành.

Tiếp tục Phase 16.2 — Backend Regression Testing.

Sử dụng kết quả inventory, feature parity matrix, test coverage matrix và Master Regression Test Plan của Phase 16.1.

Không thực hiện lại Phase 16.1.

Không triển khai Phase 16.3 hoặc các Phase tiếp theo.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management đang ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Không triển khai Payroll.

## 2. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và cấu hình thực tế.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ chỉnh sửa HRM V2.

## 3. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-16-01-system-inventory-review.md.
- docs/migration/phase-16-02-readiness-review.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/system-acceptance-criteria.md.
- Báo cáo Phase 15.11.
- Các tài liệu nghiệp vụ liên quan đến module đang kiểm thử.

Xác minh tên file và đường dẫn thực tế.

Nếu đã có tài liệu tương đương, sử dụng tài liệu đó.

Không đọc lại toàn bộ source nhiều lần.

Không tạo tài liệu trùng lặp.

## 4. Pre-implementation Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file chưa được Git tracking.
- Kết quả Phase 16.1.
- Phase 16.2 readiness.
- Technical backlog.
- Các lỗi P0, P1, P2, P3.
- Các test đã tồn tại.
- Các test chưa được thực hiện.
- Các module chưa được xác minh.
- Các blocker từ Phase 14, 15 và 15.11.

Xác định phạm vi Backend Regression thực tế dựa trên inventory Phase 16.1.

Không tự giả định tất cả module đã được triển khai đầy đủ.

Không ghi đè các thay đổi hiện tại của người dùng.

## 5. Objectives

Mục tiêu:

1. Kiểm tra toàn bộ Backend HRM V2.
2. Xác minh Controller, Table, Entity, Service, Policy và Command.
3. Kiểm tra tính tương đương nghiệp vụ với HRM V1.
4. Phát hiện lỗi migration.
5. Phát hiện lỗi validation và xử lý dữ liệu.
6. Kiểm tra các Common Components.
7. Kiểm tra chất lượng test hiện có.
8. Bổ sung các regression tests còn thiếu.
9. Sửa các lỗi Backend đã được chứng minh.
10. Chạy toàn bộ test suite trong môi trường an toàn.
11. Cập nhật test coverage và technical backlog.
12. Chuẩn bị Phase 16.3 — Frontend & UI Regression.

Nguyên tắc:

- Business Parity First.
- Data Integrity First.
- Evidence-based Testing.
- Minimal Fixes.
- No Unnecessary Refactoring.
- No Production Data Mutation.

## 6. Test Environment Safety

Đây là yêu cầu bắt buộc trước khi chạy test.

Kiểm tra:

- phpunit.xml hoặc phpunit.xml.dist.
- tests/bootstrap.php.
- Application bootstrap.
- Datasource configuration.
- Environment variables.
- Default datasource.
- Test datasource.
- SQL Server datasource.
- External integrations.
- Fixtures configuration.
- Database fallback behavior.

Xác minh các tests có khả năng:

- Insert.
- Update.
- Delete.
- Truncate.
- Drop table.
- Create table.
- Chạy migrations.
- Gọi external services.
- Chạy commands.
- Đồng bộ công.

Không cho phép test fallback sang database hrm.

Không sử dụng credentials production cho test.

Nếu chưa có môi trường database test độc lập và an toàn:

- Chỉ chạy các test đã xác minh không ghi dữ liệu runtime.
- Sử dụng mock hoặc synthetic fixtures phù hợp.
- Báo cáo integration tests là BLOCKED hoặc NOT_TESTED.
- Chuẩn bị hướng dẫn cấu hình test datasource riêng.

Không tự tạo, import hoặc thay đổi database nếu chưa được người dùng phê duyệt.

Không sử dụng dữ liệu nhân viên thật trong fixtures.

Không hiển thị credentials trong logs hoặc báo cáo.

## 7. Checkpoint 16.2.A — Baseline Testing

Trước khi sửa source, thiết lập kết quả kiểm thử ban đầu.

Kiểm tra:

- PHP version.
- Composer platform requirements.
- PHPUnit version hiện tại.
- Autoload.
- Application bootstrap.
- PHP syntax.
- Test configuration.

Sử dụng các công cụ đã có trong project.

Không tự cài thêm dependencies.

Chạy các test an toàn hiện có.

Ghi nhận:

- Total tests.
- Total assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Incomplete.
- Warnings.
- Execution time.
- Peak memory nếu đo được.

Lưu baseline report trước khi sửa lỗi.

Đối với mỗi test failure, xác định:

- Test file.
- Test method.
- Error.
- Expected result.
- Actual result.
- Root cause nếu xác minh được.
- Related module.
- Severity.

Không sửa expected result chỉ để test PASS.

## 8. Checkpoint 16.2.B — System Core Regression

Kiểm thử toàn bộ System Core.

Phạm vi:

- Authentication.
- Authorization.
- Login.
- Logout.
- Session.
- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- AppController.
- Common APIs.

Kiểm tra:

- Đăng nhập hợp lệ.
- Đăng nhập không hợp lệ.
- Tài khoản không hoạt động.
- Session hết hạn.
- Người dùng chưa xác thực.
- Quyền truy cập module.
- Role-based permissions.
- User permission overrides.
- Duplicate user.
- Password handling.
- Audit fields.
- Validation.
- Error responses.

Kiểm tra các chức năng được kế thừa từ Application Starter có bị ảnh hưởng bởi migration không.

Không refactor lại authentication hoặc authorization architecture.

Chỉ sửa lỗi Backend có bằng chứng.

Security Audit chuyên sâu sẽ thực hiện tại Phase 16.5.

## 9. Common PHP Components

Kiểm thử các thành phần dùng chung thực tế.

Đặc biệt:

- AppController helpers.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- OptionService.
- OrgStructureHierarchyService.
- Employee Lookup backend.
- Date parsing helpers.
- Validation helpers.
- Audit helpers.
- Duplicate handling.
- JSON Response Contract.

Kiểm tra:

- Valid input.
- Invalid input.
- NULL.
- Empty string.
- Zero.
- Invalid ID.
- Missing field.
- Invalid date.
- Duplicate data.
- Unauthorized request.
- Exception handling.

Không làm mất giá trị 0 hợp lệ.

Không thay đổi signature hoặc response contract của Common nếu không thực sự cần thiết.

Nếu sửa Common, phải xác định và kiểm thử tất cả module bị ảnh hưởng.

Không tạo Common trùng lặp.

## 10. Controller Regression Standards

Áp dụng cho toàn bộ Controller trong phạm vi Phase 16.1.

Kiểm tra:

- HTTP methods.
- Authentication.
- Authorization.
- Route parameters.
- ID validation.
- Query parameters.
- Request validation.
- Search filters.
- Pagination.
- Sorting.
- Entity patching.
- Error handling.
- JSON response.
- HTTP status codes.
- Transaction handling.
- Exception propagation.

Đối với CRUD:

### Index và Search

- Load danh sách.
- Filter hợp lệ.
- Filter không hợp lệ.
- Empty result.
- Pagination.
- Sorting.
- Soft-deleted records.
- Data scope nếu có.

### Add

- Dữ liệu hợp lệ.
- Thiếu required fields.
- Duplicate data.
- Invalid references.
- Audit.
- Client giả mạo system-managed fields.

### Edit

- ID hợp lệ.
- ID không tồn tại.
- ID không hợp lệ.
- Partial payload.
- Bảo toàn fields không được gửi.
- Duplicate validation.
- Audit.
- Reference checks.

### Delete

- Xóa hợp lệ.
- Bản ghi không tồn tại.
- Bản ghi đã xóa.
- Reference checks.
- Soft delete hoặc hard delete đúng nghiệp vụ.
- Unauthorized request.

Không tự áp dụng cùng một nghiệp vụ CRUD cho tất cả module.

Đối chiếu behavior thực tế của từng module.

## 11. Table and Entity Regression

Review toàn bộ Table và Entity trong phạm vi kiểm thử.

Kiểm tra:

- Table name.
- Primary key.
- Associations.
- Foreign key mapping.
- Display field.
- Validation.
- RulesChecker nếu sử dụng.
- Entity accessibility.
- Timestamp behavior.
- Audit fields.
- Nullable fields.
- Default values.
- Datatypes.
- Decimal precision.
- Soft-delete conditions.
- Historical references.

Đặc biệt kiểm tra mass assignment.

Client không được tự chỉnh sửa:

- Primary key.
- Audit fields.
- System-managed fields.
- Soft-delete state.
- Các fields nghiệp vụ được bảo vệ.

Không tự thay đổi database schema.

Không tự thêm foreign keys hoặc unique constraints.

Database Integrity Audit chuyên sâu sẽ thực hiện tại Phase 16.4.

## 12. Checkpoint 16.2.C — Master Data Regression

Sử dụng module inventory Phase 16.1.

Kiểm thử toàn bộ Standard CRUD thực tế.

Bao gồm các module tương ứng nếu tồn tại:

- Ethnics.
- Religions.
- Educations.
- Regions.
- Departments.
- EmployeeTypes.
- EmployeeGroups.
- EmployeeLevels.
- Job Positions.
- Job Titles.
- LaborForms.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Address reference data.
- Các danh mục khác.

Kiểm tra:

- CRUD.
- Search.
- Validation.
- Duplicate code.
- Duplicate name theo nghiệp vụ.
- Reference checks.
- Audit.
- Soft delete.
- Historical lookup.
- Permissions.
- OptionService integration.

Kiểm tra dữ liệu đã xóa mềm có được phép tái sử dụng code hay không theo quy chuẩn thực tế.

Không tự thay đổi quy tắc uniqueness.

Tái sử dụng test patterns phù hợp.

Không tạo test giống nhau một cách máy móc nếu có thể dùng data providers hoặc shared test helpers phù hợp.

Không tạo Generic CRUD Engine.

## 13. Organization Management Regression

Kiểm thử:

- OrgStructures.
- OrgStructureHierarchyService.
- Organization hierarchy.
- Parent-child relationships.
- Descendant retrieval.
- Ancestor retrieval.
- Organization filtering.
- Employee organization mapping.

Các tình huống:

- Root organization.
- Child organization.
- Nhiều cấp đơn vị.
- Invalid parent.
- Self-parent.
- Hierarchy cycle.
- Missing parent.
- Deleted organization.
- Historical organization.

Bảo toàn nghiệp vụ V1 đã xác minh.

Không tự xóa hoặc sửa cơ cấu tổ chức thực tế.

Kiểm tra API cung cấp dữ liệu cho OrgStructureTree.

Phần kiểm thử giao diện Tree Dropdown sẽ thực hiện tại Phase 16.3.

## 14. Checkpoint 16.2.D — Employee Business Regression

Kiểm thử toàn bộ Backend liên quan:

- Employees.
- WorkHistories.
- Employee documents.
- Employee qualifications.
- Employee certificates.
- Rewards.
- Disciplines.
- Các module hồ sơ thực tế khác.

Đối với Employees:

- Thêm hồ sơ hợp lệ.
- Chỉnh sửa hồ sơ.
- Required fields.
- Duplicate employee code.
- Employee status.
- Ngày vào làm.
- Ngày nghỉ việc.
- Address mapping.
- Organization mapping.
- Position mapping.
- Attendance configuration mapping.
- Historical references.
- Audit.
- Transaction.

Đặc biệt kiểm tra việc lưu nhiều nhóm thông tin trong hồ sơ nhân viên.

Không ghi đè các fields thuộc nhóm khác khi request chỉ cập nhật một phần dữ liệu.

Không làm mất dữ liệu lịch sử.

## 15. WorkHistories Regression

Đây là nghiệp vụ trọng yếu của HRM.

Kiểm tra:

- Tạo quá trình công tác.
- Luân chuyển đơn vị.
- Thay đổi vị trí.
- Thay đổi chức danh.
- Thay đổi phương thức tính công.
- Thay đổi lịch làm việc.
- Ngày hiệu lực.
- Bản ghi tương lai.
- Nhiều bản ghi cùng ngày hiệu lực.
- Bản ghi đã xóa.
- Nhân viên không có WorkHistory.
- Historical lookup.

Đối chiếu chính xác quy tắc V1.

Kiểm tra transaction giữa Employees và WorkHistories nếu nghiệp vụ có ghi nhiều bảng.

Nếu một bước lưu thất bại, kiểm tra rollback trong phạm vi transaction đã xác định.

Không tự tạo thêm WorkHistory ngoài nghiệp vụ thực tế.

Không sử dụng thông tin hiện tại để thay thế dữ liệu lịch sử trái quy tắc V1.

## 16. Contract Management Regression

Kiểm thử các module thực tế:

- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Các danh mục hợp đồng liên quan.

Kiểm tra:

- Thêm hợp đồng.
- Chỉnh sửa hợp đồng.
- Required fields.
- Employee mapping.
- Contract type.
- Contract effective dates.
- Contract expiry date.
- Appendix relationships.
- Currency mapping.
- Salary-related fields.
- Decimal precision.
- Nullable fields.
- Audit.
- Soft delete.
- Transaction.
- Reference checks.

Đặc biệt kiểm tra việc cập nhật hợp đồng không làm mất thông tin phụ lục và dữ liệu lịch sử.

Không tự xây dựng nghiệp vụ tính lương.

Không tự thay đổi mức lương hoặc thông tin hợp đồng thật.

## 17. Checkpoint 16.2.E — Attendance Configuration Regression

Kiểm thử các module:

- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- Các cấu hình chấm công thực tế.

Kiểm tra:

- Business enums.
- Required fields.
- Shift time.
- Date.
- Time.
- DateTime.
- Giá trị 00:00.
- NULL.
- Zero.
- Ca qua ngày.
- Effective dates.
- Roster cycle.
- Chu kỳ nhiều tuần.
- Shift relationships.
- Attendance Grade relationships.
- Organization relationships.
- Audit.
- Validation.
- Transaction.
- Reference checks.

Không tự thay đổi công thức hoặc quy tắc cấu hình.

Không mặc định một ngày làm việc bằng 8 giờ.

Không mặc định thứ Bảy, Chủ nhật là ngày nghỉ.

Không mặc định mọi ca làm việc kết thúc trong cùng ngày.

## 18. LeaveDays, Overtimes and Duty Regression

Kiểm thử Backend của:

- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management nếu có.

Đặc biệt kiểm tra:

- Employee ID.
- LeaveType.
- Approver association.
- OvertimeTypeID1234 mapping.
- ShiftID.
- Date range.
- Time range.
- Trạng thái.
- Người duyệt.
- Số ngày.
- Số giờ.
- Số phút.
- Decimal precision.
- Ca qua ngày.
- Nullable values.
- Audit.
- Soft delete.
- Reference checks.

Kiểm tra các business rules đã xác minh từ V1.

Không tạo workflow phê duyệt mới.

Không tự tính hoặc trừ phép.

Không tự tạo tăng ca hoặc trực từ raw logs.

Không tự chạy tính công sau khi lưu dữ liệu nghiệp vụ.

## 19. Checkpoint 16.2.F — Attendance Pipeline Backend

Review và kiểm thử các Backend components đã triển khai tại Phase 14 và Phase 15.

Phạm vi:

- AttendanceLogs.
- Attendance Synchronization.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- Các Attendance Legacy Services.
- Các Commands liên quan.

Tái sử dụng test cases và Golden Dataset hiện có.

Không thực hiện lại toàn bộ Deep Algorithm Review Phase 15.11.

Tập trung kiểm thử hồi quy:

- Input validation.
- Service invocation.
- Data loading.
- Employee scope.
- Date boundaries.
- Output contract.
- Error propagation.
- Workdays integration.
- Persistence protection.
- Transaction.
- Idempotency.
- Runtime write guards.

Giữ nguyên pipeline thực tế đã xác minh.

Đặc biệt bảo toàn các quyết định an toàn của Phase 15 và Phase 15.11:

- Sử dụng đúng Workdays đã lưu.
- Bảo vệ dữ liệu bảng công đã tồn tại.
- Không tự suy đoán dữ liệu điều chỉnh thủ công.
- Không tự mở khóa chức năng ghi đè.
- Không chạy tính công thật trên database hrm.

Nghiệm thu nghiệp vụ chấm công V1/V2 chuyên sâu sẽ thực hiện tại Phase 16.6.

## 20. Service Regression

Kiểm kê các Services theo Phase 16.1.

Đối với mỗi Service:

- Public methods.
- Business responsibility.
- Input contract.
- Output contract.
- Dependencies.
- Exceptions.
- Side effects.
- Transaction boundaries.
- Consumer modules.

Kiểm thử:

- Valid input.
- Invalid input.
- Empty data.
- Missing references.
- Nullable values.
- Database exceptions.
- Business exceptions.
- Historical data.
- Boundary conditions.

Không mock chính business method đang cần kiểm chứng.

Chỉ mock dependency phù hợp.

Không tự viết lại Service để dễ test hơn nếu làm thay đổi kiến trúc hoặc nghiệp vụ.

## 21. CLI Command Regression

Kiểm thử các Command thực tế trong HRM V2.

Đặc biệt:

- Attendance synchronization commands.
- Workday-related commands.
- Attendance calculation commands.
- System setup commands.
- Các Commands nghiệp vụ khác.

Kiểm tra:

- Command registration.
- Help.
- Required arguments.
- Invalid arguments.
- Date range validation.
- Employee scope.
- Organization scope.
- Datasource checks.
- Error handling.
- Exit codes.
- Logging.
- Runtime protection.
- Dry-run safety nếu có.

Không chạy Command có side effects trên database hrm.

Không chạy đồng bộ SQL Server thật.

Không kích hoạt Windows Task Scheduler hoặc Cron.

Không cho CLI bỏ qua cơ chế an toàn đã áp dụng ở Controller.

## 22. Transaction and Error Regression

Kiểm tra các thao tác nhiều bảng hoặc nhiều bước nghiệp vụ.

Kiểm thử:

- Tất cả bước thành công.
- Một bước save thất bại.
- Database exception.
- Validation failure.
- Related record failure.
- Rollback.
- Partial batch failure nếu có.

Xác minh:

- Không trả success trước commit.
- Không bỏ qua save failure.
- Không ghi dữ liệu ngoài phạm vi.
- Không làm mất bản ghi hiện có khi bước tiếp theo thất bại.
- Không tuyên bố rollback toàn bộ nếu chỉ rollback một batch.

Chỉ kiểm thử ghi dữ liệu trên môi trường test đã được xác minh an toàn.

## 23. API Response Consistency

Review JSON Response Contract hiện hành của HRM V2.

Kiểm tra:

- Success response.
- Validation response.
- Not-found response.
- Unauthorized response.
- Forbidden response.
- Duplicate response.
- Database error response.
- Business error response.

Đối chiếu AppController helpers và các module đã nghiệm thu.

Không tự tạo response format mới.

Không thay đổi API contract làm hỏng frontend hiện tại.

Không expose:

- Stack traces.
- SQL statements chứa dữ liệu nhạy cảm.
- Database credentials.
- Employee private information không cần thiết.

Nếu phát hiện response không đồng nhất, xác định ảnh hưởng trước khi sửa.

## 24. Test Quality Review

Kiểm tra chất lượng các regression tests.

Phát hiện:

- Test chỉ kiểm tra HTTP 200.
- Test chỉ kiểm tra success = true.
- Test không kiểm tra dữ liệu lưu.
- Test không kiểm tra dữ liệu ngoài phạm vi.
- Test không kiểm tra authorization.
- Test mock chính method cần kiểm thử.
- Test phụ thuộc thứ tự chạy.
- Test phụ thuộc dữ liệu thật.
- Test không có assertion meaningful.
- Test tự tạo expected result từ implementation V2.

Bổ sung tests còn thiếu dựa trên rủi ro thực tế.

Ưu tiên:

- P0/P1 issues.
- Historical data.
- Business calculations.
- Persistence.
- Validation.
- Authorization.
- Common components.
- Transaction.

Không đặt mục tiêu số lượng test hoặc coverage phần trăm một cách hình thức.

Nếu môi trường không hỗ trợ coverage tools, ghi NOT_TESTED đối với chỉ số coverage tương ứng.

## 25. Bug Fix Policy

Phân loại findings:

- MIGRATION_BUG.
- BACKEND_BUG.
- VALIDATION_BUG.
- SECURITY_RISK.
- DATA_INTEGRITY_RISK.
- TEST_COVERAGE_GAP.
- LEGACY_BEHAVIOR.
- NEEDS_BUSINESS_CONFIRMATION.
- NEEDS_APPROVAL.

Severity:

- P0 — Critical.
- P1 — High.
- P2 — Medium.
- P3 — Low.

Đối với lỗi đã chứng minh:

1. Xác định root cause.
2. Ghi source reference.
3. Tạo hoặc bổ sung regression test.
4. Sửa lỗi tối thiểu.
5. Chạy lại test liên quan.
6. Chạy regression các modules bị ảnh hưởng.
7. Cập nhật technical backlog.

Được phép sửa lỗi migration và lỗi Backend rõ ràng trong phạm vi HRM V2.

Không tự thay đổi nghiệp vụ V1 chưa được người dùng xác nhận.

Không tự thay đổi công thức tính công.

Không tự sửa database schema.

Không refactor diện rộng.

Các vấn đề cần quyết định nghiệp vụ hoặc thay đổi kiến trúc phải ghi NEEDS_BUSINESS_CONFIRMATION hoặc NEEDS_APPROVAL.

## 26. Checkpoint 16.2.G — Final Backend Regression

Sau khi hoàn thành các nhóm kiểm thử:

Chạy lại toàn bộ test suite đã xác minh an toàn.

So sánh baseline trước và sau.

Báo cáo:

- Total tests.
- Total assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Incomplete.
- Warnings.
- Execution time.
- Peak memory nếu đo được.

Kiểm tra:

- PHP syntax.
- Autoload.
- Controller changes.
- Service changes.
- Model changes.
- Policy changes.
- Command changes.
- Test changes.
- git diff --check.

Nếu sửa Common, chạy lại toàn bộ tests của các consumer liên quan.

Không coi toàn bộ Backend đã VERIFIED nếu integration tests quan trọng chưa được thực hiện.

Không đánh dấu PASS cho test chưa chạy.

## 27. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-02-backend-regression-review.md.
- docs/testing/backend-regression-baseline.md.
- docs/testing/backend-regression-report.md.
- docs/testing/backend-regression-findings.md.
- docs/migration/phase-16-03-readiness-review.md.

Cập nhật:

- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/master-regression-test-plan.md.

Nếu đã có tài liệu tương đương, cập nhật tài liệu hiện có.

Không tạo tài liệu trùng lặp.

Mỗi finding phải có evidence và source reference.

Không ghi thông tin nhân viên thật hoặc credentials.

## 28. Execution Strategy and Resume

Thực hiện tuần tự:

### 16.2.A — Baseline

- Test environment safety.
- Existing test baseline.
- Initial failures.

### 16.2.B — System Core

- Authentication.
- Authorization.
- System modules.
- Common PHP components.

### 16.2.C — Master Data

- Standard CRUD.
- Organization hierarchy.
- OptionService.
- Table và Entity regression.

### 16.2.D — Employee and Contracts

- Employees.
- WorkHistories.
- Employee records.
- Contracts.
- AppendixContracts.
- Historical data.

### 16.2.E — Attendance Configuration and Business CRUD

- Shifts.
- AttGrades.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty Management.

### 16.2.F — Services and Attendance Backend

- AttendanceLogs.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- Services.
- Commands.
- Transactions.
- API responses.

### 16.2.G — Final Regression

- Test quality.
- Fix verification.
- Full safe regression.
- Documentation.
- Phase 16.3 readiness.

Cập nhật checkpoint ngay sau mỗi nhóm.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại những checkpoint đã hoàn thành và có bằng chứng.

Hạn chế chạy nhiều subagents song song.

## 29. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 16.1.
- Không thay đổi database schema.
- Không import lại database.
- Không tự chạy SQL patches.
- Không tự cấp quyền.
- Không ghi dữ liệu test vào database hrm.
- Không chỉnh sửa dữ liệu nhân viên thật.
- Không chỉnh sửa Workdays thật.
- Không chỉnh sửa Attendances thật.
- Không tự mở khóa ghi đè bảng công.
- Không chạy tính công thật.
- Không chạy đồng bộ SQL Server thật.
- Không chạy Scheduler.
- Không tự thay đổi thuật toán tính công.
- Không tự thay đổi business rules chưa xác nhận.
- Không nâng cấp dependencies.
- Không tạo Shared Core Plugin.
- Không refactor diện rộng.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Phase 16.2 chỉ tập trung Backend Regression.

Không thực hiện Frontend UI Refinement hoặc browser acceptance toàn diện.

Các lỗi Backend ảnh hưởng trực tiếp đến giao diện được phép sửa nếu đã xác minh.

## 30. Final Report

Báo cáo theo các nhóm:

### A. Baseline

- Kết quả test trước khi sửa.
- Môi trường kiểm thử.
- Datasource isolation.
- Các hạn chế kiểm thử.

### B. Module Regression

Đối với mỗi module:

- Module name.
- Implementation status.
- Backend verification status.
- Tests executed.
- Tests passed.
- Tests failed.
- Findings.
- Fixes.
- Remaining issues.

### C. Findings

- P0.
- P1.
- P2.
- P3.
- Root causes.
- Evidence.
- Fixed issues.
- Unresolved issues.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

### D. Source Changes

- Files created.
- Files modified.
- Common components affected.
- Business rules preserved.
- Regression tests added.

### E. Final Testing

- Tests trước và sau.
- Assertions.
- Failures.
- Errors.
- Skipped.
- Integration tests.
- Tests chưa thực hiện.
- Actual verification coverage.

### F. Readiness

- System Core readiness.
- Master Data readiness.
- Employee Management readiness.
- Contract Management readiness.
- Attendance Backend readiness.
- Production write blockers.
- Technical backlog.
- Điều kiện bắt đầu Phase 16.3.

Phân biệt:

- IMPLEMENTED.
- VERIFIED.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- FAILED.
- BLOCKED.

Chỉ đánh dấu READY_FOR_PHASE_16_3 khi đã hoàn thành phạm vi kiểm thử Backend có thể thực hiện an toàn và không còn blocker ngăn cản Frontend Regression.

Nếu còn test chưa chạy hoặc production blockers, phải ghi rõ.

Không tự tuyên bố production ready.

Dừng lại sau Phase 16.2.

Không tự chuyển sang Phase 16.3.

# Phase 16.3 — Frontend & UI Regression

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Người dùng xác nhận đã hoàn thành:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.

Tiếp tục Phase 16.3 — Frontend & UI Regression.

Sử dụng kết quả inventory, feature parity matrix, master regression test plan và backend regression report đã có.

Không thực hiện lại Phase 16.1 hoặc Phase 16.2.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management đang ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Không triển khai Payroll.

## 2. Objectives

Mục tiêu:

1. Kiểm tra toàn bộ giao diện HRM V2.
2. Kiểm tra tính đồng nhất giữa các màn hình.
3. Rà soát Common JavaScript và Common CSS.
4. Kiểm tra jqxWidgets integration.
5. Kiểm tra Form Binding và Serialization.
6. Kiểm tra Modal lifecycle.
7. Kiểm tra OrgStructureTree và Employee Lookup.
8. Kiểm tra các màn hình Full-page Form.
9. Kiểm tra giao diện Workday Analysis và Attendances.
10. Kiểm tra frontend authorization.
11. Kiểm tra loading, validation và error handling.
12. Phát hiện lỗi JavaScript và CSS.
13. Sửa các lỗi UI đã được chứng minh.
14. Thực hiện browser regression tests.
15. Chuẩn bị Phase 16.4.

Nguyên tắc:

- UI Consistency First.
- Business Parity First.
- Common Reuse First.
- Evidence-based Fixes.
- Minimal Refactoring.
- No Production Data Mutation.

Không thiết kế lại toàn bộ UI.

Không thay đổi UI theme.

Không thay đổi nghiệp vụ đã nghiệm thu.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn thực tế.

Chỉ chỉnh sửa HRM V2.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Không ghi dữ liệu kiểm thử vào database hrm.

## 4. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/organization-tree-standard.md.
- docs/migration/phase-11-09-org-roster-ui-refinement.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-16-01-system-inventory-review.md.
- docs/migration/phase-16-02-backend-regression-review.md.
- docs/migration/phase-16-03-readiness-review.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/ui-regression-checklist.md.
- docs/testing/backend-regression-report.md.
- docs/testing/system-acceptance-criteria.md.

Xác minh tên và đường dẫn tài liệu thực tế.

Sử dụng tài liệu tương đương nếu đã có.

Không tạo tài liệu trùng lặp.

## 5. Pre-implementation Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file mới chưa được Git tracking.
- Báo cáo Phase 16.2.
- Kết quả PHPUnit gần nhất.
- Frontend findings từ Phase 16.1 và 16.2.
- Technical backlog.
- Các blocker.

Xác định:

- Danh sách màn hình đã triển khai.
- Danh sách màn hình chưa nghiệm thu.
- Các Common Components đang được sử dụng.
- Các Common có nhiều consumer.
- Các UI bugs đã biết.
- Các lỗi JavaScript đã biết.
- Browser test infrastructure hiện có.

Không tự giả định mọi màn hình đã đạt chuẩn UI.

Không ghi đè thay đổi hiện tại.

## 6. Checkpoint 16.3.A — Frontend Architecture and Baseline

Kiểm kê frontend thực tế:

- templates/.
- templates/element/.
- templates/layout/.
- webroot/js/.
- webroot/css/.
- Common JavaScript.
- Common CSS.
- Vendor libraries.
- UI theme.
- Menu.
- Layout.
- Browser tests.

Xác minh phiên bản thư viện đang sử dụng:

- jQuery.
- jQuery UI.
- jqxWidgets.
- Bootstrap.
- Axios.
- Moment.js.
- PNotify.
- SweetAlert2 nếu có.
- Các thư viện thực tế khác.

Không nâng cấp dependencies.

Không thêm frontend framework mới.

Không chuyển sang React, Vue hoặc Angular.

Không thay đổi Pcoded UI theme.

Kiểm tra:

- JavaScript syntax.
- Script load order.
- CSS load order.
- Duplicate library loading.
- Missing assets.
- JavaScript console errors.
- Network errors.
- Common initialization.

Lưu baseline frontend findings trước khi sửa.

## 7. Screen Inventory and UI Classification

Sử dụng screen inventory Phase 16.1.

Đối với mỗi màn hình ghi:

- Module.
- URL.
- Template.
- JavaScript.
- CSS.
- UI pattern.
- Grid type.
- Filter controls.
- Form type.
- Common dependencies.
- Permission dependencies.
- Browser test status.
- Known issues.

Phân loại:

- Standard CRUD.
- Business CRUD.
- Full-page Form.
- Master–Detail.
- Configuration.
- Report.
- Read-only Grid.
- Attendance Matrix.
- System Administration.

Không ép các màn hình có nghiệp vụ khác nhau sử dụng cùng một pattern.

Không tự tạo màn hình ngoài scope.

## 8. Checkpoint 16.3.B — Common JavaScript Review

Rà soát các Common thực tế:

- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- OrgStructureTree.
- Employee Lookup.
- Common Modal.
- Common Notification.
- Common Date Control.
- Common DateTime Control.
- Common Time Control.

Đối với mỗi Common:

- Public methods.
- Input contract.
- Output contract.
- Default options.
- Initialization.
- Event registration.
- Event cleanup.
- Reset.
- Destroy.
- Consumer modules.
- Error handling.

Kiểm tra:

- Duplicate implementations.
- Duplicate event handlers.
- Multiple initialization.
- Global variable conflicts.
- Function name conflicts.
- Memory leaks.
- Detached DOM references.
- Stale widget state.
- Incorrect selector scope.
- Repeated AJAX requests.
- Unsupported API usage.

Không tạo Common mới nếu implementation hiện tại đã đáp ứng.

Nếu phát hiện lỗi Common:

1. Xác định root cause.
2. Liệt kê consumer bị ảnh hưởng.
3. Tạo test tái hiện.
4. Sửa lỗi tối thiểu tại Common.
5. Kiểm thử lại tất cả consumer liên quan.

Không sửa riêng từng module nếu lỗi thực sự xuất phát từ Common.

Không refactor toàn bộ frontend chỉ vì khác biệt coding style.

## 9. JqxCommon Regression

Kiểm tra toàn bộ controls dùng chung thực tế:

- jqxDropDownList.
- jqxComboBox.
- jqxDateTimeInput.
- jqxNumberInput.
- jqxCheckBox.
- Các jqxWidgets khác đang sử dụng.

Kiểm tra:

- Initialization.
- Data source.
- displayMember.
- valueMember.
- Selected value.
- Multiple selection.
- Empty values.
- Clear selection.
- Reset.
- Disabled state.
- Read-only state.
- Required validation.
- Change event.
- Edit binding.
- Add initialization.
- Destroy.
- Width.
- Height.

Không hiển thị null, undefined hoặc -1 như giá trị nghiệp vụ trên UI.

Bảo toàn sự khác biệt giữa NULL, 0 và empty string theo schema.

Không tự gán giá trị mặc định nếu nghiệp vụ không yêu cầu.

Không gọi API lookup nhiều lần không cần thiết.

Không thay đổi OptionService contract ngoài phạm vi lỗi đã xác minh.

## 10. Date, DateTime and Time Controls

Kiểm tra tất cả module đang sử dụng ngày giờ.

DATE:

- Sử dụng JqxCommon.initDate theo quy chuẩn hiện hành.
- Hiển thị dd/MM/yyyy.
- Binding chính xác.
- Clear và reset chính xác.
- Bảo toàn giá trị nullable.

DATETIME:

- Bảo toàn ngày và giờ.
- Không mất phần giờ khi Edit.
- Không tự chuyển về 00:00:00.
- Bảo toàn giây nếu nghiệp vụ sử dụng.

TIME:

- Sử dụng Common Time Control.
- Bảo toàn HH:mm hoặc HH:mm:ss.
- Không tự thêm ngày hiện tại.
- Bảo toàn 00:00.

Kiểm tra:

- Invalid date.
- Invalid time.
- Leap year.
- End of month.
- End of year.
- Date range.
- Overnight time.
- Empty value.
- NULL.
- Zero.
- Timezone.

Không thay đổi nghiệp vụ xử lý thời gian của Attendance Engine.

Chỉ sửa lỗi presentation, binding hoặc serialization đã xác minh.

## 11. FormCommon and Data-field Binding

Kiểm tra toàn bộ form sử dụng data-field.

Đối chiếu:

- Text inputs.
- Textarea.
- Select.
- jqxDropDownList.
- jqxComboBox.
- Date.
- DateTime.
- Time.
- Numeric controls.
- Checkbox.
- Radio.
- OrgStructureTree.
- Employee Lookup.

Kiểm tra:

- Form initialization.
- Model-to-form binding.
- Form-to-request serialization.
- Reset.
- Clear.
- Add mode.
- Edit mode.
- Read-only fields.
- Disabled fields.
- Partial payload.
- Nullable values.
- Validation.
- Duplicate keys.

Không tạo hidden input dư thừa cho controls đã hỗ trợ data-field.

Không serialize cùng một field nhiều lần.

Không gửi audit fields hoặc system-managed fields không cần thiết.

Không vô tình chuyển missing field thành NULL hoặc 0.

Đặc biệt với Employees và Contracts:

- Không làm mất dữ liệu thuộc tab khác.
- Không reset field chưa được load.
- Không ghi đè field ngoài phạm vi chỉnh sửa.

## 12. FormSearch Regression

Kiểm tra bộ lọc tìm kiếm của tất cả màn hình.

Yêu cầu:

- Filter bố trí ngang.
- Control height đồng nhất.
- Width 100% trong column phù hợp.
- Search button.
- Reset button.
- Enter key behavior nếu có.
- Date range validation.
- Dropdown binding.
- Multiple selection.
- Clear filters.
- Pagination reset khi thay đổi filter.
- Loading.
- Empty results.

Kiểm tra request payload thực tế.

Không gửi sai Employee ID, Organization ID hoặc các enum nghiệp vụ.

Không biến một bộ lọc rỗng thành thao tác tính công toàn bộ nhân viên.

Không tự thay đổi search semantics của Backend.

Kiểm tra race condition:

- Request cũ hoàn thành sau request mới.
- Filter bị thay đổi trong lúc đang tải.
- Người dùng click tìm kiếm nhiều lần.

Không để response cũ ghi đè kết quả mới.

## 13. GridCommon and GridLayout Regression

Kiểm tra tất cả màn hình jqxGrid.

Yêu cầu:

- Cột Thao tác nằm đầu Grid nếu nghiệp vụ có action.
- Pinned action column nếu phù hợp.
- Header rõ ràng.
- Column widths hợp lý.
- Pagination.
- Sorting.
- Filtering.
- Loading.
- Empty state.
- Horizontal scroll.
- Vertical scroll.
- Resize.
- Refresh.
- Row selection.
- Data binding.
- Column formatting.

Kiểm tra:

- Grid trong Card.
- Grid trong Tabs.
- Grid trong Modal.
- Grid khi Sidebar đóng hoặc mở.
- Grid khi thay đổi kích thước cửa sổ.
- Grid có nhiều cột.
- Grid có nhiều dữ liệu.
- Grid có dữ liệu rỗng.
- Grid có giá trị NULL.

Không để Grid bị tràn Card.

Không để Grid đè lên Footer.

Không xuất hiện horizontal scrollbar toàn bộ trang một cách không cần thiết.

Đối với matrix hoặc bảng công nhiều cột, sử dụng horizontal scroll tại vùng Grid phù hợp.

Không destroy và tạo lại toàn bộ Grid nếu chỉ cần refresh dữ liệu và Common hiện tại hỗ trợ.

Không làm mất filter, sorting hoặc page hiện tại ngoài semantics đã thống nhất.

## 14. Common Modal Lifecycle

Kiểm tra tất cả Modal Popup.

Đặc biệt:

- Open.
- shown.bs.modal.
- Data loading.
- Widget initialization.
- Form binding.
- Submit.
- Error handling.
- Close.
- hidden.bs.modal.
- Cleanup.
- Reopen.

Kiểm tra các lỗi:

- Duplicate event registration.
- Duplicate submit.
- Modal mở lại còn dữ liệu cũ.
- Add mode giữ ID của Edit mode.
- Edit mode không load đúng record.
- Dropdown không reset.
- Date control không reset.
- Validation message không reset.
- Backdrop bị tồn tại.
- Modal body bị khóa scroll.
- Modal footer che nội dung.
- Widget container bị lệch.

Kiểm tra nhiều lần mở và đóng cùng một Modal.

Không globally disable Bootstrap focus management chỉ để sửa một Dropdown.

Không dùng setTimeout tùy tiện để che giấu lỗi lifecycle.

Chỉ sử dụng delay nếu có lý do kỹ thuật và đảm bảo không gây race condition.

## 15. OrgStructureTree Regression

Áp dụng kết quả sửa Phase 11.9.

Kiểm tra tất cả consumer thực tế.

Đặc biệt:

- Employees.
- OrgStructures.
- WorkHistories.
- OrgRosters.
- LeaveDays nếu sử dụng.
- Overtimes nếu sử dụng.
- Duty Management nếu sử dụng.
- Workday Analysis.
- Attendances.

Kiểm tra Single Selection:

- Chọn một đơn vị.
- Binding đúng ID.
- Clear.
- Search.
- Edit binding.
- Add reset.

Kiểm tra Multiple Selection:

- Chọn nhiều đơn vị.
- Check All.
- Uncheck All.
- Cascading checkbox.
- Indeterminate state.
- Descendants.
- Search.
- Clear selection.
- Request serialization.

Không nhầm descendant filtering với việc lưu toàn bộ descendants vào field chỉ lưu một ID.

Kiểm tra Dropdown positioning:

- Hiển thị ngay gần trigger.
- Không lệch tọa độ.
- Không bị cắt bởi modal-body.
- Không đè Footer.
- Không tràn viewport.
- Reposition hoặc close phù hợp khi scroll.
- Reposition hoặc close phù hợp khi resize.
- Không xung đột z-index.
- Dropdown có vùng cuộn riêng khi dữ liệu dài.

Kiểm tra trong các Modal có chiều cao lớn như OrgRosters.

Không làm hỏng kết quả sửa lỗi Phase 11.9.

## 16. Employee Lookup Regression

Kiểm tra Employee Lookup dùng chung.

Yêu cầu:

- Tìm kiếm theo mã nhân viên.
- Tìm kiếm theo họ tên.
- Hiển thị đúng mã và tên.
- Binding đúng Employee ID.
- Clear selection.
- Reset.
- Edit binding.
- Historical employees.
- Loading state.
- Empty results.
- Error handling.

Kiểm tra:

- Tìm kiếm liên tục.
- Response trả về không đúng thứ tự.
- Đóng Modal khi request chưa hoàn thành.
- Mở lại Modal.
- Nhân viên đã nghỉ việc trong dữ liệu lịch sử.
- Nhân viên không tồn tại.

Không tải toàn bộ hồ sơ nhân viên cho Dropdown.

Không hiển thị thông tin nhạy cảm không cần thiết.

Không tạo API Employee Lookup riêng cho mỗi module.

## 17. Checkpoint 16.3.C — Standard CRUD UI Regression

Sử dụng Ethnics làm reference.

Kiểm thử toàn bộ Standard CRUD trong screen inventory.

Kiểm tra:

- Page Header.
- Breadcrumb.
- CRUD Toolbar.
- Search Panel.
- Add button.
- Action Column.
- Edit button.
- Delete button.
- Pagination.
- Modal Add.
- Modal Edit.
- Delete confirmation.
- Validation.
- Notification.
- Permission-based actions.

Kiểm tra giao diện đồng nhất giữa các danh mục.

Không để mỗi danh mục có một implementation CRUD khác nhau nếu Common hiện tại đáp ứng.

Không thay đổi các chức năng CRUD Backend đã nghiệm thu.

Không tạo Generic CRUD Engine.

## 18. Common CSS and Layout Review

Kiểm tra Common CSS thực tế, bao gồm các file như:

- webroot/css/common/custom.css.
- webroot/css/common/controls.css.

Xác minh đường dẫn trước khi sửa.

Kiểm tra:

- Card padding.
- Modal padding.
- Form spacing.
- Grid spacing.
- Label alignment.
- Input height.
- Dropdown height.
- Button alignment.
- Header layout.
- Footer layout.
- Breadcrumb.
- Font size.
- Icon consistency.
- Responsive behavior.

Không tạo nhiều CSS rules trùng lặp giữa các module.

Không lạm dụng !important.

Không thay đổi CSS global gây ảnh hưởng module khác.

Nếu sửa Common CSS, kiểm tra tất cả nhóm màn hình bị ảnh hưởng.

Ưu tiên sửa root cause.

Không chỉ tăng z-index để xử lý mọi lỗi Dropdown.

## 19. Checkpoint 16.3.D — Employees Full-page Form

Kiểm tra toàn bộ màn hình Employees.

Bao gồm:

- Danh sách nhân viên.
- Bộ lọc.
- Grid.
- Full-page Add.
- Full-page Edit.
- Tất cả các tab hồ sơ thực tế.
- Employee profile information.
- Địa chỉ.
- Cơ cấu tổ chức.
- Quá trình công tác.
- Các danh mục liên quan.
- Các nhóm thông tin khác.

Kiểm tra:

- Tab navigation.
- Active tab.
- Binding khi chuyển tab.
- Các controls không bị khởi tạo trùng.
- Dữ liệu không bị reset ngoài ý muốn.
- Validation đúng nhóm thông tin.
- Validation error khi field nằm ở tab khác.
- Save.
- Cancel.
- Return to list.
- Loading.
- Full-page layout.
- Responsive behavior.

Không thay đổi số lượng hoặc nội dung tab đã thống nhất nếu không phát hiện lỗi thực tế.

Không ép hồ sơ nhân viên phức tạp vào Modal Popup.

Không làm mất dữ liệu thuộc tab chưa được chỉnh sửa.

## 20. WorkHistories and Employee Records UI

Kiểm tra các màn hình:

- WorkHistories.
- EmployeeQualifications.
- EmployeeCertificates.
- EmployeeBankAccounts.
- EmployeeDocumentRequests.
- Rewards.
- Disciplines.
- Các module thực tế khác.

Kiểm tra:

- Employee Lookup.
- Organization selection.
- Date controls.
- Effective dates.
- Modal Add/Edit.
- Grid.
- Historical display.
- Lookup values.
- Audit display nếu có.
- Validation.
- Permission-based actions.

Không tự gộp các nghiệp vụ độc lập vào một màn hình.

Không sử dụng thông tin hiện tại của Employees để thay thế dữ liệu lịch sử trên UI nếu nghiệp vụ yêu cầu historical context.

## 21. Contracts and AppendixContracts UI

Kiểm tra toàn bộ màn hình Contracts.

Bảo toàn cấu trúc Full-page Form và các nhóm thông tin đã thống nhất.

Kiểm tra:

- Danh sách hợp đồng.
- Bộ lọc.
- Full-page Add.
- Full-page Edit.
- Các tab thực tế.
- Thông tin chung.
- Thông tin lương.
- Currency Dropdown.
- SalaryRank và SalaryRankDetails.
- AppendixContracts.
- Date range.
- Numeric precision.
- Save behavior.
- Validation.
- Permission-based actions.

Kiểm tra Master–Detail:

- Phụ lục thuộc đúng hợp đồng.
- Chọn đúng parent ID.
- Thêm phụ lục.
- Sửa phụ lục.
- Xóa phụ lục theo nghiệp vụ.
- Refresh danh sách phụ lục.
- Không hiển thị sai phụ lục của hợp đồng khác.

Không tự sinh số hợp đồng.

Không tự điền mức lương ngoài nghiệp vụ đã xác minh.

Không triển khai Payroll.

## 22. Checkpoint 16.3.E — Attendance Business UI

Kiểm tra các màn hình thực tế:

- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management nếu có.

Kiểm tra:

- Bộ lọc.
- Action Column.
- Modal layout.
- Form controls.
- Numeric fields.
- DATE.
- TIME.
- DATETIME.
- Effective dates.
- Employee Lookup.
- OrgStructureTree.
- Shift Dropdown.
- Business enum labels.
- Add/Edit binding.
- Validation.
- Reset.
- Save.
- Delete confirmation.

Đặc biệt:

- Ca qua ngày.
- Giờ 00:00.
- Giá trị nullable.
- Số công thập phân.
- Đơn vị giờ và phút.
- Chu kỳ nhiều tuần.
- Thời gian hiệu lực của lịch làm việc đơn vị.

Không làm thay đổi giá trị nghiệp vụ khi format UI.

Không chuyển đổi sai giờ thành phút hoặc phút thành giờ.

## 23. Workday Analysis UI

Kiểm tra màn hình Workday Analysis đã triển khai.

Sử dụng nghiệp vụ và output contract thực tế của Phase 14.

Kiểm tra:

- Page load.
- Date range.
- Employee selection.
- Organization selection.
- Filter validation.
- Search hoặc Analyze action.
- Grid.
- Loading state.
- Empty state.
- Error state.
- Detail view nếu có.
- Raw logs display nếu có.
- Workdays display.
- Date/time formatting.
- Historical context.

Không tự phân tích lại hoặc ghi Workdays khi người dùng chỉ thực hiện thao tác đọc nếu nghiệp vụ không quy định.

Không dùng giờ theo lịch làm việc thay thế giờ chấm công thực tế.

Không hiển thị giá trị 0 khi dữ liệu thực tế là NULL hoặc chưa xác định, trừ khi nghiệp vụ đã quy định.

Không tạo Analysis Engine mới tại frontend.

## 24. Attendances UI

Kiểm tra màn hình Attendances theo kết quả Phase 15 và Phase 15.11.

Bảo toàn dạng bảng công thực tế.

Nếu sử dụng Matrix:

- Cột thông tin nhân viên.
- Cột theo ngày.
- Ngày và thứ.
- Ký hiệu công.
- Các cột tổng hợp.
- Horizontal scroll.
- Pinned columns nếu phù hợp.
- Column groups nếu có.
- Header alignment.

Kiểm tra:

- Filter kỳ công.
- Filter khoảng ngày.
- Employee Lookup.
- OrgStructureTree.
- Search.
- Grid refresh.
- Detail view.
- Export nếu có.
- Loading.
- Error handling.

Không tự chuyển Matrix sang bảng phẳng.

Không tự tính lại công tại JavaScript.

Không dùng dữ liệu đã format để thực hiện phép tính nghiệp vụ.

Không tự thay đổi công thức hoặc thuật toán CalculateAttendance.

## 25. Calculate Attendance UI Safety

Kiểm tra nút Tính công và Popup xác nhận nếu có.

Kiểm tra:

- Permission.
- Date range.
- Employee scope.
- Organization scope.
- Required fields.
- Confirmation.
- Loading.
- Double submit.
- Request payload.
- Error response.
- Blocked response.
- Partial failure.
- Grid refresh.

Đặc biệt bảo toàn các quyết định an toàn Phase 15.11:

- Không tự mở khóa ghi đè bảng công.
- Không bỏ qua runtime write guards.
- Không tự xác nhận ghi đè.
- Không giả lập kết quả tính công thành công.
- Không hiển thị progress 100% nếu chưa có kết quả thực tế.
- Không retry tự động thao tác ghi nếu chưa xác minh idempotency.

Chỉ dùng mock API hoặc datasource test độc lập để kiểm thử thao tác ghi.

Không click thực hiện tính công thật trên runtime hrm.

## 26. Loading, Notification and Error Handling

Kiểm tra toàn bộ màn hình:

- Loading indicator.
- Button loading.
- Disable button khi request đang xử lý.
- Success notification.
- Validation errors.
- Business errors.
- Unauthorized response.
- Forbidden response.
- Session expiration.
- Server error.
- Network error.
- Timeout.
- Empty state.

Khi save thành công:

- Hiển thị thông báo phù hợp.
- Đóng Modal nếu đúng nghiệp vụ.
- Refresh dữ liệu cần thiết.

Khi save thất bại:

- Không đóng Modal.
- Không làm mất dữ liệu đã nhập.
- Reset loading state.
- Hiển thị lỗi rõ ràng.

Không báo thành công trước khi server trả kết quả thành công.

Không tự retry các thao tác ghi có nguy cơ tạo dữ liệu trùng.

Không hiển thị stack trace hoặc SQL errors trực tiếp cho người dùng.

## 27. Frontend Permission and Security

Kiểm tra:

- Menu visibility.
- Toolbar permissions.
- Add button.
- Edit button.
- Delete button.
- Export button.
- Calculate button.
- Detail actions.
- Read-only state.
- Unauthorized API response.

Đối chiếu permission contract Backend.

Frontend chỉ hỗ trợ hiển thị quyền, không thay thế server-side authorization.

Kiểm tra các nguy cơ rõ ràng:

- Unescaped HTML.
- XSS trong Grid cell renderers.
- XSS trong Tooltip.
- XSS trong notification.
- User-provided values được nối trực tiếp vào HTML.
- CSRF token khi gửi request ghi.
- Sensitive data trong console.log.
- Credentials trong JavaScript.
- Debug information trong UI.

Nếu phát hiện security finding, sửa tối thiểu trong phạm vi Frontend nếu có đủ bằng chứng.

Security Audit toàn diện sẽ thực hiện tại Phase 16.5.

## 28. Checkpoint 16.3.F — Browser Regression

Sử dụng browser test infrastructure hiện có.

Không tự cài thêm framework kiểm thử nếu chưa được phép.

Nếu có Playwright, Selenium, Chrome automation hoặc browser test helpers hiện có, ưu tiên tái sử dụng.

Kiểm thử thực tế các nhóm màn hình:

- Login.
- System administration.
- Standard CRUD.
- Business CRUD.
- Employees Full-page Form.
- Contracts Full-page Form.
- OrgStructureTree.
- Employee Lookup.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty Management.
- Workday Analysis.
- Attendances.

Đối với mỗi nhóm, kiểm tra:

- Page load.
- Console errors.
- Network errors.
- Filter behavior.
- Grid behavior.
- Modal behavior.
- Form binding.
- Reset.
- Validation.
- Loading.
- Permission-based UI.
- Layout.

Thực hiện browser tests với viewport phù hợp:

- 1280 x 720.
- 1366 x 768.
- 1440 x 900.
- 1920 x 1080.
- Kích thước nhỏ hơn để kiểm tra responsive cơ bản nếu phù hợp.

Ưu tiên môi trường desktop của phần mềm nghiệp vụ.

Không tự xây dựng lại toàn bộ giao diện mobile.

Nếu không có browser automation, ghi BLOCKED hoặc NOT_TESTED và tạo manual acceptance checklist.

Không đánh dấu browser test PASS chỉ dựa trên static code review.

## 29. Browser Test Environment Safety

Trước khi chạy browser tests:

- Xác minh URL môi trường test.
- Xác minh datasource Backend.
- Xác minh test authentication.
- Xác minh API mocks nếu có.
- Xác minh các endpoints có khả năng ghi dữ liệu.
- Xác minh không gọi external integrations thật.

Chỉ thực hiện thao tác ghi trên:

- Mock API.
- Synthetic fixtures.
- Datasource test độc lập đã xác minh.

Không thêm, sửa hoặc xóa dữ liệu nhân viên thật.

Không ghi Workdays hoặc Attendances thật.

Không chạy tính công thật.

Không chạy đồng bộ SQL Server thật.

Không tự cấp quyền hoặc tạo tài khoản production để kiểm thử.

Nếu không xác minh được môi trường test, không thực hiện thao tác có side effects.

## 30. Frontend Performance Review

Kiểm tra các lỗi hiệu năng rõ ràng:

- Duplicate AJAX requests.
- Duplicate initialization.
- Duplicate event handlers.
- Repeated Grid rebuild.
- Repeated Dropdown data loading.
- DOM manipulation quá nhiều.
- Rendering quá nhiều rows.
- Memory leaks.
- Unnecessary script loading.
- Unnecessary layout recalculation.

Nếu có thể đo, ghi nhận:

- Number of network requests.
- Page load time.
- Grid render time.
- Modal open time.
- JavaScript execution time.

Không tạo số liệu benchmark giả.

Không tối ưu bằng cách bỏ dữ liệu nghiệp vụ.

Không tự thêm persistent frontend cache nếu có nguy cơ dữ liệu cũ.

Performance Audit chuyên sâu sẽ thực hiện tại Phase 16.7.

## 31. UI Bug Fix Policy

Phân loại findings:

- UI_LAYOUT_BUG.
- COMMON_COMPONENT_BUG.
- JAVASCRIPT_BUG.
- FORM_BINDING_BUG.
- GRID_BUG.
- MODAL_LIFECYCLE_BUG.
- DATA_PRESENTATION_BUG.
- REQUEST_CONTRACT_BUG.
- FRONTEND_SECURITY_RISK.
- PERFORMANCE_RISK.
- TEST_COVERAGE_GAP.
- NEEDS_BUSINESS_CONFIRMATION.

Severity:

- P0 — Critical.
- P1 — High.
- P2 — Medium.
- P3 — Low.

Đối với mỗi finding:

- Module.
- URL.
- File.
- Method hoặc selector.
- Reproduction steps.
- Expected behavior.
- Actual behavior.
- Root cause.
- Evidence.
- Severity.
- Fix.
- Regression result.

Được phép sửa:

- CSS layout.
- Template bugs.
- JavaScript bugs.
- Common component bugs.
- Binding bugs.
- Modal lifecycle bugs.
- Grid bugs.
- Error handling bugs.
- Frontend security bugs đã xác minh.

Chỉ sửa Backend nếu thực sự cần thiết để giải quyết lỗi UI đã chứng minh.

Nếu sửa Backend, chạy regression tests liên quan.

Không redesign toàn bộ module.

Không thay đổi nghiệp vụ.

Không sửa schema.

Không nâng cấp dependencies.

## 32. Checkpoint 16.3.G — Final Regression

Sau khi hoàn thành các nhóm kiểm thử:

- Chạy JavaScript syntax checks phù hợp.
- Chạy PHP syntax checks cho templates đã sửa.
- Chạy browser regression tests hiện có.
- Chạy các test Common Components.
- Chạy regression các consumer bị ảnh hưởng.
- Chạy toàn bộ PHPUnit suite an toàn nếu có thay đổi PHP hoặc Backend.
- Kiểm tra git diff --check.
- Kiểm tra không còn temporary debug code.

So sánh trước và sau:

- Console errors.
- Layout bugs.
- Common bugs.
- Browser test cases.
- Passed.
- Failed.
- Blocked.
- Not tested.

Không coi toàn bộ frontend đã VERIFIED nếu còn màn hình chưa kiểm thử.

Phân biệt static review, mocked browser tests và actual runtime integration tests.

## 33. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-03-frontend-ui-regression-review.md.
- docs/testing/frontend-regression-baseline.md.
- docs/testing/frontend-regression-report.md.
- docs/testing/frontend-regression-findings.md.
- docs/testing/common-frontend-component-review.md.
- docs/testing/browser-regression-report.md.
- docs/migration/phase-16-04-readiness-review.md.

Cập nhật:

- docs/development/hrm-ui-standard.md nếu có quy chuẩn đã được xác nhận.
- docs/testing/ui-regression-checklist.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.

Không tạo tài liệu trùng lặp.

Ghi rõ bằng chứng kiểm thử.

Nếu lưu screenshots, chỉ sử dụng dữ liệu giả lập hoặc dữ liệu đã được xử lý an toàn.

Không lưu ảnh chứa thông tin nhân viên thật, thông tin lương hoặc credentials vào repository.

## 34. Execution Strategy

Thực hiện tuần tự:

### 16.3.A — Frontend Architecture and Baseline

- Screen inventory.
- Frontend architecture.
- Library versions.
- Existing UI findings.
- Browser environment.
- Baseline report.

### 16.3.B — Common Components

- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- Common Modal.
- OrgStructureTree.
- Employee Lookup.
- Common Date và Time controls.

### 16.3.C — Standard CRUD and Layout

- Standard CRUD screens.
- System administration UI.
- Master data.
- Common CSS.
- Search panels.
- Grids.
- Modal forms.

### 16.3.D — Employee and Contract UI

- Employees.
- WorkHistories.
- Employee records.
- Contracts.
- AppendixContracts.
- Complex forms.
- Tabs.
- Historical data display.

### 16.3.E — Attendance UI

- Attendance configuration.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty.
- Workday Analysis.
- Attendances.

### 16.3.F — Browser Regression

- Real browser testing nếu môi trường hỗ trợ.
- Mock API tests.
- Responsive testing.
- Modal lifecycle.
- Common regression.
- Permission UI.
- Frontend performance review.

### 16.3.G — Final Review

- Fix verification.
- Full regression.
- Documentation.
- Remaining blockers.
- Phase 16.4 readiness.

Cập nhật tiến độ ngay sau mỗi checkpoint.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

Không thực hiện lại những phần đã hoàn thành và có bằng chứng.

Hạn chế chạy nhiều subagent song song.

## 35. Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 16.1.
- Không thực hiện lại Phase 16.2.
- Không thay đổi database schema.
- Không import lại database.
- Không chạy SQL patch.
- Không tự cấp quyền.
- Không ghi dữ liệu test vào database hrm.
- Không chỉnh sửa dữ liệu nhân viên thật.
- Không chỉnh sửa Workdays thật.
- Không chỉnh sửa Attendances thật.
- Không mở khóa ghi đè bảng công.
- Không chạy tính công thật.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không thay đổi thuật toán tính công.
- Không thay đổi business rules.
- Không thay đổi Pcoded UI theme.
- Không thêm frontend framework mới.
- Không nâng cấp dependencies.
- Không tạo Generic CRUD Engine.
- Không tạo Shared Core Plugin.
- Không redesign toàn bộ hệ thống.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ thực hiện Frontend & UI Regression trong phạm vi Phase 16.3.

## 36. Final Report

Báo cáo theo các nhóm:

### A. Frontend Inventory

- Tổng số màn hình.
- Số màn hình đã review.
- Số Common Components.
- Số JavaScript files.
- Số Templates.
- Số CSS files.

### B. UI Verification

Đối với từng module:

- Module.
- URL.
- UI pattern.
- Static review status.
- Browser test status.
- Findings.
- Fixes.
- Remaining issues.

### C. Common Components

- Components đã kiểm tra.
- Các consumer.
- Các lỗi phát hiện.
- Các lỗi đã sửa.
- Kết quả regression.

### D. Browser Tests

- Test environment.
- Browser.
- Viewports.
- Test cases.
- Passed.
- Failed.
- Blocked.
- Not tested.
- Console errors.
- Network errors.

### E. Findings

- P0.
- P1.
- P2.
- P3.
- Root causes.
- Evidence.
- Fixed issues.
- Unresolved issues.

### F. Source Changes

- Files created.
- Files modified.
- Common Components affected.
- Templates affected.
- CSS changes.
- JavaScript changes.
- Backend changes nếu có.

### G. Final Verification

- JavaScript checks.
- PHP syntax checks.
- Browser regression.
- PHPUnit regression.
- Các tests chưa thực hiện.
- Production write protection.

### H. Readiness

- Standard CRUD readiness.
- Employee UI readiness.
- Contract UI readiness.
- Attendance UI readiness.
- Common Components readiness.
- Remaining blockers.
- Technical backlog.
- Manual acceptance requirements.
- Điều kiện bắt đầu Phase 16.4.

Phân biệt:

- IMPLEMENTED.
- VERIFIED.
- PARTIALLY_VERIFIED.
- FAILED.
- BLOCKED.
- NOT_TESTED.

Chỉ đánh dấu READY_FOR_PHASE_16_4 khi đã hoàn thành phạm vi Frontend Regression có thể thực hiện an toàn và không còn blocker ngăn cản Database Integrity Audit.

Không tự tuyên bố production ready.

Dừng lại sau Phase 16.3.

Không tự chuyển sang Phase 16.4.

# Phase 16.3.1 — SweetAlert2 Dialog Standardization

## 1. Project Context

HRM V2 đã hoàn thành:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.

Sau khi kiểm tra Frontend, người dùng xác nhận giao diện hiện tại đã ổn định.

Tuy nhiên, một số chức năng xóa và xác nhận thao tác vẫn đang sử dụng native JavaScript alert() và confirm().

Bổ sung checkpoint:

Phase 16.3.1 — SweetAlert2 Dialog Standardization.

Không thực hiện lại Phase 16.3.

Giữ nguyên toàn bộ kết quả và source code đã hoàn thành của Phase 16.3, ngoại trừ những vị trí cần thay đổi để tích hợp SweetAlert2.

## 2. Objectives

- Thay thế native JavaScript alert() bằng SweetAlert2.
- Thay thế native JavaScript confirm() bằng SweetAlert2.
- Chuẩn hóa hộp thoại xác nhận xóa.
- Chuẩn hóa hộp thoại xác nhận thao tác nghiệp vụ.
- Tái sử dụng hoặc bổ sung Common JavaScript phù hợp.
- Đồng nhất nội dung hộp thoại bằng tiếng Việt.
- Bảo toàn toàn bộ nghiệp vụ và giao diện hiện tại.

Chỉ thực hiện phạm vi SweetAlert2 Dialog Standardization.

## 3. Pre-implementation Review

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/development/hrm-ui-standard.md.
- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-16-03-frontend-ui-regression-review.md.
- docs/testing/frontend-regression-report.md.
- docs/migration/migration-progress.md.

Xác minh tên và đường dẫn thực tế.

Kiểm tra:

- git status.
- git diff --stat.
- git diff.
- Common JavaScript hiện tại.
- Common notification helpers.
- CrudCommon.
- CrudUI.
- Các hàm xác nhận xóa.
- SweetAlert2 assets.
- Layout load scripts.

Không ghi đè thay đổi đã hoàn thành ở Phase 16.3.

Không thực hiện lại Frontend Regression diện rộng.

## 4. SweetAlert2 Integration

Kiểm tra SweetAlert2 đã được tích hợp trong HRM V2 hay chưa.

Nếu đã có:

- Sử dụng lại phiên bản hiện tại.
- Sử dụng lại local assets.
- Sử dụng lại Common helpers nếu đã có.
- Không load thư viện nhiều lần.
- Không nâng cấp phiên bản không cần thiết.

Nếu chưa có:

- Chỉ bổ sung SweetAlert2 và assets cần thiết.
- Ưu tiên local assets theo cấu trúc vendor hiện tại.
- Sử dụng phiên bản ổn định, tương thích với frontend hiện có.
- Không sử dụng CDN làm dependency bắt buộc trong production.
- Load thông qua Common Layout phù hợp.
- Không thay đổi UI theme.
- Không chỉnh sửa Layout ngoài khai báo assets cần thiết.

Không bổ sung thư viện hoặc framework không liên quan.

## 5. Native Dialog Inventory

Tìm kiếm toàn bộ application JavaScript và Templates do HRM V2 quản lý.

Kiểm tra:

- alert().
- window.alert().
- confirm().
- window.confirm().
- Inline onclick sử dụng confirm().
- Form onsubmit sử dụng confirm().
- Common confirmation helpers.
- Các CakePHP FormHelper hoặc postLink sinh native confirm() nếu có.

Không chỉ tìm trong các file JavaScript riêng của module.

Kiểm tra cả:

- templates/.
- templates/element/.
- templates/layout/.
- webroot/js/.
- Common JavaScript.

Không chỉnh sửa third-party vendor source hoặc minified library files.

Đối với từng vị trí ghi:

- File.
- Function hoặc selector.
- Dialog type.
- Business action.
- Current behavior.
- Replacement method.

Không thực hiện search and replace máy móc.

SweetAlert2 có cơ chế bất đồng bộ khác với native alert() và confirm().

## 6. Common SweetAlert2 Helpers

Ưu tiên sử dụng Common notification và confirmation helpers hiện có.

Nếu chưa có, bổ sung Common helpers theo coding conventions hiện tại.

Có thể tổ chức các hàm tương đương:

- confirmDelete().
- confirmAction().
- showAlert().

Tên hàm và namespace phải phù hợp với kiến trúc Common hiện có.

Không bắt buộc tạo thêm file nếu đã có Common phù hợp.

Yêu cầu:

- Sử dụng Swal.fire().
- Sử dụng result.isConfirmed.
- Trả về Promise phù hợp.
- Hỗ trợ title tùy chỉnh.
- Hỗ trợ message tùy chỉnh.
- Hỗ trợ icon.
- Hỗ trợ confirmButtonText.
- Hỗ trợ cancelButtonText.
- Hỗ trợ màu nút theo ngữ cảnh.
- Xử lý Cancel, Escape và dismiss chính xác.

Không tạo nhiều cấu hình SweetAlert2 trùng lặp trong từng module.

Không override global window.alert hoặc window.confirm.

Không tạo Generic Dialog Framework phức tạp không cần thiết.

## 7. Delete Confirmation Standard

Chuẩn hóa các hộp thoại xác nhận xóa:

- Icon: warning.
- Title: Xác nhận xóa.
- Default message: Bạn có chắc chắn muốn xóa bản ghi này không?
- Confirm button: Đồng ý xóa.
- Cancel button: Hủy bỏ.
- Confirm button color: #dc3545.
- Cancel button color: #6c757d.
- showCancelButton: true.
- focusCancel: true.

Đối với các module có nội dung cảnh báo xóa đặc thù, bảo toàn nội dung nghiệp vụ hiện tại.

Khi người dùng xác nhận:

- Tiếp tục logic xóa hiện có.
- Giữ nguyên record ID.
- Giữ nguyên request payload.
- Giữ nguyên API endpoint.
- Giữ nguyên loading state.
- Giữ nguyên success/error handling.
- Giữ nguyên Grid refresh behavior.

Khi người dùng hủy:

- Không gọi API xóa.
- Không thay đổi dữ liệu.
- Không hiển thị loading không cần thiết.

Không thay đổi:

- Delete API.
- Controller.
- Model.
- Service.
- Policy.
- Permission.
- Soft delete.
- Hard delete.
- Reference checks.
- Transaction.
- Backend response contract.

## 8. General Confirmation Standard

Thay thế các native confirm() khác trong application code.

Các trường hợp có thể bao gồm:

- Xác nhận thao tác nghiệp vụ.
- Xác nhận thay đổi trạng thái.
- Xác nhận tính công.
- Xác nhận phân tích ngày công.
- Xác nhận tính công lại.
- Các chức năng thực tế khác đang sử dụng native confirm().

Cấu hình mặc định:

- Title: Xác nhận thực hiện.
- Icon: question hoặc warning tùy ngữ cảnh.
- Confirm button: Đồng ý.
- Cancel button: Hủy bỏ.
- Confirm button color: #3085d6.
- Cancel button color: #6c757d.
- showCancelButton: true.

Không tự thêm bước xác nhận mới vào chức năng trước đây không yêu cầu xác nhận.

Không loại bỏ hoặc rút gọn nội dung cảnh báo nghiệp vụ quan trọng.

Đối với Workday Analysis và Attendance Calculation:

- Không thay đổi phạm vi xử lý.
- Không tự xác nhận ghi đè.
- Không tự mở khóa ghi đè bảng công.
- Không bypass runtime write guards.
- Không bỏ qua cơ chế xác nhận bổ sung hiện có.
- Không thay đổi thuật toán.
- Không thay đổi request parameters.

## 9. Alert Standardization

Thay thế các native alert() trong application code bằng SweetAlert2.

Sử dụng icon phù hợp:

- warning: Cảnh báo.
- error: Lỗi.
- info: Thông báo.
- success: Thành công, nếu alert hiện tại có mục đích tương ứng.

Nội dung sử dụng tiếng Việt.

Nút đóng mặc định:

Đóng.

Ưu tiên sử dụng text thay vì html.

Không đưa dữ liệu chưa escape từ người dùng hoặc server response vào HTML.

Nếu native alert() hiện tại có tác dụng chặn luồng xử lý cho đến khi người dùng đóng hộp thoại, phải bảo toàn thứ tự xử lý bằng Promise hoặc async/await.

Không tự thay đổi nghiệp vụ khi chuyển sang SweetAlert2.

## 10. Preserve Existing PNotify System

Giữ nguyên hệ thống notification hiện tại.

Không thay thế các hàm notification đang hoạt động:

- showSuccess().
- showError().
- showWarning().
- showInfo().
- PNotify.
- Các Common notification helpers thực tế khác.

Phân định:

SweetAlert2:

- Xác nhận xóa.
- Xác nhận thao tác.
- Thay thế native alert().
- Cảnh báo cần người dùng tương tác.

PNotify:

- Thông báo lưu thành công.
- Thông báo xóa thành công.
- Thông báo lỗi thông thường.
- Thông báo không cần người dùng tương tác.

Không phát sinh đồng thời SweetAlert2 và PNotify cho cùng một thông báo nếu nghiệp vụ hiện tại không yêu cầu.

## 11. Asynchronous Behavior Safety

Native confirm() trả về boolean đồng bộ.

SweetAlert2 trả về Promise bất đồng bộ.

Phải review từng vị trí chuyển đổi.

Đảm bảo:

- Chỉ gọi API sau khi người dùng xác nhận.
- Cancel không gọi API.
- Escape không gọi API.
- Dismiss không gọi API.
- Không gửi request hai lần.
- Không mất record ID.
- Không mất row context.
- Không thay đổi this binding ngoài ý muốn.
- Không thay đổi thứ tự xử lý.
- Không sử dụng Promise trực tiếp như boolean.
- Không để form submit mặc định xảy ra trước khi xác nhận.
- Không để inline onclick tiếp tục thao tác trước khi xác nhận.
- Không tạo submit recursion.
- Không tạo duplicate event handlers.
- Không làm hỏng preventDefault().
- Không thay đổi loading state hiện tại ngoài những điều chỉnh cần thiết.

Nếu CakePHP FormHelper hoặc postLink sinh native confirm(), thay đổi tối thiểu phần xử lý xác nhận phía frontend.

Giữ nguyên HTTP method, form action, CSRF token, route và cơ chế authorization hiện tại.

Không chuyển thao tác ghi thành HTTP GET.

## 12. Bootstrap Modal Compatibility

Kiểm tra SweetAlert2 khi được gọi từ:

- Standard CRUD Modal.
- Business CRUD Modal.
- AppendixContracts Modal.
- Các Modal hiện có sử dụng alert() hoặc confirm().

Đảm bảo:

- SweetAlert2 hiển thị phía trên Modal hiện tại.
- Không bị backdrop che.
- Confirm và Cancel hoạt động đúng.
- Không làm mất dữ liệu đã nhập.
- Không đóng Modal ngoài ý muốn.
- Không làm hỏng scroll.
- Focus được khôi phục phù hợp.

Không globally disable Bootstrap focus management.

Không chỉnh sửa Common Modal lifecycle ngoài phạm vi lỗi SweetAlert2 đã xác minh.

Không ảnh hưởng OrgStructureTree Dropdown hoặc các jqxWidgets hiện tại.

## 13. Targeted Testing

Chỉ kiểm thử phạm vi thay đổi của Phase 16.3.1.

Kiểm tra:

### Library

- SweetAlert2 load thành công.
- Không có lỗi Swal is not defined.
- Không load trùng assets.
- Không xung đột thư viện hiện tại.

### Delete Confirmation

- Confirm thực hiện đúng logic xóa.
- Cancel không gọi API.
- Escape không gọi API.
- Dismiss không gọi API.
- Record ID chính xác.
- Request payload không thay đổi.
- Confirm chỉ gửi một request.
- API failure được xử lý đúng.

### General Confirmation

- Confirm tiếp tục đúng nghiệp vụ.
- Cancel dừng nghiệp vụ.
- Không thay đổi phạm vi thực hiện.
- Không bypass các cơ chế bảo vệ dữ liệu.

### Alert

- Hiển thị đúng nội dung.
- Hiển thị đúng icon.
- Bảo toàn thứ tự xử lý.
- Không có HTML injection.

### Compatibility

- PNotify vẫn hoạt động.
- SweetAlert2 hoạt động bên trong Bootstrap Modal.
- jqxWidgets không bị ảnh hưởng.
- Không phát sinh JavaScript console errors mới.

Nếu thay đổi Common, kiểm thử các consumer thực sự bị ảnh hưởng.

Tái sử dụng browser test infrastructure từ Phase 16.3.

Không tạo thêm test framework.

Không chạy lại toàn bộ Frontend Regression nếu không cần thiết.

Chỉ sử dụng mock API hoặc datasource test độc lập đã xác minh cho thao tác ghi dữ liệu.

Không xóa dữ liệu thật.

Không chạy tính công thật.

Không ghi dữ liệu vào database hrm.

## 14. Strict Scope Constraints

Người dùng đã xác nhận Frontend hiện tại ổn định.

Chỉ chỉnh sửa những phần thực sự cần thiết để thay thế native alert() và confirm() bằng SweetAlert2.

Không chỉnh sửa ngoài phạm vi:

- Giao diện tổng thể.
- Pcoded UI theme.
- Layout.
- Common CSS.
- jqxGrid.
- GridCommon.
- GridLayout.
- FormCommon.
- FormSearch.
- OrgStructureTree.
- Employee Lookup.
- JqxCommon controls.
- Date controls.
- Time controls.
- Modal Add/Edit.
- Employees Full-page Form.
- Contracts Full-page Form.
- Các màn hình nghiệp vụ đã ổn định.
- Controller.
- Model.
- Entity.
- Service.
- Policy.
- Database schema.
- Business rules.
- Attendance algorithm.

Ngoại lệ tối thiểu:

- Khai báo SweetAlert2 assets trong Layout nếu chưa có.
- Common helpers cần thiết cho SweetAlert2.
- Các vị trí sử dụng native dialogs.
- CSS hoặc compatibility adjustment dành riêng cho SweetAlert2 nếu thực sự cần thiết.

Không refactor diện rộng.

Không sửa các lỗi không liên quan.

Nếu phát hiện vấn đề ngoài phạm vi, chỉ ghi nhận vào technical backlog.

Không thực hiện lại Phase 16.3.

Không nâng cấp dependencies hiện có.

Không sửa HRM V1.

Không sửa Application Starter.

Không thay đổi database.

Không chạy Scheduler.

Không chạy đồng bộ SQL Server thật.

Không triển khai Payroll.

Không tự commit hoặc push.

## 15. Documentation

Tạo hoặc cập nhật:

docs/migration/phase-16-03-01-sweetalert2-dialog-standardization.md.

Cập nhật:

- docs/development/hrm-ui-standard.md.
- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/testing/ui-regression-checklist.md.

Ghi nhận quy chuẩn chính thức:

- Application code mới không sử dụng native alert() và confirm().
- Sử dụng Common SweetAlert2 helpers cho các dialog xác nhận.
- Giữ nguyên PNotify cho notification thông thường.
- Bảo toàn asynchronous execution flow.
- Không phát triển nhiều implementation SweetAlert2 trùng lặp.

Giữ nguyên trạng thái và báo cáo đã hoàn thành của Phase 16.3.

Bổ sung Phase 16.3.1 là checkpoint riêng.

Không thay thế hoặc xóa lịch sử Phase 16.3.

Nếu docs/prompts/prompt-phase-hrm-v2.md đã tồn tại, bổ sung checkpoint này mà không ghi đè Prompt Phase 16.3 cũ.

Phase 16.10 vẫn thực hiện sau Phase 16.9.

Phase 17 vẫn ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

## 16. Final Report

Sau khi hoàn thành, báo cáo:

1. SweetAlert2 đã có sẵn hay được bổ sung.
2. Phiên bản SweetAlert2 thực tế.
3. Vị trí local assets.
4. Common helpers đã tái sử dụng hoặc bổ sung.
5. Tổng số native alert() tìm thấy.
6. Tổng số native confirm() tìm thấy.
7. Tổng số vị trí đã chuyển đổi.
8. Các vị trí chưa chuyển đổi và lý do.
9. Danh sách module bị ảnh hưởng.
10. Danh sách file tạo mới.
11. Danh sách file chỉnh sửa.
12. Kết quả Confirm testing.
13. Kết quả Cancel và Dismiss testing.
14. Kết quả duplicate request testing.
15. Kết quả Bootstrap Modal compatibility.
16. Kết quả PNotify compatibility.
17. Kết quả JavaScript syntax và browser tests.
18. Các test chưa thực hiện.
19. Các vấn đề ngoài phạm vi nếu phát hiện.
20. Xác nhận không thay đổi nghiệp vụ.
21. Xác nhận không thay đổi database.
22. Xác nhận không chỉnh sửa Frontend ngoài phạm vi SweetAlert2.
23. Điều kiện bắt đầu Phase 16.4.

Kiểm tra git diff --check.

Review toàn bộ diff cuối cùng để đảm bảo không có thay đổi ngoài phạm vi.

Nếu còn test chưa thực hiện, ghi rõ NOT_TESTED hoặc BLOCKED.

Đánh dấu Phase 16.3.1 hoàn thành khi đáp ứng đúng phạm vi và có bằng chứng kiểm thử phù hợp.

Dừng lại sau Phase 16.3.1.

Không tự chuyển sang Phase 16.4.

### Kết quả checkpoint 16.3.1

COMPLETE ngày 2026-12-05. 47/47 native confirm đã chuyển sang SweetAlert2, 69/69 assertions Chrome và 42/42 luồng xóa Node VM. Phase 16.3 giữ nguyên và Phase 16.4 chờ chỉ định. [Báo cáo](../migration/phase-16-03-01-sweetalert2-dialog-standardization.md)

# Phase 16.4 — Database Integrity Audit & Data Compatibility Verification

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Các checkpoint đã hoàn thành:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.

Tiếp tục Phase 16.4 — Database Integrity Audit.

HRM V1 và HRM V2 đang sử dụng chung database hrm.

Người dùng đã xác nhận sử dụng lại cấu trúc database hiện tại thay vì thiết kế lại toàn bộ database.

Mục tiêu Phase 16.4 là xác minh tính tương thích, tính toàn vẹn và an toàn dữ liệu.

Không thực hiện lại các Phase đã hoàn thành.

Không chỉnh sửa Frontend.

Không tự thay đổi database.

Không triển khai Payroll.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management vẫn ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

## 2. Objectives

1. Kiểm kê schema database đang sử dụng.
2. Đối chiếu schema với HRM V1 và HRM V2.
3. Kiểm tra đầy đủ Table và Entity mapping.
4. Kiểm tra associations và logical relationships.
5. Kiểm tra orphan records.
6. Kiểm tra duplicate records.
7. Kiểm tra NULL và default values.
8. Kiểm tra soft-delete semantics.
9. Kiểm tra audit fields.
10. Kiểm tra dữ liệu lịch sử.
11. Kiểm tra date/time compatibility.
12. Kiểm tra decimal precision.
13. Kiểm tra transaction và persistence safety.
14. Kiểm tra dữ liệu Workdays và Attendances.
15. Đánh giá khả năng tương thích khi V1 và V2 sử dụng chung database.
16. Kiểm tra nguồn dữ liệu phục vụ Payroll.
17. Tạo các SQL audit queries read-only.
18. Lập đề xuất xử lý các vấn đề dữ liệu nếu phát hiện.
19. Chuẩn bị Phase 16.5 — Permission & Security Audit.

Nguyên tắc:

- Existing Database First.
- Data Integrity First.
- Read-only Audit First.
- Business Compatibility First.
- No Destructive Changes.
- No Automatic Data Repair.
- Evidence-based Findings.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

Không mặc định database test đã tồn tại hoặc đã được cấu hình an toàn.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ chỉnh sửa source và tài liệu HRM V2 trong phạm vi được phép.

## 4. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-16-01-system-inventory-review.md.
- docs/migration/phase-16-02-backend-regression-review.md.
- docs/migration/phase-16-03-frontend-ui-regression-review.md.
- docs/migration/phase-16-03-01-sweetalert2-dialog-standardization.md.
- docs/migration/phase-16-04-readiness-review.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/attendance-result-field-mapping.md.
- docs/migration/phase-15-11-deep-algorithm-review.md.
- docs/migration/technical-backlog.md.
- docs/migration/migration-progress.md.
- docs/testing/backend-regression-report.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/business/work-history-management.md.
- docs/business/attendance-result-persistence.md.
- docs/business/attendance-recalculation-safety.md.
- docs/business/payroll-source-data.md.
- data/reference/hrm.sql.

Xác minh tên và đường dẫn thực tế.

Sử dụng tài liệu tương đương nếu đã tồn tại.

Không tạo tài liệu trùng lặp.

Không đọc lại toàn bộ source nhiều lần khi đã có mapping đáng tin cậy.

## 5. Pre-audit Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các thay đổi chưa được Git tracking.
- Kết quả Phase 16.2.
- Kết quả Phase 16.3.
- Kết quả Phase 16.3.1.
- Các database findings từ Phase trước.
- Technical backlog.
- Các blocker liên quan Attendance.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Xác định phạm vi database thực tế theo module inventory.

Không giả định tất cả bảng trong schema đều thuộc phạm vi HRM V2.

Không ghi đè thay đổi của người dùng.

## 6. Database Access Safety

Trước khi kết nối database, xác minh:

- Datasource name.
- Database host.
- Database name.
- MySQL hoặc MariaDB version.
- Database connection configuration.
- Runtime datasource.
- Test datasource.
- SQL Server datasource.
- Các datasource phụ.

Ưu tiên kiểm tra bằng:

- INFORMATION_SCHEMA.
- SHOW TABLES.
- SHOW CREATE TABLE.
- SHOW INDEX.
- SELECT.
- Các metadata queries read-only phù hợp.

Ưu tiên database account chỉ có quyền đọc nếu đã được cấu hình.

Không tự tạo account hoặc cấp quyền.

Không sử dụng các thao tác có khả năng thay đổi dữ liệu hoặc cấu trúc.

Tuyệt đối không chạy:

- INSERT.
- UPDATE.
- DELETE.
- REPLACE.
- TRUNCATE.
- DROP.
- ALTER.
- CREATE TABLE.
- CREATE INDEX.
- GRANT.
- REVOKE.
- Stored procedure chưa xác minh side effects.
- Database migrations.
- Data repair scripts.

Không sử dụng SELECT FOR UPDATE hoặc locking reads trên runtime.

Không tự chạy các truy vấn gây khóa bảng hoặc ảnh hưởng lớn đến production.

Không in credentials ra terminal logs hoặc tài liệu.

Nếu không xác minh được quyền truy cập runtime an toàn, chỉ audit schema reference và source code.

Ghi rõ runtime data audit là NOT_TESTED hoặc BLOCKED.

Không tuyên bố đã audit dữ liệu thực tế nếu chỉ kiểm tra file hrm.sql.

## 7. Checkpoint 16.4.A — Database Schema Inventory

Kiểm kê schema reference và runtime metadata nếu có quyền truy cập an toàn.

Đối với từng bảng:

- Table name.
- Business purpose.
- Storage engine.
- Primary key.
- Columns.
- Datatypes.
- Length.
- Precision.
- Scale.
- Nullable.
- Default values.
- Auto increment.
- Indexes.
- Unique constraints.
- Existing foreign keys nếu có.
- Character set.
- Collation.
- Audit fields.
- Soft-delete fields.

Phân loại:

- SYSTEM_CORE.
- MASTER_DATA.
- EMPLOYEE_DATA.
- ORGANIZATION_DATA.
- CONTRACT_DATA.
- ATTENDANCE_CONFIGURATION.
- ATTENDANCE_TRANSACTION.
- ATTENDANCE_RESULT.
- LOOKUP_ONLY.
- LEGACY_TABLE.
- FUTURE_MODULE.
- UNKNOWN_PURPOSE.

Không tự xóa bảng không tìm thấy consumer.

Không tự đổi tên bảng hoặc columns.

Không tự chuẩn hóa schema legacy.

## 8. Schema Reference vs Runtime Schema

Đối chiếu:

- data/reference/hrm.sql.
- Runtime schema hrm nếu được phép đọc metadata.
- HRM V1 models.
- HRM V2 models.

Phát hiện:

- Missing table.
- Extra table.
- Missing column.
- Extra column.
- Datatype mismatch.
- Length mismatch.
- Decimal precision mismatch.
- Nullable mismatch.
- Default mismatch.
- Primary key mismatch.
- Index mismatch.
- Character set mismatch.
- Collation mismatch.

Đối với mỗi khác biệt:

- Table.
- Column.
- Reference definition.
- Runtime definition.
- V1 usage.
- V2 usage.
- Business impact.
- Severity.
- Proposed action.

Phân biệt schema reference đã cũ với schema runtime thực tế.

Không tự import lại hrm.sql.

Không tự đồng bộ schema.

Không tự tạo SQL patch để chạy ngay.

Nếu cần cập nhật schema reference, chỉ đề xuất hoặc tạo bản cập nhật schema-only đã loại bỏ dữ liệu cá nhân và được xác nhận phạm vi phù hợp.

## 9. Checkpoint 16.4.B — Table and Entity Mapping

Kiểm tra toàn bộ HRM V2 Table và Entity theo module inventory.

Đối với mỗi Table:

- setTable().
- setPrimaryKey().
- setDisplayField().
- Associations.
- Foreign key mapping.
- Conditions.
- Validation.
- RulesChecker nếu sử dụng.
- Timestamp behavior.
- Custom finders.
- Soft-delete behavior.

Đối với mỗi Entity:

- Accessible fields.
- Hidden fields.
- Virtual fields.
- Getters.
- Setters.
- Field transformations.
- System-managed fields.

Kiểm tra tất cả columns được sử dụng trong:

- select().
- where().
- join().
- contain().
- orderBy().
- groupBy().
- insert().
- update().
- patchEntity().
- save().
- Raw SQL.

Đảm bảo columns thực sự tồn tại trong schema tương ứng.

Không tạo field mới chỉ vì Entity đang khai báo field đó.

Không tự thay đổi tên columns trong database.

Nếu phát hiện lỗi mapping đã chứng minh, được phép sửa tối thiểu source HRM V2 và bổ sung regression test.

Không thay đổi nghiệp vụ.

## 10. Field Mapping Matrix

Lập matrix cho các bảng trong phạm vi HRM V2.

Mỗi field gồm:

- Database table.
- Database column.
- Database datatype.
- Nullable.
- Default.
- V1 usage.
- V2 Table.
- V2 Entity.
- Controller hoặc Service consumer.
- Form field nếu có.
- Read behavior.
- Write behavior.
- Business meaning.
- Mapping status.
- Evidence.

Phân loại:

- FULLY_MAPPED.
- READ_ONLY.
- WRITE_ONLY.
- SYSTEM_MANAGED.
- LEGACY_COMPATIBILITY.
- NOT_USED_IN_CURRENT_SCOPE.
- MISSING_MAPPING.
- NEEDS_BUSINESS_CONFIRMATION.

Không coi field không xuất hiện trên UI là field không được sử dụng.

Kiểm tra Service, Command, báo cáo và các dependency gián tiếp.

Đặc biệt kiểm tra việc lưu partial payload có làm mất những field không được gửi từ client hay không.

## 11. Datatype Compatibility

Review:

- INT.
- BIGINT.
- TINYINT.
- BOOLEAN semantics.
- VARCHAR.
- CHAR.
- TEXT.
- DECIMAL.
- FLOAT.
- DOUBLE.
- DATE.
- TIME.
- DATETIME.
- TIMESTAMP.
- Các datatype thực tế khác.

Kiểm tra CakePHP ORM casting.

Đặc biệt:

- ID không bị cast sai.
- Mã nhân viên có leading zero.
- Mã danh mục có leading zero.
- Số tài khoản ngân hàng không bị chuyển sang numeric.
- Số điện thoại không bị mất số 0 đầu.
- Dữ liệu decimal không bị chuyển đổi mất precision.
- Boolean legacy không bị hiểu sai.
- NULL không bị biến thành 0 ngoài nghiệp vụ.
- Chuỗi rỗng không bị tự đổi thành NULL ngoài nghiệp vụ.

Không tự thay đổi datatype database.

Không tự sửa dữ liệu hiện có.

## 12. NULL and Default Value Audit

Đối chiếu nullable và default values của từng field quan trọng.

Kiểm tra:

- NULL.
- 0.
- Empty string.
- False.
- -1.
- Missing field.
- Legacy sentinel values.
- Database default.
- ORM default.
- Form default.

Không mặc định các giá trị trên tương đương nhau.

Đặc biệt review:

- Employee status.
- Organization ID.
- Parent ID.
- Shift ID.
- Attendance Grade ID.
- Roster ID.
- Currency ID.
- is_deleted.
- Numeric salary fields.
- Attendance calculated fields.
- Date/time fields.

Kiểm tra code sử dụng:

- empty().
- isset().
- Null coalescing.
- Integer casting.
- Boolean casting.
- Default value assignment.

Không sửa hàng loạt NULL thành 0.

Không chuẩn hóa dữ liệu legacy khi chưa có quyết định nghiệp vụ.

## 13. Soft Delete Integrity

Kiểm tra từng bảng có trường is_deleted hoặc cơ chế xóa mềm tương ứng.

Xác minh chính xác:

- Giá trị active.
- Giá trị deleted.
- Nullable semantics.
- Default value.
- V1 query conditions.
- V2 query conditions.
- Association conditions.
- Lookup conditions.
- Historical access.

Đặc biệt kiểm tra trường hợp NULL và 0 đều có thể đại diện cho bản ghi đang hoạt động.

Không áp dụng cùng một soft-delete condition cho tất cả bảng khi chưa xác minh.

Kiểm tra:

- Search loại bỏ đúng bản ghi đã xóa.
- Edit không thao tác sai bản ghi đã xóa.
- Lookup hiển thị đúng dữ liệu lịch sử khi cần.
- Association không làm mất dữ liệu lịch sử.
- Duplicate checks đúng phạm vi.
- Reference checks đúng nghiệp vụ.

Không tự chuyển soft delete sang hard delete.

Không tự cập nhật toàn bộ is_deleted.

## 14. Audit Field Integrity

Kiểm tra các audit fields thực tế:

- created.
- modified.
- created_by.
- modified_by.
- deleted_by nếu có.
- deleted_at nếu có.
- Các audit fields legacy khác.

Xác minh datatype và semantics từng bảng.

Không mặc định created_by hoặc modified_by luôn là user ID.

Có thể là username hoặc chuỗi legacy tùy schema.

Kiểm tra:

- Create audit.
- Update audit.
- Delete audit.
- Audit field preservation.
- Existing historical audit values.
- System-managed fields.
- Client mass assignment.

Không tự chuyển audit username thành user ID.

Không tự backfill audit fields.

Không tự cập nhật audit timestamps lịch sử.

## 15. Checkpoint 16.4.C — Logical Referential Integrity

HRM sử dụng các logical relationships theo schema và nghiệp vụ hiện tại.

Kiểm tra associations thực tế.

Không mặc định database có foreign key constraints.

Không tự bổ sung foreign keys.

Đối với mỗi relationship:

- Child table.
- Child reference column.
- Parent table.
- Parent key.
- Association type.
- Nullable semantics.
- Active/deleted behavior.
- Historical behavior.
- V1 usage.
- V2 usage.
- Orphan audit query.

Phân biệt:

- VALID_REFERENCE.
- NULL_ALLOWED.
- LEGACY_SENTINEL.
- PARENT_SOFT_DELETED.
- PARENT_NOT_FOUND.
- INVALID_REFERENCE.
- NEEDS_BUSINESS_CONFIRMATION.

Không tự coi tất cả parent đã xóa mềm là orphan.

Không tự xóa child records.

Không tự gán lại reference IDs.

## 16. Organization Integrity

Kiểm tra OrgStructures và các bảng liên quan.

Review:

- Primary key.
- Parent ID.
- Root nodes.
- Parent-child relationships.
- Organization levels.
- Self-parent.
- Circular references.
- Missing parent.
- Duplicate business keys.
- Deleted parents.
- Historical organizations.

Kiểm tra relationships với:

- Employees.
- WorkHistories.
- OrgRosters.
- Các bảng sử dụng organization ID thực tế.

Đối với hierarchy cycle:

- Phát hiện bằng phương pháp read-only phù hợp.
- Có giới hạn traversal an toàn.
- Không chạy thuật toán vô hạn.
- Không tự thay đổi parent ID.

Không tự di chuyển đơn vị tổ chức.

Không tự chuẩn hóa cấp tổ chức.

## 17. Employee Data Integrity

Kiểm tra employees và các bảng hồ sơ liên quan.

Review:

- Employee primary key.
- Employee code.
- Employee status.
- Organization references.
- Position references.
- Job title references.
- Attendance Grade references.
- Roster references.
- Nationality.
- Ethnic.
- Religion.
- Education.
- Address references.
- Employee lifecycle dates.
- Các foreign reference fields thực tế.

Kiểm tra:

- Duplicate employee code theo quy tắc nghiệp vụ.
- Missing required data.
- Invalid reference.
- Invalid status.
- Date anomalies.
- Inactive employees có dữ liệu lịch sử.
- Employees không có WorkHistory.
- Employees có nhiều WorkHistories.

Không tự kết luận nhân viên thiếu một danh mục là dữ liệu lỗi nếu nghiệp vụ cho phép NULL.

Không tự sửa hồ sơ nhân viên.

Không đưa dữ liệu cá nhân thật vào báo cáo.

## 18. WorkHistories Integrity

Đây là hạng mục trọng yếu.

Kiểm tra:

- Employee reference.
- Organization reference.
- Position reference.
- Job title reference.
- Attendance Grade reference.
- Roster reference.
- Effective date.
- End date nếu có.
- Historical sequence.
- Audit.
- Soft delete.

Phát hiện:

- Missing employee.
- Missing organization.
- Invalid references.
- Invalid effective dates.
- Duplicate effective dates theo quy tắc thực tế.
- Overlapping periods nếu mô hình sử dụng khoảng hiệu lực.
- Invalid period ordering.
- Missing historical context.

Kiểm tra quy tắc resolve WorkHistory tại từng ngày trong quá khứ.

Không mặc định nhiều WorkHistories là dữ liệu trùng.

Không mặc định mọi khoảng trống thời gian là lỗi.

Không tự tạo WorkHistory để lấp khoảng trống.

Không tự xóa WorkHistory cũ.

Không đồng bộ toàn bộ WorkHistories theo Employees hiện tại.

## 19. Employee Records Integrity

Kiểm tra các bảng thực tế:

- EmployeeQualifications.
- EmployeeCertificates.
- EmployeeBankAccounts.
- EmployeeDocumentRequests.
- Rewards.
- Disciplines.
- Các bảng hồ sơ khác.

Kiểm tra:

- Employee references.
- Master data references.
- Business dates.
- Duplicate records.
- Nullable semantics.
- Historical records.
- Audit.
- Soft-delete semantics.

Đối với dữ liệu tài khoản ngân hàng:

- Không hiển thị số tài khoản thật.
- Không chuyển đổi account number sang numeric.
- Không tự chuẩn hóa hoặc sửa thông tin ngân hàng.

Chỉ báo cáo số lượng vấn đề và loại lỗi.

## 20. Contract and Appendix Integrity

Kiểm tra:

- Contracts.
- AppendixContracts.
- Contract types.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Các bảng hợp đồng liên quan thực tế.

Kiểm tra:

- Employee references.
- Contract references.
- Parent-child relationships.
- Contract number.
- Duplicate contract number theo quy tắc thực tế.
- Effective date.
- Expiry date.
- Appendix effective date.
- Currency references.
- Salary-related fields.
- Decimal precision.
- Nullable values.
- Historical terms.
- Audit.
- Soft delete.

Đặc biệt:

- Phụ lục không có hợp đồng cha.
- Hợp đồng tham chiếu nhân viên không tồn tại.
- Bản ghi bậc lương không thuộc ngạch lương tương ứng nếu schema và nghiệp vụ quy định.
- Currency ID không hợp lệ.
- Ngày kết thúc trước ngày bắt đầu.

Không mặc định mọi hợp đồng chồng lấn đều không hợp lệ.

Không tự sửa mức lương.

Không tự quy đổi tiền tệ.

Không tự cập nhật hợp đồng theo phụ lục.

Không triển khai Payroll.

## 21. Checkpoint 16.4.D — Attendance Configuration Integrity

Kiểm tra:

- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- Holidays nếu có.
- Các cấu hình chấm công thực tế khác.

Kiểm tra:

- Primary keys.
- Business keys.
- Attendance Grade relationships.
- Shift relationships.
- Roster relationships.
- Organization relationships.
- Effective dates.
- Week cycles.
- Multi-week cycles.
- Date/time fields.
- Decimal fields.
- Business enums.
- Soft-delete semantics.

Không mặc định một ca bắt đầu muộn hơn giờ kết thúc là dữ liệu lỗi.

Có thể là ca qua ngày hợp lệ.

Không mặc định mọi ngày thứ Bảy và Chủ nhật là ngày nghỉ.

Không tự thay đổi cấu hình tính công.

## 22. Leave, Overtime and Duty Integrity

Kiểm tra các bảng thực tế:

- LeaveDays.
- Overtimes.
- Duty records.
- Post-duty records.
- Các bảng dependency liên quan.

Kiểm tra:

- Employee references.
- LeaveType references.
- Approver references.
- Shift references.
- Overtime type mapping.
- OvertimeTypeID1234 hoặc field tương ứng.
- Date range.
- Time range.
- Quantities.
- Units.
- Business statuses.
- Nullable values.
- Audit.
- Soft delete.

Phát hiện:

- Invalid employee references.
- Invalid lookup references.
- Invalid date/time ranges.
- Unexpected enum values.
- Unexpected negative quantities.
- Duplicate records theo business key thực tế.

Không mặc định mọi khoảng tăng ca chồng lấn đều là dữ liệu lỗi.

Không tự trừ phép.

Không tự xóa tăng ca.

Không tự chỉnh sửa bản ghi trực hoặc ra trực.

Không chạy tính công sau audit.

## 23. AttendanceLogs Integrity

Kiểm tra schema và source xử lý raw attendance logs.

Xác minh:

- Source identity.
- Employee attendance code.
- Device reference nếu có.
- Attendance timestamp.
- Raw event type nếu có.
- Synchronization identity.
- Duplicate detection rules.
- Source mapping.
- Late-arriving records.
- Audit fields nếu có.

Kiểm tra:

- Missing timestamp.
- Invalid timestamps.
- Duplicate source identity.
- Missing employee mapping.
- Unexpected values.
- Orphan references nếu có.
- SQL Server/MySQL datatype compatibility.

Không mặc định hai lượt công cùng nhân viên và timestamp là duplicate nếu hệ thống có thể ghi nhận nhiều thiết bị hoặc event types khác nhau.

Không tự xóa raw logs.

Không tự tạo dữ liệu máy công.

Không tự sửa giờ chấm công.

Không chạy đồng bộ SQL Server thật.

## 24. Workdays Integrity

Sử dụng kết quả Phase 14, Phase 15 và Phase 15.11.

Kiểm tra chính xác cấu trúc Workdays.

Xác minh:

- Primary key.
- Business key.
- Employee mapping.
- Work date.
- Shift mapping.
- Attendance Grade mapping.
- WorkHistory context.
- Check-in.
- Check-out.
- Calculated fields.
- Adjustment fields nếu có.
- Audit fields.
- Related tables.

Phát hiện:

- Missing employee.
- Invalid work date.
- Invalid reference.
- Duplicate business key.
- Unexpected NULL.
- Unexpected numeric values.
- Date/time anomalies.
- Historical context anomalies.

Không mặc định employee_id + work_date luôn là khóa duy nhất.

Xác minh hệ thống có hỗ trợ nhiều ca trong một ngày hay không.

Không tự tạo lại Workdays.

Không tự phân tích lại ngày công.

Không tự sửa dữ liệu trung gian.

## 25. Attendances Integrity

Kiểm tra toàn bộ bảng kết quả tính công.

Xác minh:

- Primary key.
- Business key.
- Employee reference.
- Attendance period.
- Workdays dependencies.
- Calculated fields.
- Manual fields.
- Decimal precision.
- Audit.
- Related records.
- Historical references.

Đặc biệt kiểm tra các findings Phase 15.11:

- Tính công lại có thể thay thế ID bảng công.
- Khả năng mất dữ liệu liên kết khi thay thế bản ghi.
- Schema thiếu dấu hiệu đáng tin cậy để nhận diện điều chỉnh thủ công.
- Cơ chế chặn ghi đè hiện tại.
- Runtime write guards.
- Transaction safety.
- Idempotency.
- Concurrency risks.

Không tự tính lại bảng công để sửa dữ liệu.

Không tự xóa duplicate records.

Không tự mở khóa ghi đè.

Không tự suy đoán bảng công đã sửa thủ công dựa vào created, modified hoặc username.

Không tự tạo bảng mới để quản lý manual adjustments.

Chỉ lập findings và đề xuất nếu cần.

## 26. Workdays and Attendances Consistency

Phân tích quan hệ thực tế giữa Workdays và Attendances.

Kiểm tra:

- Employee scope.
- Period scope.
- Calculation source.
- Required input fields.
- Record existence.
- Historical context.
- Result field mapping.

Không mặc định Workdays và Attendances phải có quan hệ 1:1.

Không mặc định mọi nhân viên có Workdays đều phải có Attendances.

Không mặc định tổng một field Workdays luôn bằng một field Attendances.

Đối chiếu công thức thực tế trước khi kết luận dữ liệu không nhất quán.

Nếu chỉ có thể kiểm tra một phần, ghi rõ giới hạn.

Không thực hiện lại toàn bộ Deep Algorithm Review.

Attendance Business Acceptance chuyên sâu sẽ thực hiện tại Phase 16.6.

## 27. Checkpoint 16.4.E — Duplicate and Business Key Audit

Xác định business key thực tế của từng bảng quan trọng.

Không chỉ sử dụng primary key để đánh giá duplicate.

Kiểm tra:

- Master data codes.
- Employee codes.
- User identifiers.
- Role identifiers.
- Permission codes.
- Organization codes nếu có.
- Contract numbers.
- Roster keys.
- Attendance configuration keys.
- AttendanceLogs source identities.
- Workdays business keys.
- Attendances business keys.

Mỗi duplicate audit phải có:

- Table.
- Business key.
- V1 source reference.
- V2 source reference.
- Active/deleted conditions.
- Duplicate count.
- Number of affected groups.
- Impact.
- Severity.

Phân biệt:

- TRUE_DUPLICATE.
- HISTORICAL_RECORD.
- SOFT_DELETED_RECORD.
- VALID_MULTI_RECORD.
- NEEDS_BUSINESS_CONFIRMATION.

Không tự thêm unique constraint.

Không tự chọn bản ghi nào được giữ lại.

Không tự merge dữ liệu.

Không tự xóa bản ghi trùng.

## 28. Date and Time Integrity

Kiểm tra fields DATE, TIME, DATETIME và TIMESTAMP.

Review:

- Valid dates.
- Zero dates.
- NULL dates.
- Legacy sentinel dates.
- Invalid period ordering.
- Effective dates.
- Date/time precision.
- Timezone semantics.
- Overnight shifts.
- Month boundaries.
- Year boundaries.

Kiểm tra khả năng HRM V2 làm mất phần giờ hoặc giây khi đọc/ghi.

Không tự chuyển tất cả DATETIME về DATE.

Không tự chuyển TIME thành DATETIME.

Không tự chuẩn hóa timezone.

Không tự thay thế ngày legacy bằng ngày hiện tại.

Chỉ báo cáo anomalies theo nghiệp vụ đã xác minh.

## 29. Decimal and Financial Data Integrity

Review toàn bộ các field số liên quan:

- Lương hợp đồng.
- Lương đóng bảo hiểm.
- Phụ cấp.
- Tiền tệ.
- Salary ranks.
- Salary rank details.
- Số công.
- Số ngày nghỉ.
- Giờ tăng ca.
- Thời gian làm việc.
- Công trực.
- Các trường numeric khác.

Xác minh:

- Datatype.
- Precision.
- Scale.
- Nullable.
- Default.
- PHP numeric casting.
- ORM serialization.
- Read/write behavior.

Không tự chuyển DECIMAL thành FLOAT.

Không tự làm tròn lại dữ liệu hiện có.

Không tự quy đổi đơn vị.

Không tự áp dụng công thức lương.

Không xuất dữ liệu lương thật vào báo cáo hoặc repository.

## 30. Character Set and Collation Audit

Kiểm tra:

- Database character set.
- Table character set.
- Column character set.
- Database collation.
- Table collation.
- Column collation.
- Connection encoding.

Đặc biệt kiểm tra khả năng:

- Lưu tiếng Việt có dấu.
- Tìm kiếm tiếng Việt.
- So sánh code.
- So sánh tên danh mục.
- Case sensitivity.
- Accent sensitivity.
- Unique matching.

Không tự chuyển toàn bộ database sang utf8mb4 hoặc collation khác.

Nếu phát hiện inconsistency, ghi rõ consumer và ảnh hưởng.

Đề xuất phương án riêng nếu cần.

## 31. Index and Constraint Inventory

Kiểm kê index hiện có.

Đối với từng index:

- Table.
- Index name.
- Columns.
- Column order.
- Unique hoặc non-unique.
- Existing consumer queries.
- Integrity relevance.

Xác định:

- Primary key coverage.
- Business key constraints.
- Duplicate protection.
- Reference lookup support.
- Existing unique constraints.

Không tự tạo index.

Không tự xóa index.

Không tự thêm foreign key.

Không tự thêm unique constraint.

Nếu phát hiện index hoặc constraint cần thiết, lập đề xuất NEEDS_APPROVAL.

Performance Audit chuyên sâu và tối ưu index sẽ thực hiện tại Phase 16.7.

## 32. Checkpoint 16.4.F — Persistence and Transaction Integrity

Review các thao tác ghi dữ liệu trong HRM V2.

Ưu tiên:

- Employees và WorkHistories.
- Contracts và AppendixContracts.
- Rosters.
- OrgRosters.
- Workdays.
- Attendances.
- Các nghiệp vụ lưu nhiều bảng.
- Users, Roles và Permissions nếu có quan hệ nhiều bảng.

Kiểm tra:

- Transaction boundaries.
- Save failures.
- Exception handling.
- Rollback.
- Partial update.
- Delete scope.
- Update scope.
- System-managed fields.
- Related record preservation.

Review các query:

- deleteAll().
- updateAll().
- saveMany().
- Raw SQL.
- Bulk insert.
- Bulk update.
- Delete and insert.
- Upsert.

Đảm bảo không ghi dữ liệu ngoài phạm vi nghiệp vụ.

Không sửa dữ liệu runtime để kiểm thử.

Chỉ chạy integration tests ghi dữ liệu trên datasource test độc lập đã xác minh.

Không tự thay đổi cơ chế persistence của Attendance.

## 33. Shared Database Compatibility — V1 and V2

Đây là nội dung đặc biệt quan trọng.

HRM V1 và HRM V2 đang sử dụng chung database hrm.

Kiểm tra:

- V2 có sử dụng thêm columns chưa tồn tại hay không.
- V2 có ghi enum không tương thích V1 hay không.
- V2 có thay đổi audit format hay không.
- V2 có thay đổi soft-delete semantics hay không.
- V2 có ghi NULL tại vị trí V1 không hỗ trợ hay không.
- V2 có thay đổi business key hay không.
- V2 có tạo dữ liệu V1 không thể đọc hay không.
- V1 có tạo dữ liệu V2 không thể đọc hay không.
- Các thay đổi dữ liệu lịch sử.
- Record identity replacement.
- Cross-version write conflicts.
- Shared database locking.
- Concurrent operations.

Phân loại theo module:

- COMPATIBLE.
- CONDITIONALLY_COMPATIBLE.
- INCOMPATIBLE.
- NOT_VERIFIED.

Nếu không có môi trường cô lập để kiểm thử ghi và đọc chéo V1/V2, không đánh dấu full compatibility.

Không kích hoạt đồng thời các tiến trình ghi bảng công của V1 và V2 trên runtime để kiểm thử.

Không tự dừng Scheduler V1.

Không tự thay đổi cấu hình production.

## 34. Read-only SQL Audit Scripts

Tạo bộ SQL audit queries phục vụ kiểm tra lại trong tương lai.

Đề xuất thư mục:

database/audit/

Hoặc sử dụng thư mục SQL hiện có trong project.

Xác minh conventions trước khi tạo.

Các nhóm SQL:

- Schema inventory.
- Master data integrity.
- Organization integrity.
- Employee integrity.
- WorkHistory integrity.
- Contract integrity.
- Attendance configuration integrity.
- Attendance business data integrity.
- AttendanceLogs integrity.
- Workdays integrity.
- Attendances integrity.
- Duplicate detection.
- Orphan detection.

Mỗi query cần có comment:

- Audit ID.
- Business purpose.
- Expected result.
- Source reference.
- Preconditions.
- Potential performance impact.
- Interpretation of results.

Chỉ chứa câu lệnh read-only đã xác minh.

Không chứa INSERT, UPDATE, DELETE, ALTER hoặc DROP.

Không đưa dữ liệu cá nhân thật vào SQL file.

Không sử dụng SELECT * nếu không cần thiết.

Ưu tiên aggregate counts trong các báo cáo.

Không chạy truy vấn lớn trên runtime nếu chưa đánh giá chi phí.

Nếu query có khả năng gây tải đáng kể, chỉ lưu script và ghi NEEDS_CONTROLLED_EXECUTION.

## 35. Data Repair Proposal

Nếu phát hiện dữ liệu lỗi, chỉ lập đề xuất xử lý.

Mỗi đề xuất gồm:

- Finding ID.
- Table.
- Affected field.
- Affected record count.
- Root cause.
- Business impact.
- Expected data state.
- Proposed correction.
- Risks.
- Preconditions.
- Backup requirements.
- Rollback strategy.
- Verification query.
- Approval status.

Không tự xác định cách sửa dữ liệu khi nghiệp vụ chưa rõ.

Không tự cập nhật dữ liệu.

Nếu có SQL patch đề xuất:

- Tách khỏi read-only audit scripts.
- Đặt tên rõ ràng PROPOSED hoặc NOT_APPROVED.
- Không tích hợp vào automatic migrations.
- Không tự chạy.
- Ghi NEEDS_APPROVAL.

Không tạo patch phá hủy dữ liệu khi chưa có phương án và tiêu chí xử lý được xác nhận.

## 36. Payroll Data Readiness

Chỉ kiểm kê dữ liệu đầu vào phục vụ Payroll trong tương lai.

Kiểm tra các nguồn dữ liệu thực tế:

- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Salary-related fields.
- Allowance-related fields.
- LeaveDays.
- Overtimes.
- Duty records.
- Workdays.
- Attendances.

Đối với từng nguồn:

- Table.
- Required business references đã xác minh.
- Data completeness.
- Effective dates.
- Precision.
- Historical context.
- Integrity issues.
- Verification status.
- Known limitations.

Không tự xác định toàn bộ field bắt buộc của Payroll khi chưa có yêu cầu nghiệp vụ.

Không tự tính lương.

Không tự tạo bảng Payroll.

Không thiết kế công thức thuế, bảo hiểm hoặc phụ cấp.

Phase 17 chờ người dùng cung cấp nghiệp vụ.

## 37. Checkpoint 16.4.G — Findings and Severity

Phân loại findings:

- SCHEMA_MISMATCH.
- TABLE_MAPPING_BUG.
- ENTITY_MAPPING_BUG.
- DATATYPE_MISMATCH.
- NULL_SEMANTICS_BUG.
- SOFT_DELETE_BUG.
- AUDIT_FIELD_BUG.
- ORPHAN_RECORD.
- DUPLICATE_RECORD.
- INVALID_REFERENCE.
- HISTORICAL_DATA_RISK.
- PRECISION_RISK.
- DATE_TIME_RISK.
- PERSISTENCE_RISK.
- SHARED_DATABASE_COMPATIBILITY_RISK.
- PAYROLL_DATA_GAP.
- TEST_COVERAGE_GAP.
- NEEDS_BUSINESS_CONFIRMATION.
- NEEDS_APPROVAL.

Severity:

P0 — Critical:

- Có thể làm mất dữ liệu.
- Có thể ghi sai dữ liệu hàng loạt.
- Có thể gây sai nghiêm trọng kết quả công.
- Có thể làm hỏng database dùng chung.

P1 — High:

- Sai mapping nghiệp vụ.
- Sai historical context.
- Sai association.
- Duplicate hoặc orphan có ảnh hưởng trực tiếp nghiệp vụ.
- Mất precision quan trọng.

P2 — Medium:

- Data inconsistencies cần xử lý.
- Thiếu index hoặc constraint cần đánh giá.
- Thiếu kiểm thử.
- Rủi ro tương thích chưa nghiêm trọng.

P3 — Low:

- Documentation mismatch.
- Naming inconsistency.
- Các vấn đề không ảnh hưởng trực tiếp dữ liệu.

Không tạo findings giả.

Không kết luận dữ liệu lỗi khi chưa xác minh business rules.

## 38. Fix Policy

Được phép sửa tối thiểu HRM V2 khi chứng minh được:

- Table mapping sai.
- Association mapping sai.
- Entity accessibility sai.
- Datatype casting sai.
- Query sử dụng field không tồn tại.
- Soft-delete condition sai so với nghiệp vụ đã xác nhận.
- Audit handling sai.
- Persistence bug rõ ràng.

Đối với mỗi lỗi source:

1. Ghi nhận root cause.
2. Ghi source reference.
3. Tạo regression test nếu khả thi.
4. Sửa tối thiểu.
5. Chạy lại test liên quan.
6. Kiểm tra consumer bị ảnh hưởng.
7. Cập nhật technical backlog.

Không sửa dữ liệu database thật.

Không tự thay đổi business rules.

Không sửa Frontend đã hoàn thành.

Không thực hiện lại Backend Regression diện rộng ngoài các test cần thiết.

Không thay đổi các cơ chế bảo vệ Attendance.

Nếu cần sửa schema hoặc dữ liệu, chỉ lập đề xuất NEEDS_APPROVAL.

## 39. Final Regression Testing

Sau khi hoàn thành audit và các source fixes được phép:

- Chạy PHP syntax checks.
- Chạy Table và Entity tests liên quan.
- Chạy Service tests liên quan.
- Chạy persistence tests an toàn.
- Chạy PHPUnit regression suite đã xác minh an toàn.
- Kiểm tra database isolation.
- Kiểm tra git diff --check.

Báo cáo:

- Total tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.

Không chạy integration tests có nguy cơ fallback sang runtime hrm.

Không đánh dấu PASS cho test chưa chạy.

Phân biệt:

- Static schema verification.
- Runtime metadata verification.
- Actual data integrity verification.
- Isolated database integration testing.

## 40. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-04-database-integrity-review.md.
- docs/migration/database-schema-compatibility-matrix.md.
- docs/migration/database-field-mapping-matrix.md.
- docs/migration/database-relationship-inventory.md.
- docs/testing/database-integrity-audit-report.md.
- docs/testing/database-integrity-findings.md.
- docs/testing/database-duplicate-orphan-report.md.
- docs/business/shared-database-compatibility.md.
- docs/migration/database-remediation-proposals.md.
- docs/migration/phase-16-05-readiness-review.md.

Cập nhật:

- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/migration/module-inventory.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/business/payroll-source-data.md.

Sử dụng tài liệu tương đương nếu đã tồn tại.

Không tạo tài liệu trùng lặp.

Không đưa credentials, thông tin lương hoặc dữ liệu nhân viên thật vào repository.

## 41. Execution Strategy

Thực hiện tuần tự theo checkpoint.

### 16.4.A — Schema Inventory

- Database access safety.
- Schema inventory.
- Reference vs runtime schema.
- Schema discrepancies.

### 16.4.B — ORM Compatibility

- Table mappings.
- Entity mappings.
- Field mapping.
- Datatypes.
- NULL.
- Defaults.
- Soft delete.
- Audit fields.

### 16.4.C — Referential Integrity

- Organization.
- Employees.
- WorkHistories.
- Employee records.
- Contracts.
- AppendixContracts.
- Logical relationships.
- Orphan detection.

### 16.4.D — Attendance Integrity

- Attendance configuration.
- LeaveDays.
- Overtimes.
- Duty.
- AttendanceLogs.
- Workdays.
- Attendances.
- Historical context.
- Attendance safety blockers.

### 16.4.E — Data Quality

- Business keys.
- Duplicate detection.
- Date/time.
- Precision.
- Character set.
- Collation.
- Index inventory.

### 16.4.F — Persistence and Compatibility

- Transaction integrity.
- Shared database compatibility.
- Read-only SQL scripts.
- Data repair proposals.
- Payroll data readiness.

### 16.4.G — Final Review

- Findings.
- Minimal source fixes nếu cần.
- Regression testing.
- Documentation.
- Phase 16.5 readiness.

Cập nhật checkpoint ngay sau mỗi nhóm.

Không thực hiện lại nhóm đã hoàn thành và có bằng chứng.

Hạn chế tạo nhiều subagents song song.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 42. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 16.1.
- Không thực hiện lại Phase 16.2.
- Không thực hiện lại Phase 16.3.
- Không thực hiện lại Phase 16.3.1.
- Không thay đổi Frontend.
- Không thay đổi SweetAlert2.
- Không thay đổi database schema.
- Không import lại database.
- Không chạy database migrations.
- Không thêm foreign key.
- Không thêm unique constraint.
- Không thêm hoặc xóa index.
- Không tự cấp quyền.
- Không tự tạo database account.
- Không tự sửa dữ liệu runtime.
- Không tự xóa dữ liệu trùng.
- Không tự xóa orphan records.
- Không tự chuẩn hóa NULL.
- Không tự cập nhật audit fields.
- Không tự thay đổi ID.
- Không tự merge dữ liệu.
- Không sửa WorkHistories thật.
- Không sửa Workdays thật.
- Không sửa Attendances thật.
- Không mở khóa ghi đè bảng công.
- Không chạy tính công thật.
- Không chạy phân tích ngày công thật.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không tự thay đổi thuật toán.
- Không tự thay đổi nghiệp vụ.
- Không triển khai Payroll.
- Không nâng cấp dependencies.
- Không refactor diện rộng.
- Không tự commit hoặc push.

Chỉ thực hiện Database Integrity Audit và các source fixes tối thiểu đã được chứng minh trong phạm vi cho phép.

## 43. Final Report

Báo cáo cuối Phase 16.4 theo các nhóm:

### A. Audit Environment

- Database engine và version.
- Schema reference.
- Runtime metadata access status.
- Runtime read-only data access status.
- Test datasource status.
- Các giới hạn kiểm thử.

### B. Schema Inventory

- Tổng số bảng trong phạm vi.
- Tổng số columns đã kiểm tra.
- Schema mismatches.
- Datatype mismatches.
- Missing mappings.
- Default và nullable differences.

### C. Referential Integrity

- Relationships đã kiểm tra.
- Orphan records.
- Invalid references.
- Deleted parent references.
- Historical reference issues.
- Organization hierarchy findings.

### D. Data Quality

- Duplicate business keys.
- NULL/default findings.
- Soft-delete findings.
- Audit findings.
- Date/time findings.
- Decimal precision findings.
- Character set và collation findings.

### E. Attendance Integrity

- Attendance configuration.
- AttendanceLogs.
- Workdays.
- Attendances.
- Historical context.
- Manual adjustment protection.
- Recalculation safety.
- Existing runtime write blockers.

### F. Shared Database Compatibility

- V1/V2 schema compatibility.
- Cross-version read compatibility.
- Cross-version write compatibility.
- Concurrent write risks.
- Modules fully verified.
- Modules partially verified.
- Modules not verified.

### G. Findings and Remediation

- P0.
- P1.
- P2.
- P3.
- Các lỗi source đã sửa.
- Các lỗi chưa sửa.
- SQL audit scripts.
- Data repair proposals.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

### H. Testing

- Static checks.
- Read-only runtime checks.
- Unit tests.
- Regression tests.
- Isolated integration tests.
- Tests chưa thực hiện.
- Kết quả PHPUnit thực tế.

### I. Payroll Readiness

- Data sources hiện có.
- Integrity issues.
- Data limitations.
- Dependencies.
- Các vấn đề cần xác nhận khi phân tích Payroll.

### J. Final Readiness

- Danh sách file tạo mới.
- Danh sách file chỉnh sửa.
- Các tài liệu đã cập nhật.
- Remaining blockers.
- Technical backlog.
- Database changes: NONE nếu thực tế không có thay đổi.
- Runtime data changes: NONE nếu thực tế không có thay đổi.
- Điều kiện bắt đầu Phase 16.5.

Trạng thái kiểm tra:

- VERIFIED.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- FAILED.
- BLOCKED.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Chỉ đánh dấu READY_FOR_PHASE_16_5 khi hoàn thành phạm vi audit có thể thực hiện an toàn và không còn blocker ngăn cản Permission & Security Audit.

Không coi READY_FOR_PHASE_16_5 là production ready.

Không tuyên bố toàn bộ database sạch nếu chưa kiểm tra dữ liệu thực tế.

Dừng lại sau Phase 16.4.

Không tự chuyển sang Phase 16.5.

# Phase 16.5 — Permission & Security Audit

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Các checkpoint đã hoàn thành:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.
- Phase 16.4 — Database Integrity Audit.

Tiếp tục Phase 16.5 — Permission & Security Audit.

HRM V2 hiện có nền tảng Authentication, Authorization, Users, Roles, Permissions, RolePermissions, UserPermissions, PermissionService, BasePolicy và CrudTablePolicy.

Xác minh kiến trúc thực tế từ source.

Mục tiêu là kiểm chứng và hoàn thiện bảo mật của hệ thống hiện tại.

Không xây dựng lại hệ thống phân quyền.

Không thực hiện lại các Phase đã hoàn thành.

Không thay đổi giao diện đã ổn định ngoài các lỗi bảo mật liên quan trực tiếp.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management vẫn ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Không triển khai Payroll.

## 2. Objectives

1. Kiểm tra Authentication.
2. Kiểm tra Authorization.
3. Kiểm tra Users, Roles và Permissions.
4. Kiểm tra RolePermissions và UserPermissions override.
5. Kiểm tra PermissionService.
6. Kiểm tra BasePolicy và CrudTablePolicy.
7. Kiểm tra toàn bộ Module Policies.
8. Kiểm tra Controller authorization.
9. Kiểm tra Routes và API endpoints.
10. Kiểm tra menu và quyền thao tác trên UI.
11. Kiểm tra phạm vi dữ liệu.
12. Kiểm tra Session và Password Security.
13. Kiểm tra SQL Injection, XSS, CSRF, IDOR và Mass Assignment.
14. Kiểm tra bảo mật file upload/download nếu có.
15. Kiểm tra bảo mật Commands và external integrations.
16. Bảo vệ thông tin nhân viên và dữ liệu nhạy cảm.
17. Bổ sung Security Regression Tests.
18. Sửa các lỗi bảo mật đã được chứng minh.
19. Đánh giá sơ bộ Payroll Security Readiness.
20. Chuẩn bị Phase 16.6.

Nguyên tắc:

- Security First.
- Deny by Default.
- Least Privilege.
- Server-side Authorization.
- Business Compatibility.
- Evidence-based Fixes.
- Minimal Refactoring.
- No Production Data Mutation.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

Chỉ chỉnh sửa HRM V2.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Không tự thay đổi dữ liệu runtime.

## 4. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/permission-mapping.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/phase-16-02-backend-regression-review.md.
- docs/migration/phase-16-03-frontend-ui-regression-review.md.
- docs/migration/phase-16-03-01-sweetalert2-dialog-standardization.md.
- docs/migration/phase-16-04-database-integrity-review.md.
- docs/migration/phase-16-05-readiness-review.md.
- docs/migration/phase-15-11-deep-algorithm-review.md.
- docs/migration/technical-backlog.md.
- docs/migration/migration-progress.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/backend-regression-report.md.
- docs/testing/database-integrity-audit-report.md.
- docs/business/shared-database-compatibility.md.
- docs/business/attendance-recalculation-safety.md.
- docs/business/payroll-source-data.md.

Xác minh tên và đường dẫn thực tế.

Sử dụng tài liệu tương đương nếu đã có.

Không tạo tài liệu trùng lặp.

## 5. Pre-audit Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file chưa được Git tracking.
- Kết quả Phase 16.4.
- Các database findings chưa xử lý.
- Các security findings từ Phase trước.
- Technical backlog.
- Các blocker.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.
- Kết quả kiểm thử gần nhất.

Không giả định tất cả findings Phase 16.4 đã được xử lý.

Không ghi đè thay đổi của người dùng.

Xác định security audit scope dựa trên module inventory hiện có.

## 6. Checkpoint 16.5.A — Security Architecture Inventory

Kiểm kê kiến trúc bảo mật thực tế.

Review:

- Application.php.
- Middleware configuration.
- AuthenticationService configuration.
- AuthorizationService configuration.
- AppController.
- Routes.
- Session configuration.
- Cookie configuration.
- CSRF middleware.
- Authentication plugin.
- Authorization plugin.
- UsersController.
- RolesController.
- PermissionsController.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- Module Policies.
- Menu configuration.
- Common APIs.
- Các authentication hoặc authorization helpers khác.

Lập Security Call Graph:

Request → Middleware → Authentication → Controller → Authorization → Policy → PermissionService → Business Logic → Response.

Xác minh thứ tự thực tế.

Đối với mỗi thành phần:

- File.
- Class.
- Method.
- Responsibility.
- Input.
- Output.
- Dependencies.
- Failure behavior.
- Existing tests.

Không tạo kiến trúc Authentication hoặc Authorization mới.

## 7. Test Environment Safety

Trước khi thực hiện security testing, xác minh:

- Application URL.
- Test datasource.
- Authentication test environment.
- Test accounts.
- Test permissions.
- API mocks.
- External integrations.
- Runtime write guards.

Chỉ thực hiện security tests trên môi trường cục bộ hoặc môi trường test độc lập đã xác minh an toàn.

Không thực hiện active security scanning trên production.

Không brute-force tài khoản thật.

Không đăng nhập bằng tài khoản người dùng thật để thử quyền ngoài phạm vi.

Không tự tạo Users, Roles hoặc Permissions trong database hrm.

Không tự cấp quyền.

Không ghi dữ liệu test vào runtime database.

Không chạy các security tests có side effects nếu chưa xác minh datasource.

Nếu thiếu môi trường an toàn:

- Chỉ thực hiện static review.
- Chạy các offline tests đã xác minh.
- Sử dụng mock hoặc synthetic fixtures.
- Ghi NOT_TESTED hoặc BLOCKED cho integration tests chưa thực hiện.

## 8. Checkpoint 16.5.B — Authentication Audit

Review Authentication implementation hiện hành.

Kiểm tra:

- Login.
- Logout.
- Identity resolution.
- Login identifier.
- Password verification.
- User status.
- Deleted user handling.
- Disabled user handling.
- Session authentication.
- Authentication middleware.
- Unauthenticated request handling.
- Login redirect.
- Session expiration.
- Logout invalidation.

Kiểm thử:

- Đăng nhập hợp lệ.
- Sai mật khẩu.
- Username không tồn tại.
- Username rỗng.
- Password rỗng.
- Tài khoản không hoạt động.
- Tài khoản đã xóa.
- Request không có session.
- Session hết hạn.
- Session sau khi logout.
- Truy cập protected URL khi chưa đăng nhập.

Không thay đổi business rules về trạng thái tài khoản nếu chưa xác nhận.

Không tự tạo cơ chế Authentication thứ hai.

## 9. Password Security

Review:

- Password hashing.
- Password verification.
- Password update.
- Password reset nếu có.
- Password validation.
- Legacy password compatibility.
- Password fields trong Entity.
- Password fields trong API responses.

Xác minh không lưu mật khẩu dạng plaintext.

Kiểm tra:

- Password có bị log hay không.
- Password có bị trả về JSON hay không.
- Password hash có bị trả về API hay không.
- Mật khẩu rỗng khi Edit có ghi đè password hiện tại hay không.
- Hash mới có bị hash lại ngoài ý muốn hay không.
- Password update có yêu cầu quyền phù hợp hay không.

Không tự đổi toàn bộ mật khẩu người dùng.

Không tự thay đổi thuật toán hash nếu ảnh hưởng compatibility với HRM V1.

Nếu phát hiện legacy password risk, lập remediation proposal riêng.

Không đưa password hoặc hash thực tế vào báo cáo.

## 10. Session and Cookie Security

Kiểm tra configuration và behavior thực tế:

- Session lifetime.
- Session ID regeneration.
- Session fixation protection.
- Login session.
- Logout session.
- Session timeout.
- Cookie HttpOnly.
- Cookie Secure.
- Cookie SameSite.
- Cookie path.
- Cookie domain.
- HTTPS behavior.

Đặc biệt kiểm tra HRM V1 và HRM V2 có nguy cơ dùng chung hoặc xung đột session cookie hay không nếu được triển khai trên cùng domain.

Không tự thay đổi production domain hoặc HTTPS configuration.

Không bật cấu hình khiến môi trường local không thể đăng nhập.

Phân biệt cấu hình Development và Production.

Nếu cần production configuration changes, ghi NEEDS_APPROVAL và hướng dẫn cụ thể.

## 11. Login Abuse Protection

Kiểm tra hệ thống hiện có cơ chế:

- Rate limiting.
- Login attempt monitoring.
- Account lockout.
- Generic authentication error message.
- Security logging.

Không tự xây dựng Redis hoặc rate-limit infrastructure mới.

Không tự thay đổi policy khóa tài khoản.

Không chạy brute-force tests trên tài khoản thật.

Nếu thiếu cơ chế bảo vệ phù hợp, lập security finding và đề xuất giải pháp tương thích kiến trúc hiện tại.

Không tự thêm nghiệp vụ xác thực OTP hoặc MFA ngoài phạm vi.

## 12. Checkpoint 16.5.C — Permission Architecture Audit

Review toàn bộ hệ thống:

- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions.
- Các bảng quan hệ thực tế.
- PermissionService.
- Permission resolution.
- Permission cache nếu có.
- Policy integration.
- Menu integration.

Xác định:

- Cách một User được gán Role.
- Cách Role nhận Permissions.
- Cách User nhận quyền riêng.
- Quy tắc override.
- Quy tắc từ chối quyền.
- Quy tắc xử lý permission không tồn tại.
- Quy tắc xử lý Role bị xóa hoặc vô hiệu hóa.
- Quy tắc xử lý Permission không còn hợp lệ.
- Cơ chế cập nhật quyền có hiệu lực.

Không tự thay đổi quy tắc phân quyền hiện tại.

Không mặc định RolePermissions và UserPermissions chỉ được cộng quyền với nhau.

Xác minh chính xác precedence từ source.

## 13. PermissionService Audit

Review implementation thực tế của PermissionService.

Đặc biệt:

hasPermission(userId, permissionCode)

Kiểm tra:

- Valid user.
- Invalid user.
- Missing user.
- Disabled user.
- Valid permission code.
- Invalid permission code.
- Missing permission code.
- Role permissions.
- User overrides.
- Deleted roles nếu có.
- Deleted permissions nếu có.
- Duplicate permission assignments.
- Permission code case sensitivity.
- Cached permission results.
- Exception handling.

Kiểm tra fail-closed behavior.

Nếu permission lookup thất bại, không được tự động cho phép thao tác ghi dữ liệu.

Không tạo PermissionService thứ hai.

Không tạo Generic Authorization Engine mới.

Nếu phát hiện lỗi, sửa tối thiểu và kiểm thử toàn bộ consumer liên quan.

## 14. Permission Resolution Matrix

Lập test matrix dựa trên business semantics hiện hành.

Các tình huống khảo sát:

- Role có quyền, User không có override.
- Role không có quyền, User được cấp quyền riêng.
- Role có quyền, User có deny override nếu hỗ trợ.
- Role không có quyền, User không có quyền riêng.
- User có nhiều Roles nếu hỗ trợ.
- Role bị xóa.
- Permission bị xóa.
- User bị vô hiệu hóa.
- Permission code không tồn tại.
- Quyền vừa được cấp.
- Quyền vừa bị thu hồi.

Đối với mỗi case:

- Role permissions.
- User permissions.
- Effective permission.
- Expected result.
- Actual result.
- Source reference.
- Test evidence.

Không tự phát minh cơ chế explicit deny nếu schema hiện tại không hỗ trợ.

Nếu UserPermissions chỉ hỗ trợ cấp thêm quyền, ghi nhận chính xác semantics đó.

Không thay đổi schema để phục vụ test matrix.

## 15. Permission Cache and Invalidation

Nếu PermissionService sử dụng cache, kiểm tra:

- Cache scope.
- Cache key.
- User ID.
- Role ID nếu liên quan.
- Permission code.
- Cache lifetime.
- Cache invalidation.
- Session interaction.

Kiểm tra trường hợp:

- Cấp thêm quyền.
- Thu hồi quyền.
- Thay đổi Role.
- Vô hiệu hóa User.
- Xóa Role.
- Cập nhật UserPermissions.

Không để dữ liệu cache của User A được sử dụng cho User B.

Không để quyền đã bị thu hồi tồn tại ngoài thời gian được chính sách cho phép.

Nếu hệ thống không có permission cache, không tự bổ sung persistent cache trong Phase này.

Performance Audit sẽ thực hiện ở Phase 16.7.

## 16. System Administration Security

Kiểm tra:

- UsersController.
- RolesController.
- PermissionsController.
- RolePermissions.
- UserPermissions.
- Các API quản lý tài khoản và phân quyền.

Đặc biệt kiểm tra privilege escalation.

Người dùng không có quyền phù hợp không được:

- Tạo tài khoản quản trị.
- Tự nâng quyền.
- Tự gán Role.
- Tự cấp UserPermissions.
- Chỉnh sửa quyền của Role ngoài phạm vi cho phép.
- Chỉnh sửa tài khoản khác trái quyền.
- Vô hiệu hóa tài khoản trái quyền.
- Thay đổi password của tài khoản khác trái quyền.

Review mass assignment và request field whitelist.

Không tự tạo quy tắc mới về cấp quyền nếu nghiệp vụ quản trị chưa xác nhận.

Nếu phát hiện policy gap, ghi NEEDS_BUSINESS_CONFIRMATION và giữ hành vi an toàn.

Không tự thay đổi Role hoặc Permission IDs hiện có.

## 17. BasePolicy and CrudTablePolicy Audit

Review:

- BasePolicy.
- CrudTablePolicy.
- Các policy helpers.
- Identity extraction.
- Current user resolution.
- Permission mapping.

Kiểm tra các methods thực tế:

- canView().
- canCreate().
- canEdit().
- canDelete().
- Các methods nghiệp vụ khác.

Xác minh:

- Permission prefix.
- Permission suffix.
- Module mapping.
- User ID mapping.
- Default allow/deny behavior.
- Invalid identity behavior.
- Missing permission behavior.

Không mặc định tất cả methods trên đều tồn tại với đúng tên.

Đối chiếu implementation thực tế.

Kiểm tra các Module Policies có kế thừa đúng BasePolicy hoặc CrudTablePolicy.

Không tạo nhiều implementation phân quyền trùng lặp.

## 18. Checkpoint 16.5.D — Full Module Permission Audit

Sử dụng module inventory và permission mapping từ Phase 16.1.

Kiểm tra tất cả module thực tế:

- System Core.
- Master Data.
- OrgStructures.
- Employees.
- WorkHistories.
- Employee Records.
- Rewards.
- Disciplines.
- Contracts.
- AppendixContracts.
- Currencies.
- SalaryRanks.
- SalaryRankDetails.
- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management.
- AttendanceLogs.
- Workday Analysis.
- Workdays.
- Attendances.
- Các Reports và APIs hiện có.

Đối với từng module:

- Controller.
- Policy.
- Route.
- Action.
- HTTP method.
- Permission code.
- Authorization call.
- UI action.
- Existing test.
- Verification status.

Không chỉ kiểm tra index().

Kiểm tra toàn bộ public actions có thể truy cập.

## 19. Controller Authorization Audit

Đối với mỗi Controller, kiểm tra:

- index().
- getList() hoặc search().
- view().
- add().
- edit().
- delete().
- save().
- export().
- import().
- lookup().
- Các AJAX actions.
- Các business actions thực tế.

Kiểm tra việc sử dụng:

- authorize().
- authorizeModel().
- hasPermission().
- skipAuthorization().
- allowUnauthenticated().
- Các cơ chế authorization thực tế khác.

Không mặc định mọi action đều sử dụng cùng một authorization pattern.

Đặc biệt xác minh các trường hợp bỏ qua authorization.

Mỗi trường hợp bypass phải có lý do hợp lệ và được ghi nhận.

Không cho phép skipAuthorization chỉ để tránh framework exception.

Không coi việc menu bị ẩn là bằng chứng Controller đã được bảo vệ.

## 20. CRUD Permission Matrix

Kiểm tra các permissions hiện hành:

- module.view.
- module.create.
- module.edit.
- module.delete.

Và các permissions nghiệp vụ bổ sung thực tế.

Đối với mỗi action, kiểm thử:

- Unauthenticated.
- Authenticated without permission.
- Authenticated with view only.
- Authenticated with required permission.
- User override.
- Disabled user nếu phù hợp.

Kiểm tra cả:

- Truy cập trực tiếp URL.
- Gọi AJAX endpoint.
- Form submit.
- API request.

Xác minh unauthorized requests không thay đổi database.

Không chỉ kiểm tra HTTP status code.

Kiểm tra response và side effects khi môi trường test cho phép.

Không tự cấp permission mới nếu chưa có approval.

## 21. Data Scope and IDOR Audit

Kiểm tra nguy cơ Insecure Direct Object Reference.

Đối với các endpoints nhận:

- User ID.
- Employee ID.
- Organization ID.
- Contract ID.
- Appendix ID.
- WorkHistory ID.
- LeaveDay ID.
- Overtime ID.
- Duty ID.
- Workday ID.
- Attendance ID.
- File ID.
- Các record identifiers khác.

Xác minh:

- Record có tồn tại không.
- User có quyền chức năng không.
- User có quyền truy cập bản ghi cụ thể không, nếu hệ thống có data scope.
- Record thuộc đúng parent context không.
- ID trong URL và request payload có mâu thuẫn không.
- Child record thuộc đúng parent record không.

Đặc biệt:

- AppendixContracts phải được kiểm tra quan hệ với Contract thực tế.
- Employee-related records phải thuộc đúng Employee.
- Không tin tưởng Organization IDs do frontend truyền lên.
- Không để thay đổi record ID vượt qua các giới hạn hiện hành.

Nếu HRM V2 hiện chỉ phân quyền theo chức năng mà chưa có data scope theo chi nhánh, đơn vị hoặc nhân viên:

- Ghi nhận trạng thái thực tế.
- Đánh giá rủi ro.
- Không tự phát minh data scope mới.
- Đề xuất policy cần người dùng xác nhận.

Không tự áp dụng giới hạn dữ liệu làm thay đổi nghiệp vụ hiện hành.

## 22. Attendance Permission and Safety

Review toàn bộ quyền liên quan:

- AttendanceLogs.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- Các Commands liên quan.

Phân biệt quyền:

- Xem dữ liệu.
- Phân tích ngày công.
- Tính công.
- Tính công lại.
- Điều chỉnh công nếu có.
- Export nếu có.

Không mặc định tất cả các quyền trên đã tồn tại.

Xác minh permission codes thực tế.

Đặc biệt bảo toàn:

- Runtime write guards.
- Recalculation protection.
- Manual adjustment safety.
- Overwrite protection.
- Employee scope validation.
- Date range validation.

Không để người dùng chỉ có quyền xem thực hiện tính công.

Không để CLI hoặc API trở thành đường đi bypass cơ chế bảo vệ dữ liệu.

Không mở khóa ghi đè bảng công.

Không chạy tính công thật.

## 23. Common API and Lookup Security

Review:

- OptionService endpoints.
- CommonApiController nếu có.
- Employee Lookup.
- Organization Tree APIs.
- Address lookup.
- Dropdown endpoints.
- Các APIs dùng chung khác.

Kiểm tra:

- Authentication requirements.
- Authorization requirements.
- Data scope nếu có.
- Request filters.
- Pagination.
- Response fields.
- Data minimization.
- Error handling.

Không trả toàn bộ hồ sơ nhân viên chỉ để hiển thị mã và tên trong Dropdown.

Không trả password hash.

Không trả thông tin tài khoản ngân hàng không cần thiết.

Không trả mức lương hoặc thông tin hợp đồng nhạy cảm ngoài mục đích API.

Không tự thay đổi OptionService response contract nếu ảnh hưởng consumer.

Chỉ sửa lỗi lộ dữ liệu đã được chứng minh.

## 24. Menu and UI Permission Consistency

Kiểm tra consistency giữa:

- Menu configuration.
- Page access.
- Toolbar.
- Add button.
- Edit button.
- Delete button.
- Export button.
- Calculate button.
- API authorization.
- Module Policy.

Phân biệt:

- UI visibility.
- Actual server-side authorization.

Nếu người dùng không có quyền:

- UI không hiển thị action theo quy chuẩn hiện tại.
- Backend vẫn từ chối direct requests.

Giữ nguyên giao diện đã hoàn thành ở Phase 16.3.

Giữ nguyên SweetAlert2 ở Phase 16.3.1.

Không redesign hệ thống menu.

Chỉ sửa lỗi hiển thị quyền đã được chứng minh.

## 25. Checkpoint 16.5.E — Application Security Audit

Review các nhóm rủi ro bảo mật:

- Broken Access Control.
- Authentication failures.
- SQL Injection.
- Cross-site Scripting.
- Cross-site Request Forgery.
- Mass Assignment.
- Insecure Direct Object Reference.
- Sensitive Data Exposure.
- Security Misconfiguration.
- File handling risks.
- Vulnerable dependencies.
- Unsafe external integrations.

Sử dụng các nhóm rủi ro OWASP làm khung kiểm tra.

Không tuyên bố chứng nhận OWASP compliance nếu không có phạm vi và bằng chứng phù hợp.

Chỉ kiểm thử trên môi trường được phép và cô lập.

Không thực hiện destructive security tests.

## 26. SQL Injection Audit

Review toàn bộ:

- ORM queries.
- Query Builder.
- Raw SQL.
- Dynamic conditions.
- Search filters.
- Sorting.
- Grouping.
- Dynamic column names.
- Dynamic table names.
- IN conditions.
- Date range filters.

Kiểm tra user input có được parameter binding hoặc xử lý an toàn không.

Đặc biệt kiểm tra:

- Keyword.
- Employee IDs.
- Organization IDs.
- Sort column.
- Sort direction.
- Date filters.
- Report parameters.
- Export parameters.

Đối với dynamic identifiers, sử dụng whitelist phù hợp.

Không tự nối user input vào SQL.

Không chạy payload có khả năng sửa hoặc xóa dữ liệu production.

Sử dụng static review và isolated regression tests.

## 27. XSS Audit

Review:

- PHP templates.
- HTML output.
- jqxGrid cell renderers.
- Tooltip.
- Dropdown item rendering.
- Notification.
- SweetAlert2.
- PNotify.
- Dynamic HTML.
- JavaScript string interpolation.

Kiểm tra dữ liệu do người dùng nhập được hiển thị an toàn.

Đặc biệt:

- Tên nhân viên.
- Tên danh mục.
- Tên đơn vị.
- Ghi chú.
- Nội dung hợp đồng.
- Lỗi trả về từ API.
- Tên file.

Ưu tiên escaping phù hợp ngữ cảnh.

Không thay đổi toàn bộ renderer ngoài phạm vi lỗi.

Không sử dụng SweetAlert2 html option với dữ liệu chưa được xử lý an toàn.

Không làm mất tiếng Việt hoặc nội dung nghiệp vụ hợp lệ.

Không thực hiện XSS tests trên dữ liệu thật.

## 28. CSRF and HTTP Method Audit

Review:

- CSRF middleware.
- CSRF token.
- AJAX requests.
- Axios configuration.
- Form submit.
- SweetAlert2 confirmation actions.
- CakePHP FormHelper.
- Delete links.
- postLink nếu có.

Kiểm tra các thao tác ghi sử dụng HTTP method phù hợp.

Không cho phép GET thực hiện:

- Add.
- Edit.
- Delete.
- Permission changes.
- CalculateAttendance.
- Recalculate.
- Các thao tác ghi khác.

Kiểm tra request không có CSRF token hoặc token không hợp lệ bị từ chối theo cơ chế hiện hành.

Không tự disable CSRF để sửa lỗi AJAX.

Không thay đổi toàn bộ API authentication architecture.

Nếu API riêng có cơ chế xác thực khác, xác minh và tài liệu hóa chính xác.

## 29. Mass Assignment Audit

Review:

- Entity accessible fields.
- patchEntity().
- newEntity().
- Request payload.
- Field whitelist.
- Hidden fields.
- Audit fields.
- System-managed fields.

Đặc biệt kiểm tra người dùng không thể tự truyền:

- Primary key ngoài trường hợp được phép.
- Role ID trái quyền.
- Permission assignments trái quyền.
- created_by.
- modified_by.
- is_deleted.
- System-managed timestamps.
- Attendance protection flags nếu có.
- Các calculated fields được bảo vệ.

Không tự thay đổi toàn bộ Entity accessibility mà chưa phân tích consumer.

Chỉ sửa các field có nguy cơ ghi trái phép đã được chứng minh.

Không làm hỏng partial update semantics.

## 30. Request Validation and Resource Limits

Kiểm tra:

- Invalid IDs.
- Negative IDs.
- Missing parameters.
- Unexpected arrays.
- Unexpected strings.
- Invalid dates.
- Oversized requests.
- Large pagination limits.
- Large employee ID arrays.
- Large organization ID arrays.
- Excessive date ranges.

Kiểm tra khả năng gây tải bất thường cho:

- Employee Lookup.
- Reports.
- Workday Analysis.
- Attendances.
- Export.
- Các endpoints truy vấn lớn.

Không tự giới hạn kỳ công hoặc số nhân viên làm thay đổi nghiệp vụ nếu chưa có quyết định.

Nếu cần request limits mới, đề xuất phạm vi phù hợp và ghi NEEDS_APPROVAL.

Không thực hiện load testing trên runtime trong Phase này.

## 31. File Upload and Download Security

Kiểm tra các chức năng file thực tế nếu tồn tại:

- Employee profile images.
- Employee documents.
- Contract attachments.
- Import files.
- Export files.
- Các file nghiệp vụ khác.

Review:

- Authentication.
- Authorization.
- File type validation.
- File size.
- Extension.
- MIME type.
- File naming.
- Storage path.
- Path traversal.
- Executable upload risk.
- File download authorization.
- Direct URL access.

Không tự xây dựng file storage architecture mới.

Không xóa hoặc di chuyển file thật.

Không đọc file cá nhân ngoài phạm vi kiểm thử.

Không thực hiện upload payload nguy hiểm trên production.

Nếu file nghiệp vụ được lưu dưới webroot và có nguy cơ truy cập không qua authorization, đánh giá tác động và lập phương án bảo vệ phù hợp.

## 32. Sensitive Data Protection

Kiểm kê các nhóm dữ liệu nhạy cảm:

- Thông tin cá nhân nhân viên.
- Thông tin định danh.
- Ngày sinh.
- Địa chỉ.
- Số điện thoại.
- Email.
- Tài khoản ngân hàng.
- Hồ sơ nhân viên.
- Hợp đồng.
- Mức lương hợp đồng.
- Phụ cấp.
- Dữ liệu chấm công.
- Authentication credentials.

Kiểm tra các vị trí dữ liệu xuất hiện:

- Controller response.
- JSON API.
- Grid.
- Lookup.
- Export.
- Logs.
- Exceptions.
- Browser console.
- Debug toolbar.
- Test fixtures.
- Documentation.
- Screenshots.

Áp dụng data minimization theo mục đích thực tế.

Không tự ẩn các fields nghiệp vụ mà người dùng có quyền cần sử dụng.

Không đưa dữ liệu cá nhân thật vào security report.

Không đưa password hashes hoặc credentials vào logs.

## 33. Export and Report Security

Review các chức năng export hiện có.

Kiểm tra:

- Permission.
- Data scope nếu có.
- Filter scope.
- Employee scope.
- Organization scope.
- Date range.
- File generation.
- Temporary files.
- Download access.
- Sensitive fields.
- Spreadsheet formula injection nếu xuất dữ liệu do người dùng nhập.

Không để export trả nhiều dữ liệu hơn phạm vi người dùng được phép xem.

Không tự tạo export permissions mới nếu chưa có approval.

Không thực hiện export dữ liệu nhân viên thật để làm test fixtures.

Không tự phát triển báo cáo mới.

## 34. Error Handling and Debug Security

Review:

- ErrorHandler.
- Exception handling.
- debug configuration.
- DebugKit nếu có.
- JSON errors.
- HTTP status codes.
- Application logs.
- SQL logs.
- Stack traces.

Đảm bảo production responses không expose:

- Database credentials.
- Internal configuration.
- Full stack traces.
- Local filesystem paths không cần thiết.
- SQL queries chứa thông tin nhạy cảm.
- Password hashes.
- API tokens.
- Session identifiers.

Giữ nguyên JSON Response Contract hiện hành.

Không chuyển tất cả lỗi sang success response.

Không che giấu lỗi bảo mật trong log nội bộ.

Phân biệt development configuration và production configuration.

## 35. Checkpoint 16.5.F — Configuration and Integration Security

Review:

- config/app.php.
- config/app_local.php nếu có.
- .env configuration.
- .gitignore.
- Application bootstrap.
- Datasource configuration.
- SQL Server connection.
- External integration configuration.
- Security salt.
- Session settings.
- Debug configuration.

Kiểm tra secret management.

Không in giá trị credentials ra terminal.

Không đưa secret values vào báo cáo.

Chỉ báo cáo vị trí và loại thông tin nhạy cảm nếu phát hiện.

Không tự xoay vòng credentials.

Không tự thay đổi production configuration.

Nếu phát hiện secret đã được Git tracking, lập remediation proposal và yêu cầu người dùng xử lý phù hợp.

Không tự rewrite Git history.

## 36. Repository and Webroot Security

Kiểm tra cấu trúc triển khai thực tế.

Xác minh document root trỏ đúng webroot hoặc cơ chế bảo vệ tương đương.

Review khả năng exposure của:

- .env.
- config/.
- logs/.
- tmp/.
- tests/.
- docs/.
- data/reference/.
- database/audit/.
- Prompt Archive.
- SQL files.
- Backup files.
- Git metadata.

Không để tài liệu nội bộ hoặc database dump có thể tải xuống công khai.

Chỉ kiểm tra trên local hoặc môi trường test được phép.

Không thử truy cập trái phép vào production.

Không tự xóa schema reference hoặc Prompt Archive.

Nếu deployment configuration chưa an toàn, ghi finding và hướng dẫn remediation.

## 37. Dependency Security Review

Kiểm tra dependencies thực tế:

- composer.json.
- composer.lock.
- CakePHP.
- Authentication plugin.
- Authorization plugin.
- Các PHP libraries.
- jQuery.
- Bootstrap.
- jqxWidgets.
- SweetAlert2.
- Axios.
- Các frontend libraries khác.

Có thể sử dụng audit tools hiện có nếu môi trường hỗ trợ và không làm thay đổi dependencies.

Không tự chạy composer update.

Không nâng cấp package trong Phase này nếu chưa được phê duyệt.

Không coi dependency đã cũ đồng nghĩa có lỗ hổng nếu chưa có bằng chứng.

Đối với mỗi advisory được xác minh:

- Package.
- Installed version.
- Advisory reference.
- Affected versions.
- Severity.
- Applicability.
- Recommended remediation.
- Approval status.

Nếu không truy cập được advisory database, ghi NOT_VERIFIED.

Không tự tạo kết quả security scan.

## 38. CLI and Scheduler Security

Kiểm tra các Command thực tế:

- Attendance synchronization.
- Workday processing.
- Attendance calculation.
- System setup.
- Các Commands nghiệp vụ khác.

Review:

- Arguments.
- Options.
- Input validation.
- Runtime datasource protection.
- File permissions.
- Credential exposure.
- Console logging.
- Exit codes.
- Error handling.
- Write safeguards.

Phân biệt web user permissions với operating-system execution privileges của CLI.

Không giả định CLI tự động được áp dụng web Authentication middleware.

Không để Command bypass các cơ chế bảo vệ bảng công.

Không tự chạy Scheduler.

Không chạy SQL Server synchronization thật.

Không tự sửa Windows Task Scheduler hoặc Cron.

## 39. External Integration Security

Review các integration hiện có.

Đặc biệt SQL Server → MySQL attendance synchronization.

Kiểm tra:

- Connection configuration.
- Credentials handling.
- Query parameterization.
- Connection timeout.
- Error handling.
- Logging.
- Source identity.
- Runtime guards.
- Datasource privileges nếu có thể xác minh an toàn.

Không tự mở rộng database permissions.

Không tự tạo SQL Server user.

Không thay đổi firewall hoặc remote database configuration.

Không chạy external integrations thật trong quá trình security testing.

Không in connection strings chứa credentials.

## 40. Payroll Security Readiness

Chỉ đánh giá nền tảng bảo mật phục vụ Payroll tương lai.

Kiểm tra khả năng mở rộng hiện tại cho:

- Payroll view permissions.
- Payroll calculation permissions.
- Salary information access.
- Payroll adjustment permissions.
- Payslip access.
- Export permissions.
- Salary configuration permissions.
- Audit requirements.
- Data scope.
- Separation of responsibilities.

Các mục trên chỉ là phạm vi phân tích rủi ro và dependency.

Không tạo Payroll permission codes.

Không tạo Payroll Roles.

Không tạo bảng Payroll.

Không xây dựng workflow duyệt lương.

Không tự xác định ai được xem lương của ai.

Không tự thiết kế nghiệp vụ phân quyền tiền lương trước khi người dùng cung cấp requirements.

Cập nhật các vấn đề cần xác nhận cho Phase 17.

## 41. Checkpoint 16.5.G — Security Regression Testing

Review existing security tests.

Bổ sung tests cho các findings đã xác minh.

Nhóm test:

### Authentication

- Invalid credentials.
- Disabled users.
- Unauthenticated requests.
- Logout.
- Session behavior.

### Authorization

- Missing permission.
- Required permission.
- Role permissions.
- User overrides.
- Direct API requests.
- Invalid identity.

### Data Access

- Invalid record ID.
- Parent-child mismatch.
- Unauthorized record access nếu có data scope.
- Unauthorized exports.

### Application Security

- CSRF.
- HTTP methods.
- SQL parameterization.
- XSS escaping.
- Mass assignment.
- Invalid input.
- Sensitive response fields.

### Attendance Safety

- Unauthorized calculation.
- Unauthorized recalculation.
- Runtime guard protection.
- Overwrite protection.
- Invalid scope.

Chỉ sử dụng synthetic fixtures, mocks hoặc test database độc lập đã xác minh.

Không thực hiện các test ghi dữ liệu trên hrm.

Không thực hiện security tests trên production.

Không đánh dấu PASS nếu chỉ kiểm tra static source mà chưa chạy behavior test.

## 42. Security Findings Classification

Phân loại findings:

- AUTHENTICATION_BUG.
- AUTHORIZATION_BUG.
- PERMISSION_MAPPING_BUG.
- USER_OVERRIDE_BUG.
- PRIVILEGE_ESCALATION.
- BROKEN_ACCESS_CONTROL.
- IDOR_RISK.
- SQL_INJECTION_RISK.
- XSS_RISK.
- CSRF_RISK.
- MASS_ASSIGNMENT_RISK.
- SESSION_SECURITY_RISK.
- SENSITIVE_DATA_EXPOSURE.
- FILE_ACCESS_RISK.
- SECRET_EXPOSURE.
- DEPENDENCY_VULNERABILITY.
- SECURITY_MISCONFIGURATION.
- TEST_COVERAGE_GAP.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Severity:

P0 — Critical:

- Authentication bypass.
- Privilege escalation nghiêm trọng.
- Truy cập trái phép dữ liệu nhạy cảm diện rộng.
- Ghi hoặc xóa dữ liệu nghiêm trọng trái phép.
- Lỗ hổng có thể dẫn đến mất quyền kiểm soát hệ thống.

P1 — High:

- Missing server-side authorization.
- Unauthorized record access có tác động đáng kể.
- SQL Injection hoặc XSS có ảnh hưởng nghiêm trọng đã được xác minh.
- Mass Assignment làm thay đổi quyền hoặc dữ liệu được bảo vệ.
- Bypass Attendance runtime guards.

P2 — Medium:

- Security misconfiguration có phạm vi hạn chế.
- Thiếu test bảo mật.
- Data exposure có tác động hạn chế.
- Các hardening gaps cần đánh giá.

P3 — Low:

- Documentation gaps.
- Minor security consistency issues.
- Các cải tiến phòng thủ không có ảnh hưởng trực tiếp nghiêm trọng.

Mỗi finding cần có:

- Finding ID.
- Module.
- File.
- Class hoặc method.
- Route hoặc endpoint nếu có.
- Evidence.
- Expected behavior.
- Actual behavior.
- Impact.
- Severity.
- Recommended fix.
- Verification status.

Không tạo findings giả.

Không phóng đại severity khi chưa có bằng chứng.

## 43. Security Fix Policy

Được phép sửa lỗi đã được chứng minh:

- Missing authorization.
- Sai permission mapping.
- Sai identity handling.
- Sai UserPermissions override.
- Unsafe query construction.
- Thiếu output escaping.
- Mass assignment.
- Sensitive response exposure.
- Unsafe request handling.
- File handling errors.
- Các lỗi bảo mật rõ ràng khác trong HRM V2.

Quy trình:

1. Xác định root cause.
2. Ghi source reference.
3. Tạo test tái hiện nếu khả thi.
4. Sửa lỗi tối thiểu.
5. Chạy lại test.
6. Kiểm tra consumer bị ảnh hưởng.
7. Cập nhật tài liệu.
8. Cập nhật technical backlog.

Không tự thay đổi business permission semantics.

Không tự tạo data scope policy mới.

Không tự thay đổi kiến trúc Authentication hoặc Authorization.

Không tự thực hiện schema changes.

Nếu cần permission records hoặc SQL patch mới:

- Chuẩn bị đề xuất riêng.
- Ghi NEEDS_APPROVAL.
- Không thực thi.
- Không tự cấp quyền cho User hoặc Role.

Không tạm bỏ security guard để làm test PASS.

## 44. Final Regression Testing

Sau khi hoàn thành các security fixes được phép:

- Chạy PHP syntax checks.
- Chạy JavaScript syntax checks nếu có thay đổi liên quan.
- Chạy Authentication tests.
- Chạy Authorization tests.
- Chạy PermissionService tests.
- Chạy Policy tests.
- Chạy Controller tests.
- Chạy Security regression tests.
- Chạy targeted browser tests nếu sửa UI permissions hoặc escaping.
- Chạy toàn bộ PHPUnit suite đã xác minh an toàn.
- Kiểm tra git diff --check.

So sánh kết quả trước và sau.

Báo cáo:

- Total tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.

Không tuyên bố toàn bộ hệ thống an toàn tuyệt đối.

Không coi offline tests là bằng chứng đầy đủ cho production security.

## 45. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-05-permission-security-review.md.
- docs/migration/security-architecture-inventory.md.
- docs/migration/permission-coverage-matrix.md.
- docs/testing/security-audit-report.md.
- docs/testing/security-audit-findings.md.
- docs/testing/security-regression-test-plan.md.
- docs/testing/security-regression-report.md.
- docs/development/security-standard.md.
- docs/setup/production-security-checklist.md.
- docs/migration/phase-16-06-readiness-review.md.

Cập nhật:

- docs/migration/permission-mapping.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/business/payroll-source-data.md nếu có dependency bảo mật liên quan.

Không tạo tài liệu trùng lặp.

Ưu tiên cập nhật tài liệu tương đương đã tồn tại.

Không đưa credentials hoặc dữ liệu nhân viên thật vào repository.

Các security findings phải có bằng chứng cụ thể.

## 46. Execution Strategy

Thực hiện tuần tự:

### 16.5.A — Security Architecture

- Recover context.
- Security inventory.
- Middleware.
- Authentication configuration.
- Authorization configuration.
- Test environment safety.

### 16.5.B — Authentication

- Login.
- Logout.
- Password security.
- Session.
- Cookies.
- Login abuse protection.

### 16.5.C — Permission Core

- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions.
- PermissionService.
- Permission cache.
- BasePolicy.
- CrudTablePolicy.

### 16.5.D — Module Authorization

- Controllers.
- Policies.
- Routes.
- APIs.
- Permission matrix.
- Data scope.
- IDOR.
- Attendance safety.
- UI permission consistency.

### 16.5.E — Application Security

- SQL Injection.
- XSS.
- CSRF.
- HTTP methods.
- Mass Assignment.
- File security.
- Sensitive data.
- Export security.
- Error handling.

### 16.5.F — Configuration and Integrations

- Secrets.
- Repository security.
- Webroot.
- Dependencies.
- CLI.
- Scheduler.
- SQL Server integration.
- Payroll security readiness.

### 16.5.G — Final Security Review

- Findings.
- Minimal security fixes.
- Regression testing.
- Documentation.
- Remaining risks.
- Phase 16.6 readiness.

Cập nhật tiến độ ngay sau mỗi checkpoint.

Không thực hiện lại checkpoint đã có bằng chứng.

Hạn chế sử dụng nhiều subagents song song.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 47. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 16.1.
- Không thực hiện lại Phase 16.2.
- Không thực hiện lại Phase 16.3.
- Không thực hiện lại Phase 16.3.1.
- Không thực hiện lại Phase 16.4.
- Không redesign Frontend.
- Không thay đổi SweetAlert2 ngoài lỗi bảo mật đã xác minh.
- Không xây dựng lại Authentication.
- Không xây dựng lại Authorization.
- Không tạo Permission Engine mới.
- Không tự thay đổi permission precedence.
- Không tự phát minh data scope.
- Không thay đổi database schema.
- Không tự thực hiện SQL patch.
- Không tự cấp quyền.
- Không tự tạo User hoặc Role trên runtime.
- Không tự reset mật khẩu.
- Không tự xoay vòng credentials.
- Không ghi dữ liệu test vào database hrm.
- Không sửa dữ liệu nhân viên thật.
- Không sửa Workdays thật.
- Không sửa Attendances thật.
- Không mở khóa ghi đè bảng công.
- Không chạy tính công thật.
- Không chạy Scheduler.
- Không chạy đồng bộ SQL Server thật.
- Không thực hiện active security attacks trên production.
- Không tự thay đổi production server configuration.
- Không nâng cấp dependencies.
- Không refactor diện rộng.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ thực hiện Permission & Security Audit và sửa các lỗi bảo mật tối thiểu đã được chứng minh trong phạm vi cho phép.

## 48. Final Report

Báo cáo theo các nhóm:

### A. Security Architecture

- Authentication architecture.
- Authorization architecture.
- Middleware.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- Permission resolution.
- Security dependencies.

### B. Authentication

- Login security.
- Password handling.
- Session security.
- Cookie configuration.
- Logout.
- Disabled user handling.
- Remaining authentication risks.

### C. Permissions

- Tổng số permission codes đã kiểm tra.
- Tổng số Controllers.
- Tổng số Policies.
- Tổng số actions.
- Tổng số routes và endpoints đã kiểm tra.
- Missing authorization.
- Permission mapping differences.
- RolePermissions behavior.
- UserPermissions override behavior.
- Permission cache behavior.
- Data scope status.

### D. Application Security

- SQL Injection findings.
- XSS findings.
- CSRF findings.
- IDOR findings.
- Mass Assignment findings.
- File security findings.
- Sensitive data findings.
- Export security findings.
- Error handling findings.

### E. Configuration Security

- Secret management.
- Repository exposure.
- Webroot configuration.
- Debug configuration.
- Dependency advisories.
- CLI protection.
- External integration security.

### F. Findings and Fixes

- P0.
- P1.
- P2.
- P3.
- Findings đã sửa.
- Findings chưa sửa.
- Root causes.
- Evidence.
- Regression results.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

### G. Tests

- Static review.
- Offline tests.
- Authorization tests.
- Security tests.
- Integration tests.
- Browser tests.
- Tests passed.
- Tests failed.
- Tests blocked.
- Tests not executed.
- Datasource isolation status.

### H. Attendance Security

- CalculateAttendance permissions.
- Workday Analysis permissions.
- Runtime write guards.
- Overwrite protection.
- Manual adjustment safety.
- CLI safety.
- Remaining production write blockers.

### I. Payroll Security Readiness

- Các nền tảng bảo mật hiện có.
- Các hạn chế.
- Các nghiệp vụ phân quyền cần xác nhận.
- Các vấn đề cần giải quyết trước Payroll production.

### J. Final Readiness

- Danh sách file tạo mới.
- Danh sách file chỉnh sửa.
- Các tài liệu cập nhật.
- Technical backlog.
- Security blockers.
- Database changes: NONE nếu thực tế không có.
- Runtime data changes: NONE nếu thực tế không có.
- Điều kiện bắt đầu Phase 16.6.

Trạng thái:

- VERIFIED.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- FAILED.
- BLOCKED.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Chỉ đánh dấu READY_FOR_PHASE_16_6 khi hoàn thành phạm vi audit có thể thực hiện an toàn và không còn blocker ngăn cản Attendance Business Acceptance.

Phân biệt readiness để tiếp tục kiểm thử với production security readiness.

Không tự tuyên bố production ready.

Dừng lại sau Phase 16.5.

Không tự chuyển sang Phase 16.6.

# Phase 16.6 — Attendance Business Acceptance & End-to-End Parity Verification

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Các checkpoint đã hoàn thành:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.
- Phase 16.4 — Database Integrity Audit.
- Phase 16.5 — Permission & Security Audit.

Tiếp tục Phase 16.6 — Attendance Business Acceptance.

Phase này tập trung nghiệm thu nghiệp vụ chấm công đầu cuối và đối soát kết quả HRM V1 với HRM V2.

Không thực hiện lại Phase 15.11 — Deep Algorithm Review.

Không viết lại thuật toán CalculateAttendance.

Không thực hiện lại các Phase đã hoàn thành.

Tái sử dụng toàn bộ source mapping, method parity matrix, Golden Dataset, regression tests và findings hiện có.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management đang ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Không triển khai Payroll.

## 2. Objectives

1. Nghiệm thu toàn bộ Attendance Pipeline.
2. Xác minh Employee Historical Context.
3. Xác minh Attendance Grade Resolution.
4. Xác minh Roster và Shift Resolution.
5. Xác minh dữ liệu máy chấm công.
6. Xác minh Workday Analysis.
7. Xác minh Workdays đã lưu.
8. Xác minh CalculateAttendance.
9. Đối soát Leave, Overtime, Duty và Post-duty.
10. Đối soát kết quả Attendances.
11. Kiểm tra tính công lại.
12. Kiểm tra bảo toàn dữ liệu lịch sử.
13. Kiểm tra manual adjustment safety.
14. Kiểm tra transaction, rollback và scope isolation.
15. Kiểm chứng kết quả V1/V2 bằng bằng chứng thực tế.
16. Đánh giá Attendance Data Readiness cho Payroll.
17. Chuẩn bị Phase 16.7.

Nguyên tắc:

- Business Parity First.
- End-to-End Verification.
- Independent Expected Results.
- Data Integrity First.
- Evidence-based Acceptance.
- No Production Data Mutation.
- No Unnecessary Refactoring.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

Không mặc định database test đã tồn tại hoặc đã được cấu hình an toàn.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ chỉnh sửa HRM V2 trong phạm vi cho phép.

## 4. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud nếu có liên quan.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/requirements/workday-analysis.md.
- docs/requirements/attendance-calculation.md.
- docs/requirements/attendances.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-14-workday-analysis-review.md.
- docs/migration/phase-15-attendance-calculation-review.md.
- docs/migration/phase-15-11-deep-algorithm-review.md.
- docs/migration/phase-15-11-findings.md.
- docs/migration/phase-16-04-database-integrity-review.md.
- docs/migration/phase-16-05-permission-security-review.md.
- docs/migration/phase-16-06-readiness-review.md.
- docs/migration/workday-analysis-method-parity.md.
- docs/migration/attendance-calculation-method-parity.md.
- docs/migration/attendance-result-field-mapping.md.
- docs/migration/attendance-database-mapping.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/business/roster-resolution-rules.md.
- docs/business/roster-effective-dates.md.
- docs/business/workday-analysis.md.
- docs/business/workday-analysis-resolution-rules.md.
- docs/business/workday-analysis-time-handling.md.
- docs/business/workday-analysis-conflict-rules.md.
- docs/business/attendance-calculation.md.
- docs/business/attendance-calculation-rules.md.
- docs/business/attendance-rounding-rules.md.
- docs/business/attendance-result-persistence.md.
- docs/business/attendance-recalculation-safety.md.
- docs/business/attendance-concurrency.md.
- docs/business/shared-database-compatibility.md.
- docs/business/payroll-source-data.md.
- docs/testing/attendance-regression-plan.md.
- docs/testing/workday-analysis-parity-report.md.
- docs/testing/attendance-calculation-test-cases.md.
- docs/testing/attendance-calculation-parity-report.md.
- docs/testing/attendance-algorithm-audit-report.md.
- docs/testing/database-integrity-audit-report.md.
- docs/testing/security-audit-report.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.

Xác minh tên và đường dẫn thực tế.

Sử dụng tài liệu tương đương nếu đã có.

Không tạo tài liệu trùng lặp.

Không thực hiện lại các phân tích đã hoàn thành nếu có bằng chứng đáng tin cậy.

## 5. Pre-acceptance Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file chưa được Git tracking.
- Phase 16.5 readiness.
- Các findings Phase 14.
- Các findings Phase 15.
- Các findings Phase 15.11.
- Các findings Database Integrity Audit.
- Các findings Permission & Security Audit.
- Các kết quả PHPUnit gần nhất.
- Các actual V1/V2 parity tests đã thực hiện.
- Các production write blockers.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Phân biệt:

- Implementation complete.
- Algorithm reviewed.
- Offline tests passed.
- Actual business parity verified.
- Manual acceptance completed.
- Production write approved.

Không coi các trạng thái trên tương đương nhau.

Không ghi đè thay đổi của người dùng.

## 6. Checkpoint 16.6.A — Acceptance Environment and Safety

Trước khi thực hiện bất kỳ test nào, xác minh:

- Database host.
- Database name.
- Default datasource.
- Test datasource.
- SQL Server datasource.
- Các datasource phụ.
- Test bootstrap.
- Fixture configuration.
- Runtime write guards.
- External integration configuration.
- Scheduler configuration.

Không cho phép test fallback sang database hrm.

Không ghi dữ liệu test vào runtime.

Không tự import database.

Không tự tạo database hoặc thay đổi schema.

Không sử dụng dữ liệu cá nhân thật làm fixtures.

Không chạy SQL Server synchronization thật.

Không chạy Scheduler.

Không chạy tính công thật trên database hrm.

Không chạy phân tích ngày công thật trên database hrm.

Chỉ chạy V1 và V2 trên môi trường test độc lập đã xác minh an toàn.

Đối với HRM V1:

- Không chỉnh sửa source V1.
- Không thay đổi cấu hình runtime V1.
- Không thực thi nghiệp vụ có side effects trên database dùng chung.
- Nếu cần test harness hoặc cấu hình cô lập, chỉ thực hiện trong phạm vi test HRM V2 đã được xác minh an toàn.

Nếu chưa có môi trường test phù hợp:

- Chạy các offline tests an toàn.
- Tái sử dụng Golden Dataset hiện có.
- Sử dụng synthetic fixtures.
- Phân biệt source-based characterization với actual execution parity.
- Ghi BLOCKED hoặc NOT_TESTED cho các integration tests chưa chạy.

Không tuyên bố actual V1/V2 parity nếu chưa thực sự thực thi hai implementation độc lập trên dữ liệu tương đương.

## 7. Attendance Pipeline Verification

Xác minh pipeline thực tế từ source.

Các thành phần có thể bao gồm:

- AttendanceLogs.
- Attendance Synchronization.
- Employees.
- WorkHistories.
- OrgStructures.
- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- Reports.
- CLI Commands.

Đối với từng component:

- Input.
- Output.
- Business responsibility.
- Source class.
- Method.
- Database dependencies.
- Side effects.
- Verification status.

Không tạo pipeline mới.

Không giả định tất cả dependencies tham gia cùng một bước xử lý.

Xác minh Workday Analysis và CalculateAttendance sử dụng dữ liệu theo đúng thứ tự nghiệp vụ V1.

## 8. Business Acceptance Matrix

Xây dựng hoặc cập nhật Attendance Business Acceptance Matrix.

Mỗi test case gồm:

- Test ID.
- Business scenario.
- Priority.
- Input dataset.
- Employee context.
- Attendance configuration.
- Raw attendance logs.
- Business records.
- V1 expected behavior.
- Expected result source.
- V1 actual result nếu chạy được.
- V2 actual result.
- Difference.
- Test environment.
- Evidence.
- Status.
- Related finding.

Phân loại evidence:

- SOURCE_REVIEW.
- CHARACTERIZATION_TEST.
- UNIT_TEST.
- MOCKED_INTEGRATION.
- ISOLATED_DATABASE_INTEGRATION.
- ACTUAL_V1_V2_PARITY.
- MANUAL_BUSINESS_ACCEPTANCE.

Không gộp các loại evidence thành một trạng thái VERIFIED chung nếu mức kiểm chứng khác nhau.

## 9. Checkpoint 16.6.B — Golden Dataset and Test Coverage

Review toàn bộ Golden Dataset từ Phase 14, Phase 15 và Phase 15.11.

Tái sử dụng dataset hiện có.

Không tạo fixtures trùng lặp.

Kiểm tra dataset có đủ:

- Employee lifecycle.
- Historical WorkHistories.
- Organization changes.
- Attendance Grades.
- Shift configurations.
- Roster configurations.
- OrgRoster configurations.
- AttendanceLogs.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Workdays.
- Attendance results.
- Recalculation scenarios.

Bổ sung synthetic fixtures cho các business cases còn thiếu.

Expected results phải được xây dựng từ:

- Actual V1 results trong môi trường an toàn; hoặc
- Quy tắc nghiệp vụ V1 đã đối chiếu trực tiếp; hoặc
- Kết quả nghiệp vụ được người dùng xác nhận.

Không lấy V2 actual output làm expected result của chính V2.

Không sửa expected result chỉ để test PASS.

Nếu không có nguồn độc lập đáng tin cậy, ghi NEEDS_BUSINESS_CONFIRMATION.

## 10. Employee Lifecycle Acceptance

Kiểm thử:

- Nhân viên làm việc đủ kỳ.
- Nhân viên mới vào làm giữa kỳ.
- Nhân viên nghỉ việc giữa kỳ.
- Nhân viên không hoạt động.
- Nhân viên đã xóa nếu liên quan.
- Nhân viên có dữ liệu lịch sử.
- Nhân viên chưa có WorkHistory.
- Nhân viên có nhiều WorkHistories.
- Nhân viên có WorkHistory tương lai.

Xác minh:

- Nhân viên nào thuộc phạm vi tính công.
- Ngày nào được đưa vào xử lý.
- Điều kiện bắt đầu và kết thúc.
- Employee status semantics.
- Historical eligibility.

Không tự thay đổi điều kiện lựa chọn nhân viên.

Không mặc định ngày nghỉ việc luôn được tính hoặc không được tính.

Đối chiếu V1.

## 11. Historical WorkHistory Acceptance

Kiểm thử:

- Luân chuyển phòng ban giữa tháng.
- Thay đổi vị trí.
- Thay đổi chức danh.
- Thay đổi phương thức tính công.
- Thay đổi lịch làm việc.
- Nhiều bản ghi cùng ngày hiệu lực.
- WorkHistory trước khoảng ngày được chọn.
- WorkHistory tương lai.
- WorkHistory đã xóa.

Đối chiếu từng ngày:

- Employee context.
- Organization.
- Attendance Grade.
- Roster.
- Shift.
- Các historical fields thực tế.

Xác minh quy tắc chọn bản ghi hiệu lực.

Không dùng thông tin Employees hiện tại thay thế historical context nếu V1 không quy định.

Không tự tạo WorkHistory để làm test PASS.

## 12. Attendance Grade Acceptance

Kiểm tra:

- AttGradeTypes.
- AttGrades.
- Attendance Grade assignment.
- Historical Attendance Grade.
- Default grade nếu có.
- Missing configuration.
- Các business enums thực tế.

Đối với mỗi grade:

- Input configuration.
- Business behavior.
- V1 resolution.
- V2 resolution.
- Expected calculations.
- Actual calculations.

Không mặc định mọi nhân viên sử dụng cùng một phương thức tính công.

Không tự đặt công chuẩn bằng 8 giờ hoặc 26 ngày.

Chỉ sử dụng quy tắc thực tế đã xác minh.

## 13. Checkpoint 16.6.C — Roster and Shift Resolution

Kiểm tra:

- Shifts.
- Rosters.
- OrgRosters.
- Employee roster assignments.
- Organization roster assignments.
- Effective dates.
- Week cycles.
- Multi-week cycles.
- Historical assignments.
- Holidays.
- Non-working days.

Xác minh chính xác precedence giữa:

- Lịch cá nhân.
- Lịch đơn vị.
- Lịch mặc định.
- Các cấu hình fallback thực tế.

Không tự quy định thứ tự ưu tiên nếu chưa có căn cứ.

Kiểm thử:

- Lịch cố định.
- Lịch thay đổi theo tuần.
- Chu kỳ nhiều tuần.
- Lịch thay đổi giữa kỳ.
- Nhân viên chuyển đơn vị.
- Lịch cá nhân khác lịch đơn vị.
- Lịch chưa cấu hình.
- Ngày nghỉ.
- Ngày lễ.
- Ca qua ngày.

So sánh từng work date.

## 14. Shift Time and Boundary Acceptance

Kiểm thử:

- Ca trong cùng ngày.
- Ca qua ngày.
- Ca qua tháng.
- Ca qua năm.
- Ca bắt đầu 00:00.
- Ca kết thúc 00:00.
- Giờ bắt đầu bằng giờ kết thúc nếu nghiệp vụ cho phép.
- Lượt chấm công đúng ngưỡng bắt đầu.
- Lượt chấm công đúng ngưỡng kết thúc.
- Lượt chấm công sát boundary.
- Lượt chấm công thuộc ngày trước.
- Lượt chấm công thuộc ngày sau.

Kiểm tra:

- DATE.
- TIME.
- DATETIME.
- Timezone semantics.
- Giờ.
- Phút.
- Giây.
- Inclusive/exclusive boundaries.

Không tự thay đổi time window.

Không tự áp dụng MIN/MAX cho raw logs nếu V1 có quy tắc khác.

Không tự làm mất giây.

## 15. AttendanceLogs Acceptance

Kiểm tra dữ liệu máy công:

- Employee attendance code.
- Source identity.
- Timestamp.
- Device reference nếu có.
- Event type nếu có.
- Employee mapping.
- Duplicate handling.
- Log ordering.
- Late-arriving records.

Kiểm thử:

- Một lượt công.
- Hai lượt công.
- Nhiều lượt công.
- Thiếu lượt vào.
- Thiếu lượt ra.
- Không có lượt công.
- Timestamp giống nhau.
- Nhiều thiết bị nếu được hỗ trợ.
- Log được bổ sung sau lần phân tích.

Không coi tất cả timestamp trùng nhau là duplicate.

Xác minh quy tắc nhận diện từ V1.

Không sửa hoặc xóa raw logs thật.

Không chạy đồng bộ SQL Server thật.

## 16. Checkpoint 16.6.D — Workday Analysis Acceptance

Kiểm chứng Workday Analysis.

Đối với mỗi nhân viên và ngày công, so sánh:

- Employee context.
- WorkHistory context.
- Organization.
- Attendance Grade.
- Roster.
- Shift.
- Raw logs được lựa chọn.
- Check-in.
- Check-out.
- Các khoảng thời gian.
- Working time.
- Break time nếu có.
- Late time.
- Early leave time.
- Missing punch.
- Business records.
- Các calculated fields thực tế.

Kiểm tra toàn bộ intermediate results có thể quan sát an toàn.

Không chỉ so sánh kết quả cuối.

Xác minh các records Workdays được tạo hoặc sử dụng đúng theo nghiệp vụ.

Nếu Workday Analysis có persistence, chỉ kiểm thử ghi trên môi trường test độc lập đã xác minh.

Không chạy Workday Analysis có side effects trên runtime hrm.

Không tạo Workday Analysis Engine thứ hai.

## 17. Leave Business Acceptance

Kiểm thử các loại nghỉ thực tế:

- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ.
- Nghỉ nhiều ngày.
- Nghỉ hưởng lương.
- Nghỉ không hưởng lương.
- Nghỉ trùng ngày lễ.
- Nghỉ trùng ngày nghỉ.
- Nghỉ có lượt chấm công.
- Nghỉ qua tháng.
- Nghỉ có trạng thái không được tính nếu nghiệp vụ hỗ trợ.

Đối chiếu:

- LeaveType.
- LeaveDays.
- Quantity.
- Unit.
- Status.
- Effective period.
- Business rules.
- Workday contribution.
- Attendance contribution.

Không tự xác định loại nghỉ nào hưởng lương nếu schema hoặc nghiệp vụ chưa xác minh.

Không tự tính lại số dư phép.

Không thay đổi LeaveDays.

## 18. Overtime Business Acceptance

Kiểm thử:

- Tăng ca trước ca.
- Tăng ca sau ca.
- Tăng ca ngày làm việc.
- Tăng ca ngày nghỉ.
- Tăng ca ngày lễ.
- Tăng ca qua ngày.
- Tăng ca qua tháng.
- Tăng ca có hoặc không có lượt công theo nghiệp vụ.
- Nhiều bản ghi tăng ca.
- Tăng ca chồng lấn.

Kiểm tra:

- OvertimeTypeID1234 mapping hoặc field tương ứng.
- ShiftID mapping.
- Employee.
- Date.
- Time.
- Quantity.
- Unit.
- Status.
- Business rules.
- Attendance output.

Không tự áp dụng hệ số tiền lương tăng ca.

Không tự tạo tăng ca từ raw logs.

Không thay đổi quy tắc làm tròn tăng ca.

Không triển khai Payroll formulas.

## 19. Duty and Post-duty Acceptance

Kiểm tra nghiệp vụ trực và ra trực thực tế.

Xác minh:

- Duty records.
- Post-duty records.
- Employee mapping.
- Effective dates.
- Time ranges.
- Status.
- Quantity.
- Unit.
- Workday contribution.
- Attendance contribution.
- Các business dependencies.

Kiểm thử:

- Trực trong ngày làm việc.
- Trực qua ngày.
- Ra trực vào ngày tiếp theo nếu nghiệp vụ quy định.
- Trực và tăng ca.
- Trực và nghỉ phép.
- Trực vào ngày nghỉ.
- Trực vào ngày lễ.

Không mặc định trực tương đương tăng ca.

Không mặc định ra trực luôn được nghỉ hoặc luôn được tính công.

Không tự tạo phụ cấp trực.

Không phát triển nghiệp vụ tiền lương.

## 20. Business Conflict and Precedence Acceptance

Sử dụng conflict matrix đã xây dựng trong các Phase trước.

Kiểm thử các tình huống có nhiều nguồn nghiệp vụ cùng tồn tại:

- Leave và attendance logs.
- Leave và overtime.
- Duty và overtime.
- Duty và leave.
- Post-duty và shift.
- Holiday và roster.
- Non-working day và attendance logs.
- Overnight shift và ca ngày tiếp theo.
- Historical configuration change trong kỳ.

Đối chiếu thứ tự xử lý thực tế.

Không tự cộng tất cả thành phần công.

Không tự trừ các thành phần công chồng lấn.

Không tự tạo precedence mới.

Nếu V1 không xác định rõ hoặc có hành vi mâu thuẫn:

- Ghi NEEDS_BUSINESS_CONFIRMATION.
- Lập ví dụ cụ thể bằng dữ liệu giả lập.
- Mô tả tác động.
- Đề xuất lựa chọn.
- Không tự quyết định thay người dùng.

## 21. Checkpoint 16.6.E — CalculateAttendance Acceptance

Sử dụng implementation đã review tại Phase 15.11.

Xác minh CalculateAttendance đọc đúng Workdays đã lưu theo pipeline V1.

Đối chiếu các chỉ số thực tế:

- Công chuẩn.
- Công thực tế.
- Công hưởng lương.
- Công nghỉ phép.
- Công nghỉ hưởng lương.
- Công nghỉ không hưởng lương.
- Công ngày nghỉ.
- Công ngày lễ.
- Thời gian làm việc.
- Thời gian đi trễ.
- Thời gian về sớm.
- Thời gian tăng ca.
- Công trực.
- Công ra trực.
- Các calculated fields khác trong schema.

Chỉ kiểm thử các fields thực sự tồn tại.

Đối với từng chỉ số:

- Input fields.
- Source formula.
- Calculation order.
- Unit.
- Precision.
- Rounding.
- V1 result.
- V2 result.
- Difference.
- Evidence.

Không thực hiện lại toàn bộ Algorithm Audit.

Chỉ review sâu các method liên quan khi phát hiện sai lệch.

Không viết lại thuật toán.

## 22. Precision and Rounding Acceptance

Kiểm thử:

- 0.
- NULL.
- 0.25.
- 0.5.
- 0.75.
- Các giá trị thập phân thực tế.
- Giá trị sát ngưỡng làm tròn.
- Giờ sang phút.
- Phút sang giờ.
- Giờ sang công.
- Tổng hợp nhiều ngày.

Xác minh:

- Precision.
- Scale.
- Calculation stage.
- Rounding stage.
- Rounding mode.
- Database storage.
- ORM casting.
- Presentation formatting.

Không coi việc làm tròn từng ngày tương đương làm tròn tổng tháng.

Không sử dụng tolerance tùy ý để che giấu chênh lệch.

Tolerance chỉ được áp dụng nếu có căn cứ từ datatype, precision và nghiệp vụ thực tế.

Không làm tròn lại dữ liệu runtime.

## 23. Independent V1/V2 Execution Parity

Nếu có môi trường test độc lập đã xác minh:

- Chuẩn bị input dataset tương đương.
- Chuẩn bị cấu hình tương đương.
- Xác minh trạng thái dữ liệu ban đầu.
- Chạy V1 và V2 độc lập.
- Tránh để kết quả ghi của một implementation ảnh hưởng input của implementation còn lại.
- Ghi nhận intermediate outputs.
- Ghi nhận final outputs.
- So sánh persisted results nếu thực hiện được.

So sánh theo business key thực tế.

Không mặc định employee_id + work_date là khóa duy nhất.

Không giả định primary key phải giống nhau nếu V1 chủ động thay đổi ID.

Không bỏ qua sự khác biệt về record identity nếu có ảnh hưởng liên kết.

Đối chiếu:

1. Employee selection.
2. Historical context.
3. Attendance Grade.
4. Roster.
5. Shift.
6. Raw attendance logs.
7. Business inputs.
8. Workday analysis results.
9. Workdays.
10. Attendance calculation results.
11. Persisted Attendances.
12. Monthly aggregates.

Không chỉ đối chiếu tổng công tháng.

Phát hiện sai lệch bù trừ giữa các ngày.

Nếu không thể thực thi V1 an toàn, ghi rõ actual execution parity chưa hoàn thành.

## 24. Comparison Report

Lập báo cáo đối soát có thể truy vết.

Đối với mỗi record:

- Dataset ID.
- Synthetic employee identifier.
- Work date.
- Business key.
- Field name.
- V1 result.
- V2 result.
- Difference.
- Expected result source.
- Verification method.
- Status.
- Related finding.

Phân loại:

- MATCHED.
- MISMATCHED.
- NOT_TESTED.
- BLOCKED.
- NOT_APPLICABLE.

Báo cáo:

- Tổng số cases.
- Tổng số records được so sánh.
- Tổng số fields được so sánh.
- Số cases khớp.
- Số cases sai lệch.
- Số cases chưa thực hiện.
- Số cases bị chặn.

Chỉ tính tỷ lệ parity trên phạm vi thực sự đã so sánh.

Báo cáo coverage riêng.

Không tuyên bố 100% full parity nếu còn các cases quan trọng chưa kiểm thử.

## 25. Difference Classification

Đối với mỗi mismatch, phân loại:

- MIGRATION_BUG.
- LEGACY_BEHAVIOR.
- INPUT_DATA_DIFFERENCE.
- CONFIGURATION_DIFFERENCE.
- HISTORICAL_CONTEXT_DIFFERENCE.
- DATATYPE_DIFFERENCE.
- PRECISION_DIFFERENCE.
- PRESENTATION_ONLY.
- PERSISTENCE_DIFFERENCE.
- TEST_FIXTURE_ERROR.
- NEEDS_BUSINESS_CONFIRMATION.
- NOT_TESTED.

Không mặc định mọi khác biệt là lỗi V2.

Đồng thời không mặc định V1 luôn đúng nghiệp vụ mong muốn.

V1 là baseline migration.

Nếu V1 có lỗi nghiệp vụ, ghi nhận và đề xuất riêng.

Không tự thay đổi nghiệp vụ legacy.

## 26. Checkpoint 16.6.F — Attendance Persistence Acceptance

Kiểm tra toàn bộ cơ chế lưu kết quả công.

Xác minh:

- Business key.
- Primary key.
- Insert behavior.
- Update behavior.
- Delete behavior.
- Existing records.
- Related records.
- Audit fields.
- Manual fields.
- Transaction boundary.

Kiểm thử trên môi trường test an toàn:

- Tính công lần đầu.
- Tính công lại.
- Tính công một nhân viên.
- Tính công theo đơn vị.
- Tính công theo phạm vi ngày.
- Tính công theo kỳ.
- Input rỗng.
- Employee scope rỗng.
- Invalid employee scope.
- Failed save.
- Failed transaction.

Không ghi dữ liệu ngoài phạm vi.

Không làm mất records hiện có khi bước xử lý tiếp theo thất bại.

Không sửa dữ liệu runtime để kiểm chứng.

## 27. Recalculation and Manual Adjustment Safety

Sử dụng findings và quyết định Phase 15.11.

Đặc biệt xác minh:

- V1 recalculation có thay thế ID bảng công hay không.
- V2 có bảo toàn hoặc kiểm soát hành vi này như thế nào.
- Related records.
- Historical audit.
- Manual adjustment fields nếu có.
- Khả năng nhận diện dữ liệu sửa thủ công.
- Default overwrite protection.
- Runtime write guards.

Nếu schema chưa có dấu hiệu đáng tin cậy nhận diện manual adjustment:

- Giữ cơ chế chặn ghi đè mặc định.
- Không suy đoán từ created/modified.
- Không suy đoán từ username.
- Không tự tạo flag mới.
- Không tự tạo bảng adjustment history.
- Không tự mở khóa chức năng tính lại.
- Ghi rõ remaining business decision.

Có thể kiểm thử thuật toán tính lại trên dữ liệu giả lập cô lập theo cơ chế an toàn hiện có.

Không vô hiệu hóa guard toàn cục để làm test PASS.

Không thay đổi quyết định an toàn của Phase 15.11.

## 28. Idempotency and Scope Isolation

Kiểm thử cùng dữ liệu đầu vào và cùng cấu hình qua nhiều lần thực thi an toàn.

So sánh:

- Business result.
- Number of records.
- Business keys.
- Duplicate records.
- Related records.
- Data outside selected scope.
- Manual fields.
- Audit semantics.

Kiểm tra:

- Nhân viên A không ảnh hưởng nhân viên B.
- Đơn vị A không ảnh hưởng đơn vị B ngoài semantics đã xác minh.
- Kỳ A không ảnh hưởng kỳ B.
- Khoảng ngày được chọn không ghi ngoài phạm vi.

Không yêu cầu ID hoặc timestamp giống nhau nếu nghiệp vụ cho phép thay đổi.

Tuy nhiên phải đánh giá tác động của việc thay thế record identity.

## 29. Transaction and Failure Acceptance

Kiểm thử:

- Tất cả bước thành công.
- Một bước save thất bại.
- Delete thành công nhưng insert thất bại trong test cô lập nếu V1/V2 có luồng tương ứng.
- Exception giữa quá trình lưu.
- Database failure.
- Partial batch failure.
- Rollback.
- Retry behavior nếu có.

Xác minh:

- Không báo success trước commit.
- Không làm mất bảng công hiện có.
- Không tạo duplicate records.
- Không ghi sai phạm vi.
- Không tuyên bố rollback toàn bộ nếu chỉ rollback một batch.

Tái sử dụng transaction tests hiện có.

Không thực hiện destructive tests trên runtime.

## 30. Concurrency Safety Acceptance

Sử dụng concurrency findings và tests từ Phase 15.11.

Kiểm tra các trường hợp:

- Hai yêu cầu cùng nhân viên và kỳ.
- Hai yêu cầu giao khoảng ngày.
- Hai yêu cầu giao phạm vi đơn vị.
- Web và CLI.
- V1 và V2 sử dụng chung database.
- Workdays thay đổi trong quá trình tính công.
- AttendanceLogs được đồng bộ trong quá trình xử lý.

Chỉ thực hiện concurrent write tests trên môi trường độc lập đã xác minh an toàn.

Không chạy V1 và V2 đồng thời trên database runtime để thử nghiệm.

Không tự mở rộng lock scope hoặc thay đổi concurrency architecture nếu chưa có bằng chứng.

Không coi frontend disable button là concurrency protection đầy đủ.

Performance và concurrency stress testing chuyên sâu sẽ thực hiện tại Phase 16.7.

## 31. Attendance Permission Regression

Tái sử dụng kết quả Phase 16.5.

Kiểm chứng các quyền nghiệp vụ chấm công thực tế:

- Xem dữ liệu.
- Phân tích ngày công.
- Tính công.
- Tính công lại.
- Điều chỉnh nếu có.
- Export nếu có.

Kiểm tra:

- Unauthorized requests.
- Invalid scope.
- View-only users.
- Runtime write guards.
- Direct API requests.
- CLI safeguards.

Không tự tạo permission codes.

Không tự cấp quyền.

Không tự bỏ guard để thực thi business tests.

Không thực hiện lại toàn bộ Security Audit.

## 32. End-to-End Business Scenarios

Xây dựng các scenario đầu cuối dựa trên Golden Dataset.

Ví dụ cấu trúc:

### Scenario A — Normal Employee

- Employee context.
- WorkHistory.
- Attendance Grade.
- Roster.
- Shift.
- AttendanceLogs.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- V1/V2 comparison.

### Scenario B — Historical Organization Change

- Nhân viên thay đổi đơn vị giữa kỳ.
- Xác định historical context từng ngày.
- Xác định roster theo từng giai đoạn.
- Kiểm chứng Workdays.
- Kiểm chứng Attendances.

### Scenario C — Overnight Shift

- Ca qua ngày.
- Raw logs ngày trước và ngày sau.
- Workday assignment.
- Working time.
- Business calculation.
- Final attendance result.

### Scenario D — Leave and Overtime

- LeaveDays.
- Overtimes.
- AttendanceLogs.
- Conflict rules.
- Workday contribution.
- Attendance contribution.

### Scenario E — Duty and Post-duty

- Duty records.
- Post-duty records.
- Effective dates.
- Shift context.
- Workday Analysis.
- Attendance result.

### Scenario F — Existing Attendance

- Bảng công đã tồn tại.
- Yêu cầu tính lại.
- Manual adjustment safety.
- Runtime guards.
- Không mất dữ liệu.

### Scenario G — Failure and Rollback

- Failure được mô phỏng trong môi trường cô lập.
- Xác minh transaction.
- Xác minh original records.
- Xác minh outside-scope records.

Chỉ triển khai scenarios phù hợp nghiệp vụ thực tế.

Không tạo business rules giả để hoàn thành danh sách.

## 33. Checkpoint 16.6.G — Payroll Source Data Readiness

Đánh giá nguồn dữ liệu phục vụ Phase 17.

Kiểm kê các nguồn:

- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- Salary-related fields.
- Attendance configuration.
- LeaveDays.
- Overtimes.
- Duty records.
- Workdays.
- Attendances.

Đối với dữ liệu chấm công, xác minh:

- Business meaning.
- Table.
- Column.
- Data type.
- Unit.
- Precision.
- Rounding.
- Employee reference.
- Period reference.
- Historical context.
- Verification status.
- Known limitations.

Phân biệt:

- VERIFIED_SOURCE_DATA.
- PARTIALLY_VERIFIED_SOURCE_DATA.
- NOT_TESTED_SOURCE_DATA.
- NEEDS_BUSINESS_CONFIRMATION.
- BLOCKED_FOR_PRODUCTION_USE.

Không tự xác định công thức lương.

Không tự xác định công thức thuế.

Không tự xác định công thức bảo hiểm.

Không tự xác định hệ số tăng ca dùng để trả lương.

Không tạo Payroll tables.

Không tạo Payroll Services.

Không tạo Payroll permission codes.

Không triển khai Phase 17.

Chỉ chuẩn bị tài liệu dependency và các câu hỏi nghiệp vụ cần người dùng xác nhận.

## 34. Business Decision Register

Tổng hợp các quyết định nghiệp vụ chưa được xác nhận.

Mỗi decision gồm:

- Decision ID.
- Business topic.
- Current V1 behavior.
- Current V2 behavior.
- Evidence.
- Ambiguity.
- Impact on attendance.
- Impact on payroll.
- Available options.
- Recommended action.
- Approval status.

Đặc biệt:

- Chính sách tính công lại.
- Manual adjustment protection.
- Record ID replacement.
- Historical correction.
- Missing configurations.
- Conflict rules.
- Precision hoặc rounding chưa rõ.
- Các điều kiện chốt công nếu nghiệp vụ chưa xác nhận.
- Các nguồn dữ liệu Payroll chưa rõ.

Không tự đưa ra quyết định chính thức thay người dùng.

Không tự triển khai schema để giải quyết các quyết định chưa được phê duyệt.

## 35. Findings and Fix Policy

Phân loại severity:

P0 — Critical:

- Sai công nghiêm trọng.
- Mất dữ liệu.
- Ghi dữ liệu ngoài phạm vi.
- Mất bảng công đã tồn tại.
- Bypass runtime protection.

P1 — High:

- Sai historical context.
- Sai roster hoặc shift resolution.
- Sai công thức nghiệp vụ.
- Sai nghỉ phép, tăng ca, trực hoặc ra trực.
- Sai persisted attendance result.

P2 — Medium:

- Sai lệch có phạm vi hạn chế.
- Thiếu test coverage.
- Một số rủi ro dữ liệu cần xác nhận.

P3 — Low:

- Documentation gaps.
- Presentation issues không ảnh hưởng calculation result.

Đối với migration bugs đã được chứng minh:

1. Xác định root cause.
2. Ghi source reference.
3. Tạo regression test tái hiện.
4. Sửa tối thiểu HRM V2.
5. Chạy lại targeted tests.
6. Chạy regression các consumer bị ảnh hưởng.
7. Cập nhật parity matrix.
8. Cập nhật technical backlog.

Không sửa V1.

Không tự thay đổi công thức legacy.

Không sửa schema.

Không chỉnh sửa Frontend ngoài phạm vi.

Không refactor diện rộng.

Nếu phát hiện lỗi cần thay đổi nghiệp vụ, ghi NEEDS_BUSINESS_CONFIRMATION.

Nếu cần schema hoặc chính sách mới, ghi NEEDS_APPROVAL.

## 36. Checkpoint 16.6.H — Final Regression

Sau khi hoàn thành các nhóm nghiệp vụ:

- Chạy Attendance regression tests an toàn.
- Chạy Workday Analysis tests.
- Chạy Workdays tests.
- Chạy CalculateAttendance tests.
- Chạy historical context tests.
- Chạy roster resolution tests.
- Chạy leave/overtime/duty tests.
- Chạy persistence tests an toàn.
- Chạy authorization regression.
- Chạy toàn bộ PHPUnit suite đã xác minh không ảnh hưởng runtime.
- Kiểm tra PHP syntax.
- Kiểm tra git diff --check.

Nếu có sửa source, chạy lại actual V1/V2 parity cases bị ảnh hưởng trong môi trường an toàn nếu khả thi.

Báo cáo:

- Total tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.
- Actual comparison coverage.
- Business acceptance coverage.

Không đánh dấu PASS cho test chưa thực hiện.

Không tuyên bố full parity chỉ dựa trên tổng số PHPUnit assertions.

## 37. Acceptance Status

Quản lý trạng thái theo từng business scenario:

- VERIFIED.
- PARTIALLY_VERIFIED.
- FAILED.
- NOT_TESTED.
- BLOCKED.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Quản lý riêng:

- Attendance algorithm parity.
- Attendance end-to-end parity.
- Persistence verification.
- Runtime write readiness.
- Manual business acceptance.
- Payroll source data readiness.

Điều kiện business acceptance:

- Không còn P0 chưa xử lý.
- Không còn P1 ảnh hưởng kết quả công trong phạm vi nghiệm thu.
- Các business scenarios trọng yếu có bằng chứng phù hợp.
- Các mismatch được phân loại và giải thích.
- Không có nguy cơ ghi dữ liệu ngoài phạm vi chưa được kiểm soát.
- Manual adjustment protection được bảo toàn.
- Các limitations được báo cáo rõ ràng.

Nếu còn thiếu actual V1/V2 execution hoặc integration tests:

- Không đánh dấu FULL_BUSINESS_ACCEPTANCE.
- Sử dụng PARTIALLY_VERIFIED hoặc READY_FOR_MANUAL_ACCEPTANCE phù hợp.
- Ghi rõ các bước người dùng cần thực hiện.

Không tự phê duyệt production writes.

## 38. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-06-attendance-business-acceptance-review.md.
- docs/testing/attendance-business-acceptance-matrix.md.
- docs/testing/attendance-business-acceptance-report.md.
- docs/testing/attendance-end-to-end-parity-report.md.
- docs/testing/attendance-business-acceptance-findings.md.
- docs/testing/attendance-golden-dataset-coverage.md.
- docs/business/attendance-business-decision-register.md.
- docs/business/attendance-payroll-data-readiness.md.
- docs/migration/phase-16-07-readiness-review.md.

Cập nhật:

- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/migration/attendance-calculation-method-parity.md.
- docs/migration/attendance-result-field-mapping.md.
- docs/testing/attendance-regression-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/business/payroll-source-data.md.

Sử dụng tài liệu tương đương nếu đã tồn tại.

Không tạo tài liệu trùng lặp.

Không lưu dữ liệu nhân viên thật.

Không lưu dữ liệu chấm công cá nhân thật.

Không lưu thông tin lương hoặc credentials.

## 39. Execution Strategy

Thực hiện tuần tự:

### 16.6.A — Acceptance Environment

- Recover context.
- Database isolation.
- Existing findings.
- Test environment safety.
- Attendance Pipeline verification.

### 16.6.B — Golden Dataset

- Existing fixtures.
- Acceptance matrix.
- Test coverage.
- Employee lifecycle.
- Historical WorkHistory.
- Attendance Grade.

### 16.6.C — Configuration Resolution

- Roster.
- OrgRoster.
- Shift.
- Effective dates.
- Week cycles.
- Date/time boundaries.
- AttendanceLogs.

### 16.6.D — Workday Business Acceptance

- Workday Analysis.
- Workdays.
- Leave.
- Overtime.
- Duty.
- Post-duty.
- Business conflict rules.

### 16.6.E — Attendance Calculation Parity

- CalculateAttendance.
- Precision.
- Rounding.
- Actual V1/V2 comparison nếu khả thi.
- Mismatch classification.
- Field-level comparison.

### 16.6.F — Persistence and Safety

- Attendances.
- Recalculation.
- Manual adjustment protection.
- Scope isolation.
- Idempotency.
- Transaction.
- Rollback.
- Concurrency safeguards.
- Permission regression.

### 16.6.G — Payroll Source Data Readiness

- Verified data sources.
- Known limitations.
- Business decision register.
- Pending approvals.
- Payroll dependencies.

### 16.6.H — Final Acceptance Review

- Findings.
- Minimal fixes.
- Final regression.
- Business acceptance status.
- Remaining blockers.
- Phase 16.7 readiness.

Cập nhật checkpoint sau mỗi nhóm.

Không thực hiện lại checkpoint đã có bằng chứng hoàn thành.

Hạn chế nhiều subagents chạy song song.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 40. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại Phase 15.11.
- Không thực hiện lại Phase 16.1 đến Phase 16.5.
- Không redesign Frontend.
- Không thay đổi SweetAlert2.
- Không viết lại CalculateAttendance.
- Không tạo calculation engine mới.
- Không tự thay đổi công thức tính công.
- Không tự thay đổi business enums.
- Không tự thay đổi precision hoặc rounding.
- Không tự thay đổi historical resolution rules.
- Không thay đổi database schema.
- Không import lại database.
- Không tự tạo database test.
- Không tự chạy SQL patches.
- Không tự cấp quyền.
- Không tự sửa dữ liệu Employees.
- Không tự sửa WorkHistories thật.
- Không tự sửa AttendanceLogs thật.
- Không tự sửa Workdays thật.
- Không tự sửa Attendances thật.
- Không tự mở khóa ghi đè bảng công.
- Không bypass runtime write guards.
- Không chạy tính công thật trên hrm.
- Không chạy phân tích ngày công thật trên hrm.
- Không chạy SQL Server synchronization thật.
- Không chạy Scheduler.
- Không thực hiện load tests trên runtime.
- Không triển khai Payroll.
- Không nâng cấp dependencies.
- Không refactor diện rộng.
- Không tự commit hoặc push.

Chỉ thực hiện Attendance Business Acceptance và sửa tối thiểu các migration bugs đã được chứng minh.

## 41. Final Report

Báo cáo cuối Phase 16.6 theo các nhóm:

### A. Acceptance Environment

- Test environment.
- Database isolation status.
- V1 execution availability.
- V2 execution availability.
- Golden Dataset.
- Các giới hạn kiểm thử.

### B. Configuration Acceptance

- Employee lifecycle.
- WorkHistories.
- Organization resolution.
- Attendance Grades.
- Rosters.
- OrgRosters.
- Shifts.
- Effective dates.

### C. Workday Acceptance

- AttendanceLogs.
- Workday Analysis.
- Workdays.
- Working time.
- Late time.
- Early leave time.
- Missing punches.
- Date/time boundaries.

### D. Business Acceptance

- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays.
- Conflict rules.
- Precision.
- Rounding.

### E. V1/V2 Parity

- Tổng số scenarios.
- Số scenarios thực sự đã kiểm thử.
- Số records đã đối soát.
- Số fields đã đối soát.
- Matched.
- Mismatched.
- Not tested.
- Blocked.
- Actual V1/V2 parity coverage.
- Remaining differences.

### F. Attendance Persistence

- Attendances.
- Business keys.
- Recalculation.
- Manual adjustment protection.
- Record identity.
- Transaction.
- Rollback.
- Idempotency.
- Scope isolation.
- Concurrency safeguards.

### G. Findings and Fixes

- P0.
- P1.
- P2.
- P3.
- Migration bugs đã sửa.
- Remaining findings.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

### H. Payroll Source Data Readiness

- Verified sources.
- Partially verified sources.
- Unverified sources.
- Known data limitations.
- Attendance dependencies.
- Pending business decisions.

### I. Final Testing

- PHPUnit results.
- Assertions.
- Regression results.
- Actual parity results.
- Integration tests.
- Tests chưa thực hiện.
- Runtime write protection.

### J. Final Readiness

- Danh sách file tạo mới.
- Danh sách file chỉnh sửa.
- Documentation updates.
- Remaining blockers.
- Business acceptance status.
- Manual acceptance requirements.
- Payroll data readiness.
- Production write readiness.
- Điều kiện bắt đầu Phase 16.7.

Các trạng thái có thể sử dụng:

- READY_FOR_PHASE_16_7.
- READY_FOR_MANUAL_ACCEPTANCE.
- PARTIALLY_VERIFIED.
- BLOCKED.

Chỉ đánh dấu READY_FOR_PHASE_16_7 khi đã hoàn thành phạm vi kiểm thử có thể thực hiện an toàn và không còn blocker ngăn cản Performance Audit.

Readiness cho Phase 16.7 không đồng nghĩa full attendance acceptance hoặc production write approval.

Không tự tuyên bố production ready.

Dừng lại sau Phase 16.6.

Không tự chuyển sang Phase 16.7 hoặc Phase 17.

# Phase 16.7 — Performance Audit & Optimization

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Các checkpoint đã hoàn thành:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.
- Phase 16.4 — Database Integrity Audit.
- Phase 16.5 — Permission & Security Audit.
- Phase 16.6 — Attendance Business Acceptance.

Tiếp tục Phase 16.7 — Performance Audit & Optimization.

Mục tiêu là đo lường, phát hiện bottlenecks và tối ưu hiệu năng HRM V2 trên cơ sở bảo toàn nghiệp vụ hiện tại.

Không thực hiện lại các Phase đã hoàn thành.

Không viết lại thuật toán tính công.

Không redesign giao diện.

Không triển khai Payroll.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management vẫn ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

## 2. Objectives

- Đánh giá hiệu năng tổng thể HRM V2.
- Thiết lập Performance Baseline.
- Phát hiện N+1 queries.
- Phát hiện repeated queries.
- Đánh giá ORM usage.
- Đánh giá SQL execution plans.
- Kiểm tra memory consumption.
- Kiểm tra pagination.
- Kiểm tra Batch Loading.
- Đánh giá Common Services.
- Tối ưu Workday Analysis.
- Tối ưu Attendance Calculation.
- Đánh giá Attendance Synchronization.
- Đánh giá transaction duration.
- Đánh giá concurrency safety.
- Kiểm tra frontend duplicate requests.
- Lập đề xuất index nếu cần.
- Đo lại hiệu năng sau tối ưu.
- Chứng minh không thay đổi kết quả nghiệp vụ.
- Chuẩn bị Phase 16.8 — User Acceptance Testing.

Nguyên tắc:

- Measure Before Optimize.
- Business Parity First.
- Data Integrity First.
- Security First.
- Evidence-based Optimization.
- Minimal Changes.
- No Production Load Testing.
- No Production Data Mutation.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ chỉnh sửa HRM V2.

## 4. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud nếu liên quan.
- docs/requirements/phase-16.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/technical-backlog.md.
- docs/migration/phase-16-04-database-integrity-review.md.
- docs/migration/phase-16-05-permission-security-review.md.
- docs/migration/phase-16-06-attendance-business-acceptance-review.md.
- docs/migration/phase-16-07-readiness-review.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/backend-regression-report.md.
- docs/testing/frontend-regression-report.md.
- docs/testing/database-integrity-audit-report.md.
- docs/testing/security-audit-report.md.
- docs/testing/attendance-business-acceptance-report.md.
- docs/testing/attendance-end-to-end-parity-report.md.
- docs/testing/workday-analysis-performance-report.md.
- docs/testing/attendance-calculation-performance-report.md.
- docs/testing/attendance-calculation-concurrency-report.md.
- docs/business/attendance-concurrency.md.
- docs/business/attendance-recalculation-safety.md.
- docs/business/payroll-source-data.md.

Xác minh tên và đường dẫn thực tế.

Tái sử dụng tài liệu và benchmark đã tồn tại.

Không tạo tài liệu trùng lặp.

Không thực hiện lại toàn bộ Deep Algorithm Review hoặc Attendance Business Acceptance.

## 5. Pre-audit Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file chưa được Git tracking.
- Kết quả Phase 16.6.
- Existing performance findings.
- Existing benchmarks.
- Database integrity findings.
- Security findings.
- Attendance parity results.
- Remaining blockers.
- Technical backlog.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

Không giả định các Phase trước đã được nghiệm thu runtime.

Không ghi đè thay đổi của người dùng.

Xác định performance audit scope dựa trên module inventory và rủi ro thực tế.

## 6. Checkpoint 16.7.A — Performance Environment and Safety

Trước khi benchmark, xác minh:

- PHP version.
- PHP configuration.
- CakePHP version.
- Database engine và version.
- Datasource configuration.
- Test datasource.
- SQL Server datasource.
- Xdebug status.
- Debug mode.
- DebugKit nếu có.
- OPcache configuration nếu có.
- Hardware environment nếu xác định được.
- Existing benchmark tools.
- Test fixtures.
- Runtime write guards.

Không tự thay đổi php.ini.

Không tự thay đổi MySQL configuration.

Không tự thay đổi production server configuration.

Không tự tăng memory_limit hoặc max_execution_time để che giấu bottleneck.

Chỉ benchmark workloads có thể ghi dữ liệu trong môi trường test độc lập đã được xác minh.

Không sử dụng database hrm để:

- Load testing.
- Stress testing.
- Concurrent write testing.
- Attendance calculation benchmarking.
- Workday Analysis benchmarking có ghi dữ liệu.
- Bulk inserts.
- Bulk updates.
- Synchronization testing.

Đối với runtime metadata:

Chỉ sử dụng read-only queries nhẹ, an toàn và đã được cho phép.

Không chạy EXPLAIN ANALYZE trên runtime.

Không chạy full table scans hoặc benchmark queries gây tải đáng kể trên runtime.

Không chạy Scheduler.

Không chạy SQL Server synchronization thật.

Nếu môi trường benchmark không an toàn:

- Thực hiện static performance review.
- Chạy các offline benchmarks an toàn.
- Sử dụng synthetic fixtures.
- Ghi BLOCKED hoặc NOT_TESTED cho benchmark chưa thực hiện.

Không tạo số liệu hiệu năng giả.

## 7. Performance Baseline

Thiết lập baseline trước khi tối ưu.

Đối với từng workload ghi:

- Benchmark ID.
- Module.
- Action hoặc method.
- Dataset size.
- Employee count.
- Date range.
- Database environment.
- PHP environment.
- Number of executions.
- SQL query count.
- Database execution time.
- Application execution time.
- Total execution time.
- Peak memory.
- Response size.
- Result record count.
- Errors.
- Evidence.

Nếu có khả năng đo phù hợp, ghi:

- Minimum.
- Median.
- Maximum.
- P95 khi số mẫu đủ.
- Cold run.
- Warm run.

Không so sánh cold run với warm run mà không ghi rõ.

Không tuyên bố benchmark tương đương production nếu môi trường, hardware hoặc dataset khác nhau.

Không đo một lần duy nhất rồi kết luận hiệu năng đã cải thiện ổn định.

Nếu chỉ đo được một lần, ghi rõ giới hạn.

## 8. Benchmark Workloads

Sử dụng synthetic datasets phù hợp.

### Standard CRUD

- 100 records.
- 1,000 records.
- 10,000 records nếu phù hợp.

### Employees

- 100 employees.
- 500 employees.
- 1,000 employees.

### WorkHistories

- Nhiều records theo mỗi employee.
- Historical context tại các ngày khác nhau.
- Effective date resolution.

### Attendance

- 1 employee × 1 day.
- 10 employees × 7 days.
- 100 employees × 31 days.
- 500 employees × 31 days.

### Large Attendance Dataset

- 1,000 employees × 31 days nếu môi trường đủ an toàn.

Các workload chỉ là quy mô benchmark đề xuất.

Điều chỉnh theo dữ liệu và khả năng môi trường test thực tế.

Không tự tạo hàng triệu records trên runtime.

Không tự import dữ liệu nhân viên thật.

Không đặt performance SLA tùy ý khi chưa được người dùng xác nhận.

## 9. Checkpoint 16.7.B — SQL Query and ORM Performance Audit

Review toàn bộ query patterns trong:

- Controllers.
- Tables.
- Services.
- Commands.
- Common APIs.
- Reports.

Tìm:

- Query trong vòng lặp.
- N+1 queries.
- Repeated lookup queries.
- Duplicate queries.
- Unnecessary contain().
- Unnecessary joins.
- SELECT * không cần thiết.
- Loading toàn bộ dataset khi chỉ cần một phần.
- Hydration không cần thiết.
- toArray() trên tập dữ liệu lớn.
- Sorting tại PHP khi database có thể xử lý phù hợp.
- Unbounded IN conditions.
- Unbounded pagination.
- Query expressions gây khó sử dụng index.

Đối với mỗi finding:

- File.
- Class.
- Method.
- Query pattern.
- Consumer.
- Dataset size.
- Evidence.
- Performance impact.
- Proposed optimization.
- Business risks.

Không mặc định mọi query trong vòng lặp đều cần thay thế.

Không tối ưu khi chưa hiểu business semantics.

## 10. N+1 Query Optimization

Ưu tiên kiểm tra:

- Employees.
- WorkHistories.
- OrgStructures.
- Contracts.
- AppendixContracts.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty.
- Workdays.
- Attendances.
- PermissionService.
- OptionService.

Các hướng tối ưu có thể áp dụng:

- Eager loading.
- contain() phù hợp.
- Batch Loading.
- Grouping.
- Indexed arrays.
- Request-scoped memoization.
- Reuse resolved configuration.

Chỉ áp dụng khi bảo toàn:

- Query conditions.
- Active/deleted semantics.
- Historical context.
- Record ordering.
- Effective dates.
- Missing references.
- NULL và 0.
- Duplicate semantics.
- Business results.

Không tải toàn bộ database vào memory để giảm query count.

Không sử dụng cache key thiếu employee, date hoặc configuration context.

Không làm mất dữ liệu lịch sử khi gom nhóm.

## 11. Query Execution Plan Review

Sử dụng EXPLAIN hoặc công cụ phù hợp trên môi trường test.

Kiểm tra:

- Access type.
- Possible keys.
- Selected key.
- Estimated rows.
- Join order.
- Temporary tables.
- Filesort.
- Full table scans.
- Index coverage.
- Composite index column order.

Đặc biệt ưu tiên các queries truy cập:

- Employees.
- WorkHistories.
- AttendanceLogs.
- Workdays.
- Attendances.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.

Chỉ sử dụng execution-based profiling trên môi trường cô lập đã xác minh.

Không chạy EXPLAIN ANALYZE hoặc benchmark truy vấn nặng trên database runtime.

Không coi mọi Using filesort hoặc Using temporary là lỗi nghiêm trọng.

Đánh giá theo workload và bằng chứng thực tế.

## 12. Index Analysis and Recommendations

Tái sử dụng index inventory Phase 16.4.

Đối với query có bottleneck đã xác minh, đánh giá:

- Existing indexes.
- Index selectivity.
- Composite index coverage.
- Filtering columns.
- Join columns.
- Sorting columns.
- Date range columns.
- Business keys.
- Existing overlapping indexes.

Nếu cần đề xuất index mới, ghi:

- Table.
- Existing indexes.
- Proposed index columns.
- Proposed column order.
- Related queries.
- Execution plan evidence.
- Expected benefit.
- Write overhead.
- Storage overhead.
- Impact on HRM V1.
- Deployment risks.
- Rollback proposal.
- Approval status.

Không tự tạo index.

Không tự xóa index.

Không tự thêm unique constraint.

Không tự thêm foreign key.

Không chạy ALTER TABLE.

Mọi index proposal phải có trạng thái NEEDS_APPROVAL.

Tách các SQL proposals khỏi automatic migrations.

## 13. Checkpoint 16.7.C — Core and Common Service Performance

Review:

- AppController.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- OptionService.
- OrgStructureHierarchyService.
- Employee Lookup backend.
- Common API endpoints.
- Các shared services thực tế.

Kiểm tra:

- Repeated authentication lookups.
- Repeated permission lookups.
- Duplicate configuration loading.
- Duplicate option queries.
- Unnecessary data transformations.
- Loading fields không sử dụng.
- Repeated organization traversal.
- Repeated hierarchy queries.
- Unnecessary ORM hydration.

Không thay đổi Public API Contract nếu không cần thiết.

Không xây dựng lại Common architecture.

Nếu tối ưu Common, kiểm thử toàn bộ consumers bị ảnh hưởng.

## 14. PermissionService Performance

Sử dụng kết quả Phase 16.5.

Kiểm tra:

- hasPermission() call count.
- Repeated permission queries trong một request.
- Menu permission evaluation.
- Toolbar permission evaluation.
- Policy permission evaluation.
- RolePermissions lookup.
- UserPermissions override lookup.

Nếu có repeated lookups được chứng minh, xem xét:

- Request-scoped permission reuse.
- Batch permission loading.
- Reuse effective permissions trong cùng request.

Không tự triển khai Redis.

Không tự triển khai persistent permission cache.

Không làm thay đổi permission precedence.

Không làm suy yếu deny-by-default behavior.

Không để quyền đã thu hồi tiếp tục có hiệu lực ngoài chính sách hiện hành.

Không sử dụng cache dữ liệu quyền giữa các users sai phạm vi.

Nếu tối ưu PermissionService, bắt buộc chạy security regression tests từ Phase 16.5.

## 15. OptionService and Lookup Performance

Review:

- Dropdown queries.
- Employee Lookup.
- Organization Lookup.
- Address Lookup.
- Master data options.
- Dependent dropdowns.

Kiểm tra:

- Query trùng lặp.
- API trả dư fields.
- Lookup tải quá nhiều records.
- Pagination nếu cần.
- Search filtering.
- Repeated data conversion.

Không làm mất historical lookup values.

Không thay đổi semantics của active/deleted records.

Không tự tạo persistent cache nếu chưa có invalidation strategy.

Không trả thêm dữ liệu nhạy cảm để phục vụ cache.

Không thay đổi giao diện dropdown đã ổn định.

## 16. Organization Hierarchy Performance

Review OrgStructureHierarchyService và các consumer.

Kiểm tra:

- Ancestor retrieval.
- Descendant retrieval.
- Recursive traversal.
- Repeated hierarchy loading.
- Parent-child grouping.
- Cycle protection.
- Organization filters.

Nếu có bottleneck, xem xét batch load hoặc map hierarchy theo request.

Không tự thêm materialized path.

Không tự thêm nested set.

Không thay đổi schema cơ cấu tổ chức.

Không thay đổi quy tắc lọc descendants.

Không làm suy yếu cycle protection.

Không thay đổi OrgStructureTree UI.

## 17. Employee and Contract Performance

Review:

- Employees list.
- Employee detail.
- WorkHistories.
- Employee Records.
- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.

Kiểm tra:

- Pagination.
- Association loading.
- Lookup loading.
- Grid response size.
- Historical resolution.
- Unnecessary fields.
- N+1 queries.
- Repeated requests.

Không bỏ các fields thực sự cần thiết cho form hoặc Grid.

Không thay đổi các tab Employees.

Không thay đổi Full-page Form Contracts.

Không thay đổi cách xử lý phụ lục.

Không sử dụng current employee context thay thế historical context.

## 18. Checkpoint 16.7.D — Workday Analysis Performance

Review Workday Analysis pipeline thực tế.

Đo hoặc phân tích riêng từng bước:

- Employee selection.
- Historical WorkHistory loading.
- Attendance Grade resolution.
- Roster resolution.
- Shift resolution.
- AttendanceLogs retrieval.
- LeaveDays loading.
- Overtimes loading.
- Duty loading.
- Post-duty loading.
- Holiday loading.
- Business conflict handling.
- Calculation.
- Workdays persistence nếu có.

Tìm các queries theo từng employee và từng work date.

Đánh giá khả năng:

- Batch load employees.
- Batch load WorkHistories.
- Batch load configuration.
- Batch load raw logs.
- Batch load business records.
- Group records theo employee.
- Indexed access theo business key.
- Reuse historical context khi phù hợp.
- Request-scoped configuration reuse.

Không chỉ load logs đúng ngày calendar nếu ca qua ngày cần dữ liệu trước hoặc sau ngày xử lý.

Không thay đổi inclusive/exclusive boundaries.

Không bỏ qua ca qua tháng hoặc qua năm.

Không sử dụng MIN/MAX thay thế thuật toán lựa chọn lượt công hiện tại.

Không làm thay đổi thứ tự xử lý nghiệp vụ.

Không thay đổi Workdays output contract.

## 19. Historical Resolution Optimization

Đặc biệt chú ý WorkHistories và effective dates.

Nếu tối ưu bằng Batch Loading:

- Load đầy đủ records cần cho khoảng ngày.
- Bao gồm records trước ngày bắt đầu nếu nghiệp vụ yêu cầu.
- Bảo toàn historical ordering.
- Bảo toàn tie-breaking rules.
- Bảo toàn soft-delete conditions.
- Bảo toàn fallback behavior.

Không chỉ lấy WorkHistory mới nhất theo employee.

Không sử dụng configuration hiện tại cho toàn bộ kỳ công.

Không cache historical context chỉ theo employee ID nếu kết quả thay đổi theo ngày.

Các cache keys phải bao gồm đầy đủ context cần thiết.

Bắt buộc kiểm thử nhân viên luân chuyển giữa kỳ.

## 20. AttendanceLogs Query Optimization

Kiểm tra:

- Employee attendance codes.
- Timestamp ranges.
- Source identity.
- Duplicate handling.
- Raw log ordering.
- Shift time windows.
- Overnight shifts.
- Late-arriving records.

Đánh giá:

- Batch loading theo employee scope.
- Batch loading theo time window.
- Existing indexes.
- Filtering tại database.
- Grouping trong memory.
- Chunk size.
- Memory consumption.

Không phân trang raw logs trước khi xác định đầy đủ dữ liệu đầu vào cần cho calculation.

Không làm mất lượt chấm công ngoài calendar date nhưng thuộc workday.

Không tự loại duplicate records ngoài quy tắc nghiệp vụ hiện tại.

Không thay đổi raw logs.

## 21. Checkpoint 16.7.E — Attendance Calculation Performance

Review implementation CalculateAttendance đã được nghiệm thu tại Phase 16.6 theo bằng chứng hiện có.

Xác minh pipeline sử dụng Workdays đã lưu theo kiến trúc thực tế.

Đo riêng:

- Employee selection time.
- Workdays retrieval time.
- Configuration loading time.
- Business data preparation time.
- Calculation time.
- Result mapping time.
- Persistence time nếu được kiểm thử an toàn.
- Total execution time.
- SQL query count.
- Peak memory.

Tìm:

- Query trong employee loop.
- Query trong day loop.
- Repeated Workdays queries.
- Repeated configuration queries.
- Repeated business data queries.
- Unnecessary data copying.
- Unnecessary serialization.
- Duplicate calculations.

Chỉ tối ưu phần data preparation hoặc execution pattern khi chứng minh không thay đổi kết quả nghiệp vụ.

Không viết lại CalculateAttendance.

Không thay đổi:

- Business formulas.
- Calculation order.
- Precision.
- Rounding.
- Business enums.
- Historical resolution.
- Workdays semantics.
- Manual adjustment protection.
- Runtime write guards.
- Recalculation safety.

Bắt buộc chạy lại parity tests liên quan sau mỗi optimization.

## 22. Batch Processing and Memory Management

Đánh giá:

- Dataset size.
- Peak memory.
- Large result sets.
- ORM hydration.
- Array duplication.
- Large intermediate arrays.
- Repeated serialization.
- Response payload size.
- Chunking.
- Streaming nếu kiến trúc hiện tại phù hợp.

Nếu cần chia batch:

- Xác định batch boundaries.
- Bảo toàn business scope.
- Bảo toàn historical context.
- Bảo toàn calculation dependencies.
- Bảo toàn transaction semantics.
- Bảo toàn error reporting.
- Không bỏ sót hoặc xử lý trùng records.

Không tự chọn batch size cố định nếu chưa đo.

Có thể benchmark nhiều batch sizes phù hợp trên môi trường cô lập.

Không thay đổi transaction atomicity chỉ để tăng tốc.

Không tự triển khai queue, Redis, RabbitMQ hoặc background processing architecture mới.

Nếu cần kiến trúc xử lý nền, chỉ lập đề xuất NEEDS_APPROVAL.

## 23. Persistence Performance

Review:

- Workdays persistence nếu có.
- Attendances persistence.
- Multi-table writes.
- Batch inserts.
- Batch updates.
- ORM save behavior.
- Transaction duration.
- Database round trips.

Đặc biệt:

Không thay thế ORM save bằng raw SQL hoặc bulk update nếu làm mất:

- Validation.
- RulesChecker.
- Callbacks.
- Audit.
- Transaction.
- Manual adjustment protection.
- Business rules.

Không tự chuyển sang delete-and-insert để tăng tốc.

Không thay đổi record identity behavior ngoài các quyết định đã được phê duyệt.

Không ghi đè bảng công hiện có.

Không bypass runtime write guards.

Nếu một optimization đòi hỏi thay đổi persistence semantics, ghi NEEDS_APPROVAL.

## 24. Attendance Synchronization Performance

Review integration SQL Server → MySQL theo implementation hiện tại.

Kiểm tra:

- Source query.
- Incremental loading.
- Cursor hoặc watermark nếu có.
- Batch size.
- Duplicate detection.
- Source record identity.
- Database round trips.
- Retry behavior.
- Late-arriving records.
- Connection reuse.
- Logging overhead.
- Error handling.

Đánh giá khả năng xử lý khi scheduler chạy theo chu kỳ ngắn.

Đặc biệt kiểm tra:

- Job execution time.
- Overlapping jobs.
- Empty synchronization runs.
- Repeated scans.
- Duplicate records.
- Watermark advancement.

Không tự thay đổi cursor semantics.

Không thay đổi source identity.

Không làm mất late-arriving records.

Không tự cấu hình Scheduler chạy nhanh hơn.

Không chạy SQL Server synchronization thật.

Không sửa Windows Task Scheduler hoặc Cron.

Chỉ sử dụng mock integration hoặc môi trường test độc lập đã xác minh.

## 25. Checkpoint 16.7.F — Transaction and Concurrency Performance

Tái sử dụng kết quả Phase 15.11 và Phase 16.6.

Kiểm tra:

- Lock scope.
- Lock duration.
- Transaction duration.
- Deadlock handling.
- Lock timeout.
- Concurrent requests.
- Overlapping calculation scopes.
- Web/CLI consistency.
- V1/V2 shared database risks.

Kiểm thử nếu có môi trường cô lập:

- Hai requests cùng employee và period.
- Hai requests giao date range.
- Hai requests giao organization scope.
- Hai requests không giao scope.
- Concurrent Web và CLI execution.

Theo dõi:

- Execution time.
- Lock wait.
- Deadlock.
- Timeout.
- Partial failure.
- Duplicate records.
- Data integrity.
- Lock cleanup.

Không thực hiện concurrent write tests trên runtime.

Không chạy V1 và V2 đồng thời trên database hrm để benchmark.

Không tối ưu bằng cách bỏ lock hoặc giảm mức bảo vệ dữ liệu.

Không tự mở rộng hoặc thu hẹp lock scope làm thay đổi tính an toàn.

Không tự thay đổi isolation level.

Nếu cần concurrency architecture mới, lập đề xuất riêng.

## 26. Frontend Performance — Targeted Review Only

Frontend đã hoàn thành Phase 16.3 và Phase 16.3.1.

Không thực hiện lại Frontend & UI Regression diện rộng.

Chỉ review các performance issues có bằng chứng:

- Duplicate AJAX requests.
- Duplicate event handlers.
- Repeated widget initialization.
- Repeated Grid rebuild.
- Excessive response payload.
- Repeated lookup requests.
- Unnecessary DOM rendering.

Giữ nguyên:

- Pcoded theme.
- Layout.
- Common CSS.
- Grid design.
- Form design.
- OrgStructureTree.
- SweetAlert2.
- PNotify.
- Các màn hình đã ổn định.

Không redesign Frontend.

Chỉ sửa lỗi frontend performance đã chứng minh và có regression test phù hợp.

Nếu cần thay đổi lớn về giao diện, chỉ ghi technical backlog.

## 27. Application Configuration Review

Review configuration hiện tại:

- PHP memory_limit.
- max_execution_time.
- OPcache.
- Xdebug.
- CakePHP debug.
- DebugKit.
- ORM query logging.
- Application logging.
- Session configuration.
- Database connection configuration.

Phân biệt development và production.

Không tự chỉnh php.ini.

Không tự bật hoặc tắt Xdebug toàn hệ thống.

Không tự bật hoặc tắt OPcache.

Không tự thay đổi MySQL configuration.

Không tự thay đổi worker configuration.

Nếu configuration có ảnh hưởng hiệu năng, lập đề xuất:

- Current configuration.
- Expected production configuration.
- Evidence.
- Benefits.
- Risks.
- Deployment instructions.
- Approval status.

Không tăng timeout hoặc memory limit chỉ để che giấu vấn đề thuật toán hoặc query.

## 28. Optimization Decision Policy

Mỗi optimization phải có:

- Optimization ID.
- Module.
- File.
- Method.
- Bottleneck.
- Baseline evidence.
- Root cause.
- Proposed change.
- Expected improvement.
- Business impact.
- Security impact.
- Data integrity impact.
- Regression test plan.

Được phép thực hiện các optimization tối thiểu như:

- Loại repeated queries đã chứng minh.
- Batch load dữ liệu với phạm vi chính xác.
- Reuse dữ liệu trong cùng request.
- Loại fields không cần thiết nếu contract cho phép.
- Tối ưu grouping.
- Tối ưu data structures.
- Giảm unnecessary hydration.
- Tối ưu pagination mà không đổi kết quả.
- Loại duplicate requests đã xác minh.

Không thực hiện optimization chỉ vì code nhìn chưa đẹp.

Không refactor diện rộng.

Nếu chưa có bằng chứng benchmark nhưng phát hiện structural risk từ source, ghi SUSPECTED_BOTTLENECK và hướng kiểm chứng.

Không tuyên bố đã tăng tốc khi chưa có số đo phù hợp.

## 29. Before/After Benchmark

Sau mỗi optimization, chạy lại workload tương đương baseline.

Giữ nhất quán:

- Dataset.
- Employee scope.
- Date range.
- Input configuration.
- Environment.
- PHP configuration.
- Database configuration.
- Cache state hoặc ghi rõ khác biệt.
- Benchmark procedure.

So sánh:

- SQL query count.
- Database time.
- Application time.
- Total execution time.
- Peak memory.
- Response size.
- Output records.
- Errors.
- Lock duration nếu đo được.

Tính improvement:

(Before - After) / Before × 100%.

Không tính phần trăm improvement khi baseline bằng 0 hoặc không có số đo hợp lệ.

Nếu execution time giảm nhưng memory tăng, báo cáo rõ trade-off.

Nếu optimization không cải thiện đáng kể hoặc làm tăng rủi ro nghiệp vụ, không giữ thay đổi chỉ để có kết quả báo cáo.

## 30. Business Parity Regression

Đây là acceptance gate bắt buộc.

Sau mỗi optimization liên quan Attendance, chạy lại các tests từ Phase 14, 15, 15.11 và 16.6 phù hợp.

So sánh trước và sau:

- Employee selection.
- Historical context.
- Attendance Grade.
- Roster.
- Shift.
- Raw attendance logs.
- Leave.
- Overtime.
- Duty.
- Post-duty.
- Workday Analysis.
- Workdays.
- Attendance results.
- Persisted results nếu test được an toàn.

So sánh field-level và business-key-level.

Không chỉ so sánh tổng công tháng.

Không thay đổi expected results để test PASS.

Không nới lỏng precision tolerance nhằm chấp nhận sai lệch do optimization.

Nếu phát hiện regression nghiệp vụ:

- Xác định root cause.
- Sửa optimization hoặc loại bỏ phần thay đổi gây regression.
- Giữ nguyên các thay đổi không liên quan của người dùng.
- Chạy lại parity tests.
- Báo cáo kết quả.

Không chấp nhận tăng hiệu năng bằng cách làm sai dữ liệu chấm công.

## 31. Security and Data Integrity Regression

Sau khi tối ưu:

- Chạy PermissionService tests nếu sửa permission logic.
- Chạy authorization tests liên quan.
- Chạy Table/Entity tests nếu sửa ORM.
- Chạy transaction tests nếu sửa persistence.
- Chạy historical context tests.
- Chạy soft-delete tests.
- Chạy data scope tests.
- Chạy concurrency tests nếu môi trường hỗ trợ.
- Chạy runtime write guard tests.

Không để optimization làm mất:

- Authorization.
- Data scope.
- Audit.
- Validation.
- Transaction.
- Historical references.
- Manual adjustment protection.
- Overwrite protection.

Nếu một optimization không thể kiểm chứng an toàn, giữ proposal thay vì áp dụng vào nghiệp vụ đang hoạt động.

## 32. Payroll Performance Readiness

Chỉ đánh giá nền tảng phục vụ Phase 17.

Review khả năng tái sử dụng:

- Batch employee loading.
- Historical WorkHistory resolution.
- Contract effective-date loading.
- Workdays retrieval.
- Attendances retrieval.
- Data grouping.
- Existing transaction infrastructure.
- Existing Common Services.

Ghi nhận:

- Các components có thể tái sử dụng.
- Các bottlenecks có thể ảnh hưởng Payroll.
- Các giới hạn dataset.
- Các yêu cầu benchmark tương lai.
- Các dependency chưa được xác minh.

Không xây dựng Payroll Engine.

Không thiết kế công thức lương.

Không tạo Payroll tables.

Không tự phát triển salary processing jobs.

Phase 17 tiếp tục chờ nghiệp vụ từ người dùng.

## 33. Checkpoint 16.7.G — Findings Classification

Phân loại findings:

- N_PLUS_ONE_QUERY.
- REPEATED_QUERY.
- INEFFICIENT_SQL.
- MISSING_INDEX_CANDIDATE.
- EXCESSIVE_DATA_LOADING.
- EXCESSIVE_ORM_HYDRATION.
- MEMORY_PRESSURE.
- DUPLICATE_CALCULATION.
- REPEATED_CONFIGURATION_RESOLUTION.
- PERMISSION_QUERY_OVERHEAD.
- LOOKUP_QUERY_OVERHEAD.
- FRONTEND_DUPLICATE_REQUEST.
- LONG_TRANSACTION.
- CONCURRENCY_BOTTLENECK.
- LOCK_CONTENTION.
- CONFIGURATION_RISK.
- BENCHMARK_COVERAGE_GAP.
- SUSPECTED_BOTTLENECK.
- NEEDS_APPROVAL.

Severity:

P0 — Critical:

- Performance issue gây hệ thống ngừng hoạt động nghiêm trọng.
- Resource exhaustion có nguy cơ ảnh hưởng hệ thống.
- Deadlock hoặc timeout nghiêm trọng làm mất tính toàn vẹn dữ liệu.

P1 — High:

- Bottleneck ảnh hưởng chức năng nghiệp vụ trọng yếu.
- Attendance processing không đáp ứng workload đã xác nhận.
- Repeated queries gây tải lớn có bằng chứng.

P2 — Medium:

- Query hoặc memory overhead có thể tối ưu.
- Performance degradation trong phạm vi hạn chế.
- Các vấn đề cần benchmark bổ sung.

P3 — Low:

- Minor inefficiencies.
- Documentation gaps.
- Optional optimizations.

Không tạo findings giả.

Không tự gán P0/P1 chỉ vì một đoạn code sử dụng vòng lặp.

Mỗi finding cần evidence hoặc ghi rõ chưa được kiểm chứng.

## 34. Final Regression

Sau khi hoàn thành optimization:

- Chạy PHP syntax checks.
- Chạy JavaScript syntax checks nếu liên quan.
- Chạy targeted performance benchmarks.
- Chạy targeted unit tests.
- Chạy ORM regression tests.
- Chạy Common Service regression.
- Chạy Attendance parity regression.
- Chạy security regression nếu liên quan.
- Chạy persistence regression nếu môi trường an toàn.
- Chạy toàn bộ PHPUnit suite đã xác minh an toàn.
- Kiểm tra git diff --check.

Báo cáo:

- Total tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.
- Business parity status.
- Performance improvement evidence.

Không đánh dấu PASS cho test chưa chạy.

Không tuyên bố performance ready nếu chưa có benchmark đủ căn cứ.

## 35. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-07-performance-audit-review.md.
- docs/testing/performance-baseline-report.md.
- docs/testing/performance-benchmark-report.md.
- docs/testing/performance-audit-findings.md.
- docs/testing/performance-regression-report.md.
- docs/migration/database-index-proposals.md.
- docs/development/performance-standard.md.
- docs/setup/production-performance-checklist.md.
- docs/migration/phase-16-08-readiness-review.md.

Cập nhật:

- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/workday-analysis-performance-report.md.
- docs/testing/attendance-calculation-performance-report.md.
- docs/business/payroll-source-data.md nếu liên quan.

Có thể tạo benchmark scripts trong thư mục tests hoặc tooling hiện có theo project conventions.

Mọi benchmark scripts phải có:

- Hướng dẫn chạy.
- Preconditions.
- Datasource isolation verification.
- Runtime protection.
- Dataset description.
- Expected side effects.
- Metrics definition.

Không cho phép benchmark script fallback sang database hrm.

Không tạo tài liệu trùng lặp.

Không lưu credentials hoặc dữ liệu nhân viên thật.

## 36. Execution Strategy

Thực hiện tuần tự:

### 16.7.A — Environment and Baseline

- Recover context.
- Verify test isolation.
- Existing benchmarks.
- Performance baseline.
- Workload definitions.

### 16.7.B — Database and ORM

- SQL query review.
- N+1 detection.
- Query execution plans.
- Batch loading candidates.
- Index proposals.

### 16.7.C — Core and Common Services

- PermissionService.
- OptionService.
- OrgStructureHierarchyService.
- Employee Lookup.
- Employees.
- WorkHistories.
- Contracts.

### 16.7.D — Workday Analysis

- Raw attendance logs.
- Historical resolution.
- Roster and Shift loading.
- Business input loading.
- Memory usage.
- Workday parity.

### 16.7.E — Attendance Calculation

- Workdays retrieval.
- Calculation preparation.
- Batch processing.
- Memory.
- Persistence.
- Synchronization.
- Business parity.

### 16.7.F — Concurrency and Targeted Performance

- Transaction duration.
- Lock contention.
- Concurrent operations.
- Targeted frontend performance.
- Application configuration.
- Before/after benchmarks.

### 16.7.G — Final Review

- Findings.
- Verified optimizations.
- Regression.
- Documentation.
- Remaining blockers.
- Phase 16.8 readiness.

Cập nhật tiến độ sau mỗi checkpoint.

Không thực hiện lại checkpoint đã có bằng chứng.

Hạn chế sử dụng nhiều subagents song song.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 37. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại các Phase đã hoàn thành.
- Không redesign Frontend.
- Không thay đổi SweetAlert2.
- Không thay đổi thuật toán tính công.
- Không thay đổi công thức nghiệp vụ.
- Không thay đổi precision hoặc rounding.
- Không thay đổi historical resolution rules.
- Không thay đổi permission semantics.
- Không làm suy yếu security guards.
- Không thay đổi database schema.
- Không tự tạo index.
- Không tự xóa index.
- Không tự thêm foreign keys.
- Không tự thêm unique constraints.
- Không chạy SQL patches.
- Không tự cấp quyền.
- Không tự thay đổi php.ini.
- Không tự thay đổi production configuration.
- Không ghi dữ liệu test vào hrm.
- Không chạy load tests trên runtime.
- Không chạy stress tests trên runtime.
- Không sửa WorkHistories thật.
- Không sửa Workdays thật.
- Không sửa Attendances thật.
- Không mở khóa ghi đè bảng công.
- Không chạy tính công thật.
- Không chạy phân tích ngày công thật.
- Không chạy SQL Server synchronization thật.
- Không chạy Scheduler.
- Không triển khai Redis hoặc Queue infrastructure mới.
- Không nâng cấp dependencies.
- Không refactor diện rộng.
- Không triển khai Payroll.
- Không tự commit hoặc push.

Chỉ thực hiện performance optimization tối thiểu đã được chứng minh và có regression evidence phù hợp.

## 38. Final Report

Báo cáo theo các nhóm:

### A. Performance Environment

- PHP environment.
- Database environment.
- Test isolation.
- Dataset sizes.
- Workloads.
- Measurement methodology.
- Benchmark limitations.

### B. Baseline

- Query counts.
- Execution time.
- Database time.
- Peak memory.
- Response size.
- Existing bottlenecks.

### C. Database Performance

- N+1 findings.
- Repeated queries.
- SQL execution plans.
- ORM findings.
- Index proposals.
- Các queries chưa đo.

### D. Common Service Performance

- PermissionService.
- OptionService.
- OrgStructureHierarchyService.
- Employee Lookup.
- Các Common đã tối ưu.
- Regression results.

### E. Attendance Performance

- Workday Analysis.
- WorkHistory resolution.
- Roster and Shift resolution.
- AttendanceLogs retrieval.
- Workdays retrieval.
- CalculateAttendance.
- Persistence.
- Synchronization.
- Peak memory.
- Query count.

### F. Before/After Results

Đối với mỗi optimization:

- Module.
- Optimization ID.
- Dataset size.
- Before query count.
- After query count.
- Before execution time.
- After execution time.
- Before peak memory.
- After peak memory.
- Improvement percentage.
- Trade-offs.
- Business parity status.
- Evidence.

### G. Concurrency and Safety

- Transaction duration.
- Lock contention.
- Concurrent tests.
- Runtime write guards.
- Recalculation protection.
- Manual adjustment protection.
- Remaining production blockers.

### H. Findings

- P0.
- P1.
- P2.
- P3.
- Fixed findings.
- Remaining findings.
- NEEDS_APPROVAL.
- Proposed indexes.
- Proposed configuration changes.
- Benchmark coverage gaps.

### I. Regression Results

- PHPUnit tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.
- Business parity.
- Security regression.
- Data integrity regression.

### J. Final Readiness

- Files created.
- Files modified.
- Documentation updates.
- Technical backlog.
- Remaining blockers.
- Database changes: NONE nếu thực tế không có.
- Runtime data changes: NONE nếu thực tế không có.
- Payroll performance readiness.
- Điều kiện bắt đầu Phase 16.8.

Trạng thái:

- VERIFIED.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- BLOCKED.
- NEEDS_APPROVAL.
- READY_FOR_PHASE_16_8.

Chỉ đánh dấu READY_FOR_PHASE_16_8 khi hoàn thành phạm vi performance audit có thể thực hiện an toàn và không còn blocker ngăn cản User Acceptance Testing.

Không tự tuyên bố production ready.

Không tuyên bố tăng hiệu năng nếu chưa có bằng chứng đo lường.

Dừng lại sau Phase 16.7.

Không tự chuyển sang Phase 16.8, Phase 16.9, Phase 16.10 hoặc Phase 17.

# Phase 16.8 — User Acceptance Testing & Business Workflow Verification

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Các checkpoint Phase 16 đã thực hiện:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.
- Phase 16.4 — Database Integrity Audit.
- Phase 16.5 — Permission & Security Audit.
- Phase 16.6 — Attendance Business Acceptance.
- Phase 16.7 — Performance Audit & Optimization.

Tiếp tục Phase 16.8 — User Acceptance Testing.

Xác minh báo cáo hoàn thành và readiness của Phase 16.7 trước khi bắt đầu.

Phase này tập trung nghiệm thu hệ thống dưới góc độ người sử dụng thực tế, kiểm chứng các quy trình nghiệp vụ đầu cuối và chuẩn bị tài liệu nghiệm thu.

Không thực hiện lại toàn bộ các Phase đã hoàn thành.

Không phát triển thêm module mới.

Không redesign Frontend.

Không viết lại thuật toán tính công.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management vẫn ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Không triển khai Payroll.

## 2. Objectives

- Xây dựng Master UAT Plan.
- Xây dựng các Business Workflow Scenarios.
- Kiểm tra toàn bộ chức năng dưới góc độ người sử dụng.
- Kiểm tra sự liên kết giữa các module.
- Kiểm tra quy trình tiếp nhận nhân viên.
- Kiểm tra quy trình thay đổi quá trình công tác.
- Kiểm tra quy trình quản lý hợp đồng.
- Kiểm tra quy trình vận hành chấm công.
- Kiểm tra dữ liệu lịch sử.
- Kiểm tra quyền theo vai trò thực tế.
- Kiểm tra khả năng sử dụng giao diện.
- Kiểm tra validation và thông báo lỗi.
- Kiểm tra các tình huống nghiệp vụ thất bại.
- Kiểm tra các giới hạn đã được ghi nhận.
- Tổng hợp các vấn đề cần người dùng xác nhận.
- Tạo Manual UAT Checklist.
- Tạo User Acceptance Report.
- Chuẩn bị Phase 16.9 — Release Candidate.

Nguyên tắc:

- Business Workflow First.
- User Perspective First.
- Evidence-based Acceptance.
- Data Integrity First.
- Security First.
- Minimal Fixes.
- No Production Data Mutation.
- No Automatic User Sign-off.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ chỉnh sửa HRM V2 trong phạm vi được phép.

Không thay đổi database runtime.

## 4. Mandatory References

Đọc:

- AGENTS.md.
- Skill cakephp-crud.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/development/hrm-ui-standard.md.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/security-standard.md.
- docs/development/performance-standard.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/permission-mapping.md.
- docs/migration/technical-backlog.md.
- docs/migration/phase-16-01-system-inventory-review.md.
- docs/migration/phase-16-02-backend-regression-review.md.
- docs/migration/phase-16-03-frontend-ui-regression-review.md.
- docs/migration/phase-16-03-01-sweetalert2-dialog-standardization.md.
- docs/migration/phase-16-04-database-integrity-review.md.
- docs/migration/phase-16-05-permission-security-review.md.
- docs/migration/phase-16-06-attendance-business-acceptance-review.md.
- docs/migration/phase-16-07-performance-audit-review.md.
- docs/migration/phase-16-08-readiness-review.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/system-acceptance-criteria.md.
- docs/testing/attendance-business-acceptance-report.md.
- docs/testing/performance-benchmark-report.md.
- docs/business/attendance-recalculation-safety.md.
- docs/business/attendance-business-decision-register.md.
- docs/business/payroll-source-data.md.

Đọc thêm các tài liệu nghiệp vụ liên quan theo từng scenario.

Xác minh tên và đường dẫn thực tế.

Tái sử dụng tài liệu đã tồn tại.

Không tạo tài liệu trùng lặp.

Không đọc lại toàn bộ source nếu tài liệu và bằng chứng hiện tại đã đủ.

## 5. Pre-UAT Review

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Các file chưa được Git tracking.
- Phase 16.7 completion status.
- Phase 16.8 readiness.
- Existing test reports.
- Existing performance reports.
- Existing security findings.
- Existing database findings.
- Attendance business acceptance results.
- Technical backlog.
- P0/P1/P2/P3 findings.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.
- Production write blockers.

Không giả định mọi Phase đã được nghiệm thu đầy đủ chỉ vì implementation đã hoàn thành.

Không tự đóng findings chưa có bằng chứng xử lý.

Không ghi đè thay đổi của người dùng.

## 6. Checkpoint 16.8.A — UAT Scope and Environment Safety

Xác định:

- UAT scope.
- Module scope.
- Business workflow scope.
- Test environment.
- Browser environment.
- Database isolation.
- Test accounts.
- Permission fixtures.
- Synthetic employee fixtures.
- Mock integration.
- Existing test infrastructure.

Chỉ sử dụng môi trường test độc lập đã được xác minh hoặc mock API phù hợp.

Không ghi dữ liệu vào database hrm.

Không tự tạo hoặc import database test nếu chưa được người dùng phê duyệt.

Không tự tạo tài khoản trên database runtime.

Không tự cấp quyền runtime.

Không sử dụng dữ liệu nhân viên thật làm fixtures.

Không chạy Scheduler.

Không chạy SQL Server synchronization thật.

Không chạy Workday Analysis hoặc Attendance Calculation có side effects trên runtime.

Nếu chưa có môi trường UAT độc lập:

- Thực hiện static verification.
- Tái sử dụng offline tests.
- Chạy mocked browser tests nếu có.
- Chuẩn bị manual UAT scenarios.
- Ghi NOT_TESTED hoặc BLOCKED cho các thao tác chưa thể kiểm thử an toàn.

Không tuyên bố đã thực hiện actual UAT nếu chỉ kiểm tra source code.

## 7. UAT Role and Persona Definition

Xác định các nhóm người dùng dựa trên hệ thống phân quyền hiện hành.

Các personas đề xuất để xây dựng scenario:

- System Administrator.
- HR Administrator.
- HR Employee.
- Attendance Operator.
- Manager nếu nghiệp vụ hiện tại hỗ trợ.
- Read-only User.
- Unauthorized User.

Đây chỉ là test personas.

Không mặc định các Roles trên đã tồn tại trong database.

Không tự tạo production Roles.

Không tự tạo permission codes.

Không tự cấp quyền.

Mỗi persona phải được mapping với quyền thực tế đã xác minh từ Phase 16.5.

Đối với mỗi persona ghi:

- Business responsibility.
- Allowed modules.
- Allowed actions.
- Restricted actions.
- Permission codes.
- Data scope nếu có.
- Expected behavior.
- Test fixture.

Nếu hệ thống chưa có data scope theo đơn vị, không tự tạo quy tắc mới.

## 8. Master UAT Matrix

Xây dựng Master UAT Matrix.

Mỗi test case gồm:

- UAT ID.
- Module.
- Business workflow.
- Test objective.
- User persona.
- Required permissions.
- Preconditions.
- Input data.
- Execution steps.
- Expected results.
- Actual results.
- Verification method.
- Evidence.
- Priority.
- Status.
- Related finding.
- Manual acceptance requirement.

Phân loại verification method:

- STATIC_REVIEW.
- UNIT_TEST.
- MOCKED_BROWSER_TEST.
- ISOLATED_INTEGRATION_TEST.
- ACTUAL_END_TO_END_TEST.
- MANUAL_USER_ACCEPTANCE.

Không gộp các phương pháp kiểm chứng thành cùng một loại evidence.

Phân loại trạng thái:

- PASS.
- FAIL.
- PARTIALLY_VERIFIED.
- NOT_TESTED.
- BLOCKED.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.
- PENDING_USER_ACCEPTANCE.
- NOT_APPLICABLE.

Không tự đánh dấu MANUAL_USER_ACCEPTANCE là PASS.

Chỉ người dùng hoặc người có trách nhiệm nghiệp vụ mới xác nhận nghiệm thu thủ công.

## 9. Checkpoint 16.8.B — System Administration UAT

Kiểm thử toàn bộ quy trình quản trị hệ thống thực tế.

Phạm vi:

- Login.
- Logout.
- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions.
- Menu.
- PermissionService.

Business scenarios:

- Đăng nhập bằng tài khoản hợp lệ.
- Đăng nhập thất bại.
- Tài khoản không hoạt động.
- Tạo tài khoản trong test environment.
- Chỉnh sửa thông tin tài khoản.
- Thay đổi nhóm tài khoản.
- Cấp quyền theo nhóm trong môi trường test cô lập.
- Quyền riêng người dùng.
- Thu hồi quyền.
- Truy cập chức năng được phép.
- Truy cập chức năng không được phép.
- Logout.
- Session expiration nếu kiểm thử được.

Xác minh:

- Menu hiển thị đúng quyền.
- Toolbar hiển thị đúng quyền.
- API từ chối thao tác trái quyền.
- Các lỗi hiển thị rõ ràng.
- Quyền riêng áp dụng đúng semantics.
- Không có privilege escalation.

Tái sử dụng Security Regression Tests từ Phase 16.5.

Không thực hiện lại toàn bộ Security Audit.

## 10. Master Data UAT

Sử dụng module inventory thực tế.

Kiểm tra các danh mục đã triển khai.

Business scenarios:

- Mở danh sách.
- Tìm kiếm.
- Thêm bản ghi.
- Chỉnh sửa bản ghi.
- Kiểm tra validation.
- Kiểm tra duplicate.
- Xác nhận xóa.
- Hủy xóa.
- Xóa theo nghiệp vụ.
- Kiểm tra reference constraints.
- Refresh danh sách.
- Sử dụng danh mục tại các Dropdown của module khác.

Đặc biệt kiểm tra:

- Ethnics.
- Religions.
- Educations.
- Regions.
- Employee-related master data.
- Contract-related master data.
- Currencies.
- SalaryRanks.
- SalaryRankDetails.
- Các danh mục thực tế khác.

Không mặc định mọi danh mục có cùng business rules.

Không tự phát triển các danh mục chưa thuộc phạm vi.

## 11. Organization Management UAT

Kiểm tra quy trình quản lý cơ cấu tổ chức.

Business scenarios:

- Xem cây tổ chức.
- Xem danh sách đơn vị.
- Tạo đơn vị trong môi trường test.
- Tạo đơn vị con.
- Chỉnh sửa thông tin đơn vị.
- Chọn parent.
- Kiểm tra hierarchy.
- Kiểm tra invalid parent.
- Kiểm tra cycle protection.
- Kiểm tra xóa đơn vị có dữ liệu liên quan.
- Sử dụng đơn vị trong Employees.
- Sử dụng đơn vị trong WorkHistories.
- Sử dụng đơn vị trong OrgRosters.
- Lọc dữ liệu theo đơn vị.

Kiểm tra OrgStructureTree:

- Single selection.
- Multiple selection.
- Check All.
- Uncheck All.
- Cascading selection.
- Indeterminate state.
- Search.
- Clear selection.
- Modal positioning.

Chỉ kiểm thử các chức năng thực tế đã triển khai.

Giữ nguyên giao diện đã ổn định.

Không sửa cấu trúc cây hoặc schema.

## 12. Checkpoint 16.8.C — Employee Onboarding UAT

Xây dựng scenario đầu cuối tiếp nhận nhân viên mới.

Sử dụng synthetic employee.

Các bước nghiệp vụ có thể gồm:

1. Chuẩn bị master data cần thiết.
2. Xác định đơn vị tổ chức.
3. Tạo hồ sơ nhân viên.
4. Nhập thông tin cá nhân.
5. Nhập thông tin liên hệ.
6. Nhập địa chỉ.
7. Nhập thông tin công việc.
8. Khai báo quá trình công tác.
9. Khai báo ngày hiệu lực.
10. Tạo hợp đồng.
11. Thiết lập phương thức tính công.
12. Thiết lập lịch làm việc.
13. Tra cứu lại hồ sơ.
14. Xác minh dữ liệu đã lưu.

Chỉ áp dụng các bước phù hợp với workflow thực tế.

Kiểm tra:

- Employee code.
- Required fields.
- Validation.
- Dropdown binding.
- Address mapping.
- Organization mapping.
- Employee status.
- Historical records.
- Date fields.
- Audit.
- Transaction.

Không tự thêm workflow onboarding mới.

Không tự tạo nghiệp vụ nếu HRM V1/V2 chưa hỗ trợ.

## 13. Employee Profile UAT

Kiểm tra toàn bộ Employees Full-page Form.

Đối chiếu số lượng tab và nhóm thông tin thực tế.

Kiểm tra:

- Mở hồ sơ.
- Chuyển tab.
- Chỉnh sửa thông tin.
- Lưu dữ liệu.
- Cancel.
- Return to list.
- Reload hồ sơ.
- Binding Dropdown.
- Date controls.
- Validation.
- Permission-based actions.

Đặc biệt:

- Chỉnh sửa một nhóm thông tin không làm mất dữ liệu nhóm khác.
- Partial payload bảo toàn dữ liệu.
- Không ghi đè field chưa được load.
- Không hiển thị sai thông tin của nhân viên khác.
- Không mất dữ liệu khi chuyển tab.

Không redesign Employees UI.

Không thay đổi số lượng tab đã thống nhất.

## 14. Employee Lifecycle UAT

Kiểm tra các quy trình nghiệp vụ:

- Nhân viên mới vào làm.
- Nhân viên thay đổi đơn vị.
- Nhân viên thay đổi chức vụ.
- Nhân viên thay đổi vị trí.
- Nhân viên thay đổi phương thức tính công.
- Nhân viên thay đổi lịch làm việc.
- Nhân viên nghỉ việc.
- Nhân viên có dữ liệu lịch sử.
- Nhân viên có bản ghi tương lai.

Đặc biệt kiểm tra WorkHistories.

Xác minh:

- Effective date.
- Historical ordering.
- Current employee context.
- Previous employee context.
- Attendance dependencies.
- Historical data preservation.

Không sử dụng thông tin nhân viên hiện tại thay thế dữ liệu lịch sử ngoài quy tắc nghiệp vụ.

Không tự sửa lịch sử công tác thật.

Không tự tạo workflow duyệt điều chuyển hoặc nghỉ việc.

## 15. Employee Records UAT

Kiểm tra các module hồ sơ thực tế:

- EmployeeQualifications.
- EmployeeCertificates.
- EmployeeBankAccounts.
- EmployeeDocumentRequests.
- Rewards.
- Disciplines.
- Các module đã xác minh khác.

Business scenarios:

- Tìm nhân viên.
- Thêm thông tin hồ sơ.
- Chỉnh sửa.
- Xóa theo nghiệp vụ.
- Tra cứu lịch sử.
- Kiểm tra association.
- Kiểm tra validation.
- Kiểm tra quyền truy cập.

Bảo vệ thông tin ngân hàng và dữ liệu cá nhân.

Không sử dụng thông tin tài khoản ngân hàng thật trong test fixtures.

Không tự gộp các module nghiệp vụ độc lập.

## 16. Checkpoint 16.8.D — Contract Management UAT

Kiểm tra toàn bộ quy trình quản lý hợp đồng.

Business scenarios:

- Tạo hợp đồng cho nhân viên.
- Nhập số hợp đồng.
- Chọn loại hợp đồng.
- Chọn ngày hiệu lực.
- Chọn ngày hết hạn nếu phù hợp.
- Nhập các điều khoản hợp đồng.
- Chọn ngạch và bậc lương.
- Chọn tiền tệ.
- Nhập các trường lương và phụ cấp thực tế.
- Lưu hợp đồng.
- Chỉnh sửa hợp đồng.
- Tra cứu lại hợp đồng.

Kiểm tra:

- Required fields.
- Duplicate contract number.
- Employee references.
- Effective dates.
- Decimal precision.
- Currency mapping.
- Validation.
- Audit.
- Permission.
- Historical data.

Không tự sinh số hợp đồng nếu nghiệp vụ hiện tại yêu cầu nhập thủ công.

Không tự động gán mức lương khi chọn ngạch/bậc nếu nghiệp vụ hiện tại không làm vậy.

Không xây dựng Payroll formulas.

## 17. AppendixContracts UAT

Kiểm tra quy trình quản lý phụ lục hợp đồng.

Business scenarios:

- Mở hợp đồng đã tồn tại.
- Thêm phụ lục.
- Nhập thông tin thay đổi.
- Nhập ngày hiệu lực.
- Lưu phụ lục.
- Chỉnh sửa phụ lục.
- Xóa phụ lục theo nghiệp vụ.
- Refresh danh sách.
- Tra cứu hợp đồng và phụ lục lịch sử.

Xác minh:

- Phụ lục thuộc đúng hợp đồng cha.
- Không hiển thị phụ lục hợp đồng khác.
- Không làm mất điều khoản hợp đồng ban đầu.
- Không tự ghi đè hợp đồng theo phụ lục ngoài nghiệp vụ đã xác nhận.
- Không xóa hợp đồng có phụ lục trái quy tắc.
- Permission riêng của phụ lục nếu có.

Kiểm tra Currency Dropdown và các numeric fields.

Không thay đổi cơ chế xác định lương có hiệu lực khi chưa có nghiệp vụ Payroll.

## 18. Checkpoint 16.8.E — Attendance Configuration UAT

Kiểm tra các cấu hình chấm công:

- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- Holidays nếu có.
- Các cấu hình thực tế khác.

Business scenarios:

- Tạo phương thức tính công.
- Tạo ca làm việc.
- Cấu hình thời gian ca.
- Cấu hình ca qua ngày.
- Tạo lịch làm việc.
- Cấu hình chu kỳ lịch.
- Gán lịch làm việc cho đơn vị.
- Xác định ngày hiệu lực.
- Kiểm tra lịch cá nhân.
- Kiểm tra lịch đơn vị.
- Kiểm tra historical configuration.

Xác minh dữ liệu cấu hình được Workday Analysis và Attendance Calculation sử dụng đúng.

Tái sử dụng kết quả Phase 16.6.

Không tự thay đổi cấu hình thật.

Không tự đặt quy tắc công chuẩn.

Không tự giả định ngày nghỉ cố định.

## 19. Leave Management UAT

Kiểm tra quy trình nghỉ phép thực tế.

Business scenarios:

- Chọn nhân viên.
- Chọn loại nghỉ.
- Chọn thời gian nghỉ.
- Nhập số lượng nếu nghiệp vụ yêu cầu.
- Chọn người duyệt nếu có.
- Lưu bản ghi.
- Chỉnh sửa.
- Xóa theo nghiệp vụ.
- Tìm kiếm và tra cứu.
- Kiểm tra kết quả trong Workday Analysis.
- Kiểm tra kết quả bảng công.

Kiểm tra:

- Nghỉ nguyên ngày.
- Nghỉ nửa ngày.
- Nghỉ theo giờ nếu hỗ trợ.
- Nghỉ qua nhiều ngày.
- Nghỉ hưởng lương.
- Nghỉ không hưởng lương.
- Nghỉ trùng các dữ liệu nghiệp vụ khác.

Không tự tạo workflow duyệt nghỉ phép.

Không tự tính số dư phép nếu chưa có nghiệp vụ.

Không tự trừ phép.

## 20. Overtime Management UAT

Kiểm tra quy trình tăng ca.

Business scenarios:

- Chọn nhân viên.
- Chọn loại tăng ca.
- Chọn ca nếu cần.
- Nhập thời gian.
- Nhập số lượng.
- Lưu.
- Chỉnh sửa.
- Xóa.
- Tra cứu.
- Kiểm tra dữ liệu đầu vào tính công.
- Kiểm tra kết quả công.

Kiểm tra các loại tăng ca thực tế.

Đối chiếu OvertimeTypeID1234 hoặc mapping tương ứng nếu tồn tại.

Không tự áp dụng hệ số tiền tăng ca.

Không tạo nghiệp vụ duyệt tăng ca mới.

Không tự sinh tăng ca từ dữ liệu máy công.

## 21. Duty and Post-duty UAT

Kiểm tra nghiệp vụ trực và ra trực đã triển khai.

Business scenarios:

- Chọn nhân viên.
- Khai báo thông tin trực.
- Khai báo thông tin ra trực nếu có.
- Nhập thời gian.
- Lưu.
- Chỉnh sửa.
- Xóa theo nghiệp vụ.
- Tra cứu lịch sử.
- Kiểm tra ảnh hưởng đến Workday Analysis.
- Kiểm tra ảnh hưởng đến Attendances.

Không mặc định trực tương đương tăng ca.

Không tự quy định công ra trực.

Không tự tính phụ cấp trực.

Không phát triển nghiệp vụ Payroll.

## 22. Checkpoint 16.8.F — Monthly Attendance Workflow UAT

Xây dựng scenario đầu cuối vận hành chấm công theo kỳ.

Các bước dự kiến:

1. Xác định kỳ công.
2. Xác định employee scope.
3. Kiểm tra Employees.
4. Kiểm tra WorkHistories.
5. Kiểm tra Attendance Grades.
6. Kiểm tra Shifts.
7. Kiểm tra Rosters.
8. Kiểm tra OrgRosters.
9. Kiểm tra LeaveDays.
10. Kiểm tra Overtimes.
11. Kiểm tra Duty và Post-duty.
12. Kiểm tra AttendanceLogs.
13. Thực hiện Workday Analysis.
14. Kiểm tra Workdays.
15. Thực hiện CalculateAttendance.
16. Kiểm tra Attendances.
17. Đối soát kết quả.
18. Export nếu chức năng thực tế tồn tại.
19. Ghi nhận các vấn đề cần xử lý.

Xác minh trình tự thực tế từ source và tài liệu nghiệp vụ.

Không tự tạo quy trình chốt công hoặc duyệt bảng công nếu chưa tồn tại.

Không thực hiện tính công thật trên database hrm.

Không chạy toàn bộ workflow có side effects trên runtime.

Chỉ chạy end-to-end scenario trong môi trường test độc lập đã xác minh.

Nếu không có môi trường an toàn, tạo manual scenario và ghi BLOCKED hoặc PENDING_USER_ACCEPTANCE phù hợp.

## 23. AttendanceLogs and Synchronization UAT

Kiểm tra quy trình sử dụng dữ liệu máy chấm công.

Xác minh:

- Dữ liệu đầu vào.
- Employee attendance code.
- Timestamp.
- Source identity.
- Device mapping nếu có.
- Duplicate handling.
- Synchronization status.
- Error handling.
- Tra cứu dữ liệu.

Tái sử dụng test fixtures và integration mocks hiện có.

Không chạy SQL Server synchronization thật.

Không tự tạo hoặc sửa dữ liệu máy chấm công.

Không thay đổi Scheduler.

Không tự kích hoạt tiến trình đồng bộ V2 song song với V1.

## 24. Workday Analysis UAT

Kiểm tra theo góc độ người sử dụng:

- Mở màn hình.
- Chọn khoảng ngày.
- Chọn nhân viên.
- Chọn đơn vị.
- Thực hiện tìm kiếm.
- Thực hiện phân tích nếu có quyền và môi trường an toàn.
- Kiểm tra loading.
- Kiểm tra kết quả.
- Kiểm tra thông tin từng ngày.
- Kiểm tra dữ liệu thiếu lượt công.
- Kiểm tra đi trễ.
- Kiểm tra về sớm.
- Kiểm tra ca qua ngày.
- Kiểm tra dữ liệu nghỉ phép.
- Kiểm tra tăng ca.
- Kiểm tra trực và ra trực.

Kiểm tra validation và error handling.

Không viết lại Workday Analysis Engine.

Không thay đổi Workdays semantics.

Không thực hiện lại toàn bộ Phase 16.6.

## 25. Attendance Calculation UAT

Kiểm tra màn hình bảng công.

Business scenarios:

- Xem bảng công.
- Chọn kỳ công.
- Chọn nhân viên.
- Chọn đơn vị.
- Tìm kiếm.
- Kiểm tra dữ liệu từng ngày.
- Kiểm tra các chỉ số tổng hợp.
- Kiểm tra quyền tính công.
- Kiểm tra xác nhận tính công.
- Hủy thao tác tính công.
- Kiểm tra blocked responses.
- Kiểm tra kết quả sau xử lý trong môi trường test an toàn.
- Export nếu đã triển khai.

Kiểm tra SweetAlert2 confirmation đã chuẩn hóa ở Phase 16.3.1.

Không gọi API ghi khi người dùng hủy.

Không giả lập success khi nghiệp vụ bị chặn.

Không tự mở khóa ghi đè bảng công.

Không thay đổi thuật toán tính công.

## 26. Existing Attendance and Recalculation UAT

Sử dụng findings và quyết định từ Phase 15.11 và Phase 16.6.

Kiểm tra:

- Bảng công đã tồn tại.
- Yêu cầu tính công lại.
- Dữ liệu có khả năng đã điều chỉnh thủ công.
- Overwrite protection.
- Runtime write guards.
- User confirmation.
- Error messages.
- Record identity.
- Data preservation.

Nếu chưa có cơ chế đáng tin cậy nhận diện dữ liệu chỉnh sửa thủ công:

- Giữ nguyên cơ chế bảo vệ.
- Không mở khóa ghi đè.
- Không tự suy đoán manual adjustment.
- Không tự thay đổi schema.
- Không tự tạo adjustment history.
- Ghi nhận pending business decision.

UAT phải kiểm chứng cơ chế bảo vệ hoạt động đúng.

Không coi việc guard từ chối thao tác chưa được phê duyệt là một lỗi cần loại bỏ.

## 27. Cross-module Business Workflow Verification

Kiểm tra các dependency giữa module.

Các workflow định hướng:

### Workflow A — Employee Onboarding

Master Data → Organization → Employees → WorkHistories → Contracts → Attendance Configuration.

### Workflow B — Employee Transfer

Employees → WorkHistories → Historical Organization → Roster Resolution → Attendance.

### Workflow C — Contract Amendment

Contracts → AppendixContracts → Historical Contract Terms.

### Workflow D — Monthly Attendance

Attendance Configuration → Attendance Business Inputs → AttendanceLogs → Workday Analysis → Workdays → CalculateAttendance → Attendances.

### Workflow E — Employee Resignation

Employee Status → Historical WorkHistory → Existing Contracts → Attendance Eligibility.

Chỉ áp dụng dependency thực tế đã xác minh.

Không tự tạo automatic side effects giữa modules.

Không tự thay đổi một module để ép workflow giả định hoạt động.

## 28. Checkpoint 16.8.G — User Experience Acceptance

Frontend đã hoàn thành Phase 16.3 và Phase 16.3.1.

Không thực hiện lại toàn bộ Frontend Regression.

Chỉ xác minh trải nghiệm sử dụng trong các workflow UAT.

Kiểm tra:

- Người dùng dễ tìm chức năng.
- Menu phù hợp quyền.
- Bộ lọc rõ ràng.
- Nút chức năng dễ nhận biết.
- Cột Thao tác nằm đúng vị trí.
- Validation dễ hiểu.
- Error messages rõ ràng.
- Loading state.
- Empty state.
- Modal Add/Edit.
- Full-page Forms.
- Date controls.
- Dropdowns.
- OrgStructureTree.
- Employee Lookup.
- SweetAlert2.
- PNotify.

Không redesign giao diện.

Không đổi Pcoded theme.

Không thay đổi layout đã ổn định.

Không chỉnh sửa CSS diện rộng.

Chỉ sửa lỗi trực tiếp ngăn cản workflow UAT và có bằng chứng.

Các đề xuất cải tiến giao diện không bắt buộc đưa vào technical backlog.

## 29. Negative Business Scenarios

Kiểm tra các tình huống nghiệp vụ không hợp lệ.

Ví dụ:

- Thiếu required fields.
- Employee ID không tồn tại.
- Organization ID không hợp lệ.
- Duplicate business key.
- Ngày hiệu lực không hợp lệ.
- Parent-child mismatch.
- Contract date range không hợp lệ.
- Xóa bản ghi đang được tham chiếu.
- Thiếu cấu hình chấm công.
- Không có dữ liệu máy công.
- Thiếu Workdays.
- Không có quyền tính công.
- Tính công lại bị chặn.
- Session hết hạn.
- API trả lỗi.
- Network failure.
- Double submit.

Xác minh:

- Thông báo lỗi rõ ràng.
- Không mất dữ liệu form.
- Không báo success sai.
- Không ghi dữ liệu ngoài phạm vi.
- Không gửi request ghi trùng.
- Không bypass authorization.
- Không bypass runtime safeguards.

Không thực hiện negative tests có side effects trên runtime.

## 30. Manual UAT Checklist

Tạo tài liệu hướng dẫn người dùng nghiệm thu thủ công.

Mỗi kịch bản phải có:

- UAT ID.
- Tên chức năng bằng tiếng Việt.
- Mục tiêu nghiệp vụ.
- Điều kiện trước khi thực hiện.
- Quyền cần thiết.
- Dữ liệu test đề xuất.
- Các bước thao tác cụ thể.
- Kết quả mong đợi.
- Kết quả thực tế để người dùng ghi nhận.
- PASS / FAIL / BLOCKED.
- Ghi chú.
- Finding ID nếu có.
- Người nghiệm thu.
- Ngày nghiệm thu.

Ưu tiên hướng dẫn thao tác rõ ràng, không yêu cầu người dùng đọc source code.

Phân nhóm:

- Quản trị hệ thống.
- Danh mục.
- Cơ cấu tổ chức.
- Hồ sơ nhân viên.
- Quá trình công tác.
- Hợp đồng.
- Phụ lục.
- Cấu hình chấm công.
- Lịch làm việc.
- Nghỉ phép.
- Tăng ca.
- Trực và ra trực.
- Phân tích ngày công.
- Bảng công.
- Phân quyền.
- Báo cáo nếu có.

Các thao tác thêm, sửa, xóa hoặc tính công phải ghi rõ chỉ thực hiện trên môi trường UAT an toàn.

Không hướng dẫn thử ghi dữ liệu trên database runtime hrm.

## 31. UAT Feedback Register

Tạo hoặc cập nhật UAT Feedback Register.

Mỗi feedback gồm:

- Feedback ID.
- Module.
- UAT Scenario ID.
- Description.
- User expectation.
- Actual behavior.
- Evidence.
- Feedback type.
- Priority.
- Business impact.
- Recommended action.
- Status.
- Approval requirement.

Phân loại:

- DEFECT.
- BUSINESS_RULE_MISMATCH.
- UI_USABILITY_ISSUE.
- DATA_ISSUE.
- SECURITY_ISSUE.
- PERFORMANCE_ISSUE.
- DOCUMENTATION_GAP.
- CHANGE_REQUEST.
- FUTURE_ENHANCEMENT.
- NEEDS_BUSINESS_CONFIRMATION.

Không coi mọi feedback là bug.

Phân biệt lỗi so với yêu cầu đã thống nhất và yêu cầu thay đổi nghiệp vụ mới.

Không triển khai CHANGE_REQUEST hoặc FUTURE_ENHANCEMENT khi chưa có phê duyệt.

Không tự tạo feedback giả từ người dùng.

## 32. UAT Bug Fix Policy

Được phép sửa tối thiểu HRM V2 khi đã xác minh lỗi:

- Chức năng không hoạt động đúng requirements.
- Binding dữ liệu sai.
- Validation sai.
- Lỗi workflow giữa các module.
- Lỗi authorization.
- Lỗi persistence.
- Lỗi thông báo.
- Lỗi migration.
- Lỗi UI ngăn cản thao tác nghiệp vụ.

Đối với mỗi lỗi:

1. Ghi finding.
2. Xác định root cause.
3. Xác định source reference.
4. Tạo regression test nếu khả thi.
5. Sửa tối thiểu.
6. Chạy lại targeted tests.
7. Chạy lại workflow bị ảnh hưởng.
8. Cập nhật UAT matrix.
9. Cập nhật technical backlog.

Không tự thay đổi requirements.

Không sửa các vấn đề ngoài phạm vi chỉ vì có thể cải thiện source.

Không phát triển module mới.

Nếu cần thay đổi nghiệp vụ, ghi NEEDS_BUSINESS_CONFIRMATION.

Nếu cần thay đổi schema hoặc kiến trúc, ghi NEEDS_APPROVAL.

## 33. UAT Severity Classification

P0 — Critical:

- Mất dữ liệu.
- Ghi dữ liệu ngoài phạm vi.
- Authentication hoặc authorization bypass nghiêm trọng.
- Sai kết quả công nghiêm trọng.
- Không thể vận hành hệ thống.

P1 — High:

- Workflow nghiệp vụ trọng yếu không thực hiện được.
- Sai historical context.
- Sai kết quả nghiệp vụ.
- Không thể lưu dữ liệu hợp lệ.
- Không thể thực hiện chức năng chính.

P2 — Medium:

- Lỗi usability có ảnh hưởng công việc.
- Validation hoặc notification chưa phù hợp.
- Lỗi có workaround an toàn.
- Thiếu kiểm thử nghiệp vụ.

P3 — Low:

- Documentation gaps.
- Minor UI issues.
- Optional improvements.

Mỗi severity phải có bằng chứng và đánh giá ảnh hưởng thực tế.

Không tự ép toàn bộ findings về trạng thái RESOLVED.

## 34. Business Decision and Approval Review

Tổng hợp toàn bộ các quyết định còn tồn tại từ Phase 0 đến Phase 16.8.

Đặc biệt:

- Manual adjustment protection.
- Recalculation policy.
- Record identity replacement.
- Shared database compatibility.
- V1/V2 concurrent writes.
- Data repair proposals.
- Database index proposals.
- Permission gaps.
- Data scope requirements.
- Security configuration proposals.
- Production deployment requirements.
- Payroll dependencies.

Mỗi decision ghi:

- Decision ID.
- Business topic.
- Current behavior.
- Evidence.
- Risks.
- Available options.
- Recommended action.
- Required owner.
- Approval status.

Không tự quyết định thay người dùng.

Không tự thực thi các proposal chưa được phê duyệt.

## 35. Payroll Readiness Review

Tổng hợp dữ liệu và các dependencies đã xác minh từ các Phase trước.

Kiểm tra:

- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- LeaveDays.
- Overtimes.
- Duty records.
- Workdays.
- Attendances.

Đối với từng nguồn dữ liệu:

- Business purpose.
- Actual table.
- Relevant fields.
- Effective dates.
- Historical context.
- Precision.
- Verification status.
- Known limitations.
- Pending business decisions.

Không tự định nghĩa công thức tính lương.

Không xây dựng Payroll Engine.

Không tạo Payroll tables.

Không tạo Payroll permissions.

Không tạo Payroll workflow.

Phase 17 chỉ được bắt đầu sau khi người dùng cung cấp và xác nhận nghiệp vụ tiền lương.

## 36. Checkpoint 16.8.H — Final Regression Testing

Sau khi hoàn thành các workflow UAT và sửa các lỗi được phép:

- Chạy targeted tests.
- Chạy workflow regression tests.
- Chạy browser tests phù hợp.
- Chạy Authentication và Authorization regression nếu liên quan.
- Chạy Attendance regression nếu liên quan.
- Chạy persistence regression trên môi trường an toàn nếu liên quan.
- Chạy toàn bộ PHPUnit suite đã xác minh an toàn.
- Kiểm tra PHP syntax.
- Kiểm tra JavaScript syntax nếu có thay đổi.
- Kiểm tra git diff --check.

Đối chiếu với baseline các Phase trước.

Báo cáo:

- Total tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.
- Workflow scenarios executed.
- Manual scenarios pending.

Không đánh dấu PASS cho test chưa thực hiện.

Không lấy số lượng PHPUnit tests làm bằng chứng thay thế cho manual user acceptance.

## 37. UAT Acceptance Criteria

Phân biệt các trạng thái:

### TECHNICAL_UAT_COMPLETE

Các kịch bản tự động và kiểm thử kỹ thuật trong phạm vi có thể thực hiện an toàn đã hoàn thành, các hạn chế đã được ghi nhận.

### READY_FOR_MANUAL_UAT

Đã có tài liệu, test scenarios, dữ liệu test đề xuất và hướng dẫn để người dùng thực hiện nghiệm thu.

### PENDING_USER_ACCEPTANCE

Chưa có xác nhận nghiệm thu nghiệp vụ từ người dùng hoặc người có trách nhiệm.

### USER_ACCEPTED

Chỉ được sử dụng khi có xác nhận thực tế của người dùng hoặc người có trách nhiệm đối với phạm vi nghiệm thu xác định.

### BLOCKED

Có blocker ngăn cản workflow hoặc nghiệm thu.

### READY_FOR_PHASE_16_9

Đã hoàn thành phạm vi Phase 16.8 có thể thực hiện an toàn, đủ bằng chứng và tài liệu để chuẩn bị Release Candidate.

Có thể tồn tại các manual acceptance items hoặc production blockers chưa hoàn thành.

Không coi READY_FOR_PHASE_16_9 là USER_ACCEPTED.

Không coi READY_FOR_PHASE_16_9 là production ready.

Không tự ký hoặc phê duyệt nghiệm thu thay người dùng.

## 38. Documentation Deliverables

Tạo hoặc cập nhật:

- docs/migration/phase-16-08-user-acceptance-testing-review.md.
- docs/testing/master-uat-plan.md.
- docs/testing/uat-business-workflow-matrix.md.
- docs/testing/uat-test-cases.md.
- docs/testing/uat-execution-report.md.
- docs/testing/uat-findings.md.
- docs/testing/uat-feedback-register.md.
- docs/testing/manual-uat-checklist.md.
- docs/testing/uat-acceptance-criteria.md.
- docs/testing/uat-sign-off-template.md.
- docs/business/uat-pending-business-decisions.md.
- docs/migration/phase-16-09-readiness-review.md.

Cập nhật:

- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/system-acceptance-criteria.md.
- docs/business/payroll-source-data.md nếu liên quan.

Sử dụng tài liệu tương đương nếu đã tồn tại.

Không tạo tài liệu trùng lặp.

Tài liệu manual UAT ưu tiên tiếng Việt và dễ hiểu đối với người sử dụng nghiệp vụ.

Không lưu dữ liệu nhân viên thật.

Không lưu screenshots chứa dữ liệu nhạy cảm.

Không lưu credentials.

UAT sign-off template phải để trống phần xác nhận chưa được người dùng thực hiện.

## 39. Execution Strategy

Thực hiện tuần tự:

### 16.8.A — UAT Planning and Environment

- Recover context.
- Review Phase 16.7.
- Verify environment.
- UAT scope.
- User personas.
- Master UAT Matrix.

### 16.8.B — System and Master Data UAT

- System administration.
- Authentication.
- Authorization.
- Master data.
- Organization.

### 16.8.C — Employee Lifecycle UAT

- Employee onboarding.
- Employees.
- WorkHistories.
- Employee records.
- Transfers.
- Resignation scenarios.

### 16.8.D — Contract Management UAT

- Contracts.
- AppendixContracts.
- Salary-related references.
- Historical contract terms.

### 16.8.E — Attendance Business UAT

- Attendance configuration.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.

### 16.8.F — End-to-End Attendance UAT

- AttendanceLogs.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- Recalculation protection.
- Cross-module workflows.

### 16.8.G — Usability and Manual UAT Preparation

- User experience.
- Negative scenarios.
- Manual UAT Checklist.
- Feedback Register.
- Business Decision Register.
- Payroll readiness.

### 16.8.H — Final UAT Review

- Findings.
- Minimal fixes.
- Final regression.
- Technical UAT status.
- Manual acceptance status.
- Sign-off template.
- Remaining blockers.
- Phase 16.9 readiness.

Cập nhật checkpoint ngay sau mỗi nhóm.

Không thực hiện lại checkpoint đã có bằng chứng hoàn thành.

Hạn chế sử dụng nhiều subagents song song.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 40. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại toàn bộ các Phase đã hoàn thành.
- Không phát triển module mới.
- Không redesign Frontend.
- Không thay đổi Pcoded theme.
- Không thay đổi SweetAlert2 ngoài lỗi đã xác minh.
- Không thay đổi giao diện đã ổn định ngoài lỗi ngăn cản UAT.
- Không refactor diện rộng.
- Không viết lại thuật toán tính công.
- Không thay đổi công thức nghiệp vụ.
- Không thay đổi precision hoặc rounding.
- Không thay đổi historical resolution rules.
- Không tự tạo workflow mới.
- Không tự tạo data scope mới.
- Không thay đổi permission semantics.
- Không thay đổi database schema.
- Không import lại database.
- Không tự tạo database test.
- Không chạy SQL patches.
- Không tự tạo index.
- Không tự cấp quyền runtime.
- Không tự tạo tài khoản runtime.
- Không ghi dữ liệu test vào database hrm.
- Không sửa dữ liệu nhân viên thật.
- Không sửa WorkHistories thật.
- Không sửa hợp đồng thật để test.
- Không sửa AttendanceLogs thật.
- Không sửa Workdays thật.
- Không sửa Attendances thật.
- Không mở khóa ghi đè bảng công.
- Không bypass runtime write guards.
- Không chạy tính công thật trên hrm.
- Không chạy Workday Analysis có ghi dữ liệu trên hrm.
- Không chạy SQL Server synchronization thật.
- Không chạy Scheduler.
- Không chạy production load tests.
- Không tự triển khai production.
- Không triển khai Payroll.
- Không nâng cấp dependencies.
- Không tự commit hoặc push.
- Không tự ký nghiệm thu.
- Không tự tuyên bố người dùng đã chấp nhận hệ thống.

Chỉ thực hiện UAT preparation, technical workflow verification và sửa các lỗi đã được chứng minh trong phạm vi cho phép.

## 41. Final Report

Báo cáo cuối Phase 16.8 theo các nhóm:

### A. UAT Scope and Environment

- Module scope.
- Business workflow scope.
- Test environment.
- Database isolation.
- User personas.
- Synthetic fixtures.
- Verification limitations.

### B. Business Workflow Verification

- System administration.
- Master data.
- Organization.
- Employee onboarding.
- Employee lifecycle.
- WorkHistories.
- Employee records.
- Contracts.
- AppendixContracts.
- Attendance configuration.
- Leave Management.
- Overtime Management.
- Duty Management.
- Attendance Processing.
- Attendance Calculation.

### C. UAT Execution Results

- Tổng số scenarios.
- Số scenarios đã thực hiện.
- PASS.
- FAIL.
- PARTIALLY_VERIFIED.
- BLOCKED.
- NOT_TESTED.
- PENDING_USER_ACCEPTANCE.
- Verification methods.
- Evidence.

Phân biệt các test kỹ thuật, mocked browser tests, isolated integration tests và manual user acceptance.

### D. Findings and Fixes

- P0.
- P1.
- P2.
- P3.
- Defects đã sửa.
- Defects chưa sửa.
- Root causes.
- Evidence.
- Change requests.
- Future enhancements.
- Regression results.

### E. User Experience

- Navigation.
- Forms.
- Grids.
- Search.
- Validation.
- Notifications.
- SweetAlert2.
- Permission-based actions.
- Remaining usability issues.

### F. Attendance Safety

- Workday Analysis readiness.
- CalculateAttendance readiness.
- Manual adjustment protection.
- Recalculation safeguards.
- Runtime write guards.
- Shared database risks.
- Remaining production write blockers.

### G. Manual UAT Deliverables

- Master UAT Plan.
- Manual UAT Checklist.
- Business Workflow Matrix.
- Feedback Register.
- Business Decision Register.
- UAT Sign-off Template.
- Hướng dẫn người dùng nghiệm thu.

### H. Payroll Readiness

- Các nguồn dữ liệu đã xác minh.
- Các nguồn dữ liệu chưa xác minh.
- Remaining dependencies.
- Pending business decisions.
- Phase 17 status.

### I. Final Regression

- PHPUnit results.
- Assertions.
- Browser test results.
- Workflow test results.
- Tests chưa thực hiện.
- Security regression.
- Business parity regression.

### J. Final Readiness

- Danh sách file tạo mới.
- Danh sách file chỉnh sửa.
- Documentation updates.
- Remaining blockers.
- Technical backlog.
- Technical UAT status.
- Manual UAT status.
- User acceptance status.
- Production readiness.
- Điều kiện bắt đầu Phase 16.9.

Chỉ đánh dấu READY_FOR_PHASE_16_9 khi phạm vi technical UAT có thể thực hiện an toàn đã hoàn thành và các tài liệu nghiệm thu đã được chuẩn bị.

Nếu người dùng chưa trực tiếp nghiệm thu, trạng thái phải ghi PENDING_USER_ACCEPTANCE hoặc READY_FOR_MANUAL_UAT phù hợp.

Không tự đánh dấu USER_ACCEPTED.

Không tự tuyên bố production ready.

Dừng lại sau Phase 16.8.

Không tự chuyển sang Phase 16.9, Phase 16.10 hoặc Phase 17.

# Phase 16.9 — Release Candidate & System Readiness Review

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11.

Các checkpoint đã thực hiện:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.
- Phase 16.4 — Database Integrity Audit.
- Phase 16.5 — Permission & Security Audit.
- Phase 16.6 — Attendance Business Acceptance.
- Phase 16.7 — Performance Audit & Optimization.
- Phase 16.8 — User Acceptance Testing.

Tiếp tục Phase 16.9 — Release Candidate.

Xác minh trạng thái hoàn thành thực tế của Phase 16.8 trước khi bắt đầu.

Mục tiêu Phase 16.9 là tổng hợp toàn bộ kết quả phát triển, kiểm thử, đánh giá Release Readiness và chuẩn bị phiên bản ứng viên phát hành của HRM V2.

Không thực hiện lại toàn bộ các Phase trước.

Không phát triển module mới.

Không redesign Frontend.

Không refactor diện rộng.

Không triển khai Production.

Phase 16.10 — Project Knowledge Base & AI Handover sẽ thực hiện sau Phase 16.9.

Phase 17 — Payroll Management vẫn ở trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Không triển khai Payroll.

## 2. Objectives

- Tổng hợp trạng thái toàn bộ HRM V2.
- Xác minh Feature Completeness.
- Tổng hợp Implementation Status.
- Tổng hợp Verification Status.
- Tổng hợp UAT Status.
- Kiểm tra Release Blockers.
- Kiểm tra Technical Backlog.
- Kiểm tra tính nhất quán của source code.
- Kiểm tra dependencies.
- Thực hiện Final Regression Testing.
- Xác minh Database Compatibility.
- Xác minh Security Readiness.
- Xác minh Attendance Safety.
- Xác minh Performance Readiness.
- Chuẩn bị Deployment Checklist.
- Chuẩn bị Backup và Rollback Plan.
- Chuẩn bị Release Notes.
- Đề xuất Version Management.
- Xác định Production Readiness thực tế.
- Chuẩn bị Phase 16.10.

Nguyên tắc:

- Stability First.
- Business Parity First.
- Data Integrity First.
- Security First.
- Evidence-based Release.
- Minimal Fixes.
- No Production Deployment.
- No Production Data Mutation.
- No Automatic Approval.

## 3. Source and Database

Source đích:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Database test độc lập dự kiến:

hrm_v2_test

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn và datasource thực tế.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Chỉ chỉnh sửa HRM V2 trong phạm vi được phép.

## 4. Mandatory References

Đọc các tài liệu hiện có:

- AGENTS.md.
- README.md.
- Skill cakephp-crud nếu liên quan.
- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/migration/migration-plan.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/permission-mapping.md.
- docs/migration/technical-backlog.md.
- docs/migration/phase-16-01-system-inventory-review.md.
- docs/migration/phase-16-02-backend-regression-review.md.
- docs/migration/phase-16-03-frontend-ui-regression-review.md.
- docs/migration/phase-16-03-01-sweetalert2-dialog-standardization.md.
- docs/migration/phase-16-04-database-integrity-review.md.
- docs/migration/phase-16-05-permission-security-review.md.
- docs/migration/phase-16-06-attendance-business-acceptance-review.md.
- docs/migration/phase-16-07-performance-audit-review.md.
- docs/migration/phase-16-08-user-acceptance-testing-review.md.
- docs/migration/phase-16-09-readiness-review.md.
- docs/testing/master-regression-test-plan.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/system-acceptance-criteria.md.
- docs/testing/backend-regression-report.md.
- docs/testing/frontend-regression-report.md.
- docs/testing/database-integrity-audit-report.md.
- docs/testing/security-audit-report.md.
- docs/testing/attendance-business-acceptance-report.md.
- docs/testing/attendance-end-to-end-parity-report.md.
- docs/testing/performance-benchmark-report.md.
- docs/testing/uat-execution-report.md.
- docs/testing/uat-findings.md.
- docs/testing/manual-uat-checklist.md.
- docs/testing/uat-sign-off-template.md.
- docs/business/attendance-recalculation-safety.md.
- docs/business/attendance-concurrency.md.
- docs/business/shared-database-compatibility.md.
- docs/business/payroll-source-data.md.
- docs/business/uat-pending-business-decisions.md.

Xác minh tên và đường dẫn thực tế.

Sử dụng tài liệu tương đương nếu đã tồn tại.

Không tạo tài liệu trùng lặp.

Tái sử dụng bằng chứng và kết quả kiểm thử hiện có.

Không phân tích lại toàn bộ source nếu không cần thiết.

## 5. Checkpoint 16.9.A — Release Context Recovery

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Current branch.
- Current HEAD commit.
- Existing Git Tags.
- Các file chưa được Git tracking.
- Các thay đổi chưa commit.
- Phase 16.8 completion status.
- Phase 16.9 readiness.
- Existing Release Blockers.
- Technical Backlog.
- Pending approvals.
- Pending business decisions.

Không tự thay đổi branch.

Không tự commit.

Không tự push.

Không tự tạo Git Tag.

Không ghi đè thay đổi hiện tại của người dùng.

Nếu working tree chưa sạch, ghi rõ trạng thái.

Không tuyên bố HEAD hiện tại đại diện cho toàn bộ source đã kiểm thử nếu còn thay đổi chưa commit.

## 6. Release Scope Definition

Xác định chính xác phạm vi Release Candidate hiện tại.

Phạm vi dự kiến:

### System Core

- Authentication.
- Authorization.
- Users.
- Roles.
- Permissions.
- Common APIs.
- Shared Components.

### Human Resource Management

- Master Data.
- Organization Management.
- Employees.
- WorkHistories.
- Employee Records.
- Qualifications.
- Certificates.
- Rewards.
- Disciplines.
- Các nghiệp vụ đã triển khai thực tế.

### Contract Management

- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- Các chức năng liên quan.

### Time and Attendance Management

- Attendance Configuration.
- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveDays.
- Overtimes.
- Duty Management.
- Post-duty Management.
- AttendanceLogs.
- Attendance Synchronization.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.
- Các chức năng và báo cáo thực tế.

Xác minh tất cả module từ source và module inventory.

Không mặc định mọi module trên đã được triển khai đầy đủ.

### Out of Scope

- Payroll Management.
- Các phân hệ tương lai chưa được xác định.
- Production Deployment.
- Các change requests chưa được phê duyệt.
- Database remediation chưa được phê duyệt.

## 7. Release Feature Matrix

Tạo hoặc cập nhật Release Feature Matrix.

Đối với từng module ghi:

- Module.
- Business purpose.
- Controller.
- Main routes.
- Database tables.
- Dependencies.
- Implementation status.
- Backend verification status.
- Frontend verification status.
- Database verification status.
- Security verification status.
- Business verification status.
- Performance verification status.
- UAT status.
- Known limitations.
- Release eligibility.
- Related findings.
- Evidence.

Phân biệt Implementation Status:

- IMPLEMENTED.
- PARTIALLY_IMPLEMENTED.
- NOT_IMPLEMENTED.
- DEFERRED.
- NOT_APPLICABLE.

Verification Status:

- VERIFIED.
- PARTIALLY_VERIFIED.
- FAILED.
- NOT_TESTED.
- BLOCKED.

Release Status:

- ELIGIBLE.
- CONDITIONALLY_ELIGIBLE.
- BLOCKED.
- EXCLUDED_FROM_RELEASE.

Không coi IMPLEMENTED đồng nghĩa VERIFIED.

Không coi PHPUnit PASS đồng nghĩa USER_ACCEPTED.

Không coi module bị giới hạn bởi safety guard là module đã được phê duyệt vận hành đầy đủ.

## 8. Checkpoint 16.9.B — Phase Completion Consolidation

Tổng hợp toàn bộ Phase đã thực hiện.

Đối với mỗi Phase hoặc checkpoint ghi:

- Phase ID.
- Objective.
- Implementation status.
- Verification status.
- Deliverables.
- Source references.
- Test evidence.
- Known limitations.
- Remaining findings.
- Approval requirements.
- Release impact.

Đặc biệt review các Phase:

- Phase 6 — Employee Management.
- Phase 8 — Contract Management.
- Phase 11 — Roster Management.
- Phase 12 — Leave & Overtime.
- Phase 13 — Duty Management.
- Phase 14 — Workday Analysis.
- Phase 15 — Attendance Calculation.
- Phase 15.11 — Deep Algorithm Review.
- Phase 16.1 đến Phase 16.8.

Không tự đánh dấu các Phase trước đã nghiệm thu Production.

Không đóng các findings chỉ vì Phase đã kết thúc.

## 9. Backend Release Readiness

Sử dụng Phase 16.2 và các regression reports liên quan.

Xác minh:

- Controller structure.
- Table mappings.
- Entity mappings.
- Service architecture.
- Policies.
- Commands.
- Common APIs.
- JSON Response Contract.
- Validation.
- Error handling.
- Audit fields.
- Transactions.
- Soft-delete semantics.
- Historical data handling.

Kiểm tra các lỗi Backend còn tồn tại.

Không thực hiện lại Backend Regression diện rộng.

Chỉ chạy targeted verification đối với findings quan trọng hoặc source đã thay đổi sau Phase 16.2.

## 10. Frontend Release Readiness

Sử dụng Phase 16.3 và Phase 16.3.1.

Xác minh:

- Pcoded UI theme.
- Common JavaScript.
- Common CSS.
- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- OrgStructureTree.
- Employee Lookup.
- Modal lifecycle.
- Full-page Forms.
- Date/DateTime/Time controls.
- SweetAlert2.
- PNotify.

Kiểm tra các findings Frontend còn tồn tại.

Đảm bảo các thay đổi Backend hoặc Security ở Phase sau không làm hỏng contract Frontend.

Giữ nguyên giao diện đã ổn định.

Không redesign.

Không thay đổi SweetAlert2.

Không refactor Common JavaScript ngoài lỗi Release Blocker đã chứng minh.

## 11. Database Release Readiness

Sử dụng kết quả Phase 16.4.

Xác minh:

- Schema compatibility.
- Table mappings.
- Entity mappings.
- Logical relationships.
- NULL semantics.
- Default values.
- Audit fields.
- Soft delete.
- Historical data.
- Duplicate findings.
- Orphan findings.
- Decimal precision.
- Date/time compatibility.
- Shared database compatibility.

Tổng hợp các SQL audit scripts.

Tổng hợp các database remediation proposals.

Tổng hợp các index proposals từ Phase 16.7.

Đối với mỗi proposal ghi:

- Proposal ID.
- Purpose.
- Current status.
- Evidence.
- Required approval.
- Release impact.
- Deployment dependency.
- Rollback requirement.

Không thực thi SQL patch.

Không thay đổi schema.

Không tự sửa dữ liệu duplicate hoặc orphan.

Không tự tạo index.

Không thêm foreign key hoặc unique constraint.

## 12. Security Release Readiness

Sử dụng kết quả Phase 16.5.

Xác minh:

- Authentication.
- Authorization.
- PermissionService.
- RolePermissions.
- UserPermissions.
- BasePolicy.
- CrudTablePolicy.
- Controller authorization.
- Direct API protection.
- Data scope nếu có.
- Session protection.
- CSRF.
- XSS.
- SQL Injection protection.
- Mass Assignment.
- File handling.
- Sensitive data protection.
- Secret management.
- Debug configuration.
- Dependency findings.

Review các security findings chưa xử lý.

Đặc biệt phân biệt:

- Source security issues.
- Deployment configuration issues.
- Dependency remediation proposals.
- Business permission decisions.
- Data scope decisions.

Không tự cấp quyền.

Không thay đổi hệ thống phân quyền.

Không thực hiện production security attacks.

Không tuyên bố hệ thống an toàn tuyệt đối.

## 13. Attendance Release Readiness

Đây là hạng mục trọng yếu.

Sử dụng kết quả Phase 14, Phase 15, Phase 15.11 và Phase 16.6.

Xác minh trạng thái thực tế của:

- Employee historical context.
- WorkHistory resolution.
- Attendance Grade resolution.
- Roster resolution.
- Shift resolution.
- AttendanceLogs.
- Workday Analysis.
- Workdays.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- CalculateAttendance.
- Attendances.

Tổng hợp:

- Algorithm parity status.
- Workday parity status.
- Actual V1/V2 parity status.
- Business scenario coverage.
- Persistence verification status.
- Concurrency verification status.
- Runtime write protection status.
- Manual business acceptance status.

Không thực hiện lại Deep Algorithm Review.

Không viết lại thuật toán.

Không tự nới lỏng precision tolerance.

Không dùng tổng công tháng thay thế field-level parity.

Không tuyên bố FULL_BUSINESS_ACCEPTANCE nếu chưa có bằng chứng phù hợp.

## 14. Attendance Recalculation and Data Protection Gate

Review toàn bộ findings liên quan:

- Existing attendance records.
- Recalculation.
- Manual adjustments.
- Record identity replacement.
- Related record integrity.
- Overwrite protection.
- Runtime write guards.
- Transaction.
- Rollback.
- Idempotency.
- Scope isolation.
- Concurrent writes.

Nếu vấn đề nhận diện dữ liệu đã điều chỉnh thủ công vẫn chưa được giải quyết:

- Giữ nguyên cơ chế chặn ghi đè mặc định.
- Không suy đoán manual adjustments từ audit fields.
- Không tự tạo bảng adjustment history.
- Không tự thêm flag.
- Không tự mở khóa ghi đè.
- Không tự đánh dấu production write approved.

Phân biệt:

- Attendance viewing readiness.
- Attendance calculation test readiness.
- Attendance first-time production write readiness.
- Attendance recalculation production write readiness.

Mỗi trạng thái phải được đánh giá độc lập.

Không coi tính năng xem bảng công hoạt động tốt là bằng chứng cho phép tính lại bảng công trên runtime.

## 15. Performance Release Readiness

Sử dụng Phase 16.7.

Tổng hợp:

- Performance baseline.
- Before/after benchmarks.
- SQL query count.
- Execution time.
- Peak memory.
- Response size.
- Transaction duration.
- Concurrency results.
- Lock contention.
- Benchmark coverage.

Đối với mỗi optimization:

- Evidence.
- Business parity status.
- Security regression status.
- Data integrity regression status.
- Known trade-offs.

Không thực hiện thêm optimization nếu source hiện tại đã đáp ứng phạm vi kiểm thử.

Không tự tăng memory_limit hoặc max_execution_time.

Không tự tạo index.

Không triển khai Redis hoặc Queue infrastructure mới.

Không tuyên bố production performance verified nếu benchmark chỉ sử dụng synthetic datasets hoặc môi trường khác Production.

## 16. User Acceptance Readiness

Sử dụng kết quả Phase 16.8.

Xác minh:

- Technical UAT status.
- UAT scenarios.
- Workflow verification.
- Manual UAT Checklist.
- UAT Findings.
- UAT Feedback Register.
- UAT Sign-off.
- Pending business decisions.

Phân biệt:

- TECHNICAL_UAT_COMPLETE.
- READY_FOR_MANUAL_UAT.
- PENDING_USER_ACCEPTANCE.
- USER_ACCEPTED.
- BLOCKED.

Chỉ sử dụng USER_ACCEPTED khi có xác nhận thực tế của người dùng hoặc người có trách nhiệm.

Không tự ký nghiệm thu.

Không tự đánh dấu toàn bộ UAT scenarios đã PASS.

Các manual UAT items chưa thực hiện phải được đưa vào Release Gate Matrix.

## 17. Checkpoint 16.9.C — Release Blocker Consolidation

Tổng hợp toàn bộ findings từ Phase 0 đến Phase 16.8.

Không tạo backlog mới trùng lặp.

Đối với mỗi finding ghi:

- Finding ID.
- Source phase.
- Module.
- Description.
- Root cause.
- Evidence.
- Severity.
- Current status.
- Business impact.
- Security impact.
- Data integrity impact.
- Performance impact.
- Payroll impact.
- Release impact.
- Proposed action.
- Approval requirement.
- Related test cases.

Severity:

P0 — Critical.

P1 — High.

P2 — Medium.

P3 — Low.

Phân loại Release Impact:

- BLOCKS_RELEASE.
- BLOCKS_PRODUCTION_WRITE.
- BLOCKS_SPECIFIC_MODULE.
- BLOCKS_MANUAL_ACCEPTANCE.
- NON_BLOCKING_WITH_APPROVAL.
- NON_BLOCKING.
- DEFERRED.
- NEEDS_BUSINESS_CONFIRMATION.

Không đánh dấu NON_BLOCKING chỉ để hoàn thành Release Candidate.

Không tự chấp nhận rủi ro thay người dùng.

## 18. Release Blocker Resolution Policy

Phase 16.9 không phải một Phase phát triển chức năng mới.

Chỉ sửa tối thiểu các lỗi đã được chứng minh và có ảnh hưởng trực tiếp đến Release Candidate.

Ưu tiên:

- P0/P1 defects có thể xử lý an toàn.
- Configuration bugs trong source.
- Integration bugs.
- Missing assets.
- Broken routes.
- Regression bugs.
- Security defects đã xác minh.
- Release packaging issues.

Không thực hiện:

- Feature expansion.
- UI redesign.
- New workflow.
- New calculation engine.
- New permission architecture.
- Database redesign.
- Refactor diện rộng.

Đối với mỗi fix:

1. Ghi finding.
2. Xác định root cause.
3. Tạo regression test nếu khả thi.
4. Sửa tối thiểu.
5. Chạy lại targeted tests.
6. Chạy regression các consumer.
7. Cập nhật Release Gate Matrix.
8. Cập nhật technical backlog.

Nếu blocker cần thay đổi nghiệp vụ, schema hoặc deployment architecture, ghi NEEDS_APPROVAL hoặc NEEDS_BUSINESS_CONFIRMATION.

Không tự triển khai giải pháp chưa được phê duyệt.

## 19. Checkpoint 16.9.D — Final Source Code Review

Kiểm tra source HRM V2 hiện tại.

Review:

- src/.
- templates/.
- webroot/js/.
- webroot/css/.
- config/.
- tests/.
- bin/.
- docs/.
- composer.json.
- composer.lock.
- .gitignore.
- AGENTS.md.
- README.md.

Kiểm tra:

- PHP syntax errors.
- JavaScript syntax errors.
- Broken references.
- Missing classes.
- Invalid namespace.
- Invalid imports.
- Missing assets.
- Broken route references.
- Autoload issues.
- Invalid configuration references.
- Temporary debug code.
- Accidental test files.
- Duplicate implementation do migration nếu có bằng chứng.

Không xóa code chỉ vì không tìm thấy direct consumer.

Không xóa legacy compatibility components chưa được xác minh.

Không tự dọn dẹp hàng loạt file untracked.

Không đổi coding style diện rộng.

Không làm mất các tài liệu Phase trước.

## 20. Production Artifact and Repository Hygiene

Kiểm tra các file hoặc thư mục có nguy cơ không phù hợp khi triển khai:

- .env.
- app_local configuration.
- Database dumps.
- Backup files.
- Temporary files.
- Logs.
- Debug output.
- Test artifacts.
- Screenshots.
- Employee attachments.
- Credentials.
- API tokens.
- SSH keys.
- Prompt Archive.

Không hiển thị giá trị secret.

Không đưa dữ liệu nhân viên thật vào báo cáo.

Kiểm tra .gitignore hiện có.

Phân biệt:

- Files cần Git tracking.
- Files chỉ dùng local.
- Files cần tạo khi deployment.
- Files không được public.
- Files cần lưu trữ nội bộ.

Không xóa hoặc di chuyển file của người dùng khi chưa được phê duyệt.

Không rewrite Git history.

Không tự xoay vòng credentials.

## 21. Dependency and Platform Compatibility

Kiểm tra:

- PHP version requirement.
- CakePHP version thực tế.
- composer.json.
- composer.lock.
- Composer platform requirements.
- Required PHP extensions.
- Authentication plugin.
- Authorization plugin.
- MySQL/MariaDB compatibility.
- SQL Server connectivity requirements.
- Frontend library versions.
- Existing dependency security findings.

Có thể sử dụng các lệnh kiểm tra an toàn phù hợp với môi trường hiện tại.

Ví dụ:

- composer validate.
- composer check-platform-reqs.
- PHP version checks.
- PHP extension checks.

Không chạy composer update.

Không nâng cấp CakePHP.

Không tự nâng PHP version.

Không thay đổi frontend dependencies.

Không tự cài đặt extension hoặc package ở cấp hệ điều hành.

Không chạy dependency installation scripts nếu chưa xác minh side effects.

Nếu thiếu dependency hoặc PHP extension, ghi rõ deployment prerequisite.

## 22. Configuration Readiness

Review cấu hình hiện hành.

Kiểm tra:

- Application environment.
- Database configuration.
- SQL Server datasource configuration.
- Environment variables.
- Security salt.
- Debug configuration.
- Session configuration.
- Cookie configuration.
- Timezone.
- Locale.
- Logging.
- Cache.
- Application URL.
- Asset paths.
- CLI configuration.

Phân biệt:

- Development configuration.
- Test configuration.
- Production configuration.

Không tự chỉnh sửa file .env của người dùng.

Không tự thay đổi database host.

Không tự đổi database name.

Không tự đổi credentials.

Không tự thay đổi production configuration.

Nếu cần configuration template, chỉ sử dụng placeholders và giá trị không nhạy cảm.

## 23. Checkpoint 16.9.E — Final Regression Test Safety

Trước khi chạy final tests, xác minh:

- PHPUnit configuration.
- Test bootstrap.
- Default datasource.
- Test datasource.
- SQL Server datasource.
- External integrations.
- Fixtures.
- Runtime safeguards.

Không cho phép tests fallback sang database hrm.

Không tự tạo hoặc import database test.

Không tự tạo test users trên runtime.

Không ghi dữ liệu test vào runtime.

Không chạy SQL Server synchronization thật.

Không chạy Scheduler.

Không thực hiện Workday Analysis hoặc CalculateAttendance có side effects trên runtime.

Nếu không có môi trường test độc lập an toàn:

- Chỉ chạy offline tests đã xác minh.
- Sử dụng mocks hoặc synthetic fixtures phù hợp.
- Ghi BLOCKED hoặc NOT_TESTED cho integration tests không thể chạy.

Không đánh dấu PASS cho tests chưa thực hiện.

## 24. Final Backend Regression

Chạy toàn bộ PHPUnit suite đã xác minh an toàn.

Ưu tiên:

- System Core.
- Authentication.
- Authorization.
- PermissionService.
- Master Data.
- Organization.
- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- Attendance Configuration.
- LeaveDays.
- Overtimes.
- Duty Management.
- Workday Analysis.
- CalculateAttendance.
- Persistence.
- Runtime guards.

Báo cáo:

- Total tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Incomplete.
- Warnings.
- Blocked.
- Execution time.
- Peak memory nếu đo được.

So sánh với kết quả gần nhất.

Không sửa expected results chỉ để test PASS.

Nếu test failure là blocker thực tế, phân tích nguyên nhân và áp dụng Release Blocker Resolution Policy.

## 25. Final Frontend Smoke Tests

Sử dụng browser test infrastructure đã có.

Không xây dựng browser test framework mới.

Kiểm tra đại diện các nhóm:

- Login.
- Main layout.
- Menu.
- Standard CRUD.
- Business CRUD.
- Employees Full-page Form.
- Contracts Full-page Form.
- OrgStructureTree.
- Employee Lookup.
- SweetAlert2.
- PNotify.
- Workday Analysis.
- Attendances.

Kiểm tra:

- Page load.
- Missing assets.
- JavaScript console errors.
- API contract.
- Permission visibility.
- Form binding.
- Modal behavior.
- Loading.
- Confirmation.
- Error handling.

Chỉ thực hiện các thao tác ghi bằng mocks hoặc môi trường test độc lập đã xác minh.

Không chạy lại toàn bộ Phase 16.3 nếu không cần thiết.

Không redesign UI.

Ghi rõ phương pháp và phạm vi smoke tests thực tế.

## 26. Final Attendance Regression

Tái sử dụng các tests từ Phase 14, Phase 15, Phase 15.11 và Phase 16.6.

Kiểm tra:

- Historical context.
- Roster and Shift resolution.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Leave.
- Overtime.
- Duty.
- Post-duty.
- Precision.
- Rounding.
- Persistence.
- Recalculation.
- Runtime write guards.

Nếu đã có actual V1/V2 parity evidence, tổng hợp và kiểm tra evidence có còn phù hợp với source hiện tại hay không.

Nếu có source changes ảnh hưởng Attendance sau lần đối soát gần nhất, chạy lại các parity cases liên quan nếu môi trường an toàn.

Không tự thực thi V1 trên runtime.

Không tự mở khóa ghi đè bảng công.

Không tuyên bố actual parity nếu chưa có execution evidence độc lập phù hợp.

## 27. Final Security and Integrity Regression

Tái sử dụng các test cases đã có.

Kiểm tra targeted regression đối với:

- Authentication.
- Authorization.
- Permission overrides.
- Direct API access.
- CSRF.
- XSS.
- Mass Assignment.
- Sensitive data responses.
- Soft-delete semantics.
- Historical data.
- Transaction safety.
- Runtime data protection.

Không thực hiện active security scanning trên Production.

Không chạy database write tests trên hrm.

Không tự sửa dữ liệu runtime.

## 28. Regression Evidence Consolidation

Tổng hợp toàn bộ final test evidence.

Mỗi test group ghi:

- Test group.
- Source phase.
- Test method.
- Environment.
- Dataset.
- Execution date.
- Source revision hoặc working tree state.
- Tests executed.
- Tests passed.
- Tests failed.
- Skipped.
- Blocked.
- Not tested.
- Evidence reference.

Phân biệt:

- STATIC_REVIEW.
- UNIT_TEST.
- MOCKED_BROWSER_TEST.
- ISOLATED_INTEGRATION_TEST.
- ACTUAL_V1_V2_PARITY.
- PERFORMANCE_BENCHMARK.
- MANUAL_USER_ACCEPTANCE.

Không cộng nhiều loại evidence thành một tỷ lệ nghiệm thu chung không có ý nghĩa.

Không sử dụng test report cũ để xác nhận source đã thay đổi nếu chưa đánh giá ảnh hưởng.

## 29. Checkpoint 16.9.F — Deployment Readiness Planning

Chỉ lập kế hoạch triển khai.

Không thực hiện triển khai thật.

Xác minh các điều kiện:

### Application

- Source revision.
- Release version.
- PHP requirements.
- CakePHP requirements.
- Composer dependencies.
- Required extensions.
- Application configuration.
- Local frontend assets.

### Web Server

- Document root.
- webroot configuration.
- URL rewriting.
- File permissions.
- HTTPS.
- Session cookies.
- Internal file protection.

### Database

- Existing database hrm.
- Schema compatibility.
- Database connectivity.
- Read/write privileges hiện hành.
- Backup requirements.
- Pending SQL proposals.
- Runtime write restrictions.

### External Integrations

- SQL Server attendance source.
- Synchronization command.
- Scheduler.
- Connection configuration.
- Credentials handling.

### Operations

- Error logs.
- Application health checks.
- Monitoring.
- Support procedure.
- Rollback conditions.

Xác định deployment target thực tế nếu tài liệu đã có.

Nếu chưa có quyết định về Windows Server, Linux hoặc production topology, ghi NEEDS_ENVIRONMENT_CONFIRMATION.

Không tự chọn production infrastructure.

Không tự thay đổi server.

## 30. Shared Database Deployment Safety

HRM V1 và HRM V2 sử dụng chung database hrm theo kiến trúc đã thống nhất.

Review:

- Cross-version compatibility.
- Existing database structures.
- Concurrent read operations.
- Concurrent write operations.
- Shared business records.
- Scheduler ownership.
- Workdays ownership.
- Attendance calculation ownership.
- Manual adjustment protection.
- Existing production safeguards.

Xác định rõ:

- Tác vụ nào V1 đang chịu trách nhiệm.
- Tác vụ nào V2 đã được phép thực hiện.
- Tác vụ nào V2 chưa được phép thực hiện.
- Tác vụ nào không được chạy đồng thời.

Không tự quyết định chuyển quyền xử lý từ V1 sang V2.

Không tự dừng Scheduler V1.

Không tự kích hoạt Scheduler V2.

Không chạy đồng thời tiến trình ghi bảng công của V1 và V2 để kiểm thử trên runtime.

Nếu chưa xác minh được production ownership, ghi Release Blocker phù hợp.

## 31. Backup and Rollback Plan

Chuẩn bị tài liệu Backup và Rollback.

### Application Backup

- Source revision hiện tại.
- Release artifact hoặc deployment files.
- Configuration backup.
- Required local assets.
- Deployment path.
- Existing application version.

### Database Backup

- Backup scope.
- Backup consistency.
- Backup verification.
- Restore verification requirements.
- Backup retention.
- Sensitive data protection.

Chỉ lập kế hoạch.

Không tự tạo database dump chứa dữ liệu thật.

Không tự chạy backup hoặc restore trên runtime.

### Rollback Strategy

Xác định cách xử lý khi:

- Application không khởi động.
- Database connection thất bại.
- Authentication thất bại.
- API errors tăng bất thường.
- Chức năng nghiệp vụ trọng yếu không hoạt động.
- Phát hiện data integrity issue.
- Phát hiện attendance calculation mismatch.
- Phát hiện security issue.
- Phát hiện xung đột V1/V2.

Phân biệt:

- Application rollback.
- Configuration rollback.
- Integration rollback.
- Database remediation.

Không mặc định restore toàn bộ database là phương án rollback mặc định.

Vì database dùng chung với HRM V1, restore có thể làm mất các giao dịch hợp lệ phát sinh sau thời điểm backup.

Nếu có dữ liệu đã được ghi bởi V2, phải đánh giá dữ liệu phát sinh, nguồn gốc và phương án reconciliation trước khi đề xuất rollback dữ liệu.

Không tự thực thi rollback.

## 32. Production Smoke Test Plan

Chuẩn bị checklist kiểm tra sau triển khai trong tương lai.

Các nhóm kiểm tra:

- Application startup.
- Login.
- Logout.
- Menu loading.
- Permission visibility.
- Master data listing.
- Employee listing.
- Employee detail.
- Contract listing.
- Attendance configuration listing.
- Workday data viewing.
- Attendance viewing.
- Error logs.
- Asset loading.

Ưu tiên read-only smoke tests.

Không đưa các thao tác ghi dữ liệu thật vào smoke tests mặc định.

Các thao tác:

- Create.
- Edit.
- Delete.
- Workday Analysis có persistence.
- CalculateAttendance.
- Recalculation.
- Synchronization.

Phải có kế hoạch kiểm thử riêng, môi trường phù hợp và phê duyệt cụ thể.

Không thực hiện Production Smoke Tests trong Phase 16.9.

## 33. Operational Readiness

Review các tài liệu setup hiện có.

Kiểm tra có đủ hướng dẫn:

- Application setup.
- Environment configuration.
- Database connection.
- Required dependencies.
- Starting application.
- Running tests.
- Running CLI commands.
- Attendance synchronization.
- Attendance calculation.
- Troubleshooting.
- Error logs.
- Backup.
- Rollback.

Không viết lại toàn bộ Project Knowledge Base.

Các tài liệu kiến trúc và AI Handover toàn diện sẽ thực hiện tại Phase 16.10.

Phase 16.9 chỉ chuẩn bị tài liệu cần thiết cho Release Readiness.

## 34. Version Management Review

Kiểm tra repository hiện tại:

- Existing version convention.
- Existing Git Tags.
- Existing release documents.
- CHANGELOG nếu có.
- README version references.
- Current branch strategy.

Nếu chưa có quy ước version, có thể đề xuất:

v1.0.0-rc.1

Đây chỉ là version đề xuất cho Release Candidate đầu tiên của HRM V2.

Không tự mặc định HRM V2 phải dùng v2.0.0.

Không tự thay đổi version trong source.

Không tự tạo Git Tag.

Không tự tạo release branch.

Không tự commit.

Không tự push.

Nếu có quy ước version đã được người dùng xác nhận trước đó, ưu tiên sử dụng quy ước hiện hành.

## 35. Release Notes

Tạo hoặc cập nhật Release Notes phù hợp quy chuẩn repository.

Nội dung:

- Product name.
- Proposed release version.
- Release scope.
- Implemented modules.
- Major features.
- Architecture highlights.
- Common Components.
- Database compatibility.
- Security improvements.
- Frontend improvements.
- SweetAlert2 standardization.
- Attendance migration.
- Performance improvements đã có bằng chứng.
- Testing summary.
- Known limitations.
- Remaining blockers.
- Pending approvals.
- Manual UAT status.
- Excluded features.

Payroll Management phải được ghi rõ:

NOT_IMPLEMENTED — WAITING_FOR_BUSINESS_REQUIREMENTS.

Không công bố tính năng chưa triển khai.

Không tuyên bố tất cả nghiệp vụ đã nghiệm thu nếu chưa có evidence.

Không sử dụng số liệu benchmark giả.

Không đưa credentials hoặc dữ liệu nhân viên thật vào Release Notes.

## 36. Checkpoint 16.9.G — Release Gate Matrix

Xây dựng Release Gate Matrix.

Các nhóm gate bắt buộc:

### Gate 01 — Feature Completeness

- Release scope đã xác định.
- Module inventory đầy đủ.
- Missing features được ghi rõ.

### Gate 02 — Backend Stability

- Final backend regression.
- Known backend findings.
- Critical defects.

### Gate 03 — Frontend Stability

- Smoke test results.
- Common Components.
- SweetAlert2.
- Không còn lỗi UI trọng yếu chưa xử lý.

### Gate 04 — Database Integrity

- Schema compatibility.
- Persistence safety.
- Remaining data issues.
- Shared database compatibility.

### Gate 05 — Security

- Authentication.
- Authorization.
- API protection.
- Sensitive data.
- Configuration risks.

### Gate 06 — Attendance Business Parity

- Workday Analysis.
- Workdays.
- CalculateAttendance.
- V1/V2 parity evidence.
- Remaining business differences.

### Gate 07 — Attendance Write Safety

- Runtime guards.
- Recalculation.
- Manual adjustments.
- Record identity.
- Concurrency.
- Transaction safety.

### Gate 08 — Performance

- Benchmark evidence.
- Verified optimizations.
- Remaining bottlenecks.
- Production performance limitations.

### Gate 09 — User Acceptance

- Technical UAT.
- Manual UAT.
- User sign-off.
- Pending business decisions.

### Gate 10 — Deployment Readiness

- Environment prerequisites.
- Configuration.
- Deployment checklist.
- Backup plan.
- Rollback plan.
- Operational checklist.

Đối với mỗi gate:

- Gate ID.
- Acceptance criteria.
- Evidence.
- Current status.
- Remaining issues.
- Required action.
- Required approval.
- Release impact.

Gate status:

- PASS.
- PARTIAL.
- FAIL.
- BLOCKED.
- NOT_VERIFIED.
- NOT_APPLICABLE.
- NEEDS_APPROVAL.

Không tự đánh dấu PASS khi chỉ có implementation evidence.

## 37. Release Readiness Decision

Đánh giá độc lập các trạng thái sau:

### RELEASE_REVIEW_COMPLETE

Đã hoàn thành việc tổng hợp và đánh giá Release Readiness.

Có thể vẫn còn blockers.

### RELEASE_CANDIDATE_READY

Source đủ điều kiện làm phiên bản ứng viên để kiểm thử và nghiệm thu trong phạm vi được xác định.

Phải có bằng chứng phù hợp.

Không sử dụng nếu còn blocker nghiêm trọng ảnh hưởng trực tiếp đến phạm vi RC.

### RELEASE_CANDIDATE_WITH_RESTRICTIONS

Chỉ đủ điều kiện sử dụng hoặc kiểm thử trong phạm vi giới hạn.

Ghi rõ:

- Allowed modules.
- Allowed operations.
- Restricted modules.
- Blocked write operations.
- Required approvals.
- Known risks.

Các restrictions phải được enforcement thực tế hoặc kiểm soát bằng môi trường cô lập phù hợp, không chỉ ghi chú trong tài liệu.

### RELEASE_CANDIDATE_BLOCKED

Còn blocker ngăn cản chuẩn bị Release Candidate.

### READY_FOR_MANUAL_UAT

Đã chuẩn bị đủ tài liệu và điều kiện cần thiết để người dùng nghiệm thu trong môi trường phù hợp.

### PRODUCTION_READY

Chỉ được xem xét khi tất cả production release gates đã đáp ứng, bao gồm nghiệm thu và phê duyệt thực tế.

Không tự tuyên bố PRODUCTION_READY nếu chưa có bằng chứng và approval.

### PRODUCTION_WRITE_NOT_APPROVED

Các thao tác ghi Production chưa được phê duyệt.

Đặc biệt với Workday Analysis, CalculateAttendance và Recalculation.

### READY_FOR_PHASE_16_10

Đã hoàn thành Release Readiness Review, có đầy đủ báo cáo và danh sách các vấn đề còn tồn tại để chuẩn bị Project Knowledge Base & AI Handover.

READY_FOR_PHASE_16_10 không yêu cầu phải tuyên bố Production Ready.

Có thể chuyển sang documentation handover với trạng thái RC bị chặn, miễn là các blockers được ghi nhận rõ ràng.

## 38. Payroll Development Readiness

Chỉ đánh giá khả năng bàn giao nền tảng hiện tại cho Phase 17.

Tổng hợp:

- Employee Management foundation.
- Organization Management foundation.
- Historical WorkHistories.
- Contracts.
- AppendixContracts.
- Salary-related fields.
- Attendance Configuration.
- LeaveDays.
- Overtimes.
- Duty records.
- Workdays.
- Attendances.
- Permission architecture.
- Common UI components.
- Existing Services.
- Data integrity limitations.
- Security limitations.
- Performance limitations.
- Pending business decisions.

Phân biệt:

- FOUNDATION_AVAILABLE.
- DATA_PARTIALLY_VERIFIED.
- BUSINESS_REQUIREMENTS_PENDING.
- PRODUCTION_DEPENDENCIES_BLOCKED.

Không coi nền tảng kỹ thuật đã có đồng nghĩa đủ điều kiện tính lương thật.

Không tự phân tích chi tiết hoặc thiết kế Payroll khi chưa có yêu cầu nghiệp vụ.

Không tạo Payroll tables.

Không tạo Payroll Services.

Không tạo Payroll permissions.

Không xây dựng Payroll Engine.

Không xây dựng công thức lương.

Phase 17 giữ trạng thái:

WAITING_FOR_BUSINESS_REQUIREMENTS.

## 39. Documentation Deliverables

Tạo hoặc cập nhật các tài liệu:

- docs/migration/phase-16-09-release-candidate-review.md.
- docs/migration/release-feature-matrix.md.
- docs/migration/release-blocker-register.md.
- docs/migration/release-readiness-matrix.md.
- docs/testing/final-regression-report.md.
- docs/testing/release-smoke-test-report.md.
- docs/setup/deployment-readiness-checklist.md.
- docs/setup/production-deployment-plan.md.
- docs/setup/backup-rollback-plan.md.
- docs/setup/production-smoke-test-checklist.md.
- docs/release/release-notes.md.
- docs/migration/phase-16-10-readiness-review.md.

Cập nhật:

- docs/migration/phase-16-checkpoints.md.
- docs/migration/migration-progress.md.
- docs/migration/technical-backlog.md.
- docs/migration/module-inventory.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/testing/system-test-coverage-matrix.md.
- docs/testing/system-acceptance-criteria.md.
- docs/business/payroll-source-data.md nếu liên quan.

Nếu đã có tài liệu tương đương, ưu tiên cập nhật.

Không tạo tài liệu trùng lặp.

Không tự viết lại toàn bộ lịch sử dự án.

Không tự thực hiện Phase 16.10.

Không xóa Prompt Archive.

Không lưu credentials hoặc dữ liệu cá nhân thật.

## 40. Execution Strategy

Thực hiện tuần tự:

### 16.9.A — Release Context

- Recover context.
- Review Phase 16.8.
- Review Git state.
- Define Release Scope.
- Feature Matrix.

### 16.9.B — Consolidated Readiness

- Phase completion.
- Backend readiness.
- Frontend readiness.
- Database readiness.
- Security readiness.
- Attendance readiness.
- Performance readiness.
- UAT readiness.

### 16.9.C — Release Blockers

- Consolidate findings.
- Classify release impact.
- Review pending approvals.
- Resolve permitted critical defects.

### 16.9.D — Source and Configuration

- Source code review.
- Repository hygiene.
- Dependencies.
- Platform compatibility.
- Configuration readiness.

### 16.9.E — Final Regression

- Test environment safety.
- Final PHPUnit.
- Frontend smoke tests.
- Attendance regression.
- Security regression.
- Integrity regression.

### 16.9.F — Deployment Planning

- Deployment prerequisites.
- Shared database safety.
- Backup plan.
- Rollback plan.
- Production smoke test plan.
- Version proposal.
- Release Notes.

### 16.9.G — Release Decision

- Release Gate Matrix.
- Release readiness status.
- Remaining blockers.
- Payroll foundation readiness.
- Documentation.
- Phase 16.10 readiness.

Cập nhật checkpoint ngay sau mỗi nhóm.

Không thực hiện lại checkpoint đã có bằng chứng hoàn thành.

Hạn chế sử dụng nhiều subagents song song.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

## 41. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại toàn bộ các Phase trước.
- Không phát triển module mới.
- Không redesign Frontend.
- Không thay đổi Pcoded theme.
- Không thay đổi SweetAlert2.
- Không refactor diện rộng.
- Không viết lại thuật toán tính công.
- Không thay đổi công thức nghiệp vụ.
- Không thay đổi precision hoặc rounding.
- Không thay đổi historical resolution rules.
- Không thay đổi permission semantics.
- Không thay đổi database schema.
- Không import lại database.
- Không tự tạo database test.
- Không chạy SQL patches.
- Không tự tạo index.
- Không tự sửa dữ liệu duplicate.
- Không tự sửa orphan records.
- Không tự cấp quyền.
- Không tự tạo runtime accounts.
- Không ghi dữ liệu test vào database hrm.
- Không sửa dữ liệu nhân viên thật.
- Không sửa WorkHistories thật.
- Không sửa Workdays thật.
- Không sửa Attendances thật.
- Không mở khóa ghi đè bảng công.
- Không bypass runtime write guards.
- Không chạy Workday Analysis thật có ghi dữ liệu.
- Không chạy CalculateAttendance thật.
- Không chạy SQL Server synchronization thật.
- Không chạy Scheduler.
- Không tự dừng Scheduler V1.
- Không tự kích hoạt Scheduler V2.
- Không thực hiện Production Deployment.
- Không tự sửa cấu hình server.
- Không tự thực hiện backup hoặc restore runtime.
- Không nâng cấp dependencies.
- Không tự tạo Git Tag.
- Không tự tạo release branch.
- Không tự commit hoặc push.
- Không tự ký UAT.
- Không tự chấp nhận Release Blockers.
- Không tự tuyên bố Production Ready.
- Không triển khai Phase 16.10.
- Không triển khai Payroll.

Chỉ thực hiện Release Candidate Review, Final Verification, Deployment Planning và các fixes tối thiểu được phép.

## 42. Final Report

Báo cáo cuối Phase 16.9 theo các nhóm:

### A. Release Overview

- Product name.
- Proposed release version.
- Current Git branch.
- Current HEAD commit.
- Working tree status.
- Release scope.
- Excluded scope.

### B. Feature Completeness

- Total modules.
- Implemented modules.
- Partially implemented modules.
- Verified modules.
- Conditionally eligible modules.
- Blocked modules.
- Deferred modules.

### C. Phase Consolidation

- Phase completion status.
- Implementation status.
- Verification status.
- Remaining findings.
- Evidence references.

### D. Final Regression

- PHPUnit tests.
- Assertions.
- Passed.
- Failed.
- Errors.
- Skipped.
- Blocked.
- Not tested.
- Browser smoke test results.
- Attendance parity evidence.
- Security regression evidence.
- Database integration evidence.

### E. Release Blockers

- P0.
- P1.
- P2.
- P3.
- Fixed findings.
- Remaining findings.
- BLOCKS_RELEASE.
- BLOCKS_PRODUCTION_WRITE.
- BLOCKS_SPECIFIC_MODULE.
- NEEDS_APPROVAL.
- NEEDS_BUSINESS_CONFIRMATION.

### F. Attendance Safety

- Workday Analysis readiness.
- CalculateAttendance readiness.
- Recalculation safeguards.
- Manual adjustment protection.
- Record identity risks.
- Concurrency risks.
- Runtime write approval.
- V1/V2 shared database safety.

### G. Deployment Readiness

- Platform requirements.
- Dependencies.
- Configuration requirements.
- Database prerequisites.
- Scheduler ownership.
- Deployment checklist.
- Backup plan.
- Rollback plan.
- Production smoke test plan.

### H. User Acceptance

- Technical UAT status.
- Manual UAT status.
- User sign-off status.
- Pending business decisions.

### I. Release Gates

- Total gates.
- PASS.
- PARTIAL.
- FAIL.
- BLOCKED.
- NOT_VERIFIED.
- NEEDS_APPROVAL.
- Evidence.
- Required actions.

### J. Release Decision

Báo cáo rõ từng trạng thái độc lập:

- Release Review Status.
- Release Candidate Status.
- Manual UAT Status.
- Production Readiness.
- Production Write Readiness.
- Payroll Foundation Readiness.
- Phase 17 Status.
- Phase 16.10 Readiness.

### K. Documentation and Source Changes

- Files created.
- Files modified.
- Documentation updates.
- Source fixes.
- Regression tests added.
- Remaining backlog.
- Pending approvals.

Xác nhận:

- Database schema changes: NONE nếu thực tế không có.
- Runtime data changes: NONE nếu thực tế không có.
- Production deployment: NOT_EXECUTED.
- Git commit/tag/push: NOT_EXECUTED nếu thực tế không có.

Không tuyên bố toàn bộ hệ thống đã nghiệm thu nếu chưa có xác nhận.

Không tự phê duyệt Production.

Đánh dấu READY_FOR_PHASE_16_10 khi việc tổng hợp và đánh giá Release Readiness đã hoàn thành, kể cả khi vẫn còn blockers được ghi nhận đầy đủ.

Phase 17 giữ trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Dừng lại sau Phase 16.9.

# Phase 16.10 — Project Knowledge Base & AI Handover

## 1. Project Context

HRM V2 đã triển khai Phase 0 đến Phase 15.11 và các checkpoint Phase 16:

- Phase 16.1 — Full Module Inventory Review.
- Phase 16.2 — Backend Regression Testing.
- Phase 16.3 — Frontend & UI Regression.
- Phase 16.3.1 — SweetAlert2 Dialog Standardization.
- Phase 16.4 — Database Integrity Audit.
- Phase 16.5 — Permission & Security Audit.
- Phase 16.6 — Attendance Business Acceptance.
- Phase 16.7 — Performance Audit & Optimization.
- Phase 16.8 — User Acceptance Testing.
- Phase 16.9 — Release Candidate.

Tiếp tục Phase 16.10 — Project Knowledge Base & AI Handover.

Xác minh báo cáo và trạng thái hoàn thành thực tế của Phase 16.9.

Mục tiêu Phase 16.10 là chuẩn hóa toàn bộ kiến thức dự án HRM V2 thành tài liệu có cấu trúc, có thể lưu trữ trong Git và sử dụng lâu dài cho Developer, ChatGPT, Codex và các AI Coding Agents khác.

Đây là Documentation and Knowledge Management Phase.

Không phát triển chức năng mới.

Không sửa nghiệp vụ hiện tại.

Không triển khai Production.

Không thực hiện lại các Phase đã hoàn thành.

Phase 17 — Payroll Management phải giữ trạng thái WAITING_FOR_BUSINESS_REQUIREMENTS.

Người dùng sẽ trực tiếp phân tích nghiệp vụ tiền lương trước khi cung cấp requirements cho Phase 17.

## 2. Objectives

- Tổng hợp toàn bộ kiến thức dự án HRM V2.
- Chuẩn hóa tài liệu kiến trúc hệ thống.
- Chuẩn hóa tài liệu kiến trúc database.
- Chuẩn hóa tài liệu kiến trúc module.
- Tổng hợp quy chuẩn lập trình.
- Tổng hợp các Common Components.
- Tổng hợp nghiệp vụ từng phân hệ.
- Cập nhật Module Inventory.
- Cập nhật Module Dependencies.
- Lưu trữ Architecture Decisions.
- Lưu trữ Prompt Archive.
- Tổng hợp Project Status.
- Tổng hợp Development Roadmap.
- Xây dựng AI Project Context.
- Chuẩn bị hướng dẫn làm việc với ChatGPT và Codex.
- Chuẩn bị cơ chế cập nhật kiến thức sau mỗi Phase.
- Bảo toàn toàn bộ kết quả kiểm thử và Release Blockers.
- Chuẩn bị nền tảng thông tin cho Phase 17.
- Cho phép tiếp tục phát triển dự án trong AI session mới mà không phải phân tích lại từ đầu.

Nguyên tắc:

- Single Source of Truth.
- Source-verified Documentation.
- Business Knowledge Preservation.
- Evidence-based Project Status.
- AI-readable Documentation.
- Human-readable Documentation.
- No Duplicate Documentation.
- No Runtime Changes.

## 3. Source and Database

Source chính:

C:/xampp8_2/htdocs/hrm-v2

Source nghiệp vụ tham chiếu:

C:/xampp8_2/htdocs/hrm

Application Starter:

C:/xampp8_2/htdocs/cakephp-app-starter

Database runtime:

hrm

Schema reference:

data/reference/hrm.sql

Xác minh đường dẫn thực tế.

Chỉ cập nhật tài liệu và hướng dẫn AI trong HRM V2.

HRM V1 và Application Starter là nguồn tham chiếu read-only.

Không sửa source HRM V1.

Không sửa Application Starter.

Không kết nối database runtime để thực hiện thao tác ghi.

## 4. Checkpoint 16.10.A — Project Context Recovery

Đọc:

- AGENTS.md.
- README.md.
- Skill cakephp-crud.
- docs/requirements/.
- docs/development/.
- docs/business/.
- docs/migration/.
- docs/testing/.
- docs/setup/.
- docs/release/.
- docs/architecture/ nếu tồn tại.
- docs/prompts/ nếu tồn tại.
- docs/handover/ nếu tồn tại.

Đặc biệt đọc:

- docs/requirements/hrm-v2.md.
- docs/requirements/phase-16.md.
- docs/migration/migration-progress.md.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/screen-inventory.md.
- docs/migration/screen-mapping.md.
- docs/migration/permission-mapping.md.
- docs/migration/system-feature-parity-matrix.md.
- docs/migration/technical-backlog.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/phase-16-09-release-candidate-review.md.
- docs/migration/phase-16-10-readiness-review.md.
- docs/migration/release-blocker-register.md.
- docs/migration/release-readiness-matrix.md.
- docs/testing/final-regression-report.md.
- docs/business/payroll-source-data.md.

Xác minh tên và đường dẫn tài liệu thực tế.

Nếu tài liệu tương đương đã tồn tại, sử dụng tài liệu hiện có.

Kiểm tra:

- git status.
- git diff --stat.
- git diff --check.
- Current branch.
- Current HEAD commit.
- Existing Git Tags.
- Untracked files.

Không tự commit hoặc push.

Không ghi đè thay đổi của người dùng.

## 5. Documentation Inventory

Kiểm kê toàn bộ tài liệu hiện có.

Đối với mỗi tài liệu xác định:

- File path.
- Document purpose.
- Document category.
- Related modules.
- Related phases.
- Source references.
- Current status.
- Duplicate content.
- Outdated information.
- Missing information.
- Recommended action.

Phân loại:

- CURRENT.
- PARTIALLY_OUTDATED.
- SUPERSEDED.
- HISTORICAL.
- DUPLICATE_CONTENT.
- NEEDS_VERIFICATION.
- MISSING.

Không tự xóa tài liệu lịch sử.

Không tự di chuyển hàng loạt file.

Không ghi đè các requirements đã được người dùng xác nhận.

Nếu phát hiện tài liệu mâu thuẫn, đối chiếu:

1. Quyết định mới nhất được người dùng xác nhận.
2. Source code hiện tại.
3. Database schema.
4. Test evidence.
5. Historical documents.

Phân biệt rõ intended architecture và actual implementation.

Không tự coi source code đang chạy luôn đúng nghiệp vụ.

Nếu source và requirements mâu thuẫn, ghi finding.

## 6. Knowledge Base Structure

Chuẩn hóa tài liệu theo các nhóm:

- Architecture.
- Development Standards.
- Business Knowledge.
- Requirements.
- Migration History.
- Testing and Verification.
- Setup and Deployment.
- Release Information.
- Prompt Archive.
- AI Handover.

Ưu tiên cấu trúc thư mục hiện tại.

Không bắt buộc tạo thư mục hoặc tài liệu mới nếu đã có nội dung tương đương.

Không sao chép toàn bộ cùng một nội dung sang nhiều tài liệu.

Sử dụng relative Markdown links để liên kết tài liệu.

Mỗi tài liệu quan trọng phải có:

- Purpose.
- Scope.
- Current status.
- Related documents.
- Source references nếu phù hợp.
- Known limitations.
- Last reviewed date hoặc source revision phù hợp.

## 7. Checkpoint 16.10.B — System Architecture Documentation

Tạo hoặc cập nhật:

- docs/architecture/system-overview.md.
- docs/architecture/system-architecture.md.
- docs/architecture/database-architecture.md.
- docs/architecture/module-architecture.md.

Chỉ tạo nếu chưa có tài liệu tương đương.

### System Overview

Mô tả:

- Product name.
- Business purpose.
- System scope.
- Target users.
- Implemented modules.
- Current development stage.
- Technology stack.
- Current limitations.
- Future development roadmap.

### System Architecture

Mô tả kiến trúc thực tế:

- CakePHP.
- PHP.
- MySQL hoặc MariaDB.
- SQL Server integration.
- Authentication.
- Authorization.
- Middleware.
- Controller.
- Table.
- Entity.
- Service.
- Policy.
- Command.
- Templates.
- Common JavaScript.
- Common CSS.
- Frontend libraries.
- Application configuration.

Xác minh version từ project files.

Không tự ghi version theo giả định hoặc Prompt cũ.

Mô tả request lifecycle thực tế.

Mô tả dependency giữa các layers.

Không tạo architecture mới.

## 8. Database Architecture Documentation

Tạo hoặc cập nhật tài liệu Database Architecture.

Mô tả:

- Database engine thực tế.
- Runtime database hrm.
- Schema reference.
- Datasources.
- SQL Server attendance datasource.
- HRM V1/V2 shared database architecture.
- Table naming conventions.
- Primary key conventions.
- Logical relationships.
- Nullable semantics.
- Default values.
- Audit fields.
- Soft-delete semantics.
- Historical records.
- Date/time handling.
- Decimal precision.
- Character set và collation.
- Index and constraint conventions.

Đặc biệt:

- Không mặc định mọi bảng có cùng soft-delete semantics.
- Không mặc định is_deleted luôn là 0 hoặc 1.
- Không mặc định created_by và modified_by luôn là numeric user IDs.
- Không tự bổ sung foreign keys.
- Không tự thay đổi database schema.

Liên kết các tài liệu đã tạo ở Phase 16.4:

- Schema compatibility matrix.
- Database field mapping.
- Relationship inventory.
- Duplicate/orphan audit report.
- Shared database compatibility.
- Read-only SQL audit scripts.
- Database remediation proposals.

Không đưa toàn bộ database dump vào tài liệu kiến trúc.

Không ghi credentials.

Không lưu dữ liệu nhân viên thật.

## 9. Module Architecture Documentation

Mô tả cấu trúc phát triển một module HRM V2.

Bao gồm các thành phần thực tế:

- Controller.
- Table.
- Entity.
- Policy.
- Service nếu cần.
- Templates.
- Elements.
- JavaScript.
- CSS nếu cần.
- Routes.
- Permissions.
- Menu integration.
- Tests.

Phân loại module patterns:

- Standard CRUD.
- Business CRUD.
- Full-page Form.
- Master–Detail.
- Configuration Module.
- Report.
- Read-only Module.
- Calculation Module.
- CLI Integration.

Sử dụng module tham chiếu đã được nghiệm thu.

Ví dụ:

- Ethnics cho Standard CRUD.
- LeaveDays hoặc Overtimes cho Business CRUD.
- Employees cho Full-page Form.
- Contracts cho Master–Detail.
- Attendances cho Calculation Module.

Xác minh reference module thực tế.

Không tự tạo source code mẫu mới nếu đã có module reference.

Ghi đường dẫn file và class để Developer hoặc AI có thể đọc trực tiếp.

## 10. Checkpoint 16.10.C — Development Standards Consolidation

Review toàn bộ tài liệu quy chuẩn phát triển.

Bao gồm:

- PHP coding conventions.
- CakePHP conventions.
- Controller conventions.
- Table conventions.
- Entity conventions.
- Service conventions.
- Policy conventions.
- Transaction conventions.
- JSON Response Contract.
- Validation conventions.
- Error handling.
- Audit handling.
- Database conventions.
- JavaScript conventions.
- UI conventions.
- Common CSS conventions.
- Security conventions.
- Performance conventions.
- Testing conventions.

Tái sử dụng:

- AGENTS.md.
- Skill cakephp-crud.
- docs/development/hrm-crud-reference.md.
- docs/development/hrm-business-crud-reference.md.
- docs/development/hrm-ui-standard.md.
- docs/development/security-standard.md.
- docs/development/performance-standard.md.
- Các tài liệu tương đương.

Không tạo một bộ quy chuẩn mới mâu thuẫn với source hiện tại.

Không thay đổi coding conventions đã được người dùng xác nhận.

Không refactor source để ép phù hợp tài liệu.

Nếu tài liệu chưa phản ánh đúng implementation, ghi rõ và cập nhật phù hợp với quyết định đã được xác nhận.

## 11. Common Backend Components Inventory

Kiểm kê các Common Backend Components thực tế.

Đặc biệt:

- AppController.
- PermissionService.
- BasePolicy.
- CrudTablePolicy.
- OptionService.
- OrgStructureHierarchyService.
- Employee Lookup backend.
- Common API controllers.
- Shared business services.

Đối với mỗi component:

- File path.
- Class name.
- Responsibility.
- Public methods.
- Method signatures.
- Input.
- Output.
- Dependencies.
- Consumer modules.
- Usage examples tham chiếu source.
- Known limitations.
- Related tests.

Đối với AppController, xác minh các helpers thực tế, ví dụ:

- setJsonResponse().
- currentUserId().
- currentUsername().
- hasPermission().
- getCrudPermissions().
- isValidIntegerId().
- getStringQueryFilters().
- normalizeTextFields().
- getFirstValidationError().
- findMysqlDuplicateKey().
- parseDate().
- applyAuditFields().
- setEntityErrorResponse().

Không tự khẳng định tất cả methods trên đều tồn tại.

Không sao chép toàn bộ implementation vào tài liệu.

Chỉ ghi interface, responsibility và source references.

Mục tiêu là để AI biết hàm nào đã có sẵn và không tạo trùng lặp khi phát triển module mới.

## 12. Common Frontend Components Inventory

Kiểm kê các Common Frontend Components thực tế.

Đặc biệt:

- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- OrgStructureTree.
- Employee Lookup.
- Common Modal.
- Date controls.
- DateTime controls.
- Time controls.
- SweetAlert2 helpers.
- PNotify helpers.
- Common CSS.

Đối với mỗi component:

- File path.
- Responsibility.
- Public methods.
- Initialization contract.
- Parameters.
- Return values.
- Event lifecycle.
- Consumer modules.
- Usage references.
- Known limitations.
- Related regression tests.

Ghi rõ các quyết định UI đã được xác nhận:

- Standard CRUD sử dụng Modal Add/Edit.
- Complex Forms sử dụng Full-page Form.
- Cột Thao tác nằm đầu Grid khi phù hợp.
- Bộ lọc bố trí ngang.
- Tái sử dụng Common Date Controls.
- Binding theo data-field.
- Không tạo hidden inputs trùng lặp.
- OrgStructureTree sử dụng đúng single/multiple selection.
- Sử dụng SweetAlert2 thay native alert() và confirm().
- Giữ PNotify cho notification thông thường.
- Giữ Pcoded UI theme.

Đối chiếu với source thực tế và các tài liệu Phase 16.3, 16.3.1.

Không tự thay đổi UI.

## 13. Authentication and Authorization Knowledge

Tổng hợp kiến thức phân quyền.

Mô tả:

- Authentication architecture.
- Authorization architecture.
- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions.
- PermissionService.
- Permission resolution.
- User permission override semantics.
- BasePolicy.
- CrudTablePolicy.
- Module Policies.
- Controller authorization.
- Menu integration.
- UI permission visibility.
- Data scope nếu có.

Ghi rõ:

- Permission naming conventions.
- Permission registration process.
- How to protect new Controller actions.
- How to implement new Module Policies.
- How to reuse Common authorization components.
- Existing security limitations.
- Pending security decisions.

Không tự tạo permission records.

Không tự mở rộng data scope.

Không tự thay đổi permission precedence.

Liên kết kết quả Phase 16.5.

## 14. Checkpoint 16.10.D — Business Knowledge Consolidation

Kiểm kê tài liệu nghiệp vụ thực tế.

Các nhóm:

### System Administration

- Users.
- Roles.
- Permissions.

### Organization Management

- Organization hierarchy.
- Department management.
- Employee assignment.

### Employee Management

- Employees.
- WorkHistories.
- Employee records.
- Qualifications.
- Certificates.
- EmployeeBankAccounts.
- Rewards.
- Disciplines.
- Các nghiệp vụ thực tế khác.

### Contract Management

- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.

### Attendance Configuration

- AttGradeTypes.
- AttGrades.
- Shifts.
- Rosters.
- OrgRosters.
- LeaveTypes.
- Các cấu hình thực tế khác.

### Attendance Business

- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Holidays nếu có.

### Attendance Processing

- AttendanceLogs.
- Attendance Synchronization.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.

Đối với mỗi nghiệp vụ:

- Business purpose.
- Input.
- Output.
- Business rules.
- Effective dates.
- Historical context.
- Database dependencies.
- Related modules.
- Permission requirements.
- Source references.
- Verification status.
- Known limitations.
- Pending business decisions.

Không tự viết thêm quy tắc nghiệp vụ chưa được xác nhận.

Không biến giả định từ Prompt cũ thành business requirements chính thức.

## 15. Attendance Knowledge Base

Đây là nhóm kiến thức trọng yếu cần bàn giao chính xác.

Tổng hợp và liên kết các tài liệu đã xây dựng ở Phase 14, Phase 15, Phase 15.11 và Phase 16.6.

Mô tả pipeline thực tế:

- Employees.
- Historical WorkHistories.
- Attendance Grade resolution.
- Roster resolution.
- Shift resolution.
- AttendanceLogs.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Business conflict rules.
- Workday Analysis.
- Workdays.
- CalculateAttendance.
- Attendances.

Ghi rõ:

- Source classes.
- Main methods.
- Call graph.
- Input sources.
- Intermediate results.
- Output fields.
- Business keys.
- Calculation order.
- Units.
- Precision.
- Rounding.
- Historical resolution.
- Date/time boundaries.
- Overnight shifts.
- Persistence behavior.
- Recalculation behavior.
- Transaction boundaries.
- Concurrency safeguards.

Không sao chép toàn bộ thuật toán vào AI Project Context.

Tạo summary và liên kết đến tài liệu chi tiết.

Đặc biệt bảo toàn các quyết định từ Phase 15.11:

- Sử dụng đúng Workdays đã lưu theo pipeline thực tế.
- Bảo vệ dữ liệu bảng công đã tồn tại.
- Không tự nhận diện manual adjustments bằng audit fields.
- Không tự mở khóa ghi đè.
- Không thay đổi record identity semantics trái quyết định đã xác nhận.
- Không chạy đồng thời các tiến trình ghi V1/V2 trên database dùng chung khi chưa an toàn.

Ghi chính xác tình trạng hiện tại của các blockers.

Không coi việc hoàn thành Phase 16.6 đồng nghĩa tất cả Attendance production writes đã được phê duyệt.

## 16. Module Inventory Consolidation

Cập nhật Module Inventory hiện có.

Đối với mỗi module ghi:

- Module ID.
- Module name.
- Vietnamese name.
- Business purpose.
- Controller.
- Main routes.
- Table.
- Entity.
- Policy.
- Service.
- Command nếu có.
- Templates.
- JavaScript.
- CSS nếu có.
- Database tables.
- Permission prefix.
- Dependencies.
- Business documentation.
- Test references.
- Implementation status.
- Verification status.
- Release status.
- Known limitations.

Không bỏ sót:

- Lookup endpoints.
- AJAX actions.
- Common APIs.
- Reports.
- Export functions.
- Import functions.
- CLI Commands.
- Integration Services.

Phân biệt module chính và Common Components.

Không coi các module chưa được phát triển là đã tồn tại.

## 17. Architecture Decision Records

Tạo hoặc cập nhật:

docs/handover/architecture-decisions.md

Sử dụng Architecture Decision Record format.

Mỗi quyết định gồm:

- Decision ID.
- Title.
- Context.
- Decision.
- Reason.
- Alternatives considered nếu có evidence.
- Consequences.
- Related modules.
- Source references.
- Related phase.
- Status.
- Approval reference nếu có.
- Supersedes nếu có.

Các quyết định cần khảo sát:

- Tái sử dụng database hrm.
- HRM V1/V2 shared database.
- HRM V2 là application độc lập.
- Tái sử dụng Application Starter.
- Không tạo Shared Core Plugin tại giai đoạn hiện tại.
- CakePHP architecture.
- Common CRUD architecture.
- AppController helpers.
- PermissionService architecture.
- BasePolicy và CrudTablePolicy.
- Standard CRUD Modal pattern.
- Complex Full-page Form pattern.
- Organization Tree standards.
- Historical WorkHistory preservation.
- Database conventions.
- Attendance migration strategy.
- Workdays-based Attendance Calculation.
- Manual adjustment protection.
- Recalculation restrictions.
- SweetAlert2 standardization.
- Performance optimization principles.
- Production write approval requirements.

Chỉ ghi những quyết định đã được xác nhận hoặc có bằng chứng từ project.

Decision status:

- ACCEPTED.
- PROPOSED.
- SUPERSEDED.
- REJECTED.
- NEEDS_BUSINESS_CONFIRMATION.
- NEEDS_APPROVAL.

Không đánh dấu ACCEPTED cho một proposal chưa được người dùng phê duyệt.

Không tự phát minh lý do lựa chọn kiến trúc nếu lịch sử không có thông tin.

## 18. Checkpoint 16.10.E — Prompt Archive

Kiểm tra file:

docs/prompts/prompt-phase-hrm-v2.md

Người dùng đang lưu trữ lịch sử Prompt từ các Phase phát triển HRM V2.

Nếu file đã tồn tại:

- Giữ nguyên nội dung lịch sử.
- Kiểm tra danh sách Phase.
- Bổ sung mục lục nếu cần.
- Liên kết các báo cáo thực hiện.
- Ghi nhận các Prompt đã được thay thế.
- Ghi nhận các checkpoint bổ sung.
- Bổ sung Phase 16.10 nếu nội dung Prompt thực tế có sẵn.

Không ghi đè toàn bộ Prompt Archive bằng bản tóm tắt.

Không tự xóa các Prompt cũ.

Không tự viết lại Prompt lịch sử như thể đó là yêu cầu ban đầu của người dùng.

Nếu file chưa tồn tại hoặc chưa được người dùng cung cấp:

- Tạo docs/prompts/README.md.
- Ghi rõ Prompt Archive chưa được cung cấp đầy đủ.
- Hướng dẫn người dùng đặt file vào đúng vị trí.
- Không tái dựng nguyên văn Prompt lịch sử từ các bản tóm tắt.
- Chỉ tạo placeholder hoặc index nếu phù hợp.

## 19. Prompt Archive Index

Tạo hoặc cập nhật:

docs/prompts/README.md

Nội dung:

- Purpose of Prompt Archive.
- File location.
- Phase index.
- Related implementation reports.
- Related requirements.
- Current active phase.
- Superseded prompts nếu có.
- Checkpoint references.
- Instructions for adding new prompts.

Phân biệt:

- Prompt: Yêu cầu hoặc kế hoạch thực hiện.
- Implementation Report: Nội dung thực tế đã triển khai.
- Verification Report: Nội dung thực tế đã kiểm thử.
- Architecture Decision: Quyết định được xác nhận.
- Project Status: Trạng thái hiện tại.

Không sử dụng Prompt Archive làm bằng chứng duy nhất cho tính năng đã hoàn thành.

Không coi toàn bộ nội dung Prompt cũ đều là quy chuẩn hiện hành.

## 20. Checkpoint 16.10.F — AI Project Context

Tạo tài liệu chính:

docs/handover/ai-project-context.md

Đây là tài liệu quan trọng nhất để bắt đầu cuộc trò chuyện mới với ChatGPT hoặc AI Coding Agent.

Tài liệu phải đủ thông tin để AI hiểu dự án mà không phải đọc toàn bộ lịch sử Prompt.

Cấu trúc bắt buộc:

### 1. Project Identity

- Product name.
- Business purpose.
- Project root.
- Project type.
- Current development stage.

### 2. Technology Stack

- PHP version.
- CakePHP version.
- Database engine.
- SQL Server integration.
- Frontend libraries.
- Authentication.
- Authorization.
- UI theme.
- Development environment.

Xác minh từ source và configuration hiện tại.

### 3. System Architecture

- Application layers.
- Directory structure.
- Request lifecycle.
- Common architecture.
- Module architecture.
- Database architecture.

### 4. Development Conventions

- PHP conventions.
- Controller standards.
- Table standards.
- Entity standards.
- Service standards.
- Policy standards.
- Transaction standards.
- JSON response standards.
- Validation.
- Error handling.
- Audit fields.

### 5. Frontend Conventions

- Standard CRUD.
- Business CRUD.
- Full-page Forms.
- Common JavaScript.
- Common CSS.
- jqxWidgets.
- Form binding.
- Dropdowns.
- Organization Tree.
- Employee Lookup.
- SweetAlert2.
- PNotify.

### 6. Common Components

- Existing Backend helpers.
- Existing Services.
- Existing Policies.
- Existing Frontend helpers.
- Source references.
- Reference modules.

### 7. Module Inventory Summary

- Implemented modules.
- Partially implemented modules.
- Deferred modules.
- Module dependencies.
- Links to detailed inventory.

### 8. Business Knowledge Summary

- Organization.
- Employee lifecycle.
- WorkHistories.
- Contracts.
- AppendixContracts.
- Attendance Configuration.
- Leave.
- Overtime.
- Duty.
- Workday Analysis.
- Attendance Calculation.

### 9. Database Rules

- Runtime database.
- Schema reference.
- Shared database compatibility.
- Logical relationships.
- Soft-delete conventions.
- Nullable semantics.
- Historical data.
- Date/time.
- Precision.
- Database change restrictions.

### 10. Attendance Architecture

- Actual pipeline.
- Input data.
- Historical resolution.
- Workdays.
- CalculateAttendance.
- Attendances.
- Runtime guards.
- Recalculation restrictions.
- Known limitations.
- Links to detailed business documentation.

### 11. Architecture Decisions

- Key accepted decisions.
- Pending decisions.
- Links to Architecture Decision Records.

### 12. Verification Summary

- Backend.
- Frontend.
- Database.
- Security.
- Attendance.
- Performance.
- UAT.
- Release Candidate.

Phân biệt implementation status với verification status.

### 13. Current Restrictions and Blockers

- Production write restrictions.
- Attendance recalculation restrictions.
- Pending approvals.
- Pending business decisions.
- Shared database risks.
- Unverified integration tests.

### 14. Development Roadmap

- Completed phases.
- Current project status.
- Phase 17 status.
- Phase 18 planned scope.
- Future modules chưa được xác định.

### 15. AI Working Instructions

Khi tiếp nhận yêu cầu phát triển mới, AI phải:

- Đọc AGENTS.md.
- Đọc AI Project Context.
- Đọc Project Status.
- Đọc Skill phù hợp.
- Đọc business requirements của module.
- Kiểm tra module references.
- Kiểm tra existing Common Components.
- Kiểm tra source thực tế.
- Kiểm tra database schema.
- Xác định phạm vi.
- Không tạo implementation trùng lặp.
- Không tự mở rộng requirements.
- Không thay đổi nghiệp vụ chưa xác nhận.
- Không sửa các module đang ổn định ngoài phạm vi.
- Không thay đổi schema nếu chưa được phê duyệt.
- Không ghi dữ liệu test vào runtime.
- Bổ sung tests phù hợp.
- Cập nhật documentation khi hoàn thành.

AI Project Context nên ngắn gọn, có cấu trúc và liên kết tới tài liệu chi tiết.

Không sao chép toàn bộ source code, toàn bộ Prompt Archive hoặc toàn bộ test reports vào file này.

## 21. Project Status

Tạo tài liệu:

docs/handover/project-status.md

Nội dung:

- Current project name.
- Last reviewed date.
- Current branch.
- Current HEAD commit.
- Working tree state.
- Current development phase.
- Completed phases.
- Implementation status.
- Verification status.
- Manual UAT status.
- Release Candidate status.
- Production readiness.
- Production write readiness.
- Remaining P0/P1/P2/P3 findings.
- Release Blockers.
- Technical backlog summary.
- Pending approvals.
- Pending business decisions.
- Payroll foundation status.
- Recommended next action.

Liên kết đến reports chi tiết.

Không sao chép toàn bộ Technical Backlog.

Không tự đánh dấu các findings đã xử lý nếu thiếu evidence.

Không tuyên bố Production Ready nếu chưa được phê duyệt.

Phase 17 ghi rõ:

WAITING_FOR_BUSINESS_REQUIREMENTS.

## 22. Development Roadmap

Tạo tài liệu:

docs/handover/development-roadmap.md

Tổng hợp:

- Phase 0 đến Phase 15.11.
- Phase 16.1 đến Phase 16.10.
- Các checkpoint bổ sung.
- Phase 17.
- Phase 18.

Mỗi phase:

- Phase ID.
- Phase name.
- Business objective.
- Implementation status.
- Verification status.
- Main deliverables.
- Related documents.
- Dependencies.
- Pending decisions.

Phase 17:

- Name: Payroll Management.
- Status: WAITING_FOR_BUSINESS_REQUIREMENTS.
- Foundation: tham chiếu dữ liệu đã có.
- Detailed requirements: NOT_PROVIDED hoặc trạng thái thực tế.
- Payroll formulas: NOT_DEFINED nếu chưa được cung cấp.
- Payroll implementation: NOT_STARTED.

Không tự thiết kế chi tiết Phase 17.

Không tự phân rã Phase 17 thành các checkpoint triển khai khi chưa nhận nghiệp vụ.

Phase 18:

- Production Release.
- Status: PLANNED.
- Actual deployment requirements: theo quyết định được xác nhận sau này.

Các phân hệ ngoài phạm vi hiện tại ghi FUTURE_SCOPE_UNDEFINED nếu chưa có yêu cầu.

## 23. AI Handover Guide

Tạo tài liệu:

docs/handover/README.md

Hướng dẫn Developer cách tiếp tục dự án với AI.

### Scenario A — New ChatGPT Conversation

Bộ tài liệu tối thiểu:

- ai-project-context.md.
- project-status.md.

Bổ sung khi cần:

- architecture-decisions.md.
- development-roadmap.md.
- Tài liệu nghiệp vụ module liên quan.
- AGENTS.md.
- Skill cakephp-crud.
- Schema hoặc field mapping liên quan.

Prompt Archive chỉ cần cung cấp khi cần xem lại lịch sử yêu cầu.

### Scenario B — New Codex Session

Yêu cầu Codex đọc:

- AGENTS.md.
- ai-project-context.md.
- project-status.md.
- Skill phù hợp.
- Current requirements.
- Existing checkpoints.
- Related source.
- git status và git diff.

Không yêu cầu Codex phân tích lại toàn bộ project nếu ngữ cảnh đã đủ.

### Scenario C — New Module Development

Quy trình:

1. Người dùng cung cấp business requirements.
2. AI đọc Project Context.
3. AI kiểm tra Project Status.
4. AI phân tích module dependencies.
5. AI xác định database requirements.
6. AI đối chiếu Common Components.
7. AI xây dựng implementation plan.
8. Người dùng xác nhận các quyết định nghiệp vụ.
9. Codex thực hiện theo phạm vi.
10. Thực hiện regression tests.
11. Cập nhật documentation và project status.

### Scenario D — Existing Module Change

- Xác định module.
- Đọc business documentation.
- Kiểm tra implementation thực tế.
- Kiểm tra dependencies.
- Xác định regression risks.
- Thực hiện minimal changes.
- Cập nhật knowledge base nếu có thay đổi nghiệp vụ hoặc kiến trúc.

### Scenario E — Resume After Usage Limit

- Đọc checkpoint gần nhất.
- Đọc project status.
- Kiểm tra git diff.
- Tiếp tục phần chưa hoàn thành.
- Không lặp lại phần đã có evidence.

## 24. AGENTS.md Review

Review AGENTS.md hiện tại.

Bảo toàn các quy chuẩn đã tồn tại.

Bổ sung hoặc cập nhật hướng dẫn:

- Đọc AI Project Context khi bắt đầu task lớn.
- Đọc Project Status.
- Đọc business documentation liên quan.
- Sử dụng Skill phù hợp.
- Ưu tiên Common Components.
- Sử dụng reference modules.
- Không tự thay đổi kiến trúc.
- Không tự thay đổi schema.
- Không tự triển khai Payroll trước requirements.
- Không ghi dữ liệu test vào runtime.
- Cập nhật documentation khi hoàn thành module hoặc checkpoint.
- Giữ nguyên production safeguards.
- Phân biệt implementation và verification status.

Không biến AGENTS.md thành bản sao toàn bộ Knowledge Base.

Sử dụng relative links đến tài liệu chi tiết.

Không thêm quy chuẩn mâu thuẫn với hướng dẫn hiện tại.

## 25. Skill Review

Kiểm tra Skill cakephp-crud thực tế.

Xác minh đường dẫn.

Review:

- Scope.
- Standard CRUD patterns.
- Business CRUD patterns.
- Module reference.
- Policy reference.
- Common Backend helpers.
- Common Frontend helpers.
- Validation.
- Audit.
- Transactions.
- Testing.
- Documentation requirements.

Chỉ cập nhật tài liệu Skill nếu cần đồng bộ với các quy chuẩn đã được người dùng xác nhận.

Không tự tạo Skill mới trùng lặp.

Không thay đổi runtime scripts hoặc source code thông qua Skill Review.

Không đưa toàn bộ Project Context vào Skill.

## 26. Knowledge Maintenance Policy

Thiết lập quy trình cập nhật Knowledge Base sau mỗi Phase hoặc module mới.

Sau khi hoàn thành một module:

- Cập nhật Module Inventory.
- Cập nhật Module Dependencies nếu thay đổi.
- Cập nhật Business Documentation.
- Cập nhật Permission Mapping nếu liên quan.
- Cập nhật Screen Inventory nếu liên quan.
- Cập nhật Test Coverage.
- Cập nhật Technical Backlog.
- Cập nhật Project Status.
- Cập nhật Development Roadmap.

Nếu thay đổi kiến trúc:

- Cập nhật Architecture Documentation.
- Cập nhật Architecture Decision Records.
- Cập nhật AI Project Context nếu cần.

Nếu thay đổi Common Components:

- Cập nhật Development Standards.
- Cập nhật Common Component Inventory.
- Cập nhật Skill nếu cần.
- Ghi nhận consumers bị ảnh hưởng.

Nếu chỉ sửa lỗi nhỏ:

- Không bắt buộc cập nhật toàn bộ Knowledge Base.
- Chỉ cập nhật tài liệu liên quan.

Prompt Archive lưu yêu cầu lịch sử.

Project Status phản ánh trạng thái hiện tại.

Không sử dụng Prompt Archive thay Project Status.

## 27. Checkpoint 16.10.G — Documentation Security Review

Kiểm tra toàn bộ tài liệu mới và tài liệu được cập nhật.

Không lưu:

- Database passwords.
- Database connection strings chứa credentials.
- API tokens.
- SSH private keys.
- Application security salt.
- Session secrets.
- Password hashes thực tế.
- Employee personal data.
- Bank account information thực tế.
- Salary information thực tế.
- Attendance records cá nhân thực tế.
- Sensitive screenshots.
- Production backup data.

Nếu phát hiện thông tin nhạy cảm đã tồn tại:

- Chỉ báo cáo loại thông tin và vị trí.
- Không hiển thị giá trị secret.
- Không tự xoay vòng credentials.
- Không rewrite Git history.
- Không xóa lịch sử hoặc dữ liệu người dùng khi chưa được phê duyệt.
- Đánh dấu các file cần xử lý trước khi commit hoặc chia sẻ cho AI.

Các ví dụ phải sử dụng synthetic data hoặc placeholders.

Không sao chép database dump vào AI Handover documents.

## 28. Documentation Consistency Verification

Kiểm tra:

- Markdown links.
- Relative file paths.
- Source file references.
- Class names.
- Method names.
- Table names.
- Permission codes.
- Module names.
- Phase IDs.
- Status values.
- Technology versions.
- Architecture decisions.
- Business rules.
- Release Blockers.
- Current project status.

Đối chiếu với source và reports hiện tại.

Không tạo class hoặc method references không tồn tại.

Không tự khẳng định test đã PASS nếu không có evidence.

Kiểm tra tài liệu không mâu thuẫn với:

- AGENTS.md.
- Skill cakephp-crud.
- Requirements.
- Actual implementation.
- Database schema.
- Verification reports.
- Release Candidate report.

Nếu có mâu thuẫn chưa thể giải quyết, ghi rõ NEEDS_VERIFICATION hoặc NEEDS_BUSINESS_CONFIRMATION.

## 29. AI Handover Verification

Thực hiện một bài kiểm tra bàn giao kiến thức.

Giả lập tình huống AI mới chỉ được cung cấp:

- ai-project-context.md.
- project-status.md.
- AGENTS.md.
- docs/handover/README.md.

Kiểm tra bộ tài liệu có giúp AI xác định được:

- Dự án đang làm gì.
- Stack đang sử dụng.
- Source structure.
- Database architecture.
- Quy chuẩn CRUD.
- Common Components.
- Module references.
- Permission architecture.
- Quy chuẩn giao diện.
- Các nghiệp vụ chính.
- Attendance pipeline.
- Các quyết định an toàn.
- Các Phase đã thực hiện.
- Các blocker còn tồn tại.
- Công việc tiếp theo.

Không yêu cầu AI phải suy đoán toàn bộ chi tiết nghiệp vụ chỉ từ summary.

AI phải biết đọc tài liệu và source nào khi cần thêm chi tiết.

Nếu thông tin chưa đủ, bổ sung links hoặc summary cần thiết.

Không phát triển thử Payroll để kiểm chứng handover.

Không tạo module mới.

## 30. Payroll Handover Preparation

Chuẩn bị thông tin nền tảng phục vụ Phase 17.

Tổng hợp links đến:

- Employees.
- WorkHistories.
- Contracts.
- AppendixContracts.
- SalaryRanks.
- SalaryRankDetails.
- Currencies.
- LeaveDays.
- Overtimes.
- Duty.
- Post-duty.
- Workdays.
- Attendances.
- Permission architecture.
- Common UI components.
- Database integrity reports.
- Attendance business acceptance reports.
- Payroll source data readiness.

Ghi rõ:

- Nguồn dữ liệu đã xác minh.
- Nguồn dữ liệu chưa xác minh.
- Known limitations.
- Remaining production blockers.
- Pending business decisions.

Không tự xác định các nguồn trên đều bắt buộc đối với Payroll.

Không tạo công thức tính lương.

Không thiết kế database Payroll.

Không tạo Payroll Services.

Không tạo Payroll Controllers.

Không tạo Payroll Permissions.

Không triển khai Payroll workflow.

Phase 17 chỉ bắt đầu sau khi người dùng hoàn thành phân tích và cung cấp business requirements.

## 31. Documentation Deliverables

Tạo hoặc cập nhật các tài liệu chính:

### Architecture

- docs/architecture/system-overview.md.
- docs/architecture/system-architecture.md.
- docs/architecture/database-architecture.md.
- docs/architecture/module-architecture.md.

### Prompt Archive

- docs/prompts/README.md.
- docs/prompts/prompt-phase-hrm-v2.md nếu nội dung thực tế đã được cung cấp.

### AI Handover

- docs/handover/README.md.
- docs/handover/ai-project-context.md.
- docs/handover/project-status.md.
- docs/handover/architecture-decisions.md.
- docs/handover/development-roadmap.md.

### Phase Report

- docs/migration/phase-16-10-project-knowledge-base-review.md.
- docs/migration/phase-16-final-summary.md.
- docs/migration/phase-17-readiness-review.md.

Cập nhật khi cần:

- AGENTS.md.
- README.md.
- Skill documentation.
- docs/migration/module-inventory.md.
- docs/migration/module-dependencies.md.
- docs/migration/migration-progress.md.
- docs/migration/phase-16-checkpoints.md.
- docs/migration/technical-backlog.md.
- Các tài liệu development và business liên quan.

Không tạo tài liệu trùng lặp nếu đã có tài liệu tương đương.

## 32. Execution Strategy

Thực hiện tuần tự:

### 16.10.A — Context Recovery

- Review Phase 16.9.
- Git state.
- Documentation inventory.
- Identify outdated or missing documentation.
- Recover accepted decisions.

### 16.10.B — Architecture Knowledge

- System overview.
- System architecture.
- Database architecture.
- Module architecture.

### 16.10.C — Development Knowledge

- Coding standards.
- Common Backend Components.
- Common Frontend Components.
- Permission architecture.
- Reference modules.

### 16.10.D — Business Knowledge

- Business documentation.
- Module inventory.
- Module dependencies.
- Attendance knowledge.
- Architecture Decision Records.

### 16.10.E — Prompt Archive

- Preserve existing prompts.
- Create Prompt Index.
- Identify superseded requirements.
- Link implementation and verification reports.

### 16.10.F — AI Handover

- AI Project Context.
- Project Status.
- Development Roadmap.
- AI Handover Guide.
- AGENTS.md review.
- Skill review.
- Knowledge Maintenance Policy.
- Payroll handover preparation.

### 16.10.G — Final Verification

- Documentation security.
- Documentation consistency.
- Source reference verification.
- AI Handover Verification.
- Final Phase 16 summary.
- Phase 17 readiness.
- Final Report.

Cập nhật checkpoint sau mỗi nhóm.

Không thực hiện lại checkpoint đã có evidence.

Nếu gặp Usage Limit, tiếp tục từ checkpoint gần nhất.

Hạn chế nhiều subagents chạy song song.

## 33. Strict Constraints

- Không sửa HRM V1.
- Không sửa Application Starter.
- Không thực hiện lại toàn bộ các Phase trước.
- Không phát triển module mới.
- Không sửa Controller nghiệp vụ.
- Không sửa Table hoặc Entity nghiệp vụ.
- Không sửa Service nghiệp vụ.
- Không sửa Policy implementation.
- Không sửa Command.
- Không sửa Templates.
- Không sửa JavaScript application code.
- Không sửa CSS.
- Không redesign giao diện.
- Không thay đổi SweetAlert2.
- Không thay đổi Authentication hoặc Authorization.
- Không thay đổi thuật toán tính công.
- Không thay đổi business rules.
- Không thay đổi precision hoặc rounding.
- Không thay đổi database schema.
- Không import lại database.
- Không chạy SQL patches.
- Không tự tạo index.
- Không tự cấp quyền.
- Không ghi dữ liệu vào hrm.
- Không chạy Workday Analysis thật.
- Không chạy CalculateAttendance thật.
- Không mở khóa ghi đè bảng công.
- Không chạy Scheduler.
- Không chạy SQL Server synchronization thật.
- Không thực hiện Production Deployment.
- Không nâng cấp dependencies.
- Không refactor source code.
- Không xóa lịch sử Prompt.
- Không tự viết lại lịch sử phát triển.
- Không lưu credentials hoặc dữ liệu cá nhân thật.
- Không tự tuyên bố Production Ready.
- Không tự phê duyệt Release Blockers.
- Không tự commit.
- Không tự tạo Git Tag.
- Không tự push.
- Không triển khai Phase 17.
- Không triển khai Payroll.

Chỉ được phép tạo hoặc cập nhật tài liệu Markdown, hướng dẫn AI và documentation metadata phù hợp.

Nếu phát hiện source bugs, chỉ ghi technical backlog.

Không sửa runtime source code trong Phase này.

## 34. Final Acceptance Criteria

Phase 16.10 được xem là hoàn thành khi:

- Project Knowledge Base đã được chuẩn hóa.
- Kiến trúc hệ thống được mô tả đúng source.
- Quy chuẩn lập trình được xác định rõ ràng.
- Common Components được tài liệu hóa.
- Business Knowledge có cấu trúc.
- Module Inventory đầy đủ trong phạm vi đã xác minh.
- Architecture Decisions được ghi nhận.
- Prompt Archive được bảo toàn.
- AI Project Context đã được tạo.
- Project Status phản ánh trạng thái thực tế.
- Development Roadmap được cập nhật.
- AI Handover Guide có hướng dẫn rõ ràng.
- AGENTS.md và Skill documentation không mâu thuẫn.
- Các tài liệu quan trọng không chứa secrets hoặc dữ liệu thật.
- Documentation links và source references đã được kiểm tra.
- Release Blockers không bị che giấu.
- Production restrictions được bảo toàn.
- Không có runtime source changes.
- Không có database changes.
- Phase 17 chưa được triển khai.

Nếu Prompt Archive chưa được người dùng cung cấp đầy đủ, ghi rõ limitation và hướng dẫn bổ sung.

Không coi việc thiếu Prompt Archive là lý do để tự tái dựng lịch sử giả định.

## 35. Final Report

Báo cáo theo các nhóm:

### A. Project Knowledge Base

- Tổng số tài liệu đã review.
- Tài liệu mới.
- Tài liệu được cập nhật.
- Tài liệu historical.
- Tài liệu superseded.
- Documentation gaps.

### B. Architecture Documentation

- System Architecture.
- Database Architecture.
- Module Architecture.
- Source references.
- Known limitations.

### C. Development Standards

- Backend standards.
- Frontend standards.
- Common Components.
- Permission standards.
- Security standards.
- Performance standards.
- Reference modules.

### D. Business Knowledge

- Documented modules.
- Business rules.
- Attendance architecture.
- Historical data handling.
- Pending business decisions.

### E. Architecture Decisions

- Accepted decisions.
- Proposed decisions.
- Superseded decisions.
- Pending approvals.

### F. Prompt Archive

- File location.
- Archive availability.
- Phase coverage.
- Missing prompts.
- Historical preservation status.

### G. AI Handover

- AI Project Context.
- Project Status.
- Development Roadmap.
- Handover Guide.
- AGENTS.md updates.
- Skill documentation updates.

### H. Documentation Verification

- Link verification.
- Source reference verification.
- Consistency checks.
- Security checks.
- Remaining limitations.

### I. Final Project Status

- Implementation status.
- Verification status.
- Manual UAT status.
- Release Candidate status.
- Production readiness.
- Production write readiness.
- Remaining P0/P1/P2/P3 findings.
- Release Blockers.
- Pending approvals.

### J. Phase 17 Readiness

- Available technical foundation.
- Available business documentation.
- Verified data sources.
- Unverified data sources.
- Pending business decisions.
- Payroll requirements status.

### K. Final Changes

- Files created.
- Files modified.
- Runtime source changes: NONE nếu đúng thực tế.
- Database schema changes: NONE.
- Runtime database changes: NONE.
- Production deployment: NOT_EXECUTED.
- Payroll implementation: NOT_STARTED.
- Git commit/tag/push: NOT_EXECUTED.

### L. Developer Handover Instructions

Liệt kê chính xác:

- Hai file cần cung cấp khi bắt đầu ChatGPT conversation mới.
- Các tài liệu bổ sung khi phát triển module phức tạp.
- Cách bắt đầu Codex session mới.
- Cách cập nhật Knowledge Base sau mỗi Phase.
- Công việc người dùng cần thực hiện trước Phase 17.

Trạng thái kết thúc:

PROJECT_KNOWLEDGE_BASE_COMPLETE nếu đáp ứng tiêu chí thực tế.

AI_HANDOVER_READY nếu tài liệu đủ khả năng bàn giao.

PHASE_16_DOCUMENTATION_COMPLETE nếu các deliverables đã hoàn thành.

PHASE_17_WAITING_FOR_BUSINESS_REQUIREMENTS.

Không tự tuyên bố Production Ready.

Không tự đánh dấu User Acceptance hoàn thành.

Dừng lại sau Phase 16.10.

Không tự chuyển sang Phase 17.

Chờ người dùng cung cấp nghiệp vụ Payroll.

Không tự chuyển sang Phase 16.10 hoặc Phase 17.

========================================
Phase 17 — Payroll Management đang phân tích thêm chưa thực hiện

## Attendance Enhancement — Employee Exceptions & Holiday Management · 16/12/2026

Yêu cầu bổ sung quản lý thai kỳ, thai sản, công tác và ngày lễ theo schema hiện hữu, giữ thứ tự xử lý Workday và Attendance, kiểm quyền, bảo vệ kỳ có dữ liệu và kiểm thử preview riêng từng module. [Kết quả AE.1–AE.7](../migration/attendance-inputs-review.md) ghi phạm vi đã triển khai, bằng chứng và giới hạn. Dừng tại AE. Không mở Phase 17.

## 17/12/2026 · RP.1–RP.7 · IMPLEMENTED / UAT_PENDING

Reporting Foundation & Attendance Timesheet Report cùng yêu cầu chuẩn hóa Excel. Báo cáo chỉ đọc kết quả đã tính, theo kỳ và đơn vị lịch sử, dùng chung service cho web và xuất PhpSpreadsheet, bảo toàn công trực, đối chiếu 48 ký hiệu và cảnh báo dữ liệu thiếu. [Phạm vi, kết quả và UAT](../testing/attendance-timesheet-report.md). Dừng tại RP.

## 18/12/2026 · RP · Ký hiệu ngày nghỉ

Nền 8f15013. Hiển thị mã từ danh mục loại nghỉ, đối soát đơn đã duyệt với kết quả công trên Web và XLSX. [Quy tắc](../business/attendance-timesheet-report.md) và [kiểm thử](../testing/attendance-timesheet-report.md).
