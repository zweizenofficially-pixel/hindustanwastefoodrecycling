# Deployment guide

The live site (https://hindustanwastefoodrecycling.com, Hostinger) runs commit `e4948a0` of this project (checked on 26 December 2026 by comparing its CSS and JavaScript). This guide updates it to commit `a9a9a59`: slider, gallery page, new texts, SEO and articles.

The live database is the master copy. It holds the real phone number, admin accounts and enquiries. **Never import the local database into the live site.**

Below, `APP` is the live folder that contains `app/`, `public/` and `spark`.

## Before you start

- Confirm that the Pollution Control Board wording is correct. The new texts say the company holds the relevant certification/authorisation.
- Have hPanel access. Step 4 needs SSH, which is off by default (hPanel > SSH Access) and not part of the Single plan.
- Choose a quiet hour. Allow about 30 minutes.

## 1. Back up (do not skip)

1. hPanel > Databases > phpMyAdmin > the site's database > Export > SQL. Download the file and check that it is not empty.
2. hPanel > File Manager: compress `APP` (including `.env` and `public/uploads`) to a zip outside the public folder and download it.
3. Keep both files on your PC. They contain passwords and customer data, so do not share them or put them on GitHub.

## 2. Upload the files

1. Upload `hwfr-update-a9a9a59.zip` to `APP` and extract it there, replacing existing files.
2. Delete the zip from the server.

The zip contains only changed files from `app/` and `public/`. It has no `.env`, uploads, tests or documents, and `vendor/` did not change. `public/.htaccess` is left out in case the live copy was adjusted; its only change was `max_input_vars`, which `public/.user.ini` also sets.

## 3. Choose what happens to the home page

The update never overwrites a page that was edited in the live admin. The live home page was edited, so by default it stays as it is, **without the slider**.

To replace it with the new home page, run this once in phpMyAdmin, after the backup and before step 4:

```sql
UPDATE website_pages SET sections_json = NULL, h1 = 'Food Waste Recycling & Collection in Kolkata' WHERE slug = 'home';
```

It should report 1 row changed. The home page looks empty until step 4 is done, so go straight on.

## 4. Update the content

Over SSH, in `APP`:

```bash
php spark migrate:status
php spark migrate
php spark cache:clear
```

`migrate:status` should show only `RefreshSiteContent` as not yet run. If it shows more, stop and check first.

## 5. Check

- Home (slider), `/gallery`, `/knowledge-centre` (4 articles) and every menu page open.
- Phone, WhatsApp and email are still the live ones.
- Send one test enquiry from each form, find it in the admin, then mark it as a test.
- Sign in to the admin, open the home page editor and save it unchanged.
- `/.env` is refused (403 or 404), and a wrong address shows the 404 page without technical details.
- hPanel > clear the website cache/CDN if old styles are still shown.

## Roll back

1. phpMyAdmin: export the database again first if new enquiries arrived after the update, so they can be added back.
2. Import the SQL backup from step 1.
3. Extract the files backup over `APP`.
4. `php spark cache:clear`

`php spark migrate:rollback` does not bring the old texts back; only the database backup does.

## New installation (another server)

1. Upload the project, run `composer install --no-dev --optimize-autoloader`, and point the document root at `public/`.
2. Copy `env` to `.env` and set `CI_ENVIRONMENT = production`, `app.baseURL`, `app.forceGlobalSecureRequests = true`, the database login, and a new key with `php spark key:generate`.
3. Make `writable/` and `public/uploads/` writable by PHP.
4. `php spark migrate`, `php spark db:seed DatabaseSeeder`, then set `admin.email` in `.env` and run `php spark db:seed AdminSeeder`.
5. Enter SMTP, Analytics and company details in the admin.

## Regular care

- Download a database export every week and before every update.
- Read `writable/logs/` after an update and when something fails.

## Open point

`https://www.hindustanwastefoodrecycling.com` opens the site without redirecting to the address without `www`. Set one preferred address in hPanel so search engines see one site.
