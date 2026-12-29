# Payroll Phase 10 — Bằng chứng UAT và hiệu năng

29/12/2026 · Nền `981774d` · [Kết luận](phase-10.md) · [Danh sách vấn đề](phase-10-findings.md)

## Điều kiện kiểm thử

PHP 8.2.0 CLI, BCMath, PHPUnit 10.5.66. Mỗi kịch bản dùng SQLite :memory: mới, `tests/bootstrap.php` và `tests/Support/PayrollContextFixtureTrait.php`. Kỳ 12/2026. NV01–04 là bốn ca độc lập, mỗi ca dùng nhân viên ID 2, lịch sử 2, đơn vị 2, nhóm 1, mẫu 1, tài khoản kiểm thử 42 thuộc đơn vị cha. Đơn vị 3 nằm ngoài cây. Mã tiền C1. Không có số liệu lương thật. Số tiền, tỷ lệ, căn cứ và ngày chi trả là dữ liệu kiểm thử, chỉ dùng trong fixture.

Nạp fixture bằng setUp của các lớp `tests/TestCase/Controller/PayrollPhase08Test.php` (NV01/02), `PayrollPhase07Test.php` (NV03) và `PayrollPhase06Test.php` (NV04). Bổ sung năm cột snapshot và bảng audit từ SQL tương ứng nếu fixture chưa có, tạo `payslip_visibilities` rỗng. Dùng công thức F kiểu Number, thứ tự 10, lưu tổng hợp và hiển thị phiếu, tên Tổng thử, tiền tệ lương cơ bản ID 1. Các dữ liệu đã lưu của công là đầu vào. Fixture kiểm thử trực tiếp service, chưa nghiệm thu luồng nhập liệu trên hệ thống đích.

Mỗi ca đã chạy `PayrollCalculationService::preview` theo nhân viên → `save` bằng token → `PayrollWorkflowService::preview/apply` cho approve rồi lock → `PayrollReportService::report('detail',…)` → `PayslipService::slip`. Mỗi ca có 3 sự kiện Calculate, Approve, Lock. Cột F của báo cáo và dòng F của phiếu bằng kết quả lưu. Giá trị kỳ vọng tính độc lập bằng phép tính dưới đây, chênh lệch là thực tế trừ kỳ vọng. F ở NV04 là thu nhập phân kỳ, N là thực lĩnh. Phiếu thử chỉ bật F.

| Ca | Kỳ vọng | Thực tế HRM V2 | Chênh lệch |
| --- | ---: | ---: | ---: |
| NV01 · F | 4.388.889 | 4.388.889 | 0 |
| NV02 · F | 4.138.889 | 4.138.889 | 0 |
| NV03 · F | 15.000.375 | 15.000.375 | 0 |
| NV04 · F | 1.000 | 1.000 | 0 |
| NV04 · N | 700 | 700 | 0 |

### NV01 · Thời gian và phụ cấp

Mức 15.000.000 hiệu lực từ 01/11. Bảng công đã lưu 27 công chuẩn, 12 thực tế, 7 hưởng lương. Tạo phụ cấp thường xuyên mã A, 500.000 từ 01/10, không có ngày kết thúc, C1.

```text
F = ROUND(BasicSalaryNew * PaidWorkDay / StdWorkDay, 0) + UsualAllowance_A
```

15.000.000 × 7 ÷ 27 = 3.888.888,888… Làm tròn đơn vị thành 3.888.889 rồi cộng 500.000. Kiểm tra riêng PaidWorkDay NULL bị chặn, giá trị 0 cho kết quả 0 khi F chỉ lấy PaidWorkDay.

### NV02 · Công đã lưu, tăng ca và ngoại lệ

Cùng mức và tổng công như NV01. Đầu vào thực tế đọc được gồm phép hưởng lương 8 giờ, không lương 4 giờ, trễ 0,5 giờ, sớm 0,25 giờ, một ngày trực với hai lượt, điều chỉnh trực và ra trực ròng +1, tăng ca OT1 2,5 giờ. Chi tiết 05/12 có 30 phút trễ, 15 phút sớm, kết quả công ngày 0. Thêm dòng 28/12 có ca 1, thiếu cả hai mốc, giờ làm và công ngày bằng 0. Số công hưởng lương giữ nguyên theo header đã lưu. Phép và điều chỉnh trực đã nằm trong 7 công. Không cộng lại hoặc khấu trừ phút lần nữa.

```text
F = ROUND(BasicSalaryNew * PaidWorkDay / StdWorkDay, 0) + OvertimeHours_OT1 * 100000
```

3.888.889 + 2,5 × 100.000 = 4.138.889. Tách kiểm tra phân loại thiếu log bằng `AttendanceMissingLogsTest::testMissingCountsMultipleShiftsAnomaliesAndLogWindow` với ca bắt buộc có đủ cửa giờ. Test báo 1 thiếu vào, 1 thiếu ra, 1 thiếu cả hai, 4 lượt thiếu. Chưa chạy chuỗi từ log máy đến bảng công NV02. HR cần xác nhận loại ngày, ca, phương thức, phép và điều chỉnh trước khi lưu công tháng.

### NV03 · Kết quả cá nhân, thưởng và quỹ nhóm

Dùng `PayrollPhase07Test` với RATE, OUTPUT, group() và bonusInputs('Monthly'). Khối lượng 2,5 ngày 05/12, đơn giá 20, lưu phân tích đơn vị 2. KPI 1,25, công thức thưởng `KPI = KPIMonthFinalResult * 100`, lưu thưởng Monthly. Nhóm TEAM gồm nhân viên 1 và 2, quỹ 100 và 200. Thử cùng kỳ 01–31/12 bị chặn do trùng ngày với nguồn cá nhân. Khi quỹ chỉ áp dụng 16–31/12, tự phân bổ theo PaidWorkDay bị chặn do thiếu công theo khoảng. Trong fixture chuyển sang hai dòng Manual, công quy đổi 1 và 2, tiền từng quỹ 30/70 cho người 1, 70/130 cho người 2. Kiểm tra tổng quỹ 100 và 200, chênh lệch 0. Đây là dữ liệu nhập tay giả lập, cần kiểm tra quyền và quy trình nhập trên môi trường đích.

```text
F = BasicSalaryNew + ProductSalary + ProductBonus + ProductGroupSalary + ProductGroupSalary2
```

15.000.000 + 2,5 × 20 + 1,25 × 100 + 70 + 130 = 15.000.375. Chạy thêm nhánh chỉ có lương cơ bản và hai quỹ tự phân bổ toàn tháng. Công 7 và 7, hệ số 1 và 2, KPI 1. Người 2 hưởng 14/21 của mỗi quỹ, tổng 200. F thực tế 15.000.200, chênh lệch 0. Thưởng tính riêng và chuyển kỳ kiểm tra bằng `PayrollPhase07Test::testBonusTransferAndSeparateDoNotCountTwice`.

### NV04 · Lương thay đổi, bảo hiểm, thuế và tạm ứng

Dùng `PayrollPhase06Test::configure` với hồ sơ cư trú, hợp đồng 5, loại 1, xác nhận kỳ chi trả 05/01/2027, một người phụ thuộc và một khoản bất thường mã A được duyệt tạm ứng 200. Mức đầu 900, từ 15/12 là 1.100. Thử BasicSalaryNew bị chặn. Ca thử giả định hai mốc có trọng số bằng nhau để kiểm tra công thức theo chỉ số. Cần HR duyệt phương pháp phân kỳ thực tế. Không suy ra công cho từng mốc từ tổng tháng.

```text
F = (BasicSalary_1 + BasicSalary_2) / 2
EX = 150
G = F + EX
D = EmployeeInsuranceTotal + PersonalIncomeTax + SalaryAdvance + OtherDeductions
N = G - D
```

| Khoản thử | Phép đối chiếu độc lập | Thực tế | Lệch |
| --- | --- | ---: | ---: |
| F | (900 + 1.100) ÷ 2 = 1.000 | 1.000 | 0 |
| G | 1.000 + 150 = 1.150 | 1.150 | 0 |
| BH nhân viên | Mức đóng 8.000.000, trần SI 1.000, HI 500, UI không tham gia. 1.500 × 10% = 150 | 150 | 0 |
| BH doanh nghiệp | 1.500 × 20% = 300 | 300 | 0 |
| Thuế | EX miễn 100. Cơ sở 1.150 − 100 − 150 − 100 bản thân − 50 phụ thuộc = 750. 500 × 10% + 250 × 20% = 100 | 100 | 0 |
| Tạm ứng | 1 khoản 200 | 200 | 0 |
| D | 150 + 100 + 200 = 450 | 450 | 0 |
| N | 1.150 − 450 = 700 | 700 | 0 |

Chặn khi thêm bảo hiểm doanh nghiệp vào D hoặc thêm EX lần thứ hai vào G. Thử chuyển đơn vị và nhóm ngày 15/12 với hai lịch sử, hệ thống chặn vì chưa có quy tắc phân bổ và lịch sử bảng công khác lịch sử cuối kỳ. Kỳ lương 12/2026, kỳ thuế 01/2027. Các mức trên là số kiểm thử có sẵn trong repo, không dùng để xác nhận chính sách thật.

## Đo hiệu năng

Đo một lượt mỗi cấu hình, PHP CLI, Xdebug off, memory_limit 512 MiB, SQLite trong bộ nhớ. Dữ liệu giả lập một công thức F tính theo công, 7/27 công, 15.000.000, kết quả 3.888.889/người. Tạo dữ liệu trước khi đo. Lô tối đa 50. Dùng hrtime, memory_reset_peak_usage, memory_get_peak_usage và logger CakePHP trên driver, chỉ đếm LoggedQuery và thời gian took, không lưu tham số. Thời gian bao gồm xử lý PHP. Đỉnh là bộ nhớ PHP theo tác vụ, tăng thêm là phần vượt mức đầu tác vụ. Ngưỡng khảo sát truy vấn chậm 50 ms.

| Tác vụ | Dòng thành công | ms | Đỉnh MiB | Tăng MiB | Query | Chậm nhất ms |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Preview 1 | 1 | 62,41 | 10,51 | 1,90 | 139 | 0,300 |
| Lưu 1 | 1 | 16,08 | 10,54 | 0,41 | 85 | 0,100 |
| Preview 100 | 100 | 174,66 | 17,04 | 8,43 | 201 | 0,500 |
| Lưu 100 | 100 | 285,15 | 16,81 | 6,65 | 1.137 | 0,300 |
| Preview 500 | 500 | 920,57 | 17,11 | 8,49 | 697 | 2,200 |
| Lưu 500 | 500 | 1.768,61 | 16,89 | 6,67 | 5.633 | 2,900 |
| Duyệt 100 | 100 | 2.243,69 | 17,72 | 7,51 | 9.062 | 1,100 |
| Chi tiết 3 tháng | 1.500 nguồn | 246,05 | 14,21 | 3,61 | 93 | 2,900 |
| XLSX 3 tháng | 1.500 dòng | 4.727,77 | 50,47 | 39,87 | 93 | 4,400 |
| Preview quỹ nhóm | 500 | 59,94 | 11,94 | 3,12 | 6 | 2,700 |
| Lưu quỹ nhóm | 500 | 124,07 | 12,86 | 3,02 | 508 | 2,500 |

Báo cáo dùng fixture Phase 09 với 500 người × 3 tháng 10–12, mỗi header có 4 phần tử F, RATE, BASE, NOTE, trạng thái Locked và không có audit. XLSX gồm truy vấn, dựng workbook và serialize ra php://memory. Nhóm 500 người, công 7, hệ số 1 hoặc 2, KPI 1, hai quỹ 100 và 200, tổng phân bổ khớp cả hai. Preview và lưu dùng cùng kết nối, lần đầu có chi phí khởi tạo schema. Không có truy vấn ≥50 ms. Truy vấn dài nhất ở tính lương thuộc employees, ở báo cáo và duyệt thuộc payrolls, ở preview nhóm thuộc work_histories. Lưu từng người và từng thành viên có chi phí ghi tuyến tính. Duyệt lại toàn bộ preview từng dòng tạo nhiều truy vấn đọc. XLSX chiếm phần lớn thời gian ở khâu dựng và ghi tệp.

Số đo chưa bao gồm mạng, trình duyệt, cạnh tranh ghi, dữ liệu lớn có nhiều phần tử hoặc tải MariaDB đích. Cần đo lại với bộ công thức đã duyệt, schema thực tế và khối lượng cao điểm trước khi ký SLA.
