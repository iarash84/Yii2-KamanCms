# راهنمای افزودن Feature جدید

این راهنما مسیر پیشنهادی افزودن یک قابلیت جدید به KamanCMS را بر اساس ساختار Yii3 توضیح می‌دهد.

## 1. از تعریف مسئله شروع کنید

پیش از کدنویسی مشخص کنید: قابلیت برای سایت عمومی است یا پنل مدیریت یا هر دو؛ چه permissionهایی لازم است؛ چه داده‌ای ذخیره یا تغییر می‌کند؛ آیا فایل، اعلان، cache، ترجمه یا audit درگیر است؛ و رفتار موفقیت، خطا و دسترسی غیرمجاز چیست. سپس routeها، actionها، viewها و migrationهای مشابه را در `apps/yii3` جست‌وجو کنید.

## 2. محل تغییر در هر لایه

| نیاز | محل معمول |
| --- | --- |
| جدول، ستون، index یا foreign key | `apps/yii3/src/Console/Migrations` (نسخهٔ جدید با نام timestamp؛ نسخه‌های تاریخی را تغییر ندهید) |
| دسترسی به داده و repository | `apps/yii3/src/Content` یا `src/Infrastructure` با `ConnectionInterface` |
| فرم و validation ورودی | Form Model نزدیک به feature در `apps/yii3/src/Content` یا `src/Web` |
| عملیات چندمرحله‌ای | service موجود در `src/Content`، `src/Web`، `src/Infrastructure` یا `src/Console` |
| صفحه عمومی | action عمومی در `src/Content` و view در `apps/yii3/views` |
| پنل مدیریت | action مدیریتی در `src/Content` و view در `apps/yii3/views/admin` |
| مسیر و میان‌افزار | `apps/yii3/config/di-web.php` |
| permission و کنترل admin | RBAC در `apps/yii3/src/Rbac` و `config/di-web.php` |
| متن رابط | `apps/yii3/messages/<locale>` |
| CSS و component UI | `apps/yii3/public/assets/copied/css/src/app.css` و `design-system.css` |
| رفتار تعاملی browser | `apps/yii3/public/js` |
| تست | `apps/yii3/tests` (اسکریپت standalone PHP و ثبت در `run-all.php`) |
| راهنمای استفاده/نگهداری | `docs` و در صورت نیاز `README.md` |

## 3. ترتیب پیشنهادی پیاده‌سازی

### داده و migration

Migration جدید با نگهداری داده‌های موجود ایجاد کنید، نام‌ها را `snake_case` بگذارید و constraintها و indexها را صریح تعریف کنید. اگر داده‌ای اضافه می‌شود، مقدار پیش‌فرض سازگار با ردیف‌های قدیمی داشته باشد و هیچ ستون یا داده‌ای حذف نشود مگر در تغییر مستقل با مجوز.

```powershell
php apps/yii3/yii migrate --interactive=0
php apps/yii3/yii migrate/history
```

### Service و validation

ورودی فرم را در Form Model یا سرویس مربوط اعتبارسنجی کنید. برای نوشتن‌های سازگار با schema قدیمی از `DataCompatibility` استفاده کنید. برای عملیات چندمرحله‌ای یا حساس، exception کنترل‌شده یا نتیجهٔ مشخص برگردانید و خطاها را log کنید.

### Routing و authorization

route جدید را در `config/di-web.php` ثبت کنید. مسیرهای مدیریتی به‌صورت پیش‌فرض محافظت‌شده‌اند؛ برای مسیر عمومی جدید استثنای صریح و permission مناسب تعریف کنید. عملیات تغییردهنده را با POST و CSRF انجام دهید و method را بررسی کنید.

### View و asset

viewهای عمومی را در `apps/yii3/views` و viewهای مدیریتی را در `apps/yii3/views/admin` قرار دهید. خروجی داده را encode کنید و HTML مجاز را با `PublicHtml` پاک‌سازی کنید. متن‌ها را با کلیدهای ترجمه در `messages` بنویسید. CSS را با tokenها و componentهای موجود توسعه دهید و JavaScript را در `apps/yii3/public/js` اضافه کنید. پس از تغییر CSS، `npm run build` را اجرا کنید.

### ترجمه

پیام‌های جدید را در فایل‌های زبان پشتیبانی‌شده اضافه کنید. برای محتوای قابل ویرایش چندزبانه از `content_translation` استفاده کنید و ساختار ذخیره‌سازی جداگانه نسازید مگر نیاز مستند داشته باشد.

## 4. تست Feature

حداقل این موارد را اضافه یا بررسی کنید:

- validation داده و حالت‌های مرزی
- دسترسی مهمان، کاربر بدون permission و نقش‌های مجاز
- CSRF و method نادرست
- موفقیت، redirect و اثر دیتابیس/فایل
- خطای دیتابیس و پیام کاربرپسند
- ترجمه، RTL/LTR و موبایل
- سازگاری با داده‌های قدیمی و ارتقای نصب موجود

تست‌های ایزوله را در `apps/yii3/tests/run-all.php` ثبت کنید و مجموعه را با `php apps/yii3/tests/run-all.php` اجرا کنید. جزئیات محیط تست در [راهنمای تست](testing.md) است.

## 5. چک‌لیست Pull Request

- [ ] تغییر محدود به Feature است و فایل‌های نامرتبط تغییر نکرده‌اند.
- [ ] migration جدید برگشت‌پذیر و سازگار با داده موجود است (بدون حذف ستون/داده).
- [ ] route مدیریتی permission مناسب دارد و mutationها POST/CSRF دارند.
- [ ] متن‌های رابط ترجمه شده‌اند.
- [ ] تست‌های مرتبط اضافه و همهٔ تست‌ها سبزند.
- [ ] `php-lint`، `phpstan`، `phpcs` و `composer audit` اجرا شده‌اند.
- [ ] در صورت تغییر CSS، `npm run build` و بررسی diff خروجی انجام شده است.
- [ ] اثر تغییر بر امنیت، نسخه‌های قبلی و روش rollback در توضیح PR نوشته شده است.
