# Sổ findings Phase 16.8

Không phát hiện defect P0/P1 mới trong phạm vi fixture và browser đã chạy. Có 9 mục cần theo dõi để nghiệm thu hoặc phát hành, gồm 4 P1, 4 P2 và 1 P3. Các mức ưu tiên dưới đây phản ánh ảnh hưởng nếu hạng mục chưa giải quyết đối với lần phát hành liên quan.

| Finding | Mức | Loại | Căn nguyên và bằng chứng | Ảnh hưởng, trạng thái và bước xử lý |
| --- | --- | --- | --- | --- |
| UAT-F01 | P1 | Thiếu môi trường | Probe Phase 16.8 xác định `test` khác `hrm_v2_test`. P16-05 và F05/F07 | Ghi kỳ công, MySQL lock/scale và actual E2E **BLOCKED**. DBA duyệt datasource độc lập, dữ liệu và quy trình phục hồi trong UAT-D01. |
| UAT-F02 | P1 | Scope, grants và runtime | Phase 16.5, B01–B03, C02/C05, G03–G04. Fixtures xác minh hiệu lực quyền, projection và session mô phỏng. | Vai trò thực, PII, session theo host và trải nghiệm thao tác còn **NOT_TESTED / NEEDS_BUSINESS_CONFIRMATION**. Chốt UAT-D07 và nghiệm thu từng role. |
| UAT-F03 | P1 | Ingress | F01–F02 chỉ có reader và fixture. P16-02 không có alias SQL Server/định danh writer và checkpoint đã xác minh. | Sync, dedup, retry và replay **BLOCKED**. Đối chiếu UAT-D02 trước tích hợp. |
| UAT-F04 | P1 | Quyết định nghiệp vụ | F06, P16-03/04, AB-01. Gate, Manual/ambiguous và lock/rollback offline đã qua. Replace hợp lệ có thể đổi ID header. | Tính lại kỳ thật, nhận diện Manual và concurrent writers **NEEDS_BUSINESS_CONFIRMATION / BLOCKED**. UAT-D03. |
| UAT-F05 | P2 | Tương thích datetime và precision | F03, AB-06, LOC-11/12 và P16-08/26. Hai sai khác adapter locale V1 đã ghi nhận. ISO khớp, SQLite không chứng minh round trip MySQL. | **NEEDS_APPROVAL / NOT_TESTED** tại MySQL và TZ host. UAT-D06. |
| UAT-F06 | P2 | Quy tắc lịch sử, phép/OT/trực | C03–C06, E01/E03–E06. WorkHistories có reader/lookup và chưa có writer V2 đã xác nhận. AT-31/32 phân biệt archive và Inactive. AT-27/29/30 cho thấy ngoại lệ OT âm, phép giao log, lễ có OT. | Onboarding/điều chuyển/nghỉ việc toàn hành trình và ngoại lệ kỳ **NEEDS_BUSINESS_CONFIRMATION**. UAT-D04/D05. |
| UAT-F07 | P2 | Tiền tệ và hiệu lực hợp đồng | D01/D03, P16-12. ID và amount fixture giữ precision/độc lập từng khoản. Đối chiếu hoạt động runtime với GUID nguồn và phụ lục trùng ngày chưa có. | **NEEDS_APPROVAL / NEEDS_BUSINESS_CONFIRMATION**. UAT-D08. |
| UAT-F08 | P2 | Thiếu kiểm chứng UX | G02 và evidence Phase 16.3/16.3.1. Bốn fixture local qua, các trạng thái mạng lỗi, double submit và luồng thật qua nhiều màn hình chưa thực thi. | **PARTIALLY_VERIFIED**. Người dùng khám phá issue và ghi feedback của từng module. |
| UAT-F09 | P3 | Phạm vi tài liệu và nghiệp vụ Payroll | F08/G05, AB-08. Đã đối chiếu inventory và nguồn dữ liệu. Chưa có workflow xuất hoặc tính lương đã được xác nhận trong phạm vi. | **WAITING_FOR_BUSINESS_REQUIREMENTS**. Ghi đặc tả, consumer và quyền ở UAT-D10. |

## Thay đổi và xử lý phản hồi

Thêm một regression test xuyên hai Controller để đóng khoảng trống về bằng chứng lineage. Không có bản sửa hành vi production, thay đổi nghiệp vụ, schema hoặc phân quyền. Không ghi nhận change request hay feedback của người dùng. Giữ nguyên trạng thái các mục tồn tại ở technical backlog.

Nếu có lỗi xác nhận từ checklist, ghi bằng chứng, root cause, source và test tái hiện rồi sửa tối thiểu trong phạm vi được duyệt. Khi quan sát lệch do chính sách chưa chốt, dùng [sổ quyết định](../business/uat-pending-business-decisions.md). Yêu cầu mới đi qua [sổ phản hồi](uat-feedback-register.md).
