
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Face verification | Mendoza Dental Clinic</title>

    <link rel="stylesheet" href="{{ asset('assets/face.css') }}">

    <style>
        :root {
            --navy: #16385f;
            --navy-dark: #102d50;
            --blue: #2f78c7;
            --pale: #f1f6fb;
            --line: #dce7f2;
            --text: #24364b;
            --muted: #71839a;
            --green: #24834b
        }

        * {
            box-sizing: border-box
        }

        body.face-page {
            margin: 0;
            min-height: 100vh;
            padding: 0 18px 34px;
            background: var(--pale);
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--text)
        }

        .dc-header {
            width: calc(100% + 36px);
            margin: 0 -18px 18px;
            min-height: 66px;
            padding: 9px max(22px, calc((100% - 1080px)/2));
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--navy-dark);
            box-shadow: 0 3px 12px #102d5020
        }

        .dc-header-title {
            color: #fff;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: .04em
        }

        .dc-header-sub {
            color: #b9d2ed;
            font-size: 12px;
            margin-top: 2px;
            letter-spacing: .02em
        }

        .dc-header img {
            height: 48px;
            width: auto;
            max-width: 130px;
            object-fit: contain;
            background: #fff;
            border-radius: 12px;
            padding: 4px 8px
        }

        .face-main {
            max-width: 620px;
            margin: 0 auto
        }

        .face-card {
            position: relative;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 22px 30px 18px;
            box-shadow: 0 16px 40px #19375b12;
            overflow: hidden
        }

        .face-card:before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--navy), #438bd8);
            border-radius: 22px 22px 0 0
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--navy);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            margin: 0 0 8px
        }

        .back-link:hover {
            text-decoration: underline
        }

        .steps {
            list-style: none;
            padding: 0;
            margin: 0 auto 18px;
            max-width: 410px;
            display: flex;
            justify-content: space-between;
            position: relative
        }

        .steps:before {
            content: "";
            position: absolute;
            top: 14px;
            left: 17%;
            right: 17%;
            height: 2px;
            background: #dce7f2
        }

        .steps li {
            position: relative;
            z-index: 1;
            width: 33.333%;
            display: flex;
            align-items: center;
            flex-direction: column;
            gap: 5px;
            color: #8193a9;
            font-size: 12px
        }

        .steps .dot {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: #edf3f9;
            border: 2px solid #d9e5f1;
            color: #7b91aa;
            font-weight: 700
        }

        .steps li.done {
            color: var(--green)
        }

        .steps li.done .dot {
            background: var(--green);
            border-color: var(--green);
            color: #fff
        }

        .steps li.active {
            color: var(--navy);
            font-weight: 700
        }

        .steps li.active .dot {
            background: var(--navy);
            border: 4px solid #dce8f5;
            color: #fff;
            width: 36px;
            height: 36px;
            margin-top: -4px
        }

        .hero {
            text-align: center
        }

        .hero h1 {
            font-size: 24px;
            color: var(--navy-dark);
            margin: 12px 0 5px
        }

        .hero p {
            font-size: 14px;
            line-height: 1.55;
            color: #617b99;
            margin: 0 auto;
            max-width: 460px
        }

        .face-badge {
            width: 90px;
            height: 90px;
            margin: 10px auto 9px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: #e7f1fc;
            border: 6px solid #f4f8fd;
            box-shadow: 0 0 0 2px #d4e5f8;
            color: var(--navy)
        }

        .face-badge svg {
            width: 42px;
            height: 42px
        }

        .tips {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 9px;
            margin: 8px 0 13px
        }

        .tip {
            min-height: 78px;
            border: 1px solid #dce8f5;
            background: #f8fbfe;
            border-radius: 14px;
            padding: 10px 7px;
            text-align: center;
            color: #385b80;
            font-size: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px
        }

        .tip svg {
            width: 20px;
            height: 20px;
            color: #347fd0
        }

        .primary {
            width: 100%;
            border: 0;
            border-radius: 30px;
            padding: 15px 20px;
            background: linear-gradient(100deg, #16385f, #28598d);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 9px 18px #17395f2c
        }

        .primary:hover {
            filter: brightness(1.06)
        }

        .primary:disabled {
            opacity: .65;
            cursor: wait
        }

        .secure {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin: 13px 2px 0;
            color: #7b8da3;
            font-size: 12px;
            line-height: 1.45
        }

        .secure svg {
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
            margin-top: 1px
        }

        .message {
            display: none;
            margin: 10px 0 0;
            padding: 10px 12px;
            border-radius: 9px;
            background: #fff4f2;
            color: #a33b32;
            font-size: 13px
        }

        .message.show {
            display: block
        }

        .face-foot {
            text-align: center;
            color: #8292a5;
            font-size: 12px;
            margin: 14px 0 0
        }

        .enroll-fields {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid var(--line)
        }

        .enroll-fields h2 {
            font-size: 16px;
            color: var(--navy);
            margin: 0 0 12px
        }

        .fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px
        }

        .field label {
            display: block;
            font-size: 12px;
            font-weight: 650;
            margin-bottom: 5px
        }

        .field input,
        .field select {
            width: 100%;
            padding: 10px;
            border: 1px solid #d6e0eb;
            border-radius: 8px;
            font: inherit;
            font-size: 13px
        }

        .consent {
            display: flex;
            gap: 8px;
            align-items: flex-start;
            font-size: 12px;
            line-height: 1.45;
            margin: 12px 0
        }

        .consent input {
            margin-top: 2px
        }

        .secondary {
            display: inline-block;
            margin-top: 12px;
            color: #587493;
            font-size: 13px
        }

        @media(max-width:640px) {
            body.face-page {
                padding: 0 10px 24px
            }

            .dc-header {
                width: calc(100% + 20px);
                margin: 0 -10px 14px;
                padding: 9px 14px
            }

            .dc-header-title {
                font-size: 17px
            }

            .dc-header-sub {
                font-size: 10px
            }

            .dc-header img {
                height: 40px;
                max-width: 108px
            }

            .face-card {
                padding: 20px 16px 16px
            }

            .tips {
                gap: 6px
            }

            .tip {
                font-size: 11px;
                padding: 8px 4px
            }

            .fields {
                grid-template-columns: 1fr
            }

            .hero h1 {
                font-size: 22px
            }
        }
    </style>
</head>

<body class="face-page">

    <header class="dc-header">
        <div>
            <div class="dc-header-title">DENTALCARE</div>
            <div class="dc-header-sub">Dental Patient Records &amp; Treatment Management</div>
        </div>

        <img src="{{ asset('assets/logo.png') }}" alt="Mendoza Dental Clinic">
    </header>

    <main class="face-main">
        <section class="face-card">

            <a class="back-link" href="{{ route('login') }}">
                <span aria-hidden="true">‹</span> Back to login
            </a>

            <ol class="steps" aria-label="Login steps">
                <li class="done">
                    <span class="dot">✓</span>
                    <span>Sign in</span>
                </li>

                <li class="active">
                    <span class="dot">2</span>
                    <span>{{ $enrolled ? 'Face scan' : 'Face setup' }}</span>
                </li>

                <li>
                    <span class="dot">3</span>
                    <span>Dashboard</span>
                </li>
            </ol>

            <div class="hero">
                <h1>{{ $enrolled ? 'Face Verification' : 'Face Enrollment' }}</h1>

                <p>
                    Hello, <strong>{{ $pending['full_name'] }}</strong>.
                    {{ $enrolled ? 'Please scan your face to verify your identity and continue.' : 'Register your face so we can compare it with the photo on your uploaded ID.' }}
                </p>
            </div>

            <div class="face-badge" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 22v-8a4 4 0 0 1 4-4h8M42 10h8a4 4 0 0 1 4 4v8M54 42v8a4 4 0 0 1-4 4h-8M22 54h-8a4 4 0 0 1-4-4v-8"/>
                    <circle cx="32" cy="30" r="11"/>
                    <path d="M27 29.5v1.5M37 29.5v1.5M27.5 35.5c1.2 1.6 2.9 2.4 4.5 2.4s3.3-.8 4.5-2.4"/>
                </svg>
            </div>

            <div class="tips">
                <div class="tip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M4.9 19.1l1.4-1.4m11.4-11.4 1.4-1.4"/>
                    </svg>
                    Use good lighting
                </div>

                <div class="tip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>
                    </svg>
                    Keep your whole face visible
                </div>

                <div class="tip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                        <path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
                        <circle cx="12" cy="13" r="3.5"/>
                    </svg>
                    Look straight at the camera
                </div>
            </div>

            @if(!$enrolled)
                <div class="enroll-fields">
                    <h2>Identity details</h2>

                    @if($errors->any())
                        <div class="message show">
                            @foreach($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form id="enrollForm" method="POST" action="{{ route('face.enroll') }}" enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" name="descriptor" id="descriptor">
                        <input type="hidden" name="id_descriptor" id="id_descriptor">

                        <div class="fields">
                            <div class="field">
                                <label for="id_type">ID Type</label>
                                <select id="id_type" name="id_type" required>
                                    <option value="">Select ID type</option>
                                    <option>PhilSys</option>
                                    <option>School ID</option>
                                    <option>Sample ID</option>
                                </select>
                            </div>

                            <div class="field">
                                <label for="id_number">ID Number</label>
                                <input id="id_number" name="id_number" maxlength="100" required>
                            </div>

                            <div class="field">
                                <label for="full_name">Full Name on ID</label>
                                <input id="full_name" name="full_name" maxlength="150" value="{{ $pending['full_name'] }}" required>
                            </div>

                            <div class="field">
                                <label for="birth_date">Birth Date (optional)</label>
                                <input id="birth_date" type="date" name="birth_date">
                            </div>

                            <div class="field">
                                <label for="expiry_date">Expiry Date (if applicable)</label>
                                <input id="expiry_date" type="date" name="expiry_date">
                            </div>

                            <div class="field">
                                <label for="address">Address on ID</label>
                                <input id="address" name="address" maxlength="255">
                            </div>
                        </div>

                        <div class="field" style="margin-top:10px">
                            <label for="idImage">ID Photo (JPG or PNG)</label>
                            <input id="idImage" type="file" name="id_image" accept="image/jpeg,image/png" required>
                        </div>

                        <label class="consent">
                            <input type="checkbox" name="consent" value="1" required>
                            <span>I consent to using the ID photo and face descriptor for identity verification in this clinic system.</span>
                        </label>

                        <button class="primary" id="completeEnrollment" type="submit" disabled>
                            Complete Enrollment
                        </button>
                    </form>
                </div>
            @endif

            <button type="button" class="primary" id="startFaceScan" style="margin-top:{{ $enrolled ? '0' : '12px' }}">
                {{ $enrolled ? 'Start Face Scan →' : 'Register My Face →' }}
            </button>

            <p id="message" class="message" role="status" aria-live="polite"></p>

            <p class="secure">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="11" width="14" height="9" rx="2"/>
                    <path d="M8 11V8a4 4 0 0 1 8 0v3"/>
                </svg>

                <span>Your camera is only used during the scan. We keep a numeric face signature, not your photo.</span>
            </p>

        </section>

        <p class="face-foot">Mendoza Dental Clinic &middot; DentalCare</p>
    </main>

    <script src="{{ asset('assets/vendor/face-api/face-api.js') }}"></script>
    <script src="{{ asset('assets/js/face.js') }}"></script>

    <script>
        (() => {
            const enrolled = @json($enrolled);
            const button = document.getElementById('startFaceScan');
            const message = document.getElementById('message');
            const showMessage = text => {
                message.textContent = text;
                message.classList.add('show');
            };

            button.addEventListener('click', async () => {
                button.disabled = true;
                message.classList.remove('show');
                message.textContent = '';

                let idDescriptor = null;

                try {
                    if (!enrolled) {
                        const file = document.getElementById('idImage').files[0];

                        if (!file) {
                            throw new Error('Please choose your ID photo first.');
                        }

                        showMessage('Reading the face on your ID…');

                        const image = new Image();
                        image.src = URL.createObjectURL(file);

                        await image.decode();

                        idDescriptor = await Face.describeImage(image);

                        URL.revokeObjectURL(image.src);

                        if (!idDescriptor) {
                            throw new Error('No face was detected in the ID photo. Please choose a clear image.');
                        }
                    }

                    const descriptor = await Face.capture({
                        title: enrolled ? 'Verify Your Face' : 'Register Your Face',
                        hint: 'Use good lighting and keep your whole face visible. Follow the on-screen instructions.',
                        against: idDescriptor,
                        maxDistance: Face.ID_MATCH_MAX
                    });

                    if (!descriptor) {
                        showMessage('Face scan cancelled. You can start again when ready.');
                        return;
                    }

                    if (enrolled) {
                        showMessage('Verifying your face…');

                        const response = await fetch(@json(route('face.verify')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': @json(csrf_token())
                            },
                            body: JSON.stringify({
                                descriptor: JSON.stringify(Array.from(descriptor))
                            })
                        });

                        const result = await response.json();

                        if (!response.ok || !result.ok) {
                            throw new Error(result.message || 'Face verification failed. Please try again.');
                        }

                        window.location.href = result.redirect;
                        return;
                    }

                    document.getElementById('descriptor').value = JSON.stringify(Array.from(descriptor));
                    document.getElementById('id_descriptor').value = JSON.stringify(idDescriptor);
                    document.getElementById('completeEnrollment').disabled = false;

                    showMessage('Face scan completed. Review your details, then select Complete Enrollment.');

                } catch (error) {
                    showMessage(error.message || 'Something went wrong during face verification. Please try again.');

                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>

</body>
</html>
