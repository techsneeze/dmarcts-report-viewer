<?php
declare(strict_types=1);


require_once __DIR__ . '/dmarcts-report-viewer-config.php';
require_once __DIR__ . '/dmarcts-report-viewer-common.php';
require_once __DIR__ . '/src/transformers.php';

header('Content-Type: application/json');

try {
    configure();

    $filters = array(
        'domain' => filter_input(INPUT_GET, 'd', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '',
        'organisation' => filter_input(INPUT_GET, 'o', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '',
        'period' => filter_input(INPUT_GET, 'p', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '',
        'dmarc' => filter_input(INPUT_GET, 'dmarc', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '',
        'status' => filter_input(INPUT_GET, 'rptstat', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '',
    );

    $dbh = connect_db($dbtype, $dbhost, $dbport, $dbname, $dbuser, $dbpass);

    $where = build_report_where_clause($dbh, $filters);

    $sql = <<<SQL
        SELECT
          report.*,
          rcount,
          dkim_align_min,
          spf_align_min,
          dkim_result_min,
          spf_result_min,
          dmarc_result_min,
          dmarc_result_max
        FROM report
        LEFT JOIN (
            SELECT
                SUM(rcount) AS rcount,
                serial,
                MIN(CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 2 ELSE 1 END) AS dkim_align_min,
                MIN(CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 2 ELSE 1 END) AS spf_align_min,
                MIN(CASE WHEN dkimresult = 'fail' THEN 0 WHEN dkimresult = 'pass' THEN 2 ELSE 1 END) AS dkim_result_min,
                MIN(CASE WHEN spfresult = 'fail' THEN 0 WHEN spfresult = 'pass' THEN 2 ELSE 1 END) AS spf_result_min,
                MIN((CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 1 ELSE 3 END)
                    + (CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 1 ELSE 3 END)) AS dmarc_result_min,
                MAX((CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 1 ELSE 3 END)
                    + (CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 1 ELSE 3 END)) AS dmarc_result_max
            FROM rptrecord
            GROUP BY serial
        ) AS rptrecord ON report.serial = rptrecord.serial
        {$where}
        ORDER BY {$cookie_options['sort_column']} {$cookie_options['sort'] ? 'ASC' : 'DESC'}
    SQL;

    $stmt = $dbh->query($sql);

    $reports = array();
    $totalMessages = 0;
    if ($stmt) {
        foreach ($stmt as $row) {
            $reports[] = transform_report_row($row);
            $totalMessages += (int) ($row['rcount'] ?? 0);
        }
    }

    echo json_encode(array(
        'filters' => $filters,
        'reports' => $reports,
        'summary' => array(
            'count' => count($reports),
            'messages' => $totalMessages,
        ),
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(array(
        'error' => true,
        'message' => $exception->getMessage(),
    ));
}

function build_report_where_clause(\PDO $dbh, array $filters): string
{
    global $dmarc_result;

    $clauses = array();

    if ($filters['dmarc'] && $filters['dmarc'] !== 'all') {
        switch ($filters['dmarc']) {
            case 'DMARC_FAIL':
                $clauses[] = "dmarc_result_min = 0 AND dmarc_result_max = 0";
                break;
            case 'DMARC_PASS_AND_FAIL':
                $clauses[] = "dmarc_result_min = 0 AND (dmarc_result_max = 1 OR dmarc_result_max = 2)";
                break;
            case 'DMARC_OTHER_CONDITION':
                $clauses[] = "dmarc_result_min >= 3 AND dmarc_result_max >= 3";
                break;
            case 'DMARC_PASS':
                $clauses[] = "(dmarc_result_min = 1 OR dmarc_result_min = 2) AND (dmarc_result_max <= 2)";
                break;
        }
    }

    if ($filters['status'] && $filters['status'] !== 'all' && isset($dmarc_result[$filters['status']])) {
        $clauses[] = $dmarc_result[$filters['status']]['status_sql_where'];
    }

    if ($filters['domain'] && $filters['domain'] !== 'all') {
        $clauses[] = sprintf("domain = %s", quote($dbh, $filters['domain']));
    }

    if ($filters['organisation'] && $filters['organisation'] !== 'all') {
        $clauses[] = sprintf("org = %s", quote($dbh, $filters['organisation']));
    }

    if ($filters['period'] && $filters['period'] !== 'all') {
        $year = (int) substr($filters['period'], 0, 4);
        $month = (int) substr($filters['period'], 5, 2);
        $clauses[] = sprintf(
            "((extract(year from mindate) = %d AND extract(month from mindate) = %d) OR (extract(year from maxdate) = %d AND extract(month from maxdate) = %d))",
            $year,
            $month,
            $year,
            $month
        );
    }

    if (!$clauses) {
        return '';
    }

    return 'WHERE ' . implode(' AND ', $clauses);
}

function quote(\PDO $dbh, string $value): string
{
    return $dbh->quote($value);
}
