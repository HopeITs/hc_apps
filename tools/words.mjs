// Lists every Arabic text the site can show: node tools/words.mjs [--missing]
import { readFileSync, globSync, existsSync } from 'node:fs';

const keys = new Set(), arabic = /[ء-ي]|،.*comma/, add = (k) => arabic.test(k) && keys.add(k);
const code = [...globSync('resources/js/*.js'), ...globSync('resources/views/**/*.blade.php'), ...globSync('app/**/*.php'), 'database/seeders/DatabaseSeeder.php', 'database/seeders/SyntheticSeeder.php'];
for (const f of code) {
    // Any quoted text with Arabic letters is a text to translate, unless it is a name typed by people.
    if (f.includes('Identity') || f.includes('SyntheticSeeder')) continue;
    const text = readFileSync(f, 'utf8').replace(/^\s*(\/\/|\/?\*).*$/gm, '').replace(/\/\*\*?[\s\S]*?\*\//g, '');
    for (const m of text.matchAll(/'((?:[^'\\\n]|\\.)*)'/g)) add(m[1]);
}
['المدير العام', 'عضو مجلس الإدارة', 'مدخل بيانات المشاريع', 'مدير الإغاثة', 'مدخل بيانات الإغاثة', 'مدخل بيانات في برنامجين', 'رب الأسرة', 'الزوجة', 'الابن', 'الابنة'].forEach(add);
const board = 'storage/app/private/metrics/board.json';
if (existsSync(board)) {
    const walk = (v) => { if (typeof v === 'string') add(v); else if (v && typeof v === 'object') Object.values(v).forEach(walk); };
    walk(JSON.parse(readFileSync(board, 'utf8')));
}
const have = existsSync('lang/en.json') ? JSON.parse(readFileSync('lang/en.json', 'utf8')) : {};
const missing = [...keys].filter((k) => !(k in have));
if (process.argv.includes('--missing')) { missing.forEach((k) => console.log(k)); process.exitCode = missing.length ? 1 : 0; }
else console.log(JSON.stringify([...keys], null, 0));
