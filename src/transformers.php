<?php
declare(strict_types=1);

/**
 * Fetch a distinct list of values from a table column.
 */
function fetch_distinct_values(\PDO $dbh, string $table, string $column): array
{
    $sql = sprintf(
        "SELECT DISTINCT %1$s FROM %2$s WHERE %1$s IS NOT NULL AND %1$s <> '' ORDER BY %1$s",
        $column,
        $table
    );

    $stmt = $dbh->query($sql);
    if (!$stmt) {
        return array();
    }

    $values = array();
    foreach ($stmt as $row) {
        $values[] = $row[$column];
    }

    return $values;
}

function fetch_distinct_periods(\PDO $dbh): array
{
    $sql = <<<SQL
        SELECT DISTINCT
            EXTRACT(YEAR FROM mindate) AS year,
            EXTRACT(MONTH FROM mindate) AS month
        FROM report
        UNION
        SELECT DISTINCT
            EXTRACT(YEAR FROM maxdate) AS year,
            EXTRACT(MONTH FROM maxdate) AS month
        FROM report
        ORDER BY year DESC, month DESC
    SQL;

    $stmt = $dbh->query($sql);
    if (!$stmt) {
        return array();
    }

    $periods = array();
    foreach ($stmt as $row) {
        $periods[] = sprintf("%'.04d-%'.02d", (int) $row['year'], (int) $row['month']);
    }

    return $periods;
}

function build_dmarc_filter_options(array $dmarcResult): array
{
    $options = array(
        array('value' => 'all', 'label' => '[all]'),
    );

    foreach ($dmarcResult as $value => $meta) {
        $options[] = array(
            'value' => $value,
            'label' => $meta['text'],
            'color' => $meta['color'],
        );
    }

    return $options;
}

function build_report_status_options(array $dmarcResult): array
{
    $options = array(
        array('value' => 'all', 'label' => '[all]'),
    );

    foreach ($dmarcResult as $value => $meta) {
        $options[] = array(
            'value' => $value,
            'label' => $meta['status_text'],
            'color' => $meta['color'],
        );
    }

    return $options;
}

function resolve_initial_period(int $periodPreference, array $periods): string
{
    if ($periodPreference === 1 && isset($periods[0])) {
        return $periods[0];
    }

    return 'all';
}

function build_status_legend(array $dmarcResult): array
{
    $legend = array();
    foreach ($dmarcResult as $value => $meta) {
        $legend[] = array(
            'value' => $value,
            'label' => $meta['text'],
            'status' => $meta['status_text'],
            'color' => $meta['color'],
        );
    }

    return $legend;
}

function transform_report_row(array $row): array
{
    global $cookie_options;

    $dmarc = get_dmarc_result($row);
    $status = get_report_status($row);

    return array(
        'serial' => (int) $row['serial'],
        'domain' => $row['domain'],
        'organisation' => $row['org'],
        'reportId' => $row['reportid'],
        'messageCount' => (int) ($row['rcount'] ?? 0),
        'startDate' => format_date($row['mindate'], $cookie_options['date_format']),
        'endDate' => format_date($row['maxdate'], $cookie_options['date_format']),
        'dmarc' => array(
            'result' => $dmarc['result'],
            'color' => $dmarc['color'],
            'status' => $dmarc['status_text'] ?? $dmarc['result'],
        ),
        'status' => array(
            'result' => $status['status_text'],
            'color' => $status['color'],
        ),
        'statusSortKey' => $status['status_sort_key'],
    );
}

function transform_record_row(array $row, bool $hostLookup, string $ip, array $dmarcMeta): array
{
    return array(
        'id' => (int) $row['id'],
        'ip' => $ip,
        'hostname' => ($hostLookup && array_key_exists('host', $row)) ? $row['host'] : null,
        'messageCount' => (int) $row['rcount'],
        'disposition' => $row['disposition'],
        'reason' => $row['reason'],
        'dkim' => array(
            'domain' => $row['dkimdomain'],
            'result' => $row['dkimresult'],
            'alignment' => $row['dkim_align'],
        ),
        'spf' => array(
            'domain' => $row['spfdomain'],
            'result' => $row['spfresult'],
            'alignment' => $row['spf_align'],
        ),
        'dmarc' => $dmarcMeta,
    );
}

function format_report_xml(?string $xml): string
{
    if ($xml === null) {
        return '';
    }

    $contents = trim($xml);
    if ($contents === '') {
        return '';
    }

    $document = new DOMDocument('1.0');
    $document->preserveWhiteSpace = false;
    $document->formatOutput = true;

    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadXML($contents);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    if (!$loaded || $errors) {
        return $xml;
    }

    $formatted = $document->saveXML();

    return $formatted === false ? $xml : $formatted;
}
