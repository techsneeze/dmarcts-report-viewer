# Changelog

## [Unreleased]
### Added
- Regression tests covering option cookie persistence and select rendering.

### Fixed
- Hardened option select rendering to respect missing cookies and emit valid markup.
- Prevented PHP notices when reconciling option cookies, including absent POST values and removed settings.
