<?php

declare(strict_types=1);

namespace Spiral\Tests;

use Spiral\DatabaseSeeder\Database\DatabaseState;
use Spiral\DatabaseSeeder\Database\Traits\Helper;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;

abstract class DatabaseTest extends BaseTest
{
    use Helper;

    public function persist(object ...$entity): void
    {
        $em = $this->getEntityManager();
        foreach ($entity as $e) {
            $em->persist($e);
        }
        $em->run();
    }

    /**
     * @template T of object
     * @param T $entity
     * @return T
     */
    public function refreshEntity(object $entity, string $pkField = 'uuid'): object
    {
        return $this->getRepositoryFor($entity)->findByPK($entity->{$pkField});
    }

    /**
     * Wraps each test in a transaction, as the `Transactions` trait of spiral-packages/database-seeder does:
     * its strategy accepts only the PHPUnit-based `Spiral\Testing\TestCase`.
     */
    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();

        if (!DatabaseState::$migrated) {
            $this->runCommand('migrate', ['--force' => true]);
            DatabaseState::$migrated = true;
        }

        $this->getCurrentDatabaseDriver()->beginTransaction();
    }

    #[AfterTest]
    protected function tearDown(): void
    {
        $this->getCurrentDatabaseDriver()->rollbackTransaction();

        parent::tearDown();

        $this->cleanIdentityMap();
        $this->getCurrentDatabaseDriver()->disconnect();
    }
}
