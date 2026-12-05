<?php

require 'includes/layout.php';

requireLogin();

$treatmentId = (int)($_GET['id'] ?? 0);

$treatmentRecord = runQuery(
    'SELECT t.*,p.name pname
     FROM treatments t
     JOIN patients p ON p.id=t.patient_id
     WHERE t.id=?',
    [$treatmentId]
)->fetch();

if (!$treatmentRecord) {
    header('Location: billing.php');
    exit;
}

renderPageHeader('Billing Details', 'billing');

$returnUrl = getCurrentUrl();

$paymentRecords = runQuery(
    'SELECT *
     FROM payments
     WHERE treatment_id=?
     ORDER BY payment_date DESC,id DESC',
    [$treatmentId]
)->fetchAll();

?>

<a class="back" href="billing.php">← Back to Billing</a>

<style>
    .pay-table .sm.ed {
        display: none;
    }
</style>

<div class="card prof">
    <div>
        <h2>
            <?=escapeHtml($treatmentRecord['pname'])?>
        </h2>

        <span class="muted">
            <?=formatPatientCode($treatmentRecord['patient_id'])?> ·
            <?=escapeHtml($treatmentRecord['treatment_date'])?> ·
            <?=escapeHtml($treatmentRecord['services'])?>
        </span>
    </div>
</div>

<div class="stats s3">

    <div class="card stat">
        <span>Value of Work</span>
        <b>
            <?=formatMoney($treatmentRecord['value_of_work'])?>
        </b>
    </div>

    <div class="card stat">
        <span>Amount Paid</span>
        <b>
            <?=formatMoney($treatmentRecord['amount_paid'])?>
        </b>
    </div>

    <div class="card stat">
        <span>
            Balance
            <?=getPaymentStatusBadge(
                $treatmentRecord['value_of_work'],
                $treatmentRecord['amount_paid'],
                $treatmentRecord['balance']
            )?>
        </span>

        <b>
            <?=formatMoney($treatmentRecord['balance'])?>
        </b>
    </div>

</div>

<?php

$treatmentItemsTable = renderTreatmentItemsTable(
    $treatmentId,
    $treatmentRecord['value_of_work']
);

if ($treatmentItemsTable) {
    echo '<div class="card tbl">' .
        $treatmentItemsTable .
        '</div>';
}

?>

<div class="card tbl">

    <div class="bar">
        <h3>Payment History</h3>

        <?=$treatmentRecord['balance'] > 0
            ? '<a class="btn" href="payment_form.php?treatment_id=' .
                $treatmentId .
                '&ret=' . urlencode($returnUrl) .
                '">+ Record Payment</a>'
            : '<span class="tag">Fully paid</span>'?>
    </div>

    <table class="pay-table">
        <tr>
            <th>Date</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Notes</th>
            <th>Actions</th>
        </tr>

        <?php

        foreach ($paymentRecords as $paymentRecord) {
            echo '<tr><td>' .
                $paymentRecord['payment_date'] .
                '</td><td>' .
                formatMoney($paymentRecord['amount']) .
                '</td><td>' .
                escapeHtml($paymentRecord['method']) .
                '</td><td>' .
                escapeHtml($paymentRecord['notes']) .
                '</td><td class="nw"><a class="sm" href="payment_receipt.php?id=' .
                $paymentRecord['id'] .
                '">Receipt</a> ' .
                createRecordActions(
                    '',
                    'payment_form.php?id=' . $paymentRecord['id'],
                    'payment',
                    $paymentRecord['id'],
                    $returnUrl
                ) .
                '</td></tr>';
        }

        if (!$paymentRecords) {
            echo '<tr><td colspan="5" class="muted">' .
                'No payments recorded yet.' .
                '</td></tr>';
        }

        ?>

    </table>
</div>

<?php

renderPageFooter();

?>