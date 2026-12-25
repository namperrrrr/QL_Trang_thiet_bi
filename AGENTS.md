# Quy tắc phát triển dự án

- Phát triển hệ thống quản lý trang thiết bị cho Trường THPT Tân Trào. Người dùng dự án giữ vai trò Business Analyst và xác nhận nghiệp vụ.
- Thực hiện lần lượt các giai đoạn và module. Trước khi viết mã cho một module, trình bày phân tích yêu cầu và kế hoạch. Sau khi hoàn thành, kiểm thử, báo cáo kết quả và chờ Business Analyst xác nhận trước khi chuyển sang module tiếp theo.
- Giữ nguyên nghiệp vụ đã thống nhất. Cập nhật tài liệu trong `docs/` khi Business Analyst xác nhận thay đổi. Chỉ sửa module đã hoàn thiện khi cần đáp ứng phần việc đang được duyệt.
- Dùng PHP thuần theo MVC, MySQL qua PDO, HTML5, CSS3, JavaScript thuần, Bootstrap 5 và Chart.js. Môi trường chạy là Laragon trên Windows, dùng Apache và MySQL. Dùng phpMyAdmin để quản trị cơ sở dữ liệu. Không sử dụng React, Vue, Laravel, Node.js hoặc Supabase làm nền tảng chính.
- Tổ chức Model, View và Controller trong các thư mục riêng. Giữ `public/` là web root. Tái sử dụng bố cục và thành phần giao diện dùng chung. Dùng tiếng Việt cho giao diện, với màu chủ đạo xanh navy, xanh dương và trắng.
- Dùng prepared statements và tham số ràng buộc cho SQL. Mã hóa dữ liệu theo ngữ cảnh khi hiển thị, kiểm tra CSRF khi thay đổi trạng thái và giữ bí mật kết nối ngoài mã nguồn được theo dõi.
- Khi phát triển xác thực, dùng `password_hash()`, `password_verify()` và PHP Session. Kiểm tra quyền truy cập phía máy chủ theo ma trận quyền được duyệt.
- Giai đoạn 0 chỉ thiết lập nền dự án, Dashboard mẫu, giao diện đăng nhập và tài liệu cài đặt. Phạm vi và nghiệp vụ được ghi trong `docs/`.
