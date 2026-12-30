# LERS – Laboratory Equipment Reservation System

A web application for booking shared laboratory equipment, written in PHP and MySQL.
Students and Researchers book equipment, Technicians hand it over and look after it, and
Administrators manage users, equipment, approvals and reports.

## Folders

| Folder | Contents |
|---|---|
| `app/` | The application code: controllers, core classes, models, services and views |
| `config/` | Settings; your own database password goes in `config.local.php`, which Git ignores |
| `database/` | The schema, demo data, update scripts and a database check |
| `docs/` | Requirement changes, and the check of the app against the requirements |
| `frontend/` | The first static HTML version of the pages, with mock data; the app does not use it |
| `logs/` | The event log, `app.log`, which Git ignores |
| `public/` | The web root: `index.php` and the stylesheet |
| `tests/` | Unit, integration and load tests, with their latest results |

## Set-up

You need PHP 8, MySQL 8.0 and Apache with `mod_rewrite` (for example from XAMPP).

1. **Create the database.** In MySQL Workbench, run `database/schema.sql` and then `database/seed.sql` as `root`.
   `schema.sql` drops any existing `lers` database, so to keep your data, run the `update-*.sql` files you still need instead.
2. **Create the database user for the app**, with a password of your own:

   ```sql
   CREATE USER 'lers_app'@'localhost' IDENTIFIED BY 'your-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON lers.* TO 'lers_app'@'localhost';
   ```

3. **Add your settings.** Copy `config/config.example.php` to `config/config.local.php` and enter that password.
4. **Point Apache at `public/`**, then restart it:

   ```apache
   <VirtualHost *:80>
       ServerName lers.localhost
       DocumentRoot "C:/path/to/lers/public"
       <Directory "C:/path/to/lers/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

5. **Check the database** with `php database/check-db.php`, then open <http://lers.localhost>.

The demo accounts are listed in `database/seed.sql`. They are for development only.

## Tests

See [tests/README.md](tests/README.md) for the one-time set-up. Then, from this folder:

```
php tools/phpunit.phar --testdox
```
