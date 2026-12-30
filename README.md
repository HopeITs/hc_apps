# خدمات مركز الرجاء (Hope Services)

موقع مستقل عن اللوحة الأم وعن البرامج. فيه: صفحة دخول البرامج بشعاراتها، لوحة مجلس الإدارة، بناء التقارير، سجل واحد للعائلات، وتعديل المعلومات المشتركة بين البرامج. عربي وإنكليزي، وفاتح وداكن.

على الجهاز المحلي له وضعان، وعلى السيرفر وضع ثالث (`real`، انظر DEPLOY.md):

| الوضع | `APP_DATA_NOTICE` | القاعدة | ما فيه |
|---|---|---|---|
| حقيقي محلي | `copy` | `hope_services_local` | عائلات حقيقية من نسخ البرامج على هذا الجهاز. لا تُصوّر ولا تُرفع |
| تجريبي | `synthetic` | `hope_services` | عائلات مخترعة، للعرض والفحص |

## الربط مع قواعد البرامج
أسماء القواعد في `.env` (`MICRO_DB_DATABASE` و`RELIEF_DB_DATABASE` و`STUDY_DB_DATABASE`).

    php artisan registry:sync       # يقرأ البرامج ويحدّث السجل الموحّد (أول مرة دقيقة أو دقيقتان، ثم ثوانٍ)
    php artisan registry:deliver    # يكتب التعديلات المعتمدة التي لم تصل بعد
    php artisan metrics:refresh     # يحسب أرقام اللوحة من القواعد (يحتاج Python)

- `PROGRAMS_PUSH=true` يعني أن كل تعديل يُعتمد هنا يُكتب في قاعدة البرنامج. لا يُكتب فوق قيمة أحدث أبداً. `false` يوقف الكتابة وتبقى التعديلات بالانتظار.
- قواعد المطابقة في `app/Services/Registry/Linker.php`. ما ليس مؤكداً يظهر في صفحة «التطابقات»، وكل جمع يمكن فصله.
- سنة اللوحة تتغير وحدها، والقاعدة في `tools/metrics/period.py`: تنتقل في 1 شباط بعد اكتمال كانون الثاني، وبشرط أن يكون في البرامج الثلاثة بيانات من السنة الجديدة. قبل ذلك تبقى السنة السابقة كاملة.
- فلتر اللوحة (`/board?from=2026-03&to=2026-05`) يحسبه `tools/metrics/span.py` لأي أشهر، ويقارنها بنفس الأشهر قبل سنة. النتيجة تُحفظ حتى التحديث التالي. الأرقام المعلّمة «وضع اليوم» لا تتبع الفترة.
- `metrics:refresh` يطبع سنة اللوحة وآخر يوم في كل برنامج، فيظهر أي برنامج يؤخر الانتقال.
- `php artisan metrics:refresh` يمرّر أسماء القواعد من `.env`. لتشغيل سكربت وحده ضع `MICRO_DB` و`RELIEF_DB` و`STUDY_DB`، ولتجربة تاريخ معيّن دون تغيير اللوحة: `BOARD_TODAY=2027-02-05 py tools/metrics/collect.py try.json`.

## الدخول الموحّد
زر «ادخل» يعطي البرنامج تذكرة مشفّرة تعمل مرة واحدة ولمدة دقيقة. يحتاج ثلاثة أشياء، وبدونها يفتح البرنامج صفحة دخوله العادية:
1. كود الاستقبال في البرنامج: فرع `hope-sign-in` في مشروعي المايكرو والإغاثة، وفرع `hope-services` في Study Zone (الحساب هناك هو الإيميل). لم تُدمج بعد.
2. نفس السر في الموقعين: `MICRO_SSO_SECRET` هنا و`HOPE_SIGN_IN_SECRET` هناك (32 بايت base64)، وسر مختلف لكل برنامج.
3. ربط الحساب: `php artisan user:save ... --program=micro:entry:حلب --account=micro:اسم_المستخدم_هناك`.

## التشغيل محلياً
يحتاج PHP 8.3 أو أحدث، وMySQL أو MariaDB، وNode.

    composer install
    copy .env.example .env        # ثم املأ القاعدة وSEED_ACCOUNT_PASSWORD
    php artisan key:generate
    php artisan migrate
    php artisan db:seed --class=SyntheticSeeder
    php artisan metrics:import storage/app/private/metrics/board.json
    npm ci
    npm run build
    php artisan serve --port=8140

حسابات التجربة (كلمة المرور في `.env`، السطر `SEED_ACCOUNT_PASSWORD`):

| الحساب | ماذا يرى |
|---|---|
| `director` | اللوحة والتقارير والعائلات والطلبات |
| `board` | اللوحة والتقارير فقط، بلا أي اسم |
| `micro.entry` | عائلات حلب، ويعدّل باسم المشاريع الصغيرة |
| `relief.entry` | عائلات حلب، ويؤكد باسم الإغاثة |
| `relief.manager` | الإغاثة بكل المدن |
| `both.entry` | برنامجان في حمص |

حساب جديد: `php artisan user:save`. الفحص: `php artisan test`. النشر: [DEPLOY.md](DEPLOY.md).
