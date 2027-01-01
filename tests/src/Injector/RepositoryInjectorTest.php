<?php

declare(strict_types=1);

namespace Spiral\Tests\Injector;

use Cycle\ORM\RepositoryInterface;
use Spiral\App\Repositories\RoleRepository;
use Spiral\App\Repositories\RoleRepositoryInterface;
use Spiral\App\Repositories\UserRepository;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

final class RepositoryInjectorTest extends BaseTest
{
    #[Test]
    public function testInjectRepository(): void
    {
        # todo replace to $this->assertAutowireable
        Assert::instanceOf($this->getContainer()->get(UserRepository::class), UserRepository::class);
    }

    #[Test]
    public function testInjectRepositoryInterface(): void
    {
        Assert::instanceOf($this->getContainer()->get(RoleRepositoryInterface::class), RoleRepository::class);
    }

    #[Test]
    public function testInjectBaseRepositoryInterface(): void
    {
        Expect::exception(\Throwable::class)
            ->withMessageContaining('Unable to find Entity role for repository Cycle\ORM\RepositoryInterface');

        $this->getContainer()->get(RepositoryInterface::class);
    }
}
