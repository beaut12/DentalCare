<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>

<style>
    .dx {
        --navy: #112250;
        --blue: #3B507D;
        --sand: #BEB7A7;
        --cream: #E7E2CE;
        --muted: #777467;
        --line: #EEEADC;
        --text: #1C2540;

        color: var(--text);
    }

    .dx * {
        box-sizing: border-box;
    }

    /* PAGE HEADER */

    .dx-header {
        margin-bottom: 20px;
    }

    .dx-header h1 {
        margin: 0 0 5px;
        color: var(--navy);
        font-size: 25px;
        font-weight: 750;
    }

    .dx-header p {
        margin: 0;
        color: var(--muted);
        font-size: 14px;
    }

    /* GENERAL GRID */

    .dx-grid {
        display: grid;
        gap: 17px;
        margin-bottom: 17px;
    }

    .dx-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .dx-charts {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    /* CARDS */

    .dx-card {
        min-width: 0;
        padding: 21px;
        background: #FFFFFF;
        border: 1px solid rgba(238, 234, 220, .75);
        border-radius: 19px;
        box-shadow: 0 4px 16px rgba(17, 34, 80, .06);
    }

    /* STAT CARDS */

    .dx-stat {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        min-height: 120px;
    }

    .dx-stat-label {
        display: block;
        color: var(--muted);
        font-size: 11px;
        font-weight: 750;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .dx-stat-value {
        display: block;
        margin: 8px 0 4px;
        color: var(--navy);
        font-size: 29px;
        font-weight: 800;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }

    .dx-stat small {
        color: var(--muted);
        font-size: 12px;
    }

    .dx-stat-icon {
        display: flex;
        flex: none;
        align-items: center;
        justify-content: center;
        width: 43px;
        height: 43px;
        border-radius: 13px;
    }

    .dx-stat-icon svg {
        width: 22px;
        height: 22px;
    }

    .dx-icon-patients {
        color: var(--navy);
        background: var(--cream);
    }

    .dx-icon-balance {
        color: #A33D37;
        background: #F6E8E6;
    }

    .dx-icon-collected {
        color: var(--blue);
        background: #DDE6F3;
    }

    /* CHART HEADINGS */

    .dx-chart-heading {
        margin-bottom: 16px;
    }

    .dx-chart-heading h3 {
        margin: 0;
        color: var(--navy);
        font-size: 17px;
        font-weight: 750;
    }

    .dx-chart-heading p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 12px;
    }

    /* CHART CONTAINERS */

    .dx-chart-area {
        position: relative;
        width: 100%;
        height: 270px;
    }

    .dx-chart-area canvas {
        max-width: 100%;
    }

    /* PATIENT LOCATIONS */

    .dx-location-layout {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 18px;
        min-height: 270px;
    }

    .dx-location-chart {
        position: relative;
        flex: 1 1 55%;
        min-width: 0;
        height: 245px;
    }

    .dx-location-chart canvas {
        width: 100% !important;
        height: 100% !important;
    }

    .dx-location-legend {
        flex: 1 1 45%;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 11px;
    }

    .dx-location-item {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
        font-size: 12px;
        color: #42485E;
    }

    .dx-location-color {
        flex: none;
        width: 11px;
        height: 11px;
        border-radius: 3px;
    }

    .dx-location-name {
        flex: 1;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .dx-location-total {
        flex: none;
        color: var(--navy);
        font-weight: 750;
    }

    /* MOST AVAILED SERVICES */

    .dx-service-chart {
        position: relative;
        width: 100%;
        height: 270px;
    }

    .dx-service-chart canvas {
        width: 100% !important;
        height: 100% !important;
    }

    /* EMPTY STATE */

    .dx-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 230px;
        color: var(--muted);
        font-size: 13px;
        text-align: center;
    }

    /* RESPONSIVE */

    @media (max-width: 1050px) {
        .dx-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dx-charts {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 650px) {
        .dx-stats {
            grid-template-columns: 1fr;
        }

        .dx-card {
            padding: 17px;
        }

        .dx-stat-value {
            font-size: 25px;
        }

        .dx-location-layout {
            flex-direction: column;
        }

        .dx-location-chart {
            flex: none;
            width: 100%;
            max-width: 300px;
        }

        .dx-location-legend {
            width: 100%;
        }

        .dx-chart-area,
        .dx-service-chart {
            height: 250px;
        }
    }
</style>

<div class="dx">

    <!-- PAGE HEADER -->
    <div class="dx-header">
        <h1>Dashboard</h1>
        <p><?php echo e(now()->format('l, F j, Y')); ?></p>
    </div>


    <!-- TOP STATISTICS -->
    <div class="dx-grid dx-stats">

        <!-- TOTAL PATIENTS -->
        <div class="dx-card dx-stat">
            <div>
                <span class="dx-stat-label">Total Patients</span>

                <strong class="dx-stat-value">
                    <?php echo e(number_format($patientCount)); ?>

                </strong>

                <small>All registered patients</small>
            </div>

            <span class="dx-stat-icon dx-icon-patients">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </span>
        </div>


        <!-- OUTSTANDING BALANCE -->
        <div class="dx-card dx-stat">
            <div>
                <span class="dx-stat-label">Outstanding Balance</span>

                <strong class="dx-stat-value">
                    ₱<?php echo e(number_format($balance, 2)); ?>

                </strong>

                <small>Remaining treatment balances</small>
            </div>

            <span class="dx-stat-icon dx-icon-balance">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M12 7v5l3 2"/>
                </svg>
            </span>
        </div>


        <!-- COLLECTED TODAY -->
        <div class="dx-card dx-stat">
            <div>
                <span class="dx-stat-label">Collected Today</span>

                <strong class="dx-stat-value">
                    ₱<?php echo e(number_format($paymentsToday, 2)); ?>

                </strong>

                <small>Payments received today</small>
            </div>

            <span class="dx-stat-icon dx-icon-collected">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                    <path d="M2 10h20"/>
                </svg>
            </span>
        </div>

    </div>


    <!-- MIDDLE CHARTS -->
    <div class="dx-grid dx-charts">

        <!-- BILLED VS COLLECTED -->
        <section class="dx-card">

            <div class="dx-chart-heading">
                <h3>Billed vs Collected</h3>
                <p>Treatment value vs payments received · last 6 months</p>
            </div>

            <div class="dx-chart-area">
                <canvas id="billedChart"></canvas>
            </div>

        </section>


        <!-- NEW PATIENTS PER MONTH -->
        <section class="dx-card">

            <div class="dx-chart-heading">
                <h3>New Patients Per Month</h3>
                <p>Newly registered patients · last 6 months</p>
            </div>

            <div class="dx-chart-area">
                <canvas id="newPatientsChart"></canvas>
            </div>

        </section>

    </div>


    <!-- BOTTOM CHARTS -->
    <div class="dx-grid dx-charts">

        <!-- PATIENT LOCATIONS -->
        <section class="dx-card">

            <div class="dx-chart-heading">
                <h3>Patient Locations</h3>
                <p>Grouped from the address field</p>
            </div>

            <?php if($patientLocations->isNotEmpty()): ?>

                <div class="dx-location-layout">

                    <div class="dx-location-chart">
                        <canvas id="patientLocationChart"></canvas>
                    </div>

                    <div class="dx-location-legend" id="locationLegend"></div>

                </div>

            <?php else: ?>

                <div class="dx-empty">
                    No patient location records available.
                </div>

            <?php endif; ?>

        </section>


        <!-- MOST AVAILED SERVICES -->
        <section class="dx-card">

            <div class="dx-chart-heading">
                <h3>Most Availed Services</h3>
                <p>Based on treatment service records</p>
            </div>

            <?php if($serviceRows->isNotEmpty()): ?>

                <div class="dx-service-chart">
                    <canvas id="mostAvailedServicesChart"></canvas>
                </div>

            <?php else: ?>

                <div class="dx-empty">
                    No dental service records available.
                </div>

            <?php endif; ?>

        </section>

    </div>

</div>

<?php $__env->stopSection(); ?>


<?php $__env->startPush('scripts'); ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // CHART DATA
    const monthLabels = <?php echo json_encode($monthLabels, 15, 512) ?>;

    const billedValues = <?php echo json_encode($billedValues, 15, 512) ?>;

    const collectedValues = <?php echo json_encode($collectedValues, 15, 512) ?>;

    const newPatientValues = <?php echo json_encode($newPatientValues, 15, 512) ?>;

    const locationLabels = <?php echo json_encode(
        $patientLocations->pluck('address')->values()
    , 15, 512) ?>;

    const locationValues = <?php echo json_encode(
        $patientLocations->pluck('total')->values()
    , 15, 512) ?>;

    const serviceLabels = <?php echo json_encode(
        $serviceRows->pluck('name')->values()
    , 15, 512) ?>;

    const serviceValues = <?php echo json_encode(
        $serviceRows->pluck('total')->values()
    , 15, 512) ?>;

    const patientCount = <?php echo json_encode($patientCount, 15, 512) ?>;


    // COLORS
    const navy = '#112250';
    const blue = '#3B507D';
    const sand = '#BEB7A7';
    const cream = '#BCA36A';
    const mutedBlue = '#7183B4';
    const lightBlue = '#8D9BCB';
    const paleBlue = '#A9B7D8';
    const gray = '#C6C0B2';

    const locationColors = [
        navy,
        blue,
        mutedBlue,
        cream,
        lightBlue,
        '#203D83',
        paleBlue,
        gray
    ];


    // PESO FORMAT
    const peso = value => {
        return '₱' + Number(value).toLocaleString('en-PH', {
            maximumFractionDigits: 0
        });
    };


    // COMMON CHART FONT
    Chart.defaults.font.family = 'Arial';
    Chart.defaults.color = '#777467';


    // BILLED VS COLLECTED
    const billedCanvas = document.getElementById('billedChart');

    if (billedCanvas) {
        new Chart(billedCanvas, {
            type: 'bar',

            data: {
                labels: monthLabels,

                datasets: [
                    {
                        label: 'Billed',
                        data: billedValues,
                        backgroundColor: sand,
                        borderRadius: 5,
                        maxBarThickness: 30
                    },
                    {
                        label: 'Collected',
                        data: collectedValues,
                        backgroundColor: navy,
                        borderRadius: 5,
                        maxBarThickness: 30
                    }
                ]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'top',
                        align: 'start',

                        labels: {
                            usePointStyle: true,
                            pointStyle: 'rectRounded',
                            boxWidth: 9,
                            boxHeight: 9,
                            padding: 15
                        }
                    },

                    tooltip: {
                        callbacks: {
                            label: context => {
                                return context.dataset.label + ': ' +
                                    peso(context.parsed.y);
                            }
                        }
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            callback: peso
                        },

                        grid: {
                            color: '#EEEADC'
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }


    // NEW PATIENTS PER MONTH
    const newPatientsCanvas = document.getElementById('newPatientsChart');

    if (newPatientsCanvas) {
        new Chart(newPatientsCanvas, {
            type: 'line',

            data: {
                labels: monthLabels,

                datasets: [{
                    label: 'New Patients',
                    data: newPatientValues,
                    borderColor: navy,
                    backgroundColor: 'rgba(17, 34, 80, 0.08)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: navy
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    },

                    tooltip: {
                        callbacks: {
                            label: context => {
                                return context.parsed.y + ' new patients';
                            }
                        }
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        },

                        grid: {
                            color: '#EEEADC'
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }


    // PATIENT LOCATIONS
    const locationCanvas = document.getElementById('patientLocationChart');

    if (locationCanvas && locationValues.length > 0) {

        // Center text plugin
        const centerTextPlugin = {
            id: 'locationCenterText',

            afterDraw(chart) {
                const {
                    ctx,
                    chartArea
                } = chart;

                if (!chartArea) return;

                const centerX = (chartArea.left + chartArea.right) / 2;
                const centerY = (chartArea.top + chartArea.bottom) / 2;

                ctx.save();

                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';

                ctx.fillStyle = navy;
                ctx.font = 'bold 25px Arial';

                ctx.fillText(
                    Number(patientCount).toLocaleString('en-PH'),
                    centerX,
                    centerY - 7
                );

                ctx.fillStyle = '#777467';
                ctx.font = '12px Arial';

                ctx.fillText(
                    'patients',
                    centerX,
                    centerY + 13
                );

                ctx.restore();
            }
        };

        new Chart(locationCanvas, {
            type: 'doughnut',

            plugins: [centerTextPlugin],

            data: {
                labels: locationLabels,

                datasets: [{
                    data: locationValues,
                    backgroundColor: locationColors.slice(
                        0,
                        locationValues.length
                    ),
                    borderColor: '#FFFFFF',
                    borderWidth: 2,
                    hoverOffset: 5
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                radius: '95%',

                plugins: {
                    legend: {
                        display: false
                    },

                    tooltip: {
                        callbacks: {
                            label: context => {
                                return context.label + ': ' +
                                    Number(context.parsed).toLocaleString('en-PH') +
                                    ' patients';
                            }
                        }
                    }
                }
            }
        });


        // CUSTOM LOCATION LEGEND
        const legendContainer = document.getElementById('locationLegend');

        locationLabels.forEach((label, index) => {

            const item = document.createElement('div');
            item.className = 'dx-location-item';

            const color = document.createElement('span');
            color.className = 'dx-location-color';
            color.style.backgroundColor = locationColors[index];

            const name = document.createElement('span');
            name.className = 'dx-location-name';
            name.textContent = label;

            const total = document.createElement('strong');
            total.className = 'dx-location-total';
            total.textContent = Number(locationValues[index])
                .toLocaleString('en-PH');

            item.appendChild(color);
            item.appendChild(name);
            item.appendChild(total);

            legendContainer.appendChild(item);
        });
    }


    // MOST AVAILED SERVICES
    const serviceCanvas = document.getElementById('mostAvailedServicesChart');

    if (serviceCanvas && serviceValues.length > 0) {

        // Split long labels into readable lines
        const formattedServiceLabels = serviceLabels.map(label => {

            if (label.includes('/')) {
                const parts = label.split('/');

                return [
                    parts[0].trim(),
                    '/' + parts.slice(1).join('/').trim()
                ];
            }

            if (label === 'Dental Consultation') {
                return ['Dental', 'Consultation'];
            }

            return label;
        });

        new Chart(serviceCanvas, {
            type: 'bar',

            data: {
                labels: formattedServiceLabels,

                datasets: [{
                    label: 'Number of Records',
                    data: serviceValues,

                    backgroundColor: [
                        navy,
                        blue,
                        mutedBlue,
                        cream,
                        lightBlue,
                        '#203D83'
                    ],

                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 38
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    },

                    tooltip: {
                        callbacks: {
                            label: context => {
                                return context.parsed.y + ' records';
                            }
                        }
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            precision: 0,
                            padding: 8
                        },

                        grid: {
                            color: '#EEEADC'
                        },

                        border: {
                            display: false
                        }
                    },

                    x: {
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0,
                            autoSkip: false,
                            font: {
                                size: 10
                            }
                        },

                        grid: {
                            display: false
                        },

                        border: {
                            display: false
                        }
                    }
                }
            }
        });
    }
</script>

<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\DentalCare(1)\DentalCareLaravel\resources\views/dashboard/index.blade.php ENDPATH**/ ?>