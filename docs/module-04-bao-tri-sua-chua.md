# Giai đoạn 4 · Bảo trì và sửa chữa

## Mục tiêu và tác nhân

Theo dõi một sự cố trên một thiết bị vật lý từ lúc báo hỏng đến lúc kết thúc. Hồ sơ gắn với mã thiết bị, người báo cáo và biên bản trả nếu sự cố được ghi nhận khi nhận lại thiết bị.

| Tác nhân | Phạm vi |
| --- | --- |
| Giáo viên | Tìm thiết bị, xem ảnh và tình trạng, báo hỏng, xem các bước và kết quả trên yêu cầu của mình. Dashboard chỉ liệt kê các yêu cầu cá nhân. |
| Cán bộ thiết bị, Admin | Báo hỏng, xem toàn trường, tiếp nhận hoặc từ chối, lập phiếu, ghi tiến độ, đơn vị, chi phí, kết quả kiểm tra và xác nhận kết thúc. Tra cứu lịch sử từ menu hoặc hồ sơ thiết bị. |

## Quy trình và trạng thái

| Thao tác | Trạng thái sau thao tác | Tình trạng vật lý và lịch mượn |
| --- | --- | --- |
| Báo hỏng | `CHO_TIEP_NHAN` | Giữ tình trạng hiện tại. Tạm chặn duyệt và bàn giao, kể cả đối với lịch đã duyệt. |
| Tiếp nhận | `DA_TIEP_NHAN` | Người xử lý kiểm tra thiết bị đã trả và còn sử dụng. Ghi nhận người tiếp nhận, thời gian tiếp nhận và chuyển thiết bị thành `HU_HONG`. |
| Từ chối khi chờ tiếp nhận | `TU_CHOI` | Lưu lý do, người xử lý và thời điểm cập nhật. Bỏ chặn do yêu cầu này. Các điều kiện mượn sẵn có tiếp tục áp dụng. |
| Lập phiếu | `DANG_SUA_CHUA` | Cấp số phiếu BT, ghi giờ bắt đầu và đơn vị sửa. Thiết bị chuyển thành `DANG_SUA_CHUA`. |
| Cập nhật tiến độ | `DANG_SUA_CHUA` | Cho phép cập nhật công việc, kết quả kiểm tra, ghi chú kỹ thuật, đơn vị và chi phí. |
| Xác nhận đủ điều kiện sử dụng | `HOAN_THANH` | Ghi kết quả, người xác nhận, giờ kết thúc và chi phí. Thiết bị trở lại `SAN_SANG`. |
| Xác nhận không thể sửa | `KHONG_THE_SUA` | Ghi nguyên nhân, người xác nhận, giờ kết thúc và chi phí. Thiết bị trở về `HU_HONG`. |

Cán bộ có thể báo hỏng cho thiết bị đang hư, tiếp nhận rồi lập phiếu như đối với yêu cầu từ giáo viên. Phiếu đã kết thúc chỉ cho tra cứu. Mỗi sự cố tiếp theo được ghi thành yêu cầu mới.

## Quy tắc dữ liệu

- Số yêu cầu YC sinh khi gửi báo cáo. Số phiếu BT sinh khi bắt đầu sửa. Mỗi số gồm tiền tố, ngày Việt Nam và hậu tố ngẫu nhiên.
- Người báo cáo lấy từ phiên đăng nhập. Người tiếp nhận là người phụ trách phiếu. Người xác nhận cuối có thể là cán bộ khác và được ghi riêng. Ngày giờ để trống ở bước bắt đầu hoặc kết thúc lấy giờ xác nhận của hệ thống, theo UTC+7.
- Mô tả hư hỏng, lý do từ chối, đơn vị sửa và kết luận cuối bắt buộc tại bước tương ứng. Giờ bắt đầu từ thời điểm tiếp nhận. Giờ kết thúc từ thời điểm bắt đầu. Hệ thống chỉ ghi nhận sự kiện đã xảy ra.
- Chi phí dùng DECIMAL(15,2). Ô trống biểu thị chưa xác định, 0 là đã xác định không phát sinh chi phí. Tổng cộng tính một lần trên giá trị hiện có của mỗi phiếu và bao gồm cả chi phí đã ghi ở phiếu đang sửa. Giáo viên không có quyền xem số tiền hoặc ghi chú nội bộ.
- Bộ lọc thời gian dùng ngày báo cáo theo giờ Việt Nam và bao gồm toàn bộ ngày cuối. Danh sách phiếu hiển thị những yêu cầu đã có số BT. Lịch sử hiển thị cả ba trạng thái kết thúc, bao gồm yêu cầu bị từ chối trước khi lập phiếu.
- Báo hỏng khi đang mượn giữ nguyên trạng thái đang mượn. Kiểm tra khi trả bình thường giữ yêu cầu đang chờ. Trả hư hỏng sẽ liên kết dòng trả với yêu cầu đang mở hoặc tạo yêu cầu mới trong chính giao dịch trả. Mô tả và tác giả báo cáo ban đầu được giữ riêng với ghi chú, người nhận và giờ trả trong biên bản mượn.
- Lịch đã duyệt giữ nguyên. Màn hình chi tiết phiếu mượn cảnh báo khi thiết bị có yêu cầu đang mở hoặc tình trạng vật lý cản trở bàn giao. Cán bộ có thể hủy lịch và ghi lý do qua chức năng mượn trả.
- Thay đổi trạng thái thiết bị bằng biểu mẫu quản lý thiết bị bị chặn trong thời gian xử lý sự cố. Khi sửa thành công, các điều kiện cũ về cho phép mượn, tài khoản và lịch trùng vẫn được kiểm tra.

## Lược đồ và kiểm soát đồng thời

Tệp SQL tổng hợp bổ sung một bảng InnoDB `phieubaotri`. Các khóa ngoại trỏ tới thiết bị, người báo cáo, người xử lý, người xác nhận và dòng chi tiết mượn. Trường nguồn phân biệt báo trực tiếp với yêu cầu sinh từ biên bản trả. Bảng lưu cả nội dung xử lý, ghi chú kỹ thuật và kết quả kiểm tra.

Chỉ mục duy nhất trên cột tính toán `ThietBiDangXuLy` bảo đảm mỗi thiết bị chỉ có một yêu cầu mở. Cột này bằng NULL ở các trạng thái kết thúc để lưu được nhiều lần sửa. Số YC, số BT và mã chi tiết mượn đều có ràng buộc duy nhất. Các chỉ mục theo trạng thái, người báo và ngày hỗ trợ tra cứu.

Khi thay đổi hồ sơ, ứng dụng khóa bản ghi thiết bị, đọc lại phiếu có khóa rồi kiểm tra bước hiện tại. Xác nhận kết quả, cập nhật thiết bị và hoàn tất giao dịch là một thao tác. Kiểm tra khi duyệt hoặc bàn giao dùng cùng khóa thiết bị. Người dùng truy cập qua router có xác thực, kiểm tra quyền và CSRF. Truy vấn cho giáo viên ràng buộc mã người báo.

## Nghiệm thu trên Laragon

1. Nhập bảng và cấp quyền theo [README](../README.md#cập-nhật-giai-đoạn-4). Đăng nhập bằng một giáo viên và một cán bộ ở hai phiên riêng.
2. Báo hỏng thiết bị sẵn sàng. Kiểm tra phiếu ở mục chờ, trạng thái thiết bị và cảnh báo khi duyệt hoặc bàn giao. Dùng giáo viên khác để kiểm tra quyền truy cập chi tiết qua URL.
3. Tiếp nhận, lập phiếu với chi phí trống, sau đó cập nhật chi phí và xác nhận kết quả. Đối chiếu chi phí, người xử lý và trạng thái tại Dashboard, lịch sử và chi tiết thiết bị.
4. Thử thêm trường hợp từ chối có lý do, sửa không thành công, trả hư hỏng có hoặc chưa có báo cáo trước đó, và trả bình thường khi đang có báo cáo chờ.

## Kết quả kiểm thử

Kết quả được đối chiếu trên Apache 2.4.72, PHP 8.3.38 và MySQL 8.4.13 trong môi trường riêng. Kiểm tra cú pháp đạt trên 80 tệp PHP.

| Tiêu chí | Kết quả thực tế |
| --- | --- |
| Cài đặt và cập nhật | Nhập nguyên tệp SQL hai lần. MySQL có 10 bảng, giữ 6 thiết bị mẫu. Lược đồ thử không nạp mẫu cũng chạy được với quyền tài khoản ứng dụng trong README. |
| Báo hỏng và quyền | Giáo viên chọn thiết bị, gửi báo cáo, xem tiến độ của mình. Thiếu mô tả, thiết bị ngừng sử dụng, báo trùng và POST thiếu CSRF bị chặn. Mã người báo gửi thêm từ trình duyệt không thay đổi tác giả. Giáo viên khác truy cập chi tiết nhận 404, các tuyến xử lý và lịch sử toàn trường trả 403. |
| Báo cáo đồng thời | Hai phiên gửi báo cáo cho cùng thiết bị. MySQL chỉ ghi một yêu cầu mở. |
| Tiếp nhận và từ chối | Cán bộ tiếp nhận sau khi thiết bị được trả. Cả trạng thái vật lý và biên bản bàn giao đang mở đều được kiểm tra. Từ chối yêu cầu bắt buộc có lý do, giải phóng chặn do báo hỏng và giữ nguyên lịch hẹn. |
| Lập phiếu và chi phí | Ngày sai, ngày trước tiếp nhận, chi phí âm bị từ chối. Lúc bắt đầu mới có số BT. Cập nhật tiến độ giữ trạng thái đang sửa. Giáo viên xem được thông tin tiến độ gửi cho họ. Chi phí, đơn vị và ghi chú kỹ thuật chỉ xuất hiện cho cán bộ hoặc Admin. Phân biệt giá trị NULL, 0 và 123.456,78 ₫. |
| Kết thúc | Kết quả trống, ngày kết thúc trước ngày bắt đầu và gửi lại sau kết thúc bị chặn. Hai phiên xác nhận song song trả về một lần thành công. Sửa thành công cho phép duyệt mượn lại. Không thể sửa đưa thiết bị về hư hỏng và ghi nhận người xác nhận. |
| Giao dịch | Tạo lỗi MySQL ở lần cập nhật thiết bị cuối cùng khi kết thúc. Sau hoàn tác, cả phiếu và thiết bị vẫn đang sửa. |
| Tích hợp mượn trả | Trả hư hỏng tạo yêu cầu mới hoặc liên kết đúng dòng trả vào báo cáo đã có, giữ mô tả gốc và người nhận trả. Trả bình thường giữ yêu cầu chờ. Lịch đã duyệt hiển thị cảnh báo. Chặn duyệt và bàn giao khi báo hỏng chờ xử lý, chặn đăng ký, duyệt và bàn giao khi đang sửa. Cán bộ vẫn hủy được lịch kèm lý do. |
| Tra cứu và Dashboard | Đối chiếu bảng, nguồn trả, người xác nhận, trạng thái thiết bị, chi phí và tổng Dashboard với dữ liệu MySQL. Kiểm tra lịch sử thiết bị, bộ lọc kết hợp và trang thứ hai của lịch sử. Dashboard của giáo viên chỉ hiện yêu cầu riêng. |
| Trình duyệt và hồi quy | Chrome chọn thiết bị từ danh sách báo hỏng trên màn hình rộng 390 px và hiển thị đúng thông tin. Các ca HTTP về tài khoản, phân quyền, thiết bị, nhập kho, lịch mượn, bàn giao và trả tiếp tục đạt. |

Việc đối chiếu trên database Laragon của trường còn chờ nghiệm thu. Khi nâng cấp, những thiết bị đã hư từ trước có thể được cán bộ lập yêu cầu nội bộ. Liên kết tự động áp dụng cho những lần xác nhận trả từ lúc triển khai Giai đoạn 4.

## Danh mục tệp bàn giao

| Thư mục | Tạo mới | Chỉnh sửa cho Giai đoạn 4 |
| --- | --- | --- |
| Gốc và định tuyến | | `README.md`, `routes/web.php` |
| `database/` | | `ql_trang_thiet_bi.sql` |
| `app/Controllers/` | `MaintenanceController.php` | `EquipmentController.php`, `DashboardController.php` |
| `app/Models/` | `Maintenance.php`, `MaintenanceWorkflow.php` | `Loan.php`, `Equipment.php` |
| `app/Support/` | `MaintenanceInput.php` | |
| `app/Views/maintenance/` | `report.php`, `index.php`, `show.php`, `actions.php`, `metrics.php`, `summary.php` | |
| Các view tích hợp trong `app/Views/` | | `partials/sidebar.php`, `layouts/main.php`, `dashboard/index.php`, `inventory/equipment/show.php`, `loans/show.php` |
| `public/assets/css/` | | `inventory.css` |
| `docs/` | `module-04-bao-tri-sua-chua.md` | `quy-tac-nghiep-vu.md`, `yeu-cau.md`, `module-03-quan-ly-muon-tra.md` |
