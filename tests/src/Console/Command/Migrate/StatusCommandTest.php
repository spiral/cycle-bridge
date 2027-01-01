<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\Migrate;

use Cycle\Database\Database;
use Cycle\Database\DatabaseInterface;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class StatusCommandTest extends ConsoleTest
{
    public const ENV = [
        'SAFE_MIGRATIONS' => true,
        'USE_MIGRATIONS' => true,
    ];

    #[Test]
    public function testCheckMigratinoStatus(): void
    {
        /** @var Database $db */
        $db = $this->getContainer()->get(DatabaseInterface::class);
        Assert::count($db->getTables(), 0);

        $this->assertConsoleCommandOutputContainsStrings('migrate:status', [], 'No migrations');

        $this->runCommand('migrate:init');

        $out = $this->runCommand('migrate:status');
        Assert::string($out)->contains('No migrations');

        $this->runCommand('cycle:migrate');
        Assert::count($db->getTables(), 1);

        $out = $this->runCommand('migrate:status');
        Assert::string($out)->contains('not executed yet');

        $this->runCommand('migrate');
        Assert::count($db->getTables(), 4);

        $out2 = $this->runCommand('migrate:status');
        Assert::notSame($out2, $out);
    }
}
