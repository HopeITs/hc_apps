"""Which year the board speaks about, and up to which day. Everything else in this folder takes its dates from here.

The board moves to a new year on 1 February, when January is complete, and only once all three programs have data
from that year. Until then it keeps showing the whole previous year. So no figure is ever counted from a few days.
"""
import os
from datetime import date, datetime, timedelta
from types import SimpleNamespace

from db import MICRO, RELIEF, STUDY, query


def reporting_year(today, last_days):
    """last_days: the newest day recorded in each program."""
    return min([today.year if today.month > 1 else today.year - 1, *(d.year for d in last_days)])


def months_back(day, n):
    """First day of the month, n months before."""
    k = day.year * 12 + day.month - 1 - n
    return date(k // 12, k % 12 + 1, 1)


def same_day(day, years=0, months=0):
    """The same day in an earlier month or year; 29 February becomes the 28th, and so on."""
    first = months_back(day, years * 12 + months)
    return min(first + timedelta(day.day - 1), months_back(first, -1) - timedelta(1))


def period():
    # BOARD_TODAY=2027-02-05 shows what the board would count on that day, from the data entered until then.
    today = date.fromisoformat(os.environ.get('BOARD_TODAY') or date.today().isoformat())
    tomorrow = today + timedelta(1)
    newest = lambda db, sql: datetime.fromisoformat(query(db, sql)[0][0]).date()
    # Micro keeps its times in UTC.
    entered = newest(MICRO, "select date_add(greatest((select max(created_at) from me_visits),(select max(created_at) from loans)),interval 3 hour)")
    last = {
        'micro': newest(MICRO, f"select max(taken_on) from loans where deleted_at is null and taken_on<'{tomorrow}'"),
        'relief': newest(RELIEF, f"select max(d.distributed_on) from distributions d join distribution_partners dp on dp.distribution_id=d.id and dp.deleted_at is null join payout_list_items i on i.distribution_partner_id=dp.id and i.deleted_at is null where d.deleted_at is null and i.is_received=1 and d.distributed_on<'{tomorrow}'"),
        'sz': newest(STUDY, f"select max(entry_time) from hcsz_student_entries where entry_time<'{tomorrow}'"),
    }
    y = reporting_year(today, last.values())
    end = min(tomorrow, date(y + 1, 1, 1))
    micro = min(entered, end - timedelta(1))
    study = min(last['sz'], end - timedelta(1))
    half = min(study, date(y, 6, 30))
    due = months_back(micro, 3)
    return SimpleNamespace(
        today=today, entered=min(entered, today), y=y, start=date(y, 1, 1), before=date(y - 1, 1, 1), end=end, last=last, closed=today.year > y,
        micro=micro, year_ago=same_day(micro, years=1), waiting=same_day(micro, months=6),
        due=due, due_year=(due - timedelta(1)).year,  # instalments are judged three months after they are due
        study=study, study_before=same_day(study, years=1) + timedelta(1),
        half=half + timedelta(1), half_before=same_day(half, years=1) + timedelta(1),
    )


if __name__ == '__main__':
    d = date
    assert reporting_year(d(2026, 12, 30), [d(2026, 7, 7), d(2026, 11, 24)]) == 2026
    assert reporting_year(d(2027, 1, 31), [d(2027, 1, 30)]) == 2026, 'January still shows the whole last year'
    assert reporting_year(d(2027, 2, 1), [d(2027, 1, 30), d(2027, 1, 8)]) == 2027
    assert reporting_year(d(2027, 2, 1), [d(2027, 1, 30), d(2026, 7, 7)]) == 2026, 'one program without new data holds the year'
    assert reporting_year(d(2035, 6, 1), [d(2035, 5, 1)]) == 2035
    assert months_back(d(2026, 12, 3), 3) == d(2026, 9, 1) and months_back(d(2027, 2, 5), 3) == d(2026, 11, 1)
    assert same_day(d(2028, 2, 29), years=1) == d(2027, 2, 28) and same_day(d(2026, 12, 3), months=6) == d(2026, 6, 3)
    print('period rules hold')
