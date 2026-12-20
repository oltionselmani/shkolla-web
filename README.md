# shkolla-web (Kuvendi i Lezhës)

Web application for a school site, built with plain PHP 8 + MySQL on a XAMPP stack.
Visitors can read publications and staff biographies and submit applications; logged-in
users get role-specific dashboards.

## Roles

| Role | Area | What it does |
| --- | --- | --- |
| Admin | `admin/` | Dashboard, user/profile management |
| Teacher (`prof`) | `prof/` | Grades (`notat`), student lists, reviewing and approving/rejecting applications for the natyror and shoqëror tracks |
| Parent (`prind`) | `prind/` | Registers students, submits applications, views grades and reports |
| Publisher | `publikimet/` | Creates and deletes publications and biographies |
| Public | `public/`, `index.php` | Public pages: news, biographies, contact, application form |

Authentication lives in `llogaria/` (login, signup, logout).

## Layout

```
classes/     Database, User, Nxenesi, Aplikimet, Publikimet, Drejtimet + PHPMailer
config/      config.php + bootstrap.php (settings, session, auth helpers); config.local.php (git-ignored secrets)
deploy/      schema.sql, demo data generator, build script, DEPLOY.md
css/  img/    static assets
header.php   footer.php   index.php
z-panevojshme/  scratch/older versions, not wired into the site
```

## Setup (XAMPP)

1. Copy the project into `htdocs/` under XAMPP and start Apache + MySQL.
2. Create a MySQL database named `kuvendi-lezhes` (utf8mb4) and import `deploy/schema.sql`.
   For test data, run `php deploy/generate_demo_data.php > deploy/demo_data.sql` and import it too.
3. Connection settings default to XAMPP (`root`, empty password, database `kuvendi-lezhes`).
   To change them, copy `config/config.example.php` to `config/config.local.php` and edit it.
   `config.local.php` is git-ignored: database and email passwords never go into git.
4. Set `BASE_URL` in `config/config.local.php` if the folder name differs
   (default `http://localhost/kuvendi-lezhes/`).
5. Open the site at the URL set in `BASE_URL`.

Outgoing mail uses PHPMailer over Gmail SMTP. Put the account and an App Password in
`MAIL_USER` / `MAIL_PASS` in `config/config.local.php`; with them empty, no email is sent.

## Putting it online

See [deploy/DEPLOY.md](deploy/DEPLOY.md) (free hosting on InfinityFree, demo data only).

## Security notes

- Every page checks the role of the logged-in user (`require_role()` in `config/bootstrap.php`).
- Parents see only their own children; teachers see and grade only their homeroom class.
- All SQL uses prepared statements.
- Uploads are checked by their real content (JPG/PNG/GIF/WEBP only) and get random names;
  `.htaccess` files stop scripts from running in upload folders.
- Application documents (birth certificate, report card) are not publicly reachable; teachers open
  them through `prof/dokument.php`.
- Delete/approve/reject links carry a CSRF token.

## Note

`kuvendi-lezhes/` inside the project root is an older full copy of the site, kept for
reference. The live code is the one at the root.
