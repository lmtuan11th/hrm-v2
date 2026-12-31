# ESS 02 — Hồ sơ cá nhân

31/12/2026 · Nền Git `692337b` · Đã triển khai, chờ nghiệm thu. [ESS 01](phase-01.md) · [Roadmap](roadmap.md) · [SQL đăng ký quyền](../../data/ess_phase02_permissions.sql)

## Truy cập

Các route GET dùng session chung của HRM V2. Mỗi request lấy lại liên kết nhân viên qua PortalIdentity. PortalProfilePolicy kiểm tra PortalAccessPolicy và quyền chức năng tương ứng. Menu Hồ sơ cá nhân chỉ hiện các mục được cấp. Các quyền riêng Deny ưu tiên hơn Allow từ vai trò. ADMIN cần được cấp quyền Portal rõ ràng như các tài khoản khác.

| Màn hình | API JSON | Quyền bổ sung cho `portal.access` |
| --- | --- | --- |
| /portal/profile | /portal/profile/summary | `portal.profile.view` |
| /portal/contracts | /portal/contracts/list | `portal.contracts.view` |
| /portal/contracts/details/{id} | /portal/contracts/details/{id}/data | `portal.contracts.view` |

Response cá nhân dùng private, no-store. API trả dữ liệu trong `success`, `data`. Tham số query, body và header đổi nhân viên bị từ chối. ID trên URL chỉ chọn hợp đồng trong phạm vi nhân viên hiện tại. Hợp đồng ngoài phạm vi, đã xóa hoặc không tồn tại cùng trả 404. Phụ lục phải khớp cả employee_id và contract_id của hợp đồng đang xem.

## Nguồn và danh sách trường được phép

| Nhóm | Nguồn | Trường trả về |
| --- | --- | --- |
| personal | PortalIdentity, employees, nationalities | avatar đã kiểm tra, code, employee_name, nick_name, gender, dob, status, nationality |
| contact | employees, countries, provinces, districts, wards | mobile_phone, business_phone, home_phone, business_email, private_email, permanent_address, temporary_address |
| work | employees, work_histories, danh mục công việc, employees cho quản lý | date_employment, date_end_probation, org_structure, location, position, job_title, employee_type, employee_group, direct_supervisor, senior_manager |
| history | work_histories và danh mục theo WorkHistoriesTable | date_effective, date_expiry, rotation, status, work gồm tám tên công việc và quản lý |
| education | employees, educations, graduations | education, graduation |
| qualifications | employee_qualifications, graduations | graduation, subject, academy, grade, year |
| certificates | employee_certificates | code, speciality, place_issue, date_issue, date_expired, is_practicing, expired |
| documents | employee_document_requests, document_requests | name, submitted, tổng hợp document_counts gồm total, submitted, missing |
| insurance | employees | social_ins_no đã che, social_ins_register_date, social_ins_issued_date, social_ins_issued_place, status_book_social, unemployment_ins_register_date |
| Hợp đồng | contracts, contract_types | id dùng cho liên kết chi tiết, contract_no, type, type_name, date_signed, date_start, date_end, duration_month, indefinite, status, appendices |
| Phụ lục | appendix_contracts, app_contract_types | code, type, type_name, date_signed, date_effect, date_end, status |

Tên quản lý chỉ là tên hiển thị. Địa chỉ ghép từ chi tiết và các cấp đúng quan hệ cha–con. Mã BHXH dài hơn bốn ký tự chỉ hiện bốn ký tự cuối. Mã ngắn hơn hoặc bằng bốn ký tự được che toàn bộ. Dữ liệu trống hiển thị dấu gạch ngang. Ngày trên API theo YYYY-MM-DD, giao diện theo dd/mm/yyyy.

Lịch sử sắp theo ngày hiệu lực và ID giảm dần. Dùng finder của WorkHistoriesTable để tính trạng thái, bao gồm ngày hết hiệu lực và ngày nghỉ. Khi có một kỳ hiện hành, lấy công việc từ kỳ đó. Khi thiếu kỳ hiện hành, dùng hồ sơ nhân viên. Nếu nhiều kỳ cùng hiệu lực, bật history_conflict, hiển thị cảnh báo và để trống thông tin phân công hiện tại.

ContractType và AppContractType cung cấp nhãn phân loại. Thời hạn theo duration_month. Hợp đồng Indefinite có ngày hết hạn trống vẫn hiện hành khi đã đến ngày bắt đầu. Hợp đồng có thời hạn thiếu ngày kết thúc hiển thị chưa xác định. Cảnh báo theo day_expire_warning, mặc định 30 ngày theo báo cáo nhân sự. Phụ lục hiển thị theo ngày riêng.

## Cấu hình và nghiệm thu pilot

1. Kiểm tra liên kết tài khoản, trạng thái hoạt động và ngày làm việc theo ESS 01. Đối chiếu metadata với schema tham chiếu và các Table trên môi trường được phép.
2. Review SQL Phase 02 và chạy thủ công khi được duyệt. Script chỉ thêm hai mã còn thiếu vào permissions. Cấp riêng từng quyền cho tài khoản hoặc vai trò pilot active ngoài ADMIN. Giữ portal.access và kiểm tra Deny cá nhân.
3. Đăng nhập và kiểm tra menu. Với quyền hồ sơ, đối chiếu thông tin cá nhân, công việc hiện hành, lịch sử, giấy tờ, chứng chỉ và mã BHXH đã che. Với quyền hợp đồng, mở từng chi tiết và đối chiếu phụ lục.
4. Kiểm tra bằng hai tài khoản pilot. Dùng URL hợp đồng B trong phiên A để xác nhận 404. Thu hồi từng quyền, tải lại trang và gọi API tương ứng để xác nhận 403.

## Tệp triển khai

- Cấu hình và quyền ở `config/routes.php`, `config/api.php`, `config/portal_menu.php`, `data/ess_phase02_permissions.sql`.
- `src/Controller/Portal/PortalController.php` dùng chung kiểm tra request, quyền và menu cho HomeController, MyProfileController, MyContractsController cùng thư mục.
- `src/Model/Entity/PortalProfile.php`, `src/Policy/PortalProfilePolicy.php`, `src/Service/Portal/PortalProfileService.php`. `src/Service/PermissionService.php` dùng chung quy tắc cấp quyền rõ ràng cho các mã portal.*. Truy vấn quyền Core giữ nguyên.
- `templates/layout/portal.php`, `templates/Portal/MyProfile/index.php`, `templates/Portal/MyContracts/index.php` và `details.php`, `templates/element/Portal/fields.php`, `status.php`, `contract.php`, `webroot/css/portal/portal.css`.
- `tests/TestCase/Controller/Portal/PortalTestCase.php` tách fixture SQLite dùng chung từ PortalAccessTest. `PortalProfileTest.php` kiểm tra cả hồ sơ và hợp đồng.
- Tài liệu Phase 02, roadmap và sáu ảnh Chrome trong `docs/ess/`.

## Kiểm thử

PHP 8.2, PHPUnit 10.5.66, SQLite trong bộ nhớ. Chạy `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result`. Toàn bộ suite đạt 684 test, 8.994 assertions. Riêng Portal đạt 16 test, 224 assertions, bao gồm quyền độc lập, ADMIN, Deny, đổi liên kết, khóa tài khoản, dữ liệu NULL, địa chỉ sai cấp, lịch sử chồng lấn, phụ lục sai chủ sở hữu, che BHXH và giới hạn trường trả về. PHP lint đạt 21 tệp. Git diff --check đạt.

Chrome headless kiểm tra HTML do ứng dụng render từ fixture và asset cục bộ. Menu tài khoản, drawer mobile, mục đang chọn và liên kết chi tiết hoạt động. Ảnh dùng dữ liệu thử nghiệm.

| Màn hình | 1440 × 960 | 390 × 844 |
| --- | --- | --- |
| Hồ sơ | [Desktop](phase-02-profile-desktop.png) | [Mobile](phase-02-profile-mobile.png) |
| Danh sách hợp đồng | [Desktop](phase-02-contracts-desktop.png) | [Mobile](phase-02-contracts-mobile.png) |
| Chi tiết hợp đồng | [Desktop](phase-02-details-desktop.png) | [Mobile](phase-02-details-mobile.png) |

## Điểm còn mở

Nguồn giấy tờ có is_submit, chưa có ngày nộp và ngày hết hạn. Tổng hợp theo từng yêu cầu của nhân viên, NULL tính như chưa nộp theo EmployeeDocumentRequestsController. Loại điều chuyển chỉ có job_rotation_type nên hiển thị mã. Chứng chỉ hiển thị mã, chuyên môn, nơi cấp, ngày cấp và hạn theo dữ liệu hiện có. Nếu thiếu cột app_contract_type, dùng tên danh mục phụ lục.

Chưa xác minh database vận hành hoặc tài khoản pilot thực tế. Chưa chạy SQL trên ứng dụng, migration hay schema-proposal.sql. Dừng trước ESS 03.
