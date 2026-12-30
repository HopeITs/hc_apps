import { $, $$, D, H, MD, T, boot, day, esc, facts, fmt, growBars, gsap, nf, pc, pressed, rowsPick, rtl, save, side, still, sum, swap, toast, uniq } from './lib';
import { CPL, MP, RL, draw, fix, rowsOf, slim, srcOf, startReports, title, val } from './engine';

/* ---------- figures ---------- */
const mi = T('المصدر: نسخة المشاريع الصغيرة.'), re = T('المصدر: نسخة الإغاثة.'), K = H.facts;
// The chosen months (S.now), the same months a year earlier, and "like": those months only up to the day our data reaches.
const own = !!boot.span, S = boot.span || H.span, N = S.now, PR = { y: boot.label, p: boot.before }, monthOf = (iso) => MD[+iso.slice(5, 7)];
const total = (rows, k) => sum(rows, (r) => r[k]), of = (a, b) => ({ a: fmt(a), b: fmt(b) });
const rowsIn = (w) => [...w.fund.map((r) => ({ p: MP, city: r[0], donor: r[1], prj: r[2], syp: r[3], usd: r[4] })), ...(w.relief[0] ? [{ p: RL, city: null, donor: CPL, prj: 0, syp: w.relief[0], usd: w.relief[1] }] : [])];
const alive = total(H.alive, 3), funded = total(H.alive, 4), aliveNow = total(N.alive, 1), fundedNow = total(N.alive, 2);
const now = rowsIn(N), all6 = sum(now, (r) => r.syp), top2 = uniq(now.map((r) => r.donor)).map((d) => [d, sum(now.filter((r) => r.donor === d), (r) => r.syp)]).sort((a, b) => b[1] - a[1]).slice(0, 2);
// Without a filter: the last year whose instalments are three months old. With one: the instalments of its months.
const dueY = H.dates.dueYear, dueIn = (y) => { const r = H.repay.filter((x) => x[0] === y); return [total(r, 3), total(r, 4)]; };
const paid = own ? [total(N.repay, 1), total(N.repay, 2)] : dueIn(dueY - 1), dueNow = own ? paid : dueIn(dueY);
const students = N.study[0], meet = own ? N.meet : [H.meet.length, total(H.meet, 3), total(H.meet, 4)], today = own ? `<small class="today">${T('وضع اليوم')}</small>` : '';
// none: nothing recorded in these months, so there is nothing to show. The account's arrangement keeps its place.
const pride = [
    own ? { id: 'p1', v: N.projects, t: T('مشروعاً صغيراً موّلناه في {y}', PR), d: `${T('كل مشروع أخذ تمويلاً في هذه الفترة.')} ${mi}`, r: 100, none: !N.projects }
        : { id: 'p1', v: funded, t: T('مشروع صغير موّلناه منذ 2018'), d: `${T('كل مشروع حالته ممول أو منتهٍ أو مغلق أو ملغى بعد التمويل.')} ${mi}`, r: 100 },
    own ? { id: 'p2', v: pc(aliveNow, fundedNow), s: '%', t: T('من مشاريع {y} ما زالت مستمرة', PR), d: `${T('{a} من {b} مشروعاً.', of(aliveNow, fundedNow))} ${mi}`, r: pc(aliveNow, fundedNow), none: !fundedNow }
        : { id: 'p2', v: pc(alive, funded), s: '%', t: T('من المشاريع الممولة ما زالت مستمرة'), d: `${T('{a} من {b} مشروعاً.', of(alive, funded))} ${mi}`, r: pc(alive, funded) },
    { id: 'p3', v: pc(...N.arrived), s: '%', t: T('من مساعدات {y} وصلت لأصحابها', PR), d: `${own ? T('{a} من {b} استحقاقاً.', of(...N.arrived)) : T('{a} من {b} استحقاقاً، حتى {d}.', { ...of(...N.arrived), d: day(H.asOf.relief) })} ${re}`, r: pc(...N.arrived), none: !N.arrived[1] },
    { id: 'p4', v: pc(...K.left), s: '%', now: 1, t: T('من عائلات الإغاثة التي موّلنا مشروعها لم تعد فعالة بالإغاثة'), d: T('{a} من {b} عائلة مشروعها مستمر. الرقم لا يثبت وحده أن المشروع هو السبب. المصدر: مقارنة النسختين.', of(...K.left)), r: pc(...K.left) },
    { id: 'p5', v: students, t: T('طالباً زار مراكز Study Zone في {y}', PR), d: own ? T('كل طالب مرة واحدة. المصدر: نسخة Study Zone.') : T('كل طالب مرة واحدة، حتى {d}. المصدر: نسخة Study Zone.', { d: day(H.asOf.sz) }), r: 100, off0: 1, none: !students },
    { id: 'p6', v: pc(...paid), s: '%', t: T('من أقساط {y} سُدّدت', { y: own ? PR.y : dueY - 1 }), d: mi, r: pc(...paid), off0: 1, none: !paid[1] }];
const watch = [
    { id: 'w7', now: 1, a: total(H.risk, 2), b: total(H.risk, 1), l: 15, t: T('مشاريع متأخرة بالسداد ولم نزرها منذ سنة'), q: T('القرار: زيارتها أولاً، قبل الزيارات الدورية. التفصيل حسب المدينة في «المايكرو على الأرض».'), u: T('مشروعاً متأخراً'), src: mi },
    { id: 'w2', now: 1, a: K.stuck[0], b: K.stuck[1], l: 30, t: T('طلبات مشاريع تنتظر أكثر من 6 أشهر'), q: T('القرار: معرفة أين تتوقف الطلبات، وإغلاق القديم منها.'), u: T('طلباً مفتوحاً'), src: mi },
    { id: 'w6', a: sum(top2, (d) => d[1]) / 1e6, b: all6 / 1e6, l: 70, t: T('من تمويل {y} يأتي من ممولين اثنين', PR), q: T('القرار: تنويع مصادر التمويل. الممولان هما {a} و{b}.', { a: top2[0]?.[0] ?? '-', b: top2[1]?.[0] ?? '-' }), u: T('مليون ل.س'), src: T('المصدر: نسختا المشاريع الصغيرة والإغاثة.'), none: top2.length < 2 },
    { id: 'w3', now: 1, a: K.unvisited[0], b: K.unvisited[1], l: 15, t: T('مشاريع ممولة بلا متابعة منذ سنة'), q: T('القرار: جدولة زيارات المتابعة حسب المدينة.'), u: T('مشروعاً حالته ممول'), src: mi },
    { id: 'w4', a: dueNow[1] - dueNow[0], b: dueNow[1], l: 5, t: T('أقساط {y} متأخرة أكثر من 3 أشهر', { y: own ? PR.y : dueY }), q: T('القرار: التواصل مع المتأخرين قبل أن يكبر الدين. لا نحسب التأخير القصير.'), u: T('قسطاً استحق قبل {m}', { m: monthOf(H.dates.due) }), src: mi, none: !dueNow[1] },
    { id: 'w8', a: meet[1] - meet[2], b: meet[1], l: 30, t: T('من المدعوين لاجتماعات المهن لم يحضروا'), q: T('القرار: تغيير موعد الدعوة أو طريقتها، بدءاً بالمدن الأعلى غياباً.'), u: T('مدعواً في {n} اجتماعات', { n: meet[0] }), src: mi, none: !meet[1] }];

// Another period may take a few seconds to count the first time.
const busy = () => { $('.when').classList.add('busy'); $('#vs').innerHTML = `<p role="status">${T('نحسب الفترة…')}</p>`; };
$$('.when a').forEach((a) => a.addEventListener('click', (e) => e.ctrlKey || e.metaKey || busy()));
$('.pickw form').addEventListener('submit', busy);
addEventListener('pageshow', (e) => e.persisted && location.reload());
document.addEventListener('click', (e) => e.target.closest('.pickw') || $('.pickw').removeAttribute('open'));
document.addEventListener('keydown', (e) => e.key === 'Escape' && $('.pickw').removeAttribute('open'));

/* ---------- beside the same months a year earlier ---------- */
(() => {
    const L = S.like, W = [['micro', T('المشاريع الممولة'), N.projects, L.projects], ['micro', T('تمويل المشاريع بالدولار'), total(N.fund, 4), total(L.fund, 4)], ['relief', T('مساعدات الإغاثة بالدولار'), N.relief[1], L.relief[1]], ['micro', T('زيارات المتابعة'), total(N.visits, 1), total(L.visits, 1)], ['study', T('طلاب Study Zone'), N.study[0], L.study[0]]];
    const NAME = { micro: T(MP), relief: T(RL), study: 'Study Zone' }, show = boot.long ? [] : W.filter(([k, , a, b]) => S.has[k] && a && b), gone = Object.keys(NAME).filter((k) => !S.has[k]), part = own ? Object.keys(NAME).filter((k) => S.has[k] && !S.whole[k]) : [];
    // A jump from a very small number says little as a percentage: the two numbers are shown instead.
    const change = (a, b) => { if (b < 20 || a > b * 4) return `${fmt(b)} → ${fmt(a)}`; const d = Math.round((a / b - 1) * 100); return `${d > 0 ? '+' : d < 0 ? '−' : ''}${nf(Math.abs(d))}%`; };
    $('#vs').innerHTML = `${show.length ? `<p>${own ? T('مقارنة مع {p}', PR) : T('مقارنة بنفس الفترة من {p}', PR)}</p><ul>${show.map(([, t, a, b]) => `<li title="${esc(T('{a} مقابل {b}', of(a, b)))}"><span>${t}</span><b dir="ltr">${change(a, b)}</b></li>`).join('')}</ul>` : ''}${gone.map((k) => `<p class="note">${T('{x}: لا بيانات لهذه الفترة، وآخر يوم مسجّل عندنا {d}.', { x: NAME[k], d: day(S.known[k]) })}</p>`).join('')}${part.map((k) => `<p class="note">${T('{x}: الأرقام حتى {d}.', { x: NAME[k], d: day(S.known[k]) })}</p>`).join('')}`;
})();

/* ---------- the account's own arrangement ---------- */
const saved = boot.desk || {};
[pride, watch].forEach((L, k) => {
    const o = saved[`o${k}`];
    if (Array.isArray(o)) L.sort((a, b) => o.indexOf(a.id) - o.indexOf(b.id));
    L.forEach((x) => { x.off = Array.isArray(saved.off) ? saved.off.includes(x.id) : !!x.off0; const l = Number(saved.l?.[x.id]); if (saved.l?.[x.id] != null && l >= 0 && l <= 100) x.l = l; });
});
const keep = () => save({ desk: { o0: pride.map((x) => x.id), o1: watch.map((x) => x.id), off: [...pride, ...watch].filter((x) => x.off).map((x) => x.id), l: Object.fromEntries(watch.map((x) => [x.id, x.l])) } });
const pct = (x) => pc(x.a, x.b);
function tools(L, i, redraw, box) {
    const d = document.createElement('div'), x = L[i];
    d.className = 'ed';
    [[T('قدّم'), '↑', -1], [T('أخّر'), '↓', 1], ['', x.off ? T('إظهار') : T('إخفاء'), 0]].forEach(([n, c, m]) => {
        const b = document.createElement('button');
        b.textContent = c;
        if (n) b.setAttribute('aria-label', `${n} ${x.t}`);
        b.onclick = () => { if (m) { const j = i + m; if (!L[j]) return; [L[i], L[j]] = [L[j], L[i]]; } else x.off = !x.off; keep(); redraw(); };
        d.append(b);
    });
    box.append(d);
}

/* ---------- proud of ---------- */
let openP = null, openW = null;
const ask = T('اضغط على أي رقم لتعرف كيف حُسب.');
function drawP() {
    const u = $('#pr');
    u.innerHTML = '';
    const n = pride.filter((x) => !x.off && !x.none).length;
    u.style.setProperty('--n', n < 5 ? Math.max(n, 2) : n % 4 ? 3 : 4); // no row left with a single figure where it can be avoided
    pride.forEach((x, i) => {
        if (x.none) return;
        const li = document.createElement('li'), b = document.createElement('button');
        li.className = x.off ? 'off' : '';
        b.className = 'pn';
        b.setAttribute('aria-expanded', openP === x.id);
        b.innerHTML = `<span class="num">${fmt(x.v)}${x.s || ''}</span><span>${x.t}${x.now ? today : ''}</span>`;
        b.onclick = () => { openP = openP === x.id ? null : x.id; u.querySelectorAll('.pn').forEach((e) => e.setAttribute('aria-expanded', e === b && !!openP)); $('#pw').textContent = openP ? x.d : ask; };
        li.append(b);
        tools(pride, i, drawP, li);
        u.append(li);
    });
}

/* ---------- needs our attention ---------- */
const svg = (w, d) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
const over = svg(2.2, 'M12 4 2.500 20h19zM12 10v4M12 17v.1') + T('فوق الحد'), fine = svg(2.5, 'm5 13 4 4L19 7') + T('ضمن الحد');
function state(li, x) {
    const s = li.querySelector('.state'), bad = pct(x) > x.l;
    s.className = `state${bad ? '' : ' ok'}`;
    s.innerHTML = bad ? over : fine;
    li.querySelector('u').style.insetInlineStart = `calc(${x.l}% - 1px)`;
}
function drawW() {
    const u = $('#wl');
    u.innerHTML = '';
    watch.forEach((x, i) => {
        if (x.none) return;
        const li = document.createElement('li'), p = pct(x), on = openW === x.id;
        li.className = x.off ? 'off' : '';
        li.innerHTML = `<button class="wr" aria-expanded="${on}" aria-controls="m${x.id}"><span class="num">${p}%</span><b>${x.t}${x.now ? today : ''}</b><span class="bar" aria-hidden="true"><i style="transform:scaleX(${p / 100})"></i><u></u></span><span class="state"></span></button><div class="more" id="m${x.id}" ${on ? '' : 'hidden'}><p><strong>${T('{a} من {b}', of(x.a, x.b))} ${x.u}.</strong> ${x.q}<br><span class="note">${x.src} ${T('الحد مقترح للتجربة.')}</span></p><div><label for="r${x.id}"><span>${T('الحد المقبول')}</span><output>${x.l}%</output></label><input type="range" id="r${x.id}" min="0" max="100" value="${x.l}"></div></div>`;
        li.querySelector('.wr').onclick = () => { openW = openW === x.id ? null : x.id; u.querySelectorAll('li').forEach((e) => { const me = e === li && !!openW; e.querySelector('.wr').setAttribute('aria-expanded', me); e.querySelector('.more').hidden = !me; }); };
        li.querySelector('input').oninput = (e) => { x.l = +e.target.value; li.querySelector('output').textContent = `${x.l}%`; state(li, x); keep(); };
        state(li, x);
        tools(watch, i, drawW, li);
        u.append(li);
    });
}
$('#edit').onclick = () => { const on = document.body.classList.toggle('edit'); $('#edit').setAttribute('aria-pressed', on); $('#edit').textContent = on ? T('تم') : T('تخصيص'); drawMine(); };
drawP();
drawW();
if (!still) {
    $$('#pr .num').forEach((e, i) => { const x = pride.filter((p) => !p.none)[i], o = { v: x.v * 0.7 }; gsap.to(o, { v: x.v, duration: 0.9, delay: i * 0.08, ease: 'power3.out', onUpdate: () => { e.textContent = fmt(o.v) + (x.s || ''); } }); });
    const io = new IntersectionObserver((e) => { if (e[0].isIntersecting) { io.disconnect(); gsap.from('#wl .bar i', { scaleX: 0, duration: 0.8, stagger: 0.07, ease: 'power3.out' }); } }, { threshold: 0.2 });
    io.observe($('#wl'));
}

/* ---------- money by donor ---------- */
let my = 'now', md = null, mc = 'syp';
const few = `<span class="wait">${T('عينة صغيرة')}</span>`, big = (k, v) => (k === 'syp' ? [nf(v / 1e9, 1), T('مليار ل.س')] : [nf(v / 1e6, 2), T('مليون دولار')]);
function money() {
    const R = rowsIn(S[my]), all = (k) => sum(R, (r) => r[k]), A = big(mc, all(mc)), B = big(mc === 'syp' ? 'usd' : 'syp', all(mc === 'syp' ? 'usd' : 'syp'));
    pressed($$('[data-my]'), (b) => b.dataset.my === my);
    pressed($$('[data-mc]'), (b) => b.dataset.mc === mc);
    const list = uniq(R.map((r) => r.donor)).map((d) => { const x = R.filter((r) => r.donor === d), t = (p) => sum(x.filter((r) => r.p === p), (r) => r[mc]); return { d, mp: t(MP), rl: t(RL), prj: sum(x, (r) => r.prj), x }; }).sort((a, b) => b.mp + b.rl - a.mp - a.rl);
    if (!list.length) { $('#mt').innerHTML = `<p>${T('لا تمويل مسجّل في هذه الفترة.')}</p>`; $('#ml').innerHTML = $('#mo').innerHTML = ''; return; }
    if (!list.some((d) => d.d === md)) md = list[0].d;
    const mx = list[0].mp + list[0].rl;
    $('#mt').innerHTML = `<div><span class="num">${A[0]}</span><span>${A[1]}${T('، أي {x}', { x: B.join(' ') })}</span></div><div><span class="num">${nf(all('prj'))}</span><span>${T('مشروعاً مُوّل')}</span></div>`;
    $('#ml').innerHTML = '';
    list.forEach((d) => {
        const li = document.createElement('li');
        li.innerHTML = `<button aria-pressed="${d.d === md}"><span>${esc(T(d.d))}</span><i><b style="width:${(d.mp / mx) * 100}%"></b><b class="r" style="width:${(d.rl / mx) * 100}%"></b></i><span class="n">${val(mc, d.mp + d.rl, true)}</span></button>`;
        li.firstChild.onclick = () => { md = d.d; pressed($$('#ml button'), (b) => b === li.firstChild); donor(d); swap('#mo li'); };
        $('#ml').append(li);
    });
    donor(list.find((d) => d.d === md));
}
function donor(d) {
    const get = (m) => rowsOf({ m, d: 'donor' }).find((r) => r.k === d.d), paidBy = S[my].repay.find((r) => r[0] === d.d && r[2] >= 20), y = my === 'now' ? PR.y : PR.p, al = get('alive'), rp = paidBy && { v: (paidBy[1] / paidBy[2]) * 100 }, co = get('cost'), n = (r, u = '') => (r ? `${nf(r.v)}${u}` : few);
    $('#mo').innerHTML = facts(T(d.d), [[T('مشاريع مُوّلت في {y}', { y }), d.prj], [T('كل مشاريعه المستمرة حتى اليوم'), n(al, '%')], [T('أقساط {y} المسددة', { y }), n(rp, '%')], [T('كلفة المشروع المستمر بالدولار'), n(co)]], uniq(d.x.map((r) => r.city)).map((c) => esc(T(c))).join(T('، |comma')));
}
$$('[data-mc]').forEach((b) => { b.onclick = () => { mc = b.dataset.mc; money(); growBars('#ml i'); }; });
$$('[data-my]').forEach((b) => { b.onclick = () => { my = b.dataset.my; money(); growBars('#ml i'); }; });
money();

/* ---------- Micro in the field ---------- */
let fd = 'v', fc = null;
function field() {
    pressed($$('[data-fd]'), (b) => b.dataset.fd === fd);
    const visits = fd === 'v', rows = visits
        ? H.cover.map((r) => ({ k: r[0], t: T(r[0]), w: pc(r[1], r[2]), n: `${pc(r[1], r[2])}%` })).sort((a, b) => a.w - b.w)
        : H.meet.map((r, i) => ({ k: i, t: T(r[2]), w: pc(r[4], r[3]), n: T('{a} من {b}', { a: r[4], b: r[3] }) })).reverse();
    $('#fn').textContent = visits ? T('نسبة المشاريع الممولة التي زرناها خلال آخر 12 شهراً، حسب المدينة.') : T('من حضر من المدعوين في كل اجتماع، الأحدث أولاً.');
    fc = rows[0].k;
    rowsPick($('#fl'), rows, fc, (k) => { fc = k; one(); swap('#fo li'); });
    one();
}
function one() {
    if (fd === 'v') {
        const c = H.cover.find((r) => r[0] === fc), k = H.risk.find((r) => r[0] === fc) || [fc, 0, 0];
        $('#fo').innerHTML = facts(T(fc), [[T('مشاريع بلا زيارة منذ سنة'), c[2] - c[1]], [T('متأخرة بالسداد'), k[1]], [T('متأخرة ولم نزرها منذ سنة'), k[2]], [T('زيارات في {y}', PR), N.visits.find((r) => r[0] === fc)?.[1] ?? 0]], T('ابدأوا بالمتأخرة التي لم تُزر: هي الأقرب للتعثر.'));
    } else {
        const r = H.meet[fc];
        $('#fo').innerHTML = `${facts(`${T(r[2])}${T('، |comma')}${T(r[1])}`, [[T('التاريخ'), `<span style="font-size:18px">${day(r[0])}</span>`]])}<h3 style="font-size:18px;margin-top:22px">${T('أكثر ما اشتكى منه أصحاب المهن')}</h3><ul>${H.chal.slice(0, 4).map((c) => `<li><span>${esc(T(c[0]))}</span><span class="num">${c[1]}</span></li>`).join('')}</ul><p class="note">${T('من كل الاجتماعات. {n} شخصاً أبدوا رغبة بالمشاركة في برنامج تدريب مهني للمبتدئين.', { n: K.wantTraining })}</p>`;
    }
}
$$('[data-fd]').forEach((b) => { b.onclick = () => { fd = b.dataset.fd; field(); growBars('#fl b'); swap('#fo li'); }; });
field();

/* ---------- my reports ---------- */
let mine = startReports(boot.reports), from = null;
const keepR = () => save({ reports: mine.map(slim) });
function drawMine() {
    const u = $('#mine'), editing = document.body.classList.contains('edit');
    u.innerHTML = '';
    mine.forEach((s, i) => {
        s = mine[i] = { ...fix(s) };
        const li = document.createElement('li');
        li.className = `rep${s.w ? ' wide' : ''}`;
        li.innerHTML = `<h3>${esc(s.name || title(s))}</h3><div class="plot"></div><p class="note">${srcOf(s)}</p><div class="ed"></div>`;
        draw(li.querySelector('.plot'), s);
        const move = (j) => { if (j < 0 || j >= mine.length) return; mine.splice(j, 0, ...mine.splice(i, 1)); keepR(); drawMine(); };
        [['↑', T('قدّم التقرير'), () => move(i - 1)], ['↓', T('أخّر التقرير'), () => move(i + 1)], [s.w ? T('نصف العرض') : T('عرض كامل'), null, () => { s.w = s.w ? 0 : 1; keepR(); drawMine(); }], [T('تعديل'), null, async () => { if ((await save({}, true)) !== false) location.href = `${boot.reportsUrl}?edit=${i}`; }], [T('حذف'), null, () => { const x = mine.splice(i, 1)[0]; keepR(); drawMine(); toast(T('حُذف التقرير من لوحتك.'), T('تراجع'), () => { mine.splice(i, 0, x); keepR(); drawMine(); }); }]].forEach(([t, a, f]) => {
            const b = document.createElement('button');
            b.textContent = t;
            if (a) b.setAttribute('aria-label', a);
            b.onclick = f;
            li.querySelector('.ed').append(b);
        });
        li.draggable = editing;
        li.ondragstart = (e) => { from = i; e.dataTransfer.effectAllowed = 'move'; };
        li.ondragover = (e) => { if (from != null) { e.preventDefault(); li.classList.add('over'); } };
        li.ondragleave = () => li.classList.remove('over');
        li.ondrop = (e) => { e.preventDefault(); if (from != null && from !== i) { mine.splice(i, 0, ...mine.splice(from, 1)); keepR(); } from = null; drawMine(); };
        li.ondragend = () => { from = null; };
        u.append(li);
    });
    const a = document.createElement('li');
    a.className = 'add';
    a.innerHTML = `<button>${T('أضف تقريراً')}</button>`;
    a.firstChild.onclick = () => { location.href = boot.reportsUrl; };
    u.append(a);
}
drawMine();

/* ---------- program wheel ---------- */
const bn = (p) => T('{n} مليار', { n: nf(sum(now.filter((r) => r.p === p), (r) => r.syp) / 1e9, 1) }), SOON = {
    disc: ['خريجون جدد التحقوا', 'أكملوا التدريب', 'وجدوا عملاً خلال 6 أشهر'], children: ['أطفال أنهوا المرحلة الأساسية', 'انتقلوا إلى المرحلة المتقدمة', 'نسبة الحضور'], leap: ['مشاركون', 'أكملوا البرنامج', 'يقودون مبادرات'] };
const LIVE = {
    micro: [own ? [T('مشروعاً موّلناه في {y}', PR), fmt(N.projects)] : [T('مشروع ممول منذ 2018'), fmt(funded)], [T('ما زالت مستمرة'), own ? `${pc(aliveNow, fundedNow)}%` : `${pc(alive, funded)}%`], [T('ليرة مُوّلت في {y}', PR), bn(MP)]],
    relief: [[T('عائلة على قوائم {y}', PR), fmt(own ? N.families : K.reliefFamilies)], [T('مساعدات وصلت لأصحابها'), `${pc(...N.arrived)}%`], [T('ليرة وُزّعت في {y}', PR), bn(RL)]],
    study: [[T('طالباً في {y}', PR), fmt(students)], [T('زيارة في {y}', PR), fmt(N.study[1])], [T('مراكز استقبلت طلاباً'), N.study[2]]] };
const P = boot.programs, NS = 'http://www.w3.org/2000/svg', W = $('#wheel'), g = document.createElementNS(NS, 'g'), rot = { a: 0 }, step = 360 / P.length;
W.append(g);
const arc = (a0, a1, r0, r1) => { const p = (r, a) => { const t = ((a - 90) * Math.PI) / 180; return `${(r * Math.cos(t)).toFixed(2)} ${(r * Math.sin(t)).toFixed(2)}`; }; return `M${p(r1, a0)}A${r1} ${r1} 0 0 1 ${p(r1, a1)}L${p(r0, a1)}A${r0} ${r0} 0 0 0 ${p(r0, a0)}Z`; };
const seg = P.map((p, i) => { const e = document.createElementNS(NS, 'path'); e.onclick = () => choose(i); g.append(e); return e; });
const c1 = document.createElementNS(NS, 'text'), c2 = c1.cloneNode();
c1.setAttribute('y', 14); c2.setAttribute('y', 44);
c1.style.fontWeight = 900; c2.style.cssText = 'font-size:16px;fill:var(--muted)';
W.append(c1, c2);
P.forEach((p, i) => { const li = document.createElement('li'), b = document.createElement('button'); b.textContent = T(p.name); b.onclick = () => choose(i); li.append(b); $('#pl').append(li); });
function choose(i) {
    const first = !c1.textContent, p = P[i], live = LIVE[p.key];
    pressed($$('#pl button'), (b) => b.textContent === T(p.name));
    let to = -i * step;
    while (to - rot.a > 180) to -= 360;
    while (to - rot.a < -180) to += 360;
    gsap.killTweensOf(rot);
    gsap.to(rot, { a: to, duration: first ? 0 : D(0.7), ease: 'power3.out', onUpdate: () => g.setAttribute('transform', `rotate(${rot.a})`) });
    seg.forEach((e, k) => { e.setAttribute('d', arc(k * step - step / 2 + 1.5, k * step + step / 2 - 1.5, k === i ? 102 : 112, k === i ? 158 : 142)); e.style.fill = k === i ? 'var(--brand)' : LIVE[P[k].key] ? 'var(--ink)' : 'var(--rest)'; });
    c1.textContent = live ? live[0][1] : p.since;
    c2.textContent = live ? live[0][0] : T('سنة الانطلاق');
    c2.style.fontSize = c2.textContent.length > 20 ? '13px' : '16px';
    c1.style.fontSize = c1.textContent.length > 5 ? '46px' : '56px';
    $('#ps').innerHTML = `${p.logo ? `<div class="plate"><img src="${boot.brand}/${p.logo}" alt=""></div>` : ''}<h3>${esc(T(p.name))}</h3><p class="note">${live ? T('متصل باللوحة') : T('أرقام مقترحة، تظهر عند بناء نظام البرنامج')}</p><ul>${live ? live.map((m) => `<li><span>${m[0]}</span><span class="num">${m[1]}</span></li>`).join('') : (SOON[p.key] || []).map((m) => `<li><span>${T(m)}</span><span class="wait">${T('بانتظار النظام')}</span></li>`).join('')}</ul>${p.key === 'study' ? `<a class="btn go" href="${boot.studyUrl}">${T('افتح تفاصيل Study Zone')}</a>` : ''}`;
    if (!first && !still) gsap.from('#ps li', { autoAlpha: 0, y: 8, duration: 0.3, stagger: 0.05, ease: 'power2.out' });
}
choose(0);

/* ---------- board presentation ---------- */
const dlg = $('#dlg'), ring = $('#ring'), C = 2 * Math.PI * 100;
let at = 0, cur = { v: 0, r: 0 }, slides = [];
ring.style.strokeDasharray = C;
if (!rtl) ring.setAttribute('transform', 'rotate(-90)');
function slide(i) {
    at = Math.max(0, Math.min(slides.length - 1, i));
    const s = slides[at];
    $('#sk').textContent = s.k; $('#st').textContent = s.t; $('#sd').textContent = s.d; $('#sc').textContent = T('{a} من {b}', { a: at + 1, b: slides.length });
    $('#prev').style.visibility = at ? 'visible' : 'hidden';
    $('#next').textContent = at === slides.length - 1 ? T('إنهاء') : T('التالي');
    gsap.killTweensOf(cur);
    if (s.s !== cur.s) { cur.v = 0; cur.s = s.s; }
    const put = () => { $('#sn').textContent = fmt(cur.v) + (s.s || ''); ring.style.strokeDashoffset = C * (1 - cur.r / 100); };
    gsap.to(cur, { v: s.v, r: s.r, duration: D(0.9), ease: 'power3.inOut', onUpdate: put, onComplete: put });
    gsap.to(ring, { attr: { stroke: s.good ? '#ffffff' : '#e8898c' }, duration: D(0.4) });
    if (!still) gsap.fromTo('#st,#sd', { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: 0.45, delay: 0.25, stagger: 0.08, ease: 'power2.out' });
}
$('#present').onclick = () => {
    slides = [...pride.filter((x) => !x.off && !x.none).map((x) => ({ k: T('نفتخر بها'), t: x.t, d: x.d, v: x.v, s: x.s, r: x.r, good: 1 })), ...watch.filter((x) => !x.off && !x.none).map((x) => ({ k: T('تحتاج متابعتنا'), t: x.t, d: T('{x}. الحد المقبول {l}%.', { x: `${T('{a} من {b}', of(x.a, x.b))} ${x.u}`, l: x.l }), v: pct(x), s: '%', r: pct(x) }))];
    if (!slides.length) return;
    cur = { v: 0, r: 0 };
    dlg.showModal();
    slide(0);
    $('#next').focus();
};
$('#next').onclick = () => (at === slides.length - 1 ? dlg.close() : slide(at + 1));
$('#prev').onclick = () => slide(at - 1);
$('#close').onclick = () => dlg.close();
dlg.onkeydown = (e) => { const go = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1 }[e.key]; if (go) { e.preventDefault(); if (slides[at + go]) slide(at + go); } };
