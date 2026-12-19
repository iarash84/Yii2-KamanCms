<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Kaman\Yii3\Infrastructure\SystemSettings;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Yiisoft\Db\Connection\ConnectionInterface;

/** Sends form notifications with the same settings, recipients and failure handling as Yii2. */
final class FormNotifier
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly SystemSettings $settings,
        private readonly MailerInterface $captureMailer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function formSubmitted(string $type, array $data): bool
    {
        if (!filter_var($this->settings->getValue('notify_' . $type, '1'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }
        $recipients = $this->recipients();
        if ($recipients === []) {
            return false;
        }
        $labels = ['contact' => 'contact', 'order' => 'service request', 'opportunity' => 'job application'];
        $label = $labels[$type] ?? $type;
        $body = "New {$label} submission\n\n";
        foreach ($data as $key => $value) {
            if (is_scalar($value) && !in_array($key, ['verifyCode', 'resume'], true)) {
                $body .= $key . ': ' . strip_tags((string) $value) . "\n";
            }
        }
        $fromEmail = (string) ($this->settings->getValue('mail_from_email', 'support@example.com') ?: 'support@example.com');
        $fromName = (string) ($this->settings->getValue('mail_from_name', 'My Application') ?: 'My Application');
        try {
            $mailer = $this->selectMailer();
            $sent = false;
            foreach ($recipients as $recipient) {
                $message = (new Email())
                    ->from(new Address($fromEmail, $fromName))
                    ->to($recipient)
                    ->subject("New {$label} submission")
                    ->text($body);
                $mailer->send($message);
                $sent = true;
            }
            return $sent;
        } catch (\Throwable $e) {
            $this->logger->warning('Form notification failed: ' . $e->getMessage());
            return false;
        }
    }

    private function selectMailer(): MailerInterface
    {
        $host = (string) ($this->settings->getValue('smtp_host') ?: '');
        $useFileTransport = filter_var($this->settings->getValue('mail_file_transport', '1'), FILTER_VALIDATE_BOOLEAN);
        if ($host === '' || $useFileTransport) {
            return $this->captureMailer;
        }
        $encryption = strtolower((string) ($this->settings->getValue('smtp_encryption', 'tls') ?? ''));
        $options = [];
        if ($encryption === 'tls') {
            $options['require_tls'] = true;
        } elseif ($encryption === '') {
            $options['auto_tls'] = false;
        }
        $dsn = new Dsn(
            $encryption === 'ssl' ? 'smtps' : 'smtp',
            $host,
            ((string) $this->settings->getValue('smtp_username')) ?: null,
            ((string) $this->settings->getValue('smtp_password')) ?: null,
            (int) $this->settings->getValue('smtp_port', 587),
            $options,
        );
        return new Mailer((new EsmtpTransportFactory())->create($dsn));
    }

    /** @return list<string> */
    private function recipients(): array
    {
        $recipients = [];
        $configured = $this->settings->getValue('notification_email', 'admin@example.com');
        if (is_string($configured) && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $configured;
        }
        if (filter_var($this->settings->getValue('notify_admins', '0'), FILTER_VALIDATE_BOOLEAN)) {
            $assignments = $this->db->createCommand(
                "SELECT user_id FROM {{%auth_assignment}} WHERE item_name IN ('admin', 'superAdmin')",
            )->queryColumn();
            $ids = array_values(array_unique(array_filter(array_map('intval', $assignments), static fn(int $id): bool => $id > 0)));
            if ($ids !== []) {
                $placeholders = [];
                $parameters = [];
                foreach ($ids as $index => $id) {
                    $key = ':id' . $index;
                    $placeholders[] = $key;
                    $parameters[$key] = $id;
                }
                $emails = $this->db->createCommand(
                    'SELECT email FROM {{%user}} WHERE status = 10 AND id IN (' . implode(', ', $placeholders) . ')',
                    $parameters,
                )->queryColumn();
                foreach ($emails as $email) {
                    if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $recipients[] = $email;
                    }
                }
            }
        }
        return array_values(array_unique($recipients));
    }
}
