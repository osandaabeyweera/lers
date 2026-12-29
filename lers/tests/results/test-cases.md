# LERS test cases

Written by the last test run (`php tools/phpunit.phar`). Run the tests again rather than editing this file.
A run of only some tests lists only those.

- Run: Tue 29 Dec 2026, 22:38 (Asia/Colombo)
- PHP 8.5.12, PHPUnit 12.5.48
- 125 cases: 125 passed, 0 failed

## Unit tests

| ID | Test case | Input | Expected result | Actual result | Result |
|---|---|---|---|---|---|
| UT-01 | Valid Student sign-up | name "Nimal Perera", email "nimal@lers.test", role STUDENT, password "labbench26" (10 characters), confirmed | No errors | No errors | Pass |
| UT-02 | Full name of 1 character | full name "N" | full_name: Enter your full name (2–100 characters). | full_name: Enter your full name (2–100 characters). | Pass |
| UT-03 | Full name of exactly 100 characters | full name "n" × 100 | No errors | No errors | Pass |
| UT-04 | Full name of 101 characters | full name "n" × 101 | full_name: Enter your full name (2–100 characters). | full_name: Enter your full name (2–100 characters). | Pass |
| UT-05 | Email without an @ sign | email "nimal.lers.test" | email: Enter a valid email address. | email: Enter a valid email address. | Pass |
| UT-06 | Role ADMIN sent from an edited form | role "ADMIN" | role: Choose Researcher or Student. | role: Choose Researcher or Student. | Pass |
| UT-07 | Password of 7 characters | password "abcd123" | password: Use at least 8 characters, with letters and numbers. | password: Use at least 8 characters, with letters and numbers. | Pass |
| UT-08 | Password of exactly 8 characters | password "abcd1234" | No errors | No errors | Pass |
| UT-09 | Password with letters only | password "labbench" | password: Use at least 8 characters, with letters and numbers. | password: Use at least 8 characters, with letters and numbers. | Pass |
| UT-10 | Password of 73 characters | password "a" × 72 + "1" | password: Use at least 8 characters, with letters and numbers. | password: Use at least 8 characters, with letters and numbers. | Pass |
| UT-11 | Confirmation does not match | password "labbench26", confirm "labbench27" | password_confirm: The two passwords do not match. | password_confirm: The two passwords do not match. | Pass |
| UT-12 | Email is trimmed and lower-cased | email "  Nimal@LERS.test " | nimal@lers.test | nimal@lers.test | Pass |
| UT-13 | Valid new password, confirmed | current "Lers@2026", new "labbench26", confirm "labbench26" | No errors | No errors | Pass |
| UT-14 | New password same as current | current "labbench26", new "labbench26", confirm "labbench26" | new_password: The new password must be different from the current one. | new_password: The new password must be different from the current one. | Pass |
| UT-15 | New password with digits only | current "Lers@2026", new "12345678", confirm "12345678" | new_password: Use 8–72 characters, with letters and numbers. | new_password: Use 8–72 characters, with letters and numbers. | Pass |
| UT-16 | Confirmation does not match | current "Lers@2026", new "labbench26", confirm "labbench62" | confirm_password: The two new passwords do not match. | confirm_password: The two new passwords do not match. | Pass |
| UT-17 | Valid equipment record | tag "SP-02", name "Benchtop pH Meter", category "Analytical", location "Lab B – Room 204" | No errors | No errors | Pass |
| UT-18 | Asset tag without a dash | tag "SP02" | asset_tag: Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01. | asset_tag: Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01. | Pass |
| UT-19 | Asset tag with 5 letters | tag "SPECT-01" | asset_tag: Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01. | asset_tag: Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01. | Pass |
| UT-20 | Asset tag with 4 digits | tag "SP-0001" | asset_tag: Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01. | asset_tag: Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01. | Pass |
| UT-21 | Name left empty | name "   " (spaces only) | name: Enter a name (up to 100 characters). | name: Enter a name (up to 100 characters). | Pass |
| UT-22 | Name of 101 characters | name "n" × 101 | name: Enter a name (up to 100 characters). | name: Enter a name (up to 100 characters). | Pass |
| UT-23 | Category not in the list | category "Chemistry" | category: Choose a category. | category: Choose a category. | Pass |
| UT-24 | Location left empty | location "" | location: Enter a location (up to 100 characters). | location: Enter a location (up to 100 characters). | Pass |
| UT-25 | Description of exactly 1000 characters | description "d" × 1000 | No errors | No errors | Pass |
| UT-26 | Description of 1001 characters | description "d" × 1001 | description: Keep the description to 1000 characters or fewer. | description: Keep the description to 1000 characters or fewer. | Pass |
| UT-27 | Asset tag is trimmed and upper-cased | tag " sp-02 " | SP-02; No errors | SP-02; No errors | Pass |
| UT-28 | Unticked "needs approval" box | requires_approval not sent | 0 | 0 | Pass |
| UT-29 | Valid booking for tomorrow | SP-01, 2026-12-15, 09:00–10:00 | No errors | No errors | Pass |
| UT-30 | No equipment chosen | equipment not chosen | equipment_id: Choose the equipment you want to book. | equipment_id: Choose the equipment you want to book. | Pass |
| UT-31 | Date that does not exist (30 Feb) | date "2027-02-30" | date: Choose a valid date. | date: Choose a valid date. | Pass |
| UT-32 | Date in a different format | date "15/12/2026" | date: Choose a valid date. | date: Choose a valid date. | Pass |
| UT-33 | Start before the lab opens | start "07:30" | start: Choose a start time between 08:00 and the last slot. | start: Choose a start time between 08:00 and the last slot. | Pass |
| UT-34 | Start at closing time | start "18:00", end "18:00" | start: Choose a start time between 08:00 and the last slot. | start: Choose a start time between 08:00 and the last slot. | Pass |
| UT-35 | Start not on a 30-minute slot | start "09:15" | start: Choose a start time between 08:00 and the last slot. | start: Choose a start time between 08:00 and the last slot. | Pass |
| UT-36 | End after the lab closes | end "18:30" | end: Choose an end time up to 18:00. | end: Choose an end time up to 18:00. | Pass |
| UT-37 | End time equal to start time | 09:00–09:00 | end: The end time must be after the start time. | end: The end time must be after the start time. | Pass |
| UT-38 | End time before start time | 11:00–10:00 | end: The end time must be after the start time. | end: The end time must be after the start time. | Pass |
| UT-39 | Whole lab day 08:00–18:00 | 08:00–18:00 | No errors | No errors | Pass |
| UT-40 | Start time in the past | 2026-12-14 11:30–12:30 (now 12:00) | date: The booking must start in the future. | date: The booking must start in the future. | Pass |
| UT-41 | Start time exactly now | 2026-12-14 12:00–13:00 (now 12:00) | date: The booking must start in the future. | date: The booking must start in the future. | Pass |
| UT-42 | Start 30 minutes from now | 2026-12-14 12:30–13:00 (now 12:00) | No errors | No errors | Pass |
| UT-43 | Purpose of exactly 255 characters | purpose "p" × 255 | No errors | No errors | Pass |
| UT-44 | Purpose of 256 characters | purpose "p" × 256 | purpose: Keep the purpose to 255 characters or fewer. | purpose: Keep the purpose to 255 characters or fewer. | Pass |
| UT-45 | Purpose of 255 accented characters (510 bytes) | purpose "é" × 255 | No errors | No errors | Pass |
| UT-46 | Valid booking gives the times to save | 2026-12-15, 09:00–10:00 | 2026-12-15 09:00:00; 2026-12-15 10:00:00 | 2026-12-15 09:00:00; 2026-12-15 10:00:00 | Pass |
| UT-47 | Time slots from the lab hours | LAB_OPEN 08:00, LAB_CLOSE 18:00, SLOT_MINUTES 30 | 21 slots, 08:00 to 18:00 | 21 slots, 08:00 to 18:00 | Pass |
| UT-48 | Reason left empty | reason "" | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | Pass |
| UT-49 | Reason of spaces only | reason of 7 spaces | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | Pass |
| UT-50 | Reason of 4 characters | reason "busy" | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | Pass |
| UT-51 | Reason of exactly 5 characters | reason "Full." | No errors | No errors | Pass |
| UT-52 | Reason of exactly 255 characters | reason "r" × 255 | No errors | No errors | Pass |
| UT-53 | Reason of 256 characters | reason "r" × 256 | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | rejection_reason: Enter a message of 5–255 characters. The Student will see it. | Pass |
| UT-54 | Check-in window at 09:49:59 | booking starts 10:00, now 09:49:59 | EARLY | EARLY | Pass |
| UT-55 | Check-in window at 09:50:00 | booking starts 10:00, now 09:50:00 | OPEN | OPEN | Pass |
| UT-56 | Check-in window at 10:15:00 | booking starts 10:00, now 10:15:00 | OPEN | OPEN | Pass |
| UT-57 | Check-in window at 10:15:01 | booking starts 10:00, now 10:15:01 | CLOSED | CLOSED | Pass |

## Integration tests

| ID | Test case | Input | Expected result | Actual result | Result |
|---|---|---|---|---|---|
| IT-01 | Sign in with correct details | student@lers.test, correct password | Sent to /dashboard; Welcome back, Demo Student. | Sent to /dashboard; Welcome back, Demo Student. | Pass |
| IT-02 | Sign in with a wrong password | student@lers.test, password "wrong-pass1" | Invalid email or password.; failed_logins 1 | Invalid email or password.; failed_logins 1 | Pass |
| IT-03 | Sign in with an email that has no account | nobody@lers.test, any password | Invalid email or password. | Invalid email or password. | Pass |
| IT-04 | Five wrong passwords lock the account | 5 wrong passwords, then the correct one | This account is locked for 15 minutes after too many failed attempts.; locked_until set | This account is locked for 15 minutes after too many failed attempts.; locked_until set | Pass |
| IT-05 | Sign in to a deactivated account | student@lers.test (deactivated), correct password | This account has been deactivated. Please contact the Lab Administrator. | This account has been deactivated. Please contact the Lab Administrator. | Pass |
| IT-06 | A signed-out visitor is sent to the sign-in page | signed out, opens /reservations | Sent to /login; Please sign in to continue. | Sent to /login; Please sign in to continue. | Pass |
| IT-07 | A temporary password must be changed first | student with a temporary password signs in, opens /reservations | Sent to /password | Sent to /password | Pass |
| IT-08 | Changing the temporary password | current "Lers@2026", new "labbench26", confirmed | Sent to /dashboard; must_reset_password 0; new password signs in | Sent to /dashboard; must_reset_password 0; new password signs in | Pass |
| IT-09 | A Student creates their own account | name "Nimal Perera", email "Nimal@LERS.test", role STUDENT, password "labbench26" | Sent to /login; Account created. You can sign in now.; saved as nimal@lers.test, STUDENT, must_reset_password 0 | Sent to /login; Account created. You can sign in now.; saved as nimal@lers.test, STUDENT, must_reset_password 0 | Pass |
| IT-10 | Sign-up as Administrator through an edited form | role "ADMIN" (option added in the browser) | Choose Researcher or Student.; 6 accounts | Choose Researcher or Student.; 6 accounts | Pass |
| IT-11 | Sign-up with an email that is taken, in capitals | email "STUDENT@LERS.TEST" (student@lers.test exists) | An account with this email already exists.; 6 accounts | An account with this email already exists.; 6 accounts | Pass |
| IT-12 | A Student cannot open the equipment admin page | student signs in, opens /admin/equipment | HTTP 403 | HTTP 403 | Pass |
| IT-13 | Researcher books a free slot | researcher books SP-01, tomorrow 10:00–11:00 | Booking confirmed.; saved as CONFIRMED | Booking confirmed.; saved as CONFIRMED | Pass |
| IT-14 | Student books equipment that needs approval | student books FM-01, tomorrow 14:00–15:00 | Booking sent for approval. The slot is reserved for you while the Administrator decides.; saved as PENDING_APPROVAL | Booking sent for approval. The slot is reserved for you while the Administrator decides.; saved as PENDING_APPROVAL | Pass |
| IT-15 | Booking a time that overlaps a confirmed booking | researcher has SP-01 10:00–11:00; student books 10:30–11:30 | This time overlaps another booking for this equipment. Please choose a different time.; 0 bookings saved for the student | This time overlaps another booking for this equipment. Please choose a different time.; 0 bookings saved for the student | Pass |
| IT-16 | Booking that starts exactly when another ends | researcher has SP-01 10:00–11:00; student books 11:00–12:00 | Booking confirmed.; 1 booking saved for the student | Booking confirmed.; 1 booking saved for the student | Pass |
| IT-17 | Student books equipment they are not qualified for | student (no CF-01 qualification) books CF-01 | You are not qualified to use this equipment. A Technician grants qualifications after training.; 0 bookings saved | You are not qualified to use this equipment. A Technician grants qualifications after training.; 0 bookings saved | Pass |
| IT-18 | Booking equipment that is under maintenance | researcher books OS-01 (Maintenance) | This equipment is not available for booking (maintenance).; 0 bookings saved | This equipment is not available for booking (maintenance).; 0 bookings saved | Pass |
| IT-19 | Researcher books over a Student's pending request | student's FM-01 request is pending (in 2 days, 10:00–11:00); researcher books the same time | Booking confirmed.; student request still PENDING_APPROVAL | Booking confirmed.; student request still PENDING_APPROVAL | Pass |
| IT-20 | Booking form sent with a forged CSRF token | valid booking with _csrf "forged-token" | Your form expired. Please try again.; 0 bookings saved | Your form expired. Please try again.; 0 bookings saved | Pass |
| IT-21 | Student cancels their own booking | student cancels reservation 1 (their own, pending) | Reservation cancelled. The slot is free for others again.; status CANCELLED | Reservation cancelled. The slot is free for others again.; status CANCELLED | Pass |
| IT-22 | Student tries to cancel someone else's booking | student cancels reservation 3 (the researcher's) | Reservation not found.; status stays CONFIRMED | Reservation not found.; status stays CONFIRMED | Pass |
| IT-23 | Admin approves a pending request | admin approves reservation 1 | Booking approved. The user now sees it as confirmed.; status CONFIRMED; decided_by 1 | Booking approved. The user now sees it as confirmed.; status CONFIRMED; decided_by 1 | Pass |
| IT-24 | Admin approves a request that a confirmed booking overlaps | admin approves reservation 2 (09:00–11:00); reservation 3 (10:00–11:00) is confirmed | A confirmed booking now overlaps this time, so it can't be approved. Reject it and ask the Student to request a different time.; status stays PENDING_APPROVAL | A confirmed booking now overlaps this time, so it can't be approved. Reject it and ask the Student to request a different time.; status stays PENDING_APPROVAL | Pass |
| IT-25 | Admin rejects a request with a 4-character reason | admin rejects reservation 1, reason "busy" | Enter a message of 5–255 characters. The Student will see it.; status stays PENDING_APPROVAL | Enter a message of 5–255 characters. The Student will see it.; status stays PENDING_APPROVAL | Pass |
| IT-26 | Admin rejects a request with a reason | admin rejects reservation 1, reason "The microscope is booked for a class. Please request 14:00–15:00 instead." | Booking rejected. The slot is free again and the Student sees your message.; status REJECTED; reason saved | Booking rejected. The slot is free again and the Student sees your message.; status REJECTED; reason saved | Pass |
| IT-27 | A Student cannot use the approve action | student posts "approve" for their own reservation 1 | HTTP 403; status stays PENDING_APPROVAL | HTTP 403; status stays PENDING_APPROVAL | Pass |
| IT-28 | Admin adds equipment, with the tag in lower case | tag " sp-02 ", name "Benchtop pH Meter", category Analytical | Equipment SP-02 was added.; saved as SP-02, AVAILABLE | Equipment SP-02 was added.; saved as SP-02, AVAILABLE | Pass |
| IT-29 | Admin adds equipment with a tag that is taken | tag "sp-01" (SP-01 is the UV-Vis Spectrophotometer) | This asset tag is already used.; 5 items | This asset tag is already used.; 5 items | Pass |
| IT-30 | Admin retires equipment that has future bookings | admin retires FM-01 (2 pending requests, 1 confirmed booking) | Equipment FM-01 was retired. 3 future reservation(s) were cancelled.; FM-01 RETIRED; 3 reservations CANCELLED | Equipment FM-01 was retired. 3 future reservation(s) were cancelled.; FM-01 RETIRED; 3 reservations CANCELLED | Pass |
| IT-31 | Booking sent without signing in | POST /reservations, signed out | HTTP 302 to /login; 0 saved | HTTP 302 to /login; 0 saved | Pass |
| IT-32 | Booking sent by an Administrator | POST /reservations as admin | HTTP 403; 0 saved | HTTP 403; 0 saved | Pass |
| IT-33 | Booking with every field missing | POST /reservations with only the token | HTTP 422; 4 messages | HTTP 422; 4 messages | Pass |
| IT-34 | Booking for equipment that does not exist | equipment_id 999 | HTTP 422; That equipment does not exist.; 0 saved | HTTP 422; That equipment does not exist.; 0 saved | Pass |
| IT-35 | Cancel address opened as a link | GET /reservations/1/cancel as its owner | HTTP 404; status stays PENDING_APPROVAL | HTTP 404; status stays PENDING_APPROVAL | Pass |
| IT-36 | Opening someone else's booking | GET /reservations/3/edit as student (it is the researcher's) | HTTP 404 | HTTP 404 | Pass |
| IT-37 | Approving the same request twice | POST /admin/approvals/1/approve, two times | This request is no longer pending. It may have been cancelled or already decided.; status stays CONFIRMED | This request is no longer pending. It may have been cancelled or already decided.; status stays CONFIRMED | Pass |
| IT-38 | Approving while a Researcher is booking the same time | admin approves reservation 1 while the researcher's booking for that time is being saved | approval waited; A confirmed booking now overlaps this time, so it can't be approved. Reject it and ask the Student to request a different time.; 1 confirmed booking for that time | approval waited; A confirmed booking now overlaps this time, so it can't be approved. Reject it and ask the Student to request a different time.; 1 confirmed booking for that time | Pass |
| IT-39 | Changing a booking while it is being approved | student moves reservation 1 while the admin's approval of it is being saved | approval saved; Booking updated. The new time needs Administrator approval again. | approval saved; Booking updated. The new time needs Administrator approval again. | Pass |
| IT-40 | Approve button on a page that has expired | POST /admin/approvals/1/approve with an old token | Sent to /admin/approvals; HTTP 200; Your form expired. Please try again.; status PENDING_APPROVAL | Sent to /admin/approvals; HTTP 200; Your form expired. Please try again.; status PENDING_APPROVAL | Pass |
| IT-41 | Sign-out button on a page that has expired | POST /logout with an old token | Sent to /; HTTP 200; Your form expired. Please try again. | Sent to /; HTTP 200; Your form expired. Please try again. | Pass |
| IT-42 | Booking purpose that is not valid UTF-8 | purpose "9:00" + byte 0x96 + "10:00" | HTTP 400; 0 saved | HTTP 400; 0 saved | Pass |
| IT-43 | Booking date with a hidden null byte | date tomorrow + byte 0x00 | HTTP 400; 0 saved | HTTP 400; 0 saved | Pass |
| IT-44 | Booking purpose sent as a list | purpose[]=a | HTTP 400; 0 saved | HTTP 400; 0 saved | Pass |
| IT-45 | Check in inside the window | booking starts in 5 minutes | button shown; You are checked in. Remember to check out when you finish.; IN_USE, 1 sessions, 1 open; check-out button shown | button shown; You are checked in. Remember to check out when you finish.; IN_USE, 1 sessions, 1 open; check-out button shown | Pass |
| IT-46 | Check in before the window opens | booking starts in 30 minutes; request sent anyway | button disabled; opening time shown; CONFIRMED, 0 sessions, 0 open | button disabled; opening time shown; CONFIRMED, 0 sessions, 0 open | Pass |
| IT-47 | No check-in by 15 minutes after the start | one booking started 16 minutes ago, one 14 minutes ago; open the dashboard, then check in to the first | NO_SHOW, 0 sessions, 0 open; CONFIRMED, 0 sessions, 0 open; refused as a no-show; NO_SHOW, 0 sessions, 0 open | NO_SHOW, 0 sessions, 0 open; CONFIRMED, 0 sessions, 0 open; refused as a no-show; NO_SHOW, 0 sessions, 0 open | Pass |
| IT-48 | Check in to and out of another user's booking | student sends the researcher's reservation ids | Reservation not found.; Reservation not found.; CONFIRMED, 0 sessions, 0 open; IN_USE, 1 sessions, 1 open | Reservation not found.; Reservation not found.; CONFIRMED, 0 sessions, 0 open; IN_USE, 1 sessions, 1 open | Pass |
| IT-49 | Check in twice | the same check-in request sent two times | You are already checked in to this booking.; IN_USE, 1 sessions, 1 open | You are already checked in to this booking.; IN_USE, 1 sessions, 1 open | Pass |
| IT-50 | Check out early, then again | one-hour booking, checked in 35 minutes ago | Checked out. Used for 35 min, booked for 1 h.; You have already checked out of this booking.; COMPLETED, 1 sessions, 0 open | Checked out. Used for 35 min, booked for 1 h.; You have already checked out of this booking.; COMPLETED, 1 sessions, 0 open | Pass |
| IT-51 | Forgotten check-out from two days ago | session open since two days ago | still listed with a reminder; Checked out. Used for 48 h, booked for 1 h.; COMPLETED, 1 sessions, 0 open | still listed with a reminder; Checked out. Used for 48 h, booked for 1 h.; COMPLETED, 1 sessions, 0 open | Pass |
| IT-52 | Check in to a booking that is waiting for approval | pending booking starts in 5 minutes | Only a confirmed booking can be checked in.; PENDING_APPROVAL, 0 sessions, 0 open | Only a confirmed booking can be checked in.; PENDING_APPROVAL, 0 sessions, 0 open | Pass |
| IT-53 | Overdue bookings are updated before a new booking is saved | missed booking, undecided request and expired hold exist; another user books something else | NO_SHOW; EXPIRED; EXPIRED | NO_SHOW; EXPIRED; EXPIRED | Pass |
| IT-54 | Administrator sends a check-in request | admin sends check-in for a confirmed booking | HTTP 403; CONFIRMED, 0 sessions, 0 open | HTTP 403; CONFIRMED, 0 sessions, 0 open | Pass |
| IT-55 | Dashboard shows decisions made by others | admin rejects the student's request, then retires FM-01 | rejection shown; researcher cancellation shown; student cancellation shown | rejection shown; researcher cancellation shown; student cancellation shown | Pass |
| IT-56 | Technician grants a qualification | student books CF-01; technician grants CF-01; student books again | booking refused; Qualification granted. The user can book this equipment while it is available.; granted by 2; booking accepted | booking refused; Qualification granted. The user can book this equipment while it is available.; granted by 2; booking accepted | Pass |
| IT-57 | Technician grants a qualification the user already has | student already has FM-01 | This user is already qualified for this equipment.; 1 active | This user is already qualified for this equipment.; 1 active | Pass |
| IT-58 | Technician revokes a qualification with an upcoming booking | student has FM-01 and one pending FM-01 request; two other users also have FM-01 bookings | Qualification revoked. 1 upcoming booking was cancelled.; 0 active; 1 cancelled; student sees the reason; booking refused | Qualification revoked. 1 upcoming booking was cancelled.; 0 active; 1 cancelled; student sees the reason; booking refused | Pass |
| IT-59 | Revoked qualification is kept and can be granted again | revoke the student's SP-01, then grant it again | 2 rows; 1 active; history shown | 2 rows; 1 active; history shown | Pass |
| IT-60 | Qualification for a user or equipment that is not allowed | grant to the administrator; grant retired CF-01; revoke one the user does not have | Choose an active Researcher or Student.; This equipment is not in use any more, so nobody can be qualified for it.; This user is not qualified for this equipment, so there is nothing to revoke.; 0 active; 0 active | Choose an active Researcher or Student.; This equipment is not in use any more, so nobody can be qualified for it.; This user is not qualified for this equipment, so there is nothing to revoke.; 0 active; 0 active | Pass |
| IT-61 | Technician sets equipment to maintenance | FM-01 has 2 pending requests and 1 confirmed booking; CF-01 has 1 pending request | FM-01 is now under maintenance. 3 upcoming bookings were cancelled.; MAINTENANCE; 3 cancelled; CF-01 request PENDING_APPROVAL | FM-01 is now under maintenance. 3 upcoming bookings were cancelled.; MAINTENANCE; 3 cancelled; CF-01 request PENDING_APPROVAL | Pass |
| IT-62 | Technician sets equipment back to available | researcher books OS-01 (maintenance); technician makes it available; researcher books again | booking refused; OS-01 is available for booking again.; booking accepted | booking refused; OS-01 is available for booking again.; booking accepted | Pass |
| IT-63 | Maintenance while one user is working and another is about to check in | one booking in use, one started 5 minutes ago without check-in, one missed an hour ago | IN_USE; CANCELLED; NO_SHOW | IN_USE; CANCELLED; NO_SHOW | Pass |
| IT-64 | Technician tries to change retired equipment | SP-01 is retired; technician sends "available" | This equipment is retired, so its status can no longer be changed.; RETIRED | This equipment is retired, so its status can no longer be changed.; RETIRED | Pass |
| IT-65 | Other roles send Technician requests | administrator and student each send all four | HTTP 403; 0 active; AVAILABLE; MAINTENANCE | HTTP 403; 0 active; AVAILABLE; MAINTENANCE | Pass |

## System tests

| ID | Test case | Input | Expected result | Actual result | Result |
|---|---|---|---|---|---|
| ST-01 | Request, approve, cancel, book again | student requests FM-01; admin approves; researcher tries the same time; student cancels; researcher tries again | Booking sent for approval. The slot is reserved for you while the Administrator decides.; Booking approved. The user now sees it as confirmed.; refused; Reservation cancelled. The slot is free for others again.; Booking confirmed. | Booking sent for approval. The slot is reserved for you while the Administrator decides.; Booking approved. The user now sees it as confirmed.; refused; Reservation cancelled. The slot is free for others again.; Booking confirmed. | Pass |
| ST-02 | Request, reject with a reason, request another time | student requests FM-01; admin rejects with a reason; student reads it and requests 16:00 | Booking sent for approval. The slot is reserved for you while the Administrator decides.; Booking rejected. The slot is free again and the Student sees your message.; student sees the reason; Booking sent for approval. The slot is reserved for you while the Administrator decides. | Booking sent for approval. The slot is reserved for you while the Administrator decides.; Booking rejected. The slot is free again and the Student sees your message.; student sees the reason; Booking sent for approval. The slot is reserved for you while the Administrator decides. | Pass |
| ST-03 | Book, check in, check out | researcher books FM-01, checks in when it starts, then checks out | Booking confirmed.; You are checked in. Remember to check out when you finish.; Checked out. Used for 0 min, booked for 1 h.; listed as completed | Booking confirmed.; You are checked in. Remember to check out when you finish.; Checked out. Used for 0 min, booked for 1 h.; listed as completed | Pass |
