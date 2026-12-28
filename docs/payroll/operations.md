# HRM V2 · Vận hành lương từ thiết lập đến in phiếu

Dành cho HR, kế toán tiền lương và người duyệt. Chọn một kỳ thử nghiệm và một nhóm nhỏ có đủ dữ liệu. Kiểm tra tài khoản, cây đơn vị và quyền từng thao tác. Đối chiếu [Phase 00](phase-00.md), [Phase 05](phase-05.md), [Phase 06](phase-06.md), [Phase 08](phase-08.md) và [Phase 09](phase-09.md) trước khi mở quyền. Muốn duyệt và khóa cần đủ năm cột snapshot và bảng lịch sử thao tác. DBA áp dụng SQL theo môi trường được duyệt.

## Chuẩn bị

1. **Thiết lập nhóm lương.** Trong Danh mục lương, kiểm tra Nhóm lương, Bảng lương, Phương thức tính lương và loại tiền. Gắn nhóm và mẫu đúng vào lịch sử công tác. Kiểm tra ngày hiệu lực, đơn vị và chức vụ. Nếu đổi nhóm giữa tháng, đối soát trước khi tính. [Danh mục](../requirements/payroll-catalogs.md)
2. **Thiết lập lương nhân viên.** Trong Thiết lập lương nhân viên, kiểm tra Phương thức lương nhân viên, Lương cơ bản và Lương bảo hiểm. Chọn đúng lịch sử, ngày hiệu lực, số tiền và tiền tệ. Kiểm tra trùng mốc, khoảng trống và thay đổi giữa kỳ. [Phase 01](phase-01.md)
3. **Thiết lập phụ cấp.** Chọn Phụ cấp thường xuyên hoặc Phụ cấp bất thường. Xác nhận đối tượng, thời hạn, số tiền, tiền tệ và phân loại theo chính sách. Kiểm tra khoản khấu trừ dùng đúng loại bất thường đã cấu hình. [Phase 02](phase-02.md)
4. **Cấu hình công thức.** Trong Cấu hình tính lương → Công thức lương, chọn nhóm hoặc dùng chung. Kiểm tra kiểu kết quả, thứ tự phụ thuộc và các phần tử lưu tổng hợp. Chạy thử với dữ liệu mẫu. Đặt kiểu thống kê SUM cho khoản cộng được theo đơn vị. Đặt cờ, nhóm, thứ tự và in đậm phiếu lương. [Phase 03](phase-03.md)
5. **Chuẩn bị công.** Đối chiếu và lưu bảng công tháng cùng chi tiết ngày. Kiểm tra công chuẩn, thực tế, hưởng lương, phép, trực và tăng ca. Công thức dùng PaidWorkDay từ bảng công đã lưu. Kiểm tra công thức để tránh cộng lại các điều chỉnh đã tính trong công hưởng lương. [Phase 04](phase-04.md)
6. **Chuẩn bị bảo hiểm và thuế.** Xác minh Chính sách bảo hiểm và thuế theo ngày hiệu lực, Hồ sơ bảo hiểm và thuế, Người phụ thuộc và Xác nhận kỳ lương. Kiểm tra căn cứ, điều kiện tham gia, các khoản giảm trừ và ngày chi trả. Chỉ xác nhận chính sách đã được HR duyệt. [Phase 06](phase-06.md)
7. **Chuẩn bị lương thưởng theo kết quả.** Với nhóm áp dụng, kiểm tra định mức, đơn giá và hệ số. Ghi nhận khối lượng, lưu phân tích hoặc phân bổ quỹ nhóm cho đầy đủ thành viên. Đối chiếu hai quỹ và khoản nhập tay. Tại Bảng thưởng nhân viên, chọn Trong lương tháng, Chuyển kỳ hoặc Tính riêng. Kiểm tra kỳ nhận, tránh ghi lại cùng khoản. Nhóm chỉ dùng lương thời gian có thể bỏ qua bước này. [Phase 07](phase-07.md)

## Tính, kiểm tra và khóa

8. **Kiểm tra dữ liệu tính lương.** Vào Tiền lương → Tính lương → Kiểm tra dữ liệu lương. Chọn tháng, đơn vị và nhóm. Mở chi tiết từng dòng thiếu, xung đột hoặc chưa hỗ trợ. Sửa tại màn hình nguồn rồi tải lại. Giữ nguyên giá trị thiếu cho đến khi có căn cứ.
9. **Tính lương.** Tại Bảng lương nhân viên, chọn tháng và nhân viên. Xem trước, kiểm tra cảnh báo, chọn các dòng hợp lệ và xác nhận lưu. Kiểm tra số thành công, bỏ qua và lỗi. Mỗi đợt tối đa 50 người. Tính lại chỉ dành cho bản nháp được phép.
10. **Đối soát.** Kiểm tra chi tiết từng phần tử, nguồn, tiền tệ, tổng thu nhập, bảo hiểm nhân viên, phần doanh nghiệp, thuế, tạm ứng, khấu trừ và thực lĩnh. Kiểm tra thưởng chuyển kỳ và thưởng riêng. Nếu lệch nguồn, xử lý nguyên nhân và xem trước lại.
11. **Duyệt lương.** Chọn dòng và mở Thao tác → Duyệt lương. Đối chiếu phạm vi và số dòng đủ điều kiện. Kiểm tra kỹ khi bỏ chọn vì thao tác áp dụng theo bộ lọc. Xác nhận và xem lịch sử.
12. **Khóa lương.** Chọn bản đã duyệt, xem trước rồi xác nhận khóa. Kiểm tra lại số nhân viên còn thiếu và các bản nháp. Khóa theo từng bảng lương nhân viên. Khi cần sửa, người có quyền mở khóa phải ghi lý do, sau đó hủy duyệt có lý do, đối soát, tính lại, duyệt và khóa lại. [Phase 08](phase-08.md)

## Báo cáo và phiếu

13. **Xem báo cáo.** Mở Báo cáo → Báo cáo lương, chọn từ tháng đến tháng, đơn vị, nhóm, tiền tệ và trạng thái. Mặc định Đã khóa. Đối chiếu số nhân viên distinct, số bảng lương và từng loại tiền. Dùng liên kết trên dòng tổng hợp để kiểm tra chi tiết khi có quyền. Đọc cảnh báo trước khi dùng tổng.
14. **Xuất Excel.** Nhấn Tìm kiếm để áp dụng bộ lọc rồi Xuất Excel. Kiểm tra tên file, kỳ, trạng thái, số dòng trên toàn bộ các trang và tổng cuối file. Kiểm tra mã có số 0 đầu, ô trống và số lớn dạng text. Lưu ở nơi chỉ người được phép truy cập.
15. **Xem và in phiếu lương.** Chọn Phiếu lương nhân viên, lọc tháng và bấm liên kết trên dòng. Kiểm tra tên, đơn vị, các khoản được phép hiện và giá trị. Với bản đã khóa và quyền in, mở In phiếu lương, chọn A4 hoặc Tải HTML. Kiểm tra bản in trước khi sử dụng. HR chỉ xem trước bản chưa khóa khi có quyền. Khóa lương không xác nhận đã trả tiền hay công bố phiếu. [Phase 09](phase-09.md)

Khi cần đối soát, ghi lại kỳ, ID bảng lương, trạng thái và bước phát sinh lỗi trong hồ sơ nội bộ. Tránh đưa bảng lương, nội dung phiếu hay tệp Excel vào log hoặc kênh hỗ trợ chung.
