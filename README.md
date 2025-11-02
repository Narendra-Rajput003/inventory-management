# Inventory Management — PHP Skills Test

This small app implements a simple inventory management front-end with AJAX and a Laravel API that stores data in XML.

## What I implemented
- Front-end form (Bootstrap) with fields: Product name, Quantity in stock, Price per item.
- AJAX-based submission and dynamic table update (using `public/js/main.js`, jQuery + Bootstrap).
- Server-side API implemented as a Laravel controller using XML storage at `storage/app/products.xml`.
- CRUD endpoints (`/api/products`) with validation.
- Edit and delete functionality from the UI.
- Total value per row (quantity * price) and a grand total row.
- Export endpoints: XML and CSV.

There is also a fallback `public/products.php` that uses JSON storage if you prefer to run the app without booting the full Laravel stack.

## File overview
- `public/index.html` — static front-end (for quick testing without Laravel). Also a Blade view is available at `resources/views/welcome.blade.php`.
- `public/js/main.js` — AJAX and UI logic.
- `public/css/style.css` — styles (uses Bootstrap + custom CSS).
- `public/products.php` — legacy fallback endpoint that stores data in `public/products.json` (keeps JSON-based implementation for quick tests).
- `app/Http/Controllers/ProductController.php` — Laravel controller using XML storage and validation.
- `routes/api.php` — registers API routes for products and export.
- `storage/app/products.xml` — XML storage file used by the controller.

## Requirements
- PHP (7.4+ recommended)
- Composer (for Laravel dependencies)
- If you want to run the Laravel app you should run the app's Composer install and use `php artisan serve`.

Note: If `php` is not available in your PATH on Windows, you can install PHP or use a packaged environment like XAMPP/WAMP or use WSL.

## Quick start — Laravel-backed API (recommended)
1. Open Windows PowerShell and change to the project root:

```powershell
cd 'C:\Users\LENOVO\Documents\inventory-management'
```

2. Install PHP dependencies (if not already installed):

```powershell
# install composer dependencies
composer install
```

3. Run the Laravel development server:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

4. Open the front-end in your browser:

http://127.0.0.1:8000/

The front-end will call the API at `/api/products` for CRUD operations.

## Quick test without Laravel (fallback)
If you don't want to run Laravel you can use the legacy `public/products.php` endpoint and the static `public/index.html`:

```powershell
cd 'C:\Users\LENOVO\Documents\inventory-management\public'
php -S 127.0.0.1:8000
# then open http://127.0.0.1:8000/index.html
```

Note: This also requires PHP available on your PATH. The `public/products.php` implementation uses `public/products.json` as storage.

## API Endpoints
- GET /api/products — list items (most recent first)
- POST /api/products — create item
  - body (JSON): { "product_name": "Name", "quantity": 5, "price": 2.5 }
- PUT /api/products/{id} — update item (JSON body with any of the fields above)
- DELETE /api/products/{id} — delete item
- GET /api/products/export/xml — download `products.xml`
- GET /api/products/export/csv — download CSV export

Validation errors return standard Laravel 422 responses with field errors.

## Testing with curl
- Create an item:

```powershell
curl -X POST "http://127.0.0.1:8000/api/products" -H "Content-Type: application/json" -d '{"product_name":"Widget","quantity":10,"price":1.25}'
```

- List items:

```powershell
curl "http://127.0.0.1:8000/api/products"
```

- Export CSV:

```powershell
curl "http://127.0.0.1:8000/api/products/export/csv" -o products.csv
```

## Notes and next steps
- The controller saves data to `storage/app/products.xml` using atomic file locking to reduce corruption risk.
- UI displays `datetime_display` returned by the server; fallback formatting is handled in JS.
- Security: This demo does not implement authentication or CSRF protection for the API endpoints. If you integrate this into a real Laravel app, apply auth middleware and CSRF protections as needed.
- If you want I can:
  - Integrate the Blade view to use Laravel CSRF tokens automatically.
  - Add unit/feature tests for the controller.
  - Convert the legacy JSON endpoint to interact with the new XML storage (if desired).

If you want a specific follow-up (run tests locally, add tests, wire Blade + CSRF), tell me which and I will make those changes.
