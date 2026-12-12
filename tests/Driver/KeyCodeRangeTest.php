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
use Playwright\Mink\Driver\PlaywrightDriver;

/**
 * A key code outside 0 to 255 is rejected before it reaches chr().
 */
final class KeyCodeRangeTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int}>
     */
    public static function provideOutOfRangeKeyCodes(): iterable
    {
        foreach (['keyPress', 'keyDown', 'keyUp'] as $method) {
            yield $method.' negative' => [$method, -1];
            yield $method.' above 255' => [$method, 256];
        }
    }

    /**
     * @dataProvider provideOutOfRangeKeyCodes
     */
    public function testOutOfRangeKeyCodeIsRejected(string $method, int $code): void
    {
        $this->expectException(DriverException::class);
        $this->expectExceptionMessage(\sprintf('Key code %d is out of range', $code));

        (new PlaywrightDriver())->{$method}('//input', $code);
    }
}
