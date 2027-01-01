<?php

declare(strict_types=1);

namespace Spiral\Tests\Auth;

use Spiral\Auth\TokenInterface;
use Spiral\Auth\TokenStorageProviderInterface;
use Spiral\Cycle\Auth\TokenStorage;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class TokenStorageTest extends BaseTest
{
    private TokenStorage $storage;

    #[Test]
    public function testTokenShouldBeCreatedWithoutExpiration(): void
    {
        $token = $this->storage->create(['foo' => 'bar']);

        Assert::instanceOf($token, TokenInterface::class);
        Assert::notNull($token->getID());
        Assert::null($token->getExpiresAt());
        Assert::same($token->getPayload(), ['foo' => 'bar']);
    }

    #[Test]
    public function testTokenShouldBeCreatedWithExpiration(): void
    {
        $token = $this->storage->create(['foo' => 'bar'], $date = new \DateTimeImmutable('2010-05-05 12:34:56'));

        Assert::instanceOf($token, TokenInterface::class);
        Assert::notNull($token->getID());
        Assert::same($token->getExpiresAt(), $date);
        Assert::same($token->getPayload(), ['foo' => 'bar']);
    }

    #[Test]
    public function testTokenShouldBeLoadedById(): void
    {
        $token = $this->storage->create(['foo' => 'bar']);

        $this->getOrm()->getHeap()->clean();

        $loadedToken = $this->storage->load($token->getID());

        Assert::notSame($token, $loadedToken);
        Assert::same($token->getID(), $loadedToken->getID());
        Assert::same($token->getPayload(), $loadedToken->getPayload());
        Assert::same($token->getExpiresAt(), $loadedToken->getExpiresAt());
    }

    #[Test]
    public function testTokenShouldBeDeleted(): void
    {
        $token = $this->storage->create(['foo' => 'bar']);
        $this->storage->delete($token);

        $this->getOrm()->getHeap()->clean();

        Assert::null($this->storage->load($token->getID()));
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = $this->getContainer()->get(TokenStorageProviderInterface::class)->getStorage('cycle');
    }
}
