<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use InvalidArgumentException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;
use Kaman\Yii3\Web\TemplateRenderer;
use Yiisoft\Validator\Result;

final class PageAction
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly PublicSiteAction $publicSite,
        private readonly CurrentRoute $currentRoute,
        private readonly CurrentUser $currentUser,
        private readonly FormHydrator $formHydrator,
        private readonly CsrfTokenInterface $csrfToken,
        private readonly TemplateRenderer $views,
        private readonly TranslatorInterface $translator,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function view(ServerRequestInterface $request): ResponseInterface
    {
        $defaultLanguage = getenv('APP_LANGUAGE');
        $defaultLanguage = is_string($defaultLanguage) && in_array($defaultLanguage, ['fa', 'en'], true) ? $defaultLanguage : 'fa';
        $routeLanguage = $this->currentRoute->getArgument('language');
        $language = is_string($routeLanguage) && in_array($routeLanguage, ['fa', 'en'], true) ? $routeLanguage : $defaultLanguage;
        $routeSlug = $this->currentRoute->getArgument('slug');
        $query = $request->getQueryParams();
        $slug = is_string($routeSlug) ? $routeSlug : (is_string($query['slug'] ?? null) ? $query['slug'] : '');
        $page = $this->pages->findPublicBySlug($slug, $language, $defaultLanguage);

        if ($page === null) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }

        $source = $this->pages->findForEdit((int) $page['id']);
        $canEdit = !$this->currentUser->isGuest()
            && $this->currentUser->can('accessAdmin')
            && $this->currentUser->can('managePages');
        if ($source === null) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }
        $featuredImage = empty($page['featured_media_id'])
            ? null
            : $this->pages->findFeaturedImage((int) $page['featured_media_id']);
        return $this->publicSite->renderContentPage(
            $request,
            $page,
            $source,
            $language,
            $canEdit ? '/admin/page/update?id=' . (int) $page['id'] . '&language=' . $language : null,
            $featuredImage,
        );
    }

    public function edit(ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->pageId($request);
        if ($id === null) {
            return $this->response(400, 'Invalid page id', 'text/plain; charset=utf-8');
        }

        $page = $this->pages->findForEdit($id);
        if ($page === null) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }

        $language = $request->getQueryParams()['language'] ?? 'fa';
        if (!is_string($language) || !in_array($language, ['fa', 'en'], true)) {
            return $this->response(400, 'Invalid language', 'text/plain; charset=utf-8');
        }
        $form = $this->formFromPage($page);
        $errors = [];
        if ($request->getMethod() === 'POST') {
            $body = $request->getParsedBody();
            $formData = is_array($body) ? $body : [];
            $formData = $this->validateScalarInputs($formData, $form);

            if ($this->formHydrator->populate($form, $formData, strict: true)) {
                $form->processValidationResult($this->formHydrator->validate($form));
            } else {
                $form->processValidationResult(new Result());
                $form->addError('The submitted form data is missing or malformed.');
            }

            if ($form->isValid()) {
                try {
                    $userId = $this->currentUser->getId();
                    if ($userId === null) {
                        return $this->response(403, 'Forbidden', 'text/plain; charset=utf-8');
                    }
                    $this->pages->save($id, $form, $userId);

                    return $this->redirect('/admin/page/index');
                } catch (InvalidArgumentException $exception) {
                    $form->addError($exception->getMessage());
                }
            }
            $errors = $form->getValidationResult()->getErrorMessages();
        }

        $locale = $this->locale($language);
        $html = $this->views->render('page/edit', [
            'page' => $page,
            'form' => $form,
            'errors' => $errors,
            'csrfToken' => $this->csrfToken->getValue(),
            'language' => $language,
            'direction' => $language === 'fa' ? 'rtl' : 'ltr',
            'pageTitle' => $this->translator->translate('Edit content page', [], 'app', $locale),
            'cancelLabel' => $this->translator->translate('Cancel', [], 'app', $locale),
            'saveLabel' => $this->translator->translate('Save', [], 'app', $locale),
        ], $locale);

        return $this->response(200, $html, 'text/html; charset=utf-8');
    }

    private function validateScalarInputs(array $body, PageEditForm $form): array
    {
        $fields = [
            'title', 'slug', 'summary', 'content', 'status', 'publishAt', 'unpublishAt',
            'enTitle', 'enSlug', 'enSummary', 'enContent',
        ];
        $scope = $form->getFormName();
        $input = $body['Page'] ?? null;
        $translations = $body['translations'] ?? [];
        if (!is_array($input) || !is_array($translations)) {
            return [];
        }
        $english = $translations['en'] ?? [];
        if (!is_array($english)) {
            return [];
        }
        $input['publishAt'] = $input['publish_at'] ?? $form->publishAt;
        $input['unpublishAt'] = $input['unpublish_at'] ?? $form->unpublishAt;
        unset($input['publish_at'], $input['unpublish_at']);
        foreach (['title' => 'enTitle', 'slug' => 'enSlug', 'summary' => 'enSummary', 'content' => 'enContent'] as $attribute => $field) {
            $input[$field] = $english[$attribute] ?? $form->$field;
        }
        $input = array_intersect_key($input, array_flip($fields));

        foreach ($fields as $field) {
            if (array_key_exists($field, $input) && !is_string($input[$field])) {
                return [];
            }
        }

        return [$scope => $input];
    }

    private function formFromPage(array $page): PageEditForm
    {
        $form = new PageEditForm();
        $form->title = (string) $page['title'];
        $form->slug = (string) $page['slug'];
        $form->summary = (string) ($page['summary'] ?? '');
        $form->content = (string) ($page['content'] ?? '');
        $form->status = (string) $page['status'];
        $form->publishAt = $this->formatDate($page['publish_at'] ?? null);
        $form->unpublishAt = $this->formatDate($page['unpublish_at'] ?? null);
        $form->enTitle = (string) ($page['translations']['title'] ?? '');
        $form->enSlug = (string) ($page['translations']['slug'] ?? '');
        $form->enSummary = (string) ($page['translations']['summary'] ?? '');
        $form->enContent = (string) ($page['translations']['content'] ?? '');

        return $form;
    }

    private function formatDate(mixed $timestamp): string
    {
        return $timestamp === null
            ? ''
            : gmdate('Y-m-d\TH:i', (int) $timestamp);
    }

    private function pageId(ServerRequestInterface $request): ?int
    {
        $value = $request->getQueryParams()['id'] ?? null;
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        if (!ctype_digit((string) $value) || (int) $value < 1) {
            return null;
        }

        return (int) $value;
    }

    private function locale(string $language): string
    {
        return $language === 'fa' ? 'fa-IR' : 'en-US';
    }

    private function redirect(string $location): ResponseInterface
    {
        return $this->responseFactory->createResponse(302)->withHeader('Location', $location);
    }

    private function response(int $status, string $content, string $contentType): ResponseInterface
    {
        return $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', $contentType)
            ->withBody($this->streamFactory->createStream($content));
    }
}
