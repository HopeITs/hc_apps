"""Collects the board's totals from the program databases. Read only, totals only, no names.

    php artisan metrics:refresh        runs this file, then stores the result
    collect.py other.json              writes somewhere else, to try a date with BOARD_TODAY

The year and every date come from period.py.
"""
import json
import statistics as S
import sys
from collections import defaultdict
from concurrent.futures import ThreadPoolExecutor
from datetime import date, timedelta
from pathlib import Path

from cross import cross
from db import MICRO as m, RELIEF as f, STUDY as s, query
from money import Rates, plausible
from period import period
from span import span

sys.stdout.reconfigure(encoding='utf-8')
FILE = Path(sys.argv[1]) if len(sys.argv) > 1 else Path(__file__).resolve().parents[2] / 'storage/app/private/metrics/board.json'
CATEGORY = {'Taxi': 'تاكسي', 'Shop': 'متجر', 'Other Vehicles': 'مركبات أخرى', 'Food': 'أغذية', 'Maintenance': 'صيانة', 'Medical': 'طبي', 'Artistic Craft': 'حرف فنية', 'Beauty': 'تجميل وحلاقة', 'Service': 'خدمات', 'Clothes Craft': 'خياطة وألبسة', 'Other Crafts': 'حرف أخرى', 'Car Craft': 'تصليح سيارات', 'Media': 'تصوير وإعلام', 'Music': 'موسيقى', 'Livestock': 'تربية مواشٍ', 'Agricultural': 'زراعة'}


KIND = {'Vehicles': 'مركبات', 'Retailers': 'متاجر', 'Crafts': 'حرف', 'Services': 'خدمات', 'Rural Projects': 'مشاريع ريفية', 'Culture': 'ثقافة'}
CAREER = {'اسقف مستعارة': 'أسقف مستعارة', 'نجار': 'نجارة', 'صالون حلاقة نسائي': 'حلاقة نسائية'}
CHALLENGE = {'تنفيذ مرحلة من مراحل عملك خارج مكان العمل': 'عمل ينفّذ خارج الورشة', '2التسويق': 'التسويق', 'لا يوجد': None}


def number(v):
    if v == 'NULL':
        return None
    for kind in (int, float):
        try:
            return kind(v)
        except ValueError:
            pass
    return v


def q(a):
    return a[0], [[number(v) for v in row] for row in query(a[1], a[2])]


P = period()
Y = P.y
ST="join project_state_history h on h.project_id=p.id and h.is_current=1 and h.deleted_at is null join project_states st on st.id=h.project_state_id"
A=f"join (select distinct i.family_id from distributions d join distribution_partners dp on dp.distribution_id=d.id and dp.deleted_at is null join payout_list_items i on i.distribution_partner_id=dp.id and i.deleted_at is null where d.deleted_at is null and d.distributed_on>='{P.start}' and d.distributed_on<'{P.end}') x on x.family_id=fm.family_id"
Q=[
('loans',m,f"select year(l.taken_on),month(l.taken_on),c.name_ar,coalesce(d.name_ar,'غير محدد'),l.project_id,l.currency,l.amount,l.exchange_rate from loans l join projects p on p.id=l.project_id and p.deleted_at is null join cities c on c.id=l.city_id left join donors d on d.id=p.donor_id where l.deleted_at is null and l.taken_on<'{P.end}'"),
('rel',f,f"select year(d.distributed_on),month(d.distributed_on),d.exchange_rate,round(sum(i.amount)) from distributions d join distribution_partners dp on dp.distribution_id=d.id and dp.deleted_at is null join payout_list_items i on i.distribution_partner_id=dp.id and i.deleted_at is null where d.deleted_at is null and d.kind='cash' and i.is_received=1 and d.distributed_on<'{P.end}' group by 1,2,3"),
('visits',m,f"select year(v.visit_date),month(v.visit_date),c.name_ar,count(*) from me_visits v join cities c on c.id=v.city_id where v.deleted_at is null and v.visit_date between '{Y-3}-01-01' and '{P.micro}' group by 1,2,3"),
('cover',m,f"select c.name_ar,count(distinct if(v.last>='{P.year_ago}',p.id,null)),count(distinct p.id) from projects p join cities c on c.id=p.city_id {ST} left join (select project_id,max(visit_date) last from me_visits where deleted_at is null and visit_date<='{P.micro}' group by 1) v on v.project_id=p.id where p.deleted_at is null and st.name_en='Financed' group by 1"),
('sub',m,f"select * from (select ps.name_ar nm,sum(st.name_en in('Financed','Finished')) a,count(*) n from projects p {ST} join project_subcategories ps on ps.id=p.project_subcategory_id where p.deleted_at is null and st.name_en in('Financed','Finished','Canceled','Cancelled','Closed') group by 1) t where n>=20"),
('apply',m,f"select year(p.request_date),sum(st.name_en in('Financed','Finished','Canceled','Cancelled','Closed')),count(*) from projects p {ST} where p.deleted_at is null and p.request_date>='2022-01-01' and p.request_date<'{P.end}' group by 1"),
('risk',m,f"select c.name_ar,count(distinct p.id),count(distinct if(v.project_id is null,p.id,null)) from projects p join cities c on c.id=p.city_id {ST} join loans l on l.project_id=p.id and l.deleted_at is null join loan_installments i on i.loan_id=l.id and i.deleted_at is null and i.is_paid=0 and i.due_on<'{P.due}' left join (select distinct project_id from me_visits where deleted_at is null and visit_date between '{P.year_ago}' and '{P.micro}') v on v.project_id=p.id where p.deleted_at is null and st.name_en='Financed' group by 1"),
('szc',s,f"select c.id,json_unquote(json_extract(ci.name,'$.ar')),sum(e.entry_time>='{P.start}'),count(distinct if(e.entry_time>='{P.start}',e.student_id,null)),sum(e.entry_time<'{P.study_before}'),count(distinct if(e.entry_time<'{P.study_before}',e.student_id,null)),count(distinct if(e.entry_time>='{P.start}',date(e.entry_time),null)) from hcsz_student_entries e join hcsz_centers c on c.id=e.center_id left join hcsz_cities ci on ci.id=c.city_id where e.entry_time>='{P.before}' and e.entry_time<'{P.end}' group by 1,2"),
('szd',s,f"select dg,count(*) from (select x.student_id,max(ed.degree) dg from (select distinct student_id from hcsz_student_entries where entry_time>='{P.start}' and entry_time<'{P.end}') x left join hcsz_student_educations se on se.student_id=x.student_id left join hcsz_educations ed on ed.id=se.education_id group by 1) t group by 1"),
]
Q += [
('entries',s,f"select center_id,dayofweek(entry_time),hour(entry_time),count(*) from hcsz_student_entries where entry_time>='{P.start}' and entry_time<'{P.end}' and hour(entry_time) between 9 and 20 group by 1,2,3"),
('days',s,f"select center_id,dayofweek(entry_time),count(distinct date(entry_time)) from hcsz_student_entries where entry_time>='{P.start}' and entry_time<'{P.end}' group by 1,2"),
]
PAID = "from distributions d join distribution_partners dp on dp.distribution_id=d.id and dp.deleted_at is null join payout_list_items i on i.distribution_partner_id=dp.id and i.deleted_at is null where d.deleted_at is null"
FUNDED = "st.name_en in('Financed','Finished','Canceled','Cancelled','Closed')"
Q += [
('reliefM',f,f"select year(d.distributed_on),month(d.distributed_on),round(sum(i.amount)),count(distinct i.family_id) {PAID} and d.kind='cash' and i.is_received=1 and d.distributed_on<'{P.end}' group by 1,2"),
('arrived',f,f"select sum(i.is_received=1),count(*),(select last_day(max(d.distributed_on)) {PAID} and i.is_received=1 and d.distributed_on<'{P.end}') {PAID} and d.distributed_on>='{P.start}' and d.distributed_on<'{P.end}' and d.distributed_on<=(select last_day(max(d.distributed_on)) {PAID} and i.is_received=1 and d.distributed_on<'{P.end}')"),
('relFam',f,f"select count(*),sum(o>0),sum(w=0 and nb=0),sum(n=1 and o=1),sum(k),sum(k>0),sum(y) from (select fm.family_id,count(*) n,sum(p.birth_date is null) nb,sum({Y}-year(p.birth_date)>=65) o,sum({Y}-year(p.birth_date) between 18 and 59) w,sum({Y}-year(p.birth_date) between 6 and 16) k,sum({Y}-year(p.birth_date) between 18 and 30) y from family_members fm {A} join people p on p.id=fm.person_id and p.deleted_at is null where fm.deleted_at is null and fm.left_on is null group by 1) t"),
('alive',m,f"select c.name_ar,coalesce(d.name_ar,'غير محدد'),pc.name_ar,sum(st.name_en in('Financed','Finished')),count(*) from projects p {ST} join cities c on c.id=p.city_id left join donors d on d.id=p.donor_id left join project_subcategories ps on ps.id=p.project_subcategory_id left join project_categories pc on pc.id=ps.project_category_id where p.deleted_at is null and {FUNDED} group by 1,2,3"),
('repay',m,f"select year(i.due_on),c.name_ar,coalesce(d.name_ar,'غير محدد'),sum(i.is_paid=1),count(*) from loan_installments i join loans l on l.id=i.loan_id and l.deleted_at is null join projects p on p.id=l.project_id and p.deleted_at is null join cities c on c.id=l.city_id left join donors d on d.id=p.donor_id where i.deleted_at is null and i.due_on>='2021-01-01' and i.due_on<'{P.due}' group by 1,2,3"),
('waits',m,f"select year(l.t),c.name_ar,datediff(l.t,p.request_date) from projects p join (select project_id,min(taken_on) t from loans where deleted_at is null group by 1) l on l.project_id=p.id join cities c on c.id=p.city_id where p.deleted_at is null and l.t>='2021-01-01' and l.t>=p.request_date and l.t<'{P.end}'"),
('stuck',m,f"select sum(p.request_date<'{P.waiting}'),count(*) from projects p {ST} where p.deleted_at is null and st.name_en in('Accepted','Waiting','Under Review','On Hold')"),
('meet',m,"select m.meeting_date,c.name_ar,cr.name_ar,m.invited_count,m.attendance_count from profession_meetings m join cities c on c.id=m.city_id left join careers cr on cr.id=m.career_id where m.deleted_at is null and m.meeting_date is not null order by 1,2"),
('chal',m,"select challenge,sum(coalesce(challenge_count,1)) from profession_meeting_challenges where deleted_at is null and challenge is not null group by 1"),
('train',m,"select count(*) from profession_meeting_participants pp join profession_questions q on q.id=pp.profession_question_id where pp.deleted_at is null and q.number=20"),
('asOf',m,f"select max(taken_on) from loans where deleted_at is null and taken_on<'{P.end}'"),
('sz',s,f"select year(entry_time),month(entry_time),center_id,count(*) from hcsz_student_entries where entry_time>='{Y-2}-01-01' and entry_time<'{P.end}' group by 1,2,3"),
('szS',s,f"select year(entry_time),count(distinct student_id) from hcsz_student_entries where entry_time>='{Y-2}-01-01' and entry_time<'{P.end}' group by 1"),
('szY',s,f"select year(entry_time),center_id,count(distinct student_id) from hcsz_student_entries where entry_time>='{Y-2}-01-01' and entry_time<'{P.end}' group by 1,2"),
('szC',s,"select id,json_unquote(json_extract(name,'$.ar')) from hcsz_centers order by id"),
('regular',s,f"select sum(n>=21),count(*),sum(if(n>=21,v,0)),sum(v) from (select student_id,count(distinct date(entry_time)) n,count(*) v from hcsz_student_entries where entry_time>='{P.start}' and entry_time<'{P.end}' group by 1) t"),
('returned',s,f"select count(distinct a.student_id),count(distinct b.student_id) from (select distinct student_id from hcsz_student_entries where entry_time>='{P.before}' and entry_time<'{P.half_before}') a left join (select distinct student_id from hcsz_student_entries where entry_time>='{P.start}' and entry_time<'{P.half}') b on a.student_id=b.student_id"),
]
with ThreadPoolExecutor(6) as pool:
    linked = pool.submit(cross, P)
    D = dict(pool.map(q, Q))
    X = linked.result()

rates = Rates((r[0], r[1], r[7]) for r in D['loans'])
fund=defaultdict(lambda:[set(),0,0]);fm=defaultdict(lambda:[set(),0,0]);bad=0
for y,mo,c,d,p,cur,a,r in D['loans']:
    x=rates.at(y,mo,r); bad+=not plausible(r)
    usd,syp=(a,a*x) if cur=='USD' else (a/x,a)
    for g,k in((fund,(y,c,d)),(fm,(y,mo))): g[k][0].add(p);g[k][1]+=syp;g[k][2]+=usd
rel=defaultdict(lambda:[0,0]);fb=0
for y,mo,r,a in D['rel']:
    x=rates.at(y,mo,r); fb+=not plausible(r)
    rel[(y,mo)][0]+=a;rel[(y,mo)][1]+=a/x
H = {}
H['fund'] = [[*k, len(v[0]), round(v[1]), round(v[2])] for k, v in sorted(fund.items())]
H['fundM'] = [[*k, len(v[0]), round(v[1]), round(v[2])] for k, v in sorted(fm.items()) if k[0] >= Y - 2]
H['relief'] = [[*r, round(rel[(r[0], r[1])][1])] for r in D['reliefM']]
for k in ('repay', 'sz', 'szS', 'szY', 'szC', 'visits', 'cover', 'apply', 'risk', 'szc', 'szd'):
    H[k] = D[k]
H['sub'] = [[CATEGORY.get(n, n), a, b] for n, a, b in D['sub']]
heat, days = defaultdict(dict), {(r[0], r[1]): r[2] for r in D['days']}
for c, d, h, n in D['entries']:
    heat[c][(d, h)] = n
# entries per open day: Saturday first, 9:00 to 20:00
H['szh'] = {str(c): [[round(v.get((d, h), 0) / max(days.get((c, d), 1), 1), 1) for h in range(9, 21)] for d in (7, 1, 2, 3, 4, 5, 6)] for c, v in heat.items()}
H.update(X)
H['pay'] = [[CATEGORY.get(n, n), a, b] for n, a, b in X['pay']]
H['alive'] = [[c, d, KIND.get(k, 'غير محدد'), a, b] for c, d, k, a, b in D['alive']]
waits = defaultdict(list)
for y, c, days in D['waits']:
    waits[(y, '*')].append(days)
    if y >= Y - 1:
        waits[(y, c)].append(days)
H['wait'] = [[*k, len(v), S.median_low(v)] for k, v in sorted(waits.items())]
H['meet'] = [[a, b, CAREER.get(c, c), i, n] for a, b, c, i, n in D['meet']]
challenges = defaultdict(int)
for c, n in D['chal']:
    challenges[CHALLENGE.get(c, c)] += n
challenges.pop(None, None)
H['chal'] = [list(r) for r in sorted(challenges.items(), key=lambda r: -r[1])[:6]]
H['relFam'] = dict(zip(('all', 'has65', 'noWork', 'alone65', 'kids', 'kidsFam', 'youth'), D['relFam'][0]))
got, planned, until = D['arrived'][0]
H['asOf'] = {'micro': D['asOf'][0][0], 'relief': min(until, str(P.end - timedelta(1))), 'sz': str(P.study)}
H['year'] = Y
H['span'] = span(date(Y, 1, 1), date(Y, 12, 1), P)
H['dates'] = {'visits': str(P.micro), 'yearAgo': str(P.year_ago), 'due': str(P.due), 'dueYear': P.due_year, 'half': (P.half.month, P.half.day) == (7, 1), 'closed': P.closed}
core, students, core_visits, all_visits = D['regular'][0]
before, back = D['returned'][0]
H['facts'] = {
    'arrived': [got, planned], 'left': [X['journey'][4], X['journey'][3]], 'stuck': D['stuck'][0],
    'unvisited': [sum(r[2] - r[1] for r in D['cover']), sum(r[2] for r in D['cover'])],
    'regular': [core, students], 'regularVisits': [core_visits, all_visits], 'returned': round(100 * back / before),
    'wantTraining': D['train'][0][0], 'reliefFamilies': H['relFam']['all'], 'booklets': H.pop('booklets'),
}
FILE.parent.mkdir(parents=True, exist_ok=True)
FILE.write_text(json.dumps(H, ensure_ascii=False, separators=(',', ':')), encoding='utf-8')
print('loans without a usable rate:', bad, '| relief groups without one:', fb)
print('Board year:', Y, '| newest day in each program:', *(f'{k} {d}' for k, d in P.last.items()))
print('USD in the year:', sum(r[5] for r in H['fund'] if r[0] == Y) + sum(r[4] for r in H['relief'] if r[0] == Y))
