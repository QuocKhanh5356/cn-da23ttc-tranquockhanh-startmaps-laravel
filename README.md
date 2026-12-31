# StartMaps — Ứng dụng Web Quản lý và Chia sẻ Tiện ích Cộng đồng

> **Đồ án Chuyên ngành — Khoa Công nghệ Thông tin, Trường Kỹ thuật và Công nghệ, Đại học Trà Vinh**

- **Đề tài:** Xây dựng ứng dụng web quản lý và chia sẻ tiện ích cộng đồng
- **Sản phẩm triển khai công khai (HTTPS):** https://startmaps.free.je
- **Giảng viên hướng dẫn:** ThS. Lê Minh Tự
- **Sinh viên thực hiện:** Trần Quốc Khánh
- **MSSV:** `110123116` · **Lớp:** `DA23TTC`

---

## 1. Giới thiệu hệ thống

**StartMaps** là ứng dụng web bản đồ tương tác hỗ trợ tra cứu, chia sẻ và quản lý các địa điểm tiện ích thiết yếu tại khu vực **Trà Vinh** trên cả máy tính và điện thoại di động.

- **Quy mô dữ liệu thực tế:** 9 nhóm dịch vụ thiết yếu (*Bệnh viện, Hiệu thuốc, ATM, Khách sạn, Trạm xăng, Trạm sạc, Cho thuê ô tô, Rửa xe ô tô, Bãi đỗ xe*), **122 địa điểm** công khai và **123 hình ảnh** thực tế.
- **Mục tiêu:** Cung cấp kênh tra cứu trực quan trên bản đồ mở miễn phí (không phụ thuộc Google Maps API), định vị GPS thời gian thực, chỉ đường xe máy và cho phép cộng đồng đóng góp địa điểm mới thông qua quy trình kiểm duyệt quản trị chặt chẽ.

---

## 2. Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| **Backend & Framework** | Laravel 13 (PHP 8.4), kiến trúc MVC, Middleware, FormRequest |
| **Cơ sở dữ liệu** | MySQL 8.4 (`startmaps` — 7 bảng nghiệp vụ chuẩn hóa) |
| **Bản đồ & Định tuyến** | Leaflet 1.9.4, OpenStreetMap HOT (dự phòng OSM Standard / Esri), Nominatim, Valhalla (`motor_scooter`), Geolocation API (`watchPosition`) |
| **Giao diện (Frontend)** | Blade Template, Bootstrap 5.3, CSS thích ứng (Responsive), JavaScript, Vite |
| **Xử lý ảnh & Email** | HTML5 Canvas + PHP GD (chuẩn hóa ảnh đại diện PNG `512×512 px`), gửi mã OTP 6 số qua Email |
| **Kiểm thử & Triển khai** | PHPUnit 12 (SQLite in-memory), Docker Compose, InfinityFree (HTTPS) |

---

## 3. Chức năng theo 3 vai trò phân quyền

1. **Khách (Chưa đăng nhập):**
   - Xem bản đồ OpenStreetMap, tìm kiếm địa điểm & địa chỉ bản đồ (Nominatim).
   - Định vị GPS thời gian thực (`watchPosition`), chỉ đường xe máy (Valhalla).
   - Đăng ký, đăng nhập (giữ nguyên trang khi báo lỗi) và quên mật khẩu bằng mã OTP 6 số qua Email.
2. **Người dùng (Đã đăng nhập):**
   - Kế thừa toàn bộ quyền của Khách.
   - Lọc 9 nhóm dịch vụ theo bán kính (`1–5 km`) và mức đánh giá sao.
   - Xem hồ sơ chi tiết địa điểm (Tổng quan, Ảnh, Đánh giá) & chia sẻ liên kết.
   - Lưu / bỏ lưu yêu thích, gửi & cập nhật đánh giá sao (1 lượt/tài khoản/địa điểm).
   - Gửi đề xuất đóng góp địa điểm mới (tối đa 3 ảnh, kéo ghim chọn tọa độ) & theo dõi trạng thái duyệt.
   - Quản lý thông tin tài khoản & cắt chỉnh ảnh đại diện khung tròn `512×512 px`.
3. **Quản trị viên (Admin):**
   - Quản lý tài khoản người dùng (khóa tài khoản & thu hồi phiên đăng nhập tức thì qua `phien_ban_xac_thuc`).
   - Quản lý 9 danh mục dịch vụ & 122 địa điểm.
   - Kiểm duyệt đóng góp cộng đồng (Duyệt / Từ chối kèm lý do, lưu vết tại `nhat_ky_duyet`).
   - Quản lý Thùng rác xóa mềm & khôi phục trong vòng 30 ngày.

---

## 4. Kết quả kiểm thử tự động (PHPUnit 12)

Hệ thống được kiểm thử tự động trên môi trường cô lập **SQLite in-memory** với **5 nhóm kiểm thử** — đạt **254/254 ca kiểm thử (1.798 phép kiểm tra)**:

| Nhóm kiểm thử | Cấu hình | Số ca | Phép kiểm | Kết quả |
|---|---|---:|---:|---|
| Tra cứu & đánh giá | `phpunit.places.xml` | 33 | 218 | Đạt |
| Đóng góp cộng đồng | `phpunit.proposals.xml` | 56 | 473 | Đạt |
| Quản trị hệ thống | `phpunit.admin.xml` | 69 | 539 | Đạt |
| Xác thực & phân quyền | `phpunit.auth.xml` | 50 | 287 | Đạt |
| Quản lý tài khoản | `phpunit.accounts.xml` | 46 | 281 | Đạt |
| **Tổng cộng** | **5 nhóm** | **254** | **1.798** | **100% Đạt** |

---

## 5. Cấu trúc thư mục chính

```text
├── compose.yaml               # Cấu hình chạy Docker (Web PHP 8.4, MySQL 8.4, phpMyAdmin)
├── docker/                    # Dockerfile và cấu hình Nginx/PHP
├── startmaps_infinityfree.sql # Tệp SQL khởi tạo cấu trúc & dữ liệu mẫu
└── src/                       # Mã nguồn ứng dụng Laravel 13
    ├── app/                   # Controllers, Models, Services, Requests, Middleware
    ├── database/              # Migrations, Seeders
    ├── resources/             # Views (Blade), CSS, JavaScript
    ├── routes/                # Tuyến web & API trung gian (/api/map/*)
    └── tests/                 # 5 bộ kiểm thử tự động PHPUnit
```

---

## 6. Hướng dẫn cài đặt và chạy cục bộ (Docker)

```bash
# 1. Tải mã nguồn
git clone https://github.com/QuocKhanh5356/cn-da23ttc-tranquockhanh-startmaps-laravel.git
cd cn-da23ttc-tranquockhanh-startmaps-laravel

# 2. Tạo tệp cấu hình môi trường
cp src/.env.example src/.env

# 3. Khởi chạy hệ thống bằng Docker Compose
docker compose up -d --build

# 4. Cài đặt phụ thuộc, sinh khóa ứng dụng và khởi tạo CSDL
docker compose exec web composer install
docker compose exec web php artisan key:generate
docker compose exec web php artisan migrate --seed
```
