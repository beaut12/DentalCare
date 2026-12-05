<?php
require_once 'includes/db.php';

if (!empty($_SESSION['u'])) {
    header('Location: dashboard.php');
    exit;
}

$pending = $_SESSION['pending'] ?? null;

if (!$pending || time() - $pending['at'] > 600) {
    unset($_SESSION['pending']);
    header('Location: index.php');
    exit;
}

// Gate: needs BOTH a scanned ID and a matched face
if (empty($pending['id'])) {
    header('Location: enroll_id.php');
    exit;
}

if (empty($pending['face'])) {
    header('Location: face_gate.php');
    exit;
}

$userId = (int)$pending['user']['id'];
$id = $pending['id'];

function reviewDate($s) {
    $t = $s ? strtotime(str_replace('/', '-', $s)) : false;

    return $t ? date('Y-m-d', $t) : '';
}

function validIsoDate($s) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$s);

    return $d && $d->format('Y-m-d') === $s;
}

// Fields auto-filled from the ID
$vals = [
    'full_name'   => $id['name'] ?? '',
    'birth_date'  => reviewDate($id['birthdate'] ?? ''),
    'address'     => $id['address'] ?? '',
    'id_number'   => $id['id_number'] ?? '',
    'expiry_date' => reviewDate($id['expiry'] ?? ''),
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($vals as $k => $_) {
        $vals[$k] = trim($_POST[$k] ?? '');
    }

    if (strlen($vals['full_name']) < 3) {
        $errors[] = 'Please enter your full name.';
    }

    if (!validIsoDate($vals['birth_date'])) {
        $errors[] = 'Please enter a valid birthdate.';
    } elseif ((new DateTime($vals['birth_date']))->diff(new DateTime())->y < 18) {
        $errors[] = 'You must be 18 or older.';
    }

    if ($vals['id_number'] === '') {
        $errors[] = 'Please enter the ID number.';
    }

    // Expiry is optional (some IDs, like PhilSys, have none)
    if ($vals['expiry_date'] !== '') {
        if (!validIsoDate($vals['expiry_date'])) {
            $errors[] = 'Please enter a valid expiry date.';
        } elseif ($vals['expiry_date'] < date('Y-m-d')) {
            $errors[] = 'This ID is expired.';
        }
    }

    if (empty($_POST['confirm'])) {
        $errors[] = 'Please confirm that the information is correct.';
    }

    if (!$errors) {
        $face = $pending['face'];

        runQuery(
            'INSERT INTO user_verifications(
                user_id,
                id_type,
                id_number,
                full_name,
                birth_date,
                address,
                expiry_date,
                id_file,
                id_descriptor,
                match_distance,
                status,
                fail_reason
            )
            VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $id['type'],
                $vals['id_number'],
                $vals['full_name'],
                $vals['birth_date'],
                $vals['address'],
                $vals['expiry_date'] !== '' ? $vals['expiry_date'] : null,
                $id['file'],
                json_encode($face['id_descriptor']),
                $face['distance'],
                'verified',
                null
            ]
        );

        runQuery(
            'INSERT INTO user_faces(user_id, descriptor)
             VALUES(?, ?)
             ON DUPLICATE KEY UPDATE descriptor = VALUES(descriptor)',
            [$userId, json_encode($face['descriptor'])]
        );

        $_SESSION['u'] = $pending['user'];

        unset($_SESSION['pending']);

        recordActivityLog(
            'VERIFY',
            'user_verifications',
            1,
            'Success',
            'Identity verification completed'
        );

        header('Location: verification_result.php');
        exit;
    }
}

$age = validIsoDate($vals['birth_date'])
    ? (new DateTime($vals['birth_date']))->diff(new DateTime())->y
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Personal information | <?=escapeHtml(CLINIC)?></title>
    <link rel="stylesheet" href="assets/face.css">

    <style>
        .info-form { text-align: left; }

        .info-form label.lbl {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin: 14px 0 6px;
            color: #16385F;
        }

        .info-form input[type="text"],
        .info-form input[type="date"] {
            width: 100%;
            padding: 10px;
            font: inherit;
            font-size: 14px;
            background: #fff;
            color: #24364B;
            border: 1px solid #C9D7E6;
            border-radius: 8px;
        }

        .info-form input[readonly] {
            background: #EEF4FA;
            color: #64748B;
        }

        .info-form .row2 {
            display: flex;
            gap: 12px;
        }

        .info-form .row2 > div { flex: 1; }

        .info-form .confirm {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            font-size: 13px;
            margin: 18px 0;
        }

        .info-form .confirm input { margin-top: 3px; }

        .info-errors {
            background: #FBEAE8;
            color: #9B2C25;
            border: 1px solid #E8B9B5;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .info-errors p { margin: 2px 0; }

        .dc-face-wrap { max-width: 560px; }
    </style>
</head>

<body class="face-page">
    <header class="dc-header">
        <p class="dc-brand">DENTALCARE</p>
    </header>

    <main class="dc-face-wrap">
        <section class="dc-face-card">
            <h2>Personal Information</h2>

            <div class="dc-id-notice">
                <span aria-hidden="true">✓</span>

                <div>
                    <strong>ID scanned and face matched.</strong>
                    Please review the details below. Fix any mistake from the scan, then confirm.
                </div>
            </div>

            <?php if ($errors) { ?>
                <div class="info-errors" role="alert">
                    <?php foreach ($errors as $e) echo '<p>' . escapeHtml($e) . '</p>'; ?>
                </div>
            <?php } ?>

            <form method="post" class="info-form">
                <label class="lbl" for="id_type">ID type</label>
                <input type="text" id="id_type" value="<?=escapeHtml($id['type'])?>" readonly>

                <label class="lbl" for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" value="<?=escapeHtml($vals['full_name'])?>" required>

                <div class="row2">
                    <div>
                        <label class="lbl" for="dob">Date of birth</label>
                        <input type="date" id="dob" name="birth_date" value="<?=escapeHtml($vals['birth_date'])?>" required>
                    </div>

                    <div>
                        <label class="lbl" for="age">Age (automatic)</label>
                        <input type="text" id="age" value="<?=escapeHtml($age)?>" readonly>
                    </div>
                </div>

                <label class="lbl" for="address">Address</label>
                <input type="text" id="address" name="address" value="<?=escapeHtml($vals['address'])?>">

                <label class="lbl" for="id_number">ID number</label>
                <input type="text" id="id_number" name="id_number" value="<?=escapeHtml($vals['id_number'])?>" required>

                <label class="lbl" for="expiry_date">Expiry date (if the ID has one)</label>
                <input type="date" id="expiry_date" name="expiry_date" value="<?=escapeHtml($vals['expiry_date'])?>">

                <label class="confirm">
                    <input type="checkbox" name="confirm" value="1" required>
                    <span>I confirm that the information above is correct.</span>
                </label>

                <button type="submit" class="dc-primary-btn">Submit for Final Verification</button>
            </form>
        </section>
    </main>

    <script>
    document.getElementById('dob').addEventListener('input', function () {
        const birthDate = new Date(this.value);
        const today = new Date();
        const ageField = document.getElementById('age');

        if (isNaN(birthDate)) {
            ageField.value = '';
            return;
        }

        let years = today.getFullYear() - birthDate.getFullYear();

        const hadBirthday = today.getMonth() > birthDate.getMonth() ||
            (today.getMonth() === birthDate.getMonth() && today.getDate() >= birthDate.getDate());

        if (!hadBirthday) years--;

        ageField.value = years >= 0 ? years : '';
    });
    </script>
</body>
</html>