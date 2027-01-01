<?php

declare(strict_types=1);

namespace Spiral\Tests\Annotated\Locator;

use Cycle\Annotated\Exception\AnnotationException;
use Cycle\Annotated\Locator\Entity;
use Spiral\App\Entities\User;
use Spiral\App\Repositories\UserRepository;
use Spiral\Attributes\AttributeReader;
use Spiral\Cycle\Annotated\Locator\ListenerEntityLocator;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class ListenerEntityLocatorTest
{
    public function testListen(): void
    {
        $locator = new ListenerEntityLocator(new AttributeReader());
        $locator->listen(new \ReflectionClass(User::class));
        $locator->finalize();

        Assert::equals($locator->getEntities(), [
            new Entity(
                new \Cycle\Annotated\Annotation\Entity(repository: UserRepository::class),
                new \ReflectionClass(User::class),
            ),
        ]);
    }

    public function testListenWithoutAttribute(): void
    {
        $locator = new ListenerEntityLocator(new AttributeReader());
        $locator->listen(new \ReflectionClass(\stdClass::class));
        $locator->finalize();

        Assert::same($locator->getEntities(), []);
    }

    public function testGetEntitiesWithoutFinalize(): void
    {
        Expect::exception(AnnotationException::class)->withMessageContaining(\sprintf('Tokenizer did not finalize %s listener.', ListenerEntityLocator::class));

        $locator = new ListenerEntityLocator(new AttributeReader());
        $locator->getEntities();
    }
}
