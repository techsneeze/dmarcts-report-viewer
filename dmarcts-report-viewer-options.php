<?php
declare(strict_types=1);

require_once __DIR__ . '/dmarcts-report-viewer-config.php';
require_once __DIR__ . '/dmarcts-report-viewer-common.php';
require_once __DIR__ . '/src/Template.php';
require_once __DIR__ . '/src/options-transformer.php';

configure();

$dbh = connect_db($dbtype, $dbhost, $dbport, $dbname, $dbuser, $dbpass);

$context = build_option_context($dbh, $dmarc_result, $report_list_columns);
$groups = prepare_option_groups($options, $cookie_options, $context);

echo render_template('options', array(
    'title' => 'DMARCTS Options',
    'theme' => array(
        'href' => $cookie_options['cssfile'],
        'name' => basename($cookie_options['cssfile'], '.css'),
    ),
    'groups' => $groups,
    'currentYear' => (int) date('Y'),
));
