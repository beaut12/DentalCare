<?php
require_once 'includes/db.php';
require_once 'includes/id_ocr.php';

$SHOW_DEBUG = true;

// true = also show "Sample ID" in the list (for testing with the sample card).
// Set to false for the final demo.
$ALLOW_SAMPLE_ID = true;

$pending = $_SESSION['pending'] ?? null;

if (!$pending || time() - $pending['at'] > 600) {
    unset($_SESSION['pending']);
    header('Location: index.php');
    exit;
}

$userId = (int)$pending['user']['id'];

$enrolled = (int)runQuery(
    'SELECT COUNT(*) FROM user_faces WHERE user_id=?',
    [$userId]
)->fetchColumn() > 0;

if ($enrolled) {
    header('Location: face_gate.php');
    exit;
}

$types = ['PhilSys', 'School ID'];

if ($ALLOW_SAMPLE_ID) {
    $types[] = 'Sample ID';
}

$error = '';
$debug = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $idType = $_POST['id_type'] ?? '';
    $file = $_FILES['idimg'] ?? null;
    $ext = $file
        ? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))
        : '';

    if (empty($_POST['consent'])) {
        $error = 'Please agree to the consent statement first.';
    } elseif (!in_array($idType, $types, true)) {
        $error = 'Please select an ID type.';
    } elseif (
        !$file ||
        $file['error'] !== UPLOAD_ERR_OK ||
        !in_array($ext, ['jpg', 'jpeg', 'png'])
    ) {
        $error = 'Only JPG or PNG files are allowed.';
    } elseif ($file['size'] > 8 * 1024 * 1024) {
        $error = 'The file is too large (max 8MB).';
    } else {
        $dir = __DIR__ . '/private/ids';

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
            file_put_contents(
                __DIR__ . '/private/.htaccess',
                "Require all denied\n"
            );
        }

        $name = $userId . '_' . time() . '.' . $ext;
        $path = $dir . '/' . $name;

        move_uploaded_file($file['tmp_name'], $path);

        $raw = run_ocr($path);
        $f = parse_id($raw, $idType);

        // School IDs often have no birthdate printed;
        // it is entered on the next page.
        $required = ($idType === 'School ID')
            ? ['name', 'id_number']
            : ['name', 'birthdate', 'id_number'];

        $detected = detect_id_types($raw);

        $missing = [];

        foreach ($required as $k) {
            if (empty($f[$k])) {
                $missing[] = $k;
            }
        }

        if ($SHOW_DEBUG) {
            $debug = 'GD: ' . (gd_ready() ? 'yes' : 'NO')
                . "\n\nParsed:\n"
                . print_r($f, true)
                . "\n\nRaw OCR:\n"
                . $raw;
        }

        if (!in_array($idType, $detected, true)) {
            unlink($path);

            if ($detected) {
                $error = 'The picture you uploaded looks like a '
                    . $detected[0]
                    . ', not a '
                    . $idType
                    . '. Please choose the correct ID type or upload the right ID.';
            } else {
                $error = 'The picture you uploaded does not look like a '
                    . $idType
                    . '. Please upload a clear picture of your '
                    . $idType
                    . '.';
            }
        } elseif ($missing) {
            unlink($path);

            $error = 'Could not read: '
                . implode(', ', $missing)
                . '. Please try again with a clearer picture.';
        } elseif (
            !empty($f['expiry']) &&
            $f['expiry'] < date('Y-m-d')
        ) {
            unlink($path);
            $error = 'This ID is expired.';
        } else {
            $f['type'] = $idType;
            $f['file'] = $name;

            $_SESSION['pending']['id'] = $f;

            header('Location: face_gate.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>ID verification | <?= escapeHtml(CLINIC) ?></title>

    <link rel="stylesheet" href="assets/face.css">

    <style>
        .id-form {
            text-align: left;
            margin-top: 14px;
        }

        .id-form label.lbl {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin: 14px 0 6px;
            color: #112250;
        }

        .id-form select,
        .id-form input[type="file"] {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            font: inherit;
            font-size: 14px;
            background: #ffffff;
            color: #1C2540;
            border: 1px solid #D5D0BF;
            border-radius: 8px;
        }

        .id-form .consent {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            font-size: 13px;
            margin: 16px 0;
            color: #1C2540;
        }

        .id-form .consent input {
            margin-top: 3px;
        }

        .id-form .dc-primary-btn {
            width: 100%;
        }

        .id-accepted {
            font-size: 13px;
            color: #6E6A5F;
            margin: 0 0 4px;
        }

        .id-error {
            background: #FBEAE8;
            color: #9B2C25;
            border: 1px solid #E8B9B5;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14px;
            margin-top: 12px;
            text-align: left;
        }

        .id-loading {
            display: none;
            font-size: 13px;
            color: #6E6A5F;
            margin-top: 12px;
        }

        .dc-logo img {
            width: 26px;
            height: 26px;
            object-fit: contain;
            display: block;
        }
    </style>
</head>

<body class="face-page">
    <header class="dc-header">
        <div class="dc-logo" aria-hidden="true">
            <img src="assets/tooth.png" alt="">
        </div>

        <p class="dc-brand">DENTALCARE</p>
    </header>

    <main class="dc-face-wrap">
        <section class="dc-face-card">
            <h2>ID Verification</h2>

            <p class="dc-face-intro">
                Hello,
                <strong><?= escapeHtml($pending['user']['full_name']) ?></strong>.
                Please upload a valid ID first.
            </p>

            <p class="id-accepted">
                Accepted IDs: PhilSys and School ID.
            </p>

            <?php
            if ($error) {
                echo '<div class="id-error" role="alert">'
                    . escapeHtml($error)
                    . '</div>';
            }
            ?>

            <form
                method="post"
                enctype="multipart/form-data"
                class="id-form"
                id="idForm"
            >
                <label class="lbl" for="id_type">ID type</label>

                <select name="id_type" id="id_type" required>
                    <option value="">-- Select ID type --</option>

                    <?php
                    foreach ($types as $t) {
                        $sel = (($_POST['id_type'] ?? '') === $t)
                            ? ' selected'
                            : '';

                        echo '<option' . $sel . '>'
                            . escapeHtml($t)
                            . '</option>';
                    }
                    ?>
                </select>

                <label class="lbl" for="idimg">
                    ID picture (JPG or PNG)
                </label>

                <input
                    type="file"
                    name="idimg"
                    id="idimg"
                    accept="image/*"
                    required
                >

                <label class="consent">
                    <input
                        type="checkbox"
                        name="consent"
                        value="1"
                        required
                    >

                    <span>
                        I agree that my ID and face signature will be used
                        only to verify my identity for this system.
                        (<a href="privacy_notes.php" target="_blank">Privacy notes</a>)
                    </span>
                </label>

                <button
                    type="submit"
                    class="dc-primary-btn"
                    id="submitBtn"
                >
                    Upload and Read ID
                </button>

                <p
                    class="id-loading"
                    id="idLoading"
                    role="status"
                >
                    Reading your ID. This can take up to 30 seconds,
                    please wait…
                </p>
            </form>
        </section>
    </main>

    <?php if ($debug) { ?>
        <details open style="max-width:640px;margin:20px auto">
            <summary>Debug (turn off before the demo)</summary>

            <pre style="white-space:pre-wrap;font-size:12px;background:#eee;padding:10px"><?= escapeHtml($debug) ?></pre>
        </details>
    <?php } ?>

    <script>
        document.getElementById('idForm').addEventListener('submit', function () {
            var b = document.getElementById('submitBtn');

            b.disabled = true;
            b.textContent = 'Reading ID…';

            document.getElementById('idLoading').style.display = 'block';
        });
    </script>
</body>
</html>