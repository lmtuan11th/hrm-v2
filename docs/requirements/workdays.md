# Workdays — Phân tích ngày công

## Phạm vi

**PARTIALLY_IMPLEMENTED**. Đã thấy Table/Entity. Chưa thấy use case quản trị độc lập. Chạy từ Attendances hoặc CLI. Giữ Manual, xóa mềm tái tạo Machine theo nhân viên. Preview bỏ ghi. Chưa thấy writer Manual hoặc màn hình riêng ở V1.

Đề xuất trang xử lý riêng tại /workdays, có thể điều hướng từ Attendances. Chốt quyền mở trang và phạm vi sửa Manual khi duyệt module. [Nghiệp vụ](../business/workday-analysis.md) · [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Điểm vào và hợp đồng xử lý

- **V1 web** POST /attendances/analyse-workdays, quyền attendances.calculate. Nhập tháng YYYY-MM, các employee_ids hoặc All và preview. Danh sách chỉ định giới hạn 100. Tháng sai hoặc payload lỗi trả 422. Preview mặc định true khi không gửi, không ghi dữ liệu. [AttendancesController::analyseWorkdays](../../../hrm/src/Controller/AttendancesController.php#L344)
- **V1 CLI** analyse_workdays, tham số month, --user-id dương bắt buộc, --employee-id dương tùy chọn và --preview mặc định false. In success/skipped từng nhân viên và kết quả tổng, trả exit khác 0 khi có skipped. [AnalyseWorkdaysCommand](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L17)
- **Kết quả** Preview và chạy ghi cùng thông tin theo nhân viên và tổng số đã xử lý/bỏ qua. Web dùng popup để xác nhận và xem kết quả. Trên V2 có thể dùng FormCommon và Grid theo payload, nghiệm thu chạy lặp và preserve Manual bằng dữ liệu đã duyệt. [WorkdayAnalysisService::analyse](../../../hrm/src/Service/WorkdayAnalysisService.php#L34) · [Attendances JS](../../../hrm/webroot/js/modules/attendances.js)

## Dữ liệu, validation và associations

- **Bảng** [workdays](../migration/database-schema-evidence.md#workdays). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `Shifts` foreignKey `shift_id`, joinType `LEFT` L25.

Service liên quan [src/Service/WorkdayAnalysisService.php](../../../hrm/src/Service/WorkdayAnalysisService.php) · [src/Service/AttendanceLegacyWorkday.php](../../../hrm/src/Service/AttendanceLegacyWorkday.php) · [src/Service/AttendanceLegacyRoster.php](../../../hrm/src/Service/AttendanceLegacyRoster.php).

## Ca kiểm thử và nghiệm thu

1. Chạy bộ WD-01…WD-12 theo nhân viên/ngày, gồm ca qua đêm, Manual, ngày thiếu ca và lỗi lô.
2. So preview với dữ liệu lưu. Thử rollback khi lỗi giữa bước xóa mềm và thêm lại.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/WorkdaysTable.php](../../../hrm/src/Model/Table/WorkdaysTable.php) · [src/Model/Entity/Workday.php](../../../hrm/src/Model/Entity/Workday.php)
