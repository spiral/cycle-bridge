<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\Annotated;
use Cycle\Schema\GeneratorInterface;
use Spiral\Attributes\ReaderInterface;
use Spiral\Cycle\Annotated\Locator\ListenerEmbeddingsLocator;
use Spiral\Cycle\Annotated\Locator\ListenerEntityLocator;
use Spiral\Tests\BaseTest;
use Testo\Test;

final class AnnotatedBootloaderTest extends BaseTest
{
    #[Test]
    public function testGetsReader(): void
    {
        $this->assertContainerBound(ReaderInterface::class);
    }

    #[Test]
    public function testGetsAnnotatedEmbeddings(): void
    {
        $this->assertContainerBound(Annotated\Embeddings::class, GeneratorInterface::class);
    }

    #[Test]
    public function testGetsAnnotatedEntities(): void
    {
        $this->assertContainerBound(Annotated\Entities::class, GeneratorInterface::class);
    }

    #[Test]
    public function testGetsAnnotatedMergeColumns(): void
    {
        $this->assertContainerBound(Annotated\MergeColumns::class, GeneratorInterface::class);
    }

    #[Test]
    public function testGetsAnnotatedTableInheritance(): void
    {
        $this->assertContainerBound(Annotated\TableInheritance::class, GeneratorInterface::class);
    }

    #[Test]
    public function testGetsAnnotatedMergeIndexes(): void
    {
        $this->assertContainerBound(Annotated\MergeIndexes::class, GeneratorInterface::class);
    }

    #[Test]
    public function testGetsListenerEntityLocator(): void
    {
        $this->assertContainerBoundAsSingleton(ListenerEntityLocator::class, ListenerEntityLocator::class);
    }

    #[Test]
    public function testGetsListenerEmbeddingsLocator(): void
    {
        $this->assertContainerBoundAsSingleton(ListenerEmbeddingsLocator::class, ListenerEmbeddingsLocator::class);
    }
}
