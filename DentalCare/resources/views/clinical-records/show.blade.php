
@extends('layouts.app')

@section('title', 'Clinical Records')

@section('content')
@php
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
@endphp

<div class="cr-page">

    <div class="cr-page-heading">
        <h1>Clinical Records</h1>

        <div class="cr-breadcrumb">
            <a href="{{ route('clinical-records.index') }}">Clinical Records</a>
            <span>/</span>
            <strong>{{ $patient->name }}</strong>
        </div>
    </div>

    <section class="cr-patient-header">
        <div class="cr-avatar">{{ $initials ?: 'P' }}</div>

        <div class="cr-patient-identity">
            <h2>{{ $patient->name }}</h2>

            <div class="cr-patient-meta">
                <span class="cr-chip">P{{ str_pad($patient->id, 3, '0', STR_PAD_LEFT) }}</span>
                <span>{{ $age }}{{ is_numeric($age) ? ' yrs' : '' }}</span>

                @if($patient->sex)
                    <span class="cr-chip">{{ $patient->sex }}</span>
                @endif

                @if($patient->contact)
                    <span>{{ $patient->contact }}</span>
                @endif
            </div>
        </div>

        <a href="{{ route('patients.show', $patient->id) }}" class="cr-profile-btn">
            Patient Profile
        </a>
    </section>

    {{-- Medical Warning: Existing section retained --}}
    @if(!$latestHistory)
        <div class="cr-alert cr-alert-yellow">
            <strong>No dental history recorded yet.</strong>
            <span>Ask the patient about allergies and medical conditions before treatment.</span>
        </div>
    @elseif($hasMedicalAlert)
        <div class="cr-alert cr-alert-red">
            <div class="cr-alert-title">
                <strong>Medical alert</strong>
                <small>from the dental history of {{ $formatDate($latestHistory->record_date) }}</small>
            </div>

            @if($alertAllergies)
                <div><b>Allergies:</b> {{ implode(', ', $alertAllergies) }}</div>
            @endif

            @if($flaggedConditions)
                <div><b>Conditions:</b> {{ implode(', ', $flaggedConditions) }}</div>
            @endif
        </div>
    @else
        <div class="cr-alert cr-alert-green">
            <strong>No allergies or medical conditions flagged</strong>
            <small>from the dental history of {{ $formatDate($latestHistory->record_date) }}</small>
        </div>
    @endif

    <nav class="cr-tabs">
        @foreach(['overview' => 'Overview', 'history' => 'Dental History', 'exam' => 'Examination Records', 'treatment' => 'Treatment Records'] as $key => $label)
            <a
                class="{{ $tab === $key ? 'active' : '' }}"
                href="{{ route('clinical-records.show', ['patientId' => $patient->id, 'tab' => $key]) }}"
            >{{ $label }}</a>
        @endforeach
    </nav>

    @if($tab === 'overview')

        <div class="cr-overview-grid">

            <section class="cr-card">
                <h3>Dental History</h3>

                @if($latestHistory)
                    <div class="cr-kv">
                        <span>Allergies</span>
                        <strong>{{ $allergySummary }}</strong>
                    </div>

                    <div class="cr-kv">
                        <span>Medical conditions</span>
                        <strong>{{ $conditionSummary }}</strong>
                    </div>
                @else
                    <p class="cr-muted">No dental history recorded.</p>
                @endif

                <div class="cr-kv">
                    <span>Last cleaning</span>
                    <strong>{{ $lastCleaning ? $formatDate($lastCleaning->treatment_date, 'M Y') : '—' }}</strong>
                </div>

                <div class="cr-kv">
                    <span>Past procedures</span>
                    <strong>{{ $treatmentRecords->count() }}</strong>
                </div>
            </section>

            <section class="cr-card">
                <h3>Latest Examination</h3>

                @if($latestExam)
                    <small class="cr-date">{{ $formatDate($latestExam->exam_date) }}</small>

                    <div class="cr-kv">
                        <span>Chief complaint</span>
                        <strong>{{ $latestExam->chief_complaint ?: '—' }}</strong>
                    </div>

                    <div class="cr-kv">
                        <span>Findings</span>
                        <strong>{{ $latestExam->findings ? \Illuminate\Support\Str::limit($latestExam->findings, 90) : '—' }}</strong>
                    </div>

                    <div class="cr-kv">
                        <span>Diagnosis</span>
                        <strong>{{ $latestExam->diagnosis ?: '—' }}</strong>
                    </div>
                @else
                    <p class="cr-muted">No examinations recorded.</p>
                @endif
            </section>

            <section class="cr-card">
                <h3>Latest Treatment</h3>

                @if($latestTreatment)
                    <small class="cr-date">{{ $formatDate($latestTreatment->treatment_date) }}</small>

                    <div class="cr-kv">
                        <span>Procedure</span>
                        <strong>{{ $latestTreatment->services ?: '—' }}</strong>
                    </div>

                    <div class="cr-kv">
                        <span>Tooth</span>
                        <strong>{{ $latestTreatment->tooth_no ?: '—' }}</strong>
                    </div>

                    @php
                        $total = (float) ($latestTreatment->value_of_work ?? 0);
                        $paid = (float) ($latestTreatment->amount_paid ?? 0);
                        $balance = (float) ($latestTreatment->balance ?? max(0, $total - $paid));
                        $paymentStatus = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
                    @endphp

                    <div class="cr-kv">
                        <span>Payment</span>
                        <strong>
                            <span class="cr-payment-badge {{ strtolower($paymentStatus) }}">
                                {{ $paymentStatus }}
                            </span>
                        </strong>
                    </div>
                @else
                    <p class="cr-muted">No treatments recorded.</p>
                @endif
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
                        @forelse($timeline->take(10) as $item)
                            <tr>
                                <td>{{ $formatDate($item['date']) }}</td>
                                <td>
                                    <span class="cr-type-badge {{ $item['type'] }}">
                                        {{ $typeLabels[$item['type']] }}
                                    </span>
                                </td>
                                <td>{{ $item['summary'] }}</td>
                            </tr>
                        @empty
                            {{-- Keep the timeline table empty when no records exist. --}}
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($timeline->count() > 10)
                <p class="cr-muted cr-timeline-note">
                    Showing the 10 most recent of {{ $timeline->count() }} records.
                </p>
            @endif
        </section>

    @elseif($tab === 'history')

        <div class="cr-section-heading">
            <h2>
                Dental History
                <span class="cr-record-count">{{ $historyRecords->count() }} record(s)</span>
            </h2>

            <a class="cr-add-btn" href="{{ route('records.create', [$patient, 'history']) }}">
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
                        @forelse($historyRecords as $record)
                            @php
                                $answers = (array) json_decode($record->answers ?? '[]', true);
                                $conditions = [];

                                foreach ($questionLabels as $key => $label) {
                                    if (($answers[$key] ?? '') === 'Yes'
                                        && !in_array($key, ['allergies', 'penicillin'], true)) {
                                        $conditions[] = $label;
                                    }
                                }
                            @endphp

                            <tr>
                                <td>{{ $formatDate($record->record_date) }}</td>
                                <td>{{ $conditions ? implode(', ', $conditions) : 'None' }}</td>
                                <td>{{ !empty($record->consent) ? 'Signed' : 'Not signed' }}</td>

                                <td>
                                    <div class="cr-actions">

                                        <a
                                            href="{{ route('records.view', ['type' => 'history', 'record' => $record->id]) }}"
                                            class="cr-small-btn">
                                            View
                                        </a>

                                        <a href="{{ route('records.edit', ['history', $record->id]) }}" class="cr-small-btn">
                                            Edit
                                        </a>

                                        @if(session('clinic_user.role') === 'Dentist')
                                            <form
                                                method="POST"
                                                action="{{ route('records.destroy', ['history', $record->id]) }}"
                                                class="cr-delete-confirm-form"
                                                data-record="Dental History Record"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button class="cr-small-btn danger" type="submit">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="cr-muted">No dental history records yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    @elseif($tab === 'exam')

        <div class="cr-section-heading">
            <h2>
                Examination Records
                <span class="cr-record-count">{{ $examinationRecords->count() }} record(s)</span>
            </h2>

            <a class="cr-add-btn" href="{{ route('records.create', [$patient, 'exam']) }}">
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
                        @forelse($examinationRecords as $record)
                            <tr>
                                <td>{{ $formatDate($record->exam_date) }}</td>
                                <td>{{ $record->chief_complaint ?: '—' }}</td>
                                <td>{{ $record->diagnosis ?: '—' }}</td>

                                <td>
                                    <div class="cr-actions">

                                        <a
                                            href="{{ route('records.view', ['type' => 'exam', 'record' => $record->id]) }}"
                                            class="cr-small-btn">
                                            View
                                        </a>

                                        <a href="{{ route('records.edit', ['exam', $record->id]) }}" class="cr-small-btn">
                                            Edit
                                        </a>

                                        @if(session('clinic_user.role') === 'Dentist')
                                            <form
                                                method="POST"
                                                action="{{ route('records.destroy', ['exam', $record->id]) }}"
                                                class="cr-delete-confirm-form"
                                                data-record="Examination Record"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button class="cr-small-btn danger" type="submit">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="cr-muted">No examination records yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    @else

        <div class="cr-section-heading">
            <h2>
                Treatment Records
                <span class="cr-record-count">{{ $treatmentRecords->count() }} record(s)</span>
            </h2>

            <a class="cr-add-btn" href="{{ route('records.create', [$patient, 'treatment']) }}">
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
                        @forelse($treatmentRecords as $record)
                            @php
                                $value = (float) ($record->value_of_work ?? 0);
                                $paid = (float) ($record->amount_paid ?? 0);
                                $balance = (float) ($record->balance ?? max(0, $value - $paid));
                                $status = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
                            @endphp

                            <tr>
                                <td>{{ $formatDate($record->treatment_date) }}</td>
                                <td>{{ $record->tooth_no ?: '—' }}</td>
                                <td>{{ $record->services ?: '—' }}</td>
                                <td>₱{{ number_format($value, 2) }}</td>
                                <td>₱{{ number_format($balance, 2) }}</td>

                                <td>
                                    <span class="cr-payment-badge {{ strtolower($status) }}">
                                        {{ $status }}
                                    </span>
                                </td>

                                <td>
                                    <div class="cr-actions">

                                        <a href="{{ route('records.view', ['type' => 'treatment', 'record' => $record->id]) }}"
                                         class="cr-small-btn">
                                            View
                                        </a>

                                        <a href="{{ route('records.edit', ['treatment', $record->id]) }}" class="cr-small-btn">
                                            Edit
                                        </a>

                                        @if(session('clinic_user.role') === 'Dentist')
                                            <form
                                                method="POST"
                                                action="{{ route('records.destroy', ['treatment', $record->id]) }}"
                                                class="cr-delete-confirm-form"
                                                data-record="Treatment Record"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button class="cr-small-btn danger" type="submit">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="cr-muted">No treatment records yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    @endif

</div>

{{-- Clinical Record View Modal --}}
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

{{-- Delete Record Confirmation Modal --}}
<div id="crDeleteConfirmModal" class="patient-confirm-overlay">

    <div class="patient-confirm-box">

        <h2 id="crDeleteConfirmTitle">Delete Record</h2>

        <p id="crDeleteConfirmMessage">
            Are you sure you want to delete this record?
        </p>

        <div id="crDeleteConfirmName" class="patient-confirm-name">
            Clinical Record
        </div>

        <div class="patient-confirm-actions">

            <button
                type="button"
                class="patient-confirm-cancel"
                onclick="closeDeleteConfirm()"
            >
                Cancel
            </button>

            <button
                type="button"
                id="crDeleteConfirmButton"
                class="patient-confirm-archive"
                onclick="confirmDeleteRecord()"
            >
                Delete Record
            </button>

        </div>

    </div>

</div>

{{-- Hidden record details for the View modals --}}
<div id="clinicalRecordData" hidden>

    @foreach($historyRecords as $record)
        @php
            $answers = (array) json_decode($record->answers ?? '[]', true);
        @endphp

        <div
            id="history-{{ $record->id }}"
            data-title="Dental History"
            data-date="{{ $formatDate($record->record_date) }}">

            <div class="cr-modal-field">
                <strong>Medical History Answers</strong>

                <ul>
                    @foreach($questionLabels as $key => $label)
                        <li>
                            <b>{{ $label }}:</b>
                            {{ $answers[$key] ?? '—' }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="cr-modal-field">
                <strong>Other Allergies</strong>
                <p>{{ $record->allergy_others ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Physician Reason</strong>
                <p>{{ $record->physician_reason ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Previous Extraction</strong>
                <p>{{ $record->previous_extraction ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Consent</strong>
                <p>{{ !empty($record->consent) ? 'Signed' : 'Not signed' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Notes</strong>
                <p>{{ $record->notes ?: '—' }}</p>
            </div>

        </div>
    @endforeach

    @foreach($examinationRecords as $record)
        <div
            id="exam-{{ $record->id }}"
            data-title="Examination Record"
            data-date="{{ $formatDate($record->exam_date) }}">

            <div class="cr-modal-field">
                <strong>Chief Complaint</strong>
                <p>{{ $record->chief_complaint ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Findings</strong>
                <p>{{ $record->findings ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Diagnosis</strong>
                <p>{{ $record->diagnosis ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Tooth Chart</strong>
                <p>{{ $record->tooth_chart ?: '—' }}</p>
            </div>

            <div class="cr-modal-field">
                <strong>Notes</strong>
                <p>{{ $record->notes ?: '—' }}</p>
            </div>

        </div>
    @endforeach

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

    let selectedDeleteForm = null;

    document.querySelectorAll('.cr-delete-confirm-form').forEach(function(form) {

        form.addEventListener('submit', function(event) {

            event.preventDefault();

            selectedDeleteForm = form;

            const recordName = form.dataset.record || 'Clinical Record';

            document.getElementById('crDeleteConfirmTitle').textContent =
                'Delete Record';

            document.getElementById('crDeleteConfirmMessage').textContent =
                'Are you sure you want to delete this record?';

            document.getElementById('crDeleteConfirmName').textContent =
                recordName;

            document.getElementById('crDeleteConfirmButton').textContent =
                'Delete Record';

            document.getElementById('crDeleteConfirmModal').style.display =
                'flex';

        });

    });

    function closeDeleteConfirm() {

        document.getElementById('crDeleteConfirmModal').style.display =
            'none';

        selectedDeleteForm = null;
    }

    function confirmDeleteRecord() {

        if (selectedDeleteForm) {
            selectedDeleteForm.submit();
        }

    }

    document.getElementById('crDeleteConfirmModal').addEventListener('click', function(event) {

        if (event.target === this) {
        closeDeleteConfirm();
        }

    }); 

    document.addEventListener('click', function(event) {
        const modal = document.getElementById('clinicalRecordModal');

        if (event.target === modal) {
            closeClinicalRecord();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeClinicalRecord();
            closeDeleteConfirm();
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

/* Delete Record Confirmation Modal */

.patient-confirm-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 10000;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(17, 34, 80, .45);
}

.patient-confirm-box {
    width: 100%;
    max-width: 430px;
    padding: 28px 30px;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 12px 40px rgba(17, 34, 80, .18);
    text-align: center;
    box-sizing: border-box;
}

.patient-confirm-box h2 {
    margin: 0 0 10px;
    color: #112250;
    font-size: 20px;
    font-weight: 750;
}

.patient-confirm-box p {
    margin: 0 0 14px;
    color: #6e7482;
    font-size: 13px;
    line-height: 1.6;
}

.patient-confirm-name {
    margin-bottom: 22px;
    color: #112250;
    font-size: 14px;
    font-weight: 700;
}

.patient-confirm-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
}

.patient-confirm-actions button {
    min-width: 115px;
    padding: 10px 17px;
    border: 1px solid transparent;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    transition: .2s ease;
}

.patient-confirm-cancel {
    background: #f1f1f1;
    border-color: #dedede !important;
    color: #555;
}

.patient-confirm-cancel:hover {
    background: #e5e5e5;
}

.patient-confirm-archive {
    background: #c83e3e;
    color: #fff;
}

.patient-confirm-archive:hover {
    background: #aa3030;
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
@endsection
