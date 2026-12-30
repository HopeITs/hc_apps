"""Aggregates that need more than one program. Read only: identity values stay in memory, only counts are returned."""
import re
from collections import Counter, defaultdict
from concurrent.futures import ThreadPoolExecutor
from db import query, MICRO, RELIEF, STUDY

STATE = "join project_state_history h on h.project_id=p.id and h.is_current=1 and h.deleted_at is null join project_states st on st.id=h.project_state_id"
FUNDED = {'Financed', 'Finished', 'Canceled', 'Cancelled', 'Closed'}
ALIVE = {'Financed', 'Finished'}


def digits(v):
    return re.sub(r'\D', '', str(v or '').translate(str.maketrans('٠١٢٣٤٥٦٧٨٩', '0123456789')))


def national(v):
    """Ten digits are a number that lost its leading zero (most of Relief's came through Excel)."""
    d = digits(v)
    return '0' + d if len(d) == 10 else d


def booklet(v):
    """Without the leading zeros that some records lost."""
    return digits(v).lstrip('0')


def valid(values):
    """National numbers that can identify one person: 11 digits, not one repeated digit, and not shared by more than 3 records."""
    n = Counter(values)
    return {v for v, c in n.items() if len(v) == 11 and len(set(v)) > 2 and c <= 3}


def cross(P):
    Q = {
        'rp': (RELIEF, "select fm.family_id,coalesce(p.national_number,''),year(p.birth_date) from family_members fm join people p on p.id=fm.person_id and p.deleted_at is null where fm.deleted_at is null and fm.left_on is null"),
        'rf': (RELIEF, "select f.id,coalesce(f.booklet_number,''),exists(select 1 from family_enrollments e where e.family_id=f.id and e.is_active=1 and e.deleted_at is null) from families f where f.deleted_at is null"),
        'listed': (RELIEF, f"select distinct i.family_id from distributions d join distribution_partners dp on dp.distribution_id=d.id and dp.deleted_at is null join payout_list_items i on i.distribution_partner_id=dp.id and i.deleted_at is null where d.deleted_at is null and d.distributed_on>='{P.start}' and d.distributed_on<'{P.end}'"),
        'mp': (MICRO, "select p.id,coalesce(p.national_number,'') from people p where p.deleted_at is null"),
        'mf': (MICRO, "select fm.person_id,fm.family_id,coalesce(f.family_number,'') from family_members fm join families f on f.id=fm.family_id and f.deleted_at is null where fm.deleted_at is null"),
        'ma': (MICRO, f"select pa.person_id,p.id,st.name_en from project_applicants pa join projects p on p.id=pa.project_id and p.deleted_at is null {STATE} where pa.deleted_at is null"),
        'sz': (STUDY, f"select s.id,coalesce(s.national_number,''),exists(select 1 from hcsz_student_entries e where e.student_id=s.id and e.entry_time>='{P.start}' and e.entry_time<'{P.end}') from hcsz_students s"),
        'pay': (MICRO, f"select ps.name_ar,sum(i.is_paid=1),count(*) from projects p {STATE} join project_subcategories ps on ps.id=p.project_subcategory_id join loans l on l.project_id=p.id and l.deleted_at is null join loan_installments i on i.loan_id=l.id and i.deleted_at is null and i.due_on<'{P.due}' where p.deleted_at is null group by 1"),
    }
    with ThreadPoolExecutor(5) as pool:
        D = dict(zip(Q, pool.map(lambda a: query(*a), Q.values())))

    nr = valid([national(r[1]) for r in D['rp']])
    nm = valid([national(r[1]) for r in D['mp']])
    ns = valid([national(r[1]) for r in D['sz']])

    # Micro person -> national number, family booklet
    mnn = {r[0]: national(r[1]) for r in D['mp']}
    mfam, mbook = defaultdict(set), {}
    for person, family, book in D['mf']:
        mfam[person].add(family)
        mbook[family] = booklet(book)
    members = defaultdict(set)
    for person, fams in mfam.items():
        for f in fams:
            members[f].add(person)

    rnn = defaultdict(set)
    for fam, n, _ in D['rp']:
        if national(n) in nr:
            rnn[national(n)].add(fam)
    books = Counter(booklet(r[1]) for r in D['rf'])
    rbook = {booklet(r[1]): r[0] for r in D['rf'] if len(booklet(r[1])) >= 5 and books[booklet(r[1])] == 1}
    active = {r[0] for r in D['rf'] if int(r[2])}

    # project -> relief families reached through a member's national number or the family booklet
    applied, funded, alive = set(), set(), set()
    for person, project, state in D['ma']:
        hit = set()
        for f in mfam.get(person, ()):
            if mbook[f] in rbook:
                hit.add(rbook[mbook[f]])
            for q in members[f]:
                if mnn.get(q) in rnn:
                    hit |= rnn[mnn[q]]
        if mnn.get(person) in rnn:
            hit |= rnn[mnn[person]]
        applied |= hit
        if state in FUNDED:
            funded |= hit
        if state in ALIVE:
            alive |= hit

    listed = {r[0] for r in D['listed']}
    year = lambda v: None if v in ('NULL', None, '') else int(v)
    sz_now = {national(r[1]) for r in D['sz'] if int(r[2])} & ns
    youth = [national(r[1]) for r in D['rp'] if r[0] in listed and year(r[2]) and 18 <= P.y - year(r[2]) <= 30]
    a, b, c = nm, nr, ns
    return {
        'journey': [len(D['rf']), len(applied), len(funded), len(alive), len(alive - active)],
        'booklets': len({k for k in mbook.values() if len(k) >= 5} & {k for k in books if len(k) >= 5}),
        'overlap': {'micro': len(a), 'relief': len(b), 'study': len(c), 'mr': len((a & b) - c), 'ms': len((a & c) - b), 'rs': len((b & c) - a), 'mrs': len(a & b & c)},
        'youth': [len(youth), sum(n in nr for n in youth), sum(n in ns for n in youth), sum(n in sz_now for n in youth)],
        'pay': [[r[0], int(r[1]), int(r[2])] for r in D['pay']],
    }


if __name__ == '__main__':
    import sys
    from period import period
    sys.stdout.reconfigure(encoding='utf-8')
    for k, v in cross(period()).items():
        print(k, v)
