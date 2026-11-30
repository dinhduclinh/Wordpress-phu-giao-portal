# BE Discovery Phú Giáo — Project Context & Architecture

> File này lưu toàn bộ ngữ cảnh kỹ thuật giữa Backend WordPress Plugin và Frontend Next.js để các phiên làm việc sau có thể đọc trực tiếp và code tiếp ngay mà không cần scan lại repo.

## 1. Đường dẫn & Môi trường
- **Thư mục tổng (chứa tài liệu & source):** `c:\Users\Admin\Desktop\WordPress\wp-content\plugins\BE-discovery-phu-giao`
- **Thư mục Plugin Nhóm 1 (nén `.zip` upload lên WP):** `c:\Users\Admin\Desktop\WordPress\wp-content\plugins\BE-discovery-phu-giao\quan-tri-giao-dien-va-trang-chu`
- **Frontend Next.js (FE):** `C:\Swantech\phu-giao-discorvery`
- **WordPress Local Domain:** `http://wplocal.local` (`NEXT_PUBLIC_WORDPRESS_API_URL=http://wplocal.local/wp-json` trong `.env.local`)
- **WordPress Core Version:** `7.3-alpha` (PHP >= 7.4, WP >= 6.0)
- **REST API Namespace:** `phu-giao/v1` (Base URL: `/wp-json/phu-giao/v1`)

## 2. Hợp đồng giao tiếp với Frontend (`C:\Swantech\phu-giao-discorvery`)
- FE dùng `CoreApiClient` tại `src/api/client.ts` kết hợp `@tanstack/react-query`:
  - Service API đặt trong `src/api/services/*.ts`.
  - React Query hooks đặt trong `src/hooks/use-*.ts` (dùng `placeholderData` để luôn fetch mới khi mount).
  - `unwrapStrategy = "auto"`: tự động unwrap `{ data: T }`.
  - CORS đã được bật trong plugin cho toàn bộ route thuộc `/phu-giao/v1`.

## 3. Cấu trúc thư mục hiện tại
```text
BE-discovery-phu-giao/
├── PROJECT_CONTEXT.md                              # Tài liệu ngữ cảnh này
└── quan-tri-giao-dien-va-trang-chu/                # Plugin Nhóm 1 (nén .zip để upload WP)
    ├── quan-tri-giao-dien-va-trang-chu.php         # Bootstrap, constants, activation hook, CORS, init
    ├── includes/
    │   ├── class-pgd-db.php                        # dbDelta tạo bảng & migration
    │   ├── class-pgd-banner-repository.php         # UC 1: CRUD banner, lọc lịch, sort, seed
    │   ├── class-pgd-banner-rest.php               # UC 1: REST /phu-giao/v1/banners
    │   ├── class-pgd-slogan-repository.php         # UC 2: Cấu hình tên xã, slogan, lời giới thiệu
    │   ├── class-pgd-slogan-rest.php               # UC 2: REST /phu-giao/v1/slogan
    │   └── class-pgd-admin.php                     # Menu "Quản trị giao diện và trang chủ" & submenus
    └── assets/
        ├── css/admin-banner.css
        └── js/
            ├── admin-banner.js                     # UC 1 Admin UI
            └── admin-slogan.js                     # UC 2 Admin UI
```

### Quy ước chung cho các UC tiếp theo trong Nhóm 1
- Thêm submenu mới dưới menu cha `pgd-banners` (`Quản trị giao diện và trang chủ`) trong `class-pgd-admin.php`.
- Prefix code PHP/DB/Option: `PGD_` (class), `pgd_` (function/option/table), `pgd-` (admin slug/CSS/JS).
- Mọi file PHP đều có `defined( 'ABSPATH' ) || exit;`.
- Các endpoint ghi (`POST`, `PUT`, `PATCH`, `DELETE`) bắt buộc `current_user_can( 'manage_options' )`.

---

## 4. Tiến độ Nhóm 1: Quản trị giao diện và trang chủ

| STT | Chức năng (UC) | Trạng thái | Lưu trữ & REST API | Mapping FE (`C:\Swantech\phu-giao-discorvery`) |
| --- | --- | --- | --- | --- |
| 1 | **Quản lý banner** | **DONE** | `wp_pgd_banners` / `GET,POST,PUT,DELETE /banners` | `HeroTimelineSlider`, `MarketBannerCarousel`, `useHeroBanners`, `useMarketBanners` |
| 2 | **Quản lý slogan** | **DONE** | `pgd_slogan_settings` / `GET,POST /slogan` | `BrandMain`, `Footer`, `HomePageLayout`, `useSlogan` |
| 3 | **Thông tin tổng quan** | **DONE** | `pgd_overview_settings` / `GET,POST /overview` | `HeroTimelineSlider` (slide `overview`), `useOverviewStats` |
| 4 | **Khối nội dung trang chủ** | **DONE** | `pgd_home_sections` / `GET,POST /home-sections` | `src/pages/index.tsx`, `useHomeSections` |
| 5 | **Quản lý menu** | REMOVED | — | Dùng `primaryNavigationRoutes` tĩnh trên FE |
| 6 | **Quản lý liên kết** | **DONE** | `wp_pgd_links` / `GET,POST,PUT,DELETE /links` | `DigitalPortalsSection`, `Footer` (social), `useLinks` |
| 7 | **Quản lý thư viện** | REMOVED | — | — |

- **Tiêu chuẩn giao diện Admin:** Sử dụng hoàn toàn **Native WP UI** (`wp-heading-inline`, `page-title-action`, `subsubsub`, `wp-list-table widefat fixed striped table-view-list`, `row-actions`, `form-table`).

---

## 5. Chi tiết UC 1: Quản lý Banner (Đã hoàn thành)

---

## 6. Nhóm 2: Quản trị địa phương và bản đồ (`quan-tri-dia-phuong-va-ban-do/`)
- **Plugin File:** `quan-tri-dia-phuong-va-ban-do/quan-tri-dia-phuong-va-ban-do.php`
- **Menu WP Admin:** `Quản trị địa phương và bản đồ` (`dashicons-location-alt`)
- **FE Service & Hooks:** `src/api/services/local-map.ts`, `src/hooks/use-local-map.ts` (`useCommuneInfo`, `useHamlets`, `usePlaces`, `useMapLayers`)

| STT | Chức năng (UC) | Trạng thái | Lưu trữ & REST API |
| --- | --- | --- | --- |
| 1 | **Quản lý thông tin xã** | **DONE** | `pgd_commune_info` / `GET,POST /commune-info` |
| 2 | **Quản lý ấp/thôn** | **DONE** | `wp_pgd_hamlets` / `GET,POST,PUT,DELETE /hamlets`, `PATCH /hamlets/{id}/approve` |
| 3 | **Quản lý địa điểm** | **DONE** | `wp_pgd_places` / `GET,POST,PUT,DELETE /places` |
| 4 | **Quản lý tọa độ** | **DONE** | `PATCH /places/{id}/coords` |
| 5 | **Quản lý lớp bản đồ** | **DONE** | `pgd_map_layers` / `GET,POST /map-layers` |
| 6 | **Nhập dữ liệu bản đồ** | **DONE** | `POST /map-import` (GeoJSON, CSV + tải file mẫu) |
| 7 | **Kiểm duyệt dữ liệu** | **DONE** | `PATCH /places/{id}/approve` (`pending` / `approved` / `rejected`) |

---

## 7. Nhóm 3: Quản trị doanh nghiệp và dự án (`quan-tri-doanh-nghiep-va-du-an/`)
- **Plugin File:** `quan-tri-doanh-nghiep-va-du-an/quan-tri-doanh-nghiep-va-du-an.php`
- **Menu WP Admin:** `Quản trị doanh nghiệp và dự án` (`dashicons-building`)
- **FE Service & Hooks:** `src/api/services/biz-project.ts`, `src/hooks/use-biz-project.ts` (`useIndustries`, `useBusinesses`, `useProjects`)

| STT | Chức năng (UC) | Trạng thái | Lưu trữ & REST API |
| --- | --- | --- | --- |
| 1 | **Quản lý doanh nghiệp** | **DONE** | `wp_pgd_businesses` / `GET,POST,PUT,DELETE /businesses` |
| 2 | **Quản lý ngành nghề** | **DONE** | `wp_pgd_industries` / `GET,POST,PUT,DELETE /industries` |
| 3 | **Vị trí doanh nghiệp** | **DONE** | `PATCH /businesses/{id}/coords` |
| 4 | **Quản lý công trình, dự án** | **DONE** | `wp_pgd_projects` / `GET,POST,PUT,DELETE /projects` |
| 5 | **Cập nhật tiến độ** | **DONE** | `PATCH /projects/{id}/progress` (trạng thái, %, mốc, hình ảnh) |

### Database: `{$wpdb->prefix}pgd_banners`
Các cột chính:
- `id`, `position` (`hero_home` | `market`), `slide_type` (`overview` | `destination`)
- `name`, `timeline_label`, `sub_name`, `slogan`, `badge_text`, `description`
- `media_type` (`image` | `video`), `image_url`, `video_url`
- `cta_text`, `cta_link`
- `stats_json` (`[{label, value}]`), `highlights_json` (`[string]`)
- `sort_order` (`int`), `start_at` (`datetime|null`), `end_at` (`datetime|null`), `is_active` (`tinyint`)

### REST API Endpoints (`/wp-json/phu-giao/v1`)
- `GET /banners` (Public): query `position` (`all` | `hero_home` | `market`), `include_inactive=1` (chỉ admin). Mặc định chỉ trả về banner `is_active = 1` và nằm trong khoảng `start_at <= now <= end_at`.
- `GET /banners/{id}` (Public)
- `POST /banners` (Admin)
- `PUT / PATCH /banners/{id}` (Admin)
- `DELETE /banners/{id}` (Admin)
- `POST /banners/reorder` (Admin): body `{ "ids": [1, 3, 2] }`
- `PATCH /banners/{id}/toggle` (Admin): body `{ "isActive": true|false }`

### JSON Output Shape (khớp `HeroSlideItem` ở FE)
```json
{
  "id": 1,
  "position": "hero_home",
  "type": "overview",
  "name": "XÃ PHÚ GIÁO",
  "timelineLabel": "TỔNG QUAN XÃ",
  "subName": "Đô thị sinh thái phía Bắc",
  "slogan": "Vùng đất trù phú bên dòng Sông Bé hiền hòa và hào hùng",
  "badgeText": "TỔNG QUAN ĐỊA BÀN XÃ PHÚ GIÁO",
  "description": "...",
  "mediaType": "image",
  "image": "/images/hero-phu-giao-nature.jpg",
  "videoUrl": "",
  "ctaText": "",
  "ctaLink": "",
  "stats": [{ "label": "Dân số", "value": "38.812 người" }],
  "highlights": ["Sông Bé trù phú"],
  "sortOrder": 1,
  "startAt": null,
  "endAt": null,
  "isActive": true,
  "scheduleStatus": "active"
}
```
