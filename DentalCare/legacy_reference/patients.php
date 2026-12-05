<?php
require 'includes/layout.php';

renderPageHeader('Patients', 'patients');

$searchTerm = trim($_GET['s'] ?? '');
$currentPage = max(1, (int)($_GET['p'] ?? 1));
$recordsPerPage = 30;
$searchPattern = "%$searchTerm%";
$returnUrl = getCurrentUrl();
$showArchived = ($_GET['v'] ?? '') === 'archived';

$whereCondition = 'WHERE (name LIKE ? OR contact LIKE ? OR CONCAT("P",LPAD(id,3,"0")) LIKE ?) AND archived=?';

$queryParameters = [
    $searchPattern,
    $searchPattern,
    $searchPattern,
    $showArchived ? 1 : 0
];

$totalPatients = runQuery(
    "SELECT COUNT(*) FROM patients $whereCondition",
    $queryParameters
)->fetchColumn();

$patientRecords = runQuery(
    "SELECT *,
        TIMESTAMPDIFF(YEAR, birthday, CURDATE()) age
     FROM patients
     $whereCondition
     ORDER BY id
     LIMIT $recordsPerPage
     OFFSET " . (($currentPage - 1) * $recordsPerPage),
    $queryParameters
)->fetchAll();

$pagerLinks = '';

for (
    $pageNumber = 1;
    $pageNumber <= max(1, ceil($totalPatients / $recordsPerPage));
    $pageNumber++
) {
    $pagerLinks .= '<a class="pg ' .
        ($pageNumber == $currentPage ? 'on' : '') .
        '" href="?' .
        ($showArchived ? 'v=archived&' : '') .
        's=' .
        urlencode($searchTerm) .
        '&p=' .
        $pageNumber .
        '">' .
        $pageNumber .
        '</a> ';
}
?>

<style>
/* ===== Patients: row cards ===== */
.px-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.px-row {
    display: flex;
    align-items: stretch;
    background: #fff;
    border: 1px solid transparent;
    border-radius: 16px;
    box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
    overflow: hidden;
    transition: border-color .15s, box-shadow .15s;
}
.px-row:hover {
    border-color: #3B507D;
    box-shadow: 0 6px 20px rgba(17, 34, 80, .12);
}

.px-id {
    flex: none;
    width: 110px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #112250, #1E3166);
    color: #E7E2CE;
    font-size: 22px;
    font-weight: 700;
}

.px-main {
    flex: 1;
    min-width: 0;
    padding: 18px 24px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 8px;
}

.px-name {
    font-size: 17px;
    font-weight: 700;
    color: #112250;
}

.px-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    color: #5E5A4F;
    font-size: 14px;
}

.px-contact { color: #4A4F63; }
.px-contact::before { content: "· "; }

.px-sex {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background: #EEF0F4;
    color: #4A4F63;
}
.px-sex.male { background: #E6EBF5; color: #2B3E73; }
.px-sex.female { background: #F6E8E6; color: #8C3B36; }

.px-actions {
    flex: none;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 24px;
}
.px-actions .inl {
    display: inline-flex;
    margin: 0;
}

.px-empty {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
    padding: 28px;
    color: #6E6A5F;
}

.px-pager {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 18px;
    color: #5E5A4F;
    font-size: 13px;
}

@media (max-width: 700px) {
    .px-row { flex-direction: column; }
    .px-id { width: auto; padding: 10px; font-size: 18px; }
    .px-main { padding: 14px 18px 4px; }
    .px-actions { padding: 8px 18px 16px; flex-wrap: wrap; }
}
</style>

<div class="bar">
    <form class="search">
        <?php if ($showArchived): ?>
            <input type="hidden" name="v" value="archived">
        <?php endif; ?>

        <input
            name="s"
            value="<?=escapeHtml($searchTerm)?>"
            placeholder="Search by name, ID, or contact number..."
        >

        <button class="btn">Search</button>
    </form>

    <?php if ($showArchived): ?>
        <a class="btn out" href="patients.php">← Active Patients</a>
    <?php else: ?>
        <a class="btn out" href="patients.php?v=archived">Archived</a>
        <a class="btn" href="patient_form.php">+ Add Patient</a>
    <?php endif; ?>
</div>

<div style="display:flex; justify-content:flex-end; margin:-2px 0 14px;">
    <span><?=$pagerLinks?></span>
</div>

<?php if ($patientRecords): ?>
    <div class="px-list">
        <?php foreach ($patientRecords as $patientRecord):
            $sexValue = strtolower(trim((string)$patientRecord['sex']));

            $sexClass = in_array(
                $sexValue,
                ['male', 'female'],
                true
            ) ? $sexValue : '';

            $hasAge = $patientRecord['age'] !== null
                && $patientRecord['age'] !== '';

            $hasContact = trim((string)$patientRecord['contact']) !== '';
        ?>
            <div class="px-row">
                <div class="px-id">
                    <?=formatPatientCode($patientRecord['id'])?>
                </div>

                <div class="px-main">
                    <div class="px-name">
                        <?=escapeHtml($patientRecord['name'])?>
                    </div>

                    <div class="px-meta">
                        <?php if (trim((string)$patientRecord['sex']) !== ''): ?>
                            <span class="px-sex <?=$sexClass?>">
                                <?=escapeHtml($patientRecord['sex'])?>
                            </span>
                        <?php endif; ?>

                        <span>
                            <?=$hasAge
                                ? escapeHtml($patientRecord['age']) . ' years old'
                                : 'Age not set'?>
                        </span>

                        <?php if ($hasContact): ?>
                            <span class="px-contact">
                                <?=escapeHtml($patientRecord['contact'])?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="px-actions">
                    <a class="sm" href="patient_view.php?id=<?=(int)$patientRecord['id']?>">
                        View
                    </a>

                    <?php if ($showArchived): ?>
                        <?=createArchiveButton(
                            $patientRecord['id'],
                            $returnUrl,
                            'restore',
                            $patientRecord['name']
                        )?>
                    <?php else: ?>
                        <?=createArchiveButton(
                            $patientRecord['id'],
                            $returnUrl,
                            'archive',
                            $patientRecord['name']
                        )?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="px-empty">
        <?=$showArchived ? 'No archived patients.' : 'No patients found.'?>
    </div>
<?php endif; ?>

<div class="px-pager">
    <span>Showing <?=count($patientRecords)?> of <?=$totalPatients?></span>

    <span><?=$pagerLinks?></span>
</div>

<?php
renderPageFooter();
?>