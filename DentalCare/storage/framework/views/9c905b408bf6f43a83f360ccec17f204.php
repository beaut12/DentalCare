<?php $__env->startSection('title', ($record ? 'Edit ' : 'Add ') . ucfirst($type) . ' Record'); ?>

<?php $__env->startSection('content'); ?>

<?php
    $questions = [
        'good_health' => 'Are you in good health?',
        'rheumatic_fever' => 'Rheumatic Fever',
        'heart_condition' => 'A Heart Condition',
        'diabetes' => 'Diabetes',
        'kidney_disease' => 'Kidney Disease',
        'high_bp' => 'High Blood Pressure',
        'anemia' => 'Anemia',
        'hepatitis' => 'Hepatitis',
        'asthma' => 'Asthma',
        'epilepsy' => 'Epilepsy',
        'allergies' => 'Any allergies?',
        'penicillin' => 'Allergic to penicillin?',
        'taking_medicine' => 'Taking any medicine at present?',
        'treated_physician' => 'Being treated by a Physician?',
        'pregnant' => 'Pregnant? (women)',
        'bleeder' => 'Bleeder? (women)',
        'menstruating' => 'On menstruation today? (women)',
    ];

    $savedAnswers = $type === 'history' && $record
        ? (array) json_decode($record->answers ?? '[]', true)
        : [];

    $selectedServices = $selectedServices ?? [];
    $fees = $fees ?? [];

    $toothRows = [
        [18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28],
        [48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38],
        [55,54,53,52,51,61,62,63,64,65],
        [85,84,83,82,81,71,72,73,74,75],
    ];

    $chartData = $type === 'exam' && $record
        ? (array) json_decode($record->tooth_chart ?? '{}', true)
        : [];

    $patientCode = 'P' . str_pad($patient->id, 3, '0', STR_PAD_LEFT);

    $pageTitle = match ($type) {
        'history' => $record ? 'Edit Dental History' : 'Add Dental History',
        'exam' => $record ? 'Edit Examination Record' : 'Add Examination Record',
        default => $record ? 'Edit Treatment Record' : 'Add Treatment Record',
    };

    $treatmentTotal = (float) ($record->value_of_work ?? 0);
    $treatmentPaid = (float) ($record->amount_paid ?? 0);
    $treatmentBalance = (float) ($record->balance ?? max(0, $treatmentTotal - $treatmentPaid));
?>

<div class="clinical-form-page">

    <div class="form-heading">
        <a
            href="<?php echo e(route('clinical-records.show', ['patientId' => $patient->id, 'tab' => $type])); ?>"
            class="back-link"
        >
            <span>←</span> Back
        </a>

        <h1><?php echo e($pageTitle); ?></h1>

        <p class="patient-information">
            Patient:
            <strong><?php echo e($patient->name); ?></strong>
            <span>(<?php echo e($patientCode); ?>)</span>
        </p>
    </div>

    <div class="clinical-form-card">

        <form
            method="POST"
            action="<?php echo e($record
                ? route('records.update', [$type, $record->id])
                : route('records.store', [$patient, $type])); ?>"
            id="clinicalRecordForm"
        >
            <?php echo csrf_field(); ?>

            <?php if($record): ?>
                <?php echo method_field('PUT'); ?>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="form-error">
                    <strong>Please check the following:</strong>
                    <ul>
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            
            <?php if($type === 'history'): ?>

                <div class="form-field date-field">
                    <label for="record_date">Date <span>*</span></label>

                    <input
                        type="date"
                        id="record_date"
                        name="record_date"
                        value="<?php echo e(old('record_date', $record->record_date ?? now()->toDateString())); ?>"
                        required
                    >
                </div>

                <div class="form-section">
                    <div class="form-section-heading">
                        <h3>Medical History (please check)</h3>
                    </div>

                    <div class="history-table-wrap">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Medical Question</th>
                                    <th>Yes</th>
                                    <th>No</th>
                                    <th>Medical Question</th>
                                    <th>Yes</th>
                                    <th>No</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                    $questionList = array_values($questions);
                                    $questionKeys = array_keys($questions);
                                    $half = (int) ceil(count($questions) / 2);
                                ?>

                                <?php for($i = 0; $i < $half; $i++): ?>
                                    <?php
                                        $leftKey = $questionKeys[$i] ?? null;
                                        $rightKey = $questionKeys[$i + $half] ?? null;
                                    ?>

                                    <tr>
                                        <?php if($leftKey): ?>
                                            <td><?php echo e($questions[$leftKey]); ?></td>

                                            <td class="radio-cell">
                                                <input
                                                    type="radio"
                                                    name="answers[<?php echo e($leftKey); ?>]"
                                                    value="Yes"
                                                    <?php echo e(old('answers.'.$leftKey, $savedAnswers[$leftKey] ?? 'No') === 'Yes' ? 'checked' : ''); ?>

                                                >
                                            </td>

                                            <td class="radio-cell">
                                                <input
                                                    type="radio"
                                                    name="answers[<?php echo e($leftKey); ?>]"
                                                    value="No"
                                                    <?php echo e(old('answers.'.$leftKey, $savedAnswers[$leftKey] ?? 'No') === 'No' ? 'checked' : ''); ?>

                                                >
                                            </td>
                                        <?php else: ?>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        <?php endif; ?>

                                        <?php if($rightKey): ?>
                                            <td><?php echo e($questions[$rightKey]); ?></td>

                                            <td class="radio-cell">
                                                <input
                                                    type="radio"
                                                    name="answers[<?php echo e($rightKey); ?>]"
                                                    value="Yes"
                                                    <?php echo e(old('answers.'.$rightKey, $savedAnswers[$rightKey] ?? 'No') === 'Yes' ? 'checked' : ''); ?>

                                                >
                                            </td>

                                            <td class="radio-cell">
                                                <input
                                                    type="radio"
                                                    name="answers[<?php echo e($rightKey); ?>]"
                                                    value="No"
                                                    <?php echo e(old('answers.'.$rightKey, $savedAnswers[$rightKey] ?? 'No') === 'No' ? 'checked' : ''); ?>

                                                >
                                            </td>
                                        <?php else: ?>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="history-extra-grid">

                    <div class="form-field">
                        <label for="allergy_others">Other allergies (indicate):</label>

                        <input
                            type="text"
                            id="allergy_others"
                            name="allergy_others"
                            value="<?php echo e(old('allergy_others', $record->allergy_others ?? '')); ?>"
                        >
                    </div>

                    <div class="form-field">
                        <label for="physician_reason">If treated by physician, for what?</label>

                        <input
                            type="text"
                            id="physician_reason"
                            name="physician_reason"
                            value="<?php echo e(old('physician_reason', $record->physician_reason ?? '')); ?>"
                        >
                    </div>

                    <div class="form-field">
                        <label for="previous_extraction">Previous extraction:</label>

                        <textarea
                            id="previous_extraction"
                            name="previous_extraction"
                            rows="2"
                        ><?php echo e(old('previous_extraction', $record->previous_extraction ?? '')); ?></textarea>
                    </div>

                    <div class="form-field">
                        <label for="history_notes">Notes:</label>

                        <textarea
                            id="history_notes"
                            name="notes"
                            rows="2"
                        ><?php echo e(old('notes', $record->notes ?? '')); ?></textarea>
                    </div>

                </div>

                <label class="consent-field">
                    <input
                        type="checkbox"
                        name="consent"
                        value="1"
                        <?php echo e(old('consent', $record->consent ?? 0) ? 'checked' : ''); ?>

                    >

                    <span>
                        The patient/guardian consents to the recommended operations and/or
                        treatments necessary to restore oral and dental health, releases
                        the doctor from liability for any result, and agrees to pay for
                        all services rendered.
                    </span>
                </label>

            
            <?php elseif($type === 'exam'): ?>

                <div class="exam-top-grid">

                    <div class="form-field">
                        <label for="exam_date">Date <span>*</span></label>

                        <input
                            type="date"
                            id="exam_date"
                            name="exam_date"
                            value="<?php echo e(old('exam_date', $record->exam_date ?? now()->toDateString())); ?>"
                            required
                        >
                    </div>

                    <div class="form-field">
                        <label for="chief_complaint">Chief Complaint:</label>

                        <input
                            type="text"
                            id="chief_complaint"
                            name="chief_complaint"
                            placeholder="Enter chief complaint"
                            value="<?php echo e(old('chief_complaint', $record->chief_complaint ?? '')); ?>"
                        >
                    </div>

                </div>

                <div class="form-section">
                    <div class="form-section-heading">
                        <h3>Tooth Chart</h3>
                        <p>
                            Click a tooth to cycle:
                            Caries → Filled → Missing → Extract → Crown
                        </p>
                    </div>

                    <div class="tooth-chart-container">

                        <?php $__currentLoopData = $toothRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rowIndex => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                            <?php if($rowIndex === 0): ?>
                                <div class="tooth-group-label">Permanent Teeth</div>
                            <?php elseif($rowIndex === 2): ?>
                                <div class="tooth-group-label">Primary Teeth</div>
                            <?php endif; ?>

                            <div class="tooth-row <?php echo e($rowIndex >= 2 ? 'primary-teeth' : ''); ?>">

                                <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tooth): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $status = $chartData[$tooth] ?? '';
                                    ?>

                                    <button
                                        type="button"
                                        class="tooth-cell <?php echo e(strtolower($status)); ?>"
                                        data-tooth="<?php echo e($tooth); ?>"
                                        data-status="<?php echo e($status); ?>"
                                        title="Tooth <?php echo e($tooth); ?>"
                                    >
                                        <span><?php echo e($status ? substr($status, 0, 2) : ''); ?></span>
                                        <strong><?php echo e($tooth); ?></strong>
                                    </button>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                            </div>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                    </div>

                    <div class="tooth-legend">
                        <span><i class="legend-dot caries-dot"></i> Caries</span>
                        <span><i class="legend-dot filled-dot"></i> Filled</span>
                        <span><i class="legend-dot missing-dot"></i> Missing</span>
                        <span><i class="legend-dot extract-dot"></i> Extract</span>
                        <span><i class="legend-dot crown-dot"></i> Crown</span>
                    </div>

                    <input
                        type="hidden"
                        name="tooth_chart"
                        id="toothChartData"
                        value="<?php echo e(old('tooth_chart', $record->tooth_chart ?? '{}')); ?>"
                    >
                </div>

                <div class="exam-bottom-grid">

                    <div class="form-field">
                        <label for="findings">Findings:</label>

                        <textarea
                            id="findings"
                            name="findings"
                            rows="3"
                        ><?php echo e(old('findings', $record->findings ?? '')); ?></textarea>
                    </div>

                    <div class="form-field">
                        <label for="diagnosis">Diagnosis:</label>

                        <input
                            type="text"
                            id="diagnosis"
                            name="diagnosis"
                            value="<?php echo e(old('diagnosis', $record->diagnosis ?? '')); ?>"
                        >
                    </div>

                    <div class="form-field full-width">
                        <label for="exam_notes">Notes:</label>

                        <textarea
                            id="exam_notes"
                            name="notes"
                            rows="3"
                        ><?php echo e(old('notes', $record->notes ?? '')); ?></textarea>
                    </div>

                </div>

            
            <?php else: ?>

                <div class="treatment-top-grid">

                    <div class="form-field">
                        <label for="treatment_date">Date <span>*</span></label>

                        <input
                            type="date"
                            id="treatment_date"
                            name="treatment_date"
                            value="<?php echo e(old('treatment_date', $record->treatment_date ?? now()->toDateString())); ?>"
                            required
                        >
                    </div>

                    <div class="form-field">
                        <label for="tooth_no">Tooth #:</label>

                        <input
                            type="text"
                            id="tooth_no"
                            name="tooth_no"
                            placeholder="e.g. 16"
                            value="<?php echo e(old('tooth_no', $record->tooth_no ?? '')); ?>"
                        >
                    </div>

                    <div class="form-field">
                        <label for="dentist">Dentist:</label>

                        <input
                            type="text"
                            id="dentist"
                            name="dentist"
                            value="<?php echo e(old('dentist', $record->dentist ?? session('clinic_user.full_name'))); ?>"
                        >
                    </div>

                </div>

                <div class="form-section">
                    <div class="form-section-heading">
                        <h3>Services Rendered <span>*</span></h3>
                        <p>(Tick every service performed; fees can be adjusted)</p>
                    </div>

                    <div class="service-grid">

                        <?php $__empty_1 = true; $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                            <?php
                                $serviceId = (int) $service->id;

                                $isSelected = in_array(
                                    $serviceId,
                                    array_map('intval', (array) old('service_ids', $selectedServices))
                                );

                                $serviceFee = old(
                                    'fees.'.$serviceId,
                                    $fees[$serviceId] ?? $service->default_fee
                                );
                            ?>

                            <div class="service-item <?php echo e($isSelected ? 'selected' : ''); ?>">

                                <label class="service-name">
                                    <input
                                        type="checkbox"
                                        class="service-checkbox"
                                        name="service_ids[]"
                                        value="<?php echo e($serviceId); ?>"
                                        data-service-name="<?php echo e($service->name); ?>"
                                        <?php echo e($isSelected ? 'checked' : ''); ?>

                                    >

                                    <span>
                                        <?php echo e($service->name); ?>


                                        <?php if(!$service->active): ?>
                                            <small>(Inactive)</small>
                                        <?php endif; ?>
                                    </span>
                                </label>

                                <div class="service-fee">
                                    <label for="fee_<?php echo e($serviceId); ?>">Fee:</label>

                                    <div class="fee-input-wrap">
                                        <span>₱</span>

                                        <input
                                            type="number"
                                            id="fee_<?php echo e($serviceId); ?>"
                                            class="service-fee-input"
                                            name="fees[<?php echo e($serviceId); ?>]"
                                            min="0"
                                            step="0.01"
                                            value="<?php echo e($serviceFee); ?>"
                                        >
                                    </div>
                                </div>

                            </div>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <p class="empty-services">
                                No services available. Please add services first.
                            </p>
                        <?php endif; ?>

                    </div>
                </div>

                <div class="billing-section">

                    <div class="form-section-heading">
                        <h3>Billing</h3>
                    </div>

                    <div class="billing-grid">

                        <div class="form-field">
                            <label for="value_of_work">Value of Work (₱):</label>

                            <input
                                type="text"
                                id="value_of_work"
                                value="<?php echo e(number_format($treatmentTotal, 2, '.', '')); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-field">
                            <label for="amount_paid">Amount Paid (₱):</label>

                            <input
                                type="text"
                                id="amount_paid"
                                value="<?php echo e(number_format($treatmentPaid, 2, '.', '')); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-field">
                            <label for="balance">Balance (₱):</label>

                            <input
                                type="text"
                                id="balance"
                                value="<?php echo e(number_format($treatmentBalance, 2, '.', '')); ?>"
                                readonly
                            >
                        </div>

                    </div>

                    <p class="billing-note">
                        Payments are recorded and managed separately in the Billing page.
                    </p>

                </div>

                <label class="consent-field">
                    <input
                        type="checkbox"
                        name="signed"
                        value="1"
                        <?php echo e(old('signed', $record->signed ?? 0) ? 'checked' : ''); ?>

                    >

                    <span>Patient has signed for this treatment.</span>
                </label>

            <?php endif; ?>

            <div class="form-actions">
                <a
                    href="<?php echo e(route('clinical-records.show', ['patientId' => $patient->id, 'tab' => $type])); ?>"
                    class="cancel-btn"
                >
                    Cancel
                </a>

                <button type="submit" class="save-btn">
                    <?php echo e($record ? 'Save Changes' : 'Save'); ?>

                </button>
            </div>

        </form>

    </div>

</div>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // EXAMINATION: TOOTH CHART
    // =====================================

    const chartInput = document.getElementById('toothChartData');

    if (chartInput) {
        let chartData = {};

        try {
            chartData = JSON.parse(chartInput.value || '{}') || {};
        } catch (error) {
            chartData = {};
        }

        const states = [
            '',
            'Caries',
            'Filled',
            'Missing',
            'Extract',
            'Crown'
        ];

        function updateChartData() {
            chartInput.value = JSON.stringify(chartData);
        }

        document.querySelectorAll('.tooth-cell').forEach(function (button) {

            const toothNumber = button.dataset.tooth;
            const savedStatus = button.dataset.status;

            if (savedStatus) {
                chartData[toothNumber] = savedStatus;
            }

            button.addEventListener('click', function () {

                const currentStatus = chartData[toothNumber] || '';
                const currentIndex = states.indexOf(currentStatus);

                const nextStatus = states[
                    (currentIndex + 1) % states.length
                ];

                if (nextStatus) {
                    chartData[toothNumber] = nextStatus;
                } else {
                    delete chartData[toothNumber];
                }

                button.dataset.status = nextStatus;
                button.className = 'tooth-cell ' + nextStatus.toLowerCase();

                button.querySelector('span').textContent =
                    nextStatus ? nextStatus.substring(0, 2) : '';

                updateChartData();
            });
        });

        updateChartData();
    }


    // =====================================
    // TREATMENT: SERVICE SELECTION
    // =====================================

    const serviceCheckboxes = document.querySelectorAll('.service-checkbox');

    function updateServiceItem(checkbox) {
        const item = checkbox.closest('.service-item');

        if (!item) return;

        item.classList.toggle('selected', checkbox.checked);
    }

    serviceCheckboxes.forEach(function (checkbox) {

        updateServiceItem(checkbox);

        checkbox.addEventListener('change', function () {
            updateServiceItem(checkbox);
            calculateTreatmentTotal();
        });
    });


    // =====================================
    // TREATMENT: BILLING TOTAL
    // =====================================

    function calculateTreatmentTotal() {

        const totalInput = document.getElementById('value_of_work');
        const paidInput = document.getElementById('amount_paid');
        const balanceInput = document.getElementById('balance');

        if (!totalInput || !paidInput || !balanceInput) return;

        let total = 0;

        document.querySelectorAll('.service-item').forEach(function (item) {

            const checkbox = item.querySelector('.service-checkbox');
            const feeInput = item.querySelector('.service-fee-input');

            if (checkbox && checkbox.checked && feeInput) {
                total += Math.max(0, parseFloat(feeInput.value) || 0);
            }
        });

        const paid = parseFloat(paidInput.value) || 0;
        const balance = Math.max(0, total - paid);

        totalInput.value = total.toFixed(2);
        balanceInput.value = balance.toFixed(2);
    }

    document.querySelectorAll('.service-fee-input').forEach(function (input) {
        input.addEventListener('input', calculateTreatmentTotal);
    });

    if (serviceCheckboxes.length) {
        calculateTreatmentTotal();
    }

});
</script>
<?php $__env->stopPush(); ?>

<style>
/* =========================================
   GENERAL FORM LAYOUT
========================================= */

.clinical-form-page {
    padding: 28px 32px 40px;
    color: #112250;
}

.form-heading {
    margin-bottom: 18px;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 15px;
    color: #344b76;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.back-link:hover {
    color: #142958;
}

.form-heading h1 {
    margin: 0 0 7px;
    color: #112250;
    font-size: 27px;
    font-weight: 750;
}

.patient-information {
    margin: 0;
    color: #737d91;
    font-size: 13px;
}

.patient-information strong {
    color: #243b69;
}

.patient-information span {
    color: #737d91;
}

.clinical-form-card {
    padding: 22px 24px;
    background: #fff;
    border: 1px solid #e9e3d8;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(17, 34, 80, .05);
}

.form-field {
    min-width: 0;
}

.form-field label {
    display: block;
    margin-bottom: 7px;
    color: #243b69;
    font-size: 12px;
    font-weight: 650;
}

.form-field label span,
.form-section-heading h3 span {
    color: #c34c46;
}

.form-field input,
.form-field textarea,
.form-field select {
    width: 100%;
    min-width: 0;
    padding: 10px 12px;
    border: 1px solid #cfd4df;
    border-radius: 6px;
    background: #fff;
    color: #243b69;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.form-field input:focus,
.form-field textarea:focus,
.form-field select:focus {
    border-color: #526b9b;
    box-shadow: 0 0 0 2px rgba(82, 107, 155, .10);
}

.form-field textarea {
    resize: vertical;
}

.date-field {
    width: 230px;
    margin-bottom: 18px;
}

.form-section {
    margin-bottom: 20px;
}

.form-section-heading {
    padding: 10px 13px;
    background: #f1eee5;
    border: 1px solid #e4dfd2;
    border-radius: 7px 7px 0 0;
}

.form-section-heading h3 {
    margin: 0;
    color: #172d54;
    font-size: 14px;
    font-weight: 750;
}

.form-section-heading p {
    margin: 4px 0 0;
    color: #6f7788;
    font-size: 11px;
}

.form-error {
    margin-bottom: 18px;
    padding: 13px 16px;
    border: 1px solid #f0c4c0;
    border-radius: 7px;
    background: #fff1f0;
    color: #a52d29;
    font-size: 12px;
}

.form-error ul {
    margin: 7px 0 0;
    padding-left: 20px;
}


/* =========================================
   DENTAL HISTORY
========================================= */

.history-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e4dfd2;
    border-top: 0;
    border-radius: 0 0 7px 7px;
}

.history-table {
    width: 100%;
    min-width: 680px;
    border-collapse: collapse;
    font-size: 12px;
}

.history-table th {
    padding: 9px 11px;
    background: #faf8f2;
    color: #243b69;
    font-size: 11px;
    font-weight: 750;
    text-align: left;
    border-bottom: 1px solid #e7e3da;
}

.history-table td {
    padding: 7px 11px;
    color: #34425d;
    border-bottom: 1px solid #eeeae2;
}

.history-table tr:last-child td {
    border-bottom: 0;
}

.history-table th:nth-child(2),
.history-table th:nth-child(3),
.history-table th:nth-child(5),
.history-table th:nth-child(6),
.history-table .radio-cell {
    width: 55px;
    text-align: center;
}

.history-table input[type="radio"] {
    width: 14px;
    height: 14px;
    margin: 0;
    accent-color: #193665;
    cursor: pointer;
}

.history-extra-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 20px;
    margin: 20px 8px;
}

.consent-field {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 18px 8px 8px;
    color: #34425d;
    font-size: 11px;
    line-height: 1.6;
    cursor: pointer;
}

.consent-field input {
    width: 15px;
    height: 15px;
    flex: 0 0 15px;
    margin-top: 2px;
    accent-color: #193665;
}


/* =========================================
   EXAMINATION RECORD
========================================= */

.exam-top-grid {
    display: grid;
    grid-template-columns: 220px minmax(0, 1fr);
    gap: 20px;
    margin-bottom: 18px;
}

.tooth-chart-container {
    padding: 14px 10px;
    border: 1px solid #e4dfd2;
    border-top: 0;
    overflow-x: auto;
}

.tooth-group-label {
    margin: 8px 0;
    color: #777f8d;
    font-size: 10px;
    font-weight: 700;
    text-align: center;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.tooth-row {
    display: flex;
    justify-content: center;
    gap: 5px;
    min-width: 610px;
    margin: 10px 0;
}

.tooth-cell {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 35px;
    height: 43px;
    flex: 0 0 35px;
    padding: 2px;
    border: 1px solid #d8d3c8;
    border-radius: 8px;
    background: #fff;
    color: #243b69;
    cursor: pointer;
}

.tooth-cell span {
    min-height: 11px;
    font-size: 8px;
    font-weight: 750;
}

.tooth-cell strong {
    font-size: 10px;
}

.tooth-cell:hover {
    border-color: #193665;
}

.tooth-cell.caries {
    background: #f8d9d5;
    border-color: #d88a7e;
}

.tooth-cell.filled {
    background: #d9e9fb;
    border-color: #7da8d8;
}

.tooth-cell.missing {
    background: #e7e7e7;
    border-color: #aaa;
}

.tooth-cell.extract {
    background: #f7e8bf;
    border-color: #d6ae4d;
}

.tooth-cell.crown {
    background: #e3d9f5;
    border-color: #aa91d1;
}

.tooth-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    padding: 11px 13px;
    border: 1px solid #e4dfd2;
    border-top: 0;
    border-radius: 0 0 7px 7px;
    color: #697387;
    font-size: 11px;
}

.tooth-legend span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.legend-dot {
    width: 10px;
    height: 10px;
    display: inline-block;
    border-radius: 3px;
}

.caries-dot {
    background: #e9877e;
}

.filled-dot {
    background: #5296df;
}

.missing-dot {
    background: #aaa;
}

.extract-dot {
    background: #d6ae4d;
}

.crown-dot {
    background: #aa91d1;
}

.exam-bottom-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 20px;
    margin-top: 18px;
}

.full-width {
    grid-column: 1 / -1;
}


/* =========================================
   TREATMENT RECORD
========================================= */

.treatment-top-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1.5fr;
    gap: 18px;
    margin-bottom: 20px;
}

.service-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border: 1px solid #e4dfd2;
    border-top: 0;
}

.service-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-width: 0;
    padding: 11px 13px;
    border-bottom: 1px solid #eeeae2;
}

.service-item:nth-child(odd) {
    border-right: 1px solid #eeeae2;
}

.service-item.selected {
    background: #f7f8fb;
}

.service-name {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    color: #34425d;
    font-size: 12px;
    cursor: pointer;
}

.service-name input {
    width: 14px;
    height: 14px;
    flex: 0 0 14px;
    accent-color: #193665;
}

.service-name span {
    overflow-wrap: anywhere;
}

.service-name small {
    color: #999;
}

.service-fee {
    display: flex;
    align-items: center;
    gap: 6px;
    flex: 0 0 145px;
}

.service-fee > label {
    color: #737d91;
    font-size: 10px;
}

.fee-input-wrap {
    display: flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
}

.fee-input-wrap span {
    color: #737d91;
    font-size: 11px;
}

.fee-input-wrap input {
    width: 100%;
    min-width: 0;
    padding: 7px 6px;
    border: 1px solid #cfd4df;
    border-radius: 5px;
    color: #243b69;
    font-size: 11px;
}

.empty-services {
    padding: 20px;
    color: #858b99;
    font-size: 12px;
}

.billing-section {
    margin: 20px 0;
    border: 1px solid #e4dfd2;
    border-radius: 7px;
    overflow: hidden;
}

.billing-section .form-section-heading {
    border: 0;
    border-bottom: 1px solid #e4dfd2;
    border-radius: 0;
}

.billing-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    padding: 15px;
}

.billing-grid .form-field input {
    background: #f8f8f8;
}

.billing-note {
    margin: 0;
    padding: 0 15px 13px;
    color: #858b99;
    font-size: 11px;
}


/* =========================================
   FORM ACTIONS
========================================= */

.form-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    margin-top: 24px;
    padding-top: 17px;
    border-top: 1px solid #eeeae2;
}

.cancel-btn,
.save-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 88px;
    padding: 10px 17px;
    border: 1px solid #cfd4df;
    border-radius: 7px;
    background: #fff;
    color: #243b69;
    font-family: inherit;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    cursor: pointer;
}

.save-btn {
    border-color: #142958;
    background: #142958;
    color: #fff;
}

.save-btn:hover {
    background: #203c70;
}

.cancel-btn:hover {
    background: #f5f6f9;
}


/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 850px) {
    .clinical-form-page {
        padding: 20px 16px 30px;
    }

    .clinical-form-card {
        padding: 17px;
    }

    .treatment-top-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .treatment-top-grid .form-field:last-child {
        grid-column: 1 / -1;
    }

    .service-grid {
        grid-template-columns: 1fr;
    }

    .service-item:nth-child(odd) {
        border-right: 0;
    }
}

@media (max-width: 600px) {
    .clinical-form-page {
        padding: 15px 11px 25px;
    }

    .clinical-form-card {
        padding: 13px;
    }

    .form-heading h1 {
        font-size: 23px;
    }

    .history-extra-grid,
    .exam-bottom-grid,
    .billing-grid,
    .exam-top-grid,
    .treatment-top-grid {
        grid-template-columns: 1fr;
    }

    .date-field {
        width: 100%;
    }

    .treatment-top-grid .form-field:last-child {
        grid-column: auto;
    }

    .service-item {
        flex-wrap: wrap;
    }

    .service-fee {
        flex: 0 0 145px;
    }

    .form-actions {
        flex-wrap: wrap;
    }
}
</style>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/clinical-records/form.blade.php ENDPATH**/ ?>