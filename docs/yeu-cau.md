# Yêu cầu dự án

Xây dựng hệ thống quản lý trang thiết bị cho Trường THPT Tân Trào. Các đối tượng sử dụng gồm quản trị viên, cán bộ phụ trách thiết bị và giáo viên.

## Phạm vi

| Module | Trạng thái |
| --- | --- |
| Quản lý người dùng | Chờ xác nhận bắt đầu module |
| Quản lý trang thiết bị | Chờ phân tích |
| Quản lý mượn trả thiết bị | Chờ phân tích |
| Quản lý bảo trì và sửa chữa | Chờ phân tích |
| Báo cáo và thống kê | Chờ phân tích |

## Công nghệ và giao diện

- HTML5, CSS3, JavaScript thuần và Bootstrap 5 cho giao diện.
- PHP thuần theo MVC, MySQL qua PDO và prepared statements.
- XAMPP cung cấp Apache và PHP. Chart.js vẽ biểu đồ.
- Giao diện tiếng Việt, màu xanh navy, xanh dương và trắng, Sidebar bên trái và Header phía trên.
- Model, View và Controller tách riêng. Tái sử dụng các thành phần giao diện dùng chung.

## Bảo mật

- Lưu mật khẩu bằng `password_hash()` và xác thực bằng `password_verify()`.
- Quản lý đăng nhập bằng PHP Session và kiểm tra quyền phía máy chủ.
- Phòng chống SQL Injection, XSS và CSRF.

Giai đoạn 0 và tiêu chí nghiệm thu được mô tả trong [phân tích Giai đoạn 0](phan-tich-giai-doan-0.md).
