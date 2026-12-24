# DEVELOPMENT ROADMAP

Each phase begins with a short plan (objective, files, dependencies) and ends with tests and documentation updates. Work moves to the next phase only after you approve the current one.

| Phase | Objective | Main deliverables | Depends on | Done when |
|---|---|---|---|---|
| **1. Audit** ✓ | Inspect the environment and live site, set up locally | CI 4.7.7 project, `hwfr_db`, `.env`, the four audit docs | — | You approve the audit |
| **2. Architecture and database** ✓ | Finalise structure and schema | Migrations for all tables, models, roles/permissions/settings seeders, `Config/Hwfr.php`, git init | Phase 1 approval | `php spark migrate` and `db:seed` run cleanly; rollback tested |
| **3. Design system** ✓ | Brand look and reusable UI | Bootstrap 5, `app.css` tokens (colours, type, spacing), logo and favicon set (PNG, WebP, ICO, apple-touch), header, footer, breadcrumb, CTA, service card and WhatsApp partials | Phase 2; logo files | Style-guide page renders at mobile, tablet and desktop sizes |
| **4. Frontend pages** ✓ | The 8 public pages | Home, About, Food Waste Collection, Food Waste to Biogas, Organic Fertilizer and Agriculture, Industrial Partnerships, Contact, Knowledge Centre (list and article) | Phase 3; **requirements document** | Every URL returns 200, has unique meta, one H1 and alt text, and passes the link check |
| **5. CI4 backend** ✓ | Controllers, services, filters | Public, enquiry and blog controllers; `LeadService`, `SettingsService`, `SeoService`; auth, permission and throttle filters | Phase 2 | Feature tests pass |
| **6. Admin dashboard** ✓ | CRM, CMS, blog, settings, users | Login/logout, dashboard KPIs, lead list/filter/detail/status/assign/notes/follow-ups/CSV export, page CMS, blog CRUD, media library, settings, users and roles, activity log | Phase 5 | Every permission is checked by role; CRUD is tested |
| **7. Forms, email, WhatsApp** ✓ | Lead capture end to end | 3 AJAX forms with server and client validation, honeypot, throttle, duplicate guard, reference number, SMTP notification with failure logging, WhatsApp button with click tracking | Phases 5 and 6; SMTP credentials and WhatsApp number | A test lead saves, emails, and shows in the CRM. A failed email is logged without losing the lead. |
| **8. SEO and analytics** ✓ | Search and tracking | Dynamic meta, canonical, Open Graph, JSON-LD (Organization, WebSite, Service, BreadcrumbList, Article), `sitemap.xml`, `robots.txt`, WebP and lazy loading, GA4/GTM dataLayer events | Phases 4 and 7; GA4/GTM IDs | Structured data validates; events fire once, after a successful save |
| **9. Security and performance testing** ✓ | Hardening | `TESTING_REPORT.md`, `SECURITY_AUDIT.md`; CSRF, XSS, SQLi, upload, auth and rate-limit tests; Lighthouse runs (measured, not promised) | Phases 1 to 8 | All tests are documented with honest results |
| **10. Deployment** | Go live on Hostinger | `DEPLOYMENT_GUIDE.md`, `ADMIN_USER_GUIDE.md`, production `.env`, backup of the current WordPress, rollback plan, SSL, cron (follow-up reminders) | Your go-ahead; hPanel access | The live site serves CI4 from `public/`, debug is off, backups are verified |

## Blockers you can clear now

1. Share the **requirements document**, or confirm the draft page copy (written without it; see "Content to confirm" below).
2. Send the **full address**. Phone, WhatsApp, email and service area (West Bengal and across India) are received.
3. Send a **transparent PNG or SVG logo**, if available.
4. Choose the **admin login email** for the first Super Admin account.

## Working rules

- No invented contacts, statistics, certifications, testimonials or location pages.
- No destructive change without a backup and your approval.
- A feature is reported done only after it is implemented and tested.

## Content to confirm (Phase 4 draft copy)

The page copy was written from the brief alone, because no requirements document has arrived. Please confirm or correct:

1. **Accepted waste**: the page lists cooked food and plate waste, raw kitchen and vegetable preparation waste, and fruit and vegetable waste, with non-food and hazardous items excluded. Is that right, and are meat, bones or used oil accepted?
2. **Establishments served**: restaurants, hotels, hospitals, caterers, institutions, food businesses. Anything to add or remove?
3. **Collection terms**: the copy promises scheduled collection with frequency agreed per site, and makes no promise of free collection or fixed pricing.
4. **Biogas**: the copy describes anaerobic digestion in general terms and claims no plant capacity, output figures or location.
5. **Digestate and fertilizer**: described as "processed for potential agricultural applications", with a note that any sale as fertilizer depends on applicable approvals. Is a product sold today, and under what registration?
6. **Partnerships**: the copy covers bulk generators (food manufacturers, hotel groups, institutions) and multi-site collection. Is anything more on offer, such as supplying biogas or digestate?
7. **About Us**: contains no founding year, team, history or certifications. Send any you want shown.
8. **Photos**: illustrative Unsplash stock photos (see `PHOTO_CREDITS.md`) are used, none shown as the company's own facilities. Replace them with real photos when available.

## Final website improvements (December 2026) ✓

Home page slider, photo cards, gallery page with credits, "Why choose us", new copy and SEO texts for all pages, four Knowledge Centre articles, wider enquiry form choices. Applied by the migration `RefreshSiteContent`, which skips anything an admin has edited.

Still needed from the business: Pollution Control Board certificate details (number, type, validity) and what the handover and recycling certificates look like, before anything more specific is published about them.
