<?php
require 'includes/layout.php';
requireLogin();

$paymentId = (int)($_GET['id'] ?? 0);

$paymentRecord = $paymentId
    ? runQuery(
        'SELECT * FROM payments WHERE id = ?',
        [$paymentId]
    )->fetch()
    : null;

if ($paymentId && !$paymentRecord) {
    header('Location: billing.php');
    exit;
}

$treatmentId = $paymentRecord
    ? (int)$paymentRecord['treatment_id']
    : (int)($_GET['treatment_id'] ?? 0);

$treatmentRecord = runQuery(
    'SELECT t.*, p.name pname
     FROM treatments t
     JOIN patients p ON p.id = t.patient_id
     WHERE t.id = ?',
    [$treatmentId]
)->fetch();

if (!$treatmentRecord) {
    header('Location: billing.php');
    exit;
}

$returnUrl = getReturnUrl('billing_view.php?id=' . $treatmentId);
$paymentError = '';

$maximumAmount = (float)$treatmentRecord['balance'] +
    ($paymentRecord ? (float)$paymentRecord['amount'] : 0);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $paymentAmount = round((float)$_POST['amount'], 2);

    if ($paymentAmount <= 0) {
        $paymentError = 'Amount must be greater than zero.';
    } elseif ($paymentAmount > $maximumAmount + 0.001) {
        $paymentError = 'Amount exceeds the remaining balance of ' .
            formatMoney($maximumAmount) . '.';
    } else {
        $paymentData = [
            $_POST['payment_date'],
            $paymentAmount,
            $_POST['method'],
            $_POST['notes']
        ];

        if ($paymentRecord) {
            runQuery(
                'UPDATE payments
                 SET payment_date = ?, amount = ?, method = ?, notes = ?
                 WHERE id = ?',
                [...$paymentData, $paymentId]
            );

            runQuery(
                'UPDATE treatments
                 SET amount_paid = amount_paid - ? + ?
                 WHERE id = ?',
                [$paymentRecord['amount'], $paymentAmount, $treatmentId]
            );
        } else {
            runQuery(
                'INSERT INTO payments(
                    payment_date,
                    amount,
                    method,
                    notes,
                    treatment_id,
                    patient_id
                )
                VALUES(?, ?, ?, ?, ?, ?)',
                [...$paymentData, $treatmentId, $treatmentRecord['patient_id']]
            );

            runQuery(
                'UPDATE treatments
                 SET amount_paid = amount_paid + ?
                 WHERE id = ?',
                [$paymentAmount, $treatmentId]
            );
        }

        updateTreatmentBalance($treatmentId);
        setFlashMessage('Payment saved.');

        header('Location: ' . $returnUrl);
        exit;
    }
}

renderPageHeader(
    $paymentRecord ? 'Edit Payment' : 'Record Payment',
    'billing'
);

$getPaymentField = fn($fieldName, $defaultValue = '') =>
    escapeHtml($_POST[$fieldName] ?? $paymentRecord[$fieldName] ?? $defaultValue);
?>

<a class="back" href="<?=escapeHtml($returnUrl)?>">← Back</a>

<p class="muted">
    Patient: <b><?=escapeHtml($treatmentRecord['pname'])?></b>
    · <?=escapeHtml($treatmentRecord['services'])?>
    · Remaining balance: <b><?=formatMoney($maximumAmount)?></b>
</p>

<form method="post" class="card form">
    <?=createReturnUrlField($returnUrl)?>

    <?php
    if ($paymentError) {
        echo '<div class="err">' . escapeHtml($paymentError) . '</div>';
    }
    ?>

    <div class="cols">
        <label>
            Date *
            <input type="date" name="payment_date" value="<?=$getPaymentField('payment_date', date('Y-m-d'))?>" required>
        </label>

        <label>
            Amount (₱) *
            <input type="number" step="0.01" min="0.01" max="<?=$maximumAmount?>" name="amount" value="<?=$getPaymentField('amount', $maximumAmount)?>" required>
        </label>

        <label>
            Method
            <select name="method">
                <?php
                foreach (getPaymentMethods() as $paymentMethod) {
                    echo '<option ' .
                        ($getPaymentField('method', 'Cash') == escapeHtml($paymentMethod) ? 'selected' : '') .
                        '>' .
                        escapeHtml($paymentMethod) .
                        '</option>';
                }
                ?>
            </select>
        </label>

        <label class="w2">
            Notes
            <input name="notes" value="<?=$getPaymentField('notes')?>">
        </label>
    </div>

    <div class="actions">
        <a class="btn out" href="<?=escapeHtml($returnUrl)?>">Cancel</a>
        <button class="btn">Save</button>
    </div>
</form>

<?php
renderPageFooter();
?>