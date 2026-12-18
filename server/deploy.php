<?php
/* pelacart.app — به‌روزرسانی خودکار از GitHub (بدون FTP و بدون رمز ذخیره‌شده).
   فقط ربات GitHub Actions ریپوی mbphpu-stack/pelacart، روی شاخه‌ی main، می‌تواند بسته‌ی تازه بفرستد:
   هر درخواست یک توکن OIDC یک‌بارمصرف و چنددقیقه‌ای دارد که GitHub امضا کرده؛ امضا با کلید عمومی GitHub بررسی می‌شود.
   config.php (تنظیمات دیتابیس) و install.php هیچ‌وقت عوض نمی‌شوند. */
const DEP_REPO = 'mbphpu-stack/pelacart';
const DEP_REF  = 'refs/heads/main';
const DEP_AUD  = 'https://pelacart.app';
const DEP_ISS  = 'https://token.actions.githubusercontent.com';
const DEP_MAX  = 40 * 1024 * 1024;
const DEP_SKIP = ['config.php', 'install.php', 'deploy_jti.log'];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function dep_out($code, array $a) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') dep_out(405, ['ok' => false]);

function b64u($s) { return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true); }
/* کلید عمومی RSA (n, e از JWKS) → PEM */
function dep_len($n) { if ($n < 128) return chr($n); $b = ltrim(pack('N', $n), "\0"); return chr(0x80 | strlen($b)) . $b; }
function dep_int($x) { if (ord($x[0]) > 0x7f) $x = "\0" . $x; return "\x02" . dep_len(strlen($x)) . $x; }
function dep_pem($n, $e) {
  $rsa = dep_int(b64u($n)) . dep_int(b64u($e)); $rsa = "\x30" . dep_len(strlen($rsa)) . $rsa;
  $bit = "\x03" . dep_len(strlen($rsa) + 1) . "\0" . $rsa;
  $alg = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
  $spki = "\x30" . dep_len(strlen($alg . $bit)) . $alg . $bit;
  return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}
function dep_keys($fresh) {
  $keys = is_file(__DIR__ . '/deploy_keys.php') ? (require __DIR__ . '/deploy_keys.php') : [];
  if ($fresh && function_exists('curl_init')) {         // کلید تازه‌ی GitHub (اگر هاست به GitHub دسترسی داشته باشد)
    $c = curl_init(DEP_ISS . '/.well-known/jwks');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5]);
    $j = json_decode((string) curl_exec($c), true); curl_close($c);
    foreach (($j['keys'] ?? []) as $k) if (($k['kty'] ?? '') === 'RSA' && !empty($k['kid'])) $keys[$k['kid']] = ['n' => $k['n'], 'e' => $k['e']];
  }
  return is_array($keys) ? $keys : [];
}

/* ---- ۱. بررسی توکن ---- */
$tok = (string) ($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '');
$p = explode('.', $tok);
if (count($p) !== 3) dep_out(401, ['ok' => false, 'error' => 'no token']);
$h = json_decode((string) b64u($p[0]), true); $c = json_decode((string) b64u($p[1]), true); $sig = b64u($p[2]);
if (!is_array($h) || !is_array($c) || $sig === false || ($h['alg'] ?? '') !== 'RS256' || empty($h['kid'])) dep_out(401, ['ok' => false, 'error' => 'bad token']);
$keys = dep_keys(false);
if (!isset($keys[$h['kid']])) $keys = dep_keys(true);
if (!isset($keys[$h['kid']])) dep_out(401, ['ok' => false, 'error' => 'unknown signing key']);
if (openssl_verify($p[0] . '.' . $p[1], $sig, dep_pem($keys[$h['kid']]['n'], $keys[$h['kid']]['e']), OPENSSL_ALGO_SHA256) !== 1) dep_out(401, ['ok' => false, 'error' => 'bad signature']);
$now = time();
$aud = is_array($c['aud'] ?? null) ? $c['aud'] : [$c['aud'] ?? ''];
if (($c['iss'] ?? '') !== DEP_ISS || !in_array(DEP_AUD, $aud, true) || ($c['repository'] ?? '') !== DEP_REPO || ($c['ref'] ?? '') !== DEP_REF
    || !in_array($c['event_name'] ?? '', ['push', 'workflow_dispatch'], true) || (int) ($c['exp'] ?? 0) < $now || (int) ($c['nbf'] ?? $c['iat'] ?? 0) > $now + 60 || (int) ($c['iat'] ?? 0) < $now - 900)
  dep_out(403, ['ok' => false, 'error' => 'token not allowed']);

/* ---- ۲. یک‌بارمصرف بودن توکن ---- */
$lk = fopen(__DIR__ . '/deploy_jti.log', 'c+'); flock($lk, LOCK_EX);
$used = array_filter(explode("\n", (string) stream_get_contents($lk)));
$jti = (string) ($c['jti'] ?? '');
if ($jti === '' || in_array($jti, $used, true)) dep_out(403, ['ok' => false, 'error' => 'token already used']);
$used[] = $jti; $used = array_slice($used, -300);
ftruncate($lk, 0); rewind($lk); fwrite($lk, implode("\n", $used) . "\n"); fflush($lk);

/* ---- ۳. باز کردن بسته ---- */
$f = $_FILES['zip'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > DEP_MAX) dep_out(400, ['ok' => false, 'error' => 'no package']);
$z = new ZipArchive();
if ($z->open($f['tmp_name']) !== true) dep_out(400, ['ok' => false, 'error' => 'bad zip']);
$n = 0; $skipped = [];
for ($i = 0; $i < $z->numFiles; $i++) {
  $name = $z->getNameIndex($i);
  if ($name === false || substr($name, -1) === '/') continue;
  $name = str_replace('\\', '/', $name);
  if ($name === '' || $name[0] === '/' || preg_match('#(^|/)\.\.(/|$)#', $name) || strpos($name, "\0") !== false) dep_out(400, ['ok' => false, 'error' => 'unsafe path: ' . $name]);
  if (in_array($name, DEP_SKIP, true)) { $skipped[] = $name; continue; }
  $dest = __DIR__ . '/' . $name;
  if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
  $data = $z->getFromIndex($i);
  if ($data === false) dep_out(500, ['ok' => false, 'error' => 'read failed: ' . $name]);
  $tmp = $dest . '.deploying';
  if (file_put_contents($tmp, $data) === false || !rename($tmp, $dest)) dep_out(500, ['ok' => false, 'error' => 'write failed: ' . $name]);
  $n++;
}
$z->close();
flock($lk, LOCK_UN); fclose($lk);
if (function_exists('opcache_reset')) @opcache_reset();
/* کار یک‌باره‌ی اختیاری همراه این ارسال (از دکمه‌ی Run workflow در GitHub) */
$task = (string) ($_POST['task'] ?? ''); $taskOut = null;
if (in_array($task, ['seed_demo', 'clear_demo', 'import_roster', 'reseed_demo', 'load_dataset'], true)) { require_once __DIR__ . '/lib.php'; require_once __DIR__ . '/demo.php'; $taskOut = demo_task($task); }
dep_out(200, ['ok' => true, 'files' => $n, 'skipped' => $skipped, 'task' => $taskOut, 'sha' => (string) ($c['sha'] ?? ''), 'at' => date('c')]);
