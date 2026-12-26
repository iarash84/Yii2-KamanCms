# استقرار در محیط عملیاتی

برای ساخت خودکار GitHub Release و image کانتینر بر اساس تگ نسخه، [راهنمای انتشار](release.md) را ببینید.

## آماده‌سازی انتشار

```powershell
composer install --working-dir=apps/yii3 --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php apps/yii3/yii install
php apps/yii3/yii migrate --interactive=0
```

فایل `apps/yii3/.env` محیط مقصد را جداگانه ایجاد کنید یا با نصب‌کننده بسازید. نصب‌کننده رمز مدیر را در `.env` ذخیره نمی‌کند و کلیدهای تصادفی برنامه را می‌سازد.

## وب‌سرور

- Document Root فقط `apps/yii3/public` باشد.
- بازنویسی مسیرهای غیرفایل به `index.php` فعال باشد؛ فایل `.htaccess` در `apps/yii3/public` برای Apache قرار دارد و کانتینر از `docker/apache-vhost.conf` استفاده می‌کند.
- HTTPS و تغییر مسیر دائمی HTTP به HTTPS فعال باشد.
- فایل‌های مخفی، `apps/yii3/.env`، `apps/yii3/vendor`، `apps/yii3/runtime`، `apps/yii3/storage` و ریشه مخزن از وب قابل دریافت نباشند.
- اندازه درخواست با محدودیت upload برنامه هماهنگ باشد.
- هدر کشور فقط از reverse proxy مورد اعتماد پذیرفته شود.

## پس از انتشار

- وجود `apps/yii3/.install.lock` و کلیدهای `APP_*` را کنترل کنید.
- صفحه اصلی، ورود، فرم‌ها و دانلود محافظت‌شده را smoke test کنید.
- cron یا scheduler لازم برای وظایف زمان‌بندی‌شده را در سطح سرور تنظیم کنید.
- logهای `apps/yii3/runtime` و `apps/yii3/storage`، فضای دیسک، خطاهای 5xx و زمان پاسخ را پایش کنید.

## پردازش Analytics

ثبت Analytics در وب فقط یک event ناشناس را در صف فایل قرار می‌دهد. Worker را از ریشه پروژه اجرا کنید:

```powershell
php apps/yii3/yii analytics/process
```

برای اجرای یک بار در cron یا scheduler مقدار positional `1` را بدهید. Worker باید با همان کاربر دسترسی خواندن/نوشتن مسیر `APP_ANALYTICS_QUEUE_PATH` (پیش‌فرض نسبت به `apps/yii3`: `storage/analytics-queue`) و دسترسی دیتابیس اجرا شود. پاک‌سازی markerهای قدیمی را جداگانه زمان‌بندی کنید:

```powershell
php apps/yii3/yii analytics/process 1
php apps/yii3/yii analytics/cleanup 90
```

در production مسیر صف را روی دیسک محلی پایدار و خارج از Document Root تنظیم کنید. در چند سرور وب، این صف فایل محلی مشترک نیست؛ در آن معماری باید یک صف مشترک مانند Redis یا broker دیگری به‌صورت جداگانه طراحی و نصب شود.

نسخه پشتیبان دیتابیس و uploadها باید خارج از Document Root و ترجیحاً روی فضای جداگانه نگهداری شود.

## کانتینر

```powershell
docker build -f Containerfile -t yii2-kamancms:local .
docker run --name yii2-kamancms -p 8080:80 `
  -v yii2-kamancms-storage:/var/www/html/apps/yii3/storage `
  -v yii2-kamancms-upload:/var/www/html/apps/yii3/public/upload `
  yii2-kamancms:local
```

فایل `.env` و قفل نصب در صورت تنظیم نبودن `APP_ENV_FILE` و `INSTALL_LOCK_FILE` در `apps/yii3/.env` و `apps/yii3/.install.lock` قرار می‌گیرند؛ در image مسیرهای پیش‌فرض به `/var/www/html/apps/yii3/storage/config/.env` و `.install.lock` تنظیم شده‌اند. برای نصب از مرورگر، `/install.php` را باز کنید و سپس دیتابیس را با یک worker پردازش Analytics هماهنگ کنید.
