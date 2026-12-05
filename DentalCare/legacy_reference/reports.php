<?php
require 'includes/layout.php';
requireLogin();
global $MQ;
renderPageHeader('Reports', 'reports');

$reportType = $_GET['type'] ?? 'patients';
$startDate = $_GET['from'] ?? date('Y-m-01');
$endDate = $_GET['to'] ?? date('Y-m-d');
$searchTerm = trim($_GET['s'] ?? '');
$serviceId = (int)($_GET['sv'] ?? 0);
$serviceList = getServices('all');

$reportTitles = [
    'patients' => 'Patient List',
    'record' => 'Patient Record Report',
    'history' => 'Dental History Report',
    'exam' => 'Examination Report',
    'treatment' => 'Treatment / Daily Record',
    'payments' => 'Payments / Collection Report',
    'services' => 'Services Report'
];

if (!isset($reportTitles[$reportType])) {
    $reportType = 'patients';
}

$searchPattern = "%$searchTerm%";

// ---- small helpers used by the reports below ----
$formatReportValue = function ($value) {
    $value = trim((string)$value);
    return $value === '' ? '—' : escapeHtml($value);
};

$formatToothSummary = function ($toothChartJson) use ($formatReportValue) {
    $toothChart = json_decode((string)$toothChartJson, true) ?: [];

    if (!$toothChart) {
        return '—';
    }

    ksort($toothChart);
    $toothSummaries = [];

    foreach ($toothChart as $toothNumber => $toothCondition) {
        $toothSummaries[] = '#' . escapeHtml($toothNumber) . ' ' . escapeHtml($toothCondition);
    }

    return implode(', ', $toothSummaries);
};

$formatFlaggedConditions = function ($historyAnswersJson) use ($MQ) {
    $historyAnswers = json_decode((string)$historyAnswersJson, true) ?: [];
    $flaggedConditions = [];

    foreach ($MQ as $questionKey => $questionLabel) {
        if (($historyAnswers[$questionKey] ?? '') == 'Yes' && $questionKey != 'good_health') {
            $flaggedConditions[] = $questionLabel;
        }
    }

    return $flaggedConditions ? escapeHtml(implode(', ', $flaggedConditions)) : 'None';
};

$getGoodHealthAnswer = function ($historyAnswersJson) {
    $historyAnswers = json_decode((string)$historyAnswersJson, true) ?: [];
    return ($historyAnswers['good_health'] ?? '') == 'Yes' ? 'Yes' : 'No';
};

$renderReportTable = function (array $headers, array $reportRows, $footer = '', $emptyMessage = 'No records found for the selected period.') {
    $tableClass = count($headers) >= 10 ? 'report-table report-table-wide' : 'report-table';
    $tableOutput = '<table class="' . $tableClass . '"><thead><tr>';

    foreach ($headers as $header) {
        $tableOutput .= '<th>' . escapeHtml($header) . '</th>';
    }

    $tableOutput .= '</tr></thead><tbody>';

    foreach ($reportRows as $reportRow) {
        $tableOutput .= '<tr>';

        foreach ($reportRow as $cellIndex => $cellValue) {
            $cellLabel = $headers[$cellIndex] ?? 'Details';
            $tableOutput .= '<td data-label="' . escapeHtml($cellLabel) . '">' . $cellValue . '</td>';
        }

        $tableOutput .= '</tr>';
    }

    if (!$reportRows) {
        $tableOutput .= '<tr class="empty-row"><td colspan="' . count($headers) . '" class="muted">' . escapeHtml($emptyMessage) . '</td></tr>';
    }

    return $tableOutput . $footer . '</tbody></table>';
};
?>

<style>
/* Reports page screen layout */
.report-actions {
    display: flex;
    justify-content: flex-end;
    margin: 0 0 12px;
}

/* Filters: Generate Report at Print button magkatabi */
.filters {
    grid-template-columns: repeat(4, minmax(0, 1fr)) max-content;
}

.filters .btns {
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
    align-items: center;
    gap: 8px;
    align-self: end;
    white-space: nowrap;
}

.filters .btns .btn {
    margin: 0;
    width: auto;
}

@media (max-width: 1100px) {
    .filters { grid-template-columns: 1fr 1fr; }
    .filters .btns { grid-column: 1 / -1; }
}

.report-print-area {
    min-width: 0;
    width: 100%;
}

.report-print-area .tbl {
    min-width: 0;
    overflow-x: auto;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
}

.report-table th {
    background: #112250;
    color: #fff;
    border-bottom: 1px solid #263d70;
}

.report-table td,
.report-table th {
    overflow-wrap: anywhere;
}

.printhead {
    display: none;
}

@media print {
    /* Do not force paper orientation: the user's print dialog controls it. */
    @page {
        margin: 10mm;
    }

    html,
    body {
        width: auto !important;
        min-width: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        color: #17233d !important;
        font-size: 9pt !important;
        overflow: visible !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    aside,
    .top,
    .overlay,
    .filters,
    .report-actions,
    .flash,
    .back,
    .bar,
    .logout,
    .tg {
        display: none !important;
    }

    main {
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    main > h1 {
        display: none !important;
    }

    .printhead {
        display: flex !important;
        width: 100% !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 12px !important;
        margin: 0 0 7mm !important;
        padding: 0 0 4mm !important;
        border-bottom: 2px solid #112250 !important;
        color: #112250 !important;
        break-after: avoid-page !important;
        page-break-after: avoid !important;
    }

    .printhead-brand {
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        min-width: 0 !important;
    }

    .printhead-brand img {
        display: block !important;
        width: 42mm !important;
        max-width: 42mm !important;
        height: auto !important;
        object-fit: contain !important;
    }

    .printhead-contact,
    .printhead-title {
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        line-height: 1.25 !important;
    }

    .printhead-contact strong,
    .printhead-title strong {
        color: #112250 !important;
        font-size: 10pt !important;
    }

    .printhead-contact span,
    .printhead-title span {
        color: #3B507D !important;
        font-size: 8pt !important;
    }

    .printhead-title {
        text-align: right !important;
        flex: 1 1 auto !important;
    }

    .report-print-area,
    .report-print-area .card,
    .report-print-area .tbl {
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;
        height: auto !important;
        max-height: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        overflow: visible !important;
        background: #fff !important;
        break-inside: auto !important;
        page-break-inside: auto !important;
    }

    .report-print-area h2,
    .report-print-area h3 {
        color: #112250 !important;
        break-after: avoid-page !important;
        page-break-after: avoid !important;
    }

    .report-table {
        width: 100% !important;
        max-width: 100% !important;
        border-collapse: collapse !important;
        border-spacing: 0 !important;
        margin: 0 0 5mm !important;
        font-size: 8pt !important;
        line-height: 1.25 !important;
    }

    .report-table thead {
        display: table-header-group !important;
    }

    .report-table tr {
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }

    .report-table th,
    .report-table td {
        padding: 5px 6px !important;
        border: 1px solid #d5ddeb !important;
        color: #17233d !important;
        vertical-align: top !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        word-break: normal !important;
    }

    .report-table th {
        background: #112250 !important;
        color: #fff !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 7pt !important;
    }

    .report-table .tot td {
        background: #eef2f9 !important;
        color: #112250 !important;
        font-weight: 700 !important;
    }

    .report-table .empty-row td {
        display: table-cell !important;
        text-align: center !important;
        padding: 12px !important;
    }

    .entry {
        border: 1px solid #d5ddeb !important;
        border-radius: 6px !important;
        padding: 9px !important;
        margin: 0 0 5mm !important;
        box-shadow: none !important;
        break-inside: auto !important;
        page-break-inside: auto !important;
    }

    .entry h3 {
        margin: 0 0 7px !important;
    }

    .entry .info {
        gap: 7px 10px !important;
        margin-bottom: 8px !important;
    }

    .entry .info > div {
        min-width: 0 !important;
        overflow-wrap: anywhere !important;
    }

    .entry .info small {
        color: #3B507D !important;
        font-weight: 700 !important;
    }

    .badge,
    .chip,
    .tag {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }

    a {
        color: inherit !important;
        text-decoration: none !important;
    }
}

/* Portrait paper: keep the SAME continuous table layout as Landscape.
   Only reduce typography and cell spacing so all columns fit the portrait page. */
@media print and (orientation: portrait) {
    .report-table {
        display: table !important;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        font-size: 6.2pt !important;
        line-height: 1.2 !important;
    }

    .report-table thead {
        display: table-header-group !important;
    }

    .report-table tbody {
        display: table-row-group !important;
        width: 100% !important;
    }

    .report-table tr {
        display: table-row !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }

    .report-table th,
    .report-table td {
        display: table-cell !important;
        min-width: 0 !important;
        padding: 3px 3px !important;
        border: 1px solid #d5ddeb !important;
        vertical-align: top !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        word-break: normal !important;
        font-size: 6.2pt !important;
    }

    .report-table th {
        background: #112250 !important;
        color: #fff !important;
        font-size: 5.8pt !important;
        line-height: 1.15 !important;
    }

    .report-table tbody tr:nth-child(even):not(.tot):not(.empty-row) td {
        background: #f4f7fc !important;
    }

    .report-table tbody tr td::before {
        content: none !important;
        display: none !important;
    }

    .report-table tbody tr.tot {
        display: table-row !important;
        background: #eef2f9 !important;
    }

    .report-table tbody tr.tot td {
        background: #eef2f9 !important;
        color: #112250 !important;
        font-weight: 700 !important;
    }

    .report-table tbody tr.empty-row td {
        display: table-cell !important;
        text-align: center !important;
    }

    .printhead {
        gap: 6px !important;
        margin-bottom: 5mm !important;
        padding-bottom: 3mm !important;
    }

    .printhead-brand {
        gap: 6px !important;
    }

    .printhead-brand img {
        width: 31mm !important;
        max-width: 31mm !important;
    }

    .printhead-contact strong,
    .printhead-title strong {
        font-size: 8pt !important;
    }

    .printhead-contact span,
    .printhead-title span {
        font-size: 6.5pt !important;
    }

    .report-print-area h2,
    .report-print-area h3 {
        font-size: 9pt !important;
        margin: 3mm 0 2mm !important;
    }

    .entry {
        padding: 2.5mm !important;
        margin-bottom: 3mm !important;
    }

    .entry .info {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 5px 7px !important;
    }
}

/* Landscape paper: retain the full table layout and use the extra page width. */
@media print and (orientation: landscape) {
    .report-table {
        display: table !important;
        table-layout: auto !important;
        font-size: 7.5pt !important;
    }

    .report-table thead {
        display: table-header-group !important;
    }

    .report-table tbody {
        display: table-row-group !important;
    }

    .report-table tbody tr {
        display: table-row !important;
        margin: 0 !important;
        border: 0 !important;
    }

    .report-table tbody tr td {
        display: table-cell !important;
        padding: 4px 5px !important;
        border: 1px solid #d5ddeb !important;
        font-size: 7.5pt !important;
    }

    .report-table tbody tr td::before {
        content: none !important;
        display: none !important;
    }

    .report-table-wide {
        font-size: 6.8pt !important;
    }

    .report-table-wide th,
    .report-table-wide td {
        padding: 3px 4px !important;
        font-size: 6.8pt !important;
    }

    .entry .info {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    }
}
</style>

<form class="card filters" method="get">
    <label>
        From
        <input type="date" name="from" value="<?=escapeHtml($startDate)?>">
    </label>

    <label>
        To
        <input type="date" name="to" value="<?=escapeHtml($endDate)?>">
    </label>

    <label>
        Report Type
        <select name="type">
            <?php
            foreach ($reportTitles as $typeKey => $typeLabel) {
                echo '<option value="' . $typeKey . '" ' . ($reportType == $typeKey ? 'selected' : '') . '>' . $typeLabel . '</option>';
            }
            ?>
        </select>
    </label>

    <label>
        Search patient (Name or ID)
        <input name="s" value="<?=escapeHtml($searchTerm)?>" placeholder="Name or Patient ID">
    </label>

    <span class="btns">
        <button class="btn">Generate Report</button>
        <button class="btn out" type="button" onclick="window.print()">Print / Save as PDF</button>
    </span>
</form>

<div class="printhead">
    <div class="printhead-brand">
        <img src="assets/logo.png" alt="Mendoza Dental Clinic">
        <div class="printhead-contact">
            <strong><?=escapeHtml(CLINIC)?></strong>
            <span><?=escapeHtml(CLINIC_PHONE)?></span>
        </div>
    </div>
    <div class="printhead-title">
        <strong><?=escapeHtml($reportTitles[$reportType])?></strong>
        <span><?=escapeHtml($startDate)?> to <?=escapeHtml($endDate)?></span>
    </div>
</div>

<div class="report-print-area" data-report-type="<?=escapeHtml($reportType)?>">
<div class="card tbl">
<?php
if ($reportType == 'patients') {
    $reportRows = [];
    $totalTreatments = 0;
    $totalOutstandingBalance = 0;

    // Filter patients using their registration date.
    $patientRecords = runQuery(
        'SELECT p.*,
            TIMESTAMPDIFF(YEAR,p.birthday,CURDATE()) age,
            DATE(p.created_at) reg,
            (SELECT MAX(t.treatment_date) FROM treatments t WHERE t.patient_id=p.id) lv,
            (SELECT COUNT(*) FROM treatments t WHERE t.patient_id=p.id) tc,
            (SELECT IFNULL(SUM(t.balance),0) FROM treatments t WHERE t.patient_id=p.id) bal
        FROM patients p
        WHERE DATE(p.created_at) BETWEEN ? AND ?
        AND CONCAT(p.name,\' \',\'P\',LPAD(p.id,3,\'0\')) LIKE ?
        ORDER BY p.id',
        [$startDate, $endDate, $searchPattern]
    )->fetchAll();

    foreach ($patientRecords as $patientRecord) {
        $totalTreatments += (int)$patientRecord['tc'];
        $totalOutstandingBalance += (float)$patientRecord['bal'];

        $reportRows[] = [
            formatPatientCode($patientRecord['id']),
            escapeHtml($patientRecord['name']),
            $formatReportValue($patientRecord['age']),
            $formatReportValue($patientRecord['sex']),
            $formatReportValue($patientRecord['civil_status']),
            $formatReportValue($patientRecord['occupation']),
            $formatReportValue($patientRecord['address']),
            $formatReportValue($patientRecord['contact']),
            $formatReportValue($patientRecord['referred_by']),
            $formatReportValue($patientRecord['reg']),
            $formatReportValue($patientRecord['lv']),
            (int)$patientRecord['tc'],
            formatMoney($patientRecord['bal'])
        ];
    }

    echo $renderReportTable(
        ['Patient ID', 'Name', 'Age', 'Sex', 'Civil Status', 'Occupation', 'Address', 'Contact', 'Referred By', 'Registered', 'Last Visit', 'Treatments', 'Balance'],
        $reportRows,
        '<tr class="tot"><td colspan="11">Total patients (' . count($reportRows) . ')</td><td>' . $totalTreatments . '</td><td>' . formatMoney($totalOutstandingBalance) . '</td></tr>',
        'No patients found for the selected registration period.'
    );

} elseif ($reportType == 'record') {
    $patientRecordCount = 0;

    
foreach (
    runQuery(
        'SELECT p.*,TIMESTAMPDIFF(YEAR,p.birthday,CURDATE()) age
        FROM patients p
        WHERE p.name LIKE ?
        ORDER BY p.name',
        [$searchPattern]
    )->fetchAll() as $patientRecord
) {
    $patientId = (int)$patientRecord['id'];

    $recordQueryParameters = [
        $patientId,
        $startDate,
        $endDate
    ];

    $medicalHistoryRecords = runQuery(
        'SELECT *
        FROM medical_history
        WHERE patient_id=? AND record_date BETWEEN ? AND ?
        ORDER BY record_date',
        $recordQueryParameters
    )->fetchAll();

    $examinationRecords = runQuery(
        'SELECT *
        FROM examinations
        WHERE patient_id=? AND exam_date BETWEEN ? AND ?
        ORDER BY exam_date',
        $recordQueryParameters
    )->fetchAll();

    $treatmentRecords = runQuery(
        'SELECT *
        FROM treatments
        WHERE patient_id=? AND treatment_date BETWEEN ? AND ?
        ORDER BY treatment_date,id',
        $recordQueryParameters
    )->fetchAll();

    $paymentRecords = runQuery(
        'SELECT y.*,t.services
        FROM payments y
        JOIN treatments t ON t.id=y.treatment_id
        WHERE y.patient_id=? AND y.payment_date BETWEEN ? AND ?
        ORDER BY y.payment_date,y.id',
        $recordQueryParameters
    )->fetchAll();

    if (
        !$medicalHistoryRecords &&
        !$examinationRecords &&
        !$treatmentRecords &&
        !$paymentRecords
    ) {
        continue;
    }

        $patientRecordCount++;

        echo '<div class="entry"><h3>' . escapeHtml($patientRecord['name']) . ' <span class="chip">' . formatPatientCode($patientId) . '</span></h3><div class="info">'
            . '<div><small>Birthday / Age</small>' . $formatReportValue($patientRecord['birthday']) . ' / ' . $formatReportValue($patientRecord['age']) . '</div><div><small>Sex</small>' . $formatReportValue($patientRecord['sex']) . '</div><div><small>Civil Status</small>' . $formatReportValue($patientRecord['civil_status']) . '</div>'
            . '<div><small>Occupation</small>' . $formatReportValue($patientRecord['occupation']) . '</div><div><small>Contact</small>' . $formatReportValue($patientRecord['contact']) . '</div><div><small>Referred By</small>' . $formatReportValue($patientRecord['referred_by']) . '</div>'
            . '<div class="w2"><small>Address</small>' . $formatReportValue($patientRecord['address']) . '</div></div>';

        echo '<h3>Dental History</h3>';

        $reportRows = [];

        foreach ($medicalHistoryRecords as $historyRecord) {
            $reportRows[] = [
                escapeHtml($historyRecord['record_date']),
                $getGoodHealthAnswer($historyRecord['answers']),
                $formatFlaggedConditions($historyRecord['answers']),
                $formatReportValue($historyRecord['allergy_others']),
                $formatReportValue($historyRecord['physician_reason']),
                $formatReportValue($historyRecord['previous_extraction']),
                $historyRecord['consent'] ? 'Signed' : 'Not signed',
                $formatReportValue($historyRecord['notes'])
            ];
        }

        echo $renderReportTable(
            ['Date', 'Good Health', 'Flagged Conditions', 'Other Allergies', 'Treated By Physician For', 'Previous Extraction', 'Consent', 'Notes'],
            $reportRows,
            '',
            'No dental history in this period.'
        );

        echo '<h3>Examination Records</h3>';

        $reportRows = [];

        foreach ($examinationRecords as $examinationRecord) {
            $reportRows[] = [
                escapeHtml($examinationRecord['exam_date']),
                $formatReportValue($examinationRecord['chief_complaint']),
                $examinationRecord['findings'] !== null && trim($examinationRecord['findings']) !== '' ? nl2br(escapeHtml($examinationRecord['findings'])) : '—',
                $formatReportValue($examinationRecord['diagnosis']),
                $formatToothSummary($examinationRecord['tooth_chart']),
                $formatReportValue($examinationRecord['notes'])
            ];
        }

        echo $renderReportTable(
            ['Date', 'Chief Complaint', 'Findings', 'Diagnosis', 'Tooth Chart', 'Notes'],
            $reportRows,
            '',
            'No examinations in this period.'
        );

        echo '<h3>Treatment Records</h3>';

        $reportRows = [];
        $totalValueOfWork = 0;
        $totalPaid = 0;
        $totalBalance = 0;

        foreach ($treatmentRecords as $treatmentRecord) {
            $totalValueOfWork += (float)$treatmentRecord['value_of_work'];
            $totalPaid += (float)$treatmentRecord['amount_paid'];
            $totalBalance += (float)$treatmentRecord['balance'];

            $reportRows[] = [
                escapeHtml($treatmentRecord['treatment_date']),
                $formatReportValue($treatmentRecord['tooth_no']),
                escapeHtml($treatmentRecord['services']),
                $formatReportValue($treatmentRecord['dentist']),
                formatMoney($treatmentRecord['value_of_work']),
                formatMoney($treatmentRecord['amount_paid']),
                formatMoney($treatmentRecord['balance']),
                getPaymentStatusBadge($treatmentRecord['value_of_work'], $treatmentRecord['amount_paid'], $treatmentRecord['balance'])
            ];
        }

        echo $renderReportTable(
            ['Date', 'Tooth #', 'Services', 'Dentist', 'Value', 'Paid', 'Balance', 'Status'],
            $reportRows,
            $treatmentRecords ? '<tr class="tot"><td colspan="4">Totals (' . count($treatmentRecords) . ' records)</td><td>' . formatMoney($totalValueOfWork) . '</td><td>' . formatMoney($totalPaid) . '</td><td>' . formatMoney($totalBalance) . '</td><td></td></tr>' : '',
            'No treatments in this period.'
        );

        echo '<h3>Payment History</h3>';

        $reportRows = [];
        $totalPaymentAmount = 0;

        foreach ($paymentRecords as $paymentRecord) {
            $totalPaymentAmount += (float)$paymentRecord['amount'];

            $reportRows[] = [
                escapeHtml($paymentRecord['payment_date']),
                escapeHtml($paymentRecord['services']),
                escapeHtml($paymentRecord['method']),
                $formatReportValue($paymentRecord['notes']),
                formatMoney($paymentRecord['amount'])
            ];
        }

        echo $renderReportTable(
            ['Date', 'Treatment', 'Method', 'Notes', 'Amount'],
            $reportRows,
            $paymentRecords ? '<tr class="tot"><td colspan="4">Total payments</td><td>' . formatMoney($totalPaymentAmount) . '</td></tr>' : '',
            'No payments in this period.'
        );

        echo '</div>';
    }

    if (!$patientRecordCount) {
        echo '<p class="muted">No patient records found for the selected period.</p>';
    }

} elseif ($reportType == 'history') {
    $reportRows = [];

    
foreach (
    runQuery(
        'SELECT m.*,p.name
        FROM medical_history m
        JOIN patients p ON p.id=m.patient_id
        WHERE m.record_date BETWEEN ? AND ? AND p.name LIKE ?
        ORDER BY m.record_date,m.id',
        [$startDate, $endDate, $searchPattern]
    )->fetchAll() as $historyRecord
) {
    $reportRows[] = [
        escapeHtml($historyRecord['record_date']),
        escapeHtml($historyRecord['name']),
        $getGoodHealthAnswer($historyRecord['answers']),
        $formatFlaggedConditions($historyRecord['answers']),
        $formatReportValue($historyRecord['allergy_others']),
        $formatReportValue($historyRecord['physician_reason']),
        $formatReportValue($historyRecord['previous_extraction']),
        $historyRecord['consent'] ? 'Signed' : 'Not signed',
        $formatReportValue($historyRecord['notes'])
    ];
}

    echo $renderReportTable(
        ['Date', 'Patient', 'Good Health', 'Flagged Conditions', 'Other Allergies', 'Treated By Physician For', 'Previous Extraction', 'Consent', 'Notes'],
        $reportRows,
        '<tr class="tot"><td colspan="9">Total records (' . count($reportRows) . ')</td></tr>'
    );

} elseif ($reportType == 'exam') {
    $reportRows = [];

    
foreach (
    runQuery(
        'SELECT e.*,p.name
        FROM examinations e
        JOIN patients p ON p.id=e.patient_id
        WHERE e.exam_date BETWEEN ? AND ? AND p.name LIKE ?
        ORDER BY e.exam_date,e.id',
        [$startDate, $endDate, $searchPattern]
    )->fetchAll() as $examinationRecord
) {
    $reportRows[] = [
        escapeHtml($examinationRecord['exam_date']),
        escapeHtml($examinationRecord['name']),
        $formatReportValue($examinationRecord['chief_complaint']),
        $examinationRecord['findings'] !== null &&
        trim($examinationRecord['findings']) !== ''
            ? nl2br(escapeHtml($examinationRecord['findings']))
            : '—',
        $formatReportValue($examinationRecord['diagnosis']),
        $formatToothSummary($examinationRecord['tooth_chart']),
        $formatReportValue($examinationRecord['notes'])
    ];
}

    echo $renderReportTable(
        ['Date', 'Patient', 'Chief Complaint', 'Findings', 'Diagnosis', 'Tooth Chart', 'Notes'],
        $reportRows,
        '<tr class="tot"><td colspan="7">Total examinations (' . count($reportRows) . ')</td></tr>'
    );

} elseif ($reportType == 'treatment') {
    $treatmentRecords = runQuery(
        'SELECT t.*,p.name
        FROM treatments t
        JOIN patients p ON p.id=t.patient_id
        WHERE t.treatment_date BETWEEN ? AND ?
        AND p.name LIKE ?
        AND (?=0 OR EXISTS(
            SELECT 1 FROM treatment_services x
            WHERE x.treatment_id=t.id AND x.service_id=?
        ))
        ORDER BY t.treatment_date,t.id',
        [$startDate, $endDate, $searchPattern, $serviceId, $serviceId]
    )->fetchAll();

    $reportRows = [];

    foreach ($treatmentRecords as $treatmentRecord) {
        $reportRows[] = [
            escapeHtml($treatmentRecord['treatment_date']),
            escapeHtml($treatmentRecord['name']),
            $formatReportValue($treatmentRecord['tooth_no']),
            escapeHtml($treatmentRecord['services']),
            $formatReportValue($treatmentRecord['dentist']),
            formatMoney($treatmentRecord['value_of_work']),
            formatMoney($treatmentRecord['amount_paid']),
            formatMoney($treatmentRecord['balance']),
            getPaymentStatusBadge($treatmentRecord['value_of_work'], $treatmentRecord['amount_paid'], $treatmentRecord['balance'])
        ];
    }

    echo $renderReportTable(
        ['Date', 'Patient', 'Tooth #', 'Services', 'Dentist', 'Value', 'Paid', 'Balance', 'Status'],
        $reportRows,
        '<tr class="tot"><td colspan="5">Totals (' . count($treatmentRecords) . ' records)</td><td>' . formatMoney(array_sum(array_column($treatmentRecords, 'value_of_work'))) . '</td><td>' . formatMoney(array_sum(array_column($treatmentRecords, 'amount_paid'))) . '</td><td>' . formatMoney(array_sum(array_column($treatmentRecords, 'balance'))) . '</td><td></td></tr>'
    );

} elseif ($reportType == 'payments') {
    $reportRows = [];
    $totalCollected = 0;
    $collectionByMethod = [];

    
foreach (
    runQuery(
        'SELECT y.*,p.name,t.services
        FROM payments y
        JOIN patients p ON p.id=y.patient_id
        JOIN treatments t ON t.id=y.treatment_id
        WHERE y.payment_date BETWEEN ? AND ? AND p.name LIKE ?
        ORDER BY y.payment_date,y.id',
        [$startDate, $endDate, $searchPattern]
    )->fetchAll() as $paymentRecord
) {
    $totalCollected += (float)$paymentRecord['amount'];

    $collectionByMethod[$paymentRecord['method']] =
        ($collectionByMethod[$paymentRecord['method']] ?? 0) +
        (float)$paymentRecord['amount'];

    $reportRows[] = [
        escapeHtml($paymentRecord['payment_date']),
        escapeHtml($paymentRecord['name']),
        escapeHtml($paymentRecord['services']),
        escapeHtml($paymentRecord['method']),
        $formatReportValue($paymentRecord['notes']),
        formatMoney($paymentRecord['amount'])
    ];
}

    echo $renderReportTable(
        ['Date', 'Patient', 'Treatment', 'Method', 'Notes', 'Amount'],
        $reportRows,
        '<tr class="tot"><td colspan="5">Total collected (' . count($reportRows) . ' payments)</td><td>' . formatMoney($totalCollected) . '</td></tr>'
    );

    if ($collectionByMethod) {
        $reportRows = [];

        foreach ($collectionByMethod as $paymentMethod => $methodTotal) {
            $reportRows[] = [
                escapeHtml($paymentMethod),
                formatMoney($methodTotal)
            ];
        }

        echo '<h3>Collection by Payment Method</h3>' . $renderReportTable(['Method', 'Amount'], $reportRows);
    }

} elseif ($reportType == 'services') {
    $reportRows = [];
    $totalServicesAvailed = 0;
    $totalBilledAmount = 0;

    
foreach (
    runQuery(
        'SELECT s.name,COUNT(ts.id) c,IFNULL(SUM(ts.fee),0) rev
        FROM services s
        LEFT JOIN (
            treatment_services ts
            JOIN treatments t ON t.id=ts.treatment_id
                AND t.treatment_date BETWEEN ? AND ?
            JOIN patients p ON p.id=t.patient_id
                AND p.name LIKE ?
        ) ON ts.service_id=s.id
        GROUP BY s.id,s.name
        ORDER BY s.sort_order,s.id',
        [$startDate, $endDate, $searchPattern]
    )->fetchAll() as $serviceRecord
) {
    $totalServicesAvailed += $serviceRecord['c'];
    $totalBilledAmount += $serviceRecord['rev'];

    $reportRows[] = [
        escapeHtml($serviceRecord['name']),
        (int)$serviceRecord['c'],
        formatMoney($serviceRecord['rev'])
    ];
}

    echo $renderReportTable(
        ['Service', 'Times Availed', 'Total Billed'],
        $reportRows,
        '<tr class="tot"><td data-label="Service">Total</td><td data-label="Times Availed">' . (int)$totalServicesAvailed . '</td><td data-label="Total Billed">' . formatMoney($totalBilledAmount) . '</td></tr>'
    );
}
?>
</div>
</div>

<?php
renderPageFooter();
?>