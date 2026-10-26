"""Generates the lo-fi greyscale wireframes as HTML (screenshot with render.sh)."""
from pathlib import Path

OUT = Path(__file__).parent

CSS = """
*{box-sizing:border-box}
body{margin:0;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#222;background:#fff;width:1000px;height:540px;overflow:hidden}
.frame{border:2px solid #444;height:540px;display:flex;flex-direction:column}
.top{height:42px;border-bottom:2px solid #444;display:flex;align-items:center;padding:0 14px;gap:14px;background:#e6e6e6}
.logo{font-weight:bold;border:1.5px solid #444;padding:3px 8px;background:#fff}
.top .sp{flex:1}
.chip{border:1px solid #666;border-radius:10px;padding:2px 8px;font-size:11px;background:#fff}
.body{flex:1;display:flex;min-height:0}
.nav{width:180px;border-right:2px solid #444;padding:12px 0;background:#f4f4f4}
.nav div{padding:8px 16px;border-bottom:1px solid #ddd}
.nav .on{background:#cfcfcf;font-weight:bold;border-left:4px solid #333}
.main{flex:1;padding:14px 18px;overflow:hidden}
h2{margin:0 0 10px;font-size:17px}
h3{margin:12px 0 6px;font-size:14px}
.btn{display:inline-block;border:1.5px solid #333;border-radius:4px;padding:4px 10px;background:#fff;font-size:12px;margin-right:4px}
.btn.pri{background:#555;color:#fff}
.btn.dis{border-color:#bbb;color:#aaa;background:#f3f3f3}
.in{border:1.5px solid #777;border-radius:3px;height:26px;background:#fff;padding:4px 7px;color:#888;font-size:12px}
.lbl{font-size:11px;font-weight:bold;margin:8px 0 3px;color:#444}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #999;padding:5px 7px;text-align:left;font-size:12px}
th{background:#e2e2e2}
.badge{border:1px solid #555;border-radius:9px;padding:1px 7px;font-size:10px;white-space:nowrap}
.badge.dark{background:#555;color:#fff}
.note{border:1.5px dashed #777;background:#f6f6f6;padding:7px 10px;font-size:12px;margin-bottom:10px}
.card{border:1.5px solid #555;border-radius:5px;padding:10px 12px;margin-bottom:10px;background:#fff}
.row{display:flex;gap:12px}
.grow{flex:1}
.ann{color:#555;font-style:italic;font-size:11px}
.tile{flex:1;border:1.5px solid #555;border-radius:5px;padding:8px 10px}
.tile b{display:block;font-size:20px;margin-top:3px}
.modal{position:absolute;border:2px solid #222;background:#fff;box-shadow:6px 6px 0 #999;padding:12px 14px;width:330px}
.x{color:#999}
"""


def shell(title, role, user, nav, active, content):
    nav_html = "".join(
        f'<div class="{"on" if n == active else ""}">{n}</div>' for n in nav)
    return f"""<!doctype html><html><head><meta charset="utf-8"><title>{title}</title>
<style>{CSS}</style></head><body><div class="frame">
<div class="top"><span class="logo">LERS</span><span>Laboratory Equipment Reservation System</span>
<span class="sp"></span><span class="chip">{role}</span><span>{user}</span><span class="btn">Logout</span></div>
<div class="body"><div class="nav">{nav_html}</div><div class="main" style="position:relative">{content}</div></div>
</div></body></html>"""


def bare(title, content):
    return f"""<!doctype html><html><head><meta charset="utf-8"><title>{title}</title>
<style>{CSS}</style></head><body><div class="frame" style="background:#efefef;align-items:center;justify-content:center">
{content}</div></body></html>"""


LAB_NAV = ["Dashboard", "Book Equipment", "My Reservations", "My Qualifications", "Change Password"]
TECH_NAV = ["Dashboard", "Qualifications", "Equipment Status", "Change Password"]
ADMIN_NAV = ["Dashboard", "Approval Queue", "Users", "Equipment", "Usage Reports", "Change Password"]

screens = {}

# 1 Login
screens["wf-01-login"] = bare("Login", """
<div class="card" style="width:380px;padding:22px 26px">
  <div style="text-align:center"><span class="logo">LERS</span>
  <h2 style="margin-top:10px">Sign in</h2>
  <div class="ann">One login portal for Admin, Technician, Researcher and Student</div></div>
  <div class="note" style="margin-top:12px">⚠ Invalid email or password.</div>
  <div class="lbl">Email</div><div class="in">name@university.lk</div>
  <div class="lbl">Password</div><div class="in">••••••••</div>
  <div style="margin-top:16px"><span class="btn pri" style="width:100%;text-align:center;display:block">Sign in</span></div>
  <p class="ann" style="text-align:center;margin-top:14px">No self-registration. Accounts are created by the Lab Administrator.</p>
</div>""")

# 2 Forced reset
screens["wf-02-force-reset"] = bare("Reset password", """
<div class="card" style="width:420px;padding:22px 26px">
  <h2>Set a new password</h2>
  <div class="note">You are signed in with a temporary password. You must choose a new password before you can use the system.</div>
  <div class="lbl">Temporary password</div><div class="in">••••••••</div>
  <div class="lbl">New password</div><div class="in">••••••••••</div>
  <div class="lbl">Confirm new password</div><div class="in">••••••••••</div>
  <ul class="ann" style="padding-left:18px;margin:10px 0">
    <li>At least 8 characters</li><li>Contains a letter and a number</li><li>Different from the temporary password</li></ul>
  <span class="btn pri">Update password &amp; continue</span>
</div>""")

# 3 Lab user dashboard
screens["wf-03-lab-dashboard"] = shell("Dashboard", "Researcher", "N. Perera", LAB_NAV, "Dashboard", """
<h2>Welcome back, N. Perera</h2>
<div class="note">ℹ Reservation #1042 (Centrifuge CF-02, 14 Oct 10:00) was <b>cancelled</b> — equipment set to Maintenance by Technician.</div>
<h3>Today</h3>
<div class="row">
  <div class="card grow"><b>Spectrophotometer SP-01</b> <span class="badge">CONFIRMED</span><br>
    10:00 – 11:30 · Lab B-204<br><span class="ann">Check-in window: 09:50 – 10:15</span><br><br>
    <span class="btn pri">Check in</span><span class="btn">Cancel</span></div>
  <div class="card grow"><b>PCR Thermocycler PC-03</b> <span class="badge dark">IN USE</span><br>
    08:30 – 09:30 · Lab B-110<br><span class="ann">Checked in 08:34 · elapsed 00:41</span><br><br>
    <span class="btn pri">Check out</span></div>
</div>
<h3>Recent &amp; upcoming reservations</h3>
<table><tr><th>Equipment</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>
<tr><td>Fluorescence Microscope FM-01</td><td>16 Oct</td><td>13:00 – 14:00</td><td><span class="badge">PENDING APPROVAL</span></td><td><span class="btn">Cancel</span></td></tr>
<tr><td>Spectrophotometer SP-01</td><td>18 Oct</td><td>09:00 – 10:00</td><td><span class="badge">CONFIRMED</span></td><td><span class="btn">Cancel</span></td></tr>
<tr><td>Rotary Evaporator RE-02</td><td>11 Oct</td><td>14:00 – 15:00</td><td><span class="badge">REJECTED</span> <span class="ann">“Slot reserved for calibration”</span></td><td></td></tr>
</table>""")

# 4 Availability calendar
slots = [f"{h:02d}:{m:02d}" for h in range(8, 18) for m in (0, 30)]
def cal_row(name, cells, cls=""):
    tds = "".join(cells)
    return f'<tr class="{cls}"><td style="white-space:nowrap">{name}</td>{tds}</tr>'
def free(): return '<td></td>'
def booked(): return '<td style="background:#888"></td>'
def held(): return '<td style="background:repeating-linear-gradient(45deg,#bbb 0 3px,#fff 3px 6px)"></td>'
def sel(): return '<td style="background:#fff;outline:3px solid #222;outline-offset:-3px"></td>'
def dis(n): return f'<td colspan="{n}" style="background:#eee;color:#888;text-align:center">🔒 Qualification required — contact a Technician</td>'
def mnt(n): return f'<td colspan="{n}" style="background:#eee;color:#888;text-align:center">🔧 Under maintenance — not bookable</td>'
r1 = [free()]*4 + [sel()]*2 + [booked()]*3 + [free()]*5 + [held()]*2 + [free()]*4
r2 = [booked()]*4 + [free()]*8 + [booked()]*4 + [free()]*4
r5 = [free()]*6 + [booked()]*2 + [free()]*12
hdr = "".join(f'<th style="font-size:9px;padding:3px 1px;text-align:center">{s if s.endswith("00") else ""}</th>' for s in slots)
screens["wf-04-calendar"] = shell("Book Equipment", "Student", "K. Silva", LAB_NAV, "Book Equipment", f"""
<h2>Equipment availability</h2>
<div class="row" style="align-items:flex-end;margin-bottom:10px">
  <div><div class="lbl">Date</div><div class="in" style="width:140px">Tue 14 Oct 2026 ▾</div></div>
  <div><div class="lbl">Category</div><div class="in" style="width:150px">All categories ▾</div></div>
  <div><div class="lbl">Search</div><div class="in" style="width:170px">equipment name…</div></div>
  <span class="ann" style="margin-left:auto">Lab hours 08:00–18:00 · 30-min slots</span>
</div>
<table style="table-layout:fixed"><colgroup><col style="width:190px">{"<col>"*20}</colgroup>
<tr><th>Equipment</th>{hdr}</tr>
{cal_row("Spectrophotometer SP-01", r1)}
{cal_row("PCR Thermocycler PC-03", r2)}
{cal_row("Fluorescence Microscope FM-01 ⓐ", [dis(20)])}
{cal_row("Centrifuge CF-02", [mnt(20)])}
{cal_row("Rotary Evaporator RE-02 ⓐ", r5)}
</table>
<div class="row" style="margin-top:10px;font-size:11px;gap:16px">
  <span>▢ Free</span><span>■ Booked</span><span>▨ Held by another user</span><span>⬚ Your selection</span><span>ⓐ requires Admin approval</span>
</div>
<div class="card" style="margin-top:12px;display:flex;align-items:center;gap:12px">
  <div class="grow"><b>Selected:</b> Spectrophotometer SP-01 · Tue 14 Oct · 10:00 – 11:00</div>
  <span class="btn">Clear</span><span class="btn pri">Hold slot &amp; continue →</span>
</div>""")

# 5 Booking form
screens["wf-05-booking"] = shell("Confirm booking", "Researcher", "N. Perera", LAB_NAV, "Book Equipment", """
<h2>Confirm your booking</h2>
<div class="row">
 <div class="grow">
  <div class="note"><b>⏱ Slot held for 04:32</b> — confirm before the hold expires or the slot is released.</div>
  <table><tr><th style="width:140px">Equipment</th><td>Fluorescence Microscope FM-01 (Lab C-012)</td></tr>
  <tr><th>Date</th><td>Thursday 16 Oct 2026</td></tr>
  <tr><th>Time</th><td>13:00 – 14:00 (2 slots)</td></tr>
  <tr><th>Approval</th><td>ⓐ This equipment requires Administrator approval</td></tr></table>
  <div class="lbl" style="margin-top:12px">Purpose of use</div>
  <div class="in" style="height:70px">Imaging of stained tissue samples for MSc project…</div>
  <div style="margin-top:14px"><span class="btn pri">Confirm booking</span><span class="btn">Release hold</span></div>
 </div>
 <div style="width:300px">
  <div class="lbl">Possible outcomes</div>
  <div class="card"><b>✔ Booking confirmed</b><br><span class="ann">Non-flagged equipment: auto-confirmed after the conflict re-check.</span></div>
  <div class="card"><b>⏳ Pending approval</b><br><span class="ann">Flagged equipment: sent to the Admin approval queue; slot stays reserved.</span></div>
  <div class="card"><b>✖ Slot no longer available</b><br><span class="ann">Hold expired or conflict detected. Choose another slot.</span><br><span class="btn" style="margin-top:6px">Back to calendar</span></div>
 </div>
</div>""")

# 6 Technician qualifications
screens["wf-06-tech-qualifications"] = shell("Qualifications", "Technician", "R. Fernando", TECH_NAV, "Qualifications", """
<h2>Qualification management</h2>
<div class="row" style="align-items:flex-end;margin-bottom:10px">
  <div><div class="lbl">User</div><div class="in" style="width:260px">K. Silva (Student) ▾</div></div>
  <div><div class="lbl">Filter equipment</div><div class="in" style="width:180px">All categories ▾</div></div>
</div>
<table><tr><th>Equipment</th><th>Status</th><th>Granted by</th><th>Granted on</th><th>Action</th></tr>
<tr><td>Spectrophotometer SP-01</td><td><span class="badge dark">QUALIFIED</span></td><td>R. Fernando</td><td>02 Sep 2026</td><td><span class="btn">Revoke</span></td></tr>
<tr><td>PCR Thermocycler PC-03</td><td><span class="badge dark">QUALIFIED</span></td><td>R. Fernando</td><td>10 Sep 2026</td><td><span class="btn">Revoke</span></td></tr>
<tr><td>Fluorescence Microscope FM-01</td><td><span class="badge">NOT QUALIFIED</span></td><td class="x">—</td><td class="x">—</td><td><span class="btn pri">Grant</span></td></tr>
<tr><td>Rotary Evaporator RE-02</td><td><span class="badge">REVOKED</span></td><td class="x">R. Fernando</td><td class="x">revoked 30 Sep</td><td><span class="btn pri">Grant</span></td></tr>
</table>
<div class="modal" style="top:300px;left:330px">
  <b>Revoke qualification?</b><p style="margin:8px 0">K. Silva — PCR Thermocycler PC-03</p>
  <div class="note">⚠ 2 future reservations for this equipment will be <b>cancelled</b> and shown on the user's dashboard.</div>
  <span class="btn pri">Revoke</span><span class="btn">Cancel</span>
</div>""")

# 7 Technician equipment status
screens["wf-07-tech-equipment-status"] = shell("Equipment Status", "Technician", "R. Fernando", TECH_NAV, "Equipment Status", """
<h2>Equipment status</h2>
<table><tr><th>Asset tag</th><th>Equipment</th><th>Location</th><th>Status</th><th>Future bookings</th><th>Action</th></tr>
<tr><td>SP-01</td><td>Spectrophotometer</td><td>Lab B-204</td><td><span class="badge">AVAILABLE</span></td><td>6</td><td><span class="btn">Set Maintenance</span></td></tr>
<tr><td>PC-03</td><td>PCR Thermocycler</td><td>Lab B-110</td><td><span class="badge">AVAILABLE</span></td><td>3</td><td><span class="btn">Set Maintenance</span></td></tr>
<tr><td>CF-02</td><td>Centrifuge</td><td>Lab B-110</td><td><span class="badge dark">MAINTENANCE</span></td><td>0</td><td><span class="btn pri">Set Available</span></td></tr>
<tr><td>FM-01</td><td>Fluorescence Microscope</td><td>Lab C-012</td><td><span class="badge">AVAILABLE</span></td><td>4</td><td><span class="btn">Set Maintenance</span></td></tr>
</table>
<p class="ann">Technicians cannot add, edit or retire equipment — those actions belong to the Administrator.</p>
<div class="modal" style="top:230px;left:330px">
  <b>Set SP-01 to Maintenance?</b>
  <div class="note" style="margin-top:8px">⚠ 6 future reservations (CONFIRMED / PENDING) will be cancelled with reason “Equipment under maintenance”.</div>
  <span class="btn pri">Confirm</span><span class="btn">Cancel</span>
</div>""")

# 8 Admin users
screens["wf-08-admin-users"] = shell("Users", "Administrator", "Lab Manager", ADMIN_NAV, "Users", """
<div class="row"><h2 class="grow">User accounts</h2><span class="btn pri" style="height:26px">+ New user</span></div>
<div class="row" style="margin-bottom:10px"><div class="in" style="width:240px">Search name or email…</div><div class="in" style="width:140px">All roles ▾</div><div class="in" style="width:140px">All statuses ▾</div></div>
<div class="row">
<div class="grow"><table><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
<tr><td>N. Perera</td><td>nperera@uni.lk</td><td>Researcher</td><td><span class="badge">ACTIVE</span></td><td><span class="btn">Edit</span><span class="btn">Reset pw</span><span class="btn">Deactivate</span></td></tr>
<tr><td>K. Silva</td><td>ksilva@uni.lk</td><td>Student</td><td><span class="badge">MUST RESET</span></td><td><span class="btn">Edit</span><span class="btn">Deactivate</span></td></tr>
<tr><td>R. Fernando</td><td>rfernando@uni.lk</td><td>Technician</td><td><span class="badge">ACTIVE</span></td><td><span class="btn">Edit</span><span class="btn">Reset pw</span><span class="btn">Deactivate</span></td></tr>
<tr><td class="x">A. Jayasinghe</td><td class="x">ajay@uni.lk</td><td class="x">Student</td><td><span class="badge dark">DEACTIVATED</span></td><td><span class="btn">Reactivate</span></td></tr>
</table></div>
<div class="card" style="width:250px"><b>New user</b>
  <div class="lbl">Full name</div><div class="in"></div>
  <div class="lbl">Email</div><div class="in"></div>
  <div class="lbl">Role</div><div class="in">Select role ▾</div>
  <div class="lbl">Temporary password</div><div class="in">auto-generated ⟳</div>
  <p class="ann">User must change it at first login.</p>
  <span class="btn pri">Create</span><span class="btn">Cancel</span></div>
</div>""")

# 9 Admin equipment
screens["wf-09-admin-equipment"] = shell("Equipment", "Administrator", "Lab Manager", ADMIN_NAV, "Equipment", """
<div class="row"><h2 class="grow">Equipment records</h2><span class="btn pri" style="height:26px">+ Add equipment</span></div>
<div class="row">
<div class="grow"><table><tr><th>Tag</th><th>Name</th><th>Category</th><th>Status</th><th>Requires approval</th><th>Actions</th></tr>
<tr><td>SP-01</td><td>Spectrophotometer</td><td>Analytical</td><td><span class="badge">AVAILABLE</span></td><td>☐</td><td><span class="btn">Edit</span><span class="btn">Retire</span></td></tr>
<tr><td>FM-01</td><td>Fluorescence Microscope</td><td>Imaging</td><td><span class="badge">AVAILABLE</span></td><td>☑</td><td><span class="btn">Edit</span><span class="btn">Retire</span></td></tr>
<tr><td>CF-02</td><td>Centrifuge</td><td>Separation</td><td><span class="badge dark">MAINTENANCE</span></td><td>☐</td><td><span class="btn">Edit</span><span class="btn">Retire</span></td></tr>
<tr><td class="x">OS-01</td><td class="x">Oscilloscope (old)</td><td class="x">Electronics</td><td><span class="badge">RETIRED</span></td><td class="x">☐</td><td class="x">—</td></tr>
</table></div>
<div class="card" style="width:250px"><b>Edit equipment — FM-01</b>
  <div class="lbl">Asset tag</div><div class="in">FM-01</div>
  <div class="lbl">Name</div><div class="in">Fluorescence Microscope</div>
  <div class="lbl">Category / Location</div><div class="row"><div class="in grow">Imaging ▾</div><div class="in grow">Lab C-012</div></div>
  <div class="lbl">Description</div><div class="in" style="height:40px"></div>
  <div style="margin:8px 0">☑ <b>Requires explicit approval</b><br><span class="ann">Bookings go to the approval queue instead of auto-confirming.</span></div>
  <span class="btn pri">Save</span><span class="btn">Cancel</span></div>
</div>""")

# 10 Approval queue
screens["wf-10-admin-approvals"] = shell("Approval Queue", "Administrator", "Lab Manager", ADMIN_NAV, "Approval Queue", """
<h2>Approval queue <span class="badge dark">3 pending</span></h2>
<div class="card"><div class="row"><div class="grow"><b>Fluorescence Microscope FM-01</b> · Thu 16 Oct · 13:00 – 14:00<br>
  N. Perera (Researcher) · requested 2 Oct 09:12<br><span class="ann">Purpose: Imaging of stained tissue samples for MSc project</span></div>
  <div><span class="btn pri">Approve</span><span class="btn">Reject</span></div></div></div>
<div class="card"><div class="row"><div class="grow"><b>Rotary Evaporator RE-02</b> · Fri 17 Oct · 09:00 – 11:00<br>
  K. Silva (Student) · requested 2 Oct 10:40<br><span class="ann">Purpose: Solvent removal — final-year lab practical</span></div>
  <div><span class="btn pri">Approve</span><span class="btn">Reject</span></div></div></div>
<div class="card"><div class="row"><div class="grow"><b>Fluorescence Microscope FM-01</b> · Mon 20 Oct · 10:00 – 12:00<br>
  M. Dias (Researcher) · requested 2 Oct 11:05<br><span class="ann">Purpose: Live-cell imaging</span></div>
  <div><span class="btn pri">Approve</span><span class="btn">Reject</span></div></div></div>
<div class="modal" style="top:150px;left:420px">
  <b>Reject reservation</b><p style="margin:6px 0" class="ann">RE-02 · K. Silva · 17 Oct 09:00–11:00</p>
  <div class="lbl">Reason (required)</div><div class="in" style="height:50px">Slot reserved for calibration…</div>
  <div style="margin-top:10px"><span class="btn pri">Reject</span><span class="btn">Cancel</span></div>
</div>""")

# 11 Usage report
bar = lambda w: f'<div style="height:10px;width:{w}%;background:#777"></div>'
screens["wf-11-admin-report"] = shell("Usage Reports", "Administrator", "Lab Manager", ADMIN_NAV, "Usage Reports", f"""
<div class="row"><h2 class="grow">Usage report — scheduled vs actual</h2><span class="btn" style="height:26px">Export CSV</span></div>
<div class="row" style="align-items:flex-end;margin-bottom:10px">
  <div><div class="lbl">From</div><div class="in" style="width:120px">01 Sep 2026</div></div>
  <div><div class="lbl">To</div><div class="in" style="width:120px">30 Sep 2026</div></div>
  <div><div class="lbl">Group by</div><div class="in" style="width:140px">Equipment ▾</div></div>
  <span class="btn pri">Run report</span>
</div>
<div class="row" style="margin-bottom:12px">
  <div class="tile">Scheduled hours<b>212.0</b></div><div class="tile">Actual hours<b>171.5</b></div>
  <div class="tile">Utilisation<b>81 %</b></div><div class="tile">No-shows<b>9</b></div><div class="tile">Not checked out<b>2</b></div>
</div>
<table><tr><th>Equipment</th><th>Scheduled h</th><th>Actual h</th><th style="width:200px">Actual / scheduled</th><th>No-shows</th><th>Not checked out</th></tr>
<tr><td>Spectrophotometer SP-01</td><td>64.0</td><td>58.5</td><td>{bar(91)}</td><td>1</td><td>0</td></tr>
<tr><td>PCR Thermocycler PC-03</td><td>72.5</td><td>51.0</td><td>{bar(70)}</td><td>5</td><td>1</td></tr>
<tr><td>Fluorescence Microscope FM-01</td><td>40.0</td><td>37.0</td><td>{bar(92)}</td><td>1</td><td>1</td></tr>
<tr><td>Centrifuge CF-02</td><td>35.5</td><td>25.0</td><td>{bar(70)}</td><td>2</td><td>0</td></tr>
</table>
<p class="ann">Switch “Group by” to Role to compare Researcher vs Student utilisation and no-show rates.</p>""")

for name, html in screens.items():
    (OUT / f"{name}.html").write_text(html, encoding="utf-8")
print("\n".join(screens))
