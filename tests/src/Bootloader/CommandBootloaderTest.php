<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Spiral\Cycle\Console\Command\CycleOrm;
use Spiral\Cycle\Console\Command\Database;
use Spiral\Cycle\Console\Command\Migrate;
use Spiral\Cycle\Console\Command\Scaffolder;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class CommandBootloaderTest extends BaseTest
{
    #[Test]
    public function testCommandsShouldBeRegistered(): void
    {
        $commands = [
            Database\ListCommand::class,
            Database\TableCommand::class,
            CycleOrm\UpdateCommand::class,
            CycleOrm\RenderCommand::class,
            CycleOrm\SyncCommand::class,
            CycleOrm\MigrateCommand::class,
            Migrate\InitCommand::class,
            Migrate\StatusCommand::class,
            Migrate\MigrateCommand::class,
            Migrate\RollbackCommand::class,
            Migrate\ReplayCommand::class,
            Scaffolder\MigrationCommand::class,
            Scaffolder\EntityCommand::class,
            Scaffolder\RepositoryCommand::class,
        ];

        $registeredCommands = $this->getConfig('console')['commands'] ?? [];

        foreach ($commands as $command) {
            Assert::contains($registeredCommands, $command);
        }
    }
}
