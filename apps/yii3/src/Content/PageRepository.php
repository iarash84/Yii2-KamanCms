<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Kaman\Yii3\Infrastructure\DataCompatibility;
use Yiisoft\Db\Connection\ConnectionInterface;

final class PageRepository
{
    private const RESERVED_SLUGS = [
        'index', 'contact', 'about', 'login', 'logout', 'faqs', 'order', 'sample',
        'opportunity', 'blog', 'search', 'admin',
    ];

    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    public function findPublicBySlug(string $slug, string $language, string $defaultLanguage = 'fa'): ?array
    {
        $pageId = null;
        if ($language !== $defaultLanguage) {
            $translatedSlug = $this->db->createCommand(
                'SELECT entity_id FROM content_translation
                 WHERE entity_type = :type AND language = :language AND attribute = :attribute AND value = :value
                 LIMIT 1',
                [
                    ':type' => 'Page',
                    ':language' => $language,
                    ':attribute' => 'slug',
                    ':value' => $slug,
                ],
            )->queryScalar();
            $pageId = $translatedSlug === false ? null : $translatedSlug;
        }

        $page = $pageId === null
            ? $this->db->createCommand('SELECT * FROM page WHERE slug = :slug LIMIT 1', [':slug' => $slug])->queryOne()
            : $this->db->createCommand(
                'SELECT * FROM page WHERE slug = :slug OR id = :translationId LIMIT 1',
                [':slug' => $slug, ':translationId' => $pageId],
            )->queryOne();

        if ($page === null || !$this->isPublic($page)) {
            return null;
        }

        if ($language !== $defaultLanguage) {
            $translations = $this->db->createCommand(
                'SELECT attribute, value FROM content_translation
                 WHERE entity_type = :type AND entity_id = :id AND language = :language',
                [':type' => 'Page', ':id' => $page['id'], ':language' => $language],
            )->queryAll();

            foreach ($translations as $translation) {
                $attribute = (string) $translation['attribute'];
                if (
                    in_array($attribute, ['title', 'slug', 'summary', 'content', 'seo_title', 'seo_description', 'seo_keywords'], true)
                    && $translation['value'] !== null
                    && $translation['value'] !== ''
                ) {
                    $page[$attribute] = $translation['value'];
                }
            }
        }

        return $page;
    }

    public function findForEdit(int $id): ?array
    {
        $page = $this->db->createCommand(
            'SELECT * FROM page WHERE id = :id LIMIT 1',
            [':id' => $id],
        )->queryOne();

        if ($page === null) {
            return null;
        }

        $page['translations'] = [];
        $page['languageTranslations'] = [];
        foreach (
            $this->db->createCommand(
                'SELECT language, attribute, value FROM content_translation
             WHERE entity_type = :type AND entity_id = :id AND language IN (:fa, :en)',
                [':type' => 'Page', ':id' => $id, ':fa' => 'fa', ':en' => 'en'],
            )->queryAll() as $row
        ) {
            $language = (string) $row['language'];
            $attribute = (string) $row['attribute'];
            $value = (string) $row['value'];
            $page['languageTranslations'][$language][$attribute] = $value;
            if ($language === 'en') {
                $page['translations'][$attribute] = $value;
            }
        }

        return $page;
    }

    public function findFeaturedImage(int $id): ?array
    {
        return $this->db->createCommand(
            "SELECT path, alt_text FROM media WHERE id = :id AND mime_type LIKE 'image/%' LIMIT 1",
            [':id' => $id],
        )->queryOne() ?: null;
    }

    public function save(int $id, PageEditForm $form, string $userId): void
    {
        $this->validateDomainFields($id, $form);
        $publishAt = $this->parseDate($form->publishAt);
        $unpublishAt = $this->parseDate($form->unpublishAt);

        if ($form->status === 'scheduled' && $publishAt === null) {
            throw new InvalidArgumentException('A scheduled page requires a publication time.');
        }
        if ($unpublishAt !== null && $publishAt !== null && $unpublishAt <= $publishAt) {
            throw new InvalidArgumentException('Unpublish time must be later than publish time.');
        }

        $now = time();
        $translations = [
            'title' => trim($form->enTitle),
            'slug' => trim($form->enSlug),
            'summary' => trim($form->enSummary),
            'content' => trim($form->enContent),
        ];
        $guard = new DataCompatibility($this->db);
        $guard->assertCompatibleValues('page', [
            'id' => $id, 'title' => trim($form->title), 'slug' => trim($form->slug),
            'summary' => $form->summary, 'content' => $form->content, 'status' => $form->status,
            'publish_at' => $publishAt, 'unpublish_at' => $unpublishAt,
            'created_by' => $userId, 'updated_by' => $userId, 'updated_at' => $now,
        ]);
        // Validate every translation, including deletions, before starting any write transaction.
        foreach ($translations as $attribute => $value) {
            $guard->assertCompatibleValues('content_translation', [
                'entity_type' => 'Page', 'entity_id' => $id, 'language' => 'en',
                'attribute' => $attribute, 'value' => $value, 'updated_at' => $now,
            ]);
        }

        $this->db->transaction(function () use ($id, $form, $userId, $publishAt, $unpublishAt, $translations, $now): void {
            $this->db->createCommand(
                'UPDATE page
                 SET title = :title, slug = :slug, summary = :summary, content = :content, status = :status,
                     publish_at = :publish_at, unpublish_at = :unpublish_at,
                     created_by = CASE WHEN created_by IS NULL OR created_by = 0 THEN :created_by ELSE created_by END,
                     updated_by = :updated_by, updated_at = :updated_at
                 WHERE id = :id',
                [
                    ':title' => trim($form->title),
                    ':slug' => trim($form->slug),
                    ':summary' => $form->summary,
                    ':content' => $form->content,
                    ':status' => $form->status,
                    ':publish_at' => $publishAt,
                    ':unpublish_at' => $unpublishAt,
                    ':created_by' => $userId,
                    ':updated_by' => $userId,
                    ':updated_at' => $now,
                    ':id' => $id,
                ],
            )->execute();

            foreach ($translations as $attribute => $value) {
                $existing = $this->db->createCommand(
                    'SELECT id FROM content_translation
                     WHERE entity_type = :type AND entity_id = :entity_id AND language = :language AND attribute = :attribute
                     LIMIT 1',
                    [
                        ':type' => 'Page',
                        ':entity_id' => $id,
                        ':language' => 'en',
                        ':attribute' => $attribute,
                    ],
                )->queryScalar();

                if ($value === '') {
                    if ($existing !== false) {
                        $this->db->createCommand(
                            'DELETE FROM content_translation WHERE id = :id',
                            [':id' => $existing],
                        )->execute();
                    }
                } elseif ($existing === false) {
                    $this->db->createCommand(
                        'INSERT INTO content_translation (entity_type, entity_id, language, attribute, value, updated_at)
                         VALUES (:type, :entity_id, :language, :attribute, :value, :updated_at)',
                        [
                            ':type' => 'Page',
                            ':entity_id' => $id,
                            ':language' => 'en',
                            ':attribute' => $attribute,
                            ':value' => $value,
                            ':updated_at' => $now,
                        ],
                    )->execute();
                } else {
                    $this->db->createCommand(
                        'UPDATE content_translation SET value = :value, updated_at = :updated_at WHERE id = :id',
                        [':value' => $value, ':updated_at' => $now, ':id' => $existing],
                    )->execute();
                }
            }
        });
    }

    private function validateDomainFields(int $id, PageEditForm $form): void
    {
        foreach (
            [
            [trim($form->slug), 'slug'],
            [trim($form->enSlug), 'translated slug'],
            ] as [$slug, $label]
        ) {
            if ($label === 'translated slug' && $slug === '') {
                continue;
            }
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || in_array($slug, self::RESERVED_SLUGS, true)) {
                throw new InvalidArgumentException('The ' . $label . ' is invalid or reserved.');
            }
        }

        $baseDuplicate = $this->db->createCommand(
            'SELECT id FROM page WHERE slug = :slug AND id <> :id LIMIT 1',
            [':slug' => trim($form->slug), ':id' => $id],
        )->queryScalar();
        if ($baseDuplicate !== false) {
            throw new InvalidArgumentException('The slug has already been used.');
        }

        $translatedDuplicate = $this->db->createCommand(
            'SELECT entity_id FROM content_translation
             WHERE entity_type = :type AND language = :language AND attribute = :attribute AND value = :value AND entity_id <> :id
             LIMIT 1',
            [
                ':type' => 'Page',
                ':language' => 'en',
                ':attribute' => 'slug',
                ':value' => trim($form->enSlug),
                ':id' => $id,
            ],
        )->queryScalar();
        if ($translatedDuplicate !== false) {
            throw new InvalidArgumentException('The translated slug has already been used.');
        }
    }

    private function parseDate(string $value): ?int
    {
        if (trim($value) === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', trim($value), new DateTimeZone('UTC'));
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException('Publication time must be a valid UTC date and time.');
        }

        return $date->getTimestamp();
    }

    private function isPublic(array $page): bool
    {
        $now = time();
        $status = (string) $page['status'];
        $publishAt = $page['publish_at'] === null ? null : (int) $page['publish_at'];
        $unpublishAt = $page['unpublish_at'] === null ? null : (int) $page['unpublish_at'];

        return (
            ($status === 'published' && ($publishAt === null || $publishAt <= $now))
            || ($status === 'scheduled' && $publishAt !== null && $publishAt <= $now)
        )
            && ($unpublishAt === null || $unpublishAt > $now);
    }
}
