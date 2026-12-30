# LERS – Check of the app against Chapter 01

Checked on 30 December 2026 at commit `0749da9`; the gaps found were then fixed or recorded the same day. Chapter 01 is read
together with the later changes in `requirements-changes.md` (CR-01 to CR-04), so a requirement that was changed there is
checked in its new form. The table shows the result **after** the fixes, with the first result in brackets.

| | Total | Met, or changed on purpose | Partly met | Not met |
|---|---|---|---|---|
| Functional requirements (FR-01 – FR-40) | 40 | 40 (37) | 0 (3) | 0 (0) |
| Non-functional requirements (NFR-01 – NFR-20) | 20 | 19 (14) | 1 (5) | 0 (1) |
| Business rules (BR-01 – BR-11) | 11 | 11 (11) | 0 (0) | 0 (0) |
| Use cases (UC-01 – UC-15) | 15 | 15 (12) | 0 (3) | 0 (0) |

**How it was checked:** by reading the code, by matching the automated test cases (213 then, 220 with the fixes) to the requirements, and by trying
the doubtful points on a private copy of the app. The new check there sent all 49 role-restricted and signed-in routes as
each of the four roles and as a signed-out visitor: 245 requests, none with the wrong answer.

**Later change:** this check describes the app before CR-05. Since CR-05 a Technician records collection and return, so FR-31 – FR-36, FR-38, FR-39,
BR-07 – BR-09, UC-05, UC-06 and gap 3 are now read in their CR-05 form, and IT-45 – IT-54 and IT-125 test that form.

## Gaps

| # | Requirement | What Chapter 01 says | What the app did | Result |
|---|---|---|---|---|
| 1 | NFR-13, CR-03 | Clear, correct feedback | A Student waiting for approval is told the slot is reserved for them. A Researcher can still take it (CR-03). The text is on the confirm page, in the booking form and in the message after booking. | **Fixed.** The text now says that other Students can't book the time but a Researcher still can |
| 2 | NFR-08, UC-02, UC-04 | Every status change records who and when; bookings, grants and revocations are logged | Nothing records who set equipment to maintenance, available or retired, or who deactivated, reactivated or reset an account, unless a booking was cancelled by it. New bookings, expired confirmations, grants and revocations are not in the event log. (Grants and revocations do record who and when in the database.) | **Fixed.** All of these are in the event log: IT-126 – IT-129 |
| 3 | FR-34 | A session that was not checked out can be closed later | If a user is deactivated while checked in, nobody can close that session. It stays "In use". | **Fixed.** Deactivating the account checks the user out: IT-125, CR-04 |
| 4 | FR-03 | The seeded root Administrator must set a new password at first sign-in | The seeded Administrator has the known demo password and is not asked to change it. Accounts made by the Administrator are asked. | **Recorded** as a demo choice in CR-04 |
| 5 | UC-01 (4a) | A failed sign-in does not reveal which field was wrong | After 5 wrong passwords a real account shows "locked", while an unknown email still shows "Invalid email or password". This reveals that the email exists. | **Fixed.** Both show the same page, which always explains the lock: IT-124. The sign-up page still has to say when an email is already used |
| 6 | FR-19 | Booking times are checked in the browser and on the server | The calendar does both. The form behind "Enter a time instead", also used to change a booking, is checked only on the server. | **Fixed.** Tried in the browser |
| 7 | NFR-16 | JSON endpoints with one response format and fixed error codes | There are no JSON endpoints. Every page is made on the server, and errors are shown as text. | **Recorded** in CR-04 |
| 8 | NFR-19 | Installed from one `.sql` script | Two scripts: `schema.sql`, then `seed.sql` | **Recorded** in CR-04 |
| 9 | NFR-17 | Durations live only in `config.php` | The 5-minute hold is also written in `lers.css`, for the countdown | **Fixed.** The page passes on the value from `config.php`: IT-130 |
| 10 | NFR-14 | Works on Chrome, Firefox and Edge from 768 px | All 19 page views tried fit at 768 px (wide tables scroll in their own box). Not tested in Firefox. | **Open.** Try the app once in Firefox |

## Functional requirements

| ID | Result | Evidence |
|---|---|---|
| FR-01 Login portal | Met | IT-01 – IT-03 |
| FR-02 Accounts | Met, as changed by CR-01 | IT-09, IT-10 |
| FR-03 Forced password reset | Met, as changed by CR-04 | IT-07, IT-08, IT-66 |
| FR-04 Role checks | Met | 245 role requests, IT-12, IT-65, IT-76 |
| FR-05 Deactivated accounts | Met | IT-05, IT-72 |
| FR-06 Change password, sign out, 30-minute limit | Met | IT-08, IT-41; the time limit by reading the code |
| FR-07 – FR-08 Users | Met | IT-66 – IT-74 |
| FR-09 – FR-11 Equipment | Met, FR-10 as changed by CR-03 | IT-28 – IT-30 |
| FR-12 Search and filters | Met | IT-75; the equipment list by reading the code |
| FR-13 – FR-16 Technician tools | Met, with the scope from CR-02 | IT-56 – IT-64, IT-119 |
| FR-17 – FR-18 Calendar | Met | IT-85, IT-86, UT-63 – UT-67 |
| FR-19 Slot validation | Met | UT-29 – UT-47; the browser check was tried by hand |
| FR-20 – FR-22 Hold, commit, purpose | Met | IT-77 – IT-84, IT-87, load test |
| FR-23 – FR-25 My reservations, cancel, my qualifications | Met | IT-21, IT-22, IT-35, IT-36, IT-111 |
| FR-26 – FR-30 Approval | Met, as changed by CR-03 | IT-13, IT-14, IT-19, IT-23 – IT-26, IT-37, IT-38, IT-53, IT-55 |
| FR-31 – FR-33 Check-in, check-out, no-show | Met | IT-45 – IT-50 |
| FR-34 Open sessions | Met, as changed by CR-04 | IT-51, IT-90, IT-125 |
| FR-35 – FR-39 Reports | Met | IT-88 – IT-95 |
| FR-40 Event log | Met | IT-96 – IT-102, IT-126 – IT-129 |

## Non-functional requirements

| ID | Result | Evidence |
|---|---|---|
| NFR-01 Password hashes | Met | bcrypt, cost 12 |
| NFR-02 SQL injection | Met | Every query with input is a prepared statement; the few fixed queries contain no user input |
| NFR-03 XSS and CSRF | Met | Output is escaped; the router checks the token on every POST; IT-20 |
| NFR-04 Server-side authorisation | Met | 245 role requests |
| NFR-05 Sessions and lockout | Met | IT-04, IT-97, IT-124 |
| NFR-06 No double booking | Met | Load test: 1 accepted and 19 refused in 20 of 20 rounds |
| NFR-07 Database integrity | Met | Keys, UNIQUE, CHECK and ENUM in `schema.sql` |
| NFR-08 History | Met | DELETE is used only on link tables (rule items, technician scope and owners); IT-126 – IT-129 |
| NFR-09 – NFR-11 Speed | Met on the development computer | `tests/results/load-test.md`; not measured on lab-server hardware |
| NFR-12 Three clicks | Met | Every core task opens from the dashboard or the menu |
| NFR-13 Clear feedback | Met | IT-14, IT-80, IT-85 |
| NFR-14 Browsers and tablet | **Partly** | Gap 10 |
| NFR-15 Layered structure | Met | No SQL in controllers or views |
| NFR-16 JSON contract | Withdrawn by CR-04 | There are no JSON endpoints |
| NFR-17 Central configuration | Met | IT-130; the database password is kept apart, in `config.local.php` |
| NFR-18 Errors | Met | IT-102; changes run in transactions |
| NFR-19 Installation | Met, as changed by CR-04 | The tests build their database from the same two scripts |
| NFR-20 Log entries | Met | UT-75, IT-96 – IT-102 |

## Business rules and use cases

| ID | Result | Evidence |
|---|---|---|
| BR-01 – BR-11 | Met, BR-04 and BR-05 as changed by CR-03 | UT-33 – UT-42, UT-54 – UT-57, IT-13 – IT-19, IT-30, IT-47, IT-50, IT-51, IT-53, IT-58, IT-59, IT-61, IT-72, IT-79 |
| UC-01 Login | Met | IT-01 – IT-08, IT-124 |
| UC-02 Make Reservation | Met | IT-77 – IT-84, IT-129 |
| UC-03 Approve / Reject | Met | IT-23 – IT-26, IT-37, IT-99 |
| UC-04 Grant / Revoke Qualification | Met | IT-56 – IT-60, IT-128 |
| UC-05 – UC-15 | Met | The tests listed above |
