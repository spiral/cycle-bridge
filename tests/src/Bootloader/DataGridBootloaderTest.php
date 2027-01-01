<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Spiral\DataGrid\Compiler;
use Spiral\DataGrid\WriterInterface;
use Spiral\Tests\BaseTest;
use Spiral\Tests\ConfigAttribute;
use Testo\Assert;
use Testo\Test;

final class DataGridBootloaderTest extends BaseTest
{
    #[Test]
    public function testGetsCompilerWithDefaultWriters(): void
    {
        Assert::instanceOf($compiler = $this->getContainer()->get(Compiler::class), Compiler::class);

        $writers = $this->accessProtected($compiler, 'writers');

        Assert::count($writers, 2);
        Assert::iterable($writers)->allInstanceOf(WriterInterface::class);
    }

    #[ConfigAttribute(path: 'dataGrid.writers', value: [])]
    #[Test]
    public function testGetsCompilerWithWritersFromConfig(): void
    {
        Assert::instanceOf($compiler = $this->getContainer()->get(Compiler::class), Compiler::class);

        $writers = $this->accessProtected($compiler, 'writers');

        Assert::count($writers, 0);
    }
}
