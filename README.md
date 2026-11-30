# Pharmacy Portal 2.0

CIS 344 Database Design & Programming project by Antoine Brown.

A PHP and MariaDB classroom demo for managing users, prescriptions,
medication inventory, and sales.

## Run locally with XAMPP

1. Copy the project files into `htdocs/PharmacyPortal2`.
2. Start Apache and MySQL Database in XAMPP.
3. In phpMyAdmin, create and select an empty database named `pharmacy_portal_db`.
4. Import `pharmacy_portal_setup_submission.sql`. It contains the tables,
   demo data, views, stored procedures, and inventory trigger.
5. Check that the connection settings in `PharmacyDatabase.php` match your local setup.
6. Open http://localhost/PharmacyPortal2/ in your browser.

## Database verification

A fresh import recreated five tables, two views, two stored procedures,
and one inventory trigger. The inventory view returned three rows,
and the patient prescription summary view returned five rows.