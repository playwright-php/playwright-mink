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

use PHPUnit\Framework\TestCase;
use Playwright\Mink\Driver\PlaywrightDriver;

/**
 * Launch options reach Playwright as they are, including those the driver has no setting for.
 */
final class LaunchOptionsTest extends TestCase
{
    private ?PlaywrightDriver $driver = null;

    protected function setUp(): void
    {
        if (getenv('PLAYWRIGHT_WS_ENDPOINT') || getenv('PLAYWRIGHT_CDP_ENDPOINT')) {
            self::markTestSkipped('Needs a browser on this machine, the suite connects to a remote one.');
        }
    }

    protected function tearDown(): void
    {
        $this->driver?->stop();
    }

    public function testBrowserGetsTheEnvironmentFromTheLaunchOptions(): void
    {
        $browserType = getenv('PLAYWRIGHT_BROWSER') ?: 'chromium';
        if ('webkit' === $browserType && 'Darwin' === \PHP_OS_FAMILY) {
            self::markTestSkipped('WebKit on macOS takes the time zone from the system, not from TZ.');
        }

        $this->driver = new PlaywrightDriver(
            browserType: $browserType,
            launchOptions: ['env' => ['TZ' => 'Asia/Tokyo']],
        );
        $this->driver->start();

        $this->assertSame(-540, $this->driver->evaluateScript('new Date(2026, 0, 1).getTimezoneOffset()'));
    }
}
