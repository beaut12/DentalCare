@extends('layouts.app')

@section('title', $patient->exists ? 'Edit Patient' : 'Add Patient')

@section('content')

@php
    $birthdayValue = old(
        'birthday',
        $patient->birthday
            ? \Carbon\Carbon::parse($patient->birthday)->format('Y-m-d')
            : ''
    );

    $registeredValue = old(
        'created_at',
        $patient->created_at
            ? $patient->created_at->format('Y-m-d')
            : ''
    );
@endphp

<style>
    .patient-form-page,
    .patient-form-page * {
        box-sizing: border-box;
    }

    .patient-form-page {
        width: 100%;
        color: #112250;
    }

    /* Page Header */

    .patient-form-header {
        margin-bottom: 14px;
    }

    .patient-form-header h1 {
        margin: 0;
        color: #112250;
        font-size: 25px;
        font-weight: 700;
    }

    /* Back Link */

    .patient-form-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 14px;
        color: #263F78;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
    }

    .patient-form-back:hover {
        color: #112250;
        text-decoration: underline;
    }

    /* Form Card */

    .patient-form-card {
        width: 100%;
        padding: 26px 24px 20px;
        border: 1px solid #E5E0D4;
        border-radius: 16px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(17, 34, 80, 0.07);
    }

    /* Form Grid */

    .patient-form-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 17px 16px;
    }

    .patient-field {
        min-width: 0;
    }

    .patient-field.span-two {
        grid-column: span 2;
    }

    .patient-field label {
        display: block;
        margin-bottom: 7px;
        color: #112250;
        font-size: 13px;
        font-weight: 600;
    }

    .patient-field label .required {
        color: #C94B4B;
    }

    .patient-field input {
        display: block;
        width: 100%;
        height: 43px;
        padding: 0 12px;
        border: 1px solid #DED8C8;
        border-radius: 9px;
        outline: none;
        background: #FFFFFF;
        color: #1C2540;
        font-family: inherit;
        font-size: 14px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .patient-field input:focus {
        border-color: #344D80;
        box-shadow: 0 0 0 3px rgba(52, 77, 128, 0.10);
    }

    .patient-field input::placeholder {
        color: #A5A39C;
    }

    .patient-field select {
    display: block;
    width: 100%;
    height: 43px;
    padding: 0 12px;
    border: 1px solid #DED8C8;
    border-radius: 9px;
    outline: none;
    background: #FFFFFF;
    color: #1C2540;
    font-family: inherit;
    font-size: 14px;
    cursor: pointer;
    }

    .patient-field select:focus {
        border-color: #344D80;
        box-shadow: 0 0 0 3px rgba(52, 77, 128, 0.10);
    }

    .patient-field select.is-invalid {
        border-color: #C94B4B;
    }

    /* Helper Text */

    .patient-field .helper-text {
        display: block;
        margin-top: 6px;
        color: #77766F;
        font-size: 12px;
        line-height: 1.4;
    }

    /* Validation Errors */

    .patient-field input.is-invalid {
        border-color: #C94B4B;
    }

    .patient-field .error-text {
        display: block;
        margin-top: 5px;
        color: #C94B4B;
        font-size: 12px;
    }

    /* Form Actions */

    .patient-form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        margin-top: 30px;
        padding-top: 18px;
        border-top: 1px solid #EEEAE0;
    }

    .patient-form-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 86px;
        height: 43px;
        padding: 0 20px;
        border: 1px solid;
        border-radius: 9px;
        font-family: inherit;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.2s ease;
    }

    .patient-form-btn.cancel {
        border-color: #344D80;
        background: #FFFFFF;
        color: #263F78;
    }

    .patient-form-btn.cancel:hover {
        background: #F3F4F7;
    }

    .patient-form-btn.save {
        border-color: #344D80;
        background: #344D80;
        color: #FFFFFF;
    }

    .patient-form-btn.save:hover {
        border-color: #112250;
        background: #112250;
    }

    /* Responsive */

    @media (max-width: 900px) {
        .patient-form-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .patient-field.span-two {
            grid-column: span 2;
        }
    }

    @media (max-width: 600px) {
        .patient-form-card {
            padding: 20px 16px;
        }

        .patient-form-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .patient-field.span-two {
            grid-column: auto;
        }

        .patient-form-actions {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .patient-form-btn {
            width: 100%;
        }
    }
</style>


<div class="patient-form-page">

    <!-- Page Header -->
    <div class="patient-form-header">
        <h1>{{ $patient->exists ? 'Edit Patient' : 'Add Patient' }}</h1>
    </div>


    <!-- Back Link -->
    @if($patient->exists)
        <a
            href="{{ route('patients.show', $patient) }}"
             class="patient-form-back"
        >
            ← Back
        </a>
    @else
        <a
            href="{{ route('patients.index') }}"
            class="patient-form-back"
    >
        ← Back to Patients
    </a>
    @endif


    <!-- Patient Form -->
    <div class="patient-form-card">

    <form
        method="POST"
        action="{{ $patient->exists
            ? route('patients.update', $patient)
            : route('patients.store') }}"
    >

        @csrf

        @if($patient->exists)
            @method('PUT')
        @endif


            <div class="patient-form-grid">

                <!-- Full Name -->
                <div class="patient-field span-two">

                    <label for="name">
                        Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $patient->name) }}"
                        placeholder="Enter patient's full name"
                        maxlength="120"
                        required
                        class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                    >

                    @error('name')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Birthday -->
                <div class="patient-field">

                    <label for="birthday">
                        Birthday <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        id="birthday"
                        name="birthday"
                        value="{{ $birthdayValue }}"
                        required
                        class="{{ $errors->has('birthday') ? 'is-invalid' : '' }}"
                    >

                    @error('birthday')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Sex -->
                <div class="patient-field">

                    <label for="sex">
                        Sex <span class="required">*</span>
                    </label>

                    <select
                        id="sex"
                        name="sex"
                        required
                        class="{{ $errors->has('sex') ? 'is-invalid' : '' }}"
                    >
                        <option value="">Select Sex</option>

                        <option value="Female"
                            {{ old('sex', $patient->sex) === 'Female' ? 'selected' : '' }}>
                            Female
                        </option>

                        <option value="Male"
                            {{ old('sex', $patient->sex) === 'Male' ? 'selected' : '' }}>
                            Male
                        </option>
                    </select>

                    @error('sex')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Civil Status -->
                <div class="patient-field">

                    <label for="civil_status">
                        Civil Status <span class="required">*</span>
                    </label>

                    <select
                        id="civil_status"
                        name="civil_status"
                        required
                        class="{{ $errors->has('civil_status') ? 'is-invalid' : '' }}"
                    >
                        <option value="">Select Civil Status</option>

                        @foreach(['Single', 'Married', 'Widowed', 'Separated'] as $status)
                            <option value="{{ $status }}"
                                {{ old('civil_status', $patient->civil_status) === $status ? 'selected' : '' }}>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>

                    @error('civil_status')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>

                <!-- Occupation -->
                <div class="patient-field">

                    <label for="occupation">
                        Occupation <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="occupation"
                        name="occupation"
                        value="{{ old('occupation', $patient->occupation) }}"
                        placeholder="Enter occupation"
                        maxlength="80"
                        required
                        class="{{ $errors->has('occupation') ? 'is-invalid' : '' }}"
                    >

                    @error('occupation')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Address -->
                <div class="patient-field span-two">

                    <label for="address">
                        Address <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="address"
                        name="address"
                        value="{{ old('address', $patient->address) }}"
                        placeholder="Enter complete address"
                        maxlength="200"
                        required
                        class="{{ $errors->has('address') ? 'is-invalid' : '' }}"
                    >

                    <small class="helper-text">
                        Use this format so the location report counts the patient correctly.
                    </small>

                    @error('address')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Contact Number -->
                <div class="patient-field">

                    <label for="contact">
                        Contact No. <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="contact"
                        name="contact"
                        value="{{ old('contact', $patient->contact) }}"
                        placeholder="Enter contact number"
                        maxlength="30"
                        required
                        class="{{ $errors->has('contact') ? 'is-invalid' : '' }}"
                    >

                    @error('contact')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Referred By -->
                <div class="patient-field">

                    <label for="referred_by">
                        Referred By
                        <span style="font-weight: 400; color: #77766F;">
                            (optional)
                        </span>
                    </label>

                    <input
                        type="text"
                        id="referred_by"
                        name="referred_by"
                        value="{{ old('referred_by', $patient->referred_by) }}"
                        placeholder="Enter referral source"
                        maxlength="100"
                        class="{{ $errors->has('referred_by') ? 'is-invalid' : '' }}"
                    >

                    @error('referred_by')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>


                <!-- Date Registered -->
                <div class="patient-field">

                    <label for="created_at">
                        Date Registered <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        id="created_at"
                        name="created_at"
                        value="{{ $registeredValue }}"
                        required
                        class="{{ $errors->has('created_at') ? 'is-invalid' : '' }}"
                    >

                    <small class="helper-text">
                        The date the patient first came to the clinic.
                    </small>

                    @error('created_at')
                        <span class="error-text">{{ $message }}</span>
                    @enderror

                </div>

            </div>


            <div class="patient-form-actions">

    @if($patient->exists)
        <a
            href="{{ route('patients.show', $patient) }}"
            class="patient-form-btn cancel"
        >
            Cancel
        </a>
    @else
        <a
            href="{{ route('patients.index') }}"
            class="patient-form-btn cancel"
        >
            Cancel
        </a>
    @endif

    <button
        type="submit"
        class="patient-form-btn save"
    >
        Save
    </button>

</div>

</form>

    </div>

</div>

@endsection
