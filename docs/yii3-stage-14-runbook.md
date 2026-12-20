# Runbook مرحلهٔ ۱۴ — تمرین انتشار و بازگشت در staging

تاریخ: ۲۰۲۶-۱۲-۲۰  
دامنه: فقط staging/محیط آزمایشی روی MySQL اختصاصی `127.0.0.1:13362`؛ هیچ production یا دادهٔ واقعی تغییر نکرد.

## ۱. پیش‌نیازها و محیط staging

- برنچ کاری: `migration/yii3`، commit مبنا برای rehearsal: `34afa59`.
- دیتابیس staging: کپی از `stage05_stage12_manualweb` با نام `stage06_stage14_staging_763d0636` (۳۰ جدول، کاربر مدیر `webadmin`).
- کاربر DB staging: `stage14` با دسترسی فقط روی DB staging.
- پورت‌ها: Yii2 staging روی `127.0.0.1:8090`، Yii3 staging روی `127.0.0.1:8091`.
- ذخیره‌سازی staging:
  - Yii2: `frontend/web/upload` و `storage/resumes` و `storage/analytics-queue` در کپی staging.
  - Yii3: `apps/yii3/public/upload`، `apps/yii3/public/upload/avatar`، `storage/resumes`، `runtime`، `storage/analytics-queue`.
- mail capture: file transport در هر دو نسخه؛ هیچ ایمیل واقعی ارسال نشد.
- secretها فقط در env staging تنظیم شدند و در Git commit نشدند.

## ۲. ساخت artifact

1. کپی کامل مخزن به مسیر staging بدون `.git` (یا با commit hash ثبت‌شده).
2. اجرای `composer install --no-dev --prefer-dist --optimize-autoloader` در ریشه و در `apps/yii3`.
3. اجرای `npm ci` و `npm run build` برای CSS.
4. اجرای `php init --env=Production --overwrite=All`.
5. تنظیم `.env` production با `YII_ENV=prod`, `YII_DEBUG=0`, کلیدهای cookie/encryption/analytics، DB staging، `MAIL_USE_FILE_TRANSPORT=1`.
6. کنترل: debug/gii در production فعال نباشد؛ `php -l` روی فایل‌های PHP؛ audit composer.

## ۳. ترتیب سرویس‌ها در cutover

1. اعلام freeze نوشتن به تیم عملیات.
2. توقف worker analytics در هر دو نسخه.
3. توقف درخواست‌های نوشتن (فرم‌های عمومی/مدیریت) با نگه‌داشتن صفحات read-only یا نمایش maintenance.
4. گرفتن backup سازگار دیتابیس و فایل‌ها:
   - dump DB staging
   - کپی `upload`, `storage/resumes`, `storage/analytics-queue`
5. تعویض artifact/version و پاک‌سازی cache.
6. شروع سرویس جدید.
7. smoke test.
8. پایش در بازهٔ مصوب.

## ۴. Smoke test پس از تعویض

- صفحهٔ اصلی فارسی/انگلیسی.
- ورود مدیر با `webadmin`.
- مشاهدهٔ لیست contact submissions (دادهٔ نوشته‌شده در Yii3).
- فرم تماس عمومی.
- دانلود فایل خصوصی (رزومه) در صورت وجود.
- مدیریت رسانه/تنظیمات.
- worker analytics یک بار دستی.

## ۵. آستانه‌های توقف (stop thresholds)

- هر خطای 5xx در smoke test یا پایش.
- 403/404 روی مسیرهای قراردادشده.
- عدم امکان ورود مدیر یا RBAC.
- خطای DB/transaction.
- عدم خواندن تنظیمات رمزنگاری‌شده.
- latency بیش از ۲ ثانیه برای صفحهٔ اصلی در staging (بدون بار production).
- هر خطای worker analytics یا صف.
- هر تفاوت در دادهٔ نوشته‌شده پس از تعویض.

## ۶. سیاست نشست و توکن

- نشست‌های Yii2 و Yii3 جدا هستند؛ تعویض نسخه کاربران را logout می‌کند.
- فرم‌های باز در مرورگر پس از تعویض CSRF قدیمی دارند و submit آن‌ها باید با خطای 419/400 رد شود؛ کاربر باید فرم را دوباره باز کند.
- توکن‌های remember-me قدیمی پس از تعویض اعتبار ندارند.
- در پنجرهٔ بازگشت، فقط نشست جدید معتبر است.

## ۷. rollback

1. توقف نوشتن و worker.
2. فعال‌سازی artifact قبلی (Yii2).
3. شروع سرویس Yii2.
4. smoke test.
5. حفظ دادهٔ جدید Yii3 (DB/files) برای بررسی؛ restore کورکورانهٔ backup ممنوع.

## ۸. مسئول‌ها

- مسئول اجرا (deployment operator): تیم عملیات.
- مسئول تصمیم (decision owner): مالک محصول.
- مسئول بررسی داده: توسعه‌دهندهٔ migration.
- مسئول پایش: تیم عملیات.

## ۹. مدت مجاز قطعی و پایش

- مدت مجاز قطعی نوشتن: ۱۵ دقیقه (قابل تنظیم توسط مالک محصول).
- بازهٔ پایش پس از تعویض: ۶۰ دقیقه.
- پنجرهٔ بازگشت: ۲۴ ساعت یا تا تأیید صریح مالک محصول.

## ۱۰. شواهد rehearsal

- دادهٔ نوشته‌شده در Yii3: `contact_submission` id 1 با مقدار `Stage14 Test`.
- پس از rollback به Yii2، همان رکورد در `/admin/contact/index` قابل مشاهده بود.
- ورود مدیر در هر دو نسخه با رمز یکسان موفق بود.
- artifact بدون dev dependencies ساخته شد.

## ۱۱. نتیجهٔ release

- Rollback پیش‌فرض app-only است (بخش ۱۴.۲)؛ restore از backup قدیمی ممنوع است.
- بنابراین release production با شرایط بخش ۱۴.۳ مجاز است (app-only rollback + تکمیل چک‌لیست‌های ۱۲.۴ و ۱۳.۴).
- Release production مسدود است اگر نیازمند restore از backup قبل از تعویض باشد یا shared path/HTTPS تأیید نشده باشد.
- HTTPS/proxy واقعی production و shared upload path هنوز در محیط production تأیید نشده‌اند (بخش‌های ۱۲.۵ و ۱۳.۵).

## ۱۲. بررسی HTTPS و reverse proxy در production

### ۱۲.۱. پیکربندی production (Yii2)

- `APP_URL` باید با `https://` شروع شود (نمونه: `https://example.com`).
- وب‌سرور باید HTTPS را terminate کند و HTTP را با ۳۰۱ به HTTPS تغییر مسیر دهد.
- کوکی هویت Yii2 با `secure => YII_ENV_PROD` در `frontend/config/main.php` تنظیم شده است؛ در production کوکی فقط روی HTTPS ارسال می‌شود.
- هدر `Strict-Transport-Security` توسط `frontend/components/SecurityHeaders.php` فقط وقتی `isSecureConnection` درست باشد ارسال می‌شود.

### ۱۲.۲. اعتماد به proxy (مورد اعتماد بودن)

- Yii2 به‌صورت پیش‌فرض به `X-Forwarded-*` اعتماد نمی‌کند؛ `request` فقط `enableCsrfValidation` را فعال کرده و `trustedHosts` تنظیم نشده است.
- اگر reverse proxy بین کاربر و PHP-FPM قرار دارد، باید یا:
  - proxy هدرهای `X-Forwarded-Proto`/`X-Forwarded-For` را ارسال نکند و TLS را در PHP terminate کند، یا
  - `trustedHosts` در `frontend/config/main.php` (یا main-local production) با IP دقیق proxy تنظیم شود تا `isSecureConnection` درست کار کند.
- هدر کشور (`CF-IPCountry` و غیره) فقط از reverse proxy مورد اعتماد پذیرفته شود (طبق `docs/deployment.md`).

### ۱۲.۳. پیکربندی production (Yii3)

- `SecurityHeadersMiddleware` در `apps/yii3/src/Config/SecurityHeadersMiddleware.php` به `X-Forwarded-Proto` اعتماد **نمی‌کند** (تست `security-slice.php` تأیید می‌کند: forwarded scheme not trusted).
- HSTS فقط وقتی `$request->getUri()->getScheme() === 'https'` ارسال می‌شود.
- کوکی نشست Yii3 با `cookie_secure => getenv('STAGE07_SECURE_COOKIES') === '1'` است؛ در production باید `STAGE07_SECURE_COOKIES=1` (یا معادل env production) تنظیم شود.
- `HttpAuth` در `di-web.php` با `secure => getenv('STAGE07_SECURE_COOKIES') === '1'` تنظیم شده است.

### ۱۲.۴. چک‌لیست قبل از release (HTTPS/proxy)

- [ ] `APP_URL` با `https://` و دامنهٔ واقعی تنظیم شده.
- [ ] گواهی TLS معتبر و غیرمنقضی نصب شده.
- [ ] HTTP → HTTPS با ۳۰۱ فعال.
- [ ] `YII_ENV=prod`, `YII_DEBUG=0`.
- [ ] کوکی هویت Yii2 secure (خودکار با `YII_ENV_PROD`).
- [ ] `STAGE07_SECURE_COOKIES=1` (یا معادل env production) برای Yii3 تنظیم شده.
- [ ] HSTS در پاسخ HTTPS ظاهر می‌شود و در HTTP ظاهر نمی‌شود.
- [ ] Yii2: `trustedHosts` یا عدم ارسال `X-Forwarded-*` توسط proxy تصمیم‌گیری و ثبت شده.
- [ ] Yii3: تأیید شده که forwarded scheme به HSTS منجر نمی‌شود (تست security-slice).
- [ ] هدر کشور فقط از proxy مورد اعتماد پذیرفته می‌شود.

### ۱۲.۵. محدودیت‌های بررسی‌نشده

- HTTPS/proxy واقعی production در staging محلی بررسی نشد (محیط محلی HTTP بود).
- تأیید نهایی باید روی محیط production یا staging با TLS واقعی انجام شود.

## ۱۳. بررسی مسیر آپلود مشترک (shared upload path)

### ۱۳.۱. مسیرهای Yii2

- آپلود عمومی تصویر/رسانه: `frontend/web/upload` (مسیر نسبی `upload/...`).
- رزومهٔ خصوصی: `storage/resumes` (خارج از Document Root).
- صف Analytics: `storage/analytics-queue`.
- runtime/cache/assets: `frontend/runtime`, `frontend/web/assets`.

### ۱۳.۲. مسیرهای Yii3

- آپلود عمومی تصویر/رسانه: `apps/yii3/public/upload` (مسیر نسبی `upload/...` و `upload/media/...`).
- avatar: `apps/yii3/public/upload/avatar`.
- رزومهٔ خصوصی: `apps/yii3/storage/resumes` (یا env `STAGE07_RESUME_PATH`).
- صف Analytics: `apps/yii3/storage/analytics-queue` (یا env `APP_ANALYTICS_QUEUE_PATH`).
- runtime: `apps/yii3/runtime`.

### ۱۳.۳. استراتژی مسیر مشترک در production

برای اینکه فایل‌های آپلودشده در Yii3 پس از rollback به Yii2 قابل دسترس باشند (و برعکس)، یکی از این دو گزینه باید انتخاب و ثبت شود:

**گزینه A — مسیر مشترک (shared path) (پیشنهادی):**
- یک دایرکتوری واحد خارج از artifact برای `upload`, `storage/resumes`, `storage/analytics-queue` تعیین شود (مثلاً `/var/www/kamancms-shared/`).
- هر دو artifact (Yii2 و Yii3) باید با env/symlink به همین مسیر اشاره کنند:
  - Yii2: `frontend/web/upload` → symlink به shared `upload`؛ `storage/resumes` → shared `resumes`؛ `storage/analytics-queue` → shared `analytics-queue`.
  - Yii3: `STAGE08_PUBLIC_UPLOAD_PATH` / `STAGE10_WEBROOT` → shared `public` (یا `webroot`); `STAGE07_RESUME_PATH` → shared `resumes`; `APP_ANALYTICS_QUEUE_PATH` → shared `analytics-queue`.
- مزیت: rollback بدون ازدست‌رفتن فایل؛ نوشتن جدید در Yii3 بلافاصله در Yii2 قابل مشاهده است.
- هزینه: نیاز به تنظیم symlink/env در هر دو artifact و تست وجود مسیر در smoke test.

**گزینه B — حفظ مسیر Yii3 پس از rollback (بدون shared path):**
- پس از rollback به Yii2، فایل‌های آپلودشده در Yii3 در جای خود می‌مانند و Yii2 نمی‌تواند به آن‌ها دسترسی داشته باشد (۴۰۴ برای رسانه/رزومه).
- فقط در صورتی قابل قبول است که هیچ آپلود جدیدی در پنجرهٔ تعویض انجام نشده باشد.
- **پیشنهاد نمی‌شود** برای production.

### ۱۳.۴. چک‌لیست shared upload path قبل از release

- [ ] تصمیم گزینه A یا B ثبت و تأیید شده.
- [ ] در صورت گزینه A: دایرکتوری shared و symlink/env در artifact Yii2 و Yii3 تنظیم شده.
- [ ] مجوز نوشتن کاربر وب‌سرور روی `upload`, `storage/resumes`, `storage/analytics-queue` تأیید شده.
- [ ] smoke test: آپلود تصویر در Yii3 → مشاهده در Yii2 پس از rollback (در صورت گزینه A).
- [ ] smoke test: دانلود رزومهٔ خصوصی در هر دو نسخه.
- [ ] smoke test: worker analytics یک بار دستی روی مسیر shared.
- [ ] backup فایل‌ها (upload/resumes/analytics-queue) در backup سازگار گنجانده شده.

### ۱۳.۵. محدودیت‌های بررسی‌نشده

- در rehearsal staging مسیرهای Yii2 و Yii3 جدا بودند (گزینه B شبیه‌سازی شد).
- تأیید نهایی shared path باید روی محیط production/staging با مسیر واقعی انجام شود.

## ۱۴. تصمیم راهبرد restore (حفظ نوشتن‌های پس از تعویض)

### ۱۴.۱. مشکل

- `BackupService::restore()` (Yii2 و Yii3) تمام ردیف‌های جداول را حذف و از backup درج می‌کند.
- بنابراین restore از backup قدیمی (قبل از تعویض) تمام نوشتن‌های پس از تعویض (contact/order/opportunity submissions، media، settings، users، audit و ...) را حذف می‌کند.
- rollback به Yii2 با restore = ازدست‌رفتن دادهٔ جدید.

### ۱۴.۲. تصمیم (decision)

**Rollback پیش‌فرض = فقط تعویض artifact (app-only)، بدون restore.**

1. در پنجرهٔ بازگشت (۲۴ ساعت)، rollback فقط artifact قبلی (Yii2) را فعال می‌کند؛ دیتابیس و فایل‌ها دست‌نخورده می‌مانند.
2. چون schema و کلیدها بین Yii2 و Yii3 سازگارند (مرحلهٔ ۰۶)، Yii2 می‌تواند دادهٔ نوشته‌شده در Yii3 را بخواند و بنویسد.
3. هیچ restore کورکورانهٔ backup ممنوع است.
4. اگر restore اجتناب‌ناپذیر باشد (خرابی داده)، فقط از یکی از این دو روش:
   - **Backup لحظهٔ rollback:** بلافاصله قبل از rollback یک backup تازه از DB و فایل‌ها گرفته شود (شامل تمام نوشتن‌های پس از تعویض)؛ restore فقط از این backup.
   - **PITR (Point-in-Time Recovery):** اگر MySQL binlog فعال باشد، restore به timestamp مشخص پس از آخرین نوشتن سالم.
5. Restore از backup قبل از تعویض = ازدست‌رفتن دادهٔ جدید = ممنوع مگر با تصمیم صریح مالک محصول که ازدست‌رفتن داده را می‌پذیرد.

### ۱۴.۳. شرایط release production

- Release production **مجاز** است اگر:
  - rollback طبق بند ۱۴.۲ (app-only) انجام شود؛
  - چک‌لیست HTTPS/proxy (بخش ۱۲.۴) و shared upload path (بخش ۱۳.۴) تکمیل شود.
- Release production **مسدود** است اگر:
  - عملیات نیازمند restore از backup قبل از تعویض باشد؛
  - PITR یا backup لحظهٔ rollback تست نشده باشد و تیم عملیات نیازمند restore capability باشد.

### ۱۴.۴. اقدامات لازم برای رفع مسدودیت restore (اختیاری)

- فعال‌سازی MySQL binlog در production و تست PITR در staging.
- یا: تمرین backup لحظهٔ rollback (dump + کپی فایل‌ها) در staging و ثبت زمان اجرا (باید در ۱۵ دقیقهٔ قطعی نوشتن جا شود).
- ثبت نتیجه در `docs/yii3-stage-14-acceptance.md`.

### ۱۴.۵. تأثیر روی آستانهٔ قطعی نوشتن

- گرفتن backup لحظهٔ rollback (dump DB + کپی فایل‌ها) باید در ۱۵ دقیقهٔ قطعی نوشتن جا شود.
- اگر زمان backup بیش از ۱۵ دقیقه باشد، یا باید پنجرهٔ قطعی افزایش یابد (با مجوز مالک محصول) یا PITR استفاده شود.
