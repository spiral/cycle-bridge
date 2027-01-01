<?php

declare(strict_types=1);

namespace Spiral\Tests;

use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;

abstract class ConsoleTest extends BaseTest
{
    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanupMigrations();
    }

    #[AfterTest]
    protected function tearDown(): void
    {
        parent::tearDown();
        $this->cleanupMigrations();
    }

    private function cleanupMigrations(): void
    {
        $this->cleanupDirectories($this->getDirectoryByAlias('migrations'));
    }
}
