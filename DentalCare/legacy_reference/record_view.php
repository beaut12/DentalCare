<?php
require 'includes/layout.php';

requireLogin();

global $MQ;

$recordType = $_GET['t'] ?? '';
$recordId = (int)($_GET['id'] ?? 0);

$recordConfig = [
    'history' => ['medical_history', 'Dental History', 'history_form.php'],
    'exam' => ['examinations', 'Examination Record', 'exam_form.php'],
    'treatment' => ['treatments', 'Treatment Record', 'treatment_form.php']
];

if (!isset($recordConfig[$recordType])) {
    header('Location: dashboard.php');
    exit;
}

[$tableName, $pageTitle, $formPage] = $recordConfig[$recordType];

$recordData = runQuery(
    "SELECT x.*, p.name pname
    FROM $tableName x
    JOIN patients p ON p.id = x.patient_id
    WHERE x.id = ?",
    [$recordId]
)->fetch();

if (!$recordData) {
    header("Location: clinical_records.php?tab=$recordType");
    exit;
}

renderPageHeader($pageTitle, 'clinical');

$recordListUrl = "clinical_records.php?pid=" . (int)$recordData['patient_id'] . "&tab=" . $recordType;
$returnUrl = getCurrentUrl();
?>

<a class="back" href="<?=$recordListUrl?>">← Back to <?=escapeHtml($recordConfig[$recordType][1])?> list</a>

<div class="card prof">
    <div>
        <h2><?=escapeHtml($recordData['pname'])?></h2>
        <span class="muted">
            <?=formatPatientCode($recordData['patient_id'])?> ·
            <?=escapeHtml($recordData['record_date'] ?? $recordData['exam_date'] ?? $recordData['treatment_date'])?>
        </span>
    </div>

    <div class="btns">
        <a class="btn out" href="patient_view.php?id=<?=$recordData['patient_id']?>">Patient Profile</a><?php
        if ($recordType == 'treatment') {
            echo '<a class="btn out" href="billing_view.php?id=' . $recordId . '">Billing</a>';
        }
        ?>
    </div>
</div>

<div class="card">
    <?php
    if ($recordType == 'history') {
        $historyAnswers = json_decode($recordData['answers'], true) ?: [];

        echo '<h3>Medical History</h3><table class="yn">';

        foreach ($MQ as $questionKey => $questionLabel) {
            echo '<tr><td>' . escapeHtml($questionLabel) . '</td><td>' .
                (($historyAnswers[$questionKey] ?? 'No') == 'Yes'
                    ? '<span class="badge un">Yes</span>'
                    : '<span class="badge">No</span>') .
                '</td></tr>';
        }

        echo '</table><div class="info">';

        $additionalHistoryFields = [
            'allergy_others' => 'Other allergies',
            'physician_reason' => 'Treated for',
            'previous_extraction' => 'Previous extraction',
            'notes' => 'Notes'
        ];

        foreach ($additionalHistoryFields as $fieldName => $fieldLabel) {
            echo '<div><small>' . $fieldLabel . '</small>' .
                (escapeHtml($recordData[$fieldName]) ?: '—') .
                '</div>';
        }

        echo '<div><small>Consent</small>' .
            ($recordData['consent'] ? '<span class="tag">Signed</span>' : 'Not signed') .
            '</div></div>';

    } elseif ($recordType == 'exam') {
        echo '<div class="info">
            <div><small>Chief complaint</small>' . (escapeHtml($recordData['chief_complaint']) ?: '—') . '</div>
            <div><small>Diagnosis</small>' . (escapeHtml($recordData['diagnosis']) ?: '—') . '</div>
            <div><small>Notes</small>' . (escapeHtml($recordData['notes']) ?: '—') . '</div>
        </div>
        <h3>Findings</h3>
        <p>' . nl2br(escapeHtml($recordData['findings'])) . '</p>
        <h3>Tooth Chart</h3>' .
        renderToothChart(json_decode($recordData['tooth_chart'], true) ?: []);

    } else {
        echo '<div class="info">
            <div><small>Tooth #</small>' . (escapeHtml($recordData['tooth_no']) ?: '—') . '</div>
            <div class="w2"><small>Services Rendered</small>' . escapeHtml($recordData['services']) . '</div>
            <div><small>Dentist</small>' . escapeHtml($recordData['dentist']) . '</div>
            <div><small>Value of Work</small>' . formatMoney($recordData['value_of_work']) . '</div>
            <div><small>Amount Paid</small>' . formatMoney($recordData['amount_paid']) . '</div>
            <div><small>Balance</small><b>' . formatMoney($recordData['balance']) . '</b> ' .
            getPaymentStatusBadge($recordData['value_of_work'], $recordData['amount_paid'], $recordData['balance']) .
            '</div>
            <div><small>Patient signature</small>' .
            ($recordData['signed'] ? '✔ Signed' : 'Not signed') .
            '</div>
        </div>';
    }
    ?>
</div>

<?php
renderPageFooter();
?>