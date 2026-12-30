# In phụ lục hợp đồng

## Cấu hình

1. Chọn đúng database HRM trong Navicat, kiểm tra schema và sao lưu. Cache CakePHP ngày 30/12/2026 và DDL tham chiếu chưa có `app_contract_types.app_contract_type`. Chỉ chạy câu ALTER nếu cột chưa tồn tại. Làm mới cache schema của instance sau khi bổ sung. [SQL phân loại](../../data/app_contract_types_classification.sql)
2. Đăng ký `appendix_contracts.print` nếu thiếu. Cấp quyền riêng qua quản trị phân quyền. Quyền in yêu cầu thêm `appendix_contracts.view` và `contracts.view`. Mẫu tăng lương yêu cầu `basic_salaries.view`. Quyền mới chỉ kiểm soát luồng in. Danh sách và chi tiết CRUD vẫn dùng quyền xem phụ lục hiện hành. [SQL quyền](../../data/appendix_contracts_print_permissions.sql)
3. Mở **Danh mục nhân sự → Loại phụ lục hợp đồng**, chọn **Phân loại phụ lục hợp đồng**. Nút **Xem mẫu** dùng giá trị đang chọn và dữ liệu riêng của màn hình xem trước. Mã chưa chọn vẫn là NULL. Khi chưa có cột, danh mục vẫn dùng được và chỉ cho xem trước phân loại.
4. Tại tab **Phụ lục hợp đồng** của hợp đồng đã lưu, chọn **In phụ lục** trên dòng hoặc trong modal xem/sửa. In dùng bản ghi đã lưu. Chọn in hoặc lưu PDF trong trình duyệt, khổ A4 dọc.

## Luồng và quyền

`GET /app-contracts/print/{id}` đọc bảng `appendix_contracts`. `GET /app-contract-types/preview/{appContractType}` cần `app_contract_types.view`. Bản in kiểm tra hợp đồng gốc còn hiệu lực về mặt xóa mềm, nhân viên trùng giữa hai bản ghi và phạm vi nhánh đơn vị của người dùng theo quy tắc in hợp đồng. Tài khoản ADMIN hoạt động có phạm vi toàn công ty. Phụ lục thiếu phân loại hoặc dữ liệu bắt buộc trả 422. Bản ghi không tồn tại trả 404, sai nhân viên trả 409, thiếu quyền hoặc ngoài phạm vi trả 403.

[AppContractType](../../src/Enum/AppContractType.php) định nghĩa mã lưu và nhãn. [AppendixPrintService](../../src/Service/AppendixPrintService.php) đọc dữ liệu, kiểm tra Enum và dùng chung hàm đọc lịch sử, người ký, tiền tệ, định dạng ngày của [ContractPrintService](../../src/Service/ContractPrintService.php). [Trang in](../../templates/AppendixContracts/print.php) kiểm tra element theo giá trị Enum. Layout, CSS và chữ ký dùng chung với hợp đồng lao động.

## Dữ liệu in

| Phạm vi | Nguồn |
| --- | --- |
| Thông tin chung | `appendix_contracts.id, code, contract_id, employee_id, appendix_contract_type_id, date_signed, date_effect, date_end, description, employee_signed_id`. Liên kết `app_contract_types.id → app_contract_type`. Hợp đồng gốc dùng `contracts.id, contract_no, date_signed, employee_id, work_history_id, date_start`. |
| Hai bên | `employees.code, employee_name`. Người ký theo `appendix_contracts.employee_signed_id`, chức danh từ một lịch sử công tác duy nhất tại ngày ký. Doanh nghiệp theo lịch sử gốc qua `org_structures.company_id → companies.company_name, address`. |
| [Extend.php](../../templates/element/AppContracts/Print/Extend.php) | Nội dung thỏa thuận từ `description`, thời gian áp dụng từ `date_effect` đến `date_end`. Thiếu nội dung hoặc ngày kết thúc thì dừng in. |
| [SalPromotion.php](../../templates/element/AppContracts/Print/SalPromotion.php) | Trước điều chỉnh lấy từ `contracts`, sau điều chỉnh lấy từ `appendix_contracts`. Mỗi bên dùng `basic_salary, salary_currency_id, allowance_value1…9, allowance_currency_id1…9`, tra `currencies.code, currency_name`. Thiếu mức lương hoặc tiền tệ của khoản đã ghi thì dừng in. |
| [Transfer.php](../../templates/element/AppContracts/Print/Transfer.php) | Trước theo `contracts.work_history_id` tại `date_start`, sau theo `appendix_contracts.work_history_id` tại `date_effect`. Hai lịch sử phải khác nhau, đúng nhân viên và ngày hiệu lực. Dùng `work_histories.org_structure_id, position_id, job_title_id, location_id` để tra tên và địa chỉ địa điểm. |

## Nội dung cần HR xác nhận

- Điều 22 giới hạn nội dung phụ lục và không cho sửa thời hạn hợp đồng lao động bằng phụ lục. Mẫu Extend chỉ áp dụng cho thời gian của thỏa thuận cụ thể. Nếu mục tiêu là kéo dài thời hạn hợp đồng, cần xác nhận phương án giao kết hợp đồng mới. [Bộ luật Lao động, Điều 22 và 33](https://thuvienphapluat.vn/van-ban/Lao-dong-Tien-luong/Van-ban-hop-nhat-221-2026-VBHN-LQ-VPQH-Bo-luat-Lao-dong-741144.aspx)
- Phụ lục chưa có trường riêng cho điều khoản được sửa, mức lương ngay trước điều chỉnh, tên từng khoản phụ cấp hoặc ID lịch sử trước điều chuyển. Đối chiếu nội dung ghi chú, các phụ lục đã ký trước đó và lịch sử thực tế trước khi ký. Dữ liệu danh mục và họ tên lấy ở thời điểm in.
- CRUD hiện mặc định sao chép lịch sử của hợp đồng gốc khi tạo phụ lục. Nếu chưa có lịch sử sau điều chuyển riêng, mẫu Transfer sẽ báo thiếu. Không lấy vị trí hiện tại của nhân viên để thay thế.
- Xác nhận người ký, chức vụ, tư cách đại diện và nội dung từng mẫu trước khi sử dụng thực tế.

## Kiểm thử

Nền `1e5cd02`, SQLite trong bộ nhớ. PHPUnit lọc `Contract|MasterDataBatchOne|PhaseFourCatalog` đạt 60 test với 1.454 assertion. Chrome kiểm tra dropdown, xem mẫu, lưu, in trên grid và modal xem/sửa. Ba PDF dữ liệu giả lập có một trang A4, font Times New Roman. Trường hợp đủ chín khoản phụ cấp trước và sau điều chỉnh có hai trang, khối chữ ký ở trang cuối. Chưa chạy SQL trên database ứng dụng.
