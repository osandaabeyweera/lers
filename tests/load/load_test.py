"""
Load test for the Chapter 01 targets NFR-06, NFR-09, NFR-10 and NFR-11.

    python tests/load/load_test.py          (from the lers folder; needs XAMPP and MySQL 8, takes about a minute)

It never uses the real `lers` database. It starts its own MySQL and Apache on free ports, with a copy of
the app in a temporary folder, and removes all of it at the end. Results go to tests/results/load-test.md.

"At the same moment": every request is sent except for its last byte. When all of them are waiting,
the last bytes go out together, so the requests start within a few milliseconds of each other.
"""
import datetime, html, os, platform, re, secrets, shutil, socket, subprocess, sys, tempfile, threading, time, urllib.parse

XAMPP = 'C:/xampp'
MYSQL = 'C:/Program Files/MySQL/MySQL Server 8.0/bin/'
APP   = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))).replace('\\', '/')
USERS, ROUNDS = 50, 10
TAKEN = 'This time overlaps another booking for this equipment.'   # the app's words for SLOT_TAKEN


def free_port():
    with socket.socket() as s:
        s.bind(('127.0.0.1', 0))
        return s.getsockname()[1]


def wait_for(port, seconds=60):
    for _ in range(seconds * 5):
        try:
            return socket.create_connection(('127.0.0.1', port), .2).close()
        except OSError:
            time.sleep(.2)
    raise SystemExit(f'nothing started on port {port}')


class Browser:
    """One signed-in user with their own session."""
    def __init__(self):
        self.cookie = self.csrf = ''

    def bytes(self, method, path, fields=None):
        body = urllib.parse.urlencode({**fields, '_csrf': self.csrf}) if fields is not None else ''
        head = f'{method} {path} HTTP/1.0\r\nHost: 127.0.0.1\r\nCookie: {self.cookie}\r\n'
        if fields is not None:
            head += f'Content-Type: application/x-www-form-urlencoded\r\nContent-Length: {len(body)}\r\n'
        return (head + '\r\n' + body).encode()

    def send(self, method, path, fields=None, barrier=None):
        """-> (status, location, page, start time, end time)"""
        data = self.bytes(method, path, fields)
        with socket.create_connection(('127.0.0.1', WEB), 60) as s:
            s.setsockopt(socket.IPPROTO_TCP, socket.TCP_NODELAY, 1)
            if barrier:
                s.sendall(data[:-1])
                barrier.wait()
                data = data[-1:]
            start = time.perf_counter()
            s.sendall(data)
            parts = []
            while chunk := s.recv(65536):
                parts.append(chunk)
            end = time.perf_counter()
        head, _, page = b''.join(parts).decode('utf-8', 'replace').partition('\r\n\r\n')
        for c in re.findall(r'(?im)^Set-Cookie: ([^;\r]+)', head):
            self.cookie = c
        if m := re.search(r'name="_csrf" value="(\w+)"', page):
            self.csrf = m[1]
        loc = re.search(r'(?im)^Location: (\S+)', head)
        return int(head.split()[1]), loc[1] if loc else '', html.unescape(page), start, end

    def login(self, email):
        self.send('GET', '/login')
        r = self.send('POST', '/login', {'email': email, 'password': 'Lers@2026'})
        assert r[1] == '/dashboard', r[:2]
        self.send('GET', '/calendar')                     # a page with the new CSRF token
        return self


def together(jobs):
    """Run [(browser, method, path, fields), …] at the same moment. Also returns proof that they overlapped."""
    barrier, out = threading.Barrier(len(jobs)), [None] * len(jobs)
    def run(i):
        b, *request = jobs[i]
        out[i] = b.send(*request, barrier=barrier)
    threads = [threading.Thread(target=run, args=(i,)) for i in range(len(jobs))]
    [t.start() for t in threads]
    [t.join() for t in threads]
    assert all(out), 'a request failed'
    overlapped = max(r[3] for r in out) < min(r[4] for r in out)      # the last one started before the first one ended
    return out, overlapped


def seconds(results):
    return [r[4] - r[3] for r in results]


def p95(values):
    return sorted(values)[max(0, -(-len(values) * 95 // 100) - 1)]


def day(n):
    return (datetime.date.today() + datetime.timedelta(days=n)).isoformat()


def slot(d, start='10:00', end='11:00'):
    return {'equipment_id': 1, 'date': d, 'start': start, 'end': end, 'purpose': ''}


def sql(text, db='lers'):
    r = subprocess.run([MYSQL + 'mysql.exe', '--no-defaults', '--default-character-set=utf8mb4', '-N', '-uroot', '-h127.0.0.1', f'-P{DB}', *([db] if db else [])],
                       input=text.encode(), capture_output=True)
    assert r.returncode == 0, r.stderr.decode()
    return r.stdout.decode().strip()


def blocking(d):
    """Bookings and live holds for the tested slot"""
    return int(sql(f"SELECT COUNT(*) FROM reservations WHERE equipment_id = 1 AND start_time < '{d} 11:00' AND end_time > '{d} 10:00' "
                   "AND (status IN ('CONFIRMED','PENDING_APPROVAL','IN_USE') OR (status = 'HELD' AND hold_expires_at > NOW()))"))


def setup(tmp):
    for part in ('app', 'config', 'public', 'database'):
        shutil.copytree(f'{APP}/{part}', f'{tmp}/lers/{part}')
    for d in ('lers/logs', 'sessions'):
        os.makedirs(f'{tmp}/{d}')
    pw = secrets.token_hex(12)
    with open(f'{tmp}/lers/config/config.local.php', 'w') as f:
        f.write(f"<?php const DB_HOST='127.0.0.1'; const DB_PORT={DB}; const DB_NAME='lers'; const DB_USER='lers_app'; const DB_PASS='{pw}'; const APP_DEBUG=false;")
    modules = '\n'.join(f'LoadModule {n}_module "{XAMPP}/apache/modules/mod_{n}.so"' for n in ('authz_core', 'dir', 'mime', 'rewrite'))
    with open(f'{tmp}/httpd.conf', 'w') as f:
        f.write(f'''ServerRoot "{XAMPP}/apache"
Listen 127.0.0.1:{WEB}
ServerName 127.0.0.1
PidFile "{tmp}/httpd.pid"
ErrorLog "{tmp}/error.log"
{modules}
LoadFile "{XAMPP}/php/php8ts.dll"
LoadModule php_module "{XAMPP}/php/php8apache2_4.dll"
PHPIniDir "{XAMPP}/php"
php_admin_value session.save_path "{tmp}/sessions"
TypesConfig conf/mime.types
AddHandler application/x-httpd-php .php
ThreadsPerChild 150
DocumentRoot "{tmp}/lers/public"
<Directory "{tmp}/lers/public">
  AllowOverride All
  Require all granted
</Directory>
''')
    subprocess.run([MYSQL + 'mysqld.exe', '--no-defaults', '--initialize-insecure', f'--datadir={tmp}/mysql'], check=True, capture_output=True)
    quiet = dict(stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    started.append(subprocess.Popen([MYSQL + 'mysqld.exe', '--no-defaults', f'--datadir={tmp}/mysql', f'--port={DB}', '--bind-address=127.0.0.1', '--mysqlx=0'], **quiet))
    wait_for(DB)

    load = ''.join(open(f'{APP}/database/{f}', encoding='utf-8').read() for f in ('schema.sql', 'seed.sql'))
    sql(load + f"CREATE USER lers_app@localhost IDENTIFIED BY '{pw}'; GRANT SELECT, INSERT, UPDATE, DELETE ON lers.* TO lers_app@localhost;", None)
    # 50 Researchers, 50 items that can be booked, everyone qualified for everything, about 150 bookings on the calendar day
    more = "UPDATE equipment SET status = 'AVAILABLE';"
    for i in range(1, USERS + 1):
        more += f"INSERT INTO users (role_id, full_name, email, password_hash, must_reset_password, defaults_applied_at) SELECT 3, 'Load {i}', 'load{i}@lers.test', password_hash, 0, NOW() FROM users WHERE user_id = 3;"
    for i in range(6, 51):
        more += f"INSERT INTO equipment (asset_tag, name, category_id, location) VALUES ('LT-{i:02}', 'Load test item {i}', 1, 'Lab A');"
    more += "INSERT INTO qualifications (user_id, equipment_id, granted_by) SELECT u.user_id, e.equipment_id, 2 FROM users u CROSS JOIN equipment e WHERE u.email LIKE 'load%';"
    more += "SET @u = (SELECT MIN(user_id) FROM users WHERE email LIKE 'load%');"
    for h in (8, 11, 15):
        more += f"INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) SELECT @u, equipment_id, '{day(40)} {h:02}:00', '{day(40)} {h + 1:02}:30', 'CONFIRMED' FROM equipment;"
    # 5,000 finished bookings in one past month, with their usage sessions, for the report (id 100001 and up)
    more += f"""SET SESSION cte_max_recursion_depth = 6000;
      INSERT INTO reservations (reservation_id, user_id, equipment_id, start_time, end_time, status)
      WITH RECURSIVE n (i) AS (SELECT 0 UNION ALL SELECT i + 1 FROM n WHERE i < 4999)
      SELECT 100001 + i, @u + i % {USERS}, 1 + i % 50, '2026-10-01 08:00' + INTERVAL (i DIV 50) % 30 DAY + INTERVAL 2 * (i DIV 1500) HOUR,
             '2026-10-01 09:00' + INTERVAL (i DIV 50) % 30 DAY + INTERVAL 2 * (i DIV 1500) HOUR, IF(i % 10 = 0, 'NO_SHOW', 'COMPLETED') FROM n;
      INSERT INTO usage_sessions (reservation_id, check_in_at, check_out_at)
      SELECT reservation_id, start_time, end_time FROM reservations WHERE reservation_id > 100000 AND status = 'COMPLETED';"""
    sql(more)
    started.append(subprocess.Popen([f'{XAMPP}/apache/bin/httpd.exe', '-f', f'{tmp}/httpd.conf'], **quiet))
    wait_for(WEB)


def measure():
    rows, ok = [], True
    def row(target, test, result, passed):
        nonlocal ok
        ok &= passed
        rows.append((target, test, result, 'Met' if passed else 'NOT met'))
        print(('ok    ' if passed else 'FAIL  ') + f'{target}  {test}: {result}', flush=True)

    people = [None] * USERS
    def sign_in(i):
        people[i] = Browser().login(f'load{i + 1}@lers.test')
    threads = [threading.Thread(target=sign_in, args=(i,)) for i in range(USERS)]
    [t.start() for t in threads]; [t.join() for t in threads]
    assert all(people), 'a sign-in failed'
    for b in people:                                       # warm up, as on a server that is in use
        b.send('GET', '/calendar')

    # ---- NFR-06: 20 people, one slot. First step 1 on the calendar (hold), then the booking form
    held, hold_times, confirm_times = [], [], []
    for name, path, first_day in (('Hold (calendar)', '/reservations/hold', 1), ('Book (booking form)', '/reservations', 1 + ROUNDS)):
        right, overlaps, seen = 0, 0, []
        for n in range(ROUNDS):
            d = day(first_day + n)
            out, overlapped = together([(b, 'POST', path, slot(d)) for b in people[:20]])
            if path.endswith('hold'):
                won     = [i for i, r in enumerate(out) if r[1].endswith('/confirm')]
                refused = [people[i].send('GET', r[1]) for i, r in enumerate(out) if i not in won]      # the message is on the page they are sent to
                refused = sum(TAKEN in r[2] for r in refused)
                hold_times += seconds(out)
                for i in won:
                    r = people[i].send('GET', out[i][1])
                    r = people[i].send('POST', out[i][1], {'purpose': ''})
                    confirm_times.append(r[4] - r[3])
                    held.append(r[1])
            else:
                won     = [i for i, r in enumerate(out) if r[0] == 302 and r[1] == '/reservations']
                refused = sum(r[0] == 422 and TAKEN in r[2] for r in out)
            saved = blocking(d)
            seen.append((len(won), refused, saved))
            right    += (len(won), refused, saved) == (1, 19, 1)
            overlaps += overlapped
        detail = '' if right == ROUNDS else f'; (accepted, refused, saved) per round: {seen}'
        row('NFR-06', f'{name}: 20 users, same slot, {ROUNDS} rounds', f'exactly 1 accepted, 19 told the slot is taken and 1 booking saved in {right} of {ROUNDS} rounds; '
            f'all 20 requests were open at once in {overlaps} of {ROUNDS}{detail}', right == ROUNDS and overlaps == ROUNDS)

    # ---- the other way round: 20 different slots of the same item must all be accepted
    good = 0
    for n in range(ROUNDS):
        d = day(1 + 2 * ROUNDS + n)
        times = [f'{8 + i // 2:02}:{30 * (i % 2):02}' for i in range(21)]
        out, _ = together([(b, 'POST', '/reservations', slot(d, times[i], times[i + 1])) for i, b in enumerate(people[:20])])
        good += sum(r[0] == 302 and r[1] == '/reservations' for r in out)
    row('NFR-06', f'20 users, 20 different slots of one item, {ROUNDS} rounds', f'{good} of {20 * ROUNDS} accepted', good == 20 * ROUNDS)

    # ---- NFR-10
    row('NFR-10', 'Hold, while 20 users want the same slot', f'95th percentile {p95(hold_times):.2f} s, slowest {max(hold_times):.2f} s (target < 1 s)', p95(hold_times) < 1)
    row('NFR-10', 'Confirm, one at a time', f'95th percentile {p95(confirm_times):.2f} s, slowest {max(confirm_times):.2f} s (target < 1 s); {held.count("/reservations")} of {len(held)} confirmed',
        p95(confirm_times) < 1 and held.count('/reservations') == ROUNDS)

    # ---- NFR-09: a day with 50 items, opened by 50 people at once
    times, fine = [], 0
    for _ in range(ROUNDS):
        out, _ = together([(b, 'GET', f'/calendar?date={day(40)}', None) for b in people])
        times += seconds(out)
        fine  += sum(r[0] == 200 and r[2].count('Load test item') >= 45 for r in out)
    row('NFR-09', f'Calendar with 50 items, 50 users at once, {ROUNDS} rounds', f'average {sum(times) / len(times):.2f} s, 95th percentile {p95(times):.2f} s, slowest {max(times):.2f} s (target < 2 s); '
        f'{fine} of {len(times)} pages complete', max(times) < 2 and fine == len(times))

    # ---- NFR-11
    admin = Browser().login('admin@lers.test')
    times = []
    for _ in range(ROUNDS):
        r = admin.send('GET', '/admin/reports?from=2026-10-01&to=2026-10-31&group=equipment')
        assert r[0] == 200 and 'LT-50' in r[2], 'report is not complete'
        times.append(r[4] - r[3])
    row('NFR-11', f'One-month report over 5,000 reservations, {ROUNDS} times', f'slowest {max(times):.2f} s (target < 5 s)', max(times) < 5)
    return rows, ok


def write(rows, log):
    php = re.search(r'PHP ([\d.]+)', subprocess.run([f'{XAMPP}/php/php.exe', '-v'], capture_output=True, text=True).stdout)[1]
    with open(f'{APP}/tests/results/load-test.md', 'w', encoding='utf-8', newline='\n') as f:
        f.write(f'''# Load test results

Made by `tests/load/load_test.py` on {datetime.date.today():%d %B %Y}, against the targets in Chapter 01 (Table of non-functional requirements).

| Target | Test | Result | |
|--------|------|--------|---|
''' + ''.join('| ' + ' | '.join(r) + ' |\n' for r in rows) + f'''
**Set-up:** one Windows computer with {os.cpu_count()} processor threads ran everything: Apache with PHP {php}, MySQL {sql("SELECT VERSION()")} and the simulated users.
The app was a copy with its own database. The real lab server may be faster or slower.
There was no network in between, so times over a real network are longer.

Errors written to the event log during the test: {log}.
''')


if __name__ == '__main__':
    DB, WEB, started = free_port(), free_port(), []
    tmp = tempfile.mkdtemp(prefix='lers-load-').replace('\\', '/')
    try:
        setup(tmp)
        rows, ok = measure()
        lines = open(f'{tmp}/lers/logs/app.log', encoding='utf-8').read().splitlines()
        errors = [l for l in lines if ' ERROR' in l or '\tERROR' in l]
        print(len(errors), 'errors in the event log;', sum('BOOKING_CONFLICT' in l for l in lines), 'booking conflicts logged', *errors[:3], sep='\n  ')
        write(rows, len(errors))
        ok &= not errors
    finally:
        for p in reversed(started):
            if p is started[0] and p.poll() is None:
                subprocess.run([MYSQL + 'mysqladmin.exe', '--no-defaults', '-uroot', '-h127.0.0.1', f'-P{DB}', 'shutdown'], capture_output=True)
                p.wait(30)
            elif p.poll() is None:
                subprocess.run(['taskkill', '/T', '/F', '/PID', str(p.pid)], capture_output=True)   # Apache and its own worker
        time.sleep(1)
        shutil.rmtree(tmp, ignore_errors=True)
    sys.exit(not ok)
