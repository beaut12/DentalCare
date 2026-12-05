

<?php $__env->startSection('title', 'Clinical Records'); ?>

<?php $__env->startSection('content'); ?>

<?php
    $totalPatients = $patients->total();
?>

<div class="clinical-list">

    <!-- Page Header -->
    <div class="clinical-heading">
        <div>
            <h1>Clinical Records</h1>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="clinical-toolbar">
        <form action="<?php echo e(route('clinical-records.index')); ?>" method="GET" class="clinical-search">

            <div class="search-input-wrap">
                <span class="search-icon">
                    <i class="fas fa-search"></i>
                </span>

                <input
                    type="text"
                    name="q"
                    value="<?php echo e($search); ?>"
                    placeholder="Search patient by name, ID, or contact number..."
                >
            </div>

            <button type="submit" class="search-button">
                <i class="fas fa-search"></i>
                Search
            </button>

            <?php if($search !== ''): ?>
                <a href="<?php echo e(route('clinical-records.index')); ?>" class="clear-button">
                    Clear
                </a>
            <?php endif; ?>

        </form>
    </div>

    <!-- Top Pagination -->
    <?php if($patients->hasPages()): ?>
        <div class="clinical-top-pagination">

            <?php $__currentLoopData = $patients->getUrlRange(1, $patients->lastPage()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a
                    href="<?php echo e($url); ?>"
                    class="page-number <?php echo e($patients->currentPage() == $page ? 'active' : ''); ?>"
                    aria-label="Go to page <?php echo e($page); ?>"
                    <?php if($patients->currentPage() == $page): ?> aria-current="page" <?php endif; ?>
                >
                    <?php echo e($page); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        </div>
    <?php endif; ?>

    <!-- Patient Cards -->
    <?php if($patients->count()): ?>

        <div class="clinical-grid">

            <?php $__currentLoopData = $patients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $patient): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                <?php
                    $nameParts = preg_split('/\s+/', trim($patient->name));

                    $initials = strtoupper(
                        mb_substr($nameParts[0] ?? '', 0, 1) .
                        (count($nameParts) > 1
                            ? mb_substr(end($nameParts), 0, 1)
                            : '')
                    );

                    $age = $patient->birthday
                        ? \Carbon\Carbon::parse($patient->birthday)->age
                        : null;

                    $recordCount =
                        ($patient->medical_histories_count ?? 0) +
                        ($patient->examinations_count ?? 0) +
                        ($patient->treatments_count ?? 0);

                    $latestDates = collect([
                        $patient->latest_history_date,
                        $patient->latest_exam_date,
                        $patient->latest_treatment_date,
                    ])->filter();

                    $latestDate = $latestDates->isNotEmpty()
                        ? \Carbon\Carbon::parse($latestDates->max())->format('M d, Y')
                        : '—';

                    $patientCode = 'P' . str_pad(
                        $patient->id,
                        3,
                        '0',
                        STR_PAD_LEFT
                    );
                ?>

                <div class="clinical-card">

                    <!-- Patient Information -->
                    <div class="clinical-card-top">

                        <div class="clinical-avatar">
                            <?php echo e($initials ?: 'P'); ?>

                        </div>

                        <div class="clinical-patient-info">

                            <h3><?php echo e($patient->name); ?></h3>

                            <p>
                                <?php echo e($patientCode); ?>


                                <?php if($age !== null): ?>
                                    <span>·</span>
                                    <?php echo e($age); ?>

                                <?php endif; ?>

                                <?php if($patient->sex): ?>
                                    <span>·</span>
                                    <?php echo e($patient->sex); ?>

                                <?php endif; ?>
                            </p>

                        </div>

                    </div>

                    <!-- Record Summary -->
                    <div class="clinical-card-stats">

                        <div class="clinical-stat">
                            <span>Records</span>
                            <strong><?php echo e($recordCount); ?></strong>
                        </div>

                        <div class="clinical-stat date-stat">
                            <span>Last Record</span>
                            <strong><?php echo e($latestDate); ?></strong>
                        </div>

                    </div>

                    <!-- Open Records -->
                    <a
                        href="<?php echo e(route('clinical-records.show', [
                            'patientId' => $patient->id
                        ])); ?>"
                        class="clinical-open-button"
                    >
                        Open Records
                    </a>

                </div>

            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        </div>

    <?php else: ?>

        <!-- Empty State -->
        <div class="clinical-empty">

            <div class="empty-icon">
                <i class="fas fa-folder-open"></i>
            </div>

            <h3>No patients found</h3>

            <p>
                <?php if($search !== ''): ?>
                    No patients matched your search.
                <?php else: ?>
                    There are currently no active patients.
                <?php endif; ?>
            </p>

            <?php if($search !== ''): ?>
                <a href="<?php echo e(route('clinical-records.index')); ?>">
                    Clear Search
                </a>
            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<style>

/* =========================================
   CLINICAL RECORDS - PATIENT LIST
   Matching Original DentalCare Layout
========================================= */

.clinical-list {
    margin-left: -28px;
    margin-top: 6px;
    width: calc(100% + 50px);
    padding: 0 30px 24px;
    color: #112250;
    box-sizing: border-box;
}

/* Page Heading */

.clinical-heading {
    margin-bottom: 12px;
}

.clinical-heading h1 {
    margin: 0;
    color: #112250;
    font-size: 25px;
    font-weight: 750;
    line-height: 1.3;
}

/* Search */

.clinical-toolbar {
    margin-bottom: 5px;
}

.clinical-search {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
}

.search-input-wrap {
    display: flex;
    align-items: center;
    flex: 1;
    min-width: 240px;
    height: 43px;
    padding: 0 13px;
    background: #fff;
    border: 1px solid #DED8C8;
    border-radius: 10px;
    box-shadow: none;
    box-sizing: border-box;
}

.search-icon {
    margin-right: 10px;
    color: #3B507D;
    font-size: 15px;
}

.search-input-wrap input {
    width: 100%;
    height: 100%;
    border: none;
    outline: none;
    background: transparent;
    color: #112250;
    font-size: 13px;
}

.search-input-wrap input::placeholder {
    color: #999;
}

.search-input-wrap:focus-within {
    border-color: #3B507D;
}

.search-button {
    height: 43px;
    padding: 0 21px;
    border: 1px solid #112250;
    border-radius: 9px;
    background: #3B507D;
    color: #fff;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    transition: .2s ease;
    white-space: nowrap;
}

.search-button i {
    display: none;
}

.search-button:hover {
    background: #1B3170;
}

.clear-button {
    color: #3B507D;
    font-size: 13px;
    text-decoration: none;
}

.clear-button:hover {
    text-decoration: underline;
}

/* Top Pagination */

.clinical-top-pagination {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 5px;
    margin: 0 0 10px;
}

.clinical-top-pagination .page-number {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 31px;
    padding: 0;
    border: 1px solid #E1E5ED;
    border-radius: 6px;
    background: #fff;
    color: #112250;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: .2s ease;
}

.clinical-top-pagination .page-number.active {
    background: #3B507D;
    border-color: #3B507D;
    color: #fff;
}

.clinical-top-pagination .page-number:hover {
    background: #E7E2CE;
    border-color: #D5CEB8;
}

/* Patient Grid */

.clinical-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 22px;
}

/* Patient Card */

.clinical-card {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
    padding: 25px 24px;
    background: #fff;
    border: 1px solid transparent;
    border-radius: 20px;
    box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
    box-sizing: border-box;
    transition: border-color .18s ease, box-shadow .18s ease;
}

.clinical-card:hover {
    border-color: #3B507D;
    box-shadow: 0 6px 20px rgba(17, 34, 80, .12);
}

/* Patient Details */

.clinical-card-top {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.clinical-avatar {
    display: flex;
    flex: 0 0 59px;
    align-items: center;
    justify-content: center;
    width: 59px;
    height: 59px;
    border-radius: 50%;
    background: #E7E2CE;
    color: #112250;
    font-size: 18px;
    font-weight: 750;
}

.clinical-patient-info {
    min-width: 0;
}

.clinical-patient-info h3 {
    margin: 0;
    color: #112250;
    font-size: 15px;
    font-weight: 750;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.clinical-patient-info p {
    margin: 4px 0 0;
    color: #3B507D;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.5;
}

.clinical-patient-info p span {
    margin: 0 3px;
}

/* Record Statistics */

.clinical-card-stats {
    display: grid;
    grid-template-columns: 1fr 1.4fr;
    gap: 11px;
}

.clinical-stat {
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
    min-height: 77px;
    padding: 10px 12px;
    border-radius: 14px;
    background: #F5F4F0;
    text-align: left;
    box-sizing: border-box;
}

.clinical-stat span {
    display: block;
    color: #5E5A4F;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.clinical-stat strong {
    display: block;
    margin-top: 5px;
    color: #112250;
    font-size: 22px;
    font-weight: 750;
}

.clinical-stat.date-stat strong {
    margin-top: 7px;
    color: #1C2540;
    font-size: 15px;
    font-weight: 650;
    white-space: nowrap;
}

/* Open Records Button */

.clinical-open-button {
    display: block;
    padding: 12px 10px;
    border: 1px solid #112250;
    border-radius: 10px;
    background: #112250;
    color: #fff;
    font-size: 13px;
    font-weight: 650;
    text-align: center;
    text-decoration: none;
    transition: .2s ease;
}

.clinical-open-button:hover {
    background: #1B3170;
    border-color: #1B3170;
    color: #fff;
}

/* Empty State */

.clinical-empty {
    padding: 45px 20px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 3px 14px rgba(17, 34, 80, .08);
    color: #6E6A5F;
    text-align: center;
}

.empty-icon {
    margin-bottom: 12px;
    color: #3B507D;
    font-size: 32px;
}

.clinical-empty h3 {
    margin: 0 0 7px;
    color: #112250;
    font-size: 17px;
}

.clinical-empty p {
    margin: 0 0 12px;
    font-size: 13px;
}

.clinical-empty a {
    color: #3B507D;
    font-size: 13px;
    font-weight: 650;
    text-decoration: none;
}

/* Responsive Design */

@media (max-width: 1200px) {

    .clinical-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 600px) {

    .clinical-list {
        margin: 0;
        width: 100%;
        padding: 16px;
    }

    .clinical-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .clinical-card {
        padding: 18px;
    }

    .clinical-search {
        align-items: stretch;
    }

    .search-input-wrap {
        flex-basis: 100%;
        min-width: 100%;
    }

    .search-button {
        flex: 1;
    }

}

</style>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/clinical-records/index.blade.php ENDPATH**/ ?>