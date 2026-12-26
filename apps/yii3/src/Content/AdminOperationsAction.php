<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use InvalidArgumentException;
use Kaman\Yii3\Infrastructure\BackupService;
use Kaman\Yii3\Infrastructure\SystemSettings;
use Kaman\Yii3\Rbac\RouteAuthorization;
use Kaman\Yii3\Web\TemplateRenderer;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;
use Throwable;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;

/** Admin operations: media, settings, submissions, notifications, backup, export and audit. */
final class AdminOperationsAction
{
    private const PAGE_SIZE = 20;
    private const SUBMISSIONS = [
        'contact' => [
            'table' => 'contact_submission', 'label' => 'Contact', 'search' => 'ContactSearch',
            'like' => ['name', 'phone_number', 'email', 'subject', 'body'],
            'columns' => ['name', 'phone_number', 'email', 'subject', 'created_at'],
        ],
        'order' => [
            'table' => 'order_submission', 'label' => 'Service requests', 'search' => 'OrderSearch',
            'like' => ['name', 'company', 'phone_number', 'website', 'email', 'description'],
            'columns' => ['name', 'company', 'phone_number', 'email', 'description', 'created_at'],
        ],
        'opportunity' => [
            'table' => 'opportunity_submission', 'label' => 'Job opportunity', 'search' => 'OpportunitySearch',
            'like' => ['name', 'phone_number', 'resume', 'email'],
            'columns' => ['name', 'phone_number', 'email', 'resume', 'created_at'],
        ],
    ];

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
        private readonly RouteAuthorization $authorization,
        private readonly SystemSettings $settings,
        private readonly BackupService $backup,
        private readonly MediaStorage $media,
        private readonly string $webroot,
        private readonly string $resumePath,
        private readonly string $runtimePath,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $resolved = AdminRoute::resolve($this->currentRoute->getName());
        if ($resolved === null) {
            return $this->text(404, 'Not Found');
        }
        [$controller, $action] = $resolved;
        $response = match ($controller) {
            'media' => match ($action) {
                'index' => $this->mediaIndex($request),
                'delete' => $this->mediaDelete($request),
                'delete-selected' => $this->mediaDeleteSelected($request),
                'update-alt' => $this->mediaUpdateAlt($request),
                default => $this->text(404, 'Not Found'),
            },
            'setting' => match ($action) {
                'index' => $this->settingIndex($request),
                'about' => $this->settingContent($request, 'about'),
                'home' => $this->settingContent($request, 'home'),
                'social' => $this->settingSocial($request),
                'email' => $this->settingEmail($request),
                'system' => $this->settingSystem(),
                'maintenance' => $this->settingMaintenance($request),
                'date-format' => $this->settingDateFormat($request),
                'flush' => $this->settingFlush($request),
                'clear' => $this->settingClear($request),
                default => $this->text(404, 'Not Found'),
            },
            'contact', 'order', 'opportunity' => match ($action) {
                'index' => $this->submissionIndex($controller, $request),
                'create' => $this->submissionCreate($controller, $request),
                'view' => $this->submissionView($controller, $request),
                'detail' => $this->submissionDetail($controller, $request),
                'delete' => $this->submissionDelete($controller, $request),
                default => $this->text(404, 'Not Found'),
            },
            'notification' => match ($action) {
                'index' => $this->notificationIndex($request),
                'mark-all-read' => $this->notificationMarkAllRead($request),
                default => $this->text(404, 'Not Found'),
            },
            'audit' => $action === 'index' ? $this->auditIndex($request) : $this->text(404, 'Not Found'),
            'export' => match ($action) {
                'index' => $this->exportIndex(),
                'download' => $this->exportDownload($request),
                default => $this->text(404, 'Not Found'),
            },
            'backup' => match ($action) {
                'index' => $this->backupIndex(),
                'create' => $this->backupCreate(),
                'restore' => $this->backupRestore($request),
                default => $this->text(404, 'Not Found'),
            },
            'about' => $action === 'index' ? $this->aboutIndex() : $this->text(404, 'Not Found'),
            default => $this->text(404, 'Not Found'),
        };

        return $response->withHeader('Cache-Control', 'no-store');
    }

    // ===== Media =====

    private function mediaIndex(ServerRequestInterface $request): ResponseInterface
    {
        $folderParameter = $request->getQueryParams()['folder'] ?? null;
        $folder = $folderParameter === null ? null
            : ($folderParameter === '__root__' ? '' : MediaStorage::normalizeFolder($folderParameter));
        $error = '';
        if ($request->getMethod() === 'POST') {
            $post = $this->body($request);
            if (array_key_exists('saveAlt', $post)) {
                $altTexts = is_array($post['alt_text'] ?? null) ? $post['alt_text'] : [];
                foreach ($altTexts as $id => $altText) {
                    if (!is_numeric($id) || (!is_scalar($altText) && $altText !== null)) {
                        continue;
                    }
                    $id = (int) $id;
                    if ($id < 1 || $this->findMedia($id) === null) {
                        continue;
                    }
                    $this->db->createCommand()->update(
                        'media',
                        ['alt_text' => mb_substr(trim((string) $altText), 0, 255), 'updated_at' => time()],
                        ['id' => $id],
                    )->execute();
                }
                $this->flash('success', $this->t('Alternative text updated.'));

                return $this->redirect($this->mediaIndexRoute($post['folder'] ?? null));
            }
            if (array_key_exists('updateAlt', $post)) {
                $id = filter_var($post['updateAlt'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $row = is_int($id) ? $this->findMedia($id) : null;
                if ($row !== null) {
                    $altTexts = is_array($post['alt_text'] ?? null) ? $post['alt_text'] : [];
                    $alt = is_scalar($altTexts[$id] ?? null) ? trim((string) $altTexts[$id]) : '';
                    $this->db->createCommand()->update(
                        'media',
                        ['alt_text' => mb_substr($alt, 0, 255), 'updated_at' => time()],
                        ['id' => $id],
                    )->execute();
                    $this->flash('success', $this->t('Alternative text updated.'));
                }

                return $this->redirect($this->mediaIndexRoute($post['folder'] ?? null));
            }
            $upload = $request->getUploadedFiles()['mediaFile'] ?? null;
            if (!$upload instanceof \Psr\Http\Message\UploadedFileInterface || $upload->getError() === UPLOAD_ERR_NO_FILE) {
                $error = $this->t('Select a file to upload.');
            } else {
                $folder = MediaStorage::normalizeFolder($post['folder'] ?? '');
                try {
                    $stored = $this->media->store($upload, $folder);
                } catch (InvalidArgumentException $exception) {
                    return $this->errorPage(400, $exception->getMessage());
                }
                $now = time();
                $altText = is_scalar($post['altText'] ?? null) ? mb_substr(trim((string) $post['altText']), 0, 255) : null;
                $this->db->createCommand()->insert('media', [
                    'path' => $stored['path'], 'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'], 'extension' => $stored['extension'],
                    'size' => $stored['size'], 'alt_text' => $altText,
                    'created_by' => (int) $this->currentUser->getId(), 'created_at' => $now, 'updated_at' => $now,
                    'folder' => $folder,
                ])->execute();
                $this->flash('success', $this->t('Media uploaded.'));

                return $this->redirect($this->mediaIndexRoute($folder));
            }
        }

        $where = $folder === null ? '' : ' WHERE folder = :folder';
        $params = $folder === null ? [] : [':folder' => $folder];
        $rows = $this->db->createCommand('SELECT * FROM {{%media}}' . $where . ' ORDER BY created_at DESC, id DESC', $params)->queryAll();
        $folderRows = $this->db->createCommand("SELECT DISTINCT folder FROM {{%media}} WHERE folder IS NOT NULL AND folder <> '' ORDER BY folder ASC")->queryColumn();
        $csrf = $this->e($this->csrfToken->getValue());
        $folderValue = $folder === null ? '' : $folder;
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Media library')) . '</h1></div>';
        if ($error !== '') {
            $html .= '<div class="errors" role="alert"><p>' . $this->e($error) . '</p></div>';
        }
        $html .= '<div class="card media-upload"><form method="post" action="/admin/media/index" enctype="multipart/form-data">'
            . '<input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<div class="form-group"><label for="media-file">' . $this->e($this->t('Select file')) . '</label>'
            . '<input id="media-file" type="file" name="mediaFile" accept="image/png,image/jpeg,image/gif,image/webp,application/pdf" required></div>'
            . '<div class="form-group"><label for="media-folder">' . $this->e($this->t('Folder')) . '</label>'
            . '<input id="media-folder" type="text" name="folder" value="' . $this->e($folderValue) . '"></div>'
            . '<div class="form-group"><label for="media-alt">' . $this->e($this->t('Alternative text')) . '</label>'
            . '<input id="media-alt" type="text" name="altText"></div>'
            . '<button type="submit">' . $this->e($this->t('Upload')) . '</button></form></div>';

        $html .= '<div class="media-library-toolbar"><a href="/admin/media/index">' . $this->e($this->t('All folders')) . '</a>'
            . ' <a href="/admin/media/index?folder=__root__">' . $this->e($this->t('Root')) . '</a>';
        foreach ($folderRows as $folderName) {
            $html .= ' <a href="/admin/media/index?folder=' . $this->e(rawurlencode((string) $folderName)) . '">' . $this->e((string) $folderName) . '</a>';
        }
        $html .= '</div>';

        $html .= '<form method="post" action="/admin/media/delete-selected" class="media-bulk-form">'
            . '<input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<input type="hidden" name="folder" value="' . $this->e($folder === null ? '' : ($folder === '' ? '__root__' : $folder)) . '">'
            . '<table class="table admin-table"><thead><tr><th></th><th>' . $this->e($this->t('File')) . '</th><th>'
            . $this->e($this->t('Folder')) . '</th><th>' . $this->e($this->t('Alternative text')) . '</th><th>'
            . $this->e($this->t('Created')) . '</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $path = (string) $row['path'];
            $preview = str_starts_with($path, 'upload/media/') && !str_ends_with(strtolower($path), '.pdf')
                ? '<img src="/' . $this->e($path) . '" alt="" width="48" height="48">' : '';
            $html .= '<tr data-media-id="' . $id . '"><td><input type="checkbox" name="mediaIds[]" value="' . $id . '"></td>'
                . '<td>' . $preview . ' <a href="/' . $this->e($path) . '">' . $this->e((string) $row['original_name']) . '</a></td>'
                . '<td>' . $this->e((string) ($row['folder'] ?? '')) . '</td>'
                . '<td><input type="text" name="alt_text[' . $id . ']" value="' . $this->e((string) ($row['alt_text'] ?? '')) . '" maxlength="255">'
                . ' <button type="submit" name="updateAlt" value="' . $id . '" formaction="/admin/media/index" formmethod="post">' . $this->e($this->t('Update')) . '</button>'
                . ' <a href="/admin/media/delete?id=' . $id . '" data-method="post" data-confirm="' . $this->e($this->t('Are you sure you want to delete this item?')) . '">' . $this->e($this->t('Delete')) . '</a></td>'
                . '<td>' . $this->e($this->formatTimestamp($row['created_at'])) . '</td></tr>';
        }
        $html .= '</tbody></table><button type="submit">' . $this->e($this->t('Delete selected')) . '</button>';
        $html .= '<button type="submit" name="saveAlt" value="1" formaction="/admin/media/index" formmethod="post">' . $this->e($this->t('Save alternative text')) . '</button></form>';

        return $this->render('media', $this->t('Media library'), $html);
    }

    private function mediaUpdateAlt(ServerRequestInterface $request): ResponseInterface
    {
        return $this->mediaIndex($request->withMethod('POST')->withParsedBody(
            ['updateAlt' => $this->body($request)['updateAlt'] ?? null, 'alt_text' => $this->body($request)['alt_text'] ?? [], 'folder' => $this->body($request)['folder'] ?? null],
        ));
    }

    private function mediaDelete(ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->queryId($request);
        $row = $id === null ? null : $this->findMedia($id);
        if ($row === null) {
            return $this->text(404, 'Not Found');
        }
        $this->db->createCommand()->delete('media', ['id' => $id])->execute();
        $this->media->delete((string) $row['path']);
        $this->flash('success', $this->t('Media deleted.'));

        return $this->redirect('/admin/media/index');
    }

    private function mediaDeleteSelected(ServerRequestInterface $request): ResponseInterface
    {
        $post = $this->body($request);
        $raw = is_array($post['mediaIds'] ?? null) ? $post['mediaIds'] : [];
        $ids = array_values(array_filter(array_map(static fn($id): int => is_scalar($id) ? (int) $id : 0, $raw), static fn(int $id): bool => $id > 0));
        foreach ($ids as $selectedId) {
            $row = $this->findMedia($selectedId);
            if ($row === null) {
                continue;
            }
            $this->db->createCommand()->delete('media', ['id' => $selectedId])->execute();
            $this->media->delete((string) $row['path']);
        }
        $this->flash('success', $this->t('{count} media files deleted.', ['count' => count($ids)]));

        return $this->redirect($this->mediaIndexRoute($post['folder'] ?? null));
    }

    private function findMedia(int $id): ?array
    {
        $row = $this->db->createCommand('SELECT * FROM {{%media}} WHERE id = :id', [':id' => $id])->queryOne();

        return is_array($row) ? $row : null;
    }

    private function mediaIndexRoute(mixed $folder): string
    {
        if ($folder === null || $folder === '') {
            return '/admin/media/index';
        }
        if ($folder === '__root__') {
            return '/admin/media/index?folder=__root__';
        }

        return '/admin/media/index?folder=' . rawurlencode(MediaStorage::normalizeFolder($folder));
    }

    // ===== Settings =====

    private function settingIndex(ServerRequestInterface $request): ResponseInterface
    {
        $fields = [
            'companyName' => 'CompanyName', 'address' => 'Address', 'postalCode' => 'PostalCode',
            'phoneNumber' => 'PhoneNumber', 'faxNumber' => 'FaxNumber', 'email' => 'Email', 'workingHours' => 'WorkingHours',
        ];
        $values = [];
        foreach ($fields as $property => $type) {
            $values[$property] = $this->siteSetting($type);
        }
        $errors = [];
        if ($request->getMethod() === 'POST') {
            $post = $this->body($request);
            $input = is_array($post['Footer'] ?? null) ? $post['Footer'] : [];
            foreach ($fields as $property => $type) {
                $value = $input[$property] ?? '';
                $values[$property] = is_scalar($value) ? trim((string) $value) : '';
                if ($values[$property] === '') {
                    $errors[] = $this->t('{attribute} cannot be blank.', ['attribute' => $property]);
                } elseif (mb_strlen($values[$property]) > 100) {
                    $errors[] = $this->t('{attribute} is too long.', ['attribute' => $property]);
                }
            }
            if ($errors === []) {
                foreach ($fields as $property => $type) {
                    $this->saveSiteSetting($type, $values[$property]);
                }
                $translations = is_array($post['settingTranslations'] ?? null) ? $post['settingTranslations'] : [];
                foreach (['CompanyName', 'Address', 'WorkingHours'] as $type) {
                    $this->saveSettingTranslations($type, is_array($translations[$type] ?? null) ? $translations[$type] : []);
                }
                $this->flash('success', $this->t('Thank you! Update successfully completed!'));
            }
        }
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Setting')) . '</h1></div>';
        if ($errors !== []) {
            $html .= '<div class="errors" role="alert"><ul>';
            foreach ($errors as $error) {
                $html .= '<li>' . $this->e($error) . '</li>';
            }
            $html .= '</ul></div>';
        }
        $html .= '<form method="post" action="/admin/setting/index"><input type="hidden" name="_csrf" value="' . $csrf . '">';
        foreach ($fields as $property => $type) {
            $html .= '<div class="form-group"><label for="footer-' . $property . '">' . $this->e($this->t($property)) . '</label>'
                . '<input id="footer-' . $property . '" type="text" name="Footer[' . $property . ']" value="' . $this->e((string) $values[$property]) . '" maxlength="100"></div>';
        }
        foreach (['CompanyName', 'Address', 'WorkingHours'] as $type) {
            $id = $this->siteSettingId($type);
            $translated = $id === null ? '' : $this->translation('Setting', $id, 'content', 'en');
            $html .= '<fieldset><legend>English - ' . $this->e($type) . '</legend><label for="trans-' . $type . '">' . $this->e($type) . '</label>'
                . '<input id="trans-' . $type . '" type="text" name="settingTranslations[' . $type . '][en][content]" value="' . $this->e($translated ?? '') . '"></fieldset>';
        }
        $html .= '<button type="submit">' . $this->e($this->t('Update')) . '</button></form>';

        return $this->render('setting', $this->t('Setting'), $html);
    }

    private function settingContent(ServerRequestInterface $request, string $page): ResponseInterface
    {
        $type = $page === 'home' ? 'Home' : 'About';
        $content = (string) ($this->siteSetting($type) ?? '');
        if ($request->getMethod() === 'POST') {
            $post = $this->body($request);
            $field = $page === 'home' ? 'HtmlForm' : 'Setting';
            $input = is_array($post[$field] ?? null) ? $post[$field] : [];
            $key = $page === 'home' ? 'pageContent' : 'content';
            $content = is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
            $this->saveSiteSetting($type, $content);
            $this->saveSettingTranslations($type, is_array($post['translations'] ?? null) ? $post['translations'] : []);
            $this->flash('success', $this->t('Thank you! Update successfully completed!'));

            return $this->redirect('/admin/setting/' . $page);
        }
        $id = $this->siteSettingId($type);
        $translated = $id === null ? '' : (string) ($this->translation('Setting', $id, 'content', 'en') ?? '');
        $csrf = $this->e($this->csrfToken->getValue());
        $field = $page === 'home' ? 'HtmlForm' : 'Setting';
        $key = $page === 'home' ? 'pageContent' : 'content';
        $title = $page === 'home' ? $this->t('Home Update') : $this->t('About');
        $html = '<div class="page-header"><h1>' . $this->e($title) . '</h1></div>'
            . ($page === 'about' ? '<div class="prose">' . $this->e(strip_tags($content)) . '</div>' : '')
            . '<form method="post" action="/admin/setting/' . $page . '"><input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<div class="form-group"><label for="setting-content">' . $this->e($this->t('Content')) . '</label>'
            . '<textarea id="setting-content" name="' . $field . '[' . $key . ']" rows="10" data-rich-editor>' . $this->e($content) . '</textarea></div>'
            . '<fieldset dir="ltr"><legend>English</legend><label for="setting-content-en">Content</label>'
            . '<textarea id="setting-content-en" name="translations[en][content]" rows="10">' . $this->e($translated) . '</textarea></fieldset>'
            . '<button type="submit">' . $this->e($this->t('Update')) . '</button></form>';

        return $this->render('setting', $title, $html);
    }

    private function settingSocial(ServerRequestInterface $request): ResponseInterface
    {
        $types = ['facebook' => 'Facebook', 'twitter' => 'Twitter', 'linkedin' => 'Linkedin', 'aparat' => 'Aparat',
            'telegram' => 'Telegram', 'instagram' => 'Instagram', 'youtube' => 'Youtube'];
        $values = [];
        foreach ($types as $field => $type) {
            $values[$field] = (string) ($this->siteSetting($type) ?? '');
        }
        $errors = [];
        if ($request->getMethod() === 'POST') {
            $post = $this->body($request);
            $input = is_array($post['SocialForm'] ?? null) ? $post['SocialForm'] : [];
            foreach ($types as $field => $type) {
                $value = $input[$field] ?? '';
                $values[$field] = is_scalar($value) ? trim((string) $value) : '';
                if (mb_strlen($values[$field]) > 255) {
                    $errors[] = $this->t('{attribute} is too long.', ['attribute' => $field]);
                } elseif ($values[$field] !== '') {
                    $scheme = parse_url($values[$field], PHP_URL_SCHEME);
                    if (
                        filter_var($values[$field], FILTER_VALIDATE_URL) === false
                        || !in_array(is_string($scheme) ? strtolower($scheme) : '', ['http', 'https'], true)
                    ) {
                        $errors[] = $this->t('{attribute} is not a valid URL.', ['attribute' => $field]);
                    }
                }
            }
            if ($errors === []) {
                foreach ($types as $field => $type) {
                    $this->saveSiteSetting($type, $values[$field]);
                }
                $this->flash('success', $this->t('Thank you! Update successfully completed!'));
            }
        }
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Social Network')) . '</h1></div>';
        if ($errors !== []) {
            $html .= '<div class="errors" role="alert"><ul>';
            foreach ($errors as $error) {
                $html .= '<li>' . $this->e($error) . '</li>';
            }
            $html .= '</ul></div>';
        }
        $html .= '<form method="post" action="/admin/setting/social"><input type="hidden" name="_csrf" value="' . $csrf . '">';
        foreach ($types as $field => $type) {
            $html .= '<div class="form-group"><label for="social-' . $field . '">' . $this->e($this->t($type)) . '</label>'
                . '<input id="social-' . $field . '" dir="ltr" type="text" name="SocialForm[' . $field . ']" value="' . $this->e($values[$field]) . '" maxlength="255"></div>';
        }
        $html .= '<button type="submit">' . $this->e($this->t('Update')) . '</button></form>';

        return $this->render('setting', $this->t('Social Network'), $html);
    }

    private function settingEmail(ServerRequestInterface $request): ResponseInterface
    {
        $map = [
            'smtpHost' => 'smtp_host', 'smtpPort' => 'smtp_port', 'smtpUsername' => 'smtp_username',
            'smtpPassword' => 'smtp_password', 'smtpEncryption' => 'smtp_encryption', 'fromEmail' => 'mail_from_email',
            'fromName' => 'mail_from_name', 'notificationEmail' => 'notification_email',
            'fileTransport' => 'mail_file_transport', 'notifyContact' => 'notify_contact',
            'notifyOrder' => 'notify_order', 'notifyOpportunity' => 'notify_opportunity', 'notifyAdmins' => 'notify_admins',
        ];
        $defaults = ['smtpPort' => '587', 'smtpEncryption' => 'tls', 'fileTransport' => '1', 'notifyContact' => '1',
            'notifyOrder' => '1', 'notifyOpportunity' => '1', 'notifyAdmins' => '0'];
        $values = [];
        foreach ($map as $property => $key) {
            if ($property === 'smtpPassword') {
                $values[$property] = '';
                continue;
            }
            $value = $this->settings->getValue($key, $defaults[$property] ?? '');
            $values[$property] = is_scalar($value) ? (string) $value : '';
        }
        $errors = [];
        $testConnection = false;
        if ($request->getMethod() === 'POST') {
            $post = $this->body($request);
            $input = is_array($post['EmailSettingsForm'] ?? null) ? $post['EmailSettingsForm'] : [];
            foreach ($map as $property => $key) {
                if (!array_key_exists($property, $input)) {
                    continue;
                }
                $raw = $input[$property];
                if (!is_scalar($raw) && $raw !== null) {
                    $raw = '';
                }
                if ($property === 'smtpPassword') {
                    $values[$property] = (string) $raw;
                    continue;
                }
                $values[$property] = $raw === null ? '' : trim((string) $raw);
            }
            $testConnection = array_key_exists('test-email', $post);
            if (mb_strlen($values['smtpHost']) > 255 || mb_strlen($values['smtpUsername']) > 255 || mb_strlen($values['fromName']) > 255) {
                $errors[] = $this->t('The input is too long.');
            }
            if (!ctype_digit($values['smtpPort']) || (int) $values['smtpPort'] < 1 || (int) $values['smtpPort'] > 65535) {
                $errors[] = $this->t('SMTP port must be an integer.');
            }
            if (!in_array($values['smtpEncryption'], ['', 'tls', 'ssl'], true)) {
                $errors[] = $this->t('Invalid encryption.');
            }
            foreach (['fromEmail' => 'Sender email', 'notificationEmail' => 'Notification recipient'] as $field => $label) {
                if ($values[$field] !== '' && filter_var($values[$field], FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = $this->t('{attribute} is not a valid email address.', ['attribute' => $label]);
                }
            }
            foreach (['fileTransport', 'notifyContact', 'notifyOrder', 'notifyOpportunity', 'notifyAdmins'] as $field) {
                $values[$field] = $this->checkbox($values[$field]);
            }
            if ($errors === [] && $testConnection) {
                if ($values['smtpHost'] === '') {
                    $this->flash('error', $this->t('SMTP connection failed. Check the server settings and credentials.'));
                } else {
                    try {
                        $this->testSmtp($values);
                        $this->flash('success', $this->t('SMTP connection was successful.'));
                    } catch (Throwable) {
                        $this->flash('error', $this->t('SMTP connection failed. Check the server settings and credentials.'));
                    }
                }
            } elseif ($errors === []) {
                foreach ($map as $property => $key) {
                    if ($property === 'smtpPassword') {
                        if ($values[$property] !== '') {
                            $this->settings->put($key, $values[$property], true, (int) $this->currentUser->getId());
                        }
                        continue;
                    }
                    if (in_array($property, ['fileTransport', 'notifyContact', 'notifyOrder', 'notifyOpportunity', 'notifyAdmins'], true)) {
                        $value = $values[$property] === '1' ? '1' : '';
                    } else {
                        $value = $values[$property];
                    }
                    $this->settings->put($key, $value, false, (int) $this->currentUser->getId());
                }
                $this->flash('success', $this->t('Email settings saved.'));

                return $this->redirect('/admin/setting/email');
            }
        }
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Email settings')) . '</h1></div>';
        if ($errors !== []) {
            $html .= '<div class="errors" role="alert"><ul>';
            foreach ($errors as $error) {
                $html .= '<li>' . $this->e($error) . '</li>';
            }
            $html .= '</ul></div>';
        }
        $html .= '<form method="post" action="/admin/setting/email"><input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<div class="form-group"><label for="email-smtp-host">' . $this->e($this->t('SMTP host')) . '</label><input id="email-smtp-host" dir="ltr" type="text" name="EmailSettingsForm[smtpHost]" value="' . $this->e($values['smtpHost']) . '"></div>'
            . '<div class="form-group"><label for="email-smtp-port">' . $this->e($this->t('SMTP port')) . '</label><input id="email-smtp-port" type="number" name="EmailSettingsForm[smtpPort]" value="' . $this->e($values['smtpPort']) . '"></div>'
            . '<div class="form-group"><label for="email-smtp-username">' . $this->e($this->t('SMTP username')) . '</label><input id="email-smtp-username" dir="ltr" type="text" name="EmailSettingsForm[smtpUsername]" value="' . $this->e($values['smtpUsername']) . '"></div>'
            . '<div class="form-group"><label for="email-smtp-password">' . $this->e($this->t('SMTP password')) . '</label><input id="email-smtp-password" dir="ltr" type="password" autocomplete="new-password" name="EmailSettingsForm[smtpPassword]" value="" placeholder="' . $this->e($this->t('Leave blank to keep the current password')) . '"></div>'
            . '<div class="form-group"><label for="email-smtp-encryption">' . $this->e($this->t('Encryption')) . '</label><select id="email-smtp-encryption" name="EmailSettingsForm[smtpEncryption]">';
        foreach (['' => $this->t('None'), 'tls' => 'TLS', 'ssl' => 'SSL'] as $option => $label) {
            $html .= '<option value="' . $this->e($option) . '"' . ($values['smtpEncryption'] === $option ? ' selected' : '') . '>' . $this->e($label) . '</option>';
        }
        $html .= '</select></div>'
            . '<div class="form-group"><label for="email-from-email">' . $this->e($this->t('Sender email')) . '</label><input id="email-from-email" dir="ltr" type="email" name="EmailSettingsForm[fromEmail]" value="' . $this->e($values['fromEmail']) . '"></div>'
            . '<div class="form-group"><label for="email-from-name">' . $this->e($this->t('Sender name')) . '</label><input id="email-from-name" type="text" name="EmailSettingsForm[fromName]" value="' . $this->e($values['fromName']) . '"></div>'
            . '<div class="form-group"><label for="email-notification-email">' . $this->e($this->t('Notification recipient')) . '</label><input id="email-notification-email" dir="ltr" type="email" name="EmailSettingsForm[notificationEmail]" value="' . $this->e($values['notificationEmail']) . '"></div>';
        foreach (
            ['fileTransport' => 'Write emails to files', 'notifyContact' => 'Contact notifications',
                     'notifyOrder' => 'Service request notifications', 'notifyOpportunity' => 'Opportunity notifications',
                     'notifyAdmins' => 'Email active admins for each new notification'] as $field => $label
        ) {
            $html .= '<input type="hidden" name="EmailSettingsForm[' . $field . ']" value="0">'
                . '<label><input type="checkbox" name="EmailSettingsForm[' . $field . ']" value="1"' . ($values[$field] === '1' ? ' checked' : '') . '> ' . $this->e($this->t($label)) . '</label>';
        }
        $html .= '<button type="submit" name="test-email" value="1">' . $this->e($this->t('Test connection')) . '</button>'
            . '<button type="submit">' . $this->e($this->t('Save')) . '</button></form>';

        return $this->render('setting', $this->t('Email settings'), $html);
    }

    private function testSmtp(array $values): void
    {
        $existing = $values['smtpPassword'] !== ''
            ? $values['smtpPassword']
            : (string) ($this->settings->getValue('smtp_password', '') ?: '');
        $encryption = strtolower($values['smtpEncryption']);
        $options = [];
        if ($encryption === 'tls') {
            $options['require_tls'] = true;
        } elseif ($encryption === '') {
            $options['auto_tls'] = false;
        }
        $dsn = new \Symfony\Component\Mailer\Transport\Dsn(
            $encryption === 'ssl' ? 'smtps' : 'smtp',
            $values['smtpHost'],
            $values['smtpUsername'] !== '' ? $values['smtpUsername'] : null,
            $existing !== '' ? $existing : null,
            (int) $values['smtpPort'],
            $options,
        );
        $transport = (new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory())->create($dsn);
        $transport->getStream()->setTimeout(10);
        $transport->start();
        $transport->stop();
    }

    private function settingSystem(): ResponseInterface
    {
        $calendar = (string) ($this->settings->getValue('date_calendar', 'gregorian') ?? 'gregorian');
        $maintenance = filter_var($this->settings->getValue('maintenance_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $message = (string) ($this->settings->getValue('maintenance_message', '') ?? '');
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('System')) . '</h1></div>'
            . '<form method="post" action="/admin/setting/date-format"><input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<label for="calendar">' . $this->e($this->t('Date display')) . '</label><select id="calendar" name="calendar">';
        foreach (['gregorian' => $this->t('Gregorian calendar'), 'jalali' => $this->t('Jalali calendar')] as $value => $label) {
            $html .= '<option value="' . $value . '"' . ($calendar === $value ? ' selected' : '') . '>' . $this->e($label) . '</option>';
        }
        $html .= '</select><button type="submit">' . $this->e($this->t('Save')) . '</button></form>';
        foreach (['flush' => 'Flush cache', 'clear' => 'Clear assets'] as $action => $label) {
            $html .= '<form method="post" action="/admin/setting/' . $action . '"><input type="hidden" name="_csrf" value="' . $csrf . '">'
                . '<button type="submit">' . $this->e($this->t($label)) . '</button></form>';
        }
        $html .= '<form method="post" action="/admin/setting/maintenance"><input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<input type="hidden" name="enabled" value="0"><label><input type="checkbox" name="enabled" value="1"' . ($maintenance ? ' checked' : '') . '> ' . $this->e($this->t('Enable maintenance mode')) . '</label>'
            . '<textarea name="message" rows="3" placeholder="' . $this->e($this->t('Maintenance message')) . '">' . $this->e($message) . '</textarea>'
            . '<button type="submit">' . $this->e($this->t('Save')) . '</button></form>';

        return $this->render('setting', $this->t('System'), $html);
    }

    private function settingMaintenance(ServerRequestInterface $request): ResponseInterface
    {
        $post = $this->body($request);
        $enabled = is_scalar($post['enabled'] ?? null) ? (string) $post['enabled'] : '0';
        $message = is_scalar($post['message'] ?? null) ? trim((string) $post['message']) : '';
        $this->settings->put('maintenance_enabled', $enabled, false, (int) $this->currentUser->getId());
        $this->settings->put('maintenance_message', $message, false, (int) $this->currentUser->getId());
        $this->flushRuntime();
        $this->flash('success', $this->t('Maintenance settings saved.'));

        return $this->redirect('/admin/setting/system');
    }

    private function settingDateFormat(ServerRequestInterface $request): ResponseInterface
    {
        $post = $this->body($request);
        $calendar = is_scalar($post['calendar'] ?? null) ? (string) $post['calendar'] : 'gregorian';
        if (!in_array($calendar, ['gregorian', 'jalali'], true)) {
            return $this->errorPage(400, $this->t('Invalid date format.'));
        }
        $this->settings->put('date_calendar', $calendar, false, (int) $this->currentUser->getId());
        $this->flushRuntime();
        $this->flash('success', $this->t('Date display settings saved.'));

        return $this->redirect('/admin/setting/system');
    }

    private function settingFlush(ServerRequestInterface $request): ResponseInterface
    {
        $this->flushRuntime();
        $this->flash('success', $this->t('Cache flushed'));

        return $this->redirect('/admin/setting/system');
    }

    private function settingClear(ServerRequestInterface $request): ResponseInterface
    {
        // Only generated runtime assets are removed; the copied public CSS/JS is source, not generated cache.
        $this->removeDirectory($this->runtimePath . '/cache/assets');
        $this->flash('success', $this->t('Assets cleared'));

        return $this->redirect('/admin/setting/system');
    }

    private function flushRuntime(): void
    {
        foreach (glob($this->runtimePath . '/cache/*') ?: [] as $entry) {
            if (is_file($entry) || is_link($entry)) {
                @unlink($entry);
            } elseif (is_dir($entry)) {
                $this->removeDirectory($entry);
            }
        }
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directory);
    }

    private function siteSetting(string $type): ?string
    {
        $value = $this->db->createCommand('SELECT content FROM {{%site_setting}} WHERE type = :type LIMIT 1', [':type' => $type])->queryScalar();

        return $value === false ? null : ($value === null ? null : (string) $value);
    }

    private function siteSettingId(string $type): ?int
    {
        $id = $this->db->createCommand('SELECT id FROM {{%site_setting}} WHERE type = :type LIMIT 1', [':type' => $type])->queryScalar();

        return $id === false || $id === null ? null : (int) $id;
    }

    private function saveSiteSetting(string $type, string $content): int
    {
        $id = $this->siteSettingId($type);
        $userId = $this->currentUser->getId();
        $now = gmdate('Y-m-d H:i:s');
        if ($id === null) {
            $this->db->createCommand()->insert('site_setting', [
                'user_id' => $userId === null ? null : (int) $userId, 'type' => $type,
                'content' => $content, 'updated_at' => $now,
            ])->execute();

            return (int) $this->db->getLastInsertId();
        }
        $this->db->createCommand()->update('site_setting', [
            'user_id' => $userId === null ? null : (int) $userId, 'content' => $content, 'updated_at' => $now,
        ], ['id' => $id])->execute();

        return $id;
    }

    private function translation(string $entityType, int $entityId, string $attribute, string $language): ?string
    {
        $value = $this->db->createCommand(
            'SELECT value FROM {{%content_translation}} WHERE entity_type = :type AND entity_id = :id AND language = :language AND attribute = :attribute LIMIT 1',
            [':type' => $entityType, ':id' => $entityId, ':language' => $language, ':attribute' => $attribute],
        )->queryScalar();

        return $value === false || $value === null ? null : (string) $value;
    }

    private function saveSettingTranslations(string $type, array $translations): void
    {
        $id = $this->siteSettingId($type);
        if ($id === null) {
            return;
        }
        foreach ($translations as $language => $values) {
            if (!is_string($language) || !in_array($language, ['en'], true) || !is_array($values) || !array_key_exists('content', $values)) {
                continue;
            }
            $value = is_scalar($values['content']) ? trim((string) $values['content']) : '';
            $existing = $this->db->createCommand(
                'SELECT id FROM {{%content_translation}} WHERE entity_type = :type AND entity_id = :id AND language = :language AND attribute = :attribute LIMIT 1',
                [':type' => 'Setting', ':id' => $id, ':language' => $language, ':attribute' => 'content'],
            )->queryScalar();
            if ($value === '') {
                if ($existing !== false && $existing !== null) {
                    $this->db->createCommand()->delete('content_translation', ['id' => (int) $existing])->execute();
                }
                continue;
            }
            if ($existing === false || $existing === null) {
                $this->db->createCommand()->insert('content_translation', [
                    'entity_type' => 'Setting', 'entity_id' => $id, 'language' => $language,
                    'attribute' => 'content', 'value' => $value, 'updated_at' => time(),
                ])->execute();
            } else {
                $this->db->createCommand()->update('content_translation', [
                    'value' => $value, 'updated_at' => time(),
                ], ['id' => (int) $existing])->execute();
            }
        }
    }

    // ===== Submissions =====

    private function submissionIndex(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        $config = self::SUBMISSIONS[$controller];
        $isOpportunity = $controller === 'opportunity';
        if ($isOpportunity && $request->getMethod() === 'POST') {
            $post = $this->body($request);
            $input = is_array($post['Setting'] ?? null) ? $post['Setting'] : [];
            $content = is_scalar($input['content'] ?? null) ? (string) $input['content'] : '';
            $this->saveSiteSetting('Opportunity', $content);
            $this->saveSettingTranslations('Opportunity', is_array($post['translations'] ?? null) ? $post['translations'] : []);
            $this->flash('success', $this->t('Thank you! Update successfully completed!'));

            return $this->redirect('/admin/opportunity/index');
        }
        $query = $request->getQueryParams();
        $filters = is_array($query[$config['search']] ?? null) ? $query[$config['search']] : [];
        $where = [];
        $params = [];
        foreach (['id', 'created_at'] as $field) {
            $value = $filters[$field] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '') {
                if ($field === 'id' && !ctype_digit((string) $value)) {
                    continue;
                }
                $where[] = $field . ' = :' . $field;
                $params[':' . $field] = $field === 'id' ? (int) $value : (string) $value;
            }
        }
        foreach ($config['like'] as $field) {
            $value = $filters[$field] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '') {
                $where[] = $field . ' LIKE :' . $field;
                $params[':' . $field] = '%' . (string) $value . '%';
            }
        }
        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $count = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%' . $config['table'] . '}}' . $sqlWhere, $params)->queryScalar();
        $page = $this->pageNumber($query);
        $seconds = $request->getServerParams()['REQUEST_TIME'] ?? null;
        $now = is_int($seconds) ? $seconds : time();
        $rows = $this->db->createCommand(
            'SELECT * FROM {{%' . $config['table'] . '}}' . $sqlWhere . ' ORDER BY id ASC LIMIT :limit OFFSET :offset',
            $params + [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $html = '<div class="page-header"><h1>' . $this->e($this->t($config['label'])) . '</h1></div>';
        $html .= '<form method="get" action="/admin/' . $controller . '/index" class="admin-search">';
        foreach (array_merge(['id', 'created_at'], $config['like']) as $field) {
            $html .= '<label for="search-' . $field . '">' . $this->e($field) . '</label>'
                . '<input id="search-' . $field . '" name="' . $config['search'] . '[' . $field . ']" value="' . $this->e(is_scalar($filters[$field] ?? null) ? (string) $filters[$field] : '') . '">';
        }
        $html .= '<button type="submit">' . $this->e($this->t('Search')) . '</button></form>';
        if ($isOpportunity) {
            $content = (string) ($this->siteSetting('Opportunity') ?? '');
            $id = $this->siteSettingId('Opportunity');
            $translated = $id === null ? '' : (string) ($this->translation('Setting', $id, 'content', 'en') ?? '');
            $csrf = $this->e($this->csrfToken->getValue());
            $html .= '<section class="card opportunity-intro"><h2>' . $this->e($this->t('Update')) . '</h2>'
                . '<form method="post" action="/admin/opportunity/index"><input type="hidden" name="_csrf" value="' . $csrf . '">'
                . '<textarea name="Setting[content]" rows="6" data-rich-editor>' . $this->e($content) . '</textarea>'
                . '<fieldset dir="ltr"><legend>English</legend><textarea name="translations[en][content]" rows="6">' . $this->e($translated) . '</textarea></fieldset>'
                . '<button type="submit">' . $this->e($this->t('Update')) . '</button></form></section>';
        }
        $html .= '<table class="table admin-table"><thead><tr><th>ID</th>';
        foreach ($config['columns'] as $column) {
            $html .= '<th>' . $this->e($this->t($column)) . '</th>';
        }
        $html .= '<th>' . $this->e($this->t('Status')) . '</th><th>' . $this->e($this->t('Actions')) . '</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $rowId = (int) $row['id'];
            $unread = $row['read_at'] === null;
            $html .= '<tr class="' . ($unread ? 'submission-row-unread' : '') . '"><td>' . $rowId . '</td>';
            foreach ($config['columns'] as $column) {
                $value = $row[$column] ?? '';
                $text = $column === 'created_at' ? $this->formatTimestamp($value) : mb_substr((string) $value, 0, 160);
                $html .= '<td>' . $this->e($text) . '</td>';
            }
            $html .= '<td><span class="submission-status ' . ($unread ? 'is-unread' : 'is-read') . '">'
                . $this->e($unread ? $this->t('Unread') : $this->t('Read')) . '</span></td>'
                . '<td><a href="/admin/' . $controller . '/view?id=' . $rowId . '">' . $this->e($this->t('View')) . '</a> '
                . '<a href="/admin/' . $controller . '/detail?id=' . $rowId . '" data-remote-dialog-url="/admin/' . $controller . '/detail?id=' . $rowId . '">' . $this->e($this->t('View')) . '</a> '
                . '<a href="/admin/' . $controller . '/delete?id=' . $rowId . '" data-method="post" data-confirm="' . $this->e($this->t('Are you sure you want to delete this item?')) . '">' . $this->e($this->t('Delete')) . '</a></td></tr>';
        }
        $html .= '</tbody></table>';
        $pageCount = max(1, (int) ceil($count / self::PAGE_SIZE));
        if ($pageCount > 1) {
            $html .= '<nav class="pagination">';
            for ($i = 1; $i <= $pageCount; $i++) {
                $html .= '<a href="?' . $this->e(http_build_query(array_merge($query, ['page' => $i]))) . '">' . $i . '</a>';
            }
            $html .= '</nav>';
        }

        return $this->render($controller, $this->t($config['label']), $html);
    }

    private function submissionCreate(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        $config = self::SUBMISSIONS[$controller];
        $model = ['contact' => 'Contact', 'order' => 'Order', 'opportunity' => 'Opportunity'][$controller];
        $fields = [
            'contact' => ['name', 'phone_number', 'email', 'subject', 'body'],
            'order' => ['name', 'company', 'phone_number', 'website', 'email', 'description'],
            'opportunity' => ['name', 'phone_number', 'resume', 'email'],
        ][$controller];
        $values = array_fill_keys($fields, '');
        $createdAt = gmdate('Y-m-d H:i:s');
        if ($request->getMethod() === 'POST') {
            $post = $this->body($request);
            $input = is_array($post[$model] ?? null) ? $post[$model] : [];
            foreach ($fields as $field) {
                $values[$field] = is_scalar($input[$field] ?? null) ? trim((string) $input[$field]) : '';
            }
            $postedCreated = is_scalar($input['created_at'] ?? null) ? trim((string) $input['created_at']) : '';
            if ($postedCreated !== '') {
                $parsed = strtotime($postedCreated);
                if ($parsed !== false) {
                    $createdAt = gmdate('Y-m-d H:i:s', $parsed);
                }
            }
            $row = [];
            foreach ($fields as $field) {
                $limit = in_array($field, ['body', 'description'], true) ? null : ($field === 'phone_number' ? 20 : 255);
                $row[$field] = $limit !== null && mb_strlen($values[$field]) > $limit
                    ? mb_substr($values[$field], 0, $limit) : $values[$field];
            }
            $row['created_at'] = $createdAt;
            $row['read_at'] = null;
            $this->db->createCommand()->insert($config['table'], $row)->execute();
            $id = (int) $this->db->getLastInsertId();

            return $this->redirect('/admin/' . $controller . '/view?id=' . $id);
        }
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Create')) . '</h1></div>'
            . '<form method="post" action="/admin/' . $controller . '/create"><input type="hidden" name="_csrf" value="' . $csrf . '">';
        foreach ($fields as $field) {
            $html .= '<div class="form-group"><label for="create-' . $field . '">' . $this->e($this->t($field)) . '</label>';
            if (in_array($field, ['body', 'description'], true)) {
                $html .= '<textarea id="create-' . $field . '" name="' . $model . '[' . $field . ']" rows="6">' . $this->e($values[$field]) . '</textarea>';
            } else {
                $html .= '<input id="create-' . $field . '" type="text" name="' . $model . '[' . $field . ']" value="' . $this->e($values[$field]) . '">';
            }
            $html .= '</div>';
        }
        $html .= '<div class="form-group"><label for="create-created_at">' . $this->e($this->t('Create Date Time')) . '</label>'
            . '<input id="create-created_at" type="text" name="' . $model . '[created_at]" value=""></div>'
            . '<button type="submit">' . $this->e($this->t('Create')) . '</button></form>';

        return $this->render($controller, $this->t('Create'), $html);
    }

    private function submissionView(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        [$row, $config] = $this->submissionRow($controller, $request);
        if ($row === null) {
            return $this->text(404, 'Not Found');
        }
        $row = $this->markRead($config['table'], $row);
        $html = '<div class="page-header"><h1>' . $this->e((string) $row['name']) . '</h1></div>';
        $html .= '<table class="table detail-view">';
        foreach ($row as $key => $value) {
            if ($key === 'read_at' && $value === null) {
                $display = '';
            } elseif ($key === 'resume' && $controller === 'opportunity') {
                $display = trim((string) $value) !== ''
                    ? '<a href="/admin/opportunity/download?id=' . (int) $row['id'] . '">' . $this->e($this->t('Download resume')) . '</a>'
                    : '<span>' . $this->e($this->t('No resume attached')) . '</span>';
            } elseif (in_array($key, ['created_at', 'updated_at'], true)) {
                $display = $this->e($this->formatTimestamp($value));
            } else {
                $display = nl2br($this->e((string) $value));
            }
            $html .= '<tr><th>' . $this->e($this->t($key)) . '</th><td>' . $display . '</td></tr>';
        }
        $html .= '</table>';
        $csrf = $this->e($this->csrfToken->getValue());
        $html .= '<form method="post" action="/admin/' . $controller . '/delete?id=' . (int) $row['id'] . '">'
            . '<input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<button type="submit" class="btn btn-danger">' . $this->e($this->t('Delete')) . '</button></form>'
            . '<p><a href="/admin/' . $controller . '/index">' . $this->e($this->t('Back')) . '</a></p>';

        return $this->render($controller, (string) $row['name'], $html);
    }

    private function submissionDetail(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        [$row, $config] = $this->submissionRow($controller, $request);
        if ($row === null) {
            return $this->text(404, 'Not Found');
        }
        $row = $this->markRead($config['table'], $row);
        $html = '<table class="table detail-view">';
        foreach ($row as $key => $value) {
            $html .= '<tr><th>' . $this->e($this->t($key)) . '</th><td>' . nl2br($this->e((string) $value)) . '</td></tr>';
        }
        $html .= '</table>';

        return $this->htmlResponse(200, $html);
    }

    private function submissionDelete(string $controller, ServerRequestInterface $request): ResponseInterface
    {
        [$row, $config] = $this->submissionRow($controller, $request);
        if ($row === null) {
            return $this->text(404, 'Not Found');
        }
        $resume = $controller === 'opportunity' ? (string) ($row['resume'] ?? '') : '';
        $this->db->createCommand()->delete($config['table'], ['id' => (int) $row['id']])->execute();
        if ($resume !== '' && preg_match('/\A[A-Za-z0-9_-]+\.pdf\z/i', $resume) === 1) {
            $root = realpath($this->resumePath);
            $path = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $resume);
            if (
                $root !== false && $path !== false && is_file($path) && !is_link($root . DIRECTORY_SEPARATOR . $resume)
                && dirname($path) === $root
            ) {
                @unlink($path);
            }
        }

        return $this->redirect('/admin/' . $controller . '/index');
    }

    private function submissionRow(string $controller, ServerRequestInterface $request): array
    {
        $config = self::SUBMISSIONS[$controller];
        $id = $this->queryId($request);
        if ($id === null) {
            return [null, $config];
        }
        $row = $this->db->createCommand('SELECT * FROM {{%' . $config['table'] . '}} WHERE id = :id', [':id' => $id])->queryOne();

        return [is_array($row) ? $row : null, $config];
    }

    private function markRead(string $table, array $row): array
    {
        if ($row['read_at'] === null) {
            $now = time();
            $this->db->createCommand()->update($table, ['read_at' => $now], ['id' => (int) $row['id']])->execute();
            $row['read_at'] = $now;
        }

        return $row;
    }

    // ===== Notifications =====

    private function notificationIndex(ServerRequestInterface $request): ResponseInterface
    {
        $filter = ($request->getQueryParams()['filter'] ?? 'all') === 'unread' ? 'unread' : 'all';
        $items = $this->submissionItems($filter === 'unread');
        $unreadCount = count($this->submissionItems(true));
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Notifications')) . '</h1>';
        if ($unreadCount > 0) {
            $html .= '<form method="post" action="/admin/notification/mark-all-read"><input type="hidden" name="_csrf" value="' . $csrf . '">'
                . '<button type="submit">' . $this->e($this->t('Mark all as read')) . '</button></form>';
        }
        $html .= '</div><div class="notification-toolbar"><a href="/admin/notification/index?filter=all">' . $this->e($this->t('All')) . '</a> '
            . '<a href="/admin/notification/index?filter=unread">' . $this->e($this->t('Unread')) . ($unreadCount > 0 ? ' (' . $unreadCount . ')' : '') . '</a></div>';
        if ($items === []) {
            $html .= '<div class="card empty-state"><h2>' . $this->e($this->t('No notifications found.')) . '</h2></div>';
        } else {
            $html .= '<div class="notification-list">';
            foreach ($items as $item) {
                $html .= '<article class="notification-item ' . ($item['read_at'] === null ? 'is-unread' : '') . '">'
                    . '<div class="notification-item-meta"><span>' . $this->e($item['label']) . '</span></div>'
                    . '<h2>' . $this->e($item['title'] !== '' ? $item['title'] : $this->t('New notification')) . '</h2>'
                    . ($item['summary'] !== '' ? '<p>' . $this->e(mb_strimwidth($item['summary'], 0, 180, '...')) . '</p>' : '')
                    . '<a href="' . $this->e($item['url']) . '">' . $this->e($this->t('View')) . '</a></article>';
            }
            $html .= '</div>';
        }

        return $this->render('notification', $this->t('Notifications'), $html);
    }

    private function notificationMarkAllRead(ServerRequestInterface $request): ResponseInterface
    {
        $now = time();
        foreach (['contact_submission', 'order_submission', 'opportunity_submission'] as $table) {
            $this->db->createCommand()->update($table, ['read_at' => $now], ['read_at' => null])->execute();
        }
        $this->flash('success', $this->t('All notifications marked as read.'));

        return $this->redirect('/admin/notification/index');
    }

    private function submissionItems(bool $unreadOnly, int $limit = 50): array
    {
        $sources = [
            ['table' => 'contact_submission', 'type' => 'contact', 'label' => $this->t('Contact')],
            ['table' => 'order_submission', 'type' => 'order', 'label' => $this->t('Service requests')],
            ['table' => 'opportunity_submission', 'type' => 'opportunity', 'label' => $this->t('Job opportunity')],
        ];
        $items = [];
        foreach ($sources as $source) {
            $rows = $this->db->createCommand(
                'SELECT * FROM {{%' . $source['table'] . '}}' . ($unreadOnly ? ' WHERE read_at IS NULL' : '')
                . ' ORDER BY created_at DESC, id DESC LIMIT :limit',
                [':limit' => $limit],
            )->queryAll();
            foreach ($rows as $row) {
                $rawCreated = $row['created_at'] ?? null;
                $created = is_numeric($rawCreated) ? (int) $rawCreated : (strtotime((string) $rawCreated) ?: 0);
                if ($source['type'] === 'contact') {
                    $title = trim((string) ($row['subject'] ?? '')) ?: trim((string) ($row['name'] ?? ''));
                    $summary = trim((string) ($row['body'] ?? ''));
                } elseif ($source['type'] === 'order') {
                    $title = trim((string) ($row['name'] ?? ''));
                    $summary = trim((string) ($row['description'] ?? ''));
                } else {
                    $title = trim((string) ($row['name'] ?? ''));
                    $summary = trim((string) ($row['email'] ?? ''));
                }
                $items[] = [
                    'type' => $source['type'], 'label' => $source['label'], 'title' => $title, 'summary' => $summary,
                    'url' => '/admin/' . $source['type'] . '/view?id=' . (int) $row['id'],
                    'created_at' => $created, 'read_at' => $row['read_at'],
                ];
            }
        }
        usort($items, static fn(array $left, array $right): int => (int) $right['created_at'] <=> (int) $left['created_at']);

        return array_slice($items, 0, $limit);
    }

    // ===== Audit =====

    private function auditIndex(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $page = $this->pageNumber($query);
        $total = (int) $this->db->createCommand('SELECT COUNT(*) FROM {{%admin_audit}}')->queryScalar();
        $rows = $this->db->createCommand(
            'SELECT a.*, u.username FROM {{%admin_audit}} a LEFT JOIN {{%user}} u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT :limit OFFSET :offset',
            [':limit' => self::PAGE_SIZE, ':offset' => ($page - 1) * self::PAGE_SIZE],
        )->queryAll();
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Audit log')) . '</h1></div>'
            . '<table class="table admin-table"><thead><tr><th>ID</th><th>' . $this->e($this->t('User')) . '</th><th>'
            . $this->e($this->t('Route')) . '</th><th>' . $this->e($this->t('Action')) . '</th><th>'
            . $this->e($this->t('Method')) . '</th><th>IP</th><th>' . $this->e($this->t('Create Date Time')) . '</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $username = $row['username'] !== null && $row['username'] !== '' ? (string) $row['username'] : $this->t('Deleted user');
            $html .= '<tr><td>' . (int) $row['id'] . '</td><td>' . $this->e($username) . '</td><td>'
                . $this->e((string) $row['route']) . '</td><td>' . $this->e((string) $row['action']) . '</td><td>'
                . $this->e((string) $row['method']) . '</td><td>' . $this->e((string) ($row['ip'] ?? '')) . '</td><td>'
                . $this->e($this->formatTimestamp($row['created_at'])) . '</td></tr>';
        }
        $html .= '</tbody></table>';
        $pageCount = max(1, (int) ceil($total / self::PAGE_SIZE));
        if ($pageCount > 1) {
            $html .= '<nav class="pagination">';
            for ($i = 1; $i <= $pageCount; $i++) {
                $html .= '<a href="?page=' . $i . '">' . $i . '</a>';
            }
            $html .= '</nav>';
        }

        return $this->render('audit', $this->t('Audit log'), $html);
    }

    // ===== Export =====

    private function exportIndex(): ResponseInterface
    {
        $csrf = $this->e($this->csrfToken->getValue());
        $types = ['contacts' => 'Contact', 'orders' => 'Service requests', 'opportunities' => 'Job opportunity', 'pages' => 'Dynamic pages'];
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Data export')) . '</h1></div><div class="card-grid admin-panels">';
        foreach ($types as $type => $label) {
            $html .= '<article class="card"><h2>' . $this->e($this->t($label)) . '</h2>'
                . '<form method="post" action="/admin/export/download?type=' . $type . '" data-download-form="true">'
                . '<input type="hidden" name="_csrf" value="' . $csrf . '">'
                . '<button type="submit">' . $this->e($this->t('Download CSV')) . '</button></form></article>';
        }
        $html .= '</div>';

        return $this->render('export', $this->t('Data export'), $html);
    }

    private function exportDownload(ServerRequestInterface $request): ResponseInterface
    {
        $type = $request->getQueryParams()['type'] ?? null;
        $map = ['contacts' => 'contact_submission', 'orders' => 'order_submission',
            'opportunities' => 'opportunity_submission', 'pages' => 'page'];
        if (!is_string($type) || !isset($map[$type])) {
            return $this->errorPage(400, 'Invalid export type.');
        }
        $rows = $this->db->createCommand('SELECT * FROM `' . $map[$type] . '`')->queryAll();
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Unable to build export.');
        }
        fwrite($stream, "\xEF\xBB\xBF");
        if ($rows !== []) {
            fputcsv($stream, array_keys($rows[0]), ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($stream, array_map([self::class, 'safeCsvValue'], $row), ',', '"', '\\');
            }
        }
        rewind($stream);
        $content = (string) stream_get_contents($stream);
        fclose($stream);
        $filename = $type . '-' . gmdate('Ymd-His') . '.csv';

        return $this->responseFactory->createResponse(200)
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withHeader('Cache-Control', 'no-store')
            ->withBody($this->streamFactory->createStream($content));
    }

    public static function safeCsvValue(mixed $value): string
    {
        $value = (string) $value;
        return preg_match('/^[=+\-@\t\r]/u', $value) === 1 ? "'" . $value : $value;
    }

    // ===== Backup =====

    private function backupIndex(): ResponseInterface
    {
        $csrf = $this->e($this->csrfToken->getValue());
        $html = '<div class="page-header"><h1>' . $this->e($this->t('Backup and restore')) . '</h1>'
            . '<p>' . $this->e($this->t('Uploaded media and resumes are not included and are not changed during restore.')) . '</p></div>'
            . '<article class="card"><h2>' . $this->e($this->t('Create backup')) . '</h2>'
            . '<form method="post" action="/admin/backup/create" data-download-form="true"><input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<button type="submit">' . $this->e($this->t('Download backup')) . '</button></form></article>'
            . '<article class="card"><h2>' . $this->e($this->t('Restore backup')) . '</h2>'
            . '<form method="post" action="/admin/backup/restore" enctype="multipart/form-data"><input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<input type="file" name="backupFile" accept="application/json" required>'
            . '<button type="submit" class="btn btn-danger">' . $this->e($this->t('Restore backup')) . '</button></form></article>';

        return $this->render('backup', $this->t('Backup and restore'), $html);
    }

    private function backupCreate(): ResponseInterface
    {
        $json = $this->backup->create();
        $filename = 'database-backup-' . gmdate('Ymd-His') . '.json';

        return $this->responseFactory->createResponse(200)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withHeader('Cache-Control', 'no-store')
            ->withBody($this->streamFactory->createStream($json));
    }

    private function backupRestore(ServerRequestInterface $request): ResponseInterface
    {
        $file = $request->getUploadedFiles()['backupFile'] ?? null;
        if (!$file instanceof \Psr\Http\Message\UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->errorPage(400, $this->t('Select a valid backup file.'));
        }
        $name = strtolower(pathinfo((string) $file->getClientFilename(), PATHINFO_EXTENSION));
        $size = $file->getSize();
        if ($name !== 'json' || $size === null || $size > 50 * 1024 * 1024) {
            return $this->errorPage(400, $this->t('Select a valid backup file.'));
        }
        $temporary = $file->getStream()->getMetadata('uri');
        if (!is_string($temporary) || !is_file($temporary)) {
            return $this->errorPage(400, $this->t('The backup file could not be read.'));
        }
        $contents = file_get_contents($temporary);
        if ($contents === false || trim($contents) === '') {
            return $this->errorPage(400, $this->t('The backup file could not be read.'));
        }
        try {
            $this->backup->restore($contents);
        } catch (Throwable) {
            return $this->errorPage(400, $this->t('The backup file is invalid.'));
        }
        $this->flash('success', $this->t('Backup restored successfully.'));

        return $this->redirect('/admin/backup/index');
    }

    // ===== About =====

    private function aboutIndex(): ResponseInterface
    {
        $version = getenv('APP_VERSION') ?: '1.3.0';
        $release = getenv('APP_RELEASE_DATE') ?: '2026-09-14';
        $html = '<div class="page-header"><h1>' . $this->e($this->t('About system')) . '</h1></div>'
            . '<section class="card"><h2>Kaman CMS</h2>'
            . '<dl><dt>' . $this->e($this->t('Version')) . '</dt><dd dir="ltr">' . $this->e($version) . '</dd>'
            . '<dt>' . $this->e($this->t('Release date')) . '</dt><dd dir="ltr">' . $this->e($release) . '</dd></dl></section>';

        return $this->render('about', $this->t('About system'), $html);
    }

    // ===== Shared helpers =====

    private function render(string $active, string $title, string $content): ResponseInterface
    {
        $html = $this->views->renderPartial('admin/ops', [
            'direction' => 'rtl', 'locale' => 'fa-IR', 'title' => $title, 'content' => $content,
            'flashMessages' => $this->consumeFlash(), 'csrfToken' => $this->csrfToken->getValue(),
            'shell' => $this->adminShell($active),
            'labels' => ['Admin panel' => $this->t('Admin panel'), 'Logout' => $this->t('Logout')],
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
            $row = $this->db->createCommand('SELECT username, full_name FROM {{%user}} WHERE id = :id LIMIT 1', [':id' => (int) $identity->getId()])->queryOne();
            if (is_array($row)) {
                $username = (string) ($row['username'] ?? '');
                $name = trim((string) ($row['full_name'] ?? '')) ?: $username;
            }
        }
        $groups = [['label' => null, 'items' => [['label' => $this->t('Dashboard'), 'href' => '/admin', 'key' => 'dashboard']]]];
        $content = [];
        if ($can('manageContent')) {
            $content[] = ['label' => $this->t('Blog'), 'href' => '/admin/blog/index', 'key' => 'blog'];
            $content[] = ['label' => $this->t('Dynamic pages'), 'href' => '/admin/page/index', 'key' => 'page'];
            $content[] = ['label' => $this->t('Menu management'), 'href' => '/admin/menu/index', 'key' => 'menu'];
        }
        if ($can('manageMedia')) {
            $content[] = ['label' => $this->t('Media library'), 'href' => '/admin/media/index', 'key' => 'media'];
        }
        if ($content !== []) {
            $groups[] = ['label' => $this->t('Content'), 'items' => $content];
        }
        $submissions = [];
        if ($can('viewSubmissions')) {
            $submissions[] = ['label' => $this->t('Notifications'), 'href' => '/admin/notification/index', 'key' => 'notification'];
            $submissions[] = ['label' => $this->t('Contact'), 'href' => '/admin/contact/index', 'key' => 'contact'];
            $submissions[] = ['label' => $this->t('Service requests'), 'href' => '/admin/order/index', 'key' => 'order'];
            $submissions[] = ['label' => $this->t('Job opportunity'), 'href' => '/admin/opportunity/index', 'key' => 'opportunity'];
        }
        if ($submissions !== []) {
            $groups[] = ['label' => $this->t('Submissions'), 'items' => $submissions];
        }
        $admin = [];
        if ($can('manageSettings')) {
            $admin[] = ['label' => $this->t('Setting'), 'href' => '/admin/setting/index', 'key' => 'setting'];
        }
        if ($can('manageSystem')) {
            $admin[] = ['label' => $this->t('System'), 'href' => '/admin/setting/system', 'key' => 'system'];
            $admin[] = ['label' => $this->t('Email settings'), 'href' => '/admin/setting/email', 'key' => 'email'];
        }
        if ($can('manageUsers')) {
            $admin[] = ['label' => $this->t('User management'), 'href' => '/admin/user/index', 'key' => 'user'];
        }
        if ($can('manageBackup')) {
            $admin[] = ['label' => $this->t('Backup and restore'), 'href' => '/admin/backup/index', 'key' => 'backup'];
        }
        if ($can('exportData')) {
            $admin[] = ['label' => $this->t('Data export'), 'href' => '/admin/export/index', 'key' => 'export'];
        }
        if ($can('viewAudit')) {
            $admin[] = ['label' => $this->t('Audit log'), 'href' => '/admin/audit/index', 'key' => 'audit'];
        }
        $admin[] = ['label' => $this->t('About system'), 'href' => '/admin/about/index', 'key' => 'about'];
        $groups[] = ['label' => $this->t('Administration'), 'items' => $admin];

        return [
            'active' => $active, 'siteName' => 'KamanCMS',
            'user' => ['name' => $name, 'username' => $username === '' ? '' : '@' . $username, 'initial' => $name === '' ? '' : mb_strtoupper(mb_substr($name, 0, 1))],
            'groups' => $groups,
        ];
    }

    private function body(ServerRequestInterface $request): array
    {
        $parsed = $request->getParsedBody();
        return is_array($parsed) ? $parsed : [];
    }

    private function queryId(ServerRequestInterface $request): ?int
    {
        $raw = $request->getQueryParams()['id'] ?? null;
        if (!is_scalar($raw) || !ctype_digit((string) $raw)) {
            return null;
        }
        $id = (int) $raw;
        return $id > 0 ? $id : null;
    }

    private function pageNumber(array $query): int
    {
        $page = $query['page'] ?? '1';
        return is_scalar($page) && ctype_digit((string) $page) && (int) $page > 0 ? (int) $page : 1;
    }

    private function checkbox(mixed $value): string
    {
        return in_array($value, [true, 1, '1', 'true', 'on'], true) ? '1' : '0';
    }

    private function formatTimestamp(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
        return $timestamp === false ? '' : gmdate('Y/m/d H:i', $timestamp);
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

    private function errorPage(int $status, string $message): ResponseInterface
    {
        return $this->htmlResponse($status, '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Error</title></head>'
            . '<body><h1>Error</h1><p>' . $this->e($message) . '</p></body></html>');
    }

    private function text(int $status, string $body): ResponseInterface
    {
        return $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withBody($this->streamFactory->createStream($body));
    }
}
