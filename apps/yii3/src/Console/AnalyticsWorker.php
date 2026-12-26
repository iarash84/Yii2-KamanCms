<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use Throwable;

final class AnalyticsWorker
{
    public function __construct(
        private readonly AnalyticsQueue $queue,
        private readonly AnalyticsProcessor $processor,
    ) {
    }

    /**
     * @param callable(string): void $stdout
     * @param callable(string): void $stderr
     */
    public function run(bool $once, callable $stdout, callable $stderr): int
    {
        $lock = $this->queue->acquireWorkerLock();
        if ($lock === null) {
            $stderr("Another analytics worker is already running.\n");
            return 1;
        }
        try {
            do {
                $file = $this->queue->claim();
                if ($file !== null) {
                    try {
                        $count = $this->processor->processFile($file);
                    } catch (Throwable $exception) {
                        // Leave the claimed .processing file for inspection; no event is silently dropped.
                        throw $exception;
                    }
                    $this->queue->complete($file);
                    $stdout("Processed {$count} analytics events.\n");
                } elseif (!$once) {
                    usleep(500000);
                }
            } while (!$once);
            return 0;
        } finally {
            $this->queue->releaseWorkerLock($lock);
        }
    }
}
