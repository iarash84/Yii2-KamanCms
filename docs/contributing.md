# مشارکت در توسعه

راهنمای اصلی مشارکت در [CONTRIBUTING.md](../CONTRIBUTING.md) است. این فایل خلاصه قواعد فنی مخصوص پروژه را نگه می‌دارد.

- Issue یا Pull Request باید مسئله و نتیجه مورد انتظار را روشن توضیح دهد.
- تغییر بزرگ بهتر است پیش از پیاده‌سازی در Issue مطرح شود.
- commitها کوچک، مرتبط و با پیام روشن باشند.
- تغییرات موجود و نامرتبط دیگران بازنویسی نشوند.
- قابلیت جدید باید migration، permission، ترجمه، تست و مستندات لازم را همراه داشته باشد.
- UI در RTL/LTR و اندازه موبایل بررسی شود.
- اطلاعات حساس یا داده واقعی کاربران در نمونه، تست و تصویر قرار نگیرد.
- تاریخچهٔ ۲۲ migration تاریخی نباید حذف یا بازنویسی شود؛ تغییر schema فقط با migration جدید و بدون حذف داده انجام شود.

پیش از ارسال Pull Request اجرا کنید:

```powershell
php apps/yii3/tests/run-all.php
php apps/yii3/tests/php-lint.php
apps/yii3/vendor/bin/phpcs --standard=apps/yii3/phpcs.xml
apps/yii3/vendor/bin/phpstan analyse --configuration=apps/yii3/phpstan.neon --no-progress
composer audit --working-dir=apps/yii3 --locked --abandoned=report
npm audit --audit-level=moderate
npm run build
```

در توضیح PR، روش آزمایش دستی، migrationهای تازه و اثر تغییر بر امنیت یا سازگاری نسخه قبل را ذکر کنید.
