<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\Migrations\FileRepository;
use Cycle\Migrations\Migrator;
use Cycle\Migrations\RepositoryInterface;
use Cycle\Schema\Generator\Migrations\NameBasedOnChangesGenerator;
use Cycle\Schema\Generator\Migrations\Strategy\SingleFileStrategy;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class MigrationsBootloaderTest extends BaseTest
{
    #[Test]
    public function testGetsMigrator(): void
    {
        $this->assertContainerBoundAsSingleton(Migrator::class, Migrator::class);
    }

    #[Test]
    public function testGetsRepository(): void
    {
        $this->assertContainerBoundAsSingleton(RepositoryInterface::class, FileRepository::class);
    }

    #[Test]
    public function testGetsDefaultConfig(): void
    {
        $config = $this->getConfig('migration');

        $this->assertDirectoryAliasDefined('migrations');
        Assert::same($config, [
            'directory' => $this->getDirectoryByAlias('migrations'),
            'vendorDirectories' => [],
            'strategy' => SingleFileStrategy::class,
            'nameGenerator' => NameBasedOnChangesGenerator::class,
            'table' => 'migrations',
            'safe' => false,
        ]);
    }
}
