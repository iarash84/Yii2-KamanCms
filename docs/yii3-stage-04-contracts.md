# مرحلهٔ ۰۴ — قرارداد HTTP مستقل از Yii2

تاریخ بررسی: **۲۰۲۶-۱۲-۱۳**؛ برنچ: **migration/yii3**؛ commit مبنا: **a62a0e54924fc39bdae0528fc2f006df8e559b4c**.

**وضعیت: تکمیل‌شده در دامنهٔ مرحلهٔ ۰۴.** تست قرارداد مستقل از Yii2 روی دو کپی ایزوله از همان مبنای Yii2 اجرا شد: هر مقصد ۶۸ بررسی موفق، ۰ تفاوت در مقایسهٔ پاسخ و اثرها. این نتیجه، مقایسه با Yii3، اثبات parity کامل، ارزیابی production یا پذیرش امنیت همهٔ قابلیت‌ها نیست. هیچ کد اجرایی Yii2/Yii3، schema برنامه، دادهٔ واقعی، وابستگی، commit، push یا انتشار تغییر نکرد.

## ۱. پیش‌نیازها و مرز حفظ وضعیت

- شاخه و HEAD پیش از کار بررسی شد: `migration/yii3` و `a62a0e54924fc39bdae0528fc2f006df8e559b4c`.
- تغییرهای ازقبل‌موجود `composer.lock`، `package-lock.json`، برنامه و گزارش‌های مراحل ۰۱ تا ۰۳ و ابزار مرحلهٔ ۰۲ حفظ شدند؛ به آنها دست زده نشد. `vendor` در ریشهٔ workspace موجود نبود؛ از PHP CLI/ابزار lint وابستگی محلی کپی آزمایشی قبلی استفاده شد. هیچ وابستگی نصب و هیچ درخواست شبکه‌ای لازم نشد.
- دو کپی مستقل از commit مبنا با `YII_ENV=test` روی `127.0.0.1:8137` و `:8138` اجرا شدند. MySQL 8.4.3 محلی روی loopback و پورت `13362` فقط DBهای مصنوعی `stage04_contract` و `stage04_candidate` را میزبانی کرد. DB، runtime/cache، session، mail capture و `storage/resumes` میان دو کپی جدا بود.
- fixtureها چهار کاربر مصنوعی با نقش‌های `editor`، `admin`، `superAdmin` و بدون نقش مؤثر (`member`) بودند. ایمیل‌ها `example.invalid` و درخواست‌ها/فایل PDF ساختگی بودند. ارسال SMTP واقعی و دسترسی به production انجام نشد.
- ابزار [stage04-contract.php](../tests/bin/stage04-contract.php) و چهار کلاس کمکی آن در [tests/bin/stage04/](../tests/bin/stage04/) با cURL و PDO کار می‌کنند؛ bootstrap Yii2 و PHPUnit را بارگذاری نمی‌کنند. اجرای mutation به متغیر صریح `STAGE04_ISOLATED_TARGET=1` نیاز دارد؛ URL، DSN و مقصدهای مقایسه باید جدا و loopback باشند.
- پاسخ‌های خام، tokenها، مقدار cookie، محتوای mail، PDF و بدنهٔ مدیریتی در artifact یا گزارش ذخیره نشدند. ابزار فقط assertion names/statusها را چاپ می‌کند؛ snapshotهای مقایسه در حافظه‌اند و بدنهٔ مدیریتی حذف می‌شود. در پایان، سرورها و محیط موقت اختصاصی این آزمون خاموش و پاک شدند.

## ۲. قراردادها و نتیجهٔ اجرای HTTP

اجرای نهایی:

```powershell
php tests\bin\stage04-contract.php
```

مقصد پایه و مقصد مقایسه، دو اجرای یکسان از مبنای Yii2 بودند تا خود ابزار و oracle تکرارپذیر را بدون معرفی پیاده‌سازی Yii3 بسنجند. نتیجهٔ ثبت‌شده: `status=passed`، `check_count=68` برای مقصد اول و `comparison.status=equal` با `difference_count=0`. مقصد دوم نیز suite را بدون شکست اجرا کرد. خروجی به فایل redirect نشد.

| حوزه | شاهد |
| --- | --- |
| مسیرها و status | `/`, `/fa`, `/en`, alias قدیمی `/blog`, صفحه‌های تماس/ورود هر دو زبان، مسیر ناموجود، `/changepass` و مسیرهای مدیریتی مهمان/نقش‌ها |
| CSRF واقعی | token از GET همان session استخراج شد؛ POST بدون token و با token نامعتبر رد شد. نبود write در DB و نبود اثر mail/file در رد CSRF بررسی شد؛ token معتبر نیز برای تماس، ورود، خروج و upload استفاده شد. |
| نقش و audit | ورود واقعی با CSRF برای editor/admin/superAdmin/member؛ dashboard و user management با status مجاز/ردشدهٔ مورد انتظار، اثر audit و عدم تغییر دادهٔ دامنه برای درخواست‌های مدیریتی بررسی شد. |
| cookie، session و redirect | flags کوکی session و identity، HTTP-only و SameSite=Lax؛ ورود remember-me، بازگشت به مقصد admin، GET خروج با 405 و POST خروج با redirect |
| اثرهای جانبی | ثبت یکتای فرم تماس و همکاری در DB؛ ایمیل file-capture؛ PDF مصنوعی در `storage/resumes`. شمارنده‌ها قبل/بعد سنجیده شدند و محتوای داده خوانده یا چاپ نشد. |
| مقایسه | status، Location، هدرهای منتخب، flags کوکی، بدنهٔ صفحات عمومی و اختلاف اثرهای DB/mail/file میان دو DB و دو storage مستقل برابر بود. نرمال‌سازی محدود بود: CSRF، challenge، شناسهٔ bundle asset، timestamp ده‌رقمی asset و line ending. |

در طول بازتولید، سه نقص harness/fixture روشن و در محدوده اصلاح شد: نقش واقعی مدیر ارشد `superAdmin` است؛ مقصد PDF در `storage/resumes` است؛ و کلیدهای config مقصد مقایسه باید جداکنندهٔ `compare-` را حفظ کنند. پس از اصلاح، اجرای نهایی بالا از ابتدا روی دو مقصد انجام شد و موفق بود. بارگذاری مجدد از cache/rate limiter فقط در runtimeهای موقت خود آزمون پاک شد؛ تنظیم برنامه یا محدودکننده تغییر نکرد.

### مرورگر و دسترس‌پذیری پایه

- صفحهٔ ورود فارسی با accessible name «نام کاربری» و «کلمه عبور» و انگلیسی با «User Name» و «Password» هرکدام یک textbox قابل‌یافتن داشتند.
- فارسی `dir=rtl` و انگلیسی `dir=ltr` بود. صفحهٔ تماس فارسی در viewport موبایل `390×844` overflow افقی نداشت؛ بررسی responsive دسکتاپ `1440×900` نیز overflow گزارش نکرد.
- دکمهٔ منوی موبایل با Enter باز شد (`aria-expanded=true`)، Tab به لینک بعدی رفت، و ورودی نام در فرم تماس accessible name داشت.
- دو لینک هم‌نام «درخواست خدمات» در ناوبری فارسی مشاهده شد؛ رفتار موجود ثبت شد و در این مرحله تغییری نکرد.

## ۳. بررسی‌های اجراشده و موارد خارج از دامنه

| فرمان/بررسی | نتیجه |
| --- | --- |
| `php -l` روی harness و چهار فایل helper | هر پنج فایل بدون خطای syntax |
| PHP_CodeSniffer با ruleset پروژه روی `tests/bin/stage04-contract.php` و `tests/bin/stage04` | موفق؛ شش مورد formatting خودکار اصلاح و کلاس‌های کمکی جدا شدند تا قاعدهٔ یک کلاس در هر فایل رعایت شود. |
| `git diff --check` | موفق؛ فقط هشدار عادی تبدیل LF/CRLF برای `composer.lock` از قبل‌تغییریافته دیده شد. |
| اجرای نهایی harness | ۶۸/۶۸ بررسی برای هر مقصد و مقایسهٔ برابر با صفر تفاوت |
| مرورگر loopback | موارد فارسی/انگلیسی، viewport، keyboard و accessible nameهای بالا تأیید شدند. |

این موارد اجرا یا تأیید نشدند و نباید از نتیجهٔ مرحله تعمیم داده شوند: PHPUnit/`composer test`/CI کامل، PHPStan کامل، همهٔ route/actionها و تمام methodها، screen reader واقعی، رفتار production، ارسال SMTP، محتوای mail/PDF، session fixation یا سازگاری cookie قدیمی، فشار چندپردازه، همهٔ داده‌های DB، و هر مقایسه با Yii3. ابزار logout GET را بررسی می‌کند؛ این به معنی آزمون همهٔ methodها روی همهٔ endpointها نیست. کلیدهای CSRF یا cookie values به‌صورت خام ذخیره نشدند.

## ۴. معیارهای پذیرش مرحله

| معیار | وضعیت | شاهد/حد |
| --- | --- | --- |
| ابزار مستقل از Yii2، بدون وابستگی تازه و با انتخاب مقصد امن | **تأیید** | cURL/PDO؛ loopback، DSN محدود به DB آزمایشی، guard صریح، مقصدهای DB/mail/file مجزا |
| اجرای ابتدا روی مبنای Yii2 با fixture مصنوعی و ثبت نتیجه | **تأیید** | دو کپی از commit مبنا؛ چهار نقش مصنوعی؛ ۶۸ بررسی هر مقصد |
| CSRF واقعی، نقش‌ها، cookie، redirect و اثر DB/mail/file | **تأیید** | جدول حوزه‌ها و assertionهای نهایی بالا؛ اثرها با شمارنده و بدون چاپ محتوا |
| امکان مقایسهٔ پاسخ و اثرها با نرمال‌سازی محدود | **تأیید** | خروجی `equal`, صفر تفاوت؛ فهرست دقیق normalization در بخش۲ |
| مرورگر فارسی/انگلیسی، RTL/LTR، موبایل/دسکتاپ و تعامل دسترس‌پذیر | **تأیید در smoke محدود** | viewport و تعامل‌های پایهٔ بخش۲؛ نه پذیرش کامل UI یا screen reader |
| عدم شروع پیاده‌سازی Yii3 و حفظ برنامه/دادهٔ واقعی | **تأیید** | فقط harness و مستندات افزوده/به‌روز شدند؛ runtime و دادهٔ واقعی دست‌نخورده |

## ۵. فایل‌ها و بازگشت

فایل‌های این مرحله:

- [tests/bin/stage04-contract.php](../tests/bin/stage04-contract.php) — ابزار HTTP، fixture و مقایسه.
- [ContractFailure.php](../tests/bin/stage04/ContractFailure.php)، [ContractHttpClient.php](../tests/bin/stage04/ContractHttpClient.php)، [ContractTarget.php](../tests/bin/stage04/ContractTarget.php)، [HttpResponse.php](../tests/bin/stage04/HttpResponse.php) — کلاس‌های کمکی مستقل از Yii2.
- [راهنمای تست](testing.md) — روش اجرای امن و متغیرهای لازم.
- [برنامهٔ مهاجرت](yii3-migration-plan.md) — ثبت وضعیت و شواهد مرحلهٔ ۰۴.

برای بازگشت همین مرحله، فقط harness و چهار helper، این گزارش، بخش جدید در راهنمای تست و ویرایش‌های Stage 04 در برنامهٔ مهاجرت را حذف/برگردانید. تغییرهای ازقبل‌موجود lockfile، اسناد مراحل ۰۱ تا ۰۳، ابزار مرحلهٔ ۰۲ و هر فایل دیگر را دست نزنید. DB و فایل‌های آزمایشی در محیط موقت پاک شدند؛ rollback دیتابیس برنامه یا تغییر runtime لازم نیست.

**گام بعد:** مرحلهٔ ۰۵ شروع نشده و این گزارش مجوز آن، نصب وابستگی در برنامهٔ موجود، commit، push یا انتشار نیست.
