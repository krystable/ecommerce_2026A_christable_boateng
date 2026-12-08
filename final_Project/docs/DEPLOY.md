# Deploying the Hisense Ghana Store

This guide puts the store on a live server with a domain, HTTPS and Paystack test payments. It works on any Apache + PHP 8.1+ + MySQL/MariaDB host: the Ashesi CS server, cPanel shared hosting, or a small VPS.

## 1. What you need

| Item | Notes |
|------|-------|
| Hosting | Apache with `mod_rewrite`, PHP 8.1 or newer with `pdo_mysql`, `fileinfo` and `curl`, and MySQL 5.7+ or MariaDB 10.4+ |
| Domain | Pick a name that reflects the business, e.g. `hisensegh-store.com` or `shophisense.com.gh`. A free subdomain from the host is fine as a fallback. Write it in the report (section 6) |
| HTTPS | Free Let's Encrypt certificate (cPanel → SSL/TLS Status → Run AutoSSL; on a VPS, `certbot --apache`) |
| Paystack | A free account at paystack.com with a **Ghana** business. Only the **test** keys are needed |

## 2. Upload the code

Upload the whole project folder into the web root (`public_html/`, `htdocs/` or a sub-folder such as `public_html/store/`). Sub-folders work, because every link is built from the script's own path.

- **cPanel:** zip the project, then File Manager → Upload → Extract.
- **Git:** `git clone https://github.com/<you>/hisense-store.git public_html/store`
- **SFTP:** drag the folder in with FileZilla.

Leave `docs/` and `database/` in place: the `.htaccess` files block them from the web.

## 3. Create the database

Most hosts don't let you run `CREATE DATABASE` from SQL, and they give the database a prefixed name (e.g. `cpuser_hisense`).

1. Create a database and a user in cPanel → MySQL Databases, or ask the server admin. Give the user **ALL PRIVILEGES** on that database; it needs `CREATE VIEW`.
2. Remove the first three SQL statements (create and select `hisense_shoppn`) so the import goes into *your* database:
   ```bash
   sed -e '/^CREATE DATABASE/,/^USE /d' database/shoppn.sql > shoppn_hosted.sql
   ```
3. Import `shoppn_hosted.sql`:
   - **phpMyAdmin:** select your database → Import → choose the file → Go.
   - **Command line:**
     ```bash
     mysql -h localhost -u DB_USER -p DB_NAME < shoppn_hosted.sql
     ```
4. Check it: you should see 9 tables and 2 views (`product_prices`, `product_season`).

On a server where you *do* have full rights (your own VPS), import `database/shoppn.sql` as it is.

## 4. Configure the server

Copy `core/config.local.example.php` to `core/config.local.php` on the server and fill it in:

```php
define('SERVER',   'localhost');
define('USERNAME', 'cpuser_hisense');   // the user from step 3
define('PASSWD',   '••••••••');
define('DATABASE', 'cpuser_hisense');   // the database from step 3
define('DB_PORT',  '3306');

define('PAYSTACK_PUBLIC_KEY', 'pk_test_…');
define('PAYSTACK_SECRET_KEY', 'sk_test_…');
```

`config.local.php` is git-ignored, so the password and secret key never reach GitHub.

Make the upload folders writable by PHP. On cPanel the defaults are usually fine; on a VPS run:

```bash
chown -R www-data:www-data images/products images/customers error
```

## 5. Paystack test keys

1. Sign up at paystack.com and choose Ghana.
2. Go to Settings → API Keys & Webhooks and copy the **Test Public Key** (`pk_test_…`) and **Test Secret Key** (`sk_test_…`) into `config.local.php`.
3. Leave the account in **Test mode**. No real money moves.

At checkout the Paystack popup opens. Use these test details:

| Method | Test details |
|--------|--------------|
| Card (success) | `4084 0840 8408 4081`, any future expiry, CVV `408` |
| Mobile Money | Choose MTN and use the test number Paystack shows in the popup; the next screen lets you approve the payment |

The server calls Paystack's `/transaction/verify` before it creates the order. It also checks that the amount paid matches the cart total and that the payment reference has not been used before.

If you leave both keys empty, the store uses its built-in test gateway instead, so the checkout can still be demonstrated.

## 6. Domain and HTTPS

1. Point the domain's **A record** at the server's IP, or add it as an Addon Domain in cPanel.
2. Issue the certificate (AutoSSL or `sudo certbot --apache -d yourdomain -d www.yourdomain`).
3. To force HTTPS, add these lines to the top of the root `.htaccess` inside `<IfModule mod_rewrite.c>`, after `RewriteEngine On`:
   ```apache
   RewriteCond %{HTTPS} off
   RewriteCond %{HTTP:X-Forwarded-Proto} !https
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
   ```

Once the site is on HTTPS, it sends secure session cookies and a `Strict-Transport-Security` header on its own (`is_https()` in `core/core.php`).

## 7. Admin access

The import creates the admin account `admin@hisense.test` / `Admin@2026`.

1. Log in and open **My account → Change password** straight away. The seed password is public in the repository.
2. To make another account an admin, register it on the site, then run:
   ```sql
   UPDATE customer SET user_role = 1 WHERE customer_email = 'their@email.com';
   ```
3. Put the admin login to share with the lecturer in the report (section 6), not in the code.

## 8. Final checks

- [ ] Home page, a category, a product page and search all load over `https://`.
- [ ] `https://yourdomain/core/db_cred.php`, `/database/shoppn.sql` and `/error/error.log` return **403 Forbidden**.
- [ ] Register, add to cart, check out, pay with the Paystack test card, and see the order under My orders.
- [ ] As admin, the order shows in Orders. A discount and a sales season change the store prices.
- [ ] An image upload works (Admin → Products → Edit → photo).
- [ ] `error/error.log` contains no new PHP errors.

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| "Something went wrong" on every page | Usually wrong database details in `config.local.php`. The exact reason is in `error/error.log` |
| `#1044 Access denied … CREATE DATABASE` during import | You imported the original file. Use `shoppn_hosted.sql` from step 3 |
| `#1142 CREATE VIEW command denied` | Give the database user ALL PRIVILEGES on the database |
| 500 error right after upload | The host may not allow `Options` in `.htaccess`. Remove the `Options -Indexes` line from `.htaccess` and `images/.htaccess` |
| Paystack popup says "Invalid key" | You pasted a live key or mixed up public/secret. Both must start with `pk_test_` / `sk_test_` |
| Images don't upload | `images/products` and `images/customers` must be writable by PHP |
