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
require_once __DIR__ . '/../dmarcts-report-viewer-options.php';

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
            'option_values' => '\$cssfiles',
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
    'configure_hydrates_and_prunes' => function (): void {
        with_temporary_options(build_test_options(), function (): void {
            global $cookie_options, $cookie_name;

            reset_state();
            $_COOKIE[$cookie_name] = json_encode(array(
                'cssfile' => 'alt.css',
                'ghost_option' => 'value'
            ));

            configure();

            assert_same('alt.css', $cookie_options['cssfile'], 'Existing cookie value should be preserved.');
            assert_same('Y-m-d', $cookie_options['date_format'], 'Missing option should be hydrated with default.');
            assert_true(!array_key_exists('ghost_option', $cookie_options), 'Removed option should be pruned from cookie state.');
        });
    },
    'configure_handles_missing_post_fields' => function (): void {
        with_temporary_options(build_test_options(), function (): void {
            global $cookie_options, $cookie_name;

            reset_state();
            $_COOKIE[$cookie_name] = json_encode(array(
                'cssfile' => 'default.css',
                'date_format' => 'Y-m-d'
            ));

            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = array('cssfile' => 'alt.css');

            configure();

            assert_same('alt.css', $cookie_options['cssfile'], 'Posted value should be stored.');
            assert_same('Y-m-d', $cookie_options['date_format'], 'Missing POST values should revert to the configured default.');

            $stored = json_decode($_COOKIE[$cookie_name], true);
            assert_same($cookie_options, $stored, 'Cookie payload should reflect reconciled options.');
        });
    },
    'create_select_marks_selected_and_closes' => function (): void {
        with_temporary_options(build_test_options(), function (): void {
            global $options, $cookie_options, $html;

            $choices = array(
                'default.css' => 'Default',
                'alt.css' => 'Alt'
            );
            $option_definition = $options['cssfile'];

            // Default selection when nothing stored in cookie
            reset_state();
            $cookie_options = array();
            $html = array();
            create_select('cssfile', $choices, $option_definition);
            $output = implode("\n", $html);

            assert_true(strpos($output, "<option value='default.css' selected>") !== false, 'Default option should be selected when cookie missing.');
            assert_true(strpos($output, "onchange='change_stylesheet();'") !== false, 'CSS select should keep stylesheet hook.');
            assert_true(strpos($output, '</select>') !== false, 'Select markup should close the element.');

            // Stored selection honours cookie value
            reset_state();
            $cookie_options = array('cssfile' => 'alt.css');
            $html = array();
            create_select('cssfile', $choices, $option_definition);
            $output = implode("\n", $html);

            assert_true(strpos($output, "<option value='alt.css' selected>") !== false, 'Stored cookie value should be selected.');
        });
    }
);

$failures = false;
foreach ($tests as $name => $test) {
    try {
        $test();
        echo "[PASS] $name\n";
    } catch (Throwable $throwable) {
        $failures = true;
        echo "[FAIL] $name: " . $throwable->getMessage() . "\n";
    }
}

if ($failures) {
    ob_end_flush();
    exit(1);
}

echo "All tests passed\n";
ob_end_flush();
