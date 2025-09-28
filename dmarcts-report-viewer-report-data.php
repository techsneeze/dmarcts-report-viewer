<?php
declare(strict_types=1);

require_once __DIR__ . '/dmarcts-report-viewer-config.php';
require_once __DIR__ . '/dmarcts-report-viewer-common.php';
require_once __DIR__ . '/src/transformers.php';

header('Content-Type: application/json');

try {
    configure();

    $serial = filter_input(INPUT_GET, 'report', FILTER_VALIDATE_INT);
    if (!$serial) {
        throw new InvalidArgumentException('A valid report identifier is required.');
    }

    $hostLookup = filter_input(INPUT_GET, 'hostlookup', FILTER_VALIDATE_INT);
    $hostLookup = $hostLookup === null ? (int) ($cookie_options['HostLookup'] ?? 1) : $hostLookup;
    $hostLookup = (bool) $hostLookup;

    $dmarcSelect = filter_input(INPUT_GET, 'dmarc', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'all';

    $dbh = connect_db($dbtype, $dbhost, $dbport, $dbname, $dbuser, $dbpass);

        $reportStmt = $dbh->prepare(<<<SQL
        SELECT
            report.*,
            agg.rcount,
            agg.dkim_align_min,
            agg.spf_align_min,
            agg.dkim_result_min,
            agg.spf_result_min,
            agg.dmarc_result_min,
            agg.dmarc_result_max
        FROM report
        LEFT JOIN (
            SELECT
                SUM(rcount) AS rcount,
                serial,
                MIN(CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 2 ELSE 1 END) AS dkim_align_min,
                MIN(CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 2 ELSE 1 END) AS spf_align_min,
                MIN(CASE WHEN dkimresult = 'fail' THEN 0 WHEN dkimresult = 'pass' THEN 2 ELSE 1 END) AS dkim_result_min,
                MIN(CASE WHEN spfresult = 'fail' THEN 0 WHEN spfresult = 'pass' THEN 2 ELSE 1 END) AS spf_result_min,
                MIN((CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 1 ELSE 3 END) + (CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 1 ELSE 3 END)) AS dmarc_result_min,
                MAX((CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 1 ELSE 3 END) + (CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 1 ELSE 3 END)) AS dmarc_result_max
            FROM rptrecord
            GROUP BY serial
        ) AS agg ON report.serial = agg.serial
        WHERE report.serial = :serial
    SQL);
    $reportStmt->bindValue(':serial', $serial, \PDO::PARAM_INT);
    $reportStmt->execute();
    $reportRow = $reportStmt->fetch(PDO::FETCH_ASSOC);

    if (!$reportRow) {
        http_response_code(404);
        echo json_encode(array('error' => true, 'message' => 'Report not found.'));
        exit;
    }

    $report = transform_report_row($reportRow);
    $report['description'] = sprintf(
        'Report from %s for %s',
        $reportRow['org'],
        $reportRow['domain']
    );
    $report['policy'] = array(
        'adkim' => $reportRow['policy_adkim'],
        'aspf' => $reportRow['policy_aspf'],
        'p' => $reportRow['policy_p'],
        'sp' => $reportRow['policy_sp'],
        'pct' => $reportRow['policy_pct'],
    );
    $rawXml = (string) ($reportRow['raw_xml'] ?? '');
    $report['rawXml'] = $rawXml;
    $report['prettyXml'] = format_report_xml($rawXml);

    $dmarcWhere = build_record_where_clause($dmarcSelect);

    $records = fetch_report_records($dbh, $serial, $dmarcWhere, $hostLookup);

    echo json_encode(array(
        'report' => $report,
        'records' => $records,
        'options' => array(
            'hostLookup' => $hostLookup,
        ),
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(array(
        'error' => true,
        'message' => $exception->getMessage(),
    ));
}

function build_record_where_clause(string $dmarcSelect): ?string
{
    switch ($dmarcSelect) {
        case 'DMARC_PASS':
            return "(rptrecord.dkimresult='pass' AND rptrecord.spfresult='pass')";
        case 'DMARC_PASS_AND_FAIL':
            return "(rptrecord.dkimresult='fail' OR rptrecord.spfresult='fail')";
        case 'DMARC_FAIL':
            return "(rptrecord.dkimresult='fail' AND rptrecord.spfresult='fail')";
        case 'DMARC_OTHER_CONDITION':
            return "NOT ((rptrecord.dkimresult='pass' AND rptrecord.spfresult='pass') OR (rptrecord.dkimresult='fail' OR rptrecord.spfresult='fail') OR (rptrecord.dkimresult='fail' AND rptrecord.spfresult='fail'))";
        default:
            return null;
    }
}

function fetch_report_records(\PDO $dbh, int $serial, ?string $dmarcWhere, bool $hostLookup): array
{
    global $dbtype;

    $whereClause = $dmarcWhere ? ' AND ' . $dmarcWhere : '';

    $sql = <<<SQL
        SELECT
            rptrecord.*,
            (CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 1 ELSE 3 END)
            + (CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 1 ELSE 3 END) AS dmarc_result_min,
            (CASE WHEN dkim_align = 'fail' THEN 0 WHEN dkim_align = 'pass' THEN 1 ELSE 3 END)
            + (CASE WHEN spf_align = 'fail' THEN 0 WHEN spf_align = 'pass' THEN 1 ELSE 3 END) AS dmarc_result_max
        FROM rptrecord
        WHERE serial = :serial{$whereClause}
        ORDER BY ip ASC
    SQL;

    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':serial', $serial, \PDO::PARAM_INT);
    $stmt->execute();

    $records = array();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['ip']) {
            $ip = long2ip((int) $row['ip']);
        } elseif (!empty($row['ip6'])) {
            $ip6 = $row['ip6'];
            if ($dbtype === 'pgsql') {
                $ip6 = stream_get_contents($ip6);
            }
            $ip = inet_ntop($ip6);
        } else {
            $ip = '-';
        }

        $row = array_map('html_escape', $row);
        $dmarcMeta = get_dmarc_result($row);
        $records[] = transform_record_row(
            $row,
            $hostLookup,
            $ip,
            array(
                'result' => $dmarcMeta['result'],
                'color' => $dmarcMeta['color'],
            )
        );
    }

    return $records;
}
