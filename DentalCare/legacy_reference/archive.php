<?php

require 'includes/db.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: patients.php');
    exit;
}

$patientId = (int)($_POST['id'] ?? 0);

$isRestore = ($_POST['mode'] ?? 'archive') === 'restore';

$returnUrl = getReturnUrl(
    $isRestore
        ? 'patients.php?v=archived'
        : 'patients.php'
);

if (!isDentist()) {
    recordActivityLog(
        $isRestore ? 'RESTORE' : 'ARCHIVE',
        'patients',
        0,
        'Failed',
        'Blocked: only the Dentist can ' .
            ($isRestore ? 'restore' : 'archive') .
            ' patients'
    );

    setFlashMessage(
        'Only the Dentist can ' .
            ($isRestore ? 'restore' : 'archive') .
            ' patients.'
    );

    header('Location: ' . $returnUrl);
    exit;
}

$patient = runQuery(
    'SELECT id,name
     FROM patients
     WHERE id=?',
    [$patientId]
)->fetch();

if ($patient) {
    // Archiving hides the patient together with all of their records;
    // nothing is deleted, so everything comes back when the patient is restored.
    $statement = getDatabaseConnection()->prepare(
        $isRestore
            ? 'UPDATE patients
               SET archived=0,archived_at=NULL
               WHERE id=?'
            : 'UPDATE patients
               SET archived=1,archived_at=NOW()
               WHERE id=?'
    );

    $statement->execute([$patientId]);

    recordActivityLog(
        $isRestore ? 'RESTORE' : 'ARCHIVE',
        'patients',
        $statement->rowCount(),
        'Success',
        ($isRestore ? 'Restored patient ' : 'Archived patient ') .
            formatPatientCode($patientId) .
            ' and their records'
    );

    setFlashMessage(
        $isRestore
            ? 'Patient restored successfully.'
            : 'Patient archived. Their records are hidden but can be restored.'
    );
}

header('Location: ' . $returnUrl);