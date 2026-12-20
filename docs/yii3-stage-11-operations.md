# گزارش مرحلهٔ ۱۱ — فایل، تنظیمات و عملیات مدیریتی حساس

تاریخ اجرا: ۲۰۲۶-۱۲-۱۹ (تغییرها روی `migration/yii3` بدون commit، push یا انتشار)

## دامنه و فایل‌ها

مرحلهٔ ۱۱ در یک handler مشترک (`AdminOperationsAction`) با پوستهٔ مشترک مدیریت (`views/admin/ops.php`) پیاده شد. مسیرها و مجوزها با `AdminRoute` و `RouteAuthorization` تعیین می‌شوند و middleware مشترک `AdminContentGuard` و `AdminAuditMiddleware` (با فیلتر پارامترهای query و ثبت بدون secret) اعمال می‌شود. هیچ تغییری در schema، دادهٔ واقعی، کد Yii2 یا وابستگی‌ها انجام نشد.

### فایل‌های جدید

- `apps/yii3/src/Content/MediaStorage.php` — اعتبارسنجی آپلود (اندازه، نوع/MIME، پسوند، محتوای PDF)، نام تصادفی ۴۰ کاراکتری سازگار با Yii2، پوشهٔ نرمال‌شده، حذف محدود به webroot.
- `apps/yii3/src/Infrastructure/BackupService.php` — تولید backup با قالب `yii2-kamancms-backup` v3، پذیرش قالب قدیمی `yii2-website-backup` v2/v3، اعتبارسنجی جدول/ستون/ردیف، تراکنش با FK checks خاموش/روشن، بازگردانی واقعی.
- `apps/yii3/src/Content/AdminOperationsAction.php` — رسانه، کاربران، تنظیمات عمومی/فوتر/درباره/خانه/شبکه‌های اجتماعی/سیستم/ایمیل، پیام‌ها، اعلان‌ها، audit، export و backup.
- `apps/yii3/views/admin/ops.php` — پوستهٔ مشترک صفحات عملیات.
- `apps/yii3/tests/admin-operations.php` — آزمون HTTP ایزوله با ۱۵۸ بررسی: ماتریس RBAC، رسانه، رزومهٔ خصوصی، کاربران، تنظیمات و secret، پیام‌ها/اعلان، audit، export و backup/restore دوطرفه.

### فایل‌های تغییرکرده

- `apps/yii3/config/di-web.php` — ثبت DI، مسیرهای جدید و مسیرهای create، دانلود رزومه و query (عرضهٔ GET/POST فرصت همکاری).
- `apps/yii3/src/Content/AdminRoute.php` — حل کنترلر/اکشن از `RouteAuthorization::ACTIONS` (نام‌های خط‌تیره‌دار) و نگاشت مسیر قدیمی `resume-download`.
- `apps/yii3/src/Content/AdminAuditMiddleware.php` — فیلتر allowlist پارامترهای query و ثبت به‌صورت object تا secret در audit/log افشا نشود.
- `apps/yii3/src/Content/PublicMediaAction.php` — سرو inline فقط PDF تأییدشده با `Content-Type: application/pdf` و `X-Content-Type-Options: nosniff`.
- `apps/yii3/src/Rbac/RouteAuthorization.php` — افزودن `media/update-alt`.
- `apps/yii3/src/Security/ResumeAction.php` — اصلاح جدول query از `opportunity` به `opportunity_submission` و حفظ محدودیت مسیر زیر `storage`.
- `docs/yii3-migration-plan.md` — به‌روزرسانی وضعیت مرحلهٔ ۱۱ با شواهد.

## نتیجهٔ آزمون‌ها

| بررسی | نتیجه |
| --- | --- |
| `admin-operations.php` | **موفق (exit 0): ۱۵۸ بررسی** |
| `admin-content.php` (رگرسیون مرحلهٔ ۱۰) | **موفق (exit 0):** ۹۸ Yii2 + ۹۹ Yii3 + ۱۳ cross-target = ۲۱۰ بررسی |
| `public-contract.php` (رگرسیون مرحلهٔ ۰۸) | **موفق (exit 0)** |
| `security-slice.php` | **موفق (exit 0): ۱۰ بررسی** |
| `php -l` فایل‌های جدید/تغییرکرده | **موفق** |
| `git diff --check` | **موفق** (فقط هشدار CRLF در دو فایل تغییرنکرده از این مرحله) |
| پاک‌سازی | دیتابیس‌ها، کاربران، runtime، نشست‌ها، لاگ‌ها و آپلودهای آزمایشی ایزوله پس از آزمون حذف شدند؛ فایل‌های واقعی آپلود تغییر نکردند. |

دستور آزمون اصلی:

```bash
STAGE05_ISOLATED_TARGET=1 \
STAGE05_ADMIN_DSN='mysql:host=127.0.0.1;port=13362;charset=utf8mb4' \
STAGE05_ADMIN_USER=root STAGE05_ADMIN_PASSWORD='' \
php apps/yii3/tests/admin-operations.php
```

## وضعیت معیارهای پذیرش

| معیار | وضعیت | شاهد |
| --- | --- | --- |
| ماتریس مجوز تمام عملیات حساس | تأییدشده | بررسی‌های `rbac.*` برای مهمان (redirect login)، عضو (۴۰۳)، ویرایشگر/مدیر/سرپرست و رد متدهای GET روی backup/export؛ CSRF رسانه/export/restore |
| آپلود نامعتبر و مسیر مخرب | تأییدشده | رد پسوند/نوع/حجم/فایل خالی/PDF جعلی با ۴۰۰ و نبود ردیف/فایل؛ رد مسیرهای `../` در رسانه عمومی و رزومه؛ حذف محدود به webroot |
| دانلود خصوصی | تأییدشده | رزومه فقط از `storage` و فقط با مجوز؛ مهمان redirect، عضو ۴۰۳، مدیر ۲۰۰ با `Content-Disposition: attachment`؛ مسیر خارج از storage ۴۰۴؛ مسیر عمومی ۴۰۴؛ ثبت audit دانلود |
| نام و مجوز فایل | تأییدشده | نام تصادفی ۴۰ hex، حفظ بایت‌ها، پوشهٔ نرمال‌شده، فایل PDF عمومی با هدر درست، فایل خصوصی خارج webroot؛ مجوز ۰۶۴۰ best-effort (روی ویندوز معنای POSIX ندارد) |
| حفاظت secret | تأییدشده | ذخیرهٔ رمز SMTP به‌صورت ciphertext با کلید محیطی، نمایش placeholder خالی در فرم، حفظ ciphertext با ارسال خالی، عدم وجود رمز در خروجی/HTML/export/backup/لاگ‌ها، عدم ذخیره در test-connection خطادار |
| قالب export | تأییدشده | CSV با BOM UTF-8، هدر ستون‌های دقیق هر نوع، محتوای ردیف‌ها، خنثی‌سازی فرمول‌های `= + - @ tab`، رد نوع ناشناخته ۴۰۰ و CSRF |
| بازیابی واقعی backup | تأییدشده | تولید backup v3 از دیتابیس ایزوله، حذف/تغییر داده و بازگردانی کامل و مقایسهٔ ردیف‌ها؛ پذیرش قالب legacy v2؛ رد backup نامعتبر/جدول و ستون ناشناخته/پسوند اشتباه بدون تخریب داده؛ بازیابی backup Yii3 توسط سرور Yii2 و backup Yii2 توسط Yii3 در دیتابیس‌های جداگانه |
| تنظیمات، کاربران، پیام‌ها، اعلان و audit | تأییدشده | ذخیره/خواندن و اعتبارسنجی تنظیمات، محافظت آخرین superadmin، ایجاد/ویرایش/حذف کاربر با نقش و audit، خوانده‌شدن پیام‌ها و اعلان‌ها، حذف رزومه همراه پیام، ثبت و نمایش audit با فیلتر query |
| سازگاری Yii2 و داده | تأییدشده | قالب backup و رمزگذاری سازگار دوطرفه تست شد؛ هیچ تغییری در schema، فایل‌های Yii2 یا دادهٔ واقعی انجام نشد |

## تفاوت‌های عمدی و محدودیت‌ها

- **مجوزها:** پاسخ ۴۰۳ Yii3 در برابر ۵۰۰ harness Yii2 برای دسترسی غیرمجاز مانند مرحلهٔ ۱۰.
- **system clear:** فقط `runtime/cache/assets` را پاک می‌کند و CSS/JS کپی‌شدهٔ عمومی را حذف نمی‌کند (ایمن‌تر از حذف assetهای published در Yii2).
- **بازیابی backup:** پیش از حذف/درج، شکل جدول/ستون/ردیف اعتبارسنجی می‌شود و در صورت خطا rollback می‌کند؛ backup ناشناخته یا خارج از فهرست جداول مجاز رد می‌شود.
- **ایجاد پیام‌ها:** فرم create برای contact/order/opportunity اضافه شد؛ editهای مبنا در `RouteAuthorization` وجود نداشتند و منتقل نشدند.
- **درباره:** صفحهٔ ساده و ایمن با ویرایش متن و پیش‌نمایش بدون HTML خام است؛ متن release notes Yii2 منتقل نشد.
- **آزمون SMTP واقعی:** فقط مسیرهای اعتبارسنجی و خطای test-connection (میزبان خالی/نامعتبر) بدون ارسال شبکه‌ای آزموده شد؛ اتصال واقعی SMTP/TLS بررسی نشد.
- **آپلود رسانه:** روی ویندوز `chmod 0640` قابل اتکا نیست؛ فایل‌ها خارج از webroot برای رزومه و در webroot برای رسانهٔ عمومی هستند و نام/اعتبارسنجی محتوا اعمال می‌شود.
- **بازبینی بصری مرورگر:** انجام نشد؛ UI صفحات جدید از پوستهٔ مشترک مرحلهٔ ۱۰ استفاده می‌کند و آزمون HTTP پوشش داده است.
- **آزمون‌های قدیمی:** `contract.php` و `auth-http.php` همچنان به‌دلیل fixture قدیمی مرحلهٔ ۰۵ تغییر نکردند.

## بازگشت

- تغییرها فقط در `apps/yii3` و دو سند هستند؛ schema، داده، کد Yii2 و وابستگی‌ها تغییر نکرده‌اند.
- بازگشت کد: حذف `MediaStorage.php`، `BackupService.php`، `AdminOperationsAction.php`، `views/admin/ops.php`، `tests/admin-operations.php` و `docs/yii3-stage-11-operations.md` و برگرداندن `config/di-web.php`، `AdminAuditMiddleware.php`، `AdminRoute.php`، `PublicMediaAction.php`، `RouteAuthorization.php`، `ResumeAction.php` و `docs/yii3-migration-plan.md` به HEAD.
- فایل‌های رسانه/رزومه و backupهای تولیدشده در آزمون فقط در محیط ایزوله بودند و پاک شدند؛ هیچ فایل یا دادهٔ واقعی برای rollback حذف نشد.

## جمع‌بندی

همهٔ معیارهای پذیرش مرحلهٔ ۱۱ با آزمون ایزوله و واقعی تأیید شدند. مرحلهٔ ۱۲ آغاز نشد و commit/push/انتشار انجام نشد؛ ثبت تغییرها نیازمند مجوز صریح کاربر است.
