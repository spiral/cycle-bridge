<p align="center">
    <a href="https://spiral.dev"><img alt="Spiral Framework" src="https://user-images.githubusercontent.com/773481/228578125-8e0ad713-905f-4450-a473-5839bd650472.png" style="width: 6in; display: block"></a>
</p>

<p align="center">Cycle ORM integration for Spiral Framework</p>

<div align="center">

[![Documentation](https://img.shields.io/badge/Documentation-blue?style=for-the-badge&logo=gitbook&logoColor=white)](https://spiral.dev/docs/basics-orm)
[![Sponsor](https://img.shields.io/static/v1?style=for-the-badge&label=&message=Sponsor&logo=githubsponsors&logoColor=white&color=%23EA4AAA)](https://github.com/sponsors/spiral)

[![Psalm Level](https://shepherd.dev/github/spiral/cycle-bridge/level.svg)](https://shepherd.dev/github/spiral/cycle-bridge)
[![Type Coverage](https://shepherd.dev/github/spiral/cycle-bridge/coverage.svg)](https://shepherd.dev/github/spiral/cycle-bridge)
[![Codecov](https://codecov.io/gh/spiral/cycle-bridge/branch/2.x/graph/badge.svg)](https://codecov.io/gh/spiral/cycle-bridge/tree/2.x)

</div>

<br />

This package connects a Spiral application to [Cycle ORM](https://cycle-orm.dev/) v2 and Cycle Database: it configures
the database connections and the ORM, builds the schema from annotated entities, runs migrations, and adds console
commands, repository injection, validation rules, data grid writers and a database storage for auth tokens.

## Get Started

### Installation

```bash
composer require spiral/cycle-bridge
```

[![PHP](https://img.shields.io/packagist/php-v/spiral/cycle-bridge.svg?style=flat-square&logo=php)](https://packagist.org/packages/spiral/cycle-bridge)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/spiral/cycle-bridge.svg?style=flat-square&logo=packagist)](https://packagist.org/packages/spiral/cycle-bridge)
[![License](https://img.shields.io/packagist/l/spiral/cycle-bridge.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/spiral/cycle-bridge.svg?style=flat-square)](https://packagist.org/packages/spiral/cycle-bridge/stats)

Requirements: Spiral Framework 3 and the PDO extension with the drivers of your databases.

### Configuration

Register the bootloaders in your application kernel. `BridgeBootloader` pulls in all of them, or pick the ones you need:

```php
use Spiral\Cycle\Bootloader as CycleBridge;

protected const LOAD = [
    // Database
    CycleBridge\DatabaseBootloader::class,
    CycleBridge\MigrationsBootloader::class,

    // ORM
    CycleBridge\SchemaBootloader::class,
    CycleBridge\CycleOrmBootloader::class,
    CycleBridge\AnnotatedBootloader::class,
    CycleBridge\CommandBootloader::class,

    // Optional
    CycleBridge\ValidationBootloader::class,
    CycleBridge\DataGridBootloader::class,
    CycleBridge\AuthTokensBootloader::class,
    CycleBridge\ScaffolderBootloader::class,
    CycleBridge\PrototypeBootloader::class,
];
```

Database connections, the ORM and migrations are configured in `app/config/database.php`, `app/config/cycle.php` and
`app/config/migration.php`; see the [documentation](https://spiral.dev/docs/basics-orm) for every option.

### Console commands

- `cycle`, `cycle:sync`, `cycle:migrate`, `cycle:render` — update, sync, migrate and print the ORM schema;
- `migrate:init`, `migrate`, `migrate:rollback`, `migrate:replay`, `migrate:status` — run database migrations;
- `db:list`, `db:table` — inspect databases and tables;
- `create:entity`, `create:repository`, `create:migration` — scaffold entities, repositories and migrations.
