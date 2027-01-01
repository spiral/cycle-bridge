<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\Annotated\Entities;
use Cycle\ORM\Mapper\Mapper;
use Cycle\ORM\SchemaInterface;
use Cycle\ORM\Select\Repository;
use Cycle\ORM\Select\Source;
use Cycle\Schema\GeneratorInterface;
use Cycle\Schema\Registry;
use Spiral\Cycle\Bootloader\SchemaBootloader;
use Spiral\Cycle\Config\CycleConfig;
use Spiral\Tests\BaseTest;
use Spiral\Tests\ConfigAttribute;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class SchemaBootloaderTest extends BaseTest
{
    private SchemaBootloader $bootloader;

    #[Test]
    public function testGetsSchema(): void
    {
        $this->assertContainerBound(SchemaInterface::class);
    }

    #[Test]
    public function testGetsDefaultSchemaGenerators(): void
    {
        $generators = $this->bootloader->getGenerators($this->getContainer()->get(CycleConfig::class));

        Assert::count($generators, 15);
        Assert::iterable($generators)->allInstanceOf(GeneratorInterface::class);
    }

    #[ConfigAttribute(path: 'cycle.schema.generators', value: [Entities::class])]
    #[Test]
    public function testGetsSchemaGeneratorsOverrideByConfig(): void
    {
        $generators = $this->bootloader->getGenerators($this->getContainer()->get(CycleConfig::class));

        Assert::count($generators, 1);
        Assert::iterable($generators)->allInstanceOf(GeneratorInterface::class);
    }

    #[ConfigAttribute(path: 'cycle.schema.generators', value: [])]
    #[Test]
    public function testGetsSchemaGeneratorsOverrideByConfigWithEmptyArray(): void
    {
        $generators = $this->bootloader->getGenerators($this->getContainer()->get(CycleConfig::class));

        Assert::count($generators, 0);
    }

    #[Test]
    public function testRegistryWithDefaultConfig(): void
    {
        $defaults = $this->getContainer()->get(Registry::class)->getDefaults();

        Assert::same($defaults[SchemaInterface::MAPPER], Mapper::class);
        Assert::same($defaults[SchemaInterface::REPOSITORY], Repository::class);
        Assert::same($defaults[SchemaInterface::SOURCE], Source::class);
        Assert::null($defaults[SchemaInterface::SCOPE]);
        Assert::null($defaults[SchemaInterface::TYPECAST_HANDLER]);
    }

    #[ConfigAttribute(path: 'cycle.schema.defaults', value: [SchemaInterface::TYPECAST_HANDLER => ['foo', 'bar']])]
    #[Test]
    public function testRegistryWithModifiedConfig(): void
    {
        $defaults = $this->getContainer()->get(Registry::class)->getDefaults();

        Assert::same($defaults[SchemaInterface::MAPPER], Mapper::class);
        Assert::same($defaults[SchemaInterface::REPOSITORY], Repository::class);
        Assert::same($defaults[SchemaInterface::SOURCE], Source::class);
        Assert::null($defaults[SchemaInterface::SCOPE]);
        Assert::same($defaults[SchemaInterface::TYPECAST_HANDLER], ['foo', 'bar']);
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();
        $this->bootloader = $this->getContainer()->get(SchemaBootloader::class);
    }
}
