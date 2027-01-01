<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\Migrate;

use Cycle\Database\Database;
use Cycle\Database\DatabaseInterface;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class InitCommandTest extends ConsoleTest
{
    public const ENV = [
        'SAFE_MIGRATIONS' => true,
        'USE_MIGRATIONS' => true,
    ];

    #[Test]
    public function testMigrationTableShouldBeCreated(): void
    {
        /** @var Database $db */
        $db = $this->getContainer()->get(DatabaseInterface::class);

        Assert::count($db->getTables(), 0);

        $this->runCommand('migrate:init');

        Assert::count($db->getTables(), 1);
        Assert::same($db->getTables()[0]->getName(), 'migrations');
    }
}
