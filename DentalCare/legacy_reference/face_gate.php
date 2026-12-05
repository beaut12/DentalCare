<?php
require_once 'includes/db.php';

if (isset($_GET['back'])) {
    unset($_SESSION['pending']);
    header('Location: index.php');
    exit;
}

if (!empty($_SESSION['u'])) {
    header('Location: dashboard.php');
    exit;
}

$pending = $_SESSION['pending'] ?? null;

if (!$pending || time() - ($pending['at'] ?? 0) > 600) {
    unset($_SESSION['pending']);
    header('Location: index.php');
    exit;
}

$userId = (int)$pending['user']['id'];

$row = runQuery(
    'SELECT descriptor FROM user_faces WHERE user_id=?',
    [$userId]
)->fetch();

$hasFace = (bool)$row;

if (!$hasFace && !empty($pending['face'])) {
    header('Location: personal_info.php');
    exit;
}

function dist128($a, $b) {
    $sum = 0;

    foreach ($a as $i => $v) {
        $sum += ($v - $b[$i]) ** 2;
    }

    return sqrt($sum);
}

function valid128($d) {
    return is_array($d) && count($d) === 128;
}

function face_log($pending, $status, $msg) {
    $u = $pending['user'];

    runQuery(
        'INSERT INTO activity_logs(user_id,user_name,user_role,action,entity,affected_rows,status,message)
         VALUES(?,?,?,?,?,?,?,?)',
        [
            $u['id'],
            $u['full_name'],
            $u['role'] ?? 'User',
            'FACE',
            'face_login',
            0,
            $status,
            $msg
        ]
    );
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');

    $fails = (int)runQuery(
        "SELECT COUNT(*) FROM activity_logs
         WHERE user_id=?
         AND entity='face_login'
         AND status='Failed'
         AND created_at > (NOW() - INTERVAL 10 MINUTE)",
        [$userId]
    )->fetchColumn();

    if ($fails >= 5) {
        echo json_encode([
            'ok' => false,
            'msg' => 'Face Scan Failed. Try again after 10 minutes.'
        ]);
        exit;
    }

    $d = json_decode($_POST['descriptor'] ?? '', true);

    if (!valid128($d)) {
        echo json_encode([
            'ok' => false,
            'msg' => 'Invalid face data.'
        ]);
        exit;
    }

    $d = array_map('floatval', $d);

    if ($hasFace) {
        $savedDescriptor = json_decode($row['descriptor'], true);

        if (!valid128($savedDescriptor)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'Saved face data is invalid. Please contact the administrator.'
            ]);
            exit;
        }

        $savedDescriptor = array_map('floatval', $savedDescriptor);
        $ok = dist128($savedDescriptor, $d) < 0.5;
        $msg = 'Face does not match.';
    } else {
        $idd = json_decode($_POST['id_descriptor'] ?? '', true);

        if (!valid128($idd)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'No face was found in the ID photo.'
            ]);
            exit;
        }

        $idd = array_map('floatval', $idd);
        $dist = round(dist128($idd, $d), 4);
        $ok = $dist < 0.45;
        $msg = 'Face does not match the ID photo.';
        $id = $pending['id'];

        if ($ok) {
            $_SESSION['pending']['face'] = [
                'descriptor' => $d,
                'id_descriptor' => $idd,
                'distance' => $dist
            ];

            $_SESSION['pending']['at'] = time();
        } else {
            $toDate = function ($s) {
                $t = $s ? strtotime(str_replace('/', '-', $s)) : false;

                return $t ? date('Y-m-d', $t) : null;
            };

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
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $userId,
                    $id['type'],
                    $id['id_number'],
                    $id['name'],
                    $toDate($id['birthdate']),
                    $id['address'],
                    $toDate($id['expiry']),
                    $id['file'],
                    json_encode($idd),
                    $dist,
                    'failed',
                    'Face did not match ID photo'
                ]
            );
        }
    }

    if ($ok) {
        face_log(
            $pending,
            'Success',
            $hasFace ? 'Face login passed' : 'Face matched the ID photo'
        );

        if ($hasFace) {
            $_SESSION['u'] = $pending['user'];
            unset($_SESSION['pending']);
        }

        echo json_encode(['ok' => true]);
    } else {
        face_log($pending, 'Failed', $msg);

        echo json_encode([
            'ok' => false,
            'msg' => $msg
        ]);
    }

    exit;
}

$idSrc = '';

if (!$hasFace && !empty($pending['id']['file'])) {
    $p = __DIR__ . '/private/ids/' . basename($pending['id']['file']);

    if (is_file($p)) {
        $mime = strtolower(pathinfo($p, PATHINFO_EXTENSION)) === 'png'
            ? 'image/png'
            : 'image/jpeg';

        $idSrc = 'data:' . $mime . ';base64,'
            . base64_encode(file_get_contents($p));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $hasFace ? 'Face verification' : 'Face enrollment' ?>
        | <?= escapeHtml(CLINIC) ?>
    </title>

    <link
        rel="stylesheet"
        href="assets/face.css?v=<?= @filemtime(__DIR__ . '/assets/face.css') ?>"
    >

    <style>
        /* Shared header */
        body.face-page {
            background:
                radial-gradient(
                    1100px 420px at 50% -80px,
                    #DCE9F7 0%,
                    rgba(220,233,247,0) 70%
                ),
                #F3F7FB;
        }

        body.face-page .dc-header {
            padding: 14px 32px;
            background: linear-gradient(
                90deg,
                #0D2644 0%,
                #16385F 100%
            );
            box-shadow: 0 4px 18px rgba(13,38,68,.18);
        }

        .dc-titles {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .dc-titles .dc-brand {
            line-height: 1.1;
        }

        .dc-tag {
            font-size: 11.5px;
            letter-spacing: .3px;
            color: #A9C1DB;
        }

        @media (max-width: 560px) {
            .dc-tag {
                display: none;
            }

            body.face-page .dc-header {
                padding: 12px 16px;
            }
        }
    </style>

    <style>
        /* Face verification page design */
        .dc-face-wrap.fg-wrap {
            max-width: 540px;
        }

        .fg-card {
            position: relative;
            padding: 34px 34px 24px;
            background: #fff;
            border: 1px solid #DCE7F2;
            border-radius: 24px;
            box-shadow: 0 18px 50px rgba(22,56,95,.10);
            overflow: hidden;
        }

        .fg-card::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 5px;
            background: linear-gradient(90deg, #16385F, #3B7DC4);
        }

        .fg-steps {
            list-style: none;
            display: flex;
            margin: 6px 0 28px;
            padding: 0;
        }

        .fg-steps li {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
            position: relative;
            font-size: 11.5px;
            color: #8A9AAD;
            text-align: center;
        }

        .fg-steps li:not(:last-child)::after {
            content: "";
            position: absolute;
            top: 13px;
            left: calc(50% + 18px);
            right: calc(-50% + 18px);
            height: 2px;
            background: #DCE7F2;
        }

        .fg-steps li.done:not(:last-child)::after {
            background: #24834B;
        }

        .fg-steps .dot {
            position: relative;
            z-index: 1;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 12px;
            font-weight: 700;
            background: #EEF3F8;
            color: #8A9AAD;
            border: 2px solid #DCE7F2;
        }

        .fg-steps .done .dot {
            background: #24834B;
            border-color: #24834B;
            color: #fff;
        }

        .fg-steps .now .dot {
            background: #16385F;
            border-color: #16385F;
            color: #fff;
            box-shadow: 0 0 0 5px rgba(22,56,95,.14);
        }

        .fg-steps .now .lbl {
            color: #16385F;
            font-weight: 700;
        }

        .fg-steps .done .lbl {
            color: #24834B;
        }

        .fg-hero {
            text-align: center;
            margin: 0 0 22px;
        }

        .fg-hero h2 {
            margin: 0 0 8px;
            font-size: 27px;
            line-height: 1.25;
            color: #16385F;
        }

        .fg-hero p {
            margin: 0 auto;
            max-width: 400px;
            font-size: 14.5px;
            line-height: 1.65;
            color: #64748B;
        }

        .fg-card .dc-id-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0 0 20px;
            padding: 13px 15px;
            background: #F0FAF3;
            border: 1px solid #CDE8D6;
            border-radius: 12px;
            color: #247044;
            font-size: 13px;
            line-height: 1.5;
        }

        .fg-card .dc-id-notice strong {
            display: block;
            margin-bottom: 2px;
        }

        .fg-badge {
            position: relative;
            width: 116px;
            height: 116px;
            margin: 4px auto 22px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: linear-gradient(145deg, #EAF2FB, #D5E5F6);
            color: #16385F;
        }

        .fg-badge::before,
        .fg-badge::after {
            content: "";
            position: absolute;
            inset: -10px;
            border-radius: 50%;
            border: 2px solid rgba(59,125,196,.35);
            animation: fgPulse 2.4s ease-out infinite;
        }

        .fg-badge::after {
            animation-delay: 1.2s;
        }

        .fg-badge svg {
            width: 62px;
            height: 62px;
        }

        @keyframes fgPulse {
            0% {
                transform: scale(.88);
                opacity: .9;
            }

            100% {
                transform: scale(1.2);
                opacity: 0;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .fg-badge::before,
            .fg-badge::after {
                animation: none;
                opacity: .35;
            }
        }

        .fg-label {
            display: block;
            text-align: center;
            margin: -8px 0 20px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .4px;
            text-transform: uppercase;
            color: #3B7DC4;
        }

        .fg-tips {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 0 0 22px;
        }

        .fg-tip {
            padding: 13px 8px;
            border: 1px solid #E1EAF3;
            border-radius: 14px;
            background: #F8FBFE;
            text-align: center;
            font-size: 12px;
            line-height: 1.4;
            color: #42566C;
        }

        .fg-tip svg {
            display: block;
            margin: 0 auto 7px;
            width: 22px;
            height: 22px;
            color: #3B7DC4;
        }

        .fg-card .dc-primary-btn {
            min-height: 52px;
            font-size: 15px;
            background: linear-gradient(135deg, #16385F, #245185);
            box-shadow: 0 8px 20px rgba(22,56,95,.25);
        }

        .fg-card .dc-primary-btn:hover {
            background: linear-gradient(135deg, #1B4474, #2B5E9A);
            box-shadow: 0 10px 24px rgba(22,56,95,.32);
        }

        .fg-card .dc-primary-btn:not(:disabled)::after {
            content: "  \2192";
        }

        .fg-secure {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: flex-start;
            margin: 18px 0 0;
            font-size: 12px;
            line-height: 1.5;
            color: #7A8A9C;
            text-align: left;
        }

        .fg-secure svg {
            flex: 0 0 15px;
            width: 15px;
            height: 15px;
            margin-top: 1px;
        }

        .fg-card #msg {
            margin: 14px 0 0;
            text-align: center;
            font-size: 13px;
        }

        .fg-card #msg:empty {
            display: none;
        }

        .fg-link {
            display: block;
            text-align: center;
            margin-top: 14px;
            font-size: 13px;
            font-weight: 600;
            color: #16385F;
            text-decoration: none;
        }

        .fg-link:hover {
            text-decoration: underline;
        }

        .fg-foot {
            text-align: center;
            margin: 18px 0 0;
            font-size: 12px;
            color: #8A9AAD;
        }

        @media (max-width: 520px) {
            .fg-card {
                padding: 28px 20px 20px;
            }

            .fg-tips {
                grid-template-columns: 1fr;
            }

            .fg-tip {
                display: flex;
                align-items: center;
                gap: 12px;
                text-align: left;
                padding: 11px 14px;
            }

            .fg-tip svg {
                margin: 0;
                flex: 0 0 22px;
            }
        }

        /* Back button */
        .fg-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: -8px 0 14px -6px;
            padding: 6px 14px 6px 8px;
            font-size: 13px;
            font-weight: 600;
            color: #16385F;
            text-decoration: none;
            border-radius: 999px;
            transition: background .15s;
        }

        .fg-back:hover {
            background: #EEF4FA;
        }

        .fg-back svg {
            width: 16px;
            height: 16px;
        }

        /* Compact layout: fits on one screen without scrolling */
        @media (min-width: 521px) {
            body.face-page {
                padding-bottom: 12px;
            }

            body.face-page .dc-header {
                min-height: 0;
                padding: 8px 32px;
                margin-bottom: 16px;
            }

            .dc-clinic {
                padding: 4px 12px !important;
            }

            .dc-clinic img {
                height: 36px !important;
            }

            .fg-card {
                padding: 16px 28px 14px;
                border-radius: 20px;
            }

            .fg-back {
                margin: -4px 0 4px -6px;
                padding: 4px 12px 4px 6px;
            }

            .fg-steps {
                margin: 0 0 14px;
            }

            .fg-steps li {
                gap: 4px;
                font-size: 11px;
            }

            .fg-steps .dot {
                width: 22px;
                height: 22px;
                font-size: 11px;
            }

            .fg-steps li:not(:last-child)::after {
                top: 11px;
                left: calc(50% + 15px);
                right: calc(-50% + 15px);
            }

            .fg-hero {
                margin: 0 0 10px;
            }

            .fg-hero h2 {
                font-size: 22px;
                margin: 0 0 4px;
            }

            .fg-hero p {
                font-size: 13.5px;
                line-height: 1.5;
            }

            .fg-card .dc-id-notice {
                margin: 0 0 10px;
                padding: 7px 12px;
                font-size: 12.5px;
            }

            .fg-card .dc-id-notice strong {
                display: inline;
                margin: 0 4px 0 0;
            }

            .fg-badge {
                width: 64px;
                height: 64px;
                margin: 0 auto 10px;
            }

            .fg-badge::before,
            .fg-badge::after {
                inset: -6px;
            }

            .fg-badge svg {
                width: 36px;
                height: 36px;
            }

            .fg-label {
                display: none;
            }

            .fg-tips {
                gap: 8px;
                margin: 0 0 12px;
            }

            .fg-tip {
                padding: 8px 6px;
                font-size: 11.5px;
                border-radius: 12px;
            }

            .fg-tip svg {
                width: 18px;
                height: 18px;
                margin: 0 auto 4px;
            }

            .fg-card .dc-primary-btn {
                min-height: 46px;
                font-size: 14.5px;
            }

            .fg-link {
                margin-top: 6px;
            }

            .fg-secure {
                margin: 10px 0 0;
                font-size: 11.5px;
            }

            .fg-foot {
                display: none;
            }
        }
    </style>
</head>

<body class="face-page">
    <header class="dc-header">
        <div class="dc-titles">
            <p class="dc-brand">DENTALCARE</p>
            <span class="dc-tag">
                Dental Patient Records &amp; Treatment Management
            </span>
        </div>

        <div
            class="dc-clinic"
            style="margin-left:auto;display:flex;align-items:center;padding:5px 14px;background:#fff;border-radius:12px"
        >
            <img
                src="assets/logo.png"
                alt="Mendoza Dental Clinic"
                style="display:block;height:46px;width:auto;max-width:100%"
            >
        </div>
    </header>

    <main class="dc-face-wrap fg-wrap">
        <section class="fg-card">
            <a class="fg-back" href="face_gate.php?back=1">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M15 18l-6-6 6-6"/>
                </svg>
                Back to login
            </a>

            <?php
            $steps = $hasFace
                ? ['Sign in', 'Face scan', 'Dashboard']
                : ['Sign in', 'Upload ID', 'Face scan', 'Review'];

            $active = $hasFace ? 1 : 2;
            ?>

            <ol class="fg-steps" aria-label="Progress">
                <?php
                foreach ($steps as $i => $label) {
                    $cls = $i < $active
                        ? 'done'
                        : ($i === $active ? 'now' : '');
                ?>

                    <li
                        class="<?= $cls ?>"
                        <?= $i === $active ? ' aria-current="step"' : '' ?>
                    >
                        <span class="dot">
                            <?= $i < $active ? '&#10003;' : ($i + 1) ?>
                        </span>

                        <span class="lbl">
                            <?= escapeHtml($label) ?>
                        </span>
                    </li>

                <?php } ?>
            </ol>

            <div class="fg-hero">
                <h2>
                    <?= $hasFace ? 'Face Verification' : 'Face Enrollment' ?>
                </h2>

                <p>
                    Hello,
                    <strong><?= escapeHtml($pending['user']['full_name']) ?></strong>.

                    <?= $hasFace
                        ? 'Please scan your face to verify your identity and continue.'
                        : 'Register your face so we can compare it with the photo on your uploaded ID.' ?>
                </p>
            </div>

            <?php if (!$hasFace && !empty($pending['id'])) { ?>
                <div class="dc-id-notice">
                    <span aria-hidden="true">&#10003;</span>

                    <div>
                        <strong>ID scanned successfully.</strong>
                        Next, register your face so we can match it to your ID photo.
                    </div>
                </div>
            <?php } ?>

            <div class="fg-badge">
                <svg
                    viewBox="0 0 64 64"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M10 22v-8a4 4 0 0 1 4-4h8M42 10h8a4 4 0 0 1 4 4v8M54 42v8a4 4 0 0 1-4 4h-8M22 54h-8a4 4 0 0 1-4-4v-8"/>

                    <circle cx="32" cy="30" r="11"/>

                    <path
                        d="M27 29.5v1.5M37 29.5v1.5"
                        stroke-width="3.5"
                    />

                    <path d="M27.5 35.5c1.2 1.6 2.9 2.4 4.5 2.4s3.3-.8 4.5-2.4"/>
                </svg>
            </div>

            <span class="fg-label">
                <?= $hasFace ? 'Identity check' : 'Face registration' ?>
            </span>

            <div class="fg-tips">
                <div class="fg-tip">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                    </svg>

                    Use good lighting
                </div>

                <div class="fg-tip">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>
                    </svg>

                    Keep your whole face visible
                </div>

                <div class="fg-tip">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
                        <circle cx="12" cy="13" r="3.5"/>
                    </svg>

                    Look straight at the camera
                </div>
            </div>

            <button type="button" class="dc-primary-btn" id="go">
                <?= $hasFace ? 'Start Face Scan' : 'Register My Face' ?>
            </button>

            <?php if (!$hasFace) { ?>
                <a class="fg-link" href="enroll_id.php">
                    Upload ID again
                </a>
            <?php } ?>

            <p
                id="msg"
                class="dc-message"
                role="status"
                aria-live="polite"
            ></p>

            <p class="fg-secure">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect x="5" y="11" width="14" height="9" rx="2"/>
                    <path d="M8 11V8a4 4 0 0 1 8 0v3"/>
                </svg>

                <span>
                    Your camera is only used during the scan.
                    We keep a numeric face signature, not your photo.
                </span>
            </p>
        </section>

        <p class="fg-foot">
            Mendoza Dental Clinic &middot; DentalCare
        </p>
    </main>

    <script src="assets/js/face.js?v=<?= @filemtime(__DIR__ . '/assets/js/face.js') ?>"></script>

    <script>
        const HAS_FACE = <?= $hasFace ? 'true' : 'false' ?>;
        const ID_SRC = <?= json_encode($idSrc) ?>;

        document.getElementById('go').onclick = async () => {
            const msg = document.getElementById('msg');
            const go = document.getElementById('go');

            msg.textContent = '';
            go.disabled = true;
            go.textContent = 'Please wait...';

            let idDesc = null;

            try {
                if (!HAS_FACE) {
                    if (!ID_SRC) {
                        msg.textContent = 'ID photo could not be loaded. Please upload your ID again.';
                        return;
                    }

                    msg.textContent = 'Reading the face on your ID…';

                    const img = new Image();
                    img.src = ID_SRC;

                    await img.decode();

                    idDesc = await Face.describeImage(img);

                    if (!idDesc) {
                        msg.textContent = 'No face was detected in the ID photo. Make sure the ID has a clear picture, then upload it again.';
                        return;
                    }

                    msg.textContent = '';
                }

                const d = await Face.capture({
                    title: HAS_FACE
                        ? 'Verify Your Face'
                        : 'Register Your Face',

                    hint: 'Use good lighting and keep your whole face visible. Follow the on-screen instructions.',

                    against: idDesc,
                    maxDistance: Face.ID_MATCH_MAX
                });

                if (!d) {
                    msg.textContent = 'Face scan cancelled.';
                    return;
                }

                const body = {
                    descriptor: JSON.stringify(Array.from(d))
                };

                if (idDesc) {
                    body.id_descriptor = JSON.stringify(idDesc);
                }

                msg.textContent = 'Verifying your face...';

                const res = await fetch('face_gate.php', {
                    method: 'POST',
                    body: new URLSearchParams(body)
                });

                const out = await res.json();

                if (out.ok) {
                    location.href = HAS_FACE
                        ? 'dashboard.php'
                        : 'personal_info.php';
                } else {
                    msg.textContent = out.msg
                        || 'Face verification failed. Please try again.';
                }
            } catch (error) {
                console.error(error);

                msg.textContent = 'Something went wrong during face verification. Please try again.';
            } finally {
                go.disabled = false;

                go.textContent = HAS_FACE
                    ? 'Start Face Scan'
                    : 'Register My Face';
            }
        };
    </script>
</body>
</html>