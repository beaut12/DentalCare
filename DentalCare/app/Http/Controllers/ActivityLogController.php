<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('activity_logs');

        // Filter by action type
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        // Filter by user
        if ($request->filled('user')) {
            $query->where('user_name', $request->user);
        }

        // Filter by result
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Display newest activities first
        $logs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Get users for the User filter
        $userNames = DB::table('activity_logs')
            ->whereNotNull('user_name')
            ->where('user_name', '!=', '')
            ->distinct()
            ->orderBy('user_name')
            ->pluck('user_name');

        return view('activity-logs.index', compact(
            'logs',
            'userNames'
        ));
    }
}
