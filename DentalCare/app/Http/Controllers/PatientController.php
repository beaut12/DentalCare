<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $archived = $request->boolean('archived');
        $search = trim($request->input('q', ''));

        $patients = Patient::query()
            ->where('archived', $archived)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('contact', 'like', "%{$search}%")
                        ->orWhereRaw(
                            "CONCAT('P', LPAD(id, 3, '0')) LIKE ?",
                            ["%{$search}%"]
                        );
                });
            })
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('patients.index', compact(
            'patients',
            'archived',
            'search'
        ));
    }


    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Check if patient name already exists
        $duplicateName = Patient::whereRaw(
            'LOWER(TRIM(name)) = ?',
            [mb_strtolower(trim($data['name']))]
        )->exists();

        if ($duplicateName) {
            return back()
                ->withErrors([
                    'name' => 'A patient with this name already exists.'
                ])
                ->withInput();
        }

    // Check if contact number already exists
    $duplicateContact = Patient::where('contact', $data['contact'])
        ->exists();

    if ($duplicateContact) {
        return back()
            ->withErrors([
                'contact' => 'This contact number is already registered.'
            ])
            ->withInput();
    }

        $patient = Patient::create($data);

        $this->log(
            'INSERT',
            'patients',
            'Added patient ' . $patient->name
        );

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', 'Patient added successfully.');
    }

    public function create()
    {
        return view('patients.form', [
            'patient' => new Patient(),
        ]);
    }

    public function show(Patient $patient)
    {
        $patient->load([
            'medicalHistories' => fn ($q) => $q->orderByDesc('record_date'),
            'examinations' => fn ($q) => $q->orderByDesc('exam_date'),
            'treatments' => fn ($q) => $q->orderByDesc('treatment_date'),
        ]);

        return view('patients.show', compact('patient'));
    }


    public function edit(Patient $patient)
    {
        return view('patients.form', compact('patient'));
    }


    public function update(Request $request, Patient $patient)
    {
        // Validate patient information
        $data = $this->validated($request);

        // Validate the editable registration date
        $registeredDate = $request->validate([
            'created_at' => ['required', 'date'],
        ])['created_at'];

        // Update patient information
        $patient->fill($data);

        // Update the original registration date
        $patient->created_at = $registeredDate;

        $patient->save();

        $this->log(
            'UPDATE',
            'patients',
            'Updated patient ' . $patient->name
        );

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', 'Patient information updated.');
    }


    public function archive(Patient $patient)
    {
        $patient->update([
            'archived' => 1,
            'archived_at' => now(),
        ]);

        $this->log(
            'ARCHIVE',
            'patients',
            'Archived patient ' . $patient->name
        );

        return back()->with('success', 'Patient archived.');
    }


    public function restore(Patient $patient)
    {
        $patient->update([
            'archived' => 0,
            'archived_at' => null,
        ]);

        $this->log(
            'RESTORE',
            'patients',
            'Restored patient ' . $patient->name
        );

        return back()->with('success', 'Patient restored.');
    }


    public function destroy(Patient $patient)
    {
        $name = $patient->name;

        $patient->delete();

        $this->log(
            'DELETE',
            'patients',
            'Deleted patient ' . $name
        );

        return redirect()
            ->route('patients.index')
            ->with('success', 'Patient permanently deleted.');
    }


    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birthday' => ['required', 'date'],
            'sex' => ['required', 'string', 'max:10'],
            'civil_status' => ['required', 'string', 'max:20'],
            'occupation' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:200' ],
            'contact' => ['required', 'digits:11' ],
            'referred_by' => ['nullable', 'string', 'max:100'],
        ]);
    }


    private function log(
        string $action,
        string $entity,
        string $message
    ): void {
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
