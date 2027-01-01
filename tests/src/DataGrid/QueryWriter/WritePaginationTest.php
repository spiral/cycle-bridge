<?php

declare(strict_types=1);

namespace Spiral\Tests\DataGrid\QueryWriter;

use Spiral\DataGrid\Specification\Pagination;
use Spiral\Tests\DataGrid\BaseTest;
use Testo\Test;

final class WritePaginationTest extends BaseTest
{
    #[Test]
    public function testLimit(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Pagination\Limit(10),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" LIMIT 10',
            $select,
        );
    }

    #[Test]
    public function testLimitOffset(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Pagination\Limit(10),
            new Pagination\Offset(100),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" LIMIT 10 OFFSET 100',
            $select,
        );
    }

    #[Test]
    public function testPaginate(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            (new Pagination\PagePaginator(25))->withValue([]),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" LIMIT 25',
            $select,
        );
    }

    #[Test]
    public function testPaginate2(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            (new Pagination\PagePaginator(25))->withValue(['page' => 2]),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" LIMIT 25 OFFSET 25',
            $select,
        );
    }

    #[Test]
    public function testPaginate3(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            (new Pagination\PagePaginator(25, [50]))->withValue([
                'page' => '2',
                'limit' => '50',
            ]),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" LIMIT 50 OFFSET 50',
            $select,
        );
    }
}
