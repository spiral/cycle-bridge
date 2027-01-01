<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\CycleOrm;

use Cycle\ORM\SchemaInterface;
use Spiral\App\Entities\User;
use Spiral\Boot\MemoryInterface;
use Spiral\Cycle\Config\CycleConfig;
use Spiral\Testing\Attribute\Env;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class SyncCommandTest extends ConsoleTest
{
    public const ENV = [
        'USE_MIGRATIONS' => true,
    ];

    #[Env('SAFE_MIGRATIONS', 'false')]
    #[Test]
    public function testUnsafeSync(): void
    {
        $output = $this->runCommand('cycle:sync', [
            '--no-interaction' => true,
        ]);

        Assert::string($output)->contains('This operation is not recommended for production environment.')->contains('Cancelling operation...');
    }

    #[Env('SAFE_MIGRATIONS', 'true')]
    #[Test]
    public function testSync(): void
    {
        $output = $this->runCommand('cycle:sync');
        Assert::string($output)->contains('default.users');

        $u = new User('Antony');
        $this->getEntityManager()->persist($u)->run();

        Assert::same($u->id, 1);
    }

    #[Env('SAFE_MIGRATIONS', 'true')]
    #[Test]
    public function testSyncDebug(): void
    {
        $this->assertConsoleCommandOutputContainsStrings('cycle:sync', ['-vvv'], [
            'default.users',
            'create table',
            'add column',
            'add index',
        ]);

        $u = new User('Antony');
        $this->getEntityManager()->persist($u)->run();

        Assert::same($u->id, 1);
    }

    #[Env('SAFE_MIGRATIONS', 'true')]
    #[Test]
    public function testSchemaDefaultsShouldBePassedToCompiler(): void
    {
        $config['schema']['defaults'][SchemaInterface::TYPECAST_HANDLER][] = 'foo';

        $memory = new class implements MemoryInterface {
            private mixed $data;

            public function loadData(string $section): mixed
            {
                return $this->data[$section];
            }

            public function saveData(string $section, mixed $data): void
            {
                $this->data[$section] = $data;
            }
        };

        $this->getContainer()->bind(CycleConfig::class, new CycleConfig($config));
        $this->getContainer()->bindSingleton(MemoryInterface::class, $memory);

        $this->runCommand('cycle:sync');

        Assert::same($memory->loadData('cycle')['role'][SchemaInterface::TYPECAST_HANDLER], ['foo']);
    }
}
