# Giai đoạn 2 · Quản lý trang thiết bị

## Phạm vi và quyền truy cập

| Chức năng | ADMIN | CANBO | GIAOVIEN |
| --- | --- | --- | --- |
| Danh sách, tìm kiếm, lọc và chi tiết thiết bị | Có | Có | Có |
| Quản lý danh mục và phòng | Có | Có | |
| Đăng ký hồ sơ hiện có, sửa và ngừng sử dụng | Có | Có | |
| Lập, sửa, xác nhận và hủy phiếu nhập nháp | Có | Có | |
| Xem giá, nguồn kinh phí, ghi chú nội bộ và phiếu nhập | Có | Có | |

Router dùng phiên đăng nhập và kiểm tra quyền trên mỗi tuyến. Truy vấn cho trang chi tiết dành cho giáo viên chỉ đọc các cột dùng để tra cứu. Dashboard và danh sách thiết bị lấy số liệu thực, gồm cả thiết bị đã ngừng sử dụng trong tổng số.

## Quy tắc nghiệp vụ

- Danh mục và phòng mới hoạt động theo mặc định. Tên danh mục và ký hiệu phòng là duy nhất. Danh mục hoặc phòng chỉ được ngừng sử dụng khi toàn bộ thiết bị đang tham chiếu đã ngừng sử dụng hoặc đã chuyển đi. Phiếu nháp được kiểm tra lại lúc xác nhận nếu danh mục hoặc phòng đổi trạng thái.
- Mỗi hồ sơ đại diện cho một thiết bị vật lý. Mã quản lý duy nhất trong toàn bộ hồ sơ, kể cả các hồ sơ đã ngừng sử dụng. Danh mục và phòng là thông tin bắt buộc.
- Đăng ký hồ sơ cũ dùng cho thiết bị đã thuộc nhà trường, tình trạng khởi tạo là Sẵn sàng hoặc Hư hỏng. Ngày nhập, nguyên giá và nguồn kinh phí có thể để trống nếu chưa có thông tin. Khi có ngày nhập, ngày phải hợp lệ và không vượt quá ngày hiện tại. Mọi giá trị tiền là số không âm, có tối đa hai chữ số thập phân.
- Có thể chuyển thủ công giữa Sẵn sàng và Hư hỏng. Trạng thái Đang mượn được cập nhật khi bàn giao và trả ở [Giai đoạn 3](module-03-quan-ly-muon-tra.md). Đang sửa chữa dành cho luồng bảo trì. Hệ thống bảo vệ tình trạng, thông tin nhận dạng, vị trí và cờ cho phép mượn của thiết bị đang mượn hoặc có lịch duyệt còn hiệu lực. Thiết bị đang mượn hoặc đang sửa chữa không thể bị ngừng sử dụng.
- Ngừng sử dụng giữ hồ sơ và mã quản lý, đặt cờ cho phép mượn về không. Trạng thái này được giữ khi chỉnh thông tin hồ sơ.
- Mỗi dòng phiếu nhập là một thiết bị. Số phiếu duy nhất, nhà cung cấp và ngày nhập là thông tin bắt buộc. Phiếu nháp có thể lưu trước khi thêm dòng. Các dòng nháp chưa liên kết thiết bị và có thể thay đổi. Phiếu đã hủy giữ lại các dòng hiện có.
- Xác nhận yêu cầu phiếu còn nháp và có ít nhất một dòng hợp lệ. Giao dịch khóa phiếu, dòng chi tiết, danh mục và phòng liên quan, kiểm tra mã quản lý, tạo thiết bị Sẵn sàng, liên kết từng dòng và cập nhật thời điểm xác nhận. Ngày nhập và nguồn kinh phí lấy từ đầu phiếu; nguyên giá lấy từ đơn giá của dòng. Lỗi ở bất kỳ bước nào sẽ hoàn tác cả giao dịch.
- Phiếu đã xác nhận hoặc đã hủy được xem lại. Tổng số thiết bị và tổng giá trị tính trực tiếp từ các dòng, dựa trên đơn giá của phiếu. Thay đổi hồ sơ thiết bị sau đó không sửa đơn giá trên phiếu đã chốt.
- Danh sách có 10 dòng mỗi trang. Ảnh JPG, PNG và WebP được kiểm tra từ nội dung tệp, tối đa 2 MB và 4096 × 4096 pixel, đổi tên ngẫu nhiên và lưu ngoài `public/`. Apache chặn truy cập trực tiếp vào `storage/`, còn ứng dụng phục vụ ảnh qua tuyến xác thực. Thao tác ghi dùng POST, CSRF và tham số PDO.

## Cơ sở dữ liệu

[Bản cập nhật SQL](../database/module-02-equipment.sql) tạo `loaithietbi`, `phonghoc`, `thietbi`, `phieunhap` và `chitietphieunhap` theo InnoDB, utf8mb4. `phieunhap.MaNguoiLap` tham chiếu tài khoản của Giai đoạn 1. `chitietphieunhap.MaThietBi` có thể NULL khi phiếu nháp hoặc đã hủy, và là duy nhất sau khi có liên kết.

Các bước nhập SQL và cấp quyền trên Laragon có trong [README](../README.md).

## Tiêu chí nghiệm thu

| Hạng mục | Kết quả mong đợi |
| --- | --- |
| Danh mục và phòng | Thêm, sửa, tìm theo tên hoặc mã, lọc loại phòng, phát hiện trùng và thực thi điều kiện ngừng sử dụng. |
| Hồ sơ thiết bị | Đăng ký, xem, sửa, tải ảnh, tìm kiếm, lọc, phân trang, từ chối dữ liệu sai và áp dụng quy tắc trạng thái. |
| Phiếu nhập | Tạo nhiều dòng, sửa và hủy nháp, xem chi tiết và tìm kiếm. Xác nhận tạo đúng số thiết bị vật lý, liên kết dòng và giữ giá gốc. |
| Tính nhất quán | Đụng mã hoặc danh mục, phòng không còn hoạt động làm phiếu giữ trạng thái nháp. Hai yêu cầu xác nhận cùng phiếu chỉ tạo một bộ hồ sơ. |
| Phân quyền | ADMIN và CANBO thao tác được. GIAOVIEN tra cứu, không nhận dữ liệu nội bộ và bị từ chối trên URL quản lý. |
| Hồi quy | Đăng nhập, đăng xuất, đổi mật khẩu, hồ sơ, quyền và quản trị tài khoản tiếp tục hoạt động. |

## Kết quả kiểm thử

Kiểm thử tích hợp sử dụng Apache 2.4.72 và PHP 8.3.38 của Laragon, MySQL 8.4.13 cô lập và Chrome. Ứng dụng dùng tài khoản MySQL với các quyền trong README.

| Nhóm kiểm thử | Kết quả |
| --- | --- |
| Cập nhật SQL | Nhập hai lần vẫn có đúng bảy danh mục mẫu. Bản cập nhật giữ lược đồ tài khoản Giai đoạn 1. |
| Danh mục và phòng học | Thêm, sửa, tìm kiếm, lọc loại phòng, chống trùng, kích hoạt lại và từ chối ngừng sử dụng khi còn thiết bị đang quản lý. |
| Hồ sơ thiết bị | Lưu dữ liệu và ảnh hợp lệ. Từ chối giá âm, ngày tương lai, mã trùng, ảnh sai định dạng hoặc vượt dung lượng. Tìm kiếm, lọc, phân trang và bảo vệ trạng thái đang mượn hoặc sửa chữa đều đạt. |
| Phiếu nhập | Tạo và sửa phiếu nhiều dòng, hủy bản nháp, tìm theo số, ngày và nhà cung cấp. Xác nhận tạo đúng số hồ sơ, liên kết mã thiết bị và giữ chính xác tổng tiền theo dòng. |
| Giao dịch | Từ chối phiếu rỗng, mã đã có và phòng đã ngừng sử dụng. Lỗi MySQL ở dòng sau hoàn tác hồ sơ và liên kết của dòng trước. Hai yêu cầu xác nhận đồng thời chỉ tạo một bộ thiết bị. |
| Phân quyền | ADMIN và CANBO quản lý được dữ liệu. GIAOVIEN xem ảnh, tra cứu và mở chi tiết; các tuyến ghi và tuyến phiếu nhập trả 403. HTML dành cho giáo viên không chứa giá, kinh phí hoặc ghi chú nội bộ. |
| Giao diện và hồi quy | Chrome hiển thị hai biểu đồ thực, menu di động, thêm và bỏ dòng phiếu, tính tổng và gửi biểu mẫu. Kiểm thử lại đăng nhập, đăng xuất, hồ sơ, ảnh đại diện, đổi mật khẩu và quản trị tài khoản đều đạt. |

Cơ sở dữ liệu kiểm thử tách khỏi MySQL vận hành. Workspace hiện chỉ có mẫu cấu hình PDO, nên SQL Giai đoạn 2 được bàn giao để nhập vào cơ sở dữ liệu của người dùng theo README.

## Danh mục tệp bàn giao

| Thư mục | Tạo mới | Chỉnh sửa |
| --- | --- | --- |
| Gốc dự án | | `.gitignore`, `README.md` |
| `app/Controllers/` | `EquipmentController.php`, `IntakeController.php`, `InventoryDirectoryController.php` | `DashboardController.php` |
| `app/Core/` | | `Auth.php`, `Router.php` |
| `app/Models/` | `Equipment.php`, `Intake.php`, `InventoryDirectory.php`, `InventoryStore.php` | |
| `app/Support/` | `InventoryInput.php`, `InventoryPage.php`, `UploadedImage.php` | `Avatar.php` |
| `app/Views/` | `inventory/directory/{form,index}.php`, `inventory/equipment/{form,index,show}.php`, `inventory/intake/{form,index,line,show}.php`, `inventory/partials/{metrics,pager,physical-fields}.php` | `dashboard/index.php`, `layouts/main.php`, `partials/sidebar.php` |
| `database/` | `module-02-equipment.sql` | |
| `docs/` | `module-02-quan-ly-trang-thiet-bi.md` | `yeu-cau.md`, `quy-tac-nghiep-vu.md` |
| `public/assets/` | `css/inventory.css`, `js/inventory.js` | `js/dashboard.js` |
| `routes/` | | `web.php` |
| `storage/` | `.htaccess` | |

`app/Models/DashboardSample.php` được bỏ sau khi Dashboard chuyển sang dữ liệu thiết bị trong MySQL.
