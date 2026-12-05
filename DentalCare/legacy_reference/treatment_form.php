<?php
require 'includes/layout.php';
requireLogin();

$treatmentId = (int)($_GET['id'] ?? 0);

$treatmentRecord = $treatmentId
    ? runQuery('SELECT * FROM treatments WHERE id=?', [$treatmentId])->fetch()
    : null;

if ($treatmentId && !$treatmentRecord) {
    header('Location: clinical_records.php?tab=treatment');
    exit;
}

$patientId = $treatmentRecord
    ? (int)$treatmentRecord['patient_id']
    : (int)($_GET['patient_id'] ?? 0);

$patientRecord = runQuery(
    'SELECT * FROM patients WHERE id=?',
    [$patientId]
)->fetch();

if (!$patientRecord) {
    header('Location: clinical_records.php?tab=treatment');
    exit;
}

$returnUrl = getReturnUrl(
    $treatmentId
        ? "record_view.php?t=treatment&id=$treatmentId"
        : 'clinical_records.php?tab=treatment'
);

$selectedServices = [];

if ($treatmentId) {
    foreach (
        runQuery(
            'SELECT service_id,fee FROM treatment_services WHERE treatment_id=?',
            [$treatmentId]
        )->fetchAll() as $serviceRecord
    ) {
        $selectedServices[(int)$serviceRecord['service_id']] =
            (float)$serviceRecord['fee'];
    }
}

$availableServices = getServices('active', array_keys($selectedServices));

$hasExistingPayments = $treatmentId &&
    (int)runQuery(
        'SELECT COUNT(*) FROM payments WHERE treatment_id=?',
        [$treatmentId]
    )->fetchColumn() > 0;

// payments exist -> manage them in Billing
$treatmentError = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $selectedServiceIds = array_map(
        'intval',
        (array)($_POST['svc'] ?? [])
    );

    $submittedFees = (array)($_POST['fee'] ?? []);
    $serviceNames = [];
    $treatmentServiceFees = [];
    $totalValueOfWork = 0.0;

    foreach ($availableServices as $serviceRecord) {
        $serviceId = (int)$serviceRecord['id'];

        if (in_array($serviceId, $selectedServiceIds, true)) {
            $serviceFee = max(
                0,
                round((float)($submittedFees[$serviceId] ?? 0), 2)
            );

            $treatmentServiceFees[$serviceId] = $serviceFee;
            $serviceNames[] = $serviceRecord['name'];
            $totalValueOfWork += $serviceFee;
        }
    }

    $otherServiceName = trim($_POST['other_services'] ?? '');

    $otherServiceFee = $otherServiceName === ''
        ? 0
        : max(0, round((float)($_POST['other_fee'] ?? 0), 2));

    if ($otherServiceName !== '') {
        $serviceNames[] = $otherServiceName;
    }

    $totalValueOfWork = round(
        $totalValueOfWork + $otherServiceFee,
        2
    );

    $amountPaid = $hasExistingPayments
        ? (float)$treatmentRecord['amount_paid']
        : max(0, round((float)($_POST['amount_paid'] ?? 0), 2));

    if (!$serviceNames) {
        $treatmentError = 'Please select at least one service (or type another service).';
    } elseif ($amountPaid > $totalValueOfWork + 0.001) {
        $treatmentError = 'Amount paid (' .
            formatMoney($amountPaid) .
            ') cannot be more than the Value of Work (' .
            formatMoney($totalValueOfWork) .
            ').';
    } else {
        $paymentMethod = in_array(
            $_POST['pay_method'] ?? '',
            getPaymentMethods(),
            true
        )
            ? $_POST['pay_method']
            : 'Cash';

        $treatmentData = [
            $_POST['treatment_date'],
            trim($_POST['tooth_no'] ?? ''),
            implode(', ', $serviceNames),
            trim($_POST['dentist'] ?? ''),
            $totalValueOfWork,
            $amountPaid,
            max(0, $totalValueOfWork - $amountPaid),
            isset($_POST['signed']) ? 1 : 0
        ];

        $databaseConnection = getDatabaseConnection();
        $databaseConnection->beginTransaction();

        try {
            if ($treatmentId) {
                runQuery(
                    'UPDATE treatments
                    SET treatment_date=?,tooth_no=?,services=?,dentist=?,
                        value_of_work=?,amount_paid=?,balance=?,signed=?
                    WHERE id=?',
                    [...$treatmentData, $treatmentId]
                );

                runQuery(
                    'DELETE FROM treatment_services WHERE treatment_id=?',
                    [$treatmentId]
                );
            } else {
                runQuery(
                    'INSERT INTO treatments(
                        treatment_date,tooth_no,services,dentist,
                        value_of_work,amount_paid,balance,signed,patient_id
                    ) VALUES(?,?,?,?,?,?,?,?,?)',
                    [...$treatmentData, $patientId]
                );

                $treatmentId = getLastInsertId();

                if ($amountPaid > 0) {
                    // The note reflects whether the amount paid covers the full treatment fee.
                    $paymentNote = ($amountPaid >= $totalValueOfWork - 0.009)
                        ? 'Fully paid'
                        : 'Partial payment';

                    runQuery(
                        'INSERT INTO payments(
                            treatment_id,patient_id,payment_date,amount,method,notes
                        ) VALUES(?,?,?,?,?,?)',
                        [
                            $treatmentId,
                            $patientId,
                            $_POST['treatment_date'],
                            $amountPaid,
                            $paymentMethod,
                            $paymentNote
                        ]
                    );
                }
            }

            foreach ($treatmentServiceFees as $serviceId => $serviceFee) {
                runQuery(
                    'INSERT INTO treatment_services(treatment_id,service_id,fee) VALUES(?,?,?)',
                    [$treatmentId, $serviceId, $serviceFee]
                );
            }

            $databaseConnection->commit();
        } catch (Exception $exception) {
            $databaseConnection->rollBack();
            throw $exception;
        }

        setFlashMessage('Treatment record saved.');
        header('Location: ' . $returnUrl);
        exit;
    }
}

// values shown in the form (posted values if validation failed, otherwise the saved record)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $formData = $_POST;

    $formData['svc'] = array_map(
        'intval',
        (array)($_POST['svc'] ?? [])
    );

    $formData['fee'] = (array)($_POST['fee'] ?? []);

    if ($hasExistingPayments) {
        $formData['amount_paid'] = $treatmentRecord['amount_paid'];
    }
} else {
    $otherServices = [];

    if ($treatmentRecord) {
        $knownServiceNames = [];

        foreach ($availableServices as $serviceRecord) {
            if (isset($selectedServices[(int)$serviceRecord['id']])) {
                $knownServiceNames[] = $serviceRecord['name'];
            }
        }

        $otherServices = array_values(
            array_diff(
                array_filter(
                    array_map(
                        'trim',
                        explode(',', $treatmentRecord['services'])
                    )
                ),
                $knownServiceNames
            )
        );
    }

    $formData = [
        'treatment_date' => $treatmentRecord['treatment_date'] ?? date('Y-m-d'),
        'tooth_no' => $treatmentRecord['tooth_no'] ?? '',
        'dentist' => $treatmentRecord['dentist'] ?? $_SESSION['u']['full_name'],
        'other_services' => implode(', ', $otherServices),
        'other_fee' => $treatmentRecord
            ? max(0, (float)$treatmentRecord['value_of_work'] - array_sum($selectedServices))
            : 0,
        'amount_paid' => $treatmentRecord['amount_paid'] ?? 0,
        'signed' => $treatmentRecord['signed'] ?? 0,
        'svc' => array_keys($selectedServices),
        'fee' => $selectedServices
    ];
}

$getFormValue = fn($fieldName, $defaultValue = '') =>
    escapeHtml($formData[$fieldName] ?? $defaultValue);

$formatMoneyValue = fn($amount) =>
    number_format((float)$amount, 2, '.', '');

renderPageHeader(
    $treatmentId ? 'Edit Treatment Record' : 'Add Treatment Record',
    'clinical'
);
?>

<a class="back" href="<?=escapeHtml($returnUrl)?>">← Back</a>

<p class="muted">
    Patient: <b><?=escapeHtml($patientRecord['name'])?></b>
    (<?=formatPatientCode($patientId)?>)
</p>

<form method="post" class="card form" id="tform">
    <?=createReturnUrlField($returnUrl)?>

    <?php
    if ($treatmentError) {
        echo '<div class="err">' . escapeHtml($treatmentError) . '</div>';
    }
    ?>

    <div class="cols">
        <label>
            Date *
            <input
                type="date"
                name="treatment_date"
                value="<?=$getFormValue('treatment_date')?>"
                required
            >
        </label>

        <label>
            Tooth #
            <input name="tooth_no" value="<?=$getFormValue('tooth_no')?>" placeholder="e.g., 16">
        </label>

        <label>
            Dentist
            <input name="dentist" value="<?=$getFormValue('dentist')?>">
        </label>
        
    </div>

    <h3>
        Services Rendered *
        <small class="muted">(tick every service performed; fees can be adjusted)</small>
    </h3>

    <div class="svcs">
        <?php
        foreach ($availableServices as $serviceRecord) {
            $serviceId = (int)$serviceRecord['id'];
            $isSelected = in_array($serviceId, $formData['svc'], true);

            echo '<div class="svc ' .
                ($isSelected ? 'on' : '') .
                '"><label class="chk"><input type="checkbox" class="sv" name="svc[]" value="' .
                $serviceId .
                '" ' .
                ($isSelected ? 'checked' : '') .
                '> ' .
                escapeHtml($serviceRecord['name']) .
                ($serviceRecord['active'] ? '' : ' (inactive)') .
                '</label>' .
                '<input type="number" step="0.01" min="0" class="fee" name="fee[' .
                $serviceId .
                ']" value="' .
                $formatMoneyValue($formData['fee'][$serviceId] ?? $serviceRecord['default_fee']) .
                '" data-def="' .
                $formatMoneyValue($serviceRecord['default_fee']) .
                '" aria-label="Fee for ' .
                escapeHtml($serviceRecord['name']) .
                '" ' .
                ($isSelected ? '' : 'disabled') .
                '></div>';
        }
        ?>
    </div>

    <div class="cols">
        <label class="w2">
            Other service (not in the list above)
            <input name="other_services" maxlength="150" value="<?=$getFormValue('other_services')?>" placeholder="Optional">
        </label>

        <label>
            Fee for other service (₱)
            <input type="number" step="0.01" min="0" id="ofee" name="other_fee" value="<?=$formatMoneyValue($formData['other_fee'] ?? 0)?>">
        </label>
    </div>

    <h3>Billing</h3>

    <div class="cols">
        <label>
            Value of Work (₱)
            <input id="val" readonly>
        </label>

        <label>
            Amount Paid (₱)
            <input type="number" step="0.01" min="0" id="paid" name="amount_paid" value="<?=$formatMoneyValue($formData['amount_paid'] ?? 0)?>" <?=$hasExistingPayments ? 'readonly' : ''?>>
        </label>

        <label>
            Balance (₱)
            <input id="bal" readonly>
        </label>

        <?php
        if (!$treatmentId) {
            echo '<label>Payment method<select name="pay_method">';

            foreach (getPaymentMethods() as $paymentMethodOption) {
                echo '<option ' .
                    (($formData['pay_method'] ?? 'Cash') == $paymentMethodOption ? 'selected' : '') .
                    '>' .
                    escapeHtml($paymentMethodOption) .
                    '</option>';
            }

            echo '</select></label>';
        }
        ?>
    </div>

    <label class="chk">
        <input type="checkbox" name="signed" <?=!empty($formData['signed']) ? 'checked' : ''?>>
        Patient has signed for this treatment
    </label>

    <div class="actions">
        <a class="btn out" href="<?=escapeHtml($returnUrl)?>">Cancel</a>
        <button class="btn">Save</button>
    </div>
</form>

<?php
renderPageFooter();
?>