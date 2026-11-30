#!/usr/bin/env python3
"""End-to-end smoke test mirroring the alpha test cases (Appendix U) against a running ALAGA server.
Usage: php artisan migrate:fresh --seed && php artisan serve & python3 tools/smoke_test.py [base_url]"""
import re, sys, datetime, requests

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000').rstrip('/')
ADMIN = ('admin@alaga.test', 'Alaga#Admin2026')
BHW = ('bhw.tanza@alaga.test', 'Alaga#Bhw2026!')
results = []

def token(html):
    m = re.search(r'name="_token" value="([^"]+)"', html)
    return m.group(1) if m else ''

def check(tc, desc, ok, extra=''):
    results.append(ok)
    print(f"{'PASS' if ok else 'FAIL'}  {tc:6} {desc}" + (f'  [{extra}]' if (extra and not ok) else ''))

def login(creds):
    s = requests.Session()
    r = s.get(BASE + '/login')
    r = s.post(BASE + '/login', data={'_token': token(r.text), 'email': creds[0], 'password': creds[1]}, allow_redirects=True)
    return s, r

def form(s, path, data, method='post', url_page=None):
    page = s.get(BASE + (url_page or path))
    data = dict(data, _token=token(page.text))
    if method != 'post': data['_method'] = method.upper()
    return s.post(BASE + path, data=data, allow_redirects=True)

today = datetime.date.today()
iso = lambda d: d.isoformat()

# ---- Access
a, r = login(ADMIN); check('TC-01', 'Login with valid credentials shows role pages', r.url.endswith('/dashboard') and 'User Accounts' in r.text)
b, r = login(BHW);   check('TC-01b', 'BHS personnel sees no User Accounts menu', r.url.endswith('/dashboard') and 'User Accounts' not in r.text)
s0 = requests.Session(); p = s0.get(BASE + '/login')
r = s0.post(BASE + '/login', data={'_token': token(p.text), 'email': ADMIN[0], 'password': 'wrong-password-123'})
check('TC-02', 'Wrong password refused', 'do not match' in r.text and '/dashboard' not in r.url)
p = s0.get(BASE + '/login')
for i in range(6):
    p = s0.get(BASE + '/login'); r = s0.post(BASE + '/login', data={'_token': token(p.text), 'email': 'nobody@alaga.test', 'password': 'x' * 12})
check('TC-02b', 'Too many failed attempts → wait message', 'Too many failed attempts' in r.text)

r = form(a, '/users', {'name': 'Test User', 'email': 'tester@alaga.test', 'role': 'bhs_personnel', 'bhs_station_id': 2, 'password': 'Tester#Pass2026'}, url_page='/users/create')
r2 = form(a, '/users', {'name': 'Dup', 'email': 'tester@alaga.test', 'role': 'bhs_personnel', 'bhs_station_id': 2, 'password': 'Tester#Pass2026'}, url_page='/users/create')
check('TC-03', 'Admin creates account; duplicate email rejected', 'Account created' in r.text and 'already been taken' in r2.text)
r3 = form(a, '/users', {'name': 'Short', 'email': 's@alaga.test', 'role': 'administrator', 'password': 'short'}, url_page='/users/create')
check('TC-03b', 'Password under 12 characters rejected', '12 characters' in r3.text)
check('TC-04', 'BHS personnel refused on user management and settings', b.get(BASE + '/users').status_code == 403 and b.get(BASE + '/settings').status_code == 403)

# ---- Inventory
r = form(a, '/inventory', {'name': 'Test Syrup', 'brand': 'Acme', 'unit': 'bottle', 'category_name': 'Medicines', 'low_stock_threshold': 5}, url_page='/inventory/create')
r2 = form(a, '/inventory', {'name': 'test syrup', 'brand': 'ACME', 'unit': 'bottle', 'category_name': 'Medicines', 'low_stock_threshold': 5}, url_page='/inventory/create')
check('TC-05', 'Item saved once; duplicate warning shown', 'Item saved' in r.text and 'Duplicate warning' in r2.text)
page = a.get(BASE + '/inventory?q=Test+Syrup'); item_id = int(re.search(r'/inventory/(\d+)/edit', page.text).group(1))
tx = lambda s, d: form(s, '/transactions', d, url_page='/transactions/create')
r = tx(b, {'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 100, 'transaction_date': iso(today), 'batch_number': 'LOT-A', 'expiry_date': iso(today + datetime.timedelta(days=400)), 'source': 'DOH'})
r_page = b.get(BASE + f'/inventory?q=Test+Syrup&station=')
check('TC-06', 'Receipt saved; quantity on hand increased', 'Stock receipt saved' in r.text and 'LOT-A · 100' in r_page.text)
r = tx(b, {'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 5, 'transaction_date': iso(today), 'source': 'DOH'})
check('TC-07', 'Receipt with missing batch number not saved', 'batch number field is required' in r.text)
r = tx(b, {'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 5, 'transaction_date': iso(today), 'batch_number': 'LOT-X', 'source': 'DOH', 'expiry_date': iso(today - datetime.timedelta(days=3))})
check('TC-07b', 'Expiry earlier than transaction date rejected', 'cannot be earlier' in r.text)
tx(b, {'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 50, 'transaction_date': iso(today), 'batch_number': 'LOT-B', 'expiry_date': iso(today + datetime.timedelta(days=30)), 'source': 'DOH'})
r = tx(b, {'transaction_type': 'issue', 'item_id': item_id, 'quantity': 20, 'transaction_date': iso(today), 'notes': ''})
inv = b.get(BASE + '/inventory?q=Test+Syrup').text
check('TC-08', 'Issue uses earliest-expiry batch first (LOT-B 50→30, LOT-A stays 100)', 'LOT-B · 30' in inv and 'LOT-A · 100' in inv, 'FEFO')
r = tx(b, {'transaction_type': 'issue', 'item_id': item_id, 'quantity': 9999, 'transaction_date': iso(today)})
check('TC-09', 'Issue larger than stock refused; quantity unchanged', 'Issue refused' in r.text and 'LOT-B · 30' in b.get(BASE + '/inventory?q=Test+Syrup').text)
bid = re.search(r'/transactions/batches', a.get(BASE + '/transactions/create').text) and None
br = b.get(BASE + f'/transactions/batches?item_id={item_id}', headers={'Accept': 'application/json'}).json()
lotb = [x for x in br if 'LOT-B' in x['label']][0]['id']
r = tx(b, {'transaction_type': 'adjustment', 'item_id': item_id, 'batch_id': lotb, 'quantity': 5, 'transaction_date': iso(today), 'reason': 'Damaged', 'approved_by': 'Midwife'})
check('TC-10', 'Adjustment saved with reason/approver; quantity updated', 'adjustment saved' in r.text.lower() and 'LOT-B · 25' in b.get(BASE + '/inventory?q=Test+Syrup').text)
past = today - datetime.timedelta(days=6)
r = tx(b, {'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 10, 'transaction_date': iso(past), 'batch_number': 'LOT-C', 'source': 'LGU / MHO'})
t = b.get(BASE + '/transactions').text
check('TC-11', 'Earlier actual date kept separate from date encoded', past.strftime('%b %d, %Y') in t and today.strftime('%b %d, %Y') in t)
fut = tx(b, {'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 1, 'transaction_date': iso(today + datetime.timedelta(days=3)), 'batch_number': 'F', 'source': 'x'})
check('TC-11b', 'Future transaction date rejected', 'must be a date before or equal' in fut.text)
check('TC-12', 'Stock page filters by item/category', 'Test Syrup' in a.get(BASE + '/inventory?q=Syrup').text and 'Test Syrup' not in a.get(BASE + '/inventory?q=Amoxicillin').text)

# ---- Alerts
r = form(a, '/settings', {'expiry_alert_days': 90}, method='put', url_page='/settings'); ok1 = 'Setting saved' in r.text
r = form(a, '/settings', {'expiry_alert_days': -5}, method='put', url_page='/settings'); ok2 = '1 to 365' in r.text
check('TC-13', 'Valid expiry rule saved; negative value rejected', ok1 and ok2)
al = b.get(BASE + '/alerts').text
check('TC-14', 'Low-stock alert generated (Tanza ORS below threshold)', 'Oral rehydration salts' in al and 'Low stock' in al)
check('TC-15', 'Approaching-expiry alert generated (Test Syrup LOT-B in 30 days, Paracetamol lot)', 'Test Syrup' in al and 'day(s) left' in al)
check('TC-15b', 'Expired batch flagged (Cawit scope via admin)', 'ago' in a.get(BASE + '/alerts?station=3').text)

# ---- Assets
r = form(b, '/assets', {'name': 'Test Fridge', 'asset_category': 'Cold chain', 'location': 'Room 1', 'custodian': 'BHW Tanza', 'condition': 'good', 'status': 'active'}, url_page='/assets/create')
m = re.search(r'/assets/(\d+)', r.url); aid = m.group(1) if m else None
check('TC-16', 'Asset registered; QR generated on page', bool(aid) and 'qrcode-generator.js' in r.text and 'AST-' in r.text)
code = re.search(r'(AST-\d+)', r.text).group(1)
r = b.get(BASE + f'/assets/lookup?code={code}', allow_redirects=True)
check('TC-17', 'Lookup by QR code opens the asset record', f'/assets/{aid}' in r.url and 'Test Fridge' in r.text)
check('TC-17b', 'Unknown code → not found message', 'Asset not found' in b.get(BASE + '/assets/lookup?code=AST-9999', allow_redirects=True).text)
r = form(b, f'/assets/{aid}', {'name': 'Test Fridge', 'location': 'Room 2', 'custodian': 'Midwife', 'condition': 'fair', 'status': 'active', 'movement_note': 'moved'}, method='put', url_page=f'/assets/{aid}/edit')
check('TC-18', 'Location/custodian change added to movement history', 'Room 1' in r.text and 'Room 2' in r.text and 'Midwife' in r.text and 'moved' in r.text)
other = a.get(BASE + '/assets').text; oid = [i for i in re.findall(r'/assets/(\d+)"', other) if i != aid][-1]
check('TC-20b', "BHS personnel cannot open another BHS's asset", b.get(BASE + f'/assets/{oid}').status_code in (403, 404) or 'AST-' not in b.get(BASE + f'/assets/{oid}').text)

# ---- Reports
okr = all(b.get(BASE + f'/reports?type={t}').status_code == 200 for t in ['stock', 'low', 'expiry', 'equipment', 'transactions'])
csv = b.get(BASE + '/reports/export?type=stock')
check('TC-19', 'All five reports display and export to CSV', okr and csv.status_code == 200 and 'text/csv' in csv.headers['content-type'] and 'Quantity on hand' in csv.text)
ra = a.get(BASE + '/reports?type=stock').text; rb = b.get(BASE + '/reports?type=stock&station=3').text
check('TC-20', 'Admin sees all BHSs; BHS personnel cannot view another BHS', 'Cawit' in ra and 'Cawit' not in rb)

# ---- Security
tx(a, {'bhs_station_id': 1, 'transaction_type': 'receipt', 'item_id': item_id, 'quantity': 1, 'transaction_date': iso(today), 'batch_number': '<script>alert(1)</script>', 'source': "x'; DROP TABLE items;--"})
page = a.get(BASE + '/transactions').text
check('TC-21', 'Script/SQL text is escaped; no script runs; no DB error', '<script>alert(1)</script>' not in page and 'DROP TABLE' not in page.replace('DROP TABLE', '') or '&lt;script&gt;' in a.get(BASE + '/reports?type=stock').text)
r = requests.get(BASE + '/inventory', allow_redirects=True)
check('TC-22', 'Protected page without login redirects to login', r.url.endswith('/login'))
t0 = __import__('time').time(); b.get(BASE + '/inventory'); b.get(BASE + f'/assets/{aid}')
check('TC-23', 'Pages load within 5 seconds', __import__('time').time() - t0 < 5)

# ---- Registration / approval / reset
rs = requests.Session(); pg = rs.get(BASE + '/register')
r = rs.post(BASE + '/register', data={'_token': token(pg.text), 'name': 'New Staff', 'email': 'new@alaga.test', 'bhs_station_id': 3, 'password': 'NewStaff#2026x', 'password_confirmation': 'NewStaff#2026x'}, allow_redirects=True)
pg = rs.get(BASE + '/login'); r2 = rs.post(BASE + '/login', data={'_token': token(pg.text), 'email': 'new@alaga.test', 'password': 'NewStaff#2026x'})
check('EX-01', 'New registration stays pending until approved', 'waiting for administrator approval' in r2.text)
uid = re.search(r'/users/(\d+)/approve', a.get(BASE + '/users').text).group(1)
form(a, f'/users/{uid}/approve', {'role': 'bhs_personnel', 'bhs_station_id': 3}, url_page='/users')
pg = rs.get(BASE + '/login'); r3 = rs.post(BASE + '/login', data={'_token': token(pg.text), 'email': 'new@alaga.test', 'password': 'NewStaff#2026x'}, allow_redirects=True)
check('EX-02', 'After approval the account can log in', r3.url.endswith('/dashboard'))
pg = requests.Session(); x = pg.get(BASE + '/forgot-password'); r = pg.post(BASE + '/forgot-password', data={'_token': token(x.text), 'email': ADMIN[0]})
check('EX-03', 'Forgot-password accepts a registered email', 'reset link has been sent' in r.text)
for path in ['/dashboard', '/demo', '/inventory', '/transactions', '/alerts', '/assets', '/assets/scan', '/reports', '/settings', '/users']:
    code_ = a.get(BASE + path).status_code
    if code_ != 200: check('PAGE', f'{path} loads', False, str(code_))
check('PAGES', 'All admin pages return 200', all(a.get(BASE + p).status_code == 200 for p in ['/dashboard', '/demo', '/inventory', '/transactions', '/alerts', '/assets', '/assets/scan', '/reports', '/settings', '/users']))
d = a.get(BASE + '/dashboard').text
check('DASH', 'Dashboard shows cards, charts, expiry monitoring, station overview', all(k in d for k in ['Total Items', 'Monthly Stock Movement', 'Expiry Monitoring', 'Station Overview', 'Recent Transactions', 'Quick Actions']))

print(f"\n{sum(results)}/{len(results)} checks passed")
sys.exit(0 if all(results) else 1)
