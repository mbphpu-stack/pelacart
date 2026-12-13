<?php
/* «حسابداری پلاک» — نصب یک‌باره: اتصال به دیتابیس، ساخت جدول‌ها، ورود اطلاعات خروجی از سایت قبلی.
   بعد از نصب، این صفحه خودش قفل می‌شود (config.php ساخته شده). */
require __DIR__ . '/lib.php';
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
const INSTALL_KEY = '{{INSTALL_KEY}}';

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$done = is_file(__DIR__ . '/config.php');
$msg = ''; $ok = false;

if (!$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (!hash_equals(INSTALL_KEY, trim((string) ($_POST['key'] ?? '')))) throw new RuntimeException('کلید نصب درست نیست.');
    $c = ['db_host' => trim($_POST['db_host'] ?? '') ?: 'localhost', 'db_name' => trim($_POST['db_name'] ?? ''), 'db_user' => trim($_POST['db_user'] ?? ''), 'db_pass' => (string) ($_POST['db_pass'] ?? '')];
    if ($c['db_name'] === '' || $c['db_user'] === '') throw new RuntimeException('نام دیتابیس و نام کاربری دیتابیس را بنویسید.');
    $an = trim((string) ($_POST['a_name'] ?? '')); $au = trim((string) ($_POST['a_user'] ?? '')); $ap = (string) ($_POST['a_pass'] ?? '');
    if ($an === '') throw new RuntimeException('نام مدیر کل را بنویسید.');
    if (!preg_match('/^[A-Za-z0-9._-]{3,32}$/', $au)) throw new RuntimeException('نام کاربری مدیر کل: فقط حروف انگلیسی، عدد، نقطه یا خط تیره (۳ تا ۳۲ حرف).');
    if (strlen($ap) < 8) throw new RuntimeException('رمز مدیر کل باید حداقل ۸ حرف باشد.');
    if ($ap !== (string) ($_POST['a_pass2'] ?? '')) throw new RuntimeException('تکرار رمز با خود رمز یکی نیست.');
    $data = ['tabs' => array_map(fn($rows) => ['values' => $rows], json_decode((string) file_get_contents(__DIR__ . '/headers.json'), true))];
    $db = new PDO('mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    plk_schema($db);
    $n = plk_import($db, $data);
    $db->prepare("REPLACE INTO pl_users (u, name, role, hash, active, t) VALUES (?, ?, 'admin', ?, 1, ?)")->execute([$au, $an, password_hash($ap, PASSWORD_DEFAULT), time()]);
    plk_meta_set($db, 'installed', ['t' => date('c'), 'counts' => $n]);
    $cfg = "<?php\n/* ساخته‌شده توسط install.php — " . date('Y-m-d H:i') . " */\nreturn " . var_export($c, true) . ";\n";
    if (file_put_contents(__DIR__ . '/config.php', $cfg, LOCK_EX) === false) throw new RuntimeException('نوشتن config.php ممکن نشد؛ دسترسی نوشتن پوشه را بررسی کنید.');
    @chmod(__DIR__ . '/config.php', 0600);
    $ok = true; $done = true;
    $msg = 'نصب انجام شد. با نام کاربری «' . $au . '» به‌عنوان مدیر کل وارد شوید و حساب بقیه را از بخش «کاربران» بسازید.';
  } catch (Throwable $ex) {
    $m = $ex->getMessage();
    if ($ex instanceof PDOException) $m = 'اتصال به دیتابیس ناموفق بود: ' . $m;
    $msg = $m;
  }
}
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>نصب · حسابداری پلاک</title>
<style>
@font-face{font-family:Vazirmatn;src:url(assets/Vazirmatn-Regular.woff2) format("woff2");font-weight:300 500}
@font-face{font-family:Vazirmatn;src:url(assets/Vazirmatn-Bold.woff2) format("woff2");font-weight:600 900}
*{box-sizing:border-box;margin:0}
body{font-family:Vazirmatn,Tahoma,sans-serif;background:#f3eee0;color:#0d1321;display:grid;place-items:center;min-height:100vh;padding:24px}
.card{width:min(460px,100%);background:#fffdf7;border:1px solid #e2d9c0;border-radius:20px;padding:26px 22px}
h1{font-size:19px;margin-bottom:4px}.sub{color:#6a7a8e;font-size:13px;margin-bottom:18px;line-height:1.8}
label{display:block;font-size:12.5px;font-weight:600;color:#6a7a8e;margin:0 0 5px}
input{width:100%;font:500 14px Vazirmatn,Tahoma,sans-serif;padding:10px 12px;border-radius:10px;border:1px solid #e2d9c0;background:#fff;margin-bottom:12px;direction:ltr;text-align:left}
button,a.b{display:block;text-align:center;text-decoration:none;width:100%;font:700 15px Vazirmatn,Tahoma,sans-serif;padding:12px;border:0;border-radius:12px;background:#1d2d44;color:#f0ebd8;cursor:pointer;margin-top:6px}
.msg{padding:10px 12px;border-radius:10px;font-size:13.5px;line-height:1.8;margin-bottom:14px}.bad{background:#fde7e5;color:#8c1d18}.good{background:#e4f2e6;color:#1d5c2a}
</style>
</head>
<body>
<?php if ($done): ?>
<div class="card">
  <h1>نصب انجام شده است</h1>
  <?php if ($msg): ?><p class="msg good"><?= $e($msg) ?></p><?php endif; ?>
  <p class="sub">پنل آماده است. برای امنیت بیشتر، فایل install.php را از روی هاست پاک کنید.</p>
  <a class="b" href="./">ورود به پنل</a>
</div>
<?php else: ?>
<form class="card" method="post">
  <h1>نصب حسابداری پلاک</h1>
  <p class="sub">اطلاعات دیتابیسی را که در cPanel ساخته‌اید بنویسید و برای مدیر کل یک حساب بسازید. پنل خالی شروع می‌شود.</p>
  <?php if ($msg): ?><p class="msg bad"><?= $e($msg) ?></p><?php endif; ?>
  <label>کلید نصب</label><input name="key" required autocomplete="off" value="<?= $e($_POST['key'] ?? '') ?>">
  <label>آدرس دیتابیس</label><input name="db_host" value="<?= $e($_POST['db_host'] ?? 'localhost') ?>">
  <label>نام دیتابیس</label><input name="db_name" required value="<?= $e($_POST['db_name'] ?? '') ?>">
  <label>نام کاربری دیتابیس</label><input name="db_user" required value="<?= $e($_POST['db_user'] ?? '') ?>">
  <label>رمز دیتابیس</label><input name="db_pass" type="password" autocomplete="new-password">
  <label>نام مدیر کل</label><input name="a_name" required dir="rtl" style="direction:rtl;text-align:right" value="<?= $e($_POST['a_name'] ?? '') ?>">
  <label>نام کاربری مدیر کل (انگلیسی)</label><input name="a_user" required autocomplete="off" value="<?= $e($_POST['a_user'] ?? '') ?>">
  <label>رمز مدیر کل (حداقل ۸ حرف)</label><input name="a_pass" type="password" required autocomplete="new-password">
  <label>تکرار رمز</label><input name="a_pass2" type="password" required autocomplete="new-password">
  <button type="submit">نصب</button>
</form>
<?php endif; ?>
</body>
</html>
