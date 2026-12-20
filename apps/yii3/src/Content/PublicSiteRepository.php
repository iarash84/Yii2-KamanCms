<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Yiisoft\Db\Connection\ConnectionInterface;

final class PublicSiteRepository
{
    private const PAGE_SIZE = 20;

    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    public function homepage(string $language, string $defaultLanguage): array
    {
        $settings = $this->settings([
            'CompanyName', 'Address', 'Email', 'PhoneNumber', 'Facebook', 'Twitter',
            'Linkedin', 'Instagram', 'Youtube', 'Telegram', 'Aparat', 'Home',
        ], $language, $defaultLanguage);
        $slides = $this->localize(
            $this->db->createCommand(
                'SELECT * FROM {{%carousel}} WHERE status = 1 ORDER BY sort_order ASC, id ASC',
            )->queryAll(),
            'Carousel',
            ['title', 'text', 'eyebrow', 'primary_button_label', 'secondary_button_label'],
            $language,
            $defaultLanguage,
        );
        $sections = $this->localize(
            $this->db->createCommand(
                'SELECT * FROM {{%home_section}} WHERE status = 1 ORDER BY sort_order ASC, id ASC',
            )->queryAll(),
            'HomeSection',
            ['title', 'subtitle', 'content'],
            $language,
            $defaultLanguage,
        );

        return [
            'settings' => $settings,
            'slides' => $slides,
            'sections' => $sections,
            'portfolio' => $this->portfolioPage(1, $language, $defaultLanguage, 3)['items'],
            'posts' => $this->blogRows('1=1', [], $language, $defaultLanguage, 3),
            'faqs' => $this->faqRows($language, $defaultLanguage, 4),
            'stats' => [
                'projects' => (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%portfolio_item}}')->queryScalar(),
                'articles' => (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%blog_post}}')->queryScalar(),
                'answers' => (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%faq}} WHERE status = 1')->queryScalar(),
            ],
        ];
    }

    public function settings(array $types, string $language, string $defaultLanguage): array
    {
        $types = array_values(array_unique($types));
        if ($types === []) {
            return [];
        }
        $parameters = [];
        $placeholders = [];
        foreach ($types as $index => $type) {
            $key = ':type' . $index;
            $placeholders[] = $key;
            $parameters[$key] = $type;
        }
        try {
            $rows = $this->db->createCommand(
                'SELECT * FROM {{%site_setting}} WHERE type IN (' . implode(', ', $placeholders) . ')',
                $parameters,
            )->queryAll();
        } catch (\Throwable) {
            return [];
        }
        $rows = $this->localize($rows, 'Setting', ['content'], $language, $defaultLanguage);
        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row['type']] = (string) ($row['content'] ?? '');
        }
        return $values;
    }

    public function publicPage(string $slug, string $language, string $defaultLanguage): ?array
    {
        $now = time();
        $bindings = [':slug' => $slug, ':publishNow' => $now, ':unpublishNow' => $now];
        $slugCondition = 'page.slug = :slug';
        if ($language !== $defaultLanguage) {
            $translationId = $this->db->createCommand(
                'SELECT entity_id FROM {{%content_translation}}
                 WHERE entity_type = :type AND language = :language
                   AND attribute = :attribute AND value = :slug LIMIT 1',
                [':type' => 'Page', ':language' => $language, ':attribute' => 'slug', ':slug' => $slug],
            )->queryScalar();
            $slugCondition = '(page.slug = :slug OR page.id = :translationId)';
            $bindings[':translationId'] = $translationId === false ? 0 : $translationId;
        }
        $page = $this->db->createCommand(
            'SELECT page.* FROM {{%page}} page
             WHERE ' . $slugCondition . '
               AND (
                    (page.status = :published AND (page.publish_at IS NULL OR page.publish_at <= :publishNow))
                    OR (page.status = :scheduled AND page.publish_at IS NOT NULL AND page.publish_at <= :publishNow)
               )
               AND (page.unpublish_at IS NULL OR page.unpublish_at > :unpublishNow)
             LIMIT 1',
            $bindings + [':published' => 'published', ':scheduled' => 'scheduled'],
        )->queryOne();
        if ($page === null) {
            return null;
        }

        return $this->localize([$page], 'Page', [
            'title', 'slug', 'summary', 'content', 'seo_title', 'seo_description', 'seo_keywords',
        ], $language, $defaultLanguage)[0];
    }

    public function sourcePage(int $id): ?array
    {
        $page = $this->db->createCommand(
            'SELECT * FROM {{%page}} WHERE id = :id LIMIT 1',
            [':id' => $id],
        )->queryOne();
        if ($page === null) {
            return null;
        }
        $page['translations'] = $this->translationMap('Page', $id, 'en');
        return $page;
    }

    public function about(string $language, string $defaultLanguage): string
    {
        return $this->settings(['About'], $language, $defaultLanguage)['About'] ?? '';
    }

    public function faqs(string $language, string $defaultLanguage): array
    {
        return $this->faqRows($language, $defaultLanguage, null);
    }

    public function portfolioPage(int $page, string $language, string $defaultLanguage, ?int $limit = null): array
    {
        $count = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%portfolio_item}}')->queryScalar();
        $offset = max(0, $page - 1) * self::PAGE_SIZE;
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%portfolio_item}} ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset',
            [':limit' => $limit ?? self::PAGE_SIZE, ':offset' => $limit === null ? $offset : 0],
        )->queryAll();
        return [
            'items' => $this->localize($rows, 'Sample', ['title', 'content', 'link_label'], $language, $defaultLanguage),
            'count' => $count,
            'page' => $page,
            'pageCount' => $limit === null ? (int) ceil($count / self::PAGE_SIZE) : 1,
        ];
    }

    public function blogIndex(
        array $query,
        ?int $categoryId,
        string $language,
        string $defaultLanguage,
    ): array {
        $filters = $query['BlogSearch'] ?? [];
        $filters = is_array($filters) ? $filters : [];
        $where = [];
        $bindings = [];
        if ($categoryId !== null) {
            $where[] = 'blog_post.category_id = :routeCategory';
            $bindings[':routeCategory'] = $categoryId;
        }
        foreach ($categoryId === null ? ['id', 'user_id', 'category_id', 'created_at'] : [] as $field) {
            $value = $filters[$field] ?? null;
            if (is_scalar($value) && (string) $value !== '' && ctype_digit((string) $value)) {
                $where[] = 'blog_post.' . $field . ' = :filter_' . $field;
                $bindings[':filter_' . $field] = (int) $value;
            }
        }
        foreach ($categoryId === null ? ['title', 'description', 'content', 'keywords'] : [] as $field) {
            $value = $filters[$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $where[] = 'blog_post.' . $field . " LIKE :filter_$field ESCAPE '!'";
                $bindings[":filter_$field"] = $this->likePattern($value);
            }
        }
        $tag = $categoryId === null ? ($filters['tag'] ?? null) : null;
        if (is_string($tag) && $tag !== '') {
            $where[] = 'EXISTS (
                SELECT 1 FROM {{%blog_post_tag}} bpt
                INNER JOIN {{%blog_tag}} bt ON bt.id = bpt.tag_id
                WHERE bpt.post_id = blog_post.id AND bt.slug = :tag
            )';
            $bindings[':tag'] = $tag;
        }

        $condition = $where === [] ? '1=1' : implode(' AND ', $where);
        $count = (int) $this->db->createCommand(
            'SELECT COUNT(*) FROM {{%blog_post}} blog_post WHERE ' . $condition,
            $bindings,
        )->queryScalar();
        $page = $this->pageNumber($query);
        $sort = $categoryId === null ? ($query['sort'] ?? null) : null;
        $sortColumns = ['id', 'user_id', 'category_id', 'title', 'description', 'content', 'keywords', 'created_at'];
        $order = 'blog_post.created_at DESC, blog_post.id DESC';
        if (is_string($sort) && $sort !== '') {
            $descending = str_starts_with($sort, '-');
            $sortField = ltrim($sort, '-');
            if (in_array($sortField, $sortColumns, true)) {
                $direction = $descending ? 'DESC' : 'ASC';
                $order = 'blog_post.' . $sortField . ' ' . $direction;
            }
        }
        $rows = $this->blogRows(
            $condition,
            $bindings,
            $language,
            $defaultLanguage,
            self::PAGE_SIZE,
            ($page - 1) * self::PAGE_SIZE,
            $order,
        );
        $categories = $this->localize(
            $this->db->createCommand('SELECT * FROM {{%blog_category}} ORDER BY id ASC')->queryAll(),
            'Category',
            ['title'],
            $language,
            $defaultLanguage,
        );
        $tags = $this->db->createCommand('SELECT * FROM {{%blog_tag}} ORDER BY name ASC')->queryAll();
        $pagination = $this->pagination($page, $count, $query);

        return [
            'items' => $rows,
            'categories' => $categories,
            'tags' => $tags,
            'filters' => $categoryId === null ? $filters : [],
            'pagination' => $pagination,
        ];
    }

    public function blogPost(int $id, string $language, string $defaultLanguage): ?array
    {
        $post = $this->db->createCommand(
            "SELECT blog_post.*, user.username,
                    CONVERT_TZ(blog_post.created_at, '+00:00', 'SYSTEM') AS legacy_created_at
             FROM {{%blog_post}} blog_post
             LEFT JOIN {{%user}} user ON user.id = blog_post.user_id
             WHERE blog_post.id = :id LIMIT 1",
            [':id' => $id],
        )->queryOne();
        if ($post === null) {
            return null;
        }
        $post = $this->localize([$post], 'Blog', ['title', 'description', 'content', 'keywords'], $language, $defaultLanguage)[0];
        $post['tags'] = $this->db->createCommand(
            'SELECT blog_tag.* FROM {{%blog_tag}} blog_tag
             INNER JOIN {{%blog_post_tag}} post_tag ON post_tag.tag_id = blog_tag.id
             WHERE post_tag.post_id = :id ORDER BY blog_tag.name ASC',
            [':id' => $id],
        )->queryAll();
        return $post;
    }

    public function search(string $query, int $page, string $language, string $defaultLanguage): array
    {
        $items = [];
        if (mb_strlen($query) >= 2 && mb_strlen($query) <= 100) {
            $pattern = $this->likePattern($query);
            $pageIds = $this->translationMatchIds('Page', $language, $pattern);
            $blogIds = $this->translationMatchIds('Blog', $language, $pattern);
            $pages = $this->db->createCommand(
                'SELECT page.* FROM {{%page}} page
                 WHERE (
                    page.title LIKE :title ESCAPE \'!\'
                    OR page.summary LIKE :summary ESCAPE \'!\'
                    OR page.content LIKE :content ESCAPE \'!\'
                    OR page.id IN (' . $this->idList($pageIds) . ')
                 )
                 AND (
                    (page.status = :published AND (page.publish_at IS NULL OR page.publish_at <= :publishNow))
                    OR (page.status = :scheduled AND page.publish_at IS NOT NULL AND page.publish_at <= :publishNow)
                 )
                 AND (page.unpublish_at IS NULL OR page.unpublish_at > :unpublishNow)
                 ORDER BY page.id ASC LIMIT 50',
                [
                    ':title' => $pattern, ':summary' => $pattern, ':content' => $pattern,
                    ':published' => 'published', ':scheduled' => 'scheduled',
                    ':publishNow' => time(), ':unpublishNow' => time(),
                ],
            )->queryAll();
            foreach ($this->localize($pages, 'Page', ['title', 'slug', 'summary'], $language, $defaultLanguage) as $result) {
                $items[] = [
                    'type' => 'page',
                    'title' => (string) $result['title'],
                    'summary' => (string) ($result['summary'] ?? ''),
                    'slug' => (string) $result['slug'],
                ];
            }
            $posts = $this->db->createCommand(
                'SELECT blog_post.* FROM {{%blog_post}} blog_post
                 WHERE (
                    blog_post.title LIKE :title ESCAPE \'!\'
                    OR blog_post.description LIKE :description ESCAPE \'!\'
                    OR blog_post.content LIKE :content ESCAPE \'!\'
                    OR blog_post.id IN (' . $this->idList($blogIds) . ')
                 )
                 ORDER BY blog_post.id ASC LIMIT 50',
                [':title' => $pattern, ':description' => $pattern, ':content' => $pattern],
            )->queryAll();
            foreach ($this->localize($posts, 'Blog', ['title', 'description'], $language, $defaultLanguage) as $result) {
                $items[] = [
                    'type' => 'blog',
                    'title' => (string) $result['title'],
                    'summary' => (string) ($result['description'] ?? ''),
                    'id' => (int) $result['id'],
                ];
            }
        }
        $count = count($items);
        $offset = ($page - 1) * self::PAGE_SIZE;
        return [
            'items' => array_slice($items, $offset, self::PAGE_SIZE),
            'count' => $count,
            'pagination' => $this->pagination($page, $count, ['q' => $query]),
        ];
    }

    public function menus(string $location, string $language, string $defaultLanguage): array
    {
        try {
            $roots = $this->db->createCommand(
                'SELECT * FROM {{%menu_item}}
                 WHERE location = :location AND status = 1 AND parent_id IS NULL
                 ORDER BY sort_order ASC, id ASC',
                [':location' => $location],
            )->queryAll();
        } catch (\Throwable) {
            return [];
        }
        $roots = $this->localize($roots, 'MenuItem', ['label'], $language, $defaultLanguage);
        foreach ($roots as &$root) {
            try {
                $children = $this->db->createCommand(
                    'SELECT * FROM {{%menu_item}}
                     WHERE parent_id = :parent AND status = 1 ORDER BY sort_order ASC, id ASC',
                    [':parent' => $root['id']],
                )->queryAll();
            } catch (\Throwable) {
                $children = [];
            }
            $root['children'] = $this->localize(
                $children,
                'MenuItem',
                ['label'],
                $language,
                $defaultLanguage,
            );
        }
        unset($root);
        return $roots;
    }

    public function identitySummary(?string $id): ?array
    {
        if ($id === null) {
            return null;
        }
        return $this->db->createCommand(
            'SELECT username, full_name, job_title, avatar FROM {{%user}} WHERE id = :id LIMIT 1',
            [':id' => $id],
        )->queryOne() ?: null;
    }

    private function faqRows(string $language, string $defaultLanguage, ?int $limit): array
    {
        $sql = 'SELECT * FROM {{%faq}} WHERE status = 1 ORDER BY sort_order ASC, id ASC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . $limit;
        }
        return $this->localize(
            $this->db->createCommand($sql)->queryAll(),
            'Faqs',
            ['question', 'answer'],
            $language,
            $defaultLanguage,
        );
    }

    private function blogRows(
        string $condition,
        array $bindings,
        string $language,
        string $defaultLanguage,
        ?int $limit = null,
        int $offset = 0,
        string $order = 'blog_post.created_at DESC, blog_post.id DESC',
    ): array {
        $sql = "SELECT blog_post.*, user.username,
                       CONVERT_TZ(blog_post.created_at, '+00:00', 'SYSTEM') AS legacy_created_at
                FROM {{%blog_post}} blog_post
                LEFT JOIN {{%user}} user ON user.id = blog_post.user_id
                WHERE " . $condition . ' ORDER BY ' . $order;
        if ($limit !== null) {
            $sql .= ' LIMIT :rowLimit OFFSET :rowOffset';
            $bindings[':rowLimit'] = $limit;
            $bindings[':rowOffset'] = $offset;
        }
        $rows = $this->db->createCommand($sql, $bindings)->queryAll();
        $rows = $this->localize($rows, 'Blog', ['title', 'description', 'content', 'keywords'], $language, $defaultLanguage);
        foreach ($rows as &$row) {
            $row['tags'] = $this->db->createCommand(
                'SELECT blog_tag.* FROM {{%blog_tag}} blog_tag
                 INNER JOIN {{%blog_post_tag}} post_tag ON post_tag.tag_id = blog_tag.id
                 WHERE post_tag.post_id = :id ORDER BY blog_tag.name ASC',
                [':id' => $row['id']],
            )->queryAll();
            $row['category'] = $this->db->createCommand(
                'SELECT * FROM {{%blog_category}} WHERE id = :id LIMIT 1',
                [':id' => $row['category_id']],
            )->queryOne();
            if ($row['category'] !== null) {
                $row['category'] = $this->localize(
                    [$row['category']],
                    'Category',
                    ['title'],
                    $language,
                    $defaultLanguage,
                )[0];
            }
        }
        unset($row);
        return $rows;
    }

    private function localize(
        array $rows,
        string $entityType,
        array $attributes,
        string $language,
        string $defaultLanguage,
    ): array {
        if ($rows === [] || $language === $defaultLanguage || $attributes === []) {
            return $rows;
        }
        $ids = array_values(array_unique(array_map(static fn(array $row): string => (string) $row['id'], $rows)));
        $parameters = [':type' => $entityType, ':language' => $language];
        $placeholders = [];
        foreach ($ids as $index => $id) {
            $key = ':entity' . $index;
            $placeholders[] = $key;
            $parameters[$key] = $id;
        }
        $attributePlaceholders = [];
        foreach ($attributes as $index => $attribute) {
            $key = ':attribute' . $index;
            $attributePlaceholders[] = $key;
            $parameters[$key] = $attribute;
        }
        $translations = $this->db->createCommand(
            'SELECT entity_id, attribute, value FROM {{%content_translation}}
             WHERE entity_type = :type AND language = :language
               AND entity_id IN (' . implode(', ', $placeholders) . ')
               AND attribute IN (' . implode(', ', $attributePlaceholders) . ')',
            $parameters,
        )->queryAll();
        $map = [];
        foreach ($translations as $translation) {
            if ($translation['value'] !== null && $translation['value'] !== '') {
                $map[(string) $translation['entity_id']][(string) $translation['attribute']] = $translation['value'];
            }
        }
        foreach ($rows as &$row) {
            foreach ($attributes as $attribute) {
                if (isset($map[(string) $row['id']][$attribute])) {
                    $row[$attribute] = $map[(string) $row['id']][$attribute];
                }
            }
        }
        unset($row);
        return $rows;
    }

    private function translationMap(string $entityType, int $id, string $language): array
    {
        $rows = $this->db->createCommand(
            'SELECT attribute, value FROM {{%content_translation}}
             WHERE entity_type = :type AND entity_id = :id AND language = :language',
            [':type' => $entityType, ':id' => $id, ':language' => $language],
        )->queryAll();
        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['attribute']] = (string) $row['value'];
        }
        return $result;
    }

    private function translationMatchIds(string $entityType, string $language, string $pattern): array
    {
        return array_map(
            'strval',
            $this->db->createCommand(
                "SELECT DISTINCT entity_id FROM {{%content_translation}}
                 WHERE entity_type = :type AND language = :language AND value LIKE :pattern ESCAPE '!'",
                [':type' => $entityType, ':language' => $language, ':pattern' => $pattern],
            )->queryColumn(),
        );
    }

    private function idList(array $ids): string
    {
        if ($ids === []) {
            return '0';
        }
        $ids = array_filter($ids, static fn(string $id): bool => ctype_digit($id));
        return $ids === [] ? '0' : implode(', ', array_map('intval', $ids));
    }

    private function likePattern(string $value): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value) . '%';
    }

    private function pageNumber(array $query): int
    {
        $value = $query['page'] ?? 1;
        return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0 ? (int) $value : 1;
    }

    private function pagination(int $page, int $count, array $query): array
    {
        return [
            'page' => $page,
            'pageCount' => (int) ceil($count / self::PAGE_SIZE),
            'total' => $count,
            'pageSize' => self::PAGE_SIZE,
            'query' => $query,
        ];
    }
}
