# Kifaru Waste Management

Plain PHP and MariaDB/MySQL implementation based on `Kifaru Software Brief v3.md`.

## XAMPP setup

1. Start Apache and MySQL.
2. Create the `kifaru` database.
3. For a fresh install, import `database/kifaru.sql`. For an existing installation, apply `database/upgrade-20261201.sql`, `database/upgrade-20261202.sql` and `database/upgrade-dashboard-search.sql` in that order; do not re-import the fresh schema over existing data.
4. Configure the database credentials and base URL in `config/config.php`; `config/config.sample.php` is the deployment template.
5. Create the first administrator from a terminal. Set `KIFARU_ADMIN_NAME`, `KIFARU_ADMIN_PHONE` and `KIFARU_ADMIN_PASSWORD` as environment variables, then run `C:\xampp\php\php.exe scripts\create-admin.php`. The password must be at least 14 characters.
6. Open `http://localhost/Kifaru_Waste_Management/`.

The schema does not seed a default administrator. The upgrade script disables the known development administrator and sample Nairobi coverage if either is still present.
No service area or capacity is enabled by default. Configure and verify coverage, prices and capacity in the operations portal before accepting bookings.

## Public and portal pages

- Public: home, services, areas, contact, privacy and terms
- Auth: separate administrator, staff and customer sign-in pages; customer registration
- Customer: dashboard, properties, collection requests, invoices and tickets
- Operations/Admin: dashboard, accounts and collection requests
- Field: assigned jobs and status updates

## Security

- PDO prepared statements
- CSRF protection
- Role and account ownership checks
- Password hashing
- CSP nonces
- Separate role-restricted portals and login-attempt back-off
- Audit rows for important actions

Uploads and live secrets must remain outside the web root.
