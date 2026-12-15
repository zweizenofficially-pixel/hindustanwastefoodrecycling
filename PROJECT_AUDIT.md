# PROJECT AUDIT: Hindustan Waste Food Recycling

Phase 1 audit, 15 December 2026.

## 1. Summary

| Item | Finding |
|---|---|
| Existing local project for this business | **None.** Nothing in `D:\xampp\htdocs` belongs to this business. |
| Live website (hindustanwastefoodrecycling.com) | **WordPress, not set up yet.** It shows the default theme, the "Hello world!" post and "Sample Page". There is no business content. |
| Live hosting | Hostinger (`hcdn` edge, `cdn-reach.hostinger.com`). It reports **PHP 8.3.37**. |
| New local project | `D:\xampp\htdocs\hindustanwastefoodrecycling` (CodeIgniter **4.7.7**, app starter) |
| Local database | `hwfr_db` on MariaDB 10.4.32, port 3306, user `hwfr_user` limited to that database |
| Local URL | http://localhost/hindustanwastefoodrecycling/public/ (returns HTTP 200) |

**Conclusion:** this is a new build, not a migration. The live WordPress install has no content or functions to keep. **Approval needed:** replacing WordPress on Hostinger at go-live (Phase 10).

## 2. Local environment (checked)

| Component | Version / state | OK for CI 4.7? |
|---|---|---|
| PHP (XAMPP CLI) | 8.3.35 ZTS x64 | Yes (CI 4.7 needs PHP 8.2 or later) |
| PHP extensions | intl, mbstring, mysqli, curl, gd, fileinfo, json, openssl, zip | Yes. intl and mbstring are required. gd is used for images and WebP. fileinfo is used for MIME checks. |
| Composer | `C:\composer\composer.bat` | Yes |
| MySQL | MariaDB 10.4.32, listening on 3306 | Yes |
| Apache | Port 80, `mod_rewrite` loaded | Yes |

## 3. Other projects in htdocs (left untouched)

`cisro-ci4`, `cisro-hospital`, `kivotec`, `New folder`, `the-live-zone-website`, `zweizen`, `zweizen_app_review`. Their databases were not modified. Only the new `hwfr_db` database and the `hwfr_user` user were created.

## 4. What was created in Phase 1

- `composer create-project codeigniter4/appstarter hindustanwastefoodrecycling`
- `.env` (local only; `.gitignore` already excludes it): development environment, base URL, database credentials and a generated encryption key
- Database `hwfr_db` (utf8mb4_unicode_ci), plus user `hwfr_user`@`localhost` with a random password stored only in `.env`
- Brand images in `public/assets/images/brand/`:
  - `logo-horizontal-source.jpg`: the wide logo with tagline row, used as the **site logo**
  - `icon-stacked-source.jpg`: the stacked circular-arrow design, used as the **icon and favicon**
- These four documents

Nothing existing was deleted or overwritten, so no backup was needed in this phase.

## 5. Brand assets: notes

- Both files are JPEG with a white background and are about 1.5k px wide. A transparent PNG, SVG or WebP version will look better on the dark header and footer. **Please send the original vector or PNG files if you have them.** Otherwise Phase 3 will make cropped and optimised versions from these JPEGs.
- The stacked icon contains small text. At favicon size (16 to 48 px), only the circular-arrow and plant part will be readable. Phase 3 will crop that part for the favicon and app icon.
- The logo uses a dark navy in addition to the brand greens. The design system will use the brief's palette (#14532D, #22A447, #202B28, #FFFFFF, #F3F7F1) and treat logo navy as an accent only, unless you say otherwise.

## 6. Missing business information (approval needed)

No requirements document was attached to this thread. The master brief mentions one, so **please share it.** Until it arrives, the items below stay as clearly marked placeholders and are never invented:

| # | Needed | Used for |
|---|---|---|
| 1 | Requirements / business document | Page content, sections, tone |
| 2 | Registered business name and legal entity | Footer, Organization schema |
| 3 | Phone number(s) | Header, click-to-call, schema |
| 4 | WhatsApp number | Floating button |
| 5 | Business email(s) and lead notification recipient | Contact links, admin alerts |
| 6 | Registered or office address | Contact page, schema, map |
| 7 | Confirmed service areas (cities or districts) | SEO targeting. No location pages until these are confirmed. |
| 8 | Accepted waste types, minimum quantity and collection frequencies | Form options |
| 9 | Plant status: operational or planned, ownership or partner | Biogas page wording. No capacity figures unless they are provided and true. |
| 10 | Licences or approvals you hold (PCB/SPCB consent, GST, etc.) | Shown only if real and supplied |
| 11 | Social media URLs | Footer, `sameAs` schema |
| 12 | SMTP account (Hostinger mailbox or another provider) | Email notifications |
| 13 | GA4 Measurement ID and GTM container ID | Analytics |
| 14 | Real photos of the plant, vehicles and team (if any) | Otherwise licensed stock, labelled as such |
| 15 | First admin user's name and email | Admin seeder (password set on first run, never committed) |

## 7. Technical risks and mitigations

| Risk | Mitigation |
|---|---|
| Hostinger shared hosting: the document root must point at `public/` | Keep app files above `public_html` and point the site at `public/`. Fallback: a root `.htaccess` rewrite. Covered in Phase 10. |
| Going live replaces the current WordPress | It has no content. Still take a full backup of files and database before switching. |
| Shared-hosting mail deliverability | Authenticated SMTP, plus SPF, DKIM and DMARC on the domain. Log any failed send in the database. |
| Local MariaDB 10.4 vs Hostinger MySQL 8 or MariaDB 10.11 | Use only portable SQL types. Run migrations on staging first. |
| Spam on public forms | CSRF token, honeypot, time-to-submit check, rate-limit throttler and duplicate-hash check |
| Stock imagery licensing | Use only free-for-commercial-use sources and keep a credits file |
| No test suite yet | Add PHPUnit feature tests for forms and auth in Phase 9 |

## 8. Git

The folder is not a git repository yet. A local `git init` with an initial commit is recommended before Phase 2, to allow rollback. `.env`, `writable/` and `vendor/` are already ignored. This happens on your approval.
