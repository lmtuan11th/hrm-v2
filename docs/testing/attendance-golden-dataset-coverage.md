# Phase 16.6 — Golden dataset coverage

Tái dùng WorkdayFixture, AttendanceFixture, resolver smoke và ca Phase 15.11. Phần mới chỉ thêm 7 nhân viên synthetic vào chế độ `--acceptance` của Attendance smoke. Baseline 25 ca giữ nguyên nội dung JSON trong hai checkout khi không dùng cờ. Expected lấy trực tiếp V1 trên dataset tương đương.

| Nhóm | Bằng chứng tái dùng | Bổ sung 16.6 | Còn mở |
| --- | --- | --- | --- |
| Employee lifecycle và lịch sử | WD-01/02/03/06/24, AT-09/19/21/22, EmployeesTest | AT-26 đổi org/grade, archived và future history. AT-29 no WorkHistory có lịch cá nhân. AT-31 archived excluded. AT-32 Inactive còn trong scope | Status dữ liệu thật và xử lý hồi tố chưa được chủ nghiệp vụ chốt |
| Grade/Org/roster | RES-01–23, WD-03/13–18/21–23, AT-03/09/16/19/23 | AT-26 contexts theo ngày và work_history_id cuối kỳ | Cùng ngày/mốc chồng, RedExpress C# nguồn và tuần ISO vs C# |
| Thời gian và logs | WD-01/02/07/08/10/21/24, AT-01/02/20/25 | AT-26 ca đêm với lượt OUT D+1, AT-27 sát giây trước biên ca | SQL Server dedup/replay và timezone deploy |
| Phép và tăng ca | WD-09–15, AT-03–08, AT-17 | AT-27 đơn khác nhau + Pending, OT 0,25/0,75 · AT-29 phép hai tháng · AT-30 ngày lễ, Pending leave và OT 0,50 | OT âm, overlap và kỳ khóa chờ quyết định |
| Duty/Rest và conflict | WD-19/20 và AT-11–15/24 | AT-28 Workday từ log → ra trực chiều + snapshot, delta 0,50 | Xung đột ngày nghỉ/lễ và dữ liệu duyệt thực theo toàn bộ policy |
| Persist và an toàn | AT-20/22 và AttendancesTest/WorkdaysTest | Lưu Workday trước Attendance, đối chiếu một kỳ mới bằng chính input qua tháng, record identity và replay trace | FOR UPDATE đa kết nối, rollback MySQL và round trip scale |
| Manual và nghiệp vụ sống | Predictable guards và kết quả fixture | Đánh giá ngữ nghĩa readiness | MANUAL_BUSINESS_ACCEPTANCE NOT_TESTED, chưa có kỳ đã ẩn danh sẵn |

[Matrix](attendance-business-acceptance-matrix.md) · [Smoke](../../tests/smoke/attendance-v1-parity.php) · [Fixture bổ sung](../../tests/Support/AttendanceAcceptanceFixture.php).
