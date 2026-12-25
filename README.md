# Quản lý trang thiết bị · Trường THPT Tân Trào

Giai đoạn 0 cung cấp Dashboard tiếng Việt với dữ liệu mẫu, giao diện xem trước đăng nhập và nền PHP MVC. Hai trang xem trước chạy ngay sau khi Apache phục vụ thư mục `public/`. Có thể cấu hình MySQL và kiểm tra PDO độc lập.

## Yêu cầu

- XAMPP trên Windows với Apache và PHP 8.2 trở lên.
- PHP bật phần mở rộng `pdo_mysql` để kiểm tra kết nối.
- MySQL Server có thể truy cập từ PHP. XAMPP đi kèm MariaDB, vì vậy hãy dùng máy chủ MySQL riêng để đáp ứng yêu cầu của dự án. [Tài liệu XAMPP cho Windows](https://www.apachefriends.org/faq_windows.html)
- Bootstrap 5.3.8, Bootstrap Icons 1.13.1 và Chart.js 4.5.1 đã được lưu trong `public/assets/vendor/`. Giao diện chạy ngoại tuyến.

## Chạy với XAMPP

1. Đặt thư mục dự án ở vị trí Apache có thể đọc. Ví dụ dưới đây dùng `C:/laragon/www/QL_Trang_thiet_bi` và giả định XAMPP được cài tại `C:/xampp`. Điều chỉnh hai đường dẫn theo máy của bạn.
2. Trong `C:/xampp/apache/conf/httpd.conf`, kiểm tra dòng `Include conf/extra/httpd-vhosts.conf` đã được bật. Thêm khối bên dưới vào `C:/xampp/apache/conf/extra/httpd-vhosts.conf`. Nếu cổng 8080 đang được sử dụng, chọn một cổng trống và thay cổng ở cả hai dòng đầu.

   ```apache
   Listen 127.0.0.1:8080
   <VirtualHost 127.0.0.1:8080>
       ServerName localhost
       DocumentRoot "C:/laragon/www/QL_Trang_thiet_bi/public"
       <Directory "C:/laragon/www/QL_Trang_thiet_bi/public">
           Require local
           AllowOverride None
           Options -Indexes
           DirectoryIndex index.php
       </Directory>
   </VirtualHost>
   ```

3. Khởi động hoặc khởi động lại Apache trong XAMPP Control Panel.
4. Mở [Dashboard](http://127.0.0.1:8080/) hoặc [giao diện đăng nhập](http://127.0.0.1:8080/index.php?route=login). Nút gửi đăng nhập bị vô hiệu hóa trong bản xem trước.

## Cấu hình và kiểm tra MySQL

1. Khởi động máy chủ MySQL. Dùng tài khoản quản trị MySQL để chạy SQL bên dưới. Thay `MAT_KHAU_CUC_BO_CUA_BAN` bằng mật khẩu riêng trước khi chạy. Tài khoản ứng dụng ở ví dụ này có quyền đọc cơ sở dữ liệu trống phục vụ kiểm tra kết nối.

   ```sql
   CREATE DATABASE IF NOT EXISTS ql_trang_thiet_bi
       CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'ql_trang_thiet_bi_app'@'127.0.0.1'
       IDENTIFIED BY 'MAT_KHAU_CUC_BO_CUA_BAN';
   GRANT SELECT ON ql_trang_thiet_bi.* TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

2. Mở PowerShell tại thư mục dự án và tạo cấu hình cục bộ.

   ```powershell
   Copy-Item config/database.example.php config/database.local.php
   ```

3. Cập nhật `host`, `port`, `name`, `user` và `password` trong `config/database.local.php` cho khớp với MySQL. Nếu MySQL dùng cổng 3306, giữ dịch vụ MariaDB của XAMPP ở trạng thái dừng để tránh trùng cổng.
4. Kiểm tra `extension=pdo_mysql` trong `C:/xampp/php/php.ini`, sau đó chạy lệnh bên dưới tại gốc dự án.

   ```powershell
   & 'C:/xampp/php/php.exe' scripts/check-database.php
   ```

   Khi cấu hình đúng, lệnh báo kết nối PDO và thực thi prepared statement thành công. Xem [tài liệu PDO MySQL](https://www.php.net/manual/en/ref.pdo-mysql.php) để tra cứu driver.

## Cấu trúc thư mục

```text
app/
  Controllers/      Điều phối yêu cầu
  Core/             Định tuyến, PDO, CSRF và hiển thị View
  Models/           Nguồn dữ liệu mẫu của Dashboard
  Support/          Hàm hỗ trợ cho View
  Views/            Bố cục, thành phần chung và các màn hình
  bootstrap.php     Nạp mã nguồn
config/             Cấu hình kết nối MySQL
docs/               Yêu cầu, quy tắc nghiệp vụ và phân tích
public/             Web root, front controller và tài nguyên giao diện
routes/             Khai báo tuyến HTTP
scripts/            Lệnh CLI kiểm tra kết nối
```

| Phương thức | Địa chỉ | Màn hình |
| --- | --- | --- |
| GET | `/` hoặc `/index.php?route=dashboard` | Bảng điều khiển mẫu |
| GET | `/index.php?route=login` | Giao diện xem trước đăng nhập |

Xem thêm [quy tắc phát triển](AGENTS.md), [yêu cầu](docs/yeu-cau.md), [quy tắc nghiệp vụ](docs/quy-tac-nghiep-vu.md) và [phân tích Giai đoạn 0](docs/phan-tich-giai-doan-0.md).
