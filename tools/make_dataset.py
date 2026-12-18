#!/usr/bin/env python3
"""داده‌ی آزمایشی Pelacart: مهر ۱۴۰۵ واقعی (از Mehr Invoice) + آبان و آذر ساختگی با همان منطق.
ورودی: c.json و t.json (خروجی get_values شیت). خروجی: server/dataset.json
قاعده: در هر ماه، شماره‌ی قرارداد به ترتیب تاریخ است (قرارداد زودتر، شماره‌ی کمتر)."""
import json, random, re, sys, pathlib
ROOT=pathlib.Path(__file__).resolve().parent.parent
src=pathlib.Path(sys.argv[1] if len(sys.argv)>1 else '/home/claude/work')
C=json.load(open(src/'c.json'))['values']; T=json.load(open(src/'t.json'))['values']
NC,NT=102,20
pad=lambda r,n:(list(r)+['']*n)[:n]
def num(s):
    d=re.sub(r'[^\d.]','',str(s or '').replace('٬',''))
    try: return float(d) if d else None
    except: return None
grp=lambda v:'{:,}'.format(int(round(v)))
R=random.Random(1405)

mehr=[pad(r,NC) for r in C[2:] if len(r)>1 and str(r[1]).startswith('0507')]
mcodes={r[1] for r in mehr}
mtx=[pad(r,NT) for r in T[1:] if len(r)>19 and r[19] in mcodes]

# فهرست واقعی مدیران و مشاورین
roster={}
for mg,_,cn in re.findall(r'\["([^"]+)", "([^"]+)", "([^"]+)"\]',(ROOT/'server/roster_seed.php').read_text()): roster.setdefault(mg,[]).append(cn)
MGRS=list(roster)
PEOPLE='مرتضوی صالحی حبیبی‌نژاد لشگری کریمی جعفری موسوی حسینی اکبری یزدانی نجفی طاهری بهرامی سلیمانی عباسی رستمی شریفی وحیدی قاسمی فتحی ملکی نصیری باقری کرمانی شجاعی اصفهانی فرهی همتی شاهمرادی محمدی اکبرزاده گنجه رجبی صدری توکلی نوروزی خسروی افشار پاکزاد دلاوری سبحانی میرزایی بیات کامرانی'.split()
STREETS=['ولنجک، خیابان یکم','زعفرانیه، کوچه‌ی مقدس','سعادت‌آباد، بلوار پاک‌نژاد','نیاوران، کوچه‌ی کامرانیه','جردن، کوچه‌ی سپیدار','شهرک غرب، خیابان هرمزان','تجریش، خیابان دربند','یوسف‌آباد، خیابان ابن‌سینا','ونک، خیابان ملاصدرا','الهیه، خیابان مریم','فرمانیه، خیابان دیباجی','قیطریه، بلوار کیکاووسی']
ACCTS=['توسعه و تعاون']*4+['خانم رضایی']*4+['دفتر']*3+['مسکن']*2
MG='ABCD'

# الگوها: قراردادهای واقعی مهر که مبلغ و تیم دارند
tpl=[]
for r in mehr:
    if r[0]=='فسخ': continue
    tot=num(r[13]); cs=num(r[15])
    if not tot or not cs: continue
    groups=[]
    for g in range(4):
        mg=r[17+g].strip(); sl=[]
        for j in range(5):
            nm=r[21+15*g+3*j].strip()
            if nm: sl.append((nm,(num(r[23+15*g+3*j]) or 0)/cs))
        if mg or sl: groups.append((mg,sl))
    if not groups: continue
    tpl.append(dict(type=r[4],sale=num(r[5]),rahn=num(r[6]),ejare=num(r[7]),sc=num(r[9]),bc=num(r[11]),code=num(r[12]) or 0,yeksar=('یکسر' in r[9]) or ('یکسر' in r[11]),groups=groups))

def make_month(mon, count, lastday, today):
    days=sorted(R.randint(1,lastday) for _ in range(count))
    rows=[]; txs=[]; codes=[]
    for i,day in enumerate(days):
        seq=i+1; code=f'05{mon:02d}{seq:03d}'; date=f'1405/{mon:02d}/{day:02d}'; codes.append(code)
        t=R.choice(tpl); f=R.uniform(.72,1.35); rent=t['type']=='اجاره'
        r=['']*NC
        sale=round((t['sale'] or 0)*f/1e8)*1e8; rahn=round((t['rahn'] or 0)*f/1e7)*1e7; ej=round((t['ejare'] or 0)*f/1e6)*1e6
        sc=round((t['sc'] or 0)*f/1e6)*1e6; bc=round((t['bc'] or 0)*f/1e6)*1e6
        if t['yeksar']: sc=0
        code_fee=0 if not t['code'] else round((rahn*0.0005+ej*0.025 if rent else sale*0.0005)/1e4)*1e4
        total=sc+bc; net=total-code_fee; cs=net/2; off=net/2
        age=today-day if mon==9 else 30-day+(today+ (30 if mon==8 else 0))
        fskh=R.random()<0.02
        done=not fskh and R.random()< (0.92 if mon==8 and day<20 else 0.7 if mon==8 else min(.85,max(.05,age/30)))
        seller,buyer=R.sample(PEOPLE,2)
        r[0]='فسخ' if fskh else 'تسویه کامل' if done else 'تسویه نشده'; r[1]=code; r[2]=str(seq); r[3]=date; r[4]=t['type']
        r[5]=grp(sale) if sale else ''; r[6]=grp(rahn) if rahn else ''; r[7]=grp(ej) if ej else ''
        r[8]=seller; r[9]=grp(sc) if sc else 'یکسر'; r[10]=buyer; r[11]=grp(bc)
        r[12]=grp(code_fee); r[13]=grp(total); r[14]=grp(net); r[15]=grp(cs); r[16]=grp(off)
        used=R.sample(MGRS,len(t['groups'])); slots=[]
        for g,((tmg,sl),mg) in enumerate(zip(t['groups'],used)):
            if tmg: r[17+g]=mg
            pool=[x for x in roster[mg]]; R.shuffle(pool)
            for j,(tnm,ratio) in enumerate(sl):
                nm=mg if tnm==tmg and tmg else (pool.pop() if pool else mg)
                sh=round(cs*ratio/1e4)*1e4
                r[21+15*g+3*j]=nm; r[23+15*g+3*j]=grp(sh); slots.append((MG[g]+str(j+1),nm,sh))
        r[87]=str(R.randint(55,320)); r[88]='، '.join(['پارکینگ','انباری','آسانسور','بالکن'][:R.randint(1,4)])
        r[89]=str(R.randint(0,25)); fl=R.randint(2,12); r[91]=str(fl); r[90]=str(R.randint(1,fl)); r[92]=str(fl*R.randint(1,4))
        r[93]=R.choice(['سنگ','کامپوزیت','آجر نما','سنگ و شیشه']); r[94]=R.choice(['تک‌برگ','تک‌برگ','قولنامه‌ای','وکالتی'])
        r[95]='تهران، '+R.choice(STREETS)+'، پلاک '+str(R.randint(2,90)); r[96]=r[17]
        r[97]='' if rent else grp(round(sale*(1+R.randint(3,12)/100)/1e8)*1e8)
        r[98]=R.choice(['دیوار','معرفی','تابلو','مراجعه‌ی حضوری']); r[99]=R.choice(['دیوار','معرفی','تابلو','مراجعه‌ی حضوری'])
        r[100]='0912'+str(R.randint(1000000,9999999)); r[101]='0935'+str(R.randint(1000000,9999999))
        rows.append(r)
        if fskh: continue
        n=[0]; maxd=lastday if mon==8 else today
        def tx(kind,frm,to,amt,d,slot='',ben='',rev='ثبت شده',by='Ramin.Hadi',method=None):
            n[0]+=1; v=['']*NT; v[0]=f'{code}-{n[0]:02d}'; v[1]=str(seq); v[2]=kind; v[3]=slot; v[4]=ben; v[5]=frm; v[6]=to; v[7]=grp(amt)
            v[9]=method or R.choice(['واریز']*8+['چک','پوز']); v[10]=f'1405/{mon:02d}/{min(maxd,d):02d}'; v[14]=rev; v[15]=by; v[19]=code; txs.append(v)
        paid_in=done or R.random()<0.5
        if paid_in:
            if sc: tx('کمیسیون فروشنده',seller,R.choice(ACCTS),sc,day+R.randint(0,3))
            tx('کمیسیون خریدار',buyer,R.choice(ACCTS),bc,day+R.randint(0,4))
        elif R.random()<0.5: tx('کمیسیون خریدار',buyer,R.choice(ACCTS),bc,day+1)
        for s,nm,sh in slots:
            if not sh: continue
            if done: tx('پرداخت به مشاور','دفتر',nm,sh,day+R.randint(3,9),s,nm)
            elif paid_in and R.random()<0.35: tx('پرداخت به مشاور','دفتر',nm,round(sh/2/1e6)*1e6,day+5,s,nm)
        if mon==9 and not done and R.random()<0.3 and total>=4e6:
            tx(R.choice(['کمیسیون خریدار','کمیسیون فروشنده']),R.choice([buyer,seller]),'دفتر',round(total/2/1e6)*1e6,day+2,rev='نیاز به بررسی',by=R.choice([r[17] or 'Ramin.Hadi',slots[0][1] if slots else 'Ramin.Hadi']))
    return rows,txs,codes

aban,abt,abc=make_month(8,64,30,27)
azar,azt,azc=make_month(9,52,26,27)
out={'mehr':{'c':mehr,'t':mtx},'gen':{'c':aban+azar,'t':abt+azt,'codes':abc+azc}}
(ROOT/'server/dataset.json').write_text(json.dumps(out,ensure_ascii=False))
tot=lambda rows:sum(num(r[13]) or 0 for r in rows if r[0]!='فسخ')
print('mehr',len(mehr),len(mtx),grp(tot(mehr)),'| aban',len(aban),len(abt),grp(tot(aban)),'| azar',len(azar),len(azt),grp(tot(azar)))
