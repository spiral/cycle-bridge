<?php

declare(strict_types=1);

namespace Spiral\Tests\Filter;

use Spiral\App\Database\Factory\RoleFactory;
use Spiral\App\Database\Factory\UserFactory;
use Spiral\Filters\Exception\ValidationException;
use Spiral\Tests\DatabaseTest;
use Testo\Assert;
use Testo\Assert\ExpectException;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class FilterTest extends DatabaseTest
{
    #[Test]
    public function testResolveEntity(): void
    {
        $role = RoleFactory::new()->makeOne();
        UserFactory::new()->addRole($role)->createOne();

        $response = $this->fakeHttp()->post('/role', [
            'role' => $role->id,
            'name' => 'test',
        ]);

        Assert::same((string) $response->getOriginalResponse()->getBody(), \json_encode([
            'name' => 'test',
            'role' => $role->name,
            'id' => $role->id,
        ]));
    }

    #[Test]
    #[ExpectException(ValidationException::class)]
    public function testResolveNonExistsEntity(): void
    {
        $this->fakeHttp()->post('/role', [
            'role' => 2,
            'name' => 'test',
        ]);
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanIdentityMap();
    }
}
