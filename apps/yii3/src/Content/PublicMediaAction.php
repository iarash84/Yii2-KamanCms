<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;
use Yiisoft\Router\CurrentRoute;

final class PublicMediaAction
{
    private readonly string $directory;

    public function __construct(
        string $directory,
        private readonly CurrentRoute $route,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams,
    ) {
        $resolved = realpath($directory);
        if ($resolved === false || !is_dir($resolved)) {
            throw new RuntimeException('The existing public upload directory is unavailable.');
        }
        $this->directory = rtrim($resolved, DIRECTORY_SEPARATOR);
    }

    public function handle(): ResponseInterface
    {
        return $this->handlePath((string) $this->route->getArgument('path'));
    }

    public function handlePath(string $relative): ResponseInterface
    {
        $relative = rawurldecode($relative);
        if (
            $relative === '' || str_contains($relative, "\0") || str_contains($relative, '\\')
            || str_starts_with($relative, '/') || preg_match('#(?:^|/)\.\.?(/|$)#', $relative)
        ) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        $types = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'pdf' => 'application/pdf',
        ];
        if (!isset($types[$extension])) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }
        $path = realpath($this->directory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if (
            $path === false || !is_file($path)
            || !str_starts_with(strtolower($path), strtolower($this->directory . DIRECTORY_SEPARATOR))
        ) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime !== $types[$extension]) {
            return $this->response(404, 'Not Found', 'text/plain; charset=utf-8');
        }
        $size = filesize($path);
        if ($size === false) {
            throw new RuntimeException('Unable to inspect a public image from the existing upload directory.');
        }
        $response = $this->responses->createResponse(200)
            ->withHeader('Content-Type', $mime)
            ->withHeader('Content-Length', (string) $size)
            ->withHeader('Cache-Control', 'public, max-age=3600')
            ->withHeader('X-Content-Type-Options', 'nosniff');
        if ($extension === 'pdf') {
            $response = $response->withHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"');
        }
        return $response->withBody($this->streams->createStreamFromFile($path));
    }

    private function response(int $status, string $body, string $type): ResponseInterface
    {
        return $this->responses->createResponse($status)
            ->withHeader('Content-Type', $type)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withBody($this->streams->createStream($body));
    }
}
