// Builds Chapter 03 (Development Environment Setup and Repository Configuration) as .docx.
//   node build-doc.js
// Same styles as Chapter 02; no screenshots, so no hires-pdf step is needed.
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
const TITLE = "Development Environment Setup and Repository Configuration";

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
const bullet = (t) => new Paragraph({ children: runs(t), numbering: { reference: "bullets", level: 0 }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 100, line: 252 } });
const afterTable = () => new Paragraph({ spacing: { before: 0, after: 240 }, children: [] });
const pageBreak = () => new Paragraph({ children: [new PageBreak()] });

let tableNo = 0, figNo = 0;
const tableCaption = (title) => { tableNo++; return new Paragraph({ children: [new TextRun({ text: `Table 3.${tableNo} – ${title}`, bold: true, size: 20 })], spacing: { before: 240, after: 140 }, keepNext: true }); };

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
    new Paragraph({ children: [new TextRun({ text: `Figure 3.${figNo} – ${title}`, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 100, after: 40 }, keepNext: true }),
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
  new Paragraph({ spacing: { before: 300 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Portfolio – Chapter 03", size: 32 })] }),
  new Paragraph({ spacing: { before: 120 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: TITLE, size: 32, bold: true })] }),
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Index Number: 24550442", size: 26 })] }),
  pageBreak(),
);

// ---------- 3.1 ----------
body.push(H1(`Chapter 03 – ${TITLE}`));
body.push(H2("3.1 Overview"));
body.push(P("Chapter 02 ended with eleven static pages and a promise that the PHP back end, the environment and the session design would follow. This week (Week 5 of the work plan) I installed the toolchain, created the Git repository, and brought up an empty but working back end: one front controller, a database connection and the Chapter 01 schema loaded with the seeded root Administrator. The setup took longer than expected. Most of the time went on the gap between what a tool’s name suggests and what it actually does. This chapter records what I installed, what confused me, what I had to look up, and what I decided."));

// ---------- 3.2 ----------
body.push(H2("3.2 Toolchain"));
body.push(P("I chose each tool to meet a non-functional requirement from Chapter 01, mainly NFR-19 (runs on XAMPP/WAMP with PHP 8.x and MySQL 8.x) and NFR-15 (layered MVC, code in Git)."));
body.push(tableCaption("Tools installed and their role in LERS"));
body.push(table(
  ["Tool", "Version", "Role in the project"],
  [
    ["XAMPP", "8.2.12", "Apache 2.4 and PHP 8.2 only. Its bundled database module is not used (Section 3.4)."],
    ["MySQL Server + Workbench", "8.0 (Community)", "The database server for LERS, already installed for an earlier module. Workbench is used to run and inspect `schema.sql`."],
    ["Git for Windows", "2.45", "Version control (NFR-15); private GitHub repository as the off-machine backup."],
    ["VS Code", "Latest", "Editor, with the PHP Intelephense extension for code completion and error checking."],
    ["Postman", "Latest", "Calls the JSON endpoints directly, including under the wrong role, to test NFR-04 and NFR-16."],
  ],
  [24, 16, 60],
));
body.push(afterTable());

// ---------- 3.3 ----------
body.push(H2("3.3 Repository initialisation"));
body.push(P("I created the repository with `git init` and immediately renamed the default branch from `master` to `main` (`git branch -M main`), so that it matched the private GitHub repository I pushed to. I kept a single long-lived `main` branch, because I am the only developer, and I commit every small working step with a message that says what changed and why. The folder layout follows the application-layer class diagram (Figure B.3), so each layer has its own folder (Figure 3.1)."));
body.push(P("The `.gitignore` excludes `config/config.local.php`, `logs/*.log` and `.vscode/`. Splitting configuration into a committed `config.php` and an ignored `config.local.php` is a small refinement of NFR-17: the business constants are still in one file, but the database password never reaches GitHub. My first commit also included a `.gitattributes` file, for a reason explained in Table 3.2."));
body.push(...listing("LERS repository layout", [
  "lers/",
  "├── public/              # Apache DocumentRoot – the only folder a browser can reach",
  "│   ├── index.php        # front controller (B.1)",
  "│   ├── .htaccess        # rewrites every path to index.php",
  "│   └── assets/          # css/ and js/ moved over from the Chapter 02 frontend",
  "├── app/",
  "│   ├── Core/            # Router, Database (PDO singleton), Logger, JsonResponse",
  "│   ├── Controllers/     # thin: HTTP in, view or JSON out",
  "│   ├── Services/        # business rules: ReservationService, LifecycleSweeper …",
  "│   ├── Models/          # one class per table, PDO prepared statements only",
  "│   └── Views/           # PHP templates built from the Chapter 02 pages",
  "├── config/",
  "│   ├── config.php           # lab hours, slot size, hold and grace times (NFR-17)",
  "│   ├── config.local.php     # DB credentials – git-ignored",
  "│   └── config.example.php   # committed template for config.local.php",
  "├── database/  schema.sql · seed.sql",
  "└── logs/      app.log (git-ignored)",
], "Only `public/` is web-visible, so configuration, logs and classes cannot be fetched by URL."));

// ---------- 3.4 ----------
body.push(H2("3.4 What confused me and what I looked up"));
body.push(P("**The “MySQL” button that was not MySQL.** When I clicked **Start** next to MySQL in the XAMPP Control Panel, it failed with “Port 3306 in use by mysqld.exe”. I had not started any database. I looked up `netstat -ano | findstr :3306`, then `tasklist /FI \"PID eq …\"`, and found the `MySQL80` Windows service from my earlier module, which starts automatically. While reading about the error I made the more important discovery: XAMPP’s “MySQL” is actually **MariaDB 10.4**. My Chapter 01 schema depends on MySQL 8 behaviour: an enforced `CHECK (end_time > start_time)`, the generated `active_key` column with a UNIQUE index, and InnoDB `SELECT … FOR UPDATE` for the booking lock. NFR-19 also names MySQL 8.x. So instead of stopping the existing service, I **kept MySQL 8.0 as the LERS database and stopped using XAMPP’s database module**. XAMPP now provides Apache and PHP only. To keep least privilege, the application connects as a dedicated `lers_app` user that only has rights on the `lers` schema, never as `root`."));
body.push(tableCaption("Other set-up problems, what I looked up, and the fix"));
body.push(table(
  ["Problem", "What I looked up", "Resolution"],
  [
    ["phpMyAdmin showed “Access denied for user root”", "Why a fresh XAMPP could not log in to its own database.", "phpMyAdmin was connecting to MySQL 8.0 on 3306, whose `root` has a password. I use Workbench instead and left phpMyAdmin alone."],
    ["`php` was “not recognised” in the VS Code terminal", "How Windows finds executables (the PATH variable); Intelephense’s `php.validate.executablePath` setting.", "Added `C:\\xampp\\php` to my user PATH and restarted VS Code; `php -v` now reports 8.2.12."],
    ["Every URL showed the XAMPP welcome page", "Apache `DocumentRoot`, `<VirtualHost>` and `AllowOverride` in the Apache docs.", "Added a virtual host `lers.localhost` pointing at `lers/public` with `AllowOverride All`, so `.htaccess` can route all requests to `index.php`. `*.localhost` names resolve to 127.0.0.1 without editing the hosts file."],
    ["`mysqli` or `PDO`?", "PHP manual pages for both extensions.", "PDO (`pdo_mysql`, already enabled in XAMPP), because prepared statements are mandatory (NFR-02) and PDO throws exceptions that NFR-18 can log."],
    ["Git warned “LF will be replaced by CRLF”", "The `core.autocrlf` setting and `.gitattributes`.", "Committed `* text=auto eol=lf`, so line endings stay consistent whichever editor touches a file."],
  ],
  [27, 33, 40],
));
body.push(afterTable());
body.push(P("**The clock that was 4.5 hours behind.** My last check was a 15-line `db-check.php` page that prints PHP’s current time next to MySQL’s `SELECT NOW()`. They did not match: XAMPP’s `php.ini` ships with `date.timezone=Europe/Berlin`, while MySQL uses the Windows clock (Asia/Colombo). Nothing else showed this error. The page loaded, the database answered, and no message appeared. Yet BR-03, BR-07 and the overlap query compare PHP-written times with `NOW()`, so the gap would have made every hold expire instantly or last for hours. I fixed it in three places: `date.timezone=Asia/Colombo` in `php.ini`, `date_default_timezone_set(APP_TIMEZONE)` in `config.php`, and `SET time_zone = '+05:30'` on every new PDO connection. `db-check.php` now shows the same time for PHP and MySQL, and it stays in the repository as a smoke test."));

// ---------- 3.5 ----------
body.push(H2("3.5 Session design"));
body.push(P("Chapter 02 deferred this part. It is configured now so that the Chapter 04 login code is written against it:"));
body.push(tableCaption("Session and request-security settings"));
body.push(table(
  ["Concern", "Setting / technique", "Requirement"],
  [
    ["Session fixation", "`session.use_strict_mode=1`; `session_regenerate_id(true)` after a successful login.", "NFR-05, UC-01 step 7"],
    ["Cookie theft", "`session.cookie_httponly=1`, `SameSite=Lax`. `Secure` is enabled only once the site runs on HTTPS, because it would break plain-HTTP local testing.", "NFR-03"],
    ["Idle timeout", "`$_SESSION['last_seen']` is checked on every request, and the user is logged out after 30 minutes. I looked up why `gc_maxlifetime` alone is unreliable: it deletes old sessions only now and then, on a random chance.", "FR-06"],
    ["CSRF", "Per-session token from `bin2hex(random_bytes(32))`, sent in every POST form and AJAX request and compared with `hash_equals()`.", "NFR-03"],
    ["Brute force", "5 failed logins lock that e-mail for 15 minutes. This needs storage that the Chapter 01 schema did not include, so `users` gains `failed_logins` and `locked_until`.", "NFR-05"],
  ],
  [17, 63, 20],
));
body.push(afterTable());

// ---------- 3.6 ----------
body.push(H2("3.6 Reflection"));
body.push(P("None of this week’s problems was hard once I named it. The difficulty was that two of them gave **no error at all**: phpMyAdmin connected to a different database server than I assumed, and the clocks disagreed without complaint. My main lesson is to verify an environment by checking its outputs, not by watching for errors. That is why `db-check.php` stays in the repository. Keeping MySQL 8.0 rather than switching to MariaDB also protects the decisions I defended in Chapter 01. Next week, as planned, Chapter 04 builds authentication and the root-Administrator bootstrap on this foundation."));

// =====================================================================
const doc = new Document({
  creator: "24550442",
  title: `LERS – Chapter 03: ${TITLE}`,
  styles: {
    default: { document: { run: { font: FONT, size: 22 } } },
    paragraphStyles: [
      { id: "Heading1", name: "Heading 1", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 30, bold: true, font: FONT }, paragraph: { spacing: { before: 0, after: 160 }, outlineLevel: 0 } },
      { id: "Heading2", name: "Heading 2", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 25, bold: true, font: FONT }, paragraph: { spacing: { before: 180, after: 80 }, outlineLevel: 1, keepNext: true } },
    ],
  },
  numbering: { config: [{ reference: "bullets", levels: [
    { level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 270 } } } },
  ] }] },
  sections: [{
    properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 } }, titlePage: true },
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ text: `LERS – Chapter 03: ${TITLE}`, size: 18, color: "7F7F7F" })] })] }) },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: "7F7F7F" })] })] }) },
    children: body,
  }],
});

const out = process.env.OUT || path.join(ROOT, "Chapter03_Development_Environment_Setup_and_Repository_Configuration_24550442.docx");
Packer.toBuffer(doc).then((buf) => { fs.writeFileSync(out, buf); console.log("wrote", out); });
