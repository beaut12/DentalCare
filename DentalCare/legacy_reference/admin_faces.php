<?php

require_once 'includes/db.php';

requireLogin();

// Only the Dentist (admin) account can use this page
$ADMIN_ROLES = ['dentist'];

if (
    !in_array(
        strtolower($_SESSION['u']['role'] ?? ''),
        $ADMIN_ROLES,
        true
    )
) {
    http_response_code(403);
    exit('Only admins and dentists can access this page.');
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $target = (int)($_POST['user_id'] ?? 0);

    $stmt = runQuery(
        'DELETE FROM user_faces WHERE user_id=?',
        [$target]
    );

    $msg = $stmt->rowCount()
        ? 'Enrollment reset. The user will enroll again on their next login.'
        : 'This user has no enrolled face.';
}

$users = runQuery(
    'SELECT u.id, u.full_name, u.username, u.role,
        (SELECT COUNT(*)
         FROM user_faces f
         WHERE f.user_id=u.id) AS enrolled,
        (SELECT status
         FROM user_verifications v
         WHERE v.user_id=u.id
         ORDER BY v.id DESC
         LIMIT 1) AS last_status
     FROM users u
     ORDER BY u.id'
)->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Face enrollment | <?= escapeHtml(CLINIC) ?></title>
</head>
<body style="font-family:Segoe UI,Arial,sans-serif;max-width:760px;margin:40px auto">

    <h2>Face enrollment of users</h2>

    <?php if ($msg) { ?>
        <p style="color:#1b7a2b">
            <?= escapeHtml($msg) ?>
        </p>
    <?php } ?>

    <table
        border="1"
        cellpadding="8"
        cellspacing="0"
        style="border-collapse:collapse;width:100%"
    >
        <tr>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Face enrolled</th>
            <th>Last verification</th>
            <th></th>
        </tr>

        <?php foreach ($users as $x) { ?>
            <tr>
                <td>
                    <?= escapeHtml($x['full_name']) ?>
                </td>
                <td>
                    <?= escapeHtml($x['username']) ?>
                </td>
                <td>
                    <?= escapeHtml($x['role']) ?>
                </td>
                <td>
                    <?= $x['enrolled'] ? 'Yes' : 'No' ?>
                </td>
                <td>
                    <?= escapeHtml($x['last_status'] ?? '-') ?>
                </td>
                <td>
                    <?php if ($x['enrolled']) { ?>
                        <form
                            method="post"
                            onsubmit="return confirm('Reset the face enrollment of <?= escapeHtml(addslashes($x['full_name'])) ?>?')"
                        >
                            <input
                                type="hidden"
                                name="user_id"
                                value="<?= (int)$x['id'] ?>"
                            >

                            <button>Reset enrollment</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>

    <p>
        <a href="dashboard.php">Back to dashboard</a>
    </p>

</body>
</html>