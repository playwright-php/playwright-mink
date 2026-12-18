# Driver support

Playwright PHP Mink Driver implements Mink's browser-facing driver API on top of
Playwright PHP. Existing test code continues to use Mink sessions, pages, and
nodes; the driver translates those operations to Playwright.

## Supported workflows

The driver covers the regular Mink workflows exercised by the official driver
test suite:

- navigation and page content;
- form fields, buttons, links, and selections;
- cookies and request headers;
- JavaScript evaluation;
- screenshots and file uploads;
- frames and browser windows;
- keyboard and mouse interactions.

Support is verified by `minkphp/driver-testsuite`, rather than by a separate list
of methods maintained by hand.

## Choosing a browser

| Browser | Constructor option | What happens when the session stops |
| --- | --- | --- |
| Local Chromium build | `launchOptions: ['executablePath' => '/usr/bin/chromium']` | The driver closes the browser it launched. |
| Full Chromium | `launchOptions: ['channel' => 'chromium']` | The driver closes the browser it launched. |
| Playwright server | `connectOptions: ['wsEndpoint' => $endpoint]` | The driver disconnects and leaves the server's browser running. |
| Chromium with remote debugging | `connectOptions: ['cdpEndpoint' => $endpoint]` | The driver disconnects and leaves the browser running. |

When connecting to a running browser, match `browserType` to its engine.
The driver creates a new context with your `contextOptions`. It cannot
change the running browser's executable, channel or launch arguments.

For CDP, start Chromium with `--disable-back-forward-cache` alongside
`--remote-debugging-port`. Otherwise `back()` and `forward()` can wait for
a page load that never happens.

## Uploading files

For `attachFile()`, relative paths start in PHP's working directory. Use
`__DIR__.'/fixtures/report.pdf'` in a test that can run from different
directories. A missing file raises `DriverException`.

## Known limitations

### jQuery UI drag and drop

The upstream driver test suite contains drag-and-drop scenarios implemented
with jQuery UI's mouse-event model. Playwright's high-level drag-and-drop
operation follows the browser's HTML drag-and-drop model, so those scenarios
are currently excluded.

### Popup discovery

Scenarios that open and immediately inspect a new window are currently
excluded. Popup registration is asynchronous in Playwright PHP, while Mink's
window API expects the new window to be discoverable synchronously.

## Browser coverage

The [CI workflow](../.github/workflows/CI.yml) runs the driver suite with
Chromium's headless shell on PHP 8.2 and 8.6. PHP 8.6 also runs full Chromium
and Firefox. You can run WebKit locally with
`PLAYWRIGHT_BROWSER=webkit vendor/bin/phpunit`.

## Reporting a compatibility issue

When reporting a driver mismatch, include:

- the smallest Mink operation that reproduces it;
- the browser and PHP versions;
- the versions of Mink, Playwright PHP, and this driver;
- whether the same interaction succeeds through Playwright PHP directly.
