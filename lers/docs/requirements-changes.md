# LERS – Requirement changes after Chapter 01

Chapter 01 (Background Analysis and System Design) is the submitted baseline.
This file records every requirement added or changed since then, with new IDs
that continue the Chapter 01 numbering (last baseline IDs: FR-40, BR-11, UC-15, NFR-20).

| CR | Title | Status |
|----|-------|--------|
| CR-01 | Self-registration for Lab Users | Implemented (interim) |
| CR-02 | Default access, equipment requests, technician scope and ownership | Planned – UI previews only |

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
| FR-44 | Request equipment access | The Lab User dashboard has a **Request Equipment** card. The user selects an item they are not yet qualified for, adds an optional reason (≤ 255 characters) and submits. The card lists the user's requests with their status (Pending, Approved, Rejected with reason, Cancelled). A pending request can be cancelled. | M |
| FR-45 | Request routing | A request is shown only to the Technicians who **own** the requested equipment. | M |
| FR-46 | Decide qualification requests | The Technician dashboard has a **Qualification Requests** card listing pending requests for equipment they own, with the requester's role, faculty, year and reason. **Approve** creates the qualification (granter = that Technician). **Reject** requires a reason, which the user sees. The first decision wins; a second Technician sees "already decided". | M |
| FR-47 | Technician scope | When creating or editing a Technician, the Administrator selects **one or more equipment categories** as that Technician's scope. | M |
| FR-48 | Equipment ownership | Optionally, the Administrator marks individual equipment items **in the Technician's scope** as owned by that Technician. An item can have more than one owner. | S |
| FR-49 | Ownership overview | The Administrator's equipment list shows each item's owners, and flags items that have no owner (requests for them cannot be decided). | S |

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

### Proposed data model changes

| Change | Purpose |
|--------|---------|
| New `faculties` (faculty_id, name) lookup table | FR-41 |
| `users` + `faculty_id` FK, `year_of_study` TINYINT NULL, `specialization` VARCHAR(100) NULL, `defaults_applied_at` DATETIME NULL | FR-41, FR-43, BR-15 |
| New `equipment_categories` (category_id, name); `equipment.category` becomes `category_id` FK | FR-47 needs categories as real records, not free text |
| New `default_access_rules` (rule_id, faculty_id, role_id NULL, year_of_study NULL, specialization NULL, is_active, created_by, created_at) and `default_access_rule_equipment` (rule_id, equipment_id) | FR-42 |
| New `qualification_requests` (request_id, user_id, equipment_id, reason, status ENUM('PENDING','APPROVED','REJECTED','CANCELLED'), decided_by, decided_at, rejection_reason, created_at) with a generated `open_key` UNIQUE on (user_id, equipment_id, open_key) | FR-44 – FR-46, BR-14 (same pattern as `qualifications.active_key`) |
| New `technician_categories` (user_id, category_id) | FR-47 |
| New `equipment_owners` (equipment_id, user_id, assigned_by, assigned_at) | FR-48, BR-13 |
| `qualifications` + `source` ENUM('MANUAL','DEFAULT_RULE','REQUEST'), `request_id` NULL; `granted_by` becomes NULL-able for system grants | FR-43, FR-46 |

### Open questions

1. **Equipment with no owner:** where does a request go? The proposal here is that it is shown to the Administrator as "no owner", who then assigns one (FR-49).
2. **Profile changes:** if a Student moves to the next year, should the new year's default rules be applied? BR-15 currently applies them only once.
3. **Researchers' "year":** Researchers have no year of study. Should rules use programme level (MPhil / PhD / staff) instead?
4. **Removing a rule:** should qualifications already granted by it stay (current proposal) or be revoked?
5. **Notification:** should Technicians see a count badge in the sidebar for new requests?

### Planning

The UI for CR-02 is in the system now as **previews with sample data**. The back end belongs with
qualification gating in **Chapter 06** of the work plan, because it changes how qualifications are granted.
