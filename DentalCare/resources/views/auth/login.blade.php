
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Mendoza Dental Clinic</title>

    <style>
        :root {
            --navy: #112250;
            --navy2: #1E3166;
            --sapphire: #3B507D;
            --taupe: #BEB7A7;
            --champagne: #E7E2CE;
            --ivory: #F5F4F0;
            --ink: #1C2540;
            --muted: #6E6A5F;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            min-height: 100%;
        }

        body {
            font-family: "Segoe UI", system-ui, Arial, sans-serif;
            color: var(--ink);
            background: var(--ivory);
        }

        .login-wrap {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            min-height: 100vh;
        }

        .login-hero {
            position: relative;
            overflow: hidden;
            color: #fff;
            padding: 38px 7.5%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--navy) url('{{ asset('assets/login_preview.jpg') }}') center / cover no-repeat;
        }

        .login-hero > * {
            position: relative;
            z-index: 2;
        }

        .hero-bar {
            position: absolute;
            z-index: 1;
            display: block;
            height: 26px;
            border-radius: 3px;
            transform: rotate(-24deg);
            pointer-events: none;
        }

        .hero-bar.bar-one {
            width: 230px;
            right: -70px;
            top: 60px;
            background: linear-gradient(90deg, rgba(231,226,206,0), var(--champagne));
            opacity: .75;
        }

        .hero-bar.bar-two {
            width: 190px;
            left: -60px;
            bottom: 170px;
            background: linear-gradient(90deg, var(--taupe), rgba(190,183,167,0));
            opacity: .6;
        }

        .hero-bar.bar-three {
            width: 120px;
            left: -30px;
            bottom: 140px;
            height: 14px;
            background: rgba(255,255,255,.28);
        }

        .hero-ring {
            position: absolute;
            z-index: 1;
            border-radius: 50%;
            border: 1px solid rgba(231,226,206,.16);
            pointer-events: none;
        }

        .hero-ring.ring-one {
            width: 420px;
            height: 420px;
            right: -140px;
            bottom: -120px;
        }

        .hero-ring.ring-two {
            width: 280px;
            height: 280px;
            right: -70px;
            bottom: -50px;
        }

        .system-name {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--champagne);
        }

        .system-name-icon {
            display: inline-flex;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(231,226,206,.14);
            border: 1px solid rgba(231,226,206,.35);
            align-items: center;
            justify-content: center;
        }

        .system-name-icon svg {
            width: 20px;
            height: 20px;
        }

        .hero-kicker {
            margin: 0 0 10px;
            font-size: 15px;
            letter-spacing: .06em;
            color: rgba(255,255,255,.78);
        }

        .login-hero h1 {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            font-weight: 700;
            font-size: clamp(36px, 4.4vw, 60px);
            line-height: 1.08;
            letter-spacing: .005em;
        }

        .hero-tagline {
            margin: 14px 0 18px;
            font-size: clamp(17px, 1.6vw, 22px);
            color: var(--champagne);
            font-style: italic;
            letter-spacing: .02em;
        }

        .hero-tagline::before {
            content: "";
            display: inline-block;
            width: 38px;
            height: 2px;
            background: var(--taupe);
            vertical-align: middle;
            margin-right: 12px;
        }

        .hero-description {
            margin: 0 0 24px;
            max-width: 470px;
            line-height: 1.65;
            font-size: 15px;
            color: rgba(255,255,255,.86);
        }

        .hero-description strong {
            color: #fff;
            font-weight: 600;
        }

        .feature-chips {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .feature-chips li {
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
            background: var(--champagne);
        }

        .feature-chips li:nth-child(2) {
            background: transparent;
            color: #fff;
            border: 1px solid rgba(231,226,206,.55);
        }

        .feature-chips li:nth-child(3) {
            background: rgba(255,255,255,.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,.18);
        }

        .hero-footer {
            font-size: 13px;
            color: rgba(255,255,255,.82);
        }

        .hero-footer strong {
            color: #fff;
            font-weight: 600;
        }

        .login-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 36px 28px;
            background: linear-gradient(160deg, #fff 0%, var(--ivory) 100%);
        }

        .login-box {
            width: 100%;
            max-width: 460px;
        }

        .clinic-logo {
            display: block;
            width: 250px;
            max-width: 80%;
            margin: 0 0 22px;
        }

        .login-box h2 {
            margin: 0 0 6px;
            font-size: 28px;
            color: var(--navy);
            letter-spacing: -.01em;
        }

        .login-subtitle {
            margin: 0 0 24px;
            color: var(--muted);
            font-size: 14.5px;
            line-height: 1.5;
        }

        .login-subtitle strong {
            color: var(--sapphire);
            font-weight: 600;
        }

        .login-error {
            background: #fde8e8;
            color: #b32020;
            border: 1px solid #f4c4c4;
            padding: 10px 13px;
            border-radius: 9px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .login-box label {
            display: block;
            margin: 0 0 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }

        .login-field {
            position: relative;
            margin-bottom: 18px;
        }

        .login-field > svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #8F8A7C;
            pointer-events: none;
        }

        .login-field input {
            width: 100%;
            padding: 13px 44px;
            border: 1px solid #D5D0BF;
            border-radius: 10px;
            font: inherit;
            font-size: 15px;
            color: var(--ink);
            background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }

        .login-field input:focus {
            outline: none;
            border-color: var(--sapphire);
            box-shadow: 0 0 0 4px rgba(59,80,125,.15);
        }

        .password-toggle {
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
            justify-content: center;
        }

        .password-toggle:hover {
            background: var(--ivory);
            color: var(--sapphire);
        }

        .password-toggle svg {
            width: 19px;
            height: 19px;
        }

        .login-submit {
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
            box-shadow: 0 8px 20px rgba(17,34,80,.28);
            transition: transform .15s, box-shadow .15s, filter .15s;
        }

        .login-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(17,34,80,.34);
            filter: brightness(1.08);
        }

        .login-submit:active {
            transform: none;
        }

        .login-note {
            margin: 20px 0 0;
            text-align: center;
            font-size: 13.5px;
            color: var(--muted);
        }

        @media (max-width: 900px) {
            .login-wrap {
                grid-template-columns: 1fr;
            }

            .login-hero {
                padding: 26px 24px 30px;
                min-height: 390px;
            }

            .login-hero .hero-kicker,
            .login-hero .hero-description,
            .login-hero .feature-chips,
            .login-hero .hero-footer,
            .hero-ring,
            .hero-bar.bar-two,
            .hero-bar.bar-three {
                display: none;
            }

            .login-hero h1 {
                font-size: 34px;
            }

            .hero-tagline {
                margin: 8px 0 0;
                font-size: 16px;
            }

            .hero-top {
                margin-bottom: 18px;
            }

            .login-panel {
                padding: 32px 20px 42px;
            }

            .clinic-logo {
                margin-left: auto;
                margin-right: auto;
            }

            .login-box h2,
            .login-subtitle {
                text-align: center;
            }
        }
    </style>
</head>

<body>
    <div class="login-wrap">

        <section class="login-hero">
            <span class="hero-bar bar-one"></span>
            <span class="hero-bar bar-two"></span>
            <span class="hero-bar bar-three"></span>
            <span class="hero-ring ring-one"></span>
            <span class="hero-ring ring-two"></span>

            <div class="hero-top">
                <span class="system-name">
                    <i class="system-name-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 6.2C10.4 4.4 7.1 3.9 5.6 6.1 4.3 8.1 5.1 10.9 5.9 13.1c.7 2 .8 4.6 1.4 6.1.3.8 1.4 1.1 2 .3.9-1.2 1.3-3.6 2.7-3.6s1.8 2.4 2.7 3.6c.6.8 1.7.5 2-.3.6-1.5.7-4.1 1.4-6.1.8-2.2 1.6-5 .3-7-1.5-2.2-4.8-1.7-6.4.1z"/>
                        </svg>
                    </i>

                    DentalCare
                </span>
            </div>

            <div class="hero-main">
                <p class="hero-kicker">Welcome to</p>
                <h1>Mendoza Dental Clinic</h1>
                <p class="hero-tagline">clean and beautiful smile</p>

                <p class="hero-description">
                    <strong>DentalCare</strong> keeps every patient record, examination, treatment, and payment organized in one secure place, so our team can focus on what matters most: your smile.
                </p>

                <ul class="feature-chips">
                    <li>Patient Records</li>
                    <li>Treatments</li>
                    <li>Billing &amp; Reports</li>
                </ul>
            </div>

            <div class="hero-footer">
                Call us: <strong>0955-159-0031</strong>
            </div>
        </section>

        <section class="login-panel">
            <form method="POST" action="{{ route('login.submit') }}" class="login-box" autocomplete="on">
                @csrf

                <img class="clinic-logo" src="{{ asset('assets/logo.png') }}" alt="Mendoza Dental Clinic">

                <h2>Welcome back</h2>

                <p class="login-subtitle">
                    Sign in to <strong>DentalCare</strong>, the Patient Record Management System.
                </p>

                @if ($errors->any())
                    <div class="login-error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <label for="username">Username</label>

                <div class="login-field">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                    </svg>

                    <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Enter your username" required autofocus autocomplete="username">
                </div>

                <label for="password">Password</label>

                <div class="login-field">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>

                    <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">

                    <button type="button" class="password-toggle" id="password-toggle" aria-label="Show password" title="Show / hide password">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>

                <button type="submit" class="login-submit">Login</button>

                <p class="login-note">
                    Don't have an account? Contact the administrator.
                </p>
            </form>
        </section>

    </div>

    <script>
        const passwordToggle = document.getElementById('password-toggle');
        const passwordInput = document.getElementById('password');

        passwordToggle.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';

            passwordInput.type = isHidden ? 'text' : 'password';

            passwordToggle.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });
    </script>
</body>
</html>
