---
name: cakephp-crud
description: Tạo, sửa hoặc review module CRUD CakePHP trong Application Starter. Dùng khi cần schema, Table/Entity, Policy, API, tìm kiếm, grid hoặc modal theo mẫu DemoCategories.
---

# CRUD với CakePHP Application Starter

Đọc `AGENTS.md`, đặc tả module và [mẫu yêu cầu](../../../docs/requirements/crud-template.md). Đối chiếu DemoCategories khi thiết kế CRUD một bảng. Users là mẫu riêng cho quản trị tài khoản.

1. Chốt schema, scope bản ghi, quyền, unique, quy tắc xóa và concurrency theo nghiệp vụ. Dùng [mẫu module](../../../docs/development/module-pattern.md) để tra vị trí file.
2. Đặt validation, rules và finder trong Table. Controller giữ allowlist, kiểm tra method và authorize từng action qua Policy. Tái sử dụng AppController và CrudTablePolicy. Đọc [chuẩn controller](../../../docs/development/controller-standard.md) và [hợp đồng lỗi API](../../../docs/development/api-error-integration.md) khi đổi action JSON.
3. Sinh URL bằng Router. Dùng các phần tử chung, FormCommon, FormSearch, GridCommon, GridLayout, CrudCommon và CrudUI. Đọc [mẫu giao diện](../../../docs/development/crud-ui-pattern.md) trước khi thêm widget hoặc renderer.
4. Đăng ký menu, mã quyền và opt-in trong cấu hình đã xác minh. Giữ script schema/seed tách khỏi việc cấp role và thực thi database.
5. Dùng [checklist nghiệm thu](../../../docs/development/starter-acceptance.md) để kiểm tra quyền, lỗi API, lọc giá trị 0, audit, xóa mềm và thao tác UI. Phân biệt kết quả mock, database và trình duyệt.
