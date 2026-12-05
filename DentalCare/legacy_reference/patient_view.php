<?php
require 'includes/layout.php';
requireLogin();

$patientId = (int)($_GET['id'] ?? 0);

$patientRecord = runQuery(
    'SELECT *,TIMESTAMPDIFF(YEAR,birthday,CURDATE()) age
     FROM patients
     WHERE id=?',
    [$patientId]
)->fetch();

if (!$patientRecord) {
    header('Location: patients.php');
    exit;
}

/* Clinical summary: number of records and the date of the latest one */
$summary = runQuery(
    'SELECT
        (SELECT COUNT(*) FROM medical_history WHERE patient_id=?) hc,
        (SELECT COUNT(*) FROM examinations WHERE patient_id=?) ec,
        (SELECT COUNT(*) FROM treatments WHERE patient_id=?) tc,
        (SELECT MAX(record_date) FROM medical_history WHERE patient_id=?) hl,
        (SELECT MAX(exam_date) FROM examinations WHERE patient_id=?) el,
        (SELECT MAX(treatment_date) FROM treatments WHERE patient_id=?) tl',
    [$patientId, $patientId, $patientId, $patientId, $patientId, $patientId]
)->fetch();

$recordCount = (int)$summary['hc'] + (int)$summary['ec'] + (int)$summary['tc'];
$lastRecordDate = max(array_filter([$summary['hl'], $summary['el'], $summary['tl']]) ?: [null]);

renderPageHeader('Patient Profile', 'patients');

$patientProfileUrl = 'patient_view.php?id=' . $patientId;
$isArchived = !empty($patientRecord['archived']);

$nameParts = preg_split('/\s+/', trim($patientRecord['name']));
$initials = strtoupper(
    mb_substr($nameParts[0], 0, 1) .
    (count($nameParts) > 1 ? mb_substr(end($nameParts), 0, 1) : '')
);

$hasAge = $patientRecord['age'] !== null && $patientRecord['age'] !== '';
$birthdayText = $patientRecord['birthday'] ? date('F j, Y', strtotime($patientRecord['birthday'])) : '—';
$lastRecordText = $lastRecordDate ? date('M d, Y', strtotime($lastRecordDate)) : '—';

$infoTiles = [
    ['Birthday',    $birthdayText, ''],
    ['Sex',         escapeHtml($patientRecord['sex']) ?: '—', ''],
    ['Civil Status', escapeHtml($patientRecord['civil_status']) ?: '—', ''],
    ['Occupation',  escapeHtml($patientRecord['occupation']) ?: '—', ''],
    ['Contact',     escapeHtml($patientRecord['contact']) ?: '—', ''],
    ['Referred By', escapeHtml($patientRecord['referred_by']) ?: '—', ''],
    ['Address',     escapeHtml($patientRecord['address']) ?: '—', 'wide']
];
?>

<style>
/* ===== Patient profile (scoped to .pv) ===== */
.pv * { box-sizing: border-box; }

.pv-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0 0 18px;
    padding: 7px 16px 7px 12px;
    border-radius: 999px;
    background: #fff;
    border: 1px solid #E3DECE;
    color: #112250;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}
.pv-back:hover { background: #ECE8D8; }

.pv-hero {
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 20px;
    box-shadow: 0 6px 22px rgba(17, 34, 80, .14);
}
.pv-band {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 22px;
    padding: 30px 32px;
    background: linear-gradient(135deg, #112250, #1E3166 60%, #27407F);
}
.pv-avatar {
    flex: none;
    width: 84px;
    height: 84px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E7E2CE;
    color: #112250;
    font-size: 30px;
    font-weight: 700;
    border: 4px solid rgba(255, 255, 255, .25);
}
.pv-who { flex: 1; min-width: 260px; }
.pv-who h2 { margin: 0; color: #fff; font-size: 28px; line-height: 1.2; }
.pv-chips { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
.pv-chip {
    padding: 5px 14px;
    border-radius: 20px;
    background: rgba(255, 255, 255, .14);
    color: #F3EFE0;
    font-size: 13px;
    font-weight: 600;
}
.pv-chip.warn { background: #F3ECD6; color: #7A5E1E; }
.pv-btns { display: flex; flex-wrap: wrap; gap: 10px; }
.pv-btn {
    padding: 12px 22px;
    border-radius: 12px;
    border: 1px solid;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
}
.pv-btn.ghost { color: #fff; border-color: rgba(255, 255, 255, .45); }
.pv-btn.ghost:hover { background: rgba(255, 255, 255, .12); }
.pv-btn.cream { background: #E7E2CE; border-color: #E7E2CE; color: #112250; }
.pv-btn.cream:hover { background: #F3EFE0; }

.pv-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: start; }
.pv-card {
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
    padding: 26px;
    min-width: 0;
}
.pv-card h3 { margin: 0 0 4px; font-size: 18px; color: #112250; }
.pv-sub { margin: 0 0 18px; font-size: 13px; color: #5E5A4F; }

.pv-tiles { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
.pv-tile {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    padding: 14px 16px;
    border-radius: 14px;
    background: #F5F4F0;
}
.pv-tile.wide { grid-column: span 2; }
.pv-ti {
    flex: none;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E7E2CE;
    color: #112250;
}
.pv-ti svg { width: 18px; height: 18px; }
.pv-tile small {
    display: block;
    font-size: 11px;
    letter-spacing: .08em;
    text-transform: uppercase;
    font-weight: 700;
    color: #5E5A4F;
}
.pv-tile b { display: block; margin-top: 3px; font-size: 16px; color: #1C2540; overflow-wrap: anywhere; }

.pv-stats { display: grid; grid-template-columns: 1fr 1.4fr; gap: 12px; margin-bottom: 16px; }
.pv-stats div { padding: 14px 16px; border-radius: 14px; background: #F5F4F0; min-width: 0; }
.pv-stats span {
    display: block;
    font-size: 11px;
    letter-spacing: .08em;
    text-transform: uppercase;
    font-weight: 700;
    color: #5E5A4F;
}
.pv-stats b { display: block; margin-top: 6px; font-size: 26px; color: #112250; }
.pv-stats .date b { margin-top: 11px; font-size: 16px; color: #1C2540; }
.pv-open {
    display: block;
    padding: 13px;
    border-radius: 12px;
    background: #112250;
    color: #fff;
    text-align: center;
    font-weight: 600;
    text-decoration: none;
}
.pv-open:hover { background: #1B3170; }

@media (max-width: 900px) {
    .pv-grid { grid-template-columns: 1fr; }
}
@media (max-width: 600px) {
    .pv-band { padding: 22px 20px; }
    .pv-tiles { grid-template-columns: 1fr; }
    .pv-tile.wide { grid-column: auto; }
}
</style>

<div class="pv">
    <a class="pv-back" href="patients.php<?=$isArchived ? '?v=archived' : ''?>">← Back to Patients</a>

    <div class="pv-hero">
        <div class="pv-band">
            <div class="pv-avatar"><?=escapeHtml($initials)?></div>

            <div class="pv-who">
                <h2><?=escapeHtml($patientRecord['name'])?></h2>

                <div class="pv-chips">
                    <span class="pv-chip"><?=formatPatientCode($patientId)?></span>
                    <?php if ($hasAge): ?>
                        <span class="pv-chip"><?=escapeHtml($patientRecord['age'])?> years old</span>
                    <?php endif; ?>
                    <?php if (trim((string)$patientRecord['sex']) !== ''): ?>
                        <span class="pv-chip"><?=escapeHtml($patientRecord['sex'])?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pv-btns">
                <?php if ($isArchived): ?>
                    <span class="pv-chip warn">Archived</span>
                <?php else: ?>
                    <a class="pv-btn ghost" href="patient_form.php?id=<?=$patientId?>&amp;ret=<?=urlencode($patientProfileUrl)?>">Edit</a>
                    <a class="pv-btn cream" href="clinical_records.php?pid=<?=$patientId?>">Open Clinical Records</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="pv-grid">
        <section class="pv-card">
            <h3>Personal Information</h3>
            <p class="pv-sub">Basic details and contact information</p>

            <div class="pv-tiles">
                <?php foreach ($infoTiles as [$label, $value, $extra]): ?>
                    <div class="pv-tile <?=$extra?>">
                      <div>
                        <small><?=$label?></small>
                        <b><?=$value?></b>
                     </div>
                    </div>
               <?php endforeach; ?>
            </div>
        </section>

        <section class="pv-card">
            <h3>Clinical Summary</h3>
            <p class="pv-sub">Records on file for this patient</p>

            <div class="pv-stats">
                <div><span>Records</span><b><?=$recordCount?></b></div>
                <div class="date"><span>Last record</span><b><?=$lastRecordText?></b></div>
            </div>

        </section>
    </div>
</div>

<?php
renderPageFooter();