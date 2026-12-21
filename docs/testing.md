# راهنمای تست و کنترل کیفیت

## پیش‌نیازها

برای تست‌های کامل PHP 8.2+، Composer، MySQL/MariaDB و افزونه‌های `pdo_mysql`، `intl`، `mbstring`، `openssl` و `fileinfo` لازم است. تست‌ها standalone PHP هستند و به PHPUnit وابسته نیستند.

## نصب وابستگی‌ها

```powershell
composer install --working-dir=apps/yii3
```

## تست‌های Yii3

تست‌ها روی یک MySQL ایزولهٔ loopback (`127.0.0.1:13362`) اجرا می‌شوند و قبل از هر اتصال، `datadir` و پرچم‌های ایزوله را بررسی می‌کنند. دیتابیس‌ها، کاربران، پورت‌ها و فایل‌های موقت هر تست منحصر به همان اجرا هستند و در پایان پاک می‌شوند.

```powershell
$env:STAGE05_ISOLATED_TARGET = "1"
$env:STAGE05_ADMIN_DSN = "mysql:host=127.0.0.1;port=13362;charset=utf8mb4"
$env:STAGE05_ADMIN_USER = "root"
$env:STAGE05_ADMIN_PASSWORD = ""
$env:STAGE06_ISOLATED_TARGET = "1"
php apps/yii3/tests/run-all.php
```

اگر MySQL تست روی `datadir` دیگری است، مقدار واقعی را در `STAGE05_EXPECTED_DATADIR` قرار دهید. مجموعهٔ کامل شامل این اسکریپت‌هاست: `security-slice`، `contract`، `public-contract`، `public-forms`، `admin-content`، `admin-operations`، `auth-http`، `rbac-db`، `identity`، `compatibility`، `data`، `console-operations`، `errors`، `infrastructure`، `rbac` و `security`. برای اجرای یک اسکریپت: `php apps/yii3/tests/<name>.php`.

`console-operations.php` نصب تازهٔ CLI و وب، ۲۲ migration تاریخی، `migrate/history`، `seed` و ارتقای یک دیتابیس با تاریخچهٔ ۲۲ migration قدیمی را بررسی می‌کند. `data.php` نصب تازه را با قرارداد `legacy29` (۲۹ جدول برنامه) و تاریخچهٔ migration مقایسه می‌کند. `contract.php` نصب CLI و رفتار HTTP عمومی را می‌سنجد. `public-contract.php`، `public-forms.php`، `admin-content.php` و `admin-operations.php` رفتار Yii3 را مستقیم و بدون مقایسه با runtime قدیمی می‌سنجند. `rbac-db.php` سیاست‌های مسیر و RBAC را روی fixture مصنوعی می‌آزماید. `identity.php` سازگاری hash/token قدیمی و جریان‌های حساب را بررسی می‌کند. `settings.php --no-db` فقط رمزنگاری را می‌سنجد و حالت کامل آن در `data.php` اجرا می‌شود.

برخی بررسی‌های symlink در Windows بدون دسترسی administrator به‌صورت صریح skip می‌شوند.

## کنترل‌های استاتیک

```powershell
php apps/yii3/tests/php-lint.php
apps/yii3/vendor/bin/phpcs --standard=apps/yii3/phpcs.xml
apps/yii3/vendor/bin/phpstan analyse --configuration=apps/yii3/phpstan.neon --no-progress
composer audit --working-dir=apps/yii3 --locked --abandoned=report
```

یا از `apps/yii3`:

```powershell
composer lint
composer style
composer analyse
composer security:audit
```

## تست frontend و CSS

```powershell
npm ci
npm run build
npm run check:css
```

`npm run check:css` فقط گزارش می‌دهد و چون در CSS فعلی قواعد تکراری وجود دارد با کد 1 خارج می‌شود. برای توسعه پیوسته CSS: `npm run dev`. خروجی `apps/yii3/public/assets/copied/css/app.css` را دستی ویرایش نکنید؛ منبع تغییر `apps/yii3/public/assets/copied/css/src/app.css` و `design-system.css` است. CI با `git diff --exit-code -- apps/yii3/public/assets/copied/css/app.css` به‌روزبودن خروجی را بررسی می‌کند.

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

1. لاگ‌های runtime را در `apps/yii3/runtime/logs` و `apps/yii3/storage/logs` بررسی کنید.
2. route و پارامترهای Request را در `apps/yii3/src/Web` و `apps/yii3/config/di-web.php` بررسی کنید.
3. validation errors مدل را قبل از redirect یا پیام موفقیت log/نمایش دهید.
4. query و migration را با دیتابیس تست جداگانه بازتولید کنید؛ migrationها در `apps/yii3/src/Console/Migrations` هستند.
5. برای خطای frontend، Console مرورگر، Network و خروجی `npm run build` را بررسی کنید.
6. برای رفتار permission، نقش، permission و route مورد استفاده را در `apps/yii3/src/Rbac` و `apps/yii3/config/di-web.php` دنبال کنید.
