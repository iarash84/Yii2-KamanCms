# راهنمای توسعه

## راه‌اندازی محلی

```powershell
composer install --working-dir=apps/yii3
npm install
Copy-Item apps/yii3/.env.example apps/yii3/.env
```

اطلاعات دیتابیس و کلیدهای `APP_*` را در `apps/yii3/.env` وارد کنید. سپس:

```powershell
php apps/yii3/yii migrate --interactive=0
php apps/yii3/yii seed
npm run build
php -S 127.0.0.1:8080 -t apps/yii3/public apps/yii3/public/router.php
```

- سایت: <http://127.0.0.1:8080/fa>
- پنل مدیریت: <http://127.0.0.1:8080/admin>

## ساختار کد

- `apps/yii3/src/Web`: middleware، احراز هویت، ورود و حساب کاربری
- `apps/yii3/src/Content`: صفحات عمومی، محتوا، فرم‌ها و پنل مدیریت
- `apps/yii3/src/Rbac`: کنترل دسترسی و پل سازگاری RBAC قدیمی
- `apps/yii3/src/Console`: CLI، نصب‌کننده، migrator، seeder، Analytics و migrationها
- `apps/yii3/src/Infrastructure`: دیتابیس، تنظیمات، cache، lock، backup و سازگاری داده
- `apps/yii3/config/di-web.php`: تعریف سرویس‌ها، مسیرها و middleware
- `apps/yii3/views`: قالب و صفحات
- `apps/yii3/messages`: ترجمه‌ها
- `apps/yii3/public`: Document Root، entry scriptها، CSS/JS و upload
- `apps/yii3/tests`: تست‌های standalone PHP

## CSS

منبع Tailwind در `apps/yii3/public/assets/copied/css/src/app.css` است. `npm run build` خروجی `apps/yii3/public/assets/copied/css/app.css` را می‌سازد و `npm run check:css` قواعد تکراری را بررسی می‌کند. خروجی را دستی ویرایش نکنید.

## بررسی‌ها

```powershell
php apps/yii3/tests/run-all.php
php apps/yii3/tests/php-lint.php
apps/yii3/vendor/bin/phpcs --standard=apps/yii3/phpcs.xml
apps/yii3/vendor/bin/phpstan analyse --configuration=apps/yii3/phpstan.neon --no-progress
composer audit --working-dir=apps/yii3 --locked --abandoned=report
git diff --exit-code -- apps/yii3/public/assets/copied/css/app.css
```

جزئیات تست‌ها و محیط ایزوله در [راهنمای تست](testing.md) قرار دارد. برای یک تغییر محدود ابتدا تست مرتبط و پیش از Pull Request مجموعه کامل را اجرا کنید.
