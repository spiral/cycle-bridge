<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\CycleOrm;

use Cycle\ORM\SchemaInterface;
use Spiral\App\Entities\Tag;
use Spiral\Boot\MemoryInterface;
use Spiral\Cycle\Annotated\Locator\ListenerEntityLocator;
use Spiral\Cycle\Config\CycleConfig;
use Spiral\Files\Files;
use Spiral\Tests\ConsoleTest;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

final class MigrateCommandTest extends ConsoleTest
{
    public const ENV = [
        'SAFE_MIGRATIONS' => true,
        'USE_MIGRATIONS' => true,
    ];
    public const USER_MIGRATION = [
        'default.users',
        'create table',
        'add column [id]',
        'add column [user_id]',
        'add column [name]',
        'add index on [user_id]',
        'add foreign key on [user_id]',
    ];

    #[Test]
    public function testMigrate(): void
    {
        // Create migration
        $this->assertConsoleCommandOutputContainsStrings('cycle:migrate', [
            '--no-interaction' => true,
        ], self::USER_MIGRATION);

        $this->assertConsoleCommandOutputContainsStrings('cycle:migrate', [
            '--no-interaction' => true,
        ], [
            'Outstanding migrations found',
            'Please run `migrate` first.',
        ]);

        $this->assertConsoleCommandOutputContainsStrings('migrate', [
            'was successfully executed.',
        ]);

        $this->assertConsoleCommandOutputContainsStrings('cycle:migrate', [
            '--no-interaction' => true,
        ], [
            'Detecting schema changes...',
            'No database changes has been detected',
        ]);
    }

    #[Test]
    public function testMigrateNoChanges(): void
    {
        $this->runCommand('cycle:migrate');
        $this->runCommand('migrate');
        $this->assertConsoleCommandOutputContainsStrings('cycle:migrate', [], 'No database changes');
    }

    #[Test]
    public function testMigrationShouldBeCreatedWhenNewEntityAppeared(): void
    {
        $this->assertConsoleCommandOutputContainsStrings('cycle:migrate', ['-r' => true], self::USER_MIGRATION);

        $fs = new Files();

        $entityPatch = __DIR__ . '/../../../../app/Entities/Tag.php';
        \file_put_contents(
            $entityPatch,
            <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Spiral\App\Entities;

                use Cycle\Annotated\Annotation\Column;
                use Cycle\Annotated\Annotation\Entity;

                #[Entity]
                class Tag
                {
                    #[Column(type: 'primary')]
                    public int $id;
                }
                PHP,
        );

        $listener = $this->getContainer()->get(ListenerEntityLocator::class);
        $listener->listen(new \ReflectionClass(Tag::class));

        $this->assertConsoleCommandOutputContainsStrings('cycle:migrate', ['-r' => true], [
            'default.tags',
            'create table',
            'add column [id]',
        ]);

        $fs->delete($entityPatch);
    }

    #[Test]
    public function testSchemaDefaultsShouldBePassedToCompiler(): void
    {
        $config['schema']['defaults'][SchemaInterface::TYPECAST_HANDLER][] = 'foo';

        $memory = new class implements MemoryInterface {
            private mixed $data;

            public function loadData(string $section): mixed
            {
                return $this->data[$section];
            }

            public function saveData(string $section, mixed $data): void
            {
                $this->data[$section] = $data;
            }
        };

        $this->getContainer()->bind(CycleConfig::class, new CycleConfig($config));
        $this->getContainer()->bindSingleton(MemoryInterface::class, $memory);

        $this->runCommand('cycle:migrate');

        Assert::same($memory->loadData('cycle')['role'][SchemaInterface::TYPECAST_HANDLER], ['foo']);
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        parent::setUp();

        $this->runCommand('migrate:init', ['-vvv' => true]);
    }
}
