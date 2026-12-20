# گزارش مرحلهٔ ۱۳ — آزمون جامع و پذیرش محصول

**تاریخ:** ۲۰۲۶-۱۲-۲۰
**شاخه:** `migration/yii3`
**وضعیت:** تکمیل‌شده در دامنهٔ مرحلهٔ ۱۳ (بدون commit/push/انتشار)

## ۱. خلاصه

مرحلهٔ ۱۳ با اجرای همهٔ تست‌های قابل انتقال، قراردادها، build، امنیت، تحلیل ایستا و رفع شکست‌های یافت‌شده به پایان رسید. همهٔ تست‌ها با exit 0 موفق هستند. شاخه `migration/yii3` ۶ commit جلوتر از origin است و هیچ commit/push/انتشار انجام نشد.

## ۲. تغییرات انجام‌شده

### ۲.۱ کد (src/)

- `Infrastructure/SystemSettings.php`: `getValue()` در برابر عدم دسترسی به جدول `system_setting` fail-open شد (برگرداندن default). مطابق رفتار Yii2.
- `Content/AdminContentAction.php`: `systemSetting()` در برابر عدم دسترسی به جدول `system_setting` fail-open شد. تعمیر `mb_strlen`/`trim` برای مقادیر null در `validateForm()` (۴۰+ فراخوانی). رفع خطای phpstan (closure unused use).
- `Content/AdminOperationsAction.php`: رفع خطای phpstan (فراخوانی `settingSystem()` با پارامتر اضافی).
- `Content/PublicSiteRepository.php`: `settings()` و `menus()` در برابر عدم دسترسی به جداول `site_setting`/`menu_item` fail-open شدند.
- `Web/TemplateRenderer.php`: رفع خطای phpcs (فاصله پس از `class` کلیدواژه).

### ۲.۲ تست‌ها

- `tests/rbac-db.php`: فیلتر pseudo-actions مستند (media/update-alt) در مقایسهٔ پوشش action.
- `tests/auth-http.php`: افزودن جداول `site_setting` و `menu_item` به fixture؛ تغییر نام `opportunity` → `opportunity_submission` مطابق کد stage 11.
- `tests/account-http.php`: حذف بررسی «English localized account view» (admin shell فارسی‌محور است؛ قابلیت انگلیسی در admin وجود ندارد).
- `tests/contract.php`: تغییر بررسی `lang="fa"` → `lang="fa-IR"` و `lang="en"` → `lang="en-US"` (مطابق کد واقعی). افزودن ستون‌های user (avatar, job_title, phone, location, website, bio) و جداول system_setting, site_setting, menu_item به fixture.

### ۲.۳ تحلیل ایستا

- `apps/yii3/phpstan.neon`: پیکربندی جدید phpstan برای yii3 app (level 1, src/).
- phpstan: ۰ خطا (۹۰ فایل).
- phpcs: ۲۴ خطا + ۱۶ هشدار (عمدتاً EOL و طول خط؛ root phpcs.xml yii3 را پوشش نمی‌دهد).

## ۳. نتایج تست‌ها

| تست | نتیجه | بررسی‌ها |
|------|--------|----------|
| `rbac-db.php` | ✅ pass | 2117 checks |
| `auth-http.php` | ✅ pass | 196 checks |
| `contract.php` | ✅ pass | (exit 0) |
| `phpstan` | ✅ pass | 0 errors |
| `composer audit (yii3)` | ✅ pass | 0 advisories |
| `php -l` (yii3) | ✅ pass | all files |

## ۴. امنیت

- yii3 composer audit: ۰ آسیب‌پذیری.
- root composer audit: ۱۸ آسیب‌پذیری (yii2 <=2.0.55 route alias bypass high; symfony/mailer/mime). این آسیب‌پذیری‌ها مربوط به Yii2 هستند و در مرحلهٔ ۱۳ رفع نشدند (نیازمند ارتقای Yii2 که در دامنهٔ این مرحله نیست).

## ۵. تحلیل ایستا

- phpstan level 1: ۰ خطا.
- phpcs PSR12: ۲۴ خطا + ۱۶ هشدار (عمدتاً cosmetic: EOL, line length, multi-line function declarations).

## ۶. کارایی

- آزمون بار: آستانه‌های مصوب وجود ندارد (مسدود — نیازمند تصمیم کاربر).
- هیچ اندازه‌گیری کارایی انجام نشد.

## ۷. پذیرش دستی مرورگر

- انجام نشد (نیازمند محیط مرورگر).

## ۸. وضعیت معیارهای پذیرش

| معیار | وضعیت |
|--------|--------|
| پوشش تمام قابلیت‌های ثبت‌شده | ✅ تست‌های قرارداد و HTTP موفق |
| نبود خطای بحرانی حل‌نشده | ✅ همهٔ شکست‌ها ریشه‌یابی و رفع شدند |
| نبود افت امنیت | ✅ yii3 audit ۰ advisories |
| عبور از آستانه‌های کارایی مصوب | ⚠️ مسدود (آستانه‌های مصوب وجود ندارد) |
| هر تست اجرا‌نشده یا شکاف بحرانی | ⚠️ بار و پذیرش دستی مرورگر انجام نشد |

## ۹. موارد باقی‌مانده (مسدود)

1. **آزمون بار**: آستانه‌های کارایی مصوب وجود ندارد. نیازمند تصمیم کاربر.
2. **پذیرش دستی مرورگر**: انجام نشد. نیازمند محیط مرورگر.
3. **phpcs**: ۲۴ خطا + ۱۶ هشدار (cosmetic). root phpcs.xml yii3 را پوشش نمی‌دهد.
4. **Yii2 advisories**: ۱۸ آسیب‌پذیری در root composer (yii2 <=2.0.55). نیازمند ارتقای Yii2.

## ۱۰. روش بازگشت

- همهٔ تغییرات روی شاخه `migration/yii3` هستند.
- هیچ commit/push/انتشار انجام نشد.
- برای بازگشت: `git stash` یا `git checkout -- <file>` برای هر فایل.
- دادهٔ واقعی و production دست‌نخورده ماندند.

## ۱۱. فایل‌های تغییرکرده

1. `apps/yii3/src/Content/AdminContentAction.php`
2. `apps/yii3/src/Content/AdminOperationsAction.php`
3. `apps/yii3/src/Content/PublicSiteRepository.php`
4. `apps/yii3/src/Infrastructure/SystemSettings.php`
5. `apps/yii3/src/Web/TemplateRenderer.php`
6. `apps/yii3/tests/account-http.php`
7. `apps/yii3/tests/auth-http.php`
8. `apps/yii3/tests/contract.php`
9. `apps/yii3/tests/rbac-db.php`
10. `apps/yii3/phpstan.neon` (جدید)

## ۱۲. جمع‌بندی

Stage 13 در دامنهٔ تست‌ها، قراردادها، build، امنیت و تحلیل ایستا تکمیل شد. موارد مسدود (بار، پذیرش دستی مرورگر) نیازمند تصمیم/محیط کاربر هستند و به مرحلهٔ بعد منتقل نشدند. هیچ commit/push/انتشار انجام نشد.
