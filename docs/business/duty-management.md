# Trực, ra trực và đối soát công

Hướng dẫn vận hành V2 tại [Cấu hình trực và công ra trực](../architecture/duty-calculation-guide.md). Các liên kết `DutyCatalogService` và `DutyCatalogCrudTrait` bên dưới là tham chiếu V1. Trong V2, các Table kiểm tra cấu hình và phạm vi, [DutyWorkflowService](../../src/Service/DutyWorkflowService.php) xử lý duyệt và gợi ý đơn.

| Module | Mục đích và đường vào |
| --- | --- |
| DutyTypes | Danh mục mã cũ, period mask và active. |
| DutyPolicies | Chính sách theo ngày bắt đầu và phạm vi đơn vị/grade. |
| DutyCreditRules | Quy tắc công theo policy, rest_type và worked_mask. |
| EmployeeDuties | Danh sách/quy trình trực và lịch tháng độc lập. |
| DutyRests | Đăng ký ra trực, theo lịch trực nguồn và trạng thái. |
| DutyDailyAdjustments | Đối soát snapshot đã tính, chỉ đọc. |

[Loại trực](../requirements/duty-types.md) · [Chính sách](../requirements/duty-policies.md) · [Quy tắc](../requirements/duty-credit-rules.md) · [Lịch trực](../requirements/employee-duties.md) · [Ra trực](../requirements/duty-rests.md) · [Đối soát](../requirements/duty-daily-adjustments.md)

## Danh mục và hiệu lực

- DutyTypes dùng bit sáng=1, chiều=2, đêm=4. Mã legacy 1…7 ánh xạ mask lần lượt 1,2,3,4,7,5,6. Service điền mask theo mã. Dữ liệu đang được phân công có khóa thay đổi/xóa theo kiểm tham chiếu. [DutyCatalogService::input](../../../hrm/src/Service/DutyCatalogService.php#L43) · [canModify/canDelete](../../../hrm/src/Service/DutyCatalogService.php#L422)
- Policy phải có hiệu lực vào ngày trực, có thể giới hạn org_structure_id/att_grade_type_id. Scope đọc WorkHistory/AttGrades theo ngày, xét date_expiry của WorkHistory nếu có. Thời gian HH:mm được chuẩn thành HH:mm:ss, từng cặp đủ start/end và end sau start, ngoại lệ đêm qua ngày. Policy đã dùng cần phiên bản kế tiếp thay vì sửa hồi tố. [validatePolicyTimes](../../../hrm/src/Service/DutyCatalogService.php#L250) · [checkDutyPolicy/scope](../../../hrm/src/Service/DutyCatalogService.php#L275)
- Rule kiểm tổ hợp (duty_policy_id, rest_type, worked_mask) và target_paid_days từ 0 đến 3. Rest 0/1/2/3 và worked mask 0/1/2/3 theo options. overtime_handling khai báo SEPARATE. Các loại mềm xóa có đường recover khi tạo lại khớp khóa theo DutyTypes, DutyPolicies hoặc DutyCreditRules. Unique vật lý cần schema thật. [validate](../../../hrm/src/Service/DutyCatalogService.php#L117) · [recoverSoftDeleted](../../../hrm/src/Service/DutyCatalogService.php#L401) · [Config](../../../hrm/src/Service/DutyCatalogConfig.php)

## Lịch và phê duyệt

- Lịch trực kiểm trùng employee_id/duty_date trên bản ghi hoạt động. Chọn ca trực đêm chỉ khi loại trực có bit 4. Lịch tháng lấy month YYYY-MM và employee_id tùy chọn, mặc định tháng hiện tại, query trong tháng, tối đa 5.000 dòng sắp theo nhân viên/ngày, với `data` gồm `status` từng dòng và `days` là số ngày tháng. Lịch thể hiện nhiều trạng thái. [validate](../../../hrm/src/Service/DutyCatalogService.php#L219) · [getCalendar](../../../hrm/src/Controller/EmployeeDutiesController.php#L24)
- Đăng ký ra trực phải tham chiếu EmployeeDuty Approved có phần đêm. Service lấy employee_id từ duty, tính rest_date bằng duty_date cộng một ngày, kiểm trùng theo employee/date và mỗi duty nguồn. Duyệt trực đêm với auto_suggest_rest tạo Draft nếu chưa có dòng cùng nguồn hoặc nhân viên/ngày. Loại nghỉ mặc định theo policy, fallback 3. [enrich](../../../hrm/src/Service/DutyCatalogService.php#L73) · [checkDutyRest](../../../hrm/src/Service/DutyCatalogService.php#L333) · [suggestRestForApprovedNightDuty](../../../hrm/src/Service/DutyCatalogService.php#L478)

| Action POST | Từ | Sang |
| --- | --- | --- |
| submit | Draft, Rejected | Pending |
| approve | Pending | Approved |
| reject | Pending | Rejected |
| cancel | Draft, Pending, Rejected | Cancelled |

Thêm mới bắt đầu Draft. Sửa/xóa duty/rest từ Draft hoặc Rejected, xóa mềm và chặn khi có liên kết, bao gồm duty đã có đăng ký hoặc rest đã có snapshot. Cancel không nhận Approved. Mỗi workflow action dùng permission riêng. changeStatus khóa Employees FOR UPDATE, đọc lại record, xác nhận transition và nguồn còn Approved khi duyệt nghỉ, cập nhật audit/approved và commit; khi lỗi rollback, giao dịch duyệt trực chứa cả tạo gợi ý. Các luồng save/delete dùng transaction và khóa employee theo trait. [DutyCatalogCrudTrait::saveDuty](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L214) · [changeStatus](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371) · [lockEmployee](../../../hrm/src/Service/DutyCatalogService.php#L99)

## Xác nhận đã trực và ngày hạch toán

Từ 18/12/2026, dùng `DutyEvidenceService` chung cho Workdays, Attendances và báo cáo. Mỗi lượt thuộc `employee_duties.duty_date`, kể cả khi khung đêm kết thúc ở tháng sau. Đọc thêm lịch ngày trước và đơn ngày sau kỳ để kiểm tra liên kết. Lưu riêng từng lượt trong kết quả tra cứu. Các lượt trùng phần ca cần đối soát.

- Theo xác nhận của HR, lịch có phần đêm và đơn ra trực đều Approved, còn hiệu lực, cùng nhân viên, đúng `employee_duty_id` và đúng ngày kế tiếp xác nhận lượt đêm. Không yêu cầu log đêm trong trường hợp này. Thời gian theo chính sách là kế hoạch. Không suy số giờ từ độ dài khung trực.
- Nếu thiếu đơn xác nhận, cần lịch Approved và cặp giờ đúng ca `night_shift_id` bao phủ khung đêm theo chính sách. Phần trực sáng hoặc chiều phải có giờ tương ứng. Không dùng giờ tạo sẵn bởi NoInOut để xác nhận. Ca đêm hoặc tăng ca riêng lẻ không tạo lượt trực.
- Kết quả công giữ tại `workdays`, `attendance_items`, `attendances`. Điều chỉnh ở `duty_daily_adjustments.work_date` thuộc ngày ra trực. Một đơn đã duyệt không tự cấp RT. Không thêm bảng hoặc ghi lại lịch khi phân tích. Cấu hình `HRM_DUTY_ANALYSIS_ENABLED` và `HRM_DUTY_CREDIT_ENABLED` độc lập. Chỉ bật tính điều chỉnh sau khi kiểm tra quy tắc và quyền ghi của môi trường.

## Tích hợp hai bước

1. **HRM.dutyAnalysisEnabled**, mặc định false. Workdays đối chiếu lịch, xác nhận và giờ vào ra. Khi xem trước hoặc ghi, kết quả phân biệt lịch đã duyệt, lượt đã xác nhận và trường hợp thiếu bằng chứng. Bước này không cộng công.
2. **HRM.dutyCreditEnabled**, mặc định false. DutyAdjustmentService preload nghỉ Approved thuộc kỳ theo rest_date, lấy duty theo ID kể cả tháng trước, kiểm nguồn có cùng employee, còn Approved, phần đêm và ngày kế tiếp. [preload](../../../hrm/src/Service/DutyAdjustmentService.php#L29) · [DutyCreditEngine::calculate](../../../hrm/src/Service/DutyCreditEngine.php#L25)
3. Engine yêu cầu Workday và item ngày ra trực. Chặn NoInOut, Manual, nghỉ/lễ, xung đột phép/OT/thai sản/công tác và các trạng thái không đủ dữ liệu theo từng phép kiểm. Từ giờ đi làm suy worked_mask theo khung policy, kiểm nhất quán với loại nghỉ, lấy đúng một rule còn áp dụng. [workedMask](../../../hrm/src/Service/DutyCreditEngine.php#L233) · [assertNoConflict](../../../hrm/src/Service/DutyCreditEngine.php#L331) · [findRule](../../../hrm/src/Service/DutyCreditEngine.php#L373)
4. Tính base theo phương thức Addition/Subtraction và dữ liệu ngày. target = round(target_paid_days, 2), delta = round(target − base, 2), cộng các delta vào header paid_work_day và round 2 khi có snapshot. Giữ Workdays/items. Snapshot ghi employee/rest/policy/work_date/ worked mask và ba giá trị công quy đổi theo đơn vị ngày. [baseDayCredit](../../../hrm/src/Service/DutyCreditEngine.php#L128) · [apply](../../../hrm/src/Service/DutyAdjustmentService.php#L65)
5. Preview trả thông tin tính. Ghi thật khóa employee và kiểm lại nguồn/giá trị rule, rồi ghi header/items/snapshot trong transaction Attendance. Đánh dấu snapshot cũ của header thay thế, tìm theo duty_rest_id và tái dùng dòng khi hợp lệ. Snapshot còn hiệu lực ở kỳ khác gây lỗi để tránh hạch toán trùng. [assertSourcesStillApproved](../../../hrm/src/Service/DutyAdjustmentService.php#L105) · [syncSnapshots](../../../hrm/src/Service/DutyAdjustmentService.php#L155)

## Ca kiểm

- DU-01 Kiểm 7 mask, khóa logic trùng, mã đã xóa và điều kiện recover. DU-02 Kiểm ngày hiệu lực, scope WorkHistory/AttGrades, giờ qua đêm và ca trực đêm ngoài mask.
- DU-03 Kiểm calendar month 28/29/30/31 và filter theo nhân viên, trạng thái cùng dữ liệu list. DU-04 Kiểm transition, quyền riêng, chỉnh từ Draft/Rejected, hủy Approved và lỗi gợi ý rollback.
- DU-05 Kiểm nghỉ qua tháng, nguồn chưa duyệt, trùng hai khóa và race trên cùng nhân viên. DU-06 Kiểm không/đúng/nhiều rule, 0/1/2/3 mask, NoInOut, nghỉ/lễ và nghiệp vụ trùng.
- DU-07 Kiểm bốn tổ hợp cờ, tính preview rồi ghi, stale nguồn hoặc rule, tính lặp, rollback snapshot và xung đột kỳ khác. **NOT_TESTED**. Giữ default hai cờ false ở V2 đến khi duyệt nghiệp vụ và nghiệm thu.

[Hồi quy Workday](workday-analysis.md) · [Hồi quy Attendance](attendance-calculation.md)


## Triển khai Phase 13

Các màn hình V2 giữ cấu trúc V1. Hai nghiệp vụ ghi trực/ra trực tách riêng, giữ trạng thái và quyền người dùng. Ba danh mục dùng Modal cấu hình, đối soát đọc snapshot có sẵn. Lịch tháng có thể mở chi tiết một ngày. Cây chính sách tái sử dụng Common Phase 11.9. Trạng thái thử nghiệm tách theo API SQLite, browser và MySQL runtime. [Review](../migration/phase-13-duty-management-review.md)
