# راهنمای تست و کنترل کیفیت

## پیش‌نیازها

برای تست‌های کامل PHP 8.2+، Composer، MySQL/MariaDB و افزونه `pdo_mysql` لازم است. تست‌های integration به یک دیتابیس جداگانه نیاز دارند.

## تست‌های PHP

ابتدا وابستگی‌ها را نصب کنید:

```powershell
composer install
```

برای ساخت دیتابیس تست، migration و بررسی نصب تازه:

```powershell
composer run test:prepare
```

سپس تست‌ها را اجرا کنید:

```powershell
composer test
```

نام پیش‌فرض دیتابیس `yii2_kamancms_test` است. در صورت نیاز این Environment Variableها را تنظیم کنید: `TEST_DB_HOST`، `TEST_DB_PORT`، `TEST_DB_NAME`، `TEST_DB_USER` و `TEST_DB_PASSWORD`.

`tests/Support/DatabaseTestCase.php` قبل از هر تست transaction باز می‌کند و بعد از تست rollback می‌کند. بنابراین تست‌ها نباید به ترتیب اجرای تست دیگری وابسته باشند.

## قرارداد HTTP مستقل از Yii2 (مرحلهٔ ۰۴)

[ابزار قرارداد](../tests/bin/stage04-contract.php) فقط به PHP CLI با افزونه‌های cURL و PDO MySQL نیاز دارد؛ Yii2 و PHPUnit را bootstrap نمی‌کند و وابستگی Composer تازه‌ای ندارد. اجرا فقط روی دو کپی محلیِ جدا از برنامه، با DB آزمایشی مستقل، capture ایمیل و مسیر ذخیرهٔ رزومهٔ جدا مجاز است. از داده، ایمیل، storage یا سرویس production استفاده نکنید.

قبل از اجرا:

1. هر دو کپی را با commit مبنای یکسان، روی loopback (برای نمونه `127.0.0.1:8137` و `:8138`) و در `YII_ENV=test` راه‌اندازی کنید. هر کپی باید DB مستقل با schema آماده داشته باشد.
2. برای هر مقصد `STAGE04_DB_DSN` را به MySQL روی loopback و دیتابیسی با نام شامل `test`، `contract`، `fixture` یا `candidate` محدود کنید. مسیرهای `STAGE04_MAIL_DIR` و `STAGE04_RESUME_DIR` باید به captureهای همان کپی اشاره کنند.
3. `STAGE04_ISOLATED_TARGET=1` را فقط پس از بررسی دستی جداسازی DB، فایل و ایمیل تنظیم کنید. این تأیید صریح است، نه جایگزین بررسی مقصد.
4. چهار رمز fixture را با متغیرهای محیطی `STAGE04_EDITOR_PASSWORD`، `STAGE04_ADMIN_PASSWORD`، `STAGE04_SUPER_PASSWORD` و `STAGE04_MEMBER_PASSWORD` بدهید. در صورت نیاز نام‌های یکتا را با متغیرهای متناظر `STAGE04_*_USERNAME` تنظیم کنید. رمزها باید مصنوعی باشند و در فایل یا گزارش نوشته نشوند.
5. fixtureها را جداگانه در هر DB تازه آماده کنید. برای هر مقصد، متغیرهای پایهٔ همان مقصد را تنظیم و اجرا کنید:

```powershell
$env:STAGE04_ISOLATED_TARGET = '1'
$env:STAGE04_BASE_URL = 'http://127.0.0.1:8137'
$env:STAGE04_DB_DSN = 'mysql:host=127.0.0.1;port=13362;dbname=stage04_contract'
$env:STAGE04_DB_USER = '<isolated-db-user>'
$env:STAGE04_DB_PASSWORD = '<isolated-db-password>'
$env:STAGE04_MAIL_DIR = 'C:\stage04\baseline\frontend\runtime\mail'
$env:STAGE04_RESUME_DIR = 'C:\stage04\baseline\storage\resumes'
php tests\bin\stage04-contract.php --prepare-fixtures
```

برای کپی دوم، URL، DSN، کاربر DB و دو مسیر capture را به مقادیر مستقل همان کپی تغییر دهید و همین دستور را تکرار کنید. فرمان آماده‌سازی کاربرهای fixture را درج می‌کند؛ برای اجرای دوباره، DB تازه یا نام‌های کاربری تازه به‌کار ببرید تا به قید یکتایی برخورد نکنید.

پس از آماده‌شدن هر دو مقصد، تنظیمات پایه را به کپی مبنا برگردانید و متغیرهای `STAGE04_COMPARE_URL`، `STAGE04_COMPARE_DB_DSN`، `STAGE04_COMPARE_DB_USER`، `STAGE04_COMPARE_DB_PASSWORD`، `STAGE04_COMPARE_MAIL_DIR` و `STAGE04_COMPARE_RESUME_DIR` را برای کپی دوم تنظیم کنید. ابزار با این فرمان اجرا می‌شود:

```powershell
php tests\bin\stage04-contract.php
```

ابزار فقط loopback را می‌پذیرد و تفاوت URL، DB و مسیرهای capture دو مقصد را الزام می‌کند. نتیجه شامل نام بررسی‌ها، تعداد، status مقایسه و تفاوت‌ها است؛ مقدار cookie، token، بدنهٔ پاسخ مدیریتی و محتوای ایمیل/فایل چاپ یا ذخیره نمی‌شود. مقایسه فقط CSRF، متن challenge، شناسهٔ bundle asset، زمان asset و line ending را نرمال می‌کند؛ body صفحات مدیریتی را مقایسه نمی‌کند. اثر DB، ایمیل و PDF از روی شمارنده‌ها سنجیده می‌شود، نه محتوای آنها.

Rate limiter عمومی بر اساس IP و scope محدود است؛ درخواست‌ها را با جعل IP دور نزنید. اگر در کپی آزمایشی به 429 رسیدید، فقط cache همان کپی ایزوله را پاک کنید یا پنجرهٔ محدودیت را صبر کنید. پس از تست، سرورها را متوقف و DB، captureها، sessionها و logهای مصنوعی را از محیط موقت خود حذف کنید.

## کنترل‌های استاتیک

```powershell
composer lint
composer style
composer analyse
composer security:audit
```

- `lint`: بررسی syntax فایل‌های PHP
- `style`: اجرای PHP_CodeSniffer طبق `phpcs.xml`
- `analyse`: اجرای PHPStan طبق `phpstan.neon`
- `security:audit`: بررسی advisoryهای Composer

## تست frontend و CSS

```powershell
npm install
npm run build
npm run check:css
```

برای توسعه پیوسته CSS:

```powershell
npm run dev
```

خروجی CSS تولیدی را دستی ویرایش نکنید؛ منبع تغییر `frontend/web/css/src/app.css` یا `frontend/web/css/design-system.css` است.

## تست کامل CI

فرمان اصلی پروژه برای کنترل کامل:

```powershell
composer ci
npm audit --audit-level=moderate
npm run build
```

تست نصب کامل، دیتابیس خالی و migrationها را نیز بررسی می‌کند:

```powershell
composer test:install
```

## تست دستی Feature

برای هر Feature علاوه بر تست خودکار، این موارد را بررسی کنید:

- کاربر مهمان و کاربر بدون permission مناسب
- درخواست با method نادرست و CSRF نامعتبر
- داده خالی، طول بیش از حد و ورودی مخرب
- خطای validation و خطای دیتابیس
- موفقیت و redirect صحیح
- RTL، LTR، موبایل و keyboard navigation برای UI
- log، audit، notification، cache و فایل‌های تولیدشده در صورت مرتبط‌بودن

## Debug کردن خطاها

1. ابتدا `YII_ENV` و `YII_DEBUG` را فقط در محیط توسعه بررسی کنید.
2. لاگ‌های runtime را در `frontend/runtime/logs` و `console/runtime/logs` بررسی کنید.
3. route و پارامترهای Request را در Controller بررسی کنید.
4. validation errors مدل را قبل از redirect یا پیام موفقیت log/نمایش دهید.
5. query و migration را با دیتابیس تست جداگانه بازتولید کنید.
6. برای خطای frontend، Console مرورگر، Network و خروجی `npm run build` را بررسی کنید.
7. برای رفتار permission، نقش، permission و route مورد استفاده را در RBAC و `frontend/modules/admin/Module.php` دنبال کنید.

Debug Toolbar و Gii فقط در محیط توسعه فعال باشند و نباید در Production در دسترس عمومی قرار بگیرند.
