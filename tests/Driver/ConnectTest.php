<?php

declare(strict_types=1);

/*
 * This file is part of the community-maintained Playwright PHP project.
 * It is not affiliated with or endorsed by Microsoft.
 *
 * (c) 2025-Present - Playwright PHP - https://github.com/playwright-php
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Playwright\Mink\Tests\Driver;

use Behat\Mink\Exception\DriverException;
use PHPUnit\Framework\TestCase;
use Playwright\Browser\BrowserInterface;
use Playwright\BrowserServer\BrowserServerInterface;
use Playwright\Mink\Tests\Config;
use Playwright\PlaywrightClient;
use Playwright\PlaywrightFactory;

/**
 * The driver connects to a browser that is already running, and leaves it running when it stops.
 */
final class ConnectTest extends TestCase
{
    private const CDP_PORT = 9339;

    private ?PlaywrightClient $client = null;

    private ?BrowserServerInterface $server = null;

    private ?BrowserInterface $browser = null;

    protected function setUp(): void
    {
        if (getenv('PLAYWRIGHT_WS_ENDPOINT') || getenv('PLAYWRIGHT_CDP_ENDPOINT')) {
            self::markTestSkipped('Needs a browser on this machine, the suite connects to a remote one.');
        }
    }

    protected function tearDown(): void
    {
        $this->server?->close();
        $this->browser?->close();
        $this->client?->close();
    }

    public function testConnectToBrowserServer(): void
    {
        $this->client = PlaywrightFactory::create();
        $this->server = $this->client->launchServer(match (getenv('PLAYWRIGHT_BROWSER')) {
            'firefox' => 'firefox',
            'webkit' => 'webkit',
            default => 'chromium',
        });

        $this->assertConnectsTwice(['wsEndpoint' => $this->server->wsEndpoint()]);
    }

    public function testConnectOverCdp(): void
    {
        if ('chromium' !== (getenv('PLAYWRIGHT_BROWSER') ?: 'chromium')) {
            self::markTestSkipped('Only Chromium-based browsers can be connected to over CDP.');
        }

        $this->client = PlaywrightFactory::create();
        $this->browser = $this->client->chromium()->withArgs(['--remote-debugging-port='.self::CDP_PORT])->launch();

        $this->assertConnectsTwice(['cdpEndpoint' => 'http://127.0.0.1:'.self::CDP_PORT]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function provideInvalidConnectOptions(): iterable
    {
        yield 'both endpoints' => [
            ['wsEndpoint' => 'ws://127.0.0.1:1', 'cdpEndpoint' => 'http://127.0.0.1:1'],
            'can have "wsEndpoint" or "cdpEndpoint", not both',
        ];
        yield 'non-string endpoint' => [['wsEndpoint' => 3000], 'The "wsEndpoint" connect option must be a string'];
    }

    /**
     * @dataProvider provideInvalidConnectOptions
     *
     * @param array<string, mixed> $connectOptions
     */
    public function testInvalidConnectOptionsAreRejected(array $connectOptions, string $message): void
    {
        $driver = Config::getInstance()->createDriver(['connect' => $connectOptions]);

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage($message);

        $driver->start();
    }

    /**
     * @param array<string, string> $connectOptions
     */
    private function assertConnectsTwice(array $connectOptions): void
    {
        $config = Config::getInstance();
        $url = rtrim($config->getWebFixturesUrl(), '/').'/index.html';

        // The executable doesn't exist, so the driver can't have launched a browser of its own. The second driver can
        // only connect if stopping the first one left the browser running.
        foreach ([1, 2] as $attempt) {
            $driver = $config->createDriver([
                'launch' => ['executablePath' => '/does-not-exist'],
                'connect' => $connectOptions,
            ]);
            $driver->start();
            $driver->visit($url);
            self::assertSame('Extremely useless page', $driver->getText('//h1'), "Attempt $attempt");
            $driver->stop();
        }
    }
}
