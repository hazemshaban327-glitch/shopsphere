# ShopSphere v2 — Setup (XAMPP)

1. Copy the `shopsphere` folder into `C:\xampp\htdocs\`
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. http://localhost/phpmyadmin → *Import* → `database/schema.sql` → Go.
4. Open http://localhost/shopsphere/install.php ONCE, then delete `install.php`.
5. Open http://localhost/shopsphere/

Accounts: admin@shopsphere.com / Admin@123  ·  sara@shopsphere.com / Demo@123

Using `php -S localhost:8000` instead of Apache? Set `BASE_URL` to '' in `config/db.php`.
Folder `uploads/products/` must be writable (it is by default on XAMPP).
