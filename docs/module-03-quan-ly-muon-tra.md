# Giai đoạn 3 · Quản lý mượn trả

## Quyền và phạm vi

| Chức năng | GIAOVIEN | ADMIN và CANBO |
| --- | --- | --- |
| Xem danh sách, chi tiết và lịch sử | Phiếu của mình | Mọi phiếu |
| Đăng ký, sửa yêu cầu đang chờ duyệt | Phiếu của mình | |
| Hủy phiếu còn chờ duyệt hoặc đã duyệt | Phiếu của mình, lý do tùy chọn | Mọi phiếu, bắt buộc lý do |
| Duyệt, từ chối, bàn giao và xác nhận trả | | Có |
| Theo dõi toàn bộ phiếu đang mượn và quá hạn | | Có |

Các tuyến ghi sử dụng POST, CSRF và tham số PDO. Việc tra cứu và thao tác của giáo viên kiểm tra chủ phiếu tại máy chủ. Người mượn lấy từ tài khoản đang đăng nhập.

## Trạng thái và lịch

| Từ | Có thể chuyển sang | Điều kiện chính |
| --- | --- | --- |
| Chờ duyệt | Đã duyệt | Người mượn hoạt động, hạn trả còn hiệu lực, thiết bị hợp lệ và không trùng lịch |
| Chờ duyệt | Từ chối | Nhập lý do và lưu người xử lý, thời điểm |
| Chờ duyệt hoặc Đã duyệt | Đã hủy | Chưa bàn giao. Lưu người hủy, thời điểm và lý do nếu có |
| Đã duyệt | Đã bàn giao | Tài khoản hoạt động, thiết bị thực sự sẵn sàng, đúng khung giờ duyệt |
| Đã bàn giao | Đã trả | Ghi kết quả kiểm tra tất cả thiết bị trong một lần |

- Yêu cầu có ít nhất một thiết bị và mỗi thiết bị chỉ xuất hiện một lần. Thời gian mượn mới từ hiện tại, thời gian trả dự kiến sau thời gian mượn. Chỉ sửa phiếu đang chờ duyệt.
- Thiết bị phải có cờ cho phép mượn. Thiết bị đang mượn có thể được đăng ký nếu phiếu đang bàn giao chưa quá hạn và lịch mới bắt đầu từ hạn trả dự kiến của phiếu đó. Thiết bị có tình trạng vật lý và hồ sơ bàn giao không khớp cần được xử lý trước.
- Chỉ phiếu đã duyệt hoặc đã bàn giao giữ lịch. Hai khoảng giao nhau khi bắt đầu của mỗi khoảng sớm hơn kết thúc của khoảng kia. Lịch liền kề tại cùng một mốc được chấp nhận. Tình trạng vật lý chỉ chuyển sang Đang mượn khi bàn giao thành công.
- Xác nhận bàn giao từ thời điểm mượn dự kiến tới trước hạn trả. Hệ thống ghi tình trạng Sẵn sàng và ghi chú cán bộ nhập cho từng thiết bị. Chỉ cần một thiết bị không đủ điều kiện thì cả phiếu giữ nguyên.
- Khi trả, thiết bị bình thường chuyển về Sẵn sàng. Thiết bị hư hỏng chuyển sang Hư hỏng, có ghi chú bắt buộc và vẫn hoàn tất trả. Từ Giai đoạn 4, thao tác trả hư hỏng đồng thời liên kết dòng kiểm tra với yêu cầu đang mở hoặc tạo yêu cầu mới. Yêu cầu báo hỏng chờ xác minh tiếp tục chặn duyệt và bàn giao kể cả khi kiểm tra trả bình thường. Xem [module Bảo trì và sửa chữa](module-04-bao-tri-sua-chua.md).
- Thiết bị đã có lịch duyệt còn hiệu lực hoặc đang mượn được bảo vệ khỏi thao tác ngừng sử dụng hoặc thay đổi nhận dạng, vị trí, danh mục, cờ cho phép mượn và tình trạng. Các thông tin như ghi chú và ảnh vẫn có thể cập nhật.
- Quá hạn được tính khi phiếu đã bàn giao và giờ hiện tại sau hạn trả. Phiếu đã duyệt đến hạn nhưng chưa bàn giao hiển thị “Hết thời gian bàn giao”. Phiếu đã trả muộn giữ thời điểm trả thực tế và badge “Trả muộn” trong lịch sử.
- Bộ lọc khoảng ngày áp dụng cho ngày mượn dự kiến, tính cả ngày bắt đầu và kết thúc. Mỗi trang có 10 phiếu. Số liệu quản trị tính trên mọi phiếu, số liệu giáo viên chỉ tính trên phiếu cá nhân.
- Thời gian lưu theo giờ Việt Nam. Giao diện nhập ngày giờ theo phút và thời điểm xử lý lưu chính xác đến giây. Giai đoạn này xử lý bàn giao và trả trọn phiếu.

## Cơ sở dữ liệu và giao dịch

[SQL Giai đoạn 3](../database/ql_trang_thiet_bi.sql) bổ sung `phieumuon` và `chitietphieumuon`, liên kết tài khoản và từng thiết bị đã có. Cặp mã phiếu và mã thiết bị là duy nhất. Xem [hướng dẫn cập nhật Laragon](../README.md#cập-nhật-giai-đoạn-3).

Duyệt, bàn giao và trả đều khóa phiếu trước, khóa các thiết bị theo mã rồi kiểm tra lại. Sau khi có khóa thiết bị, giao dịch duyệt đọc lịch có hiệu lực để ngăn hai phiếu được duyệt trùng lịch. Bàn giao và trả cập nhật phiếu, các chi tiết và trạng thái vật lý cùng một lần. Dashboard lấy số lượng Sẵn sàng và Đang mượn từ các trạng thái vật lý đó.

## Tiêu chí nghiệm thu

- Tạo yêu cầu một hoặc nhiều thiết bị. Từ chối ngày giờ sai, mã lặp, thiết bị không đủ điều kiện và thao tác với phiếu của người khác.
- Sửa, hủy, duyệt và từ chối theo đúng trạng thái, kiểm tra lịch chồng lấn và lịch liền kề. Hai lượt duyệt đồng thời không cùng giữ được thiết bị trùng lịch.
- Bàn giao toàn bộ trong khoảng đã duyệt. Trả đủ từng thiết bị, giữ ghi chú hư hỏng, từ chối bàn giao hoặc trả lặp lại.
- Phân biệt quá hạn trả và hết thời gian bàn giao. Khi trả muộn, số phiếu đang quá hạn giảm và lịch sử vẫn thể hiện trả muộn.
- Kiểm tra bản ghi giao dịch trong MySQL và hồi quy xác thực, hồ sơ, quản lý tài khoản, danh mục, phòng, hồ sơ thiết bị và phiếu nhập.

## Kết quả kiểm thử

Kiểm thử tích hợp chạy trên Apache 2.4.72, PHP 8.3.38, MySQL 8.4.13 cô lập và Chrome.

| Nhóm kiểm thử | Kết quả |
| --- | --- |
| SQL và quyền | Nhập SQL Giai đoạn 3 hai lần thành công. Tài khoản MySQL với quyền trong README thực hiện được các ca kiểm thử. |
| Yêu cầu và quyền sở hữu | Tạo một và nhiều thiết bị, sửa và hủy phiếu, từ chối dữ liệu sai, chặn giáo viên truy cập hoặc sửa phiếu của người khác. Admin và cán bộ xử lý được yêu cầu của giáo viên. |
| Phê duyệt và lịch | Chỉ một trong hai lượt duyệt đồng thời giữ được thiết bị trùng lịch. Lịch liền kề được duyệt. Phiếu có hạn đã qua, tài khoản khóa hoặc thiết bị quá hạn bị từ chối. |
| Bàn giao và trả | Bàn giao sớm, tài khoản khóa hoặc thiết bị không sẵn sàng đều bị chặn. Lỗi MySQL ở thiết bị thứ hai hoàn tác thiết bị đầu tiên. Trả cả thiết bị bình thường và hư hỏng, giữ ghi chú và chặn thao tác lặp. |
| Quá hạn và Dashboard | Phân biệt hết giờ bàn giao với quá hạn trả. Phiếu trả muộn rời danh sách quá hạn và còn badge trong lịch sử. Dashboard đọc số thiết bị theo trạng thái vật lý từ MySQL. |
| Giao diện và hồi quy | Chrome hiển thị biểu đồ và menu di động, giữ lựa chọn khi đổi từ khóa, gửi đúng hai thiết bị đã chọn. Các ca HTTP về tài khoản, hồ sơ cá nhân, danh mục, phòng, thiết bị và phiếu nhập tiếp tục đạt. |

Workspace hiện chỉ có mẫu cấu hình PDO. Kiểm thử ghi dữ liệu vào MySQL cô lập. SQL bàn giao sẵn để áp dụng vào cơ sở dữ liệu Laragon theo README.

## Danh mục tệp bàn giao

| Thư mục | Tạo mới | Chỉnh sửa |
| --- | --- | --- |
| Gốc dự án và định tuyến | | `README.md`, `routes/web.php` |
| `app/Core/` | | `Auth.php`, `Database.php`, `Router.php` |
| `app/Controllers/` | `LoanController.php` | |
| `app/Models/` | `Loan.php`, `LoanSchedule.php` | `Equipment.php` |
| `app/Support/` | `LoanInput.php`, `LoanTime.php` | |
| `app/Views/` | `loans/form.php`, `loans/index.php`, `loans/inspection.php`, `loans/show.php`, `loans/status.php` | `inventory/equipment/show.php`, `layouts/main.php`, `partials/sidebar.php` |
| `database/` | `ql_trang_thiet_bi.sql` | |
| `docs/` | `module-03-quan-ly-muon-tra.md` | `module-02-quan-ly-trang-thiet-bi.md`, `quy-tac-nghiep-vu.md`, `yeu-cau.md` |
| `public/assets/` | `css/loans.css`, `js/loans.js` | |
