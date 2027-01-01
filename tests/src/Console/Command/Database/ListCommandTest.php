<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\Database;

use Cycle\Database\Database;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Test;

final class ListCommandTest extends ConsoleTest
{
    #[Test]
    public function testList(): void
    {
        /** @var Database $db */
        $db = $this->getContainer()->get(DatabaseInterface::class);

        $table = $db->table('sample')->getSchema();
        $table->primary('primary_id');
        $table->string('some_string');
        $table->index(['some_string'])->setName('custom_index');
        $table->integer('b_id');
        $table->foreignKey(['b_id'])->references('outer', ['id']);
        $table->save();

        $tableB = $db->table('outer')->getSchema();
        $tableB->primary('id');
        $tableB->save();

        $output = $this->runCommand('db:list');

        Assert::string($output)->contains('SQLite')->contains(':memory:')->contains('sample')->contains('outer');
    }

    #[Test]
    public function testBrokenList(): void
    {
        /** @var DatabaseManager $dm */
        $dm = $this->getContainer()->get(DatabaseManager::class);

        $dm->addDatabase(
            new Database(
                'another',
                '',
                $dm->driver('other'),
            ),
        );

        $output = $this->runCommand('db:list', ['db' => 'another']);

        Assert::string($output)->contains('Postgres')->contains('database')->contains('another');
    }
}
