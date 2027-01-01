<?php

declare(strict_types=1);

namespace Spiral\Tests\Interceptor;

use Spiral\App\Controller\HomeController;
use Spiral\App\Database\Factory\RoleFactory;
use Spiral\App\Database\Factory\UserFactory;
use Spiral\App\Entities\User;
use Spiral\Core\CoreInterface;
use Spiral\Core\Exception\ControllerException;
use Spiral\Tests\DatabaseTest;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class CycleInterceptorTest extends DatabaseTest
{
    private User $contextEntity;

    #[Test]
    public function testCallBadAction(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Expect::exception(ControllerException::class)->withMessageContaining('Invalid action');
        $core->callAction(HomeController::class, 'no_method', []);
    }

    #[Test]
    public function testCallBuiltInType(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Expect::exception(ControllerException::class)->withMessageContaining('invalid parameter');
        $core->callAction(HomeController::class, 'builtInParam', []);
    }

    #[Test]
    public function testInjectedInstance(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Expect::exception(ControllerException::class)->withMessageContaining('Entity `user` can not be found');
        $core->callAction(HomeController::class, 'entity', []);
    }

    #[Test]
    public function testInjectedInstance1(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Expect::exception(ControllerException::class);
        $core->callAction(HomeController::class, 'entity', ['user' => 69]);
    }

    #[Test]
    public function testInjectedInstance2(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Assert::same($core->callAction(HomeController::class, 'entity', ['user' => 1]), ['user' => 'Antony']);
    }

    /**
     * Check cache using
     */
    #[Test]
    public function testInjectedTheSameTwice(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Assert::same($core->callAction(HomeController::class, 'entity', ['user' => 1]), ['user' => 'Antony']);
        Assert::same($core->callAction(HomeController::class, 'entity', ['user' => 1]), ['user' => 'Antony']);
    }

    // singular entity
    #[Test]
    public function testInjectedInstance3(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Assert::same($core->callAction(HomeController::class, 'entity', ['id' => 1]), ['user' => 'Antony']);
    }

    #[Test]
    public function testMultipleEntitiesButID(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Expect::exception(ControllerException::class);
        $core->callAction(HomeController::class, 'entity2', ['id' => 1]);
    }

    // singular entity
    #[Test]
    public function testMultipleEntities(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Assert::same($core->callAction(HomeController::class, 'entity2', ['user' => 1, 'role' => 1]), ['user' => 'Antony', 'role' => 'admin']);
    }

    /**
     * singular entity
     */
    #[Test]
    public function testBypass(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Assert::same($core->callAction(HomeController::class, 'entity', ['user' => new User('Demo')]), ['user' => 'Demo']);
    }

    /**
     * Entity in the Heap
     */
    #[Test]
    public function testInjectedTWithContext(): void
    {
        /** @var CoreInterface $core */
        $core = $this->getContainer()->get(CoreInterface::class);

        Assert::same($core->callAction(HomeController::class, 'entity', ['user' => $this->contextEntity]), ['user' => 'Contextual']);
    }

    #[BeforeTest]
    public function setUp(): void
    {
        parent::setUp();
        $this->cleanIdentityMap();

        $role = RoleFactory::new(['name' => 'admin'])->makeOne();
        UserFactory::new(['name' => 'Antony'])->addRole($role)->createOne();

        $this->contextEntity = UserFactory::new(['name' => 'Contextual'])
            ->addRole(RoleFactory::new()->makeOne())
            ->createOne();
    }
}
