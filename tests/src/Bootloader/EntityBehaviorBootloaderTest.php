<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\ORM\Entity\Behavior\EventDrivenCommandGenerator;
use Cycle\ORM\Transaction\CommandGeneratorInterface;
use Spiral\Tests\BaseTest;
use Testo\Test;

final class EntityBehaviorBootloaderTest extends BaseTest
{
    #[Test]
    public function testThatEventDrivenCommandGeneratorIsBound(): void
    {
        $this->assertContainerBound(CommandGeneratorInterface::class, EventDrivenCommandGenerator::class);
    }
}
