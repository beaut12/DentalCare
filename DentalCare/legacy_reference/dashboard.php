<?php
require 'includes/layout.php';

renderPageHeader('Dashboard', 'dashboard');

/* ---------- KPI numbers ---------- */
$totalPatients = (int)runQuery(
    'SELECT COUNT(*) FROM patients WHERE archived=0'
)->fetchColumn();

$totalClinicalRecords = (int)runQuery(
    'SELECT
        (SELECT COUNT(*) FROM medical_history WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)) +
        (SELECT COUNT(*) FROM examinations WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)) +
        (SELECT COUNT(*) FROM treatments WHERE patient_id IN (SELECT id FROM patients WHERE archived=0))'
)->fetchColumn();

$outstandingBalance = (float)runQuery(
    'SELECT IFNULL(SUM(balance),0) FROM treatments WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)'
)->fetchColumn();

$newPatientsThisMonth = (int)runQuery(
    'SELECT COUNT(*) FROM patients
     WHERE archived=0 AND YEAR(created_at)=YEAR(CURDATE())
     AND MONTH(created_at)=MONTH(CURDATE())'
)->fetchColumn();

$totalCollected = (float)runQuery(
    'SELECT IFNULL(SUM(amount),0) FROM payments WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)'
)->fetchColumn();

$monthlyRevenue = (float)runQuery(
    'SELECT IFNULL(SUM(amount),0) FROM payments
     WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)
     AND YEAR(payment_date)=YEAR(CURDATE())
     AND MONTH(payment_date)=MONTH(CURDATE())'
)->fetchColumn();

$paymentsToday = (float)runQuery(
    'SELECT IFNULL(SUM(amount),0) FROM payments
     WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)
     AND payment_date=CURDATE()'
)->fetchColumn();

/* ---------- Collection rate (collected vs. billed) ---------- */
$billedTotal = $totalCollected + $outstandingBalance;
$collectionRate = $billedTotal > 0 ? ($totalCollected / $billedTotal) * 100 : 0;
$ringCircumference = 2 * M_PI * 52;
$ringDash = $ringCircumference * ($collectionRate / 100);

/* ---------- Last 6 calendar months (zero-filled) ---------- */
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $d = new DateTime('first day of this month');
    $d->modify("-$i months");
    $months[$d->format('Y-m')] = [
        'label'     => $d->format('M Y'),
        'collected' => 0.0,
        'billed'    => 0.0
    ];
}

$chartStart = (new DateTime('first day of this month'))->modify('-5 months')->format('Y-m-d');
$chartEnd   = (new DateTime('first day of next month'))->format('Y-m-d');

$paidRows = runQuery(
    "SELECT DATE_FORMAT(payment_date,'%Y-%m') ym, SUM(amount) total
     FROM payments
     WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)
     AND payment_date>=? AND payment_date<?
     GROUP BY ym",
    [$chartStart, $chartEnd]
)->fetchAll();

foreach ($paidRows as $r) {
    if (isset($months[$r['ym']])) {
        $months[$r['ym']]['collected'] = (float)$r['total'];
    }
}

$billedRows = runQuery(
    "SELECT DATE_FORMAT(treatment_date,'%Y-%m') ym, SUM(value_of_work) total
     FROM treatments
     WHERE patient_id IN (SELECT id FROM patients WHERE archived=0)
     AND treatment_date>=? AND treatment_date<?
     GROUP BY ym",
    [$chartStart, $chartEnd]
)->fetchAll();

foreach ($billedRows as $r) {
    if (isset($months[$r['ym']])) {
        $months[$r['ym']]['billed'] = (float)$r['total'];
    }
}

$monthLabels     = array_column($months, 'label');
$collectedValues = array_column($months, 'collected');
$billedValues    = array_column($months, 'billed');

/* ---------- Most availed services (only services that were used) ---------- */
$serviceRows = runQuery(
    'SELECT s.name, COUNT(ts.id) total
     FROM services s
     JOIN treatment_services ts ON ts.service_id=s.id
         AND ts.treatment_id IN (SELECT t.id FROM treatments t JOIN patients p ON p.id=t.patient_id WHERE p.archived=0)
     GROUP BY s.id,s.name
     ORDER BY total DESC,s.sort_order
     LIMIT 6'
)->fetchAll();

$serviceLabels = array_column($serviceRows, 'name');
$serviceValues = array_map('intval', array_column($serviceRows, 'total'));

/* ---------- Age & sex pyramid ---------- */
$ageGroups = ['Children 0–12', 'Teens 13–17', 'Adults 18–59', 'Seniors 60+'];
$pyramid = [];
foreach ($ageGroups as $i => $g) {
    $pyramid[$i] = ['label' => $g, 'male' => 0, 'female' => 0];
}

$ageRows = runQuery(
    "SELECT bucket, LOWER(COALESCE(sex,'')) s, COUNT(*) total
     FROM (
        SELECT sex,
            CASE
                WHEN TIMESTAMPDIFF(YEAR,birthday,CURDATE()) <= 12 THEN 0
                WHEN TIMESTAMPDIFF(YEAR,birthday,CURDATE()) <= 17 THEN 1
                WHEN TIMESTAMPDIFF(YEAR,birthday,CURDATE()) <= 59 THEN 2
                ELSE 3
            END bucket
        FROM patients
        WHERE archived=0 AND birthday IS NOT NULL
     ) x
     GROUP BY bucket, s"
)->fetchAll();

$pyramidCounted = 0;
foreach ($ageRows as $r) {
    $b = (int)$r['bucket'];
    if ($r['s'] === 'male') {
        $pyramid[$b]['male'] += (int)$r['total'];
        $pyramidCounted += (int)$r['total'];
    } elseif ($r['s'] === 'female') {
        $pyramid[$b]['female'] += (int)$r['total'];
        $pyramidCounted += (int)$r['total'];
    }
}

$pyramidMax = 1;
foreach ($pyramid as $row) {
    $pyramidMax = max($pyramidMax, $row['male'], $row['female']);
}

/* ---------- Patient locations ---------- */
$addresses = runQuery(
    "SELECT address
     FROM patients
     WHERE archived=0 AND address IS NOT NULL AND TRIM(address)<>''"
)->fetchAll();

$locations = [];
$locationNames = [];

foreach ($addresses as $addressRow) {
    $parts = array_values(
        array_filter(
            array_map('trim', explode(',', $addressRow['address']))
        )
    );

    $place = 'Not specified';

    foreach ($parts as $part) {
        if (preg_match('/(city|municipality|mun\.|lipa|tanauan|sto\.? tomas|santo tomas)/i', $part)) {
            $place = $part;
            break;
        }
    }

    if ($place === 'Not specified' && count($parts)) {
        $place = end($parts);
    }

    $place = trim($place);

    // Lowercase key so locations with different capitalization are grouped together.
    $locationKey = strtolower($place);

    if (!isset($locations[$locationKey])) {
        $locations[$locationKey] = 0;
        $locationNames[$locationKey] = ucwords(strtolower($place));
    }

    $locations[$locationKey]++;
}

arsort($locations);
$locations = array_slice($locations, 0, 8, true);

$locationLabels = [];
$locationValues = [];
foreach ($locations as $key => $count) {
    $locationLabels[] = $locationNames[$key];
    $locationValues[] = $count;
}
$locationTotal = array_sum($locationValues);

$locationColors = ['#112250', '#3B507D', '#6E7FB0', '#B9A06A', '#8E9CC3', '#27407F', '#A3AFCF', '#BEB7A7'];
?>

<style>
/* ===== Dashboard redesign (scoped to .dx) ===== */
.dx {
    --dx-navy:#112250;
    --dx-navy2:#3B507D;
    --dx-sand:#E7E2CE;
    --dx-line:#EEEADC;
    --dx-muted:#5E5A4F;
    --dx-text:#1C2540;
}
.dx * {
    box-sizing: border-box;
}
.dx-intro {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin:-6px 0 22px;
    flex-wrap:wrap;
}
.dx-date {
    color:var(--dx-muted);
}

.dx-card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 3px 14px rgba(17,34,80,.08);
    padding:22px;
    min-width:0;
}
.dx-grid {
    display:grid;
    gap:18px;
    margin-bottom:18px;
}
.dx-g4 {
    grid-template-columns:repeat(4,1fr);
}
.dx-g3 {
    grid-template-columns:repeat(3,1fr);
}
.dx-g21 {
    grid-template-columns:2fr 1fr;
}
.dx-g11 {
    grid-template-columns:1fr 1fr;
}

.dx-kpi {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
}
.dx-label {
    font-size:12px;
    letter-spacing:.08em;
    text-transform:uppercase;
    color:var(--dx-muted);
    font-weight:700;
}
.dx-kpi b {
    display:block;
    font-size:30px;
    line-height:1.1;
    color:var(--dx-navy);
    margin:8px 0 4px;
}
.dx-kpi small {
    color:var(--dx-muted);
    font-size:13px;
}
.dx-ico {
    width:44px;
    height:44px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex:none;
    color:var(--dx-navy);
}
.dx-ico svg {
    width:22px;
    height:22px;
}
.dx-ico.c1 {
    background:#E7E2CE;
}.dx-ico.c2 {
    background:#DDE6F3;
}.dx-ico.c3 {
    background:#F6E8E6;
}.dx-ico.c4 {
    background:#E1F0E7;
}

.dx-mini {
    display:flex;
    align-items:center;
    gap:14px;
    padding:16px 22px;
}
.dx-mini b {
    display:block;
    font-size:24px;
    color:var(--dx-navy);
}
.dx-dot {
    width:40px;
    height:40px;
    border-radius:50%;
    background:var(--dx-navy);
    color:var(--dx-sand);
    display:flex;
    align-items:center;
    justify-content:center;
    flex:none;
}
.dx-dot svg {
    width:20px;
    height:20px;
}

.dx-hd {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:10px;
    margin-bottom:14px;
}
.dx-hd h3 {
    margin:0;
    font-size:18px;
    color:var(--dx-navy);
}
.dx-hd p {
    margin:2px 0 0;
    font-size:13px;
    color:var(--dx-muted);
}
.dx-tag {
    background:var(--dx-sand);
    color:var(--dx-navy);
    font-size:11px;
    font-weight:700;
    padding:4px 10px;
    border-radius:20px;
    white-space:nowrap;
}
.dx-tag.new {
    background:#E1F0E7;
    color:#2F6B4B;
}
.dx-cv {
    position:relative;
    height:280px;
}
.dx-cv.sm {
    height:240px;
}

.dx-ring {
    display:flex;
    align-items:center;
    gap:22px;
    flex-wrap:wrap;
}
.dx-ring svg {
    width:150px;
    height:150px;
    flex:none;
}
.dx-ring b {
    display:block;
    font-size:18px;
    color:var(--dx-navy);
}
.dx-ring .out {
    color:#A33D37;
}
.dx-ring .stack {
    display:flex;
    flex-direction:column;
    gap:12px;
}
.dx-note {
    margin-top:14px;
    color:var(--dx-muted);
    font-size:13px;
}

.dx-key {
    display:flex;
    gap:16px;
    font-size:12px;
    color:#42485E;
    margin-bottom:8px;
}
.dx-key i {
    display:inline-block;
    width:10px;
    height:10px;
    border-radius:3px;
    margin-right:6px;
}
.dx-py {
    display:grid;
    grid-template-columns:1fr 96px 1fr;
    align-items:center;
    gap:8px;
    margin:12px 0;
}
.dx-py .l {
    display:flex;
    justify-content:flex-end;
    align-items:center;
    gap:6px;
}
.dx-py .r {
    display:flex;
    align-items:center;
    gap:6px;
}
.dx-py .l span {
    height:16px;
    border-radius:5px 0 0 5px;
    background:#3B507D;
}
.dx-py .r span {
    height:16px;
    border-radius:0 5px 5px 0;
    background:#C27C77;
}
.dx-py em {
    font-style:normal;
    font-size:11px;
    color:var(--dx-muted);
    text-align:center;
}
.dx-py b {
    font-size:12px;
    color:var(--dx-navy);
}

.dx-loc {
    display:flex;
    align-items:center;
    gap:28px;
    flex-wrap:wrap;
}
.dx-donut {
    position:relative;
    width:190px;
    height:190px;
    flex:none;
}
.dx-donut .mid {
    position:absolute;
    inset:0;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    pointer-events:none;
}
.dx-donut .mid b {
    font-size:28px;
    color:var(--dx-navy);
    line-height:1;
}
.dx-donut .mid span {
    font-size:11px;
    color:var(--dx-muted);
}
.dx-legend {
    flex:1;
    min-width:180px;
}
.dx-legend div {
    display:flex;
    align-items:center;
    gap:10px;
    margin:10px 0;
    font-size:13px;
    color:#42485E;
}
.dx-legend i {
    width:12px;
    height:12px;
    border-radius:4px;
    flex:none;
}
.dx-legend span {
    flex:1;
}
.dx-legend b {
    color:var(--dx-navy);
}

.dx-rp {
    display:flex;
    align-items:center;
    gap:12px;
    padding:10px 0;
    border-top:1px solid var(--dx-line);
}
.dx-rp .id {
    font-weight:700;
    color:var(--dx-navy2);
    width:56px;
}
.dx-rp .nm {
    flex:1;
    font-weight:600;
    min-width:0;
}
.dx-rp .lv {
    color:#6E6A5F;
    width:96px;
    font-size:13px;
}
.dx-qa {
    display:grid;
    gap:10px;
}
.dx-qa a {
    display:flex;
    justify-content:center;
    padding:14px;
    border-radius:12px;
    font-weight:600;
    text-decoration:none;
    border:1px solid #C9CFE0;
    background:#fff;
    color:var(--dx-navy);
}
.dx-qa a:hover {
    background:#F5F4F0;
}
.dx-qa a.main {
    background:var(--dx-navy);
    border-color:var(--dx-navy);
    color:#fff;
}
.dx-qa a.main:hover {
    background:#1B3170;
}
.dx-empty {
    color:var(--dx-muted);
    padding:20px 0;
}

@media (max-width:1100px) {
.dx-g4 {
    grid-template-columns:repeat(2,1fr);
}
.dx-g21, .dx-g11 {
    grid-template-columns:1fr;
}
}
@media (max-width:700px) {
.dx-g4, .dx-g3 {
    grid-template-columns:1fr;
}
.dx-rp .lv {
    display:none;
}
}
</style>

<div class="dx">

    <div class="dx-intro">
        <span class="dx-date"><?=date('l, F j, Y')?></span>
    </div>

    <!-- KPI cards -->
    <div class="dx-grid dx-g4">
        <div class="dx-card dx-kpi">
            <div>
                <span class="dx-label">Total Patients</span>
                <b><?=number_format($totalPatients)?></b>
                <small>All registered patients</small>
            </div>
            <span class="dx-ico c1"><?=renderIcon('patients')?></span>
        </div>

        <div class="dx-card dx-kpi">
            <div>
                <span class="dx-label">Total Collected</span>
                <b><?=formatMoney($totalCollected)?></b>
                <small>Based on recorded payments</small>
            </div>
            <span class="dx-ico c2"><?=renderIcon('billing')?></span>
        </div>

        <div class="dx-card dx-kpi">
            <div>
                <span class="dx-label">Outstanding Balance</span>
                <b><?=formatMoney($outstandingBalance)?></b>
                <small>Remaining treatment balances</small>
            </div>
            <span class="dx-ico c3"><?=renderIcon('activity')?></span>
        </div>

        <div class="dx-card dx-kpi">
            <div>
                <span class="dx-label">New Patients This Month</span>
                <b><?=number_format($newPatientsThisMonth)?></b>
                <small>New registrations</small>
            </div>
            <span class="dx-ico c4"><?=renderIcon('dashboard')?></span>
        </div>
    </div>

    <!-- Mini stats -->
    <div class="dx-grid dx-g3">
        <div class="dx-card dx-mini">
            <span class="dx-dot"><?=renderIcon('reports')?></span>
            <div>
                <span class="dx-label">Revenue This Month</span>
                <b><?=formatMoney($monthlyRevenue)?></b>
            </div>
        </div>

        <div class="dx-card dx-mini">
            <span class="dx-dot"><?=renderIcon('billing')?></span>
            <div>
                <span class="dx-label">Collected Today</span>
                <b><?=formatMoney($paymentsToday)?></b>
            </div>
        </div>

        <div class="dx-card dx-mini">
            <span class="dx-dot"><?=renderIcon('clinical')?></span>
            <div>
                <span class="dx-label">Total Clinical Records</span>
                <b><?=number_format($totalClinicalRecords)?></b>
            </div>
        </div>
    </div>

    <!-- Revenue trend + collection rate -->
    <div class="dx-grid dx-g21">
        <section class="dx-card">
            <div class="dx-hd">
                <div>
                    <h3>Revenue Trend</h3>
                    <p>Monthly payment collections · last 6 months</p>
                </div>
                <span class="dx-tag">PHP</span>
            </div>
            <div class="dx-cv">
                <canvas id="revenueChart" aria-label="Monthly revenue chart"></canvas>
            </div>
        </section>

        <section class="dx-card">
            <div class="dx-hd">
                <div>
                    <h3>Collection Rate</h3>
                    <p>Collected vs. billed</p>
                </div>
            </div>
            <div class="dx-ring">
                <svg viewBox="0 0 130 130" role="img" aria-label="Collection rate <?=number_format($collectionRate, 1)?> percent">
                    <circle cx="65" cy="65" r="52" fill="none" stroke="#ECE8D8" stroke-width="14"/>
                    <circle cx="65" cy="65" r="52" fill="none" stroke="#112250" stroke-width="14" stroke-linecap="round"
                            stroke-dasharray="<?=number_format($ringDash, 1, '.', '')?> <?=number_format($ringCircumference, 1, '.', '')?>"
                            transform="rotate(-90 65 65)"/>
                    <text x="65" y="72" text-anchor="middle" font-size="22" font-weight="700" fill="#112250"><?=number_format($collectionRate, 1)?>%</text>
                </svg>
                <div class="stack">
                    <div><span class="dx-label">Collected</span><b><?=formatMoney($totalCollected)?></b></div>
                    <div><span class="dx-label">Outstanding</span><b class="out"><?=formatMoney($outstandingBalance)?></b></div>
                </div>
            </div>
            <p class="dx-note">Share of total billed treatment value that has been paid.</p>
        </section>
    </div>

    <!-- Billed vs collected + age & sex pyramid -->
    <div class="dx-grid dx-g11">
        <section class="dx-card">
            <div class="dx-hd">
                <div>
                    <h3>Billed vs Collected</h3>
                    <p>Treatment value vs payments received</p>
                </div>
            </div>
            <div class="dx-cv">
                <canvas id="billedChart" aria-label="Billed versus collected chart"></canvas>
            </div>
        </section>

        <section class="dx-card">
            <div class="dx-hd">
                <div>
                    <h3>Age &amp; Sex Pyramid</h3>
                </div>
            </div>

            <?php if ($pyramidCounted): ?>
                <div class="dx-key">
                    <span><i style="background:#3B507D"></i>Male</span>
                    <span><i style="background:#C27C77"></i>Female</span>
                </div>

                <?php foreach ($pyramid as $row): ?>
                    <div class="dx-py">
                        <div class="l">
                            <b><?=$row['male']?></b>
                            <span style="width:<?=round($row['male'] / $pyramidMax * 100)?>%"></span>
                        </div>
                        <em><?=escapeHtml($row['label'])?></em>
                        <div class="r">
                            <span style="width:<?=round($row['female'] / $pyramidMax * 100)?>%"></span>
                            <b><?=$row['female']?></b>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="dx-empty">No birthdays and sex are recorded yet.</p>
            <?php endif; ?>
        </section>
    </div>

    <!-- Locations + services -->
    <div class="dx-grid dx-g11">
        <section class="dx-card">
            <div class="dx-hd">
                <div>
                    <h3>Patient Locations</h3>
                    <p>Grouped from the address field</p>
                </div>
            </div>

            <?php if ($locationValues): ?>
                <div class="dx-loc">
                    <div class="dx-donut">
                        <canvas id="locationChart" aria-label="Patient locations chart"></canvas>
                        <div class="mid"><b><?=number_format($locationTotal)?></b><span>patients</span></div>
                    </div>

                    <div class="dx-legend">
                        <?php foreach ($locationLabels as $i => $name): ?>
                            <div>
                                <i style="background:<?=$locationColors[$i % count($locationColors)]?>"></i>
                                <span><?=escapeHtml($name)?></span>
                                <b><?=$locationValues[$i]?></b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="dx-empty">No patient addresses are available yet. Add addresses to patient profiles to see location analytics.</p>
            <?php endif; ?>
        </section>

        <section class="dx-card">
            <div class="dx-hd">
                <div>
                    <h3>Most Availed Services</h3>
                    <p>Based on treatment service records</p>
                </div>
            </div>

            <?php if ($serviceValues): ?>
                <div class="dx-cv">
                    <canvas id="serviceChart" aria-label="Services chart"></canvas>
                </div>
            <?php else: ?>
                <p class="dx-empty">No treatment services have been recorded yet.</p>
            <?php endif; ?>
        </section>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>
Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
Chart.defaults.color = '#6E6A5F';

const navy = '#112250';
const palette = ['#112250', '#3B507D', '#6E7FB0', '#B9A06A', '#8E9CC3', '#27407F'];
const locationColors = <?=json_encode($locationColors)?>;

const peso = v => '₱' + Number(v).toLocaleString();
const pesoShort = v => '₱' + (v >= 1000 ? (v / 1000) + 'k' : v);

const monthLabels = <?=json_encode($monthLabels)?>;
const collectedValues = <?=json_encode($collectedValues)?>;
const billedValues = <?=json_encode($billedValues)?>;

const wrapLabel = text => {
    if (text.length <= 14) return text;
    const lines = [];
    let line = '';
    text.split(' ').forEach(word => {
        if ((line + ' ' + word).trim().length > 14 && line) {
            lines.push(line);
            line = word;
        } else {
            line = (line + ' ' + word).trim();
        }
    });
    if (line) lines.push(line);
    return lines;
};

/* Revenue trend */
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Collected',
            data: collectedValues,
            borderColor: navy,
            backgroundColor: 'rgba(17,34,80,.08)',
            fill: true,
            tension: .35,
            pointRadius: 4,
            pointBackgroundColor: navy
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: c => ' ' + peso(c.parsed.y) } }
        },
        scales: {
            y: { beginAtZero: true, ticks: { callback: pesoShort } },
            x: { grid: { display: false } }
        }
    }
});

/* Billed vs collected */
new Chart(document.getElementById('billedChart'), {
    type: 'bar',
    data: {
        labels: monthLabels,
        datasets: [
            { label: 'Billed', data: billedValues, backgroundColor: '#BEB7A7', borderRadius: 6 },
            { label: 'Collected', data: collectedValues, backgroundColor: navy, borderRadius: 6 }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top', align: 'start', labels: { usePointStyle: true, boxWidth: 8 } },
            tooltip: { callbacks: { label: c => ' ' + c.dataset.label + ': ' + peso(c.parsed.y) } }
        },
        scales: {
            y: { beginAtZero: true, ticks: { callback: pesoShort } },
            x: { grid: { display: false } }
        }
    }
});

/* Patient locations */
const locationCanvas = document.getElementById('locationChart');
if (locationCanvas) {
    new Chart(locationCanvas, {
        type: 'doughnut',
        data: {
            labels: <?=json_encode($locationLabels)?>,
            datasets: [{
                data: <?=json_encode($locationValues)?>,
                backgroundColor: locationColors,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: { legend: { display: false } }
        }
    });
}

/* Most availed services */
const serviceCanvas = document.getElementById('serviceChart');
if (serviceCanvas) {
    new Chart(serviceCanvas, {
        type: 'bar',
        data: {
            labels: <?=json_encode($serviceLabels)?>.map(wrapLabel),
            datasets: [{
                label: 'Times recorded',
                data: <?=json_encode($serviceValues)?>,
                backgroundColor: palette,
                borderRadius: 8,
                maxBarThickness: 64
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
               y: { beginAtZero: true, ticks: { precision: 0 } },
               x: {
                    grid: { display: false },
                    ticks: {
                         maxRotation: 0,
                         minRotation: 0,
                         autoSkip: false,
                         font: { size: 11 }
                    }
               }
            }
        }
    });
}
</script>

<?php
renderPageFooter();
?>