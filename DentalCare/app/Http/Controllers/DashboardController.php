<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Active patients
        $activePatients = DB::table('patients')
            ->where('archived', 0);

        $patientCount = (clone $activePatients)->count();

        // Outstanding balance
        $balance = (float) DB::table('treatments')
            ->whereIn('patient_id', function ($query) {
                $query->select('id')
                    ->from('patients')
                    ->where('archived', 0);
            })
            ->sum('balance');

        // Payments collected today
        $paymentsToday = (float) DB::table('payments')
            ->whereIn('patient_id', function ($query) {
                $query->select('id')
                    ->from('patients')
                    ->where('archived', 0);
            })
            ->whereDate('payment_date', today())
            ->sum('amount');

        // Last 6 months
        $months = collect(range(5, 0))->map(function ($offset) {
            $date = now()->startOfMonth()->subMonths($offset);

            return [
                'key' => $date->format('Y-m'),
                'label' => $date->format('M Y'),
            ];
        });

        $monthKeys = $months->pluck('key')->all();

        $monthLabels = $months->pluck('label')->all();

        $startDate = now()
            ->startOfMonth()
            ->subMonths(5)
            ->toDateString();

        $endDate = now()
            ->endOfMonth()
            ->endOfDay();

        // Monthly collections
        $paid = DB::table('payments')
            ->selectRaw("
                DATE_FORMAT(payment_date, '%Y-%m') as ym,
                SUM(amount) as total
            ")
            ->whereIn('patient_id', function ($query) {
                $query->select('id')
                    ->from('patients')
                    ->where('archived', 0);
            })
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->groupBy('ym')
            ->pluck('total', 'ym');

        // Monthly billed treatment value
        $billed = DB::table('treatments')
            ->selectRaw("
                DATE_FORMAT(treatment_date, '%Y-%m') as ym,
                SUM(value_of_work) as total
            ")
            ->whereIn('patient_id', function ($query) {
                $query->select('id')
                    ->from('patients')
                    ->where('archived', 0);
            })
            ->whereBetween('treatment_date', [$startDate, $endDate])
            ->groupBy('ym')
            ->pluck('total', 'ym');

        // Monthly new patient registrations
        $newPatients = DB::table('patients')
            ->selectRaw("
                DATE_FORMAT(created_at, '%Y-%m') as ym,
                COUNT(*) as total
            ")
            ->where('archived', 0)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $collectedValues = $months->map(function ($month) use ($paid) {
            return (float) ($paid[$month['key']] ?? 0);
        })->all();

        $billedValues = $months->map(function ($month) use ($billed) {
            return (float) ($billed[$month['key']] ?? 0);
        })->all();

        $newPatientValues = $months->map(function ($month) use ($newPatients) {
            return (int) ($newPatients[$month['key']] ?? 0);
        })->all();

        // Patient locations
        
        // PATIENT LOCATIONS - GROUP BY MUNICIPALITY/CITY
        $patientLocations = DB::table('patients')
            ->select('address')
            ->where('archived', 0)
            ->whereNotNull('address')
            ->where('address', '!=', '')
            ->get()
            ->map(function ($patient) {
                // Normalize spaces and line breaks in the address.
                $address = preg_replace('/\s+/', ' ', trim($patient->address));

                // Separate the address using commas.
                $parts = array_values(array_filter(
                    array_map('trim', explode(',', $address))
                ));

                // Get the municipality/city before the province.
                if (count($parts) >= 2) {
                    return $parts[count($parts) - 2];
                }

                return $parts[0] ?? 'Unknown';
            })
            ->countBy()
            ->map(function ($total, $municipality) {
                return (object) [
                    'address' => $municipality,
                 'total' => $total
                ];
            })
            ->sortByDesc('total')
            ->take(6)
            ->values();

        // Most availed services
        $serviceRows = DB::table('services as s')
            ->join('treatment_services as ts', 'ts.service_id', '=', 's.id')
            ->join('treatments as t', 't.id', '=', 'ts.treatment_id')
            ->join('patients as p', 'p.id', '=', 't.patient_id')
            ->select('s.name', DB::raw('COUNT(ts.id) as total'))
            ->where('p.archived', 0)
            ->groupBy('s.id', 's.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return view('dashboard.index', compact(
            'patientCount',
            'balance',
            'paymentsToday',
            'monthLabels',
            'collectedValues',
            'billedValues',
            'newPatientValues',
            'patientLocations',
            'serviceRows'
        ));
    }
}