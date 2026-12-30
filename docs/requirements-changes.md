# LERS – Requirement changes after Chapter 01

Chapter 01 (Background Analysis and System Design) is the submitted baseline.
This file records every requirement added or changed since then, with new IDs
that continue the Chapter 01 numbering (last baseline IDs: FR-40, BR-11, UC-15, NFR-20).

| CR | Title | Status |
|----|-------|--------|
| CR-01 | Self-registration for Lab Users | Implemented (interim) |
| CR-02 | Default access, equipment requests, technician scope and ownership | Implemented |
| CR-03 | Researcher priority on high-demand equipment | Implemented |
| CR-04 | Design changes found when checking the app against Chapter 01 | Implemented |
| CR-05 | Equipment handover by Technicians, no-show corrections and analytics | Implemented |

---

## CR-01 – Self-registration for Lab Users

**Reason:** the interim evaluation requires a working sign-up for all users.

| ID | Change |
|----|--------|
| FR-02 (amended) | Researchers and Students may create their own account on a public sign-up page. Administrator and Technician accounts are still created only by an Administrator. The server refuses any other role on sign-up, even if the form is edited. |

Self-registered accounts set their own password, so `must_reset_password` is FALSE for them.

---

## CR-02 – Default access, equipment requests, technician scope and ownership

**Reason:** in Chapter 01 a Technician grants every qualification by hand and may act on any equipment.
In practice:

1. Most Lab Users need the same basic equipment for their faculty and year, so typing those grants one by one wastes time.
2. Users need a way to ask for other equipment instead of finding a Technician in person.
3. Technicians look after particular areas of the lab. They should only manage equipment in their own area, and requests should reach the person responsible.

### New concepts

| Term | Meaning |
|------|---------|
| **Academic profile** | Faculty, year of study (Students) and specialization of a Lab User. Used to match default access rules. |
| **Default access rule** | Admin-defined rule: *users matching these conditions get qualifications for these equipment items*. |
| **Qualification request** | A Lab User's request for a qualification they don't have. Decided by an owning Technician. |
| **Technician scope** | The equipment categories a Technician is responsible for. One Technician can have many categories, and one category can have many Technicians. |
| **Equipment ownership** | Optional, per item. Marks which in-scope Technician(s) own an item. Only owners decide qualification requests for it. |

### Functional requirements

| ID | Name | Description | Priority |
|----|------|-------------|----------|
| FR-41 | Academic profile | Sign-up and the Administrator's user form capture **faculty** (required for Lab Users), **year of study** (Students, 1–4) and **specialization** (optional). Lab Users can view, but not change, their own profile. | M |
| FR-42 | Manage default access rules | The Administrator creates, edits and deactivates rules. A rule has conditions – faculty (required), role (Student / Researcher / both), year of study (optional, "any" if empty), specialization (optional) – and one or more equipment items to grant. | M |
| FR-43 | Default qualifications at first login | At a Lab User's **first successful login**, the system grants an active qualification for every equipment item in every active rule that matches the user's profile. Granter is recorded as *System (default rule)*. The dashboard shows a one-time notice listing what was granted. | M |
| FR-44 | Request equipment access | Lab Users have a **My Qualifications** page (sidebar and dashboard card). One table lists the equipment they can book, each labelled with how it was granted, followed by their open requests (**awaiting approval**, then **not approved** with the reason). Approved requests leave the request rows and appear as qualifications. A **Request equipment** button at the top opens a slide-in form: the user selects an item they are not yet qualified for, adds an optional reason (≤ 255 characters) and submits. An awaiting request can be cancelled; a not-approved one can be requested again. | M |
| FR-45 | Request routing | A request is shown only to the Technicians who **own** the requested equipment. | M |
| FR-46 | Decide qualification requests | The Technician dashboard has a **Qualification Requests** card listing pending requests for equipment they own, with the requester's role, faculty, year and reason. **Approve** creates the qualification (granter = that Technician). **Reject** requires a reason, which the user sees. The first decision wins; a second Technician sees "already decided". | M |
| FR-47 | Technician scope | When creating or editing a Technician, the Administrator selects **one or more equipment categories** as that Technician's scope. | M |
| FR-48 | Equipment ownership | Optionally, the Administrator marks individual equipment items **in the Technician's scope** as owned by that Technician. An item can have more than one owner. | S |
| FR-49 | Ownership overview | The Administrator's equipment list shows each item's owners, and flags items that have no owner (requests for them cannot be decided). | S |

### Status names shown to users

| Stored value | Label in the UI | Meaning |
|--------------|-----------------|---------|
| `qualifications.source = DEFAULT_RULE` | **Default access** | Granted automatically at first sign-in by a default access rule (FR-43). |
| `qualifications.source = REQUEST` | **Approved request** | Granted when an owning Technician approved the user's request (FR-46). |
| `qualifications.source = MANUAL` | **Added by technician** | Granted directly by a Technician (FR-13). |
| `qualification_requests.status = PENDING` | **Awaiting approval** | Sent, not yet decided. |
| `qualification_requests.status = REJECTED` | **Not approved** | Rejected, with the Technician's reason. |
| `qualification_requests.status = APPROVED` | (not listed as a request) | Shown as an *Approved request* qualification instead. |
| `qualification_requests.status = CANCELLED` | (hidden) | Cancelled by the user, or by the system (BR-16). |

### Business rules

| ID | Rule |
|----|------|
| BR-12 | A Technician may switch equipment between Available and Maintenance, and grant or revoke qualifications directly, **only for equipment whose category is in their scope**. (Restricts FR-13, FR-14, FR-15.) |
| BR-13 | Only an **owner** of the equipment may approve or reject a qualification request for it. Ownership must lie inside the Technician's scope: removing a category from a scope also removes the Technician's ownership of equipment in that category. |
| BR-14 | A user can have at most **one pending request** per equipment item, cannot request equipment they are already qualified for, and cannot request retired equipment. |
| BR-15 | Default rules are applied **once**, at first login. A rule matches when every condition that is filled in matches the profile. Grants are idempotent: an existing active qualification is left as it is. |
| BR-16 | Retiring equipment, or deactivating the requesting user, cancels their pending requests with a recorded reason. |

### New use cases

| ID | Use case | Actor |
|----|----------|-------|
| UC-16 | Request Equipment Access | Researcher, Student |
| UC-17 | Decide Qualification Request | Technician (owner) |
| UC-18 | Manage Default Access Rules | Administrator |
| UC-19 | Assign Technician Scope and Ownership | Administrator |

### Changes to the permissions table (Chapter 01, Table A.13)

| Function | Admin | Technician | Researcher | Student |
|----------|:-----:|:----------:|:----------:|:-------:|
| Manage default access rules | ✓ | — | — | — |
| Assign technician scope and ownership | ✓ | — | — | — |
| Set Available / Maintenance | — | ✓ *in scope* | — | — |
| Grant / revoke qualifications | — | ✓ *in scope* | — | — |
| Request equipment access | — | — | ✓ | ✓ |
| Approve / reject qualification requests | — | ✓ *owner only* | — | — |

### Data model changes

| Change | Purpose |
|--------|---------|
| New `faculties` (faculty_id, name) lookup table | FR-41 |
| `users` + `faculty_id` FK, `year_of_study` TINYINT NULL, `specialization` VARCHAR(100) NULL, `defaults_applied_at` DATETIME NULL | FR-41, FR-43, BR-15 |
| New `equipment_categories` (category_id, name); `equipment.category` becomes `category_id` FK | FR-47 needs categories as real records, not free text |
| New `default_access_rules` (rule_id, faculty_id, role_id NULL, year_of_study NULL, specialization NULL, is_active, created_by, created_at) and `default_access_rule_equipment` (rule_id, equipment_id) | FR-42 |
| New `qualification_requests` (request_id, user_id, equipment_id, reason, status ENUM('PENDING','APPROVED','REJECTED','CANCELLED'), decided_by, decided_at, rejection_reason, cancel_reason, created_at) with a generated `open_key` UNIQUE on (user_id, equipment_id, open_key) | FR-44 – FR-46, BR-14 (same pattern as `qualifications.active_key`) |
| New `technician_categories` (user_id, category_id) | FR-47 |
| New `equipment_owners` (equipment_id, user_id, assigned_by, assigned_at) | FR-48, BR-13 |
| `qualifications` + `source` ENUM('MANUAL','DEFAULT_RULE','REQUEST'), `request_id` NULL; `granted_by` becomes NULL-able for system grants | FR-43, FR-46 |

### Open questions, and what the system does now

1. **Equipment with no owner:** where does a request go? It waits. The Administrator's equipment list shows "No owner" with the number of waiting requests, and the Administrator then assigns an owner (FR-49).
2. **Profile changes:** if a Student moves to the next year, should the new year's default rules be applied? No: BR-15 applies them only once. The user requests anything else they need.
3. **Researchers' "year":** Researchers have no year of study. Should rules use programme level (MPhil / PhD / staff) instead? Not built: rules for Researchers use faculty and specialization.
4. **Removing a rule:** should qualifications already granted by it stay or be revoked? They stay. Rules are deactivated, not deleted.
5. **Notification:** should Technicians see a count badge in the sidebar for new requests? The count is on the dashboard card, not in the sidebar.

### Planning

CR-02 is built, and the earlier previews with sample data are gone. A new installation gets the tables from `database/schema.sql`.
An existing `lers` database needs `database/update-cr02.sql` once, run as root after a backup. It keeps the data:

- Technicians who already exist get every category as their scope, and own nothing until the Administrator sets it.
- Accounts that have signed in before don't get default access. Lab Users have no faculty until the Administrator edits their account.
- An account without a faculty gets its default access at the first sign-in after the faculty is filled in, if it never got it before.

---

## CR-03 – Researcher priority on high-demand equipment

**Reason:** some equipment is in high demand, and Researchers (postgraduate and faculty users) get priority on it.
Under the proposal's hybrid approval, *every* booking for flagged equipment waited for the Administrator, which slowed Researchers down with no benefit.
Now only Student bookings for that equipment need approval.

**Scope note:** the proposal lists "role-based duration/priority-window booking limits" as out of scope (v2).
This change is narrower than that: it adds no time windows or duration limits, only *who* needs approval on a flagged item.

| ID | Change |
|----|--------|
| FR-10 (amended) | The Administrator marks individual equipment as **high demand** ("requires approval"). In the UI the flag reads *High demand: Students need approval*. |
| BR-05 (amended) | A booking for **non-flagged** equipment auto-confirms. A booking for **flagged** equipment becomes PENDING_APPROVAL **when the booker is a Student**, and auto-confirms when the booker is a Researcher. The role is read from the database inside the booking transaction. |
| FR-26 / FR-27 (amended) | Auto-confirmation and approval routing follow the amended BR-05. |
| FR-23 (UI) | In the booking form, flagged equipment shows *(needs Admin approval)* to Students and *(high demand)* to Researchers. |
| BR-04 (amended) | On flagged equipment, a Student's **PENDING_APPROVAL** request does **not** block a Researcher: the Researcher's booking is confirmed even if it overlaps the waiting request. It still blocks other Students. CONFIRMED, IN_USE and live HELD bookings block everyone, as before. |
| FR-28 (amended) | **Approve** re-checks the slot inside the transaction. If a confirmed booking (for example a Researcher's) now overlaps the request, approval is refused and the Approval Queue marks the request as a **time conflict**, naming who booked it and when. |
| FR-28 (amended, message) | The rejection reason is a **message to the Student** and can tell them which other time to request. For a time conflict the message is pre-filled ("A Researcher has priority on this equipment and has booked this time. Please request a different time, for example …"), using the next free slot of the same length on that equipment (later the same day first, then up to 7 days ahead, inside lab hours). The Administrator can edit it before rejecting. The Student then makes a new booking for that time, which goes through all the normal checks. |

No database change: the existing `equipment.requires_approval` flag and `reservations.rejection_reason` column are reused.

**Example (demo data):** K. Silva asks for FM-01 09:00–11:00. Later, Demo Researcher books FM-01 10:00–11:00
and is confirmed at once. In the Approval Queue, K. Silva's request shows **time conflict**; Approve is not offered.
The Administrator selects **Reject**; the message is pre-filled asking K. Silva to request the next free two-hour slot instead.

**Demo data:** *Fluorescence Microscope FM-01* (Imaging) is flagged, and both demo Lab Users are qualified for it,
so the Student → approval queue → Approve / Reject flow can be shown.

**Future option (not built):** store the suggested time as structured data, so the Student can book it with one click instead of reading it from the message.

---

## CR-04 – Design changes found when checking the app against Chapter 01

**Reason:** the finished app was compared with every Chapter 01 requirement on 30 December 2026 (`requirements-check.md`).
In these places the app differs from Chapter 01 on purpose.

| ID | Change | Why |
|----|--------|-----|
| NFR-16 (withdrawn) | There are no JSON endpoints, so there is no `{success, data, error}` format and no list of error codes. Forms are sent to the server, which answers with a page or a redirect and a plain-language message. The `JsonResponse` class in Chapter 01 (B.1 and B.2.2) was not built. | Every screen works with normal pages, so a second interface would only add code to maintain and secure. |
| NFR-19 (amended) | A new installation runs **two** scripts: `database/schema.sql` (tables), then `database/seed.sql` (root Administrator and demo data). | The tables can be installed without the demo data, and the automated tests use the same two files. |
| FR-03 (amended) | The forced password change applies to accounts the Administrator creates or resets. The **seeded demo accounts**, including the root Administrator, are not forced to change their password. | The demo accounts must work straight away with the password written in `seed.sql`. **Before real use, change the Administrator's password and deactivate the other demo accounts.** |
| FR-34, BR-08 (amended) | When a user is deactivated while checked in, the system checks them out at that moment. | They can no longer sign in to check out, so the session would stay open for ever. |

---

## CR-05 – Equipment handover by Technicians, no-show corrections and analytics

**Status:** agreed and built on 30 December 2026.

**Reason:** today Lab Users check themselves in and out, so nobody confirms the real times or the condition of the equipment.
The Administrator can compare booked with actual hours, but can't see how long equipment was out of use, or what each user borrowed.

### New concepts

| Term | Meaning |
|------|---------|
| **Collection** | The Technician hands the equipment to the user. Replaces check-in. |
| **Return** | The Technician takes the equipment back. Replaces check-out. |
| **Condition** | How the equipment is at collection and at return: **Good**, **Minor issue**, **Damaged** or **Not working** (from best to worst). |
| **Overdue** | Not returned within 15 minutes after the booking ends. A label worked out from the times, not a stored status. |
| **Correction** | A later change to a usage record by a Technician, with a reason. |
| **Out of use** | The equipment is in Maintenance, because of **planned maintenance** or because it is **broken**. |

### Changed requirements

| ID | Change |
|----|--------|
| FR-31 (amended) | The **Technician**, not the Lab User, records the collection. The system saves the time, the condition and the Technician, and the reservation becomes IN_USE. |
| FR-32 (amended) | The **Technician** records the return in the same way, and the reservation becomes COMPLETED, shown as **Used**. The Lab User's Check in and Check out buttons are removed. The Lab User still sees the status and times. |
| FR-33, BR-07 (amended) | Collection is allowed from 10 minutes before the start until the **end** of the booking. A CONFIRMED reservation with no collection by its end becomes NO_SHOW. Before, this happened 15 minutes after the start. The 10 minutes before the start can't be used while another user's booking still runs. |
| FR-34, BR-08 (amended) | A return can be recorded at any time after the collection, early or late. Deactivating a user **no longer** closes their open session (this replaces the CR-04 change): it stays open until a Technician records the return. |
| FR-38 (amended) | The "not checked out" list becomes the **overdue** list. |
| FR-38 (count) | The number of overdue bookings in the reports includes equipment that came back late, not only equipment that is still out. |
| FR-39 (amended) | Every report in this change can be exported as CSV. |
| BR-09 (amended) | The system also cancels a booking that has **started but was not collected**, until its end. Before, this stopped 15 minutes after the start. |

### New functional requirements

| ID | Name | Description | Priority |
|----|------|-------------|----------|
| FR-50 | Handover page | Technicians have a **Handovers** page for equipment in their scope: bookings to collect today, equipment that is out now, overdue equipment (first), and recent no-shows and returns. | M |
| FR-51 | Record the condition | The Technician chooses a condition at collection and at return. A note is required for every condition except Good. | M |
| FR-52 | Damaged at return | When the condition at return is Damaged or Not working, the system asks whether to set the equipment to Maintenance as broken, and shows how many upcoming bookings that cancels. The Technician decides. | M |
| FR-53 | Mark as no-show early | From 15 minutes after the start, the Technician can mark an uncollected booking as a no-show, which frees the rest of the time for others. | S |
| FR-54 | Correct a usage record | The Technician can enter the real times and conditions for a NO_SHOW, or change them on a Used booking. With both times, a no-show becomes **Used**. With only a collection time, because the equipment is still out, it becomes IN_USE. | M |
| FR-55 | Equipment status history | Each change between Available, Maintenance and Retired is saved with its time and the person. Setting Maintenance asks for a reason: planned maintenance or broken. | M |
| FR-56 | Equipment analytics | For a date range, per item and grouped by category: times used, hours in use, hours idle, hours out of use, and the **current status**. Can be filtered by category. | M |
| FR-57 | User analytics | For a date range, per Lab User: times borrowed, borrowings per week, overdues, damages and no-shows. Opening a user lists each item borrowed with its booked and actual times and conditions. | M |
| FR-58 | Comparison reports | For a date range: (a) booked hours against actual hours, (b) the same figures by week or month, (c) hours in use against hours out of use, split into planned maintenance and broken. | M |

FR-56 – FR-58 are for the Administrator only. The existing report by role (FR-36, FR-37) stays.

### New business rules

| ID | Rule |
|----|------|
| BR-17 | Any Technician whose **scope** covers the equipment may record collections and returns, mark no-shows and make corrections. Ownership is not needed. |
| BR-18 | One item can be with only one user at a time. The next collection is refused until the earlier return is recorded. |
| BR-19 | If a booking can't be collected because the equipment was **still with an earlier user** when it ended, it becomes CANCELLED with the reason "Equipment was not returned in time". It is **not** a no-show. |
| BR-20 | A correction needs a reason. The collection must be at a time BR-07 allows, the return must be after the collection, no time can be in the future, and the times can't overlap another session on the same item. The old values, the Technician and the time of the change are kept. |
| BR-21 | A return counts as **damage** for the user only when it is Damaged or Not working **and** worse than at collection. |
| BR-22 | Available, idle and out-of-use hours are measured inside lab hours (08:00 – 18:00, every day), and time when the item is Retired is left out. **Idle** = lab hours − in use − out of use. Booked against actual hours uses the full session, also after 18:00. |

### New and changed use cases

| ID | Use case | Actor |
|----|----------|-------|
| UC-05 (amended) | Record Collection and Return | Technician (in scope) |
| UC-06 (amended) | Generate Usage Report, now with FR-56 – FR-58 | Administrator |
| UC-20 | Correct a Usage Record | Technician (in scope) |
| UC-21 | Mark a No-show Early | Technician (in scope) |

### Changes to the permissions table (Chapter 01, Table A.13)

| Function | Admin | Technician | Researcher | Student |
|----------|:-----:|:----------:|:----------:|:-------:|
| Record collection and return | — | ✓ *in scope* | — | — |
| Mark a no-show early, correct a usage record | — | ✓ *in scope* | — | — |
| Equipment, user and comparison reports | ✓ | — | — | — |

### Data model changes

| Change | Purpose |
|--------|---------|
| `usage_sessions` + `condition_out`, `condition_in` ENUM('GOOD','MINOR_ISSUE','DAMAGED','NOT_WORKING') NULL, `note_out`, `note_in` VARCHAR(255) NULL, `collected_by`, `returned_by` FK NULL | FR-31, FR-32, FR-51 |
| New `usage_corrections` (correction_id, reservation_id, old and new status, times, conditions and notes, reason, corrected_by, corrected_at) | FR-54, BR-20 |
| New `equipment_status_history` (history_id, equipment_id, status, reason ENUM('PLANNED','BROKEN') NULL, note, changed_by NULL, started_at, ended_at NULL) | FR-55, FR-56, FR-58 |

`check_in_at` and `check_out_at` keep their names. A new installation gets the tables from `database/schema.sql`. An existing `lers` database needs `database/update-cr05.sql` once, run as root after a backup, and after `update-cr02.sql` if it never had that. It keeps the data and also runs in MySQL Workbench's safe update mode.

### Limits

1. Out-of-use hours are known only from the day the update is installed. Earlier hours are shown in a **Not recorded** column, not as zero. For equipment in Maintenance on that day the reason is not known either, so it counts as out of use without a reason.
2. Sessions from before the update have no condition or Technician, and show **not recorded**.
3. Existing no-shows keep their status. A Technician can correct them.
4. Every day counts as a lab day, because LERS accepts bookings at weekends. In a lab that closes at weekends, idle time looks too high.
5. If a Technician forgets to record a collection, the user is shown as a no-show until it is corrected.
