<?php
require 'includes/layout.php';
requireLogin();

renderPageHeader('Billing', 'billing');

$searchTerm = trim($_GET['s'] ?? '');
$paymentStatus = $_GET['st'] ?? 'all';
$searchPattern = "%$searchTerm%";
$returnUrl = getCurrentUrl();

$billingSummary = runQuery(
    'SELECT
        IFNULL(SUM(value_of_work),0) a,
        IFNULL(SUM(amount_paid),0) b,
        IFNULL(SUM(balance),0) c
     FROM treatments
     WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)'
)->fetch();

$statusCondition = [
    'unpaid' => ' AND t.balance>0 AND t.amount_paid=0',
    'partial' => ' AND t.balance>0 AND t.amount_paid>0',
    'paid' => ' AND t.balance<=0 AND t.value_of_work>0'
][$paymentStatus] ?? '';

$billingRecords = runQuery(
    'SELECT t.*,p.name
     FROM treatments t
     JOIN patients p ON p.id=t.patient_id
     WHERE p.archived=0 AND p.name LIKE ?' . $statusCondition . '
     ORDER BY t.treatment_date DESC,t.id DESC
     LIMIT 200',
    [$searchPattern]
)->fetchAll();
?>

<style>
/* Billing page styling - scoped to this page only */
.billing-page {
    --billing-navy: #172d5d;
    --billing-cream: #f1eddf;
    --billing-line: #e9e3d7;
}
.billing-page .billing-intro {
    margin: -3px 0 18px;
    color: #777b86;
    font-size: 13px;
}
.billing-page .billing-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}
.billing-page .billing-stat {
    position: relative;
    overflow: hidden;
    min-height: 94px;
    padding: 17px 20px;
    border: 1px solid var(--billing-line);
    border-left: 4px solid var(--billing-navy);
    border-radius: 13px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(24, 39, 70, .045);
}
.billing-page .billing-stat.collected {
    border-left-color: #4b9b70;
}
.billing-page .billing-stat.balance {
    border-left-color: #d6a12e;
}
.billing-page .billing-stat span {
    display: block;
    margin-bottom: 6px;
    color: #777b86;
    font-size: 12px;
    font-weight: 500;
}
.billing-page .billing-stat b {
    display: block;
    color: var(--billing-navy);
    font-size: clamp(20px, 2vw, 27px);
    line-height: 1.2;
    font-weight: 700;
}
.billing-page .billing-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 0 13px;
}
.billing-page .billing-toolbar .search {
    display: flex;
    align-items: center;
    gap: 9px;
    width: 100%;
}
.billing-page .billing-toolbar .search input {
    flex: 1 1 auto;
    min-width: 150px;
}
.billing-page .billing-toolbar .search select {
    flex: 0 0 145px;
    width: 145px !important;
}
.billing-page .billing-table-card {
    padding: 15px 17px 8px;
    border: 1px solid var(--billing-line);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(24, 39, 70, .045);
}
.billing-page .billing-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 1px 2px 12px;
}
.billing-page .billing-table-heading strong {
    color: var(--billing-navy);
    font-size: 14px;
}
.billing-page .billing-table-heading small {
    color: #858894;
    font-size: 12px;
}
.billing-page .billing-table-wrap {
    overflow-x: auto;
}
.billing-page .billing-table-wrap table {
    width: 100%;
    min-width: 850px;
    border-collapse: separate;
    border-spacing: 0;
}
.billing-page .billing-table-wrap th {
    padding: 13px 12px;
    background: #f3f0e8;
    color: #626777;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .035em;
    white-space: nowrap;
    border-bottom: 1px solid #e7e0d3;
}
.billing-page .billing-table-wrap th:first-child {
    border-radius: 8px 0 0 8px;
}
.billing-page .billing-table-wrap th:last-child {
    border-radius: 0 8px 8px 0;
}
.billing-page .billing-table-wrap td {
    padding: 13px 12px;
    border-bottom: 1px solid #eee9e0;
    color: #26385d;
    font-size: 13px;
    vertical-align: middle;
}
.billing-page .billing-table-wrap tbody tr:last-child td {
    border-bottom: 0;
}
.billing-page .billing-table-wrap tbody tr:hover td {
    background: #fbfaf7;
}
.billing-page .billing-table-wrap .patient-name {
    color: var(--billing-navy);
    font-weight: 600;
}
.billing-page .billing-table-wrap .money {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.billing-page .billing-table-wrap .nw {
    white-space: nowrap;
}
.billing-page .billing-table-wrap .sm {
    display: inline-block;
    margin: 1px 3px 1px 0;
    padding: 6px 12px;
    border: 1px solid #526b9d;
    border-radius: 7px;
    background: #fff;
    color: #304b7e;
    text-decoration: none;
    font-size: 12px;
    line-height: 1.2;
    transition: background .15s ease, color .15s ease;
}
.billing-page .billing-table-wrap .sm:hover {
    background: var(--billing-navy);
    color: #fff;
}
.billing-page .billing-empty {
    padding: 25px 15px !important;
    color: #777b86 !important;
    text-align: center;
}
@media (max-width: 850px) {
    .billing-page .billing-stats {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .billing-page .billing-stat {
        min-height: auto;
    }
}
@media (max-width: 600px) {
    .billing-page .billing-toolbar .search {
        flex-wrap: wrap;
    }
    .billing-page .billing-toolbar .search input {
        flex-basis: 100%;
    }
    .billing-page .billing-toolbar .search select {
        flex: 1 1 110px;
        width: auto !important;
    }
    .billing-page .billing-table-card {
        padding: 12px 10px 5px;
    }
}
</style>

<div class="billing-page">

    <div class="billing-stats">
        <div class="billing-stat">
            <span>Total Billed</span>
            <b><?=formatMoney($billingSummary['a'])?></b>
        </div>
        <div class="billing-stat collected">
            <span>Total Collected</span>
            <b><?=formatMoney($billingSummary['b'])?></b>
        </div>
        <div class="billing-stat balance">
            <span>Outstanding Balance</span>
            <b><?=formatMoney($billingSummary['c'])?></b>
        </div>
    </div>

    <div class="billing-toolbar">
        <form method="get" class="search">
            <input
                type="search"
                name="s"
                value="<?=escapeHtml($searchTerm)?>"
                placeholder="Search by patient name..."
                aria-label="Search by patient name"
            >

            <select name="st" aria-label="Filter by payment status">
                <?php
                foreach ([
                    'all' => 'All Statuses',
                    'unpaid' => 'Unpaid',
                    'partial' => 'Partial',
                    'paid' => 'Paid'
                ] as $statusValue => $statusLabel) {
                    echo '<option value="' . $statusValue . '" ' .
                        ($paymentStatus == $statusValue ? 'selected' : '') .
                        '>' . $statusLabel . '</option>';
                }
                ?>
            </select>

            <button class="btn" type="submit">Filter</button>
        </form>
    </div>

    <div class="billing-table-card">
        <div class="billing-table-heading">
            <strong>Billing Records</strong>
        </div>

        <div class="billing-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Services</th>
                        <th>Value</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($billingRecords): ?>
                        <?php foreach ($billingRecords as $billingRecord): ?>
                            <tr>
                                <td><?=escapeHtml($billingRecord['treatment_date'])?></td>
                                <td class="patient-name"><?=escapeHtml($billingRecord['name'])?></td>
                                <td><?=escapeHtml($billingRecord['services'])?></td>
                                <td class="money"><?=formatMoney($billingRecord['value_of_work'])?></td>
                                <td class="money"><?=formatMoney($billingRecord['amount_paid'])?></td>
                                <td class="money"><?=formatMoney($billingRecord['balance'])?></td>
                                <td>
                                    <?=getPaymentStatusBadge(
                                        $billingRecord['value_of_work'],
                                        $billingRecord['amount_paid'],
                                        $billingRecord['balance']
                                    )?>
                                </td>
                                <td class="nw">
                                    <?php if ($billingRecord['balance'] > 0): ?>
                                        <a class="sm" href="payment_form.php?treatment_id=<?=$billingRecord['id']?>&ret=<?=urlencode($returnUrl)?>">Pay</a>
                                    <?php endif; ?>
                                    <a class="sm" href="billing_view.php?id=<?=$billingRecord['id']?>">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="billing-empty">
                                No billing records found. Billing is generated from Treatment Records (add or edit treatments in Clinical Records).
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
renderPageFooter();
