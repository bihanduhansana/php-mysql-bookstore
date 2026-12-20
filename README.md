# NBOOKS

An online bookstore built with plain PHP and MySQL. Customers browse, search, filter and sort books, fill a cart (even before logging in), and pay cash on delivery. An admin panel manages books, categories, orders and customers.

![Home page](docs/screenshots/01-home.png)

| Catalogue with filters | Product page |
|---|---|
| ![Catalogue](docs/screenshots/03-filter-sort.png) | ![Product](docs/screenshots/04-product.png) |

| Checkout | My orders (with cancel) |
|---|---|
| ![Checkout](docs/screenshots/06-checkout.png) | ![Orders](docs/screenshots/07-my-orders.png) |

| Admin dashboard | Admin orders |
|---|---|
| ![Dashboard](docs/screenshots/11-admin-dashboard.png) | ![Admin orders](docs/screenshots/13-admin-orders.png) |

| Mobile home | Customer login |
|---|---|
| <img src="docs/screenshots/09-mobile-home.png" alt="Mobile home page" width="240"> | ![Login page](docs/screenshots/08-login.png) |

## Features

**Storefront**
- Search by title or author, filter by category, sort (title, newest, price) and page through results
- Guest cart stored in the session; it merges into the saved cart when the customer logs in or registers
- Checkout with delivery address and phone number, cash on delivery
- Customers can cancel their own pending orders; cancelled stock goes back on the shelf

**Admin panel**
- Dashboard with revenue, pending orders, low stock and top sellers
- Add, edit and delete books with a category and cover image
- Manage categories; update order status (cancelling restores stock automatically)

## Setup

You need PHP 8.0+ and MySQL or MariaDB. XAMPP, MAMP or Laragon all work.

1. **Copy the folder** into your web root so it is reachable at `http://localhost/nbooks` (for XAMPP: `C:\xampp\htdocs\nbooks`).
2. **Create the database.** In phpMyAdmin, import `database/schema.sql`, or from a terminal:
   ```
   mysql -u root -p < database/schema.sql
   ```
   Optional: load 30 demo books that use the cover images already in `uploads/`:
   ```
   mysql --default-character-set=utf8mb4 -u root -p nbooks_db < database/demo_books.sql
   ```
3. **Check `includes/config.php`.** Set `DB_USER`, `DB_PASS` and `BASE_URL` if yours differ from the defaults.

Open `http://localhost/nbooks`. The admin panel is at `http://localhost/nbooks/admin/login.php`.

**Default admin login:** `admin` / `password`. Change it after your first login.

**Upgrading an older database?** Run `database/migrate_existing.sql` once. It adds the new `orders.phone` column, enforces one cart row per book and repairs titles that were saved HTML-escaped by earlier versions.

Make sure the `uploads/` folder is writable by the web server.

## Project structure

```
index.php             storefront: search, filter, sort, pagination
customer/             product, cart, checkout, orders, login, register
admin/                dashboard, books, categories, orders, customers
includes/
  config.php          settings, database helpers, escaping, CSRF, uploads
  cart.php            guest + customer cart logic
  orders.php          placing, cancelling and status changes (transactions)
  head.php            shared <head>
  store_header.php    shared storefront header
  store_footer.php    shared storefront footer
assets/css/           store.css and admin.css (design tokens at the top)
database/             schema.sql, demo_books.sql, migrate_existing.sql
```

## How it works (notes for readers of the code)

- **Prepared statements.** All queries that take user input go through `db_all()`, `db_one()` and `db_exec()` in `config.php`, which bind values separately from the SQL. This prevents SQL injection. Sort columns come from a fixed whitelist, never from the URL.
- **Escape on output, not on input.** Text is stored exactly as typed. Every value printed into a page goes through `e()`, so `O'Reilly` and `Data & AI` display correctly and HTML typed into a form cannot run.
- **CSRF protection.** Every form that changes data includes `csrf_field()` and its handler starts with `csrf_check()`. Delete, remove and cancel actions are POST forms, never links.
- **Transactions.** `place_order()` and `set_order_status()` in `includes/orders.php` run inside `mysqli_begin_transaction`. Stock is taken with `UPDATE ... WHERE stock >= ?`, so two shoppers cannot buy the last copy, and a failed checkout rolls back completely.
- **Server-side stock checks.** The cart caps every quantity at the stock on the shelf, regardless of what the browser sends.
- **Sessions.** The session id is regenerated at login, and cookies are `HttpOnly` with `SameSite=Lax`.
- **Uploads.** Cover images are verified with `getimagesize()`, size-limited and given a generated file name.

## Ideas to extend it

Password reset by email, order confirmation emails, an admin audit log, rate limiting on login, and switching delivery fees by district.
