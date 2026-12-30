# النشر

العنوان: `https://services.hcsyria-apps.org`، بمجلد وقاعدة وريبو منفصلين عن اللوحة الأم والبرامج.
تفاصيل السيرفر وأسماء القواعد وحساباتها مكانها `.env` على السيرفر ولوحة الاستضافة، ولا تُكتب في هذا الريبو.

## أول مرة
1. جذر الموقع: مجلد `public`. PHP 8.3 أو أحدث، ومعه `python3` وبرنامج `mysql`.
2. `git clone`، ثم `composer install --no-dev --optimize-autoloader`، ونسخ `.env.example` إلى `.env`، ثم `php artisan key:generate`.
3. في `.env`: `APP_ENV=production`، `APP_DEBUG=false`، `APP_DATA_NOTICE=real`، `SESSION_SECURE_COOKIE=true`، `PROGRAMS_PUSH=false`، ومعلومات القاعدة، وأسماء قواعد البرامج الثلاثة.
4. حساب القاعدة يحتاج كل الصلاحيات على قاعدتنا، وحق القراءة فقط (`SELECT`) على قواعد البرامج.
5. `npm run build` على الجهاز المحلي، ثم رفع `public/build`.
6. تشغيل:

       php artisan migrate --force
       php artisan db:seed --force        # البرامج فقط، بلا عائلات ولا حسابات
       php artisan optimize
       php artisan registry:sync
       php artisan metrics:refresh
       php artisan user:save اسم_المستخدم "الاسم" --role=director

7. سطر cron واحد: `* * * * * php artisan schedule:run`. يحدّث السجل كل ساعة، وأرقام اللوحة كل يوم 05:30.
8. فحص: `/up` يعطي 200، و`/.env` و`/.git/config` لا يفتحان، وحساب `board` لا يفتح `/families`.

## كل تحديث
نسخة من القاعدة، ثم `git pull`، `composer install --no-dev --optimize-autoloader`، رفع `public/build`، `php artisan migrate --force`، `php artisan optimize`. للتراجع: الرجوع للنسخة السابقة من الكود، وإرجاع نسخة القاعدة إذا تغيّرت الجداول.

## لاحقاً
- الكتابة في البرامج (`PROGRAMS_PUSH=true`) تحتاج حق التعديل على جداول العائلات والأشخاص فقط.
- الدخول الموحّد: دمج فرع كل برنامج ونشره، ثم وضع السر نفسه في الموقعين.
- نسخ احتياطي يومي لقاعدتنا، مع تجربة إرجاعه مرة.
