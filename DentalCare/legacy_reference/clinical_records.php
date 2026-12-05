<?php
require 'includes/layout.php';
requireLogin();

global $MQ;

/*
 * Clinical Records
 * - No patient selected: list of patients to open.
 * - Patient selected: profile header, tabs (Overview, Dental History,
 *   Examination Records, Treatment Records) and a record timeline.
 */

$patientId = (int)($_GET['pid'] ?? 0);
$tab = $_GET['tab'] ?? 'overview';

$tabLabels = [
    'overview' => 'Overview',
    'history' => 'Dental History',
    'exam' => 'Examination Records',
    'treatment' => 'Treatment Records'
];

if (!isset($tabLabels[$tab])) {
    $tab = 'overview';
}

$formatDate = fn($date) => $date ? date('M d, Y', strtotime($date)) : '—';

/* ---------------------------------------------------------------
   PATIENT LIST (no patient selected)
---------------------------------------------------------------- */
if (!$patientId) {
    renderPageHeader('Clinical Records', 'clinical');

    $searchTerm = trim($_GET['s'] ?? '');
    $searchPattern = "%$searchTerm%";
    $currentPage = max(1, (int)($_GET['p'] ?? 1));
    $recordsPerPage = 30;

    $whereCondition = 'WHERE archived=0 AND (name LIKE ? OR contact LIKE ? OR CONCAT("P",LPAD(id,3,"0")) LIKE ?)';
    $queryParameters = [$searchPattern, $searchPattern, $searchPattern];

    $totalPatients = (int)runQuery(
        "SELECT COUNT(*) FROM patients $whereCondition",
        $queryParameters
    )->fetchColumn();

    $patientRows = runQuery(
        "SELECT p.id,p.name,p.sex,
            TIMESTAMPDIFF(YEAR,p.birthday,CURDATE()) age,
            (SELECT COUNT(*) FROM medical_history WHERE patient_id=p.id) hc,
            (SELECT COUNT(*) FROM examinations WHERE patient_id=p.id) ec,
            (SELECT COUNT(*) FROM treatments WHERE patient_id=p.id) tc,
            (SELECT MAX(record_date) FROM medical_history WHERE patient_id=p.id) hl,
            (SELECT MAX(exam_date) FROM examinations WHERE patient_id=p.id) el,
            (SELECT MAX(treatment_date) FROM treatments WHERE patient_id=p.id) tl
         FROM patients p
         $whereCondition
         ORDER BY p.id ASC
         LIMIT $recordsPerPage
         OFFSET " . (($currentPage - 1) * $recordsPerPage),
        $queryParameters
    )->fetchAll();

    $pagerLinks = '';

    for ($pageNumber = 1; $pageNumber <= max(1, ceil($totalPatients / $recordsPerPage)); $pageNumber++) {
        $pagerLinks .= '<a class="pg ' . ($pageNumber == $currentPage ? 'on' : '') .
            '" href="?s=' . urlencode($searchTerm) . '&p=' . $pageNumber . '">' . $pageNumber . '</a> ';
    }

    ?>

    <style>
    /* ===== Clinical Records: patient cards ===== */
    .cl-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }

    .cl-card {
        display: flex;
        flex-direction: column;
        gap: 14px;
        padding: 22px;
        background: #fff;
        border: 1px solid transparent;
        border-radius: 18px;
        box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
        transition: border-color .15s, box-shadow .15s;
    }
    .cl-card:hover {
        border-color: #3B507D;
        box-shadow: 0 6px 20px rgba(17, 34, 80, .12);
    }

    .cl-top {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .cl-av {
        flex: none;
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #E7E2CE;
        color: #112250;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        font-weight: 700;
    }
    .cl-name {
        font-weight: 700;
        font-size: 15px;
        line-height: 1.3;
        color: #112250;
    }
    .cl-sub {
        margin-top: 2px;
        font-size: 13px;
        font-weight: 600;
        color: #3B507D;
    }

    .cl-stats {
        display: grid;
        grid-template-columns: 1fr 1.4fr;
        gap: 10px;
    }
    .cl-stats div {
        background: #F5F4F0;
        border-radius: 12px;
        padding: 10px 12px;
        min-width: 0;
    }
    .cl-stats span {
        display: block;
        font-size: 11px;
        letter-spacing: .08em;
        text-transform: uppercase;
        font-weight: 700;
        color: #5E5A4F;
    }
    .cl-stats b {
        display: block;
        margin-top: 4px;
        font-size: 22px;
        color: #112250;
    }
    .cl-stats .date b {
        font-size: 15px;
        margin-top: 8px;
        font-weight: 600;
        color: #1C2540;
    }

    .cl-open {
        display: block;
        text-align: center;
        padding: 10px;
        border-radius: 9px;
        background: #112250;
        border: 1px solid #112250;
        color: #fff;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }
    .cl-open:hover {
        background: #1B3170;
    }

    .cl-empty {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
        padding: 28px;
        color: #6E6A5F;
    }
    .cl-pager {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 18px;
        color: #5E5A4F;
        font-size: 13px;
    }
    </style>

    <div class="bar">
        <form class="search">
            <input name="s" value="<?=escapeHtml($searchTerm)?>" placeholder="Search patient by name, ID, or contact number...">
            <button class="btn">Search</button>
        </form>
    </div>

        <div style="display:flex; justify-content:flex-end; margin:-2px 0 14px;">
        <span><?=$pagerLinks?></span>
    </div>

    <?php if ($patientRows): ?>
        <div class="cl-grid">
            <?php foreach ($patientRows as $row):
                $recordCount = (int)$row['hc'] + (int)$row['ec'] + (int)$row['tc'];
                $lastRecord = max(array_filter([$row['hl'], $row['el'], $row['tl']]) ?: [null]);

                $rowParts = preg_split('/\s+/', trim($row['name']));
                $rowInitials = strtoupper(
                    mb_substr($rowParts[0], 0, 1) .
                    (count($rowParts) > 1 ? mb_substr(end($rowParts), 0, 1) : '')
                );

                $subParts = [formatPatientCode($row['id'])];
                if ($row['age'] !== null && $row['age'] !== '') $subParts[] = $row['age'];
                if (trim((string)$row['sex']) !== '') $subParts[] = $row['sex'];
            ?>
                <div class="cl-card">
                    <div class="cl-top">
                        <span class="cl-av"><?=escapeHtml($rowInitials)?></span>
                        <div>
                            <div class="cl-name"><?=escapeHtml($row['name'])?></div>
                            <div class="cl-sub"><?=escapeHtml(implode(' · ', $subParts))?></div>
                        </div>
                    </div>

                    <div class="cl-stats">
                        <div><span>Records</span><b><?=$recordCount?></b></div>
                        <div class="date"><span>Last record</span><b><?=$formatDate($lastRecord)?></b></div>
                    </div>

                    <a class="cl-open" href="clinical_records.php?pid=<?=(int)$row['id']?>">Open Records</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="cl-empty">No patients found.</div>
    <?php endif; ?>

    <div class="cl-pager">
        <span>Showing <?=count($patientRows)?> of <?=$totalPatients?></span>

        <span><?=$pagerLinks?></span>
    </div>

    <?php
    renderPageFooter();
    exit;
}

/* PATIENT CLINICAL RECORDS */
$patient = runQuery(
    'SELECT *,TIMESTAMPDIFF(YEAR,birthday,CURDATE()) age
     FROM patients
     WHERE id=? AND archived=0',
    [$patientId]
)->fetch();

if (!$patient) {
    setFlashMessage('That patient was not found or has been archived.');
    header('Location: clinical_records.php');
    exit;
}

renderPageHeader('Clinical Records', 'clinical');
?>
<style>
/* =====================================================
   MENDOZA DENTAL CLINIC - CLINICAL RECORDS UI
   Minimal navy, cream and white design
   Styles are scoped to this page's existing components.
===================================================== */
:root {
    --clinical-navy: #172D5C;
    --clinical-blue: #304B80;
    --clinical-cream: #EEEAD9;
    --clinical-page: #F5F4F0;
    --clinical-border: #E8E2D6;
    --clinical-muted: #858585;
}

.crumbs {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin: 8px 0 20px;
    color: #777;
    font-size: 13px;
}
.crumbs a {
    color: var(--clinical-blue);
    text-decoration: none;
}
.crumbs a:hover {
    text-decoration: underline;
}
.crumbs b {
    color: var(--clinical-navy);
}

.cr-head {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px 25px !important;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid var(--clinical-border);
    border-radius: 18px !important;
    box-shadow: 0 3px 13px rgba(23,45,92,.055);
}
.cr-av {
    display: flex;
    flex: 0 0 68px;
    align-items: center;
    justify-content: center;
    width: 68px !important;
    height: 68px !important;
    border-radius: 50% !important;
    background: var(--clinical-navy) !important;
    color: #fff !important;
    font-size: 23px !important;
    font-weight: 700;
}
.cr-id {
    flex: 1;
    min-width: 0;
}
.cr-id h2 {
    margin: 0 0 9px;
    color: var(--clinical-navy);
    font-size: 23px;
    font-weight: 750;
    line-height: 1.25;
}
.cr-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    color: #777;
    font-size: 13px;
}
.cr-meta .chip {
    padding: 5px 12px;
    border-radius: 18px;
    background: var(--clinical-cream);
    color: var(--clinical-navy);
    font-weight: 600;
}
.cr-act {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
}
.cr-act .btn {
    padding: 10px 18px;
    border-radius: 9px;
    font-weight: 600;
    transition: background .18s ease, color .18s ease, border-color .18s ease;
}
.cr-act .btn.out {
    border: 1px solid var(--clinical-blue);
    background: #fff;
    color: var(--clinical-navy);
}
.cr-act .btn.out:hover {
    background: var(--clinical-navy);
    color: #fff;
}

.cr-add {
    position: relative;
}
.cr-add summary {
    cursor: pointer;
    list-style: none;
}
.cr-add summary::-webkit-details-marker {
    display: none;
}
.cr-menu {
    position: absolute;
    z-index: 30;
    top: calc(100% + 8px);
    right: 0;
    min-width: 190px;
    padding: 7px;
    border: 1px solid var(--clinical-border);
    border-radius: 11px;
    background: #fff;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
}
.cr-menu a {
    display: block;
    padding: 10px 12px;
    border-radius: 7px;
    color: var(--clinical-navy);
    font-size: 13px;
    text-decoration: none;
}
.cr-menu a:hover {
    background: #F5F2E9;
}

.med-alert {
    margin: 0 0 19px;
    padding: 15px 19px !important;
    border: 1px solid #F0C4C0 !important;
    border-left: 5px solid #C94F49 !important;
    border-radius: 13px !important;
    background: #FFF0EF !important;
    color: #A3322D;
    font-size: 13px;
    line-height: 1.7;
}
.med-alert-title {
    margin-bottom: 2px;
    font-size: 14px;
    font-weight: 750;
}
.med-alert small {
    margin-left: 7px;
    font-size: 11px;
    font-weight: 400;
}
.med-alert.ok {
    border-color: #C9E5D0 !important;
    border-left-color: #4B9B69 !important;
    background: #EDF7F0 !important;
    color: #287348;
}

.med-alert.info {
    border-color: #ECD9A6 !important;
    border-left-color: #D4A72C !important;
    background: #FFF8E6 !important;
    color: #6B5520;
}

.tabs {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 7px 0 20px;
    overflow-x: auto;
    border-bottom: 1px solid #DED9CC;
}
.tabs .tab {
    padding: 12px 17px;
    border-bottom: 3px solid transparent;
    color: #777;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
    transition: color .18s ease, background .18s ease;
}
.tabs .tab:hover {
    color: var(--clinical-navy);
    background: #F0EDE4;
}
.tabs .tab.on {
    border-bottom-color: var(--clinical-navy);
    color: var(--clinical-navy);
    font-weight: 750;
}

.cr-cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 22px;
}
.cr-cards > .card {
    min-width: 0;
    padding: 19px 20px !important;
    border: 1px solid var(--clinical-border);
    border-radius: 16px !important;
    background: #fff;
    box-shadow: 0 3px 12px rgba(23,45,92,.055);
    transition: box-shadow .18s ease, transform .18s ease;
}
.cr-cards > .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 17px rgba(23,45,92,.09);
}
.cr-cards .bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 12px;
}
.cr-cards h3 {
    margin: 0;
    color: var(--clinical-navy);
    font-size: 16px;
    font-weight: 750;
}
.cr-cards small {
    display: block;
    margin-bottom: 7px;
    color: #929292;
    font-size: 12px;
}
.cr-cards .sm {
    padding: 5px 11px;
    border: 1px solid #C9D1DF;
    border-radius: 8px;
    background: #fff;
    color: var(--clinical-blue);
    font-size: 11px;
    text-decoration: none;
    white-space: nowrap;
    transition: .18s ease;
}
.cr-cards .sm:hover {
    border-color: var(--clinical-navy);
    background: var(--clinical-navy);
    color: #fff;
}
.cr-cards .kv {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 9px 0;
    border-bottom: 1px solid #EEEAE1;
    font-size: 13px;
}
.cr-cards .kv:last-child {
    border-bottom: 0;
}
.cr-cards .kv span {
    flex: 1;
    color: #858585;
}
.cr-cards .kv b {
    max-width: 65%;
    color: var(--clinical-navy);
    font-weight: 650;
    text-align: right;
    overflow-wrap: anywhere;
}

.tbl {
    padding: 19px 20px !important;
    overflow-x: auto;
    border: 1px solid var(--clinical-border);
    border-radius: 16px !important;
    background: #fff;
    box-shadow: 0 3px 12px rgba(23,45,92,.055);
}
.tbl .bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 13px;
}
.tbl h3 {
    margin: 0;
    color: var(--clinical-navy);
    font-size: 17px;
    font-weight: 750;
}
.tbl table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12px;
}
.tbl th {
    padding: 11px 13px;
    background: #F1EEE5;
    color: var(--clinical-navy);
    font-size: 10px;
    font-weight: 750;
    letter-spacing: .045em;
    text-align: left;
    text-transform: uppercase;
}
.tbl th:first-child {
    border-radius: 8px 0 0 8px;
}
.tbl th:last-child {
    border-radius: 0 8px 8px 0;
}
.tbl td {
    padding: 10px 13px;
    border-bottom: 1px solid #EEEAE1;
    color: #303A50;
    vertical-align: middle;
}
.tbl tr:last-child td {
    border-bottom: 0;
}
.tbl table tr:hover td {
    background: #FAF9F5;
}
.tbl .sm {
    display: inline-block;
    padding: 6px 13px;
    border: 1px solid var(--clinical-blue);
    border-radius: 8px;
    background: #fff;
    color: var(--clinical-navy);
    font-size: 11px;
    text-decoration: none;
    transition: .18s ease;
}
.tbl .sm:hover {
    background: var(--clinical-navy);
    color: #fff;
}
.tbl .chip {
    display: inline-block;
    margin-left: 6px;
    padding: 4px 9px;
    border-radius: 16px;
    background: var(--clinical-cream);
    color: var(--clinical-navy);
    font-size: 10px;
}

/* Record-type labels: simple text badges, no extra icons */
.pill {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 18px;
    font-size: 10px;
    font-weight: 650;
}
.pill.treatment {
    background: #112250;
    color: #fff;
}
.pill.exam {
    background: #DCE7FF;
    color: #2B4BA8;
}
.pill.history {
    background: #E7DFC8;
    color: #66552C;
}

@media (max-width: 1050px) {
    .cr-cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .cr-head {
        flex-wrap: wrap;
    }
    .cr-act {
        width: 100%;
        justify-content: flex-end;
    }
}
@media (max-width: 680px) {
    .cr-cards {
        grid-template-columns: 1fr;
    }
    .cr-head {
        gap: 13px;
        padding: 17px !important;
    }
    .cr-av {
        flex-basis: 55px;
        width: 55px !important;
        height: 55px !important;
        font-size: 19px !important;
    }
    .cr-id h2 {
        font-size: 19px;
    }
    .cr-act {
        justify-content: flex-start;
        flex-wrap: wrap;
    }
    .tabs .tab {
        padding: 11px 12px;
        font-size: 12px;
    }
    .tbl {
        padding: 13px !important;
    }
    .tbl table {
        min-width: 580px;
    }
    .med-alert {
        padding: 13px 15px !important;
    }
}
</style>
<?php

$historyRecords = runQuery(
    'SELECT * FROM medical_history WHERE patient_id=? ORDER BY record_date DESC,id DESC',
    [$patientId]
)->fetchAll();

$examinationRecords = runQuery(
    'SELECT * FROM examinations WHERE patient_id=? ORDER BY exam_date DESC,id DESC',
    [$patientId]
)->fetchAll();

$treatmentRecords = runQuery(
    'SELECT * FROM treatments WHERE patient_id=? ORDER BY treatment_date DESC,id DESC',
    [$patientId]
)->fetchAll();

$returnUrl = getCurrentUrl();
$overviewUrl = 'clinical_records.php?pid=' . $patientId;

$flaggedConditionsOf = function ($historyRecord) use ($MQ) {
    $answers = json_decode($historyRecord['answers'] ?? '', true) ?: [];
    $flagged = [];

    foreach ($MQ as $questionKey => $questionLabel) {
        if (($answers[$questionKey] ?? '') == 'Yes' && $questionKey != 'good_health') {
            $flagged[$questionKey] = $questionLabel;
        }
    }

    return $flagged;
};

$nameParts = preg_split('/\s+/', trim($patient['name']));
$initials = strtoupper(
    mb_substr($nameParts[0], 0, 1) .
    (count($nameParts) > 1 ? mb_substr(end($nameParts), 0, 1) : '')
);

$formLinks = [
    'history' => ['Dental History', 'history_form.php'],
    'exam' => ['Examination Record', 'exam_form.php'],
    'treatment' => ['Treatment Record', 'treatment_form.php']
];

$addRecordUrl = fn($type) => $formLinks[$type][1] . '?patient_id=' . $patientId . '&ret=' . urlencode($returnUrl);
?>

<div class="crumbs">
    <a href="clinical_records.php">Clinical Records</a>
    <span>/</span>
    <b><?=escapeHtml($patient['name'])?></b>
</div>

<div class="card cr-head">
    <div class="cr-av"><?=escapeHtml($initials)?></div>

    <div class="cr-id">
        <h2><?=escapeHtml($patient['name'])?></h2>
        <div class="cr-meta">
            <span class="chip"><?=formatPatientCode($patientId)?></span>
            <span><?=escapeHtml($patient['age'])?> yrs</span>
            <?php if ($patient['sex']) echo '<span class="chip">' . escapeHtml($patient['sex']) . '</span>'; ?>
            <?php if ($patient['contact']) echo '<span class="muted">' . escapeHtml($patient['contact']) . '</span>'; ?>
        </div>
    </div>

    <div class="cr-act">
        <a class="btn out" href="patient_view.php?id=<?=$patientId?>">Patient Profile</a>
    </div>
</div>

<?php
/* Medical alert: taken from the patient's most recent dental history */
$alertHistory = $historyRecords[0] ?? null;

if (!$alertHistory) {
    echo '<div class="med-alert info"><b>No dental history recorded yet.</b> Ask the patient about allergies and medical conditions before treatment.</div>';
} else {
    $alertFlags = $flaggedConditionsOf($alertHistory);
    $alertAllergies = [];

    if (isset($alertFlags['penicillin'])) {
        $alertAllergies[] = 'Penicillin';
    }

    $otherAllergy = trim((string)$alertHistory['allergy_others']);
    if (!in_array(strtolower($otherAllergy), ['', 'n/a', 'na', 'none', 'no', 'wala', '-', '—'], true)) {
        $alertAllergies[] = $otherAllergy;
    }

    if (!$alertAllergies && isset($alertFlags['allergies'])) {
        $alertAllergies[] = 'Reported (see dental history)';
    }

    $alertConditions = array_diff_key($alertFlags, ['allergies' => 1, 'penicillin' => 1]);
    $alertSource = ' <small>from the dental history of ' . $formatDate($alertHistory['record_date']) . '</small>';

    if ($alertAllergies || $alertConditions) {
        echo '<div class="med-alert"><div class="med-alert-title">Medical alert' . $alertSource . '</div>';

        if ($alertAllergies) {
            echo '<div><b>Allergies:</b> ' . escapeHtml(implode(', ', $alertAllergies)) . '</div>';
        }

        if ($alertConditions) {
            echo '<div><b>Conditions:</b> ' . escapeHtml(implode(', ', $alertConditions)) . '</div>';
        }

        echo '</div>';
    } else {
        echo '<div class="med-alert ok">No allergies or medical conditions flagged' . $alertSource . '</div>';
    }
}
?>

<div class="tabs">
    <?php
    foreach ($tabLabels as $tabKey => $tabLabel) {
        echo '<a class="tab ' . ($tab == $tabKey ? 'on' : '') . '" href="' . $overviewUrl .
            ($tabKey == 'overview' ? '' : '&tab=' . $tabKey) . '">' . $tabLabel . '</a>';
    }
    ?>
</div>

<?php
/* ---------------------------- OVERVIEW ---------------------------- */
if ($tab == 'overview') {
    // Dental history summary (latest record)
    $latestHistory = $historyRecords[0] ?? null;
    $flagged = $latestHistory ? $flaggedConditionsOf($latestHistory) : [];

    $allergyParts = [];

    if (isset($flagged['penicillin'])) {
        $allergyParts[] = 'Penicillin';
    }

    if ($latestHistory && !in_array(strtolower(trim((string)$latestHistory['allergy_others'])), ['', 'n/a', 'na', 'none', 'no', 'wala', '-', '—'], true)) {
        $allergyParts[] = trim($latestHistory['allergy_others']);
    }

    if (!$allergyParts && isset($flagged['allergies'])) {
        $allergyParts[] = 'Reported';
    }

    $otherConditions = array_diff_key($flagged, ['allergies' => 1, 'penicillin' => 1]);

    $lastCleaning = null;

    foreach ($treatmentRecords as $treatmentRecord) {
        if (stripos($treatmentRecord['services'], 'prophylaxis') !== false || stripos($treatmentRecord['services'], 'cleaning') !== false) {
            $lastCleaning = $treatmentRecord['treatment_date'];
            break;
        }
    }

    $latestExam = $examinationRecords[0] ?? null;
    $latestTreatment = $treatmentRecords[0] ?? null;

    // Timeline
    $timeline = [];

    foreach ($historyRecords as $record) {
        $conditions = $flaggedConditionsOf($record);
        $timeline[] = [
            'date' => $record['record_date'],
            'id' => $record['id'],
            'type' => 'history',
            'summary' => $conditions ? 'Flagged: ' . implode(', ', $conditions) : 'Dental history recorded'
        ];
    }

    foreach ($examinationRecords as $record) {
        $timeline[] = [
            'date' => $record['exam_date'],
            'id' => $record['id'],
            'type' => 'exam',
            'summary' => $record['diagnosis'] ?: ($record['chief_complaint'] ?: 'Examination recorded')
        ];
    }

    foreach ($treatmentRecords as $record) {
        $timeline[] = [
            'date' => $record['treatment_date'],
            'id' => $record['id'],
            'type' => 'treatment',
            'summary' => $record['services'] . ($record['tooth_no'] ? ' (tooth ' . $record['tooth_no'] . ')' : '')
        ];
    }

    usort($timeline, fn($a, $b) => [$b['date'], $b['id']] <=> [$a['date'], $a['id']]);

    $typeLabels = ['history' => 'Dental History', 'exam' => 'Examination', 'treatment' => 'Treatment'];
    $kv = fn($label, $value) => '<div class="kv"><span>' . $label . '</span><b>' . $value . '</b></div>';
    ?>

    <div class="cr-cards">
        <div class="card">
            <div class="bar">
                <h3>Dental History</h3>
            </div>
            <?php
            if ($latestHistory) {
                echo $kv('Allergies', $allergyParts ? escapeHtml(implode(', ', $allergyParts)) : 'None reported');
                echo $kv('Medical conditions', $otherConditions ? escapeHtml(implode(', ', $otherConditions)) : 'None');
            } else {
                echo '<p class="muted">No dental history recorded.</p>';
            }

            echo $kv('Last cleaning', $lastCleaning ? date('M Y', strtotime($lastCleaning)) : '—');
            echo $kv('Past procedures', count($treatmentRecords));
            ?>
        </div>

        <div class="card">
            <div class="bar">
                <h3>Latest Examination</h3>
            </div>

            <?php
            if ($latestExam) {
                echo '<small class="muted">' . $formatDate($latestExam['exam_date']) . '</small>';
                echo $kv('Chief complaint', escapeHtml($latestExam['chief_complaint']) ?: '—');
                echo $kv('Findings', escapeHtml(mb_strimwidth((string)$latestExam['findings'], 0, 60, '…')) ?: '—');
                echo $kv('Diagnosis', escapeHtml($latestExam['diagnosis']) ?: '—');
            } else {
                echo '<p class="muted">No examinations recorded.</p>';
            }
            ?>
        </div>

        <div class="card">
            <div class="bar">
                <h3>Latest Treatment</h3>
            </div>

            <?php
            if ($latestTreatment) {
                echo '<small class="muted">' . $formatDate($latestTreatment['treatment_date']) . '</small>';
                echo $kv('Procedure', escapeHtml($latestTreatment['services']));
                echo $kv('Tooth', escapeHtml($latestTreatment['tooth_no']) ?: '—');
                echo $kv('Payment', getPaymentStatusBadge(
                    $latestTreatment['value_of_work'],
                    $latestTreatment['amount_paid'],
                    $latestTreatment['balance']
                ));
            } else {
                echo '<p class="muted">No treatments recorded.</p>';
            }
            ?>
        </div>
    </div>

    <div class="card tbl">
        <div class="bar"><h3>Record Timeline</h3></div>

        <table>
            <tr>
                <th>Date</th>
                <th>Record Type</th>
                <th>Summary</th>
            </tr>

            <?php
            foreach (array_slice($timeline, 0, 10) as $item) {
                echo '<tr><td class="nw">' . $formatDate($item['date']) . '</td>'
                    . '<td><span class="pill ' . $item['type'] . '">' . $typeLabels[$item['type']] . '</span></td>'
                    . '<td>' . escapeHtml($item['summary']) . '</td></tr>';
            }

            if (!$timeline) {
                echo '<tr><td colspan="3" class="muted">No clinical records yet. Use “+ Add Record” to create the first one.</td></tr>';
            }
            ?>
        </table>

        <?php if (count($timeline) > 10) echo '<p class="muted" style="margin:10px 0 0">Showing the 10 most recent of ' . count($timeline) . ' records.</p>'; ?>
    </div>

    <?php
} else {
    /* ----------------------- RECORD TABS ----------------------- */
    $tableConfig = [
        'history' => ['Date', 'Flagged conditions', 'Consent'],
        'exam' => ['Date', 'Chief Complaint', 'Diagnosis'],
        'treatment' => ['Date', 'Tooth #', 'Services', 'Value', 'Balance', 'Status']
    ];

    $columns = array_merge($tableConfig[$tab], ['Actions']);
    $tabCounts = ['history' => count($historyRecords), 'exam' => count($examinationRecords), 'treatment' => count($treatmentRecords)];
    ?>

    <div class="card tbl">
        <div class="bar">
            <h3><?=$tabLabels[$tab]?> <span class="chip"><?=$tabCounts[$tab]?> record(s)</span></h3>
            <a class="btn" href="<?=$addRecordUrl($tab)?>">+ Add <?=escapeHtml($formLinks[$tab][0])?></a>
        </div>

        <table>
            <tr>
                <?php foreach ($columns as $column) echo '<th>' . $column . '</th>'; ?>
            </tr>

            <?php
            $rows = [];

            if ($tab == 'history') {
                foreach ($historyRecords as $record) {
                    $conditions = $flaggedConditionsOf($record);
                    $rows[] = [$record['id'], [
                        $formatDate($record['record_date']),
                        $conditions ? escapeHtml(implode(', ', $conditions)) : '<span class="muted">None</span>',
                        $record['consent'] ? '<span class="tag">Signed</span>' : '—'
                    ]];
                }
            } elseif ($tab == 'exam') {
                foreach ($examinationRecords as $record) {
                    $rows[] = [$record['id'], [
                        $formatDate($record['exam_date']),
                        escapeHtml($record['chief_complaint']) ?: '—',
                        escapeHtml($record['diagnosis']) ?: '—'
                    ]];
                }
            } else {
                foreach ($treatmentRecords as $record) {
                    $rows[] = [$record['id'], [
                        $formatDate($record['treatment_date']),
                        escapeHtml($record['tooth_no']) ?: '—',
                        escapeHtml($record['services']),
                        formatMoney($record['value_of_work']),
                        formatMoney($record['balance']),
                        getPaymentStatusBadge($record['value_of_work'], $record['amount_paid'], $record['balance'])
                    ]];
                }
            }

            foreach ($rows as [$recordId, $cells]) {
                echo '<tr>';

                foreach ($cells as $cell) {
                    echo '<td>' . $cell . '</td>';
                }

                echo '<td class="nw">' . createRecordActions(
                    'record_view.php?t=' . $tab . '&id=' . $recordId,
                    $formLinks[$tab][1] . '?id=' . $recordId,
                    $tab,
                    $recordId,
                    $returnUrl
                ) . '</td></tr>';
            }

            if (!$rows) {
                echo '<tr><td colspan="' . count($columns) . '" class="muted">No records found.</td></tr>';
            }
            ?>
        </table>
    </div>

    <?php
}

renderPageFooter();