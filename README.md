# Quản lý trang thiết bị · Trường THPT Tân Trào

Giai đoạn 4 bổ sung báo hỏng, tiếp nhận, sửa chữa và tra cứu lịch sử cho từng thiết bị. Dashboard lấy số liệu thiết bị và bảo trì trực tiếp từ MySQL theo quyền của người đăng nhập.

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

1. Mở [tệp SQL tổng hợp](database/ql_trang_thiet_bi.sql) và sao chép toàn bộ nội dung. Đăng nhập phpMyAdmin bằng tài khoản có quyền tạo database, mở thẻ **SQL** ở trang máy chủ, dán nội dung và bấm **Thực hiện (Go)**. Tệp tự tạo và chọn `ql_trang_thiet_bi`, tạo 10 bảng của bốn module, bổ sung 3 vai trò và 7 loại thiết bị. Có thể chạy lại trên lược đồ dự án hiện tại để bổ sung bảng còn thiếu và giữ dữ liệu đã nhập.

   Mặc định tệp SQL nạp 3 phòng, 6 thiết bị, 2 hồ sơ người dùng, 1 phiếu nhập đã xác nhận và 2 phiếu mượn mẫu. Tìm mã `TTM-` để xem dữ liệu này. Phiếu `TTM-PM-01` đã trả kính hiển vi, còn máy chiếu ở phiếu `TTM-PM-02` đến hạn sau một ngày tính từ lúc nhập mẫu. Khi cài cho trường với dữ liệu thực, đặt `SET @nap_du_lieu_mau = 0;` trong tệp trước khi chạy. Tài khoản đăng nhập để kiểm thử được khởi tạo theo hướng dẫn Giai đoạn 1 bên dưới.

2. Nếu cài ứng dụng lần đầu và chưa có tài khoản MySQL cho PHP, chạy lệnh dưới đây với mật khẩu riêng của bạn.

   ```sql
   CREATE USER 'ql_trang_thiet_bi_app'@'127.0.0.1'
       IDENTIFIED BY 'MAT_KHAU_CUC_BO_CUA_BAN';
   ```

3. Nếu chưa có cấu hình cục bộ, mở PowerShell tại thư mục dự án và tạo từ tệp mẫu.

   ```powershell
   Copy-Item config/database.example.php config/database.local.php
   ```

4. Cập nhật `host`, `port`, `name`, `user` và `password` trong `config/database.local.php` cho khớp MySQL đang chạy trong Laragon. Tệp mẫu dùng `127.0.0.1:3306`.
5. Trong Terminal của Laragon, dùng `php --ini` để xem tệp cấu hình đang nạp và kiểm tra `pdo_mysql`, `fileinfo` bằng `php -m`.

## Cấu trúc và tài khoản Giai đoạn 1

1. Riêng với bảng người dùng từ phiên bản cũ cần bổ sung cột hoặc ràng buộc, tạo `config/database.migration.local.php` từ tệp mẫu và điền tài khoản MySQL có quyền thay đổi lược đồ. Trong Terminal của Laragon, chạy lệnh sau trước khi nạp SQL tổng hợp.

   ```powershell
   php scripts/init-users.php migrate config/database.migration.local.php
   ```

   Lệnh dùng phần người dùng của [tệp SQL tổng hợp](database/ql_trang_thiet_bi.sql). Có thể chạy lại để thêm phần còn thiếu và giữ tài khoản đã có. Khi cập nhật bảng cũ, lệnh bổ sung các cột tùy chọn và ràng buộc tương thích. Nếu gặp cột bắt buộc chưa có, lược đồ không tương thích hoặc dữ liệu trùng cản trở thêm khóa, lệnh báo lỗi để người quản trị xử lý dữ liệu hiện có rồi chạy lại.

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

1. Chạy các lệnh cấp quyền sau trong thẻ **SQL** bằng tài khoản quản trị MySQL. Quyền `DELETE` của ứng dụng chỉ áp dụng cho các dòng chưa liên kết khi lưu lại phiếu nháp.

   ```sql
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.loaithietbi TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phonghoc TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.thietbi TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phieunhap TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE ON ql_trang_thiet_bi.chitietphieunhap TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

2. Đăng nhập bằng Admin hoặc cán bộ thiết bị. Tạo hoặc kích hoạt ít nhất một phòng và một danh mục để bắt đầu đăng ký thiết bị hoặc lập phiếu nhập. Ảnh thiết bị được lưu trong `storage/equipment/` và mở qua tuyến có xác thực.

## Cập nhật Giai đoạn 3

1. Dùng thẻ **SQL** trong phpMyAdmin để cấp quyền cho tài khoản ứng dụng. Quyền `DELETE` trên chi tiết dùng khi thay danh sách thiết bị của phiếu đang chờ duyệt.

   ```sql
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phieumuon TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE ON ql_trang_thiet_bi.chitietphieumuon TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

2. Dùng tài khoản giáo viên đã đổi mật khẩu tạm để đăng ký mượn một thiết bị có bật **Cho phép mượn**. Dùng Admin hoặc cán bộ thiết bị để duyệt, bàn giao trong thời gian đã duyệt và xác nhận trả. Thời gian của ứng dụng và phiên kết nối MySQL sử dụng giờ Việt Nam.

## Cập nhật Giai đoạn 4

1. Với Laragon đã chạy Giai đoạn 3, mở phpMyAdmin, chọn database `ql_trang_thiet_bi` và chạy khối `CREATE TABLE IF NOT EXISTS phieubaotri` trong phần **Bảo trì và sửa chữa** của tệp SQL tổng hợp. Cũng có thể nhập lại cả tệp theo hướng dẫn cài đặt phía trên.
2. Cấp quyền trên bảng mới cho tài khoản PDO của ứng dụng. Thay tên và host bên dưới nếu cấu hình cục bộ của bạn dùng tài khoản khác.

   ```sql
   GRANT SELECT, INSERT, UPDATE ON ql_trang_thiet_bi.phieubaotri TO 'ql_trang_thiet_bi_app'@'127.0.0.1';
   ```

3. Đăng nhập bằng giáo viên, chọn **Bảo trì và sửa chữa → Báo cáo hư hỏng**, tìm mã thiết bị và gửi mô tả. Đổi sang cán bộ hoặc Admin để tiếp nhận, lập phiếu, cập nhật tiến độ và xác nhận kết quả. Với bộ mẫu, có thể chọn kính hiển vi `TTM-KHV01` để thử quy trình hoặc báo hỏng máy chiếu `TTM-MC01` đang mượn để kiểm tra xử lý khi trả.
4. Mở **Lịch sử bảo trì** hoặc chi tiết thiết bị để đối chiếu trạng thái và chi phí. Tiêu chí nghiệm thu, phạm vi quyền và kết quả kiểm thử nằm trong [tài liệu module bảo trì](docs/module-04-bao-tri-sua-chua.md).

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
