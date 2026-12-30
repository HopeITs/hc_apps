"""The board's figures for any run of months, beside the same months one year earlier. Read only, totals only.

    span.py 2026-03 2026-05        prints one JSON object (the site keeps it until the next refresh)

Only what really belongs to a period is counted here. Figures that describe today (late projects, open
applications, families that left Relief) stay in collect.py and do not change with the filter.
"""
import json
import sys
from collections import defaultdict
from concurrent.futures import ThreadPoolExecutor
from datetime import date, timedelta

from db import MICRO, RELIEF, STUDY, query
from money import Rates
from period import months_back, period, same_day

FUNDED = "st.name_en in('Financed','Finished','Canceled','Cancelled','Closed')"
STATE = "join project_state_history h on h.project_id=p.id and h.is_current=1 and h.deleted_at is null join project_states st on st.id=h.project_state_id"
PAID = "from distributions d join distribution_partners dp on dp.distribution_id=d.id and dp.deleted_at is null join payout_list_items i on i.distribution_partner_id=dp.id and i.deleted_at is null where d.deleted_at is null"
DONOR = "coalesce(d.name_ar,'غير محدد')"


def number(v):
    if v == 'NULL':
        return 0
    try:
        return int(v)
    except ValueError:
        try:
            return float(v)
        except ValueError:
            return v


def rows(db, sql):
    return [[number(v) for v in r] for r in query(db, sql)]


def queries(name, a, b, P):
    """a: first day, b: the day after the last one, for one window."""
    first = "(select project_id,min(taken_on) t from loans where deleted_at is null group by 1) f on f.project_id=p.id"
    due = min(b, P.due)
    return {
        (name, 'loans'): (MICRO, f"select year(l.taken_on),month(l.taken_on),c.name_ar,{DONOR},l.project_id,l.currency,l.amount,l.exchange_rate from loans l join projects p on p.id=l.project_id and p.deleted_at is null join cities c on c.id=l.city_id left join donors d on d.id=p.donor_id where l.deleted_at is null and l.taken_on>='{a}' and l.taken_on<'{b}'"),
        (name, 'alive'): (MICRO, f"select {DONOR},sum(st.name_en in('Financed','Finished')),count(*) from projects p {STATE} join {first} left join donors d on d.id=p.donor_id where p.deleted_at is null and {FUNDED} and f.t>='{a}' and f.t<'{b}' group by 1"),
        (name, 'repay'): (MICRO, f"select {DONOR},sum(i.is_paid=1),count(*) from loan_installments i join loans l on l.id=i.loan_id and l.deleted_at is null join projects p on p.id=l.project_id and p.deleted_at is null left join donors d on d.id=p.donor_id where i.deleted_at is null and i.due_on>='{a}' and i.due_on<'{due}' group by 1"),
        (name, 'visits'): (MICRO, f"select c.name_ar,count(*) from me_visits v join cities c on c.id=v.city_id where v.deleted_at is null and v.visit_date>='{a}' and v.visit_date<'{b}' group by 1"),
        (name, 'meet'): (MICRO, f"select count(*),coalesce(sum(invited_count),0),coalesce(sum(attendance_count),0) from profession_meetings where deleted_at is null and meeting_date>='{a}' and meeting_date<'{b}'"),
        (name, 'relief'): (RELIEF, f"select year(d.distributed_on),month(d.distributed_on),d.exchange_rate,sum(i.amount) {PAID} and d.kind='cash' and i.is_received=1 and d.distributed_on>='{a}' and d.distributed_on<'{b}' group by 1,2,3"),
        (name, 'families'): (RELIEF, f"select count(distinct i.family_id),sum(i.is_received=1),count(*) {PAID} and d.distributed_on>='{a}' and d.distributed_on<'{b}'"),
        (name, 'study'): (STUDY, f"select count(distinct student_id),count(*),count(distinct center_id) from hcsz_student_entries where entry_time>='{a}' and entry_time<'{b}'"),
    }


def window(D, name, rates):
    fund, projects = defaultdict(lambda: [set(), 0, 0]), set()
    for y, mo, city, donor, project, currency, amount, own in D[(name, 'loans')]:
        rate = rates.at(y, mo, own)
        g = fund[(city, donor)]
        g[0].add(project)
        projects.add(project)
        g[1] += amount * rate if currency == 'USD' else amount
        g[2] += amount if currency == 'USD' else amount / rate
    relief = [(a, a / rates.at(y, mo, own)) for y, mo, own, a in D[(name, 'relief')]]
    families, received, planned = D[(name, 'families')][0]
    meetings, invited, attended = D[(name, 'meet')][0]
    return {
        'fund': [[*k, len(v[0]), round(v[1]), round(v[2])] for k, v in sorted(fund.items())],
        'relief': [round(sum(r[0] for r in relief)), round(sum(r[1] for r in relief))],
        'projects': len(projects), 'alive': D[(name, 'alive')], 'repay': D[(name, 'repay')], 'visits': D[(name, 'visits')],
        'families': families, 'arrived': [received, planned], 'meet': [meetings, invited, attended], 'study': D[(name, 'study')][0],
    }


def span(first, last, P):
    """first, last: the first day of the first and of the last month."""
    end = months_back(last, -1)
    known = {
        'micro': P.entered,
        # Relief: up to the end of the newest month in which someone received; later lists are only planned.
        'relief': min(months_back(P.last['relief'], -1) - timedelta(1), P.today),
        'study': P.last['sz'],
    }
    side = {MICRO: 'micro', RELIEF: 'relief', STUDY: 'study'}
    Q = {}
    for name, back in (('now', 0), ('before', 1), ('like', 1)):
        a, b = same_day(first, years=back), same_day(end, years=back)
        for db, program in side.items():
            stop = min(end, known[program] + timedelta(1))
            # "like" stops where this year's figures stop, so an unfinished period is never compared with a whole one.
            to = b if name == 'before' else max(a, same_day(stop - timedelta(1), years=back) + timedelta(1)) if name == 'like' else max(a, stop)
            Q |= {k: v for k, v in queries(name, a, to, P).items() if v[0] == db}
    Q['rates'] = (MICRO, "select year(taken_on),month(taken_on),exchange_rate from loans where deleted_at is null and taken_on is not null")
    with ThreadPoolExecutor(6) as pool:
        D = dict(zip(Q, pool.map(lambda a: rows(*a), Q.values())))
    rates = Rates(D['rates'])
    return {
        'from': f'{first:%Y-%m}', 'to': f'{last:%Y-%m}',
        'known': {k: str(v) for k, v in known.items()}, 'has': {k: v >= first for k, v in known.items()},
        'whole': {k: v >= end - timedelta(1) for k, v in known.items()}, 'due': str(P.due),
        **{name: window(D, name, rates) for name in ('now', 'before', 'like')},
    }


if __name__ == '__main__':
    sys.stdout.reconfigure(encoding='utf-8')
    a, b = (date.fromisoformat(x + '-01') for x in sys.argv[1:3])
    print(json.dumps(span(a, b, period()), ensure_ascii=False, separators=(',', ':')))
