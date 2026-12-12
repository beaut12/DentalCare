const Face = (() => {
    const BASE = document.currentScript
        ? new URL('../vendor/face-api/', document.currentScript.src).href
        : 'vendor/face-api/';

    const LOGO = document.currentScript
        ? new URL('../logo.png', document.currentScript.src).href
        : 'assets/logo.png';

    const SAMPLES = 5;
    const NEED_BLINKS = 2;
    const MIN_SCORE = 0.6;
    const MIN_FACE = 0.3;
    const MAX_SPREAD = 0.3;

    const POSES = ['left', 'right', 'closer', 'farther'];

    const POSE_MSG = {
        left: 'Slowly turn your head to the left.',
        right: 'Now slowly turn your head to the right.',
        closer: 'Move closer to the camera.',
        farther: 'Now move slightly farther from the camera.'
    };

    const POSE_HOLD = 4;
    const LEFT_IS_HIGH = true;

    let loading = null;

    const sleep = ms => new Promise(r => setTimeout(r, ms));
    const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

    const opts = () => new faceapi.TinyFaceDetectorOptions({
        inputSize: 224,
        scoreThreshold: 0.5
    });

    const nextFrame = () => new Promise(r => requestAnimationFrame(() => r()));

    function loadScript(src) {
        return new Promise((res, rej) => {
            if (window.faceapi) return res();

            const s = document.createElement('script');
            s.src = src;
            s.onload = res;
            s.onerror = () => rej(
                new Error('Could not load the face verification files. Check that the assets/vendor/face-api folder is in place.')
            );

            document.head.appendChild(s);
        });
    }

    function loadModels() {
        if (!loading) {
            loading = (async () => {
                await loadScript(BASE + 'face-api.js');

                const m = BASE + 'models';

                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(m),
                    faceapi.nets.faceLandmark68TinyNet.loadFromUri(m),
                    faceapi.nets.faceRecognitionNet.loadFromUri(m)
                ]);

                try {
                    const c = document.createElement('canvas');
                    c.width = 160;
                    c.height = 160;

                    await faceapi.detectSingleFace(c, opts()).withFaceLandmarks(true);
                    await faceapi.nets.faceRecognitionNet.computeFaceDescriptor(c);
                } catch (e) { }
            })().catch(e => {
                loading = null;
                throw e;
            });
        }

        return loading;
    }

    function ear(landmarks) {
        const one = p => (
            dist(p[1], p[5]) + dist(p[2], p[4])
        ) / (2 * dist(p[0], p[3]));

        return (
            one(landmarks.getLeftEye()) +
            one(landmarks.getRightEye())
        ) / 2;
    }

    function frontal(landmarks) {
        const jaw = landmarks.getJawOutline();
        const nose = landmarks.getNose();

        const r = (nose[3].x - jaw[0].x) / (jaw[16].x - jaw[0].x);

        return r > 0.38 && r < 0.62;
    }

    function yaw(landmarks) {
        const jaw = landmarks.getJawOutline();
        const nose = landmarks.getNose();

        return (nose[3].x - jaw[0].x) / (jaw[16].x - jaw[0].x);
    }

    function poseOk(pose, f, W, H, baseW) {
        const b = f.detection.box;
        const r = yaw(f.landmarks);

        if (pose === 'left') {
            return LEFT_IS_HIGH ? r > 0.63 : r < 0.37;
        }

        if (pose === 'right') {
            return LEFT_IS_HIGH ? r < 0.37 : r > 0.63;
        }

        if (!frontal(f.landmarks)) return false;

        if (pose === 'closer') {
            return (
                b.width >= baseW * 1.2 &&
                b.x >= 0 &&
                b.y >= 0 &&
                b.x + b.width <= W &&
                b.y + b.height <= H
            );
        }

        return b.width <= baseW * 0.85 && b.width >= W * 0.2;
    }

    async function openCamera(video) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('This page cannot use the camera. Open the site through http://localhost/ or over HTTPS.');
        }

        let stream;

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    frameRate: { ideal: 30 }
                },
                audio: false
            });
        } catch (e) {
            if (e.name === 'NotAllowedError' || e.name === 'SecurityError') {
                throw new Error('Camera access was blocked. Allow the camera in your browser settings, then try again.');
            }

            if (e.name === 'NotFoundError' || e.name === 'OverconstrainedError') {
                throw new Error('No camera was found on this device.');
            }

            if (e.name === 'NotReadableError') {
                throw new Error('The camera is being used by another app. Close it and try again.');
            }

            throw new Error('Could not start the camera.');
        }

        video.srcObject = stream;
        await video.play();

        for (let i = 0; i < 50 && !video.videoWidth; i++) {
            await sleep(50);
        }

        return stream;
    }

    function problem(faces, W) {
        if (!faces.length) {
            return 'No face detected. Face the camera in good light.';
        }

        if (faces.length > 1) {
            return 'Only one person in the frame, please.';
        }

        const f = faces[0];
        const b = f.detection.box;

        if (f.detection.score < MIN_SCORE) {
            return 'Face the camera in better light.';
        }

        if (b.width < W * MIN_FACE) {
            return 'Move closer to the camera.';
        }

        if (Math.abs(b.x + b.width / 2 - W / 2) > W * 0.2) {
            return 'Center your face in the circle.';
        }

        if (!frontal(f.landmarks)) {
            return 'Look straight at the camera.';
        }

        return '';
    }

    async function scan(video, say, step, stale) {
        const DEBUG = false;

        const o = opts();
        const W = video.videoWidth;
        const H = video.videoHeight;
        const t0 = Date.now();

        let phase = 'find';
        let good = 0;
        let baseSum = 0;
        let base = 0;
        let phaseAt = t0;
        let samples = [];

        let blinks = 0;
        let closedFrames = 0;
        let lastBlinkAt = 0;
        let lostAt = 0;
        let lastPos = null;

        let pi = 0;
        let poseGood = 0;
        let baseW = 0;

        const openVals = [];

        step('find');

        const avg = a => a.reduce((s, v) => s + v, 0) / a.length;

        const startBlink = () => {
            phase = 'blink';
            phaseAt = Date.now();
            blinks = 0;
            closedFrames = 0;
            lostAt = 0;
            lastPos = null;

            openVals.length = 0;

            for (let i = 0; i < 5; i++) {
                openVals.push(base);
            }

            step('blink');
            say('Look straight, then blink twice.');
        };

        const countBlink = now => {
            blinks++;
            lastBlinkAt = now;
            closedFrames = 0;

            if (blinks >= NEED_BLINKS) {
                phase = 'capture';
                step('capture');
                say('Got it. Look straight and hold still…');
            } else {
                say('Good. Blink once more.');
            }
        };

        while (!stale()) {
            if (Date.now() - t0 > 90000) {
                throw new Error('This is taking too long. Make sure your face is well lit, then try again.');
            }

            await nextFrame();

            if (stale()) return null;

            if (phase === 'capture') {
                const all = await faceapi
                    .detectAllFaces(video, o)
                    .withFaceLandmarks(true)
                    .withFaceDescriptors();

                if (stale()) return null;

                const bad = problem(all, W);

                if (bad) {
                    say(bad);
                    samples = [];
                    continue;
                }

                const r = all[0];

                if (ear(r.landmarks) < base * 0.8) continue;

                samples.push(r.descriptor);

                if (samples.length < SAMPLES) continue;

                let spread = 0;

                for (let i = 0; i < samples.length; i++) {
                    for (let j = i + 1; j < samples.length; j++) {
                        spread = Math.max(
                            spread,
                            faceapi.euclideanDistance(samples[i], samples[j])
                        );
                    }
                }

                if (spread > MAX_SPREAD) {
                    samples = [];
                    say('Please hold still.');
                    continue;
                }

                const mean = new Array(128).fill(0);

                samples.forEach(s => {
                    s.forEach((v, i) => {
                        mean[i] += v / samples.length;
                    });
                });

                return mean.map(v => Math.round(v * 1e6) / 1e6);
            }

            const faces = await faceapi
                .detectAllFaces(video, o)
                .withFaceLandmarks(true);

            if (stale()) return null;

            const now = Date.now();

            if (phase === 'pose') {
                if (now - phaseAt > 60000) {
                    throw new Error('We could not complete the head movements. Face the light and try again.');
                }

                if (!faces.length) {
                    say('Keep your whole face visible to the camera.');
                    poseGood = 0;
                    continue;
                }

                if (faces.length > 1) {
                    say('Only one person in the frame, please.');
                    poseGood = 0;
                    continue;
                }

                const pose = POSES[pi];

                if (poseOk(pose, faces[0], W, H, baseW)) {
                    poseGood++;
                } else {
                    poseGood = 0;
                }

                say(POSE_MSG[pose]);

                if (poseGood >= POSE_HOLD) {
                    pi++;
                    poseGood = 0;

                    if (pi >= POSES.length) {
                        startBlink();
                    } else {
                        step(POSES[pi]);
                        say(POSE_MSG[POSES[pi]]);
                    }
                }

                continue;
            }

            if (phase === 'blink') {
                if (now - phaseAt > 40000) {
                    throw new Error('We could not see you blink. Face the light and try again.');
                }

                if (!faces.length) {
                    if (!lostAt) lostAt = now;

                    if (now - lostAt > 1500) {
                        phase = 'find';
                        good = 0;
                        baseSum = 0;
                        blinks = 0;
                        closedFrames = 0;
                        lostAt = 0;
                        lastPos = null;
                        openVals.length = 0;

                        step('find');
                        say('We lost your face. Look at the camera.');
                    }

                    continue;
                }

                if (faces.length > 1) {
                    say('Only one person in the frame, please.');
                    continue;
                }

                const f = faces[0];
                const b = f.detection.box;

                const pos = {
                    x: b.x + b.width / 2,
                    y: b.y + b.height / 2,
                    w: b.width
                };

                if (lostAt) {
                    const gap = now - lostAt;
                    lostAt = 0;

                    const same = lastPos &&
                        Math.abs(pos.x - lastPos.x) < lastPos.w * 0.25 &&
                        Math.abs(pos.y - lastPos.y) < lastPos.w * 0.25;

                    if (same && gap >= 80 && gap <= 900 && now - lastBlinkAt > 300) {
                        lastPos = pos;
                        countBlink(now);
                        continue;
                    }
                }

                lastPos = pos;

                const e = ear(f.landmarks);
                const open = avg(openVals);

                if (e < open * 0.8) {
                    closedFrames++;
                } else {
                    if (closedFrames >= 1 && now - lastBlinkAt > 300) {
                        countBlink(now);

                        if (phase !== 'blink') continue;
                    }

                    closedFrames = 0;

                    if (e > open * 0.9) {
                        openVals.push(e);

                        if (openVals.length > 15) {
                            openVals.shift();
                        }
                    }
                }

                if (DEBUG) {
                    say('Blink ' + (NEED_BLINKS - blinks) + ' more time(s).  eyes ' + e.toFixed(2) + ' / open ' + open.toFixed(2));
                }

                continue;
            }

            const bad = problem(faces, W);

            if (bad) {
                say(bad);
                good = 0;
                baseSum = 0;
                continue;
            }

            good++;
            baseSum += ear(faces[0].landmarks);
            say('Hold still…');

            if (good >= 6) {
                base = baseSum / good;

                if (base < 0.15) {
                    good = 0;
                    baseSum = 0;
                    say('Open your eyes wide.');
                } else {
                    baseW = faces[0].detection.box.width;
                    phase = 'pose';
                    phaseAt = Date.now();
                    pi = 0;
                    poseGood = 0;

                    step(POSES[0]);
                    say(POSE_MSG[POSES[0]]);
                }
            }
        }

        return null;
    }

    function buildModal(title, hint) {
        const el = document.createElement('div');

        el.className = 'fv-overlay';

        el.innerHTML =
            '<div class="fv-card" role="dialog" aria-modal="true" aria-labelledby="fvTitle">' +
                '<div class="fv-modal-header">' +
                    '<span class="fv-modal-brand">DENTALCARE</span>' +
                    '<span class="fv-modal-clinic" style="margin-left:auto;display:flex;align-items:center;padding:4px 10px;background:#fff;border-radius:9px">' +
                        '<img src="' + LOGO + '" alt="Mendoza Dental Clinic" style="display:block;height:32px;width:auto;max-width:100%">' +
                    '</span>' +
                '</div>' +
                '<div class="fv-modal-body">' +
                    '<h2 id="fvTitle"></h2><p class="fv-sub"></p>' +
                    '<div class="fv-stage"><video playsinline muted></video><div class="fv-ring"></div></div>' +
                    '<p class="fv-status" role="status" aria-live="polite">Starting…</p>' +
                    '<ol class="fv-steps">' +
                        '<li data-s="find">Face</li>' +
                        '<li data-s="left">Left</li>' +
                        '<li data-s="right">Right</li>' +
                        '<li data-s="closer">Closer</li>' +
                        '<li data-s="farther">Farther</li>' +
                        '<li data-s="blink">Blink</li>' +
                        '<li data-s="capture">Scan</li>' +
                    '</ol>' +
                    '<p class="fv-note">Your camera is only used while this window is open. We keep a numeric face signature, not your photo.</p>' +
                    '<div class="fv-actions">' +
                        '<button class="btn ghost" type="button" data-act="cancel">Cancel</button>' +
                        '<button class="btn" type="button" data-act="retry" hidden>Try again</button>' +
                    '</div>' +
                '</div>' +
            '</div>';

        el.querySelector('#fvTitle').textContent = title;
        el.querySelector('.fv-sub').textContent = hint;

        return el;
    }

    function capture({
        title = 'Face verification',
        hint = 'Look straight at the camera and blink twice when asked.',
        against = null,
        maxDistance = 0.5
    } = {}) {
        return new Promise(resolve => {
            const prev = document.activeElement;
            const el = buildModal(title, hint);

            const video = el.querySelector('video');
            const status = el.querySelector('.fv-status');

            const retryBtn = el.querySelector('[data-act=retry]');
            const cancelBtn = el.querySelector('[data-act=cancel]');

            let stream = null;
            let token = 0;
            let closed = false;

            const say = (t, err) => {
                status.textContent = t;
                status.classList.toggle('bad', !!err);
            };

            const step = s => el.querySelectorAll('.fv-steps li').forEach(li => {
                const order = [
                    'find',
                    'left',
                    'right',
                    'closer',
                    'farther',
                    'blink',
                    'capture'
                ];

                li.classList.toggle('on', li.dataset.s === s);
                li.classList.toggle('done', order.indexOf(li.dataset.s) < order.indexOf(s));
            });

            const stopCam = () => {
                if (stream) {
                    stream.getTracks().forEach(t => t.stop());
                }

                stream = null;
                video.srcObject = null;
            };

            const onKey = e => {
                if (e.key === 'Escape') finish(null);
            };

            function finish(value) {
                if (closed) return;

                closed = true;
                token++;

                stopCam();
                el.remove();

                document.removeEventListener('keydown', onKey);
                document.body.classList.remove('fv-open');

                if (prev && prev.focus) prev.focus();

                resolve(value);
            }

            async function attempt() {
                const my = ++token;
                const stale = () => closed || my !== token;

                retryBtn.hidden = true;
                say('Starting the camera…');
                step('find');

                try {
                    say('Loading face verification…');

                    await loadModels();

                    if (stale()) return;

                    say('Starting the camera…');

                    stopCam();
                    stream = await openCamera(video);

                    if (stale()) {
                        stopCam();
                        return;
                    }

                    say('Looking for your face…');

                    const d = await scan(
                        video,
                        t => {
                            if (!stale()) say(t);
                        },
                        step,
                        stale
                    );

                    if (!d || stale()) return;

                    if (against && distance(d, against) >= maxDistance) {
                        stopCam();

                        say("This face doesn't match the photo on your ID. Make sure it's you, in good light, then try again.", true);

                        retryBtn.hidden = false;
                        retryBtn.focus();

                        return;
                    }

                    finish(d);
                } catch (e) {
                    if (stale()) return;

                    stopCam();

                    say(e.message || 'Something went wrong. Please try again.', true);

                    retryBtn.hidden = false;
                    retryBtn.focus();
                }
            }

            cancelBtn.addEventListener('click', () => finish(null));
            retryBtn.addEventListener('click', attempt);

            el.addEventListener('click', e => {
                if (e.target === el) finish(null);
            });

            document.addEventListener('keydown', onKey);
            document.body.classList.add('fv-open');
            document.body.appendChild(el);

            cancelBtn.focus();
            attempt();
        });
    }

    async function detectBest(source, inputSize, scoreThreshold) {
        const o = new faceapi.TinyFaceDetectorOptions({
            inputSize,
            scoreThreshold
        });

        const faces = await faceapi
            .detectAllFaces(source, o)
            .withFaceLandmarks(true)
            .withFaceDescriptors();

        if (!faces.length) return null;

        faces.sort((a, b) => b.detection.box.area - a.detection.box.area);

        return Array.from(faces[0].descriptor);
    }

    function cropCanvas(source, fx, fy, fw, fh, maxSide) {
        const sx = source.width * fx;
        const sy = source.height * fy;
        const sw = source.width * fw;
        const sh = source.height * fh;

        const k = maxSide / Math.max(sw, sh);

        const c = document.createElement('canvas');

        c.width = Math.max(1, Math.round(sw * k));
        c.height = Math.max(1, Math.round(sh * k));

        c.getContext('2d').drawImage(
            source,
            sx,
            sy,
            sw,
            sh,
            0,
            0,
            c.width,
            c.height
        );

        return c;
    }

    async function describeImage(source) {
        await loadModels();

        const passes = [
            () => detectBest(source, 608, 0.3),
            () => detectBest(source, 416, 0.3),
            () => detectBest(cropCanvas(source, 0, 0, 0.6, 1, 1024), 608, 0.3)
        ];

        const found = [];

        for (const run of passes) {
            const d = await run();

            if (d) found.push(d);
        }

        if (!found.length) return null;

        let spread = 0;

        for (let i = 0; i < found.length; i++) {
            for (let j = i + 1; j < found.length; j++) {
                spread = Math.max(
                    spread,
                    Math.sqrt(
                        found[i].reduce(
                            (s, v, k) => s + (v - found[j][k]) ** 2,
                            0
                        )
                    )
                );
            }
        }

        const use = spread <= 0.5 ? found : [found[0]];

        const mean = new Array(128).fill(0);

        use.forEach(d => {
            d.forEach((v, i) => {
                mean[i] += v / use.length;
            });
        });

        return mean.map(v => Math.round(v * 1e6) / 1e6);
    }

    const distance = (a, b) => Math.sqrt(
        a.reduce(
            (sum, v, i) => sum + (v - b[i]) * (v - b[i]),
            0
        )
    );

    const preload = () => {
        loadModels().catch(() => { });
    };

    return {
        capture,
        describeImage,
        distance,
        preload,
        ID_MATCH_MAX: 0.45
    };
})();
