<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FaceController extends Controller
{
    private function pendingUser(): array
    {
        $pending = session('face_pending_user');

        abort_unless(
            $pending && now()->timestamp - (int) $pending['started_at'] <= 600,
            419,
            'Your verification session expired. Please sign in again.'
        );

        return $pending;
    }

    public function show()
    {
        $pending = $this->pendingUser();

        $enrolled = DB::table('user_faces')
            ->where('user_id', $pending['id'])
            ->exists();

        $descriptor = $enrolled
            ? DB::table('user_faces')
                ->where('user_id', $pending['id'])
                ->value('descriptor')
            : null;

        return view('auth.face', compact('pending', 'enrolled', 'descriptor'));
    }

    public function enroll(Request $request)
    {
        $pending = $this->pendingUser();

        $data = $request->validate([
            'descriptor' => ['required', 'string'],
            'id_descriptor' => ['required', 'string'],
            'id_type' => ['required', 'in:PhilSys,School ID,Sample ID'],
            'id_number' => ['required', 'string', 'max:100'],
            'full_name' => ['required', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'id_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:8192'],
            'consent' => ['accepted'],
        ]);

        $live = $this->descriptor($data['descriptor']);
        $idFace = $this->descriptor($data['id_descriptor']);
        $distance = $this->distance($live, $idFace);

        if ($distance >= 0.45) {
            throw ValidationException::withMessages([
                'id_image' => 'The live face and ID photo did not match. Please try again with a clear ID photo and camera view.'
            ]);
        }

        $storedPath = $request->file('id_image')->store('ids');

        DB::transaction(function () use (
            $pending,
            $data,
            $live,
            $idFace,
            $distance,
            $storedPath
        ) {
            DB::table('user_faces')->updateOrInsert(
                ['user_id' => $pending['id']],
                [
                    'descriptor' => json_encode($live),
                    'updated_at' => now(),
                    'created_at' => now()
                ]
            );

            DB::table('user_verifications')->insert([
                'user_id' => $pending['id'],
                'id_type' => $data['id_type'],
                'id_number' => $data['id_number'],
                'full_name' => $data['full_name'],
                'birth_date' => $data['birth_date'] ?: null,
                'address' => $data['address'] ?: null,
                'expiry_date' => $data['expiry_date'] ?: null,
                'id_file' => $storedPath,
                'id_descriptor' => json_encode($idFace),
                'match_distance' => $distance,
                'status' => 'verified',
                'fail_reason' => null,
                'created_at' => now(),
            ]);
        });

        $this->finishLogin(
            $pending,
            'FACE',
            'Face and ID enrollment completed'
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Face and ID verification completed.');
    }

    public function verify(Request $request)
    {
        $pending = $this->pendingUser();

        $data = $request->validate([
            'descriptor' => ['required', 'string']
        ]);

        $saved = DB::table('user_faces')
            ->where('user_id', $pending['id'])
            ->value('descriptor');

        abort_unless(
            $saved,
            404,
            'No face enrollment was found. Please contact the dentist.'
        );

        $distance = $this->distance(
            $this->descriptor($data['descriptor']),
            $this->descriptor($saved)
        );

        if ($distance >= 0.50) {
            DB::table('user_verifications')->insert([
                'user_id' => $pending['id'],
                'id_type' => 'Login face check',
                'id_number' => '',
                'full_name' => $pending['full_name'],
                'id_descriptor' => null,
                'match_distance' => $distance,
                'status' => 'failed',
                'fail_reason' => 'Live face did not match enrolled descriptor',
                'created_at' => now(),
            ]);

            $this->log(
                $pending,
                'VERIFY',
                'Failed face login attempt',
                'Failed'
            );

            return response()->json([
                'ok' => false,
                'message' => 'Face not recognized. Please center your face and try again.'
            ], 422);
        }

        $this->finishLogin($pending, 'VERIFY', 'Face login passed');

        return response()->json([
            'ok' => true,
            'redirect' => route('dashboard')
        ]);
    }

    public function admin()
    {
        $users = DB::table('users as u')
            ->leftJoin('user_faces as f', 'f.user_id', '=', 'u.id')
            ->leftJoinSub(
                DB::table('user_verifications')
                    ->select('user_id', DB::raw('MAX(id) as latest_id'))
                    ->groupBy('user_id'),
                'latest',
                fn ($j) => $j->on('latest.user_id', '=', 'u.id')
            )
            ->leftJoin('user_verifications as v', 'v.id', '=', 'latest.latest_id')
            ->select(
                'u.id',
                'u.username',
                'u.full_name',
                'u.role',
                'f.user_id as enrolled',
                'v.status as last_status',
                'v.created_at as last_verified'
            )
            ->orderBy('u.full_name')
            ->get();

        return view('auth.face-admin', compact('users'));
    }

    public function reset(int $userId)
    {
        DB::table('user_faces')
            ->where('user_id', $userId)
            ->delete();

        $this->log(
            session('clinic_user'),
            'FACE',
            'Reset face enrollment for user #' . $userId
        );

        return back()->with(
            'success',
            'Face enrollment reset. The user will enroll again at next login.'
        );
    }

    private function descriptor(string $json): array
    {
        $values = json_decode($json, true);

        if (!is_array($values) || count($values) !== 128) {
            throw ValidationException::withMessages([
                'descriptor' => 'Invalid face descriptor. Please try again.'
            ]);
        }

        foreach ($values as $value) {
            if (!is_numeric($value) || !is_finite((float) $value)) {
                throw ValidationException::withMessages([
                    'descriptor' => 'Invalid face descriptor values.'
                ]);
            }
        }

        return array_map('floatval', $values);
    }

    private function distance(array $a, array $b): float
    {
        $sum = 0.0;

        for ($i = 0; $i < 128; $i++) {
            $sum += ($a[$i] - $b[$i]) ** 2;
        }

        return sqrt($sum);
    }

    private function finishLogin(
        array $user,
        string $action,
        string $message
    ): void {
        request()->session()->put('clinic_user', [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
        ]);

        request()->session()->forget('face_pending_user');
        request()->session()->regenerate();

        $this->log($user, $action, $message);
    }

    private function log(
        array $user,
        string $action,
        string $message,
        string $status = 'Success'
    ): void {
        DB::table('activity_logs')->insert([
            'user_id' => $user['id'] ?? null,
            'user_name' => $user['full_name'] ?? 'System',
            'user_role' => $user['role'] ?? 'System',
            'action' => $action,
            'entity' => 'user_verifications',
            'affected_rows' => 1,
            'status' => $status,
            'message' => $message,
            'created_at' => now(),
        ]);
    }
}