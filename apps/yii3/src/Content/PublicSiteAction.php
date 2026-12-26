<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use DateTimeImmutable;
use DateTimeZone;
use Kaman\Yii3\Infrastructure\SystemSettings;
use Kaman\Yii3\Web\TemplateRenderer;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;

final class PublicSiteAction
{
    public function __construct(
        private readonly PublicSiteRepository $site,
        private readonly CurrentRoute $route,
        private readonly CurrentUser $user,
        private readonly CsrfTokenInterface $csrf,
        private readonly TranslatorInterface $translator,
        private readonly TemplateRenderer $views,
        private readonly PublicHtml $html,
        private readonly SystemSettings $settings,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams,
        private readonly SessionInterface $session,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $operation = (string) $this->route->getName();
        $defaultLanguage = $this->defaultLanguage();
        $language = $this->language($defaultLanguage);
        $query = $request->getQueryParams();

        return match ($operation) {
            'site-home', 'site-home-root', 'site-home-index', 'site-home-localized', 'site-home-localized-index'
                => $this->home($request, $language, $defaultLanguage),
            'site-about', 'site-about-root', 'site-about-localized'
                => $this->about($request, $language, $defaultLanguage),
            'site-faqs', 'site-faqs-root', 'site-faqs-localized'
                => $this->faqs($request, $language, $defaultLanguage),
            'site-sample', 'site-sample-root', 'site-sample-localized'
                => $this->portfolio($request, $language, $defaultLanguage, $query),
            'blog-index', 'blog-index-legacy', 'blog-index-legacy-index', 'blog-index-legacy-plural',
            'blog-index-localized', 'blog-index-localized-index', 'blog-category',
            'blog-category-legacy', 'blog-category-localized', 'blog-category-legacy-query',
            'blog-category-localized-query' => $this->blogIndex($request, $language, $defaultLanguage, $query),
            'blog-view', 'blog-view-legacy-subject', 'blog-view-legacy', 'blog-view-legacy-query',
            'blog-view-localized-subject', 'blog-view-localized', 'blog-view-localized-query'
                => $this->blogView($request, $language, $defaultLanguage, $query),
            'search-index', 'search-legacy', 'search-legacy-index', 'search-localized', 'search-localized-index'
                => $this->search($request, $language, $defaultLanguage, $query),
            default => $this->notFound($request, $language, 404),
        };
    }

    public function renderContentPage(
        ServerRequestInterface $request,
        array $page,
        array $source,
        string $language,
        ?string $editUrl,
        ?array $featuredImage,
    ): ResponseInterface {
        $defaultLanguage = $this->defaultLanguage();
        $localizedSlugs = [];
        foreach (['fa', 'en'] as $code) {
            $localizedSlugs[$code] = $code === $defaultLanguage
                ? (string) $source['slug']
                : (string) (($source['languageTranslations'][$code]['slug'] ?? '') ?: $source['slug']);
        }
        $title = (string) (($page['seo_title'] ?? '') ?: $page['title']);
        $description = (string) (($page['seo_description'] ?? '') ?: ($page['summary'] ?? ''));
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'content-view',
            'slug' => (string) $page['slug'],
            'localizedSlugs' => $localizedSlugs,
            'pageTitle' => $title,
            'metaDescription' => $description,
            'metaKeywords' => (string) ($page['seo_keywords'] ?? ''),
            'robots' => (string) ($page['robots'] ?? 'index,follow'),
            'canonicalUrl' => (string) (($page['canonical_url'] ?? '') ?: ''),
            'ogTitle' => $title,
            'ogDescription' => $description,
            'ogType' => 'article',
            'breadcrumbs' => [(string) $page['title']],
        ]);
        if ($layout['canonicalUrl'] === '') {
            $layout['canonicalUrl'] = $layout['languageUrls'][$language];
        }
        return $this->htmlResponse($this->views->render('page/view', [
            'layout' => $layout,
            'page' => $page,
            'editUrl' => $editUrl,
            'featuredImage' => $featuredImage,
            'html' => $this->html,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)));
    }

    private function home(ServerRequestInterface $request, string $language, string $defaultLanguage): ResponseInterface
    {
        $data = $this->site->homepage($language, $defaultLanguage);
        $siteName = trim((string) ($data['settings']['CompanyName'] ?? ''));
        $description = '';
        foreach ($data['slides'] as $slide) {
            if ((int) $slide['show_content'] === 1) {
                $description = trim(strip_tags((string) ($slide['text'] ?? '')));
                if ($description !== '') {
                    break;
                }
            }
        }
        if ($description === '') {
            $description = $this->t(
                'From product strategy to secure delivery, we turn complex ideas into clear digital experiences.',
                $language,
            );
        }
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'site-home',
            'pageTitle' => $siteName !== '' ? $siteName : $this->t('Website', $language),
            'metaDescription' => mb_substr($description, 0, 160),
            'isHome' => true,
            'settings' => $data['settings'],
        ]);
        foreach ($data['slides'] as &$slide) {
            $slide['imageUrl'] = $this->imageUrl((string) ($slide['image'] ?? ''), 'img/portfolio/hero-studio.webp');
        }
        unset($slide);
        foreach ($data['portfolio'] as &$item) {
            $item['imageUrl'] = $this->imageUrl((string) ($item['image'] ?? ''), 'img/portfolio/commerce-experience.webp');
        }
        unset($item);
        foreach ($data['posts'] as &$post) {
            $this->preserveLegacyTimestamp($post);
            $post['displayDate'] = $this->formatDateTime($post['created_at'] ?? null, $language);
        }
        unset($post);
        $layout['stats'] = [
            'projects' => $this->formatInteger($data['stats']['projects'], $language),
            'articles' => $this->formatInteger($data['stats']['articles'], $language),
            'answers' => $this->formatInteger($data['stats']['answers'], $language),
        ];

        return $this->htmlResponse($this->views->render('site/home', [
            'layout' => $layout,
            'homeContent' => (string) ($data['settings']['Home'] ?? ''),
            'slides' => $data['slides'],
            'sections' => $data['sections'],
            'portfolio' => $data['portfolio'],
            'posts' => $data['posts'],
            'faqs' => $data['faqs'],
            'stats' => $layout['stats'],
            'html' => $this->html,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
            'url' => fn(string $path): string => $this->localUrl($path, $language),
        ], $this->locale($language)));
    }

    private function about(ServerRequestInterface $request, string $language, string $defaultLanguage): ResponseInterface
    {
        if (!$this->user->isGuest()) {
            return $this->redirect('/admin/setting/about');
        }
        $content = $this->site->about($language, $defaultLanguage);
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'site-about',
            'pageTitle' => $this->t('About', $language),
            'breadcrumbs' => [$this->t('About', $language)],
        ]);
        return $this->htmlResponse($this->views->render('site/about', [
            'layout' => $layout,
            'aboutContent' => $content,
            'html' => $this->html,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)));
    }

    private function faqs(ServerRequestInterface $request, string $language, string $defaultLanguage): ResponseInterface
    {
        $models = $this->site->faqs($language, $defaultLanguage);
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'site-faqs',
            'pageTitle' => $this->t('FAQS', $language),
            'breadcrumbs' => [$this->t('FAQS', $language)],
        ]);
        return $this->htmlResponse($this->views->render('site/faqs', [
            'layout' => $layout,
            'models' => $models,
            'html' => $this->html,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)));
    }

    private function portfolio(
        ServerRequestInterface $request,
        string $language,
        string $defaultLanguage,
        array $query,
    ): ResponseInterface {
        $page = $this->pageNumber($query);
        $data = $this->site->portfolioPage($page, $language, $defaultLanguage);
        foreach ($data['items'] as &$item) {
            $item['imageUrl'] = $this->imageUrl((string) ($item['image'] ?? ''), 'img/portfolio/commerce-experience.webp');
        }
        unset($item);
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'site-sample',
            'pageTitle' => $this->t('Sample Project', $language),
            'breadcrumbs' => [$this->t('Sample Project', $language)],
        ]);
        $layout['pagination'] = [
            'page' => $page,
            'pageCount' => $data['pageCount'],
            'query' => $query,
        ];
        return $this->htmlResponse($this->views->render('site/portfolio', [
            'layout' => $layout,
            'items' => $data['items'],
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
            'html' => $this->html,
        ], $this->locale($language)));
    }

    private function blogIndex(
        ServerRequestInterface $request,
        string $language,
        string $defaultLanguage,
        array $query,
    ): ResponseInterface {
        $categoryId = null;
        if (str_starts_with((string) $this->route->getName(), 'blog-category')) {
            $argument = $this->route->getArgument('id') ?? ($query['id'] ?? null);
            $categoryId = is_scalar($argument) && ctype_digit((string) $argument) ? (int) $argument : 0;
        }
        $data = $this->site->blogIndex($query, $categoryId, $language, $defaultLanguage);
        foreach ($data['items'] as &$post) {
            $this->preserveLegacyTimestamp($post);
            $post['displayDate'] = $this->formatDateTime($post['created_at'] ?? null, $language);
            $post['subject'] = str_replace(' ', '_', trim((string) $post['title']));
        }
        unset($post);
        $route = $categoryId === null ? 'blog-index' : 'blog-category';
        $title = $this->t('Blog', $language);
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => $route,
            'routeArguments' => $categoryId === null ? [] : ['id' => $categoryId],
            'pageTitle' => $title,
            'breadcrumbs' => [$this->t('Blog', $language)],
        ]);
        $layout['pagination'] = $data['pagination'];
        $layout['filters'] = $data['filters'];
        return $this->htmlResponse($this->views->render('blog/index', [
            'layout' => $layout,
            'items' => $data['items'],
            'categories' => $data['categories'],
            'tags' => $data['tags'],
            'filters' => $data['filters'],
            'html' => $this->html,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)));
    }

    private function blogView(
        ServerRequestInterface $request,
        string $language,
        string $defaultLanguage,
        array $query,
    ): ResponseInterface {
        $id = $this->route->getArgument('id') ?? ($query['id'] ?? null);
        if (!is_scalar($id) || !ctype_digit((string) $id) || (int) $id < 1) {
            return $this->notFound($request, $language, 404);
        }
        $post = $this->site->blogPost((int) $id, $language, $defaultLanguage);
        if ($post === null) {
            return $this->notFound($request, $language, 404);
        }
        $this->preserveLegacyTimestamp($post);
        $post['displayDate'] = $this->formatDateTime($post['created_at'] ?? null, $language);
        $post['subject'] = str_replace(' ', '_', trim((string) $post['title']));
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'blog-view',
            'routeArguments' => ['id' => (int) $id, 'subject' => $post['subject']],
            'pageTitle' => (string) $post['title'],
            'metaDescription' => strip_tags((string) ($post['description'] ?? '')),
            'metaKeywords' => (string) ($post['keywords'] ?? ''),
            'ogTitle' => (string) $post['title'],
            'ogDescription' => strip_tags((string) ($post['description'] ?? '')),
            'ogType' => 'article',
            'breadcrumbs' => [
                ['label' => $this->t('Blog', $language), 'url' => '/' . $language . '/blog'],
                (string) $post['title'],
            ],
        ]);
        $canManageContent = !$this->user->isGuest() && $this->user->can('manageContent');
        return $this->htmlResponse($this->views->render('blog/view', [
            'layout' => $layout,
            'post' => $post,
            'canManageContent' => $canManageContent,
            'html' => $this->html,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)));
    }

    private function search(
        ServerRequestInterface $request,
        string $language,
        string $defaultLanguage,
        array $query,
    ): ResponseInterface {
        $phrase = $query['q'] ?? '';
        $phrase = is_string($phrase) ? trim($phrase) : '';
        $page = $this->pageNumber($query);
        $data = $this->site->search($phrase, $page, $language, $defaultLanguage);
        $layout = $this->layout($request, $language, $defaultLanguage, [
            'route' => 'search-index',
            'pageTitle' => $this->t('Search', $language),
            'breadcrumbs' => [$this->t('Search', $language)],
        ]);
        $layout['pagination'] = $data['pagination'];
        return $this->htmlResponse($this->views->render('search/index', [
            'layout' => $layout,
            'query' => $phrase,
            'items' => $data['items'],
            'count' => $data['count'],
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
            'html' => $this->html,
            'url' => fn(string $path): string => $this->localUrl($path, $language),
        ], $this->locale($language)));
    }

    private function notFound(ServerRequestInterface $request, string $language, int $status): ResponseInterface
    {
        $layout = $this->layout($request, $language, $this->defaultLanguage(), [
            'route' => 'site-home',
            'pageTitle' => $this->t('Not Found', $language),
            'robots' => 'noindex,follow',
        ]);
        return $this->htmlResponse($this->views->render('site/not-found', [
            'layout' => $layout,
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)), $status);
    }

    public function layout(
        ServerRequestInterface $request,
        string $language,
        string $defaultLanguage,
        array $options,
    ): array {
        $settings = $options['settings'] ?? $this->site->settings([
            'CompanyName', 'Address', 'Email', 'PhoneNumber', 'Facebook', 'Twitter',
            'Linkedin', 'Instagram', 'Youtube', 'Telegram', 'Aparat',
        ], $language, $defaultLanguage);
        $route = (string) ($options['route'] ?? $this->route->getName());
        $routeArguments = $options['routeArguments'] ?? [];
        $query = $request->getQueryParams();
        unset($query['language'], $query['_csrf']);
        $pathForLanguage = [];
        foreach (['fa', 'en'] as $code) {
            $pathForLanguage[$code] = $this->routePath($code, $route, $routeArguments, $options);
        }
        $languageUrls = [];
        foreach ($pathForLanguage as $code => $path) {
            $languageUrls[$code] = $this->withQuery($path, $query);
        }
        $currentPath = $pathForLanguage[$language] ?? '/' . $language;
        $canonical = (string) ($options['canonicalUrl'] ?? $this->withQuery($currentPath, $query));
        $locale = $this->locale($language);
        $siteName = trim((string) ($settings['CompanyName'] ?? ''));
        $identity = $this->user->isGuest() ? null : $this->site->identitySummary($this->user->getId());
        if ($identity !== null) {
            $avatar = ltrim(str_replace('\\', '/', (string) ($identity['avatar'] ?? '')), '/');
            $identity['avatarUrl'] = preg_match('#^upload/avatar/[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)$#i', $avatar)
                ? '/' . $avatar
                : null;
        }
        $social = [];
        foreach (['Facebook', 'Twitter', 'Linkedin', 'Instagram', 'Youtube', 'Telegram', 'Aparat'] as $network) {
            $url = trim((string) ($settings[$network] ?? ''));
            if (
                $url !== '' && filter_var($url, FILTER_VALIDATE_URL)
                && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            ) {
                $social[$network] = $url;
            }
        }
        $mainMenu = $this->prepareMenu($this->site->menus('main', $language, $defaultLanguage), $language);
        $footerMenu = $this->prepareMenu($this->site->menus('footer', $language, $defaultLanguage), $language);
        $footerLinks = [];
        foreach (
            [
            ['About', '/about'],
            ['Contact', '/contact'],
            ['Blog', '/blog'],
            ['FAQS', '/faqs'],
            ['Service request', '/order'],
            ['Job opportunity', '/opportunity'],
            ] as [$text, $path]
        ) {
            $footerLinks[] = ['label' => $this->t($text, $language), 'url' => $this->localUrl($path, $language)];
        }
        $breadcrumbs = $options['breadcrumbs'] ?? [];
        $flash = $this->session->get('publicForm.flash');
        $this->session->remove('publicForm.flash');
        $flashMessages = is_array($flash) ? $flash : [];
        $direction = $language === 'fa' ? 'rtl' : 'ltr';
        $title = (string) ($options['pageTitle'] ?? $this->t('Website', $language));
        $labels = [];
        foreach (
            [
            'Skip to main content', 'Home', 'Open menu', 'Main navigation', 'Blog', 'Sample Project',
            'About', 'Contact', 'Request a service', 'Search', 'Color theme', 'System theme',
            'Site light', 'Site dark', 'Language', 'Admin panel', 'Edit profile', 'Change Password',
            'Logout', 'Breadcrumb', 'Social Network', 'Useful links', 'Admin login', 'Scroll to top',
            'Job opportunity', 'Close',
            ] as $message
        ) {
            $labels[$message] = $this->t($message, $language);
        }
        return [
            'language' => $language,
            'locale' => $locale,
            'direction' => $direction,
            'pageTitle' => $title,
            'siteName' => $siteName !== '' ? $siteName : $this->t('Website', $language),
            'brandInitial' => mb_strtoupper(mb_substr($siteName !== '' ? $siteName : $this->t('Website', $language), 0, 1)),
            'metaDescription' => (string) ($options['metaDescription'] ?? ''),
            'metaKeywords' => (string) ($options['metaKeywords'] ?? ''),
            'robots' => (string) ($options['robots'] ?? ''),
            'ogTitle' => (string) ($options['ogTitle'] ?? $title),
            'ogDescription' => (string) ($options['ogDescription'] ?? ($options['metaDescription'] ?? '')),
            'ogType' => (string) ($options['ogType'] ?? ''),
            'canonicalUrl' => $canonical,
            'defaultUrl' => $languageUrls[$defaultLanguage] ?? $languageUrls['fa'],
            'languageUrls' => $languageUrls,
            'alternateLocales' => ['fa' => 'fa-IR', 'en' => 'en-US'],
            'mainMenu' => $mainMenu,
            'footerMenu' => $footerMenu,
            'footerLinks' => $footerLinks,
            'labels' => $labels,
            'settings' => $settings,
            'socialLinks' => $social,
            'breadcrumbs' => $breadcrumbs,
            'flashMessages' => $flashMessages,
            'path' => $currentPath,
            'query' => $query,
            'year' => $this->formatYear(time()),
            'identity' => $identity,
            'isGuest' => $this->user->isGuest(),
            'csrfToken' => $this->csrf->getValue(),
            'canViewSubmissions' => !$this->user->isGuest() && $this->user->can('viewSubmissions'),
            'isHome' => (bool) ($options['isHome'] ?? false),
            'activeRoute' => $route,
        ];
    }

    private function routePath(string $language, string $route, array $arguments, array $options): string
    {
        $prefix = '/' . $language;
        return match ($route) {
            'site-home' => $prefix,
            'site-about' => $prefix . '/about',
            'site-faqs' => $prefix . '/faqs',
            'site-sample' => $prefix . '/sample',
            'site-contact' => $prefix . '/contact',
            'site-order' => $prefix . '/order',
            'site-opportunity' => $prefix . '/opportunity',
            'blog-index' => $prefix . '/blog',
            'blog-category' => $prefix . '/blog/category/' . (int) ($arguments['id'] ?? 0),
            'blog-view' => $prefix . '/blog/' . (int) ($arguments['id'] ?? 0)
                . (isset($arguments['subject']) && $arguments['subject'] !== '' ? '/' . rawurlencode((string) $arguments['subject']) : ''),
            'search-index' => $prefix . '/search',
            'content-view' => $prefix . '/' . rawurlencode((string) (($options['localizedSlugs'][$language] ?? null) ?: ($options['slug'] ?? ''))),
            default => $prefix,
        };
    }

    private function withQuery(string $path, array $query): string
    {
        return $query === [] ? $path : $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function localUrl(string $path, string $language): string
    {
        if ($path === '/' || str_starts_with($path, '/admin') || str_starts_with($path, '/' . $language . '/')) {
            return $path;
        }
        if (str_starts_with($path, '//')) {
            return $path;
        }
        $parts = parse_url($path);
        if ($parts === false) {
            throw new \InvalidArgumentException('A stored public menu URL is malformed.');
        }
        if (isset($parts['scheme']) || isset($parts['host'])) {
            if (
                !filter_var($path, FILTER_VALIDATE_URL)
                || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            ) {
                throw new \InvalidArgumentException('A stored public menu URL uses an unsupported scheme.');
            }
            return $path;
        }
        if (str_starts_with($path, '#')) {
            return $path;
        }
        $relative = '/' . ltrim((string) ($parts['path'] ?? ''), '/');
        if ($relative === '/index') {
            $relative = '';
        }
        $url = '/' . $language . $relative;
        if (isset($parts['query'])) {
            $url .= '?' . $parts['query'];
        }
        return isset($parts['fragment']) ? $url . '#' . $parts['fragment'] : $url;
    }

    private function prepareMenu(array $items, string $language): array
    {
        foreach ($items as &$item) {
            $item['publicUrl'] = $this->localUrl((string) $item['url'], $language);
            foreach ($item['children'] as &$child) {
                $child['publicUrl'] = $this->localUrl((string) $child['url'], $language);
            }
            unset($child);
        }
        unset($item);
        return $items;
    }

    private function imageUrl(string $path, string $fallback): string
    {
        foreach ([$path, $fallback] as $candidate) {
            $candidate = str_replace('\\', '/', ltrim($candidate, '/'));
            if ($candidate !== '' && !str_contains($candidate, '..')) {
                return '/' . $candidate;
            }
        }
        return '/img/portfolio/commerce-experience.webp';
    }

    private function formatDateTime(mixed $value, string $language): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
        if ($timestamp === false) {
            return '';
        }
        $date = (new DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()));
        $formatted = $date->format('Y/m/d H:i');
        return $this->settings->getValue('date_calendar', 'gregorian') === 'jalali'
            ? $this->jalaliDate($date) . ' ' . $date->format('H:i')
            : $formatted;
    }

    private function preserveLegacyTimestamp(array &$row): void
    {
        if (!array_key_exists('legacy_created_at', $row)) {
            return;
        }
        if (($row['created_at'] ?? null) !== null && $row['legacy_created_at'] === null) {
            throw new \RuntimeException('Unable to convert a public timestamp to the legacy database timezone.');
        }
        $row['created_at'] = $row['legacy_created_at'];
        unset($row['legacy_created_at']);
    }

    private function formatYear(int $timestamp): string
    {
        $date = (new DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()));
        if ($this->settings->getValue('date_calendar', 'gregorian') !== 'jalali') {
            return $date->format('Y');
        }
        return (string) $this->jalaliParts($date)[0];
    }

    private function jalaliDate(DateTimeImmutable $date): string
    {
        return sprintf('%04d/%02d/%02d', ...$this->jalaliParts($date));
    }

    private function jalaliParts(DateTimeImmutable $date): array
    {
        $gy = (int) $date->format('Y');
        $gm = (int) $date->format('n');
        $gd = (int) $date->format('j');
        $gDays = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400) + $gd + $gDays[$gm - 1];
        $jy = -1595 + 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        return $days < 186
            ? [$jy, 1 + intdiv($days, 31), 1 + ($days % 31)]
            : [$jy, 7 + intdiv($days - 186, 30), 1 + (($days - 186) % 30)];
    }

    private function formatInteger(int $value, string $language): string
    {
        $formatter = new \NumberFormatter($this->locale($language), \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, 0);
        return $formatter->format($value) ?: (string) $value;
    }

    private function pageNumber(array $query): int
    {
        $value = $query['page'] ?? 1;
        return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0 ? (int) $value : 1;
    }

    private function language(string $defaultLanguage): string
    {
        $language = $this->route->getArgument('language');
        return is_string($language) && in_array($language, ['fa', 'en'], true) ? $language : $defaultLanguage;
    }

    private function defaultLanguage(): string
    {
        $language = getenv('APP_LANGUAGE');
        return is_string($language) && in_array($language, ['fa', 'en'], true) ? $language : 'fa';
    }

    private function locale(string $language): string
    {
        return $language === 'fa' ? 'fa-IR' : 'en-US';
    }

    private function t(string $message, string $language, array $parameters = []): string
    {
        return $this->translator->translate($message, $parameters, 'app', $this->locale($language));
    }

    private function htmlResponse(string $html, int $status = 200): ResponseInterface
    {
        return $this->responses->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody($this->streams->createStream($html));
    }

    private function redirect(string $location): ResponseInterface
    {
        return $this->responses->createResponse(302)->withHeader('Location', $location);
    }
}
