# Digital Library Management System — Combined Laravel 11 Project

This is a **single Laravel 11 project** with the Vue 3 frontend integrated under `resources/js`, the Laravel API under `routes/api.php`, and one MySQL connection configured through `.env`.

## Requirements
- PHP 8.2+
- Composer 2
- Node.js 20+ and npm
- MySQL 8+ (or MariaDB compatible with Laravel)

## 1. Install PHP dependencies
From this project root (the folder containing `artisan` and `composer.json`):

```bash
composer install
copy .env.example .env
php artisan key:generate
```

If PowerShell's `copy` command is unavailable, copy `.env.example` to `.env` using VS Code Explorer.

## 2. Configure MySQL
Create an empty database named `digital_library` in phpMyAdmin or MySQL Workbench. Set these values in `.env` to match your local MySQL account:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=digital_library
DB_USERNAME=root
DB_PASSWORD=
```

Do not share or commit your real `.env`.

## 3. Install frontend dependencies
```bash
npm install
```

## 4. Run database migrations
```bash
php artisan migrate
php artisan db:seed --class=LibrarySettingsSeeder
php artisan storage:link
```

The included library migration creates the library tables and extends Laravel's users table if needed. Review the migration before applying it to any database that already contains data. Do not use `migrate:fresh` on a database with data.

## 5. Start the combined application
Open two terminals in this same project folder.

Terminal 1:
```bash
php artisan serve
```

Terminal 2:
```bash
npm run dev
```

Open `http://127.0.0.1:8000`. The Vue app is served by Laravel at the same origin. Vite provides hot reload during development. For a production asset build, run `npm run build`.

## 6. Check the API
Open `http://127.0.0.1:8000/api/health`. Expected response:
```json
{"status":"ok","service":"Digital Library API"}
```

## 7. Create an admin account
Register a normal account from the app. Then run:

```bash
php artisan tinker
```

At the Tinker prompt:
```php
$user = App\Models\User::where('email', 'your-email@example.com')->firstOrFail();
$user->role = 'admin';
$user->save();
```
Use your registered email. Exit with `exit`.

## Integration status and honest limitations
The Vue UI pages, Laravel models/controllers/API routes, migration, settings seeder, and SPA mount are placed in one Laravel project. The existing frontend already calls the API for authentication, role checks, book browsing, borrowing requests, and payment submission. Several admin/member dashboard and management views are still demo/UI views and need their forms and tables connected to the provided API methods. This package has not been run end-to-end against your local PHP/MySQL environment, so complete runtime success is not claimed.

If an error occurs, send the full terminal error and the command you ran.
