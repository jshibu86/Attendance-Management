# Laravel 9 Employee Attendance & Leave Management System

This is a Laravel 9 / PHP 8.x / MySQL app for employee attendance, shifts, leave requests, short permission requests, role-based access, Excel exports, and ApexCharts analytics.

## Stack

- Laravel 9 with Breeze Blade auth
- MySQL
- spatie/laravel-permission
- maatwebsite/excel
- Bootstrap 5, jQuery, Alpine.js, Select2, SweetAlert2, Font Awesome 5, Boxicons
- ApexCharts
- Laravel Mix

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `attendance_cms`, then update `.env` if your credentials differ.

```bash
php artisan migrate --seed
npm install
npm run dev
php artisan serve
```

## Default login

- Email: `admin@example.com`
- Password: `password`

Seeded employee accounts use `employee1@example.com` through `employee20@example.com`, all with password `password`.

## Notes

The app follows the requested modular namespace convention under `app/cms/*`, with views under `resources/views/cms/*`. Spatie permission middleware protects route groups, and sidebar links render through `@can` checks.