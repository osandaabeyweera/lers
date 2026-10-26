// Builds Chapter 02 (User Interface Implementation and Frontend Validation) as .docx.
//   node build-doc.js
// Screenshots in screenshots/ are taken from lers/frontend with headless Edge.
const fs = require("fs");
const path = require("path");
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell,
  WidthType, ShadingType, BorderStyle, PageBreak, Footer, Header, PageNumber,
  LevelFormat, ImageRun, VerticalAlign, TableLayoutType,
} = require("docx");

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
    else if (t.startsWith("`")) out.push(new TextRun({ text: t.slice(1, -1), font: "Consolas", size: 18, ...base }));
    else out.push(new TextRun({ text: t.slice(1, -1), italics: true, ...base }));
    last = m.index + t.length;
  }
  if (last < text.length) out.push(new TextRun({ text: text.slice(last), ...base }));
  return out;
}

const P = (text, opts = {}) => new Paragraph({ children: runs(text, opts.run), spacing: { after: 80, line: 250 }, alignment: opts.align ?? AlignmentType.JUSTIFIED, ...opts.para });
const H1 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun(t)] });
const H2 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(t)] });
const bullet = (t) => new Paragraph({ children: runs(t), numbering: { reference: "bullets", level: 0 }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 30, line: 245 } });
const pageBreak = () => new Paragraph({ children: [new PageBreak()] });

let tableNo = 0, figNo = 0;
const caption = (text) => new Paragraph({ children: [new TextRun({ text, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 60, after: 200 } });
const tableCaption = (title) => { tableNo++; return new Paragraph({ children: [new TextRun({ text: `Table 2.${tableNo} – ${title}`, bold: true, size: 20 })], spacing: { before: 120, after: 60 }, keepNext: true }); };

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

function pngSize(file) {
  const b = fs.readFileSync(file);
  return { w: b.readUInt32BE(16), h: b.readUInt32BE(20) };
}
function figure(title, rel, desc, maxHeightIn = 3.9) {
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
    new Paragraph({ children: [new TextRun({ text: `Figure 2.${figNo} – ${title}`, italics: true, size: 20 })], alignment: AlignmentType.CENTER, spacing: { before: 60, after: 40 }, keepNext: true }),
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
  new Paragraph({ spacing: { before: 300 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Portfolio – Chapter 02", size: 32 })] }),
  new Paragraph({ spacing: { before: 120 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "User Interface Implementation and Frontend Validation", size: 32, bold: true })] }),
  new Paragraph({ spacing: { before: 2400 }, alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Index Number: 24550442", size: 26 })] }),
  pageBreak(),
);

// ---------- 2.1 ----------
body.push(H1("Chapter 02 – User Interface Implementation and Frontend Validation"));
body.push(H2("2.1 Overview"));
body.push(P("In Chapter 01 I designed eleven low-fidelity, greyscale wireframes (Figures B.9 – B.19). This week I turned all eleven into high-fidelity pages using only **HTML, CSS and Bootstrap 5.3**, as the module allows. The pages live in `lers/frontend/` (one HTML file per screen and one shared stylesheet, `css/lers.css`) and use clearly marked mock data, because the PHP back end starts in Chapter 03. Five representative screens are shown in Section 2.7. Environment and session design is covered in Chapter 03."));

// ---------- 2.2 ----------
body.push(H2("2.2 Design methodology"));
body.push(P("I followed a **wireframe-first, component-driven** approach. Every wireframe already named its functional requirements, so each page was built against a checklist (for example, the calendar had to satisfy FR-17, FR-18 and FR-20). I worked in three steps:"));
body.push(bullet("**One shared shell first.** A navy top bar (system name, role badge, user, Logout) and a role-specific side menu are identical on every authenticated page. In the PHP views this will become a single layout file, so I settled it before building any screen."));
body.push(bullet("**Bootstrap first, custom CSS last.** Layout, spacing, forms, tables, cards, alerts, badges and modals all come from Bootstrap classes. My own stylesheet holds only what Bootstrap cannot express: the colour tokens, the reservation-status badges, the slot calendar and the hold countdown."));
body.push(bullet("**No hand-written JavaScript.** The only script on any page is Bootstrap’s own bundle, driven by `data-bs-*` attributes (modals, the mobile menu, dismissible notices). Every action is a real HTML `<form>` with GET for filters and POST for changes, so each button already maps to a future controller action."));
body.push(P("The no-JavaScript rule felt limiting at first, but it produced simpler, server-ready pages in which nothing pretends to enforce a rule the server does not also check."));

// ---------- 2.3 ----------
body.push(H2("2.3 Colour selection"));
body.push(P("I wanted the interface to feel calm and institutional, and I wanted colour to _carry meaning_ rather than decoration. I limited the palette to two brand colours on a light `#F5F7FA` background with white cards, plus one colour per reservation state:"));
body.push(tableCaption("Colour palette and its purpose"));
body.push(table(
  ["Role", "Colour", "Used for", "Contrast"],
  [
    ["Primary", "Navy `#1F3A5F`", "Top bar, primary buttons, headings", "11.5 : 1 (white text)"],
    ["Accent", "Teal `#0F766E`", "Selected calendar slots, keyboard focus ring, active menu marker", "5.5 : 1 (white text)"],
    ["Status", "Green / amber / blue / striped teal / grey / red", "Confirmed & Available · Pending & Maintenance · In use · Held · Completed & Retired · Rejected, No-show, Cancelled & Revoked", "6.4 – 9.5 : 1"],
  ],
  [13, 22, 45, 20],
));
body.push(P("All text and background pairs pass the WCAG 2.1 AA minimum of 4.5 : 1. Two decisions came out of building the pages. First, I started with Bootstrap’s default blue as the primary colour, but it clashed with the blue “In use” badge, so a button and a status looked alike. Moving the primary to navy left blue free to mean only “in use”. Second, I chose teal, not green, for the user’s own selection so it cannot be mistaken for “Confirmed”. Status colours are **never used alone**: every badge also has an icon and a text label (for example an hourglass icon with PENDING APPROVAL), which keeps the screens readable for colour-blind users and when printed in greyscale."));

// ---------- 2.4 ----------
body.push(H2("2.4 UX considerations"));
body.push(bullet("**Show, don’t hide (FR-18).** Unqualified or maintenance equipment stays in the calendar as a grey row with an icon and the reason in words, so a student knows whom to contact."));
body.push(bullet("**A slot picker without scripts.** Each free slot is a Bootstrap `btn-check` checkbox styled as a calendar cell. Booked and held slots are not inputs at all, so they cannot be selected. A CSS counter shows “2 slot(s) selected” live, and a `:has()` rule keeps **Hold slot & continue** inactive until something is selected."));
body.push(bullet("**Visible time pressure (BR-03).** The booking page shows the 5-minute hold as a mm:ss countdown and a shrinking progress bar that turns amber and then red. Both are pure CSS animations; the server will set their offset from `hold_expires_at`, so a refresh does not reset the clock."));
body.push(bullet("**Confirm destructive cascades.** Revoke, Set Maintenance and Cancel open a modal that states the consequence in numbers (“2 future reservations will be cancelled”)."));
body.push(bullet("**Explain every outcome (NFR-13).** Rejections show the Administrator’s reason, system cancellations appear as a dismissible dashboard notice (e-mail is out of scope), and disabled buttons say why, such as “Check-in opens at 14:50”."));
body.push(bullet("**Efficient, accessible and responsive.** Every core task is at most three clicks from the role’s menu (NFR-12). Inputs have visible labels, required fields are starred and focus is always visible in teal. Below 992 px the menu becomes an off-canvas drawer and the calendar scrolls inside its card (NFR-14)."));

// ---------- 2.5 ----------
body.push(H2("2.5 Frontend validation rules"));
body.push(P("Because no custom JavaScript is used, validation relies on **HTML5 constraint attributes**, which the browser checks before a form is submitted. This gives instant feedback, but it is a convenience only: the same rules are re-checked in PHP, which stays authoritative (FR-19, NFR-04)."));
body.push(tableCaption("Validation rules implemented in the front end"));
body.push(table(
  ["Screen", "Field", "Rule and HTML attributes"],
  [
    ["Login", "Email, password", "Both required; email must be well-formed (`type=\"email\"`, `maxlength=\"150\"`). Errors show one generic message."],
    ["Reset password", "New password", "8–72 characters with at least one letter and one digit (`minlength`, `pattern=\"(?=.*[A-Za-z])(?=.*\\d).{8,72}\"`)."],
    ["Calendar", "Date, slots", "Date required, from today up to one year ahead (`min` / `max`); only free slots are inputs, so booked, held and blocked cells cannot be chosen."],
    ["Booking", "Purpose of use", "Optional, at most 255 characters (`maxlength=\"255\"`)."],
    ["Approval queue", "Rejection reason", "Required, 5–255 characters (`required`, `minlength`, `maxlength`)."],
    ["Users", "Name, email, role", "Name 2–100 characters; valid email up to 150; a role must be chosen (empty placeholder option + `required`)."],
    ["Equipment", "Asset tag and details", "Tag format such as SP-01 (`pattern=\"[A-Z]{2,4}-[0-9]{2,3}\"`); name, category and location required."],
    ["Usage report", "From / To", "Both required; dates limited with `min` / `max`."],
  ],
  [16, 19, 65],
));
body.push(P("Some rules compare two values or need the database: the two passwords must match, “From” must not be after “To”, selected slots must be adjacent, and an email must be unique. HTML alone cannot express these, so they are checked on the server and returned using Bootstrap’s `.is-invalid` and `.invalid-feedback` styles. These error states are already built into the pages (Figure 2.5)."));

body.push(H2("2.6 Reflection"));
body.push(P("The hardest piece without JavaScript was the countdown, which I solved by animating a registered CSS integer (`@property`) and printing it with CSS counters. I also learned that overriding Bootstrap’s global background variable turns every input grey, so component-level variables are the safer place to customise."));

// ---------- 2.6 Screenshots ----------
body.push(new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun("2.7 User interface screenshots")], pageBreakBefore: true }));
body.push(...figure("Login", "screenshots/01-login.png", "Single sign-in for all roles with a generic error message and no registration link (FR-01, FR-02).", 3.3));
body.push(...figure("Lab User dashboard", "screenshots/02-dashboard.png", "Cancellation notice, today’s bookings with Check in / Check out, a disabled button that explains itself, and consistent status badges (FR-23, FR-30 – FR-32)."));
body.push(...figure("Availability calendar", "screenshots/03-calendar.png", "Checkbox-based slot picker with two slots selected, blocked rows that state their reason, and a live selection count (FR-17, FR-18, FR-20)."));
body.push(...figure("Booking confirmation", "screenshots/04-booking.png", "CSS-only hold countdown, booking summary, purpose field limited to 255 characters, and the three possible outcomes (BR-03, FR-21, FR-22)."));
body.push(...figure("Administrator approval queue", "screenshots/05-approvals.png", "Reject dialog showing the server-returned error state when no reason is entered (FR-28, UC-03)."));

// =====================================================================
const doc = new Document({
  creator: "24550442",
  title: "LERS – Chapter 02: User Interface Implementation and Frontend Validation",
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
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ text: "LERS – Chapter 02: User Interface Implementation and Frontend Validation", size: 18, color: "7F7F7F" })] })] }) },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: "7F7F7F" })] })] }) },
    children: body,
  }],
});

const out = process.env.OUT || path.join(ROOT, "Chapter02_User_Interface_Implementation_and_Frontend_Validation_24550442.docx");
Packer.toBuffer(doc).then((buf) => { fs.writeFileSync(out, buf); console.log("wrote", out); });
