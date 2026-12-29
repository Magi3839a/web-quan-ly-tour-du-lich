# Hệ thống Thông tin Quản lý & Đặt Tour Du lịch Trực tuyến

Đồ án **Niên luận Cơ sở ngành Hệ thống thông tin** – Trường Công nghệ Thông tin và Truyền thông, **Đại học Cần Thơ (CTU)**.

- **Tác giả:** Dương Thế Sang (`B2303778`)
- **Công nghệ:** PHP 8.x (Strict Types, PDO), MySQL / MariaDB, PowerDesigner (CDM/LDM), Bootstrap 5, HTML5/CSS3

---

## 1. Kiến trúc Hệ thống & Nghiệp vụ

Hệ thống số hóa quy trình kinh doanh và điều hành tour du lịch trọn gói với 3 phân hệ phân quyền tách biệt (**RBAC**):

```mermaid
flowchart LR
    KH["Khách hàng"] -->|"Tìm kiếm, Gợi ý, Đặt tour, Thanh toán"| WEB["Cổng Khách hàng"]
    ADMIN["Quản trị / Điều hành"] -->|"Quản lý Tour, Lịch trình, Phân công, Hóa đơn, Audit Log"| ADM["Cổng Quản trị (/admin)"]
    STAFF["Hướng dẫn viên / Tài xế"] -->|"Tra cứu lịch phân công & đoàn khách"| STF["Cổng Nhân sự (/staff)"]
    WEB --> REPO["Data Access Layer (app/Repositories)"]
    ADM --> REPO
    STF --> REPO
    REPO --> DB[("MySQL / MariaDB\n22 bảng chuẩn 3NF")]
```

### Tính năng nổi bật
- **Phân tích & Thiết kế CSDL bài bản:** Thiết kế từ mô hình quan niệm dữ liệu (**CDM**) sang mô hình vật lý (**LDM/PDM**) trên Sybase PowerDesigner gồm **22 bảng chuẩn 3NF** (hỗ trợ kế thừa chuyên biệt hóa `NHAN_VIEN` -> `HUONG_DAN_VIEN`, `TAI_XE`; quản lý chi tiết `NGAY`, `DIA_DIEM`, `THAM_QUAN`, `KHACH_SAN`, `LOAI_PHONG`, `NHA_HANG`, `THUC_DON`, `MON_AN`).
- **Kiến trúc Repository phân lớp:** Tách biệt hoàn toàn truy vấn SQL vào `app/Repositories/` (`TourRepository`, `BookingRepository`, `AccountRepository`, `StaffRepository`, `CatalogRepository`).
- **Gợi ý hành trình (`recommender.php`):** Đề xuất tour phù hợp dựa trên lịch sử đặt tour và xu hướng điểm đến của khách hàng.
- **Đảm bảo toàn vẹn giao dịch (ACID Transactions):** Đồng bộ trạng thái `DON_DAT_TOUR` và `HOA_DON` trong `PDO::beginTransaction()`, kiểm soát chỗ trống tránh đặt quá số lượng tối đa.
- **An toàn & Bảo mật:** Sử dụng 100% PDO Prepared Statements chống SQL Injection, băm mật khẩu `password_hash()` / `password_verify()`, tái tạo phiên `session_regenerate_id(true)`, kiểm tra CSRF Token cho mọi biểu mẫu `POST`, chống XSS qua hàm `e()` (`htmlspecialchars`) và ghi nhận nhật ký thao tác (`admin/logs.php`).

---

## 2. Cấu trúc Thư mục

```text
├── admin/                  # Phân hệ Quản trị & Điều hành (Tour, Lịch trình, Phân công, Khách sạn, Nhà hàng, Audit Logs)
├── app/Repositories/       # Tầng truy xuất dữ liệu PDO Prepared Statements
├── assets/                 # Giao diện CSS, JS và hình ảnh minh họa
├── config/db.php           # Cấu hình kết nối PDO (hỗ trợ biến môi trường)
├── database/               # Kịch bản khởi tạo CSDL & dữ liệu mẫu (ql_tourdulich.sql)
├── includes/               # Xác thực, phân quyền RBAC, CSRF, gợi ý tour & UI helpers
├── models/                 # Mô hình PowerDesigner (Tourdulich.cdm, Tourdulich.cdb)
├── staff/                  # Phân hệ dành cho Hướng dẫn viên & Tài xế
└── *.php                   # Các trang phân hệ Khách hàng (Trang chủ, Chi tiết tour, Đặt tour, Thanh toán, Hóa đơn)
```

---

## 3. Hướng dẫn Cài đặt

1. Khởi tạo CSDL MySQL / MariaDB từ tệp `database/ql_tourdulich.sql`:
   ```bash
   mysql -u root -p < database/ql_tourdulich.sql
   ```
2. Thiết lập biến môi trường kết nối CSDL (hoặc cập nhật mặc định trong `config/db.php`):
   - `DB_HOST=127.0.0.1`
   - `DB_NAME=ql_tourdulich`
   - `DB_USER=root`
   - `DB_PASS=`
3. Chạy máy chủ PHP tích hợp hoặc XAMPP/Laragon:
   ```bash
   php -S localhost:8000
   ```
