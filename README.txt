Inventory Management System - Setup Instructions

This is a fully functional inventory management system built with PHP 8.0+ and Laravel 10+ framework.

Requirements:
- PHP 8.0 or higher
- Laravel 10 or higher
- Web server (Apache or Nginx)
- MySQL or MariaDB (optional, for database functionality)

Installation Steps:

1. Extract the contents of this ZIP file to your web server's root directory.

2. Set up the Laravel framework:
   - Open a command prompt or terminal
   - Navigate to the extracted directory
   - Run the following commands:
     composer install
     php artisan key:generate
     php artisan migrate

3. Configure your web server:
   - Apache: Create a virtual host pointing to the 'public' directory
   - Nginx: Create a server block pointing to the 'public' directory

4. Set file permissions:
   - Ensure the 'storage' and 'bootstrap/cache' directories are writable by the web server
   - Ensure the 'products.json' file is writable by the web server

5. Access the application:
   - Open your web browser
   - Navigate to your configured domain or localhost

Features:
- Add new products to inventory
- Edit existing products
- Delete products
- Real-time table updates
- Form validation
- Responsive design with Bootstrap 5
- JSON data persistence

File Structure:
- public/
  - index.php (main entry point)
  - css/style.css (custom styles)
  - js/main.js (JavaScript functionality)
  - products.json (data storage)
- resources/views/
  - welcome.blade.php (main view)

Troubleshooting:
- If you encounter permission errors, check file permissions
- If the application doesn't load, ensure PHP and Laravel are properly installed
- Check your web server error logs for detailed error information

For support or additional information, please refer to the Laravel documentation.