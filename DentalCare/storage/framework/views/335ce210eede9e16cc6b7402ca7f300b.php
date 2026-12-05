<?php $__env->startSection('title', 'Billing Details'); ?>

<?php $__env->startSection('content'); ?>

<?php
    $isDentist = session('clinic_user.role') === 'Dentist';

    $valueOfWork = (float) $record->value_of_work;
    $amountPaid = (float) $record->amount_paid;
    $balance = (float) $record->balance;

    if ($balance <= 0) {
        $paymentStatus = 'Fully Paid';
        $statusClass = 'paid';
    } elseif ($amountPaid > 0) {
        $paymentStatus = 'Partial';
        $statusClass = 'partial';
    } else {
        $paymentStatus = 'Unpaid';
        $statusClass = 'unpaid';
    }

    $serviceTotal = $serviceItems->sum('fee');
    $otherServices = round($valueOfWork - $serviceTotal, 2);
?>

<style>
    /* =========================================
       BILLING DETAILS
    ========================================= */

    .billing-details {
        width: 100%;
        color: #112250;
    }

    .billing-details * {
        box-sizing: border-box;
    }

    /* Page Header */

    .billing-details-header {
        margin-bottom: 18px;
    }

    .billing-details-header h1 {
        margin: 0 0 12px;
        color: #112250;
        font-size: 25px;
        font-weight: 750;
    }

    .billing-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #344D80;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
    }

    .billing-back:hover {
        color: #112250;
        text-decoration: underline;
    }

    /* Patient Information */

    .billing-patient {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 16px;
        padding: 19px 20px;
        border: 1px solid #E5E0D4;
        border-radius: 14px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(17, 34, 80, 0.05);
    }

    .billing-patient h2 {
        margin: 0 0 4px;
        color: #112250;
        font-size: 21px;
        font-weight: 750;
    }

    .billing-patient p {
        margin: 0;
        color: #77766F;
        font-size: 13px;
        line-height: 1.6;
    }

    /* Billing Summary */

    .billing-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .billing-summary-card {
        min-width: 0;
        padding: 18px 19px;
        border: 1px solid #E5E0D4;
        border-left: 4px solid #112250;
        border-radius: 13px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(17, 34, 80, 0.05);
    }

    .billing-summary-label {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        margin-bottom: 5px;
        color: #77766F;
        font-size: 13px;
    }

    .billing-summary-card strong {
        display: block;
        color: #112250;
        font-size: 27px;
        font-weight: 750;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    /* Payment Status */

    .billing-status {
        display: inline-flex;
        align-items: center;
        padding: 4px 9px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .billing-status.paid {
        background: #E5F3E9;
        color: #287344;
    }

    .billing-status.partial {
        background: #FFF1D9;
        color: #A56313;
    }

    .billing-status.unpaid {
        background: #FCE8E8;
        color: #B43B3B;
    }

    /* Panels */

    .billing-panel {
        margin-bottom: 18px;
        padding: 20px;
        border: 1px solid #E5E0D4;
        border-radius: 15px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(17, 34, 80, 0.05);
    }

    .billing-panel h2 {
        margin: 0;
        color: #112250;
        font-size: 16px;
        font-weight: 750;
    }

    /* Panel Header */

    .billing-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    /* Service Table */

    .billing-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .billing-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .billing-table th {
        padding: 13px 12px;
        border-bottom: 1px solid #E5E0D4;
        background: #F5F3ED;
        color: #52617D;
        font-size: 10px;
        font-weight: 600;
        text-align: left;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        white-space: nowrap;
    }

    .billing-table td {
        padding: 14px 12px;
        border-bottom: 1px solid #EEECE5;
        color: #34435F;
        vertical-align: middle;
    }

    .billing-table tbody tr:last-child td {
        border-bottom: none;
    }

    .billing-table .fee {
        white-space: nowrap;
    }

    .billing-table .total-row td {
        background: #EEE9D8;
        color: #112250;
        font-weight: 750;
    }

    .billing-table .empty-row td {
        padding: 22px 12px;
        color: #77766F;
        text-align: center;
    }

    /* Buttons */

    .billing-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 39px;
        padding: 0 15px;
        border: 1px solid #344D80;
        border-radius: 9px;
        background: #344D80;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .billing-btn:hover {
        border-color: #112250;
        background: #112250;
        color: #FFFFFF;
    }

    .billing-btn.light {
        min-height: 30px;
        padding: 0 11px;
        border-color: #344D80;
        background: #FFFFFF;
        color: #344D80;
        font-size: 11px;
    }

    .billing-btn.light:hover {
        background: #F0F2F7;
    }

    .billing-btn.danger {
        min-height: 30px;
        padding: 0 11px;
        border-color: #E5A3A3;
        background: #FFFFFF;
        color: #C34848;
        font-size: 11px;
    }

    .billing-btn.danger:hover {
        border-color: #C34848;
        background: #FCEEEE;
    }

    .billing-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .billing-actions form {
        display: inline-flex;
        margin: 0;
    }

    /* Fully Paid */

    .billing-fully-paid {
        display: inline-flex;
        align-items: center;
        padding: 9px 13px;
        border: 1px solid #CDE5D3;
        border-radius: 9px;
        background: #EAF5ED;
        color: #287344;
        font-size: 12px;
        font-weight: 650;
    }

    /* Responsive */

    @media (max-width: 850px) {
        .billing-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .billing-summary-card:last-child {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 600px) {
        .billing-details-header h1 {
            font-size: 22px;
        }

        .billing-patient {
            padding: 16px;
        }

        .billing-patient h2 {
            font-size: 18px;
        }

        .billing-summary {
            grid-template-columns: 1fr;
        }

        .billing-summary-card:last-child {
            grid-column: auto;
        }

        .billing-summary-card strong {
            font-size: 24px;
        }

        .billing-panel {
            padding: 15px;
        }

        .billing-panel-header {
            align-items: flex-start;
        }
    }
</style>

<div class="billing-details">

    <!-- Page Header -->
    <div class="billing-details-header">

        <h1>Billing Details</h1>

        <a
            href="<?php echo e(route('billing.index')); ?>"
            class="billing-back"
        >
            ← Back to Billing
        </a>

    </div>

    <!-- Patient Information -->
    <div class="billing-patient">

        <div>
            <h2><?php echo e($record->patient_name); ?></h2>

            <p>
                P<?php echo e(str_pad($record->patient_id, 3, '0', STR_PAD_LEFT)); ?>

                · <?php echo e($record->treatment_date); ?>

                · <?php echo e($record->services); ?>

            </p>
        </div>

    </div>

    <!-- Billing Summary -->
    <div class="billing-summary">

        <div class="billing-summary-card">

            <div class="billing-summary-label">
                Value of Work
            </div>

            <strong>
                ₱<?php echo e(number_format($valueOfWork, 2)); ?>

            </strong>

        </div>

        <div class="billing-summary-card">

            <div class="billing-summary-label">
                Amount Paid
            </div>

            <strong>
                ₱<?php echo e(number_format($amountPaid, 2)); ?>

            </strong>

        </div>

        <div class="billing-summary-card">

            <div class="billing-summary-label">
                Balance

                <span class="billing-status <?php echo e($statusClass); ?>">
                    <?php echo e($paymentStatus); ?>

                </span>
            </div>

            <strong>
                ₱<?php echo e(number_format($balance, 2)); ?>

            </strong>

        </div>

    </div>

    <!-- Service Breakdown -->
    <?php if($serviceItems->isNotEmpty()): ?>

        <div class="billing-panel">

            <div class="billing-panel-header">
                <h2>Service Breakdown</h2>
            </div>

            <div class="billing-table-wrap">

                <table class="billing-table">

                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Fee</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php $__currentLoopData = $serviceItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                            <tr>
                                <td><?php echo e($item->name); ?></td>

                                <td class="fee">
                                    ₱<?php echo e(number_format((float) $item->fee, 2)); ?>

                                </td>
                            </tr>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                        <?php if($otherServices > 0): ?>

                            <tr>
                                <td>Other services</td>

                                <td class="fee">
                                    ₱<?php echo e(number_format($otherServices, 2)); ?>

                                </td>
                            </tr>

                        <?php endif; ?>

                        <tr class="total-row">
                            <td>Total</td>

                            <td class="fee">
                                ₱<?php echo e(number_format($valueOfWork, 2)); ?>

                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    <?php endif; ?>

    <!-- Payment History -->
    <div class="billing-panel">

        <div class="billing-panel-header">

            <h2>Payment History</h2>

            <?php if($balance > 0): ?>

                <a
                    href="<?php echo e(route('billing.payment-form', $record->id)); ?>"
                    class="billing-btn"
                >
                    + Record Payment
                </a>

            <?php else: ?>

                <span class="billing-fully-paid">
                    ✓ Fully paid
                </span>

            <?php endif; ?>

        </div>

        <div class="billing-table-wrap">

            <table class="billing-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                        <tr>

                            <td>
                                <?php echo e($payment->payment_date); ?>

                            </td>

                            <td class="fee">
                                ₱<?php echo e(number_format((float) $payment->amount, 2)); ?>

                            </td>

                            <td>
                                <?php echo e($payment->method); ?>

                            </td>

                            <td>
                                <?php echo e($payment->notes ?: '—'); ?>

                            </td>

                            <td>

                                <div class="billing-actions">

                                    <a
                                        class="billing-btn light"
                                        href="<?php echo e(route('billing.payments.receipt', $payment->id)); ?>"
                                    >
                                        Receipt
                                    </a>

                                    <?php if($isDentist): ?>

                                        <form
                                            method="POST"
                                            action="<?php echo e(route('billing.payments.destroy', $payment->id)); ?>"
                                            onsubmit="return confirm('Delete this payment and recalculate the balance?')"
                                        >
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>

                                            <button
                                                type="submit"
                                                class="billing-btn danger"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                        <tr class="empty-row">
                            <td colspan="5">
                                No payments recorded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/billing/show.blade.php ENDPATH**/ ?>