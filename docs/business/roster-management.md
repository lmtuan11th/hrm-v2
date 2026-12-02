# Ca, phương thức và lịch làm việc

| Nguồn | Vai trò nghiệp vụ | Kiểm tra khi chuyển |
| --- | --- | --- |
| Shifts | time_start/end, giờ nghỉ, giờ đêm, cửa sổ log, work_hours/paid_hours và cờ xử lý nửa ca/thai kỳ. | Bảo toàn ca qua nửa đêm, mốc bằng, giờ thiếu, kiểu TIME/DATETIME và liên kết khi xóa. |
| AttGradeTypes | tracking_method_type, method_count_type, kỳ công/phép/OT, công thức và mã nghỉ tự động. | Đối chiếu số ngày tháng, biểu thức thật và 4 LeaveTypes liên quan. |
| AttGrades | Gán loại phương thức cho nhân viên theo date_effective. | Thử hiệu lực trước/trong kỳ và trùng employee/date_effective. |
| Rosters | Lịch cá nhân có date_start/date_end, Off/Switch/Daily và 7 ô ca. | Kiểm bỏ trống ca, trùng tổ hợp lịch, hết hiệu lực và chọn ca theo ngày. |
| OrgRosters | Lịch đơn vị theo date_effective, 14 ô ca tuần lẻ/chẵn. | Kiểm trùng đơn vị/ngày, WorkHistories, năm mới/tuần ISO. |

Các danh mục có trang riêng. Field, filter và quyền từng trang xem [Shifts](../requirements/shifts.md) · [AttGradeTypes](../requirements/att-grade-types.md) · [AttGrades](../requirements/att-grades.md) · [Rosters](../requirements/rosters.md) · [OrgRosters](../requirements/org-rosters.md).

## Chọn lịch trong engine

1. Lọc lịch cá nhân có hiệu lực tại nửa đêm ngày tính. Có Off thì trả rỗng. Nếu không, thử Switch rồi Daily, trả ca đầu tiên có ô thứ tương ứng. Có lịch cá nhân nhưng thiếu ô ca thì trả rỗng. [AttendanceLegacyRoster::getShifts](../../../hrm/src/Service/AttendanceLegacyRoster.php#L22)
2. Khi không có lịch cá nhân, tìm WorkHistory hiệu lực mới nhất theo ngày, lấy đơn vị, tìm OrgRoster gần nhất tính tới ngày. Tuần lẻ dùng hậu tố 1, chẵn dùng 2. Resolver có thể inject, mặc định PHP format W theo ISO. [getShifts](../../../hrm/src/Service/AttendanceLegacyRoster.php#L52) · [latestOnOrBefore](../../../hrm/src/Service/AttendanceLegacyRoster.php#L128)
3. Bind time_start/end sang ngày quy chiếu. Đẩy end sang hôm sau nếu <= start. Break và night được gắn theo thứ tự mốc. Nếu thiếu break, hai mốc trùng ở giữa ca; nếu thiếu night, hai mốc bằng giờ vào. [AttendanceLegacyRoster::getShiftTimes](../../../hrm/src/Service/AttendanceLegacyRoster.php#L73)

AttendanceCatalogService kiểm metadata, tham chiếu, loại enum, khoảng ngày và khả năng xóa khi được sử dụng. Giữ riêng chọn grade theo ngày của Workday và theo cuối kỳ của Attendance. Cần xác nhận tie cùng thời điểm, quy ước tuần C# và writer WorkHistories trước khi chạy hồi quy ISO, Off, ca thiếu và ca qua tháng. **NOT_TESTED**. [CatalogService](../../../hrm/src/Service/AttendanceCatalogService.php#L51) · [Workday](workday-analysis.md) · [Attendance](attendance-calculation.md)
