// ---------- نسخه‌ی Claude: اتصال مستقیم به Google Sheets (داده‌ی بتا) ----------
// روی pelacart.app همین تابع api() به سرور خود دفتر وصل است.
const GS='Google Sheets', SID='1Z0a5jMX908b4sHq8EoFaWoTtXDKoTKTiSkxoaLIAH7I';
const SHT={c:{name:"'قرارداد ها'",id:1024423261,last:'CX',cols:102,key:1,first:3},t:{name:"'تراکنش‌ها'",id:777001,last:'T',cols:20,key:0,first:2},m:{name:"'مدیران و مشاورین'",id:777002,last:'L',cols:12,key:'مدیر',first:2}};
let MCP=null;
const EMSG={needs_reauth:'اتصال Google Sheets منقضی شده — از تنظیمات claude.ai دوباره وصل کنید',server_not_connected:'Google Sheets به claude.ai وصل نیست',not_in_manifest:'اجازه‌ی دسترسی به شیت داده نشده',blocked_by_policy:'دسترسی به Google Sheets بسته است',consent_declined:'اجازه‌ی دسترسی رد شد'};
async function mcp(){ if(MCP) return MCP; if(!(window.claude&&window.claude.use)) throw {code:'no_runtime'}; MCP=await window.claude.use('mcp'); if(!MCP) throw {code:'no_runtime'}; return MCP; }
async function gv(range){ const m=await mcp(); const r=await m.callTool(GS,'get_values',{spreadsheetId:SID,range}); return (r&&r.payload&&r.payload.values)||[]; }
async function readAll(){
  const [c,t,m]=await Promise.all([gv(SHT.c.name+'!A1:CX1500'),gv(SHT.t.name+'!A1:T3000'),gv(SHT.m.name+'!A1:L500').catch(()=>[])]);
  const fm=(v,k)=>v.map(()=>Array.from({length:SHT[k].cols},()=>0));
  return {ok:true,at:new Date().toISOString(),tabs:{c:{values:c,formulas:fm(c,'c')},t:{values:t,formulas:fm(t,'t')},m:{values:m,formulas:fm(m,'m')}}};
}
function cellOf(v){ const s=String(v==null?'':v).trim(); if(s==='') return {};
  if(s[0]==='=') return {userEnteredValue:{formulaValue:s}};
  const n=nrm(s); if(/^-?\d+(\.\d+)?$/.test(n)&&!/^0\d/.test(n)&&!/[\/\-]\d/.test(s.replace(/^-/,''))) return {userEnteredValue:{numberValue:+n}};
  return {userEnteredValue:{stringValue:s}}; }
async function batch(reqs){ const m=await mcp(); return m.callTool(GS,'update_spreadsheet',{spreadsheetId:SID,requests:reqs}); }
async function api(method,body){
  if(!SESS) return {ok:false,error:'ابتدا وارد شوید'};
  try{
    if(method==='GET') return await readAll();
    const S=SHT[body.tab]; if(!S) return {ok:false,error:'تب نامعتبر'};
    const cur=await readAll(), V=cur.tabs[body.tab].values;
    const KI=typeof S.key==='string'?(V[0]||[]).map(x=>String(x||'').trim()).indexOf(S.key):S.key;
    const rowOk=(row,key)=>row>=S.first&&row<=V.length&&KI>=0&&nrm((V[row-1]||[])[KI])===nrm(key);
    if(body.action==='set'){
      const r=V[body.row-1]||[]; if(!rowOk(body.row,body.key)) return {ok:false,conflict:true};
      for(const c of body.cells){ if(c.old!=null&&nrm(r[c.col])!==nrm(c.old)) return {ok:false,conflict:true}; }
      await batch(body.cells.map(c=>({updateCells:{start:{sheetId:S.id,rowIndex:body.row-1,columnIndex:c.col},rows:[{values:[cellOf(c.value)]}],fields:'userEnteredValue'}})));
    } else if(body.action==='add_row'){
      const r=V.length+1, vals=(body.values||[]).slice(0,S.cols), NC=body.tab==='m'?Math.min(S.cols,Math.max(vals.length,(V[0]||[]).length)):S.cols;
      const reqs=[];
      if(V.length>=S.first) reqs.push({copyPaste:{source:{sheetId:S.id,startRowIndex:V.length-1,endRowIndex:V.length,startColumnIndex:0,endColumnIndex:NC},destination:{sheetId:S.id,startRowIndex:r-1,endRowIndex:r,startColumnIndex:0,endColumnIndex:NC},pasteType:'PASTE_FORMAT'}});
      reqs.push({updateCells:{start:{sheetId:S.id,rowIndex:r-1,columnIndex:0},rows:[{values:Array.from({length:NC},(_,i)=>cellOf(vals[i]))}],fields:'userEnteredValue'}});
      await batch(reqs);
    } else if(body.action==='delete_row'){
      if(!rowOk(body.row,body.key)) return {ok:false,conflict:true};
      await batch([{deleteDimension:{range:{sheetId:S.id,dimension:'ROWS',startIndex:body.row-1,endIndex:body.row}}}]);
    } else return {ok:false,error:'درخواست نامعتبر'};
    return await readAll();
  }catch(e){ const c=e&&e.code; return {ok:false,error:EMSG[c]||(c==='no_runtime'?'این صفحه باید داخل Claude باز شود':(e&&e.message)||'خطای اتصال به Google Sheets')}; }
}
