<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use RuntimeException;

final class PublicHtml
{
    private readonly \HTMLPurifier $purifier;

    public function __construct(string $cachePath)
    {
        if (!class_exists(\HTMLPurifier::class) || !class_exists(\HTMLPurifier_Config::class)) {
            throw new RuntimeException('The installed HTML Purifier dependency is required to render stored public content.');
        }
        if (!is_dir($cachePath) && !mkdir($cachePath, 0700, true) && !is_dir($cachePath)) {
            throw new RuntimeException('Unable to prepare the private HTML Purifier cache directory.');
        }
        if (!is_writable($cachePath)) {
            throw new RuntimeException('The private HTML Purifier cache directory is not writable.');
        }
        $configuration = \HTMLPurifier_Config::createDefault();
        $configuration->set('Cache.SerializerPath', $cachePath);
        $this->purifier = new \HTMLPurifier($configuration);
    }

    public function clean(string $html): string
    {
        return $this->purifier->purify($html);
    }
}
