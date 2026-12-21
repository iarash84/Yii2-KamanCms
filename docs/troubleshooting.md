# رفع اشکال

## CSS بارگذاری نمی‌شود

Document Root را روی `apps/yii3/public` قرار دهید، `npm run build` را اجرا کنید و دسترسی نوشتن `apps/yii3/public/assets` و `apps/yii3/runtime` را بررسی کنید. فایل `apps/yii3/public/assets/copied/css/app.css` خروجی build از `src/app.css` است؛ هرگز `app.css` را دستی ویرایش نکنید. برای وب‌سرور داخلی:

```powershell
php -S 127.0.0.1:8080 -t apps/yii3/public apps/yii3/public/router.php
```

## اتصال دیتابیس برقرار نیست

مقادیر `DB_HOST`، `DB_PORT`، `DB_NAME` و مجوز کاربر را در `apps/yii3/.env` بررسی و `php apps/yii3/yii install/check` را اجرا کنید. برای MySQL داخل Docker معمولاً `127.0.0.1` از داخل container به میزبان اشاره نمی‌کند.

## migration اجرا نمی‌شود

ابتدا `php apps/yii3/yii migrate/history` و متن کامل خطا را ببینید. migration اجراشده را ویرایش نکنید. تاریخچهٔ ۲۲ migration تاریخی و جدول `migration` باید حفظ شود. برای بازتولید خطا روی دیتابیس خالی از تست‌های ایزوله در [راهنمای تست](testing.md) استفاده کنید.

## تصاویر نمایش داده نمی‌شوند

وجود فایل، URL ذخیره‌شده، Document Root و permission پوشه را بررسی کنید. داده‌های نمونه با `php apps/yii3/yii seed` به assetهای `apps/yii3/public/img/portfolio` متصل می‌شوند. فایل‌های upload قدیمی را از `frontend/web/upload` به `apps/yii3/public/upload` منتقل کنید.

## اعلان‌ها کم نمی‌شوند

بازکردن جزئیات پیام، درخواست خدمات یا درخواست همکاری وضعیت آن را خوانده‌شده می‌کند. اگر ستون `read_at` موجود نیست، migrationهای جدید را اجرا کنید.

## خطای 403 در Installer

این رفتار پس از نصب طبیعی و ناشی از `apps/yii3/.install.lock` است. برای نصب مجدد ابتدا backup بگیرید و [راهنمای نصب](installation.md) را بخوانید.

## Installer در مرحله migration متوقف می‌شود

اگر Apache ویندوز خطای `AH02965` ثبت می‌کند، وب‌سرور به‌جای PHP CLI اجرا شده است. نسخه جدید Installer مسیر `php.exe` را جداگانه تشخیص می‌دهد. در نصب‌هایی که PHP وب و CLI مسیر متفاوت دارند، `PHP_CLI_BINARY` را در `apps/yii3/.env` یا محیط به مسیر کامل `php.exe` تنظیم و مرحله را دوباره اجرا کنید. جدول‌هایی که پیش‌تر ساخته شده‌اند مانع retry امن migration نمی‌شوند.

## خطای 500 بدون جزئیات در پاسخ

جزئیات استثناها عمداً در پاسخ HTTP و log عمومی نمایش داده نمی‌شوند تا رمز یا token افشا نشود. log فنی را در `apps/yii3/runtime/logs/stage05.log` و `apps/yii3/storage/logs/app.log` بررسی کنید و در صورت نیاز خطا را در محیط تست بازتولید کنید.

هنگام گزارش مشکل، نسخه PHP، سیستم‌عامل، مرحله بازتولید و بخش غیرحساس log را ضمیمه کنید؛ رمزها و اطلاعات کاربران را حذف کنید.
