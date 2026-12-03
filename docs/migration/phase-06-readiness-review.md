# Phase 6 — Readiness Review cho Employee Management

Phase 5 bàn giao OrgStructures, lookup công ty/địa điểm, dịch vụ cây và widget chọn đơn/nhiều. Các thành phần đã qua hồi quy ngoại tuyến. Phase 6 có đủ nền tảng cây để đặc tả và lập trình khi được duyệt. Nghiệm thu tích hợp cần endpoint, quyền hữu hiệu và datasource test độc lập. [Báo cáo Phase 5](phase-05-organization-review.md)

| Dependency | Sẵn sàng | Điều kiện tích hợp |
| --- | --- | --- |
| Đơn vị và lọc nhiều nhánh | API cây OrgStructures và service đã kiểm | Employees dùng endpoint của mình theo quyền hồ sơ, cấp allowedIds và mở rộng descendant phía server. Giữ danh sách ID thực chọn. |
| Dropdown cây | Single/Multi và FormCommon | Bind đơn cho hồ sơ, multi cho bộ lọc. Kiểm scope, xử lý ID lịch sử, 403 và reset khi form có thật. |
| Companies/Locations | Lookup ID/mã/tên đã kiểm | Cấp projection theo scope consumer. Chốt owner nếu cần quản lý bản ghi. |
| Danh mục nhân sự | 18 màn hình có code, lookup Phase 4.4 | Kiểm scope của vị trí → chức danh, tốt nghiệp → học vấn, quốc tịch và danh mục lao động. |
| Địa chỉ | Ba cấp có source và cascade, hai cấp BLOCKED | Xác minh nguồn hai cấp nếu cần. Giữ ID đang lưu và thành phần huyện. |
| Nhân viên quản lý/nhân viên gốc/ứng viên | Cần quyết định scope | OrgStructures giữ danh sách nhãn quản lý theo quyền danh mục V1. Phase 6 chốt quyền theo hồ sơ. |
| WorkHistories, hồ sơ, hợp đồng | Phụ thuộc Phase 6–8 | Chốt hiệu lực, tác động điều chuyển, quyền field và tệp. |

Nghiệm thu theo [checklist Phase 6](phase-06-dependency-checklist.md). Lộ trình tiếp theo theo [tiến độ](migration-progress.md).
