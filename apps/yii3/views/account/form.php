<?php

declare(strict_types=1);

use Kaman\Yii3\Web\AvatarStorage;

$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$labels = [
    'id' => ['ID', 'شناسه'], 'username' => ['Username', 'نام کاربری'], 'full_name' => ['Full name', 'نام کامل'],
    'email' => ['Email', 'ایمیل'], 'password' => ['Password', 'رمز عبور'],
    'role' => ['Role', 'نقش'], 'status' => ['Status', 'وضعیت'], 'job_title' => ['Job title', 'عنوان شغلی'],
    'phone' => ['Phone number', 'شماره تلفن'], 'location' => ['Location', 'موقعیت'],
    'website' => ['Website', 'وب‌سایت'], 'bio' => ['Biography', 'زندگی‌نامه'],
    'oldPassword' => ['Old password', 'رمز عبور فعلی'], 'newPassword' => ['New password', 'رمز عبور جدید'],
    'repeatPassword' => ['Repeat password', 'تکرار رمز عبور'],
];
$t = static fn(string $en, string $fa): string => $language === 'fa' ? $fa : $en;
$label = static fn(string $name): string => $labels[$name][$language === 'fa' ? 1 : 0] ?? $name;
if ($language === 'fa' && $error !== '') {
    $translations = [
        'Invalid email.' => 'ایمیل معتبر نیست.', 'Invalid phone number.' => 'شماره تلفن معتبر نیست.',
        'Invalid website.' => 'وب‌سایت معتبر نیست.', 'Invalid role.' => 'نقش معتبر نیست.',
        'Invalid status.' => 'وضعیت معتبر نیست.', 'Invalid username.' => 'نام کاربری معتبر نیست.',
        'Invalid search filter.' => 'فیلتر جستجو معتبر نیست.', 'Invalid form data.' => 'اطلاعات فرم معتبر نیست.',
        'Old password is wrong.' => 'رمز عبور فعلی نادرست است.',
        'File upload failed.' => 'بارگذاری تصویر ناموفق بود.',
        'PNG, JPG or WebP up to 2 MB.' => 'تصویر باید PNG، JPG یا WebP و حداکثر ۲ مگابایت باشد.',
        'Invalid profile photo.' => 'تصویر پروفایل معتبر نیست.',
        'Invalid removeAvatar.' => 'گزینه حذف تصویر معتبر نیست.',
        'Passwords must match and differ from the old password.' => 'رمزهای عبور باید یکسان و با رمز فعلی متفاوت باشند.',
        'Password must contain 12–72 characters, lowercase, uppercase, a number and a symbol.' => 'رمز عبور باید ۱۲ تا ۷۲ نویسه و شامل حروف کوچک و بزرگ، عدد و نماد باشد.',
        'The last super administrator cannot be removed or demoted.' => 'حذف یا تنزل نقش آخرین مدیر ارشد ممکن نیست.',
    ];
    foreach ($labels as $key => $texts) {
        $translations[$key . ' is required.'] = $texts[1] . ' الزامی است.';
        $translations[$key . ' is too long.'] = $texts[1] . ' بیش از حد طولانی است.';
        $translations[$key . ' has already been taken.'] = $texts[1] . ' قبلاً استفاده شده است.';
        $translations['Invalid ' . $key . '.'] ??= $texts[1] . ' معتبر نیست.';
    }
    $error = $translations[$error] ?? 'اطلاعات واردشده یا تصویر پروفایل معتبر نیست. لطفاً فرم را بررسی کنید.';
}
$account = str_starts_with($operation, 'account-');
$log = $operation === 'account-log';
$photo = in_array($operation, ['account-create', 'account-profile', 'account-update'], true);
?>
<?php if ($account): ?>
<nav aria-label="<?= $escape($t('Account navigation', 'راهبری حساب')) ?>">
    <a href="/admin/user/profile?language=<?= $escape($language) ?>"><?= $t('Profile', 'پروفایل') ?></a>
    <a href="/admin/user/change?language=<?= $escape($language) ?>"><?= $t('Change password', 'تغییر رمز عبور') ?></a>
    <a href="/admin/user/index?language=<?= $escape($language) ?>"><?= $t('User management', 'مدیریت کاربران') ?></a>
    <a href="/admin/user/log?language=<?= $escape($language) ?>"><?= $t('Login attempts', 'تلاش‌های ورود') ?></a>
</nav>
<?php endif ?>
<?php if ($error !== ''): ?>
<p id="account-errors" role="alert"><?= $escape($error) ?></p>
<?php endif ?>
<?php if (!$log): ?>
<form method="post" enctype="multipart/form-data"<?= $error !== '' ? ' aria-describedby="account-errors"' : '' ?>>
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <?php foreach ($fields as $scope => $names): ?>
        <?php foreach ($names as $name):
            $type = str_contains(strtolower($name), 'password') ? 'password' : ($name === 'email' ? 'email' : 'text');
            $value = $type === 'password' ? '' : ($values[$name] ?? ($name === 'role' ? 'editor' : ($name === 'status' ? '10' : '')));
            $field = $scope . '[' . $name . ']';
        ?>
        <div class="form-group">
            <label for="account-<?= $escape($name) ?>"><?= $escape($label($name)) ?></label>
            <?php if ($name === 'role' || $name === 'status'): ?>
            <select id="account-<?= $escape($name) ?>" name="<?= $escape($field) ?>">
                <?php foreach ($name === 'role' ? ['editor' => $t('Editor', 'ویرایشگر'), 'admin' => $t('Admin', 'مدیر'), 'superAdmin' => $t('Super administrator', 'مدیر ارشد')] : ['10' => $t('Active', 'فعال'), '0' => $t('Inactive', 'غیرفعال')] as $option => $text): ?>
                <option value="<?= $escape($option) ?>"<?= (string) $option === (string) $value ? ' selected' : '' ?>><?= $escape($text) ?></option>
                <?php endforeach ?>
            </select>
            <?php elseif ($name === 'bio'): ?>
            <textarea id="account-bio" name="<?= $escape($field) ?>" rows="4" maxlength="1000"><?= $escape($value) ?></textarea>
            <?php else: ?>
            <input id="account-<?= $escape($name) ?>" name="<?= $escape($field) ?>" type="<?= $escape($type) ?>" value="<?= $escape($value) ?>"<?= $type === 'password' ? ' autocomplete="new-password"' : '' ?>>
            <?php endif ?>
        </div>
        <?php endforeach ?>
        <?php if ($photo): ?>
        <fieldset>
            <legend><?= $t('Profile photo', 'تصویر پروفایل') ?></legend>
            <?php if (AvatarStorage::validPath($values['avatar'] ?? null)): ?>
            <img src="/<?= $escape($values['avatar']) ?>" alt="<?= $escape($values['full_name'] ?? '') ?>" width="96" height="96">
            <?php endif ?>
            <label for="account-avatar"><?= $t('PNG, JPG or WebP up to 2 MB.', 'PNG، JPG یا WebP تا ۲ مگابایت.') ?></label>
            <input id="account-avatar" type="file" name="<?= $escape($scope) ?>[avatarFile]" accept="image/png,image/jpeg,image/webp">
            <?php if ($operation !== 'account-create'): ?>
            <label><input type="checkbox" name="<?= $escape($scope) ?>[removeAvatar]" value="1"<?= !empty($values['removeAvatar']) ? ' checked' : '' ?>><?= $t('Remove current photo', 'حذف تصویر فعلی') ?></label>
            <?php endif ?>
        </fieldset>
        <?php endif ?>
    <?php endforeach ?>
    <button type="submit"><?= $t('Save', 'ذخیره') ?></button>
</form>
<?php endif ?>
<?php if ($log && $listing !== null): ?>
<h2><?= $t('Login attempts', 'تلاش‌های ورود') ?></h2>
<table><thead><tr><?php foreach ([$t('Username', 'نام کاربری'), $t('Success', 'موفق'), $t('IP', 'نشانی IP'), $t('User agent', 'مرورگر'), $t('Timestamp', 'زمان')] as $heading): ?><th scope="col"><?= $escape($heading) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($listing['rows'] as $row): ?>
<tr><?php foreach ($row as $value): ?><td><?= $escape($value) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table>
<nav aria-label="<?= $escape($t('Pagination', 'صفحه‌بندی')) ?>">
<?php for ($page = max(1, $listing['page'] - 1); $page <= min((int) ceil($listing['total'] / 20), $listing['page'] + 1); ++$page): ?>
<a href="/admin/user/log?page=<?= $page ?>&language=<?= $escape($language) ?>"><?= $page ?></a>
<?php endfor ?>
</nav>
<?php elseif ($listing !== null): ?>
<section aria-label="<?= $escape($t('Users', 'کاربران')) ?>">
<h2><?= $t('Users', 'کاربران') ?></h2>
<form method="get">
    <input type="hidden" name="language" value="<?= $escape($language) ?>">
    <?php foreach (['id', 'username', 'full_name', 'email', 'job_title', 'status'] as $name): ?>
    <label><?= $escape($label($name)) ?><input name="UserSearch[<?= $escape($name) ?>]" value="<?= $escape(is_string($query['UserSearch'][$name] ?? null) ? $query['UserSearch'][$name] : '') ?>"></label>
    <?php endforeach ?>
    <button type="submit"><?= $t('Search', 'جستجو') ?></button>
</form>
<p><?= $t('Total', 'تعداد') ?>: <?= $escape($listing['total']) ?></p>
<table>
<caption><?= $t('User accounts', 'حساب‌های کاربری') ?></caption>
<thead><tr><?php foreach (['id', 'username', 'full_name', 'email', 'job_title', 'role', 'status'] as $name): ?><th scope="col"><?= $escape($label($name)) ?></th><?php endforeach ?><th scope="col"><?= $t('Actions', 'عملیات') ?></th></tr></thead>
<tbody>
<?php foreach ($listing['rows'] as $row): ?>
<tr><?php foreach (['id', 'username', 'full_name', 'email', 'job_title', 'role', 'status'] as $name): ?><td><?= $escape($row[$name] ?? '') ?></td><?php endforeach ?>
<td><a href="/admin/user/update?id=<?= $escape($row['id']) ?>&language=<?= $escape($language) ?>"><?= $t('Update', 'ویرایش') ?></a>
<form method="post" action="/admin/user/delete?id=<?= $escape($row['id']) ?>"><button type="submit" name="_csrf" value="<?= $escape($csrf) ?>"><?= $t('Delete', 'حذف') ?></button></form></td></tr>
<?php endforeach ?>
</tbody></table>
<nav aria-label="<?= $escape($t('Pagination', 'صفحه‌بندی')) ?>">
<?php foreach ([-1 => $t('Previous', 'قبلی'), 1 => $t('Next', 'بعدی')] as $delta => $text):
    $page = $listing['page'] + $delta;
    if ($page < 1 || $page > max(1, (int) ceil($listing['total'] / 20))) { continue; }
    $url = '/admin/user/index?' . http_build_query(array_replace($query, ['page' => $page]));
?><a href="<?= $escape($url) ?>"><?= $escape($text) ?></a><?php endforeach ?>
</nav>
</section>
<?php endif ?>
