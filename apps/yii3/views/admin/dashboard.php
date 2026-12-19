<?php

declare(strict_types=1);

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$formatDate = static function (mixed $value): string {
    if ($value === null || $value === '') {
        return '';
    }
    $timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
    return $timestamp === false ? '' : gmdate('Y/m/d H:i', $timestamp);
};
$widgetLabels = is_array($widgetLabels ?? null) ? $widgetLabels : [];
$metricMeta = is_array($metricMeta ?? null) ? $metricMeta : [];
$quickLinkMeta = is_array($quickLinkMeta ?? null) ? $quickLinkMeta : [];
require __DIR__ . '/_shell-open.php';
?>
<div class="page-header page-header-actions">
    <div>
        <p class="text-overline"><?= $e((string) ($labels['Admin panel'] ?? 'پنل مدیریت')) ?></p>
        <h1><?= $e((string) $title) ?></h1>
    </div>
</div>
<?php foreach (($flashMessages ?? []) as $flash): ?>
    <div class="d-alert alert-<?= $e((string) ($flash['type'] ?? 'info')) ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $e((string) ($flash['message'] ?? '')) ?></div>
<?php endforeach; ?>

<section class="card dashboard-customizer">
    <div>
        <strong>شخصی‌سازی پیشخوان</strong>
        <p class="text-muted">ابزارک‌ها را برای تغییر ترتیب جابه‌جا کنید یا نمایش آن‌ها را فعال و غیرفعال کنید.</p>
    </div>
    <button type="button" class="btn btn-secondary" data-dashboard-customize>شخصی‌سازی</button>
    <div class="dashboard-widget-picker" data-dashboard-picker hidden></div>
</section>

<div class="dashboard-widgets" data-dashboard-widgets data-save-url="/admin/dashboard/layout" data-csrf-param="_csrf" data-csrf-token="<?= $e((string) $csrfToken) ?>" data-collapse-label="کوچک‌کردن ابزارک" data-expand-label="بازکردن ابزارک" data-layout="<?= $e(json_encode($layout, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
<?php foreach ($layout['order'] ?? [] as $widget): ?>
    <?php if ($widget === 'analytics' && empty($analyticsAvailable)) { continue; } ?>
    <?php $widgetHidden = in_array($widget, $layout['hidden'] ?? [], true); ?>
    <?php $widgetLabel = (string) ($widgetLabels[$widget] ?? $widget); ?>
    <section class="dashboard-widget" data-widget="<?= $e((string) $widget) ?>" data-title="<?= $e($widgetLabel) ?>" draggable="true"<?= $widgetHidden ? ' hidden' : '' ?>>
        <div class="dashboard-section-title"><h2><?= $e($widgetLabel) ?></h2></div>
        <?php if ($widget === 'metrics'): ?>
            <div class="metric-grid">
                <?php foreach (['posts', 'samples', 'contacts', 'orders', 'opportunities', 'pages', 'media', 'faqs', 'users'] as $key): ?>
                    <?php if (!array_key_exists($key, $counts) || $counts[$key] === null) { continue; } ?>
                    <?php [$label, $href] = $metricMeta[$key] ?? [$key, '#']; ?>
                    <a class="metric-card" href="<?= $e((string) $href) ?>" data-metric="<?= $e($key) ?>">
                        <strong class="metric-value"><?= $e((string) $counts[$key]) ?></strong>
                        <span class="metric-label"><?= $e((string) $label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php elseif ($widget === 'analytics'): ?>
            <p class="analytics-status"><?= $counts['contacts'] !== null ? 'موجود' : 'ناموجود' ?></p>
        <?php elseif ($widget === 'quick_actions'): ?>
            <div class="action-row quick-action-tiles">
                <?php foreach (($quickLinkPermissions ?? []) as $link => $allowed): ?>
                    <?php if (!$allowed) { continue; } ?>
                    <?php $selected = in_array($link, $layout['quick_links'] ?? [], true); ?>
                    <?php [$label, $href] = $quickLinkMeta[$link] ?? [$link, '#']; ?>
                    <a class="btn btn-secondary<?= $selected ? '' : ' is-hidden' ?>" data-quick-action="<?= $e((string) $link) ?>" href="<?= $e((string) $href) ?>"<?= $selected ? '' : ' hidden' ?>><?= $e((string) $label) ?></a>
                <?php endforeach; ?>
            </div>
            <details class="quick-link-customizer"><summary>شخصی‌سازی</summary><div class="quick-link-picker">
                <?php foreach (($quickLinkPermissions ?? []) as $link => $allowed): ?>
                    <?php if (!$allowed) { continue; } ?>
                    <?php $selected = in_array($link, $layout['quick_links'] ?? [], true); ?>
                    <?php [$label] = $quickLinkMeta[$link] ?? [$link, '#']; ?>
                    <label><input type="checkbox" data-quick-link="<?= $e((string) $link) ?>"<?= $selected ? ' checked' : '' ?>><?= $e((string) $label) ?></label>
                <?php endforeach; ?>
            </div></details>
        <?php elseif ($widget === 'recent_activity'): ?>
            <ul class="latest-posts">
                <?php foreach ($latestPosts as $post): ?>
                    <li data-post-id="<?= (int) $post['id'] ?>"><?= $e((string) $post['title']) ?> — <?= $e((string) ($post['category_title'] ?? '')) ?> — <?= $e((string) ($post['username'] ?? '')) ?> — <?= $e($formatDate($post['created_at'])) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($latestContacts !== []): ?>
                <ul class="latest-contacts">
                    <?php foreach ($latestContacts as $contact): ?>
                        <li data-contact-id="<?= (int) $contact['id'] ?>"><?= $e((string) $contact['name']) ?> — <?= $e((string) $contact['email']) ?> — <?= $e((string) ($contact['subject'] ?? '')) ?> — <?= $e($formatDate($contact['created_at'])) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php elseif ($widget === 'system_status'): ?>
            <ul class="system-status">
                <li data-status="maintenance"><?= $systemStatus['maintenance'] ? 'فعال' : 'غیرفعال' ?></li>
                <li data-status="calendar"><?= $e((string) $systemStatus['calendar']) ?></li>
                <li data-status="environment"><?= $e((string) $systemStatus['environment']) ?></li>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/_shell-close.php'; ?>
