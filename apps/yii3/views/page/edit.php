<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$value = static fn(string $name): string => $escape((string) $form->$name);
?>
<?php if ($errors !== []): ?>
    <div class="errors" role="alert">
        <p>Correct the following errors:</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $escape((string) $error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="/admin/page/update?id=<?= (int) $page['id'] ?>&amp;language=<?= $escape($language) ?>">
    <input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
    <fieldset>
        <legend>فارسی</legend>
        <label for="title">عنوان</label>
        <input id="title" name="Page[title]" maxlength="255" required value="<?= $value('title') ?>">
        <label for="slug">نشانی</label>
        <input id="slug" name="Page[slug]" maxlength="180" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?= $value('slug') ?>">
        <label for="summary">خلاصه</label>
        <textarea id="summary" name="Page[summary]"><?= $value('summary') ?></textarea>
        <label for="content">محتوا</label>
        <textarea id="content" name="Page[content]" rows="8"><?= $value('content') ?></textarea>
    </fieldset>
    <fieldset>
        <legend>English</legend>
        <label for="en-title">Title</label>
        <input id="en-title" name="translations[en][title]" maxlength="255" value="<?= $value('enTitle') ?>">
        <label for="en-slug">Slug</label>
        <input id="en-slug" name="translations[en][slug]" maxlength="180" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?= $value('enSlug') ?>">
        <label for="en-summary">Summary</label>
        <textarea id="en-summary" name="translations[en][summary]"><?= $value('enSummary') ?></textarea>
        <label for="en-content">Content</label>
        <textarea id="en-content" name="translations[en][content]" rows="8"><?= $value('enContent') ?></textarea>
    </fieldset>
    <fieldset>
        <legend>Publishing</legend>
        <label for="status">Status</label>
        <select id="status" name="Page[status]" required>
            <?php foreach (['draft', 'published', 'scheduled'] as $status): ?>
                <option value="<?= $escape($status) ?>" <?= $form->status === $status ? 'selected' : '' ?>><?= $escape(ucfirst($status)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="publish-at">Publish at (UTC)</label>
        <input id="publish-at" type="datetime-local" name="Page[publish_at]" value="<?= $value('publishAt') ?>">
        <label for="unpublish-at">Unpublish at (UTC)</label>
        <input id="unpublish-at" type="datetime-local" name="Page[unpublish_at]" value="<?= $value('unpublishAt') ?>">
    </fieldset>
    <div class="actions">
        <button type="submit"><?= $escape($saveLabel) ?></button>
        <a href="/<?= $escape($language) ?>/<?= $escape((string) $page['slug']) ?>"><?= $escape($cancelLabel) ?></a>
    </div>
</form>
