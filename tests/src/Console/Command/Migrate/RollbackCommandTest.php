<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\Migrate;

use Cycle\Database\DatabaseInterface;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class RollbackCommandTest extends ConsoleTest
{
    public const ENV = [
        'SAFE_MIGRATIONS' => true,
        'USE_MIGRATIONS' => true,
    ];

    #[Test]
    public function testMigrateRollback(): void
    {
        /** @var DatabaseInterface $db */
        $db = $this->getContainer()->get(DatabaseInterface::class);
        Assert::same($db->getTables(), []);

        $this->runCommand('migrate:init');

        $this->assertConsoleCommandOutputContainsStrings('migrate:rollback', [], 'No');

        $this->runCommand('cycle:migrate');

        Assert::count($db->getTables(), 1);

        $this->runCommand('migrate');

        Assert::count($db->getTables(), 4);

        $this->runCommand('migrate:rollback');

        Assert::count($db->getTables(), 1);
    }
}
