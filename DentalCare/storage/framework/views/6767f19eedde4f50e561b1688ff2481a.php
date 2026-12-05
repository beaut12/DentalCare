
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?php echo $__env->yieldContent('title', 'Mendoza Dental Clinic'); ?>
    </title>

    <link rel="stylesheet" href="<?php echo e(asset('assets/style.css')); ?>">

    <style>
        /* ===== Sidebar Logout ===== */

        .sidebar-logout-form {
            width: 100%;
            margin-top: auto;
            padding: 10px 12px 12px;
            border-top: none;
            box-sizing: border-box;
        }

        .sidebar-logout {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-height: 44px;
            padding: 7px 10px;
            margin: 0;
            border: none;
            border-radius: 9px;
            background: transparent;
            color: #E0E3EC;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            text-align: left;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .sidebar-logout .ic {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.07);
        }

        .sidebar-logout .ic svg {
            width: 18px;
            height: 18px;
        }

        .sidebar-logout:hover {
            background: rgba(196, 91, 85, 0.20);
            color: #FFFFFF;
        }

        .sidebar-logout:hover .ic {
            background: rgba(196, 91, 85, 0.35);
        }

        .sidebar-logout:focus-visible {
            outline: 2px solid #E0A09A;
            outline-offset: 2px;
        }
    </style>
</head>

<body>

    <?php
        $navigationItems = [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'active' => request()->routeIs('dashboard'),
                'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
            ],
            [
                'label' => 'Patients',
                'route' => 'patients.index',
                'active' => request()->routeIs('patients.*'),
                'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            ],
            [
                'label' => 'Clinical Records',
                'route' => 'clinical-records.index',
                'active' => request()->routeIs('clinical-records.*'),
                'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            ],
        ];
    ?>

    <aside>

        <!-- Sidebar Brand -->
        <div class="brand">

            <a
                class="logo"
                href="<?php echo e(route('dashboard')); ?>"
                title="Go to Dashboard"
            >
                <img
                    class="full"
                    src="<?php echo e(asset('assets/logo.png')); ?>"
                    alt="Mendoza Dental Clinic"
                >

                <img
                    class="mini"
                    src="<?php echo e(asset('assets/logo-icon.png')); ?>"
                    alt="Mendoza Dental Clinic"
                >
            </a>

            <button
                type="button"
                class="tg tgl"
                title="Toggle sidebar"
                aria-label="Toggle sidebar"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                >
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>

        </div>


        <!-- Sidebar Navigation -->
        <nav>

            <div class="nl">Main</div>

            <?php $__currentLoopData = $navigationItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a
                    href="<?php echo e(route($item['route'])); ?>"
                    title="<?php echo e($item['label']); ?>"
                    class="<?php echo e($item['active'] ? 'on' : ''); ?>"
                >
                    <span class="ic">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <?php echo $item['icon']; ?>

                        </svg>
                    </span>

                    <span class="tx">
                        <?php echo e($item['label']); ?>

                    </span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


            <!-- Management -->
            <div class="nl">Management</div>

            <a
                href="<?php echo e(route('services.index')); ?>"
                title="Services"
            >
                <span class="ic">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                </span>

                <span class="tx">Services</span>
            </a>


            <a
                href="<?php echo e(route('billing.index')); ?>"
                title="Billing"
            >
                <span class="ic">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="1" y="4" width="22" height="16" rx="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                </span>

                <span class="tx">Billing</span>
            </a>


            <a
                href="<?php echo e(route('reports.index')); ?>"
                title="Reports"
            >
                <span class="ic">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <line x1="18" y1="20" x2="18" y2="10"/>
                        <line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                </span>

                <span class="tx">Reports</span>
            </a>


            <!-- System -->
            <div class="nl">System</div>

            <a
                href="<?php echo e(route('activity-logs.index')); ?>"
                title="Activity Logs"
            >
                <span class="ic">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                        <path d="M3 3v5h5"/>
                        <path d="M12 7v5l3.5 2"/>
                    </svg>
                </span>

                <span class="tx">Activity Logs</span>
            </a>

        </nav>


        <!-- Sidebar Logout -->
        <form
            method="POST"
            action="<?php echo e(route('logout')); ?>"
            class="sidebar-logout-form"
        >
            <?php echo csrf_field(); ?>

            <button
                type="submit"
                class="sidebar-logout"
                title="Logout"
            >
                <span class="ic">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </span>

                <span class="tx">Logout</span>
            </button>
        </form>

    </aside>


    <!-- Mobile Sidebar Overlay -->
    <div class="overlay"></div>


    <!-- Main Content -->
    <main>

        <!-- Topbar -->
        <div class="top">

            <button
                type="button"
                class="tg tgl mob"
                aria-label="Toggle sidebar"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                >
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>


            <span class="clinic">
                Mendoza Dental Clinic
            </span>


            <!-- Logged-in User -->
            <span class="user">

                <span class="av">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                        <path d="M12 16v4M10 18h4"/>
                    </svg>
                </span>

                <span>
                    <b>
                        <?php echo e(session('clinic_user.full_name', 'User')); ?>

                    </b>

                    <small>
                        <?php echo e(session('clinic_user.role', 'Staff')); ?>

                    </small>
                </span>

            </span>

        </div>


        <!-- Success Message -->
        <?php if(session('success')): ?>
            <div class="flash">
                <?php echo e(session('success')); ?>

            </div>
        <?php endif; ?>


        <!-- Page Content -->
        <?php echo $__env->yieldContent('content'); ?>

    </main>


    <!-- JavaScript -->
    <script src="<?php echo e(asset('assets/app.js')); ?>"></script>

    <?php echo $__env->yieldPushContent('scripts'); ?>

</body>
</html>
<?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/layouts/app.blade.php ENDPATH**/ ?>