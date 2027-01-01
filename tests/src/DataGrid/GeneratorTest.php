<?php

declare(strict_types=1);

namespace Spiral\Tests\DataGrid;

use Spiral\Cycle\DataGrid\Writer\QueryWriter;
use Spiral\DataGrid\Compiler;
use Spiral\DataGrid\Grid;
use Spiral\DataGrid\GridFactory;
use Spiral\DataGrid\GridSchema;
use Spiral\DataGrid\Input\ArrayInput;
use Spiral\DataGrid\Specification\Pagination\PagePaginator;
use Spiral\DataGrid\Specification\Sorter\Sorter;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class GeneratorTest extends BaseTest
{
    #[Test]
    public function testSelect(): void
    {
        Assert::count($this->db->table('users'), 3);
    }

    #[Test]
    public function testBasePaginate(): void
    {
        $schema = new GridSchema();
        $schema->setPaginator(new PagePaginator(1));

        $view = $this->initGenerator()
            ->withInput(new ArrayInput([]))
            ->create(
                $this->db->table('users')->select('*'),
                $schema,
            );

        Assert::equals(\iterator_to_array($view), [
            [
                'id' => 1,
                'status' => 'active',
                'name' => 'Antony',
            ],
        ]);

        Assert::null($view->getOption(Grid::COUNT));

        Assert::same($view->getOption(Grid::PAGINATOR), [
            'limit' => 1,
            'page' => 1,
        ]);
    }

    #[Test]
    public function testPaginateWithCount(): void
    {
        $schema = new GridSchema();
        $schema->setPaginator(new PagePaginator(1));

        $view = $this
            ->initGenerator()
            ->withInput(
                new ArrayInput([
                    GridFactory::KEY_PAGINATE => ['page' => 2],
                    GridFactory::KEY_FETCH_COUNT => true,
                ]),
            )
            ->create(
                $this->db->table('users')->select('*'),
                $schema,
            );

        Assert::equals(\iterator_to_array($view), [
            [
                'id' => 2,
                'status' => 'active',
                'name' => 'John',
            ],
        ]);

        Assert::same($view->getOption(Grid::COUNT), 3);

        Assert::same($view->getOption(Grid::PAGINATOR), [
            'limit' => 1,
            'page' => 2,
        ]);
    }

    #[Test]
    public function testDefaultWithMapping(): void
    {
        $schema = new GridSchema();
        $schema->setPaginator(new PagePaginator(1));

        $view = $this
            ->initGenerator()
            ->withInput(
                new ArrayInput([
                    GridFactory::KEY_PAGINATE => ['page' => 2],
                ]),
            )
            ->withDefaults([
                GridFactory::KEY_FETCH_COUNT => true,
            ])
            ->create(
                $this->db->table('users')->select('*'),
                $schema,
            )
            ->withView(static function ($u) {
                return $u['name'];
            });

        Assert::equals(\iterator_to_array($view), [
            'John',
        ]);

        Assert::same($view->getOption(Grid::COUNT), 3);

        Assert::same($view->getOption(Grid::PAGINATOR), [
            'limit' => 1,
            'page' => 2,
        ]);
    }

    #[Test]
    public function testSort(): void
    {
        $schema = new GridSchema();
        $schema->addSorter('id', new Sorter('id'));

        $view = $this
            ->initGenerator()
            ->withDefaults([
                GridFactory::KEY_SORT => ['id' => 'desc'],
            ])
            ->create(
                $this->db->table('users')->select('*'),
                $schema,
            )
            ->withView(static function ($u) {
                return $u['name'];
            });

        Assert::equals(\iterator_to_array($view), [
            'Bob',
            'John',
            'Antony',
        ]);

        Assert::same($view->getOption(Grid::SORTERS), [
            'id' => 'desc',
        ]);
    }

    #[Test]
    public function testSortAsc(): void
    {
        $schema = new GridSchema();
        $schema->addSorter('id', new Sorter('id'));

        $view = $this
            ->initGenerator()
            ->withDefaults([
                GridFactory::KEY_SORT => ['id' => 1],
            ])
            ->create(
                $this->db->table('users')->select('*'),
                $schema,
            )
            ->withView(static function ($u) {
                return $u['name'];
            });

        Assert::equals(\iterator_to_array($view), [
            'Antony',
            'John',
            'Bob',
        ]);

        Assert::same($view->getOption(Grid::SORTERS), [
            'id' => 'asc',
        ]);
    }

    #[Test]
    public function testSortUnknown(): void
    {
        $schema = new GridSchema();
        $schema->addSorter('id', new Sorter('id'));

        $view = $this
            ->initGenerator()
            ->withDefaults([
                GridFactory::KEY_SORT => ['id' => 2],
            ])
            ->create(
                $this->db->table('users')->select('*'),
                $schema,
            )
            ->withView(static function ($u) {
                return $u['name'];
            });

        Assert::same($view->getOption(Grid::SORTERS), []);
    }

    #[BeforeTest]
    public function setUp(): void
    {
        parent::setUp();

        $users = $this->db->table('users')->getSchema();
        $users->primary('id');
        $users->enum('status', ['active', 'disabled']);
        $users->string('name');
        $users->save();

        $this->db->table('users')->insertMultiple(['status', 'name'], [
            ['active', 'Antony'],
            ['active', 'John'],
            ['disabled', 'Bob'],
        ]);
    }

    private function initCompiler(): Compiler
    {
        $compiler = new Compiler();
        $compiler->addWriter(new QueryWriter());

        return $compiler;
    }

    private function initGenerator(): GridFactory
    {
        return new GridFactory($this->initCompiler());
    }
}
