<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ActivityLogger
{
    public static function log(
        string $action,
        string $entity,
        string $message = '',
        int $affectedRows = 0,
        string $status = 'Success'
    ): void {
        $user = session('clinic_user');

        $userId = data_get($user, 'id')
            ?? data_get($user, 'user_id');

        $userName = data_get($user, 'name')
            ?? data_get($user, 'full_name')
            ?? data_get($user, 'username')
            ?? 'Unknown User';

        $userRole = data_get($user, 'role')
            ?? 'Unknown';

        DB::table('activity_logs')->insert([
            'user_id' => $userId,
            'user_name' => mb_substr($userName, 0, 120),
            'user_role' => mb_substr($userRole, 0, 40),
            'action' => mb_substr($action, 0, 20),
            'entity' => mb_substr($entity, 0, 80),
            'affected_rows' => $affectedRows,
            'status' => mb_substr($status, 0, 20),
            'message' => $message
                ? mb_substr($message, 0, 240)
                : null,
            'created_at' => now(),
        ]);
    }
}
