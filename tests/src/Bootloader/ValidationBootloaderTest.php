<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Spiral\Cycle\Validation\EntityChecker;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class ValidationBootloaderTest extends BaseTest
{
    #[Test]
    public function test(): void
    {
        /** @var array<string, array<string, class-string|callable>> $configs */
        $configs = $this->getConfig('validator');

        Assert::true(isset($configs['checkers']['entity']));
        Assert::same($configs['checkers']['entity'], EntityChecker::class);
    }
}
