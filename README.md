<div align="center">
<a href="https://github.com/playwright-php"><img src="https://github.com/playwright-php/.github/raw/main/profile/playwright-php.png" alt="Playwright PHP" /></a>

&nbsp; ![PHP Version](https://img.shields.io/badge/PHP-8.2+-05971B?labelColor=09161E&color=1D8D23&logoColor=FFFFFF)
&nbsp; ![CI](https://img.shields.io/github/actions/workflow/status/playwright-php/playwright-mink/CI.yml?branch=main&label=Tests&color=1D8D23&labelColor=09161E&logoColor=FFFFFF)
&nbsp; [![Release](https://img.shields.io/github/v/release/playwright-php/playwright-mink?label=Stable&labelColor=09161E&color=1D8D23&logoColor=FFFFFF)](https://packagist.org/packages/playwright-php/playwright-mink)
&nbsp; ![License](https://img.shields.io/github/license/playwright-php/playwright-mink?label=License&labelColor=09161E&color=1D8D23&logoColor=FFFFFF)

</div>

# Playwright PHP Mink Driver

A [Mink](https://mink.behat.org/) driver powered by
[Playwright PHP](https://github.com/playwright-php/playwright).

Use it to keep an existing Mink test suite while running its browser interactions
in Chromium, Firefox, or WebKit through Playwright.

## Installation

The driver requires PHP `^8.2`, Mink `^1.11` and Playwright PHP `^1.7`.

```bash
composer require --dev playwright-php/playwright-mink
vendor/bin/playwright-install --browsers
```

## Usage

Pass the driver to a Mink session and use the regular Mink API.

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Behat\Mink\Session;
use Playwright\Mink\Driver\PlaywrightDriver;

$driver = new PlaywrightDriver(
    browserType: 'chromium',
    headless: true,
);

$session = new Session($driver);
$session->start();

try {
    $session->visit('https://example.com');

    echo $session->getPage()->getText();
} finally {
    $session->stop();
}
```

## Configure a local browser

Choose `chromium` (the default), `firefox`, or `webkit` with `browserType`.
Use `launchOptions` to configure the browser process and `contextOptions` to
configure the session. This example opens a visible Firefox window.

```php
$driver = new PlaywrightDriver(
    browserType: 'firefox',
    headless: false,
    launchOptions: [
        'slowMo' => 100,
    ],
    contextOptions: [
        'viewport' => ['width' => 1440, 'height' => 900],
        'locale' => 'en-US',
    ],
);
```

`launchOptions` takes the options of Playwright's `browserType.launch()`, such
as `slowMo`, `args`, `env` or `ignoreDefaultArgs`, and passes them unchanged.
Use `executablePath` to launch a browser installed by the system package manager.

```php
$driver = new PlaywrightDriver(
    browserType: 'chromium',
    launchOptions: [
        'executablePath' => '/usr/bin/chromium',
    ],
);
```

Use the `chromium` channel to run full Chromium headlessly. By default,
Playwright uses the headless shell.

```php
$driver = new PlaywrightDriver(
    browserType: 'chromium',
    launchOptions: [
        'channel' => 'chromium',
    ],
);
```

To install full Chromium without the headless shell, run
`vendor/bin/playwright-install chromium --no-shell` and use the channel above.

## Connect to a running browser

Pass one endpoint in `connectOptions`. Use the WebSocket URL printed by
`npx playwright launch-server --browser chromium` for a Playwright server,
or a debugging endpoint for Chromium started with `--remote-debugging-port`.
The browser must be able to reach the application URL.

```php
$serverDriver = new PlaywrightDriver(
    connectOptions: ['wsEndpoint' => 'ws://127.0.0.1:3000/chromium'],
);

$cdpDriver = new PlaywrightDriver(
    connectOptions: ['cdpEndpoint' => 'http://127.0.0.1:9222'],
);
```

The driver passes other connection options to Playwright's `connect()` or
`connectOverCDP()`. Stopping the session leaves the remote browser running.
See [driver support](docs/driver-support.md#choosing-a-browser) for CDP
navigation, file upload paths and known limitations.

## Contributing

The driver is tested against the official
[`minkphp/driver-testsuite`](https://github.com/minkphp/driver-testsuite).

Install dependencies, start its test server, then run PHPUnit:

```bash
composer install
vendor/bin/playwright-install --browsers
vendor/bin/mink-test-server
```

In another terminal:

```bash
vendor/bin/phpunit
```

The test suite currently excludes scenarios that depend on jQuery UI drag and
drop or asynchronous popup discovery. These limitations are documented in the
driver support page.

## License

Playwright PHP Mink Driver is released under the [MIT License](LICENSE).
