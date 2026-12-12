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

use Behat\Mink\Driver\DriverInterface;
use PHPUnit\Framework\TestCase;
use Playwright\Mink\Tests\Config;

/**
 * Credentials in a visited URL (http://user:password@host/) on the engine the suite runs on.
 *
 * The driver overrides the request headers once a header or basic auth is set, and Firefox
 * then drops the credentials of the URL, so the driver sends them as an Authorization header
 * itself, on Firefox only. Each test sets a header first. Two local servers on two ports stand
 * for two origins.
 */
final class UrlCredentialsTest extends TestCase
{
    private const CREDENTIALS = 'url-user:url-password';

    /** @var list<resource> */
    private static array $servers = [];
    private static string $docroot = '';
    private static string $origin = '';
    private static string $otherOrigin = '';

    private ?DriverInterface $driver = null;

    public static function setUpBeforeClass(): void
    {
        self::$docroot = sys_get_temp_dir().'/playwright-mink-url-credentials-'.getmypid();
        if (!is_dir(self::$docroot)) {
            mkdir(self::$docroot);
        }

        // Records the Authorization header each request arrives with, one line per request.
        file_put_contents(self::$docroot.'/record.php', <<<'PHP'
            <?php
            // The built-in server decodes Basic credentials into PHP_AUTH_USER and PHP_AUTH_PW.
            $auth = isset($_SERVER['PHP_AUTH_USER'])
                ? 'Basic '.base64_encode($_SERVER['PHP_AUTH_USER'].':'.($_SERVER['PHP_AUTH_PW'] ?? ''))
                : ($_SERVER['HTTP_AUTHORIZATION'] ?? '-');
            file_put_contents(__DIR__.'/requests.log', $_SERVER['SERVER_PORT'].' '.$auth."\n", FILE_APPEND);
            header('Content-Type: text/plain');
            echo 'recorded';
            PHP);

        self::$origin = self::startServer();
        self::$otherOrigin = self::startServer();

        // A page on the first origin that loads a resource of the second one.
        file_put_contents(
            self::$docroot.'/page.html',
            '<html><body><img src="'.self::$otherOrigin.'/record.php"><p>page</p></body></html>'
        );
    }

    public static function tearDownAfterClass(): void
    {
        foreach (self::$servers as $server) {
            proc_terminate($server);
            proc_close($server);
        }
        self::$servers = [];

        foreach (glob(self::$docroot.'/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir(self::$docroot)) {
            rmdir(self::$docroot);
        }
    }

    protected function setUp(): void
    {
        @unlink(self::$docroot.'/requests.log');
    }

    protected function tearDown(): void
    {
        $this->driver?->stop();
    }

    public function testCredentialsAuthenticateWithARequestHeaderSet(): void
    {
        $config = Config::getInstance();
        $url = str_replace('://', '://mink-user:mink-password@', rtrim($config->getWebFixturesUrl(), '/').'/basic_auth.php');
        $this->visit($url);

        self::assertSame('is authenticated', trim($this->driver->getText('//body')));
    }

    public function testCredentialsAreNotSentToAnotherOrigin(): void
    {
        $this->visit(self::withCredentials(self::$origin).'/page.html');

        $otherPort = (string) parse_url(self::$otherOrigin, \PHP_URL_PORT);
        $requests = $this->waitForRequests(static fn (array $requests): bool => [] !== array_filter(
            $requests,
            static fn (string $request): bool => str_starts_with($request, $otherPort.' ')
        ));

        self::assertContains($otherPort.' -', $requests);
        self::assertNotContains($otherPort.' Basic '.base64_encode(self::CREDENTIALS), $requests);
    }

    /**
     * Without a 401 challenge, only Firefox gets the credentials, from the driver. Chromium and
     * WebKit answer a challenge with them on their own, so the driver leaves their requests alone.
     */
    public function testCredentialsAreSentWithoutChallengeOnFirefoxOnly(): void
    {
        $this->visit(self::withCredentials(self::$origin).'/record.php');

        $port = (string) parse_url(self::$origin, \PHP_URL_PORT);
        $expected = 'firefox' === $this->browser()
            ? $port.' Basic '.base64_encode(self::CREDENTIALS)
            : $port.' -';

        self::assertSame([$expected], $this->waitForRequests(static fn (array $requests): bool => [] !== $requests));
    }

    private function visit(string $url): void
    {
        $this->driver = Config::getInstance()->createDriver();
        $this->driver->start();
        $this->driver->setRequestHeader('X-Mink-Test', 'url-credentials');
        $this->driver->visit($url);
    }

    private function browser(): string
    {
        return (string) (getenv('PLAYWRIGHT_BROWSER') ?: 'chromium');
    }

    /**
     * @param callable(list<string>): bool $done
     *
     * @return list<string>
     */
    private function waitForRequests(callable $done): array
    {
        $requests = [];
        for ($i = 0; $i < 50; ++$i) {
            $log = @file_get_contents(self::$docroot.'/requests.log');
            $requests = false === $log ? [] : array_values(array_filter(explode("\n", $log)));
            if ($done($requests)) {
                return $requests;
            }
            usleep(100_000);
        }

        return $requests;
    }

    private static function withCredentials(string $origin): string
    {
        return str_replace('://', '://'.self::CREDENTIALS.'@', $origin);
    }

    private static function startServer(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if (false === $socket) {
            self::fail('Unable to find a free port.');
        }
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $server = proc_open(
            [\PHP_BINARY, '-S', $address, '-t', self::$docroot],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes
        );
        if (!\is_resource($server)) {
            self::fail('Unable to start a PHP server on '.$address.'.');
        }
        self::$servers[] = $server;

        for ($i = 0; $i < 50; ++$i) {
            $connection = @fsockopen('127.0.0.1', (int) substr($address, strrpos($address, ':') + 1));
            if (false !== $connection) {
                fclose($connection);

                return 'http://'.$address;
            }
            usleep(100_000);
        }

        self::fail('The PHP server on '.$address.' did not start.');
    }
}
