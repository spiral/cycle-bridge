<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\CycleOrm;

use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Mockery as m;
use Spiral\App\Entities\User;
use Spiral\Boot\MemoryInterface;
use Spiral\Cycle\Config\CycleConfig;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class UpdateCommandTest extends ConsoleTest
{
    public const ENV = [
        'SAFE_MIGRATIONS' => true,
        'USE_MIGRATIONS' => true,
        'CYCLE_SCHEMA_CACHE' => true,
    ];

    #[Test]
    public function testGetSchema(): void
    {
        $this->runCommand('cycle');

        /** @var SchemaInterface $schema */
        $schema = $this->getContainer()->get(SchemaInterface::class);

        Assert::true($schema->defines('user'));

        Assert::same($schema->define('user', Schema::ENTITY), User::class);
    }

    #[Test]
    public function testGetSchemaFromMemory(): void
    {
        $memory = m::mock(MemoryInterface::class);
        $this->getContainer()->bind(MemoryInterface::class, $memory);

        $memory->shouldReceive('saveData')->once();
        $memory->shouldReceive('loadData')->once()->andReturn(new Schema([]));
        $this->runCommand('cycle');

        /** @var SchemaInterface $schema */
        $schema = $this->getContainer()->get(SchemaInterface::class);

        Assert::false($schema->defines('user'));
    }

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

        $this->runCommand('cycle');

        Assert::same($memory->loadData('cycle')['role'][SchemaInterface::TYPECAST_HANDLER], ['foo']);
    }
}
