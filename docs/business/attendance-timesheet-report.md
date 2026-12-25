# Bảng chấm công theo kỳ

> Cập nhật 20/12/2026. Trên phương án B, mã trực và thống kê lấy từ kết quả đã lưu. Mở [hướng dẫn trực](duty-verification-reporting.md) để xem sơ đồ, cách đọc các cột mới, nguồn lịch sử và cấu hình. Quy tắc xác nhận lại lịch đêm bên dưới dành cho schema trước phương án B.

RP · 17/12/2026 · IMPLEMENTED / UAT_PENDING

Báo cáo giúp nhân sự xem công đã lưu theo đơn vị, tra cứu từng ngày, phát hiện dữ liệu thiếu và xuất bảng ký nhận. Chỉ người có [quyền báo cáo](../development/hrm-reporting-architecture.md) mới được đọc. Không có thao tác ghi, chốt kỳ hoặc tính lại công.

## Sử dụng

1. Mở **BÁO CÁO → Báo cáo chấm công → Bảng chấm công**. Chọn tháng bắt buộc. Có thể tìm nhân viên theo mã hoặc tên, chọn đơn vị cha và con, địa điểm, loại nhân viên, hợp đồng cuối kỳ, phương thức hoặc trạng thái dữ liệu.
2. Nhấn **Tìm kiếm**. Khi có nhiều khoảng ngày, chọn một kỳ. Xem phạm vi ngày, thời điểm truy xuất, tổng và cảnh báo của toàn bộ kết quả. Mỗi trang có tối đa 50 nhân viên. Kéo ngang để xem ngày, thứ, công và phép.
3. Nhấn tên nhân viên để xem số nguồn, tham chiếu, chênh lệch và cảnh báo. Di chuột hoặc nhấn ô ngày để xem nguồn ký hiệu, đơn đã duyệt, thời gian nghỉ và chi tiết công. **Ký hiệu công** gồm [danh mục có hiệu lực](attendance-symbol-mapping.md) và các loại nghỉ xuất hiện trên toàn bộ kết quả lọc.
4. Nhấn **Xuất Excel** sau khi tìm kiếm. Thay đổi bộ lọc hoặc dữ liệu nguồn cần tra cứu lại. **Làm mới** đặt lại bộ lọc. Nếu vượt giới hạn xuất, thu hẹp nhóm nhân viên. File chứa dữ liệu nhân sự, chỉ lưu ở nơi được phép.

## Đối chiếu trực

1. Chọn loại trực, chính sách hiệu lực, quy tắc ra trực và ca đêm nếu có. Tại Phân công trực, chọn nhân viên và ngày bắt đầu, gửi duyệt rồi duyệt. Tại Ra trực, kiểm tra đơn gợi ý hoặc tạo đơn gắn đúng lịch. Chọn phần nghỉ thực tế, gửi duyệt rồi duyệt.
2. Với kỳ được phép xử lý, xem trước phân tích ngày công và tính công theo phạm vi đã chọn. Kiểm tra cảnh báo trước khi ghi từng bước. Chức năng thay thế kết quả và điều chỉnh ra trực có điều kiện riêng. Báo cáo không chạy lại hai bước này.
3. Chọn tháng, nhân viên, mở ô xanh để xem lịch, chính sách, căn cứ xác nhận và điều chỉnh theo ngày. Ví dụ ngày 10/12/2026 có công ngày đầy đủ và cặp phê duyệt đúng nguồn cho ngày 11 thì hiển thị X/T. Nếu duyệt sau thời điểm tính đã biết, giữ kết quả gốc và yêu cầu đối soát. Ngày 11 có đơn nghỉ cả ngày và log làm việc phải kiểm tra riêng.
4. Nhấn tên nhân viên hoặc xem sheet **Tổng hợp trực** khi có số liệu. Lượt chỉ tính khi đã xác nhận, đủ chi tiết công và không có xung đột. Chỉ hiện tổng giờ khi mọi lượt đều có giờ làm đã lưu đúng khung ca đêm. Ngày ra trực đếm ngày có kết quả nghỉ, kể cả nghỉ một phần. Công điều chỉnh là tổng chênh lệch có dấu, đã nằm trong công hưởng lương.

Phiên bản xuất gồm nguồn xác nhận và điều chỉnh. Thay đổi kết quả sau khi xem cần tải lại trước khi xuất. Mã tùy chọn `NightDuty` dùng cho chỉ trực đêm. HR có thể khai báo T với ngày hiệu lực và trọng số đã duyệt. Khi thiếu mã, giữ ký hiệu nền kèm cảnh báo.

Với RT cả ngày, engine có thể tự ghi loại nghỉ thiếu log trước khi tính điều chỉnh. Chỉ bỏ qua loại này lúc ghép ký hiệu nếu khớp phương thức, đủ giờ ca, không có log, có đúng đơn và điều chỉnh tương ứng, không giao đơn nghỉ hay nghiệp vụ khác. Giữ nguyên chi tiết nguồn để đối soát.

## Kỳ, nhân viên và đơn vị

- Đọc `attendances.attendance_month` trong tháng từ ngày đầu đến trước tháng kế. Không tìm thấy cặp ngày đầu/cuối đã đóng băng trên bản tổng. Dùng AttendanceLegacyGrade::available với `att_grades.date_effective` và AttendanceLegacyPeriod::build với `att_grade_types.w_from/w_end` để phục dựng. Nếu từ ngày 26 đến 25, tháng 01/2026 cho 26/12/2025–25/01/2026. Sinh cột từng ngày từ đầu đến hết kỳ. Không trộn các kỳ. Thiếu phương thức thì dùng tháng lịch làm khung tra cứu kèm cảnh báo. Thay đổi phương thức sau khi tính hoặc chi tiết ngoài kỳ cần kiểm tra lại.
- Đọc nhân viên có bảng công hoặc thời gian làm việc giao kỳ. `employees.date_employment` tính từ ngày vào, `date_quit` loại từ ngày nghỉ. Ưu tiên dữ liệu đã lưu nếu hồ sơ hiện tại khác. Nếu thiếu bảng công, phân biệt đã có `workdays` với chưa phân tích. Nếu nhiều bản tổng cùng tháng, cảnh báo và không cộng các bản trùng.
- Ưu tiên `attendances.work_history_id` khớp nhân viên trong `work_histories`. Khi thiếu ID, chọn lịch sử mới nhất còn hiệu lực cuối kỳ theo `date_effective/date_expiry`. Liên kết sai, thiếu hoặc trùng ngày hiệu lực cao nhất thì đưa vào **Chưa xác định đơn vị**. Điều chuyển giữa kỳ vẫn chỉ có một dòng. Bộ lọc dùng `org_structure_id/location_id/employee_type_id` của phân công tìm được. Tên và thứ tự theo `org_structures.org_structure_name/order_number` hiện có. Tên, cây, ca và danh mục cũ có thể không phục dựng hoàn toàn khi dữ liệu đã bị thay đổi.
- Hợp đồng chỉ xét khoảng ngày `contracts.date_start ≤ cuối kỳ`, `date_end` trống hoặc từ cuối kỳ trở đi. Hiển thị không thấy, một hoặc nhiều hợp đồng. Cần xác nhận nếu HR muốn phân biệt thử việc, chính thức hay trạng thái phê duyệt. Chưa dùng trạng thái chốt kỳ.

## Đọc ngày nghỉ

- Ưu tiên ba ô loại nghỉ và giờ tương ứng trong chi tiết công. Mã và tên lấy từ danh mục loại nghỉ còn hoạt động. Một mã mới có thể hiển thị ngay cả khi chưa được cấu hình quy đổi.
- Nếu chi tiết chưa ghi nhận nghỉ, báo cáo tra đơn đã duyệt giao kỳ. Khi không có xung đột, ô hiển thị mã từ đơn với gạch chân màu vàng và cảnh báo trong **Đối soát**. Nếu đơn khác kết quả đã lưu, kiểm tra cả hai nguồn trong chi tiết. Giờ hưởng công riêng lẻ không chứng minh nhân viên có đi làm.
- Nghỉ nửa ca chỉ ghép ký hiệu làm việc khi có cặp log, giờ làm và thứ tự hai phần ca phù hợp. Thiếu log phần còn lại vẫn có cảnh báo. Nghỉ giữa ca hiển thị khoảng giờ của đơn. Hai nửa ca khác loại hiển thị theo thứ tự đầu và cuối ca. Khi chưa rõ thứ tự, các mã cách nhau bằng dấu · và cần đối soát.
- Nếu sai hoặc thiếu ngày công, kiểm tra lịch ca, ngày lễ và đơn đã duyệt trước khi phân tích lại. Nếu phân tích đã đúng nhưng chi tiết tính công còn thiếu, người có quyền kiểm tra và tính lại kỳ theo quy trình. Kỳ đã chốt cần xử lý theo quy trình điều chỉnh của đơn vị.

## Từng cột và nguồn

Trong bảng, A là một bản `attendances` duy nhất của tháng, I là `attendance_items` theo A.id. Giá trị ngày dùng số nguồn, hiển thị hai chữ số thập phân trong Excel. Phần tham chiếu lấy từ các ký hiệu xác định được. Tham chiếu đầy đủ cần ít nhất một ngày xác định, không thiếu chi tiết, không có ngày chưa rõ trong thời gian làm việc, không có dữ liệu ngoài kỳ.

| Cột | Nguồn | Đơn vị và cách đọc |
| --- | --- | --- |
| STT | Thứ tự nhóm rồi employees.code, id | Liên tục giữa các trang |
| MSNV, Họ và tên | employees.code, employee_name | Chuỗi, giữ số 0 đầu |
| Tình trạng hợp đồng | contracts | Số hợp đồng bao phủ cuối kỳ theo quy tắc trên |
| Ngày và thứ | Kỳ và I.attendance_date, duty_daily_adjustments.work_date | Khóa YYYY-MM-DD, hiển thị dd/mm và thứ. Giữ ngày gốc của ca qua đêm. Nhiều ca hiển thị từng chi tiết, chưa ghép thành một ký hiệu |
| Công thực tế | A.real_work_day | AttendanceLegacyEngine::calculateEmployee đếm mỗi dòng xử lý có tổng giờ làm, cuối tuần và lễ dương. Có thể khác tổng trọng số công |
| Nghỉ phép | A.anl_day_using | Giữ số ngày phép năm đã lưu, kể cả 0. NULL hiển thị trống và không được suy ra từ ký hiệu |
| Nghỉ lễ | Ký hiệu từ I và loại nghỉ lễ của phương thức | Tổng trọng số Nghỉ lễ khi đầy đủ |
| Làm lễ | Ký hiệu từ I.holiday_hours, holiday_night_hours, ca và log | Tổng trọng số Làm lễ khi đầy đủ. Không áp hệ số lương |
| Công nghỉ theo QĐ trễ, sớm, ra ngoài | Chưa có nguồn ngày được duyệt | Để NULL. late_early_count, late_min và early_min không đủ chuyển sang ngày |
| Tồn tháng trước | A của tháng liền trước, anl_day_remain | Ngày, cần duy nhất một bản tháng trước và một bản tháng này. Giữ riêng anl_day_available để tra cứu |
| Cộng trong tháng | A.anl_day_addin | Ngày thực có, không mặc định cộng mỗi tháng |
| Còn lại | A.anl_day_remain | Ngày theo số dư đã lưu, kể cả âm |
| Tổng công | A.paid_work_day | Công hưởng đã lưu sau AttendanceLegacyEngine::calculateEmployee và DutyAdjustmentService khi có. Không cộng thêm trực, lễ hoặc trừ lại vi phạm |
| Số ngày trực, số ca trực | Snapshot trực gắn đúng bảng công | Đếm riêng số ngày bắt đầu và số lịch duy nhất, gồm cả ca có điều chỉnh 0 |
| Công điều chỉnh trực | Snapshot trực và ra trực | Tổng chênh lệch có dấu đã nằm trong công hưởng |
| Ký nhận | Để trống | Dùng khi in |

Các trường anl_day_* có thể thiếu vì luồng Attendance hiện tại không tự phát sinh đủ sổ phép. Chỉ dùng trọng số khi có quy tắc quy đổi đã xác nhận. Ngày chỉ có mã hiển thị làm phần tham chiếu của kỳ chưa đầy đủ. Tổng công và công thực tế tiếp tục lấy từ bảng công.

## Cộng và đối soát

- Mỗi dòng nhân viên đóng góp một lần vào tổng đơn vị và tổng toàn bộ theo bộ lọc. Cộng các số đã biết, làm tròn hai số thập phân mỗi lần cộng theo độ chính xác cột ngày. Cột chưa có số nào giữ NULL. Tổng có thể chỉ bao gồm một phần nhân viên. KPI số đơn vị loại nhóm chưa xác định. Trạng thái cảnh báo, thiếu và chênh lệch có thể giao nhau.
- So số dòng có giờ và tổng giờ nghỉ hưởng lương, không lương, lễ ngày, lễ đêm của I với A. Với Addition, đủ dữ liệu và không có giờ nghỉ hưởng lương, đối soát từng dòng ngoài Weekend bằng I.paid_work_day_formula_result nếu có, kể cả 0. Dòng NULL dùng I.work_paid_hours chia giờ hưởng của ca (shifts.paid_hours hoặc work_hours khi NULL). Cộng điều chỉnh đã lưu một lần ở phía tham chiếu. Khi có kết quả công thức, làm tròn tổng đối soát đến hai chữ số. Với kỳ có giờ nghỉ hưởng lương, giữ tổng đã lưu và bỏ phép so tổng với riêng công làm việc vì chi tiết thiếu tỷ lệ công ty lịch sử. Không chạy lại công thức lịch sử hay tái tính phương pháp trừ. [Công thức và ngoại lệ](../requirements/attendance-formulas.md)
- So từng `target_paid_days` với `base_paid_days + adjustment_paid_days`. Giữ 1.5 và 2 ngày công theo kết quả. Không giới hạn một công mỗi ngày. Không áp chính sách trực mới lên kỳ cũ.
- Khi tham chiếu đầy đủ, so công thực tế với trọng số Công, phép dùng với Phép, tổng công với tổng bốn cột trọng số. Đây là phép so sánh để HR rà soát. Chênh lệch có thể do khác khái niệm và không chứng minh bảng công sai.
- Khi đủ bốn số phép, so số dư với tồn trước cộng phát sinh trừ sử dụng. Cần sổ điều chỉnh để giải thích phần lệch. Không ghi lại kết quả đối soát. Chênh lệch bằng nguồn trừ tham chiếu, kiểm trước định dạng với ngưỡng 0.000001, trình bày tới sáu chữ số thập phân.

## Workbook

`Bang_cham_cong_YYYY-MM.xlsx` gồm **Bảng chấm công** và **Ký hiệu công**. Có thêm **Đối soát** nếu có cảnh báo. Tên tổ chức lấy từ App.companyName, dự phòng App.name hoặc HRM. Bốn cột định danh, các ngày động từ E, nhóm Số ngày công và Phép, tổng và ký nhận. Tổng đơn vị nằm trên dòng tên đơn vị. Cố định E7, A3 ngang, vừa chiều rộng, lặp hàng 1–6, không ép chiều cao. [Hướng dẫn nghiệm thu](../testing/attendance-timesheet-report.md).
