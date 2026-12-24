# Testing Report

Status on 15 Dec 2026, local environment (Windows, XAMPP: PHP 8.3.35, MariaDB 10.4, Apache). Results are what was measured here. Live-server checks follow in Phase 10.

## 1. Automated tests

Run with `vendor/bin/phpunit` (separate `hwfr_test` database, rebuilt by migrations and seeders).

**Result on 24 December 2026: 80 tests, all passing** after the content, slider and gallery update. Before that: 75 tests (full run on 17 December 2026, then re-runs of AdminCrudTest, SecurityTest, SecurityCenterTest, ChatTest and EnquiryTest after the last firewall fix). The only warning is that no code-coverage driver is installed, so coverage is not measured.

| Suite | Tests | Covers |
|---|---|---|
| AdminAuthTest | 10 | Sign-in, lockout after 5 failures, disabled accounts, idle timeout, sessions ended by a password change, open-redirect guard, POST-only logout, 403 without permission |
| AdminCrudTest | 12 | Every admin screen loads (including Theme, Menus and the page builder); page builder saves sections, drops unknown types, unsafe links and scripts, hides switched-off sections, applies per-page fonts and colours, and a post without the builder flag cannot wipe a page; theme and menu changes reach the public site, bad CSS values are refused, theme reset; per-role access; lead workflow (status, assignment, notes, follow-ups, delete); Excel-safe CSV; page CMS changes the public page; blog posts, categories and the publish permission; settings validation and the encrypted SMTP password; user-management guards; profile password change; image upload validation and re-encoding; HTML sanitizer |
| EnquiryTest | 15 | The three forms: validation, mobile normalisation, reference numbers, duplicates, form token, throttle, JSON body, CSRF, honeypot, email notification (sent and failed), no duplicate email, no-JS fallback, form rendering, click tracking |
| SecurityTest | 6 | XSS in lead data and blog HTML, SQL injection strings, sign-in required, security headers and CSP nonce, upload folder rules |
| SecurityCenterTest | 10 | Firewall rules (SQL and script injection, scanner paths, normal text passes), blocking and logging, monitor mode, automatic block after repeat attacks, unblock, manual block with the loopback guard, allow/deny rule validation, Excel-safe export, admin IP list lockout guard, two-factor sign-in with code and recovery code, enabling 2FA from the profile, failed sign-ins logged with masked email, testimonials hidden until filled in, social section from Settings |
| SeoTest | 6 | Organization/WebSite/Service/Article structured data, sitemap contents, robots.txt, analytics loading only when IDs are set |
| SiteContentTest | 5 | Slider (five slides, five photos, one H1), one H1 and unique SEO texts on every page, no missing photo files, no buying/selling/free wording on any page or article, gallery categories and credits, the content update leaves admin edits alone |
| SchemaTest | 5 | Seeders, unique references, soft deletes, foreign-key behaviour, page status validation |
| CodeIgniter examples | 5 | Framework sample tests |

### Page builder, theme and menus (browser check)
Signed in as a temporary super admin (deleted afterwards): opened the Home page editor, changed the banner title, added an FAQ section with one question, saved, and confirmed all of it on the public home page; then restored the original Home content. Theme and Menus screens load; section tools (show/hide, move, copy, delete) are visible on collapsed sections. All 8 public pages return 200 with no new errors in the log.

### Live chat and home page motion (tests/feature/ChatTest.php)
Visitor start, send and poll; only the matching token reads a conversation; validation, honeypot and form token on start; admin inbox, reply and visitor receiving it; status change; Editor role refused (403); save chat as enquiry; home figures hidden until filled in; chat switched off from Settings.
Browser check: hero entrance, process-flow line and node animation, chat started from the widget and message shown, no console errors.

### Animated scenes
Five inline SVG animations (collection truck, biogas digester and flame, plants growing from digestate, industrial conveyor, recycling loop) checked in the browser on desktop and a 375 px phone view; they play only while on screen and are off for reduced-motion users. No console errors. SeoTest still passes for all pages.

### Slider, gallery and new content (24 December 2026)
- The content update ran on the local database and on a copy of the 23 December backup. Compared with the backup, only page texts and three settings (tagline, service areas, WhatsApp message) changed; no enquiry, user or log entry was altered.
- 145 internal links, images, styles and scripts from all 9 pages and 4 articles return 200.
- Slider arrows, dots and automatic change; gallery filter and enlarged view work. No page scrolls sideways at 375 px.
- On a separate copy with a test database: all three forms refuse or accept input correctly and save with a reference number (email skipped, SMTP not set). Saving every page in the editor without changes loses nothing; edits to a slide and a gallery caption reach the site.
- Not tested: swipe on a real phone, and email delivery.

## 2. Manual browser checks (built-in Chromium)

| Check | Result |
|---|---|
| All 8 public pages return 200, with a unique title, meta description, canonical, one H1 and alt text on every image (Phase 4) | Pass |
| Blog list, category and post pages with a temporary post (Phase 4) | Pass |
| Every admin screen (15) with a temporary local Super Admin, which was deleted afterwards (Phase 6) | Pass, no PHP errors |
| Real image upload through the media library (Phase 6) | Pass |
| Enquiry form: empty submit shows field errors; valid submit saves and shows the reference; the same details again return the same reference without firing conversion events twice (Phase 7) | Pass |
| WhatsApp click recorded, and the form still submits after it (no stale CSRF token) (Phase 7) | Pass |
| A failed email is recorded on the lead ("SMTP is not configured"), and the lead is kept (Phase 7) | Pass |
| GA4 event bridge (with a stand-in for `gtag`, nothing sent to Google) (Phase 8) | Pass |
| Content-Security-Policy breaks nothing on public pages, the form or the admin login (Phase 9) | Pass, no console errors |
| Mobile (375 px): admin lead list, collection form and pages have no sideways scrolling | Pass |
| Browser console errors on the pages above | None |

All test data (leads, clicks, uploads, temporary admin) was deleted from the local database afterwards.

## 3. Performance (measured locally, not a PageSpeed score)

Measured in Chromium at desktop size on the local server, excluding the development debug toolbar.

| Page | Server response (warm, 3 runs) | Largest contentful paint | Layout shift (CLS) | Requests | Page weight (uncompressed) |
|---|---|---|---|---|---|
| Home | 0.16–0.26 s | 3.1 s (first load after the server started) | 0 | 11 | 493 KB |
| Food Waste Collection | 0.14–0.38 s | 1.1 s | 0 | 11 | 823 KB |
| Contact Us | 0.16–0.17 s | 0.7 s | 0 | 9 | 229 KB |
| Knowledge Centre | 0.18–0.66 s | not measured | not measured | not measured | not measured |

Notes:
- The first request after the local server starts is slow (2.3 s server time on the home page). Warm requests took 0.14–0.66 s. The local machine runs in development mode, which is slower than production.
- Layout shift is 0: images have width and height set, and fonts are self-hosted and preloaded.
- Photos are WebP and lazy-loaded, except the hero image. The largest images are the hero photos, 230–290 KB each.
- `public/.htaccess` now has gzip compression and one-year browser caching for versioned CSS, JS, images and fonts. These modules are not loaded in the local XAMPP, so their effect must be checked on Hostinger.
- Possible later improvement: Bootstrap's full CSS (232 KB uncompressed) could be trimmed to the components used.
- **PageSpeed Insights / Lighthouse scores will be measured on the live site after deployment.** No score is claimed here.

## 4. Not tested yet

| Item | Why / when |
|---|---|
| Real email delivery | No SMTP details yet. To be tested once they are entered in Settings. |
| GA4 / Tag Manager in a real property | No IDs yet. Check with GA4 DebugView once the IDs are in. |
| Live hosting: HTTPS, compression, caching, LiteSpeed/Apache headers, file permissions | Phase 10 |
| Browsers other than Chromium (Safari, Firefox) and real phones | To do on the live site |
| Load testing | Not planned for the expected traffic |
| Code coverage | No coverage driver (Xdebug/PCOV) installed |
