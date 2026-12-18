// ---------- نسخه‌ی Claude: همان داده‌ی آزمایشی سایت (pelacart.app)، داخل خود صفحه ----------
// تغییرها در همین مرورگر نگه داشته می‌شوند؛ روی pelacart.app همین تابع api() به سرور دفتر وصل است.
const DEMO0=/*DEMO_DATA*/null;
const SHT={c:{cols:102,key:1,first:3},t:{cols:20,key:0,first:2},m:{cols:12,key:'مدیر',first:2}};
const DKEY='pelacart.demo.v1';
let DB=null;
function dbLoad(){ if(DB) return DB; try{ const x=JSON.parse(localStorage.getItem(DKEY)||'null'); if(x&&x.c&&x.t&&x.m) return DB=x; }catch(_){}
  return DB=JSON.parse(JSON.stringify({c:DEMO0.c.values,t:DEMO0.t.values,m:DEMO0.m.values})); }
function dbSave(){ try{ localStorage.setItem(DKEY,JSON.stringify(DB)); }catch(_){} }
function readAll(){ const d=dbLoad(), fm=v=>v.map(r=>r.map(()=>0));
  return {ok:true,at:new Date().toISOString(),tabs:{c:{values:d.c,formulas:fm(d.c)},t:{values:d.t,formulas:fm(d.t)},m:{values:d.m,formulas:fm(d.m)}}}; }
async function api(method,body){
  if(!SESS) return {ok:false,error:'ابتدا وارد شوید'};
  await new Promise(z=>setTimeout(z,120));
  if(method==='GET') return JSON.parse(JSON.stringify(readAll()));
  const S=SHT[body.tab]; if(!S) return {ok:false,error:'تب نامعتبر'};
  const V=dbLoad()[body.tab];
  const KI=typeof S.key==='string'?(V[0]||[]).map(x=>String(x||'').trim()).indexOf(S.key):S.key;
  const rowOk=(row,key)=>row>=S.first&&row<=V.length&&KI>=0&&nrm((V[row-1]||[])[KI])===nrm(key);
  if(body.action==='set'){
    const r=V[body.row-1]; if(!r||!rowOk(body.row,body.key)) return {ok:false,conflict:true};
    for(const c of body.cells){ if(c.old!=null&&nrm(r[c.col])!==nrm(c.old)) return {ok:false,conflict:true}; }
    for(const c of body.cells){ while(r.length<=c.col) r.push(''); r[c.col]=c.value==null?'':String(c.value); }
  } else if(body.action==='add_row'){
    const n=body.tab==='m'?Math.max((V[0]||[]).length,(body.values||[]).length):S.cols;
    V.push(Array.from({length:n},(_,i)=>{ const v=(body.values||[])[i]; return v==null?'':String(v); }));
  } else if(body.action==='delete_row'){
    if(!rowOk(body.row,body.key)) return {ok:false,conflict:true}; V.splice(body.row-1,1);
  } else return {ok:false,error:'درخواست نامعتبر'};
  dbSave(); return JSON.parse(JSON.stringify(readAll()));
}
