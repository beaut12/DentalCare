<?php

require 'includes/layout.php';

requireLogin();

renderPageHeader('Activity Logs', 'activity');

$isValidDate = function ($value) {
    $parsed = DateTime::createFromFormat('Y-m-d', $value);

    return $parsed && $parsed->format('Y-m-d') === $value;
};

$filters = [
    'action' => trim($_GET['action'] ?? ''),
    'user' => trim($_GET['user'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
    'from' => trim($_GET['from'] ?? ''),
    'to' => trim($_GET['to'] ?? ''),
    'q' => trim($_GET['q'] ?? '')
];

if (
    $filters['from'] !== '' &&
    !$isValidDate($filters['from'])
) {
    $filters['from'] = '';
}

if (
    $filters['to'] !== '' &&
    !$isValidDate($filters['to'])
) {
    $filters['to'] = '';
}

$page = max(1, (int)($_GET['page'] ?? 1));

$per = 25;

$conditions = [];
$args = [];

if ($filters['action'] !== '') {
    $conditions[] = 'action=?';
    $args[] = $filters['action'];
}

if ($filters['user'] !== '') {
    $conditions[] = 'user_name=?';
    $args[] = $filters['user'];
}

if ($filters['status'] !== '') {
    $conditions[] = 'status=?';
    $args[] = $filters['status'];
}

if ($filters['from'] !== '') {
    $conditions[] = 'created_at>=?';
    $args[] = $filters['from'] . ' 00:00:00';
}

if ($filters['to'] !== '') {
    $conditions[] = 'created_at<=?';
    $args[] = $filters['to'] . ' 23:59:59';
}

if ($filters['q'] !== '') {
    $conditions[] = '(message LIKE ? OR entity LIKE ?)';

    $args[] = '%' . $filters['q'] . '%';
    $args[] = '%' . $filters['q'] . '%';
}

$where = $conditions
    ? ' WHERE ' . implode(' AND ', $conditions)
    : '';

$total = (int)runQuery(
    'SELECT COUNT(*)
     FROM activity_logs' . $where,
    $args
)->fetchColumn();

$rows = runQuery(
    'SELECT *
     FROM activity_logs' . $where . '
     ORDER BY id DESC
     LIMIT ' . $per . '
     OFFSET ' . (($page - 1) * $per),
    $args
)->fetchAll();

$userNames = runQuery(
    'SELECT DISTINCT user_name
     FROM activity_logs
     ORDER BY user_name'
)->fetchAll(PDO::FETCH_COLUMN);

$activeFilters = array_filter(
    $filters,
    fn($value) => $value !== ''
);

?>

<form class="card filters log-filter" method="get">

    <label>
        Action Type
        <select name="action">
            <option value="">All actions</option>
            <?php
            foreach (
                ['INSERT', 'UPDATE', 'DELETE', 'ARCHIVE', 'RESTORE', 'FACE', 'VERIFY']
                as $x
            ) {
                echo '<option ' .
                    ($filters['action'] === $x ? 'selected' : '') .
                    '>' . $x . '</option>';
            }
            ?>
        </select>
    </label>

    <label>
        User
        <select name="user">
            <option value="">All users</option>
            <?php
            foreach ($userNames as $userName) {
                echo '<option ' .
                    ($filters['user'] === $userName ? 'selected' : '') .
                    '>' . escapeHtml($userName) . '</option>';
            }
            ?>
        </select>
    </label>

    <label>
        Result
        <select name="status">
            <option value="">All results</option>
            <?php
            foreach (['Success', 'Failed'] as $x) {
                echo '<option ' .
                    ($filters['status'] === $x ? 'selected' : '') .
                    '>' . $x . '</option>';
            }
            ?>
        </select>
    </label>

    <label>
        From
        <input
            type="date"
            name="from"
            value="<?=escapeHtml($filters['from'])?>"
        >
    </label>

    <label>
        To
        <input
            type="date"
            name="to"
            value="<?=escapeHtml($filters['to'])?>"
        >
    </label>

    <span class="btns">
        <button class="btn">Filter Logs</button>

        <?php if ($activeFilters): ?>
            <a class="btn out" href="audit_logs.php">Reset</a>
        <?php endif; ?>
    </span>

</form>

<div class="card tbl">

    <table>
        <tr>
            <th>Date & Time</th>
            <th>User</th>
            <th>Role</th>
            <th>Action</th>
            <th>Module / Table</th>
            <th>Affected Rows</th>
            <th>Result</th>
            <th>Details</th>
        </tr>

        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="nw">
                    <?=escapeHtml($r['created_at'])?>
                </td>

                <td>
                    <?=escapeHtml($r['user_name'])?>
                </td>

                <td>
                    <?=escapeHtml($r['user_role'])?>
                </td>

                <td>
                    <span class="log-action <?=strtolower(escapeHtml($r['action']))?>">
                        <?=escapeHtml($r['action'])?>
                    </span>
                </td>

                <td>
                    <?=escapeHtml($r['entity'])?>
                </td>

                <td>
                    <?=number_format((int)$r['affected_rows'])?>
                </td>

                <td>
                    <span class="log-result <?=strtolower(escapeHtml($r['status']))?>">
                        <?=escapeHtml($r['status'])?>
                    </span>
                </td>

                <td>
                    <?=escapeHtml($r['message'])?>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$rows): ?>
            <tr>
                <td colspan="8" class="muted">
                    No activity logs found.
                </td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="pager">
        <span>
            Showing <?=count($rows)?> of <?=number_format($total)?> log entries
        </span>

        <span>
            <?php
            for (
                $i = 1;
                $i <= max(1, ceil($total / $per));
                $i++
            ) {
                echo '<a class="pg ' .
                    ($i === $page ? 'on' : '') .
                    '" href="?' .
                    escapeHtml(
                        http_build_query($activeFilters + ['page' => $i])
                    ) .
                    '">' . $i . '</a> ';
            }
            ?>
        </span>
    </div>

</div>

<?php

renderPageFooter();

?>