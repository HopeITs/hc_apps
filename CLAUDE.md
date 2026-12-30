# Hope Services

Laravel 13 (PHP 8.3 on the server), Blade, Vite, GSAP. No Livewire, no Tailwind, no CDN. Answer the user in Arabic.

- Separate from the admin hub and the finance site: never change their code. Programs never read each other's databases; only this site reads them (`app/Services/Programs`).
- Texts: the Arabic sentence is the key, `__('…')` in PHP and `T('…')` in JS, English in `lang/en.json`. `node tools/words.mjs --missing` lists what is missing; a test runs it.
- Name: «خدمات مركز الرجاء». Never «الأمل», never «فيشة».
- CSP allows only our own script files: no inline scripts or `onclick`. Page data goes in `<script type="application/json">`.
- Colours are tokens in `resources/css/app.css`, one set for light and one for dark. Direction: use logical properties and `rtl`/`side` from `resources/js/lib.js`.
- Board members never see a person's name. The board stores totals only.
- Shared fields: rules live in `app/Services/SharedEdits.php` only.
- Search text stays in the session, never in the address.
- `composer.json` pins `platform.php` to 8.3: keep it until the server moves.
- Real family data exists only in the local database `hope_services_local`. Never print it, photograph it, upload it, or put it in git. For pictures and tests use the synthetic database.
- The board's year and every cut-off date come from `tools/metrics/period.py`. Never write a year in a text, query or script: use `Y`/`YR` in JS, `$year` in Blade, `P` in Python.
- Matching rules live in `app/Services/Registry/Linker.php`; joining only moves our own links. Writing in a program goes only through `Source::write`, which refuses to replace a newer value.
- Numbers from Excel lost their leading zeros: compare with `Identity::national` and `Identity::booklet`, never raw digits.
- School to School and Rehabilitation have no system: they are not shown.
