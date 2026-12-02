# Customer Loyalty and Reward Management System

PHP 8+, MySQL/MariaDB, Bootstrap 5. The project contains customer and admin pages, PHP backend logic, CSS/JS assets, and SQL schema.

## Important login rule

- A customer must first create an account at `customer/register.php`.
- Registration stores a password hash in `users`; it does **not** create a login session.
- The customer is redirected to the sign-in page and must manually sign in.
- Sign-in checks the registered email, password hash, and `account_status='active'`.
- Unknown emails and incorrect passwords are rejected.
- Every protected customer page rechecks the session against the database.
- Admin accounts are separate from customer accounts.

## Ubuntu / Apache / MySQL installation

1. Copy the `customer-loyalty-system` folder into `/var/www/html/` (or your Apache document root).
2. Ensure Apache has permission to read the project. The `storage/exports` directory may need write permission if exports are generated.
3. Start Apache and MySQL/MariaDB.
4. In phpMyAdmin, create or select the existing database named `student`. The SQL file assumes this database already exists and does not attempt `CREATE DATABASE`.
5. Select `student` in phpMyAdmin, choose **Import**, and import `database/customer_loyalty_db.sql`.
6. Edit `config.php` and set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` to the actual MySQL credentials. Defaults are `localhost`, `student`, `student`, and an empty password because those are the account/database names reported during troubleshooting. If the MySQL user has a password, enter it in `DB_PASS`.
7. Ensure PHP PDO MySQL is installed: `sudo apt install php-mysql`, then restart Apache: `sudo systemctl restart apache2`.
8. Open `http://localhost/customer-loyalty-system/` (adjust the URL if you used a different folder name).

## Customer test

1. Open the customer portal.
2. Click **Create an account** and register a new email/password.
3. Registration should redirect to sign-in; it must not automatically log in.
4. Try a random/unregistered email: sign-in must fail.
5. Sign in with the registered email/password: dashboard should open.
6. Open `customer/dashboard.php` directly in a private browser window: it must redirect to sign-in.

## Admin setup

After importing the schema, run `setup_admin.php` once locally. Initial credentials:
- Email: `admin@example.com`
- Password: `ChangeMe123!`

Change the password before production and **delete `setup_admin.php` immediately** after the first admin is created. Admin login is separate at `admin/login.php`.

## Database warning

The SQL file drops and recreates the loyalty tables so it can be imported as a clean schema. Back up existing project data before importing it. Do not import it over data you need to keep.

## Security / production notes

- Set a unique, long `CODE_HMAC_SECRET` in `config.php` before generating product codes.
- Use HTTPS in production, strong DB credentials, and a dedicated MySQL user with only required permissions.
- The project has been syntax-checked; a successful connection depends on your local MySQL username/password and privileges. Test the database in your environment before production use.
