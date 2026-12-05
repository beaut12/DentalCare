<?php
require_once 'includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Privacy and limitations | <?= escapeHtml(CLINIC) ?></title>
</head>
<body style="font-family:Segoe UI,Arial,sans-serif;max-width:700px;margin:40px auto;line-height:1.6">
    <h2>Identity verification: privacy and limitations</h2>

    <h3>What we collect</h3>
    <ul>
        <li>An uploaded valid ID image, kept in a private folder that the web cannot open directly.</li>
        <li>Data read from the ID: name, birthdate, address, ID type, ID number, and expiry date.</li>
        <li>A numeric face signature (128 numbers) for the ID photo and for the live scan. The live camera image is not saved.</li>
        <li>A verification record (match distance, status, date) and activity logs of face login attempts.</li>
    </ul>

    <h3>Why we collect it</h3>
    <p>Only staff and dentists can open patient records, so we confirm that the person logging in is the person on a valid ID. The data is used for this purpose only.</p>

    <h3>Consent and testing</h3>
    <p>Users must agree before enrolling. During development and demo we use sample or synthetic IDs, or IDs of people who gave consent.</p>

    <h3>Protection</h3>
    <ul>
        <li>Face matching runs in the browser (face-api.js) and OCR runs on the local server (Tesseract). No data is sent to outside services.</li>
        <li>Face signatures and ID files should only be accessible to administrators, and should be deleted when an account is removed.</li>
        <li>Failed face scans are logged, and the account is locked for 10 minutes after 5 failed attempts.</li>
    </ul>

    <h3>Limitations</h3>
    <ul>
        <li><b>OCR accuracy:</b> It depends on image quality, lighting, and ID layout. Blurry, glared, or tilted IDs may fail. Our field extraction is rule-based, so it may need adjustment for each real ID type.</li>
        <li><b>Face matching:</b> It is not 100% accurate. Poor lighting, glasses, masks, aging, and low-quality ID photos can cause false rejections, and a similar-looking person could cause a false accept.</li>
        <li><b>Liveness check:</b> The blink check is basic. It can stop simple photo attempts, but it is not guaranteed against video replay or advanced spoofing.</li>
        <li><b>ID authenticity:</b> The system reads the ID. It does not check with the government whether the ID is genuine, so a good fake ID could pass.</li>
        <li><b>Environment:</b> The camera needs localhost or HTTPS, and Tesseract must be installed on the server.</li>
        <li><b>Fallback:</b> If a user cannot pass, an administrator should reset their enrollment manually.</li>
    </ul>

    <p><a href="dashboard.php">Back to dashboard</a></p>
</body>
</html>