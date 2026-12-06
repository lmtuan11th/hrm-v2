# HRM V2 — Hướng dẫn lập trình cho Codex

## Bối cảnh HRM V2
- Với task lớn hoặc phiên Codex mới, đọc [AI Project Context](docs/handover/ai-project-context.md), [Project Status](docs/handover/project-status.md), checkpoint gần nhất và tài liệu nghiệp vụ liên quan. Dùng skill phù hợp, module tham chiếu và Common đã có. [Hướng dẫn bàn giao](docs/handover/README.md)
- Đọc `docs/requirements/hrm-v2.md`, `docs/migration/migration-plan.md` và `docs/migration/migration-progress.md` để xác định phạm vi phase đã duyệt. Phiên bản nền được ghi tại `docs/development/starter-version.md`.
- Chỉ sửa HRM V2. Đối chiếu HRM V1 để xác minh nghiệp vụ, schema, quy trình và thuật toán. Đối chiếu Application Starter v1.0.0 để xác minh Core, kiến trúc, Common và Design System. Giữ DemoCategories và skill `cakephp-crud`. Dùng cấu hình nhận diện và menu của app khi tùy biến nền.
- Chiến lược database là `EXISTING_DATABASE_REUSE`. V2 dùng `hrm` hiện có của V1, giữ dữ liệu và schema. Instance riêng `hrm_v2_dev`, cookie `HRM_V2_SESSION`, CSRF/cache/log riêng, timezone App `Asia/Ho_Chi_Minh` và cổng 8081. Kiểm host/port local, driver, DSN và database hiệu lực trước khi truy cập. Phase 3.4 chỉ SELECT/SHOW/metadata trên đích local đã xác nhận. Test ghi dùng `hrm_v2_test` hoặc datasource độc lập được duyệt. Mọi DDL/patch hoặc mở ghi dùng chung cần backup, báo cáo ảnh hưởng và phê duyệt theo môi trường. [Quyết định](docs/migration/database-reuse-decision.md)
- Chỉ mở menu cho module đã có Controller/action trong V2 và có mã quyền đã đối chiếu với Policy. Dùng inventory để chuẩn bị thứ tự mở module. Users là tài khoản đăng nhập, Employees là hồ sơ nhân sự. Giữ `users.employee_id` và giá trị hiện tại. Chỉ mở gán/gỡ khi quyền, vòng đời và ánh xạ đã duyệt. DemoCategories chỉ hiện khi bảng và mã quyền tồn tại và module được bật.
- Duyệt lookup theo consumer, schema và quyền record/field. Chỉ đăng ký type khi Table đích có thật. Giữ nguyên mã enum và default đã xác minh. Khi port trực/chấm công, giữ hai khóa độc lập `HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` mặc định false. Xem `docs/development/hrm-menu-structure.md`, `option-service-plan.md` và `business-configuration.md`.
- Giữ hành vi chấm công hiện có bằng bộ fixture và kết quả đối chiếu của hai bước Workday và Attendance trước khi port. Ghi kết quả kiểm tra và khác biệt đã được duyệt vào tiến độ migration.

## Phạm vi
- Starter dùng CakePHP 5, PHP, MySQL/MariaDB, jQuery, Axios, jqxWidgets và Pcoded. Xác minh phiên bản thực tế trong composer.json và layout trước khi thay đổi.
- Đọc yêu cầu, source liên quan, schema/migration, routes, Table, Entity, Policy và AppController hiện có trước khi sửa. Không suy đoán cột, API hoặc quyền chưa xác minh.
- Ethnics đã được người dùng nghiệm thu giao diện và là mẫu CRUD danh mục nhân sự. DemoCategories là mẫu Core để đối chiếu Starter. Users là mẫu quản trị tài khoản. Nghiệp vụ nhiều bảng, quy trình và báo cáo cần đặc tả riêng. [Reference CRUD](docs/development/hrm-crud-reference.md)
- Khi tạo/sửa CRUD, đọc `.agents/skills/cakephp-crud/SKILL.md` và `docs/development/module-pattern.md`, `controller-standard.md`, `crud-ui-pattern.md`, `api-error-integration.md`, `starter-acceptance.md` trong docs/development. Nếu file mẫu hoặc Common chưa có, báo thiếu thay vì tự phát minh API thay thế.

## Cấu trúc và tái sử dụng
- Controller: `src/Controller/`; Table/Entity: `src/Model/Table/`, `src/Model/Entity/`; Policy theo cấu trúc thực tế. Service ở `src/Service/` khi nghiệp vụ phức tạp hoặc dùng lại; không tạo tầng trung gian vô ích.
- View: `templates/<Module>/index.php`; element: `templates/element/<Module>/search.php`, `form.php`; CRUD danh mục dùng `templates/element/common/{page_header,crud_toolbar,search_panel,grid_container,modal_form}.php` theo DemoCategories; module cũ có thể dùng admin/crud_modal, đọc hợp đồng element trước.
- JS riêng: `webroot/js/modules/<module>.js`; CSS riêng theo convention hiện có; menu `config/menu.php`.
- Đọc `webroot/js/common/jqx-common.js`, `form.js`, `grid-common.js`, `grid-layout.js`, `crud.js` trước khi tạo chức năng tương tự. Không tạo helper trùng. Không thay đổi Common, API, schema hoặc module ngoài phạm vi nếu không cần; nếu cần thay đổi có tác động toàn hệ thống, trình bày trước để duyệt.
- Giữ thứ tự tải Common ở `templates/layout/default.php`. Không thêm framework, CDN hoặc production dependency khi chưa được đồng ý.

## Frontend
- Mỗi module quản lý độc lập có trang, Controller, Table/Entity phù hợp schema, Policy, routes, permissions, template, JS, menu, requirements và test cases riêng. Chỉ dùng tab cho thông tin thuộc cùng đối tượng nghiệp vụ. Danh mục đơn giản phải thêm/sửa qua cùng Bootstrap Modal theo DemoCategories. Áp dụng [quy chuẩn UI HRM V2](docs/development/hrm-ui-standard.md) cho profile, master–detail, cây, lịch, báo cáo và luồng xử lý.
- JS module dùng IIFE, `'use strict'`, khai báo const/let, async/await cho Axios. Hạn chế biến global; dùng delegation cho nút trên jqxGrid.
- HTML native dùng `name` theo field backend; jqx dùng `id`, `data-field`, `data-control`. Không tạo input hidden chỉ để đồng bộ jqx. Khởi tạo widget và nạp options trước khi set dữ liệu.
- Search: form thật, submit, nút reset `type="button" data-action="reset-search"`, dùng `FormSearch.bind` và `FormSearch.getData`. Không lấy từng ID, không bắt Enter riêng.
- Form thêm/sửa: `FormCommon.getData`, `setData`, `clear`, `reset`; container không lồng form; giữ đúng semantics disabled/readonly, null, 0, mảng, mật khẩu không trim.
- Dùng CrudUI và `webroot/css/common/crud-ui.css` theo DemoCategories; không tạo design system khác.
- Full-page và tab dùng padding card/content theo quy chuẩn HRM, thường 16–24px. Kiểm chiều cao control và chiều rộng đúng cột khi responsive. Với tiền tệ theo khoản, bố trí amount và dropdown cùng hàng, giữ ID lịch sử và precision của chuỗi tiền theo schema. [Chuẩn UI](docs/development/hrm-ui-standard.md)
- Grid: `GridCommon.create`, `grid.load`, `GridCommon.numberColumn`, `GridCommon.textCell`, layout qua GridLayout. Chỉ dùng cơ chế client paging này cho tập dữ liệu phù hợp; không giả định có server paging.
- Màn hình mới đặt cột Thao tác đầu grid, ghim khi cần và dùng renderer quyền của CrudUI. Filter dùng hàng Bootstrap như Ethnics, 3–4 cột trên desktop rộng, co theo màn hình. Dùng placeholder tiếng Việt, JqxCommon cho dropdown và ngày, giữ NULL và giờ DATETIME theo nghiệp vụ. Dùng Common Tree Dropdown cho đơn vị, multi có Check All và cascade, single bind một ID.
- Lưu: `CrudCommon.withButton` chống gửi lặp, `showSuccess`, `showWarning`, `showError` trực tiếp; không tạo showXxxApiError. Ưu tiên message backend với fallback cụ thể. Không chèn dữ liệu DB chưa escape vào HTML.
- Cơ chế mapping cũ của JqxCommon vẫn giữ tương thích; không dùng cho module mới nếu FormCommon đáp ứng.

## Backend và database
- Bắt buộc dùng quy chuẩn `docs/development/controller-standard.md`: authorize index/view/add/edit/delete (không create/update); permission code `.view/.create/.edit/.delete`. Policy CRUD kế thừa CrudTablePolicy và khai báo prefix; không viết lại check PermissionService. `getCrudPermissions()` cho UI.
- Tái sử dụng AppController: setJsonResponse, currentUserId, getCrudPermissions, isValidIntegerId, getStringQueryFilters, normalizeTextFields, applyAuditFields, setEntityErrorResponse, getFirstValidationError, findMysqlDuplicateKey, parseDate. Không lạm dụng helper text cho nullable/password; audit helper chỉ cho schema phù hợp. Không tạo BaseCrudController cho CRUD thông thường.
- Controller whitelist input/output; không serialize cả Entity tùy tiện; không nhận id/audit/is_deleted từ client. PUT partial update, từ chối edit không có field hợp lệ. Validation/rules và finder ở Table. Rule unique có tên ổn định; lỗi trùng mã từ rule và unique index phải thống nhất 409 DUPLICATE_CODE khi áp dụng.
- API lỗi giữ success/message/error_code/errors (errors khi có), không lộ SQL/stack. ApiErrorMiddleware opt-in theo route, đọc api-error-integration.md; không tự sửa global auth/CSRF, không mở rộng map nếu chưa xác minh route và test. Không bắt mọi exception trong từng controller.
- Scope dữ liệu, quyền xem field nhạy cảm, quy tắc xóa liên kết, concurrency phải được xác định theo nghiệp vụ. Không coi TablePolicy là phân quyền bản ghi. Chỉ thêm field, quan hệ hoặc cơ chế version khi đã chốt schema.
- Dùng CakePHP ORM; validate dữ liệu và kiểm tra quyền ở server cho mọi action. Kiểm tra HTTP method, record tồn tại, phạm vi dữ liệu, field allowlist; không tin quyền hay ID do client gửi.
- Giữ envelope JSON hiện có `success`, `message`, `data`, `errors` khi phù hợp; đọc AppController để sử dụng setJsonResponse đúng cách. Giữ HTTP status phù hợp (403, 404, 422...).
- Tuân thủ Authentication/Authorization và Policy hiện có. Không tự bỏ qua authorization hoặc mở rộng quyền. Kiểm tra menu, button và API đồng bộ.
- Tên table/column snake_case, class theo CakePHP conventions. Dùng schema thật; thay đổi schema bằng SQL hoặc migration theo quy trình của app. Việc áp dụng vào database cần được phép. Giữ kiểu/ID, index, FK và audit/soft delete hiện có. Không nạp bộ DDL/seed Fresh lên `hrm`.
- Nghiệp vụ ghi nhiều bảng cần transaction, rollback khi lỗi; theo mẫu begin/commit/rollback hiện có và đảm bảo cùng connection. Không trả thông tin lỗi nội bộ nhạy cảm cho client.
- Không sao chép logic mật khẩu/role của Users sang danh mục. Không bỏ hash, kiểm tra quyền hoặc bảo toàn liên kết dữ liệu khi sửa tài khoản.

## Chất lượng và an toàn
- Ghi trạng thái triển khai và mức kiểm chứng riêng. Cập nhật hồ sơ liên quan khi hoàn tất module hoặc checkpoint, kèm revision, môi trường test và các điều kiện còn mở. Giữ production safeguards. Phase 17 Payroll chờ người dùng cung cấp đặc tả nghiệp vụ. [Roadmap](docs/handover/development-roadmap.md)
- Thụt lề 4 spaces; PHP dùng strict_types theo mẫu, một key mỗi dòng với array dài, chain dài xuống dòng; đặt tên rõ nghĩa; comment giải thích nghiệp vụ, không lặp code.
- Không ghi secrets, .env thật, token, license key hay dữ liệu khách hàng vào tài liệu, test hoặc commit. Không đọc/xuất bí mật ngoài nhu cầu được phép. Không chạy thao tác phá hủy, deploy, push, reset Git hoặc sửa database production khi chưa được yêu cầu rõ.
- Xem git status và diff; giữ nguyên thay đổi có sẵn của người dùng. Chỉ sửa file cần thiết. Không commit/push tự động.
- Kiểm tra `php -l` cho PHP sửa đổi, `node --check` cho JS sửa đổi, test hiện có theo composer.json và repo. Nếu có `tests/common.test.cjs`, chạy `node tests/common.test.cjs` khi thay đổi Common. Không tự cài dependency để chạy test nếu chưa duyệt.
- Kiểm tra checklist `docs/development/starter-acceptance.md`; chạy smoke riêng nếu có, không load stub vào PHPUnit. Chạy test Validator/Middleware và IntegrationTestTrait. Bootstrap mặc định không nạp datasource. Nghiệm thu ghi dữ liệu dùng database test được phép. Không tự cài package hay chạy test ghi dữ liệu production.
- Kiểm thử nghiệp vụ, quyền 403, validation 422, lọc 0, reset, thêm/sửa, dữ liệu lỗi, thao tác lặp và escape HTML. Báo trung thực các test đã chạy và chưa chạy.
- Khi kết thúc: liệt kê file đổi, lý do, cách test, migration cần duyệt, giả định và rủi ro. Nếu chỉ yêu cầu phân tích, không sửa file.
