<?php
require 'includes/layout.php';
requireLogin();

$patientId = (int)($_GET['id'] ?? 0);
$patientRecord = $patientId
    ? runQuery('SELECT * FROM patients WHERE id=?', [$patientId])->fetch()
    : [];

if ($patientId && !$patientRecord) {
    header('Location: patients.php');
    exit;
}

$returnUrl = getReturnUrl(
    $patientId ? 'patient_view.php?id=' . $patientId : 'patients.php'
);

$patientFields = [
    'name',
    'birthday',
    'sex',
    'civil_status',
    'occupation',
    'address',
    'contact',
    'referred_by'
];

// every field is required except "Referred By"
$requiredFields = [
    'name' => 'Name',
    'birthday' => 'Birthday',
    'sex' => 'Sex',
    'civil_status' => 'Civil Status',
    'occupation' => 'Occupation',
    'address' => 'Address',
    'contact' => 'Contact No.',
    'reg_date' => 'Date Registered'
];

$currentDate = date('Y-m-d');

// earliest existing record of this patient (a patient can't be registered after their first record)
$earliestPatientRecordDate = $patientId
    ? runQuery(
        'SELECT MIN(d) FROM (
            SELECT record_date d FROM medical_history WHERE patient_id=?
            UNION ALL
            SELECT exam_date FROM examinations WHERE patient_id=?
            UNION ALL
            SELECT treatment_date FROM treatments WHERE patient_id=?
        ) x',
        [$patientId, $patientId, $patientId]
    )->fetchColumn()
    : null;

$missingFields = [];
$validationErrors = [];
$duplicatePatients = [];

$formData = $patientRecord ?: [];
$formData['reg_date'] = $patientRecord
    ? substr($patientRecord['created_at'], 0, 10)
    : $currentDate;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $submittedData = [];

    foreach ($patientFields as $fieldName) {
        $submittedData[$fieldName] = trim($_POST[$fieldName] ?? '');
    }

    $submittedData['reg_date'] = trim($_POST['reg_date'] ?? '');

    foreach ($requiredFields as $fieldName => $fieldLabel) {
        if ($submittedData[$fieldName] === '') {
            $missingFields[$fieldName] = $fieldLabel;
        }
    }

    if (
        $submittedData['contact'] !== '' &&
        !preg_match('/^[0-9]{11}$/', $submittedData['contact'])
    ) {
        $validationErrors['contact'] =
            'Contact No. must be exactly 11 digits (numbers only).';
    }

    $registrationDate = $submittedData['reg_date'];

    if ($registrationDate !== '') {
        $parsedRegistrationDate = DateTime::createFromFormat(
            'Y-m-d',
            $registrationDate
        );

        if (
            !$parsedRegistrationDate ||
            $parsedRegistrationDate->format('Y-m-d') !== $registrationDate
        ) {
            $validationErrors['reg_date'] =
                'Date Registered is not a valid date.';
        } elseif ($registrationDate > $currentDate) {
            $validationErrors['reg_date'] =
                'Date Registered cannot be in the future.';
        } elseif (
            $earliestPatientRecordDate &&
            $registrationDate > $earliestPatientRecordDate
        ) {
            $validationErrors['reg_date'] =
                'Date Registered cannot be later than this patient’s earliest record (' .
                $earliestPatientRecordDate . ').';
        }
    }

    // New registrations: warn when a patient with the same name and birthday already exists
    // (archived patients included). "Save as new patient anyway" skips this check.
    if (!$missingFields && !$validationErrors && !$patientId && empty($_POST['confirm_duplicate'])) {
        $duplicatePatients = runQuery(
            'SELECT id,name,birthday,archived FROM patients WHERE birthday=? AND LOWER(TRIM(name))=?',
            [
                $submittedData['birthday'],
                mb_strtolower(preg_replace('/\\s+/', ' ', $submittedData['name']))
            ]
        )->fetchAll();
    }

    if (!$missingFields && !$validationErrors && !$duplicatePatients) {
        $patientValues = array_map(
            fn($fieldName) => $submittedData[$fieldName] !== ''
                ? $submittedData[$fieldName]
                : null,
            $patientFields
        );

        $registrationDateTime = $registrationDate . ' ' .
            (($patientId && $patientRecord)
                ? (substr($patientRecord['created_at'], 11, 8) ?: '00:00:00')
                : date('H:i:s'));

        if ($patientId) {
            runQuery(
                'UPDATE patients SET ' .
                implode('=?,', $patientFields) .
                '=?,created_at=? WHERE id=?',
                [...$patientValues, $registrationDateTime, $patientId]
            );
        } else {
            runQuery(
                'INSERT INTO patients(' .
                implode(',', $patientFields) .
                ',created_at) VALUES(?,?,?,?,?,?,?,?,?)',
                [...$patientValues, $registrationDateTime]
            );

            $patientId = getLastInsertId();
            $returnUrl = 'patient_view.php?id=' . $patientId;
        }

        setFlashMessage('Patient saved successfully.');
        header('Location: ' . $returnUrl);
        exit;
    }

    $formData = array_merge($formData, $submittedData);

    // keep what was typed so nothing has to be re-entered
}

renderPageHeader(
    $patientRecord ? 'Edit Patient' : 'Add Patient',
    'patients'
);

$getPatientField = fn($fieldName) => escapeHtml($formData[$fieldName] ?? '');

$getFieldClass = fn($fieldName, $baseClass = '') =>
    trim(
        $baseClass .
        (isset($missingFields[$fieldName]) || isset($validationErrors[$fieldName])
            ? ' bad'
            : '')
    );

$validationMessages = [];

if ($missingFields) {
    $validationMessages[] =
        'Missing: <strong>' .
        escapeHtml(implode(', ', $missingFields)) .
        '</strong> (only “Referred By” can be left blank).';
}

if ($validationErrors) {
    $validationMessages[] = escapeHtml(implode(' ', $validationErrors));
}
?>

<style>
    .form input::placeholder {
        color: #a3adbb;
        font-weight: 400;
        opacity: 1
    }

    .form label small {
        display: block;
        margin-top: 4px;
        font-size: 12px
    }

    .req {
        color: #C45B55;
        font-weight: 700
    }

    .opt {
        color: var(--mut);
        font-weight: 400;
        font-size: 12px
    }

    .warn {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        background: #FDECEA;
        border: 1px solid #F3C2BD;
        color: #8F2A2A;
        padding: 13px 16px;
        border-radius: 10px;
        margin-bottom: 16px
    }

    .warn[hidden] {
        display: none
    }

    .warn svg {
        width: 22px;
        height: 22px;
        flex: none;
        margin-top: 1px
    }

    .warn b {
        display: block;
        margin-bottom: 2px
    }

    .warn span {
        font-size: 14px
    }

    .form label.bad {
        color: #B3302B
    }

    .form label.bad small, .form small.w {
        color: #B3302B
    }

    #ccount:empty {
        display: none
    }

    .form label.bad input, .form label.bad select {
        border-color: #C45B55;
        background: #FFF6F5;
        box-shadow: 0 0 0 3px rgba(196, 91, 85, .14)
    }
</style>

<a class="back" href="<?=escapeHtml($returnUrl)?>">← Back</a>

<?php if ($duplicatePatients): ?>
<div class="dup-warn" role="alert">
    <b>This patient may already be registered.</b>
    <p>A patient with the same name and birthday already exists:</p>
    <ul>
        <?php foreach ($duplicatePatients as $duplicate): ?>
            <li>
                <b><?=formatPatientCode($duplicate['id'])?></b> · <?=escapeHtml($duplicate['name'])?> · <?=escapeHtml($duplicate['birthday'])?>
                <?php if ($duplicate['archived']): ?>
                    <span class="chip">Archived</span> restore this patient from Patients › Archived instead of registering again.
                <?php endif; ?>
                <a class="sm" href="patient_view.php?id=<?=$duplicate['id']?>">View</a>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="actions">
        <a class="btn out" href="patients.php">Cancel</a>
        <button class="btn" type="submit" form="pf" name="confirm_duplicate" value="1">Save as new patient anyway</button>
    </div>
</div>
<?php endif; ?>

<form method="post" class="card form" id="pf" novalidate>
    <?=createReturnUrlField($returnUrl)?>

    <div class="warn" id="warn" role="alert"<?=($missingFields || $validationErrors) ? '' : ' hidden'?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div><b>Please check the form before saving.</b><span id="warntxt"><?=implode(' ', $validationMessages)?></span></div>
    </div>

    <div class="cols">
        <label class="<?=$getFieldClass('name', 'w2')?>">Name <span class="req">*</span><input name="name" value="<?=$getPatientField('name')?>" placeholder="First name, Middle name, Last name (e.g. Maria Elena Santos)" required></label>

        <label class="<?=$getFieldClass('birthday')?>">Birthday <span class="req">*</span><input type="date" name="birthday" value="<?=$getPatientField('birthday')?>" required></label>

        <label class="<?=$getFieldClass('sex')?>">Sex <span class="req">*</span><select name="sex" required><?php
            foreach (['', 'Female', 'Male'] as $optionValue) {
                echo '<option value="' . escapeHtml($optionValue) . '" ' .
                    (($formData['sex'] ?? '') == $optionValue ? 'selected' : '') .
                    '>' . ($optionValue === '' ? 'Select sex' : $optionValue) .
                    '</option>';
            }
        ?></select></label>

        <label class="<?=$getFieldClass('civil_status')?>">Civil Status <span class="req">*</span><select name="civil_status" required><?php
            foreach (['', 'Single', 'Married', 'Widowed', 'Separated'] as $optionValue) {
                echo '<option value="' . escapeHtml($optionValue) . '" ' .
                    (($formData['civil_status'] ?? '') == $optionValue ? 'selected' : '') .
                    '>' . ($optionValue === '' ? 'Select civil status' : $optionValue) .
                    '</option>';
            }
        ?></select></label>

        <label class="<?=$getFieldClass('occupation')?>">Occupation <span class="req">*</span><input name="occupation" value="<?=$getPatientField('occupation')?>" placeholder="e.g. Teacher, Student, Driver" required></label>

        <label class="<?=$getFieldClass('address', 'w2')?>">Address <span class="req">*</span><input name="address" value="<?=$getPatientField('address')?>" placeholder="Barangay, City/Municipality, Province (e.g. Brgy. Parian, Calamba City, Laguna)" required><small class="muted">Use this format so the location report counts the patient correctly.</small></label>

        <label class="<?=$getFieldClass('contact')?>">Contact No. <span class="req">*</span><input name="contact" value="<?=$getPatientField('contact')?>" placeholder="e.g. 09171234567" inputmode="numeric" autocomplete="tel" required><small class="muted" id="ccount"></small></label>

        <label>Referred By <span class="opt">(optional)</span><input name="referred_by" value="<?=$getPatientField('referred_by')?>" placeholder="e.g. Walk-in, Facebook, Friend"></label>

        <label class="<?=$getFieldClass('reg_date')?>">Date Registered <span class="req">*</span><input type="date" name="reg_date" value="<?=$getPatientField('reg_date')?>" max="<?=$currentDate?>" required><small class="muted">The date the patient first came to the clinic.</small></label>
    </div>

    <div class="actions">
        <a class="btn out" href="<?=escapeHtml($returnUrl)?>">Cancel</a>
        <button class="btn">Save</button>
    </div>
</form>

<script>
(function() {
    var patientForm = document.getElementById('pf');
    var warningBox = document.getElementById('warn');
    var warningText = document.getElementById('warntxt');

    var requiredFields = {
        name: 'Name',
        birthday: 'Birthday',
        sex: 'Sex',
        civil_status: 'Civil Status',
        occupation: 'Occupation',
        address: 'Address',
        contact: 'Contact No.',
        reg_date: 'Date Registered'
    };

    var currentDate = '<?=$currentDate?>';
    var registrationDateInput = patientForm.elements.reg_date;

    var contactInput = patientForm.elements.contact;
    var contactCount = document.getElementById('ccount');
    var contactLabel = contactInput.closest('label');

    function count() {
        var digitCount = contactInput.value.length;

        contactCount.className = 'muted';

        if (digitCount > 11) {
            contactCount.textContent =
                'Too many digits (' + digitCount +
                '). Contact No. must be exactly 11 digits.';

            contactCount.className = 'muted w';
            contactLabel.classList.add('bad');

        } else if (digitCount > 0 && digitCount < 11) {
            contactCount.textContent =
                'Too few digits (' + digitCount +
                ' of 11). Contact No. must be exactly 11 digits.';

            contactCount.className = 'muted w';

        } else {
            contactCount.textContent = '';

            if (digitCount === 11) {
                contactLabel.classList.remove('bad');
            }
        }
    }

    contactInput.addEventListener('input', function() {
        var cleanedContact = contactInput.value.replace(/\D/g, '');

        if (cleanedContact !== contactInput.value) {
            contactInput.value = cleanedContact;
        }

        count();
    });

    count();

    patientForm.addEventListener('submit', function(event) {
        var missingFields = [];
        var firstInvalidField = null;
        var invalidContact = false;

        Object.keys(requiredFields).forEach(function(fieldName) {
            var fieldElement = patientForm.elements[fieldName];
            var fieldLabel = fieldElement.closest('label');
            var isEmpty = !fieldElement.value.trim();

            fieldLabel.classList.toggle('bad', isEmpty);

            if (isEmpty) {
                missingFields.push(requiredFields[fieldName]);

                if (!firstInvalidField) {
                    firstInvalidField = fieldElement;
                }
            }
        });

        if (
            contactInput.value &&
            !/^[0-9]{11}$/.test(contactInput.value)
        ) {
            invalidContact = true;
            contactLabel.classList.add('bad');

            if (!firstInvalidField) {
                firstInvalidField = contactInput;
            }
        }

        var invalidDate = false;

        if (
            registrationDateInput.value &&
            registrationDateInput.value > currentDate
        ) {
            invalidDate = true;
            registrationDateInput.closest('label').classList.add('bad');

            if (!firstInvalidField) {
                firstInvalidField = registrationDateInput;
            }
        }

        if (missingFields.length || invalidContact || invalidDate) {
            event.preventDefault();

            var messageParts = [];

            if (missingFields.length) {
                messageParts.push(
                    'Missing: <strong>' +
                    missingFields.join(', ') +
                    '</strong> (only “Referred By” can be left blank).'
                );
            }

            if (invalidContact) {
                messageParts.push(
                    'Contact No. must be exactly 11 digits (numbers only).'
                );
            }

            if (invalidDate) {
                messageParts.push(
                    'Date Registered cannot be in the future.'
                );
            }

            warningText.innerHTML = messageParts.join(' ');
            warningBox.hidden = false;

            warningBox.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            firstInvalidField.focus({
                preventScroll: true
            });
        }
    });

    function clear(event) {
        var fieldLabel = event.target.closest &&
            event.target.closest('label');

        if (!fieldLabel || event.target === contactInput) {
            return;
        }

        if (event.target.value && event.target.value.trim()) {
            fieldLabel.classList.remove('bad');
        }
    }

    patientForm.addEventListener('input', clear);
    patientForm.addEventListener('change', clear);
})();
</script>

<?php
renderPageFooter();