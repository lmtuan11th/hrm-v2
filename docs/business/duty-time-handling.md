# Ngày giờ trực và ra trực

| Trường hợp | Quy tắc nguồn |
| --- | --- |
| Ngày trực | employee_duties.duty_date là DATE, mốc bắt đầu trực. Lịch lưu một dòng theo nhân viên/ngày. Khoảng giờ nằm trên policy, ca đêm nếu có chỉ tham chiếu Shifts. |
| Ba cặp giờ | TIME đến giây. V1 chuẩn hóa HH:mm thành HH:mm:ss. Một cặp cùng rỗng hoặc đủ hai mốc; 00:00:00 hợp lệ. Sáng/chiều và đêm cùng ngày yêu cầu kết thúc sau bắt đầu. |
| Đêm qua ngày | Khi night_end_next_day bật, validator V1 cho phép giờ kết thúc bằng hoặc trước giờ bắt đầu. Lưu nguyên TIME và cờ; ngày ra trực nghiệp vụ lấy D+1. |
| Giờ duyệt | approved_at là DATETIME từ hệ thống khi chuyển Pending → Approved. Hệ thống lưu audit đến giây, thời gian theo môi trường ứng dụng. |
| Ra trực | rest_date luôn bằng duty_date + một ngày theo lịch, tạo trong giao dịch gợi ý nếu có. Ra trực sáng/chiều là enum, không quy thẳng thành 4/8 giờ. |
| Công | Quy tắc lưu tổng ngày công mục tiêu, DECIMAL(6,2). Snapshot lưu chênh lệch signed DECIMAL(7,2). Ghi lịch không tính giờ, công, phụ cấp hay thay đổi Roster. |

Nguồn gồm `DutyCatalogService::input/validatePolicyTimes/enrich/checkDutyRest`, `DutyCreditEngine::workedMask/policyTime` và `DutyCatalogCrudTrait::changeStatus`. [Catalog service](../../../hrm/src/Service/DutyCatalogService.php) · [Credit engine](../../../hrm/src/Service/DutyCreditEngine.php) · [Workflow](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php)
