# CakePHP Application Starter — Hướng dẫn lập trình cho Codex

## Phạm vi
- Starter dùng CakePHP 5, PHP, MySQL/MariaDB, jQuery, Axios, jqxWidgets và Pcoded. Xác minh phiên bản thực tế trong composer.json và layout trước khi thay đổi.
- Đọc yêu cầu, source liên quan, schema/migration, routes, Table, Entity, Policy và AppController hiện có trước khi sửa. Không suy đoán cột, API hoặc quyền chưa xác minh.
- DemoCategories là mẫu CRUD một bảng. Users là mẫu quản trị tài khoản. Nghiệp vụ nhiều bảng, quy trình và báo cáo cần đặc tả riêng.
- Khi tạo/sửa CRUD, đọc `.agents/skills/cakephp-crud/SKILL.md` và `docs/development/module-pattern.md`, `controller-standard.md`, `crud-ui-pattern.md`, `api-error-integration.md`, `starter-acceptance.md` trong docs/development. Nếu file mẫu hoặc Common chưa có, báo thiếu thay vì tự phát minh API thay thế.

## Cấu trúc và tái sử dụng
- Controller: `src/Controller/`; Table/Entity: `src/Model/Table/`, `src/Model/Entity/`; Policy theo cấu trúc thực tế. Service ở `src/Service/` khi nghiệp vụ phức tạp hoặc dùng lại; không tạo tầng trung gian vô ích.
- View: `templates/<Module>/index.php`; element: `templates/element/<Module>/search.php`, `form.php`; CRUD danh mục dùng `templates/element/common/{page_header,crud_toolbar,search_panel,grid_container,modal_form}.php` theo DemoCategories; module cũ có thể dùng admin/crud_modal, đọc hợp đồng element trước.
- JS riêng: `webroot/js/modules/<module>.js`; CSS riêng theo convention hiện có; menu `config/menu.php`.
- Đọc `webroot/js/common/jqx-common.js`, `form.js`, `grid-common.js`, `grid-layout.js`, `crud.js` trước khi tạo chức năng tương tự. Không tạo helper trùng. Không thay đổi Common, API, schema hoặc module ngoài phạm vi nếu không cần; nếu cần thay đổi có tác động toàn hệ thống, trình bày trước để duyệt.
- Giữ thứ tự tải Common ở `templates/layout/default.php`. Không thêm framework, CDN hoặc production dependency khi chưa được đồng ý.

## Frontend
- JS module dùng IIFE, `'use strict'`, khai báo const/let, async/await cho Axios. Hạn chế biến global; dùng delegation cho nút trên jqxGrid.
- HTML native dùng `name` theo field backend; jqx dùng `id`, `data-field`, `data-control`. Không tạo input hidden chỉ để đồng bộ jqx. Khởi tạo widget và nạp options trước khi set dữ liệu.
- Search: form thật, submit, nút reset `type="button" data-action="reset-search"`, dùng `FormSearch.bind` và `FormSearch.getData`. Không lấy từng ID, không bắt Enter riêng.
- Form thêm/sửa: `FormCommon.getData`, `setData`, `clear`, `reset`; container không lồng form; giữ đúng semantics disabled/readonly, null, 0, mảng, mật khẩu không trim.
- Dùng CrudUI và `webroot/css/common/crud-ui.css` theo DemoCategories; không tạo design system khác.
- Grid: `GridCommon.create`, `grid.load`, `GridCommon.numberColumn`, `GridCommon.textCell`, layout qua GridLayout. Chỉ dùng cơ chế client paging này cho tập dữ liệu phù hợp; không giả định có server paging.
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
- Tên table/column snake_case, class theo CakePHP conventions. Dùng schema thật; thay đổi schema bằng SQL hoặc migration theo quy trình của app. Việc áp dụng vào database cần được phép. Không tự thêm/xóa foreign key hay thay đổi quy ước audit/soft delete.
- Nghiệp vụ ghi nhiều bảng cần transaction, rollback khi lỗi; theo mẫu begin/commit/rollback hiện có và đảm bảo cùng connection. Không trả thông tin lỗi nội bộ nhạy cảm cho client.
- Không sao chép logic mật khẩu/role của Users sang danh mục. Không bỏ hash, kiểm tra quyền hoặc bảo toàn liên kết dữ liệu khi sửa tài khoản.

## Chất lượng và an toàn
- Thụt lề 4 spaces; PHP dùng strict_types theo mẫu, một key mỗi dòng với array dài, chain dài xuống dòng; đặt tên rõ nghĩa; comment giải thích nghiệp vụ, không lặp code.
- Không ghi secrets, .env thật, token, license key hay dữ liệu khách hàng vào tài liệu, test hoặc commit. Không đọc/xuất bí mật ngoài nhu cầu được phép. Không chạy thao tác phá hủy, deploy, push, reset Git hoặc sửa database production khi chưa được yêu cầu rõ.
- Xem git status và diff; giữ nguyên thay đổi có sẵn của người dùng. Chỉ sửa file cần thiết. Không commit/push tự động.
- Kiểm tra `php -l` cho PHP sửa đổi, `node --check` cho JS sửa đổi, test hiện có theo composer.json và repo. Nếu có `tests/common.test.cjs`, chạy `node tests/common.test.cjs` khi thay đổi Common. Không tự cài dependency để chạy test nếu chưa duyệt.
- Kiểm tra checklist `docs/development/starter-acceptance.md`; chạy smoke riêng nếu có, không load stub vào PHPUnit. Chạy test Validator/Middleware và IntegrationTestTrait. Bootstrap mặc định không nạp datasource. Nghiệm thu ghi dữ liệu dùng database test được phép. Không tự cài package hay chạy test ghi dữ liệu production.
- Kiểm thử nghiệp vụ, quyền 403, validation 422, lọc 0, reset, thêm/sửa, dữ liệu lỗi, thao tác lặp và escape HTML. Báo trung thực các test đã chạy và chưa chạy.
- Khi kết thúc: liệt kê file đổi, lý do, cách test, migration cần duyệt, giả định và rủi ro. Nếu chỉ yêu cầu phân tích, không sửa file.
