# Bộ ca Workday Analysis

Fixture tổng hợp dùng tháng 12/2025 và dữ liệu đầu tháng 01/2026. PHPUnit dùng SQLite mỗi test và TableLocator độc lập; smoke chạy source PHP V1 và V2 trong hai tiến trình với cùng schema subset, cùng timezone và dữ liệu. Object datetime, audit string và các enum được so ở điểm persistence.

| ID | Đầu vào hoặc thao tác | Kỳ vọng theo V1 |
| --- | --- | --- |
| WD-01 | Ca 22:00–06:00 ngày 31/12, log đúng 21:00/07:00, ngày 01/01 là lễ | Chọn đúng hai biên, ngày công vẫn 31/12, phân bổ giờ giao lễ sau trừ break. |
| WD-02 | Vào làm ngày 15, nghỉ ngày 16, hai máy cùng giây | Chỉ sinh ngày 15; cùng timestamp có thể là hai lượt. |
| WD-03 | Đơn vị lịch sử chuyển lúc 13:30, grade mới mốc 0h | Ca cũ ngày chuyển; ngày sau grade mới và ca mới. |
| WD-04 | Manual NULL active có mốc có giờ, Machine cùng ngày và tháng trước | Giữ Manual và Machine tháng trước, soft-delete Machine trùng trong tháng, không sinh đè Manual. |
| WD-05 | Off và log hợp lệ | Bỏ lịch đơn vị, nhận cặp log qua dò ca ngày nghỉ. |
| WD-06 | Thiếu WorkHistory | Không fallback theo Employees, tạo Weekend/Holiday phù hợp. |
| WD-07, WD-08 | Một log Out trước midpoint hoặc log In đúng midpoint | Cả hai chọn Out và trạng thái MissIn. |
| WD-09 | Không log và có lịch ngày lễ, bản ghi khác lệch 1 giây | Lễ đúng nửa đêm có nhánh phép lễ, ngày lệch 1 giây vẫn chạy ca thường. |
| WD-10 | FirstHalfShift và trễ/về sớm lẻ giây | Nhánh đổi ngưỡng tại break_end, công thức LateMin × 2 áp đúng phút. |
| WD-11 | MiddleShift giao thời gian trễ và thai kỳ Late | Hạ số phút giao, giữ phân loại và giờ thai kỳ của V1. |
| WD-12 | FirstHalfShift + LastHalfShift với cặp log | Full, Extraordinary, giữ log. |
| WD-13 | NoInOut và đơn Pending | Dùng giờ ca vì đơn chưa Approved. |
| WD-14 | WDeposit với một lượt thiếu cuối kỳ | Root giữ mốc thiếu, giờ xử lý điền khi đủ điều kiện. |
| WD-15 | Full remove_holiday overlap qua ngày lễ, không có ca | Holiday không nhận leave type mặc định. |
| WD-16, WD-17 | Ca archive, thiếu assignment grade | Skipped có lý do, không lưu ngày công của hai người. |
| WD-18 | Có assignment nhưng type archive | Không dùng grade mặc định từ hồ sơ; engine nhận cấu hình rỗng như V1. |
| WD-19 | OT và Duty/Rest Approved, thêm Duty Draft | Duty summary có giá trị khi bật; giờ và kết quả giữ nguyên; không lấy đơn OT. |
| WD-20 | Công tác thực tế chồng lễ và thai sản | Lần lượt sử dụng nhánh holiday, business và maternity theo ngày. |
| WD-21 | Switch/Daily cùng hiệu lực, log qua đêm | Lấy Switch và giữ giây ghép log D/D+1. |
| WD-22 | Assignment grade cùng timestamp | Giữ thứ tự đầu vào của fixture. |
| WD-23 | Hai ca giờ trùng cho ngày Off | Skipped theo V1, đề nghị chọn ca thủ công. |
| WD-24 | Ca bắt đầu 00:00, log tháng trước trong đệm | Window truy vấn tháng loại log tháng trước; 00:00 ngày đầu vẫn được lấy. |
| WD-25 | Ca đêm, ngày sau Off | Giờ sau nửa đêm phân loại ngày nghỉ, tách giờ đêm và ngắt break. |

Các ca bổ sung kiểm 403/405, 422, ID sai, empty scope, 100 người, phân trang, nhân viên nghỉ việc, cờ trực ngày đầu tháng, duplicate raw của hai máy, ghi audit, thất bại giữa insert và rollback, chạy lập lại và exit code. [Fixture và phép chạy](../../tests/smoke/workday-v1-parity.php) · [PHPUnit](../../tests/TestCase/Controller/WorkdaysTest.php)

Các ca importer về mã thẻ chưa map, lỗi SQL Server, kết quả rỗng, duplicate source/target, bản ghi muộn, cursor, failure một phần, retry và khóa chưa thể chạy do thiếu contract. Kiểm điều chỉnh Manual và quy trình chốt kỳ cần phạm vi nghiệp vụ được xác nhận.
