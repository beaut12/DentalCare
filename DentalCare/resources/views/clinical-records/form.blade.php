
@extends('layouts.app')

@section('title', ($record ? 'Edit ' : 'Add ') . ucfirst($type) . ' Record')

@section('content')

@php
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
    $otherService = $otherService ?? '';
    $otherFee = (float) ($otherFee ?? 0);
    $hasExistingPayments = $hasExistingPayments ?? false;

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
@endphp

<div class="clinical-form-page">

    <div class="form-heading">

        <h1>{{ $pageTitle }}</h1>

        <a
            href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => $type]) }}"
            class="back-link"
        >
            <span>←</span> Back
        </a>

        <p class="patient-information">
            Patient:
            <strong>{{ $patient->name }}</strong>
            <span>({{ $patientCode }})</span>
        </p>

    </div>

    <div class="clinical-form-card {{ $type === 'treatment' ? 'treatment-form-card' : '' }}">

        <form
            method="POST"
            action="{{ $record
                ? route('records.update', [$type, $record->id])
                : route('records.store', [$patient, $type]) }}"
            id="clinicalRecordForm"
        >

            @csrf

            @if($record)
                @method('PUT')
            @endif

            @if($errors->any())

                <div class="form-error">
                    <strong>Please check the following:</strong>

                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>

            @endif

            @if($type === 'history')

                <div class="history-date-field">

                    <label for="record_date">
                        Date <span>*</span>
                    </label>

                    <input
                        type="date"
                        id="record_date"
                        name="record_date"
                        value="{{ old('record_date', $record->record_date ?? now()->toDateString()) }}"
                        required
                    >

                </div>

                <h3 class="history-title">
                    Medical History (please check)
                </h3>

                <div class="history-table-wrap">

                    <table class="history-table">

                        <tbody>

                            @foreach($questions as $key => $question)

                                @php
                                    $answer = old(
                                        'answers.'.$key,
                                        $savedAnswers[$key] ?? 'No'
                                    );
                                @endphp

                                <tr>

                                    <td class="history-question">
                                        {{ $question }}
                                    </td>

                                    <td class="history-answer">

                                        <label>
                                            <input
                                                type="radio"
                                                name="answers[{{ $key }}]"
                                                value="Yes"
                                                {{ $answer === 'Yes' ? 'checked' : '' }}
                                            >
                                            Yes
                                        </label>

                                    </td>

                                    <td class="history-answer">

                                        <label>
                                            <input
                                                type="radio"
                                                name="answers[{{ $key }}]"
                                                value="No"
                                                {{ $answer === 'No' ? 'checked' : '' }}
                                            >
                                            No
                                        </label>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <div class="history-extra-grid">

                    <div class="form-field">

                        <label for="allergy_others">
                            Other allergies (indicate)
                        </label>

                        <input
                            type="text"
                            id="allergy_others"
                            name="allergy_others"
                            value="{{ old('allergy_others', $record->allergy_others ?? '') }}"
                        >

                    </div>

                    <div class="form-field">

                        <label for="physician_reason">
                            If treated by physician, for what?
                        </label>

                        <input
                            type="text"
                            id="physician_reason"
                            name="physician_reason"
                            value="{{ old('physician_reason', $record->physician_reason ?? '') }}"
                        >

                    </div>

                    <div class="form-field">

                        <label for="previous_extraction">
                            Previous extraction
                        </label>

                        <input
                            type="text"
                            id="previous_extraction"
                            name="previous_extraction"
                            value="{{ old('previous_extraction', $record->previous_extraction ?? '') }}"
                        >

                    </div>

                    <div class="form-field history-notes-field">

                        <label for="history_notes">
                            Notes
                        </label>

                        <textarea
                            id="history_notes"
                            name="notes"
                            rows="3"
                        >{{ old('notes', $record->notes ?? '') }}</textarea>

                    </div>

                </div>

                <label class="consent-field">

                    <input
                        type="checkbox"
                        name="consent"
                        value="1"
                        {{ old('consent', $record->consent ?? 0) ? 'checked' : '' }}
                    >

                    <span>
                        The patient/guardian consents to the recommended operations
                        and/or treatments necessary to restore oral and dental health,
                        releases the doctor from liability for any result, and agrees
                        to pay for all services rendered.
                    </span>

                </label>

            @elseif($type === 'exam')

                <div class="exam-top-grid">

                    <div class="form-field">

                        <label for="exam_date">
                            Date <span>*</span>
                        </label>

                        <input
                            type="date"
                            id="exam_date"
                            name="exam_date"
                            value="{{ old('exam_date', $record->exam_date ?? now()->toDateString()) }}"
                            required
                        >

                    </div>

                    <div class="form-field">

                        <label for="chief_complaint">
                            Chief Complaint:
                        </label>

                        <input
                            type="text"
                            id="chief_complaint"
                            name="chief_complaint"
                            placeholder="Enter chief complaint"
                            value="{{ old('chief_complaint', $record->chief_complaint ?? '') }}"
                        >

                    </div>

                </div>

                <div class="form-section exam-tooth-section">

                    <div class="exam-tooth-heading">

                        <h3>Tooth Chart</h3>

                        <p>
                            Click a tooth to cycle:
                            Caries → Filled → Missing → Extract → Crown
                        </p>

                    </div>

                    <div class="tooth-chart-container">

                        @foreach($toothRows as $rowIndex => $row)

                            @if($rowIndex === 0)
                                <div class="tooth-group-label">
                                    Permanent Teeth
                                </div>
                            @elseif($rowIndex === 2)
                                <div class="tooth-group-label">
                                    Primary Teeth
                                </div>
                            @endif

                            <div class="tooth-row {{ $rowIndex >= 2 ? 'primary-teeth' : '' }}">

                                @foreach($row as $tooth)

                                    @php
                                        $status = $chartData[$tooth] ?? '';
                                    @endphp

                                    <button
                                        type="button"
                                        class="tooth-cell {{ strtolower($status) }}"
                                        data-tooth="{{ $tooth }}"
                                        data-status="{{ $status }}"
                                        title="Tooth {{ $tooth }}"
                                    >

                                        <span>
                                            {{ $status ? substr($status, 0, 2) : '' }}
                                        </span>

                                        <strong>{{ $tooth }}</strong>

                                    </button>

                                @endforeach

                            </div>

                        @endforeach

                    </div>

                    <div class="tooth-legend">

                        <span>
                            <i class="legend-dot caries-dot"></i>
                            Caries
                        </span>

                        <span>
                            <i class="legend-dot filled-dot"></i>
                            Filled
                        </span>

                        <span>
                            <i class="legend-dot missing-dot"></i>
                            Missing
                        </span>

                        <span>
                            <i class="legend-dot extract-dot"></i>
                            Extract
                        </span>

                        <span>
                            <i class="legend-dot crown-dot"></i>
                            Crown
                        </span>

                    </div>

                    <input
                        type="hidden"
                        name="tooth_chart"
                        id="toothChartData"
                        value="{{ old('tooth_chart', $record->tooth_chart ?? '{}') }}"
                    >

                </div>

                <div class="exam-bottom-grid">

                    <div class="form-field">

                        <label for="findings">
                            Findings:
                        </label>

                        <textarea
                            id="findings"
                            name="findings"
                            rows="3"
                        >{{ old('findings', $record->findings ?? '') }}</textarea>

                    </div>

                    <div class="form-field">

                        <label for="diagnosis">
                            Diagnosis:
                        </label>

                        <input
                            type="text"
                            id="diagnosis"
                            name="diagnosis"
                            value="{{ old('diagnosis', $record->diagnosis ?? '') }}"
                        >

                    </div>

                    <div class="form-field full-width">

                        <label for="exam_notes">
                            Notes:
                        </label>

                        <textarea
                            id="exam_notes"
                            name="notes"
                            rows="3"
                        >{{ old('notes', $record->notes ?? '') }}</textarea>

                    </div>

                </div>

            @else

                <div class="treatment-top-grid">

                    <div class="form-field">

                        <label for="treatment_date">
                            Date <span>*</span>
                        </label>

                        <input
                            type="date"
                            id="treatment_date"
                            name="treatment_date"
                            value="{{ old('treatment_date', $record->treatment_date ?? now()->toDateString()) }}"
                            required
                        >

                    </div>

                    <div class="form-field">

                        <label for="tooth_no">
                            Tooth #:
                        </label>

                        <input
                            type="text"
                            id="tooth_no"
                            name="tooth_no"
                            placeholder="e.g. 16"
                            value="{{ old('tooth_no', $record->tooth_no ?? '') }}"
                        >

                    </div>

                    <div class="form-field">

                        <label for="dentist">
                            Dentist:
                        </label>

                        <input
                            type="text"
                            id="dentist"
                            name="dentist"
                            value="{{ old('dentist', $record->dentist ?? session('clinic_user.full_name')) }}"
                        >

                    </div>

                </div>

                <div class="form-section treatment-services-section">

                    <div class="form-section-heading">

                        <h3>
                            Services Rendered <span>*</span>
                        </h3>

                        <p>
                            (Tick every service performed)
                        </p>

                    </div>

                    <div class="service-grid">

                        @forelse($services as $service)

                            @php
                                $serviceId = (int) $service->id;

                                $isSelected = in_array(
                                    $serviceId,
                                    array_map('intval', (array) old('service_ids', $selectedServices))
                                );

                                $serviceFee = $service->default_fee;
                            @endphp

                            <div class="service-item {{ $isSelected ? 'selected' : '' }}">

                                <label class="service-name">

                                    <input
                                        type="checkbox"
                                        class="service-checkbox"
                                        name="service_ids[]"
                                        value="{{ $serviceId }}"
                                        data-service-name="{{ $service->name }}"
                                        {{ $isSelected ? 'checked' : '' }}
                                    >

                                    <span>
                                        {{ $service->name }}

                                        @if(!$service->active)
                                            <small>(Inactive)</small>
                                        @endif
                                    </span>

                                </label>

                                <div class="service-fee">

                                    <label for="fee_{{ $serviceId }}">
                                        Fee:
                                    </label>

                                    <div class="fee-input-wrap">

                                        <span>₱</span>

                                        <input
                                            type="number"
                                            id="fee_{{ $serviceId }}"
                                            class="service-fee-input"
                                            name="fees[{{ $serviceId }}]"
                                            min="0"
                                            step="0.01"
                                            value="{{ number_format((float) $serviceFee, 2, '.', '') }}"
                                            readonly
                                        >

                                    </div>

                                </div>

                            </div>

                        @empty

                            <p class="empty-services">
                                No services available. Please add services first.
                            </p>

                        @endforelse

                    </div>

                </div>

                <div class="other-service-grid">

                    <div class="form-field">

                        <label for="other_services">
                            Other service (not in the list above):
                        </label>

                        <input
                            type="text"
                            id="other_services"
                            name="other_services"
                            maxlength="150"
                            value="{{ old('other_services', $otherService) }}"
                            placeholder="Optional"
                        >

                    </div>

                    <div class="form-field">

                        <label for="other_fee">
                            Fee for other service (₱):
                        </label>

                        <div class="fee-input-wrap other-fee-wrap">

                            <span>₱</span>

                            <input
                                type="number"
                                id="other_fee"
                                name="other_fee"
                                min="0"
                                step="0.01"
                                value="{{ old('other_fee', number_format($otherFee, 2, '.', '')) }}"
                            >

                        </div>

                    </div>

                </div>

                <div class="billing-section">

                    <div class="form-section-heading">
                        <h3>Billing</h3>
                    </div>

                    <div class="billing-grid">

                        <div class="form-field">

                            <label for="value_of_work">
                                Value of Work (₱):
                            </label>

                            <input
                                type="text"
                                id="value_of_work"
                                value="{{ number_format($treatmentTotal, 2, '.', '') }}"
                                readonly
                            >

                        </div>

                        <div class="form-field">

                            <label for="amount_paid">
                                Amount Paid (₱):
                            </label>

                            <input
                                type="number"
                                id="amount_paid"
                                name="amount_paid"
                                min="0"
                                step="0.01"
                                value="{{ old('amount_paid', number_format($treatmentPaid, 2, '.', '')) }}"
                                {{ $hasExistingPayments ? 'readonly' : '' }}
                            >

                        </div>

                        <div class="form-field">

                            <label for="balance">
                                Balance (₱):
                            </label>

                            <input
                                type="text"
                                id="balance"
                                value="{{ number_format($treatmentBalance, 2, '.', '') }}"
                                readonly
                            >

                        </div>

                        @if(!$hasExistingPayments)

                            <div class="form-field">

                                <label for="pay_method">
                                    Payment Method:
                                </label>

                                <select id="pay_method" name="pay_method">

                                    @foreach(['Cash', 'GCash', 'Bank Transfer', 'Card', 'Other'] as $method)

                                        <option
                                            value="{{ $method }}"
                                            {{ old('pay_method', 'Cash') === $method ? 'selected' : '' }}
                                        >
                                            {{ $method }}
                                        </option>

                                    @endforeach

                                </select>

                            </div>

                        @endif

                    </div>

                </div>

                <label class="consent-field">

                    <input
                        type="checkbox"
                        name="signed"
                        value="1"
                        {{ old('signed', $record->signed ?? 0) ? 'checked' : '' }}
                    >

                    <span>
                        Patient has signed for this treatment.
                    </span>

                </label>

            @endif

            <div class="form-actions">

                <a
                    href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => $type]) }}"
                    class="cancel-btn"
                >
                    Cancel
                </a>

                <button type="submit" class="save-btn">
                    {{ $record ? 'Save Changes' : 'Save' }}
                </button>

            </div>

        </form>

    </div>

</div>

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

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

        const otherName = document.getElementById('other_services');
        const otherFeeInput = document.getElementById('other_fee');

        const paid = Math.max(0, parseFloat(paidInput.value) || 0);

        if (otherName && otherName.value.trim() !== '' && otherFeeInput) {
            total += Math.max(0, parseFloat(otherFeeInput.value) || 0);
        }

        const balance = Math.max(0, total - paid);

        totalInput.value = total.toFixed(2);
        balanceInput.value = balance.toFixed(2);

    }

    document.querySelectorAll('.service-fee-input').forEach(function (input) {

        input.addEventListener('input', calculateTreatmentTotal);

    });

    ['other_services', 'other_fee', 'amount_paid'].forEach(function (id) {

        const input = document.getElementById(id);

        if (input) {
            input.addEventListener('input', calculateTreatmentTotal);
        }

    });

    if (serviceCheckboxes.length) {
        calculateTreatmentTotal();
    }

});
</script>

@endpush

<style>


.clinical-form-page {
    margin-left: -28px;
    margin-right: -28px;
    padding: 12px 32px 30px;
    width: auto;
    color: #112250;
    box-sizing: border-box;
}

.form-heading {
    margin-bottom: 18px;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin: 0 0 10px;
    color: #344b76;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.back-link:hover {
    color: #142958;
}

.form-heading h1 {
    margin: 0 0 8px;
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
    padding: 18px 18px;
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

.history-date-field {
    width: 230px;
    margin-bottom: 12px;
}

.history-date-field label {
    display: block;
    margin-bottom: 7px;
    color: #243b69;
    font-size: 12px;
    font-weight: 650;
}

.history-date-field label span {
    color: #c34c46;
}

.history-date-field input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cfd4df;
    border-radius: 6px;
    background: #fff;
    color: #243b69;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.history-date-field input:focus {
    border-color: #526b9b;
    box-shadow: 0 0 0 2px rgba(82, 107, 155, .10);
}

.history-title {
    margin: 0 0 7px;
    padding: 0;
    color: #172d54;
    font-size: 15px;
    font-weight: 750;
    line-height: 1.3;
}

.history-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e4dfd2;
    border-radius: 7px;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    table-layout: fixed;
}

.history-table td {
    padding: 1px 12px;
    color: #34425d;
    border-bottom: 1px solid #eeeae2;
}

.history-table tr:last-child td {
    border-bottom: 0;
}

.history-question {
    width: 65%;
}

.history-answer {
    width: 17.5%;
    text-align: center;
    padding-left: 0 !important;
}

.history-answer label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 3px;
    color: #34425d;
    font-size: 12px;
    cursor: pointer;
}

.history-answer input[type="radio"] {
    width: 14px;
    height: 14px;
    margin: 0;
    accent-color: #193665;
    cursor: pointer;
}

.history-extra-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px 20px;
    margin: 22px 0;
}

.history-extra-grid .form-field input,
.history-extra-grid .form-field textarea {
    width: 100%;
}

.history-notes-field {
    grid-column: 1 / -1;
}

.consent-field {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 18px 0 8px;
    color: #34425d;
    font-size: 12px;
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

/* EXAMINATION RECORD */

.exam-top-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}

.exam-tooth-section {
    margin-top: 2px;
}

.exam-tooth-heading {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
}

.exam-tooth-heading h3 {
    margin: 0;
    color: #172d54;
    font-size: 14px;
    font-weight: 750;
}

.exam-tooth-heading p {
    margin: 0;
    color: #6f7788;
    font-size: 11px;
    font-weight: 600;
}

.tooth-chart-container {
    padding: 4px 0 2px;
    border: 0;
    overflow-x: auto;
}

.tooth-group-label {
    margin: 8px 0 5px;
    color: #777f8d;
    font-size: 10px;
    font-weight: 500;
    text-align: left;
    text-transform: none;
    letter-spacing: 0;
}

.tooth-row {
    display: flex;
    justify-content: flex-start;
    gap: 5px;
    min-width: 820px;
    margin: 5px 0;
}

.tooth-cell {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    width: 47px;
    height: 43px;
    flex: 0 0 47px;
    padding: 0;
    overflow: hidden;
    border: 1px solid #cfc8b9;
    border-radius: 7px;
    background: #fff;
    color: #243b69;
    cursor: pointer;
}

.tooth-cell span {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 0;
    font-size: 8px;
    font-weight: 750;
}

.tooth-cell strong {
    display: block;
    width: 100%;
    padding: 2px 0;
    background: #f0ede3;
    border-top: 1px solid #ded8ca;
    font-size: 10px;
    line-height: 14px;
    text-align: center;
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

.treatment-top-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 27px;
}

.treatment-form-card .form-field > label {
    margin-bottom: 5px;
    color: #10264d;
    font-size: 13px;
    font-weight: 600;
}

.treatment-form-card .form-field > input,
.treatment-form-card .form-field > select {
    min-height: 43px;
    border-color: #ddd5c3;
    border-radius: 9px;
    color: #172d54;
    font-size: 13px;
}

.treatment-services-section {
    margin-bottom: 17px;
}

.treatment-services-section .form-section-heading {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 8px;
    padding: 0;
    margin-bottom: 10px;
    background: transparent;
    border: 0;
    border-radius: 0;
}

.treatment-services-section .form-section-heading h3 {
    font-size: 16px;
}

.treatment-services-section .form-section-heading p {
    margin: 0;
    color: #5f6470;
    font-size: 12px;
    font-weight: 600;
}

.service-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    border: 0;
}

.service-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-width: 0;
    min-height: 63px;
    padding: 8px 13px;
    border: 1px solid #e5dece;
    border-radius: 11px;
    background: #fff;
}

.service-item:nth-child(odd) {
    border-right: 1px solid #e5dece;
}

.service-item.selected {
    background: #fff;
    border-color: #cfc5ad;
}

.service-name {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    color: #10264d;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.service-name input {
    width: 14px;
    height: 14px;
    flex: 0 0 14px;
    margin: 0;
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
    justify-content: flex-end;
    flex: 0 0 135px;
}

.service-fee > label,
.service-fee .fee-input-wrap > span {
    display: none;
}

.service-fee .fee-input-wrap {
    width: 100%;
}

.service-fee .fee-input-wrap input {
    width: 100%;
    min-width: 0;
    padding: 10px 12px;
    border: 1px solid #ddd5c3;
    border-radius: 9px;
    background: #f1efe6;
    color: #8d8a82;
    font-family: inherit;
    font-size: 13px;
    text-align: right;
}

.empty-services {
    padding: 20px;
    color: #858b99;
    font-size: 12px;
}

.other-service-grid {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(180px, 1fr);
    gap: 16px;
    margin: 17px 0 22px;
}

.other-fee-wrap {
    width: 100%;
}

.other-fee-wrap span {
    display: none;
}

.other-fee-wrap input {
    width: 100%;
    min-width: 0;
    padding: 10px 12px;
    border: 1px solid #ddd5c3;
    border-radius: 8px;
    background: #fff;
    color: #243b69;
    font-family: inherit;
    font-size: 13px;
}

.billing-section {
    margin: 18px 0 13px;
    border: 0;
    border-radius: 0;
    overflow: visible;
}

.billing-section .form-section-heading {
    padding: 0;
    margin-bottom: 11px;
    background: transparent;
    border: 0;
}

.billing-section .form-section-heading h3 {
    font-size: 16px;
}

.billing-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px 16px;
    padding: 0;
}

.billing-grid .form-field input {
    background: #fff;
}

.billing-grid .form-field input[readonly] {
    background: #fff;
}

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

@media (max-width: 850px) {

    .clinical-form-page {
        margin-left: 0;
        margin-right: 0;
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
        border-right: 1px solid #e5dece;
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
    .other-service-grid,
    .exam-top-grid,
    .treatment-top-grid {
        grid-template-columns: 1fr;
    }

    .history-date-field {
        width: 100%;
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

@endsection