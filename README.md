# Laravel Sales Performance Report Application

A mini Laravel application that generates and exports a sales performance report from a simulated database.

## Features

- **Product Order Summary Report** with date range filtering
- **Summary Cards** displaying:
  - Total number of orders
  - Total revenue
  - Average order value
  - Date range
- **Top 3 Best-Selling Products** list
- **Detailed Order Items Table** with all order information
- **Excel Export** functionality with formatted summary and detailed data

## Database Schema

The application uses the following tables:
- `customers` - Customer information (id, name, email, state)
- `categories` - Product categories (id, name)
- `products` - Product details (id, name, category_id, price)
- `orders` - Order information (id, customer_id, order_date, total_amount)
- `order_items` - Order line items (id, order_id, product_id, quantity, unit_price)

## Installation & Seeding

1. **Install dependencies**
```bash
composer install
```

2. **Copy and configure `.env`**
```bash
cp .env.example .env
php artisan key:generate
```
   - The repo ships with SQLite enabled by default (`DB_CONNECTION=sqlite`).  
   - If you prefer MySQL/Postgres, update the `.env` connection details before running the next step.

3. **Create database schema and seed sample data**
```bash
php artisan migrate:fresh --seed
```
   This single command wipes any existing tables, recreates the schema, and populates the database via `DatabaseSeeder`.

   The seeder will provision:
   - 5 categories (Electronics, Clothing, Books, Home & Garden, Sports)
   - 20 customers spread across random US states
   - 50 products (10 per category) with randomized pricing
   - 50 orders over the last 3 months, each with 1–5 order items and computed totals

4. **Re-run seeds later (optional)**
```bash
php artisan db:seed        # re-seed without dropping tables
php artisan migrate:fresh --seed   # reset everything and reseed
```

## Usage

1. Start the development server:
```bash
php artisan serve
```

2. Access the report page:
```
http://localhost:8000/report
```

3. Filter by date range using the date pickers and click "Filter"

4. Export to Excel by clicking the "Download Excel" button

## Routes

- `GET /report` - Display the report page
- `GET /report/export` - Export report to Excel (requires `start_date` and `end_date` query parameters)

## Performance Optimizations

- All queries use eager loading and joins to avoid N+1 query problems
- Summary metrics are calculated using separate optimized queries
- Detailed table uses a single joined query to fetch all required data
- Excel export uses optimized queries with proper indexing

## Technologies Used

- Laravel 12
- Maatwebsite Excel (Laravel Excel)
- SQLite (default, can be changed in .env)
- Bootstrap-inspired custom CSS

## Project Structure

- `app/Http/Controllers/ReportController.php` - Main controller handling report display and export
- `app/Exports/SalesReportExport.php` - Excel export class with formatting
- `app/Models/` - Eloquent models with relationships
- `database/migrations/` - Database migrations
- `database/seeders/DatabaseSeeder.php` - Database seeder with sample data
- `resources/views/report.blade.php` - Report view template
