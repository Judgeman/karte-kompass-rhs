<?php

namespace App\Support;

final readonly class CheckResult
{
    public function __construct(
        public bool $correct,
        public string $feedback = '',
    ) {}
}
