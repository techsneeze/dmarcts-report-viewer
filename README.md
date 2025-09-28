# dmarcts-report-viewer

A refreshed PHP + JavaScript dashboard for exploring parsed DMARC aggregate reports. The viewer consumes the database populated by [John Levine's `rddmarc` script](http://www.taugh.com/rddmarc/) or the [`dmarcts-report-parser`](https://github.com/techsneeze/dmarcts-report-parser) pipeline and renders responsive, accessible insights into DMARC, SPF, and DKIM activity.

## Feature highlights

* Responsive layout that adapts filters, tables, and report details across desktop, tablet, and mobile breakpoints.
* Reusable PHP templates with semantic markup and WCAG-compliant colour tokens shared across light and dusk themes.
* Accessible status badges with iconography and text for DMARC/SPF outcomes—colour is no longer the only signal.
* Filter toolbar with structured form controls that update report lists without inline JavaScript.
* JSON endpoints exposed for the report list and report detail panes, consumed by modern ES modules built with Vite.
* Preferences panel for appearance and default filters rendered via reusable components.
* Keyboard-accessible report list rows that expose their selection state via `aria-selected` without breaking table semantics.

## Requirements

* PHP 8.0+
* MySQL or PostgreSQL populated by `rddmarc` or `dmarcts-report-parser`
* PHP extensions: `pdo`, `pdo_mysql`/`pdo_pgsql`, `json`
* Node.js ≥ 18 for the front-end toolchain (Vite + ESLint)

## Installation

```bash
git clone https://github.com/techsneeze/dmarcts-report-viewer.git
cd dmarcts-report-viewer
```

Copy and configure the PHP settings:

```bash
cp dmarcts-report-viewer-config.php.sample dmarcts-report-viewer-config.php
```

Update database credentials, default theme, and initial sort options inside `dmarcts-report-viewer-config.php`.

## Building the front-end

The UI is bundled with [Vite](https://vitejs.dev/). Install dependencies and generate the production assets:

```bash
npm install
npm run build
```

During development you can run `npm run dev` and proxy requests through your preferred PHP server.

### Linting and tests

```bash
npm run lint    # ESLint for the ES modules
php tests/run.php
```

The PHP test harness covers option rendering utilities and cookie persistence.

## Usage

Point your web server at the project directory and browse to `dmarcts-report-viewer.php`. The viewer exposes:

1. **Filter toolbar** – select DMARC result, report status, month, domain, and reporting organisation. The toolbar wraps on narrow screens and updates the list via async fetch calls.
2. **Report list** – sortable table summarising aggregate reports. Status badges combine icons and text for pass/warn/fail outcomes.
3. **Report detail** – drill-down table for the selected report with DKIM/SPF alignment, disposition, and an optional raw XML view.
4. **Preferences** – adjust theme, default filters, and list behaviour through `dmarcts-report-viewer-options.php`.

## Design system

Both `default.css` and `dusk2dawn.css` define shared tokens:

* Colour palette with accessible contrast pairings for surface, text, accent, success, warning, and error states.
* Spacing and radius scales (`--space-*`, `--radius-*`).
* Status badge modifiers (`status-badge--green`, `--red`, etc.) used by the bundled JavaScript.

Additional component styling lives in `frontend/src/main.css` and is bundled into `dist/assets/main.css` by Vite.

## Development workflow

1. Update PHP or JS as needed.
2. Run formatters/linters: `npm run lint` and `php -l <file>` as desired.
3. Execute the PHP test harness via `php tests/run.php`.
4. Rebuild the front-end bundle with `npm run build`.

Commit your changes and open a pull request summarising user-facing updates. The refreshed architecture avoids inline event handlers, favours modules, and makes it easier to evolve the UI.
