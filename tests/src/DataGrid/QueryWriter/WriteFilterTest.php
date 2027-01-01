<?php

declare(strict_types=1);

namespace Spiral\Tests\DataGrid\QueryWriter;

use Spiral\Cycle\DataGrid\Specification\Filter\ExpressionInjectionFilter;
use Spiral\Cycle\DataGrid\Specification\Filter\FragmentInjectionFilter;
use Spiral\DataGrid\Exception\CompilerException;
use Spiral\DataGrid\Specification\Filter;
use Spiral\DataGrid\Specification\Value\IntValue;
use Spiral\Tests\DataGrid\BaseTest;
use Testo\Assert;
use Testo\Assert\ExpectException;
use Testo\Test;

final class WriteFilterTest extends BaseTest
{
    #[Test]
    public function testEquals(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Equals('name', 'Antony'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "name" = \'Antony\'',
            $select,
        );
    }

    #[Test]
    #[ExpectException(CompilerException::class)]
    public function testEqualsNoValue(): void
    {
        $this->compile(
            $this->initQuery(),
            new Filter\Equals('balance', new IntValue()),
        );
    }

    #[Test]
    public function testLike(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Like('name', 'Antony'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "name" LIKE \'%Antony%\'',
            $select,
        );
    }

    #[Test]
    public function testLikePattern(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Like('name', 'Antony', '%%%s'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "name" LIKE \'%Antony\'',
            $select,
        );
    }

    #[Test]
    public function testAll(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\All(
                new Filter\Equals('name', 'Antony'),
                new Filter\Equals('balance', 100),
            ),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE ("name" = \'Antony\' AND "balance" = 100)',
            $select,
        );
    }

    #[Test]
    public function testAny(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Any(
                new Filter\Equals('name', 'Antony'),
                new Filter\Equals('balance', 100),
            ),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE (("name" = \'Antony\') OR ("balance" = 100))',
            $select,
        );
    }

    #[Test]
    public function testAnyAndAnyQuery(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\All(
                new Filter\Any(
                    new Filter\Equals('a', 'aa'),
                    new Filter\Equals('b', 'bb'),
                ),
                new Filter\Any(
                    new Filter\Equals('c', 'cc'),
                    new Filter\Equals('d', 'dd'),
                ),
            ),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE ((("a" = \'aa\') OR ("b" = \'bb\')) AND (("c" = \'cc\') OR ("d" = \'dd\')))',
            $select,
        );
    }

    #[Test]
    public function testInArray(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\InArray('id', [1, 2, 3]),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "id" IN (1,2,3)',
            $select,
        );
    }

    #[Test]
    public function testNotInArray(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\NotInArray('id', [1, 2, 3]),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "id" NOT IN (1,2,3)',
            $select,
        );
    }

    #[Test]
    public function testGt(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Gt('value', 5),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "value" > 5',
            $select,
        );
    }

    #[Test]
    public function testGte(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Gte('value', 5),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "value" >= 5',
            $select,
        );
    }

    #[Test]
    public function testLt(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Lt('value', 5),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "value" < 5',
            $select,
        );
    }

    #[Test]
    public function testLte(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Lte('value', 5),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "value" <= 5',
            $select,
        );
    }

    #[Test]
    public function testMap(): void
    {
        Assert::true(true);
    }

    #[Test]
    public function testNotEquals(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\NotEquals('name', 'Antony'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "name" != \'Antony\'',
            $select,
        );
    }

    #[Test]
    public function testFragmentInjection(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new FragmentInjectionFilter(new Filter\Equals('date(created)', '2020-06-06')),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE date(created) = \'2020-06-06\'',
            $select,
        );
    }

    #[Test]
    public function testExpressionInjection(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new ExpressionInjectionFilter(new Filter\Equals('date(created)', '2020-06-06')),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE date("created") = \'2020-06-06\'',
            $select,
        );
    }
}
