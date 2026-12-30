/* Report engine: a small recipe {m,d,y,c,n,p,t} becomes figures, then a drawing. Data keys stay Arabic inside; T() only for display. */
import { $, BEFORE, H, MD, T, Y, YR, day, esc, gsap, nf, rtl, side, still, uniq } from './lib';

export const MP = 'المشاريع الصغيرة', RL = 'الإغاثة', CPL = 'Caritas Poland';
const MN = ['', 'ك2|short', 'شباط|short', 'آذار|short', 'نيسان|short', 'أيار|short', 'حزيران|short', 'تموز|short', 'آب|short', 'أيلول|short', 'ت1|short', 'ت2|short', 'ك1|short'].map((m) => T(m));
export const F = [...H.fund.map((r) => ({ p: MP, year: r[0], city: r[1], donor: r[2], prj: r[3], syp: r[4], usd: r[5] })), ...uniq(H.relief.map((r) => r[0])).map((y) => ({ p: RL, year: y, city: null, donor: CPL, prj: 0, usd: H.relief.filter((r) => r[0] === y).reduce((a, r) => a + r[4], 0), syp: H.relief.filter((r) => r[0] === y).reduce((a, r) => a + r[2], 0) }))];
const FM = [...H.fundM.map((r) => ({ p: MP, year: r[0], month: r[1], prj: r[2], syp: r[3], usd: r[4] })), ...H.relief.map((r) => ({ p: RL, year: r[0], month: r[1], prj: 0, syp: r[2], usd: r[4] }))];
const AL = H.alive.map((r) => ({ city: r[0], donor: r[1], cat: r[2], a: r[3], b: r[4] })), RP = H.repay.map((r) => ({ year: r[0], city: r[1], donor: r[2], a: r[3], b: r[4] }));
const VS = H.visits.map((r) => ({ year: r[0], month: r[1], city: r[2], v: r[3] })), EXT = { cover: (r) => [r[1], r[2]], risk: (r) => [r[2], r[1]], apply: (r) => [r[1], r[2]] };
const CN = Object.fromEntries(H.szC), SZ = H.sz.map((r) => ({ year: r[0], month: r[1], center: CN[r[2]], v: r[3] }));
export const DIM = { donor: T('الممول'), city: T('المدينة'), program: T('البرنامج'), cat: T('نوع المشروع'), center: T('المركز'), sub: T('المهنة'), year: T('السنة'), month: T('الشهر') };
export const TYPE = { bars: T('أعمدة'), share: T('حصص من المجموع'), cmp: T('مقارنة {p} مع {y}', YR), heat: T('جدول حراري'), line: T('خط زمني'), num: T('رقم واحد'), table: T('جدول') };
const FUND = ['donor', 'city', 'program', 'year', 'month'], both = T('المشاريع الصغيرة والإغاثة'), mp = T(MP);
// How far each program's figures go.
const TO = { a: day(H.asOf.micro), b: day(H.asOf.relief) }, SZTO = { d: day(H.asOf.sz) }, SZM = Math.max(1, +H.asOf.sz.slice(5, 7) - (new Date(Date.parse(H.asOf.sz) + 864e5).getUTCDate() === 1 ? 0 : 1));
export const MEAS = {
    syp: { n: T('المبلغ الممول بالليرة'), s: both, dims: FUND, u: 'syp', sum: 1, f: ['p', 'c', 'n'], src: T('المبالغ بالدولار محوّلة بسعرها المسجّل. المشاريع حتى {a}، والإغاثة حتى {b}.', TO) },
    usd: { n: T('المبلغ الممول بالدولار'), s: both, dims: FUND, u: '$', sum: 1, f: ['p', 'c', 'n'], src: T('كل قرض بسعره المسجّل، ووسيط الشهر حيث السعر ناقص. المشاريع حتى {a}، والإغاثة حتى {b}.', TO) },
    cost: { n: T('كلفة كل مشروع ما زال مستمراً'), s: mp, dims: ['donor', 'city'], u: '$', f: [], noy: 1, src: T('كل ما موّلناه منذ 2018 مقسوماً على المشاريع المستمرة أو المنتهية بنجاح.') },
    prj: { n: T('عدد المشاريع الممولة'), s: mp, dims: ['donor', 'city', 'year', 'month'], u: T('مشروع'), sum: 1, f: ['c', 'n'], src: T('حسب تاريخ القرض، حتى {a}.', TO) },
    alive: { n: T('نسبة المشاريع المستمرة'), s: mp, dims: ['donor', 'city', 'cat', 'sub'], u: '%', pct: 1, f: ['c', 'n'], noy: 1, src: T('المستمر أو المنتهي بنجاح، من كل ما مُوّل.') },
    apply: { n: T('نسبة الطلبات التي مُوّلت'), s: mp, dims: ['year'], u: '%', pct: 1, f: [], src: T('حسب سنة تقديم الطلب. طلبات {p} و{y} ما زال قسم منها مفتوحاً.', YR) },
    visits: { n: T('زيارات متابعة المشاريع'), s: mp, dims: ['city', 'year', 'month'], u: T('زيارة'), sum: 1, f: ['c'], src: T('زيارات المتابعة بعد التمويل، حتى {d}.', { d: day(H.dates.visits) }) },
    cover: { n: T('نسبة المشاريع التي زرناها خلال سنة'), s: mp, dims: ['city'], u: '%', pct: 1, f: [], noy: 1, src: T('المشاريع الممولة القائمة، من {a} إلى {b}.', { a: day(H.dates.yearAgo), b: day(H.dates.visits) }) },
    risk: { n: T('نسبة المتأخرين بالسداد الذين لم نزرهم منذ سنة'), s: mp, dims: ['city'], u: '%', pct: 1, f: [], noy: 1, src: T('المدن التي فيها أقل من 20 مشروعاً متأخراً لا تظهر.') },
    repay: { n: T('نسبة الأقساط المسددة'), s: mp, dims: ['donor', 'city', 'year'], u: '%', pct: 1, f: ['c', 'n'], src: T('الأقساط التي استحقت قبل {m} {y}، حتى لا يُحسب التأخير القصير.', { m: MD[+H.dates.due.slice(5, 7)], y: H.dates.due.slice(0, 4) }) },
    wait: { n: T('أيام الانتظار من الطلب إلى التمويل'), s: mp, dims: ['year', 'city'], u: T('يوماً'), f: [], src: T('الوسيط: نصف المشاريع انتظر أقل من هذا الرقم ونصفها أكثر.') },
    fam: { n: T('عائلات استلمت مساعدة'), s: T(RL), dims: ['month'], u: T('عائلة'), f: [], src: T('المساعدات النقدية المستلمة، حتى {b}.', TO) },
    szv: { n: T('زيارات المراكز'), s: 'Study Zone', dims: ['month', 'center', 'year'], u: T('زيارة'), sum: 1, f: [], src: T('نسخة Study Zone حتى {d}.', SZTO) },
    szs: { n: T('عدد الطلاب'), s: 'Study Zone', dims: ['center', 'year'], u: T('طالباً'), f: [], src: T('كل طالب مرة واحدة ضمن المركز أو السنة. نسخة حتى {d}.', SZTO) },
};
const TIME = ['year', 'month'], MONEY = ['syp', 'usd'];
/** The years a measure can show, newest first. Instalments are judged three months late, so early in a year they stop at the one before. */
export const yearsOf = (m) => { const top = m === 'repay' ? Math.min(Y, H.dates.dueYear) : Y; return [Y, BEFORE, Y - 2].filter((y) => y <= top && (m !== 'wait' || y >= BEFORE)); };
/** As it is stored: a report about the current year keeps no year, so it follows the board into the next one. */
export const slim = ({ y, ...s }) => (!y || y === yearsOf(s.m)[0] ? s : { ...s, y });
export const CITIES = uniq(H.fund.map((r) => r[1])), DONORS = uniq(H.fund.filter((r) => r[0] >= Y - 2).map((r) => r[2]));

export function types(s) {
    const m = MEAS[s.m];
    if (TIME.includes(s.d)) return ['line', 'bars', 'num', 'table'];
    const t = ['bars'];
    if (m.sum) t.push('share');
    if (['syp', 'usd', 'prj', 'repay', 'szv', 'visits'].includes(s.m)) t.push('cmp');
    if (['donor', 'city'].includes(s.d) && ['syp', 'usd', 'prj', 'alive', 'repay'].includes(s.m) && s.p !== RL) t.push('heat');
    return [...t, 'num', 'table'];
}
/** Corrects a choice that cannot be drawn instead of showing an error. */
export function fix(s) {
    s = { ...s };
    if (!MEAS[s.m]) s.m = 'syp';
    const years = yearsOf(s.m);
    if (!years.includes(s.y)) s.y = s.y < years.at(-1) ? years.at(-1) : years[0];
    const m = MEAS[s.m];
    if (!m.dims.includes(s.d)) s.d = m.dims[0];
    ['p', 'c', 'n'].forEach((k) => { if (!s[k] || !m.f.includes(k) || (s.d === 'month' && k !== 'p')) delete s[k]; });
    if (s.d === 'city') delete s.c;
    if (s.d === 'sub') { delete s.c; delete s.n; }
    if (s.d === 'donor') delete s.n;
    if (s.d === 'program') delete s.p;
    if (s.p === RL) delete s.c;
    const list = types(s);
    if (!list.includes(s.t)) s.t = list[0];
    if (s.t === 'heat') { delete s.c; delete s.n; if (MONEY.includes(s.m)) s.p = MP; }
    return s;
}
export const srcOf = (s) => {
    const m = MEAS[s.m], partial = H.dates.closed ? '' : ` ${T('سنة {y} غير مكتملة.', YR)}`;
    return `${m.s}. ${m.src}${s.t === 'cmp' ? (s.m === 'szv' ? ` ${T('المقارنة من كانون الثاني إلى {m} من كل سنة.', { m: MD[SZM] })}` : s.m === 'repay' ? '' : partial) : s.d === 'year' && m.sum ? partial : ''}`;
};
export const usesYear = (s) => !MEAS[s.m].noy && s.d !== 'year' && s.t !== 'cmp';
const NOCITY = 'الإغاثة (بلا تقسيم مدن)';

export function rowsOf(s, y, by) {
    const k = by || s.d, g = new Map(), m = MEAS[s.m];
    const ok = (r) => (!s.c || r.city === s.c) && (!s.n || r.donor === s.n) && (!s.p || r.p === s.p);
    const add = (key, a, b) => { const o = g.get(key) || { k: key, a: 0, b: 0 }; o.a += a; o.b += b; g.set(key, o); };
    const key = (r) => (k === 'program' ? r.p : k === 'city' ? r.city || NOCITY : r[k]);
    if (['syp', 'usd', 'prj'].includes(s.m)) (k === 'month' ? FM : F).filter((r) => ok(k === 'month' ? { ...r, city: s.c, donor: s.n } : r) && (k === 'year' || r.year === y) && (s.c ? r.city : 1)).forEach((r) => add(key(r), r[s.m], 0));
    else if (s.m === 'alive' && k === 'sub') H.sub.forEach((r) => add(r[0], r[1], r[2]));
    else if (EXT[s.m]) H[s.m].forEach((r) => add(r[0], ...EXT[s.m](r)));
    else if (s.m === 'visits') VS.filter((r) => ok(r) && (k === 'year' || r.year === y)).forEach((r) => add(r[k], r.v, 0));
    else if (s.m === 'cost') {
        F.filter((r) => r.p === MP).forEach((r) => add(r[k], r.usd, 0));
        AL.forEach((r) => { const o = g.get(r[k]); if (o) { o.b += r.a; o.n = (o.n || 0) + r.b; } });
        return [...g.values()].filter((o) => o.n >= 20 && o.b).map((o) => ({ k: o.k, v: o.a / o.b, b: o.n })).sort((a, b) => b.v - a.v);
    } else if (s.m === 'alive') AL.filter(ok).forEach((r) => add(r[k], r.a, r.b));
    else if (s.m === 'repay') RP.filter((r) => ok(r) && (k === 'year' || r.year === y)).forEach((r) => add(r[k], r.a, r.b));
    else if (s.m === 'wait') H.wait.filter((r) => (k === 'year' ? r[1] === '*' : r[1] !== '*' && r[0] === y)).forEach((r) => add(k === 'year' ? r[0] : r[1], r[3], 0));
    else if (s.m === 'fam') H.relief.filter((r) => r[0] === y).forEach((r) => add(r[1], r[3], 0));
    else if (s.m === 'szv') SZ.filter((r) => (k === 'year' || r.year === y) && (s.t !== 'cmp' || r.month <= SZM)).forEach((r) => add(r[k], r.v, 0));
    else if (s.m === 'szs') (k === 'year' ? H.szS.map((r) => [r[0], r[1]]) : H.szY.filter((r) => r[0] === y).map((r) => [CN[r[1]], r[2]])).forEach((r) => add(r[0], r[1], 0));
    const L = [...g.values()].map((o) => ({ k: o.k, v: m.pct ? (o.a / o.b) * 100 : o.a, b: o.b })).filter((o) => o.v > 0 && (!m.pct || o.b >= 20));
    return TIME.includes(k) ? L.sort((a, b) => a.k - b.k) : L.sort((a, b) => b.v - a.v);
}
/** short: beside a bar; otherwise with its unit. */
export function val(m, v, short) {
    const u = MEAS[m].u;
    if (u === '%') return `${nf(v)}%`;
    if (u === '$') return short && v >= 1e6 ? T('{n} مليون $', { n: nf(v / 1e6, 2) }) : short && v >= 1e4 ? T('{n} ألف $', { n: nf(v / 1e3) }) : T('{n} $', { n: nf(v) });
    if (u === 'syp') { const n = v >= 1e9 ? T('{n} مليار', { n: nf(v / 1e9, 1) }) : T('{n} مليون', { n: nf(v / 1e6) }); return short ? n : `${n} ${T('ل.س')}`; }
    return short ? nf(v) : `${nf(v)} ${u}`;
}
export function overall(s, y = s.y) {
    const m = MEAS[s.m], add = (R, k) => R.reduce((a, r) => a + r[k], 0);
    if (EXT[s.m]) { const R = H[s.m].map(EXT[s.m]); return (add(R, 0) / add(R, 1)) * 100; }
    if (s.m === 'cost') return add(F.filter((r) => r.p === MP), 'usd') / add(AL, 'a');
    if (m.pct) { const R = (s.m === 'alive' ? AL : RP.filter((r) => s.d === 'year' || r.year === y)).filter((r) => (!s.c || r.city === s.c) && (!s.n || r.donor === s.n)); return (add(R, 'a') / add(R, 'b')) * 100; }
    const L = rowsOf(s, y);
    if (!L.length) return 0;
    if (m.sum) return add(L, 'v');
    if (s.m === 'wait') return H.wait.filter((r) => r[1] === '*' && r[0] <= (s.d === 'year' ? Y : y)).at(-1)[3];
    if (s.m === 'szs') return H.szS.find((r) => r[0] === (s.d === 'year' ? Y : y))[1];
    return L[L.length - 1].v;
}
const pair = (s) => { const y = yearsOf(s.m)[0]; return { y, p: y - 1 }; };
export function title(s) {
    const parts = [s.t === 'num' ? MEAS[s.m].n : T('{m} حسب {d}', { m: MEAS[s.m].n, d: DIM[s.d] })];
    ['p', 'c', 'n'].forEach((k) => { if (s[k]) parts.push(T(s[k])); });
    if (s.t === 'cmp') parts.push(T('{p} و{y}', pair(s)));
    else if (usesYear(s)) parts.push(s.y);
    return parts.join(T('، |comma'));
}
const lab = (s, k) => (s.d === 'month' ? MN[k] : T(k));
const PC = { [MP]: 'var(--ink)', [RL]: 'var(--brand)' }, SHADE = ['var(--brand)', 'var(--ink)', 'var(--mid)', 'var(--rest)', 'var(--track)'];
/** Two ranges with a gap between them, so the figure on the cell is always readable. */
export const heat = (q, from = 8) => `background:color-mix(in srgb,#be1f24 ${Math.round(q > 0.62 ? 82 + ((q - 0.62) / 0.38) * 18 : from + (q / 0.62) * (50 - from))}%,var(--surface));color:${q > 0.62 ? '#fff' : 'var(--ink)'}`;

export function draw(box, s, mini) {
    s = fix(s);
    const m = MEAS[s.m], top = mini ? 4 : 9;
    let L = rowsOf(s, s.y), h = '';
    if (!L.length && s.t !== 'cmp') { box.innerHTML = `<p class="none">${T('لا توجد بيانات لهذا الاختيار. جرّب سنة أخرى أو شِل أحد الشروط.')}</p>`; return s; }
    if (!TIME.includes(s.d) && L.length > top && s.t !== 'table' && s.t !== 'cmp') {
        const rest = L.slice(top);
        L = L.slice(0, top);
        if (m.sum && !mini) L.push({ k: T('{n} غيرها', { n: rest.length }), v: rest.reduce((a, r) => a + r.v, 0), rest: 1 });
    }
    const max = m.pct ? 100 : Math.max(...L.map((r) => r.v), 1);
    if (s.t === 'num') h = `<div class="c-num"><span class="num">${val(s.m, overall(s), true)}</span><span>${m.u === '%' || m.u === '$' ? '' : m.u === 'syp' ? T('ل.س') : m.u}</span></div>`;
    else if (s.t === 'table') h = `<table class="c-tab"><thead><tr><th scope="col">${DIM[s.d]}</th><th scope="col">${m.n}</th></tr></thead><tbody>${L.map((r) => `<tr><th scope="row">${esc(lab(s, r.k))}</th><td>${val(s.m, r.v)}</td></tr>`).join('')}</tbody></table>`;
    else if (s.t === 'bars') h = `<ul class="c-bars">${L.map((r, i) => `<li><span dir="auto">${esc(lab(s, r.k))}</span><i><b class="${i === 0 && !TIME.includes(s.d) ? 'hot' : ''}${r.rest ? ' rest' : ''}" style="width:${Math.max((r.v / max) * 100, 0.6)}%"></b></i><span class="n">${val(s.m, r.v, true)}</span></li>`).join('')}</ul>`;
    else if (s.t === 'share') {
        const all = L.reduce((a, r) => a + r.v, 0), P = L.filter((r) => !r.rest).slice(0, 4), rs = all - P.reduce((a, r) => a + r.v, 0);
        if (rs > all * 0.0005) P.push({ k: 'غيرها', v: rs });
        h = `<div class="c-share" aria-hidden="true">${P.map((r, i) => `<b style="flex:${(r.v / all) * 100} 1 0;background:${PC[r.k] || SHADE[i]}"></b>`).join('')}</div><ul class="c-leg">${P.map((r, i) => `<li><i style="background:${PC[r.k] || SHADE[i]}"></i><span>${esc(T(r.k))}</span><strong>${nf((r.v / all) * 100, r.v / all < 0.01 ? 1 : 0)}%</strong><small>${val(s.m, r.v, true)}</small></li>`).join('')}</ul>`;
    } else if (s.t === 'cmp') {
        const two = pair(s), A = new Map(rowsOf(s, two.p).map((r) => [r.k, r.v])), B = new Map(rowsOf(s, two.y).map((r) => [r.k, r.v]));
        const K = uniq([...B.keys(), ...A.keys()]).map((k) => ({ k, a: A.get(k) || 0, b: B.get(k) || 0 })).sort((x, y) => Math.max(y.a, y.b) - Math.max(x.a, x.b)).slice(0, mini ? 4 : 8);
        const all = K.flatMap((r) => [r.a, r.b]), lo = m.pct ? Math.floor(Math.min(...all) / 10) * 10 : 0, mx = m.pct ? 100 : Math.max(...all), x = (v) => ((v - lo) / (mx - lo)) * 100;
        h = `<p class="c-key"><i class="o"></i>${two.p}<i class="f"></i>${two.y}</p><ul class="c-cmp">${K.map((r) => `<li><span dir="auto">${esc(T(r.k))}</span><i><u style="inset-inline-start:${Math.min(x(r.a), x(r.b))}%;width:${Math.abs(x(r.a) - x(r.b))}%"></u><em class="o" style="inset-inline-start:${x(r.a)}%"></em><em class="f" style="inset-inline-start:${x(r.b)}%"></em></i><span class="n">${val(s.m, r.a, true)} ${rtl ? '←' : '→'} ${val(s.m, r.b, true)}</span></li>`).join('')}</ul>`;
    } else if (s.t === 'heat') {
        const o = s.d === 'donor' ? 'city' : 'donor', cols = rowsOf({ ...s, d: o }, s.y, o).filter((r) => r.k !== NOCITY).slice(0, 6).map((r) => r.k), R = L.filter((r) => !r.rest && r.k !== NOCITY).slice(0, 6);
        const g = R.map((r) => cols.map((c) => { const q = rowsOf({ ...s, [s.d === 'donor' ? 'n' : 'c']: r.k, [o === 'city' ? 'c' : 'n']: c, p: MONEY.includes(s.m) ? MP : undefined }, s.y, s.d)[0]; return q ? q.v : null; }));
        const seen = g.flat().filter((v) => v != null), mx = Math.max(...seen), mn = m.pct ? Math.min(...seen) : 0;
        h = `<div class="c-scroll" tabindex="0" role="region" aria-label="${esc(title(s))}"><table class="c-heat"><thead><tr><td></td>${cols.map((c) => `<th scope="col">${esc(T(c))}</th>`).join('')}</tr></thead><tbody>${R.map((r, i) => `<tr><th scope="row">${esc(T(r.k))}</th>${g[i].map((v) => (v == null ? `<td class="z">${m.pct ? '' : '0'}</td>` : `<td style="${heat(mx === mn ? 1 : (v - mn) / (mx - mn))}">${m.u === 'syp' ? nf(v / 1e9, 1) : val(s.m, v, true)}</td>`)).join('')}</tr>`).join('')}</tbody></table></div>${m.u === 'syp' ? `<p class="note">${T('بمليارات الليرات، المشاريع الصغيرة فقط.')}</p>` : m.pct ? `<p class="note">${T('الخانة الفارغة: أقل من 20 حالة، لا تكفي لنسبة عادلة.')}</p>` : ''}`;
    } else if (s.t === 'line') h = lineChart(L, s, m, mini);
    box.innerHTML = h;
    tips(box);
    return s;
}
function lineChart(L, s, m, mini) {
    const W = 560, Hh = mini ? 150 : 250, pl = 20, pt = mini ? 14 : 34, pb = mini ? 10 : 34, vs = L.map((r) => r.v), hiV = Math.max(...vs), mm = m.pct ? Math.min(...vs) - 3 : 0;
    const X = (i) => { const x = pl + (L.length < 2 ? 0.5 : i / (L.length - 1)) * (W - pl * 2); return rtl ? W - x : x; }, Y = (v) => pt + (1 - (v - mm) / (hiV - mm || 1)) * (Hh - pt - pb);
    const hi = vs.indexOf(hiV), last = L.length - 1, ends = rtl ? ['end', 'start'] : ['start', 'end'], unit = m.u === 'syp' ? T('الأرقام على الخط بمليارات الليرات.') : m.u === '$' ? T('الأرقام على الخط بآلاف الدولارات.') : '';
    const points = L.map((r, i) => {
        const near = i && hi !== last && i === hi && Math.abs(X(hi) - X(last)) < 70, show = (i === hi || i === last || i === 0) && !near;
        return `<g class="pt" data-tip="${lab(s, r.k)}: ${val(s.m, r.v)}"><rect x="${X(i) - W / L.length / 2}" y="0" width="${W / L.length}" height="${Hh}" fill="transparent"/><circle cx="${X(i)}" cy="${Y(r.v)}" r="5" fill="var(--brand)" stroke="var(--surface)" stroke-width="2"/>${show ? `<text x="${X(i)}" y="${Y(r.v) - 13}" text-anchor="${i === 0 ? ends[0] : i === last ? ends[1] : 'middle'}" style="direction:ltr" class="v">${m.u === 'syp' ? nf(r.v / 1e9, 1) : m.u === '$' ? nf(r.v / 1e3) : val(s.m, r.v, true)}</text>` : ''}<text x="${X(i)}" y="${Hh - 10}" text-anchor="middle">${lab(s, r.k)}</text></g>`;
    }).join('');
    return `<div class="c-line"><svg viewBox="0 0 ${W} ${Hh}" role="img" aria-label="${esc(title(s))}: ${L.map((r) => `${lab(s, r.k)} ${val(s.m, r.v, true)}`).join(', ')}"><line x1="${pl}" x2="${W - pl}" y1="${Hh - pb}" y2="${Hh - pb}" stroke="var(--track)"/><path class="ln" d="M${L.map((r, i) => `${X(i).toFixed(1)} ${Y(r.v).toFixed(1)}`).join('L')}" fill="none" stroke="var(--brand)" stroke-width="${mini ? 5 : 3}" stroke-linejoin="round" stroke-linecap="round"/>${mini ? '' : points}</svg></div>${!mini && unit ? `<p class="note">${unit}</p>` : ''}`;
}
function tips(box) {
    const pts = box.querySelectorAll('.pt');
    if (!pts.length) return;
    const line = box.querySelector('.c-line'), tip = document.createElement('div');
    tip.className = 'c-tip';
    tip.hidden = true;
    line.append(tip);
    pts.forEach((p) => {
        p.onclick = p.onpointerenter = () => {
            const b = line.getBoundingClientRect(), c = p.querySelector('circle').getBoundingClientRect();
            tip.textContent = p.dataset.tip;
            tip.hidden = false;
            tip.style.left = `${Math.max(70, Math.min(b.width - 70, c.left - b.left + c.width / 2))}px`;
            tip.style.top = `${c.top - b.top}px`;
        };
        p.onpointerleave = () => { tip.hidden = true; };
    });
}
export function enter(box) {
    if (still) return;
    const b = box.querySelectorAll('.c-bars b,.c-share b'), l = box.querySelector('.ln'), e = box.querySelectorAll('.c-cmp em.f,.c-heat td[style]');
    if (b.length) gsap.from(b, { scaleX: 0, transformOrigin: side, duration: 0.5, stagger: 0.03, ease: 'power3.out', clearProps: 'transform' });
    if (l) { const n = l.getTotalLength(); gsap.fromTo(l, { strokeDasharray: n, strokeDashoffset: n }, { strokeDashoffset: 0, duration: 0.8, ease: 'power2.inOut', clearProps: 'strokeDasharray,strokeDashoffset' }); }
    if (e.length) gsap.from(e, { autoAlpha: 0, duration: 0.3, stagger: 0.015, ease: 'power2.out' });
}
const BASE = [{ m: 'wait', d: 'year', t: 'line' }, { m: 'alive', d: 'donor', t: 'bars' }];
export const startReports = (saved) => (Array.isArray(saved) ? saved : BASE).map((x) => ({ ...x }));
