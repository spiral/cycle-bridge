<?php

declare(strict_types=1);

namespace Spiral\Tests\DataGrid\BetweenWriter;

use Spiral\Cycle\DataGrid\Specification\Filter\FragmentInjectionFilter;
use Spiral\Cycle\DataGrid\Writer\BetweenWriter;
use Spiral\Cycle\DataGrid\Writer\QueryWriter;
use Spiral\DataGrid\Compiler;
use Spiral\DataGrid\Specification\Filter;
use Spiral\DataGrid\Specification\Value\IntValue;
use Spiral\DataGrid\Specification\Value\StringValue;
use Spiral\DataGrid\SpecificationInterface;
use Spiral\Tests\DataGrid\BaseTest;
use Testo\Test;

final class WriteOriginalTest extends BaseTest
{
    #[Test]
    public function testBetween(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\Between('field', [1, 2]),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "field" BETWEEN 1 AND 2',
            $select,
        );

        $select = $this->compile(
            $this->initQuery(),
            (new Filter\Between('field', new StringValue()))->withValue([1, 3]),
        );
        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE "field" BETWEEN \'1\' AND \'3\'',
            $select,
        );
    }

    #[Test]
    public function testExpressionBetween(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new FragmentInjectionFilter(new Filter\Between('ROUND(field)', [1, 2])),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE ROUND(field) BETWEEN 1 AND 2',
            $select,
        );
    }

    #[Test]
    public function testValueBetween(): void
    {
        $select = $this->compile(
            $this->initQuery(),
            new Filter\ValueBetween(12, ['created', 'updated']),
        );

        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE 12 BETWEEN \'created\' AND \'updated\'',
            $select,
        );

        $select = $this->compile(
            $this->initQuery(),
            (new Filter\ValueBetween(new IntValue(), ['created', 'updated']))->withValue('12'),
        );
        $this->assertEqualSQL(
            'SELECT * FROM "users" WHERE 12 BETWEEN \'created\' AND \'updated\'',
            $select,
        );
    }

    protected function compile($source, SpecificationInterface ...$specifications)
    {
        $compiler = new Compiler();
        $compiler->addWriter(new BetweenWriter(true));
        $compiler->addWriter(new QueryWriter());

        return $compiler->compile($source, ...$specifications);
    }
}
