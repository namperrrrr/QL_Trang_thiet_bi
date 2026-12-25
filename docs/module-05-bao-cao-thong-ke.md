# Giai đoạn 5 · Báo cáo và thống kê

## Mục tiêu và phạm vi

Tổng hợp dữ liệu nghiệp vụ trên Dashboard, sáu báo cáo và các bản xuất XLSX/PDF. Mọi truy vấn đọc dữ liệu tại thời điểm lập báo cáo. Số liệu từ bản xuất và trang web dùng cùng công thức và bộ lọc. Nếu dữ liệu thay đổi giữa hai lần mở, số liệu phản ánh thời điểm của từng lần.

| Vai trò | Quyền |
| --- | --- |
| Quản trị viên, cán bộ thiết bị | Dashboard toàn trường, sáu báo cáo, dữ liệu biểu đồ, in và xuất file. |
| Giáo viên | Dashboard cá nhân có yêu cầu mượn, thiết bị đang mượn và báo hỏng của chính mình. Có thể mở danh sách cá nhân và tra cứu thiết bị theo quyền hiện tại. |

Router áp dụng kiểm tra quyền cho trang, JSON, XLSX, PDF và bản in. Dashboard giáo viên truy vấn theo mã tài khoản trong session. Tên người lập lấy từ session của người xuất. Truy vấn dùng PDO với tham số ràng buộc. File Excel lưu văn bản dưới dạng chuỗi.

## Quy tắc tính

| Báo cáo | Bảng nguồn và quy tắc |
| --- | --- |
| Hiện trạng thiết bị | `thietbi`, `loaithietbi`, `phonghoc`. Một hàng là một thiết bị vật lý. Đang quản lý là các thiết bị chưa ngừng sử dụng. Nhóm theo phòng và danh mục hiện tại, cộng nguyên giá đã ghi nhận. Sẵn sàng là tình trạng vật lý. Bàn giao còn phụ thuộc cờ cho phép mượn, lịch duyệt và báo hỏng đang mở. |
| Nhập thiết bị | `phieunhap`, `chitietphieunhap`, `nguoidung`, `loaithietbi`. Chỉ lấy phiếu đã xác nhận và dòng gắn với thiết bị vật lý. Đếm riêng số phiếu duy nhất và số dòng. Giá trị là tổng đơn giá của dòng khớp bộ lọc. Ngày dùng `NgayNhap`, danh mục từ dòng nhập, nguồn từ phiếu nhập. |
| Mượn trả | `phieumuon`, `chitietphieumuon`, `nguoidung`, `thietbi` và danh mục. Số yêu cầu theo `NgayDangKy` và trạng thái hiện tại, lọc thiết bị bằng điều kiện tồn tại ít nhất một dòng phù hợp. Số lượt bàn giao và trả lấy từng dòng thiết bị theo `ThoiGianBanGiao` hoặc `ThoiGianTraThucTe`. Xếp hạng thiết bị, giáo viên và danh mục dùng lượt bàn giao. Phiếu có thời gian trả thực tế sau hạn được tính một lần trong tháng trả. |
| Đang quá hạn | Phiếu ở `DA_BAN_GIAO`, thời gian trả thực tế trống và thời điểm lập báo cáo sau hạn dự kiến. Đếm riêng số phiếu và số thiết bị duy nhất. Bảng hiển thị từng thiết bị và độ trễ. Phiếu đã trả được tính trong lịch sử trả muộn theo ngày thực trả. |
| Bảo trì | `phieubaotri` kết hợp `thietbi`, `loaithietbi`, `phonghoc`. Yêu cầu và số lần lập phiếu theo `NgayBaoCao`, bảng tần suất xếp thiết bị có nhiều phiếu nhất lên đầu. |
| Chi phí | Chỉ lấy phiếu hoàn thành hoặc không thể sửa và có `NgayHoanThanh` trong kỳ. SUM bỏ qua NULL. Hiển thị riêng số phiếu chưa biết chi phí và các hồ sơ thiếu ngày kết thúc. Số 0 là chi phí đã xác định. Nhóm theo tháng kết thúc và phòng/danh mục hiện tại. |

Dashboard quản lý dùng hiện trạng để đếm thiết bị, phiếu chờ và quá hạn. Biểu đồ lượt bàn giao, lượt trả và chi phí dùng khoảng từ đầu tháng cách đây 11 tháng đến hết ngày hiện tại. Tổng chi phí Dashboard dùng cùng kỳ với biểu đồ chi phí và cùng công thức với báo cáo chi phí. Mọi mốc dùng giờ Việt Nam.

## Bộ lọc và file xuất

- Hiện trạng và quá hạn dùng bộ lọc thực sự có ý nghĩa tại thời điểm xem. Các báo cáo theo kỳ dùng khoảng ngày hoặc tháng/năm. Ngày cuối được tính trọn ngày. Ngày hoặc tổ hợp lọc sai trả lỗi 422.
- Phòng và danh mục dùng thông tin hiện tại trừ danh mục dòng nhập. Báo cáo hiện trạng trình bày nguyên giá ban đầu. Các chỉ số hiện trạng không diễn giải số liệu như ảnh chụp lịch sử.
- Bảng trên web phân trang độc lập theo từng nhóm. Biểu đồ nhóm lấy tối đa 15 nhóm đầu theo số lượng. File xuất dùng toàn bộ dòng phù hợp. Các tháng trong bảng hoạt động dựa trên sự kiện đã ghi nhận.
- XLSX có sheet Tổng hợp, sheet cho từng bảng, kiểu số và ngày Excel, tiền VNĐ, hàng đầu bảng màu xanh. Văn bản nhập từ người dùng được ghi rõ kiểu chuỗi. PDF dùng khổ A4, ngang cho bảng nhiều cột, font DejaVu Sans, số trang và chỗ ký. Bản in HTML dùng được khi Dompdf thiếu hoặc khi muốn in từ trình duyệt.
- File xuất được dựng theo yêu cầu. Bộ dữ liệu lớn phụ thuộc RAM và thời gian thực thi của PHP. Số tiền trên MySQL cộng dưới dạng DECIMAL, còn ô số XLSX tuân theo giới hạn độ chính xác của Excel.

## Triển khai và nghiệm thu trên Laragon

Cài thư viện và chỉ mục theo [README](../README.md#cập-nhật-giai-đoạn-5). Lược đồ vẫn gồm 10 bảng. Tệp SQL thêm năm chỉ mục ngày bằng khối có kiểm tra trước khi tạo, có thể chạy lại trên dữ liệu đang sử dụng.

1. Đăng nhập Admin hoặc cán bộ, mở cả sáu báo cáo. Đối chiếu số liệu với các phiếu đã duyệt, đã trả, đã xác nhận nhập và đã kết thúc sửa chữa.
2. Lọc theo kỳ, phòng, danh mục và trạng thái phù hợp. Thử chọn khoảng ngày nghịch và một phạm vi trống. Đối chiếu số liệu tổng hợp, biểu đồ, bảng và số dòng trong file xuất.
3. Kiểm tra phiếu nhiều thiết bị, phiếu trả muộn, phiếu còn quá hạn, chi phí trống, chi phí bằng 0 và hồ sơ thiếu ngày kết thúc. Kiểm tra XLSX kiểu số/ngày và PDF khổ A4 với tên tiếng Việt.
4. Dùng giáo viên mở Dashboard và thử truy cập trực tiếp trang, JSON, bản in và hai tuyến xuất. Các tuyến báo cáo tổng hợp phải trả 403. Kiểm tra Dashboard chỉ có dữ liệu của tài khoản đang dùng.

## Kết quả kiểm thử

Đã chạy trên Apache 2.4.72, PHP 8.3.38, MySQL 8.4.13 và Chrome trong môi trường tạm với dữ liệu kiểm thử. Kiểm tra cú pháp 89 tệp PHP và JavaScript biểu đồ đều đạt. Composer cài PhpSpreadsheet 5.13.0 và Dompdf 3.1.6 theo tệp khóa. Kiểm tra các extension của bộ phụ thuộc đạt khi bật ZIP trong cấu hình thử.

| Hạng mục | Kết quả thực tế |
| --- | --- |
| SQL và hồi quy | Nhập nguyên tệp SQL hai lần, MySQL vẫn có 10 bảng và 6 thiết bị mẫu. Bộ ca HTTP Giai đoạn 1–4 đạt, gồm quyền tài khoản, nhập thiết bị, duyệt mượn song song, nhận trả và xác nhận sửa chữa. |
| Dashboard và quyền | Dashboard quản lý đọc số liệu MySQL, hiện bốn biểu đồ trong Chrome. Giáo viên có Dashboard cá nhân. Truy cập trực tiếp trang, JSON, bản in, Excel và PDF bằng giáo viên trả 403, khách được đưa về đăng nhập. |
| Thiết bị và nhập kho | Đối chiếu số lượng theo phòng, danh mục, trạng thái và tổng nguyên giá. Phiếu nhập mẫu có ba thiết bị thuộc hai danh mục. Lọc một danh mục cho kết quả một phiếu, hai thiết bị và tổng 200 ₫. Phiếu nháp và đã hủy được loại ra. |
| Mượn trả và quá hạn | Một phiếu nhiều thiết bị khớp bộ lọc chỉ đếm một phiếu. Khi lọc tháng 7, dữ liệu kiểm thử cho một yêu cầu đăng ký, ba lượt bàn giao, hai lượt trả và một phiếu trả muộn. Phiếu đã trả muộn không xuất hiện trong bảng quá hạn. |
| Bảo trì và chi phí | Kiểm tra phân trang bảng yêu cầu, số lần sửa và các nhóm chi phí. Ba phiếu kết thúc trong kỳ có tổng 123,45 ₫, gồm một phiếu bằng 0 và một phiếu chưa xác định. Một hồ sơ thiếu ngày kết thúc được liệt kê riêng. Chi phí đang sửa được loại khỏi tổng thực tế. |
| Bộ lọc và biểu đồ | Kỳ tính trọn ngày cuối, kể cả bản ghi lúc 23:59:59. Khoảng ngày nghịch, tháng thiếu năm và tham số sai kiểu bị từ chối. Kiểm tra kết quả trống, JSON theo bộ lọc và Chart.js thực tế trên màn hình rộng 390 px. |
| Excel | Tải cả sáu báo cáo, mở lại XLSX bằng PhpSpreadsheet. Đối chiếu giá trị và ngày kiểu số Excel, văn bản bắt đầu bằng dấu bằng vẫn là chuỗi. File xuất từ trang hai chứa cả dữ liệu ngoài trang hiện tại. |
| PDF và bản in | Tải cả sáu PDF và kiểm tra có dấu tiếng Việt, khổ A4, số trang, chỗ ký và tọa độ chữ trong lề. Kiểm tra trực quan bản chi phí có mô tả dài, dàn phần mô tả trên hàng rộng qua bốn trang. Tắt thư mục thư viện trên bản thử cho kết quả PDF chuyển sang bản in, XLSX báo thiếu phụ thuộc và báo cáo web vẫn mở. |

Database Laragon của trường chưa được thay đổi trong lần bàn giao này. PHP dòng lệnh của Laragon hiện chưa nạp ZIP. Khi nghiệm thu, kiểm tra ZIP ở cả Terminal và Apache để cài thư viện và xuất XLSX. Phiên kiểm thử tổng thể và nghiệm thu trên dữ liệu trường chờ Business Analyst xác nhận.

## Tệp bàn giao

| Tạo mới | Chỉnh sửa |
| --- | --- |
| `composer.json`, `composer.lock` | `.gitignore`, `README.md`, `routes/web.php`, `database/ql_trang_thiet_bi.sql` |
| `app/Controllers/ReportController.php`, `app/Models/Report.php`, `app/Models/ReportDashboard.php` | `app/Controllers/DashboardController.php`, `app/Views/dashboard/index.php`, `app/Views/layouts/main.php`, `app/Views/partials/sidebar.php` |
| `app/Support/ReportFilters.php`, `ReportFormat.php`, `ReportExport.php` | `public/assets/js/dashboard.js` |
| `app/Views/reports/index.php`, `charts.php`, `print.php`, `public/assets/css/reports.css` | `docs/yeu-cau.md`, `docs/quy-tac-nghiep-vu.md` |
| `docs/module-05-bao-cao-thong-ke.md` | |
