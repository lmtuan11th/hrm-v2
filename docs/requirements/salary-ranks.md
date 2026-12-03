# SalaryRanks

**READY_FOR_MANUAL_ACCEPTANCE** cho lookup chỉ đọc. V1 có Table, Entity và consumer Contracts, AppendixContracts, Positions, SalaryRankDetails. Màn hình quản trị, quyền CRUD và vòng đời writer độc lập chưa có căn cứ trong source V1. [Table V1](../../../hrm/src/Model/Table/SalaryRanksTable.php) · [V2](../../src/Model/Table/SalaryRanksTable.php)

`salary_ranks` có `id INT UNSIGNED` tự tăng, mã VARCHAR(32), tên VARCHAR(100), `increase_year DOUBLE`, ghi chú, actor chuỗi, timestamp DATETIME và `is_deleted TINYINT(1)` nullable mặc định 0. Snapshot có hai index thường trên `code` và `is_deleted`. Chu kỳ tăng lương chỉ là dữ liệu danh mục đã lưu. [DDL](../../data/reference/hrm.sql#L3304)

Options của hợp đồng/phụ lục trả ID, mã, nhãn, theo tên và ID. Record lịch sử được bind theo hợp đồng đã authorize. Giá trị thanh toán lưu độc lập với việc đổi option. Các thao tác bổ sung, sửa hoặc xóa danh mục cần đặc tả vòng đời và kiểm mọi tham chiếu, gồm hợp đồng/phụ lục và bậc. [Báo cáo Phase 8](../migration/phase-08-contract-management-review.md)
