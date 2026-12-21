<?php

declare(strict_types=1);

namespace Kaman\Yii3\Security;

use Kaman\Yii3\Rbac\RouteAuthorization;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\User\CurrentUser;

final class ResumeAction
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly CurrentUser $user,
        private readonly RouteAuthorization $authorization,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams,
        private readonly string $resumePath,
    ) {
    }

    public function download(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->user->isGuest()) {
            return $this->responses->createResponse(302)->withHeader('Location', '/fa/login?returnUrl=' . rawurlencode((string) $request->getUri()->withScheme('')->withHost('')));
        }
        if (!$this->authorization->allows($this->user->getId(), 'opportunity', 'download')) {
            return $this->text(403, 'Forbidden');
        }
        $id = $request->getQueryParams()['id'] ?? null;
        if (!is_string($id) || !ctype_digit($id) || (int) $id < 1 || (string) (int) $id !== $id) {
            return $this->text(404, 'Not Found');
        }
        $row = $this->db->createCommand('SELECT resume FROM {{%opportunity_submission}} WHERE id = :id', [':id' => (int) $id])->queryOne();
        $name = $row['resume'] ?? null;
        // Accept legacy basenames, but never separators, drive names, streams or dot entries.
        if (!is_string($name) || !preg_match('/\A[A-Za-z0-9_-]+\.pdf\z/i', $name)) {
            return $this->text(404, 'Not Found');
        }
        $root = realpath($this->resumePath);
        $path = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $name);
        if (
            $path === false || !is_file($path) || !is_readable($path)
            || dirname($path) !== $root || is_link($root . DIRECTORY_SEPARATOR . $name)
        ) {
            return $this->text(404, 'Not Found');
        }
        return $this->responses->createResponse()
            ->withHeader('Content-Type', 'application/pdf')
            ->withHeader('Content-Disposition', 'attachment; filename="resume-' . $id . '.pdf"')
            ->withHeader('Cache-Control', 'private, no-store')
            ->withBody($this->streams->createStreamFromFile($path, 'rb'));
    }

    private function text(int $status, string $body): ResponseInterface
    {
        return $this->responses->createResponse($status)->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store')->withBody($this->streams->createStream($body));
    }
}
