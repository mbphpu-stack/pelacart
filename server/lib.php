<?php
/* «حسابداری پلاک» روی هاست خودِ دفتر (بدون Google Sheet).
   داده‌ها در MySQL نگه داشته می‌شوند، ولی به همان شکل شیت قبلی (تب، ردیف، ستون)،
   تا پنل (pelak-acc.html) بدون تغییر کار کند: همان درخواست‌های read / set / add_row / delete_row. */

require_once __DIR__ . '/perms.php';

const PLK_TABS = [
  'c' => ['name' => 'قرارداد ها',       'first' => 3, 'cols' => 102, 'key' => 1],
  't' => ['name' => 'تراکنش‌ها',         'first' => 2, 'cols' => 20,  'key' => 0],
  'm' => ['name' => 'مدیران و مشاورین', 'first' => 2, 'cols' => 12,  'key' => 'مدیر'],
];

function plk_cfg() {
  static $c = null;
  if ($c === null) { $f = __DIR__ . '/config.php'; $c = is_file($f) ? (require $f) : null; }
  return $c;
}

function db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $c = plk_cfg();
  if (!$c) throw new RuntimeException('not installed');
  $pdo = new PDO('mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', $c['db_user'], $c['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
  $pdo->exec("SET time_zone = '+03:30'");
  return $pdo;
}

function plk_schema(PDO $db) {
  $db->exec("CREATE TABLE IF NOT EXISTS pl_rows (
      tab CHAR(1) NOT NULL, r INT NOT NULL, v MEDIUMTEXT NOT NULL,
      PRIMARY KEY (tab, r)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $db->exec("CREATE TABLE IF NOT EXISTS pl_users (
      u VARCHAR(64) NOT NULL PRIMARY KEY, name VARCHAR(190) NOT NULL DEFAULT '', role VARCHAR(16) NOT NULL,
      hash VARCHAR(255) NOT NULL, active TINYINT NOT NULL DEFAULT 1, t INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $db->exec("CREATE TABLE IF NOT EXISTS pl_meta (
      k VARCHAR(64) NOT NULL PRIMARY KEY, v MEDIUMTEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $db->exec("CREATE TABLE IF NOT EXISTS pl_log (
      id INT AUTO_INCREMENT PRIMARY KEY, t DATETIME NOT NULL, u VARCHAR(64) NOT NULL DEFAULT '',
      q MEDIUMTEXT NOT NULL, ok TINYINT NOT NULL, err VARCHAR(500) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $db->exec("CREATE TABLE IF NOT EXISTS pl_throttle (
      ip VARCHAR(64) NOT NULL PRIMARY KEY, n INT NOT NULL, t INT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/* ---------- کمک‌ها (همان منطق اسکریپت گوگل) ---------- */
function plk_fa2en($s) { return strtr((string) $s, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']); }
function plk_norm($v) { return trim(preg_replace('/[,٬\s]/u', '', plk_fa2en($v ?? ''))); }
/* مقداری که در خانه نوشته می‌شود: عدد ساده (بدون جداکننده) یا متن، مثل شیت */
function plk_put($v) {
  $s = trim((string) ($v ?? ''));
  if ($s === '') return '';
  $n = plk_norm($s);
  if (preg_match('/^-?\d+(\.\d+)?$/', $n) && !preg_match('/^-?0\d/', $n) && !preg_match('/[\/\-]\d/', ltrim($s, '-'))) {
    return $n;
  }
  return $s;
}

/* همه‌ی ردیف‌های یک تب: آرایه از ردیف ۱ (بدون شکاف) */
function plk_tab_rows(PDO $db, $k) {
  $cols = PLK_TABS[$k]['cols'];
  $st = $db->prepare('SELECT r, v FROM pl_rows WHERE tab = ? ORDER BY r');
  $st->execute([$k]);
  $rows = []; $max = 0;
  foreach ($st as $x) { $rows[(int) $x['r']] = json_decode($x['v'], true) ?: []; $max = max($max, (int) $x['r']); }
  $out = [];
  for ($r = 1; $r <= $max; $r++) {
    $a = $rows[$r] ?? [];
    $row = [];
    for ($i = 0; $i < $cols; $i++) $row[] = isset($a[$i]) ? (string) $a[$i] : '';
    $out[] = $row;
  }
  return $out;
}

function plk_col_of(array $rows, $title) {
  foreach ([1, 0] as $h) { if (!isset($rows[$h])) continue; foreach ($rows[$h] as $i => $x) if (trim((string) $x) === $title) return $i; }
  return -1;
}

function plk_read(PDO $db) {
  $res = ['ok' => true, 'at' => date('c'), 'tabs' => []];
  foreach (PLK_TABS as $k => $T) {
    $v = plk_tab_rows($db, $k);
    $first = $T['first'];
    while (count($v) < $first - 1) $v[] = array_fill(0, $T['cols'], '');
    $res['tabs'][$k] = ['values' => $v, 'formulas' => array_map(fn($r) => array_fill(0, count($r), 0), $v)];
  }
  return $res;
}

function plk_key_col(array $rows, $k) {
  $key = PLK_TABS[$k]['key'];
  if (is_string($key)) { $key = plk_col_of($rows, $key); if ($key < 0) throw new RuntimeException('column not found: ' . PLK_TABS[$k]['key']); }
  return $key;
}

function plk_check_key(array $rows, $k, $row, $key) {
  $T = PLK_TABS[$k];
  if ($row < $T['first'] || $row > count($rows)) throw new RuntimeException('CONFLICT: row ' . $row . ' no longer exists');
  if ($key !== null) { $kc = plk_key_col($rows, $k);
    if (plk_norm($rows[$row - 1][$kc] ?? '') !== plk_norm($key)) throw new RuntimeException('CONFLICT: the data changed (row ' . $row . '); the panel will reload'); }
}

function plk_save_row(PDO $db, $k, $r, array $vals) {
  while ($vals && end($vals) === '') array_pop($vals);
  $st = $db->prepare('REPLACE INTO pl_rows (tab, r, v) VALUES (?, ?, ?)');
  $st->execute([$k, $r, json_encode(array_values($vals), JSON_UNESCAPED_UNICODE)]);
}

function plk_set(PDO $db, array $q) {
  $k = $q['tab']; $rows = plk_tab_rows($db, $k); $row = (int) $q['row'];
  plk_check_key($rows, $k, $row, $q['key'] ?? null);
  $cur = $rows[$row - 1];
  foreach ($q['cells'] as $c) {
    $col = (int) $c['col'];
    if ($col < 0 || $col >= PLK_TABS[$k]['cols']) throw new RuntimeException('bad column');
    if (array_key_exists('old', $c) && $c['old'] !== null && plk_norm($cur[$col] ?? '') !== plk_norm($c['old']))
      throw new RuntimeException('CONFLICT: a cell was changed meanwhile');
    $cur[$col] = plk_put($c['value']);
  }
  plk_save_row($db, $k, $row, $cur);
}

function plk_add_row(PDO $db, array $q) {
  $k = $q['tab']; $T = PLK_TABS[$k]; $rows = plk_tab_rows($db, $k);
  $vals = array_slice(array_values($q['values'] ?? []), 0, $T['cols']);
  $vals = array_pad(array_map(fn($x) => (string) $x, $vals), $T['cols'], '');
  $last = max(count($rows), $T['first'] - 1); $r = $last + 1;
  if ($k === 't' && trim($vals[0]) === '') {
    /* شناسه = کد قرارداد + '-' + شماره‌ی بعدی همان قرارداد، مثل 0508003-04 */
    $tci = plk_col_of($rows, 'کد قرارداد');
    $code = $tci >= 0 ? plk_norm($vals[$tci]) : '';
    if (!preg_match('/^\d{7}$/', $code)) {
      $cr = plk_tab_rows($db, 'c'); $ci = plk_col_of($cr, 'کد قرارداد'); $ni = plk_col_of($cr, 'شماره قرارداد');
      if ($ci >= 0 && $ni >= 0) for ($i = count($cr) - 1; $i >= PLK_TABS['c']['first'] - 1; $i--)
        if (plk_norm($cr[$i][$ni]) === plk_norm($vals[1]) && preg_match('/^\d{7}$/', plk_norm($cr[$i][$ci]))) { $code = plk_norm($cr[$i][$ci]); break; }
    }
    if (preg_match('/^\d{7}$/', $code)) {
      if ($tci >= 0) $vals[$tci] = $code;
      $mx = 0;
      for ($i = $T['first'] - 1; $i < count($rows); $i++) { $id = (string) $rows[$i][0];
        if (strpos($id, $code . '-') === 0) $mx = max($mx, (int) explode('-', $id)[1]); }
      $vals[0] = $code . '-' . str_pad((string) ($mx + 1), 2, '0', STR_PAD_LEFT);
    }
  }
  $code_i = plk_col_of($rows, 'کد قرارداد');
  foreach ($vals as $i => $v) $vals[$i] = ($i === $code_i || ($k === 't' && $i === 0)) ? trim(plk_fa2en($v)) : plk_put($v);
  plk_save_row($db, $k, $r, $vals);
}

function plk_delete_row(PDO $db, array $q) {
  $k = $q['tab']; $rows = plk_tab_rows($db, $k); $row = (int) $q['row'];
  plk_check_key($rows, $k, $row, $q['key'] ?? null);
  $db->prepare('DELETE FROM pl_rows WHERE tab = ? AND r = ?')->execute([$k, $row]);
  $db->prepare('UPDATE pl_rows SET r = r - 1 WHERE tab = ? AND r > ? ORDER BY r')->execute([$k, $row]);
}

/* یک تغییر، با قفل (دو نفر هم‌زمان ذخیره کنند، یکی بعد از دیگری انجام می‌شود) */
function plk_change(array $q, ?array $me = null) {
  $db = db();
  $got = (int) $db->query("SELECT GET_LOCK('pelak_write', 20)")->fetchColumn();
  if ($got !== 1) return ['ok' => false, 'error' => 'سرور مشغول است؛ چند لحظه بعد دوباره امتحان کنید.'];
  try {
    $db->beginTransaction();
    if ($me) plk_authorize($db, $me, $q);
    if ($q['action'] === 'set') plk_set($db, $q);
    elseif ($q['action'] === 'add_row') plk_add_row($db, $q);
    elseif ($q['action'] === 'delete_row') plk_delete_row($db, $q);
    else throw new RuntimeException('unknown action');
    $db->commit();
    return $me ? plk_read_for($db, $me) : plk_read($db);
  } catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    $m = $e->getMessage();
    return ['ok' => false, 'error' => $m, 'conflict' => strpos($m, 'CONFLICT') === 0];
  } finally { $db->query("SELECT RELEASE_LOCK('pelak_write')"); }
}

function plk_meta_get(PDO $db, $k, $def) { $st = $db->prepare('SELECT v FROM pl_meta WHERE k = ?'); $st->execute([$k]); $v = $st->fetchColumn(); $d = $v === false ? null : json_decode($v, true); return $d ?? $def; }
function plk_meta_set(PDO $db, $k, $v) { $db->prepare('REPLACE INTO pl_meta (k, v) VALUES (?, ?)')->execute([$k, json_encode($v, JSON_UNESCAPED_UNICODE)]); }

/* ---------- API پنل (همان قرارداد pelak.php سایت قبلی) ---------- */
function plk_json($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); }

function plk_api() {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $db = db();
  $me = plk_me();
  if ($_SERVER['REQUEST_METHOD'] === 'GET') { $r = plk_read_for($db, $me); $r['officeShares'] = plk_full($me) ? plk_meta_get($db, 'office_shares', new stdClass()) : new stdClass(); $r['me'] = $me + ['name' => (string) ($_SESSION['pname'] ?? '')]; plk_json($r); return; }
  $q = json_decode((string) file_get_contents('php://input'), true);
  if (!is_array($q) || !hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) { plk_json(['ok' => false, 'error' => 'صفحه منقضی شده؛ دوباره وارد شوید.'], 403); return; }
  $act = (string) ($q['action'] ?? '');
  if ($act === 'office_share_save') {
    if (!plk_full($me)) { plk_json(['ok' => false, 'error' => 'شما اجازه‌ی این کار را ندارید.'], 403); return; }
    $contract = preg_replace('/[^0-9]/', '', (string) ($q['contractId'] ?? '')); $shares = $q['shares'] ?? null;
    if ($contract === '' || !is_array($shares) || count($shares) > 4) { plk_json(['ok' => false, 'error' => 'اطلاعات سهم معتبر نیست.'], 400); return; }
    $clean = [];
    foreach ($shares as $x) { if (!is_array($x)) continue; $idx = (int) ($x['managerIndex'] ?? -1); $raw = plk_norm($x['amount'] ?? '');
      if ($idx < 0 || $idx > 3 || ($raw !== '' && (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > 1e15))) { plk_json(['ok' => false, 'error' => 'عدد سهم مدیر معتبر نیست.'], 400); return; }
      $clean[(string) $idx] = ['managerName' => trim(mb_substr((string) ($x['managerName'] ?? ''), 0, 120)), 'amount' => $raw]; }
    $all = (array) plk_meta_get($db, 'office_shares', []); $all[$contract] = $clean; plk_meta_set($db, 'office_shares', $all);
    plk_json(['ok' => true, 'officeShares' => $clean]); return;
  }
  $tab = (string) ($q['tab'] ?? '');
  if (!in_array($act, ['set', 'add_row', 'delete_row'], true) || !isset(PLK_TABS[$tab])) { plk_json(['ok' => false, 'error' => 'درخواست نامعتبر']); return; }
  $clean = ['action' => $act, 'tab' => $tab];
  if (isset($q['row'])) $clean['row'] = (int) $q['row'];
  if (isset($q['key'])) $clean['key'] = mb_substr((string) $q['key'], 0, 40);
  if ($act === 'set') {
    $clean['cells'] = [];
    foreach ((array) ($q['cells'] ?? []) as $x) { if (!is_array($x) || !isset($x['col'])) continue;
      $clean['cells'][] = ['col' => (int) $x['col'], 'value' => mb_substr((string) ($x['value'] ?? ''), 0, 2000), 'old' => isset($x['old']) ? mb_substr((string) $x['old'], 0, 2000) : null]; }
    if (!$clean['cells']) { plk_json(['ok' => false, 'error' => 'تغییری نبود']); return; }
  }
  if ($act === 'add_row') $clean['values'] = array_map(fn($v) => mb_substr((string) $v, 0, 2000), array_slice((array) ($q['values'] ?? []), 0, PLK_TABS[$tab]['cols']));
  $r = plk_change($clean, $me);
  $db->prepare('INSERT INTO pl_log (t, u, q, ok, err) VALUES (NOW(), ?, ?, ?, ?)')->execute([(string) ($_SESSION['user'] ?? ''), json_encode($clean, JSON_UNESCAPED_UNICODE), empty($r['ok']) ? 0 : 1, isset($r['error']) ? mb_substr((string) $r['error'], 0, 500) : null]);
  if (!empty($r['ok'])) { $r['officeShares'] = plk_full($me) ? plk_meta_get($db, 'office_shares', new stdClass()) : new stdClass(); $r['me'] = $me + ['name' => (string) ($_SESSION['pname'] ?? '')]; }
  plk_json($r);
}

/* ---------- حساب‌های کاربری ----------
   مدیر کل: همه‌ی نقش‌ها · مدیر: فقط مشاورین زیرمجموعه‌ی خودش · حسابداری: فقط دیدن فهرست */
function plkp_scope(PDO $db, array $me) {
  if ($me['role'] === 'admin') return ['roles' => array_keys(PLK_ROLES), 'names' => null];
  if ($me['role'] === 'manager') return ['roles' => ['consultant'], 'names' => plk_my_cons(plk_tab_rows($db, 'm'), $me['key'])];
  return ['roles' => [], 'names' => null];
}
function plkp_list(PDO $db, array $me) { $r = []; $sc = plkp_scope($db, $me);
  foreach ($db->query("SELECT u, name, role, active, t FROM pl_users ORDER BY role, name") as $a) {
    if ($me['role'] === 'manager' && ($a['role'] !== 'consultant' || !isset($sc['names'][plk_pkey($a['name'])]))) continue;
    if (!in_array($me['role'], ['admin', 'acc', 'manager'], true)) continue;
    if ($me['role'] === 'acc' && !in_array($a['role'], ['manager', 'consultant'], true)) continue;
    $r[] = ['u' => $a['u'], 'name' => $a['name'], 'role' => $a['role'], 'on' => (bool) $a['active'], 't' => (int) $a['t'], 'me' => $a['u'] === $me['u']]; }
  return $r; }

function plkp_api() {
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  $db = db(); $me = plk_me(); $sc = plkp_scope($db, $me);
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { plk_json(['ok' => true, 'users' => plkp_list($db, $me), 'roles' => $sc['roles']]); return; }
  $q = json_decode((string) file_get_contents('php://input'), true);
  if (!is_array($q) || !hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) { plk_json(['ok' => false, 'error' => 'صفحه منقضی شده؛ دوباره وارد شوید'], 403); return; }
  if (!$sc['roles']) { plk_json(['ok' => false, 'error' => 'شما اجازه‌ی ساخت یا تغییر حساب ندارید.'], 403); return; }
  $u = trim((string) ($q['u'] ?? '')); $act = (string) ($q['action'] ?? '');
  $find = function ($u) use ($db) { $st = $db->prepare('SELECT * FROM pl_users WHERE u = ?'); $st->execute([$u]); return $st->fetch() ?: null; };
  $mayTouch = fn($a) => $a && in_array($a['role'], $sc['roles'], true) && ($sc['names'] === null || isset($sc['names'][plk_pkey($a['name'])]));
  if ($act === 'set') {
    $name = trim((string) ($q['name'] ?? '')); $role = (string) ($q['role'] ?? 'consultant'); $p = (string) ($q['p'] ?? ''); $old = trim((string) ($q['old'] ?? ''));
    if (!in_array($role, $sc['roles'], true)) { plk_json(['ok' => false, 'error' => 'ساخت این نقش برای شما مجاز نیست.']); return; }
    if ($name === '') { plk_json(['ok' => false, 'error' => 'نام شخص خالی است']); return; }
    if ($sc['names'] !== null && !isset($sc['names'][plk_pkey($name)])) { plk_json(['ok' => false, 'error' => '«' . $name . '» در فهرست مشاورین شما نیست؛ اول او را به مشاورین خودتان اضافه کنید.']); return; }
    if (!preg_match('/^[A-Za-z0-9._-]{3,32}$/', $u)) { plk_json(['ok' => false, 'error' => 'نام کاربری فقط حروف انگلیسی، عدد، نقطه، خط تیره؛ ۳ تا ۳۲ حرف']); return; }
    $hit = $find($u); $prev = $old !== '' ? $find($old) : null;
    if ($prev && !$mayTouch($prev)) { plk_json(['ok' => false, 'error' => 'شما اجازه‌ی تغییر این حساب را ندارید.']); return; }
    if ($prev && $prev['u'] === $me['u'] && $role !== $prev['role']) { plk_json(['ok' => false, 'error' => 'نقش حساب خودتان را نمی‌توانید عوض کنید.']); return; }
    if ($hit && (!$prev || strcasecmp($hit['u'], $prev['u']) !== 0)) { plk_json(['ok' => false, 'error' => 'این نام کاربری قبلاً برای «' . $hit['name'] . '» ساخته شده']); return; }
    if (in_array($role, ['manager', 'consultant'], true)) {
      $st = $db->prepare('SELECT u FROM pl_users WHERE name = ? AND role = ? AND u <> ?'); $st->execute([$name, $role, $prev ? $prev['u'] : '']);
      if ($dup = $st->fetchColumn()) { plk_json(['ok' => false, 'error' => '«' . $name . '» از قبل حساب دارد: ' . $dup]); return; } }
    if ((!$prev || $p !== '') && strlen($p) < 6) { plk_json(['ok' => false, 'error' => 'رمز باید حداقل ۶ حرف باشد']); return; }
    $hash = $p !== '' ? password_hash($p, PASSWORD_DEFAULT) : $prev['hash'];
    $db->beginTransaction();
    if ($prev) $db->prepare('DELETE FROM pl_users WHERE u = ?')->execute([$prev['u']]);
    $db->prepare('INSERT INTO pl_users (u, name, role, hash, active, t) VALUES (?, ?, ?, ?, ?, ?)')->execute([$u, $name, $role, $hash, $prev ? (int) $prev['active'] : 1, time()]);
    $db->commit();
    if ($prev && $prev['u'] === $me['u']) { $_SESSION['user'] = $u; $_SESSION['pname'] = $name; }
  } elseif ($act === 'toggle' || $act === 'delete') {
    $a = $find($u); if (!$mayTouch($a)) { plk_json(['ok' => false, 'error' => 'حساب پیدا نشد یا اجازه‌ی تغییرش را ندارید.']); return; }
    if ($a['u'] === $me['u']) { plk_json(['ok' => false, 'error' => 'حساب خودتان را نمی‌توانید غیرفعال یا حذف کنید.']); return; }
    if ($act === 'toggle') $db->prepare('UPDATE pl_users SET active = 1 - active, t = ? WHERE u = ?')->execute([time(), $a['u']]);
    else $db->prepare('DELETE FROM pl_users WHERE u = ?')->execute([$a['u']]);
  } else { plk_json(['ok' => false, 'error' => 'unknown action']); return; }
  plk_json(['ok' => true, 'users' => plkp_list($db, $me), 'roles' => $sc['roles']]);
}

/* ---------- خروجی اکسل (CSV) هر تب ---------- */
function plk_export_csv($k) {
  if (!plk_full(plk_me())) { http_response_code(403); return; }
  if (!isset(PLK_TABS[$k])) { http_response_code(404); return; }
  $rows = plk_tab_rows(db(), $k);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="pelak-' . $k . '-' . date('Y-m-d') . '.csv"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
  foreach ($rows as $r) { while ($r && end($r) === '') array_pop($r); fputcsv($o, $r); }
  fclose($o);
}

/* ---------- ورود دادهٔ خروجی از سایت قبلی ---------- */
function plk_import(PDO $db, array $read) {
  $tabs = $read['tabs'] ?? ($read['read']['tabs'] ?? null);
  if (!is_array($tabs) || !isset($tabs['c'], $tabs['t'])) throw new RuntimeException('فایل خروجی معتبر نیست (تب‌های قرارداد و تراکنش در آن نیست).');
  $db->beginTransaction();
  try {
    $db->exec('DELETE FROM pl_rows');
    $n = [];
    foreach (PLK_TABS as $k => $T) {
      $vals = $tabs[$k]['values'] ?? []; $n[$k] = 0;
      foreach ($vals as $i => $row) {
        $row = array_map(fn($x) => (string) ($x ?? ''), array_slice((array) $row, 0, $T['cols']));
        if ($i >= $T['first'] - 1 && !array_filter($row, fn($x) => trim($x) !== '')) continue;   // ردیف خالی
        plk_save_row($db, $k, ++$n[$k], $row);
      }
      $n[$k] = max(0, $n[$k] - ($T['first'] - 1));
    }
    if (isset($read['officeShares']) && is_array($read['officeShares'])) plk_meta_set($db, 'office_shares', $read['officeShares']);
    if (isset($read['people']['users']) && is_array($read['people']['users'])) {
      $ins = $db->prepare('REPLACE INTO pl_users (u, name, role, hash, active, t) VALUES (?, ?, ?, ?, ?, ?)');
      foreach ($read['people']['users'] as $u => $a) { if (!is_array($a) || empty($a['hash'])) continue;
        $ins->execute([(string) $u, (string) ($a['name'] ?? ''), ($a['role'] ?? '') === 'manager' ? 'manager' : 'consultant', (string) $a['hash'], empty($a['on']) ? 0 : 1, (int) ($a['t'] ?? time())]); }
    }
    $db->commit();
    return $n;
  } catch (Throwable $e) { $db->rollBack(); throw $e; }
}
