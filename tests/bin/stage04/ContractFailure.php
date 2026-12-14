<?php

declare(strict_types=1);

final class ContractFailure extends RuntimeException
{
    public function __construct(string $check)
    {
        parent::__construct($check);
    }
}
