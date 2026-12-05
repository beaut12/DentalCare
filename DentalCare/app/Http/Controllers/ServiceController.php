<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    public function index()
    {
        $usage = DB::table('treatment_services as ts')
            ->join('treatments as t', 't.id', '=', 'ts.treatment_id')
            ->join('patients as p', 'p.id', '=', 't.patient_id')
            ->where('p.archived', 0)
            ->select('ts.service_id')
            ->selectRaw('COUNT(*) as used')
            ->selectRaw('COALESCE(SUM(ts.fee), 0) as rev')
            ->groupBy('ts.service_id');

        $services = DB::table('services as s')
            ->leftJoinSub($usage, 'u', function ($join) {
                $join->on('u.service_id', '=', 's.id');
            })
            ->select(
                's.*',
                DB::raw('COALESCE(u.used, 0) as used'),
                DB::raw('COALESCE(u.rev, 0) as rev')
            )
            ->orderBy('s.sort_order')
            ->orderBy('s.id')
            ->get();

        $totalServices = $services->count();
        $totalUsed = $services->sum('used');
        $totalBilled = $services->sum('rev');

        $mostAvailed = $services->sortByDesc('used')->first();

        $mostAvailedName = ($mostAvailed && $mostAvailed->used > 0)
            ? $mostAvailed->name
            : 'No services availed yet';

        return view('services.index', compact(
            'services',
            'totalServices',
            'totalUsed',
            'totalBilled',
            'mostAvailedName'
        ));
    }

    public function update(Request $request)
    {
        if (session('clinic_user.role') !== 'Dentist') {
            abort(403, 'Only the dentist can update services.');
        }

        $validated = $request->validate([
            'fee' => 'required|array',
            'fee.*' => 'required|numeric|min:0',
            'active' => 'nullable|array',
            'active.*' => 'nullable|in:1',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['fee'] as $id => $fee) {
                $id = (int) $id;

                DB::table('services')
                    ->where('id', $id)
                    ->update([
                        'default_fee' => round((float) $fee, 2),
                        'active' => isset($validated['active'][$id]) ? 1 : 0,
                    ]);
            }
        });

        return redirect()
            ->route('services.index')
            ->with('success', 'Service fees and availability updated.');
    }
}
