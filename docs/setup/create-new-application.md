# Tạo ứng dụng mới từ Starter

1. Tạo repository và workspace riêng từ bản Starter đã duyệt. Cài dependency giữ nguyên lock. [Hướng dẫn cài đặt](installation.md).
2. Cấu hình `APP_INSTANCE_KEY`, tên, mô tả, phiên bản, logo và favicon theo ứng dụng. Cấp database, datasource test, security salt, cookie/session, cache và log riêng. [Cấu hình mẫu](../../config/.env.example).
3. Áp dụng bộ schema và seed System vào database mới theo quy trình được phép. Tạo quản trị ban đầu qua script CLI của Starter. Có thể giữ DemoCategories để tham chiếu và thử CRUD. [Hướng dẫn database](database-setup.md).
4. Đặc tả từng module, bao gồm scope dữ liệu và quyền. Dùng DemoCategories để xác định file và điểm tích hợp. Cập nhật menu, API opt-in, SQL và test theo tương quan với module. [Mẫu đặc tả](../requirements/crud-template.md), [mẫu module](../development/module-pattern.md).
5. Nếu sản phẩm bỏ DemoCategories, gỡ endpoint, menu, opt-in và các file/code/SQL/test riêng của Demo khỏi clone. Giữ System Core, phần tử và thư viện chung. Với database đã có dữ liệu, thực hiện theo kế hoạch chuyển đổi riêng.
6. Chạy suite ngoại tuyến và nghiệm thu trên môi trường test được phép. Xác nhận hai ứng dụng không dùng chung database, session, cache hoặc secret. Kiểm tra nguồn và quyền phân phối asset khi bàn giao.
