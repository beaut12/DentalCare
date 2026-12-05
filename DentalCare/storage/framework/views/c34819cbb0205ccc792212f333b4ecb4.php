<?php $__env->startSection('title', 'Reports'); ?>

<?php $__env->startSection('content'); ?>

<style>
    .reports-page {
        width: 100%;
        color: #112250;
    }

    .reports-page * {
        box-sizing: border-box;
    }

    .reports-header {
        margin-bottom: 16px;
    }

    .reports-header h1 {
        margin: 0;
        color: #112250;
        font-size: 25px;
        font-weight: 700;
    }

    .reports-filter {
        display: grid;
        grid-template-columns: 1fr 1fr 1.15fr 1.15fr auto auto;
        gap: 12px;
        align-items: end;
        width: 100%;
        margin-bottom: 18px;
        padding: 18px;
        border: 1px solid #E5E0D4;
        border-radius: 15px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(17, 34, 80, 0.06);
    }

    .reports-field {
        min-width: 0;
    }

    .reports-field label {
        display: block;
        margin-bottom: 6px;
        color: #112250;
        font-size: 13px;
        font-weight: 600;
    }

    .reports-field input,
    .reports-field select {
        width: 100%;
        height: 44px;
        padding: 0 12px;
        border: 1px solid #DED8C8;
        border-radius: 9px;
        outline: none;
        background: #FFFFFF;
        color: #17233D;
        font-family: inherit;
        font-size: 13px;
    }

    .reports-field input:focus,
    .reports-field select:focus {
        border-color: #344D80;
        box-shadow: 0 0 0 3px rgba(52, 77, 128, 0.10);
    }

    .reports-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        height: 44px;
        padding: 0 17px;
        border: 1px solid #344D80;
        border-radius: 9px;
        background: #344D80;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .reports-btn:hover {
        border-color: #112250;
        background: #112250;
        color: #FFFFFF;
    }

    .reports-btn.light {
        background: #FFFFFF;
        color: #344D80;
    }

    .reports-btn.light:hover {
        background: #F3F4F7;
    }

    .reports-result {
        width: 100%;
        padding: 22px;
        border: 1px solid #E5E0D4;
        border-radius: 16px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(17, 34, 80, 0.06);
    }

    .reports-result-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .reports-result-header h2 {
        margin: 0;
        color: #112250;
        font-size: 17px;
        font-weight: 700;
    }

    .reports-result-header p {
        margin: 4px 0 0;
        color: #77766F;
        font-size: 12px;
    }

    .reports-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 17px;
    }

    .reports-summary-item {
        min-width: 150px;
        padding: 12px 15px;
        border: 1px solid #E5E0D4;
        border-radius: 10px;
        background: #FAF9F5;
    }

    .reports-summary-item small {
        display: block;
        margin-bottom: 5px;
        color: #77766F;
        font-size: 12px;
    }

    .reports-summary-item strong {
        color: #112250;
        font-size: 19px;
        font-weight: 700;
    }

    .reports-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .reports-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .reports-table th {
        padding: 15px 12px;
        border: 1px solid #112250;
        background: #112250;
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 700;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .reports-table td {
        padding: 13px 12px;
        border-bottom: 1px solid #E8E5DD;
        color: #26344F;
        vertical-align: top;
    }

    .reports-table tbody tr:nth-child(even) {
        background: #F7F8FB;
    }

    .reports-table tbody tr:hover {
        background: #F0F2F7;
    }

    .reports-table .empty-row td {
        padding: 20px;
        color: #77766F;
        text-align: center;
    }

    .reports-table .total-row td {
        background: #EEE9D8;
        color: #112250;
        font-weight: 700;
    }

    .reports-table .amount {
        white-space: nowrap;
    }

    /* Patient Record Report */

    .patient-report {
        margin-bottom: 24px;
        padding: 18px;
        border: 1px solid #E5E0D4;
        border-radius: 12px;
        background: #FFFFFF;
        break-inside: auto;
    }

    .patient-report-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
        color: #112250;
        font-size: 17px;
        font-weight: 700;
    }

    .patient-report-id {
        padding: 4px 10px;
        border-radius: 20px;
        background: #EEE9D8;
        color: #112250;
        font-size: 11px;
    }

    .patient-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px 20px;
        margin-bottom: 22px;
    }

    .patient-info-item {
        min-width: 0;
        color: #26344F;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .patient-info-item small {
        display: block;
        margin-bottom: 4px;
        color: #77766F;
        font-size: 11px;
    }

    .patient-info-item strong {
        color: #112250;
        font-weight: 600;
    }

    .patient-section {
        margin-top: 20px;
    }

    .patient-section h3 {
        margin: 0 0 9px;
        color: #112250;
        font-size: 15px;
        font-weight: 700;
    }

    .patient-report .reports-table {
        font-size: 11px;
    }

    .patient-report .reports-table th,
    .patient-report .reports-table td {
        padding: 10px 9px;
    }

    .patient-report .reports-table td {
        overflow-wrap: anywhere;
    }

    .patient-report .no-records {
        padding: 13px;
        color: #77766F;
        font-size: 12px;
        text-align: center;
    }

    .patient-report .status-paid {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 20px;
        background: #DDF5E8;
        color: #217A4B;
        font-size: 10px;
        font-weight: 700;
    }

    .patient-report .status-partial {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 20px;
        background: #FFF1CE;
        color: #946A13;
        font-size: 10px;
        font-weight: 700;
    }

    .patient-report .status-unpaid {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 20px;
        background: #FCE4E4;
        color: #A53B3B;
        font-size: 10px;
        font-weight: 700;
    }

    .reports-print-header {
        display: none;
    }

    @media (max-width: 1200px) {
        .reports-filter {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 800px) {
        .patient-info-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 700px) {
        .reports-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .reports-result {
            padding: 15px;
        }

        .reports-result-header {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (max-width: 480px) {
        .reports-filter {
            grid-template-columns: 1fr;
        }

        .reports-btn {
            width: 100%;
        }
    }

    /* Print */

    @media print {
        @page {
            size: auto;
            margin: 10mm;
        }

        html,
        body {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #FFFFFF !important;
            color: #17233D !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        aside,
        .top,
        .overlay,
        .reports-header,
        .reports-filter,
        .flash,
        .reports-result-header .reports-btn {
            display: none !important;
        }

        main {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .reports-result {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .reports-print-header {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 7mm;
            padding-bottom: 4mm;
            border-bottom: 2px solid #112250;
        }

        .reports-print-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .reports-print-brand img {
            width: 38mm;
            height: auto;
            object-fit: contain;
        }

        .reports-print-brand h2 {
            margin: 0 0 4px;
            color: #112250;
            font-size: 14pt;
        }

        .reports-print-brand p {
            margin: 0;
            color: #3B507D;
            font-size: 8pt;
        }

        .reports-print-info {
            text-align: right;
            color: #112250;
        }

        .reports-print-info strong {
            display: block;
            font-size: 11pt;
        }

        .reports-print-info small {
            display: block;
            margin-top: 4px;
            font-size: 8pt;
        }

        .reports-summary {
            margin-bottom: 5mm;
        }

        .reports-summary-item {
            border: 1px solid #D5DDEB;
            background: #F7F8FB !important;
        }

        .reports-table-wrap {
            width: 100% !important;
            overflow: visible !important;
        }

        .reports-table {
            width: 100% !important;
            table-layout: auto;
            border-collapse: collapse !important;
            font-size: 8pt;
        }

        .reports-table thead {
            display: table-header-group;
        }

        .reports-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .reports-table th,
        .reports-table td {
            padding: 5px 6px !important;
            border: 1px solid #D5DDEB !important;
            overflow-wrap: anywhere;
            color: #17233D !important;
            vertical-align: top;
        }

        .reports-table th {
            background: #112250 !important;
            color: #FFFFFF !important;
            font-size: 7pt;
        }

        .reports-table .total-row td {
            background: #EEE9D8 !important;
            color: #112250 !important;
        }

        .reports-table tbody tr:nth-child(even) td {
            background: #F7F8FB !important;
        }

        .reports-table .empty-row td {
            text-align: center !important;
        }

        .patient-report {
            padding: 0;
            border: none;
            border-radius: 0;
            box-shadow: none;
        }

        .patient-info-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .patient-section {
            break-inside: auto;
        }

        .patient-section h3 {
            break-after: avoid;
            page-break-after: avoid;
        }
    }
</style>

<div class="reports-page">

    <!-- Page Header -->
    <div class="reports-header">
        <h1>Reports</h1>
    </div>

    <!-- Filters -->
    <form
        method="GET"
        action="<?php echo e(route('reports.index')); ?>"
        class="reports-filter"
    >

        <div class="reports-field">
            <label for="date_from">From</label>
            <input
                type="date"
                id="date_from"
                name="date_from"
                value="<?php echo e($from); ?>"
            >
        </div>

        <div class="reports-field">
            <label for="date_to">To</label>
            <input
                type="date"
                id="date_to"
                name="date_to"
                value="<?php echo e($to); ?>"
            >
        </div>

        <div class="reports-field">
            <label for="report_type">Report Type</label>

            <select id="report_type" name="report_type">
                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option
                        value="<?php echo e($key); ?>"
                        <?php echo e($type === $key ? 'selected' : ''); ?>

                    >
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div class="reports-field">
            <label for="patient_name">
                Search patient (Name or ID)
            </label>

            <input
                type="text"
                id="patient_name"
                name="patient_name"
                value="<?php echo e($patientName); ?>"
                placeholder="Name or Patient ID"
            >
        </div>

        <button
            type="submit"
            name="generate"
            value="1"
            class="reports-btn"
        >
            Generate Report
        </button>

        <button
            type="button"
            class="reports-btn light"
            onclick="window.print()"
        >
            Print / Save as PDF
        </button>

        <input
            type="hidden"
            name="patient_id"
            value="<?php echo e($patientId); ?>"
        >

        <input
            type="hidden"
            name="service_id"
            value="<?php echo e($serviceId); ?>"
        >

    </form>

    <?php if(request()->boolean('generate')): ?>

        <div class="reports-result">

            <!-- Print Header -->
            <div class="reports-print-header">

                <div class="reports-print-brand">

                    <img
                        src="<?php echo e(asset('assets/logo.png')); ?>"
                        alt="Mendoza Dental Clinic"
                    >

                    <div>
                        <h2>Mendoza Dental Clinic</h2>
                        <p>Dental Clinic Management System</p>
                    </div>

                </div>

                <div class="reports-print-info">

                    <strong><?php echo e($types[$type]); ?></strong>

                    <small>
                        <?php echo e($from ?: 'All dates'); ?>

                        to
                        <?php echo e($to ?: 'Present'); ?>

                    </small>

                    <small>
                        Generated: <?php echo e(now()->format('F d, Y h:i A')); ?>

                    </small>

                </div>

            </div>

            <!-- PATIENT RECORD REPORT -->
            <?php if($type === 'patient_record'): ?>

                <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $patient): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                    <div class="patient-report">

                        <div class="patient-report-title">

                            <?php echo e($patient->name); ?>


                            <span class="patient-report-id">
                                P<?php echo e(str_pad($patient->id, 3, '0', STR_PAD_LEFT)); ?>

                            </span>

                        </div>

                        <div class="patient-info-grid">

                            <div class="patient-info-item">
                                <small>Birthday / Age</small>
                                <strong>
                                    <?php echo e($patient->birthday ?? '—'); ?>

                                    /
                                    <?php echo e($patient->age ?? '—'); ?>

                                </strong>
                            </div>

                            <div class="patient-info-item">
                                <small>Sex</small>
                                <strong><?php echo e($patient->sex ?? '—'); ?></strong>
                            </div>

                            <div class="patient-info-item">
                                <small>Civil Status</small>
                                <strong><?php echo e($patient->civil_status ?? '—'); ?></strong>
                            </div>

                            <div class="patient-info-item">
                                <small>Occupation</small>
                                <strong><?php echo e($patient->occupation ?? '—'); ?></strong>
                            </div>

                            <div class="patient-info-item">
                                <small>Contact</small>
                                <strong><?php echo e($patient->contact ?? '—'); ?></strong>
                            </div>

                            <div class="patient-info-item">
                                <small>Referred By</small>
                                <strong><?php echo e($patient->referred_by ?? '—'); ?></strong>
                            </div>

                            <div class="patient-info-item" style="grid-column: 1 / -1;">
                                <small>Address</small>
                                <strong><?php echo e($patient->address ?? '—'); ?></strong>
                            </div>

                        </div>

                        <!-- Dental History -->
                        <div class="patient-section">

                            <h3>Dental History</h3>

                            <div class="reports-table-wrap">
                                <table class="reports-table">

                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Good Health</th>
                                            <th>Flagged Conditions</th>
                                            <th>Other Allergies</th>
                                            <th>Treated By Physician For</th>
                                            <th>Previous Extraction</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php $__empty_2 = true; $__currentLoopData = $patient->dentalHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $history): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>

                                            <?php
                                                $conditionLabels = [
                                                    'rheumatic_fever' => 'Rheumatic Fever',
                                                    'heart_condition' => 'A Heart Condition',
                                                    'diabetes' => 'Diabetes',
                                                    'kidney_disease' => 'Kidney Disease',
                                                    'high_bp' => 'High Blood Pressure',
                                                    'anemia' => 'Anemia',
                                                    'hepatitis' => 'Hepatitis',
                                                    'asthma' => 'Asthma',
                                                    'epilepsy' => 'Epilepsy',
                                                    'allergies' => 'Any Allergies',
                                                    'penicillin' => 'Allergic to Penicillin',
                                                    'taking_medicine' => 'Taking Medicine',
                                                    'treated_physician' => 'Being Treated by a Physician',
                                                    'pregnant' => 'Pregnant',
                                                    'bleeder' => 'Bleeder',
                                                    'menstruating' => 'On Menstruation',
                                                ];

                                                $answers = json_decode($history->answers ?? '', true) ?: [];

                                                $flagged = [];

                                                foreach ($conditionLabels as $key => $label) {
                                                    if (($answers[$key] ?? '') === 'Yes') {
                                                        $flagged[] = $label;
                                                    }
                                                }
                                            ?>

                                            <tr>
                                                <td><?php echo e($history->record_date); ?></td>

                                                <td>
                                                    <?php echo e(($answers['good_health'] ?? '') === 'Yes' ? 'Yes' : 'No'); ?>

                                                </td>

                                                <td>
                                                    <?php echo e(!empty($flagged) ? implode(', ', $flagged) : 'None'); ?>

                                                </td>

                                                <td><?php echo e($history->allergy_others ?: '—'); ?></td>

                                                <td><?php echo e($history->physician_reason ?: '—'); ?></td>

                                                <td><?php echo e($history->previous_extraction ?: '—'); ?></td>

                                                <td><?php echo e($history->notes ?: '—'); ?></td>
                                            </tr>

                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>

                                            <tr class="empty-row">
                                                <td colspan="7">
                                                    No dental history in this period.
                                                </td>
                                            </tr>

                                        <?php endif; ?>

                                    </tbody>

                                </table>
                            </div>

                        </div>

                        <!-- Examination Records -->
                        <div class="patient-section">

                            <h3>Examination Records</h3>

                            <div class="reports-table-wrap">
                                <table class="reports-table">

                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Chief Complaint</th>
                                            <th>Findings</th>
                                            <th>Diagnosis</th>
                                            <th>Tooth Chart</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php $__empty_2 = true; $__currentLoopData = $patient->examinations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $exam): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>

                                            <?php
                                                $toothChart = json_decode($exam->tooth_chart ?? '', true) ?: [];

                                                $toothChart = collect($toothChart)->filter(function ($condition, $tooth) {
                                                    return !empty($tooth) && !empty($condition);
                                                });
                                            ?>

                                            <tr>
                                                <td><?php echo e($exam->exam_date); ?></td>
                                                <td><?php echo e($exam->chief_complaint ?: '—'); ?></td>
                                                <td><?php echo e($exam->findings ?: '—'); ?></td>
                                                <td><?php echo e($exam->diagnosis ?: '—'); ?></td>

                                                <td>
                                                    <?php $__empty_3 = true; $__currentLoopData = $toothChart; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tooth => $condition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_3 = false; ?>
                                                        #<?php echo e($tooth); ?> <?php echo e($condition); ?><?php if(!$loop->last): ?>, <?php endif; ?>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_3): ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>

                                                <td><?php echo e($exam->notes ?: '—'); ?></td>
                                            </tr>

                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>

                                            <tr class="empty-row">
                                                <td colspan="6">
                                                    No examinations in this period.
                                                </td>
                                            </tr>

                                        <?php endif; ?>

                                    </tbody>

                                </table>
                            </div>

                        </div>

                        <!-- Treatment Records -->
                        <div class="patient-section">

                            <h3>Treatment Records</h3>

                            <div class="reports-table-wrap">
                                <table class="reports-table">

                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Tooth #</th>
                                            <th>Services</th>
                                            <th>Dentist</th>
                                            <th>Value</th>
                                            <th>Paid</th>
                                            <th>Balance</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php $__empty_2 = true; $__currentLoopData = $patient->treatments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $treatment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>

                                            <?php
                                                $value = (float) $treatment->value_of_work;
                                                $paid = (float) $treatment->amount_paid;
                                                $balance = (float) $treatment->balance;

                                                if ($balance <= 0) {
                                                    $status = 'Paid';
                                                    $statusClass = 'status-paid';
                                                } elseif ($paid > 0) {
                                                    $status = 'Partial';
                                                    $statusClass = 'status-partial';
                                                } else {
                                                    $status = 'Unpaid';
                                                    $statusClass = 'status-unpaid';
                                                }
                                            ?>

                                            <tr>
                                                <td><?php echo e($treatment->treatment_date); ?></td>
                                                <td><?php echo e($treatment->tooth_no ?: '—'); ?></td>
                                                <td><?php echo e($treatment->services ?: '—'); ?></td>
                                                <td><?php echo e($treatment->dentist ?: '—'); ?></td>
                                                <td class="amount">₱<?php echo e(number_format($value, 2)); ?></td>
                                                <td class="amount">₱<?php echo e(number_format($paid, 2)); ?></td>
                                                <td class="amount">₱<?php echo e(number_format($balance, 2)); ?></td>
                                                <td>
                                                    <span class="<?php echo e($statusClass); ?>">
                                                        <?php echo e($status); ?>

                                                    </span>
                                                </td>
                                            </tr>

                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>

                                            <tr class="empty-row">
                                                <td colspan="8">
                                                    No treatments in this period.
                                                </td>
                                            </tr>

                                        <?php endif; ?>

                                        <?php if($patient->treatments->isNotEmpty()): ?>

                                            <tr class="total-row">
                                                <td colspan="4">
                                                    Totals (<?php echo e($patient->treatments->count()); ?> records)
                                                </td>
                                                <td>₱<?php echo e(number_format($patient->treatments->sum('value_of_work'), 2)); ?></td>
                                                <td>₱<?php echo e(number_format($patient->treatments->sum('amount_paid'), 2)); ?></td>
                                                <td>₱<?php echo e(number_format($patient->treatments->sum('balance'), 2)); ?></td>
                                                <td></td>
                                            </tr>

                                        <?php endif; ?>

                                    </tbody>

                                </table>
                            </div>

                        </div>

                        <!-- Payment History -->
                        <div class="patient-section">

                            <h3>Payment History</h3>

                            <div class="reports-table-wrap">
                                <table class="reports-table">

                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Treatment</th>
                                            <th>Method</th>
                                            <th>Notes</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php $__empty_2 = true; $__currentLoopData = $patient->payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>

                                            <tr>
                                                <td><?php echo e($payment->payment_date); ?></td>
                                                <td><?php echo e($payment->services ?: '—'); ?></td>
                                                <td><?php echo e($payment->method ?: '—'); ?></td>
                                                <td><?php echo e($payment->notes ?: '—'); ?></td>
                                                <td class="amount">
                                                    ₱<?php echo e(number_format((float) $payment->amount, 2)); ?>

                                                </td>
                                            </tr>

                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>

                                            <tr class="empty-row">
                                                <td colspan="5">
                                                    No payments in this period.
                                                </td>
                                            </tr>

                                        <?php endif; ?>

                                        <?php if($patient->payments->isNotEmpty()): ?>

                                            <tr class="total-row">
                                                <td colspan="4">Total payments</td>
                                                <td>
                                                    ₱<?php echo e(number_format($patient->payments->sum('amount'), 2)); ?>

                                                </td>
                                            </tr>

                                        <?php endif; ?>

                                    </tbody>

                                </table>
                            </div>

                        </div>

                    </div>

                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                    <p style="text-align:center; color:#77766F;">
                        No patient records found for the selected filters.
                    </p>

                <?php endif; ?>

            <!-- DENTAL HISTORY REPORT -->
            <?php elseif($type === 'history'): ?>

                <?php
                    $conditionLabels = [
                        'rheumatic_fever' => 'Rheumatic Fever',
                        'heart_condition' => 'A Heart Condition',
                        'diabetes' => 'Diabetes',
                        'kidney_disease' => 'Kidney Disease',
                        'high_bp' => 'High Blood Pressure',
                        'anemia' => 'Anemia',
                        'hepatitis' => 'Hepatitis',
                        'asthma' => 'Asthma',
                        'epilepsy' => 'Epilepsy',
                        'allergies' => 'Any Allergies',
                        'penicillin' => 'Allergic to Penicillin',
                        'taking_medicine' => 'Taking Medicine',
                        'treated_physician' => 'Being Treated by a Physician',
                        'pregnant' => 'Pregnant',
                        'bleeder' => 'Bleeder',
                        'menstruating' => 'On Menstruation',
                    ];
                ?>

                <div class="reports-table-wrap">

                    <table class="reports-table">

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Patient</th>
                                <th>Good Health</th>
                                <th>Flagged Conditions</th>
                                <th>Other Allergies</th>
                                <th>Treated By Physician For</th>
                                <th>Previous Extraction</th>
                                <th>Notes</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                                <?php
                                    $answers = json_decode($record->answers ?? '', true) ?: [];

                                    $flagged = [];

                                    foreach ($conditionLabels as $key => $label) {
                                        if (($answers[$key] ?? '') === 'Yes') {
                                            $flagged[] = $label;
                                        }
                                    }
                                ?>

                                <tr>

                                    <td><?php echo e($record->record_date); ?></td>

                                    <td><?php echo e($record->patient_name ?? '—'); ?></td>

                                    <td>
                                        <?php echo e(($answers['good_health'] ?? '') === 'Yes' ? 'Yes' : 'No'); ?>

                                    </td>

                                    <td>
                                        <?php echo e(!empty($flagged) ? implode(', ', $flagged) : 'None'); ?>

                                    </td>

                                    <td><?php echo e($record->allergy_others ?: '—'); ?></td>

                                    <td><?php echo e($record->physician_reason ?: '—'); ?></td>

                                    <td><?php echo e($record->previous_extraction ?: '—'); ?></td>

                                    <td><?php echo e($record->notes ?: '—'); ?></td>

                                </tr>

                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                                <tr class="empty-row">
                                    <td colspan="8">
                                        No dental history records found for the selected filters.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            <!-- OTHER REPORTS -->
            <?php else: ?>

                <div class="reports-table-wrap">

                    <table class="reports-table">

                        <thead>
                            <tr>
                                <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <th><?php echo e($label); ?></th>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                                <tr>

                                    <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                        <td>

                                            <?php if($field === 'patient_code'): ?>

                                                P<?php echo e(str_pad($record->id, 3, '0', STR_PAD_LEFT)); ?>


                                            <?php elseif(in_array($field, [
                                                'value_of_work',
                                                'amount_paid',
                                                'balance',
                                                'amount',
                                                'total_billed',
                                                'balance_total'
                                            ])): ?>

                                                ₱<?php echo e(number_format((float)($record->$field ?? 0), 2)); ?>


                                            <?php elseif($field === 'tooth_chart'): ?>

                                                <?php
                                                    $toothChart = json_decode($record->tooth_chart ?? '', true) ?: [];

                                                    $toothChart = collect($toothChart)->filter(function ($condition, $tooth) {
                                                        return !empty($tooth) && !empty($condition);
                                                    });
                                                ?>

                                                <?php $__empty_2 = true; $__currentLoopData = $toothChart; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tooth => $condition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                                                    #<?php echo e($tooth); ?> <?php echo e($condition); ?><?php if(!$loop->last): ?>, <?php endif; ?>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                                                    -
                                                <?php endif; ?>

                                            <?php elseif($field === 'answers'): ?>

                                                <?php echo e($record->$field ?: '—'); ?>


                                            <?php else: ?>

                                                <?php echo e($record->$field ?? '—'); ?>


                                            <?php endif; ?>

                                        </td>

                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                </tr>

                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                                <tr class="empty-row">
                                    <td colspan="<?php echo e(max(1, count($columns))); ?>">
                                        No records found for the selected filters.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

            <!-- Footer -->
            <div style="margin-top: 14px; color: #77766F; font-size: 11px;">
                DentalCare · Mendoza Dental Clinic

                <span style="float: right;">
                    Confidential Patient Information
                </span>
            </div>

        </div>

    <?php endif; ?>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/reports/index.blade.php ENDPATH**/ ?>