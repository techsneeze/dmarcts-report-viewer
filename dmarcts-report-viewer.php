<?php
declare(strict_types=1);

require_once __DIR__ . '/dmarcts-report-viewer-config.php';
require_once __DIR__ . '/dmarcts-report-viewer-common.php';
require_once __DIR__ . '/src/Template.php';
require_once __DIR__ . '/src/transformers.php';

configure();

setcookie('dmarcts-options-tmp', '', time() - 3600, '/');

$dbh = connect_db($dbtype, $dbhost, $dbport, $dbname, $dbuser, $dbpass);

$domains = fetch_distinct_values($dbh, 'report', 'domain');
$orgs = fetch_distinct_values($dbh, 'report', 'org');
$periods = fetch_distinct_periods($dbh);

$theme = array(
    'href' => $cookie_options['cssfile'],
    'name' => basename($cookie_options['cssfile'], '.css'),
);

$filters = array(
    'domains' => $domains,
    'organisations' => $orgs,
    'periods' => $periods,
    'dmarc' => build_dmarc_filter_options($dmarc_result),
    'statuses' => build_report_status_options($dmarc_result),
);

$initialState = array(
    'filters' => array(
        'domain' => $cookie_options['Domain'] ?? 'all',
        'organisation' => $cookie_options['Organisation'] ?? 'all',
        'period' => resolve_initial_period($cookie_options['Period'] ?? 1, $periods),
        'dmarc' => $cookie_options['DMARC'] ?? 'all',
        'status' => $cookie_options['ReportStatus'] ?? 'all',
    ),
    'options' => array(
        'hostLookup' => (bool) ($cookie_options['HostLookup'] ?? 1),
        'matchOnly' => (bool) ($cookie_options['dmarc_results_matching_only'] ?? 0),
        'reportListHeight' => (int) ($cookie_options['report_list_height_percent'] ?? 60),
        'sortColumn' => $cookie_options['sort_column'] ?? 'maxdate',
        'sortDirection' => $cookie_options['sort'] ? 'asc' : 'desc',
    ),
    'legend' => build_status_legend($dmarc_result),
);

$page = render_template('layout', array(
    'title' => 'DMARC Report Viewer',
    'theme' => $theme,
    'filters' => $filters,
    'initialState' => $initialState,
    'currentYear' => (int) date('Y'),
));

echo $page;
