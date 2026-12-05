<?php $__env->startSection('title', $archived ? 'Archived Patients' : 'Patients'); ?>

<?php $__env->startSection('content'); ?>

<style>
    /* PATIENTS PAGE */

    .patients-page {
        color: #112250;
        padding-bottom: 0 !important;
        margin-bottom: 0 !important;
    }

    .patients-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 22px;
    }

    .patients-header h1 {
        margin: 0;
        color: #112250;
        font-size: 30px;
        font-weight: 750;
    }

    .patients-header p {
        margin: 5px 0 0;
        color: #777467;
        font-size: 14px;
    }

    /* Search and Action Bar */

    .patients-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
    }

    .patients-search {
        display: flex;
        align-items: center;
        flex: 1;
        gap: 10px;
        min-width: 0;
    }

    .patients-search input {
        width: 100%;
        min-width: 0;
        height: 48px;
        padding: 0 16px;
        border: 1px solid #d8d8dc;
        border-radius: 12px;
        background: #fff;
        color: #112250;
        font-size: 14px;
        outline: none;
    }

    .patients-search input:focus {
        border-color: #3B507D;
        box-shadow: 0 0 0 3px rgba(59, 80, 125, .10);
    }

    .patients-page .px-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 19px;
        border: 1px solid #112250;
        border-radius: 11px;
        background: #112250;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: .2s ease;
    }

    .patients-page .px-btn:hover {
        background: #263d70;
        border-color: #263d70;
        color: #fff;
    }

    .patients-page .px-btn.outline {
        background: #fff;
        color: #112250;
    }

    .patients-page .px-btn.outline:hover {
        background: #f2f3f7;
    }

    .patients-page .px-btn.cream {
        background: #E7E2CE;
        border-color: #ded6bd;
        color: #112250;
    }

    .patients-page .px-btn.cream:hover {
        background: #dcd4ba;
    }

    .patients-page .px-btn.danger {
        background: #fff;
        border-color: #e5c5c2;
        color: #9b4540;
    }

    .patients-page .px-btn.danger:hover {
        background: #fbefee;
    }

    .patients-page .px-btn.small {
        min-height: 36px;
        padding: 0 14px;
        font-size: 13px;
    }

    .patients-page .px-btn svg {
        width: 17px;
        height: 17px;
        flex: none;
    }

    /* Patient List */

    .px-list {
        display: flex;
        flex-direction: column;
        gap: 13px;
        margin-bottom: 0 !important;
    }

    .px-row {
        display: flex;
        align-items: stretch;
        min-height: 106px;
        overflow: hidden;
        border: 1px solid #e9e8e5;
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 3px 14px rgba(17, 34, 80, .07);
        transition: .2s ease;
    }

    .px-row:hover {
        border-color: #c6ccda;
        box-shadow: 0 6px 19px rgba(17, 34, 80, .11);
        transform: translateY(-1px);
    }

    .px-id {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 145px;
        background: linear-gradient(135deg, #112250, #263d70);
        color: #E7E2CE;
        font-size: 27px;
        font-weight: 750;
        letter-spacing: .5px;
    }

    .px-main {
        display: flex;
        flex: 1;
        flex-direction: column;
        justify-content: center;
        gap: 9px;
        min-width: 0;
        padding: 17px 24px;
    }

    .px-name {
        overflow: hidden;
        color: #112250;
        font-size: 20px;
        font-weight: 750;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .px-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        color: #42485E;
        font-size: 14px;
    }

    .px-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .px-meta-divider {
        width: 1px;
        height: 20px;
        background: #d5d5d8;
    }

    .px-sex {
        display: inline-flex;
        align-items: center;
        padding: 5px 12px;
        border-radius: 20px;
        background: #eef0f4;
        color: #42485E;
        font-size: 12px;
        font-weight: 650;
    }

    .px-sex.male {
        background: #e4edf8;
        color: #2b4779;
    }

    .px-sex.female {
        background: #f7e7e6;
        color: #914c4b;
    }

    .px-contact {
        color: #42485E;
    }

    .px-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: none;
        gap: 9px;
        padding: 0 18px;
    }

    .px-actions form {
        margin: 0;
    }

    /* Empty State */

    .px-empty {
        padding: 45px 20px;
        border: 1px solid #e9e8e5;
        border-radius: 16px;
        background: #fff;
        color: #777467;
        text-align: center;
        box-shadow: 0 3px 14px rgba(17, 34, 80, .06);
    }

    .px-empty svg {
        width: 42px;
        height: 42px;
        margin-bottom: 10px;
        color: #8D9AB5;
    }

    .px-empty h3 {
        margin: 0 0 5px;
        color: #112250;
        font-size: 17px;
    }

    .px-empty p {
        margin: 0;
        font-size: 13px;
    }

    /* Pagination */

    .px-pager {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        width: 100%;
        margin-top: 22px;
        color: #42485E;
        font-size: 14px;
    }

    .px-pager-top {
        margin-top: -12px;
        margin-bottom: 20px;
    }

    .px-pager-bottom {
        margin-top: 10px !important;
        margin-bottom: 0 !important;
        padding-bottom: 0 !important;
    }

    .px-page-numbers {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 5px;
        width: 100%;
    }

    .px-page-numbers a,
    .px-page-numbers span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        min-height: 36px;
        padding: 0 10px;
        border: 1px solid #dedee3;
        border-radius: 9px;
        background: #fff;
        color: #112250;
        font-size: 13px;
        text-decoration: none;
    }

    .px-page-numbers span.active {
        border-color: #112250;
        background: #112250;
        color: #fff;
    }

    .px-page-numbers a:hover {
        background: #f0f1f5;
    }

    /* Add Patient Form */

    .px-add-panel {
        display: none;
        margin-top: 22px;
        padding: 24px;
        border: 1px solid #e6e5e1;
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 3px 14px rgba(17, 34, 80, .06);
    }

    .px-add-panel.show {
        display: block;
    }

    .px-add-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .px-add-heading h2 {
        margin: 0;
        color: #112250;
        font-size: 20px;
        font-weight: 700;
    }

    .px-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 17px;
    }

    .px-form-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .px-form-field.wide {
        grid-column: 1 / -1;
    }

    .px-form-field label {
        color: #42485E;
        font-size: 13px;
        font-weight: 650;
    }

    .px-form-field input,
    .px-form-field select {
        width: 100%;
        min-height: 43px;
        padding: 9px 12px;
        border: 1px solid #d9dbe1;
        border-radius: 9px;
        background: #fff;
        color: #112250;
        font-size: 14px;
    }

    .px-form-field input:focus,
    .px-form-field select:focus {
        border-color: #3B507D;
        outline: none;
        box-shadow: 0 0 0 3px rgba(59, 80, 125, .10);
    }

    .px-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        margin-top: 20px;
    }

    .px-error {
        margin-top: 5px;
        color: #a33d38;
        font-size: 12px;
    }

    /* Archive / Restore Confirmation Modal */

    .patient-confirm-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(17, 34, 80, .45);
    }

    .patient-confirm-overlay.show {
        display: flex;
    }

    .patient-confirm-box {
        width: 100%;
        max-width: 430px;
        padding: 28px 30px;
        border-radius: 14px;
        background: #fff;
        text-align: center;
        box-shadow: 0 10px 35px rgba(0, 0, 0, .18);
    }

    .patient-confirm-box h2 {
        margin: 0 0 12px;
        color: #112250;
        font-size: 21px;
        font-weight: 750;
    }

    .patient-confirm-box p {
        margin: 0 0 18px;
        color: #626778;
        font-size: 14px;
        line-height: 1.6;
    }

    .patient-confirm-name {
        margin-bottom: 23px;
        color: #112250;
        font-size: 15px;
        font-weight: 700;
    }

    .patient-confirm-actions {
        display: flex;
        justify-content: center;
        gap: 10px;
    }

    .patient-confirm-actions button {
        min-width: 115px;
        min-height: 40px;
        padding: 0 18px;
        border: none;
        border-radius: 8px;
        color: #fff;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
        transition: background .2s ease;
    }

    .patient-confirm-cancel {
        background: #e9e9ec;
        color: #42485E !important;
    }

    .patient-confirm-archive {
        background: #c83e3e;
    }

    .patient-confirm-archive:hover {
        background: #aa3030;
    }

    .patient-confirm-restore {
        background: #263d70;
    }

    .patient-confirm-restore:hover {
        background: #112250;
    }

    /* Responsive */

    @media (max-width: 900px) {
        .patients-toolbar {
            flex-wrap: wrap;
        }

        .patients-search {
            flex-basis: 100%;
        }

        .px-id {
            flex-basis: 110px;
            font-size: 23px;
        }

        .px-main {
            padding: 15px;
        }

        .px-actions {
            flex-wrap: wrap;
            padding: 12px;
        }
    }

    @media (max-width: 650px) {
        .patients-header {
            align-items: flex-start;
        }

        .patients-header h1 {
            font-size: 25px;
        }

        .patients-toolbar {
            align-items: stretch;
        }

        .patients-search {
            flex-wrap: wrap;
        }

        .patients-search .px-btn {
            flex: 1;
        }

        .patients-toolbar > .px-btn {
            flex: 1;
        }

        .px-row {
            flex-direction: column;
        }

        .px-id {
            flex-basis: auto;
            min-height: 55px;
            font-size: 21px;
        }

        .px-main {
            padding: 15px 17px 8px;
        }

        .px-name {
            font-size: 18px;
        }

        .px-actions {
            justify-content: flex-start;
            padding: 8px 17px 16px;
        }

        .px-form-grid {
            grid-template-columns: 1fr;
        }

        .px-form-field.wide {
            grid-column: auto;
        }

        .px-pager {
            justify-content: flex-end;
        }

        .patient-confirm-box {
            padding: 25px 20px;
        }
    }
</style>

<div class="patients-page">

    <!-- Page Heading -->
    <div class="patients-header">
        <div>
            <h1><?php echo e($archived ? 'Archived Patients' : 'Patients'); ?></h1>
        </div>
    </div>

    <!-- Search and Actions -->
    <div class="patients-toolbar">

        <form
            method="GET"
            action="<?php echo e(route('patients.index')); ?>"
            class="patients-search"
        >

            <?php if($archived): ?>
                <input type="hidden" name="archived" value="1">
            <?php endif; ?>

            <input
                type="text"
                name="q"
                value="<?php echo e($search); ?>"
                placeholder="Search by name, ID, or contact number..."
            >

            <button type="submit" class="px-btn">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                >
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-4-4"/>
                </svg>
                Search
            </button>

        </form>

        <?php if($archived): ?>

            <a href="<?php echo e(route('patients.index')); ?>" class="px-btn outline">
                Active Patients
            </a>

        <?php else: ?>

            <a
                href="<?php echo e(route('patients.index', ['archived' => 1])); ?>"
                class="px-btn outline"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <rect x="3" y="4" width="18" height="5" rx="1"/>
                    <path d="M5 9v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9"/>
                    <path d="M10 13h4"/>
                </svg>
                Archived
            </a>

            <a href="<?php echo e(route('patients.create')); ?>" class="px-btn">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                >
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Add Patient
            </a>

        <?php endif; ?>

    </div>

    <!-- Top Pagination -->
    <?php if($patients->hasPages()): ?>
        <div class="px-pager px-pager-top">

            <nav class="px-page-numbers" aria-label="Patient pagination">

                <?php for($page = 1; $page <= $patients->lastPage(); $page++): ?>

                    <?php if($page === $patients->currentPage()): ?>

                        <span class="active" aria-current="page">
                            <?php echo e($page); ?>

                        </span>

                    <?php else: ?>

                        <a href="<?php echo e($patients->appends(request()->except('page'))->url($page)); ?>">
                            <?php echo e($page); ?>

                        </a>

                    <?php endif; ?>

                <?php endfor; ?>

            </nav>

        </div>
    <?php endif; ?>

    <!-- Patient List -->
    <?php if($patients->count()): ?>

        <div class="px-list">

            <?php $__currentLoopData = $patients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $patient): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                <?php
                    $sexValue = strtolower(trim((string) $patient->sex));

                    $sexClass = in_array($sexValue, ['male', 'female'], true)
                        ? $sexValue
                        : '';

                    $age = $patient->birthday
                        ? \Carbon\Carbon::parse($patient->birthday)->age
                        : null;
                ?>

                <div class="px-row">

                    <!-- Patient ID -->
                    <div class="px-id">
                        P<?php echo e(str_pad($patient->id, 3, '0', STR_PAD_LEFT)); ?>

                    </div>

                    <!-- Patient Information -->
                    <div class="px-main">

                        <div class="px-name">
                            <?php echo e($patient->name); ?>

                        </div>

                        <div class="px-meta">

                            <?php if($patient->sex): ?>
                                <span class="px-sex <?php echo e($sexClass); ?>">
                                    <?php echo e($patient->sex); ?>

                                </span>

                                <span class="px-meta-divider"></span>
                            <?php endif; ?>

                            <span class="px-meta-item">
                                <?php echo e($age !== null ? $age . ' years old' : 'Age not set'); ?>

                            </span>

                            <?php if($patient->contact): ?>

                                <span class="px-meta-divider"></span>

                                <span class="px-meta-item px-contact">
                                    <svg
                                        viewBox="0 0 24 24"
                                        width="16"
                                        height="16"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    >
                                        <path d="M22 16.9v3a2 2 0 0 1-2.2 2
                                            19.8 19.8 0 0 1-8.6-3.1
                                            19.4 19.4 0 0 1-6-6
                                            19.8 19.8 0 0 1-3.1-8.7
                                            A2 2 0 0 1 4.1 2h3
                                            a2 2 0 0 1 2 1.7
                                            c.1 1 .4 2 .7 2.9
                                            a2 2 0 0 1-.5 2.1L8 9.9
                                            a16 16 0 0 0 6 6l1.2-1.3
                                            a2 2 0 0 1 2.1-.5
                                            c.9.3 1.9.6 2.9.7
                                            a2 2 0 0 1 1.8 2.1z"
                                        />
                                    </svg>

                                    <?php echo e($patient->contact); ?>

                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                    <!-- Patient Actions -->
                    <div class="px-actions">

                        <a
                            href="<?php echo e(route('patients.show', $patient)); ?>"
                            class="px-btn outline small"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            View
                        </a>

                        <?php if($archived): ?>

                            <?php if(session('clinic_user.role') === 'Dentist'): ?>

                                <!-- Restore Patient Form -->
                                <form
                                    method="POST"
                                    action="<?php echo e(route('patients.restore', $patient)); ?>"
                                    class="patient-confirm-form"
                                    data-action="restore"
                                    data-patient="<?php echo e($patient->name); ?>"
                                >
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>

                                    <button
                                        type="submit"
                                        class="px-btn cream small"
                                    >
                                        Restore
                                    </button>
                                </form>

                            <?php endif; ?>

                        <?php else: ?>

                            <?php if(session('clinic_user.role') === 'Dentist'): ?>

                                <!-- Archive Patient Form -->
                                <form
                                    method="POST"
                                    action="<?php echo e(route('patients.archive', $patient)); ?>"
                                    class="patient-confirm-form"
                                    data-action="archive"
                                    data-patient="<?php echo e($patient->name); ?>"
                                >
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>

                                    <button
                                        type="submit"
                                        class="px-btn cream small"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <rect x="3" y="4" width="18" height="5" rx="1"/>
                                            <path d="M5 9v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9"/>
                                            <path d="M10 13h4"/>
                                        </svg>
                                        Archive
                                    </button>
                                </form>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        </div>

    <?php else: ?>

        <!-- Empty State -->
        <div class="px-empty">

            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <circle cx="9" cy="8" r="4"/>
                <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
                <path d="M19 8v6M16 11h6"/>
            </svg>

            <h3>
                <?php echo e($archived ? 'No archived patients' : 'No patients found'); ?>

            </h3>

            <p>
                <?php echo e($archived
                    ? 'There are currently no archived patient records.'
                    : 'Try another search or add a new patient.'); ?>

            </p>

        </div>

    <?php endif; ?>

    <!-- Bottom Pagination -->
    <?php if($patients->hasPages()): ?>
        <div class="px-pager px-pager-bottom">

            <nav class="px-page-numbers" aria-label="Patient pagination">

                <?php for($page = 1; $page <= $patients->lastPage(); $page++): ?>

                    <?php if($page === $patients->currentPage()): ?>

                        <span class="active" aria-current="page">
                            <?php echo e($page); ?>

                        </span>

                    <?php else: ?>

                        <a href="<?php echo e($patients->appends(request()->except('page'))->url($page)); ?>">
                            <?php echo e($page); ?>

                        </a>

                    <?php endif; ?>

                <?php endfor; ?>

            </nav>

        </div>
    <?php endif; ?>

    <!-- Archive / Restore Confirmation Modal -->
    <div
        class="patient-confirm-overlay"
        id="patientConfirmModal"
        aria-hidden="true"
    >
        <div
            class="patient-confirm-box"
            role="dialog"
            aria-modal="true"
            aria-labelledby="patientConfirmTitle"
            aria-describedby="patientConfirmMessage"
        >

            <h2 id="patientConfirmTitle">Confirm Action</h2>

            <p id="patientConfirmMessage"></p>

            <div
                class="patient-confirm-name"
                id="patientConfirmName"
            ></div>

            <div class="patient-confirm-actions">

                <button
                    type="button"
                    class="patient-confirm-cancel"
                    id="patientConfirmCancel"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="patient-confirm-archive"
                    id="patientConfirmProceed"
                >
                    Confirm
                </button>

            </div>

        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const modal = document.getElementById('patientConfirmModal');
        const title = document.getElementById('patientConfirmTitle');
        const message = document.getElementById('patientConfirmMessage');
        const patientName = document.getElementById('patientConfirmName');

        const cancelButton = document.getElementById('patientConfirmCancel');
        const proceedButton = document.getElementById('patientConfirmProceed');

        let selectedForm = null;

        const confirmationMessages = {
            archive: {
                title: 'Archive patient?',
                message: 'This patient and all of their records will be hidden from the active system. You can restore them later.',
                button: 'Archive',
                buttonClass: 'patient-confirm-archive'
            },

            restore: {
                title: 'Restore patient?',
                message: 'This patient and their records will become available in the active patient list again.',
                button: 'Restore',
                buttonClass: 'patient-confirm-restore'
            }
        };

        function closeModal() {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
            selectedForm = null;
        }

        document.querySelectorAll('.patient-confirm-form').forEach(function (form) {

            form.addEventListener('submit', function (event) {
                event.preventDefault();

                const action = form.dataset.action;
                const patient = form.dataset.patient;
                const settings = confirmationMessages[action];

                if (!settings) {
                    return;
                }

                selectedForm = form;

                title.textContent = settings.title;
                message.textContent = settings.message;
                patientName.textContent = patient;

                proceedButton.textContent = settings.button;

                proceedButton.classList.remove(
                    'patient-confirm-archive',
                    'patient-confirm-restore'
                );

                proceedButton.classList.add(settings.buttonClass);

                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');

                cancelButton.focus();
            });

        });

        cancelButton.addEventListener('click', function () {
            closeModal();
        });

        proceedButton.addEventListener('click', function () {

            if (selectedForm) {
                const formToSubmit = selectedForm;

                selectedForm = null;
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');

                formToSubmit.submit();
            }

        });

        modal.addEventListener('click', function (event) {

            if (event.target === modal) {
                closeModal();
            }

        });

        document.addEventListener('keydown', function (event) {

            if (event.key === 'Escape' && modal.classList.contains('show')) {
                closeModal();
            }

        });

    });
</script>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/patients/index.blade.php ENDPATH**/ ?>