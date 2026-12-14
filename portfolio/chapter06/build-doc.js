// Builds Chapter 06 (Learning Something New Mid-Way – Automated Testing and Systematic Debugging) as .docx.
//   node build-doc.js
// Same styles as Chapter 05. The test-case tables are read from lers/tests/results/test-cases.json,
// which the PHPUnit run writes itself, so the tables always match the last real run.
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
const TITLE = "Learning Something New Mid-Way – Automated Testing and Systematic Debugging";
const RESULTS = JSON.parse(fs.readFileSync(path.join(ROOT, "../../lers/tests/results/test-cases.json"), "utf8"));
const CASES = RESULTS.cases;
const ids = (prefix) => Object.keys(CASES).filter((k) => k.startsWith(prefix));
const unitIds = ids("UT-"), intIds = ids("IT-");
const passed = (list) => list.filter((k) => CASES[k].pass).length;

// ---------- inline markup: **bold**, _italic_, `code` ----------
function runs(text, base = {}) {
  const out = [];
  const re = /(\*\*[^*]+\*\*|(?<![A-Za-z0-9])_[^_]+?_(?![A-Za-z0-9])|`[^`]+`)/g;
  let last = 0, m;
  const plain = (t) => {
    t.split(/(\[Insert[^\]]*\])/).forEach((s) => {
      if (!s) return;
      const ph = s.startsWith("[Insert");
      out.push(new TextRun({ text: s, ...base, ...(ph ? { highlight: "yellow", bold: true } : {}) }));
    });
  };
  while ((m = re.exec(text))) {
    if (m.index > last) plain(text.slice(last, m.index));
    const t = m[0];
    if (t.startsWith("**")) out.push(new TextRun({ text: t.slice(2, -2), bold: true, ...base }));
    else if (t.startsWith("`")) out.push(new TextRun({ text: t.slice(1, -1), font: "Consolas", ...base, size: Math.min(base.size ?? 18, 18) }));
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
const step = (t, ref = "steps") => new Paragraph({ children: runs(t), numbering: { reference: ref, level: 0 }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 100, line: 252 } });
const afterTable = () => new Paragraph({ spacing: { before: 0, after: 240 }, children: [] });
const pageBreak = () => new Paragraph({ children: [new PageBreak()] });

let tableNo = 0, figNo = 0;
const tableCaption = (title) => { tableNo++; return new Paragraph({ children: [new TextRun({ text: `Table 6.${tableNo} – ${title}`, bold: true, size: 20 })], spacing: { before: 240, after: 140 }, keepNext: true }); };

const border = { style: BorderStyle.SINGLE, size: 4, color: "808080" };
const borders = { top: border, bottom: border, left: border, right: border };

function cell(content, width, opts = {}) {
  const paras = (Array.isArray(content) ? content : [content]).map((c) =>
    new Paragraph({ children: runs(String(c), { size: opts.size ?? 18, bold: opts.bold }), spacing: { after: 20, line: 240 } }));
  return new TableCell({
    children: paras, width: { size: width, type: WidthType.DXA }, borders,
    shading: opts.fill ? { type: ShadingType.CLEAR, fill: opts.fill, color: "auto" } : undefined,
    margins: { top: 40, bottom: 40, left: 70, right: 70 }, verticalAlign: VerticalAlign.TOP,
  });
}

function table(headers, rows, rel, size = 18) {
  const total = rel.reduce((a, b) => a + b, 0);
  const widths = rel.map((r) => Math.floor((r / total) * CONTENT_W));
  widths[widths.length - 1] += CONTENT_W - widths.reduce((a, b) => a + b, 0);
  const trs = [new TableRow({ tableHeader: true, children: headers.map((h, i) => cell(h, widths[i], { bold: true, fill: GREY, size })) })];
  rows.forEach((r) => trs.push(new TableRow({ cantSplit: true, children: r.map((c, i) => cell(c, widths[i], { fill: i === 0 ? LIGHT : undefined, bold: i === 0, size })) })));
  return new Table({ width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: widths, rows: trs, layout: TableLayoutType.FIXED });
}

const caption = (title, desc) => [
  new Paragraph({ children: [new TextRun({ text: `Figure 6.${figNo} – ${title}`, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 100, after: 40 }, keepNext: true }),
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

// A screenshot still to be taken: highlighted placeholder box with its caption, ready to paste into in Word.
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

// Test-case table straight from the run's JSON. "a; b" results become separate lines.
const lines = (s) => s.split("; ");
const caseRows = (list) => list.map((id) => {
  const c = CASES[id];
  return [id, c.title, c.input, lines(c.expected), lines(c.actual), c.pass ? "Pass" : "Fail"];
});

// =====================================================================
// CONTENT
// =====================================================================
const body = [];
const runDate = "Mon 14 Dec 2026";

// ---------- Cover ----------
body.push(
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Independent Study (MIT4301)", size: 28 })] }),
  new Paragraph({ spacing: { before: 600 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Laboratory Equipment Reservation System (LERS)", bold: true, size: 44 })] }),
  new Paragraph({ spacing: { before: 300 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Portfolio – Chapter 06", size: 32 })] }),
  new Paragraph({ spacing: { before: 120 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Learning Something New Mid-Way", size: 32, bold: true })] }),
  new Paragraph({ spacing: { before: 60 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Automated Testing and Systematic Debugging", size: 28 })] }),
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Index Number: 24550442", size: 26 })] }),
  pageBreak(),
);

// ---------- 6.1 ----------
body.push(H1("Chapter 06 – Learning Something New Mid-Way"));
body.push(H2("6.1 Introduction"));
body.push(P(`Half-way through the project I learnt two skills I had not used before: **automated testing with PHPUnit**, and a **step-by-step method for debugging**. LERS now has ${unitIds.length + intIds.length} automated test cases, ${unitIds.length} unit tests and ${intIds.length} integration tests, and all ${passed(unitIds) + passed(intIds)} pass in one command.`));
body.push(P("Until now I checked a change by clicking through the forms in the browser. Chapter 04 had a smoke test for the schema (`check-db.php`) and Chapter 05 a one-off test of the booking lock with two connections, but nothing checked the whole application. Clicking works for one change at a time. It cannot tell me whether a new change has broken an older feature, and it leaves no record that an examiner can check. Chapter 05 made this clear: the booking rules now depend on the role, the equipment, its status, the user’s qualifications and every other booking, and I could no longer test all the combinations by hand after each edit."));
body.push(P("The work plan in my proposal gave this week to qualification gating. The gating rule itself (BR-02: a user may only book equipment they are qualified for) has been enforced on the server since Chapter 05. This chapter adds the tests that prove it (IT-17), and the CR-02 access-request workflow moves to a later chapter. This chapter covers how I set up the tests, the test cases with their expected and actual results, and the bugs I found and fixed with the debugging method. It ends with how the work was committed and what I would do differently."));

// ---------- 6.2 ----------
body.push(H2("6.2 Choosing and setting up PHPUnit"));
body.push(P(`I chose **PHPUnit** because it is the standard testing framework for PHP and is the one used by the PHP documentation and most tutorials. XAMPP still ships a very old PHPUnit in its PEAR folder, which does not run on PHP 8.5, the version in my XAMPP installation. I therefore used PHPUnit ${RESULTS.phpunit}, the current release. LERS does not use Composer, so I used PHPUnit’s single-file download, a _phar_ archive, instead of installing it as a package.`));
body.push(step("Downloaded PHPUnit into a `tools/` folder and added `tools/` to `lers/.gitignore`, so the 6.4 MB file stays out of the repository. `tests/README.md` gives the download command, so anyone can repeat it: `curl -fsSL -o tools/phpunit.phar https://phar.phpunit.de/phpunit-12.phar`"));
body.push(step("Wrote `phpunit.xml`, which splits the tests into two suites: **Unit** (`tests/Unit/`) and **Integration** (`tests/Integration/`). It also makes a run fail on warnings, on risky tests (such as a test that asserts nothing) and on an empty suite, so a mistake cannot pass silently."));
body.push(step("Wrote a base class, `LersTestCase`, that every test extends. Its `check($id, $title, $input, $expected, $actual)` method compares the expected and the actual result **strictly**, value and type (`assertSame`), and records the case."));
body.push(step("Wrote `TestReport`, which turns the recorded cases into a table in `tests/results/test-cases.md` (and a JSON copy) at the end of every run. Each row gives the case’s ID, input, expected result, actual result and Pass or Fail."));
body.push(P("Because the table is written by the test run itself, the results in Sections 6.4 and 6.5 are copied from a real run, not typed by hand. The tables in this chapter are generated from the same JSON file."));

// ---------- 6.3 ----------
body.push(H2("6.3 Making the code testable"));
body.push(P("A unit test needs code it can call on its own, without a browser, a session or a database. In Chapter 05 every form rule sat inside a private `validate()` method of a controller, which read `$_POST` directly and, for the booking form, the server clock. None of it could be called from a test. My first job was therefore a refactoring: I moved every rule into one new class, `app/Validation.php`, made of **pure functions**. Each one takes plain values and returns the cleaned values and the error messages, keyed by form field. An empty array means the input is valid."));
body.push(tableCaption("Rules moved into App\\Validation"));
body.push(table(
  ["Pure function", "Used by", "What stays in the controller"],
  [
    ["`signup($input)`", "`AuthController::signup()` (FR-02, CR-01)", "Whether the email is already taken (database)"],
    ["`newPassword($current, $new, $confirm)`", "`PasswordController::update()` (FR-03, FR-06)", "Whether the current password is correct (database)"],
    ["`equipment($input, $categories)`", "`EquipmentController::validate()` (FR-09, FR-10)", "Whether the asset tag is already used (database)"],
    ["`booking($input, $withEquipment, $now)`", "`ReservationController::validate()` (BR-01, BR-02)", "Nothing: the business rules stay in `ReservationService`"],
    ["`rejectionReason($reason)`", "`ApprovalController::reject()` (UC-03)", "Nothing"],
    ["`slotTimes()`", "Booking form and `booking()` (BR-01)", "Nothing"],
  ],
  [34, 36, 30],
));
body.push(afterTable());
body.push(P("The controllers now call these functions, so the application and the tests run exactly the same code. One rule depended on the clock: a booking must start in the future. If the function read the time itself, a test written today could fail tomorrow. So `booking()` takes “now” as a parameter. The controller passes `time()`, and the tests fix it at **Mon 14 Dec 2026, 12:00**:"));
body.push(...listing("Calling a rule directly, as a unit test does", [
  "[$form, $errors] = Validation::booking(",
  "    ['equipment_id' => '1', 'date' => '2026-12-14', 'start' => '12:00', 'end' => '13:00'],",
  "    true, strtotime('2026-12-14 12:00:00'));      // \"now\" is fixed",
  "",
  "// $errors === ['date' => 'The booking must start in the future.']",
], "A start time exactly equal to “now” is refused (UT-41); 30 minutes later is accepted (UT-42)."));
body.push(P("I chose the test cases with two standard techniques:"));
body.push(bullet("**Equivalence partitions:** one case for each kind of input, such as valid, empty, wrong format and a value that does not exist (the role ADMIN on the sign-up form, the date 30 February, the category “Chemistry”)."));
body.push(bullet("**Boundary values:** a case exactly at each limit and one just past it, where off-by-one mistakes usually hide. Examples are full names of 100 and 101 characters, passwords of 8 and 7 characters, a start time exactly at “now”, and a booking from 08:00 to 18:00, the whole lab day."));
body.push(P("Choosing the boundary values found a problem before any test ran. For the purpose of a booking (UT-43, UT-44) the rule accepts exactly 255 characters, but the message for 256 said _“Keep the purpose under 255 characters.”_, which tells the user that 255 is not allowed. The equipment description had the same mistake with 1000. The rule was right and the message was wrong, so I changed the messages to _“Keep the purpose to 255 characters or fewer.”_ and _“Keep the description to 1000 characters or fewer.”_ This corrects the message I listed in Table 5.2 of Chapter 05."));

// ---------- 6.4 ----------
body.push(H2("6.4 Unit test cases"));
body.push(P(`All ${unitIds.length} unit test cases passed in the full run on ${runDate} (PHP ${RESULTS.php}, PHPUnit ${RESULTS.phpunit}). They cover sign-up (UT-01 to UT-12), password changes (UT-13 to UT-16), equipment (UT-17 to UT-28), bookings (UT-29 to UT-47) and rejection reasons (UT-48 to UT-53). “No errors” means the function returned an empty error list; otherwise the result shows the form field and the message the user sees.`));
body.push(tableCaption("Unit test cases, from tests/results/test-cases.md"));
body.push(table(["ID", "Test case", "Input", "Expected result", "Actual result", "Result"], caseRows(unitIds), [9, 18, 21, 22, 22, 8], 16));
body.push(afterTable());
body.push(P("UT-45 checks that the limit counts **characters, not bytes**: 255 accented letters take 510 bytes in UTF-8 but are still 255 characters, so they are accepted, matching the `VARCHAR(255)` column in the utf8mb4 database. UT-10 is the opposite case on purpose: bcrypt only uses the first 72 **bytes** of a password, so the password limit is counted in bytes."));

// ---------- 6.5 ----------
body.push(H2("6.5 Integration test cases"));
body.push(P("Unit tests cannot check the rules that need the database, such as a taken email, an overlapping booking or a missing qualification, and they do not show that the pieces work together: routing, the CSRF check, sessions, roles, the controllers, the service, SQL and the pages. The integration tests use the whole running application. Each one sends real HTTP requests and checks two things: the message the user would see on the page, and what was saved in the database. Three helpers make this safe and repeatable:"));
body.push(bullet("**TestApp** uses a separate database, `lers_test`. Before **every** test it drops all tables and loads `database/schema.sql` and `database/seed.sql` again, so each test starts from the same data and no test depends on another. The real `lers` database is never touched. `tests/setup-test-db.sql` creates the empty test database once and gives the app’s limited user, `lers_app`, rights on it only (Section 6.7, Bug 2)."));
body.push(bullet("**PHP’s built-in web server** serves the `public/` folder on `127.0.0.1:8765`, started once per run and stopped at the end. It is started with the setting `LERS_DB_NAME=lers_test`. This needed one line in `Database.php`, which now uses that setting when it exists and the normal `DB_NAME` otherwise. No other application code changes for testing."));
body.push(bullet("**HttpClient** acts like one browser tab. It keeps its own session cookie, sends the CSRF token from the last page with every form, and does not follow redirects, so a test can check where the application sends the user."));
body.push(P(`All ${intIds.length} integration test cases passed in the same run. The seed data gives every test the same starting point: SP-01 (free to book), CF-01 and FM-01 (Student bookings need approval), OS-01 (under maintenance), four demo accounts and two more Students, and four reservations a few days ahead for the approval queue.`));
body.push(tableCaption("Integration test cases, from tests/results/test-cases.md"));
body.push(table(["ID", "Test case", "Input", "Expected result", "Actual result", "Result"], caseRows(intIds), [8, 17, 23, 22, 22, 8], 16));
body.push(afterTable());
body.push(P("Several cases test what an attacker would try rather than what a normal user does: a role added to the sign-up form in the browser (IT-10), a forged CSRF token (IT-20), cancelling another user’s booking by changing the number in the address (IT-22) and a Student calling the Administrator’s approve action directly (IT-27). The browser never offers these actions, so clicking through the pages could never test them."));

// ---------- 6.6 ----------
body.push(H2("6.6 Running the tests"));
body.push(P(`The whole suite runs with one command and ends with \`OK (83 tests, 83 assertions)\` in about 34 seconds. Most of the time is spent rebuilding \`lers_test\` and hashing passwords at each sign-in. These are the steps, from the \`lers\` folder:`));
body.push(step("Make sure MySQL is running. The unit tests do not need it; the integration tests do.", "steps2"));
body.push(step("Run every test, listed by name: `php tools/phpunit.phar --testdox`. Each case shows a tick or a cross under its test class, and the run ends with a summary line (Figure 6.2).", "steps2"));
body.push(step("Run one suite with `--testsuite Unit` or `--testsuite Integration`, or one class with `--filter BookingTest`.", "steps2"));
body.push(step("Open `tests/results/test-cases.md` to see the table of results that the run wrote. A run of only some tests lists only those cases, so I always finish with a full run.", "steps2"));
body.push(...listing("Full test run (extract)", [
  "> php tools/phpunit.phar --testdox",
  `PHPUnit ${RESULTS.phpunit} by Sebastian Bergmann and contributors.`,
  "",
  `Runtime:       PHP ${RESULTS.php}`,
  "Configuration: C:\\Users\\Osanda\\ucsc\\lers\\phpunit.xml",
  "",
  "................................................................. 65 / 83 ( 78%)",
  "..................                                                83 / 83 (100%)",
  "",
  "Time: 00:33.721, Memory: 30.00 MB",
  "",
  "Booking (Tests\\Integration\\Booking)",
  " ✔ IT-13 Researcher books a free slot",
  " ✔ IT-14 Student books equipment that needs approval",
  " ✔ IT-15 Booking a time that overlaps a confirmed booking",
  " ✔ IT-16 Booking that starts exactly when another ends",
  " ✔ IT-17 Student books equipment they are not qualified for",
  " ✔ IT-18 Booking equipment that is under maintenance",
  " ✔ IT-19 Researcher books over a Student's pending request",
  " ✔ IT-20 Booking form sent with a forged CSRF token",
  " ✔ IT-21 Student cancels their own booking",
  " ✔ IT-22 Student tries to cancel someone else's booking",
  "",
  "Booking Validation (Tests\\Unit\\BookingValidation)",
  " ✔ Booking rules with data set \"UT-29 Valid booking for tomorrow\"",
  " ✔ Booking rules with data set \"UT-30 No equipment chosen\"",
  "   …",
  "",
  "OK (83 tests, 83 assertions)",
], `The run of ${runDate}. Every case is listed by its ID and name; the other test classes are left out here.`));

// ---------- 6.7 ----------
body.push(H2("6.7 Systematic debugging"));
body.push(P("I fixed the problems below by following the same six steps each time, instead of changing things until the problem went away. Guessing at a cause and editing straight away can hide a symptom without removing its cause."));
body.push(step("**Reproduce:** make the problem happen on demand, with a command or a test.", "steps3"));
body.push(step("**Read the evidence:** read the whole error or output before changing anything.", "steps3"));
body.push(step("**Isolate:** compare what works with what fails, to narrow down where the fault is.", "steps3"));
body.push(step("**Find the cause:** form one explanation and check it against the evidence.", "steps3"));
body.push(step("**Fix the cause:** change only what the cause needs.", "steps3"));
body.push(step("**Verify:** repeat the check that showed the problem, then run the full test suite.", "steps3"));

body.push(H3("Bug 1: PHPUnit refused to start"));
body.push(P("The very first run stopped before any test ran. PHPUnit printed one line and exited with code 2:"));
body.push(...listing("The first run", [
  "> php tools/phpunit.phar --testsuite Unit --testdox",
  `PHPUnit ${RESULTS.phpunit} by Sebastian Bergmann and contributors.`,
  "",
  "Double hyphen within comment: <!-- LERS automated tests (Chapter 06). Run from the l",
], "No test ran: the problem was in the configuration, not in a test."));
body.push(bullet("**Read the evidence:** the message points at a comment, the one at the top of `phpunit.xml`, where I had written the command to run the tests, including `--testdox`."));
body.push(bullet("**Cause:** the XML standard does not allow two hyphens in a row inside a comment, because `--` is how a comment ends. PHPUnit reads `phpunit.xml` with a strict XML parser, so the whole file was rejected."));
body.push(bullet("**Fix:** I removed the command from the comment and pointed to `tests/README.md`, where the commands are listed. The comment now also explains why, so I do not make the same mistake later."));
body.push(bullet("**Verify:** the same command ran all 53 unit tests: `OK (53 tests, 53 assertions)`."));

body.push(H3("Bug 2: the integration tests could not open the test database"));
body.push(P("The first run of the integration suite failed all 30 cases with the same error, before any request was sent:"));
body.push(...listing("Every integration test failed in setUp()", [
  "1) Tests\\Integration\\AuthTest::testSignIn",
  "RuntimeException: Can't open the test database `lers_test` as lers_app",
  "(SQLSTATE[HY000] [1044] Access denied for user 'lers_app'@'localhost'",
  "to database 'lers_test'). Run tests/setup-test-db.sql once as root, see tests/README.md.",
], "Error 1044 means the user exists and the password is right, but it has no rights on that database."));
body.push(bullet("**Reproduce:** this was expected the first time, because the test database did not exist yet. The application has its own database user, `lers_app`, with only SELECT, INSERT, UPDATE and DELETE on `lers` (least privilege), so it cannot create a database. A root user has to run `tests/setup-test-db.sql` once. The problem was that after I ran the script, the tests still failed with the same error, three times."));
body.push(bullet("**Isolate:** instead of running the script yet again, I checked what the server itself reported. `SHOW GRANTS` as `lers_app` listed only the rights on `lers`, and `SHOW DATABASES` had no `lers_test`. Only one MySQL server was running, on port 3306, the one the application uses. So the script had never reached this server: the tests were right to fail, and the problem was in how I ran the script."));
body.push(bullet("**Cause:** the first attempt ran the `mysql` command-line client in the editor’s terminal panel, where it stopped at `Enter password:` and never received the password, so it ended without doing anything. The attempts after it also left no change on the server. Each time I only assumed the script had run, because nothing on screen said otherwise."));
body.push(bullet("**Fix:** I ran the statements in Workbench together with queries that **print their result**: `SELECT @@hostname, @@port;` before them and `SHOW GRANTS FOR 'lers_app'@'localhost';` after them. Then I could see which server they ran on and whether the grant was there."));
body.push(bullet("**Verify:** `SHOW GRANTS` as `lers_app` now lists `GRANT ALL PRIVILEGES ON lers_test.* TO lers_app@localhost`, still with only the four rights on `lers`, and the integration suite passed: `OK (30 tests, 30 assertions)`."));
body.push(P("The lesson was not about SQL. An action that prints nothing is not evidence that it worked. I now end every setup step with a check that shows its result."));

body.push(H3("Bug 3: a failing test hid the real reason"));
body.push(P("All 30 integration tests passed on their first real run. That made me suspicious: a test that cannot fail proves nothing. To check that the tests really catch faults, I broke one rule on purpose. In the overlap check in `ReservationService::lockAndCheck()` I changed `start_time < ? AND end_time > ?` to `<=` and `>=`, which wrongly treats two bookings that only touch (10:00–11:00 and 11:00–12:00) as overlapping. IT-16 should then fail, and it did, but the result showed my test was not giving me the evidence:"));
body.push(...listing("IT-16 with the overlap rule broken on purpose", [
  "1) Tests\\Integration\\BookingTest::testTouchingSlots",
  "IT-16 Booking that starts exactly when another ends",
  "Failed asserting that two arrays are identical.",
  "--- Expected",
  "+++ Actual",
  "-    0 => 'Booking confirmed.',",
  "-    1 => '1 booking saved for the student',",
  "+    0 => '(no message)',",
  "+    1 => '0 booking saved for the student',",
], "The test failed, which was right, but “(no message)” is not what the user saw."));
body.push(bullet("**Isolate:** in the browser the same booking shows a red _Slot not available_ message on the form. The database line in the test was right (0 bookings saved); only the message line was wrong."));
body.push(bullet("**Cause:** after a successful booking the application redirects to _My Reservations_, so my test called `follow()` to open that page and read the message. A refused booking is **not** redirected: the form comes back with the error. My `follow()` then loaded the home page `/` instead, which has no message. The bug was in my test client, not in the application."));
body.push(bullet("**Fix:** `follow()` now stays on the current page when the response is not a redirect, so the test reads the message the user actually sees."));
body.push(bullet("**Verify:** with the rule still broken, IT-16 now reports the real reason: `'Slot not available. This time overlaps another booking for this equipment. Please choose a different time.'`. I then restored the overlap rule (`git diff` showed no change left in `ReservationService.php`) and the full suite passed, 83 of 83."));

// ---------- 6.8 ----------
body.push(H2("6.8 Git workflow for the tests"));
body.push(P("I recorded this work the same way as in Chapter 05 (Section 5.5.2): one commit on `master`, made only once the full suite passed. I work alone and the tests now show that the code works, so a separate branch would have added steps without adding a check. These were the steps, from the repository folder:"));
body.push(step("Ran the full suite one last time: `OK (83 tests, 83 assertions)`. Only then is the work ready to commit.", "steps4"));
body.push(step("Checked the working tree with `git status`. It also listed `lers/.phpunit.cache/`, a folder PHPUnit creates to remember earlier runs. It belongs to my machine, not the project, so I added `.phpunit.cache/` to `lers/.gitignore` next to the `tools/` rule that keeps `phpunit.phar` out.", "steps4"));
body.push(step("Staged the files by name, never with `git add .`, so the unrelated assignment folder in the same directory stayed out: `git add lers/.gitignore lers/app lers/phpunit.xml lers/tests portfolio/chapter06`. A second `git status` confirmed that only these were staged and that `config.local.php` was not among them.", "steps4"));
body.push(step("Committed with a summary under 72 characters, so GitHub shows it in full, and a body that lists what changed and why, so the history explains itself without this chapter.", "steps4"));
body.push(step("Checked what the commit contains with `git show --stat`, The last step is `git push`, which sends the commit to GitHub as in Chapter 05.", "steps4"));
body.push(...listing("The commit for this chapter", [
  "> git log --format=\"%h %ad %s\" --date=short -4",
  "ac8c698 2026-12-14 Add PHPUnit tests and portfolio Chapter 06",
  "25afb8a 2026-12-14 Fill in GitHub details and screenshots in Chapter 05",
  "69bd99f 2026-12-14 Add portfolio Chapter 05 (first feature implementation and Git workflow)",
  "a2d6fd0 2026-12-07 Remove the commits table from Chapter 04",
  "",
  "> git show --stat --format= ac8c698",
  " ...",
  " 31 files changed, 2379 insertions(+), 111 deletions(-)",
  "",
  "Commit message body:",
  "- Move the form rules into app/Validation.php (pure functions) and call",
  "  them from the controllers, so they can be unit-tested.",
  "- Add 53 unit tests and 30 integration tests; the integration tests run",
  "  the app on PHP's built-in server against a separate lers_test database",
  "  (Database.php reads LERS_DB_NAME; setup in tests/setup-test-db.sql).",
  "- Fix the purpose/description length messages (\"... or fewer\").",
  "- Add Chapter 06 (Learning Something New Mid-Way: testing and debugging).",
], "One commit holds the refactoring, the tests, the message fix and this chapter. The 111 deleted lines are the validation code that moved out of the controllers."));
body.push(P("The tests also change what a commit means. Before, a commit on `master` meant “this worked when I clicked through it”. Now the rule is that the suite must pass before every commit, and `tests/results/test-cases.md` is committed with the code, so the history records which tests passed at each step. If I later work with others, or add GitHub Actions (Section 6.9), the next step is a branch and a pull request for each change, so the tests run before anything reaches `master`."));

// ---------- 6.9 ----------
body.push(H2("6.9 Reflection"));
body.push(P("The biggest change is that I can now **show** that a change works, instead of believing it does. One command checks 83 cases in about half a minute. When I corrected the length messages, the full suite confirmed that nothing else had changed, and when I broke the overlap rule on purpose, a test caught it at once."));
body.push(P("Testing also changed how I write code. A rule is only easy to test when it takes plain values and returns a result, so testability moved the validation out of the controllers into pure functions and turned “now” into a parameter. The controllers became shorter and only do their real job: read the request, call the rules, choose the page. Writing the boundary cases also made me read my own messages as a user would, which is how I found the “under 255” mistake that had been in the application since Chapter 05."));
body.push(P("The debugging method saved time because it stopped me acting before I understood the fault. In Bug 2 I ran the same setup three times before I stopped and asked the server what it actually had. In Bug 3 the first failure looked like a success for my test, until I compared it with what the browser shows. In every case the evidence was already in front of me: the parser message, `SHOW GRANTS`, and PHPUnit’s expected and actual values."));
body.push(P("Next time I would do three things differently:"));
body.push(bullet("**Write the tests with each feature**, not after several features were finished, so each rule is checked from the day it is written. Chapters 07 to 09 (dashboards, check-in, approvals and reports) will each add their own test cases."));
body.push(bullet("**Break the code on purpose more often.** A passing test is only worth something if it would fail when the code is wrong. I checked this for the overlap rule only; doing it for each important rule would make the suite more trustworthy."));
body.push(bullet("**Run the tests on GitHub for every pull request** with GitHub Actions, using a MySQL service container for the integration suite, so a change cannot be merged while a test fails."));

// =====================================================================
const numbered = (reference) => ({ reference, levels: [
  { level: 0, format: LevelFormat.DECIMAL, text: "%1.", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 300 } } } },
] });
const doc = new Document({
  creator: "24550442",
  title: `LERS – Chapter 06: ${TITLE}`,
  styles: {
    default: { document: { run: { font: FONT, size: 22 } } },
    paragraphStyles: [
      { id: "Heading1", name: "Heading 1", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 30, bold: true, font: FONT }, paragraph: { spacing: { before: 0, after: 160 }, outlineLevel: 0 } },
      { id: "Heading2", name: "Heading 2", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 25, bold: true, font: FONT }, paragraph: { spacing: { before: 180, after: 80 }, outlineLevel: 1, keepNext: true } },
      { id: "Heading3", name: "Heading 3", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 23, bold: true, italics: true, font: FONT }, paragraph: { spacing: { before: 140, after: 60 }, outlineLevel: 2, keepNext: true } },
    ],
  },
  numbering: { config: [
    { reference: "bullets", levels: [
      { level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 270 } } } },
    ] },
    numbered("steps"), numbered("steps2"), numbered("steps3"), numbered("steps4"),
  ] },
  sections: [{
    properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 } }, titlePage: true },
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ text: "LERS – Chapter 06: Learning Something New Mid-Way", size: 18, color: "7F7F7F" })] })] }) },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: "7F7F7F" })] })] }) },
    children: body,
  }],
});

const out = process.env.OUT || path.join(ROOT, "Chapter06_Learning_Something_New_Mid-Way_Testing_and_Debugging_24550442.docx");
Packer.toBuffer(doc).then((buf) => { fs.writeFileSync(out, buf); console.log("wrote", out); });
