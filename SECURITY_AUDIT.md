# Security Audit

Phase 9 review of the CodeIgniter 4 application (local copy, 15 Dec 2026). Every control below is either covered by an automated test (named in brackets) or was checked by hand, as stated. Items that are not done are listed honestly at the end.

## Summary

| Area | Status |
|---|---|
| CSRF | Protected (global filter, token rotates per request) |
| XSS | Protected (escaped output; blog HTML allowlist on save and on output; CSP) |
| SQL injection | Protected (Query Builder with bound values only; quotes rejected in URLs) |
| Authentication | Protected (hashed passwords, lockout, throttle, session checks) |
| Authorization | Protected (permission filter on every admin route; tested per role) |
| File uploads | Protected (extension + MIME + image check, re-encoded, random names, no PHP in uploads/) |
| Spam / abuse | Protected (form token, honeypot, throttle, duplicate guard) |
| Secrets | Kept in `.env` (git-ignored); SMTP password encrypted in the database |
| Dependencies | `composer audit`: no known advisories |
| Response headers | CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, COOP; HSTS on HTTPS in production |

## Findings and controls

### 1. Cross-site request forgery
- Global `csrf` filter on every POST, cookie-based token regenerated per request. A POST without a token gets 403 [`EnquiryTest::testMissingCsrfTokenIsRejected`].
- One exception: `POST /track/click`. It only counts WhatsApp/phone/email clicks (type and page path, no personal data) and is throttled (30 per 10 minutes per IP). A token check there would rotate the page's token on every click and break the enquiry form that follows. Worst case: someone inflates click counts.

### 2. Cross-site scripting
- All views print data through `e()`/`esc()`. A scan of every `<?= … ?>` in `app/Views` found unescaped output only for values built in code (URLs, constants, rendered sub-views) and for blog HTML.
- Blog HTML is cleaned by `HtmlSanitizer` (tag and attribute allowlist, unsafe URLs removed) when saved, and again when shown [`AdminCrudTest::testSanitizerKeepsSafeMarkup`, `SecurityTest::testBlogHtmlIsSanitizedEvenIfStoredRaw`].
- Lead data containing `<script>` and `<img onerror>` shows as text on the dashboard, lead list and lead detail [`SecurityTest::testLeadFieldsAreEscapedInAdminScreens`]. The new-lead email escapes it too [`EnquiryTest::testNotifyEmailsTheTeamAndMarksTheLeadSent`].
- **Content-Security-Policy**: scripts only from this site, Google Tag Manager/Analytics, and inline scripts carrying the per-request nonce (the two analytics snippets). `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'self'` [`SecurityTest::testSecurityHeadersAndNonceOnEveryResponse`].
  - `style-src` allows inline styles: style attributes cannot run code, and a few views use them.
  - In the **development** environment only, inline scripts are allowed so CodeIgniter's debug toolbar works. Production and testing use the nonce policy.
- CSV export prefixes cells starting with `= + - @` so a lead cannot inject spreadsheet formulas [`AdminCrudTest::testCsvExportIsExcelSafe`].

### 3. SQL injection
- All queries use the Query Builder or models with bound values. No raw SQL is built from input.
- Injection strings in the admin lead search are treated as text: no extra rows, no password hashes, the table survives [`SecurityTest::testSqlInjectionAttemptsAreTreatedAsText`].
- URLs containing quotes are rejected by the router with 400 before any controller runs.

### 4. Authentication and sessions
- Passwords use `password_hash()` (bcrypt) with a minimum of 10 characters. Sign-in always runs `password_verify` (no user-enumeration timing gap). After 5 wrong passwords the account locks for 15 minutes, plus a per-IP throttle of 20 attempts per 15 minutes [`AdminAuthTest`].
- The session ID is regenerated at sign-in. Sessions time out after 60 minutes idle and 12 hours total. Every request reloads the admin, so a disabled or deleted account, or a changed password, ends existing sessions [`AdminAuthTest`].
- Cookies: HttpOnly, SameSite=Lax, and Secure in production.
- Admin pages send `Cache-Control: no-store` and `noindex`.

### 5. Authorization
- Every admin route carries a `can:<permission>` filter. Roles: Super Admin, Manager, Sales, Editor [`AdminCrudTest::testRolesOnlyReachTheirSections`].
- Not signed in → redirect to the login page, including for POSTs [`SecurityTest::testAdminAreaNeedsSignIn`].
- Publishing posts needs `blog.publish`, checked in the controller [`AdminCrudTest::testPostsCategoriesAndPublishPermission`].
- Self-protection: nobody can disable, delete or demote themselves, and the last active Super Admin is protected [`AdminCrudTest::testUserManagementGuards`].

### 6. File uploads
- Allowed: JPG, PNG, WebP up to 5 MB. Checked by extension, by `finfo` MIME type and with `getimagesize`. Each image is then re-encoded with GD, which drops anything hidden in the file, and saved under a random name [`AdminCrudTest::testMediaServiceValidatesAndReencodes` rejects a PHP file named `.php.png`].
- `public/uploads/.htaccess` stops PHP from running in the upload folder (checked by hand: a `.php` file returned 403) [`SecurityTest::testUploadsFolderBlocksScripts`].

### 7. Enquiry forms (spam and abuse)
- Signed form token that must be at least 2 seconds old (stops instant bot posts), a honeypot field, 5 submissions per 10 minutes per IP per form, and a 24-hour duplicate guard [`EnquiryTest`].
- A success message appears only after the database transaction commits. A failed email never loses the lead; the reason is recorded on it.

### 8. Secrets and configuration
- Database credentials, the encryption key and the first-admin password live only in `.env`, which is git-ignored (checked before every commit).
- The SMTP password is encrypted with the CodeIgniter Encrypter and is never sent back to the browser.
- Production: `CI_ENVIRONMENT=production` sets `display_errors=0` and `CI_DEBUG=false`. Errors go to `writable/logs`.
- Only `public/` is web-exposed; `app/`, `system/`, `writable/` and `.env` sit outside the document root (see DEPLOYMENT_GUIDE.md).
- `robots.txt` blocks all crawling outside production, so staging copies are not indexed.

### 9. Firewall, attack log and automatic blocking (added 17 December 2026)
- `SecurityShield` runs before every request: blocked IPs and deny rules get a 403 page; the optional admin IP list limits `/admin`; `Waf` rules check the path, query string and form fields for SQL injection, script injection, path traversal, remote file inclusion, command injection and known scanner paths (`wp-login.php`, `.env`, `.git` and similar).
- Every hit is stored in `security_events` with the matched excerpt clipped to 500 bytes and shown escaped. Failed sign-ins, CSRF failures, rate-limit hits, spam form posts and rejected uploads are logged too. Emails in the log are masked.
- An IP is blocked automatically after the configured number of high-risk or total events within the window; repeat offenders get the longer block. Loopback and admin IPs used in the last 30 days are never auto-blocked. Alerts go to the security email list after the response is sent.
- Monitor mode logs without blocking, for checking false positives on a new rule.
- If the firewall itself errors it fails open and logs the error, so a bug cannot take the site down.

### 10. Two-factor sign-in
- TOTP (RFC 6238) with the secret encrypted by the CodeIgniter Encrypter, a used-step check so a code cannot be replayed, 5 code attempts per 15 minutes, and 8 one-time recovery codes stored as hashes.
- The password step ends in a short-lived pending state (5 minutes); the session id is regenerated before and after the code step.

## Not done, or accepted risks

| Item | Notes |
|---|---|
| Password reset by email | Not built. A Super Admin can set a new password for anyone under Users. If the only Super Admin forgets theirs, a developer must set a new `password_hash` in the `admins` table (phpMyAdmin), using a hash from `php -r "echo password_hash('new-password', PASSWORD_DEFAULT);"`. Keep at least two Super Admin accounts. Email reset can be added once SMTP works. |
| Two-factor sign-in | Not built. Recommended later for Super Admin accounts. |
| Cookie consent for analytics | Not built. Decide whether a consent banner is needed before entering GA4/GTM IDs. |
| Real SMTP delivery | Not tested: no SMTP details yet. Failure handling is tested. |
| Live-server checks | HTTPS/HSTS, security headers through LiteSpeed/Apache on Hostinger, compression and caching modules: to verify after deployment (Phase 10). |
| Penetration test by a third party | Not done. |
| IP-based limits | Visitors behind one shared IP (an office network) share the per-IP limits. |
