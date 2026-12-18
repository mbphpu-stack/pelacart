#!/usr/bin/env python3
"""Pelacart.app — نسخه‌ی Claude (artifact): همان پنل سایت (همه‌ی امکانات) + ظاهر جدید + صفحه‌ی ورود و راهنمای نصب.
   داده: Google Sheet بتا از طریق connector."""
import re, pathlib
H=pathlib.Path(__file__).parent
REPO=pathlib.Path(__file__).resolve().parent.parent
s=(REPO/'panel/pelak-acc.html').read_text()
logo=(H/'logo.svg.txt').read_text()
def R(a,b,cnt=1):
    global s
    n=s.count(a); assert n==cnt,(n,a[:80]); s=s.replace(a,b)

# 1) داده: همان داده‌ی آزمایشی سایت، داخل صفحه
a=s.index("async function api(method,body,fresh){"); b=s.index("function setSync(cls,txt)")
s=s[:a]+(H/'adapter_demo.js').read_text().replace('/*DEMO_DATA*/null',(H/'demo_data.json').read_text())+s[b:]
# 2) کاربر از نشست ورود (در نسخه‌ی سایت از سرور می‌آید)
R("const CSRF='{{CSRF}}', WHO='{{USER}}';",
  "const SESS=(()=>{ try{ return JSON.parse(sessionStorage.getItem('pelacart.s')||'null'); }catch(_){ return null; } })();\nconst CSRF='{{CSRF}}', WHO=SESS?SESS.u:'';")
R("const ROLE0='{{ROLE}}', ROLE=/^\\{\\{/.test(ROLE0)?'acc':ROLE0, MYNAME=/^\\{\\{/.test('{{NAME}}')?'':'{{NAME}}';",
  "const ROLE0=SESS?SESS.role:'acc', ROLE=ROLE0, MYNAME=SESS?SESS.name:'';")
# 3) خروج
R('<a class="ib" href="?logout=1" title="خروج">','<a class="ib" href="#" id="logoutBtn" title="خروج">')
# 4) سر صفحه: فونت، ظاهر جدید، وضعیت ورود
R('<title>حسابداری پلاک</title>','<title>Pelacart.app</title>\n<meta name="claude:search" content="اپلیکیشن حسابداری مشاورین املاک پلاک (Pelacart): ورود، داشبورد مدیر کل با کمیسیون، سهم دفتر، تأیید تراکنش‌ها و عملکرد مدیران، و همه‌ی امکانات قراردادها، تراکنش‌ها، دفتر کل و مشاورین. داده‌ی آزمایشی همان سایت. راست‌به‌چپ، سرمه‌ای و کرم.">')
R('</head>','<style>\n'+(REPO/'ui/home.css').read_text()+'</style>\n<script>try{ if(sessionStorage.getItem("pelacart.s")) document.documentElement.classList.add("authed"); }catch(_){}</script>\n</head>')
R('<div class="ttl"><b>حسابداری پلاک</b>','<div class="ttl"><b><span class="lf">مشاورین املاک </span>پلاک</b>')
R('<body>\n<div id="app">','<body>\n'+(REPO/'ui/splash.html').read_text().replace('{{LOGO}}',logo).replace('/*GUARD*/',"if(!d.classList.contains('authed')){ s.remove(); return; }")+'\n<div id="app">')
# 5) داشبورد خانه‌ی جدید + خروج
i=s.rindex('</script>')
s=s[:i]+'\n'+(REPO/'ui/home.js').read_text()+"\n$('#logoutBtn').onclick=e=>{ e.preventDefault(); if(W&&!confirmLeave()) return; try{ sessionStorage.removeItem('pelacart.s'); }catch(_){} location.reload(); };\n"+s[i:]
# 6) صفحه‌ی ورود و راهنمای نصب
i=s.rindex('</body>')
s=s[:i]+(H/'lo.html').read_text().replace('{{LOGO}}',logo)+'\n'+s[i:]
D=REPO/'dist'/'artifact'; D.mkdir(parents=True,exist_ok=True)
(D/'index.html').write_text(s)
print('ok', len(s))
