<?php
require_once 'includes/db.php';

requireLogin();

$u = $_SESSION['u'];

$v = runQuery(
    'SELECT *
    FROM user_verifications
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1',
    [(int)$u['id']]
)->fetch();

$age = ($v && $v['birth_date'])
    ? (new DateTime($v['birth_date']))->diff(new DateTime())->y
    : '-';

$pct = $v
    ? max(0, round((1 - $v['match_distance']) * 100))
    : 0;

$isVerified = $v && $v['status'] == 'verified';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verification result | <?=escapeHtml(CLINIC)?></title>
    <link rel="stylesheet" href="assets/face.css">

    <style>
        .dc-face-wrap {
            max-width: 560px;
        }

        .result-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 16px;
        }

        .result-badge.ok {
            background: #F0FAF3;
            color: #24834B;
            border: 1px solid #9BCBAA;
        }

        .result-badge.bad {
            background: #FBEAE8;
            color: #B54747;
            border: 1px solid #E8B9B5;
        }

        .result-list {
            margin: 0 0 22px;
            padding: 0;
            list-style: none;
            text-align: left;
            border: 1px solid #D8E4F0;
            border-radius: 14px;
            overflow: hidden;
        }

        .result-list li {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 11px 16px;
            font-size: 14px;
            border-bottom: 1px solid #D8E4F0;
        }

        .result-list li:last-child {
            border-bottom: 0;
        }

        .result-list li:nth-child(odd) {
            background: #F7FAFD;
        }

        .result-list .k {
            color: #64748B;
            flex: 0 0 110px;
        }

        .result-list .v {
            color: #24364B;
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .result-center {
            text-align: center;
        }

        .btn-link {
            display: block;
            text-decoration: none;
            text-align: center;
            line-height: 24px;
        }
    </style>
</head>

<body class="face-page">
    <header class="dc-header">
        <p class="dc-brand">DENTALCARE</p>
    </header>

    <main class="dc-face-wrap">
        <section class="dc-face-card result-center">
            <h2>Final Verification Result</h2>

            <?php if ($v) { ?>
                <span class="result-badge <?=$isVerified ? 'ok' : 'bad'?>">
                    <?=$isVerified ? '✓ VERIFIED' : '✕ FAILED'?>
                </span>

                <ul class="result-list">
                    <li>
                        <span class="k">Name</span>
                        <span class="v"><?=escapeHtml($v['full_name'])?></span>
                    </li>
                    <li>
                        <span class="k">Birthdate</span>
                        <span class="v"><?=escapeHtml($v['birth_date'])?> (Age: <?=$age?>)</span>
                    </li>
                    <li>
                        <span class="k">Address</span>
                        <span class="v"><?=escapeHtml($v['address'])?></span>
                    </li>
                    <li>
                        <span class="k">ID type</span>
                        <span class="v"><?=escapeHtml($v['id_type'])?></span>
                    </li>
                    <li>
                        <span class="k">ID number</span>
                        <span class="v"><?=escapeHtml($v['id_number'])?></span>
                    </li>
                    <li>
                        <span class="k">Expiry</span>
                        <span class="v"><?=$v['expiry_date'] ? escapeHtml($v['expiry_date']) : 'None'?></span>
                    </li>
                    <li>
                        <span class="k">Face match</span>
                        <span class="v"><?=$pct?>% (distance <?=escapeHtml($v['match_distance'])?>)</span>
                    </li>
                    <li>
                        <span class="k">Verified at</span>
                        <span class="v"><?=escapeHtml($v['created_at'])?></span>
                    </li>
                </ul>
            <?php } else { ?>
                <p class="dc-face-intro">No record found.</p>
            <?php } ?>

            <a href="dashboard.php" class="dc-primary-btn btn-link">Continue to Dashboard</a>
            <a href="privacy_notes.php" class="dc-text-link">Read privacy notes and limitations</a>
        </section>
    </main>
</body>
</html>