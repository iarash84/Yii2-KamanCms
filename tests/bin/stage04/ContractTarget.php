<?php

declare(strict_types=1);

final class ContractTarget
{
    public string $baseUrl;
    public PDO $db;
    public string $mailDir;
    public string $resumeDir;

    public function __construct(array $config)
    {
        $this->baseUrl = $config['base-url'];
        $dsn = $config['db-dsn'];
        if (!is_string($dsn) || $dsn === '') {
            throw new RuntimeException('Set STAGE04_DB_DSN for the isolated fixture database.');
        }
        $this->db = new PDO($dsn, (string) $config['db-user'], (string) $config['db-password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->mailDir = (string) $config['mail-dir'];
        $this->resumeDir = (string) $config['resume-dir'];
    }
}
