# Phase 16.3.A — Frontend baseline

Ngày 2026-12-05. V2 b8b8d43 cộng thay đổi Phase 16.2 đã bàn giao. V1 a762abf và Starter 92db10f dùng để đối chiếu. Git diff --check đạt. Giữ các thay đổi có sẵn cùng thư mục handover và prompts.

| Hạng mục | Số lượng hoặc phiên bản |
| --- | --- |
| Template cấp màn hình | 54, gồm Pages/home không có Controller |
| Template PHP | 189 dưới templates/, gồm layout và phần tử |
| JavaScript ứng dụng | 70 dưới webroot/js/, gồm 10 Common |
| CSS ứng dụng | 22 dưới webroot/css/, gồm 5 Common |
| jQuery / jQuery UI | 3.7.1 / 1.14.2 |
| jqxWidgets / Bootstrap | 14.0.0 / 5.0.2 |
| Axios / Moment | 1.13.2 / 2.31.0 |
| PNotify / SweetAlert2 | 3.0.0 / 11.26.25 |
| UI theme | Pcoded theo layout |

Node VM parse 70/70 JavaScript. Layout nạp jQuery, Bootstrap/Pcoded, jqxWidgets, Moment/Axios, Common, PNotify và script theo trang. HTML fixture bỏ link Google Fonts để cô lập network. Theme và layout source chưa đổi.

## Môi trường và baseline trước sửa

- Test bootstrap, SQLite :memory: và IntegrationTestTrait render các route GET. Preflight chỉ có PDO SQLite và ConnectionManager rỗng. Actor, role và dữ liệu là synthetic. Chrome dùng HTML render và HTTP mock trên 127.0.0.1 cổng tạm. Các request ghi được mock hoặc 403. Không nối môi trường hrm. Chrome headless 158.0.8127.108 dùng cờ no-sandbox trong môi trường fixture cục bộ.
- Cake render 60/60 lượt GET, gồm 53 template hoạt động và các biến thể edit/detail/role/write gate. Pages/home là template kế thừa.
- Chrome viewport 1366 × 768 nhận 60/60 kết quả. Không quan sát lỗi khởi tạo JS, local asset, trùng script hay overflow trang ở trạng thái grid rỗng. Các kết quả thao tác với dữ liệu được kiểm riêng.
- Ưu tiên P16-16, thứ tự cột hành động Ethnics/RewardTypes, lọc "0" Phase 16.2, tree modal Phase 11.9, tab hồ sơ, tiền tệ và gate chấm công.

[Screen inventory](../migration/screen-inventory.md) · [Checklist](ui-regression-checklist.md)
