# مرحلهٔ ۰۲ — قرارداد رفتار و شکاف پوشش KamanCMS

تاریخ بررسی: ۲۰۲۶-۱۲-۱۴؛ برنچ: **migration/yii3**؛ HEAD مبنا: **a62a0e54924fc39bdae0528fc2f006df8e559b4c**.

**وضعیت پذیرش مرحلهٔ ۰۲: تکمیل‌شده در دامنهٔ استخراج قرارداد و شکاف پوشش.** همهٔ حوزه‌ها سناریو و وضعیت پوشش دارند؛ تعیین تکلیف D01–D07 در بخش۱۳، رفتار اثبات‌شده را از تصمیم محصول/امنیت و اطلاعات استقرارِ هنوز تأییدنشده جدا می‌کند. ۳۷ بررسی characterization بدون DB تازه اجرا شد. این پذیرش نه تأیید parity، نه رفع ریسک‌های امنیتی و نه مجوز اجرای مرحلهٔ ۰۳ است. رفتار اجرایی، تست‌های قبلی، دادهٔ برنامه و وابستگی‌ها تغییر نکردند؛ یک ابزار بررسی مستقل افزوده شد.

## ۱. روش، شواهد و حدود اعتبار

- منابع: تنظیمات مسیر، چهار کنترلر عمومی، بیست کنترلر مدیریت، سه کنترلر کنسول، مدل‌ها/فرم‌ها/سرویس‌ها، ۲۲ migration، نماها، درخواست‌های مرورگر، نصب‌کننده و تست‌های موجود. توضیح یا نام قدیمی مدل، جای نام واقعی جدول یا action پیاده‌شده را نگرفته است.
- قراردادهای زیر **استخراج از منبع** هستند، نه نتیجهٔ اجرای HTTP. «تست موجود» به معنی بررسی assertion مرتبط است، نه اجرای تازه یا پوشش کامل. پوشش مدل، فراخوانی مستقیم action، بررسی متن منبع و آزمون HTTP واقعی از هم جدا هستند.
- شمارش ایستای تازه: ۳۶ فایل تست واحد/یکپارچه و ۱۷۱ متد تست. نتیجهٔ ۱۷۱ تست/۹۲۳ assertion فقط شاهد تاریخی [مرحلهٔ ۰۱](yii3-stage-01-baseline.md) است؛ suite در این مرحله بازاجرا نشد. ابزار تازهٔ بخش۱۴، ۳۷ بررسی جداگانه دارد و به شمارش PHPUnit اضافه نمی‌شود.
- **اصلاح گزارش اولیه:** workspace فاقد vendor است ولی autoload محیط قبلی در زیرپوشهٔ app موجود است؛ بررسی اولیه به‌اشتباه ریشهٔ محیط موقت را سنجیده بود. lock و سه فایل config/params استفاده‌شده با workspace به‌صورت SHA-256 تطبیق داده شدند و local params خالی بودنشان کنترل شد. هیچ نصب بسته، شبکه، اتصال DB، ایمیل، نصب/seed/migration/worker CLI یا مرورگر انجام نشد. bootstrap تست می‌تواند به DB پیش‌فرض محلی با کاربر root وصل شود؛ ابزار تازه عمداً آن را بارگذاری نمی‌کند: [bootstrap](../tests/bootstrap.php:21).
- وضعیت اولیهٔ درخت: دو lockfile تغییریافته و دو سند مرحلهٔ ۰۱/برنامهٔ مهاجرت ثبت‌نشده از قبل موجود بودند. آنها کار این مرحله محسوب نمی‌شوند؛ فقط وضعیت برنامه به‌صورت هدفمند به‌روز می‌شود. هیچ commit، push یا انتشار انجام نمی‌شود.
- شواهد مرجع: [تنظیمات وب](../frontend/config/main.php)، [ماژول مدیریت](../frontend/modules/admin/Module.php)، [migrationها](../console/migrations/)، [کنترلرهای عمومی](../frontend/controllers/)، [کنترلرهای مدیریت](../frontend/modules/admin/controllers/)، [کنترلرهای کنسول](../console/controllers/).

### قرارداد مشترک ماتریس‌ها

«خواندن/فرم» یعنی محدودیت GET-only از روی نام action فرض نشده است؛ بسیاری از actionها فقط POST را شاخه‌بندی می‌کنند. POST-only فقط جایی نوشته شده که فیلتر فعل وجود دارد. کد وضعیت موفق صفحه معمولاً ۲۰۰ و redirect معمولاً ۳۰۲ وابسته به Yii2 است؛ وضعیت و Location دقیق بدون اجرای HTTP تثبیت نشده‌اند. مدل پیدا‌نشده معمولاً ۴۰۴ است، اما وجود نما به معنی وجود action نیست.

در تمام مسیرهای مدیریت ابتدا ورود لازم است؛ مهمان با ذخیرهٔ return URL به ورود هدایت می‌شود. سپس accessAdmin و مجوز ستون نقش بررسی می‌شود؛ نداشتن مجوز ۴۰۳ و action نگاشت‌نشده deny است. بعد از action مدیریتی موفق، حتی خواندن، audit ممکن است نوشته شود. بنابراین «فقط نمایش» الزاماً بدون نوشتن نیست.

## ۲. مسیرها، آدرس‌های قدیمی و خطاها

منبع ترتیب قواعد: [مدیر URL](../frontend/config/main.php:90)، [URL محلی](../frontend/components/LocalizedUrlManager.php)، [راه‌اندازی زبان](../frontend/components/LanguageBootstrap.php).

| سطح | الگوی پذیرفته‌شده در منبع و مقصد | قرارداد/ابهام |
| --- | --- | --- |
| مدیریت | /admin → dashboard/index؛ /admin/blog؛ /admin/users → user/index؛ /admin/settings → setting/index | جمع users/settings alias است؛ مسیر مدیریت پیشوند زبان نمی‌گیرد |
| مدیریت عمومی | /admin/{controller}/{action} و /admin/{controller} → index | نام مجاز حروف/عدد/underscore/hyphen؛ قاعده action جدید ایجاد نمی‌کند |
| پوشهٔ رسانه | /admin/media/folder/{folder} → media/index | folder محدود به حروف لاتین/عدد/underscore/hyphen؛ __root__ معنای ریشه دارد |
| محلی | /{language}؛ /{language}/blog؛ /{language}/blog/category/{id}؛ /{language}/blog/{id}/{subject}؛ /{language}/blog/{id} | زبان‌های پیکربندی‌شده؛ subject در بازیابی پست نقشی ندارد؛ id عددی |
| alias عمومی محلی | /{language}/{index,contact,about,login,logout,faqs,order,sample,opportunity} → site/action | بدون پیشوند زبان هم همین aliasها وجود دارند |
| جست‌وجو/صفحه | /{language}/search؛ /{language}/{slug} → page/view | slug لاتین کوچک/عدد/hyphen؛ aliasها و blog/search قبل از slug هستند |
| قدیمی | /blog؛ /changepass → admin/user/change؛ /{controller}s → controller/index | قاعدهٔ جمع عمومی ممکن است به کنترلر ناموجود برسد؛ نه redirect دائمی و نه پشتیبانی همگانی فرض شود |
| قدیمی شناسه‌دار | /{controller}/{id}/{update,delete}؛ /{controller}/{id}/{subject}/؛ /{controller}/{id} | مقصد action همان کنترلر عمومی است، نه خودکار admin؛ اجرای parse نشان داد /blog/12/example به blog/view ولی /blog/12/example/ به fallback با همان route خام می‌رود؛ slash انتهایی در قاعده تضمین پذیرش نیست؛ encoding/HTTP در G01 باقی است |
| fallback | routeهای site/request-password-reset، site/reset-password، site/error، page/view، search/index و شکل query مربوط به route | strict parsing در config فعال نشده؛ رفتار fallback، r query و URL تولیدی همهٔ actionها به اجرای واقعی نیاز دارد |
| خطا/ناشناخته | error handler مقصد site/error؛ کنترلر/action/slug/id ناموجود | صفحهٔ خطا، MIME، layout، زبان و ۴۰۰/۴۰۳/۴۰۴/۴۰۵/۴۲۹/۵۰۳ نیازمند capture واقعی است |
| فایل/ورودی وب | ورودی اصلی، install.php، فایل‌های upload/assets، robots.txt | [قالب ورودی production](../environments/prod/frontend/web/index.php)، [router توسعه](../frontend/web/router.php)، [rewrite آپاچی](../frontend/web/.htaccess)، [قواعد upload](../frontend/web/upload/.htaccess)؛ entrypoint تولیدشده در workspace حاضر نیست؛ router توسعه PDF را مانند تصویر static مجاز نمی‌کند؛ یکسانی تحویل PDF در استقرار تأیید نشده |

**مسیرهای ظاهراً موجود ولی پیاده‌نشده:** SampleController عمومی وجود ندارد؛ وجود نمای sample/view قرارداد route زنده نیست. Category مدیریتی create ندارد (ساخت در index است)، User مدیریتی signup/create ندارد (ساخت در index است)، Contact/Order/Opportunity مدیریتی update ندارند؛ Media فیلتر update-alt دارد ولی action ندارد؛ analytics در نگاشت مجوز هست ولی کنترلر مدیریت ندارد. اینها برای تعیین تکلیف باقی می‌مانند، نه اینکه در مهاجرت خودسرانه ساخته یا حذف شوند.

پوشش: [ContentPlatformTest](../tests/integration/ContentPlatformTest.php) فقط parse دو مسیر fa/contact و fa/custom-page را بررسی می‌کند؛ [LocalizationTest](../tests/integration/LocalizationTest.php) تولید چند URL را بررسی می‌کند؛ [SmokeTest](../tests/integration/SmokeTest.php) render مستقیم هشت مسیر عمومی و ۲۲ مسیر مدیریتی با superAdmin را می‌سنجد، نه کل routing/HTTP. شکاف **G01** شامل routeهای قدیمی، بدون زبان، نامعتبر، fallback، فایل و redirect است.

## ۳. نقش‌ها و مرزهای امنیت

منابع: [RBAC اولیه](../console/migrations/m260823_000001_create_security_rbac.php)، [عملیات](../console/migrations/m260824_000005_create_operations_and_notifications.php)، [رزومه](../console/migrations/m260920_000001_add_resume_download_permission.php)، [ماژول](../frontend/modules/admin/Module.php).

| نقش | مجوز مؤثر تعریف‌شده در migration | قرارداد |
| --- | --- | --- |
| guest | نقش پیش‌فرض authManager؛ مجوز مدیریت ندارد | صفحات عمومی و فرم‌ها؛ logout نیازمند ورود است |
| editor | accessAdmin، manageContent، manageMenus، managePages، manageMedia | dashboard/about و profile/change خود؛ محتوا/صفحه/منو/رسانه |
| admin | ارث‌بری editor؛ manageSettings، viewSubmissions، viewAudit، exportData، manageSystem، viewAnalytics، downloadResumes | کاربران و backup مجاز نیست |
| superAdmin | ارث‌بری admin؛ manageUsers، manageBackup | مدیریت کاربران/نقش‌ها و backup/restore |

نگاشت actionهای Setting با یک مجوز کلی خلاصه نمی‌شود: index/about/home/social با manageSettings؛ system/flush/clear/maintenance/email/date-format با manageSystem. User profile/change با accessAdmin؛ بقیه با manageUsers. Opportunity download با downloadResumes و سایر actionها با viewSubmissions. نقش‌ها نتیجهٔ migration هستند؛ assignment واقعی یک نصب بدون خواندن DB نامعلوم است.

[AdminAccessTest](../tests/integration/AdminAccessTest.php) beforeAction را برای نه شناسهٔ کنترلر ساختگی و مهمان بررسی می‌کند؛ [RbacTest](../tests/integration/RbacTest.php) و [OperationsManagementTest](../tests/integration/OperationsManagementTest.php) چند checkAccess را می‌سنجند. هیچ‌یک کل ضرب‌دکارتی route × نقش × فعل × مالکیت را ثابت نمی‌کنند: **G02**.

قراردادهای سراسری:
- CSRF در production روشن، در [bootstrap تست](../tests/bootstrap.php) خاموش است. کوکی هویت/نشست HTTP-only، SameSite=Lax و secure در prod؛ remember مدت ۳۰ روز، regenerate نشست هنگام ورود. اثبات browser/session fixation/logout واقعی موجود نیست.
- [هدرهای امنیت](../frontend/components/SecurityHeaders.php): nosniff، SAMEORIGIN، referrer/permissions policy، CSP اجرایی و report-only با مجوزهای inline/https موجود؛ HSTS فقط HTTPS. snapshot HTTP پوشش ندارد.
- [حالت تعمیر](../frontend/components/MaintenanceMode.php): مهمان عمومی ۵۰۳ و Retry-After=3600؛ admin prefix و login/error suffix معاف، همهٔ کاربران واردشده معاف؛ خطای خواندن تنظیمات bypass می‌کند. [MaintenanceModeTest](../tests/integration/MaintenanceModeTest.php) مؤلفه را مستقیم صدا می‌زند، نه proxy/web server.
- [محدودسازی عمومی](../frontend/components/PublicRateLimiter.php): POST پیش از validate، scope+IP، پیش‌فرض ۵ در ۶۰۰ ثانیه؛ reset برابر ۳ در ۹۰۰؛ FileMutex با انتظار ۳ ثانیه؛ lock failure/حد پر → ۴۲۹. تست مؤلفه و شاخهٔ action وجود دارد، نه فشار چندپردازه.
- [ورود](../common/models/LoginForm.php): پنج شکست طی ۹۰۰ ثانیه برای نام کاربری normalize‌شده+IP؛ موفقیت پاک‌کردن محدودیت؛ ثبت login_attempt بدون رمز. [LoginRateLimitTest](../tests/integration/LoginRateLimitTest.php) پوشش مستقیم دارد.

## ۴. ماتریس سایت عمومی

نقش «عمومی» شامل مهمان و واردشده است مگر استثنای صریح. موفقیت فرم عمومی معمولاً ذخیره، اعلان، flash و refresh است؛ برگشت با invalid فرم render می‌شود و عملیات ایمیل بخشی از تراکنش DB نیست.

| ID / قابلیت و منبع | مسیر / نقش / ورودی | خروجی و تغییر داده/اثر جانبی | تست موجود و شکاف |
| --- | --- | --- | --- |
| P01 خانه — [Site](../frontend/controllers/SiteController.php:77) | site/index؛ /، /index، /fa یا /en؛ عمومی | تنظیمات محلی، carousel و home_section فعال به ترتیب order/id، سه نمونه و پست تازه، چهار FAQ، شمارنده‌ها؛ GET واجدشرایط analytics enqueue | Smoke و UI؛ تنظیمات مفقود، ordering کامل و مقایسهٔ DOM واقعی G03 |
| P02 وبلاگ — [Blog](../frontend/controllers/BlogController.php) | blog/index، view(id)، category(id)؛ عمومی؛ BlogSearch و tag | فهرست provider، ترجمه/دسته/تگ؛ view بدون پست ۴۰۴؛ category فقط filter و newest، نبود دسته الزاماً ۴۰۴ نیست؛ Blog وضعیت انتشار ندارد | [BlogAndPresentationTest](../tests/integration/BlogAndPresentationTest.php)، Smoke، ContentManagement؛ route/فیلتر نامعتبر/صفحه‌بندی G01/G03 |
| P03 صفحه — [Page](../frontend/controllers/PageController.php) | page/view(slug)؛ عمومی | فقط published scope در بازهٔ زمانی؛ زبان پایه base slug، زبان دیگر ترجمهٔ slug یا base؛ SEO/canonical/robots؛ ناموجود/غیرمنتشر ۴۰۴ | ContentPlatform: مدل انتشار و render صفحهٔ ترجمه‌شده؛ مرز زمان/تداخل slug/HTTP G03/G07 |
| P04 جست‌وجو — [Search](../frontend/controllers/SearchController.php) | search/index؛ q trim طول ۲–۱۰۰ | صفحات منتشر+همهٔ پست‌ها و ترجمه‌ها؛ حداکثر ۵۰ از هر نوع، صفحات پیش از پست‌ها؛ provider بیست‌تایی | ContentPlatform حذف draft را می‌سنجد؛ سقف/ترتیب/Unicode/sort G03 |
| P05 ورود/خروج — [Site](../frontend/controllers/SiteController.php:112) | login GET/POST با LoginForm؛ logout فقط POST و واردشده | ورود goBack، واردشده goHome؛ خروج logout/goHome؛ log/cache/session/cookie | [AuthenticationTest](../tests/integration/AuthenticationTest.php) مدل/مؤلفه و آرایهٔ behaviors؛ ۴۰۵ logout فقط از آرایه استنتاج می‌شود، نه HTTP؛ G02/G04 |
| P06 تماس — [Site](../frontend/controllers/SiteController.php:252) | contact؛ ContactForm | contact_submission؛ notify؛ success/error flash؛ refresh حتی شاخهٔ save شکست‌خورده؛ invalid render | [PublicFormsTest](../tests/integration/PublicFormsTest.php)، [SiteControllerFormsTest](../tests/integration/SiteControllerFormsTest.php): persistence، invalid CAPTCHA، limit؛ save-failure/SMTP واقعی G04/G06 |
| P07 سفارش — [Site](../frontend/controllers/SiteController.php:144) | order؛ OrderForm | order_submission؛ notify؛ flash/refresh، invalid render | همان تست‌ها؛ side effect دقیق شکست‌ها و double submit G04/G06 |
| P08 همکاری — [Site](../frontend/controllers/SiteController.php:186) | opportunity؛ OpportunityForm و فایل اختیاری resume | PDF خصوصی؛ opportunity_submission؛ save failure پاک‌کردن فایل جدید/log/render؛ موفق notify/flash/refresh؛ invalid مهمان render ولی کاربر واردشده به admin/opportunity هدایت می‌شود | persistence فرم بدون multipart؛ [UploadSecurityTest](../tests/integration/UploadSecurityTest.php) helper PDF؛ cleanup واقعی و redirect/editor denial G04/G05 |
| P09 درباره — [Site](../frontend/controllers/SiteController.php:279) | about؛ عمومی | مهمان About محلی؛ واردشده redirect به admin/setting/about، حتی اگر مقصد ۴۰۳ بدهد | Smoke؛ تفاوت نقش/redirect G02/G03 |
| P10 نمونه/FAQ — [Site](../frontend/controllers/SiteController.php:169) | sample، faqs؛ عمومی | نمونه‌ها newest با صفحه‌بندی ۲۰؛ FAQ فعال با order؛ ترجمه | Smoke، Operations FAQ؛ هیچ SampleController عمومی از این نتیجه ساخته نشود؛ G01/G03 |
| P11 درخواست رمز — [Site](../frontend/controllers/SiteController.php:295) | site/request-password-reset؛ PasswordResetRequestForm | ایمیل ناشناخته true بدون ارسال؛ فعال token ذخیره و mail؛ rate۳/۹۰۰؛ success goHome، خطا flash | [ResetPasswordFlowTest](../tests/integration/ResetPasswordFlowTest.php)، SiteControllerForms؛ همسانی observable پاسخ شناخته/ناشناخته و failure ایمیل G04/G06 |
| P12 تغییر رمز با token — [Site](../frontend/controllers/SiteController.php:323) | site/reset-password؛ query token، ResetPasswordForm | invalid/expired → ۴۰۰؛ موفق hash و auth_key جدید، token حذف، flash/goHome | ResetPasswordFlow و [UserPasswordResetAndGuardTest](../tests/integration/UserPasswordResetAndGuardTest.php)؛ ابطال نشست/کوکی قدیمی HTTP و رقابت مصرف token G04 |
| P13 خطا — [actions](../frontend/controllers/SiteController.php:63) | site/error؛ handler exception | خطای چارچوب با نمای سایت؛ status تابع exception | تست route واقعی/محتوای خطا/نبود افشای جزئیات ثبت نشده؛ G01/G04 |

## ۵. ماتریس مدیریت: همهٔ بیست کنترلر

تمام routeها در این جدول با admin/ شروع می‌شوند. «CRUD» در این سند فقط actionهای صریح همان ردیف است، نه فرض resource API. audit مشترک و کنترل دسترسی بخش ۳ بر همه اعمال می‌شود.

| ID / کنترلر و actionها | مجوز / ورودی | قرارداد داده، نتیجه و شکست مهم | پوشش و شکاف |
| --- | --- | --- | --- |
| A01 [About](../frontend/modules/admin/controllers/AboutController.php): index | accessAdmin؛ خواندن | اطلاعات فنی/نسخه‌ها؛ رندر + audit | Smoke/UI؛ افشای مجاز اطلاعات و HTTP G02 |
| A02 [Audit](../frontend/modules/admin/controllers/AuditController.php): index | viewAudit؛ provider | eager user، created_at نزولی؛ بازدید audit نیز audit می‌نویسد | Operations یک رکورد بعد runAction را می‌سنجد؛ failure logging، pagination و redaction G06/G08 |
| A03 [Backup](../frontend/modules/admin/controllers/BackupController.php): index، create، restore | manageBackup؛ دو عملیات فقط POST؛ backupFile | create attachment JSON با نام database-backup-تاریخ.json؛ restore json حداکثر۵۰MiB، upload error/خالی رد؛ JsonException/RuntimeException → warning و ۴۰۰ عمومی؛ موفق flash/index | [BackupServiceTest](../tests/integration/BackupServiceTest.php) سرویس؛ نه upload/RBAC/هدر واقعی؛ G05/G09 |
| A04 [Blog](../frontend/modules/admin/controllers/BlogController.php): index، view، category، create، update، delete | manageContent؛ Blog/BlogSearch، translations، hashtags، id؛ delete POST | post+ترجمه+تگ در یک تراکنش جامع نیستند؛ مالک جاری؛ ۴۰۴ id؛ create invalid ممکن است null برگرداند؛ hard delete | ContentManagement مدل، BlogAndPresentation/Smoke؛ کنترلر save-failure/حذف/تراکنش G03/G08 |
| A05 [Carousel](../frontend/modules/admin/controllers/CarouselController.php): index، create، update، reorder، delete | manageContent؛ Carousel، تصویر، translations؛ reorder و delete POST؛ ids JSON | تصویر create لازم؛ order=max+10؛ row+ترجمه تراکنشی؛ image قدیمی بعد save موفق update حذف؛ reorder فهرست کامل بدون duplicate؛ delete ابتدا فایل سپس row؛ show_content=1 بقیه را صفر می‌کند | Smoke DOM sorter و مدل انحصار محتوا/ترجمه؛ file/DB failure و reorder boundary G05/G08 |
| A06 [Category](../frontend/modules/admin/controllers/CategoryController.php): index، update، delete | manageContent؛ Category/CategorySearch، translations؛ delete POST | create داخل index؛ بعضی save/ترجمه unchecked قبل redirect؛ hard delete دسته با CASCADE پست‌ها | ContentManagement مدل/Smoke؛ cascade و invalid POST G08 |
| A07 [Contact](../frontend/modules/admin/controllers/ContactController.php): index، view، detail، create، delete | viewSubmissions؛ Contact/ContactSearch، id؛ delete POST | view/detail GET مقدار read_at خالی را پر می‌کنند؛ detail partial؛ create مستقیم AR بدون CAPTCHA/rate/اعلان عمومی؛ hard delete | Notification و PublicForms جای request این مسیرها نیستند؛ read-on-GET و تفاوت create G02/G08 |
| A08 [Dashboard](../frontend/modules/admin/controllers/DashboardController.php): index، layout | accessAdmin؛ layout فقط POST، رشتهٔ JSON | شمارش/لینک‌های وابسته به مجوز و analytics؛ layout normalize widgets و upsert برای خود user؛ JSON success/layout، invalid۴۰۰ | [DashboardLayoutTest](../tests/integration/DashboardLayoutTest.php) action، persistence، invalid JSON و رد GET؛ [DashboardPreferenceTest](../tests/integration/DashboardPreferenceTest.php) normalization؛ CSRF/مرورگر G04/G10 |
| A09 [Export](../frontend/modules/admin/controllers/ExportController.php): index، download(type) | exportData؛ download POST؛ contacts/orders/opportunities/pages | SELECT همهٔ ستون‌ها؛ CSV UTF8+BOM، header فقط نتیجهٔ غیرخالی؛ formula prefix apostrophe؛ unknown۴۰۰؛ نام تاریخ‌دار | [ExportControllerTest](../tests/integration/ExportControllerTest.php) reflection escaping و unknowntype مستقیم؛ دانلود/empty/header/RBAC G05/G09 |
| A10 [Faqs](../frontend/modules/admin/controllers/FaqsController.php): index، create، update، delete، reorder | manageContent؛ Faqs، translations؛ delete/reorder POST؛ ids JSON | status۱، order۰؛ reorder برخلاف carousel subset را می‌پذیرد و id ناموجود را skip می‌کند، تراکنش جامع ندارد | AdminFormSubmission/Operations مدل و ترجمه/order؛ subset/duplicate/شکست نیمه G08 |
| A11 [HomeSection](../frontend/modules/admin/controllers/HomeSectionController.php): index، create، update، delete، organize | manageContent؛ HomeSection، translations؛ delete/organize POST؛ items JSON | order/enabled همهٔ idها دقیق/بدون تکرار؛ organize transaction، updater/time؛ typeهای content/features/stats/portfolio/posts/faqs/cta | UI/Smoke شاهد نمایش؛ endpoint failure و ordering واقعی G08/G10 |
| A12 [Media](../frontend/modules/admin/controllers/MediaController.php): index، delete-selected، delete | manageMedia؛ mediaFile، folder، altText؛ saveAlt+alt_text[id]؛ mediaIds[]؛ حذف‌ها POST | GET بدون folder همه، __root__ ریشه، سایر normalize؛ upload metadata و فایل؛ شکست save حذف فایل تازه؛ alt bulk؛ حذف ابتدا row سپس فایل؛ update-alt پیاده نشده | UploadSecurity helper، [MediaUrlTest](../tests/unit/MediaUrlTest.php) URL؛ multipart/bulk/FK/file failure G05/G08 |
| A13 [Menu](../frontend/modules/admin/controllers/MenuController.php): index، create، update، delete | manageMenus؛ MenuItem/ترجمه؛ delete POST | پیش‌فرض main/_self/status۱؛ parent از rootها، self-parent رد؛ row/ترجمه؛ parent cascade حذف فرزند؛ localized URL | [MenuManagementTest](../tests/integration/MenuManagementTest.php) مدل/ترجمه/unsafe URL؛ چرخه/cascade/ترجمه orphan و HTTP G07/G08 |
| A14 [Notification](../frontend/modules/admin/controllers/NotificationController.php): index، mark-all-read | viewSubmissions؛ filter=all/unread؛ mark POST | merge سه نوع submission؛ حداکثر۵۰ از هر منبع سپس۵۰ کل؛ مرتب زمان؛ mark همهٔ read_atهای null را timestamp می‌کند | [NotificationServiceTest](../tests/integration/NotificationServiceTest.php) aggregate/filter/mark سرویس؛ method/RBAC/حد۵۰ G02/G08 |
| A15 [Opportunity](../frontend/modules/admin/controllers/OpportunityController.php): index، view، detail، download، create، delete | viewSubmissions؛ download با downloadResumes؛ delete POST؛ OpportunitySearch، Setting، id | index همچنین متن تنظیم Opportunity را ذخیره می‌کند؛ view/detail markread؛ create AR و resume text بدون public pipeline؛ download basename داخل storage/resumes، application/pdf attachment resume-id.pdf، فایل/id ناموجود۴۰۴؛ delete row hard | تست helper فایل/permission check موجود، دانلود action/مسیر خصوصی واقعی و پاکسازی فایل هنگام حذف تأیید نشده؛ G05/G08 |
| A16 [Order](../frontend/modules/admin/controllers/OrderController.php): index، view، detail، create، delete | viewSubmissions؛ Order/OrderSearch؛ delete POST | read_at هنگام view/detail؛ partial detail؛ create AR بدون pipeline عمومی؛ delete hard | مدل عمومی/اعلان جای این actionها نیست؛ G02/G08 |
| A17 [Page](../frontend/modules/admin/controllers/PageController.php): index، create، update، delete | managePages؛ Page، translations؛ delete POST | updated_at نزولی؛ draft/index,follow defaults؛ creator/updater؛ validate سپس transaction row(false)+ترجمه؛ rollback/render خطا؛ featured chooser فقط image MIME؛ idناموجود۴۰۴ | ContentPlatform مدل/public render؛ action زمان/rollback و media SETNULL G03/G08 |
| A18 [Sample](../frontend/modules/admin/controllers/SampleController.php): index، create، update، delete | manageContent؛ Sample، image، translations؛ delete POST | newest id؛ create فایل پیش از load/save، success redirect حتی save ناموفق؛ update تصویر قدیمی را پیش از ذخیره/validate جدید حذف می‌کند و POST همیشه redirect؛ delete فایل basename در upload/image پیش از row | Smoke/UI، Upload helper؛ عدم اتمیک و orphan/lostfile تصمیم لازم G05/G08 |
| A19 [Setting](../frontend/modules/admin/controllers/SettingController.php): index، about، social، home، system، email، maintenance، date-format، flush، clear | مجوز تفکیکی بخش۳؛ چهار action آخر POST؛ Footer/HtmlForm/SocialForm/EmailSettingsForm و ورودی‌های ابزار | site/system settings، ترجمه، cache؛ test-email فقط اتصال SMTP start/stop با timeout۱۰ نه پیام آزمایشی؛ blank password حفظ؛ maintenance/date/calendar؛ flush cache؛ clear assets بازگشتی نه uploads؛ چند save unchecked | AdminFormSubmission، EmailSettings، SystemSettingSecurity، Formatter/Maintenance؛ عملیات destructive/partial-save/SMTP واقعی G06/G08 |
| A20 [User](../frontend/modules/admin/controllers/UserController.php): index، update، profile، change، log، delete | manageUsers جز profile/change با accessAdmin؛ SignupForm/User/ChangePasswordForm؛ delete POST | signup داخل index؛ update profile/password/rotation و revoke/assign role؛ profile فقط خود و scenario محدود؛ change old/new/repeat؛ log newest؛ hard delete و avatar/revoke؛ آخرین superAdmin فعال اجازه حذف/تنزل ندارد (۴۰۰) | [AdminFormSubmissionTest](../tests/integration/AdminFormSubmissionTest.php) mass assignment/profile/signup؛ guard تست reflection، نه رقابت/HTTP؛ G02/G04/G08 |

## ۶. قرارداد ورودی، فرم، جست‌وجو و پیام

### فرم‌های عمومی و هویت

نام scope فرم، نام فیلد camelCase و نام ستون snake_case قابل جایگزینی خودکار نیستند. مرجع مدل‌ها: [فرم‌ها](../frontend/models/)، [LoginForm](../common/models/LoginForm.php)، [User](../common/models/User.php)، [PasswordValidator](../common/validators/PasswordValidator.php)، [PhoneNumberValidator](../common/validators/PhoneNumberValidator.php).

| فرم | فیلد و اعتبارسنجی/پیش‌فرض قابل مشاهده |
| --- | --- |
| LoginForm | username/password لازم؛ rememberMe boolean پیش‌فرض true؛ پیام خطا و محدودیت روی فرم؛ active identity |
| ContactForm | name/email/subject/body لازم؛ phoneNumber اختیاری؛ name/email/subject سقف۲۵۵، body۵۰۰۰؛ verifyCode |
| OrderForm | name/email/phoneNumber/description لازم؛ company/website اختیاری؛ description۵۰۰۰؛ website با scheme پیش‌فرض https؛ verifyCode |
| OpportunityForm | name/email لازم؛ phoneNumber و resume اختیاری؛ resume PDF تا۵MiB؛ verifyCode |
| PasswordResetRequestForm / ResetPasswordForm | email معتبر؛ token از query؛ password با policy؛ unknown email موفق بدون ارسال؛ token با عمر تنظیم‌شدهٔ params |
| ChangePasswordForm | oldPassword/newPassword/repeatPassword لازم؛ رمز جدید متفاوت از قبلی و برابر تکرار؛ hash قبلی بررسی می‌شود |
| SignupForm | username unique طول۲–۲۵۵؛ email unique؛ full_name لازم تا۱۶۰؛ password policy؛ role فقط editor/admin/superAdmin؛ profile/اختیاری avatarFile؛ پاکسازی avatar در شکست row/role |
| User profile/update | profile اجازهٔ تغییر role/username نمی‌دهد؛ full_name۱۶۰، job_title۱۲۰، phone۳۲، location۱۶۰، website URL و bio؛ avatarFile تا۲MiB، removeAvatar؛ update مدیریتی رمز خالی را حفظ می‌کند |

تلفن ارقام فارسی/عربی را لاتین و فاصله/قالب‌بندی را حذف می‌کند؛ ۸–۱۵ رقم با + اختیاری. رمز حداقل۱۲ و حداکثر۷۲ کاراکتر و حروف بزرگ/کوچک لاتین، رقم و نشانه طبق regex فعلی؛ کاراکتر/بایت و newline مرزی باید با همان implementation سنجیده شود، نه تعبیر آزاد policy.

CAPTCHA متنی در تست پاسخ ثابت testme دارد. [TextCaptchaTest](../tests/integration/TextCaptchaTest.php) trim و case را می‌سنجد، نه چالش session واقعی. اجرای تازهٔ validate فقط روی verifyCode در هر سه ContactForm/OrderForm/OpportunityForm، مقدار خالی را پذیرفت و مقدار wrong را رد کرد؛ required صریح وجود ندارد و skipOnEmpty فعال است. این شاهد پذیرش کل فرم یا اثبات چالش production نیست. ریسک امنیتی **D02** ثبت شد؛ هیچ اصلاح یا تأیید امنیتی ضمنی انجام نشد.

### فرم‌های مدیریت و wire format

- Blog: title/category_id لازم؛ description/content متن، keywords۲۵۵، hashtags۵۰۰؛ tags با جداسازی comma فارسی/لاتین/whitespace، حذف #، unique، حداکثر۲۰ نام و هر نام۸۰؛ slug Unicode و fallback hash؛ syncTags تراکنشی است ولی کل ذخیرهٔ پست نیست: [Blog](../frontend/models/Blog.php).
- Category: title لازم تا۲۵۵؛ Carousel: user_id لازم، title/eyebrow/button labels۱۲۸، link/secondary_link۲۵۵ با http(s)/slash/#/mailto، image۲۵۵، status/order/show_content integer؛ FAQ: question/answer لازم، question۱۵۰؛ Sample title۱۵۰، link_label۱۰۰، link_url/image۲۵۵، title/content در مدل required نیستند.
- HomeSection: type/title لازم، enum بخش۵، title۲۵۵/subtitle۵۰۰، status/order integer. Menu: label/url، parent/location/target/order/status و translations؛ URL slash/# یا http(s)؛ protocol-relative با شاخهٔ slash پذیرفته می‌شود و تصمیم امنیتی باز است.
- Page: title/slug/status، summary/content، publish_at/unpublish_at datetime-local در نما و تبدیل زمان در مدل، featured_media_id، seo_title۲۵۵/description۳۲۰/keywords۵۰۰/canonical۵۰۰/robots؛ slug پایه unique در DB و ترجمه در اعتبارسنجی برنامه؛ draft/published/scheduled؛ reserved aliasها در [Page](../frontend/models/Page.php).
- Footer: companyName/address/postalCode/phoneNumber/faxNumber/email/workingHours همگی لازم، string تا۱۰۰؛ صرف نام email به معنی validator ایمیل نیست. HtmlForm: pageName/pageContent. SocialForm: facebook/instagram/twitter/linkedin/youtube/telegram/aparat و http(s) تا۲۵۵.
- EmailSettingsForm: smtpHost/Port(default587)/Username/Password/Encryption(default tls)، fromEmail/fromName/notificationEmail، fileTransport و notifyContact/Order/Opportunity پیش‌فرض true، notifyAdmins false؛ blank secret حفظ؛ ذخیره چند کلید اتمیک نیست. [مدل ایمیل](../frontend/models/EmailSettingsForm.php).
- Contact/Order/Opportunity مدیریتی scopeهای AR و phone_number دارند، نه phoneNumber عمومی؛ created_at/read_at safe؛ resume مدیریتی string است، نه خودکار آپلود امن. required/ایمیل/CAPTCHA عمومی به آنها تعمیم داده نشود.
- درخواست‌های خاص: mediaFile/folder/altText، saveAlt و alt_text[id]، mediaIds[]؛ backupFile؛ dashboard layout به صورت رشتهٔ JSON؛ carousel/faqs ids به صورت رشتهٔ JSON؛ home-section items رشتهٔ JSON با id/enabled؛ translations[language][attribute] بدون scope مدل. [نماهای مدیریت](../frontend/modules/admin/views/)، [درخواست‌های مرورگر](../frontend/web/js/app.js:400).

### query، pagination و sort

منابع: [BlogSearch](../frontend/models/BlogSearch.php)، [CategorySearch](../frontend/models/CategorySearch.php)، [ContactSearch](../frontend/models/ContactSearch.php)، [OrderSearch](../frontend/models/OrderSearch.php)، [OpportunitySearch](../frontend/models/OpportunitySearch.php)، [UserSearch](../frontend/models/UserSearch.php).

- ورودی جست‌وجوی Grid در scope مدل Search است؛ id/user/category/status و زمان‌های integer مطابق rules، متن‌ها like و created_at عموماً تطابق دقیق. invalid validation در Searchها provider **بدون اعمال فیلترها** برمی‌گرداند، نه نتیجهٔ تهی/۴۰۰.
- BlogSearch newest و tag با join؛ CategorySearch id/user/title/created؛ ContactSearch id/name/phone_number/email/subject/body/created؛ OrderSearch افزون بر نام/تماس company/website/description؛ OpportunitySearch resume را هم فیلتر می‌کند.
- UserSearch افزون بر profile/email، auth_key/password_hash/password_reset_token را safe و قابل فیلتر می‌کند. queryParams در audit ذخیره می‌شوند؛ امکان قرارگرفتن دادهٔ حساس در URL/log/audit باید تصمیم مستقل بگیرد (**D03**).
- بیشتر ActiveDataProviderها pagination/sort پیش‌فرض Yii2 دارند؛ اجرای Pagination نسخهٔ قفل‌شده defaultPageSize=20 و pageSizeLimit=[1,50] را تأیید کرد. این پیش‌فرض framework است، نه override قطعی همهٔ providerها. page/per-page/sort و prefix منفی، out-of-range و sort نامعتبر در request واقعی هنوز G03 هستند؛ sample و search اندازه۲۰ را صریح دارند.

### پیام و زبان

پیام‌ها کلید سازگاری‌اند، نه صرفاً معنی متن. نمونه‌های دقیق موجود در [SiteController](../frontend/controllers/SiteController.php):
- موفق contact: “Thank you for contacting us. We will respond to you as soon as possible.”؛ order: “Thank you for your request. We will respond to you as soon as possible.”؛ opportunity: “Your resume uploaded successfully. We will respond to you as soon as possible.”؛ اینها از translation عبور می‌کنند.
- خطای contact: “There was an error when adding your contact.” به صورت خام انگلیسی؛ order همان کلید ترجمه‌شده؛ opportunity: “Your request could not be saved. Please try again.” ترجمه‌شده.
- reset: “Check your email for further instructions.”، “Sorry, we are unable to reset password for email provided.” و “New password was saved.” خام انگلیسی‌اند.
- پیام‌های validator چارچوب، کل flashهای مدیریتی و متن exception در هر دو زبان snapshot اجرایی ندارند؛ [کاتالوگ فارسی](../frontend/messages/fa_IR/app.php) و متن انگلیسی sourceLanguage در [پیکربندی i18n](../frontend/config/main.php:55) باید در پذیرش G07 همراه با locale و نوع flash تطبیق شوند، نه فقط متن این چند نمونه. کاتالوگ مستقل انگلیسی در این مخزن وجود ندارد.

## ۷. زبان، ترجمه و قالب زمان

منابع: [LanguageManager](../frontend/components/LanguageManager.php)، [trait ترجمه](../frontend/models/traits/TranslatableContent.php)، [Formatter](../frontend/components/LocalizedFormatter.php).

- زبان فعال از segment نخست پشتیبانی‌شده؛ admin از ADMIN_LANGUAGE و عمومی از APP_LANGUAGE/default؛ normalize fa/fa_IR/fa-IR و en/en_US/en-US؛ localeهای fa_IR/en_US، جهت RTL/LTR؛ انتخاب زبان redirect اجباری نیست. URL تولیدی عمومی language تزریق می‌کند، admin نه.
- fallback به ترتیب زبان درخواستی، fallbackهای config و پایه؛ ترجمهٔ خالی نادیده؛ attribute پایه در زبان default؛ ورودی ترجمهٔ خالی حذف row، زبان default/پشتیبانی‌نشده ignore. entity_type نام کوتاه کلاس PHP است؛ تغییر نام مدل می‌تواند دادهٔ ترجمه را قطع کند.
- attributeها: Blog title/description/content/keywords؛ Category title؛ Carousel title/text/eyebrow/primary_button_label/secondary_button_label؛ FAQ question/answer؛ Sample title/content/link_label؛ Setting content؛ Menu label؛ Page title/slug/summary/content/SEO؛ HomeSection title/subtitle/content.
- Formatter Gregorian پیش‌فرض و تنظیم date_calendar=jalali؛ ذخیرهٔ داده را به جلالی تبدیل نمی‌کند. DB timestampهای قدیمی، epoch integer مدل‌های جدید، date-local ورودی PHP و روز UTC analytics هم‌معنی نیستند. DB/session/PHP timezone واقعی هنوز معلوم نیست (**D04**).
- LanguageManager/Localization/LocalizedFormatter تست unit/component و چند URL/ترجمه/تبدیل تاریخ دارند؛ browser زبان، خطای ترجمه، حذف ترجمه، تداخل slug و DST پوشش کامل ندارد (**G07**).

## ۸. قرارداد داده و schema

مرجع authoritative: [۲۲ migration](../console/migrations/) و rules/relations مدل‌ها؛ این جدول وضعیت مشتق‌شده از migrationهاست، نه introspection DB نصب موجود. جداول MySQL با utf8mb4، utf8mb4_unicode_ci و InnoDB ساخته می‌شوند. id عادی integer unsigned auto-increment است مگر استثنای صریح؛ audit bigint؛ حذف کنترلرها hard است، soft-delete عمومی نداریم. status کاربر غیرفعال جای soft-delete نیست.

| جدول/کلید | داده، defaults و رابطهٔ مهم |
| --- | --- |
| user / id | username/email/reset_token unique؛ auth_key۳۲، password_hash؛ status پیش‌فرض۱۰، created/updated epoch؛ profile طبق بخش۶ |
| auth_rule / name؛ auth_item / name | rule data/times؛ item type/rule؛ حذف rule → item.rule_name SETNULL |
| auth_item_child / parent+child؛ auth_assignment / item_name+user_id | FKهای نقش/کاربر CASCADE؛ repairهای نقش می‌توانند assignment را تغییر دهند |
| blog_category / id | owner nullable SETNULL، title۲۵۵، created_at timestamp |
| blog_post / id | owner SETNULL؛ category nullable ولی حذف دسته **CASCADE پست**؛ title۲۵۵، description/content text، keywords۲۵۵، timestamp؛ status انتشار ندارد |
| blog_tag / id؛ blog_post_tag / post_id+tag_id | name/slug۸۰، slug unique؛ join FKهای CASCADE؛ tags بدون استفاده خودکار جمع‌آوری نمی‌شوند |
| carousel / id | image۲۵۵، link پیش‌فرض خالی، title۱۲۸/text، sort_order، status۱؛ show_content false و label/eyebrow خالی؛ owner SETNULL |
| contact_submission / id | name/email/subject۲۵۵، phone_number۲۰، body text، created_at timestamp، read_at nullable epoch |
| opportunity_submission / id | name/email/resume۲۵۵، phone_number۲۰، created_at/read_at؛ فایل private جدا از DB |
| order_submission / id | name/company/email/website۲۵۵، phone_number۲۰، description text، created_at/read_at |
| faq / id | owner SETNULL؛ question۱۵۰/answer text؛ status۱/order۰؛ timestamp |
| login_attempt / id | username۵۰، success smallint، IP۴۵، UA text، timestamp؛ password قدیمی ابتدا null و سپس حذف شده |
| portfolio_item / id | owner SETNULL؛ title۱۵۰/content، link_url۲۵۵/link_label۱۰۰/image۲۵۵؛ timestamp |
| site_setting / id | type۳۲ unique، content text، owner SETNULL، updated_at timestamp؛ migration uniqueness تکراری‌ها را با نگهداری max(id) حذف می‌کند |
| content_translation / id | entity_type۶۴/entity_id/language۱۲/attribute۶۴/value/updated_at؛ unique چهارتایی؛ **بدون FK entity** |
| menu_item / id | parent nullable selfCASCADE؛ label۱۲۰/url۵۰۰، location main/target _self/order۰/status۱؛ creator SETNULL و epoch |
| media / id | path۲۵۵ unique، original_name۲۵۵، mime۱۰۰/ext۱۶، size bigint unsigned، alt۲۵۵، folder۱۲۰ خالی؛ creator SETNULL/epoch |
| page / id | slug۱۸۰ unique؛ title۲۵۵، summary/content؛ status draft، publish/unpublish nullable epoch؛ featured_media SETNULL؛ SEO/robots؛ creator/updater SETNULL/epoch |
| system_setting / key۱۰۰ | value، is_secret false، updater SETNULL/epoch؛ secret رمز‌شده با APP_DATA_ENCRYPTION_KEY |
| admin_audit / bigint id | user SETNULL، route۱۸۰/action۸۰/method۱۰/details/IP۴۵/UA۵۰۰/epoch |
| visitor_daily / date | page_views/visitors bigint unsigned۰ |
| visitor_country_daily / date+country_code؛ visitor_page_daily / date+path | country۲/path۵۰۰ و counters۰ |
| visitor_unique / date+hash+dimension_type+dimension_value | hash۶۴/type۱۲/value۵۰۰؛ dedup event و visitor؛ retention worker |
| home_section / id | type content، title۲۵۵/subtitle۵۰۰/content، order۰/status۱؛ creator/updater SETNULL/epoch |
| dashboard_preference / user_id | user CASCADE؛ layout_json و updated_at epoch |

اینها ۲۹ جدول allowlist backup هستند؛ جدول bookkeeping migration جداست و در backup سرویس نیست. indexهای مهم علاوه بر PK/unique/FK: created_at برای submissions/login؛ read_at+created_at submissions؛ post(created_at,id) و (category_id,created_at,id)؛ portfolio(created_at,id)؛ carousel/FAQ/home(status,order,id)؛ menu(location,status,order,id)؛ translation(language)؛ media(mime,created) و (folder,created)؛ page(status,publish,unpublish)؛ audit(user/route,created)؛ analytics(date/views). نام دقیق index و طول ستون از migration مربوط مبناست، نه حدس ORM جدید.

تبدیل نام تاریخی با [migration استانداردسازی](../console/migrations/m260825_000001_standardize_database_names.php): tbl_blog_category→blog_category؛ tbl_blog_post→blog_post؛ tbl_carousel→carousel؛ tbl_contact_us→contact_submission؛ tbl_faqs→faq؛ tbl_log→login_attempt؛ tbl_opportunity→opportunity_submission؛ tbl_order→order_submission؛ tbl_sample→portfolio_item؛ tbl_setting→site_setting. ستون‌های createDatetime/createDateTime→created_at، updateDateTime→updated_at، phoneNumber→phone_number، keyWord→keywords، order_num→sort_order، userId→user_id، respons→answer، url_link/url_display_name→link_url/link_label. این مسیر upgrade با ایجاد DB تازه یکی نیست.

**ریسک حذف:** trait ترجمه هنگام model delete ترجمه‌های خود را حذف می‌کند؛ حذف CASCADE فرزند در DB hook مدل فرزند را اجرا نمی‌کند؛ ترجمهٔ پست/منوی فرزند ممکن است orphan بماند. حذف row فایل را به صورت FK پاک نمی‌کند. atomicity DB و filesystem و cleanup باید مطابق D05 تعیین تکلیف شود.

**کلیدها/هویت:** hash رمز و auth_key/reset-token، نام نقش/permission، شناسه‌ها و auto-increment، نام entity ترجمه، pathهای قدیمی فایل، secret ciphertext و کلید encryption بخشی از سازگاری‌اند. [SystemSetting](../frontend/models/SystemSetting.php) از base64+Yii encryptByPassword با hash کلید محیط استفاده می‌کند؛ خطای decrypt به default برمی‌گردد و write بدون کلید خطا می‌دهد. fixture امن برای تطبیق رمزگشایی/هش لازم است، نه انتقال secret واقعی به Git.

## ۹. فایل، ایمیل، backup، audit و اثر جانبی

| قرارداد | رفتار فعلی / مرجع | پوشش و خلأ |
| --- | --- | --- |
| تصویر | [SecureUpload](../common/components/SecureUpload.php): png/jpg/jpeg/gif/webp تا۵MiB، نام تصادفی۳۲، upload/image؛ avatar بدون GIF تا۲MiB در upload/avatar؛ حذف avatar محدود به الگوی generated path | UploadSecurity موقت/helper، spoof MIME؛ نه multipart/error code/همهٔ حدها یا DB failure |
| رزومه/رسانه | PDF رزومه۵MiB با نام تصادفی۴۰، storage/resumes خارج web؛ media image/PDF تا۱۰MiB با نام۴۰ و folder normalize؛ mkdir۰۷۵۰؛ saveAs در test temp را حذف نمی‌کند | download role و path واقعی، symlink/webserver و orphan G05 |
| اعلان فرم | [NotificationService](../frontend/services/NotificationService.php): recipient معتبر تنظیم‌شده + admin/super فعال در صورت toggle، dedup؛ متن scalar بدون HTML و verifyCode/resume؛ disabled/no-recipient false؛ send exception warning/false | تست aggregate/filter/mark و return موفق ارسال؛ assertion موفق به تنهایی اثبات محتوای پیام یا گیرندهٔ واقعی نیست؛ G06 |
| transport | [SmtpTransportFactory](../common/components/SmtpTransportFactory.php)، تنظیم DB می‌تواند fileTransport bootstrap را override کند؛ configure mailer بیرون try ارسال است و می‌تواند throw کند؛ reset ایمیل مسیر جدا دارد | تست ساخت DSN/کلیدها و فایل؛ هیچ SMTP شبکه‌ای در مرحله۲ اجرا نشد |
| backup | [BackupService](../frontend/services/BackupService.php): JSON Unicode/slash، format yii2-kamancms-backup/version۳/time/allowlist۲۹ جدول؛ restore format تاریخی yii2-website-backup و version۲/۳ را هم می‌پذیرد | تست format، unknowntable، malformedrow، unknowncolumn، کلیدهای ناهماهنگ row و roundtrip setting؛ نام تست invalid version/shape اثبات همهٔ ترکیب‌ها نیست |
| restore | تنها جدول‌های **موجود در payload** پاک می‌شوند؛ missingها حفظ؛ transaction و MySQL FK_CHECKS=0، batchInsert؛ reenable در موفق/خطا، auth cache invalidate و cache flush؛ فایل/env/کلید/queue/migration شامل نیست | snapshot سازگار حین نوشتن، FKهای نامعتبر، restore نیمه/دادهٔ حجیم/legacy۲ واقعی G09؛ restore فقط مقصد مصنوعی مستقل |
| CSV | BOM UTF8، ستون‌های SELECT* و escaping formula؛ خروجی contacts/orders/opportunities/pages دادهٔ شخصی دارد | هدر/نام/empty/encoding/CRLF کامل G09؛ artifact حساس وارد Git نشود |
| audit | [Module](../frontend/modules/admin/Module.php): user/route/action/method/queryParams JSON/IP/UA تا۵۰۰/time؛ خطای audit warning و پاسخ اصلی حفظ | یک action خواندن تست شده؛ redaction/query حساس، denied/exception و ظرفیت رشد G06/G08 |
| تنظیم/پاکسازی | بعضی setterهای Setting حذف و insert مجدد می‌کنند، برخی upsert؛ id/ترجمه/partial save متفاوت؛ clear فقط assets و flush cache دامنهٔ جدا دارند | حفظ semantic نه یک CRUD عمومی؛ failure/permission و مسیر filesystem G08 |

## ۱۰. نصب، کنسول، upgrade و worker

| ID / ورودی | قرارداد و اثر جانبی | شاهد و شکاف |
| --- | --- | --- |
| I01 [نصب وب](../frontend/web/install.php) | standalone؛ lock موجود۴۰۳؛ native session website_installer با strict/Strict cookie، CSRF تصادفی و hash comparison، invalid۴۰۰؛ AJAX FormData با X-Requested-With همان HTML card و fallback فرم استاندارد | [InstallerWorkflowTest](../tests/unit/InstallerWorkflowTest.php) normalize/back/restart/HTTPS و بررسی متن source برای AJAX؛ نه مرورگر/CSRF واقعی؛ G11 |
| I02 [Workflow](../common/installer/InstallerWorkflow.php) | مراحل۱–۸ و۹ پایان،۱۰→۹؛ زبان، requirements، permissions، DBvalidate، createDB، migrate، admin، site/env/lock؛ back دادهٔ session مراحل مرتبط را پاک می‌کند؛ restart فقط مقدار۱ | برگشت/restart rollback DB نیست؛ DB/admin password موقت در session؛ پایان پاک می‌شود؛ interruption/retry/parallel G11 |
| I03 [InstallerService](../common/installer/InstallerService.php) | host لاتین/رقم/dot/dash نه IPv6؛ DB name alnumunderscore، port۱–۶۵۵۳۵؛ admin username۳–۶۴ و policy رمز؛ CREATE DATABASE IF NOT EXISTS utf8mb4؛ migration subprocess PHP CLI با args جدا/فایل موقت output؛ admin از seed 0 | [InstallerServiceTest](../tests/unit/InstallerServiceTest.php) policy/DSN/CLI detection و فایل env/lock؛ نصب واقعی فقط شاهد تاریخی مرحله۱ |
| I04 env/lock | APP_ENV_FILE و INSTALL_LOCK_FILE قابل انتقال؛ env prod/debug۰/URL/languages/DB و سه کلید random تازه؛ temp→backup→rename/recovery؛ lock installed_at UTC/language بدون adminpassword؛ مسیرهای runtime/assets/upload/resume/queue/config writable | تست فایل موقت و نبود password/admin؛ permission/rename failure و reinstall rotation G11/D06 |
| I05 [InstallController](../console/controllers/InstallController.php) | install/index (فرمان install) و force با تأیید تعاملی؛ requirements، DB، migrate، admin، company/env/lock؛ locked→NOPERM، requirements→CONFIG، موفق→OK، exception→UNSPECIFIED_ERROR؛ install/check وجود DB_HOST/NAME/USER، writable runtime/assets/upload/resumes و اتصال DB با SELECT 1 را می‌سنجد، خطا→CONFIG و موفق→OK؛ check صف/migration parity را تضمین نمی‌کند | [install-test](../tests/bin/install-test.php) orchestration مخرب روی DB تست؛ هیچ‌یک این مرحله اجرا نشد؛ G11 |
| I06 [SeedController](../console/controllers/SeedController.php) | seed پیش‌فرض demo=true، seed 0 بدون demo؛ transaction admin+setting+demo؛ username موجود email/status را overwrite و اگر رمز داده شود rotate می‌کند؛ revoke roles و superAdmin؛ settings overwrite | seed راه مهاجرت نصب زنده نیست؛ idempotency/fixture و overwrite باید مستقل اجرا شود؛ G11 |
| I07 [migrationها](../console/migrations/) | ۲۲ مرحله شامل rename، drop logged password، duplicate setting cleanup و repair نقش؛ دو repair نهایی تک‌کاربر فعال را superAdmin می‌کنند و برگشت‌پذیری کامل ندارند | fresh install تاریخی جای upgrade روی snapshot قدیمی نیست؛ G12/D06 |
| W01 [AnalyticsController](../console/controllers/AnalyticsController.php) process | analytics/process پیوسته، analytics/process 1 یک‌بار؛ claim queue، processor، complete؛ idle۵۰۰ms؛ exception محلی recovery ندارد | VisitorAnalytics سرویس/queue مستقیم، نه CLI/process supervisor/crash؛ G13 |
| W02 cleanup | analytics/cleanup 90؛ retention پیش‌فرض۹۰/min۱؛ فقط visitor_unique قدیمی حذف می‌شود، نه aggregateها | cleanup boundary/DB error/exit پوشش ثبت نشده؛ G13 |

منابع worker: [VisitorAnalytics](../frontend/components/VisitorAnalytics.php)، [AnalyticsQueue](../common/components/AnalyticsQueue.php)، [AnalyticsProcessor](../common/components/AnalyticsProcessor.php)، [VisitorReport](../frontend/models/VisitorReport.php).

- enqueue فقط GET غیرAJAX، route غیرadmin، status<۴۰۰، UA غیرbot؛ path بدون query تا۵۰۰، روز UTC، کشور از header یا ZZ، HMAC روز/IP/UA با APP_ANALYTICS_KEY؛ خطا warning و بدون شکستن پاسخ. raw IP/UA در aggregate ذخیره نمی‌شود، اما ادعای ناشناس‌بودن کل زیرساخت/logها از این نتیجه نمی‌شود.
- queue پیش‌فرض storage/analytics-queue یا APP_ANALYTICS_QUEUE_PATH نسبت به root؛ events.jsonl و .lock با flock؛ claim با rename فایل processing timestamp/random؛ complete حذف. فایل processing یتیم **بازیابی خودکار ندارد**؛ shared filesystem/multi-host تضمین‌شده نیست.
- processor خط‌به‌خط JSON، کلیدهای لازم، dedup event/visitor و aggregate upsert در transaction؛ IntegrityException به‌عنوان duplicate؛ processed count خطوط duplicate را نیز می‌شمارد. [VisitorAnalyticsTest](../tests/integration/VisitorAnalyticsTest.php) enqueue دو رویداد یکسان، count پردازش۲ و aggregate۱ و چند permission/privacy column را می‌سنجد؛ request hook/CLI/خرابی/همزمانی/retention را نه.
- گزارش dashboard روزهای clamp۷–۹۰ (پیش‌فرض۳۰)، مقایسهٔ بازه قبلی، top۸ کشور و path، inquiry rate از submissions؛ اختلاف timezone با created_at باید روشن شود.

## ۱۱. مصرف‌کنندگان و پیکربندی بیرونی

- [مرورگر](../frontend/web/js/app.js): dashboard layout و home items و carousel/FAQ ids با POST فرم-urlencoded، CSRF param/token از data attribute؛ remote-dialog GET برای detail سه submission (نوشتن read_at)؛ فرم دانلود باید navigation/download را از loading معمول جدا کند. FAQ fetch handling موفقیت/خطا مانند carousel نیست. native confirm/data-method و rich text/preview/drag/drop بخشی از UI‌اند، نه API جدید. تست‌های متن/DOM موجود جای اجرای browser را نمی‌گیرند (**G10**).
- [محیط نمونه](../.env.example): YII_ENV/YII_DEBUG، PHP_CLI_BINARY، APP_LANGUAGE/ADMIN_LANGUAGE، APP_URL، SITE_NAME/SITE_ADDRESS، سه کلید cookie/encryption/analytics، مسیر صف، DB host/port/name/user/password، MAIL_USE_FILE_TRANSPORT، ADMIN_USERNAME/EMAIL/PASSWORD. خروجی installer عمداً ADMIN_PASSWORD را نگه نمی‌دارد. مسیر override env/lock و مقادیر params از [بارگذار محیط](../common/config/env.php)، [config مشترک](../common/config/)، [config کنسول](../console/config/main.php) بررسی شد؛ متغیر موجود محیط بر مقدار فایل اولویت دارد، فقط quote بیرونی حذف می‌شود و unescape عمومی انجام نمی‌شود؛ default مثال مجوز اتصال به آن DB نیست.
- [استقرار](deployment.md)، [Apache container](../docker/apache-vhost.conf)، [Containerfile](../Containerfile): webroot/rewrite/static permissions، proxy HTTPS و secure cookie، volume مشترک DB/files/queue، cron یا supervisor برای worker و retention؛ رفتار محیط فعلی production از مخزن قابل اثبات نیست.
- خارج از مرورگر/SMTP/DB/فایل، API نسخه‌دار یا webhook مصرف‌کنندهٔ خارجی در این پیاده‌سازی شناسایی نشد. این **اثبات نبود مشتری بیرونی** نیست؛ لینک‌های قدیمی، crawler/SEO، مصرف‌کنندهٔ CSV/JSON backup، cron و سامانهٔ مانیتورینگ باید با مالک استقرار تأیید شوند (**D07**). هیچ endpoint عمومی تازه پیشنهاد نشده است.

## ۱۲. دفتر شکاف تست و سناریوی پذیرش

اولویت P0 یعنی مسدودکنندهٔ انتقال امن؛ P1 یعنی لازم پیش از پذیرش حوزه. اینها تست تازهٔ نوشته‌شده یا اجراشده نیستند؛ سناریوی موردنیاز برای characterization هستند. اجرای آینده فقط در DB/SMTP/فایل/صف مصنوعی و مستقل مجاز است.

| شکاف | اولویت / قراردادهای مرتبط | سناریو و oracle لازم | پوشش فعلیِ ناکافی |
| --- | --- | --- | --- |
| G01 route و خطا | P0؛ P01–P13 و همه A | request واقعی هر قاعده/alias/بدون‌زبان/قدیمی/trailing slash/query/unknown؛ status، Location، MIME، زبان و عدم تغییر داده | parse دو URL و render smoke مستقیم |
| G02 مجوز | P0؛ همه A، P05/P09 | guest/editor/admin/super و کاربر بدون accessAdmin برای تک‌تک actionها؛ ۴۰۳/redirect، نبود row/file/mail؛ verb و مالکیت profile/download | checkAccess و beforeAction محدود |
| G03 محتوا/query | P1؛ P01–P04/P10/A04–06/A17 | fixture چندزبانه، publication زمان‌مرزی، missing id/category، q حد۲/۱۰۰، tag، page/per-page/sort نامعتبر، empty/out-of-range | model و render محدود؛ بدون snapshot کامل |
| G04 هویت/فرم/CSRF | P0؛ P05–P12/A20 | CSRF/session واقعی، cookie flags، logoutGET۴۰۵، CAPTCHA خالی و واقعی، repeat POST، limit/concurrency، reset token reuse/auth-key/session و flash/redirect | CSRF bootstrap خاموش؛ model/action مستقیم |
| G05 upload/download | P0؛ P08/A03/A05/A12/A15/A18/A20 | multipart حد اندازه/MIME/error، traversal/filename، نقش، attachment headers، file missing، DB/file failure و cleanup؛ PDF static روی هر server | helper با temp file و تست URL |
| G06 ایمیل/secret/audit | P0؛ فرم‌ها/A02/A19 | SMTP sandbox/throw در configure/send، گیرنده/content، blank secret، wrong key، redaction و failure audit؛ بدون email واقعی | encryption/form و returnهای سرویس؛ نه boundary شبکه |
| G07 ترجمه/زمان | P1؛ صفحات/مدیریت | تمام fieldهای translated، fallback/empty/delete، slug collision، RTL/LTR، پیام/flash و validator، Gregorian/Jalali/DST/timezone | چند ترجمه و تاریخ/URL نمونه |
| G08 mutation/atomicity | P0؛ A04–A20 | invalid/load/save failure، reorder کامل/ناقص/duplicate، markread GET، cascade/orphan، last-super race، media FK، settings partial و asset clear | بیشتر مدل/سرویس؛ endpointهای mutation ناقص |
| G09 export/restore | P0؛ A03/A09 | CSV خالی/formula/Unicode/header؛ JSON v۲/v۳/legacy، missing tables، invalid FK/columns، rollback/cache، snapshot و destination مستقل | reflection CSV و roundtrip setting؛ تاریخی مرحله۱ جدا |
| G10 browser | P1؛ dashboard/sort/detail/forms | drag/drop، CSRF expiry، network failure، detail partial، download، JS خاموش، responsive/RTL/accessibility | DOM/source assertions، نه browser |
| G11 نصب/seed | P0؛ I01–I06 | fresh DB مستقل، wizard/CLI/lock/CSRF/AJAX/restart/back/interruption، env rename failure و seed overwrite امن | unit workflow/service و اجرای تاریخی مرحله۱ |
| G12 upgrade/schema | P0؛ I07/بخش۸ | schema snapshot قدیمی ناشناس‌سازی‌شده، همه rename/default/index/FK/charset/ID، repair/dedupe/drop و برنامه بازگشت | fresh۲۲ migration تاریخی، نه upgrade واقعی |
| G13 worker | P0؛ W01/W02 | CLI once/continuous/exit، malformed line، enqueue/claim concurrent، crash بین commit/complete، orphan.processing، disk full/permissions و cleanup boundary | سرویس queue/processor روی duplicate ساده |

تست‌های مکمل موجود که نباید حذف/ضعیف شوند: [UiCompletenessTest](../tests/integration/UiCompletenessTest.php)، [BlogAndPresentationTest](../tests/integration/BlogAndPresentationTest.php)، [PasswordValidatorTest](../tests/unit/PasswordValidatorTest.php)، [SmtpTransportFactoryTest](../tests/unit/SmtpTransportFactoryTest.php)، [SystemSettingSecurityTest](../tests/integration/SystemSettingSecurityTest.php). assertionهای UI/source برای وجود markup مفیدند ولی صحت end-to-end را اثبات نمی‌کنند. هیچ درصد پوشش ساختگی از شمارش نام تست تولید نشده است.

## ۱۳. تعیین تکلیف ابهام‌ها و دروازه‌های بعدی

«تعیین تکلیف» در مرحله۲ یعنی هر مجهول یا با شاهد پاسخ گرفته یا با وضعیت **نامعلوم محیطی/تصمیم محصول**، مسئول پیشنهادی، شاهد لازم و مرحلهٔ توقف مشخص شده باشد؛ نه اختراع اطلاعات production یا ادعای موافقت مالک. تکمیل inventory به معنی بسته‌شدن همهٔ ریسک‌ها نیست. ساخت تست HTTP مستقل متعلق به مرحله۴ است و تصمیم معماری مرحله۳ در این کار انجام نشد. هیچ رفتار مشکوک، تضمین مطلوب یا آسیب‌پذیری پذیرفته‌شده تلقی نمی‌شود.

| ID | نتیجهٔ مرحله۲ و disposition | مسئول پیشنهادی / شاهد و نقطهٔ توقف |
| --- | --- | --- |
| D01 | **پاسخ منبع + اجرا:** قواعد URL به‌تنهایی action نمی‌سازند؛ شش مقصد غایب در ابزار تأیید شدند و تفاوت slash ثبت شد. مبنای مقایسه همین فقدان action است؛ redirect یا action جدید در دامنه نیست. وضعیت HTTP هنوز تأیید نشده. | محصول + توسعه؛ capture G01 در مرحله۴؛ هر تصمیم تغییر URL پیش از پذیرش سایت عمومی مرحله۸ باید مستقل تصویب شود. |
| D02 | **ریسک امنیتی مشخص:** CAPTCHA خالی در هر سه فرم با اجرای validator تأیید شد؛ read-on-GET، protocol-relative و maintenance طبق منبع ثبت‌اند. اینها برای اصلاح مستقل ارجاع می‌شوند، نه بازتولید بی‌قید در Yii3. | امنیت + محصول؛ G02/G04/G07 در مرحله۴؛ تصمیم اصلاح/استثنا و تست رگرسیون پیش از پذیرش هویت/فرم‌ها در مراحل۷/۹ لازم است؛ بدون آن آن حوزه مسدود است. |
| D03 | **نیازمند سیاست، نه ابهام کد:** فیلتر حساس و query audit رفتار موجود است؛ retention/redaction production نامعلوم. هیچ secret واقعی برای characterization لازم نیست و وارد fixture/Git نمی‌شود. | امنیت + عملیات؛ نمونهٔ مصنوعی G06/G09 و سیاست مصوب دسترسی/حذف/پوشاندن پیش از پذیرش عملیات حساس مرحله۱۱؛ گزارش مرحله۲ مجوز افشا نیست. |
| D04 | **تفکیک روشن:** PHP اجرای تازه UTC است؛ analytics روز UTC دارد، زمان DB/session و production نامعلوم است. هیچ تبدیل سراسری timezone از این شاهد نتیجه نمی‌شود. | عملیات + محصول؛ ثبت read-only timezone هر مقصد و fixture انتشار/DST در G03/G07 مرحله۴؛ پیش از انتقال زمان/داده در مرحله۶ و پذیرش محتوا مرحله۸ باید تطبیق شود. |
| D05 | **رفتار منبع مشخص، failure اجرا‌نشده:** عدم اتمیک فایل/DB، redirect Sample، orphan cascade و partial-save در ماتریس‌ها مبنا هستند؛ restore فقط payload tables را پاک می‌کند. تبدیل به تراکنش جامع، cleanup یا success جدید ممنوع مگر تغییر مستقل. | مالک داده + توسعه؛ fault injection مصنوعی G05/G08/G09 مرحله۴ و تصمیم اصلاح جدا پیش از پذیرش مدیریت/عملیات مراحل۱۰/۱۱؛ تضمین atomicity فعلاً وجود ندارد. |
| D06 | **قرارداد حفظ داده مشخص، rehearsal قدیمی ناموجود:** ID/hash/auth_key/entity_type/path/ciphertext و کلید متناظر باید بدون تبدیل حدسی حفظ شوند. fresh install شاهد upgrade نیست؛ reinstall/seed روی نصب زنده راه مهاجرت نیست. | مالک داده + امنیت؛ snapshot نمایندهٔ ناشناس‌سازی‌شده و G11/G12 پیش از انتقال داده مرحله۶ و پذیرش installer مرحله۱۲؛ نبود snapshot یا کلید معتبر آن مراحل را مسدود می‌کند. |
| D07 | **مرز مخزن مشخص:** مصرف‌کننده‌های شناخته‌شده browser/DB/SMTP/files/CSV/backup/worker هستند؛ نبود مشتری بیرونی اثبات نشده. صف claim‌شده در اجرای تازه خودکار بازیابی نشد؛ PDF/proxy/cron واقعی نامعلوم‌اند. | عملیات؛ inventory بدون secret، G01/G13 و دستورالعمل recovery پیش از پذیرش worker مرحله۱۲ و تمرین استقرار مرحله۱۴؛ بدون تأیید مالک استقرار، انتشار مجاز نیست. |
| B01 | **بسته/تصحیح‌شده:** وابستگی در app/vendor محیط موقت قبلی موجود است و lock مطابق است؛ ادعای قبلیِ نبود آن اشتباه مسیر بود. ابزار بدون DB با آن اجرا شد. workspace همچنان vendor ندارد؛ suite کامل بازاجرا نشده. | برای این characterization نصب/شبکه لازم نبود. هر اجرای DB بعدی فقط پس از تطبیق endpoint/datadir/UUID و اعتبارنامهٔ محدود؛ تنظیمات پیش‌فرض bootstrap مجوز اتصال نیست. |

## ۱۴. کنترل‌ها، پذیرش و بازگشت

### کنترل‌های این مرحله

- خواندن branch/HEAD/worktree، گزارش مرحله۱، manifests و منابع؛ شمارش کنترلرها/actionها، migrationها و تست‌ها؛ خواندن assertionهای حساس به جای اتکا به نام تست؛ موفق، فقط خواندنی.
- تصحیح مسیر autoload محیط موقت به app/vendor و تطبیق lock/config؛ دو پردازش MySQL موجود متعلق به مسیر Laragon بودند و listener پورت۱۳۳۶۱ وجود نداشت. هیچ‌کدام متوقف، راه‌اندازی یا استفاده نشدند. ابزار تازه نه DB و نه mailer دارد و bootstrap محلی/env را بارگذاری نمی‌کند؛ هیچ نتیجهٔ suite تاریخی به نام اجرای این مرحله ثبت نشده است.
- کنترل نهایی لینک محلی: ۱۴۰ ارجاع این سند و ۵۹ ارجاع برنامه بررسی شدند؛ شش مسیر اشتباه draft اصلاح شد (installer، env، template entrypoint و catalogue زبان). نبود entrypoint تولیدشده نیز ثبت شد. inventory ایستا چهار/بیست/سه کنترلر و ۲۲ migration و ۳۶ فایل/۱۷۱ متد تست را تأیید کرد؛ action نصب/check که در مرور نهایی مشخص شد به ماتریس افزوده شد.
- بررسی whitespace در برنامه، دو فاصلهٔ انتهای خط تاریخ از سند ازقبل‌موجود را گزارش کرد؛ این Markdown hard break قدیمی حفظ شد و شکست اجرایی نیست. سند جدید و ابزار تازه trailing whitespace ندارند. بررسی git diff --check موفق است؛ هش هر دو lockfile با شواهد آغاز مرحله یکسان است و فهرست تغییرات tracked فقط همان دو lockfile ازقبل‌تغییریافته است؛ اسناد و ابزار تازه هنوز untracked هستند. بنابراین git diff به‌تنهایی شاهد کافی نیست و لینک/متن سند و ابزار جدا بررسی شدند. lint ابزار و بازاجرای ۳۷ بررسی موفق بود؛ شمار پوشهٔ runtime مرحله۲ پس از اجرا صفر شد. Git فقط هشدار تبدیل LF به CRLF در lock ازقبل‌تغییریافته داد؛ فایل بازنویسی نشد. این کنترل‌ها جای suite/HTTP کامل نیستند.

### شاهد اجرای تازه و بازتولید

[ابزار characterization](../tests/bin/stage02-characterize.php) مستقل از PHPUnit و بدون وابستگی جدید است. آرگومانش مسیر کپی نصب‌شدهٔ مستقل برنامه است؛ برابری lock و configهای استفاده‌شده، خالی‌بودن local params و نبود مؤلفهٔ DB/mailer را بررسی می‌کند. کلاس‌های برنامه از workspace فعلی بارگذاری می‌شوند. فقط runtime و صف JSONL مصنوعی در Temp می‌سازد و در finally حذف می‌کند؛ `APP_ENV_FILE`، bootstrap تست، main-local، migration، seed، SMTP و worker CLI را اجرا نمی‌کند. این isolation سطح برنامه است، نه sandbox سیستم‌عامل.

اجرای ۲۰۲۶-۱۲-۱۴ با PHP **8.3.37** و Yii **2.0.55**: **۳۷ بررسی موفق**، exit۰؛ timezone PHP برابر UTC. دامنه: ۱۵ parse مسیر، شش action غایب، شش اعتبارسنجی CAPTCHA، دو پیش‌فرض pagination، CSRF پیش‌فرض، پنج وضعیت صف و نبود DB/mailer. CSRF در این بررسی فقط مقدار config است، نه تبادل token HTTP. نتیجهٔ صف عدم بازگرداندن خودکار claim را می‌سنجد، نه crash واقعی پردازنده یا DB dedup.

بازتولید در همین ماشین، پس از کنترل مسیر کپی مستقل:

```text
php -c C:/Users/Admin/AppData/Local/Temp/kamancms-stage01-20261214/php-app.ini -d allow_url_fopen=0 -d disable_functions=fsockopen,pfsockopen,stream_socket_client,socket_create,curl_exec,curl_multi_exec,mail,exec,shell_exec,system,passthru,proc_open,popen tests/bin/stage02-characterize.php C:/Users/Admin/AppData/Local/Temp/kamancms-stage01-20261214/app
```

خروجی JSON روی stdout تولید می‌شود و حاوی secret یا دادهٔ کاربر نیست؛ این فرمان مسیر محلیِ موقت دارد و CI عمومی محسوب نمی‌شود. برای ماشین دیگر کپی disposable با همان lock/config و local params خالی لازم است؛ ابزار اختلاف را رد می‌کند. تلاش اول خطای ابزار را پشت handler وب پنهان کرد و exit۰ آن موفق محسوب نشد؛ handler فقط در ابزار خاموش شد. cache مسیر درخواست در ابزار اصلاح شد. انتظار اولیهٔ slash انتهایی نیز پس از بررسی رفتار Yii به نتیجهٔ واقعی fallback اصلاح شد؛ هیچ منطق برنامه یا تست قدیمی برای سبزشدن تغییر نکرد.

### وضعیت معیارهای پذیرش مرحله۲

| معیار | نتیجه |
| --- | --- |
| همهٔ چهار کنترلر عمومی، بیست مدیریت، سه کنسول و نصب وب صاحب قرارداد/سناریو/وضعیت پوشش | تأیید استخراج ایستا؛ P/A/I/W و Gهای بالا |
| نقش/ورودی/خروجی/داده/فایل/ایمیل/صف/خطا، legacy/download/language و حداقل حوزه‌های بخش۶ برنامه | تأیید ثبت قرارداد/سناریو؛ ۳۷ بررسی محدود تازه، نه تأیید runtime همهٔ حوزه‌ها |
| مدل داده، defaults/status/index/FK/charset/حذف و timezone | تأیید استخراج و ثبت مرز نامعلوم؛ schema قدیمی و timezone نصب موجود دروازهٔ D04/D06 هستند |
| تعیین تکلیف موارد نامشخص | تأیید در دامنهٔ inventory: پاسخ‌های اثبات‌شده، ریسک‌ها و مجهول محیطی با مسئول/شاهد/نقطهٔ توقف در D01–D07 ثبت شدند؛ B01 بسته شد. تصمیم سیاستی یا موافقت مالک جعل نشده است. |
| عدم تغییر رفتار و عدم ضعف تست | فقط دو سند و ابزار مستقل بررسی؛ کد runtime، تست‌های قبلی و lockها دست‌نخورده نسبت به آغاز این مرحله |
| عبور به مرحله۳ | خودکار مجاز نیست؛ مرحله۲ تکمیل است ولی کاربر باید مرحله بعد را جدا درخواست کند؛ parity و امنیت نهایی همچنان اثبات نشده‌اند |

**بازگشت:** فقط سند جدید مرحله۲ و ابزار characterization حذف و تغییرات همین مرحله در برنامه هدفمند برگردانده شود. کل فایل برنامه یا lockfileهای ازقبل‌تغییریافته reset نشوند؛ سند مرحله۱، کد، داده و تنظیمات محیط دست‌نخورده بمانند. runtime/صف مصنوعی ابزار پس از اجرای موفق حذف شدند؛ هیچ DB یا فایل برنامه mutate نشد و restore DB/فایل واقعی لازم نیست.
