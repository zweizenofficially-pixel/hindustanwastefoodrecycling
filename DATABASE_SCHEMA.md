# DATABASE SCHEMA (implemented in Phase 2)

Engine: InnoDB, utf8mb4_unicode_ci, database `hwfr_db`. All tables have `id INT UNSIGNED AUTO_INCREMENT PK` and `created_at` / `updated_at DATETIME NULL` (CI model timestamps). Tables marked **SD** also have `deleted_at DATETIME NULL` (CI soft deletes).

**Implementation notes (Phase 2):** status columns are `VARCHAR(20)` with allowed values validated in the models (kivotec convention, portable across MySQL and MariaDB), not database ENUMs. Every nullable foreign key is `ON DELETE SET NULL ON UPDATE CASCADE`, and pivot tables use `ON DELETE CASCADE`. Migrations are in `app/Database/Migrations/2026-12-15-10000*`, shared helpers in `app/Database/SchemaMigration.php`, and tests in `tests/database/SchemaTest.php` (separate `hwfr_test` database).

## Access control

**admins** (SD)
| Column | Type | Notes |
|---|---|---|
| name | VARCHAR(120) | |
| email | VARCHAR(190) | UNIQUE |
| password_hash | VARCHAR(255) | `password_hash()` default algorithm |
| status | ENUM('active','disabled') | default active, INDEX |
| last_login_at, last_login_ip | DATETIME, VARCHAR(45) | |
| failed_logins | TINYINT UNSIGNED | lockout counter |
| locked_until | DATETIME NULL | |

**roles**: `name VARCHAR(60) UNIQUE`, `slug VARCHAR(60) UNIQUE`, `description VARCHAR(255)`

**permissions**: `slug VARCHAR(80) UNIQUE` (e.g. `leads.view`, `leads.export`, `cms.edit`, `blog.publish`, `settings.manage`, `users.manage`), `description`

**role_permissions** (pivot, needed so roles carry permissions): `role_id` FK→roles CASCADE, `permission_id` FK→permissions CASCADE, PK(role_id, permission_id)

**admin_role_assignments**: `admin_id` FK→admins CASCADE, `role_id` FK→roles CASCADE, UNIQUE(admin_id, role_id)

Seeded roles: Super Admin (all permissions), Manager (leads, CMS, blog), Sales (leads view/update/notes), Editor (blog, CMS). No admin user is seeded with a password. The first admin is created with `php spark hwfr:create-admin` (interactive prompt).

## Content

**website_pages** (SD)
| Column | Type | Notes |
|---|---|---|
| slug | VARCHAR(120) | UNIQUE |
| title, h1 | VARCHAR(190) | |
| content | MEDIUMTEXT | sanitized HTML |
| sections_json | LONGTEXT (JSON) | page builder sections, in order: `[{type, visible, ...fields}]` (see `App\Libraries\Sections`) |
| design_json | TEXT NULL (JSON) | per-page font and colour overrides (see `Theme::PAGE_FIELDS`) |
| meta_title | VARCHAR(70) | |
| meta_description | VARCHAR(170) | |
| og_image_id | INT UNSIGNED NULL | FK→media_library SET NULL |
| status | ENUM('draft','published') | INDEX |
| updated_by | INT UNSIGNED NULL | FK→admins SET NULL |

**blog_categories**: `name`, `slug UNIQUE`, `description`, `meta_title`, `meta_description`, `sort_order`

**blog_posts** (SD)
| Column | Type | Notes |
|---|---|---|
| category_id | INT UNSIGNED NULL | FK→blog_categories SET NULL, INDEX |
| author_id | INT UNSIGNED NULL | FK→admins SET NULL |
| title | VARCHAR(190) | |
| slug | VARCHAR(190) | UNIQUE |
| excerpt | VARCHAR(500) | |
| content | MEDIUMTEXT | |
| featured_image_id | INT UNSIGNED NULL | FK→media_library SET NULL |
| meta_title, meta_description | | |
| status | ENUM('draft','published','unpublished') | INDEX(status, published_at) |
| published_at | DATETIME NULL | |

**media_library** (SD): `file_name` (random stored name), `original_name`, `path`, `mime_type`, `extension`, `size_bytes`, `width`, `height`, `alt_text`, `webp_path NULL`, `uploaded_by` FK→admins SET NULL

## Leads

Three separate tables, as the brief requires, each with a common block:

| Common column | Type | Notes |
|---|---|---|
| reference_no | VARCHAR(20) | UNIQUE, e.g. `HWFR-COL-2612-00042` |
| status | ENUM('new','contacted','qualified','converted','lost','spam') | default new, INDEX |
| assigned_to | INT UNSIGNED NULL | FK→admins SET NULL, INDEX |
| source_page | VARCHAR(190) | page the form was sent from |
| utm_source / utm_medium / utm_campaign | VARCHAR(100) NULL | |
| submission_hash | CHAR(64) | sha256(normalized mobile + form + day), INDEX, for the duplicate guard |
| ip_address | VARCHAR(45) | spam control only; can be purged after 90 days |
| user_agent | VARCHAR(255) | |
| email_status | ENUM('pending','sent','failed') | |
| email_error | VARCHAR(500) NULL | records why a send failed |
| deleted_at | | SD |

**collection_enquiries**: `name`, `mobile VARCHAR(15)`, `whatsapp VARCHAR(15) NULL`, `email NULL`, `organization`, `establishment_type`, `address TEXT`, `daily_quantity`, `waste_type`, `collection_frequency`, `message TEXT NULL`. INDEX(mobile), INDEX(created_at). Option lists come from the requirements document.

**industrial_enquiries**: `company_name`, `contact_person`, `mobile`, `email`, `industry`, `location`, `daily_quantity`, `waste_type`, `requirements TEXT`

**contact_enquiries**: `name`, `mobile`, `email NULL`, `subject`, `message TEXT`

**enquiry_notes**: `enquiry_type ENUM('collection','industrial','contact')`, `enquiry_id INT UNSIGNED`, `admin_id` FK→admins SET NULL, `note TEXT`. INDEX(enquiry_type, enquiry_id). The relation is polymorphic, so it has no database FK; integrity is enforced in `LeadService`.

**enquiry_followups**: `enquiry_type`, `enquiry_id`, `admin_id`, `due_at DATETIME` INDEX, `note VARCHAR(500)`, `status ENUM('pending','done','cancelled')`, `completed_at NULL`

## Live chat (migration 2026-12-15-100005)

| Table | Columns |
|---|---|
| chat_conversations | id, token_hash CHAR(64) unique (sha256 of the visitor token; the token itself is never stored), visitor_name, visitor_mobile, status (open/closed), assigned_to → admins, unread_admin, unread_visitor, last_message_at, lead_type + lead_id (enquiry created from the chat), source_page, ip_address, user_agent, created_at, updated_at. Index (status, last_message_at). |
| chat_messages | id, conversation_id → chat_conversations (cascade delete), sender (visitor/admin), admin_id → admins, body TEXT, created_at. Index (conversation_id, id). |

## System

**website_settings**: `group VARCHAR(40)` (company, contact, social, smtp, analytics, site), `key VARCHAR(80)`, `value TEXT`, `is_secret TINYINT(1)`, UNIQUE(group, key). Secret values such as the SMTP password are encrypted with CI's Encrypter and never rendered back into forms.

**activity_logs**: `admin_id` FK→admins SET NULL, `action VARCHAR(60)`, `subject_type VARCHAR(40)`, `subject_id INT UNSIGNED NULL`, `description VARCHAR(255)`, `ip_address`, `created_at`. INDEX(admin_id, created_at). Append-only.

**click_events** (for the brief's WhatsApp, phone and email click tracking): `type ENUM('whatsapp','phone','email')`, `page VARCHAR(190)`, `created_at`. No personal data.

## Security (migration 2026-12-17-100002)

**security_events**: `ip VARCHAR(45)`, `category`, `rule`, `severity` (low|medium|high|critical), `score`, `action` (blocked|logged), `method`, `uri`, `location`, `payload_excerpt` (max 500 bytes, emails masked), `user_agent`, `admin_id` NULL, `created_at`. Indexed on (ip, created_at), (category, created_at), created_at. Purged after `log_retention_days`.

**blocked_ips**: `ip` UNIQUE, `reason`, `source` (auto|manual), `blocked_until` NULL = permanent, `hits`, `created_by` NULL, timestamps.

**security_ip_rules**: `ip_or_cidr`, `type` (allow|deny), `note`, `created_by`, timestamps.

**email_log**: `to_email`, `subject`, `status` (sent|failed|skipped), `error`, `created_at`. No message bodies.

**admins** gains `totp_secret` (encrypted), `totp_enabled`, `recovery_codes` (JSON of hashes), `totp_last_step`, and `password_changed_at` if missing.

The `security.manage` permission is added and given to Super admin only. Settings group `security` holds the firewall and blocking options.

## Seeders (configuration only)

`php spark db:seed DatabaseSeeder`. Safe to re-run, because existing rows are kept.

- `RolesPermissionsSeeder`: 4 roles and 12 permissions
- `SettingsSeeder`: phone +91 81000 71725, WhatsApp 918100071725 with the prefilled message, email and lead notifications to zns@gmail.com, service area Kolkata. Address, legal name, social links, SMTP and GA4/GTM start **empty** (pending).
- `PagesSeeder`: the 8 pages with slug, H1 and SEO title and description. Body content comes in Phase 4.
- `AdminSeeder`: kivotec style. It creates the first Super Admin from `admin.email` / `admin.password` in `.env`, only when no admin exists. It is skipped until `admin.email` is set.

No fake leads or testimonials are seeded.
