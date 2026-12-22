// Builds Chapter 07 (Making It Usable) as a one-page .docx, without the cover page of the longer chapters.
//   node build-doc.js
const fs = require("fs");
const path = require("path");
const { Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, ImageRun, LevelFormat, BorderStyle } = require("docx");

const FONT = "Times New Roman";
const IMG = path.join(__dirname, "screenshots/01-approval-queue.png");

// **bold** and _italic_
const runs = (text) => text.split(/(\*\*[^*]+\*\*|_[^_]+_)/).filter(Boolean).map((t) =>
  t.startsWith("**") ? new TextRun({ text: t.slice(2, -2), bold: true })
  : t.startsWith("_") ? new TextRun({ text: t.slice(1, -1), italics: true })
  : new TextRun(t));
const P = (t) => new Paragraph({ children: runs(t), alignment: AlignmentType.JUSTIFIED, spacing: { after: 110, line: 252 } });
const H2 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(t)] });
const bullet = (t) => new Paragraph({ children: runs(t), numbering: { reference: "bullets", level: 0 }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 50, line: 252 } });

const png = fs.readFileSync(IMG);
const width = 600, height = Math.round((width * png.readUInt32BE(20)) / png.readUInt32BE(16));

const body = [
  new Paragraph({
    spacing: { after: 160 }, border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: "808080", space: 4 } },
    children: [new TextRun({ text: "Independent Study (MIT4301)  |  Laboratory Equipment Reservation System (LERS)  |  Index Number: 24550442", size: 18, color: "595959" })],
  }),
  new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun("Chapter 07 – Making It Usable")] }),
  P("By this point LERS had working rules and tests, but rules alone do not make a system people can use. This chapter describes, in simple terms, how people interact with LERS and what I did to make that easy. I took the page designs from Chapter 02 and connected them to the working PHP code, so that clicking a button now does real work: it books a slot, cancels a booking or approves a request."),

  H2("7.1 How I made it easy to use"),
  bullet("**Each person sees only what they need.** After signing in, everyone lands on a dashboard with large cards for their main tasks. The menu changes with the role: a Student sees _Book Equipment_, while an Administrator sees _Approval Queue_."),
  bullet("**The form helps to prevent mistakes.** Equipment that a user cannot book is greyed out with the reason beside it, such as “not qualified”. Times are picked from a list, not typed."),
  bullet("**The system always answers.** A green message confirms a success. If something is wrong, a red message says what to fix, and the form keeps what was already entered."),
  bullet("**Status is clear at a glance.** Every booking has a label with a colour, an icon and a word, so the meaning does not depend on colour alone."),
  bullet("**Risky actions ask first.** Cancelling a booking opens a box to confirm it. Rejecting a request needs a short reason, which the Student can then read."),
  bullet("**It fits a phone.** On a small screen the menu folds behind a button and the content stacks in one column."),

  H2("7.2 An example: approving a booking"),
  P("A Student books a high-demand microscope and sees the label _pending approval_. The Administrator’s dashboard shows how many requests are waiting. In the queue, each card shows who, what, when and why, with _Approve_ and _Reject_ beside it. One click on _Approve_ confirms the booking, and the Student sees the new status in _My Reservations_."),
  new Paragraph({ alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 60, after: 60 }, children: [new ImageRun({ type: "png", data: png, transformation: { width, height } })] }),
  new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 100 }, children: [new TextRun({ text: "Figure 7.1 – The approval queue on a computer (left) and at phone width (right), with demo data", italics: true, size: 19 })] }),

  H2("7.3 What is left, and what I learnt"),
  P("Some screens, such as _Users_, _Usage Reports_ and the _Availability_ calendar, are still previews with sample data, and each one says so on the page. Equipment check-in, which my work plan placed in this week, is not built yet. My main lesson is that being usable is mostly about answering the user’s questions before they ask: what can I do here, did it work, and what happens next?"),
];

const doc = new Document({
  creator: "24550442", title: "LERS – Chapter 07: Making It Usable",
  styles: {
    default: { document: { run: { font: FONT, size: 22 } } },
    paragraphStyles: [
      { id: "Heading1", name: "Heading 1", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 30, bold: true, font: FONT }, paragraph: { spacing: { before: 0, after: 110 }, outlineLevel: 0 } },
      { id: "Heading2", name: "Heading 2", basedOn: "Normal", next: "Normal", quickFormat: true, run: { size: 24, bold: true, font: FONT }, paragraph: { spacing: { before: 120, after: 60 }, outlineLevel: 1, keepNext: true } },
    ],
  },
  numbering: { config: [{ reference: "bullets", levels: [{ level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 400, hanging: 260 } } } }] }] },
  sections: [{ properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1000, bottom: 900, left: 1440, right: 1440 } } }, children: body }],
});

const out = path.join(__dirname, "Chapter07_Making_It_Usable_24550442.docx");
Packer.toBuffer(doc).then((b) => { fs.writeFileSync(out, b); console.log("wrote", out); });
