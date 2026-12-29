# Payroll Phase 10 — Danh sách vấn đề chờ duyệt

29/12/2026 · Nền `981774d` · [Báo cáo](phase-10.md) · [UAT](phase-10-uat.md)

Mức độ theo tác động nếu điều kiện xảy ra. Kết quả tái hiện chỉ áp dụng cho fixture cô lập. Chưa xác nhận có dữ liệu bị ảnh hưởng tại hệ thống đích. Các phương án và test dưới đây là đề xuất chờ duyệt.

## P10-01 · P0 · Báo cáo cộng hai bảng lương đã khóa của cùng người và tháng

- **File và nguyên nhân.** `src/Service/Report/PayrollReportService.php` trong records, accumulate và report. `src/Service/Payroll/PayrollResultService.php` trong verifyStoredResults. Khóa duy nhất theo người và tháng chưa có trên payrolls. Kiểm tra audit theo ID không kiểm tra tính duy nhất của kỳ. Phase 08 có bước kiểm tra riêng trong review, báo cáo không gọi bước đó.
- **Tái hiện.** Dùng `PayrollPhase09Test`, gọi save hai lần với ID 1 và 2, cùng nhân viên 2, lịch sử 2, tháng 12/2026, Locked, F=125, SUM, tiền tệ 1. Dữ liệu mô phỏng import cũ thiếu audit. Gọi summary và xem phiếu ID 2 sau khi bật F.
- **Hiện tại và mong đợi.** Hiện đếm 1 nhân viên, 2 bảng lương, tổng F=250, vẫn xem được phiếu thứ hai. Mong đợi chặn kỳ trùng và yêu cầu đối soát, không chọn tùy ý bản nào. Phép tính 125 × 2 có thể làm sai nghiêm trọng số liệu chi trả và đối soát.
- **Sửa tối thiểu.** Kiểm tra trùng theo lô cho cặp nhân viên và tháng trước khi lọc hẹp vào ID, nhóm, trạng thái hoặc trang. Chặn export và phiếu tương ứng bằng thông báo chung, giữ phạm vi quyền. Không tự xóa dữ liệu. DBA kiểm tra số nhóm trùng trước khi quyết định ràng buộc.
- **Test cần thêm.** Hai ID cùng kỳ, khác lịch sử, khác trạng thái, khác trang, một bản xóa mềm, khác kỳ và người ngoài phạm vi. Kiểm tra cả danh sách, tổng, XLSX và in. Bước kiểm tra trước triển khai dùng `data/payroll_phase08_preflight.sql`.

## P10-02 · P1 · Cộng trùng thưởng qua phép nhân hoặc ABS

- **File và nguyên nhân.** `src/Service/Payroll/PayrollFormulaValidator.php` trong productAmounts chỉ truyền dấu nguồn qua biến, cộng, IF và ROUND. Các phép khác trả tập rỗng. `src/Service/Payroll/PayrollDeductionService.php` kiểm tra nguồn giữa các khoản thu nhập, không đếm số lần xuất hiện trong một biểu thức.
- **Tái hiện.** Dùng NV03 có một thưởng Monthly 125. Đặt F thành `ProductBonus + ProductBonus`, rồi thử `ProductBonus + ProductBonus * 1` và `ProductBonus + ABS(ProductBonus)`.
- **Hiện tại và mong đợi.** Công thức đầu bị chặn. Hai công thức sau trả 250, không cảnh báo. Mong đợi nhận diện cùng khoản thưởng trong hai vế và chặn trước khi lưu. Lỗi tăng thu nhập, có thể kéo theo sai thuế.
- **Sửa tối thiểu.** Truyền nguồn tiền qua các nút số và bí danh khi kiểm tra phép cộng. Giữ nhánh IF thay thế nhau và phân biệt tham chiếu trong điều kiện với nguồn cộng.
- **Test cần thêm.** Nhân 1, chia 1, ABS, làm tròn, tham chiếu trung gian, thưởng chuyển kỳ, IF hai nhánh, hai khoản độc lập và trường hợp chỉ dùng thưởng để so sánh.

## P10-03 · P1 · Cộng tiền khác loại hoặc thiếu mã tiền

- **File và nguyên nhân.** `src/Service/Payroll/Provider/SalaryProvider.php`, `AllowanceProvider.php`, `ProductPayrollProvider.php` và `src/Service/Payroll/PayrollDeductionService.php`. Kiểm tra tiền tệ hiện theo từng nguồn. Với Phase 06, điều kiện isset bỏ qua ID NULL. Nhóm không có chính sách đang hiệu lực chưa đối chiếu giữa lương và phụ cấp.
- **Tái hiện.** NV01 dùng lương 15.000.000 C1 và phụ cấp 500.000 C2. Đặt F=`BasicSalaryNew + UsualAllowance_A`. NV04 giữ cấu hình thuế C1, đổi F thành BasicSalaryNew, mức 1.000, tiền tệ NULL rồi thử C2.
- **Hiện tại và mong đợi.** NV01 trả 15.500.000. NV04 với NULL vẫn có G=1.150, N=700, với C2 thì bị chặn. Mong đợi chặn cộng khác loại tiền hoặc nguồn tiền bắt buộc chưa rõ. Kết quả và snapshot có thể sai đơn vị.
- **Sửa tối thiểu.** Đối chiếu loại tiền của các biến tiền thực sự tham gia từng khoản trước khi tính, kể cả nhóm chưa dùng Phase 06. Thiếu mã cần đối soát. Không tự quy đổi.
- **Test cần thêm.** Cùng tiền tệ, hai tiền tệ, NULL, tiền lương theo mốc, phụ cấp, thưởng, công thức trung gian, trường hợp chỉ có công hoặc hệ số.

## P10-04 · P1 · Lịch sử công tác có thể mất liên kết với lương

- **File và nguyên nhân.** `src/Service/WorkHistoryService.php` trong delete và ensureUnprocessed kiểm tra hợp đồng, phụ lục, công và trực. Chưa kiểm tra trực tiếp nguồn lương, thưởng, kết quả công việc. `src/Service/Payroll/Provider/EmployeeProvider.php` chỉ chọn lịch sử còn hiệu lực. `PayrollResultService::visible` yêu cầu khớp lịch sử.
- **Tái hiện.** Kiểm tra tĩnh đường ghi. Trong fixture Phase 09 có một bảng lương Locked, mô phỏng lịch sử 2 bị xóa mềm. Đọc lại chi tiết. Chưa xác minh API xóa lịch sử trên dữ liệu đủ các điều kiện nghiệp vụ.
- **Hiện tại và mong đợi.** Báo cáo từ một dòng xuống 0 dù bảng lương còn tồn tại. Cần ngăn thay đổi làm mất liên kết, đặc biệt khi lương theo kết quả độc lập với công. Không mở rộng quyền truy cập lịch sử đã xóa để khắc phục.
- **Sửa tối thiểu.** Duyệt bổ sung kiểm tra tham chiếu khi ghi lịch sử, đối soát bản ghi mồ côi bằng truy vấn chỉ đọc. Chủ nghiệp vụ xác nhận cách xử lý dữ liệu cũ.
- **Test cần thêm.** Lịch sử có payrolls, payroll_bonuses, product_personals, product_analyses, có và không có công. Thử xóa, đổi đơn vị, sửa hiệu lực, chuyển lịch sử và truy cập sau chuyển đơn vị.

## P10-05 · P1 · Nguy cơ cộng trùng công và khoản phụ cấp do cấu hình

- **File và nguyên nhân.** `src/Service/Payroll/Provider/AttendanceProvider.php` đọc công đã gồm điều chỉnh. `src/Service/Payroll/PayrollFormulaValidator.php` chưa nhận diện quan hệ giữa công tổng và dữ liệu thành phần. Đây là rủi ro cấu hình, chưa có bằng chứng công thức thật sử dụng sai.
- **Tái hiện.** NV02 chạy lần lượt `PaidWorkDay + DutyAdjustmentDays`, `PaidWorkDay + PaidLeaveHours / 8`, `OvertimeHours_OT1 + OvertimeHoursItem_OT1`. NV01 thử `UsualAllowance_A + UsualAllowance_A`.
- **Hiện tại và mong đợi.** Kết quả lần lượt 8, 8, 5 và 1.000.000. Nếu mục tiêu chỉ lấy số đã ghi nhận thì cần 7, 7, 2,5 và 500.000. Bộ tính thực hiện đúng biểu thức nhưng thiếu cảnh báo giao nguồn. Khi áp dụng sai có thể trả thừa.
- **Sửa tối thiểu.** HR xác nhận ý nghĩa từng khoản. Cảnh báo tại cấu hình hoặc preview cho nguồn có khả năng giao nhau. Chỉ chặn khi cùng khoản được cộng hai lần có đủ căn cứ. Giữ công thức hợp lệ dùng dữ liệu làm điều kiện hoặc trả phụ trội.
- **Test cần thêm.** Trực và ra trực có dấu âm, phép có lương, tăng ca theo tổng và chi tiết, phụ cấp theo vị trí và loại, cùng mã lặp, điều kiện IF, phép tính độc lập.

## P10-06 · P2 · Duyệt hàng loạt phát sinh nhiều lần đọc

- **File và nguyên nhân.** `src/Service/Payroll/PayrollWorkflowService.php` trong apply gọi preview cả tập rồi gọi lại preview từng ID trong transaction. `PayrollResultService::review` kiểm tra trạng thái, lịch sử và nguồn. `PayrollCalculationService::sourceHashes` dựng lại context.
- **Tái hiện.** Lưu 100 bản nháp, chia hai lô 50. Preview approve rồi đo apply với 100 token. Hiện 9.062 query, 2.243,69 ms, truy vấn chậm nhất 1,1 ms trên SQLite. Mong đợi hạn chế đọc lặp, vẫn kiểm tra phiên bản dưới khóa. Rủi ro tăng độ trễ theo số người và độ trễ mạng.
- **Sửa tối thiểu.** Đo phân rã truy vấn trên MariaDB trước. Thử tái sử dụng cấu hình bất biến trong một request và thu hẹp truy vấn xác nhận theo ID. Giữ kiểm tra nguồn, quyền, audit và rollback.
- **Test cần thêm.** Đếm query ở 1/50/100 người, thay đổi quyền, nguồn, token và trạng thái giữa hai lượt, hai phiên cạnh tranh cùng nhân viên.

## P10-07 · P2 · Nhãn lịch sử và phiếu sau đổi công thức

- **File và nguyên nhân.** `src/Service/Payroll/PayrollResultService.php` page lấy nhãn hiện hành. `src/Service/Payroll/PayslipService.php` project yêu cầu biểu thức hiện hành trùng snapshot. `src/Service/Report/PayrollReportService.php` dùng tên đã lưu.
- **Tái hiện.** Khóa bản chỉ có F tên Tổng thử. Đổi tên thành New label, sau đó đổi biểu thức F thành PaidWorkDay. Hiện bảng tháng dùng New label, báo cáo vẫn dùng Tổng thử (F), phiếu trả 409 khi không còn dòng hợp lệ. Mong đợi nhận biết rõ phiên bản và có quy trình in lại đúng bản cũ khi được cấp phép.
- **Ảnh hưởng và sửa tối thiểu.** Đối soát khó và có thể không in được phiếu cũ. Giữ quy tắc ẩn hiện tại, ưu tiên nhãn lịch sử trên bản khóa và hiển thị lý do thiếu dòng. HR xác nhận chính sách phiên bản mẫu trước khi mở in lại.
- **Test cần thêm.** Đổi tên, kiểu, biểu thức, nhóm, cờ ẩn, xóa mềm, ID công thức mới cùng mã, phiếu nhiều dòng, JSON và HTML.

## P10-08 · P2 · Quyền xem tổng hợp có thể suy ra tiền cá nhân

- **File và nguyên nhân.** `src/Controller/PayrollReportsController.php` filters yêu cầu detail_view khi chọn cá nhân. `src/Service/Report/PayrollReportService.php` tổng hợp theo đơn vị hoặc nhóm không có ngưỡng số người. Đây là rủi ro phân quyền theo chính sách tổ chức.
- **Tái hiện.** Tài khoản chỉ có summary_view xem đơn vị có một nhân viên, một bảng lương. API trả 200 với 1 dòng F=125. Lọc đơn vị ngoài cây trả 0 dòng. Lọc employee_id=2, gọi detail hoặc export đều trả 403. Mong đợi mức công khai phù hợp với vai trò được duyệt.
- **Ảnh hưởng và sửa tối thiểu.** Có thể suy ra thu nhập cá nhân trong phạm vi được cấp. Tách vai trò xem tổng hợp và chi tiết, thống nhất ngưỡng hiển thị, bao gồm dòng tổng và tệp Excel, nếu HR yêu cầu. Không tự gán quyền hoặc đưa ra ngưỡng mặc định.
- **Test cần thêm.** Nhóm một người, nhóm nhiều người, tổng sau lọc, so sánh hai tập giao nhau, drill-down và export. Xác nhận với người phụ trách dữ liệu.

## P10-09 · P3 · Nhãn điều hướng chưa nhất quán

- **File và nguyên nhân.** `src/Controller/PayrollTablesController.php`, `SalaryRanksController.php`, `SalaryRankDetailsController.php`, `ProductGroupTypesController.php`, `ProductsController.php`, `ProceduresController.php` dùng chuỗi breadcrumb riêng. Menu ở `config/menu.php` và `config/payroll_results_menu.php`. Màn hình kết quả Phase 07 có tiêu đề ghi đè tại `templates/element/PayrollCatalogs/page.php`.
- **Tái hiện.** Đối chiếu đường dẫn điều hướng của các danh mục với menu. Hiện có Lương, Cấu hình lương và Lương sản phẩm ở các danh mục. Mong đợi dùng Tiền lương và đúng nhóm menu, giữ tên chuyên môn khi thực sự là danh mục sản phẩm.
- **Ảnh hưởng và sửa tối thiểu.** Người dùng khó tìm lại danh mục. Đồng bộ nhãn trong view/controller liên quan, giữ route và mã nghiệp vụ.
- **Test cần thêm.** Kiểm tra breadcrumb, tiêu đề, modal, thông báo và tên tệp xuất cho từng mục, kể cả giao diện hẹp.
