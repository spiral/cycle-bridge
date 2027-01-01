<?php

declare(strict_types=1);

namespace Spiral\Tests\Filter;

use Spiral\App\Controller\Filter\RoleFilter;
use Spiral\App\Database\Factory\RoleFactory;
use Spiral\App\Database\Factory\UserFactory;
use Spiral\Cycle\Filter\EntityCaster;
use Spiral\Exceptions\ExceptionReporterInterface;
use Spiral\Filters\Exception\SetterException;
use Spiral\Tests\DatabaseTest;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class EntityCasterTest extends DatabaseTest
{
    #[Test]
    public function testExistsRole(): void
    {
        $filter = new \ReflectionClass(RoleFilter::class);

        $caster = new EntityCaster(
            $this->getContainer(),
            $this->getContainer()->get(ExceptionReporterInterface::class),
        );

        $role = RoleFactory::new()->makeOne();
        UserFactory::new()->addRole($role)->createOne();

        $property = $filter->getProperty('role');

        Assert::true($caster->supports($property->getType()));

        $caster->setValue($obj = $filter->newInstance(), $property, $role->id);

        Assert::same($obj->role->name, $role->name);
        Assert::same($obj->role->id, $role->id);
    }

    #[Test]
    public function testNonExistRole(): void
    {
        Expect::exception(SetterException::class)->withMessageContaining('Unable to find entity `role` by primary key "1"');

        $filter = new \ReflectionClass(RoleFilter::class);

        $caster = new EntityCaster(
            $this->getContainer(),
            $this->getContainer()->get(ExceptionReporterInterface::class),
        );

        $property = $filter->getProperty('role');

        Assert::true($caster->supports($property->getType()));

        $caster->setValue($obj = $filter->newInstance(), $property, 1);
    }

    #[Test]
    public function testNonExistNullableRole(): void
    {
        $filter = new \ReflectionClass(RoleFilter::class);

        $caster = new EntityCaster(
            $this->getContainer(),
            $this->getContainer()->get(ExceptionReporterInterface::class),
        );

        $property = $filter->getProperty('nullableRole');

        Assert::true($caster->supports($property->getType()));

        $caster->setValue($obj = $filter->newInstance(), $property, 1);

        Assert::null($obj->nullableRole);
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanIdentityMap();
    }
}
