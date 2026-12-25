# Quản lý trang thiết bị · Trường THPT Tân Trào

Giai đoạn 3 bổ sung đăng ký, duyệt, bàn giao, trả thiết bị và theo dõi quá hạn trên nền quản lý người dùng và trang thiết bị. Dashboard tiếp tục đọc trạng thái thiết bị thực từ MySQL.

## Yêu cầu

- Laragon trên Windows với Apache, MySQL và PHP 8.2 trở lên.
- PHP bật `pdo_mysql` cho MySQL và `fileinfo` để kiểm tra ảnh đại diện. Apache cần quyền ghi vào thư mục `storage/` của dự án, nằm ngoài web root.
- Dùng phpMyAdmin để tạo cơ sở dữ liệu, chạy SQL và xem dữ liệu trên máy chủ MySQL của Laragon.
- Bootstrap 5.3.8, Bootstrap Icons 1.13.1 và Chart.js 4.5.1 đã được lưu trong `public/assets/vendor/`. Giao diện chạy ngoại tuyến.

## Chạy với Laragon

1. Mở Laragon và chọn **Start All** để chạy Apache và MySQL.
2. Dự án nằm tại `C:/laragon/www/QL_Trang_thiet_bi`. Virtual host hiện có tại `C:/laragon/etc/apache2/sites-enabled/auto.QL_Trang_thiet_bi.test.conf` đã trỏ `DocumentRoot` và khối `<Directory>` vào `C:/laragon/www/QL_Trang_thiet_bi/public`. Khi cấu hình lại trên máy khác, giữ hai đường dẫn cùng trỏ vào `public/`. Khi chỉnh tệp do Laragon tạo, bỏ tiền tố `auto.` khỏi tên tệp để Laragon giữ cấu hình sau khi tải lại. [Tài liệu Virtual Hosts của Laragon](https://laragon.org/docs/pretty-urls)
3. Mở [phpMyAdmin](http://localhost/phpmyadmin/) để cấu hình MySQL theo phần dưới. Sau khi nhập SQL và khởi tạo tài khoản ứng dụng, mở [trang đăng nhập](http://QL_Trang_thiet_bi.test/).

## Cấu hình và kiểm tra MySQL

1. Đăng nhập phpMyAdmin bằng tài khoản quản trị MySQL của Laragon. Mở thẻ **SQL** để tạo cơ sở dữ liệu và tài khoản kết nối ứng dụng. Bỏ qua lệnh `CREATE USER` nếu tài khoản này đã có. Thay `MAT_KHAU_CUC_BO_CUA_BAN` bằng mật khẩu riêng.

   ```sql
   CREATE DATABASE IF NOT EXISTS ql_trang_thiet_bi
       CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'ql_trang_thiet_bi_app'@'127.0.0.1'
       IDENTIFIED BY 'MAT_KHAU_CUC_BO_CUA_BAN';
   ```

2. Nếu chưa có cấu hình cục bộ, mở PowerShell tại thư mục dự án và tạo từ tệp mẫu.

   ```powershell
   Copy-Item config/database.example.php config/database.local.php
   ```

3. Cập nhật `host`, `port`, `name`, `user` và `password` trong `config/database.local.php` cho khớp MySQL đang chạy trong Laragon. Tệp mẫu dùng `127.0.0.1:3306`.
4. Trong Terminal của Laragon, dùng `php --ini` để xem tệp cấu hình đang nạp và kiểm tra `pdo_mysql`, `fileinfo` bằng `php -m`.

## Cấu trúc và tài khoản Giai đoạn 1

1. Với cơ sở dữ liệu mới, chọn `ql_trang_thiet_bi` trong phpMyAdmin rồi dùng thẻ **Nhập (Import)** để nạp [tệp SQL Giai đoạn 1](database/module-01-users.sql). Với cơ sở dữ liệu đã có bảng người dùng, tạo `config/database.migration.local.php` từ tệp mẫu và điền tài khoản MySQL có quyền thay đổi lược đồ. Chạy lệnh sau trong Terminal của Laragon tại thư mục dự án.

   ```powershell
   php scripts/init-users.php migrate config/database.migration.local.php
   ```

   Lệnh dùng [file SQL Giai đoạn 1](database/module-01-users.sql). Có thể chạy lại để thêm phần còn thiếu và giữ tài khoản đã có. Khi cập nhật bảng cũ, lệnh bổ sung các cột tùy chọn và ràng buộc tương thích. Nếu gặp cột bắt buộc chưa có, lược đồ không tương thích hoặc dữ liệu trùng cản trở thêm khóa, lệnh báo lỗi để người quản trị xử lý dữ liệu hiện có rồi chạy lại.

2. Sau khi tạo bảng, dùng thẻ **SQL** trong phpMyAdmin để cấp quyền đọc và ghi cho tài khoản ứng dụng. `UPDATE` trên bảng vai trò cho phép khóa bản ghi ADMIN trong giao dịch bảo vệ Admin cuối cùng.

   ```sql
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.nguoidung TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, UPDATE ON ql_trang_thiet_bi.vaitro TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

3. Trong Terminal của Laragon, chạy `php scripts/check-database.php` để kiểm tra PDO. Sau đó chọn **một** lệnh khởi tạo trong bảng.

   | Mục đích | Lệnh |
   | --- | --- |
   | Tạo ba tài khoản mẫu để kiểm thử | `php scripts/init-users.php demo` |
   | Tạo Admin đầu tiên cho cơ sở dữ liệu vận hành | `php scripts/init-users.php admin quantri` |

   Hai lệnh khởi tạo tài khoản in mật khẩu tạm ngẫu nhiên của các tài khoản vừa tạo. Lấy thông tin trong cửa sổ lệnh và chuyển riêng cho chủ tài khoản. Git bỏ qua các tệp cấu hình kết nối cục bộ và dữ liệu tải lên.

## Cập nhật Giai đoạn 2

1. Sau khi đã có `vaitro` và `nguoidung`, chọn cơ sở dữ liệu `ql_trang_thiet_bi` trong phpMyAdmin và nhập [SQL Giai đoạn 2](database/module-02-equipment.sql) bằng thẻ **Nhập (Import)**. Tệp tạo năm bảng và bổ sung các danh mục mẫu còn thiếu. Có thể nhập lại để cập nhật môi trường thử nghiệm.
2. Chạy các lệnh cấp quyền sau trong thẻ **SQL** bằng tài khoản quản trị MySQL. Quyền `DELETE` của ứng dụng chỉ áp dụng cho các dòng chưa liên kết khi lưu lại phiếu nháp.

   ```sql
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.loaithietbi TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phonghoc TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.thietbi TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phieunhap TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE ON ql_trang_thiet_bi.chitietphieunhap TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

3. Đăng nhập bằng Admin hoặc cán bộ thiết bị. Tạo hoặc kích hoạt ít nhất một phòng và một danh mục để bắt đầu đăng ký thiết bị hoặc lập phiếu nhập. Ảnh thiết bị được lưu trong `storage/equipment/` và mở qua tuyến có xác thực.

## Cập nhật Giai đoạn 3

1. Sau khi nhập SQL của Giai đoạn 1 và 2, chọn cơ sở dữ liệu `ql_trang_thiet_bi` trong phpMyAdmin và nhập [SQL Giai đoạn 3](database/module-03-loans.sql). Tệp tạo `phieumuon` và `chitietphieumuon` khi còn thiếu.
2. Dùng thẻ **SQL** trong phpMyAdmin để cấp quyền cho tài khoản ứng dụng. Quyền `DELETE` trên chi tiết dùng khi thay danh sách thiết bị của phiếu đang chờ duyệt.

   ```sql
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phieumuon TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE ON ql_trang_thiet_bi.chitietphieumuon TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

3. Dùng tài khoản giáo viên đã đổi mật khẩu tạm để đăng ký mượn một thiết bị có bật **Cho phép mượn**. Dùng Admin hoặc cán bộ thiết bị để duyệt, bàn giao trong thời gian đã duyệt và xác nhận trả. Thời gian của ứng dụng và phiên kết nối MySQL sử dụng giờ Việt Nam.

## Cấu trúc thư mục

```text
app/
  Controllers/      Điều phối yêu cầu
  Core/             Định tuyến, PDO, CSRF và hiển thị View
  Models/           Truy vấn tài khoản, thiết bị, phiếu nhập và phiếu mượn
  Support/          Hàm hỗ trợ cho View
  Views/            Bố cục, thành phần chung và các màn hình
  bootstrap.php     Nạp mã nguồn
config/             Cấu hình kết nối MySQL
database/           SQL khởi tạo lược đồ và vai trò
docs/               Yêu cầu, quy tắc nghiệp vụ và phân tích
public/             Web root, front controller và tài nguyên giao diện
routes/             Khai báo tuyến HTTP
scripts/            Lệnh CLI kiểm tra, cập nhật lược đồ và khởi tạo tài khoản
```

| Phương thức | Địa chỉ | Màn hình |
| --- | --- | --- |
| GET | `/` hoặc `/index.php?route=dashboard` | Dashboard thiết bị sau khi đăng nhập |
| GET, POST | `/index.php?route=login` | Đăng nhập |
| GET, POST | `/index.php?route=profile` | Thông tin cá nhân |
| GET, POST | `/index.php?route=password` | Đổi mật khẩu |
| GET | `/index.php?route=users` | Quản lý tài khoản dành cho ADMIN |
| GET | `/index.php?route=equipment` | Danh sách thiết bị cho cả ba vai trò |
| GET | `/index.php?route=categories`, `/index.php?route=rooms`, `/index.php?route=intakes` | Danh mục, phòng và phiếu nhập cho ADMIN, CANBO |
| GET, POST | `/index.php?route=loan-create` | Đăng ký mượn dành cho GIAOVIEN |
| GET | `/index.php?route=loans`, `/index.php?route=loans-history` | Yêu cầu mượn và lịch sử theo quyền truy cập |
| GET | `/index.php?route=loans-active`, `/index.php?route=loans-overdue` | Phiếu đang mượn và quá hạn cho ADMIN, CANBO |

[Tài liệu module Quản lý mượn trả](docs/module-03-quan-ly-muon-tra.md) mô tả luồng trạng thái, kiểm tra lịch, phân quyền và kết quả bàn giao.

Xem thêm [module Quản lý trang thiết bị](docs/module-02-quan-ly-trang-thiet-bi.md), [module Quản lý người dùng](docs/module-01-quan-ly-nguoi-dung.md), [quy tắc phát triển](AGENTS.md), [yêu cầu dự án](docs/yeu-cau.md) và [phân tích Giai đoạn 0](docs/phan-tich-giai-doan-0.md).
