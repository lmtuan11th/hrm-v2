# Mẫu module CRUD CakePHP

DemoCategories là mẫu cho CRUD một bảng. Users là mẫu riêng cho nghiệp vụ tài khoản. Bắt đầu từ [mẫu đặc tả CRUD](../requirements/crud-template.md).

| Lớp | Mẫu trong repository |
| --- | --- |
| Controller và API | `src/Controller/DemoCategoriesController.php`, `src/Controller/AppController.php` và `config/api.php` |
| Schema và quyền | `data/demo_categories.sql`, `data/demo_categories_permissions.sql` và `config/menu.php` |
| ORM và Policy | `DemoCategoriesTable`, `DemoCategory` và `DemoCategoriesTablePolicy` |
| Trang và form | `templates/DemoCategories/index.php`, `templates/element/DemoCategories/{search,filters,form}.php`, `templates/element/common/` |
| JavaScript và CSS | `webroot/js/modules/demo-categories.js`, `webroot/js/common/` và `webroot/css/common/crud-ui.css` |
| Kiểm thử | `DemoCategoriesControllerTest` và `DemoCategoriesValidationTest` |

Giữ đường dẫn theo DashedRoute và các tên action đã xác nhận. View truyền URL sinh từ Router qua JSON an toàn cho JavaScript, kể cả khi app nằm dưới thư mục con. Frontend nhận list qua envelope `data` dạng array. GridCommon đang phân trang client nên cần chốt quy mô dữ liệu trước khi dùng mẫu.

Form thật dùng `name` cho native input, `data-field` và `data-control` cho jqx. Nạp options trước `FormCommon.setData()`. `clear()` làm rỗng form. `reset()` khôi phục giá trị mặc định native và xóa dữ liệu widget theo hợp đồng hiện tại. Giữ 0, null, disabled và readonly đúng ý nghĩa.

Tham khảo [controller](controller-standard.md), [giao diện](crud-ui-pattern.md), [lỗi API](api-error-integration.md) và [nghiệm thu](starter-acceptance.md).
