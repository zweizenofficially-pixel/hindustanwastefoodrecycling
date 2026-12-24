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

## Pages (page builder)

Admin > Pages lists every public page with its path, how many sections and filled-in fields it has, its status and when it was last changed. **View** opens the live page in a new tab; **Edit** opens the editor in three tabs. A row of section buttons at the top of the editor jumps straight to any section.

**Page sections.** Each block is one section of the page, top to bottom. Click a section to open it and edit its text, images, buttons and links.

- **Add section** (bottom of the list) inserts a new block: banner, key figures, cards / tiles / steps, text with image or form, columns, contact cards, FAQ, image gallery, text block, call to action, **Social connect**, **Testimonials** or **Logo strip**.
- **Image slider** (home page): each slide has a photo, small line, heading, text and two buttons. Add, remove or reorder slides, and choose how many seconds each one stays (or no automatic change). The first slide's heading is the main heading of the page.
- **Cards** can show a photo instead of an icon: pick an image and fill in its alt text.
- **Image gallery**: each photo has a caption, a category (these become the filter buttons), a credit and a link to its source. Keep the credit on the supplied photos, their licences require it. Do not caption stock photos as your own site.
- **Social connect** shows the WhatsApp number and the social links from Settings > Contact & social. It stays hidden when none are set.
- **Testimonials** starts empty and stays hidden until a quote has both the text and a name. Add only real quotes from customers who agreed to be quoted.
- **Logo strip** shows client or partner logos with optional links. Use it only for organisations that agreed to be shown.
- The **switch** hides a section without deleting it. **↑ ↓** reorder, **Copy** duplicates, **Delete** removes.
- Lists inside a section (cards, FAQ questions, gallery images, figures) have **Add** and **Remove** buttons per row.
- Images: pick one from the list or use **Upload new image**; it goes into the media library.
- **Section design** (inside each section): background, text and heading colours, spacing, and an anchor name so links like `contact-us#request` jump to it.
- In any text you can write `{service_areas}`, `{company}`, `{phone}` or `{email}` to show the value from Settings.
- **Key figures** on the home page: add only figures the business can stand behind. Nothing shows until a figure has both a number and a label.

**Page and SEO.** Page name, status (Draft hides the page; the home page is always published), SEO title (about 50–60 characters), meta description (about 140–160 characters) and share image.

**Page design.** Fonts and colours for this page only. Leave a field empty to use the site-wide theme.

Changes are live as soon as you press **Save page**. The browser warns you if you leave with unsaved changes.

## Theme (fonts and colours)

Admin > Theme sets the design for the whole website: font, weight, desktop and mobile size, and colour for body text, H1 to H6, the menu, top bar, eyebrow labels, buttons and footer; brand, header, banner, button and footer colours; and button corners. Leave a field on Default or empty to keep the original design. **Reset to original design** clears every theme setting.

## Menus and header

Admin > Menus & header edits the header logo and its height, the header menu links (text, link, open in new tab, order), the header button, the top bar (show or hide, and its text), the two footer link columns with their titles, and the footer bottom line. A link can be a page address (`about-us`), a section on a page (`food-waste-collection#request`) or a full web address.

## Media library

- Upload JPG, PNG or WebP images up to 5 MB each. Several can be uploaded at once.
- Always fill in the **alt text**: a short description of the picture, for visually impaired visitors and for Google.
- Large images are resized automatically, and a WebP copy is made for faster loading.
- Deleting an image removes it from any page or post that used it.

## Blog (Knowledge Centre)

- **Blog posts → New post**: title, URL slug (filled in from the title), excerpt, content, category, featured image, SEO title and description.
- The banner and closing section of the Knowledge Centre page itself are edited under Pages > Knowledge Centre.
- Content is HTML. Allowed tags are listed under the box; anything else (scripts, styles, embedded frames) is removed when you save. Use `<h2>` for section headings, not `<h1>`.
- **Status**: Draft (not public), Published, or Unpublished (taken down). A future publish date schedules the post.
- Only people with the publish permission can publish or unpublish. Others save drafts for them to review.
- **Blog categories**: add, rename or delete. Posts in a deleted category become uncategorised.

## Settings

Settings has a tab list on the left; each tab has its own card and its own Save button, and saving one tab never touches the others.

- **General**: company name, tagline, legal name.
- **Contact & social**: phone, WhatsApp number and message, public email, address, service areas, social media links.
- **SEO & tracking**: default share image, Google Analytics and Tag Manager IDs.
- **Email (SMTP)**: the mail server used to send notifications.
- **Notifications**: who receives new enquiries and security alerts.
- **Live chat**: switch the website chat on or off and its texts.
- **Security**: the firewall, automatic blocking and the admin IP list (see Security Center below).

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

**Two-factor sign-in** (My profile > Two-factor sign-in, or the user menu): scan the QR code with an authenticator app (Google Authenticator, Microsoft Authenticator, Authy), type the 6-digit code, and save the 8 recovery codes somewhere safe. After that, signing in needs your password and a code from the app. Each recovery code works once if you lose your phone. Recommended for every super admin.

## Security Center (super admin only)

- **Overview**: attacks and blocks in the last 24 hours and 7 days, a 14-day chart, top attacking IPs and a posture checklist. **Run check** sends test attacks to your own site and confirms they are blocked.
- **Attack log**: every blocked or logged request (SQL injection, script injection, scanners, failed sign-ins, spam form posts, rate-limit hits, bad uploads), filterable and exportable to CSV. Visitor data is shown as plain text and never run.
- **Blocked IPs & rules**: IPs blocked automatically or by hand, with unblock and extend; allow rules (never blocked, still logged) and deny rules.
- **Email log**: every notification email the site tried to send, with sent / failed / skipped (SMTP not set up) and the error. Email bodies are not stored.
- **Settings > Security**: firewall on/off and mode (block, or monitor only), how many high-risk or total attacks within how many minutes trigger an automatic block, block lengths, the admin IP list, and how long the log is kept. The admin IP list cannot be saved unless it includes the IP you are using, so you cannot lock yourself out.
