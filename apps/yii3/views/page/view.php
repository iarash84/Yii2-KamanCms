<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<article>
    <?php if (($page['summary'] ?? '') !== ''): ?>
        <p class="summary"><?= $escape((string) $page['summary']) ?></p>
    <?php endif; ?>
    <div class="page-content"><?= nl2br($escape((string) ($page['content'] ?? ''))) ?></div>
    <?php if (is_string($editUrl)): ?>
        <p><a class="button" href="<?= $escape($editUrl) ?>">Edit this page</a></p>
    <?php endif; ?>
</article>
