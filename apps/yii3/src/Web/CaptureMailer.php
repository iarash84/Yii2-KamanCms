<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/** Private MIME capture only; deliberately has no transport or network capability. */
final class CaptureMailer implements MailerInterface
{
    public function __construct(private readonly string $directory)
    {
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        $message->ensureValidity();
        if (!$message instanceof Email) {
            throw new \InvalidArgumentException('Email required.');
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Cannot create mail capture.');
        }
        $id = bin2hex(random_bytes(16));
        $mime = $message->toString();
        // Keep the existing private inspection format alongside the usable MIME message.
        preg_match('#/en/site/reset-password\?token=[A-Za-z0-9_%.-]+#', $message->getTextBody() ?? '', $match);
        $metadata = json_encode(['to' => $message->getTo()[0]->getAddress(), 'resetPath' => $match[0] ?? null], JSON_THROW_ON_ERROR);
        $files = [$id . '.eml' => $mime, $id . '.json' => $metadata];
        try {
            foreach ($files as $name => $bytes) {
                $path = $this->directory . '/' . $name;
                $handle = fopen($path, 'x');
                if ($handle === false) {
                    throw new \RuntimeException('Cannot create mail capture.');
                }
                try {
                    chmod($path, 0600);
                    if (fwrite($handle, $bytes) !== strlen($bytes) || !fflush($handle)) {
                        throw new \RuntimeException('Cannot write mail capture.');
                    }
                } finally {
                    fclose($handle);
                }
            }
        } catch (\Throwable $e) {
            foreach (array_keys($files) as $name) {
                if (is_file($this->directory . '/' . $name)) {
                    unlink($this->directory . '/' . $name);
                }
            }
            throw $e;
        }
    }
}
