# CakePHP Application Starter

## 1. Mục tiêu

Xây dựng nền tảng phần mềm quản lý dùng chung, độc lập nghiệp vụ, dựa trên source WMS đã chuẩn hóa.

Starter được sử dụng để khởi tạo các ứng dụng HRM, WMS, CRM, quản lý tài sản, quản lý công việc và các phần mềm quản lý khác.

## 2. Technology Stack

- CakePHP 5.
- PHP 8.2.
- MySQL/MariaDB.
- Bootstrap 4 Pcoded.
- jQuery.
- Axios.
- jqxWidgets.
- Moment.js.
- PNotify.

Giữ nguyên phiên bản dependencies hiện tại. Không tự nâng cấp framework hoặc thư viện.

## 3. System Modules

Giữ lại và kiểm thử các chức năng hiện có:

- Authentication.
- Dashboard.
- Users.
- Roles.
- Permissions.
- RolePermissions.
- UserPermissions nếu đã có.
- Quản lý thông tin tài khoản nếu đã có.

Không bắt buộc phát triển thêm chức năng quản trị ngoài phạm vi hiện tại.

## 4. Backend Core

Tái sử dụng và chuẩn hóa:

- Application.php.
- AppController.
- ErrorController.
- BasePolicy.
- CrudTablePolicy.
- PermissionService.
- ApiProblemException.
- ApiErrorMiddleware.
- JSON Response.
- Validation Helpers.
- Audit Helpers.
- Authentication và Authorization.

Không tạo BaseCrudController nếu chưa có nhu cầu thực tế.

## 5. Frontend Core

Giữ nguyên và tái sử dụng:

- JqxCommon.
- FormCommon.
- FormSearch.
- GridCommon.
- GridLayout.
- CrudCommon.
- CrudUI.
- Axios Configuration.
- Notify Common.
- Common CSS.
- Design System.
- Common Elements.
- Layout.

Không viết lại thư viện đang hoạt động nếu không có lý do kỹ thuật.

## 6. Application Configuration

Tổng quát hóa cấu hình:

- Tên ứng dụng.
- Tên viết tắt.
- Mô tả ứng dụng.
- Phiên bản.
- Logo.
- Favicon.
- Database.
- Session.
- Cache.
- Security Salt.
- Timezone.
- Logging.

Không hardcode WMS trong các thành phần Core.

Mỗi ứng dụng phải có cấu hình và database độc lập.

## 7. Demo CRUD Module

Xây dựng DemoCategories làm module CRUD mẫu tổng quát.

Tên bảng: demo_categories.

Các field:

- id.
- code.
- name.
- description.
- order_no.
- is_active.
- created_by.
- modified_by.
- created.
- modified.
- is_deleted.

Chức năng:

- Danh sách.
- Tìm kiếm theo mã và tên.
- Lọc trạng thái.
- Xem chi tiết.
- Thêm mới.
- Cập nhật.
- Xóa mềm.
- Kiểm tra trùng mã.
- Phân quyền CRUD.

DemoCategories là module tham chiếu cho CRUD một bảng.

## 8. Database Initialization

Starter phải có khả năng khởi tạo trên database rỗng.

Chuẩn hóa schema các bảng quản trị hệ thống, permission và dữ liệu mẫu.

Ưu tiên sử dụng cơ chế migration hoặc SQL hiện có của dự án.

Không chứa dữ liệu nghiệp vụ WMS, tài khoản thật, mật khẩu cố định hoặc thông tin nhạy cảm.

Có quy trình tạo tài khoản quản trị ban đầu an toàn.

## 9. Codex Standard

- Tổng quát hóa AGENTS.md.
- Dùng skill cakephp-crud cho CRUD theo mẫu Starter.
- Sử dụng DemoCategories làm module CRUD tham chiếu.
- Cập nhật tài liệu development.
- Tạo requirements template.
- Tạo tài liệu hướng dẫn cài đặt.
- Tạo tài liệu hướng dẫn khởi tạo ứng dụng mới.

## 10. Loại bỏ nghiệp vụ WMS

Sau khi DemoCategories được kiểm thử thành công, loại bỏ các module nghiệp vụ WMS không thuộc Starter.

Kiểm tra dependencies trước khi loại bỏ Controller, Model, Policy, Templates, JavaScript, CSS, Menu, Routes, Permissions, Database Scripts và Tests liên quan.

Không làm ảnh hưởng source WMS gốc.

## 11. Security

- Không chứa secrets.
- Không chứa dữ liệu thật.
- Không chứa thông tin kết nối hệ thống nội bộ.
- Không sử dụng chung session hoặc database giữa các ứng dụng.
- Kiểm tra Authentication, Authorization và CSRF.
- Không lộ SQL hoặc stack trace trong production.
- Kiểm tra giấy phép các thư viện và tài nguyên giao diện trước khi tái sử dụng cho sản phẩm khác.

## 12. Acceptance Criteria

- Cài đặt Composer thành công.
- Khởi tạo được trên database rỗng.
- Đăng nhập và đăng xuất thành công.
- Users, Roles, Permissions hoạt động.
- DemoCategories CRUD hoạt động.
- Backend và Frontend Core hoạt động.
- Phân quyền và validation đúng.
- API Error Handling hoạt động.
- Không phụ thuộc database hoặc source WMS.
- Có tài liệu khởi tạo ứng dụng mới.
- Có AGENTS.md và Skill tổng quát.
- Có kết quả kiểm thử rõ ràng.

## 13. Constraints

Chỉ chỉnh sửa source cakephp-app-starter.

Không chỉnh sửa WMS gốc hoặc HRM cũ.

Không tự chạy SQL, migration, commit hoặc push.

Không tự thay đổi schema và nghiệp vụ chưa được xác nhận.

Không đánh dấu PASS cho trường hợp chưa thực sự kiểm thử.
