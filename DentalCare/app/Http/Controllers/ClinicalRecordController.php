<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalRecordController extends Controller
{
    private array $types = ['history', 'exam', 'treatment'];

    public function index(Request $request)
    {
        $search = trim($request->input('q', ''));
        $searchPattern = "%{$search}%";

        $patients = Patient::query()
            ->where('patients.archived', 0)
            ->select('patients.*')

            ->selectSub(
                DB::table('medical_history')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('medical_history.patient_id', 'patients.id'),
                'medical_histories_count'
            )

            ->selectSub(
                DB::table('examinations')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('examinations.patient_id', 'patients.id'),
                'examinations_count'
            )

            ->selectSub(
                DB::table('treatments')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('treatments.patient_id', 'patients.id'),
                'treatments_count'
            )

            ->selectSub(
                DB::table('medical_history')
                    ->select('record_date')
                    ->whereColumn('medical_history.patient_id', 'patients.id')
                    ->orderByDesc('record_date')
                    ->limit(1),
                'latest_history_date'
            )

            ->selectSub(
                DB::table('examinations')
                    ->select('exam_date')
                    ->whereColumn('examinations.patient_id', 'patients.id')
                    ->orderByDesc('exam_date')
                    ->limit(1),
                'latest_exam_date'
            )

            ->selectSub(
                DB::table('treatments')
                    ->select('treatment_date')
                    ->whereColumn('treatments.patient_id', 'patients.id')
                    ->orderByDesc('treatment_date')
                    ->limit(1),
                'latest_treatment_date'
            )

            ->when($search !== '', function ($query) use ($searchPattern) {
                $query->where(function ($subQuery) use ($searchPattern) {
                    $subQuery
                        ->where('patients.name', 'like', $searchPattern)
                        ->orWhere('patients.contact', 'like', $searchPattern)
                        ->orWhereRaw(
                            'CONCAT("P", LPAD(patients.id, 3, "0")) LIKE ?',
                            [$searchPattern]
                        );
                });
            })

            ->orderBy('patients.id', 'asc')
            ->paginate(30)
            ->withQueryString();

        return view('clinical-records.index', compact('patients', 'search'));
    }

    public function show(Request $request, int $patientId)
    {
        $patient = Patient::where('archived', 0)->findOrFail($patientId);

        $tab = in_array(
            $request->input('tab'),
            ['overview', 'history', 'exam', 'treatment'],
            true
        ) ? $request->input('tab') : 'overview';

        $historyRecords = DB::table('medical_history')
            ->where('patient_id', $patient->id)
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->get();

        $examinationRecords = DB::table('examinations')
            ->where('patient_id', $patient->id)
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get();

        $treatmentRecords = DB::table('treatments')
            ->where('patient_id', $patient->id)
            ->orderByDesc('treatment_date')
            ->orderByDesc('id')
            ->get();

        return view('clinical-records.show', compact(
            'patient',
            'tab',
            'historyRecords',
            'examinationRecords',
            'treatmentRecords'
        ));
    }

    public function create(Patient $patient, string $type)
    {
        abort_unless(in_array($type, $this->types, true), 404);

        $record = null;
        $services = DB::table('services')
            ->where('active', 1)
            ->orderBy('sort_order')
            ->get();

        $selectedServices = [];
        $fees = [];
        $otherService = '';
        $otherFee = 0;
        $hasExistingPayments = false;

        return view('clinical-records.form', compact(
            'patient',
            'type',
            'record',
            'services',
            'selectedServices',
            'fees',
            'otherService',
            'otherFee',
            'hasExistingPayments'
        ));
    }

    public function store(Request $request, Patient $patient, string $type)
    {
        abort_unless(in_array($type, $this->types, true), 404);

        $data = $this->validateRecord($request, $type);

        $id = DB::transaction(function () use ($data, $patient, $type) {

            if ($type === 'history') {
                return DB::table('medical_history')->insertGetId([
                    'patient_id' => $patient->id,
                    'record_date' => $data['record_date'],
                    'answers' => json_encode(
                        $data['answers'] ?? [],
                        JSON_UNESCAPED_UNICODE
                    ),
                    'allergy_others' => $data['allergy_others'] ?? null,
                    'physician_reason' => $data['physician_reason'] ?? null,
                    'previous_extraction' => $data['previous_extraction'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'consent' => !empty($data['consent']) ? 1 : 0,
                ]);
            }

            if ($type === 'exam') {
                return DB::table('examinations')->insertGetId([
                    'patient_id' => $patient->id,
                    'exam_date' => $data['exam_date'],
                    'chief_complaint' => $data['chief_complaint'] ?? null,
                    'findings' => $data['findings'] ?? null,
                    'diagnosis' => $data['diagnosis'] ?? null,
                    'tooth_chart' => $data['tooth_chart'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            $selectedIds = $data['service_ids'] ?? [];

            $services = DB::table('services')
                ->whereIn('id', $selectedIds)
                ->get()
                ->keyBy('id');

            $names = [];
            $total = 0;

            foreach ($selectedIds as $sid) {
                if (!$services->has($sid)) {
                    continue;
                }

                $names[] = $services[$sid]->name;

                $fee = round(
                    (float) ($data['fees'][$sid] ?? $services[$sid]->default_fee ?? 0),
                    2
                );

                $total += $fee;
            }

            $otherService = trim($data['other_services'] ?? '');
            $otherFee = round((float) ($data['other_fee'] ?? 0), 2);

            if ($otherService !== '') {
                $names[] = $otherService;
                $total += $otherFee;
            }

            $total = round($total, 2);
            $paid = round((float) ($data['amount_paid'] ?? 0), 2);

            if ($paid > $total) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Amount Paid cannot be greater than the Value of Work.',
                ]);
            }

            $treatmentId = DB::table('treatments')->insertGetId([
                'patient_id' => $patient->id,
                'treatment_date' => $data['treatment_date'],
                'tooth_no' => $data['tooth_no'] ?? null,
                'services' => implode(', ', $names),
                'dentist' => $data['dentist'] ?? session('clinic_user.full_name'),
                'value_of_work' => $total,
                'amount_paid' => $paid,
                'balance' => max(0, $total - $paid),
                'signed' => !empty($data['signed']) ? 1 : 0,
            ]);

            foreach ($selectedIds as $sid) {
                if (!$services->has($sid)) {
                    continue;
                }

                DB::table('treatment_services')->insert([
                    'treatment_id' => $treatmentId,
                    'service_id' => $sid,
                    'fee' => round(
                        (float) ($data['fees'][$sid] ?? $services[$sid]->default_fee ?? 0),
                        2
                    ),
                ]);
            }

            if ($paid > 0) {
                DB::table('payments')->insert([
                    'treatment_id' => $treatmentId,
                    'patient_id' => $patient->id,
                    'payment_date' => $data['treatment_date'],
                    'amount' => $paid,
                    'method' => $data['pay_method'] ?? 'Cash',
                    'notes' => $paid >= $total ? 'Fully paid' : 'Partial payment',
                ]);
            }

            return $treatmentId;
        });

        $table = $type === 'history'
            ? 'medical_history'
            : ($type === 'exam' ? 'examinations' : 'treatments');

        $this->log(
            'INSERT',
            $table,
            "Added {$type} record #{$id} for {$patient->name}"
        );

        return redirect()
            ->route('clinical-records.show', [
                'patientId' => $patient->id,
                'tab' => $type
            ])
            ->with('success', 'Clinical record added successfully.');
    }

    public function view(string $type, int $record)
    {
        abort_unless(
            in_array($type, ['history', 'exam', 'treatment'], true),
            404
        );

        // DENTAL HISTORY
        if ($type === 'history') {
            $history = DB::table('medical_history')
                ->where('id', $record)
                ->first();

            abort_unless($history, 404);

            $patient = Patient::where('archived', 0)
                ->findOrFail($history->patient_id);

            $answers = (array) json_decode(
                $history->answers ?? '[]',
                true
            );

            $questionLabels = [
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

            return view('clinical-records.record-view', compact(
                'patient',
                'history',
                'answers',
                'questionLabels',
                'type'
            ));
        }

        // TREATMENT RECORD
        if ($type === 'treatment') {
            $treatment = DB::table('treatments')
                ->where('id', $record)
                ->first();

            abort_unless($treatment, 404);

            $patient = Patient::where('archived', 0)
                ->findOrFail($treatment->patient_id);

            return view('clinical-records.record-view', compact(
                'patient',
                'treatment',
                'type'
            ));
        }

        // EXAMINATION RECORD
        $exam = DB::table('examinations')
            ->where('id', $record)
            ->first();

        abort_unless($exam, 404);

        $patient = Patient::where('archived', 0)
            ->findOrFail($exam->patient_id);

        return view('clinical-records.exam-view', compact(
            'patient',
            'exam'
        ));
    }

    public function edit(string $type, int $record)
    {
        abort_unless(in_array($type, $this->types, true), 404);

        $table = $this->tableFor($type);

        $item = DB::table($table)
            ->where('id', $record)
            ->firstOrFail();

        $patient = Patient::findOrFail($item->patient_id);

        $services = DB::table('services')
            ->orderBy('sort_order')
            ->get();

        $selectedServices = $type === 'treatment'
            ? DB::table('treatment_services')
                ->where('treatment_id', $record)
                ->pluck('service_id')
                ->all()
            : [];

        $fees = $type === 'treatment'
            ? DB::table('treatment_services')
                ->where('treatment_id', $record)
                ->pluck('fee', 'service_id')
                ->all()
            : [];

        $otherService = '';
        $otherFee = 0;

        if ($type === 'treatment') {
            $catalogNames = DB::table('services')
                ->whereIn('id', $selectedServices)
                ->pluck('name')
                ->all();

            $savedNames = array_filter(
                array_map('trim', explode(',', (string) ($item->services ?? '')))
            );

            $customNames = array_values(array_filter(
                $savedNames,
                function ($name) use ($catalogNames) {
                    return !in_array($name, $catalogNames, true);
                }
            ));

            $otherService = implode(', ', $customNames);

            $catalogTotal = 0;

            foreach ($selectedServices as $sid) {
                $catalogTotal += (float) ($fees[$sid] ?? 0);
            }

            $otherFee = max(
                0,
                round((float) $item->value_of_work - $catalogTotal, 2)
            );
        }

        $hasExistingPayments = $type === 'treatment'
            ? DB::table('payments')
                ->where('treatment_id', $record)
                ->exists()
            : false;

        $record = $item;

        return view('clinical-records.form', compact(
            'patient',
            'type',
            'record',
            'services',
            'selectedServices',
            'fees',
            'otherService',
            'otherFee',
            'hasExistingPayments'
        ));
    }

    public function update(Request $request, string $type, int $record)
    {
        abort_unless(in_array($type, $this->types, true), 404);

        $table = $this->tableFor($type);

        $item = DB::table($table)
            ->where('id', $record)
            ->firstOrFail();

        $patient = Patient::findOrFail($item->patient_id);

        $data = $this->validateRecord($request, $type);

        DB::transaction(function () use ($data, $type, $record, $table) {

            if ($type === 'history') {
                DB::table($table)->where('id', $record)->update([
                    'record_date' => $data['record_date'],
                    'answers' => json_encode(
                        $data['answers'] ?? [],
                        JSON_UNESCAPED_UNICODE
                    ),
                    'allergy_others' => $data['allergy_others'] ?? null,
                    'physician_reason' => $data['physician_reason'] ?? null,
                    'previous_extraction' => $data['previous_extraction'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'consent' => !empty($data['consent']) ? 1 : 0,
                ]);

            } elseif ($type === 'exam') {
                DB::table($table)->where('id', $record)->update([
                    'exam_date' => $data['exam_date'],
                    'chief_complaint' => $data['chief_complaint'] ?? null,
                    'findings' => $data['findings'] ?? null,
                    'diagnosis' => $data['diagnosis'] ?? null,
                    'tooth_chart' => $data['tooth_chart'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

            } else {
                $selectedIds = $data['service_ids'] ?? [];

                $services = DB::table('services')
                    ->whereIn('id', $selectedIds)
                    ->get()
                    ->keyBy('id');

                $total = 0;
                $names = [];

                foreach ($selectedIds as $sid) {
                    if (!$services->has($sid)) {
                        continue;
                    }

                    $names[] = $services[$sid]->name;

                    $total += round(
                        (float) ($data['fees'][$sid] ?? $services[$sid]->default_fee ?? 0),
                        2
                    );
                }

                $otherService = trim($data['other_services'] ?? '');
                $otherFee = round((float) ($data['other_fee'] ?? 0), 2);

                if ($otherService !== '') {
                    $names[] = $otherService;
                    $total += $otherFee;
                }

                $total = round($total, 2);

                $old = DB::table('treatments')
                    ->where('id', $record)
                    ->first();

                $hasPayments = DB::table('payments')
                    ->where('treatment_id', $record)
                    ->exists();

                $paid = $hasPayments
                    ? (float) $old->amount_paid
                    : round(
                        (float) ($data['amount_paid'] ?? $old->amount_paid),
                        2
                    );

                if ($paid > $total) {
                    throw ValidationException::withMessages([
                        'other_fee' => 'The new Value of Work cannot be lower than the amount already paid.',
                    ]);
                }

                DB::table($table)->where('id', $record)->update([
                    'treatment_date' => $data['treatment_date'],
                    'tooth_no' => $data['tooth_no'] ?? null,
                    'services' => implode(', ', $names),
                    'dentist' => $data['dentist'] ?? null,
                    'value_of_work' => $total,
                    'amount_paid' => $paid,
                    'balance' => max(0, $total - $paid),
                    'signed' => !empty($data['signed']) ? 1 : 0,
                ]);

                DB::table('treatment_services')
                    ->where('treatment_id', $record)
                    ->delete();

                foreach ($selectedIds as $sid) {
                    if (!$services->has($sid)) {
                        continue;
                    }

                    DB::table('treatment_services')->insert([
                        'treatment_id' => $record,
                        'service_id' => $sid,
                        'fee' => round(
                            (float) ($data['fees'][$sid] ?? $services[$sid]->default_fee ?? 0),
                            2
                        ),
                    ]);
                }

                // Save first payment only if no payment record exists yet.
                if (!$hasPayments && $paid > 0) {
                    DB::table('payments')->insert([
                        'treatment_id' => $record,
                        'patient_id' => $old->patient_id,
                        'payment_date' => $data['treatment_date'],
                        'amount' => $paid,
                        'method' => $data['pay_method'] ?? 'Cash',
                        'notes' => $paid >= $total ? 'Fully paid' : 'Partial payment',
                    ]);
                }
            }
        });

        $this->log(
            'UPDATE',
            $table,
            "Updated {$type} record #{$record} for {$patient->name}"
        );

        return redirect()
            ->route('clinical-records.show', [
                'patientId' => $patient->id,
                'tab' => $type
            ])
            ->with('success', 'Clinical record updated.');
    }

    public function destroy(string $type, int $record)
    {
        abort_unless(in_array($type, $this->types, true), 404);

        abort_unless(session('clinic_user.role') === 'Dentist', 403);

        $table = $this->tableFor($type);

        $item = DB::table($table)
            ->where('id', $record)
            ->firstOrFail();

        DB::table($table)
            ->where('id', $record)
            ->delete();

        $tab = $type;

        $this->log(
            'DELETE',
            $table,
            "Deleted {$type} record #{$record}"
        );

        return redirect()
            ->route('clinical-records.show', [
                'patientId' => $item->patient_id,
                'tab' => $tab
            ])
            ->with('success', 'Record deleted.');
    }

    private function tableFor(string $type): string
    {
        return [
            'history' => 'medical_history',
            'exam' => 'examinations',
            'treatment' => 'treatments'
        ][$type];
    }

    private function validateRecord(Request $request, string $type): array
    {
        if ($type === 'history') {
            return $request->validate([
                'record_date' => ['required', 'date'],
                'answers' => ['nullable', 'array'],
                'answers.*' => ['nullable', 'string', 'max:100'],
                'allergy_others' => ['nullable', 'string', 'max:150'],
                'physician_reason' => ['nullable', 'string', 'max:150'],
                'previous_extraction' => ['nullable', 'string', 'max:150'],
                'notes' => ['nullable', 'string'],
                'consent' => ['nullable', 'boolean'],
            ]);
        }

        if ($type === 'exam') {
            return $request->validate([
                'exam_date' => ['required', 'date'],
                'chief_complaint' => ['nullable', 'string', 'max:200'],
                'findings' => ['nullable', 'string'],
                'diagnosis' => ['nullable', 'string', 'max:200'],
                'tooth_chart' => ['nullable', 'string'],
                'notes' => ['nullable', 'string'],
            ]);
        }

        $data = $request->validate([
            'treatment_date' => ['required', 'date'],
            'tooth_no' => ['nullable', 'string', 'max:30'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,id'],
            'fees' => ['nullable', 'array'],
            'fees.*' => ['nullable', 'numeric', 'min:0'],
            'other_services' => ['nullable', 'string', 'max:150'],
            'other_fee' => ['nullable', 'numeric', 'min:0'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'pay_method' => ['nullable', 'in:Cash,GCash,Bank Transfer,Card,Other'],
            'dentist' => ['nullable', 'string', 'max:100'],
            'signed' => ['nullable', 'boolean'],
        ]);

        if (
            empty($data['service_ids']) &&
            trim($data['other_services'] ?? '') === ''
        ) {
            throw ValidationException::withMessages([
                'service_ids' => 'Please select at least one service or enter an Other Service.',
            ]);
        }

        return $data;
    }

    private function log(string $action, string $entity, string $message): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => session('clinic_user.id'),
            'user_name' => session('clinic_user.full_name', 'System'),
            'user_role' => session('clinic_user.role', 'System'),
            'action' => $action,
            'entity' => $entity,
            'affected_rows' => 1,
            'status' => 'Success',
            'message' => $message,
            'created_at' => now(),
        ]);
    }
}
