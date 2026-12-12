
@extends('layouts.app')

@section('title', 'Examination Record')

@section('content')
@php
    $formatDate = function ($date, $format = 'Y-m-d') {
        return $date ? \Carbon\Carbon::parse($date)->format($format) : '—';
    };

    $patientCode = 'P' . str_pad($patient->id, 3, '0', STR_PAD_LEFT);

    $toothRows = [
        [18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28],
        [48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38],
        [55,54,53,52,51,61,62,63,64,65],
        [85,84,83,82,81,71,72,73,74,75],
    ];

    $toothChart = (array) json_decode($exam->tooth_chart ?? '{}', true);
@endphp

<div class="exam-view-page">
    <div class="exam-view-heading">
        <h1>Examination Record</h1>
        <a href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => 'exam']) }}" class="exam-back-link">
            ← Back to Examination Record list
        </a>
    </div>

    <section class="exam-patient-card">
        <div class="exam-patient-details">
            <h2>{{ $patient->name }}</h2>
            <p>{{ $patientCode }} · {{ $formatDate($exam->exam_date) }}</p>
        </div>

        <a href="{{ route('patients.show', $patient->id) }}" class="exam-profile-btn">
            Patient Profile
        </a>
    </section>

    <section class="exam-record-card">
        <div class="exam-summary-grid">
            <div class="exam-summary-item">
                <span>Chief complaint</span>
                <p>{{ $exam->chief_complaint ?: '—' }}</p>
            </div>

            <div class="exam-summary-item">
                <span>Diagnosis</span>
                <p>{{ $exam->diagnosis ?: '—' }}</p>
            </div>

            <div class="exam-summary-item">
                <span>Notes</span>
                <p>{{ $exam->notes ?: '—' }}</p>
            </div>
        </div>

        <section class="exam-detail-section">
            <h3>Findings</h3>
            <p class="exam-findings">{{ $exam->findings ?: '—' }}</p>
        </section>

        <section class="exam-detail-section exam-tooth-section">
            <h3>Tooth Chart</h3>

            <div class="exam-tooth-chart">
                @foreach($toothRows as $rowIndex => $row)
                    @if($rowIndex === 0)
                        <div class="exam-tooth-group-label">Permanent teeth</div>
                    @elseif($rowIndex === 2)
                        <div class="exam-tooth-group-label exam-primary-label">Primary teeth</div>
                    @endif

                    <div class="exam-tooth-row {{ $rowIndex >= 2 ? 'primary-teeth' : '' }}">
                        @foreach($row as $tooth)
                            @php $status = $toothChart[$tooth] ?? ''; @endphp

                            <div class="exam-tooth-cell {{ $status ? strtolower($status) : '' }}"
                                 title="Tooth {{ $tooth }}{{ $status ? ' - ' . $status : '' }}">
                                <span>{{ $status ? substr($status, 0, 2) : '' }}</span>
                                <strong>{{ $tooth }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="exam-tooth-legend">
                <span><i class="legend-dot caries-dot"></i> Caries</span>
                <span><i class="legend-dot filled-dot"></i> Filled</span>
                <span><i class="legend-dot missing-dot"></i> Missing</span>
                <span><i class="legend-dot extract-dot"></i> Extract</span>
                <span><i class="legend-dot crown-dot"></i> Crown</span>
            </div>
        </section>
    </section>
</div>

<style>
.exam-view-page {
    padding: 26px 30px 38px;
    color: #112250;
}

.exam-view-heading {
    margin-bottom: 12px;
}

.exam-view-heading h1 {
    margin: 0 0 14px;
    color: #112250;
    font-size: 27px;
    line-height: 1.2;
    font-weight: 750;
}

.exam-back-link {
    color: #3b507d;
    font-size: 13px;
    text-decoration: none;
}

.exam-back-link:hover {
    text-decoration: underline;
}

.exam-patient-card,
.exam-record-card {
    background: #fff;
    border: 1px solid #e8e1d4;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(17, 34, 80, .05);
}

.exam-patient-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 17px 19px;
    margin-bottom: 18px;
}

.exam-patient-details h2 {
    margin: 0 0 3px;
    color: #112250;
    font-size: 21px;
    font-weight: 750;
}

.exam-patient-details p {
    margin: 0;
    color: #777b84;
    font-size: 12px;
}

.exam-profile-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 15px;
    border: 1px solid #344d82;
    border-radius: 7px;
    color: #344d82;
    background: #fff;
    font-size: 12px;
    text-decoration: none;
    white-space: nowrap;
}

.exam-profile-btn:hover {
    background: #f6f7fa;
}

.exam-record-card {
    padding: 18px 19px 20px;
}

.exam-summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 13px;
}

.exam-summary-item {
    min-width: 0;
}

.exam-summary-item span {
    display: block;
    margin-bottom: 3px;
    color: #777b84;
    font-size: 12px;
}

.exam-summary-item p {
    margin: 0;
    color: #112250;
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.exam-detail-section {
    margin-top: 12px;
}

.exam-detail-section h3 {
    margin: 0 0 13px;
    color: #112250;
    font-size: 16px;
    font-weight: 750;
}

.exam-findings {
    margin: 0;
    color: #243b69;
    font-size: 13px;
    line-height: 1.55;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.exam-tooth-section {
    margin-top: 20px;
}

.exam-tooth-chart {
    width: max-content;
    max-width: 100%;
}

.exam-tooth-group-label {
    margin: 0 0 4px;
    color: #777b84;
    font-size: 11px;
}

.exam-primary-label {
    margin-top: 8px;
}

.exam-tooth-row {
    display: flex;
    gap: 4px;
    margin-bottom: 4px;
}

.exam-tooth-row.primary-teeth {
    margin-top: 0;
}

.exam-tooth-cell {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    width: 48px;
    height: 42px;
    flex: 0 0 48px;
    padding: 3px 2px 2px;
    border: 1px solid #cfc7b7;
    border-radius: 7px;
    background: #fff;
    color: #193665;
}

.exam-tooth-cell span {
    min-height: 12px;
    color: #112250;
    font-size: 10px;
    font-weight: 750;
}

.exam-tooth-cell strong {
    display: block;
    width: calc(100% + 4px);
    padding: 2px 0;
    background: #eee9d9;
    color: #193665;
    font-size: 10px;
    font-weight: 650;
    text-align: center;
}

.exam-tooth-cell.caries {
    background: #f8d9d5;
    border-color: #d88a7e;
}

.exam-tooth-cell.filled {
    background: #d9e9fb;
    border-color: #7da8d8;
}

.exam-tooth-cell.missing {
    background: #e7e7e7;
    border-color: #aaa;
}

.exam-tooth-cell.extract {
    background: #f7e8bf;
    border-color: #d6ae4d;
}

.exam-tooth-cell.crown {
    background: #e3d9f5;
    border-color: #aa91d1;
}

.exam-tooth-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 11px;
    padding-top: 9px;
    border-top: 1px solid #eeeae2;
    color: #697387;
    font-size: 10px;
}

.exam-tooth-legend span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.legend-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 3px;
}

.caries-dot { background: #e9877e; }
.filled-dot { background: #5296df; }
.missing-dot { background: #aaa; }
.extract-dot { background: #d6ae4d; }
.crown-dot { background: #aa91d1; }

@media (max-width: 850px) {
    .exam-view-page {
        padding: 20px 16px 28px;
    }

    .exam-tooth-chart {
        overflow-x: auto;
    }
}

@media (max-width: 650px) {
    .exam-view-page {
        padding: 16px 12px 24px;
    }

    .exam-patient-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .exam-summary-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .exam-tooth-chart {
        max-width: 100%;
        overflow-x: auto;
        padding-bottom: 5px;
    }
}
</style>
@endsection
