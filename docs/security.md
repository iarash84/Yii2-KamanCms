# راهنمای امنیت

این سند چک‌لیست مدیر سرور و توسعه‌دهنده است. روش ارسال گزارش خصوصی در [SECURITY.md](../SECURITY.md) آمده است.

## محیط عملیاتی

- HTTPS فعال باشد.
- Document Root فقط `apps/yii3/public` باشد و بازنویسی درخواست‌های غیرفایل به `index.php` انجام شود.
- `apps/yii3/.env`، `apps/yii3/storage`، `apps/yii3/runtime`، backupها، logها و رزومه‌ها از وب قابل دسترسی نباشند.
- حساب دیتابیس کمترین مجوز لازم را داشته باشد.
- PHP، Yii3 و وابستگی‌های Composer مرتب به‌روزرسانی شوند.
- `apps/yii3/.install.lock` پس از نصب حفظ شود و دسترسی دوباره به Installer پاسخ 403 بدهد.

## برنامه

- برای مسیر جدید مدیریتی permission مشخص و بررسی دسترسی در `apps/yii3/src/Rbac` و `apps/yii3/config/di-web.php` تعریف کنید.
- عملیات ایجاد، ویرایش و حذف را با POST و CSRF انجام دهید.
- خروجی متنی را encode و HTML مجاز را با HTML Purifier پاک‌سازی کنید.
- آپلود را بر اساس MIME واقعی، پسوند و اندازه کنترل کنید.
- هیچ رمز، token یا محتوای حساس را log نکنید.
- آخرین `superAdmin` نباید حذف یا تنزل نقش داده شود.
- سازگاری رمز و توکن قدیمی از طریق `password_hash`/`password_verify` و فرمت‌های مستند حفظ می‌شود؛ runtime قدیمی Yii2 دیگر بارگذاری نمی‌شود.

## بررسی دوره‌ای

```powershell
composer audit --working-dir=apps/yii3 --locked --abandoned=report
npm audit --audit-level=moderate
php apps/yii3/tests/run-all.php
```

نسخه‌های پشتیبان را رمزنگاری و Restore را به‌صورت دوره‌ای در محیط جدا آزمایش کنید.
