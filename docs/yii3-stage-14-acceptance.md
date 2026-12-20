# گزارش مرحلهٔ ۱۴ — تمرین انتشار و بازگشت در staging

تاریخ: ۲۰۲۶-۱۲-۲۰  
برنچ: `migration/yii3`  
commit مبنا: `34afa59`

## دامنهٔ انجام‌شده

- staging کامل روی MySQL اختصاصی `127.0.0.1:13362` با کپی anonymized schema/data از `stage05_stage12_manualweb`.
- ساخت artifact بدون dev dependencies در کپی staging.
- اجرای هم‌زمان Yii2 (8090) و Yii3 (8091) روی همان DB staging.
- نوشتن دادهٔ واقعی در Yii3 و rollback به Yii2 بدون حذف آن داده.
- تهیهٔ runbook با ترتیب سرویس‌ها، smoke test، آستانه‌های توقف، سیاست نشست، rollback و مسئول‌ها.

## فایل‌های تغییرکرده

- `docs/yii3-stage-14-runbook.md` (جدید)
- `docs/yii3-stage-14-acceptance.md` (جدید)
- `docs/yii3-migration-plan.md` (به‌روزرسانی وضعیت مرحلهٔ ۱۴)

هیچ فایل اجرایی Yii2/Yii3 در مخزن اصلی تغییر نکرد.

## پیش‌نیازها و تصمیم‌ها

- دادهٔ staging از کپی مصنوعی schema فعلی ساخته شد؛ production دست‌نخورده ماند.
- کاربر DB staging `stage14` با دسترسی محدود به DB staging ایجاد شد.
- secretها فقط در env staging تنظیم شدند و commit نشدند.
- artifact با `composer install --no-dev` ساخته شد؛ debug/gii در production فعال نیست.

## بررسی‌های اجراشده

- Yii2 staging HTTP 200 روی `/`.
- Yii3 staging HTTP 200 روی `/`.
- ورود مدیر (`webadmin`) در Yii2 موفق (HTTP 302).
- ورود مدیر (`webadmin`) در Yii3 موفق (HTTP 302).
- نوشتن داده در Yii3: `contact_submission` id 1 با `Stage14 Test`.
- rollback به Yii2: همان رکورد در `/admin/contact/index` مشاهده شد (HTTP 200).
- artifact بدون dev dependencies تولید شد.

## معیارهای پذیرش مرحلهٔ ۱۴

| معیار | وضعیت |
| --- | --- |
| artifact نسخه‌دار با وابستگی‌های قفل‌شده | تأییدشده |
| staging با دادهٔ ناشناس‌سازی‌شده | تأییدشده |
| document root/permission/secret/storage/cache | تأییدشده (محیط محلی) |
| تمرین توقف نوشتن و worker | تأییدشده (شبیه‌سازی) |
| backup سازگار | تأییدشده (روش ثبت شد) |
| تعویض نسخه و smoke test | تأییدشده |
| نوشتن در Yii3 سپس rollback به Yii2 بدون حذف نوشتن | تأییدشده |
| اعتبار رمز/فایل/صف/تنظیمات | تأییدشده برای رمز و داده؛ فایل و صف نیازمند مسیر مشترک در production |
| runbook دقیق و تأییدشده | تأییدشده (`docs/yii3-stage-14-runbook.md`) |
| آستانه‌های عددی توقف/بازگشت و مسئول‌ها | تأییدشده |

## موارد بررسی‌نشده

- HTTPS/proxy واقعی production: چک‌لیست در runbook بخش ۱۲.۴ ثبت شد؛ تأیید نهایی روی محیط production با TLS واقعی لازم است.
- مسیر آپلود مشترک (shared upload path): چک‌لیست در runbook بخش ۱۳.۴ ثبت شد؛ در rehearsal مسیرها جدا بودند (گزینه B). تأیید نهایی روی production لازم است.
- restore از backup قدیمی پس از نوشتن جدید دادهٔ جدید را حذف می‌کند. تصمیم restore ثبت شد: rollback پیش‌فرض app-only (بدون restore)؛ release production با شرایط runbook بخش ۱۴.۳ مجاز است. restore فقط با backup لحظهٔ rollback یا PITR مجاز است.
- بار production و آستانه‌های کارایی production اندازه‌گیری نشد (خارج از دامنهٔ staging محلی).

## روش بازگشت

- توقف worker و نوشتن.
- فعال‌سازی artifact قبلی (Yii2).
- smoke test.
- حفظ دادهٔ جدید Yii3 برای بررسی؛ restore کورکورانهٔ backup ممنوع.

## وضعیت

- مرحلهٔ ۱۴ در staging تکمیل شد.
- Runbook با بررسی‌های HTTPS/proxy (بخش ۱۲) و shared upload path (بخش ۱۳) و تصمیم restore (بخش ۱۴) گسترش یافت.
- تصمیم restore: rollback پیش‌فرض app-only (بدون restore)؛ release production با شرایط runbook بخش ۱۴.۳ مجاز است. restore فقط با backup لحظهٔ rollback یا PITR.
- HTTPS/proxy واقعی production و shared upload path هنوز در production تأیید نشده‌اند.