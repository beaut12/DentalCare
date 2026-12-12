
@extends('layouts.app')

@section('title', 'Activity Logs')

@section('content')

<div class="activity-page">

    <!-- Page Header -->
    <div class="activity-header">
        <h1>Activity Logs</h1>
    </div>

    <!-- Filters -->
    <form method="GET"
          action="{{ route('activity-logs.index') }}"
          class="activity-filters">

        <label class="activity-field">
            Action Type
            <select name="action">
                <option value="">All Actions</option>

                @foreach(['INSERT', 'UPDATE', 'DELETE', 'ARCHIVE', 'RESTORE', 'FACE', 'VERIFY'] as $action)
                    <option value="{{ $action }}"
                        {{ request('action') === $action ? 'selected' : '' }}>
                        {{ $action }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="activity-field">
            User
            <select name="user">
                <option value="">All Users</option>

                @foreach($userNames as $userName)
                    <option value="{{ $userName }}"
                        {{ request('user') === $userName ? 'selected' : '' }}>
                        {{ $userName }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="activity-field">
            Result
            <select name="status">
                <option value="">All Results</option>

                @foreach(['Success', 'Failed'] as $status)
                    <option value="{{ $status }}"
                        {{ request('status') === $status ? 'selected' : '' }}>
                        {{ $status }}
                    </option>
                @endforeach
            </select>
        </label>

        <div class="activity-filter-buttons">
            <button type="submit" class="activity-apply">
                Filter Logs
            </button>

            @if(request()->hasAny(['action', 'user', 'status']))
                <a href="{{ route('activity-logs.index') }}"
                   class="activity-reset">
                    Reset
                </a>
            @endif
        </div>

    </form>

    <!-- Activity Logs Table -->
    <div class="activity-table-card">

        <div class="activity-table-container">
            <table class="activity-table">

                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Actions</th>
                        <th>Module/Table</th>
                        <th>Affected Rows</th>
                        <th>Result</th>
                        <th>Details</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="activity-date">
                                {{ \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i:s') }}
                            </td>

                            <td class="activity-user">
                                {{ $log->user_name }}
                            </td>

                            <td>
                                {{ $log->user_role }}
                            </td>

                            <td>
                                <span class="activity-action action-{{ strtolower($log->action) }}">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <td>
                                {{ $log->entity }}
                            </td>

                            <td class="activity-rows">
                                {{ number_format((int) $log->affected_rows) }}
                            </td>

                            <td>
                                <span class="activity-status status-{{ strtolower($log->status) }}">
                                    {{ $log->status }}
                                </span>
                            </td>

                            <td class="activity-details">
                                {{ $log->message ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="activity-empty">
                                No activity logs found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <!-- Pagination -->
        @if($logs->hasPages())
            <div class="activity-pagination">

                <span>
                    Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}
                    of {{ number_format($logs->total()) }} log entries
                </span>

                <div class="activity-page-numbers">
                    @if($logs->onFirstPage())
                        <span class="activity-page-number disabled">‹</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}"
                           class="activity-page-number">‹</a>
                    @endif

                    @for($page = 1; $page <= $logs->lastPage(); $page++)
                        <a href="{{ $logs->url($page) }}"
                           class="activity-page-number {{ $logs->currentPage() === $page ? 'active' : '' }}">
                            {{ $page }}
                        </a>
                    @endfor

                    @if($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}"
                           class="activity-page-number">›</a>
                    @else
                        <span class="activity-page-number disabled">›</span>
                    @endif
                </div>

            </div>
        @endif

    </div>

</div>

<style>
.activity-page {
    width: 100%;
}

.activity-header {
    margin-bottom: 14px;
}

.activity-header h1 {
    margin: 0;
    color: #14295c;
    font-size: 25px;
    font-weight: 700;
}

/* Filters */
.activity-filters {
    display: grid;
    grid-template-columns: repeat(3, minmax(130px, 1fr)) auto;
    align-items: end;
    gap: 13px;
    padding: 15px;
    margin-bottom: 17px;
    background: #fff;
    border: 1px solid #e9e9e6;
    border-radius: 9px;
}

.activity-field {
    min-width: 0;
    color: #263654;
    font-size: 13px;
    font-weight: 600;
}

.activity-field select {
    display: block;
    width: 100%;
    height: 36px;
    margin-top: 5px;
    padding: 0 10px;
    border: 1px solid #bfc5d0;
    border-radius: 6px;
    background: #fff;
    color: #30394a;
    font-size: 13px;
    font-weight: 400;
}

.activity-field select:focus {
    outline: 2px solid #c5d0e5;
    border-color: #405887;
}

.activity-filter-buttons {
    display: flex;
    align-items: center;
    gap: 7px;
    transform: translateY(-13px);
}

.activity-apply,
.activity-reset {
    display: inline-flex;
    height: 36px;
    align-items: center;
    justify-content: center;
    padding: 0 15px;
    border: none;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    white-space: nowrap;
}

.activity-apply {
    background: #263e72;
    color: #fff;
}

.activity-apply:hover {
    background: #192e5c;
}

.activity-reset {
    background: #eeeee9;
    color: #263e72;
}

/* Table */
.activity-table-card {
    width: 100%;
    box-sizing: border-box;
    padding: 15px;
    background: #fff;
    border: 1px solid #e9e9e6;
    border-radius: 9px;
}

.activity-table-container {
    width: 100%;
    overflow-x: auto;
}

.activity-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

.activity-table th {
    padding: 12px 9px;
    background: #f4f3ef;
    color: #686d76;
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.activity-table td {
    padding: 11px 9px;
    border-bottom: 1px solid #ecebe7;
    color: #303747;
    font-size: 13px;
    line-height: 1.5;
    vertical-align: middle;
}

.activity-table tbody tr:last-child td {
    border-bottom: none;
}

.activity-table tbody tr:hover td {
    background: #fafaf8;
}

.activity-date,
.activity-rows {
    white-space: nowrap;
}

.activity-user {
    font-weight: 600;
    white-space: nowrap;
}

.activity-details {
    min-width: 160px;
}

/* Action and result badges */
.activity-action,
.activity-status {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    white-space: nowrap;
}

.activity-action {
    background: #e9edf3;
    color: #45536c;
}

.action-insert,
.action-restore {
    background: #dff2e7;
    color: #36845a;
}

.action-update,
.action-archive {
    background: #fff0d4;
    color: #9a6b20;
}

.action-delete {
    background: #fbe5e3;
    color: #a84e49;
}

.activity-status {
    background: #e0f2e7;
    color: #36845a;
}

.status-failed {
    background: #fbe5e3;
    color: #a84e49;
}

/* Empty state */
.activity-empty {
    padding: 35px 12px !important;
    color: #777 !important;
    text-align: center;
}

/* Pagination */
.activity-pagination {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 15px;
    color: #687386;
    font-size: 11px;
}

.activity-page-numbers {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.activity-page-number {
    display: inline-flex;
    min-width: 28px;
    height: 28px;
    align-items: center;
    justify-content: center;
    padding: 0 7px;
    border: 1px solid #e5e6e8;
    border-radius: 5px;
    color: #263e72;
    text-decoration: none;
    box-sizing: border-box;
    font-size: 11px;
}

.activity-page-number:hover {
    background: #f1f2f5;
}

.activity-page-number.active {
    background: #263e72;
    border-color: #263e72;
    color: #fff;
}

.activity-page-number.disabled {
    color: #b5b5b5;
    cursor: default;
}

@media (max-width: 850px) {
    .activity-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 520px) {
    .activity-filters {
        grid-template-columns: 1fr;
    }

    .activity-filter-buttons {
        flex-wrap: wrap;
    }

    .activity-table-card {
        padding: 10px;
    }
}
</style>

@endsection
