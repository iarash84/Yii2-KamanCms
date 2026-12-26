# راهنمای نصب

این راهنما نصب یک نسخه تازه را توضیح می‌دهد. برای ارتقای سایت فعال، از [راهنمای ارتقا](update.md) استفاده کنید.

## پیش‌نیازها

- PHP 8.2 یا جدیدتر سازگار با Composer و افزونه‌های `intl`، `mbstring`، `openssl`، `pdo_mysql` و `fileinfo`
- MySQL یا MariaDB با پشتیبانی از `utf8mb4`
- Composer 2
- دسترسی نوشتن PHP به `apps/yii3/runtime`، `apps/yii3/storage` و `apps/yii3/public/assets` و `apps/yii3/public/upload`

برای توسعه رابط کاربری، Node.js نسخه LTS و npm نیز لازم‌اند.

## نصب وب

در ریشه مخزن:

```powershell
composer install --working-dir=apps/yii3 --no-dev --optimize-autoloader
```

Document Root را روی `apps/yii3/public` تنظیم و `/install.php` را باز کنید. نصب‌کننده پیش‌نیازها، دسترسی پوشه‌ها و اتصال دیتابیس را بررسی می‌کند؛ سپس ۲۲ migration تاریخی، حساب مدیر و تنظیمات اولیه را می‌سازد و فایل `apps/yii3/.env` و `apps/yii3/.install.lock` را می‌نویسد.

پیشرفت نصب در session مرورگر نگه‌داری می‌شود تا بارگذاری مجدد صفحه باعث از دست رفتن اطلاعات نشود. جابه‌جایی بین مراحل با AJAX انجام می‌شود و هنگام بررسی اتصال، اجرای migration و ذخیره تنظیمات، وضعیت پردازش قابل‌مشاهده است؛ در صورت غیرفعال‌بودن JavaScript فرم‌ها همچنان با بارگذاری معمولی کار می‌کنند. در هر مرحله می‌توانید با «بازگشت» مرحله قبل را اصلاح کنید. «شروع مجدد» فقط پس از تأیید کاربر، session نصب را پاک می‌کند و فرایند را از ابتدا آغاز می‌کند.

پس از پایان، وجود `apps/yii3/.install.lock` را بررسی کنید. این فایل نباید حذف یا در Git ثبت شود.

در Apache ویندوز، Installer مسیر `php.exe` را از `PHP_BINDIR` پیدا می‌کند. اگر PHP وب و PHP خط فرمان در مسیرهای جدا نصب شده‌اند، مسیر کامل CLI را پیش از شروع در `apps/yii3/.env` یا متغیر محیطی `PHP_CLI_BINARY` مشخص کنید:

```dotenv
PHP_CLI_BINARY="C:\xampp\php\php.exe"
```

## نصب CLI

```powershell
php apps/yii3/yii install
```

فرمان به‌صورت تعاملی اطلاعات لازم را می‌پرسد. برای نصب خودکار، متغیرهای `DB_*`، `ADMIN_*`، `SITE_NAME` و `APP_URL` را پیش از اجرا تنظیم کنید. رمزها را در خط فرمان یا log چاپ نکنید. در نصب خودکار می‌توانید `APP_ENV_FILE` و `INSTALL_LOCK_FILE` را برای مسیر فایل‌های محیط و قفل تنظیم کنید.

## بررسی نتیجه

```powershell
php apps/yii3/yii install/check
php apps/yii3/yii migrate/history
```

صفحه اصلی، ورود مدیر، صفحات زبان‌دار و نوشتن در `apps/yii3/runtime` را بررسی کنید. فایل `apps/yii3/.env` باید کلیدهای تصادفی `APP_COOKIE_VALIDATION_KEY`، `APP_DATA_ENCRYPTION_KEY` و `APP_ANALYTICS_KEY` و مشخصات دیتابیس را داشته باشد و نباید رمز مدیر را شامل شود. متغیرهای قدیمی `YII_ENV` و `YII_DEBUG` برای اجرای برنامه لازم نیستند.
