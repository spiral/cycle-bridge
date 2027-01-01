<?php

declare(strict_types=1);

namespace Spiral\Tests\Console\Command\CycleOrm;

use Cycle\ORM\Parser\Typecast;
use Cycle\ORM\SchemaInterface;
use Spiral\Console\Console;
use Spiral\Tests\ConfigAttribute;
use Spiral\Tests\ConsoleTest;
use Symfony\Component\Console\Output\BufferedOutput;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

final class RenderCommandTest extends ConsoleTest
{
    /**
     * @return array<string, array{0:string,1:bool,2:bool,3:bool}>
     *              [format, expectAnsi, expectMermaidKeyword, expectPhp]
     */
    public static function fileFormatsProvider(): array
    {
        return [
            'plain'   => ['plain',   false, false, false],
            'color'   => ['color',   true,  false, false],
            'mermaid' => ['mermaid', false, true,  false],
            'php'     => ['php',     false, false, true],
        ];
    }

    #[Test]
    public function testRenderInMermaidFormat(): void
    {
        $this->assertConsoleCommandOutputContainsStrings('cycle:render', ['--format' => 'mermaid'], [
            'classDiagram',
            'class user',
            'class role',
            'class token',
            'user --> "nullable" user : friend',
        ]);
    }

    #[Test]
    public function testRenderInPHPFormat(): void
    {
        $this->assertConsoleCommandOutputContainsStrings('cycle:render', ['--format' => 'php'], [
            '<?php',
            'declare(strict_types=1);',
            'use Cycle\ORM\Relation;',
            'use Cycle\ORM\SchemaInterface as Schema;',
            'return [',
        ]);
    }

    #[ConfigAttribute(path: 'cycle.schema.defaults', value: [
        SchemaInterface::MAPPER => 'custom_mapper',
        SchemaInterface::REPOSITORY => 'custom_repository',
        SchemaInterface::SCOPE => 'custom_scope',
        SchemaInterface::TYPECAST_HANDLER => [
            Typecast::class,
            'custom_typecast_handler',
        ],
    ])]
    #[Test]
    public function testRenderInColorFormat(): void
    {
        $this->assertConsoleCommandOutputContainsStrings('cycle:render', ['--format' => 'color'], [
            '[35m[user][39m :: [32mdefault[39m.[32musers[39m',
            'Entity: [34mSpiral\App\Entities\User[39m',
            'Mapper: [34mcustom_mapper[39m',
        ]);
    }

    #[Test]
    public function testRenderInInvalidFormat(): void
    {
        Expect::exception(\InvalidArgumentException::class)->withMessageContaining("Format `unknown` isn't supported.");

        $this->assertConsoleCommandOutputContainsStrings('cycle:render', ['--format' => 'unknown']);
    }

    #[ConfigAttribute(path: 'cycle.schema.defaults', value: [
        SchemaInterface::MAPPER => 'custom_mapper',
        SchemaInterface::REPOSITORY => 'custom_repository',
        SchemaInterface::SCOPE => 'custom_scope',
        SchemaInterface::TYPECAST_HANDLER => [
            Typecast::class,
            'custom_typecast_handler',
        ],
    ])]
    #[Test]
    public function testRedefineSchemaDefaults(): void
    {
        $this->assertConsoleCommandOutputContainsStrings('cycle:render', ['--format' => 'plain'], [
            'Mapper: custom_mapper',
            'Repository: custom_repository',
            'Scope: custom_scope',
            'Typecast: Cycle\ORM\Parser\Typecast',
            'custom_typecast_handler',
        ]);
    }

    #[Test]
    #[DataProvider('fileFormatsProvider')]
    public function testWritesSchemaToFileForAllFormats(
        string $format,
        bool $expectAnsi,
        bool $expectMermaid,
        bool $expectPhp,
    ): void {
        $out = \sys_get_temp_dir() . '/schema_' . \bin2hex(\random_bytes(4));
        @\unlink($out);

        $this->assertConsoleCommandOutputContainsStrings(
            'cycle:render',
            ['--format' => $format, '--output' => $out],
            ['Schema successfully written to'],
        );

        Assert::true(\file_exists($out));
        $content = \file_get_contents($out);
        Assert::string($content);
        Assert::numeric(\strlen($content))->greaterThan(0);

        // ANSI detection (color)
        $hasAnsi = (bool) \preg_match('/\x1B\[[0-9;]*m/', $content);
        Assert::same($hasAnsi, $expectAnsi, "ANSI expectation failed for format={$format}");

        // Mermaid detection (line starts with known diagram markers)
        $hasMermaid = (bool) \preg_match('/^(graph|classDiagram|erDiagram)\b/m', $content);
        Assert::same($hasMermaid, $expectMermaid, "Mermaid expectation failed for format={$format}");

        // PHP detection (file starts with `<?php`)
        $hasPhp = (bool) \preg_match('/^\s*<\?php\b/m', $content);
        Assert::same($hasPhp, $expectPhp, "PHP expectation failed for format={$format}");

        if ($expectPhp) {
            $schema = require $out;
            Assert::array($schema);
            Assert::notBlank($schema);
        } else {
            Assert::string($content)->notMatchesRegex('/^\s*<\?php\b/m');
        }

        @\unlink($out);
    }

    #[Test]
    public function testOverwriteOldFile(): void
    {
        $out = \sys_get_temp_dir() . '/schema_' . \bin2hex(\random_bytes(4)) . '.php';
        \file_put_contents($out, "<?php return ['_touched' => true];");

        $this->assertConsoleCommandOutputContainsStrings(
            'cycle:render',
            ['--format' => 'php', '--output' => $out],
            ['Schema successfully written'],
        );

        $schema = require $out;
        Assert::array($schema);
        Assert::array($schema)->doesNotHaveKeys('_touched');

        @\unlink($out);
    }

    #[Test]
    public function testRolesFilterSubset(): void
    {
        $out = \sys_get_temp_dir() . '/schema_' . \bin2hex(\random_bytes(4)) . '.php';
        @\unlink($out);

        $requested = ['user', 'role'];

        $this->assertConsoleCommandOutputContainsStrings(
            'cycle:render',
            ['roles' => [\implode(',', $requested)], '--format' => 'php', '--output' => $out],
            ['Schema successfully written'],
        );

        $schema = require $out;
        Assert::array($schema);

        foreach (\array_keys($schema) as $key) {
            Assert::contains($requested, $key);
        }

        @\unlink($out);
    }

    #[Test]
    public function testWarnOnUnknownRolesButProceed(): void
    {
        $out = \sys_get_temp_dir() . '/schema_' . \bin2hex(\random_bytes(4)) . '.php';
        @\unlink($out);

        // 'user' существует, 'does_not_exist' — нет
        $this->assertConsoleCommandOutputContainsStrings(
            'cycle:render',
            [
                'roles'      => ['user,does_not_exist'],
                '--format'    => 'php',
                '--output'    => $out,
            ],
            [
                'No roles were found for `does_not_exist`.',
                'Schema successfully written',
            ],
        );

        $schema = require $out;
        Assert::array($schema);
        Assert::array($schema)->hasKeys('user')->doesNotHaveKeys('does_not_exist');

        @\unlink($out);
    }

    #[Test]
    public function testAllUnknownRolesBehavior(): void
    {
        $out = \sys_get_temp_dir() . '/schema_' . \bin2hex(\random_bytes(4)) . '.php';
        @\unlink($out);

        $this->assertConsoleCommandOutputContainsStrings(
            'cycle:render',
            ['roles' => ['foo,bar'], '--format' => 'php', '--output' => $out],
            [
                'No roles were found for `foo`, `bar`.',
            ],
        );

        Assert::false(\file_exists($out));

        $this->assertConsoleCommandOutputContainsStrings(
            'cycle:render',
            ['roles' => ['foo,bar'], '--format' => 'plain'],
            [
                'No roles were found for `foo`, `bar`.',
            ],
        );
    }

    #[Test]
    public function testRolesFilterWorksForPlainStdout(): void
    {
        /** @var Console $console */
        $console = $this->getContainer()->get(Console::class);

        $out = new BufferedOutput();

        $code = $console->run('cycle:render', ['roles' => ['role'], '--format' => 'mermaid'], $out);

        $display = $out->fetch();

        Assert::string($display)->contains('classDiagram')->contains('class role')->notContains('class user')->notContains('class address');
    }
}
