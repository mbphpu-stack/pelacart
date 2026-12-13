<?php
/* «حسابداری پلاک» — ورود و پنل، روی هاست خود دفتر (pelacart.app) */
require __DIR__ . '/lib.php';
if (!plk_cfg()) { header('Location: install.php'); exit; }

$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
// نشست ۳۰ روزه: با بستن اپ (مخصوصاً اپ نصب‌شده روی اندروید) از حساب خارج نشود
$life = 30 * 86400;
$sd = __DIR__ . '/.sess';   // جای اختصاصی فایل‌های نشست، تا پاک‌سازی عمومی هاست آن‌ها را زودتر پاک نکند
if (!is_dir($sd)) @mkdir($sd, 0700);
if (is_dir($sd) && !is_file($sd . '/.htaccess')) @file_put_contents($sd . '/.htaccess', "Require all denied\n");
if (is_dir($sd) && is_writable($sd)) session_save_path($sd);
ini_set('session.gc_maxlifetime', (string) $life);
$ck = ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure];
session_set_cookie_params(['lifetime' => $life] + $ck);
session_name('plk_sess');
session_start();
// هر بار که اپ باز می‌شود، ۳۰ روز از نو حساب شود
if (!empty($_SESSION['ok'])) setcookie(session_name(), session_id(), ['expires' => time() + $life] + $ck);
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

if (isset($_GET['logout'])) { $_SESSION = []; session_destroy(); setcookie(session_name(), '', ['expires' => time() - 3600] + $ck); header('Location: ./'); exit; }

$role = (string) ($_SESSION['role'] ?? '');
$in = !empty($_SESSION['ok']) && isset(PLK_ROLES[$role]);

/* ---------- API ---------- */
if (isset($_GET['api'])) {
  if (!$in) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo '{"ok":false,"error":"login"}'; exit; }
  try {
    if ($_GET['api'] === 'pelak') plk_api();
    elseif ($_GET['api'] === 'pelak_people') plkp_api();
    else { http_response_code(404); echo '{"ok":false}'; }
  } catch (Throwable $ex) {
    http_response_code(500); header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'خطای سرور: ' . $ex->getMessage()], JSON_UNESCAPED_UNICODE);
  }
  exit;
}
if (isset($_GET['export'])) {
  if (!$in) { header('Location: ./'); exit; }
  plk_export_csv((string) $_GET['export']); exit;
}

/* ---------- ورود ---------- */
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SESSION['ok'])) {
  $db = db();
  $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 64); $now = time();
  $db->prepare('DELETE FROM pl_throttle WHERE t < ?')->execute([$now - 900]);
  $st = $db->prepare('SELECT n FROM pl_throttle WHERE ip = ?'); $st->execute([$ip]); $tries = (int) $st->fetchColumn();
  if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) $err = 'صفحه منقضی شده؛ دوباره تلاش کنید.';
  elseif ($tries >= 5) $err = 'به دلیل تلاش‌های ناموفق، ورود تا ۱۵ دقیقه بسته است.';
  else {
    $u = trim((string) ($_POST['u'] ?? '')); $p = (string) ($_POST['p'] ?? '');
    $st = $db->prepare('SELECT * FROM pl_users WHERE u = ? AND active = 1'); $st->execute([$u]); $a = $st->fetch();
    if ($a && password_verify($p, $a['hash'])) {
      $db->prepare('DELETE FROM pl_throttle WHERE ip = ?')->execute([$ip]);
      session_regenerate_id(true);
      $_SESSION['ok'] = 1; $_SESSION['user'] = $a['u']; $_SESSION['role'] = $a['role']; $_SESSION['pname'] = $a['name'];
      header('Location: ./'); exit;
    }
    $db->prepare('INSERT INTO pl_throttle (ip, n, t) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE n = n + 1, t = VALUES(t)')->execute([$ip, $now]);
    usleep(800000);
    $err = 'نام کاربری یا رمز عبور اشتباه است.';
  }
}

/* ---------- پنل ---------- */
if (!empty($_SESSION['ok'])) {
  header('Cache-Control: no-store');
  if (!$in) { $_SESSION = []; header('Location: ./'); exit; }
  $host = $_SERVER['HTTP_HOST'] ?? 'pelacart.app';
  $html = strtr((string) file_get_contents(__DIR__ . '/pelak-acc.html'), [
    '{{CSRF}}' => $e($_SESSION['csrf']), '{{USER}}' => $e($_SESSION['user'] ?? ''), '{{ROLE}}' => $e($role), '{{NAME}}' => $e($_SESSION['pname'] ?? ''),
    'mbplus.studio/panel/' => $host . '/', 'mbplus.studio/panel' => $host, '(mbplus.studio)' => '',
    /* متن‌های پنل: اینجا دیگر Google Sheet در کار نیست */
    'شیت Mehr Invoice' => 'اطلاعات', 'در حال خواندن شیت' => 'در حال خواندن اطلاعات', 'خواندن شیت' => 'خواندن اطلاعات',
    'در شیت ثبت شد' => 'ثبت شد', 'در شیت ذخیره شد' => 'ذخیره شد', 'ثبت در شیت' => 'ثبت', 'در شیت نیست' => 'پیدا نشد',
    'شیت در این فاصله' => 'اطلاعات در این فاصله', 'شیت هنوز' => 'اطلاعات هنوز', 'شیت دوباره' => 'اطلاعات دوباره',
    'جواب Google' => 'جواب سرور', 'شیت' => 'سیستم',
  ]);
  echo $html;
  exit;
}
  /* صفحه‌ی ورود (طراحی جدید: راهنمای نصب روی گوشی + انیمیشن لوگو) */
echo strtr((string) file_get_contents(__DIR__ . '/login.html'), ['{{CSRF}}' => $e($_SESSION['csrf']), '{{ERR}}' => $e($err), '{{ERRCLS}}' => $err ? 'on' : '', '{{USERV}}' => $e($_POST['u'] ?? '')]);
