# Phân tích Giai đoạn 0

## Mục tiêu

Tạo nền PHP MVC có thể chạy trên XAMPP, kết nối MySQL qua PDO và dùng chung giao diện tiếng Việt cho các module sau.

## Kế hoạch triển khai

1. Tạo front controller tại `public/index.php`, phân tách Model, View, Controller và đăng ký tuyến tập trung.
2. Tạo cấu hình MySQL cục bộ, kết nối PDO theo nhu cầu và lệnh CLI kiểm tra bằng prepared statement.
3. Dựng bố cục Dashboard chung với Sidebar, Header, Footer và menu thu gọn trên màn hình nhỏ.
4. Tạo Dashboard với số liệu mẫu, hai biểu đồ Chart.js và bảng phiếu mượn minh họa.
5. Tạo giao diện đăng nhập xem trước có thao tác hiện và ẩn mật khẩu.
6. Ghi quy tắc phát triển, hướng dẫn XAMPP và kiểm tra các trang, tài nguyên và cấu hình PDO.

## Phạm vi kỹ thuật

- Dashboard và đăng nhập xem trước mở được bằng GET khi chưa cấu hình cơ sở dữ liệu. Bố cục lấy dữ liệu từ Controller, Dashboard lấy số liệu từ `DashboardSample`.
- Router đọc tham số `route` và chỉ chuyển tới các handler đã đăng ký. Tuyến lạ trả 404, phương thức chưa đăng ký trên tuyến hợp lệ trả 405.
- Mẫu kết nối dùng `utf8mb4` và prepared statements gốc của PDO. Tệp cấu hình cục bộ nằm ngoài web root.
- View mã hóa dữ liệu khi xuất HTML. Router có sẵn kiểm tra token CSRF dựa trên session cho các tuyến thay đổi trạng thái sẽ được đăng ký sau.
- Xác thực, phân quyền, dữ liệu thật, lược đồ nghiệp vụ và chức năng thao tác dữ liệu thuộc các module sẽ được phân tích riêng.

## Tiêu chí nghiệm thu

| Hạng mục | Kết quả mong đợi |
| --- | --- |
| Dashboard | Tải được qua trang mặc định, hiển thị rõ nhãn “Dữ liệu mẫu”, hai biểu đồ, bốn chỉ số và bảng phiếu mượn mẫu |
| Bố cục | Sidebar, Header và Footer dùng thành phần chung, menu mở và đóng trên màn hình nhỏ |
| Đăng nhập | Các trường tiếng Việt, nút hiện và ẩn mật khẩu, liên kết quay lại và nút gửi ở trạng thái vô hiệu hóa |
| Định tuyến | Hai tuyến đọc phản hồi thành công, tuyến lạ trả 404 và POST chưa đăng ký trả 405 |
| MySQL | Lệnh CLI xác nhận kết nối được và thực thi prepared statement khi có máy chủ MySQL đã cấu hình |
| Tài liệu | Có hướng dẫn chạy trên XAMPP, quy tắc dự án và phạm vi Giai đoạn 0 |
