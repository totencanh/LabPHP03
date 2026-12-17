# FoundIt — Campus Lost & Found (PHPLab03)

Ứng dụng web PHP thuần (không framework, không ORM) giúp sinh viên đăng tin nhặt được đồ trong khuôn viên trường để chủ nhân tìm lại. Xây dựng với **PDO**, **Prepared Statements**, **Authentication (`password_hash` / `password_verify`, `session_regenerate_id`)**, **Authorization 2 lớp (RBAC + Ownership)** và **Upload ảnh an toàn 5 cửa (`finfo` + `random_bytes`)**.

## Cấu trúc thư mục

```text
foundit/
├── config.example.php       # Mẫu cấu hình DB (copy thành config.php)
├── .gitignore               # Bỏ qua config.php và file ảnh người dùng upload
├── database/
│   └── schema.sql           # Tạo DB foundit, bảng users & items + dữ liệu mẫu
├── lib/
│   ├── bootstrap.php        # Session cookie bảo mật, timezone, nạp thư viện
│   ├── db.php               # Khởi tạo PDO (ERRMODE_EXCEPTION, FETCH_ASSOC, EMULATE_PREPARES=false)
│   ├── functions.php        # Whitelist CATEGORIES/STATUSES, e(), CSRF, flash, validate_item()
│   ├── auth.php             # login_user, logout_user, current_user, require_login/role, can_manage_item, require_item_manager
│   └── upload.php           # Kiểm tra và lưu ảnh 5 cửa + xoá ảnh cũ an toàn
├── partials/
│   ├── header.php           # Thanh điều hướng theo vai trò + flash messages
│   ├── footer.php           # Chân trang
│   └── item_form.php        # Form dùng chung cho item_create.php và item_edit.php
├── assets/
│   └── style.css            # Giao diện FoundIt
├── uploads/
│   ├── .htaccess            # Chặn chạy PHP và chặn liệt kê thư mục
│   ├── items/               # Ảnh món đồ (seed-*.jpg đi kèm dữ liệu mẫu)
│   └── avatars/             # Ảnh đại diện người dùng
├── sample-images/           # Ảnh mẫu kiểm thử (bao gồm fake-image.jpg, shell.jpg, big-photo.jpg)
├── index.php                # Danh sách, tìm kiếm LIKE, lọc whitelist, phân trang 8 tin/trang
├── item.php                 # Chi tiết tin, ẩn email với khách, hiện nút quản lý theo ownership
├── item_create.php          # Đăng tin mới (ảnh bắt buộc, user_id từ session)
├── item_edit.php            # Sửa tin + thay ảnh tuỳ chọn (chủ tin hoặc admin)
├── item_status.php          # Đổi trạng thái open <-> returned (POST + CSRF)
├── item_delete.php          # Xoá tin + xoá file ảnh (POST + CSRF)
├── my_items.php             # Danh sách tin của chính mình + thống kê
├── register.php             # Đăng ký tài khoản (role luôn là user)
├── login.php                # Đăng nhập (thông báo lỗi chung, regenerate session ID)
├── logout.php               # Đăng xuất POST + CSRF, xoá session & cookie
├── profile.php              # Sửa họ tên và avatar của chính mình
├── admin_users.php          # Quản lý user, đếm số tin, nâng/hạ vai trò (chỉ admin)
└── db_test.php              # Kiểm tra kết nối PDO (xoá khi deploy production)
```

## Hướng dẫn cài đặt và chạy trên localhost

### Cách 1: Chạy bằng XAMPP (Khuyên dùng)

1. Copy thư mục `foundit/` vào `C:\xampp\htdocs\foundit` (Windows) hoặc `/Applications/XAMPP/htdocs/foundit` (macOS).
2. Copy `config.example.php` thành `config.php` và chỉnh thông số `db` nếu MySQL của bạn có mật khẩu hoặc cổng khác `3306`.
3. Mở XAMPP Control Panel → bấm **Start** cho **Apache** và **MySQL**.
4. Mở `http://localhost/phpmyadmin` → tab **SQL** → dán toàn bộ nội dung `database/schema.sql` → bấm **Go**.
5. Truy cập `http://localhost/foundit/db_test.php` để kiểm tra kết nối PDO, sau đó mở `http://localhost/foundit/`.

### Cách 2: Chạy bằng PHP built-in server

```bash
cp config.example.php config.php
mysql -u root < database/schema.sql
php -S 127.0.0.1:8000
```

Truy cập `http://127.0.0.1:8000/`.

## Tài khoản mẫu (từ `database/schema.sql`)

| Vai trò | Username | Mật khẩu | Email |
|---|---|---|---|
| Admin (Phòng CTSV) | `admin` | `Admin@123` | `admin@foundit.local` |
| User | `student` | `Student@123` | `student@foundit.local` |
| User | `lan` | `Lan@12345` | `lan@foundit.local` |

## Các biện pháp bảo mật đã áp dụng

- **Chống SQL Injection**: 100% truy vấn chứa dữ liệu người dùng dùng PDO Prepared Statements (`PDO::ATTR_EMULATE_PREPARES => false`); bộ lọc `category`/`status` kiểm tra qua whitelist cố định; `LIMIT`/`OFFSET` bind bằng `PDO::PARAM_INT`.
- **Chống XSS**: Mọi dữ liệu xuất ra HTML đều đi qua hàm `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- **Authentication an toàn**: Băm mật khẩu bằng `password_hash(..., PASSWORD_DEFAULT)`, kiểm tra bằng `password_verify()`, thông báo lỗi đăng nhập chung, chống Session Fixation bằng `session_regenerate_id(true)`, cookie `HttpOnly` + `SameSite=Lax`, đăng xuất chỉ qua POST + CSRF.
- **Authorization 2 lớp (RBAC + Ownership)**: Đọc lại user từ DB mỗi request (`current_user`), chặn IDOR trên mọi endpoint sửa/đổi trạng thái/xoá bằng `require_item_manager()` (trả 404 nếu không tồn tại, 403 nếu không phải chủ tin hoặc admin), `user_id` khi đăng tin lấy từ session.
- **Chống CSRF & Method safety**: Mọi thao tác làm thay đổi dữ liệu đều dùng `POST` + kiểm tra `csrf_token` bằng `hash_equals()`; gọi GET vào `item_delete.php`, `item_status.php`, `logout.php` trả HTTP `405 Method Not Allowed`.
- **Upload ảnh an toàn 5 cửa**: Kiểm tra lỗi upload + `is_uploaded_file()`, giới hạn 2 MB, xác thực MIME thật bằng `finfo`, đổi tên ngẫu nhiên bằng `bin2hex(random_bytes(16))`, lưu vào `uploads/` có `.htaccess` tắt PHP engine, và tự động xoá file ảnh cũ / rollback khi DB lỗi.
