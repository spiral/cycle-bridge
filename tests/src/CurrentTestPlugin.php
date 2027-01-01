<?php

declare(strict_types=1);

namespace Spiral\Tests;

use Internal\Container\Container;
use Testo\Common\EventListenerCollector;
use Testo\Common\PluginConfigurator;
use Testo\Event\Test\TestPipelineStarting;

/**
 * Remembers the test that is about to run: Testo calls lifecycle hooks without arguments, and
 * {@see BaseTest} reads the attributes of the test method before it boots the application.
 */
final class CurrentTestPlugin implements PluginConfigurator
{
    private static ?\ReflectionFunctionAbstract $test = null;

    /**
     * @template TAttribute of object
     *
     * @param class-string<TAttribute> $attribute
     *
     * @return list<TAttribute>
     */
    public static function getAttributes(string $attribute): array
    {
        return \array_map(
            static fn(\ReflectionAttribute $attr): object => $attr->newInstance(),
            self::$test?->getAttributes($attribute) ?? [],
        );
    }

    public function configure(Container $container): void
    {
        $container->get(EventListenerCollector::class)->addListener(
            TestPipelineStarting::class,
            static function (TestPipelineStarting $event): void {
                self::$test = $event->testInfo->testDefinition->reflection;
            },
        );
    }
}
