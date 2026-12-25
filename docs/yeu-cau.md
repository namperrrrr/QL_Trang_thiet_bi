# Yêu cầu dự án

Xây dựng hệ thống quản lý trang thiết bị cho Trường THPT Tân Trào. Các đối tượng sử dụng gồm quản trị viên, cán bộ phụ trách thiết bị và giáo viên.

## Phạm vi

| Module | Trạng thái |
| --- | --- |
| Quản lý người dùng | Giai đoạn 1, chờ nghiệm thu |
| Quản lý trang thiết bị | Giai đoạn 2, chờ nghiệm thu |
| Quản lý mượn trả thiết bị | Giai đoạn 3, chờ nghiệm thu |
| Quản lý bảo trì và sửa chữa | Giai đoạn 4, chờ nghiệm thu |
| Báo cáo và thống kê | Giai đoạn 5, chờ nghiệm thu |

## Công nghệ và giao diện

- HTML5, CSS3, JavaScript thuần và Bootstrap 5 cho giao diện.
- PHP thuần theo MVC, MySQL qua PDO và prepared statements.
- Laragon cung cấp Apache, PHP và MySQL. phpMyAdmin dùng để quản trị cơ sở dữ liệu. Chart.js vẽ biểu đồ.
- Giao diện tiếng Việt, màu xanh navy, xanh dương và trắng, Sidebar bên trái và Header phía trên.
- Model, View và Controller tách riêng. Tái sử dụng các thành phần giao diện dùng chung.

## Bảo mật

- Lưu mật khẩu bằng `password_hash()` và xác thực bằng `password_verify()`.
- Quản lý đăng nhập bằng PHP Session và kiểm tra quyền phía máy chủ.
- Phòng chống SQL Injection, XSS và CSRF.

Giai đoạn 0 và tiêu chí nghiệm thu được mô tả trong [phân tích Giai đoạn 0](phan-tich-giai-doan-0.md).

Giai đoạn 1 được mô tả trong [tài liệu module Quản lý người dùng](module-01-quan-ly-nguoi-dung.md).

Giai đoạn 2 được mô tả trong [tài liệu module Quản lý trang thiết bị](module-02-quan-ly-trang-thiet-bi.md).

Giai đoạn 3 được mô tả trong [tài liệu module Quản lý mượn trả](module-03-quan-ly-muon-tra.md).

Giai đoạn 4 được mô tả trong [tài liệu module Bảo trì và sửa chữa](module-04-bao-tri-sua-chua.md).

Giai đoạn 5 được mô tả trong [tài liệu module Báo cáo và thống kê](module-05-bao-cao-thong-ke.md).
