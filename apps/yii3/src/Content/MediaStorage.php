<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class MediaStorage
{
    private const MAX_SIZE = 10485760;
    private const MIME_BY_EXTENSION = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    public function __construct(private readonly string $webroot)
    {
    }

    public static function normalizeFolder(mixed $folder): string
    {
        $folder = trim(str_replace(['\\', '/'], '-', (string) $folder));
        $folder = preg_replace('/[^A-Za-z0-9_-]+/', '-', $folder);

        return trim((string) $folder, '-_');
    }

    /** Validates type and content, then stores a random name below upload/media. */
    public function store(UploadedFileInterface $file, string $folder = ''): array
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('File upload failed.');
        }
        $clientName = str_replace('\\', '/', (string) $file->getClientFilename());
        $originalName = basename($clientName);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset(self::MIME_BY_EXTENSION[$extension])) {
            throw new InvalidArgumentException('Only png, jpg, jpeg, gif, webp and pdf files are allowed.');
        }
        $temporary = $file->getStream()->getMetadata('uri');
        $size = $file->getSize();
        if (!is_string($temporary) || !is_file($temporary)) {
            throw new InvalidArgumentException('File upload failed.');
        }
        $actualSize = filesize($temporary);
        if ($actualSize === false || $actualSize < 1 || $actualSize > self::MAX_SIZE || ($size !== null && $size > self::MAX_SIZE)) {
            throw new InvalidArgumentException('The file is too big. Maximum size is 10 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        if (!is_string($mime) || strtolower($mime) !== self::MIME_BY_EXTENSION[$extension]) {
            throw new InvalidArgumentException('The file type does not match its extension.');
        }
        if ($extension === 'pdf' && !str_starts_with((string) file_get_contents($temporary, false, null, 0, 5), '%PDF-')) {
            throw new InvalidArgumentException('Invalid PDF file.');
        }
        $folder = self::normalizeFolder($folder);
        $name = bin2hex(random_bytes(20)) . '.' . $extension;
        $relative = 'upload/media/' . ($folder === '' ? '' : $folder . '/') . $name;
        $target = $this->webroot . '/' . $relative;
        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create media directory.');
        }
        $file->moveTo($target);
        @chmod($target, 0640);

        return [
            'path' => $relative,
            'folder' => $folder,
            'original_name' => mb_substr($originalName, 0, 255),
            'mime_type' => self::MIME_BY_EXTENSION[$extension],
            'extension' => $extension,
            'size' => (int) $actualSize,
        ];
    }

    public function delete(?string $relative): void
    {
        if (
            $relative === null
            || preg_match('#\Aupload/media/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9]{40}\.(?:png|jpe?g|gif|webp|pdf)\z#D', $relative) !== 1
        ) {
            return;
        }
        $root = realpath($this->webroot . '/upload/media');
        if ($root === false) {
            return;
        }
        $path = realpath($this->webroot . '/' . $relative);
        if (
            $path === false || !is_file($path) || is_link($this->webroot . '/' . $relative)
            || !str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        ) {
            return;
        }
        if (!unlink($path)) {
            throw new RuntimeException('Unable to delete media file.');
        }
    }
}
