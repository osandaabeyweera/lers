// Builds Chapter 01 (Background Analysis & System Design) as .docx.
//   node build-doc.js            -> placeholders for every figure
//   node build-doc.js --embed    -> same document with the rendered PNGs embedded
const fs = require("fs");
const path = require("path");
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell,
  WidthType, ShadingType, BorderStyle, PageBreak, TableOfContents, Footer, Header, PageNumber,
  LevelFormat, ImageRun, HeightRule, VerticalAlign, TableLayoutType,
} = require("docx");

const EMBED = process.argv.includes("--embed");
const ROOT = __dirname;
const FONT = "Times New Roman";
const CONTENT_W = 9026; // A4 width 11906 - 2 * 1440 margins (DXA)
const GREY = "D9D9D9";
const LIGHT = "F2F2F2";

// ---------- inline markup: **bold**, _italic_, `code` ----------
function runs(text, base = {}) {
  const out = [];
  const re = /(\*\*[^*]+\*\*|(?<![A-Za-z0-9])_[^_]+?_(?![A-Za-z0-9])|`[^`]+`)/g;
  let last = 0, m;
  while ((m = re.exec(text))) {
    if (m.index > last) out.push(new TextRun({ text: text.slice(last, m.index), ...base }));
    const t = m[0];
    if (t.startsWith("**")) out.push(new TextRun({ text: t.slice(2, -2), bold: true, ...base }));
    else if (t.startsWith("`")) out.push(new TextRun({ text: t.slice(1, -1), font: "Consolas", size: 19, ...base }));
    else out.push(new TextRun({ text: t.slice(1, -1), italics: true, ...base }));
    last = m.index + t.length;
  }
  if (last < text.length) out.push(new TextRun({ text: text.slice(last), ...base }));
  return out;
}

const P = (text, opts = {}) => new Paragraph({ children: runs(text, opts.run), spacing: { after: 120, line: 300 }, alignment: opts.align ?? AlignmentType.JUSTIFIED, ...opts.para });
const H1 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun(t)], pageBreakBefore: true });
const H2 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(t)] });
const H3 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_3, children: [new TextRun(t)] });
const bullet = (t, level = 0) => new Paragraph({ children: runs(t), numbering: { reference: "bullets", level }, spacing: { after: 60, line: 276 } });
const code = (lines) => lines.map((l, i) => new Paragraph({
  children: [new TextRun({ text: l, font: "Consolas", size: 18 })],
  shading: { type: ShadingType.CLEAR, fill: LIGHT, color: "auto" },
  spacing: { after: i === lines.length - 1 ? 160 : 0, line: 240 },
  indent: { left: 200, right: 200 },
}));
const pageBreak = () => new Paragraph({ children: [new PageBreak()] });

let tableNo = { A: 0, B: 0 };
let figNo = { A: 0, B: 0 };
const caption = (text) => new Paragraph({ children: [new TextRun({ text, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 80, after: 200 } });
const tableCaption = (part, title) => { tableNo[part]++; return new Paragraph({ children: [new TextRun({ text: `Table ${part}.${tableNo[part]} – ${title}`, bold: true, size: 20 })], spacing: { before: 160, after: 80 }, keepNext: true }); };

const border = { style: BorderStyle.SINGLE, size: 4, color: "808080" };
const borders = { top: border, bottom: border, left: border, right: border };

function cell(content, width, opts = {}) {
  const paras = (Array.isArray(content) ? content : [content]).map((c) =>
    c instanceof Paragraph ? c : new Paragraph({ children: runs(String(c), { size: opts.size ?? 20, bold: opts.bold }), spacing: { after: 40, line: 252 }, alignment: opts.align ?? AlignmentType.LEFT }));
  return new TableCell({
    children: paras, width: { size: width, type: WidthType.DXA }, borders,
    shading: opts.fill ? { type: ShadingType.CLEAR, fill: opts.fill, color: "auto" } : undefined,
    margins: { top: 60, bottom: 60, left: 100, right: 100 }, verticalAlign: opts.valign ?? VerticalAlign.TOP,
    columnSpan: opts.span,
  });
}

// headers: string[]; rows: (string|string[])[][]; widths: relative numbers
function table(headers, rows, rel, opts = {}) {
  const total = rel.reduce((a, b) => a + b, 0);
  const widths = rel.map((r) => Math.floor((r / total) * CONTENT_W));
  widths[widths.length - 1] += CONTENT_W - widths.reduce((a, b) => a + b, 0);
  const trs = [];
  if (headers) trs.push(new TableRow({ tableHeader: true, children: headers.map((h, i) => cell(h, widths[i], { bold: true, fill: GREY })) }));
  rows.forEach((r) => trs.push(new TableRow({ cantSplit: opts.cantSplit ?? true, children: r.map((c, i) => cell(c, widths[i], { fill: opts.firstColFill && i === 0 ? LIGHT : undefined, bold: opts.firstColBold && i === 0, align: opts.center && i > 0 ? AlignmentType.CENTER : undefined })) })));
  return new Table({ width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: widths, rows: trs, layout: TableLayoutType.FIXED });
}

// ---------- figures ----------
function pngSize(file) {
  const b = fs.readFileSync(file);
  return { w: b.readUInt32BE(16), h: b.readUInt32BE(20) };
}
function figure(part, title, rel, maxHeightIn = 8.6) {
  figNo[part]++;
  const label = `Figure ${part}.${figNo[part]} – ${title}`;
  const file = path.join(ROOT, rel);
  const { w, h } = pngSize(file);
  let wIn = 6.27, hIn = (wIn * h) / w;
  if (hIn > maxHeightIn) { hIn = maxHeightIn; wIn = (hIn * w) / h; }
  const out = [];
  if (EMBED) {
    out.push(new Paragraph({ alignment: AlignmentType.CENTER, keepNext: true, children: [new ImageRun({ type: "png", data: fs.readFileSync(file), transformation: { width: Math.round(wIn * 96), height: Math.round(hIn * 96) } })] }));
  } else {
    const dashed = { style: BorderStyle.DASHED, size: 8, color: "7F7F7F" };
    out.push(new Table({
      width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: [CONTENT_W], layout: TableLayoutType.FIXED,
      rows: [new TableRow({
        height: { value: Math.round(hIn * 1440), rule: HeightRule.EXACT }, cantSplit: true,
        children: [new TableCell({
          width: { size: CONTENT_W, type: WidthType.DXA }, verticalAlign: VerticalAlign.CENTER,
          borders: { top: dashed, bottom: dashed, left: dashed, right: dashed },
          shading: { type: ShadingType.CLEAR, fill: "FAFAFA", color: "auto" },
          children: [
            new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: `[ Insert ${label.split(" – ")[0]} here ]`, color: "7F7F7F", bold: true })] }),
            new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: `Rendered image: portfolio/chapter01/${rel.replace(/\\/g, "/")}`, color: "7F7F7F", size: 18 })] }),
          ],
        })],
      })],
    }));
  }
  out.push(caption(label));
  return out;
}

// ---------- narrative (guideline format) ----------
function narrative(n) {
  const rows = [
    ["Use Case ID", n.id], ["Use Case Name", n.name], ["Primary Actor", n.actor], ["Goal", n.goal],
    ["Preconditions", n.pre], ["Postconditions", n.post], ["Includes / Extends", n.rel],
    ["Main Success Flow", n.main], ["Extensions / Exceptions", n.ext],
  ];
  return [
    new Paragraph({ heading: HeadingLevel.HEADING_3, children: [new TextRun(`Use Case ${n.id}: ${n.name}`)], keepNext: true }),
    table(null, rows, [24, 76], { firstColFill: true, firstColBold: true, cantSplit: false }),
    new Paragraph({ spacing: { after: 200 }, children: [] }),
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
  new Paragraph({ spacing: { before: 300 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Portfolio – Chapter 01", size: 32 })] }),
  new Paragraph({ spacing: { before: 120 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Background Analysis and System Design", size: 32, bold: true })] }),
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Index Number: 24550442", size: 26 })] }),
  pageBreak(),
  new Paragraph({ children: [new TextRun({ text: "Contents", bold: true, size: 32 })], spacing: { after: 200 } }),
  new TableOfContents("Contents", { hyperlink: true, headingStyleRange: "1-3" }),
);

// =====================================================================
// PART A — BACKGROUND ANALYSIS
// =====================================================================
body.push(H1("Part A – Background Analysis"));

// ---------- A.1 Stakeholders ----------
body.push(H2("A.1 Stakeholder Analysis"));
body.push(P("A stakeholder is any person or group who interacts with the Laboratory Equipment Reservation System (LERS) or is affected by its outcomes. Stakeholders were identified from the project proposal and from the way shared equipment is managed in a typical university laboratory. They are grouped into three tiers:"));
body.push(bullet("**Primary stakeholders** log in and use the system directly (the four system roles)."));
body.push(bullet("**Secondary stakeholders** do not log in but depend on the system’s outputs or enforce the policies it implements."));
body.push(bullet("**Tertiary stakeholders** have an interest in the project itself rather than in day-to-day operation."));

body.push(tableCaption("A", "Stakeholder identification"));
body.push(table(
  ["ID", "Stakeholder", "Tier", "Interests / concerns", "Influence", "Interaction with LERS"],
  [
    ["S1", "Administrator (Lab Manager)", "Primary", "Accurate equipment and user records; control over high-value or hazardous equipment; less time spent on manual coordination; evidence of how equipment is used.", "High", "Creates and manages user accounts and equipment, flags equipment as “requires approval”, approves/rejects flagged bookings, runs utilisation reports."],
    ["S2", "Technician", "Primary", "Only trained users should operate equipment (safety); a simple way to take equipment out of service for maintenance.", "Medium–High", "Grants/revokes per-equipment qualifications; switches equipment between Available and Maintenance."],
    ["S3", "Researcher (postgraduate / faculty)", "Primary", "Reliable, conflict-free access to equipment for time-critical experiments; quick self-service booking; no unexplained cancellations.", "Medium", "Views availability, books qualified equipment, cancels bookings, checks in/out."],
    ["S4", "Student (undergraduate)", "Primary", "Fair access for practicals and projects; clear feedback on why equipment cannot be booked.", "Low–Medium", "Same booking mechanics as Researcher."],
    ["S5", "Head of Department / Laboratory owner", "Secondary", "Evidence of equipment utilisation to justify purchasing, staffing and funding; accountability for shared assets.", "High", "Indirect – receives scheduled-vs-actual and no-show reports prepared by the Administrator."],
    ["S6", "Laboratory Safety Officer", "Secondary", "Unqualified people must not operate hazardous equipment; traceability of who used which equipment and when.", "Medium–High", "Indirect – relies on qualification gating and usage-session records."],
    ["S7", "University IT Support", "Secondary", "Easy deployment on standard infrastructure (Apache/PHP/MySQL), secure configuration, low maintenance, backups.", "Medium", "Hosts and maintains the application and database."],
    ["S8", "Project Supervisor / Examiner", "Tertiary", "Scope is achievable and defensible; design quality; evidence of sound engineering practice.", "High (on the project)", "Reviews the portfolio, design artefacts and final demonstration."],
  ],
  [5, 15, 11, 25, 13, 31],
));

body.push(H3("Power / interest classification"));
body.push(P("The stakeholders are placed on a power/interest grid (Mendelow’s matrix) to decide how each group should be engaged during development."));
body.push(tableCaption("A", "Power / interest grid"));
{
  const w = [1500, 3763, 3763];
  const hdr = (t) => cell(t, 0, {});
  const quad = (title, who, fill) => cell([new Paragraph({ children: [new TextRun({ text: title, bold: true, size: 20 })], spacing: { after: 60 } }), ...who.map((x) => new Paragraph({ children: runs(x, { size: 20 }), spacing: { after: 30 } }))], 3763, { fill });
  body.push(new Table({
    width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: w, layout: TableLayoutType.FIXED,
    rows: [
      new TableRow({ children: [cell("", w[0], { fill: GREY }), cell("**Low interest**", w[1], { fill: GREY, align: AlignmentType.CENTER }), cell("**High interest**", w[2], { fill: GREY, align: AlignmentType.CENTER })] }),
      new TableRow({ height: { value: 1700, rule: HeightRule.ATLEAST }, children: [cell("**High power**", w[0], { fill: GREY, valign: VerticalAlign.CENTER }), quad("Keep satisfied", ["S5 Head of Department"], "FFFFFF"), quad("Manage closely", ["S1 Administrator", "S2 Technician", "S6 Laboratory Safety Officer", "S8 Project Supervisor / Examiner"], LIGHT)] }),
      new TableRow({ height: { value: 1500, rule: HeightRule.ATLEAST }, children: [cell("**Low power**", w[0], { fill: GREY, valign: VerticalAlign.CENTER }), quad("Monitor", ["S7 University IT Support"], "FFFFFF"), quad("Keep informed", ["S3 Researcher", "S4 Student"], "FFFFFF")] }),
    ],
  }));
}
body.push(P("", {}));
body.push(P("**Implications for the design.** The “manage closely” group drives the core rules of the system. The Administrator needs the approval queue and reports, the Technician and Safety Officer need qualification gating, and the Supervisor needs a defensible scope. Researchers and Students are the largest user group, so their needs show up mainly as usability requirements: a clear availability calendar, unavailable equipment shown with the reason, and dashboard notices in place of e-mail. IT Support’s needs become portability and maintainability requirements (standard XAMPP/WAMP stack, configuration in one file)."));

// ---------- A.2 Requirements ----------
body.push(H2("A.2 System Requirements"));
body.push(P("Requirements are derived from the project objectives and major functions in the proposal and refined during this analysis. Each requirement has a unique identifier and a MoSCoW priority: **M** = Must have, **S** = Should have, **C** = Could have. The Won’t-have items are the out-of-scope features listed in the proposal (public self-registration, SMS/e-mail gateways, role-based duration limits, QR/NFC check-in, billing, multi-facility support and LIMS/ELN integration)."));

body.push(H3("A.2.0 Key business rules"));
body.push(P("The following rules are referenced by several functional requirements. They are configuration constants (in `config.php`), not hard-coded values."));
body.push(tableCaption("A", "Business rules"));
body.push(table(["ID", "Rule"], [
  ["BR-01", "Bookings are made in fixed **30-minute slots** inside lab operating hours (**08:00 – 18:00**) and must start and end on the **same day**."],
  ["BR-02", "A booking may only be made for a future start time, by a Lab User who holds an **active qualification** for that equipment, while the equipment status is **AVAILABLE**."],
  ["BR-03", "Selecting a slot places a **hold** that blocks the slot for other users for **5 minutes**. The booking must be confirmed within that time or the hold expires."],
  ["BR-04", "A reservation is **blocking** (prevents overlapping bookings) while its status is HELD (and not yet expired), PENDING_APPROVAL, CONFIRMED or IN_USE. Two reservations overlap when `new.start < existing.end AND new.end > existing.start`."],
  ["BR-05", "Bookings for non-flagged equipment **auto-confirm**. Equipment flagged “requires approval” produces a PENDING_APPROVAL reservation for the Administrator."],
  ["BR-06", "A PENDING_APPROVAL reservation whose start time passes without a decision becomes **EXPIRED**."],
  ["BR-07", "Check-in is allowed from **10 minutes before** the scheduled start until **15 minutes after** it (grace period). Without a check-in by then, the reservation becomes **NO_SHOW**."],
  ["BR-08", "Check-out is allowed at any time after check-in (early finish is allowed). A session that is never checked out stays open and is flagged as “not checked out” in reports."],
  ["BR-09", "When equipment is set to MAINTENANCE or RETIRED, when a qualification is revoked, or when a user is deactivated, the affected **future** CONFIRMED and PENDING_APPROVAL reservations are **cancelled by the system**, with the reason recorded and shown on the user’s dashboard."],
  ["BR-10", "Nothing is hard-deleted. Users are deactivated, equipment is retired and qualifications are revoked, so history and reports stay complete."],
  ["BR-11", "Time-based transitions (hold expiry, stale-pending expiry, no-show) are applied **lazily**: a sweep runs at the start of each relevant request, so no scheduled job (cron) is required."],
], [12, 88]));

body.push(H3("A.2.1 Functional requirements"));
const frGroups = [
  ["Authentication & account bootstrap", [
    ["FR-01", "Single login portal", "All four roles sign in through one login page using e-mail and password and are redirected to their role-specific dashboard.", "M"],
    ["FR-02", "No public self-registration", "There is no sign-up page. Accounts are created only by an Administrator. The system ships with one pre-seeded root Administrator account.", "M"],
    ["FR-03", "Forced password reset", "Accounts created with a temporary password (including the seeded root Administrator) must set a new password at first login before any other page can be used.", "M"],
    ["FR-04", "Role-based authorisation", "Every page and JSON endpoint checks the session’s role on the server and refuses actions that the role is not permitted to perform (see Table A.13).", "M"],
    ["FR-05", "Deactivated accounts", "A deactivated user cannot log in. The login page shows a message to contact the Administrator.", "M"],
    ["FR-06", "Change password / logout", "Any logged-in user can change their own password and log out. Sessions expire after 30 minutes of inactivity.", "S"],
  ]],
  ["User & equipment administration (Administrator)", [
    ["FR-07", "Create user", "Administrator creates a user with full name, e-mail (unique), role and a system-generated temporary password.", "M"],
    ["FR-08", "Update / deactivate user", "Administrator edits user details and role, resets a password (forcing a new reset), deactivates and reactivates accounts. Deactivation cancels the user’s future reservations (BR-09).", "M"],
    ["FR-09", "Manage equipment", "Administrator adds and edits equipment records: asset tag (unique), name, category, location and description.", "M"],
    ["FR-10", "Flag equipment for approval", "Administrator marks individual equipment as “requires explicit approval”, which routes its bookings to the approval queue (BR-05).", "M"],
    ["FR-11", "Retire equipment", "Administrator retires equipment that is no longer in use. It disappears from the calendar but stays in reports. Future reservations are cancelled (BR-09).", "S"],
    ["FR-12", "Search and filter lists", "User and equipment lists can be searched by name and filtered by role, status or category.", "C"],
  ]],
  ["Qualification & equipment status (Technician)", [
    ["FR-13", "Grant qualification", "Technician grants a Lab User an active qualification for a specific piece of equipment. Granter and timestamp are recorded.", "M"],
    ["FR-14", "Revoke qualification", "Technician revokes a qualification (soft delete with revoker and timestamp). After a confirmation that shows the number of affected bookings, the user’s future reservations for that equipment are cancelled (BR-09).", "M"],
    ["FR-15", "Toggle equipment status", "Technician switches equipment between AVAILABLE and MAINTENANCE. Moving to MAINTENANCE cancels future reservations after confirmation (BR-09).", "M"],
    ["FR-16", "Qualification overview", "Technician views each user’s qualification status, including revoked history.", "S"],
  ]],
  ["Reservation booking (Researcher / Student)", [
    ["FR-17", "Availability calendar", "Lab Users view a day calendar of equipment against 30-minute slots, showing free, booked and held slots, refreshed from the server on each load and after each booking action.", "M"],
    ["FR-18", "Qualification-aware display", "Equipment that the user is not qualified for, or that is under maintenance, is **shown but disabled** with the reason (“Qualification required”, “Under maintenance”), not hidden.", "M"],
    ["FR-19", "Slot validation", "The system enforces BR-01 and BR-02 on both the client (immediate feedback) and the server (authoritative).", "M"],
    ["FR-20", "Reservation hold", "Selecting slots and pressing “Hold slot” creates a HELD reservation that blocks the slot for 5 minutes (BR-03), and the booking form shows a countdown.", "M"],
    ["FR-21", "Transactional conflict-safe commit", "On confirmation the system, inside one database transaction, locks the equipment row, re-verifies the hold, the qualification and the equipment status, and re-checks for overlapping blocking reservations (BR-04) before committing. Two users can never both obtain the same slot.", "M"],
    ["FR-22", "Purpose of use", "The user may enter a short purpose (up to 255 characters) that is shown to the Administrator for flagged equipment.", "S"],
    ["FR-23", "View my reservations", "Lab Users see their past, current and future reservations with status and any rejection or cancellation reason.", "M"],
    ["FR-24", "Cancel reservation", "Lab Users cancel their own CONFIRMED or PENDING_APPROVAL reservation before its start time, which frees the slot immediately.", "S"],
    ["FR-25", "View my qualifications", "Lab Users see which equipment they are qualified to book.", "S"],
  ]],
  ["Hybrid approval (Administrator)", [
    ["FR-26", "Auto-confirmation", "A committed reservation for non-flagged equipment becomes CONFIRMED immediately without human action.", "M"],
    ["FR-27", "Approval routing", "A committed reservation for flagged equipment becomes PENDING_APPROVAL, keeps the slot blocked and appears in the Administrator’s approval queue.", "M"],
    ["FR-28", "Approve / reject", "Administrator approves (→ CONFIRMED) or rejects (→ REJECTED) a pending reservation. A rejection requires a reason. Decider and timestamp are recorded.", "M"],
    ["FR-29", "Stale pending expiry", "Pending requests not decided before their start time become EXPIRED (BR-06).", "S"],
    ["FR-30", "Outcome visibility", "Approval, rejection and system-cancellation outcomes appear on the Lab User’s dashboard (no external e-mail/SMS).", "M"],
  ]],
  ["Usage tracking (Researcher / Student)", [
    ["FR-31", "Check-in", "Within the check-in window (BR-07) the user checks in. The system records the actual start time in a usage session and the reservation becomes IN_USE.", "M"],
    ["FR-32", "Check-out", "The user checks out. The actual end time is recorded and the reservation becomes COMPLETED. Early check-out is allowed (BR-08).", "M"],
    ["FR-33", "No-show detection", "A CONFIRMED reservation with no check-in by start + 15 minutes becomes NO_SHOW (BR-07).", "M"],
    ["FR-34", "Open sessions", "Sessions not checked out remain closable later and are listed in reports (BR-08).", "S"],
  ]],
  ["Utilisation reporting (Administrator)", [
    ["FR-35", "Scheduled vs actual", "For a chosen date range, report scheduled hours (reservations that reached COMPLETED, IN_USE or NO_SHOW) against actual hours (check-in to check-out) per equipment.", "M"],
    ["FR-36", "No-show report", "Report no-show counts per equipment and per role.", "M"],
    ["FR-37", "Utilisation by role", "Group the same measures by role (Researcher vs Student), including utilisation % = actual ÷ scheduled.", "S"],
    ["FR-38", "Not-checked-out list", "List sessions still open after their scheduled end.", "S"],
    ["FR-39", "CSV export", "Export the displayed report as a CSV file.", "C"],
  ]],
  ["Logging", [
    ["FR-40", "Event log", "Key events are written to a file-based log with timestamp and user ID: logins (success and failure), detected booking conflicts, approval decisions, system cancellations and application errors.", "S"],
  ]],
];
frGroups.forEach(([g, rows]) => {
  body.push(tableCaption("A", `Functional requirements – ${g}`));
  body.push(table(["ID", "Requirement", "Description", "Pri."], rows, [10, 20, 63, 7]));
});

body.push(H3("A.2.2 Non-functional requirements"));
body.push(tableCaption("A", "Non-functional requirements"));
body.push(table(["ID", "Category", "Requirement", "Measure / acceptance target", "Pri."], [
  ["NFR-01", "Security", "Passwords are stored only as salted hashes.", "`password_hash()` (bcrypt, cost ≥ 10) and `password_verify()`. No plain-text password in the database or logs.", "M"],
  ["NFR-02", "Security", "Protection against SQL injection.", "100 % of queries use PDO prepared statements. No user input is concatenated into SQL.", "M"],
  ["NFR-03", "Security", "Protection against XSS and CSRF.", "All output is escaped with `htmlspecialchars()`. Every state-changing request carries a per-session CSRF token that is verified on the server.", "M"],
  ["NFR-04", "Security", "Authorisation is enforced on the server.", "Every controller action calls `requireRole()`. Hiding a button is never the only control (tested with Postman calls made under the wrong role).", "M"],
  ["NFR-05", "Security", "Session hardening and brute-force mitigation.", "Session ID regenerated at login; 30-minute idle timeout; 5 consecutive failed logins lock that e-mail for 15 minutes.", "S"],
  ["NFR-06", "Data integrity / concurrency", "No double-booking under concurrent requests.", "In a test of 20 simultaneous requests for the same slot, exactly one succeeds and 19 receive SLOT_TAKEN. InnoDB transactions with `SELECT … FOR UPDATE`.", "M"],
  ["NFR-07", "Data integrity", "Referential and domain integrity enforced by the database.", "Foreign keys on all relationships, UNIQUE on e-mail and asset tag, `CHECK (end_time > start_time)`, ENUM status columns.", "M"],
  ["NFR-08", "Data integrity", "History is preserved.", "No DELETE statements on business tables (BR-10). Every status change records who and when.", "M"],
  ["NFR-09", "Performance", "Responsive availability calendar.", "Calendar data for one day and up to 50 items of equipment returns in < 2 s with 50 concurrent users on lab-server hardware.", "S"],
  ["NFR-10", "Performance", "Fast booking commit.", "Hold and confirm requests complete in < 1 s (95th percentile) under normal load. Indexed overlap query.", "S"],
  ["NFR-11", "Performance", "Report generation.", "A one-month report over ≤ 5,000 reservations renders in < 5 s.", "C"],
  ["NFR-12", "Usability", "Efficient navigation.", "Each role reaches its core task (book, approve, grant, report) in ≤ 3 clicks from its dashboard.", "S"],
  ["NFR-13", "Usability", "Clear feedback.", "Every rejected action shows a plain-language reason. Disabled elements state why they are disabled. Status badges are consistent across screens.", "M"],
  ["NFR-14", "Usability / compatibility", "Browser and screen support.", "Works on current Chrome, Firefox and Edge; usable from 768 px (tablet) width upwards.", "S"],
  ["NFR-15", "Maintainability", "Layered MVC structure.", "Router → Controllers → Services → Models → DB. No SQL in controllers or views. One class per file. Code in Git with meaningful commits.", "M"],
  ["NFR-16", "Maintainability", "Consistent API contract.", "All JSON endpoints return `{success, data, error}`, with error codes from a fixed list (e.g. NOT_QUALIFIED, SLOT_TAKEN, HOLD_EXPIRED).", "S"],
  ["NFR-17", "Maintainability", "Central configuration.", "Lab hours, slot size, hold duration, grace periods and DB credentials live only in `config.php`.", "S"],
  ["NFR-18", "Reliability", "Graceful error handling.", "Uncaught exceptions are logged with context and the user sees a friendly error page. Failed transactions are rolled back completely.", "M"],
  ["NFR-19", "Portability", "Standard deployment.", "Runs on XAMPP/WAMP with PHP 8.x and MySQL 8.x. Installed from one `.sql` script that seeds the root Administrator and sample data.", "M"],
  ["NFR-20", "Auditability", "Traceable key events.", "Log entries (FR-40) contain timestamp, user ID, event type and affected record ID.", "S"],
], [10, 14, 25, 44, 7]));

body.push(H3("A.2.3 Role–permission matrix"));
body.push(P("Table A.13 summarises which role may perform each function. It forms the basis of the server-side authorisation checks (FR-04, NFR-04)."));
body.push(tableCaption("A", "Role–permission matrix (✓ = allowed, R = read-only, — = not allowed)"));
body.push(table(["Function", "Admin", "Technician", "Researcher", "Student"], [
  ["Log in, change own password, log out", "✓", "✓", "✓", "✓"],
  ["Create / edit / deactivate users, reset passwords", "✓", "—", "—", "—"],
  ["Add / edit / retire equipment; flag “requires approval”", "✓", "—", "—", "—"],
  ["Set equipment Available / Maintenance", "—", "✓", "—", "—"],
  ["Grant / revoke qualifications", "—", "✓", "—", "—"],
  ["View all users’ qualifications", "R", "✓", "—", "—"],
  ["View availability calendar", "R", "R", "✓", "✓"],
  ["Hold / confirm a reservation", "—", "—", "✓", "✓"],
  ["View / cancel own reservations", "—", "—", "✓", "✓"],
  ["Check in / check out", "—", "—", "✓", "✓"],
  ["View own qualifications", "—", "—", "✓", "✓"],
  ["Approve / reject pending reservations", "✓", "—", "—", "—"],
  ["Generate / export usage reports", "✓", "—", "—", "—"],
], [44, 14, 14, 14, 14], { center: true }));

// ---------- A.3 Use case modelling ----------
body.push(H2("A.3 Use Case Modelling"));
body.push(H3("A.3.1 Use case diagram"));
body.push(P("Figure A.1 models the interactions between the actors and LERS. Two **abstract actors** remove repetition. **Authenticated User** carries the common authentication use cases and is specialised by Administrator, Technician and Lab User. **Lab User** is specialised by Researcher and Student, which reflects the proposal’s statement that both roles have the same booking mechanics. The use cases are grouped into four subsystem boundaries."));
body.push(...figure("A", "Use case diagram of the Laboratory Equipment Reservation System", "diagrams/01-use-case.png", 8.4));

body.push(tableCaption("A", "Actor descriptions"));
body.push(table(["Actor", "Description"], [
  ["Authenticated User _(abstract)_", "Any person with an account. Inherited by all concrete roles."],
  ["Administrator", "Lab manager. Owns user accounts, equipment records, the approval queue and reporting."],
  ["Technician", "Manages qualifications and equipment maintenance status. Has no user-management or approval authority."],
  ["Lab User _(abstract)_", "Any user who books equipment."],
  ["Researcher", "Postgraduate or faculty member. Specialises Lab User."],
  ["Student", "Undergraduate or general user. Specialises Lab User."],
], [28, 72]));

body.push(tableCaption("A", "Use case catalogue"));
body.push(table(["ID", "Use case", "Primary actor", "Relationships"], [
  ["UC-01", "Login", "Authenticated User", "Extended by _Reset Password (forced, first login)_"],
  ["UC-02", "Make Reservation", "Lab User", "Includes _Verify Qualification_, _Place Reservation Hold_, _Check Booking Conflict_; extended by _Route for Approval_"],
  ["UC-03", "Approve / Reject Reservation", "Administrator", "Extended by _Provide Rejection Reason_"],
  ["UC-04", "Grant / Revoke Qualification", "Technician", "Extended by _Cancel Affected Reservations_"],
  ["UC-05", "Check In / Check Out", "Lab User", "—"],
  ["UC-06", "Generate Usage Report", "Administrator", "—"],
  ["UC-07", "Change Password", "Authenticated User", "—"],
  ["UC-08", "Logout", "Authenticated User", "—"],
  ["UC-09", "View Availability Calendar", "Lab User", "—"],
  ["UC-10", "View My Reservations", "Lab User", "—"],
  ["UC-11", "Cancel Reservation", "Lab User", "—"],
  ["UC-12", "View My Qualifications", "Lab User", "—"],
  ["UC-13", "Manage User Accounts", "Administrator", "—"],
  ["UC-14", "Manage Equipment", "Administrator", "Extended by _Flag Equipment as Requires Approval_"],
  ["UC-15", "Update Equipment Status", "Technician", "Extended by _Cancel Affected Reservations_"],
], [10, 28, 20, 42]));

body.push(P("**Key relationships and stereotypes.**"));
body.push(bullet("**<<include>>** – _Make Reservation_ always includes _Verify Qualification_, _Place Reservation Hold_ and _Check Booking Conflict_. These steps are mandatory and are re-run at commit time."));
body.push(bullet("**<<extend>>** – _Reset Password_ extends _Login_ only when the account has a temporary password. _Route for Approval_ extends _Make Reservation_ only for flagged equipment. _Provide Rejection Reason_ extends _Approve / Reject Reservation_ on rejection. _Flag Equipment as Requires Approval_ extends _Manage Equipment_. _Cancel Affected Reservations_ extends both _Grant / Revoke Qualification_ and _Update Equipment Status_ when future bookings are affected."));

body.push(H3("A.3.2 Use case narratives"));
body.push(P("The six most important use cases are described below in the module’s narrative format. Together they cover the main contributions of the project: secure bootstrap (UC-01), the conflict-safe booking engine (UC-02), the hybrid approval workflow (UC-03), qualification gating (UC-04), usage tracking (UC-05) and utilisation reporting (UC-06)."));

const narratives = [
  {
    id: "UC-01", name: "Login", actor: "Authenticated User (Administrator, Technician, Researcher or Student)",
    goal: "Gain authenticated access to the system and reach the role-specific dashboard.",
    pre: ["1. The user has an account created by an Administrator, or is the pre-seeded root Administrator.", "2. The user is not currently logged in."],
    post: ["**Success:** a new session holds the user ID and role; `last_login_at` is updated; the user is on their role dashboard.", "**Failure:** no session is created and the failed attempt is logged."],
    rel: "**Extends:** Reset Password (forced, first login) – when `must_reset_password` is true.",
    main: ["1. User opens the LERS login page.", "2. User enters e-mail and password and selects **Sign in**.", "3. System validates that both fields are present and the e-mail is well-formed.", "4. System retrieves the account by e-mail and verifies the password with `password_verify()`.", "5. System confirms the account is active.", "6. System confirms the account does not require a password reset.", "7. System regenerates the session ID, stores the user ID and role in the session and updates `last_login_at`.", "8. System redirects the user to the dashboard for their role."],
    ext: ["**4a. Invalid credentials:** System shows the generic message “Invalid email or password” (it does not reveal which field was wrong) and logs the failure. After 5 consecutive failures the e-mail is locked for 15 minutes.", "**5a. Account deactivated:** System refuses login and shows “Your account is deactivated – please contact the Lab Administrator”.", "**6a. Temporary password (<<extend>> Reset Password):**", "   1. System redirects to the Reset Password page and blocks every other page.", "   2. User enters the temporary password, a new password and its confirmation.", "   3. System checks the password policy (≥ 8 characters, a letter and a digit, different from the temporary password) and that the two entries match.", "   4. System stores the new hash and sets `must_reset_password` to false.", "   5. Use case resumes at step 7.", "**6a.3a. Policy not met:** System lists the unmet rules and stays on the Reset Password page."],
  },
  {
    id: "UC-02", name: "Make Reservation", actor: "Lab User (Researcher / Student)",
    goal: "Reserve a time slot on a piece of equipment that the user is qualified to use, without any possibility of double-booking.",
    pre: ["1. Lab User is authenticated (UC-01) and the account is active.", "2. The equipment exists and is not retired."],
    post: ["**Success:** a reservation exists with status CONFIRMED (non-flagged equipment) or PENDING_APPROVAL (flagged equipment). The slot is no longer available to other users.", "**Failure:** no blocking reservation remains for this attempt (the hold is EXPIRED or was never created)."],
    rel: ["**Includes:** Verify Qualification, Check Booking Conflict, Place Reservation Hold.", "**Extends:** Route for Approval (when the equipment requires approval)."],
    main: ["1. Lab User opens **Book Equipment**. System runs the lifecycle sweep and shows the availability calendar for the chosen date. Equipment the user is not qualified for, or that is under maintenance, is shown disabled with the reason.", "2. Lab User selects an item of equipment and one or more contiguous 30-minute slots and selects **Hold slot & continue**.", "3. System validates the slot rules: within lab hours, on the 30-minute grid, same day, start in the future (BR-01).", "4. System executes <<include>> **Verify Qualification**: the user holds an active qualification and the equipment is AVAILABLE.", "5. System begins a transaction, locks the equipment row and executes <<include>> **Check Booking Conflict** against all blocking reservations (BR-04).", "6. System executes <<include>> **Place Reservation Hold**: it inserts a HELD reservation with `hold_expires_at` = now + 5 min, commits, and shows the booking form with a countdown.", "7. Lab User enters the purpose of use and selects **Confirm booking**.", "8. In a new transaction, System locks the equipment row, checks that the hold is still valid, and re-runs Verify Qualification and Check Booking Conflict (excluding its own hold).", "9. The equipment is not flagged, so System sets the status to CONFIRMED, commits, logs the booking and shows “Booking confirmed”."],
    ext: ["**2a. Disabled equipment selected:** The calendar row is disabled and states why. If a crafted request reaches the server anyway, step 4 rejects it.", "**3a. Invalid slot:** System shows the rule violated (e.g. “Bookings must be within 08:00–18:00”). No hold is created.", "**4a. Not qualified / equipment not available:** System returns NOT_QUALIFIED or EQUIPMENT_UNAVAILABLE. No hold is created.", "**5a. Slot already taken:** System rolls back, shows “This slot was just taken – please choose another”, and refreshes the calendar.", "**7a. User releases the hold:** System sets the reservation to EXPIRED and the slot becomes free immediately.", "**8a. Hold expired, conflict detected or qualification revoked meanwhile:** System sets the reservation to EXPIRED, logs the event and shows “Slot no longer available”.", "**9a. Equipment requires approval (<<extend>> Route for Approval):**", "   1. System sets the status to PENDING_APPROVAL (the slot stays blocked).", "   2. The request appears in the Administrator’s approval queue (UC-03).", "   3. System shows “Booking submitted – pending Administrator approval”."],
  },
  {
    id: "UC-03", name: "Approve / Reject Reservation", actor: "Administrator",
    goal: "Review pending reservations for approval-flagged equipment and decide whether each is allowed.",
    pre: ["1. Administrator is authenticated.", "2. At least one reservation is in PENDING_APPROVAL with a start time in the future."],
    post: ["The reservation is CONFIRMED or REJECTED, with `decided_by`, `decided_at` (and `rejection_reason` when rejected) recorded. The decision is logged and shown on the requester’s dashboard. A rejection frees the slot."],
    rel: "**Extends:** Provide Rejection Reason (on rejection).",
    main: ["1. Administrator opens the **Approval Queue**. System runs the lifecycle sweep (stale pending requests become EXPIRED) and lists pending requests in start-time order, with requester, role, equipment, time and purpose.", "2. Administrator selects a request to evaluate.", "3. Administrator selects **Approve**.", "4. System re-reads the reservation within a transaction and confirms it is still PENDING_APPROVAL and its start time is in the future.", "5. System sets the status to CONFIRMED, records `decided_by` and `decided_at`, commits and logs the decision.", "6. System removes the request from the queue and confirms the action. The requester now sees CONFIRMED."],
    ext: ["**1a. No pending requests:** System shows “No reservations are awaiting approval”.", "**3a. Request rejection (<<extend>> Provide Rejection Reason):**", "   1. Administrator selects **Reject**.", "   2. System opens the Provide Rejection Reason dialog.", "   3. Administrator enters a reason (required, ≤ 255 characters).", "   4. System sets the status to REJECTED with the reason, `decided_by` and `decided_at`, frees the slot, and logs the decision. The requester sees the reason on their dashboard.", "**3a.3a. Empty reason:** System refuses the rejection and highlights the field.", "**4a. Request no longer pending** (the user cancelled, or it expired): System shows “This request is no longer pending” and refreshes the queue."],
  },
  {
    id: "UC-04", name: "Grant / Revoke Qualification", actor: "Technician",
    goal: "Control which Lab Users are allowed to book each piece of equipment, so that only trained users operate it.",
    pre: ["1. Technician is authenticated.", "2. The target user is an active Researcher or Student.", "3. The equipment is not retired."],
    post: ["**Grant:** an active qualification exists for the user–equipment pair, with `granted_by` and `granted_at`.", "**Revoke:** the qualification has `revoked_by` and `revoked_at` set. All of the user’s future CONFIRMED / PENDING_APPROVAL reservations for that equipment are CANCELLED with reason “Qualification revoked”. The event is logged."],
    rel: "**Extends:** Cancel Affected Reservations (on revoke, when future bookings exist).",
    main: ["1. Technician opens **Qualifications**.", "2. Technician selects a user. System lists every item of equipment with the user’s qualification status (Qualified / Not qualified / Revoked).", "3. Technician selects **Grant** for an item of equipment.", "4. System verifies that no active qualification already exists for the pair.", "5. System inserts the qualification with `granted_by` and `granted_at`, logs it, and updates the row to QUALIFIED. The equipment becomes bookable for the user."],
    ext: ["**3a. Revoke qualification:**", "   1. Technician selects **Revoke**.", "   2. System counts the user’s future reservations for that equipment and shows a confirmation, e.g. “2 future reservations will be cancelled”.", "   3. Technician confirms.", "   4. In one transaction, System sets `revoked_by` / `revoked_at` and executes <<extend>> **Cancel Affected Reservations** (status CANCELLED, `cancelled_by` = Technician, reason “Qualification revoked”).", "   5. Affected users see a cancellation notice on their dashboard.", "**3a.3a. Technician cancels the dialog:** Nothing changes.", "**4a. Already qualified** (e.g. double submission): No duplicate is created and System reports that the user is already qualified.", "**Note:** a reservation already IN_USE is not affected. The session in progress is allowed to finish."],
  },
  {
    id: "UC-05", name: "Check In / Check Out", actor: "Lab User (Researcher / Student)",
    goal: "Record the actual start and end of an equipment usage session so that actual usage can be compared with the schedule.",
    pre: ["1. Lab User is authenticated.", "2. For check-in: the user owns a CONFIRMED reservation for today. For check-out: the user owns an IN_USE reservation."],
    post: ["**Check-in:** a usage session exists with `check_in_at` and the reservation is IN_USE.", "**Check-out:** `check_out_at` is recorded and the reservation is COMPLETED."],
    rel: "—",
    main: ["1. Lab User opens the **Dashboard**. System runs the lifecycle sweep (marking no-shows) and lists today’s reservations with the action valid for each.", "2. Within the check-in window (start − 10 min to start + 15 min), Lab User selects **Check in**.", "3. System verifies ownership, CONFIRMED status and the check-in window.", "4. In one transaction System creates a usage session with `check_in_at` = now and sets the reservation to IN_USE.", "5. Dashboard shows the reservation as IN USE with the elapsed time.", "6. When finished, Lab User selects **Check out**.", "7. System verifies ownership, IN_USE status and an open session.", "8. System records `check_out_at` = now and sets the reservation to COMPLETED.", "9. System shows the actual duration against the scheduled duration."],
    ext: ["**2a. Before the window opens:** **Check in** is disabled and shows “Check-in opens at 09:50”.", "**2b. Grace period passed:** The sweep has already marked the reservation NO_SHOW. It is shown as NO_SHOW and cannot be checked in.", "**3a / 7a. Invalid request** (not the owner, wrong status, repeated click): System returns an error envelope and changes nothing.", "**6a. Early finish:** Check-out before the scheduled end is allowed. The shorter actual usage is recorded.", "**6b. User forgets to check out:** The reservation stays IN_USE and the user can still check out later. Until then, reports list the session as “not checked out”."],
  },
  {
    id: "UC-06", name: "Generate Usage Report", actor: "Administrator",
    goal: "Compare scheduled with actual usage and identify no-shows and under-used equipment, to support decisions by the lab and the department.",
    pre: ["Administrator is authenticated."],
    post: ["The report is displayed (and optionally exported as CSV). No business data is modified, apart from lifecycle-sweep updates."],
    rel: "—",
    main: ["1. Administrator opens **Usage Reports**.", "2. Administrator chooses a date range and a grouping (by Equipment or by Role) and selects **Run report**.", "3. System validates the range (from ≤ to, at most one year).", "4. System runs the lifecycle sweep so that no-shows are up to date.", "5. System aggregates, per group: scheduled hours (reservations that reached COMPLETED, IN_USE or NO_SHOW), actual hours (sum of check-out − check-in for closed sessions), utilisation % (actual ÷ scheduled), no-show count, and sessions not checked out.", "6. System displays summary tiles and the grouped table."],
    ext: ["**2a. Export CSV:** System returns the same aggregated data as a downloadable CSV file.", "**3a. Invalid range:** System shows a validation message and does not run the report.", "**5a. No data:** System shows “No reservations in the selected period”."],
  },
];
narratives.forEach((n) => body.push(...narrative(n)));

// =====================================================================
// PART B — SYSTEM DESIGN
// =====================================================================
body.push(H1("Part B – System Design"));

// ---------- B.1 Architecture ----------
body.push(H2("B.1 System Architecture"));
body.push(P("LERS is a three-tier web application. The application tier uses a **layered MVC** structure built without a framework, as stated in the proposal. A single front controller receives every request. A lightweight router sends the request through an authentication and role guard to a controller. Controllers stay thin and delegate business rules to service classes, and services use model classes for all database access. Figure B.1 shows the major components and how they interact."));
body.push(...figure("B", "High-level system architecture", "diagrams/02-architecture.png", 7.6));
body.push(tableCaption("B", "Component responsibilities"));
body.push(table(["Component", "Responsibility"], [
  ["Client tier (browser)", "Renders the HTML views, performs client-side validation, draws the availability calendar and hold countdown, and calls the JSON endpoints with `fetch()`."],
  ["Front controller + Router", "`public/index.php` is the only public entry point. The router maps HTTP method and path to a controller action."],
  ["Auth & RBAC guard", "Rejects unauthenticated requests, forces the password-reset page when required, checks the role against the permission matrix, and verifies the CSRF token on state-changing requests."],
  ["Controllers", "Translate HTTP input into service calls, then render a view (pages) or a `JsonResponse` (AJAX endpoints). Contain no SQL and no business rules."],
  ["Services", "Hold the business rules: slot validation, the hold → commit transaction, approval routing, cascading cancellations, the check-in window, report aggregation. `LifecycleSweeper` applies the time-based transitions lazily (BR-11)."],
  ["Models", "One class per table using PDO prepared statements. `ReservationModel` provides `lockEquipmentRow()` and `findOverlapping()` for the concurrency protocol."],
  ["Views / JsonResponse", "PHP templates for pages. A uniform `{success, data, error}` envelope for JSON."],
  ["Logger / config", "File-based event log (`logs/app.log`). Central configuration for lab hours, durations and database credentials."],
  ["Data tier", "MySQL 8 with the InnoDB engine (transactions, row locks, foreign keys)."],
], [26, 74]));

body.push(H3("Key architectural decisions"));
body.push(bullet("**Conflict safety without range-exclusion constraints.** MySQL has no equivalent of PostgreSQL’s `EXCLUDE` constraints, so double-booking is prevented with a transactional protocol. Each hold or commit locks the equipment row (`SELECT … FOR UPDATE`), which serialises all writers for that equipment. The service then re-checks for overlaps before inserting or updating. Bookings for different equipment never block one another."));
body.push(bullet("**Two-step hold → commit.** The short hold keeps a slot for the user while they complete the form. The commit re-verifies everything, so stale UI state can never produce an invalid booking."));
body.push(bullet("**Lazy lifecycle sweep in place of cron.** Expiring holds, expiring stale pending requests and marking no-shows are idempotent UPDATE statements run at the start of relevant read requests. This keeps deployment to plain XAMPP/WAMP (NFR-19)."));
body.push(bullet("**Thin controllers, rich services.** Business rules sit in services that can be exercised directly from Postman-driven endpoints and tests, independent of the HTML views."));

// ---------- B.2 Detailed design ----------
body.push(H2("B.2 Detailed System Design"));
body.push(H3("B.2.1 Class diagram – domain model"));
body.push(P("Figure B.2 shows the domain classes and their associations. The four roles are modelled with a `Role` enumeration on `User` instead of subclasses. The roles differ in permissions rather than in data or behaviour, and this maps directly to the relational schema. `Reservation` is the central class, and its behaviour methods implement the state machine in Figure B.5. `UsageSession` is composed into `Reservation` (0..1) because it cannot exist without one."));
body.push(...figure("B", "UML class diagram – domain model", "diagrams/03-class-domain.png", 8.0));
body.push(tableCaption("B", "Domain classes"));
body.push(table(["Class", "Purpose and key behaviour"], [
  ["User", "Account with role, hashed password and lifecycle flags. `verifyPassword()`, `changePassword()`, `deactivate()`, `hasRole()`."],
  ["Equipment", "Bookable asset. `requiresApproval` drives the hybrid approval. `isBookable()` is true only when status is AVAILABLE."],
  ["Qualification", "Links a Lab User to a piece of equipment. Revocation is a soft delete (`revoke()` sets `revokedAt`), so history is kept."],
  ["Reservation", "Booking of an equipment time window. Holds status, hold expiry, decision fields and cancellation fields. `overlaps()` and `isBlocking()` implement BR-04, and the transition methods enforce the allowed state changes."],
  ["UsageSession", "Actual check-in / check-out times for one reservation. `actualMinutes()` feeds the reports."],
  ["Role, EquipmentStatus, ReservationStatus", "Enumerations shared by the domain model and the database ENUM columns."],
], [24, 76]));

body.push(H3("B.2.2 Class diagram – application layer"));
body.push(P("Figure B.3 shows how the MVC layers are organised. All controllers extend `BaseController`, which provides `requireLogin()`, `requireRole()`, `render()` and `json()`. Each controller depends on one service. Services depend on models, and models share a singleton `Database` wrapper around PDO. `Logger` and `JsonResponse` are cross-cutting utilities."));
body.push(...figure("B", "UML class diagram – application layer (controllers, services, models)", "diagrams/04-class-application.png", 8.0));

body.push(H3("B.2.3 Sequence diagram – conflict-safe booking (hold → commit)"));
body.push(P("Figure B.4 traces the main booking path (UC-02) through the layers. It shows the two separate transactions, the equipment-row lock and the overlap re-check that together satisfy FR-21 and NFR-06."));
body.push(...figure("B", "Sequence diagram – reservation hold and transactional commit", "diagrams/05-sequence-booking.png", 8.4));

body.push(H3("B.2.4 State diagrams"));
body.push(P("State diagrams are used for the three entities whose lifecycle drives business rules: Reservation, Equipment and User account."));
body.push(...figure("B", "State diagram – Reservation", "diagrams/06-state-reservation.png", 6.5));
body.push(tableCaption("B", "Reservation states"));
body.push(table(["State", "Meaning", "Blocks slot?"], [
  ["HELD", "Slot temporarily reserved while the user completes the booking form (≤ 5 min).", "Yes (until `hold_expires_at`)"],
  ["PENDING_APPROVAL", "Committed booking for flagged equipment, awaiting the Administrator’s decision.", "Yes"],
  ["CONFIRMED", "Booking is valid and awaiting the user’s arrival.", "Yes"],
  ["IN_USE", "User has checked in. A usage session is open.", "Yes"],
  ["COMPLETED", "User has checked out. Actual usage is recorded.", "No (final)"],
  ["NO_SHOW", "No check-in by start + 15 minutes.", "No (final)"],
  ["REJECTED", "Administrator rejected the request (reason recorded).", "No (final)"],
  ["EXPIRED", "Hold timed out, commit failed the re-check, or a pending request was not decided before its start.", "No (final)"],
  ["CANCELLED", "Cancelled by the user, or by the system because of maintenance, retirement, qualification revocation or user deactivation.", "No (final)"],
], [22, 58, 20]));
body.push(...figure("B", "State diagram – Equipment", "diagrams/07-state-equipment.png", 4.4));
body.push(...figure("B", "State diagram – User account", "diagrams/08-state-user-account.png", 4.4));

// ---------- B.3 Database ----------
body.push(H2("B.3 Database Design"));
body.push(H3("B.3.1 Entity–relationship diagram"));
body.push(P("Figure B.8 shows the ERD in crow’s-foot notation. The schema contains the five entities named in the proposal (users, equipment, qualifications, reservations, usage_sessions) plus a `roles` lookup table. Attributes marked with a circle are mandatory (NOT NULL). Unmarked attributes are optional."));
body.push(...figure("B", "Entity–relationship diagram (crow’s-foot notation)", "diagrams/09-erd.png", 7.6));
body.push(tableCaption("B", "Relationships"));
body.push(table(["Relationship", "Cardinality", "Description"], [
  ["roles – users", "1 : 0..*", "Every user has exactly one role. A role may be held by many users."],
  ["users – users (created_by)", "0..1 : 0..*", "Records which Administrator created each account (null for the seeded root Administrator)."],
  ["users – qualifications (holder)", "1 : 0..*", "A Lab User may hold many qualifications."],
  ["equipment – qualifications", "1 : 0..*", "An item of equipment may have many qualified users."],
  ["users – qualifications (granted_by / revoked_by)", "1 : 0..* / 0..1 : 0..*", "The Technician who granted or revoked the qualification."],
  ["users – reservations (booker)", "1 : 0..*", "A Lab User may make many reservations."],
  ["equipment – reservations", "1 : 0..*", "An item of equipment may have many reservations over time (never overlapping while blocking)."],
  ["users – reservations (decided_by / cancelled_by)", "0..1 : 0..*", "The Administrator who decided, or the person who cancelled (user, Technician or Administrator)."],
  ["reservations – usage_sessions", "1 : 0..1", "A reservation has at most one usage session, created at check-in."],
], [33, 17, 50]));

body.push(H3("B.3.2 Relational schema"));
body.push(P("Notation: primary keys are **underlined**, foreign keys are marked with **#** and the referenced relation is shown in brackets."));
const rel = (name, cols) => new Paragraph({
  spacing: { after: 100 }, indent: { left: 200 },
  children: [new TextRun({ text: name, bold: true }), new TextRun("("),
    ...cols.flatMap((c, i) => {
      const parts = [];
      if (c.pk) parts.push(new TextRun({ text: c.n, underline: {} }));
      else parts.push(new TextRun({ text: (c.fk ? "#" : "") + c.n + (c.fk ? ` [${c.fk}]` : "") }));
      if (i < cols.length - 1) parts.push(new TextRun(", "));
      return parts;
    }), new TextRun(")")],
});
body.push(
  rel("ROLES", [{ n: "role_id", pk: 1 }, { n: "role_name" }]),
  rel("USERS", [{ n: "user_id", pk: 1 }, { n: "role_id", fk: "ROLES" }, { n: "full_name" }, { n: "email" }, { n: "password_hash" }, { n: "must_reset_password" }, { n: "is_active" }, { n: "created_at" }, { n: "created_by", fk: "USERS" }, { n: "last_login_at" }]),
  rel("EQUIPMENT", [{ n: "equipment_id", pk: 1 }, { n: "asset_tag" }, { n: "name" }, { n: "category" }, { n: "location" }, { n: "description" }, { n: "requires_approval" }, { n: "status" }, { n: "created_at" }, { n: "updated_at" }]),
  rel("QUALIFICATIONS", [{ n: "qualification_id", pk: 1 }, { n: "user_id", fk: "USERS" }, { n: "equipment_id", fk: "EQUIPMENT" }, { n: "granted_by", fk: "USERS" }, { n: "granted_at" }, { n: "revoked_by", fk: "USERS" }, { n: "revoked_at" }]),
  rel("RESERVATIONS", [{ n: "reservation_id", pk: 1 }, { n: "user_id", fk: "USERS" }, { n: "equipment_id", fk: "EQUIPMENT" }, { n: "start_time" }, { n: "end_time" }, { n: "purpose" }, { n: "status" }, { n: "hold_expires_at" }, { n: "decided_by", fk: "USERS" }, { n: "decided_at" }, { n: "rejection_reason" }, { n: "cancelled_by", fk: "USERS" }, { n: "cancelled_at" }, { n: "cancel_reason" }, { n: "created_at" }]),
  rel("USAGE_SESSIONS", [{ n: "session_id", pk: 1 }, { n: "reservation_id", fk: "RESERVATIONS" }, { n: "check_in_at" }, { n: "check_out_at" }]),
);

const tdef = (name, rows) => { body.push(tableCaption("B", `Table definition – ${name}`)); body.push(table(["Column", "Data type", "Null", "Key / constraint", "Description"], rows, [22, 18, 7, 25, 28], { cantSplit: true })); };
tdef("roles", [
  ["role_id", "TINYINT UNSIGNED", "No", "PK, AUTO_INCREMENT", "Role identifier"],
  ["role_name", "VARCHAR(20)", "No", "UNIQUE", "ADMIN, TECHNICIAN, RESEARCHER, STUDENT"],
]);
tdef("users", [
  ["user_id", "INT UNSIGNED", "No", "PK, AUTO_INCREMENT", "User identifier"],
  ["role_id", "TINYINT UNSIGNED", "No", "FK → roles", "Assigned role"],
  ["full_name", "VARCHAR(100)", "No", "", "Display name"],
  ["email", "VARCHAR(150)", "No", "UNIQUE", "Login identifier"],
  ["password_hash", "VARCHAR(255)", "No", "", "bcrypt hash from `password_hash()`"],
  ["must_reset_password", "BOOLEAN", "No", "DEFAULT TRUE", "Forces reset at next login"],
  ["is_active", "BOOLEAN", "No", "DEFAULT TRUE", "False = deactivated"],
  ["created_at", "DATETIME", "No", "DEFAULT CURRENT_TIMESTAMP", ""],
  ["created_by", "INT UNSIGNED", "Yes", "FK → users", "Creating Administrator (null for the root Administrator)"],
  ["last_login_at", "DATETIME", "Yes", "", ""],
]);
tdef("equipment", [
  ["equipment_id", "INT UNSIGNED", "No", "PK, AUTO_INCREMENT", ""],
  ["asset_tag", "VARCHAR(30)", "No", "UNIQUE", "Institution asset code, e.g. SP-01"],
  ["name", "VARCHAR(100)", "No", "", ""],
  ["category", "VARCHAR(50)", "No", "", "Used for calendar filtering"],
  ["location", "VARCHAR(100)", "No", "", "Room / lab"],
  ["description", "TEXT", "Yes", "", ""],
  ["requires_approval", "BOOLEAN", "No", "DEFAULT FALSE", "Hybrid approval flag"],
  ["status", "ENUM('AVAILABLE','MAINTENANCE','RETIRED')", "No", "DEFAULT 'AVAILABLE'", ""],
  ["created_at / updated_at", "DATETIME", "No", "Auto timestamps", ""],
]);
tdef("qualifications", [
  ["qualification_id", "INT UNSIGNED", "No", "PK, AUTO_INCREMENT", ""],
  ["user_id", "INT UNSIGNED", "No", "FK → users", "Qualified Lab User"],
  ["equipment_id", "INT UNSIGNED", "No", "FK → equipment", ""],
  ["granted_by", "INT UNSIGNED", "No", "FK → users", "Technician"],
  ["granted_at", "DATETIME", "No", "", ""],
  ["revoked_by", "INT UNSIGNED", "Yes", "FK → users", "Technician"],
  ["revoked_at", "DATETIME", "Yes", "", "Null = active"],
  ["active_key", "TINYINT (generated)", "Yes", "UNIQUE (user_id, equipment_id, active_key)", "`IF(revoked_at IS NULL, 1, NULL)`: allows only one active qualification per pair while keeping history"],
]);
tdef("reservations", [
  ["reservation_id", "INT UNSIGNED", "No", "PK, AUTO_INCREMENT", ""],
  ["user_id", "INT UNSIGNED", "No", "FK → users", "Booker"],
  ["equipment_id", "INT UNSIGNED", "No", "FK → equipment", ""],
  ["start_time", "DATETIME", "No", "CHECK (end_time > start_time)", "Scheduled start (30-min grid)"],
  ["end_time", "DATETIME", "No", "", "Scheduled end"],
  ["purpose", "VARCHAR(255)", "Yes", "", ""],
  ["status", "ENUM(9 values)", "No", "DEFAULT 'HELD'", "See Table B.3"],
  ["hold_expires_at", "DATETIME", "Yes", "", "Set while HELD"],
  ["decided_by", "INT UNSIGNED", "Yes", "FK → users", "Approving / rejecting Administrator"],
  ["decided_at", "DATETIME", "Yes", "", ""],
  ["rejection_reason", "VARCHAR(255)", "Yes", "", "Required when REJECTED"],
  ["cancelled_by", "INT UNSIGNED", "Yes", "FK → users", "User, Technician or Administrator who caused the cancellation"],
  ["cancelled_at", "DATETIME", "Yes", "", ""],
  ["cancel_reason", "VARCHAR(255)", "Yes", "", "e.g. “Equipment under maintenance”"],
  ["created_at", "DATETIME", "No", "DEFAULT CURRENT_TIMESTAMP", ""],
]);
tdef("usage_sessions", [
  ["session_id", "INT UNSIGNED", "No", "PK, AUTO_INCREMENT", ""],
  ["reservation_id", "INT UNSIGNED", "No", "FK → reservations, UNIQUE", "One session per reservation"],
  ["check_in_at", "DATETIME", "No", "", "Actual start"],
  ["check_out_at", "DATETIME", "Yes", "", "Actual end. Null = still open"],
]);

body.push(H3("B.3.3 Normalisation and integrity"));
body.push(bullet("**1NF:** every column holds a single atomic value and every table has a primary key. There are no repeating groups (for example, each qualification is a separate row, not a list on the user)."));
body.push(bullet("**2NF:** every table has a single-column surrogate primary key, so no partial dependencies can exist."));
body.push(bullet("**3NF:** no non-key attribute depends on another non-key attribute. Role names live in `roles`, not repeated on users. Equipment details are not copied into reservations. Actual usage times live in `usage_sessions`, not in `reservations`. Decision and cancellation columns depend only on the reservation itself (at most one decision and one cancellation per reservation), so placing them on `reservations` keeps 3NF without an extra table."));
body.push(bullet("**Indexes:** `reservations(equipment_id, start_time, end_time)` for the overlap query; `reservations(user_id, start_time)` for dashboards; `reservations(status)` for the lifecycle sweep; `qualifications(user_id, equipment_id)` for gating checks."));
body.push(P("The overlap check used by `ReservationModel::findOverlapping()` (run after the equipment row is locked) is:"));
body.push(...code([
  "SELECT reservation_id FROM reservations",
  " WHERE equipment_id = :eq",
  "   AND start_time < :new_end AND end_time > :new_start",
  "   AND reservation_id <> :exclude_id",
  "   AND ( status IN ('PENDING_APPROVAL','CONFIRMED','IN_USE')",
  "      OR (status = 'HELD' AND hold_expires_at > NOW()) )",
  "   FOR UPDATE;",
]));

// ---------- B.4 UI ----------
body.push(H2("B.4 User Interface Design"));
body.push(P("The wireframes below are low-fidelity and greyscale on purpose, so that attention stays on layout, content and behaviour rather than visual styling. All authenticated screens share one shell: a top bar with the system name, the current role badge, the user name and Logout, and a role-specific navigation menu on the left. This consistency supports NFR-12 and NFR-13."));
body.push(H3("UI design principles"));
body.push(bullet("**Show, don’t hide:** unavailable equipment stays visible with the reason (FR-18), so users understand why they cannot book and whom to contact."));
body.push(bullet("**Consistent status language:** the same status badges (CONFIRMED, PENDING APPROVAL, IN USE, …) appear on every screen and match the state diagram."));
body.push(bullet("**Confirm destructive cascades:** actions that cancel other people’s bookings (Set Maintenance, Revoke, Deactivate) show the number of affected reservations before they are confirmed."));
body.push(bullet("**Dashboard notices instead of e-mail:** e-mail is out of scope, so system cancellations and approval outcomes are shown on the user’s dashboard."));

const wf = [
  ["Login", "wf-01-login", "Single login portal for all roles (FR-01). There is no registration link (FR-02), and the error message is generic (UC-01 4a)."],
  ["Forced password reset", "wf-02-force-reset", "Shown after the first login with a temporary password (FR-03). The password policy is listed on screen."],
  ["Lab User dashboard", "wf-03-lab-dashboard", "Notice of a system cancellation (FR-30), today’s bookings with Check in / Check out (FR-31, FR-32), and recent and upcoming reservations with Cancel (FR-23, FR-24)."],
  ["Availability calendar", "wf-04-calendar", "Day view of equipment against 30-minute slots (FR-17). Unqualified and maintenance equipment is shown disabled with the reason (FR-18). Held slots are distinguished from booked ones, and the selection bar leads to the hold (FR-20)."],
  ["Booking confirmation", "wf-05-booking", "Hold countdown (BR-03), booking summary with the approval notice, purpose field (FR-22), and the three possible outcomes of the commit (FR-21, FR-26, FR-27)."],
  ["Technician – qualifications", "wf-06-tech-qualifications", "Per-user qualification list with Grant / Revoke (FR-13, FR-14). The revoke dialog shows how many reservations will be cancelled."],
  ["Technician – equipment status", "wf-07-tech-equipment-status", "Available / Maintenance toggle with the number of future bookings and a cascade warning (FR-15)."],
  ["Administrator – user management", "wf-08-admin-users", "User list with search and filters (FR-12), status badges, Edit / Reset password / Deactivate (FR-08), and the new-user form with an auto-generated temporary password (FR-07)."],
  ["Administrator – equipment management", "wf-09-admin-equipment", "Equipment list and edit form, including the “requires explicit approval” flag (FR-09, FR-10) and Retire (FR-11)."],
  ["Administrator – approval queue", "wf-10-admin-approvals", "Pending requests with purpose. Approve / Reject with a mandatory reason dialog (FR-28, UC-03)."],
  ["Administrator – usage report", "wf-11-admin-report", "Date range and grouping, summary tiles, and a per-equipment scheduled-vs-actual table with no-shows and not-checked-out counts (FR-35 – FR-39)."],
];
wf.forEach(([title, file, desc], i) => {
  if (i % 2 === 0 && i > 0) body.push(pageBreak());
  body.push(new Paragraph({ children: [new TextRun({ text: `${i + 1}. ${title}`, bold: true })], spacing: { before: 120, after: 60 }, keepNext: true }));
  body.push(...figure("B", `Wireframe – ${title}`, `wireframes/${file}.png`, 3.6));
  body.push(P(desc, { para: { spacing: { after: 160 } } }));
});

// =====================================================================
const doc = new Document({
  creator: "24550442",
  title: "LERS – Chapter 01: Background Analysis and System Design",
  features: { updateFields: true },
  styles: {
    default: { document: { run: { font: FONT, size: 23 } } },
    paragraphStyles: [
      { id: "Heading1", name: "Heading 1", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 34, bold: true, font: FONT }, paragraph: { spacing: { before: 240, after: 240 }, outlineLevel: 0 } },
      { id: "Heading2", name: "Heading 2", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 28, bold: true, font: FONT }, paragraph: { spacing: { before: 300, after: 140 }, outlineLevel: 1, keepNext: true } },
      { id: "Heading3", name: "Heading 3", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 24, bold: true, font: FONT }, paragraph: { spacing: { before: 220, after: 100 }, outlineLevel: 2, keepNext: true } },
    ],
  },
  numbering: { config: [{ reference: "bullets", levels: [
    { level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } },
    { level: 1, format: LevelFormat.BULLET, text: "◦", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 1440, hanging: 360 } } } },
  ] }] },
  sections: [{
    properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 } }, titlePage: true },
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ text: "LERS – Chapter 01: Background Analysis and System Design", size: 18, color: "7F7F7F" })] })] }) },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: "7F7F7F" })] })] }) },
    children: body,
  }],
});

const out = process.env.OUT || path.join(ROOT, EMBED ? "Chapter01_Background_Analysis_and_System_Design_with-figures.docx" : "Chapter01_Background_Analysis_and_System_Design.docx");
Packer.toBuffer(doc).then((buf) => { fs.writeFileSync(out, buf); console.log("wrote", out); });
