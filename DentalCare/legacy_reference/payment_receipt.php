<?php
require 'includes/layout.php';
requireLogin();

$paymentId = (int)($_GET['id'] ?? 0);

$payment = runQuery(
    'SELECT y.*,
        t.treatment_date, t.services, t.tooth_no, t.dentist, t.value_of_work,
        p.name pname
     FROM payments y
     JOIN treatments t ON t.id=y.treatment_id
     JOIN patients p ON p.id=y.patient_id
     WHERE y.id=?',
    [$paymentId]
)->fetch();

if (!$payment) {
    setFlashMessage('Payment not found.');
    header('Location: billing.php');
    exit;
}

// total paid up to and including this payment, so the receipt shows the balance after it
$paidThroughThisPayment = (float)runQuery(
    'SELECT IFNULL(SUM(amount),0) FROM payments
     WHERE treatment_id=? AND (payment_date<? OR (payment_date=? AND id<=?))',
    [$payment['treatment_id'], $payment['payment_date'], $payment['payment_date'], $paymentId]
)->fetchColumn();

$balanceAfter = max(0, (float)$payment['value_of_work'] - $paidThroughThisPayment);
$receiptNumber = 'PR-' . str_pad($paymentId, 5, '0', STR_PAD_LEFT);
$formatLongDate = fn($date) => $date ? date('F j, Y', strtotime($date)) : '—';

renderPageHeader('Payment Receipt', 'billing');
?>
<style>@media print { main > h1 { display: none } }</style>

<a class="back" href="billing_view.php?id=<?=$payment['treatment_id']?>">← Back to Billing Details</a>

<div class="report-actions">
    <button class="btn out" type="button" onclick="window.print()">Print / Save as PDF</button>
</div>

<div class="receipt card">
    <div class="receipt-head">
        <h2><?=CLINIC?></h2>
        <div class="muted"><?=CLINIC_PHONE?></div>
        <h3>Acknowledgment of Payment</h3>
    </div>

    <div class="receipt-meta">
        <div><small>Receipt No.</small><b><?=$receiptNumber?></b></div>
        <div><small>Date of Payment</small><b><?=$formatLongDate($payment['payment_date'])?></b></div>
        <div><small>Patient</small><b><?=formatPatientCode($payment['patient_id'])?> · <?=escapeHtml($payment['pname'])?></b></div>
        <div><small>Treatment</small><b><?=$formatLongDate($payment['treatment_date'])?><?=$payment['tooth_no'] ? ' · Tooth ' . escapeHtml($payment['tooth_no']) : ''?></b></div>
        <div class="w2"><small>Services Rendered</small><b><?=escapeHtml($payment['services'])?></b></div>
    </div>

    <table class="receipt-sum">
        <tr><td>Amount Received</td><td class="amt"><?=formatMoney($payment['amount'])?></td></tr>
        <tr><td>Payment Method</td><td><?=escapeHtml($payment['method'])?></td></tr>
        <?php if (trim((string)$payment['notes']) !== ''): ?>
            <tr><td>Notes</td><td><?=escapeHtml($payment['notes'])?></td></tr>
        <?php endif; ?>
        <tr><td>Value of Work</td><td><?=formatMoney($payment['value_of_work'])?></td></tr>
        <tr class="bal"><td>Balance After This Payment</td><td><?=formatMoney($balanceAfter)?><?=$balanceAfter <= 0 ? ' · Fully paid' : ''?></td></tr>
    </table>

    <div class="receipt-sign">
        <div><span></span>Received by (Dentist / Clinic Staff)</div>
        <div><span></span>Patient's signature</div>
    </div>

    <p class="muted small receipt-note">
        This acknowledgment confirms a payment recorded in the DentalCare system. It is for documentation
        and monitoring only and is not an official receipt.
        Printed <?=date('F j, Y g:i A')?> by <?=escapeHtml($_SESSION['u']['full_name'])?>.
    </p>
</div>

<?php
renderPageFooter();
?>