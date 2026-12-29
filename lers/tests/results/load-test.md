# Load test results

Made by `tests/load/load_test.py` on 30 December 2026, against the targets in Chapter 01 (Table of non-functional requirements).

| Target | Test | Result | |
|--------|------|--------|---|
| NFR-06 | Hold (calendar): 20 users, same slot, 10 rounds | exactly 1 accepted, 19 told the slot is taken and 1 booking saved in 10 of 10 rounds; all 20 requests were open at once in 10 of 10 | Met |
| NFR-06 | Book (booking form): 20 users, same slot, 10 rounds | exactly 1 accepted, 19 told the slot is taken and 1 booking saved in 10 of 10 rounds; all 20 requests were open at once in 10 of 10 | Met |
| NFR-06 | 20 users, 20 different slots of one item, 10 rounds | 200 of 200 accepted | Met |
| NFR-10 | Hold, while 20 users want the same slot | 95th percentile 0.15 s, slowest 0.17 s (target < 1 s) | Met |
| NFR-10 | Confirm, one at a time | 95th percentile 0.03 s, slowest 0.03 s (target < 1 s); 10 of 10 confirmed | Met |
| NFR-09 | Calendar with 50 items, 50 users at once, 10 rounds | average 0.31 s, 95th percentile 0.45 s, slowest 0.52 s (target < 2 s); 500 of 500 pages complete | Met |
| NFR-11 | One-month report over 5,000 reservations, 10 times | slowest 0.07 s (target < 5 s) | Met |

**Set-up:** one Windows computer with 8 processor threads ran everything: Apache with PHP 8.5.12, MySQL 8.0.46 and the simulated users.
The app was a copy with its own database. The real lab server may be faster or slower.
There was no network in between, so times over a real network are longer.

Errors written to the event log during the test: 0.

**Does the test notice a double booking?** Yes. On 30 December 2026 it also ran on a throwaway copy of the app with
`FOR UPDATE` removed from `ReservationService::lockEquipment()`. Then 9 of 10 rounds failed, both on the calendar and on the
booking form, with up to 6 bookings saved for one slot. (Running the script again replaces this file, including this paragraph.)
