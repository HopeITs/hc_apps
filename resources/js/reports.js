import { $, $$, BEFORE, T, boot, esc, gsap, pressed, save, still, toast, uniq } from './lib';
import { CITIES, DIM, DONORS, MEAS, MP, RL, TYPE, draw, enter, fix, slim, srcOf, startReports, title, types, usesYear, yearsOf } from './engine';
import './analyses';

const mine = startReports(boot.reports), asked = new URLSearchParams(location.search).get('edit');
let spec = fix({ m: 'syp', d: 'donor', t: 'bars' }), editing = null;
const ic = (d) => `<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${d}</svg>`;
const ICON = { bars: ic('<path d="M20 5H6M20 12h-9M20 19h-5"/>'), share: ic('<path d="M3 9h18v6H3zM13 9v6M7 9v6"/>'), cmp: ic('<path d="M8 7h9M6 17h7"/><circle cx="6" cy="7" r="2"/><circle cx="19" cy="7" r="2"/><circle cx="4" cy="17" r="2"/><circle cx="15" cy="17" r="2"/>'), heat: ic('<path d="M4 4h16v16H4zM4 12h16M12 4v16"/>'), line: ic('<path d="m3 17 6-6 4 4 8-9"/>'), num: ic('<path d="M7 8l3-2v12M14 9a3 3 0 1 1 5 2l-5 7h6"/>'), table: ic('<path d="M4 5h16v14H4zM4 10h16M10 10v9"/>') };

/* A sentence whose words are chosen */
const opt = (v, t, c) => `<option value="${esc(v)}"${String(v) === String(c) ? ' selected' : ''}>${esc(t)}</option>`;
const sel = (word, k, label, options) => `<span class="w">${word} <select data-k="${k}" aria-label="${label}">${options}</select></span>`;
const some = (any, list, c) => opt('', any, c || '') + list.map((x) => opt(x, T(x), c)).join('');
function sentence() {
    const m = MEAS[spec.m], month = spec.d === 'month', open = spec.t !== 'heat' && spec.d !== 'sub' && !month;
    let h = sel(T('أرني'), 'm', T('ماذا تريد أن ترى'), uniq(Object.values(MEAS).map((x) => x.s)).map((s) => `<optgroup label="${s}">${Object.entries(MEAS).filter(([, x]) => x.s === s).map(([k, x]) => opt(k, x.n, spec.m)).join('')}</optgroup>`).join(''));
    h += sel(T('حسب'), 'd', T('التقسيم'), m.dims.map((d) => opt(d, DIM[d], spec.d)).join(''));
    if (m.f.includes('p') && spec.d !== 'program') h += sel(T('من|program'), 'p', T('البرنامج'), some(T('كل البرامج'), [MP, RL], spec.p));
    if (open && m.f.includes('c') && spec.d !== 'city' && spec.p !== RL) h += sel(T('في|city'), 'c', T('المدينة'), some(T('كل المدن'), CITIES, spec.c));
    if (open && m.f.includes('n') && spec.d !== 'donor') h += sel(T('بتمويل'), 'n', T('الممول'), some(T('كل الممولين'), DONORS, spec.n));
    if (usesYear(spec)) h += sel(T('خلال'), 'y', T('السنة'), yearsOf(spec.m).map((x) => opt(x, x, spec.y)).join(''));
    $('#sent').innerHTML = h;
    $$('#sent select').forEach((e) => { e.onchange = () => {
        const k = e.dataset.k;
        spec = { ...spec, [k]: k === 'y' ? +e.value : e.value || undefined };
        if ((k === 'm' || k === 'd') && !types(fix(spec)).includes(spec.t)) spec.t = undefined;
        $('#rn').dataset.own = '';
        build();
        $(`#sent [data-k=${k}]`)?.focus();
    }; });
    $('#kinds').innerHTML = types(spec).map((t) => `<button type="button" data-t="${t}" aria-pressed="${t === spec.t}">${ICON[t]}<span>${TYPE[t]}</span></button>`).join('');
    $$('#kinds button').forEach((b) => { b.onclick = () => { spec.t = b.dataset.t; build(); $(`#kinds [data-t=${spec.t}]`)?.focus(); }; });
}
function build() {
    spec = fix(spec);
    sentence();
    draw($('#preview'), spec);
    enter($('#preview'));
    if (!$('#rn').dataset.own) $('#rn').value = title(spec);
    $('#rsrc').textContent = srcOf(spec);
    $('#save').textContent = editing == null ? T('أضف إلى لوحتي') : T('احفظ التعديل');
}
function load(s) { spec = fix({ ...s }); $('#rn').dataset.own = s.name ? '1' : ''; $('#rn').value = s.name || ''; build(); }
$('#rn').oninput = (e) => { e.target.dataset.own = e.target.value.trim() ? '1' : ''; };
$('#save').onclick = async () => {
    const s = { ...spec }, was = editing;
    delete s.name;
    if ($('#rn').dataset.own) s.name = $('#rn').value.trim();
    if (was != null) mine[was] = { ...s, w: mine[was].w || 0 };
    else mine.push(s);
    if (!(await save({ reports: mine.map(slim) }, true))) { if (was == null) mine.pop(); return; }
    editing = null;
    history.replaceState(null, '', location.pathname);
    build();
    toast(was != null ? T('حُفظ التعديل.') : T('أُضيف التقرير إلى لوحتك.'), T('افتح اللوحة'), () => { location.href = `${boot.boardUrl}#reps`; });
};

/* Or start from a question */
const IDEAS = [
    ['من يموّلنا أكثر؟', { m: 'usd', d: 'donor', t: 'bars' }, 0], ['ماذا تغيّر عن السنة الماضية؟', { m: 'usd', d: 'donor', t: 'cmp' }, 0], ['أي ممول يعمل في أي مدينة؟', { m: 'prj', d: 'donor', t: 'heat' }, 0], ['كيف يتوزع المال بين برامجنا؟', { m: 'usd', d: 'program', t: 'share' }, 0], ['كم كلّفنا كل مشروع ما زال مستمراً؟', { m: 'cost', d: 'donor', t: 'bars' }, 0], ['في أي شهر نموّل أكثر؟', { m: 'usd', d: 'month', t: 'line' }, 0],
    ['كم طلباً يصل إلى التمويل؟', { m: 'apply', d: 'year', t: 'bars' }, 1], ['أي مهنة تستمر أكثر؟', { m: 'alive', d: 'sub', t: 'bars' }, 1], ['كم ينتظر صاحب الطلب؟', { m: 'wait', d: 'year', t: 'line' }, 1], ['في أي مدينة ينتظر أكثر؟', { m: 'wait', d: 'city', t: 'bars' }, 1],
    ['أين المتأخرون الذين لم نزرهم؟', { m: 'risk', d: 'city', t: 'bars' }, 2], ['أي مدينة تزور مشاريعها أكثر؟', { m: 'cover', d: 'city', t: 'bars' }, 2], ['هل زادت زياراتنا هذه السنة؟', { m: 'visits', d: 'city', t: 'cmp' }, 2], ['أين يتأخر السداد؟', { m: 'repay', d: 'city', t: 'cmp' }, 2],
    ['متى يزدحم Study Zone؟', { m: 'szv', d: 'month', y: BEFORE, t: 'line' }, 3], ['أي مركز كبر وأي مركز تراجع؟', { m: 'szv', d: 'center', t: 'cmp' }, 3], ['كيف تغيّر عدد الطلاب؟', { m: 'szs', d: 'year', t: 'bars' }, 3]];
let group = 0;
function ideas() {
    pressed($$('[data-ig]'), (b) => +b.dataset.ig === group);
    $('#ideas').innerHTML = '';
    IDEAS.filter((x) => x[2] === group).forEach(([q, s]) => {
        const li = document.createElement('li'), b = document.createElement('button');
        b.innerHTML = `<span class="q">${T(q)}</span><span class="mini" aria-hidden="true"></span>`;
        draw(b.querySelector('.mini'), s, true);
        b.querySelectorAll('[tabindex],[role]').forEach((e) => { e.removeAttribute('tabindex'); e.removeAttribute('role'); });
        b.onclick = () => { editing = null; load(s); $('.maker').scrollIntoView({ behavior: still ? 'auto' : 'smooth' }); };
        li.append(b);
        $('#ideas').append(li);
    });
}
$$('[data-ig]').forEach((b) => { b.onclick = () => { group = +b.dataset.ig; ideas(); if (!still) gsap.from('#ideas li', { autoAlpha: 0, y: 10, duration: 0.3, stagger: 0.04, ease: 'power2.out' }); }; });
ideas();
if (asked !== null && mine[+asked]) { editing = +asked; load(mine[editing]); } else build();
