<?php
require 'includes/layout.php';
requireLogin();

$examinationId = (int)($_GET['id'] ?? 0);

$examinationRecord = $examinationId
    ? runQuery(
        'SELECT * FROM examinations WHERE id=?',
        [$examinationId]
    )->fetch()
    : null;

if ($examinationId && !$examinationRecord) {
    header('Location: clinical_records.php?tab=exam');
    exit;
}

$patientId = $examinationRecord
    ? (int)$examinationRecord['patient_id']
    : (int)($_GET['patient_id'] ?? 0);

$patient = runQuery(
    'SELECT * FROM patients WHERE id=?',
    [$patientId]
)->fetch();

if (!$patient) {
    header('Location: clinical_records.php?tab=exam');
    exit;
}

$returnUrl = getReturnUrl(
    $examinationId
        ? "record_view.php?t=exam&id=$examinationId"
        : 'clinical_records.php?tab=exam'
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $examinationData = [
        $_POST['exam_date'],
        $_POST['chief_complaint'],
        $_POST['findings'],
        $_POST['diagnosis'],
        $_POST['tooth_chart'] ?: '{}',
        $_POST['notes']
    ];

    if ($examinationId) {
        runQuery(
            'UPDATE examinations SET exam_date=?,chief_complaint=?,findings=?,diagnosis=?,tooth_chart=?,notes=? WHERE id=?',
            [...$examinationData, $examinationId]
        );
    } else {
        runQuery(
            'INSERT INTO examinations(exam_date,chief_complaint,findings,diagnosis,tooth_chart,notes,patient_id) VALUES(?,?,?,?,?,?,?)',
            [...$examinationData, $patientId]
        );
    }

    setFlashMessage('Examination record saved.');
    header('Location: ' . $returnUrl);
    exit;
}

renderPageHeader(
    $examinationId
        ? 'Edit Examination Record'
        : 'Add Examination Record',
    'clinical'
);

$getExaminationField = fn($fieldName) => escapeHtml(
    $examinationRecord[$fieldName] ?? ''
);

$toothChartData = json_decode(
    $examinationRecord['tooth_chart'] ?? '{}',
    true
) ?: [];
?>

<a class="back" href="<?= escapeHtml($returnUrl) ?>">← Back</a>

<p class="muted">
    Patient:
    <b><?= escapeHtml($patient['name']) ?></b>
    (<?= formatPatientCode($patientId) ?>)
</p>

<form method="post" class="card form">
    <?= createReturnUrlField($returnUrl) ?>

    <label>
        Date *
        <input
            type="date"
            name="exam_date"
            value="<?= escapeHtml($examinationRecord['exam_date'] ?? date('Y-m-d')) ?>"
            required
        >
    </label>

    <label>
        Chief Complaint
        <input
            name="chief_complaint"
            value="<?= $getExaminationField('chief_complaint') ?>"
            placeholder="e.g., Toothache, sensitivity"
        >
    </label>

    <h3>
        Tooth Chart
        <small class="muted">
            (click a tooth to cycle: Caries → Filled → Missing → Extract → Crown)
        </small>
    </h3>

    <?= renderToothChart($toothChartData, true) ?>

    <input
        type="hidden"
        name="tooth_chart"
        id="chartData"
        value="<?= escapeHtml(json_encode($toothChartData ?: new stdClass)) ?>"
    >

    <label>
        Findings
        <textarea name="findings" rows="3"><?= $getExaminationField('findings') ?></textarea>
    </label>

    <label>
        Diagnosis
        <input
            name="diagnosis"
            value="<?= $getExaminationField('diagnosis') ?>"
        >
    </label>

    <label>
        Notes
        <textarea name="notes" rows="2"><?= $getExaminationField('notes') ?></textarea>
    </label>

    <div class="actions">
        <a class="btn out" href="<?= escapeHtml($returnUrl) ?>">Cancel</a>
        <button class="btn">Save</button>
    </div>
</form>

<?php
renderPageFooter();
?>