<?php

declare(strict_types=1);

namespace Wexample\SymfonyRemoteTrafficDs\Tests\Fixtures;

use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Interface\RemoteInterface;

/**
 * A remote the fixture app declares, never asked: the screens only read its label.
 */
final readonly class KrakenRemote implements RemoteInterface
{
    public function getKey(): string
    {
        return 'kraken';
    }

    public function getLabel(): string
    {
        return 'Kraken exchange';
    }

    public function checkStatus(): RemoteStatus
    {
        return RemoteStatus::up();
    }
}
