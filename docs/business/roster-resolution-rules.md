# Quy tắc xác định ca theo ngày

Căn cứ là PHP HRM V1. Hai màn hình Phase 11 cung cấp cấu hình và tra cứu bản ghi. Fixture chỉ nạp hai hàm chọn ca/giờ ca của V1 với mảng đầu vào. [Resolver V1](../../../hrm/src/Service/AttendanceLegacyRoster.php) · [Fixture](../../tests/smoke/roster-v1-parity.php)

| Bước | Đầu vào, chọn và kết quả | Method V1 |
| --- | --- | --- |
| Chuẩn bị | Lọc hàng có cờ xóa 0/NULL theo employee ID. Nạp lịch đơn vị bằng tập ID lấy từ WorkHistories. Phạm vi ngày làm thực tế do runner xét ngày vào làm/ngày nghỉ việc và Workday thủ công. | `WorkdayAnalysisService::analyse()`, `load()`; `AttendanceCalculationService::calculate()`, `load()`; `AttendanceLegacyWorkday::notEmployed()` |
| Lịch cá nhân | So với D 00:00:00, bao gồm cả hai biên. Kết thúc trống là khoảng mở. Ưu tiên Off, rồi Switch có ca, rồi Daily có ca. Trong cùng loại lấy ô khác rỗng đầu tiên theo thứ tự dữ liệu đầu vào. | `AttendanceLegacyRoster::getShifts()` |
| Khi có lịch cá nhân | Off hoặc không tìm thấy ô ca hợp lệ trong lịch cá nhân thì trả mảng rỗng. Chỉ đi tới lịch đơn vị khi không có hàng cá nhân áp dụng. | `AttendanceLegacyRoster::getShifts()` |
| Đơn vị theo ngày | Lấy WorkHistory mới nhất có `date_effective <= D 00:00:00`. WorkHistory thiếu, ngày rỗng hoặc đơn vị rỗng dẫn tới mảng rỗng nếu không còn ứng viên. Bỏ qua `date_expiry`; tra đúng `org_structure_id` trong ảnh chụp lịch sử. | `AttendanceLegacyRoster::latestOnOrBefore()`, `getShifts()` |
| Mốc lịch đơn vị | Lấy OrgRoster mới nhất của đúng ID đơn vị với `date_effective <= D 00:00:00`. Lấy thứ của D và tuần ISO từ PHP `format('W')`. Tuần lẻ hậu tố 1, chẵn hậu tố 2. Trả một ID dương hoặc mảng rỗng. | `AttendanceLegacyRoster::getShifts()` |
| Diễn giải giờ | Gắn giờ vào ngày D. Giờ kết thúc nhỏ hơn hoặc bằng giờ bắt đầu được đưa sang D+1. Break và giờ đêm điều chỉnh theo thứ tự mốc. Khi thiếu giờ bắt đầu/kết thúc, hàm báo lỗi; Workday cũng báo lỗi nếu ID ca được chọn vắng trong tập Shifts đã nạp. | `AttendanceLegacyRoster::getShiftTimes()`; `WorkdayAnalysisService::analyse()` |

Cây dùng để tìm và chọn đơn vị trên UI. Resolver dùng ID lịch sử ngay cả khi tổ chức hiện đã xóa hoặc cây thay đổi. Resolver không duyệt cha/con và không tra đơn vị hiện tại trên Employees. `status` và phương thức tính công không nằm trong điều kiện chọn lịch. Ca 0/NULL là thiếu ô, còn `Off` là một loại lịch riêng. [Resolver và quy tắc thời gian](../../../hrm/src/Service/AttendanceLegacyRoster.php) · [Workday V1](../../../hrm/src/Service/WorkdayAnalysisService.php)

## Consumer và mốc công

- Workday chọn grade cho đầu ngày bằng `gradeOnDay()`, dùng lịch để nhận diện ngày có ca, gắn log, xử lý nghỉ và phân biệt ngày trống theo Holiday/Weekend. Tăng ca có nhánh đối chiếu ngày không có ca trong `analyseOvertime()`. Nhân viên nghỉ việc từ ngày nghỉ và nhân viên chưa đến ngày vào làm được runner bỏ qua. [WorkdayAnalysisService](../../../hrm/src/Service/WorkdayAnalysisService.php) · [AttendanceLegacyWorkday](../../../hrm/src/Service/AttendanceLegacyWorkday.php)
- Attendance lấy grade cho kỳ qua `AttendanceLegacyGrade::available()` và dùng WorkHistory cuối kỳ để gắn header. Nhánh thiếu Workday và `NoInOut` gọi `synthesizeNoInOut()` với cùng bộ chọn ca. Quy tắc công chuẩn và loại nghỉ nằm trong cấu hình grade và engine công. [AttendanceCalculationService](../../../hrm/src/Service/AttendanceCalculationService.php) · [AttendanceLegacyGrade](../../../hrm/src/Service/AttendanceLegacyGrade.php) · [Phụ thuộc grade](att-grade-algorithm-dependencies.md)
- LeaveDays và Overtimes là đầu vào của runner V1. Trực khi bật cờ là dữ liệu nghiệp vụ bổ sung, với hai cờ độc lập. Báo cáo dùng kết quả tổng hợp từ các bước công và ca đã áp dụng. [Kiến trúc](attendance-architecture.md) · [Dependencies](../migration/attendance-dependencies.md)
