# Ngày hiệu lực hợp đồng và phụ lục

| Dữ liệu | Nghiệp vụ và xử lý |
| --- | --- |
| `contracts.date_start` | Bắt buộc khi lưu mới. Dùng cho lọc danh sách từ đầu ngày đến cuối ngày. |
| `contracts.date_end` | Có thể NULL. Nếu có, ngày lịch phải bằng hoặc sau ngày hiệu lực. NULL biểu diễn dữ liệu chưa xác định ngày kết thúc. Quyền hoặc phân loại nghiệp vụ riêng cho hợp đồng không thời hạn cần xác nhận theo loại hợp đồng. |
| `appendix_contracts.date_effect` | Bắt buộc khi lưu mới. Ngày hiệu lực riêng của nội dung phụ lục. |
| `appendix_contracts.date_end` | Có thể NULL. Nếu có, ngày lịch phải bằng hoặc sau ngày hiệu lực phụ lục. |
| `date_signed` | Ngày ký riêng, có thể NULL. V1 kiểm ngày hợp lệ. |
| `contracts.status` | Mã dạng VARCHAR, nhập trực tiếp và có thể NULL. Bộ lọc lấy các giá trị đã lưu và giữ mã `0`. `is_deleted` là cờ vòng đời bản ghi riêng. |

Các cột ngày đều là DATETIME nullable trong snapshot. Form dùng `dd/MM/yyyy` như V1. API nhận ngày `YYYY-MM-DD` hoặc DATETIME chuẩn, giữ phần giờ cũ khi thay đổi ngày qua control chỉ nhập ngày. Ngày nullable khởi tạo rỗng. Khi chỉnh trường khác, API giữ nguyên giá trị DATETIME đã lưu.

Số hợp đồng là chống trùng theo số. Trùng khoảng ngày, phụ lục ngoài khoảng ngày hợp đồng, thứ tự áp dụng nhiều phụ lục, tự động thay đổi hợp đồng cũ và phân loại hợp đồng tương lai/đang hiệu lực/hết hạn thuộc `NEEDS_BUSINESS_CONFIRMATION` nếu consumer cần suy ra các trạng thái này. Hiện hệ thống lưu mốc và trạng thái người nhập cung cấp.

[V1 Contracts::validateReferences](../../../hrm/src/Controller/ContractsController.php#L347) · [V1 AppendixContracts::validateReferences](../../../hrm/src/Controller/AppendixContractsController.php#L227) · [V2 InputService](../../src/Service/ContractInputService.php) · [Nguồn Payroll](payroll-source-data.md)
