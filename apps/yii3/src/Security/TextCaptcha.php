<?php

declare(strict_types=1);

namespace Kaman\Yii3\Security;

use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

final class TextCaptcha
{
    private const SESSION_KEY = 'publicForm.textCaptcha';

    public function __construct(private readonly SessionInterface $session, private readonly TranslatorInterface $translator)
    {
    }

    public function question(string $locale): string
    {
        $challenge = $this->session->get(self::SESSION_KEY);
        if (!is_array($challenge) || !isset($challenge['question'], $challenge['answer'])) {
            $left = random_int(2, 9);
            $right = random_int(1, 9);
            $challenge = [
                'question' => $this->translator->translate('What is {left} + {right}?', ['left' => $left, 'right' => $right], 'app', $locale),
                'answer' => (string) ($left + $right),
            ];
            $this->session->set(self::SESSION_KEY, $challenge);
        }
        return (string) $challenge['question'];
    }

    public function validate(mixed $value): bool
    {
        $challenge = $this->session->get(self::SESSION_KEY);
        if (!is_scalar($value) || !is_array($challenge) || !isset($challenge['answer'])) {
            return false;
        }
        $valid = hash_equals((string) $challenge['answer'], trim((string) $value));
        if ($valid) {
            $this->session->remove(self::SESSION_KEY);
        }
        return $valid;
    }
}
