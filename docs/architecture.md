# معماری KamanCMS

برنامه روی Yii3 اجرا می‌شود. کد اجرایی Yii2 و وابستگی‌های runtime آن حذف شده‌اند؛ اما نام جدول‌ها، ستون‌ها، تاریخچهٔ ۲۲ migration و قالب داده‌های ذخیره‌شده برای ارتقای نصب‌های قدیمی حفظ شده‌اند.

## نمای کلی

```text
Browser / API client
        |
        v
apps/yii3/public (Document Root, index.php, install.php, router.php)
        |
        v
Yii3 HTTP application (yiisoft/yii-http) + DI definitions in config/di-web.php
        |
        +--> src/Web            middleware، session، CSRF، احراز هویت، حساب کاربری
        +--> src/Content        صفحات عمومی، محتوا، فرم‌ها، پنل مدیریت، Analytics
        +--> src/Rbac           بررسی دسترسی و سازگاری RBAC قدیمی
        +--> src/Infrastructure دیتابیس، تنظیمات، cache، lock، backup، سازگاری داده
        +--> src/Console        CLI، نصب‌کننده، migrator، seeder و migrationها
        v
Yiisoft DB / PDO
        v
MySQL / MariaDB
```

## مسئولیت مسیرهای اصلی

| مسیر | مسئولیت |
| --- | --- |
| `apps/yii3/config/di-web.php` | سرویس‌ها، مسیرها، middleware pipelines و مسیرهای runtime |
| `apps/yii3/src/Web` | ورود، خروج، بازیابی رمز، حساب کاربری، کوکی و session |
| `apps/yii3/src/Content` | سایت عمومی، وبلاگ، جست‌وجو، فرم‌های عمومی، پنل مدیریت و audit |
| `apps/yii3/src/Rbac` | کنترل دسترسی مسیرها و پل سازگاری با ردیف‌های RBAC قدیمی |
| `apps/yii3/src/Infrastructure` | اتصال دیتابیس، `SystemSettings`، `FileCache`، `FileLock`، `BackupService`، `DataCompatibility` |
| `apps/yii3/src/Console` | `Cli`، `InstallerService`، `InstallerWorkflow`، `Migrator`، `History`، `Seeder`، Analytics و ۲۲ migration تاریخی |
| `apps/yii3/views` و `messages` | قالب‌ها و ترجمه‌ها |
| `apps/yii3/public` | Document Root، entry scriptها، CSS/JS، تصاویر و upload |
| `apps/yii3/tests` | تست‌های standalone PHP و ابزار اجرای همهٔ تست‌ها |

ریشه مخزن نباید Document Root وب‌سرور باشد؛ Document Root باید `apps/yii3/public` باشد.

## چرخه پردازش درخواست

1. وب‌سرور یا `router.php` درخواست را به `apps/yii3/public/index.php` می‌رساند.
2. `HttpApplicationRunner` با `AppConfig` و `config/di-web.php` برنامه را می‌سازد.
3. middlewareها به ترتیب اجرا می‌شوند: session و کوکی، شناسایی کاربر، Maintenance، CSRF، Analytics، مسیریابی و کنترل دسترسی.
4. مسیرها در `config/di-web.php` تعریف شده‌اند و actionها در `src/Content`، `src/Web` یا `src/Security` قرار دارند.
5. action ورودی را می‌خواند، permission را بررسی می‌کند، از سرویس‌ها و `ConnectionInterface` استفاده می‌کند و پاسخ HTML، redirect، JSON یا فایل برمی‌گرداند.
6. خطاهای پیش‌بینی‌نشده در `AppErrorMiddleware` به پاسخ 500 بدون افشای جزئیات تبدیل و در log ثبت می‌شوند.

## Configuration و Environment

`Environment` فایل `apps/yii3/.env` (یا مسیر `APP_ENV_FILE`) را می‌خواند و متغیرهای از قبل تنظیم‌شده را بازنویسی نمی‌کند. مسیر runtime پیش‌فرض `apps/yii3/runtime` است و در تست‌ها با `STAGE05_RUNTIME_PATH` یا `STAGE12_RUNTIME_PATH` جدا می‌شود. جزئیات متغیرها در [راهنمای تنظیمات](configuration.md) آمده است.

## Migration و سازگاری داده

- تاریخچهٔ migrationها در `apps/yii3/src/Console/Migrations` و `src/Console/History.php` است: ۲۲ نسخه با همان نام‌های قدیمی و جدول `migration`.
- `Migrator` نسخه‌های اجراشده را از جدول `migration` می‌خواند و نسخه‌های غایب را به ترتیب اجرا می‌کند؛ نصب‌های قدیمی بدون تغییر تاریخچه ارتقا می‌یابند.
- `DataCompatibility` و `config/data-contract.php` قرارداد ۲۹ جدول برنامه (`legacy29`) را برای نوشتن‌های سازگار بررسی می‌کنند.
- تغییر schema در آینده فقط با migration جدید و بدون حذف داده‌های موجود انجام می‌شود.
- رمزها و توکن‌های قدیمی با `password_hash`/`password_verify` و فرمت‌های مستند پشتیبانی می‌شوند؛ runtime Yii2 بارگذاری نمی‌شود.
- `Yii2RbacBridge` نام تاریخی یک سرویس داخلی Yii3 برای خواندن ردیف‌های RBAC قدیمی است و به کتابخانهٔ Yii2 وابسته نیست.

## Frontend و Assetها

- Viewهای عمومی و مدیریت در `apps/yii3/views`.
- ورودی Tailwind در `apps/yii3/public/assets/copied/css/src/app.css` و خروجی build در `apps/yii3/public/assets/copied/css/app.css` است.
- `design-system.css` توکن‌ها و قواعد اختصاصی و `fonts.css` فونت‌ها را نگه می‌دارد.
- JavaScript بدون framework در `apps/yii3/public/js`.
- تصاویر و فونت‌ها در `apps/yii3/public/img` و `assets`.
- پس از تغییر کلاس‌ها یا Viewها `npm run build` اجرا و تغییر `app.css` بررسی می‌شود.

## نقاط امنیتی معماری

- مسیرهای مدیریت به احراز هویت و RBAC نیاز دارند؛ پیش‌فرض رد است مگر مسیر عمومی ثبت شده باشد.
- عملیات تغییردهنده POST و CSRF معتبر می‌خواهند.
- آپلودها با بررسی اندازه، پسوند، MIME و نام تولیدشده توسط سرور ذخیره می‌شوند.
- HTML ذخیره‌شده برای نمایش عمومی با HTML Purifier پاک‌سازی می‌شود.
- رزومه‌ها در `apps/yii3/storage/resumes` خارج از Document Root و دانلود آن‌ها از مسیر محافظت‌شده انجام می‌شود.
- تنظیمات حساس با `APP_DATA_ENCRYPTION_KEY` رمزنگاری می‌شوند.
- پاسخ‌های خطا و logها از افشای رمز، token و مسیرهای حساس جلوگیری می‌کنند.
