<?php
declare(strict_types=1);

error_reporting(E_ALL);
set_error_handler(
    function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }
);

require_once __DIR__ . '/../dmarcts-report-viewer-common.php';
require_once __DIR__ . '/../src/transformers.php';
require_once __DIR__ . '/../src/options-transformer.php';

ob_start();

function build_test_options(): array
{
    return array(
        'appearance_heading' => array(
            'option_type' => 'heading',
            'option_label' => 'Appearance',
            'option_values' => '',
            'option_value' => '',
            'option_description' => ''
        ),
        'cssfile' => array(
            'option_type' => 'select',
            'option_label' => 'Default css file',
            'option_values' => '$cssfiles',
            'option_value' => 'default.css',
            'option_description' => 'Test select'
        ),
        'date_format' => array(
            'option_type' => 'text',
            'option_label' => 'Date Format',
            'option_values' => '',
            'option_value' => 'Y-m-d',
            'option_description' => 'Test text option'
        )
    );
}

function reset_state(): void
{
    global $cookie_options;

    $cookie_options = array();
    $_COOKIE = array();
    $_POST = array();
    $_SERVER['REQUEST_METHOD'] = 'GET';
    if (function_exists('header_remove')) {
        header_remove();
    }
}

function with_temporary_options(array $override, callable $callback): void
{
    global $options;

    $original_options = $options;
    $options = $override;

    try {
        $callback();
    } finally {
        $options = $original_options;
    }
}

function assert_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . '\nExpected: ' . var_export($expected, true) . '\nActual: ' . var_export($actual, true));
    }
}

function assert_true($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$tests = array(
    'configure_initializes_defaults' => function (): void {
        with_temporary_options(build_test_options(), function (): void {
            global $cookie_options, $cookie_name;

            reset_state();
            configure();

            assert_same('default.css', $cookie_options['cssfile'], 'CSS option should default when no cookie is present.');
            assert_same('Y-m-d', $cookie_options['date_format'], 'Date format option should default when no cookie is present.');

            $stored = json_decode($_COOKIE[$cookie_name], true);
            assert_same($cookie_options, $stored, 'Cookie should mirror initialized defaults.');
        });
    },
    'transform_report_row_formats_values' => function (): void {
        global $cookie_options;
        $cookie_options['date_format'] = 'Y-m-d';

        $row = array(
            'serial' => 1,
            'domain' => 'example.com',
            'org' => 'Acme',
            'reportid' => '123',
            'rcount' => 42,
            'mindate' => '2024-01-01 00:00:00',
            'maxdate' => '2024-01-02 00:00:00',
            'dkim_align_min' => 0,
            'spf_align_min' => 0,
            'dkim_result_min' => 0,
            'spf_result_min' => 0,
            'dmarc_result_min' => 0,
            'dmarc_result_max' => 0,
        );

        $result = transform_report_row($row);
        assert_same('2024-01-01', $result['startDate'], 'Start date should be formatted.');
        assert_same(42, $result['messageCount'], 'Message count should cast to int.');
    },
    'prepare_option_groups_creates_sections' => function (): void {
        $context = array(
            'cssfiles' => array('default.css' => 'default.css'),
            'domains' => array('all' => '[all]'),
            'orgs' => array('all' => '[all]'),
            'dmarc_result_select' => array('all' => '[all]'),
            'report_status_select' => array('all' => '[all]'),
            'report_list_columns' => array('mindate' => 'Start Date'),
        );

        $groups = prepare_option_groups(build_test_options(), array('cssfile' => 'default.css', 'date_format' => 'Y-m-d'), $context);
        assert_true(count($groups) === 1, 'Expected a single group from test options.');
        assert_true(count($groups[0]['fields']) === 2, 'Group should contain two fields.');
        assert_same('default.css', $groups[0]['fields'][0]['value'], 'Select field should default.');
    },
    'format_report_xml_handles_edge_cases' => function (): void {
        $invalidXml = '<root>';
        $validXml = '<root><child>value</child></root>';

        assert_same('', format_report_xml(null), 'Null XML should return an empty string.');
        assert_same('', format_report_xml('   '), 'Whitespace-only XML should return an empty string.');
        assert_same($invalidXml, format_report_xml($invalidXml), 'Invalid XML should be returned unchanged.');

        $pretty = format_report_xml($validXml);
        assert_true(strpos($pretty, "\n") !== false, 'Valid XML should be pretty printed.');
    }
);

foreach ($tests as $name => $test) {
    $test();
    echo ".";
}

echo "\nAll tests passed.\n";
