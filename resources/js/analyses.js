/* Questions that need more than one program: totals counted across the copies, never a name. */
import { $, $$, H, T, esc, fmt, nf, pc, pressed, rtl } from './lib';

const box = (id, html) => { $(id).innerHTML = html; };

/* From relief to standing on their own */
const J = H.journey, label = [T('عائلة عرفتها الإغاثة'), T('قدّمت طلب مشروع'), T('مُوّل مشروعها'), T('مشروعها مستمر'), T('ولم تعد فعالة بالإغاثة')];
box('#x-journey', `<ul class="steps">${J.map((v, i) => `<li><span>${label[i]}</span><i><b style="width:${Math.max((v / J[0]) * 100, 1)}%"></b></i><span class="num">${fmt(v)}</span></li>`).join('')}</ul>`);
box('#x-journey-say', T('من كل 100 عائلة إغاثة، {a} قدّمت طلب مشروع و{b} مُوّل مشروعها. ومن المشاريع المستمرة، {c}% من عائلاتها لم تعد فعالة بالإغاثة.', { a: nf((J[1] / J[0]) * 100), b: nf((J[2] / J[0]) * 100), c: pc(J[4], J[3]) }));

/* Who can work */
const R = H.relFam, parts = [[T('فيها من هو بين 18 و59'), R.all - R.noWork, 'var(--ink)'], [T('بلا أحد بهذا العمر'), R.noWork - R.alone65, 'var(--mid)'], [T('مسنّ يعيش وحده'), R.alone65, 'var(--brand)']];
box('#x-work', `<div class="c-share" aria-hidden="true">${parts.map((p) => `<b style="flex:${p[1]} 1 0;background:${p[2]}"></b>`).join('')}</div><ul class="c-leg">${parts.map((p) => `<li><i style="background:${p[2]}"></i><span>${p[0]}</span><strong>${pc(p[1], R.all)}%</strong><small>${fmt(p[1])}</small></li>`).join('')}</ul>`);

/* From relief to the programs of their children */
const Y = H.youth, kids = [[T('أطفال بين 6 و16، بعمر جامعة الأطفال'), R.kids], [T('شباب بين 18 و30، بعمر DISC وLEAP'), Y[0]], [T('منهم له رقم وطني صالح'), Y[1]], [T('منهم نعرفه في Study Zone'), Y[2]]];
box('#x-kids', `<ul class="c-bars">${kids.map((k, i) => `<li><span>${k[0]}</span><i><b class="${i === 3 ? 'hot' : i === 2 ? 'rest' : ''}" style="width:${Math.max((k[1] / Y[0]) * 100, 1)}%"></b></i><span class="n">${fmt(k[1])}</span></li>`).join('')}</ul>`);

/* Which profession to fund */
const pay = Object.fromEntries(H.pay.map((r) => [r[0], (r[1] / r[2]) * 100])), Q = H.sub.filter((r) => pay[r[0]]).map((r) => ({ n: T(r[0]), x: (r[1] / r[2]) * 100, y: pay[r[0]], c: r[2] })).sort((a, b) => b.c - a.c);
const w = 900, h = 400, top = 34, L = 56, B = 44, lo = (k) => Math.floor(Math.min(...Q.map((q) => q[k])) - 1), x0 = lo('x'), y0 = lo('y');
const X = (v) => { const p = L + ((v - x0) / (100 - x0)) * (w - L - 24); return rtl ? w - p : p; }, Yp = (v) => h - B - ((v - y0) / (100 - y0)) * (h - B - top - 12), big = Math.max(...Q.map((q) => q.c));
const at = (n) => [...Array(4)].map((_, i) => Math.round(n + ((100 - n) * i) / 3)), ticks = at(x0).slice(0, 3).map((v) => `<text x="${X(v)}" y="${h - 24}" text-anchor="middle">${v}</text>`).join('') + at(y0).slice(1).map((v) => `<text x="${rtl ? w - L + 8 : L - 8}" y="${Yp(v) + 4}" text-anchor="end">${v}</text>`).join('');
const mid = (k) => [...Q].sort((a, b) => a[k] - b[k])[Q.length >> 1][k], edge = rtl ? w - L : L, far = rtl ? 24 : w - 24;
box('#x-jobs', `<svg class="dots" viewBox="0 0 ${w} ${h}" role="group" aria-label="${T('كل دائرة مهنة. كلما ابتعدت عن المحور وارتفعت كانت أفضل.')}"><path d="M${edge} ${top}V${h - B}H${far}" fill="none" stroke="var(--edge-strong)"/><path d="M${X(mid('x'))} ${top}V${h - B}M${edge} ${Yp(mid('y'))}H${far}" stroke="var(--track)" stroke-width="2" stroke-dasharray="4 5"/><text x="${far}" y="${h - 12}" text-anchor="end">${T('المشاريع المستمرة %')}</text><text x="${edge}" y="14" text-anchor="start">${T('الأقساط المسددة %')}</text>${ticks}${Q.map((q, i) => `<circle role="button" tabindex="0" data-i="${i}" cx="${X(q.x).toFixed(1)}" cy="${Yp(q.y).toFixed(1)}" r="${(7 + Math.sqrt(q.c / big) * 17).toFixed(1)}" aria-label="${esc(q.n)}: ${nf(q.x)}%، ${nf(q.y)}%"/>`).join('')}<text class="nm" id="x-nm" text-anchor="middle"></text></svg>`);
function job(i) {
    const q = Q[i], t = $('#x-nm');
    pressed($$('.dots circle'), (c) => +c.dataset.i === i);
    t.textContent = q.n;
    t.setAttribute('x', X(q.x));
    t.setAttribute('y', Yp(q.y) - 14 - Math.sqrt(q.c / big) * 17);
    box('#x-jobs-say', T('{n}: {c} مشروعاً مُوّل، {x}% منها مستمر، و{y}% من أقساطها مسدد.', { n: esc(q.n), c: fmt(q.c), x: nf(q.x), y: nf(q.y) }));
}
$$('.dots circle').forEach((c) => { c.onclick = () => job(+c.dataset.i); c.onkeydown = (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); job(+c.dataset.i); } }; });
job(Q.indexOf([...Q].sort((a, b) => b.x + b.y - a.x - a.y)[0]));

/* Who is helped by more than one program */
const O = H.overlap;
box('#x-both', `<svg class="venn" viewBox="0 0 420 330" role="img" aria-label="${T('مشتركون بين المايكرو والإغاثة {a}، والمايكرو وStudy Zone {b}، والإغاثة وStudy Zone {c}، والثلاثة {d}.', { a: O.mr, b: O.ms, c: O.rs, d: O.mrs })}"><g fill-opacity=".28" stroke="var(--surface)" stroke-width="2"><circle cx="150" cy="120" r="104" fill="var(--ink)"/><circle cx="270" cy="120" r="104" fill="var(--brand)"/><circle cx="210" cy="214" r="104" fill="var(--mid)"/></g><text x="104" y="92">${T('المشاريع الصغيرة')}</text><text x="318" y="92">${T('الإغاثة')}</text><text x="210" y="282">Study Zone</text><text class="v" x="210" y="82">${O.mr}</text><text class="v" x="138" y="184">${O.ms}</text><text class="v" x="282" y="184">${O.rs}</text><text class="v" x="210" y="154">${O.mrs}</text></svg>`);
box('#x-both-say', T('بالرقم الوطني فقط، وكثير من السجلات بلا رقم صالح. برقم الدفتر وجدنا {n} عائلة مشتركة بين المايكرو والإغاثة، فالحقيقة أكبر من الرسم.', { n: fmt(H.facts.booklets) }));
