// ---------- Pelacart: داشبورد خانه (ظاهر جدید، روی همان داده‌ها و منطق پنل) ----------
let HPER='q';
const mAdd=(mk,d)=>{ let y=+mk.slice(0,4), m=+mk.slice(5)+d; while(m<1){m+=12;y--;} while(m>12){m-=12;y++;} return y+'/'+String(m).padStart(2,'0'); };
function vHome(view){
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
  <div class="hx-hd"><div><h1>سلام${MYNAME?' '+esc(MYNAME):''}</h1><p>${faD(todayJ())} · ${ROLES[ROLE]||''} · ${fa.format(CS.length)} قرارداد · ${fa.format(TX.length)} تراکنش</p></div>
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
  </div>
  ${ROLE==='admin'&&ONSITE?`<section class="hx-blk hx-demo"><div class="hx-bh"><h2>داده‌ی آزمایشی</h2><small id="dmS">…</small></div><p class="hx-mut" style="margin:0 0 10px">برای کار روی ظاهر پنل: ۲۰ تا ۳۰ قرارداد ساختگی در هر کدام از ماه‌های مهر، آبان و آذر، با تراکنش‌ها و مشاورین. قبل از ورود اطلاعات واقعی پاکشان کنید.</p><div class="foot"><button class="btn sm" data-dm="seed">+ افزودن داده‌ی آزمایشی</button><button class="btn sm r" data-dm="clear">پاک کردن داده‌ی آزمایشی</button></div></section>`:''}
  </div>`;
  if(ROLE==='admin'&&ONSITE) demoStat();
  view.querySelector('.scr').onclick=async e=>{
    const dm=e.target.closest('[data-dm]'); if(dm) return demoRun(dm.dataset.dm);
    const hp=e.target.closest('[data-hp]'); if(hp){ HPER=hp.dataset.hp; return draw(); }
    const hm=e.target.closest('[data-hm]'); if(hm) return go('contracts',{m:hm.dataset.hm});
    const ok=e.target.closest('[data-ok]'), no=e.target.closest('[data-no]');
    if(ok||no){ const t=TX.find(x=>x.id===(ok||no).dataset.ok||x.id===(ok||no).dataset.no); if(t&&await setRev(t,ok?'تأیید شد':'رد شد')) draw(); return; }
    const r=e.target.closest('[data-id]'); if(r) return go('tx',{id:r.dataset.id});
    const n=e.target.closest('[data-n]'); if(n) return go('contract',{n:n.dataset.n,b:'sum'});
    const g=e.target.closest('[data-g]'); if(g){ const k=g.dataset.g; if(k==='review') return CAN.review?go('review'):null; return go('contracts',{f:k,m:'all'}); }
  };
}

async function demoStat(){ try{ const j=await (await fetch('./?api=demo',{credentials:'same-origin',cache:'no-store'})).json(); const el=$('#dmS'); if(el&&j.ok) el.textContent=j.on?`${fa.format(j.contracts)} قرارداد آزمایشی در سیستم`:'خاموش'; }catch(_){ } }
async function demoRun(a){
  if(a==='clear'&&!confirm('همه‌ی قراردادها، تراکنش‌ها و مشاورین آزمایشی پاک شوند؟ اطلاعات واقعی دست نمی‌خورد.')) return;
  $('#busy').classList.add('on');
  try{ const j=await (await fetch('./?api=demo',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF':CSRF},body:JSON.stringify({action:a})})).json();
    if(!j.ok) return toast(j.error||'انجام نشد',false);
    toast(a==='clear'?`داده‌ی آزمایشی پاک شد (${fa.format(j.done.contracts)} قرارداد، ${fa.format(j.done.transactions)} تراکنش)`:`${fa.format(j.done.contracts)} قرارداد آزمایشی اضافه شد ✓`,true);
    await load(true);
  }catch(_){ toast('ارتباط با سرور برقرار نشد',false); }
  finally{ $('#busy').classList.remove('on'); }
}
