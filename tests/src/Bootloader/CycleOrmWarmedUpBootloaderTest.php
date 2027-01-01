<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\ORM\Heap\HeapInterface;
use Cycle\ORM\ORM;
use Cycle\ORM\ORMInterface;
use Mockery as m;
use Spiral\Core\Container;
use Spiral\Cycle\Config\CycleConfig;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class CycleOrmWarmedUpBootloaderTest extends BaseTest
{
    public const ENV = [
        'CYCLE_SCHEMA_WARMUP' => true,
    ];

    #[Test]
    public function testOrmWarmupConfig(): void
    {
        $config = $this->getContainer()->get(CycleConfig::class);

        Assert::true($config->warmup());
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        $orm = m::mock(OrmWithPrepareServicesMockStub::class);
        $orm->shouldAllowMockingMethod('prepareServices');
        $orm->shouldReceive('prepareServices')->once();
        $orm->shouldReceive('getHeap')
            ->andReturnUsing(static function (): HeapInterface {
                $heap = m::mock(HeapInterface::class);
                $heap->shouldReceive('clean');
                return $heap;
            });

        $this->beforeBooting(static function (Container $container) use ($orm): void {
            $container->bindSingleton(ORMInterface::class, $orm);
            $container->bindSingleton(ORM::class, $orm);
        });

        parent::setUp();
    }
}
