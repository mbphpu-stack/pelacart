
// ---------- خوشامد: بر اساس ساعت روز، با «آقای / خانم» قبل از نام ----------
const HX_FEM=new Set('فاطمه زهرا مریم زینب سارا مینا نرگس الهام لیلا لیلی سمیرا ساناز شیرین شیما شبنم نازنین نسرین نگار نیلوفر پریسا پریا پرستو پروین پوران فرشته فریبا فرزانه فرناز فائزه فهیمه کبری کیانا کیمیا گلناز گلاره مهسا مهناز مهشید ملیکا مژگان معصومه منیژه منیره ناهید نادیا نسیم نیلوفر هانیه هستی هدی هما هلیا یاسمن یاسمین یگانه آرزو آزاده آیدا آتنا آناهیتا آمنه اکرم اعظم افسانه الناز الهه بهاره بهناز بیتا پگاه ترانه تینا ثمین حدیث حمیده حانیه رویا ریحانه رعنا رها زیبا ژاله سپیده ستاره سحر سمانه سوسن سهیلا سیمین شهره شهلا شهرزاد صدف طاهره طناز عاطفه عسل غزاله غزل فرانک فروغ فریده کتایون گیتی لادن ماهرخ مرجان مرضیه مهتاب مهرناز مهری میترا نازی ندا نوشین نیکی نیوشا هاله هدیه یلدا'.split(' '));
function hxTitle(n){ const f=String(n||'').trim().split(/\s+/)[0].replace(/ي/g,'ی').replace(/ك/g,'ک'); return HX_FEM.has(f)?'خانم':'آقای'; }
function hxSlot(){ const h=new Date().getHours(); return h>=5&&h<11?'m':h<14?'n':h<18?'a':h<22?'e':'x'; }
const HX_HI={m:'صبح بخیر',n:'ظهر بخیر',a:'عصر بخیر',e:'عصر بخیر',x:'شب بخیر'};
const HX_MSG={
  m:['امروز یک شروع تازه است؛ امیدواریم پر از قرارداد و خبر خوب باشد.','صبح زود، ذهن روشن؛ بهترین وقت برای برنامه‌ریزی کارهای امروز.','یک قهوه، چند تماس خوب، و یک روز موفق در پیش است.','هر صبح فرصتی است برای یک معامله‌ی بهتر از دیروز.','امروز همان روزی است که یک مشتری راضی دیگر اضافه می‌شود.','انرژی صبح را با خودتان به همه‌ی جلسه‌های امروز ببرید.','شروع منظم، روز موفق؛ همه‌چیز آماده‌ی یک روز پربار است.','امیدواریم امروز کلید یک خانه‌ی تازه به دست صاحبش برسد.'],
  n:['نیمه‌ی روز است؛ تا اینجا عالی پیش رفته‌اید.','یک استراحت کوتاه، بعد ادامه‌ی یک روز پربار.','کارهای صبح سر جایش است؛ عصر را هم قوی ادامه دهید.','هر قرارداد امروز یک قدم به هدف ماه نزدیک‌تر است.','وقت ناهار هم وقت خوبی برای یک خبر خوب است.','نصف روز گذشته و هنوز کلی فرصت برای موفقیت باقی است.','آرام و پیوسته؛ نتیجه‌ی کار خوب همیشه دیده می‌شود.','دستتان درد نکند؛ ادامه‌ی روز هم پر از اتفاق خوب باشد.'],
  a:['عصر بهترین وقت برای بازدیدهای موفق است.','روز هنوز تمام نشده؛ شاید بهترین قرارداد امروز همین الان باشد.','خسته نباشید؛ تلاش امروز در گزارش‌ها دیده می‌شود.','چند ساعت پربار دیگر، و یک روز کامل و موفق.','هر تماس عصرگاهی ممکن است شروع یک معامله‌ی بزرگ باشد.','با همین انرژی تا آخر روز ادامه دهید؛ عالی هستید.','کار تیمی خوب یعنی روزهای پرثمر؛ امروز هم یکی از آن‌هاست.','امیدواریم عصرتان پر از امضا و دست دادن باشد.'],
  e:['خسته نباشید؛ امروز هم یک روز پربار بود.','نتیجه‌ی تلاش امروز را این‌جا ببینید و به خودتان افتخار کنید.','یک روز دیگر، یک قدم دیگر به سمت هدف‌های بزرگ.','وقت جمع‌بندی است؛ هر قرارداد امروز ارزشمند بود.','دست مریزاد؛ فردا هم روز موفق دیگری خواهد بود.','کار امروز تمام شد؛ حالا وقت کمی استراحت است.','هر روز کمی بهتر از دیروز؛ همین راز موفقیت است.','از همراهی‌تان ممنونیم؛ شب خوبی داشته باشید.'],
  x:['دیروقت است؛ مراقب خودتان باشید و کمی استراحت کنید.','شب آرامی داشته باشید؛ فردا روز تازه‌ای پر از فرصت است.','تلاشتان ستودنی است؛ استراحت هم بخشی از موفقیت است.','یک نگاه کوتاه و بعد خواب خوب؛ فردا منتظر شماست.','فردا صبح با انرژی تازه، معامله‌های تازه.','همه‌چیز مرتب است؛ با خیال راحت استراحت کنید.','شب‌ها برای برنامه‌ریزی آرام فردا بهترین وقت است.','امیدواریم فردا پر از خبرهای خوب باشد.']};
const HXMSG=(a=>a[Math.floor(Math.random()*a.length)])(HX_MSG[hxSlot()]);
function hxHi(){ return HX_HI[hxSlot()]+(MYNAME?` <span>${hxTitle(MYNAME)} ${esc(MYNAME)}</span>`:''); }
// ---------- Pelacart: داشبورد خانه (ظاهر جدید، روی همان داده‌ها و منطق پنل) ----------
let HPER='q';
const mAdd=(mk,d)=>{ let y=+mk.slice(0,4), m=+mk.slice(5)+d; while(m<1){m+=12;y--;} while(m>12){m-=12;y++;} return y+'/'+String(m).padStart(2,'0'); };
function vHome(view){
  if(ROLE==='sec') return vHomeSec(view);
  if(ROLE==='consultant') return vHomeCon(view);
  const cm=todayJ().slice(0,7), live=CS.filter(c=>c.st!==FSKH);
  const span=HPER==='m'?1:HPER==='q'?3:12, inP=(mk,off)=>{ for(let i=0;i<span;i++) if(mk===mAdd(cm,-i-off)) return true; return false; };
  const cur=live.filter(c=>inP(c.mk,0)), prv=live.filter(c=>inP(c.mk,span));
  const S=(a,f)=>a.reduce((s,x)=>s+(f(x)||0),0), tot=S(cur,c=>c.total), off=S(cur,c=>c.off), ptot=S(prv,c=>c.total), poff=S(prv,c=>c.off);
  const dl=(a,b)=>{ if(!b) return '<em class="hx-mut">دوره‌ی قبل داده ندارد</em>'; const p=Math.round((a-b)/b*100); return `<em class="${p>=0?'hx-up':'hx-dn'}">${p>=0?'▲':'▼'} ${fa.format(Math.abs(p))}٪ نسبت به دوره‌ی قبل</em>`; };
  const P=TX.filter(needRev), open=CS.filter(isOpen), inc=CS.filter(c=>issues(c).length);
  const six=[5,4,3,2,1,0].map(i=>{ const mk=mAdd(cm,-i), x=live.filter(c=>c.mk===mk); return {mk,off:S(x,c=>c.off),cs:S(x,c=>c.cs),code:S(x,c=>c.code),n:x.length}; });
  const mx=Math.max(1,...six.map(s=>s.off+s.cs+s.code));
  const tm=new Map(); cur.forEach(c=>{ const ms=[...new Set(c.team.map(t=>t.mgr).filter(Boolean))]; ms.forEach(m=>{ const o=tm.get(m)||{n:0,tot:0}; o.n++; o.tot+=(c.total||0)/ms.length; tm.set(m,o); }); });
  const teams=[...tm.entries()].map(([mg,o])=>({mg,...o})).sort((a,b)=>b.tot-a.tot), tmx=Math.max(1,...teams.map(t=>t.tot));
  const recent=CS.slice().sort((a,b)=>a.k<b.k?1:-1).slice(0,6);
  const U=UNIT==='toman'?10:1, unit=UNIT==='toman'?'تومان':'ریال', mil=n=>fa.format(Math.round((n||0)/U/1e6));
  const big=n=>{ const v=(n||0)/U, a=Math.abs(v); return a>=1e9?`${fa.format(+(v/1e9).toFixed(2))}<small>میلیارد ${unit}</small>`:a>=1e6?`${fa.format(+(v/1e6).toFixed(1))}<small>میلیون ${unit}</small>`:`${fa.format(Math.round(v))}<small>${unit}</small>`; };
  const pname=HPER==='m'?'این ماه':HPER==='q'?'سه ماه اخیر':'دوازده ماه اخیر';
  view.innerHTML=`<div class="scr hx">
  <div class="hx-hd"><div><h1>${hxHi()}</h1><p class="hx-msg">${HXMSG}</p><p>${faD(todayJ())} · ${ROLES[ROLE]||''} · ${fa.format(CS.length)} قرارداد · ${fa.format(TX.length)} تراکنش</p></div>
    <div class="hx-seg">${[['m','این ماه'],['q','سه ماه'],['y','امسال']].map(([k,l])=>`<button data-hp="${k}" class="${HPER===k?'on':''}">${l}</button>`).join('')}</div></div>
  <div class="hx-kpis">
    <div class="hx-kpi"><span>کمیسیون کل · ${pname}</span><b>${big(tot)}</b>${dl(tot,ptot)}</div>
    <div class="hx-kpi"><span>سهم دفتر · ${pname}</span><b>${big(off)}</b>${dl(off,poff)}</div>
    <button class="hx-kpi" data-g="open"><span>قراردادهای ${pname}</span><b>${fa.format(cur.length)}<small>قرارداد</small></b><em class="hx-mut">${fa.format(open.length)} تسویه‌نشده · ${fa.format(inc.length)} ناقص</em></button>
    <button class="hx-kpi hot" data-g="review"><span>منتظر تأیید</span><b>${fa.format(P.length)}<small>تراکنش</small></b><em>${CAN.review?'بررسی و تأیید ←':'در صف حسابداری'}</em></button>
  </div>
  <div class="hx-grid">
    <div class="hx-col">
      <section class="hx-blk"><div class="hx-bh"><h2>کمیسیون شش ماه اخیر</h2><small>میلیون ${unit}</small></div>
        <div class="hx-bars">${six.map(s=>{ const all=s.off+s.cs+s.code; return `<button class="hx-bar ${s.mk===cm?'cur':''}" data-hm="${s.mk}"><span class="v">${all?mil(all):''}</span><div class="st" style="height:${all?Math.max(4,all/mx*100):0}%">${all?`<i style="height:${s.off/all*100}%;background:var(--acc)"></i><i style="height:${s.cs/all*100}%;background:color-mix(in srgb,var(--acc) 42%,transparent)"></i><i style="height:${s.code/all*100}%;background:#b7791f"></i>`:''}</div><small>${MN[+s.mk.slice(5)-1]}</small></button>`; }).join('')}</div>
        <div class="hx-lg"><span style="--c:var(--acc)">سهم دفتر</span><span style="--c:color-mix(in srgb,var(--acc) 42%,transparent)">سهم مشاوران</span><span style="--c:#b7791f">هزینه کد</span></div></section>
      <section class="hx-blk"><div class="hx-bh"><h2>آخرین قراردادها</h2><button class="lnk" data-g="all">همه ›</button></div>
        <div>${recent.map(c=>`<button class="hx-row" data-n="${c.k}"><span class="n nm"><b>${fa.format(c.seq||0)}</b><i>${monShort(c.mk)}</i></span><span class="m"><b>${esc(parties(c))}</b><small>${esc(c.type||'—')} · ${faD(c.date)}${c.team[0]&&c.team[0].mgr?' · مدیر: '+esc(c.team[0].mgr):''}</small></span><span class="e"><b>${money(c.total)}</b>${stChip(c.st)}</span></button>`).join('')||'<p class="hx-mut" style="padding:16px">هنوز قراردادی ثبت نشده</p>'}</div></section>
    </div>
    <div class="hx-col">
      <section class="hx-blk"><div class="hx-bh"><h2>منتظر تأیید</h2>${CAN.review?'<button class="lnk" data-g="review">همه ›</button>':''}</div>
        <div>${P.length?P.slice(0,5).map(t=>`<div class="hx-row ap"><span class="n">${faD(t.seq)}</span><button class="m" data-id="${esc(t.id)}"><b>${esc(t.kind||'—')} · ${money(t.amt)}</b><small>${esc(t.k?cLab(cByK(t.k)):'دفتر کل')} · ${esc(t.from||'—')} ← ${esc(t.to||'—')}${t.by?' · ثبت: '+esc(t.by):''}</small></button>${CAN.review?`<span class="qa"><button class="y" data-ok="${esc(t.id)}" title="تأیید"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></button><button data-no="${esc(t.id)}" title="رد"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button></span>`:''}</div>`).join(''):'<p class="hx-mut" style="padding:16px;text-align:center">موردی برای تأیید نمانده ✓</p>'}</div></section>
      <section class="hx-blk"><div class="hx-bh"><h2>عملکرد مدیران</h2><small>کمیسیون ${pname}</small></div>
        <div class="hx-tm">${teams.map(t=>`<div><b>${esc(t.mg)}</b><small>${fa.format(t.n)} قرارداد · ${money(Math.round(t.tot))}</small><i><u style="width:${t.tot/tmx*100}%"></u></i></div>`).join('')||'<p class="hx-mut">در این دوره قراردادی نیست</p>'}</div></section>
    </div>
  </div></div>`;
  view.querySelector('.scr').onclick=async e=>{
    const hp=e.target.closest('[data-hp]'); if(hp){ HPER=hp.dataset.hp; return draw(); }
    const hm=e.target.closest('[data-hm]'); if(hm) return go('contracts',{m:hm.dataset.hm});
    const ok=e.target.closest('[data-ok]'), no=e.target.closest('[data-no]');
    if(ok||no){ const t=TX.find(x=>x.id===(ok||no).dataset.ok||x.id===(ok||no).dataset.no); if(t&&await setRev(t,ok?'تأیید شد':'رد شد')) draw(); return; }
    const r=e.target.closest('[data-id]'); if(r) return go('tx',{id:r.dataset.id});
    const n=e.target.closest('[data-n]'); if(n) return go('contract',{n:n.dataset.n,b:'sum'});
    const g=e.target.closest('[data-g]'); if(g){ const k=g.dataset.g; if(k==='review') return CAN.review?go('review'):null; return go('contracts',{f:k,m:'all'}); }
  };
}

// ---------- خانه‌ی منشی: ثبت قرارداد، بدون آمار مالی دفتر ----------
function hxHead(){ return `<div class="hx-hd"><div><h1>${hxHi()}</h1><p class="hx-msg">${HXMSG}</p><p>${faD(todayJ())} · ${ROLES[ROLE]||''}</p></div></div>`; }
function vHomeSec(view){
  const cm=todayJ().slice(0,7), mine=CS.filter(c=>c.mk===cm), open=CS.filter(isOpen), inc=CS.filter(c=>issues(c).length);
  const recent=CS.slice().sort((a,b)=>a.k<b.k?1:-1).slice(0,8);
  view.innerHTML=`<div class="scr hx">${hxHead()}
    <button class="hx-cta" data-a="nc"><span>+</span><div><b>ثبت قرارداد جدید</b><small>مشخصات قرارداد، ملک و طرفین، کمیسیون، مشاورین</small></div></button>
    <div class="hx-kpis">
      <button class="hx-kpi" data-g="all"><span>قراردادهای این ماه</span><b>${fa.format(mine.length)}<small>قرارداد</small></b></button>
      <button class="hx-kpi" data-g="all"><span>همه‌ی قراردادها</span><b>${fa.format(CS.length)}<small>قرارداد</small></b></button>
      <button class="hx-kpi" data-g="open"><span>تسویه‌نشده</span><b>${fa.format(open.length)}<small>قرارداد</small></b></button>
      <button class="hx-kpi" data-g="inc"><span>اطلاعات ناقص</span><b>${fa.format(inc.length)}<small>قرارداد</small></b><em class="hx-mut">${inc.length?'تکمیل کنید ←':'همه کامل است ✓'}</em></button>
    </div>
    <section class="hx-blk"><div class="hx-bh"><h2>آخرین قراردادها</h2><button class="lnk" data-g="all">همه ›</button></div>
      <div>${recent.map(c=>`<button class="hx-row" data-n="${c.k}"><span class="n nm"><b>${fa.format(c.seq||0)}</b><i>${monShort(c.mk)}</i></span><span class="m"><b>${esc(parties(c))}</b><small>${esc(c.type||'—')} · ${faD(c.date)}${issues(c).length?' · ناقص':''}</small></span><span class="e">${stChip(c.st)}</span></button>`).join('')||'<p class="hx-mut" style="padding:16px">هنوز قراردادی ثبت نشده</p>'}</div></section>
  </div>`;
  hxBind(view);
}
// ---------- خانه‌ی مشاور: فقط سهم و دریافتی خودش ----------
function vHomeCon(view){
  const me=mkey(MYNAME), PAY=['پرداخت به مشاور','کسر از سهم مشاور'];
  const rows=CS.filter(c=>c.st!==FSKH).map(c=>{ const x=c.team.flatMap(t=>t.list).filter(y=>mkey(y.name)===me); const share=x.reduce((s,y)=>s+(y.share||0),0);
    const got=TX.filter(t=>t.k===c.k&&t.ok&&PAY.includes(t.kind)&&mkey(t.ben||t.to)===me).reduce((s,t)=>s+(t.amt||0),0); return {c,share,got}; }).filter(r=>r.share||r.got);
  const share=rows.reduce((s,r)=>s+r.share,0), got=rows.reduce((s,r)=>s+r.got,0), pend=TX.filter(t=>t.by===WHO&&needRev(t));
  const U=UNIT==='toman'?10:1, unit=UNIT==='toman'?'تومان':'ریال';
  const big=n=>{ const v=(n||0)/U, a=Math.abs(v); return a>=1e9?`${fa.format(+(v/1e9).toFixed(2))}<small>میلیارد ${unit}</small>`:a>=1e6?`${fa.format(+(v/1e6).toFixed(1))}<small>میلیون ${unit}</small>`:`${fa.format(Math.round(v))}<small>${unit}</small>`; };
  view.innerHTML=`<div class="scr hx">${hxHead()}
    <div class="hx-kpis">
      <div class="hx-kpi"><span>سهم من</span><b>${big(share)}</b><em class="hx-mut">${fa.format(rows.length)} قرارداد</em></div>
      <div class="hx-kpi"><span>دریافت کرده‌ام</span><b>${big(got)}</b></div>
      <div class="hx-kpi"><span>مانده</span><b>${big(Math.max(0,share-got))}</b></div>
      <button class="hx-kpi hot" data-a="nt"><span>ثبت تراکنش</span><b>${fa.format(pend.length)}<small>منتظر تأیید</small></b><em>ثبت تراکنش جدید ←</em></button>
    </div>
    <section class="hx-blk"><div class="hx-bh"><h2>قراردادهای من</h2><button class="lnk" data-g="all">همه ›</button></div>
      <div>${rows.sort((a,b)=>a.c.k<b.c.k?1:-1).slice(0,10).map(r=>`<button class="hx-row" data-n="${r.c.k}"><span class="n nm"><b>${fa.format(r.c.seq||0)}</b><i>${monShort(r.c.mk)}</i></span><span class="m"><b>${esc(parties(r.c))}</b><small>${esc(r.c.type||'—')} · دریافتی ${money(r.got)}</small></span><span class="e"><b>${money(r.share)}</b>${stChip(r.c.st)}</span></button>`).join('')||'<p class="hx-mut" style="padding:16px">هنوز قراردادی به نام شما ثبت نشده</p>'}</div></section>
  </div>`;
  hxBind(view);
}
function hxBind(view){ view.querySelector('.scr').onclick=e=>{
  const a=e.target.closest('[data-a]'); if(a) return a.dataset.a==='nc'?startContract():startTx();
  const n=e.target.closest('[data-n]'); if(n) return go('contract',{n:n.dataset.n,b:'sum'});
  const g=e.target.closest('[data-g]'); if(g) return go('contracts',{f:g.dataset.g,m:'all'}); }; }

// ---------- رنگ نوار ساعت گوشی = رنگ پس‌زمینه‌ی پنل (روز و شب) ----------
(function(){ const sync=()=>{ const c=getComputedStyle(document.body).backgroundColor; document.querySelectorAll('meta[name=theme-color]').forEach(m=>m.setAttribute('content',c)); };
  sync(); new MutationObserver(sync).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme','class']});
  try{ matchMedia('(prefers-color-scheme: dark)').addEventListener('change',sync); }catch(_){} })();
