<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\Database;

use Cycle\Database\Database;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\Exception\DBALException;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Assert\ExpectException;
use Testo\Test;

final class TableCommandTest extends ConsoleTest
{
    #[Test]
    #[ExpectException(DBALException::class)]
    public function testDescribeWrongDB(): void
    {
        $this->runCommand('db:table', [
            '--database' => 'missing',
            'table' => 'missing',
        ]);
    }

    #[Test]
    #[ExpectException(DBALException::class)]
    public function testDescribeWrongTable(): void
    {
        $this->runCommand('db:table', [
            '--database' => 'runtime',
            'table' => 'missing',
        ]);
    }

    #[Test]
    public function testDescribeExisted(): void
    {
        /** @var Database $db */
        $db = $this->getContainer()->get(DatabaseInterface::class);

        $table = $db->table('sample1')->getSchema();
        $table->primary('primary_id');
        $table->string('some_string');
        $table->index(['some_string'])->setName('custom_index_1');
        $table->save();

        $table = $db->table('sample')->getSchema();
        $table->primary('primary_id');
        $table->integer('primary1_id');
        $table->foreignKey(['primary1_id'])->references('sample1', ['primary_id']);
        $table->integer('some_int');
        $table->index(['some_int'])->setName('custom_index');
        $table->save();

        $output = $this->runCommand('db:table', [
            '--database' => 'default',
            'table' => 'sample',
        ]);

        Assert::string($output)->contains('primary_id')->contains('some_int')->contains('custom_index')->contains('sample1');
    }
}
