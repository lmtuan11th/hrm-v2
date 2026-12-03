# CRUD hồ sơ nghiệp vụ nhân sự

EmployeeQualifications là mẫu một màn hình quản lý độc lập, grid phân trang server, bộ lọc chung và một modal. EmployeeCertificates minh họa trường DATETIME nullable. EmployeeBankAccounts minh họa projection khác nhau cho grid và chi tiết được authorize. EmployeeDocumentRequests minh họa cờ nghiệp vụ có quyền sửa thông thường. [Quy chuẩn UI](hrm-ui-standard.md) · [Employees full-page](employee-profile-standard.md)

- Controller kế thừa AppController, chia action theo quyền CRUD, khai báo allowlist, JSON errors và khóa bản ghi hiện hành trong transaction ghi. Table quản Validator, Timestamp, visible finder và RulesChecker theo sản phẩm. Các module có Controller, Table, Entity, Policy, template và script riêng.
- Grid dùng GridCommon, GridLayout, CrudUI và cột thao tác ghim trái. Form dùng Common modal, FormCommon, FormSearch, CrudCommon và JqxCommon. Hợp đồng list dùng `meta.total/page/page_size`. PUT chỉ gửi field thay đổi.
- Dùng `/employees/lookup` với `context` của module đã duyệt và `keyword` theo mã/họ tên. API chỉ trả tối đa 30 option gồm ID, mã, tên, `parent_id:null`. Policy của consumer quyết định quyền tìm. Các option được đọc qua OptionService. Bind ID đang lưu từ projection chi tiết đã authorize, kể cả khi nó nằm ngoài trang kết quả lookup.
- Giữ empty, NULL và `0` theo semantics riêng từng trường. Khi cột lưu DATETIME có giờ thực tế, dùng `data-format="datetime"` và Jqx datetime input. Mỗi bảng giữ quy tắc đọc 0/NULL và audit chuỗi theo DDL riêng.
- Danh sách tài khoản trả số đã che. Chi tiết dùng cùng quyền xem đã xác minh từ V1. Dùng fixture độc lập để kiểm quyền, quan hệ, ngày, input lỗi và xóa mềm.

[Trình độ chuyên môn](../requirements/employee-qualifications.md) · [Chứng chỉ](../requirements/employee-certificates.md) · [Tài khoản ngân hàng](../requirements/employee-bank-accounts.md) · [Yêu cầu giấy tờ](../requirements/employee-document-requests.md)
