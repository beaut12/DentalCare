<?php

require 'includes/layout.php';
requireLogin();

global $MQ;

$historyId = (int)($_GET['id'] ?? 0);

$historyRecord = $historyId
    ? runQuery(
        'SELECT * FROM medical_history WHERE id=?',
        [$historyId]
    )->fetch()
    : null;

if ($historyId && !$historyRecord) {
    header('Location: clinical_records.php?tab=history');
    exit;
}

$patientId = $historyRecord
    ? (int)$historyRecord['patient_id']
    : (int)($_GET['patient_id'] ?? 0);

$patient = runQuery(
    'SELECT * FROM patients WHERE id=?',
    [$patientId]
)->fetch();

if (!$patient) {
    header('Location: clinical_records.php?tab=history');
    exit;
}

$returnUrl = getReturnUrl(
    $historyId
        ? "record_view.php?t=history&id=$historyId"
        : 'clinical_records.php?tab=history'
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $historyAnswers = [];

    foreach ($MQ as $questionKey => $questionLabel) {
        $historyAnswers[$questionKey] =
            ($_POST[$questionKey] ?? '') == 'Yes' ? 'Yes' : 'No';
    }

    $historyData = [
        $_POST['record_date'],
        json_encode($historyAnswers),
        $_POST['allergy_others'],
        $_POST['physician_reason'],
        $_POST['previous_extraction'],
        $_POST['notes'],
        isset($_POST['consent']) ? 1 : 0
    ];

    if ($historyId) {
        runQuery(
            'UPDATE medical_history SET record_date=?,answers=?,allergy_others=?,physician_reason=?,previous_extraction=?,notes=?,consent=? WHERE id=?',
            [...$historyData, $historyId]
        );
    } else {
        runQuery(
            'INSERT INTO medical_history(record_date,answers,allergy_others,physician_reason,previous_extraction,notes,consent,patient_id) VALUES(?,?,?,?,?,?,?,?)',
            [...$historyData, $patientId]
        );
    }

    setFlashMessage('Dental history saved.');

    header('Location: ' . $returnUrl);
    exit;
}

renderPageHeader(
    $historyId ? 'Edit Dental History' : 'Add Dental History',
    'clinical'
);

$historyAnswers = json_decode(
    $historyRecord['answers'] ?? '[]',
    true
) ?: [];

$getHistoryField = fn($fieldName) =>
    escapeHtml($historyRecord[$fieldName] ?? '');

?>

<a class="back" href="<?=escapeHtml($returnUrl)?>">← Back</a>

<p class="muted">
    Patient: <b><?=escapeHtml($patient['name'])?></b>
    (<?=formatPatientCode($patientId)?>)
</p>

<form method="post" class="card form">
    <?=createReturnUrlField($returnUrl)?>

    <label>
        Date *
        <input
            type="date"
            name="record_date"
            value="<?=escapeHtml($historyRecord['record_date'] ?? date('Y-m-d'))?>"
            required
        >
    </label>

    <h3>Medical History (please check)</h3>

    <table class="yn">
        <?php
        foreach ($MQ as $questionKey => $questionLabel) {
            $isYes = ($historyAnswers[$questionKey] ?? 'No') == 'Yes';

            echo '<tr><td>' . escapeHtml($questionLabel) .
                '</td><td><label><input type="radio" name="' . $questionKey .
                '" value="Yes" ' . ($isYes ? 'checked' : '') .
                '> Yes</label></td><td><label><input type="radio" name="' .
                $questionKey . '" value="No" ' . ($isYes ? '' : 'checked') .
                '> No</label></td></tr>';
        }
        ?>
    </table>

    <div class="cols">
    <label>
        Other allergies (indicate)
        <input name="allergy_others" value="<?=$getHistoryField('allergy_others')?>">
    </label>

    <label>
        If treated by physician, for what?
        <input name="physician_reason" value="<?=$getHistoryField('physician_reason')?>">
    </label>

    <label>
        Previous extraction
        <input name="previous_extraction" value="<?=$getHistoryField('previous_extraction')?>">
    </label>

    <label class="w2">
        Notes
        <textarea name="notes" rows="3"><?=$getHistoryField('notes')?></textarea>
    </label>
</div>

<label class="chk">
    <input type="checkbox" name="consent" <?=!empty($historyRecord['consent']) ? 'checked' : ''?>>
    The patient/guardian consents to the recommended operations and/or treatments necessary to restore oral and dental health, releases the doctor from liability for any result, and agrees to pay for all services rendered.
</label>

<div class="actions">
    <a class="btn out" href="<?=escapeHtml($returnUrl)?>">Cancel</a>
    <button class="btn">Save</button>
</div>
</form>

<?php
renderPageFooter();