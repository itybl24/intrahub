/intrahub
├── /assets
│   ├── /css
│   │   └── tailwind.min.css  (Tải file này về để dùng local)
│   ├── /icon                 (Chứa các file .svg hoặc .png: user.svg, lock.svg...)
│   └── /js
├── /config
│   └── database.php          (Cấu hình DB và Tự động tạo bảng)
├── /includes
│   ├── auth.php              (Xử lý đăng nhập, session, policies)
│   ├── functions.php         (Các hàm chung: Logs, CSRF, Input Clean)
│   └── header.php / footer.php
├── /admin
│   ├── index.php             (Dashboard Admin)
│   ├── users.php             (Quản lý User & Phân quyền)
│   ├── links.php             (Quản lý Link & Nhóm)
│   └── settings.php          (Chính sách mật khẩu)
├── /user
│   └── index.php             (Trang hiển thị Link cho nhân viên)
├── index.php                 (Trang Login)
└── logout.php