"""Restore full-resolution figures in the Word-exported PDF.

Word downsamples images to ~200 ppi when exporting to PDF. This script appends an
incremental update that redefines each image XObject with the original PNG pixels
(lossless Flate), so diagrams stay sharp when zoomed or printed.

Usage: python hires-pdf.py <pdf>
"""
import re
import sys
import zlib
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).parent
# Document order of figures in the PDF (same order as build-doc.js emits them).
SOURCES = [
    "diagrams/01-use-case.png", "diagrams/02-architecture.png", "diagrams/03-class-domain.png",
    "diagrams/04-class-application.png", "diagrams/05-sequence-booking.png",
    "diagrams/06-state-reservation.png", "diagrams/07-state-equipment.png",
    "diagrams/08-state-user-account.png", "diagrams/09-erd.png",
] + sorted(f"wireframes/{p.name}" for p in (ROOT / "wireframes").glob("wf-*.png"))

pdf_path = Path(sys.argv[1])
data = pdf_path.read_bytes()

images = [(int(m.group(1)), m.group(2)) for m in
          re.finditer(rb"(\d+) 0 obj\s*<<([^>]*?/Subtype\s*/Image[^>]*?)>>", data, re.S)]
images.sort()
if len(images) != len(SOURCES):
    sys.exit(f"expected {len(SOURCES)} images, found {len(images)}")

last_startxref = int(re.findall(rb"startxref\s+(\d+)", data)[-1])
trailer = re.findall(rb"trailer\s*<<(.*?)>>\s*startxref", data, re.S)[-1]
size = int(re.search(rb"/Size\s+(\d+)", trailer).group(1))
root = re.search(rb"/Root\s+\d+ \d+ R", trailer).group(0)
info = re.search(rb"/Info\s+\d+ \d+ R", trailer)
ids = re.search(rb"/ID\s*\[[^\]]*\]", trailer)

out = bytearray(data)
if not out.endswith(b"\n"):
    out += b"\n"
offsets = {}
for (num, d), rel in zip(images, SOURCES):
    w, h = map(int, re.search(rb"/Width\s+(\d+)/Height\s+(\d+)", d).groups())
    gray = b"DeviceGray" in d
    im = Image.open(ROOT / rel).convert("L" if gray else "RGB")
    # Sanity check: same aspect ratio as the image Word placed.
    if abs(im.width / im.height - w / h) > 0.01:
        sys.exit(f"aspect mismatch for object {num} vs {rel}")
    stream = zlib.compress(im.tobytes(), 9)
    offsets[num] = len(out)
    out += (f"{num} 0 obj\n<</Type/XObject/Subtype/Image/Width {im.width}/Height {im.height}"
            f"/ColorSpace/{'DeviceGray' if gray else 'DeviceRGB'}/BitsPerComponent 8/Interpolate true"
            f"/Filter/FlateDecode/Length {len(stream)}>>\nstream\n").encode()
    out += stream + b"\nendstream\nendobj\n"
    print(f"obj {num}: {w}x{h} -> {im.width}x{im.height}  ({rel})")

xref_at = len(out)
out += b"xref\n"
for num in sorted(offsets):
    out += f"{num} 1\n{offsets[num]:010d} 00000 n \n".encode()
out += b"trailer\n<</Size " + str(size).encode() + b" " + root
if info:
    out += b" " + info.group(0)
if ids:
    out += b" " + ids.group(0)
out += f" /Prev {last_startxref}>>\nstartxref\n{xref_at}\n%%EOF\n".encode()
pdf_path.write_bytes(out)
print(f"wrote {pdf_path} ({len(out) / 1e6:.1f} MB)")
