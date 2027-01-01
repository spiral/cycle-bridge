<?php

declare(strict_types=1);

namespace Spiral\Tests\DataGrid;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\SelectQuery;
use Spiral\Cycle\DataGrid\Writer\QueryWriter;
use Spiral\DataGrid\Compiler;
use Spiral\DataGrid\SpecificationInterface;
use Testo\Assert;
use Testo\Common\Attribute\AssertMethod;
use Testo\Lifecycle\BeforeTest;

abstract class BaseTest extends \Spiral\Tests\BaseTest
{
    protected DatabaseInterface $db;

    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();
        $this->db = $this->getContainer()->get(DatabaseInterface::class);
    }

    protected function initQuery(): SelectQuery
    {
        return $this->db->select()->from('users');
    }

    protected function compile($source, SpecificationInterface ...$specifications)
    {
        $compiler = new Compiler();
        $compiler->addWriter(new QueryWriter());

        return $compiler->compile($source, ...$specifications);
    }

    #[AssertMethod]
    protected function assertEqualSQL(string $expected, SelectQuery $compiled): void
    {
        Assert::same(\preg_replace("/\s+/", '', (string) $compiled), \preg_replace("/\s+/", '', $expected));
    }
}
