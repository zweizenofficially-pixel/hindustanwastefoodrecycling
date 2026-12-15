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

## Folder layout (as built; Phase 7+ items marked)

```
app/
  Config/        Routes.php, Filters.php, Hwfr.php (app constants and form choice lists)
  Controllers/   Pages, Blog, Enquiries (public); StyleGuide (dev only)
    Admin/       AdminController (base), Auth, Dashboard, Leads, Pages, Media, Posts, Categories,
                 Settings, Users, Roles, Activity, Profile
  Filters/       AdminSession (timeouts), AdminAuth (signed-in active admin), Permission ("can:x.y"),
                 Throttle ("throttle:max,seconds"), CsrfGuard, SecurityHeaders
  Libraries/     Settings (cached website_settings), Access (admin permissions), FormGuard (signed page token),
                 RateLimiter (cache-based), HtmlSanitizer (blog HTML allowlist), LeadTypes (CRM field maps);
                 Mailer (SMTP from Settings, never throws)
  Services/      LeadService (validate, de-duplicate, save, reference number),
                 MediaService (validate, re-encode, WebP copy, delete)
  Models/        one per table; EnquiryModel base for the three enquiry tables
  Helpers/       hwfr_helper (setting, e, asset, icon, component, whatsapp_link, ...)
  Views/
    layouts/main.php, partials/, components/, pages/, blog/
    admin/       layout, login, dashboard, forbidden; one folder per section (leads, pages, media, posts, ...)
    pager/       bootstrap (Bootstrap 5 pagination, shared by admin lists and the blog)
  Database/Migrations, Database/Seeds
public/
  assets/css, assets/js, assets/vendor, assets/fonts, assets/images/{brand,photos}, uploads/YYYY/MM (admin uploads; PHP execution blocked)
writable/        logs, cache, session (not web-accessible)
```

Settings, SEO metadata and permissions are handled by the `Settings` and `Access` libraries and `Pages::seo()`, so no separate SettingsService or SeoService was needed.

## Routes (summary)

| URL | Handler | Filters |
|---|---|---|
| `/`, `/about-us`, `/food-waste-collection`, `/food-waste-to-biogas`, `/organic-fertilizer-agriculture`, `/industrial-commercial-partnerships`, `/contact-us` | `Pages` | csrf (global) |
| `/knowledge-centre`, `/knowledge-centre/category/{slug}`, `/knowledge-centre/{slug}` | `Blog` | |
| `POST /enquiry/(collection\|industrial\|contact)` | `Enquiries::submit` | `throttle:5,600` |
| `GET/POST /admin/login` | `Admin\Auth` | POST `throttle:20,900` |
| `POST /admin/logout`, `/admin` | `Admin\Auth::logout`, `Admin\Dashboard` | `adminsession`, `adminauth`, `can:dashboard.view` |
| `/admin/leads...`, `/admin/followups/{id}` | `Admin\Leads` | `can:leads.view`, `leads.update`, `leads.delete`, `leads.export` |
| `/admin/pages...` | `Admin\Pages` | `can:cms.edit` |
| `/admin/media...` | `Admin\Media` | `can:media.manage` |
| `/admin/posts...`, `/admin/categories...` | `Admin\Posts`, `Admin\Categories` | `can:blog.edit` (publishing also needs `blog.publish`, checked in the controller) |
| `/admin/settings` | `Admin\Settings` | `can:settings.manage` |
| `/admin/users...`, `/admin/roles...` | `Admin\Users`, `Admin\Roles` | `can:users.manage` |
| `/admin/activity` | `Admin\Activity` | `can:activity.view` |
| `/admin/profile` | `Admin\Profile` | any signed-in admin |
| `POST /track/click` | `Track::click` (WhatsApp/phone/email click counts: type and path only) | `throttle:30,600`; exempt from CSRF so a click does not rotate the page token |
| `/sitemap.xml`, `/robots.txt` | `Seo` (generated from published pages, live posts and categories with live posts; robots blocks everything outside production) | |

## Enquiry submission flow

1. The browser validates the fields, then POSTs (form-encoded or JSON) with the CSRF header and the `X-Form-Token` page token. Both come from `<meta>` tags in the layout.
2. Filters run: CSRF (global), then Throttle (5 per 10 minutes per IP per form).
3. `Enquiries::submit` checks the form token: it must be signed and between 2 seconds and 24 hours old. Bots that post instantly fail this check.
4. `LeadService::create($type, $input, $meta)` trims the input, normalises mobiles (`+91 98300-12345` becomes `9830012345`) and validates server-side. Mobiles must match `^[6-9]\d{9}$`, and choice fields must be in the `Config\Hwfr` lists.
5. Duplicate guard: an identical submission within 24 hours returns the existing reference and saves nothing.
6. The service inserts the row and sets the reference `HWFR-COL|IND|CON-YYMM-00042` inside one transaction. It reports success only if the transaction commits. Otherwise the caller gets a 500 with a "please call or WhatsApp us" message.
7. JSON reply: `{ok, reference, duplicate, message, csrf}`, or `{ok:false, fieldErrors}` with status 422. A plain form post without JS is redirected back with a flash message.
8. After the commit (never for a duplicate), `LeadService::notify()` emails the addresses in Settings → "Send new enquiries to" through `Mailer` and records `email_status` (sent/failed) and `email_error` on the lead. A failed or unconfigured email never loses the lead; the admin lead page shows the status.
9. The browser then pushes `form_submit`, `generate_lead` and `{type}_enquiry` to the dataLayer, once per reference and only when `ok && !duplicate`.

Spam protection: CSRF, the signed form token (minimum 2 seconds), a hidden honeypot field (`website`; filled → 400, nothing saved), the per-IP throttle and the 24-hour duplicate guard. Without JavaScript the form posts normally and the page shows the result for that form (flash `form_type`).

## Admin authentication

- `AdminSession` (on `admin/*`) signs a session out after 60 minutes idle or 12 hours total.
- `AdminAuth` reloads the admin on every request. A deleted or disabled account, or a changed password, ends the session (a password fingerprint is stored in the session).
- `Permission` (`can:leads.view`) checks the admin's permissions through role assignments (`Access` library). A denied request gets 403.
- Sign-in: the email is case-insensitive, and `password_verify` always runs, even for unknown emails. After 5 wrong passwords the account is locked for 15 minutes (`admins.failed_logins`, `locked_until`), plus a per-IP throttle. The session ID is regenerated, redirects are allowed only inside `/admin`, and every sign-in, failure and sign-out is written to `activity_logs`.

## Admin CMS rules

- Every admin action that changes data is written to `activity_logs` (who, what, IP, time).
- Leads are soft-deleted; CSV export starts with a UTF-8 BOM for Excel and prefixes cells beginning with `= + - @` with a quote so a lead cannot inject spreadsheet formulas.
- Page CMS edits the H1, intro paragraph (plain text), SEO title, meta description, share image and status. The home page cannot be unpublished. Section copy stays in the page templates.
- Blog HTML passes through `HtmlSanitizer::clean()` on save (allowlist of tags and attributes, unsafe URLs removed, external links get `rel="noopener nofollow"`).
- Uploaded images are re-encoded with GD (which strips anything hidden in the file), resized to 2400 px wide at most, saved under a random name, and given a WebP copy.
- The SMTP password is encrypted with the CI Encrypter (key in `.env`) and never sent back to the browser; leaving the field empty keeps it.
- Users: passwords need at least 10 characters. Nobody can disable, delete or demote themselves, and the last active Super Admin is protected. Changing your own password keeps your session and signs out your other sessions.

## SEO and analytics

- Every public page: unique title, meta description, canonical, Open Graph and Twitter card (layout, fed by `website_pages` or the post), one H1, BreadcrumbList on inner pages.
- Structured data (`partials/schema_org`): Organization and WebSite on every page, built only from Settings (empty values are left out). Service on the collection, biogas and industrial pages (`Pages::SERVICES`); the organic fertilizer page waits for confirmation. Article on blog posts.
- Images: WebP `<picture>` sources and `loading="lazy"` (except the hero image, which loads first).
- Analytics (`partials/analytics_head`): nothing loads until an ID is saved in Settings. With a Tag Manager ID, GTM loads and GA4 is configured inside GTM. With only a GA4 ID, gtag.js loads and `app.js` forwards the dataLayer events to `gtag()`. IDs are checked against their format before they are printed.
- Events: `form_submit`, `generate_lead`, `collection_enquiry`, `industrial_enquiry`, `contact_enquiry` (only after a new lead is saved, once per reference), `whatsapp_click`, `phone_click`, `email_click`.

## Security

- CSRF on all POST (global filter). Security headers come from the `SecurityHeaders` filter, with `.htaccess` as a fallback for error pages. Content-Security-Policy: see SECURITY_AUDIT.md.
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
