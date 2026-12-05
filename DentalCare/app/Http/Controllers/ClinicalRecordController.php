<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

        // Count clinical records
        ->selectSub(
            DB::table('medical_history')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'medical_history.patient_id',
                    'patients.id'
                ),
            'medical_histories_count'
        )

        ->selectSub(
            DB::table('examinations')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'examinations.patient_id',
                    'patients.id'
                ),
            'examinations_count'
        )

        ->selectSub(
            DB::table('treatments')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'treatments.patient_id',
                    'patients.id'
                ),
            'treatments_count'
        )

        // Get latest record dates
        ->selectSub(
            DB::table('medical_history')
                ->select('record_date')
                ->whereColumn(
                    'medical_history.patient_id',
                    'patients.id'
                )
                ->orderByDesc('record_date')
                ->limit(1),
            'latest_history_date'
        )

        ->selectSub(
            DB::table('examinations')
                ->select('exam_date')
                ->whereColumn(
                    'examinations.patient_id',
                    'patients.id'
                )
                ->orderByDesc('exam_date')
                ->limit(1),
            'latest_exam_date'
        )

        ->selectSub(
            DB::table('treatments')
                ->select('treatment_date')
                ->whereColumn(
                    'treatments.patient_id',
                    'patients.id'
                )
                ->orderByDesc('treatment_date')
                ->limit(1),
            'latest_treatment_date'
        )

        // Search patient name, contact, or patient code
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

        // Match original DentalCare ordering
        ->orderBy('patients.id', 'asc')

        // Original ZIP displays 30 patients per page
        ->paginate(30)
        ->withQueryString();

    return view(
        'clinical-records.index',
        compact('patients', 'search')
    );
}


    public function show(Request $request, int $patientId)
    {
        $patient = Patient::where('archived', 0)->findOrFail($patientId);
        $tab = in_array($request->input('tab'), ['overview','history','exam','treatment'], true)
            ? $request->input('tab') : 'overview';

        $historyRecords = DB::table('medical_history')->where('patient_id', $patient->id)->orderByDesc('record_date')->orderByDesc('id')->get();
        $examinationRecords = DB::table('examinations')->where('patient_id', $patient->id)->orderByDesc('exam_date')->orderByDesc('id')->get();
        $treatmentRecords = DB::table('treatments')->where('patient_id', $patient->id)->orderByDesc('treatment_date')->orderByDesc('id')->get();

        return view('clinical-records.show', compact('patient','tab','historyRecords','examinationRecords','treatmentRecords'));
    }

    public function create(Patient $patient, string $type)
    {
        abort_unless(in_array($type, $this->types, true), 404);
        $record = null;
        $services = DB::table('services')->where('active',1)->orderBy('sort_order')->get();
        return view('clinical-records.form', compact('patient','type','record','services'));
    }

    public function store(Request $request, Patient $patient, string $type)
    {
        abort_unless(in_array($type, $this->types, true), 404);
        $data = $this->validateRecord($request, $type);
        $id = DB::transaction(function () use ($data, $patient, $type) {
            if ($type === 'history') {
                return DB::table('medical_history')->insertGetId([
                    'patient_id'=>$patient->id, 'record_date'=>$data['record_date'],
                    'answers'=>json_encode($data['answers'] ?? [], JSON_UNESCAPED_UNICODE),
                    'allergy_others'=>$data['allergy_others'] ?? null,
                    'physician_reason'=>$data['physician_reason'] ?? null,
                    'previous_extraction'=>$data['previous_extraction'] ?? null,
                    'notes'=>$data['notes'] ?? null, 'consent'=>!empty($data['consent']) ? 1 : 0,
                ]);
            }
            if ($type === 'exam') {
                return DB::table('examinations')->insertGetId([
                    'patient_id'=>$patient->id, 'exam_date'=>$data['exam_date'],
                    'chief_complaint'=>$data['chief_complaint'] ?? null,
                    'findings'=>$data['findings'] ?? null, 'diagnosis'=>$data['diagnosis'] ?? null,
                    'tooth_chart'=>$data['tooth_chart'] ?? null, 'notes'=>$data['notes'] ?? null,
                ]);
            }

            $services = DB::table('services')->whereIn('id', $data['service_ids'] ?? [])->get()->keyBy('id');
            $total = 0;
            foreach (($data['service_ids'] ?? []) as $sid) {
                $total += (float) ($data['fees'][$sid] ?? $services[$sid]->default_fee ?? 0);
            }
            $paid = 0;
            $treatmentId = DB::table('treatments')->insertGetId([
                'patient_id'=>$patient->id, 'treatment_date'=>$data['treatment_date'],
                'tooth_no'=>$data['tooth_no'] ?? null,
                'services'=>implode(', ', $services->whereIn('id',$data['service_ids'] ?? [])->pluck('name')->all()),
                'dentist'=>$data['dentist'] ?? session('clinic_user.full_name'),
                'value_of_work'=>$total, 'amount_paid'=>$paid, 'balance'=>$total,
                'signed'=>!empty($data['signed']) ? 1 : 0,
            ]);
            foreach (($data['service_ids'] ?? []) as $sid) {
                if (!$services->has($sid)) continue;
                DB::table('treatment_services')->insert([
                    'treatment_id'=>$treatmentId, 'service_id'=>$sid,
                    'fee'=>(float)($data['fees'][$sid] ?? $services[$sid]->default_fee),
                ]);
            }
            return $treatmentId;
        });

        $this->log('INSERT', $type === 'history' ? 'medical_history' : ($type === 'exam' ? 'examinations' : 'treatments'), "Added {$type} record #{$id} for {$patient->name}");
        return redirect()->route('clinical-records.show', ['patientId'=>$patient->id, 'tab'=>$type])->with('success','Clinical record added successfully.');
    }

    public function edit(string $type, int $record)
    {
        abort_unless(in_array($type, $this->types, true), 404);
        $table = $this->tableFor($type);
        $item = DB::table($table)->where('id',$record)->firstOrFail();
        $patient = Patient::findOrFail($item->patient_id);
        $services = DB::table('services')->orderBy('sort_order')->get();
        $selectedServices = $type === 'treatment'
            ? DB::table('treatment_services')->where('treatment_id',$record)->pluck('service_id')->all() : [];
        $fees = $type === 'treatment'
            ? DB::table('treatment_services')->where('treatment_id',$record)->pluck('fee','service_id')->all() : [];
        $record = $item;
        return view('clinical-records.form', compact('patient','type','record','services','selectedServices','fees'));
    }

    public function update(Request $request, string $type, int $record)
    {
        abort_unless(in_array($type, $this->types, true), 404);
        $table = $this->tableFor($type);
        $item = DB::table($table)->where('id',$record)->firstOrFail();
        $patient = Patient::findOrFail($item->patient_id);
        $data = $this->validateRecord($request, $type);

        DB::transaction(function () use ($data,$type,$record,$table) {
            if ($type === 'history') {
                DB::table($table)->where('id',$record)->update([
                    'record_date'=>$data['record_date'],
                    'answers'=>json_encode($data['answers'] ?? [], JSON_UNESCAPED_UNICODE),
                    'allergy_others'=>$data['allergy_others'] ?? null,
                    'physician_reason'=>$data['physician_reason'] ?? null,
                    'previous_extraction'=>$data['previous_extraction'] ?? null,
                    'notes'=>$data['notes'] ?? null, 'consent'=>!empty($data['consent']) ? 1 : 0,
                ]);
            } elseif ($type === 'exam') {
                DB::table($table)->where('id',$record)->update([
                    'exam_date'=>$data['exam_date'], 'chief_complaint'=>$data['chief_complaint'] ?? null,
                    'findings'=>$data['findings'] ?? null, 'diagnosis'=>$data['diagnosis'] ?? null,
                    'tooth_chart'=>$data['tooth_chart'] ?? null, 'notes'=>$data['notes'] ?? null,
                ]);
            } else {
                $services = DB::table('services')->whereIn('id',$data['service_ids'] ?? [])->get()->keyBy('id');
                $total = 0; $names = [];
                foreach (($data['service_ids'] ?? []) as $sid) {
                    if (!$services->has($sid)) continue;
                    $names[] = $services[$sid]->name;
                    $total += (float)($data['fees'][$sid] ?? $services[$sid]->default_fee);
                }
                $old = DB::table('treatments')->where('id',$record)->first();
                $paid = (float)$old->amount_paid;
                DB::table($table)->where('id',$record)->update([
                    'treatment_date'=>$data['treatment_date'], 'tooth_no'=>$data['tooth_no'] ?? null,
                    'services'=>implode(', ',$names), 'dentist'=>$data['dentist'] ?? null,
                    'value_of_work'=>$total, 'amount_paid'=>$paid, 'balance'=>max(0,$total-$paid),
                    'signed'=>!empty($data['signed']) ? 1 : 0,
                ]);
                DB::table('treatment_services')->where('treatment_id',$record)->delete();
                foreach (($data['service_ids'] ?? []) as $sid) if ($services->has($sid)) {
                    DB::table('treatment_services')->insert(['treatment_id'=>$record,'service_id'=>$sid,'fee'=>(float)($data['fees'][$sid] ?? $services[$sid]->default_fee)]);
                }
            }
        });
        $this->log('UPDATE', $table, "Updated {$type} record #{$record} for {$patient->name}");
        return redirect()->route('clinical-records.show',['patientId'=>$patient->id,'tab'=>$type])->with('success','Clinical record updated.');
    }

    public function destroy(string $type, int $record)
    {
        abort_unless(in_array($type, $this->types, true), 404);
        abort_unless(session('clinic_user.role') === 'Dentist', 403);
        $table = $this->tableFor($type);
        $item = DB::table($table)->where('id',$record)->firstOrFail();
        DB::table($table)->where('id',$record)->delete();
        $tab = $type;
        $this->log('DELETE',$table,"Deleted {$type} record #{$record}");
        return redirect()->route('clinical-records.show',['patientId'=>$item->patient_id,'tab'=>$tab])->with('success','Record deleted.');
    }

    private function tableFor(string $type): string
    {
        return ['history'=>'medical_history','exam'=>'examinations','treatment'=>'treatments'][$type];
    }

    private function validateRecord(Request $request, string $type): array
    {
        if ($type === 'history') return $request->validate([
            'record_date'=>['required','date'], 'answers'=>['nullable','array'],
            'answers.*'=>['nullable','string','max:100'], 'allergy_others'=>['nullable','string','max:150'],
            'physician_reason'=>['nullable','string','max:150'], 'previous_extraction'=>['nullable','string','max:150'],
            'notes'=>['nullable','string'], 'consent'=>['nullable','boolean'],
        ]);
        if ($type === 'exam') return $request->validate([
            'exam_date'=>['required','date'], 'chief_complaint'=>['nullable','string','max:200'],
            'findings'=>['nullable','string'], 'diagnosis'=>['nullable','string','max:200'],
            'tooth_chart'=>['nullable','string'], 'notes'=>['nullable','string'],
        ]);
        return $request->validate([
            'treatment_date'=>['required','date'], 'tooth_no'=>['nullable','string','max:30'],
            'service_ids'=>['required','array','min:1'], 'service_ids.*'=>['integer','exists:services,id'],
            'fees'=>['nullable','array'], 'fees.*'=>['nullable','numeric','min:0'],
            'dentist'=>['nullable','string','max:100'], 'signed'=>['nullable','boolean'],
        ]);
    }

    private function log(string $action, string $entity, string $message): void
    {
        DB::table('activity_logs')->insert([
            'user_id'=>session('clinic_user.id'), 'user_name'=>session('clinic_user.full_name','System'),
            'user_role'=>session('clinic_user.role','System'), 'action'=>$action, 'entity'=>$entity,
            'affected_rows'=>1, 'status'=>'Success', 'message'=>$message, 'created_at'=>now(),
        ]);
    }
}
