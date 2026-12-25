# Giai đoạn 1 · Quản lý người dùng

## Chức năng và quyền truy cập

| Chức năng | ADMIN | CANBO | GIAOVIEN |
| --- | --- | --- | --- |
| Đăng nhập, đăng xuất, xem Dashboard mẫu | Có | Có | Có |
| Xem và cập nhật hồ sơ của mình, đổi mật khẩu của mình | Có | Có | Có |
| Xem danh sách, tìm kiếm, lọc và phân trang tài khoản | Có |  |  |
| Thêm, sửa, gán vai trò, khóa, mở khóa và đặt lại mật khẩu | Có |  |  |

Các vai trò dùng chung Dashboard mẫu, đồng thời nhận điều hướng theo quyền. Tài khoản dùng mật khẩu tạm được chuyển đến trang đổi mật khẩu và chỉ có thể đổi mật khẩu hoặc đăng xuất cho đến khi hoàn tất.

## Quy tắc nghiệp vụ

- Mỗi tài khoản có tên đăng nhập duy nhất và một vai trò. Tên đăng nhập mới dùng 3–50 ký tự ASCII gồm chữ cái, chữ số, dấu chấm, gạch ngang hoặc gạch dưới. Hệ thống lưu tên đăng nhập mới dưới dạng chữ thường.
- Email có thể để trống. Mỗi địa chỉ email đã nhập chỉ thuộc về một tài khoản. Họ tên là bắt buộc. Tổ chuyên môn và số điện thoại có thể để trống. Số điện thoại có 7–15 chữ số, có thể bắt đầu bằng dấu cộng và có tổng độ dài tối đa 15 ký tự.
- Trang cá nhân cập nhật họ tên, email, số điện thoại và ảnh đại diện của chính tài khoản trong phiên. Tên đăng nhập, vai trò, tổ chuyên môn và trạng thái do phía quản trị quản lý. Ảnh JPG, PNG hoặc WebP được kiểm tra nội dung, giới hạn 2 MB và 4096 × 4096 pixel, lưu ngoài web root và phục vụ qua tuyến của chính chủ.
- Mật khẩu mới phải khác mật khẩu hiện tại, khớp xác nhận, có ít nhất 12 ký tự và tối đa 72 byte. Khi thêm tài khoản hoặc đặt lại mật khẩu, hệ thống tạo mật khẩu ngẫu nhiên, chỉ trả về trong phản hồi tạo hoặc đặt lại và chỉ lưu bản băm trong MySQL.
- Trạng thái và vai trò được đọc từ MySQL ở mỗi yêu cầu cần đăng nhập. Đổi và đặt lại mật khẩu làm mất hiệu lực các phiên dùng mật khẩu cũ. Đăng xuất hủy phiên và xóa cookie phiên.
- Sau 5 lần thất bại theo tên đăng nhập hoặc 30 lần theo địa chỉ IP trong một cửa sổ 15 phút, hệ thống giới hạn các lần thử tiếp theo đến khi cửa sổ hết hạn. Bộ đếm dùng tệp cục bộ có khóa ghi trên máy chủ Laragon.
- Tài khoản mới hoạt động và phải đổi mật khẩu. Khóa tài khoản ngăn đăng nhập và truy cập có xác thực trong thời gian bị khóa. Admin có thể mở khóa khi cần. Khóa hoặc hạ quyền Admin đang hoạt động cuối cùng bị từ chối trong giao dịch MySQL.
- Danh sách hiển thị 10 tài khoản mỗi trang. Tìm kiếm theo họ tên, tên đăng nhập hoặc email và kết hợp với bộ lọc vai trò, trạng thái. Các thẻ thống kê tính trên toàn bộ tài khoản. “Làm mới” mở lại danh sách với bộ lọc mặc định.
- Thao tác thay đổi dữ liệu dùng POST và CSRF token. Các tuyến quản trị kiểm tra vai trò phía máy chủ. Module quản lý vòng đời tài khoản bằng khóa và mở khóa.

## Dữ liệu và cài đặt

- `vaitro` chứa ba mã định danh `ADMIN`, `CANBO` và `GIAOVIEN`. `nguoidung` lưu hồ sơ, trạng thái, mật khẩu băm, cờ buộc đổi mật khẩu và thời điểm tạo, cập nhật.
- [SQL](../database/ql_trang_thiet_bi.sql) tạo bảng và các vai trò còn thiếu. [Lệnh CLI](../scripts/init-users.php) hỗ trợ cập nhật bổ sung trên lược đồ tương thích, tạo tài khoản mẫu hoặc khởi tạo Admin đầu tiên. Thông tin kết nối và dữ liệu cục bộ được cấu hình theo [README](../README.md).

## Tiêu chí nghiệm thu

| Hạng mục | Kết quả mong đợi |
| --- | --- |
| Xác thực | Thông tin sai hoặc tài khoản khóa bị từ chối. Đăng nhập thành công đổi mã phiên. Đăng xuất hủy phiên. |
| Mật khẩu tạm | Người dùng phải đổi mật khẩu trước khi mở Dashboard hoặc chức năng được cấp quyền. |
| Hồ sơ | Lưu được thông tin hợp lệ và ảnh đúng định dạng. Từ chối email trùng, ảnh sai loại hoặc sai kích thước. |
| Quản lý tài khoản | Thêm, sửa, lọc, tìm kiếm, phân trang, làm mới, khóa, mở khóa và đặt lại mật khẩu hoạt động với MySQL. |
| Phân quyền | CANBO và GIAOVIEN bị từ chối khi gọi URL quản trị. Gửi các trường hồ sơ ngoài phạm vi không thay đổi tài khoản hoặc quyền. |
| Ràng buộc | Từ chối tên đăng nhập và email trùng. Vẫn còn ít nhất một ADMIN hoạt động sau các thao tác khóa hoặc hạ quyền. |
| Cập nhật cấu trúc | Chạy lại được, giữ nguyên tài khoản và vai trò hiện có, báo lỗi khi dữ liệu cũ cản trở ràng buộc. |

## Kết quả kiểm thử

Kiểm thử tích hợp chạy trên Apache 2.4.72, PHP 8.3.38, MySQL 8.4.13 cô lập và Chrome. 39 tệp PHP qua kiểm tra cú pháp bằng PHP 8.2.37.

| Nhóm kiểm thử | Kết quả |
| --- | --- |
| Lược đồ mới và lược đồ cũ tương thích | Tạo đủ ba vai trò, bổ sung cột và khóa ngoại, giữ bản ghi và tên vai trò đã có. Chạy lại lệnh khởi tạo giữ nguyên bản băm và thời điểm tạo tài khoản. |
| Phiên đăng nhập và phân quyền | Đổi mã phiên khi đăng nhập, hủy phiên khi đăng xuất, từ chối POST thiếu CSRF, bắt đổi mật khẩu tạm và chặn URL quản trị cho CANBO và GIAOVIEN. |
| Tài khoản và MySQL | Thêm, sửa, đổi vai trò, tìm tên, tên đăng nhập và email, lọc, phân trang và làm mới. Xác nhận bản ghi trong MySQL, từ chối dữ liệu sai và các trường duy nhất bị trùng. |
| Trạng thái và mật khẩu | Khóa, mở khóa, đặt lại mật khẩu và vô hiệu hóa phiên dùng mật khẩu cũ. Từ chối khóa hoặc hạ quyền Admin cuối cùng. Hai yêu cầu khóa đồng thời vẫn để lại một Admin hoạt động. |
| Hồ sơ và tải ảnh | Lưu dữ liệu cá nhân, giới hạn trường được cập nhật, từ chối ảnh sai loại và vượt dung lượng. Ảnh hợp lệ được lưu ngoài web root và tải qua phiên của chủ tài khoản. |
| Giới hạn đăng nhập | Lần thử tiếp theo sau khi vượt ngưỡng trả HTTP 429, kể cả khi gửi từ phiên trình duyệt mới. |
| Giao diện | Chrome hiển thị hai biểu đồ Dashboard. Hủy hộp thoại giữ nguyên tài khoản, xác nhận cập nhật trạng thái. Menu di động mở và đóng được. |

Apache và PHP dùng bản sẵn có trong môi trường Laragon. Các lệnh kiểm thử chỉ ghi vào bản sao ứng dụng và MySQL tạm. Cấu hình kết nối MySQL của ứng dụng được thiết lập riêng theo [README](../README.md).

## Danh mục bàn giao

| Thư mục | Tệp tạo mới | Tệp chỉnh sửa |
| --- | --- | --- |
| Gốc dự án | | `README.md`, `AGENTS.md`, `.gitignore` |
| `app/Controllers/` | `AdminUsersController.php`, `ProfileController.php` | `DashboardController.php`, `LoginController.php` |
| `app/Core/` | `Auth.php`, `LoginThrottle.php`, `Session.php`, `Storage.php` | `Csrf.php`, `Database.php`, `Router.php`, `View.php` |
| `app/Models/` | `User.php` | |
| `app/Support/` | `AccountInput.php`, `Avatar.php` | `view_helpers.php` |
| `app/Views/` | `partials/account-contact-fields.php`, `partials/form-errors.php`, `profile/index.php`, `profile/password.php`, `users/form.php`, `users/index.php`, `users/temporary.php` | `auth/login.php`, `layouts/main.php`, `partials/header.php`, `partials/sidebar.php` |
| `database/` | `ql_trang_thiet_bi.sql` | |
| `docs/` | `module-01-quan-ly-nguoi-dung.md` | `quy-tac-nghiep-vu.md`, `yeu-cau.md`, `phan-tich-giai-doan-0.md` |
| `public/` | `assets/css/users.css`, `assets/js/users.js` | `index.php` |
| `routes/` | | `web.php` |
| `scripts/` | `init-users.php`, `user-schema.php` | |
