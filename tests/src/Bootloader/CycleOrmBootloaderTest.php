<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\ORM\EntityManager;
use Cycle\ORM\EntityManagerInterface;
use Cycle\ORM\Factory;
use Cycle\ORM\FactoryInterface;
use Cycle\ORM\Heap\HeapInterface;
use Cycle\ORM\Options;
use Cycle\ORM\ORM;
use Cycle\ORM\ORMInterface;
use Cycle\ORM\Relation\BulkLoader;
use Cycle\ORM\Relation\BulkLoaderInterface;
use Spiral\Boot\FinalizerInterface;
use Spiral\Core\ConfigsInterface;
use Spiral\Cycle\Config\CycleConfig;
use Spiral\Tests\BaseTest;
use Spiral\Tests\ConfigAttribute;
use Testo\Assert;
use Testo\Test;

final class CycleOrmBootloaderTest extends BaseTest
{
    #[Test]
    public function testGetsOrm(): void
    {
        $this->assertContainerBoundAsSingleton(ORMInterface::class, ORM::class);
        $this->assertContainerBound(ORMInterface::class);
    }

    #[Test]
    public function testGetsOrmFactory(): void
    {
        $this->assertContainerBoundAsSingleton(FactoryInterface::class, Factory::class);
    }

    #[Test]
    public function testGetBulkLoader(): void
    {
        $this->assertContainerBoundAsSingleton(BulkLoaderInterface::class, BulkLoader::class);
    }

    #[Test]
    public function testGetsEntityManager(): void
    {
        $this->assertContainerBoundAsSingleton(EntityManagerInterface::class, EntityManager::class);
    }

    #[ConfigAttribute(path: 'cycle.schema.collections', value: ['default' => 'test'])]
    #[Test]
    public function testGetsCycleConfig(): void
    {
        $config = $this->getContainer()->get(CycleConfig::class);
        $configSource = $this->getConfig(CycleConfig::CONFIG);

        Assert::same($config['schema']['collections']['default'], 'test');
        Assert::same($configSource['schema']['collections']['default'], 'test');
    }

    #[Test]
    public function testCycleConfigsSync(): void
    {
        $config = $this->getContainer()->get(CycleConfig::class)->toArray();
        $configSource = $this->getContainer()->get(ConfigsInterface::class)->getConfig(CycleConfig::CONFIG);

        Assert::same($configSource, $config);
    }

    #[Test]
    public function testOrmWarmupDefaultConfigValue(): void
    {
        $config = $this->getContainer()->get(CycleConfig::class);

        Assert::false($config->warmup());
    }

    #[Test]
    public function testFinalizerShouldCleanHeapForLoop(): void
    {
        $orm = $this->mockContainer(ORMInterface::class);
        $em = $this->mockContainer(EntityManagerInterface::class);

        $orm->shouldReceive('getHeap')->once()->andReturn($heap = \Mockery::mock(HeapInterface::class));
        $heap->shouldReceive('clean')->once();
        $em->shouldReceive('clean')->once();

        $finalizer = $this->getContainer()->get(FinalizerInterface::class);

        $finalizer->finalize();
    }

    #[Test]
    public function testFinalizerShouldNotCleanHeapAfterTerminating(): void
    {
        $orm = $this->mockContainer(ORMInterface::class);
        $em = $this->mockContainer(EntityManagerInterface::class);
        $orm->shouldReceive('getHeap')->never();
        $em->shouldReceive('clean')->never();

        $finalizer = $this->getContainer()->get(FinalizerInterface::class);

        $finalizer->finalize(true);
    }

    #[Test]
    public function testContainerProvidesOptionsSingleton(): void
    {
        $opt1 = $this->getContainer()->get(Options::class);
        $opt2 = $this->getContainer()->get(Options::class);

        Assert::instanceOf($opt1, Options::class);
        Assert::same($opt2, $opt1); // singleton
    }

    #[Test]
    public function testOrmReceivesOptions(): void
    {
        $orm = $this->getContainer()->get(ORMInterface::class);
        Assert::instanceOf($orm, ORM::class);

        $rp = new \ReflectionProperty($orm, 'options');
        $rp->setAccessible(true);
        $options = $rp->getValue($orm);

        Assert::instanceOf($options, Options::class);
    }
}
