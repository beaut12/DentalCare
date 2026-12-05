<?php
require_once 'includes/db.php';

$loginError = '';

if (!empty($_SESSION['u'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $userRecord = runQuery(
        'SELECT * FROM users WHERE username=? AND status=1',
        [trim($_POST['username'])]
    )->fetch();

       if ($userRecord && password_verify($_POST['password'], $userRecord['password'])) {
        unset($_SESSION['u']);
        $_SESSION['pending'] = ['user' => $userRecord, 'at' => time()];
        header('Location: face_gate.php');
        exit;
    }

    $loginError = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login | <?=escapeHtml(CLINIC)?></title>
    <style>
        :root {
            --navy: #112250;
            --navy2: #1E3166;
            --sapphire: #3B507D;
            --taupe: #BEB7A7;
            --champagne: #E7E2CE;
            --ivory: #F5F4F0;
            --ink: #1C2540;
            --mut: #6E6A5F
        }

        * {
            box-sizing: border-box
        }

        html, body {
            margin: 0;
            min-height: 100%
        }

        body {
            font-family: "Segoe UI", system-ui, Arial, sans-serif;
            color: var(--ink);
            background: var(--ivory)
        }

        .wrap {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            min-height: 100vh
        }

        /* ---------- left: brand panel ---------- */
        .hero {
            position: relative;
            overflow: hidden;
            color: #fff;
            padding: 38px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--navy) url('assets/login_preview.jpg') center / cover no-repeat
        }

        .hero > * {
            position: relative;
            z-index: 2
        }

        .bar {
            position: absolute !important;
            z-index: 1 !important;
            display: block;
            height: 26px;
            border-radius: 3px;
            transform: rotate(-24deg);
            opacity: .9
        }

        .bar.b1 {
            width: 230px;
            right: -70px;
            top: 60px;
            background: linear-gradient(90deg, rgba(231, 226, 206, .0), var(--champagne));
            opacity: .75
        }

        .bar.b2 {
            width: 190px;
            left: -60px;
            bottom: 170px;
            background: linear-gradient(90deg, var(--taupe), rgba(190, 183, 167, 0));
            opacity: .6
        }

        .bar.b3 {
            width: 120px;
            left: -30px;
            bottom: 140px;
            height: 14px;
            background: rgba(255, 255, 255, .28)
        }

        .ring {
            position: absolute !important;
            z-index: 1 !important;
            border-radius: 50%;
            border: 1px solid rgba(231, 226, 206, .16)
        }

        .ring.r1 {
            width: 420px;
            height: 420px;
            right: -140px;
            bottom: -120px
        }

        .ring.r2 {
            width: 280px;
            height: 280px;
            right: -70px;
            bottom: -50px
        }

        .tooth-bg {
            position: absolute !important;
            z-index: 1 !important;
            right: -70px;
            bottom: -110px;
            width: 400px;
            height: 400px;
            opacity: 1
        }

        .sys {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--champagne)
        }

        .sys i {
            display: inline-flex;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(231, 226, 206, .14);
            border: 1px solid rgba(231, 226, 206, .35);
            align-items: center;
            justify-content: center
        }

        .sys svg {
            width: 19px;
            height: 19px
        }

        .kicker {
            margin: 0 0 10px;
            font-size: 15px;
            letter-spacing: .06em;
            color: rgba(255, 255, 255, .7)
        }

        .hero h1 {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            font-weight: 700;
            font-size: clamp(36px, 4.4vw, 60px);
            line-height: 1.08;
            letter-spacing: .005em
        }

        .tag {
            margin: 14px 0 18px;
            font-size: clamp(17px, 1.6vw, 22px);
            color: var(--champagne);
            font-style: italic;
            letter-spacing: .02em
        }

        .tag::before {
            content: "";
            display: inline-block;
            width: 38px;
            height: 2px;
            background: var(--taupe);
            vertical-align: middle;
            margin-right: 12px
        }

        .desc {
            margin: 0 0 24px;
            max-width: 470px;
            line-height: 1.65;
            font-size: 15px;
            color: rgba(255, 255, 255, .78)
        }

        .desc b {
            color: #fff;
            font-weight: 600
        }

        .chips {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px
        }

        .chips li {
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
            background: var(--champagne)
        }

        .chips li:nth-child(2) {
            background: transparent;
            color: #fff;
            border: 1px solid rgba(231, 226, 206, .55)
        }

        .chips li:nth-child(3) {
            background: rgba(255, 255, 255, .12);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, .18)
        }

        .hero-foot {
            font-size: 13px;
            color: rgba(255, 255, 255, .72)
        }

        .hero-foot b {
            color: #fff;
            font-weight: 600
        }

        /* ---------- right: sign-in panel ---------- */
        .panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 36px 28px;
            background: linear-gradient(160deg, #fff 0%, var(--ivory) 100%)
        }

        .box {
            width: 100%;
            max-width: 410px
        }

        .lg {
            display: block;
            width: 250px;
            max-width: 80%;
            margin: 0 0 22px
        }

        .box h2 {
            margin: 0 0 6px;
            font-size: 28px;
            color: var(--navy);
            letter-spacing: -.01em
        }

        .sub {
            margin: 0 0 24px;
            color: var(--mut);
            font-size: 14.5px;
            line-height: 1.5
        }

        .sub b {
            color: var(--sapphire);
            font-weight: 600
        }

        .err {
            background: #fde8e8;
            color: #b32020;
            border: 1px solid #f4c4c4;
            padding: 10px 13px;
            border-radius: 9px;
            margin-bottom: 16px;
            font-size: 14px
        }

        label {
            display: block;
            margin: 0 0 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy)
        }

        .field {
            position: relative;
            margin-bottom: 18px
        }

        .field > svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #8F8A7C;
            pointer-events: none;
            transition: color .15s
        }

        .field input {
            width: 100%;
            padding: 13px 44px 13px 44px;
            border: 1px solid #D5D0BF;
            border-radius: 10px;
            font: inherit;
            font-size: 15px;
            color: var(--ink);
            background: #fff;
            transition: border-color .15s, box-shadow .15s
        }

        .field input:focus {
            outline: none;
            border-color: var(--sapphire);
            box-shadow: 0 0 0 4px rgba(59, 80, 125, .15)
        }

        .field:focus-within > svg {
            color: var(--sapphire)
        }

        .eye {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #8F8A7C;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center
        }

        .eye:hover {
            background: var(--ivory);
            color: var(--sapphire)
        }

        .eye svg {
            width: 19px;
            height: 19px
        }

        .go {
            width: 100%;
            margin-top: 4px;
            padding: 14px;
            border: 0;
            border-radius: 10px;
            font: inherit;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: .02em;
            color: #fff;
            cursor: pointer;
            background: linear-gradient(90deg, var(--navy), var(--sapphire));
            box-shadow: 0 8px 20px rgba(17, 34, 80, .28);
            transition: transform .15s, box-shadow .15s, filter .15s
        }

        .go:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(17, 34, 80, .34);
            filter: brightness(1.08)
        }

        .go:active {
            transform: none
        }

        .note {
            margin: 20px 0 0;
            text-align: center;
            font-size: 13.5px;
            color: var(--mut)
        }

        .copy {
            margin: 26px 0 0;
            font-size: 12.5px;
            color: #8F8A7C;
            text-align: center
        }

        .copy b {
            color: var(--sapphire);
            font-weight: 600
        }

        /* ---------- small screens ---------- */
        @media(max-width:900px) {
            .wrap {
                grid-template-columns: 1fr
            }

            .hero {
                padding: 26px 24px 30px
            }

            .hero .kicker, .hero .desc, .hero .chips, .hero-foot, .tooth-bg, .ring, .bar.b2, .bar.b3 {
                display: none
            }

            .hero h1 {
                font-size: 30px
            }

            .tag {
                margin: 8px 0 0;
                font-size: 16px
            }

            .hero-top {
                margin-bottom: 18px
            }

            .panel {
                padding: 28px 20px 40px
            }

            .lg {
                margin-left: auto;
                margin-right: auto
            }

            .box h2, .sub {
                text-align: center
            }
        }
    </style>
</head>
<body>
<div class="wrap">

    <section class="hero">
        <div class="hero-top">
            <span class="sys"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6.2C10.4 4.4 7.1 3.9 5.6 6.1 4.3 8.1 5.1 10.9 5.9 13.1c.7 2 .8 4.6 1.4 6.1.3.8 1.4 1.1 2 .3.9-1.2 1.3-3.6 2.7-3.6s1.8 2.4 2.7 3.6c.6.8 1.7.5 2-.3.6-1.5.7-4.1 1.4-6.1.8-2.2 1.6-5 .3-7-1.5-2.2-4.8-1.7-6.4.1z"/></svg></i>DentalCare</span>
        </div>

        <div class="hero-main">
            <p class="kicker">Welcome to</p>
            <h1><?=escapeHtml(CLINIC)?></h1>
            <p class="tag">clean and beautiful smile</p>
            <p class="desc"><b>DentalCare</b> keeps every patient record, examination, treatment, and payment organized in one secure place, so our team can focus on what matters most: your smile.</p>
            <ul class="chips">
                <li>Patient Records</li>
                <li>Treatments</li>
                <li>Billing &amp; Reports</li>
            </ul>
        </div>

        <div class="hero-foot">Call us: <b><?=escapeHtml(CLINIC_PHONE)?></b></div>
    </section>

    <section class="panel">
        <form method="post" class="box" autocomplete="on">
            <img class="lg" src="assets/logo.png" alt="<?=escapeHtml(CLINIC)?>">
            <h2>Welcome back</h2>
            <p class="sub">Sign in to <b>DentalCare</b>, the Patient Record Management System.</p>
            <?php
            if ($loginError) {
                echo '<div class="err">' . escapeHtml($loginError) . '</div>';
            }
            ?>

            <label for="u">Username</label>
            <div class="field"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
                <input id="u" name="username" placeholder="Enter your username" required autofocus autocomplete="username"></div>

            <label for="p">Password</label>
            <div class="field"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                <input id="p" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                <button type="button" class="eye" id="eye" aria-label="Show password" title="Show / hide password"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>

            <button class="go">Login</button>
            <p class="note">Don't have an account? Contact the administrator.</p>
        </form>
        
    </section>

</div>
<script>
var eyeButton = document.getElementById('eye');
var passwordInput = document.getElementById('p');

eyeButton.addEventListener('click', function () {
    var isPasswordHidden = passwordInput.type === 'password';

    passwordInput.type = isPasswordHidden ? 'text' : 'password';

    eyeButton.setAttribute(
        'aria-label',
        isPasswordHidden ? 'Hide password' : 'Show password'
    );
});

</script>
</body>
</html>