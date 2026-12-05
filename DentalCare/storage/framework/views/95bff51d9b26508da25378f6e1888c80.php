<?php $__env->startSection('title', 'Patient Profile'); ?>

<?php $__env->startSection('content'); ?>

<?php
    // Patient initials
    $nameParts = preg_split('/\s+/', trim($patient->name));

    $initials = strtoupper(
        mb_substr($nameParts[0] ?? '', 0, 1) .
        (count($nameParts) > 1
            ? mb_substr(end($nameParts), 0, 1)
            : '')
    );

    // Patient age
    $age = $patient->birthday
        ? \Carbon\Carbon::parse($patient->birthday)->age
        : null;

    // Patient birthday
    $birthdayText = $patient->birthday
        ? \Carbon\Carbon::parse($patient->birthday)->format('F j, Y')
        : '—';

    // Clinical record counts
    $historyCount = $patient->medicalHistories->count();
    $examinationCount = $patient->examinations->count();
    $treatmentCount = $patient->treatments->count();

    $recordCount = $historyCount + $examinationCount + $treatmentCount;

    // Latest date among all clinical records
    $lastRecordDate = collect([
        $patient->medicalHistories->max('record_date'),
        $patient->examinations->max('exam_date'),
        $patient->treatments->max('treatment_date'),
    ])
        ->filter()
        ->max();

    $lastRecordText = $lastRecordDate
        ? \Carbon\Carbon::parse($lastRecordDate)->format('M d, Y')
        : '—';

    // Archived patient status
    $isArchived = (bool) $patient->archived;

    // Personal information
    $infoTiles = [
        [
            'label' => 'Birthday',
            'value' => $birthdayText,
            'wide' => false,
        ],
        [
            'label' => 'Sex',
            'value' => $patient->sex ?: '—',
            'wide' => false,
        ],
        [
            'label' => 'Civil Status',
            'value' => $patient->civil_status ?: '—',
            'wide' => false,
        ],
        [
            'label' => 'Occupation',
            'value' => $patient->occupation ?: '—',
            'wide' => false,
        ],
        [
            'label' => 'Contact',
            'value' => $patient->contact ?: '—',
            'wide' => false,
        ],
        [
            'label' => 'Referred By',
            'value' => $patient->referred_by ?: '—',
            'wide' => false,
        ],
        [
            'label' => 'Address',
            'value' => $patient->address ?: '—',
            'wide' => true,
        ],
    ];
?>

<style>
    /* ========================================
       PATIENT PROFILE
       Based on original DentalCare patient_view.php
    ======================================== */

    .pv,
    .pv * {
        box-sizing: border-box;
    }

    .pv {
        width: 100%;
        color: #112250;
    }

    /* Page Header */

    .pv-header {
        margin-bottom: 0;
    }

    .pv-header h1 {
        margin: 0;
        color: #112250;
        font-size: 24px;
        font-weight: 700;
    }

    /* Back Button */

    .pv-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0 0 18px;
        padding: 7px 16px 7px 12px;
        border: 1px solid #E3DECE;
        border-radius: 999px;
        background: #FFFFFF;
        color: #112250;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.2s ease;
    }

    .pv-back:hover {
        background: #ECE8D8;
    }

    /* Patient Banner */

    .pv-hero {
        overflow: hidden;
        margin-bottom: 20px;
        border-radius: 20px;
        box-shadow: 0 6px 22px rgba(17, 34, 80, 0.14);
    }

    .pv-band {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 22px;
        padding: 30px 32px;
        background: linear-gradient(
            135deg,
            #112250,
            #1E3166 60%,
            #27407F
        );
    }

    /* Patient Avatar */

    .pv-avatar {
        display: flex;
        flex: none;
        align-items: center;
        justify-content: center;
        width: 84px;
        height: 84px;
        border: 4px solid rgba(255, 255, 255, 0.25);
        border-radius: 50%;
        background: #E7E2CE;
        color: #112250;
        font-size: 30px;
        font-weight: 700;
    }

    /* Patient Name and Details */

    .pv-who {
        flex: 1;
        min-width: 260px;
    }

    .pv-who h2 {
        margin: 0;
        color: #FFFFFF;
        font-size: 28px;
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }

    .pv-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }

    .pv-chip {
        padding: 5px 14px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.14);
        color: #F3EFE0;
        font-size: 13px;
        font-weight: 600;
    }

    .pv-chip.warn {
        background: #F3ECD6;
        color: #7A5E1E;
    }

    /* Patient Action Buttons */

    .pv-btns {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pv-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 22px;
        border: 1px solid;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.2s ease;
        white-space: nowrap;
    }

    .pv-btn.ghost {
        border-color: rgba(255, 255, 255, 0.45);
        background: transparent;
        color: #FFFFFF;
    }

    .pv-btn.ghost:hover {
        background: rgba(255, 255, 255, 0.12);
    }

    .pv-btn.cream {
        border-color: #E7E2CE;
        background: #E7E2CE;
        color: #112250;
    }

    .pv-btn.cream:hover {
        background: #F3EFE0;
    }

    /* Main Content Grid */

    .pv-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        align-items: start;
        gap: 20px;
    }

    /* White Cards */

    .pv-card {
        min-width: 0;
        padding: 26px;
        border-radius: 18px;
        background: #FFFFFF;
        box-shadow: 0 3px 14px rgba(17, 34, 80, 0.08);
    }

    .pv-card h3 {
        margin: 0 0 4px;
        color: #112250;
        font-size: 18px;
        font-weight: 700;
    }

    .pv-sub {
        margin: 0 0 18px;
        color: #5E5A4F;
        font-size: 13px;
    }

    /* Personal Information Tiles */

    .pv-tiles {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .pv-tile {
        display: flex;
        align-items: center;
        min-width: 0;
        padding: 14px 16px;
        border-radius: 14px;
        background: #F5F4F0;
    }

    .pv-tile.wide {
        grid-column: span 2;
    }

    .pv-tile small {
        display: block;
        color: #5E5A4F;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .pv-tile b {
        display: block;
        margin-top: 3px;
        color: #1C2540;
        font-size: 16px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    /* Clinical Summary */

    .pv-stats {
        display: grid;
        grid-template-columns: 1fr 1.4fr;
        gap: 12px;
        margin-bottom: 16px;
    }

    .pv-stats > div {
        min-width: 0;
        padding: 14px 16px;
        border-radius: 14px;
        background: #F5F4F0;
    }

    .pv-stats span {
        display: block;
        color: #5E5A4F;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .pv-stats b {
        display: block;
        margin-top: 6px;
        color: #112250;
        font-size: 26px;
    }

    .pv-stats .date b {
        margin-top: 11px;
        color: #1C2540;
        font-size: 16px;
    }

    /* Responsive Layout */

    @media (max-width: 900px) {
        .pv-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .pv-band {
            padding: 22px 20px;
        }

        .pv-who {
            min-width: 100%;
        }

        .pv-who h2 {
            font-size: 23px;
        }

        .pv-btns {
            width: 100%;
        }

        .pv-btn {
            flex: 1;
        }

        .pv-tiles {
            grid-template-columns: 1fr;
        }

        .pv-tile.wide {
            grid-column: auto;
        }

        .pv-card {
            padding: 20px;
        }
    }
</style>


<div class="pv">

    <!-- Page Heading -->
    <div class="pv-header">
        <h1>Patient Profile</h1>
    </div>


    <!-- Back to Patients -->
    <a
        class="pv-back"
        href="<?php echo e(route('patients.index', $isArchived ? ['archived' => 1] : [])); ?>"
    >
        ← Back to Patients
    </a>


    <!-- Patient Banner -->
    <div class="pv-hero">

        <div class="pv-band">

            <!-- Patient Initials -->
            <div class="pv-avatar">
                <?php echo e($initials); ?>

            </div>


            <!-- Patient Information -->
            <div class="pv-who">

                <h2>
                    <?php echo e($patient->name); ?>

                </h2>

                <div class="pv-chips">

                    <span class="pv-chip">
                        P<?php echo e(str_pad($patient->id, 3, '0', STR_PAD_LEFT)); ?>

                    </span>

                    <?php if($age !== null): ?>
                        <span class="pv-chip">
                            <?php echo e($age); ?> years old
                        </span>
                    <?php endif; ?>

                    <?php if(trim((string) $patient->sex) !== ''): ?>
                        <span class="pv-chip">
                            <?php echo e($patient->sex); ?>

                        </span>
                    <?php endif; ?>

                    <?php if($isArchived): ?>
                        <span class="pv-chip warn">
                            Archived
                        </span>
                    <?php endif; ?>

                </div>

            </div>


            <!-- Patient Actions -->
            <?php if(!$isArchived): ?>
                <div class="pv-btns">

                    <a
                        class="pv-btn ghost"
                        href="<?php echo e(route('patients.edit', $patient)); ?>"
                    >
                        Edit
                    </a>

                    <a
                        class="pv-btn cream"
                        href="<?php echo e(route('clinical-records.show', $patient->id)); ?>"
                    >
                        Open Clinical Records
                    </a>

                </div>
            <?php endif; ?>

        </div>

    </div>


    <!-- Patient Details and Clinical Summary -->
    <div class="pv-grid">

        <!-- Personal Information -->
        <section class="pv-card">

            <h3>Personal Information</h3>

            <p class="pv-sub">
                Basic details and contact information
            </p>


            <div class="pv-tiles">

                <?php $__currentLoopData = $infoTiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tile): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                    <div class="pv-tile <?php echo e($tile['wide'] ? 'wide' : ''); ?>">

                        <div>

                            <small>
                                <?php echo e($tile['label']); ?>

                            </small>

                            <b>
                                <?php echo e($tile['value']); ?>

                            </b>

                        </div>

                    </div>

                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            </div>

        </section>


        <!-- Clinical Summary -->
        <section class="pv-card">

            <h3>Clinical Summary</h3>

            <p class="pv-sub">
                Records on file for this patient
            </p>


            <div class="pv-stats">

                <div>

                    <span>Records</span>

                    <b>
                        <?php echo e($recordCount); ?>

                    </b>

                </div>


                <div class="date">

                    <span>Last Record</span>

                    <b>
                        <?php echo e($lastRecordText); ?>

                    </b>

                </div>

            </div>

        </section>

    </div>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/patients/show.blade.php ENDPATH**/ ?>