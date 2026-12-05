<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('q', ''));
        $status = $request->input('status', 'all');

        $summary = DB::table('treatments as t')
            ->join('patients as p', 'p.id', '=', 't.patient_id')
            ->where('p.archived', 0)
            ->selectRaw('
                COALESCE(SUM(t.value_of_work), 0) total_billed,
                COALESCE(SUM(t.amount_paid), 0) total_collected,
                COALESCE(SUM(t.balance), 0) outstanding_balance
            ')
            ->first();

        $billingRecords = DB::table('treatments as t')
            ->join('patients as p', 'p.id', '=', 't.patient_id')
            ->where('p.archived', 0)
            ->select('t.*', 'p.name as patient_name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('p.name', 'like', "%{$search}%");
            })
            ->when($status === 'unpaid', function ($q) {
                $q->where('t.balance', '>', 0)
                    ->where('t.amount_paid', '<=', 0);
            })
            ->when($status === 'partial', function ($q) {
                $q->where('t.balance', '>', 0)
                    ->where('t.amount_paid', '>', 0);
            })
            ->when($status === 'paid', function ($q) {
                $q->where('t.balance', '<=', 0)
                    ->where('t.value_of_work', '>', 0);
            })
            ->orderByDesc('t.treatment_date')
            ->orderByDesc('t.id')
            ->paginate(25)
            ->withQueryString();

        return view('billing.index', compact(
            'summary',
            'billingRecords',
            'search',
            'status'
        ));
    }

    // Display the separate payment form.
    public function paymentForm(int $treatment)
    {
        $record = DB::table('treatments as t')
            ->join('patients as p', 'p.id', '=', 't.patient_id')
            ->where('t.id', $treatment)
            ->select(
                't.*',
                'p.name as patient_name',
                'p.contact',
                'p.address'
            )
            ->firstOrFail();

        // Check if the treatment still has an unpaid balance.
        if ((float) $record->balance <= 0) {
            return redirect()
                ->route('billing.show', $treatment)
                ->with('success', 'This treatment has already been fully paid.');
        }

        return view('billing.payment_form', compact('record'));
    }

    
    public function show(int $treatment)
    {
        $record = DB::table('treatments as t')
            ->join('patients as p', 'p.id', '=', 't.patient_id')
            ->where('t.id', $treatment)
            ->select(
                't.*',
                'p.name as patient_name',
                'p.contact',
                'p.address'
            )
            ->firstOrFail();

        $serviceItems = DB::table('treatment_services as ts')
            ->join('services as s', 's.id', '=', 'ts.service_id')
            ->where('ts.treatment_id', $treatment)
            ->orderBy('s.sort_order')
            ->orderBy('s.id')
            ->get([
               's.name',
                'ts.fee'
            ]);

        $payments = DB::table('payments')
            ->where('treatment_id', $treatment)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return view('billing.show', compact(
            'record',
            'payments',
            'serviceItems'
        ));
    }

    public function storePayment(Request $request, int $treatment)
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'in:Cash,GCash,Bank Transfer,Card,Other'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($data, $treatment) {
            $record = DB::table('treatments')
                ->where('id', $treatment)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = round((float) $data['amount'], 2);

            if ($amount > (float) $record->balance) {
                abort(422, 'Payment cannot be greater than the remaining balance.');
            }

            DB::table('payments')->insert([
                'treatment_id' => $treatment,
                'patient_id' => $record->patient_id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'method' => $data['method'],
                'notes' => $data['notes'] ?? null,
            ]);

            $paid = (float) $record->amount_paid + $amount;

            DB::table('treatments')
                ->where('id', $treatment)
                ->update([
                    'amount_paid' => $paid,
                    'balance' => max(
                        0,
                        (float) $record->value_of_work - $paid
                    ),
                ]);

            $this->log(
                'INSERT',
                'payments',
                "Recorded payment for treatment #{$treatment}"
            );
        });

        return redirect()
            ->route('billing.show', $treatment)
            ->with('success', 'Payment recorded successfully.');
    }

    
public function receipt(int $payment)
{
    $receipt = DB::table('payments as pay')
        ->join('treatments as t', 't.id', '=', 'pay.treatment_id')
        ->join('patients as p', 'p.id', '=', 'pay.patient_id')
        ->where('pay.id', $payment)
        ->select(
            'pay.*',
            't.treatment_date',
            't.services',
            't.tooth_no',
            't.value_of_work',
            'p.name as patient_name'
        )
        ->firstOrFail();

    $paidThrough = DB::table('payments')
        ->where('treatment_id', $receipt->treatment_id)
        ->where(function ($q) use ($receipt) {
            $q->where('payment_date', '<', $receipt->payment_date)
                ->orWhere(function ($x) use ($receipt) {
                    $x->where('payment_date', $receipt->payment_date)
                        ->where('id', '<=', $receipt->id);
                });
        })
        ->sum('amount');

    $balanceAfter = max(
        0,
        (float) $receipt->value_of_work - (float) $paidThrough
    );

    return view('billing.receipt', compact(
        'receipt',
        'paidThrough',
        'balanceAfter'
    ));
}


    public function destroyPayment(int $payment)
    {
        abort_unless(
            session('clinic_user.role') === 'Dentist',
            403
        );

        $row = DB::table('payments')
            ->where('id', $payment)
            ->firstOrFail();

        DB::transaction(function () use ($row, $payment) {
            DB::table('payments')
                ->where('id', $payment)
                ->delete();

            $paid = (float) DB::table('payments')
                ->where('treatment_id', $row->treatment_id)
                ->sum('amount');

            $treatment = DB::table('treatments')
                ->where('id', $row->treatment_id)
                ->first();

            DB::table('treatments')
                ->where('id', $row->treatment_id)
                ->update([
                    'amount_paid' => $paid,
                    'balance' => max(
                        0,
                        (float) $treatment->value_of_work - $paid
                    ),
                ]);

            $this->log(
                'DELETE',
                'payments',
                "Deleted payment #{$payment}"
            );
        });

        return back()->with(
            'success',
            'Payment deleted and balance recalculated.'
        );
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
