<?php

declare(strict_types=1);

namespace Spiral\Tests;

use Cycle\ORM\EntityManagerInterface;
use Cycle\ORM\ORMInterface;
use Cycle\ORM\RepositoryInterface;
use Mockery\MockInterface;
use Spiral\App\Bootloader\AppBootloader;
use Spiral\App\Bootloader\SyncTablesBootloader;
use Spiral\Boot\DirectoriesInterface;
use Spiral\Boot\Environment;
use Spiral\Boot\EnvironmentInterface;
use Spiral\Bootloader as Framework;
use Spiral\Config\Patch\Set;
use Spiral\Console\Bootloader\ConsoleBootloader;
use Spiral\Console\Console;
use Spiral\Core\ConfigsInterface;
use Spiral\Core\Container;
use Spiral\Core\ContainerScope;
use Spiral\Core\FactoryInterface;
use Spiral\Core\Scope;
use Spiral\Cycle\Bootloader as CycleBridge;
use Spiral\DataGrid\Bootloader\GridBootloader;
use Spiral\Files\FilesInterface;
use Spiral\Nyholm\Bootloader as Nyholm;
use Spiral\Router\Bootloader\AnnotatedRoutesBootloader;
use Spiral\Testing\Attribute\Env;
use Spiral\Testing\Http\FakeHttp;
use Spiral\Testing\Http\FileFactory;
use Spiral\Testing\TestableKernelInterface;
use Spiral\Testing\TestApp;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;

/**
 * Boots the test application before each test, as the PHPUnit-based `Spiral\Testing\TestCase` of
 * spiral/testing 2 did, and carries the helpers of it that the suite uses.
 */
abstract class BaseTest
{
    /** @var array<non-empty-string, mixed> */
    public const ENV = [];

    private ?TestableKernelInterface $app = null;

    /** @var list<\Closure> */
    private array $beforeBooting = [];

    /**
     * @template TClass of object
     *
     * @param class-string<TClass> $attribute
     *
     * @return list<TClass>
     */
    public function getTestAttributes(string $attribute): array
    {
        return CurrentTestPlugin::getAttributes($attribute);
    }

    public function rootDirectory(): string
    {
        return \dirname(__DIR__ . '/../app');
    }

    public function defineBootloaders(): array
    {
        return [
            // Framework commands
            ConsoleBootloader::class,
            Framework\CommandBootloader::class,

            // Databases
            CycleBridge\DatabaseBootloader::class,
            CycleBridge\MigrationsBootloader::class,

            // Http
            AnnotatedRoutesBootloader::class,
            Framework\Http\RouterBootloader::class,
            Nyholm\NyholmBootloader::class,
            Framework\Security\FiltersBootloader::class,

            // ORM
            CycleBridge\SchemaBootloader::class,
            CycleBridge\CycleOrmBootloader::class,
            CycleBridge\AnnotatedBootloader::class,
            CycleBridge\CommandBootloader::class,

            SyncTablesBootloader::class,

            // DataGrid
            GridBootloader::class,
            CycleBridge\DataGridBootloader::class,

            // Auth
            CycleBridge\AuthTokensBootloader::class,

            // Validation
            CycleBridge\ValidationBootloader::class,

            // Scaffolder
            CycleBridge\ScaffolderBootloader::class,

            // EntityBehavior
            CycleBridge\EntityBehaviorBootloader::class,

            // App
            AppBootloader::class,
        ];
    }

    public function beforeBooting(\Closure $callback): void
    {
        $this->beforeBooting[] = $callback;
    }

    public function getApp(): TestableKernelInterface
    {
        return $this->app ?? throw new \LogicException('Application is not initialized.');
    }

    public function getContainer(): Container
    {
        return $this->getApp()->getContainer();
    }

    public function getOrm(): ORMInterface
    {
        return $this->getContainer()->get(ORMInterface::class);
    }

    public function getEntityManager(): EntityManagerInterface
    {
        return $this->getContainer()->get(EntityManagerInterface::class);
    }

    public function getRepository(string $role): RepositoryInterface
    {
        return $this->getOrm()->getRepository($role);
    }

    public function getConfig(string $config): array
    {
        return $this->getContainer()->get(ConfigsInterface::class)->getConfig($config);
    }

    public function updateConfig(string $key, mixed $data): void
    {
        [$config, $key] = \explode('.', $key, 2);
        $this->beforeBooting(static function (ConfigsInterface $configs) use ($config, $key, $data): void {
            $configs->modify(
                $config,
                new Set($key, $data),
            );
        });
    }

    public function runCommand(string $command, array $args = []): string
    {
        $input = new ArrayInput($args);
        $input->setInteractive(false);
        $output = new BufferedOutput();

        $this->getContainer()->get(Console::class)->run($command, $input, $output);

        return $output->fetch();
    }

    /**
     * @param string[]|string $strings
     */
    public function assertConsoleCommandOutputContainsStrings(
        string $command,
        array $args = [],
        array|string $strings = [],
    ): void {
        $output = $this->runCommand($command, $args);

        foreach ((array) $strings as $string) {
            Assert::string($output)->contains(
                $string,
                \sprintf(
                    'Console command [%s] with args [%s] does not contain string [%s]',
                    $command,
                    \json_encode($args),
                    $string,
                ),
            );
        }
    }

    public function assertContainerBound(
        string $alias,
        ?string $class = null,
        array $params = [],
        ?\Closure $callback = null,
    ): void {
        Assert::true(
            $this->getContainer()->hasBinding($alias),
            \sprintf('Container does not contain entry with name [%s].', $alias),
        );

        $class ??= $alias;
        $realObject = $params === []
            ? $this->getContainer()->get($alias)
            : $this->getContainer()->make($alias, $params);

        Assert::instanceOf(
            $realObject,
            $class,
            \sprintf(
                'Container [%s] was found, but binding [%s] does not match [%s].',
                $alias,
                $class,
                $realObject::class,
            ),
        );

        $callback?->__invoke($realObject);
    }

    public function assertContainerBoundAsSingleton(string $alias, string $class): void
    {
        $this->assertContainerBound($alias, $class, [], function (object $realObject) use ($alias): void {
            Assert::same(
                $this->getContainer()->get($alias),
                $realObject,
                \sprintf('Container [%s] is bound, but it contains not a singleton.', $alias),
            );
        });
    }

    /**
     * @param class-string $alias
     * @param class-string|null $interface
     */
    public function mockContainer(string $alias, ?string $interface = null): MockInterface
    {
        $this->getContainer()->removeBinding($alias);
        $this->getContainer()->bindSingleton($alias, $mock = \Mockery::mock($interface ?? $alias));

        return $mock;
    }

    public function fakeHttp(): FakeHttp
    {
        return $this->getContainer()->get(FactoryInterface::class)->make(FakeHttp::class, [
            'fileFactory' => new FileFactory(),
            'scope' => fn(\Closure $closure, array $bindings = []): mixed => $this->getContainer()->runScope(
                new Scope('http', $bindings),
                $closure,
            ),
        ]);
    }

    public function assertDirectoryAliasDefined(string $name): void
    {
        Assert::true(
            $this->getContainer()->get(DirectoriesInterface::class)->has($name),
            \sprintf('Application directory with alias [%s] is not defined.', $name),
        );
    }

    public function getDirectoryByAlias(string $name): string
    {
        return $this->getContainer()->get(DirectoriesInterface::class)->get($name);
    }

    public function cleanupDirectories(string ...$directories): void
    {
        $fs = $this->getContainer()->get(FilesInterface::class);

        foreach ($directories as $directory) {
            if ($fs->isDirectory($directory)) {
                $fs->deleteDirectory($directory);
            }
        }
    }

    public function cleanUpRuntimeDirectory(): void
    {
        $this->cleanupDirectories($this->getDirectoryByAlias('runtime'));
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->updateConfigFromAttribute();
        $this->initApp();
    }

    #[AfterTest]
    protected function tearDown(): void
    {
        (new \ReflectionClass(ContainerScope::class))->setStaticPropertyValue('container', null);
        // Testo keeps one instance per test class: callbacks a test registered must not reach the next one.
        $this->beforeBooting = [];

        $this->cleanUpRuntimeDirectory();
    }

    protected function updateConfigFromAttribute(): void
    {
        foreach ($this->getTestAttributes(ConfigAttribute::class) as $attribute) {
            $this->updateConfig($attribute->path, $attribute->closure?->__invoke() ?? $attribute->value);
        }
    }

    protected function accessProtected(object $obj, string $prop)
    {
        $reflection = new \ReflectionClass($obj);

        return $reflection->getProperty($prop)->getValue($obj);
    }

    private function initApp(): void
    {
        $env = static::ENV;
        foreach ($this->getTestAttributes(Env::class) as $attribute) {
            $env[$attribute->key] = $attribute->value;
        }
        $environment = new Environment($env);

        $root = $this->rootDirectory();
        $app = TestApp::create(
            directories: [
                'root' => $root,
                'app' => $root . '/app',
                'runtime' => $root . '/runtime',
                'cache' => $root . '/runtime/cache',
            ],
            handleErrors: false,
            container: new Container(),
        )->withBootloaders($this->defineBootloaders());

        $app->getContainer()->removeBinding(EnvironmentInterface::class);
        $app->getContainer()->bindSingleton(EnvironmentInterface::class, $environment);

        $app->booting(...$this->beforeBooting);
        $this->beforeBooting = [];
        $app->run($environment);

        $this->app = $app;

        (new \ReflectionClass(ContainerScope::class))->setStaticPropertyValue('container', $app->getContainer());
    }
}
