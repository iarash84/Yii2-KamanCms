# گزارش مرحلهٔ ۱۶ — تثبیت و حذف وابستگی قدیمی

**تاریخ:** ۲۰۲۶-۱۲-۲۱ — **برنچ:** `migration/yii3` — **وضعیت:** تکمیل‌شده و commit‌شده روی برنچ جاری (بدون push/انتشار)

## ۱. پیش‌نیاز و دامنه

کاربر صریحاً «تأیید پایان پنجرهٔ بازگشت و اجرای مرحلهٔ ۱۶» را انتخاب کرد. این مرحله روی نسخهٔ کاری انجام شد؛ هیچ دادهٔ واقعی، production، schema، ستون یا ردیفی حذف یا تغییر نکرد. عملیات شبکه‌ای انجام‌شده: نصب بسته‌های Composer در `apps/yii3` (`symfony/mailer`، `phpstan/phpstan`، `squizlabs/php_codesniffer`، `ezyang/htmlpurifier`) و `npm ci` برای build CSS. برای بررسی ارتقا، نسخهٔ قدیمی در پوشهٔ موقت از `HEAD` استخراج و وابستگی‌های Yii2 آن در همان پوشهٔ موقت نصب شد؛ پوشه و دیتابیس موقت در پایان پاک شدند.

## ۲. مصرف‌کنندگان باقی‌مانده و حذف‌ها

- حذف کامل کد/وابستگی Yii2 از ریشه: `common/`، `console/`، `frontend/`، `environments/`، `tests/`، `storage/`، `vendor/` ریشه، `composer.json`، `composer.lock`، `phpunit.xml.dist`، `phpstan.neon`، `phpcs.xml`، `init`، `init.bat`، `yii.bat`، `requirements.php`، `.phpunit.cache`، `.bowerrc`.
- حذف harnessهای فقط-Yii2: `apps/yii3/tests/yii2-app.php`، `yii2-router.php`، `rbac-yii2.php`، `stage06-yii2.php`، `stage06-phpunit.php`.
- حذف شاخه‌ها و پارامترهای مردهٔ مربوط به هدف Yii2 در `apps/yii3/tests/public-forms.php` و `apps/yii3/tests/admin-content.php` (فقط هدف Yii3 اجرا می‌شود).
- حذف fallback autoload از `vendor` ریشه در `apps/yii3/config/di-web.php`؛ برنامه فقط از `apps/yii3/vendor` استفاده می‌کند.
- افزودن وابستگی مستقل `ezyang/htmlpurifier` به `apps/yii3/composer.json` (پیش‌تر از vendor ریشه تأمین می‌شد) و `symfony/mailer`؛ `apps/yii3/composer.lock` هیچ بستهٔ `yiisoft/yii2*` ندارد.
- انتقال `.env.example` به `apps/yii3/.env.example`، منبع CSS به `apps/yii3/public/assets/copied/css/src/` و build به `apps/yii3/public/assets/copied/css/app.css`؛ به‌روزرسانی `package.json`، `package-lock.json`، `scripts/check-css-duplicates.js`، `.gitignore`.
- حذف کلیدهای قدیمی `YII_ENV`/`YII_DEBUG` از `.env.example` و محیط نوشته‌شده توسط Installer.
- بازمانده‌های Yii2 در کد فقط نام/قالب سازگاری داده‌اند، نه runtime: `Yii2RbacBridge` (نام داخلی سرویس Yii3 برای خواندن ردیف‌های RBAC قدیمی)، فرمت `yii2-kamancms-backup`/`yii2-website-backup` در `BackupService`، بررسی سازگاری bcrypt/token در `PasswordService` و کامنت‌ها/برچسب‌های تست. grep برای `stage06-yii2`، `rbac-yii2`، `STAGE05_YII2`، `$repositoryRoot . '/frontend'` و `$repositoryRoot . '/storage'` نتیجه‌ای ندارد.

## ۳. حفظ مسیر ارتقا

- ۲۲ migration تاریخی با همان نام نسخه‌ها در `apps/yii3/src/Console/Migrations` و `src/Console/History.php` باقی ماندند؛ جدول `migration` و ۲۹ جدول برنامه (`legacy29`) بدون حذف ستون/داده حفظ شدند.
- `Migrator` و `Seeder` بدون تغییر رفتار روی نصب‌های دارای تاریخچهٔ ۲۲ migration کار می‌کنند.
- تست `console-operations.php` یک دیتابیس با تاریخچهٔ ۲۲ migration قدیمی و ردیف‌های legacy می‌سازد، سپس `migrate` و `seed 1` را اجرا می‌کند و حفظ schema، تاریخچه، کاربر، صفحه، تنظیمات و رکوردهای فرم/آمار را بررسی می‌کند.

## ۴. اسناد، Container و CI

- به‌روزرسانی `README.md`، `CONTRIBUTING.md` و `docs/{installation,update,deployment,testing,configuration,development,release,security,troubleshooting,architecture,feature-development,multilingual,contributing}.md` با مسیرهای واقعی `apps/yii3/public`، `apps/yii3/.env`، `php apps/yii3/yii ...`، `apps/yii3/tests/run-all.php` و ساختار Yii3.
- `Containerfile`: build CSS از ریشه، `composer install --working-dir=apps/yii3`، vendor در `apps/yii3/vendor`، docroot `apps/yii3/public`، volumeهای `apps/yii3/storage` و `apps/yii3/public/upload`، مسیرهای `.env`/`.install.lock` در `apps/yii3/storage/config`. `docker/apache-vhost.conf` و `.dockerignore` به‌روز شدند و `apps/yii3/public/.htaccess` برای بازنویسی مسیرها اضافه شد.
- `.github/workflows/ci.yml`: MySQL 8.4 روی `13362`، متغیرهای ایزوله `STAGE05_*`/`STAGE06_*`، `STAGE05_EXPECTED_DATADIR=/var/lib/mysql`، نصب Composer در `apps/yii3`، lint/style/phpstan/audit، build و diff CSS، و اجرای `apps/yii3/tests/run-all.php`.
- `.github/workflows/release.yml`: build CSS، نصب production dependencyها در `apps/yii3`، بسته‌بندی آرشیو با `apps/yii3` (بدون tests/runtime/storage) و image از `Containerfile` جدید.
- فایل‌های جدید `apps/yii3/phpstan.neon`، `apps/yii3/phpcs.xml`، `apps/yii3/tests/php-lint.php`، `apps/yii3/tests/run-all.php`.

## ۵. تست‌ها و نتایج واقعی

محیط: PHP 8.3.37، Composer phar، MySQL ایزوله روی `127.0.0.1:13362` با datadir محلی، Windows Git Bash.

| بررسی | نتیجه |
| --- | --- |
| `php apps/yii3/tests/run-all.php` (۱۶ اسکریپت) | موفق؛ `All Yii3 tests passed (16 scripts)`، exit=0 |
| `console-operations.php` (نصب تازه CLI و وب، ۲۲ migration، seed، ارتقای legacy fixture، Analytics) | موفق؛ ۱۰۳ بررسی |
| `data.php` + `settings.php` (نصب تازه، تاریخچه، قرارداد legacy29، crypt) | موفق؛ ۱۸ بررسی harness + ۳۱ بررسی settings/db |
| `rbac-db.php` | موفق؛ ۹۴۴ بررسی DB، ۶۶۴ تصمیم route/identity، ۲۲ migration تاریخی |
| `auth-http.php` + `account-http.php` | موفق؛ ۱۹۱ بررسی HTTP احراز هویت + ۵۰ بررسی حساب/آواتار/audit/reset |
| `contract.php`، `public-contract.php`، `public-forms.php`، `admin-content.php`، `admin-operations.php` | موفق (exit=0؛ خروجی JSON وضعیت `passed`؛ admin-operations ۱۵۶ بررسی)؛ پس از پاک‌سازی شاخه‌های مردهٔ هدف Yii2، `admin-content.php` و `public-forms.php` دوباره اجرا و موفق شدند |
| `identity.php` | موفق؛ ۷۹ بررسی |
| `compatibility.php` | موفق؛ ۹۰ بررسی |
| `infrastructure.php`، `rbac.php`، `security.php`، `security-slice.php` | موفق؛ به‌ترتیب ۲۴۴، ۱۷، ۸، ۱۰ بررسی |
| آزمون مستقل ارتقای نسخهٔ قدیمی (اجرای واقعی کد Yii2 از `HEAD` در پوشهٔ موقت) | موفق: ۳۰ جدول/۲۳ ردیف migration با Yii2 ساخته شد؛ ردیف‌های legacy درج شد؛ `yii migrate` جدید «No new migrations found» داد؛ `seed 1` موفق بود؛ کاربر/رمز/صفحه/تنظیمات/تخصیص نقش preserved=yes؛ ۳۰ جدول/۲۳ migration باقی ماند |
| `php apps/yii3/tests/php-lint.php` | موفق؛ ۱۴۴ فایل |
| `vendor/bin/phpstan analyse` | موفق؛ ۰ خطا |
| `vendor/bin/phpcs` | موفق؛ ۰ خطا (۶۳۳ مورد auto-fix در ۲۴ فایل و یک استثنای مستند برای نام متدهای `History::up_m...` در `phpcs.xml`) |
| `composer audit --locked --abandoned=report` در `apps/yii3` | موفق؛ ۰ advisory |
| `composer validate --no-check-publish` | exit=0 با warningهای نسخه‌های دقیق (pinned) در `composer.json` |
| `npm ci && npm run build && npm audit` | موفق؛ ۰ vulnerability؛ `app.css` بازتولید شد |
| `npm run check:css` | طبق وضعیت موجود، ۲۱۶ selector تکراری در `design-system.css` گزارش و با کد 1 خارج شد؛ این ابزار در CI gate نیست |

## ۶. معیارهای پذیرش

| معیار | وضعیت |
| --- | --- |
| شناسایی و حذف کد/وابستگی Yii2 بدون مصرف‌کنندهٔ پنهان | تکمیل شد؛ root `vendor` و `composer.json/lock` حذف و تست‌ها بدون آن موفق‌اند |
| حفظ مسیر ارتقای نصب‌های قبلی | تکمیل شد؛ ۲۲ migration و تاریخچه و ارتقای واقعی از کد `HEAD` قدیمی تأیید شد |
| به‌روزرسانی اسناد | تکمیل شد |
| به‌روزرسانی container | فایل‌ها به‌روز شدند؛ ساخت واقعی image بررسی نشد (Docker روی این ماشین نصب نیست) |
| به‌روزرسانی CI | فایل‌ها به‌روز شدند؛ اجرای واقعی GitHub Actions بررسی نشد |
| تست دوبارهٔ نصب تازه | تکمیل شد (CLI و وب در `console-operations.php` و تست‌های contract/public/data) |
| تست دوبارهٔ ارتقای نسخهٔ قدیمی | تکمیل شد (fixture قدیمی + آزمون واقعی کد Yii2 از `HEAD` در محیط موقت) |
| عدم حذف ستون یا داده | تکمیل شد؛ هیچ migration/DDL داده‌ای تغییر نکرد و داده‌های legacy در آزمون ارتقا حفظ شدند |
| حذف/تضعیف‌نکردن تست‌ها | تست‌های فقط-Yii2 حذف و تست‌های وابسته به مقایسه با Yii2 به بررسی مستقیم Yii3 تبدیل شدند. شمارش‌ها به‌دلیل حذف تکرار oracle قدیمی کمترند (مثلاً `rbac-db` از ۲۱۱۷ به ۹۴۴، `console-operations` از ۱۰۵ به ۱۰۳، `auth-http` از ۱۹۶ به ۱۹۱)؛ بررسی‌های رفتاری Yii3 حفظ شده‌اند و هیچ تست Yii3 به‌خاطر شکست حذف یا skip نشد. |

## ۷. موارد بررسی‌نشده و محدودیت‌ها

- Docker روی این ماشین نصب نیست؛ `docker build` و اجرای کانتینر بررسی نشد. صحت مسیرهای Containerfile/vhost به‌صورت متنی کنترل شد، نه با image واقعی.
- GitHub Actions و `release.yml` به‌صورت محلی/از راه دور اجرا نشدند؛ فقط فایل‌ها به‌روز و دستورهای معادل محلی اجرا شدند.
- بررسی symlink در Windows طبق رفتار موجود تست‌ها skip می‌شود.
- آزمون ارتقای واقعی روی یک snapshot از production انجام نشد؛ با کد Yii2 همان `HEAD` در محیط ایزوله و دادهٔ مصنوعی انجام شد و دیتابیس/پوشهٔ موقت پاک شد. پذیرش دستی مرورگر، SMTP واقعی و چک‌لیست‌های production مرحلهٔ ۱۴/۱۵ همچنان باز هستند و این گزارش ادعای آمادگی production نیست.
- `npm run check:css` به‌علت بدهی موجود ۲۱۶ selector تکراری exit=1 می‌دهد؛ در CI به‌عنوان gate استفاده نشد و در مستندات توضیح داده شد.

## ۸. روش بازگشت

- تغییرات این مرحله در یک commit روی برنچ `migration/yii3` ثبت شده است (بدون push). برای بازگشت کامل کد، آن commit با `git revert <hash>` برگردانده شود (از جمله بازیابی `common/`، `console/`، `frontend/`، `vendor/` ریشه، `composer.json/lock` و `.bowerrc`).
- هیچ migration، ستون یا داده‌ای در این مرحله حذف/تغییر نشده است؛ دیتابیس و فایل‌های upload دست‌نخورده‌اند. برای بازگشت عملیاتی، نسخهٔ کد/آرشیو قبلی و backup هماهنگ دیتابیس، `apps/yii3/.env`، `storage` و `upload` (مطابق سیاست نگهداری) بازیابی می‌شوند.
- پس از این مرحله بازگشت فوری به runtime حذف‌شده فرض نمی‌شود؛ طبق تصمیم کاربر پنجرهٔ بازگشت بسته اعلام شده است.

## ۹. وضعیت و اقدام بعدی

مرحلهٔ ۱۶ تکمیل و روی برنچ `migration/yii3` commit شد. هیچ push، انتشار یا تغییر production انجام نشد. مرحلهٔ بعد خودکار نیست؛ انتشار production مرحلهٔ ۱۵ همچنان به مجوز صریح کاربر، دسترسی/پیکربندی production و تکمیل چک‌لیست‌های [گزارش آمادگی مرحلهٔ ۱۵](yii3-stage-15-readiness.md) وابسته است.
