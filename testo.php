<?php

declare(strict_types=1);

use Spiral\Tests\CurrentTestPlugin;
use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\SuiteConfig;
use Testo\Bridge\Mockery\MockeryPlugin;

\ini_set('display_errors', 'On');
\ini_set('error_reporting', '-1');
\ini_set('memory_limit', '-1');

return new ApplicationConfig(
    src: ['src'],
    suites: [
        new SuiteConfig(
            name: 'Functional',
            location: ['tests/src'],
        ),
    ],
    plugins: [new MockeryPlugin(), new CurrentTestPlugin()],
);
