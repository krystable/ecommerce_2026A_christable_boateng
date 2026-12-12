# Hisense Ghana Store

A PHP/MySQL e-commerce store built with strict MVC separation:

- `classes/` only runs SQL.
- `views/` only renders HTML.
- `actions/` only process input and redirect (or return JSON to `js/cart.js`).

## Setup (XAMPP)

1. Start MySQL in XAMPP, create an empty database called `hisense_shoppn`, and import `database/shoppn.sql` into it:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE IF NOT EXISTS hisense_shoppn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   /Applications/XAMPP/xamppfiles/bin/mysql -u root hisense_shoppn < database/shoppn.sql
   ```
2. Run the site in one of two ways:
   - **Built-in server:** `php -S 127.0.0.1:8000` from this folder, then open http://127.0.0.1:8000
   - **Apache:** copy or symlink this folder into `htdocs/`. URLs work from any sub-folder.
3. If your MySQL login isn't `root` with an empty password, edit `core/db_cred.php`.

## Test accounts (local only)

| Role     | Email                   | Password        |
|----------|-------------------------|-----------------|
| Admin    | `admin@hisense.test`    | `Admin@2026`    |
| Customer | `customer@hisense.test` | `Customer@2026` |

## Admin

Log in as `admin@hisense.test` / `Admin@2026`. You land on the **dashboard**, and the teal **Admin** button in the header always brings you back.

| Page | What you can do |
|------|-----------------|
| Dashboard | Revenue, orders, product, low-stock and customer counts; recent orders; products running low (with a Restock shortcut); sales by category; quick links to add a product, category or brand |
| Products | Search, filter by category/brand/low stock/on sale, sort; add, edit and delete products with image upload, price, optional "was" price, stock, description, keywords and "Top pick". **Bulk discount:** tick products (or tick all after filtering), enter a % and apply it, or remove discounts |
| Sales seasons | Create time-boxed sales (e.g. Black Friday) with a % off for the whole store, one category and/or one brand; edit, pause, switch on, end now or delete. Status (Live / Scheduled / Paused / Ended) updates on its own |
| Categories | Add, rename and delete categories (only when they have no products) |
| Brands | Add, rename and delete brands (only when they have no products) |
| Orders | See every order with delivery details and change its status (Paid, Processing, Out for delivery, Delivered, Cancelled) |

Customers cannot open any admin page or call any admin action; they are redirected to the store.

**How prices work.** A product's list price is its "was" price, or its price when it has none. A bulk discount takes the % off the list price and keeps the list price as "was", so applying 10% after 20% gives 10% off, never 28%. A live sales season also works from the list price, and shoppers pay whichever is lower: the product's own price or the season price (the biggest live season wins if two overlap). One shared query (`SQL_PRODUCT_PRICES` in `core/db_class.php`) does this sum, so listings, the cart, checkout and order records all use the same price. Season prices are rounded to whole cedis, and the live season shows in the top bar, on a home-page banner with a countdown, and on product cards and pages.

## Payments

- **No Paystack keys set (default):** a built-in test gateway (MTN MoMo, Telecel Cash, AT Money or card) lets you approve or decline a payment. No real money moves.
- **Paystack test keys added to `core/config.local.php`**: the real Paystack popup is used, and each transaction is verified server-side before the order is created.

## Look and content

- Design follows the official [hisense.com.gh](https://www.hisense.com.gh/) catalogue and a modern storefront layout: black sticky header with a category mega-menu, full-width hero carousel, "Deals of the week" rail with a countdown, bento promo tiles, tabbed best sellers and a mobile slide-out menu.
- The 61 product photos and the two hero banners come from hisense.com.gh. Prices are sample figures, because the official site shows most prices as "available in the showroom".
- Products can have an optional **was price** (`product_old_price`). The store then shows a discount badge, a strike-through price and "You save". The **On sale only** filter and **Biggest discount** sort use it.

## Features

- Product catalogue: search, category, brand and price filters, sorting and pagination.
- Cart for guests and logged-in customers. A guest cart is merged into the account at login. Quantity changes update without a page reload.
- Checkout with delivery details for all 16 regions of Ghana. Free delivery above GH₵ 3,000.
- Placing an order runs as one database transaction: order + order lines + payment + stock decrement + empty cart.
- Customer account: order history with receipts, edit profile with photo, change password, delete account.
- Admin: manage products (with image upload), categories and brands, and update order status.
- Security: PDO prepared statements, `password_hash`, CSRF tokens on every POST, output escaping, login throttling, upload type/size checks, and admin role checks.
- Errors are written to `error/error.log` and never shown to users.
