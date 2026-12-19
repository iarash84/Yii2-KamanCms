<?php

declare(strict_types=1);

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$escape = $e;
require __DIR__ . '/_shell-open.php';
?>
    <?php foreach (($flashMessages ?? []) as $flash): ?>
        <div class="d-alert alert-<?= $e((string) ($flash['type'] ?? 'info')) ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $e((string) ($flash['message'] ?? '')) ?></div>
    <?php endforeach; ?>

    <div class="page-header page-header-actions">
        <div><h1><?= $e((string) $title) ?></h1></div>
        <?php if (!empty($create)): ?>
            <a class="btn btn-primary" href="<?= $e((string) $create['url']) ?>"><?= $e((string) $create['label']) ?></a>
        <?php endif; ?>
    </div>

    <?php if (!empty($search)): ?>
        <form method="get" action="<?= $e((string) $search['action']) ?>" class="admin-search">
            <?php foreach ($search['fields'] as $field): ?>
                <label for="<?= $e((string) $field['name']) ?>"><?= $e($escape((string) ($field['label'] ?? ''))) ?></label>
                <input id="<?= $e((string) $field['name']) ?>" name="<?= $e((string) $field['name']) ?>" value="<?= $e((string) $field['value']) ?>">
            <?php endforeach; ?>
            <button type="submit"><?= $e((string) ($search['submit'] ?? '')) ?></button>
        </form>
    <?php endif; ?>

    <?php if (!empty($inlineFormHtml)): ?>
        <div class="category-create-inline"><?= $inlineFormHtml ?></div>
    <?php endif; ?>

    <table class="table admin-table">
        <thead>
        <tr>
            <?php foreach ($columns as $columnIndex => $column): ?>
                <?php $sortField = (string) ($sortFields[$columnIndex] ?? ''); ?>
                <th><?php if ($sortField !== ''): ?>
                    <?php $query = is_array($sortQuery ?? null) ? $sortQuery : []; unset($query['page']); $currentSort = is_string($query['sort'] ?? null) ? $query['sort'] : ''; $nextSort = $currentSort === $sortField ? '-' . $sortField : $sortField; ?>
                    <a href="?<?= $e(http_build_query(array_merge($query, ['sort' => $nextSort]))) ?>"><?= $e((string) $column) ?></a>
                <?php else: ?><?= $e((string) $column) ?><?php endif; ?></th>
            <?php endforeach; ?>
            <th><?= $e((string) ($updateLabel ?? 'Update')) ?></th>
        </tr>
        </thead>
        <tbody<?php if (!empty($sorter)): ?> <?= $e((string) $sorter['attr']) ?>="1" data-save-url="<?= $e((string) $sorter['url']) ?>" data-csrf-param="_csrf" data-csrf-token="<?= $e((string) $csrfToken) ?>"<?php endif; ?>>
        <?php foreach ($items as $item): ?>
            <tr <?php if (!empty($sorter)): ?><?= $e((string) $sorter['itemAttr']) ?>="<?= (int) $item['id'] ?>"<?php endif; ?>>
                <?php foreach ($item['cells'] as $cell): ?>
                    <td><?= $cell ?></td>
                <?php endforeach; ?>
                <td class="admin-table-actions">
                    <?php if (!empty($item['viewUrl'])): ?>
                        <a href="<?= $e((string) $item['viewUrl']) ?>" aria-label="<?= $e((string) ($viewLabel ?? 'View')) ?>"><?= $e((string) ($viewLabel ?? 'View')) ?></a>
                    <?php endif; ?>
                    <a href="/admin/<?= $e((string) $controller) ?>/update?id=<?= (int) $item['id'] ?>" aria-label="<?= $e((string) ($updateLabel ?? 'Update')) ?>"><?= $e((string) ($updateLabel ?? 'Update')) ?></a>
                    <a class="admin-action-delete" data-method="post" data-confirm="<?= $e((string) ($confirmDelete ?? '')) ?>" href="/admin/<?= $e((string) $controller) ?>/delete?id=<?= (int) $item['id'] ?>" aria-label="<?= $e((string) ($deleteLabel ?? 'Delete')) ?>"><?= $e((string) ($deleteLabel ?? 'Delete')) ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (!empty($pagination) && $pagination['pageCount'] > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php for ($page = 1; $page <= (int) $pagination['pageCount']; $page++): ?>
                <a href="?<?= $e(http_build_query(array_merge($pagination['query'], ['page' => $page]))) ?>"><?= $page ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php require __DIR__ . '/_shell-close.php'; ?>
