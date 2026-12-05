<?php $__env->startSection('title', 'Billing'); ?>

<?php $__env->startSection('content'); ?>

<style>
/* =========================================================
   BILLING PAGE
   Based on the original DentalCare billing.php
========================================================= */

.billing-page {
    --billing-navy: #172D5D;
    --billing-cream: #F1EDDF;
    --billing-line: #E9E3D7;
    color: #26385D;
}

.billing-page,
.billing-page * {
    box-sizing: border-box;
}

/* Page Heading */

.billing-intro {
    margin: 0 0 18px;
}

.billing-intro h1 {
    margin: 0 0 5px;
    color: var(--billing-navy);
    font-size: 26px;
    font-weight: 750;
}

.billing-intro p {
    margin: 0;
    color: #777B86;
    font-size: 13px;
}

/* Summary Cards */

.billing-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.billing-stat {
    position: relative;
    overflow: hidden;
    min-width: 0;
    min-height: 94px;
    padding: 17px 20px;
    border: 1px solid var(--billing-line);
    border-left: 4px solid var(--billing-navy);
    border-radius: 13px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(24, 39, 70, .045);
}

.billing-stat.collected {
    border-left-color: #4B9B70;
}

.billing-stat.balance {
    border-left-color: #D6A12E;
}

.billing-stat span {
    display: block;
    margin-bottom: 6px;
    color: #777B86;
    font-size: 12px;
    font-weight: 500;
}

.billing-stat strong {
    display: block;
    color: var(--billing-navy);
    font-size: clamp(20px, 2vw, 27px);
    line-height: 1.2;
    font-weight: 700;
    overflow-wrap: anywhere;
}

/* Filter Toolbar */

.billing-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 0 13px;
}

.billing-toolbar .billing-search {
    display: flex;
    align-items: center;
    gap: 9px;
    width: 100%;
}

.billing-toolbar input,
.billing-toolbar select {
    height: 40px;
    padding: 0 12px;
    border: 1px solid #E1E3E8;
    border-radius: 8px;
    outline: none;
    background: #fff;
    color: #26385D;
    font-family: inherit;
    font-size: 12px;
}

.billing-toolbar input {
    flex: 1 1 auto;
    min-width: 150px;
}

.billing-toolbar select {
    flex: 0 0 160px;
    width: 160px;
}

.billing-toolbar input:focus,
.billing-toolbar select:focus {
    border-color: #304B7E;
    box-shadow: 0 0 0 3px rgba(48, 75, 126, .09);
}

/* Filter and Reset Buttons */

.billing-filter-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 40px;
    padding: 0 19px;
    border: 1px solid #172D5D;
    border-radius: 8px;
    background: #172D5D;
    color: #fff;
    font-family: inherit;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    cursor: pointer;
    transition: background .18s ease;
}

.billing-filter-btn:hover {
    background: #304B7E;
    color: #fff;
}

.billing-reset-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 40px;
    padding: 0 13px;
    color: #304B7E;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
}

.billing-reset-btn:hover {
    text-decoration: underline;
}

/* Billing Table Panel */

.billing-table-card {
    padding: 15px 17px 8px;
    border: 1px solid var(--billing-line);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(24, 39, 70, .045);
}

.billing-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 1px 2px 12px;
}

.billing-table-heading strong {
    color: var(--billing-navy);
    font-size: 14px;
    font-weight: 750;
}

.billing-table-heading small {
    color: #858894;
    font-size: 12px;
}

/* Table */

.billing-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.billing-table {
    width: 100%;
    min-width: 900px;
    border-collapse: separate;
    border-spacing: 0;
}

.billing-table th {
    padding: 13px 12px;
    background: #F3F0E8;
    color: #626777;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .035em;
    white-space: nowrap;
    border-bottom: 1px solid #E7E0D3;
    text-align: left;
}

.billing-table th:first-child {
    border-radius: 8px 0 0 8px;
}

.billing-table th:last-child {
    border-radius: 0 8px 8px 0;
}

.billing-table td {
    padding: 13px 12px;
    border-bottom: 1px solid #EEE9E0;
    color: #26385D;
    font-size: 12px;
    vertical-align: middle;
}

.billing-table tbody tr:last-child td {
    border-bottom: 0;
}

.billing-table tbody tr:hover td {
    background: #FBFAF7;
}

.billing-table .patient-name {
    color: var(--billing-navy);
    font-weight: 650;
}

.billing-table .money {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.billing-table .date-cell {
    white-space: nowrap;
}

.billing-table .service-cell {
    min-width: 150px;
}

/* Payment Status */

.payment-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.payment-status.paid {
    background: #E5F3E9;
    color: #397B55;
}

.payment-status.partial {
    background: #FFF2D8;
    color: #9B6A13;
}

.payment-status.unpaid {
    background: #FCE8E7;
    color: #B44740;
}

/* Action Buttons */

.billing-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}

.billing-pay-btn,
.billing-view-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 65px;
    height: 34px;
    padding: 0;
    box-sizing: border-box;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
}

/* View Button */

.billing-view-btn {
    background: #172D5D;
    color: #fff;
}

.billing-view-btn:hover {
    background: #304B7E;
    border-color: #304B7E;
    color: #fff;
}

/* Pay Button */

.billing-pay-btn {
    background: #fff;
    color: #172D5D;
    border: 1px solid #172D5D;
}

.billing-pay-btn:hover {
    background: #F1EDDF;
    border-color: #172D5D;
    color: #172D5D;
}

/* Empty State */

.billing-empty {
    padding: 25px 15px !important;
    color: #777B86 !important;
    text-align: center;
    line-height: 1.6;
}

/* Pagination */

.billing-pagination {
    display: flex;
    justify-content: flex-end;
    margin: 15px 0 5px;
}

.billing-pagination nav {
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

/* Responsive */

@media (max-width: 850px) {
    .billing-stats {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .billing-stat {
        min-height: auto;
    }
}

@media (max-width: 600px) {
    .billing-toolbar .billing-search {
        flex-wrap: wrap;
    }

    .billing-toolbar input {
        flex-basis: 100%;
    }

    .billing-toolbar select {
        flex: 1 1 110px;
        width: auto;
    }

    .billing-filter-btn {
        flex: 1;
    }

    .billing-table-card {
        padding: 12px 10px 5px;
    }

    .billing-intro h1 {
        font-size: 23px;
    }
}
</style>


<div class="billing-page">

    <!-- Page Heading -->
    <div class="billing-intro">
        <h1>Billing</h1>
    </div>


    <!-- Summary Cards -->
    <div class="billing-stats">

        <div class="billing-stat">
            <span>Total Billed</span>
            <strong>
                ₱<?php echo e(number_format((float) $summary->total_billed, 2)); ?>

            </strong>
        </div>

        <div class="billing-stat collected">
            <span>Total Collected</span>
            <strong>
                ₱<?php echo e(number_format((float) $summary->total_collected, 2)); ?>

            </strong>
        </div>

        <div class="billing-stat balance">
            <span>Outstanding Balance</span>
            <strong>
                ₱<?php echo e(number_format((float) $summary->outstanding_balance, 2)); ?>

            </strong>
        </div>

    </div>


    <!-- Filter Toolbar -->
    <div class="billing-toolbar">

        <form
            method="GET"
            action="<?php echo e(route('billing.index')); ?>"
            class="billing-search"
        >

            <input
                type="search"
                name="q"
                value="<?php echo e($search); ?>"
                placeholder="Search by patient name..."
                aria-label="Search by patient name"
            >

            <select
                name="status"
                aria-label="Filter by payment status"
            >
                <option value="all" <?php echo e($status === 'all' ? 'selected' : ''); ?>>
                    All Statuses
                </option>

                <option value="unpaid" <?php echo e($status === 'unpaid' ? 'selected' : ''); ?>>
                    Unpaid
                </option>

                <option value="partial" <?php echo e($status === 'partial' ? 'selected' : ''); ?>>
                    Partial
                </option>

                <option value="paid" <?php echo e($status === 'paid' ? 'selected' : ''); ?>>
                    Paid
                </option>
            </select>

            <button type="submit" class="billing-filter-btn">
                Filter
            </button>

            <?php if($search !== '' || $status !== 'all'): ?>
                <a
                    href="<?php echo e(route('billing.index')); ?>"
                    class="billing-reset-btn"
                >
                    Reset
                </a>
            <?php endif; ?>

        </form>

    </div>


    <!-- Billing Records Table -->
    <div class="billing-table-card">

        <div class="billing-table-heading">
            <strong>Billing Records</strong>
            <small><?php echo e($billingRecords->total()); ?> records</small>
        </div>

        <div class="billing-table-wrap">

            <table class="billing-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Services</th>
                        <th>Value</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php $__empty_1 = true; $__currentLoopData = $billingRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                        <?php
                            $total = (float) ($record->value_of_work ?? 0);
                            $paid = (float) ($record->amount_paid ?? 0);
                            $balance = (float) ($record->balance ?? 0);

                            if ($balance <= 0 && $total > 0) {
                                $paymentStatus = 'Paid';
                            } elseif ($paid > 0 && $balance > 0) {
                                $paymentStatus = 'Partial';
                            } else {
                                $paymentStatus = 'Unpaid';
                            }
                        ?>

                        <tr>

                            <!-- Treatment Date -->
                            <td class="date-cell">
                                <?php echo e(\Carbon\Carbon::parse($record->treatment_date)->format('M d, Y')); ?>

                            </td>

                            <!-- Patient -->
                            <td class="patient-name">
                                <?php echo e($record->patient_name); ?>

                            </td>

                            <!-- Services -->
                            <td class="service-cell">
                                <?php echo e($record->services ?: '—'); ?>

                            </td>

                            <!-- Total Value -->
                            <td class="money">
                                ₱<?php echo e(number_format($total, 2)); ?>

                            </td>

                            <!-- Amount Paid -->
                            <td class="money">
                                ₱<?php echo e(number_format($paid, 2)); ?>

                            </td>

                            <!-- Balance -->
                            <td class="money">
                                ₱<?php echo e(number_format($balance, 2)); ?>

                            </td>

                            <!-- Payment Status -->
                            <td>
                                <span class="payment-status <?php echo e(strtolower($paymentStatus)); ?>">
                                    <?php echo e($paymentStatus); ?>

                                </span>
                            </td>

                            <!-- Actions -->
                            <td>
                                <div class="billing-actions">

                                    <?php if($balance > 0): ?>
                                        <a
                                            href="<?php echo e(route('billing.payment-form', $record->id)); ?>"
                                            class="billing-pay-btn"
                                        >
                                            Pay
                                        </a>
                                    <?php endif; ?>

                                    <a
                                        href="<?php echo e(route('billing.show', $record->id)); ?>"
                                        class="billing-view-btn"
                                    >
                                        View
                                    </a>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                        <tr>
                            <td colspan="8" class="billing-empty">
                                No billing records found.
                                Billing is generated from Treatment Records
                                in Clinical Records.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- Pagination -->
        <?php if($billingRecords->hasPages()): ?>
            <div class="billing-pagination">
                <?php echo e($billingRecords->links()); ?>

            </div>
        <?php endif; ?>

    </div>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/billing/index.blade.php ENDPATH**/ ?>