<?php
/* نقش‌ها و دسترسی‌ها — همه‌ی کنترل‌ها روی سرور انجام می‌شود (پنل فقط دکمه‌ها را پنهان می‌کند).
   admin = مدیر کل · acc = حسابداری · sec = منشی · manager = مدیر · consultant = مشاور
   برای حفظ شماره‌ی ردیف‌ها، ردیف‌هایی که کاربر اجازه‌ی دیدنشان را ندارد خالی فرستاده می‌شوند. */

const PLK_ROLES = ['admin' => 'مدیر کل', 'acc' => 'حسابداری', 'sec' => 'منشی', 'manager' => 'مدیر', 'consultant' => 'مشاور'];
const PLK_PENDING = 'نیاز به بررسی';
/* ستون‌های شیت (چیدمان واقعی؛ کد قرارداد در ستون B) */
const PC_MGR = [17, 18, 19, 20];                 // مدیر A..D
const PC_MONEY = [9, 11, 12, 13, 14, 15, 16, 81, 82, 83, 84, 85];   // کمیسیون‌ها، هزینه کد، کل، خالص، سهم مشاورین، سهم دفتر، تقسیم سهم دفتر
const PT_SLOT = 3, PT_BEN = 4, PT_FROM = 5, PT_TO = 6, PT_REV = 14, PT_BY = 15, PT_CODE = 19;

function plk_pkey($s) {
  $s = str_replace(['ي', 'ك'], ['ی', 'ک'], (string) $s);
  $s = preg_replace('/^\s*(آقای|اقای|آقا|خانم|خ)\s+/u', '', $s);
  return trim(preg_replace('/\s+/u', ' ', $s));
}
function plk_slot_cols() { $o = []; for ($g = 0; $g < 4; $g++) for ($j = 0; $j < 5; $j++) $o[chr(65 + $g) . ($j + 1)] = 21 + 15 * $g + 3 * $j; return $o; }

function plk_me() {
  return ['u' => (string) ($_SESSION['user'] ?? ''), 'role' => (string) ($_SESSION['role'] ?? ''), 'key' => plk_pkey($_SESSION['pname'] ?? '')];
}
function plk_full(array $me) { return in_array($me['role'], ['admin', 'acc'], true); }

/* مشاورین زیرمجموعه‌ی یک مدیر (از تب «مدیران و مشاورین») */
function plk_my_cons(array $m, $mgrKey) {
  $mc = plk_col_of($m, 'مدیر'); $cc = plk_col_of($m, 'مشاور'); $o = [];
  if ($mc < 0 || $cc < 0) return $o;
  for ($i = 1; $i < count($m); $i++) if (plk_pkey($m[$i][$mc] ?? '') === $mgrKey && trim($m[$i][$cc] ?? '') !== '') $o[plk_pkey($m[$i][$cc])] = 1;
  return $o;
}

/* کدام قراردادها برای این کاربر مجاز است: [کد => شماره‌ی جایگاه‌های خودِ مشاور] */
function plk_allowed(array $me, array $c, array $m) {
  $ok = []; $first = PLK_TABS['c']['first'];
  $cons = $me['role'] === 'manager' ? plk_my_cons($m, $me['key']) : [];
  for ($i = $first - 1; $i < count($c); $i++) {
    $r = $c[$i]; $code = plk_norm($r[1] ?? ''); if ($code === '') continue;
    $mine = [];
    foreach (plk_slot_cols() as $s => $col) { $k = plk_pkey($r[$col] ?? ''); if ($k === '') continue;
      if ($me['role'] === 'consultant' && $k === $me['key']) $mine[] = $s;
      if ($me['role'] === 'manager' && isset($cons[$k])) $mine[] = $s; }
    $isMgr = $me['role'] === 'manager' && in_array($me['key'], array_map(fn($x) => plk_pkey($r[$x] ?? ''), PC_MGR), true);
    if ($mine || $isMgr) $ok[$code] = $mine;
  }
  return $ok;
}
function plk_tx_code(array $r) { $c = plk_norm($r[PT_CODE] ?? ''); if (preg_match('/^\d{7}$/', $c)) return $c; $id = (string) ($r[0] ?? ''); return preg_match('/^(\d{7})-/', $id, $mm) ? $mm[1] : ''; }

/* خواندن، بسته به نقش */
function plk_read_for(PDO $db, array $me) {
  $res = plk_read($db);
  if (plk_full($me)) return $res;
  $T = &$res['tabs'];
  $blank = fn($row) => array_fill(0, count($row), '');
  if ($me['role'] === 'sec') {   // منشی: همه‌ی قراردادها (برای ثبت و ویرایش)، بدون تراکنش
    for ($i = PLK_TABS['t']['first'] - 1; $i < count($T['t']['values']); $i++) $T['t']['values'][$i] = $blank($T['t']['values'][$i]);
    return $res;
  }
  $m = $T['m']['values']; $ok = plk_allowed($me, $T['c']['values'], $m);
  // قراردادها
  for ($i = PLK_TABS['c']['first'] - 1; $i < count($T['c']['values']); $i++) {
    $r = $T['c']['values'][$i]; $code = plk_norm($r[1] ?? '');
    if (!isset($ok[$code])) { $T['c']['values'][$i] = $blank($r); continue; }
    if ($me['role'] === 'consultant') {   // مشاور فقط سهم خودش را می‌بیند
      foreach (PC_MONEY as $col) $r[$col] = '';
      foreach (plk_slot_cols() as $s => $col) if (!in_array($s, $ok[$code], true)) { $r[$col + 1] = ''; $r[$col + 2] = ''; }
      $T['c']['values'][$i] = $r;
    }
  }
  // تراکنش‌ها
  $tv = &$T['t']['values'];
  for ($i = PLK_TABS['t']['first'] - 1; $i < count($tv); $i++) {
    $r = $tv[$i]; $code = plk_tx_code($r);
    $see = isset($ok[$code]);
    if ($see && $me['role'] === 'consultant')
      $see = in_array(trim($r[PT_SLOT] ?? ''), $ok[$code], true) || plk_pkey($r[PT_BEN] ?? '') === $me['key'] || trim($r[PT_BY] ?? '') === $me['u'];
    if (!$see) $tv[$i] = $blank($r);
  }
  // مدیران و مشاورین: فقط ردیف‌های خودش
  $mc = plk_col_of($m, 'مدیر'); $cc = plk_col_of($m, 'مشاور');
  for ($i = 1; $i < count($T['m']['values']); $i++) { $r = $T['m']['values'][$i];
    $mine = $me['role'] === 'manager' ? ($mc >= 0 && plk_pkey($r[$mc] ?? '') === $me['key']) : ($cc >= 0 && plk_pkey($r[$cc] ?? '') === $me['key']);
    if (!$mine) $T['m']['values'][$i] = $blank($r); }
  return $res;
}

/* آیا این کاربر می‌تواند این تغییر را بدهد؟ در صورت لزوم درخواست را اصلاح می‌کند (مثلاً وضعیت بررسی) */
function plk_authorize(PDO $db, array $me, array &$q) {
  if (plk_full($me)) {
    if ($q['tab'] === 't' && $q['action'] === 'add_row') { $q['values'] = array_pad($q['values'], PLK_TABS['t']['cols'], '');
      if (trim($q['values'][PT_REV]) === '' || trim($q['values'][PT_REV]) === PLK_PENDING) $q['values'][PT_REV] = 'ثبت شده';
      if (trim($q['values'][PT_BY]) === '') $q['values'][PT_BY] = $me['u']; }
    return;
  }
  $deny = function () { throw new RuntimeException('شما اجازه‌ی این کار را ندارید.'); };
  $role = $me['role']; $tab = $q['tab']; $act = $q['action'];
  if ($role === 'sec') { if ($tab !== 'c' || $act === 'delete_row') $deny(); return; }
  if (!in_array($role, ['manager', 'consultant'], true)) $deny();
  $rows = plk_tab_rows($db, $tab);
  if ($tab === 'c') $deny();                                   // مدیر و مشاور قرارداد را ویرایش نمی‌کنند
  if ($tab === 'm') {                                          // مدیر: فقط مشاورین خودش
    if ($role !== 'manager') $deny();
    $mc = plk_col_of($rows, 'مدیر'); if ($mc < 0) $deny();
    if ($act === 'add_row') { $q['values'] = array_pad($q['values'], PLK_TABS['m']['cols'], ''); if (plk_pkey($q['values'][$mc]) !== $me['key']) $deny(); return; }
    $r = $rows[(int) $q['row'] - 1] ?? null; if (!$r || plk_pkey($r[$mc] ?? '') !== $me['key']) $deny();
    if ($act === 'set') foreach ($q['cells'] as $c) if ((int) $c['col'] === $mc && plk_pkey($c['value']) !== $me['key']) $deny();
    return;
  }
  // تراکنش‌ها
  $ok = plk_allowed($me, plk_tab_rows($db, 'c'), plk_tab_rows($db, 'm'));
  if ($act === 'add_row') {
    $v = array_pad($q['values'], PLK_TABS['t']['cols'], '');
    $code = plk_tx_code($v);
    if ($code === '' || !isset($ok[$code])) $deny();
    $v[PT_REV] = PLK_PENDING; $v[PT_BY] = $me['u']; $q['values'] = $v; return;
  }
  $r = $rows[(int) $q['row'] - 1] ?? null;
  if (!$r || !isset($ok[plk_tx_code($r)])) $deny();
  if (trim($r[PT_BY] ?? '') !== $me['u'] || trim($r[PT_REV] ?? '') !== PLK_PENDING)
    throw new RuntimeException('فقط تراکنشی را که خودتان ثبت کرده‌اید و هنوز تأیید نشده، می‌توانید تغییر دهید.');
  if ($act === 'set') foreach ($q['cells'] as $c) { $col = (int) $c['col'];
    if (in_array($col, [0, PT_REV, PT_BY], true)) $deny();
    if ($col === PT_CODE && !isset($ok[plk_norm($c['value'])])) $deny(); }
}
