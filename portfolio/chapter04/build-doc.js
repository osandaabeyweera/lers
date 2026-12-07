// Builds Chapter 04 (First Small Step – Repository and Database Setup) as .docx.
//   node build-doc.js
// Same styles as Chapter 03, plus a Heading 3 level. No screenshots, so no hires-pdf step is needed.
const fs = require("fs");
const path = require("path");
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell,
  WidthType, ShadingType, BorderStyle, PageBreak, Footer, Header, PageNumber,
  LevelFormat, VerticalAlign, TableLayoutType,
} = require("docx");

const ROOT = __dirname;
const FONT = "Times New Roman";
const CONTENT_W = 9026; // A4 width 11906 - 2 * 1440 margins (DXA)
const GREY = "D9D9D9";
const LIGHT = "F2F2F2";
const TITLE = "First Small Step – Repository and Database Setup";

// ---------- inline markup: **bold**, _italic_, `code` ----------
function runs(text, base = {}) {
  const out = [];
  const re = /(\*\*[^*]+\*\*|(?<![A-Za-z0-9])_[^_]+?_(?![A-Za-z0-9])|`[^`]+`)/g;
  let last = 0, m;
  while ((m = re.exec(text))) {
    if (m.index > last) out.push(new TextRun({ text: text.slice(last, m.index), ...base }));
    const t = m[0];
    if (t.startsWith("**")) out.push(new TextRun({ text: t.slice(2, -2), bold: true, ...base }));
    else if (t.startsWith("`")) out.push(new TextRun({ text: t.slice(1, -1), font: "Consolas", size: 18, ...base }));
    else out.push(new TextRun({ text: t.slice(1, -1), italics: true, ...base }));
    last = m.index + t.length;
  }
  if (last < text.length) out.push(new TextRun({ text: text.slice(last), ...base }));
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
const tableCaption = (title) => { tableNo++; return new Paragraph({ children: [new TextRun({ text: `Table 4.${tableNo} – ${title}`, bold: true, size: 20 })], spacing: { before: 240, after: 140 }, keepNext: true }); };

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
  return [
    ...paras,
    new Paragraph({ children: [new TextRun({ text: `Figure 4.${figNo} – ${title}`, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 100, after: 40 }, keepNext: true }),
    new Paragraph({ children: runs(desc, { size: 20 }), alignment: AlignmentType.CENTER, spacing: { after: 200 } }),
  ];
}


// =====================================================================
// CONTENT
// =====================================================================
const body = [];

// ---------- Cover ----------
body.push(
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Independent Study (MIT4301)", size: 28 })] }),
  new Paragraph({ spacing: { before: 600 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Laboratory Equipment Reservation System (LERS)", bold: true, size: 44 })] }),
  new Paragraph({ spacing: { before: 300 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Portfolio – Chapter 04", size: 32 })] }),
  new Paragraph({ spacing: { before: 120 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: TITLE, size: 32, bold: true })] }),
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Index Number: 24550442", size: 26 })] }),
  pageBreak(),
);

// ---------- 4.1 ----------
body.push(H1(`Chapter 04 – ${TITLE}`));
body.push(H2("4.1 Introduction"));
body.push(P("Chapter 03 left me with a working toolchain: Apache and PHP 8.2 from XAMPP, MySQL 8.0 as the database server, and an empty project folder. This chapter covers the first piece of real implementation. I filled the repository with the layered folder structure from the Chapter 01 class diagram and turned the Chapter 01 ERD (Figure B.8) into a running MySQL schema with demo data. I did these two jobs before writing any business logic. Every later feature, from login (FR-01) to the booking transaction (FR-21), reads and writes these tables, so I wanted a baseline that I had **tested**, not just assumed to work."));

// ---------- 4.2 ----------
body.push(H2("4.2 Repository setup and project structure"));
body.push(H3("4.2.1 Version control"));
body.push(P("All work lives in one local Git repository. The portfolio chapters sit in `portfolio/` and the application in `lers/`, so each chapter’s commit sits next to the code it describes. I commit each small working step on its own, with a message that says what changed. Table 4.1 shows the commits that make up this step."));
body.push(tableCaption("Commits for the first implementation step"));
body.push(table(
  ["Commit", "Date", "What it added"],
  [
    ["c8c207b", "26 Oct 2026", "The eleven static Bootstrap pages from Chapter 02 (`lers/frontend/`). They became the starting point for the PHP views."],
    ["89a6020", "14 Nov 2026", "The back-end skeleton: front controller, `Core` classes, models, `schema.sql`, `seed.sql` and the `.gitignore`. 48 files, about 2,900 lines."],
    ["69f020d … dc3ec69", "14 Nov 2026", "Small user-interface steps on top of the skeleton (side-panel forms, one Actions menu per row, CR-02 previews). None of them changed the schema."],
  ],
  [20, 18, 62],
));
body.push(afterTable());
body.push(P("The `.gitignore` was written **before** the first back-end commit. It has three lines: `config/config.local.php` (the database password), `logs/*.log` (runtime error logs, whose messages can include SQL details), and `.vscode/` (editor settings). A committed `config.example.php` shows which values `config.local.php` needs, so the project can be set up again without the real password ever being in Git history."));

body.push(H3("4.2.2 Directory structure"));
body.push(P("The structure follows the layers of the application class diagram (Figure B.3). Only `public/` is the Apache document root, so a browser cannot request configuration, logs or class files directly (Figure 4.1)."));
body.push(...listing("LERS directory structure as committed", [
  "lers/",
  "├── public/                # Apache DocumentRoot",
  "│   ├── index.php          # front controller: config → session → router",
  "│   ├── .htaccess          # sends every non-file URL to index.php",
  "│   └── assets/css/        # lers.css carried over from Chapter 02",
  "├── app/",
  "│   ├── Core/              # Router, Database (PDO), Auth, Csrf, View, Logger",
  "│   ├── Controllers/       # Auth, Dashboard, Equipment, Reservation, Approval …",
  "│   ├── Services/          # ReservationService (booking rules), BookingException",
  "│   ├── Models/            # User, Equipment, Qualification, Reservation",
  "│   ├── Views/             # PHP templates built from the Chapter 02 pages",
  "│   ├── routes.php         # URL → controller table",
  "│   └── helpers.php        # e(), csrf_field(), redirect() …",
  "├── config/",
  "│   ├── config.php         # lab hours, slot size, lockout limits (NFR-17)",
  "│   ├── config.example.php # template, committed",
  "│   └── config.local.php   # DB credentials, git-ignored",
  "├── database/",
  "│   ├── schema.sql         # DDL: 6 tables, keys and constraints",
  "│   ├── seed.sql           # demo roles, users, equipment, bookings",
  "│   └── check-db.php       # smoke test (Section 4.3.4)",
  "├── frontend/              # original static pages (Chapter 02), kept for reference",
  "└── logs/                  # app.log, git-ignored",
], "Each class lives in a file whose path matches its namespace, so one small autoloader in `index.php` loads every class."));
body.push(P("I did not use Composer or a framework. A few lines of autoloader in `index.php` turn `App\\Core\\Router` into `app/Core/Router.php`. Because of this I can explain every line in the viva, and the project still runs on a plain XAMPP installation (NFR-19)."));

// ---------- 4.3 ----------
body.push(H2("4.3 Database setup and schema implementation"));
body.push(H3("4.3.1 Database creation and connection"));
body.push(bullet("**Database.** `schema.sql` drops and recreates a database named `lers` with `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`, so names and descriptions with any characters (for example “Lab A – Room 101” with an en dash) are stored correctly. All tables use InnoDB, which the booking lock in FR-21 needs."));
body.push(bullet("**Least privilege.** The application connects as `lers_app`, which has only `SELECT, INSERT, UPDATE, DELETE` on `lers.*`. It cannot drop tables or touch other databases. I run `schema.sql` myself in MySQL Workbench as an administrator."));
body.push(bullet("**One connection class.** `App\\Core\\Database::get()` creates a single PDO connection per request with `ERRMODE_EXCEPTION` (errors become exceptions that the front controller logs, NFR-18), `FETCH_ASSOC`, and `ATTR_EMULATE_PREPARES => false`, so PHP sends real prepared statements to MySQL (NFR-02). Every new connection also runs `SET time_zone = '+05:30'`, which is the fix for the clock bug described in Chapter 03."));

body.push(H3("4.3.2 Tables and integrity constraints"));
body.push(P("The schema has the five entities named in the proposal plus the `roles` lookup table from Chapter 01. It also keeps the two lockout columns that Chapter 03 added to `users`. Table 4.2 lists what each table enforces at the database level, so that a bug in PHP cannot store invalid data."));
body.push(tableCaption("LERS tables and the rules the database enforces"));
body.push(table(
  ["Table", "Purpose", "Constraints enforced by MySQL"],
  [
    ["roles", "Lookup: ADMIN, TECHNICIAN, RESEARCHER, STUDENT", "`role_name` UNIQUE. Role names are stored once, not repeated on every user (3NF)."],
    ["users", "Everyone who can log in", "`email` UNIQUE (login identifier, FR-01); FK to `roles`; self-referencing `created_by` FK; `is_active` flag for deactivation instead of deletion (BR-10); `must_reset_password` defaults to TRUE (FR-03); `failed_logins` and `locked_until` (Chapter 03, NFR-05)."],
    ["equipment", "CRUD 1 – managed by the Administrator", "`asset_tag` UNIQUE; `status` ENUM('AVAILABLE','MAINTENANCE','RETIRED'); `requires_approval` flag (FR-10, CR-03); `updated_at` maintained by MySQL."],
    ["qualifications", "Which Lab User may book which item", "Four FKs (user, equipment, granter, revoker). A generated `active_key` column with a UNIQUE key allows only **one active** qualification per user and item, while revoked rows stay as history."],
    ["reservations", "CRUD 2 – bookings by Lab Users", "Nine-value status ENUM matching the Chapter 01 state diagram; `CHECK (end_time > start_time)`; FKs for booker, equipment, decider and canceller; three indexes for the overlap query, dashboards and status sweeps."],
    ["usage_sessions", "Actual check-in / check-out (used from Chapter 07)", "`reservation_id` UNIQUE, so a booking has at most one session."],
  ],
  [17, 25, 58],
));
body.push(afterTable());
body.push(P("Figure 4.2 shows the most important table. Unlike many examples I read while preparing, the foreign keys have **no** `ON DELETE CASCADE`. In LERS, a deleted user or item would silently delete its booking history and spoil the usage reports (FR-35). Chapter 01 chose soft deletion (BR-10, retire instead of delete), so the database is set up to **refuse** a hard delete rather than cascade it."));
body.push(...listing("The reservations table in schema.sql", [
  "CREATE TABLE reservations (",
  "  reservation_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,",
  "  user_id          INT UNSIGNED NOT NULL,",
  "  equipment_id     INT UNSIGNED NOT NULL,",
  "  start_time       DATETIME NOT NULL,",
  "  end_time         DATETIME NOT NULL,",
  "  purpose          VARCHAR(255) NULL,",
  "  status           ENUM('HELD','PENDING_APPROVAL','CONFIRMED','IN_USE','COMPLETED',",
  "                        'NO_SHOW','REJECTED','EXPIRED','CANCELLED') NOT NULL DEFAULT 'HELD',",
  "  hold_expires_at  DATETIME NULL,",
  "  decided_by       INT UNSIGNED NULL,   decided_at   DATETIME NULL,",
  "  rejection_reason VARCHAR(255) NULL,",
  "  cancelled_by     INT UNSIGNED NULL,   cancelled_at DATETIME NULL,",
  "  cancel_reason    VARCHAR(255) NULL,",
  "  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,",
  "  CONSTRAINT fk_r_user      FOREIGN KEY (user_id)      REFERENCES users(user_id),",
  "  CONSTRAINT fk_r_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),",
  "  -- fk_r_decided_by and fk_r_cancelled_by also reference users(user_id)",
  "  CONSTRAINT chk_r_times CHECK (end_time > start_time),",
  "  INDEX idx_r_overlap (equipment_id, start_time, end_time),",
  "  INDEX idx_r_user    (user_id, start_time),",
  "  INDEX idx_r_status  (status)",
  ");",
], "Decision and cancellation columns are kept on the reservation, as argued for 3NF in Chapter 01 (Section B.3.3)."));

body.push(H3("4.3.3 Seed data"));
body.push(P("`seed.sql` runs after `schema.sql` and loads data that lets every role be demonstrated straight away:"));
body.push(bullet("The four roles, then one account per role: the root Administrator (user 1, `created_by` NULL because nobody created it), a Technician, a Researcher and a Student. Two more Students were added later for the CR-03 approval-queue demonstration."));
body.push(bullet("Passwords are stored only as bcrypt hashes (`$2y$12$…`) produced by PHP’s `password_hash()` (NFR-01). The plain demo password appears only in a comment, never in a column."));
body.push(bullet("Five items of equipment covering the cases the demo needs: four AVAILABLE, one under MAINTENANCE, and two flagged `requires_approval`, including the high-demand Fluorescence Microscope from CR-03."));
body.push(bullet("Qualifications granted by the Technician, and four reservations dated relative to `CURDATE()`, so the approval queue always shows upcoming requests whatever day the demo runs."));
body.push(P("One honest compromise: the schema defaults `must_reset_password` to TRUE, as FR-03 requires for accounts an Administrator creates, but the seed sets it to FALSE for the demo accounts. Otherwise every demo would start with four forced password changes. A real deployment would seed only the root Administrator, with the flag left TRUE."));

body.push(H3("4.3.4 Verification"));
body.push(P("Instead of a one-off check, I wrote `database/check-db.php`, a command-line smoke test that connects exactly as the application does. It prints the server version, the connected user, both clocks and the row count of every table. It then tries six statements that the schema **must refuse**, inside a transaction that is always rolled back, so it never changes data (Figure 4.3)."));
body.push(...listing("Output of php database/check-db.php (7 December 2026)", [
  "MySQL version : 8.0.46",
  "Connected as  : lers_app@localhost",
  "PHP clock     : 2026-12-07 23:27:53",
  "MySQL clock   : 2026-12-07 23:27:53",
  "",
  "Integrity checks:",
  "  ok    end_time before start_time (CHECK) refused (3819)",
  "  ok    duplicate asset_tag (UNIQUE) refused (1062)",
  "  ok    unknown equipment status (ENUM) refused (1265)",
  "  ok    booking for a missing user (FK) refused (1216)",
  "  ok    second active qualification (UNIQUE) refused (1062)",
  "  ok    hard delete of a user with history refused (1217)",
  "",
  "All checks passed.",
], "Table row counts are left out here; the database also holds accounts and items I created while testing sign-up and the equipment screens."));
body.push(P("The first two lines confirm that the application really reaches MySQL 8.0 and not XAMPP’s MariaDB, and that it connects as the limited user. The matching clocks confirm that the Chapter 03 time-zone fix holds. The `CHECK` line matters most to me. MySQL only enforces CHECK constraints from version 8.0.16; older versions accept the syntax and silently ignore it, so seeing error 3819 is the proof that the rule is live. Finally, I checked that the seeded hash matches the demo password with `password_verify()`, the same call the login page uses, so the seeded accounts can sign in."));

// ---------- 4.4 ----------
body.push(H2("4.4 Reflection"));
body.push(P("Writing the `CREATE TABLE` statements was the quick part. Deciding what the database itself should refuse took much longer, and that was the most useful part of the step. Two decisions differ from the examples I studied. I left out cascading deletes, because LERS must keep history. I also used a generated column to give “one active qualification” a real UNIQUE key instead of relying on a PHP check. The main lesson from Chapter 03 was to verify an environment by its outputs. This week I applied the same idea to the schema: `check-db.php` proves each rule by breaking it, and I can run it again whenever `schema.sql` changes, for example when the CR-02 tables are added in Chapter 06. With a tested structure and a tested database, the next chapter builds the reservation hold and the transactional commit (FR-20, FR-21) on top of them."));
// =====================================================================
const doc = new Document({
  creator: "24550442",
  title: `LERS – Chapter 04: ${TITLE}`,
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
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ text: `LERS – Chapter 04: ${TITLE}`, size: 18, color: "7F7F7F" })] })] }) },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: "7F7F7F" })] })] }) },
    children: body,
  }],
});

const out = process.env.OUT || path.join(ROOT, "Chapter04_First_Small_Step_Repository_and_Database_Setup_24550442.docx");
Packer.toBuffer(doc).then((buf) => { fs.writeFileSync(out, buf); console.log("wrote", out); });
