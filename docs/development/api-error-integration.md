# Tích hợp API Error Handling (opt-in)

`src/Middleware/ApiErrorMiddleware.php` đọc danh sách controller và action từ `Api.errorActions`. Bootstrap nạp giá trị mặc định từ `config/api.php`.

## 1. Kiểm tra middleware thực tế
Application đăng ký ApiErrorMiddleware sau RoutingMiddleware và trước các middleware xử lý request. ErrorHandlerMiddleware xử lý lỗi framework ở lớp ngoài.

Thứ tự hiện tại
```
ErrorHandlerMiddleware
  AssetMiddleware
  RoutingMiddleware
  ApiErrorMiddleware
  BodyParserMiddleware
  AuthenticationMiddleware
  AuthorizationMiddleware
  CsrfProtectionMiddleware
  Controller
```
DemoCategories opt-in cho `getDemoCategories/view/add/edit/delete`. Middleware kiểm tra controller/action trong routing params và bỏ qua route có prefix hoặc plugin. Index, login và API quản trị tiếp tục theo luồng mặc định. Lỗi trước khi định tuyến thành công do ErrorHandler chung xử lý. Xác minh route và kiểm thử HTTP trước khi đăng ký action mới.

## 2. Hết phiên và Authorization
- Application dùng cùng hàm `ApiErrorMiddleware::isApiRequest()` để chọn 401 JSON cho API opt-in và redirect tới route tên `login` cho luồng mặc định.
- AuthorizationMiddleware mặc định rethrow exception. Nếu đang dùng handler redirect (Authorization.Redirect/CakeRedirect/custom), chỉnh handler hiện có để rethrow riêng khi isApiRequest true, và giữ hành vi HTML cũ. Không chuyển 302 tùy tiện thành 401 vì có thể là redirect hợp lệ khác. Không tắt kiểm tra authorization.
- Kiểm tra cookie session, CSRF và request body JSON thực tế. Tên cookie có thể đổi theo instance. Axios tiếp tục lấy token từ meta `csrfToken` để gửi header `X-CSRF-Token`.
- Dùng `showError` một lần trên đường xử lý lỗi của module. Chốt cách điều hướng login khi nhận 401 trước khi bổ sung interceptor chung.
- OrmResolver ánh xạ `DemoCategoriesTable` sang `DemoCategoriesTablePolicy`. Policy kiểm tra `canIndex/canView/canAdd/canEdit/canDelete` qua PermissionService. Controller vẫn authorize từng action.

## 3. Response
ApiErrorMiddleware ánh xạ exception phía trong stack sang status phù hợp và chuyển lỗi 4xx HTML thành JSON. Lỗi 5xx luôn dùng thông báo chung. Dùng `ApiProblemException` cho lỗi nghiệp vụ 4xx có thông báo công khai. Middleware giữ JSON 4xx đã chuẩn hóa và chuyển đổi có kiểm soát các header liên quan khi đổi body. Giữ `Allow`, `WWW-Authenticate` và `Retry-After` từ exception khi có. Redirect và response thành công tiếp tục theo hợp đồng của action. Lỗi 500 được ghi log bằng class và vị trí lỗi. JSON API dùng `Cache-Control: no-store`.

## 4. Kiểm thử thực tế
Dùng các ca HTTP DemoCategories làm mẫu để kiểm tra status, Content-Type, JSON, Allow và luồng HTML. Với walkthrough hoặc kiểm thử ghi, dùng database test đã được phép. [Checklist nghiệm thu](starter-acceptance.md).

Đối chiếu phiên bản plugin trong `composer.lock` trước khi thay đổi hành vi middleware. [CakePHP Middleware](https://book.cakephp.org/5.x/controllers/middleware.html), [Authorization 3](https://book.cakephp.org/authorization/3/middleware.html), [Authentication 4](https://book.cakephp.org/authentication/4/middleware.html).
