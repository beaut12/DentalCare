<?php
require 'includes/db.php';
requireLogin();

$recordMap = [
    'history' => ['medical_history', 'clinical_records.php?tab=history'],
    'exam' => ['examinations', 'clinical_records.php?tab=exam'],
    'treatment' => ['treatments', 'clinical_records.php?tab=treatment'],
    'payment' => ['payments', 'billing.php']
];

$recordType = $_POST['t'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($recordMap[$recordType])) {
    header('Location: dashboard.php');
    exit;
}

[$tableName, $defaultUrl] = $recordMap[$recordType];

$recordId = (int)($_POST['id'] ?? 0);
$returnUrl = getReturnUrl($defaultUrl);

if (!isDentist()) {
    recordActivityLog('DELETE', $tableName, 0, 'Failed', 'Blocked: only the Dentist can delete records');
    setFlashMessage('Only the Dentist can delete records.');
    header('Location: ' . $returnUrl);
    exit;
}

if ($recordType == 'payment') {
    $paymentRecord = runQuery(
        'SELECT * FROM payments WHERE id=?',
        [$recordId]
    )->fetch();

    if ($paymentRecord) {
        runQuery(
            'UPDATE treatments SET amount_paid=GREATEST(0,amount_paid-?) WHERE id=?',
            [$paymentRecord['amount'], $paymentRecord['treatment_id']]
        );

        updateTreatmentBalance($paymentRecord['treatment_id']);
    }
}

runQuery("DELETE FROM $tableName WHERE id=?", [$recordId]);

setFlashMessage('Record deleted successfully.');

header('Location: ' . $returnUrl);