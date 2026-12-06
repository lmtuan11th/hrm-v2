# HRM V2 — Production smoke checklist

Trạng thái NOT_EXECUTED. Chạy sau thay đổi production đã được duyệt, với scope và tài khoản kiểm đã duyệt. Ghi thời gian, artifact, vai trò, kết quả, mã lỗi và bằng chứng đã loại PII. Quyền ghi nghiệp vụ nằm trong kế hoạch test riêng.

| Ca | Thao tác theo phạm vi | Kỳ vọng |
| --- | --- | --- |
| PS-01 | Startup, health và mở URL qua HTTPS. | Phản hồi dự kiến, redirect đúng, debug tắt. |
| PS-02 | Login và logout với tài khoản smoke được cấp. | Session/cookie V2 đúng TLS, phiên hết hiệu lực sau logout, V1 cách ly. |
| PS-03 | Mở Dashboard và menu theo persona. | Module, nút và link chính đúng quyền. Asset/CSS/fonts tải đầy đủ. |
| PS-04 | Mở danh mục và chạy tìm kiếm chỉ đọc. | Danh sách, filter 0, reset và API có hợp đồng đúng. |
| PS-05 | Mở Employees và chi tiết mẫu phạm vi cho phép. | Trường và bản ghi đúng role, chiếu dữ liệu phù hợp, không lộ PII qua lỗi. |
| PS-06 | Mở Contracts và danh sách phụ lục. | Parent và currency hiển thị theo record được phép, điều hướng đúng. |
| PS-07 | Mở cấu hình công, Workdays và Attendances bằng GET. | Ca/lịch/grade, danh sách và chi tiết kỳ mở đúng phạm vi. |
| PS-08 | Kiểm guard theo cấu hình hiệu lực và hiển thị role. | Các chức năng chưa được duyệt ghi, replace, sync và job V2 đều bị chặn theo change. |
| PS-09 | Rà access/error logs, console, asset status và health. | Không có lỗi trọng yếu, logs theo chính sách và không lộ secret/PII. |

Create, edit, delete, provision quyền, phân tích/tính có lưu, tính lại, sync và chạy Scheduler cần môi trường riêng, tài khoản, rollback và phê duyệt cho từng kịch bản. Nếu PS-01–09 có lỗi trọng yếu hoặc sai phạm vi, báo release owner và đánh giá rollback. [Rollback](backup-rollback-plan.md)
