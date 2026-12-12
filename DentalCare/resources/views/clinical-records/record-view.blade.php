@extends('layouts.app')

@section('title',
    $type === 'history'
        ? 'Dental History'
        : ($type === 'exam' ? 'Examination Record' : 'Treatment Record')
)

@section('content')

@php
    $formatDate = function ($date) {
        return $date
            ? \Carbon\Carbon::parse($date)->format('Y-m-d')
            : '—';
    };

    $formatMoney = function ($amount) {
        return '₱' . number_format((float) ($amount ?? 0), 2);
    };

    $toothChart = [];

    if ($type === 'exam') {
        $toothChart = json_decode($exam->tooth_chart ?? '[]', true) ?: [];
    }

    $permanentTop = [18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28];
    $permanentBottom = [48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38];
    $primaryTop = [55,54,53,52,51,61,62,63,64,65];
    $primaryBottom = [85,84,83,82,81,71,72,73,74,75];

    $toothStatus = function ($number) use ($toothChart) {
        return $toothChart[(string) $number]
            ?? $toothChart[$number]
            ?? '';
    };

    $statusShort = [
        'Caries' => 'Ca',
        'Filled' => 'Fi',
        'Missing' => 'Mi',
        'Extract' => 'Ex',
        'Crown' => 'Cr',
    ];

    $paymentStatus = 'Unpaid';
    $valueOfWork = (float) ($treatment->value_of_work ?? 0);
    $amountPaid = (float) ($treatment->amount_paid ?? 0);
    $balance = (float) ($treatment->balance ?? 0);

    if ($balance <= 0 && $valueOfWork > 0) {
        $paymentStatus = 'Paid';
    } elseif ($amountPaid > 0 && $balance > 0) {
        $paymentStatus = 'Partial';
    }
@endphp

<div class="record-view-page">

    {{-- DENTAL HISTORY --}}
    @if($type === 'history')

        <h1>Dental History</h1>

        <a class="record-back"
           href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => 'history']) }}">
            ← Back to Dental History list
        </a>

        <section class="record-patient-card">
            <div>
                <h2>{{ $patient->name }}</h2>
                <p>
                    P{{ str_pad($patient->id, 3, '0', STR_PAD_LEFT) }}
                    · {{ $formatDate($history->record_date) }}
                </p>
            </div>

            <a href="{{ route('patients.show', $patient->id) }}"
               class="record-profile-btn">
                Patient Profile
            </a>
        </section>

        <section class="record-details-card">
            <h3>Medical History</h3>

            <div class="history-questions">
                @foreach($questionLabels as $key => $label)
                    @php
                        $answer = $answers[$key] ?? 'No';
                        $answerClass = strtolower((string) $answer) === 'yes'
                            ? 'yes'
                            : 'no';
                    @endphp

                    <div class="history-question-row">
                        <span>{{ $label }}</span>
                        <span class="history-answer {{ $answerClass }}">
                            {{ $answer }}
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="history-extra-grid">
                <div>
                    <label>Other allergies</label>
                    <p>{{ $history->allergy_others ?: 'N/A' }}</p>
                </div>

                <div>
                    <label>Treated for</label>
                    <p>{{ $history->physician_reason ?: 'None' }}</p>
                </div>

                <div>
                    <label>Previous extraction</label>
                    <p>{{ $history->previous_extraction ?: 'None' }}</p>
                </div>

                <div>
                    <label>Notes</label>
                    <p>{{ $history->notes ?: '—' }}</p>
                </div>

                <div class="consent-detail">
                    <label>Consent</label>

                    @if($history->consent)
                        <span class="record-status signed">Signed</span>
                    @else
                        <span class="record-status unsigned">Unsigned</span>
                    @endif
                </div>
            </div>
        </section>

    {{-- EXAMINATION RECORD --}}
    @elseif($type === 'exam')

        <h1>Examination Record</h1>

        <a class="record-back"
           href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => 'exam']) }}">
            ← Back to Examination Record list
        </a>

        <section class="record-patient-card">
            <div>
                <h2>{{ $patient->name }}</h2>
                <p>
                    P{{ str_pad($patient->id, 3, '0', STR_PAD_LEFT) }}
                    · {{ $formatDate($exam->exam_date) }}
                </p>
            </div>

            <a href="{{ route('patients.show', $patient->id) }}"
               class="record-profile-btn">
                Patient Profile
            </a>
        </section>

        <section class="record-details-card">

            <div class="exam-info-grid">
                <div>
                    <label>Chief complaint</label>
                    <p>{{ $exam->chief_complaint ?: '—' }}</p>
                </div>

                <div>
                    <label>Diagnosis</label>
                    <p>{{ $exam->diagnosis ?: '—' }}</p>
                </div>

                <div>
                    <label>Notes</label>
                    <p>{{ $exam->notes ?: '—' }}</p>
                </div>
            </div>

            <div class="exam-findings">
                <h3>Findings</h3>
                <p>{{ $exam->findings ?: '—' }}</p>
            </div>

            <div class="exam-tooth-section">
                <h3>Tooth Chart</h3>

                <div class="tooth-group">
                    <label>Permanent teeth</label>

                    <div class="tooth-row">
                        @foreach($permanentTop as $number)
                            @php $status = $toothStatus($number); @endphp

                            <div class="tooth-box {{ strtolower($status) }}">
                                <span>{{ $statusShort[$status] ?? '' }}</span>
                                <small>{{ $number }}</small>
                            </div>
                        @endforeach
                    </div>

                    <div class="tooth-row">
                        @foreach($permanentBottom as $number)
                            @php $status = $toothStatus($number); @endphp

                            <div class="tooth-box {{ strtolower($status) }}">
                                <span>{{ $statusShort[$status] ?? '' }}</span>
                                <small>{{ $number }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="tooth-group">
                    <label>Primary teeth</label>

                    <div class="tooth-row">
                        @foreach($primaryTop as $number)
                            @php $status = $toothStatus($number); @endphp

                            <div class="tooth-box {{ strtolower($status) }}">
                                <span>{{ $statusShort[$status] ?? '' }}</span>
                                <small>{{ $number }}</small>
                            </div>
                        @endforeach
                    </div>

                    <div class="tooth-row">
                        @foreach($primaryBottom as $number)
                            @php $status = $toothStatus($number); @endphp

                            <div class="tooth-box {{ strtolower($status) }}">
                                <span>{{ $statusShort[$status] ?? '' }}</span>
                                <small>{{ $number }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="tooth-legend">
                    <span><i class="legend-dot caries"></i> Caries</span>
                    <span><i class="legend-dot filled"></i> Filled</span>
                    <span><i class="legend-dot missing"></i> Missing</span>
                    <span><i class="legend-dot extract"></i> Extract</span>
                    <span><i class="legend-dot crown"></i> Crown</span>
                </div>
            </div>

        </section>

    {{-- TREATMENT RECORD --}}
    @elseif($type === 'treatment')

        <h1>Treatment Record</h1>

        <a class="record-back"
           href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => 'treatment']) }}">
            ← Back to Treatment Records list
        </a>

        <section class="record-patient-card">
            <div>
                <h2>{{ $patient->name }}</h2>

                <p>
                    P{{ str_pad($patient->id, 3, '0', STR_PAD_LEFT) }}
                    · {{ $formatDate($treatment->treatment_date) }}
                </p>
            </div>

            <div class="record-patient-actions">
                <a href="{{ route('patients.show', $patient->id) }}"
                   class="record-profile-btn">
                    Patient Profile
                </a>

                <a href="{{ route('billing.show', $treatment->id) }}"
                   class="record-profile-btn billing-btn">
                    Billing
                </a>
            </div>
        </section>

        <section class="record-details-card">

            <div class="treatment-info-grid">

                <div>
                    <label>Tooth #</label>
                    <p>{{ $treatment->tooth_no ?: '—' }}</p>
                </div>

                <div class="treatment-service-field">
                    <label>Services Rendered</label>
                    <p>{{ $treatment->services ?: '—' }}</p>
                </div>

                <div>
                    <label>Dentist</label>
                    <p>{{ $treatment->dentist ?: '—' }}</p>
                </div>

                <div>
                    <label>Value of Work</label>
                    <p>{{ $formatMoney($valueOfWork) }}</p>
                </div>

                <div>
                    <label>Amount Paid</label>
                    <p>{{ $formatMoney($amountPaid) }}</p>
                </div>

                {{-- BALANCE --}}
                <div class="treatment-balance-field">
                    <label>Balance</label>

                    <div class="balance-value-row">
                        <span class="balance-amount">
                            {{ $formatMoney($balance) }}
                        </span>

                        <span class="payment-status {{ strtolower($paymentStatus) }}">
                            {{ $paymentStatus }}
                        </span>
                    </div>
                </div>

                {{-- PATIENT SIGNATURE --}}
                <div class="treatment-signature-field">
                    <label>Patient Signature</label>

                    <div class="signature-value-row">
                        @if($treatment->signed)
                            <span class="record-status signed">✔ Signed</span>
                        @else
                            <span class="record-status unsigned">Not Signed</span>
                        @endif
                    </div>
                </div>

            </div>

        </section>

    @endif

</div>

<style>
.record-view-page {
    margin-left: -28px;
    margin-right: -28px;
    padding: 12px 32px 30px;
    width: auto;
    color: #112250;
    box-sizing: border-box;
}

.record-view-page h1 {
    margin: 0 0 11px;
    color: #112250;
    font-size: 25px;
    font-weight: 750;
}

.record-back {
    display: inline-block;
    margin-bottom: 9px;
    color: #3B507D;
    text-decoration: none;
    font-size: 13px;
}

.record-back:hover {
    text-decoration: underline;
}

.record-patient-card,
.record-details-card {
    background: #fff;
    border: 1px solid #E3DECE;
    border-radius: 11px;
    box-shadow: 0 2px 8px rgba(17, 34, 80, .035);
}

.record-patient-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    margin-bottom: 13px;
}

.record-patient-card h2 {
    margin: 0 0 3px;
    color: #112250;
    font-size: 19px;
    font-weight: 750;
}

.record-patient-card p {
    margin: 0;
    color: #777B84;
    font-size: 13px;
}

.record-patient-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
}

.record-profile-btn {
    display: inline-block;
    padding: 8px 14px;
    border: 1px solid #3B507D;
    border-radius: 7px;
    color: #3B507D;
    background: #fff;
    text-decoration: none;
    font-size: 13px;
    white-space: nowrap;
}

.record-profile-btn:hover {
    background: #F5F6FA;
}

.billing-btn {
    color: #fff;
    background: #112250;
    border-color: #112250;
}

.billing-btn:hover {
    background: #1E3166;
}

/* General details card */

.record-details-card {
    padding: 15px 16px;
}

.record-details-card h3 {
    margin: 0 0 10px;
    color: #112250;
    font-size: 16px;
    font-weight: 750;
}

/* Dental History */

.history-question-row {
    min-height: 31px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    padding: 4px 8px;
    border-bottom: 1px solid #E3DECE;
    color: #112250;
    font-size: 13px;
}

.history-answer {
    justify-self: center;
    min-width: 37px;
    padding: 3px 9px;
    border-radius: 20px;
    text-align: center;
    font-size: 11px;
}

.history-answer.yes {
    color: #C04444;
    background: #FBE4E4;
}

.history-answer.no {
    color: #555;
    background: #EEEEEE;
}

.history-extra-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    column-gap: 18px;
    row-gap: 10px;
    padding-top: 9px;
}

.history-extra-grid label,
.exam-info-grid label,
.treatment-info-grid label {
    display: block;
    margin-bottom: 3px;
    color: #777B84;
    font-size: 12px;
}

.history-extra-grid p,
.exam-info-grid p,
.exam-findings p,
.treatment-info-grid p {
    margin: 0;
    color: #112250;
    font-size: 13px;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.record-status {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
}

.record-status.signed {
    color: #16834D;
    background: #DDF5E7;
}

.record-status.unsigned {
    color: #A33B35;
    background: #FBE4E4;
}

.consent-detail label {
    display: block;
    margin-bottom: 6px;
}

/* Examination details */

.exam-info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 12px;
}

.exam-findings {
    margin-bottom: 17px;
}

.exam-findings h3,
.exam-tooth-section h3 {
    margin-bottom: 10px;
}

.exam-findings p {
    line-height: 1.5;
}

.tooth-group {
    margin-bottom: 10px;
}

.tooth-group > label {
    display: block;
    margin-bottom: 5px;
    color: #777B84;
    font-size: 12px;
}

.tooth-row {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-bottom: 4px;
}

.tooth-box {
    width: 45px;
    height: 38px;
    border: 1px solid #CFC7B5;
    border-radius: 6px 6px 2px 2px;
    background: #fff;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    overflow: hidden;
}

.tooth-box span {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 700;
    color: #112250;
}

.tooth-box small {
    display: block;
    width: 100%;
    padding: 2px 0;
    background: #EEEBDD;
    color: #112250;
    text-align: center;
    font-size: 11px;
    line-height: 13px;
}

.tooth-box.caries {
    background: #FBE0E0;
}

.tooth-box.filled {
    background: #DCEBFA;
}

.tooth-box.missing {
    background: #E5E5E5;
}

.tooth-box.extract {
    background: #F8E6C9;
}

.tooth-box.crown {
    background: #E8DDF7;
}

.tooth-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 13px;
    color: #555B68;
    font-size: 11px;
}

.tooth-legend span {
    display: flex;
    align-items: center;
    gap: 5px;
}

.legend-dot {
    width: 9px;
    height: 9px;
    display: inline-block;
    border-radius: 3px;
}

.legend-dot.caries { background: #F0BABA; }
.legend-dot.filled { background: #A9CBEA; }
.legend-dot.missing { background: #BDBDBD; }
.legend-dot.extract { background: #EAC58C; }
.legend-dot.crown { background: #CBB5E8; }

/* Treatment details */

.treatment-info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    column-gap: 22px;
    row-gap: 20px;
}

.treatment-info-grid > div {
    min-width: 0;
}

.treatment-info-grid .treatment-service-field {
    grid-column: span 2;
}

.treatment-info-grid p {
    line-height: 1.5;
}

/* Balance amount and payment status */

.balance-value-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    min-height: 20px;
}

.balance-amount {
    color: #112250;
    font-size: 13px;
    font-weight: 750;
    line-height: 1.5;
}

.payment-status {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 650;
    white-space: nowrap;
}

.payment-status.paid {
    color: #16834D;
    background: #DDF5E7;
}

.payment-status.partial {
    color: #986B16;
    background: #FFF1D3;
}

.payment-status.unpaid {
    color: #A33B35;
    background: #FBE4E4;
}

/* Patient Signature */

.treatment-signature-field {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-start;
}

.treatment-signature-field label {
    margin-bottom: 3px;
    line-height: normal;
}

.signature-value-row {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    width: 100%;
    min-height: 20px;
    margin: 0;
    padding: 0;
    line-height: 1.5;
}

.signature-value-row .record-status {
    display: inline-block;
    margin: 0;
    vertical-align: top;
}

/* Responsive */

@media (max-width: 850px) {
    .record-view-page {
        margin-left: 0;
        margin-right: 0;
        padding: 20px 16px 25px;
    }
}

@media (max-width: 700px) {
    .history-extra-grid,
    .exam-info-grid,
    .treatment-info-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .record-patient-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .treatment-info-grid .treatment-service-field {
        grid-column: span 2;
    }

    .tooth-box {
        width: 40px;
    }
}

@media (max-width: 600px) {
    .record-view-page {
        padding: 15px 11px 20px;
    }
}
</style>

@endsection
