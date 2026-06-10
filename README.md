# Fable Billing

Automated billing panel for digital services (game servers via Pterodactyl), inspired by WemX but rebuilt from scratch — modern stack, neo-brutalist UI.

**Stack:** Laravel 13 · Livewire 4 (single-file components) · Tailwind CSS 4 · SQLite (default)

## Features

- **Store & checkout** — categorized packages, multiple billing cycles (monthly → annual, one-time), setup fees, stock limits.
- **Order lifecycle** — pay → auto-provision → active → overdue → suspend → terminate, fully automated via a daily scheduler (`fable:billing-run`).
- **Pterodactyl provisioning** — real Application API driver: auto-creates panel users, deploys servers from egg config (limits, locations, env overrides), suspend/unsuspend/delete. Pluggable `ServiceDriver` interface for other backends.
- **Wallet & payments** — internal balance with ledger, manual deposit requests with admin approval. Gateway architecture is pluggable; external gateways can be added later.
- **Admin panel** — dashboard with revenue/failed-provision visibility, CRUD for categories/packages (incl. full Pterodactyl deployment config), order management (suspend/terminate/retry), invoice management, deposit approvals, user management with balance adjustment, settings with encrypted API key storage + connection test.

## Quick start

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # already done in this checkout
php artisan migrate:fresh --seed
php artisan serve
```

Seeded accounts:

| Role   | Email             | Password   |
|--------|-------------------|------------|
| Admin  | admin@fable.test  | `password` |
| Client | client@fable.test | `password` (wallet: Rp 500.000) |

## Production notes

- Run the scheduler: `* * * * * php /path/to/artisan schedule:run` (billing tick runs daily at 02:00).
- Configure Pterodactyl in **Admin → Settings**: panel URL + Application API key (stored encrypted). Then set real nest/egg/location IDs per package in **Admin → Packages → Edit**.
- Billing parameters (currency, renewal lead days, grace period, terminate-after days) are editable in Admin → Settings.
- Default DB is SQLite; switch `DB_CONNECTION` in `.env` for MySQL.

## Architecture

```
app/
├── Enums/                  BillingCycle, OrderStatus, InvoiceStatus, DepositStatus
├── Models/                 User, Category, Package, PackagePrice, Order, Invoice,
│                           Transaction, Deposit, Setting (encrypted keys + cache)
├── Services/
│   ├── Billing/            BillingService (checkout, pay, provision, renew, run),
│   │                       WalletService (locked balance mutations + ledger)
│   └── Provisioning/       ServiceDriver interface, DriverManager,
│                           Pterodactyl/ (API client + driver)
├── Console/Commands/       fable:billing-run
resources/views/
├── layouts/                app / admin / guest (brutalist shells)
├── pages/                  client area (Livewire SFC)
└── admin/                  admin area (Livewire SFC)
```

Order lifecycle: `pending → (invoice paid) → provisioning → active → suspended → terminated`, with `failed` (retryable by admin) and `cancelled` branches.

## Tests

```bash
php artisan test
```

Covers the full billing flow (checkout, balance payment, provisioning incl. failure path, renewal issuing/idempotency, suspend/terminate scheduling, ledger integrity) plus render smoke tests for every client and admin page.
