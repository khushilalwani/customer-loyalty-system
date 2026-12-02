# Frontend and backend in this project

This is a **Core PHP full-stack application**, not a separate React/Vue frontend plus API backend.

- The frontend is rendered by PHP page templates in `index.php`, `customer/`, and `admin/`.
- Styling and responsive layout are in `assets/css/style.css`.
- Browser-side interactions are in `assets/js/app.js`.
- Form handling, authentication, validation, points and redemption logic are implemented in the PHP pages and `includes/functions.php`.
- Database access is configured in `config.php` and uses PDO.
- The MySQL schema is in `database/customer_loyalty_db.sql`.

Do not copy the old `customer-loyalty-ui` prototype over this folder. That prototype contained demo-only links and forms. This integrated project contains the connected PHP frontend and backend.
