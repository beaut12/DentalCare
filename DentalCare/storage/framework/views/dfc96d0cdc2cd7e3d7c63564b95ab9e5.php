<?php $__env->startSection('title', 'Payment Receipt'); ?>

<?php $__env->startSection('content'); ?>

<?php
    $receiptNumber = 'PR-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT);

    $formatLongDate = function ($date) {
        return $date
            ? \Carbon\Carbon::parse($date)->format('F j, Y')
            : '—';
    };

    $printedBy = session('clinic_user.full_name', 'Clinic Staff');

    $paymentBalance = (float) $balanceAfter;
    $isFullyPaid = $paymentBalance <= 0;
?>

<style>
    /* PAYMENT RECEIPT */

    .receipt-page {
        width: 100%;
        color: #112250;
    }

    .receipt-page * {
        box-sizing: border-box;
    }

    /* Page Header */

    .receipt-page-header {
        margin-bottom: 12px;
    }

    .receipt-page-header h1 {
        margin: 0 0 12px;
        color: #112250;
        font-size: 25px;
        font-weight: 750;
    }

    .receipt-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #344D80;
        font-size: 13px;
        text-decoration: none;
    }

    .receipt-back:hover {
        color: #112250;
        text-decoration: underline;
    }

    /* Print Button */

    .receipt-actions {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 12px;
    }

    .receipt-print-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 39px;
        padding: 0 16px;
        border: 1px solid #344D80;
        border-radius: 8px;
        background: #FFFFFF;
        color: #344D80;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .receipt-print-btn:hover {
        background: #344D80;
        color: #FFFFFF;
    }

    /* Receipt Paper */

    .receipt-paper {
        width: 100%;
        max-width: 680px;
        margin: 0 auto 25px;
        padding: 30px 32px;
        border: 1px solid #E5E0D4;
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 4px 15px rgba(17, 34, 80, 0.07);
    }

    /* Receipt Heading */

    .receipt-head {
        margin-bottom: 19px;
        text-align: center;
    }

    .receipt-head h2 {
        margin: 0 0 3px;
        color: #112250;
        font-size: 20px;
        font-weight: 750;
    }

    .receipt-phone {
        color: #77766F;
        font-size: 12px;
    }

    .receipt-head h3 {
        margin: 14px 0 0;
        color: #112250;
        font-size: 13px;
        font-weight: 750;
        letter-spacing: 1px;
        text-transform: uppercase;
    }

    /* Receipt Information */

    .receipt-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px 22px;
        margin-bottom: 19px;
    }

    .receipt-meta-item {
        min-width: 0;
    }

    .receipt-meta-item.wide {
        grid-column: 1 / -1;
    }

    .receipt-meta-item small {
        display: block;
        margin-bottom: 3px;
        color: #77766F;
        font-size: 11px;
    }

    .receipt-meta-item strong {
        display: block;
        color: #112250;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    /* Receipt Summary */

    .receipt-summary {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
        font-size: 12px;
    }

    .receipt-summary td {
        padding: 8px 0;
        border-bottom: 1px solid #E5E0D4;
        color: #26344F;
        vertical-align: top;
    }

    .receipt-summary td:last-child {
        text-align: right;
        overflow-wrap: anywhere;
    }

    .receipt-summary .amount-received td:last-child {
        color: #112250;
        font-size: 17px;
        font-weight: 750;
    }

    .receipt-summary .balance-row td {
        border-bottom: 2px solid #112250;
        color: #112250;
        font-weight: 750;
    }

    /* Signature Lines */

    .receipt-signatures {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 35px;
        margin: 43px 0 15px;
    }

    .receipt-signature {
        color: #77766F;
        font-size: 10px;
        text-align: center;
    }

    .receipt-signature-line {
        display: block;
        margin-bottom: 5px;
        border-top: 1px solid #333333;
    }

    /* Receipt Note */

    .receipt-note {
        margin: 0;
        color: #77766F;
        font-size: 10px;
        line-height: 1.6;
    }

    /* Responsive */

    @media (max-width: 600px) {
        .receipt-page-header h1 {
            font-size: 22px;
        }

        .receipt-paper {
            padding: 23px 18px;
        }

        .receipt-meta {
            gap: 12px;
        }

        .receipt-head h2 {
            font-size: 18px;
        }

        .receipt-signatures {
            gap: 18px;
        }
    }

    /* PRINT */

    @media print {

        @page {
            size: auto;
            margin: 12mm;
        }

        html,
        body {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #FFFFFF !important;
            color: #112250 !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        aside,
        .top,
        .overlay,
        .receipt-page-header,
        .receipt-actions,
        .flash {
            display: none !important;
        }

        main {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .receipt-page {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .receipt-paper {
            width: 100% !important;
            max-width: 680px !important;
            margin: 0 auto !important;
            padding: 0 !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: #FFFFFF !important;
        }

        .receipt-head,
        .receipt-meta,
        .receipt-summary,
        .receipt-signatures,
        .receipt-note {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .receipt-summary td {
            border-bottom: 1px solid #D5DDEB !important;
        }

        .receipt-summary .balance-row td {
            border-bottom: 2px solid #112250 !important;
        }

        .receipt-signatures {
            margin-top: 48px;
        }
    }
</style>

<div class="receipt-page">

    <!-- Page Header -->
    <div class="receipt-page-header">

        <h1>Payment Receipt</h1>

        <a
            href="<?php echo e(route('billing.show', $receipt->treatment_id)); ?>"
            class="receipt-back"
        >
            ← Back to Billing Details
        </a>

    </div>

    <!-- Print Button -->
    <div class="receipt-actions">

        <button
            type="button"
            class="receipt-print-btn"
            onclick="window.print()"
        >
            Print / Save as PDF
        </button>

    </div>

    <!-- Receipt Paper -->
    <div class="receipt-paper">

        <!-- Clinic Heading -->
        <div class="receipt-head">

            <h2>Mendoza Dental Clinic</h2>

            <div class="receipt-phone">
                0955-159-0031
            </div>

            <h3>Acknowledgment of Payment</h3>

        </div>

        <!-- Receipt Information -->
        <div class="receipt-meta">

            <div class="receipt-meta-item">

                <small>Receipt No.</small>

                <strong><?php echo e($receiptNumber); ?></strong>

            </div>

            <div class="receipt-meta-item">

                <small>Date of Payment</small>

                <strong>
                    <?php echo e($formatLongDate($receipt->payment_date)); ?>

                </strong>

            </div>

            <div class="receipt-meta-item">

                <small>Patient</small>

                <strong>
                    P<?php echo e(str_pad($receipt->patient_id, 3, '0', STR_PAD_LEFT)); ?>

                    · <?php echo e($receipt->patient_name); ?>

                </strong>

            </div>

            <div class="receipt-meta-item">

                <small>Treatment</small>

                <strong>
                    <?php echo e($formatLongDate($receipt->treatment_date)); ?>


                    <?php if($receipt->tooth_no): ?>
                        · Tooth <?php echo e($receipt->tooth_no); ?>

                    <?php endif; ?>
                </strong>

            </div>

            <div class="receipt-meta-item wide">

                <small>Services Rendered</small>

                <strong>
                    <?php echo e($receipt->services ?: '—'); ?>

                </strong>

            </div>

        </div>

        <!-- Payment Summary -->
        <table class="receipt-summary">

            <tbody>

                <tr class="amount-received">

                    <td>Amount Received</td>

                    <td>
                        ₱<?php echo e(number_format((float) $receipt->amount, 2)); ?>

                    </td>

                </tr>

                <tr>

                    <td>Payment Method</td>

                    <td>
                        <?php echo e($receipt->method); ?>

                    </td>

                </tr>

                <?php if(trim((string) $receipt->notes) !== ''): ?>

                    <tr>

                        <td>Notes</td>

                        <td>
                            <?php echo e($receipt->notes); ?>

                        </td>

                    </tr>

                <?php endif; ?>

                <tr>

                    <td>Value of Work</td>

                    <td>
                        ₱<?php echo e(number_format((float) $receipt->value_of_work, 2)); ?>

                    </td>

                </tr>

                <tr class="balance-row">

                    <td>Balance After This Payment</td>

                    <td>
                        ₱<?php echo e(number_format($paymentBalance, 2)); ?>


                        <?php if($isFullyPaid): ?>
                            · Fully paid
                        <?php endif; ?>
                    </td>

                </tr>

            </tbody>

        </table>

        <!-- Signatures -->
        <div class="receipt-signatures">

            <div class="receipt-signature">

                <span class="receipt-signature-line"></span>

                Received by (Dentist / Clinic Staff)

            </div>

            <div class="receipt-signature">

                <span class="receipt-signature-line"></span>

                Patient's signature

            </div>

        </div>

        <!-- Receipt Disclaimer -->
        <p class="receipt-note">

            This acknowledgment confirms a payment recorded in the
            DentalCare system. It is for documentation and monitoring only
            and is not an official receipt.

            Printed <?php echo e(now()->format('F j, Y g:i A')); ?>

            by <?php echo e($printedBy); ?>.

        </p>

    </div>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/billing/receipt.blade.php ENDPATH**/ ?>