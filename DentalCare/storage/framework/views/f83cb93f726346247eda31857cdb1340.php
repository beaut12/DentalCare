


<?php $__env->startSection('title', 'Activity Logs'); ?>

<?php $__env->startSection('content'); ?>

<div class="activity-page">

    <!-- Page Header -->
    <div class="activity-header">
        <h1>Activity Logs</h1>
    </div>

    <!-- Filters -->
    <form method="GET"
          action="<?php echo e(route('activity-logs.index')); ?>"
          class="activity-filters">

        <label class="activity-field">
            Action Type
            <select name="action">
                <option value="">All Actions</option>

                <?php $__currentLoopData = ['INSERT', 'UPDATE', 'DELETE', 'ARCHIVE', 'RESTORE', 'FACE', 'VERIFY']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($action); ?>"
                        <?php echo e(request('action') === $action ? 'selected' : ''); ?>>
                        <?php echo e($action); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </label>

        <label class="activity-field">
            User
            <select name="user">
                <option value="">All Users</option>

                <?php $__currentLoopData = $userNames; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $userName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($userName); ?>"
                        <?php echo e(request('user') === $userName ? 'selected' : ''); ?>>
                        <?php echo e($userName); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </label>

        <label class="activity-field">
            Result
            <select name="status">
                <option value="">All Results</option>

                <?php $__currentLoopData = ['Success', 'Failed']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($status); ?>"
                        <?php echo e(request('status') === $status ? 'selected' : ''); ?>>
                        <?php echo e($status); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </label>

        <div class="activity-filter-buttons">
            <button type="submit" class="activity-apply">
                Filter Logs
            </button>

            <?php if(request()->hasAny(['action', 'user', 'status'])): ?>
                <a href="<?php echo e(route('activity-logs.index')); ?>"
                   class="activity-reset">
                    Reset
                </a>
            <?php endif; ?>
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
                    <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="activity-date">
                                <?php echo e(\Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i:s')); ?>

                            </td>

                            <td class="activity-user">
                                <?php echo e($log->user_name); ?>

                            </td>

                            <td>
                                <?php echo e($log->user_role); ?>

                            </td>

                            <td>
                                <span class="activity-action action-<?php echo e(strtolower($log->action)); ?>">
                                    <?php echo e($log->action); ?>

                                </span>
                            </td>

                            <td>
                                <?php echo e($log->entity); ?>

                            </td>

                            <td class="activity-rows">
                                <?php echo e(number_format((int) $log->affected_rows)); ?>

                            </td>

                            <td>
                                <span class="activity-status status-<?php echo e(strtolower($log->status)); ?>">
                                    <?php echo e($log->status); ?>

                                </span>
                            </td>

                            <td class="activity-details">
                                <?php echo e($log->message ?: '—'); ?>

                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="8" class="activity-empty">
                                No activity logs found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

        <!-- Pagination -->
        <?php if($logs->hasPages()): ?>
            <div class="activity-pagination">

                <span>
                    Showing <?php echo e($logs->firstItem() ?? 0); ?>–<?php echo e($logs->lastItem() ?? 0); ?>

                    of <?php echo e(number_format($logs->total())); ?> log entries
                </span>

                <div class="activity-page-numbers">
                    <?php if($logs->onFirstPage()): ?>
                        <span class="activity-page-number disabled">‹</span>
                    <?php else: ?>
                        <a href="<?php echo e($logs->previousPageUrl()); ?>"
                           class="activity-page-number">‹</a>
                    <?php endif; ?>

                    <?php for($page = 1; $page <= $logs->lastPage(); $page++): ?>
                        <a href="<?php echo e($logs->url($page)); ?>"
                           class="activity-page-number <?php echo e($logs->currentPage() === $page ? 'active' : ''); ?>">
                            <?php echo e($page); ?>

                        </a>
                    <?php endfor; ?>

                    <?php if($logs->hasMorePages()): ?>
                        <a href="<?php echo e($logs->nextPageUrl()); ?>"
                           class="activity-page-number">›</a>
                    <?php else: ?>
                        <span class="activity-page-number disabled">›</span>
                    <?php endif; ?>
                </div>

            </div>
        <?php endif; ?>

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
    font-size: 11px;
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
    font-size: 12px;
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
    font-size: 11px;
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
    font-size: 9px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.activity-table td {
    padding: 11px 9px;
    border-bottom: 1px solid #ecebe7;
    color: #303747;
    font-size: 10px;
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

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/activity-logs/index.blade.php ENDPATH**/ ?>