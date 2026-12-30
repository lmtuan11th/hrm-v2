# In hợp đồng lao động

## Cấu hình

1. Đối chiếu mã phân loại trong `contract_types.contract_type` và kiểm tra quyền bằng [SQL kiểm tra và đăng ký quyền](../../data/contracts_print.sql) trong Navicat. Chỉ chạy phần đăng ký nếu thiếu quyền. Chức năng in dùng schema hiện có.
2. Cấp `contracts.print` cho tài khoản đã có `contracts.view` và được phép đọc thông tin định danh, lương trong hợp đồng. Quyền mới không tự cấp cho role. ADMIN đang hoạt động có quyền toàn công ty theo PermissionService. Tài khoản thường cần hồ sơ nhân viên liên kết, đơn vị hợp lệ và chỉ in được nhân viên thuộc đơn vị đó hoặc đơn vị con. Kiểm tra lại phạm vi ở mỗi GET.
3. Vào **Danh mục nhân sự → Loại hợp đồng**, chọn **Phân loại hợp đồng** và nhấn **Xem mẫu**. Trang xem trước dùng lựa chọn hiện tại, kể cả khi chưa lưu. Quyền truy cập là `contract_types.view`. Dữ liệu riêng cho màn hình này có số hợp đồng `XEM-TRUOC-01`.
4. Tại danh sách, chỉnh sửa hoặc chi tiết hợp đồng đã lưu, chọn **In hợp đồng**. Preview sử dụng dữ liệu đã lưu. Kiểm tra các cảnh báo rồi chọn **In hợp đồng** và máy in hoặc **Lưu dưới dạng PDF**. Chọn A4 dọc, tỷ lệ 100% và tắt đầu trang, chân trang của trình duyệt.

| Phân loại | Mã danh mục ví dụ | File mẫu |
| --- | --- | --- |
| `Probation` | HDTV2M | [Probation.php](../../templates/element/Contracts/Print/Probation.php) |
| `FixedTerm` | HDXD1Y, HDXD2Y, HDXD3Y | [FixedTerm.php](../../templates/element/Contracts/Print/FixedTerm.php) |
| `Indefinite` | HDKXD | [Indefinite.php](../../templates/element/Contracts/Print/Indefinite.php) |

Bản in đọc `contracts.contract_type_id → contract_types.contract_type`. [Enum ContractType](../../src/Enum/ContractType.php) định nghĩa mã và tên hiển thị. Sau khi xác thực, CakePHP dùng giá trị enum làm tên element trong `templates/element/Contracts/Print/`. Tên file phân biệt hoa thường. Màn hình xem trước dùng `GET /contract-types/preview/{contractType}`. Phân loại trống hoặc chưa hỗ trợ trả 422 khi in. Mã xem trước không hợp lệ trả 404. Thiếu file hiển thị thông báo và ẩn nút in. Thiếu quyền hoặc ngoài phạm vi trả 403. Ngày bắt đầu và kết thúc lấy từ hợp đồng.

Cache schema ngày 30/12/2026 có cột `print_template_key`. Sau khi triển khai mã mới, kiểm tra lại trên đúng database, sao lưu và đối chiếu các giá trị trước khi chạy riêng [SQL xóa cột](../../data/contracts_print_drop_template_key.sql). Nếu cột đã được xóa, bỏ qua thao tác này. Làm mới cache schema CakePHP sau khi xóa. `export_id` vẫn là trường chỉ đọc.

## Nguồn dữ liệu

| Biến in | Nguồn và giới hạn |
| --- | --- |
| `number`, `type`, `signed`, `start`, `end` | `contracts.contract_no`, tên loại, `date_signed`, `date_start`, `date_end`. Mẫu không xác định thời hạn bỏ ngày kết thúc và cảnh báo nếu có ngày đã lưu. |
| `company`, `companyAddress` | `work_histories.org_structure_id → org_structures.company_id → companies.company_name, address`. Khi thiếu liên kết, chỉ dùng `App.companyName` nếu đã cấu hình. DDL companies chưa có mã số thuế. |
| `signer`, `signerTitle` | Tên từ `employee_signed_id`. Chức danh từ duy nhất một lịch sử công tác phù hợp ngày ký. HR xác minh tư cách đại diện và ủy quyền. |
| `name`, `code`, `birth`, `gender`, `nationality`, `identity` | Hồ sơ Employees hiện tại, danh mục quốc tịch, ưu tiên `id_number` rồi `passport_no`. |
| `address` | Địa chỉ tạm trú và tên các cấp hành chính đã lưu, nếu trống dùng thường trú. HR xác minh nơi cư trú tại ngày ký. |
| `org`, `position`, `title`, `location` | Lịch sử công tác đúng ID, đúng nhân viên và có hiệu lực ngày bắt đầu. Hiển thị tên danh mục và địa chỉ địa điểm làm việc. Nếu thiếu hoặc sai kỳ, để trống và cảnh báo. |
| `salary`, `insurance`, `allowances` | Chuỗi `basic_salary`, `insurance_salary`, `allowance_value1…9` cùng tiền tệ từng khoản đã lưu. Giữ số 0 và độ chính xác. Không lấy lương hiện tại, không cộng phụ lục. |

Hồ sơ cá nhân, tên danh mục và thông tin công ty có thể thay đổi sau khi ký. Bản in dùng dữ liệu và nội dung mẫu tại thời điểm in.

## Cập nhật nội dung mẫu

Chỉnh trực tiếp ba file PHP trong bảng trên. Hai mẫu lao động dùng chung `employment.php`. Kiểm tra lại nội dung, phân trang A4 và chữ ký sau khi sửa.

## Nội dung chờ phê duyệt

- Kiểm tra pháp nhân, địa chỉ, thẩm quyền người ký, thông tin định danh, nơi cư trú và nhiệm vụ cụ thể.
- Chốt hình thức, kỳ hạn trả lương, lịch làm việc, nghỉ ngơi và bảo hộ. Đối chiếu từng khoản phụ cấp, điều kiện hưởng, nâng bậc, bảo hiểm, phúc lợi và đào tạo với hồ sơ thỏa thuận.
- Với thử việc, kiểm tra điều kiện áp dụng, số lần, giới hạn theo nhóm công việc, mức lương so với lương công việc và tiêu chí đánh giá. Không áp dụng mặc định hai tháng hoặc tỷ lệ lương. Với hợp đồng lao động, kiểm tra thời hạn, giao kết tiếp theo, thủ tục chấm dứt và ngoại lệ.
- Rà soát các vị trí đánh dấu `[Cần bổ sung]` và đối chiếu nội dung với thỏa thuận trước khi ký.

Đã đối chiếu Điều 20, 21, 24–27 và các quy định về sửa đổi, chấm dứt hợp đồng. [Bộ luật Lao động 45/2019/QH14](https://vanban.chinhphu.vn/?docid=198540&lang=vi&pageid=27160) · [125/VBHN-VPQH](https://vanban.chinhphu.vn/?docid=215248&pageid=27160) · [18/VBHN-VPQH](https://vanban.chinhphu.vn/?docid=217002&pageid=27160) · [221/2026/VBHN-LQ-VPQH](https://vanban.chinhphu.vn/?classid=0&docid=220874&pageid=27160) · [Điều 3 Thông tư 10/2020/TT-BLĐTBXH](https://vbpl.vn/FileData/TW/Lists/vbpq/Attachments/146696/VanBanGoc_TT%2010%202020%20BL%C4%90TBXH.pdf#page=2)

## Kiểm thử ngày 30/12/2026

Nền `d07f848` và thay đổi chưa commit chuyển sang phân loại. PHPUnit lọc `Contract|MasterDataBatchOne|PhaseFourCatalog` đạt 54 test và 1.297 assertion trên SQLite cô lập. Kiểm tra enum, năm loại hợp đồng, CRUD, mã không hỗ trợ, phân quyền, thiếu file và thiếu dữ liệu. Bản in hoạt động cả khi cột cũ còn tồn tại và khi schema thiếu cột. Chưa chạy SQL trên database ứng dụng.
