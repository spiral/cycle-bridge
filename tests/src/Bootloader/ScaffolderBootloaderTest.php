<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Spiral\Cycle\Scaffolder\Declaration;
use Spiral\Scaffolder\Config\ScaffolderConfig;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class ScaffolderBootloaderTest extends BaseTest
{
    #[Test]
    public function testDeclarationsShouldBeAdded(): void
    {
        $config = $this->getConfig(ScaffolderConfig::CONFIG);

        Assert::array($config);

        $declarations = $config['defaults']['declarations'] ?? $config['declarations'];

        Assert::array($declarations);
        Assert::array($declarations['migration']);
        Assert::array($declarations['entity']);
        Assert::array($declarations['repository']);

        Assert::same($declarations['migration'], [
            'namespace' => '',
            'postfix'   => 'Migration',
            'class'     => Declaration\MigrationDeclaration::class,
        ]);

        Assert::same($declarations['entity'], [
            'namespace' => 'Database',
            'postfix'   => '',
            'options'   => [
                'annotated' => Declaration\Entity\AnnotatedDeclaration::class,
            ],
        ]);

        Assert::same($declarations['repository'], [
            'namespace' => 'Repository',
            'postfix'   => 'Repository',
            'class'     => Declaration\RepositoryDeclaration::class,
        ]);
    }
}
