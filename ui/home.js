
// ---------- خوشامد: بر اساس ساعت روز، با «آقای / خانم» قبل از نام ----------
const HX_FEM=new Set('فاطمه زهرا مریم زینب سارا مینا نرگس الهام لیلا لیلی سمیرا ساناز شیرین شیما شبنم نازنین نسرین نگار نیلوفر پریسا پریا پرستو پروین پوران فرشته فریبا فرزانه فرناز فائزه فهیمه کبری کیانا کیمیا گلناز گلاره مهسا مهناز مهشید ملیکا مژگان معصومه منیژه منیره ناهید نادیا نسیم نیلوفر هانیه هستی هدی هما هلیا یاسمن یاسمین یگانه آرزو آزاده آیدا آتنا آناهیتا آمنه اکرم اعظم افسانه الناز الهه بهاره بهناز بیتا پگاه ترانه تینا ثمین حدیث حمیده حانیه رویا ریحانه رعنا رها زیبا ژاله سپیده ستاره سحر سمانه سوسن سهیلا سیمین شهره شهلا شهرزاد صدف طاهره طناز عاطفه عسل غزاله غزل فرانک فروغ فریده کتایون گیتی لادن ماهرخ مرجان مرضیه مهتاب مهرناز مهری میترا نازی ندا نوشین نیکی نیوشا هاله هدیه یلدا'.split(' '));
function hxTitle(n){ const f=String(n||'').trim().split(/\s+/)[0].replace(/ي/g,'ی').replace(/ك/g,'ک'); return HX_FEM.has(f)?'خانم':'آقای'; }
function hxSlot(){ const h=new Date().getHours(); return h>=5&&h<11?'m':h<14?'n':h<18?'a':h<22?'e':'x'; }
const HX_HI={m:'صبح بخیر',n:'ظهر بخیر',a:'عصر بخیر',e:'عصر بخیر',x:'شب بخیر'};
function hxHi(){ const n=String(MYNAME||'').trim(); return HX_HI[hxSlot()]+(n?` <span>${/^(آقا|آقای|خانم|خانوم|دکتر|مهندس)\s/.test(n)?'':hxTitle(n)+' '}${esc(n)}</span>`:''); }
// ---------- Pelacart: داشبورد خانه (ظاهر جدید، روی همان داده‌ها و منطق پنل) ----------
let HPER='q', HXALL=false;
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
  const {RM,RC}=sbCalc(cm), [yy,mm]=cm.split('/');
  const SB=FULL?`<div class="sb-grid">
    <section class="hx-blk sb">${sbHead('m',+mm,yy)}<div class="sb-l">${sbRows(RM,'m')}</div></section>
    <section class="hx-blk sb">${sbHead('c',+mm,yy)}<div class="sb-l">${sbRows(RC.slice(0,5),'c')}</div></section></div>`:'';
  const pname=HPER==='m'?'این ماه':HPER==='q'?'سه ماه اخیر':'دوازده ماه اخیر';
  view.innerHTML=`<div class="scr hx">
  <div class="hx-hd"><div><h1>${hxHi()}</h1></div>
</div>
  ${FULL?`<div class="qa4">
    <button class="qa" data-qa="nc"><i><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M12 11v6M9 14h6"/></svg></i><b>ثبت قرارداد</b><small>قرارداد جدید</small></button>
    <button class="qa" data-qa="nt"><i><svg viewBox="0 0 24 24"><path d="M7 4L3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/></svg></i><b>ثبت تراکنش</b><small>دریافت، پرداخت، کسر</small></button>
    <button class="qa hot" data-qa="rv"><i><svg viewBox="0 0 24 24"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6zM8.5 12l2.5 2.5 4.5-5"/></svg></i><b>بررسی و تأیید</b><small>${P.length?fa.format(P.length)+' تراکنش منتظر':'موردی نمانده'}</small>${P.length?`<em>${fa.format(P.length)}</em>`:''}</button>
    <button class="qa" data-qa="lg"><i><svg viewBox="0 0 24 24"><path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11M9 8h6"/></svg></i><b>دفتر کل</b><small>حساب‌ها و مانده‌ها</small></button>
  </div>`:''}
  ${SB}
  <div class="hx-seg sb-seg">${[['m','این ماه'],['q','سه ماه'],['y','امسال']].map(([k,l])=>`<button data-hp="${k}" class="${HPER===k?'on':''}">${l}</button>`).join('')}</div>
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
      ${FULL?'':`<section class="hx-blk"><div class="hx-bh"><h2>عملکرد مدیران</h2><small>کمیسیون ${pname}</small></div>
        <div class="hx-tm">${teams.map(t=>`<div><b>${esc(t.mg)}</b><small>${fa.format(t.n)} قرارداد · ${money(Math.round(t.tot))}</small><i><u style="width:${t.tot/tmx*100}%"></u></i></div>`).join('')||'<p class="hx-mut">در این دوره قراردادی نیست</p>'}</div></section>`}
    </div>
  </div></div>`;
  view.querySelector('.scr').onclick=async e=>{
    const sm=e.target.closest('[data-sbm]'); if(sm) return go('mgr',{p:sm.dataset.sbm});
    const sc=e.target.closest('[data-sbc]'); if(sc) return go('person',{p:sc.dataset.sbc});
    const q=e.target.closest('[data-qa]'); if(q){ const k=q.dataset.qa; if(k==='nc') return startContract(); if(k==='nt') return startTx(); if(k==='rv') return go('review'); if(k==='lg') return go('ledger'); }
    const sx=e.target.closest('[data-sbx]'); if(sx) return go('ranks',{k:sx.dataset.sbx,mk:cm});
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
function hxHead(){ return `<div class="hx-hd"><div><h1>${hxHi()}</h1></div></div>`; }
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

// ---------- کشیدن صفحه به پایین برای به‌روزرسانی ----------
(function(){
  const el=document.createElement('div'); el.id='ptr'; el.setAttribute('aria-hidden','true');
  el.innerHTML='<svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/></svg>'; document.body.appendChild(el);
  const ico=el.firstChild, MAX=110, GO=70, view=$('#view');
  let y0=null, x0=0, d=0, busy=false;
  const atTop=t=>{ for(let n=t;n&&n!==document.body;n=n.parentElement){ if(n.scrollTop>0) return false; if(n===view) break; } return true; };
  const set=(dy,anim)=>{ el.classList.toggle('anim',!!anim); el.style.transform=`translateY(${dy-56}px)`; el.style.opacity=Math.min(1,dy/40); };
  view.addEventListener('touchstart',e=>{ if(busy||W||e.touches.length!==1||!atTop(e.target)){ y0=null; return; } y0=e.touches[0].clientY; x0=e.touches[0].clientX; d=0; },{passive:true});
  view.addEventListener('touchmove',e=>{ if(y0==null) return; const dy=e.touches[0].clientY-y0, dx=Math.abs(e.touches[0].clientX-x0);
    if(d===0&&(dy<=0||dx>dy)){ y0=null; return; }
    d=Math.min(MAX,dy*.5); if(e.cancelable) e.preventDefault(); set(d); ico.style.transform=`rotate(${d*3.2}deg)`; el.classList.toggle('ready',d>=GO); },{passive:false});
  const end=async()=>{ if(y0==null) return; y0=null; el.classList.remove('ready');
    if(d<GO){ set(0,true); return; }
    busy=true; set(GO-6,true); ico.style.transform=''; el.classList.add('spin');
    try{ await load(true); }catch(_){}
    el.classList.remove('spin'); set(0,true); busy=false; };
  view.addEventListener('touchend',end); view.addEventListener('touchcancel',end);
})();

// ---------- سر صفحه: نوع نقش کاربر در یک برچسب، کنار «پلاک» ----------
(function(){ const b=document.querySelector('.top .ttl b'); if(!b) return;
  const t={admin:'مدیریت',acc:'حسابداری',manager:'مدیر',consultant:'مشاور',sec:'منشی'}[ROLE]; if(!t) return;
  const r=document.createElement('span'); r.className='rl'; r.textContent=t; b.prepend(r); })();

// ---------- صفحه‌ی مدیر: قراردادهای تیم، سهم مدیر، مشاورین و تراکنش‌ها ----------
function mgrStats(name){
  const k=mkey(name), con=[], ppl=new Map(), txs=TX.filter(q=>[q.ben,q.from,q.to].some(v=>mkey(v)===k));
  CS.forEach(c=>{ const ms=[...new Map(c.team.map(t=>String(t.mgr||'').trim()).filter(Boolean).map(m=>[mkey(m),m])).values()];
    if(!ms.some(m=>mkey(m)===k)) return;
    const net=c.net!=null?c.net:c.total!=null?c.total-(c.code||0):null, share=net!=null?net/2/ms.length:null;
    const mine=c.team.filter(t=>mkey(t.mgr)===k), cs=mine.reduce((a,t)=>a+t.list.reduce((b,x)=>b+(x.share||0),0),0);
    mine.forEach(t=>t.list.forEach(x=>{ const pk=mkey(x.name), o=ppl.get(pk)||{name:x.name,n:0,amt:0}; o.n++; o.amt+=x.share||0; ppl.set(pk,o); }));
    con.push({c,share,cs,others:ms.length-1}); });
  const live=con.filter(y=>y.c.st!==FSKH), share=live.reduce((a,y)=>a+(y.share||0),0), cs=live.reduce((a,y)=>a+y.cs,0);
  const paid=txs.filter(q=>q.ok!==false&&!needRev(q)&&mkey(q.to)===k).reduce((a,q)=>a+(q.amt||0),0);
  return {con,live,share,cs,paid,txs,ppl:[...ppl.values()].sort((a,b)=>b.amt-a.amt)};
}
function vMgr(view){
  const name=V.p||'', S=mgrStats(name), b=V.b||'con', cm=todayJ().slice(0,7);
  const thisM=S.live.filter(y=>y.c.mk===cm), mShare=thisM.reduce((a,y)=>a+(y.share||0),0);
  const roster=(typeof rosterCons==='function'?rosterCons(name):[])||[];
  const acc=ONSITE&&typeof acctOf==='function'&&acctOf(name,'manager');
  view.innerHTML=`<div class="scr">
    <div class="ch gh"><button class="ib" data-a="back" title="برگشت">›</button><div class="m"><b>${esc(name)}</b><small>مدیر · ${fa.format(roster.length||S.ppl.length)} مشاور در تیم${acc?' · 🔑 '+esc(acc.u):''}</small></div></div>
    <div class="tiles">
      <button class="tile" data-b="con"><b>${fa.format(S.live.length)}</b><span>قرارداد · ${fa.format(thisM.length)} در ${MN[+cm.slice(5)-1]}</span></button>
      <div class="tile pos"><b>${money(Math.round(S.share))}</b><span>سهم مدیر از همه‌ی قراردادها</span></div>
      <div class="tile"><b>${money(Math.round(mShare))}</b><span>سهم مدیر · ${MN[+cm.slice(5)-1]}</span></div>
      <button class="tile" data-b="ppl"><b>${money(Math.round(S.cs))}</b><span>جمع سهم مشاوران تیم</span></button>
    </div>
    <div class="seg">${[['con','قراردادها',S.con.length],['ppl','مشاورین تیم',S.ppl.length],['tx','تراکنش‌ها',S.txs.length]].map(([k,l,n])=>`<button data-b="${k}" class="${b===k?'on':''}">${l} ${fa.format(n)}</button>`).join('')}</div>
    <div class="blk fill pl" id="pl"><div class="rows"></div><div class="pg"></div></div>
  </div>`;
  if(b==='con') paged($('#pl'),'pm:'+name,S.con.slice().sort((a,b)=>b.c.row-a.c.row),y=>`<button class="row" data-n="${y.c.k}"><span class="n nm"><b>${fa.format(y.c.seq||0)}</b><i>${monShort(y.c.mk)}</i></span><span class="m"><b>${esc(parties(y.c))}</b><small>${esc(cLab(y.c))}${y.others?' · با '+fa.format(y.others)+' مدیر دیگر':''} · سهم مشاوران ${money(Math.round(y.cs))}</small></span><span class="e"><b>${y.share!=null?money(Math.round(y.share)):'—'}</b>${stChip(y.c.st)}</span></button>`,'این مدیر در هیچ قراردادی نیست');
  else if(b==='ppl') paged($('#pl'),'pp:'+name,S.ppl,(x,i)=>`<button class="row" data-pn="${esc(x.name)}"><span class="n">${fa.format(i+1)}</span><span class="m"><b>${esc(x.name)}</b><small>${fa.format(x.n)} قرارداد</small></span><span class="e"><b>${money(Math.round(x.amt))}</b></span></button>`,'هنوز مشاوری از این تیم در قراردادها نیست');
  else paged($('#pl'),'pt:'+name,S.txs.slice().sort((a,b)=>b.row-a.row),tRow,'تراکنشی با نام این مدیر ثبت نشده');
  view.querySelector('.scr').onclick=e=>{
    const a=e.target.closest('[data-a]'); if(a&&a.dataset.a==='back') return history.back();
    const bb=e.target.closest('[data-b]'); if(bb){ V.b=bb.dataset.b; history.replaceState(V,'',''); return draw(); }
    const pn=e.target.closest('[data-pn]'); if(pn) return go('person',{p:pn.dataset.pn,m:name});
    const n=e.target.closest('[data-n]'); if(n) return go('contract',{n:n.dataset.n,b:'team'});
    const t=e.target.closest('[data-id]'); if(t) return go('tx',{id:t.dataset.id});
  };
}

// ---------- جدول امتیاز: محاسبه، ردیف‌ها و صفحه‌ی جداگانه با همه‌ی ماه‌ها ----------
// سهم مشاور = سهم ثبت‌شده‌ی او در قرارداد · سهم مدیر = نصف سود خالص ÷ تعداد مدیران همان قرارداد
function sbCalc(mk){
  const cons=new Map(), mgrs=new Map();
  CS.filter(c=>c.st!==FSKH&&c.mk===mk).forEach(c=>{ const net=c.net!=null?c.net:c.total!=null?c.total-(c.code||0):null;
    const ms=[...new Map(c.team.map(t=>String(t.mgr||'').trim()).filter(Boolean).map(m=>[mkey(m),m])).values()], each=net!=null&&ms.length?net/2/ms.length:0;
    c.team.forEach(t=>t.list.forEach(x=>{ const k=mkey(x.name); const o=cons.get(k)||{name:x.name,mg:String(t.mgr||'').trim(),amt:0,cs:new Set()}; o.amt+=x.share||0; o.cs.add(c.k); cons.set(k,o); }));
    ms.forEach(m=>{ const k=mkey(m); const o=mgrs.get(k)||{name:m,amt:0,cs:new Set()}; o.amt+=each; o.cs.add(c.k); mgrs.set(k,o); }); });
  const rank=m=>[...m.values()].sort((a,b)=>b.amt-a.amt||b.cs.size-a.cs.size);
  return {RM:rank(mgrs),RC:rank(cons)};
}
const SB_IC={m:'<svg viewBox="0 0 24 24"><path d="M8 4h8v5a4 4 0 0 1-8 0V4zM8 6H5v1.5A3.5 3.5 0 0 0 8.5 11M16 6h3v1.5a3.5 3.5 0 0 1-3.5 3.5M12 13v4M8.5 20h7M10 17h4"/></svg>',
  c:'<svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="5.5"/><path d="M12 6.6l.8 1.6 1.7.2-1.2 1.2.3 1.7-1.6-.8-1.6.8.3-1.7-1.2-1.2 1.7-.2zM8.6 13.4L7 21l5-2.6 5 2.6-1.6-7.6"/></svg>'};
const SB_T={m:'مدیران برتر',c:'مشاورین برتر'};
function sbHead(k,m,y,noMore){ return `<div class="sb-h"><i>${SB_IC[k]}</i><h2>${SB_T[k]}</h2><span class="sb-mo">${MN[m-1]}</span><span class="sb-yr">${fa.format(+y).replace(/٬/g,'')}</span>${noMore?'':`<button class="sb-x" data-sbx="${k}" title="همه‌ی رتبه‌ها و ماه‌های قبل" aria-label="نمایش بیشتر"><svg viewBox="0 0 24 24"><path d="M14 4h6v6M20 4l-8 8M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg></button>`}</div>`; }
function sbRows(list,kind){ const mx=Math.max(1,...list.map(x=>x.amt));
  return list.map((x,i)=>`<button class="sb-r ${i<3?'m'+(i+1):''}" style="--w:${Math.max(3,x.amt/mx*100).toFixed(1)}%" data-sb${kind}="${esc(x.name)}"><span class="sb-n">${fa.format(i+1)}</span><span class="sb-m"><b>${esc(x.name)}</b><small>${fa.format(x.cs.size)} قرارداد${kind==='c'&&x.mg?' · '+esc(x.mg):''}</small></span><span class="sb-v">${money(Math.round(x.amt))}</span></button>`).join('')
    ||'<p class="hx-mut" style="padding:12px 0;text-align:center">برای این ماه قراردادی ثبت نشده</p>'; }
function vRanks(view){
  const k=V.k==='c'?'c':'m', cm=todayJ().slice(0,7), ms=[...new Set(CS.map(c=>c.mk).filter(Boolean))].concat(cm).sort(), first=ms[0]||cm;
  const mk=V.mk&&V.mk<=cm&&V.mk>=first?V.mk:cm, [y,m]=mk.split('/'), {RM,RC}=sbCalc(mk), L=k==='m'?RM:RC, sum=L.reduce((a,x)=>a+x.amt,0);
  view.innerHTML=`<div class="scr hx sbp">
    <div class="ch gh"><button class="ib" data-a="back" title="برگشت">›</button><div class="m"><b>جدول امتیاز</b><small>رتبه‌بندی بر اساس سهم از قراردادهای هر ماه</small></div></div>
    <div class="sbp-bar"><div class="seg">${[['m','مدیران',RM.length],['c','مشاورین',RC.length]].map(([x,l,n])=>`<button data-k="${x}" class="${k===x?'on':''}">${l} ${fa.format(n)}</button>`).join('')}</div>
      <div class="sbp-mo"><button class="ib" data-mv="-1" ${mk<=first?'disabled':''} title="ماه قبل"><svg viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></button><b>${MN[+m-1]} <span>${fa.format(+y).replace(/٬/g,'')}</span></b><button class="ib" data-mv="1" ${mk>=cm?'disabled':''} title="ماه بعد"><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></button></div></div>
    <section class="hx-blk sb">${sbHead(k,+m,y,1)}<div class="sb-l">${sbRows(L,k)}</div>
      ${L.length?`<div class="sbp-sum"><span>${fa.format(L.length)} ${k==='m'?'مدیر':'مشاور'}</span><b>جمع ${money(Math.round(sum))}</b></div>`:''}</section>
  </div>`;
  view.querySelector('.scr').onclick=e=>{
    if(e.target.closest('[data-a=back]')) return history.back();
    const kk=e.target.closest('[data-k]'); if(kk){ V.k=kk.dataset.k; history.replaceState(V,'',''); return draw(); }
    const mv=e.target.closest('[data-mv]'); if(mv&&!mv.disabled){ V.mk=mAdd(mk,+mv.dataset.mv); history.replaceState(V,'',''); return draw(); }
    const sm=e.target.closest('[data-sbm]'); if(sm) return go('mgr',{p:sm.dataset.sbm});
    const sc=e.target.closest('[data-sbc]'); if(sc) return go('person',{p:sc.dataset.sbc});
  };
}
