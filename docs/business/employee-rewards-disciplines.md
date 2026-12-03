# Khen thưởng và kỷ luật nhân viên

Phase 7.7 chuyển Rewards và Disciplines từ phạm vi dự kiến Phase 9 sang trước Contract Management. Mỗi module quản lý quyết định và tệp trên một bản ghi riêng. [Đặc tả Khen thưởng](../requirements/rewards.md) · [Đặc tả Kỷ luật](../requirements/disciplines.md)

| Nội dung | Rewards | Disciplines |
| --- | --- | --- |
| Bắt buộc khi lưu | Mã, số quyết định, Employee, RewardType | Mã, số quyết định, Employee, DisciplineType |
| Nội dung | Bộ phận đề xuất dạng text, lý do, hiện vật/hình thức và ghi chú | Mức độ dạng text, lý do, FaultType, mô tả vi phạm, người ký tùy chọn và ghi chú |
| Mốc ngày | Ban hành, hiệu lực, hết hiệu lực; mốc hết hiệu lực bằng hoặc sau ngày hiệu lực | Vi phạm, xem xét, ban hành, bắt đầu và kết thúc; mốc kết thúc bằng hoặc sau ngày bắt đầu |
| Giá trị | `reward_value DECIMAL(18,2)` nullable, không âm | `discipline_value DECIMAL(18,2)` nullable, không âm |
| Mã và audit | Unique code gồm cả hàng đã xóa. Số quyết định có thể lặp. Actor varchar, timestamp nullable, trạng thái hiệu lực `is_deleted=0`. | Cùng semantics trên bảng riêng. |

V1 kiểm từng liên kết trực tiếp trong `saveAjax`. Hai danh mục loại kỷ luật và loại vi phạm có bảng và tham số riêng. Người ký dùng quan hệ Employees thứ hai. Chưa thấy enum điều khiển mức độ, quy trình duyệt, điều kiện theo đơn vị hoặc lối vào trong Employee Profile. Khi sửa metadata, V2 giữ liên kết lịch sử chưa đổi, kể cả khi danh mục đã xóa. Mọi lựa chọn mới vẫn phải còn hiệu lực. [RewardsController::saveAjax](../../../hrm/src/Controller/RewardsController.php#L211) · [DisciplinesController::saveAjax](../../../hrm/src/Controller/DisciplinesController.php#L220) · [DDL khen thưởng](../../data/reference/hrm.sql#L2958) · [DDL kỷ luật](../../data/reference/hrm.sql#L933)

## Tệp quyết định

V1 lưu `file_attached` dưới dạng tên tương đối `rewards/<32-hex>.<ext>` hoặc `disciplines/<32-hex>.<ext>` trong `storage/hrm-files`. Tệp được đọc qua action download có quyền xem và bản ghi còn hiệu lực. Phase 7.7 dùng cùng định dạng đường dẫn. `HRM_RECORD_ATTACHMENT_ROOT` chỉ định kho riêng tư mà cả hai ứng dụng có thể truy cập. Trên máy phát triển, mặc định là thư mục kho của HRM V1 cạnh HRM V2. Kiểm quyền đọc, quyền tạo file/thư mục, PHP Fileinfo/Zip, upload limit và Apache trước khi vận hành.

Client gửi tệp tối đa 10 MB với extension/MIME PDF, JPG, PNG hoặc DOCX. DOCX được kiểm cấu trúc gói bằng PHP Zip. Server tạo tên ngẫu nhiên, lọc path theo module và xác nhận file thật nằm trong thư mục cho phép. Chi tiết trả trạng thái có tệp thay vì đường dẫn nội bộ. Khi ghi DB thất bại, dọn tệp mới. Sau commit, dọn tệp đã thay/gỡ nếu hết tham chiếu. Xóa mềm để lại tệp của quyết định phục vụ lưu trữ. [Service V1](../../../hrm/src/Service/HrmRecordAttachmentService.php) · [Service V2](../../src/Service/HrmRecordAttachmentService.php)

## Dependencies Payroll

Hai giá trị DECIMAL, Employee và các mốc ngày quyết định/hiệu lực là dữ liệu ứng viên cho đặc tả Payroll. DDL không có currency ID, hệ số, khóa kỳ trả lương, mã trạng thái hạch toán hay quan hệ đến khoản trả/khấu trừ. Chưa thấy consumer đọc hai trường giá trị trong các service và luồng công V1 được khảo sát. Phase Payroll cần xác nhận đơn vị tiền, cách chọn kỳ và các điều kiện trước/sau khi chốt. Hiện lưu quyết định là thao tác trên đúng bảng nguồn của module.
