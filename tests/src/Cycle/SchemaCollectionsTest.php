<?php

declare(strict_types=1);

namespace Spiral\Tests\Cycle;

use Cycle\ORM\Collection\ArrayCollectionFactory;
use Cycle\ORM\Collection\DoctrineCollectionFactory;
use Cycle\ORM\Collection\IlluminateCollectionFactory;
use Doctrine\Common\Collections\ArrayCollection;
use Illuminate\Support\Collection;
use Spiral\App\Entities\User;
use Spiral\Tests\BaseTest;
use Spiral\Tests\ConfigAttribute;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class SchemaCollectionsTest extends BaseTest
{
    #[ConfigAttribute(path: 'cycle.schema.collections.default', value: null)]
    #[Test]
    public function testWhenCollectionsConfigIsNotSetArrayShouldBeUsed(): void
    {
        $user = $this->getUser();

        Assert::count($user->friends, 1);
        Assert::array($user->friends);
    }

    #[ConfigAttribute(path: 'cycle.schema.collections.default', value: null)]
    #[Test]
    public function testWhenDefaultCollectionIsNotSetArrayShouldBeUsed(): void
    {
        $this->updateConfig('cycle.schema.collections.default', null);
        $user = $this->getUser();

        Assert::count($user->friends, 1);
        Assert::array($user->friends);
    }

    #[ConfigAttribute(path: 'cycle.schema.collections.default', value: 'array')]
    #[Test]
    public function testDefaultArrayType(): void
    {
        $user = $this->getUser();

        Assert::count($user->friends, 1);
        Assert::array($user->friends);
    }

    #[ConfigAttribute(path: 'cycle.schema.collections.default', value: 'doctrine')]
    #[Test]
    public function testDefaultDoctrineCollectionType(): void
    {
        $user = $this->getUser();

        Assert::count($user->friends, 1);
        Assert::instanceOf($user->friends, ArrayCollection::class);
    }

    #[ConfigAttribute(path: 'cycle.schema.collections.default', value: 'illuminate')]
    #[Test]
    public function testDefaultIlluminateCollectionType(): void
    {
        $user = $this->getUser();

        Assert::count($user->friends, 1);
        Assert::instanceOf($user->friends, Collection::class);
    }

    #[ConfigAttribute(path: 'cycle.schema.collections.default', value: 'array')]
    #[Test]
    public function testCollectionShouldUseCorrectType(): void
    {
        $user = $this->getUser();

        Assert::count($user->friendsAsArray, 1);
        Assert::array($user->friendsAsArray);

        Assert::count($user->friendsAsDoctrineCollection, 1);
        Assert::instanceOf($user->friendsAsDoctrineCollection, ArrayCollection::class);

        Assert::count($user->friendsAsIlluminateCollection, 1);
        Assert::instanceOf($user->friendsAsIlluminateCollection, Collection::class);
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->updateConfig(
            'cycle.schema.collections',
            [
                'default' => 'array',
                'factories' => [
                    'array' => new ArrayCollectionFactory(),
                    'doctrine' => new DoctrineCollectionFactory(),
                    'illuminate' => new IlluminateCollectionFactory(),
                ],
            ],
        );
        parent::setUp();
    }

    private function getUser(): User
    {
        $em = $this->getEntityManager();

        $friend = new User('Antony');
        $user = new User('John Smith');
        $user->addFriend($friend);

        $em->persist($user);
        $em->run();
        $this->getOrm()->getHeap()->clean();

        return $this->getRepository(User::class)->findByPK(1);
    }
}
