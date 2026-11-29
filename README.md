# RED-Lab PHP / XAMPP Edition

This branch contains the PHP and MySQL version of RED-Lab. It can be downloaded from GitHub by selecting the `redlab-php-main` branch, then choosing **Code → Download ZIP**.

## Run locally with XAMPP

1. Extract the ZIP and place the project folder in XAMPP's `htdocs` directory as `redlab`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open phpMyAdmin and import `database/redlab.sql` for a fresh installation. This creates the `redlab` database and its tables.
4. If the database already exists, import `database/upgrade_mission_academy.sql` once to add the Mission and Academy progress tables.
5. Check the local MySQL settings in `config/database.php` if they differ from XAMPP's defaults.
6. Open <http://localhost/redlab/>.

## Included modules

- Dashboard and Network Editor.
- Mission: three fictional, educational scenarios with objective checklists and saved progress.
- Academy: three introductory courses, lessons, saved progress, and an introductory quiz.
- Light and dark appearance preference, saved in the current browser.

Mission scenarios are simulations. They do not scan or modify real infrastructure.
