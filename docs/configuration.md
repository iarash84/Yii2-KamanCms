# تنظیمات و Environment

## فایل محیط

برنامه فایل `apps/yii3/.env` را می‌خواند؛ مسیر را می‌توان با `APP_ENV_FILE` تغییر داد. متغیرهای محیطی از قبل تنظیم‌شده اولویت دارند و فایل `.env` آن‌ها را بازنویسی نمی‌کند. از `apps/yii3/.env.example` کپی بگیرید یا اجازه دهید نصب‌کننده فایل را بسازد. این فایل در Git نادیده گرفته می‌شود.

نمونهٔ حداقلی:

```dotenv
APP_ENV=prod
APP_LANGUAGE=fa
ADMIN_LANGUAGE=fa
APP_URL=https://example.com
APP_COOKIE_VALIDATION_KEY=
APP_DATA_ENCRYPTION_KEY=
APP_ANALYTICS_KEY=
APP_ANALYTICS_QUEUE_PATH=storage/analytics-queue

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=KamanCMS
DB_USER=root
DB_PASSWORD=
```

برای تولید هر کلید تصادفی:

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

هر کلید باید مقدار مستقل و رمزنگاری‌شده در Secret Manager یا دسترسی محدود داشته باشد. کلیدها را در Git یا log قرار ندهید.

## ایمیل

ارسال ایمیل با `symfony/mailer` انجام می‌شود. تنظیمات SMTP از پنل مدیریت (`/admin/setting/email`) ذخیره و رمز با `APP_DATA_ENCRYPTION_KEY` رمزنگاری می‌شود. حالت‌های بدون رمزنگاری، STARTTLS و SSL از پنل قابل انتخاب‌اند؛ در production از STARTTLS یا SSL و گواهی معتبر سرویس‌دهنده استفاده کنید. در تست‌ها و محیط‌های ایزوله ایمیل‌ها در فایل‌های capture ذخیره می‌شوند.

## مسیرهای runtime و storage

- `apps/yii3/runtime`: cache، session، log و HTML Purifier cache
- `apps/yii3/storage`: رزومه‌ها، صف Analytics و در کانتینر فایل‌های `.env` و `.install.lock`
- `apps/yii3/public/upload`: رسانه‌ها و آواتارها
- `apps/yii3/public/assets/copied/css/app.css`: خروجی build شدهٔ CSS

متغیرهای قدیمی `YII_ENV` و `YII_DEBUG` برای اجرای فعلی برنامه استفاده نمی‌شوند.
