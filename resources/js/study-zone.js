import { $, H, T, Y, YR, facts, fmt, growBars, gsap, pc, pressed, rowsPick, still, sum, swap } from './lib';
import { heat } from './engine';

const NAME = Object.fromEntries(H.szC.map(([k, n]) => [k, T(n)])), open = H.szc.filter((r) => r[2] > 0).sort((a, b) => b[2] - a[2]), DAY = ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'].map((d) => T(d)), K = H.facts;
let at = open[0][0], cell = null;
const change = (a, b) => { const d = Math.round((a / b - 1) * 100); return d === 0 ? T('مثل {p}', YR) : T(d > 0 ? 'أكثر بـ{n}% من {p}' : 'أقل بـ{n}% من {p}', { ...YR, n: Math.abs(d) }); };
const visitsNow = sum(H.szc, (r) => r[2]), visitsBefore = sum(H.szc, (r) => r[4]);

$('#szt').innerHTML = [[fmt(H.szS.find((r) => r[0] === Y)[1]), T('طالباً، كل واحد مرة واحدة')], [fmt(visitsNow), `${T('زيارة')}${T('، |comma')}${change(visitsNow, visitsBefore)}`], [`${K.returned}%`, T(H.dates.half ? 'من طلاب النصف الأول من {p} رجعوا في {y}' : 'من طلاب نفس الفترة من {p} رجعوا في {y}', YR)], [open.length, T('مراكز استقبلت طلاباً في {y}', YR)]].map((x) => `<li><span class="num">${x[0]}</span>${x[1]}</li>`).join('');
rowsPick($('#szl'), open.map((r) => ({ k: r[0], t: NAME[r[0]], w: (r[2] / open[0][2]) * 100, n: fmt(r[2]) })), at, (k) => { at = k; cell = null; center(); swap('#szo li'); if (!still) gsap.fromTo('#hm tbody tr', { autoAlpha: 0.2 }, { autoAlpha: 1, duration: 0.25, stagger: 0.03, ease: 'power1.out', overwrite: true }); });

function center() {
    const r = H.szc.find((x) => x[0] === at), g = H.szh[at], mx = Math.max(...g.flat());
    if (!cell) { const i = g.findIndex((a) => a.includes(mx)); cell = [i, g[i].indexOf(mx)]; }
    $('#szo').innerHTML = facts(NAME[at], [[T('طلاب في {y}', YR), fmt(r[3])], [T('زيارات'), fmt(r[2])], [T('زيارة وسطياً لكل طالب'), (r[2] / r[3]).toFixed(1)], [T('زيارة وسطياً باليوم'), Math.round(r[2] / r[6])]], r[4] ? T('الزيارات {x}.', { x: change(r[2], r[4]) }) : '');
    $('#hm').innerHTML = `<thead><tr><td></td>${g[0].map((_, j) => `<th scope="col">${j + 9}</th>`).join('')}</tr></thead><tbody>${g.map((a, i) => `<tr><th scope="row">${DAY[i]}</th>${a.map((v, j) => `<td><button data-c="${i},${j}" aria-label="${T('{d} الساعة {h}: {n}', { d: DAY[i], h: j + 9, n: Math.round(v) })}" aria-pressed="${cell[0] === i && cell[1] === j}" style="${heat(mx ? v / mx : 0, 4)}">${Math.round(v)}</button></td>`).join('')}</tr>`).join('')}</tbody>`;
    const read = () => { const [i, j] = cell, v = g[i][j]; $('#hr').textContent = `${T('{d} بين {a} و{b}: {n} دخولاً وسطياً، من أصل {t} بهذا اليوم.', { d: DAY[i], a: j + 9, b: j + 10, n: Math.round(v), t: Math.round(sum(g[i], (x) => x)) })}${v === mx ? ` ${T('هذه أعلى ساعة بالأسبوع.')}` : ''}`; };
    read();
    $('#hm').onclick = (e) => { const b = e.target.closest('[data-c]'); if (!b) return; cell = b.dataset.c.split(',').map(Number); pressed($('#hm').querySelectorAll('button'), (x) => x === b); read(); };
}
center();

const level = [['جامعة', [8]], ['بكالوريا', [6]], ['إعدادي وثانوي', [3, 4, 5]], ['معهد', [7]], ['دراسات عليا', [9, 10, 11]]].map(([n, k]) => [T(n), sum(H.szd.filter((r) => k.includes(r[0])), (r) => r[1])]), total = sum(H.szd, (r) => r[1]);
$('#szd').innerHTML = `<ul class="c-bars" style="margin-top:12px">${level.map((r, i) => `<li><span>${r[0]}</span><i><b class="${i ? '' : 'hot'}" style="width:${(r[1] / level[0][1]) * 100}%"></b></i><span class="n">${pc(r[1], total)}%</span></li>`).join('')}</ul>`;
$('#szf').innerHTML = [[T('من الطلاب منتظمون'), ...K.regular], [T('من كل الزيارات لهم'), ...K.regularVisits]].map((r) => `<div><p><span>${r[0]}</span><strong>${pc(r[1], r[2])}%</strong></p><i><b style="width:${(r[1] / r[2]) * 100}%"></b></i></div>`).join('');
growBars('#szl b,#szf b,#szd b');
