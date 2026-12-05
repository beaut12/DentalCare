<?php $__env->startSection('title', 'Clinical Records'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $formatDate = function ($date, $format = 'M d, Y') {
        return $date ? \Carbon\Carbon::parse($date)->format($format) : '—';
    };

    $nameParts = preg_split('/\s+/', trim($patient->name));
    $initials = strtoupper(
        substr($nameParts[0] ?? '', 0, 1) .
        (count($nameParts) > 1 ? substr(end($nameParts), 0, 1) : '')
    );

    $age = $patient->birthday
        ? \Carbon\Carbon::parse($patient->birthday)->age
        : '—';

    /*
     * Keep the same medical-history question labels used by the
     * original DentalCare clinical_records.php.
     */
    $questionLabels = [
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

    $latestHistory = $historyRecords->first();
    $latestExam = $examinationRecords->first();
    $latestTreatment = $treatmentRecords->first();

    $historyAnswers = $latestHistory
        ? ((array) json_decode($latestHistory->answers ?? '[]', true))
        : [];

    $flaggedConditions = [];

    foreach ($questionLabels as $key => $label) {
        if (($historyAnswers[$key] ?? '') === 'Yes' && !in_array($key, ['allergies', 'penicillin'], true)) {
            $flaggedConditions[] = $label;
        }
    }

    $alertAllergies = [];

    if (($historyAnswers['penicillin'] ?? '') === 'Yes') {
        $alertAllergies[] = 'Penicillin';
    }

    $otherAllergy = trim((string) ($latestHistory->allergy_others ?? ''));

    if (!in_array(strtolower($otherAllergy), ['', 'n/a', 'na', 'none', 'no', 'wala', '-', '—'], true)) {
        $alertAllergies[] = $otherAllergy;
    }

    if (!$alertAllergies && ($historyAnswers['allergies'] ?? '') === 'Yes') {
        $alertAllergies[] = 'Reported (see dental history)';
    }

    $hasMedicalAlert = !empty($alertAllergies) || !empty($flaggedConditions);

    $lastCleaning = $treatmentRecords->first(function ($record) {
        return stripos((string) $record->services, 'prophylaxis') !== false
            || stripos((string) $record->services, 'cleaning') !== false;
    });

    $timeline = collect();

    foreach ($historyRecords as $record) {
        $answers = (array) json_decode($record->answers ?? '[]', true);
        $conditions = [];

        foreach ($questionLabels as $key => $label) {
            if (($answers[$key] ?? '') === 'Yes' && $key !== 'good_health') {
                $conditions[] = $label;
            }
        }

        $timeline->push([
            'date' => $record->record_date,
            'id' => $record->id,
            'type' => 'history',
            'summary' => $conditions
                ? 'Flagged: ' . implode(', ', $conditions)
                : 'Dental history recorded',
        ]);
    }

    foreach ($examinationRecords as $record) {
        $timeline->push([
            'date' => $record->exam_date,
            'id' => $record->id,
            'type' => 'exam',
            'summary' => $record->diagnosis ?: ($record->chief_complaint ?: 'Examination recorded'),
        ]);
    }

    foreach ($treatmentRecords as $record) {
        $timeline->push([
            'date' => $record->treatment_date,
            'id' => $record->id,
            'type' => 'treatment',
            'summary' => ($record->services ?: 'Treatment recorded')
                . ($record->tooth_no ? ' (tooth ' . $record->tooth_no . ')' : ''),
        ]);
    }

    $timeline = $timeline->sortByDesc(function ($item) {
        return ($item['date'] ?? '') . '-' . str_pad((string) $item['id'], 10, '0', STR_PAD_LEFT);
    })->values();

    $typeLabels = [
        'history' => 'Dental History',
        'exam' => 'Examination',
        'treatment' => 'Treatment',
    ];

    $allergySummary = $alertAllergies
        ? implode(', ', $alertAllergies)
        : 'None reported';

    $conditionSummary = $flaggedConditions
        ? implode(', ', $flaggedConditions)
        : 'None';
?>

<div class="cr-page">

    <div class="cr-page-heading">
        <h1>Clinical Records</h1>

        <div class="cr-breadcrumb">
            <a href="<?php echo e(route('clinical-records.index')); ?>">Clinical Records</a>
            <span>/</span>
            <strong><?php echo e($patient->name); ?></strong>
        </div>
    </div>

    <section class="cr-patient-header">
        <div class="cr-avatar"><?php echo e($initials ?: 'P'); ?></div>

        <div class="cr-patient-identity">
            <h2><?php echo e($patient->name); ?></h2>

            <div class="cr-patient-meta">
                <span class="cr-chip">P<?php echo e(str_pad($patient->id, 3, '0', STR_PAD_LEFT)); ?></span>
                <span><?php echo e($age); ?><?php echo e(is_numeric($age) ? ' yrs' : ''); ?></span>

                <?php if($patient->sex): ?>
                    <span class="cr-chip"><?php echo e($patient->sex); ?></span>
                <?php endif; ?>

                <?php if($patient->contact): ?>
                    <span><?php echo e($patient->contact); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <a href="<?php echo e(route('patients.show', $patient->id)); ?>" class="cr-profile-btn">
            Patient Profile
        </a>
    </section>

    
    <?php if(!$latestHistory): ?>
        <div class="cr-alert cr-alert-yellow">
            <strong>No dental history recorded yet.</strong>
            <span>Ask the patient about allergies and medical conditions before treatment.</span>
        </div>
    <?php elseif($hasMedicalAlert): ?>
        <div class="cr-alert cr-alert-red">
            <div class="cr-alert-title">
                <strong>Medical alert</strong>
                <small>from the dental history of <?php echo e($formatDate($latestHistory->record_date)); ?></small>
            </div>

            <?php if($alertAllergies): ?>
                <div><b>Allergies:</b> <?php echo e(implode(', ', $alertAllergies)); ?></div>
            <?php endif; ?>

            <?php if($flaggedConditions): ?>
                <div><b>Conditions:</b> <?php echo e(implode(', ', $flaggedConditions)); ?></div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="cr-alert cr-alert-green">
            <strong>No allergies or medical conditions flagged</strong>
            <small>from the dental history of <?php echo e($formatDate($latestHistory->record_date)); ?></small>
        </div>
    <?php endif; ?>

    <nav class="cr-tabs">
        <?php $__currentLoopData = ['overview' => 'Overview', 'history' => 'Dental History', 'exam' => 'Examination Records', 'treatment' => 'Treatment Records']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a
                class="<?php echo e($tab === $key ? 'active' : ''); ?>"
                href="<?php echo e(route('clinical-records.show', ['patientId' => $patient->id, 'tab' => $key])); ?>"
            ><?php echo e($label); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </nav>

    <?php if($tab === 'overview'): ?>

        <div class="cr-overview-grid">

            <section class="cr-card">
                <h3>Dental History</h3>

                <?php if($latestHistory): ?>
                    <div class="cr-kv">
                        <span>Allergies</span>
                        <strong><?php echo e($allergySummary); ?></strong>
                    </div>

                    <div class="cr-kv">
                        <span>Medical conditions</span>
                        <strong><?php echo e($conditionSummary); ?></strong>
                    </div>
                <?php else: ?>
                    <p class="cr-muted">No dental history recorded.</p>
                <?php endif; ?>

                <div class="cr-kv">
                    <span>Last cleaning</span>
                    <strong><?php echo e($lastCleaning ? $formatDate($lastCleaning->treatment_date, 'M Y') : '—'); ?></strong>
                </div>

                <div class="cr-kv">
                    <span>Past procedures</span>
                    <strong><?php echo e($treatmentRecords->count()); ?></strong>
                </div>
            </section>

            <section class="cr-card">
                <h3>Latest Examination</h3>

                <?php if($latestExam): ?>
                    <small class="cr-date"><?php echo e($formatDate($latestExam->exam_date)); ?></small>

                    <div class="cr-kv">
                        <span>Chief complaint</span>
                        <strong><?php echo e($latestExam->chief_complaint ?: '—'); ?></strong>
                    </div>

                    <div class="cr-kv">
                        <span>Findings</span>
                        <strong><?php echo e($latestExam->findings ? \Illuminate\Support\Str::limit($latestExam->findings, 90) : '—'); ?></strong>
                    </div>

                    <div class="cr-kv">
                        <span>Diagnosis</span>
                        <strong><?php echo e($latestExam->diagnosis ?: '—'); ?></strong>
                    </div>
                <?php else: ?>
                    <p class="cr-muted">No examinations recorded.</p>
                <?php endif; ?>
            </section>

            <section class="cr-card">
                <h3>Latest Treatment</h3>

                <?php if($latestTreatment): ?>
                    <small class="cr-date"><?php echo e($formatDate($latestTreatment->treatment_date)); ?></small>

                    <div class="cr-kv">
                        <span>Procedure</span>
                        <strong><?php echo e($latestTreatment->services ?: '—'); ?></strong>
                    </div>

                    <div class="cr-kv">
                        <span>Tooth</span>
                        <strong><?php echo e($latestTreatment->tooth_no ?: '—'); ?></strong>
                    </div>

                    <?php
                        $total = (float) ($latestTreatment->value_of_work ?? 0);
                        $paid = (float) ($latestTreatment->amount_paid ?? 0);
                        $balance = (float) ($latestTreatment->balance ?? max(0, $total - $paid));
                        $paymentStatus = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
                    ?>

                    <div class="cr-kv">
                        <span>Payment</span>
                        <strong>
                            <span class="cr-payment-badge <?php echo e(strtolower($paymentStatus)); ?>">
                                <?php echo e($paymentStatus); ?>

                            </span>
                        </strong>
                    </div>
                <?php else: ?>
                    <p class="cr-muted">No treatments recorded.</p>
                <?php endif; ?>
            </section>

        </div>

        <section class="cr-card cr-timeline">
            <h3>Record Timeline</h3>

            <div class="cr-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Record Type</th>
                            <th>Summary</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $timeline->take(10); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($formatDate($item['date'])); ?></td>
                                <td>
                                    <span class="cr-type-badge <?php echo e($item['type']); ?>">
                                        <?php echo e($typeLabels[$item['type']]); ?>

                                    </span>
                                </td>
                                <td><?php echo e($item['summary']); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if($timeline->count() > 10): ?>
                <p class="cr-muted cr-timeline-note">
                    Showing the 10 most recent of <?php echo e($timeline->count()); ?> records.
                </p>
            <?php endif; ?>
        </section>

    <?php elseif($tab === 'history'): ?>

        <div class="cr-section-heading">
            <h2>
                Dental History
                <span class="cr-record-count"><?php echo e($historyRecords->count()); ?> record(s)</span>
            </h2>

            <a class="cr-add-btn" href="<?php echo e(route('records.create', [$patient, 'history'])); ?>">
                + Add Dental History
            </a>
        </div>

        <section class="cr-card">
            <div class="cr-table-wrap">
                <table class="cr-record-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Flagged Conditions</th>
                            <th>Consent</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $historyRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $answers = (array) json_decode($record->answers ?? '[]', true);
                                $conditions = [];

                                foreach ($questionLabels as $key => $label) {
                                    if (($answers[$key] ?? '') === 'Yes'
                                        && !in_array($key, ['allergies', 'penicillin'], true)) {
                                        $conditions[] = $label;
                                    }
                                }
                            ?>

                            <tr>
                                <td><?php echo e($formatDate($record->record_date)); ?></td>
                                <td><?php echo e($conditions ? implode(', ', $conditions) : 'None'); ?></td>
                                <td><?php echo e(!empty($record->consent) ? 'Signed' : 'Not signed'); ?></td>

                                <td>
                                    <div class="cr-actions">

                                        <button
                                            type="button"
                                            class="cr-small-btn"
                                            onclick="openClinicalRecord('history-<?php echo e($record->id); ?>')">
                                            View
                                        </button>

                                        <a href="<?php echo e(route('records.edit', ['history', $record->id])); ?>" class="cr-small-btn">
                                            Edit
                                        </a>

                                        <?php if(session('clinic_user.role') === 'Dentist'): ?>
                                            <form
                                                method="POST"
                                                action="<?php echo e(route('records.destroy', ['history', $record->id])); ?>"
                                                onsubmit="return confirm('Delete this history record?')">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button class="cr-small-btn danger" type="submit">Delete</button>
                                            </form>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="4" class="cr-muted">No dental history records yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php elseif($tab === 'exam'): ?>

        <div class="cr-section-heading">
            <h2>
                Examination Records
                <span class="cr-record-count"><?php echo e($examinationRecords->count()); ?> record(s)</span>
            </h2>

            <a class="cr-add-btn" href="<?php echo e(route('records.create', [$patient, 'exam'])); ?>">
                + Add Examination Record
            </a>
        </div>

        <section class="cr-card">
            <div class="cr-table-wrap">
                <table class="cr-record-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Chief Complaint</th>
                            <th>Diagnosis</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $examinationRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($formatDate($record->exam_date)); ?></td>
                                <td><?php echo e($record->chief_complaint ?: '—'); ?></td>
                                <td><?php echo e($record->diagnosis ?: '—'); ?></td>

                                <td>
                                    <div class="cr-actions">

                                        <button
                                            type="button"
                                            class="cr-small-btn"
                                            onclick="openClinicalRecord('exam-<?php echo e($record->id); ?>')">
                                            View
                                        </button>

                                        <a href="<?php echo e(route('records.edit', ['exam', $record->id])); ?>" class="cr-small-btn">
                                            Edit
                                        </a>

                                        <?php if(session('clinic_user.role') === 'Dentist'): ?>
                                            <form
                                                method="POST"
                                                action="<?php echo e(route('records.destroy', ['exam', $record->id])); ?>"
                                                onsubmit="return confirm('Delete this examination record?')">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button class="cr-small-btn danger" type="submit">Delete</button>
                                            </form>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="4" class="cr-muted">No examination records yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php else: ?>

        <div class="cr-section-heading">
            <h2>
                Treatment Records
                <span class="cr-record-count"><?php echo e($treatmentRecords->count()); ?> record(s)</span>
            </h2>

            <a class="cr-add-btn" href="<?php echo e(route('records.create', [$patient, 'treatment'])); ?>">
                + Add Treatment Record
            </a>
        </div>

        <section class="cr-card">
            <div class="cr-table-wrap">
                <table class="cr-record-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Tooth #</th>
                            <th>Services</th>
                            <th>Value</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $treatmentRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $value = (float) ($record->value_of_work ?? 0);
                                $paid = (float) ($record->amount_paid ?? 0);
                                $balance = (float) ($record->balance ?? max(0, $value - $paid));
                                $status = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
                            ?>

                            <tr>
                                <td><?php echo e($formatDate($record->treatment_date)); ?></td>
                                <td><?php echo e($record->tooth_no ?: '—'); ?></td>
                                <td><?php echo e($record->services ?: '—'); ?></td>
                                <td>₱<?php echo e(number_format($value, 2)); ?></td>
                                <td>₱<?php echo e(number_format($balance, 2)); ?></td>

                                <td>
                                    <span class="cr-payment-badge <?php echo e(strtolower($status)); ?>">
                                        <?php echo e($status); ?>

                                    </span>
                                </td>

                                <td>
                                    <div class="cr-actions">

                                        <a href="<?php echo e(route('billing.show', $record->id)); ?>" class="cr-small-btn">
                                            View
                                        </a>

                                        <a href="<?php echo e(route('records.edit', ['treatment', $record->id])); ?>" class="cr-small-btn">
                                            Edit
                                        </a>

                                        <?php if(session('clinic_user.role') === 'Dentist'): ?>
                                            <form
                                                method="POST"
                                                action="<?php echo e(route('records.destroy', ['treatment', $record->id])); ?>"
                                                onsubmit="return confirm('Delete this treatment record?')">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button class="cr-small-btn danger" type="submit">Delete</button>
                                            </form>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7" class="cr-muted">No treatment records yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php endif; ?>

</div>


<div id="clinicalRecordModal" class="cr-modal">
    <div class="cr-modal-content">

        <div class="cr-modal-header">
            <div>
                <h2 id="crModalTitle">Clinical Record</h2>
                <p id="crModalDate"></p>
            </div>

            <button
                type="button"
                class="cr-modal-close"
                onclick="closeClinicalRecord()"
                aria-label="Close">
                &times;
            </button>
        </div>

        <div id="crModalBody" class="cr-modal-body"></div>

    </div>
</div>


<div id="clinicalRecordData" hidden>

    <?php $__currentLoopData = $historyRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $answers = (array) json_decode($record->answers ?? '[]', true);
        ?>

        <div
            id="history-<?php echo e($record->id); ?>"
            data-title="Dental History"
            data-date="<?php echo e($formatDate($record->record_date)); ?>">

            <div class="cr-modal-field">
                <strong>Medical History Answers</strong>

                <ul>
                    <?php $__currentLoopData = $questionLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <b><?php echo e($label); ?>:</b>
                            <?php echo e($answers[$key] ?? '—'); ?>

                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>

            <div class="cr-modal-field">
                <strong>Other Allergies</strong>
                <p><?php echo e($record->allergy_others ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Physician Reason</strong>
                <p><?php echo e($record->physician_reason ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Previous Extraction</strong>
                <p><?php echo e($record->previous_extraction ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Consent</strong>
                <p><?php echo e(!empty($record->consent) ? 'Signed' : 'Not signed'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Notes</strong>
                <p><?php echo e($record->notes ?: '—'); ?></p>
            </div>

        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php $__currentLoopData = $examinationRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div
            id="exam-<?php echo e($record->id); ?>"
            data-title="Examination Record"
            data-date="<?php echo e($formatDate($record->exam_date)); ?>">

            <div class="cr-modal-field">
                <strong>Chief Complaint</strong>
                <p><?php echo e($record->chief_complaint ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Findings</strong>
                <p><?php echo e($record->findings ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Diagnosis</strong>
                <p><?php echo e($record->diagnosis ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Tooth Chart</strong>
                <p><?php echo e($record->tooth_chart ?: '—'); ?></p>
            </div>

            <div class="cr-modal-field">
                <strong>Notes</strong>
                <p><?php echo e($record->notes ?: '—'); ?></p>
            </div>

        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

</div>

<script>
    function openClinicalRecord(recordId) {
        const record = document.getElementById(recordId);

        if (!record) {
            return;
        }

        document.getElementById('crModalTitle').textContent =
            record.dataset.title || 'Clinical Record';

        document.getElementById('crModalDate').textContent =
            record.dataset.date || '';

        document.getElementById('crModalBody').innerHTML =
            record.innerHTML;

        document.getElementById('clinicalRecordModal').classList.add('show');
    }

    function closeClinicalRecord() {
        document.getElementById('clinicalRecordModal').classList.remove('show');
    }

    document.addEventListener('click', function(event) {
        const modal = document.getElementById('clinicalRecordModal');

        if (event.target === modal) {
            closeClinicalRecord();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeClinicalRecord();
        }
    });
</script>

<style>
.cr-page {
    padding: 30px 32px 38px;
    color: #112250;
}

.cr-page-heading {
    margin-bottom: 18px;
}

.cr-page-heading h1 {
    margin: 0 0 10px;
    color: #112250;
    font-size: 33px;
    font-weight: 750;
}

.cr-breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #64718c;
    font-size: 14px;
}

.cr-breadcrumb a {
    color: #3b507d;
    text-decoration: none;
}

.cr-breadcrumb strong {
    color: #112250;
    font-weight: 650;
}

.cr-patient-header {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 23px 29px;
    margin-bottom: 24px;
    background: #fff;
    border: 1px solid #e9e3d8;
    border-radius: 17px;
    box-shadow: 0 3px 12px rgba(17, 34, 80, .05);
}

.cr-avatar {
    width: 80px;
    height: 80px;
    flex: 0 0 80px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #192f63;
    color: #fff;
    font-size: 21px;
    font-weight: 750;
}

.cr-patient-identity {
    flex: 1;
    min-width: 0;
}

.cr-patient-identity h2 {
    margin: 0 0 8px;
    color: #112250;
    font-size: 26px;
    font-weight: 750;
}

.cr-patient-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 12px;
    color: #777b84;
    font-size: 13px;
}

.cr-chip {
    display: inline-flex;
    align-items: center;
    padding: 4px 11px;
    border-radius: 20px;
    background: #f0ead8;
    color: #112250;
    font-size: 12px;
    font-weight: 650;
}

.cr-profile-btn {
    padding: 11px 18px;
    border: 1px solid #243e79;
    border-radius: 8px;
    color: #112250;
    background: #fff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    white-space: nowrap;
}

.cr-profile-btn:hover {
    background: #f5f6fa;
}

.cr-alert {
    margin-bottom: 24px;
    padding: 19px 24px;
    border: 1px solid;
    border-left-width: 4px;
    border-radius: 11px;
    font-size: 13px;
    line-height: 1.7;
}

.cr-alert small {
    font-size: 11px;
    font-weight: 400;
}

.cr-alert-title {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 3px;
}

.cr-alert-yellow {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 28px;
    background: #fff8e8;
    border-color: #f1d995;
    border-left-color: #d7a51c;
    color: #805b0b;
}

.cr-alert-yellow > span {
    flex: 0 1 58%;
    max-width: 58%;
}

.cr-alert-red {
    background: #fff1f0;
    border-color: #f4c1bd;
    border-left-color: #d94a45;
    color: #a52d29;
}

.cr-alert-green {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 9px;
    background: #edf8f1;
    border-color: #c5e7d1;
    border-left-color: #43a36a;
    color: #258353;
}

.cr-tabs {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 24px;
    padding: 0 2px;
    border-bottom: 1px solid #e2ddcf;
    overflow-x: auto;
}

.cr-tabs a {
    display: inline-flex;
    align-items: center;
    padding: 15px 20px 16px;
    border-bottom: 2px solid transparent;
    color: #66718a;
    text-decoration: none;
    font-size: 13px;
    white-space: nowrap;
}

.cr-tabs a.active {
    color: #112250;
    border-bottom-color: #112250;
    font-weight: 750;
}

.cr-overview-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 26px;
}

.cr-card {
    min-width: 0;
    padding: 24px 25px;
    background: #fff;
    border: 1px solid #e9e3d8;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(17, 34, 80, .05);
}

.cr-card h3 {
    margin: 0 0 13px;
    color: #112250;
    font-size: 17px;
    font-weight: 750;
}

.cr-date {
    display: block;
    margin: -5px 0 8px;
    color: #8990a0;
    font-size: 11px;
}

.cr-kv {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #eeeae2;
    font-size: 14px;
}

.cr-kv:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.cr-kv span:first-child {
    flex: 0 0 auto;
    color: #818797;
}

.cr-kv strong {
    min-width: 0;
    color: #112250;
    font-size: 14px;
    font-weight: 700;
    text-align: right;
    overflow-wrap: anywhere;
}

.cr-muted {
    color: #858b99;
    font-size: 13px;
}

.cr-payment-badge {
    display: inline-block;
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 650;
}

.cr-payment-badge.paid {
    background: #e8f5ec;
    color: #258353;
}

.cr-payment-badge.partial {
    background: #fff0d8;
    color: #a66a14;
}

.cr-payment-badge.unpaid {
    background: #fde9e8;
    color: #b63b36;
}

.cr-timeline {
    padding: 21px;
}

.cr-timeline h3 {
    margin-bottom: 11px;
}

.cr-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.cr-table-wrap table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.cr-table-wrap th {
    padding: 14px 16px;
    background: #f1eee5;
    color: #112250;
    font-size: 11px;
    font-weight: 750;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.cr-table-wrap th:first-child {
    border-radius: 8px 0 0 8px;
}

.cr-table-wrap th:last-child {
    border-radius: 0 8px 8px 0;
}

.cr-table-wrap td {
    padding: 14px 16px;
    border-bottom: 1px solid #eeeae2;
    color: #233b69;
    vertical-align: top;
}

.cr-type-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.cr-type-badge.treatment {
    background: #142958;
}

.cr-type-badge.history {
    background: #e9dfc4;
    color: #66552c;
}

.cr-type-badge.exam {
    background: #dce7ff;
    color: #2453a2;
}

.cr-timeline-note {
    margin: 10px 0 0;
}

.cr-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 0 14px;
}

.cr-section-heading h2 {
    margin: 0;
    font-size: 20px;
}

.cr-record-count {
    margin-left: 5px;
    color: #858b99;
    font-size: 12px;
    font-weight: 500;
}

.cr-record-table {
    min-width: 700px;
}

.cr-record-table th {
    white-space: nowrap;
}

.cr-record-table td {
    vertical-align: middle;
}

.cr-record-table .cr-actions {
    justify-content: flex-start;
    flex-wrap: wrap;
}

.cr-record-table .cr-small-btn {
    padding: 7px 11px;
    white-space: nowrap;
}

.cr-record-table .cr-muted {
    padding: 24px;
    text-align: center;
}

.cr-add-btn,
.cr-small-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 14px;
    border: 1px solid #d9deea;
    border-radius: 7px;
    background: #fff;
    color: #193365;
    text-decoration: none;
    font-size: 12px;
    cursor: pointer;
}

.cr-add-btn {
    background: #142958;
    border-color: #142958;
    color: #fff;
}

.cr-record-item {
    padding: 14px 0;
    border-bottom: 1px solid #eeeae2;
    font-size: 11px;
}

.cr-record-item:first-child {
    padding-top: 0;
}

.cr-record-item:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.cr-record-item p {
    margin: 8px 0 0;
    color: #68738a;
}

.cr-record-item p b {
    color: #243b69;
}

.cr-record-top,
.cr-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.cr-actions form {
    margin: 0;
}

.cr-small-btn.danger {
    color: #b83b35;
}

/* Clinical Record View Modal */

.cr-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(17, 34, 80, .45);
}

.cr-modal.show {
    display: flex;
}

.cr-modal-content {
    width: 100%;
    max-width: 620px;
    max-height: 85vh;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #e9e3d8;
    border-radius: 14px;
    box-shadow: 0 12px 40px rgba(17, 34, 80, .18);
}

.cr-modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    padding: 21px 24px;
    border-bottom: 1px solid #eeeae2;
}

.cr-modal-header h2 {
    margin: 0;
    color: #112250;
    font-size: 19px;
    font-weight: 750;
}

.cr-modal-header p {
    margin: 6px 0 0;
    color: #858b99;
    font-size: 12px;
}

.cr-modal-close {
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 7px;
    background: #f1eee5;
    color: #112250;
    font-size: 23px;
    cursor: pointer;
}

.cr-modal-body {
    padding: 22px 24px;
}

.cr-modal-field {
    padding: 12px 0;
    border-bottom: 1px solid #eeeae2;
    color: #68738a;
    font-size: 13px;
    line-height: 1.6;
}

.cr-modal-field:first-child {
    padding-top: 0;
}

.cr-modal-field:last-child {
    border-bottom: 0;
}

.cr-modal-field strong {
    display: block;
    margin-bottom: 5px;
    color: #112250;
    font-size: 13px;
}

.cr-modal-field p {
    margin: 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.cr-modal-field ul {
    margin: 5px 0 0;
    padding-left: 20px;
}

.cr-modal-field li {
    margin-bottom: 4px;
}

@media (max-width: 950px) {
    .cr-overview-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 650px) {
    .cr-page {
        padding: 16px 12px 24px;
    }

    .cr-patient-header {
        flex-wrap: wrap;
    }

    .cr-profile-btn {
        margin-left: 72px;
    }

    .cr-overview-grid {
        grid-template-columns: 1fr;
    }

    .cr-alert-yellow {
        flex-direction: column;
        gap: 6px;
    }

    .cr-alert-yellow > span {
        max-width: 100%;
    }

    .cr-section-heading {
        align-items: flex-start;
    }

    .cr-modal {
        padding: 12px;
    }

    .cr-modal-header {
        padding: 17px 18px;
    }

    .cr-modal-body {
        padding: 18px;
    }
}
</style>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/clinical-records/show.blade.php ENDPATH**/ ?>