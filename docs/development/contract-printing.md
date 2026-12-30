# In hợp đồng lao động

## Cấu hình

1. Kiểm tra database đang chọn và sao lưu. Chạy từng phần của [SQL bổ sung](../../data/contracts_print.sql) trong Navicat. Đối chiếu mã, tên, trạng thái xóa và ID trước khi cấu hình. Chỉ chạy ALTER khi thiếu `print_template_key`. Làm mới cache schema CakePHP của instance sau khi bổ sung cột.
2. Cấp `contracts.print` cho tài khoản đã có `contracts.view` và được phép đọc thông tin định danh, lương trong hợp đồng. Quyền mới không tự cấp cho role. ADMIN đang hoạt động có quyền toàn công ty theo PermissionService. Tài khoản thường cần hồ sơ nhân viên liên kết, đơn vị hợp lệ và chỉ in được nhân viên thuộc đơn vị đó hoặc đơn vị con. Kiểm tra lại phạm vi ở mỗi GET.
3. Vào **Danh mục nhân sự → Loại hợp đồng**, chọn sửa, chọn **Mẫu in hợp đồng** và nhấn **Xem mẫu**. Preview giả lập yêu cầu `contract_types.view`. Lưu theo quyền tạo hoặc sửa loại hợp đồng hiện có. Trước khi bổ sung cột, có thể xem mẫu nhưng chưa lưu được lựa chọn.
4. Tại danh sách, chỉnh sửa hoặc chi tiết hợp đồng đã lưu, chọn **In hợp đồng**. Preview sử dụng dữ liệu đã lưu. Kiểm tra các cảnh báo rồi chọn **In hợp đồng** và máy in hoặc **Lưu dưới dạng PDF**. Chọn A4 dọc, tỷ lệ 100% và tắt đầu trang, chân trang của trình duyệt.

| Mã cần đối chiếu | Khóa cấu hình | Mẫu |
| --- | --- | --- |
| HDTV2M | `probation_v1` | Hợp đồng thử việc — V1 |
| HDXD1Y, HDXD2Y, HDXD3Y | `employment_fixed_v1` | Hợp đồng lao động xác định thời hạn — V1 |
| HDKXD | `employment_indefinite_v1` | Hợp đồng lao động không xác định thời hạn — V1 |

Các mã trên là đề xuất cấu hình. Cơ sở dữ liệu ứng dụng ở máy chủ từ xa nên chưa đối chiếu được bản ghi thực. Hệ thống chọn mẫu theo `contracts.contract_type_id → contract_types.print_template_key`. Mã loại và thời hạn danh mục không quyết định ngày kết thúc. Khóa trống hoặc không hợp lệ trả 422 kèm thông báo. Thiếu quyền hoặc ngoài phạm vi trả 403.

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

Hồ sơ cá nhân, tên danh mục và thông tin công ty có thể thay đổi sau khi ký. `contracts` chưa lưu phiên bản mẫu hoặc snapshot bản phát hành. Preview dùng cấu hình hiện tại và không bảo đảm tái tạo nguyên văn tài liệu cũ. Nếu cần lưu bản đã phát hành, đề xuất riêng việc lưu khóa phiên bản cùng PDF trong kho tài liệu riêng có kiểm soát quyền.

## Thêm phiên bản

Đăng ký khóa mới trong `ContractPrintService::TEMPLATES`, tạo element tương ứng trong `templates/element/Contracts/Print/`, dùng lại header, điều khoản chung và chữ ký. Cập nhật dữ liệu mẫu, yêu cầu trường bắt buộc, kiểm thử quyền, dữ liệu thiếu và PDF. Giữ nguyên các phiên bản đã ký. Chỉ đổi cấu hình loại sau khi HR và pháp chế duyệt.

## Nội dung chờ phê duyệt

- Kiểm tra pháp nhân, địa chỉ, thẩm quyền người ký, thông tin định danh, nơi cư trú và nhiệm vụ cụ thể.
- Chốt hình thức, kỳ hạn trả lương, lịch làm việc, nghỉ ngơi và bảo hộ. Đối chiếu từng khoản phụ cấp, điều kiện hưởng, nâng bậc, bảo hiểm, phúc lợi và đào tạo với hồ sơ thỏa thuận.
- Với thử việc, kiểm tra điều kiện áp dụng, số lần, giới hạn theo nhóm công việc, mức lương so với lương công việc và tiêu chí đánh giá. Không áp dụng mặc định hai tháng hoặc tỷ lệ lương. Với hợp đồng lao động, kiểm tra thời hạn, giao kết tiếp theo, thủ tục chấm dứt và ngoại lệ.
- Duyệt từng phiên bản và hoàn thiện vị trí đánh dấu `[Cần bổ sung]`. Bản in luôn có nhãn **Mẫu tham khảo - Chưa phê duyệt**.

Đã đối chiếu Điều 20, 21, 24–27 và các quy định về sửa đổi, chấm dứt hợp đồng. [Bộ luật Lao động 45/2019/QH14](https://vanban.chinhphu.vn/?docid=198540&lang=vi&pageid=27160) · [125/VBHN-VPQH](https://vanban.chinhphu.vn/?docid=215248&pageid=27160) · [18/VBHN-VPQH](https://vanban.chinhphu.vn/?docid=217002&pageid=27160) · [221/2026/VBHN-LQ-VPQH](https://vanban.chinhphu.vn/?classid=0&docid=220874&pageid=27160) · [Điều 3 Thông tư 10/2020/TT-BLĐTBXH](https://vbpl.vn/FileData/TW/Lists/vbpq/Attachments/146696/VanBanGoc_TT%2010%202020%20BL%C4%90TBXH.pdf#page=2)

## Kiểm thử ngày 30/12/2026

Nền `cfb5355`, SQLite trong bộ nhớ. PHPUnit lọc `Contract|MasterDataBatchOne` đạt 42 test và 1.195 assertion. Chrome headless kiểm tra dropdown, xem mẫu, lưu cấu hình, nút in từ ba màn hình và lệnh in. Năm PDF giả lập trong `tmp/contract-print-previews/` có hai trang A4, font Times New Roman, chữ ký ở trang cuối. Kiểm tra thêm bản ghi dài và dữ liệu thực trong môi trường nghiệm thu trước khi sử dụng.
