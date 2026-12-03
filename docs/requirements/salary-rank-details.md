# SalaryRankDetails

**READY_FOR_MANUAL_ACCEPTANCE** cho lookup phụ thuộc ngạch. V1 có Table, Entity và consumer Contracts, AppendixContracts, Positions. Bậc nhận `salary_rank_id`; source có form chọn bậc đi theo ngạch và rule khi lưu hợp đồng/phụ lục. Nghiệp vụ quản trị độc lập chưa có căn cứ source. [Table V1](../../../hrm/src/Model/Table/SalaryRankDetailsTable.php) · [V2](../../src/Model/Table/SalaryRankDetailsTable.php)

Snapshot có 16 cột, gồm mã, tên, `rank_type VARCHAR(50)`, ghi chú, ba giá trị `amount`, `amount2`, `amount_ins` kiểu DECIMAL(20,4), `rate_amount`, `rate_amount_ins` kiểu DOUBLE, audit chuỗi/DATETIME và cờ xóa nullable mặc định 0. Khóa chính tự tăng INT UNSIGNED. Index thường theo `(salary_rank_id, is_deleted)` và `code`. Kiểu, precision và các giá trị đang lưu giữ nguyên theo nguồn. [DDL](../../data/reference/hrm.sql#L3273)

Đổi ngạch làm rỗng bậc, tải bậc theo ID ngạch mới và bỏ phản hồi cũ trả về muộn. Form Edit giữ bậc lịch sử của record. API xác thực bậc được chọn mới có cờ 0 và thuộc ngạch. Lookup trả ID, mã, tên và ID ngạch. Các ca chặn xóa bậc có tham chiếu cần được chốt trước khi mở writer, kể cả tham chiếu từ hợp đồng, phụ lục, Positions và nguồn liên quan. [Báo cáo Phase 8](../migration/phase-08-contract-management-review.md)
