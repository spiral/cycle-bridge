<?php

declare(strict_types=1);

namespace Spiral\Tests\Annotated\Locator;

use Cycle\Annotated\Annotation\Embeddable;
use Cycle\Annotated\Exception\AnnotationException;
use Cycle\Annotated\Locator\Embedding;
use Spiral\App\Entities\Address;
use Spiral\App\Entities\User;
use Spiral\Attributes\AttributeReader;
use Spiral\Cycle\Annotated\Locator\ListenerEmbeddingsLocator;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class ListenerEmbeddingsLocatorTest
{
    public function testListen(): void
    {
        $locator = new ListenerEmbeddingsLocator(new AttributeReader());
        $locator->listen(new \ReflectionClass(Address::class));
        $locator->finalize();

        Assert::equals($locator->getEmbeddings(), [
            new Embedding(
                new Embeddable(),
                new \ReflectionClass(Address::class),
            ),
        ]);
    }

    public function testListenWithoutAttribute(): void
    {
        $locator = new ListenerEmbeddingsLocator(new AttributeReader());
        $locator->listen(new \ReflectionClass(User::class));
        $locator->finalize();

        Assert::same($locator->getEmbeddings(), []);
    }

    public function testGetEmbeddingsWithoutFinalize(): void
    {
        Expect::exception(AnnotationException::class)->withMessageContaining(\sprintf('Tokenizer did not finalize %s listener.', ListenerEmbeddingsLocator::class));

        $locator = new ListenerEmbeddingsLocator(new AttributeReader());
        $locator->getEmbeddings();
    }
}
