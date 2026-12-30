import gsap from 'gsap';

gsap.ticker.lagSmoothing(0);
export { gsap };
const json = (id) => JSON.parse(document.getElementById(id)?.textContent || 'null');
export const boot = json('board-data') || {};
export const H = boot.H;
/** The year of the figures and the one before it. tools/metrics/period.py decides when it moves. */
export const Y = H?.year, BEFORE = Y - 1, YR = { y: Y, p: BEFORE };
const words = json('words') || {};

/** The Arabic text is the key. "من|program" gives a word its context; the part after | is never shown. */
export const T = (key, vars = {}) => (words[key] ?? String(key).split('|')[0]).replace(/\{(\w+)\}/g, (all, k) => vars[k] ?? all);

export const $ = (s) => document.querySelector(s);
export const $$ = (s) => [...document.querySelectorAll(s)];
export const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
export const D = (d) => (still ? 0 : d);
export const rtl = document.documentElement.dir === 'rtl';
export const side = rtl ? 'right' : 'left';
export const nf = (n, d = 0) => n.toLocaleString('en-US', { maximumFractionDigits: d, minimumFractionDigits: d });
export const fmt = (n) => nf(Math.round(n));
export const esc = (x) => String(x).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
export const uniq = (a) => [...new Set(a)].filter((x) => x != null);
export const sum = (a, f) => a.reduce((t, r) => t + f(r), 0);
export const pc = (a, b) => (b ? Math.round((a / b) * 100) : 0);
export const MD = ['', 'كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'].map((m) => T(m));
export const day = (iso) => { const [y, m, d] = iso.split('-').map(Number); return T('{d} {m} {y}', { d, m: MD[m], y }); };
export const pressed = (list, test) => list.forEach((b) => b.setAttribute('aria-pressed', test(b)));

export const swap = (s) => { if (!still) gsap.fromTo(s, { autoAlpha: 0, y: 8 }, { autoAlpha: 1, y: 0, duration: 0.28, stagger: 0.04, ease: 'power2.out', overwrite: true }); };
export const growBars = (s, stagger = 0.03) => { if (!still && $(s)) gsap.from(s, { scaleX: 0, transformOrigin: side, duration: 0.55, stagger, ease: 'power3.out', overwrite: true, clearProps: 'transform' }); };

/** A list of rows to choose from: label, bar, figure. */
export function rowsPick(u, rows, on, pick) {
    u.innerHTML = '';
    rows.forEach((x) => {
        const li = document.createElement('li');
        li.innerHTML = `<button aria-pressed="${x.k === on}"><span>${esc(x.t)}</span><i><b style="width:${x.w}%"></b></i><span class="n">${x.n}</span></button>`;
        const b = li.firstChild;
        b.onclick = () => { pressed(u.querySelectorAll('button'), (e) => e === b); pick(x.k); };
        u.append(li);
    });
}
export const facts = (title, rows, note) => `<h3>${esc(title)}</h3><ul>${rows.map(([a, b]) => `<li><span>${a}</span><span class="num">${b}</span></li>`).join('')}</ul>${note ? `<p class="note">${note}</p>` : ''}`;

let timer;
export function toast(text, label, fn) {
    const o = $('#toast');
    o.innerHTML = '';
    const s = document.createElement('span');
    s.textContent = text;
    o.append(s);
    if (label) {
        const b = document.createElement('button');
        b.textContent = label;
        b.onclick = () => { o.classList.remove('on'); fn(); };
        o.append(b);
    }
    o.classList.add('on');
    clearTimeout(timer);
    timer = setTimeout(() => o.classList.remove('on'), 7000);
}

/** Each account's arrangement is kept on the server; a few quick changes go in one request. */
let waiting = {}, wait;
async function send() {
    const body = waiting;
    waiting = {};
    clearTimeout(wait);
    if (!Object.keys(body).length) return true;
    try {
        const r = await fetch(boot.deskUrl, { method: 'PUT', keepalive: true, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content }, body: JSON.stringify(body) });
        if (!r.ok) throw new Error(r.status);
        return true;
    } catch (e) {
        waiting = { ...body, ...waiting };
        toast(T('لم يُحفظ ترتيبك. تأكد من الاتصال.'), T('أعد المحاولة'), send);
        return false;
    }
}
export const save = (part, now) => { Object.assign(waiting, part); clearTimeout(wait); if (now) return send(); wait = setTimeout(send, 500); };
addEventListener('pagehide', send);
