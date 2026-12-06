# Quyết định còn mở sau UAT kỹ thuật

Các đầu mối là vai trò chịu trách nhiệm dự kiến. Người dùng xác định cá nhân, ngày và lựa chọn được duyệt trong đợt nghiệm thu. Xem diễn giải cơ chế hiện tại và lựa chọn tại [AB-01–08](attendance-business-decision-register.md), [technical backlog](../migration/technical-backlog.md) và [quyết định dùng chung database](../migration/database-reuse-decision.md).

| Mục | Liên kết hiện có | Quyết định và bằng chứng cần có | Đầu mối | Trạng thái | Điều kiện trước |
| --- | --- | --- | --- | --- | --- |
| UAT-D01 | P16-05, F02/F07 | Xác minh datasource test riêng, MySQL engine/charset/timezone/sql_mode, backup, dữ liệu synthetic, tài khoản UAT và quyền. | DBA, vận hành | BLOCKED · NEEDS_APPROVAL | Browser UAT có ghi, scale, lock, round trip |
| UAT-D02 | AB-07, P16-02/04 | Nguồn thẻ → nhân viên, thiết bị, timestamp, định danh dòng, cursor, retry/replay, giám sát và lịch cutover một writer. | Vận hành tích hợp, DBA | BLOCKED · NEEDS_APPROVAL | Đồng bộ thật và xác nhận job V1/V2 |
| UAT-D03 | AB-01, P16-03/04 | Chốt nguồn Manual, kỳ khóa, lịch sử khi thay header ID, quy tắc tính lại và hai tác nhân ghi đồng thời. | Chủ nghiệp vụ công, DBA | NEEDS_BUSINESS_CONFIRMATION | Mở replace, ký công/kỳ và consumer Payroll |
| UAT-D04 | AB-02/03, P16-09/11/38 | Nguồn tạo WorkHistories, hiệu lực hồi tố/tương lai, khi trùng mốc, quy tắc khi nghỉ việc/Inactive và profile thay đổi địa chỉ. | Chủ nghiệp vụ HR và công | NEEDS_BUSINESS_CONFIRMATION | Ký điều chuyển, nghỉ việc hoặc nhập lịch sử |
| UAT-D05 | AB-04/05, P16-07/14/39 | Xác nhận kỳ cắt, phép có log, lễ có OT, slot âm lịch sử, ngày ra trực và credit được dùng. | Chủ nghiệp vụ công | NEEDS_BUSINESS_CONFIRMATION | Kết quả công các ngoại lệ, dữ liệu lương |
| UAT-D06 | AB-06, P16-08/26 | Chốt TZ web/CLI/scheduler và cutoff ngày/tháng. Đối chứng precision, NULL/0 và hai trường hợp locale V1 sau khi có MySQL UAT. | DBA, vận hành công | NEEDS_APPROVAL · NEEDS_BUSINESS_CONFIRMATION | Chốt kết quả có datetime/scale sát biên |
| UAT-D07 | P16-06/37 | Chốt grants thực tế, phạm vi bản ghi/PII ngân hàng, quyền manager, ủy quyền và chính sách thu hồi phiên. | HR, bảo mật, quản trị | NEEDS_BUSINESS_CONFIRMATION | Ký vai trò thực, xác nhận quyền dữ liệu nhạy cảm |
| UAT-D08 | AB-08, P16-12/19 | Xác nhận ánh xạ GUID C03 Currency ↔ ID, tiền theo khoản và loại kỳ. Chốt khi nhiều phụ lục cùng hiệu lực, ngạch/bậc hay giá trị snapshot. | HR hợp đồng, Payroll, DBA | NEEDS_APPROVAL · NEEDS_BUSINESS_CONFIRMATION | Đối soát hợp đồng và quy tắc lương |
| UAT-D09 | Phase 16.4, P16-10/33/34/41/42, IDX-01 | Xét từng đề xuất remediation/index, budget và test lock, webroot, rewrite vùng private và advisory dependencies theo target. | DBA, bảo mật, vận hành | NEEDS_APPROVAL | Release và vận hành production |
| UAT-D10 | AB-08, Phase 17 | Yêu cầu Payroll do người dùng cung cấp, gồm kỳ, nguồn chuẩn, xử lý tiền/hiệu lực/precision, role và đầu ra. | Chủ nghiệp vụ Payroll | WAITING_FOR_BUSINESS_REQUIREMENTS | Bắt đầu Phase 17 |

Nguồn dữ liệu, cột, kiểu dữ liệu và các caveat theo kỳ nằm trong [Payroll Source Data](payroll-source-data.md).
