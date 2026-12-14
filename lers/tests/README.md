# LERS automated tests

PHPUnit 12 tests, added in portfolio Chapter 06. Run every command from the `lers` folder.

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

- **Unit tests** (`tests/Unit/`, UT-01 to UT-53) call the rules in `app/Validation.php` directly.
- **Integration tests** (`tests/Integration/`, IT-01 to IT-30) rebuild `lers_test` from
  `database/schema.sql` and `database/seed.sql` before every test, start the app on PHP's built-in
  web server at `127.0.0.1:8765`, and use it through real HTTP requests, the way a browser does.

Each run writes its test cases (input, expected result, actual result, Pass/Fail) to
`tests/results/test-cases.md`.
