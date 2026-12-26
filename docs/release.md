# راهنمای انتشار

## گردش کار خودکار

فایل [`.github/workflows/release.yml`](../.github/workflows/release.yml) با push تگ‌های `v*.*.*` اجرا می‌شود. ابتدا تگ اعتبارسنجی می‌شود، سپس CI کامل (کیفیت، تست‌ها، build و بررسی CSS) اجرا می‌شود و در صورت موفقیت:

- آرشیو نصب‌پذیر `Yii2-KamanCms-<version>.zip` و `Yii2-KamanCms-<version>.tar.gz` همراه `SHA256SUMS` به GitHub Release منتشر می‌شود. ساختار آرشیو شامل برنامهٔ `apps/yii3` با vendor نصب‌شده و CSS ساخته‌شده است و `apps/yii3/tests`، runtime و storage را ندارد.
- image کانتینر در GHCR با تگ‌های semver منتشر می‌شود. Document Root کانتینر `apps/yii3/public` است و از `docker/apache-vhost.conf` و `Containerfile` استفاده می‌کند.

## انتشار دستی

```powershell
composer install --working-dir=apps/yii3 --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
```

برای ساخت image:

```powershell
docker build -f Containerfile -t yii2-kamancms:local .
docker run --name yii2-kamancms -p 8080:80 `
  -v yii2-kamancms-storage:/var/www/html/apps/yii3/storage `
  -v yii2-kamancms-upload:/var/www/html/apps/yii3/public/upload `
  ghcr.io/iarash84/yii2-kamancms:latest
```

## پیش‌نیازهای مخزن و دسترسی

- `quality` و `project-release` به GitHub Actions و MySQL service روی پورت `13362` نیاز دارند.
- انتشار image به `packages: write` و دسترسی مناسب به GHCR نیاز دارد. برای repositoryهای خصوصی، visibility بسته GHCR را نیز متناسب با روش استقرار تنظیم کنید.
- تگ منتشرشده را جابه‌جا یا دوباره استفاده نکنید. برای هر تغییر نسخه، یک شماره نسخه جدید بسازید تا Releaseها و imageها قابل ردیابی باقی بمانند.
- عملیات انتشار تگ، GitHub Release و registry فقط با مجوز صریح انجام می‌شود؛ این سند به‌تنهایی مجوز انتشار نیست.
