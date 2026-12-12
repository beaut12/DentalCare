<?php

require_once __DIR__ . '/db.php';

function renderIcon($iconName)
{
    $iconMarkup = [
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',

        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',

        'patients' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',

        'clinical' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',

        'history' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',

        'exam' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 14l2 2 4-4"/>',

        'treatment' => '<path d="M12 6.2C10.4 4.4 7.1 3.9 5.6 6.1 4.3 8.1 5.1 10.9 5.9 13.1c.7 2 .8 4.6 1.4 6.1.3.8 1.4 1.1 2 .3.9-1.2 1.3-3.6 2.7-3.6s1.8 2.4 2.7 3.6c.6.8 1.7.5 2-.3.6-1.5.7-4.1 1.4-6.1.8-2.2 1.6-5 .3-7-1.5-2.2-4.8-1.7-6.4.1z"/>',

        'services' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',

        'billing' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',

        'reports' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',

        'activity' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3.5 2"/>',

        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',

        'dentist' => '<circle cx="12" cy="7" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/><path d="M12 16v4M10 18h4"/>'
    ];

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $iconMarkup[$iconName] . '</svg>';
}

function renderPageHeader($pageTitle, $activePage = '')
{
    requireLogin();

    $navigationItems = [
        'dashboard' => ['Dashboard', 'dashboard.php'],
        'patients' => ['Patients', 'patients.php'],
        'clinical' => ['Clinical Records', 'clinical_records.php'],
        'services' => ['Services', 'services.php'],
        'billing' => ['Billing', 'billing.php'],
        'reports' => ['Reports', 'reports.php'],
        'activity' => ['Activity Logs', 'audit_logs.php']
    ];

    // Cache-buster: nagbabago ang version kapag may binago sa style.css
    $cssFile = __DIR__ . '/../assets/style.css';
    $cssVersion = file_exists($cssFile) ? filemtime($cssFile) : time();

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . escapeHtml($pageTitle) . ' | ' . CLINIC . '</title><link rel="stylesheet" href="assets/style.css?v=' . $cssVersion . '">
<style>
/* Fix: double border / singsing sa inputs */
input:not([type="checkbox"]):not([type="radio"]):not(:focus),
select:not(:focus),
textarea:not(:focus) {
    outline: none;
    box-shadow: none;
}

input:not([type="checkbox"]):not([type="radio"]):focus,
select:focus,
textarea:focus {
    outline: 2px solid #A3B1CF;
    border-color: #3B507D;
}

/* Fix: checkbox at radio, default na itsura ng browser (navy ang kulay kapag naka-check) */
input[type="checkbox"],
input[type="radio"] {
    all: revert;
    accent-color: #112250;
    margin: 0 6px 0 0;
    cursor: pointer;
}
</style>
<script>try{if(localStorage.getItem("sb")==="1")document.documentElement.classList.add("collapsed")}catch(e){}</script></head><body>
<aside>
    <div class="brand">
        <a class="logo" href="dashboard.php" title="Go to Dashboard">
            <img class="full" src="assets/logo.png" alt="Mendoza Dental Clinic">
            <img class="mini" src="assets/logo-icon.png" alt="Mendoza Dental Clinic">
        </a>
        <button type="button" class="tg tgl" title="Toggle sidebar" aria-label="Toggle sidebar">' . renderIcon('menu') . '</button>
    </div>
    <nav>';

    $navigationGroups = [
        'dashboard' => 'Main',
        'services' => 'Management',
        'activity' => 'System'
    ];

    foreach ($navigationItems as $sectionKey => $navigationItem) {
        if (isset($navigationGroups[$sectionKey])) {
            echo '<div class="nl">' . $navigationGroups[$sectionKey] . '</div>';
        }

        echo '<a href="' . $navigationItem[1] . '" title="' . $navigationItem[0] . '" class="' . ($sectionKey == $activePage ? 'on' : '') . '"><span class="ic">' . renderIcon($sectionKey) . '</span><span class="tx">' . $navigationItem[0] . '</span></a>';
    }

    echo '</nav><a class="logout" href="logout.php" title="Logout"><span class="ic">' . renderIcon('logout') . '</span><span class="tx">Logout</span></a></aside><div class="overlay"></div>
<main>
    <div class="top">
        <button type="button" class="tg tgl mob" aria-label="Toggle sidebar">' . renderIcon('menu') . '</button>
        <span class="clinic">' . CLINIC . '</span>
        <span class="user">
            <span class="av">' . renderIcon('dentist') . '</span>
            <span>
                <b>' . escapeHtml($_SESSION['u']['full_name']) . '</b>
                <small>' . escapeHtml($_SESSION['u']['role']) . '</small>
            </span>
        </span>
    </div>';

    if (!empty($_SESSION['flash'])) {
        echo '<div class="flash">' . escapeHtml($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }

    echo '<h1>' . escapeHtml($pageTitle) . '</h1>';
}

function renderPageFooter()
{
    echo '</main><script src="assets/app.js?v=4"></script></body></html>';
}
