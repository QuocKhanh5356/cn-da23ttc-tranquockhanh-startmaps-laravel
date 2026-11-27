# Muốn sửa gì thì tìm ở đâu — StartMap

## Công nghệ và nguyên tắc
Laravel 13.35.0, PHP 8.4 trong Docker, Blade, Bootstrap/CSS tùy chỉnh, JavaScript module, Vite, Leaflet và MySQL 8.4.

- Giao diện vẫn ở `src/resources`; không có thư mục app/GUI.
- `app/Http/Controllers`: nhận request, trả view/JSON/redirect, xử lý phiên và response file.
- `app/Http/Requests`: kiểm tra dữ liệu nhập. Các validation ngắn có sẵn trong controller được giữ nguyên.
- `app/BLL`: nghiệp vụ, transaction, kiểm tra phiên bản bản ghi, xử lý tệp và phối hợp Repository.
- `app/DAL`: truy vấn danh sách, lọc/phân trang, khóa và lưu/xóa dữ liệu. Repository cụ thể được Laravel tự inject, không thêm interface hoặc repository tổng quát.
- `app/Models`: tên bảng, quan hệ, casts, scope dùng chung của Eloquent. Không đổi tên bảng, migration hoặc cấu trúc dữ liệu.
- Trang chỉ đọc có thể gọi DAL trực tiếp: không tạo Service chỉ để chuyển tiếp cùng một lời gọi.
- Auth guard/password broker/middleware vẫn dùng cơ chế Laravel. DatabaseAuditService là công cụ kỹ thuật kiểm tra schema/dữ liệu, giữ logic audit nguyên trạng; không biến thành nghiệp vụ CRUD.
- Không cần sửa composer.json: namespace App\ đã ánh xạ app/. Giữ nguyên entry point Vite và thứ tự import CSS.

## Ví dụ tìm tệp
Tất cả đường dẫn dưới đây tính từ src/.

| Muốn sửa | Tệp |
|---|---|
| Ô nhập đăng nhập, bàn phím email | resources/views/auth/login.blade.php |
| Giao diện đăng nhập | resources/css/auth/auth.css và auth-modern.css |
| Tài khoản cá nhân | resources/views/accounts/show.blade.php; resources/js/accounts/account.js; resources/css/accounts/account-settings.css |
| Đăng ký, cắt/lưu ảnh đại diện | app/BLL/AccountService.php → app/DAL/AccountRepository.php |
| Khóa/xóa tài khoản quản trị | app/Http/Controllers/Admin/AccountManagementController.php → app/BLL/AdminAccountService.php → app/DAL/AccountRepository.php |
| Danh sách đã lưu | resources/views/accounts/saved.blade.php; resources/js/accounts/saved.js; app/DAL/AccountRepository.php |
| Dịch vụ và biểu tượng dùng chung | resources/js/categories/category-icons.js; service-menu.js; app/Models/Category.php |
| Quản lý dịch vụ | resources/views/admin/categories/; app/BLL/AdminCategoryService.php; app/DAL/CategoryRepository.php |
| Sửa địa điểm, hotline | resources/views/admin/places/form.blade.php; app/Http/Requests/Admin/PlaceRequest.php; app/BLL/AdminPlaceService.php; app/DAL/PlaceRepository.php |
| Ảnh và chỉnh góc địa điểm/dịch vụ | resources/js/admin/place-editor.js; resources/views/admin/partials/image-crop.blade.php; app/BLL/AdminPlaceImagesService.php |
| Hồ sơ và sao đánh giá | resources/views/places/partials/detail-modal.blade.php; resources/js/places/detail-profile.js; place-reviews.js; resources/js/shared/rating-stars.js |
| Ghi một đánh giá/tài khoản | app/BLL/PlaceReviewService.php → app/DAL/PlaceReviewRepository.php |
| Biểu mẫu đóng góp | resources/views/contributions/create.blade.php; resources/js/contributions/proposal-form.js; app/BLL/ProposalService.php |
| Danh sách đóng góp cá nhân | resources/js/contributions/contribution-list.js; app/DAL/ProposalRepository.php |
| Duyệt đóng góp | resources/views/admin/contributions/; resources/js/admin/contribution-review.js; app/BLL/ProposalReviewService.php; app/DAL/ProposalReviewRepository.php |
| Bộ lọc 15 ngày, mới/cũ, danh sách duyệt | app/DAL/ProposalReviewRepository.php |
| Chọn vị trí dùng chung | resources/js/shared/location-picker.js |
| Bản đồ khám phá | resources/js/map/explore.js; resources/css/map/map-shell.css |
| Nút định vị/xoay | resources/js/map/map-rotation.js; resources/css/map/map-shell.css |
| Chỉ đường trên giao diện | resources/js/map/directions.js; route-navigation.js |
| Gọi Valhalla, cache và chuẩn hóa tuyến | app/BLL/MapNavigationService.php; config/services.php |
| Thanh điều hướng | resources/views/partials/header.blade.php; resources/css/shared/horizontal-header.css |
| URL và tên route | routes/web.php — giữ nguyên các tên proposals.*, account.*, admin.reviews.* để tương thích |

## Ví dụ luồng sửa Hotline
1. Ô nhập: resources/views/admin/places/form.blade.php.
2. Kiểm tra định dạng: app/Http/Requests/Admin/PlaceRequest.php.
3. Controller: app/Http/Controllers/Admin/PlaceController.php.
4. Quy tắc lưu và transaction: app/BLL/AdminPlaceService.php.
5. Khóa và lưu dữ liệu: app/DAL/PlaceRepository.php.
6. Hiển thị Hotline: resources/js/places/detail-profile.js.

## Cách kiểm tra sau khi sửa
Chạy ở thư mục gốc dự án:

```powershell
& 'D:/CongNgheSuDung/npm.cmd' --prefix src run build
docker compose exec -T web php vendor/bin/phpunit -c phpunit.auth.xml
docker compose exec -T web php vendor/bin/phpunit -c phpunit.admin.xml
docker compose exec -T web php vendor/bin/phpunit -c phpunit.proposals.xml
docker compose exec -T web php vendor/bin/phpunit -c phpunit.accounts.xml
docker compose exec -T web php vendor/bin/phpunit -c phpunit.places.xml
docker compose exec -T web php vendor/bin/phpunit -c phpunit.places.xml tests/Feature/MapNavigationTest.php
```
Các cấu hình nhóm trên dùng SQLite :memory:. Không dùng migrate:fresh lên MySQL đang chạy.
Các kịch bản *.browser.cjs giữ nguyên trong tests/; một số assertion giao diện của các kịch bản cũ có thể đã lỗi thời trước đợt này.

## Quay lại bản trước khi sắp xếp
Mốc nguồn: 4fa208349bedb08b1e14767051a85fd6db5fbef0 trên nhánh codex/backup-before-layered-refactor-20261128, đã có trên remote backup.
Nhánh triển khai: codex/organize-laravel-layers.
Có thể mở bản cũ trong worktree khác bằng `git worktree add ../StartMap-before-refactor 4fa2083` để so sánh. Không dùng reset --hard khi còn sửa chưa lưu.
Git không chứa .env, DB người dùng hoặc storage ảnh tải lên. Các phần này vẫn ở máy hiện tại; bản GitHub không thay thế sao lưu dữ liệu.

## Thư mục không sửa trực tiếp
vendor/, node_modules/, public/build/, storage/framework/: thư viện hoặc tệp sinh tự động.
public/build được tạo lại bằng Vite. Không di chuyển ảnh đã tải lên hoặc thay đổi cấu hình storage trong đợt này.
