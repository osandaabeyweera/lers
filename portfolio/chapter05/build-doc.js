// Builds Chapter 05 (Hitting a Wall – First Feature Implementation and Git Workflow) as .docx.
//   node build-doc.js
// Same styles as Chapter 04, plus PNG figures (as in Chapter 02).
// GitHub details: GH_USER / REPO_URL below (env vars override). If emptied, highlighted placeholders are printed.
// GitHub screenshots are added automatically when screenshots/07-09 gh PNGs exist.
const fs = require("fs");
const path = require("path");
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell,
  WidthType, ShadingType, BorderStyle, PageBreak, Footer, Header, PageNumber,
  LevelFormat, VerticalAlign, TableLayoutType, ImageRun,
} = require("docx");

const ROOT = __dirname;
const FONT = "Times New Roman";
const CONTENT_W = 9026; // A4 width 11906 - 2 * 1440 margins (DXA)
const GREY = "D9D9D9";
const LIGHT = "F2F2F2";
const TITLE = "Hitting a Wall – First Feature Implementation and Git Workflow";

const GH_USER = process.env.GH_USER || "osandaabeyweera";
const REPO_URL = process.env.REPO_URL || "https://github.com/osandaabeyweera/lers";
const ghUser = GH_USER || "[GitHub username]";
const repoUrl = REPO_URL || "[repository link]";

// ---------- inline markup: **bold**, _italic_, `code` ----------
function runs(text, base = {}) {
  const out = [];
  const re = /(\*\*[^*]+\*\*|(?<![A-Za-z0-9])_[^_]+?_(?![A-Za-z0-9])|`[^`]+`)/g;
  let last = 0, m;
  const plain = (t) => {
    // highlight unfilled placeholders so they cannot be missed
    t.split(/(\[GitHub username\]|\[repository link\])/).forEach((s) => {
      if (!s) return;
      const ph = s === "[GitHub username]" || s === "[repository link]";
      out.push(new TextRun({ text: s, ...base, ...(ph ? { highlight: "yellow", bold: true } : {}) }));
    });
  };
  while ((m = re.exec(text))) {
    if (m.index > last) plain(text.slice(last, m.index));
    const t = m[0];
    if (t.startsWith("**")) out.push(new TextRun({ text: t.slice(2, -2), bold: true, ...base }));
    else if (t.startsWith("`")) out.push(new TextRun({ text: t.slice(1, -1), font: "Consolas", size: 18, ...base }));
    else out.push(new TextRun({ text: t.slice(1, -1), italics: true, ...base }));
    last = m.index + t.length;
  }
  if (last < text.length) plain(text.slice(last));
  return out;
}

const P = (text, opts = {}) => new Paragraph({ children: runs(text, opts.run), spacing: { after: 200, line: 264 }, alignment: opts.align ?? AlignmentType.JUSTIFIED, ...opts.para });
const H1 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun(t)] });
const H2 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(t)] });
const H3 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_3, children: [new TextRun(t)] });
const bullet = (t) => new Paragraph({ children: runs(t), numbering: { reference: "bullets", level: 0 }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 100, line: 252 } });
const afterTable = () => new Paragraph({ spacing: { before: 0, after: 240 }, children: [] });
const pageBreak = () => new Paragraph({ children: [new PageBreak()] });

let tableNo = 0, figNo = 0;
const tableCaption = (title) => { tableNo++; return new Paragraph({ children: [new TextRun({ text: `Table 5.${tableNo} – ${title}`, bold: true, size: 20 })], spacing: { before: 240, after: 140 }, keepNext: true }); };

const border = { style: BorderStyle.SINGLE, size: 4, color: "808080" };
const borders = { top: border, bottom: border, left: border, right: border };

function cell(content, width, opts = {}) {
  const paras = (Array.isArray(content) ? content : [content]).map((c) =>
    new Paragraph({ children: runs(String(c), { size: opts.size ?? 18, bold: opts.bold }), spacing: { after: 20, line: 240 } }));
  return new TableCell({
    children: paras, width: { size: width, type: WidthType.DXA }, borders,
    shading: opts.fill ? { type: ShadingType.CLEAR, fill: opts.fill, color: "auto" } : undefined,
    margins: { top: 40, bottom: 40, left: 80, right: 80 }, verticalAlign: VerticalAlign.TOP,
  });
}

function table(headers, rows, rel) {
  const total = rel.reduce((a, b) => a + b, 0);
  const widths = rel.map((r) => Math.floor((r / total) * CONTENT_W));
  widths[widths.length - 1] += CONTENT_W - widths.reduce((a, b) => a + b, 0);
  const trs = [new TableRow({ tableHeader: true, children: headers.map((h, i) => cell(h, widths[i], { bold: true, fill: GREY })) })];
  rows.forEach((r) => trs.push(new TableRow({ cantSplit: true, children: r.map((c, i) => cell(c, widths[i], { fill: i === 0 ? LIGHT : undefined, bold: i === 0 })) })));
  return new Table({ width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: widths, rows: trs, layout: TableLayoutType.FIXED });
}

const caption = (title, desc) => [
  new Paragraph({ children: [new TextRun({ text: `Figure 5.${figNo} – ${title}`, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 100, after: 40 }, keepNext: true }),
  new Paragraph({ children: runs(desc, { size: 20 }), alignment: AlignmentType.CENTER, spacing: { after: 200 } }),
];

// Monospace listing in a light box, captioned as a figure.
function listing(title, lines, desc) {
  figNo++;
  const box = { style: BorderStyle.SINGLE, size: 4, color: "A6A6A6", space: 4 };
  const paras = lines.map((l, i) => new Paragraph({
    keepNext: true, keepLines: true,
    shading: { type: ShadingType.CLEAR, fill: LIGHT, color: "auto" },
    border: { top: i === 0 ? box : undefined, bottom: i === lines.length - 1 ? box : undefined, left: box, right: box },
    spacing: { before: i === 0 ? 120 : 0, after: 0, line: 228 }, indent: { left: 120, right: 120 },
    children: [new TextRun({ text: l || " ", font: "Consolas", size: 16 })],
  }));
  return [...paras, ...caption(title, desc)];
}

// PNG screenshot, captioned as a figure.
function pngSize(file) { const b = fs.readFileSync(file); return { w: b.readUInt32BE(16), h: b.readUInt32BE(20) }; }
function figure(title, rel, desc, maxHeightIn = 3.6) {
  figNo++;
  const file = path.join(ROOT, rel);
  const { w, h } = pngSize(file);
  let wIn = 6.27, hIn = (wIn * h) / w;
  if (hIn > maxHeightIn) { hIn = maxHeightIn; wIn = (hIn * w) / h; }
  const imgBorder = { style: BorderStyle.SINGLE, size: 4, color: "A6A6A6", space: 1 };
  return [
    new Paragraph({
      alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 120 },
      border: { top: imgBorder, bottom: imgBorder, left: imgBorder, right: imgBorder },
      children: [new ImageRun({ type: "png", data: fs.readFileSync(file), transformation: { width: Math.round(wIn * 96), height: Math.round(hIn * 96) } })],
    }),
    ...caption(title, desc),
  ];
}
const has = (rel) => fs.existsSync(path.join(ROOT, rel));


// =====================================================================
// CONTENT
// =====================================================================
const body = [];

// ---------- Cover ----------
body.push(
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Independent Study (MIT4301)", size: 28 })] }),
  new Paragraph({ spacing: { before: 600 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Laboratory Equipment Reservation System (LERS)", bold: true, size: 44 })] }),
  new Paragraph({ spacing: { before: 300 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Portfolio – Chapter 05", size: 32 })] }),
  new Paragraph({ spacing: { before: 120 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Hitting a Wall", size: 32, bold: true })] }),
  new Paragraph({ spacing: { before: 60 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "First Feature Implementation and Git Workflow", size: 28 })] }),
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Index Number: 24550442", size: 26 })] }),
  pageBreak(),
);

// ---------- 5.1 ----------
body.push(H1("Chapter 05 – Hitting a Wall"));
body.push(H2("5.1 Introduction"));
body.push(P("Chapter 04 ended with a tested schema and a promise: the next step would be the first real feature, booking a piece of equipment (FR-20 to FR-24). This chapter describes that feature and its input validation, and explains two CRUD modules in detail: **Reservations**, used by Researchers and Students, and **Equipment**, used by the Administrator. It also describes how I use Git and GitHub to manage the project."));
body.push(P("The title is honest. The forms and queries were the easy part. I hit a wall when I asked what happens if two people press _Confirm booking_ at the same moment, and when I tried to build the two-step “hold, then commit” flow exactly as I had drawn it in Chapter 01. Section 5.4 describes both walls and how I got past them."));

// ---------- 5.2 ----------
body.push(H2("5.2 The first feature: booking equipment"));
body.push(P("A Lab User chooses an item, a date, a start and end time and an optional purpose. The system then either confirms the booking, sends it to the Administrator’s approval queue (a Student booking high-demand equipment, BR-05 as changed by CR-03), or refuses it with a reason. Every request passes through three layers, each with its own job (Figure 5.1)."));
body.push(...listing("Path of one booking request through the layers", [
  "Browser form (Bootstrap)          → guides the user: only valid slots, unbookable items disabled",
  "  │  POST /reservations  + CSRF token",
  "ReservationController::validate() → checks the FORMAT of every field (BR-01)",
  "  │  clean values only",
  "ReservationService::book()        → checks the RULES inside one transaction (BR-02, BR-04, BR-05)",
  "  │  BEGIN … SELECT … FOR UPDATE … INSERT … COMMIT",
  "MySQL schema (Chapter 04)         → last line of defence: CHECK, FK, ENUM, UNIQUE",
], "Each layer assumes the one before it can be bypassed."));
body.push(P("The browser checks are for convenience only. A user can edit the HTML or send a request with a tool such as curl, so every rule is checked again on the server. The form is marked `novalidate`, so the server’s messages are the ones the user sees, in the same style for every field. A token from `Csrf::field()` is sent with every POST and checked by the Router before any controller runs. This stops another website from submitting the form on the user’s behalf."));

// ---------- 5.3 ----------
body.push(H2("5.3 CRUD operations and their validation"));
body.push(P("Both modules follow the same pattern. The URL and method choose a controller method (`routes.php`). The controller checks the role and validates the input. SQL is used only through prepared statements, so a value can never change a query (NFR-02). Neither module ever deletes a row: “delete” means cancelling a booking or retiring an item (BR-10), so the history behind the reports (FR-35) is kept."));
body.push(tableCaption("The two CRUD modules"));
body.push(table(
  ["Operation", "CRUD 2 – Reservations (Lab Users)", "CRUD 1 – Equipment (Administrator)"],
  [
    ["Create", "`POST /reservations` → `ReservationService::book()` (FR-20, FR-21)", "`POST /admin/equipment` → `Equipment::create()` (FR-09)"],
    ["Read", "`GET /reservations` → `Reservation::forUser()`, upcoming and past (FR-23)", "`GET /admin/equipment` → `Equipment::search()` with text and status filter (FR-12)"],
    ["Update", "`POST /reservations/{id}` → `ReservationService::reschedule()`", "`POST /admin/equipment/{id}` → `Equipment::update()` (FR-10)"],
    ["Delete (soft)", "`POST /reservations/{id}/cancel` → status CANCELLED (FR-24)", "`POST /admin/equipment/{id}/retire` → status RETIRED, future bookings cancelled (FR-11, BR-09)"],
  ],
  [14, 43, 43],
));
body.push(afterTable());

// 5.3.1 Create reservation
body.push(H3("5.3.1 Create – booking equipment"));
body.push(P("`store()` first calls `Auth::requireRole()`, so only Researchers and Students reach it. It then runs `validate()`, which checks only the **format** of the input. Table 5.2 lists each check and the message the user sees. The form is not trusted: the start and end times must be values from the slot list built from `LAB_OPEN`, `LAB_CLOSE` and `SLOT_MINUTES` in `config.php` (NFR-17), so a time such as 09:17 or 22:00 sent by an edited form is refused."));
body.push(tableCaption("Format validation in ReservationController::validate()"));
body.push(table(
  ["Field", "Rule", "Message shown"],
  [
    ["Equipment", "A positive id must be chosen (Create only).", "Choose the equipment you want to book."],
    ["Date", "Must parse as `Y-m-d` and format back to the same text, so 2026-02-30 is refused.", "Choose a valid date."],
    ["From", "One of the 30-minute slots from 08:00, but not the closing time (BR-01).", "Choose a start time between 08:00 and the last slot."],
    ["To", "One of the slots up to 18:00, and later than From.", "The end time must be after the start time."],
    ["Purpose", "Optional, trimmed, at most 255 characters (column size).", "Keep the purpose under 255 characters."],
    ["Date + From", "The booking must start in the future, checked against the server clock.", "The booking must start in the future."],
  ],
  [16, 50, 34],
));
body.push(afterTable());
body.push(P("When a field fails, the controller answers with HTTP **422**, shows the form again with the values the user typed, and marks each wrong field in red with its own message (Figure 5.2). The user does not lose their input."));
body.push(...figure("Server-side validation of the booking form", "screenshots/01-booking-validation.png",
  "No equipment chosen and an end time before the start time: both fields are marked and explained (HTTP 422).", 3.4));
body.push(P("Only clean values reach `ReservationService::book()`, which checks the **business rules**. These depend on the database, so they are checked inside the transaction described in Section 5.4.1, in this order:"));
body.push(bullet("The equipment exists and is AVAILABLE, not under maintenance or retired (BR-02)."));
body.push(bullet("The user holds an active qualification for it (BR-02). The booking form already disables items the user is not qualified for, but this check does not depend on the form."));
body.push(bullet("The user’s role is read from the `users` table, never from the browser, because it decides whether approval is needed."));
body.push(bullet("No other blocking reservation overlaps the requested time (BR-04). Two bookings overlap when `new.start < existing.end AND new.end > existing.start`. This also catches a booking that completely contains another one."));
body.push(bullet("The result is CONFIRMED, or PENDING_APPROVAL for a Student on high-demand equipment (BR-05, CR-03)."));
body.push(P("A rule failure throws a `BookingException`. The transaction is rolled back and the form shows the reason in a red banner (Figure 5.4). A successful booking redirects to _My reservations_ with a confirmation message (Figure 5.3). Redirecting after a POST means that refreshing the page cannot submit the same booking twice."));
body.push(...figure("Create succeeded: the new booking appears in My reservations", "screenshots/02-booking-created.png",
  "The Researcher booked the Compound Microscope MC-01 on 14 December, 09:00–10:30. It is CONFIRMED at once because MC-01 does not need approval.", 2.9));
body.push(...figure("Create refused by the overlap rule", "screenshots/03-booking-overlap.png",
  "A second booking for MC-01 from 10:00 to 11:00 overlaps the 09:00–10:30 booking. The format checks passed, so the rule check in the service refused it.", 3.4));

// 5.3.2 Read
body.push(H3("5.3.2 Read – my reservations"));
body.push(P("`Reservation::forUser()` returns only the signed-in user’s own bookings, joined with the equipment name, tag and location. MySQL also calculates two flags in the same query: `is_upcoming`, which splits the list into _Upcoming_ and _Past_, and `can_change`, which decides whether the _Actions_ menu offers Change and Cancel. Because the database decides this with `NOW()`, the page and the server always agree about what can still be changed. When a single booking is opened, `findForUser()` searches by **both** reservation id and user id. Typing another user’s booking number into the address bar therefore returns 404 Not Found. It does not confirm that the booking exists."));

// 5.3.3 Update
body.push(H3("5.3.3 Update – changing a booking"));
body.push(P("The update form is the same form, filled with the current values. The equipment is shown as plain text and cannot be changed: changing it would mean a different qualification and a different approval, so the user cancels and books again instead. The same `validate()` runs (without the equipment check), and then `ReservationService::reschedule()`:"));
body.push(bullet("locks and loads the booking with `WHERE reservation_id = ? AND user_id = ?`, so a user can only change their own booking;"));
body.push(bullet("refuses the change unless the booking is CONFIRMED or PENDING_APPROVAL and has not started yet;"));
body.push(bullet("runs the same rule checks as Create, but **excludes the booking itself** from the overlap check. Otherwise, moving 09:00–10:30 to 10:00–11:30 would clash with the booking’s own old time;"));
body.push(bullet("clears `decided_by` and `decided_at`, so a Student’s new time on high-demand equipment returns to the approval queue instead of keeping an approval given for a different time."));
body.push(...figure("Update succeeded", "screenshots/04-booking-updated.png",
  "The same booking moved to 13:00–14:30. The flash message states the outcome: confirmed straight away, or sent for approval again.", 2.9));

// 5.3.4 Delete
body.push(H3("5.3.4 Delete – cancelling a booking"));
body.push(P("_Cancel_ opens a confirmation dialog and then posts to `/reservations/{id}/cancel`. The booking is not deleted. Its status becomes CANCELLED, and the user, the time and the reason are recorded (FR-24). CANCELLED is not a blocking status, so the slot is free for others immediately. The same ownership and “not started yet” checks as Update apply. Cancelling is a POST, never a GET link, so a browser preloading a page or a crawler following links cannot cancel a booking by accident."));

// 5.3.5 Equipment
body.push(H3("5.3.5 The second module: Equipment"));
body.push(P("The Administrator manages equipment on one page: the list on the left and a slide-in form for Add and Edit (Figure 5.6). `EquipmentController::validate()` trims every text field, converts the asset tag to capital letters, and treats an unticked checkbox as 0, because browsers do not send unticked checkboxes at all."));
body.push(tableCaption("Validation of the equipment form (Create and Update)"));
body.push(table(
  ["Field", "Rule", "Why"],
  [
    ["Asset tag", "Regular expression `^[A-Z]{2,4}-\\d{2,3}$`, and not used by another item.", "Tags are printed on labels and used in search, so they follow one format, for example SP-01 (FR-09)."],
    ["Name", "Required, at most 100 characters.", "Matches the column; an empty name cannot appear in lists."],
    ["Category", "Must be one of `EQUIPMENT_CATEGORIES` in `config.php`.", "An edited form cannot invent a category."],
    ["Location", "Required, at most 100 characters.", "Users need to know where to go."],
    ["Description", "Optional, at most 1000 characters; empty is stored as NULL.", "Free text with an upper limit."],
    ["High demand", "Checkbox: present = 1, absent = 0.", "Turns on Student approval (CR-03)."],
  ],
  [16, 42, 42],
));
body.push(afterTable());
body.push(...figure("Equipment Create: several validation errors at once", "screenshots/05-equipment-validation.png",
  "“spectro1” was converted to SPECTRO1 and then refused by the format rule; name, category and location were missing. The panel reopens with every message.", 3.4));
body.push(P("The asset tag needs **two** checks. `Equipment::tagExists()` gives a friendly message before the INSERT (Figure 5.7). But two Administrators could add the same tag at the same moment, and both pre-checks would pass. The `UNIQUE` key from Chapter 04 is therefore the real guarantee. The controller catches SQLSTATE 23000 and shows the same message, instead of an error page. On Update, `tagExists()` ignores the item being edited, so saving an item without changing its tag is not reported as a duplicate. Retired items cannot be edited. _Retire_ sets the status to RETIRED and cancels the item’s future bookings **in one transaction**, so the system can never be left with a retired item that still has confirmed bookings (BR-09)."));
body.push(...figure("Equipment Create refused: duplicate asset tag", "screenshots/06-equipment-duplicate.png",
  "“sp-01” was converted to SP-01, which already belongs to the UV-Vis Spectrophotometer.", 3.4));

// ---------- 5.4 ----------
body.push(H2("5.4 Hitting the wall"));
body.push(H3("5.4.1 Wall 1: two users, one slot"));
body.push(P("The obvious way to write `book()`, and the way most examples I studied do it, is to count the overlapping bookings and insert if the count is zero. That version passes every test made with one browser, which is exactly why it is dangerous. With two users the steps can interleave. A checks and finds 0, B checks and finds 0, A inserts, B inserts, and two people hold the same slot. That breaks the main promise of the system (FR-21, NFR-06). Clicking faster cannot show the bug, so ordinary testing could not prove that it was fixed either."));
body.push(P("My first idea was to lock the overlapping reservation rows. It does not work: when the slot is free there are **no** rows to lock, so both requests continue. The solution I chose is to lock a row that always exists, the **equipment** row, with `SELECT … FOR UPDATE` at the start of the transaction. Every booking, change, approval and retirement for that item has to take the same lock first. They therefore run one after another, and the second one sees the first one’s booking in its overlap check. Locking only one item keeps bookings for different equipment fully parallel. The approval code takes the locks in the same order (equipment, then reservation), which avoids deadlocks."));
body.push(P("Because I could not show the race by clicking, I wrote a small script that opens two database connections, as two simultaneous users would (Figure 5.8). Connection A locks MC-01 as `book()` does. Connection B then tries to take the same lock and has to wait. I set B’s wait limit to 3 seconds so that the test ends; in the application B simply waits until A commits, which takes a few milliseconds."));
body.push(...listing("Lock test with two connections (12 December 2026)", [
  "> php locktest.php",
  "[A] locked equipment 2 (booking in progress)",
  "[B] waited 3.0 s, then: Lock wait timeout exceeded; try restarting transaction",
  "[A] rolled back, no data changed",
], "B cannot read the equipment row for booking while A holds it, so B can never check the overlap before A’s booking is saved."));

body.push(H3("5.4.2 Wall 2: the reservation hold"));
body.push(P("Chapter 01 and the Chapter 02 booking page planned two steps: _hold_ the slot for a few minutes (status HELD with `hold_expires_at`, FR-20) while the user reviews it, then _commit_ it (FR-21). When I started building it, the problems grew quickly. Every abandoned hold blocks a slot until it expires. Expiring holds on time needs a scheduled job, and a plain XAMPP installation has no scheduler (NFR-19). The hold and the commit are also two separate requests, so the race from Section 5.4.1 would happen twice, with a countdown in between."));
body.push(P("I went back to what FR-20 and FR-21 actually require: nobody else can take the slot while the booking is decided, and a confirmed slot is never given twice. One transaction that locks the equipment row gives exactly that. In effect the “hold” is the lock, and it lasts milliseconds instead of minutes. I kept HELD in the status ENUM and in the blocking rules, so a timed hold can be added later without a schema change, and I record this as a design change against the Chapter 01 state diagram. The same lazy approach handles approvals: a request that is still pending when its start time passes becomes EXPIRED the next time the queue is loaded (BR-06, BR-11), with no background job."));

body.push(H3("5.4.3 Smaller walls"));
body.push(bullet("**Dates that look valid.** `strtotime('2026-02-30')` quietly becomes 2 March. The date is now parsed with `DateTime::createFromFormat('!Y-m-d')` and accepted only if it formats back to exactly the same text."));
body.push(bullet("**A booking clashing with itself.** Moving a booking to a time that overlaps its own old time would be refused as an overlap with itself, so the service passes the booking’s own id as `$excludeId` (Section 5.3.3)."));
body.push(bullet("**Clocks.** “Must start in the future” compares PHP’s time with MySQL’s `NOW()`. This only works because of the time-zone fix from Chapter 03, which `check-db.php` re-checks."));

// ---------- 5.5 ----------
body.push(H2("5.5 Git and GitHub"));
body.push(H3("5.5.1 My understanding"));
body.push(P("**Git** is a distributed version control system. It records the project as a series of _commits_. Each commit is a snapshot of every tracked file, with an author, a date, a message and a link to the commit before it. Because the full history is stored locally in the `.git` folder, I can see exactly what changed, when and why, compare any two versions, and return to a working state after a mistake. Changes move through three areas: the **working directory** (files as I edit them), the **staging area** (changes chosen for the next commit with `git add`), and the **repository** (permanent history after `git commit`). Branches are movable names for lines of commits, so new work can be tried without disturbing a working version."));
body.push(P("**GitHub** is a hosting service built around Git. It keeps a remote copy of the repository (`origin`), which is an off-site backup and makes the code available to others, such as my supervisor and examiner. It also shows the history, differences and files in a browser. Git does the version control on my machine; GitHub stores and shares the result. `git push` sends my commits to GitHub and `git pull` brings commits from GitHub back."));

body.push(H3("5.5.2 How I apply it to LERS"));
body.push(bullet("**One repository for code and portfolio.** `lers/` holds the application and `portfolio/` the chapters and their build scripts. A chapter is committed together with the code it describes, so the history shows the two moving together."));
body.push(bullet("**Small commits, one purpose each.** Each commit is one working step: a feature, a UI change, a requirement change or a chapter. Messages are written in the imperative and say what the commit does, for example _Add hybrid approval queue and Researcher priority (CR-03)_. Requirement and change-request IDs in the message connect the history to Chapter 01 and `docs/requirements-changes.md`."));
body.push(bullet("**Check before committing.** `git status` and `git diff` show what is about to be committed. I stage files by name rather than with `git add .`, so that unrelated files (for example another module’s assignment in the same folder) do not end up in the project."));
body.push(bullet("**Secrets stay out.** `.gitignore` excludes `config/config.local.php` (the database password) and `logs/*.log`; `config.example.php` is committed instead. `git check-ignore -v` confirms both rules (Figure 5.9)."));
body.push(bullet("**Branches.** I work alone, so I commit to `master` directly, and only commits that work are made. For a risky change I would create a feature branch (`git switch -c feature/…`), merge it when it works, and delete it if it does not."));
body.push(bullet("**Tracking changes.** `git log --oneline` gives the project timeline, and `git show --stat <commit>` shows what a step touched. For example, the CR-03 commit changed 18 files (627 lines added, 196 removed)."));
body.push(...listing("Project history and ignore rules from the command line", [
  "> git log --format=\"%h %ad %s\" --date=short",
  "a2d6fd0 2026-12-07 Remove the commits table from Chapter 04",
  "b5ccd38 2026-12-07 Add portfolio Chapter 04 (repository and database setup)",
  "9331245 2026-12-07 Add hybrid approval queue and Researcher priority (CR-03)",
  "dc3ec69 2026-11-14 Add CR-02 requirements and preview UI for equipment access requests",
  "77e2662 2026-11-14 Replace row action buttons with a single Actions menu",
  "69f020d 2026-11-14 Move add/edit forms into a slide-in side panel",
  "89a6020 2026-11-14 Add LERS PHP backend: authentication and two CRUD modules",
  "8f2d423 2026-11-14 Add LERS project proposal to the portfolio",
  "d0c9816 2026-10-29 Add portfolio Chapter 03 (environment setup and repository configuration)",
  "cf9340a 2026-10-26 Improve Chapter 02 spacing and screenshot quality",
  "c8c207b 2026-10-26 Add LERS Bootstrap frontend and portfolio Chapter 02",
  "3469252 2026-10-26 Add agent docs and LERS portfolio Chapter 01",
  "",
  "> git check-ignore -v lers/config/config.local.php lers/logs/app.log",
  "lers/.gitignore:1:config/config.local.php   lers/config/config.local.php",
  "lers/.gitignore:2:logs/*.log                lers/logs/app.log",
], "Twelve commits before this chapter; the commit for Chapter 05 follows them."));

body.push(H3("5.5.3 GitHub account and repository"));
body.push(P(`Until this chapter the repository was local only. I connected it to GitHub with ${REPO_URL ? "\`git remote add origin " + REPO_URL + "\`" : "\`git remote add origin\` [repository link]"} and \`git push -u origin master\`. The \`-u\` option links my local \`master\` to the GitHub copy, so later updates need only \`git push\`.`));
body.push(tableCaption("GitHub details"));
body.push(table(
  ["Item", "Value"],
  [
    ["GitHub account", ghUser],
    ["Repository", repoUrl],
    ["Default branch", "`master`"],
    ["Commit author name", "`osanda-abz` (the name set in `git config user.name`, shown on each commit)"],
    ["Visibility", "Public, so the examiner can open the link without an account"],
    ["Contents", "`lers/` (application, database scripts) and `portfolio/` (proposal and Chapters 01–05)"],
  ],
  [25, 75],
));
body.push(afterTable());
const ghShots = [
  ["screenshots/07-gh-repo.png", "The LERS repository on GitHub", "The repository home page with the `lers/` and `portfolio/` folders and the latest commit."],
  ["screenshots/08-gh-commits.png", "Commit history on GitHub", "The twelve commits from Figure 5.9 plus the Chapter 05 commit, now stored on GitHub as well (13 in total)."],
  ["screenshots/09-gh-commit-detail.png", "One commit opened on GitHub", "The Chapter 05 commit (`69bd99f`): its message, its parent commit (`a2d6fd0`) and the 10 files it added."],
];
// A missing screenshot becomes a highlighted placeholder box with its caption, ready to paste into in Word.
const placeholder = (title, desc, what) => {
  figNo++;
  const box = { style: BorderStyle.DASHED, size: 6, color: "A6A6A6", space: 4 };
  return [
    new Paragraph({
      alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 120, after: 0 },
      border: { top: box, bottom: box, left: box, right: box },
      children: [new TextRun({ text: `[Insert screenshot: ${what}]`, bold: true, highlight: "yellow" })],
    }),
    ...caption(title, desc),
  ];
};
const ghWhat = {
  "screenshots/07-gh-repo.png": "repository home page on GitHub",
  "screenshots/08-gh-commits.png": "Commits page on GitHub",
  "screenshots/09-gh-commit-detail.png": "one commit opened on GitHub, showing its changes",
};
ghShots.forEach(([rel, t, d]) => body.push(...(has(rel) ? figure(t, rel, d, 3.4) : placeholder(t, d, ghWhat[rel]))));

// ---------- 5.6 ----------
body.push(H2("5.6 Reflection"));
body.push(P("This week changed how I think about validation. I used to see it as checking each field. I now see it as layers, each assuming the layer before it can be bypassed: the browser helps the user, the controller checks the format, the service checks the rules under a lock, and the schema refuses anything that still gets through. The wall I hit, the race between two bookings, could not be found by clicking through the application. I only found it by asking what happens between two lines of code, and I could only prove the fix with a test written for that purpose. Giving up the timed hold was the hardest decision, because it differs from my own Chapter 01 design. It met the requirement more simply and more safely, and I have recorded it as a change. With the booking core working, Chapter 06 moves on to qualification gating and the CR-02 access requests."));

// =====================================================================
const doc = new Document({
  creator: "24550442",
  title: `LERS – Chapter 05: ${TITLE}`,
  styles: {
    default: { document: { run: { font: FONT, size: 22 } } },
    paragraphStyles: [
      { id: "Heading1", name: "Heading 1", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 30, bold: true, font: FONT }, paragraph: { spacing: { before: 0, after: 160 }, outlineLevel: 0 } },
      { id: "Heading2", name: "Heading 2", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 25, bold: true, font: FONT }, paragraph: { spacing: { before: 180, after: 80 }, outlineLevel: 1, keepNext: true } },
      { id: "Heading3", name: "Heading 3", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 23, bold: true, italics: true, font: FONT }, paragraph: { spacing: { before: 140, after: 60 }, outlineLevel: 2, keepNext: true } },
    ],
  },
  numbering: { config: [{ reference: "bullets", levels: [
    { level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 270 } } } },
  ] }] },
  sections: [{
    properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 } }, titlePage: true },
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ text: `LERS – Chapter 05: ${TITLE}`, size: 18, color: "7F7F7F" })] })] }) },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: "7F7F7F" })] })] }) },
    children: body,
  }],
});

const out = process.env.OUT || path.join(ROOT, "Chapter05_Hitting_a_Wall_First_Feature_and_Git_Workflow_24550442.docx");
Packer.toBuffer(doc).then((buf) => { fs.writeFileSync(out, buf); console.log("wrote", out); });
