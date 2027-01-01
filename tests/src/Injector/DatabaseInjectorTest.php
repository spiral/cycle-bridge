<?php

declare(strict_types=1);

namespace Spiral\Tests\Injector;

use Cycle\Database\Database;
use Cycle\Database\DatabaseInterface;
use Spiral\App\Injector\DatabaseInjectorAliasResolverTester;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class DatabaseInjectorTest extends BaseTest
{
    #[Test]
    public function testInjectRepository(): void
    {
        Assert::instanceOf($this->getContainer()->get(DatabaseInterface::class), DatabaseInterface::class);
        Assert::instanceOf($this->getContainer()->get(Database::class), Database::class);
    }

    #[Test]
    public function testAlias(): void
    {
        $obj = $this->getContainer()->get(DatabaseInjectorAliasResolverTester::class);
        Assert::instanceOf($obj->dbRuntime, Database::class);
        Assert::instanceOf($obj->dbOther, Database::class);
        Assert::same($obj->dbSqlite, $obj->dbRuntime);
        Assert::same($obj->dbPostgres, $obj->dbOther);
    }

    #[Test]
    public function testUseUndeclaredContext(): void
    {
        $c = $this->getContainer();

        $database1 = $c->invoke([DatabaseInjectorAliasResolverTester::class, 'getDefaultDatabase']);
        $database2 = $c->get(DatabaseInterface::class);

        Assert::same($database1, $database2);
    }
}
