<?php
/* داده‌ی آزمایشی برای کار روی ظاهر پنل: ۲۰ تا ۳۰ قرارداد در هر کدام از ماه‌های مهر، آبان و آذر ۱۴۰۵،
   با تراکنش‌ها، مدیران و مشاورین. همه‌ی ردیف‌های ساختگی در pl_meta('demo') ثبت می‌شوند تا با یک دکمه پاک شوند.
   فقط مدیر کل. */

const DEMO_TEAMS = [
  'نادری' => ['تبریزی', 'نیکنام', 'شیردوست', 'قربانی'],
  'سهیل مرادی' => ['مقدم', 'محبی', 'شرفی'],
  'کبیری' => ['زارعی', 'حیدرپور', 'مهران'],
  'ابراهیم‌پور' => ['لطفی', 'صادقی', 'رحمانی', 'کاظمی'],
  'غلامی' => ['احمدی', 'فراهانی', 'نوری'],
];
const DEMO_PEOPLE = ['مرتضوی', 'صالحی', 'حبیبی‌نژاد', 'لشگری', 'رضایی', 'کریمی', 'جعفری', 'موسوی', 'حسینی', 'اکبری', 'یزدانی', 'نجفی', 'طاهری', 'بهرامی', 'سلیمانی', 'عباسی', 'امیری', 'رستمی', 'شریفی', 'وحیدی', 'قاسمی', 'فتحی', 'ملکی', 'نصیری', 'باقری', 'کرمانی', 'شجاعی', 'اصفهانی'];
const DEMO_STREETS = ['ولنجک، خیابان یکم', 'زعفرانیه، کوچه‌ی مقدس', 'سعادت‌آباد، بلوار پاک‌نژاد', 'پونک، خیابان سردار جنگل', 'نیاوران، کوچه‌ی کامرانیه', 'جردن، کوچه‌ی سپیدار', 'شهرک غرب، خیابان هرمزان', 'تجریش، خیابان دربند', 'یوسف‌آباد، خیابان ابن‌سینا', 'ونک، خیابان ملاصدرا'];

function demo_status(PDO $db) { $d = plk_meta_get($db, 'demo', null); return ['on' => is_array($d), 'contracts' => is_array($d) ? count($d['codes'] ?? []) : 0]; }

function demo_seed(PDO $db) {
  if (plk_meta_get($db, 'demo', null)) throw new RuntimeException('داده‌ی آزمایشی از قبل اضافه شده است.');
  mt_srand(1405);
  $pick = fn(array $a) => $a[mt_rand(0, count($a) - 1)];
  $c = plk_tab_rows($db, 'c'); $t = plk_tab_rows($db, 't'); $m = plk_tab_rows($db, 'm');
  $C = PLK_TABS['c']['cols']; $TC = PLK_TABS['t']['cols'];
  $codes = []; $taken = [];
  for ($i = PLK_TABS['c']['first'] - 1; $i < count($c); $i++) $taken[plk_norm($c[$i][1] ?? '')] = 1;
  $nextT = count($t) + 1; $nextC = count($c) + 1;
  $TEAMS = [];   // قراردادهای آزمایشی با همان مدیران و مشاورین واقعی دفتر ساخته می‌شوند
  $mc0 = plk_col_of($m, 'مدیر'); $cc0 = plk_col_of($m, 'مشاور');
  if ($mc0 >= 0 && $cc0 >= 0) for ($i = 1; $i < count($m); $i++) { $mg_ = trim($m[$i][$mc0] ?? ''); $cn_ = trim($m[$i][$cc0] ?? ''); if ($mg_ !== '' && $cn_ !== '') $TEAMS[$mg_][] = $cn_; }
  if (!$TEAMS) $TEAMS = DEMO_TEAMS;
  $mgrs = array_keys($TEAMS);
  foreach ([7 => [0.9, 30], 8 => [0.5, 30], 9 => [0.08, 22]] as $mon => [$doneP, $maxDay]) {
    $cnt = mt_rand(20, 30);
    for ($k = 1; $k <= $cnt; $k++) {
      $seq = $k; while (isset($taken[sprintf('05%02d%03d', $mon, $seq)])) $seq += 100;
      $code = sprintf('05%02d%03d', $mon, $seq); $taken[$code] = 1; $codes[] = $code;
      $day = mt_rand(1, $mon === 9 ? 20 : 30); $date = sprintf('1405/%02d/%02d', $mon, $day);
      $rent = mt_rand(1, 100) <= 30;
      $sale = $rent ? 0 : mt_rand(40, 900) * 100000000;                 // ۴ تا ۹۰ میلیارد ریال
      $rahn = $rent ? mt_rand(5, 120) * 100000000 : 0; $ejare = $rent ? mt_rand(2, 40) * 10000000 : 0;
      $sc = $rent ? round(($rahn * 0.0025 + $ejare * 0.25) / 1e6) * 1e6 : round($sale * 0.01 / 1e6) * 1e6;
      $bc = $rent ? $sc : round($sale * 0.008 / 1e6) * 1e6;
      $codeFee = $rent ? round(($rahn * 0.0005 + $ejare * 0.025) / 1e4) * 1e4 : round($sale * 0.0005 / 1e4) * 1e4;
      $total = $sc + $bc; $net = $total - $codeFee; $cs = $net / 2; $off = $net / 2;
      $fskh = mt_rand(1, 100) <= 4; $done = !$fskh && mt_rand(1, 100) <= $doneP * 100;
      $mg = $pick($mgrs); $team = $TEAMS[$mg]; $a = $pick($team); $b = mt_rand(0, 1) ? $pick(array_values(array_diff($team, [$a]))) : null;
      $shares = $b ? [[$a, 60, round($cs * 0.6)], [$b, 40, $cs - round($cs * 0.6)]] : [[$a, 100, $cs]];
      $seller = $pick(DEMO_PEOPLE); $buyer = $pick(array_values(array_diff(DEMO_PEOPLE, [$seller])));
      $r = array_fill(0, $C, '');
      $r[0] = $fskh ? 'فسخ' : ($done ? 'تسویه کامل' : 'تسویه نشده'); $r[1] = $code; $r[2] = (string) $seq; $r[3] = $date; $r[4] = $rent ? 'اجاره' : 'فروش';
      $r[5] = $sale ?: ''; $r[6] = $rahn ?: ''; $r[7] = $ejare ?: ''; $r[8] = $seller; $r[9] = $sc; $r[10] = $buyer; $r[11] = $bc;
      $r[12] = $codeFee; $r[13] = $total; $r[14] = $net; $r[15] = $cs; $r[16] = $off; $r[17] = $mg;
      foreach ($shares as $j => [$nm, $pct, $sh]) { $col = 21 + 3 * $j; $r[$col] = $nm; $r[$col + 1] = (string) $pct; $r[$col + 2] = $sh; }
      // مشخصات ملک و طرفین
      $r[87] = (string) mt_rand(55, 320); $r[88] = implode('، ', array_slice(['پارکینگ', 'انباری', 'آسانسور', 'بالکن'], 0, mt_rand(1, 4)));
      $r[89] = (string) mt_rand(0, 25); $fl = mt_rand(2, 12); $r[91] = (string) $fl; $r[90] = (string) mt_rand(1, $fl); $r[92] = (string) ($fl * mt_rand(1, 4));
      $r[93] = $pick(['سنگ', 'کامپوزیت', 'آجر نما', 'سنگ و شیشه']); $r[94] = $pick(['تک‌برگ سبز', 'تک‌برگ سبز', 'تک‌برگ زرد', 'دفترچه‌ای']);
      $r[95] = 'تهران، ' . $pick(DEMO_STREETS) . '، پلاک ' . mt_rand(2, 90); $r[96] = $mg;
      $r[97] = $rent ? '' : round($sale * (1 + mt_rand(3, 12) / 100) / 1e8) * 1e8;
      $r[98] = $pick(['دیوار', 'معرفی', 'تابلو', 'مراجعه‌ی حضوری']); $r[99] = $pick(['دیوار', 'معرفی', 'تابلو', 'مراجعه‌ی حضوری']);
      $r[100] = '0912' . mt_rand(1000000, 9999999); $r[101] = '0935' . mt_rand(1000000, 9999999);
      plk_save_row($db, 'c', $nextC++, array_map('strval', $r));
      if ($fskh) continue;
      // تراکنش‌ها
      $n = 0; $tx = function ($kind, $from, $to, $amt, $d, $slot = '', $ben = '', $rev = 'ثبت شده', $by = 'Ramin.Hadi') use ($db, $code, $seq, $TC, &$n, &$nextT) {
        $v = array_fill(0, $TC, ''); $v[0] = $code . '-' . str_pad((string) ++$n, 2, '0', STR_PAD_LEFT); $v[1] = (string) $seq; $v[2] = $kind; $v[3] = $slot; $v[4] = $ben;
        $v[5] = $from; $v[6] = $to; $v[7] = (string) $amt; $v[9] = mt_rand(0, 1) ? 'واریز' : 'چک'; $v[10] = $d; $v[14] = $rev; $v[15] = $by; $v[19] = $code;
        plk_save_row($db, 't', $nextT++, $v); };
      $tdate = fn($plus) => sprintf('1405/%02d/%02d', $mon, min($maxDay, $day + $plus));
      $paidIn = $done || mt_rand(1, 100) <= 55;
      if ($paidIn) { $tx('کمیسیون فروشنده', $seller, 'دفتر', $sc, $tdate(mt_rand(0, 3))); $tx('کمیسیون خریدار', $buyer, 'دفتر', $bc, $tdate(mt_rand(0, 4))); }
      elseif (mt_rand(0, 1)) $tx('کمیسیون فروشنده', $seller, 'دفتر', $sc, $tdate(1));
      foreach ($shares as $j => [$nm, $pct, $sh]) {
        $slot = 'A' . ($j + 1);
        if ($done) $tx('پرداخت به مشاور', 'دفتر', $nm, $sh, $tdate(mt_rand(3, 8)), $slot, $nm);
        elseif ($paidIn && mt_rand(1, 100) <= 40) $tx('پرداخت به مشاور', 'دفتر', $nm, round($sh / 2 / 1e6) * 1e6, $tdate(5), $slot, $nm);
      }
      // چند تراکنش منتظر تأیید (ثبت‌شده توسط مشاور یا مدیر) در ماه جاری
      if ($mon === 9 && !$done && mt_rand(1, 100) <= 45)
        $tx(mt_rand(0, 1) ? 'کمیسیون خریدار' : 'کمیسیون فروشنده', mt_rand(0, 1) ? $buyer : $seller, 'دفتر', round($total / 2 / 1e6) * 1e6, $tdate(2), '', '', PLK_PENDING, mt_rand(0, 1) ? $mg : $a);
    }
  }
  // مدیران و مشاورین
  $mc = plk_col_of($m, 'مدیر'); $cc = plk_col_of($m, 'مشاور'); $sc_ = plk_col_of($m, 'وضعیت'); $nc = plk_col_of($m, 'یادداشت');
  $have = []; for ($i = 1; $i < count($m); $i++) $have[plk_pkey($m[$i][$mc] ?? '') . '|' . plk_pkey($m[$i][$cc] ?? '')] = 1;
  $nextM = count($m) + 1; $mrows = 0; $pairs = [];
  if ($mc >= 0 && $cc >= 0 && $TEAMS === DEMO_TEAMS) foreach (DEMO_TEAMS as $mg => $cons) foreach ($cons as $cn) {
    if (isset($have[$mg . '|' . $cn])) continue;
    $v = array_fill(0, max($mc, $cc, $sc_, $nc) + 1, ''); $v[$mc] = $mg; $v[$cc] = $cn; if ($sc_ >= 0) $v[$sc_] = 'فعال';     plk_save_row($db, 'm', $nextM++, $v); $mrows++; $pairs[] = $mg . '|' . $cn;
  }
  plk_meta_set($db, 'demo', ['codes' => $codes, 'roster' => $pairs, 'at' => date('c')]);
  return ['contracts' => count($codes), 'roster' => $mrows];
}

function demo_clear(PDO $db) {
  $d = plk_meta_get($db, 'demo', null);
  if (!is_array($d)) throw new RuntimeException('داده‌ی آزمایشی‌ای برای پاک کردن نیست.');
  $codes = array_flip($d['codes'] ?? []);
  $rewrite = function ($k, callable $keep) use ($db) {
    $rows = plk_tab_rows($db, $k); $first = PLK_TABS[$k]['first']; $out = []; $gone = 0;
    foreach ($rows as $i => $r) { if ($i < $first - 1 || $keep($r)) $out[] = $r; else $gone++; }
    $db->prepare('DELETE FROM pl_rows WHERE tab = ?')->execute([$k]);
    foreach ($out as $i => $r) plk_save_row($db, $k, $i + 1, $r);
    return $gone; };
  $nc = $rewrite('c', fn($r) => !isset($codes[plk_norm($r[1] ?? '')]));
  $nt = $rewrite('t', fn($r) => !isset($codes[plk_tx_code($r)]));
  $m = plk_tab_rows($db, 'm'); $mc = plk_col_of($m, 'مدیر'); $cc = plk_col_of($m, 'مشاور'); $pairs = array_flip($d['roster'] ?? []);
  $nm = ($mc < 0 || $cc < 0) ? 0 : $rewrite('m', fn($r) => !isset($pairs[plk_pkey($r[$mc] ?? '') . '|' . plk_pkey($r[$cc] ?? '')]));
  $db->prepare('DELETE FROM pl_meta WHERE k = ?')->execute(['demo']);
  return ['contracts' => $nc, 'transactions' => $nt, 'roster' => $nm];
}

/* فهرست واقعی مدیران و مشاورین (roster_seed.php) — دائمی، با «پاک کردن داده‌ی آزمایشی» پاک نمی‌شود */
function roster_import(PDO $db) {
  $m = plk_tab_rows($db, 'm'); $mc = plk_col_of($m, 'مدیر'); $cc = plk_col_of($m, 'مشاور'); $tc = plk_col_of($m, 'عنوان'); $sc = plk_col_of($m, 'وضعیت');
  if ($mc < 0 || $cc < 0) throw new RuntimeException('ستون‌های مدیر/مشاور پیدا نشد');
  $have = []; for ($i = 1; $i < count($m); $i++) $have[plk_pkey($m[$i][$mc] ?? '') . '|' . plk_pkey($m[$i][$cc] ?? '')] = 1;
  $n = count($m) + 1; $added = 0;
  foreach ((require __DIR__ . '/roster_seed.php') as [$mg, $title, $cn]) {
    if (isset($have[plk_pkey($mg) . '|' . plk_pkey($cn)])) continue;
    $v = array_fill(0, max($mc, $cc, $tc, $sc) + 1, ''); $v[$mc] = $mg; $v[$cc] = $cn; if ($tc >= 0) $v[$tc] = $title; if ($sc >= 0) $v[$sc] = 'فعال';
    plk_save_row($db, 'm', $n++, $v); $added++;
  }
  return ['roster_added' => $added];
}
/* اجرا فقط از deploy.php (ربات GitHub، با توکن امضاشده): task = seed_demo | clear_demo */
function demo_task(string $task) {
  $db = db();
  $got = (int) $db->query("SELECT GET_LOCK('pelak_write', 20)")->fetchColumn();
  if ($got !== 1) return ['ok' => false, 'error' => 'busy'];
  try {
    $db->beginTransaction();
    if ($task === 'clear_demo') $r = demo_clear($db);
    elseif ($task === 'import_roster') $r = roster_import($db);
    elseif ($task === 'load_dataset') $r = dataset_load($db);
    elseif ($task === 'reseed_demo') { $r = ['cleared' => plk_meta_get($db, 'demo', null) ? demo_clear($db) : null, 'roster' => roster_import($db)]; $r['seeded'] = demo_seed($db); }
    else $r = demo_seed($db);
    $db->commit();
    return ['ok' => true, 'done' => $r] + demo_status($db);
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); return ['ok' => false, 'error' => $e->getMessage()]; }
  finally { $db->query("SELECT RELEASE_LOCK('pelak_write')"); }
}

/* داده‌ی آزمایشی کامل: مهر واقعی (دائمی) + آبان و آذر ساختگی (قابل پاک شدن) از dataset.json */
function dataset_load(PDO $db) {
  $D = json_decode((string) file_get_contents(__DIR__ . '/dataset.json'), true);
  if (!is_array($D)) throw new RuntimeException('dataset.json خوانده نشد');
  $cleared = plk_meta_get($db, 'demo', null) ? demo_clear($db) : null;
  $c = plk_tab_rows($db, 'c'); $t = plk_tab_rows($db, 't');
  $have = []; for ($i = PLK_TABS['c']['first'] - 1; $i < count($c); $i++) $have[plk_norm($c[$i][1] ?? '')] = 1;
  $nc = count($c) + 1; $nt = count($t) + 1; $add = ['mehr' => 0, 'gen' => 0, 'tx' => 0]; $codes = [];
  foreach (['mehr', 'gen'] as $part) {
    $ok = [];
    foreach ($D[$part]['c'] as $r) { $k = plk_norm($r[1] ?? ''); if ($k === '' || isset($have[$k])) continue;
      $have[$k] = 1; $ok[$k] = 1; plk_save_row($db, 'c', $nc++, array_map('strval', $r)); $add[$part]++; if ($part === 'gen') $codes[] = $k; }
    foreach ($D[$part]['t'] as $r) { if (!isset($ok[plk_norm($r[19] ?? '')])) continue; plk_save_row($db, 't', $nt++, array_map('strval', $r)); $add['tx']++; }
  }
  plk_meta_set($db, 'demo', ['codes' => $codes, 'roster' => [], 'at' => date('c')]);
  return ['cleared' => $cleared, 'added' => $add];
}
