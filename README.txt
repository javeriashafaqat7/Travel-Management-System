WAYFARER — TRAVEL MANAGEMENT SYSTEM (MYSQL / XAMPP)
===================================================

WHAT'S INCLUDED
- Public pages: Home, Destinations, Packages, Hotels and Transport
- Customer pages: Register, Login, Dashboard, Bookings, Profile, Payments and Reviews
- Admin pages: Dashboard, Destinations, Packages, Bookings, Hotels, Transport, Payments and Reports
- MySQL/MariaDB database script with sample travel records
- Responsive Figma-inspired visual refresh and shared navigation/footer
- Automatic project-folder detection for links (no fixed folder name required)

REQUIREMENTS
- Windows + XAMPP
- Apache and MySQL/MariaDB
- PHP 8.x with mysqli enabled (included in standard XAMPP)
- VS Code is optional

INSTALLATION
1. Extract the ZIP into:
   C:\xampp\htdocs\TRAVEL_MANAGEMENT_SYSTEM_MYSQL
   Keep index.php directly inside this folder.

2. Open XAMPP Control Panel and start Apache and MySQL.

3. This project is configured for the MySQL port 3307 used in the current setup.
   If your MySQL port is different, edit $port in config/database.php.

4. Open phpMyAdmin:
   http://localhost:8080/phpmyadmin/
   If Apache uses another port, replace 8080 with your Apache port.

5. Import the database script ONCE:
   database/travel_management.sql
   In phpMyAdmin choose Import and select this file. It creates the
   travel_management database and inserts sample destinations, packages,
   hotels and transport options.
   If the database tables already exist, do not import the script again unless
   you intentionally remove/backup the old database first.

6. Database settings are in config/database.php:
   Host: 127.0.0.1
   Username: root
   Password: blank (standard XAMPP default)
   Database: travel_management
   Port: 3307
   Change these only if your local XAMPP credentials differ.

7. Open the website:
   http://localhost:8080/TRAVEL_MANAGEMENT_SYSTEM_MYSQL/

8. Register a normal account. To make it an admin, open phpMyAdmin, select
   travel_management, choose SQL, and run:
   UPDATE Users SET Role='Admin' WHERE Email='your-email@example.com';
   Replace the email with the account you registered, then log out and log in.

IMPORTANT
- This edition uses mysqli + MySQL/MariaDB. Microsoft SQLSRV is not required.
- Links automatically detect the project folder name, so the folder can be
  renamed without breaking the shared navigation paths.
- External destination photography and Google Fonts require an internet connection.
