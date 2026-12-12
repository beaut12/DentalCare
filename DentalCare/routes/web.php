<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ClinicalRecordController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\FaceController;

Route::get('/', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/face', [FaceController::class, 'show'])->name('face.show');
Route::post('/face/enroll', [FaceController::class, 'enroll'])->name('face.enroll');
Route::post('/face/verify', [FaceController::class, 'verify'])->name('face.verify');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('clinic.auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/patients', [PatientController::class, 'index'])
    ->name('patients.index');

    // Add Patient Form
    Route::get('/patients/create', [PatientController::class, 'create'])
    ->name('patients.create');

    Route::post('/patients', [PatientController::class, 'store'])
    ->name('patients.store');

    Route::get('/patients/{patient}', [PatientController::class, 'show'])
    ->name('patients.show');
    
    Route::get('/patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::get('/clinical-records', [ClinicalRecordController::class, 'index'])->name('clinical-records.index');
    Route::get('/clinical-records/{patientId}', [ClinicalRecordController::class, 'show'])->name('clinical-records.show');
    Route::get('/patients/{patient}/records/create/{type}', [ClinicalRecordController::class, 'create'])->name('records.create');
    Route::post('/patients/{patient}/records/{type}', [ClinicalRecordController::class, 'store'])->name('records.store');
    Route::get('/records/{type}/{record}/view', [ClinicalRecordController::class, 'view'])->name('records.view');
    Route::get('/records/{type}/{record}/edit', [ClinicalRecordController::class, 'edit'])->name('records.edit');
    Route::put('/records/{type}/{record}', [ClinicalRecordController::class, 'update'])->name('records.update');
    Route::delete('/records/{type}/{record}', [ClinicalRecordController::class, 'destroy'])->name('records.destroy');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

    Route::middleware('dentist.only')->group(function () {
        Route::post('/services', [ServiceController::class, 'update'])->name('services.update');
        Route::patch('/patients/{patient}/archive', [PatientController::class, 'archive'])->name('patients.archive');
        Route::patch('/patients/{patient}/restore', [PatientController::class, 'restore'])->name('patients.restore');
        Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');
        Route::get('/face-enrollments', [FaceController::class, 'admin'])->name('face.admin');
        Route::delete('/face-enrollments/{userId}', [FaceController::class, 'reset'])->name('face.reset');
    });
    
    Route::get('/billing', [BillingController::class, 'index'])
        ->name('billing.index');

    Route::get('/billing/{treatment}/pay', [BillingController::class, 'paymentForm'])
        ->name('billing.payment-form');

    Route::get('/billing/{treatment}', [BillingController::class, 'show'])
        ->name('billing.show');

    Route::post('/billing/{treatment}/payments', [BillingController::class, 'storePayment'])
        ->name('billing.payments.store');

    Route::delete('/payments/{payment}', [BillingController::class, 'destroyPayment'])
        ->name('billing.payments.destroy');

    Route::get('/payments/{payment}/receipt', [BillingController::class, 'receipt'])
        ->name('billing.payments.receipt');


    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});
