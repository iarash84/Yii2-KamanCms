<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<aside class="form-assurance" aria-label="<?= $escape($t('What happens next')) ?>">
    <div class="form-assurance-heading">
        <span class="form-assurance-icon"><?= PublicIcon::show('check') ?></span>
        <div><strong><?= $escape($t('What happens next')) ?></strong><small><?= $escape($t('A clear, low-pressure first step')) ?></small></div>
    </div>
    <ol>
        <li><span>1</span><?= $escape($t('We review your request and its context.')) ?></li>
        <li><span>2</span><?= $escape($t('A specialist usually responds within one business day.')) ?></li>
        <li><span>3</span><?= $escape($t('You decide whether the proposed next step is useful.')) ?></li>
    </ol>
    <p><?= PublicIcon::show('settings') ?><?= $escape($t('Your details are used to review and respond to this request.')) ?></p>
</aside>
