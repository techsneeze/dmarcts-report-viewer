<?php
declare(strict_types=1);

function build_option_context(\PDO $dbh, array $dmarcResult, array $reportListColumns): array
{
    $cssfiles = array();
    $dir = dirname(__DIR__);
    foreach (scandir($dir) as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'css') {
            $cssfiles[$file] = $file;
        }
    }

    $domains = array('all' => '[all]');
    $domainQuery = $dbh->query('SELECT DISTINCT domain FROM report ORDER BY domain');
    if ($domainQuery) {
        foreach ($domainQuery as $row) {
            $domains[$row['domain']] = $row['domain'];
        }
    }

    $orgs = array('all' => '[all]');
    $orgQuery = $dbh->query('SELECT DISTINCT org FROM report ORDER BY org');
    if ($orgQuery) {
        foreach ($orgQuery as $row) {
            $orgs[$row['org']] = $row['org'];
        }
    }

    $dmarcSelect = array('all' => '[all]');
    foreach ($dmarcResult as $key => $value) {
        $dmarcSelect[$key] = $value['text'];
    }

    $reportStatusSelect = array('all' => '[all]');
    foreach ($dmarcResult as $key => $value) {
        $reportStatusSelect[$key] = $value['status_text'];
    }

    return array(
        'cssfiles' => $cssfiles,
        'domains' => $domains,
        'orgs' => $orgs,
        'dmarc_result_select' => $dmarcSelect,
        'report_status_select' => $reportStatusSelect,
        'report_list_columns' => $reportListColumns,
    );
}

function prepare_option_groups(array $options, array $cookieOptions, array $context): array
{
    $groups = array();
    $currentGroup = null;

    foreach ($options as $name => $definition) {
        switch ($definition['option_type']) {
            case 'heading':
                if ($currentGroup) {
                    $groups[] = $currentGroup;
                }
                $currentGroup = array(
                    'title' => $definition['option_label'],
                    'description' => $definition['option_description'],
                    'fields' => array(),
                );
                break;
            case 'text':
            case 'number':
            case 'select':
            case 'radio':
            case 'checkbox':
                if (!$currentGroup) {
                    $currentGroup = array(
                        'title' => '',
                        'description' => '',
                        'fields' => array(),
                    );
                }
                $currentGroup['fields'][] = transform_field($name, $definition, $cookieOptions, $context);
                break;
        }
    }

    if ($currentGroup) {
        $groups[] = $currentGroup;
    }

    return $groups;
}

function transform_field(string $name, array $definition, array $cookieOptions, array $context): array
{
    $type = $definition['option_type'];
    $value = $cookieOptions[$name] ?? $definition['option_value'];
    $choices = array();

    if ($type === 'select') {
        $choices = resolve_select_choices($definition['option_values'], $context);
    } elseif ($type === 'radio' || $type === 'checkbox') {
        $choices = resolve_choice_pairs($definition['option_values']);
    }

    return array(
        'name' => $name,
        'label' => $definition['option_label'],
        'type' => $type,
        'description' => $definition['option_description'],
        'value' => $value,
        'choices' => $choices,
        'attributes' => $definition['option_values'] ?? array(),
    );
}

function resolve_select_choices($selector, array $context): array
{
    if (!is_string($selector)) {
        return array();
    }
    $key = ltrim($selector, '$');
    return $context[$key] ?? array();
}

function resolve_choice_pairs(array $values): array
{
    $choices = array();
    for ($i = 0; $i < count($values); $i += 2) {
        $value = $values[$i] ?? '';
        $label = $values[$i + 1] ?? '';
        $choices[] = array('value' => $value, 'label' => $label);
    }
    return $choices;
}
