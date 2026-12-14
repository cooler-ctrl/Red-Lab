# RedLab network sketchpad

Sign up or sign in to open one network panel. Add routers, switches, PCs and servers, drag them around, and select two devices to draw a link. Clear panel starts a blank sketch. Refresh restores the example.

Only accounts are stored in MySQL. Devices and links are visual and exist only in the open page.

## Run locally with XAMPP

1. Put the project in the redlab folder under htdocs.
2. Start Apache and MySQL.
3. Import database/redlab.sql in phpMyAdmin. This creates the users table without deleting existing data.
4. Adjust config/database.php if your local MySQL credentials differ from the XAMPP defaults.
5. Open http://localhost/redlab/ and create an account.
