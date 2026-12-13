#!/usr/bin/env python3
"""Builds pelacart.app (the office's own host, no Google Sheet).
   dist/pelacart/  → contents of public_html ;  dist/pelacart.zip
   پنل: panel/pelak-acc.html؛ ظاهر جدید (ui/) و صفحه‌ی ورود (artifact/lo.html) اینجا رویش سوار می‌شود،
   همان کاری که artifact/build_art.py برای نسخه‌ی Claude می‌کند."""
import os, shutil, secrets, zipfile, pathlib
ROOT = pathlib.Path(__file__).resolve().parent
SITE = ROOT / 'panel'
DIST = ROOT / 'dist' / 'pelacart'
KEYF = ROOT / '.install_key'
LOGO = (ROOT / 'artifact' / 'logo.svg.txt').read_text()
HEAD = ('<link rel="manifest" href="manifest.webmanifest">\n<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">\n<link rel="icon" href="pelak-logo.svg">\n'
        '<meta name="theme-color" content="#f0ebd8" media="(prefers-color-scheme: light)">\n<meta name="theme-color" content="#0d1321" media="(prefers-color-scheme: dark)">\n<meta name="apple-mobile-web-app-capable" content="yes">\n<meta name="mobile-web-app-capable" content="yes">\n'
        '<meta name="apple-mobile-web-app-status-bar-style" content="default">\n<meta name="apple-mobile-web-app-title" content="پلاک">\n')
SW = "<script>if('serviceWorker' in navigator) addEventListener('load',()=>navigator.serviceWorker.register('sw.js').catch(()=>{}));</script>\n"
# رنگ نوار ساعت در صفحه‌ی ورود = پس‌زمینه‌ی همان صفحه
TC = "<script>(function(){const s=()=>{const e=document.getElementById('lgx');if(!e)return;const c=getComputedStyle(e).backgroundColor;document.querySelectorAll('meta[name=theme-color]').forEach(m=>m.setAttribute('content',c));};s();try{matchMedia('(prefers-color-scheme: dark)').addEventListener('change',s);}catch(_){}})();</script>\n"

shutil.rmtree(DIST, ignore_errors=True); DIST.mkdir(parents=True)
for f in (ROOT / 'server').iterdir():
    (shutil.copytree if f.is_dir() else shutil.copy)(f, DIST / f.name)
shutil.copy(SITE / 'pelak-logo.svg', DIST / 'pelak-logo.svg')
shutil.copytree(ROOT / 'assets', DIST / 'assets')

def rep(s, a, b):
    assert s.count(a) == 1, a[:80]
    return s.replace(a, b)

# --- پنل: ظاهر جدید + داشبورد خانه + PWA
s = (SITE / 'pelak-acc.html').read_text()
s = rep(s, '<title>حسابداری پلاک</title>', '<title>حسابداری پلاک</title>\n' + HEAD)
s = rep(s, '<meta name="theme-color" content="#1d2d44">', '<meta name="theme-color" content="#f3eee0">')
s = rep(s, '</head>', "<script>try{var c=(localStorage.getItem('pa_theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'))==='dark'?'#0d1321':'#f3eee0';document.querySelectorAll('meta[name=theme-color]').forEach(function(m){m.removeAttribute('media');m.setAttribute('content',c);});}catch(e){}</script>\n</head>")
s = rep(s, '</head>', '<style>\n' + (ROOT / 'ui' / 'home.css').read_text() + '</style>\n</head>')
s = rep(s, '<body>\n<div id="app">', '<body>\n' + (ROOT / 'ui' / 'splash.html').read_text().replace('/*GUARD*/', '').replace('{{LOGO}}', LOGO) + '\n<div id="app">')
s = rep(s, '<div class="ttl"><b>حسابداری پلاک</b>', '<div class="ttl"><b><span class="lf">مشاورین املاک </span>پلاک</b>')
i = s.rindex('</script>'); s = s[:i] + '\n' + (ROOT / 'ui' / 'home.js').read_text() + '\n' + s[i:]
i = s.rindex('</body>'); s = s[:i] + SW + s[i:]
(DIST / 'pelak-acc.html').write_text(s)

# --- صفحه‌ی ورود: همان طراحی نسخه‌ی Claude، ولی فرم واقعاً به سرور فرستاده می‌شود
lo = (ROOT / 'artifact' / 'lo.html').read_text().replace('{{LOGO}}', LOGO)
lo = rep(lo, '<form id="f" novalidate>', '<form id="f" method="post" novalidate>\n        <input type="hidden" name="csrf" value="{{CSRF}}">')
lo = rep(lo, '<div class="err" id="err" role="alert"></div>', '<div class="err {{ERRCLS}}" id="err" role="alert">{{ERR}}</div>')
lo = rep(lo, 'inputmode="email" required>', 'inputmode="email" required value="{{USERV}}">')
a = lo.index("$('#f').addEventListener('submit',e=>{"); b = lo.index('});', lo.index('leave(()=>location.reload()); },350);')) + 3
lo = lo[:a] + """$('#f').addEventListener('submit',e=>{
  const u=$('#u').value.trim(), p=$('#p').value, er=$('#err');
  er.classList.remove('on'); void er.offsetWidth;
  const bad=!u?'نام کاربری را بنویسید.':!p?'رمز عبور را بنویسید.':'';
  if(bad){ e.preventDefault(); er.textContent=bad; er.classList.add('on'); (!u?$('#u'):$('#p')).focus(); return; }
  e.preventDefault(); $('#go').disabled=true; const f=e.target;
  leave(()=>HTMLFormElement.prototype.submit.call(f));
});""" + lo[b:]
lo = rep(lo, "const LUSERS={'ramin.hadi':{name:'رامین هادی',role:'admin'}};   // نسخه‌ی Claude: رمز بررسی نمی‌شود؛ روی سرور با هش رمز چک می‌شود", '')
# بعد از خطای ورود، مستقیم فرم (بدون راهنما و انیمیشن)
lo = rep(lo, "if(document.documentElement.classList.contains('authed')){} else if(kind) showGuide(kind); else intro();",
  "if($('#err').textContent.trim()){ $('#box').classList.add('done','login','show'); $('#p').focus(); } else if(kind) showGuide(kind); else intro();")
css = (ROOT / 'ui' / 'home.css').read_text()
fonts = '\n'.join(l for l in css.splitlines() if l.startswith('@font-face{font-family:IRANSansX'))
page = f"""<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>ورود · مشاورین املاک پلاک</title>
{HEAD}<style>
{fonts}
html,body{{height:100%;margin:0}}
:root{{color-scheme:light dark}}
#lgx,#lgx button,#lgx input{{font-family:IRANSansX,Vazirmatn,Tahoma,sans-serif!important}}
</style>
</head>
<body>
{lo}
{TC}{SW}</body>
</html>
"""
(DIST / 'login.html').write_text(page)

# کلیدهای عمومی امضای GitHub برای deploy.php (در CI تازه گرفته می‌شود؛ وگرنه نسخه‌ی ثبت‌شده در ریپو)
import json
jw = ROOT / 'jwks.json'
if jw.exists():
    ks = {k['kid']: {'n': k['n'], 'e': k['e']} for k in json.loads(jw.read_text())['keys'] if k.get('kty') == 'RSA'}
    (DIST / 'deploy_keys.php').write_text("<?php\n/* کلیدهای عمومی GitHub Actions OIDC (عمومی‌اند، رمز نیستند) */\nreturn " + json.dumps(ks).replace('{', '[').replace('}', ']').replace('":', '" =>') + ";\n")
    shutil.copy(DIST / 'deploy_keys.php', ROOT / 'server' / 'deploy_keys.php')

key = os.environ.get('PELAK_INSTALL_KEY') or (KEYF.read_text().strip() if KEYF.exists() else secrets.token_hex(4))
KEYF.write_text(key)
p = DIST / 'install.php'
p.write_text(p.read_text().replace('{{INSTALL_KEY}}', key))

z = ROOT / 'dist' / 'pelacart.zip'
if z.exists(): z.unlink()
with zipfile.ZipFile(z, 'w', zipfile.ZIP_DEFLATED) as zf:
    for f in sorted(DIST.rglob('*')):
        if f.is_file(): zf.write(f, f.relative_to(DIST))
print('install key:', key, '|', z, z.stat().st_size, 'bytes')
