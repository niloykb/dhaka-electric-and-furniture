# Dhaka Electric & Furniture

A shop management system for one owner running three shops with two employees each. All shops share one database, but each shop keeps its own stock count. Employees are linked to a shop and only see that shop's data. The owner sees and manages everything.

Built with **Laravel 13**, **Filament 5** (admin panel) and **Filament Shield** (roles and permissions). It's a university project.

## Features

| Area | What it does |
|---|---|
| Shops & employees | Owner creates shops and employee accounts, assigns employees to a shop, sets each employee's discount limit, and can deactivate accounts |
| Roles & permissions | `owner` can do everything. `employee` gets a default set of permissions, and the owner can grant extra permissions per employee |
| Products & stock | Products are shared by all shops, and each shop has its own stock count. Only the owner can change prices. Low-stock alerts |
| Sales | Cart with several products, customer quick-add, live totals, printable 80mm receipt slip |
| Discounts | A discount within the seller's limit goes through at once. A bigger discount waits for the owner's approval |
| Coupons | Owner creates coupons (fixed or percent, cap, minimum purchase, usage limit, expiry). Coupons don't count against the seller's limit |
| EMI | Owner sets EMI plans (months, flat interest, minimum down payment). EMI sales create a monthly instalment schedule |
| Payments | Collect EMI instalments and dues, choosing cash, bKash, Nagad, card or bank. Partial or due cash sales need the `ManageDue:Sale` permission |
| Returns & exchanges | Employees request a return or exchange, and the owner approves it. Stock and any refund or extra payment are adjusted automatically |
| Notifications | The bell icon shows approval requests to the owner and decisions to the employee |
| Reports | Dashboard (sales, cash collected, dues, stock value, seller report, low stock), a printable cash & sales report, and tables that group by day, seller or shop with totals |

## Requirements

- PHP 8.4.1 or newer with the `pdo_sqlite`, `intl`, `mbstring` and `zip` extensions
- Composer 2
- Git

Node.js is **not** needed, because Filament ships its own CSS and JavaScript.

## Setup

```bash
git clone git@github.com:niloykb/dhaka-electric-and-furniture.git
cd dhaka-electric-and-furniture

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
php artisan shield:generate --all --panel=admin --option=permissions --no-interaction

php artisan serve
```

Open **http://127.0.0.1:8000/admin** and log in with one of the demo accounts below.

What the setup commands do:
- `touch database/database.sqlite` creates the empty SQLite database file, which isn't stored in Git. On Windows, run `type nul > database\database.sqlite` instead.
- `migrate --seed` creates the tables and loads the demo data.
- `shield:generate` lists every permission on the **Roles** page. The app works without it, but the owner then can't see every permission there to tick.

### Using MySQL instead of SQLite (optional)

Create an empty database, then change these lines in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dhaka_electric
DB_USERNAME=root
DB_PASSWORD=
```

Then run `php artisan migrate --seed` and the `shield:generate` command again. Skip the `touch` step.

## Demo logins

The password for every account is **`password`**.

| Role | Email | Shop | Discount limit |
|---|---|---|---|
| Owner | `owner@dhaka.test` | All shops | No limit |
| Employee 1 | `employee1@dhaka.test` | Shop 1 | ৳500 |
| Employee 2 | `employee2@dhaka.test` | Shop 1 | ৳500 |
| Employee 3 | `employee3@dhaka.test` | Shop 2 | ৳500 |
| Employee 4 | `employee4@dhaka.test` | Shop 2 | ৳500 |
| Employee 5 | `employee5@dhaka.test` | Shop 3 | ৳500 |
| Employee 6 | `employee6@dhaka.test` | Shop 3 | ৳500 |

The demo data also includes:
- 8 products (electric and furniture) with random stock in each shop
- 3 EMI plans:
  - 3 months, 0% interest, 30% down payment
  - 6 months, 5% interest, 20% down payment
  - 12 months, 10% interest, 20% down payment
- 2 coupons:
  - `WELCOME500`: ৳500 off purchases of ৳5,000 or more
  - `EID10`: 10% off purchases of ৳10,000 or more, up to ৳3,000

To start over with clean demo data (this **deletes everything** in the database):

```bash
php artisan migrate:fresh --seed
php artisan shield:generate --all --panel=admin --option=permissions --no-interaction
```

## Things to try

1. **Approval flow:** log in as `employee1`, make a sale with a ৳1,000 discount, then log in as `owner`. The sale shows in the bell and with a badge on **Sales**. Approve or reject it.
2. **Shop isolation:** log in as `employee3` (Shop 2). The Stocks, Sales and Payments pages only show Shop 2, and opening a Shop 1 sale by its link gives *404 Not Found*.
3. **EMI:** make an EMI sale on the TV with the 6-month plan, then use **Collect EMI payment** on the sale page.
4. **Return or exchange:** on a completed cash sale, click **Return / exchange**. As an employee it goes to the owner for approval. As the owner it's processed immediately.
5. **Reports:** on the Dashboard, pick a date range (and a shop, as the owner), then click **Print report**.

## Who can do what

| Action | Employee | Owner |
|---|---|---|
| Create sales, print slips, cash and EMI sales | ✓ | ✓ |
| Discount within own limit | ✓ | ✓ (no limit) |
| Discount above limit | Request only | Approves |
| Add or update stock | Own shop | All shops |
| Add, edit or delete products | Only if granted | ✓ |
| Change prices, EMI plans, coupons, discount limits | ✗ | ✓ |
| Record EMI payments | ✓ | ✓ |
| Partial and due payments | Only if granted `ManageDue:Sale` | ✓ |
| Returns and exchanges | Request only | Approves |
| Employees, shops, roles | ✗ | ✓ |
| Reports | Own shop | All shops or one shop |

To give one employee an extra permission, the owner goes to **Employees**, edits the employee and uses **Extra permissions**. To change permissions for every employee, use **Roles → employee**.

## Running the tests

```bash
php artisan test
```

The tests run on an in-memory SQLite database, so your data isn't touched. They cover sales, discount approval, coupons, EMI, returns and exchanges, reports, shop isolation and page access for each role.

## Where things are

| Path | Contents |
|---|---|
| `app/Actions/` | Business logic: `PlaceSale`, `CollectPayment`, `ProcessReturn` |
| `app/Models/Concerns/BelongsToShop.php` | The "own shop only" rule for employees |
| `app/Support/ShopReport.php` | All report queries (dashboard, printed report) |
| `app/Filament/Resources/` | Admin screens (forms, tables, pages) |
| `app/Filament/Pages/Dashboard.php`, `app/Filament/Widgets/` | Dashboard and its widgets |
| `resources/views/sales/slip.blade.php` | Printable sale slip |
| `resources/views/reports/print.blade.php` | Printable cash & sales report |
| `database/seeders/DatabaseSeeder.php` | Demo data and default employee permissions |
| `tests/Feature/` | Feature tests |

## Notes and limits

- The timezone is `Asia/Dhaka`. You can change it with `APP_TIMEZONE` in `.env`.
- Only completed, fully paid **cash** sales can be returned or exchanged. EMI and partially paid sales can't.
- A refund is recorded as a negative payment, so cash totals in the reports are always net of refunds.
