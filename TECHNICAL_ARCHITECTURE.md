# TECHNICAL ARCHITECTURE

## Stack

CodeIgniter 4.7.7 · PHP 8.3 · MySQL/MariaDB · Bootstrap 5 (served locally) · vanilla JS + fetch() AJAX · CI Email (SMTP) · Apache with mod_rewrite (XAMPP locally, Hostinger in production).

## Backend pattern: based on kivotec-website

As you asked, the backend follows the existing `zweizenofficially-pixel/kivotec-website` project (CI4). Code is copied and adapted into this repo, and the kivotec repo itself stays untouched.

| kivotec piece | Reused here as |
|---|---|
| `Controllers/Admin/AdminController` base and the per-module admin controllers (Dashboard, Enquiries/LeadsController, Pages, Posts, Media, Settings, Users, EmailLog, Profile, Auth) | Same layout under `Controllers/Admin/` |
| Filters `AdminAuth`, `AdminSession`, `CsrfGuard`, `SecurityHeaders` | Same filters; role/permission checks added |
| Libraries `FormGuard` (honeypot/timing), `RateLimiter`, `Mailer` + `EmailLogModel`, `Notifier`, `Settings`, `Schema` (JSON-LD), `PageContent`, `SecurityLog`, `AdminForm` | Same libraries in `app/Libraries/`. These replace the `Services/` names listed below wherever they overlap. |
| Models `ContactEnquiryModel`, `PageModel`, `PostModel`, `MediaModel`, `SettingModel`, `AdminUserModel` | Adapted to this schema |
| Not reused | Razorpay/payments, careers, portfolio, markets, SEO-audit and WAF/GeoIp extras that this site does not need |

## Folder layout

```
app/
  Config/        Routes.php, Filters.php, Hwfr.php (app constants)
  Controllers/
    Site/        PageController, BlogController, SitemapController
    Enquiry/     CollectionEnquiryController, IndustrialEnquiryController, ContactEnquiryController, ClickController
    Auth/        LoginController
    Admin/       DashboardController, LeadController, NoteController, FollowupController,
                 PageController, BlogPostController, BlogCategoryController, MediaController,
                 SettingsController, UserController, RoleController, ActivityLogController
  Filters/       AdminAuthFilter, PermissionFilter (e.g. permission:leads.export), ThrottleFilter
  Models/        one per table, with $allowedFields, validation rules, soft deletes where marked
  Services/      LeadService, MailService, SettingsService, SeoService, MediaService, ActivityLogger
  Helpers/       seo_helper, settings_helper
  Views/
    layouts/     public.php, admin.php, auth.php
    partials/    header, footer, nav, breadcrumb, cta_band, service_card, whatsapp_float, analytics_head
    pages/       home, about, collection, biogas, fertilizer, partnerships, contact
    blog/        index, show
    admin/       ...
  Database/Migrations, Database/Seeds
  Commands/      CreateAdmin (spark hwfr:create-admin)
public/
  assets/css, assets/js, assets/images/brand, uploads/ (PHP execution blocked)
writable/        logs, cache, session (not web-accessible)
```

## Routes (summary)

| URL | Handler |
|---|---|
| `/`, `/about-us`, `/food-waste-collection`, `/food-waste-to-biogas`, `/organic-fertilizer-agriculture`, `/industrial-commercial-partnerships`, `/contact-us` | Site\PageController |
| `/knowledge-centre`, `/knowledge-centre/category/{slug}`, `/knowledge-centre/{slug}` | Site\BlogController |
| `POST /enquiry/collection`, `/enquiry/industrial`, `/enquiry/contact` | Enquiry controllers (JSON, throttle filter) |
| `POST /track/click` | ClickController |
| `/sitemap.xml`, `/robots.txt` | SitemapController |
| `/admin/login`, `/admin/logout` | Auth\LoginController |
| `/admin/*` | Admin controllers, group filter `adminauth`, per-route `permission:*` |

Admin resources use REST-style verbs (GET list/show, POST create, PUT/PATCH update via method spoofing, DELETE soft delete).

## Enquiry submission flow

1. The browser validates the fields, then POSTs with fetch() and the CSRF header.
2. Filters run: CSRF (global), then Throttle (e.g. 5 per minute per IP).
3. The controller passes the input to `LeadService::create($type, $data)`.
4. The service checks the honeypot and minimum fill time, validates server-side (Indian mobile `^[6-9]\d{9}$`), and runs the duplicate check (same hash within 24 hours returns the existing reference).
5. It inserts the row and the reference number in a transaction.
6. **Only if the commit succeeds:** it calls `MailService::notifyAdmin()`. On failure it sets `email_status=failed` and `email_error` and writes to the log. The lead is kept.
7. It returns JSON `{ok:true, reference}`. The browser then pushes `generate_lead` and the form-specific event to the dataLayer once.

## Security

- CSRF on all POST; secure headers and Content-Security-Policy enabled
- Output escaped with `esc()`; admin rich text sanitized against an allowlist
- Query Builder and bound parameters only
- Passwords use `password_hash` and `password_verify`. Login is throttled and the account locks after 5 failures. Session ID is regenerated on login. Cookies are HttpOnly, SameSite=Lax, and Secure in production.
- Uploads: jpg/jpeg/png/webp allowlist, checked with finfo MIME and extension, maximum 5 MB, random names, no script execution in `uploads/`
- Secrets live only in `.env`. Production uses `CI_ENVIRONMENT=production` (debug off), and errors go to `writable/logs`.
- Only `public/` is web-exposed.

## Performance

- One minified CSS file and one JS file, `defer` scripts, no jQuery
- WebP made on upload, `srcset`, `loading="lazy"` below the fold, explicit image dimensions
- Settings cached with the CI file cache; long-cache headers for `/assets`
- Indexes on status, created_at, slug and foreign keys

## Environments

| | Local | Production (Hostinger) |
|---|---|---|
| CI_ENVIRONMENT | development | production |
| baseURL | http://localhost/hindustanwastefoodrecycling/public/ | https://hindustanwastefoodrecycling.com/ |
| DB | hwfr_db / hwfr_user on 127.0.0.1:3306 | hPanel MySQL database and user |
| Mail | log-only or test inbox | Hostinger SMTP or provider |
