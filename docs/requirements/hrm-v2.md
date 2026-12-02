# HRM V2 — Project Requirements

## Mục tiêu
Chuyển đổi HRM cũ sang CakePHP Application Starter v1.0.0, bảo toàn nghiệp vụ nhân sự và chấm công, sau đó phát triển tiền lương. Không xây dựng Shared Core Plugin hay Composer Package mới.

## Source và môi trường
- Đích được chỉnh sửa: `C:\xampp8_2\htdocs\hrm-v2`.
- Tham chiếu chỉ đọc: `C:\xampp8_2\htdocs\hrm` (đường dẫn giả định, xác minh trước khi chạy).
- Starter tham chiếu: `C:\xampp8_2\htdocs\cakephp-app-starter`.
- Database đề xuất: `hrm_v2_dev`, tách biệt với database cũ.
- Giữ dependencies, PHP 8.2, CakePHP 5 và frontend stack của Starter; kiểm tra composer.lock thực tế.

## Quy chuẩn
Đọc AGENTS.md, skill cakephp-crud, docs/development và DemoCategories. Tái sử dụng AppController, Policy, PermissionService, API Error Handling, FormCommon, FormSearch, GridCommon, GridLayout, JqxCommon, CrudCommon, CrudUI, Common Elements và Design System. Không tạo Common trùng lặp. Mỗi module có requirements riêng trích xuất từ source cũ, ghi rõ điểm chưa xác nhận.

HRM V1 là nguồn nghiệp vụ, dữ liệu và công thức. Starter là chuẩn kiến trúc, Authentication/Authorization, API, Common, UI và layout. Mỗi module quản lý độc lập có trang, Controller, Table/Entity, Policy, routes, permissions, template, JS, menu, requirements và test cases riêng. Danh mục đơn giản phải dùng một trang quản lý và Bootstrap Modal chung cho thêm/sửa. Tab chỉ phân chia dữ liệu của cùng một đối tượng. Giữ Full-page cho hồ sơ nhân viên, Master–Detail cho hợp đồng và phụ lục, màn hình lịch và xử lý phù hợp với từng nghiệp vụ. [Quy chuẩn UI HRM V2](../development/hrm-ui-standard.md) · [Mapping](../migration/screen-mapping.md)

## Phạm vi dự kiến (cần xác minh từ source)
- System: Users, Roles, Permissions, liên kết Users–Employees.
- Danh mục: dân tộc, tôn giáo, trình độ, khu vực, phòng ban, địa chỉ.
- Nhân sự: Employees, Contracts, phụ lục, khen thưởng, kỷ luật, cơ cấu tổ chức.
- Chấm công: ký hiệu công, ca làm, lịch làm, phân ca, nghỉ phép, tăng ca, logs, tính công và đồng bộ.
- Tiền lương: phát triển sau nghiệm thu chấm công; chưa tự thiết kế công thức.

## Các phase
0. Khởi tạo repository, Composer, workspace.
1. Phân tích source cũ và Starter, lập inventory module/màn hình, mapping quyền, so sánh schema, đặc tả từng module, quy chuẩn UI, tài liệu nghiệp vụ, kế hoạch và tiến độ. Dừng để review trước khi tiếp tục chuyển đổi.
2. Cấu hình nhận diện HRM, menu, môi trường, tài liệu; giữ Core.
3. Chuẩn bị schema/migrations và hướng dẫn khởi tạo database riêng. Không tự chạy.
4. Chuyển Ethnics trước, nghiệm thu làm mẫu CRUD, sau đó các danh mục theo dependencies.
5. Chuyển quản lý nhân sự và hợp đồng; xây dựng mẫu form nhiều tab nếu cần.
6. Chuyển chấm công, Service và Command; bảo toàn thuật toán, tạo regression fixtures dữ liệu giả lập, đối chiếu kết quả trước/sau.
7. Kiểm thử hồi quy nghiệp vụ, quyền, bảo mật và hiệu năng.
8. Đặc tả và phát triển tiền lương sau khi được duyệt.
9. Nghiệm thu triển khai.

## Database và bảo mật
So sánh schema System Core và HRM cũ; giữ ID và quan hệ nghiệp vụ, không tự đổi tên cột hoặc bảng. Kiểm tra Users–Employees, quyền theo phạm vi, dữ liệu nhạy cảm, audit, soft delete, unique indexes và quy tắc xóa. Không đưa dữ liệu nhân viên thật, mật khẩu, token, salt hoặc kết nối nội bộ vào Git. Không bật scheduler/command đồng bộ trong môi trường mới khi chưa được phép.

## Tiêu chí nghiệm thu
- Starter chạy độc lập với cấu hình và database HRM riêng.
- CRUD, validation, audit, quyền backend/frontend và API errors đúng quy chuẩn.
- Nghiệp vụ cũ được bảo toàn, khác biệt được ghi nhận và duyệt.
- Kết quả tính công đối chiếu bằng fixtures, bao gồm các trường hợp biên.
- Mỗi phase ghi PASS, FAIL hoặc NOT TESTED dựa trên kiểm thử thực tế.
- Git diff chỉ chứa thay đổi trong phạm vi đã duyệt.

## Giới hạn
Không chỉnh sửa HRM cũ, WMS hoặc Starter. Không kết nối database production, tự chạy SQL/migration, bật đồng bộ, commit/push hoặc nâng cấp dependencies. Không tự suy đoán schema, quyền, thuật toán hoặc dữ liệu thiếu. Phase 1 chỉ phân tích và tạo tài liệu. Ghi tiến độ vào docs/migration/migration-progress.md để tiếp tục khi bị gián đoạn.
