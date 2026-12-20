# گزارش مرحلهٔ ۱۲ — نصب، ارتقا، CLI و worker

تاریخ اجرا: ۲۰۲۶-۱۲-۲۰ (تغییرها روی `migration/yii3` بدون commit، push یا انتشار)

## دامنه و فایل‌ها

مرحلهٔ ۱۲ native پیاده شد: launcher `apps/yii3/yii`، `Cli` با فرمان‌های native، `InstallerService` و `InstallerWorkflow` برای نصب تازه/ارتقاء، `public/install.php` برای نصب‌کنندهٔ وب، `AnalyticsQueue`/`AnalyticsProcessor`/`AnalyticsWorker`/`AnalyticsMiddleware`/`VisitorReport` برای analytics و cron، و `RuntimePath` برای مسیر runtime ایزوله. هیچ تغییری در schema، دادهٔ واقعی یا کد Yii2 انجام نشد.

### فایل‌های جدید

- `apps/yii3/yii` — launcher CLI.
- `apps/yii3/src/Console/Cli.php` — فرمان‌های native (install, migrate, seed, analytics, cleanup, check, help).
- `apps/yii3/src/Console/InstallerService.php` — نصب تازه، ارتقا، env، lock.
- `apps/yii3/src/Console/InstallerWorkflow.php` — مراحل نصب‌کنندهٔ وب.
- `apps/yii3/src/Console/AnalyticsQueue.php` — قالب صف events.jsonl/.processing/.lock/worker.lock.
- `apps/yii3/src/Console/AnalyticsProcessor.php` — aggregation، dedupe، cleanup، worker lock.
- `apps/yii3/src/Console/AnalyticsWorker.php` — پردازشگر صف.
- `apps/yii3/src/Content/AnalyticsMiddleware.php` — ثبت GET عمومی در صف.
- `apps/yii3/src/Content/VisitorReport.php` — گزارش analytics برای داشبورد.
- `apps/yii3/src/Infrastructure/Environment.php` — بارگذاری env و DB_* و analyticsQueuePath.
- `apps/yii3/src/Config/RuntimePath.php` — مسیر runtime ایزوله.
- `apps/yii3/public/install.php` — نصب‌کنندهٔ وب با CSRF/CSP.
- `apps/yii3/tests/console-operations.php` — آزمون Stage 12 (۱۰۵ بررسی).

### فایل‌های تغییرکرده

- `apps/yii3/config/di-web.php` — ثبت middleware analytics و defaults native.
- `apps/yii3/views/admin/index.php` / `AdminContentAction` — analytics واقعی در داشبورد.
- `docs/yii3-migration-plan.md` — به‌روزرسانی وضعیت مرحلهٔ ۱۲.

## نتیجهٔ آزمون‌ها

<|channel|> بررسی | نتیجه |
| --- | --- |
| `console-operations.php` | **موفق (exit 0): ۱۰۵ بررسی** |
| `admin-content.php` (رگرسیون) | **موفق (exit 0)** |
| `admin-operations.php` (رگرسیون) | **موفق (exit 0)** |
| `public-contract.php` (رگرسیون) | **موفق (exit 0)** |
| `security-slice.php` (رگرسیون) | **موفق (exit 0)** |
| `php -l` فایل‌های جدید/تغییرکرده | **موفق** |
| `git diff --check` | **موفق** |
| پاک‌سازی | دیتابیس‌ها، کاربران، runtime، نشست‌ها، لاگ‌ها، env و صف‌های آزمایشی ایزوله پس از آزمون حذف شدند؛ دادهٔ واقعی Yii2 دست‌نخورده. |

دستور آزمون اصلی:

```
STAGE05_ISOLATED_TARGET=1 \
STAGE05_ADMIN_DSN='mysql:host=127.0.0.1;port=13362;charset=utf8mb4' \
STAGE05_ADMIN_USER='root' \
STAGE05_ADMIN_PASSWORD='' \
php apps/yii3/tests/console-operations.php
```

## رفتار پذیرفته‌شده

- نصب تازه CLI/web: ۲۲ migration، seed administrator، env بدون پسورد، کلیدهای ۶۴ hex، lock با متادیتا، schema byte-identical با Yii2.
- ارتقاء نصب موجود: migration history سازگار، schema بدون تغییر، seed insert-only و بدون تکرار/overwrite.
- analytics: queue format با Yii2، dedupe markers، worker lock غیرمسدود، صف نیمه‌پردازش‌شده حفظ می‌شود، پردازش هم‌زمان ناسازگار جلوگیری می‌شود، cleanup فقط markers منقضی را حذف می‌کند.
- نصب‌کنندهٔ وب: CSP nonce بدون unsafe-inline، CSRF، مراحل ۱–۹، lock پس از نصب.

## برنامهٔ rollback worker

- workerهای جدید متوقف شوند؛ نسخهٔ قدیمی با داده/صف سازگار دوباره فعال شود؛ ترتیب توقف و شروع ثبت شود.
- صف `.processing` در خطا حفظ می‌شود؛ worker lock با `flock(LOCK_EX|LOCK_NB)` جلوی پردازش هم‌زمان را می‌گیرد.

## محدودیت‌ها/تفاوت‌ها

- آزمون‌ها فقط در محیط ایزوله و دیتابیس dedicated اجرا شدند؛ دادهٔ production تغییر نکرد.
- بدون commit، push یا انتشار.
- بازبینی بصری مرورگر و آزمون SMTP/TLS خارج از دامنهٔ این مرحله است.
