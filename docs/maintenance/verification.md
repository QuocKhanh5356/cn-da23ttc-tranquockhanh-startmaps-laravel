# Kết quả kiểm tra tổ chức lại

Ngày: 28/11/2026. Mốc gốc: 4fa2083. Nhánh triển khai: codex/organize-laravel-layers.

| Nhóm | Kết quả cuối |
|---|---|
| Auth (đăng nhập/đăng ký/avatar/đã lưu) | 49 tests, 278 assertions, đạt |
| Admin | 69 tests, 539 assertions, đạt |
| Proposals | 56 tests, 473 assertions, đạt |
| PublicPlaces (bao gồm đánh giá) | 33 tests, 218 assertions, đạt |
| MapNavigation | 16 tests, 51 assertions, đạt |
| Accounts | 45/46 tests đạt, 277 assertions; 1 kỳ vọng chuyển hướng cũ không đạt |

Tổng 268/269 tests đạt. Không sửa hoặc bỏ qua test thất bại để làm xanh bộ kiểm thử.

Lỗi Accounts: SessionRevocationTest::test_login_after_unlock_stamps_new_version_and_allows_account chờ /account; ứng dụng chuyển về /. AuthenticatedSessionController không đổi so với mốc gốc; test chỉ đổi namespace import App\Services thành App\BLL. Hành vi chuyển hướng được giữ nguyên theo phạm vi sắp xếp. Lỗi này đã được ghi nhận trong lần kiểm tra trước đợt này.

- 56 route trước/sau giống hệt cả method, URI, tên route, action và middleware (JSON trong report-assets/routes-before-refactor.json và routes-after-refactor.json).
- Vite build đạt; entry points và thứ tự import CSS không đổi. CSS hash giữ nguyên app-Drkk5Fxh.
- Tất cả literal Blade view references và local JavaScript imports tìm được tệp đích.
- Blade view:cache thành công, đã view:clear sau kiểm tra.
- Pint đã chạy cho các tệp PHP chuyển/tách lớp.
- Không thay đổi src/database, app/Models, routes, composer.json hay vite.config.js.
- Browser smoke trên localhost: trang chủ, login, register, forgot-password; 8 trang đăng nhập (/account, /saved, /my-proposals, /proposals/create, /admin/accounts, /admin/categories, /admin/reviews, /admin/places?view=trash), 1440px và 390px; đặt ghim và mở form sửa dịch vụ; không có pageerror JavaScript. Không gửi dữ liệu mới trong browser smoke. Đăng nhập thử tạo phiên cục bộ như thao tác bình thường.
- Kết quả trình duyệt là mô phỏng kích thước; chưa đại diện mọi điện thoại thật hoặc bảo đảm chất lượng mạng nhà cung cấp bản đồ.
- PHPUnit sử dụng SQLite :memory: theo cấu hình nhóm, không chạy migrate trên MySQL thật.
