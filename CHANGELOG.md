# CHANGELOG

## [Unreleased]

### Added
- `executablePath` launch option (#10)
- `channel` launch option (#9)
- `connectOptions` to connect to a running browser (`wsEndpoint`: Playwright browser server, `cdpEndpoint`: CDP)

### Fixed
- `selectOption()` on a multiple select keeps a pre-selected disabled option instead of timing out
- `visit()` shows the 401 page instead of failing with `net::ERR_INVALID_AUTH_CREDENTIALS` on full Chromium (`channel`, `executablePath` or headed) (#13)
- `keyPress()`, `keyDown()` and `keyUp()` reject a key code outside 0 to 255 with a `DriverException` instead of passing it to `chr()`
- `visit()` of a URL with credentials (`http://user:password@host/`) authenticates on Firefox when a request header or basic auth is set
