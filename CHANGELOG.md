# CHANGELOG

## [Unreleased]

### Changed

- Pass all `launchOptions` to Playwright unchanged, not only `slowMo`, `args`, `executablePath` and `channel` (#23).

## [1.1.0] - 2026-12-18

### Added

- Launch a specific browser executable with `launchOptions['executablePath']` (#10).
- Select a browser channel with `launchOptions['channel']`, including `chromium` for full Chromium (#9).
- Connect to a running Playwright server with `connectOptions['wsEndpoint']` or to Chromium over CDP with `connectOptions['cdpEndpoint']` (#19).

### Changed

- Raise the `playwright-php/playwright` requirement to `^1.7` (#20).

### Fixed

- Require `behat/mink` `^1.11` because Mink 1.10 cannot load `PlaywrightDriver` (#20).
- `attachFile()` resolves relative paths from the PHP working directory and throws `DriverException` for missing files (#6).
- `selectOption()` preserves disabled options already selected in a multiple select (#14).
- `visit()` displays a 401 response in full Chromium when authentication fails (#13).
- On Firefox, `visit()` uses credentials from the URL even after `setRequestHeader()`. Explicit `setBasicAuth()` credentials take precedence (#17).
- `keyPress()`, `keyDown()` and `keyUp()` throw `DriverException` for key codes below 0 or above 255 (#18).

## [1.0.0] - 2025-11-08

### Added

- Run Mink sessions in a Playwright browser with `PlaywrightDriver` (#2).
