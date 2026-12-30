<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Tests\Support;

use Ddr\ForgeTestBranches\Logger;
use Override;

/**
 * Keeps every record in memory, in the order it was logged, so a test can
 * assert the level, the message and the context of each one.
 */
class RecordingLogger extends Logger
{
    /** @var array<int, array{string, string, array<string, mixed>}> */
    public array $records = [];

    public function __construct()
    {
    }

    #[Override]
    public function info(string $message, array $context = []): void
    {
        $this->records[] = ['info', $message, $context];
    }

    #[Override]
    public function error(string $message, array $context = []): void
    {
        $this->records[] = ['error', $message, $context];
    }

    #[Override]
    public function debug(string $message, array $context = []): void
    {
        $this->records[] = ['debug', $message, $context];
    }

    #[Override]
    public function warning(string $message, array $context = []): void
    {
        $this->records[] = ['warning', $message, $context];
    }
}
