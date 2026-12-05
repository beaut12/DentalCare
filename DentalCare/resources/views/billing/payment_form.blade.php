
@extends('layouts.app')

@section('title', 'Record Payment')

@section('content')

<style>
    .payment-page {
        max-width: 850px;
        margin: 0 auto;
    }

    .payment-header {
        margin-bottom: 25px;
    }

    .payment-header h1 {
        color: #172D5D;
        font-size: 26px;
        font-weight: 700;
        margin: 0 0 6px;
    }

    .payment-header p {
        color: #777;
        margin: 0;
        font-size: 14px;
    }

    .payment-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 28px;
        box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    }

    .payment-section-title {
        color: #172D5D;
        font-size: 17px;
        font-weight: 700;
        margin: 0 0 18px;
    }

    .payment-info {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 28px;
    }

    .info-box {
        background: #F1EDDF;
        border-radius: 9px;
        padding: 15px;
    }

    .info-label {
        display: block;
        color: #777;
        font-size: 12px;
        margin-bottom: 6px;
    }

    .info-value {
        color: #172D5D;
        font-size: 16px;
        font-weight: 700;
    }

    .balance-value {
        color: #b7791f;
    }

    .payment-form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 18px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-group label {
        color: #333;
        font-size: 13px;
        font-weight: 600;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #d5d9e0;
        border-radius: 7px;
        font-size: 14px;
        font-family: inherit;
        outline: none;
        box-sizing: border-box;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #172D5D;
        box-shadow: 0 0 0 2px rgba(23,45,93,0.08);
    }

    .form-group textarea {
        resize: vertical;
        min-height: 90px;
    }

    .field-error {
        color: #dc2626;
        font-size: 12px;
    }

    .payment-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #eee;
    }

    .payment-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 11px 22px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: none;
    }

    .cancel-btn {
        background: #f1f1f1;
        color: #444;
    }

    .save-btn {
        background: #172D5D;
        color: #fff;
    }

    .save-btn:hover {
        background: #263f78;
    }

    @media (max-width: 600px) {
        .payment-card {
            padding: 18px;
        }

        .payment-info,
        .payment-form-grid {
            grid-template-columns: 1fr;
        }

        .form-group.full-width {
            grid-column: auto;
        }
    }
</style>

<div class="payment-page">

    <div class="payment-header">
        <h1>Record Payment</h1>
        <p>Enter the payment details for this treatment.</p>
    </div>

    <div class="payment-card">

        <h2 class="payment-section-title">Billing Information</h2>

        <div class="payment-info">

            <div class="info-box">
                <span class="info-label">Patient Name</span>
                <span class="info-value">{{ $record->patient_name }}</span>
            </div>

            <div class="info-box">
                <span class="info-label">Treatment ID</span>
                <span class="info-value">#{{ $record->id }}</span>
            </div>

            <div class="info-box">
                <span class="info-label">Total Amount</span>
                <span class="info-value">
                    ₱{{ number_format((float) $record->value_of_work, 2) }}
                </span>
            </div>

            <div class="info-box">
                <span class="info-label">Remaining Balance</span>
                <span class="info-value balance-value">
                    ₱{{ number_format((float) $record->balance, 2) }}
                </span>
            </div>

        </div>

        <h2 class="payment-section-title">Payment Details</h2>

        <form
            action="{{ route('billing.payments.store', $record->id) }}"
            method="POST"
        >
            @csrf

            <div class="payment-form-grid">

                <div class="form-group">
                    <label for="payment_date">Payment Date</label>
                    <input
                        type="date"
                        id="payment_date"
                        name="payment_date"
                        value="{{ old('payment_date', date('Y-m-d')) }}"
                        required
                    >
                    @error('payment_date')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="amount">Payment Amount (₱)</label>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        step="0.01"
                        min="0.01"
                        max="{{ $record->balance }}"
                        value="{{ old('amount', number_format((float) $record->balance, 2, '.', '')) }}"
                        required
                    >
                    @error('amount')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group full-width">
                    <label for="method">Payment Method</label>
                    <select id="method" name="method" required>
                        <option value="">Select payment method</option>
                        @foreach(['Cash', 'GCash', 'Bank Transfer', 'Card', 'Other'] as $method)
                            <option
                                value="{{ $method }}"
                                {{ old('method') === $method ? 'selected' : '' }}
                            >
                                {{ $method }}
                            </option>
                        @endforeach
                    </select>
                    @error('method')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group full-width">
                    <label for="notes">Notes (Optional)</label>
                    <textarea
                        id="notes"
                        name="notes"
                        maxlength="200"
                        placeholder="Enter additional payment details..."
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>

            <div class="payment-actions">
                <a
                    href="{{ route('billing.show', $record->id) }}"
                    class="payment-btn cancel-btn"
                >
                    Cancel
                </a>

                <button type="submit" class="payment-btn save-btn">
                    Save Payment
                </button>
            </div>

        </form>

    </div>
</div>

@endsection
