<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\Migrate;

use Cycle\Database\DatabaseInterface;
use Spiral\Testing\Attribute\Env;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class MigrateCommandTest extends ConsoleTest
{
    public const ENV = [
        'USE_MIGRATIONS' => true,
    ];

    #[Env('SAFE_MIGRATIONS', true)]
    #[Test]
    public function testMigrate(): void
    {
        $db = $this->initMigrations();
        $this->runCommand('migrate');
        Assert::count($db->getTables(), 4);
    }

    #[Env('SAFE_MIGRATIONS', false)]
    public function tesForceMigrate(): void
    {
        $db = $this->initMigrations();
        $this->runCommand('migrate', ['--force' => true]);
        Assert::count($db->getTables(), 4);
    }

    #[Env('SAFE_MIGRATIONS', false)]
    #[Test]
    public function testUnsafeMigrate(): void
    {
        $db = $this->initMigrations();
        $output = $this->runCommand('migrate', [
            '--no-interaction' => true,
        ]);
        Assert::string($output)->contains('Confirmation is required to run migrations!')->contains('Cancelling operation...');
        Assert::count($db->getTables(), 1);
    }

    /**
     * @throws \Throwable
     */
    public function initMigrations(): DatabaseInterface
    {
        /** @var DatabaseInterface $db */
        $db = $this->getContainer()->get(DatabaseInterface::class);
        Assert::same($db->getTables(), []);

        $this->runCommand('migrate:init');
        $this->runCommand('cycle:migrate');

        Assert::count($db->getTables(), 1);

        return $db;
    }
}
