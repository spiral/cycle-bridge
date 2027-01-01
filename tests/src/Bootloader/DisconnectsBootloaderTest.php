<?php

declare(strict_types=1);

namespace Spiral\Tests\Bootloader;

use Cycle\Database\DatabaseInterface;
use Spiral\Boot\BootloadManager\BootloadManager;
use Spiral\Boot\FinalizerInterface;
use Spiral\Cycle\Bootloader\DisconnectsBootloader;
use Spiral\Tests\BaseTest;
use Testo\Assert;
use Testo\Test;

final class DisconnectsBootloaderTest extends BaseTest
{
    #[Test]
    public function testConnected(): void
    {
        $db = $this->getContainer()->get(DatabaseInterface::class);

        $db->begin();
        Assert::true($db->getDriver(DatabaseInterface::READ)->isConnected());
        $db->rollback();
    }

    #[Test]
    public function testDisconnected(): void
    {
        $db = $this->getContainer()->get(DatabaseInterface::class);

        $db->begin();
        Assert::true($db->getDriver(DatabaseInterface::READ)->isConnected());
        $db->rollback();

        $this->getContainer()->get(BootloadManager::class)->bootload([
            DisconnectsBootloader::class,
        ]);

        Assert::true($db->getDriver(DatabaseInterface::READ)->isConnected());
        $this->getContainer()->get(FinalizerInterface::class)->finalize();
        Assert::false($db->getDriver(DatabaseInterface::READ)->isConnected());
    }
}
