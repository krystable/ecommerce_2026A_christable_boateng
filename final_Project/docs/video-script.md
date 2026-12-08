# Video walkthrough script (max 15 minutes)

**Rules from the brief:** keep the browser's **URL bar visible the whole time** (no full-screen browser, no cropping). Show the **live server**, not localhost, for the store and the payment. Upload the video as **public** or **unlisted** (YouTube) or with "anyone with the link" (Drive/OneDrive), and paste the link on the report cover.

**Before recording**
- Log out everywhere. Open the live site in one tab and the GitHub repo in a second tab.
- Open VS Code with the project, font size 16+.
- Have the Paystack test card ready: `4084 0840 8408 4081`, any future date, CVV `408`.
- Seasons: make sure one is Live (the seed has "Festive Cool-Down", 15% off air conditioners).
- Prepare a test customer account, or plan to register one on camera.
- Record at 1080p. Use a quiet room and a headset mic.

| Time | Section | Show | Say (key points) |
|------|---------|------|------------------|
| 0:00–0:45 | **Intro** | Live home page with the URL bar in view | Your name and ID. "This is an online store for Hisense Ghana, live at *[domain]*. It sells TVs, ACs, fridges and appliances with Mobile Money and card payment." Name the business problem: Hisense Ghana has a showroom and an online catalogue but no way to buy online. |
| 0:45–2:30 | **Storefront tour (strategic functions)** | Home: hero, season banner with countdown, deals rail. Mega-menu → Air Conditioners. Filter by brand/price, sort by "Biggest discount", search "55 inch". A product page | Explain the choices that serve the business plan: the season banner drives urgency, the deals rail and "You save" show value, there are category and brand filters, and the design is mobile-first because most Ghanaian shoppers browse on phones. Resize the window or use DevTools mobile view for 10 seconds to show the responsive layout. |
| 2:30–3:30 | **Customer account** | Register a new customer, then log out and log in. Add 2 items as a guest *before* logging in, then show the cart is kept after login | Passwords are hashed with `password_hash`, every form has a CSRF token, and there is login throttling. The guest cart merges into the account on login. |
| 3:30–6:00 | **Live payment** | Cart → change a quantity (no page reload) → Checkout → fill delivery (choose a region) → **Pay** → Paystack popup → test card → success → order receipt → My orders | Point at the URL bar on each page. Explain what happens on the server: Paystack returns a reference, the server calls Paystack `/transaction/verify` with the secret key, checks the amount equals the cart total and that the reference is new, and only then creates the order. That runs as one database transaction: order, order lines, payment, stock decrease and empty cart. Say that it's a Paystack test account, so no real money moves. |
| 6:00–8:30 | **Admin: strategic tools** | Log in as admin → Dashboard (revenue, low stock, sales by category). Orders → the order just placed → set it to "Processing". Products → filter a category → tick 3 products → apply 10% → storefront shows the discount → back → apply 20% to show it doesn't stack → Remove discount | The dashboard supports decisions (restocking, top categories). Bulk discounts always work from the list price, so 10% then 20% means 20% off, never 28%. |
| 8:30–10:00 | **Sales seasons** | Admin → Sales seasons → create "Black Friday", 25%, category TVs, starting now and ending in 3 days → storefront TVs show the season badge and price → Pause it → the price goes back | Seasons switch themselves on and off by date. If seasons overlap, the biggest discount wins. Shoppers pay whichever is lower: the product's own discount or the season price. |
| 10:00–12:30 | **Code: architecture and backend** | VS Code. Folder tree: `classes/`, `controllers/`, `actions/`, `views/`. Open in turn: `actions/process_payment_action.php` (verify flow), `controllers/OrderController.php` (`paystack_verify()` and the order transaction from line 58), `database/shoppn.sql` → the `product_prices` view, `classes/ProductClass.php` → `apply_discount` | Strict MVC: classes only run SQL, views only render HTML, actions only process input and redirect. The pricing rule lives in one database view, so listings, cart, checkout and orders can never disagree on a price. Point to the prepared statements (no SQL injection) and `e()` output escaping (no XSS). |
| 12:30–13:45 | **Security and testing** | Open `.htaccess`. In the browser, try `https://domain/core/db_cred.php` → **403**. While logged in as a customer, try `/views/admin/dashboard.php` → redirected. Try checkout with an empty cart. Open `error/error.log` | Server files, the SQL dump and logs are blocked, and secrets live in the git-ignored `config.local.php`. Mention what you tested (see report section 7): a declined payment, a tampered amount, a replayed reference, CSRF, and admin pages as a customer. |
| 13:45–14:30 | **Deployment** | GitHub repo page (public), README | Hosted on *[server]* with HTTPS. The repo has the full code plus `database/shoppn.sql`. Secrets are not in the repo. |
| 14:30–15:00 | **Close** | Home page | One sentence on what the business gains, and one on what you would add next (delivery tracking via SMS, live Paystack keys once Hisense approves). Thank the lecturer. |

**Tips**
- Rehearse once with a timer. If you run long, cut the code section first, never the payment.
- Use OBS (free) or the macOS screen recorder (Cmd + Shift + 5 → Record Entire Screen), not a cropped window.
- Keep the URL bar visible: don't use browser full-screen (Cmd + Ctrl + F) or presentation mode.
- After recording, reset prices: Admin → Products → tick all → Remove discount, and delete the demo season.
