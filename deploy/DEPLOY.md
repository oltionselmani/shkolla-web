# Putting the site online for free (InfinityFree)

This guide puts the school platform on a free PHP + MySQL host with a free address such as
`gjimnazikuvendilezhes.infinityfree.io`. It takes about 30 minutes.

> **Before you start**
> - **Use demo data only.** Never import the real database (real students, grades, parents) to a public site.
> - **The name.** "Gjimnazi Kuvendi i Lezhës" is a real school. Ask the school for permission before you
>   publish a site or buy a domain under its name. Until then, a neutral name such as
>   `shkolla-demo-ubt` is safer.
> - **A `.com` domain is not free.** It costs roughly $10–15 per year. The free option is a subdomain
>   (`something.infinityfree.io`, `something.rf.gd`, …). See "Custom domain" at the end.

## What you need

| File | Where it comes from |
| --- | --- |
| `kuvendi-lezhes-htdocs.zip` | the site files (made by `bash deploy/build.sh`, or the copy you were sent) |
| `deploy/schema.sql` | creates the empty tables |
| `deploy/demo_data.sql` | fictional demo users, students and grades (made by `php deploy/generate_demo_data.php > deploy/demo_data.sql`, or the copy you were sent) |
| FileZilla | free FTP program: <https://filezilla-project.org/> |

## 1. Create the hosting account

1. Go to <https://www.infinityfree.com/> and sign up (email + password, no card needed).
2. Click **Create Account** (a hosting account).
3. Choose **free subdomain**, type a name (for example `shkolla-demo-ubt`) and pick one of the free
   extensions the page offers. Finish the wizard.
4. Open the new account. In **Account details** note:
   - **FTP hostname**, **FTP username**, **FTP password** (the account password)
   - the **MySQL hostname** (looks like `sqlNNN.infinityfree.com`)

## 2. Create the database and import the tables

1. In the account panel open **MySQL Databases**, create a database (any name, e.g. `kuvendi`).
   The full name will look like `if0_12345678_kuvendi`. Note the full **database name** and the **MySQL username**.
   The MySQL password is the same as the hosting account password.
2. Click **phpMyAdmin** next to the database.
3. **Import** → choose `schema.sql` → **Go**. You should see 8 tables.
4. **Import** again → choose `demo_data.sql` → **Go**.

## 3. Upload the files

1. Unzip `kuvendi-lezhes-htdocs.zip` on your computer.
2. Open FileZilla, connect with the FTP hostname, username and password (port 21).
3. On the server side open the **`htdocs`** folder. Delete the default `index2.html` if it is there.
4. Drag **the contents** of the unzipped folder (the `index.php` file, `admin/`, `classes/`, `config/`, …)
   into `htdocs`. Not the folder itself: `htdocs/index.php` must exist.

> InfinityFree does not unzip archives on the server, and every file must be under 10 MB.
> The package is already prepared for that (the 13 MB background image is shrunk).

## 4. Tell the site where the database is

1. In your computer's copy, open `config/config.example.php`, save a copy as **`config/config.local.php`**.
2. Fill it in with the values from steps 1–2:

```php
return [
    'BASE_URL' => 'https://shkolla-demo-ubt.infinityfree.io/',   // your address, with / at the end
    'DB_HOST'  => 'sqlNNN.infinityfree.com',
    'DB_PORT'  => 3306,
    'DB_USER'  => 'if0_12345678',
    'DB_PASS'  => 'your hosting account password',
    'DB_NAME'  => 'if0_12345678_kuvendi',
    'MAIL_USER' => '',      // leave empty in the demo: approval emails are skipped
    'MAIL_PASS' => '',
    'APP_DEBUG' => false,
];
```

3. Upload `config/config.local.php` into `htdocs/config/` with FileZilla.
   This file holds passwords. It is never committed to git.

If the address opens with `http://` only, use `http://` in `BASE_URL`. If you later enable the free
SSL certificate in the panel, switch `BASE_URL` to `https://`.

## 5. Test

Open the address in your browser (a new account can take a few minutes, up to a day for DNS).

- Home page, news, biographies and the application form load.
- Log in with each demo account (emails and passwords are printed when `demo_data.sql` is generated):
  admin, prof1 (homeroom teacher of class 12/1), prind1 (parent of two students), publisher, member.
- As **prind1**, open a child's grades, then change the `id=` in the address to another number:
  you must see "Nxënësi nuk u gjet." (that is the privacy fix working).
- Open `https://YOUR-ADDRESS/config/config.local.php`: you must get **403 Forbidden**.

**Change the admin password** right after the first login (Profile → password), because the demo
passwords were shared.

## 6. Email (optional)

Approving or rejecting an application sends an email only when `MAIL_USER` / `MAIL_PASS` are set.
For Gmail you need a Google **App Password** (Google Account → Security → 2-Step Verification → App passwords).
Create a **new** one. The old one that was committed in `classes/Aplikimet.php` must be **revoked**:
it is still visible in the git history of the public repository.
InfinityFree only allows outgoing SMTP on port 587, which is what the code uses.

## Custom domain (paid, optional)

1. Get the school's written OK to use its name.
2. Buy the domain at any registrar (Namecheap, Porkbun, Cloudflare, …), roughly $10–15 per year for `.com`.
3. In InfinityFree: **Addon Domains / Create Account → custom domain**, it shows two nameservers
   (`ns1.byet.org`, `ns2.byet.org` or similar). Put those nameservers in the registrar's DNS settings.
4. After DNS updates (minutes to 48 hours), set `BASE_URL` in `config.local.php` to the new domain.

## Troubleshooting

| What you see | Fix |
| --- | --- |
| "Lidhja me databazë dështoi" | wrong `DB_HOST` / `DB_USER` / `DB_PASS` / `DB_NAME` in `config.local.php` |
| Page without styles, or links go to `localhost` | `BASE_URL` is wrong or missing the final `/` |
| Login works, then you're logged out at once | `BASE_URL` uses `https://` but you opened the site with `http://` (or the reverse) |
| 500 error everywhere | set `'APP_DEBUG' => true` for a minute to see the PHP error, then set it back to `false` |
| Uploaded photo is rejected | only JPG, PNG, GIF, WEBP; max 2–5 MB |
