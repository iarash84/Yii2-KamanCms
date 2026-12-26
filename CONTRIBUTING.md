# راهنمای مشارکت

از مشارکت در توسعه این پروژه استقبال می‌شود. هدف این راهنما این است که Issueها و Pull Requestها قابل بررسی، آزمایش و نگهداری باشند.

## پیش از شروع

1. Issueهای باز را جست‌وجو کنید تا موضوع تکراری نباشد.
2. برای تغییر بزرگ، ابتدا Issue بسازید و درباره محدوده و اثر آن توافق کنید.
3. مشکلات امنیتی را مطابق [SECURITY.md](SECURITY.md) خصوصی گزارش کنید.

## محیط توسعه

مراحل کامل در [راهنمای توسعه](docs/development.md) آمده است. خلاصه راه‌اندازی:

```powershell
composer install --working-dir=apps/yii3
npm install
Copy-Item apps/yii3/.env.example apps/yii3/.env
php apps/yii3/yii install
npm run build
```

## انتظار از هر تغییر

- فقط فایل‌های مرتبط با مسئله تغییر کنند.
- تغییر دیتابیس migration سازگار با داده‌های موجود داشته باشد و تاریخچهٔ ۲۲ migration تاریخی حفظ شود.
- مسیر مدیریتی جدید پشت RBAC و بررسی دسترسی قرار بگیرد.
- متن رابط با سیستم ترجمهٔ `apps/yii3/messages` و ترجمه فارسی ارائه شود.
- قابلیت جدید تست خودکار و مستندات داشته باشد.
- رابط در RTL، LTR، موبایل و استفاده با صفحه‌کلید بررسی شود.
- secret، اطلاعات واقعی کاربران، upload و asset runtime وارد Git نشوند.

## کنترل کیفیت

پیش از Pull Request اجرا کنید:

```powershell
php apps/yii3/tests/run-all.php
php apps/yii3/tests/php-lint.php
apps/yii3/vendor/bin/phpcs --standard=apps/yii3/phpcs.xml
apps/yii3/vendor/bin/phpstan analyse --configuration=apps/yii3/phpstan.neon --no-progress
composer audit --working-dir=apps/yii3 --locked --abandoned=report
npm audit --audit-level=moderate
npm run build
git diff --exit-code -- apps/yii3/public/assets/copied/css/app.css
```

اگر اجرای بخشی ممکن نبود، علت را صریح در توضیح PR بنویسید.

## Pull Request

توضیح PR باید شامل مسئله، راه‌حل، روش آزمایش، تصویر تغییر رابط و اثر احتمالی بر migration، امنیت و نسخه‌های قبلی باشد. PR را تا حد ممکن کوچک نگه دارید و تغییر نامرتبط را جدا ارسال کنید.

ارسال مشارکت به معنی پذیرش [مجوز پروژه](LICENSE) و [آیین‌نامه رفتاری](CODE_OF_CONDUCT.md) است.
