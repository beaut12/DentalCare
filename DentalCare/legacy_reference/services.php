<?php
require 'includes/layout.php';
requireLogin();

$isDentist = (($_SESSION['u']['role'] ?? '') === 'Dentist');

/*
 * Services Management
 * - Displays the clinic's service list and usage totals.
 * - Only Dentist accounts can update default fees and availability.
 * - Search, service initials, and usage progress bars are intentionally omitted.
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isDentist) {
    foreach ((array)($_POST['fee'] ?? []) as $serviceId => $serviceFee) {
        $serviceId = (int)$serviceId;

        runQuery(
            'UPDATE services
             SET default_fee = ?, active = ?
             WHERE id = ?',
            [
                max(0, round((float)$serviceFee, 2)),
                isset($_POST['active'][$serviceId]) ? 1 : 0,
                $serviceId
            ]
        );
    }

    setFlashMessage('Service fees and availability updated.');
    header('Location: services.php');
    exit;
}

renderPageHeader('Services', 'services');

$serviceRecords = runQuery(
    'SELECT s.*,
        (
            SELECT COUNT(*)
            FROM treatment_services x
            WHERE x.service_id = s.id
              AND x.treatment_id IN (
                  SELECT t.id
                  FROM treatments t
                  JOIN patients p ON p.id = t.patient_id
                  WHERE p.archived = 0
              )
        ) AS used,
        (
            SELECT IFNULL(SUM(x.fee), 0)
            FROM treatment_services x
            WHERE x.service_id = s.id
              AND x.treatment_id IN (
                  SELECT t.id
                  FROM treatments t
                  JOIN patients p ON p.id = t.patient_id
                  WHERE p.archived = 0
              )
        ) AS rev
     FROM services s
     ORDER BY s.sort_order, s.id'
)->fetchAll();

/* Summary values are calculated from the same service records shown below. */
$totalServices = count($serviceRecords);
$totalUsed = 0;
$totalBilled = 0.0;
$mostAvailedName = '—';
$mostAvailedCount = 0;

foreach ($serviceRecords as $serviceRecord) {
    $used = (int)$serviceRecord['used'];
    $revenue = (float)$serviceRecord['rev'];

    $totalUsed += $used;
    $totalBilled += $revenue;

    if ($used > $mostAvailedCount) {
        $mostAvailedCount = $used;
        $mostAvailedName = $serviceRecord['name'];
    }
}

if ($mostAvailedCount === 0) {
    $mostAvailedName = 'No services availed yet';
}
?>

<style>
/* =========================================================
   MENDOZA DENTAL CLINIC - SERVICES PAGE
   Navy, cream, and white visual style
========================================================= */

.services-page {
    color: #172D5C;
}

.services-page,
.services-page * {
    box-sizing: border-box;
}

.services-intro {
    margin: 0 0 17px;
}

.services-intro h1 {
    margin: 0 0 4px;
    color: #172D5C;
    font-size: 27px;
    line-height: 1.2;
    font-weight: 750;
}

.services-intro p {
    margin: 0;
    color: #858585;
    font-size: 13px;
}

/* Summary cards */
.services-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 18px;
}

.service-stat {
    min-width: 0;
    min-height: 83px;
    padding: 14px 17px;
    background: #fff;
    border: 1px solid #E9E3D5;
    border-top: 3px solid #172D5C;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(23, 45, 92, .055);
}

.service-stat:nth-child(2) {
    border-top-color: #4B9B69;
}

.service-stat:nth-child(3) {
    border-top-color: #D6A52D;
}

.service-stat:nth-child(4) {
    border-top-color: #172D5C;
}

.service-stat-label {
    display: block;
    margin-bottom: 6px;
    color: #858585;
    font-size: 10px;
    line-height: 1.2;
    font-weight: 750;
    letter-spacing: .09em;
    text-transform: uppercase;
}

.service-stat-value {
    display: block;
    color: #172D5C;
    font-size: 21px;
    line-height: 1.25;
    font-weight: 750;
    overflow-wrap: anywhere;
}

.service-stat-value.name {
    font-size: 13px;
    line-height: 1.4;
}

/* Main services panel */
.services-panel {
    padding: 17px 19px 12px;
    background: #fff;
    border: 1px solid #E9E3D5;
    border-radius: 16px;
    box-shadow: 0 4px 14px rgba(23, 45, 92, .055);
}

.services-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 12px;
}

.services-panel-head h2 {
    margin: 0;
    color: #172D5C;
    font-size: 15px;
    font-weight: 750;
}

.services-panel-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
}

.services-save {
    min-height: 36px;
    padding: 8px 17px;
    border: 1px solid #172D5C;
    border-radius: 9px;
    background: #172D5C;
    color: #fff;
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
    transition: background .18s ease, transform .18s ease;
}

.services-save:hover {
    background: #304B80;
    transform: translateY(-1px);
}

/* Table */
.services-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.services-table {
    width: 100%;
    min-width: 720px;
    border-collapse: separate;
    border-spacing: 0;
    color: #172D5C;
    font-size: 12px;
}

.services-table thead th {
    padding: 11px 12px;
    background: #F3F0E8;
    color: #77766F;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: .055em;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.services-table thead th:first-child {
    width: 42px;
    border-radius: 9px 0 0 9px;
    text-align: center;
}

.services-table thead th:last-child {
    border-radius: 0 9px 9px 0;
}

.services-table tbody td {
    height: 47px;
    padding: 8px 12px;
    border-bottom: 1px solid #EEEAE1;
    vertical-align: middle;
}

.services-table tbody tr:last-child td {
    border-bottom: 0;
}

.services-table tbody tr:hover td {
    background: #FCFBF8;
}

.services-table .service-number {
    width: 42px;
    color: #8B8B83;
    text-align: center;
    font-weight: 600;
}

.services-table .service-name {
    color: #172D5C;
    font-weight: 700;
}

.services-table .fee-cell {
    width: 185px;
}

.service-fee-input {
    width: 125px;
    max-width: 100%;
    height: 34px;
    padding: 6px 10px;
    border: 1px solid #DEDCD5;
    border-radius: 8px;
    outline: none;
    background: #fff;
    color: #172D5C;
    font: inherit;
    font-size: 12px;
    transition: border-color .18s ease, box-shadow .18s ease;
}

.service-fee-input:focus {
    border-color: #304B80;
    box-shadow: 0 0 0 3px rgba(48, 75, 128, .12);
}

.service-fee-display {
    color: #172D5C;
    font-weight: 600;
    white-space: nowrap;
}

.services-table .times-cell {
    width: 145px;
    color: #172D5C;
    font-weight: 650;
    text-align: center;
    font-variant-numeric: tabular-nums;
}

.services-table .billed-cell {
    color: #172D5C;
    font-weight: 700;
    white-space: nowrap;
}

.services-table .offered-cell {
    width: 130px;
}

/* Availability toggle - no extra icons or initials */
.service-toggle {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 9px;
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
}

.service-toggle input {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    margin: 0 !important;
    padding: 0 !important;
    opacity: 0 !important;
    pointer-events: none;
}

.service-toggle-track {
    position: relative;
    display: inline-block;
    width: 32px;
    height: 18px;
    flex: 0 0 32px;
    border-radius: 20px;
    background: #C9C9C2;
    transition: background .18s ease;
}

.service-toggle-track::after {
    content: "";
    position: absolute;
    top: 3px;
    left: 3px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, .18);
    transition: transform .18s ease;
}

.service-toggle input:checked + .service-toggle-track {
    background: #4B9B69;
}

.service-toggle input:checked + .service-toggle-track::after {
    transform: translateX(14px);
}

.service-toggle input:focus-visible + .service-toggle-track {
    outline: 3px solid rgba(48, 75, 128, .2);
    outline-offset: 2px;
}

.service-toggle-text {
    color: #397B55;
    font-size: 11px;
    font-weight: 650;
}

.service-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 650;
    white-space: nowrap;
}

.service-status.active {
    background: #E5F3E9;
    color: #397B55;
}

.service-status.inactive {
    background: #F0EFEB;
    color: #77766F;
}

.services-note {
    margin: 12px 0 2px;
    color: #858585;
    font-size: 12px;
}

.services-empty {
    padding: 24px 12px !important;
    color: #858585;
    text-align: center;
}

/* Responsive */
@media (max-width: 1050px) {
    .services-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 620px) {
    .services-intro h1 {
        font-size: 23px;
    }

    .services-summary {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .service-stat {
        min-height: 76px;
        padding: 12px;
    }

    .service-stat-value {
        font-size: 18px;
    }

    .service-stat-value.name {
        font-size: 12px;
    }

    .services-panel {
        padding: 13px 11px 10px;
    }

    .services-panel-head {
        align-items: flex-start;
        flex-direction: column;
    }

    .services-panel-actions {
        width: 100%;
        justify-content: flex-end;
    }
}

@media (max-width: 380px) {
    .services-summary {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="services-page">

    <div class="services-summary">
        <div class="service-stat">
            <span class="service-stat-label">Services Listed</span>
            <strong class="service-stat-value"><?= (int)$totalServices ?></strong>
        </div>

        <div class="service-stat">
            <span class="service-stat-label">Times Availed</span>
            <strong class="service-stat-value"><?= (int)$totalUsed ?></strong>
        </div>

        <div class="service-stat">
            <span class="service-stat-label">Total Billed</span>
            <strong class="service-stat-value"><?= formatMoney($totalBilled) ?></strong>
        </div>

        <div class="service-stat">
            <span class="service-stat-label">Most Availed</span>
            <strong class="service-stat-value name"><?= escapeHtml($mostAvailedName) ?></strong>
        </div>
    </div>

    <form method="post" class="services-panel">
        <div class="services-panel-head">
            <h2>All Services</h2>

            <?php if ($isDentist): ?>
                <div class="services-panel-actions">
                    <button type="submit" class="services-save">Save Changes</button>
                </div>
            <?php endif; ?>
        </div>

        <div class="services-table-wrap">
            <table class="services-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Service</th>
                        <th>Default Fee</th>
                        <th>Times Availed</th>
                        <th>Total Billed</th>
                        <th>Offered</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($serviceRecords): ?>
                        <?php foreach ($serviceRecords as $index => $serviceRecord): ?>
                            <tr>
                                <td class="service-number"><?= $index + 1 ?></td>

                                <td class="service-name">
                                    <?= escapeHtml($serviceRecord['name']) ?>
                                </td>

                                <td class="fee-cell">
                                    <?php if ($isDentist): ?>
                                        <input
                                            class="service-fee-input"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="fee[<?= (int)$serviceRecord['id'] ?>]"
                                            value="<?= number_format((float)$serviceRecord['default_fee'], 2, '.', '') ?>"
                                            aria-label="Default fee for <?= escapeHtml($serviceRecord['name']) ?>"
                                        >
                                    <?php else: ?>
                                        <span class="service-fee-display">
                                            <?= formatMoney($serviceRecord['default_fee']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="times-cell">
                                    <?= (int)$serviceRecord['used'] ?>
                                </td>

                                <td class="billed-cell">
                                    <?= formatMoney($serviceRecord['rev']) ?>
                                </td>

                                <td class="offered-cell">
                                    <?php if ($isDentist): ?>
                                        <label class="service-toggle">
                                            <input
                                                type="checkbox"
                                                name="active[<?= (int)$serviceRecord['id'] ?>]"
                                                value="1"
                                                <?= !empty($serviceRecord['active']) ? 'checked' : '' ?>
                                                aria-label="Offer <?= escapeHtml($serviceRecord['name']) ?>"
                                            >
                                            <span class="service-toggle-track"></span>
                                            <span class="service-toggle-text">
                                                <?= !empty($serviceRecord['active']) ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </label>
                                    <?php else: ?>
                                        <span class="service-status <?= !empty($serviceRecord['active']) ? 'active' : 'inactive' ?>">
                                            <?= !empty($serviceRecord['active']) ? 'Active' : 'Inactive' ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="services-empty">
                                No services have been added yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!$isDentist): ?>
            <p class="services-note">Only the dentist account can change service fees and availability.</p>
        <?php endif; ?>
    </form>
</div>

<script>
/* Keep the Active/Inactive text in sync with each availability switch. */
document.querySelectorAll('.service-toggle input').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
        var text = this.closest('.service-toggle').querySelector('.service-toggle-text');
        if (text) {
            text.textContent = this.checked ? 'Active' : 'Inactive';
        }
    });
});
</script>

<?php
renderPageFooter();