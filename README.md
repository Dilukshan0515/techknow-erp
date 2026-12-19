# TechKnow PC Build ERP

A web-based ERP system for a PC shop, built with Laravel, MySQL, Bootstrap and JavaScript. It manages customers, products, inventory, custom PC builds with a compatibility checker, sales orders, purchases, invoices with PDF export, payments, reports and role-based access.

**Status:** Release candidate

## Features

- Dashboard with live KPIs, low-stock alerts, payments due and staff notes
- Customers, suppliers, products and categories
- Inventory with a full stock history (every change is recorded)
- PC build configurator with live price and compatibility checking (socket, RAM type, case size, PSU power)
- Sales orders, invoices, partial payments and PDF invoices
- Purchase orders with partial receiving into stock
- Reports with charts and CSV export
- Users, custom roles and permissions, system settings and an audit trail

## Tech stack

Laravel 12, PHP 8.2, MySQL 8, Bootstrap 5, Vite, Chart.js, spatie/laravel-permission, barryvdh/laravel-dompdf

## Local setup

Requirements: PHP 8.2+, Composer, Node.js 18+, MySQL, Git.

```bash
git clone https://github.com/Dilukshan0515/techknow-erp.git
cd techknow-erp
composer install
copy .env.example .env
php artisan key:generate
```

Create an empty MySQL database named `techknow_erp`, check the `DB_*` values in `.env`, then:

```bash
php artisan migrate --seed
php artisan db:seed --class=SampleDataSeeder
npm install
npm run dev
php artisan serve
```

Open http://127.0.0.1:8000

The seeders create a development admin account. See `database/seeders/DatabaseSeeder.php`, and change the password before any real deployment.

## Useful commands

```bash
php artisan erp:check     # verifies modules, routes, views and data integrity
php artisan test          # runs the automated tests
```

## Roles

Admin, Manager, Sales Staff, Storekeeper, Technician, plus custom roles created in the app.

## Roadmap

- Automated tests and CI/CD (GitHub Actions)
- Deployment
- Customer order tracking page
- Warranty and RMA tracking
- Barcode scanning for stock receiving