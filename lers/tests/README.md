# LERS automated tests

PHPUnit 12 tests, added in Chapter 06, extended in Chapter 08 and again with collection and return, the Technician tools, user management and the calendar. Run every command from the `lers` folder.

## One-time setup

1. Download PHPUnit (git-ignored, about 6 MB):

   ```
   mkdir tools
   curl -fsSL -o tools/phpunit.phar https://phar.phpunit.de/phpunit-12.phar
   ```

2. Create the test database. Run `tests/setup-test-db.sql` once as `root`
   (MySQL Workbench: open the file, then Execute all). It creates an empty `lers_test`
   database and lets `lers_app` create tables in it. The real `lers` database is never used by the tests.

## Running the tests

| Command | Runs |
|---|---|
| `php tools/phpunit.phar --testdox` | every test, listed by name |
| `php tools/phpunit.phar --testsuite Unit` | the unit tests only (no database or web server needed) |
| `php tools/phpunit.phar --testsuite Integration` | the integration tests only (MySQL must be running) |
| `php tools/phpunit.phar --filter BookingTest` | one test class |
| `python tests/load/load_test.py` | the load test (about a minute; needs Python, XAMPP and MySQL 8, but no set-up) |

- **Unit tests** (`tests/Unit/`, UT-01 to UT-97) call the rules in `app/Validation.php`, the collection window, temporary passwords, calendar slots, report figures and log lines directly.
- **Integration tests** (`tests/Integration/`, IT-01 to IT-149, ST-01 to ST-03) build `lers_test` from
  `database/schema.sql` and `database/seed.sql`, put its rows back before every test, start the app on PHP's built-in
  web server at `127.0.0.1:8765`, and use it through real HTTP requests, the way a browser does.

- `ApiTest` sends requests straight to an address, including ones the pages never send.
- `HandoverTest` covers CR-05: collection, return, no-shows, corrections and the status history, and the decisions shown on the dashboard.
- `TechnicianTest` covers qualifications and the Maintenance switch.
- `UserTest` covers the Administrator's user accounts.
- `HoldTest` covers the calendar and the 5-minute hold.
- `ReportTest` covers the comparison, equipment and user reports and their CSV files.
- `DefaultAccessTest`, `RequestTest` and `ScopeTest` cover CR-02: default access rules, equipment requests, and Technician scope and ownership.
- `LogTest` covers the event log. The tests write to `logs/test.log`, not to the real `logs/app.log`.
- `RegressionTest` has one test for each fault found in Chapter 08; each failed before its fix.
- `SystemTest` follows a whole job across several signed-in users.

The load test measures the Chapter 01 targets NFR-06, NFR-09, NFR-10 and NFR-11, on its own temporary MySQL, Apache and copy of the app.
Its results are in `tests/results/load-test.md`.

Each PHPUnit run writes its test cases (input, expected result, actual result, Pass/Fail) to
`tests/results/test-cases.md`.
