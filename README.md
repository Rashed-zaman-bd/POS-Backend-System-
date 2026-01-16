Features:

Multi-tenant architecture (Tenant-isolated data)
API-first design (RESTful APIs)
Authentication using Laravel Sanctum
Customer & Order Management
Order Items & Inventory
Reporting Module
Daily Sales Summary
Top Selling Products
Low Stock Report
Secure tenant-based access control
Optimized database queries
Soft deletes where applicable

Clone the Repository:
git clone [https://github.com/your-username/your-repo-name.git](https://github.com/Rashed-zaman-bd/POS-Backend-System-.git)
cd your-repo-name

Environment Setup:
Copy .env.example to .env

Run the Application:
php artisan serve

API will be available at:
http://127.0.0.1:8000/api

Architecture Overview:
This project follows a clean, layered architecture:

app/
 ├── Http/
 │   ├── Controllers/
 │   │   └── Api/
 │   ├── Middleware/
 │   │   └── ResolveTenant.php
 │   └── Requests/
 ├── Models/
 ├── Services/
 ├── Policies/
 └── Providers/
 
 Key Architectural Principles
API-First: No blade views, only JSON APIs

Separation of Concerns:
Controllers handle HTTP
Models handle data
Middleware handles tenancy
Scalable & Maintainable
Database-driven aggregation for reports

