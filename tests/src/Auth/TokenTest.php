<?php

declare(strict_types=1);

namespace Spiral\Tests\Auth;

use Spiral\Auth\Exception\TokenStorageException;
use Spiral\Cycle\Auth\Token;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

final class TokenTest extends BaseTest
{
    #[Test]
    public function testGetPayloadWithString(): void
    {
        $payload = ['key' => 'val'];

        $token = $this->buildToken($payload);

        Assert::equals($token->getPayload(), $payload);
        Assert::equals($token->getPayload(), $payload);
        Assert::equals($token->getPayload(), $payload);
    }

    /**
     * @throws \ReflectionException
     */
    #[Test]
    public function testGetPayloadWithBadPayload(): void
    {
        $brokenPayload = '{"some": "val"]';

        $token = $this->setProtectedProperty($this->buildToken(), 'payload', $brokenPayload);

        Expect::exception(TokenStorageException::class)->withMessageContaining('Token payload is not valid!');

        $token->getPayload();
    }

    /**
     *
     * @throws \ReflectionException
     */
    #[Test]
    public function testGetPayloadWithBadResourcePayload(): void
    {
        $resourcePayload = \fopen('php://memory', 'r');

        $token = $this->setProtectedProperty($this->buildToken(), 'payload', $resourcePayload);

        Expect::exception(TokenStorageException::class)->withMessageContaining('Token payload is not valid!');

        $token->getPayload();
    }

    /**
     *
     *
     * @param mixed $value
     * @throws \ReflectionException
     */
    protected function setProtectedProperty(object $object, string $property, $value): object
    {
        $refProjectClass = new \ReflectionClass(\get_class($object));
        $classProperty = $refProjectClass->getProperty($property);
        $classProperty->setAccessible(true);
        $classProperty->setValue($object, $value);

        return $object;
    }

    private function buildToken(array $payload = []): Token
    {
        return new Token(
            '1',
            'secret',
            $payload,
            new \DateTimeImmutable(),
        );
    }
}
