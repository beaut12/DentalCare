<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    public function index(Request $request)
    {
        // Available report types
        $types = [
            'patients' => 'Patient List',
            'patient_record' => 'Patient Record Report',
            'history' => 'Dental History Report',
            'examinations' => 'Examination Report',
            'treatments' => 'Treatment / Daily Record',
            'payments' => 'Payments / Collection Report',
            'services' => 'Services Report',
        ];

        // Filter values
        $type = $request->input('report_type', 'patients');

        if (!isset($types[$type])) {
            $type = 'patients';
        }

        $from = $request->input('date_from', '');
        $to = $request->input('date_to', '');

        $patientName = trim($request->input('patient_name', ''));
        $patientId = $request->input('patient_id', '');
        $serviceId = $request->input('service_id', '');

        // Dropdown data
        $services = DB::table('services')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $patients = DB::table('patients')
            ->where('archived', 0)
            ->orderBy('name')
            ->get(['id', 'name']);

        // Default report data
        $records = collect();
        $columns = [];

        $totals = [
            'records' => 0,
            'amount' => 0,
        ];

        // Generate report only when requested
        if ($request->boolean('generate')) {

            switch ($type) {

                /* Patient List */

                case 'patients':

                    $q = DB::table('patients as p')
                        ->where('p.archived', 0);

                    if ($from) {
                        $q->whereDate('p.created_at', '>=', $from);
                    }

                    if ($to) {
                        $q->whereDate('p.created_at', '<=', $to);
                    }

                    if ($patientId) {
                        $q->where('p.id', $patientId);
                    }

                    if ($patientName) {
                        $q->where(function ($query) use ($patientName) {
                            $query->where(
                                'p.name',
                                'like',
                                "%{$patientName}%"
                            )->orWhereRaw(
                                "CONCAT('P', LPAD(p.id, 3, '0')) LIKE ?",
                                ["%{$patientName}%"]
                            );
                        });
                    }

                    $records = $q
                        ->select([
                            'p.*',
                            DB::raw(
                                'TIMESTAMPDIFF(YEAR, p.birthday, CURDATE()) as age'
                            ),
                        ])
                        ->selectSub(
                            DB::table('treatments')
                                ->selectRaw('COALESCE(SUM(balance), 0)')
                                ->whereColumn('patient_id', 'p.id'),
                            'balance_total'
                        )
                        ->orderBy('p.id')
                        ->get();

                    $columns = [
                        'Patient ID' => 'patient_code',
                        'Name' => 'name',
                        'Age' => 'age',
                        'Sex' => 'sex',
                        'Civil Status' => 'civil_status',
                        'Occupation' => 'occupation',
                        'Address' => 'address',
                        'Contact' => 'contact',
                        'Referred By' => 'referred_by',
                        'Registered' => 'created_at',
                        'Balance' => 'balance_total',
                    ];

                    break;

/* Patient Record Report */

case 'patient_record':

    $q = DB::table('patients as p')
        ->where('p.archived', 0);

    if ($patientId) {
        $q->where('p.id', $patientId);
    } elseif ($patientName) {
        $q->where('p.name', 'like', "%{$patientName}%");
    }

    $patientRecords = $q
        ->select('p.*')
        ->selectRaw(
            'TIMESTAMPDIFF(YEAR, p.birthday, CURDATE()) as age'
        )
        ->orderBy('p.name')
        ->get();

    $records = collect();

    foreach ($patientRecords as $patient) {

        // Dental History
        $historyQuery = DB::table('medical_history')
            ->where('patient_id', $patient->id);

        if ($from) {
            $historyQuery->whereDate('record_date', '>=', $from);
        }

        if ($to) {
            $historyQuery->whereDate('record_date', '<=', $to);
        }

        $patient->dentalHistory = $historyQuery
            ->orderBy('record_date')
            ->get();

        // Examination Records
        $examQuery = DB::table('examinations')
            ->where('patient_id', $patient->id);

        if ($from) {
            $examQuery->whereDate('exam_date', '>=', $from);
        }

        if ($to) {
            $examQuery->whereDate('exam_date', '<=', $to);
        }

        $patient->examinations = $examQuery
            ->orderBy('exam_date')
            ->get();

        // Treatment Records
        $treatmentQuery = DB::table('treatments')
            ->where('patient_id', $patient->id);

        if ($from) {
            $treatmentQuery->whereDate('treatment_date', '>=', $from);
        }

        if ($to) {
            $treatmentQuery->whereDate('treatment_date', '<=', $to);
        }

        $patient->treatments = $treatmentQuery
            ->orderBy('treatment_date')
            ->orderBy('id')
            ->get();

        // Payment History
        $paymentQuery = DB::table('payments as pay')
            ->join(
                'treatments as t',
                't.id',
                '=',
                'pay.treatment_id'
            )
            ->where('pay.patient_id', $patient->id);

        if ($from) {
            $paymentQuery->whereDate('pay.payment_date', '>=', $from);
        }

        if ($to) {
            $paymentQuery->whereDate('pay.payment_date', '<=', $to);
        }

        $patient->payments = $paymentQuery
            ->select(
                'pay.*',
                't.services'
            )
            ->orderBy('pay.payment_date')
            ->orderBy('pay.id')
            ->get();

        // Include patients who have records within the selected period.
        if (
            $patient->dentalHistory->isNotEmpty() ||
            $patient->examinations->isNotEmpty() ||
            $patient->treatments->isNotEmpty() ||
            $patient->payments->isNotEmpty()
        ) {
            $records->push($patient);
        }
    }

    $columns = [];

    break;


                /*
                |--------------------------------------------------------------------------
                | Dental History Report
                |--------------------------------------------------------------------------
                */

                case 'history':

                    $q = DB::table('medical_history as h')
                        ->join(
                            'patients as p',
                            'p.id',
                            '=',
                            'h.patient_id'
                        )
                        ->where('p.archived', 0);

                    if ($from) {
                        $q->whereDate('h.record_date', '>=', $from);
                    }

                    if ($to) {
                        $q->whereDate('h.record_date', '<=', $to);
                    }

                    if ($patientName) {
                        $q->where(
                            'p.name',
                            'like',
                            "%{$patientName}%"
                        );
                    }

                    if ($patientId) {
                        $q->where('p.id', $patientId);
                    }

                    $records = $q
                        ->select(
                            'h.*',
                            'p.name as patient_name'
                        )
                        ->orderByDesc('h.record_date')
                        ->get();

                    $columns = [
                        'Date' => 'record_date',
                        'Patient' => 'patient_name',
                        'Good Health' => 'good_health',
                        'Flagged Conditions' => 'flagged_conditions',
                        'Other Allergies' => 'allergy_others',
                        'Treated By Physician For' => 'physician_reason',
                        'Previous Extraction' => 'previous_extraction',
                        'Notes' => 'notes',
                    ];

                    break;


                /*
                |--------------------------------------------------------------------------
                | Examination Report
                |--------------------------------------------------------------------------
                */

                case 'examinations':

                    $q = DB::table('examinations as e')
                        ->join(
                            'patients as p',
                            'p.id',
                            '=',
                            'e.patient_id'
                        )
                        ->where('p.archived', 0);

                    if ($from) {
                        $q->whereDate('e.exam_date', '>=', $from);
                    }

                    if ($to) {
                        $q->whereDate('e.exam_date', '<=', $to);
                    }

                    if ($patientName) {
                        $q->where(
                            'p.name',
                            'like',
                            "%{$patientName}%"
                        );
                    }

                    if ($patientId) {
                        $q->where('p.id', $patientId);
                    }

                    $records = $q
                        ->select(
                            'e.*',
                            'p.name as patient_name'
                        )
                        ->orderByDesc('e.exam_date')
                        ->get();

                    $columns = [
                        'Date' => 'exam_date',
                        'Patient' => 'patient_name',
                        'Chief Complaint' => 'chief_complaint',
                        'Findings' => 'findings',
                        'Diagnosis' => 'diagnosis',
                        'Tooth Chart' => 'tooth_chart',
                        'Notes' => 'notes',
                    ];

                    break;


                /* Treatment / Daily Record  */

                case 'treatments':

                    $q = DB::table('treatments as t')
                        ->join(
                            'patients as p',
                            'p.id',
                            '=',
                            't.patient_id'
                        )
                        ->where('p.archived', 0);

                    if ($from) {
                        $q->whereDate('t.treatment_date', '>=', $from);
                    }

                    if ($to) {
                        $q->whereDate('t.treatment_date', '<=', $to);
                    }

                    if ($patientName) {
                        $q->where(
                            'p.name',
                            'like',
                            "%{$patientName}%"
                        );
                    }

                    if ($patientId) {
                        $q->where('p.id', $patientId);
                    }

                    if ($serviceId) {
                        $q->whereExists(function ($s) use ($serviceId) {
                            $s->selectRaw('1')
                                ->from('treatment_services as ts')
                                ->whereColumn('ts.treatment_id', 't.id')
                                ->where('ts.service_id', $serviceId);
                        });
                    }

                    $records = $q
                        ->select(
                            't.*',
                            'p.name as patient_name'
                        )
                        ->orderByDesc('t.treatment_date')
                        ->get();

                    $columns = [
                        'Date' => 'treatment_date',
                        'Patient' => 'patient_name',
                        'Tooth No.' => 'tooth_no',
                        'Services' => 'services',
                        'Dentist' => 'dentist',
                        'Value of Work' => 'value_of_work',
                        'Amount Paid' => 'amount_paid',
                        'Balance' => 'balance',
                    ];

                    $totals['amount'] = $records->sum('value_of_work');

                    break;


                /*
                |--------------------------------------------------------------------------
                | Payments / Collection Report
                |--------------------------------------------------------------------------
                */

                case 'payments':

                    $q = DB::table('payments as pay')
                        ->join(
                            'patients as p',
                            'p.id',
                            '=',
                            'pay.patient_id'
                        )
                        ->join(
                            'treatments as t',
                            't.id',
                            '=',
                            'pay.treatment_id'
                        )
                        ->where('p.archived', 0);

                    if ($from) {
                        $q->whereDate('pay.payment_date', '>=', $from);
                    }

                    if ($to) {
                        $q->whereDate('pay.payment_date', '<=', $to);
                    }

                    if ($patientName) {
                        $q->where(
                            'p.name',
                            'like',
                            "%{$patientName}%"
                        );
                    }

                    if ($patientId) {
                        $q->where('p.id', $patientId);
                    }

                    $records = $q
                        ->select(
                            'pay.*',
                            'p.name as patient_name',
                            't.services'
                        )
                        ->orderByDesc('pay.payment_date')
                        ->get();

                    $columns = [
                        'Payment Date' => 'payment_date',
                        'Patient' => 'patient_name',
                        'Treatment' => 'services',
                        'Method' => 'method',
                        'Notes' => 'notes',
                        'Amount' => 'amount',
                    ];

                    $totals['amount'] = $records->sum('amount');

                    break;


                /*
                |--------------------------------------------------------------------------
                | Services Report
                |--------------------------------------------------------------------------
                */

                case 'services':

                    $q = DB::table('treatment_services as ts')
                        ->join(
                            'services as s',
                            's.id',
                            '=',
                            'ts.service_id'
                        )
                        ->join(
                            'treatments as t',
                            't.id',
                            '=',
                            'ts.treatment_id'
                        )
                        ->join(
                            'patients as p',
                            'p.id',
                            '=',
                            't.patient_id'
                        )
                        ->where('p.archived', 0);

                    if ($from) {
                        $q->whereDate('t.treatment_date', '>=', $from);
                    }

                    if ($to) {
                        $q->whereDate('t.treatment_date', '<=', $to);
                    }

                    if ($patientName) {
                        $q->where(
                            'p.name',
                            'like',
                            "%{$patientName}%"
                        );
                    }

                    if ($patientId) {
                        $q->where('p.id', $patientId);
                    }

                    $records = $q
                        ->select('s.name as service_name')
                        ->selectRaw('COUNT(ts.id) as times_availed')
                        ->selectRaw(
                            'SUM(COALESCE(ts.fee, 0)) as total_billed'
                        )
                        ->groupBy('s.id', 's.name')
                        ->orderByDesc('times_availed')
                        ->get();

                    $columns = [
                        'Service' => 'service_name',
                        'Times Availed' => 'times_availed',
                        'Total Billed' => 'total_billed',
                    ];

                    $totals['amount'] = $records->sum('total_billed');

                    break;
            }

            // Total number of report records
            $totals['records'] = $records->count();
        }

        return view('reports.index', compact(
            'types',
            'type',
            'from',
            'to',
            'patientName',
            'patientId',
            'serviceId',
            'services',
            'patients',
            'records',
            'columns',
            'totals'
        ));
    }
}
