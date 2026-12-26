<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Kaman\Yii3\Infrastructure\DataCompatibility;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;
use Kaman\Yii3\Web\TemplateRenderer;

final class AdminContentAction
{
    private const PAGE_SIZE = 20;
    private const RESERVED_SLUGS = [
        'index', 'contact', 'about', 'login', 'logout', 'faqs', 'order', 'sample',
        'opportunity', 'blog', 'search', 'admin',
    ];
    private const HOME_TYPES = ['content', 'features', 'stats', 'portfolio', 'posts', 'faqs', 'cta'];
    private const WIDGETS = ['metrics', 'analytics', 'quick_actions', 'recent_activity', 'system_status'];
    private const QUICK_LINKS = ['create_post', 'create_sample', 'pages', 'media', 'menus', 'faqs', 'users', 'settings', 'system'];

    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly CurrentUser $currentUser,
        private readonly CsrfTokenInterface $csrfToken,
        private readonly TranslatorInterface $translator,
        private readonly TemplateRenderer $views,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly SessionInterface $session,
        private readonly CurrentRoute $currentRoute,
        private readonly string $webroot,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $resolved = AdminRoute::resolve($this->currentRoute->getName());
        if ($resolved === null) {
            return $this->textResponse(404, 'Not Found');
        }
        [$controller, $action] = $resolved;

        return match ($action) {
            'index' => $this->index($controller, $request),
            'create' => $this->form($controller, $request, null),
            'update' => $this->form($controller, $request, $this->requestId($request)),
            'delete' => $this->delete($controller, $request),
            'view' => $controller === 'blog' ? $this->blogView($request) : $this->textResponse(404, 'Not Found'),
            'category' => $controller === 'blog' ? $this->blogCategory($request) : $this->textResponse(404, 'Not Found'),
            'reorder' => in_array($controller, ['faqs', 'carousel'], true) ? $this->reorder($controller, $request) : $this->textResponse(404, 'Not Found'),
            'organize' => $controller === 'home-section' ? $this->organize($request) : $this->textResponse(404, 'Not Found'),
            'layout' => $controller === 'dashboard' ? $this->dashboardLayout($request) : $this->textResponse(404, 'Not Found'),
            default => $this->textResponse(404, 'Not Found'),
        };
    }

    private function index(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        if ($controller === 'dashboard') {
            return $this->dashboard();
        }
        if ($controller === 'category' && $request->getMethod() === 'POST') {
            return $this->categoryInlineCreate($request);
        }
        $query = $request->getQueryParams();
        $page = $this->pageNumber($query);

        return match ($controller) {
            'page' => $this->pageIndex($query, $page),
            'blog' => $this->blogIndex($query, $page, null),
            'category' => $this->categoryIndex($query, $page),
            'faqs' => $this->faqsIndex($page),
            'sample' => $this->sampleIndex($page),
            'menu' => $this->menuIndex(),
            'carousel' => $this->carouselIndex(),
            'home-section' => $this->homeSectionIndex(),
            default => $this->textResponse(404, 'Not Found'),
        };
    }

    private function pageIndex(array $query, int $page): ResponseInterface
    {
        $sort = is_string($query['sort'] ?? null) ? $query['sort'] : '';
        $sortField = ltrim($sort, '-');
        $sortable = ['title', 'slug', 'status', 'publish_at', 'updated_at', 'id'];
        if ($sortField !== '' && in_array($sortField, $sortable, true)) {
            $direction = str_starts_with($sort, '-') ? 'DESC' : 'ASC';
            $order = $sortField . ' ' . $direction . ', id ' . $direction;
        } else {
            $order = 'updated_at DESC, id DESC';
        }
        $count = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%page}}')->queryScalar();
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%page}} ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset',
            [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $statusOptions = $this->pageStatusOptions();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['title']),
                    $this->e((string) $row['slug']),
                    $this->e($statusOptions[(string) $row['status']] ?? (string) $row['status']),
                    $this->e($this->formatTimestamp($row['publish_at'])),
                    $this->e($this->formatTimestamp($row['updated_at'])),
                ],
            ];
        }

        return $this->renderIndex('page', $this->t('Dynamic pages'), ['Title', 'Slug', 'Publication status', 'Publish at', 'Last updated'], $items, [
            'create' => ['url' => '/admin/page/create', 'label' => $this->t('Create page')],
            'pagination' => $this->pagination($page, $count, $query),
            'sortFields' => ['title', 'slug', 'status', 'publish_at', 'updated_at'],
        ]);
    }

    private function categoryIndex(array $query, int $page): ResponseInterface
    {
        [$where, $bindings, $valid] = $this->categoryFilters($query);
        if (!$valid) {
            $where = '1=1';
            $bindings = [];
        }
        $sort = is_string($query['sort'] ?? null) ? $query['sort'] : '';
        $sortField = ltrim($sort, '-');
        if ($sortField !== '' && in_array($sortField, ['id', 'user_id', 'title', 'created_at'], true)) {
            $direction = str_starts_with($sort, '-') ? 'DESC' : 'ASC';
            $order = 'c.' . $sortField . ' ' . $direction . ', c.id ' . $direction;
        } else {
            $order = 'c.id ASC';
        }
        $count = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%blog_category}} WHERE ' . $where, $bindings)->queryScalar();
        $rows = $this->db->createCommand(
            'SELECT c.*, u.username FROM {{%blog_category}} c
             LEFT JOIN {{%user}} u ON u.id = c.user_id
             WHERE ' . str_replace('blog_category.', 'c.', $where) . '
             ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset',
            $bindings + [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    (string) $row['id'],
                    $this->e((string) ($row['username'] ?? '')),
                    $this->e((string) $row['title']),
                    $this->e($this->formatTimestamp($row['created_at'])),
                ],
            ];
        }
        $inline = $this->views->renderPartial('admin/form', $this->formParams([
            'title' => $this->t('Create Category'),
            'actionUrl' => '/admin/category/index',
            'controller' => 'category',
            'data' => ['title' => '', '_en' => ['title' => '']],
            'fields' => $this->fieldSpecs('category', ['title' => '']),
            'translations' => $this->translationSpecs('category', ['title' => '']),
            'cancelUrl' => null,
            'saveLabel' => $this->t('Send'),
            'inline' => true,
        ]), 'fa-IR');

        return $this->renderIndex('category', $this->t('Categories'), ['ID', 'User Created', 'Title', 'Create Date Time'], $items, [
            'create' => null,
            'inlineFormHtml' => $inline,
            'pagination' => $this->pagination($page, $count, $query),
            'sortFields' => ['id', 'user_id', 'title', 'created_at'],
        ]);
    }

    private function faqsIndex(int $page): ResponseInterface
    {
        $count = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%faq}}')->queryScalar();
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%faq}} ORDER BY sort_order ASC, id ASC LIMIT :limit OFFSET :offset',
            [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['question']),
                    (string) $row['sort_order'],
                    $this->e((int) $row['status'] === 1 ? $this->t('Published') : $this->t('Disabled')),
                ],
            ];
        }

        return $this->renderIndex('faqs', $this->t('FAQ management'), ['Question', 'Display order', 'Published'], $items, [
            'create' => ['url' => '/admin/faqs/create', 'label' => $this->t('Create FAQ')],
            'sorter' => ['attr' => 'data-faq-sorter', 'itemAttr' => 'data-faq-id', 'url' => '/admin/faqs/reorder'],
            'pagination' => $this->pagination($page, $count, ['page' => $page]),
        ]);
    }

    private function sampleIndex(int $page): ResponseInterface
    {
        $count = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%portfolio_item}}')->queryScalar();
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%portfolio_item}} ORDER BY id DESC LIMIT :limit OFFSET :offset',
            [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['image']),
                    $this->e((string) $row['title']),
                    $this->e((string) ($row['link_url'] ?? '')),
                    $this->e((string) ($row['link_label'] ?? '')),
                ],
            ];
        }

        return $this->renderIndex('sample', $this->t('Sample Project'), ['Image', 'Title', 'Url Link', 'Url Display Name'], $items, [
            'create' => ['url' => '/admin/sample/create', 'label' => $this->t('Create Sample')],
            'pagination' => $this->pagination($page, $count, ['page' => $page]),
        ]);
    }

    private function menuIndex(): ResponseInterface
    {
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%menu_item}} ORDER BY location ASC, sort_order ASC, id ASC',
        )->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['label']),
                    $this->e((string) $row['url']),
                    $this->e((string) $row['location'] === 'main' ? $this->t('Main menu') : $this->t('Footer menu')),
                    (string) $row['sort_order'],
                    $this->e((int) $row['status'] === 1 ? $this->t('Enabled') : $this->t('Disabled')),
                ],
            ];
        }

        return $this->renderIndex('menu', $this->t('Menu management'), ['Menu label', 'Menu URL', 'Menu location', 'Display order', 'Published'], $items, [
            'create' => ['url' => '/admin/menu/create', 'label' => $this->t('Create menu item')],
        ]);
    }

    private function carouselIndex(): ResponseInterface
    {
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%carousel}} ORDER BY sort_order ASC, id ASC',
        )->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['image']),
                    $this->e((string) ($row['title'] ?? '')),
                    $this->e(mb_substr(trim(strip_tags((string) ($row['text'] ?? ''))), 0, 90)),
                    $this->e((string) ($row['link'] ?? '')),
                    $this->e((int) $row['status'] === 1 ? $this->t('Enabled') : $this->t('Disabled')),
                ],
            ];
        }

        return $this->renderIndex('carousel', $this->t('Carousel'), ['Image', 'Title', 'Text', 'Link', 'Status'], $items, [
            'create' => ['url' => '/admin/carousel/create', 'label' => $this->t('Create carousel')],
            'sorter' => ['attr' => 'data-carousel-sorter', 'itemAttr' => 'data-carousel-id', 'url' => '/admin/carousel/reorder'],
        ]);
    }

    private function homeSectionIndex(): ResponseInterface
    {
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%home_section}} ORDER BY sort_order ASC, id ASC',
        )->queryAll();
        $typeLabels = $this->homeTypeOptions();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['title']),
                    $this->e($typeLabels[(string) $row['type']] ?? (string) $row['type']),
                    (string) $row['sort_order'],
                    $this->e((int) $row['status'] === 1 ? $this->t('Published') : $this->t('Disabled')),
                ],
            ];
        }

        return $this->renderIndex('home-section', $this->t('Homepage sections'), ['Title', 'Section type', 'Display order', 'Published'], $items, [
            'create' => ['url' => '/admin/home-section/create', 'label' => $this->t('Add section')],
            'sorter' => ['attr' => 'data-home-section-sorter', 'itemAttr' => 'data-section-id', 'url' => '/admin/home-section/organize'],
        ]);
    }

    private function categoryInlineCreate(ServerRequestInterface $request): ResponseInterface
    {
        $body = $this->arrayBody($request);
        $input = is_array($body['Category'] ?? null) ? $body['Category'] : [];
        $translations = is_array($body['translations'] ?? null) ? $body['translations'] : [];
        $title = is_scalar($input['title'] ?? null) ? trim((string) $input['title']) : '';
        $errors = $title === '' ? [$this->t('{attribute} cannot be blank.', ['attribute' => $this->t('Title')])] : [];
        if ($errors === []) {
            $userId = (int) $this->currentUser->getId();
            $this->db->createCommand(
                'INSERT INTO {{%blog_category}} (user_id, title, created_at) VALUES (:user_id, :title, CURRENT_TIMESTAMP)',
                [':user_id' => $userId, ':title' => $title],
            )->execute();
            $id = (int) $this->db->getLastInsertID();
            $this->saveTranslations('category', $id, $translations, $errors);
        }

        return $this->redirect('/admin/category/index');
    }

    private function form(string $controller, ServerRequestInterface $request, ?int $id): ResponseInterface
    {
        if ($controller === 'dashboard' || $controller === 'category' && $id === null) {
            return $this->textResponse(404, 'Not Found');
        }
        $isNew = $id === null;
        $existing = null;
        if (!$isNew) {
            $existing = $this->findRow($controller, $id);
            if ($existing === null) {
                return $this->textResponse(404, 'Not Found');
            }
        } elseif ($controller === 'menu') {
            // create is allowed for menu
        }

        $data = $isNew ? $this->defaults($controller) : $this->formDataFromRow($controller, $existing);
        $errors = [];
        if ($request->getMethod() === 'POST') {
            $body = $this->arrayBody($request);
            $result = $this->handlePost($controller, $request, $body, $existing, $isNew);
            if ($result !== null) {
                return $result;
            }
            $data = $this->formDataFromPost($controller, $body, $data);
            $errors = $this->validateForm($controller, $data, $isNew ? null : $id);
            if ($errors === []) {
                $saved = $this->persist($controller, $request, $data, $existing, $isNew, $errors);
                if ($saved !== false) {
                    return $this->savedRedirect($controller, $saved);
                }
            }
        }

        return $this->renderForm($controller, $data, $errors, $isNew ? null : $id);
    }

    /** Domain-specific early handling (file-required flows, image uploads). Returns a response or null to continue. */
    private function handlePost(string $controller, ServerRequestInterface $request, array $body, ?array $existing, bool $isNew): ?ResponseInterface
    {
        if ($controller === 'sample' && $isNew) {
            $upload = $this->uploadedFile($request, 'Sample', 'image');
            if ($upload === null) {
                return $this->renderForm('sample', $this->defaults('sample'), [], null);
            }
            $stored = $this->storeImage($upload);
            if ($stored instanceof ResponseInterface) {
                return $stored;
            }
            $input = is_array($body['Sample'] ?? null) ? $body['Sample'] : [];
            $data = $this->formDataFromPost('sample', $body, $this->defaults('sample'));
            $data['image'] = $stored;
            $errors = $this->validateForm('sample', $data, null);
            if ($errors === []) {
                $userId = (int) $this->currentUser->getId();
                $this->db->createCommand(
                    'INSERT INTO {{%portfolio_item}} (user_id, title, content, link_url, link_label, image, created_at)
                     VALUES (:user_id, :title, :content, :link_url, :link_label, :image, CURRENT_TIMESTAMP)',
                    [
                        ':user_id' => $userId, ':title' => $data['title'], ':content' => $data['content'],
                        ':link_url' => $data['link_url'], ':link_label' => $data['link_label'], ':image' => $data['image'],
                    ],
                )->execute();
                $newId = (int) $this->db->getLastInsertID();
                $translations = is_array($body['translations'] ?? null) ? $body['translations'] : [];
                $this->saveTranslations('sample', $newId, $translations, $errors);
            }
            $this->flash('success', $this->t('sample created'));
            return $this->redirect('/admin/sample/index');
        }
        if ($controller === 'sample' && !$isNew) {
            $data = $this->formDataFromPost('sample', $body, $this->formDataFromRow('sample', $existing ?? []));
            $upload = $this->uploadedFile($request, 'Sample', 'image');
            if ($upload !== null) {
                $stored = $this->storeImage($upload);
                if ($stored instanceof ResponseInterface) {
                    return $stored;
                }
                $old = (string) ($existing['image'] ?? '');
                if ($old !== '') {
                    $oldPath = $this->webroot . '/' . ltrim(str_replace('\\', '/', $old), '/');
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $data['image'] = $stored;
            }
            $data['user_id'] = (int) $this->currentUser->getId();
            $errors = $this->validateForm('sample', $data, (int) $existing['id']);
            if ($errors === []) {
                $this->db->createCommand(
                    'UPDATE {{%portfolio_item}} SET user_id = :user_id, title = :title, content = :content,
                        link_url = :link_url, link_label = :link_label, image = :image WHERE id = :id',
                    [
                        ':user_id' => $data['user_id'], ':title' => $data['title'], ':content' => $data['content'],
                        ':link_url' => $data['link_url'], ':link_label' => $data['link_label'],
                        ':image' => $data['image'], ':id' => (int) $existing['id'],
                    ],
                )->execute();
                $translations = is_array($body['translations'] ?? null) ? $body['translations'] : [];
                $this->saveTranslations('sample', (int) $existing['id'], $translations, $errors);
            }
            return $this->redirect('/admin/sample/index');
        }
        if ($controller === 'carousel') {
            if ($isNew) {
                $upload = $this->uploadedFile($request, 'Carousel', 'image');
                if ($upload === null) {
                    $data = $this->formDataFromPost('carousel', $body, $this->defaults('carousel'));
                    return $this->renderForm('carousel', $data, [$this->t('Image is required.')], null);
                }
                $stored = $this->storeImage($upload);
                if ($stored instanceof ResponseInterface) {
                    return $stored;
                }
                $data = $this->formDataFromPost('carousel', $body, $this->defaults('carousel'));
                $data['image'] = $stored;
                $data['user_id'] = (int) $this->currentUser->getId();
                $errors = $this->validateForm('carousel', $data, null);
                if ($errors !== []) {
                    return $this->renderForm('carousel', $data, $errors, null);
                }
                $max = (int) $this->db->createCommand('SELECT COALESCE(MAX(sort_order), 0) FROM {{%carousel}}')->queryScalar();
                $data['sort_order'] = $max + 10;
                $translations = is_array($body['translations'] ?? null) ? $body['translations'] : [];
                $this->db->transaction(function () use ($data, $translations, &$errors): void {
                    $now = time();
                    $this->db->createCommand(
                        'INSERT INTO {{%carousel}} (user_id, image, link, title, text, show_content, eyebrow,
                            primary_button_label, secondary_link, secondary_button_label, sort_order, status)
                         VALUES (:user_id, :image, :link, :title, :text, :show_content, :eyebrow,
                            :primary_button_label, :secondary_link, :secondary_button_label, :sort_order, :status)',
                        [
                            ':user_id' => $data['user_id'], ':image' => $data['image'], ':link' => $data['link'],
                            ':title' => $data['title'], ':text' => $data['text'], ':show_content' => $data['show_content'],
                            ':eyebrow' => $data['eyebrow'], ':primary_button_label' => $data['primary_button_label'],
                            ':secondary_link' => $data['secondary_link'], ':secondary_button_label' => $data['secondary_button_label'],
                            ':sort_order' => $data['sort_order'], ':status' => $data['status'],
                        ],
                    )->execute();
                    $newId = (int) $this->db->getLastInsertID();
                    if ($data['show_content'] === 1) {
                        // Carousel::afterSave clears show_content on every other slide.
                        $this->db->createCommand('UPDATE {{%carousel}} SET show_content = 0 WHERE id <> :id', [':id' => $newId])->execute();
                    }
                    $this->saveTranslations('carousel', $newId, $translations, $errors);
                });
                $this->flash('success', $this->t('Carousel created'));
                return $this->redirect('/admin/carousel/index');
            }
            $data = $this->formDataFromPost('carousel', $body, $this->formDataFromRow('carousel', $existing ?? []));
            $upload = $this->uploadedFile($request, 'Carousel', 'image');
            $newImage = null;
            if ($upload !== null) {
                $stored = $this->storeImage($upload);
                if ($stored instanceof ResponseInterface) {
                    return $stored;
                }
                $newImage = $stored;
                $data['image'] = $stored;
            }
            $data['user_id'] = (int) ($existing['user_id'] ?? 0) ?: (int) $this->currentUser->getId();
            $errors = $this->validateForm('carousel', $data, (int) $existing['id']);
            if ($errors !== []) {
                return $this->renderForm('carousel', $data, $errors, (int) $existing['id']);
            }
            $oldImage = (string) ($existing['image'] ?? '');
            $translations = is_array($body['translations'] ?? null) ? $body['translations'] : [];
            $this->db->transaction(function () use ($data, $existing, $translations, &$errors): void {
                $this->db->createCommand(
                    'UPDATE {{%carousel}} SET user_id = :user_id, image = :image, link = :link, title = :title,
                        text = :text, show_content = :show_content, eyebrow = :eyebrow,
                        primary_button_label = :primary_button_label, secondary_link = :secondary_link,
                        secondary_button_label = :secondary_button_label, status = :status WHERE id = :id',
                    [
                        ':user_id' => $data['user_id'], ':image' => $data['image'], ':link' => $data['link'],
                        ':title' => $data['title'], ':text' => $data['text'], ':show_content' => $data['show_content'],
                        ':eyebrow' => $data['eyebrow'], ':primary_button_label' => $data['primary_button_label'],
                        ':secondary_link' => $data['secondary_link'], ':secondary_button_label' => $data['secondary_button_label'],
                        ':status' => $data['status'], ':id' => (int) $existing['id'],
                    ],
                )->execute();
                if ($data['show_content'] === 1) {
                    $this->db->createCommand(
                        'UPDATE {{%carousel}} SET show_content = 0 WHERE id <> :id',
                        [':id' => (int) $existing['id']],
                    )->execute();
                }
                $this->saveTranslations('carousel', (int) $existing['id'], $translations, $errors);
            });
            if ($newImage !== null && $oldImage !== '') {
                $oldPath = $this->webroot . '/' . ltrim(str_replace('\\', '/', $oldImage), '/');
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $this->flash('success', $this->t('Carousel updated Successfully'));
            return $this->redirect('/admin/carousel/index');
        }

        return null;
    }

    private function persist(string $controller, ServerRequestInterface $request, array $data, ?array $existing, bool $isNew, array &$errors): int|false
    {
        $body = $this->arrayBody($request);
        $translations = is_array($body['translations'] ?? null) ? $body['translations'] : [];
        $userId = (int) $this->currentUser->getId();
        $now = time();
        $translationsInput = is_array($translations['en'] ?? null) ? $translations['en'] : [];

        switch ($controller) {
            case 'page':
                if ($isNew) {
                    $this->db->createCommand(
                        'INSERT INTO {{%page}} (title, slug, summary, content, status, publish_at, unpublish_at,
                            featured_media_id, seo_title, seo_description, seo_keywords, canonical_url, robots,
                            created_by, updated_by, created_at, updated_at)
                         VALUES (:title, :slug, :summary, :content, :status, :publish_at, :unpublish_at,
                            :featured_media_id, :seo_title, :seo_description, :seo_keywords, :canonical_url, :robots,
                            :created_by, :updated_by, :created_at, :updated_at)',
                        $this->pageBindings($data, $userId, $now, null),
                    )->execute();
                    $id = (int) $this->db->getLastInsertID();
                } else {
                    $id = (int) $existing['id'];
                    $bindings = $this->pageBindings($data, $userId, $now, $id);
                    unset($bindings[':created_at']);
                    $bindings[':created_by'] = (int) ($existing['created_by'] ?? 0) ?: $userId;
                    $this->db->createCommand(
                        'UPDATE {{%page}} SET title = :title, slug = :slug, summary = :summary, content = :content,
                            status = :status, publish_at = :publish_at, unpublish_at = :unpublish_at,
                            featured_media_id = :featured_media_id, seo_title = :seo_title,
                            seo_description = :seo_description, seo_keywords = :seo_keywords,
                            canonical_url = :canonical_url, robots = :robots,
                            created_by = :created_by, updated_by = :updated_by, updated_at = :updated_at
                         WHERE id = :id',
                        $bindings,
                    )->execute();
                }
                $saved = $this->savePageTranslations($id, $translationsInput, $now, $errors);
                if (!$saved) {
                    if ($isNew) {
                        $this->db->createCommand('DELETE FROM {{%page}} WHERE id = :id', [':id' => $id])->execute();
                    } else {
                        $this->restorePage($id, $existing ?? []);
                    }
                    return false;
                }
                return $id;
            case 'category':
                if ($isNew) {
                    $this->db->createCommand(
                        'INSERT INTO {{%blog_category}} (user_id, title, created_at) VALUES (:user_id, :title, CURRENT_TIMESTAMP)',
                        [':user_id' => $userId, ':title' => $data['title']],
                    )->execute();
                    $id = (int) $this->db->getLastInsertID();
                } else {
                    $id = (int) $existing['id'];
                    $this->db->createCommand(
                        'UPDATE {{%blog_category}} SET title = :title WHERE id = :id',
                        [':title' => $data['title'], ':id' => $id],
                    )->execute();
                }
                $this->saveTranslations('category', $id, $translations, $errors);
                return $errors === [] ? $id : false;
            case 'blog':
                $tags = $data['hashtags'] ?? '';
                if ($isNew) {
                    $this->db->createCommand(
                        'INSERT INTO {{%blog_post}} (user_id, category_id, title, description, content, keywords, created_at)
                         VALUES (:user_id, :category_id, :title, :description, :content, :keywords, CURRENT_TIMESTAMP)',
                        [
                            ':user_id' => $userId, ':category_id' => $data['category_id'], ':title' => $data['title'],
                            ':description' => $data['description'], ':content' => $data['content'], ':keywords' => $data['keywords'],
                        ],
                    )->execute();
                    $id = (int) $this->db->getLastInsertID();
                    $data['id'] = $id;
                } else {
                    $id = (int) $existing['id'];
                    $this->db->createCommand(
                        'UPDATE {{%blog_post}} SET category_id = :category_id, title = :title, description = :description,
                            content = :content, keywords = :keywords WHERE id = :id',
                        [
                            ':category_id' => $data['category_id'], ':title' => $data['title'],
                            ':description' => $data['description'], ':content' => $data['content'],
                            ':keywords' => $data['keywords'], ':id' => $id,
                        ],
                    )->execute();
                    $data['id'] = $id;
                }
                $this->syncBlogTags($id, (string) $tags);
                $this->saveTranslations('blog', $id, $translations, $errors);
                $data['id'] = $id;
                return $errors === [] ? $id : false;
            case 'faqs':
                if ($isNew) {
                    $this->db->createCommand(
                        'INSERT INTO {{%faq}} (user_id, question, answer, created_at, status, sort_order)
                         VALUES (:user_id, :question, :answer, CURRENT_TIMESTAMP, :status, :sort_order)',
                        [
                            ':user_id' => $userId, ':question' => $data['question'], ':answer' => $data['answer'],
                            ':status' => $data['status'], ':sort_order' => $data['sort_order'],
                        ],
                    )->execute();
                    $id = (int) $this->db->getLastInsertID();
                } else {
                    $id = (int) $existing['id'];
                    $owner = (int) ($existing['user_id'] ?? 0) ?: $userId;
                    $this->db->createCommand(
                        'UPDATE {{%faq}} SET user_id = :user_id, question = :question, answer = :answer,
                            status = :status, sort_order = :sort_order WHERE id = :id',
                        [
                            ':user_id' => $owner, ':question' => $data['question'], ':answer' => $data['answer'],
                            ':status' => $data['status'], ':sort_order' => $data['sort_order'], ':id' => $id,
                        ],
                    )->execute();
                }
                $this->saveTranslations('faqs', $id, $translations, $errors);
                return $errors === [] ? $id : false;
            case 'sample':
                // Handled in handlePost.
                return false;
            case 'menu':
                if ($isNew) {
                    $this->db->createCommand(
                        'INSERT INTO {{%menu_item}} (parent_id, label, url, location, target, sort_order, status,
                            created_by, created_at, updated_at)
                         VALUES (:parent_id, :label, :url, :location, :target, :sort_order, :status,
                            :created_by, :created_at, :updated_at)',
                        [
                            ':parent_id' => $data['parent_id'], ':label' => $data['label'], ':url' => $data['url'],
                            ':location' => $data['location'], ':target' => $data['target'],
                            ':sort_order' => $data['sort_order'], ':status' => $data['status'],
                            ':created_by' => $userId, ':created_at' => $now, ':updated_at' => $now,
                        ],
                    )->execute();
                    $id = (int) $this->db->getLastInsertID();
                } else {
                    $id = (int) $existing['id'];
                    $owner = (int) ($existing['created_by'] ?? 0) ?: $userId;
                    $this->db->createCommand(
                        'UPDATE {{%menu_item}} SET parent_id = :parent_id, label = :label, url = :url,
                            location = :location, target = :target, sort_order = :sort_order, status = :status,
                            created_by = :created_by, updated_at = :updated_at WHERE id = :id',
                        [
                            ':parent_id' => $data['parent_id'], ':label' => $data['label'], ':url' => $data['url'],
                            ':location' => $data['location'], ':target' => $data['target'],
                            ':sort_order' => $data['sort_order'], ':status' => $data['status'],
                            ':created_by' => $owner, ':updated_at' => $now, ':id' => $id,
                        ],
                    )->execute();
                }
                $this->saveTranslations('menu', $id, $translations, $errors);
                return $errors === [] ? $id : false;
            case 'home-section':
                if ($isNew) {
                    $this->db->createCommand(
                        'INSERT INTO {{%home_section}} (type, title, subtitle, content, sort_order, status,
                            created_by, updated_by, created_at, updated_at)
                         VALUES (:type, :title, :subtitle, :content, :sort_order, :status,
                            :created_by, :updated_by, :created_at, :updated_at)',
                        [
                            ':type' => $data['type'], ':title' => $data['title'], ':subtitle' => $data['subtitle'],
                            ':content' => $data['content'], ':sort_order' => $data['sort_order'], ':status' => $data['status'],
                            ':created_by' => $userId, ':updated_by' => $userId, ':created_at' => $now, ':updated_at' => $now,
                        ],
                    )->execute();
                    $id = (int) $this->db->getLastInsertID();
                } else {
                    $id = (int) $existing['id'];
                    $owner = (int) ($existing['created_by'] ?? 0) ?: $userId;
                    $this->db->createCommand(
                        'UPDATE {{%home_section}} SET type = :type, title = :title, subtitle = :subtitle,
                            content = :content, sort_order = :sort_order, status = :status,
                            created_by = :created_by, updated_by = :updated_by, updated_at = :updated_at WHERE id = :id',
                        [
                            ':type' => $data['type'], ':title' => $data['title'], ':subtitle' => $data['subtitle'],
                            ':content' => $data['content'], ':sort_order' => $data['sort_order'], ':status' => $data['status'],
                            ':created_by' => $owner, ':updated_by' => $userId, ':updated_at' => $now, ':id' => $id,
                        ],
                    )->execute();
                }
                $this->saveTranslations('home-section', $id, $translations, $errors);
                return $errors === [] ? $id : false;
        }

        return false;
    }

    private function pageBindings(array $data, int $userId, int $now, ?int $id): array
    {
        $bindings = [
            ':title' => $data['title'], ':slug' => $data['slug'], ':summary' => $data['summary'],
            ':content' => $data['content'], ':status' => $data['status'],
            ':publish_at' => $data['publish_at'], ':unpublish_at' => $data['unpublish_at'],
            ':featured_media_id' => $data['featured_media_id'], ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'], ':seo_keywords' => $data['seo_keywords'],
            ':canonical_url' => $data['canonical_url'], ':robots' => $data['robots'],
            ':created_by' => $userId, ':updated_by' => $userId, ':created_at' => $now, ':updated_at' => $now,
        ];
        if ($id !== null) {
            $bindings[':id'] = $id;
        }

        return $bindings;
    }

    private function restorePage(int $id, array $existing): void
    {
        $this->db->createCommand(
            'UPDATE {{%page}} SET title = :title, slug = :slug, summary = :summary, content = :content,
                status = :status, publish_at = :publish_at, unpublish_at = :unpublish_at,
                featured_media_id = :featured_media_id, seo_title = :seo_title, seo_description = :seo_description,
                seo_keywords = :seo_keywords, canonical_url = :canonical_url, robots = :robots,
                created_by = :created_by, updated_by = :updated_by, updated_at = :updated_at WHERE id = :id',
            [
                ':title' => $existing['title'], ':slug' => $existing['slug'], ':summary' => $existing['summary'],
                ':content' => $existing['content'], ':status' => $existing['status'],
                ':publish_at' => $existing['publish_at'], ':unpublish_at' => $existing['unpublish_at'],
                ':featured_media_id' => $existing['featured_media_id'], ':seo_title' => $existing['seo_title'],
                ':seo_description' => $existing['seo_description'], ':seo_keywords' => $existing['seo_keywords'],
                ':canonical_url' => $existing['canonical_url'], ':robots' => $existing['robots'],
                ':created_by' => $existing['created_by'], ':updated_by' => $existing['updated_by'],
                ':updated_at' => $existing['updated_at'], ':id' => $id,
            ],
        )->execute();
    }

    private function delete(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->requestId($request);
        if ($id === null) {
            return $this->textResponse(404, 'Not Found');
        }
        $row = $this->findRow($controller, $id);
        if ($row === null) {
            return $this->textResponse(404, 'Not Found');
        }
        $entity = $this->entity($controller);
        $table = $this->table($controller);

        if ($controller === 'carousel') {
            $image = (string) ($row['image'] ?? '');
            if ($image !== '') {
                $path = $this->webroot . '/' . ltrim(str_replace('\\', '/', $image), '/');
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
        if ($controller === 'sample') {
            $image = (string) ($row['image'] ?? '');
            if ($image !== '') {
                $path = $this->webroot . '/upload/image/' . basename($image);
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
        $this->db->transaction(function () use ($controller, $table, $entity, $id): void {
            if ($controller === 'blog') {
                $this->db->createCommand('DELETE FROM {{%blog_post_tag}} WHERE post_id = :id', [':id' => $id])->execute();
            }
            $this->db->createCommand('DELETE FROM ' . $this->quotedTable($table) . ' WHERE id = :id', [':id' => $id])->execute();
            $this->db->createCommand(
                'DELETE FROM {{%content_translation}} WHERE entity_type = :type AND entity_id = :id',
                [':type' => $entity, ':id' => $id],
            )->execute();
        });

        $flash = [
            'page' => 'Page deleted.',
            'menu' => 'Menu item deleted.',
            'home-section' => 'Section deleted.',
        ][$controller] ?? null;
        if ($flash !== null) {
            $this->flash('success', $this->t($flash));
        }
        $redirect = match ($controller) {
            'sample' => '/admin/sample/index',
            default => '/admin/' . $controller . '/index',
        };

        return $this->redirect($redirect);
    }

    private function blogIndex(array $query, int $page, ?int $categoryId): ResponseInterface
    {
        $filters = is_array($query['BlogSearch'] ?? null) ? $query['BlogSearch'] : [];
        $where = '';
        $bindings = [];
        $valid = true;
        if ($categoryId !== null) {
            $where = 'blog_post.category_id = :routeCategory';
            $bindings[':routeCategory'] = $categoryId;
        } else {
            $parts = [];
            foreach (['id', 'user_id', 'category_id'] as $field) {
                $value = $filters[$field] ?? null;
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }
                if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string) $value)) {
                    $valid = false;
                    break;
                }
                $parts[] = 'blog_post.' . $field . ' = :filter_' . $field;
                $bindings[':filter_' . $field] = (int) $value;
            }
            if ($valid) {
                foreach (['title', 'description', 'content', 'keywords'] as $field) {
                    $value = $filters[$field] ?? null;
                    if (is_scalar($value) && trim((string) $value) !== '') {
                        $parts[] = 'blog_post.' . $field . ' LIKE :filter_' . $field;
                        $bindings[':filter_' . $field] = '%' . (string) $value . '%';
                    } elseif (is_array($value) && $value !== []) {
                        $valid = false;
                        break;
                    }
                }
            }
            if ($valid && is_scalar($filters['created_at'] ?? null) && trim((string) $filters['created_at']) !== '') {
                $parts[] = 'blog_post.created_at = :filter_created_at';
                $bindings[':filter_created_at'] = (string) $filters['created_at'];
            }
            if ($valid && is_scalar($filters['tag'] ?? null) && trim((string) $filters['tag']) !== '') {
                $parts[] = 'EXISTS (SELECT 1 FROM {{%blog_post_tag}} bpt INNER JOIN {{%blog_tag}} bt ON bt.id = bpt.tag_id
                    WHERE bpt.post_id = blog_post.id AND bt.slug = :filter_tag)';
                $bindings[':filter_tag'] = (string) $filters['tag'];
            }
            if ($valid) {
                $where = $parts === [] ? '1=1' : implode(' AND ', $parts);
            }
        }
        if (!$valid) {
            $where = '1=1';
            $bindings = [];
        }

        $order = 'blog_post.created_at DESC, blog_post.id DESC';
        $sort = $categoryId === null ? ($query['sort'] ?? null) : null;
        $sortColumns = ['id', 'user_id', 'category_id', 'title', 'description', 'content', 'keywords', 'created_at'];
        if (is_string($sort) && $sort !== '') {
            $descending = str_starts_with($sort, '-');
            $sortField = ltrim($sort, '-');
            if (in_array($sortField, $sortColumns, true)) {
                $order = 'blog_post.' . $sortField . ' ' . ($descending ? 'DESC' : 'ASC');
            }
        }
        $count = (int) $this->db->createCommand(
            'SELECT COUNT(*) FROM {{%blog_post}} blog_post WHERE ' . $where,
            $bindings,
        )->queryScalar();
        $rows = $this->db->createCommand(
            'SELECT blog_post.*, c.title AS category_title, u.username FROM {{%blog_post}} blog_post
             LEFT JOIN {{%blog_category}} c ON c.id = blog_post.category_id
             LEFT JOIN {{%user}} u ON u.id = blog_post.user_id
             WHERE ' . $where . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset',
            $bindings + [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'cells' => [
                    $this->e((string) $row['title']),
                    $this->e((string) ($row['category_title'] ?? '')),
                    $this->e((string) ($row['username'] ?? '')),
                    $this->e($this->formatTimestamp($row['created_at'])),
                ],
                'viewUrl' => '/admin/blog/view?id=' . (int) $row['id'],
            ];
        }
        $searchFields = [
            ['name' => 'BlogSearch[id]', 'label' => 'ID', 'value' => $this->scalarOrEmpty($filters['id'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[user_id]', 'label' => 'User ID', 'value' => $this->scalarOrEmpty($filters['user_id'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[category_id]', 'label' => 'Category', 'value' => $this->scalarOrEmpty($filters['category_id'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[title]', 'label' => 'Title', 'value' => $this->scalarOrEmpty($filters['title'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[description]', 'label' => 'Summery', 'value' => $this->scalarOrEmpty($filters['description'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[content]', 'label' => 'Main Content', 'value' => $this->scalarOrEmpty($filters['content'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[keywords]', 'label' => 'Key Word', 'value' => $this->scalarOrEmpty($filters['keywords'] ?? null), 'type' => 'text'],
            ['name' => 'BlogSearch[tag]', 'label' => 'Tag', 'value' => $this->scalarOrEmpty($filters['tag'] ?? null), 'type' => 'text'],
        ];

        return $this->renderIndex('blog', $this->t('Blogs'), ['Title', 'Category', 'User ID', 'Create Datetime'], $items, [
            'create' => ['url' => '/admin/blog/create', 'label' => $this->t('Create Post')],
            'search' => ['action' => '/admin/blog/index', 'fields' => $searchFields, 'submit' => $this->t('Search')],
            'pagination' => $this->pagination($page, $count, $query),
        ]);
    }

    private function blogCategory(ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->requestId($request);
        if ($id === null) {
            return $this->textResponse(404, 'Not Found');
        }

        return $this->blogIndex($request->getQueryParams(), 1, $id);
    }

    private function blogView(ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->requestId($request);
        if ($id === null) {
            return $this->textResponse(404, 'Not Found');
        }
        $row = $this->findRow('blog', $id);
        if ($row === null) {
            return $this->textResponse(404, 'Not Found');
        }
        $translations = $this->translationsFor('blog', $id);
        $tags = $this->db->createCommand(
            'SELECT bt.name FROM {{%blog_tag}} bt INNER JOIN {{%blog_post_tag}} bpt ON bpt.tag_id = bt.id
             WHERE bpt.post_id = :id ORDER BY bt.name ASC',
            [':id' => $id],
        )->queryColumn();
        $html = $this->views->renderPartial('admin/view', [
            'title' => (string) $row['title'],
            'direction' => 'rtl',
            'locale' => 'fa-IR',
            'flashMessages' => $this->consumeFlash(),
            'fields' => [
                ['label' => $this->t('Title'), 'value' => (string) $row['title']],
                ['label' => $this->t('Summery'), 'value' => (string) ($row['description'] ?? '')],
                ['label' => $this->t('Main Content'), 'value' => (string) ($row['content'] ?? '')],
                ['label' => $this->t('Key Word'), 'value' => (string) ($row['keywords'] ?? '')],
                ['label' => $this->t('Hashtags'), 'value' => $tags === [] ? '' : '# ' . implode(', # ', $tags)],
                ['label' => $this->t('Categories'), 'value' => (string) (($this->findRow('category', (int) $row['category_id'])['title'] ?? '') ?: '')],
            ],
            'english' => $translations,
            'editUrl' => '/admin/blog/update?id=' . $id,
            'backUrl' => '/admin/blog/index',
            'csrfToken' => $this->csrfToken->getValue(),
            'shell' => $this->adminShell('blog'),
            'labels' => ['Admin panel' => $this->t('Admin panel'), 'Logout' => $this->t('Logout')],
        ], 'fa-IR');

        return $this->htmlResponse(200, $html);
    }

    private function reorder(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        $body = $this->arrayBody($request);
        $raw = $body['ids'] ?? '';
        $ids = is_string($raw) ? json_decode($raw, true) : null;
        $message = $controller === 'faqs' ? 'Invalid FAQ order.' : 'Invalid carousel order.';
        if (!is_array($ids) || $ids === []) {
            return $this->errorResponse(400, $this->t($message));
        }
        if ($controller === 'carousel') {
            if (count($ids) !== count(array_unique(array_map('strval', $ids)))) {
                return $this->errorResponse(400, $this->t($message));
            }
        }
        $ids = array_map('intval', $ids);
        $table = $controller === 'faqs' ? 'faq' : 'carousel';
        if ($controller === 'carousel') {
            $existing = $this->db->createCommand('SELECT id FROM {{%carousel}}')->queryColumn();
            $existing = array_map('intval', $existing);
            if (count(array_diff($ids, $existing)) > 0 || count($existing) !== count($ids)) {
                return $this->errorResponse(400, $this->t($message));
            }
        }
        $this->db->transaction(function () use ($table, $ids): void {
            foreach ($ids as $position => $id) {
                $this->db->createCommand(
                    'UPDATE ' . $this->quotedTable($table) . ' SET sort_order = :order WHERE id = :id',
                    [':order' => ($position + 1) * 10, ':id' => $id],
                )->execute();
            }
        });

        return $this->jsonResponse(['success' => true]);
    }

    private function organize(ServerRequestInterface $request): ResponseInterface
    {
        $body = $this->arrayBody($request);
        $raw = $body['items'] ?? '';
        $items = is_string($raw) ? json_decode($raw, true) : null;
        $message = $this->t('Invalid section order.');
        if (!is_array($items)) {
            return $this->errorResponse(400, $message);
        }
        $existing = $this->db->createCommand('SELECT id FROM {{%home_section}}')->queryColumn();
        $existingIds = array_map('intval', $existing);
        if (count($items) !== count($existingIds)) {
            return $this->errorResponse(400, $message);
        }
        $seen = [];
        $parsed = [];
        foreach ($items as $position => $item) {
            if (!is_array($item)) {
                return $this->errorResponse(400, $message);
            }
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || !in_array((int) $id, $existingIds, true) || isset($seen[(int) $id])) {
                return $this->errorResponse(400, $message);
            }
            $seen[(int) $id] = true;
            $parsed[] = ['id' => (int) $id, 'enabled' => empty($item['enabled']) ? 0 : 1];
        }
        if (count($seen) !== count($existingIds)) {
            return $this->errorResponse(400, $message);
        }
        $userId = (int) $this->currentUser->getId();
        $now = time();
        $this->db->transaction(function () use ($parsed, $userId, $now): void {
            foreach ($parsed as $position => $item) {
                $this->db->createCommand(
                    'UPDATE {{%home_section}} SET sort_order = :order, status = :status, updated_by = :updated_by,
                        updated_at = :updated_at WHERE id = :id',
                    [
                        ':order' => ($position + 1) * 10, ':status' => $item['enabled'],
                        ':updated_by' => $userId, ':updated_at' => $now, ':id' => $item['id'],
                    ],
                )->execute();
            }
        });

        return $this->jsonResponse(['success' => true]);
    }

    private function dashboard(): ResponseInterface
    {
        $userId = (int) $this->currentUser->getId();
        $count = fn(string $table): int => (int) $this->db->createCommand('SELECT COUNT(*) FROM ' . $this->quotedTable($table))->queryScalar();
        $can = fn(string $permission): bool => $this->currentUser->can($permission);
        $counts = [
            'posts' => $count('blog_post'),
            'samples' => $count('portfolio_item'),
            'contacts' => $can('viewSubmissions') ? $count('contact_submission') : null,
            'orders' => $can('viewSubmissions') ? $count('order_submission') : null,
            'opportunities' => $can('viewSubmissions') ? $count('opportunity_submission') : null,
            'pages' => $can('managePages') ? $count('page') : null,
            'media' => $can('manageMedia') ? $count('media') : null,
            'faqs' => $can('manageContent') ? $count('faq') : null,
            'users' => $can('manageUsers') ? $count('user') : null,
        ];
        $layout = $this->layoutFor($userId === null ? 0 : (int) $userId);
        $latestPosts = $this->db->createCommand(
            'SELECT p.id, p.title, p.created_at, c.title AS category_title, u.username
             FROM {{%blog_post}} p LEFT JOIN {{%blog_category}} c ON c.id = p.category_id
             LEFT JOIN {{%user}} u ON u.id = p.user_id
             ORDER BY p.created_at DESC, p.id DESC LIMIT 5',
        )->queryAll();
        $latestContacts = $can('viewSubmissions')
            ? $this->db->createCommand(
                'SELECT id, name, email, subject, created_at FROM {{%contact_submission}} ORDER BY created_at DESC, id DESC LIMIT 5',
            )->queryAll()
            : [];
        $maintenance = $this->systemSetting('maintenance_enabled', '0');
        $calendar = $this->systemSetting('date_calendar', 'gregorian');
        $html = $this->views->renderPartial('admin/dashboard', [
            'direction' => 'rtl',
            'locale' => 'fa-IR',
            'flashMessages' => $this->consumeFlash(),
            'title' => $this->t('Dashboard'),
            'csrfToken' => $this->csrfToken->getValue(),
            'shell' => $this->adminShell('dashboard'),
            'labels' => ['Admin panel' => $this->t('Admin panel'), 'Logout' => $this->t('Logout')],
            'analyticsLabels' => [
                'Audience overview' => $this->t('Audience overview'),
                'Unique visitors' => $this->t('Unique visitors'),
                'Page views' => $this->t('Page views'),
                'New inquiries' => $this->t('New inquiries'),
                'Pages per visitor' => $this->t('Pages per visitor'),
                'Visitor-to-inquiry rate' => $this->t('Visitor-to-inquiry rate'),
                'Last {days} days' => $this->t('Last {days} days', ['days' => 30]),
                'Daily page views' => $this->t('Daily page views'),
                'Most visited pages' => $this->t('Most visited pages'),
                'No visitor data has been recorded yet.' => $this->t('No visitor data has been recorded yet.'),
            ],
            'widgetLabels' => [
                'metrics' => $this->t('Site statistics'),
                'analytics' => $this->t('Visitor analytics'),
                'quick_actions' => $this->t('Quick actions'),
                'recent_activity' => $this->t('Recent activity'),
                'system_status' => $this->t('System status'),
            ],
            'metricMeta' => [
                'posts' => [$this->t('Blog'), '/admin/blog/index'],
                'samples' => [$this->t('Sample Project'), '/admin/sample/index'],
                'contacts' => [$this->t('Contact'), '/admin/contact/index'],
                'orders' => [$this->t('Service requests'), '/admin/order/index'],
                'opportunities' => [$this->t('Job opportunity'), '/admin/opportunity/index'],
                'pages' => [$this->t('Dynamic pages'), '/admin/page/index'],
                'media' => [$this->t('Media library'), '/admin/media/index'],
                'faqs' => [$this->t('FAQ management'), '/admin/faqs/index'],
                'users' => [$this->t('Users'), '/admin/user/index'],
            ],
            'quickLinkMeta' => [
                'create_post' => [$this->t('Create Post'), '/admin/blog/create'],
                'create_sample' => [$this->t('Create Sample'), '/admin/sample/create'],
                'pages' => [$this->t('Dynamic pages'), '/admin/page/index'],
                'media' => [$this->t('Media library'), '/admin/media/index'],
                'menus' => [$this->t('Menu management'), '/admin/menu/index'],
                'faqs' => [$this->t('FAQ management'), '/admin/faqs/index'],
                'users' => [$this->t('User Management'), '/admin/user/index'],
                'settings' => [$this->t('General settings'), '/admin/setting/index'],
                'system' => [$this->t('System'), '/admin/setting/system'],
            ],
            'counts' => $counts,
            'layout' => $layout,
            'latestPosts' => $latestPosts,
            'latestContacts' => $latestContacts,
            'systemStatus' => [
                'maintenance' => filter_var($maintenance, FILTER_VALIDATE_BOOLEAN),
                'calendar' => $calendar,
                'environment' => strtoupper((string) (getenv('APP_ENV') ?: 'prod')),
            ],
            'analyticsAvailable' => $can('viewAnalytics'),
            'analytics' => $can('viewAnalytics') ? (new VisitorReport($this->db))->dashboard(30) : null,
            'quickLinkPermissions' => [
                'create_post' => $can('manageContent'),
                'create_sample' => $can('manageContent'),
                'pages' => $can('managePages'),
                'media' => $can('manageMedia'),
                'menus' => $can('manageMenus'),
                'faqs' => $can('manageContent'),
                'users' => $can('manageUsers'),
                'settings' => $can('manageSettings'),
                'system' => $can('manageSystem'),
            ],
        ], 'fa-IR');

        return $this->htmlResponse(200, $html);
    }

    private function adminShell(string $active): array
    {
        $can = fn(string $permission): bool => $this->currentUser->can($permission);
        $identity = $this->currentUser->getIdentity();
        $name = '';
        $username = '';
        if ($identity !== null) {
            $id = (int) $identity->getId();
            $row = $this->db->createCommand('SELECT username, full_name FROM {{%user}} WHERE id = :id LIMIT 1', [':id' => $id])->queryOne();
            if (is_array($row)) {
                $username = (string) ($row['username'] ?? '');
                $name = trim((string) ($row['full_name'] ?? '')) ?: $username;
            }
        }
        $groups = [[
            'label' => null,
            'items' => [['label' => $this->t('Dashboard'), 'href' => '/admin', 'key' => 'dashboard']],
        ]];
        $structure = [];
        if ($can('manageContent')) {
            $structure[] = ['label' => $this->t('Homepage sections'), 'href' => '/admin/home-section/index', 'key' => 'home-section'];
            $structure[] = ['label' => $this->t('Carousel'), 'href' => '/admin/carousel/index', 'key' => 'carousel'];
        }
        if ($can('manageMenus')) {
            $structure[] = ['label' => $this->t('Menu management'), 'href' => '/admin/menu/index', 'key' => 'menu'];
        }
        if ($can('managePages')) {
            $structure[] = ['label' => $this->t('Dynamic pages'), 'href' => '/admin/page/index', 'key' => 'page'];
        }
        if ($structure !== []) {
            $groups[] = ['label' => $this->t('Site structure'), 'items' => $structure];
        }
        $content = [];
        if ($can('manageContent')) {
            $content[] = ['label' => $this->t('Blog'), 'href' => '/admin/blog/index', 'key' => 'blog'];
            $content[] = ['label' => $this->t('Category'), 'href' => '/admin/category/index', 'key' => 'category'];
            $content[] = ['label' => $this->t('Sample Project'), 'href' => '/admin/sample/index', 'key' => 'sample'];
            $content[] = ['label' => $this->t('FAQ management'), 'href' => '/admin/faqs/index', 'key' => 'faqs'];
        }
        if ($content !== []) {
            $groups[] = ['label' => $this->t('Content'), 'items' => $content];
        }

        return [
            'active' => $active,
            'siteName' => 'KamanCMS',
            'user' => ['name' => $name, 'username' => $username === '' ? '' : '@' . $username, 'initial' => $name === '' ? '' : mb_strtoupper(mb_substr($name, 0, 1))],
            'groups' => $groups,
        ];
    }

    private function dashboardLayout(ServerRequestInterface $request): ResponseInterface
    {
        $body = $this->arrayBody($request);
        $raw = $body['layout'] ?? '';
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return $this->errorResponse(400, $this->t('Invalid dashboard layout.'));
        }
        $layout = $this->normalizeLayout($decoded);
        $userId = (int) ((int) $this->currentUser->getId() ?? 0);
        $now = time();
        $existing = $this->db->createCommand(
            'SELECT user_id FROM {{%dashboard_preference}} WHERE user_id = :id',
            [':id' => $userId],
        )->queryScalar();
        if ($existing === false || $existing === null) {
            $this->db->createCommand(
                'INSERT INTO {{%dashboard_preference}} (user_id, layout_json, updated_at) VALUES (:id, :layout, :updated_at)',
                [':id' => $userId, ':layout' => json_encode($layout, JSON_UNESCAPED_SLASHES), ':updated_at' => $now],
            )->execute();
        } else {
            $this->db->createCommand(
                'UPDATE {{%dashboard_preference}} SET layout_json = :layout, updated_at = :updated_at WHERE user_id = :id',
                [':layout' => json_encode($layout, JSON_UNESCAPED_SLASHES), ':updated_at' => $now, ':id' => $userId],
            )->execute();
        }

        return $this->jsonResponse(['success' => true, 'layout' => $layout]);
    }

    private function layoutFor(int $userId): array
    {
        $row = $this->db->createCommand(
            'SELECT layout_json FROM {{%dashboard_preference}} WHERE user_id = :id',
            [':id' => $userId],
        )->queryOne();
        $saved = is_array($row) ? json_decode((string) $row['layout_json'], true) : null;

        return $this->normalizeLayout(is_array($saved) ? $saved : []);
    }

    private function normalizeLayout(array $layout): array
    {
        $order = array_values(array_unique(array_intersect(
            is_array($layout['order'] ?? null) ? $layout['order'] : [],
            self::WIDGETS,
        )));
        foreach (self::WIDGETS as $widget) {
            if (!in_array($widget, $order, true)) {
                $order[] = $widget;
            }
        }
        $hidden = array_values(array_unique(array_intersect(
            is_array($layout['hidden'] ?? null) ? $layout['hidden'] : [],
            self::WIDGETS,
        )));
        if (count($hidden) === count(self::WIDGETS)) {
            $hidden = [];
        }
        $collapsed = array_values(array_unique(array_intersect(
            is_array($layout['collapsed'] ?? null) ? $layout['collapsed'] : [],
            self::WIDGETS,
        )));
        $quickLinks = is_array($layout['quick_links'] ?? null)
            ? $layout['quick_links']
            : ['create_post', 'create_sample', 'settings'];

        return [
            'order' => $order,
            'hidden' => $hidden,
            'collapsed' => $collapsed,
            'quick_links' => array_values(array_unique(array_intersect($quickLinks, self::QUICK_LINKS))),
        ];
    }

    private function systemSetting(string $key, string $default): string
    {
        try {
            $value = $this->db->createCommand(
                'SELECT value FROM {{%system_setting}} WHERE `key` = :key LIMIT 1',
                [':key' => $key],
            )->queryScalar();
        } catch (\Throwable) {
            return $default;
        }

        return $value === false || $value === null ? $default : (string) $value;
    }

    private function formDataFromPost(string $controller, array $body, array $base): array
    {
        $model = $this->modelClass($controller);
        $input = is_array($body[$model] ?? null) ? $body[$model] : [];
        $translations = is_array($body['translations']['en'] ?? null) ? $body['translations']['en'] : [];
        $data = $base;
        $data['_en'] = $base['_en'] ?? [];
        foreach ($translations as $attribute => $value) {
            if (is_scalar($value) || $value === null) {
                $data['_en'][(string) $attribute] = (string) $value;
            }
        }
        $input = array_map(static fn($value) => is_scalar($value) || $value === null ? $value : null, $input);

        switch ($controller) {
            case 'page':
                foreach (['title', 'slug', 'summary', 'content', 'status', 'seo_title', 'seo_description', 'seo_keywords', 'canonical_url', 'robots'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                if (array_key_exists('publish_at', $input)) {
                    $data['publish_at'] = $this->filterTimestamp($input['publish_at']);
                }
                if (array_key_exists('unpublish_at', $input)) {
                    $data['unpublish_at'] = $this->filterTimestamp($input['unpublish_at']);
                }
                if (array_key_exists('featured_media_id', $input)) {
                    $value = trim((string) ($input['featured_media_id'] ?? ''));
                    $data['featured_media_id'] = $value === '' ? null : (int) $value;
                }
                break;
            case 'category':
                if (array_key_exists('title', $input)) {
                    $data['title'] = (string) ($input['title'] ?? '');
                }
                break;
            case 'blog':
                foreach (['title', 'description', 'content', 'keywords', 'hashtags'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                if (array_key_exists('category_id', $input)) {
                    $data['category_id'] = trim((string) ($input['category_id'] ?? ''));
                }
                break;
            case 'faqs':
                foreach (['question', 'answer'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                foreach (['sort_order', 'status'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (int) ($input[$field] ?? 0);
                    }
                }
                break;
            case 'sample':
                foreach (['title', 'content', 'link_url', 'link_label'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                break;
            case 'menu':
                foreach (['label', 'url', 'location', 'target'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                if (array_key_exists('parent_id', $input)) {
                    $value = trim((string) ($input['parent_id'] ?? ''));
                    $data['parent_id'] = $value === '' ? null : (int) $value;
                }
                foreach (['sort_order', 'status'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (int) ($input[$field] ?? 0);
                    }
                }
                break;
            case 'carousel':
                foreach (['title', 'text', 'link', 'eyebrow', 'primary_button_label', 'secondary_link', 'secondary_button_label'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                foreach (['show_content', 'status'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (int) ($input[$field] ?? 0);
                    }
                }
                break;
            case 'home-section':
                foreach (['type', 'title', 'subtitle', 'content'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (string) ($input[$field] ?? '');
                    }
                }
                foreach (['sort_order', 'status'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $data[$field] = (int) ($input[$field] ?? 0);
                    }
                }
                break;
        }

        return $data;
    }

    private function filterTimestamp(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (int) $value;
        }
        $parsed = strtotime((string) $value);

        return $parsed === false ? null : $parsed;
    }

    private function validateForm(string $controller, array $data, ?int $id): array
    {
        $errors = [];
        $t = fn(string $message, array $params = []): string => $this->t($message, $params);
        $blank = fn(string $label): string => $t('{attribute} cannot be blank.', ['attribute' => $this->t($label)]);

        switch ($controller) {
            case 'page':
                if (trim((string) ($data['title'] ?? '')) === '') {
                    $errors[] = $blank('Page title');
                } elseif (mb_strlen((string) ($data['title'] ?? '')) > 255) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Page title'), 'max' => 255]);
                }
                if (trim((string) ($data['slug'] ?? '')) === '') {
                    $errors[] = $blank('Slug');
                }
                if (!in_array($data['status'], ['draft', 'published', 'scheduled'], true)) {
                    $errors[] = $t('Publication status is invalid.');
                }
                if (trim((string) ($data['slug'] ?? '')) !== '') {
                    $slug = trim((string) ($data['slug'] ?? ''));
                    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                        $errors[] = $t('Use lowercase Latin letters, numbers and hyphens only.');
                    } elseif (in_array($slug, self::RESERVED_SLUGS, true)) {
                        $errors[] = $t('This slug is reserved by the application.');
                    } else {
                        $duplicate = $this->db->createCommand(
                            'SELECT id FROM {{%page}} WHERE slug = :slug AND id <> :id LIMIT 1',
                            [':slug' => $slug, ':id' => $id ?? 0],
                        )->queryScalar();
                        if ($duplicate !== false && $duplicate !== null) {
                            $errors[] = $t('{attribute} "{value}" has already been taken.', ['attribute' => $this->t('Slug'), 'value' => $slug]);
                        }
                    }
                }
                if (mb_strlen((string) ($data['slug'] ?? '')) > 180) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Slug'), 'max' => 180]);
                }
                if (
                    mb_strlen((string) ($data['seo_title'] ?? '')) > 255 || mb_strlen((string) ($data['seo_description'] ?? '')) > 320
                    || mb_strlen((string) ($data['seo_keywords'] ?? '')) > 500 || mb_strlen((string) ($data['canonical_url'] ?? '')) > 500
                ) {
                    $errors[] = $t('One of the SEO fields is too long.');
                }
                if (!in_array($data['robots'], ['index,follow', 'noindex,follow', 'noindex,nofollow'], true)) {
                    $errors[] = $t('Robots directive is invalid.');
                }
                if (trim((string) ($data['canonical_url'] ?? '')) !== '') {
                    $scheme = parse_url($data['canonical_url'], PHP_URL_SCHEME);
                    if (
                        !filter_var($data['canonical_url'], FILTER_VALIDATE_URL)
                        || !in_array(strtolower((string) $scheme), ['http', 'https'], true)
                    ) {
                        $errors[] = $t('{attribute} is not a valid URL.', ['attribute' => $this->t('Canonical URL')]);
                    }
                }
                if ($data['status'] === 'scheduled' && $data['publish_at'] === null) {
                    $errors[] = $blank('Publish at');
                }
                if ($data['publish_at'] !== null && $data['unpublish_at'] !== null && $data['unpublish_at'] <= $data['publish_at']) {
                    $errors[] = $t('Unpublish time must be later than publish time.');
                }
                if ($data['featured_media_id'] !== null) {
                    if (
                        $data['featured_media_id'] < 1 || $this->db->createCommand(
                            'SELECT id FROM {{%media}} WHERE id = :id LIMIT 1',
                            [':id' => $data['featured_media_id']],
                        )->queryScalar() === false
                    ) {
                        $errors[] = $t('Featured media is invalid.');
                    }
                }
                break;
            case 'category':
                if (trim((string) ($data['title'] ?? '')) === '') {
                    $errors[] = $blank('Title');
                } elseif (mb_strlen((string) ($data['title'] ?? '')) > 255) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Title'), 'max' => 255]);
                }
                break;
            case 'blog':
                if (trim((string) ($data['title'] ?? '')) === '') {
                    $errors[] = $blank('Title');
                } elseif (mb_strlen((string) ($data['title'] ?? '')) > 255) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Title'), 'max' => 255]);
                }
                if (trim((string) $data['category_id']) === '') {
                    $errors[] = $blank('Category');
                } elseif (!preg_match('/^-?\d+$/', (string) $data['category_id']) || (int) $data['category_id'] < 1) {
                    $errors[] = $t('Category must be an integer.');
                }
                if (mb_strlen((string) ($data['keywords'] ?? '')) > 255) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Key Word'), 'max' => 255]);
                }
                if (mb_strlen((string) ($data['hashtags'] ?? '')) > 500) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Hashtags'), 'max' => 500]);
                }
                break;
            case 'faqs':
                if (trim((string) ($data['question'] ?? '')) === '') {
                    $errors[] = $blank('Question');
                } elseif (mb_strlen((string) ($data['question'] ?? '')) > 150) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Question'), 'max' => 150]);
                }
                if (trim((string) ($data['answer'] ?? '')) === '') {
                    $errors[] = $blank('Respons');
                }
                break;
            case 'sample':
                if (mb_strlen((string) ($data['title'] ?? '')) > 150) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Title'), 'max' => 150]);
                }
                if (mb_strlen((string) ($data['link_url'] ?? '')) > 255 || mb_strlen((string) ($data['image'] ?? '')) > 255) {
                    $errors[] = $t('One of the sample fields is too long.');
                }
                if (mb_strlen((string) ($data['link_label'] ?? '')) > 100) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Url Display Name'), 'max' => 100]);
                }
                break;
            case 'menu':
                if (trim((string) ($data['label'] ?? '')) === '') {
                    $errors[] = $blank('Menu label');
                } elseif (mb_strlen((string) ($data['label'] ?? '')) > 120) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Menu label'), 'max' => 120]);
                }
                if (trim((string) ($data['url'] ?? '')) === '') {
                    $errors[] = $blank('Menu URL');
                } elseif (mb_strlen((string) ($data['url'] ?? '')) > 500) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Menu URL'), 'max' => 500]);
                }
                if ($data['location'] === '') {
                    $errors[] = $blank('Menu location');
                } elseif (!in_array($data['location'], ['main', 'footer'], true)) {
                    $errors[] = $t('Menu location is invalid.');
                }
                if ($data['target'] === '') {
                    $errors[] = $blank('Link target');
                } elseif (!in_array($data['target'], ['_self', '_blank'], true)) {
                    $errors[] = $t('Link target is invalid.');
                }
                $url = trim((string) ($data['url'] ?? ''));
                if ($url !== '' && !(str_starts_with($url, '/') || str_starts_with($url, '#'))) {
                    $scheme = parse_url($url, PHP_URL_SCHEME);
                    if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                        $errors[] = $t('Enter an internal path or a valid HTTP(S) URL.');
                    }
                }
                if ($data['parent_id'] !== null) {
                    if ($id !== null && $data['parent_id'] === $id) {
                        $errors[] = $t('An item cannot be its own parent.');
                    } elseif (
                        $this->db->createCommand(
                            'SELECT id FROM {{%menu_item}} WHERE id = :id LIMIT 1',
                            [':id' => $data['parent_id']],
                        )->queryScalar() === false
                    ) {
                        $errors[] = $t('Parent item is invalid.');
                    }
                }
                break;
            case 'carousel':
                if (trim((string) ($data['image'] ?? '')) === '') {
                    $errors[] = $t('Image is required.');
                }
                if (trim((string) ($data['title'] ?? '')) === '') {
                    // title is optional in the baseline model
                }
                foreach (['title' => 128, 'eyebrow' => 128, 'primary_button_label' => 128, 'secondary_button_label' => 128] as $field => $max) {
                    if (mb_strlen((string) ($data[$field] ?? '')) > $max) {
                        $errors[] = $t('One of the carousel fields is too long.');
                        break;
                    }
                }
                if (mb_strlen((string) ($data['link'] ?? '')) > 255 || mb_strlen((string) ($data['secondary_link'] ?? '')) > 255 || mb_strlen((string) ($data['image'] ?? '')) > 255) {
                    $errors[] = $t('One of the carousel fields is too long.');
                }
                foreach (['link' => 'Link', 'secondary_link' => 'Secondary link'] as $field => $label) {
                    $value = trim((string) ($data[$field] ?? ''));
                    if ($value !== '' && !preg_match('~^(?:https?://|/|#|mailto:).+~i', $value)) {
                        $errors[] = $t('Enter a valid public link.');
                    }
                }
                break;
            case 'home-section':
                if (trim((string) ($data['type'] ?? '')) === '') {
                    $errors[] = $blank('Section type');
                } elseif (!in_array($data['type'], self::HOME_TYPES, true)) {
                    $errors[] = $t('Section type is invalid.');
                }
                if (trim((string) ($data['title'] ?? '')) === '') {
                    $errors[] = $blank('Title');
                } elseif (mb_strlen((string) ($data['title'] ?? '')) > 255) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Title'), 'max' => 255]);
                }
                if (mb_strlen((string) ($data['subtitle'] ?? '')) > 500) {
                    $errors[] = $t('{attribute} should contain at most {max} characters.', ['attribute' => $this->t('Subtitle'), 'max' => 500]);
                }
                break;
        }

        // Page translation validation mirrors Page::saveTranslations.
        if ($controller === 'page') {
            $en = is_array($data['_en'] ?? null) ? $data['_en'] : [];
            if (isset($en['slug']) && trim((string) $en['slug']) !== '') {
                $slug = trim((string) $en['slug']);
                if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || in_array($slug, self::RESERVED_SLUGS, true)) {
                    $errors[] = $t('The translated slug is invalid or reserved.');
                } else {
                    $duplicate = $this->db->createCommand(
                        'SELECT entity_id FROM {{%content_translation}}
                         WHERE entity_type = :type AND language = :language AND attribute = :attribute AND value = :value AND entity_id <> :id LIMIT 1',
                        [':type' => 'Page', ':language' => 'en', ':attribute' => 'slug', ':value' => $slug, ':id' => $id ?? 0],
                    )->queryScalar();
                    if ($duplicate !== false && $duplicate !== null) {
                        $errors[] = $t('The translated slug has already been used.');
                    }
                }
            }
        }

        return $errors;
    }

    private function savePageTranslations(int $id, array $input, int $now, array &$errors): bool
    {
        if (!isset($input['slug']) || trim((string) $input['slug']) === '') {
            return true;
        }
        foreach (['title', 'slug', 'summary', 'content', 'seo_title', 'seo_description', 'seo_keywords'] as $attribute) {
            if (!array_key_exists($attribute, $input) || !is_scalar($input[$attribute])) {
                continue;
            }
            $value = trim((string) $input[$attribute]);
            $existing = $this->db->createCommand(
                'SELECT id FROM {{%content_translation}}
                 WHERE entity_type = :type AND entity_id = :id AND language = :language AND attribute = :attribute LIMIT 1',
                [':type' => 'Page', ':id' => $id, ':language' => 'en', ':attribute' => $attribute],
            )->queryScalar();
            if ($value === '') {
                if ($existing !== false && $existing !== null) {
                    $this->db->createCommand('DELETE FROM {{%content_translation}} WHERE id = :id', [':id' => $existing])->execute();
                }
            } elseif ($existing === false || $existing === null) {
                $this->db->createCommand(
                    'INSERT INTO {{%content_translation}} (entity_type, entity_id, language, attribute, value, updated_at)
                     VALUES (:type, :id, :language, :attribute, :value, :updated_at)',
                    [':type' => 'Page', ':id' => $id, ':language' => 'en', ':attribute' => $attribute, ':value' => $value, ':updated_at' => $now],
                )->execute();
            } else {
                $this->db->createCommand(
                    'UPDATE {{%content_translation}} SET value = :value, updated_at = :updated_at WHERE id = :id',
                    [':value' => $value, ':updated_at' => $now, ':id' => $existing],
                )->execute();
            }
        }

        return true;
    }

    private function saveTranslations(string $controller, int $id, array $translations, array &$errors): void
    {
        $attributes = $this->translatedAttributes($controller);
        $entity = $this->entity($controller);
        $now = time();
        $languages = $translations;
        if ($controller === 'page') {
            // Page has bespoke validation performed before persistence.
            return;
        }
        foreach ($languages as $language => $values) {
            if (!is_string($language) || !is_array($values)) {
                continue;
            }
            if (!in_array($language, ['en'], true)) {
                continue;
            }
            foreach ($attributes as $attribute) {
                if (!array_key_exists($attribute, $values) || !is_scalar($values[$attribute])) {
                    continue;
                }
                $value = trim((string) $values[$attribute]);
                $existing = $this->db->createCommand(
                    'SELECT id FROM {{%content_translation}}
                     WHERE entity_type = :type AND entity_id = :id AND language = :language AND attribute = :attribute LIMIT 1',
                    [':type' => $entity, ':id' => $id, ':language' => $language, ':attribute' => $attribute],
                )->queryScalar();
                if ($value === '') {
                    if ($existing !== false && $existing !== null) {
                        $this->db->createCommand('DELETE FROM {{%content_translation}} WHERE id = :id', [':id' => $existing])->execute();
                    }
                } elseif ($existing === false || $existing === null) {
                    $this->db->createCommand(
                        'INSERT INTO {{%content_translation}} (entity_type, entity_id, language, attribute, value, updated_at)
                         VALUES (:type, :id, :language, :attribute, :value, :updated_at)',
                        [':type' => $entity, ':id' => $id, ':language' => $language, ':attribute' => $attribute, ':value' => $value, ':updated_at' => $now],
                    )->execute();
                } else {
                    $this->db->createCommand(
                        'UPDATE {{%content_translation}} SET value = :value, updated_at = :updated_at WHERE id = :id',
                        [':value' => $value, ':updated_at' => $now, ':id' => $existing],
                    )->execute();
                }
            }
        }
    }

    private function syncBlogTags(int $postId, string $input): void
    {
        $names = preg_split('/[,،\s]+/u', $input, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $clean = [];
        foreach ($names as $name) {
            $name = ltrim(trim($name), '#');
            if ($name === '') {
                continue;
            }
            $clean[] = mb_substr($name, 0, 80);
        }
        $clean = array_slice(array_values(array_unique($clean)), 0, 20);
        $this->db->transaction(function () use ($postId, $clean): void {
            $this->db->createCommand('DELETE FROM {{%blog_post_tag}} WHERE post_id = :id', [':id' => $postId])->execute();
            foreach ($clean as $name) {
                $slug = trim((string) preg_replace('/[^\pL\pN]+/u', '-', mb_strtolower($name)), '-');
                if ($slug === '') {
                    $slug = sha1($name);
                }
                $tagId = $this->db->createCommand('SELECT id FROM {{%blog_tag}} WHERE slug = :slug LIMIT 1', [':slug' => $slug])->queryScalar();
                if ($tagId === false || $tagId === null) {
                    $this->db->createCommand(
                        'INSERT INTO {{%blog_tag}} (name, slug) VALUES (:name, :slug)',
                        [':name' => $name, ':slug' => $slug],
                    )->execute();
                    $tagId = (int) $this->db->getLastInsertID();
                }
                $exists = $this->db->createCommand(
                    'SELECT 1 FROM {{%blog_post_tag}} WHERE post_id = :post AND tag_id = :tag LIMIT 1',
                    [':post' => $postId, ':tag' => (int) $tagId],
                )->queryScalar();
                if ($exists === false) {
                    $this->db->createCommand(
                        'INSERT INTO {{%blog_post_tag}} (post_id, tag_id) VALUES (:post, :tag)',
                        [':post' => $postId, ':tag' => (int) $tagId],
                    )->execute();
                }
            }
        });
    }

    private function storeImage(UploadedFileInterface $upload): string|ResponseInterface
    {
        if ($upload->getError() !== UPLOAD_ERR_OK) {
            return $this->errorResponse(400, $this->t('File upload failed.'));
        }
        $size = $upload->getSize();
        if ($size !== null && $size > 5 * 1024 * 1024) {
            return $this->errorResponse(400, $this->t('The file is too big. Its size cannot exceed 5 MB.'));
        }
        $clientName = (string) $upload->getClientFilename();
        $extension = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
        if (!in_array($extension, $allowed, true)) {
            return $this->errorResponse(400, $this->t('Only files with these extensions are allowed: {extensions}.', ['extensions' => 'png, jpg, jpeg, gif, webp']));
        }
        $tmpPath = $upload->getStream()->getMetadata('uri');
        $mime = '';
        if (is_string($tmpPath) && is_file($tmpPath)) {
            $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
            $mime = is_string($detected) ? strtolower($detected) : '';
        }
        $allowedMimes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
        if (!in_array($mime, $allowedMimes, true)) {
            return $this->errorResponse(400, $this->t('Only files with these MIME types are allowed: {mimeTypes}.', ['mimeTypes' => implode(', ', $allowedMimes)]));
        }
        $directory = $this->webroot . '/upload/image';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return $this->errorResponse(500, 'Unable to store upload.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $upload->moveTo($directory . '/' . $name);

        return 'upload/image/' . $name;
    }

    private function uploadedFile(ServerRequestInterface $request, string $model, string $field): ?UploadedFileInterface
    {
        $files = $request->getUploadedFiles();
        $entry = $files[$model] ?? null;
        if (is_array($entry)) {
            $entry = $entry[$field] ?? null;
        }
        if ($entry instanceof UploadedFileInterface && $entry->getError() !== UPLOAD_ERR_NO_FILE) {
            return $entry;
        }

        return null;
    }

    private function savedRedirect(string $controller, int $id): ResponseInterface
    {
        $flash = [
            'page' => 'Page saved.',
            'faqs' => 'FAQ saved.',
            'menu' => 'Menu item saved.',
            'home-section' => 'Home section saved.',
        ][$controller] ?? null;
        if ($flash !== null) {
            $this->flash('success', $this->t($flash));
        }
        if ($controller === 'blog') {
            return $this->redirect('/admin/blog/view?id=' . $id);
        }
        $redirect = match ($controller) {
            'category' => '/admin/category/index',
            'sample' => '/admin/sample/index',
            default => '/admin/' . $controller . '/index',
        };

        return $this->redirect($redirect);
    }

    private function renderForm(string $controller, array $data, array $errors, ?int $id): ResponseInterface
    {
        $isNew = $id === null;
        $titleKey = [
            'page' => $isNew ? 'Create page' : 'Update page',
            'category' => $isNew ? 'Create Category' : 'Update',
            'blog' => $isNew ? 'Create Post' : 'Update',
            'faqs' => $isNew ? 'Create FAQ' : 'Update FAQ',
            'sample' => $isNew ? 'Create Sample' : 'Update',
            'menu' => $isNew ? 'Create menu item' : 'Update menu item',
            'carousel' => $isNew ? 'Create Carousel' : 'Update Carousel',
            'home-section' => $isNew ? 'Add section' : 'Update',
        ][$controller] ?? 'Update';
        $actionUrl = '/admin/' . $controller . '/' . ($isNew ? 'create' : 'update');
        if (!$isNew) {
            $actionUrl .= '?id=' . $id;
        }
        if ($controller === 'blog' && !$isNew) {
            $actionUrl = '/admin/blog/update?id=' . $id;
        }
        $params = [
            'title' => $this->t($titleKey),
            'actionUrl' => $actionUrl,
            'controller' => $controller,
            'data' => $data,
            'fields' => $this->fieldSpecs($controller, $data),
            'translations' => $this->translationSpecs($controller, is_array($data['_en'] ?? null) ? $data['_en'] : []),
            'errors' => $errors,
            'csrfToken' => $this->csrfToken->getValue(),
            'cancelUrl' => '/admin/' . $controller . '/index',
            'saveLabel' => $isNew && in_array($controller, ['category', 'blog'], true) ? $this->t('Send') : $this->t('Save'),
            'multipart' => in_array($controller, ['sample', 'carousel'], true),
            'shell' => $this->adminShell($controller),
            'labels' => ['Admin panel' => $this->t('Admin panel'), 'Logout' => $this->t('Logout')],
        ];
        $html = $this->views->renderPartial('admin/form', $this->formParams($params), 'fa-IR');

        return $this->htmlResponse(200, $html);
    }

    private function renderIndex(string $controller, string $title, array $columns, array $items, array $options = []): ResponseInterface
    {
        $html = $this->views->renderPartial('admin/index', [
            'direction' => 'rtl',
            'locale' => 'fa-IR',
            'title' => $title,
            'controller' => $controller,
            'columns' => array_map(fn(string $column): string => $this->t($column), $columns),
            'items' => $items,
            'flashMessages' => $this->consumeFlash(),
            'create' => $options['create'] ?? null,
            'inlineFormHtml' => $options['inlineFormHtml'] ?? null,
            'search' => $options['search'] ?? null,
            'sorter' => $options['sorter'] ?? null,
            'pagination' => $options['pagination'] ?? null,
            'sortFields' => $options['sortFields'] ?? [],
            'sortQuery' => $options['pagination']['query'] ?? [],
            'csrfToken' => $this->csrfToken->getValue(),
            'deleteLabel' => $this->t('Delete'),
            'updateLabel' => $this->t('Update'),
            'viewLabel' => $this->t('View'),
            'confirmDelete' => $this->t('Are you sure you want to delete this item?'),
            'shell' => $this->adminShell($controller),
            'labels' => ['Admin panel' => $this->t('Admin panel'), 'Logout' => $this->t('Logout')],
        ], 'fa-IR');

        return $this->htmlResponse(200, $html);
    }

    private function formParams(array $params): array
    {
        return array_merge([
            'direction' => 'rtl',
            'locale' => 'fa-IR',
            'csrfToken' => $this->csrfToken->getValue(),
            'errors' => [],
            'cancelUrl' => null,
            'saveLabel' => $this->t('Save'),
            'multipart' => false,
            'inline' => false,
        ], $params);
    }

    private function fieldSpecs(string $controller, array $data): array
    {
        $field = function (string $model, string $name, string $label, string $type = 'text', array $extra = []) use ($data): array {
            $value = $data[$name] ?? '';
            if ($type === 'checkbox') {
                $value = (int) $value;
            } elseif ($name === 'publish_at' || $name === 'unpublish_at') {
                $value = $value === null ? '' : gmdate('Y-m-d\TH:i', (int) $value);
            }
            return array_merge([
                'name' => $model . '[' . $name . ']',
                'id' => $name,
                'label' => $this->t($label),
                'type' => $type,
                'value' => $value,
            ], $extra);
        };

        return match ($controller) {
            'page' => [
                $field('Page', 'title', 'Page title', 'text', ['maxlength' => 255, 'required' => true]),
                $field('Page', 'slug', 'Slug', 'text', ['maxlength' => 180, 'required' => true, 'dir' => 'ltr', 'placeholder' => 'about-company']),
                $field('Page', 'status', 'Publication status', 'select', ['required' => true, 'options' => $this->pageStatusOptions()]),
                $field('Page', 'featured_media_id', 'Featured media', 'select', ['options' => $this->featuredMediaOptions()]),
                $field('Page', 'publish_at', 'Publish at', 'datetime-local'),
                $field('Page', 'unpublish_at', 'Unpublish at', 'datetime-local'),
                $field('Page', 'summary', 'Summary', 'textarea'),
                $field('Page', 'content', 'Content', 'textarea', ['rows' => 12]),
                $field('Page', 'seo_title', 'SEO title', 'text', ['maxlength' => 255]),
                $field('Page', 'seo_description', 'SEO description', 'textarea', ['maxlength' => 320]),
                $field('Page', 'seo_keywords', 'SEO keywords', 'text', ['maxlength' => 500]),
                $field('Page', 'canonical_url', 'Canonical URL', 'text', ['dir' => 'ltr']),
                $field('Page', 'robots', 'Robots directive', 'select', ['options' => ['index,follow' => 'index,follow', 'noindex,follow' => 'noindex,follow', 'noindex,nofollow' => 'noindex,nofollow']]),
            ],
            'category' => [
                $field('Category', 'title', 'Title', 'text', ['maxlength' => 255, 'required' => true]),
            ],
            'blog' => [
                $field('Blog', 'title', 'Title', 'text', ['maxlength' => 255, 'required' => true]),
                $field('Blog', 'category_id', 'Category', 'select', ['required' => true, 'options' => $this->categoryOptions()]),
                $field('Blog', 'description', 'Summery', 'textarea', ['rows' => 4]),
                $field('Blog', 'content', 'Main Content', 'textarea', ['rows' => 10]),
                $field('Blog', 'keywords', 'Key Word', 'text', ['maxlength' => 255]),
                $field('Blog', 'hashtags', 'Hashtags', 'text', ['maxlength' => 500, 'placeholder' => '#technology, #design']),
            ],
            'faqs' => [
                $field('Faqs', 'question', 'Question', 'text', ['maxlength' => 150, 'required' => true]),
                $field('Faqs', 'answer', 'Respons', 'textarea', ['rows' => 7, 'required' => true]),
                $field('Faqs', 'sort_order', 'Display order', 'number'),
                $field('Faqs', 'status', 'Published', 'checkbox'),
            ],
            'sample' => [
                $field('Sample', 'image', 'Image', 'file', ['accept' => 'image/jpeg,image/png,image/gif,image/webp']),
                $field('Sample', 'title', 'Title', 'text', ['maxlength' => 150]),
                $field('Sample', 'content', 'Content', 'textarea', ['rows' => 8]),
                $field('Sample', 'link_url', 'Url Link', 'text', ['maxlength' => 255]),
                $field('Sample', 'link_label', 'Url Display Name', 'text', ['maxlength' => 100]),
            ],
            'menu' => [
                $field('MenuItem', 'label', 'Menu label', 'text', ['maxlength' => 120, 'required' => true]),
                $field('MenuItem', 'url', 'Menu URL', 'text', ['maxlength' => 500, 'required' => true, 'placeholder' => '/contact']),
                $field('MenuItem', 'parent_id', 'Parent item', 'select', ['options' => $this->menuParentOptions($data['id'] ?? null)]),
                $field('MenuItem', 'location', 'Menu location', 'select', ['options' => ['main' => $this->t('Main menu'), 'footer' => $this->t('Footer menu')]]),
                $field('MenuItem', 'target', 'Link target', 'select', ['options' => ['_self' => $this->t('Same window'), '_blank' => $this->t('New window')]]),
                $field('MenuItem', 'sort_order', 'Display order', 'number'),
                $field('MenuItem', 'status', 'Published', 'checkbox'),
            ],
            'carousel' => [
                $field('Carousel', 'image', 'Image', 'file', ['accept' => 'image/jpeg,image/png,image/webp']),
                $field('Carousel', 'title', 'Title', 'text', ['maxlength' => 128]),
                $field('Carousel', 'eyebrow', 'Eyebrow text', 'text', ['maxlength' => 128]),
                $field('Carousel', 'text', 'Text', 'textarea', ['rows' => 4]),
                $field('Carousel', 'primary_button_label', 'Primary button label', 'text', ['maxlength' => 128]),
                $field('Carousel', 'link', 'Link', 'text', ['maxlength' => 255, 'dir' => 'ltr']),
                $field('Carousel', 'secondary_button_label', 'Secondary button label', 'text', ['maxlength' => 128]),
                $field('Carousel', 'secondary_link', 'Secondary link', 'text', ['maxlength' => 255, 'dir' => 'ltr']),
                $field('Carousel', 'show_content', 'Show content on this slide', 'checkbox'),
                $field('Carousel', 'status', 'Status', 'checkbox'),
            ],
            'home-section' => [
                $field('HomeSection', 'type', 'Section type', 'select', ['required' => true, 'options' => $this->homeTypeOptions()]),
                $field('HomeSection', 'sort_order', 'Display order', 'number'),
                $field('HomeSection', 'title', 'Title', 'text', ['maxlength' => 255, 'required' => true]),
                $field('HomeSection', 'subtitle', 'Subtitle', 'textarea', ['rows' => 2]),
                $field('HomeSection', 'content', 'Content', 'textarea', ['rows' => 10]),
                $field('HomeSection', 'status', 'Published', 'checkbox'),
            ],
        };
    }

    private function translationSpecs(string $controller, array $values): array
    {
        $model = $this->modelClass($controller);
        $fields = [];
        foreach ($this->translatedAttributes($controller) as $attribute) {
            $type = in_array($attribute, ['content', 'summary', 'description', 'answer', 'text', 'subtitle', 'seo_description'], true) ? 'textarea' : 'text';
            $fields[] = [
                'name' => 'translations[en][' . $attribute . ']',
                'id' => 'translation-en-' . $attribute,
                'label' => $this->t($this->attributeLabel($attribute)),
                'type' => $type,
                'value' => (string) ($values[$attribute] ?? ''),
            ];
        }

        return $fields;
    }

    private function attributeLabel(string $attribute): string
    {
        return [
            'title' => 'Title',
            'slug' => 'Slug',
            'summary' => 'Summary',
            'content' => 'Content',
            'description' => 'Summery',
            'keywords' => 'Key Word',
            'seo_title' => 'SEO title',
            'seo_description' => 'SEO description',
            'seo_keywords' => 'SEO keywords',
            'question' => 'Question',
            'answer' => 'Respons',
            'link_label' => 'Url Display Name',
            'label' => 'Menu label',
            'text' => 'Text',
            'eyebrow' => 'Eyebrow text',
            'primary_button_label' => 'Primary button label',
            'secondary_button_label' => 'Secondary button label',
            'subtitle' => 'Subtitle',
        ][$attribute] ?? $attribute;
    }

    private function pageStatusOptions(): array
    {
        return [
            'draft' => $this->t('Draft'),
            'published' => $this->t('Published'),
            'scheduled' => $this->t('Scheduled'),
        ];
    }

    private function homeTypeOptions(): array
    {
        return [
            'content' => $this->t('Rich content'),
            'features' => $this->t('Features'),
            'stats' => $this->t('Statistics'),
            'portfolio' => $this->t('Latest portfolio items'),
            'posts' => $this->t('Latest posts'),
            'faqs' => $this->t('Frequently asked questions'),
            'cta' => $this->t('Call to action'),
        ];
    }

    private function featuredMediaOptions(): array
    {
        $options = ['' => $this->t('No featured media')];
        $rows = $this->db->createCommand(
            "SELECT id, original_name FROM {{%media}} WHERE mime_type LIKE 'image/%' ORDER BY created_at DESC",
        )->queryAll();
        foreach ($rows as $row) {
            $options[(string) $row['id']] = (string) $row['original_name'];
        }

        return $options;
    }

    private function categoryOptions(): array
    {
        $options = ['' => ''];
        foreach ($this->db->createCommand('SELECT id, title FROM {{%blog_category}} ORDER BY id ASC')->queryAll() as $row) {
            $options[(string) $row['id']] = (string) $row['title'];
        }

        return $options;
    }

    private function menuParentOptions(mixed $currentId): array
    {
        $options = ['' => $this->t('No parent')];
        $rows = $this->db->createCommand(
            'SELECT id, label FROM {{%menu_item}} WHERE parent_id IS NULL ORDER BY label ASC',
        )->queryAll();
        foreach ($rows as $row) {
            if ($currentId !== null && (int) $row['id'] === (int) $currentId) {
                continue;
            }
            $options[(string) $row['id']] = (string) $row['label'];
        }

        return $options;
    }

    private function defaults(string $controller): array
    {
        return match ($controller) {
            'page' => [
                'title' => '', 'slug' => '', 'summary' => '', 'content' => '', 'status' => 'draft',
                'publish_at' => null, 'unpublish_at' => null, 'featured_media_id' => null,
                'seo_title' => '', 'seo_description' => '', 'seo_keywords' => '', 'canonical_url' => '',
                'robots' => 'index,follow', '_en' => [],
            ],
            'category' => ['title' => '', '_en' => []],
            'blog' => [
                'id' => null, 'title' => '', 'category_id' => '', 'description' => '', 'content' => '',
                'keywords' => '', 'hashtags' => '', '_en' => [],
            ],
            'faqs' => ['question' => '', 'answer' => '', 'sort_order' => 0, 'status' => 1, '_en' => []],
            'sample' => [
                'title' => '', 'content' => '', 'link_url' => '', 'link_label' => '',
                'image' => '', 'user_id' => null, '_en' => [],
            ],
            'menu' => [
                'id' => null, 'label' => '', 'url' => '', 'parent_id' => null, 'location' => 'main',
                'target' => '_self', 'sort_order' => 0, 'status' => 1, '_en' => [],
            ],
            'carousel' => [
                'id' => null, 'image' => '', 'link' => '', 'title' => '', 'text' => '', 'show_content' => 0,
                'eyebrow' => '', 'primary_button_label' => '', 'secondary_link' => '',
                'secondary_button_label' => '', 'sort_order' => 0, 'status' => 1, 'user_id' => null, '_en' => [],
            ],
            'home-section' => [
                'type' => 'content', 'title' => '', 'subtitle' => '', 'content' => '',
                'sort_order' => 0, 'status' => 1, '_en' => [],
            ],
            default => [],
        };
    }

    private function formDataFromRow(string $controller, array $row): array
    {
        $data = $this->defaults($controller);
        foreach ($data as $key => $default) {
            if ($key === '_en') {
                continue;
            }
            if (array_key_exists($key, $row)) {
                $data[$key] = $row[$key];
            }
        }
        $data['id'] = (int) ($row['id'] ?? 0);
        $data['_en'] = $this->translationsFor($controller, (int) ($row['id'] ?? 0));
        if ($controller === 'blog') {
            $tags = $this->db->createCommand(
                'SELECT bt.name FROM {{%blog_tag}} bt INNER JOIN {{%blog_post_tag}} bpt ON bpt.tag_id = bt.id
                 WHERE bpt.post_id = :id ORDER BY bt.name ASC',
                [':id' => (int) ($row['id'] ?? 0)],
            )->queryColumn();
            $data['hashtags'] = implode(', ', array_map(static fn($name): string => '#' . $name, $tags));
        }

        return $data;
    }

    private function translationsFor(string $controller, int $id): array
    {
        $rows = $this->db->createCommand(
            'SELECT attribute, value FROM {{%content_translation}}
             WHERE entity_type = :type AND entity_id = :id AND language = :language',
            [':type' => $this->entity($controller), ':id' => $id, ':language' => 'en'],
        )->queryAll();
        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['attribute']] = (string) $row['value'];
        }

        return $result;
    }

    private function categoryFilters(array $query): array
    {
        $filters = is_array($query['CategorySearch'] ?? null) ? $query['CategorySearch'] : [];
        $where = [];
        $bindings = [];
        foreach (['id', 'user_id'] as $field) {
            $value = $filters[$field] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string) $value)) {
                return ['', [], false];
            }
            $where[] = 'blog_category.' . $field . ' = :filter_' . $field;
            $bindings[':filter_' . $field] = (int) $value;
        }
        $title = $filters['title'] ?? null;
        if (is_array($title) && $title !== []) {
            return ['', [], false];
        }
        if (is_scalar($title) && trim((string) $title) !== '') {
            $where[] = 'blog_category.title LIKE :filter_title';
            $bindings[':filter_title'] = '%' . (string) $title . '%';
        }
        $created = $filters['created_at'] ?? null;
        if (is_scalar($created) && trim((string) $created) !== '') {
            $where[] = 'blog_category.created_at = :filter_created_at';
            $bindings[':filter_created_at'] = (string) $created;
        }

        return [$where === [] ? '1=1' : implode(' AND ', $where), $bindings, true];
    }

    private function findRow(string $controller, int $id): ?array
    {
        $table = $this->table($controller);
        $row = $this->db->createCommand(
            'SELECT * FROM ' . $this->quotedTable($table) . ' WHERE id = :id LIMIT 1',
            [':id' => $id],
        )->queryOne();

        return is_array($row) ? $row : null;
    }

    private function table(string $controller): string
    {
        return [
            'page' => 'page',
            'blog' => 'blog_post',
            'category' => 'blog_category',
            'faqs' => 'faq',
            'sample' => 'portfolio_item',
            'menu' => 'menu_item',
            'carousel' => 'carousel',
            'home-section' => 'home_section',
        ][$controller] ?? throw new InvalidArgumentException('Unknown admin domain.');
    }

    private function quotedTable(string $table): string
    {
        return '{{%' . $table . '}}';
    }

    private function entity(string $controller): string
    {
        return $this->modelClass($controller);
    }

    private function modelClass(string $controller): string
    {
        return [
            'page' => 'Page',
            'blog' => 'Blog',
            'category' => 'Category',
            'faqs' => 'Faqs',
            'sample' => 'Sample',
            'menu' => 'MenuItem',
            'carousel' => 'Carousel',
            'home-section' => 'HomeSection',
        ][$controller] ?? throw new InvalidArgumentException('Unknown admin domain.');
    }

    private function translatedAttributes(string $controller): array
    {
        return match ($controller) {
            'page' => ['title', 'slug', 'summary', 'content', 'seo_title', 'seo_description', 'seo_keywords'],
            'blog' => ['title', 'description', 'content', 'keywords'],
            'category' => ['title'],
            'faqs' => ['question', 'answer'],
            'sample' => ['title', 'content', 'link_label'],
            'menu' => ['label'],
            'carousel' => ['title', 'text', 'eyebrow', 'primary_button_label', 'secondary_button_label'],
            'home-section' => ['title', 'subtitle', 'content'],
        };
    }

    private function requestId(ServerRequestInterface $request): ?int
    {
        $value = $request->getQueryParams()['id'] ?? null;
        if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value < 1) {
            return null;
        }

        return (int) $value;
    }

    private function arrayBody(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();

        return is_array($body) ? $body : [];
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
            'query' => $query,
        ];
    }

    private function scalarOrEmpty(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function formatTimestamp(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
        if ($timestamp === false) {
            return '';
        }

        return gmdate('Y/m/d H:i', $timestamp);
    }

    private function flash(string $type, string $message): void
    {
        $flash = $this->session->get('admin.flash');
        $flash = is_array($flash) ? $flash : [];
        $flash[] = ['type' => $type, 'message' => $message];
        $this->session->set('admin.flash', $flash);
    }

    private function consumeFlash(): array
    {
        $flash = $this->session->get('admin.flash');
        $this->session->remove('admin.flash');

        return is_array($flash) ? $flash : [];
    }

    private function t(string $message, array $parameters = []): string
    {
        return $this->translator->translate($message, $parameters, 'app', 'fa-IR');
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function redirect(string $location): ResponseInterface
    {
        return $this->responseFactory->createResponse(302)->withHeader('Location', $location);
    }

    private function htmlResponse(int $status, string $html): ResponseInterface
    {
        return $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody($this->streamFactory->createStream($html));
    }

    private function jsonResponse(array $data): ResponseInterface
    {
        return $this->responseFactory->createResponse(200)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody($this->streamFactory->createStream(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));
    }

    private function errorResponse(int $status, string $message): ResponseInterface
    {
        $html = '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Error</title></head>'
            . '<body><h1>Error</h1><p>' . $this->e($message) . '</p></body></html>';

        return $this->htmlResponse($status, $html);
    }

    private function textResponse(int $status, string $content): ResponseInterface
    {
        return $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withBody($this->streamFactory->createStream($content));
    }
}
