# LTR_WEB

Website công ty – doanh nghiệp (Bài tập lớn Lập trình Web, HK1 2026-2027).
Ứng dụng viết bằng **PHP thuần theo mô hình MVC** (Front Controller), không dùng framework PHP, giao diện khách hàng dùng **Bootstrap 5**, khu Quản trị & Chăm sóc khách hàng dùng phong cách **TailAdmin**.

## Giao diện & Thư viện dùng chung

- **Frontend**: Bootstrap 5 + Bootstrap Icons đóng gói cục bộ tại `Public/vendor/bootstrap/` và `Public/vendor/bootstrap-icons/`. Layout chung nằm tại `Views/Layouts/Frontend/`, stylesheet tuỳ biến tại `Public/css/frontend.css` và `Public/css/content.css`, tương tác AJAX giỏ hàng và modal đăng nhập dùng Vanilla JS (`Public/js/cart.js`, `Public/js/frontend.js`, `Public/js/validate.js`, `Public/js/faq.js`).
- **Backend (Quản trị & CSKH)**: TailAdmin Free 2.5.1 (HTML/Tailwind CSS, không dùng Laravel) đóng gói tại `Public/vendor/tailadmin/style.css` (giấy phép MIT tại `Public/vendor/tailadmin/LICENSE`), kết hợp khung CSS thống nhất `Public/css/admin.css`, menu dùng chung `Views/Backends/_menu.php` và JS thuần `Public/js/admin.js`.
  - Layout TailAdmin: `Views/Layouts/Backend/header.php` (Admin), `Views/Layouts/Backend/staff_header.php` (CSKH), `Views/Layouts/Backend/footer.php`.
  - Layout Bootstrap 5 tương thích TailAdmin (phân hệ Bán hàng): `Views/Backends/layouts/header.php`, `Views/Backends/layouts/footer.php`.
- **Trình soạn thảo giàu định dạng**: Quill 2.0.3 (BSD 3-Clause License) tải qua jsDelivr CDN tại trang chỉnh sửa Giới thiệu (`Views/Backends/about/form.php`), nội dung lưu và hiển thị đều lọc XSS bằng `DOMDocument` whitelist (`BaseController::sanitizeRichText()`).

Nguồn TailAdmin Free: [repository](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template), [tài liệu](https://tailadmin.com/docs), [demo miễn phí](https://free-demo.tailadmin.com/).

## Yêu cầu môi trường

- PHP ≥ 7.4 (đã kiểm thử trên PHP 8.2.12) với các extension `pdo_mysql`, `fileinfo`, `mbstring`, `dom`
- MySQL / MariaDB (đã kiểm thử trên MariaDB 10.4.32)
- Apache (XAMPP) hoặc `php -S` khi phát triển

## Cài đặt

1. Chép thư mục dự án vào `htdocs` (hoặc cấu hình VirtualHost trỏ về thư mục gốc dự án).
2. Tạo CSDL và import cấu trúc + dữ liệu mẫu (15 bảng InnoDB `utf8mb4` đã hợp nhất):

   ```bash
   mysql -u root < Database/web_cong_ty.sql
   ```

3. Cấu hình kết nối trong `Config/database.php` qua biến môi trường `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` (mặc định: `localhost`, `web_cong_ty`, `root`, mật khẩu rỗng).
4. Truy cập:
   - Trang chủ: `index.php`
   - Khu Quản trị viên (`role = 0`): `index.php?controller=admin&action=dashboard`
   - Kênh Nhân viên CSKH (`role = 2`): `index.php?controller=staff&action=dashboard`

## Tài khoản mẫu & Phân quyền 3 vai trò

| Email | Mật khẩu | Vai trò | Phạm vi quyền hạn |
| --- | --- | --- | --- |
| `admin@ltr.vn` | `Admin@123` | Quản trị viên (`role = 0`) | Quản trị Sản phẩm, Danh mục, Đơn hàng, Bảng giá, Giới thiệu, Bài viết, Cấu hình, Tài khoản; **kiểm duyệt & xóa**: Quản lý/Xóa FAQ, Ẩn/Xóa Phản hồi sản phẩm, Gỡ/Xóa Bình luận bài viết, Quản lý/Xóa Liên hệ. Không mua hàng và không vào kênh CSKH. |
| `member1@ltr.vn` | `Member@123` | Thành viên (`role = 1`) | Mua hàng (Giỏ hàng AJAX, Thanh toán, Đơn hàng của tôi), Đánh giá sản phẩm, Bình luận bài viết, Đặt câu hỏi FAQ, Gửi liên hệ, Quản lý hồ sơ. Không vào Admin/CSKH. |
| `member2@ltr.vn` | `Member@123` | Thành viên (`role = 1`) | Tương tự `member1@ltr.vn`. |
| `staff@ltr.vn` | `Staff@123` | Nhân viên CSKH (`role = 2`) | **Chỉ trả lời và chỉnh sửa câu trả lời của chính mình** tại 3 mục: Giải quyết liên hệ, Trả lời Hỏi/Đáp (FAQ) và Phản hồi sản phẩm. Không ẩn/xóa dữ liệu, không thêm FAQ mới, không quản lý bình luận bài viết, không mua hàng và không vào Admin. |

Tài khoản đăng ký mới luôn có `role = 1` (Thành viên). Quản trị viên có thể đổi vai trò hoặc khóa/mở tài khoản trực tiếp tại `index.php?controller=admin&action=users` (hoặc cập nhật cột `role` trong bảng `users`).

## Danh sách Màn hình & Tuyến đường (Routes)

### 1. Công khai & Thành viên (Frontend)

| Chức năng | URL | Quyền |
| --- | --- | --- |
| Trang chủ | `index.php` | Công khai |
| Giới thiệu doanh nghiệp | `index.php?controller=about&action=index` | Công khai |
| Hỏi / Đáp (FAQ) & gửi câu hỏi mới | `index.php?controller=faq&action=index` | Xem công khai · Gửi câu hỏi: Thành viên |
| Bảng giá dịch vụ | `index.php?controller=pricing&action=index` | Công khai |
| Liên hệ | `index.php?controller=contact&action=index` | Khách vãng lai & Thành viên |
| Danh sách sản phẩm (tìm kiếm, lọc, sắp xếp, phân trang) | `index.php?controller=product&action=index` | Công khai |
| Chi tiết sản phẩm (gallery, thông số, đánh giá sao) | `index.php?controller=product&action=show&slug=...` | Xem công khai · Đánh giá: Thành viên |
| Danh sách & Chi tiết tin tức (kèm bình luận) | `index.php?controller=post&action=index` · `action=show&slug=...` | Xem công khai · Bình luận: Thành viên |
| Đăng ký / Đăng nhập / Hồ sơ cá nhân | `index.php?controller=auth&action=register` · `login` · `profile` | Public / Đã đăng nhập |
| Giỏ hàng (AJAX thêm/sửa/xoá) | `index.php?controller=cart&action=index` | Thành viên (`role = 1`) |
| Thanh toán & Xác nhận đơn hàng | `index.php?controller=checkout&action=index` · `action=success&id=...` | Thành viên (`role = 1`) |
| Đơn hàng của tôi & Chi tiết đơn | `index.php?controller=order&action=index` · `action=show&id=...` | Thành viên (`role = 1`) |

### 2. Khu vực Quản trị viên (`role = 0`)

| Chức năng | URL | Controller |
| --- | --- | --- |
| Tổng quan Quản trị | `index.php?controller=admin&action=dashboard` | `AdminController` |
| Quản lý sản phẩm (thêm, sửa, xóa, gallery ảnh) | `index.php?controller=admin&action=products` | `AdminProductController` |
| Quản lý danh mục sản phẩm | `index.php?controller=admin&action=categories` | `AdminCategoryController` |
| Quản lý đơn hàng (lọc trạng thái, ngày, đổi trạng thái) | `index.php?controller=admin&action=orders` | `AdminOrderController` |
| Quản lý bảng giá dịch vụ | `index.php?controller=admin&action=pricing` | `AdminController` |
| Quản lý trang Giới thiệu (Quill WYSIWYG) | `index.php?controller=adminAbout&action=index` | `AboutController` |
| Quản lý bài viết / tin tức | `index.php?controller=admin&action=posts` | `PostController` |
| Quản lý Hỏi / Đáp FAQ (thêm, sửa, ẩn/hiện, xóa) | `index.php?controller=adminFaq&action=index` *(hoặc `admin&action=faqs`)* | `FaqController` |
| Quản lý phản hồi sản phẩm (ẩn/hiện chủ động, xóa) | `index.php?controller=admin&action=reviews` | `AdminReviewController` |
| Quản lý bình luận bài viết (gỡ/ẩn, khôi phục, xóa) | `index.php?controller=admin&action=comments` | `CommentController` |
| Quản lý liên hệ khách hàng (xem, đổi trạng thái, xóa) | `index.php?controller=admin&action=contacts` | `AdminContactController` |
| Quản lý tài khoản & Phân quyền | `index.php?controller=admin&action=users` | `AdminController` |
| Cấu hình website (thông tin chung, logo, favicon) | `index.php?controller=admin&action=settings` | `AdminController` |

### 3. Kênh Nhân viên Chăm sóc Khách hàng (`role = 2`)

| Chức năng | URL | Quyền thao tác |
| --- | --- | --- |
| Tổng quan CSKH | `index.php?controller=staff&action=dashboard` | Xem thống kê liên hệ, FAQ, phản hồi SP chờ xử lý |
| Giải quyết liên hệ khách hàng | `index.php?controller=staff&action=contacts` | Trả lời & sửa phản hồi của chính mình |
| Trả lời Hỏi / Đáp (FAQ) | `index.php?controller=staff&action=faqs` | Trả lời câu hỏi mới & sửa câu trả lời của chính mình |
| Phản hồi sản phẩm | `index.php?controller=staff&action=reviews` | Trả lời đánh giá & sửa phản hồi của chính mình |

Chi tiết thiết kế, bảo mật, kiểm thử phân hệ Bán hàng: xem [`docs/TASK3.md`](docs/TASK3.md).

## Quy ước kỹ thuật & Bảo mật

- **CSDL**: 100% PDO Prepared Statements (`Config/database.php` tắt `ATTR_EMULATE_PREPARES`), đặt hàng dùng InnoDB Transaction + `SELECT ... FOR UPDATE` chống bán âm kho.
- **Chống XSS**: Thoát đầu ra bằng `e()` (`Core/helpers.php`); nội dung WYSIWYG trang Giới thiệu lọc qua `BaseController::sanitizeRichText()` (`DOMDocument` whitelist).
- **Chống CSRF**: Mọi form `POST` và thao tác xóa đều kèm `csrf_field()` và kiểm tra tập trung bằng `csrf_verify()`.
- **Tải & xóa ảnh tập trung**: Dùng `upload_image()` và `delete_upload_image()` trong `Core/helpers.php` (kiểm tra `finfo` + `getimagesize`, giới hạn 2 MB, JPG/PNG/WebP và tùy chọn ICO cho favicon, tên tệp hex ngẫu nhiên 16 byte).
- **Phân quyền & Phiên**: Dùng PHP session mặc định trên máy chủ (`httponly`, `samesite=Lax`, `secure` theo HTTPS, `session_regenerate_id(true)`, không tạo bảng `sessions`). Mọi route và action đều kiểm tra vai trò trực tiếp từ CSDL thông qua `Core/Permission.php` (`requireAdmin()`, `requireStaff()`, `requireMember()`, `requireLogin()`, `requireCustomer()`).

## Material
- **Link LaTeX Report:** [Assigment_Report](https://prism.openai.com/?u=bf57d44a-8b72-490d-ba55-219b7216ca92&pg=1&m=main.tex&d=7)
