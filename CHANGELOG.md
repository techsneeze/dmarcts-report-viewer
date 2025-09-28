# Changelog

## [Unreleased]
### Added
- Responsive filter toolbar, report list, and report detail templates rendered via shared PHP partials.
- JSON report list and report detail endpoints consumed by new ES module front-end built with Vite.
- WCAG-aligned design tokens, status badge iconography, and dark/light theme updates in `default.css` and `dusk2dawn.css`.
- Modern JavaScript codebase organised into `api`, `state`, and component modules with ESLint coverage.
- Updated README with build pipeline, design system, and development workflow documentation.

### Changed
- Replaced inline PHP string assembly with reusable templates and removed inline event handlers.
- Refreshed options page to reuse the design system and structured form rendering helpers.
- Expanded `.gitignore`, `.dockerignore`, and `.gitattributes` for Node/Vite artefacts.

### Fixed
- Tests now validate report transformers and option rendering groups to guard against regressions.
- Guarded XML formatting against null/blank payloads so report downloads and tests no longer fail when raw XML is missing.
