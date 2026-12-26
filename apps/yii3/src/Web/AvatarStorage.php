<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

final class AvatarStorage
{
    public function __construct(private readonly string $directory)
    {
    }

    public static function validPath(?string $path): bool
    {
        return $path !== null && preg_match('#^upload/avatar/[A-Za-z0-9_-]{32}\.(?:png|jpe?g|webp)$#iD', $path) === 1;
    }

    public function store(mixed $file): ?string
    {
        if ($file === null || $file instanceof UploadedFileInterface && $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$file instanceof UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('File upload failed.');
        }
        $extension = strtolower(pathinfo($file->getClientFilename() ?? '', PATHINFO_EXTENSION));
        $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'];
        if (!isset($types[$extension]) || ($file->getSize() ?? 0) > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('PNG, JPG or WebP up to 2 MB.');
        }
        $stream = $file->getStream();
        $stream->rewind();
        $bytes = $stream->read(2 * 1024 * 1024 + 1);
        $stream->rewind();
        $image = @getimagesizefromstring($bytes);
        if (
            $bytes === '' || strlen($bytes) > 2 * 1024 * 1024 || $image === false
            || $image['mime'] !== $types[$extension] || (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== $types[$extension]
        ) {
            throw new InvalidArgumentException('Invalid profile photo.');
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0750, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Cannot create avatar directory.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $path = $this->directory . '/' . $name;
        try {
            $file->moveTo($path);
            chmod($path, 0640);
        } catch (\Throwable $e) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $e;
        }
        return 'upload/avatar/' . $name;
    }

    public function delete(?string $path): void
    {
        if (!self::validPath($path)) {
            return;
        }
        $file = $this->directory . '/' . basename($path);
        $root = realpath($this->directory);
        if ($root !== false && !is_link($file) && is_file($file) && dirname((string) realpath($file)) === $root) {
            if (!unlink($file)) {
                throw new \RuntimeException('Cannot remove avatar.');
            }
        }
    }

    public function file(?string $path): ?string
    {
        if (!self::validPath($path)) {
            return null;
        }
        $file = $this->directory . '/' . basename($path);
        $root = realpath($this->directory);
        return $root !== false && !is_link($file) && is_file($file) && is_readable($file)
            && dirname((string) realpath($file)) === $root ? $file : null;
    }
}
