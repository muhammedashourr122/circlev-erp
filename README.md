# Shop ERP (inventory + accounting for the online shop)

Laravel 13 · Inertia 3 · React · Tailwind 4 · PostgreSQL. Single owner login, Arabic RTL UI. Runs on a Windows laptop in the warehouse; developed on macOS.

Design: [`docs/design.md`](docs/design.md). Laptop setup: [`docs/windows-setup.md`](docs/windows-setup.md).

## Develop
```bash
cp .env.example .env && php artisan key:generate
createdb shop && createdb shop_test     # PostgreSQL 16
composer install && npm install
php artisan migrate
php artisan shop:create-owner you@example.com
composer dev                            # or: php artisan serve + npm run dev
php artisan test
```

There is no public registration and no email password reset (the laptop is offline-first). Use `shop:create-owner` / `shop:reset-password` on the machine itself.

Secrets live only in `.env` on the machine; never commit it.
