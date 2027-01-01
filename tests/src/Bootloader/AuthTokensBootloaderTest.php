<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Spiral\Auth\Config\AuthConfig;
use Spiral\Cycle\Auth\Token;
use Spiral\Cycle\Auth\TokenStorage;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class AuthTokensBootloaderTest extends BaseTest
{
    #[Test]
    public function testGetsTokenStorage(): void
    {
        $storages = $this->getConfig(AuthConfig::CONFIG)['storages'];
        Assert::same($storages['cycle'], TokenStorage::class);
    }

    #[Test]
    public function testTokenEntityShouldBeRegisterInTokenizer(): void
    {
        $config = $this->getConfig('tokenizer');

        $this->assertDirectoryAliasDefined('app');
        Assert::contains($config['directories'], \dirname((new \ReflectionClass(Token::class))->getFileName()));
    }
}
