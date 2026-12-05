<?php

session_start();

const DB_HOST = 'localhost',
      DB_USER = 'root',
      DB_PASS = '',
      DB_NAME = 'mendoza_dental',
      CLINIC = 'Mendoza Dental Clinic',
      CLINIC_PHONE = '0955-159-0031';


function createAuditLogsTableIfMissing()
{
    static $isReady = false;

    if ($isReady) {
        return;
    }

    $databaseConnection = getDatabaseConnection();

    $databaseConnection->exec(
        "CREATE TABLE IF NOT EXISTS activity_logs (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            user_name VARCHAR(120) NOT NULL,
            user_role VARCHAR(40) NOT NULL,
            action VARCHAR(20) NOT NULL,
            entity VARCHAR(80) NOT NULL,
            affected_rows INT NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'Success',
            message VARCHAR(240) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_activity_created(created_at),
            INDEX idx_activity_user(user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $isReady = true;
}


// Adds the archive columns to existing installations (safe to run many times).
function addArchiveColumnsIfMissing()
{
    static $isReady = false;

    if ($isReady) {
        return;
    }

    $databaseConnection = getDatabaseConnection();

    $hasArchiveColumn = $databaseConnection
        ->query("SHOW COLUMNS FROM patients LIKE 'archived'")
        ->fetch();

    if (!$hasArchiveColumn) {
        $databaseConnection->exec(
            'ALTER TABLE patients
             ADD COLUMN archived TINYINT NOT NULL DEFAULT 0,
             ADD COLUMN archived_at DATETIME NULL'
        );
    }

    $isReady = true;
}


function getDatabaseConnection()
{
    static $databaseConnection;

    if (!$databaseConnection) {
        $databaseConnection = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );

        createAuditLogsTableIfMissing();
        addArchiveColumnsIfMissing();
    }

    return $databaseConnection;
}


function recordActivityLog(
    $action,
    $entity = 'system',
    $affected = 0,
    $status = 'Success',
    $message = ''
) {
    try {
        $loggedInUser = $_SESSION['u'] ?? [];

        $statement = getDatabaseConnection()->prepare(
            'INSERT INTO activity_logs(
                user_id,
                user_name,
                user_role,
                action,
                entity,
                affected_rows,
                status,
                message
            ) VALUES(?,?,?,?,?,?,?,?)'
        );

        $statement->execute([
            $loggedInUser['id'] ?? null,
            $loggedInUser['full_name'] ?? 'System',
            $loggedInUser['role'] ?? 'System',
            $action,
            $entity,
            (int)$affected,
            $status,
            substr($message, 0, 240)
        ]);

    } catch (Throwable $e) {
        error_log('Audit log write failed: ' . $e->getMessage());
    }
}


// Builds a readable audit message such as "Added treatment record for P004 Mylene Ramos Cabrera".
function buildActivityMessage($action, $table, $recordId)
{
    $verbs = [
        'INSERT' => 'Added',
        'UPDATE' => 'Updated',
        'DELETE' => 'Deleted'
    ];

    $nouns = [
        'patients' => 'patient',
        'medical_history' => 'dental history record',
        'examinations' => 'examination record',
        'treatments' => 'treatment record',
        'payments' => 'payment record',
        'treatment_services' => 'treatment service item',
        'services' => 'service',
        'users' => 'user account',
        'user_faces' => 'face registration',
        'user_verifications' => 'ID verification'
    ];

    if (!isset($verbs[$action], $nouns[$table])) {
        return $action . ' operation on ' . $table;
    }

    $recordId = (int)$recordId;

    $message = $verbs[$action] . ' ' . $nouns[$table];

    $patientLookups = [
        'patients' =>
            'SELECT p.id,p.name
             FROM patients p
             WHERE p.id=?',

        'medical_history' =>
            'SELECT p.id,p.name
             FROM medical_history x
             JOIN patients p ON p.id=x.patient_id
             WHERE x.id=?',

        'examinations' =>
            'SELECT p.id,p.name
             FROM examinations x
             JOIN patients p ON p.id=x.patient_id
             WHERE x.id=?',

        'treatments' =>
            'SELECT p.id,p.name
             FROM treatments x
             JOIN patients p ON p.id=x.patient_id
             WHERE x.id=?',

        'payments' =>
            'SELECT p.id,p.name
             FROM payments x
             JOIN patients p ON p.id=x.patient_id
             WHERE x.id=?',

        'treatment_services' =>
            'SELECT p.id,p.name
             FROM treatment_services x
             JOIN treatments t ON t.id=x.treatment_id
             JOIN patients p ON p.id=t.patient_id
             WHERE x.id=?'
    ];

    if ($recordId > 0 && isset($patientLookups[$table])) {
        try {
            $lookup = getDatabaseConnection()->prepare(
                $patientLookups[$table]
            );

            $lookup->execute([$recordId]);

            $patient = $lookup->fetch();

            if ($patient) {
                $who = formatPatientCode($patient['id'])
                    . ' '
                    . $patient['name'];

                return $table === 'patients'
                    ? $message . ' ' . $who
                    : $message . ' for ' . $who;
            }

        } catch (Throwable $e) {
            // fall through to the short message
        }

    } elseif ($recordId > 0 && $table === 'services') {
        return $message . ' #' . $recordId;
    }

    return $message;
}


function runQuery($query, $parameters = [])
{
    $statement = getDatabaseConnection()->prepare($query);

    // Work out which row a single-record UPDATE/DELETE touches.
    // A deleted row can no longer be looked up afterwards,
    // so its description is built before executing.
    $loggedRecordId = 0;
    $preparedMessage = null;

    $isLoggedWrite = preg_match(
        '/^\\s*(INSERT\\s+INTO|UPDATE|DELETE\\s+FROM)\\s+`?([a-zA-Z0-9_]+)/i',
        $query,
        $writeMatch
    )
        && $writeMatch[2] !== 'activity_logs';

    if ($isLoggedWrite) {
        $writeAction = strtoupper(
            preg_replace('/\\s+.*/', '', $writeMatch[1])
        );

        if (
            $parameters
            && preg_match(
                '/WHERE\\s+id\\s*=\\s*\\?\\s*$/i',
                trim($query)
            )
        ) {
            $loggedRecordId = (int)end($parameters);
        }

        if ($writeAction === 'DELETE' && $loggedRecordId) {
            $preparedMessage = buildActivityMessage(
                $writeAction,
                $writeMatch[2],
                $loggedRecordId
            );
        }
    }

    try {
        $statement->execute($parameters);

    } catch (Throwable $e) {
        if (
            preg_match(
                '/^\\s*(INSERT\\s+INTO|UPDATE|DELETE\\s+FROM)\\s+`?([a-zA-Z0-9_]+)/i',
                $query,
                $m
            )
        ) {
            recordActivityLog(
                strtoupper(
                    preg_replace('/\\s+.*/', '', $m[1])
                ),
                $m[2],
                0,
                'Failed',
                'Database operation failed: ' . $e->getMessage()
            );
        }

        throw $e;
    }

    $GLOBALS['__last_id'] = getDatabaseConnection()->lastInsertId();

    // capture BEFORE the audit-log INSERT overwrites it
    if (
        preg_match(
            '/^\\s*(INSERT\\s+INTO|UPDATE|DELETE\\s+FROM)\\s+`?([a-zA-Z0-9_]+)/i',
            $query,
            $m
        )
    ) {
        $action = strtoupper(
            preg_replace('/\\s+.*/', '', $m[1])
        );

        if ($m[2] !== 'activity_logs') {
            $logMessage = $preparedMessage ?? buildActivityMessage(
                $action,
                $m[2],
                $action === 'INSERT'
                    ? (int)$GLOBALS['__last_id']
                    : $loggedRecordId
            );

            recordActivityLog(
                $action,
                $m[2],
                $statement->rowCount(),
                'Success',
                $logMessage
            );
        }
    }

    return $statement;
}


function getLastInsertId()
{
    return (int)($GLOBALS['__last_id'] ?? 0);
}


// id of the row created by the most recent runQuery() INSERT
function escapeHtml($s)
{
    return htmlspecialchars(
        (string)$s,
        ENT_QUOTES,
        'UTF-8'
    );
}


function formatPatientCode($id)
{
    return 'P' . str_pad($id, 3, '0', STR_PAD_LEFT);
}


function formatMoney($n)
{
    return '₱' . number_format((float)$n, 2);
}


function getCurrentUrl()
{
    $requestUrl = parse_url($_SERVER['REQUEST_URI']);

    return basename($requestUrl['path'])
        . (
            isset($requestUrl['query'])
                ? '?' . $requestUrl['query']
                : ''
        );
}


function getReturnUrl($d)
{
    $r = $_POST['ret'] ?? $_GET['ret'] ?? '';

    return preg_match(
        '/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.+\-]*)?$/',
        $r
    )
        ? $r
        : $d;
}


function createReturnUrlField($r)
{
    return '<input type="hidden" name="ret" value="'
        . escapeHtml($r)
        . '">';
}


function createDeleteButton(
    $t,
    $id,
    $ret,
    $label = 'Delete',
    $msg = 'Delete this record? This cannot be undone.'
) {
    if (!isDentist()) {
        return '';
    }

    return '<form method="post" action="delete.php" class="inl patient-confirm-form" data-action="delete" data-message="' . escapeHtml($msg) . '">'
    . '<input type="hidden" name="t" value="' . escapeHtml($t) . '">'
    . '<input type="hidden" name="id" value="' . (int)$id . '">'
    . createReturnUrlField($ret)
    . '<button class="sm danger">' . $label . '</button>'
    . '</form>';
}


function createArchiveButton(
    $patientId,
    $ret,
    $mode = 'archive',
    $patientName = ''
) {
    if (!isDentist()) {
        return '';
    }

    $isRestore = $mode === 'restore';

    $action = $isRestore
        ? 'restore'
        : 'archive';

    $buttonLabel = $isRestore
        ? 'Restore'
        : 'Archive';

    return '<form method="post" action="archive.php" class="inl patient-confirm-form"'
        . ' data-action="' . $action . '"'
        . ' data-patient-name="' . escapeHtml($patientName) . '">'
        . '<input type="hidden" name="id" value="' . (int)$patientId . '">'
        . '<input type="hidden" name="mode" value="' . $action . '">'
        . createReturnUrlField($ret)
        . '<button type="submit" class="sm '
        . ($isRestore ? '' : 'danger')
        . '">'
        . $buttonLabel
        . '</button></form>';
}


function createRecordActions(
    $view,
    $edit,
    $t,
    $id,
    $ret,
    $msg = 'Delete this record? This cannot be undone.'
) {
    return ($view
        ? '<a class="sm" href="' . $view . '">View</a> '
        : '')
        . '<a class="sm ed" href="'
        . $edit
        . (strpos($edit, '?') !== false ? '&' : '?')
        . 'ret='
        . urlencode($ret)
        . '">Edit</a> '
        . createDeleteButton($t, $id, $ret, 'Delete', $msg);
}


function getPaymentStatusBadge($workValue, $amountPaid, $balance)
{
    if ((float)$workValue <= 0) {
        return '<span class="badge">—</span>';
    }

    if ((float)$balance <= 0) {
        return '<span class="badge paid">Paid</span>';
    }

    return (float)$amountPaid > 0
        ? '<span class="badge part">Partial</span>'
        : '<span class="badge un">Unpaid</span>';
}


function updateTreatmentBalance($tid)
{
    runQuery(
        'UPDATE treatments
         SET balance=GREATEST(0,value_of_work-amount_paid)
         WHERE id=?',
        [$tid]
    );
}


function setFlashMessage($m)
{
    $_SESSION['flash'] = $m;
}


// Only the Dentist (administrator) may archive, restore, or delete records.
function isDentist()
{
    return ($_SESSION['u']['role'] ?? '') === 'Dentist';
}


function requireLogin()
{
    if (empty($_SESSION['u'])) {
        header('Location: index.php');
        exit;
    }
}


// Questions taken from the paper Dental Record
$MQ = [
    'good_health' => 'Are you in good health?',
    'rheumatic_fever' => 'Rheumatic Fever',
    'heart_condition' => 'A Heart Condition',
    'diabetes' => 'Diabetes',
    'kidney_disease' => 'Kidney Disease',
    'high_bp' => 'High Blood Pressure',
    'anemia' => 'Anemia',
    'hepatitis' => 'Hepatitis',
    'asthma' => 'Asthma',
    'epilepsy' => 'Epilepsy',
    'allergies' => 'Any allergies?',
    'penicillin' => 'Allergic to penicillin?',
    'taking_medicine' => 'Taking any medicine at present?',
    'treated_physician' => 'Being treated by a Physician?',
    'pregnant' => 'Pregnant? (women)',
    'bleeder' => 'Bleeder? (women)',
    'menstruating' => 'On menstruation today? (women)'
];


function renderToothChart($saved = [], $edit = false)
{
    $rows = [
        [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28],
        [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38],
        [55, 54, 53, 52, 51, 61, 62, 63, 64, 65],
        [85, 84, 83, 82, 81, 71, 72, 73, 74, 75]
    ];

    $o = '<div class="chart">';

    foreach ($rows as $i => $r) {
        if ($i == 0) {
            $o .= '<div class="lbl">Permanent teeth</div>';
        }

        if ($i == 2) {
            $o .= '<div class="lbl">Primary teeth</div>';
        }

        $o .= '<div class="trow">';

        foreach ($r as $t) {
            $c = $saved[$t] ?? '';

            $o .= '<div class="tooth '
                . ($edit ? 'edit ' : '')
                . strtolower($c)
                . '" data-t="'
                . $t
                . '" title="'
                . escapeHtml($c)
                . '"><i>'
                . ($c ? escapeHtml(substr($c, 0, 2)) : '&nbsp;')
                . '</i><b>'
                . $t
                . '</b></div>';
        }

        $o .= '</div>';
    }

    return $o . '</div>';
}


// ---- Services catalogue (single source of truth for every screen) ----
function getServices($mode = 'active', $keep = [])
{
    $keep = array_values(
        array_filter(
            array_map('intval', (array)$keep)
        )
    );

    $w = $mode == 'all'
        ? '1=1'
        : 'active=1' . ($keep
            ? ' OR id IN (' . implode(',', $keep) . ')'
            : '');

    return runQuery(
        "SELECT *
         FROM services
         WHERE $w
         ORDER BY sort_order,id"
    )->fetchAll();
}


function getTreatmentItems($tid)
{
    return runQuery(
        'SELECT s.name,ts.fee
         FROM treatment_services ts
         JOIN services s ON s.id=ts.service_id
         WHERE ts.treatment_id=?
         ORDER BY s.sort_order,s.id',
        [$tid]
    )->fetchAll();
}


function getPaymentMethods()
{
    return [
        'Cash',
        'GCash',
        'Maya',
        'Credit/Debit Card',
        'Bank Transfer'
    ];
}


// Service breakdown table (used by Treatment view + Billing view)
function renderTreatmentItemsTable($tid, $value)
{
    $it = getTreatmentItems($tid);

    if (!$it) {
        return '';
    }

    $sum = 0;

    $o = '<h3>Service Breakdown</h3>'
        . '<table><tr><th>Service</th><th>Fee</th></tr>';

    foreach ($it as $x) {
        $sum += (float)$x['fee'];

        $o .= '<tr><td>'
            . escapeHtml($x['name'])
            . '</td><td>'
            . formatMoney($x['fee'])
            . '</td></tr>';
    }

    $rest = round((float)$value - $sum, 2);

    if ($rest > 0) {
        $o .= '<tr><td>Other services</td><td>'
            . formatMoney($rest)
            . '</td></tr>';
    }

    return $o
        . '<tr class="tot"><td>Total</td><td>'
        . formatMoney($value)
        . '</td></tr></table>';
}