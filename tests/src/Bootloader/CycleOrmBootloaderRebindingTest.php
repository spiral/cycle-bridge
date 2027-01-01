<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\ORM\Transaction\CommandGeneratorInterface;
use Mockery as m;
use Spiral\Core\Container;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class CycleOrmBootloaderRebindingTest extends BaseTest
{
    private CommandGeneratorInterface $commandGenerator;

    #[Test]
    public function testGetsOrmWithCustomCommandGenerator(): void
    {
        Assert::same($this->getOrm()->getCommandGenerator(), $this->commandGenerator);
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->commandGenerator = m::mock(CommandGeneratorInterface::class);
        $this->beforeBooting(function (Container $container): void {
            $container->bind(CommandGeneratorInterface::class, $this->commandGenerator);
        });
        parent::setUp();
    }
}
