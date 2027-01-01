<?php

declare(strict_types=1);

namespace Spiral\Tests\DataGrid\QueryWriter;

use Spiral\Cycle\DataGrid\Specification\Sorter\ExpressionInjectionSorter;
use Spiral\Cycle\DataGrid\Specification\Sorter\FragmentInjectionSorter;
use Spiral\DataGrid\Specification\Sorter;
use Spiral\Tests\DataGrid\BaseTest;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

final class WriteSorterTest extends BaseTest
{
    #[Test]
    public function testSort(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Sorter\AscSorter('balance'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" ASC',
            $select,
        );
    }

    #[Test]
    public function testExpressionSort(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Sorter\AscSorter('ISNULL(balance)'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY ISNULL("balance") ASC',
            $select,
        );
    }

    #[Test]
    public function testSortDesc(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Sorter\DescSorter('balance'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" DESC',
            $select,
        );
    }

    #[Test]
    public function testSortMultiple(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Sorter\AscSorter('balance'),
            new Sorter\AscSorter('credits'),
            new Sorter\DescSorter('attempts'),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" ASC, "credits" ASC, "attempts" DESC',
            $select,
        );
    }

    #[Test]
    public function testUnary(): void
    {
        $unary = new Sorter\SorterSet(
            new Sorter\AscSorter('balance'),
            new Sorter\AscSorter('credits'),
            new Sorter\DescSorter('attempts'),
        );
        $select = $this->compile(
            $this->initQuery(),
            $unary,
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" ASC, "credits" ASC, "attempts" DESC',
            $select,
        );

        $select = $this->compile(
            $this->initQuery(),
            new Sorter\SorterSet($unary),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" ASC, "credits" ASC, "attempts" DESC',
            $select,
        );
    }

    /**
     * @param  mixed  $direction
     * @param  mixed|null  $resultDirection
     */
    #[Test]
    #[DataProvider('binarySortProvider')]
    public function testBinary($direction, $resultDirection = null): void
    {
        $sorter = new Sorter\DirectionalSorter(
            new Sorter\SorterSet(
                new Sorter\AscSorter('balance'),
                new Sorter\AscSorter('credits'),
            ),
            new Sorter\SorterSet(
                new Sorter\DescSorter('balance'),
                new Sorter\DescSorter('credits'),
            ),
        );

        if ($resultDirection === null) {
            Assert::null($sorter->withDirection($direction));
        } else {
            $select = $this->compile(
                $this->initQuery(),
                $sorter->withDirection($direction),
            );

            $this->assertEqualSQL(
                \sprintf(
                    'SELECT * FROM "users" ORDER BY "balance" %s, "credits" %s',
                    $resultDirection,
                    $resultDirection,
                ),
                $select,
            );
        }
    }

    #[Test]
    public function testMixedBinary(): void
    {
        $sorter = new Sorter\DirectionalSorter(
            new Sorter\SorterSet(
                new Sorter\AscSorter('balance'),
                new Sorter\DescSorter('credits'),
            ),
            new Sorter\SorterSet(
                new Sorter\DescSorter('balance'),
                new Sorter\AscSorter('credits'),
            ),
        );

        $select = $this->compile(
            $this->initQuery(),
            $sorter->withDirection('asc'),
        );
        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" ASC, "credits" DESC',
            $select,
        );

        $select = $this->compile(
            $this->initQuery(),
            $sorter->withDirection('desc'),
        );
        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY "balance" DESC, "credits" ASC',
            $select,
        );
    }

    /**
     * @param  mixed  $direction
     * @param  mixed|null  $resultDirection
     */
    #[Test]
    #[DataProvider('binarySortProvider')]
    public function testSortBinary($direction, $resultDirection = null): void
    {
        $sorter = new Sorter\Sorter('balance', 'credits');

        if ($resultDirection === null) {
            Assert::null($sorter->withDirection($direction));
        } else {
            $select = $this->compile(
                $this->initQuery(),
                $sorter->withDirection($direction),
            );

            $this->assertEqualSQL(
                \sprintf(
                    'SELECT * FROM "users" ORDER BY "balance" %s, "credits" %s',
                    $resultDirection,
                    $resultDirection,
                ),
                $select,
            );
        }
    }

    #[Test]
    public function testFragmentInjection(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new FragmentInjectionSorter(new Sorter\AscSorter("json_field->>'date'")),
        );

        $this->assertEqualSQL(
            "SELECT * FROM \"users\" ORDER BY json_field->>'date' ASC",
            $select,
        );
    }

    #[Test]
    public function testExpressionInjection(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new ExpressionInjectionSorter(new Sorter\AscSorter('date(created)')),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY date("created") ASC',
            $select,
        );
    }

    #[Test]
    public function testFragmentInjectionDesc(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new FragmentInjectionSorter(new Sorter\DescSorter("json_field->>'date'")),
        );

        $this->assertEqualSQL(
            "SELECT * FROM \"users\" ORDER BY json_field->>'date' DESC",
            $select,
        );
    }

    #[Test]
    public function testExpressionInjectionDesc(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new ExpressionInjectionSorter(new Sorter\DescSorter('date(created)')),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" ORDER BY date("created") DESC',
            $select,
        );
    }

    public function binarySortProvider(): array
    {
        return [
            ['asc', 'ASC'],
            ['1', 'ASC'],
            [1, 'ASC'],
            [SORT_ASC, 'ASC'],

            ['desc', 'DESC'],
            ['-1', 'DESC'],
            [-1, 'DESC'],
            [SORT_DESC, 'DESC'],

            [123, null],
        ];
    }
}
