# GARRISOL

Internal ERP + CRM for specialty chemicals trading (Tamil Nadu).  
Stack: PHP 8.3 · Laravel 11 · MySQL 8 · Blade + Livewire 3 · Alpine · Tailwind · Spatie permission.

## Setup

```bash
cp .env.example .env          # set DB_* for MySQL 8
composer install
php artisan key:generate
php artisan migrate:fresh --seed
npm install && npm run build
php artisan serve
# optional: php artisan schedule:work   # expired batches + overdue invoices
```

Open http://127.0.0.1:8000

## Logins (after `migrate:fresh --seed`)

| Role | Email | Password | Lands on |
|------|-------|----------|----------|
| ADMIN | `admin@garrisol.in` | `admin123` | Command Overview |
| SALES_HEAD | `head@garrisol.in` | `password` | Command Overview |
| IN_HOUSE_SALES | `sales1@garrisol.in` / `sales2@…` | `password` | Field Portal |
| AGENT | `agent@garrisol.in` | `password` | Field Portal |
| INVENTORY | `inventory@garrisol.in` | `password` | OPS Inventory |
| ACCOUNTS | `accounts@garrisol.in` | `password` | OPS Accounts |

Demo data: 10 customers, 10 products, 15 batches (3 near expiry), 25 orders, ~30 invoices, ~20 receipts, 40 visits, targets for sales1/sales2.

## Golden path (≈5 minutes)

End-to-end story: **lead → approval → order → dispatch → invoice → payment → notification**.

1. **Login** as `agent@garrisol.in` / `password` → Portal.
2. **New lead** (quick action → onboarding) — company name, GSTIN `33AAAAA0000A1Z5`, credit limit ₹2,00,000, term 30 days → submit for approval.
3. **Logout** → login `head@garrisol.in` → **Command → Approvals** → Approve L1.
4. **Logout** → login `admin@garrisol.in` / `admin123` → Approvals → Approve L2 → customer created.
5. **Logout** → `agent@…` → **Orders → New** — pick the new customer, add a CHEM line at standard rate → Place.
   - If rate is below floor/effective → status `PENDING_APPROVAL` (price variance). Approve as Head/Admin, then continue.
6. **Logout** → `inventory@…` (or Admin) → **OPS → Dispatch** → open the APPROVED SO → FEFO allocate → Post dispatch.
7. **Accounts / Admin** → **Invoices → Create from dispatch** → tax invoice number from series.
8. **Accounts** → **Payment Receipts** → record receipt, allocate to the invoice → save.
9. **Agent portal** → **Notifications** — “Payment received…” deep-links to the invoice.

Optional: Command **Overview** KPIs refresh (60s cache); **Set Targets** / **Performance** for sales1/sales2.

## Hardening

See [HARDENING.md](HARDENING.md) — endpoint × permission table, transaction locks, validation, audit, scheduler.

## Tests

```bash
php artisan test
```

Hardening suite (`tests/Feature/Hardening/HardeningSuiteTest.php`) covers:

- number-series uniqueness under contention (`lockForUpdate`)
- order price variance + credit breach controls
- payment allocation math
- agent 403 scoping
- batch oversell prevention on sequential/contended dispatch

> Pest could not be installed while Composer blocks the current Laravel lock for security advisories. The suite above is the same coverage in PHPUnit; migrate to Pest after `composer update laravel/framework`.

## Docs

- [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) — product spine & conventions
- [HARDENING.md](HARDENING.md) — production checklist
