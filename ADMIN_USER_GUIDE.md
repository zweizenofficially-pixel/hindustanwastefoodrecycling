# Admin User Guide

How to use the website's admin area. It covers everything built so far (up to Phase 8).

## Signing in

- Address: `https://hindustanwastefoodrecycling.com/admin` (locally: `http://localhost/hindustanwastefoodrecycling/public/admin`).
- Sign in with your email and password. After 5 wrong passwords the account is locked for 15 minutes.
- You are signed out after 60 minutes without activity, and after 12 hours in any case.
- Use **Sign out** (top right) on shared computers.
- The first Super Admin account is created at setup with `php spark db:seed AdminSeeder` once `admin.email` and `admin.password` are set in `.env`. After that, add people under **Users**.

## Who can do what (roles)

| Role | Can |
|---|---|
| Super Admin | Everything. This role cannot be changed. |
| Manager | Enquiries (including delete and CSV export), pages, media, blog, activity log |
| Sales | View the dashboard and enquiries, change status and assignment, add notes and follow-ups |
| Editor | Pages, media library and blog (including publishing) |

A Super Admin can change what Manager, Sales and Editor can do under **Roles**. A person with several roles gets all of their permissions. The menu shows only the sections you can use.

## Dashboard

- Counts of all enquiries, and of New, Contacted, Qualified and Converted ones, plus the last 30 days.
- The 10 most recent enquiries.
- Follow-ups due in the next 7 days and overdue ones (shown in red).
- WhatsApp, phone and email link clicks on the website in the last 30 days.

## Enquiries (lead CRM)

There are three tabs, one per website form: **Food waste collection**, **Industrial partnership** and **General contact**.

- **Filter** by status, assigned person (anyone, me, unassigned or a team member), date range, or search by name, mobile, email or reference number.
- **Open** an enquiry to see every field, then:
  - change its **status**: New → Contacted → Qualified → Converted, or Lost / Spam;
  - **assign** it to a team member;
  - add **internal notes** (only staff see these);
  - add a **follow-up** with a date and time, and mark it Done or Cancelled later.
- **Export CSV** downloads the current tab with its filters applied, ready for Excel. Every export is logged.
- **Delete** (Super Admin and Manager) hides the enquiry. It stays in the database and can be restored by a developer if needed.

**Email alerts:** every new enquiry is emailed to the address(es) in Settings → "Send new enquiries to". The enquiry page shows whether the email was sent; if it failed (for example because SMTP is not set up yet), the reason is shown there, and the enquiry itself is always saved. A repeated submission of the same details within 24 hours is not saved or emailed twice.

Each enquiry has a reference such as `HWFR-COL-2612-00042`. The customer sees this number after submitting, so use it when they call.

## Live chat

Visitors can open the chat button (above the WhatsApp button) on any public page. They give their name, mobile number and a first message; replies typed in the admin appear in their chat window within a few seconds, and the conversation stays in their browser if they move to another page.

- **Live chat** in the menu lists conversations. The red number in the menu is the count of unread visitor messages and refreshes on its own.
- Open a conversation to reply. Enter sends, Shift+Enter starts a new line. New visitor messages appear without reloading.
- Set the status (Open or Closed) and who owns the chat. A closed chat reopens if the visitor writes again.
- **Save as enquiry** copies the visitor's name, mobile and the transcript into a General contact enquiry, so it can be tracked with notes, follow-ups and status in Enquiries.
- New chats also send an email to the "Send new enquiries to" address once SMTP is set up.
- Settings > Live chat: switch the chat on or off and change the greeting.
- Roles: Super Admin, Manager and Sales can answer chats (permission "Answer website live chats").

## Home page figures

Settings > Home page figures holds up to four figures (a number and a label) that appear as an animated counter strip under the home page banner. Nothing appears until both fields of a figure are filled in. Enter only figures the business can stand behind (for example years in operation or kitchens served).

## Pages

Edit each of the 8 public pages:

- **Main heading (H1)** and **intro paragraph** shown at the top of the page. Leave them empty to keep the built-in text.
- **SEO title** (about 50–60 characters) and **meta description** (about 140–160 characters) for Google.
- **Share image** used when the page is shared on social media (upload it in the media library first).
- **Status**: Draft hides the page (visitors get "page not found"). The home page is always published.

The page sections themselves (services, process steps, and so on) are part of the page templates. Ask your developer to change them.

## Media library

- Upload JPG, PNG or WebP images up to 5 MB each. Several can be uploaded at once.
- Always fill in the **alt text**: a short description of the picture, for visually impaired visitors and for Google.
- Large images are resized automatically, and a WebP copy is made for faster loading.
- Deleting an image removes it from any page or post that used it.

## Blog (Knowledge Centre)

- **Blog posts → New post**: title, URL slug (filled in from the title), excerpt, content, category, featured image, SEO title and description.
- Content is HTML. Allowed tags are listed under the box; anything else (scripts, styles, embedded frames) is removed when you save. Use `<h2>` for section headings, not `<h1>`.
- **Status**: Draft (not public), Published, or Unpublished (taken down). A future publish date schedules the post.
- Only people with the publish permission can publish or unpublish. Others save drafts for them to review.
- **Blog categories**: add, rename or delete. Posts in a deleted category become uncategorised.

## Settings

Values used across the website: company name, phone, WhatsApp number and prefilled message, public email, the address(es) that receive new enquiries, full address, service areas, social media links, SMTP email settings and Google Analytics / Tag Manager IDs.

- Leave a field empty rather than entering details that are not confirmed. Empty fields are simply not shown on the website.
- WhatsApp number: digits only with country code, for example `918100071725`.
- The SMTP password is stored encrypted and is never shown again. Leave it empty to keep the saved one.

## Google Analytics and Tag Manager

Under **Settings → Analytics** enter either a **Google Tag Manager ID** (`GTM-XXXXXXX`) or a **Google Analytics 4 ID** (`G-XXXXXXXXXX`). Nothing is loaded until you do.

- With **Tag Manager**, set up GA4 inside Tag Manager and create triggers for the website events: `generate_lead`, `form_submit`, `collection_enquiry`, `industrial_enquiry`, `contact_enquiry`, `whatsapp_click`, `phone_click`, `email_click`. Mark `generate_lead` as a key event (conversion) in GA4.
- With **GA4 only**, the same events are sent to GA4 automatically. Mark `generate_lead` as a key event in GA4.
- Lead events are sent only after an enquiry is saved, and once per enquiry.

## Search engines

- The sitemap is at `/sitemap.xml` and updates itself when pages or posts are published. Submit it once in Google Search Console after launch.
- `/robots.txt` points search engines to the sitemap and keeps them out of the admin area.

## Users

- **Add user**: name, email, a password of at least 10 characters, one or more roles, and status.
- Set a user to **Disabled** to block sign-in without deleting them. Their sessions end at once.
- You cannot disable or delete your own account, and the last active Super Admin cannot be removed.

## Activity log

Every sign-in, failed sign-in, enquiry change, export, page, post, media, settings and user change, with the person, time and IP address. Filter by action or by person.

## My profile

Change your name or password. Your current password is required. Changing the password signs you out on other devices.
