# Phân tích quỹ phép năm

22/12/2026 · Nền `ca0d01c` · IMPLEMENTED / UAT_PENDING

## Nguồn tham chiếu và đối chiếu

Đã đọc README.md, PROMPT_CODEX.md, DDL, ba service, hai Table và test trong `data/reference/leave-budget/port/`. File ZIP có cùng danh mục tệp. Bộ tham chiếu mô tả thuật toán D06_LeaveBudget; hàm C# AnalyseLeaveBudget đầy đủ, hai DDL SQL Server gốc, DataHelper và RedCalcEngine chưa có trong workspace. Cần đối chiếu với dữ liệu mẫu và source gốc để xác nhận chính xác cách làm tròn và ngữ nghĩa các biến legacy.

Đã đối chiếu schema HRM V2, các SQL nâng cấp, cấu hình phương thức công, AttendanceLegacyFormula, AttendanceLegacyRoster, WorkHistoryService, AttendanceInputService, AttendanceCalculationService, các báo cáo và luồng tính công hiện tại. Đã kiểm tra metadata trên datasource mặc định MySQL/MariaDB local, cổng 3306, database hiệu lực `hrm` bằng SELECT/SHOW. Hai bảng phép đã tồn tại đúng các cột, kiểu ID, DECIMAL(12,4) và unique key của bộ port. Tất cả cột nguồn cần thiết hiện diện. Kết quả đếm công thức phép năm không rỗng của att_grade_types còn hiệu lực là 0. Bốn mã quyền mới chưa có trong danh mục local.

## Triển khai và quyền

Mở **Chấm công → Nghiệp vụ chấm công → Phân tích phép năm**, đường dẫn `/leave-budgets`.

| Mã quyền | Phạm vi |
|---|---|
| `leave_budgets.view` | Xem danh sách, snapshot, chi tiết và lookup |
| `leave_budgets.analyse` | Xem trước và lưu kết quả phân tích |
| `leave_budgets.edit` | Khởi tạo/cập nhật carry, hạn dùng và ghi chú |
| `leave_budgets.export` | Xuất hai sheet Excel |

Các quyền thao tác cần kèm quyền xem. Phạm vi xem toàn tổ chức giống các màn hình báo cáo hiện hành. Chỉ cấp cho tài khoản được phép xem quỹ phép toàn tổ chức. Bộ lọc đơn vị sử dụng lịch sử và các đơn vị con. Chưa có quy tắc ACL theo đơn vị dành cho tài khoản HR giới hạn bộ phận trong kiến trúc hiện tại.

[Danh mục quyền](../../data/leave_budgets_permissions.sql) đăng ký tối đa bốn mã còn thiếu. Các grant vai trò/người dùng thực hiện qua quản trị quyền theo môi trường. [DDL](../../data/leave_budgets.sql) dành cho cơ sở dữ liệu mới chưa có hai bảng. Đích local đã có schema, có thể dùng ngay sau khi cấp quyền. Không cần chạy CREATE hay ALTER ở đích local. SQL chưa được thực thi trong phiên này. Theo quyết định reuse database, cần sao lưu và phê duyệt trước khi nạp danh mục quyền lên `hrm` dùng chung.

Cờ `HRM.leaveBudgetWriteEnabled` tại config/app.php dùng `HRM_LEAVE_BUDGET_WRITE_ENABLED`, mặc định false độc lập với Workday, Attendance và Duty. Xem và preview được phép khi cờ false. Ghi cả kết quả và carry yêu cầu boolean true. Sau nghiệm thu trên môi trường được duyệt, đặt biến môi trường `HRM_LEAVE_BUDGET_WRITE_ENABLED=true` để mở ghi. Cấu hình hiện tại được giữ nguyên trong phiên này. Công thức được nhập tại danh mục **Loại phương thức tính công**, trường `annual_leave_formula` đã có sẵn.

## Giao diện và hợp đồng API

### Chuẩn hóa jqxGrid ngày 22/12/2026

Nền `8a70a66`. Danh sách dùng `common/grid_container`, GridCommon, GridLayout và theme JqxCommon theo Workdays/Attendances. API GET `get-list?format=grid` trả `success, data[], total, page, page_size` cho GridCommon, với ID dòng theo nhân viên. Mỗi lần tải tối đa 50 dòng. Pager Trước/Sau dùng cùng quy tắc server của Workdays, jqxGrid tắt client paging và sorting vì API giữ thứ tự mã/ID nhân viên. Lời gọi get-list thông thường giữ envelope cũ.

Hai modal nằm trong scope .crud-page ở cấp ngoài card, dùng crud-modal, crud-field, crud-input và crud-btn. Date picker hạn dùng dùng JqxCommon/FormCommon, có xóa ngày khi được sửa. Modal chi tiết có jqxGrid autoheight 12 tháng, khởi tạo khi shown.bs.modal và nạp lại adapter khi mở tiếp. Giá trị số căn phải, giữ NULL và 0, số dư âm/dương theo màu Common. Modal phân tích giữ luồng lô và dùng Bootstrap progress. Hai sheet Excel tiếp tục lấy toàn bộ dữ liệu theo bộ lọc.

Kiểm tra PHP 6 tệp, PHP_CodeSniffer, Node syntax và git diff --check đều đạt. PHPUnit integration LeaveBudgets 9 bài, 161 xác nhận, trong đó có envelope grid, giới hạn trang, NULL/0/số âm, quyền và xuất toàn bộ 105 nhân viên. Toàn suite 408 bài, 5.507 xác nhận. Chrome headless dùng template, CSS và jqxWidgets thật với API mô phỏng ở viewport 1348×672, 750×804, 499×906 và iframe 390×844. Đã thử quyền xem, cờ ghi bật/tắt, tìm kiếm/reset, cuộn và phân trang, lỗi và rỗng, date picker, mở lại modal, chọn/gỡ nhân viên, cây đơn vị, giới hạn lô, xem trước, lưu và tải lại, request Excel toàn kỳ. Không có lỗi JavaScript ghi nhận. Nghiệm thu trên phiên đăng nhập thực tế còn mở.

- Chọn năm phép và tháng xem số dư, mặc định năm/tháng hiện tại theo timezone Asia/Ho_Chi_Minh. Chọn cây đơn vị và nhân viên, tìm kiếm. Danh sách 50 dòng/trang, gồm cả nhân viên chưa có header trong năm. Người đã nghỉ trong năm vẫn xem được lịch sử. Bộ phận lấy tại cuối tháng, giới hạn trong thời gian làm việc của nhân viên. Nếu lịch sử thiếu hoặc chồng lấn, để trống đơn vị và loại khỏi kết quả của bộ lọc đơn vị cụ thể.
- Chọn tên nhân viên hoặc thao tác xem để mở 12 tháng snapshot. Dấu — biểu thị chưa có số liệu. Cột cấp, sử dụng, còn, sử dụng carry, hết hạn đều lũy kế. Chỉ cột nghỉ trong tháng là số riêng tháng.
- Người có quyền sửa và cờ ghi có thể cập nhật số ngày carry, ngày hết hạn, ghi chú tối đa 100 ký tự. Carry >= 0, tối đa 8 chữ số nguyên và 4 chữ số lẻ. Carry dương bắt buộc ngày hết hạn. Header được tạo khi cần và các tháng cũ được bảo toàn khi sửa thông tin nhập tay. Nên phân tích lại sau khi cập nhật nguồn hoặc carry. Trạng thái “Cần phân tích lại” phát hiện thay đổi thời điểm sửa header hoặc chênh tổng carry so với snapshot. Các cột DATETIME hiện chỉ chính xác tới giây, nên đây là chỉ báo dựa trên dữ liệu đã lưu, chưa phải dấu vết thay đổi mọi nguồn. Mốc tính hiển thị từ modified của tháng.
- Bấm **Phân tích**, chọn năm, tháng đối chiếu bộ phận và phạm vi nhân viên đã chọn/đơn vị/tất cả. Hệ thống resolve thành các ID rõ ràng, kiểm tra quyền và phân tích 100 nhân viên/lô. Giao diện hiện tiến độ, lỗi theo nhân viên và chi tiết 12 tháng khi mở kết quả. Nút dừng kết thúc sau lô đang chạy. Cơ chế xử lý tuần tự trước mắt, không có job nền. Khi lưu, xác nhận danh sách các nhân viên đã preview thành công, tính lại nguồn hiện thời trong transaction và hiển thị kết quả từng nhân viên. Nếu mất kết nối giữa lô ghi, tải lại danh sách để biết kết quả và có thể chạy lại.
- Xuất `Quy_phep_nam_yyyy_MM.xlsx` gồm **Số dư phép năm** theo tháng đã chọn và **Chi tiết 12 tháng**. Cùng dataset đã lưu với Web, dùng AttendanceActivityExcelExporter và ExcelResponseService, giữ mã text, ngày/giờ và số âm, bảo vệ chuỗi giống công thức. Sheet 1 cộng số đã biết của các nhân viên theo tháng, sheet 2 chỉ cộng used_in_month. Giới hạn 10.000 dòng chi tiết và ngân sách toàn workbook của exporter. Khi vượt giới hạn, thu hẹp phạm vi.

| Action | Method | Quyền |
|---|---|---|
| index | GET | view |
| getList, getOptions, employees, view | GET | view |
| resolveScope | POST | analyse + view |
| analyse | POST | analyse + view, thêm cờ ghi khi preview=false |
| edit | PUT | edit + view + cờ ghi |
| export | GET | export + view |

Đường dẫn dùng DashedRoute, JSON envelope của AppController, Auth và CSRF hiện có. Controller whitelist tham số và chỉ nhận carry, expiry, description ở luồng sửa. Các ID audit lấy từ identity. Chỉ ghi header/details qua service, không có API sửa số đã phân tích hay xóa quỹ phép.

## Nghiệp vụ tính

### 1. Hạn mức năm

Ưu tiên `employees.annual_leave_days` → `job_titles.annual_leave_days` → `positions.annual_leave_days` → `att_grade_types.annual_leave_on_year`. Giá trị 0 có hiệu lực override. Dùng lịch sử duy nhất tại mỗi ngày, trong khoảng làm việc [ngày vào, ngày nghỉ việc). Bản ghi thiếu/overlap hoặc thiếu danh mục cần thiết báo lỗi theo nhân viên. Chọn một AttGrade mới nhất tại ngày hiện tại nếu trong năm cần phân tích, hoặc đến cuối năm đối với năm khác. Đây là cutoff như bản port cung cấp.

Gộp các ngày liên tiếp có cùng hạn mức. Quy đổi tỷ lệ tháng lịch theo số ngày trong tháng, lấy RoundUp hai chữ số lẻ cho số tháng, rồi làm tròn phép lên bậc nửa ngày. Khi kết quả đúng n+0,5, nâng lên n+1 theo diễn giải gói port. Ví dụ 12 ngày/năm và vào làm ngày 01/07 cho base 6 ngày, 13 ngày/năm và vào ngày 01/07 cho base 7 ngày. Đây là kết quả fixture PHP, cần đối chiếu DataHelper nguồn để chốt parity.

### 2. Phép sử dụng

Chỉ lấy `leave_days.status=Approved`, chưa xóa, với loại nghỉ có `leave_types.leave_type=AnnualLeave`. Danh mục loại nghỉ lịch sử còn được liên kết, nhiều mã phép năm được tổng hợp theo nhóm nghiệp vụ. Đơn ngoài phạm vi năm hoặc thời gian làm việc được cắt ở biên ngày công. Holiday theo ngày lịch của ca được loại toàn cục như bộ port, kể cả remove_holiday. Lịch cá nhân, lịch đơn vị, ca và cửa giờ qua đêm dựa trên AttendanceLegacyRoster.

Full = 1; FirstHalfShift/LastHalfShift = 0,5; MiddleShift = độ dài giao ca / paid_hours (fallback work_hours). Công thức nghỉ giữa ca theo bản legacy được cung cấp tính cả thời lượng giao giờ nghỉ giữa ca. Gắn mốc nghỉ sau nửa đêm cho ca bắt đầu hôm trước khi khung ca thực sự giao đơn, bao gồm qua tháng, hạn carry và năm. Dùng ngày bắt đầu ca để hạch toán. Phát hiện khoảng nghỉ chồng nhau ngay cả khi tổng dưới 1, tổng vượt 1, nhiều lịch cá nhân, phiên bản lịch đơn vị trùng, thiếu ca/lịch chưa xác định. Bỏ qua nhân viên và trả lý do khi dữ liệu không đủ giải thích. Không dựa vào Workday thiếu quẹt thẻ, không cần Attendance tháng.

### 3. Công thức

Dùng AttendanceLegacyFormula, biểu thức số học với +, -, *, /, ngoặc, số hữu hạn và tên biến phân biệt chữ hoa, có thể đặt tên biến trong ngoặc vuông. Công thức tối đa 1.000 ký tự. Các biến số hỗ trợ gồm `Year`, `Budget`, `MonthNumber`, `AccruedBudget`, `DaySeniority` (phần ngày dư của chênh lệch), `MonthSeniority` (tháng tròn), `IsQuit`, `IsHire` và `IsProbation` (0/1). Các biến ngày `CurrentMonth`, `DateStart`, `DateEnd`, `DateQuit`, `DateHire`, `DateEndProbation`, `FirstMonth`, `LastMonth` và mã `Position`, `JobTitle` có trong context để đối chiếu sau. Parser chưa hỗ trợ chuỗi, ngày, IF, so sánh, hàm RedCalc hoặc phép cộng AddinLastYear. Kết quả âm của số dư được giữ, kết quả cấp phép phải hữu hạn, không âm, vừa DECIMAL(12,4). Thiếu công thức, chia cho 0 hoặc biểu thức chưa hiểu báo skipped, bảo toàn header và snapshot.

### Cấp lũy kế theo thời gian làm việc ngày 23/12/2026

Nền `3675298`. Biến `AccruedBudget` được bổ sung trong LeaveBudgetCalculator, dùng parser số hiện có. Các biến `Budget` và `MonthNumber` tiếp tục có ý nghĩa sau đây.

| Biến | Ý nghĩa |
|---|---|
| `[Budget]` | Tổng hạn mức phép của cả năm đã prorate theo khoảng làm việc và hạn mức từng giai đoạn |
| `[MonthNumber]` | Tháng dương lịch, từ 1 đến 12 |
| `[AccruedBudget]` | Hạn mức phép lũy kế đến hết tháng đang tính, theo cùng khoảng làm việc, lịch sử và quy tắc làm tròn của Budget |

Công thức đề xuất tại **Loại phương thức tính công**, trường `annual_leave_formula`, cho chính sách cấp lũy kế theo thời gian làm việc từ ngày vào làm.

```text
[AccruedBudget]
```

Calculator xác định giao giữa năm phép và [ngày vào làm, ngày nghỉ việc), giải quyết hạn mức hiệu lực theo lịch sử từng ngày rồi gộp các đoạn liên tiếp cùng hạn mức một lần. Với từng tháng, cắt mỗi đoạn theo ngày đầu tháng kế tiếp (biên loại trừ), dùng lại `segmentBudget()` cho phần đã qua, cộng các đoạn và làm tròn kết quả tới bốn chữ số lẻ. Trước khi vào làm, không có đoạn nào đóng góp và kết quả bằng 0. Sau khi nghỉ việc, kết quả giữ ở hạn mức đã tích lũy. Tỷ lệ dùng số ngày lịch trong tháng thuộc khoảng làm việc theo quy tắc hiện có. Tháng 12 bằng Budget, kể cả khi có thay đổi chức vụ/chức danh hoặc phần tháng lẻ. Không tích lũy bằng tổng số phép đã làm tròn riêng từng tháng.

Ví dụ với hạn mức chuẩn 12 ngày/năm và giả định hưởng từ ngày vào làm.

| Trường hợp | T1 | T2 | T3 | T4 | T5 | T6 | T7 | T8 | T9 | T10 | T11 | T12 |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| Làm đủ năm | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 |
| Vào làm 01/10 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 2 | 3 |
| Vào làm 01/12 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 |
| Nghỉ việc 01/07 | 1 | 2 | 3 | 4 | 5 | 6 | 6 | 6 | 6 | 6 | 6 | 6 |
| Nghỉ việc 15/07 | 1 | 2 | 3 | 4 | 5 | 6 | 6,5 | 6,5 | 6,5 | 6,5 | 6,5 | 6,5 |
| Vào 01/10, công thức cũ `[Budget]/12*[MonthNumber]` | 0,25 | 0,5 | 0,75 | 1 | 1,25 | 1,5 | 1,75 | 2 | 2,25 | 2,5 | 2,75 | 3 |

Nếu nhân viên vào 01/10 đã dùng một ngày phép tháng 12 và chưa có phép tồn, công thức mới cho tháng 12 cấp 3, dùng 1, còn 2. Công thức `[Budget]` vẫn cấp toàn bộ base năm; `[Budget]/12*[MonthNumber]` vẫn phân bổ base theo tháng lịch như trước. HR lựa chọn công thức theo chính sách và xem trước khi phân tích lại. Thay đổi source này không thực hiện UPDATE công thức trong database hay tự chạy phân tích.

#### Phương thức công và thử việc

LeaveBudgetSource hiện chọn một AttGrade mới nhất có `date_effective <= grade_cutoff`, thứ tự ngày hiệu lực rồi ID giảm dần. Cutoff là hết ngày phân tích nếu cùng năm, hoặc cuối năm được chọn nếu khác năm. Cả 12 tháng dùng hạn mức dự phòng và công thức của grade đó. Ví dụ grade hiệu lực từ 01/12, trước mốc này nếu không có grade khác thì nhân viên bị bỏ qua. Sau mốc này, cách chọn grade của module hiện hành dùng grade được chọn cho cả năm, kể cả lịch sử từ tháng 10. Việc chia riêng các giai đoạn grade theo ngày hiệu lực cần chốt công thức áp dụng cho từng đoạn và cách xử lý giai đoạn chưa có grade. Đợt cấp lũy kế giữ nguyên cách chọn grade.

| Trường | Xử lý hiện tại |
|---|---|
| `date_end_probation` | Đọc từ hồ sơ nhân viên, truyền DateEndProbation vào context và dùng để tính `IsProbation = 1` khi ngày kết thúc thử việc lớn hơn hoặc bằng ngày đầu tháng. Chỉ ảnh hưởng phép cấp nếu công thức tham chiếu biến hỗ trợ liên quan. |
| `is_annual_probation` | Có trong danh mục phương thức công; chưa được đọc bởi LeaveBudgetSource hoặc tự động quyết định ngày bắt đầu hưởng phép. |
| `annual_is_advance`, `annual_advance_no` | Chưa được áp dụng để tự cấp ứng trước. |
| `annual_seniority_year`, `annual_seniority_type` | Chưa được áp dụng để tự cộng thâm niên. Công thức số có thể dùng DaySeniority và MonthSeniority hiện tại. |

Hai chính sách thử việc cần phân biệt rõ. Nếu nhân viên vào ngày 01/10 và được hưởng phép trong thử việc, `[AccruedBudget]` cấp 3 ngày đến cuối năm. Nếu chính sách loại trừ toàn bộ thử việc và 01/12 là ngày đầu đủ điều kiện, khoảng hưởng phép chỉ bắt đầu từ 01/12, hạn mức là 1 ngày. Đề xuất riêng cho chính sách loại trừ là xác định ngày bắt đầu hưởng phép theo `is_annual_probation`, `date_employment` và `date_end_probation`, sau khi HR xác nhận ngày kết thúc thử việc có phải ngày đầu hưởng phép hay ngày cuối thử việc, cách xử lý ngày thiếu và lịch sử grade. Khoảng dùng phép từ đơn đã duyệt vẫn được tính độc lập. Quy tắc này chưa được triển khai trong đợt hiện tại. Công thức ví dụ `[AccruedBudget] * (1 - [IsProbation])` chỉ trì hoãn cấp cho tới khi cờ tháng hết hiệu lực và có thể cấp lại cả lượng đã tích lũy trong thử việc; vì vậy không dùng làm công thức loại trừ thử việc.

#### Kiểm chứng cấp lũy kế

- Sửa `src/Service/LeaveBudgetCalculator.php` để dùng chung các đoạn hạn mức cho Budget và AccruedBudget. Bổ sung ca thử trong `tests/TestCase/Service/LeaveBudgetCalculatorTest.php` và `tests/TestCase/Controller/LeaveBudgetsTest.php`. `LeaveBudgetFormula`, `LeaveBudgetSource`, `LeaveBudgetAnalysisService`, `LeaveBudgetReadService`, schema và giao diện giữ hợp đồng hiện có.
- PHP 8.2.0, PHPUnit 10.5.66. Bộ LeaveBudgets đạt 40 bài, 272 xác nhận. Toàn suite đạt 422 bài, 5.575 xác nhận. PHP lint, PHP_CodeSniffer, git diff --check và smoke Workday/Attendance chế độ v2 cùng bảng chấm công 100 nhân viên đạt.
- Fixture kiểm tra 12 tháng cho các khoảng làm việc trong bảng trên, nghỉ giữa tháng, quy tắc làm tròn, đổi hạn mức và giữ override 0, công thức cũ, biến thử việc hiện có, trừ đơn nghỉ và phép tồn. Fixture tích hợp có ngày hiệu lực phương thức công muộn hơn ngày vào làm, kiểm tra preview chỉ đọc, chuyển công thức theo thao tác cấu hình thử, lưu và phân tích lại đủ 12 dòng giữ nguyên ID, xem chi tiết và đọc lại cả hai sheet XLSX.
- Kiểm tra dữ liệu dựa trên fixture SQLite trong bộ nhớ với ngày tháng và hạn mức tương ứng ca yêu cầu. Chưa áp dụng thay đổi công thức, ghi sổ phép hoặc chạy phân tích lại trên database MySQL thực tế. Chính sách loại trừ thử việc và phân chia grade theo từng giai đoạn hiệu lực chờ xác nhận nghiệp vụ riêng.

### 4. Phép tồn và snapshot

Carry do HR nhập, dùng trước theo thời gian phát sinh đến hết ngày expiry (bao gồm ngày hết hạn). Sau đó dùng phép cấp năm hiện tại. Cuối ngày đến hạn, lượng carry còn dư hết hiệu lực.

| Field | Ý nghĩa |
|---|---|
| budget | Phép năm được cấp tích lũy qua công thức |
| used | Tổng phép dùng từ đầu năm |
| used_in_month | Lượng dùng riêng tháng |
| used_last_year | Carry đã dùng lũy kế |
| remain_last_year | Carry còn hiệu lực cuối tháng |
| expired_last_year | Carry hết hạn lũy kế |
| add_in | used_last_year + remain_last_year |
| remain | budget + add_in - used |

Ví dụ formula tích lũy 1 ngày/tháng, carry 3 ngày hết hạn 31/03, nghỉ 1 ngày trong tháng 1, 1 ngày vào 31/03 và 1 ngày trong tháng 4.

| Tháng | Cấp | Đã nghỉ | Đã dùng carry | Carry còn | Hết hạn | add_in | Tổng còn |
|---|---:|---:|---:|---:|---:|---:|---:|
| 01 | 1 | 1 | 1 | 2 | 0 | 3 | 3 |
| 03 | 3 | 2 | 2 | 0 | 1 | 2 | 3 |
| 04 | 4 | 3 | 2 | 0 | 1 | 2 | 3 |

Dùng phép năm hiện tại = used - used_last_year. Dự kiến đến cuối tháng tính cả đơn tương lai Approved trong tháng. Chưa có tự kết chuyển năm trước hay số dư realtime ngày hôm nay. Báo cáo số dư sử dụng tháng được chọn.

## Schema, an toàn và hiệu năng

Hai bảng giữ nguyên DDL của bộ tham chiếu và database local. Master unique employee_id + leave_type + year_budget. Detail unique leave_budget_id + month, month ngày đầu tháng. ID employee có dấu giống employees.id, ID mới và actor unsigned, audit ngày giờ và cờ is_deleted. code nullable, giữ code và description đã lưu. Không tạo mã mới khi schema không yêu cầu. Bản ghi tombstone được sử dụng lại theo nghiệp vụ key. Header budget là cột legacy, không dùng thay budget tháng.

Phân tích preview nạp theo lô 100 với projection và query có điều kiện. Khi ghi, mỗi nhân viên có transaction độc lập, dùng khóa cấu hình AttendanceConfigurationRules::write, khóa employee và master, đọc lại nguồn và khóa danh mục chức vụ/chức danh liên quan. Thứ tự khóa tương thích luồng nhập nghỉ và lịch sử hiện có. Unique keys bảo vệ ghi lặp. Cập nhật 12 tháng bằng business key; lỗi bất kỳ rollback toàn bộ nhân viên. Kỳ công của hệ thống hiện chưa có registry khóa/chốt kỳ xác minh, phép năm là sổ riêng. Kết quả đã lưu của Workday và các cột attendances.anl_day_* được giữ nguyên. Chưa có tích hợp ghi số dư phép vào Attendance. Thao tác ngoài ứng dụng/V1 không tuân khóa chung cần nghiệm thu concurrency trên bản sao MySQL trước khi mở ghi.

## Kiểm thử và nghiệm thu

PHP 8.2.0, PHPUnit 10.5.66. Toàn bộ 407 bài, 5.473 xác nhận đạt. Riêng bộ thuật toán 17 bài, 43 xác nhận và bộ tích hợp 8 bài, 127 xác nhận. Smoke workday-v1-parity.php v2, attendance-v1-parity.php v2 và attendance-timesheet.php 100 đều đạt. PHP lint 21 tệp và Node tích hợp VS Code đạt. PHP_CodeSniffer phần mới sạch lỗi và cảnh báo, phần config còn sáu cảnh báo độ dài dòng và một lỗi style có sẵn ở config/app.php:13.

- Bộ test pure tại [LeaveBudgetCalculatorTest.php](../../tests/TestCase/Service/LeaveBudgetCalculatorTest.php) kiểm tra phép sử dụng, ngày lễ, ngày vào/ra, override 0, thay đổi chức danh, cut-off, quy đổi ca khác giờ, nghỉ giữa ca, nửa ngày, ca đêm qua hạn và năm, carry-first, hết hạn, thiếu lịch, overlap dưới 1 ngày, số âm, thử việc, thâm niên và parser.
- Bộ test DB/HTTP ở [LeaveBudgetsTest.php](../../tests/TestCase/Controller/LeaveBudgetsTest.php) dựng hai bảng từ DDL và các bảng nguồn từ snapshot trên SQLite :memory:. Ghi riêng cho fixture khi bật cấu hình nội bộ test, kiểm tra preview query_only, tạo carry trước công thức, giữ ID, hồi phục soft delete, hủy đơn, lỗi formula, rollback giữa tháng, kiểm quyền, scope, lịch sử, phân trang qua 100 người, cutoff, Excel và bảo toàn bảng công. Kiểm tra thêm 401, 403 CSRF, 405, 422, audit giả, partial update và 0.
- Chrome headless với template và widget thật, API mô phỏng, thử tìm kiếm, paginate, sửa carry 0, lookup, cây đơn vị, làm mới, modal 12 tháng, preview, xác nhận lưu, dừng sau lô 100/101 và escape HTML.
- Xác nhận metadata MySQL local đã thực hiện chỉ đọc. Chưa chạy ghi/phân tích trên hàng dữ liệu dùng chung, chưa kiểm đồng thời nhiều worker MySQL. Cần công thức thực tế và dữ liệu mẫu D06 để nghiệm thu số liệu, đặc biệt cách làm tròn, biến thâm niên, ngày lễ có phạm vi và nghiệp vụ ca nghỉ qua đêm. 

## Danh sách tệp

| Tệp tạo mới | Vai trò |
|---|---|
| data/leave_budgets.sql | DDL cho môi trường chưa có hai bảng |
| data/leave_budgets_permissions.sql | Danh mục bốn quyền |
| src/Model/Entity/LeaveBudget.php, LeaveBudgetDetail.php | Entity và whitelist |
| src/Model/Table/LeaveBudgetsTable.php, LeaveBudgetDetailsTable.php | ORM, validation, business key |
| src/Policy/LeaveBudgetsTablePolicy.php | Quyền view/analyse/edit/export |
| src/Controller/LeaveBudgetsController.php | API và kiểm tra phạm vi |
| src/Service/LeaveBudgetFormula.php, LeaveBudgetCalculator.php | Công thức và thuật toán |
| src/Service/LeaveBudgetSource.php, LeaveBudgetAnalysisService.php | Query, khóa, preview và ghi |
| src/Service/LeaveBudgetReadService.php | Dataset snapshot cho web, modal, Excel |
| templates/LeaveBudgets/index.php, templates/element/LeaveBudgets/{filters,detail,analysis}.php | Trang và modal |
| webroot/js/modules/leave-budgets.js, webroot/css/leave-budgets.css | Shared components và tiến độ |
| tests/TestCase/Service/LeaveBudgetCalculatorTest.php, tests/TestCase/Controller/LeaveBudgetsTest.php | Regression và DB-test |
| docs/requirements/leave-budgets.md | Đặc tả và bàn giao |

Cập nhật config/app.php, config/menu.php, config/routes.php, config/api.php và hồ sơ handover/migration/menu/business-configuration. Các service chấm công đang hoạt động được tái sử dụng qua hợp đồng sẵn có.
